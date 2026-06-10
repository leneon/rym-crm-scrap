"""
crm_upsert_service.py  --  Sprint 6 : crm.upsert
=====================================================
Synchronise les donnees extraites (Dossier360) vers les tables CRM :
  - wbccgroup_immeuble  (mise a jour / creation)
  - wbccgroup_contact   (upsert contacts physiques)
  - wbccgroup_societe   (upsert contacts moraux / syndics)
  - wbccgroup_arrete_immeuble  (relation arrete <-> immeuble)
  - wbccgroup_history   (trace CRM de chaque action)

Principe : *never overwrite*, toujours enrichir.
  - Si un champ CRM a deja une valeur non vide, on ne le remplace pas
    (sauf si la nouvelle valeur a une confidence >= 90).
  - Les colonnes V2 (building_key, adresse_norm, regime...) sont mises
    a jour sans restriction.
"""

from __future__ import annotations

import json
import logging
from dataclasses import dataclass, field
from datetime import datetime
from typing import Any

from sqlalchemy import text as sql_text
from sqlalchemy.orm import Session

from app.core.event_bus import event_bus
from app.schemas.v2_schemas import (
    ContactResume,
    Dossier360,
    ImmeubleResume,
    RoleActeur,
)

logger = logging.getLogger(__name__)

STEP = "crm.upsert"


# ======================================================================
# Result dataclass
# ======================================================================

@dataclass
class UpsertResult:
    id_arrete:           int = 0
    immeuble_action:     str = "none"       # created | updated | skipped
    id_immeuble:         int | None = None
    contacts_created:    int = 0
    contacts_updated:    int = 0
    companies_created:   int = 0
    companies_updated:   int = 0
    history_entries:     int = 0
    warnings:            list[str] = field(default_factory=list)

    def to_dict(self) -> dict[str, Any]:
        return {
            "id_arrete":         self.id_arrete,
            "immeuble_action":   self.immeuble_action,
            "id_immeuble":       self.id_immeuble,
            "contacts_created":  self.contacts_created,
            "contacts_updated":  self.contacts_updated,
            "companies_created": self.companies_created,
            "companies_updated": self.companies_updated,
            "history_entries":   self.history_entries,
            "warnings":          self.warnings,
        }


# ======================================================================
# Main entry
# ======================================================================

async def upsert_crm(
    dossier: Dossier360,
    *,
    db_session: Session,
) -> UpsertResult:
    """
    Synchronise un Dossier360 complet vers le CRM.
    Retourne un UpsertResult avec le detail des operations.
    """
    corr = dossier.correlation_id
    result = UpsertResult(id_arrete=dossier.id_arrete or 0)

    await event_bus.emit_step_start(
        STEP, corr,
        source="crm_upsert_service",
        object_id=dossier.id_arrete,
        object_type="arrete",
    )

    try:
        # V2 doit suivre la logique V1: la persistance CRM passe par l'API PHP saveArrete.
        payload = _build_save_arrete_payload_from_dossier(dossier)
        from app.services.crm_save_arrete_service import save_arrete_to_crm

        crm_result = await save_arrete_to_crm(payload)
        if not crm_result.ok and not crm_result.skipped:
            raise RuntimeError(f"crm_save_arrete_service.save_arrete_to_crm failed: {crm_result.error}")

        # Alimenter le résumé d'upsert pour les étapes aval.
        imm_ids = crm_result.id_immeubles or []
        result.id_immeuble = imm_ids[0] if imm_ids else (dossier.immeuble.id_immeuble if dossier.immeuble else None)
        result.immeuble_action = "updated" if result.id_immeuble else "skipped"
        result.contacts_updated = len(crm_result.id_contacts or [])
        result.companies_updated = len(crm_result.id_companies or [])
        if crm_result.skipped:
            result.warnings.append(crm_result.error or "saveArrete skipped")

        # Push documentaire conservé (endpoint PHP dédié).
        if dossier.id_arrete:
            await _push_document_to_crm(db_session, dossier, result)

        # Ecriture historique + progression pipeline conservées.
        result.history_entries = _write_history(db_session, dossier, result)
        _update_pipeline_step(db_session, dossier.id_arrete, "crm.upsert")

        db_session.commit()

        await event_bus.emit_step_done(
            STEP, corr,
            confidence_score=90,
            source="crm_upsert_service",
            object_id=dossier.id_arrete,
            object_type="arrete",
            payload=result.to_dict(),
        )

        logger.info(
            "crm.upsert arrete=%d — imm=%s, contacts=%d/%d, companies=%d/%d",
            result.id_arrete,
            result.immeuble_action,
            result.contacts_created, result.contacts_updated,
            result.companies_created, result.companies_updated,
        )

        return result

    except Exception as exc:
        db_session.rollback()
        await event_bus.emit_step_error(
            STEP, corr,
            error=str(exc),
            source="crm_upsert_service",
            object_id=dossier.id_arrete,
            object_type="arrete",
        )
        raise


