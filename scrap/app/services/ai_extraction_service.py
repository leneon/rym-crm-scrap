from __future__ import annotations

import json
import logging
import re
from datetime import date
from typing import Any, Dict

import requests

from app.core.settings import settings


logger = logging.getLogger("ai_extraction")


def sanitize_company_legal_name(name: str | None) -> str:
    """
    Réduit le bruit quand le LLM recopie une phrase entière au lieu de la seule dénomination sociale
    (ex. 'SCI X ayant son siège social au 12 rue…' -> 'SCI X').
    """
    if not name or not isinstance(name, str):
        return ""
    n = name.strip()
    if not n:
        return ""
    cut_phrases = (
        " ayant son siège social au ",
        " ayant son siège social à ",
        " ayant son siège au ",
        " dont le siège social est situé ",
        " dont le siège est situé ",
        ", siège social :",
        ", siège social au ",
        " domiciliée au ",
        " domicilié au ",
        " dont le siège social est établi ",
    )
    lower = n.lower()
    for p in cut_phrases:
        idx = lower.find(p)
        if idx > 0:
            n = n[:idx].strip(" ,;-")
            lower = n.lower()
    return n.strip(" ,;-")[:255]


def _coerce_plausible_date_iso(s: str) -> str:
    """Valide date_arrete AAAA-MM-JJ (rejette futur, années aberrantes OCR, trop anciennes)."""
    s = (s or "").strip()
    if not s:
        return ""
    try:
        d = date.fromisoformat(s[:10])
    except ValueError:
        return ""
    y = d.year
    today = date.today()
    # Pas de date strictement future (erreur OCR / confusion avec autre date du dossier)
    if d > today:
        return ""
    # Fenêtre réaliste pour un arrêté de bâti récent (évite 1800 / 2095)
    if y < 1990 or y > today.year:
        return ""
    return d.isoformat()


# ═══════════════════════════════════════════════════════════════════════
#  SCHÉMA JSON ATTENDU — contacts en format string structuré
# ═══════════════════════════════════════════════════════════════════════

# Schéma retourné PAR LE LLM (champs top-level stricts)
_LLM_JSON_SCHEMA: Dict[str, Any] = {
    "adresse": "",
    "contacts_personnes": [],
    "contacts_entreprises": [],
    "immeuble": "",
    "type_arrete": "",
    "autorite_signataire": "",
    "date_arrete": "",
    "reference_arrete": "",
    "autres_infos": {},
}

# Schéma complet retourné par extract_arrete_data (après post-traitement)
ARRETE_JSON_SCHEMA: Dict[str, Any] = {
    "adresse": "",
    "adresse_immeuble": "",  # alias de "adresse" pour rétrocompatibilité
    "code_postal": "",
    "ville": "",
    "contacts_personnes": [],    # liste de dicts {civilite, prenom, nom, role, tel, email, adresse_contact}
    "contacts_entreprises": [],  # liste de dicts {nom, role, tel, email, adresse_contact}
    "immeuble": "",
    "type_arrete": "",
    "autorite_type": "",         # calculé en post-traitement (PREFET / MAIRE / INCONNU)
    "autorite_signataire": "",
    "date_arrete": "",
    "reference_arrete": "",
    "autres_infos": {},
}


def _empty_result() -> dict[str, Any]:
    return json.loads(json.dumps(ARRETE_JSON_SCHEMA))


# ═══════════════════════════════════════════════════════════════════════
#  LISTE NOIRE — mots/phrases qui ne sont PAS des noms de contacts
# ═══════════════════════════════════════════════════════════════════════

_CONTACT_BLACKLIST_PATTERNS = [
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
    # Adresses / localisations (pas un nom)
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
    # Termes d'arrêté
    r"^le\s+(pr[ée]fet|maire|directeur)",
    r"^(monsieur|madame)\s+le\s+(pr[ée]fet|maire|directeur)",
    r"^article\s+\d",
    r"^vu\s+",
    r"^consid[ée]rant",
    r"^arr[êe]t[ée]",
]
_CONTACT_BLACKLIST_RE = re.compile(
    "|".join(f"(?:{p})" for p in _CONTACT_BLACKLIST_PATTERNS),
    re.IGNORECASE,
)


def _is_valid_contact_name(name: str | None) -> bool:
    """Vérifie qu'un nom de contact est valide (pas un terme juridique, une adresse, etc.)."""
    if not name or not isinstance(name, str):
        return False
    n = name.strip()
    if len(n) < 2 or len(n) > 100:
        return False
    if _CONTACT_BLACKLIST_RE.search(n):
        return False
    digit_count = sum(1 for c in n if c.isdigit())
    if digit_count > 3:
        return False
    alpha_count = sum(1 for c in n if c.isalpha())
    if alpha_count < 2:
        return False
    return True


def _normalize_civilite(civ: str | None) -> str | None:
    """Normalise la civilité."""
    if not civ:
        return None
    c = civ.strip().lower().rstrip(".")
    mapping = {
        "m": "M.",
        "mr": "M.",
        "monsieur": "M.",
        "mme": "Mme",
        "madame": "Mme",
        "mlle": "Mlle",
        "mademoiselle": "Mlle",
    }
    return mapping.get(c, civ.strip()[:20])


# ═══════════════════════════════════════════════════════════════════════
#  PARSING — contacts au format string "clé=valeur; clé=valeur; ..."
# ═══════════════════════════════════════════════════════════════════════

def _parse_contact_string(raw: str) -> dict[str, Any] | None:
    """
    Parse une chaîne de contact personne au format :
    "civilite=Monsieur; prenom=Jean; nom=DUPONT; role=propriétaire; tel=; email=; adresse="
    Retourne un dict {civilite, prenom, nom, role, tel, email, adresse_contact} ou None si invalide.
    """
    if not raw or not isinstance(raw, str):
        return None
    raw = raw.strip()

    # Format structuré clé=valeur
    if "=" in raw and ";" in raw:
        fields: dict[str, str] = {}
        for part in raw.split(";"):
            part = part.strip()
            if "=" in part:
                k, _, v = part.partition("=")
                fields[k.strip().lower()] = v.strip()

        nom = fields.get("nom", "").strip()
        if not _is_valid_contact_name(nom):
            return None

        prenom = fields.get("prenom", "").strip() or None
        civ_raw = fields.get("civilite", "").strip() or None
        civ = _normalize_civilite(civ_raw)
        role = fields.get("role", "").strip() or None
        tel = fields.get("tel", "").strip() or None
        email = fields.get("email", "").strip() or None
        adresse_contact = fields.get("adresse", "").strip() or None

        # Vérifier que la civilité n'est pas dans le nom ou prénom
        if prenom:
            m = re.match(r"^(M\.?|Mr\.?|Mme\.?|Mlle\.?|Monsieur|Madame)\s+", prenom, re.IGNORECASE)
            if m:
                if not civ:
                    civ = _normalize_civilite(m.group(1))
                prenom = prenom[m.end():].strip() or None
        if nom:
            m = re.match(r"^(M\.?|Mr\.?|Mme\.?|Mlle\.?|Monsieur|Madame)\s+", nom, re.IGNORECASE)
            if m:
                if not civ:
                    civ = _normalize_civilite(m.group(1))
                nom = nom[m.end():].strip()

        if not nom or not _is_valid_contact_name(nom):
            return None

        relation = fields.get("relation", "").strip() or None
        cabinet = fields.get("cabinet", "").strip() or None

        return {
            "civilite": civ,
            "prenom": prenom[:255] if prenom else None,
            "nom": nom[:255],
            "role": role[:255] if role else None,
            "relation": relation[:255] if relation else None,
            "cabinet": cabinet[:255] if cabinet else None,
            "tel": tel[:50] if tel else None,
            "email": email[:255] if email else None,
            "adresse_contact": adresse_contact[:500] if adresse_contact else None,
        }

    # Fallback: chaîne libre "Jean DUPONT" ou "M. Jean DUPONT"
    name = raw.strip()
    if not _is_valid_contact_name(name):
        return None

    civ = None
    m = re.match(r"^(M\.?|Mr\.?|Mme\.?|Mlle\.?|Monsieur|Madame|Mademoiselle)\s+", name, re.IGNORECASE)
    if m:
        civ = _normalize_civilite(m.group(1))
        name = name[m.end():].strip()

    parts = name.split()
    if len(parts) >= 2:
        if all(p.isupper() for p in parts if p.isalpha()):
            nom = parts[0]
            prenom = " ".join(parts[1:])
        elif parts[-1].isupper():
            prenom = " ".join(parts[:-1])
            nom = parts[-1]
        elif parts[0].isupper() and not parts[-1].isupper():
            nom = parts[0]
            prenom = " ".join(parts[1:])
        else:
            prenom = " ".join(parts[:-1])
            nom = parts[-1]
    else:
        prenom = None
        nom = name

    if not _is_valid_contact_name(nom):
        return None

    return {
        "civilite": civ,
        "prenom": prenom[:255] if prenom else None,
        "nom": nom[:255],
        "role": None,
        "relation": None,
        "cabinet": None,
        "tel": None,
        "email": None,
        "adresse_contact": None,
    }


