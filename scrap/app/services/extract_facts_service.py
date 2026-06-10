"""
extract_facts_service.py — Sprint 2.2 : llm.extract_facts
===========================================================
Appel OpenAI Responses API avec Structured Outputs pour extraire
les faits structurés d'un arrêté à partir du texte brut.

Flux :
  1. Charger le prompt versionné (extract_facts_v1.txt)
  2. Appeler OpenAI avec response_format = ExtractedFacts
  3. Valider le JSON retourné via Pydantic
  4. Stocker dans wbccgroup_extraction_versionnee
  5. Émettre événement pipeline
"""

from __future__ import annotations

import json
import logging
from pathlib import Path
from typing import Any

from app.core.event_bus import event_bus
from app.core.settings import settings
from app.schemas.v2_schemas import ExtractedFacts

logger = logging.getLogger(__name__)


def _openai_user_facing_message(exc: BaseException) -> str | None:
    """Message lisible pour les erreurs HTTP OpenAI (quota, clé, etc.)."""
    try:
        import openai
    except ImportError:
        return None
    if not isinstance(exc, openai.APIStatusError):
        return None
    try:
        body = exc.response.json()
        err = body.get("error") if isinstance(body, dict) else None
        if not isinstance(err, dict):
            return str(exc)
        code = err.get("code")
        if code == "insufficient_quota":
            return (
                "OpenAI : crédits ou quota insuffisants. "
                "Configurer la facturation sur https://platform.openai.com/account/billing"
            )
        msg = err.get("message")
        if msg:
            return f"OpenAI : {msg}"
    except Exception:
        pass
    return str(exc)

# ── Chargement des prompts ────────────────────────────────────────────────────

_PROMPTS_DIR = Path(__file__).parent.parent / "prompts"

CURRENT_PROMPT_VERSION = "extract_facts_v1"
CURRENT_MODEL = "gpt-4o"  # ou gpt-4o-mini pour réduire les coûts


def _load_prompt(version: str = CURRENT_PROMPT_VERSION) -> str:
    """Charge un prompt depuis le dossier prompts/."""
    path = _PROMPTS_DIR / f"{version}.txt"
    if not path.exists():
        raise FileNotFoundError(f"Prompt introuvable: {path}")
    return path.read_text(encoding="utf-8")


# ── Construction du schema JSON pour OpenAI ───────────────────────────────────

def _ensure_strict_openai_schema(schema: dict[str, Any]) -> dict[str, Any]:
    """
    Rend le schéma JSON compatible avec OpenAI Structured Outputs (strict=True).

    Règles OpenAI appliquées récursivement :
      1. Si ``$ref`` est présent → supprimer TOUS les autres mots-clés (default,
         description, title…) — OpenAI interdit tout sibling sur un $ref.
      2. Sur chaque objet → ``additionalProperties: false``.
      3. Sur chaque objet → ``required`` doit lister TOUTES les propriétés.

    Pydantic v2 génère des schemas qui violent ces trois règles par défaut.
    """
    # Règle 1 — $ref ne tolère aucun sibling (ni default, ni description, ni title)
    if "$ref" in schema:
        for k in [k for k in list(schema.keys()) if k != "$ref"]:
            del schema[k]
        return schema

    # Règle 2 + 3 — Objets : additionalProperties + required exhaustif
    if schema.get("type") == "object" or "properties" in schema:
        schema["additionalProperties"] = False
        if "properties" in schema:
            schema["required"] = list(schema["properties"].keys())
            for prop in schema["properties"].values():
                _ensure_strict_openai_schema(prop)

    # Variantes (anyOf / oneOf / allOf)
    for variant_key in ("anyOf", "oneOf", "allOf"):
        for variant in schema.get(variant_key, []):
            _ensure_strict_openai_schema(variant)

    # Tableaux
    if isinstance(schema.get("items"), dict):
        _ensure_strict_openai_schema(schema["items"])

    # $defs (sous-schémas Pydantic)
    for def_schema in schema.get("$defs", {}).values():
        _ensure_strict_openai_schema(def_schema)

    return schema


