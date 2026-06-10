from __future__ import annotations

import json
import logging
import re
from dataclasses import dataclass
from datetime import date
from functools import lru_cache
from pathlib import Path
from typing import Any

from sqlalchemy import func

logger = logging.getLogger("phase3")

from app.core.job_state import job_state
from app.core.settings import settings
from app.core.utils import norm_text, sha256_hex, utcnow_iso
from app.services.address_enrich import ban_geocode
from app.models.db import SessionLocal
from app.models.migrate import create_tables
from app.models.tables import (
    WbccArrete,
    WbccArreteImmeuble,
    WbccContact,
    WbccContactDocument,
    WbccContactImmeuble,
    WbccCompany,
    WbccCompanyContact,
    WbccCompanyDocument,
    WbccCompanyImmeuble,
    WbccDocument,
    WbccHistory,
    WbccImmeuble,
    WbccImmeubleDocument,
)


# Mapping simplifié des régions françaises vers leurs départements
_REGION_DEPARTEMENTS: dict[str, list[str]] = {
    "ile-de-france": [
        "Paris",
        "Seine-et-Marne",
        "Yvelines",
        "Essonne",
        "Hauts-de-Seine",
        "Seine-Saint-Denis",
        "Val-de-Marne",
        "Val-d'Oise",
    ],
    "grand-est": [
        "Ardennes",
        "Aube",
        "Marne",
        "Haute-Marne",
        "Meurthe-et-Moselle",
        "Meuse",
        "Moselle",
        "Bas-Rhin",
        "Haut-Rhin",
        "Vosges",
    ],
    "nouvelle-aquitaine": [
        "Charente",
        "Charente-Maritime",
        "Corrèze",
        "Creuse",
        "Dordogne",
        "Gironde",
        "Landes",
        "Lot-et-Garonne",
        "Pyrénées-Atlantiques",
        "Deux-Sèvres",
        "Vienne",
        "Haute-Vienne",
    ],
    "occitanie": [
        "Ariège",
        "Aude",
        "Aveyron",
        "Gard",
        "Haute-Garonne",
        "Gers",
        "Hérault",
        "Lot",
        "Lozère",
        "Hautes-Pyrénées",
        "Pyrénées-Orientales",
        "Tarn",
        "Tarn-et-Garonne",
    ],
    "auvergne-rhone-alpes": [
        "Ain",
        "Allier",
        "Ardèche",
        "Cantal",
        "Drôme",
        "Isère",
        "Loire",
        "Haute-Loire",
        "Puy-de-Dôme",
        "Rhône",
        "Savoie",
        "Haute-Savoie",
    ],
    "provence-alpes-cote-d-azur": [
        "Alpes-de-Haute-Provence",
        "Hautes-Alpes",
        "Alpes-Maritimes",
        "Bouches-du-Rhône",
        "Var",
        "Vaucluse",
    ],
    "bourgogne-franche-comte": [
        "Côte-d'Or",
        "Doubs",
        "Jura",
        "Nièvre",
        "Haute-Saône",
        "Saône-et-Loire",
        "Yonne",
        "Territoire de Belfort",
    ],
    "bretagne": [
        "Côtes-d'Armor",
        "Finistère",
        "Ille-et-Vilaine",
        "Morbihan",
    ],
    "centre-val-de-loire": [
        "Cher",
        "Eure-et-Loir",
        "Indre",
        "Indre-et-Loire",
        "Loir-et-Cher",
        "Loiret",
    ],
    "corse": [
        "Corse-du-Sud",
        "Haute-Corse",
    ],
    "hauts-de-france": [
        "Aisne",
        "Nord",
        "Oise",
        "Pas-de-Calais",
        "Somme",
    ],
    "normandie": [
        "Calvados",
        "Eure",
        "Manche",
        "Orne",
        "Seine-Maritime",
    ],
    "pays-de-la-loire": [
        "Loire-Atlantique",
        "Maine-et-Loire",
        "Mayenne",
        "Sarthe",
        "Vendée",
    ],
}


_CP_RE = re.compile(r"\b(\d{5})\b")
_CAD_RE = re.compile(r"\b(?:cadastre|cadastr[ée]e?)\b[:\s-]*([A-Z]{1,3}\s*(?:n[°o]\s*)?\d{1,6})", re.IGNORECASE)
_SIS_RE = re.compile(r"\b(?:sis|situ[ée]e?|localis[ée]e?|[àa]\s+l['’]adresse)\b", re.IGNORECASE)
_CP_CITY_RE = re.compile(
    r"\b(?P<cp>\d{5})\s*(?:-|,)?\s*(?P<city>[A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ'’\-\s]{2,60})",
    re.IGNORECASE,
)
_CITY_CP_PAREN_RE = re.compile(
    r"\b(?P<city>[A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ'’\-\s]{2,60})\s*\(\s*(?P<cp>\d{5})\s*\)",
    re.IGNORECASE,
)
_CITY_BEFORE_PAREN_RE = re.compile(
    r"(?P<city>[A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ'’\-]{1,40}"
    r"(?:\s+[A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ'’\-]{1,40}){0,4})"
    r"\s*\(\s*(?P<cp>\d{5})\s*\)",
    re.IGNORECASE,
)
_A_CITY_CP_PAREN_RE = re.compile(
    # Certains PDFs/OCR remplacent "à" par le caractère U+FFFD (�) → on l'accepte aussi.
    # D'autres fois on voit un 'Ã' isolé (U+00C3) à la place de "à".
    r"\b(?:à|a|\uFFFD|\u00C3)\s+(?P<city>[A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ'’\-\s]{2,60})\s*\(\s*(?P<cp>\d{5})\s*\)",
    re.IGNORECASE,
)

# Extra infos in arrêtés (often multi-line)
_DOSSIER_RE = re.compile(r"\bDossier\s*:\s*([0-9A-Za-z./_-]{6,40})", re.IGNORECASE)
# OCR/encodage: certains textes remplacent "é/è/à" par des caractères illisibles.
# On privilégie donc des patterns "tolérants" (ASCII + petits jokers) pour ces mots-clés.
_REF_SIMPLE_RE = re.compile(r"\bR\S{0,2}f\S{0,2}rences?\s*:\s*([A-Z]{1,3}\s*\d{1,6})\b", re.IGNORECASE)
_REF_CAD_RE = re.compile(
    r"\b(?:R\S{0,2}f\S{0,2}rences?\s+cadastrales?|cadastre|cadastr\S{0,2}e?)\b[:\s-]*([A-Z]{1,3}\s*\d{1,6})\b",
    re.IGNORECASE,
)
# Owner can be in table-like layouts where the value is on the next line.
# We capture a short block after "Propriétaire :" and stop at common following labels.
_PROPRIO_ANY_RE = re.compile(
    r"\bPropri\S{0,3}taire\s*:\s*(?P<val>.+?)"
    r"(?=\s+(?:Enregistr\S{0,3}e?\b|RCS\b|Domicili\S{0,3}\b|Occupant(?:s|e|es)?\b|"
    r"Syndicat\b|Copropri\S{0,6}taires?\b|ARRETE\b|ARR[ÊE]T[ÉE]\b|$))",
    re.IGNORECASE | re.DOTALL,
)

# Owner blocks that may appear later in the document (articles), sometimes repeated.
_PROPRIO_GLOBAL_RE = re.compile(
    r"\bPropri\S{0,3}taire(?:s)?\s*:\s*(?P<val>.+?)"
    r"(?=\s+(?:Dossier\b|Immeuble\b|Logement\b|RCS\b|Enregistr\S{0,3}e?\b|Domicili\S{0,3}\b|"
    r"Occupant(?:s|e|es)?\b|Syndicat\b|Copropri\S{0,6}taires?\b|ARRETE\b|ARR[ÊE]T[ÉE]\b|ARTICLE\b|$))",
    re.IGNORECASE | re.DOTALL,
)
_RCS_RE = re.compile(
    r"\bRCS\s+([A-Za-zÀ-ÖØ-öø-ÿ'’\-\s]{2,40})\s+.*?\b(?:numero|num\S{0,2}ro|n[°o])\s*([0-9][0-9\s]{6,20})",
    re.IGNORECASE,
)
_RCS_VILLE_NUM_RE = re.compile(
    r"\bRCS\s+(?P<ville>[A-Za-zÀ-ÖØ-öø-ÿ'’\-\s]{2,40}?)\s+"
    r"(?:sous\s+le\s+)?(?:numero|num\S{0,2}ro|n[°o])\s*(?P<num>[0-9][0-9\s]{6,20})",
    re.IGNORECASE,
)
_SIEGE_RE = re.compile(
    r"\bsi\S{0,2}ge\s+social\b.*?\b(?:au|a)\s+([^\n\r]{6,220})",
    re.IGNORECASE,
)
_OCCUPANTS_RE = re.compile(
    r"\bOccupant(?:s|e|es)?\s*:\s*(?P<val>.+?)(?=(?:\s+(?:ARRETE\b|ARR[ÊE]T[ÉE]\b|PREFECT\b|LE\s+PR[ÉE]FET\b))|\s*$)",
    re.IGNORECASE,
)
# Pattern pour détecter les Nus-propriétaires (traités comme propriétaires)
_NUS_PROPRIETAIRES_RE = re.compile(
    r"\bNus-propri\S{0,3}taires?\s*:\s*(?P<val>.+?)"
    r"(?=\s+(?:Usufruitier\b|Occupant(?:s|e|es)?\b|Domicili\S{0,3}\b|ARRETE\b|ARR[ÊE]T[ÉE]\b|$))",
    re.IGNORECASE | re.DOTALL,
)
# Pattern pour détecter l'Usufruitier (traité comme occupant)
_USUFRUITIER_RE = re.compile(
    r"\bUsufruitier\s*:\s*(?P<val>.+?)"
    r"(?=\s+(?:Nus-propri\S{0,3}taires?\b|Occupant(?:s|e|es)?\b|Domicili\S{0,3}\b|ARRETE\b|ARR[ÊE]T[ÉE]\b|$))",
    re.IGNORECASE | re.DOTALL,
)
_PROPRIO_PERSON_RE = re.compile(
    r"\bPropri\S{0,3}taire\s*:\s*(?P<civ>M\.?|M|Mme|Mlle|Monsieur|Madame)\s+"
    r"(?P<name>.+?)"
    r"(?=\s+(?:Domicili\S{0,3}\b|Occupant(?:s|e|es)?\b|RCS\b|Logement\b|R\S{0,2}f\S{0,2}rences?\b|Cadast\S{0,5}\b|ARRETE\b|Arr\S{0,2}t\S{0,2}\b)|$)",
    re.IGNORECASE,
)
# Pattern pour détecter une personne dans les Nus-propriétaires
_NUS_PROPRIO_PERSON_RE = re.compile(
    r"\b(?:Nus-propri\S{0,3}taires?|Nus-propri\S{0,3}taire)\s*:\s*(?P<civ>M\.?|M|Mme|Mlle|Monsieur|Madame)\s+"
    r"(?P<name>.+?)"
    r"(?=\s+(?:Domicili\S{0,3}\b|Usufruitier\b|Occupant(?:s|e|es)?\b|RCS\b|Logement\b|R\S{0,2}f\S{0,2}rences?\b|Cadast\S{0,5}\b|ARRETE\b|Arr\S{0,2}t\S{0,2}\b)|$)",
    re.IGNORECASE,
)
# Pattern pour détecter une personne dans l'Usufruitier
_USUFRUITIER_PERSON_RE = re.compile(
    r"\bUsufruitier\s*:\s*(?P<civ>M\.?|M|Mme|Mlle|Monsieur|Madame)\s+"
    r"(?P<name>.+?)"
    r"(?=\s+(?:Domicili\S{0,3}\b|Nus-propri\S{0,3}taires?\b|Occupant(?:s|e|es)?\b|RCS\b|Logement\b|R\S{0,2}f\S{0,2}rences?\b|Cadast\S{0,5}\b|ARRETE\b|Arr\S{0,2}t\S{0,2}\b)|$)",
    re.IGNORECASE,
)
_LOGEMENT_RE = re.compile(r"\bLogement\s+(?:situ[ée]?\s+)?([^\n\r]{2,260})", re.IGNORECASE)
# Pattern pour capturer "Bâtiment A", "Bâtiment B", "local", "habitat", etc.
_BATIMENT_LOT_RE = re.compile(
    r"\b(?:B[âa]timent|Batiment|B[âa]t\.?|Local|Habitat|Logement|Appartement|Appart\.?|Lot)\s+([A-Z0-9][^\n\r]{0,200}?)(?=\s+(?:de\s+l['']?immeuble|sis|situ[ée]|Propri[ée]taire|Occupant|R[ée]f[ée]rences|Cadastr|Dossier|ARRETE|$))",
    re.IGNORECASE,
)
# Pattern pour "Bâtiment A de l'immeuble" ou "Local X de l'immeuble"
_BATIMENT_DE_IMMEUBLE_RE = re.compile(
    r"\b(?:B[âa]timent|Batiment|B[âa]t\.?|Local|Habitat|Logement|Appartement|Appart\.?)\s+([A-Z0-9][^\n\r]{0,100}?)\s+de\s+l['']?immeuble",
    re.IGNORECASE,
)
_DOMICILE_RE = re.compile(
    r"\bDomicili\S{0,3}\s+au\s+(?P<addr>.+?)(?=(?:\s+(?:Occupant(?:s|e|es)?\b|ARRETE\b|ARR[ÊE]T[ÉE]\b))|\s*$)",
    re.IGNORECASE,
)
_COPRO_BLOCK_RE = re.compile(
    r"\bSyndicat\s+des\s+Copropri\S{0,5}taires\s*:\s*(?P<rest>.+?)(?=\bDossier\b|\bImmeuble\b|\bPropri\S{0,3}taire\b|\bOccupant\b|\bARRETE\b|$)",
    re.IGNORECASE,
)
_REPRESENTE_PAR_RE = re.compile(
    r"\bRepr\S{0,3}sent\S{0,2}\s+par\s+(?P<org>.+?)(?=\bDomicili\S{0,3}\b|$)",
    re.IGNORECASE,
)

# ---------------------------------------------------------------------------
# Numéros de lots de copropriété — 3 patterns par ordre de précision
# ---------------------------------------------------------------------------

# Pattern A : "lot(s) [de copropriété] n°/no/numéro(s) 80, 81 et 82"
_LOT_NUM_RE = re.compile(
    r"\blots?\s*(?:de\s+copropri[ée]t[ée]\s+)?(?:n[°oo]s?\s*\.?\s*|num[ée]ros?\s+)"
    r"(\d{1,5}(?:\s*[,;/]\s*\d{1,5})*(?:\s+et\s+\d{1,5})?)",
    re.IGNORECASE,
)

# Pattern B : "n° de lot(s) [: ] 80"
_LOT_REVERSE_RE = re.compile(
    r"\bn[°oo]s?\s*\.?\s*de\s+lots?\s*:?\s*"
    r"(\d{1,5}(?:\s*[,;/]\s*\d{1,5})*(?:\s+et\s+\d{1,5})?)",
    re.IGNORECASE,
)

# Pattern C (fallback large) : "lot(s) 80" — uniquement activé si "copropriété" est dans le texte
_LOT_BARE_RE = re.compile(
    r"\blots?\s+(\d{1,5}(?:\s*[,;/]\s*\d{1,5})*(?:\s+et\s+\d{1,5})?)\b",
    re.IGNORECASE,
)

# Détection contexte copropriété
_COPRO_CONTEXT_RE = re.compile(r"copropri[ée]t[ée]", re.IGNORECASE)


def _extract_lot_numbers(text: str) -> tuple[str, ...]:
    """Extrait les numéros de lots de copropriété depuis un texte brut.

    Stratégie à 3 niveaux :
    1. Patterns précis (lot n°, lot numéro, n° de lot)
    2. Fallback large (lot 80) seulement si le mot « copropriété » apparaît
    """
    found: list[str] = []

    def _collect(match_group: str) -> None:
        for n in re.split(r"[\s,;/]+(?:et\s+)?", match_group):
            n = n.strip()
            if n.isdigit() and n not in found:
                found.append(n)

    # Niveau 1 : patterns précis
    for pat in (_LOT_NUM_RE, _LOT_REVERSE_RE):
        for m in pat.finditer(text):
            _collect(m.group(1))

    # Niveau 2 : fallback large seulement si copropriété mentionnée ET rien trouvé
    if not found and _COPRO_CONTEXT_RE.search(text):
        for m in _LOT_BARE_RE.finditer(text):
            _collect(m.group(1))

    return tuple(found)

# Table-like coproprietaires rows in articles:
# Example:
# "1-59  M. DEMUYNCK NICOLAS GEORGES MAURICE   54 rue Anatole France 91120 PALAISEAU"
_LOT_ROW_RE = re.compile(r"^\s*(?P<lot>\d{1,3}(?:\s*-\s*\d{1,3})?)\s+(?P<rest>.+)$")
_HAS_CP_RE = re.compile(r"\b\d{5}\b")
_STREET_START_RE = re.compile(
    r"\b\d{1,4}(?:/\d{1,4})?\s+(?:rue|avenue|bd\.?|boulevard|impasse|place|chemin|route|allee|quai)\b",
    re.IGNORECASE,
)
_CIV_START_RE = re.compile(r"\b(Monsieur|Madame|Mme|M\.?|M|Mr|Mlle)\b", re.IGNORECASE)
_LOT_INLINE_RE = re.compile(r"\b\d{1,3}(?:\s*-\s*\d{1,3}){1,10}\b")
_LOTS_GARBAGE_RE = re.compile(r"\b\d{1,3}(?:\s*-\s*\d{1,3}){2,}\b")
_MAITRE_REPR_RE = re.compile(
    r"\brepr\S{0,3}sent\S{0,2}s?\s+par\s+Ma[iî]tre\s+(?P<name>[A-Za-zÀ-ÖØ-öø-ÿ''\-\s]{2,80}?)\s*,"
    r"(?P<rest>.+?)"
    r"\bdomicili\S{0,3}\s+au\s+(?P<addr>.+?)"
    r"(?=\s+(?:et\s+appartenant|Lots\b|Copropri\S{0,6}taires\b|ARTICLE\b|$))",
    re.IGNORECASE | re.DOTALL,
)

# Patterns pour extraire les métadonnées de l'arrêté
_PREFET_DE_RE = re.compile(
    r"\b(?:PR[ÉE]FET|Pr[ée]fet)\s+(?:DE|DU|DES|D[''])\s+(?:LA\s+)?([A-ZÀ-ÖØ-Ý][A-ZÀ-ÖØ-Ý'’\-\s]{3,60}?)(?:\s*\(|\s*,|\s*$|ARRETE|ARR[ÊE]T[ÉE]|N[°o])",
    re.IGNORECASE,
)
_MAIRE_DE_RE = re.compile(
    r"\b(?:LE\s+)?MAIRE\s+(?:DE|DU|DES|D[''])\s+(?:LA\s+)?(?:VILLE\s+DE\s+)?([A-ZÀ-ÖØ-Ý][A-ZÀ-ÖØ-Ý'’\-\s]{3,60}?)(?:\s*\(|\s*,|\s*$|ARRETE|ARR[ÊE]T[ÉE]|N[°o])",
    re.IGNORECASE,
)
_MAIRIE_DE_RE = re.compile(
    r"\bMAIRIE\s+(?:DE|DU|DES|D[''])\s+(?:LA\s+)?([A-ZÀ-ÖØ-Ý][A-ZÀ-ÖØ-Ý'’\-\s]{3,60}?)(?:\s*\(|\s*,|\s*$)",
    re.IGNORECASE,
)
_ARRETE_PREFECTORAL_RE = re.compile(r"\bARR[ÊE]T[ÉE]\s+PREFECTORAL", re.IGNORECASE)
_ARRETE_MUNICIPAL_RE = re.compile(r"\bARR[ÊE]T[ÉE]\s+(?:D[''])?(?:URGENCE\s+)?(?:DE\s+)?MISE\s+EN\s+SECURITE", re.IGNORECASE)
_DEPARTEMENT_FROM_PREFET_RE = re.compile(
    r"\b(?:PR[ÉE]FET|Pr[ée]fet)\s+(?:DE|DU|DES|D[''])\s+(?:LA\s+)?([A-ZÀ-ÖØ-Ý][A-ZÀ-ÖØ-Ý'’\-\s]{3,60}?)(?:\s*\(|\s*,|\s*$)",
    re.IGNORECASE,
)


def _fill_contact_address_if_empty(
    db, *, id_contact: int, address: str | None, cp: str | None, city: str | None
) -> None:
    if not id_contact:
        return
    if not address and not cp and not city:
        return
    row = db.query(WbccContact).filter(WbccContact.idContact == int(id_contact)).first()
    if not row:
        return
    updated = False
    if address and not row.adresse:
        row.adresse = address[:255]
        updated = True
    if cp and not row.codePostal:
        row.codePostal = cp[:25]
        updated = True
    if city and not row.ville:
        row.ville = city[:255]
        updated = True
    if updated:
        db.flush()


