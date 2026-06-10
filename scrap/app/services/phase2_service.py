from __future__ import annotations
import logging
import json
import os
import re
from dataclasses import dataclass
from datetime import date
from functools import lru_cache
from pathlib import Path
from typing import Any
from urllib.parse import urljoin
from urllib.parse import parse_qs, unquote, urlparse

from bs4 import BeautifulSoup
from sqlalchemy.orm import Session

from app.core.http import Http, make_http
from app.core.job_state import job_state
from app.core.settings import settings
from app.core.utils import normalize_url, sha256_hex, utcnow_iso, smart_urljoin
from app.models.db import SessionLocal
from app.models.migrate import create_tables
from app.models.tables import WbccArrete
from app.scrapers.crawl import crawl_site
from app.scrapers.pdf_download import download_pdf
from app.scrapers.pdf_text import extract_pdf_text
from app.services.arrete_types import classify_arrete, has_immobilier_signal, is_non_immobilier_title, is_section_allowed
from app.services.ai_extraction_service import extract_arrete_data
from app.services.arrete_notify import notify_arrete_after_save

from datetime import timedelta

_DATE_RE = re.compile(r"\b(\d{1,2})[/-](\d{1,2})[/-](\d{4})\b")
_ISO_DATE_RE = re.compile(r"\b(\d{4})-(\d{1,2})-(\d{1,2})\b")
_ARRETE_NUM_RE = re.compile(r"\b(\d{1,4}\s*[-/]\s*\d{4}|\d{4}\s*[-/]\s*\d{3})\b")

# Date de coupure active pour le run en cours (None = utiliser settings.phase2_months_back)
_active_cutoff_date: date | None = None

# Buffer batch actif pour le run en cours (None = mode unitaire, instance = mode batch)
# Configuré au démarrage de run_phase2() et flushé en fin de run.
_active_batch_buffer = None  # type: ignore[assignment]


def _dept_from_code_insee(code_insee: str | None) -> str | None:
    """
    Extrait le code département depuis un code INSEE.
    Les 2 premiers chiffres du code INSEE correspondent au département.
    Exceptions: 2A/2B (Corse), 97x/98x (DOM-TOM)
    """
    if not code_insee or len(code_insee) < 2:
        return None
    dept_code = code_insee[:2]
    # Corse: 2A ou 2B
    if code_insee.startswith("2A"):
        dept_code = "2A"
    elif code_insee.startswith("2B"):
        dept_code = "2B"
    # DOM-TOM: 971-976
    elif code_insee.startswith("97") or code_insee.startswith("98"):
        dept_code = code_insee[:3]
    return dept_code


@lru_cache(maxsize=1)
def _load_departements() -> dict[str, str]:
    """
    Carte code département -> nom.
    Priorité : geoApi.php du CRM (gestion_php_public_base_url), sinon departements.json local.
    """
    try:
        from app.services.crm_geo_proxy import load_departement_code_to_name_via_crm

        remote = load_departement_code_to_name_via_crm()
        if remote:
            return remote
    except Exception:
        pass
    json_path = Path(__file__).parent / "departements.json"
    with open(json_path, "r", encoding="utf-8") as f:
        return json.load(f)


_CADASTRE_RE = re.compile(
    r"^(?:section\s+)?([A-Z]{1,3})\s*(?:n[°o]\s*)?(\d{1,6})",
    re.IGNORECASE,
)


def _parse_cadastre(ref: str) -> tuple[str, str]:
    """Décompose 'AI 85', 'Section D Parcelle 146', 'CQ 39' en (section, parcelle)."""
    if not ref:
        return ("", "")
    ref_clean = ref.replace("Parcelle", "").replace("parcelle", "").strip()
    m = _CADASTRE_RE.match(ref_clean)
    if m:
        return (m.group(1).upper(), m.group(2))
    parts = ref_clean.split()
    if len(parts) >= 2 and parts[0].isalpha() and parts[-1].isdigit():
        return (parts[0].upper(), parts[-1])
    return (ref[:10], "")


def _dept_name_from_code(dept_code: str | None) -> str | None:
    """
    Convertit un code département en nom de département.
    """
    if not dept_code:
        return None
    dept_names = _load_departements()
    return dept_names.get(dept_code, None)


@dataclass
class PortalEntry:
    portal_id: str
    final_url: str
    commune_nom: str | None
    code_insee: str | None


@lru_cache(maxsize=1)
def _load_dept_to_region() -> dict[str, str]:
    """Charge le mapping département -> région."""
    json_path = Path(__file__).parent / "dept_to_region.json"
    if not json_path.exists():
        return {}
    with open(json_path, "r", encoding="utf-8") as f:
        return json.load(f)


_WEBDELIB_KW = ("webdelib", "actes.", "/actes")


def _is_real_webdelib_url(url: str) -> bool:
    """Vérifie qu'une URL pointe vers un vrai portail WebDelib."""
    u = (url or "").lower()
    return any(kw in u for kw in _WEBDELIB_KW)


def _get_confirmed_webdelib_url(entry: dict) -> str | None:
    """
    Cherche dans 'validation.details.checked' une URL webdelib
    qui a répondu HTTP 200. Retourne la meilleure URL ou None.
    """
    v = entry.get("validation") or {}
    details = (v.get("details") or {}) if isinstance(v, dict) else {}
    checked = (details.get("checked") or []) if isinstance(details, dict) else []
    for c in checked:
        if not isinstance(c, dict):
            continue
        url = c.get("final_url") or c.get("url") or ""
        status = c.get("status", 0)
        if status == 200 and _is_real_webdelib_url(url):
            return url.rstrip("/")
    return None


def _is_valid_webdelib_portal(entry: dict) -> bool:
    """
    Un portail est retenu si :
    - La validation confirme qu'une URL webdelib répond HTTP 200
    - OU kind=='webdelib' ET l'URL finale contient 'webdelib'/'actes.'
    Les portails 'arretes', 'deliberations', 'actes_administratifs', 'decisions'
    de simples pages HTML de communes sont exclus.
    """
    p = entry.get("portal") or {}
    kind = p.get("kind", "")
    portal_url = p.get("final_url") or ""

    # Critère fort: URL webdelib confirmée 200 dans la validation
    if _get_confirmed_webdelib_url(entry):
        return True

    # Critère secondaire: kind explicitement webdelib + URL cohérente
    if kind == "webdelib" and _is_real_webdelib_url(portal_url):
        return True

    return False


