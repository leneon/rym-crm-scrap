from __future__ import annotations

from dataclasses import dataclass
from typing import Iterable

import httpx

from app.core.settings import settings
from app.core.utils import norm_text


@dataclass(frozen=True)
class Commune:
    nom: str
    code_insee: str
    codes_postaux: list[str]


def iter_communes(limit: int) -> Iterable[Commune]:
    """
    Source officielle: GEO API communes.
    Endpoint demandé: https://geo.api.gouv.fr/communes?fields=nom,code,codesPostaux
    """
    url = settings.communes_api_url
    with httpx.Client(timeout=httpx.Timeout(settings.http_timeout_seconds), follow_redirects=True) as client:
        r = client.get(url)
        r.raise_for_status()
        data = r.json()

    seen: set[str] = set()
    count = 0
    for row in data:
        if limit and count >= limit:
            break
        code = norm_text(str(row.get("code") or ""))
        nom = norm_text(str(row.get("nom") or ""))
        cps = row.get("codesPostaux") or []
        if not code or not nom:
            continue
        if code in seen:
            continue
        seen.add(code)
        cps_norm = [norm_text(str(x)) for x in cps if norm_text(str(x))]
        yield Commune(nom=nom, code_insee=code, codes_postaux=cps_norm)
        count += 1


