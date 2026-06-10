from __future__ import annotations

from collections import deque
from dataclasses import dataclass
from datetime import date, timedelta
import logging
from typing import Iterable
from urllib.parse import urljoin, urlparse, parse_qs, urlencode, urlunparse

from bs4 import BeautifulSoup

from app.core.http import Http
from app.core.settings import settings
from app.core.utils import normalize_url, smart_urljoin
from app.scrapers.portal_rules import same_origin
from app.services.arrete_types import is_section_allowed


logger = logging.getLogger("crawl")


@dataclass(frozen=True)
class Page:
    url: str
    status_code: int
    content_type: str | None
    text: str


def _target_months(months_back: int = 0, cutoff_date: date | None = None) -> list[tuple[int, int]]:
    """
    Retourne les couples (mois, année) à scraper.
    - Si cutoff_date est fourni : génère TOUS les mois de cutoff_date jusqu'à aujourd'hui.
    - Sinon : months_back=0 → mois en cours uniquement, months_back=N → N mois en arrière.
    """
    today = date.today()

    if cutoff_date is not None:
        # Génération de la plage complète depuis cutoff_date jusqu'à aujourd'hui
        result: list[tuple[int, int]] = []
        d = cutoff_date.replace(day=1)
        end = today.replace(day=1)
        while d <= end:
            result.append((d.month, d.year))
            # Avancer d'un mois
            if d.month == 12:
                d = d.replace(year=d.year + 1, month=1, day=1)
            else:
                d = d.replace(month=d.month + 1, day=1)
        return result

    # Méthode propre avec months_back
    result = []
    d = today
    for i in range(months_back + 1):
        result.append((d.month, d.year))
        # Reculer d'un mois
        d = d.replace(day=1) - timedelta(days=1)
    return result


def _extract_date_filter_urls(base_url: str, html: str, cutoff_date: date | None = None) -> list[str]:
    """
    Génère les URLs avec filtres de date pour le(s) mois cible(s).
    Si cutoff_date est fourni, génère toutes les URLs depuis cette date jusqu'à aujourd'hui.
    Sinon, utilise settings.phase2_months_back.
    """
    targets = _target_months(settings.phase2_months_back, cutoff_date=cutoff_date)
    if not targets:
        return []

    soup = BeautifulSoup(html, "lxml")
    urls: list[str] = []

    # Détecter les paramètres de date dans l'URL actuelle
    parsed = urlparse(base_url)
    base_params = parse_qs(parsed.query)
    uses_date_param = "date" in base_params
    is_summary = "summary_" in base_url.lower()

    # Chercher les noms des paramètres mois/année dans les selects du HTML
    mois_param_name = None
    annee_param_name = None

    for select in soup.select("select"):
        select_name = (select.get("name") or select.get("id") or "").lower()
        if any(x in select_name for x in ["mois", "month"]):
            if "année" not in select_name and "annee" not in select_name and "year" not in select_name:
                mois_param_name = select.get("name") or select.get("id")
        if any(x in select_name for x in ["année", "annee", "year", "anne"]):
            annee_param_name = select.get("name") or select.get("id")

    # Chercher aussi dans les liens existants avec paramètres de date
    for a in soup.select("a[href]"):
        href = a.get("href", "")
        if not href:
            continue
        href_lower = href.lower()
        if any(x in href_lower for x in ["mois=", "month=", "annee=", "year=", "date="]):
            abs_url = smart_urljoin(base_url, href)
            # Vérifier si ce lien correspond à un mois cible
            link_params = parse_qs(urlparse(abs_url).query)
            if "date" in link_params:
                # Format WebDelib+ : date=MM-YYYY
                date_val = link_params["date"][0]
                try:
                    parts = date_val.split("-")
                    if len(parts) == 2:
                        link_month = int(parts[0])
                        link_year = int(parts[1])
                        if (link_month, link_year) in targets:
                            if abs_url not in urls:
                                urls.append(abs_url)
                except (ValueError, IndexError):
                    pass

    # Générer les URLs pour les mois cibles
    for month, year in targets:
        params = {k: v for k, v in base_params.items()}

        if uses_date_param or is_summary:
            # Format WebDelib+ : date=MM-YYYY
            params["date"] = [f"{month:02d}-{year}"]
        elif mois_param_name and annee_param_name:
            params[mois_param_name] = [f"{month:02d}"]
            params[annee_param_name] = [str(year)]
        elif mois_param_name:
            params[mois_param_name] = [f"{month:02d}"]
        elif annee_param_name:
            params[annee_param_name] = [str(year)]
        else:
            # Pas de filtres détectés, essayer le format WebDelib+ par défaut
            if is_summary:
                params["date"] = [f"{month:02d}-{year}"]
            else:
                continue

        new_query = urlencode(params, doseq=True)
        new_url = urlunparse((
            parsed.scheme, parsed.netloc, parsed.path,
            parsed.params, new_query, parsed.fragment,
        ))
        new_url_normalized = normalize_url(new_url)
        if new_url_normalized not in urls:
            urls.append(new_url_normalized)

    return urls


