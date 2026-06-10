"""
preflight_service.py — Sprint 2.1 : document.preflight
========================================================
Étape 1 du pipeline V2 : vérifier et préparer le texte d'un arrêté.

Responsabilités :
  - Vérifier si le PDF est image ou texte natif
  - Extraire le texte (texte embarqué ou OCR via pdf_text.py existant)
  - Calculer un score de lisibilité (0-100)
  - Stocker le résultat sur wbccgroup_arrete (pdf_text_content, ocr_score, page_count,
    preflight_pdf_sha256 si migration appliquée)
  - resolve_preflight() : réutilise le texte en base si l'empreinte PDF correspond
  - Émettre document.preflight.done ou .review_needed via event_bus
  - Si score < 60 → créer un flag revue manuelle
"""

from __future__ import annotations

import hashlib
import logging
import os
from typing import Any

import fitz  # PyMuPDF
from sqlalchemy.exc import OperationalError

from app.core.event_bus import event_bus
from app.schemas.v2_schemas import ExtractedFacts
from app.scrapers.pdf_text import PdfTextResult, extract_pdf_text

logger = logging.getLogger(__name__)

# ── Seuils de qualité ─────────────────────────────────────────────────────────

READABILITY_THRESHOLD_AUTO = 60   # En dessous → revue manuelle
READABILITY_THRESHOLD_GOOD = 80   # Au-dessus → extraction LLM directe

# Mots-clés typiques d'un arrêté (hérités de pdf_text.py, étendus)
_ARRETE_KEYWORDS = {
    "arrêté", "arrete", "arrété", "maire", "préfet", "prefet",
    "immeuble", "propriétaire", "propriétaires", "proprietaire",
    "occupants", "occupant", "logement", "logements",
    "travaux", "péril", "peril", "insalubrité", "insalubrite",
    "interdiction", "évacuation", "evacuation",
    "mise en demeure", "considérant", "considerant",
    "article", "commune", "décide", "decide",
    "notifié", "notifie", "notification",
    "copropriété", "copropriete", "syndic", "syndicat",
    "lot", "lots", "parties communes",
}


# ══════════════════════════════════════════════════════════════════════════════
# Score de lisibilité
# ══════════════════════════════════════════════════════════════════════════════

def _compute_readability_score(text: str, used_ocr: bool, warnings: list[str]) -> int:
    """
    Calcule un score de lisibilité de 0 à 100 basé sur :
      - Longueur du texte (20 pts)
      - Ratio alphabétique (20 pts)
      - Diversité vocabulaire (20 pts)
      - Présence mots-clés arrêté (20 pts)
      - Pénalité OCR / warnings (20 pts)
    """
    if not text or not text.strip():
        return 0

    score = 0
    words = text.lower().split()
    unique_words = set(words)
    total_chars = len(text)

    # 1. Longueur du texte (0-20 pts)
    if total_chars >= 5000:
        score += 20
    elif total_chars >= 2000:
        score += 15
    elif total_chars >= 800:
        score += 10
    elif total_chars >= 400:
        score += 5

    # 2. Ratio alphabétique (0-20 pts)
    alpha_count = sum(1 for c in text if c.isalpha())
    alpha_ratio = alpha_count / max(1, total_chars)
    if alpha_ratio >= 0.65:
        score += 20
    elif alpha_ratio >= 0.55:
        score += 15
    elif alpha_ratio >= 0.45:
        score += 10
    elif alpha_ratio >= 0.30:
        score += 5

    # 3. Diversité vocabulaire (0-20 pts)
    n_unique = len(unique_words)
    if n_unique >= 300:
        score += 20
    elif n_unique >= 150:
        score += 15
    elif n_unique >= 80:
        score += 10
    elif n_unique >= 30:
        score += 5

    # 4. Mots-clés arrêté (0-20 pts)
    keyword_hits = sum(1 for kw in _ARRETE_KEYWORDS if kw in text.lower())
    if keyword_hits >= 10:
        score += 20
    elif keyword_hits >= 6:
        score += 15
    elif keyword_hits >= 3:
        score += 10
    elif keyword_hits >= 1:
        score += 5

    # 5. Pénalité OCR et warnings (0-20 pts)
    bonus = 20
    if used_ocr:
        bonus -= 5  # Pénalité légère OCR (toujours moins fiable)
    # Chaque warning = -3 pts sur ce bloc
    bonus -= min(15, len(warnings) * 3)
    score += max(0, bonus)

    return min(100, max(0, score))


# ══════════════════════════════════════════════════════════════════════════════
# Compteur de pages
# ══════════════════════════════════════════════════════════════════════════════

def _count_pages(pdf_path: str) -> int:
    """Compte les pages d'un PDF."""
    try:
        doc = fitz.open(pdf_path)
        n = len(doc)
        doc.close()
        return n
    except Exception:
        return 0


