"""
doc_generate_service.py  --  Sprint 7 : doc.generate
======================================================
Genere les documents du pipeline V2 via LLM :
  - courrier_proprietaire  (postal / email)
  - rapport_strategique    (note interne direction)
  - fiche_cible            (fiche resumee par filiale)

Chaque document passe par :
  1. Generation LLM  (prompt versionne + Dossier360 en contexte)
  2. QA automatique   (second appel LLM avec qa_document prompt)
  3. Stockage dans wbccgroup_document_genere

Si qa_score < 50  => regeneration automatique (1 seule tentative).
Si qa_score 50-74 => validation_humaine_requise = True.
Si qa_score >= 75 => document pret pour envoi.
"""

from __future__ import annotations

import json
import logging
import os
from dataclasses import dataclass, field
from typing import Any

import httpx
from sqlalchemy import text as sql_text
from sqlalchemy.orm import Session

from app.core.event_bus import event_bus
from app.core.settings import settings
from app.schemas.v2_schemas import (
    CanalEnvoi,
    ContactResume,
    Dossier360,
    FilialeCode,
    GeneratedDocument,
    PieceJointe,
    RegimeImmo,
    RoleActeur,
)

logger = logging.getLogger(__name__)

STEP = "doc.generate"

# Repertoire des prompts
_PROMPTS_DIR = os.path.join(
    os.path.dirname(os.path.dirname(os.path.abspath(__file__))),
    "prompts",
)

CURRENT_MODEL = "gpt-4o"


# ======================================================================
# Result dataclass
# ======================================================================

@dataclass
class DocGenerateResult:
    id_arrete:        int = 0
    documents:        list[GeneratedDocument] = field(default_factory=list)
    total_generated:  int = 0
    total_qa_ok:      int = 0
    total_regenerated: int = 0
    warnings:         list[str] = field(default_factory=list)

    def to_dict(self) -> dict[str, Any]:
        return {
            "id_arrete":        self.id_arrete,
            "total_generated":  self.total_generated,
            "total_qa_ok":      self.total_qa_ok,
            "total_regenerated": self.total_regenerated,
            "documents": [
                {
                    "type":     d.document_type,
                    "channel":  d.channel.value,
                    "recipient": d.recipient_nom,
                    "qa_score": d.qa_score,
                    "qa_ok":    d.qa_ok,
                }
                for d in self.documents
            ],
            "warnings": self.warnings,
        }


# ======================================================================
# Main entry
# ======================================================================

async def generate_documents(
    dossier: Dossier360,
    *,
    db_session: Session,
    model: str = CURRENT_MODEL,
) -> DocGenerateResult:
    """
    Planifie et genere tous les documents pour un Dossier360.
    """
    corr = dossier.correlation_id
    result = DocGenerateResult(id_arrete=dossier.id_arrete or 0)

    await event_bus.emit_step_start(
        STEP, corr,
        source="doc_generate_service",
        object_id=dossier.id_arrete,
        object_type="arrete",
    )

    try:
        # 1. Planifier les documents a generer
        doc_plan = _plan_documents(dossier)

        # 2. Generer chaque document
        for plan_item in doc_plan:
            doc = await _generate_single_document(
                dossier=dossier,
                doc_type=plan_item["type"],
                contact=plan_item.get("contact"),
                channel=plan_item["channel"],
                model=model,
            )

            # 3. QA automatique
            doc = await _qa_document(dossier, doc, model=model)

            # 4. Si qa_score < 50, regenerer une fois
            if doc.qa_score is not None and doc.qa_score < 50:
                result.total_regenerated += 1
                logger.info(
                    "doc %s qa_score=%d < 50 — regeneration",
                    doc.document_type, doc.qa_score,
                )
                doc = await _generate_single_document(
                    dossier=dossier,
                    doc_type=plan_item["type"],
                    contact=plan_item.get("contact"),
                    channel=plan_item["channel"],
                    model=model,
                )
                doc = await _qa_document(dossier, doc, model=model)

            # 5. Stocker en base
            doc_id = _store_document(db_session, dossier, doc)
            if doc.validation_humaine_requise and doc_id:
                _create_validation_task(
                    id_arrete=int(dossier.id_arrete or 0),
                    id_document=doc_id,
                    doc=doc,
                )

            result.documents.append(doc)
            result.total_generated += 1
            if doc.qa_ok:
                result.total_qa_ok += 1

        # 6. Pipeline step
        _update_pipeline_step(db_session, dossier.id_arrete, "doc.generate")
        db_session.commit()

        await event_bus.emit_step_done(
            STEP, corr,
            confidence_score=_avg_qa(result.documents),
            source="doc_generate_service",
            object_id=dossier.id_arrete,
            object_type="arrete",
            payload=result.to_dict(),
        )

        logger.info(
            "doc.generate arrete=%d — %d docs, %d QA OK, %d regenerated",
            result.id_arrete, result.total_generated,
            result.total_qa_ok, result.total_regenerated,
        )

        return result

    except Exception as exc:
        db_session.rollback()
        await event_bus.emit_step_error(
            STEP, corr,
            error=str(exc),
            source="doc_generate_service",
            object_id=dossier.id_arrete,
            object_type="arrete",
        )
        raise


