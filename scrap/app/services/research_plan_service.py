"""
research_plan_service.py — Sprint 4.1 : research.plan
======================================================
Analyse les zones d'ombre d'un dossier 360 et produit un plan
de recherche structuré (liste de requêtes priorisées par source).

Le plan est persisté en JSON dans wbccgroup_event_log (payload)
et retourné au service research_execute pour exécution.
"""

from __future__ import annotations

import json
import logging
from dataclasses import dataclass, field
from enum import Enum
from typing import Any

from app.core.event_bus import event_bus
from app.schemas.v2_schemas import (
    ExtractedFacts, RoleActeur, RegimeImmo,
)

logger = logging.getLogger(__name__)


# ══════════════════════════════════════════════════════════════════════════════
# Types de sources de recherche
# ══════════════════════════════════════════════════════════════════════════════

class SourceType(str, Enum):
    BAN           = "ban"            # Base Adresse Nationale (géocodage)
    SIRENE        = "sirene"         # Entreprises à l'adresse
    INFOGREFFE    = "infogreffe"     # Dirigeants, syndicats
    PAPPERS       = "pappers"        # Enrichissement SIREN → dirigeants, email
    PAGES_JAUNES  = "pagesjaunes"    # Annuaire local
    PAGES_BLANCHES= "pagesblanches"  # Particuliers
    SEARCH_WEB    = "search_web"     # Recherche web générique
    SYNDIC_REG    = "syndic_registre"# Registre national des copropriétés
    GOOGLE_BIZ    = "google_business"# Google Business (commerces)


class QueryPriority(str, Enum):
    CRITIQUE  = "critique"   # Bloquant pour la suite du pipeline
    HAUTE     = "haute"      # Forte valeur métier
    NORMALE   = "normale"
    BASSE     = "basse"      # Nice-to-have


# ══════════════════════════════════════════════════════════════════════════════
# Modèle de requête de recherche
# ══════════════════════════════════════════════════════════════════════════════

@dataclass
class ResearchQuery:
    """Une requête de recherche planifiée."""
    source:      SourceType
    query:       str                    # Paramètre de recherche (adresse, SIREN, nom…)
    priority:    QueryPriority = QueryPriority.NORMALE
    context:     str = ""               # Raison / objectif
    params:      dict[str, Any] = field(default_factory=dict)
    # Rempli par research_execute
    executed:    bool = False
    result_id:   int | None = None      # FK → wbccgroup_source_recherche

    def to_dict(self) -> dict[str, Any]:
        return {
            "source":    self.source.value,
            "query":     self.query,
            "priority":  self.priority.value,
            "context":   self.context,
            "params":    self.params,
            "executed":  self.executed,
        }


# ══════════════════════════════════════════════════════════════════════════════
# Plan de recherche
# ══════════════════════════════════════════════════════════════════════════════

@dataclass
class ResearchPlan:
    """Plan complet de recherche pour un dossier."""
    id_arrete:    int
    correlation_id: str
    queries:      list[ResearchQuery] = field(default_factory=list)
    gaps:         list[str]           = field(default_factory=list)  # Zones d'ombre

    def add(
        self,
        source: SourceType,
        query: str,
        *,
        priority: QueryPriority = QueryPriority.NORMALE,
        context: str = "",
        **params: Any,
    ) -> None:
        self.queries.append(ResearchQuery(
            source=source, query=query,
            priority=priority, context=context, params=params,
        ))

    def sorted_queries(self) -> list[ResearchQuery]:
        """Trie par priorité décroissante."""
        order = {
            QueryPriority.CRITIQUE: 0,
            QueryPriority.HAUTE:    1,
            QueryPriority.NORMALE:  2,
            QueryPriority.BASSE:    3,
        }
        return sorted(self.queries, key=lambda q: order[q.priority])

    def to_dict(self) -> dict[str, Any]:
        return {
            "id_arrete":    self.id_arrete,
            "correlation_id": self.correlation_id,
            "nb_queries":   len(self.queries),
            "gaps":         self.gaps,
            "queries":      [q.to_dict() for q in self.sorted_queries()],
        }


# ══════════════════════════════════════════════════════════════════════════════
# Analyse des zones d'ombre
# ══════════════════════════════════════════════════════════════════════════════

