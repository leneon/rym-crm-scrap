from __future__ import annotations

from dataclasses import dataclass
from typing import Any

import httpx

from app.core.settings import settings
from app.core.utils import norm_text


@dataclass(frozen=True)
class SireneEtablissement:
    denomination: str
    activite_principale: str | None
    adresse: str | None
    code_postal: str | None
    commune: str | None
    siren: str | None = None


def _get_denominations(e: dict[str, Any]) -> str | None:
    ul = e.get("unite_legale") or {}
    for k in ("denomination", "denomination_usuelle_1", "nom"):
        v = ul.get(k)
        if isinstance(v, str) and v.strip():
            return v.strip()
    # fallback: enseigne
    ens = e.get("enseigne_1") or e.get("enseigne") or None
    if isinstance(ens, str) and ens.strip():
        return ens.strip()
    return None


def _format_addr(e: dict[str, Any]) -> str | None:
    parts: list[str] = []
    for k in ("numero_voie", "indice_repetition", "type_voie", "libelle_voie"):
        v = e.get(k)
        if isinstance(v, str) and v.strip():
            parts.append(v.strip())
        elif isinstance(v, (int, float)):
            parts.append(str(v))
    s = norm_text(" ".join(parts))
    return s or None


def sirene_search_by_address(*, street: str, code_postal: str | None, limit: int = 10) -> list[SireneEtablissement]:
    """
    Recherche SIRENE (entreprise.data.gouv.fr) pour récupérer les sociétés à une adresse.
    NB: pas de téléphone/email dans SIRENE; ça sert de fallback pour remplir l'onglet Sociétés.
    """
    q = norm_text(street or "")
    if not q:
        return []

    def _call(cp: str | None) -> dict[str, Any] | None:
        params: dict[str, Any] = {"q": q, "per_page": int(limit)}
        if cp:
            params["code_postal"] = cp
        try:
            with httpx.Client(
                headers={"User-Agent": settings.user_agent},
                timeout=httpx.Timeout(settings.http_timeout_seconds),
                follow_redirects=True,
            ) as client:
                r = client.get(settings.sirene_api_url, params=params)
                r.raise_for_status()
                return r.json() or {}
        except Exception:
            return None

    data = _call(code_postal)
    if not data or not (data.get("etablissements") or []):
        # fallback sans code_postal (certains CP CEDEX renvoient peu)
        data = _call(None) or {}

    out: list[SireneEtablissement] = []
    for e in (data.get("etablissements") or [])[: int(limit)]:
        if not isinstance(e, dict):
            continue
        denom = _get_denominations(e)
        if not denom:
            continue
        # Extraire le SIREN depuis unite_legale ou directement
        ul = e.get("unite_legale") or {}
        siren_val = ul.get("siren") or e.get("siren") or None
        if siren_val and isinstance(siren_val, str):
            siren_val = siren_val.strip()[:9] or None

        out.append(
            SireneEtablissement(
                denomination=denom[:255],
                activite_principale=(e.get("activite_principale") or e.get("activite_principale_etablissement") or None),
                adresse=_format_addr(e),
                code_postal=(e.get("code_postal") or None),
                commune=(e.get("libelle_commune") or None),
                siren=siren_val,
            )
        )
    return out


def role_from_naf(naf: str | None) -> str | None:
    if not naf or not isinstance(naf, str):
        return None
    n = naf.strip().upper()
    if n.startswith("68.31"):
        return "agence"
    if n.startswith("68.32"):
        return "syndic"
    if n.startswith("68.20"):
        return "proprietaire"
    return "societe"