def _build_save_arrete_payload_from_dossier(dossier: Dossier360) -> dict[str, Any]:
    """Construit un payload saveArrete.php à partir d'un Dossier360 V2."""
    faits = dossier.faits_extraits
    imm = dossier.immeuble

    arrete_block = {
        "numeroArrete": (dossier.numero_arrete or (faits.numero_arrete if faits else "") or "")[:64],
        "titreArrete": (faits.resume_arrete if faits and faits.resume_arrete else "")[:255],
        "typeArrete": (faits.type_arrete.value if faits and faits.type_arrete else "")[:100],
        "dateArrete": (faits.date_signature if faits and faits.date_signature else None),
        "departementArrete": (faits.departement if faits and faits.departement else "")[:100],
        "communeArrete": (faits.commune if faits and faits.commune else "")[:100],
    }

    immeubles_payload: list[dict[str, Any]] = []
    if imm:
        adresse = (imm.adresse_complete or imm.adresse_norm or "")[:255]
        cp = ""
        ville = ""
        if faits:
            cp = (faits.code_postal or "")[:25]
            ville = (faits.commune or "")[:100]
        immeubles_payload.append(
            {
                "adresse": adresse,
                "codePostal": cp,
                "ville": ville,
                "departement": (faits.departement if faits and faits.departement else "")[:100],
                "liaisonArrete": "principal",
                "confidence": 0.95,
                "sourceExcerpt": "v2_crm_upsert",
            }
        )

    contacts_payload: list[dict[str, Any]] = []
    companies_payload: list[dict[str, Any]] = []
    for c in dossier.contacts:
        raw_name = (c.nom_complet or "").strip()
        parts = raw_name.split(" ", 1) if raw_name else [""]
        prenom = (parts[0] if len(parts) > 1 else "")[:100]
        nom = (parts[1] if len(parts) > 1 else parts[0])[:100]
        role = (c.role.value if c.role else "autre")[:50]
        adresse = (c.adresse or (imm.adresse_complete if imm and imm.adresse_complete else "") or "")[:255]

        if c.id_company:
            companies_payload.append(
                {
                    "name": raw_name[:255],
                    "businessPhone": (c.telephone or "")[:30],
                    "email": (c.email or "")[:255],
                    "businessLine1": adresse,
                    "businessPostal": (faits.code_postal if faits and faits.code_postal else "")[:10],
                    "businessCity": (faits.commune if faits and faits.commune else "")[:100],
                    "role": role,
                    "indexImmeubles": [0] if immeubles_payload else [],
                    "indexContactsGerants": [],
                }
            )
        else:
            contacts_payload.append(
                {
                    "civilite": "",
                    "prenom": prenom,
                    "nom": nom,
                    "tel": (c.telephone or "")[:30],
                    "email": (c.email or "")[:255],
                    "role": role,
                    "indexImmeubles": [0] if immeubles_payload else [],
                }
            )

    return {
        "arrete": arrete_block,
        "pdf": {},
        "immeubles": immeubles_payload,
        "contacts": contacts_payload,
        "companies": companies_payload,
        "meta": {
            "extractor": "v2_crm_upsert",
            "run_id": dossier.correlation_id or f"arrete_{dossier.id_arrete or 'unknown'}",
            "ai_confidence": dossier.pipeline_confidence or 0,
            "scraped_at": None,
        },
    }


