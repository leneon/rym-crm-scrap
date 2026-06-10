"""
dossier_360_service.py — Sprint 5.1 : dossier.assemble_360
============================================================
Agrège toutes les données d'un dossier arrêté en un objet Dossier360
qui est la source unique pour :
  - La génération documentaire (Sprint 7)
  - Le scoring filiales (Sprint 5.2)
  - La planification des tâches (Sprint 8)

Sources agrégées :
  - wbccgroup_arrete + wbccgroup_extraction_versionnee
  - wbccgroup_immeuble
  - wbccgroup_contact / societes liés (copros, locataires, syndics)
  - wbccgroup_source_recherche (résultats de research.execute)
  - wbccgroup_history (historique CRM)
"""

from __future__ import annotations

import json
import logging
from datetime import date, datetime
from typing import Any

from app.core.event_bus import event_bus
from app.schemas.v2_schemas import (
    Dossier360, ImmeubleResume, ContactResume, ExtractedFacts,
    LotTouche, PartieCommune, RegimeImmo, RoleActeur, CanalEnvoi,
)

logger = logging.getLogger(__name__)


# ══════════════════════════════════════════════════════════════════════════════
# Helpers de calcul
# ══════════════════════════════════════════════════════════════════════════════

def _days_since(dt: Any) -> int | None:
    """Nombre de jours depuis une date (datetime ou date)."""
    if dt is None:
        return None
    if isinstance(dt, datetime):
        dt = dt.date()
    if isinstance(dt, date):
        return (date.today() - dt).days
    return None


def _anciennete_bucket(days: int | None) -> str:
    if days is None:
        return "inconnu"
    if days <= 60:
        return "recent"
    if days <= 365:
        return "intermediaire"
    return "ancien_non_leve"


def _delais_restants(facts: ExtractedFacts, date_arrete: Any) -> int | None:
    """Estime les jours restants avant expiration du délai principal."""
    if not facts.delai_execution_jours:
        return None
    days_elapsed = _days_since(date_arrete) or 0
    restant = facts.delai_execution_jours - days_elapsed
    return max(0, restant)


def _canaux_contact(row_contact: Any) -> list[CanalEnvoi]:
    """Déduit les canaux disponibles depuis une ligne contact."""
    canaux: list[CanalEnvoi] = []
    if row_contact.get("email"):
        canaux.append(CanalEnvoi.EMAIL)
    if row_contact.get("tel") or row_contact.get("businessPhone"):
        canaux.append(CanalEnvoi.APPEL)
    if row_contact.get("adresse") or row_contact.get("address"):
        canaux.append(CanalEnvoi.POSTAL)
    return canaux or [CanalEnvoi.POSTAL]


def _role_from_string(role_str: str | None) -> RoleActeur:
    if not role_str:
        return RoleActeur.AUTRE
    mapping = {
        "coproprietaire": RoleActeur.COPROPRIETAIRE,
        "proprietaire":   RoleActeur.PROPRIETAIRE,
        "syndic":         RoleActeur.SYNDIC,
        "locataire":      RoleActeur.LOCATAIRE,
        "occupant":       RoleActeur.OCCUPANT,
        "commerce":       RoleActeur.COMMERCE,
        "avocat":         RoleActeur.AVOCAT,
        "expert":         RoleActeur.EXPERT,
    }
    return mapping.get(role_str.lower(), RoleActeur.AUTRE)


# ══════════════════════════════════════════════════════════════════════════════
# Assemblage immeuble
# ══════════════════════════════════════════════════════════════════════════════

def _assemble_immeuble(db_session, id_arrete: int, facts: ExtractedFacts) -> ImmeubleResume | None:
    """Charge et structure les données de l'immeuble lié."""
    from sqlalchemy import text as sql_text

    row = db_session.execute(
        sql_text("""
            SELECT i.idImmeuble, i.adresse, i.adresse2, i.codePostal, i.ville,
                   i.building_key, i.adresse_norm,
                   i.regime_hypothesis, i.regime_confidence,
                   i.latitude, i.longitude
            FROM wbccgroup_arrete_immeuble ai
            JOIN wbccgroup_immeuble i ON i.idImmeuble = ai.idImmeubleF
            WHERE ai.idArreteF = :id
            ORDER BY ai.idArreteImmeuble DESC LIMIT 1
        """),
        {"id": id_arrete},
    ).fetchone()

    if not row:
        return None

    adresse_parts = [row[1] or "", row[2] or "", row[4] or ""]
    adresse_complete = ", ".join(p for p in adresse_parts if p).strip()
    if row[3]:
        adresse_complete = f"{adresse_complete} {row[3]}".strip()

    regime_str = row[7] or "inconnu"
    try:
        regime = RegimeImmo(regime_str)
    except ValueError:
        regime = RegimeImmo.INCONNU

    gps = None
    if row[9] and row[10]:
        gps = {"lat": float(row[9]), "lon": float(row[10])}

    return ImmeubleResume(
        id_immeuble=row[0],
        adresse_complete=adresse_complete,
        adresse_norm=row[6],
        building_key=row[5],
        regime=regime,
        regime_confidence=row[8] or 0,
        lots_touches=[
            LotTouche(lot_label=lt.lot_label, etage=lt.etage, description=lt.description)
            for lt in facts.lots_touches
        ],
        parties_communes=[
            PartieCommune(zone=pc.zone, description=pc.description)
            for pc in facts.parties_communes
        ],
        coordonnees_gps=gps,
    )


