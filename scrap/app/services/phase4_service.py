from __future__ import annotations

import asyncio
import json
import logging
import re
import sys
import threading
from concurrent.futures import ThreadPoolExecutor
from dataclasses import dataclass, field, asdict
from pathlib import Path
from typing import Any
from urllib.parse import urlparse

import httpx
from bs4 import BeautifulSoup
from fuzzywuzzy import fuzz

from app.core.job_state import job_state
from app.core.settings import settings
from app.core.utils import norm_text, sha256_hex, utcnow_iso
from app.models.db import SessionLocal
from app.models.tables import (
    WbccArrete,
    WbccArreteImmeuble,
    WbccImmeuble,
    WbccContact,
    WbccContactImmeuble,
    WbccCompany,
    WbccCompanyImmeuble,
    WbccCompanyContact,
    WbccHistory,
)
from app.services.address_enrich import ban_geocode
from app.services.crm_save_arrete_service import save_arrete_to_crm
from app.services.sirene_lookup import sirene_search_by_address, role_from_naf

_PHONE_RE = re.compile(r"(?:\+33|0)[1-9](?:[.\s-]?\d{2}){4}", re.IGNORECASE)
_EMAIL_RE = re.compile(r"[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}", re.IGNORECASE)
_CP_RE = re.compile(r"\b(\d{5})\b")
_PJ_HEADERS = {
    "User-Agent": (
        "Mozilla/5.0 (Windows NT 10.0; Win64; x64) "
        "AppleWebKit/537.36 (KHTML, like Gecko) "
        "Chrome/124.0.0.0 Safari/537.36"
    ),
    "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8",
    "Accept-Language": "fr-FR,fr;q=0.9,en-US;q=0.8,en;q=0.7",
    "Accept-Encoding": "gzip, deflate, br",
    "Referer": "https://www.google.fr/",
    "Upgrade-Insecure-Requests": "1",
    "Sec-Ch-Ua": '"Chromium";v="124", "Google Chrome";v="124", "Not-A.Brand";v="99"',
    "Sec-Ch-Ua-Mobile": "?0",
    "Sec-Ch-Ua-Platform": '"Windows"',
    "Sec-Fetch-Dest": "document",
    "Sec-Fetch-Mode": "navigate",
    "Sec-Fetch-Site": "none",
    "Sec-Fetch-User": "?1",
    "Cache-Control": "max-age=0",
    "Connection": "keep-alive",
    "DNT": "1",
}


# ═══════════════════════════════════════════════════════════════════════
#  DATA CLASSES
# ═══════════════════════════════════════════════════════════════════════

@dataclass
class EnrichedContact:
    """Contact enrichi unifié (personne ou entreprise)."""
    nom: str
    type: str = "ENTREPRISE"  # PERSONNE | ENTREPRISE | SYNDIC
    telephone: str | None = None
    email: str | None = None
    site_web: str | None = None
    adresse: str | None = None
    code_postal: str | None = None
    ville: str | None = None
    siren: str | None = None
    dirigeants: list[str] = field(default_factory=list)
    category: str | None = None
    rating: float | None = None
    reviews_count: int | None = None
    source: str = "UNKNOWN"
    source_url: str | None = None
    score: int = 0
    liaison: str | None = None


# ═══════════════════════════════════════════════════════════════════════
#  ÉTAPE 4.1 — NORMALISATION ADRESSE (BAN api-adresse.data.gouv.fr)
# ═══════════════════════════════════════════════════════════════════════

def normalize_address(address: str) -> dict[str, Any]:
    """
    Normalise une adresse via l'API BAN (adresse.data.gouv.fr).
    Retourne: adresse propre, latitude, longitude, code INSEE, code postal, ville.
    """
    logger = logging.getLogger("phase4")
    ban = ban_geocode(address)
    if not ban or ban.score is None or float(ban.score) < float(settings.ban_min_score):
        logger.warning(f"BAN: score trop bas ou pas de résultat pour '{address[:80]}'")
        return {
            "adresse_normalisee": address,
            "latitude": None,
            "longitude": None,
            "code_insee": None,
            "code_postal": None,
            "ville": None,
            "ban_score": float(ban.score) if ban and ban.score else None,
        }
    return {
        "adresse_normalisee": ban.label or address,
        "latitude": ban.lat,
        "longitude": ban.lon,
        "code_insee": ban.citycode_insee,
        "code_postal": ban.postcode,
        "ville": ban.city,
        "ban_score": float(ban.score) if ban.score else None,
    }


# ═══════════════════════════════════════════════════════════════════════
#  SERPAPI — bypass anti-bot pour PagesJaunes et Google Local
# ═══════════════════════════════════════════════════════════════════════

async def _search_via_serpapi_local(address: str, logger: logging.Logger) -> list[EnrichedContact]:
    """
    Utilise SerpAPI pour obtenir les résultats Google Local (Places) sans anti-bot.
    Nécessite SERPAPI_KEY dans les settings / .env.
    Gratuit : 100 requêtes/mois sur https://serpapi.com/
    """
    key = settings.serpapi_key
    if not key:
        return []

    logger.info(f"  SerpAPI Google Local: {address[:60]}")
    results: list[EnrichedContact] = []

    try:
        async with httpx.AsyncClient(timeout=httpx.Timeout(15)) as client:
            resp = await client.get(
                "https://serpapi.com/search.json",
                params={
                    "api_key": key,
                    "engine": "google_local",
                    "q": "",
                    "near": address,
                    "gl": "fr",
                    "hl": "fr",
                    "num": "20",
                },
            )
            if resp.status_code != 200:
                logger.warning(f"  SerpAPI erreur: {resp.status_code}")
                return []
            data = resp.json()
            for place in data.get("local_results", []):
                nom = (place.get("title") or "").strip()
                if not nom:
                    continue
                tel = _extract_phone(place.get("phone") or "")
                adresse = (place.get("address") or "").strip()
                site = (place.get("website") or "").strip()
                rating = place.get("rating")
                reviews = place.get("reviews")
                results.append(EnrichedContact(
                    nom=nom[:255],
                    type="ENTREPRISE",
                    telephone=tel,
                    adresse=adresse,
                    site_web=site or None,
                    source="SERPAPI_GOOGLE_LOCAL",
                    score=int(
                        (40 if tel else 0) +
                        (20 if site else 0) +
                        (10 if (rating or 0) >= 4 else 0) +
                        (10 if (reviews or 0) >= 10 else 0)
                    ),
                ))
            logger.info(f"  SerpAPI: {len(results)} résultats Google Local")
    except Exception as e:
        logger.warning(f"  SerpAPI erreur: {e}")

    return results


async def _search_pagesjaunes_via_serpapi(query: str, ville: str | None, logger: logging.Logger) -> list[EnrichedContact]:
    """
    Utilise SerpAPI pour chercher sur PagesJaunes via Google (site:pagesjaunes.fr).
    Bypasse complètement le blocage Cloudflare de PagesJaunes.
    """
    key = settings.serpapi_key
    if not key:
        return []

    search_q = f"site:pagesjaunes.fr {query}"
    if ville:
        search_q += f" {ville}"

    try:
        async with httpx.AsyncClient(timeout=httpx.Timeout(15)) as client:
            resp = await client.get(
                "https://serpapi.com/search.json",
                params={
                    "api_key": key,
                    "engine": "google",
                    "q": search_q,
                    "gl": "fr",
                    "hl": "fr",
                    "num": "5",
                },
            )
            if resp.status_code != 200:
                return []
            data = resp.json()
            results: list[EnrichedContact] = []
            for item in data.get("organic_results", []):
                title = (item.get("title") or "").strip()
                snippet = (item.get("snippet") or "").strip()
                link = (item.get("link") or "").strip()
                tel = _extract_phone(snippet) or _extract_phone(title)
                if title:
                    results.append(EnrichedContact(
                        nom=title[:255],
                        type="ENTREPRISE",
                        telephone=tel,
                        source_url=link,
                        source="SERPAPI_PJ",
                    ))
            return results
    except Exception:
        return []


# ═══════════════════════════════════════════════════════════════════════
#  ÉTAPE 4.2 — GOOGLE BUSINESS (via DuckDuckGo fallback)
# ═══════════════════════════════════════════════════════════════════════

async def search_google_business(address: str, lat: float | None = None, lon: float | None = None) -> list[EnrichedContact]:
    """
    Recherche les entreprises Google Business autour d'une adresse.
    Utilise DuckDuckGo HTML comme proxy de recherche.
    Pour chaque résultat avec un site web, visite le site pour extraire téléphone + email.
    """
    logger = logging.getLogger("phase4")
    if not settings.phase4_enable_google_business:
        return []

    queries = [
        f"entreprises {address}",
        f"commerces {address}",
    ]
    if lat and lon:
        queries.append(f"business near {lat},{lon}")

    results: list[EnrichedContact] = []
    seen_names: set[str] = set()

    async with httpx.AsyncClient(
        headers=_PJ_HEADERS,
        timeout=httpx.Timeout(settings.phase4_search_timeout_seconds),
        follow_redirects=True,
    ) as client:
        for query in queries:
            try:
                resp = await client.get(
                    "https://html.duckduckgo.com/html/",
                    params={"q": query},
                )
                if resp.status_code != 200:
                    continue
                soup = BeautifulSoup(resp.text, "lxml")
                for result_div in soup.select(".result__body, .result"):
                    title_el = result_div.select_one(".result__title a, .result__a")
                    if not title_el:
                        continue
                    name = norm_text(title_el.get_text(" ", strip=True))
                    if not name or len(name) < 3:
                        continue
                    name_key = name.lower().strip()
                    if name_key in seen_names:
                        continue
                    seen_names.add(name_key)

                    snippet_el = result_div.select_one(".result__snippet")
                    snippet = norm_text(snippet_el.get_text(" ", strip=True)) if snippet_el else ""

                    phone = _extract_phone(snippet)
                    email_match = _EMAIL_RE.search(snippet)
                    email = email_match.group(0).lower() if email_match else None
                    url_el = title_el.get("href") or ""
                    site_web = _normalize_web_url(url_el)

                    # Si pas de téléphone ou pas d'email, visiter le site web
                    if site_web and (not phone or not email):
                        try:
                            site_phone, site_email = await _scrape_phone_email_from_site(
                                client, site_web, logger=logger
                            )
                            if not phone and site_phone:
                                phone = site_phone
                                logger.info(f"  GB: téléphone trouvé sur site {site_web}: {phone}")
                            if not email and site_email:
                                email = site_email
                                logger.info(f"  GB: email trouvé sur site {site_web}: {email}")
                        except Exception:
                            pass

                    results.append(EnrichedContact(
                        nom=name[:255],
                        type="ENTREPRISE",
                        telephone=phone,
                        email=email,
                        site_web=site_web,
                        source="GOOGLE_BUSINESS",
                        source_url=url_el,
                        adresse=address,
                    ))
                await asyncio.sleep(0.5)
            except Exception as e:
                logger.debug(f"Google Business search error: {e}")
                continue

    return results[:20]


# ═══════════════════════════════════════════════════════════════════════
#  ÉTAPE 4.3 — ENRICHISSEMENT ENTREPRISE (SIRENE / Pappers)
# ═══════════════════════════════════════════════════════════════════════

async def enrich_from_sirene(address: str, code_postal: str | None = None) -> list[EnrichedContact]:
    """
    Recherche SIRENE (entreprise.data.gouv.fr) pour trouver les entreprises à une adresse.
    Enrichit avec SIREN, activité principale, rôle NAF.
    Pour chaque résultat, tente d'enrichir via Pappers (téléphone, email, dirigeants, site web).
    """
    logger = logging.getLogger("phase4")
    if not settings.phase4_enable_sirene_fallback:
        return []

    results: list[EnrichedContact] = []
    try:
        etabs = sirene_search_by_address(street=address, code_postal=code_postal, limit=15)
        for e in etabs:
            role = role_from_naf(e.activite_principale) or "societe"
            telephone = None
            email = None
            site_web = None
            dirigeants: list[str] = []
            siren = e.siren

            # Enrichir via Pappers si SIREN disponible
            if siren:
                pappers_data = await enrich_from_pappers(siren)
                if pappers_data and isinstance(pappers_data, dict):
                    telephone = (pappers_data.get("telephone") or "").strip() or None
                    email = (pappers_data.get("email") or "").strip() or None
                    site_web = (pappers_data.get("site_web") or pappers_data.get("site_internet") or "").strip() or None
                    # Dirigeants
                    for rep in (pappers_data.get("representants") or [])[:5]:
                        if isinstance(rep, dict):
                            nom_dir = f"{rep.get('prenom', '')} {rep.get('nom', '')}".strip()
                            if nom_dir and len(nom_dir) >= 3:
                                dirigeants.append(nom_dir)
                    # Téléphone peut être dans siege
                    if not telephone:
                        siege = pappers_data.get("siege") or {}
                        telephone = (siege.get("telephone") or "").strip() or None

            results.append(EnrichedContact(
                nom=e.denomination[:255],
                type="ENTREPRISE",
                telephone=telephone,
                email=email,
                site_web=site_web,
                adresse=e.adresse,
                code_postal=e.code_postal,
                ville=e.commune,
                siren=siren,
                dirigeants=dirigeants,
                category=e.activite_principale,
                source="SIRENE",
                liaison=role,
            ))
    except Exception as ex:
        logger.warning(f"SIRENE search error: {ex}")

    return results


async def enrich_from_pappers(siren: str) -> dict[str, Any] | None:
    """
    Enrichissement via API Pappers (si clé configurée).
    Retourne infos entreprise: dirigeants, adresse, activité.
    """
    logger = logging.getLogger("phase4")
    api_key = getattr(settings, "pappers_api_key", None)
    if not api_key or not siren:
        return None

    try:
        async with httpx.AsyncClient(timeout=httpx.Timeout(10)) as client:
            resp = await client.get(
                "https://api.pappers.fr/v2/entreprise",
                params={"api_token": api_key, "siren": siren},
            )
            if resp.status_code == 200:
                return resp.json()
    except Exception as e:
        logger.debug(f"Pappers API error: {e}")
    return None


# ═══════════════════════════════════════════════════════════════════════
#  UTILITAIRE — SCRAPE TÉLÉPHONE + EMAIL DEPUIS UN SITE WEB
# ═══════════════════════════════════════════════════════════════════════

async def _scrape_phone_email_from_site(
    client: httpx.AsyncClient,
    site_url: str,
    *,
    logger: logging.Logger | None = None,
) -> tuple[str | None, str | None]:
    """
    Visite un site web (accueil + /contact + /mentions-legales) pour
    extraire le premier téléphone et le premier email trouvés.
    Retourne (phone, email).
    """
    if not site_url:
        return None, None

    base = site_url.rstrip("/")
    pages = [
        base,
        f"{base}/contact",
        f"{base}/nous-contacter",
        f"{base}/mentions-legales",
        f"{base}/mentions_legales",
        f"{base}/a-propos",
    ]

    phone: str | None = None
    email: str | None = None

    for url in pages:
        if phone and email:
            break
        try:
            resp = await client.get(url, follow_redirects=True)
            if resp.status_code != 200:
                continue
            html = resp.text or ""
            # Extraire téléphone
            if not phone:
                phone = _extract_phone(html)
            # Extraire email
            if not email:
                found = _EMAIL_RE.findall(html)
                for em in found:
                    em_clean = em.lower().strip()
                    if not any(x in em_clean for x in [
                        "example.com", "sentry.", "webpack.", ".png", ".jpg",
                        "noreply", "no-reply", "wixpress", "placeholder",
                    ]):
                        email = em_clean
                        break
            await asyncio.sleep(0.2)
        except Exception:
            continue

    return phone, email