def _build_json_schema() -> dict[str, Any]:
    """
    Construit le json_schema pour response_format de l'API OpenAI.
    Utilise le schema Pydantic de ExtractedFacts.
    """
    schema = ExtractedFacts.model_json_schema()
    _ensure_strict_openai_schema(schema)
    return {
        "type": "json_schema",
        "json_schema": {
            "name": "ExtractedFacts",
            "strict": True,
            "schema": schema,
        },
    }


# ══════════════════════════════════════════════════════════════════════════════
# Service principal
# ══════════════════════════════════════════════════════════════════════════════

class ExtractionResult:
    """Résultat de l'extraction LLM."""

    def __init__(
        self,
        facts: ExtractedFacts,
        confidence_score: int,
        prompt_version: str,
        model_used: str,
        raw_response: dict[str, Any] | None = None,
    ):
        self.facts = facts
        self.confidence_score = confidence_score
        self.prompt_version = prompt_version
        self.model_used = model_used
        self.raw_response = raw_response


def _fetch_cached_extraction(
    db_session,
    id_arrete: int,
    prompt_version: str,
) -> "ExtractionResult | None":
    """
    Retourne une ExtractionResult depuis wbccgroup_extraction_versionnee
    si une extraction valide (confiance >= 75) existe pour cet arrêté
    et cette version de prompt. Retourne None sinon.
    Économise un appel LLM gpt-4o.
    """
    from sqlalchemy import text as sql_text
    try:
        row = db_session.execute(
            sql_text("""
                SELECT extraction_data, confidence_score, model_used
                FROM wbccgroup_extraction_versionnee
                WHERE idArreteF = :id AND prompt_version = :pv
                ORDER BY id DESC LIMIT 1
            """),
            {"id": id_arrete, "pv": prompt_version},
        ).fetchone()
    except Exception as exc:
        logger.debug("_fetch_cached_extraction query failed: %s", exc)
        return None

    if not row:
        return None

    extraction_data, confidence, model_used = row[0], row[1], row[2]
    if (confidence or 0) < 75:
        # Confiance insuffisante — on refait l'extraction
        return None

    try:
        import json as _json
        data = _json.loads(extraction_data) if isinstance(extraction_data, str) else extraction_data
        facts = ExtractedFacts.model_validate(data)
        logger.info(
            "extract_facts CACHE HIT arrete=%d pv=%s conf=%d — appel LLM évité",
            id_arrete, prompt_version, int(confidence),
        )
        return ExtractionResult(
            facts=facts,
            confidence_score=int(confidence),
            prompt_version=prompt_version,
            model_used=model_used or CURRENT_MODEL,
            raw_response=None,
        )
    except Exception as exc:
        logger.warning("_fetch_cached_extraction parse error arrete=%d: %s", id_arrete, exc)
        return None


