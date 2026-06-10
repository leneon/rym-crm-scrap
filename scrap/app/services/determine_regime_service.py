"""
determine_regime_service.py — Sprint 3.2 : llm.determine_regime
=================================================================
Appel LLM avec le texte consolidé de l'arrêté pour inférer le régime
immobilier : copropriété, indivision, monopropriété, mixte, inconnu.

Stocke le résultat sur wbccgroup_immeuble (regime_hypothesis, regime_confidence)
et émet un événement pipeline.
"""

from __future__ import annotations

import json
import logging
from pathlib import Path
from typing import Any

from app.core.event_bus import event_bus
from app.core.settings import settings
from app.schemas.v2_schemas import RegimeHypothesis

logger = logging.getLogger(__name__)

_PROMPTS_DIR = Path(__file__).parent.parent / "prompts"

CURRENT_PROMPT_VERSION = "determine_regime_v1"
CURRENT_MODEL = "gpt-4o"


def _load_prompt(version: str = CURRENT_PROMPT_VERSION) -> str:
    path = _PROMPTS_DIR / f"{version}.txt"
    if not path.exists():
        raise FileNotFoundError(f"Prompt introuvable: {path}")
    return path.read_text(encoding="utf-8")


def _ensure_strict_openai_schema(schema: dict[str, Any]) -> dict[str, Any]:
    """
    Rend le schéma compatible OpenAI strict=True.
    Règle 1 : $ref ne tolère aucun sibling (default, description…).
    Règle 2 : additionalProperties: false sur chaque objet.
    Règle 3 : required doit lister TOUTES les propriétés.
    """
    if "$ref" in schema:
        for k in [k for k in list(schema.keys()) if k != "$ref"]:
            del schema[k]
        return schema
    if schema.get("type") == "object" or "properties" in schema:
        schema["additionalProperties"] = False
        if "properties" in schema:
            schema["required"] = list(schema["properties"].keys())
            for prop in schema["properties"].values():
                _ensure_strict_openai_schema(prop)
    for vk in ("anyOf", "oneOf", "allOf"):
        for v in schema.get(vk, []):
            _ensure_strict_openai_schema(v)
    if isinstance(schema.get("items"), dict):
        _ensure_strict_openai_schema(schema["items"])
    for d in schema.get("$defs", {}).values():
        _ensure_strict_openai_schema(d)
    return schema


def _build_json_schema() -> dict[str, Any]:
    schema = RegimeHypothesis.model_json_schema()
    _ensure_strict_openai_schema(schema)
    return {
        "type": "json_schema",
        "json_schema": {
            "name": "RegimeHypothesis",
            "strict": True,
            "schema": schema,
        },
    }


# ══════════════════════════════════════════════════════════════════════════════
# Résultat
# ══════════════════════════════════════════════════════════════════════════════

class RegimeResult:
    """Résultat de la détermination du régime."""

    def __init__(
        self,
        hypothesis: RegimeHypothesis,
        prompt_version: str,
        model_used: str,
    ):
        self.hypothesis = hypothesis
        self.prompt_version = prompt_version
        self.model_used = model_used


# ══════════════════════════════════════════════════════════════════════════════
# Cache helper
# ══════════════════════════════════════════════════════════════════════════════

def _fetch_cached_regime(db_session, id_arrete: int) -> "RegimeResult | None":
    """
    Retourne un RegimeResult depuis wbccgroup_immeuble si regime_hypothesis
    est déjà renseigné avec confiance >= 70. Évite un appel LLM.
    """
    from sqlalchemy import text as sql_text
    try:
        row = db_session.execute(
            sql_text("""
                SELECT i.regime_hypothesis, i.regime_confidence
                FROM wbccgroup_immeuble i
                INNER JOIN wbccgroup_arrete_immeuble ai ON ai.idImmeubleF = i.idImmeuble
                WHERE ai.idArreteF = :id
                LIMIT 1
            """),
            {"id": id_arrete},
        ).fetchone()
    except Exception as exc:
        logger.debug("_fetch_cached_regime query failed: %s", exc)
        return None

    if not row or not row[0]:
        return None

    regime_val, confidence = row[0], int(row[1] or 0)
    if confidence < 70:
        return None  # Confiance trop basse → on refait

    try:
        hypothesis = RegimeHypothesis.model_validate({
            "regime": regime_val,
            "confidence": confidence,
            "justification": "Résultat en cache (wbccgroup_immeuble)",
            "points_a_verifier": [],
        })
        logger.info(
            "determine_regime CACHE HIT arrete=%d regime=%s conf=%d — appel LLM évité",
            id_arrete, regime_val, confidence,
        )
        return RegimeResult(
            hypothesis=hypothesis,
            prompt_version=CURRENT_PROMPT_VERSION,
            model_used="cache",
        )
    except Exception as exc:
        logger.warning("_fetch_cached_regime parse error arrete=%d: %s", id_arrete, exc)
        return None


# ══════════════════════════════════════════════════════════════════════════════
# Service principal
# ══════════════════════════════════════════════════════════════════════════════