# ═══════════════════════════════════════════════════════════════════════
#  ÉTAPE 4.4 — ENRICHISSEMENT EMAIL
# ═══════════════════════════════════════════════════════════════════════

async def scrape_emails_from_website(site_url: str) -> list[str]:
    """
    Scrape les emails depuis un site web:
    - /contact
    - /mentions-legales
    - footer
    """
    logger = logging.getLogger("phase4")
    if not site_url:
        return []

    emails: set[str] = set()
    pages_to_check = [
        site_url,
        f"{site_url.rstrip('/')}/contact",
        f"{site_url.rstrip('/')}/mentions-legales",
        f"{site_url.rstrip('/')}/mentions_legales",
        f"{site_url.rstrip('/')}/a-propos",
        f"{site_url.rstrip('/')}/nous-contacter",
    ]

    async with httpx.AsyncClient(
        headers={"User-Agent": _PJ_HEADERS["User-Agent"]},
        timeout=httpx.Timeout(8),
        follow_redirects=True,
    ) as client:
        for page_url in pages_to_check:
            try:
                resp = await client.get(page_url)
                if resp.status_code != 200:
                    continue
                html = resp.text or ""
                # Extraire emails par regex
                found = _EMAIL_RE.findall(html)
                for email in found:
                    email_clean = email.lower().strip()
                    # Filtrer les faux positifs
                    if not any(x in email_clean for x in [
                        "example.com", "sentry.", "webpack.", ".png", ".jpg",
                        "noreply", "no-reply", "wixpress", "placeholder",
                    ]):
                        emails.add(email_clean)
                await asyncio.sleep(0.3)
            except Exception:
                continue

    return list(emails)[:10]


def generate_email_patterns(nom: str, domain: str | None = None) -> list[str]:
    """
    Génère des patterns d'email probables pour une entreprise.
    """
    if not nom or not domain:
        return []
    nom_clean = re.sub(r"[^a-zA-Z0-9]", "", norm_text(nom).lower())
    if len(nom_clean) < 2:
        return []
    return [
        f"contact@{domain}",
        f"info@{domain}",
        f"{nom_clean}@{domain}",
    ]


# ═══════════════════════════════════════════════════════════════════════
#  ÉTAPE 4.5 — IDENTIFICATION SYNDIC
# ═══════════════════════════════════════════════════════════════════════

async def search_syndic(address: str) -> list[EnrichedContact]:
    """
    Recherche le syndic de copropriété pour une adresse donnée.
    Sources: DuckDuckGo + registre copropriété.
    Pour chaque syndic trouvé, visite son site web pour extraire téléphone + email.
    """
    logger = logging.getLogger("phase4")
    if not settings.phase4_enable_registre_syndics:
        return []

    queries = [
        f"syndic copropriété {address}",
        f"syndic {address}",
        f"gestionnaire immeuble {address}",
    ]
    results: list[EnrichedContact] = []
    seen: set[str] = set()

    async with httpx.AsyncClient(
        headers=_PJ_HEADERS,
        timeout=httpx.Timeout(settings.phase4_search_timeout_seconds),
        follow_redirects=True,
    ) as client:
        for query in queries:
            try:
                resp = await client.get(
                    "https://html.duckduckgo.com/html/",
                    params={"q": query},
                )
                if resp.status_code != 200:
                    continue
                soup = BeautifulSoup(resp.text, "lxml")
                for r in soup.select(".result__body, .result"):
                    title_el = r.select_one(".result__title a, .result__a")
                    if not title_el:
                        continue
                    name = norm_text(title_el.get_text(" ", strip=True))
                    if not name or len(name) < 3:
                        continue
                    name_key = name.lower()
                    if name_key in seen:
                        continue
                    seen.add(name_key)

                    # Vérifier si c'est bien un syndic
                    snippet_el = r.select_one(".result__snippet")
                    snippet = norm_text(snippet_el.get_text(" ", strip=True)) if snippet_el else ""
                    combined = f"{name} {snippet}".lower()
                    if not any(kw in combined for kw in ["syndic", "copropriété", "copropriete", "gestion", "gestionnaire", "immobilier"]):
                        continue

                    phone = _extract_phone(snippet)
                    email_match = _EMAIL_RE.search(snippet)
                    email = email_match.group(0).lower() if email_match else None
                    site_web = _normalize_web_url(title_el.get("href") or "")

                    # Visiter le site web du syndic pour récupérer téléphone + email
                    if site_web and (not phone or not email):
                        try:
                            site_phone, site_email = await _scrape_phone_email_from_site(
                                client, site_web, logger=logger
                            )
                            if not phone and site_phone:
                                phone = site_phone
                                logger.info(f"  Syndic: téléphone trouvé sur {site_web}: {phone}")
                            if not email and site_email:
                                email = site_email
                                logger.info(f"  Syndic: email trouvé sur {site_web}: {email}")
                        except Exception:
                            pass

                    results.append(EnrichedContact(
                        nom=name[:255],
                        type="SYNDIC",
                        telephone=phone,
                        email=email,
                        site_web=site_web,
                        source="REGISTRE_SYNDIC",
                        source_url=str(resp.url),
                        adresse=address,
                        liaison="Syndic de copropriété",
                    ))
                await asyncio.sleep(0.5)
            except Exception as e:
                logger.debug(f"Syndic search error: {e}")
                continue

    return results[:10]


# ═══════════════════════════════════════════════════════════════════════
#  ÉTAPE 4.6 — MATCHING INTELLIGENT (Fuzzy / Levenshtein)
# ═══════════════════════════════════════════════════════════════════════

def fuzzy_match_contacts(
    phase3_contacts: list[dict[str, Any]],
    enriched_contacts: list[EnrichedContact],
    threshold: int = 70,
) -> list[dict[str, Any]]:
    """
    Compare les contacts extraits par l'IA (Phase 3) avec les entreprises trouvées.
    Utilise fuzzy matching (Levenshtein) pour relier personnes <-> entreprises.
    """
    matches: list[dict[str, Any]] = []
    for p3c in phase3_contacts:
        p3_name = norm_text(str(p3c.get("nom", "") or "")).lower()
        if not p3_name or len(p3_name) < 3:
            continue
        for ec in enriched_contacts:
            ec_name = norm_text(ec.nom).lower()
            if not ec_name:
                continue
            ratio = fuzz.token_sort_ratio(p3_name, ec_name)
            if ratio >= threshold:
                matches.append({
                    "phase3_contact": p3c,
                    "enriched_contact": ec.nom,
                    "match_score": ratio,
                    "match_type": "fuzzy_levenshtein",
                })
    return matches


# ═══════════════════════════════════════════════════════════════════════
#  ÉTAPE 4.7 — CONTACTS SUPPLÉMENTAIRES
# ═══════════════════════════════════════════════════════════════════════

async def find_additional_contacts(address: str) -> list[EnrichedContact]:
    """
    Ajoute automatiquement:
    - entreprises dans l'immeuble
    - commerces proches
    - professions libérales
    Pour chaque résultat avec site web, visite pour extraire téléphone + email.
    """
    logger = logging.getLogger("phase4")
    results: list[EnrichedContact] = []

    queries = [
        f"professions libérales {address}",
        f"avocat notaire {address}",
        f"cabinet médical {address}",
    ]

    async with httpx.AsyncClient(
        headers=_PJ_HEADERS,
        timeout=httpx.Timeout(settings.phase4_search_timeout_seconds),
        follow_redirects=True,
    ) as client:
        for query in queries:
            try:
                resp = await client.get(
                    "https://html.duckduckgo.com/html/",
                    params={"q": query},
                )
                if resp.status_code != 200:
                    continue
                soup = BeautifulSoup(resp.text, "lxml")
                for r in soup.select(".result__body, .result")[:5]:
                    title_el = r.select_one(".result__title a, .result__a")
                    if not title_el:
                        continue
                    name = norm_text(title_el.get_text(" ", strip=True))
                    if name and len(name) >= 3:
                        snippet_el = r.select_one(".result__snippet")
                        snippet = norm_text(snippet_el.get_text(" ", strip=True)) if snippet_el else ""

                        phone = _extract_phone(snippet)
                        email_match = _EMAIL_RE.search(snippet)
                        email = email_match.group(0).lower() if email_match else None
                        site_web = _normalize_web_url(title_el.get("href") or "")

                        # Visiter le site web pour récupérer téléphone + email
                        if site_web and (not phone or not email):
                            try:
                                site_phone, site_email = await _scrape_phone_email_from_site(
                                    client, site_web, logger=logger
                                )
                                if not phone and site_phone:
                                    phone = site_phone
                                if not email and site_email:
                                    email = site_email
                            except Exception:
                                pass

                        results.append(EnrichedContact(
                            nom=name[:255],
                            type="ENTREPRISE",
                            telephone=phone,
                            email=email,
                            site_web=site_web,
                            source="ADDITIONAL_SEARCH",
                            adresse=address,
                            liaison="Commerce/Professionnel proche",
                        ))
                await asyncio.sleep(0.5)
            except Exception:
                continue

    return results[:15]


# ═══════════════════════════════════════════════════════════════════════
#  ÉTAPE 4.8 — SCORING
# ═══════════════════════════════════════════════════════════════════════

def compute_contact_score(contact: EnrichedContact, sources_count: int = 1) -> int:
    """
    Attribue un score de qualité au contact:
    +40 téléphone, +40 email, +20 site web,
    +10 rating > 4, +10 reviews > 10, +20 multi-source
    """
    score = 0
    if contact.telephone:
        score += 40
    if contact.email:
        score += 40
    if contact.site_web:
        score += 20
    if contact.rating and contact.rating > 4.0:
        score += 10
    if contact.reviews_count and contact.reviews_count > 10:
        score += 10
    if sources_count >= 2:
        score += 20
    return score


# ═══════════════════════════════════════════════════════════════════════
#  ÉTAPE 4.9 — DÉDOUBLONNAGE
# ═══════════════════════════════════════════════════════════════════════

def deduplicate_contacts(contacts: list[EnrichedContact], threshold: int = 80) -> list[EnrichedContact]:
    """
    Dédoublonnage par nom + adresse avec fuzzy matching.
    Fusionne les doublons en gardant le plus complet.
    """
    if not contacts:
        return []

    unique: list[EnrichedContact] = []
    for contact in contacts:
        is_dup = False
        for i, existing in enumerate(unique):
            name_ratio = fuzz.token_sort_ratio(
                norm_text(contact.nom).lower(),
                norm_text(existing.nom).lower(),
            )
            addr_similar = False
            if contact.adresse and existing.adresse:
                addr_ratio = fuzz.token_sort_ratio(
                    norm_text(contact.adresse).lower(),
                    norm_text(existing.adresse).lower(),
                )
                addr_similar = addr_ratio >= 70

            if name_ratio >= threshold and (addr_similar or not contact.adresse or not existing.adresse):
                # Fusionner: garder les infos les plus complètes
                if not existing.telephone and contact.telephone:
                    existing.telephone = contact.telephone
                if not existing.email and contact.email:
                    existing.email = contact.email
                if not existing.site_web and contact.site_web:
                    existing.site_web = contact.site_web
                if not existing.siren and contact.siren:
                    existing.siren = contact.siren
                if contact.dirigeants:
                    existing.dirigeants.extend(contact.dirigeants)
                if not existing.adresse and contact.adresse:
                    existing.adresse = contact.adresse
                # Source multi
                if contact.source != existing.source:
                    existing.source = f"{existing.source}+{contact.source}"
                is_dup = True
                break
        if not is_dup:
            unique.append(contact)

    return unique


# ═══════════════════════════════════════════════════════════════════════
#  PAGES JAUNES (existant, conservé et amélioré)
# ═══════════════════════════════════════════════════════════════════════

@dataclass(frozen=True)
class PjResult:
    profession: str | None
    nom: str | None
    telephone: str | None
    adresse: str | None
    site_web: str | None
    source_url: str | None
    rank: int
    listing_id: str | None = None  # identifiant PagesJaunes pour l'appel AJAX téléphone
    email: str | None = None  # email extrait directement depuis la fiche PJ


def _extract_phone(text: str | None) -> str | None:
    t = norm_text(text or "")
    if not t:
        return None
    m = _PHONE_RE.search(t)
    if not m:
        return None
    raw = re.sub(r"[.\s-]", "", m.group(0))
    if raw.startswith("+33"):
        raw = "0" + raw[3:]
    return raw if len(raw) == 10 else None


def _sanitize_address_for_search(address: str) -> str:
    s = norm_text(address or "")
    if not s:
        return s
    m = _CP_RE.search(s)
    if m:
        after = s[m.end():].strip(" ,")
        after = re.split(r"[,;()]+", after)[0].strip(" ,")
        s = f"{s[:m.end()].strip(' ,')} {after}".strip(" ,")
    if len(s) > 120:
        s = s[:120].rsplit(" ", 1)[0].strip(" ,")
    return s


# Départements IDF pour fallback PJ quand pas de CP/ville
_DEPT_NAMES = {
    "75": "Paris", "77": "Seine-et-Marne", "78": "Yvelines",
    "91": "Essonne", "92": "Hauts-de-Seine", "93": "Seine-Saint-Denis",
    "94": "Val-de-Marne", "95": "Val-d'Oise",
}


def _build_pj_address(
    normalized_addr: str,
    ban_data: dict[str, Any],
) -> str:
    """
    Construit une adresse propre pour le champ `ou` de PagesJaunes.
    Priorité : données structurées BAN > adresse normalisée nettoyée.

    Exemples résultats :
      - "80 avenue de Stalingrad, 93200 Saint-Denis"
      - "78 Boulevard Victor Hugo, 92110 Clichy-la-Garenne"
      - "12 rue des Lilas, Hauts-de-Seine"  (si pas de CP)
    """
    ville = ban_data.get("ville") or ""
    cp = ban_data.get("code_postal") or ""

    # Essayer d'extraire la voie (numéro + rue) depuis le label BAN
    ban_label = ban_data.get("adresse_normalisee") or normalized_addr or ""

    # Le label BAN est souvent "78 Boulevard Victor Hugo 92110 Clichy-la-Garenne"
    # On veut séparer la voie de la partie CP+ville
    voie = ban_label.strip()
    if cp and cp in voie:
        # Couper avant le code postal
        idx = voie.find(cp)
        if idx > 3:
            voie = voie[:idx].rstrip(" ,")

    # Si la voie est encore trop longue ou contient du bruit, nettoyer
    voie = _clean_address_field(voie)

    # Supprimer les métadonnées SIRENE (IA:, Établissement, enseigne, etc.)
    for marker in ["IA:", "Établissement", "établissement", "enseigne"]:
        cut = voie.find(marker)
        if cut > 5:
            voie = voie[:cut].rstrip(" ,;.")

    # Construire l'adresse PJ propre
    if cp and ville:
        return f"{voie}, {cp} {ville}".strip(", ")
    elif ville:
        return f"{voie}, {ville}".strip(", ")
    elif cp:
        # Fallback: département
        dept = cp[:2]
        dept_name = _DEPT_NAMES.get(dept, "")
        if dept_name:
            return f"{voie}, {dept_name}".strip(", ")
        return f"{voie}, {cp}".strip(", ")
    else:
        # Aucune info BAN — utiliser l'adresse nettoyée telle quelle
        return voie