def _load_portals(
    json_path: str,
    *,
    region: str | None = None,
    departement: str | None = None,
    commune: str | None = None,
) -> list[PortalEntry]:
    logger = logging.getLogger("phase2")
    from pathlib import Path
    resolved = Path(json_path)
    if not resolved.is_absolute():
        resolved = Path(__file__).resolve().parent.parent.parent / json_path
    if not resolved.exists():
        logger.error(f"Fichier portails introuvable : {resolved} — lancez d'abord la Phase 1.")
        return []
    with open(resolved, "r", encoding="utf-8") as f:
        data = json.load(f)

    dept_region = _load_dept_to_region() if (region or departement or commune) else {}

    total_raw = len(data)
    portals: list[PortalEntry] = []
    skipped_not_webdelib = 0

    for e in data:
        p = e.get("portal") or {}
        c = e.get("commune") or {}
        if not p.get("portal_id") or not p.get("final_url"):
            continue

        # ── Filtre qualité : exclure les portails non-WebDelib ──
        if not _is_valid_webdelib_portal(e):
            skipped_not_webdelib += 1
            continue

        commune_nom = c.get("nom")
        code_insee = c.get("code_insee")
        dept_code = _dept_from_code_insee(code_insee)
        region_nom = dept_region.get(dept_code or "", "") if dept_code else ""

        # Filtrage optionnel par région, département ou commune
        if region and region.strip():
            if not region_nom or region_nom.strip().lower() != region.strip().lower():
                continue
        if departement and departement.strip():
            dept_nom = _dept_name_from_code(dept_code) if dept_code else ""
            dep_match = (
                (dept_code and dept_code == departement.strip())
                or (dept_nom and dept_nom.lower() == departement.strip().lower())
            )
            if not dep_match:
                continue
        if commune and commune.strip():
            if not commune_nom or commune_nom.strip().lower() != commune.strip().lower():
                continue

        # Utiliser la meilleure URL webdelib confirmée par la validation
        best_url = _get_confirmed_webdelib_url(e) or p["final_url"].rstrip("/")

        portals.append(
            PortalEntry(
                portal_id=p["portal_id"],
                final_url=best_url,
                commune_nom=commune_nom,
                code_insee=code_insee,
            )
        )

    logger.info(
        f"Portails chargés: {len(portals)} valides / {total_raw} total "
        f"({skipped_not_webdelib} ignorés — non-WebDelib)"
    )
    return portals


def _plausible_arrete_date(d: date) -> bool:
    """Rejette les dates futures, les années aberrantes (OCR) et les dates trop anciennes."""
    today = date.today()
    if d > today:
        return False
    y = d.year
    if y < 1990 or y > today.year:
        return False
    return True


def _has_localized_bien(ai_data: dict[str, Any]) -> bool:
    """True si l'extraction IA permet de rattacher l'acte à un bien (adresse ou désignation immeuble)."""
    im = (ai_data.get("immeuble") or "").strip()
    addr = (ai_data.get("adresse") or ai_data.get("adresse_immeuble") or "").strip()
    return bool(im or addr)


def _first_date(text: str | None) -> date | None:
    if not text:
        return None
    # Priorité au format ISO renvoyé par l'IA.
    m_iso = _ISO_DATE_RE.search(text)
    if m_iso:
        yyyy, mm, dd = m_iso.group(1), m_iso.group(2), m_iso.group(3)
        try:
            d = date(int(yyyy), int(mm), int(dd))
            if _plausible_arrete_date(d):
                return d
        except ValueError:
            pass
    m = _DATE_RE.search(text)
    if not m:
        return None
    dd, mm, yyyy = m.group(1), m.group(2), m.group(3)
    try:
        d = date(int(yyyy), int(mm), int(dd))
        return d if _plausible_arrete_date(d) else None
    except ValueError:
        return None


def _document_id(portal_id: str, pdf_sha256: str | None, page_url: str) -> str:
    """
    Déduplication robuste :
    - priorité au hash PDF (même doc = même ID)
    - fallback page_url si PDF absent
    """
    base = f"{portal_id}|{pdf_sha256 or normalize_url(page_url)}"
    return sha256_hex(base)


def _extract_human_arrete_number(link: str, link_meta: dict[str, Any] | None) -> str | None:
    """
    Essaie d'extraire un "vrai" numéro d'arrêté visible (ex: 0001-2025 ou 2025-001).
    Sources possibles:
    - link_meta["numero"] (colonne "Numéro" des tableaux WebDelib+)
    - paramètre query `name=Acte n° 0001-2025` dans openfile.jsp
    """
    meta_num = (link_meta or {}).get("numero")
    if isinstance(meta_num, str) and meta_num.strip():
        m = _ARRETE_NUM_RE.search(meta_num.replace(" ", ""))
        return (m.group(1).replace("/", "-") if m else meta_num.strip())[:64]

    try:
        q = parse_qs(urlparse(link).query)
        name = q.get("name", [None])[0]
        if name:
            name = unquote(str(name))
            # ex: "Acte n° 0001-2025" -> "0001-2025"
            m = _ARRETE_NUM_RE.search(name.replace(" ", ""))
            if m:
                return m.group(1).replace("/", "-")[:64]
    except Exception:
        pass

    return None


def _save_arrete(db: Session, payload: dict[str, Any]) -> bool:
    """
    Table WBCC `wbccgroup_arrete` (créée par le scraper).
    Dédoublonnage applicatif via `numeroArrete` (hash stable).

    Returns:
        True si une nouvelle ligne a été insérée, False si mise à jour ou ignoré.
    """
    numero = payload.get("numeroArrete")
    if not numero:
        return False

    row = db.query(WbccArrete).filter(WbccArrete.numeroArrete == numero).first()
    if row is None:
        row = WbccArrete(**payload)
        db.add(row)
        return True

    # update "safe" (ne touche pas à l'id)
    for k, v in payload.items():
        if k == "idArrete":
            continue
        setattr(row, k, v)
    return False