def _analyse_gaps(facts: ExtractedFacts, regime_value: str | None) -> list[str]:
    """Identifie les zones d'ombre du dossier extrait."""
    gaps: list[str] = []

    if not facts.adresse_immeuble:
        gaps.append("adresse_immeuble_manquante")
    elif not facts.adresse_immeuble.code_postal:
        gaps.append("code_postal_manquant")

    # Acteurs
    roles_presents = {a.role for a in facts.acteurs}
    if RoleActeur.PROPRIETAIRE not in roles_presents and RoleActeur.COPROPRIETAIRE not in roles_presents:
        gaps.append("proprietaire_non_identifie")
    if RoleActeur.SYNDIC not in roles_presents:
        gaps.append("syndic_non_identifie")
    if not any(a.email or a.telephone for a in facts.acteurs):
        gaps.append("aucun_canal_contact_identifie")

    # Régime
    if not regime_value or regime_value in ("inconnu", None):
        gaps.append("regime_immobilier_inconnu")

    # Prescriptions / délais
    if not facts.prescriptions:
        gaps.append("prescriptions_absentes")
    elif any(p.delai_jours is None and p.delai_texte is None for p in facts.prescriptions):
        gaps.append("delais_partiellement_manquants")

    return gaps


# ══════════════════════════════════════════════════════════════════════════════
# Construction du plan de recherche
# ══════════════════════════════════════════════════════════════════════════════

def _build_plan(
    id_arrete: int,
    correlation_id: str,
    facts: ExtractedFacts,
    regime_value: str | None,
    adresse_norm: str | None,
) -> ResearchPlan:
    """Construit le plan de recherche à partir des faits extraits."""
    plan = ResearchPlan(id_arrete=id_arrete, correlation_id=correlation_id)
    plan.gaps = _analyse_gaps(facts, regime_value)

    # ── Adresse ───────────────────────────────────────────────────────────────
    addr = facts.adresse_immeuble
    adresse_str = adresse_norm or ""
    if addr:
        parts = [addr.numero_voie or "", addr.voie or "", addr.commune or facts.commune or ""]
        adresse_str = adresse_str or " ".join(p for p in parts if p).strip()
    cp = (addr.code_postal if addr else None) or facts.code_postal or ""

    # 1. Géocodage BAN — toujours en premier (fournit lat/lon pour les autres)
    if adresse_str:
        plan.add(
            SourceType.BAN, adresse_str,
            priority=QueryPriority.CRITIQUE,
            context="Géocodage adresse + code INSEE commune",
            code_postal=cp,
        )

    # 2. SIRENE — sociétés à l'adresse
    if adresse_str:
        plan.add(
            SourceType.SIRENE, adresse_str,
            priority=QueryPriority.HAUTE,
            context="Identifier syndic et occupants commerciaux",
            code_postal=cp,
        )

    # 3. Syndic / Copropriété
    regime_is_copro = regime_value in ("copropriete", "copropriete_probable")
    if regime_is_copro or "syndic_non_identifie" in plan.gaps:
        if adresse_str:
            plan.add(
                SourceType.SYNDIC_REG, adresse_str,
                priority=QueryPriority.HAUTE,
                context="Registre national copropriétés — identifier syndic",
                code_postal=cp,
            )
        plan.add(
            SourceType.INFOGREFFE,
            f"syndic copropriete {adresse_str} {cp}",
            priority=QueryPriority.HAUTE,
            context="Recherche syndic via Infogreffe",
        )

    # 4. Propriétaires — enrichissement web si non identifiés
    for acteur in facts.acteurs:
        if acteur.role in (RoleActeur.PROPRIETAIRE, RoleActeur.COPROPRIETAIRE):
            nom = acteur.nom_complet or (
                f"{acteur.prenom or ''} {acteur.nom or ''}".strip()
            ) or acteur.raison_sociale
            if nom:
                if acteur.raison_sociale:
                    # Société → SIRENE + Pappers
                    plan.add(
                        SourceType.PAPPERS, nom,
                        priority=QueryPriority.HAUTE,
                        context=f"Enrichissement société propriétaire: {nom}",
                    )
                else:
                    # Personne physique → Pages Blanches
                    plan.add(
                        SourceType.PAGES_BLANCHES,
                        f"{nom} {adresse_str}",
                        priority=QueryPriority.NORMALE,
                        context=f"Contact propriétaire personne physique: {nom}",
                    )

    # 5. Propriétaires non identifiés → recherche web générique
    if "proprietaire_non_identifie" in plan.gaps:
        plan.add(
            SourceType.SEARCH_WEB,
            f"proprietaire immeuble {adresse_str} {cp}",
            priority=QueryPriority.HAUTE,
            context="Recherche web propriétaire non identifié dans l'arrêté",
        )

    # 6. Commerces et occupants → Google Business + Pages Jaunes
    for acteur in facts.acteurs:
        if acteur.role in (RoleActeur.COMMERCE, RoleActeur.OCCUPANT):
            nom = acteur.raison_sociale or acteur.nom_complet or ""
            if nom:
                plan.add(
                    SourceType.PAGES_JAUNES, nom,
                    priority=QueryPriority.NORMALE,
                    context=f"Contact occupant/commerce: {nom}",
                    ville=facts.commune or "",
                )

    if adresse_str:
        plan.add(
            SourceType.GOOGLE_BIZ, adresse_str,
            priority=QueryPriority.NORMALE,
            context="Commerces en pied d'immeuble",
            ville=facts.commune or "",
        )

    # 7. Syndic déjà nommé → enrichissement Pappers
    for acteur in facts.acteurs:
        if acteur.role == RoleActeur.SYNDIC and acteur.raison_sociale:
            plan.add(
                SourceType.PAPPERS, acteur.raison_sociale,
                priority=QueryPriority.HAUTE,
                context=f"Enrichissement syndic identifié: {acteur.raison_sociale}",
            )

    return plan


