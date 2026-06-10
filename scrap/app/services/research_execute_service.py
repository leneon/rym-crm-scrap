"""
research_execute_service.py — Sprint 4.2 : research.execute
=============================================================
Exécute le plan de recherche produit par research_plan_service.
Orchestre les connecteurs existants (BAN, SIRENE, Pappers, Pages Jaunes,
Pages Blanches, web) et stocke chaque résultat dans
wbccgroup_source_recherche avec un score de confiance par source.

Réutilise les fonctions du module phase4_service.py existant.
"""

from __future__ import annotations

import asyncio
import json
import logging
from dataclasses import dataclass, field
from typing import Any

from app.core.event_bus import event_bus
from app.core.settings import settings
from app.services.research_plan_service import (
    ResearchPlan, ResearchQuery, SourceType, QueryPriority
)

logger = logging.getLogger(__name__)

# Score de confiance par source (0-100)
_SOURCE_CONFIDENCE: dict[SourceType, int] = {
    SourceType.BAN:            95,
    SourceType.SIRENE:         90,
    SourceType.PAPPERS:        88,
    SourceType.INFOGREFFE:     85,
    SourceType.SYNDIC_REG:     85,
    SourceType.GOOGLE_BIZ:     70,
    SourceType.PAGES_JAUNES:   68,
    SourceType.PAGES_BLANCHES: 60,
    SourceType.SEARCH_WEB:     55,
}

# Concurrence max par source
_CONCURRENCY = 4


# ══════════════════════════════════════════════════════════════════════════════
# Résultat d'exécution
# ══════════════════════════════════════════════════════════════════════════════

@dataclass
class QueryResult:
    query:      ResearchQuery
    success:    bool = False
    confidence: int  = 0
    summary:    str  = ""
    raw:        Any  = None
    error:      str  = ""

    def to_dict(self) -> dict[str, Any]:
        return {
            "source":    self.query.source.value,
            "query":     self.query.query,
            "success":   self.success,
            "confidence": self.confidence,
            "summary":   self.summary,
            "error":     self.error,
        }


@dataclass
class ExecuteResult:
    id_arrete:   int
    results:     list[QueryResult] = field(default_factory=list)

    @property
    def successful(self) -> list[QueryResult]:
        return [r for r in self.results if r.success]

    @property
    def failed(self) -> list[QueryResult]:
        return [r for r in self.results if not r.success]

    def avg_confidence(self) -> int:
        ok = self.successful
        if not ok:
            return 0
        return int(sum(r.confidence for r in ok) / len(ok))

    def to_dict(self) -> dict[str, Any]:
        return {
            "id_arrete":     self.id_arrete,
            "nb_total":      len(self.results),
            "nb_success":    len(self.successful),
            "nb_failed":     len(self.failed),
            "avg_confidence": self.avg_confidence(),
        }


# ══════════════════════════════════════════════════════════════════════════════
# Connecteurs individuels
# ══════════════════════════════════════════════════════════════════════════════

async def _exec_ban(q: ResearchQuery) -> QueryResult:
    """Géocodage BAN (api-adresse.data.gouv.fr)."""
    try:
        import httpx
        params: dict[str, Any] = {"q": q.query, "limit": 1}
        cp = q.params.get("code_postal")
        if cp:
            params["postcode"] = cp

        async with httpx.AsyncClient(timeout=10) as client:
            r = await client.get(settings.ban_api_url, params=params)
            r.raise_for_status()
            data = r.json()

        features = data.get("features", [])
        if not features:
            return QueryResult(query=q, success=False, error="ban_no_result")

        feat = features[0]
        props = feat.get("properties", {})
        coords = feat.get("geometry", {}).get("coordinates", [])
        score = int(props.get("score", 0) * 100)

        summary = json.dumps({
            "label":       props.get("label"),
            "code_postal": props.get("postcode"),
            "commune":     props.get("city"),
            "code_insee":  props.get("citycode"),
            "lat":         coords[1] if len(coords) >= 2 else None,
            "lon":         coords[0] if len(coords) >= 2 else None,
            "ban_score":   props.get("score"),
        }, ensure_ascii=False)

        return QueryResult(
            query=q, success=True,
            confidence=min(95, score),
            summary=summary, raw=props,
        )
    except Exception as exc:
        return QueryResult(query=q, success=False, error=str(exc))


