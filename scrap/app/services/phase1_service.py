from __future__ import annotations

import asyncio
import logging
import time
import unicodedata
from typing import Any

import httpx

from app.core.settings import settings
from app.core.utils import normalize_url, sha256_hex, url_origin, utcnow_iso, write_json_atomic
from app.scrapers.portal_rules import is_webdelib_url
from app.services.communes import Commune, iter_communes


logger = logging.getLogger("phase1")

# ── Mots-clés qui confirment qu'une page est un vrai portail WebDelib ──
_WEBDELIB_MARKERS = (
    "webdelibplus",
    "webdelib",
    "summary_orders.jsp",
    "openfile.jsp",
    "order_detail.jsp",
)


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


def _is_real_webdelib(url: str, html: str | None = None) -> bool:
    """
    Vérifie qu'une URL et/ou son contenu HTML correspondent à un vrai
    portail WebDelib/WebDelib+.  Rejette les pages de communes classiques
    (commune.fr/arretes, commune.fr/deliberations, etc.).
    """
    u = url.lower()
    # URL contient webdelib → OK
    if "webdelib" in u:
        return True
    # Domaine dédié actes.* (souvent un WebDelib derrière)
    try:
        domain = u.split("/")[2]
        if domain.startswith("actes."):
            return True
    except (IndexError, ValueError):
        pass
    # Contenu HTML contient des marqueurs WebDelib
    if html:
        h = html.lower()
        if any(m in h for m in _WEBDELIB_MARKERS):
            return True
    return False


def _generate_url_patterns(commune: Commune) -> list[str]:
    """
    Génère uniquement les URL qui pointent vers de vrais portails WebDelib.
    On ne teste PAS les pages génériques comme commune.fr/arretes.
    """
    slug = _slugify(commune.nom)
    slug_nodash = slug.replace("-", "")

    patterns = [
        # Sous-domaines dédiés WebDelib
        f"https://webdelib.{slug}.fr",
        f"https://delib.{slug}.fr",
        f"https://actes.{slug}.fr",
        f"https://{slug}.webdelib.fr",
        f"https://{slug}.webdelibplus.fr",
        f"https://www.{slug}.webdelib.fr",
        # Sans tirets
        f"https://webdelib.{slug_nodash}.fr",
        f"https://delib.{slug_nodash}.fr",
        f"https://actes.{slug_nodash}.fr",
        f"https://{slug_nodash}.webdelib.fr",
        f"https://{slug_nodash}.webdelibplus.fr",
        f"https://www.{slug_nodash}.webdelib.fr",
        # Chemin /webdelib(plus) sur le site de la commune
        f"https://{slug}.fr/webdelibplus",
        f"https://{slug}.fr/webdelib",
        f"https://www.{slug}.fr/webdelibplus",
        f"https://www.{slug}.fr/webdelib",
        f"https://ville-{slug}.fr/webdelibplus",
        f"https://ville-{slug}.fr/webdelib",
        f"https://www.ville-{slug}.fr/webdelibplus",
        f"https://www.ville-{slug}.fr/webdelib",
    ]
    # Variantes HTTP (certains portails n'ont pas HTTPS)
    patterns += [p.replace("https://", "http://", 1) for p in patterns]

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


async def _test_url(
    client: httpx.AsyncClient,
    url: str,
    *,
    limiter: _AsyncRateLimiter | None = None,
) -> tuple[str | None, dict[str, Any]]:
    """
    Teste si une URL est un vrai portail WebDelib.
    Retourne (final_url, meta) ou (None, meta).
    """
    if limiter:
        await limiter.wait()
    meta: dict[str, Any] = {"checked": []}
    try:
        resp = await client.get(url, timeout=settings.http_timeout_seconds, follow_redirects=True)
        final_url = normalize_url(str(resp.url))
        entry = {"url": url, "status": resp.status_code, "final_url": final_url}
        meta["checked"].append(entry)

        if resp.status_code != 200:
            return None, meta

        # Vérification stricte : l'URL finale OU le HTML doivent confirmer WebDelib
        if _is_real_webdelib(final_url, resp.text):
            return final_url, meta

        # Pas un vrai portail WebDelib
        return None, meta

    except Exception:
        return None, meta