def _clean_address_field(addr: str) -> str:
    """Nettoie un champ adresse pollué par du texte d'arrêté."""
    if not addr or len(addr) < 5:
        return addr
    # Couper au premier marqueur de bruit (texte d'arrêté, pas d'adresse)
    for marker in [
        "situés hors", "réalisation de", "branchement", "Page ", "ARTICLE",
        "Article", "ARRETE", "Arrêté", "DEPARTEMENT", "MAIRIE", "EXTRAIT",
        "REPUBLIQUE", "Le commerce", "Le logement", "Cependant", "le plancher",
        "conformément", "prescri", "obligation", "disposition", "Annexe",
        "ne respecte pas", "ne présente pas", "est en travaux", "en bon état",
        "----------", "n° ", "n°", "IA:", "Établissement",
    ]:
        pos = addr.find(marker)
        if pos > 10:  # garder au moins 10 chars d'adresse
            addr = addr[:pos].rstrip(" ,;.\n\r\t")
            break
    # Limite: une adresse postale ne fait pas plus de 150 chars
    if len(addr) > 150:
        # Chercher la fin du code postal + ville
        m = re.search(r"\b\d{5}\s+[A-ZÀ-Üa-zà-ÿ][A-ZÀ-Üa-zà-ÿ\s\-\']+", addr)
        if m:
            end = m.end()
            while end < len(addr) and (addr[end].isalpha() or addr[end] in " -'"):
                end += 1
            addr = addr[:end].rstrip(" ,;.")
        else:
            addr = addr[:150].rsplit(" ", 1)[0].rstrip(" ,;.")
    return addr.strip()


def _address_from_wbcc_immeuble_row(imm: WbccImmeuble) -> str:
    parts: list[str] = []
    if imm.adresse:
        # Nettoyer l'adresse principale (peut être polluée par du texte d'arrêté)
        cleaned = _clean_address_field(norm_text(str(imm.adresse)))
        if cleaned:
            parts.append(cleaned)
    # N'ajouter adresse2/adresse3 que s'ils ressemblent à de vraies adresses
    # (pas des extraits d'arrêté) — max 100 chars et pas de marqueurs d'arrêté
    for attr in ("adresse2", "adresse3"):
        val = getattr(imm, attr, None)
        if val:
            v = norm_text(str(val)).strip()
            if len(v) <= 100 and not any(m in v for m in ["ARTICLE", "ARRETE", "DEPARTEMENT", "MAIRIE", "Page "]):
                parts.append(v)
    city_line = ""
    if getattr(imm, "codePostal", None):
        city_line += str(getattr(imm, "codePostal")).strip()
    if getattr(imm, "ville", None):
        city_line = (city_line + " " + str(getattr(imm, "ville")).strip()).strip()
    if city_line:
        parts.append(city_line)
    return norm_text(", ".join([p for p in parts if p]))


def _normalize_web_url(href: str | None) -> str | None:
    if not href:
        return None
    h = href.strip()
    if h.startswith("//"):
        h = "https:" + h
    if h.startswith("/"):
        return None
    if not h.startswith("http://") and not h.startswith("https://"):
        return None
    host = (urlparse(h).hostname or "").lower()
    if "pagesjaunes.fr" in host or "duckduckgo.com" in host:
        return None
    return h


def _pick_text(card: BeautifulSoup, selectors: list[str]) -> str | None:
    for sel in selectors:
        node = card.select_one(sel)
        if node:
            t = norm_text(node.get_text(" ", strip=True))
            if t:
                return t
    return None


def _parse_pagesjaunes_results(html: str, *, source_url: str) -> list[PjResult]:
    soup = BeautifulSoup(html, "lxml")

    # ── Identifier et retirer la section "à proximité" avant de parser ──
    # PagesJaunes injecte une section "Professionnels à proximité" quand les résultats
    # exacts sont peu nombreux. On la supprime pour ne garder que les résultats directs.
    _PROXIMITY_TEXTS = (
        "à proximité", "a proximite", "professionnels proches",
        "dans les environs", "également disponibles", "suggestions",
        "autres résultats", "aussi dans", "near", "nearby",
    )
    for el in soup.find_all(["h2", "h3", "h4", "section", "div", "span"], string=True):
        txt = (el.get_text(" ", strip=True) or "").lower()
        if any(kw in txt for kw in _PROXIMITY_TEXTS):
            # Supprimer cet élément et tout ce qui suit dans le même conteneur
            parent = el.parent
            found = False
            for child in list(parent.children):
                if child == el:
                    found = True
                if found and hasattr(child, "decompose"):
                    child.decompose()
            break

    # PagesJaunes 2025: les fiches sont des <li class="bi bi-generic"> ou <li class="bi">
    # Vérification via inspection Chrome réelle (id="bi-XXXXXXXX")
    cards = soup.select("li.bi-generic, li.bi")
    if not cards:
        cards = soup.select("article.bi-bloc, li.bi-bloc, div.bi-bloc")
    if not cards:
        cards = soup.select("[data-pjeid], [data-id-etab]")
    if not cards:
        cards = soup.select("li[data-testid*='result'], article[data-testid*='result']")
    if not cards:
        cards = soup.select("main li, main article, .bi-list li, .bi-list article")

    out: list[PjResult] = []
    seen: set[tuple[str, str, str]] = set()

    for idx, card in enumerate(cards, start=1):
        # ── Nom/dénomination — récupération agressive ──────────────────
        # Stratégie multi-sélecteur : tester du plus spécifique au plus générique
        nom = _pick_text(card, [
            ".bi-denomination a", ".denomination-links a",
            "h2.denomination a", "h3.denomination a",
            ".bi-link-denomination", ".bi-denomination",
            "h2 a", "h3 a", "h2", "h3",
            "[class*='denomination'] a", "[class*='Denomination'] a",
            "[class*='denomination']", "[class*='Denomination']",
            "[class*='name']", "[class*='Name']",
            "[class*='raison-sociale']", "[class*='enseigne']",
            "a.pj-link", ".bi-header a",
        ])
        # Fallback : extraire depuis le lien /pros/NOM dans le href
        if not nom:
            for a in card.select("a[href*='/pros/']"):
                href_text = (a.get_text(" ", strip=True) or "").strip()
                if href_text and len(href_text) > 2 and href_text.lower() not in ("voir", "détails", "en savoir plus"):
                    nom = norm_text(href_text)
                    break
        # Fallback ultime : titre du premier lien dans la carte
        if not nom:
            for a in card.select("a[title]"):
                title = (a.get("title") or "").strip()
                if title and len(title) > 2:
                    nom = norm_text(title)
                    break

        profession = _pick_text(card, [
            ".bi-activity a", ".rubrique-racine a",
            ".categorie", ".rubrique", "[class*='activity']",
            "[class*='categorie']", "[class*='activite']",
        ])

        adresse = _pick_text(card, [
            "address.bi-address", ".bi-address",
            "[class*='address']", "[class*='adresse']",
            "address",
        ])
        # Nettoyer les artefacts PJ dans l'adresse scrappée
        if adresse:
            for suffix in ["Voir le plan", "voir le plan", "Voir plan", "voir plan"]:
                adresse = adresse.replace(suffix, "").strip()
            adresse = re.sub(r"\s{2,}", " ", adresse).strip(" ,.")

        # ── listing_id : essentiel pour récupérer le téléphone caché ──
        # SOURCE PRINCIPALE: id="bi-62460026" sur le <li> → strip "bi-" → "62460026"
        listing_id: str | None = None
        card_id = card.get("id", "")
        if card_id.startswith("bi-"):
            listing_id = card_id[3:]
        # Fallback 1: data-pjhistofantomas sur le bouton "Afficher le N°"
        # ex: data-pjhistofantomas='{"data":"62460026"}'
        if not listing_id:
            import json as _json
            for btn in card.select("[data-pjhistofantomas]"):
                raw = btn.get("data-pjhistofantomas", "")
                try:
                    parsed_fanto = _json.loads(raw)
                    fid = parsed_fanto.get("data") or parsed_fanto.get("code_etab")
                    if fid:
                        listing_id = str(fid)
                        break
                except Exception:
                    pass
        # Fallback 2: data-pjsethisto → {"data":{"fd":{"code_etab":"62460026"}}}
        if not listing_id:
            for btn in card.select("[data-pjsethisto]"):
                raw = btn.get("data-pjsethisto", "")
                try:
                    parsed_hist = _json.loads(raw)
                    fid = (
                        (parsed_hist.get("data") or {}).get("fd", {}).get("code_etab")
                        or parsed_hist.get("code_etab")
                    )
                    if fid:
                        listing_id = str(fid)
                        break
                except Exception:
                    pass
        # Fallback 3: data-id/data-pjeid sur le <li> lui-même
        if not listing_id:
            listing_id = (
                card.get("data-id")
                or card.get("data-pjeid")
                or card.get("data-id-etab")
                or card.get("data-listing-id")
                or None
            )
        # Fallback 4: extrait depuis le href du lien (/pros/XXXXXXXX)
        if not listing_id:
            for a in card.select("a[href*='/pros/']"):
                href = a.get("href", "")
                m = re.search(r"/pros/([A-Za-z0-9_\-]+)", href)
                if m:
                    listing_id = m.group(1)
                    break
        # Fallback 5: data-pjid sur sous-éléments
        if not listing_id:
            for tag in card.select("[data-pjid], [data-id], [data-id-etab]"):
                listing_id = tag.get("data-pjid") or tag.get("data-id") or tag.get("data-id-etab")
                if listing_id:
                    break

        # ── Téléphone ──
        telephone = None
        # Visible immédiatement (rare — PJ cache les numéros)
        tel_node = card.select_one("a[href^='tel:']")
        if tel_node:
            telephone = _extract_phone((tel_node.get("href") or "").replace("tel:", ""))
            if not telephone:
                telephone = _extract_phone(tel_node.get_text(" ", strip=True))
        # Dans les spans/divs (parfois visible sans clic)
        if not telephone:
            for sel in [
                ".bi-phone .number", ".bi-phone .coord-val",
                ".bi-phone", "[class*='phone'] .number",
                "[class*='numero']", ".coord-val",
                "[data-phone]",
            ]:
                phone_node = card.select_one(sel)
                if phone_node:
                    telephone = (
                        _extract_phone(phone_node.get("data-phone", ""))
                        or _extract_phone(phone_node.get_text(" ", strip=True))
                    )
                    if telephone:
                        break
        # Dernier recours: regex dans tout le texte de la carte
        if not telephone:
            telephone = _extract_phone(card.get_text(" ", strip=True))

        # ── Site web ──
        site_web = None
        for a in card.select("a[href]"):
            href = a.get("href", "")
            txt = norm_text(a.get_text(" ", strip=True)).lower()
            if "site" in txt or "web" in txt or "www" in txt:
                site_web = _normalize_web_url(href)
                if site_web:
                    break
        if not site_web:
            for a in card.select(".bi-website a, [class*='website'] a, a[href^='http']"):
                maybe = _normalize_web_url(a.get("href"))
                if maybe and "pagesjaunes.fr" not in maybe:
                    site_web = maybe
                    break

        # ── Email ──
        email: str | None = None
        for a in card.select("a[href^='mailto:']"):
            raw_mail = (a.get("href") or "").replace("mailto:", "").strip().split("?")[0]
            if raw_mail and "@" in raw_mail:
                email = raw_mail.lower()
                break
        if not email:
            email_node = card.select_one(
                ".bi-email a, [class*='email'] a, [class*='mail'] a, "
                ".coord-email a, [data-email]"
            )
            if email_node:
                raw = (email_node.get("href") or "").replace("mailto:", "").strip()
                if not raw:
                    raw = email_node.get("data-email", "").strip()
                if raw and "@" in raw:
                    email = raw.lower().split("?")[0]

        # ── source_url par fiche — lien direct vers la fiche PJ ──
        fiche_url: str = source_url  # fallback = URL de recherche
        if listing_id:
            fiche_url = f"https://www.pagesjaunes.fr/pros/{listing_id}"

        # Garder toute fiche qui a au moins un nom OU un listing_id
        if not nom and not listing_id:
            continue

        # Si le nom est vide mais qu'on a une profession, l'utiliser comme nom
        if not nom and profession:
            nom = profession

        key = ((nom or "").lower(), (adresse or "").lower(), telephone or "")
        if key in seen:
            continue
        seen.add(key)

        out.append(PjResult(
            profession=profession, nom=nom, telephone=telephone,
            adresse=adresse, site_web=site_web, source_url=fiche_url,
            rank=idx, listing_id=listing_id, email=email,
        ))
    return out


async def _fetch_pj_phone(client: httpx.AsyncClient, listing_id: str, logger: logging.Logger) -> str | None:
    """
    Récupère le téléphone caché d'une fiche PagesJaunes.
    PagesJaunes masque les numéros derrière "Afficher le numéro".
    Stratégie: AJAX endpoint officiel → page de détail → regex texte brut.
    """
    if not listing_id:
        return None

    # Headers AJAX (simule le clic sur "Afficher le numéro")
    ajax_headers = {
        **_PJ_HEADERS,
        "X-Requested-With": "XMLHttpRequest",
        "Accept": "text/html, */*; q=0.01",
        "Sec-Fetch-Dest": "empty",
        "Sec-Fetch-Mode": "cors",
        "Sec-Fetch-Site": "same-origin",
        "Referer": f"https://www.pagesjaunes.fr/pros/{listing_id}",
    }

    # Endpoint AJAX officiel PagesJaunes (id_etab = identifiant fiche)
    ajax_urls = [
        f"https://www.pagesjaunes.fr/pros/detail?bloc_id=phone_number&no_sequence=1&id_etab={listing_id}",
        f"https://www.pagesjaunes.fr/pros/detail?bloc_id=coordonnees&no_sequence=1&id_etab={listing_id}",
        f"https://www.pagesjaunes.fr/pros/{listing_id}/coordonnees",
    ]

    def _parse_phone_from_html(html: str) -> str | None:
        phone = _extract_phone(html)
        if phone:
            return phone
        soup = BeautifulSoup(html, "lxml")
        # <a href="tel:0612345678"> ou <a href="tel:+33612345678">
        for a in soup.select("a[href^='tel:']"):
            phone = _extract_phone((a.get("href") or "").replace("tel:", ""))
            if phone:
                return phone
            phone = _extract_phone(a.get_text(" ", strip=True))
            if phone:
                return phone
        # Spans/divs contenant le numéro
        for sel in [
            ".coord-val", ".phone-number", ".number",
            "[class*='phone']", "[class*='coord']",
            "span[data-phone]", "[data-phone]",
        ]:
            for node in soup.select(sel):
                phone = _extract_phone(node.get("data-phone", "") or node.get_text(" ", strip=True))
                if phone:
                    return phone
        return None

    # 1) Essayer les endpoints AJAX
    for url in ajax_urls:
        try:
            resp = await client.get(url, headers=ajax_headers)
            if resp.status_code == 200 and resp.text.strip():
                phone = _parse_phone_from_html(resp.text)
                if phone:
                    logger.debug(f"  PJ AJAX téléphone trouvé ({listing_id}): {phone}")
                    return phone
        except Exception:
            pass
        await asyncio.sleep(0.15)

    # 2) Fallback: page de détail complète
    try:
        detail_url = f"https://www.pagesjaunes.fr/pros/{listing_id}"
        resp = await client.get(
            detail_url,
            headers={**_PJ_HEADERS, "Referer": "https://www.pagesjaunes.fr/"},
        )
        if resp.status_code == 200:
            phone = _parse_phone_from_html(resp.text)
            if phone:
                logger.debug(f"  PJ page détail téléphone trouvé ({listing_id}): {phone}")
                return phone
    except Exception:
        pass

    return None