def _fill_company_address_if_empty(
    db, *, id_company: int, address: str | None, cp: str | None, city: str | None
) -> None:
    if not id_company:
        return
    if not address and not cp and not city:
        return
    row = db.query(WbccCompany).filter(WbccCompany.idCompany == int(id_company)).first()
    if not row:
        return
    updated = False
    if address and not row.businessLine1:
        row.businessLine1 = address[:255]
        updated = True
    if cp and not row.businessPostalCode:
        row.businessPostalCode = cp[:255]
        updated = True
    if city and not row.businessCity:
        row.businessCity = city[:255]
        updated = True
    if updated:
        db.flush()


def _ensure_contact_immeuble_link(db, *, id_immeuble: int, id_contact: int, liaison: str) -> None:
    # Flush pending inserts avant la vérification pour éviter les doublons
    # en cas d'appels multiples dans la même session SQLAlchemy
    db.flush()
    existing = (
        db.query(WbccContactImmeuble)
        .filter(
            WbccContactImmeuble.idImmeubleF == id_immeuble,
            WbccContactImmeuble.idContactF == id_contact,
            WbccContactImmeuble.liaison == liaison,  # Inclure la liaison dans le filtre !
        )
        .first()
    )
    if existing:
        return
    db.add(
        WbccContactImmeuble(
            numeroContactImmeuble=sha256_hex(f"phase3|contact|{id_immeuble}|{id_contact}|{liaison}")[:50],
            idImmeubleF=int(id_immeuble),
            idContactF=int(id_contact),
            liaison=liaison[:255],
        )
    )


def _ensure_company_immeuble_link(db, *, id_immeuble: int, id_company: int, liaison: str) -> None:
    existing = (
        db.query(WbccCompanyImmeuble)
        .filter(WbccCompanyImmeuble.idCompanyF == id_company, WbccCompanyImmeuble.idImmeubleF == id_immeuble)
        .first()
    )
    if existing:
        if liaison and not existing.liaison:
            existing.liaison = liaison[:255]
            db.flush()
        return
    db.add(
        WbccCompanyImmeuble(
            numeroCompanyImmeuble=sha256_hex(f"phase3|company|{id_company}|{id_immeuble}|{liaison}")[:50],
            idCompanyF=int(id_company),
            idImmeubleF=int(id_immeuble),
            liaison=liaison[:255],
        )
    )


def _extract_coproprietaires_from_text(pdf_text: str) -> list[tuple[str, str | None, str | None, str, str | None, str | None, str | None]]:
    """
    Returns list of coproprietaires as tuples:
      (kind, civilite, prenom, nom_or_company, address, cp, city)
    kind in {"PERSON","COMPANY"}.
    """
    raw = (pdf_text or "").replace("\r\n", "\n").replace("\r", "\n")
    lines = [norm_text(ln).strip() for ln in raw.split("\n")]
    lines = [ln for ln in lines if ln]

    # Only attempt if doc mentions coproprietaires
    if "copropri" not in _norm_key(" ".join(lines)):
        return []

    out: list[tuple[str, str | None, str | None, str, str | None, str | None, str | None]] = []

    def _parse_name_block(s: str) -> list[tuple[str, str | None, str | None, str]]:
        """
        Parse a cell that may contain:
          - multiple persons (M. X..., Mme Y...)
          - or a company name (SCI FOO ...)
        Returns list of (kind, civilite, prenom, nom_or_company)
        """
        s2 = _truncate_at_stopwords(s) or s
        s2 = norm_text(s2).strip()
        if not s2:
            return []
        # skip header tokens
        if _norm_key(s2) in {"lots", "coproprietaires", "copropriétaires", "adresses", "les", "le", "la"}:
            return []
        if len(s2) < 4:
            return []
        # Company
        if _looks_like_company_name(s2) and not _starts_with_civility(s2):
            base = s2.split("(")[0].strip()
            # remove trailing address start if present
            ms = _STREET_START_RE.search(base)
            if ms:
                base = base[: ms.start()].strip()
            return [("COMPANY", None, None, (base or s2)[:255])]

        # Persons: split by civility occurrences (works even without commas)
        people: list[tuple[str, str | None, str | None, str]] = []
        civs = list(_CIV_START_RE.finditer(s2))
        if civs:
            for idx, cm in enumerate(civs):
                civ = norm_text(cm.group(1)).strip()
                start = cm.end()
                end = civs[idx + 1].start() if idx + 1 < len(civs) else len(s2)
                seg = norm_text(s2[start:end]).strip(" :;,-.")
                # cut at address start / CP if present
                ms = _STREET_START_RE.search(seg)
                if ms:
                    seg = seg[: ms.start()].strip()
                if _HAS_CP_RE.search(seg):
                    seg = seg[: _HAS_CP_RE.search(seg).start()].strip()
                seg = _truncate_at_stopwords(seg) or seg
                prenom, nom = _split_person_name_fr(seg)
                if nom and _is_plausible_person_name(nom):
                    people.append(("PERSON", civ[:20] if civ else None, prenom, nom))
            return people

        # fallback: raw tokens (often "DUPONT JEAN" without civility)
        prenom, nom = _split_person_name_fr(s2)
        if nom and _is_plausible_person_name(nom):
            return [("PERSON", None, prenom, nom)]
        return []

    # OCR is messy: lot numbers can appear mid-line, and rows may start with a name.
    # Strategy: scan all lines, build candidate blocks that contain a CP and either civility or a company hint.
    i = 0
    while i < len(lines):
        ln = lines[i]
        # quick skip: needs a CP somewhere in current/next line to be an address row
        if not _HAS_CP_RE.search(ln) and (i + 1 >= len(lines) or not _HAS_CP_RE.search(lines[i + 1])):
            i += 1
            continue

        # build a small block (current + up to 2 next lines) to capture broken rows
        buf = [ln]
        j = i + 1
        while j < len(lines) and len(buf) < 3:
            # If current buffer already looks like a full row (street start + CP), don't merge next lines.
            cur = " ".join(buf)
            if _STREET_START_RE.search(cur) and _HAS_CP_RE.search(cur):
                break
            nxt = lines[j]
            # stop on obvious section breaks
            if "article" in _norm_key(nxt) and not _HAS_CP_RE.search(nxt):
                break
            # stop if next line looks like a new lot row
            if _LOT_ROW_RE.match(nxt):
                break
            buf.append(nxt)
            # stop if we already have a complete-looking row (street start + CP)
            if _STREET_START_RE.search(" ".join(buf)) and any(_HAS_CP_RE.search(x) for x in buf):
                break
            j += 1

        block = " ".join(buf)
        # cp/city will be derived from the extracted address_part (more robust against row merging)

        # split into name/address around street start
        name_part = block
        address_part = None
        ms = _STREET_START_RE.search(block)
        if ms:
            name_part = block[: ms.start()].strip()
            address_part = block[ms.start() :].strip()
            # If multiple CPs exist (row merging), keep only up to the first CP segment for this row
            cps = list(_HAS_CP_RE.finditer(address_part))
            if len(cps) >= 2:
                cut = cps[0].end()
                tail = address_part[cut:].strip()
                # keep a short city suffix after first CP (until next CP or civility)
                tail = re.split(r"\b\d{5}\b", tail, maxsplit=1)[0]
                tail = re.split(r"\b(?:Monsieur|Madame|Mme|M\.?|M|Mr|Mlle|SCI|SARL|SAS|EURL)\b", tail, maxsplit=1, flags=re.IGNORECASE)[0]
                tail = " ".join(tail.split()[:4]).strip()
                address_part = (address_part[:cut] + (" " + tail if tail else "")).strip()
        else:
            # fallback: split at CP
            # try to locate first CP and take that + city
            mcp = _HAS_CP_RE.search(block)
            if mcp:
                idx = mcp.start()
                name_part = block[:idx].strip()
                address_part = block[idx:].strip()
            else:
                address_part = block

        cp, city = _extract_last_cp_city(address_part or block)
        if not cp:
            i += 1
            continue

        # remove lot-number garbage from the name side
        name_part = _LOTS_GARBAGE_RE.sub(" ", name_part)
        name_part = _LOT_INLINE_RE.sub(" ", name_part)
        name_part = re.sub(r"\s+", " ", name_part).strip()

        # filter: must look like a name/company cell
        if not _CIV_START_RE.search(name_part) and not _looks_like_company_name(name_part):
            i += 1
            continue

        parsed_names = _parse_name_block(name_part)
        for kind, civ, prenom, nom_or_company in parsed_names:
            out.append(
                (
                    kind,
                    civ,
                    prenom,
                    nom_or_company,
                    _clean_line_value(address_part, max_len=255),
                    cp,
                    city,
                )
            )

        i = j if j > i else (i + 1)

    return out[:50]


def _persist_coproprietaires_from_text(db, *, id_immeuble: int, pdf_text: str) -> None:
    liaison = _role_to_ui("coproprietaire") or "coproprietaire"
    # Also extract "représentés par Maître ..." as a syndic/admin contact
    try:
        m = _MAITRE_REPR_RE.search(norm_text(pdf_text or ""))
        if m:
            nm = norm_text(m.group("name")).strip()
            addr = _clean_line_value(m.group("addr"), max_len=255)
            cp, city = _extract_last_cp_city(addr or "")
            prenom, nom = _split_person_name_fr(nm)
            if nom and _is_plausible_person_name(nom):
                p = ExtractedPerson(
                    role="SYNDIC",
                    nom=nom,
                    prenom=prenom,
                    civilite="Maître",
                    source="MAITRE_REP",
                    kind="PERSON",
                    excerpt=("Représentant: " + nm)[:300],
                    confidence=0.7,
                )
                cid, _ = _get_or_create_wbcc_contact(db, person=p, address=addr, cp=cp, city=city)
                _ensure_contact_immeuble_link(
                    db,
                    id_immeuble=int(id_immeuble),
                    id_contact=int(cid),
                    liaison=_role_to_ui("syndic") or "syndic",
                )
    except Exception:
        pass
    items = _extract_coproprietaires_from_text(pdf_text)
    for kind, civ, prenom, nom_or_company, addr, cp, city in items:
        if kind == "COMPANY":
            clean_name = _clean_company_name(nom_or_company) or nom_or_company
            numero_company = sha256_hex(f"phase3|copro|company|{_norm_key(clean_name)}")[:255]
            existing = db.query(WbccCompany).filter(WbccCompany.numeroCompany == numero_company).first()
            if existing:
                id_company = int(existing.idCompany)
            else:
                row = WbccCompany(numeroCompany=numero_company, name=clean_name[:255], category="Copropriété", commentaire="coproprietaire")
                # If table cell contains siret/rcs hints, capture them.
                siret = _extract_siret(nom_or_company)
                if siret and not getattr(row, "numeroSiret", None):
                    # numeroSiret not mapped; keep in commentaire
                    row.commentaire = (row.commentaire or "") + f"\nSIRET: {siret}"
                rcs_city = _extract_rcs_city_from_paren(nom_or_company)
                if rcs_city:
                    row.villeRCS = rcs_city[:255]
                db.add(row)
                db.flush()
                id_company = int(row.idCompany)
            _fill_company_address_if_empty(db, id_company=id_company, address=addr, cp=cp, city=city)
            _ensure_company_immeuble_link(db, id_immeuble=id_immeuble, id_company=id_company, liaison=liaison)
        else:
            p = ExtractedPerson(
                role="COPROPRIETAIRE",
                nom=nom_or_company,
                prenom=prenom,
                civilite=civ,
                source="COPRO_TABLE",
                kind="PERSON",
                excerpt=("Copropriétaire: " + (nom_or_company or ""))[:300],
                confidence=0.65,
            )
            cid, _ = _get_or_create_wbcc_contact(db, person=p, address=addr, cp=cp, city=city)
            _ensure_contact_immeuble_link(db, id_immeuble=id_immeuble, id_contact=int(cid), liaison=liaison)


def _persist_proprietaires_from_text(db, *, id_immeuble: int, pdf_text: str) -> None:
    """
    Fallback: when the owner is not present in the header block, it may appear in the articles.
    We scan the full text for "Propriétaire(s) : ..." and "Nus-propriétaires : ..." occurrences and persist them.
    Supports multiple owners. Nus-propriétaires are treated as owners.
    """
    raw = (pdf_text or "").replace("\r\n", "\n").replace("\r", "\n")
    flat = norm_text(raw)
    seen: set[str] = set()

    # Process regular owners
    for m in _PROPRIO_GLOBAL_RE.finditer(flat):
        val = _truncate_at_stopwords(m.group("val")) or m.group("val")
        val = _clean_line_value(val, max_len=200)
        if not val:
            continue
        k = _norm_key(val)
        if k in seen:
            continue
        seen.add(k)

        kind = _classify_owner_kind(val, flat)
        if kind == "company":
            # Create minimal company and link as proprietaire
            clean_name = _clean_company_name(val) or val
            numero_company = sha256_hex(f"phase3|owner|company|{_norm_key(clean_name)}")[:255]
            existing = db.query(WbccCompany).filter(WbccCompany.numeroCompany == numero_company).first()
            if existing:
                id_company = int(existing.idCompany)
                # backfill RCS if missing
                rcs_ville, rcs_num = _extract_rcs_ville_num(flat)
                if rcs_ville and not getattr(existing, "villeRCS", None):
                    existing.villeRCS = rcs_ville[:255]
                if rcs_num and not getattr(existing, "numeroRCS", None):
                    existing.numeroRCS = rcs_num[:255]
                if not getattr(existing, "auteur", None):
                    m_auth = _CHEZ_PERSON_RE.search(norm_text(flat))
                    if m_auth:
                        civ = norm_text(m_auth.group("civ")).strip()
                        nm = norm_text(m_auth.group("name")).strip()
                        existing.auteur = f"{civ} {nm}".strip()[:255]
                db.flush()
            else:
                row = WbccCompany(
                    numeroCompany=numero_company,
                    name=clean_name[:255],
                    category="Propriétaire (personne morale)",
                    commentaire="proprietaire (article)",
                )
                rcs_ville, rcs_num = _extract_rcs_ville_num(flat)
                if rcs_ville:
                    row.villeRCS = rcs_ville[:255]
                if rcs_num:
                    row.numeroRCS = rcs_num[:255]
                db.add(row)
                db.flush()
                id_company = int(row.idCompany)
            _ensure_company_immeuble_link(
                db,
                id_immeuble=int(id_immeuble),
                id_company=int(id_company),
                liaison=_role_to_ui("proprietaire") or "proprietaire",
            )
        else:
            # Person owner
            civ = None
            name = val
            m_owner = _PROPRIO_PERSON_RE.search(flat)
            if m_owner and _truncate_at_stopwords(m_owner.group("name")):
                civ = norm_text(m_owner.group("civ")).strip()
                name = _truncate_at_stopwords(m_owner.group("name")) or name
            name = _truncate_at_stopwords(name) or name
            prenom, nom = _split_person_name_fr(name)
            if not nom or not _is_plausible_person_name(nom):
                continue
            p = ExtractedPerson(
                role="PROPRIETAIRE",
                nom=nom,
                prenom=prenom,
                civilite=(civ[:20] if civ else None),
                source="PROPRIETAIRE_ARTICLE",
                kind="PERSON",
                excerpt=("Propriétaire: " + name)[:300],
                confidence=0.6,
            )
            cid, _ = _get_or_create_wbcc_contact(db, person=p)
            _ensure_contact_immeuble_link(
                db,
                id_immeuble=int(id_immeuble),
                id_contact=int(cid),
                liaison=_role_to_ui("proprietaire") or "proprietaire",
            )
    
    # Process Nus-propriétaires (treated as owners)
    for m in _NUS_PROPRIETAIRES_RE.finditer(flat):
        val = _truncate_at_stopwords(m.group("val")) or m.group("val")
        val = _clean_line_value(val, max_len=200)
        if not val:
            continue
        k = _norm_key(val)
        if k in seen:
            continue
        seen.add(k)

        kind = _classify_owner_kind(val, flat)
        if kind == "company":
            # Create minimal company and link as proprietaire
            clean_name = _clean_company_name(val) or val
            numero_company = sha256_hex(f"phase3|nus-proprietaire|company|{_norm_key(clean_name)}")[:255]
            existing = db.query(WbccCompany).filter(WbccCompany.numeroCompany == numero_company).first()
            if existing:
                id_company = int(existing.idCompany)
            else:
                row = WbccCompany(
                    numeroCompany=numero_company,
                    name=clean_name[:255],
                    category="Propriétaire (personne morale)",
                    commentaire="nus-proprietaire (article)",
                )
                rcs_ville, rcs_num = _extract_rcs_ville_num(flat)
                if rcs_ville:
                    row.villeRCS = rcs_ville[:255]
                if rcs_num:
                    row.numeroRCS = rcs_num[:255]
                db.add(row)
                db.flush()
                id_company = int(row.idCompany)
            _ensure_company_immeuble_link(
                db,
                id_immeuble=int(id_immeuble),
                id_company=int(id_company),
                liaison=_role_to_ui("proprietaire") or "proprietaire",
            )
        else:
            # Person nus-proprietaire
            civ = None
            name = val
            m_nus_prop = _NUS_PROPRIO_PERSON_RE.search(flat)
            if m_nus_prop and _truncate_at_stopwords(m_nus_prop.group("name")):
                civ = norm_text(m_nus_prop.group("civ")).strip()
                name = _truncate_at_stopwords(m_nus_prop.group("name")) or name
            name = _truncate_at_stopwords(name) or name
            prenom, nom = _split_person_name_fr(name)
            if not nom or not _is_plausible_person_name(nom):
                continue
            p = ExtractedPerson(
                role="PROPRIETAIRE",
                nom=nom,
                prenom=prenom,
                civilite=(civ[:20] if civ else None),
                source="NUS_PROPRIETAIRE_ARTICLE",
                kind="PERSON",
                excerpt=("Nus-propriétaire: " + name)[:300],
                confidence=0.6,
            )
            cid, _ = _get_or_create_wbcc_contact(db, person=p)
            _ensure_contact_immeuble_link(
                db,
                id_immeuble=int(id_immeuble),
                id_contact=int(cid),
                liaison=_role_to_ui("proprietaire") or "proprietaire",
            )

_OCCUPANT_PERSON_RE = re.compile(
    r"\bOccupant(?:s|e|es)?\s*:\s*(?P<name>.+?)(?=(?:\s+(?:ARRETE\b|ARR[ÊE]T[ÉE]\b|PREFECT\b|LE\s+PR[ÉE]FET\b))|\s*$)",
    re.IGNORECASE,
)

# Keywords that often indicate we've left the "name/address" zone and entered boilerplate text.
_STOPWORDS_RE = re.compile(
    r"\b(?:ARRETE|ARR[ÊE]T[ÉE]|PREFECT|PR[ÉE]FET|REPUBLIQUE|LIBERT[ÉE]|EGALIT[ÉE]|FRATERNIT[ÉE]|"
    r"Dossier|Immeuble|Logement|R\S{0,2}f\S{0,2}rences?|Cadast\S{0,6}|Propri\S{0,3}taire|Occupant(?:s|e|es)?|"
    r"Syndicat|Copropri\S{0,6}taires?)\b",
    re.IGNORECASE,
)


def _truncate_at_stopwords(s: str | None) -> str | None:
    if not s:
        return None
    t = norm_text(s).strip()
    if not t:
        return None
    m = _STOPWORDS_RE.search(t)
    if m and m.start() > 0:
        t = t[: m.start()].strip(" :;,-.")
    return t or None


_PERSON_BLACKLIST_PATTERNS = [
    # Termes juridiques / expressions latines
    r"bonus\s+pater\s+familias",
    r"in\s+solidum",
    r"de\s+facto",
    r"prima\s+facie",
    # Descriptions de rôle / qualité (pas un nom)
    r"en\s+qualit[ée]\s+de",
    r"qualit[ée]\s+de\s+syndic",
    r"qualit[ée]\s+de\s+propri[ée]taire",
    r"qualit[ée]\s+de\s+gestionnaire",
    # Adresses / localisations
    r"situ[ée]\s+au",
    r"situ[ée]\s+[àa]\s+",
    r"sis\s+au",
    r"sis\s+[àa]\s+",
    r"domicili[ée]\s+au",
    r"^\d+\s+(rue|avenue|boulevard|bd|impasse|place|chemin|route|all[ée]e|quai)\b",
    # Mentions génériques
    r"^vacant[es]?$",
    r"^inconnu[es]?$",
    r"^ind[ée]termin[ée]$",
    r"^non\s+(identifi[ée]|communiqu[ée]|renseign[ée])",
    r"^n[ée]ant$",
    r"^sans\s+objet$",
    r"^idem$",
    # Termes d'arrêté / signataires
    r"^le\s+(pr[ée]fet|maire|directeur)",
    r"^(monsieur|madame)\s+le\s+(pr[ée]fet|maire|directeur)",
    r"^article\s+\d",
    r"^vu\s+",
    r"^consid[ée]rant",
    r"^arr[êe]t[ée]",
]
_PERSON_BLACKLIST_RE = re.compile(
    "|".join(f"(?:{p})" for p in _PERSON_BLACKLIST_PATTERNS),
    re.IGNORECASE,
)


