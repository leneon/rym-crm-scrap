from __future__ import annotations

from fastapi import APIRouter

from app.core.job_state import job_state

router = APIRouter(tags=["control"])


@router.get("/status")
def get_status() -> dict:
    """Retourne l'état du job de scraping en cours."""
    return job_state.to_dict()


@router.post("/cancel")
def cancel_job() -> dict:
    """Demande l'annulation du job de scraping en cours."""
    state = job_state.to_dict()
    if not state["running"]:
        return {"ok": False, "message": "Aucun job en cours."}
    job_state.request_cancel()
    return {"ok": True, "message": "Annulation demandée.", "phase": state["phase"]}