# ======================================================================
# Document push helper (multi-serveur : scraper → CRM PHP)
# ======================================================================

async def _push_document_to_crm(
    db: Session,
    dossier: "Dossier360",
    result: UpsertResult,
) -> None:
    """
    Pousse le PDF de l'arrêté vers le CRM PHP via push_pdf_to_crm().
    - Récupère le chemin local du PDF depuis wbccgroup_arrete.pdfPath.
    - Collecte les IDs contacts/sociétés/immeuble déjà présents dans dossier.
    - Si le push est ignoré (CRM non configuré), n'écrit rien (le CRM
      est sur le même serveur → la gestion documentaire est faite directement).
    """
    from pathlib import Path as _Path
    from app.services.document_push_service import push_pdf_to_crm

    try:
        # Récupérer pdfPath depuis la DB (chemin local relatif au dossier scrap/)
        row = db.execute(
            sql_text("SELECT pdfPath, numeroArrete, dateArrete FROM wbccgroup_arrete WHERE idArrete = :id"),
            {"id": dossier.id_arrete},
        ).fetchone()

        if not row:
            return

        local_pdf_rel, numero_arrete, date_arrete = row[0], row[1], row[2]
        numero_arrete = numero_arrete or dossier.numero_arrete or ""

        if not local_pdf_rel:
            logger.debug("_push_document_to_crm: pdfPath vide pour arrete=%d — push ignoré", dossier.id_arrete)
            return

        local_pdf_abs = _Path(local_pdf_rel).resolve()
        if not local_pdf_abs.is_file():
            logger.debug(
                "_push_document_to_crm: PDF local introuvable %s pour arrete=%d — push ignoré",
                local_pdf_abs, dossier.id_arrete,
            )
            return

        # Collecter les IDs depuis le dossier
        id_contacts: list[int] = [
            int(c.id_contact) for c in dossier.contacts if c.id_contact and not c.id_company
        ]
        id_companies: list[int] = [
            int(c.id_company) for c in dossier.contacts if c.id_company
        ]
        id_immeubles: list[int] = [int(result.id_immeuble)] if result.id_immeuble else []

        date_str: str | None = None
        if date_arrete:
            try:
                date_str = date_arrete.strftime("%Y-%m-%d") if hasattr(date_arrete, "strftime") else str(date_arrete)[:10]
            except Exception:
                pass

        push_result = await push_pdf_to_crm(
            pdf_path=str(local_pdf_abs),
            numero_arrete=numero_arrete,
            id_arrete=dossier.id_arrete,
            nom_document=numero_arrete[:1024] if numero_arrete else None,
            date_arrete=date_str,
            id_immeubles=id_immeubles,
            id_contacts=id_contacts,
            id_companies=id_companies,
            auteur="scraper-v2",
        )

        if push_result.skipped:
            logger.debug("_push_document_to_crm: CRM non configuré — push ignoré pour arrete=%d", dossier.id_arrete)
        elif push_result.ok:
            logger.info(
                "_push_document_to_crm: OK arrete=%d id_document=%s url=%s",
                dossier.id_arrete, push_result.id_document, push_result.url_web,
            )
            # Mettre à jour pdfPath avec l'URL publique absolue si disponible
            pdf_ref = push_result.url_pdf_public or push_result.url_web
            if pdf_ref:
                db.execute(
                    sql_text("UPDATE wbccgroup_arrete SET pdfPath = :url WHERE idArrete = :id"),
                    {"url": pdf_ref, "id": dossier.id_arrete},
                )
        else:
            logger.warning(
                "_push_document_to_crm: push échoué pour arrete=%d — %s",
                dossier.id_arrete, push_result.error,
            )

    except Exception as exc:
        # Erreur non bloquante : on logue mais on ne propage pas
        logger.warning("_push_document_to_crm: exception pour arrete=%d — %s", dossier.id_arrete, exc)


# ======================================================================
# Immeuble upsert
# ======================================================================

