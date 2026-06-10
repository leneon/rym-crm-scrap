"""
business_score_service.py — Sprint 5.2 : business.score
=========================================================
Calcule les scores d'opportunité commerciale pour les 7 filiales
de RYM HOLDING à partir du Dossier360.

Les scores sont calculés par deux mécanismes complémentaires :
  1. Règles métier déterministes (basées sur les faits extraits)
  2. Appel LLM optionnel avec le prompt business_score_v1.txt
     pour les cas ambigus (confiance < 70 sur les règles)

Stocke dans wbccgroup_opportunite_filiale et émet business.score.done.
"""

from __future__ import annotations

import json
import logging
from pathlib import Path
from typing import Any

from app.core.event_bus import event_bus
from app.core.settings import settings
from app.schemas.v2_schemas import (
    Dossier360, DossierScore, FilialeScore, FilialeCode,
    TypeArrete, RoleActeur,
)

logger = logging.getLogger(__name__)

_PROMPTS_DIR = Path(__file__).parent.parent / "prompts"
CURRENT_PROMPT_VERSION = "business_score_v1"
CURRENT_MODEL = "gpt-4o"


def _ensure_strict_openai_schema(schema: dict[str, Any]) -> dict[str, Any]:
    """Rend le schéma compatible OpenAI strict=True (additionalProperties + required)."""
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


# ══════════════════════════════════════════════════════════════════════════════
# Règles métier déterministes — Score par filiale
# ══════════════════════════════════════════════════════════════════════════════

def _score_sos(dossier: Dossier360) -> tuple[int, list[str]]:
    """SOS — Urgences péril imminent."""
    facts = dossier.faits_extraits
    signaux: list[str] = []
    score = 0

    if not facts:
        return 0, []

    if facts.type_arrete == TypeArrete.PERIL_IMMINENT:
        score += 50
        signaux.append("Péril imminent confirmé")
    if facts.evacuation_ordonnee:
        score += 30
        signaux.append("Évacuation ordonnée")
    if facts.interdiction_occuper:
        score += 15
        signaux.append("Interdiction d'occuper")
    if facts.type_arrete == TypeArrete.PERIL_ORDINAIRE:
        score += 20
        signaux.append("Péril ordinaire")
    if facts.type_arrete == TypeArrete.MISE_EN_SECURITE:
        score += 15
        signaux.append("Mise en sécurité requise")

    # Désordres structurels graves
    for d in facts.desordres:
        if d.nature and any(k in d.nature.lower() for k in ("fondation", "charpente", "effondrement", "structure")):
            score += 10
            signaux.append(f"Désordre structurel: {d.nature[:50]}")
            break

    # Délai court = urgence
    if facts.delai_execution_jours and facts.delai_execution_jours <= 15:
        score += 10
        signaux.append(f"Délai d'exécution très court: {facts.delai_execution_jours}j")

    return min(100, score), signaux


def _score_batirym(dossier: Dossier360) -> tuple[int, list[str]]:
    """BATIRYM — Travaux de réhabilitation."""
    facts = dossier.faits_extraits
    signaux: list[str] = []
    score = 0

    if not facts:
        return 0, []

    # Travaux prescrits
    n_prescriptions = len(facts.prescriptions)
    if n_prescriptions >= 5:
        score += 40
        signaux.append(f"{n_prescriptions} prescriptions de travaux")
    elif n_prescriptions >= 2:
        score += 25
        signaux.append(f"{n_prescriptions} prescriptions de travaux")
    elif n_prescriptions == 1:
        score += 15
        signaux.append("1 prescription de travaux")

    # Type d'arrêté
    if facts.type_arrete in (TypeArrete.PERIL_IMMINENT, TypeArrete.PERIL_ORDINAIRE):
        score += 25
        signaux.append("Arrêté de péril → travaux structurels probables")
    elif facts.type_arrete == TypeArrete.MISE_EN_SECURITE:
        score += 15
        signaux.append("Mise en sécurité → travaux requis")

    # Désordres par zone structurelle
    zones_structurelles = ("toiture", "charpente", "facade", "façade", "fondation",
                           "escalier", "plancher", "mur porteur")
    for d in facts.desordres:
        zone_lower = (d.zone or "").lower() + (d.nature or "").lower()
        if any(z in zone_lower for z in zones_structurelles):
            score += 8
            signaux.append(f"Désordre zone structurelle: {d.zone or d.nature}")
            if score >= 80:
                break

    # Délai avec pénalité si très long (chantier complexe)
    if dossier.anciennete_bucket == "ancien_non_leve":
        score += 10
        signaux.append("Dossier ancien non levé — travaux différés accumulés")

    return min(100, score), signaux