def _is_plausible_person_name(s: str | None) -> bool:
    t = norm_text(s or "").strip()
    if not t:
        return False
    if len(t) > 80:
        return False
    if _STOPWORDS_RE.search(t):
        return False
    # avoid long digit sequences
    if re.search(r"\d{4,}", t):
        return False
    # Blacklist: termes juridiques, adresses, mentions génériques, etc.
    if _PERSON_BLACKLIST_RE.search(t):
        return False
    # Trop de chiffres → probablement une adresse ou référence
    digit_count = sum(1 for c in t if c.isdigit())
    if digit_count > 3:
        return False
    # Pas assez de lettres
    alpha_count = sum(1 for c in t if c.isalpha())
    if alpha_count < 2:
        return False
    return True


def _normalize_person_name_for_contact(name: str | None) -> str | None:
    """
    Nettoie un nom de personne avant de le stocker en base:
    - coupe avant mots-clefs d'arrêté (_STOPWORDS_RE)
    - coupe avant un code postal à 5 chiffres
    - coupe avant un début d'adresse (rue/avenue/...)
    - coupe au 1er séparateur fort (virgule, point-virgule)
    """
    if not name:
        return None
    n = norm_text(name).strip(" ,;:-.")
    if not n:
        return None

    # 1) couper sur stopwords (ARRETE / PREFET / etc.)
    n = _truncate_at_stopwords(n) or n

    # 2) couper sur mentions typiques d'adresse/boîte postale
    #    ex: "Mairie de Saint-Denis Boîte postale 269 93205 Saint-Denis ..."
    n = re.split(r"\bbo[iî]te\s+postale\b", n, maxsplit=1, flags=re.IGNORECASE)[0].strip(" ,;:-.") or n
    n = re.split(r"\bBP\b", n, maxsplit=1, flags=re.IGNORECASE)[0].strip(" ,;:-.") or n

    # 3) couper sur code postal
    n = re.split(r"\b\d{5}\b", n)[0].strip(" ,;:-.") or n

    # 4) couper sur séparateurs forts (tirets longs, " - ", etc.)
    n = re.split(r"\s[–—-]\s", n)[0].strip(" ,;:-.") or n

    # 5) couper à la première virgule/point-virgule
    for sep in (",", ";"):
        if sep in n:
            n = n.split(sep, 1)[0].strip(" ,;:-.") or n

    # Filtre minimal: éviter de renvoyer des chaînes trop courtes/bruitées
    if len(n) < 2:
        return None
    return n
_CHEZ_PERSON_RE = re.compile(
    # Accept both "M." and "M" and allow mixed-case names.
    r"\bchez\s+(?P<civ>M\.?|M|Mme|Mlle|Monsieur|Madame)\s+"
    r"(?P<name>[A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ'’\-\s]{2,80}?)"
    r"(?=\s+(?:au|a)\b|,|;|:|\(|$)",
    re.IGNORECASE,
)
_OCCUPANTS_COUPLE_RE = re.compile(
    r"\b(Madame|Mme)\s+et\s+(Monsieur|M\.?|Mr)\s+(?P<nom>[A-ZÀ-ÖØ-Ý][A-ZÀ-ÖØ-Ý'’\-]{2,80})",
    re.IGNORECASE,
)
_OCCUPANT_ENTRY_RE = re.compile(
    r"\b(?P<civ>M\.?|M|Mr|Monsieur|Mme|Madame|Mlle)\s+"
    # OCR can introduce replacement chars; accept any non-comma chunk as the "name" part.
    r"(?P<name>[^,]{2,120}?)"
    r"(?=(?:,|\s+et\s+(?:Monsieur|Madame|Mme|Mlle|M\.?|M|Mr)\b|$))",
    re.IGNORECASE,
)


def _split_person_name(full: str) -> tuple[str | None, str]:
    """
    Best-effort split "Prenom NOM" -> (Prenom, NOM).
    If unclear, returns (None, full).
    """
    n = norm_text(full or "").strip()
    if not n:
        return None, ""
    parts = n.split()
    if len(parts) >= 2:
        # heuristic: last token is surname when ALLCAPS or contains hyphen/apostrophe
        last = parts[-1]
        first = " ".join(parts[:-1]).strip()
        if last.isupper() or any(ch in last for ch in "-'’"):
            return (first or None), last
    return None, n


def _split_person_name_fr(full: str) -> tuple[str | None, str]:
    """
    Better split for French admin docs:
    - "ZERBOUT Aziz" -> (Aziz, ZERBOUT)
    - "EL MEKAWY Ahmed" -> (Ahmed, "EL MEKAWY")
    Fallback to _split_person_name.
    """
    n = norm_text(full or "").strip()
    if not n:
        return None, ""
    parts = n.split()
    if len(parts) >= 2:
        # If everything is ALL CAPS, typical admin tables are "NOM PRENOM1 PRENOM2..."
        if all(p.isupper() for p in parts if p.isalpha() or any(ch.isalpha() for ch in p)):
            nom = parts[0]
            prenom = " ".join(parts[1:]).strip() or None
            return prenom, nom
        last = parts[-1]
        # If last token is not ALLCAPS, treat it as prenom and everything before as nom.
        if not last.isupper():
            prenom = last
            nom = " ".join(parts[:-1]).strip()
            return (prenom or None), (nom or n)
    return _split_person_name(n)


def _looks_like_company_name(name: str) -> bool:
    if not name:
        return False
    n = _norm_key(name)
    return bool(
        re.search(r"\b(sci|sarl|sas|sasu|eurl|sa|snc|sc|scp|selarl|selas)\b", n)
        or n.startswith(("sci ", "sarl ", "sas ", "sasu ", "eurl ", "sa ", "snc "))
        or (
            any(k in n for k in ("societe", "société", "association", "udaf", "cabinet", "service", "confederation", "confédération"))
            and not _starts_with_civility(n)
            and len(n) >= 12
        )
    )


_CIVILITY_RE = re.compile(r"^\s*(m\.?|mr|mme|mlle|monsieur|madame)\b", re.IGNORECASE)
_COMPANY_MARKERS_RE = re.compile(r"\b(rcs|siret|siren|rna)\b", re.IGNORECASE)
_BIG_NUMBER_RE = re.compile(r"\b\d[\d\s]{7,}\b")
_SIRET_RE = re.compile(r"\bSIRET\b\s*[:\-]?\s*([0-9][0-9\s]{9,20})", re.IGNORECASE)
_RCS_PAREN_RE = re.compile(r"\bR\.?\s*C\.?\s*S\.?\s*[:\-]?\s*([A-Za-zÀ-ÖØ-öø-ÿ'’\-\s]{2,40})", re.IGNORECASE)


def _starts_with_civility(s: str | None) -> bool:
    return bool(_CIVILITY_RE.search(norm_text(s or "")))


def _looks_like_company_context(ctx: str | None) -> bool:
    t = norm_text(ctx or "")
    tl = t.lower()
    # We require an actual identifier number to avoid false positives like "R.C.S. Pontoise" alone.
    has_big_num = bool(_BIG_NUMBER_RE.search(t))
    if "rcs" in tl and has_big_num:
        return True
    if ("siret" in tl or "siren" in tl) and has_big_num:
        return True
    return False


def _classify_owner_kind(owner_raw: str | None, ctx: str | None) -> str:
    """
    Heuristic:
    - PERSON if starts with civilité (Monsieur/Madame/Mme/M.)
    - COMPANY if legal form (SCI/SAS/...) OR company markers in context WITH a number (RCS/SIRET/SIREN)
    - otherwise PERSON (default)
    """
    o = (owner_raw or "").strip()
    # Strong rule: civilité => person (even if the document contains RCS somewhere else)
    if _starts_with_civility(o):
        return "person"
    if _looks_like_company_name(o):
        return "company"
    if _looks_like_company_context(ctx):
        return "company"
    return "person"


def _strip_civility_prefix(s: str | None) -> str | None:
    """Remove leading civilité if present (safety for misclassified cases)."""
    if not s:
        return None
    t = norm_text(s).strip()
    t = re.sub(r"^\s*(m\.?|mr|mme|mlle|monsieur|madame)\s+", "", t, flags=re.IGNORECASE).strip()
    return t or None


def _clean_company_name(s: str | None) -> str | None:
    """
    Normalize company name and avoid polluting it with civility / address fragments.
    """
    if not s:
        return None
    t = norm_text(s).strip(" :;,-.")
    # safety: if it starts with civility, it's likely a person, not a company name
    t = _strip_civility_prefix(t) or t
    # remove trailing address start if OCR appended it
    ms = _STREET_START_RE.search(t)
    if ms:
        t = t[: ms.start()].strip(" :;,-.")
    # cut very long parentheses blocks (often contain siret/rcs/address)
    if "(" in t and len(t) > 60:
        t = t.split("(")[0].strip(" :;,-.") or t
    return t[:255] if t else None


def _extract_siret(s: str | None) -> str | None:
    m = _SIRET_RE.search(norm_text(s or ""))
    if not m:
        return None
    num = re.sub(r"\s+", "", m.group(1))
    return num[:255] if num else None


def _extract_rcs_city_from_paren(s: str | None) -> str | None:
    m = _RCS_PAREN_RE.search(norm_text(s or ""))
    if not m:
        return None
    return _clean_line_value(m.group(1), max_len=80)


def _company_liaison_label(ai_role: str | None) -> str:
    """
    Libellé métier pour wbccgroup_company_immeuble.liaison (et catégorie société),
    à partir du rôle renvoyé par l'IA ou du texte (syndic, bailleur…).
    """
    if not ai_role:
        return "Société"
    r = (ai_role or "").strip().lower()
    if "syndic" in r and "copro" not in r:
        return "Syndic"
    if "bailleur" in r or "office public" in r or "oph" in r:
        return "Bailleur social"
    if "mairie" in r or "commune" in r or "municipal" in r:
        return "Mairie"
    if "préfecture" in r or "prefecture" in r or "préfet" in r or "prefet" in r:
        return "Préfecture"
    if "copro" in r or "syndicat" in r:
        return "Représentant copropriété"
    if "gestion" in r:
        return "Gestionnaire"
    if "architect" in r:
        return "Architecte / bureau d'études"
    if "entreprise" in r or "travaux" in r:
        return "Entreprise de travaux"
    return (ai_role or "").strip()[:255] or "Société"


def _role_to_ui(role: str | None) -> str | None:
    """
    Normalise les rôles/liaisons en minuscules pour l'UI.
    Exemples: PROPRIETAIRE -> proprietaire, OCCUPANT -> occupant, SYNDICAT_COPROPRIETAIRES -> coproprietaire
    """
    if not role:
        return None
    r = _norm_key(role)
    if "copro" in r or "syndicat" in r:
        return "coproprietaire"
    if "propri" in r or "bailleur" in r:
        return "proprietaire"
    if "occup" in r:
        return "occupant"
    if "locat" in r:
        return "locataire"
    if "syndic" in r:
        return "syndic"
    if "agence" in r or "immobili" in r:
        return "agence"
    if "gestion" in r:
        return "gestionnaire"
    # fallback: keep a short lowercase token
    return r[:255]


def _extract_people_from_immeuble_context(imm: "ExtractedImmeuble") -> list["ExtractedPerson"]:
    """
    Turn extracted immeuble context into Contacts:
    - Occupants: "Madame et Monsieur RADAWAN..." -> 2 contacts
    - Siege person: "chez M. NOUVIAN ..." -> contact linked to owner company
    """
    out: list[ExtractedPerson] = []
    excerpt = (imm.excerpt or "")[:300]

    occ = imm.occupants or ""
    if occ:
        occ = _truncate_at_stopwords(occ) or occ
        # Multi-occupants list: "Monsieur X, Madame Y, ... et Monsieur Z"
        entries: list[tuple[str | None, str]] = []
        for m0 in _OCCUPANT_ENTRY_RE.finditer(occ):
            civ = norm_text(m0.group("civ")).strip()
            nm = norm_text(m0.group("name")).strip(" :;,-.")
            # Stop at conjunctions / separators commonly following the name
            nm = re.split(r"\s+(?:et|,)\s+", nm, maxsplit=1, flags=re.IGNORECASE)[0].strip()
            if nm:
                entries.append((civ, nm))
        if entries:
            # Dedup while keeping order
            seen = set()
            for civ, nm in entries[:10]:
                key = (_norm_key(civ or ""), _norm_key(nm))
                if key in seen:
                    continue
                seen.add(key)
                prenom, nom = _split_person_name_fr(nm)
                if nom and _is_plausible_person_name(nom):
                    out.append(
                        ExtractedPerson(
                            role="OCCUPANT",
                            prenom=prenom,
                            nom=nom,
                            civilite=(civ[:20] if civ else None),
                            source="OCCUPANTS",
                            kind="PERSON",
                            excerpt=("Occupants: " + norm_text(occ))[:300],
                            confidence=0.7,
                        )
                    )
            # if we successfully parsed a list, we can skip the simpler heuristics below
            if out:
                return out

        m = _OCCUPANTS_COUPLE_RE.search(occ)
        if m:
            nom = norm_text(m.group("nom")).strip()
            out.append(
                ExtractedPerson(
                    role="OCCUPANT",
                    prenom=None,
                    nom=nom,
                    civilite="Madame",
                    source="OCCUPANTS",
                    kind="PERSON",
                    excerpt=("Occupants: " + norm_text(occ))[:300],
                    confidence=0.7,
                )
            )
            out.append(
                ExtractedPerson(
                    role="OCCUPANT",
                    prenom=None,
                    nom=nom,
                    civilite="Monsieur",
                    source="OCCUPANTS",
                    kind="PERSON",
                    excerpt=("Occupants: " + norm_text(occ))[:300],
                    confidence=0.7,
                )
            )
        else:
            # Single occupant: imm.occupants is often already just the name (without the "Occupant:" label).
            name = norm_text(occ).strip(" :;,-.")
            # If the label is still present, strip it.
            m1 = _OCCUPANT_PERSON_RE.search(name)
            if m1:
                name = norm_text(m1.group("name")).strip(" :;,-.")
            name = _truncate_at_stopwords(name) or name
            prenom, nom = _split_person_name_fr(name)
            if nom and _is_plausible_person_name(nom):
                out.append(
                    ExtractedPerson(
                        role="OCCUPANT",
                        prenom=prenom,
                        nom=nom,
                        civilite=None,
                        source="OCCUPANT",
                        kind="PERSON",
                        excerpt=("Occupant: " + norm_text(occ))[:300],
                        confidence=0.68,
                    )
                )

    # Owner person (when owner isn't a company): "Propriétaire : Monsieur ZERBOUT Aziz"
    # Also extract Nus-propriétaires (treated as owners)
    ctx = norm_text((imm.excerpt or "")[:2000])
    if ctx:
        m_owner = _PROPRIO_PERSON_RE.search(ctx)
        if m_owner:
            civ = norm_text(m_owner.group("civ")).strip()
            name = norm_text(m_owner.group("name")).strip()
            if name and not _looks_like_company_name(name):
                name = _truncate_at_stopwords(name) or name
                prenom, nom = _split_person_name_fr(name)
                if nom and _is_plausible_person_name(nom):
                    out.append(
                        ExtractedPerson(
                            role="PROPRIETAIRE",
                            prenom=prenom,
                            nom=nom,
                            civilite=(civ[:20] if civ else None),
                            source="PROPRIETAIRE",
                            kind="PERSON",
                            excerpt=("Propriétaire: " + name)[:300],
                            confidence=0.72,
                        )
                    )
        
        # Extract Nus-propriétaires (treated as owners)
        # First try to extract from the full context (may contain multiple nus-propriétaires)
        nus_prop_text = None
        m_nus_prop_block = _NUS_PROPRIETAIRES_RE.search(ctx)
        if m_nus_prop_block:
            nus_prop_text = norm_text(m_nus_prop_block.group("val")).strip()
            # Extract multiple persons from the nus-propriétaires block
            entries: list[tuple[str | None, str]] = []
            for m0 in _OCCUPANT_ENTRY_RE.finditer(nus_prop_text):
                civ = norm_text(m0.group("civ")).strip()
                nm = norm_text(m0.group("name")).strip(" :;,-.")
                nm = re.split(r"\s+(?:et|,)\s+", nm, maxsplit=1, flags=re.IGNORECASE)[0].strip()
                if nm:
                    entries.append((civ, nm))
            if entries:
                # Dedup while keeping order
                seen = set()
                for civ, nm in entries[:10]:
                    key = (_norm_key(civ or ""), _norm_key(nm))
                    if key in seen:
                        continue
                    seen.add(key)
                    prenom, nom = _split_person_name_fr(nm)
                    if nom and _is_plausible_person_name(nom):
                        out.append(
                            ExtractedPerson(
                                role="PROPRIETAIRE",
                                prenom=prenom,
                                nom=nom,
                                civilite=(civ[:20] if civ else None),
                                source="NUS_PROPRIETAIRE",
                                kind="PERSON",
                                excerpt=("Nus-propriétaire: " + norm_text(nus_prop_text))[:300],
                                confidence=0.72,
                            )
                        )
        # Fallback: single nus-proprietaire pattern
        if not nus_prop_text:
            m_nus_prop = _NUS_PROPRIO_PERSON_RE.search(ctx)
            if m_nus_prop:
                civ = norm_text(m_nus_prop.group("civ")).strip()
                name = norm_text(m_nus_prop.group("name")).strip()
                if name and not _looks_like_company_name(name):
                    name = _truncate_at_stopwords(name) or name
                    prenom, nom = _split_person_name_fr(name)
                    if nom and _is_plausible_person_name(nom):
                        out.append(
                            ExtractedPerson(
                                role="PROPRIETAIRE",
                                prenom=prenom,
                                nom=nom,
                                civilite=(civ[:20] if civ else None),
                                source="NUS_PROPRIETAIRE",
                                kind="PERSON",
                                excerpt=("Nus-propriétaire: " + name)[:300],
                                confidence=0.72,
                            )
                        )
        
        # Extract Usufruitier (treated as occupant)
        # First try to extract from the full context
        usuf_text = None
        m_usuf_block = _USUFRUITIER_RE.search(ctx)
        if m_usuf_block:
            usuf_text = norm_text(m_usuf_block.group("val")).strip()
            # Extract multiple persons from the usufruitier block (if multiple)
            entries: list[tuple[str | None, str]] = []
            for m0 in _OCCUPANT_ENTRY_RE.finditer(usuf_text):
                civ = norm_text(m0.group("civ")).strip()
                nm = norm_text(m0.group("name")).strip(" :;,-.")
                nm = re.split(r"\s+(?:et|,)\s+", nm, maxsplit=1, flags=re.IGNORECASE)[0].strip()
                if nm:
                    entries.append((civ, nm))
            if entries:
                # Dedup while keeping order
                seen = set()
                for civ, nm in entries[:10]:
                    key = (_norm_key(civ or ""), _norm_key(nm))
                    if key in seen:
                        continue
                    seen.add(key)
                    prenom, nom = _split_person_name_fr(nm)
                    if nom and _is_plausible_person_name(nom):
                        out.append(
                            ExtractedPerson(
                                role="OCCUPANT",
                                prenom=prenom,
                                nom=nom,
                                civilite=(civ[:20] if civ else None),
                                source="USUFRUITIER",
                                kind="PERSON",
                                excerpt=("Usufruitier: " + norm_text(usuf_text))[:300],
                                confidence=0.72,
                            )
                        )
        # Fallback: single usufruitier pattern
        if not usuf_text:
            m_usuf = _USUFRUITIER_PERSON_RE.search(ctx)
            if m_usuf:
                civ = norm_text(m_usuf.group("civ")).strip()
                name = norm_text(m_usuf.group("name")).strip()
                if name and not _looks_like_company_name(name):
                    name = _truncate_at_stopwords(name) or name
                    prenom, nom = _split_person_name_fr(name)
                    if nom and _is_plausible_person_name(nom):
                        out.append(
                            ExtractedPerson(
                                role="OCCUPANT",
                                prenom=prenom,
                                nom=nom,
                                civilite=(civ[:20] if civ else None),
                                source="USUFRUITIER",
                                kind="PERSON",
                                excerpt=("Usufruitier: " + name)[:300],
                                confidence=0.72,
                            )
                        )

        # The "chez M./Mme ..." part is often present for company seat contact person.
        m2 = _CHEZ_PERSON_RE.search(ctx)
        if m2:
            civ = norm_text(m2.group("civ")).strip()
            name = norm_text(m2.group("name")).strip()
            prenom, nom = _split_person_name_fr(name)
            if nom:
                out.append(
                    ExtractedPerson(
                        role="PROPRIETAIRE",
                        prenom=prenom,
                        nom=nom,
                        civilite=(civ[:20] if civ else None),
                        source="CHEZ",
                        kind="PERSON",
                        excerpt=("Siège: " + ctx)[:300],
                        confidence=0.65,
                    )
                )

    return out

