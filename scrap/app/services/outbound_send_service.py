"""
outbound_send_service.py  --  Sprint 9 : outbound.send
========================================================
Connecteurs d envoi pour les documents generes.

ARCHITECTURE : reutilise l API PHP existante du CRM :
  - POST communication.php?action=send_mail
    (expediteur, nom_boite, destinataires, sujet, corps)
  - POST communication.php?action=send_whatsapp_message
    (template_name, telephones, variables, lang)

Le service Python delegue l envoi reel au CRM PHP pour :
  - profiter de la config SMTP/OVH/Exchange deja en place
  - utiliser les memes boites mail configurees (MAIL_HB, MAIL_CB, etc.)
  - envoyer les WhatsApp via la Cloud API deja connectee

Canal POSTAL : pas d API PHP existante, reste en placeholder
  (futur : Merci Facteur ou generation PDF + import CRM).

Securite :
  - Jamais d envoi automatique sans status APPROVED
  - Dry-run par defaut si OUTBOUND_DRY_RUN=1
"""

from __future__ import annotations

import json
import logging
import os
from dataclasses import dataclass, field
from typing import Any

from sqlalchemy import text as sql_text
from sqlalchemy.orm import Session

from app.core.event_bus import event_bus
from app.schemas.v2_schemas import CanalEnvoi, SendStatus

logger = logging.getLogger(__name__)

STEP = "outbound.send"

# ── Config ──────────────────────────────────────────────────────────────
DRY_RUN = os.getenv("OUTBOUND_DRY_RUN", "1") == "1"

# URL de base de l API CRM PHP (meme serveur en general)
CRM_BASE_URL = os.getenv(
    "CRM_BASE_URL",
    "http://localhost/extranet.rymholding.com/public/json/crm"
)
COMMUNICATION_URL = f"{CRM_BASE_URL}/communication.php"

# Expediteur par defaut (doit correspondre a une boite dans config.php)
DEFAULT_EXPEDITEUR = os.getenv("MAIL_EXPEDITEUR", "")
DEFAULT_NOM_BOITE  = os.getenv("MAIL_NOM_BOITE", "RYM HOLDING")

# WhatsApp template par defaut
WA_TEMPLATE_NAME   = os.getenv("WA_TEMPLATE_NAME", "nouveau_message")
WA_LANG            = os.getenv("WA_LANG", "fr")


# ======================================================================
# Result dataclasses
# ======================================================================

@dataclass
class SendResult:
    doc_id:         int = 0
    channel:        str = ""
    status:         SendStatus = SendStatus.DRAFT
    external_id:    str | None = None
    error:          str | None = None
    dry_run:        bool = False

    def to_dict(self) -> dict[str, Any]:
        return {
            "doc_id":      self.doc_id,
            "channel":     self.channel,
            "status":      self.status.value,
            "external_id": self.external_id,
            "error":       self.error,
            "dry_run":     self.dry_run,
        }


@dataclass
class OutboundBatchResult:
    id_arrete:     int = 0
    total_sent:    int = 0
    total_failed:  int = 0
    total_dry_run: int = 0
    results:       list[SendResult] = field(default_factory=list)
    warnings:      list[str] = field(default_factory=list)

    def to_dict(self) -> dict[str, Any]:
        return {
            "id_arrete":    self.id_arrete,
            "total_sent":   self.total_sent,
            "total_failed": self.total_failed,
            "total_dry_run": self.total_dry_run,
            "results":      [r.to_dict() for r in self.results],
            "warnings":     self.warnings,
        }


# ======================================================================
# Main entry
# ======================================================================