def _score_hb_assurance(dossier: Dossier360) -> tuple[int, list[str]]:
    """HB Assurance — Sinistres et assurances."""
    facts = dossier.faits_extraits
    signaux: list[str] = []
    score = 0

    if not facts:
        return 0, []

    # Mots-clés assurance dans les désordres
    keywords_assurance = ("dégât", "degat", "eau", "incendie", "inondation",
                          "fissure", "effondrement", "amiante", "plomb")
    for d in facts.desordres:
        text = f"{d.nature or ''} {d.zone or ''}".lower()
        for kw in keywords_assurance:
            if kw in text:
                score += 12
                signaux.append(f"Risque assurable: {d.nature or d.zone}")
                break
        if score >= 60:
            break

    # Péril = sinistre potentiel
    if facts.type_arrete in (TypeArrete.PERIL_IMMINENT, TypeArrete.PERIL_ORDINAIRE):
        score += 20
        signaux.append("Arrêté de péril — déclaration sinistre probable")

    # Sanctions / astreintes = propriétaire sous pression = besoin assurance
    if facts.sanctions:
        score += 15
        signaux.append(f"{len(facts.sanctions)} sanctions/astreintes prévues")

    # Immeuble copropriété → assurance multirisques immeuble
    if dossier.immeuble and dossier.immeuble.regime.value in ("copropriete", "copropriete_probable"):
        score += 10
        signaux.append("Copropriété → vérification assurance multirisques immeuble")

    return min(100, score), signaux


def _score_assistancia(dossier: Dossier360) -> tuple[int, list[str]]:
    """ASSISTANCIA — Accompagnement social et relogement."""
    facts = dossier.faits_extraits
    signaux: list[str] = []
    score = 0

    if not facts:
        return 0, []

    if facts.evacuation_ordonnee:
        score += 50
        signaux.append("Évacuation ordonnée → relogement nécessaire")
    if facts.interdiction_occuper:
        score += 30
        signaux.append("Interdiction d'occuper → occupants à reloger")

    # Présence de locataires/occupants dans les contacts
    occupants = [c for c in dossier.contacts
                 if c.role in (RoleActeur.LOCATAIRE, RoleActeur.OCCUPANT)]
    if occupants:
        score += min(25, len(occupants) * 8)
        signaux.append(f"{len(occupants)} occupant(s)/locataire(s) identifié(s)")

    # Lots touchés = occupants potentiels
    if dossier.immeuble and dossier.immeuble.lots_touches:
        n = len(dossier.immeuble.lots_touches)
        score += min(15, n * 3)
        signaux.append(f"{n} lots touchés → occupants à contacter")

    return min(100, score), signaux


def _score_clean_net(dossier: Dossier360) -> tuple[int, list[str]]:
    """CLEAN & NET — Nettoyage et décontamination."""
    facts = dossier.faits_extraits
    signaux: list[str] = []
    score = 0

    if not facts:
        return 0, []

    if facts.type_arrete == TypeArrete.INSALUBRITE:
        score += 45
        signaux.append("Arrêté d'insalubrité → nettoyage/décontamination requis")

    keywords_clean = ("insalubr", "nuisible", "rat", "moisissur", "amiante",
                      "plomb", "déchet", "detritus", "humidité", "infiltration")
    for d in facts.desordres:
        text = f"{d.nature or ''} {d.zone or ''}".lower()
        for kw in keywords_clean:
            if kw in text:
                score += 15
                signaux.append(f"Désordre nettoyage/décontamination: {d.nature or d.zone}")
                break
        if score >= 80:
            break

    # Parties communes dégradées
    if dossier.immeuble and dossier.immeuble.parties_communes:
        score += 10
        signaux.append(f"{len(dossier.immeuble.parties_communes)} parties communes concernées")

    return min(100, score), signaux


