"""
event_bus.py — Bus d'événements central V2 (RYM HOLDING)
=========================================================
Chaque étape du pipeline V2 émet des événements via ce module.
Un événement est persisté dans `wbccgroup_event_log` ET diffusé aux
listeners in-process (tests, websockets futurs, monitors).

Usage
-----
    from app.core.event_bus import event_bus, PipelineEvent

    await event_bus.emit(PipelineEvent(
        event_name  = "llm.extract_facts.done",
        correlation_id = dossier_key,
        payload     = extracted_facts.model_dump(),
        confidence_score = 92,
        source      = "extract_facts_service",
    ))
"""

from __future__ import annotations

import asyncio
import logging
import uuid
from datetime import datetime, timezone
from typing import Any, Callable, Coroutine

from pydantic import BaseModel, Field

logger = logging.getLogger(__name__)

# ── Modèle d'événement ────────────────────────────────────────────────────────


class PipelineEvent(BaseModel):
    """Représente un événement du pipeline V2."""

    event_id: str = Field(default_factory=lambda: str(uuid.uuid4()))
    event_name: str
    # Clé du dossier arrêté (building_key + arrete_id ou numéroArrete)
    correlation_id: str = ""
    payload: dict[str, Any] = Field(default_factory=dict)
    # Score de confiance 0-100 ; -1 = non applicable
    confidence_score: int = -1
    timestamp: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    source: str = ""
    # Version du prompt LLM utilisé (si applicable)
    prompt_version: str | None = None
    # Identifiant de l'objet métier affecté (idArrete, idImmeuble, idContact…)
    object_id: int | None = None
    object_type: str | None = None


# ── Type listener ─────────────────────────────────────────────────────────────

Listener = Callable[[PipelineEvent], Coroutine[Any, Any, None]]


# ── Bus central ───────────────────────────────────────────────────────────────


class EventBus:
    """
    Bus d'événements léger, entièrement asynchrone.

    - Les listeners sont regroupés par `event_name` ou par préfixe `*`.
    - Chaque émission persiste l'événement en DB (via _db_writer si configuré)
      puis notifie les listeners en tâches asyncio indépendantes.
    - Les erreurs dans un listener n'interrompent pas le pipeline.
    """

    def __init__(self) -> None:
        # Listeners nommés : event_name → [coros]
        self._listeners: dict[str, list[Listener]] = {}
        # Listeners globaux (s'abonnent à tous les événements)
        self._global_listeners: list[Listener] = []
        # Writer DB injectable (évite l'import circulaire)
        self._db_writer: Listener | None = None

    # ── Abonnement ────────────────────────────────────────────────────────────

    def on(self, event_name: str) -> Callable[[Listener], Listener]:
        """Décorateur : @event_bus.on("llm.extract_facts.done")"""
        def decorator(fn: Listener) -> Listener:
            self._listeners.setdefault(event_name, []).append(fn)
            return fn
        return decorator

    def on_any(self, fn: Listener) -> Listener:
        """Abonne un listener à TOUS les événements."""
        self._global_listeners.append(fn)
        return fn

    def set_db_writer(self, writer: Listener) -> None:
        """Injecte le writer DB (appelé par l'app au démarrage)."""
        self._db_writer = writer

    # ── Émission ──────────────────────────────────────────────────────────────

    async def emit(self, event: PipelineEvent) -> None:
        """
        Émet un événement :
        1. Persiste en DB (fire-and-forget, n'interrompt pas si erreur DB)
        2. Notifie les listeners nommés + globaux en tâches asyncio parallèles
        """
        # 1. Persistence DB
        if self._db_writer:
            try:
                await self._db_writer(event)
            except Exception as exc:
                logger.warning("event_bus: DB write failed for %s — %s", event.event_name, exc)

        # 2. Listeners nommés
        targets: list[Listener] = list(self._listeners.get(event.event_name, []))

        # Support préfixe wildcard : "llm.*" match "llm.extract_facts.done"
        for pattern, fns in self._listeners.items():
            if pattern.endswith(".*") and event.event_name.startswith(pattern[:-2]):
                targets.extend(fns)

        # 3. Listeners globaux
        targets.extend(self._global_listeners)

        if not targets:
            return

        async def _safe_call(fn: Listener, ev: PipelineEvent) -> None:
            try:
                await fn(ev)
            except Exception as exc:
                logger.error(
                    "event_bus: listener %s raised on event %s — %s",
                    getattr(fn, "__name__", repr(fn)),
                    ev.event_name,
                    exc,
                    exc_info=True,
                )

        await asyncio.gather(*[_safe_call(fn, event) for fn in targets])

    # ── Helpers métier ────────────────────────────────────────────────────────

    async def emit_step_start(
        self,
        step: str,
        correlation_id: str,
        *,
        source: str = "",
        object_id: int | None = None,
        object_type: str | None = None,
        payload: dict[str, Any] | None = None,
    ) -> None:
        await self.emit(PipelineEvent(
            event_name=f"{step}.start",
            correlation_id=correlation_id,
            source=source,
            object_id=object_id,
            object_type=object_type,
            payload=payload or {},
        ))

    async def emit_step_done(
        self,
        step: str,
        correlation_id: str,
        *,
        confidence_score: int = -1,
        source: str = "",
        object_id: int | None = None,
        object_type: str | None = None,
        payload: dict[str, Any] | None = None,
        prompt_version: str | None = None,
    ) -> None:
        await self.emit(PipelineEvent(
            event_name=f"{step}.done",
            correlation_id=correlation_id,
            confidence_score=confidence_score,
            source=source,
            object_id=object_id,
            object_type=object_type,
            payload=payload or {},
            prompt_version=prompt_version,
        ))

    async def emit_step_error(
        self,
        step: str,
        correlation_id: str,
        *,
        error: str,
        source: str = "",
        object_id: int | None = None,
        object_type: str | None = None,
    ) -> None:
        await self.emit(PipelineEvent(
            event_name=f"{step}.error",
            correlation_id=correlation_id,
            source=source,
            object_id=object_id,
            object_type=object_type,
            payload={"error": error},
            confidence_score=0,
        ))

    async def emit_review_needed(
        self,
        step: str,
        correlation_id: str,
        *,
        reason: str,
        confidence_score: int,
        source: str = "",
        object_id: int | None = None,
    ) -> None:
        """Déclenche une tâche de revue manuelle (confiance < seuil)."""
        await self.emit(PipelineEvent(
            event_name=f"{step}.review_needed",
            correlation_id=correlation_id,
            confidence_score=confidence_score,
            source=source,
            object_id=object_id,
            payload={"reason": reason, "confidence_score": confidence_score},
        ))


