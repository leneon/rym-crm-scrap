"""
entity_normalize_service.py — Sprint 3.1 : entity.normalize
==============================================================
Normalisation des entités extraites d'un arrêté :
  1. Normaliser l'adresse (minuscule, expansion abréviations, suppression accents)
  2. Calculer le `building_key` = md5(adresse_norm + "_" + code_postal)
  3. Chercher dans wbccgroup_immeuble un immeuble avec building_key identique
     ou proche (Levenshtein < 3)
  4. Décision : create / update / merge_review
  5. Journaliser la décision dans event_log
"""

from __future__ import annotations

import hashlib
import json
import logging
import re
import unicodedata
from typing import Any

from app.core.event_bus import event_bus
from app.schemas.v2_schemas import ExtractedFacts, AdresseExtraite

logger = logging.getLogger(__name__)


# ══════════════════════════════════════════════════════════════════════════════
# Normalisation d'adresse
# ══════════════════════════════════════════════════════════════════════════════

# Abréviations courantes → forme longue
_ABBREV_MAP = {
    "r.":       "rue",
    "r ":       "rue ",
    "bd":       "boulevard",
    "bld":      "boulevard",
    "blvd":     "boulevard",
    "av.":      "avenue",
    "av ":      "avenue ",
    "pl.":      "place",
    "pl ":      "place ",
    "imp.":     "impasse",
    "imp ":     "impasse ",
    "all.":     "allee",
    "all ":     "allee ",
    "crs":      "cours",
    "rte":      "route",
    "ch.":      "chemin",
    "ch ":      "chemin ",
    "pass.":    "passage",
    "pass ":    "passage ",
    "sq.":      "square",
    "sq ":      "square ",
    "st":       "saint",
    "ste":      "sainte",
}


def remove_accents(text: str) -> str:
    """Supprime les accents diacritiques."""
    nfkd = unicodedata.normalize("NFKD", text)
    return "".join(c for c in nfkd if not unicodedata.combining(c))


def normalize_address(raw: str) -> str:
    """
    Normalise une adresse française pour comparaison :
      - Minuscule
      - Suppression accents
      - Expansion abréviations
      - Normalisation espaces et ponctuation
    """
    if not raw:
        return ""

    addr = raw.lower().strip()
    addr = remove_accents(addr)

    # Expansion abréviations
    for abbrev, full in _ABBREV_MAP.items():
        addr = addr.replace(abbrev, full)

    # Suppression ponctuation sauf tiret
    addr = re.sub(r"[,;:!?\"'()\[\]{}/\\]", " ", addr)
    # Normalisation espaces
    addr = re.sub(r"\s+", " ", addr).strip()
    # Supprimer les "cedex" et variantes
    addr = re.sub(r"\bcedex\b.*", "", addr).strip()

    return addr


def compute_building_key(adresse_norm: str, code_postal: str | None) -> str:
    """Calcule la clé fonctionnelle de déduplication : md5(adresse_norm + "_" + cp)."""
    cp = (code_postal or "00000").strip()
    raw_key = f"{adresse_norm}_{cp}"
    return hashlib.md5(raw_key.encode("utf-8")).hexdigest()


# ══════════════════════════════════════════════════════════════════════════════
# Levenshtein simple (sans dépendance externe)
# ══════════════════════════════════════════════════════════════════════════════

def _levenshtein(s1: str, s2: str) -> int:
    """Distance de Levenshtein (édition simple)."""
    if len(s1) < len(s2):
        return _levenshtein(s2, s1)
    if len(s2) == 0:
        return len(s1)

    prev_row = list(range(len(s2) + 1))
    for i, c1 in enumerate(s1):
        curr_row = [i + 1]
        for j, c2 in enumerate(s2):
            cost = 0 if c1 == c2 else 1
            curr_row.append(min(
                curr_row[j] + 1,       # insert
                prev_row[j + 1] + 1,   # delete
                prev_row[j] + cost,     # replace
            ))
        prev_row = curr_row
    return prev_row[-1]


# ══════════════════════════════════════════════════════════════════════════════
# Recherche d'immeuble existant
# ══════════════════════════════════════════════════════════════════════════════