def _normalize_siret(raw: str | None) -> str | None:
    """Normalise un numéro SIRET/SIREN : supprime espaces et tirets, valide longueur."""
    if not raw:
        return None
    digits = re.sub(r"[\s\.\-]", "", raw.strip())
    if len(digits) in (9, 14) and digits.isdigit():
        return digits
    return None


def _parse_company_string(raw: str) -> dict[str, Any] | None:
    """
    Parse une chaîne de contact entreprise au format :
    "nom=Cabinet IMMO-GESTION; role=syndic; siret=...; rcs=...; gerant=...; titre_gerant=...; tel=; email=; adresse="
    Retourne un dict {nom, role, siret, rcs, gerant, titre_gerant, tel, email, adresse_contact} ou None si invalide.
    """
    if not raw or not isinstance(raw, str):
        return None
    raw = raw.strip()

    if "=" in raw and ";" in raw:
        fields: dict[str, str] = {}
        for part in raw.split(";"):
            part = part.strip()
            if "=" in part:
                k, _, v = part.partition("=")
                fields[k.strip().lower()] = v.strip()

        name = fields.get("nom", "").strip()
        if not name or len(name) < 2:
            return None
        if _CONTACT_BLACKLIST_RE.search(name):
            return None
        name = sanitize_company_legal_name(name[:255])
        if not name or len(name) < 2:
            return None

        role = fields.get("role", "").strip() or None
        tel = fields.get("tel", "").strip() or None
        email = fields.get("email", "").strip() or None
        adresse_contact = fields.get("adresse", "").strip() or None
        siret = _normalize_siret(fields.get("siret", "").strip() or fields.get("siren", "").strip() or None)
        rcs = fields.get("rcs", "").strip() or None
        gerant = fields.get("gerant", "").strip() or fields.get("gérant", "").strip() or None
        titre_gerant = fields.get("titre_gerant", "").strip() or fields.get("titre", "").strip() or None

        return {
            "nom": name,
            "role": role[:255] if role else None,
            "siret": siret,
            "rcs": rcs[:100] if rcs else None,
            "gerant": gerant[:255] if gerant else None,
            "titre_gerant": titre_gerant[:100] if titre_gerant else None,
            "tel": tel[:50] if tel else None,
            "email": email[:255] if email else None,
            "adresse_contact": adresse_contact[:500] if adresse_contact else None,
        }

    # Fallback: chaîne libre
    name = raw.strip()
    if not name or len(name) < 2 or len(name) > 255:
        return None
    if _CONTACT_BLACKLIST_RE.search(name):
        return None

    return {
        "nom": sanitize_company_legal_name(name),
        "role": None,
        "siret": None,
        "rcs": None,
        "gerant": None,
        "titre_gerant": None,
        "tel": None,
        "email": None,
        "adresse_contact": None,
    }


def _clean_person_contact(raw: Any) -> dict[str, Any] | None:
    """
    Nettoie et valide un contact personne renvoyé par l'IA.
    Accepte une string structurée, une string libre, ou un dict.
    Retourne un dict {civilite, prenom, nom, role, tel, email, adresse_contact} ou None si invalide.
    """
    if isinstance(raw, str):
        return _parse_contact_string(raw)

    elif isinstance(raw, dict):
        nom = (raw.get("nom") or "").strip()
        if not _is_valid_contact_name(nom):
            return None
        prenom = (raw.get("prenom") or "").strip() or None
        civ_raw = raw.get("civilite") or raw.get("civilité") or None
        civ = _normalize_civilite(civ_raw)
        role = (raw.get("role") or raw.get("rôle") or "").strip() or None
        tel = (raw.get("tel") or raw.get("telephone") or "").strip() or None
        email = (raw.get("email") or "").strip() or None
        adresse_contact = (raw.get("adresse") or raw.get("adresse_contact") or "").strip() or None

        if prenom:
            m = re.match(r"^(M\.?|Mr\.?|Mme\.?|Mlle\.?|Monsieur|Madame)\s+", prenom, re.IGNORECASE)
            if m:
                if not civ:
                    civ = _normalize_civilite(m.group(1))
                prenom = prenom[m.end():].strip() or None
        if nom:
            m = re.match(r"^(M\.?|Mr\.?|Mme\.?|Mlle\.?|Monsieur|Madame)\s+", nom, re.IGNORECASE)
            if m:
                if not civ:
                    civ = _normalize_civilite(m.group(1))
                nom = nom[m.end():].strip()

        if not nom or not _is_valid_contact_name(nom):
            return None

        relation = (raw.get("relation") or "").strip() or None
        cabinet = (raw.get("cabinet") or "").strip() or None

        return {
            "civilite": civ,
            "prenom": prenom[:255] if prenom else None,
            "nom": nom[:255],
            "role": role[:255] if role else None,
            "relation": relation[:255] if relation else None,
            "cabinet": cabinet[:255] if cabinet else None,
            "tel": tel[:50] if tel else None,
            "email": email[:255] if email else None,
            "adresse_contact": adresse_contact[:500] if adresse_contact else None,
        }

    return None