def _upsert_immeuble(
    db: Session,
    imm: ImmeubleResume,
    id_arrete: int | None,
) -> tuple[int | None, str]:
    """
    Cree ou met a jour l'immeuble.
    Retourne (id_immeuble, action).
    """
    if imm.id_immeuble:
        # Update colonnes V2
        db.execute(
            sql_text("""
                UPDATE wbccgroup_immeuble
                SET building_key       = COALESCE(:bk, building_key),
                    adresse_norm       = COALESCE(:an, adresse_norm),
                    regime_hypothesis  = COALESCE(:rh, regime_hypothesis),
                    regime_confidence  = GREATEST(COALESCE(regime_confidence, 0), :rc)
                WHERE idImmeuble = :id
            """),
            {
                "bk": imm.building_key,
                "an": imm.adresse_norm,
                "rh": imm.regime.value if imm.regime else None,
                "rc": imm.regime_confidence,
                "id": imm.id_immeuble,
            },
        )
        return imm.id_immeuble, "updated"

    # Pas d'id_immeuble connu => chercher par building_key
    if imm.building_key:
        row = db.execute(
            sql_text(
                "SELECT idImmeuble FROM wbccgroup_immeuble "
                "WHERE building_key = :bk LIMIT 1"
            ),
            {"bk": imm.building_key},
        ).fetchone()
        if row:
            db.execute(
                sql_text("""
                    UPDATE wbccgroup_immeuble
                    SET adresse_norm       = COALESCE(:an, adresse_norm),
                        regime_hypothesis  = COALESCE(:rh, regime_hypothesis),
                        regime_confidence  = GREATEST(COALESCE(regime_confidence, 0), :rc)
                    WHERE idImmeuble = :id
                """),
                {
                    "an": imm.adresse_norm,
                    "rh": imm.regime.value if imm.regime else None,
                    "rc": imm.regime_confidence,
                    "id": row[0],
                },
            )
            return row[0], "updated"

    # Creation
    adresse = imm.adresse_complete or imm.adresse_norm or ""
    db.execute(
        sql_text("""
            INSERT INTO wbccgroup_immeuble
                (adresse, building_key, adresse_norm, regime_hypothesis, regime_confidence)
            VALUES (:adr, :bk, :an, :rh, :rc)
        """),
        {
            "adr": adresse,
            "bk":  imm.building_key,
            "an":  imm.adresse_norm,
            "rh":  imm.regime.value if imm.regime else None,
            "rc":  imm.regime_confidence,
        },
    )
    new_id_row = db.execute(sql_text("SELECT LAST_INSERT_ID()")).fetchone()
    new_id = new_id_row[0] if new_id_row else None
    return new_id, "created"


# ======================================================================
# Helper : split nom_complet → prenom / nom
# ======================================================================

def _split_nom_complet(nom_complet: str | None) -> tuple[str, str]:
    """Sépare 'Prénom NOM' en (prenom, nom). Fallback : ('', nom_complet)."""
    if not nom_complet:
        return ("", "")
    parts = nom_complet.strip().split(None, 1)
    if len(parts) == 2:
        return (parts[0], parts[1])
    return ("", parts[0])


# ======================================================================
# Contact upsert (personnes physiques)
# ======================================================================

def _find_existing_contact(db: Session, c: ContactResume) -> int | None:
    """
    Cherche un contact existant par ordre de fiabilité :
      1. email (si non vide)
      2. tel   (si non vide)
      3. prenom + nom (CONCAT exact)
    Retourne idContact ou None.
    """
    if c.email:
        row = db.execute(
            sql_text(
                "SELECT idContact FROM wbccgroup_contact "
                "WHERE email = :email AND TRIM(email) <> '' LIMIT 1"
            ),
            {"email": c.email},
        ).fetchone()
        if row:
            return row[0]

    if c.telephone:
        clean_tel = (c.telephone or "").replace(" ", "").replace("-", "").replace("+", "")
        if clean_tel:
            row = db.execute(
                sql_text(
                    "SELECT idContact FROM wbccgroup_contact "
                    "WHERE REPLACE(REPLACE(REPLACE(tel, ' ', ''), '-', ''), '+', '') = :tel "
                    "AND TRIM(tel) <> '' LIMIT 1"
                ),
                {"tel": clean_tel},
            ).fetchone()
            if row:
                return row[0]

    prenom, nom = _split_nom_complet(c.nom_complet)
    if nom:
        row = db.execute(
            sql_text(
                "SELECT idContact FROM wbccgroup_contact "
                "WHERE LOWER(TRIM(nom)) = LOWER(:nom) "
                "AND LOWER(TRIM(prenom)) = LOWER(:prenom) "
                "LIMIT 1"
            ),
            {"nom": nom.strip(), "prenom": prenom.strip()},
        ).fetchone()
        if row:
            return row[0]

    return None


