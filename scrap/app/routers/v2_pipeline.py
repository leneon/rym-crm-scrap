"""
v2_pipeline.py — Routes HTTP pour le pipeline V2
==================================================
Expose les endpoints pour déclencher manuellement ou automatiquement
les étapes du pipeline V2 sur un arrêté.
"""

from __future__ import annotations

import asyncio
import json
import logging
import os
from typing import Any

from fastapi import APIRouter, Depends, HTTPException, Query
from pydantic import BaseModel, Field
from sqlalchemy import text as sql_text
from sqlalchemy.orm import Session

from app.core.settings import settings
from app.models.db import get_db

logger = logging.getLogger(__name__)
router = APIRouter(prefix="/v2", tags=["pipeline-v2"])


# ══════════════════════════════════════════════════════════════════════════════
# Request / Response models
# ══════════════════════════════════════════════════════════════════════════════

class PreflightRequest(BaseModel):
    id_arrete: int
    correlation_id: str = ""


class PreflightResponse(BaseModel):
    ok: bool
    id_arrete: int
    ocr_score: int = 0
    page_count: int = 0
    used_ocr: bool = False
    review_required: bool = False
    text_length: int = 0
    warnings: list[str] = []
    from_cache: bool = False
    error: str | None = None


class ExtractFactsRequest(BaseModel):
    id_arrete: int
    correlation_id: str = ""
    prompt_version: str = "extract_facts_v1"
    model: str = "gpt-4o"


class ExtractFactsResponse(BaseModel):
    ok: bool
    id_arrete: int
    confidence_score: int = 0
    type_arrete: str | None = None
    nb_acteurs: int = 0
    nb_desordres: int = 0
    nb_prescriptions: int = 0
    review_required: bool = False
    error: str | None = None


class FullPipelineRequest(BaseModel):
    id_arrete: int
    correlation_id: str = ""
    reuse_cached_text: bool = Field(
        default=True,
        description="Réutilise le texte en base si l'empreinte SHA-256 du PDF correspond (migration preflight_pdf_sha256).",
    )
    force_preflight: bool = Field(
        default=False,
        description="Ignore le cache et ré-extrait le texte depuis le PDF.",
    )


class NormalizeRequest(BaseModel):
    id_arrete: int
    correlation_id: str = ""


class RegimeRequest(BaseModel):
    id_arrete: int
    correlation_id: str = ""
    prompt_version: str = "determine_regime_v1"
    model: str = "gpt-4o"


# ══════════════════════════════════════════════════════════════════════════════
# Helpers
# ══════════════════════════════════════════════════════════════════════════════

def _get_arrete_pdf_path(db: Session, id_arrete: int) -> str | None:
    """Récupère le chemin PDF d'un arrêté."""
    row = db.execute(
        sql_text("SELECT pdfPath FROM wbccgroup_arrete WHERE idArrete = :id"),
        {"id": id_arrete},
    ).fetchone()
    if not row or not row[0]:
        return None

    pdf_rel = row[0]
    # Résoudre le chemin relatif depuis le dossier scrap/
    scrap_dir = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
    pdf_abs = os.path.join(scrap_dir, pdf_rel)
    if os.path.isfile(pdf_abs):
        return pdf_abs
    # Essayer le chemin brut
    if os.path.isfile(pdf_rel):
        return pdf_rel
    return None


def _get_arrete_text(db: Session, id_arrete: int) -> str | None:
    """Récupère le texte d'un arrêté (V2 pdf_text_content ou V1 texteIntegral)."""
    row = db.execute(
        sql_text("""
            SELECT pdf_text_content, texteIntegral
            FROM wbccgroup_arrete WHERE idArrete = :id
        """),
        {"id": id_arrete},
    ).fetchone()
    if not row:
        return None
    # Préférer le texte V2 (preflight), sinon fallback V1
    return row[0] or row[1] or None


# ══════════════════════════════════════════════════════════════════════════════
# 1. POST /v2/preflight — document.preflight
# ══════════════════════════════════════════════════════════════════════════════

@router.post("/preflight", response_model=PreflightResponse)
async def api_preflight(req: PreflightRequest, db: Session = Depends(get_db)):
    """Déclenche le preflight (extraction texte + score lisibilité) sur un arrêté."""
    from app.services.preflight_service import run_preflight

    pdf_path = _get_arrete_pdf_path(db, req.id_arrete)
    if not pdf_path:
        raise HTTPException(404, f"PDF introuvable pour arrêté {req.id_arrete}")

    try:
        result = await run_preflight(
            id_arrete=req.id_arrete,
            pdf_path=pdf_path,
            correlation_id=req.correlation_id,
            db_session=db,
        )
        return PreflightResponse(
            ok=True,
            id_arrete=req.id_arrete,
            ocr_score=result.ocr_score,
            page_count=result.page_count,
            used_ocr=result.used_ocr,
            review_required=result.review_required,
            text_length=len(result.text),
            warnings=result.warnings,
            from_cache=result.from_cache,
        )
    except Exception as exc:
        logger.exception("preflight failed arrete=%d", req.id_arrete)
        return PreflightResponse(
            ok=False, id_arrete=req.id_arrete, error=str(exc)
        )


# ══════════════════════════════════════════════════════════════════════════════
# 2. POST /v2/extract-facts — llm.extract_facts
# ══════════════════════════════════════════════════════════════════════════════

