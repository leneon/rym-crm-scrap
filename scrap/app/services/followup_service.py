"""
followup_service.py — Étape 16 CDC : followup.loop
====================================================
Principe « jamais dormant » : tout dossier ayant eu une action externe
doit recevoir une relance si aucune réponse n'est enregistrée.

Règles d'escalade (jours après premier envoi) :
  J+7  → RELANCE (email ou postal)
  J+14 → APPEL_SORTANT
  J+21 → Escalade CRITIQUE → direction
  J+30 → CLOSE_CASE → décision manuelle

Appelé quotidiennement par le scheduler ou manuellement via POST /v2/followup.
"""

from __future__ import annotations

import json
import logging
from dataclasses import dataclass, field
from datetime import datetime, timedelta
from typing import Any

from sqlalchemy import text as sql_text
from sqlalchemy.orm import Session

from app.core.event_bus import event_bus

logger = logging.getLogger(__name__)
STEP = "followup.loop"

RELANCE_DELAY     = 7
APPEL_DELAY       = 14
ESCALADE_DELAY    = 21
CLOSE_CASE_DELAY  = 30


@dataclass
class FollowupResult:
    dossiers_scanned:  int = 0
    relances_created:  int = 0
    appels_created:    int = 0
    escalations:       int = 0
    closures_proposed: int = 0
    already_handled:   int = 0
    errors:            list[str] = field(default_factory=list)

    def to_dict(self) -> dict[str, Any]:
        return {k: getattr(self, k) for k in (
            "dossiers_scanned", "relances_created", "appels_created",
            "escalations", "closures_proposed", "already_handled",
        )} | {"errors": self.errors[:20]}


