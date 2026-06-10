import asyncio
import json
import logging
import re
import time
import unicodedata
from dataclasses import dataclass
from datetime import datetime, timedelta, timezone
from html import unescape
from typing import Any
from urllib.parse import urljoin, urlparse

import httpx
from duckduckgo_search import DDGS

from app.core.settings import settings
from app.core.utils import normalize_url, sha256_hex, url_origin, utcnow_iso, write_json_atomic
from app.scrapers.portal_rules import is_webdelib_url
from app.services.communes import Commune, iter_communes

IDF_DEPARTMENTS = {"75", "77", "78", "91", "92", "93", "94", "95"}
STOPWORDS = {"de", "des", "du", "la", "le", "les", "sur", "sous", "l", "d", "en", "aux"}
PROBE_HTML_PREVIEW_BYTES_DEFAULT = 48_000

CANONICAL_PATH_MARKERS = [
    "/recueil-des-actes-administratifs",
    "/conseil-municipal/deliberations",
    "/deliberations-et-arretes",
    "/deliberations-et-decisions",
    "/actes-administratifs",
    "/webdelibplus",
    "/webdelib",
    "/deliberations",
    "/deliberation",
    "/arretes",
    "/arrete",
    "/decisions",
    "/decision",
    "/actes",
]

COMMON_PORTAL_PATHS = [
    "/webdelibplus",
    "/webdelib",
    "/deliberations",
    "/deliberation",
    "/deliberations-et-arretes",
    "/actes-administratifs",
    "/arretes",
    "/arrete",
    "/decisions",
    "/recueil-des-actes-administratifs",
    "/conseil-municipal/deliberations",
    "/mairie/actes-administratifs",
    "/mairie/deliberations",
]

DEDICATED_SUBDOMAINS = [
    "webdelib",
    "delib",
    "deliberations",
    "actes",
    "arretes",
]

OFFICIAL_HOST_PREFIXES = [
    "",
    "www.",
    "ville-",
    "www.ville-",
    "mairie-",
    "www.mairie-",
    "commune-",
    "www.commune-",
    "commune-de-",
    "www.commune-de-",
]

QUERY_PORTAL_TERMS = [
    "webdelib",
    "webdelibplus",
    "délibérations",
    "actes administratifs",
    "arrêtés",
    "conseil municipal délibérations",
]

ANCHOR_RE = re.compile(
    r"<a\b[^>]*href\s*=\s*[\"']([^\"'#>]+)[\"'][^>]*>(.*?)</a>",
    flags=re.IGNORECASE | re.DOTALL,
)
TAG_RE = re.compile(r"<[^>]+>", flags=re.DOTALL)
WHITESPACE_RE = re.compile(r"\s+")


@dataclass(frozen=True)
class CandidateSpec:
    url: str
    source: str
    priority: int
    allow_http_fallback: bool = False
    ddg_title: str = ""
    ddg_body: str = ""
    discover_links: bool = False


@dataclass
class ProbeOutcome:
    accepted_url: str | None
    accept_score: int
    portal_kind: str | None
    meta: dict[str, Any]


@dataclass(frozen=True)
class LinkSpec:
    url: str
    score: int
    label: str = ""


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


# -----------------------------
# Normalisation / utilitaires
# -----------------------------

def _ascii_fold(value: str | None) -> str:
    if not value:
        return ""
    return unicodedata.normalize("NFD", value).encode("ascii", "ignore").decode("utf-8")


def _slugify(name: str) -> str:
    text = _ascii_fold(name).lower()
    text = text.replace("'", "-").replace("’", "-")
    text = re.sub(r"\s+", "-", text)
    text = re.sub(r"[^a-z0-9-]", "", text)
    text = re.sub(r"-{2,}", "-", text).strip("-")
    return text


def _normalize_match_text(value: str | None) -> str:
    txt = _ascii_fold(value).lower()
    txt = txt.replace("/", " ").replace("_", " ").replace("-", " ").replace(".", " ")
    txt = re.sub(r"[^a-z0-9\s]", " ", txt)
    txt = re.sub(r"\s+", " ", txt).strip()
    return txt


def _slug_variants(name: str) -> list[str]:
    base = _slugify(name)
    if not base:
        return []

    tokens = [t for t in base.split("-") if t]
    tokens_no_stop = [t for t in tokens if t not in STOPWORDS]

    variants: set[str] = {base, base.replace("-", "")}
    if tokens_no_stop and tokens_no_stop != tokens:
        variants.add("-".join(tokens_no_stop))
        variants.add("".join(tokens_no_stop))

    def _add_saint_alias(parts: list[str]) -> None:
        if not parts:
            return
        head, *tail = parts
        if head == "saint":
            variants.add("-".join(["st", *tail]))
            variants.add("".join(["st", *tail]))
        elif head == "sainte":
            variants.add("-".join(["ste", *tail]))
            variants.add("".join(["ste", *tail]))

    _add_saint_alias(tokens)
    _add_saint_alias(tokens_no_stop)

    return sorted(v for v in variants if v)