# ── Instance globale ──────────────────────────────────────────────────────────

event_bus = EventBus()


# ── Writer DB (injecté au démarrage de l'app) ─────────────────────────────────

async def _db_event_writer(event: PipelineEvent) -> None:
    """
    Persiste l'événement dans `wbccgroup_event_log`.
    Import tardif pour éviter les imports circulaires au boot.
    """
    import json as _json
    from sqlalchemy import text
    from app.models.db import SessionLocal

    sql = text("""
        INSERT INTO wbccgroup_event_log
            (event_id, event_name, correlation_id, payload, confidence_score,
             created_at, source, prompt_version, object_id, object_type)
        VALUES
            (:event_id, :event_name, :correlation_id, :payload, :confidence_score,
             :created_at, :source, :prompt_version, :object_id, :object_type)
    """)

    params = {
        "event_id":        event.event_id,
        "event_name":      event.event_name,
        "correlation_id":  event.correlation_id,
        "payload":         _json.dumps(event.payload, ensure_ascii=False, default=str),
        "confidence_score": event.confidence_score if event.confidence_score >= 0 else None,
        "created_at":      event.timestamp,
        "source":          event.source or None,
        "prompt_version":  event.prompt_version,
        "object_id":       event.object_id,
        "object_type":     event.object_type,
    }

    # Exécution dans un thread pour ne pas bloquer la boucle asyncio
    loop = asyncio.get_event_loop()
    await loop.run_in_executor(None, _sync_insert, sql, params)


def _sync_insert(sql: Any, params: dict) -> None:
    from app.models.db import SessionLocal  # import ici car _db_event_writer l'importe en local
    db = SessionLocal()
    try:
        db.execute(sql, params)
        db.commit()
    except Exception as exc:
        db.rollback()
        logger.warning("event_bus db write failed: %s", exc)
    finally:
        db.close()


def configure_db_writer() -> None:
    """Branche la persistance DB par défaut sur le bus global (appelé au lifespan FastAPI)."""
    event_bus.set_db_writer(_db_event_writer)