async def _exec_sirene(q: ResearchQuery) -> QueryResult:
    """Recherche SIRENE via le service existant."""
    try:
        from app.services.phase4_service import enrich_from_sirene
        cp = q.params.get("code_postal")
        contacts = await enrich_from_sirene(q.query, cp)
        if not contacts:
            return QueryResult(query=q, success=False, error="sirene_no_result")

        items = []
        for c in contacts[:5]:
            items.append({
                "nom": c.company_name or c.full_name,
                "siren": c.siren,
                "activite": c.activity,
                "adresse": c.address,
                "telephone": c.phone,
                "email": c.email,
            })
        summary = json.dumps(items, ensure_ascii=False)
        return QueryResult(
            query=q, success=True,
            confidence=_SOURCE_CONFIDENCE[SourceType.SIRENE],
            summary=summary, raw=contacts,
        )
    except Exception as exc:
        return QueryResult(query=q, success=False, error=str(exc))


async def _exec_pappers(q: ResearchQuery) -> QueryResult:
    """Enrichissement SIREN via Pappers API."""
    if not settings.pappers_api_key:
        return QueryResult(query=q, success=False, error="pappers_key_missing")
    try:
        from app.services.phase4_service import enrich_from_pappers
        # q.query peut être un SIREN ou une raison sociale
        siren = q.query.strip().replace(" ", "")[:9]
        data = await enrich_from_pappers(siren)
        if not data:
            return QueryResult(query=q, success=False, error="pappers_no_result")

        summary = json.dumps({
            "denomination": data.get("denomination"),
            "siren":        data.get("siren"),
            "telephone":    data.get("telephone"),
            "email":        data.get("email"),
            "site_web":     data.get("site_web") or data.get("site_internet"),
            "dirigeants":   [
                {"nom": r.get("nom"), "prenom": r.get("prenom"), "qualite": r.get("qualite")}
                for r in (data.get("representants") or [])[:3]
            ],
        }, ensure_ascii=False)
        return QueryResult(
            query=q, success=True,
            confidence=_SOURCE_CONFIDENCE[SourceType.PAPPERS],
            summary=summary, raw=data,
        )
    except Exception as exc:
        return QueryResult(query=q, success=False, error=str(exc))


async def _exec_pages_jaunes(q: ResearchQuery) -> QueryResult:
    """Recherche Pages Jaunes via le service existant."""
    try:
        from app.services.phase4_service import scrape_pagesjaunes_by_address
        ville = q.params.get("ville", "")
        contacts = await scrape_pagesjaunes_by_address(q.query, max_pages=1)
        if not contacts:
            return QueryResult(query=q, success=False, error="pj_no_result")

        items = [
            {"nom": c.company_name, "telephone": c.phone, "adresse": c.address}
            for c in contacts[:5]
        ]
        return QueryResult(
            query=q, success=True,
            confidence=_SOURCE_CONFIDENCE[SourceType.PAGES_JAUNES],
            summary=json.dumps(items, ensure_ascii=False),
            raw=contacts,
        )
    except Exception as exc:
        return QueryResult(query=q, success=False, error=str(exc))