def _commune_id(c: Commune) -> str:
    return sha256_hex(f"{c.code_insee}|{c.nom.lower().strip()}")


def _department_code(code_insee: str | None) -> str | None:
    if not code_insee:
        return None
    code = str(code_insee).strip().upper()
    if len(code) >= 3 and code[:2] in {"97", "98"}:
        return code[:3]
    if len(code) >= 2 and code[:2] in {"2A", "2B"}:
        return code[:2]
    if len(code) >= 2:
        return code[:2]
    return None


def _is_idf_commune(commune: Commune) -> bool:
    dept = _department_code(commune.code_insee)
    return dept in IDF_DEPARTMENTS


def _setting_int(name: str, default: int) -> int:
    try:
        return int(getattr(settings, name, default))
    except Exception:
        return default


def _setting_float(name: str, default: float) -> float:
    try:
        return float(getattr(settings, name, default))
    except Exception:
        return default


def _probe_timeout() -> httpx.Timeout:
    total = max(1.0, _setting_float("http_timeout_seconds", 10.0))
    short = min(total, 5.0)
    return httpx.Timeout(total, connect=short, read=short, write=short, pool=short)


def _trim_html_text(html: str | None) -> str:
    if not html:
        return ""
    txt = TAG_RE.sub(" ", html)
    txt = unescape(txt)
    txt = WHITESPACE_RE.sub(" ", txt).strip()
    return txt[:8_000]


def _extract_html_title(html: str | None) -> str:
    if not html:
        return ""
    match = re.search(r"<title[^>]*>(.*?)</title>", html, flags=re.IGNORECASE | re.DOTALL)
    if not match:
        return ""
    title = TAG_RE.sub(" ", match.group(1))
    title = WHITESPACE_RE.sub(" ", unescape(title)).strip()
    return title[:300]


def _portal_base_url(url: str) -> str:
    """Canonicalize a portal URL to a stable base used for IDs and persistence."""
    normalized = normalize_url(url)
    parsed = urlparse(normalized)
    host = parsed.netloc.lower()
    if not host:
        return normalized

    scheme = (parsed.scheme or "https").lower()
    path = parsed.path or ""
    lower_path = path.lower()

    for marker in CANONICAL_PATH_MARKERS:
        idx = lower_path.find(marker)
        if idx >= 0:
            end = idx + len(marker)
            return normalize_url(f"{scheme}://{host}{path[:end]}")

    if _is_dedicated_portal_host(normalized):
        return normalize_url(url_origin(f"{scheme}://{host}"))

    if lower_path and lower_path != "/":
        return normalize_url(f"{scheme}://{host}{path}")

    return normalize_url(url_origin(f"{scheme}://{host}"))


def _portal_id(final_url: str) -> str:
    return sha256_hex(_portal_base_url(final_url))


# -----------------------------
# Heuristiques de détection
# -----------------------------

def _is_dedicated_portal_host(url: str) -> bool:
    parsed = urlparse(url)
    host = parsed.netloc.lower()
    host_no_www = host[4:] if host.startswith("www.") else host
    return (
        host_no_www.endswith(".webdelibplus.fr")
        or host_no_www.endswith(".webdelib.fr")
        or host_no_www.startswith("webdelib.")
        or host_no_www.startswith("delib.")
        or host_no_www.startswith("deliberations.")
        or host_no_www.startswith("actes.")
        or host_no_www.startswith("arretes.")
    )


def _domain_token_score(commune: Commune, final_url: str) -> int:
    parsed = urlparse(final_url)
    host = parsed.netloc.lower()
    host_no_www = host[4:] if host.startswith("www.") else host
    host_norm = _normalize_match_text(host_no_www)
    host_compact = host_norm.replace(" ", "")

    best = 0
    for variant in _slug_variants(commune.nom):
        if len(variant) < 4:
            continue
        variant_norm = _normalize_match_text(variant)
        if not variant_norm:
            continue
        variant_compact = variant_norm.replace(" ", "")

        for prefix in ("", "ville", "mairie", "commune", "communede"):
            candidate = (prefix + variant_compact) if prefix else variant_compact
            if host_compact == candidate:
                best = max(best, 3)
            if host_compact.startswith(candidate):
                best = max(best, 3)
            if candidate in host_compact:
                best = max(best, 2)

        if variant_compact == host_compact:
            best = max(best, 3)
        elif variant_compact in host_compact:
            best = max(best, 2)

    return best


def _commune_signal_score(
    commune: Commune,
    final_url: str,
    html: str | None,
    title: str | None,
    extra_text: str = "",
) -> int:
    haystack = _normalize_match_text(
        "\n".join(
            filter(
                None,
                [final_url, title or "", extra_text, _trim_html_text((html or "")[:16_000])],
            )
        )
    )
    if not haystack:
        return 0

    score = 0
    full_name = _normalize_match_text(commune.nom)
    if full_name and full_name in haystack:
        score += 2

    for variant in _slug_variants(commune.nom):
        variant_txt = _normalize_match_text(variant)
        if not variant_txt or len(variant_txt) < 4:
            continue
        if variant_txt in haystack:
            score += 1
            break

    for cp in commune.codes_postaux or []:
        cp_str = str(cp).strip()
        if cp_str and cp_str in haystack:
            score += 1
            break

    return score