async def extract_facts(
    id_arrete: int,
    text: str,
    correlation_id: str = "",
    *,
    db_session=None,
    prompt_version: str = CURRENT_PROMPT_VERSION,
    model: str = CURRENT_MODEL,
    force_extract: bool = False,
) -> ExtractionResult:
    """
    Extrait les faits structurés d'un arrêté via OpenAI.

    Parameters
    ----------
    id_arrete : int
        ID dans wbccgroup_arrete
    text : str
        Texte brut de l'arrêté (output du preflight)
    correlation_id : str
        Clé de corrélation dossier
    db_session : optional
        Session SQLAlchemy
    prompt_version : str
        Version du prompt à utiliser
    model : str
        Modèle OpenAI à utiliser
    force_extract : bool
        Si True, ignore le cache et refait l'appel LLM (utile pour re-test)
    """
    step = "llm.extract_facts"

    # ── 0. Cache check : évite un appel LLM si extraction déjà versionnée ──
    if not force_extract and db_session is not None:
        cached = _fetch_cached_extraction(db_session, id_arrete, prompt_version)
        if cached is not None:
            await event_bus.emit_step_done(
                step, correlation_id,
                confidence_score=cached.confidence_score,
                source="extract_facts_service",
                object_id=id_arrete,
                object_type="arrete",
                prompt_version=prompt_version,
            )
            return cached

    await event_bus.emit_step_start(
        step, correlation_id,
        source="extract_facts_service",
        object_id=id_arrete,
        object_type="arrete",
    )

    try:
        # 1. Vérifier la clé API
        if not settings.openai_api_key:
            raise ValueError("OPENAI_API_KEY non configurée dans .env")

        # 2. Charger le prompt et injecter le texte
        prompt_template = _load_prompt(prompt_version)
        user_message = prompt_template.replace("{texte_arrete}", text)

        # 3. Appel OpenAI Responses API
        import openai
        client = openai.AsyncOpenAI(api_key=settings.openai_api_key)

        response = await client.chat.completions.create(
            model=model,
            messages=[
                {
                    "role": "system",
                    "content": (
                        "Tu es un assistant juridique spécialisé dans l'analyse d'arrêtés "
                        "municipaux et préfectoraux en France. Tu extrais les faits structurés "
                        "avec précision. Tu réponds UNIQUEMENT en JSON valide conforme au schéma "
                        "ExtractedFacts fourni."
                    ),
                },
                {"role": "user", "content": user_message},
            ],
            response_format=_build_json_schema(),
            temperature=0.1,  # Basse pour la précision factuelle
            max_tokens=4096,
        )

        # 4. Parser la réponse
        raw_content = response.choices[0].message.content
        raw_json = json.loads(raw_content)
        facts = ExtractedFacts.model_validate(raw_json)

        # 5. Calculer le score de confiance
        confidence = _compute_extraction_confidence(facts, text)

        # 6. Stocker dans wbccgroup_extraction_versionnee
        if db_session is not None:
            _store_extraction(
                db_session,
                id_arrete=id_arrete,
                facts=facts,
                confidence=confidence,
                prompt_version=prompt_version,
                model_used=model,
            )
            # Mettre à jour pipeline_step sur l'arrêté
            _update_arrete_pipeline(db_session, id_arrete, "llm.extract_facts.done", confidence)

        result = ExtractionResult(
            facts=facts,
            confidence_score=confidence,
            prompt_version=prompt_version,
            model_used=model,
            raw_response=raw_json,
        )

        # 7. Émettre événement
        if confidence < 75:
            await event_bus.emit_review_needed(
                step, correlation_id,
                reason=f"Confiance extraction={confidence}. Vérification humaine recommandée.",
                confidence_score=confidence,
                source="extract_facts_service",
                object_id=id_arrete,
            )
        else:
            await event_bus.emit_step_done(
                step, correlation_id,
                confidence_score=confidence,
                source="extract_facts_service",
                object_id=id_arrete,
                object_type="arrete",
                prompt_version=prompt_version,
                payload={
                    "type_arrete": facts.type_arrete.value if facts.type_arrete else None,
                    "nb_acteurs": len(facts.acteurs),
                    "nb_desordres": len(facts.desordres),
                    "nb_prescriptions": len(facts.prescriptions),
                    "evacuation": facts.evacuation_ordonnee,
                    "extraction_partielle": facts.extraction_partielle,
                },
            )

        logger.info(
            "extract_facts arrete=%d — confidence=%d, type=%s, acteurs=%d, desordres=%d",
            id_arrete, confidence,
            facts.type_arrete.value if facts.type_arrete else "?",
            len(facts.acteurs), len(facts.desordres),
        )

        return result

    except Exception as exc:
        friendly = _openai_user_facing_message(exc)
        err_text = friendly or str(exc)
        await event_bus.emit_step_error(
            step, correlation_id,
            error=err_text,
            source="extract_facts_service",
            object_id=id_arrete,
            object_type="arrete",
        )
        if friendly:
            raise RuntimeError(err_text) from exc
        raise