async def _exec_pages_blanches(q: ResearchQuery) -> QueryResult:
    """Recherche Pages Blanches via le service existant."""
    try:
        from app.services.phase4_service import search_pagesblanches
        contacts = await search_pagesblanches(q.query)
        if not contacts:
            return QueryResult(query=q, success=False, error="pb_no_result")

        items = [
            {"nom": c.full_name, "telephone": c.phone, "adresse": c.address}
            for c in contacts[:5]
        ]
        return QueryResult(
            query=q, success=True,
            confidence=_SOURCE_CONFIDENCE[SourceType.PAGES_BLANCHES],
            summary=json.dumps(items, ensure_ascii=False),
            raw=contacts,
        )
    except Exception as exc:
        return QueryResult(query=q, success=False, error=str(exc))


async def _exec_search_web(q: ResearchQuery) -> QueryResult:
    """Recherche web générique (DuckDuckGo)."""
    try:
        from app.services.phase4_service import search_company_web
        contacts = await search_company_web(q.query)
        if not contacts:
            return QueryResult(query=q, success=False, error="web_no_result")

        items = [
            {"nom": c.full_name or c.company_name, "telephone": c.phone, "email": c.email}
            for c in contacts[:5]
        ]
        return QueryResult(
            query=q, success=True,
            confidence=_SOURCE_CONFIDENCE[SourceType.SEARCH_WEB],
            summary=json.dumps(items, ensure_ascii=False),
            raw=contacts,
        )
    except Exception as exc:
        return QueryResult(query=q, success=False, error=str(exc))


async def _exec_google_business(q: ResearchQuery) -> QueryResult:
    """Recherche Google Business via le service existant."""
    try:
        from app.services.phase4_service import search_google_business
        contacts = await search_google_business(q.query)
        if not contacts:
            return QueryResult(query=q, success=False, error="gbiz_no_result")

        items = [
            {"nom": c.company_name, "telephone": c.phone, "adresse": c.address}
            for c in contacts[:5]
        ]
        return QueryResult(
            query=q, success=True,
            confidence=_SOURCE_CONFIDENCE[SourceType.GOOGLE_BIZ],
            summary=json.dumps(items, ensure_ascii=False),
            raw=contacts,
        )
    except Exception as exc:
        return QueryResult(query=q, success=False, error=str(exc))


# Infogreffe et syndics : fallback web (pas d'API publique gratuite disponible)
async def _exec_infogreffe(q: ResearchQuery) -> QueryResult:
    return await _exec_search_web(ResearchQuery(
        source=SourceType.SEARCH_WEB,
        query=f"infogreffe {q.query}",
        priority=q.priority,
        context=q.context,
    ))


async def _exec_syndic_reg(q: ResearchQuery) -> QueryResult:
    return await _exec_search_web(ResearchQuery(
        source=SourceType.SEARCH_WEB,
        query=f"registre coproprietes syndic {q.query}",
        priority=q.priority,
        context=q.context,
    ))


# Dispatcher
_EXECUTOR_MAP = {
    SourceType.BAN:            _exec_ban,
    SourceType.SIRENE:         _exec_sirene,
    SourceType.PAPPERS:        _exec_pappers,
    SourceType.PAGES_JAUNES:   _exec_pages_jaunes,
    SourceType.PAGES_BLANCHES: _exec_pages_blanches,
    SourceType.SEARCH_WEB:     _exec_search_web,
    SourceType.GOOGLE_BIZ:     _exec_google_business,
    SourceType.INFOGREFFE:     _exec_infogreffe,
    SourceType.SYNDIC_REG:     _exec_syndic_reg,
}


async def _execute_query(q: ResearchQuery) -> QueryResult:
    """Dispatche vers le bon connecteur."""
    executor = _EXECUTOR_MAP.get(q.source)
    if not executor:
        return QueryResult(query=q, success=False, error=f"executor_not_found:{q.source}")
    return await executor(q)


# ══════════════════════════════════════════════════════════════════════════════
# Persistance DB
# ══════════════════════════════════════════════════════════════════════════════