def _path_signal_score(url: str) -> int:
    parsed = urlparse(url)
    host = parsed.netloc.lower()
    path = (parsed.path or "").lower().rstrip("/")
    host_no_www = host[4:] if host.startswith("www.") else host

    score = 0
    if host_no_www.endswith(".webdelibplus.fr"):
        score += 9
    elif host_no_www.endswith(".webdelib.fr"):
        score += 8

    if host_no_www.startswith("webdelib."):
        score += 7
    elif host_no_www.startswith("delib."):
        score += 6
    elif host_no_www.startswith("deliberations."):
        score += 6
    elif host_no_www.startswith("actes."):
        score += 5
    elif host_no_www.startswith("arretes."):
        score += 5

    if "/webdelibplus" in path:
        score += 8
    elif "/webdelib" in path:
        score += 7
    elif "/recueil-des-actes-administratifs" in path:
        score += 6
    elif "/actes-administratifs" in path:
        score += 6
    elif "/deliberations-et-arretes" in path or "/deliberations-et-decisions" in path:
        score += 6
    elif "/conseil-municipal/deliberations" in path:
        score += 6
    elif "/deliberations" in path or "/deliberation" in path:
        score += 5
    elif "/arretes" in path or "/arrete" in path:
        score += 4
    elif "/decisions" in path or "/decision" in path:
        score += 3
    elif path == "/actes" or "/actes/" in path:
        score += 2
    elif "/conseil-municipal" in path:
        score += 1

    return score


def _content_keyword_score(title: str | None, html: str | None, extra_text: str = "") -> int:
    haystack = _normalize_match_text(
        "\n".join(filter(None, [title or "", extra_text, _trim_html_text((html or "")[:18_000])]))
    )
    if not haystack:
        return 0

    score = 0
    if "webdelibplus" in haystack:
        score += 9
    elif "webdelib" in haystack:
        score += 8

    if "recueil des actes administratifs" in haystack:
        score += 7
    elif "actes administratifs" in haystack:
        score += 6

    if "deliberations" in haystack or "deliberation" in haystack:
        score += 5

    if "arretes" in haystack or "arrete" in haystack:
        score += 4

    if "decisions" in haystack or "decision" in haystack:
        score += 3

    if "conseil municipal" in haystack:
        score += 2
    if "proces verbal" in haystack or "compte rendu" in haystack:
        score += 2

    return score


def _looks_like_civil_status_page(title: str | None, html: str | None, extra_text: str = "") -> bool:
    haystack = _normalize_match_text("\n".join(filter(None, [title or "", extra_text, _trim_html_text((html or "")[:12_000])])))
    civil_markers = [
        "acte de naissance",
        "acte de mariage",
        "acte de deces",
        "etat civil",
        "livret de famille",
        "copie integrale",
        "extrait d acte",
    ]
    admin_markers = ["actes administratifs", "recueil des actes administratifs", "deliberations", "arretes"]
    return any(m in haystack for m in civil_markers) and not any(m in haystack for m in admin_markers)


def _guess_portal_kind(final_url: str, title: str | None, html: str | None, extra_text: str = "") -> str:
    haystack = _normalize_match_text("\n".join(filter(None, [final_url, title or "", extra_text, _trim_html_text((html or "")[:8_000])])) )
    if "webdelibplus" in haystack or "webdelib" in haystack or is_webdelib_url(final_url):
        return "webdelib"
    if "recueil des actes administratifs" in haystack or "actes administratifs" in haystack:
        return "actes_administratifs"
    if "deliberations" in haystack or "deliberation" in haystack:
        return "deliberations"
    if "arretes" in haystack or "arrete" in haystack:
        return "arretes"
    if "decisions" in haystack or "decision" in haystack:
        return "decisions"
    return "documents_administratifs"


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
        or "consultation des actes" in h
        or "consultation des deliberations" in h
    )


