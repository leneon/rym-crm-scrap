from __future__ import annotations

import os
import re
import tempfile
from dataclasses import dataclass, field

import fitz  # PyMuPDF
import pytesseract

from app.core.settings import settings
from app.core.utils import norm_text


@dataclass
class PdfTextResult:
    text: str
    used_ocr: bool
    warnings: list[str] = field(default_factory=list)


# ---------------------------------------------------------------------------
# Mots-clés attendus dans un vrai arrêté de péril / insalubrité
# Utilisés pour valider que le texte extrait est réellement un arrêté
# ---------------------------------------------------------------------------
_ARRETE_KEYWORDS = {
    "arrêté", "arrete", "maire", "préfet", "prefet", "immeuble", "propriétaire",
    "propriétaires", "proprietaire", "occupants", "occupant", "logement",
    "travaux", "péril", "peril", "insalubrité", "insalubrite", "interdiction",
    "évacuation", "evacuation", "mise en demeure", "considérant", "considerant",
    "article", "commune", "décide", "decide", "notifié", "notifie",
}

# Motifs de "bruit pur" à détecter (PDFs scannés avec seul watermark)
_NOISE_ONLY_RE = re.compile(
    r"^(\s*(publié le|publie le)\s+\d{2}/\d{2}/\d{4}\s*)*\s*$",
    re.IGNORECASE,
)

# Motifs à nettoyer du texte extrait (watermarks, en-têtes répétitifs)
_STRIP_PATTERNS = [
    re.compile(r"(?i)publié\s+le\s+\d{1,2}/\d{1,2}/\d{4}"),  # "Publié le 18/03/2026"
    re.compile(r"(?i)publie\s+le\s+\d{1,2}/\d{1,2}/\d{4}"),
    re.compile(r"(?i)page\s+\d+\s*/\s*\d+"),                   # "Page 1 / 12"
    re.compile(r"(?i)^\s*-\s*\d+\s*-\s*$", re.MULTILINE),      # "- 2 -" seul sur une ligne
]

# Seuils de qualité pour décider si le texte embarqué est utilisable
_MIN_CHARS = 400          # Nombre minimum de caractères après nettoyage
_MIN_UNIQUE_WORDS = 30    # Minimum de mots uniques (evite les répétitions watermark)
_MIN_KEYWORD_HITS = 2     # Minimum de mots-clés arrêté trouvés
_MIN_ALPHA_RATIO = 0.45   # Ratio lettres/total minimum


def _configure_tesseract() -> None:
    if settings.tesseract_cmd:
        pytesseract.pytesseract.tesseract_cmd = settings.tesseract_cmd
    try:
        _ = pytesseract.get_tesseract_version()
    except Exception:
        pass


def _alpha_ratio(s: str) -> float:
    if not s:
        return 0.0
    letters = sum(1 for c in s if c.isalpha())
    return letters / max(1, len(s))


def _strip_noise(text: str) -> str:
    """Supprime les watermarks et en-têtes parasites du texte."""
    for pat in _STRIP_PATTERNS:
        text = pat.sub("", text)
    # Nettoyer les lignes vides multiples
    text = re.sub(r"\n{3,}", "\n\n", text)
    return text.strip()


def _is_text_meaningful(text: str) -> bool:
    """
    Vérifie que le texte extrait est un vrai arrêté et non du bruit.

    Critères :
    1. Longueur minimale après nettoyage du bruit
    2. Ratio lettres/total suffisant (exclut les PDFs avec seulement chiffres/ponctuation)
    3. Nombre de mots uniques suffisant (exclut les répétitions de watermark)
    4. Au moins N mots-clés typiques d'un arrêté trouvés
    """
    cleaned = _strip_noise(text)

    # Critère 1 : longueur
    if len(cleaned) < _MIN_CHARS:
        return False

    # Critère 2 : ratio lettres
    if _alpha_ratio(cleaned) < _MIN_ALPHA_RATIO:
        return False

    words_lower = cleaned.lower().split()

    # Critère 3 : diversité du vocabulaire
    unique_words = set(words_lower)
    if len(unique_words) < _MIN_UNIQUE_WORDS:
        return False

    # Critère 4 : présence de mots-clés arrêté
    keyword_hits = sum(1 for kw in _ARRETE_KEYWORDS if kw in unique_words)
    if keyword_hits < _MIN_KEYWORD_HITS:
        return False

    return True


def _preserve_structure(text: str) -> str:
    """
    Nettoie le texte tout en préservant la structure paragraphes/sauts de ligne.

    Contrairement à norm_text() qui efface tout, on garde :
    - Les doubles sauts de ligne (séparateurs de paragraphes)
    - Les sauts de ligne simples en fin de ligne
    On supprime seulement les espaces multiples sur une même ligne.
    """
    # Remplacer les retours chariot Windows
    text = text.replace("\r\n", "\n").replace("\r", "\n")

    # Supprimer les espaces multiples sur une même ligne (mais pas les \n)
    lines = []
    for line in text.split("\n"):
        line = re.sub(r"[ \t]+", " ", line).strip()
        lines.append(line)

    # Reconstruire avec les sauts de ligne préservés
    text = "\n".join(lines)

    # Normaliser les sauts de ligne multiples (max 2)
    text = re.sub(r"\n{3,}", "\n\n", text)

    return text.strip()