# ======================================================================
# Document planning
# ======================================================================

def _plan_documents(dossier: Dossier360) -> list[dict[str, Any]]:
    """
    Planification documentaire CDC V2 (étape 11 : doc.plan).
    Décide quels documents générer, pour qui, dans quel canal, avec quelles PJ.
    Retourne une liste de plans : {"type", "channel", "contact"}.
    """
    plan: list[dict[str, Any]] = []

    # ── Documents stratégiques (toujours générés) ─────────────────────────
    plan.append({"type": "rapport_strategique", "channel": CanalEnvoi.NOTE_INTERNE, "contact": None})
    plan.append({"type": "feuille_route",       "channel": CanalEnvoi.NOTE_INTERNE, "contact": None})
    plan.append({"type": "matrice_contacts",    "channel": CanalEnvoi.NOTE_INTERNE, "contact": None})

    # ── Déterminer le meilleur canal pour un contact ──────────────────────
    def _best_channel(c: ContactResume) -> CanalEnvoi:
        if c.email and CanalEnvoi.EMAIL in c.canaux_disponibles:
            return CanalEnvoi.EMAIL
        if c.adresse and CanalEnvoi.POSTAL in c.canaux_disponibles:
            return CanalEnvoi.POSTAL
        if c.email:
            return CanalEnvoi.EMAIL
        return CanalEnvoi.POSTAL

    # ── Documents par contact selon le rôle ───────────────────────────────
    has_phone_contacts = False

    for contact in dossier.contacts:
        if not contact.nom_complet:
            continue
        if contact.telephone:
            has_phone_contacts = True

        ch = _best_channel(contact)

        if contact.role in (RoleActeur.PROPRIETAIRE, RoleActeur.COPROPRIETAIRE):
            plan.append({"type": "courrier_proprietaire",         "channel": ch, "contact": contact})
            plan.append({"type": "fiche_cible",                   "channel": CanalEnvoi.NOTE_INTERNE, "contact": contact})
            plan.append({"type": "checklist_pieces_proprietaire", "channel": ch, "contact": contact})
            plan.append({"type": "autorisation_coordination",     "channel": ch, "contact": contact})

        elif contact.role == RoleActeur.SYNDIC:
            plan.append({"type": "courrier_syndic",          "channel": ch, "contact": contact})
            plan.append({"type": "fiche_cible",              "channel": CanalEnvoi.NOTE_INTERNE, "contact": contact})
            plan.append({"type": "checklist_pieces_syndic",  "channel": ch, "contact": contact})

        elif contact.role == RoleActeur.COMMERCE:
            plan.append({"type": "courrier_commerce", "channel": ch, "contact": contact})
            plan.append({"type": "fiche_cible",       "channel": CanalEnvoi.NOTE_INTERNE, "contact": contact})

        elif contact.role in (RoleActeur.AVOCAT, RoleActeur.EXPERT):
            plan.append({"type": "courrier_avocat", "channel": ch, "contact": contact})
            plan.append({"type": "fiche_cible",     "channel": CanalEnvoi.NOTE_INTERNE, "contact": contact})

        else:
            # Locataire, occupant, mairie, autre → courrier générique + fiche
            plan.append({"type": "courrier_proprietaire", "channel": ch, "contact": contact})
            plan.append({"type": "fiche_cible",           "channel": CanalEnvoi.NOTE_INTERNE, "contact": contact})

    # ── Documents conditionnels (régime, filiales, scores) ────────────────

    # Plan de capture lot par lot si copropriété
    if dossier.immeuble and dossier.immeuble.regime in (
        RegimeImmo.COPROPRIETE, RegimeImmo.COPROPRIETE_PROBABLE
    ):
        plan.append({"type": "plan_capture", "channel": CanalEnvoi.NOTE_INTERNE, "contact": None})

    # Pré-budget BATIRYM si filiale identifiée
    if dossier.scores:
        for fs in dossier.top_filiales(7):
            if fs.filiale == FilialeCode.BATIRYM and fs.score >= 50:
                plan.append({"type": "prebudget_batirym", "channel": CanalEnvoi.NOTE_INTERNE, "contact": None})
                break

    # Matrice assurance si HB ASSURANCE identifiée
    if dossier.scores:
        for fs in dossier.top_filiales(7):
            if fs.filiale == FilialeCode.HB_ASSURANCE and fs.score >= 50:
                plan.append({"type": "matrice_assurance", "channel": CanalEnvoi.NOTE_INTERNE, "contact": None})
                break

    # Script téléphonique si contacts avec téléphone
    if has_phone_contacts:
        plan.append({"type": "script_telephonique", "channel": CanalEnvoi.NOTE_INTERNE, "contact": None})

    # ── Garde-fous : limiter les courriers sortants ───────────────────────
    courrier_types = {"courrier_proprietaire", "courrier_syndic", "courrier_commerce", "courrier_avocat"}
    courriers = [p for p in plan if p["type"] in courrier_types]
    if len(courriers) > 15:
        plan = [p for p in plan if p["type"] not in courrier_types]
        plan.extend(courriers[:15])

    return plan