def _accept_portal(
    commune: Commune,
    final_url: str,
    html: str | None,
    title: str | None,
    extra_text: str = "",
) -> tuple[bool, int, str, str]:
    if not final_url:
        return False, 0, "unknown", "missing_final_url"

    normalized_final = _portal_base_url(final_url)
    parsed = urlparse(normalized_final)
    path = (parsed.path or "").lower().rstrip("/")
    is_root = path in {"", "/"}

    host_score = _domain_token_score(commune, normalized_final)
    commune_score = _commune_signal_score(commune, normalized_final, html, title, extra_text=extra_text)
    path_score = _path_signal_score(normalized_final)
    content_score = _content_keyword_score(title, html, extra_text=extra_text)
    webdelib_shell = is_webdelib_url(normalized_final) or _looks_like_webdelib_html(html)
    dedicated_host = _is_dedicated_portal_host(normalized_final)
    civil_status = _looks_like_civil_status_page(title, html, extra_text=extra_text)
    portal_kind = _guess_portal_kind(normalized_final, title, html, extra_text=extra_text)

    if civil_status and path_score <= 2 and content_score < 7:
        return False, host_score + commune_score + path_score + content_score, portal_kind, "looks_like_civil_status"

    if webdelib_shell and (host_score >= 1 or commune_score >= 1 or path_score >= 6):
        score = 100 + host_score * 4 + commune_score * 3 + path_score + content_score
        return True, score, "webdelib", "webdelib_match"

    if dedicated_host and (content_score >= 2 or path_score >= 5) and (host_score >= 1 or commune_score >= 1):
        score = 85 + host_score * 4 + commune_score * 3 + path_score + content_score
        return True, score, portal_kind, "dedicated_portal_host"

    if is_root:
        return False, host_score + commune_score + path_score + content_score, portal_kind, "root_page_requires_link_discovery"

    if path_score >= 6 and (host_score >= 1 or commune_score >= 1):
        score = 70 + host_score * 4 + commune_score * 3 + path_score + content_score
        return True, score, portal_kind, "strong_path_match"

    if path_score >= 4 and content_score >= 4 and (host_score >= 1 or commune_score >= 1):
        score = 60 + host_score * 4 + commune_score * 3 + path_score + content_score
        return True, score, portal_kind, "path_plus_content_match"

    if content_score >= 9 and host_score >= 2 and commune_score >= 1:
        score = 55 + host_score * 4 + commune_score * 3 + path_score + content_score
        return True, score, portal_kind, "strong_content_match"

    return False, host_score + commune_score + path_score + content_score, portal_kind, "commune_or_portal_signal_too_weak"


# -----------------------------
# Génération des candidats
# -----------------------------

def _base_official_host_candidates(commune: Commune) -> list[str]:
    variants = _slug_variants(commune.nom)
    seen: set[str] = set()
    hosts: list[str] = []

    def _add(host: str) -> None:
        if host in seen:
            return
        seen.add(host)
        hosts.append(host)

    for slug in variants:
        if not slug:
            continue
        for prefix in OFFICIAL_HOST_PREFIXES:
            _add(f"https://{prefix}{slug}.fr")

    return hosts


def _generate_candidate_specs(commune: Commune) -> list[CandidateSpec]:
    """Generate prioritized candidates for any IDF portal page, not only WebDelib."""
    variants = _slug_variants(commune.nom)
    candidates: list[CandidateSpec] = []
    seen: set[str] = set()

    def _add(url: str, priority: int, source: str, discover_links: bool = False) -> None:
        probe_url = _portal_base_url(url)
        if probe_url in seen:
            return
        seen.add(probe_url)
        candidates.append(
            CandidateSpec(
                url=probe_url,
                source=source,
                priority=priority,
                allow_http_fallback=probe_url.startswith("https://"),
                discover_links=discover_links,
            )
        )

    # 1) Candidats très forts : portails dédiés / sous-domaines.
    for slug in variants:
        _add(f"https://{slug}.webdelibplus.fr", 170, "direct:webdelib_host")
        _add(f"https://{slug}.webdelib.fr", 168, "direct:webdelib_host")
        _add(f"https://www.{slug}.webdelibplus.fr", 166, "direct:webdelib_host")
        _add(f"https://www.{slug}.webdelib.fr", 164, "direct:webdelib_host")

        for sub, base_priority in (("webdelib", 160), ("delib", 156), ("deliberations", 152), ("actes", 148), ("arretes", 144)):
            _add(f"https://{sub}.{slug}.fr", base_priority, f"direct:subdomain:{sub}")

    # 2) Pages usuelles sur domaine officiel simple.
    for slug in variants:
        for host in (f"https://{slug}.fr", f"https://www.{slug}.fr"):
            for idx, path in enumerate(COMMON_PORTAL_PATHS):
                _add(f"{host}{path}", 138 - idx, "direct:common_path")

    # 3) Homepages probables avec découverte de liens internes.
    for idx, host in enumerate(_base_official_host_candidates(commune)):
        priority = 132 - idx
        if priority < 90:
            priority = 90
        _add(host, priority, "direct:homepage", discover_links=True)

    # 4) Mutualisation départementale encore utile pour WebDelib.
    dept = _department_code(commune.code_insee)
    if dept:
        _add(f"https://actes.cc-{dept.lower()}.webdelibplus.fr", 88, "direct:dept_mutualized")
        _add(f"https://actes.cc-{dept.lower()}.webdelib.fr", 86, "direct:dept_mutualized")

    candidates.sort(key=lambda c: c.priority, reverse=True)
    return candidates