def _ensure_proactor_policy() -> None:
    """
    Sur Windows, force ProactorEventLoop pour supporter create_subprocess_exec.
    Playwright (même sync_api) crée une boucle asyncio en interne qui a besoin
    du support subprocess — SelectorEventLoop ne le fournit pas.
    """
    if sys.platform == "win32":
        asyncio.set_event_loop_policy(asyncio.WindowsProactorEventLoopPolicy())


def _pw_select_location_suggestion(page, ou_value: str, logger: logging.Logger) -> bool:
    """
    Remplit le champ 'où' sur PagesJaunes ou PagesBlanches et sélectionne
    la bonne suggestion dans l'autocomplétion.

    Stratégie de validation : on préfère la suggestion dont le texte contient
    le code département (ex. "93") ou le nom de ville exact (ex. "SAINT-DENIS"),
    puis par défaut la première suggestion disponible.

    Returns True si une suggestion a été sélectionnée, False sinon.
    """
    if not ou_value:
        return False

    # Extraire le code département depuis la valeur (ex. "93200" → "93", "93" → "93")
    dept_code: str | None = None
    cp_match = re.search(r"\b(\d{2,3})\d{3}\b", ou_value)       # code postal 5 chiffres
    dept_match = re.search(r"\b(\d{2,3})\b", ou_value)           # dept seul
    if cp_match:
        dept_code = cp_match.group(1)
    elif dept_match:
        dept_code = dept_match.group(1)

    # Normaliser le nom de ville (pour comparaison souple)
    ville_norm = re.sub(r"\d", "", ou_value).strip().upper()

    # Sélecteurs possibles du champ "où" selon la version du site
    ou_selectors = [
        'input[name="ou"]',
        'input#ou',
        'input[placeholder*="ille"]',
        'input[placeholder*="ieu"]',
        'input[placeholder*="ode"]',
        'input[aria-label*="ieu"]',
        'input[aria-label*="ille"]',
    ]

    ou_input = None
    for sel in ou_selectors:
        try:
            el = page.query_selector(sel)
            if el and el.is_visible():
                ou_input = el
                break
        except Exception:
            continue

    if not ou_input:
        logger.debug("  PW autocomplete: champ 'où' introuvable")
        return False

    try:
        # Effacer et taper la valeur pour déclencher l'autocomplete
        ou_input.triple_click()
        ou_input.fill("")
        ou_input.type(ou_value, delay=80)
        page.wait_for_timeout(1200)  # attendre que le dropdown apparaisse

        # Sélecteurs possibles des suggestions
        suggestion_selectors = [
            "ul.autocomplete-results li",
            "ul.suggestions li",
            "ul[role='listbox'] li",
            "div.autocomplete li",
            "[role='option']",
            ".pac-item",                         # Google Maps-style
            "li[data-suggestion]",
            ".ui-autocomplete li",
            "ul.dropdown-menu li",
            "[class*='suggest'] li",
            "[class*='autocompl'] li",
        ]

        suggestions = []
        for sel in suggestion_selectors:
            try:
                items = page.query_selector_all(sel)
                if items:
                    suggestions = items
                    break
            except Exception:
                continue

        if not suggestions:
            logger.debug(f"  PW autocomplete: aucune suggestion pour '{ou_value}'")
            # Tenter quand même avec Entrée directe
            ou_input.press("Tab")
            return False

        logger.debug(f"  PW autocomplete: {len(suggestions)} suggestion(s) trouvée(s)")

        # Chercher la meilleure correspondance
        best = None
        for item in suggestions:
            try:
                text = (item.inner_text() or "").upper().strip()
                if not text:
                    continue
                # Priorité 1 : contient le code département
                if dept_code and dept_code in re.findall(r"\d+", text):
                    best = item
                    logger.debug(f"  PW autocomplete: sélection par dept={dept_code} → '{text[:60]}'")
                    break
                # Priorité 2 : contient le nom de ville
                if ville_norm and any(w in text for w in ville_norm.split() if len(w) > 2):
                    if best is None:
                        best = item
                        logger.debug(f"  PW autocomplete: candidat ville → '{text[:60]}'")
            except Exception:
                continue

        # Par défaut : première suggestion
        if best is None and suggestions:
            best = suggestions[0]
            try:
                logger.debug(f"  PW autocomplete: 1ère suggestion → '{best.inner_text()[:60]}'")
            except Exception:
                pass

        if best:
            best.click()
            page.wait_for_timeout(500)
            return True

    except Exception as e:
        logger.debug(f"  PW autocomplete erreur: {e}")

    return False


def _playwright_scrape_pj_sync(
    url: str,
    logger: logging.Logger,
    *,
    quoiqui: str | None = None,
    ou: str | None = None,
    site: str = "pj",  # "pj" = PagesJaunes, "pb" = PagesBlanches
) -> str | None:
    """
    Fallback Playwright (sync API, thread-safe) pour contourner la protection
    anti-bot de PagesJaunes / PagesBlanches.

    Si quoiqui et ou sont fournis, remplit le formulaire interactivement
    et gère l'autocomplétion du champ 'où' (sélection par code département
    ou nom de ville). Sinon, navigue directement vers l'URL fournie.

    Protégé par _pw_lock pour éviter les appels concurrents.
    """
    try:
        from playwright.sync_api import sync_playwright
    except ImportError:
        logger.warning("Playwright non installé — exécutez: pip install playwright && playwright install chromium")
        return None

    _ensure_proactor_policy()

    acquired = _pw_lock.acquire(timeout=60)
    if not acquired:
        logger.warning("Playwright: timeout en attente du verrou — skip")
        return None

    # URLs de base des formulaires de recherche
    home_urls = {
        "pj": "https://www.pagesjaunes.fr/",
        "pb": "https://www.pagesblanches.fr/",
    }
    # Sélecteurs du champ "quoi/qui" selon le site
    quoiqui_selectors = {
        "pj": ['input[name="quoiqui"]', 'input#quoiqui', 'input[placeholder*="étier"]', 'input[placeholder*="nom"]'],
        "pb": ['input[name="qui"]', 'input#qui', 'input[placeholder*="om"]', 'input[placeholder*="rénom"]'],
    }

    try:
        with sync_playwright() as pw:
            browser = pw.chromium.launch(
                headless=True,
                args=[
                    "--no-sandbox",
                    "--no-proxy-server",
                    "--disable-blink-features=AutomationControlled",
                    "--disable-infobars",
                    "--disable-dev-shm-usage",
                    "--disable-extensions",
                    "--disable-gpu",
                    "--window-size=1920,1080",
                    "--dns-prefetch-disable",
                ],
            )
            ctx = browser.new_context(
                user_agent=_PJ_HEADERS["User-Agent"],
                locale="fr-FR",
                viewport={"width": 1920, "height": 1080},
                extra_http_headers={
                    "Accept-Language": "fr-FR,fr;q=0.9",
                    "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8",
                    "DNT": "1",
                },
            )
            page = ctx.new_page()
            page.add_init_script("""
                Object.defineProperty(navigator, 'webdriver', {get: () => undefined});
                Object.defineProperty(navigator, 'plugins', {get: () => [1, 2, 3]});
                Object.defineProperty(navigator, 'languages', {get: () => ['fr-FR', 'fr']});
                window.chrome = {runtime: {}};
            """)

            # Mode formulaire interactif (quoiqui + ou fournis)
            if quoiqui and ou:
                logger.info(f"  Playwright [{site.upper()}]: recherche interactive '{quoiqui}' à '{ou}'")
                page.goto(home_urls.get(site, url), wait_until="domcontentloaded", timeout=25000)
                page.wait_for_timeout(1500)

                # Remplir le champ "quoi/qui"
                for sel in quoiqui_selectors.get(site, []):
                    try:
                        el = page.query_selector(sel)
                        if el and el.is_visible():
                            el.triple_click()
                            el.fill(quoiqui)
                            break
                    except Exception:
                        continue

                # Remplir le champ "où" avec gestion autocomplétion
                suggested = _pw_select_location_suggestion(page, ou, logger)
                if not suggested:
                    # Si pas de suggestion, taper directement et valider avec Tab
                    logger.debug(f"  PW [{site}]: pas d'autocomplétion — saisie directe '{ou}'")
                    for sel in ['input[name="ou"]', 'input#ou']:
                        try:
                            el = page.query_selector(sel)
                            if el and el.is_visible():
                                el.triple_click()
                                el.fill(ou)
                                el.press("Tab")
                                break
                        except Exception:
                            continue

                # Soumettre le formulaire
                try:
                    submit_selectors = [
                        'button[type="submit"]',
                        'input[type="submit"]',
                        'button.search-btn',
                        'button[class*="submit"]',
                        'button[class*="search"]',
                        '.search-form button',
                        'form button:last-of-type',
                    ]
                    for sel in submit_selectors:
                        btn = page.query_selector(sel)
                        if btn and btn.is_visible():
                            btn.click()
                            break
                    else:
                        page.keyboard.press("Enter")
                except Exception:
                    page.keyboard.press("Enter")

                page.wait_for_load_state("domcontentloaded", timeout=20000)
                page.wait_for_timeout(2000)

            else:
                # Mode URL directe (comportement original)
                logger.info(f"  Playwright: chargement de {url[:80]}...")
                page.goto(url, wait_until="domcontentloaded", timeout=25000)
                page.wait_for_timeout(2000)

            html = page.content()
            browser.close()
            logger.info(f"  Playwright: HTML récupéré ({len(html)} chars)")
            return html
    except Exception as e:
        logger.warning(f"Playwright erreur: {e}")
        return None
    finally:
        _pw_lock.release()


# Verrou global pour sérialiser les appels Playwright (un seul navigateur à la fois)
_pw_lock = threading.Lock()


async def _playwright_scrape_pj(
    url: str,
    logger: logging.Logger,
    *,
    quoiqui: str | None = None,
    ou: str | None = None,
    site: str = "pj",
) -> str | None:
    """
    Wrapper async: exécute le scraping Playwright sync dans un thread séparé.
    Si quoiqui + ou sont fournis, utilise le mode formulaire interactif avec
    gestion de l'autocomplétion du champ 'où'.
    """
    import functools
    loop = asyncio.get_running_loop()
    executor = ThreadPoolExecutor(max_workers=1, thread_name_prefix="playwright")
    fn = functools.partial(
        _playwright_scrape_pj_sync, url, logger,
        quoiqui=quoiqui, ou=ou, site=site,
    )
    try:
        return await loop.run_in_executor(executor, fn)
    finally:
        executor.shutdown(wait=False)


_ENSEIGNE_RE = re.compile(r'enseigne\s+[«"\'"]([^»"\'\"]+)[»"\'"]', re.IGNORECASE)
_ETABLISSEMENT_RE = re.compile(r'[ée]tablissement\s+[«"\'"]([^»"\'\"]+)[»"\'"]', re.IGNORECASE)


def _extract_enseigne_from_address(address: str) -> str | None:
    """
    Extrait l'enseigne commerciale d'une adresse enrichie SIRENE.
    Ex: '78 Bd Victor Hugo, 92110 Clichy, IA: Établissement «AU PETIT MITRON» enseigne «TANIT»'
    → 'TANIT'  (enseigne prioritaire sur établissement)
    """
    if not address:
        return None
    m = _ENSEIGNE_RE.search(address)
    if m:
        name = m.group(1).strip()
        if len(name) >= 2:
            return name
    m = _ETABLISSEMENT_RE.search(address)
    if m:
        name = m.group(1).strip()
        if len(name) >= 2:
            return name
    return None


def _is_blocked_response(resp_text: str, status: int) -> bool:
    """Détecte si PagesJaunes a retourné une page de blocage (Cloudflare, CAPTCHA, etc.)."""
    if status in (403, 429, 503):
        return True
    if status == 200:
        low = resp_text[:3000].lower()
        if any(k in low for k in [
            "captcha", "cloudflare", "robot", "accès refusé",
            "access denied", "verify you are human", "ray id",
            "challenge", "just a moment", "ddos",
        ]):
            return True
        # Page vide ou trop courte (redirect vers login/CAPTCHA)
        if len(resp_text.strip()) < 500:
            return True
    return False


