"""
Appels au geoApi.php du CRM (même source que le front PHP) pour éviter
de dupliquer des jeux de données JSON côté scraper quand les deux apps
sont sur des serveurs distincts.

Configurer gestion_php_public_base_url (URL racine publique du CRM, sans slash final).
"""

from __future__ import annotations

import logging
from typing import Any

import httpx

from app.core.settings import settings

logger = logging.getLogger(__name__)


def crm_geo_get(action: str, *, params: dict[str, str] | None = None) -> Any | None:
    """
    GET {public_base}/public/json/geoApi.php?action=...
    Retourne le JSON décodé ou None si indisponible.
    """
    base = (getattr(settings, "gestion_php_public_base_url", "") or "").strip().rstrip("/")
    if not base:
        return None
    q = {"action": action}
    if params:
        q.update({k: v for k, v in params.items() if v is not None})
    url = f"{base}/public/json/geoApi.php"
    try:
        with httpx.Client(timeout=httpx.Timeout(settings.http_timeout_seconds), follow_redirects=True) as client:
            r = client.get(url, params=q)
            r.raise_for_status()
            return r.json()
    except Exception:
        logger.debug("crm_geo_get: échec action=%s", action, exc_info=True)
        return None


def load_departement_code_to_name_via_crm() -> dict[str, str] | None:
    """
    Construit {code département -> nom} depuis geoApi.php?action=getAllDepartements.
    """
    data = crm_geo_get("getAllDepartements")
    if not isinstance(data, list):
        return None
    out: dict[str, str] = {}
    for row in data:
        if not isinstance(row, dict):
            continue
        code = str(row.get("code") or "").strip()
        nom = str(row.get("nom") or "").strip()
        if code and nom:
            out[code] = nom
    return out or None
