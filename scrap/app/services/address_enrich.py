from __future__ import annotations

from dataclasses import dataclass

import httpx

from app.core.settings import settings
from app.core.utils import norm_text


@dataclass(frozen=True)
class BanEnrichment:
    label: str | None
    postcode: str | None
    city: str | None
    citycode_insee: str | None
    lat: float | None
    lon: float | None
    score: float | None


def ban_geocode(address: str) -> BanEnrichment | None:
    """
    BAN (api-adresse.data.gouv.fr) geocoding.
    Returns best match (limit=1) or None.
    """
    q = norm_text(address or "")
    if not q:
        return None

    try:
        with httpx.Client(
            headers={"User-Agent": settings.user_agent},
            timeout=httpx.Timeout(settings.http_timeout_seconds),
            follow_redirects=True,
        ) as client:
            r = client.get(
                settings.ban_api_url,
                params={"q": q, "limit": 1, "autocomplete": 0},
            )
            r.raise_for_status()
            data = r.json() or {}
    except Exception:
        return None

    features = data.get("features") or []
    if not features:
        return None

    f0 = features[0] or {}
    props = f0.get("properties") or {}
    geom = f0.get("geometry") or {}
    coords = geom.get("coordinates") or None

    lon = None
    lat = None
    if isinstance(coords, list) and len(coords) >= 2:
        try:
            lon = float(coords[0])
            lat = float(coords[1])
        except Exception:
            lon = None
            lat = None

    score = None
    try:
        score = float(props.get("score")) if props.get("score") is not None else None
    except Exception:
        score = None

    return BanEnrichment(
        label=(props.get("label") or None),
        postcode=(props.get("postcode") or None),
        city=(props.get("city") or None),
        citycode_insee=(props.get("citycode") or None),
        lat=lat,
        lon=lon,
        score=score,
    )