def _is_link_in_target_period(link: str, link_meta: dict[str, Any] | None) -> bool:
    """
    Vérifie si un lien PDF correspond à la période cible.
    Si _active_cutoff_date est défini (run avec date_from), l'utilise directement.
    Sinon, utilise settings.phase2_months_back pour calculer la date limite.
    Retourne True si la date est dans la période, ou True si on ne peut pas déterminer la date.
    """
    global _active_cutoff_date
    today = date.today()
    logger = logging.getLogger("phase2")

    # Date de coupure : priorité à _active_cutoff_date (fourni par date_from)
    if _active_cutoff_date is not None:
        cutoff = _active_cutoff_date
    else:
        months_back = settings.phase2_months_back
        # Calculer la date limite (1er jour du mois le plus ancien à scraper)
        cutoff = today.replace(day=1)
        for _ in range(months_back):
            cutoff = (cutoff - timedelta(days=1)).replace(day=1)

    def _check_date(d: date | None) -> bool | None:
        if d is None:
            return None
        return d >= cutoff

    # 1) Paramètre datePub dans l'URL (ex: datePub=10/02/2026)
    try:
        q = parse_qs(urlparse(link).query)
        date_pub = q.get("datePub", [None])[0]
        if date_pub:
            m = _DATE_RE.search(date_pub)
            if m:
                dd, mm, yyyy = int(m.group(1)), int(m.group(2)), int(m.group(3))
                result = _check_date(date(yyyy, mm, dd))
                if result is not None:
                    if not result:
                        logger.debug(f"  Filtré (datePub={date_pub}): {link[:80]}")
                    return result
    except (ValueError, IndexError):
        pass

    # 2) Dates dans les métadonnées du lien (colonnes du tableau WebDelib+)
    meta = link_meta or {}
    for key in ["date_acte", "date_publication"]:
        val = meta.get(key)
        if val:
            d = _first_date(str(val))
            result = _check_date(d)
            if result is not None:
                if not result:
                    logger.debug(f"  Filtré ({key}={val}): {link[:80]}")
                return result

    # 3) Paramètre date=MM-YYYY dans l'URL du lien (format WebDelib+ navigation)
    try:
        q = parse_qs(urlparse(link).query)
        date_nav = q.get("date", [None])[0]
        if date_nav:
            parts = date_nav.split("-")
            if len(parts) == 2:
                link_month, link_year = int(parts[0]), int(parts[1])
                # Construire la liste des (mois, année) acceptés depuis cutoff jusqu'à aujourd'hui
                target_months: list[tuple[int, int]] = []
                d_tmp = cutoff
                while d_tmp <= today:
                    target_months.append((d_tmp.month, d_tmp.year))
                    # Avancer d'un mois
                    if d_tmp.month == 12:
                        d_tmp = d_tmp.replace(year=d_tmp.year + 1, month=1, day=1)
                    else:
                        d_tmp = d_tmp.replace(month=d_tmp.month + 1, day=1)
                if (link_month, link_year) not in target_months:
                    logger.debug(f"  Filtré (date={date_nav}): {link[:80]}")
                    return False
    except (ValueError, IndexError):
        pass

    # 4) Chercher une date dans le context_text (titre de la ligne du tableau)
    context = meta.get("context_text") or meta.get("titre") or ""
    if context:
        d = _first_date(context)
        result = _check_date(d)
        if result is not None:
            if not result:
                logger.debug(f"  Filtré (contexte '{context[:40]}'): {link[:80]}")
            return result

    # 5) Pas de date trouvée → on laisse passer (mieux vaut trop que pas assez)
    return True


def _reject_pdf(pdf_path: str, skip_path: str, logger: logging.Logger) -> None:
    """Supprime un PDF non pertinent et pose un marqueur .skip pour éviter de le re-télécharger."""
    try:
        if os.path.exists(pdf_path):
            os.remove(pdf_path)
            logger.debug(f"PDF non pertinent supprimé : {os.path.basename(pdf_path)}")
    except OSError:
        pass
    try:
        Path(skip_path).touch(exist_ok=True)
    except OSError:
        pass