async def scrape_pagesjaunes_by_address(address: str, *, max_pages: int = 3) -> list[EnrichedContact]:
    """
    Scrape PagesJaunes par adresse et retourne TOUS les professionnels trouvés.
    Parcourt jusqu'à max_pages pages de résultats (default 3 → ~60 fiches max).
    Pour chaque fiche trouvée, tente de récupérer le téléphone caché via appel AJAX.
    Fallback automatique vers Playwright si httpx est bloqué.
    """
    logger = logging.getLogger("phase4")
    addr = _sanitize_address_for_search(address)
    if not addr:
        return []

    logger.info(f"PagesJaunes recherche: {addr}")
    all_rows: list[PjResult] = []

    pj_base_url = "https://www.pagesjaunes.fr/annuaire/chercherlespros"
    blocked = False

    async with httpx.AsyncClient(
        headers=_PJ_HEADERS,
        timeout=httpx.Timeout(settings.http_timeout_seconds),
        follow_redirects=True,
        http2=False,
    ) as client:
        # Initialiser la session pour obtenir les cookies PJ
        try:
            init_resp = await client.get(
                "https://www.pagesjaunes.fr/",
                headers={**_PJ_HEADERS, "Sec-Fetch-Site": "none"},
            )
            blocked = _is_blocked_response(init_resp.text, init_resp.status_code)
            await asyncio.sleep(0.5)
        except Exception:
            blocked = True

        if not blocked:
            for page in range(1, max_pages + 1):
                params: dict[str, str] = {"quoiqui": "", "ou": addr}
                if page > 1:
                    params["page"] = str(page)
                try:
                    resp = await client.get(
                        pj_base_url,
                        params=params,
                        headers={**_PJ_HEADERS, "Referer": "https://www.pagesjaunes.fr/"},
                    )
                    if _is_blocked_response(resp.text, resp.status_code):
                        logger.warning(f"  PJ: réponse bloquée (status={resp.status_code}) — tentative Playwright")
                        blocked = True
                        break
                    parsed = _parse_pagesjaunes_results(resp.text, source_url=str(resp.url))
                    all_rows.extend(parsed)
                    logger.info(f"  PJ: {len(parsed)} fiches trouvées (page {page})")
                    await asyncio.sleep(0.5 + page * 0.2)
                except Exception as e:
                    logger.warning(f"  PJ httpx erreur: {e}")
                    blocked = True
                    break

    # Fallback Playwright si httpx est bloqué — supporte plusieurs pages
    if blocked and not all_rows:
        logger.info("  PJ: tentative avec Playwright (bypass anti-bot + autocomplétion)...")
        import urllib.parse as _urlparse
        pw_pages = min(max_pages, 3)  # pas plus de 3 pages en Playwright (lent)
        pw_total = 0
        for pw_page in range(1, pw_pages + 1):
            pw_params: dict[str, str] = {"quoiqui": "", "ou": addr}
            if pw_page > 1:
                pw_params["page"] = str(pw_page)
            params_str = _urlparse.urlencode(pw_params)
            pw_url = f"{pj_base_url}?{params_str}"
            pw_html = await _playwright_scrape_pj(
                pw_url, logger,
                quoiqui="" if pw_page == 1 else None,  # autocomplétion seulement page 1
                ou=addr if pw_page == 1 else None,
                site="pj",
            )
            if pw_html:
                parsed = _parse_pagesjaunes_results(pw_html, source_url=pw_url)
                all_rows.extend(parsed)
                pw_total += len(parsed)
                logger.info(f"  PJ Playwright: {len(parsed)} fiches (page {pw_page})")
                if len(parsed) == 0:
                    break  # plus de résultats, arrêter
            else:
                logger.warning(f"  PJ Playwright: aucun HTML (page {pw_page})")
                break
        logger.info(f"  PJ Playwright: total {pw_total} fiches trouvées")

    # Récupérer les téléphones cachés via AJAX
    # On tente SYSTÉMATIQUEMENT l'AJAX pour tout listing_id connu car PJ masque souvent
    # les numéros même quand un numéro partiel est affiché.
    if all_rows:
        async with httpx.AsyncClient(
            headers=_PJ_HEADERS,
            timeout=httpx.Timeout(settings.http_timeout_seconds),
            follow_redirects=True,
        ) as phone_client:
            for i, row in enumerate(all_rows):
                if row.listing_id:
                    logger.debug(f"  PJ: AJAX téléphone → {row.nom} (id={row.listing_id})")
                    phone = await _fetch_pj_phone(phone_client, row.listing_id, logger)
                    if phone and phone != row.telephone:
                        logger.info(f"  PJ: téléphone récupéré/corrigé: {row.nom} → {phone}")
                        all_rows[i] = PjResult(
                            profession=row.profession, nom=row.nom, telephone=phone,
                            adresse=row.adresse, site_web=row.site_web,
                            source_url=row.source_url, rank=row.rank,
                            listing_id=row.listing_id, email=row.email,
                        )
                        await asyncio.sleep(0.3)

    # Convertir en EnrichedContact — garder TOUS les professionnels trouvés
    _cp_ville_re = re.compile(r"(\d{5})\s+(.+)$")

    results: list[EnrichedContact] = []
    seen: set[tuple[str, str, str]] = set()
    for r in all_rows:
        # Skip uniquement les fiches sans aucune info utile
        if not r.nom and not r.telephone:
            logger.debug(f"  PJ: fiche ignorée (ni nom ni tel) — listing_id={r.listing_id}")
            continue
        key = ((r.nom or "").lower(), (r.adresse or "").lower(), r.telephone or "")
        if key in seen:
            continue
        seen.add(key)
        final_nom = (r.nom or r.profession or "").strip()
        if not final_nom:
            logger.warning(f"  PJ: fiche sans nom — listing_id={r.listing_id}, tel={r.telephone}")
            final_nom = f"Professionnel PJ #{r.listing_id or r.rank}"

        # Extraire code_postal et ville depuis l'adresse PJ (ex: "12 Rue de la Paix 75001 Paris")
        cp_pj: str | None = None
        ville_pj: str | None = None
        if r.adresse:
            m_cpv = _cp_ville_re.search(r.adresse.strip())
            if m_cpv:
                cp_pj = m_cpv.group(1)
                ville_pj = m_cpv.group(2).strip(" ,.").title()

        results.append(EnrichedContact(
            nom=final_nom[:255],
            type="ENTREPRISE",
            telephone=r.telephone,
            email=r.email,
            adresse=r.adresse,
            code_postal=cp_pj,
            ville=ville_pj,
            site_web=r.site_web,
            source="PAGES_JAUNES",
            source_url=r.source_url,
            category=r.profession,
            liaison=r.profession,
        ))
    logger.info(f"  PJ: total {len(results)} professionnels récupérés à cette adresse")
    return results


# ═══════════════════════════════════════════════════════════════════════
#  PAGES BLANCHES — RECHERCHE PARTICULIERS (occupants, propriétaires personnes)
# ═══════════════════════════════════════════════════════════════════════

_PB_HEADERS = {
    "User-Agent": _PJ_HEADERS["User-Agent"],
    "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8",
    "Accept-Language": "fr-FR,fr;q=0.9",
    "Referer": "https://www.pagesblanches.fr/",
}


async def search_pagesblanches(
    nom: str,
    prenom: str | None = None,
    ville: str | None = None,
    code_postal: str | None = None,
) -> list[EnrichedContact]:
    """
    Recherche un particulier sur PagesBlanches (annuaire inversé / recherche par nom).
    Utile pour retrouver le téléphone/adresse des occupants et propriétaires personnes.
    """
    logger = logging.getLogger("phase4")
    if not nom or len(nom.strip()) < 2:
        return []

    # Construire la requête
    qui = f"{prenom or ''} {nom}".strip()
    ou = ville or code_postal or ""

    logger.info(f"  PagesBlanches recherche: {qui} à {ou}")
    results: list[EnrichedContact] = []

    pb_search_url = "https://www.pagesblanches.fr/annuaire/chercher"
    pb_html: str | None = None

    async with httpx.AsyncClient(
        headers={**_PB_HEADERS, "Sec-Fetch-Site": "none"},
        timeout=httpx.Timeout(settings.http_timeout_seconds),
        follow_redirects=True,
    ) as client:
        # Initialiser session cookies PagesBlanches
        try:
            init_r = await client.get("https://www.pagesblanches.fr/")
            pb_blocked = _is_blocked_response(init_r.text, init_r.status_code)
            await asyncio.sleep(0.4)
        except Exception:
            pb_blocked = True

        if not pb_blocked:
            try:
                params: dict[str, str] = {"qui": qui}
                if ou:
                    params["ou"] = ou
                resp = await client.get(
                    pb_search_url,
                    params=params,
                    headers={**_PB_HEADERS, "Referer": "https://www.pagesblanches.fr/"},
                )
                if not _is_blocked_response(resp.text, resp.status_code):
                    pb_html = resp.text
                else:
                    logger.warning(f"  PB: bloqué (status={resp.status_code}) — tentative Playwright")
                    pb_blocked = True
            except Exception as e:
                logger.debug(f"PagesBlanches httpx error: {e}")
                pb_blocked = True

    # Fallback Playwright si httpx est bloqué
    if pb_blocked or not pb_html:
        logger.info("  PB: tentative Playwright (autocomplétion 'où')...")
        import urllib.parse as _urlparse
        params_str = _urlparse.urlencode({"qui": qui, "ou": ou} if ou else {"qui": qui})
        pw_url = f"{pb_search_url}?{params_str}"
        pb_html = await _playwright_scrape_pj(
            pw_url, logger,
            quoiqui=qui,
            ou=ou or "",
            site="pb",
        )

    if not pb_html:
        return results

    def _parse_pb_cards(html: str, source_url: str) -> list[EnrichedContact]:
        """Parse les fiches PagesBlanches."""
        out: list[EnrichedContact] = []
        s = BeautifulSoup(html, "lxml")

        # Supprimer la section "à proximité" avant de parser
        _PROXIMITY_TEXTS = (
            "à proximité", "a proximite", "personnes proches",
            "dans les environs", "également disponibles", "suggestions",
            "autres résultats", "aussi dans",
        )
        for el in s.find_all(["h2", "h3", "h4", "section", "div", "span"], string=True):
            txt = (el.get_text(" ", strip=True) or "").lower()
            if any(kw in txt for kw in _PROXIMITY_TEXTS):
                parent = el.parent
                found = False
                for child in list(parent.children):
                    if child == el:
                        found = True
                    if found and hasattr(child, "decompose"):
                        child.decompose()
                break

        cards = s.select("li.bi-generic, li.bi")
        if not cards:
            cards = s.select("article.bi-bloc, li.bi-bloc, div.bi-bloc")
        if not cards:
            cards = s.select("[data-pjeid], [data-id]")
        if not cards:
            cards = s.select("[class*='result'], [class*='personne']")
        if not cards:
            cards = s.select("main li, main article, .bi-list li")

        seen_pb: set[str] = set()
        for card in cards[:10]:
            # Nom — plusieurs sélecteurs PB selon version
            name_node = card.select_one(
                ".bi-denomination a, .denomination-links a, "
                "h2.denomination a, h3.denomination a, "
                "h2 a, h3 a, [class*='denomination'] a"
            )
            found_name = norm_text(name_node.get_text(" ", strip=True)) if name_node else None
            if not found_name or len(found_name) < 3:
                continue
            name_key = found_name.lower()
            if name_key in seen_pb:
                continue
            seen_pb.add(name_key)

            # Adresse
            addr_node = card.select_one(
                "address.bi-address, .bi-address, [class*='address'], address"
            )
            found_addr = norm_text(addr_node.get_text(" ", strip=True)) if addr_node else None

            # Téléphone (souvent caché — PB utilise le même mécanisme que PJ)
            telephone = None
            tel_node = card.select_one("a[href^='tel:']")
            if tel_node:
                telephone = (
                    _extract_phone((tel_node.get("href") or "").replace("tel:", ""))
                    or _extract_phone(tel_node.get_text(" ", strip=True))
                )
            if not telephone:
                for sel in [
                    ".bi-phone .number", ".bi-phone .coord-val",
                    ".bi-phone", "[class*='phone'] .number",
                    "[class*='numero']", ".coord-val", "[data-phone]",
                ]:
                    pn = card.select_one(sel)
                    if pn:
                        telephone = (
                            _extract_phone(pn.get("data-phone", ""))
                            or _extract_phone(pn.get_text(" ", strip=True))
                        )
                        if telephone:
                            break
            if not telephone:
                telephone = _extract_phone(card.get_text(" ", strip=True))

            out.append(EnrichedContact(
                nom=found_name[:255],
                type="PERSONNE",
                telephone=telephone,
                adresse=found_addr,
                source="PAGES_BLANCHES",
                source_url=source_url,
                liaison="Particulier",
            ))
        return out

    results = _parse_pb_cards(pb_html, pb_search_url)
    return results[:5]


async def search_pagesjaunes_by_name(
    company_name: str,
    ville: str | None = None,
) -> list[EnrichedContact]:
    """
    Recherche une entreprise/professionnel sur PagesJaunes par nom (pas par adresse).
    Utile pour les propriétaires entreprises, syndics, gestionnaires identifiés en Phase 3.
    Récupère le téléphone caché via l'appel AJAX.
    """
    logger = logging.getLogger("phase4")
    if not company_name or len(company_name.strip()) < 2:
        return []

    search_term = company_name.strip()
    ou = ville or ""

    logger.info(f"  PagesJaunes recherche nom: {search_term} à {ou}")

    # Priorité SerpAPI si clé disponible (bypass Cloudflare)
    if settings.serpapi_key:
        serp_results = await _search_pagesjaunes_via_serpapi(search_term, ville=ou or None, logger=logger)
        if serp_results:
            return [EnrichedContact(
                nom=r.nom, type=r.type, telephone=r.telephone,
                email=r.email, site_web=r.site_web,
                adresse=r.adresse, source=r.source, source_url=r.source_url,
            ) for r in serp_results]

    pj_url = "https://www.pagesjaunes.fr/annuaire/chercherlespros"
    pj_html: str | None = None
    pj_source_url = pj_url

    async with httpx.AsyncClient(
        headers=_PJ_HEADERS,
        timeout=httpx.Timeout(settings.http_timeout_seconds),
        follow_redirects=True,
    ) as client:
        pj_blocked = False
        try:
            init_r = await client.get("https://www.pagesjaunes.fr/")
            pj_blocked = _is_blocked_response(init_r.text, init_r.status_code)
            await asyncio.sleep(0.4)
        except Exception:
            pj_blocked = True

        if not pj_blocked:
            try:
                params: dict[str, str] = {"quoiqui": search_term}
                if ou:
                    params["ou"] = ou
                resp = await client.get(
                    pj_url,
                    params=params,
                    headers={**_PJ_HEADERS, "Referer": "https://www.pagesjaunes.fr/"},
                )
                if not _is_blocked_response(resp.text, resp.status_code):
                    pj_html = resp.text
                    pj_source_url = str(resp.url)
                else:
                    pj_blocked = True
            except Exception as e:
                logger.debug(f"PagesJaunes name search httpx error: {e}")
                pj_blocked = True

    if pj_blocked or not pj_html:
        # Fallback Playwright avec gestion autocomplétion 'où'
        logger.info(f"  PJ nom: tentative Playwright pour '{search_term}' à '{ou}'")
        import urllib.parse as _urlparse
        p = {"quoiqui": search_term}
        if ou:
            p["ou"] = ou
        pw_url = f"{pj_url}?{_urlparse.urlencode(p)}"
        pj_html = await _playwright_scrape_pj(
            pw_url, logger,
            quoiqui=search_term,
            ou=ou or "",
            site="pj",
        )
        pj_source_url = pw_url

        # Dernier fallback: DuckDuckGo search pour trouver au moins le site web
        if not pj_html:
            web_result = await search_company_web(search_term, address=ou or None)
            if web_result:
                return [web_result]
            return []

    parsed = _parse_pagesjaunes_results(pj_html, source_url=pj_source_url)

    # Récupérer les téléphones cachés
    async with httpx.AsyncClient(
        headers=_PJ_HEADERS,
        timeout=httpx.Timeout(settings.http_timeout_seconds),
        follow_redirects=True,
    ) as phone_client:
        for i, row in enumerate(parsed):
            if not row.telephone and row.listing_id:
                phone = await _fetch_pj_phone(phone_client, row.listing_id, logger)
                if phone:
                    parsed[i] = PjResult(
                        profession=row.profession, nom=row.nom, telephone=phone,
                        adresse=row.adresse, site_web=row.site_web,
                        source_url=row.source_url, rank=row.rank,
                        listing_id=row.listing_id,
                    )
                    await asyncio.sleep(0.3)

    results: list[EnrichedContact] = []
    for r in parsed[:5]:
        results.append(EnrichedContact(
            nom=(r.nom or company_name)[:255],
            type="ENTREPRISE",
            telephone=r.telephone,
            adresse=r.adresse,
            site_web=r.site_web,
            source="PAGES_JAUNES",
            source_url=r.source_url,
            category=r.profession,
            liaison=r.profession,
        ))
    return results