# -----------------------------
# HTTP probing
# -----------------------------
async def _probe_once(
    client: httpx.AsyncClient,
    url: str,
    *,
    limiter: _AsyncRateLimiter | None = None,
) -> dict[str, Any]:
    if limiter:
        await limiter.wait()

    meta: dict[str, Any] = {"checked": [], "rejected": []}
    preview_limit = max(4_096, _setting_int("phase1_probe_read_bytes", PROBE_HTML_PREVIEW_BYTES_DEFAULT))
    attempt: dict[str, Any] = {"url": url}

    try:
        preview = b""
        async with client.stream("GET", url, timeout=_probe_timeout(), follow_redirects=True) as resp:
            final_url = normalize_url(str(resp.url))
            content_type = (resp.headers.get("content-type") or "").lower()
            attempt.update(
                {
                    "status": resp.status_code,
                    "final_url": final_url,
                    "content_type": content_type,
                }
            )

            should_read_text = (
                resp.status_code == 200
                and (
                    "text" in content_type
                    or "html" in content_type
                    or "xml" in content_type
                    or content_type == ""
                )
            )
            read_limit = preview_limit if should_read_text else 512

            async for chunk in resp.aiter_bytes():
                if not chunk:
                    continue
                remaining = read_limit - len(preview)
                if remaining <= 0:
                    break
                preview += chunk[:remaining]
                if len(preview) >= read_limit:
                    break

        text = preview.decode("utf-8", errors="ignore") if preview else ""
        attempt["title"] = _extract_html_title(text)
        meta["checked"].append(attempt)
        return {
            "final_url": attempt.get("final_url"),
            "status": attempt.get("status"),
            "html": text,
            "title": attempt.get("title") or "",
            "meta": meta,
            "transport_error": False,
        }
    except httpx.TransportError as e:
        meta["rejected"].append({"url": url, "reason": f"transport_error:{type(e).__name__}"})
        return {
            "final_url": None,
            "status": None,
            "html": "",
            "title": "",
            "meta": meta,
            "transport_error": True,
        }
    except Exception as e:
        meta["rejected"].append({"url": url, "reason": f"http_error:{type(e).__name__}"})
        return {
            "final_url": None,
            "status": None,
            "html": "",
            "title": "",
            "meta": meta,
            "transport_error": False,
        }


def _extract_link_specs(commune: Commune, base_url: str, html: str | None, *, limit: int = 10) -> list[LinkSpec]:
    if not html:
        return []

    specs: list[LinkSpec] = []
    seen: set[str] = set()
    excerpt = html[:80_000]

    for href, raw_label in ANCHOR_RE.findall(excerpt):
        href = unescape(href or "").strip()
        if not href or href.startswith(("#", "javascript:", "mailto:", "tel:")):
            continue

        absolute = normalize_url(urljoin(base_url, href))
        parsed = urlparse(absolute)
        if parsed.scheme not in {"http", "https"}:
            continue

        lower_url = absolute.lower()
        if lower_url.endswith((".pdf", ".doc", ".docx", ".xls", ".xlsx", ".zip")):
            continue

        label = WHITESPACE_RE.sub(" ", TAG_RE.sub(" ", unescape(raw_label or ""))).strip()
        label = label[:250]

        score = _path_signal_score(absolute)
        score += _content_keyword_score(label, None)
        score += _domain_token_score(commune, absolute) * 2
        score += _commune_signal_score(commune, absolute, None, label)

        if score <= 0:
            continue

        portal_base = _portal_base_url(absolute)
        if portal_base in seen:
            continue
        seen.add(portal_base)
        specs.append(LinkSpec(url=portal_base, score=score, label=label))

    specs.sort(key=lambda s: s.score, reverse=True)
    return specs[:limit]


