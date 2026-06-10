"""
task_engine_service.py  --  Sprint 8 : task.engine
====================================================
Moteur de creation et gestion des taches/actions CRM.

A partir du Dossier360 (scores + documents generes), le moteur :
  1. Determine les actions a creer (appels, relances, RDV, envois)
  2. Affecte une priorite et une echeance a chaque tache
  3. Stocke dans wbccgroup_task (nouvelle table V2)
  4. Emet les evenements pipeline correspondants

Types de taches :
  - APPEL_SORTANT     : appeler un contact (proprietaire, syndic…)
  - ENVOI_COURRIER    : poster un courrier physique
  - ENVOI_EMAIL       : envoyer un email
  - ENVOI_SMS         : envoyer un SMS
  - RDV_TERRAIN       : planifier une visite sur site
  - RELANCE           : relancer un contact sans reponse
  - VALIDATION_DOC    : valider manuellement un document (qa < 75)
  - REVIEW_EXTRACTION : revoir manuellement une extraction (confidence < 75)
"""

from __future__ import annotations

import json
import logging
from dataclasses import dataclass, field
from datetime import datetime, timedelta
from enum import Enum
from typing import Any

from sqlalchemy import text as sql_text
from sqlalchemy.orm import Session

from app.core.event_bus import event_bus
from app.schemas.v2_schemas import (
    CanalEnvoi,
    Dossier360,
    FilialeCode,
    GeneratedDocument,
    RoleActeur,
)

logger = logging.getLogger(__name__)

STEP = "task.engine"


# ======================================================================
# Enums
# ======================================================================

class TaskType(str, Enum):
    # ── Types existants ──
    APPEL_SORTANT           = "APPEL_SORTANT"
    ENVOI_COURRIER          = "ENVOI_COURRIER"
    ENVOI_EMAIL             = "ENVOI_EMAIL"
    ENVOI_SMS               = "ENVOI_SMS"
    RDV_TERRAIN             = "RDV_TERRAIN"
    RELANCE                 = "RELANCE"
    VALIDATION_DOC          = "VALIDATION_DOC"
    REVIEW_EXTRACTION       = "REVIEW_EXTRACTION"
    # ── Types CDC V2 manquants ──
    MERGE_REVIEW            = "MERGE_REVIEW"             # Doublon probable → arbitrage
    VALIDATE_FIRST_LETTER   = "VALIDATE_FIRST_LETTER"    # Valider 1er courrier propriétaire
    CALL_SHOP_INFO          = "CALL_SHOP_INFO"           # Appel commerce à l'adresse
    OPEN_CLAIM_MANAGEMENT   = "OPEN_CLAIM_MANAGEMENT"    # Ouverture gestion sinistre
    COLLECT_SUPPORTING_DOCS = "COLLECT_SUPPORTING_DOCS"  # Collecte pièces justificatives
    PREPARE_BATIRYM_BUDGET  = "PREPARE_BATIRYM_BUDGET"   # Pré-budget BATIRYM
    AUDIT_INSURANCE         = "AUDIT_INSURANCE"          # Audit assurance HB
    SCREEN_AIDS             = "SCREEN_AIDS"              # Screening aides ASSISTANCIA
    CLEANING_ASSESSMENT     = "CLEANING_ASSESSMENT"      # Évaluation nettoyage CLEAN & NET
    SYNDIC_ORIENTATION      = "SYNDIC_ORIENTATION"       # Orientation syndic CABINET BRUNO
    CLOSE_CASE              = "CLOSE_CASE"               # Clôture dossier
    ESCALADE_DIRECTION      = "ESCALADE_DIRECTION"       # Escalade vers direction
    FOLLOWUP_OWNER_POSTAL   = "FOLLOWUP_OWNER_POSTAL"    # Suivi après envoi postal
    FOLLOWUP_SYNDIC_EMAIL   = "FOLLOWUP_SYNDIC_EMAIL"    # Suivi après email syndic


class TaskPriority(str, Enum):
    CRITIQUE = "CRITIQUE"
    HAUTE    = "HAUTE"
    NORMALE  = "NORMALE"
    BASSE    = "BASSE"


