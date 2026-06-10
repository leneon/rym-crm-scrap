from __future__ import annotations

from fastapi import APIRouter

from app.core.settings import settings


router = APIRouter()


@router.get("/healthz")
def healthz() -> dict:
    return {"ok": True, "env": settings.app_env}