def _process_pdf_link(
    link: str,
    page_url: str,
    page_text: str,
    link_meta: dict[str, Any] | None,
    portal: PortalEntry,
    portal_dir: str,
    http: Http,
    start_url: str,
    run_id: str,
    logger: logging.Logger,
) -> tuple[bool, int, int]:
    """
    Traite un lien PDF : télécharge, extrait le texte, classe le type, sauvegarde en DB.
    Retourne (succès, pdfs_downloaded, kept).
    """
    # Filtre de date : rejeter les arrêtés hors période AVANT téléchargement
    if not _is_link_in_target_period(link, link_meta):
        logger.debug(f"Arrêté ignoré (hors période cible) : {link[:120]}")
        return False, 0, 0

    tmp_id = sha256_hex(link)
    pdf_path = os.path.join(portal_dir, f"{tmp_id}.pdf")
    skip_path = os.path.join(portal_dir, f"{tmp_id}.skip")

    # Dedup : PDF déjà gardé (pertinent) ou déjà rejeté (.skip)
    if os.path.exists(pdf_path):
        logger.debug(f"PDF déjà présent, skip : {link[:100]}")
        return False, 0, 0
    if os.path.exists(skip_path):
        logger.debug(f"PDF déjà rejeté (.skip), skip : {link[:100]}")
        return False, 0, 0

    logger.info(f"Téléchargement PDF : {link}")

    dl = download_pdf(
        http,
        portal_url=start_url,
        pdf_url=link,
        dest_path=pdf_path,
        allow_non_pdf_extension=True,
        referer_url=page_url,
    )
    
    warnings: list[str] = []
    pdf_text = None
    pdf_sha256 = None
    
    if dl.ok and dl.local_path:
        pdf_sha256 = dl.sha256
        txt = extract_pdf_text(dl.local_path)
        pdf_text = txt.text
        warnings.extend(txt.warnings)
    else:
        warnings.append(dl.reason or "pdf_download_failed")

    # Extraire les informations métier via le service IA (si configuré)
    ai_data = {}
    if pdf_text:
        try:
            ai_data = extract_arrete_data(pdf_text) or {}
        except Exception:
            logger.exception("Erreur lors de l'appel à extract_arrete_data")
            ai_data = {}
    else:
        ai_data = {}

    # --- Filtre 1 : blacklist sur le titre (délégation de signature, comité social, etc.) ---
    meta_title_for_filter = (link_meta or {}).get("titre") or ""
    if meta_title_for_filter and is_non_immobilier_title(meta_title_for_filter):
        logger.debug(f"Arrêté ignoré (titre non-immobilier : '{meta_title_for_filter[:80]}') : {link[:100]}")
        _reject_pdf(pdf_path, skip_path, logger)
        return False, 1 if dl.ok else 0, 0

    # Extraire le type d'arrêté : priorité au LLM, sinon fallback sur les regex existantes
    arrete_type = (ai_data.get("type_arrete") or "").strip() or classify_arrete(page_text)
    if not arrete_type and pdf_text:
        arrete_type = classify_arrete(pdf_text)

    # Mode strict: on ne garde que les types "habitation/bâtiment" explicitement détectés.
    if not arrete_type:
        _reject_pdf(pdf_path, skip_path, logger)
        return False, 1 if dl.ok else 0, 0

    # --- Filtre 2 : signal immobilier obligatoire dans le texte ---
    # Évite les faux positifs où classify_arrete() accroche un mot hors contexte
    # (ex: "mise en demeure du titulaire" dans un tableau de marchés publics)
    full_text_for_signal = (pdf_text or "") + " " + (page_text or "")
    if not has_immobilier_signal(full_text_for_signal):
        logger.debug(f"Arrêté ignoré (aucun signal immobilier, type={arrete_type}) : {link[:100]}")
        _reject_pdf(pdf_path, skip_path, logger)
        return False, 1 if dl.ok else 0, 0

    # --- Filtre 3 : le bien doit être localisable (adresse et/ou désignation immeuble extraites par l'IA) ---
    if not _has_localized_bien(ai_data):
        logger.debug(f"Arrêté ignoré (bien non localisé par l'IA, type={arrete_type}) : {link[:100]}")
        _reject_pdf(pdf_path, skip_path, logger)
        return False, 1 if dl.ok else 0, 0

    allowed = {
        t.strip().upper()
        for t in (settings.phase2_allowed_types or "").split(",")
        if t.strip()
    }
    if allowed and arrete_type.upper() not in allowed:
        logger.debug(f"Arrêté ignoré (type filtré={arrete_type}) : {link[:120]}")
        _reject_pdf(pdf_path, skip_path, logger)
        return False, 1 if dl.ok else 0, 0

    meta = link_meta or {}
    raw_title = (meta.get("titre") or "").strip()
    # Nettoyer certains suffixes bruyants ajoutés par WebDelib, ex: "- Arrêté - (sans annexe)"
    if raw_title:
        raw_title = re.sub(r"\s*-\s*Arr[êe]t[ée]\s*-\s*\(sans annexe\)\s*$", "", raw_title, flags=re.IGNORECASE).strip(" -")
    doc_id = _document_id(
        portal.portal_id,
        pdf_sha256,
        page_url,
    )

    human_num = _extract_human_arrete_number(link, link_meta) or (ai_data.get("reference_arrete") or None)
    
    # Extraire département et commune depuis le portail
    departement = None
    if portal.code_insee:
        dept_code = _dept_from_code_insee(portal.code_insee)
        if dept_code:
            departement = _dept_name_from_code(dept_code)
    
    # Chemin relatif depuis scrap/ (ex: "data/pdf/portal_id/sha256.pdf")
    relative_pdf_path: str | None = None
    if dl.ok and dl.local_path:
        try:
            # Normaliser le séparateur pour stocker en slash POSIX
            relative_pdf_path = os.path.relpath(dl.local_path, start=".").replace("\\", "/")
        except ValueError:
            relative_pdf_path = dl.local_path.replace("\\", "/")

    # Date: priorité à la date du LLM (si au format texte), fallback sur les dates actuelles
    ai_date_raw = (ai_data.get("date_arrete") or "").strip() if ai_data else ""
    ai_date = _first_date(ai_date_raw) if ai_date_raw else None

    # Extraire l'autorité depuis l'IA (priorité) ou None
    ai_autorite_type = (ai_data.get("autorite_type") or "").strip() if ai_data else ""
    ai_autorite_signataire = (ai_data.get("autorite_signataire") or "").strip() if ai_data else ""

    # ── Bloc arrêté ─────────────────────────────────────────────────────────
    arrete_block = {
        "numeroArrete":      (human_num or doc_id[:64]),
        "titreArrete":       (raw_title or None),
        "typeArrete":        (arrete_type or None),
        "dateArrete": (
            (ai_date.isoformat() if ai_date else None)
            or _first_date_iso(meta.get("date_acte"))
            or _first_date_iso(meta.get("date_publication"))
            or _first_date_iso(page_text)
            or _first_date_iso(pdf_text)
        ),
        "texteIntegral":     pdf_text,
        "urlSource":         link,
        "pdfPath":           relative_pdf_path,
        "departementArrete": departement,
        "communeArrete":     portal.commune_nom,
        "autoriteType":      (ai_autorite_type[:50] if ai_autorite_type else None),
        "autoriteEmettrice": (ai_autorite_signataire[:255] if ai_autorite_signataire else None),
    }

    # ── Construction des entités depuis l'IA (immeubles, contacts, companies) ──
    immeubles_block, contacts_block, companies_block = _build_entities_from_ai(
        ai_data=ai_data,
        portal=portal,
        page_text=page_text,
        pdf_text=pdf_text,
    )

    # ── Payload unifié pour saveArrete (CRM PHP centralise tout) ───────────
    from app.services.crm_save_arrete_service import (
        build_payload_from_phase2,
        save_arrete_to_crm,
    )
    import asyncio

    full_payload = build_payload_from_phase2(
        arrete=arrete_block,
        pdf_path=(dl.local_path if dl.ok else None),
        immeubles=immeubles_block,
        contacts=contacts_block,
        companies=companies_block,
        extractor="phase2_v2",
        run_id=run_id,
        ai_confidence=int(ai_data.get("confidence_score", 0)) if isinstance(ai_data, dict) else 0,
    )

    was_new = False
    crm_ok  = False

    # Si un buffer batch a été initialisé pour ce run, on accumule au lieu d'envoyer
    global _active_batch_buffer
    if _active_batch_buffer is not None:
        try:
            asyncio.run(_active_batch_buffer.add(full_payload))
            # En mode batch, on considère que c'est OK (le flush final tranchera)
            crm_ok = True
            was_new = True  # estimation conservative
            return True, 1 if dl.ok else 0, 1
        except Exception:
            logger.exception("Buffer batch add failed — fallback unitaire")

    try:
        # Appel HTTP unitaire (mode legacy ou si buffer indispo)
        crm_result = asyncio.run(save_arrete_to_crm(full_payload))

        if crm_result.skipped:
            if settings.crm_api_only:
                raise RuntimeError(
                    "CRM non configuré (gestion_php_base_url vide) en mode crm_api_only=true"
                )
            # Legacy: fallback local si le mode strict est désactivé
            with SessionLocal() as db:
                was_new = _save_arrete(db, arrete_block)
                db.commit()
            logger.info(f"Arrêté {arrete_block['numeroArrete']} sauvé en local (CRM non configuré)")
        elif crm_result.ok:
            crm_ok  = True
            was_new = crm_result.was_new
            logger.info(
                f"Arrêté {arrete_block['numeroArrete']} → CRM "
                f"({'nouveau' if was_new else 'maj'}) "
                f"id={crm_result.id_arrete} "
                f"imm={len(crm_result.id_immeubles)} "
                f"con={len(crm_result.id_contacts)} "
                f"comp={len(crm_result.id_companies)}"
            )
        else:
            if settings.crm_api_only:
                raise RuntimeError(f"CRM saveArrete échoué: {crm_result.error}")
            # Legacy: fallback local si le mode strict est désactivé
            logger.warning(f"CRM saveArrete échoué : {crm_result.error} — fallback local")
            with SessionLocal() as db:
                was_new = _save_arrete(db, arrete_block)
                db.commit()
    except Exception:
        if settings.crm_api_only:
            logger.exception("Erreur appel CRM saveArrete (mode API-only)")
            raise
        logger.exception("Erreur appel CRM saveArrete — fallback local")
        with SessionLocal() as db:
            was_new = _save_arrete(db, arrete_block)
            db.commit()

    # ── Notification (CRM si OK, sinon local) ──────────────────────────────
    # Le CRM peut déjà notifier — on ne déclenche que si on est en fallback local
    if not crm_ok and not settings.crm_api_only:
        try:
            notify_arrete_after_save(arrete_block, was_new=was_new, commune=portal.commune_nom)
        except Exception:
            logger.exception("Notification (fallback) échouée")

    return True, 1 if dl.ok else 0, 1