def _find_matching_immeuble(
    db_session,
    building_key: str,
    adresse_norm: str,
    code_postal: str | None,
) -> dict[str, Any] | None:
    """
    Cherche un immeuble existant :
      1. Match exact sur building_key
      2. Sinon, match flou : même code_postal + Levenshtein(adresse_norm) <= 3
    Retourne dict {idImmeuble, adresse, building_key, match_type} ou None.
    """
    from sqlalchemy import text as sql_text

    # 1. Match exact building_key
    row = db_session.execute(
        sql_text("""
            SELECT idImmeuble, adresse, building_key, adresse_norm
            FROM wbccgroup_immeuble
            WHERE building_key = :key
            LIMIT 1
        """),
        {"key": building_key},
    ).fetchone()

    if row:
        return {
            "idImmeuble": row[0],
            "adresse": row[1],
            "building_key": row[2],
            "adresse_norm": row[3],
            "match_type": "exact",
        }

    # 2. Match flou : même CP + Levenshtein
    if not code_postal:
        return None

    rows = db_session.execute(
        sql_text("""
            SELECT idImmeuble, adresse, building_key, adresse_norm
            FROM wbccgroup_immeuble
            WHERE codePostal = :cp AND adresse_norm IS NOT NULL
            LIMIT 50
        """),
        {"cp": code_postal},
    ).fetchall()

    best_match = None
    best_dist = 999
    for r in rows:
        existing_norm = r[3] or ""
        dist = _levenshtein(adresse_norm, existing_norm)
        if dist < best_dist:
            best_dist = dist
            best_match = {
                "idImmeuble": r[0],
                "adresse": r[1],
                "building_key": r[2],
                "adresse_norm": existing_norm,
                "match_type": f"fuzzy_lev_{dist}",
                "levenshtein": dist,
            }

    if best_match and best_dist <= 3:
        return best_match

    return None


# ══════════════════════════════════════════════════════════════════════════════
# Résultat
# ══════════════════════════════════════════════════════════════════════════════

class NormalizeResult:
    """Résultat de la normalisation pour un arrêté."""

    def __init__(
        self,
        adresse_norm: str,
        building_key: str,
        decision: str,  # "create" | "update" | "merge_review"
        id_immeuble: int | None,
        match_info: dict[str, Any] | None,
    ):
        self.adresse_norm = adresse_norm
        self.building_key = building_key
        self.decision = decision
        self.id_immeuble = id_immeuble
        self.match_info = match_info

    def to_dict(self) -> dict[str, Any]:
        return {
            "adresse_norm": self.adresse_norm,
            "building_key": self.building_key,
            "decision": self.decision,
            "id_immeuble": self.id_immeuble,
            "match_info": self.match_info,
        }


# ══════════════════════════════════════════════════════════════════════════════
# Service principal
# ══════════════════════════════════════════════════════════════════════════════