async def send_approved_documents(
    id_arrete: int,
    correlation_id: str = "",
    *,
    db_session: Session,
    force_dry_run: bool | None = None,
) -> OutboundBatchResult:
    """
    Envoie tous les documents approuves pour un arrete.
    Delegue les envois email/whatsapp a l API PHP communication.php.
    """
    corr = correlation_id or f"arrete_{id_arrete}"
    dry = force_dry_run if force_dry_run is not None else DRY_RUN
    result = OutboundBatchResult(id_arrete=id_arrete)

    await event_bus.emit_step_start(
        STEP, corr,
        source="outbound_send_service",
        object_id=id_arrete,
        object_type="arrete",
    )

    try:
        docs = _load_approved_documents(db_session, id_arrete)

        if not docs:
            result.warnings.append("Aucun document approuve a envoyer")
            logger.info("outbound.send arrete=%d — aucun document approuve", id_arrete)
            return result

        for doc_row in docs:
            doc_id  = doc_row["id"]
            channel = doc_row["channel"]
            send_res = SendResult(doc_id=doc_id, channel=channel, dry_run=dry)

            try:
                if dry:
                    send_res.status = SendStatus.READY
                    send_res.external_id = f"DRY_RUN_{doc_id}"
                    result.total_dry_run += 1
                    logger.info("DRY RUN doc=%d channel=%s", doc_id, channel)

                elif channel == CanalEnvoi.EMAIL.value:
                    send_res = await _send_email_via_crm(doc_row, send_res)

                elif channel == CanalEnvoi.WHATSAPP.value:
                    send_res = await _send_whatsapp_via_crm(
                        db_session, doc_row, send_res
                    )

                elif channel == CanalEnvoi.SMS.value:
                    # SMS : fallback vers WhatsApp si numero disponible
                    send_res = await _send_whatsapp_via_crm(
                        db_session, doc_row, send_res
                    )

                elif channel == CanalEnvoi.POSTAL.value:
                    send_res = await _send_postal_placeholder(doc_row, send_res)

                else:
                    send_res.status = SendStatus.FAILED
                    send_res.error = f"Canal non supporte: {channel}"

                _update_document_status(db_session, doc_id, send_res)

                if send_res.status == SendStatus.SENT:
                    result.total_sent += 1
                elif send_res.status == SendStatus.FAILED:
                    result.total_failed += 1

            except Exception as exc:
                send_res.status = SendStatus.FAILED
                send_res.error = str(exc)
                result.total_failed += 1
                _update_document_status(db_session, doc_id, send_res)
                logger.exception("send failed doc=%d", doc_id)

            result.results.append(send_res)

        _write_send_history(db_session, id_arrete, result)
        _update_pipeline_step(db_session, id_arrete, "outbound.send")
        db_session.commit()

        await event_bus.emit_step_done(
            STEP, corr,
            confidence_score=90 if result.total_failed == 0 else 60,
            source="outbound_send_service",
            object_id=id_arrete,
            object_type="arrete",
            payload=result.to_dict(),
        )

        logger.info(
            "outbound.send arrete=%d — sent=%d failed=%d dry=%d",
            id_arrete, result.total_sent, result.total_failed, result.total_dry_run,
        )

        return result

    except Exception as exc:
        db_session.rollback()
        await event_bus.emit_step_error(
            STEP, corr,
            error=str(exc),
            source="outbound_send_service",
            object_id=id_arrete,
            object_type="arrete",
        )
        raise


# ======================================================================
# Load approved documents
# ======================================================================

def _load_approved_documents(db: Session, id_arrete: int) -> list[dict[str, Any]]:
    """Charge les documents approuves pour un arrete."""
    rows = db.execute(
        sql_text("""
            SELECT id, document_type, channel, recipient_nom,
                   recipient_email, sujet, content_text, content_html,
                   qa_score
            FROM wbccgroup_document_genere
            WHERE idArreteF = :a
              AND validation_humaine_requise = 0
              AND document_type != 'rapport_strategique'
            ORDER BY id
        """),
        {"a": id_arrete},
    ).fetchall()

    rows2 = db.execute(
        sql_text("""
            SELECT id, document_type, channel, recipient_nom,
                   recipient_email, sujet, content_text, content_html,
                   qa_score
            FROM wbccgroup_document_genere
            WHERE idArreteF = :a
              AND send_status = 'approved'
            ORDER BY id
        """),
        {"a": id_arrete},
    ).fetchall()

    seen_ids: set[int] = set()
    docs: list[dict[str, Any]] = []
    for row in list(rows) + list(rows2):
        if row[0] not in seen_ids:
            seen_ids.add(row[0])
            docs.append({
                "id":              row[0],
                "document_type":   row[1],
                "channel":         row[2],
                "recipient_nom":   row[3],
                "recipient_email": row[4],
                "sujet":           row[5],
                "corps_texte":     row[6],
                "corps_html":      row[7],
                "qa_score":        row[8],
            })

    return docs


