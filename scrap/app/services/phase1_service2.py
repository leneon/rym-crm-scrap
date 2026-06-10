import asyncio
import logging
import time
import unicodedata
from typing import Any
from dataclasses import asdict

import httpx
from duckduckgo_search import DDGS

from app.core.settings import settings
from app.core.utils import normalize_url, sha256_hex, url_origin, utcnow_iso, write_json_atomic
from app.scrapers.portal_rules import is_webdelib_url
from app.services.communes import Commune, iter_communes


def _commune_id(c: Commune) -> str:
    return sha256_hex(f"{c.code_insee}|{c.nom.lower().strip()}")


def _portal_id(final_url: str) -> str:
    return sha256_hex(url_origin(final_url))


def _slugify(name: str) -> str:
    """Normalize commune name to slug."""
    name_clean = unicodedata.normalize("NFD", name)
    name_clean = name_clean.encode("ascii", "ignore").decode("utf-8")
    name_clean = name_clean.lower().replace(" ", "-").replace("'", "-")
    name_clean = "".join(c for c in name_clean if c.isalnum() or c == "-")
    return name_clean


def _generate_url_patterns(commune: Commune) -> list[str]:
    """Generate all possible Webdelib/Webdelib+ URL patterns for a commune."""
    slug = _slugify(commune.nom)
    slug_nodash = slug.replace("-", "")

    patterns = [
        f"https://webdelib.{slug}.fr",
        f"https://delib.{slug}.fr",
        f"https://actes.{slug}.fr",
        f"https://deliberations.{slug}.fr",
        f"https://arretes.{slug}.fr",

        f"https://{slug}.webdelib.fr",
        f"https://{slug}.webdelibplus.fr",
        f"https://www.{slug}.webdelib.fr",

        # version sans tirets
        f"https://webdelib.{slug_nodash}.fr",
        f"https://delib.{slug_nodash}.fr",
        f"https://actes.{slug_nodash}.fr",
        f"https://deliberations.{slug_nodash}.fr",
        f"https://arretes.{slug_nodash}.fr",
        f"https://{slug_nodash}.webdelib.fr",
        f"https://{slug_nodash}.webdelibplus.fr",
        f"https://www.{slug_nodash}.webdelib.fr",
        
        f"https://{slug}.fr/webdelib",
        f"https://{slug}.fr/webdelibplus",
        f"https://www.{slug}.fr/webdelib",
    ]
    # Ajouter versions http:// (certains portails redirigent encore depuis http)
    patterns += [p.replace("https://", "http://", 1) for p in patterns if p.startswith("https://")]
    # Mutualisation départementale
    if commune.code_insee and len(commune.code_insee) >= 2:
        dept = commune.code_insee[:2]
        patterns.append(f"https://actes.cc-{dept}.webdelibplus.fr")
        patterns.append(f"http://actes.cc-{dept}.webdelibplus.fr")

    return patterns


class _AsyncRateLimiter:
    """Simple global rate limiter (RPS) for async code."""

    def __init__(self, rps: float) -> None:
        self.rps = float(rps or 0)
        self._lock = asyncio.Lock()
        self._next_ts = 0.0

    async def wait(self) -> None:
        if self.rps <= 0:
            return
        async with self._lock:
            now = time.monotonic()
            if now < self._next_ts:
                await asyncio.sleep(self._next_ts - now)
                now = time.monotonic()
            self._next_ts = now + (1.0 / self.rps)


def _looks_like_webdelib_html(html: str | None) -> bool:
    if not html:
        return False
    h = html.lower()
    return (
        "webdelibplus" in h
        or "webdelib" in h
        or "summary_orders.jsp" in h
        or "openfile.jsp" in h
        or "order_detail.jsp" in h
    )