def _upsert_contact(db: Session, c: ContactResume) -> str:
    """Cree ou met a jour un contact physique. Retourne action."""
    prenom, nom = _split_nom_complet(c.nom_complet)

    # 1. Si on a déjà un ID, enrichir directement
    existing_id = c.id_contact

    # 2. Sinon, chercher par email / tel / prenom+nom
    if not existing_id:
        existing_id = _find_existing_contact(db, c)

    if existing_id:
        db.execute(
            sql_text("""
                UPDATE wbccgroup_contact
                SET email   = COALESCE(NULLIF(email, ''), :email),
                    tel     = COALESCE(NULLIF(tel, ''), :tel),
                    adresse = COALESCE(NULLIF(adresse, ''), :adr),
                    prenom  = COALESCE(NULLIF(prenom, ''), :prenom),
                    nom     = COALESCE(NULLIF(nom, ''), :nom)
                WHERE idContact = :id
            """),
            {
                "email":  c.email,
                "tel":    c.telephone,
                "adr":    c.adresse,
                "prenom": prenom,
                "nom":    nom,
                "id":     existing_id,
            },
        )
        return "updated"

    # 3. Créer un nouveau contact
    numero_contact = "CON" + datetime.now().strftime("%d%m%Y%H%M%S")
    db.execute(
        sql_text("""
            INSERT INTO wbccgroup_contact
                (numeroContact, prenom, nom, email, tel, adresse, dateCreation, dateEdition, statut)
            VALUES
                (:numero, :prenom, :nom, :email, :tel, :adr, NOW(), NOW(), 'Prospect')
        """),
        {
            "numero": numero_contact,
            "prenom": prenom or "Inconnu",
            "nom":    nom or "Inconnu",
            "email":  c.email,
            "tel":    c.telephone,
            "adr":    c.adresse,
        },
    )
    return "created"


# ======================================================================
# Societe upsert (personnes morales) → table wbccgroup_company
# ======================================================================

def _find_existing_company(db: Session, c: ContactResume) -> int | None:
    """
    Cherche une société existante par ordre de fiabilité :
      1. email (si non vide)
      2. businessPhone (si non vide)
      3. name (nom exact)
    Retourne idCompany ou None.
    """
    if c.email:
        row = db.execute(
            sql_text(
                "SELECT idCompany FROM wbccgroup_company "
                "WHERE email = :email AND TRIM(email) <> '' LIMIT 1"
            ),
            {"email": c.email},
        ).fetchone()
        if row:
            return row[0]

    if c.telephone:
        clean_tel = (c.telephone or "").replace(" ", "").replace("-", "").replace("+", "")
        if clean_tel:
            row = db.execute(
                sql_text(
                    "SELECT idCompany FROM wbccgroup_company "
                    "WHERE REPLACE(REPLACE(REPLACE(businessPhone, ' ', ''), '-', ''), '+', '') = :tel "
                    "AND TRIM(businessPhone) <> '' LIMIT 1"
                ),
                {"tel": clean_tel},
            ).fetchone()
            if row:
                return row[0]

    if c.nom_complet:
        row = db.execute(
            sql_text(
                "SELECT idCompany FROM wbccgroup_company "
                "WHERE LOWER(TRIM(name)) = LOWER(:nom) LIMIT 1"
            ),
            {"nom": c.nom_complet.strip()},
        ).fetchone()
        if row:
            return row[0]

    return None


