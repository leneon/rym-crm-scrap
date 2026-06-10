from __future__ import annotations

import asyncio
import threading

from fastapi import APIRouter, BackgroundTasks, Body
from pydantic import BaseModel
from typing import Optional

from app.services.phase4_service import run_phase4


router = APIRouter(prefix="/phase4", tags=["phase4"])


class Phase4Request(BaseModel):
    address: str | None = None
    addresses_file: str | None = None
    immeuble_id: int | None = None
    contact_id: int | None = None
    company_id: int | None = None
    scope: str | None = None
    force: bool = False


def _run_phase4_in_thread(
    address: str | None,
    addresses_file: str | None,
    immeuble_id: int | None,
    force: bool,
) -> None:
    """Lance run_phase4 dans un thread séparé (asyncio event loop propre)."""
    loop = asyncio.new_event_loop()
    asyncio.set_event_loop(loop)
    try:
        loop.run_until_complete(
            asyncio.coroutine(lambda: run_phase4(
                address=address,
                addresses_file=addresses_file,
                immeuble_id=immeuble_id,
                force=force,
            ))()
        )
    except TypeError:
        # run_phase4 est synchrone — appel direct
        run_phase4(
            address=address,
            addresses_file=addresses_file,
            immeuble_id=immeuble_id,
            force=force,
        )
    finally:
        loop.close()


@router.post("/run")
def api_phase4_run(
    background_tasks: BackgroundTasks,
    request: Optional[Phase4Request] = Body(default=None, embed=False)
) -> dict:
    """
    Lance la Phase 4 complète en ARRIÈRE-PLAN (non-bloquant).

    Retourne immédiatement {"status": "started"} — PHP ne timeout plus.
    Phase 4 s'exécute en parallèle côté serveur.

    Pipeline:
    - 4.1 Normalisation adresse (BAN api-adresse.data.gouv.fr)
    - 4.2 Google Business / SerpAPI
    - 4.3 Enrichissement entreprise (SIRENE / PagesJaunes / Pappers)
    - 4.4 Enrichissement email (scraping site web)
    - 4.5 Identification syndic
    - 4.6 Matching intelligent (fuzzy Levenshtein)
    - 4.7 Contacts supplémentaires (commerces, professions libérales)
    - 4.8 Scoring
    - 4.9 Dédoublonnage

    Paramètres optionnels:
    - immeuble_id: ID d'un immeuble spécifique
    - address: Une adresse à enrichir
    - addresses_file: Fichier JSON avec liste d'adresses
    - force: Force l'enrichissement même si déjà fait
    """
    if request is None:
        request = Phase4Request()

    # Lancer Phase 4 dans un thread séparé → réponse immédiate à PHP
    t = threading.Thread(
        target=run_phase4,
        kwargs={
            "address": request.address,
            "addresses_file": request.addresses_file,
            "immeuble_id": request.immeuble_id,
            "contact_id": request.contact_id,
            "company_id": request.company_id,
            "scope": request.scope,
            "force": bool(request.force),
        },
        daemon=True,
    )
    t.start()

    return {
        "status": "started",
        "message": "Phase 4 lancée en arrière-plan",
        "immeuble_id": request.immeuble_id,
        "contact_id": request.contact_id,
        "company_id": request.company_id,
        "scope": request.scope,
        "address": request.address,
    }


@router.post("/run-sync")
def api_phase4_run_sync(
    request: Optional[Phase4Request] = Body(default=None, embed=False)
) -> dict:
    """
    Lance la Phase 4 en mode SYNCHRONE (bloquant) — pour debug uniquement.
    Attention: peut provoquer un timeout PHP si Phase 4 prend > 120s.
    """
    if request is None:
        request = Phase4Request()

    return run_phase4(
        address=request.address,
        addresses_file=request.addresses_file,
        immeuble_id=request.immeuble_id,
        force=bool(request.force),
    )


@router.post("/run-immeuble/{immeuble_id}")
def api_phase4_run_immeuble(immeuble_id: int, force: bool = False) -> dict:
    """
    Lance Phase 4 pour un immeuble spécifique en arrière-plan.
    Retourne immédiatement.
    """
    t = threading.Thread(
        target=run_phase4,
        kwargs={"immeuble_id": immeuble_id, "force": force},
        daemon=True,
    )
    t.start()
    return {
        "status": "started",
        "message": f"Phase 4 lancée pour immeuble {immeuble_id}",
        "immeuble_id": immeuble_id,
    }