def _clean_company_contact(raw: Any) -> dict[str, Any] | None:
    """Nettoie et valide un contact entreprise renvoyé par l'IA."""
    if isinstance(raw, str):
        return _parse_company_string(raw)

    elif isinstance(raw, dict):
        name = (raw.get("nom") or raw.get("name") or "").strip()
        if not name or len(name) < 2:
            return None
        if _CONTACT_BLACKLIST_RE.search(name):
            return None
        name = sanitize_company_legal_name(name[:255])
        if not name or len(name) < 2:
            return None
        role = (raw.get("role") or raw.get("rôle") or "").strip() or None
        tel = (raw.get("tel") or raw.get("telephone") or "").strip() or None
        email = (raw.get("email") or "").strip() or None
        adresse_contact = (raw.get("adresse") or raw.get("adresse_contact") or "").strip() or None
        siret = _normalize_siret(
            raw.get("siret") or raw.get("siren") or raw.get("siret_siren") or None
        )
        rcs = (raw.get("rcs") or raw.get("rcs_ville") or "").strip() or None
        gerant = (raw.get("gerant") or raw.get("gérant") or "").strip() or None
        titre_gerant = (raw.get("titre_gerant") or raw.get("titre") or "").strip() or None

        return {
            "nom": name,
            "role": role[:255] if role else None,
            "siret": siret,
            "rcs": rcs[:100] if rcs else None,
            "gerant": gerant[:255] if gerant else None,
            "titre_gerant": titre_gerant[:100] if titre_gerant else None,
            "tel": tel[:50] if tel else None,
            "email": email[:255] if email else None,
            "adresse_contact": adresse_contact[:500] if adresse_contact else None,
        }

    return None


# ═══════════════════════════════════════════════════════════════════════
#  DÉTECTION AUTORITÉ — analyse textuelle (post-traitement LLM)
# ═══════════════════════════════════════════════════════════════════════

def _detect_autorite_type(text: str, signataire: str) -> str:
    """
    Détermine le type d'autorité (PREFET ou MAIRE) en analysant le texte.
    Priorité: texte intégral > champ signataire.
    """
    t = (text or "").upper()[:5000]
    s = (signataire or "").upper()

    is_prefectoral = bool(re.search(r"ARR[ÊE]T[ÉE]\s+PR[ÉE]FECTORAL", t))
    has_prefet = bool(re.search(r"\bPR[ÉE]FET\b", t[:2000]))
    has_maire = bool(re.search(r"\bMAIRE\b", t[:2000]))

    if is_prefectoral:
        return "PREFET"

    if "PRÉFET" in s or "PREFET" in s:
        return "PREFET"

    if "MAIRE" in s or "MAIRIE" in s:
        return "MAIRE"

    header = t[:1500]
    if has_prefet and not has_maire:
        return "PREFET"
    if has_maire and not has_prefet:
        return "MAIRE"

    if has_prefet and has_maire:
        pos_prefet = header.find("PRÉFET") if "PRÉFET" in header else header.find("PREFET")
        pos_maire = header.find("MAIRE")
        if pos_prefet >= 0 and (pos_maire < 0 or pos_prefet < pos_maire):
            return "PREFET"
        return "MAIRE"

    return "INCONNU"


# ═══════════════════════════════════════════════════════════════════════
#  EXTRACTION CODE POSTAL / VILLE depuis une adresse
# ═══════════════════════════════════════════════════════════════════════

def _extract_cp_ville(adresse: str) -> tuple[str, str]:
    """
    Tente d'extraire le code postal et la ville depuis une adresse libre.
    Retourne (code_postal, ville) ou ("", "").
    """
    if not adresse:
        return "", ""
    # Pattern: 5 chiffres + éventuellement une ville
    m = re.search(r"\b(\d{5})\b\s*,?\s*([A-ZÀÂÄÉÈÊËÎÏÔÖÙÛÜÇ][A-ZÀ-Ü\s\-\']*)?", adresse, re.IGNORECASE)
    if m:
        cp = m.group(1)
        ville = (m.group(2) or "").strip().rstrip(",").strip()
        return cp, ville
    return "", ""


# ── Nettoyage d'adresse : supprime le texte parasite après l'adresse postale ──
_ADDR_NOISE_PATTERNS = [
    # Mots-clés indiquant du texte d'arrêté, pas une adresse
    r"\b(?:situ[ée]s?\s+hors|réalisation|branchement|travaux|désordres?|aparent|apparent)",
    r"\b(?:ARTICLE|Article|ARRETE|Arrêté|DEPARTEMENT|MAIRIE|EXTRAIT|REPUBLIQUE)",
    r"\b(?:Le commerce|Le logement|Cependant|le plancher|conformément)",
    r"\b(?:prescri|mesure|obligation|disposition|Page \d+|Annexe)",
    r"\b(?:en bon état|ne respecte pas|ne présente pas|est en)",
    r"----------",
]
_ADDR_NOISE_RE = re.compile("|".join(_ADDR_NOISE_PATTERNS), re.IGNORECASE)

# Pattern pour détecter la fin d'une adresse française (code postal + ville)
_ADDR_END_RE = re.compile(
    r"\b\d{5}\s+[A-ZÀÂÄÉÈÊËÎÏÔÖÙÛÜÇ][A-ZÀ-Üa-zà-ÿ\s\-\']{2,}",
    re.IGNORECASE,
)


def _sanitize_address(addr: str) -> str:
    """
    Nettoie une adresse extraite par l'IA en supprimant le texte parasite.
    Ex: '0873 Rue des Moulineaux situés hors agglomération e réalisation de branchement...'
    → '0873 Rue des Moulineaux'

    Ex: '78 Bd Victor Hugo, 92110 Clichy-la-Garenne, n°17 est en travaux...'
    → '78 Bd Victor Hugo, 92110 Clichy-la-Garenne'
    """
    if not addr:
        return addr
    addr = addr.strip()

    # Chercher la première occurrence de bruit
    m_noise = _ADDR_NOISE_RE.search(addr)
    if m_noise:
        # Couper juste avant le bruit
        cut_pos = m_noise.start()
        if cut_pos > 5:
            addr = addr[:cut_pos].rstrip(" ,;.\n\r\t")

    # Si l'adresse contient un code postal + ville, couper après la ville
    m_end = _ADDR_END_RE.search(addr)
    if m_end:
        # Prendre jusqu'à la fin du match + éventuellement quelques caractères ville
        end_pos = m_end.end()
        # Étendre pour capturer le reste du nom de ville (lettres, tirets, espaces)
        while end_pos < len(addr) and (addr[end_pos].isalpha() or addr[end_pos] in " -'"):
            end_pos += 1
        addr = addr[:end_pos].rstrip(" ,;.")

    # Limite stricte: une adresse française ne dépasse jamais 200 chars
    if len(addr) > 200:
        addr = addr[:200].rsplit(" ", 1)[0].rstrip(" ,;.")

    return addr.strip()


# ═══════════════════════════════════════════════════════════════════════
#  PROMPT IA — EXTRACTION STRUCTURÉE (prompt amélioré avec 9 exemples)
# ═══════════════════════════════════════════════════════════════════════

