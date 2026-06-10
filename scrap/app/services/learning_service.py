"""
learning_service.py — Étape 17 CDC : learning.feedback
========================================================
Capture les retours humains (succès, corrections, rejets) pour
alimenter l'amélioration continue des prompts et du pipeline.

Fonctions principales :
  - record_feedback()       : enregistre un retour humain
  - get_feedback_metrics()  : métriques agrégées sur N jours
  - get_prompt_performance(): performance d'un prompt versionné
"""

from __future__ import annotations

import json
import logging
from datetime import datetime, timedelta
from enum import Enum
from typing import Any

from sqlalchemy import text as sql_text
from sqlalchemy.orm import Session

from app.core.event_bus import event_bus

logger = logging.getLogger(__name__)
STEP = "learning.feedback"


class FeedbackType(str, Enum):
    EXTRACTION_CORRECT       = "EXTRACTION_CORRECT"
    EXTRACTION_INCORRECT     = "EXTRACTION_INCORRECT"
    DOC_APPROVED             = "DOC_APPROVED"
    DOC_REJECTED             = "DOC_REJECTED"
    SEND_SUCCESS             = "SEND_SUCCESS"
    SEND_FAILED              = "SEND_FAILED"
    CONTACT_RESPONSE_POS     = "CONTACT_RESPONSE_POSITIVE"
    CONTACT_RESPONSE_NEG     = "CONTACT_RESPONSE_NEGATIVE"
    ADDRESS_CORRECTION       = "ADDRESS_CORRECTION"
    REGIME_CORRECTION        = "REGIME_CORRECTION"


async def record_feedback(
    *,
    db_session: Session,
    feedback_type: str,
    object_id: int,
    object_type: str,
    score: int | None = None,
    comment: str | None = None,
    corrected_data: dict | None = None,
    user_id: int | None = None,
) -> int:
    """
    Enregistre un retour humain dans wbccgroup_feedback_learning.
    Retourne l'ID du feedback créé.
    """
    corr = f"feedback_{object_type}_{object_id}"

    await event_bus.emit_step_start(STEP, corr, source="learning_service",
                                     object_id=object_id, object_type=object_type)
    try:
        db_session.execute(sql_text("""
            INSERT INTO wbccgroup_feedback_learning
                (feedback_type, object_id, object_type, score,
                 comment, corrected_data, user_id, created_at)
            VALUES
                (:ftype, :oid, :otype, :score,
                 :comment, :corrected, :uid, NOW())
        """), {
            "ftype":     feedback_type,
            "oid":       object_id,
            "otype":     object_type,
            "score":     score,
            "comment":   (comment or "")[:2000],
            "corrected": json.dumps(corrected_data, ensure_ascii=False) if corrected_data else None,
            "uid":       user_id,
        })
        row = db_session.execute(sql_text("SELECT LAST_INSERT_ID()")).fetchone()
        fb_id = row[0] if row else 0
        db_session.commit()

        await event_bus.emit_step_done(
            STEP, corr, confidence_score=100,
            source="learning_service",
            object_id=object_id, object_type=object_type,
            payload={"feedback_id": fb_id, "feedback_type": feedback_type},
        )
        logger.info("feedback recorded id=%d type=%s obj=%s/%d", fb_id, feedback_type, object_type, object_id)
        return fb_id

    except Exception as exc:
        db_session.rollback()
        await event_bus.emit_step_error(STEP, corr, error=str(exc), source="learning_service")
        raise


def get_feedback_metrics(db_session: Session, days: int = 30) -> dict[str, Any]:
    """
    Métriques agrégées sur les N derniers jours :
    - Taux d'extraction correcte
    - Score QA moyen des docs
    - % docs approuvés / rejetés
    - % envois réussis / échoués
    - Réponses contacts positives / négatives
    - Top flags d'erreur
    """
    cutoff = datetime.utcnow() - timedelta(days=days)

    # Comptages par type
    counts_rows = db_session.execute(sql_text("""
        SELECT feedback_type, COUNT(*) AS cnt, AVG(score) AS avg_score
        FROM wbccgroup_feedback_learning
        WHERE created_at >= :cutoff
        GROUP BY feedback_type
    """), {"cutoff": cutoff}).fetchall()

    counts: dict[str, dict] = {}
    for r in counts_rows:
        counts[r[0]] = {"count": r[1], "avg_score": round(r[2], 1) if r[2] else None}

    ext_ok  = counts.get("EXTRACTION_CORRECT", {}).get("count", 0)
    ext_ko  = counts.get("EXTRACTION_INCORRECT", {}).get("count", 0)
    doc_ok  = counts.get("DOC_APPROVED", {}).get("count", 0)
    doc_ko  = counts.get("DOC_REJECTED", {}).get("count", 0)
    send_ok = counts.get("SEND_SUCCESS", {}).get("count", 0)
    send_ko = counts.get("SEND_FAILED", {}).get("count", 0)
    resp_p  = counts.get("CONTACT_RESPONSE_POSITIVE", {}).get("count", 0)
    resp_n  = counts.get("CONTACT_RESPONSE_NEGATIVE", {}).get("count", 0)

    return {
        "period_days": days,
        "extraction_accuracy": round(ext_ok / max(ext_ok + ext_ko, 1) * 100, 1),
        "doc_approval_rate":   round(doc_ok / max(doc_ok + doc_ko, 1) * 100, 1),
        "send_success_rate":   round(send_ok / max(send_ok + send_ko, 1) * 100, 1),
        "contact_response_rate": round(resp_p / max(resp_p + resp_n, 1) * 100, 1),
        "total_feedbacks":     sum(c.get("count", 0) for c in counts.values()),
        "by_type":             counts,
    }


def get_prompt_performance(db_session: Session, prompt_version: str) -> dict[str, Any]:
    """
    Performance d'un prompt versionné : score QA moyen, taux d'approbation,
    nombre de régénérations.
    """
    row = db_session.execute(sql_text("""
        SELECT COUNT(*) AS total,
               AVG(qa_score) AS avg_qa,
               SUM(CASE WHEN validation_humaine_requise = 0 THEN 1 ELSE 0 END) AS auto_approved,
               SUM(CASE WHEN send_status = 'approved' THEN 1 ELSE 0 END) AS human_approved,
               SUM(CASE WHEN send_status = 'rejected' THEN 1 ELSE 0 END) AS rejected
        FROM wbccgroup_document_genere
        WHERE prompt_version = :pv
    """), {"pv": prompt_version}).fetchone()

    if not row or not row[0]:
        return {"prompt_version": prompt_version, "total": 0}

    total = row[0]
    return {
        "prompt_version":    prompt_version,
        "total_documents":   total,
        "avg_qa_score":      round(row[1], 1) if row[1] else 0,
        "auto_approved":     row[2] or 0,
        "human_approved":    row[3] or 0,
        "rejected":          row[4] or 0,
        "approval_rate":     round(((row[2] or 0) + (row[3] or 0)) / max(total, 1) * 100, 1),
    }