def _first_date_iso(value: str | None) -> str | None:
    """Helper : convertit une string contenant une date en ISO YYYY-MM-DD."""
    d = _first_date(value)
    return d.isoformat() if d else None


def _build_entities_from_ai(
    ai_data: dict | None,
    portal: PortalEntry,
    page_text: str,
    pdf_text: str | None,
) -> tuple[list[dict], list[dict], list[dict]]:
    """
    Construit les blocs immeubles/contacts/companies depuis le résultat IA.
    Délègue toute la persistance au CRM PHP — ici on ne fait que structurer.
    """
    immeubles: list[dict] = []
    contacts:  list[dict] = []
    companies: list[dict] = []

    if not isinstance(ai_data, dict):
        return immeubles, contacts, companies

    # ── IMMEUBLE PRINCIPAL ─────────────────────────────────────────────────
    addr     = (ai_data.get("adresse_immeuble") or "").strip()
    cp       = (ai_data.get("code_postal") or "").strip()
    ville    = (ai_data.get("ville") or portal.commune_nom or "").strip()
    autres   = ai_data.get("autres_infos") or {}

    if addr or ville:
        lots_raw = autres.get("lots_concernes") or []
        lots_str = ", ".join(str(l) for l in lots_raw) if isinstance(lots_raw, list) else str(lots_raw or "")

        ref_cad_raw = autres.get("references_cadastrales") or ""
        if isinstance(ref_cad_raw, list):
            ref_cad_raw = ref_cad_raw[0] if ref_cad_raw else ""
        ref_cad = str(ref_cad_raw).strip()

        section, parcelle = _parse_cadastre(ref_cad)

        batiment_detail = (autres.get("batiment_detail") or "").strip()

        imm = {
            "adresse":              addr or None,
            "codePostal":           cp or None,
            "ville":                ville or None,
            "departement":          _dept_name_from_code(_dept_from_code_insee(portal.code_insee or "")),
            "codeInseeCommune":     portal.code_insee,
            "lot":                  lots_str[:255] or None,
            "referenceCadastrale1": ref_cad[:50] or None,
            "section1":             section[:10] if section else None,
            "numeroParcelle1":      parcelle[:10] if parcelle else None,
            "libelleBatiment":      batiment_detail[:100] or None,
            "commentaire":          batiment_detail[:500] or None,
            "confidence":           0.95,
            "sourceExcerpt":        (page_text or pdf_text or "")[:500],
            "liaisonArrete":        "principal",
        }
        immeubles.append(imm)

    # ── CONTACTS PERSONNES PHYSIQUES ──────────────────────────────────────
    raw_contacts = ai_data.get("contacts_personnes") or []
    if isinstance(raw_contacts, list):
        for item in raw_contacts:
            if isinstance(item, str):
                # Format simple : juste un nom
                parts = item.strip().split(None, 1)
                if not parts:
                    continue
                contacts.append({
                    "civilite":       "",
                    "prenom":         parts[0] if len(parts) > 1 else "",
                    "nom":            parts[1] if len(parts) > 1 else parts[0],
                    "tel":            "",
                    "email":          "",
                    "role":           "AUTRE",
                    "indexImmeubles": [0] if immeubles else [],
                })
            elif isinstance(item, dict):
                contacts.append({
                    "civilite":       (item.get("civilite") or "")[:10],
                    "prenom":         (item.get("prenom") or "")[:100],
                    "nom":            (item.get("nom") or "")[:100],
                    "tel":            (item.get("tel") or "")[:30],
                    "email":          (item.get("email") or "")[:255],
                    "role":           (item.get("role") or "AUTRE")[:50],
                    "indexImmeubles": [0] if immeubles else [],
                })

    # ── CONTACTS ENTREPRISES ──────────────────────────────────────────────
    raw_companies = ai_data.get("contacts_entreprises") or []
    if isinstance(raw_companies, list):
        for item in raw_companies:
            if not isinstance(item, dict):
                continue
            comp = {
                "name":           (item.get("nom") or item.get("name") or "")[:255],
                "businessPhone":  (item.get("tel") or "")[:30],
                "email":          (item.get("email") or "")[:255],
                "numeroSiret":    (item.get("siret") or "")[:14],
                "numeroRCS":      (item.get("rcs") or "")[:50],
                "businessLine1":  (item.get("adresse") or addr or "")[:255],
                "businessPostal": (item.get("codePostal") or cp or "")[:10],
                "businessCity":   (item.get("ville") or ville or "")[:100],
                "role":           (item.get("role") or "")[:50],
                "indexImmeubles": [0] if immeubles else [],
                "indexContactsGerants": [],
            }
            # Si gérant nommé, l'ajouter aux contacts et faire le lien
            gerant = (item.get("gerant") or "").strip()
            if gerant:
                parts = gerant.split(None, 1)
                contacts.append({
                    "civilite":       "",
                    "prenom":         parts[0] if len(parts) > 1 else "",
                    "nom":            parts[1] if len(parts) > 1 else parts[0],
                    "tel":            "",
                    "email":          "",
                    "role":           item.get("titre_gerant") or "GERANT",
                    "indexImmeubles": [0] if immeubles else [],
                })
                comp["indexContactsGerants"].append(len(contacts) - 1)
            companies.append(comp)

    return immeubles, contacts, companies