@router.post("/extract-facts", response_model=ExtractFactsResponse)
async def api_extract_facts(req: ExtractFactsRequest, db: Session = Depends(get_db)):
    """Déclenche l'extraction LLM des faits structurés d'un arrêté."""
    from app.services.extract_facts_service import extract_facts

    text = _get_arrete_text(db, req.id_arrete)
    if not text:
        raise HTTPException(
            404,
            f"Aucun texte pour arrêté {req.id_arrete}. "
            "Lancez d'abord POST /v2/preflight.",
        )

    try:
        result = await extract_facts(
            id_arrete=req.id_arrete,
            text=text,
            correlation_id=req.correlation_id,
            db_session=db,
            prompt_version=req.prompt_version,
            model=req.model,
        )
        facts = result.facts
        return ExtractFactsResponse(
            ok=True,
            id_arrete=req.id_arrete,
            confidence_score=result.confidence_score,
            type_arrete=facts.type_arrete.value if facts.type_arrete else None,
            nb_acteurs=len(facts.acteurs),
            nb_desordres=len(facts.desordres),
            nb_prescriptions=len(facts.prescriptions),
            review_required=result.confidence_score < 75,
        )
    except Exception as exc:
        logger.exception("extract_facts failed arrete=%d", req.id_arrete)
        return ExtractFactsResponse(
            ok=False, id_arrete=req.id_arrete, error=str(exc)
        )


# ══════════════════════════════════════════════════════════════════════════════
# 3. POST /v2/normalize — entity.normalize (Sprint 3)
# ══════════════════════════════════════════════════════════════════════════════

@router.post("/normalize")
async def api_normalize(req: NormalizeRequest, db: Session = Depends(get_db)):
    """Normalise l'adresse et calcule le building_key pour un arrêté."""
    from app.services.entity_normalize_service import normalize_arrete_entities

    try:
        result = await normalize_arrete_entities(
            id_arrete=req.id_arrete,
            correlation_id=req.correlation_id,
            db_session=db,
        )
        return {"ok": True, "id_arrete": req.id_arrete, **result.to_dict()}
    except Exception as exc:
        logger.exception("normalize failed arrete=%d", req.id_arrete)
        return {"ok": False, "id_arrete": req.id_arrete, "error": str(exc)}


# ══════════════════════════════════════════════════════════════════════════════
# 4. POST /v2/determine-regime — llm.determine_regime (Sprint 3)
# ══════════════════════════════════════════════════════════════════════════════

@router.post("/determine-regime")
async def api_determine_regime(req: RegimeRequest, db: Session = Depends(get_db)):
    """Infère le régime immobilier via LLM."""
    from app.services.determine_regime_service import determine_regime

    text = _get_arrete_text(db, req.id_arrete)
    if not text:
        raise HTTPException(404, f"Aucun texte pour arrêté {req.id_arrete}")

    try:
        result = await determine_regime(
            id_arrete=req.id_arrete,
            text=text,
            correlation_id=req.correlation_id,
            db_session=db,
            prompt_version=req.prompt_version,
            model=req.model,
        )
        return {
            "ok": True,
            "id_arrete": req.id_arrete,
            "regime": result.hypothesis.regime.value,
            "confidence": result.hypothesis.confidence,
            "points_a_verifier": result.hypothesis.points_a_verifier,
        }
    except Exception as exc:
        logger.exception("determine_regime failed arrete=%d", req.id_arrete)
        return {"ok": False, "id_arrete": req.id_arrete, "error": str(exc)}


# ══════════════════════════════════════════════════════════════════════════════
# 5. POST /v2/run-pipeline — Pipeline complet (preflight → extract → normalize → regime)
# ══════════════════════════════════════════════════════════════════════════════

@router.post("/run-pipeline")
async def api_run_pipeline(req: FullPipelineRequest, db: Session = Depends(get_db)):
    """
    Lance le pipeline V2 complet sur un arrêté :
    preflight → extract_facts → normalize → determine_regime
    Chaque étape alimente la suivante.

    Preflight : par défaut le texte en base est réutilisé si ``preflight_pdf_sha256``
    correspond au PDF courant (voir ``db/v2_preflight_cache_migration.sql``).
    ``force_preflight: true`` force la ré-extraction.
    """
    from app.services.preflight_service import resolve_preflight
    from app.services.extract_facts_service import extract_facts
    from app.services.entity_normalize_service import normalize_arrete_entities
    from app.services.determine_regime_service import determine_regime

    results: dict[str, Any] = {"id_arrete": req.id_arrete, "steps": {}}
    corr = req.correlation_id or f"arrete_{req.id_arrete}"

    try:
        # ── Étape 1 : Preflight ──────────────────────────────────────────────
        pdf_path = _get_arrete_pdf_path(db, req.id_arrete)
        if not pdf_path:
            return {"ok": False, "error": "PDF introuvable", **results}

        pf = await resolve_preflight(
            req.id_arrete, pdf_path, corr,
            db_session=db,
            reuse_cached_text=req.reuse_cached_text,
            force_preflight=req.force_preflight,
        )
        results["steps"]["preflight"] = pf.to_dict()

        if not pf.text:
            return {"ok": False, "error": "Texte vide après preflight", **results}

        # ── Étape 2 : Extraction LLM ─────────────────────────────────────────
        ef = await extract_facts(req.id_arrete, pf.text, corr, db_session=db)
        results["steps"]["extract_facts"] = {
            "confidence": ef.confidence_score,
            "type_arrete": ef.facts.type_arrete.value if ef.facts.type_arrete else None,
            "nb_acteurs": len(ef.facts.acteurs),
        }

        # ── Étape 3 : Normalisation ──────────────────────────────────────────
        nr = await normalize_arrete_entities(req.id_arrete, corr, db_session=db)
        results["steps"]["normalize"] = nr.to_dict()

        # ── Étape 4 : Régime immobilier ──────────────────────────────────────
        rr = await determine_regime(req.id_arrete, pf.text, corr, db_session=db)
        results["steps"]["determine_regime"] = {
            "regime": rr.hypothesis.regime.value,
            "confidence": rr.hypothesis.confidence,
        }

        results["ok"] = True
        results["pipeline_confidence"] = min(
            pf.ocr_score, ef.confidence_score, rr.hypothesis.confidence
        )
        return results

    except Exception as exc:
        logger.exception("pipeline failed arrete=%d", req.id_arrete)
        results["ok"] = False
        results["error"] = str(exc)
        return results