async def run_followup_loop(
    *, db_session: Session, dry_run: bool = False,
) -> FollowupResult:
    """Scanne les dossiers en attente et crée les tâches de suivi."""
    result = FollowupResult()
    now = datetime.utcnow()
    corr = f"followup_{now.strftime('%Y%m%d_%H%M%S')}"

    await event_bus.emit_step_start(STEP, corr, source="followup_service")

    try:
        # Dossiers avec au moins un doc envoyé depuis plus de RELANCE_DELAY jours
        rows = db_session.execute(sql_text("""
            SELECT DISTINCT d.idArreteF,
                   MIN(d.sent_at)    AS first_sent,
                   a.numeroArrete
            FROM wbccgroup_document_genere d
            JOIN wbccgroup_arrete a ON a.idArrete = d.idArreteF
            WHERE d.send_status = 'sent'
              AND d.sent_at IS NOT NULL
              AND d.sent_at < :cutoff
            GROUP BY d.idArreteF, a.numeroArrete
            ORDER BY first_sent ASC
            LIMIT 500
        """), {"cutoff": now - timedelta(days=RELANCE_DELAY)}).fetchall()

        for row in rows:
            id_arrete, first_sent, numero = row[0], row[1], row[2]
            result.dossiers_scanned += 1
            if not first_sent:
                continue
            days = (now - first_sent).days

            try:
                # Tâche de suivi active existante ?
                existing = db_session.execute(sql_text("""
                    SELECT task_type FROM wbccgroup_task
                    WHERE idArreteF = :a
                      AND task_type IN ('RELANCE','APPEL_SORTANT','ESCALADE_DIRECTION','CLOSE_CASE')
                      AND status IN ('A_FAIRE','EN_COURS')
                    LIMIT 1
                """), {"a": id_arrete}).fetchone()

                if existing:
                    result.already_handled += 1
                    continue

                # Dernière tâche terminée
                last = db_session.execute(sql_text("""
                    SELECT task_type FROM wbccgroup_task
                    WHERE idArreteF = :a
                      AND task_type IN ('RELANCE','APPEL_SORTANT','ESCALADE_DIRECTION','CLOSE_CASE')
                      AND status = 'TERMINEE'
                    ORDER BY completed_at DESC LIMIT 1
                """), {"a": id_arrete}).fetchone()
                last_type = last[0] if last else None

                ttype = prio = title = desc = None

                if days >= CLOSE_CASE_DELAY and last_type != "CLOSE_CASE":
                    ttype, prio = "CLOSE_CASE", "HAUTE"
                    title = f"Décision clôture — {numero or id_arrete}"
                    desc  = f"J+{days} sans réponse. Clôturer, réorienter ou RAR."
                    result.closures_proposed += 1
                elif days >= ESCALADE_DELAY and last_type not in ("ESCALADE_DIRECTION", "CLOSE_CASE"):
                    ttype, prio = "ESCALADE_DIRECTION", "CRITIQUE"
                    title = f"Escalade direction — {numero or id_arrete}"
                    desc  = f"J+{days} sans réponse. Arbitrage direction requis."
                    result.escalations += 1
                elif days >= APPEL_DELAY and last_type not in ("APPEL_SORTANT", "ESCALADE_DIRECTION", "CLOSE_CASE"):
                    ttype, prio = "APPEL_SORTANT", "HAUTE"
                    title = f"Appel suivi — {numero or id_arrete}"
                    desc  = f"J+{days} sans réponse au courrier."
                    result.appels_created += 1
                elif days >= RELANCE_DELAY and last_type is None:
                    ttype, prio = "RELANCE", "NORMALE"
                    title = f"Relance J+{days} — {numero or id_arrete}"
                    desc  = "Pas de réponse après premier envoi."
                    result.relances_created += 1

                if ttype and not dry_run:
                    _insert_task(db_session, id_arrete, ttype, prio, title, desc, now)

            except Exception as exc:
                result.errors.append(f"arrete={id_arrete}: {exc}")

        # Tâches A_FAIRE échues → escalade
        overdue = db_session.execute(sql_text("""
            SELECT t.idArreteF, t.task_type, a.numeroArrete
            FROM wbccgroup_task t
            JOIN wbccgroup_arrete a ON a.idArrete = t.idArreteF
            WHERE t.status = 'A_FAIRE'
              AND t.echeance IS NOT NULL
              AND t.echeance < :now
              AND t.task_type NOT IN ('ESCALADE_DIRECTION','CLOSE_CASE')
            LIMIT 200
        """), {"now": now}).fetchall()

        for orow in overdue:
            oid, otype, onum = orow[0], orow[1], orow[2]
            # Pas d'escalade déjà existante ?
            esc = db_session.execute(sql_text("""
                SELECT 1 FROM wbccgroup_task
                WHERE idArreteF = :a AND task_type = 'ESCALADE_DIRECTION'
                  AND status IN ('A_FAIRE','EN_COURS')
                LIMIT 1
            """), {"a": oid}).fetchone()
            if not esc and not dry_run:
                _insert_task(
                    db_session, oid, "ESCALADE_DIRECTION", "CRITIQUE",
                    f"Escalade — tâche {otype} échue — {onum or oid}",
                    f"Tâche {otype} non traitée dans les délais.", now,
                )
                result.escalations += 1

        if not dry_run:
            db_session.commit()

        await event_bus.emit_step_done(
            STEP, corr, confidence_score=95,
            source="followup_service", payload=result.to_dict(),
        )
        logger.info(
            "followup.loop — scannés=%d relances=%d appels=%d escalades=%d clôtures=%d",
            result.dossiers_scanned, result.relances_created,
            result.appels_created, result.escalations, result.closures_proposed,
        )
        return result

    except Exception as exc:
        db_session.rollback()
        await event_bus.emit_step_error(STEP, corr, error=str(exc), source="followup_service")
        raise


def _insert_task(db, id_arrete, ttype, prio, title, desc, now):
    ech_map = {"RELANCE": 2, "APPEL_SORTANT": 1, "ESCALADE_DIRECTION": 1, "CLOSE_CASE": 3}
    db.execute(sql_text("""
        INSERT INTO wbccgroup_task
            (idArreteF, task_type, priority, status, title, description,
             assigned_to, echeance, metadata, created_at)
        VALUES (:a, :t, :p, 'A_FAIRE', :title, :desc,
                :assigned, :ech, :meta, NOW())
    """), {
        "a": id_arrete, "t": ttype, "p": prio,
        "title": (title or "")[:255], "desc": (desc or "")[:1000],
        "assigned": "direction" if ttype == "ESCALADE_DIRECTION" else None,
        "ech": now + timedelta(days=ech_map.get(ttype, 2)),
        "meta": json.dumps({"source": "followup_loop", "auto": True}),
    })