# ══════════════════════════════════════════════════════════════════════════════
# Service principal
# ══════════════════════════════════════════════════════════════════════════════

async def build_research_plan(
    id_arrete: int,
    correlation_id: str = "",
    *,
    db_session=None,
) -> ResearchPlan:
    """
    Construit le plan de recherche pour un arrêté à partir de son extraction.

    Parameters
    ----------
    id_arrete : int
    correlation_id : str
    db_session : Session SQLAlchemy

    Returns
    -------
    ResearchPlan
    """
    step = "research.plan"

    await event_bus.emit_step_start(
        step, correlation_id,
        source="research_plan_service",
        object_id=id_arrete,
        object_type="arrete",
    )

    try:
        from sqlalchemy import text as sql_text

        if db_session is None:
            raise ValueError("db_session requis")

        # 1. Charger la dernière extraction
        row = db_session.execute(
            sql_text("""
                SELECT extraction_data FROM wbccgroup_extraction_versionnee
                WHERE idArreteF = :id ORDER BY id DESC LIMIT 1
            """),
            {"id": id_arrete},
        ).fetchone()

        if not row or not row[0]:
            raise ValueError(f"Aucune extraction pour arrêté {id_arrete}.")

        facts = ExtractedFacts.model_validate(json.loads(row[0]))

        # 2. Charger le régime et l'adresse normalisée depuis l'immeuble lié
        imm_row = db_session.execute(
            sql_text("""
                SELECT i.regime_hypothesis, i.adresse_norm
                FROM wbccgroup_arrete_immeuble ai
                JOIN wbccgroup_immeuble i ON i.idImmeuble = ai.idImmeubleF
                WHERE ai.idArreteF = :id
                ORDER BY ai.idArreteImmeuble DESC LIMIT 1
            """),
            {"id": id_arrete},
        ).fetchone()

        regime_value = imm_row[0] if imm_row else None
        adresse_norm = imm_row[1] if imm_row else None

        # 3. Construire le plan
        plan = _build_plan(id_arrete, correlation_id, facts, regime_value, adresse_norm)

        # 4. Mettre à jour pipeline_step
        db_session.execute(
            sql_text("UPDATE wbccgroup_arrete SET pipeline_step = 'research.plan.done' WHERE idArrete = :id"),
            {"id": id_arrete},
        )
        db_session.commit()

        # 5. Émettre événement
        await event_bus.emit_step_done(
            step, correlation_id,
            confidence_score=85,
            source="research_plan_service",
            object_id=id_arrete,
            object_type="arrete",
            payload={
                "nb_queries":      len(plan.queries),
                "gaps":            plan.gaps,
                "sources_planned": list({q.source.value for q in plan.queries}),
            },
        )

        logger.info(
            "research.plan arrete=%d — %d requêtes, gaps=%s",
            id_arrete, len(plan.queries), plan.gaps,
        )

        return plan

    except Exception as exc:
        await event_bus.emit_step_error(
            step, correlation_id,
            error=str(exc),
            source="research_plan_service",
            object_id=id_arrete,
            object_type="arrete",
        )
        raise