async def _test_url(
    client: httpx.AsyncClient,
    url: str,
    *,
    limiter: _AsyncRateLimiter | None = None,
) -> tuple[str | None, dict[str, Any]]:
    """Test if a single URL is a valid Webdelib portal."""
    if limiter:
        await limiter.wait()
    meta: dict[str, Any] = {"checked": [], "rejected": []}
    try:
        resp = await client.get(url, timeout=settings.http_timeout_seconds, follow_redirects=True)
        final_url = normalize_url(str(resp.url))
        meta["checked"].append({"url": url, "status": resp.status_code, "final_url": final_url})
        if resp.status_code == 200 and (is_webdelib_url(final_url) or _looks_like_webdelib_html(resp.text)):
            return final_url, meta
        meta["rejected"].append({"url": url, "reason": "not_webdelib", "final_url": final_url})
    except Exception as e:
        meta["rejected"].append({"url": url, "reason": f"http_error:{type(e).__name__}"})
    return None, meta


async def _search_candidates_ddg(commune: Commune, max_results: int = 10) -> list[str]:
    """DuckDuckGo fallback (run in thread pool to avoid blocking)."""
    if not settings.phase1_enable_ddg:
        return []
    queries = [
        f"WebDelib {commune.nom}",
        f"WebDelib+ {commune.nom}",
        f"webdelib {commune.nom} arretes",
        f"webdelib {commune.nom} deliberations",
        f'site:webdelib.fr "{commune.nom}"',
        f'site:webdelibplus.fr "{commune.nom}"',
    ]
    
    def _ddg_search():
        """Fonction synchrone pour DDG (exécutée dans thread pool)."""
        found = []
        with DDGS() as ddgs:
            for q in queries:
                try:
                    for r in ddgs.text(q, max_results=max_results):
                        u = r.get("href") or r.get("url")
                        if not u:
                            continue
                        u = normalize_url(u)
                        if u not in found:
                            found.append(u)
                except Exception:
                    continue
        return found
    
    loop = asyncio.get_event_loop()
    return await loop.run_in_executor(None, _ddg_search)


async def _pick_accessible_portal(
    candidate_urls: list[str],
    client: httpx.AsyncClient,
    *,
    limiter: _AsyncRateLimiter | None = None,
) -> tuple[str | None, dict[str, Any]]:
    """Pick the first accessible Webdelib portal from candidates."""
    meta: dict[str, Any] = {"checked": [], "rejected": []}
    for u in candidate_urls:
        final_url, test_meta = await _test_url(client, u, limiter=limiter)
        meta["checked"].extend(test_meta.get("checked", []))
        meta["rejected"].extend(test_meta.get("rejected", []))
        if final_url:
            return final_url, meta
    return None, meta


async def _process_commune(
    c: Commune,
    client: httpx.AsyncClient,
    *,
    http_limiter: _AsyncRateLimiter | None = None,
    ddg_sem: asyncio.Semaphore | None = None,
) -> dict[str, Any] | None:
    """Process a single commune asynchronously. Returns None if no portal found."""
    logger = logging.getLogger("phase1")
    cid = _commune_id(c)
    logger.info(f"Traitement de la commune: {c.nom} (INSEE: {c.code_insee})")
    
    # 1) Patterns directs d'abord (rapide, fiable)
    patterns = _generate_url_patterns(c)
    final_url, meta = await _pick_accessible_portal(patterns, client, limiter=http_limiter)

    # 2) Fallback DDG seulement si patterns échouent (évite les blocages / rate-limit DDG)
    if not final_url and settings.phase1_enable_ddg:
        ddg_urls: list[str] = []
        if ddg_sem:
            async with ddg_sem:
                ddg_urls = await _search_candidates_ddg(c)
        else:
            ddg_urls = await _search_candidates_ddg(c)

        uniq: list[str] = []
        seen = set(patterns)
        for u in ddg_urls:
            u = normalize_url(u)
            if u and u not in seen:
                seen.add(u)
                uniq.append(u)

        if uniq:
            final_url, meta2 = await _pick_accessible_portal(uniq, client, limiter=http_limiter)
            meta["checked"].extend(meta2.get("checked", []))
            meta["rejected"].extend(meta2.get("rejected", []))
    
    if not final_url:
        logger.warning(f"Aucun portail WebDelib accessible trouvé pour {c.nom}")
        return None
    
    logger.info(f"Portail WebDelib accessible pour {c.nom}: {final_url}")
    now = utcnow_iso()
    
    # Garder un petit échantillon des rejets pour debug
    clean_details = {
        "checked": meta.get("checked", []),
        "rejected_sample": (meta.get("rejected", [])[:30]),
    }
    
    return {
        "commune_id": cid,
        "commune": {
            "nom": c.nom,
            "code_insee": c.code_insee,
            "codes_postaux": c.codes_postaux,
        },
        "portal": {
            "final_url": final_url,
            "portal_id": _portal_id(final_url),
        },
        "validation": {
            "rule": "accessible_only",
            "checked_at": now,
            "details": clean_details,  # Seulement "checked", pas de "rejected"
        },
        "status": "active",
        "first_seen_at": now,
        "last_checked_at": now,
    }