def _upsert_societe(db: Session, c: ContactResume) -> str:
    """Cree ou met a jour une societe. Retourne action."""
    existing_id = c.id_company

    if not existing_id:
        existing_id = _find_existing_company(db, c)

    if existing_id:
        db.execute(
            sql_text("""
                UPDATE wbccgroup_company
                SET email         = COALESCE(NULLIF(email, ''), :email),
                    businessPhone = COALESCE(NULLIF(businessPhone, ''), :tel),
                    businessLine1 = COALESCE(NULLIF(businessLine1, ''), :adr)
                WHERE idCompany = :id
            """),
            {"email": c.email, "tel": c.telephone, "adr": c.adresse, "id": existing_id},
        )
        return "updated"

    numero_company = "CMP" + datetime.now().strftime("%d%m%Y%H%M%S")
    db.execute(
        sql_text("""
            INSERT INTO wbccgroup_company
                (numeroCompany, name, email, businessPhone, businessLine1, dateCreation, dateEdition)
            VALUES
                (:numero, :nom, :email, :tel, :adr, NOW(), NOW())
        """),
        {
            "numero": numero_company,
            "nom":    c.nom_complet or "Societe inconnue",
            "email":  c.email,
            "tel":    c.telephone,
            "adr":    c.adresse,
        },
    )
    return "created"


# ======================================================================
# Relation arrete <-> immeuble
# ======================================================================

def _ensure_arrete_immeuble_link(
    db: Session, id_arrete: int, id_immeuble: int
) -> None:
    """Cree la relation si elle n'existe pas deja."""
    row = db.execute(
        sql_text("""
            SELECT 1 FROM wbccgroup_arrete_immeuble
            WHERE idArreteF = :a AND idImmeubleF = :i
            LIMIT 1
        """),
        {"a": id_arrete, "i": id_immeuble},
    ).fetchone()

    if not row:
        db.execute(
            sql_text("""
                INSERT INTO wbccgroup_arrete_immeuble (idArreteF, idImmeubleF)
                VALUES (:a, :i)
            """),
            {"a": id_arrete, "i": id_immeuble},
        )


# ======================================================================
# Historique CRM
# ======================================================================

def _write_history(
    db: Session,
    dossier: Dossier360,
    result: UpsertResult,
) -> int:
    """Ecrit une ou plusieurs entrees dans wbccgroup_history."""
    from app.core.settings import settings

    user_id = settings.wbcc_history_user_id or 1
    nom_complet = settings.wbcc_history_nom_complet or "webdelib-scraper"
    entries = 0

    detail = json.dumps({
        "immeuble":    result.immeuble_action,
        "contacts":    result.contacts_created + result.contacts_updated,
        "companies":   result.companies_created + result.companies_updated,
        "dossier_key": dossier.dossier_key,
    }, ensure_ascii=False)

    db.execute(
        sql_text("""
            INSERT INTO wbccgroup_history
                (action, nomComplet, idUtilisateurF, idImmeubleF)
            VALUES (:act, :nom, :uid, :imm)
        """),
        {
            "act": f"V2_CRM_UPSERT arrete={dossier.id_arrete} | {detail}",
            "nom": nom_complet,
            "uid": user_id,
            "imm": result.id_immeuble,
        },
    )
    entries += 1

    if dossier.scores and dossier.scores.score_global > 0:
        top3 = dossier.top_filiales(3)
        score_detail = json.dumps({
            "score_global":  dossier.scores.score_global,
            "urgence_score": dossier.scores.urgence_score,
            "dossier_chaud": dossier.scores.dossier_chaud,
            "top_filiales":  [
                {"filiale": f.filiale.value, "score": f.score}
                for f in top3
            ],
        }, ensure_ascii=False)

        db.execute(
            sql_text("""
                INSERT INTO wbccgroup_history
                    (action, nomComplet, idUtilisateurF, idImmeubleF)
                VALUES (:act, :nom, :uid, :imm)
            """),
            {
                "act": f"V2_SCORING arrete={dossier.id_arrete} | {score_detail}",
                "nom": nom_complet,
                "uid": user_id,
                "imm": result.id_immeuble,
            },
        )
        entries += 1

    return entries


# ======================================================================
# Pipeline step update
# ======================================================================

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