async def determine_regime(
    id_arrete: int,
    text: str,
    correlation_id: str = "",
    *,
    db_session=None,
    prompt_version: str = CURRENT_PROMPT_VERSION,
    model: str = CURRENT_MODEL,
    force_regime: bool = False,
) -> RegimeResult:
    """
    Infère le régime immobilier à partir du texte de l'arrêté.

    Parameters
    ----------
    id_arrete : int
    text : str
        Texte brut de l'arrêté
    correlation_id : str
    db_session : optional
    prompt_version : str
    model : str

    Returns
    -------
    RegimeResult
    """
    step = "llm.determine_regime"

    # ── 0. Cache check : réutilise regime_hypothesis déjà sur l'immeuble ──
    if not force_regime and db_session is not None:
        cached = _fetch_cached_regime(db_session, id_arrete)
        if cached is not None:
            await event_bus.emit_step_done(
                step, correlation_id,
                confidence_score=cached.hypothesis.confidence,
                source="determine_regime_service",
                object_id=id_arrete,
                object_type="arrete",
            )
            return cached

    await event_bus.emit_step_start(
        step, correlation_id,
        source="determine_regime_service",
        object_id=id_arrete,
        object_type="arrete",
    )

    try:
        if not settings.openai_api_key:
            raise ValueError("OPENAI_API_KEY non configurée dans .env")

        # 1. Charger le prompt
        prompt_template = _load_prompt(prompt_version)
        user_message = prompt_template.replace("{texte_arrete}", text)

        # 2. Appel OpenAI
        import openai
        client = openai.AsyncOpenAI(api_key=settings.openai_api_key)

        response = await client.chat.completions.create(
            model=model,
            messages=[
                {
                    "role": "system",
                    "content": (
                        "Tu es un juriste spécialisé en droit immobilier français. "
                        "Tu analyses les arrêtés pour déterminer le régime de propriété "
                        "de l'immeuble concerné. Tu réponds UNIQUEMENT en JSON valide "
                        "conforme au schéma RegimeHypothesis."
                    ),
                },
                {"role": "user", "content": user_message},
            ],
            response_format=_build_json_schema(),
            temperature=0.1,
            max_tokens=2048,
        )

        # 3. Parser
        raw_content = response.choices[0].message.content
        raw_json = json.loads(raw_content)
        hypothesis = RegimeHypothesis.model_validate(raw_json)

        # 4. Stocker sur l'immeuble lié
        if db_session is not None:
            _update_immeuble_regime(db_session, id_arrete, hypothesis)
            _update_arrete_pipeline(db_session, id_arrete, "llm.determine_regime.done")

        result = RegimeResult(
            hypothesis=hypothesis,
            prompt_version=prompt_version,
            model_used=model,
        )

        # 5. Émettre événement
        if hypothesis.confidence < 75:
            await event_bus.emit_review_needed(
                step, correlation_id,
                reason=(
                    f"Régime={hypothesis.regime.value}, confiance={hypothesis.confidence}. "
                    f"Points à vérifier: {', '.join(hypothesis.points_a_verifier) or 'aucun'}"
                ),
                confidence_score=hypothesis.confidence,
                source="determine_regime_service",
                object_id=id_arrete,
            )
        else:
            await event_bus.emit_step_done(
                step, correlation_id,
                confidence_score=hypothesis.confidence,
                source="determine_regime_service",
                object_id=id_arrete,
                object_type="arrete",
                prompt_version=prompt_version,
                payload={
                    "regime": hypothesis.regime.value,
                    "confidence": hypothesis.confidence,
                    "syndicat_mentionne": hypothesis.syndicat_mentionne,
                    "lots_numerotes": hypothesis.lots_numerotes,
                    "nb_evidence": len(hypothesis.evidence),
                },
            )

        logger.info(
            "determine_regime arrete=%d — regime=%s, confidence=%d",
            id_arrete, hypothesis.regime.value, hypothesis.confidence,
        )

        return result

    except Exception as exc:
        await event_bus.emit_step_error(
            step, correlation_id,
            error=str(exc),
            source="determine_regime_service",
            object_id=id_arrete,
            object_type="arrete",
        )
        raise


# ══════════════════════════════════════════════════════════════════════════════
# Helpers DB
# ══════════════════════════════════════════════════════════════════════════════

def _update_immeuble_regime(
    db_session,
    id_arrete: int,
    hypothesis: RegimeHypothesis,
) -> None:
    """
    Met à jour regime_hypothesis et regime_confidence sur l'immeuble lié à l'arrêté.
    Trouve l'immeuble via wbccgroup_arrete_immeuble.
    """
    from sqlalchemy import text as sql_text

    # Trouver l'idImmeuble lié
    row = db_session.execute(
        sql_text("""
            SELECT idImmeubleF FROM wbccgroup_arrete_immeuble
            WHERE idArreteF = :id ORDER BY idArreteImmeuble DESC LIMIT 1
        """),
        {"id": id_arrete},
    ).fetchone()

    if not row:
        logger.warning("determine_regime: pas d'immeuble lié pour arrêté %d", id_arrete)
        return

    id_immeuble = row[0]

    db_session.execute(
        sql_text("""
            UPDATE wbccgroup_immeuble
            SET regime_hypothesis = :regime,
                regime_confidence = :confidence
            WHERE idImmeuble = :id
        """),
        {
            "regime": hypothesis.regime.value,
            "confidence": hypothesis.confidence,
            "id": id_immeuble,
        },
    )
    db_session.commit()


def _update_arrete_pipeline(db_session, id_arrete: int, step: str) -> None:
    from sqlalchemy import text as sql_text

    db_session.execute(
        sql_text(
            "UPDATE wbccgroup_arrete SET pipeline_step = :step WHERE idArrete = :id"
        ),
        {"step": step, "id": id_arrete},
    )
    db_session.commit()