def compute_pdf_sha256(pdf_path: str) -> str:
    """SHA-256 hex du fichier PDF (pour invalider le cache preflight si le fichier change)."""
    h = hashlib.sha256()
    with open(pdf_path, "rb") as f:
        for chunk in iter(lambda: f.read(1024 * 1024), b""):
            h.update(chunk)
    return h.hexdigest()


def _fetch_preflight_cache_row(db_session, id_arrete: int) -> tuple[Any | None, bool]:
    """
    Retourne (row, has_sha_column).
    row: (pdf_text_content, texteIntegral, ocr_score, page_count[, preflight_pdf_sha256])
    """
    from sqlalchemy import text as sql_text

    try:
        row = db_session.execute(
            sql_text("""
                SELECT pdf_text_content, texteIntegral, ocr_score, page_count, preflight_pdf_sha256
                FROM wbccgroup_arrete WHERE idArrete = :id
            """),
            {"id": id_arrete},
        ).fetchone()
        return row, True
    except OperationalError:
        db_session.rollback()
        row = db_session.execute(
            sql_text("""
                SELECT pdf_text_content, texteIntegral, ocr_score, page_count
                FROM wbccgroup_arrete WHERE idArrete = :id
            """),
            {"id": id_arrete},
        ).fetchone()
        return row, False


# ══════════════════════════════════════════════════════════════════════════════
# Service principal
# ══════════════════════════════════════════════════════════════════════════════

class PreflightResult:
    """Résultat du preflight pour un arrêté."""

    def __init__(
        self,
        text: str,
        ocr_score: int,
        page_count: int,
        used_ocr: bool,
        warnings: list[str],
        review_required: bool,
        *,
        from_cache: bool = False,
    ):
        self.text = text
        self.ocr_score = ocr_score
        self.page_count = page_count
        self.used_ocr = used_ocr
        self.warnings = warnings
        self.review_required = review_required
        self.from_cache = from_cache

    def to_dict(self) -> dict[str, Any]:
        return {
            "ocr_score": self.ocr_score,
            "page_count": self.page_count,
            "used_ocr": self.used_ocr,
            "warnings": self.warnings,
            "review_required": self.review_required,
            "text_length": len(self.text),
            "from_cache": self.from_cache,
        }


async def run_preflight(
    id_arrete: int,
    pdf_path: str,
    correlation_id: str = "",
    *,
    db_session=None,
) -> PreflightResult:
    """
    Exécute le preflight sur un arrêté :
      1. Extraction texte (embarqué ou OCR)
      2. Score de lisibilité
      3. Stockage en DB (colonnes V2 sur wbccgroup_arrete)
      4. Émission événement pipeline

    Parameters
    ----------
    id_arrete : int
        ID de l'arrêté dans wbccgroup_arrete
    pdf_path : str
        Chemin absolu ou relatif vers le fichier PDF
    correlation_id : str
        Clé de corrélation dossier
    db_session : optional
        Session SQLAlchemy (si None, en crée une)
    """
    step = "document.preflight"

    # Émission start
    await event_bus.emit_step_start(
        step, correlation_id,
        source="preflight_service",
        object_id=id_arrete,
        object_type="arrete",
    )

    try:
        # 1. Vérifier que le PDF existe
        if not os.path.isfile(pdf_path):
            await event_bus.emit_step_error(
                step, correlation_id,
                error=f"PDF introuvable: {pdf_path}",
                source="preflight_service",
                object_id=id_arrete,
                object_type="arrete",
            )
            return PreflightResult(
                text="", ocr_score=0, page_count=0,
                used_ocr=False, warnings=["pdf_not_found"],
                review_required=True, from_cache=False,
            )

        # 2. Comptage pages
        page_count = _count_pages(pdf_path)

        # 3. Extraction texte (via le module V1 existant)
        result: PdfTextResult = extract_pdf_text(pdf_path)

        # 4. Score de lisibilité
        ocr_score = _compute_readability_score(
            result.text, result.used_ocr, result.warnings
        )

        review_required = ocr_score < READABILITY_THRESHOLD_AUTO

        pdf_sha = compute_pdf_sha256(pdf_path)

        # 5. Stockage en DB
        if db_session is not None:
            _update_arrete_preflight(
                db_session, id_arrete,
                text=result.text,
                ocr_score=ocr_score,
                page_count=page_count,
                pdf_sha256=pdf_sha,
            )

        preflight = PreflightResult(
            text=result.text,
            ocr_score=ocr_score,
            page_count=page_count,
            used_ocr=result.used_ocr,
            warnings=result.warnings,
            review_required=review_required,
            from_cache=False,
        )

        # 6. Émission événement
        if review_required:
            await event_bus.emit_review_needed(
                step, correlation_id,
                reason=f"Score de lisibilité faible ({ocr_score}/100). OCR={result.used_ocr}. Revue manuelle recommandée.",
                confidence_score=ocr_score,
                source="preflight_service",
                object_id=id_arrete,
            )
        else:
            await event_bus.emit_step_done(
                step, correlation_id,
                confidence_score=ocr_score,
                source="preflight_service",
                object_id=id_arrete,
                object_type="arrete",
                payload=preflight.to_dict(),
            )

        logger.info(
            "preflight arrete=%d — score=%d, pages=%d, ocr=%s, review=%s",
            id_arrete, ocr_score, page_count, result.used_ocr, review_required,
        )

        return preflight

    except Exception as exc:
        await event_bus.emit_step_error(
            step, correlation_id,
            error=str(exc),
            source="preflight_service",
            object_id=id_arrete,
            object_type="arrete",
        )
        raise