# ======================================================================
# Single document generation
# ======================================================================

async def _generate_single_document(
    dossier: Dossier360,
    doc_type: str,
    contact: ContactResume | None,
    channel: CanalEnvoi,
    model: str,
) -> GeneratedDocument:
    """Genere un document via LLM."""
    from openai import AsyncOpenAI
    from app.core.settings import settings

    client = AsyncOpenAI(api_key=settings.openai_api_key)

    # Charger le prompt
    prompt_file = _get_prompt_file(doc_type)
    prompt_template = _load_prompt(prompt_file)

    # Construire le contexte
    dossier_json = dossier.model_dump_json(indent=2)

    if doc_type == "courrier_proprietaire" and contact:
        system_prompt = prompt_template.replace(
            "{recipient_nom}", contact.nom_complet or "Madame, Monsieur"
        ).replace(
            "{recipient_role}", contact.role.value if contact.role else "proprietaire"
        ).replace(
            "{recipient_adresse}", contact.adresse or "Adresse inconnue"
        ).replace(
            "{historique_crm}", json.dumps(
                contact.historique_crm[:5], ensure_ascii=False, default=str
            ) if contact.historique_crm else "Aucun historique"
        )
        user_content = f"DOSSIER 360 :\n\n{dossier_json}"
    elif doc_type == "rapport_strategique":
        system_prompt = prompt_template
        user_content = f"DOSSIER 360 :\n\n{dossier_json}"
    else:
        system_prompt = prompt_template
        user_content = f"DOSSIER 360 :\n\n{dossier_json}"

    response = await client.chat.completions.create(
        model=model,
        temperature=0.3,
        max_tokens=4096,
        messages=[
            {"role": "system", "content": system_prompt},
            {"role": "user", "content": user_content},
        ],
    )

    content_text = response.choices[0].message.content or ""

    # Determiner les pieces jointes recommandees
    pjs = _recommend_attachments(dossier, doc_type, contact)

    doc = GeneratedDocument(
        document_type=doc_type,
        channel=channel,
        recipient_nom=contact.nom_complet if contact else None,
        recipient_role=contact.role if contact else RoleActeur.AUTRE,
        recipient_adresse=contact.adresse if contact else None,
        recipient_email=contact.email if contact else None,
        sujet=_build_subject(dossier, doc_type),
        corps_texte=content_text,
        corps_html=_text_to_html(content_text) if channel == CanalEnvoi.EMAIL else None,
        pieces_jointes=pjs,
        prompt_version=prompt_file,
        model_used=model,
        validation_humaine_requise=True,
    )

    return doc