async def _test_candidate(
    commune: Commune,
    candidate: CandidateSpec,
    client: httpx.AsyncClient,
    *,
    limiter: _AsyncRateLimiter | None = None,
) -> ProbeOutcome:
    meta: dict[str, Any] = {"checked": [], "rejected": []}
    requested_url = candidate.url
    extra_text = "\n".join(filter(None, [candidate.ddg_title, candidate.ddg_body]))

    async def _attempt(url: str, source: str) -> dict[str, Any]:
        probe = await _probe_once(client, url, limiter=limiter)
        checked = probe["meta"].get("checked", [])
        rejected = probe["meta"].get("rejected", [])
        for item in checked:
            item["source"] = source
            item["priority"] = candidate.priority
        for item in rejected:
            item["source"] = source
            item["priority"] = candidate.priority
        meta["checked"].extend(checked)
        meta["rejected"].extend(rejected)

        final_url = probe.get("final_url")
        status = probe.get("status")
        html = probe.get("html")
        title = probe.get("title")

        if status != 200 or not final_url:
            reason = "status_not_200" if status is not None else "no_response"
            meta["rejected"].append(
                {
                    "url": url,
                    "final_url": final_url,
                    "reason": reason,
                    "source": source,
                    "priority": candidate.priority,
                }
            )
            return {
                "accepted_url": None,
                "score": 0,
                "reason": reason,
                "kind": None,
                "html": html,
                "title": title,
                "final_url": final_url,
                "transport_error": probe.get("transport_error", False),
            }

        final_portal_url = _portal_base_url(final_url)
        accepted, score, kind, reason = _accept_portal(
            commune,
            final_portal_url,
            html,
            title,
            extra_text=extra_text,
        )
        if accepted:
            return {
                "accepted_url": final_portal_url,
                "score": score,
                "reason": reason,
                "kind": kind,
                "html": html,
                "title": title,
                "final_url": final_portal_url,
                "transport_error": False,
            }

        meta["rejected"].append(
            {
                "url": url,
                "final_url": final_portal_url,
                "reason": reason,
                "source": source,
                "priority": candidate.priority,
                "title": title,
            }
        )
        return {
            "accepted_url": None,
            "score": score,
            "reason": reason,
            "kind": kind,
            "html": html,
            "title": title,
            "final_url": final_portal_url,
            "transport_error": False,
        }

    attempt = await _attempt(requested_url, candidate.source)
    if attempt["accepted_url"]:
        return ProbeOutcome(
            accepted_url=attempt["accepted_url"],
            accept_score=int(attempt["score"]),
            portal_kind=attempt["kind"],
            meta=meta,
        )

    should_try_http = (
        candidate.allow_http_fallback
        and requested_url.startswith("https://")
        and meta["checked"] == []
    )
    if should_try_http:
        http_attempt = await _attempt(requested_url.replace("https://", "http://", 1), f"{candidate.source}:http_fallback")
        if http_attempt["accepted_url"]:
            return ProbeOutcome(
                accepted_url=http_attempt["accepted_url"],
                accept_score=int(http_attempt["score"]),
                portal_kind=http_attempt["kind"],
                meta=meta,
            )
        if (http_attempt.get("html") or "") and candidate.discover_links:
            attempt = http_attempt

    if candidate.discover_links and (attempt.get("html") or ""):
        discovered = _extract_link_specs(
            commune,
            attempt.get("final_url") or requested_url,
            attempt.get("html") or "",
            limit=max(4, _setting_int("phase1_discovered_link_limit", 8)),
        )
        if discovered:
            sub_candidates = [
                CandidateSpec(
                    url=link.url,
                    source=f"{candidate.source}:link",
                    priority=max(1, candidate.priority - idx - 1),
                    allow_http_fallback=link.url.startswith("https://"),
                    ddg_title=link.label,
                    ddg_body="",
                    discover_links=False,
                )
                for idx, link in enumerate(discovered)
            ]
            # Ne relance pas la découverte de liens en cascade.
            results = await asyncio.gather(
                *[
                    _test_candidate(
                        commune,
                        sub_candidate,
                        client,
                        limiter=limiter,
                    )
                    for sub_candidate in sub_candidates
                ]
            )
            accepted = []
            for outcome in results:
                meta["checked"].extend(outcome.meta.get("checked", []))
                meta["rejected"].extend(outcome.meta.get("rejected", []))
                if outcome.accepted_url:
                    accepted.append(outcome)
            if accepted:
                accepted.sort(key=lambda o: o.accept_score, reverse=True)
                return accepted[0]

    return ProbeOutcome(accepted_url=None, accept_score=int(attempt["score"] or 0), portal_kind=None, meta=meta)


async def _pick_accessible_portal(
    commune: Commune,
    candidate_specs: list[CandidateSpec],
    client: httpx.AsyncClient,
    *,
    limiter: _AsyncRateLimiter | None = None,
) -> tuple[str | None, str | None, dict[str, Any]]:
    """Probe candidates in small concurrent batches and stop on first strong match."""
    meta: dict[str, Any] = {"checked": [], "rejected": []}
    if not candidate_specs:
        return None, None, meta

    probe_concurrency = max(1, _setting_int("phase1_probe_concurrency", 6))

    for start in range(0, len(candidate_specs), probe_concurrency):
        batch = candidate_specs[start:start + probe_concurrency]
        results = await asyncio.gather(
            *[_test_candidate(commune, candidate, client, limiter=limiter) for candidate in batch]
        )

        accepted: list[ProbeOutcome] = []
        for outcome in results:
            meta["checked"].extend(outcome.meta.get("checked", []))
            meta["rejected"].extend(outcome.meta.get("rejected", []))
            if outcome.accepted_url:
                accepted.append(outcome)

        if accepted:
            accepted.sort(key=lambda o: o.accept_score, reverse=True)
            best = accepted[0]
            return best.accepted_url, best.portal_kind, meta

    return None, None, meta


# -----------------------------
# Recherche DDG
# -----------------------------
async def _search_candidates_ddg(commune: Commune, max_results: int | None = None) -> list[dict[str, str]]:
    """DuckDuckGo fallback, élargi à tout type de portail public."""
    if not settings.phase1_enable_ddg:
        return []

    cp = ""
    if commune.codes_postaux:
        cp = str(commune.codes_postaux[0]).strip()

    queries: list[str] = []
    for term in QUERY_PORTAL_TERMS:
        queries.append(f'"{commune.nom}" {term}')
    queries.append(f'"{commune.nom}" site:.fr délibérations')
    queries.append(f'"{commune.nom}" site:.fr "actes administratifs"')
    if cp:
        queries.append(f'"{commune.nom}" "{cp}" délibérations')
        queries.append(f'"{commune.nom}" "{cp}" "actes administratifs"')

    per_query = max(1, max_results or _setting_int("phase1_ddg_max_results", 5))

    def _ddg_search() -> list[dict[str, str]]:
        found: list[dict[str, str]] = []
        seen: set[str] = set()
        with DDGS() as ddgs:
            for q in queries:
                try:
                    for r in ddgs.text(q, max_results=per_query):
                        raw_url = r.get("href") or r.get("url")
                        if not raw_url:
                            continue
                        raw_url = normalize_url(raw_url)
                        probe_url = _portal_base_url(raw_url)
                        if not probe_url or probe_url in seen:
                            continue
                        seen.add(probe_url)
                        found.append(
                            {
                                "url": probe_url,
                                "raw_url": raw_url,
                                "title": (r.get("title") or "").strip(),
                                "body": (r.get("body") or r.get("snippet") or r.get("description") or "").strip(),
                                "query": q,
                            }
                        )
                except Exception:
                    continue
        return found

    loop = asyncio.get_running_loop()
    return await loop.run_in_executor(None, _ddg_search)