# ══════════════════════════════════════════════════════════════════════════════
# Assemblage contacts
# ══════════════════════════════════════════════════════════════════════════════

def _assemble_contacts(db_session, id_immeuble: int | None, id_arrete: int) -> list[ContactResume]:
    """Charge les contacts liés à l'immeuble depuis le CRM."""
    if not id_immeuble:
        return []

    from sqlalchemy import text as sql_text
    contacts: list[ContactResume] = []

    # Contacts (personnes physiques)
    rows_contacts = db_session.execute(
        sql_text("""
            SELECT c.idContact, c.prenom, c.nom, c.email, c.tel,
                   c.adresse, c.statut
            FROM wbccgroup_contact c
            JOIN wbccgroup_contact_immeuble ci ON ci.idContactF = c.idContact
            WHERE ci.idImmeubleF = :id_immeuble
              AND c.etatContact = 1
        """),
        {"id_immeuble": id_immeuble},
    ).fetchall()

    for r in rows_contacts:
        nom_complet = f"{r[1] or ''} {r[2] or ''}".strip()
        row_dict = {"email": r[3], "tel": r[4], "adresse": r[5]}
        contacts.append(ContactResume(
            id_contact=r[0],
            nom_complet=nom_complet,
            role=_role_from_string(r[6]),
            email=r[3],
            telephone=r[4],
            adresse=r[5],
            canaux_disponibles=_canaux_contact(row_dict),
        ))

    # Sociétés (companies)
    rows_soc = db_session.execute(
        sql_text("""
            SELECT s.idCompany, s.name, s.email, s.businessPhone,
                   CONCAT_WS(' ',
                       NULLIF(s.businessLine1, ''),
                       NULLIF(s.businessPostalCode, ''),
                       NULLIF(s.businessCity, '')
                   ) AS adresse
            FROM wbccgroup_company s
            JOIN wbccgroup_company_immeuble si ON si.idCompanyF = s.idCompany
            WHERE si.idImmeubleF = :id_immeuble
        """),
        {"id_immeuble": id_immeuble},
    ).fetchall()

    for r in rows_soc:
        row_dict = {"email": r[2], "businessPhone": r[3], "adresse": r[4]}
        contacts.append(ContactResume(
            id_company=r[0],
            nom_complet=r[1],
            role=RoleActeur.AUTRE,
            email=r[2],
            telephone=r[3],
            adresse=r[4],
            canaux_disponibles=_canaux_contact(row_dict),
        ))

    return contacts


def _load_crm_history(db_session, id_immeuble: int | None) -> list[dict[str, Any]]:
    """Charge les 10 derniers événements CRM liés à l'immeuble."""
    if not id_immeuble:
        return []
    try:
        from sqlalchemy import text as sql_text
        rows = db_session.execute(
            sql_text("""
                SELECT action, note, dateCreation
                FROM wbccgroup_history
                WHERE idImmeubleF = :id
                ORDER BY dateCreation DESC LIMIT 10
            """),
            {"id": id_immeuble},
        ).fetchall()
        return [{"action": r[0], "note": r[1], "date": str(r[2])} for r in rows]
    except Exception:
        return []


# ══════════════════════════════════════════════════════════════════════════════
# Service principal
# ══════════════════════════════════════════════════════════════════════════════