def extract_arrete_data(text: str) -> dict[str, Any]:
    """
    Utilise un LLM pour extraire des informations structurées depuis le texte intégral d'un arrêté.

    Retourne toujours un dict avec la structure ARRETE_JSON_SCHEMA.
    En cas d'erreur (clé manquante, appel réseau, JSON invalide), logge et renvoie un résultat vide.
    """
    api_key = settings.openai_api_key
    if not api_key:
        logger.warning("extract_arrete_data: aucune clé API LLM configurée (settings.openai_api_key)")
        return _empty_result()

    text = (text or "").strip()
    if not text:
        return _empty_result()

    system_prompt = """Tu es une IA experte en analyse juridique d'arrêtés municipaux et préfectoraux français, spécialisée dans les actes relatifs à la sécurité, à la salubrité et à la dangerosité du bâti.

Le texte source peut contenir des erreurs d'OCR, du bruit, des coupures de lignes, des mots tronqués ou des répétitions. Tu dois raisonner sur le sens juridique global du document, et pas seulement sur des mots-clés exacts.

PÉRIMÈRE MÉTIER (très important) :
- Tu travailles UNIQUEMENT pour un outil de prospection sur les arrêtés liés au BÂTI : péril, insalubrité, mise en sécurité, interdiction d'occuper, évacuation, fermeture ERP pour danger structurel/sécurité, etc.
- Si le document est hors périmètre (même s'il contient le mot « arrêté »), tu DOIS mettre "type_arrete": "" et laisser adresse / immeuble vides sauf si tu identifies clairement un bien immobilier visé par un acte du même ordre.
- Hors périmètre typique : marchés publics, commandes publiques, RH, voirie / circulation / stationnement, urbanisme général (PLU seul), subventions, élections, délégations de signature, finances, scolaire, culturel, attributions de stands, police du stationnement, arrêtés « cadre » sans bien identifié, etc.
- Ne confonds pas une « mise en demeure » dans un dossier de travaux publics ou un contrat avec une mise en demeure du Code de la construction et de l'habitation sur un immeuble d'habitation.

LOCALISATION DU BIEN (obligatoire pour tout acte métier) :
- Pour qu'un arrêté soit exploitable, le texte doit permettre d'identifier le BIEN immobilier concerné (immeuble, bâtiment, logement, local, copropriété, ERP avec adresse).
- "immeuble" : courte désignation du bien (ex. « Immeuble sis 12 rue X », « Logement 3e étage », « Commerce 22 rue Y »). Jamais vide si "type_arrete" est non vide, sauf impossibilité absolue de lecture.
- "adresse" : adresse postale du bien (numéro + voie + CP + ville si présents dans le texte). Si tu ne peux extraire AU MOINS une localisation exploitable (adresse complète ou partielle claire, ou désignation cadastrale + commune), alors "type_arrete" doit être "".
- Ne fabrique pas une adresse à partir du seul nom de la commune ou d'une voie sans numéro si le texte ne permet pas de rattacher l'acte à un lieu précis.

DATE DE L'ARRÊTÉ ("date_arrete") :
- Utilise UNIQUEMENT la date de SIGNATURE / d'ÉDITION de l'arrêté (souvent en tête : « Fait à …, le … »), au format ISO AAAA-MM-JJ.
- N'utilise PAS comme date d'arrêté : date d'un rapport d'expertise, d'une visite, d'une attestation de travaux, d'une réunion, d'un courrier annexé, d'une ancienne décision citée, ni une date illisible / incohérente.
- Si plusieurs dates : privilégie la date d'acte la plus clairement présentée comme date de l'arrêté.
- Si la date serait manifestement dans le futur par rapport à une lecture normale du document, ou une année absurde (ex. 2099, 1024), retourne "".

Tu dois extraire des informations structurées à partir du texte intégral d'un arrêté.

Règles générales :
- Tu dois répondre UNIQUEMENT avec un objet JSON valide.
- Tu ne dois JAMAIS ajouter de texte hors du JSON.
- Tu ne dois JAMAIS ajouter, supprimer ou renommer un champ top-level.
- Le JSON doit contenir EXACTEMENT ces champs top-level :
  - "adresse": string
  - "contacts_personnes": list
  - "contacts_entreprises": list
  - "immeuble": string
  - "type_arrete": string
  - "autorite_signataire": string
  - "date_arrete": string
  - "reference_arrete": string
  - "autres_infos": object
- Si une information est absente, douteuse ou introuvable, retourne :
  - "" pour les chaînes
  - [] pour les listes
  - {} pour les objets
- Les dates doivent être renvoyées au format ISO AAAA-MM-JJ quand c'est possible, sinon "".
- N'invente jamais une information absente du texte.
- Cohérence : si "type_arrete" est non vide, "immeuble" ET "adresse" ne doivent pas être tous deux vides (au moins l'un doit contenir une information de localisation extraite du texte).

Consignes de remplissage :
- "adresse" = adresse POSTALE UNIQUEMENT du bien visé par l'arrêté (numéro + voie + code postal + ville).
  IMPORTANT : NE PAS inclure de descriptions (travaux, désordres, articles de loi, prescriptions, etc.).
  Exemples corrects : "12 rue des Lilas, 92110 Clichy", "78 boulevard Victor Hugo 92110 Clichy-la-Garenne"
  Exemples INCORRECTS : "12 rue des Lilas situés hors agglomération réalisation de branchement...", "78 bd Victor Hugo le commerce est en bon état..."
  Si l'adresse est incomplète dans le texte, retourne uniquement ce qui est identifiable comme adresse postale.
- "immeuble" = désignation courte du bien visé (ex: "Immeuble sis 12 rue X", "Bâtiment A", "Commerce situé ...").
- "autorite_signataire" = autorité ou signataire identifiable dans le document.
- "reference_arrete" = numéro ou référence explicite de l'arrêté.
- "contacts_personnes" = liste de chaînes décrivant les personnes physiques utiles si elles sont présentes dans le texte (ex: propriétaire, occupant, syndic personne physique, mandataire, expert, membre de la famille, intermédiaire, signataire secondaire). Quand possible, formate chaque entrée ainsi :
  "civilite=...; prenom=...; nom=...; role=...; relation=...; cabinet=...; tel=...; email=...; adresse=..."
  - "role" = rôle dans l'acte ou vis-à-vis du bien (ex: "propriétaire", "occupant", "architecte", "gérant", "président").
  - "relation" = lien ou qualité de la personne par rapport au propriétaire ou au bien, s'il est précisé (ex: "fils du propriétaire", "représentant légal", "héritier", "mandataire des propriétaires", "conjoint"). Laisser vide si non mentionné.
  - "cabinet" = nom de la société ou du cabinet auquel la personne est rattachée dans le texte. Laisser vide si non mentionné.
  IMPORTANT : toute personne physique nommément désignée dans l'arrêté doit être capturée, même si son rôle est indirect (ex: un fils qui transmet des documents au nom du propriétaire reste un contact à saisir avec relation=fils du propriétaire).
- "contacts_entreprises" = liste de chaînes décrivant les personnes morales utiles si elles sont présentes dans le texte (ex: syndic, société, agence, bailleur, cabinet, maître d'œuvre, bureau d'études, entreprise de travaux). Quand possible, formate chaque entrée ainsi :
  "nom=...; role=...; gerant=...; titre_gerant=...; siret=...; rcs=...; tel=...; email=...; adresse=..."
  - "nom" = UNIQUEMENT la dénomination sociale ou raison sociale (ex: "SCI OSM", "CABINET IMMO-GESTION"). Ne JAMAIS recopier de phrases juridiques du type "ayant son siège social au…", "domiciliée au…", ni l'adresse du siège dans le champ nom (l'adresse du siège va dans adresse= si utile).
  - "role" = qualité dans l'acte : par ex. syndic, bailleur social, gestionnaire, entreprise de travaux, architecte (cabinet), représentant de copropriété, mairie (si personne morale communale), etc.
  - "gerant" = nom complet du gérant, président, directeur, responsable ou représentant légal de la structure mentionné dans le texte (ex: "Alexandre HAYMANN"). Laisser vide si non mentionné.
  - "titre_gerant" = titre ou fonction du gérant dans la structure (ex: "président", "gérant", "directeur", "représentant"). Laisser vide si non mentionné.
  - "siret" = numéro SIRET ou SIREN de la société, tel qu'il apparaît dans le texte (ex: "919 347 211 00014"). Laisser vide si non mentionné.
  - "rcs" = ville ou tribunal d'immatriculation au RCS, s'il est précisé (ex: "Pontoise", "Beauvais"). Laisser vide si non mentionné.
  IMPORTANT : si le texte mentionne "M. HAYMANN, président du Cabinet X", il faut créer DEUX entrées :
    - une dans "contacts_entreprises" : "nom=Cabinet X; role=...; gerant=Alexandre HAYMANN; titre_gerant=président; ..."
    - une dans "contacts_personnes" : "civilite=M.; prenom=Alexandre; nom=HAYMANN; role=président; cabinet=Cabinet X; ..."
  IMPORTANT : toute société, cabinet ou entreprise nommément désigné dans l'arrêté doit être capturé — y compris les entreprises de travaux, les bureaux d'études, les architectes en société, etc.
- "autres_infos" = informations utiles complémentaires, sans ajouter de nouveaux champs top-level. Tu peux y mettre par exemple :
  - "syndic"
  - "proprietaire"
  - "occupants"
  - "nature_danger"
  - "mesures_prescrites"
  - "travaux_demandes"
  - "urgence"
  - "base_legale"
  - "remediable_ou_irremediable"
  - "delai_execution"
  - "lots_concernes" : TRÈS IMPORTANT — liste des numéros de lots de copropriété mentionnés dans l'arrêté. Formats courants : "lot n° 80", "lot de copropriété n° 5", "lots n° 12, 13 et 45", "lot numéro 80", "le lot 80 de la copropriété", "n° de lot : 80", "lots 12 et 13". Chercher dans TOUT le document : en-tête, considérants, articles, annexes. Retourner uniquement les numéros (ex: ["80"], ["12", "13", "45"]). Retourner [] si aucun numéro de lot n'est explicitement mentionné.
  - "references_cadastrales" : référence cadastrale du bien visé (section + numéro de parcelle, ex: "CQ 39", "Section D Parcelle 146", "CE 21"). Extraire telle quelle depuis le texte. Retourner "" si absente.
  - "batiment_detail" : description précise du logement ou de la partie d'immeuble visée (ex: "Bâtiment C, 2ème cour, 4ème étage, porte face droite", "Appartement du 3ème étage", "Local commercial RDC"). Retourner "" si le bien visé est l'immeuble entier.

CONTACTS À EXCLURE (ne JAMAIS les inclure) :
- "vacant", "inconnu", "néant", "non identifié", "indéterminé"
- Termes juridiques : "Bonus Pater Familias", "in solidum", etc.
- Descriptions de qualité : "En qualité de syndic de copropriété"
- Adresses seules : "Situé au 86 rue Damrémont..."
- Autorités signataires (le Préfet, le Maire ne sont PAS des contacts à lister)
- Formules légales, articles de loi, considérants

Règles STRICTES pour "type_arrete" :
- "type_arrete" doit être soit "", soit UNE des valeurs EXACTES suivantes :
  - "PERIL_IMMINENT"
  - "PERIL_ORDINAIRE"
  - "INSALUBRITE"
  - "MISE_EN_SECURITE"
  - "INTERDICTION_OCCUPER"
  - "EVACUATION"
  - "MISE_EN_DEMEURE"
  - "FERMETURE_ADMIN"
- Tu ne dois JAMAIS renvoyer une autre valeur.
- Tu ne dois pas te baser uniquement sur les mots du titre. Tu dois analyser le contenu juridique, notamment :
  - les visas
  - les considérants
  - le dispositif ("ARRÊTE", "Article 1", etc.)
  - la mesure principale réellement décidée

Logique de classification :
1. Si le document concerne explicitement un péril grave et imminent, un risque immédiat d'effondrement ou un danger immédiat pour la sécurité des occupants ou des tiers :
   => "PERIL_IMMINENT"

2. Si le document concerne un péril, des désordres structurels ou une menace sur la solidité du bâti, mais sans caractère imminent explicite :
   => "PERIL_ORDINAIRE"

3. Si le document concerne l'insalubrité, l'insalubrité remédiable ou irrémédiable, l'impropriété à l'habitation pour cause sanitaire, hygiénique ou de santé publique :
   => "INSALUBRITE"

4. Si le document impose des mesures de sécurisation du bâtiment, des travaux de mise en sécurité, de purge, d'étaiement, de réparation ou de traitement du danger, sans qualification plus forte ou plus précise à retenir :
   => "MISE_EN_SECURITE"

5. Si la mesure principale est l'interdiction d'habiter, d'occuper, d'utiliser ou d'exploiter tout ou partie d'un bien, sans qu'une autre qualification plus précise ne doive être priorisée :
   => "INTERDICTION_OCCUPER"

6. Si la mesure principale est l'ordre d'évacuer, de quitter les lieux, d'évacuation immédiate ou de relogement urgent :
   => "EVACUATION"

7. Si la mesure principale est une injonction formelle ou une mise en demeure adressée au propriétaire, syndic, exploitant ou autre responsable pour faire cesser un danger, réaliser des travaux ou se conformer à une obligation :
   => "MISE_EN_DEMEURE"

8. Si la mesure principale est la fermeture administrative d'un établissement, local ou exploitation en raison d'un risque, danger ou non-conformité liée à la sécurité du bâti ou à l'occupation :
   => "FERMETURE_ADMIN"

Règles de priorité en cas d'acte mixte ou conjoint :
- Si le texte mentionne explicitement un "péril imminent", la valeur prioritaire est "PERIL_IMMINENT", même s'il existe aussi une évacuation ou une interdiction d'occuper.
- Si le texte mentionne explicitement un péril non imminent, la valeur prioritaire est "PERIL_ORDINAIRE", sauf si le caractère imminent est clairement établi.
- Si le texte mentionne explicitement une insalubrité remédiable ou irrémédiable, la valeur prioritaire est "INSALUBRITE", sauf si l'acte est clairement centré sur une évacuation immédiate sans autre qualification dominante.
- Si aucune qualification juridique principale n'est explicite, choisis la mesure administrative dominante réellement décidée dans le dispositif.
- Si le document parle du bâti dangereux mais que la décision principale est d'évacuer : "EVACUATION".
- Si le document parle du bâti dangereux mais que la décision principale est d'interdire l'occupation : "INTERDICTION_OCCUPER".
- Si le document parle du bâti dangereux mais que la décision principale est une injonction de travaux ou de mise en conformité : "MISE_EN_DEMEURE" ou "MISE_EN_SECURITE" selon le sens principal.
- Si le document n'appartient pas à cette famille d'actes relatifs à la dangerosité du bâti, à la sécurité de l'immeuble ou à la salubrité de l'habitat :
  => "type_arrete": ""

Important :
- Ne force pas un classement si le document est sans rapport avec le bâti dangereux.
- Les arrêtés électoraux, de délégation, de circulation, de bruit, de commerce (hors fermeture pour risque bâti), de finances, de personnel, de voirie, de stationnement, de marchés publics, etc. doivent avoir "type_arrete": "".
- Si tu hésites entre « un peu lié au bâti » et « pas le cœur de métier », choisis "type_arrete": ""."""

    examples = """
Exemple 1
---------
Texte d'arrêté (extrait) :
\"\"\"
ARRÊTÉ DE PÉRIL GRAVE ET IMMINENT
Considérant l'effondrement partiel du plancher et le risque immédiat pour les occupants,
Article 1 : l'immeuble sis 12 rue des Lilas est déclaré en péril grave et imminent.
Article 2 : l'évacuation immédiate des occupants est ordonnée.
\"\"\"

JSON attendu :
{
  "adresse": "12 rue des Lilas",
  "contacts_personnes": [],
  "contacts_entreprises": [],
  "immeuble": "Immeuble sis 12 rue des Lilas",
  "type_arrete": "PERIL_IMMINENT",
  "autorite_signataire": "",
  "date_arrete": "",
  "reference_arrete": "",
  "autres_infos": {
    "mesures_prescrites": ["évacuation immédiate"],
    "urgence": "immédiate"
  }
}

Exemple 2
---------
Texte d'arrêté (extrait) :
\"\"\"
ARRÊTÉ DE PÉRIL
Considérant que les façades présentent des fissures importantes et un risque de chute d'éléments,
Article 1 : l'immeuble situé 8 rue Victor-Hugo est placé sous arrêté de péril.
Article 2 : le propriétaire doit réaliser les travaux de réparation dans un délai de deux mois.
\"\"\"

JSON attendu :
{
  "adresse": "8 rue Victor-Hugo",
  "contacts_personnes": [],
  "contacts_entreprises": [],
  "immeuble": "Immeuble situé 8 rue Victor-Hugo",
  "type_arrete": "PERIL_ORDINAIRE",
  "autorite_signataire": "",
  "date_arrete": "",
  "reference_arrete": "",
  "autres_infos": {
    "travaux_demandes": ["réparation"],
    "delai_execution": "deux mois"
  }
}

Exemple 3
---------
Texte d'arrêté (extrait) :
\"\"\"
ARRÊTÉ D'INSALUBRITÉ IRRÉMÉDIABLE
Vu le rapport de l'ARS,
Article 1 : le logement situé 3 boulevard de la République, 95600 Eaubonne est déclaré insalubre irrémédiable.
Article 2 : l'habitation est impropre à l'occupation.
Syndic : Cabinet IMMO-GESTION.
\"\"\"

JSON attendu :
{
  "adresse": "3 boulevard de la République, 95600 Eaubonne",
  "contacts_personnes": [],
  "contacts_entreprises": ["nom=Cabinet IMMO-GESTION; role=syndic; tel=; email=; adresse="],
  "immeuble": "Logement situé 3 boulevard de la République",
  "type_arrete": "INSALUBRITE",
  "autorite_signataire": "",
  "date_arrete": "",
  "reference_arrete": "",
  "autres_infos": {
    "syndic": "Cabinet IMMO-GESTION",
    "remediable_ou_irremediable": "irrémédiable"
  }
}

Exemple 4
---------
Texte d'arrêté (extrait) :
\"\"\"
ARRÊTÉ DE MISE EN SÉCURITÉ
Considérant le danger causé par la chute possible d'éléments de façade de l'immeuble sis 44 avenue de la République, 93100 Montreuil,
Article 1 : le propriétaire est tenu de faire procéder sans délai à la purge et à la sécurisation de la façade.
\"\"\"

JSON attendu :
{
  "adresse": "44 avenue de la République, 93100 Montreuil",
  "contacts_personnes": [],
  "contacts_entreprises": [],
  "immeuble": "Immeuble sis 44 avenue de la République",
  "type_arrete": "MISE_EN_SECURITE",
  "autorite_signataire": "",
  "date_arrete": "",
  "reference_arrete": "",
  "autres_infos": {
    "travaux_demandes": ["purge", "sécurisation de la façade"]
  }
}

Exemple 5
---------
Texte d'arrêté (extrait) :
\"\"\"
Article 1 : il est interdit d'occuper les logements du bâtiment B sis 25 rue des Écoles jusqu'à la réalisation des travaux prescrits.
\"\"\"

JSON attendu :
{
  "adresse": "25 rue des Écoles",
  "contacts_personnes": [],
  "contacts_entreprises": [],
  "immeuble": "Bâtiment B sis 25 rue des Écoles",
  "type_arrete": "INTERDICTION_OCCUPER",
  "autorite_signataire": "",
  "date_arrete": "",
  "reference_arrete": "",
  "autres_infos": {
    "mesures_prescrites": ["interdiction d'occuper"]
  }
}

Exemple 6
---------
Texte d'arrêté (extrait) :
\"\"\"
Article 1 : les occupants du 14 avenue Jean-Jaurès doivent quitter immédiatement les lieux.
Article 2 : l'évacuation de l'immeuble est ordonnée sans délai.
\"\"\"

JSON attendu :
{
  "adresse": "14 avenue Jean-Jaurès",
  "contacts_personnes": [],
  "contacts_entreprises": [],
  "immeuble": "Immeuble situé 14 avenue Jean-Jaurès",
  "type_arrete": "EVACUATION",
  "autorite_signataire": "",
  "date_arrete": "",
  "reference_arrete": "",
  "autres_infos": {
    "mesures_prescrites": ["évacuation immédiate"]
  }
}

Exemple 7
---------
Texte d'arrêté (extrait) :
\"\"\"
Article 1 : Monsieur Jean DUPONT, propriétaire de l'immeuble sis 5 rue Pasteur, est mis en demeure de procéder aux travaux nécessaires pour faire cesser le danger.
\"\"\"

JSON attendu :
{
  "adresse": "5 rue Pasteur",
  "contacts_personnes": ["civilite=Monsieur; prenom=Jean; nom=DUPONT; role=propriétaire; tel=; email=; adresse="],
  "contacts_entreprises": [],
  "immeuble": "Immeuble sis 5 rue Pasteur",
  "type_arrete": "MISE_EN_DEMEURE",
  "autorite_signataire": "",
  "date_arrete": "",
  "reference_arrete": "",
  "autres_infos": {
    "proprietaire": "Jean DUPONT",
    "travaux_demandes": ["faire cesser le danger"]
  }
}

Exemple 8
---------
Texte d'arrêté (extrait) :
\"\"\"
Article 1 : la fermeture administrative immédiate de l'établissement recevant du public situé 22 rue du Commerce est prononcée jusqu'à suppression du risque.
\"\"\"

JSON attendu :
{
  "adresse": "22 rue du Commerce",
  "contacts_personnes": [],
  "contacts_entreprises": [],
  "immeuble": "Établissement situé 22 rue du Commerce",
  "type_arrete": "FERMETURE_ADMIN",
  "autorite_signataire": "",
  "date_arrete": "",
  "reference_arrete": "",
  "autres_infos": {
    "mesures_prescrites": ["fermeture administrative immédiate"]
  }
}

Exemple 9
---------
Texte d'arrêté (extrait) :
\"\"\"
Arrêté désignant les présidents de bureaux de vote pour les élections municipales.
\"\"\"

JSON attendu :
{
  "adresse": "",
  "contacts_personnes": [],
  "contacts_entreprises": [],
  "immeuble": "",
  "type_arrete": "",
  "autorite_signataire": "",
  "date_arrete": "",
  "reference_arrete": "",
  "autres_infos": {}
}

Exemple 10
----------
Texte d'arrêté (extrait) :
\"\"\"
Vu l'attestation de travaux établie par M. Alexandre HAYMANN, président du Cabinet Vauban BET, société de maître d'œuvre et bureau d'études techniques, et transmise le 25 septembre par le Cabinet PICKERING REAL ESTATE, syndic de l'immeuble sis 18 rue de la Paix, 75002 Paris.
Article 1 : les travaux de mise en sécurité de la façade sont déclarés conformes.
\"\"\"

JSON attendu :
{
  "adresse": "18 rue de la Paix, 75002 Paris",
  "contacts_personnes": [
    "civilite=M.; prenom=Alexandre; nom=HAYMANN; role=président; cabinet=Cabinet Vauban BET; tel=; email=; adresse="
  ],
  "contacts_entreprises": [
    "nom=Cabinet Vauban BET; role=maître d'œuvre; gerant=Alexandre HAYMANN; titre_gerant=président; tel=; email=; adresse=",
    "nom=Cabinet PICKERING REAL ESTATE; role=syndic; gerant=; titre_gerant=; tel=; email=; adresse="
  ],
  "immeuble": "Immeuble sis 18 rue de la Paix",
  "type_arrete": "MISE_EN_SECURITE",
  "autorite_signataire": "",
  "date_arrete": "",
  "reference_arrete": "",
  "autres_infos": {
    "syndic": "Cabinet PICKERING REAL ESTATE",
    "mesures_prescrites": ["travaux de mise en sécurité de la façade déclarés conformes"]
  }
}

Exemple 11
----------
Texte d'arrêté (extrait) :
\"\"\"
Considérant le rapport de Mme Sophie LEBRUN, gérante de la société IMMOBÂTI CONSEIL, mandataire du propriétaire,
Article 1 : Monsieur ZHANG Wei, propriétaire de l'immeuble sis 7 allée des Roses, 69003 Lyon, est mis en demeure de faire réaliser les travaux de traitement des infiltrations dans un délai de trois mois.
Le syndic de l'immeuble, Cabinet GESTION RHÔNE, est informé de la présente décision.
\"\"\"

JSON attendu :
{
  "adresse": "7 allée des Roses, 69003 Lyon",
  "contacts_personnes": [
    "civilite=Monsieur; prenom=Wei; nom=ZHANG; role=propriétaire; relation=; cabinet=; tel=; email=; adresse=",
    "civilite=Mme; prenom=Sophie; nom=LEBRUN; role=gérante; relation=; cabinet=IMMOBÂTI CONSEIL; tel=; email=; adresse="
  ],
  "contacts_entreprises": [
    "nom=IMMOBÂTI CONSEIL; role=mandataire; gerant=Sophie LEBRUN; titre_gerant=gérante; siret=; rcs=; tel=; email=; adresse=",
    "nom=Cabinet GESTION RHÔNE; role=syndic; gerant=; titre_gerant=; siret=; rcs=; tel=; email=; adresse="
  ],
  "immeuble": "Immeuble sis 7 allée des Roses",
  "type_arrete": "MISE_EN_DEMEURE",
  "autorite_signataire": "",
  "date_arrete": "",
  "reference_arrete": "",
  "autres_infos": {
    "syndic": "Cabinet GESTION RHÔNE",
    "proprietaire": "ZHANG Wei",
    "travaux_demandes": ["traitement des infiltrations"],
    "delai_execution": "trois mois"
  }
}

Exemple 13
----------
Texte d'arrêté (extrait) :
\"\"\"
Agence régionale de santé Département Santé Environnement Dossier : 2024/DD93/01269
Immeuble sis : 164 Avenue du Président Wilson à SAINT-DENIS (93210)
Bâtiment C, 2ème cour - 4ème étage, porte face droite
Références Cadastrales : CQ 39
Propriétaire : SCI PETROVIC (Radiée le 11 octobre 2019) Ayant son siège social au 12 rue Gallieni à MONTMAGNY (95360)
Enregistrée au RCS Bobigny sous le numéro 419 011 127
Représentée par Monsieur PETROVIC Zivorad en sa qualité de gérant
Occupants : Monsieur GANDEGA Kolly, Monsieur GANDEGA Saubou, Monsieur KEBE Samba et Monsieur KEBE Sekou
ARRETE PREFECTORAL N° 25-0178 HI SUROCC de traitement de l'insalubrité
Article 1 : ... lot n° 80, Monsieur GANDEGA Kolly, locataire en titre, et la SCI PETROVIC ... sont tenus de réaliser les mesures...
\"\"\"

JSON attendu :
{
  "adresse": "164 Avenue du Président Wilson, 93210 Saint-Denis",
  "contacts_personnes": [
    "civilite=Monsieur; prenom=Zivorad; nom=PETROVIC; role=gérant; relation=représentant légal; cabinet=SCI PETROVIC; tel=; email=; adresse=12 rue Gallieni 95360 Montmagny",
    "civilite=Monsieur; prenom=Kolly; nom=GANDEGA; role=locataire en titre; relation=occupant; cabinet=; tel=; email=; adresse=",
    "civilite=Monsieur; prenom=Saubou; nom=GANDEGA; role=occupant; relation=; cabinet=; tel=; email=; adresse=",
    "civilite=Monsieur; prenom=Samba; nom=KEBE; role=occupant; relation=; cabinet=; tel=; email=; adresse=",
    "civilite=Monsieur; prenom=Sekou; nom=KEBE; role=occupant; relation=; cabinet=; tel=; email=; adresse="
  ],
  "contacts_entreprises": [
    "nom=SCI PETROVIC; role=propriétaire; gerant=Zivorad PETROVIC; titre_gerant=gérant; siret=; rcs=Bobigny; tel=; email=; adresse=12 rue Gallieni 95360 Montmagny"
  ],
  "immeuble": "Immeuble sis 164 Avenue du Président Wilson, Bâtiment C",
  "type_arrete": "INSALUBRITE",
  "autorite_signataire": "Préfet de la Seine-Saint-Denis",
  "date_arrete": "",
  "reference_arrete": "25-0178 HI SUROCC",
  "autres_infos": {
    "proprietaire": "SCI PETROVIC",
    "occupants": "GANDEGA Kolly, GANDEGA Saubou, KEBE Samba, KEBE Sekou",
    "lots_concernes": ["80"],
    "references_cadastrales": "CQ 39",
    "batiment_detail": "Bâtiment C, 2ème cour, 4ème étage, porte face droite",
    "nature_danger": "suroccupation, moisissures, ventilation insuffisante, ouvrants dégradés",
    "remediable_ou_irremediable": "remédiable",
    "delai_execution": "1 mois (relogement), 3 mois (travaux)"
  }
}

Exemple 12
----------
Texte d'arrêté (extrait) :
\"\"\"
ARRÊTÉ DE MAINLEVÉE de l'arrêté de mise en sécurité (procédure d'urgence) du 25 juillet 2025.
L'immeuble sis 7, rue Audenet 93380 Pierrefitte-sur-Seine, Commune Nouvelle de Saint-Denis.
Section cadastrale D, Parcelle n°146.

Vu les pièces justifiant de l'exécution des travaux, transmises par courriels des 30 janvier et 20 février 2026 par monsieur Imran GULFRAZ, fils de l'un des propriétaires ;

Attestation de conformité des travaux signée par l'architecte M. MATURANA Christian, exerçant au sein de la société UNIQ ARCHITECTURE, immatriculée au RCS de Beauvais sous le numéro SIRET 904 713 005 00018 ;

Procès-verbal de réception des travaux signé par l'entreprise STA, immatriculée au RCS de Pontoise sous le numéro SIRET 919 347 211 00014, et par le maître d'ouvrage Monsieur Hussain GULFRAZ, l'un des propriétaires de l'immeuble.
\"\"\"

JSON attendu :
{
  "adresse": "7 rue Audenet, 93380 Pierrefitte-sur-Seine",
  "contacts_personnes": [
    "civilite=Monsieur; prenom=Imran; nom=GULFRAZ; role=contact propriétaire; relation=fils du propriétaire; cabinet=; tel=; email=; adresse=",
    "civilite=M.; prenom=Christian; nom=MATURANA; role=architecte; relation=; cabinet=UNIQ ARCHITECTURE; tel=; email=; adresse=",
    "civilite=Monsieur; prenom=Hussain; nom=GULFRAZ; role=propriétaire; relation=maître d'ouvrage; cabinet=; tel=; email=; adresse="
  ],
  "contacts_entreprises": [
    "nom=UNIQ ARCHITECTURE; role=architecte; gerant=Christian MATURANA; titre_gerant=architecte; siret=90471300500018; rcs=Beauvais; tel=; email=; adresse=",
    "nom=STA; role=entreprise de travaux; gerant=; titre_gerant=; siret=91934721100014; rcs=Pontoise; tel=; email=; adresse="
  ],
  "immeuble": "Bâtiment B de l'immeuble sis 7 rue Audenet",
  "type_arrete": "MISE_EN_SECURITE",
  "autorite_signataire": "Maire de Saint-Denis",
  "date_arrete": "",
  "reference_arrete": "SEC26-036",
  "autres_infos": {
    "proprietaire": "Hussain GULFRAZ",
    "nature_danger": "plancher haut des caves du bâtiment B",
    "mesures_prescrites": ["mainlevée de l'arrêté d'urgence de mise en sécurité du 25 juillet 2025"],
    "travaux_demandes": ["travaux plancher haut des caves bâtiment B"]
  }
}"""

    user_prompt = (
        f"{examples}\n\n"
        "Maintenant, analyse le texte d'arrêté suivant et renvoie UNIQUEMENT un objet JSON valide "
        "avec EXACTEMENT les champs suivants, sans en ajouter d'autres :\n"
        "{\n"
        '  "adresse": "",\n'
        '  "contacts_personnes": [],\n'
        '  "contacts_entreprises": [],\n'
        '  "immeuble": "",\n'
        '  "type_arrete": "",\n'
        '  "autorite_signataire": "",\n'
        '  "date_arrete": "",\n'
        '  "reference_arrete": "",\n'
        '  "autres_infos": {}\n'
        "}\n\n"
        "Rappel important pour le champ \"type_arrete\" :\n"
        "- valeur vide \"\" si le document ne concerne pas la dangerosité du bâti ou si la preuve est insuffisante\n"
        "- sinon une seule valeur exacte parmi : "
        "PERIL_IMMINENT, PERIL_ORDINAIRE, INSALUBRITE, MISE_EN_SECURITE, "
        "INTERDICTION_OCCUPER, EVACUATION, MISE_EN_DEMEURE, FERMETURE_ADMIN\n\n"
        "Texte à analyser :\n"
        "```fr\n"
        f"{text[:15000]}\n"
        "```"
    )

    try:
        resp = requests.post(
            "https://api.openai.com/v1/chat/completions",
            headers={
                "Authorization": f"Bearer {api_key}",
                "Content-Type": "application/json",
            },
            json={
                "model": "gpt-4o",
                "messages": [
                    {"role": "system", "content": system_prompt},
                    {"role": "user", "content": user_prompt},
                ],
                "response_format": {"type": "json_object"},
                "temperature": 0.1,
            },
            timeout=40,
        )
    except Exception:
        logger.exception("extract_arrete_data: échec appel HTTP vers l'API LLM")
        return _empty_result()

    if resp.status_code != 200:
        logger.error(
            "extract_arrete_data: statut HTTP %s, body=%s",
            resp.status_code,
            resp.text[:1000],
        )
        return _empty_result()

    try:
        payload = resp.json()
        content = payload["choices"][0]["message"]["content"]
    except Exception:
        logger.exception("extract_arrete_data: réponse LLM inattendue")
        return _empty_result()

    try:
        data = json.loads(content)
    except Exception:
        logger.exception("extract_arrete_data: contenu non JSON")
        return _empty_result()

    # ── Post-traitement et validation ──
    result = _empty_result()

    # Champs string simples (schéma LLM)
    for k in ("adresse", "immeuble", "type_arrete", "autorite_signataire",
              "date_arrete", "reference_arrete"):
        v = data.get(k)
        if v is None:
            result[k] = ""
        elif not isinstance(v, str):
            result[k] = str(v)
        else:
            result[k] = v.strip()

    # Nettoyer l'adresse (supprimer texte d'arrêté parasite)
    result["adresse"] = _sanitize_address(result["adresse"])

    # Rétrocompatibilité: adresse_immeuble = adresse
    result["adresse_immeuble"] = result["adresse"]

    # Extraire code_postal / ville depuis l'adresse
    cp, ville = _extract_cp_ville(result["adresse"])
    result["code_postal"] = cp
    result["ville"] = ville

    # Compléter depuis autres_infos si vide
    if isinstance(data.get("autres_infos"), dict):
        result["autres_infos"] = data["autres_infos"]
        ai = result["autres_infos"]
        if not result["code_postal"] and ai.get("code_postal"):
            result["code_postal"] = str(ai["code_postal"]).strip()
        if not result["ville"] and ai.get("ville"):
            result["ville"] = str(ai["ville"]).strip()

    # ── Contacts personnes: parser les strings structurées, valider ──
    raw_personnes = data.get("contacts_personnes", [])
    if not isinstance(raw_personnes, list):
        raw_personnes = []

    cleaned_personnes: list[dict[str, Any]] = []
    for raw in raw_personnes:
        cleaned = _clean_person_contact(raw)
        if cleaned:
            cleaned_personnes.append(cleaned)
    result["contacts_personnes"] = cleaned_personnes

    # ── Contacts entreprises: parser les strings structurées, valider ──
    raw_entreprises = data.get("contacts_entreprises", [])
    if not isinstance(raw_entreprises, list):
        raw_entreprises = []

    cleaned_entreprises: list[dict[str, Any]] = []
    for raw in raw_entreprises:
        cleaned = _clean_company_contact(raw)
        if cleaned:
            cleaned_entreprises.append(cleaned)
    result["contacts_entreprises"] = cleaned_entreprises

    # ── Autorité: double-vérification via analyse du texte ──
    ai_type_arrete = result.get("type_arrete", "").strip()
    detected_autorite = _detect_autorite_type(text, result.get("autorite_signataire", ""))
    result["autorite_type"] = detected_autorite

    # Validation du type_arrete
    _VALID_TYPES = {
        "PERIL_IMMINENT", "PERIL_ORDINAIRE", "INSALUBRITE", "MISE_EN_SECURITE",
        "INTERDICTION_OCCUPER", "EVACUATION", "MISE_EN_DEMEURE", "FERMETURE_ADMIN",
    }
    if ai_type_arrete not in _VALID_TYPES:
        result["type_arrete"] = ""

    # Aucun type métier sans au moins une localisation du bien (adresse et/ou désignation immeuble)
    if result.get("type_arrete") and not (result.get("immeuble") or "").strip() and not (
        result.get("adresse") or ""
    ).strip():
        result["type_arrete"] = ""

    result["date_arrete"] = _coerce_plausible_date_iso(result.get("date_arrete", "") or "")

    return result
