from __future__ import annotations

from fastapi import APIRouter

from app.services.phase3_service import run_phase3


router = APIRouter(prefix="/phase3", tags=["phase3"])


@router.post("/run")
def api_phase3_run(
    limit: int | None = None,
    only_today: bool = False,
    region: str | None = None,
    departement: str | None = None,
    commune: str | None = None,
) -> dict:
    """
    Lance le service Phase 3 pour extraire les immeubles et contacts depuis les arrêtés.
    
    Args:
        limit: Limite le nombre d'arrêtés à traiter (optionnel)
        only_today: Si True, ne traite que les arrêtés du jour (par défaut: False)
        region: (optionnel) région à filtrer (ex: "Ile-de-France")
        departement: (optionnel) département à filtrer (ex: "Seine-Saint-Denis")
        commune: (optionnel) commune/ville à filtrer (ex: "Saint-Denis")
    """
    return run_phase3(
        limit=limit,
        only_today=only_today,
        region=region,
        departement=departement,
        commune=commune,
    )


@router.post("/run-today")
def api_phase3_run_today(
    limit: int | None = None,
    region: str | None = None,
    departement: str | None = None,
    commune: str | None = None,
) -> dict:
    """
    Lance le service Phase 3 uniquement pour les arrêtés du jour.
    Endpoint pratique pour relancer manuellement la récupération des arrêtés du jour.
    
    Args:
        limit: Limite le nombre d'arrêtés à traiter (optionnel)
        region: (optionnel) région à filtrer (ex: "Ile-de-France")
        departement: (optionnel) département à filtrer (ex: "Seine-Saint-Denis")
        commune: (optionnel) commune/ville à filtrer (ex: "Saint-Denis")
    """
    return run_phase3(
        limit=limit,
        only_today=True,
        region=region,
        departement=departement,
        commune=commune,
    )