async def resolve_preflight(
    id_arrete: int,
    pdf_path: str,
    correlation_id: str = "",
    *,
    db_session,
    reuse_cached_text: bool = True,
    force_preflight: bool = False,
) -> PreflightResult:
    """
    Retourne un PreflightResult soit depuis le cache DB (texte + empreinte PDF),
    soit en exécutant run_preflight.

    - ``force_preflight`` ou ``reuse_cached_text=False`` : toujours ré-extraction PDF.
    - Si la colonne ``preflight_pdf_sha256`` existe : réutilisation seulement si
      elle égale le SHA-256 du fichier courant ; sinon nouveau preflight.
    - Sans colonne SHA (migration non appliquée) : réutilisation si texte non vide
      (comportement tolérant ; appliquer db/v2_preflight_cache_migration.sql pour
      invalider correctement quand le PDF change).
    """
    if force_preflight or not reuse_cached_text:
        return await run_preflight(id_arrete, pdf_path, correlation_id, db_session=db_session)

    if not os.path.isfile(pdf_path):
        return await run_preflight(id_arrete, pdf_path, correlation_id, db_session=db_session)

    row, has_sha_col = _fetch_preflight_cache_row(db_session, id_arrete)
    if not row:
        return await run_preflight(id_arrete, pdf_path, correlation_id, db_session=db_session)

    pdf_text_content = row[0]
    texte_integral = row[1]
    ocr_score_db = row[2]
    page_count_db = row[3]
    stored_sha = row[4] if has_sha_col and len(row) > 4 else None

    text = (pdf_text_content or texte_integral or "").strip()
    if not text:
        return await run_preflight(id_arrete, pdf_path, correlation_id, db_session=db_session)

    try:
        current_sha = compute_pdf_sha256(pdf_path)
    except OSError:
        return await run_preflight(id_arrete, pdf_path, correlation_id, db_session=db_session)

    if has_sha_col:
        if stored_sha is None or stored_sha != current_sha:
            return await run_preflight(id_arrete, pdf_path, correlation_id, db_session=db_session)

    ocr_score = int(ocr_score_db or 0)
    page_count = int(page_count_db or 0)
    review_required = ocr_score < READABILITY_THRESHOLD_AUTO

    logger.info(
        "preflight cache hit arrete=%d — text_len=%d, ocr_score=%d, sha_col=%s",
        id_arrete, len(text), ocr_score, has_sha_col,
    )

    return PreflightResult(
        text=text,
        ocr_score=ocr_score,
        page_count=page_count,
        used_ocr=False,
        warnings=["from_cache"] if review_required else [],
        review_required=review_required,
        from_cache=True,
    )


# ══════════════════════════════════════════════════════════════════════════════
# Helpers DB
# ══════════════════════════════════════════════════════════════════════════════

def _update_arrete_preflight(
    db_session,
    id_arrete: int,
    *,
    text: str,
    ocr_score: int,
    page_count: int,
    pdf_sha256: str | None = None,
) -> None:
    """Met à jour les colonnes V2 preflight sur wbccgroup_arrete."""
    from sqlalchemy import text as sql_text

    params: dict[str, Any] = {
        "text":       text if text else None,
        "ocr_score":  ocr_score,
        "page_count": page_count,
        "id":         id_arrete,
    }

    if pdf_sha256:
        try:
            db_session.execute(
                sql_text("""
                    UPDATE wbccgroup_arrete
                    SET pdf_text_content = :text,
                        ocr_score = :ocr_score,
                        page_count = :page_count,
                        preflight_pdf_sha256 = :sha
                    WHERE idArrete = :id
                """),
                {**params, "sha": pdf_sha256},
            )
            db_session.commit()
            return
        except OperationalError:
            db_session.rollback()

    db_session.execute(
        sql_text("""
            UPDATE wbccgroup_arrete
            SET pdf_text_content = :text,
                ocr_score = :ocr_score,
                page_count = :page_count
            WHERE idArrete = :id
        """),
        params,
    )
    db_session.commit()