def _extract_links(page_url: str, html: str) -> list[dict[str, Any]]:
    """
    Extrait les liens PDF avec leur contexte (texte de la ligne du tableau).
    Filtre pour ne garder que les arrêtés (pas les délibérations, procès-verbaux, etc.).
    Retourne une liste de dict avec 'url' et 'context_text'.
    """
    soup = BeautifulSoup(html, "lxml")
    links: list[dict[str, Any]] = []

    # Chercher dans les tableaux (format WebDelib+)
    for tr in soup.select("tr"):
        # Extraire le contexte : texte de toute la ligne
        context_text = tr.get_text(" ", strip=True).lower()

        # Filtrer : rejeter explicitement les délibérations, procès-verbaux, décisions
        if any(
            x in context_text
            for x in [
                "délibération",
                "deliberation",
                "délibérations",
                "deliberations",
                "procès-verbal",
                "proces-verbal",
                "procès verbaux",
                "proces verbaux",
                "décision",
                "decision",
                "décisions",
                "decisions",
                "liste des délibérations",
                "liste des deliberations",
            ]
        ):
            # Si c'est clairement pas un arrêté, on skip
            if "arrêté" not in context_text and "arrete" not in context_text:
                continue

        # Extraire aussi les colonnes si c'est le tableau "Arrêtés" (summary_orders.jsp)
        tds = tr.select("td")
        numero = tds[0].get_text(" ", strip=True) if len(tds) >= 1 else None
        titre = tds[1].get_text(" ", strip=True) if len(tds) >= 2 else None
        date_acte = tds[2].get_text(" ", strip=True) if len(tds) >= 3 else None
        date_publication = tds[3].get_text(" ", strip=True) if len(tds) >= 4 else None

        # Chercher les liens dans cette ligne
        for a in tr.select("a[href]"):
            href = a.get("href")
            if not href:
                continue
            abs_url = smart_urljoin(page_url, href)

            # Liens vers pages de détail ou PDFs
            if any(
                key in abs_url.lower()
                for key in (
                    "order_detail.jsp",
                    "afficherpdf.jsp",
                    "openfile.jsp",
                )
            ) or abs_url.lower().endswith(".pdf"):
                # Vérifier le texte du lien lui-même
                link_text = a.get_text(" ", strip=True).lower()

                # Rejeter si le lien pointe vers des délibérations/procès-verbaux/décisions
                if any(
                    x in link_text
                    for x in [
                        "délibération",
                        "deliberation",
                        "procès-verbal",
                        "proces-verbal",
                        "décision",
                        "decision",
                    ]
                ):
                    if "arrêté" not in link_text and "arrete" not in link_text:
                        continue

                # Ajouter aussi le texte de la cellule contenant le lien
                cell_text = ""
                if a.parent:
                    cell_text = a.parent.get_text(" ", strip=True)
                # Combiner pour avoir plus de contexte
                full_context = f"{tr.get_text(' ', strip=True)} {cell_text}".strip()

                links.append(
                    {
                        "url": abs_url,
                        "context_text": full_context,
                        "link_text": a.get_text(" ", strip=True),
                        "numero": numero,
                        "titre": titre,
                        "date_acte": date_acte,
                        "date_publication": date_publication,
                    }
                )

    # Si pas de tableaux trouvés, chercher tous les liens (fallback)
    if not links:
        for a in soup.select("a[href]"):
            href = a.get("href")
            if not href:
                continue
            abs_url = smart_urljoin(page_url, href)

            if any(
                key in abs_url.lower()
                for key in (
                    "order_detail.jsp",
                    "afficherpdf.jsp",
                    "openfile.jsp",
                )
            ) or abs_url.lower().endswith(".pdf"):
                link_text = a.get_text(" ", strip=True).lower()
                context_text = link_text

                # Filtrer les délibérations/procès-verbaux/décisions
                if any(
                    x in context_text
                    for x in [
                        "délibération",
                        "deliberation",
                        "procès-verbal",
                        "proces-verbal",
                        "décision",
                        "decision",
                    ]
                ):
                    if "arrêté" not in context_text and "arrete" not in context_text:
                        continue

                if a.parent:
                    context_text = f"{a.get_text(' ', strip=True)} {a.parent.get_text(' ', strip=True)}"

                links.append(
                    {
                        "url": abs_url,
                        "context_text": context_text,
                        "link_text": a.get_text(" ", strip=True),
                    }
                )

    return links