# ══════════════════════════════════════════════════════════════════════════════
# 6. GET /v2/extraction/{id_arrete} — Récupérer la dernière extraction
# ══════════════════════════════════════════════════════════════════════════════

@router.get("/extraction/{id_arrete}")
async def api_get_extraction(id_arrete: int, db: Session = Depends(get_db)):
    """Retourne la dernière extraction versionnée d'un arrêté."""
    row = db.execute(
        sql_text("""
            SELECT id, prompt_version, model_used, extraction_data,
                   confidence_score, review_required, review_done, created_at
            FROM wbccgroup_extraction_versionnee
            WHERE idArreteF = :id
            ORDER BY id DESC LIMIT 1
        """),
        {"id": id_arrete},
    ).fetchone()

    if not row:
        raise HTTPException(404, f"Aucune extraction pour arrêté {id_arrete}")

    return {
        "id": row[0],
        "prompt_version": row[1],
        "model_used": row[2],
        "extraction_data": json.loads(row[3]) if row[3] else None,
        "confidence_score": row[4],
        "review_required": bool(row[5]),
        "review_done": bool(row[6]),
        "created_at": str(row[7]),
    }


# ══════════════════════════════════════════════════════════════════════════════
# 7. GET /v2/events/{correlation_id} — Historique événements d'un dossier
# ══════════════════════════════════════════════════════════════════════════════

@router.get("/events/{correlation_id}")
async def api_get_events(
    correlation_id: str,
    limit: int = Query(50, ge=1, le=500),
    db: Session = Depends(get_db),
):
    """Retourne l'historique des événements pipeline pour un dossier."""
    rows = db.execute(
        sql_text("""
            SELECT event_id, event_name, correlation_id, payload,
                   confidence_score, source, prompt_version, created_at
            FROM wbccgroup_event_log
            WHERE correlation_id = :corr
            ORDER BY created_at DESC
            LIMIT :limit
        """),
        {"corr": correlation_id, "limit": limit}
    ).fetchall()

    return [
        {
            "event_id":        r[0],
            "event_name":      r[1],
            "correlation_id":  r[2],
            "payload":         json.loads(r[3]) if r[3] else None,
            "confidence_score": r[4],
            "source":          r[5],
            "prompt_version":  r[6],
            "created_at":      str(r[7]),
        }
        for r in rows
    ]


# ══════════════════════════════════════════════════════════════════════════════
# Sprint 4+5 — Request models
# ══════════════════════════════════════════════════════════════════════════════

class ResearchPlanRequest(BaseModel):
    id_arrete: int
    correlation_id: str = ""


class ResearchExecuteRequest(BaseModel):
    id_arrete: int
    correlation_id: str = ""


class Dossier360Request(BaseModel):
    id_arrete: int
    correlation_id: str = ""


class ScoreRequest(BaseModel):
    id_arrete: int
    correlation_id: str = ""
    use_llm: bool = True


# ══════════════════════════════════════════════════════════════════════════════
# 8. POST /v2/research-plan — Sprint 4.1 : research.plan
# ══════════════════════════════════════════════════════════════════════════════

@router.post("/research-plan")
async def api_research_plan(req: ResearchPlanRequest, db: Session = Depends(get_db)):
    """
    Construit le plan de recherche pour un arrêté à partir de son extraction.
    Analyse les zones d'ombre et planifie les requêtes par source (BAN, SIRENE,
    Pappers, Pages Jaunes, Pages Blanches, etc.).
    """
    from app.services.research_plan_service import build_research_plan

    try:
        plan = await build_research_plan(
            id_arrete=req.id_arrete,
            correlation_id=req.correlation_id,
            db_session=db,
        )
        return {
            "ok":           True,
            "id_arrete":    req.id_arrete,
            "nb_queries":   len(plan.queries),
            "gaps":         plan.gaps,
            "sources":      list({q.source.value for q in plan.queries}),
            "queries":      [q.to_dict() for q in plan.sorted_queries()],
        }
    except Exception as exc:
        logger.exception("research_plan failed arrete=%d", req.id_arrete)
        return {"ok": False, "id_arrete": req.id_arrete, "error": str(exc)}


# ══════════════════════════════════════════════════════════════════════════════
# 9. POST /v2/research-execute — Sprint 4.2 : research.execute
# ══════════════════════════════════════════════════════════════════════════════

@router.post("/research-execute")
async def api_research_execute(req: ResearchExecuteRequest, db: Session = Depends(get_db)):
    """
    Construit puis exécute le plan de recherche pour un arrêté.
    Lance les connecteurs (BAN, SIRENE, Pappers, Pages Jaunes…) en parallèle
    et stocke les résultats dans wbccgroup_source_recherche.
    """
    from app.services.research_plan_service import build_research_plan
    from app.services.research_execute_service import execute_research_plan

    corr = req.correlation_id or f"arrete_{req.id_arrete}"

    try:
        plan = await build_research_plan(
            id_arrete=req.id_arrete,
            correlation_id=corr,
            db_session=db,
        )
        result = await execute_research_plan(plan, db_session=db)
        return {
            "ok":             True,
            **result.to_dict(),
            "results":        [r.to_dict() for r in result.results],
        }
    except Exception as exc:
        logger.exception("research_execute failed arrete=%d", req.id_arrete)
        return {"ok": False, "id_arrete": req.id_arrete, "error": str(exc)}


# ══════════════════════════════════════════════════════════════════════════════
# 10. POST /v2/dossier-360 — Sprint 5.1 : dossier.assemble_360
# ══════════════════════════════════════════════════════════════════════════════