async def search_company_web(
    company_name: str,
    address: str | None = None,
) -> EnrichedContact | None:
    """
    Recherche une entreprise via DuckDuckGo pour trouver son site web,
    puis visite le site pour extraire téléphone + email.
    Utile pour les SCI, syndics, gestionnaires identifiés en Phase 3.
    """
    logger = logging.getLogger("phase4")
    if not company_name or len(company_name.strip()) < 3:
        return None

    query = company_name
    if address:
        query = f"{company_name} {address}"

    async with httpx.AsyncClient(
        headers=_PJ_HEADERS,
        timeout=httpx.Timeout(settings.phase4_search_timeout_seconds),
        follow_redirects=True,
    ) as client:
        try:
            resp = await client.get(
                "https://html.duckduckgo.com/html/",
                params={"q": query},
            )
            if resp.status_code != 200:
                return None

            soup = BeautifulSoup(resp.text, "lxml")
            for r in soup.select(".result__body, .result")[:3]:
                title_el = r.select_one(".result__title a, .result__a")
                if not title_el:
                    continue
                name = norm_text(title_el.get_text(" ", strip=True))
                if not name or len(name) < 3:
                    continue

                snippet_el = r.select_one(".result__snippet")
                snippet = norm_text(snippet_el.get_text(" ", strip=True)) if snippet_el else ""

                phone = _extract_phone(snippet)
                email_match = _EMAIL_RE.search(snippet)
                email = email_match.group(0).lower() if email_match else None
                site_web = _normalize_web_url(title_el.get("href") or "")

                # Visiter le site web pour extraire téléphone + email
                if site_web and (not phone or not email):
                    try:
                        site_phone, site_email = await _scrape_phone_email_from_site(
                            client, site_web, logger=logger
                        )
                        if not phone and site_phone:
                            phone = site_phone
                        if not email and site_email:
                            email = site_email
                    except Exception:
                        pass

                # Retourner si on a au moins tél, email OU site web
                if phone or email or site_web:
                    return EnrichedContact(
                        nom=company_name[:255],
                        type="ENTREPRISE",
                        telephone=phone,
                        email=email,
                        site_web=site_web,
                        source="WEB_SEARCH",
                        source_url=str(resp.url),
                        adresse=address,
                    )

        except Exception as e:
            logger.debug(f"Company web search error: {e}")

    return None


# ═══════════════════════════════════════════════════════════════════════
#  CHARGEMENT CONTACTS PHASE 3 DEPUIS LA DB
# ═══════════════════════════════════════════════════════════════════════

def _load_phase3_data_for_immeuble(db, imm_id: int) -> dict[str, Any]:
    """
    Charge TOUS les contacts (personnes) et entreprises (companies) liés
    à un immeuble depuis la base de données.
    Ce sont les données extraites par Phase 3 (regex + IA).
    """
    # Contacts personnes liés à l'immeuble
    persons: list[dict[str, Any]] = []
    ci_links = (
        db.query(WbccContactImmeuble)
        .filter(WbccContactImmeuble.idImmeubleF == int(imm_id))
        .all()
    )
    for ci in ci_links:
        c = db.query(WbccContact).filter(WbccContact.idContact == ci.idContactF).first()
        if c:
            persons.append({
                "id": c.idContact,
                "prenom": c.prenom,
                "nom": c.nom,
                "civilite": c.civilite,
                "tel": c.tel,
                "email": c.email,
                "adresse": c.adresse,
                "code_postal": c.codePostal,
                "ville": c.ville,
                "role": ci.liaison or c.poste or c.statut,
                "type": "PERSONNE",
            })

    # Entreprises liées à l'immeuble
    companies: list[dict[str, Any]] = []
    comp_links = (
        db.query(WbccCompanyImmeuble)
        .filter(WbccCompanyImmeuble.idImmeubleF == int(imm_id))
        .all()
    )
    for cl in comp_links:
        co = db.query(WbccCompany).filter(WbccCompany.idCompany == cl.idCompanyF).first()
        if co:
            companies.append({
                "id": co.idCompany,
                "nom": co.name,
                "tel": co.businessPhone,
                "email": co.email,
                "adresse": co.businessLine1,
                "code_postal": co.businessPostalCode,
                "ville": co.businessCity,
                "site_web": co.webaddress,
                "siren": co.numeroRCS,
                "role": cl.liaison,
                "type": "ENTREPRISE",
            })

    return {"persons": persons, "companies": companies}


async def _enrich_phase3_contacts(
    phase3_data: dict[str, Any],
    normalized_addr: str,
    ville: str | None,
    code_postal: str | None,
    logger: logging.Logger,
) -> list[EnrichedContact]:
    """
    Pour chaque contact/entreprise Phase 3 qui n'a PAS encore de téléphone/email,
    tente de retrouver ses coordonnées via:
    - PagesJaunes (entreprises, propriétaires pros)
    - PagesBlanches (particuliers: occupants, propriétaires personnes)
    - DuckDuckGo + scraping site web (sociétés, SCI, syndics)
    - Pappers (si SIREN disponible)
    """
    enriched: list[EnrichedContact] = []

    # ── Enrichir les ENTREPRISES liées (syndics, SCI, gestionnaires) ──
    for comp in phase3_data.get("companies", []):
        comp_name = (comp.get("nom") or "").strip()
        if not comp_name or len(comp_name) < 3:
            continue

        has_tel = bool(comp.get("tel"))
        has_email = bool(comp.get("email"))
        if has_tel and has_email:
            # Déjà complet, on l'inclut tel quel
            enriched.append(EnrichedContact(
                nom=comp_name[:255],
                type="ENTREPRISE",
                telephone=comp.get("tel"),
                email=comp.get("email"),
                site_web=comp.get("site_web"),
                adresse=comp.get("adresse"),
                code_postal=comp.get("code_postal"),
                ville=comp.get("ville"),
                siren=comp.get("siren"),
                source="PHASE3_DB",
                liaison=comp.get("role"),
            ))
            continue

        logger.info(f"  Enrichissement entreprise Phase 3: {comp_name}")

        # 1) PagesJaunes par nom d'entreprise
        try:
            pj_results = await search_pagesjaunes_by_name(comp_name, ville=ville)
            for pj in pj_results:
                if pj.telephone or pj.email:
                    enriched.append(EnrichedContact(
                        nom=comp_name[:255],
                        type="ENTREPRISE",
                        telephone=pj.telephone or comp.get("tel"),
                        email=pj.email or comp.get("email"),
                        site_web=pj.site_web or comp.get("site_web"),
                        adresse=pj.adresse or comp.get("adresse"),
                        siren=comp.get("siren"),
                        source="PAGES_JAUNES+PHASE3",
                        liaison=comp.get("role"),
                    ))
                    break
        except Exception:
            pass

        # 2) Pappers si SIREN
        siren = comp.get("siren")
        if siren and not any(e.nom == comp_name for e in enriched):
            try:
                pappers_data = await enrich_from_pappers(siren)
                if pappers_data:
                    tel = (pappers_data.get("telephone") or "").strip()
                    email = (pappers_data.get("email") or "").strip()
                    site = (pappers_data.get("site_web") or pappers_data.get("site_internet") or "").strip()
                    if tel or email:
                        enriched.append(EnrichedContact(
                            nom=comp_name[:255],
                            type="ENTREPRISE",
                            telephone=tel or comp.get("tel"),
                            email=email or comp.get("email"),
                            site_web=site or comp.get("site_web"),
                            siren=siren,
                            source="PAPPERS+PHASE3",
                            liaison=comp.get("role"),
                        ))
            except Exception:
                pass

        # 3) Recherche web DDG + scraping site
        if not any(e.nom == comp_name for e in enriched):
            try:
                web_result = await search_company_web(comp_name, address=normalized_addr)
                if web_result:
                    web_result.liaison = comp.get("role")
                    web_result.source = "WEB_SEARCH+PHASE3"
                    enriched.append(web_result)
            except Exception:
                pass

        # 4) Fallback garanti : ajouter la société Phase 3 même sans tél/email
        # (le nom + SIREN + adresse sont déjà des données utiles)
        if not any(e.nom == comp_name for e in enriched):
            enriched.append(EnrichedContact(
                nom=comp_name[:255],
                type="ENTREPRISE",
                telephone=comp.get("tel") or None,
                email=comp.get("email") or None,
                site_web=comp.get("site_web") or None,
                adresse=comp.get("adresse") or normalized_addr,
                code_postal=comp.get("code_postal"),
                ville=comp.get("ville"),
                siren=comp.get("siren"),
                source="PHASE3_DB",
                liaison=comp.get("role"),
            ))
            logger.debug(f"  Fallback: {comp_name} ajouté sans enrichissement (Phase3)")

    # ── Enrichir les PERSONNES liées (occupants, propriétaires) ──
    for person in phase3_data.get("persons", []):
        nom = (person.get("nom") or "").strip()
        prenom = (person.get("prenom") or "").strip()
        if not nom or len(nom) < 2:
            continue

        has_tel = bool(person.get("tel"))
        has_email = bool(person.get("email"))
        if has_tel and has_email:
            enriched.append(EnrichedContact(
                nom=f"{prenom} {nom}".strip()[:255],
                type="PERSONNE",
                telephone=person.get("tel"),
                email=person.get("email"),
                adresse=person.get("adresse"),
                source="PHASE3_DB",
                liaison=person.get("role"),
            ))
            continue

        role = (person.get("role") or "").lower()
        full_name = f"{prenom} {nom}".strip()
        logger.info(f"  Enrichissement personne Phase 3: {full_name} ({role})")

        # PagesBlanches pour TOUTES les personnes (occupants, locataires, propriétaires, ...)
        # PagesJaunes = pros uniquement → PagesBlanches est la source pour les particuliers
        _ROLES_PARTICULIER = {
            "occupant", "locataire", "particulier", "",
            "propriétaire", "proprietaire", "copropriétaire", "coproprietaire",
            "héritier", "heritier", "nu-propriétaire", "nu-proprietaire",
        }
        if role in _ROLES_PARTICULIER or not role:
            try:
                pb_results = await search_pagesblanches(
                    nom=nom, prenom=prenom or None,
                    ville=ville, code_postal=code_postal,
                )
                for pb in pb_results:
                    if pb.telephone:
                        enriched.append(EnrichedContact(
                            nom=full_name[:255],
                            type="PERSONNE",
                            telephone=pb.telephone or person.get("tel"),
                            email=pb.email or person.get("email"),
                            adresse=pb.adresse or person.get("adresse"),
                            source="PAGES_BLANCHES+PHASE3",
                            liaison=person.get("role"),
                        ))
                        break
            except Exception:
                pass

        # PagesJaunes seulement si la personne a un rôle PRO (syndic, gérant, notaire, admin...)
        # Évite les 403 inutiles pour des particuliers non listés sur PJ
        _ROLES_PRO = {
            "syndic", "gérant", "gerant", "directeur", "notaire", "avocat",
            "administrateur", "gestionnaire", "mandataire", "représentant",
            "legal representative", "président", "president",
        }
        is_pro = any(r in role for r in _ROLES_PRO)
        if is_pro and not any(e.nom == full_name for e in enriched):
            try:
                pj_results = await search_pagesjaunes_by_name(full_name, ville=ville)
                for pj in pj_results:
                    if pj.telephone:
                        enriched.append(EnrichedContact(
                            nom=full_name[:255],
                            type="PERSONNE",
                            telephone=pj.telephone or person.get("tel"),
                            email=pj.email or person.get("email"),
                            adresse=pj.adresse or person.get("adresse"),
                            source="PAGES_JAUNES+PHASE3",
                            liaison=person.get("role"),
                        ))
                        break
            except Exception:
                pass

        # Fallback DDG pour personnes : chercher nom + ville sur le web
        if not any(e.nom == full_name for e in enriched):
            try:
                web_result = await search_company_web(
                    full_name,
                    address=f"{ville or ''} {code_postal or ''}".strip() or normalized_addr,
                )
                if web_result:
                    web_result.type = "PERSONNE"
                    web_result.liaison = person.get("role")
                    web_result.source = "WEB_SEARCH+PHASE3"
                    enriched.append(web_result)
            except Exception:
                pass

        # Fallback garanti : ajouter la personne Phase 3 même sans tél/email
        if not any(e.nom == full_name for e in enriched):
            enriched.append(EnrichedContact(
                nom=full_name[:255],
                type="PERSONNE",
                telephone=person.get("tel") or None,
                email=person.get("email") or None,
                adresse=person.get("adresse") or normalized_addr,
                code_postal=person.get("code_postal"),
                ville=person.get("ville"),
                source="PHASE3_DB",
                liaison=person.get("role"),
            ))
            logger.debug(f"  Fallback: {full_name} ajouté sans enrichissement (Phase3)")

    return enriched


# ═══════════════════════════════════════════════════════════════════════
#  PERSISTANCE DB
# ═══════════════════════════════════════════════════════════════════════

def _resolve_arrete_for_immeuble(db, immeuble_id: int) -> WbccArrete | None:
    """Retourne l'arrêté le plus récent lié à l'immeuble (si trouvé)."""
    link = (
        db.query(WbccArreteImmeuble)
        .filter(WbccArreteImmeuble.idImmeubleF == int(immeuble_id))
        .order_by(WbccArreteImmeuble.idArreteImmeuble.desc())
        .first()
    )
    if not link:
        return None
    return db.query(WbccArrete).filter(WbccArrete.idArrete == int(link.idArreteF)).first()