# ======================================================================
# QA automatique
# ======================================================================

async def _qa_document(
    dossier: Dossier360,
    doc: GeneratedDocument,
    model: str,
) -> GeneratedDocument:
    """Evalue la qualite du document via LLM QA."""
    from openai import AsyncOpenAI
    from app.core.settings import settings

    client = AsyncOpenAI(api_key=settings.openai_api_key)

    qa_prompt_template = _load_prompt("qa_document_v1.txt")
    qa_prompt = qa_prompt_template.replace(
        "{document_type}", doc.document_type
    ).replace(
        "{recipient_nom}", doc.recipient_nom or "N/A"
    ).replace(
        "{recipient_role}", doc.recipient_role.value if doc.recipient_role else "N/A"
    )

    # Tronquer le contenu pour eviter de depasser les tokens
    contenu_tronque = doc.corps_texte[:6000] if doc.corps_texte else ""
    dossier_json_tronque = dossier.model_dump_json()[:6000]

    user_content = (
        f"CONTENU DU DOCUMENT :\n\n{contenu_tronque}\n\n"
        f"DOSSIER 360 SOURCE :\n\n{dossier_json_tronque}"
    )

    try:
        response = await client.chat.completions.create(
            model=model,
            temperature=0.1,
            max_tokens=1024,
            messages=[
                {"role": "system", "content": qa_prompt},
                {"role": "user", "content": user_content},
            ],
            response_format={
                "type": "json_schema",
                "json_schema": {
                    "name": "QAResult",
                    "strict": True,
                    "schema": {
                        "type": "object",
                        "properties": {
                            "qa_score": {"type": "integer"},
                            "qa_flags": {
                                "type": "array",
                                "items": {"type": "string"},
                            },
                            "recommandations": {
                                "type": "array",
                                "items": {"type": "string"},
                            },
                            "validation": {"type": "string"},
                        },
                        "required": ["qa_score", "qa_flags", "recommandations", "validation"],
                        "additionalProperties": False,
                    },
                },
            },
        )

        qa_raw = json.loads(response.choices[0].message.content or "{}")
        doc.qa_score = int(qa_raw.get("qa_score", 0))
        doc.qa_flags = qa_raw.get("qa_flags", [])
        doc.qa_ok = doc.qa_score >= 75

    except Exception as exc:
        logger.warning("QA failed for doc %s: %s", doc.document_type, exc)
        doc.qa_score = 0
        doc.qa_flags = [f"QA_ERROR: {exc}"]
        doc.qa_ok = False

    return doc


# ======================================================================
# Storage
# ======================================================================