def run_phase2(
    json_path: str | None = None,
    *,
    region: str | None = None,
    departement: str | None = None,
    commune: str | None = None,
    date_from: str | None = None,
) -> dict[str, Any]:
    """
    Lance la phase 2 de scraping des arrêtés WebDelib.

    date_from (optionnel) : date de début ISO (ex: "2020-01-01" pour récupérer depuis janvier 2020,
    ou "2026-03-31" pour J-1). Si None, utilise settings.phase2_months_back.
    """
    global _active_cutoff_date

    # Configurer le logging pour écrire dans un fichier ET dans la console
    log_file = "data/phase2.log"
    os.makedirs("data", exist_ok=True)

    # Appliquer la date de coupure pour ce run
    if date_from:
        try:
            _active_cutoff_date = date.fromisoformat(date_from)
        except ValueError:
            _active_cutoff_date = None
    else:
        _active_cutoff_date = None
    
    # Configurer uniquement le logger "phase2" pour éviter les doublons (uvicorn/root handlers)
    logger = logging.getLogger("phase2")
    logger.setLevel(logging.DEBUG)
    logger.propagate = False

    # Nettoyer les anciens handlers phase2 si run_phase2 est appelé plusieurs fois
    for h in list(logger.handlers):
        logger.removeHandler(h)

    # Handler fichier (détaillé)
    file_handler = logging.FileHandler(log_file, encoding="utf-8")
    file_handler.setLevel(logging.DEBUG)
    file_formatter = logging.Formatter("%(asctime)s - %(levelname)s - %(name)s - %(message)s")
    file_handler.setFormatter(file_formatter)
    logger.addHandler(file_handler)

    # Handler console (lisible)
    console_handler = logging.StreamHandler()
    console_handler.setLevel(logging.INFO)
    console_formatter = logging.Formatter("%(levelname)s:%(name)s:%(message)s")
    console_handler.setFormatter(console_formatter)
    logger.addHandler(console_handler)

    # Réduire le bruit des libs HTTP (elles loggent sur leurs propres loggers)
    logging.getLogger("httpcore").setLevel(logging.WARNING)
    logging.getLogger("httpx").setLevel(logging.WARNING)

    if _active_cutoff_date:
        logger.info(f"Démarrage de la phase 2 (Webdelib) - Récupération depuis le {_active_cutoff_date.isoformat()} - Logs dans {log_file}")
    else:
        logger.info(f"Démarrage de la phase 2 (Webdelib) - Logs écrits dans {log_file}")

    settings.ensure_dirs()
    create_tables()

    # ── Initialiser le buffer batch CRM (groupe les envois saveArretes) ──
    global _active_batch_buffer
    try:
        from app.services.crm_save_arrete_service import ArreteBatchBuffer
        _active_batch_buffer = ArreteBatchBuffer(batch_size=5, flush_timeout=15.0)
        logger.info("Buffer batch CRM activé (chunk=5)")
    except Exception:
        _active_batch_buffer = None
        logger.warning("Buffer batch CRM indisponible — mode unitaire")

    run_id = sha256_hex(utcnow_iso())
    portals = _load_portals(
        json_path or settings.phase1_json_path,
        region=region,
        departement=departement,
        commune=commune,
    )
    if region or departement or commune:
        logger.info(f"Filtre appliqué: region={region} departement={departement} commune={commune} -> {len(portals)} portail(s)")
    if not portals:
        from pathlib import Path
        json_file = Path(json_path or settings.phase1_json_path)
        if not json_file.is_absolute():
            json_file = Path(__file__).resolve().parent.parent.parent / json_file
        if not json_file.exists():
            message = f"Fichier portails introuvable ({json_file.name}). Lancez d'abord la Phase 1 (Portails WebDelib) pour découvrir les portails."
        elif commune and commune.strip():
            message = f"Aucun portail WebDelib trouve pour la commune '{commune.strip()}'. Lancez d'abord la phase 1 pour actualiser les portails."
        else:
            message = "Aucun portail ne correspond aux criteres (departement/ville). Lancez la Phase 1 si vous n'avez pas encore de portails."
        logger.warning("Aucun portail ne correspond aux critères sélectionnés.")
        return {
            "phase": 2,
            "run_id": run_id,
            "portals_scanned": 0,
            "items_saved_or_updated": 0,
            "pdfs_downloaded": 0,
            "cancelled": False,
            "finished_at": utcnow_iso(),
            "message": message,
        }
    http = make_http()

    scanned = 0
    kept = 0
    pdfs_downloaded = 0
    cancelled = False

    # BOVP (Bibliothèque Officielle Ville de Paris) : activer si Paris dans le périmètre
    _bovp_scope = any(
        (p.commune_nom or "").lower() == "paris" or (p.code_insee or "").startswith("75")
        for p in portals
    )

    job_state.start("phase2")
    # Un seul répertoire local pour tous les PDF d'arrêtés (aligné avec CRM documents/crm/arretes)
    arretes_pdf_dir = os.path.join(settings.pdf_dir, "crm", "arretes")
    os.makedirs(arretes_pdf_dir, exist_ok=True)
    try:
        for portal in portals:
            if job_state.is_cancelled():
                logger.info("Phase 2 annulée par l'utilisateur.")
                cancelled = True
                break

            scanned += 1
            start_url = portal.final_url.rstrip("/")
            job_state.update_progress(f"Portail {portal.commune_nom} ({scanned}/{len(portals)})")

            # ── Construire l'URL directe vers la section Arrêtés ──
            # WebDelib+ expose toujours les arrêtés via summary_orders.jsp?role=usager
            # Cas 1: URL se termine déjà par /webdelibplus
            #   ex: https://ville.fr/webdelibplus → /webdelibplus/jsp/summary_orders.jsp
            # Cas 2: URL est un domaine dédié (actes.*, webdelib.*)
            #   ex: https://actes.ville.fr → /webdelibplus/jsp/summary_orders.jsp
            # Cas 3: URL contient /webdelib quelque part (sans le 'plus')
            #   ex: https://ville.fr/webdelib → /webdelib/jsp/summary_orders.jsp
            url_lower = start_url.lower()
            if url_lower.endswith("/webdelibplus"):
                start_url = f"{start_url}/jsp/summary_orders.jsp?role=usager"
            elif url_lower.endswith("/webdelib"):
                start_url = f"{start_url}/jsp/summary_orders.jsp?role=usager"
            elif any(kw in url_lower for kw in ("actes.", "webdelib.")):
                # Domaine dédié WebDelib : nettoyer le chemin avant d'appendre summary_orders
                # Ex: https://actes.ville.fr → /webdelibplus/jsp/summary_orders.jsp
                # Ex: https://actes.ville.fr/588/authentification.htm → /588/webdelibplus/...
                # Ex: https://actes.ville.fr/login → /webdelibplus/...
                from urllib.parse import urlparse as _urlparse, urlunparse as _urlunparse
                _parsed = _urlparse(start_url)
                _path = _parsed.path
                # Supprimer les pages d'authentification/login finales
                _AUTH_SUFFIXES = (
                    "/authentification.htm", "/authentification.html",
                    "/login", "/signin", "/auth",
                )
                for _sfx in _AUTH_SUFFIXES:
                    if _path.lower().endswith(_sfx.lower()):
                        _path = _path[: len(_path) - len(_sfx)].rstrip("/")
                        break
                _clean_url = _urlunparse((_parsed.scheme, _parsed.netloc, _path, "", "", ""))
                start_url = f"{_clean_url}/webdelibplus/jsp/summary_orders.jsp?role=usager"
            # Sinon: URL inconnue → crawl depuis la racine (fallback)

            portal_dir = arretes_pdf_dir

            logger.info(
                f"Scan portail {portal.portal_id} ({portal.commune_nom}) : {start_url}"
            )

            # Pour un run historique (cutoff lointain), augmenter la limite de pages
            effective_max_pages = settings.max_crawl_pages
            if _active_cutoff_date is not None:
                today = date.today()
                months_count = (today.year - _active_cutoff_date.year) * 12 + (today.month - _active_cutoff_date.month) + 1
                if months_count > 3:
                    effective_max_pages = max(settings.max_crawl_pages, months_count * 5)

            for page in crawl_site(
                http,
                start_url,
                max_pages=effective_max_pages,
                max_depth=settings.max_crawl_depth,
                only_arretes=True,
                cutoff_date=_active_cutoff_date,
            ):
                if cancelled:
                    break

                if page.status_code != 200 or not page.text:
                    continue

                page_text = page.text
                
                # Rejeter explicitement les pages "Délibérations"
                if "summary_deliberations" in page.url.lower():
                    continue

                # Extraire les liens vers les PDFs avec leur contexte
                links_data = _extract_links(page.url, page_text)

                # Traiter tous les liens PDF trouvés (depuis pages de résumé ou de détail)
                for link_data in links_data:
                    if job_state.is_cancelled():
                        logger.info("Phase 2 annulée (boucle liens).")
                        cancelled = True
                        break
                    link_url = link_data["url"]
                    context_text = link_data.get("context_text", "").lower()
                    link_text = link_data.get("link_text", "").lower()
                    if not link_url:
                        logger.debug("Lien ignoré (url vide)")
                        continue
                    
                    # Les liens order_detail.jsp seront suivis automatiquement par le crawler
                    if "order_detail.jsp" in link_url.lower():
                        continue
                    
                    # Filtrer : rejeter explicitement les délibérations, procès-verbaux, décisions
                    combined_check = f"{context_text} {link_text}".lower()
                    if any(x in combined_check for x in [
                        "délibération", "deliberation", "délibérations", "deliberations",
                        "procès-verbal", "proces-verbal", "procès verbaux", "proces verbaux",
                        "décision", "decision", "décisions", "decisions",
                        "liste des délibérations", "liste des deliberations",
                    ]):
                        # Si c'est clairement pas un arrêté, on skip
                        if "arrêté" not in combined_check and "arrete" not in combined_check:
                            logger.debug(f"Lien ignoré (délibération/procès-verbal/décision) : {link_url[:100]}")
                            continue

                    # Filtrer aussi les "ordres du jour" (ODJ), sauf si le contexte mentionne explicitement un arrêté
                    if any(x in combined_check for x in ["ordre du jour", "odj"]) and "arrêté" not in combined_check and "arrete" not in combined_check:
                        logger.debug(f"Lien ignoré (ordre du jour) : {link_url[:100]}")
                        continue
                    
                    # Si c'est un lien PDF (afficherPdf.jsp, openfile.jsp, .pdf)
                    if any(x in link_url.lower() for x in ["afficherpdf.jsp", "openfile.jsp", ".pdf"]):
                        # Combiner le contexte de la ligne avec le texte de la page pour classifier
                        combined_text = f"{link_data.get('context_text', '')} {page_text[:500]}".strip()
                        
                        success, pdf_dl, kept_count = _process_pdf_link(
                            link_url, page.url, combined_text, link_data, portal, portal_dir, http, start_url, run_id, logger
                        )
                        if success:
                            pdfs_downloaded += pdf_dl
                            kept += kept_count

        # ── BOVP (Bibliothèque Officielle Ville de Paris) ────────────────────
        if _bovp_scope and not cancelled:
            logger.info("BOVP: Paris dans le périmètre — démarrage scraping BOVP")
            try:
                from app.services.bovp_scraper_service import run_bovp
                bovp_res = run_bovp(
                    date_from=_active_cutoff_date,
                    run_id=run_id,
                    logger=logger,
                )
                scanned += bovp_res.portals_scanned
                kept    += bovp_res.items_saved_or_updated
            except Exception:
                logger.exception("BOVP: erreur inattendue — Phase 2 WebDelib non affectée")
        else:
            logger.debug("BOVP: hors périmètre géographique — ignoré")

        status_label = "annulée" if cancelled else "terminée"
        logger.info(
            f"Phase 2 {status_label} : {scanned} portails, "
            f"{kept} arrêtés, {pdfs_downloaded} PDFs"
        )

        return {
            "phase": 2,
            "run_id": run_id,
            "portals_scanned": scanned,
            "items_saved_or_updated": kept,
            "pdfs_downloaded": pdfs_downloaded,
            "cancelled": cancelled,
            "finished_at": utcnow_iso(),
        }

    except Exception:
        logger.exception("Erreur inattendue phase 2")
        raise
    finally:
        # ── Flush final du buffer batch CRM ──
        # (global déjà déclaré en début de fonction)
        if _active_batch_buffer is not None:
            try:
                import asyncio as _asyncio
                final_result = _asyncio.run(_active_batch_buffer.flush())
                logger.info(
                    f"Buffer batch CRM flush final : "
                    f"{final_result.successful} OK, {final_result.failed} KO "
                    f"(stats run : {_active_batch_buffer.stats})"
                )
            except Exception:
                logger.exception("Flush final buffer batch CRM échoué")
            _active_batch_buffer = None

        # Toujours libérer les ressources réseau et réinitialiser l'état global du job
        try:
            if http is not None:
                http.client.close()
        except Exception:
            logger.debug("Erreur lors de la fermeture du client HTTP", exc_info=True)
        job_state.stop()