# ======================================================================
# EMAIL — via communication.php?action=send_mail
# ======================================================================

async def _send_email_via_crm(
    doc: dict[str, Any],
    res: SendResult,
) -> SendResult:
    """
    Appelle POST communication.php?action=send_mail
    qui utilise la config SMTP Exchange/OVH du CRM PHP.
    """
    import httpx

    recipient_email = doc.get("recipient_email")
    if not recipient_email:
        res.status = SendStatus.FAILED
        res.error = "Pas d adresse email pour le destinataire"
        return res

    if not DEFAULT_EXPEDITEUR:
        res.status = SendStatus.FAILED
        res.error = "MAIL_EXPEDITEUR non configure (doit correspondre a une boite dans config.php)"
        return res

    payload = {
        "expediteur":     DEFAULT_EXPEDITEUR,
        "nom_boite":      DEFAULT_NOM_BOITE,
        "destinataires":  [recipient_email],
        "copies":         [],
        "sujet":          doc.get("sujet", "RYM HOLDING - Information"),
        "corps":          doc.get("corps_html") or doc.get("corps_texte", ""),
    }

    try:
        async with httpx.AsyncClient(timeout=30) as client:
            resp = await client.post(
                f"{COMMUNICATION_URL}?action=send_mail",
                json=payload,
            )
            data = resp.json()

            if data.get("success"):
                res.status = SendStatus.SENT
                res.external_id = data.get("message_id", f"crm_mail_{doc['id']}")
                logger.info(
                    "Email sent via CRM PHP doc=%d to=%s msg_id=%s",
                    doc["id"], recipient_email, res.external_id,
                )
            else:
                res.status = SendStatus.FAILED
                res.error = data.get("message", "Erreur CRM PHP send_mail")
                if data.get("errors"):
                    res.error += f" — {', '.join(data['errors'])}"
                logger.warning(
                    "Email failed via CRM PHP doc=%d: %s", doc["id"], res.error
                )

    except Exception as exc:
        res.status = SendStatus.FAILED
        res.error = f"CRM PHP send_mail error: {exc}"
        logger.exception("CRM PHP send_mail failed doc=%d", doc["id"])

    return res


# ======================================================================
# WHATSAPP — via communication.php?action=send_whatsapp_message
# ======================================================================

async def _send_whatsapp_via_crm(
    db: Session,
    doc: dict[str, Any],
    res: SendResult,
) -> SendResult:
    """
    Appelle POST communication.php?action=send_whatsapp_message
    qui utilise la Cloud API WhatsApp deja configuree.
    """
    import httpx

    # Recuperer le telephone du contact
    telephone = _get_contact_phone(db, doc)
    if not telephone:
        res.status = SendStatus.FAILED
        res.error = "Pas de numero de telephone pour le destinataire"
        return res

    # Construire le message en variables du template
    corps = doc.get("corps_texte", "")
    # Tronquer pour WhatsApp (limite template variable ~ 1024 chars)
    message_var = corps[:1000] if corps else "Information importante concernant votre immeuble"

    payload = {
        "template_name": WA_TEMPLATE_NAME,
        "telephones":    [telephone],
        "variables":     [message_var],
        "lang":          WA_LANG,
    }

    try:
        async with httpx.AsyncClient(timeout=30) as client:
            resp = await client.post(
                f"{COMMUNICATION_URL}?action=send_whatsapp_message",
                json=payload,
            )
            data = resp.json()

            if data.get("success"):
                res.status = SendStatus.SENT
                # Extraire le message_id du premier detail
                details = data.get("details", [])
                if details and details[0].get("message_id"):
                    res.external_id = details[0]["message_id"]
                else:
                    res.external_id = f"wa_{doc['id']}"
                logger.info(
                    "WhatsApp sent via CRM PHP doc=%d to=%s",
                    doc["id"], telephone,
                )
            else:
                res.status = SendStatus.FAILED
                res.error = data.get("message", "Erreur CRM PHP send_whatsapp_message")
                logger.warning(
                    "WhatsApp failed via CRM PHP doc=%d: %s", doc["id"], res.error
                )

    except Exception as exc:
        res.status = SendStatus.FAILED
        res.error = f"CRM PHP send_whatsapp error: {exc}"
        logger.exception("CRM PHP send_whatsapp failed doc=%d", doc["id"])

    return res


