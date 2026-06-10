from __future__ import annotations

import re

from app.core.utils import norm_text


class ArreteType:
    PERIL_IMMINENT = "PERIL_IMMINENT"
    PERIL_ORDINAIRE = "PERIL_ORDINAIRE"
    INSALUBRITE = "INSALUBRITE"
    MISE_EN_SECURITE = "MISE_EN_SECURITE"
    INTERDICTION_OCCUPER = "INTERDICTION_OCCUPER"
    EVACUATION = "EVACUATION"
    MISE_EN_DEMEURE = "MISE_EN_DEMEURE"
    FERMETURE_ADMIN = "FERMETURE_ADMIN"


_TYPE_PATTERNS: list[tuple[str, re.Pattern[str]]] = [
    (ArreteType.PERIL_IMMINENT, re.compile(r"\bp[ée]ril\s+imminent\b", re.IGNORECASE)),
    (ArreteType.PERIL_IMMINENT, re.compile(r"\bp[ée]ril\b", re.IGNORECASE)),
    (ArreteType.PERIL_ORDINAIRE, re.compile(r"\bp[ée]ril\s+ordinaire\b", re.IGNORECASE)),
    (ArreteType.INSALUBRITE, re.compile(r"\binsalubrit[ée]\b", re.IGNORECASE)),
    (ArreteType.MISE_EN_SECURITE, re.compile(r"\bmise\s+en\s+s[ée]curit[ée]\b", re.IGNORECASE)),
    (ArreteType.MISE_EN_DEMEURE, re.compile(r"\bmise\s+en\s+demeure\b", re.IGNORECASE)),
    (ArreteType.INTERDICTION_OCCUPER, re.compile(r"\binterdiction\s+d['’]?(habiter|occuper|occupation)\b", re.IGNORECASE)),
    (ArreteType.INTERDICTION_OCCUPER, re.compile(r"\b(occupation|habitation)\s+interdite\b", re.IGNORECASE)),
    (ArreteType.EVACUATION, re.compile(r"\b[ée]vacuation\b", re.IGNORECASE)),
    (ArreteType.FERMETURE_ADMIN, re.compile(r"\bfermeture\s+administrative\b", re.IGNORECASE)),
]


# ---------------------------------------------------------------------------
# Blacklist : titres d'arrêtés clairement non-immobiliers
# ---------------------------------------------------------------------------
_TITLE_BLACKLIST_RE = re.compile(
    r"\b("
    r"d[ée]l[ée]gation\s+de\s+signature"
    r"|comit[ée]\s+social"
    r"|ressources?\s+humaines"
    r"|[ée]lections?\s+professionnelles"
    r"|conseil\s+municipal"
    r"|budget\s+(primitif|suppl[ée]mentaire|modificatif)"
    r"|tarifs?\s+(municipaux|communaux|d[''']eau|de\s+location)"
    r"|subventions?\s+aux?\s+associations"
    r"|r[èe]glement\s+int[ée]rieur"
    r"|composition\s+du\s+(conseil|bureau|comit[ée])"
    r"|d[ée]signation\s+de\s+d[ée]l[ée]gu[ée]"
    r"|avancement\s+d[''']([ée]chelon|[ée]tape)"
    r"|mise\s+en\s+disponibilit[ée]"
    r"|autorisation\s+de\s+programme"
    r"|d[ée]claration\s+d[''']utilit[ée]\s+publique"
    r"|circulation\s+et\s+stationnement"
    r"|fermeture\s+de\s+voirie"
    r"|cession\s+de\s+terrain"
    r"|plan\s+local\s+d[''']urbanisme"
    r"|march[ée]\s+public"
    r"|appel\s+d[''']offres"
    r"|attribution\s+du\s+march[ée]"
    r"|police\s+du\s+stationnement"
    r"|taxe\s+fonci"
    r")\b",
    re.IGNORECASE,
)

# ---------------------------------------------------------------------------
# Signaux positifs : le texte DOIT contenir au moins l'un d'eux
# pour être considéré comme un arrêté immobilier réel
# ---------------------------------------------------------------------------
_IMMOBILIER_SIGNAL_RE = re.compile(
    r"\b("
    r"immeuble"
    r"|b[âa]timent|b[âa]t\."
    r"|logement"
    r"|habitation"
    r"|occupants?"
    r"|propri[ée]taire"
    r"|insalubrit[ée]"
    r"|p[ée]ril\s+(imminent|ordinaire|grave)"
    r"|mise\s+en\s+s[ée]curit[ée]\s+de"
    r"|danger\s+(pour|imminent|grave)"
    r"|travaux\s+(conservatoires?|urgents?|de\s+mise\s+en\s+s[ée]curit[ée])"
    r"|L[\s.]*5[12][0-9]-\d"         # Art. L511-x, L521-x (CCH)
    r"|R[\s.]*5[12][0-9]-\d"         # Art. R511-x
    r"|code\s+de\s+la\s+construction"
    r"|interdiction\s+d[''']habiter"
    r"|[ée]vacuation\s+(de\s+l[''']immeuble|des\s+occupants)"
    r"|syndicat\s+de\s+copropri[ée]t[ée]"
    r"|lot\s+de\s+copropri[ée]t[ée]"
    r")\b",
    re.IGNORECASE,
)


def classify_arrete(text: str) -> str | None:
    t = norm_text(text)
    for arrete_type, pat in _TYPE_PATTERNS:
        if pat.search(t):
            return arrete_type
    return None


def is_non_immobilier_title(title: str) -> bool:
    """Retourne True si le titre révèle clairement un arrêté administratif non-immobilier."""
    return bool(_TITLE_BLACKLIST_RE.search(norm_text(title or "")))


def has_immobilier_signal(text: str) -> bool:
    """
    Retourne True si le texte contient au moins un signal fort d'arrêté immobilier.
    Empêche les faux positifs où classify_arrete() match un mot-clé hors contexte
    (ex: 'mise en demeure du titulaire' dans un marché public).
    """
    return bool(_IMMOBILIER_SIGNAL_RE.search(norm_text(text or "")))


def is_section_allowed(text: str) -> bool:
    """Vérifie si la page est dans la section 'Arrêtés' (pas 'Séances et Délibérations' ni 'Décisions')."""
    t = norm_text(text).lower()

    # Rejeter explicitement les autres sections (uniquement si "arrêté" absent)
    if "séances et délibérations" in t or "seances et deliberations" in t:
        if "arrêté" not in t and "arrete" not in t and "arrêtés" not in t and "arretes" not in t:
            return False
    if ("délibérations" in t or "deliberations" in t) and "arrêté" not in t and "arrete" not in t:
        if "arrêtés" not in t and "arretes" not in t:
            return False
    if ("décisions" in t or "decisions" in t) and "arrêté" not in t and "arrete" not in t:
        if "arrêtés" not in t and "arretes" not in t:
            return False

    # Accepter les sections "Arrêtés" (critères élargis)
    return (
        "arrêté" in t
        or "arrete" in t
        or "arrêtés" in t
        or "arretes" in t
        or ("actes réglementaires" in t)
        or ("actes reglementaires" in t)
        or "order_detail" in t
        or "summary_orders" in t
        or "openfile.jsp" in t
        or "afficherpdf.jsp" in t
        or "péril" in t or "peril" in t
        or "insalubrité" in t or "insalubrite" in t
        or "mise en sécurité" in t or "mise en securite" in t
    )