async def _search_candidates_ddg(commune: Commune, max_results: int = 5) -> list[str]:
    """
    Recherche DDG ciblée sur WebDelib uniquement.
    On réduit les queries pour ne chercher que du WebDelib, pas des pages
    génériques de communes.
    """
    if not settings.phase1_enable_ddg:
        return []

    from duckduckgo_search import DDGS

    queries = [
        f'site:webdelib.fr "{commune.nom}"',
        f'site:webdelibplus.fr "{commune.nom}"',
        f'"webdelibplus" "{commune.nom}"',
    ]

    def _ddg_search():
        found = []
        with DDGS() as ddgs:
            for q in queries:
                try:
                    for r in ddgs.text(q, max_results=max_results):
                        u = r.get("href") or r.get("url")
                        if not u:
                            continue
                        u = normalize_url(u)
                        # Pré-filtre : ne garder que les URLs qui sentent le WebDelib
                        if _is_real_webdelib(u):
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
    """Retourne le premier portail WebDelib accessible parmi les candidats."""
    meta: dict[str, Any] = {"checked": []}
    for u in candidate_urls:
        final_url, test_meta = await _test_url(client, u, limiter=limiter)
        meta["checked"].extend(test_meta.get("checked", []))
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
    """Traite une commune. Retourne None si aucun portail WebDelib trouvé."""
    cid = _commune_id(c)
    logger.info(f"Traitement: {c.nom} (INSEE: {c.code_insee})")

    # 1) Patterns directs (rapide, fiable)
    patterns = _generate_url_patterns(c)
    final_url, meta = await _pick_accessible_portal(patterns, client, limiter=http_limiter)

    # 2) Fallback DDG si aucun pattern n'a marché
    if not final_url and settings.phase1_enable_ddg:
        ddg_urls: list[str] = []
        if ddg_sem:
            async with ddg_sem:
                ddg_urls = await _search_candidates_ddg(c)
        else:
            ddg_urls = await _search_candidates_ddg(c)

        # Dédoublonner vs les patterns déjà testés
        seen = {normalize_url(p) for p in patterns}
        uniq = [u for u in ddg_urls if normalize_url(u) not in seen]

        if uniq:
            final_url, meta2 = await _pick_accessible_portal(uniq, client, limiter=http_limiter)
            meta["checked"].extend(meta2.get("checked", []))

    if not final_url:
        logger.debug(f"Aucun portail WebDelib pour {c.nom}")
        return None

    logger.info(f"✅ WebDelib trouvé pour {c.nom}: {final_url}")
    now = utcnow_iso()

    # Ne garder que les checked avec status 200 (allège le JSON)
    clean_checked = [
        ch for ch in meta.get("checked", [])
        if isinstance(ch, dict) and ch.get("status") == 200
    ]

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
            "kind": "webdelib",
        },
        "validation": {
            "rule": "webdelib_confirmed",
            "checked_at": now,
            "details": {"checked": clean_checked},
        },
        "status": "active",
        "first_seen_at": now,
        "last_checked_at": now,
    }


async def run_phase1_async(limit_communes: int | None = None):
    """Phase1 asynchrone pour toutes les communes."""
    logging.basicConfig(level=logging.INFO, format="%(levelname)s:%(name)s:%(message)s")
    logger.info("Démarrage de la phase1 asynchrone")

    settings.ensure_dirs()
    out_path = settings.phase1_json_path
    limit = limit_communes if limit_communes is not None else settings.phase1_limit_communes

    # Charger les portails existants (pour préserver first_seen_at)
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
        logger.info(f"Aucun fichier existant à {out_path}, création d'un nouveau.")
    except Exception as e:
        logger.error(f"Erreur lecture fichier existant: {e}")

    communes = list(iter_communes(limit=limit))
    logger.info(f"Traitement de {len(communes)} communes...")

    http_limiter = _AsyncRateLimiter(settings.http_rate_limit_rps)
    ddg_sem = asyncio.Semaphore(max(1, int(settings.phase1_ddg_concurrency)))
    commune_sem = asyncio.Semaphore(max(1, int(settings.phase1_concurrency)))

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
            if entry:
                found_count += 1
                cid = entry["commune_id"]
                # Préserver first_seen_at si déjà connu
                if cid in existing_by_commune:
                    entry["first_seen_at"] = existing_by_commune[cid].get("first_seen_at") or entry["first_seen_at"]
                existing_by_commune[cid] = entry
                logger.info(f"Portail ({found_count}): {entry['commune']['nom']} -> {entry['portal']['final_url']}")

    write_json_atomic(out_path, list(existing_by_commune.values()))
    logger.info(f"Phase1 terminée. Communes: {len(communes)}, Portails: {len(existing_by_commune)} (nouveaux: {found_count})")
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