@router.post("/dossier-360")
async def api_dossier_360(req: Dossier360Request, db: Session = Depends(get_db)):
    """
    Assemble le Dossier360 complet pour un arrêté :
    arrêté + extraction LLM + immeuble + contacts CRM + historique.
    """
    from app.services.dossier_360_service import assemble_dossier_360

    corr = req.correlation_id or f"arrete_{req.id_arrete}"

    try:
        dossier = await assemble_dossier_360(
            id_arrete=req.id_arrete,
            correlation_id=corr,
            db_session=db,
        )
        return {
            "ok":               True,
            "dossier_key":      dossier.dossier_key,
            "id_arrete":        dossier.id_arrete,
            "numero_arrete":    dossier.numero_arrete,
            "anciennete_bucket": dossier.anciennete_bucket,
            "delais_restants_jours": dossier.delais_restants_jours,
            "nb_contacts":      len(dossier.contacts),
            "immeuble_resolu":  dossier.immeuble is not None,
            "regime":           dossier.immeuble.regime.value if dossier.immeuble else "inconnu",
            "review_required":  dossier.review_required,
            "review_reasons":   dossier.review_reasons,
            "pipeline_confidence": dossier.pipeline_confidence,
        }
    except Exception as exc:
        logger.exception("dossier_360 failed arrete=%d", req.id_arrete)
        return {"ok": False, "id_arrete": req.id_arrete, "error": str(exc)}


# ══════════════════════════════════════════════════════════════════════════════
# 11. POST /v2/score — Sprint 5.2 : business.score
# ══════════════════════════════════════════════════════════════════════════════

@router.post("/score")
async def api_score(req: ScoreRequest, db: Session = Depends(get_db)):
    """
    Calcule le scoring filiales pour un arrêté.
    Assemble d'abord le Dossier360 puis applique le moteur de scoring
    (règles déterministes + enrichissement LLM optionnel).
    """
    from app.services.dossier_360_service import assemble_dossier_360
    from app.services.business_score_service import compute_business_score

    corr = req.correlation_id or f"arrete_{req.id_arrete}"

    try:
        dossier = await assemble_dossier_360(
            id_arrete=req.id_arrete,
            correlation_id=corr,
            db_session=db,
        )
        score = await compute_business_score(
            dossier=dossier,
            db_session=db,
            use_llm=req.use_llm,
        )
        return {
            "ok":             True,
            "dossier_key":    dossier.dossier_key,
            "id_arrete":      req.id_arrete,
            "score_global":   score.score_global,
            "urgence_score":  score.urgence_score,
            "dossier_chaud":  score.dossier_chaud,
            "filiales":       [
                {
                    "filiale":  fs.filiale.value,
                    "score":    fs.score,
                    "signaux":  fs.signal_reasons,
                }
                for fs in sorted(score.filiales, key=lambda f: f.score, reverse=True)
            ],
        }
    except Exception as exc:
        logger.exception("score failed arrete=%d", req.id_arrete)
        return {"ok": False, "id_arrete": req.id_arrete, "error": str(exc)}


# ══════════════════════════════════════════════════════════════════════════════
# 12. POST /v2/run-full-pipeline — Pipeline complet Sprints 1-5
# ══════════════════════════════════════════════════════════════════════════════

class FullPipelineV2Request(BaseModel):
    id_arrete: int
    correlation_id: str = ""
    use_llm_score: bool = True
    skip_research: bool = False   # Sauter la recherche externe (dev/test)
    reuse_cached_text: bool = Field(
        default=True,
        description="Réutilise le texte en base si l'empreinte SHA-256 du PDF correspond.",
    )
    force_preflight: bool = Field(default=False, description="Force la ré-extraction PDF.")
    force_extract: bool = Field(
        default=False,
        description=(
            "Force un nouvel appel LLM pour extract_facts même si une extraction versionnée "
            "existe en DB (confiance >= 75). Par défaut False = économise un appel gpt-4o."
        ),
    )
    force_regime: bool = Field(
        default=False,
        description=(
            "Force un nouvel appel LLM pour determine_regime même si regime_hypothesis "
            "est déjà renseigné sur l'immeuble (confiance >= 70). Par défaut False."
        ),
    )
    # Sprint 6-8 — activation par défaut
    skip_crm_upsert: bool = Field(
        default=False,
        description="Sauter la synchronisation CRM (sprint 6). Utile pour tests.",
    )
    skip_generate_docs: bool = Field(
        default=False,
        description="Sauter la génération LLM de documents (sprint 7). Économise des appels LLM.",
    )
    skip_create_tasks: bool = Field(
        default=False,
        description="Sauter la création des tâches CRM (sprint 8).",
    )
    doc_model: str = Field(
        default="gpt-4o",
        description="Modèle LLM utilisé pour la génération de documents (sprint 7).",
    )