def _score_ddg_candidate(commune: Commune, result: dict[str, str]) -> int:
    url = result.get("url") or ""
    title = result.get("title") or ""
    body = result.get("body") or ""

    score = 0
    score += _path_signal_score(url) * 2
    score += _domain_token_score(commune, url) * 6
    score += _commune_signal_score(commune, url, body, title)
    score += _content_keyword_score(title, body)

    parsed = urlparse(url)
    path = (parsed.path or "").strip()
    if not path or path == "/":
        score += 2  # bon candidat pour la découverte de liens sur le site officiel

    return score


def _build_ddg_candidate_specs(commune: Commune, results: list[dict[str, str]]) -> list[CandidateSpec]:
    if not results:
        return []

    limit = max(1, _setting_int("phase1_ddg_candidate_cap", 12))
    ranked = sorted(results, key=lambda r: _score_ddg_candidate(commune, r), reverse=True)

    specs: list[CandidateSpec] = []
    seen: set[str] = set()
    for idx, result in enumerate(ranked[:limit]):
        url = result.get("url") or ""
        if not url or url in seen:
            continue
        seen.add(url)
        path = (urlparse(url).path or "").strip()
        discover_links = (not path or path == "/") and _domain_token_score(commune, url) >= 1
        specs.append(
            CandidateSpec(
                url=url,
                source=f"ddg:{result.get('query', '')}",
                priority=max(10, 100 - idx),
                allow_http_fallback=url.startswith("https://"),
                ddg_title=result.get("title") or "",
                ddg_body=result.get("body") or "",
                discover_links=discover_links,
            )
        )
    return specs


# -----------------------------
# Traitement commune / exécution
# -----------------------------
async def _process_commune(
    c: Commune,
    client: httpx.AsyncClient,
    *,
    http_limiter: _AsyncRateLimiter | None = None,
    ddg_sem: asyncio.Semaphore | None = None,
) -> dict[str, Any] | None:
    logger = logging.getLogger("phase1")
    cid = _commune_id(c)
    logger.info("Traitement de la commune: %s (INSEE: %s)", c.nom, c.code_insee)

    direct_candidates = _generate_candidate_specs(c)
    final_url, portal_kind, meta = await _pick_accessible_portal(c, direct_candidates, client, limiter=http_limiter)

    if not final_url and settings.phase1_enable_ddg:
        ddg_results: list[dict[str, str]] = []
        if ddg_sem:
            async with ddg_sem:
                ddg_results = await _search_candidates_ddg(c)
        else:
            ddg_results = await _search_candidates_ddg(c)

        ddg_candidates = _build_ddg_candidate_specs(c, ddg_results)
        if ddg_candidates:
            final_url, portal_kind, meta2 = await _pick_accessible_portal(c, ddg_candidates, client, limiter=http_limiter)
            meta["checked"].extend(meta2.get("checked", []))
            meta["rejected"].extend(meta2.get("rejected", []))

    if not final_url:
        logger.warning("Aucun portail public pertinent trouvé pour %s", c.nom)
        return None

    logger.info("Portail trouvé pour %s: %s", c.nom, final_url)
    now = utcnow_iso()

    clean_details = {
        "checked": meta.get("checked", []),
        "rejected_sample": meta.get("rejected", [])[:30],
    }

    portal_payload: dict[str, Any] = {
        "final_url": final_url,
        "portal_id": _portal_id(final_url),
    }
    if portal_kind:
        portal_payload["kind"] = portal_kind

    return {
        "commune_id": cid,
        "commune": {
            "nom": c.nom,
            "code_insee": c.code_insee,
            "codes_postaux": c.codes_postaux,
        },
        "portal": portal_payload,
        "validation": {
            "rule": "accessible_only",
            "checked_at": now,
            "details": clean_details,
        },
        "status": "active",
        "first_seen_at": now,
        "last_checked_at": now,
    }


def _parse_iso_datetime(value: str | None) -> datetime | None:
    if not value:
        return None
    try:
        dt = datetime.fromisoformat(value.replace("Z", "+00:00"))
    except Exception:
        return None
    if dt.tzinfo is None:
        dt = dt.replace(tzinfo=timezone.utc)
    return dt