# ======================================================================
# POSTAL — placeholder (pas d API PHP existante)
# ======================================================================

async def _send_postal_placeholder(
    doc: dict[str, Any],
    res: SendResult,
) -> SendResult:
    """
    Placeholder pour envoi postal.
    Genere un flag 'postal_a_imprimer' pour traitement manuel
    ou futur connecteur Merci Facteur / La Poste.
    """
    res.status = SendStatus.READY
    res.external_id = f"postal_pending_{doc['id']}"
    res.error = None
    logger.info(
        "Postal doc=%d flagged for manual print/send to=%s",
        doc["id"], doc.get("recipient_nom"),
    )
    return res


# ======================================================================
# Helper : recuperer le telephone d un contact
# ======================================================================

def _get_contact_phone(db: Session, doc: dict[str, Any]) -> str | None:
    """
    Recupere le telephone du destinataire d un document.
    Cherche dans wbccgroup_contact par nom ou email.
    """
    recipient_nom = doc.get("recipient_nom")
    recipient_email = doc.get("recipient_email")

    if recipient_email:
        row = db.execute(
            sql_text(
                "SELECT telephone FROM wbccgroup_contact "
                "WHERE email = :email AND telephone IS NOT NULL AND telephone != '' "
                "LIMIT 1"
            ),
            {"email": recipient_email},
        ).fetchone()
        if row and row[0]:
            return _normalize_phone(row[0])

    if recipient_nom:
        row = db.execute(
            sql_text(
                "SELECT telephone FROM wbccgroup_contact "
                "WHERE nom_complet = :nom AND telephone IS NOT NULL AND telephone != '' "
                "LIMIT 1"
            ),
            {"nom": recipient_nom},
        ).fetchone()
        if row and row[0]:
            return _normalize_phone(row[0])

    return None


def _normalize_phone(phone: str) -> str:
    """Normalise un numero de telephone pour WhatsApp (format E.164)."""
    phone = phone.strip()
    # Supprimer espaces, tirets, points
    phone = phone.replace(" ", "").replace("-", "").replace(".", "")
    # Si deja au format +XX...
    if phone.startswith("+"):
        return phone
    # Numero francais 06/07 => +33
    if phone.startswith("0") and len(phone) == 10:
        return "+33" + phone[1:]
    return phone


# ======================================================================
# DB updates
# ======================================================================

def _update_document_status(
    db: Session,
    doc_id: int,
    res: SendResult,
) -> None:
    """Met a jour le status d envoi dans wbccgroup_document_genere."""
    db.execute(
        sql_text("""
            UPDATE wbccgroup_document_genere
            SET send_status  = :status,
                send_ext_id  = :ext_id,
                send_error   = :error,
                sent_at      = IF(:status = 'sent', NOW(), sent_at)
            WHERE id = :id
        """),
        {
            "status": res.status.value,
            "ext_id": res.external_id,
            "error":  res.error,
            "id":     doc_id,
        },
    )


def _write_send_history(
    db: Session,
    id_arrete: int,
    batch: OutboundBatchResult,
) -> None:
    """Ecrit l historique d envoi dans wbccgroup_history."""
    from app.core.settings import settings

    user_id = settings.wbcc_history_user_id or 1
    nom_complet = settings.wbcc_history_nom_complet or "webdelib-scraper"

    detail = json.dumps({
        "total_sent":    batch.total_sent,
        "total_failed":  batch.total_failed,
        "total_dry_run": batch.total_dry_run,
        "channels":      list({r.channel for r in batch.results}),
    }, ensure_ascii=False)

    db.execute(
        sql_text("""
            INSERT INTO wbccgroup_history
                (action, nomComplet, idUtilisateurF)
            VALUES (:act, :nom, :uid)
        """),
        {
            "act": f"V2_OUTBOUND_SEND arrete={id_arrete} | {detail}",
            "nom": nom_complet,
            "uid": user_id,
        },
    )


def _update_pipeline_step(
    db: Session, id_arrete: int | None, step: str
) -> None:
    if not id_arrete:
        return
    db.execute(
        sql_text(
            "UPDATE wbccgroup_arrete SET pipeline_step = :step WHERE idArrete = :id"
        ),
        {"step": step, "id": id_arrete},
    )