async def _persist_enriched_contacts_via_crm(
    db,
    contacts: list[EnrichedContact],
    immeuble_id: int,
) -> dict[str, int]:
    """Persiste l'enrichissement Phase 4 via API CRM (saveArrete.php)."""
    imm = db.query(WbccImmeuble).filter(WbccImmeuble.idImmeuble == int(immeuble_id)).first()
    if not imm:
        raise RuntimeError(f"Immeuble introuvable pour persistance CRM: {immeuble_id}")

    arrete = _resolve_arrete_for_immeuble(db, int(immeuble_id))
    if not arrete or not (arrete.numeroArrete or "").strip():
        raise RuntimeError(
            f"Aucun arrêté lié à l'immeuble {immeuble_id} (numeroArrete requis pour saveArrete)"
        )

    contacts_payload: list[dict[str, Any]] = []
    companies_payload: list[dict[str, Any]] = []
    companies_created = 0
    contacts_created = 0

    for c in contacts:
        if c.type in ("ENTREPRISE", "SYNDIC"):
            manager_indexes: list[int] = []
            for dir_name in c.dirigeants[:5]:
                dn = (dir_name or "").strip()
                if not dn:
                    continue
                parts = dn.split(" ", 1)
                manager_indexes.append(len(contacts_payload))
                contacts_payload.append(
                    {
                        "civilite": "",
                        "prenom": (parts[0] if len(parts) > 1 else "")[:100],
                        "nom": (parts[1] if len(parts) > 1 else parts[0])[:100],
                        "tel": "",
                        "email": "",
                        "role": "DIRIGEANT",
                        "indexImmeubles": [0],
                    }
                )
                contacts_created += 1

            companies_payload.append(
                {
                    "name": (c.nom or "")[:255],
                    "businessPhone": (c.telephone or "")[:30],
                    "email": (c.email or "")[:255],
                    "numeroSiret": (c.siren or "")[:14],
                    "numeroRCS": (c.siren or "")[:50],
                    "businessLine1": (c.adresse or imm.adresse or "")[:255],
                    "businessPostal": (c.code_postal or imm.codePostal or "")[:10],
                    "businessCity": (c.ville or imm.ville or "")[:100],
                    "role": (c.liaison or c.type or "ENTREPRISE")[:50],
                    "indexImmeubles": [0],
                    "indexContactsGerants": manager_indexes,
                }
            )
            companies_created += 1
            continue

        parts = (c.nom or "").strip().split(" ", 1)
        contacts_payload.append(
            {
                "civilite": "",
                "prenom": (parts[0] if len(parts) > 1 else "")[:100],
                "nom": (parts[1] if len(parts) > 1 else parts[0])[:100],
                "tel": (c.telephone or "")[:30],
                "email": (c.email or "")[:255],
                "role": (c.liaison or c.type or "PERSONNE")[:50],
                "indexImmeubles": [0],
            }
        )
        contacts_created += 1

    payload = {
        "arrete": {
            "numeroArrete": (arrete.numeroArrete or "")[:64],
            "titreArrete": (arrete.titreArrete or "")[:255],
            "typeArrete": (arrete.typeArrete or "")[:100],
            "dateArrete": arrete.dateArrete.isoformat() if getattr(arrete, "dateArrete", None) else None,
            "departementArrete": (arrete.departementArrete or "")[:100],
            "communeArrete": (arrete.communeArrete or "")[:100],
        },
        "immeubles": [
            {
                "adresse": (imm.adresse or "")[:255],
                "codePostal": (imm.codePostal or "")[:25],
                "ville": (imm.ville or "")[:100],
                "departement": (imm.departement or "")[:100],
                "codeInseeCommune": (imm.codeInseeCommune or "")[:10],
                "liaisonArrete": "principal",
                "confidence": 0.95,
                "sourceExcerpt": "phase4_enrichment",
            }
        ],
        "contacts": contacts_payload,
        "companies": companies_payload,
        "meta": {
            "extractor": "phase4_v1",
            "run_id": sha256_hex(utcnow_iso()),
            "ai_confidence": 85,
            "scraped_at": utcnow_iso(),
        },
    }

    crm_result = await save_arrete_to_crm(payload)
    if not crm_result.ok:
        raise RuntimeError(f"Phase4 CRM saveArrete échoué: {crm_result.error}")

    return {
        "companies_created": companies_created,
        "contacts_created": contacts_created,
        "links_created": len(contacts_payload) + len(companies_payload),
    }


def _persist_enriched_contacts(
    db,
    contacts: list[EnrichedContact],
    immeuble_id: int,
) -> dict[str, int]:
    """Persiste les contacts enrichis dans la base de données WBCC."""
    companies_created = 0
    contacts_created = 0
    links_created = 0

    for contact in contacts:
        if contact.type in ("ENTREPRISE", "SYNDIC"):
            # Chercher/créer dans wbccgroup_company
            # Normaliser le nom pour éviter les doublons liés à la casse ou aux espaces
            nom_normalized = contact.nom.strip()[:255]
            nom_lower = nom_normalized.lower()
            existing = (
                db.query(WbccCompany)
                .filter(
                    WbccCompany.name.ilike(nom_lower)  # case-insensitive
                )
                .first()
            )
            if not existing:
                existing = WbccCompany(
                    numeroCompany=sha256_hex(f"phase4|{contact.nom}")[:255],
                    name=contact.nom[:255],
                    email=contact.email,
                    businessPhone=contact.telephone,
                    businessLine1=contact.adresse[:255] if contact.adresse else None,
                    businessPostalCode=contact.code_postal[:255] if contact.code_postal else None,
                    businessCity=contact.ville[:255] if contact.ville else None,
                    webaddress=contact.site_web[:255] if contact.site_web else None,
                    numeroRCS=contact.siren,
                    category=contact.category[:255] if contact.category else "PHASE4",
                    commentaire=f"Score: {contact.score} | Source: {contact.source}",
                    auteur="webdelib-scraper-phase4",
                )
                db.add(existing)
                db.flush()
                companies_created += 1
            else:
                # Update si infos manquantes
                if not existing.businessPhone and contact.telephone:
                    existing.businessPhone = contact.telephone
                if not existing.email and contact.email:
                    existing.email = contact.email
                if not existing.webaddress and contact.site_web:
                    existing.webaddress = contact.site_web[:255]
                if not existing.numeroRCS and contact.siren:
                    existing.numeroRCS = contact.siren
                db.flush()

            # Lien company <-> immeuble
            link = (
                db.query(WbccCompanyImmeuble)
                .filter(
                    WbccCompanyImmeuble.idCompanyF == existing.idCompany,
                    WbccCompanyImmeuble.idImmeubleF == immeuble_id,
                )
                .first()
            )
            if not link:
                db.add(WbccCompanyImmeuble(
                    numeroCompanyImmeuble=sha256_hex(f"phase4|{existing.idCompany}|{immeuble_id}")[:50],
                    idCompanyF=int(existing.idCompany),
                    idImmeubleF=int(immeuble_id),
                    liaison=(contact.liaison or contact.type)[:255],
                ))
                links_created += 1

            # Ajouter les dirigeants comme contacts
            for dir_name in contact.dirigeants[:5]:
                dir_name_clean = norm_text(dir_name).strip()
                if not dir_name_clean or len(dir_name_clean) < 3:
                    continue
                parts = dir_name_clean.split(" ", 1)
                prenom = parts[0][:255] if len(parts) > 1 else None
                nom = (parts[1] if len(parts) > 1 else parts[0])[:255]

                dir_contact = (
                    db.query(WbccContact)
                    .filter(WbccContact.nom == nom, WbccContact.prenom == prenom)
                    .first()
                )
                if not dir_contact:
                    dir_contact = WbccContact(
                        numeroContact=sha256_hex(f"phase4|dir|{dir_name_clean}")[:100],
                        prenom=prenom,
                        nom=nom,
                        poste="Dirigeant",
                        etatContact=int(settings.wbcc_etat_contact),
                    )
                    db.add(dir_contact)
                    db.flush()
                    contacts_created += 1

                # Lien dirigeant <-> company
                cc_link = (
                    db.query(WbccCompanyContact)
                    .filter(
                        WbccCompanyContact.idContactF == dir_contact.idContact,
                        WbccCompanyContact.idCompanyF == existing.idCompany,
                    )
                    .first()
                )
                if not cc_link:
                    db.add(WbccCompanyContact(
                        idContactF=int(dir_contact.idContact),
                        idCompanyF=int(existing.idCompany),
                    ))

        else:
            # PERSONNE -> wbccgroup_contact
            parts = contact.nom.split(" ", 1)
            prenom = parts[0][:255] if len(parts) > 1 else None
            nom = (parts[1] if len(parts) > 1 else parts[0])[:255]

            existing_contact = (
                db.query(WbccContact)
                .filter(WbccContact.nom == nom)
                .first()
            )
            if not existing_contact:
                existing_contact = WbccContact(
                    numeroContact=sha256_hex(f"phase4|{contact.nom}")[:100],
                    prenom=prenom,
                    nom=nom,
                    tel=contact.telephone,
                    email=contact.email,
                    adresse=contact.adresse[:255] if contact.adresse else None,
                    codePostal=contact.code_postal[:25] if contact.code_postal else None,
                    ville=contact.ville[:255] if contact.ville else None,
                    poste=contact.liaison,
                    commentaire=f"Score: {contact.score} | Source: {contact.source}",
                    etatContact=int(settings.wbcc_etat_contact),
                )
                db.add(existing_contact)
                db.flush()
                contacts_created += 1

            # Lien contact <-> immeuble
            ci_link = (
                db.query(WbccContactImmeuble)
                .filter(
                    WbccContactImmeuble.idContactF == existing_contact.idContact,
                    WbccContactImmeuble.idImmeubleF == immeuble_id,
                )
                .first()
            )
            if not ci_link:
                db.add(WbccContactImmeuble(
                    numeroContactImmeuble=sha256_hex(f"phase4|ci|{existing_contact.idContact}|{immeuble_id}")[:50],
                    idImmeubleF=int(immeuble_id),
                    idContactF=int(existing_contact.idContact),
                    liaison=(contact.liaison or contact.type)[:255],
                ))
                links_created += 1

    # Historique
    user_id = settings.wbcc_history_user_id
    if user_id is not None:
        db.add(WbccHistory(
            action=f"{settings.wbcc_history_action_phase4_immeuble}|{immeuble_id}"[:255],
            nomComplet=settings.wbcc_history_nom_complet[:255],
            idUtilisateurF=int(user_id),
            idImmeubleF=int(immeuble_id),
        ))

    return {
        "companies_created": companies_created,
        "contacts_created": contacts_created,
        "links_created": links_created,
    }


# ═══════════════════════════════════════════════════════════════════════
#  ENRICHISSEMENT IMMEUBLE (BAN lat/lon/INSEE)
# ═══════════════════════════════════════════════════════════════════════

def _enrich_immeuble_with_ban(db, imm: WbccImmeuble, ban_data: dict[str, Any]) -> None:
    """Met à jour l'immeuble avec les données BAN (lat, lon, code INSEE)."""
    updated = False
    if ban_data.get("latitude") and not imm.latitude:
        imm.latitude = float(ban_data["latitude"])
        updated = True
    if ban_data.get("longitude") and not imm.longitude:
        imm.longitude = float(ban_data["longitude"])
        updated = True
    if ban_data.get("code_insee") and not imm.codeInseeCommune:
        imm.codeInseeCommune = str(ban_data["code_insee"])[:10]
        updated = True
    if ban_data.get("code_postal") and not imm.codePostal:
        imm.codePostal = str(ban_data["code_postal"])[:25]
        updated = True
    if ban_data.get("ville") and not imm.ville:
        imm.ville = str(ban_data["ville"])[:100]
        updated = True
    if updated:
        db.flush()


# ═══════════════════════════════════════════════════════════════════════
#  ORCHESTRATION PHASE 4 COMPLÈTE
# ═══════════════════════════════════════════════════════════════════════

