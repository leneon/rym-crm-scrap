from __future__ import annotations

import os
from contextlib import asynccontextmanager
from pathlib import Path
from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from fastapi.staticfiles import StaticFiles

from app.routers.control import router as control_router
from app.routers.health import router as health_router
from app.routers.phase1 import router as phase1_router
from app.routers.phase2 import router as phase2_router
from app.routers.phase3 import router as phase3_router
from app.routers.phase4 import router as phase4_router
from app.routers.portails import router as portails_router
from app.routers.v2_pipeline import router as v2_router

from app.core.event_bus import configure_db_writer
from app.scheduler import start_scheduler, stop_scheduler


@asynccontextmanager
async def lifespan(app: FastAPI):
    # Démarrage : activer la persistance DB du bus d'événements V2
    configure_db_writer()
    # Démarrer le scheduler (phase2 + followup, gérés par les flags settings)
    try:
        start_scheduler()
    except Exception:
        import logging
        logging.getLogger(__name__).exception("start_scheduler failed")
    yield
    # Arrêt : fermer le pool httpx partagé (CRM saveArrete)
    try:
        from app.services.crm_save_arrete_service import close_shared_client
        await close_shared_client()
    except Exception:
        pass
    try:
        stop_scheduler()
    except Exception:
        pass


app = FastAPI(title="WebDelib scraper — RYM HOLDING", version="2.0.0", lifespan=lifespan)

# CORS : le CRM (PHP sur autre origine/port) envoie POST + preflight OPTIONS vers /v2/*
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=False,
    allow_methods=["*"],
    allow_headers=["*"],
    expose_headers=["*"],
)

# ✅ Dynamic path resolution - works on Windows and Linux
scrap_dir = Path(__file__).parent.parent  # Points to /scrap directory
app.mount("/scrap", StaticFiles(directory=str(scrap_dir)), name="scrap")

# ── Routers ─────────────────────────────────────────────────────────────────
app.include_router(health_router)
app.include_router(control_router)
app.include_router(phase1_router)
app.include_router(phase2_router)
app.include_router(phase3_router)
app.include_router(phase4_router)
app.include_router(portails_router)
app.include_router(v2_router)   # ← préfixe /v2 défini dans le router lui-même