# Adresse (heuristique): numéro + type de voie + nom
# Important: garder le pattern ASCII-only pour éviter les problèmes d'encodage Windows.
_ADDR_RE = re.compile(
    r"\b(\d{1,4}\s*(?:bis|ter|quater)?\s*[,.-]?\s+"
    r"(?:rue|avenue|av\.?|boulevard|bd\.?|chemin|impasse|place|allee|quai|route|"
    r"residence|lotissement|cite|cité)\s+"
    r"[\w'’\-\s]{3,140})",
    re.IGNORECASE,
)
# Pattern spécifique pour "Immeuble sis : ADRESSE"
_IMMEUBLE_SIS_RE = re.compile(
    r"\bImmeuble\s+sis\s*:\s*([^\n\r]{5,200}?)(?=\s+(?:Logement|R[ée]f[ée]rences|Cadastr|Propri[ée]taire|Occupant|ARRETE|$))",
    re.IGNORECASE,
)
# Pattern pour "Bâtiment X de l'immeuble sis ADRESSE"
_BATIMENT_IMMEUBLE_SIS_RE = re.compile(
    r"\b(?:B[âa]timent|Batiment|B[âa]t\.?|Local|Habitat)\s+([A-Z0-9][^\n\r]{0,50}?)\s+de\s+l['']?immeuble\s+sis\s+([^\n\r]{5,200}?)(?=\s+(?:Logement|R[ée]f[ée]rences|Cadastr|Propri[ée]taire|Occupant|ARRETE|$))",
    re.IGNORECASE,
)

_ROLE_PATTERNS: list[tuple[str, re.Pattern[str]]] = [
    ("OCCUPANT", re.compile(r"\b(?:occup[ée]?\s+par|occupant(?:s)?|occupante(?:s)?)\b[:\s-]*", re.IGNORECASE)),
    ("LOCATAIRE", re.compile(r"\b(?:locataire(?:s)?)\b[:\s-]*", re.IGNORECASE)),
    ("PROPRIETAIRE", re.compile(r"\b(?:propri[ée]taire(?:s)?|bailleur)\b[:\s-]*", re.IGNORECASE)),
    ("SYNDIC", re.compile(r"\b(?:syndic|cabinet)\b[:\s-]*", re.IGNORECASE)),
    ("GESTIONNAIRE", re.compile(r"\b(?:gestionnaire)\b[:\s-]*", re.IGNORECASE)),
]

# Nom personne / entité après un rôle (simple, robuste)
_NAME_AFTER_ROLE_RE = re.compile(
    r"(?P<name>(?:M\\.?|Mme|Mlle|Monsieur|Madame)\\s+[A-ZÀ-ÖØ-Ý][A-ZÀ-ÖØ-Ý'’\\-\\s]{2,80}"
    r"|SCI\\s+[A-Z0-9'’\\-\\s]{2,80}"
    r"|SAS\\s+[A-Z0-9'’\\-\\s]{2,80}"
    r"|SARL\\s+[A-Z0-9'’\\-\\s]{2,80}"
    r"|CABINET\\s+[A-Z0-9'’\\-\\s]{2,80})",
    re.IGNORECASE,
)


def _norm_key(s: str) -> str:
    return re.sub(r"\s+", " ", (s or "").strip().lower())


# Abbréviations françaises pour la normalisation des adresses
_ADDR_ABBR: dict[str, str] = {
    "bd": "boulevard", "bld": "boulevard", "blvd": "boulevard",
    "av": "avenue", "ave": "avenue",
    "pl": "place",
    "st": "saint", "ste": "sainte",
    "imp": "impasse",
    "res": "residence", "rés": "résidence",
    "cit": "cite", "cité": "cite",
    "lot": "lotissement",
    "r": "rue",  # seulement si token isolé
    "all": "allee", "allée": "allee", "allee": "allee",
    "sq": "square",
    "pas": "passage",
    "ham": "hameau",
    "dom": "domaine",
    "clos": "clos",
    "che": "chemin", "ch": "chemin",
}

_ADDR_NORMALIZE_RE = re.compile(r"[^\w\s]", re.UNICODE)
_ACCENT_MAP = str.maketrans(
    "àâäéèêëîïôöùûüÿçæœÀÂÄÉÈÊËÎÏÔÖÙÛÜŸÇÆŒ",
    "aaaeeeeiioouuuycaoAAAEEEEIIOOUUUYCAO",
)


def _addr_tokens(addr: str) -> frozenset[str]:
    """
    Normalise une adresse en un ensemble de tokens pour comparaison fuzzy.
    - Minuscules, sans accents, sans ponctuation
    - Développe les abréviations courantes
    - Ignore les tokens très courts (1 char) et les nombres de 1-2 chiffres isolés
    """
    s = (addr or "").lower().translate(_ACCENT_MAP)
    s = _ADDR_NORMALIZE_RE.sub(" ", s)
    tokens = s.split()
    out: list[str] = []
    for t in tokens:
        t2 = _ADDR_ABBR.get(t, t)
        if len(t2) <= 1:
            continue
        # skip "bis", "ter", "a", "b" (small disambiguators kept though)
        out.append(t2)
    return frozenset(out)


def _addr_similarity(a: str | None, b: str | None) -> float:
    """Jaccard similarity entre les tokens de deux adresses (0.0 – 1.0)."""
    if not a or not b:
        return 0.0
    ta = _addr_tokens(a)
    tb = _addr_tokens(b)
    if not ta or not tb:
        return 0.0
    inter = len(ta & tb)
    union = len(ta | tb)
    return inter / union if union else 0.0


def _dept_from_cp(cp: str | None) -> str | None:
    if not cp or len(cp) != 5 or not cp.isdigit():
        return None
    # 2A/2B non gérés ici (rare dans ce corpus)
    if cp.startswith("00"):
        return None
    return cp[:2]

def _is_valid_fr_postal_code(cp: str | None) -> bool:
    """
    Évite de prendre des numéros de référence comme CP (ex: 00768 / 00960).
    Règle simple: 5 chiffres, pas de 00xxx, et dept plausible (01-95, 97x, 98x, 20xxx).
    """
    if not cp or not cp.isdigit() or len(cp) != 5:
        return False
    if cp.startswith("00"):
        return False
    d2 = int(cp[:2])
    if 1 <= d2 <= 95:
        return True
    if cp.startswith("97") or cp.startswith("98"):
        return True
    if cp.startswith("20"):
        return True
    return False


def _clean_city(city: str | None) -> str | None:
    if not city:
        return None
    c = norm_text(city)
    c = re.sub(r"^(?:à|a)\s+", "", c, flags=re.IGNORECASE).strip()
    c = re.sub(r"\bcedex\b.*", "", c, flags=re.IGNORECASE).strip(" ,.;:-")
    cl = c.lower()
    if any(bad in cl for bad in ("immeuble", "sis", "article", "habitation", "logem")):
        return None
    # Éviter de capturer un bout d'adresse ("rue ...") comme ville.
    if any(
        bad in cl
        for bad in (
            "rue",
            "avenue",
            "boulevard",
            "bd",
            "chemin",
            "impasse",
            "place",
            "allee",
            "quai",
            "route",
            "residence",
            "lotissement",
            "cite",
        )
    ):
        return None
    if len(c) < 2:
        return None
    return c[:64]


def _extract_cp_city(ln: str, *, start_at: int = 0) -> tuple[str | None, str | None]:
    """
    Extrait un couple (cp, ville) fiable depuis une ligne.
    Supporte:
      - '93200 SAINT-DENIS'
      - 'SAINT-DENIS (93200)'
      - 'à SAINT-DENIS (93200)'
    """
    s = ln[start_at:] if start_at > 0 else ln

    candidates: list[tuple[str, str]] = []
    # 1) forme la plus fiable: "à VILLE (CP)"
    for m in _A_CITY_CP_PAREN_RE.finditer(s):
        candidates.append((m.group("cp"), m.group("city")))
    for m in _CP_CITY_RE.finditer(s):
        cp = m.group("cp")
        city = m.group("city")
        candidates.append((cp, city))
    # 3) fallback: dernière occurrence "... VILLE (CP)" (prend la ville la plus proche de la parenthèse)
    m_last = None
    for m in _CITY_BEFORE_PAREN_RE.finditer(s):
        m_last = m
    if m_last:
        candidates.append((m_last.group("cp"), m_last.group("city")))

    for cp, city in candidates:
        if not _is_valid_fr_postal_code(cp):
            continue
        city2 = _clean_city(city)
        if not city2:
            continue
        return cp, city2

    return None, None


def _extract_last_cp_city(s: str) -> tuple[str | None, str | None]:
    """
    Same as _extract_cp_city but returns the last valid occurrence in the string.
    Useful to pick the siege address (often after the immeuble address).
    """
    text = norm_text(s or "")
    candidates: list[tuple[str, str]] = []
    for m in _CP_CITY_RE.finditer(text):
        candidates.append((m.group("cp"), m.group("city")))
    for m in _CITY_BEFORE_PAREN_RE.finditer(text):
        candidates.append((m.group("cp"), m.group("city")))
    for m in _A_CITY_CP_PAREN_RE.finditer(text):
        candidates.append((m.group("cp"), m.group("city")))
    # walk backwards
    for cp, city in reversed(candidates):
        if not _is_valid_fr_postal_code(cp):
            continue
        city2 = _clean_city(city)
        if not city2:
            continue
        return cp, city2
    return None, None


def _extract_rcs_ville_num(s: str) -> tuple[str | None, str | None]:
    m = _RCS_VILLE_NUM_RE.search(norm_text(s or ""))
    if not m:
        return None, None
    ville = _clean_line_value(m.group("ville"), max_len=80)
    num = _clean_line_value(m.group("num"), max_len=50)
    if num:
        num = num.replace(" ", "")
    return ville, num


def _extract_type_autorite(text: str) -> str | None:
    """
    Extrait le type d'autorité: PREFECTORAL ou MUNICIPAL
    """
    t = norm_text(text or "")
    # Chercher explicitement "ARRETE PREFECTORAL"
    if _ARRETE_PREFECTORAL_RE.search(t):
        return "PREFECTORAL"
    # Chercher "ARRETE MUNICIPAL" ou "ARRETE D'URGENCE DE MISE EN SECURITE" (municipal)
    if _ARRETE_MUNICIPAL_RE.search(t):
        return "MUNICIPAL"
    # Fallback: détecter par la présence de "Préfet de ..." (plus spécifique que juste "Préfet")
    if _PREFET_DE_RE.search(t):
        return "PREFECTORAL"
    # Fallback: détecter par la présence de "Maire de ..." ou "Mairie de ..."
    if _MAIRE_DE_RE.search(t) or _MAIRIE_DE_RE.search(t):
        return "MUNICIPAL"
    return None