async def run_phase4_async(
    address: str | None = None,
    addresses_file: str | None = None,
    *,
    immeuble_id: int | None = None,
    contact_id: int | None = None,
    company_id: int | None = None,
    scope: str | None = None,
    force: bool = False,
) -> dict[str, Any]:
    """
    Phase 4 complète: enrichissement contacts (étapes 4.1 à 4.9).

    Pipeline:
    4.1 Normalisation adresse (BAN)
    4.2 Google Business
    4.3 Enrichissement SIRENE
    4.4 Enrichissement Email (scraping site web)
    4.5 Identification Syndic
    4.6 Matching intelligent (fuzzy)
    4.7 Contacts supplémentaires
    4.8 Scoring
    4.9 Dédoublonnage
    """
    logging.basicConfig(level=logging.INFO, format="%(levelname)s:%(name)s:%(message)s")
    logger = logging.getLogger("phase4")
    logger.info("Démarrage Phase 4 — Enrichissement contacts complet")

    if settings.crm_api_only and not settings.gestion_php_base_url:
        err_out = {
            "phase": 4,
            "error": "gestion_php_base_url requis quand crm_api_only=true",
            "finished_at": utcnow_iso(),
        }
        job_state.stop(result=err_out)
        return err_out

    state = job_state.to_dict()
    if not state["running"]:
        job_state.start("enrichissement_contact")

    settings.ensure_dirs()

    # ── Résoudre les adresses ──
    addresses: list[str] = []
    immeuble_ids: list[int | None] = []

    if address:
        addresses.append(address)
        immeuble_ids.append(immeuble_id)
    elif addresses_file:
        try:
            raw = json.loads(Path(addresses_file).read_text(encoding="utf-8"))
            if isinstance(raw, list):
                addresses.extend([str(x) for x in raw if x])
                immeuble_ids.extend([None] * len(addresses))
            elif isinstance(raw, dict):
                for x in raw.get("addresses", []):
                    if x:
                        addresses.append(str(x))
                        immeuble_ids.append(None)
        except Exception as e:
            err_out = {"phase": 4, "error": f"Erreur lecture addresses_file: {e}", "finished_at": utcnow_iso()}
            job_state.stop(result=err_out)
            return err_out
    elif immeuble_id is not None:
        with SessionLocal() as db:
            imm = db.query(WbccImmeuble).filter(WbccImmeuble.idImmeuble == int(immeuble_id)).first()
            if not imm:
                err_out = {"phase": 4, "error": f"Immeuble introuvable: {immeuble_id}", "finished_at": utcnow_iso()}
                job_state.stop(result=err_out)
                return err_out
            addresses.append(_address_from_wbcc_immeuble_row(imm))
            immeuble_ids.append(immeuble_id)
    elif contact_id is not None:
        with SessionLocal() as db:
            links = db.query(WbccContactImmeuble).filter(
                WbccContactImmeuble.idContactF == int(contact_id)
            ).all()
            if not links:
                err_out = {"phase": 4, "error": f"Aucun immeuble lié au contact {contact_id}", "finished_at": utcnow_iso()}
                job_state.stop(result=err_out)
                return err_out
            for link in links:
                imm = db.query(WbccImmeuble).filter(WbccImmeuble.idImmeuble == int(link.idImmeubleF)).first()
                if imm:
                    addr = _address_from_wbcc_immeuble_row(imm)
                    if addr and len(addr) > 5:
                        addresses.append(addr)
                        immeuble_ids.append(int(imm.idImmeuble))
            if not addresses:
                err_out = {"phase": 4, "error": f"Aucune adresse exploitable pour le contact {contact_id}", "finished_at": utcnow_iso()}
                job_state.stop(result=err_out)
                return err_out
        logger.info(f"Contact {contact_id} → {len(addresses)} immeuble(s) à enrichir")
    elif company_id is not None:
        with SessionLocal() as db:
            links = db.query(WbccCompanyImmeuble).filter(
                WbccCompanyImmeuble.idCompanyF == int(company_id)
            ).all()
            if not links:
                err_out = {"phase": 4, "error": f"Aucun immeuble lié à la société {company_id}", "finished_at": utcnow_iso()}
                job_state.stop(result=err_out)
                return err_out
            for link in links:
                imm = db.query(WbccImmeuble).filter(WbccImmeuble.idImmeuble == int(link.idImmeubleF)).first()
                if imm:
                    addr = _address_from_wbcc_immeuble_row(imm)
                    if addr and len(addr) > 5:
                        addresses.append(addr)
                        immeuble_ids.append(int(imm.idImmeuble))
            if not addresses:
                err_out = {"phase": 4, "error": f"Aucune adresse exploitable pour la société {company_id}", "finished_at": utcnow_iso()}
                job_state.stop(result=err_out)
                return err_out
        logger.info(f"Société {company_id} → {len(addresses)} immeuble(s) à enrichir")
    else:
        # Mode auto: traiter tous les immeubles de la DB
        with SessionLocal() as db:
            immeubles = db.query(WbccImmeuble).all()
            for imm in immeubles:
                addr = _address_from_wbcc_immeuble_row(imm)
                if addr and len(addr) > 5:
                    addresses.append(addr)
                    immeuble_ids.append(int(imm.idImmeuble))
        if not addresses:
            err_out = {"phase": 4, "error": "Aucune adresse trouvée", "finished_at": utcnow_iso()}
            job_state.stop(result=err_out)
            return err_out

    # ── Traitement par adresse ──
    all_results: list[dict[str, Any]] = []
    total_contacts = 0
    total_companies = 0

    for idx, (addr, imm_id) in enumerate(zip(addresses, immeuble_ids)):
        if job_state.is_cancelled():
            break

        job_state.update_progress(f"Enrichissement contact — adresse {idx+1}/{len(addresses)}")
        logger.info(f"━━━ Traitement adresse {idx+1}/{len(addresses)}: {addr[:80]} ━━━")

        # ── Garde : adresse trop longue = probablement texte d'arrêté, pas une adresse ──
        # Une adresse française normale fait rarement plus de 200 caractères.
        # Tronquer au premier retour-ligne ou virgule après le code postal.
        clean_addr = addr.strip()
        if len(clean_addr) > 250:
            # Essayer d'extraire juste l'adresse (avant "DEPARTEMENT", "MAIRIE", "ARRETE", etc.)
            for marker in ["DEPARTEMENT", "MAIRIE", "ARRETE", "EXTRAIT", "REPUBLIQUE",
                           "----------", "Le commerce", "Le logement", "Cependant"]:
                cut_pos = clean_addr.find(marker)
                if cut_pos > 20:
                    clean_addr = clean_addr[:cut_pos].rstrip(" ,;.\n\r\t")
                    break
            if len(clean_addr) > 250:
                clean_addr = clean_addr[:250]
            logger.warning(f"  Adresse tronquée ({len(addr)} → {len(clean_addr)} chars): {clean_addr[:80]}...")
        addr = clean_addr

        # ── 4.1 Normalisation adresse ──
        logger.info("  4.1 Normalisation adresse (BAN)...")
        ban_data = normalize_address(addr)
        normalized_addr = ban_data.get("adresse_normalisee", addr)
        lat = ban_data.get("latitude")
        lon = ban_data.get("longitude")
        cp = ban_data.get("code_postal")
        logger.info(f"  → Adresse normalisée: {normalized_addr} (lat={lat}, lon={lon})")

        # Enrichir l'immeuble avec BAN si on a un immeuble_id
        if imm_id and settings.phase4_enrich_immeuble_with_ban:
            with SessionLocal() as db:
                imm_row = db.query(WbccImmeuble).filter(WbccImmeuble.idImmeuble == int(imm_id)).first()
                if imm_row:
                    _enrich_immeuble_with_ban(db, imm_row, ban_data)
                    db.commit()

        all_contacts: list[EnrichedContact] = []

        # ── 4.2 Google Business ──
        logger.info("  4.2 Recherche Google Business...")
        # Priorité: SerpAPI (fiable, pas de blocage) > DuckDuckGo (fallback gratuit)
        if settings.serpapi_key:
            gb_contacts = await _search_via_serpapi_local(normalized_addr, logger)
        else:
            gb_contacts = await search_google_business(normalized_addr, lat=lat, lon=lon)
        all_contacts.extend(gb_contacts)
        logger.info(f"  → {len(gb_contacts)} résultats Google Business")

        # ── 4.3 Enrichissement SIRENE ──
        logger.info("  4.3 Enrichissement SIRENE...")
        sirene_contacts = await enrich_from_sirene(normalized_addr, code_postal=cp)
        # Enrichir chaque société SIRENE sans tél via DuckDuckGo (trouve site web → tél/email)
        for sc in sirene_contacts:
            if not sc.telephone and not sc.email and sc.nom:
                try:
                    web_r = await search_company_web(sc.nom, address=normalized_addr)
                    if web_r and (web_r.telephone or web_r.email or web_r.site_web):
                        sc.telephone = web_r.telephone or sc.telephone
                        sc.email = web_r.email or sc.email
                        sc.site_web = web_r.site_web or sc.site_web
                        sc.source = "SIRENE+WEB_SEARCH"
                        logger.debug(f"  SIRENE DDG: {sc.nom} → tél={sc.telephone}")
                except Exception:
                    pass
        all_contacts.extend(sirene_contacts)
        logger.info(f"  → {len(sirene_contacts)} résultats SIRENE")

        # ── PagesJaunes par adresse ──
        if settings.phase4_enable_annuaires:
            pj_addr = _build_pj_address(normalized_addr, ban_data)
            logger.info(f"  4.3b PagesJaunes (par adresse): ou={pj_addr}")
            pj_contacts = await scrape_pagesjaunes_by_address(pj_addr, max_pages=3)
            all_contacts.extend(pj_contacts)
            logger.info(f"  → {len(pj_contacts)} résultats PagesJaunes")

            # ── PagesJaunes par enseigne (si détectée dans l'adresse SIRENE) ──
            enseigne = _extract_enseigne_from_address(normalized_addr)
            if enseigne:
                logger.info(f"  4.3b+ PagesJaunes par enseigne: «{enseigne}»...")
                ville_pj = ban_data.get("ville") or ""
                pj_enseigne = await search_pagesjaunes_by_name(enseigne, ville=ville_pj or None)
                if pj_enseigne:
                    all_contacts.extend(pj_enseigne)
                    logger.info(f"  → {len(pj_enseigne)} résultats PagesJaunes (enseigne)")
                else:
                    logger.info("  → 0 résultats PagesJaunes (enseigne)")

        # ── 4.3c Enrichissement contacts Phase 3 (PJ + PB + Web) ──
        # Charger les contacts et entreprises déjà extraits par Phase 3
        # et chercher leurs coordonnées sur PagesJaunes, PagesBlanches, web
        if imm_id:
            logger.info("  4.3c Enrichissement contacts Phase 3 (PJ/PB/Web)...")
            with SessionLocal() as db:
                phase3_data = _load_phase3_data_for_immeuble(db, int(imm_id))
            n_persons = len(phase3_data.get("persons", []))
            n_companies = len(phase3_data.get("companies", []))
            logger.info(f"  → {n_persons} personnes + {n_companies} entreprises Phase 3 à enrichir")

            if n_persons + n_companies > 0:
                p3_enriched = await _enrich_phase3_contacts(
                    phase3_data,
                    normalized_addr=normalized_addr,
                    ville=ban_data.get("ville"),
                    code_postal=cp,
                    logger=logger,
                )
                all_contacts.extend(p3_enriched)
                logger.info(f"  → {len(p3_enriched)} contacts enrichis depuis Phase 3")

        # ── 4.4 Enrichissement Email + Téléphone (scraping site web) ──
        logger.info("  4.4 Enrichissement Email + Téléphone...")
        enriched_count = 0
        async with httpx.AsyncClient(
            headers={"User-Agent": _PJ_HEADERS["User-Agent"]},
            timeout=httpx.Timeout(8),
            follow_redirects=True,
        ) as email_client:
            for contact in all_contacts:
                if contact.email and contact.telephone:
                    continue  # déjà complet
                if contact.site_web:
                    try:
                        site_phone, site_email = await _scrape_phone_email_from_site(
                            email_client, contact.site_web, logger=logger
                        )
                        if not contact.telephone and site_phone:
                            contact.telephone = site_phone
                            enriched_count += 1
                        if not contact.email and site_email:
                            contact.email = site_email
                            enriched_count += 1
                    except Exception:
                        pass
                # Fallback PagesJaunes par nom d'entreprise si toujours pas de téléphone
                if not contact.telephone and contact.nom and settings.phase4_enable_annuaires:
                    try:
                        # Déterminer la ville pour cibler la recherche PJ
                        ville_fallback = ban_data.get("ville") or ""
                        pj_results = await search_pagesjaunes_by_name(
                            contact.nom, ville=ville_fallback or None
                        )
                        for pj in pj_results:
                            if pj.telephone:
                                contact.telephone = pj.telephone
                                if not contact.email and pj.email:
                                    contact.email = pj.email
                                if not contact.adresse and pj.adresse:
                                    contact.adresse = pj.adresse
                                enriched_count += 1
                                logger.info(f"  → PJ fallback: tél trouvé pour {contact.nom}: {pj.telephone}")
                                break
                    except Exception:
                        pass
        logger.info(f"  → {enriched_count} enrichissements tél/email supplémentaires")

        # ── 4.5 Identification Syndic ──
        logger.info("  4.5 Recherche Syndic...")
        syndic_contacts = await search_syndic(normalized_addr)
        all_contacts.extend(syndic_contacts)
        logger.info(f"  → {len(syndic_contacts)} syndics trouvés")

        # ── 4.6 Matching intelligent ──
        # Récupérer les contacts Phase 3 liés à cet immeuble
        phase3_contacts: list[dict[str, Any]] = []
        if imm_id:
            with SessionLocal() as db:
                ci_links = (
                    db.query(WbccContactImmeuble)
                    .filter(WbccContactImmeuble.idImmeubleF == int(imm_id))
                    .all()
                )
                for ci in ci_links:
                    c = db.query(WbccContact).filter(WbccContact.idContact == ci.idContactF).first()
                    if c:
                        phase3_contacts.append({
                            "nom": f"{c.prenom or ''} {c.nom or ''}".strip(),
                            "id": c.idContact,
                        })

        if phase3_contacts:
            logger.info(f"  4.6 Matching intelligent ({len(phase3_contacts)} contacts Phase 3)...")
            matches = fuzzy_match_contacts(phase3_contacts, all_contacts)
            logger.info(f"  → {len(matches)} matchs trouvés")

        # ── 4.7 Contacts supplémentaires ──
        logger.info("  4.7 Contacts supplémentaires...")
        additional = await find_additional_contacts(normalized_addr)
        all_contacts.extend(additional)
        logger.info(f"  → {len(additional)} contacts supplémentaires")

        # ── 4.9 Dédoublonnage ──
        logger.info("  4.9 Dédoublonnage...")
        before_dedup = len(all_contacts)
        all_contacts = deduplicate_contacts(all_contacts)
        logger.info(f"  → {before_dedup} → {len(all_contacts)} après dédoublonnage")

        # ── 4.8 Scoring ──
        logger.info("  4.8 Scoring...")
        source_counts: dict[str, int] = {}
        for c in all_contacts:
            for src in c.source.split("+"):
                source_counts[src] = source_counts.get(src, 0) + 1

        for contact in all_contacts:
            n_sources = len(set(contact.source.split("+")))
            contact.score = compute_contact_score(contact, sources_count=n_sources)

        # Trier par score décroissant
        all_contacts.sort(key=lambda c: c.score, reverse=True)

        # ── Filtrage minimal: garder tout contact avec un nom valide ──
        # On ne filtre PAS par tél/email car SIRENE + Phase3 ont des noms sans coordonnées
        # Ces contacts sont utiles (SIREN, adresse, liaison avec immeuble)
        before_filter = len(all_contacts)
        all_contacts = [c for c in all_contacts if c.nom and len(c.nom.strip()) >= 2]
        if before_filter != len(all_contacts):
            logger.info(f"  → Filtre nom vide: {before_filter} → {len(all_contacts)} contacts gardés")

        # ── Persistance CRM (API-only) ou fallback DB legacy ──
        if imm_id:
            with SessionLocal() as db:
                if settings.crm_api_only:
                    stats = await _persist_enriched_contacts_via_crm(db, all_contacts, int(imm_id))
                    logger.info(
                        "  → CRM API: %s sociétés, %s contacts, %s liaisons",
                        stats["companies_created"],
                        stats["contacts_created"],
                        stats["links_created"],
                    )
                else:
                    stats = _persist_enriched_contacts(db, all_contacts, int(imm_id))
                    db.commit()
                    logger.info(
                        "  → DB legacy: %s sociétés, %s contacts, %s liens",
                        stats["companies_created"],
                        stats["contacts_created"],
                        stats["links_created"],
                    )
                total_contacts += stats["contacts_created"]
                total_companies += stats["companies_created"]

        # Résultat pour cette adresse
        all_results.append({
            "address": addr,
            "normalized_address": normalized_addr,
            "ban": ban_data,
            "contacts_count": len(all_contacts),
            "contacts": [
                {
                    "nom": c.nom,
                    "type": c.type,
                    "telephone": c.telephone,
                    "email": c.email,
                    "site_web": c.site_web,
                    "adresse": c.adresse,
                    "siren": c.siren,
                    "category": c.category,
                    "source": c.source,
                    "score": c.score,
                    "liaison": c.liaison,
                }
                for c in all_contacts
            ],
        })

    # ── Output JSON ──
    out = {
        "phase": 4,
        "pipeline": "4.1-BAN → 4.2-GoogleBusiness → 4.3-SIRENE/PJ → 4.4-Email → 4.5-Syndic → 4.6-Matching → 4.7-Additional → 4.8-Score → 4.9-Dedup",
        "addresses_processed": len(all_results),
        "total_contacts": sum(r["contacts_count"] for r in all_results),
        "total_companies_created": total_companies,
        "total_contacts_created": total_contacts,
        "address_results": all_results,
        "finished_at": utcnow_iso(),
    }

    try:
        Path(settings.phase4_json_path).write_text(
            json.dumps(out, ensure_ascii=False, indent=2), encoding="utf-8"
        )
    except Exception as e:
        logger.warning(f"Impossible d'écrire {settings.phase4_json_path}: {e}")

    job_state.stop(result=out)
    logger.info(
        f"Phase 4 terminée: {len(all_results)} adresses, "
        f"{out['total_contacts']} contacts trouvés, "
        f"{total_companies} sociétés créées, {total_contacts} contacts créés en DB"
    )
    return out


def run_phase4(
    address: str | None = None,
    addresses_file: str | None = None,
    *,
    immeuble_id: int | None = None,
    contact_id: int | None = None,
    company_id: int | None = None,
    scope: str | None = None,
    force: bool = False,
) -> dict[str, Any]:
    _ensure_proactor_policy()
    return asyncio.run(
        run_phase4_async(
            address=address,
            addresses_file=addresses_file,
            immeuble_id=immeuble_id,
            contact_id=contact_id,
            company_id=company_id,
            scope=scope,
            force=force,
        )
    )