class TaskStatus(str, Enum):
    A_FAIRE    = "A_FAIRE"
    EN_COURS   = "EN_COURS"
    TERMINEE   = "TERMINEE"
    ANNULEE    = "ANNULEE"


# ======================================================================
# Task dataclass
# ======================================================================

@dataclass
class TaskItem:
    task_type:      TaskType
    priority:       TaskPriority
    title:          str
    description:    str = ""
    assigned_to:    str | None = None     # identifiant operateur
    contact_nom:    str | None = None
    contact_id:     int | None = None
    filiale:        FilialeCode | None = None
    echeance:       datetime | None = None
    metadata:       dict[str, Any] = field(default_factory=dict)

    def to_dict(self) -> dict[str, Any]:
        return {
            "task_type":   self.task_type.value,
            "priority":    self.priority.value,
            "title":       self.title,
            "description": self.description,
            "assigned_to": self.assigned_to,
            "contact_nom": self.contact_nom,
            "contact_id":  self.contact_id,
            "filiale":     self.filiale.value if self.filiale else None,
            "echeance":    self.echeance.isoformat() if self.echeance else None,
        }


# ======================================================================
# Result dataclass
# ======================================================================

@dataclass
class TaskEngineResult:
    id_arrete:      int = 0
    tasks_created:  int = 0
    tasks:          list[TaskItem] = field(default_factory=list)
    warnings:       list[str] = field(default_factory=list)

    def to_dict(self) -> dict[str, Any]:
        return {
            "id_arrete":     self.id_arrete,
            "tasks_created": self.tasks_created,
            "tasks":         [t.to_dict() for t in self.tasks],
            "warnings":      self.warnings,
        }


# ======================================================================
# Main entry
# ======================================================================