def _score_cabinet_bruno(dossier: Dossier360) -> tuple[int, list[str]]:
    """Cabinet Bruno — Syndic et gestion de copropriété."""
    signaux: list[str] = []
    score = 0

    if not dossier.immeuble:
        return 0, []

    regime = dossier.immeuble.regime.value

    if regime == "copropriete":
        score += 40
        signaux.append("Copropriété confirmée → besoin syndic")
    elif regime == "copropriete_probable":
        score += 25
        signaux.append("Copropriété probable → syndic à identifier")

    # Syndic absent ou non identifié
    syndics = [c for c in dossier.contacts if c.role == RoleActeur.SYNDIC]
    if not syndics and regime in ("copropriete", "copropriete_probable"):
        score += 30
        signaux.append("Syndic non identifié → opportunité gestion")
    elif syndics:
        score += 10
        signaux.append(f"Syndic identifié: {syndics[0].nom_complet} — proposition de remplacement")

    # Lots nombreux = copropriété importante
    if dossier.immeuble.lots_touches and len(dossier.immeuble.lots_touches) >= 5:
        score += 15
        signaux.append(f"{len(dossier.immeuble.lots_touches)} lots → copropriété significative")

    # Dossier ancien = syndic défaillant probable
    if dossier.anciennete_bucket == "ancien_non_leve":
        score += 15
        signaux.append("Dossier ancien non levé → défaillance gestion probable")

    return min(100, score), signaux


def _score_rym_partners(dossier: Dossier360) -> tuple[int, list[str]]:
    """RYM Partners — Transaction, indivision, succession."""
    facts = dossier.faits_extraits
    signaux: list[str] = []
    score = 0

    if not dossier.immeuble:
        return 0, []

    regime = dossier.immeuble.regime.value

    if regime == "indivision":
        score += 50
        signaux.append("Indivision confirmée → opportunité transaction/succession")
    elif regime == "monopropriete":
        score += 20
        signaux.append("Monopropriété → opportunité cession immeuble")

    # Propriétaire absent ou difficile à joindre
    proprietaires = [c for c in dossier.contacts
                     if c.role in (RoleActeur.PROPRIETAIRE, RoleActeur.COPROPRIETAIRE)]
    sans_canal = [p for p in proprietaires if not p.email and not p.telephone]
    if sans_canal:
        score += 20
        signaux.append(f"{len(sans_canal)} propriétaire(s) sans canal de contact → succession probable")

    # Dossier très ancien = bien en déshérence
    if dossier.anciennete_bucket == "ancien_non_leve":
        score += 25
        signaux.append("Dossier ancien non levé → bien en déshérence probable")

    # Acteurs avec rôle avocat = contentieux en cours
    if facts:
        avocats = [a for a in facts.acteurs if a.role == RoleActeur.AVOCAT]
        if avocats:
            score += 15
            signaux.append(f"{len(avocats)} avocat(s) mentionné(s) → contentieux/succession")

    return min(100, score), signaux


# ══════════════════════════════════════════════════════════════════════════════
# Agrégation globale
# ══════════════════════════════════════════════════════════════════════════════