def _store_result(db_session, id_arrete: int, qr: QueryResult) -> int | None:
    """Insère un résultat dans wbccgroup_source_recherche. Retourne l'id."""
    from sqlalchemy import text as sql_text

    try:
        result = db_session.execute(
            sql_text("""
                INSERT INTO wbccgroup_source_recherche
                    (idArreteF, source_type, source_url, query, result_summary, confidence)
                VALUES
                    (:id_arrete, :source_type, :source_url, :query, :result_summary, :confidence)
            """),
            {
                "id_arrete":      id_arrete,
                "source_type":    qr.query.source.value,
                "source_url":     qr.query.params.get("url"),
                "query":          qr.query.query[:1000] if qr.query.query else None,
                "result_summary": qr.summary[:2000] if qr.summary else None,
                "confidence":     qr.confidence if qr.success else None,
            },
        )
        db_session.commit()
        return result.lastrowid
    except Exception as exc:
        logger.warning("store_result failed: %s", exc)
        db_session.rollback()
        return None


# ══════════════════════════════════════════════════════════════════════════════
# Service principal
# ══════════════════════════════════════════════════════════════════════════════

async def execute_research_plan(
    plan: ResearchPlan,
    *,
    db_session=None,
) -> ExecuteResult:
    """
    Exécute les requêtes du plan de recherche en parallèle par batch.

    - Les requêtes CRITIQUE et HAUTE sont exécutées en premier.
    - Concurrence max = _CONCURRENCY par batch.
    - Chaque résultat est persisté dans wbccgroup_source_recherche.
    - Émet research.execute.done via event_bus.

    Parameters
    ----------
    plan : ResearchPlan
        Plan produit par build_research_plan()
    db_session : Session SQLAlchemy
    """
    step = "research.execute"
    id_arrete = plan.id_arrete
    correlation_id = plan.correlation_id

    await event_bus.emit_step_start(
        step, correlation_id,
        source="research_execute_service",
        object_id=id_arrete,
        object_type="arrete",
        payload={"nb_queries": len(plan.queries)},
    )

    execute_result = ExecuteResult(id_arrete=id_arrete)

    try:
        queries = plan.sorted_queries()
        sem = asyncio.Semaphore(_CONCURRENCY)

        async def _run_with_sem(q: ResearchQuery) -> QueryResult:
            async with sem:
                return await _execute_query(q)

        # Exécution parallèle avec sémaphore
        tasks = [_run_with_sem(q) for q in queries]
        query_results: list[QueryResult] = await asyncio.gather(*tasks, return_exceptions=False)

        for qr in query_results:
            execute_result.results.append(qr)
            if db_session and qr.success:
                row_id = _store_result(db_session, id_arrete, qr)
                qr.query.executed = True
                qr.query.result_id = row_id

        # Mettre à jour pipeline_step
        if db_session:
            from sqlalchemy import text as sql_text
            db_session.execute(
                sql_text("UPDATE wbccgroup_arrete SET pipeline_step = 'research.execute.done' WHERE idArrete = :id"),
                {"id": id_arrete},
            )
            db_session.commit()

        # Émettre événement
        summary = execute_result.to_dict()
        if execute_result.avg_confidence() < 60:
            await event_bus.emit_review_needed(
                step, correlation_id,
                reason=f"Confiance recherche faible ({execute_result.avg_confidence()}/100). Sources peu fiables.",
                confidence_score=execute_result.avg_confidence(),
                source="research_execute_service",
                object_id=id_arrete,
            )
        else:
            await event_bus.emit_step_done(
                step, correlation_id,
                confidence_score=execute_result.avg_confidence(),
                source="research_execute_service",
                object_id=id_arrete,
                object_type="arrete",
                payload=summary,
            )

        logger.info(
            "research.execute arrete=%d — %d/%d OK, avg_confidence=%d",
            id_arrete,
            len(execute_result.successful), len(queries),
            execute_result.avg_confidence(),
        )

        return execute_result

    except Exception as exc:
        await event_bus.emit_step_error(
            step, correlation_id,
            error=str(exc),
            source="research_execute_service",
            object_id=id_arrete,
            object_type="arrete",
        )
        raise
