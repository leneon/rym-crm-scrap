from __future__ import annotations

import logging

from fastapi import APIRouter, BackgroundTasks

from app.core.settings import settings
from app.core.job_state import job_state
from app.services.phase2_service import run_phase2

router = APIRouter(prefix="/phase2", tags=["phase2"])


@router.post("/run")
def api_phase2_run(
    background_tasks: BackgroundTasks,
    json_path: str = settings.phase1_json_path,
    region: str | None = None,
    departement: str | None = None,
    commune: str | None = None,
    date_from: str | None = None,
) -> dict:
    """
    Lance la phase 2 de scraping des arrêtés WebDelib.

    Paramètres optionnels :
    - date_from : date ISO de début (ex: "2020-01-01" pour récupération initiale,
      ou "2026-03-31" pour J-1). Si absent, utilise settings.phase2_months_back.
    - region / departement / commune : filtres géographiques.
    """
    logging.basicConfig(level=logging.INFO)
    logger = logging.getLogger("phase2.api")
    logger.info(
        f"Appel API phase2 json_path={json_path} region={region} departement={departement} "
        f"commune={commune} date_from={date_from}"
    )

    state = job_state.to_dict()
    if state.get("running"):
        return {
            "ok": False,
            "status": "already_running",
            "message": "Un scraping est deja en cours.",
            "phase": state.get("phase"),
            "started_at": state.get("started_at"),
        }

    background_tasks.add_task(
        run_phase2,
        json_path=json_path,
        region=region or None,
        departement=departement or None,
        commune=commune or None,
        date_from=date_from or None,
    )
    return {
        "ok": True,
        "status": "started",
        "message": "Scraping phase2 lance en arriere-plan.",
    }