@router.post("/run-full-pipeline")
async def api_run_full_pipeline(
    req: FullPipelineV2Request,
    db: Session = Depends(get_db),
):
    """
    Pipeline V2 complet (Sprints 1-8) sur un arrêté :

    1. preflight        — extraction texte + OCR score
    2. extract_facts    — extraction LLM structurée (avec cache)
    3. normalize        — normalisation entités (adresses, dates…)
    4. determine_regime — régime immobilier (copro / mono / autre)
    5. research         — recherche externe contacts/sociétés (optionnel)
    6. dossier_360      — assemblage de l'objet agrégateur
    7. score            — scoring filiales + urgence
    8. crm_upsert       — sync vers tables CRM + push PDF → serveur CRM PHP
    9. generate_docs    — génération LLM courriers / rapport / fiche
    10. create_tasks    — création tâches CRM (appels, envois, RDV…)

    Les étapes 8-10 sont actives par défaut.
    Utiliser ``skip_crm_upsert``, ``skip_generate_docs``, ``skip_create_tasks``
    pour les désactiver individuellement (pratique en dev/test).
    """
    from app.services.preflight_service import resolve_preflight
    from app.services.extract_facts_service import extract_facts
    from app.services.entity_normalize_service import normalize_arrete_entities
    from app.services.determine_regime_service import determine_regime
    from app.services.research_plan_service import build_research_plan
    from app.services.research_execute_service import execute_research_plan
    from app.services.dossier_360_service import assemble_dossier_360
    from app.services.business_score_service import compute_business_score
    from app.services.crm_upsert_service import upsert_crm
    from app.services.doc_generate_service import generate_documents
    from app.services.task_engine_service import create_tasks

    corr = req.correlation_id or f"arrete_{req.id_arrete}"
    steps: dict[str, Any] = {}

    try:
        # ── Sprint 1 : Preflight ──────────────────────────────────────────────
        # Stratégie :
        #   1. PDF local trouvé → run_preflight() normal (OCR + extraction)
        #   2. PDF absent (URL HTTP, NULL, chemin Windows sur Linux…)
        #      → fallback sur texteIntegral / pdf_text_content déjà en base (V1)
        #      → on simule un PreflightResult avec le texte existant
        pdf_path = _get_arrete_pdf_path(db, req.id_arrete)

        if pdf_path and not req.force_preflight:
            # Chemin local présent → preflight standard
            pf = await resolve_preflight(
                req.id_arrete, pdf_path, corr,
                db_session=db,
                reuse_cached_text=req.reuse_cached_text,
                force_preflight=False,
            )
        elif pdf_path and req.force_preflight:
            pf = await resolve_preflight(
                req.id_arrete, pdf_path, corr,
                db_session=db,
                reuse_cached_text=False,
                force_preflight=True,
            )
        else:
            # Pas de PDF local : utiliser le texte V1 (texteIntegral) ou V2 (pdf_text_content)
            existing_text = _get_arrete_text(db, req.id_arrete)
            if not existing_text:
                return {
                    "ok": False,
                    "id_arrete": req.id_arrete,
                    "error": (
                        "PDF introuvable et aucun texte en base. "
                        "Relancez le scraping pour re-télécharger le PDF."
                    ),
                    "steps": steps,
                }
            # Construire un PreflightResult synthétique à partir du texte existant
            from app.services.preflight_service import PreflightResult
            pf = PreflightResult(
                text=existing_text,
                ocr_score=70,       # score conservateur : texte V1, qualité inconnue
                page_count=0,
                used_ocr=False,
                review_required=len(existing_text) < 500,
                warnings=["pdf_not_found_using_v1_text"],
                from_cache=True,
            )
            logger.info(
                "run_full_pipeline arrete=%d — PDF absent, fallback texteIntegral V1 (%d chars)",
                req.id_arrete, len(existing_text),
            )

        steps["preflight"] = pf.to_dict()
        if not pf.text:
            return {"ok": False, "id_arrete": req.id_arrete, "error": "Texte vide après preflight", "steps": steps}

        # ── Sprint 2 : Extraction LLM (cache) ────────────────────────────────
        ef = await extract_facts(
            req.id_arrete, pf.text, corr,
            db_session=db,
            force_extract=req.force_extract,
        )
        steps["extract_facts"] = {
            "confidence": ef.confidence_score,
            "type_arrete": ef.facts.type_arrete.value if ef.facts.type_arrete else None,
            "nb_acteurs": len(ef.facts.acteurs),
            "from_cache": ef.raw_response is None,
        }

        # ── Sprint 3 : Normalisation entités ─────────────────────────────────
        nr = await normalize_arrete_entities(req.id_arrete, corr, db_session=db)
        steps["normalize"] = nr.to_dict()

        # ── Sprint 3 : Régime immobilier (cache) ─────────────────────────────
        rr = await determine_regime(
            req.id_arrete, pf.text, corr,
            db_session=db,
            force_regime=req.force_regime,
        )
        steps["determine_regime"] = {
            "regime": rr.hypothesis.regime.value,
            "confidence": rr.hypothesis.confidence,
            "from_cache": rr.model_used == "cache",
        }

        # ── Sprint 4 : Recherche externe (optionnelle) ───────────────────────
        if not req.skip_research:
            plan = await build_research_plan(req.id_arrete, corr, db_session=db)
            er = await execute_research_plan(plan, db_session=db)
            steps["research"] = er.to_dict()
        else:
            steps["research"] = {"skipped": True}

        # ── Sprint 5 : Dossier 360 ───────────────────────────────────────────
        dossier = await assemble_dossier_360(req.id_arrete, corr, db_session=db)
        steps["dossier_360"] = {
            "dossier_key":   dossier.dossier_key,
            "nb_contacts":   len(dossier.contacts),
            "immeuble":      dossier.immeuble.adresse_complete if dossier.immeuble else None,
            "anciennete":    dossier.anciennete_bucket,
        }

        # ── Sprint 5 : Scoring filiales ──────────────────────────────────────
        score = await compute_business_score(dossier, db_session=db, use_llm=req.use_llm_score)
        dossier.scores = score   # injecter pour les étapes suivantes
        steps["score"] = {
            "score_global":  score.score_global,
            "urgence_score": score.urgence_score,
            "dossier_chaud": score.dossier_chaud,
            "top_filiales":  [
                {"filiale": fs.filiale.value, "score": fs.score}
                for fs in sorted(score.filiales, key=lambda f: f.score, reverse=True)[:3]
            ],
        }

        # ── Sprint 6 : CRM Upsert + push PDF ─────────────────────────────────
        if not req.skip_crm_upsert:
            try:
                crm_result = await upsert_crm(dossier, db_session=db)
                steps["crm_upsert"] = crm_result.to_dict()
            except Exception as crm_exc:
                logger.warning("crm_upsert failed arrete=%d (non-bloquant): %s", req.id_arrete, crm_exc)
                steps["crm_upsert"] = {"error": str(crm_exc), "skipped": False}
        else:
            steps["crm_upsert"] = {"skipped": True}

        # ── Sprint 7 : Génération de documents ──────────────────────────────
        if not req.skip_generate_docs:
            try:
                gen_result = await generate_documents(
                    dossier, db_session=db, model=req.doc_model,
                )
                steps["generate_docs"] = gen_result.to_dict()
            except Exception as gen_exc:
                logger.warning("generate_docs failed arrete=%d (non-bloquant): %s", req.id_arrete, gen_exc)
                steps["generate_docs"] = {"error": str(gen_exc), "skipped": False}
        else:
            steps["generate_docs"] = {"skipped": True}

        # ── Sprint 8 : Création des tâches CRM ──────────────────────────────
        if not req.skip_create_tasks:
            try:
                # Recharger les documents générés dans le dossier
                _load_documents_into_dossier(db, dossier)
                task_result = await create_tasks(dossier, db_session=db)
                steps["create_tasks"] = task_result.to_dict()
            except Exception as task_exc:
                logger.warning("create_tasks failed arrete=%d (non-bloquant): %s", req.id_arrete, task_exc)
                steps["create_tasks"] = {"error": str(task_exc), "skipped": False}
        else:
            steps["create_tasks"] = {"skipped": True}

        return {
            "ok":              True,
            "id_arrete":       req.id_arrete,
            "dossier_key":     dossier.dossier_key,
            "score_global":    score.score_global,
            "dossier_chaud":   score.dossier_chaud,
            "review_required": dossier.review_required,
            "steps":           steps,
        }

    except Exception as exc:
        logger.exception("run_full_pipeline failed arrete=%d", req.id_arrete)
        return {
            "ok":       False,
            "id_arrete": req.id_arrete,
            "error":    str(exc),
            "steps":    steps,
        }