async def create_tasks(
    dossier: Dossier360,
    *,
    db_session: Session,
) -> TaskEngineResult:
    """
    Analyse le dossier et cree les taches CRM correspondantes.
    """
    corr = dossier.correlation_id
    result = TaskEngineResult(id_arrete=dossier.id_arrete or 0)
    now = datetime.utcnow()

    await event_bus.emit_step_start(
        STEP, corr,
        source="task_engine_service",
        object_id=dossier.id_arrete,
        object_type="arrete",
    )

    try:
        tasks: list[TaskItem] = []

        # ── 1. Taches de review si necessaire ──────────────────────────
        if dossier.review_required:
            tasks.append(TaskItem(
                task_type=TaskType.REVIEW_EXTRACTION,
                priority=TaskPriority.HAUTE,
                title=f"Revoir extraction arrete {dossier.numero_arrete or dossier.id_arrete}",
                description=f"Raisons: {', '.join(dossier.review_reasons)}",
                echeance=now + timedelta(hours=4),
            ))

        # ── 2. Taches de validation documents ─────────────────────────
        for doc in dossier.documents:
            if doc.validation_humaine_requise and not doc.qa_ok:
                tasks.append(TaskItem(
                    task_type=TaskType.VALIDATION_DOC,
                    priority=TaskPriority.HAUTE,
                    title=f"Valider {doc.document_type} pour {doc.recipient_nom or 'interne'}",
                    description=f"QA score: {doc.qa_score}, flags: {', '.join(doc.qa_flags[:3])}",
                    echeance=now + timedelta(hours=8),
                ))

        # ── 3. Taches d'envoi pour documents valides ──────────────────
        for doc in dossier.documents:
            if doc.qa_ok and doc.document_type != "rapport_strategique":
                task_type = _channel_to_task_type(doc.channel)
                if task_type:
                    tasks.append(TaskItem(
                        task_type=task_type,
                        priority=_priority_from_urgence(dossier),
                        title=f"Envoyer {doc.document_type} a {doc.recipient_nom or 'destinataire'}",
                        description=f"Canal: {doc.channel.value}",
                        contact_nom=doc.recipient_nom,
                        echeance=now + timedelta(days=1),
                        metadata={"channel": doc.channel.value},
                    ))

        # ── 4. Appels sortants pour dossiers chauds ───────────────────
        if dossier.scores and dossier.scores.dossier_chaud:
            # Appeler les contacts prioritaires
            contacts_appel = [
                c for c in dossier.contacts
                if c.telephone and c.role in (
                    RoleActeur.PROPRIETAIRE,
                    RoleActeur.COPROPRIETAIRE,
                    RoleActeur.SYNDIC,
                )
            ]
            for contact in contacts_appel[:3]:
                tasks.append(TaskItem(
                    task_type=TaskType.APPEL_SORTANT,
                    priority=TaskPriority.CRITIQUE if dossier.scores.urgence_score >= 80
                             else TaskPriority.HAUTE,
                    title=f"Appeler {contact.nom_complet} ({contact.role.value})",
                    description=f"Dossier chaud - score {dossier.scores.score_global}",
                    contact_nom=contact.nom_complet,
                    contact_id=contact.id_contact,
                    echeance=now + timedelta(hours=2),
                ))

        # ── 5. RDV terrain si urgence elevee ──────────────────────────
        if dossier.scores and dossier.scores.urgence_score >= 70:
            adresse = ""
            if dossier.immeuble:
                adresse = dossier.immeuble.adresse_complete or ""
            tasks.append(TaskItem(
                task_type=TaskType.RDV_TERRAIN,
                priority=TaskPriority.HAUTE,
                title=f"Visite terrain - {adresse[:50]}",
                description=f"Urgence {dossier.scores.urgence_score} - planifier sous 48h",
                echeance=now + timedelta(days=2),
            ))

        # ── 6. Relance J+7 systematique ───────────────────────────────
        if dossier.contacts:
            principal = dossier.contacts[0]
            tasks.append(TaskItem(
                task_type=TaskType.RELANCE,
                priority=TaskPriority.NORMALE,
                title=f"Relance J+7 - {principal.nom_complet or 'contact principal'}",
                description="Relance automatique si pas de reponse au premier contact",
                contact_nom=principal.nom_complet,
                contact_id=principal.id_contact,
                echeance=now + timedelta(days=7),
            ))

        # ── 7. Taches par filiale prioritaire (CDC V2 complet) ────────
        if dossier.scores:
            filiale_map = {
                FilialeCode.BATIRYM:      (TaskType.PREPARE_BATIRYM_BUDGET, "Pré-budget travaux BATIRYM", 72),
                FilialeCode.HB_ASSURANCE: (TaskType.AUDIT_INSURANCE,        "Audit assurance HB",         72),
                FilialeCode.ASSISTANCIA:  (TaskType.SCREEN_AIDS,            "Screening aides ASSISTANCIA",120),
                FilialeCode.CLEAN_NET:    (TaskType.CLEANING_ASSESSMENT,    "Évaluation nettoyage CLEAN", 72),
                FilialeCode.BRUNO:        (TaskType.SYNDIC_ORIENTATION,     "Orientation syndic BRUNO",  120),
            }
            for fs in dossier.top_filiales(7):
                if fs.score >= 50 and fs.filiale in filiale_map:
                    tt, label, hours = filiale_map[fs.filiale]
                    tasks.append(TaskItem(
                        task_type=tt,
                        priority=TaskPriority.HAUTE if fs.score >= 70 else TaskPriority.NORMALE,
                        title=f"{label} — {dossier.numero_arrete or dossier.id_arrete}",
                        description=f"Score filiale {fs.score}/100",
                        filiale=fs.filiale,
                        echeance=now + timedelta(hours=hours),
                    ))
                elif fs.score >= 60:
                    # Filiales sans tâche spécifique → appel de qualification
                    tasks.append(TaskItem(
                        task_type=TaskType.APPEL_SORTANT,
                        priority=TaskPriority.NORMALE,
                        title=f"Qualifier opportunite {fs.filiale.value}",
                        description=f"Score {fs.score}",
                        filiale=fs.filiale,
                        echeance=now + timedelta(days=3),
                    ))

        # ── 8. Validation 1er courrier propriétaire ──────────────────
        if dossier.documents:
            first_postal = next(
                (d for d in dossier.documents
                 if d.document_type == "courrier_proprietaire" and d.channel == CanalEnvoi.POSTAL),
                None,
            )
            if first_postal:
                tasks.append(TaskItem(
                    task_type=TaskType.VALIDATE_FIRST_LETTER,
                    priority=TaskPriority.HAUTE,
                    title=f"Valider 1er courrier postal — {first_postal.recipient_nom or 'propriétaire'}",
                    description="Premier envoi postal propriétaire — validation direction requise.",
                    contact_nom=first_postal.recipient_nom,
                    echeance=now + timedelta(hours=24),
                ))

        # ── 9. Appel commerce si commerce identifié à l'adresse ──────
        commerces = [c for c in dossier.contacts if c.role == RoleActeur.COMMERCE and c.telephone]
        for comm in commerces[:2]:
            tasks.append(TaskItem(
                task_type=TaskType.CALL_SHOP_INFO,
                priority=TaskPriority.NORMALE,
                title=f"Appel commerce — {comm.nom_complet}",
                description="Recueillir infos terrain (état immeuble, contacts, historique)",
                contact_nom=comm.nom_complet,
                contact_id=comm.id_contact,
                echeance=now + timedelta(hours=24),
            ))

        # ── Stocker toutes les taches ─────────────────────────────────
        for task in tasks:
            _store_task(db_session, dossier, task)

        result.tasks = tasks
        result.tasks_created = len(tasks)

        # Pipeline step
        _update_pipeline_step(db_session, dossier.id_arrete, "task.engine")
        db_session.commit()

        await event_bus.emit_step_done(
            STEP, corr,
            confidence_score=90,
            source="task_engine_service",
            object_id=dossier.id_arrete,
            object_type="arrete",
            payload={"tasks_created": len(tasks)},
        )

        logger.info(
            "task.engine arrete=%d — %d taches creees",
            result.id_arrete, result.tasks_created,
        )

        return result

    except Exception as exc:
        db_session.rollback()
        await event_bus.emit_step_error(
            STEP, corr,
            error=str(exc),
            source="task_engine_service",
            object_id=dossier.id_arrete,
            object_type="arrete",
        )
        raise