# ══════════════════════════════════════════════════════════════════════════════
# Calcul du score de confiance
# ══════════════════════════════════════════════════════════════════════════════

def _compute_extraction_confidence(facts: ExtractedFacts, source_text: str) -> int:
    """
    Score de confiance de l'extraction (0-100) basé sur :
      - Complétude des champs essentiels (40 pts)
      - Cohérence des données (30 pts)
      - Richesse de l'extraction (30 pts)
    """
    score = 0

    # ── Complétude (40 pts) ───────────────────────────────────────────────────
    essentials = [
        facts.type_arrete and facts.type_arrete.value != "INCONNU",
        facts.adresse_immeuble is not None,
        facts.commune is not None,
        facts.date_signature is not None,
        facts.autorite_emettrice is not None,
        len(facts.acteurs) > 0,
        len(facts.desordres) > 0 or len(facts.prescriptions) > 0,
        facts.resume_arrete is not None,
    ]
    score += int((sum(1 for e in essentials if e) / len(essentials)) * 40)

    # ── Cohérence (30 pts) ────────────────────────────────────────────────────
    coherence = 30
    # Pénalité si extraction partielle déclarée
    if facts.extraction_partielle:
        coherence -= 15
    # Pénalité si type INCONNU
    if facts.type_arrete == "INCONNU":
        coherence -= 10
    # Pénalité si flags d'attention
    coherence -= min(10, len(facts.flags_attention) * 3)
    score += max(0, coherence)

    # ── Richesse (30 pts) ─────────────────────────────────────────────────────
    richness = 0
    if len(facts.acteurs) >= 3:
        richness += 10
    elif len(facts.acteurs) >= 1:
        richness += 5
    if len(facts.desordres) >= 2:
        richness += 10
    elif len(facts.desordres) >= 1:
        richness += 5
    if len(facts.prescriptions) >= 1:
        richness += 5
    if len(facts.lots_touches) >= 1:
        richness += 5
    score += min(30, richness)

    return min(100, max(0, score))


# ══════════════════════════════════════════════════════════════════════════════
# Helpers DB
# ══════════════════════════════════════════════════════════════════════════════

def _store_extraction(
    db_session,
    *,
    id_arrete: int,
    facts: ExtractedFacts,
    confidence: int,
    prompt_version: str,
    model_used: str,
) -> None:
    """Insère dans wbccgroup_extraction_versionnee."""
    from sqlalchemy import text as sql_text

    db_session.execute(
        sql_text("""
            INSERT INTO wbccgroup_extraction_versionnee
                (idArreteF, prompt_version, model_used, extraction_data,
                 confidence_score, review_required)
            VALUES
                (:id_arrete, :prompt_version, :model_used, :extraction_data,
                 :confidence, :review_required)
        """),
        {
            "id_arrete": id_arrete,
            "prompt_version": prompt_version,
            "model_used": model_used,
            "extraction_data": json.dumps(
                facts.model_dump(mode="json"), ensure_ascii=False
            ),
            "confidence": confidence,
            "review_required": 1 if confidence < 75 else 0,
        },
    )
    db_session.commit()


def _update_arrete_pipeline(
    db_session,
    id_arrete: int,
    step: str,
    confidence: int,
) -> None:
    """Met à jour pipeline_step et pipeline_confidence sur wbccgroup_arrete."""
    from sqlalchemy import text as sql_text

    db_session.execute(
        sql_text("""
            UPDATE wbccgroup_arrete
            SET pipeline_step = :step,
                pipeline_confidence = :confidence
            WHERE idArrete = :id
        """),
        {"step": step, "confidence": confidence, "id": id_arrete},
    )
    db_session.commit()