def _store_document(
    db: Session,
    dossier: Dossier360,
    doc: GeneratedDocument,
) -> int | None:
    """
    Insere (ou met à jour) le document dans wbccgroup_document_genere.
    La clé unique `document_key` est dérivée du couple (arrete, type, destinataire, canal).
    """
    import hashlib as _hashlib

    # Clé stable : un seul enregistrement par (arrêté, type, destinataire, canal)
    key_src = f"{dossier.id_arrete}|{doc.document_type}|{doc.recipient_nom or ''}|{doc.channel.value}"
    document_key = _hashlib.sha256(key_src.encode()).hexdigest()[:64]

    db.execute(
        sql_text("""
            INSERT INTO wbccgroup_document_genere
                (document_key, idArreteF, document_type, channel,
                 recipient_nom, recipient_role, recipient_email, sujet,
                 content_text, content_html,
                 prompt_version, model_used, qa_score,
                 qa_flags, validation_humaine_requise, send_status, created_at)
            VALUES
                (:key, :arrete, :dtype, :channel,
                 :rnom, :rrole, :remail, :sujet,
                 :corps, :html,
                 :pv, :model, :qa,
                 :flags, :valid, 'draft', NOW())
            ON DUPLICATE KEY UPDATE
                content_text               = VALUES(content_text),
                content_html               = VALUES(content_html),
                qa_score                   = VALUES(qa_score),
                qa_flags                   = VALUES(qa_flags),
                validation_humaine_requise = VALUES(validation_humaine_requise),
                send_status                = IF(send_status = 'sent', send_status, 'draft'),
                updated_at                 = NOW()
        """),
        {
            "key":    document_key,
            "arrete": dossier.id_arrete,
            "dtype":  doc.document_type,
            "channel": doc.channel.value,
            "rnom":   doc.recipient_nom,
            "rrole":  doc.recipient_role.value if doc.recipient_role else None,
            "remail": doc.recipient_email,
            "sujet":  doc.sujet,
            "corps":  doc.corps_texte[:65535] if doc.corps_texte else None,
            "html":   doc.corps_html[:65535] if doc.corps_html else None,
            "pv":     doc.prompt_version,
            "model":  doc.model_used,
            "qa":     doc.qa_score,
            "flags":  json.dumps(doc.qa_flags, ensure_ascii=False),
            "valid":  1 if doc.validation_humaine_requise else 0,
        },
    )

    row = db.execute(
        sql_text("SELECT id FROM wbccgroup_document_genere WHERE document_key = :key"),
        {"key": document_key},
    ).fetchone()
    return int(row[0]) if row and row[0] is not None else None


def _create_validation_task(
    *,
    id_arrete: int,
    id_document: int,
    doc: GeneratedDocument,
) -> None:
    """
    Cree la tache de validation dans le CRM PHP (wbccgroup_activity).
    Non bloquant : les erreurs n'interrompent pas le pipeline.
    """
    crm_base = (getattr(settings, "gestion_php_base_url", "") or "").rstrip("/")
    if not crm_base:
        crm_base = "http://localhost/gestion.arete.rymholding.com"

    url = f"{crm_base}/public/json/arrete/arrete.php?action=createDocValidationTask"
    try:
        resp = httpx.post(
            url,
            data={
                "idArrete": id_arrete,
                "idDocument": id_document,
                "recipient_nom": doc.recipient_nom or "",
                "document_type": doc.document_type or "",
                "sujet": doc.sujet or "",
            },
            timeout=10,
        )
        if resp.status_code != 200:
            logger.warning(
                "createDocValidationTask HTTP %s (doc=%s, arrete=%s)",
                resp.status_code,
                id_document,
                id_arrete,
            )
            return

        payload = resp.json()
        if not payload.get("ok"):
            logger.warning(
                "createDocValidationTask rejected (doc=%s, arrete=%s): %s",
                id_document,
                id_arrete,
                payload,
            )
    except Exception as exc:
        logger.warning(
            "createDocValidationTask error (doc=%s, arrete=%s): %s",
            id_document,
            id_arrete,
            exc,
        )


# ======================================================================
# Helpers
# ======================================================================

