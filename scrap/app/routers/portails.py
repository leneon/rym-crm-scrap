"""Router pour exposer les données géographiques des portails (région, département, commune)."""
from __future__ import annotations

import json
from pathlib import Path

import httpx
from fastapi import APIRouter

from app.core.settings import settings

router = APIRouter(prefix="/portails", tags=["portails"])


def _dept_from_code_insee(code_insee: str | None) -> str | None:
    """Extrait le code département depuis un code INSEE."""
    if not code_insee or len(code_insee) < 2:
        return None
    if code_insee.startswith("2A"):
        return "2A"
    if code_insee.startswith("2B"):
        return "2B"
    if code_insee.startswith("97") or code_insee.startswith("98"):
        return code_insee[:3]
    return code_insee[:2]


@router.get("/geo")
def get_geo_options(json_path: str | None = None) -> dict:
    """
    Retourne les régions, départements et communes disponibles dans les portails WebDelib.
    Utile pour les sélecteurs de l'interface (région -> département -> ville).
    """
    dept_region_path = Path(__file__).parent.parent / "services" / "dept_to_region.json"
    dept_region: dict[str, str] = {}
    if dept_region_path.exists():
        with open(dept_region_path, "r", encoding="utf-8") as f:
            dept_region = json.load(f)

    dept_names_path = Path(__file__).parent.parent / "services" / "departements.json"
    dept_names: dict[str, str] = {}
    if dept_names_path.exists():
        with open(dept_names_path, "r", encoding="utf-8") as f:
            dept_names = json.load(f)

    # Liste des communes qui ont deja un portail detecte en phase 1
    path = Path(json_path or settings.phase1_json_path)
    communes_with_portal: set[str] = set()
    if path.exists():
        try:
            with open(path, "r", encoding="utf-8") as f:
                data = json.load(f)
            for e in data:
                c = e.get("commune") or {}
                nom = (c.get("nom") or "").strip().lower()
                if nom:
                    communes_with_portal.add(nom)
        except Exception:
            communes_with_portal = set()

    # Source officielle des communes (respecte settings.communes_api_url, ex codeRegion=11)
    try:
        with httpx.Client(
            timeout=httpx.Timeout(settings.http_timeout_seconds),
            follow_redirects=True,
        ) as client:
            r = client.get(settings.communes_api_url)
            r.raise_for_status()
            communes_src = r.json()
    except Exception:
        return {"regions": [], "departements": [], "communes": []}

    regions_set: set[str] = set()
    depts_set: set[tuple[str, str]] = set()  # (code, nom)
    communes_rows: list[dict[str, str | bool | None]] = []
    seen_communes: set[str] = set()

    for row in communes_src:
        nom = (row.get("nom") or "").strip()
        code_insee = str(row.get("code") or "").strip()
        if not nom or not code_insee:
            continue

        dept_code = _dept_from_code_insee(code_insee)
        if not dept_code:
            continue

        region_nom = dept_region.get(dept_code, "")
        dept_nom = dept_names.get(dept_code, dept_code)
        key = f"{nom.lower()}|{dept_code}"
        if key in seen_communes:
            continue
        seen_communes.add(key)

        regions_set.add(region_nom)
        depts_set.add((dept_code, dept_nom))
        communes_rows.append(
            {
                "nom": nom,
                "code_insee": code_insee,
                "departement_code": dept_code,
                "region": region_nom,
                "has_portal": nom.lower() in communes_with_portal,
            }
        )

    regions = sorted(r for r in regions_set if r)
    departements = sorted(depts_set, key=lambda x: (x[1], x[0]))
    communes = sorted(
        communes_rows,
        key=lambda x: (
            str(x.get("region") or ""),
            str(x.get("departement_code") or ""),
            str(x.get("nom") or ""),
        ),
    )

    return {
        "regions": regions,
        "departements": [{"code": c, "nom": n} for c, n in departements],
        "communes": communes,
    }