def _extract_embedded_text(doc: fitz.Document) -> str:
    """
    Extrait le texte embarqué d'un PDF avec préservation de la mise en page.

    Utilise le mode "blocks" pour respecter l'ordre de lecture et
    séparer correctement les paragraphes.
    """
    parts: list[str] = []
    for page in doc:
        # Mode "blocks" : retourne des blocs de texte avec position
        blocks = page.get_text("blocks", sort=True)  # sort=True = ordre lecture
        page_lines = []
        for block in blocks:
            # block = (x0, y0, x1, y1, text, block_no, block_type)
            if len(block) >= 5 and block[6] == 0:  # block_type 0 = texte
                block_text = (block[4] or "").strip()
                if block_text:
                    page_lines.append(block_text)
        if page_lines:
            parts.append("\n".join(page_lines))

    return "\n\n".join(parts)


def _ocr_page(page: fitz.Page, page_num: int, tmpdir: str) -> tuple[str, str | None]:
    """
    Effectue l'OCR sur une page PDF.

    Retourne (texte, erreur_ou_None).
    """
    try:
        # Rendu haute résolution pour meilleure qualité OCR
        pix = page.get_pixmap(dpi=300, alpha=False)
        img_path = os.path.join(tmpdir, f"page_{page_num}.png")
        pix.save(img_path)

        # Configuration Tesseract optimisée pour les arrêtés français :
        # --oem 3 : moteur LSTM (meilleur pour le français)
        # --psm 6 : supposer un bloc de texte uniforme (bon pour les docs administratifs)
        # -l fra  : dictionnaire français
        config = "--oem 3 --psm 6"
        text = pytesseract.image_to_string(
            img_path,
            lang=settings.ocr_lang,
            config=config,
        ) or ""
        return text, None
    except Exception as e:  # noqa: BLE001
        return "", f"ocr_failed_page_{page_num}:{type(e).__name__}"


def extract_pdf_text(pdf_path: str) -> PdfTextResult:
    """
    Extrait le texte d'un PDF d'arrêté.

    Stratégie :
    1. Tenter l'extraction du texte embarqué (mode blocks, structure préservée)
    2. Nettoyer le bruit (watermarks "Publié le...", en-têtes)
    3. Valider la QUALITÉ du texte (longueur, mots uniques, mots-clés arrêté)
    4. Si le texte embarqué est insuffisant/invalide → OCR Tesseract
    5. Post-traitement OCR identique (nettoyage + structure)
    """
    _configure_tesseract()
    warnings: list[str] = []

    try:
        doc = fitz.open(pdf_path)
    except Exception as e:  # noqa: BLE001
        warnings.append(f"pdf_open_failed:{type(e).__name__}")
        return PdfTextResult(text="", used_ocr=False, warnings=warnings)

    try:
        # ── Étape 1 : extraction texte embarqué ──────────────────────────────
        raw_embedded = _extract_embedded_text(doc)
        embedded_text = _preserve_structure(_strip_noise(raw_embedded))

        # ── Étape 2 : vérification qualité ──────────────────────────────────
        if _is_text_meaningful(embedded_text):
            return PdfTextResult(text=embedded_text, used_ocr=False, warnings=warnings)

        # Log la raison du fallback OCR pour debug
        cleaned_len = len(_strip_noise(raw_embedded))
        unique_words = len(set(raw_embedded.lower().split()))
        warnings.append(
            f"embedded_text_insufficient:"
            f"chars={cleaned_len},unique_words={unique_words},"
            f"alpha={_alpha_ratio(raw_embedded):.2f} → fallback OCR"
        )

        # ── Étape 3 : OCR page par page ──────────────────────────────────────
        ocr_parts: list[str] = []
        with tempfile.TemporaryDirectory() as tmpdir:
            for i, page in enumerate(doc, start=1):
                page_text, err = _ocr_page(page, i, tmpdir)
                if err:
                    warnings.append(err)
                if page_text.strip():
                    ocr_parts.append(page_text)

        raw_ocr = "\n\n".join(ocr_parts)
        ocr_text = _preserve_structure(_strip_noise(raw_ocr))

        if not ocr_text:
            warnings.append("empty_text_after_ocr")
        elif not _is_text_meaningful(ocr_text):
            warnings.append(
                f"ocr_text_low_quality:"
                f"chars={len(ocr_text)},unique_words={len(set(ocr_text.lower().split()))}"
            )

        return PdfTextResult(text=ocr_text, used_ocr=True, warnings=warnings)

    finally:
        doc.close()