def _get_prompt_file(doc_type: str) -> str:
    """Retourne le nom du fichier prompt pour un type de document."""
    mapping = {
        # ── Documents existants ──
        "courrier_proprietaire":         "courrier_proprietaire_v1.txt",
        "rapport_strategique":           "rapport_strategique_v1.txt",
        # ── Nouveaux types CDC V2 ──
        "fiche_cible":                   "fiche_cible_v1.txt",
        "checklist_pieces_proprietaire": "checklist_pieces_proprietaire_v1.txt",
        "checklist_pieces_syndic":       "checklist_pieces_syndic_v1.txt",
        "autorisation_coordination":     "autorisation_coordination_v1.txt",
        "script_telephonique":           "script_telephonique_v1.txt",
        "feuille_route":                 "feuille_route_v1.txt",
        "matrice_contacts":              "matrice_contacts_v1.txt",
        "matrice_assurance":             "matrice_assurance_v1.txt",
        "plan_capture":                  "plan_capture_v1.txt",
        "prebudget_batirym":             "prebudget_batirym_v1.txt",
        "courrier_syndic":               "courrier_syndic_v1.txt",
        "courrier_commerce":             "courrier_commerce_v1.txt",
        "courrier_avocat":               "courrier_avocat_v1.txt",
    }
    return mapping.get(doc_type, "rapport_strategique_v1.txt")


def _load_prompt(filename: str) -> str:
    """Charge un fichier prompt depuis le repertoire prompts/."""
    path = os.path.join(_PROMPTS_DIR, filename)
    if not os.path.isfile(path):
        logger.warning("Prompt file not found: %s", path)
        return ""
    with open(path, "r", encoding="utf-8") as f:
        return f.read()


def _build_subject(dossier: Dossier360, doc_type: str) -> str:
    """Construit le sujet/titre du document."""
    commune = ""
    if dossier.faits_extraits and dossier.faits_extraits.commune:
        commune = f" - {dossier.faits_extraits.commune}"
    numero = dossier.numero_arrete or ""

    if doc_type == "courrier_proprietaire":
        return f"Arrete {numero}{commune} - Accompagnement RYM HOLDING"
    elif doc_type == "rapport_strategique":
        return f"Rapport strategique - Arrete {numero}{commune}"
    else:
        return f"Document {doc_type} - {numero}{commune}"


def _recommend_attachments(
    dossier: Dossier360,
    doc_type: str,
    contact: ContactResume | None,
) -> list[PieceJointe]:
    """Determine les pieces jointes recommandees."""
    pjs: list[PieceJointe] = []

    if doc_type == "courrier_proprietaire":
        pjs.append(PieceJointe(
            nom_fichier="plaquette_rym_holding.pdf",
            type_pj="plaquette_a",
            description="Plaquette de presentation RYM HOLDING",
        ))

        # Plaquettes filiales si scoring dispo
        if dossier.scores:
            top = dossier.top_filiales(2)
            for fs in top:
                if fs.score >= 50:
                    pjs.append(PieceJointe(
                        nom_fichier=f"plaquette_{fs.filiale.value.lower()}.pdf",
                        type_pj="plaquette_b",
                        description=f"Plaquette {fs.filiale.value}",
                    ))

    return pjs


def _text_to_html(text: str) -> str:
    """Conversion basique texte -> HTML pour emails."""
    lines = text.split("\n")
    html_parts = ["<html><body>"]
    for line in lines:
        stripped = line.strip()
        if not stripped:
            html_parts.append("<br/>")
        elif stripped.startswith("# "):
            html_parts.append(f"<h2>{stripped[2:]}</h2>")
        elif stripped.startswith("## "):
            html_parts.append(f"<h3>{stripped[3:]}</h3>")
        elif stripped.startswith("- "):
            html_parts.append(f"<li>{stripped[2:]}</li>")
        else:
            html_parts.append(f"<p>{stripped}</p>")
    html_parts.append("</body></html>")
    return "\n".join(html_parts)


def _avg_qa(docs: list[GeneratedDocument]) -> int:
    """Score de confiance moyen des documents."""
    scores = [d.qa_score for d in docs if d.qa_score is not None]
    if not scores:
        return 0
    return int(sum(scores) / len(scores))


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
