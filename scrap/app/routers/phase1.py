from __future__ import annotations

from fastapi import APIRouter

from app.core.settings import settings
from app.services.phase1_service import run_phase1


router = APIRouter(prefix="/phase1", tags=["phase1"])


@router.post("/run")
def api_phase1_run(limit: int = settings.phase1_limit_communes) -> dict:
    return run_phase1(limit_communes=limit)