async def run_phase1_async(limit_communes: int | None = None):
    """Phase1 asynchrone pour toutes les communes."""
    logging.basicConfig(level=logging.INFO, format="%(levelname)s:%(name)s:%(message)s")
    logger = logging.getLogger("phase1")
    logger.info("Démarrage de la phase1 asynchrone")

    settings.ensure_dirs()
    out_path = settings.phase1_json_path
    limit = limit_communes if limit_communes is not None else settings.phase1_limit_communes

    existing_by_commune: dict[str, dict[str, Any]] = {}
    try:
        import json
        with open(out_path, "r", encoding="utf-8") as f:
            existing = json.load(f)
            if isinstance(existing, list):
                for e in existing:
                    cid = e.get("commune_id")
                    if cid:
                        existing_by_commune[cid] = e
    except FileNotFoundError:
        logger.info(f"Aucun fichier existant trouvé à {out_path}, création d'un nouveau.")
    except Exception as e:
        logger.error(f"Erreur lecture fichier existant: {e}")

    communes = list(iter_communes(limit=limit))
    logger.info(f"Traitement de {len(communes)} communes...")
    
    http_limiter = _AsyncRateLimiter(settings.http_rate_limit_rps)
    ddg_sem = asyncio.Semaphore(max(1, int(settings.phase1_ddg_concurrency)))
    commune_sem = asyncio.Semaphore(max(1, int(settings.phase1_concurrency)))
    
    # Client HTTP partagé pour toutes les communes
    async with httpx.AsyncClient(
        headers={"User-Agent": settings.user_agent},
        timeout=httpx.Timeout(settings.http_timeout_seconds),
        follow_redirects=True,
    ) as client:
        async def _run_one(c: Commune) -> dict[str, Any] | None:
            async with commune_sem:
                return await _process_commune(c, client, http_limiter=http_limiter, ddg_sem=ddg_sem)

        tasks = [asyncio.create_task(_run_one(c)) for c in communes]
        found_count = 0
        for coro in asyncio.as_completed(tasks):
            entry = await coro
            if entry:  # Seulement si un portail a été trouvé
                found_count += 1
                cid = entry["commune_id"]
                # Préserver first_seen_at si existe déjà
                if cid in existing_by_commune:
                    entry["first_seen_at"] = existing_by_commune[cid].get("first_seen_at") or entry["first_seen_at"]
                existing_by_commune[cid] = entry
                logger.info(f"✅ Portail trouvé ({found_count}/{len(communes)}): {entry['commune']['nom']} -> {entry['portal']['final_url']}")

    # Toujours écrire, même si aucun nouveau portail (pour préserver les existants)
    write_json_atomic(out_path, list(existing_by_commune.values()))
    logger.info(f"Phase1 terminée. Communes scannées: {len(communes)}, Portails sauvegardés: {len(existing_by_commune)} (nouveaux: {found_count})")
    return {
        "phase": 1,
        "json_path": out_path,
        "communes_scanned": len(communes),
        "portals_saved": len(existing_by_commune),
        "finished_at": utcnow_iso(),
    }


def run_phase1(limit_communes: int | None = None) -> dict[str, Any]:
    """Wrapper synchrone pour CLI/API."""
    return asyncio.run(run_phase1_async(limit_communes=limit_communes))


if __name__ == "__main__":
    asyncio.run(run_phase1_async())