# ======================================================================
# Storage
# ======================================================================

def _store_task(
    db: Session,
    dossier: Dossier360,
    task: TaskItem,
) -> None:
    """Insere une tache dans wbccgroup_task."""
    db.execute(
        sql_text("""
            INSERT INTO wbccgroup_task
                (idArreteF, task_type, priority, status, title,
                 description, assigned_to, contact_nom, contact_id,
                 filiale, echeance, metadata, created_at)
            VALUES
                (:arrete, :ttype, :prio, :status, :title,
                 :desc, :assigned, :cnom, :cid,
                 :fil, :ech, :meta, NOW())
        """),
        {
            "arrete":   dossier.id_arrete,
            "ttype":    task.task_type.value,
            "prio":     task.priority.value,
            "status":   TaskStatus.A_FAIRE.value,
            "title":    task.title[:255],
            "desc":     task.description[:1000] if task.description else None,
            "assigned": task.assigned_to,
            "cnom":     task.contact_nom,
            "cid":      task.contact_id,
            "fil":      task.filiale.value if task.filiale else None,
            "ech":      task.echeance,
            "meta":     json.dumps(task.metadata, ensure_ascii=False) if task.metadata else None,
        },
    )


# ======================================================================
# Helpers
# ======================================================================

def _channel_to_task_type(channel: CanalEnvoi) -> TaskType | None:
    """Mappe un canal d'envoi vers un type de tache."""
    mapping = {
        CanalEnvoi.POSTAL:   TaskType.ENVOI_COURRIER,
        CanalEnvoi.EMAIL:    TaskType.ENVOI_EMAIL,
        CanalEnvoi.SMS:      TaskType.ENVOI_SMS,
        CanalEnvoi.APPEL:    TaskType.APPEL_SORTANT,
    }
    return mapping.get(channel)


def _priority_from_urgence(dossier: Dossier360) -> TaskPriority:
    """Determine la priorite en fonction du score d'urgence."""
    if not dossier.scores:
        return TaskPriority.NORMALE
    u = dossier.scores.urgence_score
    if u >= 80:
        return TaskPriority.CRITIQUE
    if u >= 60:
        return TaskPriority.HAUTE
    if u >= 30:
        return TaskPriority.NORMALE
    return TaskPriority.BASSE


# RoleActeur importé en haut du fichier via app.schemas.v2_schemas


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