def _should_recheck(existing_entry: dict[str, Any]) -> bool:
    recheck_days = _setting_float("phase1_recheck_days", 0.0)
    if recheck_days <= 0:
        return True

    last_checked = _parse_iso_datetime(
        existing_entry.get("last_checked_at")
        or ((existing_entry.get("validation") or {}).get("checked_at"))
    )
    if not last_checked:
        return True

    now = datetime.now(timezone.utc)
    return now - last_checked >= timedelta(days=recheck_days)


async def run_phase1_async(limit_communes: int | None = None):
    """Phase1 asynchrone pour l'Île-de-France, tout type de portail public confondu."""
    logging.basicConfig(level=logging.INFO, format="%(levelname)s:%(name)s:%(message)s")
    logger = logging.getLogger("phase1")
    logger.info("Démarrage de la phase1 asynchrone (Île-de-France, tout portail)")

    settings.ensure_dirs()
    out_path = settings.phase1_json_path  # on garde exactement le même JSON de sortie
    limit = limit_communes if limit_communes is not None else settings.phase1_limit_communes

    existing_by_commune: dict[str, dict[str, Any]] = {}
    try:
        with open(out_path, "r", encoding="utf-8") as f:
            existing = json.load(f)
            if isinstance(existing, list):
                for entry in existing:
                    cid = entry.get("commune_id")
                    if cid:
                        existing_by_commune[cid] = entry
    except FileNotFoundError:
        logger.info("Aucun fichier existant trouvé à %s, création d'un nouveau.", out_path)
    except Exception as e:
        logger.error("Erreur lecture fichier existant: %s", e)

    all_communes = [c for c in iter_communes(limit=None) if _is_idf_commune(c)]
    if limit is not None:
        all_communes = all_communes[:limit]

    logger.info("Communes Île-de-France retenues: %s", len(all_communes))

    http_limiter = _AsyncRateLimiter(settings.http_rate_limit_rps)
    ddg_sem = asyncio.Semaphore(max(1, int(settings.phase1_ddg_concurrency)))
    commune_sem = asyncio.Semaphore(max(1, int(settings.phase1_concurrency)))

    to_scan: list[Commune] = []
    skipped_recent = 0
    for commune in all_communes:
        cid = _commune_id(commune)
        existing_entry = existing_by_commune.get(cid)
        if existing_entry and not _should_recheck(existing_entry):
            skipped_recent += 1
            continue
        to_scan.append(commune)

    logger.info(
        "Communes à rescanner: %s / %s (ignorées car récentes: %s)",
        len(to_scan),
        len(all_communes),
        skipped_recent,
    )

    max_connections = max(20, _setting_int("phase1_concurrency", 10) * _setting_int("phase1_probe_concurrency", 6))
    limits = httpx.Limits(
        max_connections=max_connections,
        max_keepalive_connections=min(max_connections, 40),
    )

    found_count = 0
    async with httpx.AsyncClient(
        headers={"User-Agent": settings.user_agent},
        timeout=httpx.Timeout(_setting_float("http_timeout_seconds", 10.0)),
        follow_redirects=True,
        limits=limits,
    ) as client:
        async def _run_one(commune: Commune) -> dict[str, Any] | None:
            async with commune_sem:
                return await _process_commune(commune, client, http_limiter=http_limiter, ddg_sem=ddg_sem)

        tasks = [asyncio.create_task(_run_one(c)) for c in to_scan]
        scanned_count = 0
        for coro in asyncio.as_completed(tasks):
            scanned_count += 1
            entry = await coro
            if entry:
                found_count += 1
                cid = entry["commune_id"]
                if cid in existing_by_commune:
                    entry["first_seen_at"] = existing_by_commune[cid].get("first_seen_at") or entry["first_seen_at"]
                existing_by_commune[cid] = entry
                logger.info(
                    "✅ Portail trouvé (%s/%s rescannées): %s -> %s",
                    found_count,
                    max(1, len(to_scan)),
                    entry["commune"]["nom"],
                    entry["portal"]["final_url"],
                )

    ordered_entries = sorted(
        existing_by_commune.values(),
        key=lambda entry: ((entry.get("commune") or {}).get("code_insee") or "", (entry.get("commune") or {}).get("nom") or ""),
    )
    write_json_atomic(out_path, ordered_entries)
    logger.info(
        "Phase1 terminée. Communes IDF demandées: %s, rescannées: %s, ignorées récentes: %s, portails sauvegardés: %s (nouveaux/maj: %s)",
        len(all_communes),
        len(to_scan),
        skipped_recent,
        len(existing_by_commune),
        found_count,
    )
    return {
        "phase": 1,
        "scope": "ile_de_france_all_portals",
        "json_path": out_path,
        "communes_scanned": len(to_scan),
        "communes_requested": len(all_communes),
        "communes_skipped_recent": skipped_recent,
        "portals_saved": len(existing_by_commune),
        "finished_at": utcnow_iso(),
    }


def run_phase1(limit_communes: int | None = None) -> dict[str, Any]:
    """Wrapper synchrone pour CLI/API."""
    return asyncio.run(run_phase1_async(limit_communes=limit_communes))


if __name__ == "__main__":
    asyncio.run(run_phase1_async())