async def normalize_arrete_entities(
    id_arrete: int,
    correlation_id: str = "",
    *,
    db_session=None,
) -> NormalizeResult:
    """
    Normalise l'adresse d'un arrêté et recherche/crée l'immeuble correspondant.

    Flux :
      1. Lire la dernière extraction versionnée de l'arrêté
      2. Extraire l'adresse de l'immeuble
      3. Normaliser + calculer building_key
      4. Chercher immeuble existant (exact + fuzzy)
      5. Décider : create / update / merge_review
      6. Mettre à jour les colonnes V2 sur l'immeuble
      7. Émettre événement
    """
    step = "entity.normalize"

    await event_bus.emit_step_start(
        step, correlation_id,
        source="entity_normalize_service",
        object_id=id_arrete,
        object_type="arrete",
    )

    try:
        from sqlalchemy import text as sql_text

        if db_session is None:
            raise ValueError("db_session requis pour entity.normalize")

        # 1. Lire la dernière extraction
        row = db_session.execute(
            sql_text("""
                SELECT extraction_data FROM wbccgroup_extraction_versionnee
                WHERE idArreteF = :id ORDER BY id DESC LIMIT 1
            """),
            {"id": id_arrete},
        ).fetchone()

        if not row or not row[0]:
            raise ValueError(f"Aucune extraction pour arrêté {id_arrete}. Lancez extract_facts d'abord.")

        extracted = ExtractedFacts.model_validate(json.loads(row[0]))

        # 2. Construire l'adresse brute
        addr_obj = extracted.adresse_immeuble
        if addr_obj:
            parts = [
                addr_obj.numero_voie or "",
                addr_obj.voie or "",
                addr_obj.complement or "",
            ]
            raw_addr = " ".join(p for p in parts if p).strip()
            if not raw_addr:
                raw_addr = addr_obj.adresse_brute or ""
            code_postal = addr_obj.code_postal or extracted.code_postal
            commune = addr_obj.commune or extracted.commune
        else:
            raw_addr = ""
            code_postal = extracted.code_postal
            commune = extracted.commune

        # Fallback : chercher dans les colonnes directes de l'arrêté
        if not raw_addr:
            arrete_row = db_session.execute(
                sql_text("SELECT communeArrete FROM wbccgroup_arrete WHERE idArrete = :id"),
                {"id": id_arrete},
            ).fetchone()
            commune = commune or (arrete_row[0] if arrete_row else None)

        # 3. Normaliser
        adresse_norm = normalize_address(raw_addr)
        if commune and commune.lower() not in adresse_norm:
            adresse_norm_full = f"{adresse_norm} {normalize_address(commune)}".strip()
        else:
            adresse_norm_full = adresse_norm

        building_key = compute_building_key(adresse_norm_full, code_postal)

        # 4. Chercher immeuble existant
        match = _find_matching_immeuble(db_session, building_key, adresse_norm_full, code_postal)

        # 5. Décision
        if match is None:
            decision = "create"
            id_immeuble = None
        elif match["match_type"] == "exact":
            decision = "update"
            id_immeuble = match["idImmeuble"]
        else:
            # Fuzzy match → merge_review si distance > 0
            if match.get("levenshtein", 0) == 0:
                decision = "update"
            else:
                decision = "merge_review"
            id_immeuble = match["idImmeuble"]

        # 6. Mettre à jour l'immeuble existant ou créer
        if decision == "update" and id_immeuble:
            db_session.execute(
                sql_text("""
                    UPDATE wbccgroup_immeuble
                    SET building_key = :bk, adresse_norm = :an
                    WHERE idImmeuble = :id
                """),
                {"bk": building_key, "an": adresse_norm_full, "id": id_immeuble},
            )
            db_session.commit()

        # Mettre à jour pipeline_step sur l'arrêté
        db_session.execute(
            sql_text("""
                UPDATE wbccgroup_arrete
                SET pipeline_step = 'entity.normalize.done'
                WHERE idArrete = :id
            """),
            {"id": id_arrete},
        )
        db_session.commit()

        result = NormalizeResult(
            adresse_norm=adresse_norm_full,
            building_key=building_key,
            decision=decision,
            id_immeuble=id_immeuble,
            match_info=match,
        )

        # 7. Émettre événement
        if decision == "merge_review":
            await event_bus.emit_review_needed(
                step, correlation_id,
                reason=f"Doublon probable: immeuble #{id_immeuble} (Levenshtein={match.get('levenshtein', '?')}). Fusion manuelle requise.",
                confidence_score=60,
                source="entity_normalize_service",
                object_id=id_arrete,
            )
        else:
            await event_bus.emit_step_done(
                step, correlation_id,
                confidence_score=95 if decision == "update" else 80,
                source="entity_normalize_service",
                object_id=id_arrete,
                object_type="arrete",
                payload=result.to_dict(),
            )

        logger.info(
            "normalize arrete=%d — decision=%s, building_key=%s",
            id_arrete, result.decision, result.building_key,
        )

        return result

    except Exception as exc:
        await event_bus.emit_step_error(
            step, correlation_id,
            error=str(exc),
            source="entity_normalize_service",
            object_id=id_arrete,
            object_type="arrete",
        )
        raise