def _is_url_in_target_months(url: str, cutoff_date: date | None = None) -> bool:
    """
    Vérifie si une URL summary_orders avec param ?date=MM-YYYY pointe vers un mois cible.
    Si pas de param date → True (page par défaut = mois en cours).
    Si cutoff_date est fourni, accepte tous les mois depuis cette date.
    """
    try:
        q = parse_qs(urlparse(url).query)
        date_vals = q.get("date", [])
        if not date_vals:
            return True  # pas de filtre date → probablement le mois en cours
        date_val = date_vals[0]  # ex: "03-2026"
        parts = date_val.split("-")
        if len(parts) == 2:
            link_month, link_year = int(parts[0]), int(parts[1])
            targets = _target_months(settings.phase2_months_back, cutoff_date=cutoff_date)
            return (link_month, link_year) in targets
    except (ValueError, IndexError):
        pass
    return True  # en cas de doute, on laisse passer


def _extract_links(base_url: str, html: str, only_arretes: bool = True, cutoff_date: date | None = None) -> Iterable[str]:
    """Extrait les liens, en filtrant pour ne garder que ceux vers la section 'Arrêtés'."""
    soup = BeautifulSoup(html, "lxml")
    page_text = soup.get_text(" ", strip=True).lower()

    for a in soup.select("a[href]"):
        href = a.get("href")
        if not href:
            continue

        abs_url = smart_urljoin(base_url, href)

        # Rejeter explicitement les pages "Délibérations"
        if "summary_deliberations" in abs_url.lower():
            continue

        # Suivre les pages détail/PDF (toujours)
        if any(
            x in abs_url.lower()
            for x in ["order_detail.jsp", "afficherpdf.jsp", "openfile.jsp"]
        ):
            yield abs_url
            continue

        # Suivre les liens summary_* SEULEMENT s'ils pointent vers un mois cible
        if "summary_" in abs_url.lower():
            if _is_url_in_target_months(abs_url, cutoff_date=cutoff_date):
                yield abs_url
            else:
                logger.debug(f"Lien summary ignoré (hors période cible): {abs_url[:100]}")
            continue

        link_text = a.get_text(" ", strip=True).lower()

        if only_arretes:
            # Rejeter les liens vers d'autres sections
            if any(x in link_text for x in [
                "séances", "seances", "délibérations", "deliberations",
                "décisions", "decisions",
            ]):
                if "arrêté" not in link_text and "arrete" not in link_text:
                    continue
            # Accepter seulement si le contexte mentionne des arrêtés
            if "arrêtés" not in link_text and "arretes" not in link_text:
                if "arrêtés" not in page_text and "arretes" not in page_text:
                    continue

        yield abs_url


def crawl_site(
    http: Http,
    start_url: str,
    max_pages: int,
    max_depth: int,
    only_arretes: bool = True,
    cutoff_date: date | None = None,
) -> Iterable[Page]:
    start_url = normalize_url(start_url)
    q: deque[tuple[str, int]] = deque([(start_url, 0)])
    visited: set[str] = set()
    date_filters_extracted = False

    while q and len(visited) < max_pages:
        url, depth = q.popleft()
        if url in visited:
            continue
        visited.add(url)

        if not same_origin(start_url, url):
            continue

        http.limiter.sleep()
        try:
            resp = http.client.get(url)
        except Exception as e:
            logger.debug(f"Erreur HTTP pour {url}: {e}")
            continue

        ctype = resp.headers.get("content-type")
        body = resp.text if "text/html" in (ctype or "") else ""

        # Rejeter les pages "Délibérations"
        if "summary_deliberations" in url.lower():
            continue

        is_arretes_page = True
        if "summary_" not in url.lower() and only_arretes and body:
            is_arretes_page = is_section_allowed(body)
            if not is_arretes_page:
                if depth == 0:
                    pass  # Page d'accueil : on cherche le lien "Arrêtés"
                else:
                    continue

        # Extraire les filtres de date (une seule fois, sur la première page arrêtés)
        if body and not date_filters_extracted and depth <= 1:
            if is_arretes_page or "summary_" in url.lower():
                filter_urls = _extract_date_filter_urls(url, body, cutoff_date=cutoff_date)
                if filter_urls:
                    logger.info(
                        f"Filtres date: {len(filter_urls)} URLs pour mois cible(s) | "
                        f"exemples: {', '.join(filter_urls[:3])}"
                    )
                    for filter_url in filter_urls:
                        if filter_url not in visited and same_origin(start_url, filter_url):
                            q.append((filter_url, depth + 1))
                    date_filters_extracted = True

        yield Page(url=url, status_code=resp.status_code, content_type=ctype, text=body)

        if depth >= max_depth:
            continue
        if resp.status_code != 200:
            continue
        if "text/html" not in (ctype or ""):
            continue

        for link in _extract_links(url, body, only_arretes=only_arretes, cutoff_date=cutoff_date):
            path = urlparse(link).path.lower()
            if path.endswith((".jpg", ".jpeg", ".png", ".gif", ".webp", ".css", ".js", ".zip")):
                continue
            if link not in visited:
                q.append((link, depth + 1))