def _compute_score_rules(dossier: Dossier360) -> DossierScore:
    """Calcule les scores de toutes les filiales par règles déterministes."""
    scorers = [
        (FilialeCode.SOS,          _score_sos),
        (FilialeCode.BATIRYM,      _score_batirym),
        (FilialeCode.HB_ASSURANCE, _score_hb_assurance),
        (FilialeCode.ASSISTANCIA,  _score_assistancia),
        (FilialeCode.CLEAN_NET,    _score_clean_net),
        (FilialeCode.BRUNO,        _score_cabinet_bruno),
        (FilialeCode.RYM_PARTNERS, _score_rym_partners),
    ]

    filiales: list[FilialeScore] = []
    for code, scorer in scorers:
        score, signaux = scorer(dossier)
        priorite = (
            "critique" if score >= 85 else
            "haute"    if score >= 65 else
            "normale"  if score >= 40 else
            "basse"
        )
        filiales.append(FilialeScore(
            filiale=code,
            score=score,
            signaux=signaux,
            priorite=priorite,
        ))

    # Score global = moyenne des 3 meilleures filiales
    top3 = sorted(filiales, key=lambda f: f.score, reverse=True)[:3]
    score_global = int(sum(f.score for f in top3) / max(1, len(top3)))

    # Score d'urgence = max(SOS, BATIRYM)
    urgence = max(
        next((f.score for f in filiales if f.filiale == FilialeCode.SOS), 0),
        next((f.score for f in filiales if f.filiale == FilialeCode.BATIRYM), 0),
    )

    # Actions prioritaires
    actions: list[str] = []
    top_filiale = top3[0] if top3 else None
    if top_filiale and top_filiale.signaux:
        actions.append(f"Contacter propriétaire — signal: {top_filiale.signaux[0]}")
    if urgence >= 70:
        actions.append("Déclencher SOS ou BATIRYM en urgence")
    if dossier.delais_restants_jours is not None and dossier.delais_restants_jours <= 15:
        actions.append(f"Délai légal restant: {dossier.delais_restants_jours}j — action immédiate requise")
    if not dossier.contacts:
        actions.append("Identifier les contacts propriétaires (aucun dans le CRM)")

    return DossierScore(
        filiales=filiales,
        score_global=score_global,
        urgence_score=urgence,
        dossier_chaud=score_global >= 70,
        actions_prioritaires=actions[:5],
    )


# ══════════════════════════════════════════════════════════════════════════════
# Optionnel : enrichissement LLM si confiance règles < 70
# ══════════════════════════════════════════════════════════════════════════════

async def _enrich_score_with_llm(
    dossier: Dossier360,
    rules_score: DossierScore,
    model: str = CURRENT_MODEL,
) -> DossierScore:
    """
    Appel LLM optionnel pour affiner le scoring sur les cas ambigus.
    Fusionne les signaux LLM avec les règles déterministes.
    """
    if not settings.openai_api_key:
        return rules_score

    try:
        import openai
        from app.schemas.v2_schemas import DossierScore as DossierScoreSchema

        prompt_path = _PROMPTS_DIR / f"{CURRENT_PROMPT_VERSION}.txt"
        if not prompt_path.exists():
            return rules_score

        prompt_template = prompt_path.read_text(encoding="utf-8")
        dossier_json = dossier.model_dump_json(indent=2)
        user_msg = prompt_template.replace("{dossier_json}", dossier_json)

        schema = DossierScoreSchema.model_json_schema()
        _ensure_strict_openai_schema(schema)
        client = openai.AsyncOpenAI(api_key=settings.openai_api_key)

        response = await client.chat.completions.create(
            model=model,
            messages=[
                {"role": "system", "content": "Tu es un expert commercial RYM HOLDING. Tu calcules les scores d'opportunité pour les 7 filiales. Réponds uniquement en JSON."},
                {"role": "user", "content": user_msg},
            ],
            response_format={"type": "json_schema", "json_schema": {"name": "DossierScore", "strict": True, "schema": schema}},
            temperature=0.2,
            max_tokens=2048,
        )

        raw = json.loads(response.choices[0].message.content)
        llm_score = DossierScoreSchema.model_validate(raw)

        # Fusion : moyenne pondérée (règles 60% + LLM 40%)
        for fs_rules in rules_score.filiales:
            llm_fs = next((f for f in llm_score.filiales if f.filiale == fs_rules.filiale), None)
            if llm_fs:
                fs_rules.score = int(fs_rules.score * 0.6 + llm_fs.score * 0.4)
                # Ajouter signaux LLM non dupliqués
                for sig in llm_fs.signaux:
                    if sig not in fs_rules.signaux:
                        fs_rules.signaux.append(sig)

        # Recalcul score global après fusion
        top3 = sorted(rules_score.filiales, key=lambda f: f.score, reverse=True)[:3]
        rules_score.score_global = int(sum(f.score for f in top3) / max(1, len(top3)))
        rules_score.dossier_chaud = rules_score.score_global >= 70
        if llm_score.actions_prioritaires:
            for a in llm_score.actions_prioritaires:
                if a not in rules_score.actions_prioritaires:
                    rules_score.actions_prioritaires.append(a)
        rules_score.actions_prioritaires = rules_score.actions_prioritaires[:5]

        return rules_score

    except Exception as exc:
        logger.warning("LLM score enrichment failed: %s — using rules only", exc)
        return rules_score


