from __future__ import annotations

import threading
from datetime import datetime, timezone


class _JobState:
    """Singleton thread-safe qui trace le job de scraping en cours."""

    def __init__(self) -> None:
        self._lock = threading.Lock()
        self._running = False
        self._phase = ""
        self._started_at: datetime | None = None
        self._finished_at: datetime | None = None
        self._progress = ""
        self._cancel_requested = False
        self._last_result: dict | None = None

    # ── setters (écriture protégée) ────────────────────────────────────────

    def start(self, phase: str) -> None:
        with self._lock:
            self._running = True
            self._phase = phase
            self._started_at = datetime.now(timezone.utc)
            self._finished_at = None
            self._cancel_requested = False
            self._progress = ""
            self._last_result = None

    def stop(self, result: dict | None = None) -> None:
        with self._lock:
            self._running = False
            self._finished_at = datetime.now(timezone.utc)
            self._progress = ""
            if result is not None:
                self._last_result = {
                    "addresses_processed": result.get("addresses_processed", 0),
                    "total_contacts": result.get("total_contacts", 0),
                    "total_companies_created": result.get("total_companies_created", 0),
                    "total_contacts_created": result.get("total_contacts_created", 0),
                    "finished_at": result.get("finished_at"),
                    "error": result.get("error"),
                }

    def request_cancel(self) -> None:
        with self._lock:
            self._cancel_requested = True

    def update_progress(self, msg: str) -> None:
        with self._lock:
            self._progress = msg

    # ── getters ────────────────────────────────────────────────────────────

    def is_cancelled(self) -> bool:
        return self._cancel_requested

    def to_dict(self) -> dict:
        with self._lock:
            return {
                "running": self._running,
                "phase": self._phase,
                "started_at": self._started_at.isoformat() if self._started_at else None,
                "finished_at": self._finished_at.isoformat() if self._finished_at else None,
                "progress": self._progress,
                "cancel_requested": self._cancel_requested,
                "last_result": self._last_result,
            }


# Instance globale partagée par tous les modules
job_state = _JobState()