# ══════════════════════════════════════════════════════════════════════════════
# Sprint 6-9 — Request models
# ══════════════════════════════════════════════════════════════════════════════

class CrmUpsertRequest(BaseModel):
    id_arrete: int
    correlation_id: str = ""


class DocGenerateRequest(BaseModel):
    id_arrete: int
    correlation_id: str = ""
    model: str = "gpt-4o"


class TaskEngineRequest(BaseModel):
    id_arrete: int
    correlation_id: str = ""


class OutboundSendRequest(BaseModel):
    id_arrete: int
    correlation_id: str = ""
    dry_run: bool = True


# ══════════════════════════════════════════════════════════════════════════════
# 13. POST /v2/crm-upsert — Sprint 6 : crm.upsert
# ══════════════════════════════════════════════════════════════════════════════

@router.post("/crm-upsert")
async def api_crm_upsert(req: CrmUpsertRequest, db: Session = Depends(get_db)):
    """
    Synchronise le Dossier360 vers les tables CRM
    (immeuble, contacts, societes, historique).
    """
    from app.services.dossier_360_service import assemble_dossier_360
    from app.services.crm_upsert_service import upsert_crm

    corr = req.correlation_id or f"arrete_{req.id_arrete}"

    try:
        dossier = await assemble_dossier_360(
            id_arrete=req.id_arrete,
            correlation_id=corr,
            db_session=db,
        )
        result = await upsert_crm(dossier, db_session=db)
        return {"ok": True, **result.to_dict()}
    except Exception as exc:
        logger.exception("crm_upsert failed arrete=%d", req.id_arrete)
        return {"ok": False, "id_arrete": req.id_arrete, "error": str(exc)}


# ══════════════════════════════════════════════════════════════════════════════
# 14. POST /v2/generate-docs — Sprint 7 : doc.generate
# ══════════════════════════════════════════════════════════════════════════════

@router.post("/generate-docs")
async def api_generate_docs(req: DocGenerateRequest, db: Session = Depends(get_db)):
    """
    Genere les documents (courriers, rapports) pour un arrete.
    Assemble le Dossier360, calcule le scoring, puis genere via LLM.
    """
    from app.services.dossier_360_service import assemble_dossier_360
    from app.services.business_score_service import compute_business_score
    from app.services.doc_generate_service import generate_documents

    corr = req.correlation_id or f"arrete_{req.id_arrete}"

    try:
        dossier = await assemble_dossier_360(
            id_arrete=req.id_arrete,
            correlation_id=corr,
            db_session=db,
        )
        # Scoring necessaire pour la generation de docs
        score = await compute_business_score(dossier, db_session=db, use_llm=False)
        dossier.scores = score

        result = await generate_documents(
            dossier, db_session=db, model=req.model,
        )
        return {"ok": True, **result.to_dict()}
    except Exception as exc:
        logger.exception("generate_docs failed arrete=%d", req.id_arrete)
        return {"ok": False, "id_arrete": req.id_arrete, "error": str(exc)}


# ══════════════════════════════════════════════════════════════════════════════
# 15. POST /v2/create-tasks — Sprint 8 : task.engine
# ══════════════════════════════════════════════════════════════════════════════