async def assemble_dossier_360(
    id_arrete: int,
    correlation_id: str = "",
    *,
    db_session=None,
) -> Dossier360:
    """
    Assemble le Dossier360 complet pour un arrêté.

    Charge et agrège :
      1. Arrêté + extraction LLM
      2. Immeuble (adresse, régime, lots, GPS)
      3. Contacts CRM (propriétaires, syndic, occupants)
      4. Historique CRM
      5. Calcul ancienneté + délais restants

    Parameters
    ----------
    id_arrete : int
    correlation_id : str
    db_session : Session SQLAlchemy

    Returns
    -------
    Dossier360
    """
    step = "dossier.assemble_360"

    await event_bus.emit_step_start(
        step, correlation_id,
        source="dossier_360_service",
        object_id=id_arrete,
        object_type="arrete",
    )

    try:
        from sqlalchemy import text as sql_text

        if db_session is None:
            raise ValueError("db_session requis")

        # 1. Charger l'arrêté
        arrete_row = db_session.execute(
            sql_text("""
                SELECT numeroArrete, dateArrete, pipeline_step, pipeline_confidence
                FROM wbccgroup_arrete WHERE idArrete = :id
            """),
            {"id": id_arrete},
        ).fetchone()

        if not arrete_row:
            raise ValueError(f"Arrêté {id_arrete} introuvable")

        numero_arrete = arrete_row[0]
        date_arrete = arrete_row[1]

        # 2. Charger la dernière extraction
        ext_row = db_session.execute(
            sql_text("""
                SELECT extraction_data, confidence_score
                FROM wbccgroup_extraction_versionnee
                WHERE idArreteF = :id ORDER BY id DESC LIMIT 1
            """),
            {"id": id_arrete},
        ).fetchone()

        facts: ExtractedFacts | None = None
        pipeline_confidence = 0

        if ext_row and ext_row[0]:
            facts = ExtractedFacts.model_validate(json.loads(ext_row[0]))
            pipeline_confidence = ext_row[1] or 0
        else:
            facts = ExtractedFacts()

        # 3. Assembler l'immeuble
        immeuble = _assemble_immeuble(db_session, id_arrete, facts)
        id_immeuble = immeuble.id_immeuble if immeuble else None

        # 4. Assembler les contacts
        contacts = _assemble_contacts(db_session, id_immeuble, id_arrete)

        # Enrichir contacts avec historique CRM
        history = _load_crm_history(db_session, id_immeuble)
        for c in contacts:
            c.historique_crm = [h for h in history]

        # 5. Calculs ancienneté / délais
        days_since = _days_since(date_arrete)
        bucket = _anciennete_bucket(days_since)
        delais_restants = _delais_restants(facts, date_arrete) if facts else None

        # Dossier key
        bk = immeuble.building_key if immeuble else ""
        dossier_key = f"{bk}_{id_arrete}" if bk else f"arrete_{id_arrete}"

        # 6. Vérifier s'il faut une revue
        review_reasons: list[str] = []
        if pipeline_confidence < 75:
            review_reasons.append(f"confidence_extraction={pipeline_confidence}")
        if not contacts:
            review_reasons.append("aucun_contact_identifie")
        if not immeuble:
            review_reasons.append("immeuble_non_resolu")

        dossier = Dossier360(
            dossier_key=dossier_key,
            correlation_id=correlation_id or dossier_key,
            id_arrete=id_arrete,
            numero_arrete=numero_arrete,
            faits_extraits=facts,
            immeuble=immeuble,
            contacts=contacts,
            pipeline_step=arrete_row[2] or step,
            pipeline_confidence=pipeline_confidence,
            anciennete_bucket=bucket,
            delais_restants_jours=delais_restants,
            review_required=bool(review_reasons),
            review_reasons=review_reasons,
        )

        # 7. Mettre à jour pipeline_step
        db_session.execute(
            sql_text("""
                UPDATE wbccgroup_arrete
                SET pipeline_step = 'dossier.assemble_360.done'
                WHERE idArrete = :id
            """),
            {"id": id_arrete},
        )
        db_session.commit()

        # 8. Émettre événement
        payload = {
            "dossier_key":       dossier_key,
            "nb_contacts":       len(contacts),
            "immeuble_resolu":   immeuble is not None,
            "regime":            immeuble.regime.value if immeuble else "inconnu",
            "anciennete_bucket": bucket,
            "delais_restants":   delais_restants,
            "review_required":   dossier.review_required,
        }

        if dossier.review_required:
            await event_bus.emit_review_needed(
                step, correlation_id,
                reason=" | ".join(review_reasons),
                confidence_score=pipeline_confidence,
                source="dossier_360_service",
                object_id=id_arrete,
            )
        else:
            await event_bus.emit_step_done(
                step, correlation_id,
                confidence_score=pipeline_confidence,
                source="dossier_360_service",
                object_id=id_arrete,
                object_type="arrete",
                payload=payload,
            )

        logger.info(
            "dossier_360 arrete=%d — contacts=%d, immeuble=%s, bucket=%s, delais=%s",
            id_arrete, len(contacts),
            immeuble.adresse_complete[:40] if immeuble else "?",
            bucket, delais_restants,
        )

        return dossier

    except Exception as exc:
        await event_bus.emit_step_error(
            step, correlation_id,
            error=str(exc),
            source="dossier_360_service",
            object_id=id_arrete,
            object_type="arrete",
        )
        raise