# ══════════════════════════════════════════════════════════════════════════════
# Persistance DB
# ══════════════════════════════════════════════════════════════════════════════

def _store_filiale_scores(db_session, id_arrete: int, score: DossierScore) -> None:
    """Insère ou met à jour les scores dans wbccgroup_opportunite_filiale."""
    from sqlalchemy import text as sql_text

    for fs in score.filiales:
        if fs.score == 0:
            continue
        db_session.execute(
            sql_text("""
                INSERT INTO wbccgroup_opportunite_filiale
                    (idArreteF, filiale_code, opportunity_score, signal_reasons, status)
                VALUES
                    (:id_arrete, :code, :score, :signals, 'ouvert')
                ON DUPLICATE KEY UPDATE
                    opportunity_score = VALUES(opportunity_score),
                    signal_reasons    = VALUES(signal_reasons),
                    updated_at        = NOW()
            """),
            {
                "id_arrete": id_arrete,
                "code":      fs.filiale.value,
                "score":     fs.score,
                "signals":   json.dumps(fs.signaux, ensure_ascii=False),
            },
        )
    db_session.commit()


# ══════════════════════════════════════════════════════════════════════════════
# Service principal
# ══════════════════════════════════════════════════════════════════════════════

async def compute_business_score(
    dossier: Dossier360,
    *,
    db_session=None,
    use_llm: bool = True,
    model: str = CURRENT_MODEL,
) -> DossierScore:
    """
    Calcule les scores d'opportunité pour les 7 filiales.

    1. Règles déterministes (rapide, toujours exécutées)
    2. Si use_llm=True et score global < 70 → enrichissement LLM
    3. Stockage dans wbccgroup_opportunite_filiale
    4. Mise à jour du Dossier360 avec les scores
    5. Émission business.score.done

    Parameters
    ----------
    dossier : Dossier360
    db_session : Session SQLAlchemy
    use_llm : bool
        Active l'enrichissement LLM si confiance règles < 70
    model : str

    Returns
    -------
    DossierScore
    """
    step = "business.score"
    id_arrete = dossier.id_arrete or 0
    correlation_id = dossier.correlation_id

    await event_bus.emit_step_start(
        step, correlation_id,
        source="business_score_service",
        object_id=id_arrete,
        object_type="arrete",
    )

    try:
        # 1. Scoring par règles
        score = _compute_score_rules(dossier)

        # 2. Enrichissement LLM si score ambigu
        if use_llm and score.score_global < 70:
            logger.debug("business.score: score_global=%d < 70, enrichissement LLM", score.score_global)
            score = await _enrich_score_with_llm(dossier, score, model)

        # 3. Attacher au dossier
        dossier.scores = score

        # 4. Stocker en DB
        if db_session is not None:
            _store_filiale_scores(db_session, id_arrete, score)

            from sqlalchemy import text as sql_text
            db_session.execute(
                sql_text("""
                    UPDATE wbccgroup_arrete
                    SET pipeline_step = 'business.score.done',
                        urgence_score = :urgence,
                        pipeline_confidence = :confidence
                    WHERE idArrete = :id
                """),
                {
                    "urgence":    score.urgence_score,
                    "confidence": score.score_global,
                    "id":         id_arrete,
                },
            )
            db_session.commit()

        # 5. Émettre événement
        top = dossier.top_filiales(3)
        await event_bus.emit_step_done(
            step, correlation_id,
            confidence_score=score.score_global,
            source="business_score_service",
            object_id=id_arrete,
            object_type="arrete",
            payload={
                "score_global":        score.score_global,
                "urgence_score":       score.urgence_score,
                "dossier_chaud":       score.dossier_chaud,
                "top_filiales":        [f"{f.filiale.value}={f.score}" for f in top],
                "actions_prioritaires": score.actions_prioritaires,
            },
        )

        logger.info(
            "business.score arrete=%d — global=%d, chaud=%s, top=%s",
            id_arrete, score.score_global, score.dossier_chaud,
            [f"{f.filiale.value}={f.score}" for f in top],
        )

        return score

    except Exception as exc:
        await event_bus.emit_step_error(
            step, correlation_id,
            error=str(exc),
            source="business_score_service",
            object_id=id_arrete,
            object_type="arrete",
        )
        raise