@router.post("/create-tasks")
async def api_create_tasks(req: TaskEngineRequest, db: Session = Depends(get_db)):
    """
    Cree les taches CRM a partir du Dossier360 + scoring + documents.
    """
    from app.services.dossier_360_service import assemble_dossier_360
    from app.services.business_score_service import compute_business_score
    from app.services.task_engine_service import create_tasks

    corr = req.correlation_id or f"arrete_{req.id_arrete}"

    try:
        dossier = await assemble_dossier_360(
            id_arrete=req.id_arrete,
            correlation_id=corr,
            db_session=db,
        )
        score = await compute_business_score(dossier, db_session=db, use_llm=False)
        dossier.scores = score

        # Charger les documents generes dans le dossier
        _load_documents_into_dossier(db, dossier)

        result = await create_tasks(dossier, db_session=db)
        return {"ok": True, **result.to_dict()}
    except Exception as exc:
        logger.exception("create_tasks failed arrete=%d", req.id_arrete)
        return {"ok": False, "id_arrete": req.id_arrete, "error": str(exc)}


# ══════════════════════════════════════════════════════════════════════════════
# 16. POST /v2/send — Sprint 9 : outbound.send
# ══════════════════════════════════════════════════════════════════════════════

@router.post("/send")
async def api_send(req: OutboundSendRequest, db: Session = Depends(get_db)):
    """
    Envoie les documents approuves pour un arrete
    (email, SMS, postal). Dry-run par defaut.
    """
    from app.services.outbound_send_service import send_approved_documents

    corr = req.correlation_id or f"arrete_{req.id_arrete}"

    try:
        result = await send_approved_documents(
            id_arrete=req.id_arrete,
            correlation_id=corr,
            db_session=db,
            force_dry_run=req.dry_run,
        )
        return {"ok": True, **result.to_dict()}
    except Exception as exc:
        logger.exception("send failed arrete=%d", req.id_arrete)
        return {"ok": False, "id_arrete": req.id_arrete, "error": str(exc)}


# ══════════════════════════════════════════════════════════════════════════════
# 17. GET /v2/tasks/{id_arrete} — Liste des taches pour un arrete
# ══════════════════════════════════════════════════════════════════════════════

@router.get("/tasks/{id_arrete}")
async def api_get_tasks(
    id_arrete: int,
    status: str = Query("", description="Filtrer par status (A_FAIRE, EN_COURS, TERMINEE)"),
    db: Session = Depends(get_db),
):
    """Retourne les taches CRM pour un arrete."""
    query = """
        SELECT id, task_type, priority, status, title, description,
               assigned_to, contact_nom, filiale, echeance, created_at
        FROM wbccgroup_task
        WHERE idArreteF = :id
    """
    params: dict[str, Any] = {"id": id_arrete}

    if status:
        query += " AND status = :status"
        params["status"] = status

    query += " ORDER BY FIELD(priority, 'CRITIQUE', 'HAUTE', 'NORMALE', 'BASSE'), echeance"

    rows = db.execute(sql_text(query), params).fetchall()

    return [
        {
            "id":          r[0],
            "task_type":   r[1],
            "priority":    r[2],
            "status":      r[3],
            "title":       r[4],
            "description": r[5],
            "assigned_to": r[6],
            "contact_nom": r[7],
            "filiale":     r[8],
            "echeance":    str(r[9]) if r[9] else None,
            "created_at":  str(r[10]),
        }
        for r in rows
    ]


# ══════════════════════════════════════════════════════════════════════════════
# 18. POST /v2/approve-doc/{doc_id} — Approuver un document pour envoi
# ══════════════════════════════════════════════════════════════════════════════

@router.post("/approve-doc/{doc_id}")
async def api_approve_doc(
    doc_id: int,
    operator: str = Query("", description="Nom de l operateur"),
    db: Session = Depends(get_db),
):
    """Approuve un document pour envoi (validation humaine)."""
    row = db.execute(
        sql_text("SELECT id FROM wbccgroup_document_genere WHERE id = :id"),
        {"id": doc_id},
    ).fetchone()
    if not row:
        raise HTTPException(404, f"Document {doc_id} introuvable")

    db.execute(
        sql_text("""
            UPDATE wbccgroup_document_genere
            SET validation_humaine_requise = 0,
                send_status  = 'approved',
                approved_by  = :op,
                approved_at  = NOW()
            WHERE id = :id
        """),
        {"id": doc_id, "op": operator or "system"},
    )
    db.commit()

    return {"ok": True, "doc_id": doc_id, "status": "approved"}


# ══════════════════════════════════════════════════════════════════════════════
# Helper : charger documents dans Dossier360
# ══════════════════════════════════════════════════════════════════════════════

def _load_documents_into_dossier(db: Session, dossier: Dossier360) -> None:
    """Charge les documents generes depuis la base dans le dossier."""
    from app.schemas.v2_schemas import GeneratedDocument, CanalEnvoi, RoleActeur

    rows = db.execute(
        sql_text("""
            SELECT document_type, channel, recipient_nom, recipient_role,
                   recipient_email, sujet, content_text, qa_score, qa_flags,
                   validation_humaine_requise
            FROM wbccgroup_document_genere
            WHERE idArreteF = :a
            ORDER BY id
        """),
        {"a": dossier.id_arrete},
    ).fetchall()

    for r in rows:
        try:
            channel = CanalEnvoi(r[1]) if r[1] else CanalEnvoi.NOTE_INTERNE
        except ValueError:
            channel = CanalEnvoi.NOTE_INTERNE
        try:
            role = RoleActeur(r[3]) if r[3] else RoleActeur.AUTRE
        except ValueError:
            role = RoleActeur.AUTRE

        doc = GeneratedDocument(
            document_type=r[0] or "inconnu",
            channel=channel,
            recipient_nom=r[2],
            recipient_role=role,
            recipient_email=r[4],
            sujet=r[5],
            corps_texte=r[6] or "",
            qa_score=r[7],
            qa_flags=json.loads(r[8]) if r[8] else [],
            qa_ok=(r[7] or 0) >= 75,
            validation_humaine_requise=bool(r[9]),
        )
        dossier.documents.append(doc)


# ══════════════════════════════════════════════════════════════════════════════
# 19. POST /v2/build-pack — P0 : fusion PDF (courriers + plaquettes + arrêté)
# ══════════════════════════════════════════════════════════════════════════════