def _extract_autorite_emettrice(text: str) -> str | None:
    """
    Extrait l'autorité émettrice: "Préfet de la Seine-Saint-Denis" ou "Maire de Saint-Denis"
    """
    t = norm_text(text or "")
    # Chercher "Préfet de ..."
    m = _PREFET_DE_RE.search(t)
    if m:
        dept = _clean_line_value(m.group(1), max_len=100)
        if dept:
            return f"Préfet de {dept}"
    # Chercher "Maire de ..." ou "Le Maire de la Ville de ..."
    m = _MAIRE_DE_RE.search(t)
    if m:
        ville = _clean_line_value(m.group(1), max_len=100)
        if ville:
            return f"Maire de {ville}"
    # Chercher "Mairie de ..."
    m = _MAIRIE_DE_RE.search(t)
    if m:
        ville = _clean_line_value(m.group(1), max_len=100)
        if ville:
            return f"Mairie de {ville}"
    return None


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
    Charge le dictionnaire des départements depuis le fichier JSON.
    Utilise lru_cache pour ne charger qu'une seule fois.
    """
    json_path = Path(__file__).parent / "departements.json"
    with open(json_path, "r", encoding="utf-8") as f:
        return json.load(f)


def _dept_name_from_code(dept_code: str | None) -> str | None:
    """
    Convertit un code département en nom de département.
    """
    if not dept_code:
        return None
    dept_names = _load_departements()
    return dept_names.get(dept_code, None)


def _departements_for_region(region: str | None) -> list[str]:
    """
    Retourne la liste des noms de départements pour une région donnée.
    La comparaison est faite sur une version normalisée (accent/majuscules).
    """
    if not region:
        return []
    target = norm_text(region)
    for key, deps in _REGION_DEPARTEMENTS.items():
        if target == key or target in key:
            return deps
    return []


def _extract_departement_from_arrete(text: str, code_insee: str | None = None) -> str | None:
    """
    Extrait le département depuis le texte de l'arrêté.
    Priorité: 1) code_insee du portail, 2) "Préfet de la SEINE-SAINT-DENIS", 3) code postal
    """
    # Priorité 1: utiliser le code_insee du portail si disponible
    if code_insee:
        dept_code = _dept_from_code_insee(code_insee)
        if dept_code:
            dept_name = _dept_name_from_code(dept_code)
            if dept_name:
                return dept_name
    
    t = norm_text(text or "")
    # Priorité 2: chercher "Préfet de la SEINE-SAINT-DENIS"
    m = _DEPARTEMENT_FROM_PREFET_RE.search(t)
    if m:
        dept = _clean_line_value(m.group(1), max_len=100)
        if dept:
            # Normaliser: "SEINE-SAINT-DENIS" -> "Seine-Saint-Denis"
            # Gérer les cas spéciaux comme "LA SEINE-SAINT-DENIS" -> "Seine-Saint-Denis"
            dept = dept.replace("La ", "").replace("LA ", "").replace("la ", "").strip()
            dept = dept.title()
            return dept
    # Priorité 3: fallback depuis le code postal
    cps_found: list[str] = []
    for m in _CP_RE.finditer(t):
        cp = m.group(1)
        if _is_valid_fr_postal_code(cp):
            cps_found.append(cp)
    
    if cps_found:
        cp = cps_found[0]
        dept_code = _dept_from_cp(cp)
        if dept_code:
            dept_name = _dept_name_from_code(dept_code)
            if dept_name:
                return dept_name
    return None


def _extract_commune_from_arrete(text: str, commune_nom: str | None = None) -> str | None:
    """
    Extrait la commune depuis le texte de l'arrêté.
    Priorité: 1) commune_nom du portail, 2) "Maire de SAINT-DENIS", 3) code postal/ville
    """
    # Priorité 1: utiliser le nom de commune du portail si disponible
    if commune_nom:
        return commune_nom.title()
    
    t = norm_text(text or "")
    # Priorité 2: chercher "Maire de SAINT-DENIS" ou "Mairie de SAINT-DENIS"
    m = _MAIRE_DE_RE.search(t) or _MAIRIE_DE_RE.search(t)
    if m:
        ville = _clean_line_value(m.group(1), max_len=100)
        if ville:
            # Normaliser: "SAINT-DENIS" -> "Saint-Denis"
            # Gérer "LA VILLE DE SAINT-DENIS" -> "Saint-Denis"
            ville = ville.replace("La Ville De ", "").replace("LA VILLE DE ", "").replace("la ville de ", "").strip()
            ville = ville.title()
            return ville
    # Priorité 3: fallback depuis les adresses d'immeubles trouvées
    cp, city = _extract_cp_city(t)
    if city:
        return city.title()
    # Dernier fallback: chercher toutes les villes avec code postal
    for m in _CP_CITY_RE.finditer(t):
        city = m.group("city")
        if city:
            city_clean = _clean_city(city)
            if city_clean:
                return city_clean.title()
    return None


@dataclass(frozen=True)
class ExtractedImmeuble:
    adresse: str
    code_postal: str | None
    commune: str | None
    departement: str | None
    ref_cad: str | None
    dossier: str | None
    proprietaire: str | None
    rcs: str | None
    siege: str | None
    occupants: str | None
    logement: str | None
    type_batiment: str | None
    excerpt: str
    confidence: float
    # Numéros de lots de copropriété extraits (ex: ("80",) ou ("12", "13", "45"))
    lots_num: tuple[str, ...] = ()


def _clean_line_value(s: str | None, *, max_len: int = 255) -> str | None:
    if not s:
        return None
    v = norm_text(s).strip(" :;,-.")
    if not v:
        return None
    if len(v) > max_len:
        v = v[:max_len].rsplit(" ", 1)[0].strip(" :;,-.")
    return v or None


@dataclass(frozen=True)
class ExtractedPerson:
    role: str
    nom: str
    prenom: str | None
    civilite: str | None
    source: str | None
    kind: str
    excerpt: str
    confidence: float
    tel: str | None = None
    email: str | None = None


def _pick_primary_immeuble(imms: list[ExtractedImmeuble]) -> list[ExtractedImmeuble]:
    """
    Règle métier: un arrêté cible un immeuble principal.
    Quand plusieurs candidats existent, garder le plus fiable/complet.
    """
    if len(imms) <= 1:
        return imms

    def _score(i: ExtractedImmeuble) -> float:
        score = float(i.confidence)
        if (i.code_postal or "").strip():
            score += 0.08
        if (i.commune or "").strip():
            score += 0.08
        if (i.ref_cad or "").strip():
            score += 0.05
        # A adresse plus détaillée est en général plus exploitable pour le matching BAN/DB.
        score += min(len((i.adresse or "").strip()), 120) / 1000.0
        return score

    best = max(imms, key=_score)
    return [best]


def _extract_immeubles(text: str) -> list[ExtractedImmeuble]:
    # IMPORTANT: preserve line boundaries (some extractions rely on newlines).
    raw = (text or "").replace("\r\n", "\n").replace("\r", "\n")
    raw_lines = raw.split("\n")
    lines = []
    for ln in raw_lines:
        n = norm_text(ln).strip()
        if n:
            lines.append(n)
    out: list[ExtractedImmeuble] = []

    def _first_match_group(pat: re.Pattern[str], s: str) -> str | None:
        m = pat.search(s)
        return (m.group(1).strip() if m else None)

    # D'abord, chercher le pattern explicite "Immeuble sis : ADRESSE" qui est très fiable
    for m_imm_sis in _IMMEUBLE_SIS_RE.finditer(raw):
        # Trouver la ligne correspondante
        line_start = raw[:m_imm_sis.start()].count("\n")
        win_lines = lines[max(0, line_start - 2) : min(len(lines), line_start + 10)]
        win_raw = "\n".join(win_lines)
        win_flat = " ".join(win_lines)
        
        adresse_full = m_imm_sis.group(1).strip()
        # Extraire l'adresse proprement (sans la ville/CP à la fin)
        adresse = re.split(r"\s+(?:à|a|\uFFFD|\u00C3)\s+", adresse_full, maxsplit=1, flags=re.IGNORECASE)[0]
        # Couper au code postal entre parenthèses si présent
        if "(" in adresse:
            paren_match = re.search(r"\((\d{5})\)", adresse)
            if paren_match:
                adresse = adresse[:adresse.find("(")].strip(" ,.;:-")
            else:
                adresse = adresse.strip(" ,.;:-")
        else:
            adresse = adresse.strip(" ,.;:-")
        
        if not adresse or len(adresse) < 5:
            continue
        
        # Extraire CP et ville depuis la fenêtre
        cp, commune = _extract_cp_city(win_flat)
        if not cp:
            # Essayer depuis adresse_full
            cp, commune = _extract_cp_city(adresse_full)
        
        # Extraire les autres champs
        dossier = _clean_line_value(_first_match_group(_DOSSIER_RE, win_flat), max_len=40)
        ref_cad = _clean_line_value(_first_match_group(_REF_CAD_RE, win_flat) or _first_match_group(_REF_SIMPLE_RE, win_flat), max_len=50)
        proprio = None
        m_prop = _PROPRIO_ANY_RE.search(win_raw)
        if m_prop:
            proprio = _clean_line_value(_truncate_at_stopwords(m_prop.group("val")), max_len=200)
        # Extraire les Nus-propriétaires (traités comme propriétaires)
        m_nus_prop = _NUS_PROPRIETAIRES_RE.search(win_raw)
        if m_nus_prop:
            nus_prop_val = _clean_line_value(_truncate_at_stopwords(m_nus_prop.group("val")), max_len=200)
            # Combiner avec le propriétaire existant si présent
            if nus_prop_val:
                if proprio:
                    proprio = f"{proprio}; {nus_prop_val}"
                else:
                    proprio = nus_prop_val
        rcs_m = _RCS_RE.search(win_flat)
        rcs = None
        if rcs_m:
            rcs_city = _clean_line_value(rcs_m.group(1), max_len=40) or ""
            rcs_num = _clean_line_value(rcs_m.group(2).replace(" ", ""), max_len=20) or ""
            rcs = _clean_line_value(f"{rcs_city} {rcs_num}".strip(), max_len=80)
        siege = _clean_line_value(_first_match_group(_SIEGE_RE, win_raw), max_len=220)
        occupants = _clean_line_value(_first_match_group(_OCCUPANTS_RE, win_raw), max_len=260)
        # Extraire l'Usufruitier (traité comme occupant)
        m_usuf = _USUFRUITIER_RE.search(win_raw)
        if m_usuf:
            usuf_val = _clean_line_value(_truncate_at_stopwords(m_usuf.group("val")), max_len=200)
            # Combiner avec les occupants existants si présents
            if usuf_val:
                if occupants:
                    occupants = f"{occupants}; {usuf_val}"
                else:
                    occupants = usuf_val
        # Extraire logement/lot depuis la fenêtre - chercher plusieurs patterns
        logement = None
        
        # 1. Pattern "Bâtiment X de l'immeuble"
        m_bat_de = _BATIMENT_DE_IMMEUBLE_RE.search(win_raw)
        if m_bat_de:
            lot_type = m_bat_de.group(0).split()[0]  # "Bâtiment", "Local", etc.
            lot_id = m_bat_de.group(1).strip()
            logement = f"{lot_type} {lot_id}".strip()[:260]
        
        # 2. Pattern "Logement situé..."
        if not logement:
            logement = _clean_line_value(_first_match_group(_LOGEMENT_RE, win_raw), max_len=260)
        
        # 3. Pattern "Bâtiment X", "Local X", etc. (générique)
        if not logement:
            m_bat_lot = _BATIMENT_LOT_RE.search(win_raw)
            if m_bat_lot:
                lot_type = m_bat_lot.group(0).split()[0]
                lot_desc = m_bat_lot.group(1).strip()
                logement = f"{lot_type} {lot_desc}".strip()[:260]
        
        # 4. Chercher après l'adresse dans win_raw
        if not logement:
            addr_pos = win_raw.find(adresse) if adresse in win_raw else -1
            if addr_pos >= 0:
                after_addr = win_raw[addr_pos + len(adresse):]
                # Chercher "Bâtiment", "Local", "Habitat", "Logement"
                logement_match = re.search(
                    r"\b(?:B[âa]timent|Batiment|B[âa]t\.?|Local|Habitat|Logement|Appartement)\s+([A-Z0-9][^\n\r]{0,200}?)(?=\s+(?:de\s+l['']?immeuble|Propri[ée]taire|Occupant|R[ée]f[ée]rences|Cadastr|Dossier|$))",
                    after_addr,
                    re.IGNORECASE,
                )
                if logement_match:
                    lot_type = logement_match.group(0).split()[0]
                    lot_desc = logement_match.group(1).strip()
                    logement = f"{lot_type} {lot_desc}".strip()[:260]
                else:
                    # Pattern "Logement situé..."
                    logement_match = re.search(
                        r"(?:Logement|logement)\s+(?:situ[ée]?\s+)?([^\n\r]{2,260}?)(?=\s+(?:Propri[ée]taire|Occupant|R[ée]f[ée]rences|Cadastr|Dossier|$))",
                        after_addr,
                        re.IGNORECASE,
                    )
                    if logement_match:
                        logement = _clean_line_value(logement_match.group(1), max_len=260)
        
        # 5. Fallback: chercher directement après le CP/ville
        if not logement and cp and commune:
            cp_city_pattern = re.search(rf"{re.escape(commune)}\s*\(\s*{re.escape(cp)}\s*\)\s+(.+?)(?=\s+(?:Propri[ée]taire|Occupant|R[ée]f[ée]rences|Cadastr|Dossier|$))", win_raw, re.IGNORECASE)
            if cp_city_pattern:
                desc = cp_city_pattern.group(1).strip()
                # Vérifier si c'est une description de lot/bâtiment/local
                if re.search(r"\b(?:étage|porte|escalier|bâtiment|batiment|appartement|logement|local|habitat|situ[ée])\b", desc, re.IGNORECASE):
                    logement = _clean_line_value(desc, max_len=260)

        # Extraire les numéros de lots de copropriété
        lots_num_tuple = _extract_lot_numbers(win_raw)

        departement = _dept_from_cp(cp) if cp else None
        out.append(
            ExtractedImmeuble(
                adresse=adresse,
                code_postal=cp,
                commune=commune,
                departement=departement,
                ref_cad=ref_cad,
                dossier=dossier,
                proprietaire=proprio,
                rcs=rcs,
                siege=siege,
                occupants=occupants,
                logement=logement,
                type_batiment=None,
                excerpt=win_flat[:4000],
                confidence=0.95,  # Très haute confiance car pattern explicite
                lots_num=lots_num_tuple,
            )
        )
        # Ne pas traiter cette ligne à nouveau dans la boucle normale
        continue

    for i, ln in enumerate(lines):
        ll = ln.lower()
        # Skip lines that are clearly "siege social" / company address blocks (not the building address)
        if "siège" in ll or "siege" in ll:
            continue
        # Être plus permissif : un arrêté doit comporter un immeuble, local ou habitat
        # Chercher des mots-clés indiquant un bâtiment/local/habitat
        has_building_keyword = (
            "immeuble" in ll or
            "bâtiment" in ll or "batiment" in ll or
            "local" in ll or
            "habitat" in ll or
            "logement" in ll or
            "appartement" in ll or
            _SIS_RE.search(ln) is not None
        )
        
        if not has_building_keyword:
            continue

        addr_matches = list(_ADDR_RE.finditer(ln))
        if not addr_matches:
            continue
        # small window (multi-line) to capture "Dossier", "Références", "Propriétaire", etc.
        win_lines = lines[max(0, i - 2) : i + 10]
        win_raw = "\n".join(win_lines)
        win_flat = " ".join(win_lines)

        m_sis = _SIS_RE.search(ln)
        best_addr = None
        best_addr_score = -1.0
        for m_addr in addr_matches:
            adresse = m_addr.group(1).strip()
            s = 0.55
            if m_sis:
                s += 0.10
                if m_addr.start() >= m_sis.end():
                    s += 0.10
            # Prefer "immeuble sis" style lines; avoid picking siège social address
            if "immeuble" in ll or "arrete" in ll or "prefector" in ll:
                s += 0.05
            # Un peu plus de poids si la ligne contient un CP/ville valides après l'adresse
            cp_tmp, city_tmp = _extract_cp_city(win_flat, start_at=m_addr.end())
            if cp_tmp and city_tmp:
                s += 0.15
            # Tie-breaker: adresse plus longue souvent plus complète
            if s > best_addr_score or (abs(s - best_addr_score) < 1e-9 and best_addr and len(adresse) > len(best_addr)):
                best_addr_score = s
                best_addr = adresse
        if not best_addr:
            continue
        adresse = best_addr
        # Ne pas englober la ville dans le champ adresse.
        # Mais garder "3 - 3bis" ou "3 bis" dans l'adresse
        # Extraire l'adresse jusqu'à "à VILLE" ou jusqu'au code postal
        # D'abord, chercher si on a "à VILLE" ou "à VILLE (CP)"
        adresse = re.split(r"\s+(?:à|a|\uFFFD|\u00C3)\s+", adresse, maxsplit=1, flags=re.IGNORECASE)[0]
        # Ensuite, couper au code postal entre parenthèses s'il existe
        if "(" in adresse:
            # Vérifier si c'est un code postal (5 chiffres) entre parenthèses
            paren_match = re.search(r"\((\d{5})\)", adresse)
            if paren_match:
                adresse = adresse[:adresse.find("(")].strip(" ,.;:-")
            else:
                # Garder l'adresse complète si ce n'est pas un CP (peut être "3bis" ou autre)
                adresse = adresse.strip(" ,.;:-")
        else:
            adresse = adresse.strip(" ,.;:-")
        
        # Nettoyer mais garder les détails comme "3 - 3bis" ou "3 bis"
        # Ne pas supprimer les tirets qui font partie de l'adresse

        cp = None
        commune = None
        cp2, city2 = _extract_cp_city(win_flat)
        if cp2:
            cp = cp2
        if city2:
            commune = city2

        # Extra fields (from multi-line window)
        dossier = _clean_line_value(_first_match_group(_DOSSIER_RE, win_flat), max_len=40)
        # Cadastre: try multiple patterns, including "Références : CE 21" and "cadastrales"
        ref_cad = _clean_line_value(_first_match_group(_REF_CAD_RE, win_flat) or _first_match_group(_REF_SIMPLE_RE, win_flat), max_len=50)
        # Propriétaire: table layouts can put the value on the next line -> use multi-line capture.
        proprio = None
        m_prop = _PROPRIO_ANY_RE.search(win_raw)
        if m_prop:
            proprio = _clean_line_value(_truncate_at_stopwords(m_prop.group("val")), max_len=200)
        # Extraire les Nus-propriétaires (traités comme propriétaires)
        m_nus_prop = _NUS_PROPRIETAIRES_RE.search(win_raw)
        if m_nus_prop:
            nus_prop_val = _clean_line_value(_truncate_at_stopwords(m_nus_prop.group("val")), max_len=200)
            # Combiner avec le propriétaire existant si présent
            if nus_prop_val:
                if proprio:
                    proprio = f"{proprio}; {nus_prop_val}"
                else:
                    proprio = nus_prop_val
        rcs_m = _RCS_RE.search(win_flat)
        rcs = None
        if rcs_m:
            rcs_city = _clean_line_value(rcs_m.group(1), max_len=40) or ""
            rcs_num = _clean_line_value(rcs_m.group(2).replace(" ", ""), max_len=20) or ""
            rcs = _clean_line_value(f"{rcs_city} {rcs_num}".strip(), max_len=80)
        siege = _clean_line_value(_first_match_group(_SIEGE_RE, win_raw), max_len=220)
        occupants = _clean_line_value(_first_match_group(_OCCUPANTS_RE, win_raw), max_len=260)
        # Extraire l'Usufruitier (traité comme occupant)
        m_usuf = _USUFRUITIER_RE.search(win_raw)
        if m_usuf:
            usuf_val = _clean_line_value(_truncate_at_stopwords(m_usuf.group("val")), max_len=200)
            # Combiner avec les occupants existants si présents
            if usuf_val:
                if occupants:
                    occupants = f"{occupants}; {usuf_val}"
                else:
                    occupants = usuf_val
        # Extraire logement/lot - chercher plusieurs patterns
        logement = None
        
        # 1. Pattern "Bâtiment X de l'immeuble"
        m_bat_de = _BATIMENT_DE_IMMEUBLE_RE.search(win_raw)
        if m_bat_de:
            lot_type = m_bat_de.group(0).split()[0]  # "Bâtiment", "Local", etc.
            lot_id = m_bat_de.group(1).strip()
            logement = f"{lot_type} {lot_id}".strip()[:260]
        
        # 2. Pattern "Logement situé..."
        if not logement:
            logement = _clean_line_value(_first_match_group(_LOGEMENT_RE, win_raw), max_len=260)
        
        # 3. Pattern "Bâtiment X", "Local X", etc. (générique)
        if not logement:
            m_bat_lot = _BATIMENT_LOT_RE.search(win_raw)
            if m_bat_lot:
                lot_type = m_bat_lot.group(0).split()[0]
                lot_desc = m_bat_lot.group(1).strip()
                logement = f"{lot_type} {lot_desc}".strip()[:260]
        
        # 4. Chercher après l'adresse
        if not logement:
            addr_pos = win_raw.find(adresse) if adresse in win_raw else -1
            if addr_pos >= 0:
                after_addr = win_raw[addr_pos + len(adresse):]
                # Chercher "Bâtiment", "Local", "Habitat", "Logement"
                logement_match = re.search(
                    r"\b(?:B[âa]timent|Batiment|B[âa]t\.?|Local|Habitat|Logement|Appartement)\s+([A-Z0-9][^\n\r]{0,200}?)(?=\s+(?:de\s+l['']?immeuble|Propri[ée]taire|Occupant|R[ée]f[ée]rences|Cadastr|Dossier|$))",
                    after_addr,
                    re.IGNORECASE,
                )
                if logement_match:
                    lot_type = logement_match.group(0).split()[0]
                    lot_desc = logement_match.group(1).strip()
                    logement = f"{lot_type} {lot_desc}".strip()[:260]
                else:
                    # Pattern "Logement situé..."
                    logement_match = re.search(
                        r"(?:Logement|logement)\s+(?:situ[ée]?\s+)?([^\n\r]{2,260}?)(?=\s+(?:Propri[ée]taire|Occupant|R[ée]f[ée]rences|Cadastr|Dossier|$))",
                        after_addr,
                        re.IGNORECASE,
                    )
                    if logement_match:
                        logement = _clean_line_value(logement_match.group(1), max_len=260)
        
        # 5. Fallback: chercher directement après le CP/ville
        if not logement and cp and commune:
            cp_city_pattern = re.search(rf"{re.escape(commune)}\s*\(\s*{re.escape(cp)}\s*\)\s+(.+?)(?=\s+(?:Propri[ée]taire|Occupant|R[ée]f[ée]rences|Cadastr|Dossier|$))", win_raw, re.IGNORECASE)
            if cp_city_pattern:
                desc = cp_city_pattern.group(1).strip()
                # Vérifier si c'est une description de lot/bâtiment/local
                if re.search(r"\b(?:étage|porte|escalier|bâtiment|batiment|appartement|logement|local|habitat|situ[ée])\b", desc, re.IGNORECASE):
                    logement = _clean_line_value(desc, max_len=260)

        # Extraire les numéros de lots de copropriété
        lots_num_tuple2 = _extract_lot_numbers(win_raw)

        score = 0.55
        if _SIS_RE.search(ln):
            score += 0.15
        if cp:
            score += 0.15
        if ref_cad:
            score += 0.05
        if lots_num_tuple2:
            score += 0.03

        departement = _dept_from_cp(cp)
        out.append(
            ExtractedImmeuble(
                adresse=adresse,
                code_postal=cp,
                commune=commune,
                departement=departement,
                ref_cad=ref_cad,
                dossier=dossier,
                proprietaire=proprio,
                rcs=rcs,
                siege=siege,
                occupants=occupants,
                logement=logement,
                type_batiment=None,
                # Keep enough context for downstream entity creation (RCS, siège, "chez", etc.)
                excerpt=win_flat[:4000],
                confidence=min(0.99, score),
                lots_num=lots_num_tuple2,
            )
        )

    # Dédup simple (adresse_norm)
    seen: set[str] = set()
    uniq: list[ExtractedImmeuble] = []
    for e in out:
        k = _norm_key(e.adresse)
        if k in seen:
            continue
        seen.add(k)
        uniq.append(e)
    return uniq[:5]


def _extract_personnes(text: str) -> list[ExtractedPerson]:
    t = norm_text(text)
    out: list[ExtractedPerson] = []

    for role, pat in _ROLE_PATTERNS:
        for m in pat.finditer(t):
            start = m.end()
            window = t[start : start + 200]
            m_name = _NAME_AFTER_ROLE_RE.search(window)
            if not m_name:
                continue
            nom = m_name.group("name").strip()
            kind = "ORG" if re.match(r"^(SCI|SAS|SARL|CABINET)\\b", nom.strip(), re.IGNORECASE) else "PERSON"
            # Filter out garbage captures (OCR/header/boilerplate)
            if kind == "PERSON" and not _is_plausible_person_name(nom):
                continue
            excerpt = (t[max(0, m.start() - 40) : min(len(t), start + 160)]).strip()
            conf = 0.75 if kind == "PERSON" else 0.7
            out.append(
                ExtractedPerson(
                    role=role,
                    nom=nom,
                    prenom=None,
                    civilite=None,
                    source=None,
                    kind=kind,
                    excerpt=excerpt[:300],
                    confidence=conf,
                )
            )

    # Dédup
    seen: set[tuple[str, str]] = set()
    uniq: list[ExtractedPerson] = []
    for p in out:
        k = (p.role, _norm_key(p.nom))
        if k in seen:
            continue
        seen.add(k)
        uniq.append(p)
    return uniq[:10]


def _get_or_create_wbcc_contact(
    db,
    *,
    person: ExtractedPerson,
    address: str | None = None,
    cp: str | None = None,
    city: str | None = None,
) -> tuple[int, bool]:
    # Nettoyer le nom avant de le stocker/clé (évite qu'une adresse complète se retrouve dans "nom")
    nom_clean = _normalize_person_name_for_contact(person.nom) or person.nom
    # include prenom/civilite in key when present (avoid merging Mme/M. with same surname)
    key = f"{person.kind}|{_norm_key(person.role)}|{_norm_key(person.civilite or '')}|{_norm_key(person.prenom or '')}|{_norm_key(nom_clean or '')}"
    numero = sha256_hex(key)[:100]

    existing = db.query(WbccContact).filter(WbccContact.numeroContact == numero).first()
    if existing:
        updated = False
        role_ui = _role_to_ui(person.role)
        if role_ui and not getattr(existing, "statut", None):
            existing.statut = role_ui[:255]
            updated = True
        if person.civilite and not getattr(existing, "civilite", None):
            existing.civilite = person.civilite[:50]
            updated = True
        if role_ui and not existing.poste:
            existing.poste = role_ui[:255]
            updated = True
        # Adresse (si fournie) : remplir uniquement si vide
        if address and not existing.adresse:
            existing.adresse = address[:255]
            updated = True
        if cp and not existing.codePostal:
            existing.codePostal = cp[:25]
            updated = True
        if city and not existing.ville:
            existing.ville = city[:255]
            updated = True
        # Tel / email issus de l'IA (si disponibles et champs vides)
        if getattr(person, "tel", None) and not existing.tel:
            existing.tel = person.tel[:50]
            updated = True
        if getattr(person, "email", None) and not existing.email:
            existing.email = person.email[:255]
            updated = True
        if updated:
            db.flush()
        return existing.idContact, False

    commentaire_parts: list[str] = []
    if person.civilite:
        commentaire_parts.append(f"Civilité: {person.civilite}")
    if person.excerpt:
        commentaire_parts.append(person.excerpt)
    commentaire = "\n".join([p for p in commentaire_parts if p]).strip() or None

    row = WbccContact(
        numeroContact=numero,
        prenom=(person.prenom[:255] if person.prenom else None),
        nom=((nom_clean[:255] if nom_clean else None) if nom_clean is not None else (person.nom[:255] if person.nom else None)),
        poste=_role_to_ui(person.role),
        tel=(person.tel[:50] if getattr(person, "tel", None) else None),
        email=(person.email[:255] if getattr(person, "email", None) else None),
        adresse=(address[:255] if address else None),
        codePostal=(cp[:25] if cp else None),
        ville=(city[:255] if city else None),
        commentaire=commentaire,
        statut=_role_to_ui(person.role),
        civilite=(person.civilite[:50] if person.civilite else None),
        etatContact=int(settings.wbcc_etat_contact),
    )
    db.add(row)
    db.flush()
    return int(row.idContact), True


def _get_or_create_wbcc_company(
    db,
    *,
    name: str,
    adresse: str | None = None,
    code_postal: str | None = None,
    ville: str | None = None,
    tel: str | None = None,
    email: str | None = None,
    siret: str | None = None,   # SIRET/SIREN extrait de l'arrêté (14 ou 9 chiffres)
    rcs: str | None = None,     # ville d'immatriculation RCS (ex: "Pontoise")
    import_category: str | None = None,  # ex. Syndic, Bailleur social (issue du rôle IA)
) -> tuple[int, bool]:
    """
    Crée/récupère une société dans wbccgroup_company (table existante) en dédupliquant par hash du nom.
    On remplit uniquement les champs "safe" si disponibles.
    """
    from app.services.ai_extraction_service import sanitize_company_legal_name

    nm = sanitize_company_legal_name(norm_text(name or "").strip())
    if not nm:
        return 0, False
    key = f"company|{_norm_key(nm)}"
    numero = sha256_hex(key)[:255]

    existing = db.query(WbccCompany).filter(WbccCompany.numeroCompany == numero).first()
    if existing:
        updated = False
        if nm and not getattr(existing, "name", None):
            existing.name = nm[:255]
            updated = True
        if import_category and not (getattr(existing, "category", None) or "").strip():
            existing.category = import_category[:255]
            updated = True
        if adresse and not getattr(existing, "businessLine1", None):
            existing.businessLine1 = norm_text(adresse)[:255]
            updated = True
        if code_postal and not getattr(existing, "businessPostalCode", None):
            existing.businessPostalCode = norm_text(code_postal)[:255]
            updated = True
        if ville and not getattr(existing, "businessCity", None):
            existing.businessCity = norm_text(ville)[:255]
            updated = True
        if tel and not getattr(existing, "businessPhone", None):
            existing.businessPhone = tel[:255]
            updated = True
        if email and not getattr(existing, "email", None):
            existing.email = email[:255]
            updated = True
        # SIRET → numeroRCS (champ texte libre dans le modèle)
        if siret and not getattr(existing, "numeroRCS", None):
            existing.numeroRCS = siret[:255]
            updated = True
        if rcs and not getattr(existing, "villeRCS", None):
            existing.villeRCS = rcs[:255]
            updated = True
        if updated:
            db.flush()
        return int(existing.idCompany), False

    row = WbccCompany(
        numeroCompany=numero,
        name=nm[:255],
        businessLine1=(norm_text(adresse)[:255] if adresse else None),
        businessPostalCode=(norm_text(code_postal)[:255] if code_postal else None),
        businessCity=(norm_text(ville)[:255] if ville else None),
        businessPhone=(tel[:255] if tel else None),
        email=(email[:255] if email else None),
        numeroRCS=(siret[:255] if siret else None),
        villeRCS=(rcs[:255] if rcs else None),
        category=(import_category[:255] if import_category else None),
        commentaire="IA: société détectée depuis arrêté" if name else None,
    )
    db.add(row)
    db.flush()
    return int(row.idCompany), True


def _next_id_immeuble(db) -> int:
    """
    Legacy helper.
    `wbccgroup_immeuble.idImmeuble` is AUTO_INCREMENT in the provided schema, so we should
    NOT generate IDs client-side (it causes PK collisions).
    """
    max_id = db.query(func.max(WbccImmeuble.idImmeuble)).scalar()
    return int((max_id or 0) + 1)


def _immeuble_nom_from_address(
    adresse: str | None,
    code_postal: str | None,
    ville: str | None = None,
    *,
    max_len: int = 255,
) -> str | None:
    """
    Construit un "nom" d'immeuble à partir de l'adresse si aucun nom n'est fourni.
    Demande métier: si pas de nom, mettre adresse + code postal (ville optionnelle).
    """
    a = norm_text(adresse or "").strip(" ,")
    cp = norm_text(code_postal or "").strip()
    v = norm_text(ville or "").strip(" ,")
    if not a:
        return None
    out = a
    if cp:
        out = f"{out}, {cp}"
        if v:
            out = f"{out} {v}"
    out = out.strip(" ,")
    if not out:
        return None
    if len(out) > max_len:
        out = out[:max_len].rsplit(" ", 1)[0].strip(" ,")
    return out or None


def _looks_like_hash(s: str | None) -> bool:
    """
    Heuristique: nos identifiants stables (codeImmeuble/numeroImmeuble historiques)
    sont dérivés de SHA256 hex tronqué.
    """
    if not s:
        return False
    t = norm_text(str(s)).strip()
    if len(t) < 20:
        return False
    return all(c in "0123456789abcdef" for c in t.lower())


def _find_fuzzy_immeuble(db, *, adresse: str, code_postal: str | None, ban_lat: float | None, ban_lon: float | None) -> WbccImmeuble | None:
    """
    Recherche un immeuble existant en base par correspondance floue (~95 % fiabilité).
    Stratégies (par ordre de priorité) :
    1. Même code postal + similarité Jaccard >= 0.70 sur l'adresse
    2. Si BAN fournit lat/lon : immeuble existant dans un rayon de 80 m
    """
    # Stratégie 1 : filtre par code postal puis similarité d'adresse
    if code_postal:
        candidates = (
            db.query(WbccImmeuble)
            .filter(WbccImmeuble.codePostal == code_postal)
            .all()
        )
        best_score = 0.0
        best_row = None
        for row in candidates:
            score = _addr_similarity(adresse, getattr(row, "adresse", None))
            if score > best_score:
                best_score = score
                best_row = row
        # Seuil abaissé à 0.65 pour être robuste aux OCR bruités
        if best_row and best_score >= 0.65:
            return best_row

    # Stratégie 2 : proximité géographique BAN (si coordonnées disponibles)
    if ban_lat is not None and ban_lon is not None:
        # Approximation : 1° lat ≈ 111 km, 1° lon ≈ 111 km × cos(lat)
        # 80 m = 0.0008° pour la lat, même ordre pour lon
        delta = 0.0008
        candidates = (
            db.query(WbccImmeuble)
            .filter(
                WbccImmeuble.latitude.isnot(None),
                WbccImmeuble.longitude.isnot(None),
                WbccImmeuble.latitude.between(ban_lat - delta, ban_lat + delta),
                WbccImmeuble.longitude.between(ban_lon - delta, ban_lon + delta),
            )
            .all()
        )
        for row in candidates:
            lat_diff = abs((row.latitude or 0) - ban_lat)
            lon_diff = abs((row.longitude or 0) - ban_lon)
            if lat_diff <= delta and lon_diff <= delta:
                return row

    return None


def _get_or_create_wbcc_immeuble(db, *, imm: ExtractedImmeuble) -> tuple[int, bool]:
    # Vérifier que l'adresse n'est pas vide
    if not imm.adresse or not imm.adresse.strip():
        return 0, False
    
    addr_norm = _norm_key(imm.adresse)
    if not addr_norm:
        return 0, False
    
    code_imm = sha256_hex(addr_norm)[:200]

    # BAN pré-fetché une seule fois, réutilisé pour le matching flou ET la création
    _ban_early: object | None = None

    existing = db.query(WbccImmeuble).filter(WbccImmeuble.codeImmeuble == code_imm).first()
    if not existing:
        # Tentative de correspondance floue avant création
        # On lance le géocodage BAN maintenant pour disposer des coordonnées
        if settings.phase4_enrich_immeuble_with_ban:
            q = imm.adresse
            if imm.code_postal or imm.commune:
                q = f"{imm.adresse}, {(imm.code_postal or '').strip()} {(imm.commune or '').strip()}".strip()
            _ban_early = ban_geocode(q)
            if not _ban_early or _ban_early.score is None or float(_ban_early.score) < float(settings.ban_min_score):
                _ban_early = None

        fuzzy = _find_fuzzy_immeuble(
            db,
            adresse=imm.adresse,
            code_postal=imm.code_postal,
            ban_lat=_ban_early.lat if _ban_early else None,
            ban_lon=_ban_early.lon if _ban_early else None,
        )
        if fuzzy:
            # Utiliser l'immeuble existant, mettre à jour codeImmeuble pour les prochaines fois
            if not getattr(fuzzy, "codeImmeuble", None):
                fuzzy.codeImmeuble = code_imm
                db.flush()
            existing = fuzzy

    if existing:
        # Compléter les champs manquants sans écraser des valeurs déjà présentes
        changed = False
        if imm.ref_cad and not getattr(existing, "referenceCadastrale1", None):
            existing.referenceCadastrale1 = imm.ref_cad[:50]
            changed = True
        if imm.logement and not getattr(existing, "adresse2", None):
            existing.adresse2 = imm.logement
            changed = True
        
        # Gérer le champ "lot" : priorité aux numéros de lots extraits, puis au logement, puis défaut "immeuble"
        lot_value = None
        if imm.lots_num:
            if len(imm.lots_num) == 1:
                lot_value = f"Lot n° {imm.lots_num[0]}"
            else:
                lot_value = "Lots n° " + ", ".join(imm.lots_num)
        elif imm.logement:
            logement_clean = (imm.logement or "").strip()
            # Vérifier si c'est une description détaillée (contient des mots comme "étage", "porte", "bâtiment", "local", "habitat", etc.)
            has_detail = bool(re.search(r"\b(?:étage|porte|escalier|bâtiment|batiment|bât\.?|bat\.?|appartement|appart\.?|logement|local|habitat|situ[ée])\b", logement_clean, re.IGNORECASE))
            # Si ça commence par "Bâtiment", "Local", "Habitat", etc., c'est un lot
            is_lot = bool(re.search(r"^(?:B[âa]timent|Batiment|B[âa]t\.?|Local|Habitat|Appartement|Appart\.?)\s+", logement_clean, re.IGNORECASE))
            if has_detail or is_lot:
                lot_value = logement_clean[:255]
            else:
                # Si c'est juste un numéro ou référence simple, considérer que c'est l'immeuble entier
                lot_value = "immeuble"
        else:
            # Pas de logement spécifique = concerne l'immeuble entier
            lot_value = "immeuble"
        
        # Mettre à jour le champ "lot" seulement si la colonne existe
        if lot_value:
            try:
                if not getattr(existing, "lot", None):
                    existing.lot = lot_value[:255]
                    changed = True
            except AttributeError:
                # La colonne "lot" n'existe pas encore dans la base de données
                pass

        # Si l'immeuble n'a pas de "nom" (libellé), utiliser "adresse + code postal"
        existing_name = getattr(existing, "numeroImmeuble", None)
        if (not existing_name) or _looks_like_hash(str(existing_name)) or (
            getattr(existing, "codeImmeuble", None) and str(existing_name) == str(getattr(existing, "codeImmeuble"))
        ):
            derived = _immeuble_nom_from_address(
                getattr(existing, "adresse", None),
                getattr(existing, "codePostal", None),
                getattr(existing, "ville", None),
            )
            if derived and derived != existing_name:
                existing.numeroImmeuble = derived
                changed = True

        # commentaire: fusionner sans doublonner
        new_parts: list[str] = []
        if imm.dossier:
            new_parts.append(f"Dossier: {imm.dossier}")
        if imm.proprietaire:
            new_parts.append(f"Propriétaire: {imm.proprietaire}")
        if imm.rcs:
            new_parts.append(f"RCS: {imm.rcs}")
        if imm.siege:
            new_parts.append(f"Siège: {imm.siege}")
        if imm.occupants:
            new_parts.append(f"Occupants: {imm.occupants}")
        new_comment = "\n".join(new_parts).strip()
        if new_comment:
            old = (getattr(existing, "commentaire", None) or "").strip()
            if not old:
                existing.commentaire = new_comment
                changed = True
            else:
                # append only if content not already present (case-insensitive)
                old_norm = _norm_key(old)
                if _norm_key(new_comment) not in old_norm:
                    existing.commentaire = (old + "\n" + new_comment).strip()
                    changed = True

        if changed:
            db.add(existing)
            db.flush()

        # Owner company + links (even if immeuble already exists)
        _ensure_owner_entities(db, id_immeuble=int(existing.idImmeuble), imm=imm)
        _ensure_copro_entities(db, id_immeuble=int(existing.idImmeuble), imm=imm)
        return int(existing.idImmeuble), False

    # Réutiliser le résultat BAN pré-fetché lors de la recherche floue si disponible
    ban = _ban_early
    if ban is None and settings.phase4_enrich_immeuble_with_ban:
        q = imm.adresse
        if imm.code_postal or imm.commune:
            q = f"{imm.adresse}, {(imm.code_postal or '').strip()} {(imm.commune or '').strip()}".strip()
        ban = ban_geocode(q)
        if not ban or ban.score is None or float(ban.score) < float(settings.ban_min_score):
            ban = None

    cp_final = (imm.code_postal or (ban.postcode if ban else None))
    ville_final = ((imm.commune or None) or (ban.city if ban else None))
    nom_final = _immeuble_nom_from_address(imm.adresse, cp_final, ville_final)

    # Gérer le champ "lot" : priorité aux numéros de lots extraits, puis au logement, puis défaut "immeuble"
    lot_value = None
    if imm.lots_num:
        if len(imm.lots_num) == 1:
            lot_value = f"Lot n° {imm.lots_num[0]}"
        else:
            lot_value = "Lots n° " + ", ".join(imm.lots_num)
    elif imm.logement:
        logement_clean = (imm.logement or "").strip()
        # Vérifier si c'est une description détaillée
        has_detail = bool(re.search(r"\b(?:étage|porte|escalier|bâtiment|batiment|appartement|logement|situ[ée])\b", logement_clean, re.IGNORECASE))
        if has_detail:
            lot_value = logement_clean[:255]
        else:
            lot_value = "immeuble"
    else:
        lot_value = "immeuble"
    
    # Créer l'immeuble
    # Note: le champ "lot" sera ajouté automatiquement par la migration si la colonne existe
    row = WbccImmeuble(
        # "nom" / libellé affiché: si absent, fallback sur "adresse + CP"
        numeroImmeuble=(nom_final or code_imm),
        codeImmeuble=code_imm,
        adresse=imm.adresse,
        adresse3=imm.excerpt[:255],
        adresse2=(imm.logement or None),
        codePostal=cp_final,
        ville=ville_final,
        departement=(
            imm.departement or (ban.postcode[:2] if ban and ban.postcode else None)
        ),
        pays="FR",
        codeInseeCommune=(ban.citycode_insee if ban else None),
        latitude=(ban.lat if ban else None),
        longitude=(ban.lon if ban else None),
        etatImmeuble=int(settings.wbcc_etat_immeuble),
        referenceCadastrale1=(imm.ref_cad[:50] if imm.ref_cad else None),
        commentaire=(
            "\n".join(
                [
                    f"Dossier: {imm.dossier}" if imm.dossier else "",
                    f"Propriétaire: {imm.proprietaire}" if imm.proprietaire else "",
                    f"RCS: {imm.rcs}" if imm.rcs else "",
                    f"Siège: {imm.siege}" if imm.siege else "",
                    f"Occupants: {imm.occupants}" if imm.occupants else "",
                ]
            )
            .strip()
            or None
        ),
    )
    
    # Ajouter le champ "lot" après création de l'objet
    # Utiliser setattr pour éviter erreur si la colonne n'existe pas encore
    if hasattr(row, "lot"):
        row.lot = lot_value

    db.add(row)
    db.flush()
    _ensure_owner_entities(db, id_immeuble=int(row.idImmeuble), imm=imm)
    _ensure_copro_entities(db, id_immeuble=int(row.idImmeuble), imm=imm)
    return int(row.idImmeuble), True


def _ensure_owner_entities(db, *, id_immeuble: int, imm: ExtractedImmeuble) -> None:
    """
    Create/update owner company and link it to the immeuble.
    Also create optional person contact ("chez M. ...") and link company<->contact.
    """
    # Two cases:
    # 1) Owner is a PERSON -> create contact + link to immeuble (no company)
    # 2) Owner is a COMPANY (SCI/SAS/...) -> create company + links (and optional "chez M." contact)
    owner_raw = (imm.proprietaire or "").strip()
    ctx_full = imm.excerpt or ""
    owner_kind = _classify_owner_kind(owner_raw, ctx_full)
    if owner_raw and owner_kind == "person":
        # Extract owner person and domicile (address/cp/city) from context
        ctx = ctx_full
        m_owner = _PROPRIO_PERSON_RE.search(norm_text(ctx))
        civ = None
        name = owner_raw
        if m_owner:
            civ = norm_text(m_owner.group("civ")).strip()
            name = norm_text(m_owner.group("name")).strip() or owner_raw
        prenom, nom = _split_person_name_fr(name)
        person = ExtractedPerson(
            role="PROPRIETAIRE",
            prenom=prenom,
            nom=nom or owner_raw,
            civilite=(civ[:20] if civ else None),
            source="PROPRIETAIRE",
            kind="PERSON",
            excerpt=("Propriétaire: " + (name or owner_raw))[:300],
            confidence=0.75,
        )
        cid, _ = _get_or_create_wbcc_contact(
            db,
            person=person,
            address=imm.adresse,
            cp=imm.code_postal,
            city=imm.commune,
        )

        # Fill contact address if "Domicilié au ..." is present
        m_dom = _DOMICILE_RE.search(norm_text(ctx))
        if m_dom:
            dom = _clean_line_value(m_dom.group("addr"), max_len=255)
            cp_dom, city_dom = _extract_last_cp_city(dom or "")
            c_row = db.query(WbccContact).filter(WbccContact.idContact == cid).first()
            if c_row:
                updated = False
                if dom and not c_row.adresse:
                    c_row.adresse = dom
                    updated = True
                if cp_dom and not c_row.codePostal:
                    c_row.codePostal = cp_dom[:25]
                    updated = True
                if city_dom and not c_row.ville:
                    c_row.ville = city_dom[:255]
                    updated = True
                if updated:
                    db.flush()

        # Link contact <-> immeuble as PROPRIETAIRE
        link = (
            db.query(WbccContactImmeuble)
            .filter(WbccContactImmeuble.idImmeubleF == id_immeuble, WbccContactImmeuble.idContactF == cid)
            .first()
        )
        if not link:
            db.add(
                WbccContactImmeuble(
                    numeroContactImmeuble=sha256_hex(f"phase3|contact|{id_immeuble}|{cid}")[:50],
                    idImmeubleF=int(id_immeuble),
                    idContactF=int(cid),
                    liaison=_role_to_ui("PROPRIETAIRE"),
                )
            )
        return

    # Company owner flow
    if not owner_raw:
        return
    # Safety: never store civilité inside company name
    name = _clean_company_name(owner_raw) or owner_raw

    numero_company = sha256_hex(f"phase3|company|{_norm_key(name)}")[:255]
    existing = db.query(WbccCompany).filter(WbccCompany.numeroCompany == numero_company).first()

    # Derive company address cp/city from the FULL context (siege CP/city is often later in the excerpt)
    ctx = ctx_full
    cp_siege, city_siege = _extract_last_cp_city(ctx)
    siege_addr = imm.siege or None

    # Extract RCS (ville + numero)
    rcs_ville, rcs_num = _extract_rcs_ville_num(ctx)
    # sometimes only "R.C.S. Pontoise" appears (no number)
    if not rcs_ville:
        rcs_ville = _extract_rcs_city_from_paren(ctx)

    # Auteur ("chez M. ...") from the context
    auteur = None
    m_auth = _CHEZ_PERSON_RE.search(norm_text(ctx))
    if m_auth:
        civ = norm_text(m_auth.group("civ")).strip()
        nm = norm_text(m_auth.group("name")).strip()
        auteur = f"{civ} {nm}".strip()[:255] if (civ or nm) else None

    company_comment_parts: list[str] = []
    if imm.dossier:
        company_comment_parts.append(f"Dossier: {imm.dossier}")
    if rcs_num:
        company_comment_parts.append(f"numeroRCS: {rcs_num}")
    if rcs_ville:
        company_comment_parts.append(f"villeRCS: {rcs_ville}")
    if auteur:
        company_comment_parts.append(f"auteur: {auteur}")
    if imm.siege:
        company_comment_parts.append(f"Siège: {imm.siege}")
    # store full extracted context (requested)
    if ctx:
        company_comment_parts.append(f"texte: {ctx[:2000]}")
    company_comment = "\n".join(company_comment_parts).strip() or None

    if existing:
        updated = False
        if siege_addr and not existing.businessLine1:
            existing.businessLine1 = siege_addr[:255]
            updated = True
        if cp_siege and not existing.businessPostalCode:
            existing.businessPostalCode = cp_siege[:255]
            updated = True
        if city_siege and not existing.businessCity:
            existing.businessCity = city_siege[:255]
            updated = True
        if rcs_num and not getattr(existing, "numeroRCS", None):
            existing.numeroRCS = rcs_num[:255]
            updated = True
        if rcs_ville and not getattr(existing, "villeRCS", None):
            existing.villeRCS = rcs_ville[:255]
            updated = True
        if auteur and not getattr(existing, "auteur", None):
            existing.auteur = auteur[:255]
            updated = True
        if company_comment:
            old = (existing.commentaire or "").strip()
            if not old:
                existing.commentaire = company_comment
                updated = True
            elif _norm_key(company_comment) not in _norm_key(old):
                existing.commentaire = (old + "\n" + company_comment).strip()
                updated = True
        if updated:
            db.flush()
        id_company = int(existing.idCompany)
    else:
        row = WbccCompany(
            numeroCompany=numero_company,
            name=name[:255],
            numeroRCS=(rcs_num[:255] if rcs_num else None),
            villeRCS=(rcs_ville[:255] if rcs_ville else None),
            auteur=(auteur[:255] if auteur else None),
            businessLine1=(siege_addr[:255] if siege_addr else None),
            businessPostalCode=(cp_siege[:255] if cp_siege else None),
            businessCity=(city_siege[:255] if city_siege else None),
            category="Propriétaire (personne morale)",
            commentaire=company_comment or "Import phase3 (propriétaire)",
        )
        db.add(row)
        db.flush()
        id_company = int(row.idCompany)

    # Link company <-> immeuble
    link = (
        db.query(WbccCompanyImmeuble)
        .filter(WbccCompanyImmeuble.idCompanyF == id_company, WbccCompanyImmeuble.idImmeubleF == id_immeuble)
        .first()
    )
    if not link:
        db.add(
            WbccCompanyImmeuble(
                numeroCompanyImmeuble=sha256_hex(f"phase3|{id_company}|{id_immeuble}")[:50],
                idCompanyF=id_company,
                idImmeubleF=id_immeuble,
                liaison=_role_to_ui("PROPRIETAIRE"),
            )
        )

    # Optional person contact (chez M./Mme ...) => only link this representative to the company.
    people = _extract_people_from_immeuble_context(imm)
    for p in people:
        if p.role != "PROPRIETAIRE" or p.source != "CHEZ":
            continue
        cid, _ = _get_or_create_wbcc_contact(
            db,
            person=p,
            address=imm.adresse,
            cp=imm.code_postal,
            city=imm.commune,
        )
        cc = (
            db.query(WbccCompanyContact)
            .filter(WbccCompanyContact.idCompanyF == id_company, WbccCompanyContact.idContactF == cid)
            .first()
        )
        if not cc:
            db.add(WbccCompanyContact(idCompanyF=id_company, idContactF=cid))


def _ensure_copro_entities(db, *, id_immeuble: int, imm: ExtractedImmeuble) -> None:
    """
    Handle 'Syndicat des copropriétaires : Représenté par <org> ... Domicilié au <addr (CP)>' blocks.
    We create/update a Company for the representative org, and link it to the immeuble.
    """
    ctx = imm.excerpt or ""
    m = _COPRO_BLOCK_RE.search(norm_text(ctx))
    if not m:
        return

    rest = m.group("rest") or ""
    rep = _REPRESENTE_PAR_RE.search(rest)
    if not rep:
        return
    org = _clean_line_value(rep.group("org"), max_len=255)
    if not org:
        return

    # domicile address (if present in the same block or in ctx)
    m_dom = _DOMICILE_RE.search(rest) or _DOMICILE_RE.search(norm_text(ctx))
    dom = _clean_line_value(m_dom.group("addr"), max_len=255) if m_dom else None
    cp_dom, city_dom = _extract_last_cp_city(dom or "")

    numero_company = sha256_hex(f"phase3|company|{_norm_key(org)}")[:255]
    existing = db.query(WbccCompany).filter(WbccCompany.numeroCompany == numero_company).first()

    comment_parts: list[str] = []
    comment_parts.append("Rôle: SYNDICAT_COPROPRIETAIRES")
    if imm.dossier:
        comment_parts.append(f"Dossier: {imm.dossier}")
    if dom:
        comment_parts.append(f"Domicile: {dom}")
    comment_parts.append(f"texte: {norm_text(rest)[:1200]}")
    comment = "\n".join([p for p in comment_parts if p]).strip() or None

    if existing:
        updated = False
        if dom and not existing.businessLine1:
            existing.businessLine1 = dom[:255]
            updated = True
        if cp_dom and not existing.businessPostalCode:
            existing.businessPostalCode = cp_dom[:255]
            updated = True
        if city_dom and not existing.businessCity:
            existing.businessCity = city_dom[:255]
            updated = True
        if comment:
            old = (existing.commentaire or "").strip()
            if not old:
                existing.commentaire = comment
                updated = True
            elif _norm_key(comment) not in _norm_key(old):
                existing.commentaire = (old + "\n" + comment).strip()
                updated = True
        if updated:
            db.flush()
        id_company = int(existing.idCompany)
    else:
        row = WbccCompany(
            numeroCompany=numero_company,
            name=org[:255],
            businessLine1=(dom[:255] if dom else None),
            businessPostalCode=(cp_dom[:255] if cp_dom else None),
            businessCity=(city_dom[:255] if city_dom else None),
                category="Représentant copropriété",
            commentaire=comment,
        )
        db.add(row)
        db.flush()
        id_company = int(row.idCompany)

    # Link company <-> immeuble as SYNDICAT_COPROPRIETAIRES
    link = (
        db.query(WbccCompanyImmeuble)
        .filter(WbccCompanyImmeuble.idCompanyF == id_company, WbccCompanyImmeuble.idImmeubleF == id_immeuble)
        .first()
    )
    if not link:
        db.add(
            WbccCompanyImmeuble(
                numeroCompanyImmeuble=sha256_hex(f"phase3|copro|{id_company}|{id_immeuble}")[:50],
                idCompanyF=id_company,
                idImmeubleF=id_immeuble,
                liaison=_role_to_ui("SYNDICAT_COPROPRIETAIRES"),
            )
        )


def _maybe_add_history(
    db,
    *,
    action: str,
    arrete_numero: str,
    id_contact: int | None,
    id_immeuble: int | None,
) -> bool:
    """
    Ajoute une ligne wbccgroup_history si configuré.
    Pour garder une trace du lien avec l'arrêté (document_id), on l'encode dans `action`.
    """
    user_id = settings.wbcc_history_user_id
    if user_id is None:
        return False

    action_value = f"{action}|{arrete_numero}"[:255]
    row = WbccHistory(
        action=action_value,
        nomComplet=settings.wbcc_history_nom_complet[:255],
        # `dateAction` a un DEFAULT côté DB
        heureAction=None,
        idUtilisateurF=int(user_id),
        idOpportunityF=None,
        idContactF=int(id_contact) if id_contact is not None else None,
        idCompanyF=None,
        idImmeubleF=int(id_immeuble) if id_immeuble is not None else None,
        idBoiteMailF=None,
        idActivityF=None,
        idBoiteSmsF=None,
        idBoiteWhatsappF=None,
    )
    db.add(row)
    return True


def _ensure_arrete_document(
    db,
    *,
    arrete: WbccArrete,
    contact_ids: list[int],
    company_ids: list[int],
    immeuble_ids: list[int] | None = None,
) -> None:
    """
    Crée un enregistrement wbccgroup_document pour l'arrêté (idempotent via numeroDocument)
    et établit les liaisons wbccgroup_contact_document / wbccgroup_company_document /
    wbccgroup_immeuble_document.

    Stratégie multi-serveur :
      1. Si gestion_php_base_url est configuré → tente push_pdf_to_crm_sync()
         (le CRM PHP stocke le PDF et crée toutes les liaisons côté serveur PHP).
      2. Si le push est ignoré (CRM non configuré) ou si le PDF local est introuvable
         → écriture directe en base via SQLAlchemy (même serveur).
    """
    from pathlib import Path as _Path
    from app.services.document_push_service import push_pdf_to_crm_sync

    numero_arrete = getattr(arrete, "numeroArrete", None) or ""

    # ── Tenter le push HTTP vers CRM PHP ──────────────────────────────────────
    # Le chemin local du PDF est stocké dans arrete.pdfPath (relatif depuis scrap/)
    local_pdf_rel = getattr(arrete, "pdfPath", None) or ""
    date_arrete_str: str | None = None
    da = getattr(arrete, "dateArrete", None)
    if da:
        try:
            date_arrete_str = da.strftime("%Y-%m-%d") if hasattr(da, "strftime") else str(da)[:10]
        except Exception:
            pass

    if local_pdf_rel:
        local_pdf_abs = _Path(local_pdf_rel).resolve()
        if local_pdf_abs.is_file():
            push_result = push_pdf_to_crm_sync(
                pdf_path=str(local_pdf_abs),
                numero_arrete=numero_arrete,
                id_arrete=getattr(arrete, "idArrete", None),
                nom_document=numero_arrete[:1024] if numero_arrete else None,
                date_arrete=date_arrete_str,
                id_immeubles=[int(i) for i in (immeuble_ids or [])],
                id_contacts=[int(c) for c in contact_ids],
                id_companies=[int(co) for co in company_ids],
                auteur="scraper-phase3",
            )
            if not push_result.skipped:
                if push_result.ok:
                    logger.info(
                        "_ensure_arrete_document: PDF poussé vers CRM arrete=%s id_document=%s",
                        numero_arrete, push_result.id_document,
                    )
                    # Mettre à jour pdfPath sur l'arrêté avec l'URL publique absolue (inter-serveurs)
                    pdf_ref = push_result.url_pdf_public or push_result.url_web
                    if pdf_ref:
                        try:
                            arrete.pdfPath = pdf_ref
                            db.flush()
                        except Exception:
                            pass
                    return  # Tout est géré côté CRM PHP
                else:
                    logger.warning(
                        "_ensure_arrete_document: push CRM échoué pour arrete=%s — %s — fallback DB direct",
                        numero_arrete, push_result.error,
                    )
                    # Continue vers écriture directe (fallback)

    # ── Fallback : écriture directe SQLAlchemy (même serveur ou PDF indisponible) ──
    try:
        # Clé stable basée sur le numéro d'arrêté → idempotent
        num_doc = f"arrete|{numero_arrete}"[:255]

        doc = db.query(WbccDocument).filter(WbccDocument.numeroDocument == num_doc).first()
        if doc is None:
            url_doc = (getattr(arrete, "pdfPath", None) or getattr(arrete, "urlSource", None) or "")[:2048]
            # Nom du document = numéro d'arrêté
            nom_doc = numero_arrete.strip()[:1024]
            # Date = date de l'arrêté (pas la date d'insertion)
            date_arrete = getattr(arrete, "dateArrete", None)
            doc = WbccDocument(
                numeroDocument=num_doc,
                nomDocument=nom_doc,
                urlDocument=url_doc,
                auteur="system",
                idUtilisateurF=int(settings.wbcc_history_user_id or 1),
                source="EXTRA",
                urlDossier=url_doc or "",
                createDate=date_arrete,
                etatDocument=1,
                publie=1,
                isDeleted=0,
            )
            db.add(doc)
            db.flush()

        id_doc = int(doc.idDocument)

        # Liaisons contacts
        for cid in contact_ids:
            exists = (
                db.query(WbccContactDocument)
                .filter(
                    WbccContactDocument.idDocumentF == id_doc,
                    WbccContactDocument.idContactF == int(cid),
                )
                .first()
            )
            if exists is None:
                db.add(WbccContactDocument(idDocumentF=id_doc, idContactF=int(cid)))

        # Liaisons sociétés
        for comp_id in company_ids:
            exists = (
                db.query(WbccCompanyDocument)
                .filter(
                    WbccCompanyDocument.idDocumentF == id_doc,
                    WbccCompanyDocument.idCompanyF == int(comp_id),
                )
                .first()
            )
            if exists is None:
                db.add(WbccCompanyDocument(idDocumentF=id_doc, idCompanyF=int(comp_id)))

        # Liaisons immeubles
        for imm_id in (immeuble_ids or []):
            exists = (
                db.query(WbccImmeubleDocument)
                .filter(
                    WbccImmeubleDocument.idDocumentF == id_doc,
                    WbccImmeubleDocument.idImmeubleF == int(imm_id),
                )
                .first()
            )
            if exists is None:
                db.add(WbccImmeubleDocument(idDocumentF=id_doc, idImmeubleF=int(imm_id)))

        db.flush()
    except Exception:
        logger.exception(
            "_ensure_arrete_document: échec création document pour arrêté %s",
            numero_arrete,
        )
        raise


def _build_phase3_crm_payload(
    arrete_numero: str,
    imms: list,
    pers: list,
    companies: list,
    arrete_updates: dict,
    extractor: str,
    run_id: str,
) -> dict:
    """
    Convertit les entités extraites par Phase 3 (ExtractedImmeuble,
    ExtractedPerson, companies dicts) en payload compatible saveArrete.php.
    """
    immeubles_payload: list[dict] = []
    contacts_payload:  list[dict] = []
    companies_payload: list[dict] = []

    for imm in imms:
        immeubles_payload.append({
            "adresse":              imm.adresse or None,
            "codePostal":           imm.code_postal or None,
            "ville":                imm.commune or None,
            "departement":          imm.departement or None,
            "referenceCadastrale1": (imm.ref_cad[:50] if imm.ref_cad else None),
            "lot":                  (
                ("Lot n° " + imm.lots_num[0] if len(imm.lots_num) == 1
                 else "Lots n° " + ", ".join(imm.lots_num))
                if imm.lots_num else ("immeuble" if not imm.logement else imm.logement[:255])
            ),
            "adresse2":             imm.logement or None,
            "commentaire":          "\n".join(filter(None, [
                f"Dossier: {imm.dossier}" if imm.dossier else "",
                f"Propriétaire: {imm.proprietaire}" if imm.proprietaire else "",
                f"RCS: {imm.rcs}" if imm.rcs else "",
                f"Siège: {imm.siege}" if imm.siege else "",
                f"Occupants: {imm.occupants}" if imm.occupants else "",
            ])).strip() or None,
            "confidence":           float(imm.confidence),
            "sourceExcerpt":        (imm.excerpt or "")[:500],
        })

    for idx, p in enumerate(pers):
        contacts_payload.append({
            "civilite":       (p.civilite or "")[:20],
            "prenom":         (p.prenom or "")[:255],
            "nom":            (p.nom or "")[:255],
            "tel":            (getattr(p, "tel", None) or "")[:30],
            "email":          (getattr(p, "email", None) or "")[:255],
            "role":           _role_to_ui(p.role),
            "indexImmeubles": [0] if immeubles_payload else [],
        })

    for comp_entry in companies[:20]:
        if isinstance(comp_entry, dict):
            comp_name = comp_entry.get("nom") or ""
            comp_contacts_gerants: list[int] = []
            gerant_name = comp_entry.get("gerant")
            if gerant_name:
                for ci, cp in enumerate(contacts_payload):
                    if cp.get("nom") and gerant_name.endswith(cp["nom"]):
                        comp_contacts_gerants.append(ci)
                        break

            companies_payload.append({
                "name":                 comp_name[:255],
                "businessPhone":        (comp_entry.get("tel") or "")[:30],
                "email":                (comp_entry.get("email") or "")[:255],
                "numeroSiret":          (comp_entry.get("siret") or "")[:14],
                "numeroRCS":            (comp_entry.get("rcs") or "")[:50],
                "businessLine1":        (immeubles_payload[0]["adresse"] if immeubles_payload else "") or "",
                "businessPostal":       (immeubles_payload[0]["codePostal"] if immeubles_payload else "") or "",
                "businessCity":         (immeubles_payload[0]["ville"] if immeubles_payload else "") or "",
                "role":                 _company_liaison_label(comp_entry.get("role")),
                "indexImmeubles":       [0] if immeubles_payload else [],
                "indexContactsGerants": comp_contacts_gerants,
            })

    from app.services.crm_save_arrete_service import build_payload_from_phase3
    return build_payload_from_phase3(
        arrete_numero,
        arrete_updates=arrete_updates,
        immeubles=immeubles_payload,
        contacts=contacts_payload,
        companies=companies_payload,
        extractor=extractor,
        run_id=run_id,
    )


def extract_from_arrete_text(
    db,
    *,
    arrete_numero: str,
    pdf_text: str,
    run_id: str,
    extractor: str = "phase3_inline_v1",
    commune_nom: str | None = None,
    code_insee: str | None = None,
    ai_data: dict[str, Any] | None = None,
) -> dict[str, int]:
    """
    Extraction Phase 3 "inline" (appelée depuis Phase 2).
    Très rapide (regex/heuristiques), idempotent (get-or-create + liens).
    """
    text = pdf_text or ""

    # Base robuste: extraction regex/heuristiques, puis enrichissement IA par fusion.
    imms: list[ExtractedImmeuble] = _extract_immeubles(text)
    pers: list[ExtractedPerson] = _extract_personnes(text)
    companies: list = []  # list of dicts {nom, tel, email} or legacy strings
    imm_addr_seen = {_norm_key(i.adresse) for i in imms if (i.adresse or "").strip()}
    person_seen = {
        f"{_norm_key(p.role)}|{_norm_key(p.civilite or '')}|{_norm_key(p.prenom or '')}|{_norm_key(p.nom)}"
        for p in pers
        if (p.nom or "").strip()
    }
    company_seen: set[str] = set()

    if ai_data and isinstance(ai_data, dict):
        try:
            # ── Immeuble / adresse ─────────────────────────────────────────
            # Nouveau schéma: adresse_immeuble, code_postal, ville (champs de premier niveau)
            # Ancien schéma fallback: adresse + autres_infos.code_postal/ville
            ai_addr = norm_text(str(ai_data.get("adresse_immeuble") or ai_data.get("adresse") or "")).strip(" ,;.")
            autres = ai_data.get("autres_infos") if isinstance(ai_data.get("autres_infos"), dict) else {}
            if ai_addr:
                # Priorité aux champs de premier niveau (nouveau schéma), puis fallback autres_infos
                cp = norm_text(str(ai_data.get("code_postal") or (autres or {}).get("code_postal") or "")).strip()
                ville = norm_text(str(ai_data.get("ville") or (autres or {}).get("ville") or "")).strip()
                if not cp or not ville:
                    cp2, ville2 = _extract_cp_city(ai_addr)
                    cp = cp or (cp2 or "")
                    ville = ville or (ville2 or "")
                cp = cp or None
                ville = ville or None

                addr_key = _norm_key(ai_addr)
                if addr_key and addr_key not in imm_addr_seen:
                    # Extraire les données enrichies depuis autres_infos
                    _autres = autres or {}
                    # Numéros de lots de copropriété
                    _ai_lots_raw = _autres.get("lots_concernes") or []
                    if isinstance(_ai_lots_raw, str):
                        _ai_lots_raw = [_ai_lots_raw]
                    ai_lots_tuple: tuple[str, ...] = tuple(
                        str(x).strip() for x in _ai_lots_raw if str(x).strip().isdigit()
                    )
                    # Référence cadastrale (priorité à "references_cadastrales", fallback "ref_cad")
                    ai_ref_cad = (
                        norm_text(str(_autres.get("references_cadastrales") or _autres.get("ref_cad") or "")).strip() or None
                    )
                    # Détail bâtiment / logement
                    ai_batiment = norm_text(str(_autres.get("batiment_detail") or "")).strip() or None

                    imms.append(
                        ExtractedImmeuble(
                            adresse=ai_addr,
                            code_postal=cp,
                            commune=(ville or commune_nom),
                            departement=None,
                            ref_cad=ai_ref_cad,
                            dossier=None,
                            proprietaire=None,
                            rcs=None,
                            siege=None,
                            occupants=None,
                            logement=ai_batiment,
                            type_batiment=None,
                            excerpt=("IA: " + (norm_text(str(ai_data.get("immeuble") or ""))[:200] or "adresse détectée")).strip(),
                            lots_num=ai_lots_tuple,
                            confidence=0.95,
                        )
                    )
                    imm_addr_seen.add(addr_key)

            # ── Contacts personnes ──────────────────────────────────────────
            ai_people = ai_data.get("contacts_personnes")
            if isinstance(ai_people, list):
                for entry in ai_people[:20]:
                    # Nouveau format structuré: dict {civilite, prenom, nom, role}
                    # Ancien format fallback: string "Jean DUPONT"
                    if isinstance(entry, dict):
                        nom = norm_text(str(entry.get("nom") or "")).strip(" ,;.")
                        prenom = norm_text(str(entry.get("prenom") or "")).strip(" ,;.") or None
                        civilite = (entry.get("civilite") or "").strip() or None
                        role = (entry.get("role") or entry.get("rôle") or "").strip().upper() or "PROPRIETAIRE"
                        tel_ai = (entry.get("tel") or entry.get("telephone") or "").strip() or None
                        email_ai = (entry.get("email") or "").strip() or None
                        # Relation/lien de la personne (ex: "fils du propriétaire", "représentant légal")
                        relation_ai = norm_text(str(entry.get("relation") or "")).strip(" ,;.") or None
                        # Cabinet d'appartenance (ex: "président du Cabinet X")
                        cabinet_ai = norm_text(str(entry.get("cabinet") or "")).strip(" ,;.") or None
                        if cabinet_ai:
                            cabinet_key = _norm_key(cabinet_ai)
                            if cabinet_key and cabinet_key not in company_seen:
                                companies.append({"nom": cabinet_ai[:255], "tel": None, "email": None,
                                                  "role": role.lower(), "gerant": None, "titre_gerant": None,
                                                  "siret": None, "rcs": None})
                                company_seen.add(cabinet_key)
                        # Normaliser civilité
                        if civilite:
                            civ_map = {"m": "M.", "m.": "M.", "mr": "M.", "mr.": "M.",
                                       "monsieur": "M.", "mme": "Mme", "mme.": "Mme",
                                       "madame": "Mme", "mlle": "Mlle", "mademoiselle": "Mlle"}
                            civilite = civ_map.get(civilite.lower().rstrip("."), civilite)[:20]
                        # Vérifier que la civilité n'est pas collée dans nom ou prénom
                        for field_name in ("nom", "prenom"):
                            val = nom if field_name == "nom" else prenom
                            if val:
                                m_civ = re.match(r"^(M\.?|Mr\.?|Mme\.?|Mlle\.?|Monsieur|Madame)\s+", val, re.IGNORECASE)
                                if m_civ:
                                    if not civilite:
                                        civilite = civ_map.get(m_civ.group(1).lower().rstrip("."), m_civ.group(1))[:20]
                                    val = val[m_civ.end():].strip()
                                    if field_name == "nom":
                                        nom = val
                                    else:
                                        prenom = val or None
                    elif isinstance(entry, str):
                        n = norm_text(str(entry or "")).strip(" ,;.")
                        if not n:
                            continue
                        # Extraire civilité si présente
                        civilite = None
                        tel_ai = None
                        email_ai = None
                        relation_ai = None
                        # Parser les champs clé=valeur si format structuré
                        kv_p: dict[str, str] = {}
                        if "=" in n and ";" in n:
                            for part in n.split(";"):
                                if "=" in part:
                                    k, _, v = part.partition("=")
                                    kv_p[k.strip().lower()] = v.strip()
                            if kv_p:
                                n = kv_p.get("nom") or kv_p.get("prenom", "") + " " + kv_p.get("nom", "")
                                n = norm_text(n.strip(" ,;."))
                                tel_ai = kv_p.get("tel") or None
                                email_ai = kv_p.get("email") or None
                                relation_ai = kv_p.get("relation") or None
                                civilite = kv_p.get("civilite") or None
                        m_civ = re.match(r"^(M\.?|Mr\.?|Mme\.?|Mlle\.?|Monsieur|Madame|Mademoiselle)\s+", n, re.IGNORECASE)
                        if m_civ:
                            civ_map = {"m": "M.", "m.": "M.", "mr": "M.", "mr.": "M.",
                                       "monsieur": "M.", "mme": "Mme", "mme.": "Mme",
                                       "madame": "Mme", "mlle": "Mlle", "mademoiselle": "Mlle"}
                            civilite = civ_map.get(m_civ.group(1).lower().rstrip("."), m_civ.group(1))[:20]
                            n = n[m_civ.end():].strip()
                        prenom, nom = _split_person_name_fr(n)
                        role = kv_p.get("role", "").upper() if kv_p else "PROPRIETAIRE"
                    else:
                        continue

                    if not nom or not _is_plausible_person_name(nom):
                        continue
                    # Normaliser le rôle
                    role_map = {"proprietaire": "PROPRIETAIRE", "occupant": "OCCUPANT",
                                "locataire": "LOCATAIRE", "syndic": "SYNDIC",
                                "gestionnaire": "GESTIONNAIRE", "usufruitier": "USUFRUITIER",
                                "nu-proprietaire": "NUS_PROPRIETAIRE",
                                "contact proprietaire": "CONTACT_PROPRIETAIRE",
                                "contact propriétaire": "CONTACT_PROPRIETAIRE",
                                "fils du proprietaire": "CONTACT_PROPRIETAIRE",
                                "representant": "REPRESENTANT", "représentant": "REPRESENTANT",
                                "mandataire": "MANDATAIRE", "heritier": "HERITIER",
                                "architecte": "ARCHITECTE", "expert": "EXPERT",
                                "entreprise": "ENTREPRISE_TRAVAUX", "maitre d'ouvrage": "PROPRIETAIRE",
                                "maître d'ouvrage": "PROPRIETAIRE"}
                    role = role_map.get(role.lower().strip(), role.upper()) if role else "PROPRIETAIRE"

                    # Enrichir l'excerpt avec la relation si elle apporte une info
                    excerpt_parts = [f"IA: {role.lower()} détecté"]
                    if relation_ai:
                        excerpt_parts.append(f"relation: {relation_ai}")
                    excerpt_str = " | ".join(excerpt_parts)

                    person_key = f"{_norm_key(role)}|{_norm_key(civilite or '')}|{_norm_key(prenom or '')}|{_norm_key(nom)}"
                    if person_key in person_seen:
                        continue
                    pers.append(
                        ExtractedPerson(
                            role=role,
                            nom=nom[:255],
                            prenom=(prenom[:255] if prenom else None),
                            civilite=civilite,
                            source="IA",
                            kind="PERSON",
                            excerpt=excerpt_str[:500],
                            confidence=0.9,
                            tel=(tel_ai[:50] if tel_ai else None),
                            email=(email_ai[:255] if email_ai else None),
                        )
                    )
                    person_seen.add(person_key)

            # ── Contacts entreprises (création en wbccgroup_company) ─────────
            ai_companies = ai_data.get("contacts_entreprises")
            if isinstance(ai_companies, list):
                for entry in ai_companies[:20]:
                    # Format structuré: dict {nom, role, gerant, titre_gerant, tel, email}
                    # Format string: "nom=...; role=...; gerant=...; titre_gerant=...; tel=...; email=..."
                    gerant_name: str | None = None
                    titre_gerant: str | None = None
                    comp_role: str | None = None

                    comp_siret: str | None = None
                    comp_rcs: str | None = None

                    if isinstance(entry, dict):
                        n = norm_text(str(entry.get("nom") or entry.get("name") or "")).strip(" ,;.")
                        comp_tel = (entry.get("tel") or entry.get("telephone") or "").strip() or None
                        comp_email = (entry.get("email") or "").strip() or None
                        comp_role = (entry.get("role") or entry.get("rôle") or "").strip() or None
                        gerant_name = norm_text(str(entry.get("gerant") or entry.get("gérant") or "")).strip(" ,;.") or None
                        titre_gerant = norm_text(str(entry.get("titre_gerant") or entry.get("titre") or "")).strip(" ,;.") or None
                        comp_siret = (entry.get("siret") or entry.get("siren") or "").strip() or None
                        comp_rcs = (entry.get("rcs") or entry.get("rcs_ville") or "").strip() or None
                    elif isinstance(entry, str):
                        # Parser le format "nom=...; role=...; gerant=...; siret=...; rcs=...; ..."
                        n = norm_text(str(entry or "")).strip(" ,;.")
                        comp_tel = None
                        comp_email = None
                        # Essayer de parser les champs clé=valeur
                        kv: dict[str, str] = {}
                        for part in entry.split(";"):
                            if "=" in part:
                                k, _, v = part.partition("=")
                                kv[k.strip().lower()] = v.strip()
                        if kv:
                            n = norm_text(kv.get("nom") or kv.get("name") or n).strip(" ,;.")
                            comp_tel = kv.get("tel") or kv.get("telephone") or None
                            comp_email = kv.get("email") or None
                            comp_role = kv.get("role") or kv.get("rôle") or None
                            gerant_name = norm_text(kv.get("gerant") or kv.get("gérant") or "").strip(" ,;.") or None
                            titre_gerant = norm_text(kv.get("titre_gerant") or kv.get("titre") or "").strip(" ,;.") or None
                            comp_siret = kv.get("siret") or kv.get("siren") or None
                            comp_rcs = kv.get("rcs") or kv.get("rcs_ville") or None
                    else:
                        continue

                    # Normaliser le SIRET (supprimer espaces)
                    if comp_siret:
                        comp_siret = re.sub(r"[\s\.]", "", comp_siret)
                        if not (comp_siret.isdigit() and len(comp_siret) in (9, 14)):
                            comp_siret = None

                    company_key = _norm_key(n)
                    if n and company_key and company_key not in company_seen:
                        companies.append({
                            "nom": n[:255],
                            "tel": comp_tel,
                            "email": comp_email,
                            "role": comp_role,
                            "gerant": gerant_name[:255] if gerant_name else None,
                            "titre_gerant": titre_gerant[:100] if titre_gerant else None,
                            "siret": comp_siret,
                            "rcs": comp_rcs[:100] if comp_rcs else None,
                        })
                        company_seen.add(company_key)

                    # Si le gérant est mentionné, l'ajouter aussi comme contact personne physique
                    if gerant_name and _is_plausible_person_name(gerant_name):
                        prenom_g, nom_g = _split_person_name_fr(gerant_name)
                        role_g = (titre_gerant or "GESTIONNAIRE").upper()
                        person_key_g = f"{_norm_key(role_g)}||{_norm_key(prenom_g or '')}|{_norm_key(nom_g or gerant_name)}"
                        if person_key_g not in person_seen:
                            pers.append(
                                ExtractedPerson(
                                    role=role_g[:100],
                                    nom=(nom_g or gerant_name)[:255],
                                    prenom=(prenom_g[:255] if prenom_g else None),
                                    civilite=None,
                                    source="IA",
                                    kind="PERSON",
                                    excerpt=f"IA: {titre_gerant or 'gérant'} de {n}",
                                    confidence=0.85,
                                )
                            )
                            person_seen.add(person_key_g)
        except Exception:
            # Si l'IA renvoie un format inattendu, on conserve au moins les extractions regex.
            pass

    # Règle métier demandée: un seul immeuble par arrêté.
    imms = _pick_primary_immeuble(imms)

    # Ajouter des contacts à partir des infos immeuble (occupants, "chez M./Mme ...")
    for imm in imms:
        pers.extend(_extract_people_from_immeuble_context(imm))

    arrete = db.query(WbccArrete).filter(WbccArrete.numeroArrete == arrete_numero).first()
    if not arrete:
        return {"immeubles_created": 0, "contacts_created": 0, "links_created": 0, "history_inserted": 0}

    # ── Extraire les métadonnées de l'arrêté (sans écrire en DB encore) ──
    arrete_updates: dict[str, str] = {}

    type_autorite = None
    if ai_data and isinstance(ai_data, dict):
        type_autorite = (ai_data.get("autorite_type") or "").strip() or None
    if not type_autorite:
        type_autorite = _extract_type_autorite(text)
    if type_autorite and not arrete.autoriteType:
        arrete_updates["autoriteType"] = type_autorite[:50]

    autorite_emettrice = None
    if ai_data and isinstance(ai_data, dict):
        autorite_emettrice = (ai_data.get("autorite_signataire") or "").strip() or None
    if not autorite_emettrice:
        autorite_emettrice = _extract_autorite_emettrice(text)
    if autorite_emettrice and not arrete.autoriteEmettrice:
        arrete_updates["autoriteEmettrice"] = autorite_emettrice[:255]

    departement = _extract_departement_from_arrete(text, code_insee=code_insee)
    if departement and not arrete.departementArrete:
        arrete_updates["departementArrete"] = departement[:100]

    commune = _extract_commune_from_arrete(text, commune_nom=commune_nom)
    if commune and not arrete.communeArrete:
        arrete_updates["communeArrete"] = commune[:100]

    # ── CRM centralisé : envoi du payload structuré au CRM PHP ───────────
    if settings.crm_api_only and not settings.gestion_php_base_url:
        raise RuntimeError(
            "Phase3: gestion_php_base_url requis quand crm_api_only=true"
        )

    if settings.gestion_php_base_url:
        try:
            import asyncio as _aio
            from app.services.crm_save_arrete_service import save_arrete_to_crm

            payload = _build_phase3_crm_payload(
                arrete_numero=arrete_numero,
                imms=imms, pers=pers, companies=companies,
                arrete_updates=arrete_updates,
                extractor=extractor, run_id=run_id,
            )
            crm_result = _aio.run(save_arrete_to_crm(payload))

            if crm_result.ok:
                logger.info(
                    "Phase3 → CRM OK arrete=%s id=%s imm=%d con=%d comp=%d",
                    arrete_numero, crm_result.id_arrete,
                    len(crm_result.id_immeubles),
                    len(crm_result.id_contacts),
                    len(crm_result.id_companies),
                )
                return {
                    "immeubles_created": len(crm_result.id_immeubles),
                    "contacts_created":  len(crm_result.id_contacts),
                    "links_created":     len(crm_result.id_immeubles) + len(crm_result.id_contacts),
                    "history_inserted":  1 if crm_result.ok else 0,
                }

            if crm_result.skipped and settings.crm_api_only:
                raise RuntimeError(
                    "Phase3: CRM non configuré (saveArrete skipped) en mode crm_api_only=true"
                )
            if not crm_result.skipped:
                if settings.crm_api_only:
                    raise RuntimeError(f"Phase3 CRM échoué: {crm_result.error}")
                logger.warning(
                    "Phase3 CRM échoué pour %s : %s — fallback local",
                    arrete_numero, crm_result.error,
                )
        except Exception:
            if settings.crm_api_only:
                logger.exception("Phase3 CRM call failed for %s (mode API-only)", arrete_numero)
                raise
            logger.exception("Phase3 CRM call failed for %s — fallback local", arrete_numero)

    if settings.crm_api_only:
        raise RuntimeError(
            f"Phase3: impossible de persister l'arrêté {arrete_numero} via API CRM"
        )

    # ── Fallback : persistance locale directe (code historique) ──────────
    # Appliquer les metadata updates sur l'objet arrete SQLAlchemy
    if arrete_updates:
        for k, v in arrete_updates.items():
            setattr(arrete, k, v)
        db.flush()

    immeubles_created = 0
    contacts_created = 0
    links_created = 0
    history_saved = 0

    imm_ids: list[int] = []
    contact_ids: list[int] = []   # pour _ensure_arrete_document
    company_ids: list[int] = []   # pour _ensure_arrete_document

    for imm in imms:
        imm_id, created = _get_or_create_wbcc_immeuble(db, imm=imm)
        if created:
            immeubles_created += 1
        imm_ids.append(int(imm_id))

        # Copropriétaires list/table extraction (often present in "ARTICLE" pages)
        # Best effort: run once per immeuble in this arrêté.
        try:
            _persist_coproprietaires_from_text(db, id_immeuble=int(imm_id), pdf_text=pdf_text)
        except Exception:
            pass

        # Fallback owners in articles (when header block doesn't list them)
        try:
            if not (imm.proprietaire or "").strip():
                _persist_proprietaires_from_text(db, id_immeuble=int(imm_id), pdf_text=pdf_text)
        except Exception:
            pass

        # Lien wbccgroup_arrete_immeuble (si non existant)
        link = (
            db.query(WbccArreteImmeuble)
            .filter(WbccArreteImmeuble.idArreteF == arrete.idArrete, WbccArreteImmeuble.idImmeubleF == imm_id)
            .first()
        )
        if link is None:
            db.add(
                WbccArreteImmeuble(
                    idArreteF=int(arrete.idArrete),
                    idImmeubleF=int(imm_id),
                    confidence=float(imm.confidence),
                    sourceExcerpt=imm.excerpt,
                    extractor=extractor,
                )
            )
            links_created += 1

    for p in pers:
        # Si l'arrêté concerne un seul immeuble, on peut au moins renseigner l'adresse de référence
        # (sans écraser une adresse spécifique déjà extraite ailleurs).
        imm_id_for_contact = imm_ids[0] if len(imm_ids) == 1 else None
        adr_for_contact = (imms[0].adresse if (imms and imm_id_for_contact is not None) else None) or None
        cp_for_contact = (imms[0].code_postal if (imms and imm_id_for_contact is not None) else None) or None
        ville_for_contact = (imms[0].commune if (imms and imm_id_for_contact is not None) else None) or None

        c_pk, created = _get_or_create_wbcc_contact(
            db,
            person=p,
            address=adr_for_contact,
            cp=cp_for_contact,
            city=ville_for_contact,
        )
        if created:
            contacts_created += 1
        if c_pk and int(c_pk) not in contact_ids:
            contact_ids.append(int(c_pk))

        # Choix: associer le contact au 1er immeuble si unique
        if imm_id_for_contact is not None:
            # Table WBCC wbccgroup_contact_immeuble (existe déjà)
            wci = (
                db.query(WbccContactImmeuble)
                .filter(WbccContactImmeuble.idImmeubleF == imm_id_for_contact, WbccContactImmeuble.idContactF == c_pk)
                .first()
            )
            if wci is None:
                numero_ci = sha256_hex(f"{imm_id_for_contact}|{c_pk}")[:50]
                db.add(
                    WbccContactImmeuble(
                        numeroContactImmeuble=numero_ci,
                        idImmeubleF=int(imm_id_for_contact),
                        idContactF=int(c_pk),
                        liaison=_role_to_ui(p.role),
                    )
                )
                links_created += 1

        # Historique optionnel
        if _maybe_add_history(
            db,
            action=settings.wbcc_history_action_contact,
            arrete_numero=arrete_numero,
            id_contact=int(c_pk),
            id_immeuble=imm_id_for_contact,
        ):
            history_saved += 1

    # Entreprises IA (si disponibles) : création wbccgroup_company + liaison au 1er immeuble si unique
    if companies:
        imm_id_for_company = imm_ids[0] if len(imm_ids) == 1 else None
        if imm_id_for_company is not None:
            cp_for_company = (imms[0].code_postal if imms else None) or None
            ville_for_company = (imms[0].commune if imms else None) or None
            adr_for_company = (imms[0].adresse if imms else None) or None

            for comp_entry in companies[:20]:
                # companies peut contenir des dicts {nom, tel, email, siret, rcs} ou des strings (legacy)
                if isinstance(comp_entry, dict):
                    comp_name = comp_entry.get("nom") or ""
                    comp_tel_entry = comp_entry.get("tel")
                    comp_email_entry = comp_entry.get("email")
                    comp_siret_entry = comp_entry.get("siret")
                    comp_rcs_entry = comp_entry.get("rcs")
                    comp_role_raw = comp_entry.get("role")
                else:
                    comp_name = str(comp_entry)
                    comp_tel_entry = None
                    comp_email_entry = None
                    comp_siret_entry = None
                    comp_rcs_entry = None
                    comp_role_raw = None
                liaison_label = _company_liaison_label(
                    str(comp_role_raw).strip() if comp_role_raw else None
                )
                id_company, _created_c = _get_or_create_wbcc_company(
                    db,
                    name=comp_name,
                    adresse=adr_for_company,
                    code_postal=cp_for_company,
                    ville=ville_for_company,
                    tel=comp_tel_entry,
                    email=comp_email_entry,
                    siret=comp_siret_entry,
                    rcs=comp_rcs_entry,
                    import_category=liaison_label,
                )
                if not id_company:
                    continue

                if int(id_company) not in company_ids:
                    company_ids.append(int(id_company))

                existing_link = (
                    db.query(WbccCompanyImmeuble)
                    .filter(
                        WbccCompanyImmeuble.idCompanyF == int(id_company),
                        WbccCompanyImmeuble.idImmeubleF == int(imm_id_for_company),
                    )
                    .first()
                )
                if existing_link is None:
                    numero_ci = sha256_hex(f"{id_company}|{imm_id_for_company}")[:50]
                    db.add(
                        WbccCompanyImmeuble(
                            numeroCompanyImmeuble=numero_ci,
                            idCompanyF=int(id_company),
                            idImmeubleF=int(imm_id_for_company),
                            liaison=liaison_label,
                        )
                    )
                    links_created += 1

    # Enregistrer l'arrêté comme document et lier contacts + sociétés + immeubles
    if contact_ids or company_ids or imm_ids:
        _ensure_arrete_document(
            db,
            arrete=arrete,
            contact_ids=contact_ids,
            company_ids=company_ids,
            immeuble_ids=imm_ids,
        )

    return {
        "immeubles_created": immeubles_created,
        "contacts_created": contacts_created,
        "links_created": links_created,
        "history_inserted": history_saved,
    }


def run_phase3(
    limit: int | None = None,
    only_today: bool = False,
    *,
    region: str | None = None,
    departement: str | None = None,
    commune: str | None = None,
) -> dict[str, Any]:
    """
    Phase 3: extrait Immeubles + Contacts depuis `arretes.texte_integral`.
    
    Args:
        limit: Limite le nombre d'arrêtés à traiter
        only_today: Si True, ne traite que les arrêtés du jour (dateArrete = aujourd'hui)
        region: (optionnel) région à filtrer (ex: "Ile-de-France")
        departement: (optionnel) département à filtrer (ex: "Seine-Saint-Denis")
        commune: (optionnel) commune/ville à filtrer (ex: "Saint-Denis")
    """
    create_tables()
    run_id = sha256_hex(utcnow_iso())

    processed = 0
    immeubles_created = 0
    contacts_created = 0
    links_created = 0
    history_saved = 0
    cancelled = False

    # Ne pas écraser un job phase2 déjà en cours — phase3 peut être appelée inline
    if not job_state.to_dict()["running"]:
        job_state.start("phase3")
    own_job = job_state.to_dict()["phase"] == "phase3"

    try:
        with SessionLocal() as db:
            q = db.query(WbccArrete).filter(WbccArrete.texteIntegral.isnot(None))

            # Filtrer par date du jour si demandé
            if only_today:
                today = date.today()
                q = q.filter(WbccArrete.dateArrete == today)

            # Filtre région → liste de départements
            if region:
                deps = _departements_for_region(region)
                if deps:
                    q = q.filter(WbccArrete.departementArrete.in_(deps))

            # Filtre direct sur le département (nom complet)
            if departement:
                dep_norm = norm_text(departement)
                q = q.filter(func.lower(WbccArrete.departementArrete) == dep_norm)

            # Filtre sur la commune / ville
            if commune:
                com_norm = norm_text(commune)
                q = q.filter(func.lower(WbccArrete.communeArrete) == com_norm)

            if limit:
                q = q.limit(limit)

            arretes = q.all()
            total = len(arretes)
            for a in arretes:
                if job_state.is_cancelled():
                    cancelled = True
                    break
                processed += 1
                job_state.update_progress(
                    f"Phase 3 — arrêté {processed}/{total} ({a.numeroArrete or a.idArrete})"
                )
                res = extract_from_arrete_text(
                    db,
                    arrete_numero=a.numeroArrete,
                    pdf_text=a.texteIntegral or "",
                    run_id=run_id,
                    extractor="phase3_v1",
                )
                immeubles_created += int(res.get("immeubles_created") or 0)
                contacts_created += int(res.get("contacts_created") or 0)
                links_created += int(res.get("links_created") or 0)
                history_saved += int(res.get("history_inserted") or 0)

            db.commit()
    finally:
        if own_job:
            job_state.stop()

    return {
        "phase": 3,
        "run_id": run_id,
        "arretes_processed": processed,
        "immeubles_created": immeubles_created,
        "contacts_created": contacts_created,
        "links_created": links_created,
        "history_inserted": history_saved,
      }