class BuildPackRequest(BaseModel):
    id_arrete: int
    correlation_id: str = ""
    recipient_nom: str | None = Field(
        default=None,
        description="Si précisé, pack ciblé pour un destinataire (exact match sur recipient_nom).",
    )
    include_arrete_pdf: bool = Field(
        default=True,
        description="Inclure le PDF source de l'arrêté en annexe.",
    )
    top_filiale: str | None = Field(
        default=None,
        description="Code filiale pour la plaquette B (ex: BATIRYM, HB_ASSURANCE). "
                    "Si absent, on tente d'inférer depuis le scoring business.",
    )


@router.post("/build-pack")
async def api_build_pack(req: BuildPackRequest, db: Session = Depends(get_db)):
    """
    Construit le pack envoi PDF (courriers + plaquettes + PDF arrêté).

    Retourne :
      - pack_path : chemin local absolu
      - pack_url  : URL publique servie via /scrap/...
      - document_id : ID en base (wbccgroup_document_genere, type='pack_envoi')
      - nb_pages, sections, plaquettes, warnings

    Pré-requis :
      1) Les documents doivent avoir été générés (POST /v2/generate-docs)
      2) Les plaquettes statiques doivent être déposées dans
         ``scrap/storage/plaquettes/`` (nom configurable dans settings).
    """
    from app.services.pdf_pack_service import build_pack_for_arrete

    corr = req.correlation_id or f"pack_arrete_{req.id_arrete}"

    # Inférer top_filiale depuis le scoring existant si non fourni
    top_filiale = req.top_filiale
    if not top_filiale:
        top_filiale = _infer_top_filiale(db, req.id_arrete)

    try:
        result = await build_pack_for_arrete(
            id_arrete=req.id_arrete,
            db_session=db,
            recipient_nom=req.recipient_nom,
            correlation_id=corr,
            include_arrete_pdf=req.include_arrete_pdf,
            top_filiale=top_filiale,
        )
        return {"ok": result.ok, **result.to_dict(), "top_filiale": top_filiale}
    except Exception as exc:
        logger.exception("build_pack failed arrete=%d", req.id_arrete)
        return {"ok": False, "id_arrete": req.id_arrete, "error": str(exc)}


def _infer_top_filiale(db: Session, id_arrete: int) -> str | None:
    """Retourne le code filiale avec le score le plus élevé (si >= 50)."""
    row = db.execute(
        sql_text("""
            SELECT filiale_code, opportunity_score
            FROM wbccgroup_opportunite_filiale
            WHERE idArreteF = :a
            ORDER BY opportunity_score DESC
            LIMIT 1
        """),
        {"a": id_arrete},
    ).fetchone()
    if not row:
        return None
    code, score = row[0], row[1] or 0
    return code if score >= 50 else None


# ══════════════════════════════════════════════════════════════════════════════
# 20. POST /v2/followup — P0 : étape 16 CDC (followup.loop)
# ══════════════════════════════════════════════════════════════════════════════

class FollowupRequest(BaseModel):
    dry_run: bool = Field(
        default=False,
        description="Si true, scanne les dossiers mais ne crée pas les tâches.",
    )


@router.post("/followup")
async def api_followup(req: FollowupRequest, db: Session = Depends(get_db)):
    """
    Lance la boucle de suivi CDC étape 16 :
      J+7  → RELANCE
      J+14 → APPEL_SORTANT
      J+21 → ESCALADE_DIRECTION (CRITIQUE)
      J+30 → CLOSE_CASE (HAUTE)

    Également : escalade automatique des tâches 'A_FAIRE' échues.
    """
    from app.services.followup_service import run_followup_loop

    try:
        result = await run_followup_loop(db_session=db, dry_run=req.dry_run)
        return {"ok": True, "dry_run": req.dry_run, **result.to_dict()}
    except Exception as exc:
        logger.exception("followup_loop failed")
        return {"ok": False, "error": str(exc)}


@router.get("/followup/status")
async def api_followup_status(db: Session = Depends(get_db)):
    """
    État courant du suivi : comptages des tâches automatiques actives,
    prochaines échéances, date du dernier passage followup.
    """
    counts = db.execute(sql_text("""
        SELECT task_type, status, COUNT(*) AS nb
        FROM wbccgroup_task
        WHERE task_type IN ('RELANCE','APPEL_SORTANT','ESCALADE_DIRECTION','CLOSE_CASE')
        GROUP BY task_type, status
        ORDER BY task_type, status
    """)).fetchall()

    by_type: dict[str, dict[str, int]] = {}
    for tt, st, nb in counts:
        by_type.setdefault(tt, {})[st] = int(nb)

    next_due = db.execute(sql_text("""
        SELECT id, idArreteF, task_type, priority, title, echeance
        FROM wbccgroup_task
        WHERE status = 'A_FAIRE' AND echeance IS NOT NULL
          AND task_type IN ('RELANCE','APPEL_SORTANT','ESCALADE_DIRECTION','CLOSE_CASE')
        ORDER BY echeance ASC
        LIMIT 20
    """)).fetchall()

    last_run = db.execute(sql_text("""
        SELECT MAX(created_at) FROM wbccgroup_event_log
        WHERE event_name = 'followup.loop.done'
    """)).fetchone()

    return {
        "ok":              True,
        "by_type":         by_type,
        "next_due":        [
            {
                "id":         int(r[0]),
                "id_arrete":  int(r[1]) if r[1] else None,
                "task_type":  r[2],
                "priority":   r[3],
                "title":      r[4],
                "echeance":   str(r[5]) if r[5] else None,
            }
            for r in next_due
        ],
        "last_run_at":     str(last_run[0]) if last_run and last_run[0] else None,
    }