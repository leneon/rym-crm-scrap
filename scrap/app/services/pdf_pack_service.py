"""
pdf_pack_service.py — Fusion PDF "pack envoi" (P0 CDC V2)
===========================================================
Construit un PDF unique à partir :
  - des documents texte générés (wbccgroup_document_genere)
  - du PDF de l'arrêté (wbccgroup_arrete.pdfPath)
  - des plaquettes statiques (plaquette A, plaquette B filiale)

Utilise PyMuPDF (fitz) déjà présent dans requirements.txt — pas de
dépendance supplémentaire.

Ordre canonique du pack :
  1. Courrier principal (proprietaire / syndic / commerce / avocat)
  2. Checklist pièces (si présente)
  3. Autorisation de coordination (si présente)
  4. Plaquette A (présentation RYM HOLDING)
  5. Plaquette B (filiale top score)
  6. Arrêté (annexe)

Appel :
    result = await build_pack_for_arrete(
        id_arrete=..., recipient_nom=None,  # None = tous les destinataires
        db_session=db,
    )

Persistance :
  - Le PDF est écrit dans ``PACKS_DIR/pack_arrete_<id>_<hash>.pdf``
  - Une ligne est insérée dans ``wbccgroup_document_genere`` avec
    ``document_type = 'pack_envoi'`` (clé unique par arrêté + destinataire).
"""

from __future__ import annotations

import hashlib
import json
import logging
import os
import unicodedata
from dataclasses import dataclass, field
from datetime import datetime
from pathlib import Path
from typing import Any

from sqlalchemy import text as sql_text
from sqlalchemy.orm import Session

from app.core.event_bus import event_bus
from app.core.settings import settings

logger = logging.getLogger(__name__)

STEP = "doc.pack"

# ────────────────────────────────────────────────────────────────────
# Résolution de chemins
# ────────────────────────────────────────────────────────────────────

# Racine `scrap/`
_SCRAP_DIR = Path(__file__).resolve().parent.parent.parent

# Dossiers configurables via settings (avec défauts)
PACKS_DIR = Path(getattr(settings, "packs_dir", "") or (_SCRAP_DIR / "storage" / "packs"))
PLAQUETTES_DIR = Path(
    getattr(settings, "plaquettes_dir", "") or (_SCRAP_DIR / "storage" / "plaquettes")
)
PLAQUETTE_A_FILE = getattr(settings, "plaquette_a_file", "") or "plaquette_rym_holding.pdf"

# Ordre logique des types de docs dans le pack
_DOC_ORDER = [
    "courrier_proprietaire",
    "courrier_syndic",
    "courrier_commerce",
    "courrier_avocat",
    "checklist_pieces_proprietaire",
    "checklist_pieces_syndic",
    "autorisation_coordination",
    "matrice_assurance",
    "prebudget_batirym",
]

# Types que l'on exclut du pack (notes internes, pas destinées à être envoyées)
_DOC_EXCLUDE = {
    "rapport_strategique",
    "feuille_route",
    "matrice_contacts",
    "fiche_cible",
    "plan_capture",
    "script_telephonique",
    "pack_envoi",  # ne pas inclure un pack précédent
}


# ────────────────────────────────────────────────────────────────────
# Résultat
# ────────────────────────────────────────────────────────────────────

@dataclass
class PackResult:
    id_arrete: int = 0
    recipient_nom: str | None = None
    pack_path: str = ""
    pack_url: str | None = None
    document_id: int | None = None
    nb_pages: int = 0
    sections: list[dict[str, Any]] = field(default_factory=list)
    plaquettes_attached: list[str] = field(default_factory=list)
    warnings: list[str] = field(default_factory=list)
    ok: bool = False

    def to_dict(self) -> dict[str, Any]:
        return {
            "ok":           self.ok,
            "id_arrete":    self.id_arrete,
            "recipient":    self.recipient_nom,
            "pack_path":    self.pack_path,
            "pack_url":     self.pack_url,
            "document_id":  self.document_id,
            "nb_pages":     self.nb_pages,
            "sections":     self.sections,
            "plaquettes":   self.plaquettes_attached,
            "warnings":     self.warnings,
        }


# ────────────────────────────────────────────────────────────────────
# API publique
# ────────────────────────────────────────────────────────────────────

async def build_pack_for_arrete(
    id_arrete: int,
    *,
    db_session: Session,
    recipient_nom: str | None = None,
    correlation_id: str = "",
    include_arrete_pdf: bool = True,
    top_filiale: str | None = None,
) -> PackResult:
    """
    Construit le pack envoi pour un arrêté.

    Parameters
    ----------
    id_arrete : int
        ID de l'arrêté (wbccgroup_arrete.idArrete).
    recipient_nom : str | None
        Si fourni, ne génère le pack que pour ce destinataire (matching exact).
        Sinon, utilise tous les documents "envoyables" de l'arrêté.
    include_arrete_pdf : bool
        Inclure le PDF source de l'arrêté en fin de pack (annexe).
    top_filiale : str | None
        Code filiale pour inclure la plaquette B ciblée (ex: "BATIRYM").
    """
    import fitz  # PyMuPDF (lazy import pour accélérer le boot)

    corr = correlation_id or f"pack_arrete_{id_arrete}"
    result = PackResult(id_arrete=id_arrete, recipient_nom=recipient_nom)

    await event_bus.emit_step_start(
        STEP, corr,
        source="pdf_pack_service",
        object_id=id_arrete,
        object_type="arrete",
        payload={"recipient": recipient_nom, "top_filiale": top_filiale},
    )

    try:
        PACKS_DIR.mkdir(parents=True, exist_ok=True)

        # 1) Charger les documents à empaqueter
        docs = _load_docs_to_pack(db_session, id_arrete, recipient_nom)
        if not docs:
            result.warnings.append("no_documents_to_pack")
            await event_bus.emit_step_done(
                STEP, corr, confidence_score=0,
                source="pdf_pack_service",
                object_id=id_arrete, object_type="arrete",
                payload=result.to_dict(),
            )
            return result

        # 2) Trier selon l'ordre canonique
        docs.sort(key=_doc_sort_key)

        # 3) Construire le PDF maître
        master = fitz.open()
        try:
            # 3.1 — docs texte générés
            for d in docs:
                pages_added = _append_text_document(master, d)
                result.sections.append({
                    "type":      d["document_type"],
                    "recipient": d.get("recipient_nom"),
                    "pages":     pages_added,
                    "source":    "generated",
                })

            # 3.2 — Plaquette A (toujours si existe)
            plaq_a = PLAQUETTES_DIR / PLAQUETTE_A_FILE
            if plaq_a.is_file():
                n = _append_pdf_file(master, plaq_a)
                result.sections.append({
                    "type": "plaquette_a", "pages": n, "source": str(plaq_a.name),
                })
                result.plaquettes_attached.append(plaq_a.name)
            else:
                result.warnings.append(f"plaquette_a_missing:{plaq_a.name}")

            # 3.3 — Plaquette B (filiale top score, optionnelle)
            if top_filiale:
                plaq_b_file = f"plaquette_{top_filiale.lower()}.pdf"
                plaq_b = PLAQUETTES_DIR / plaq_b_file
                if plaq_b.is_file():
                    n = _append_pdf_file(master, plaq_b)
                    result.sections.append({
                        "type": "plaquette_b", "filiale": top_filiale,
                        "pages": n, "source": plaq_b.name,
                    })
                    result.plaquettes_attached.append(plaq_b.name)
                else:
                    result.warnings.append(f"plaquette_b_missing:{plaq_b_file}")

            # 3.4 — PDF de l'arrêté en annexe
            if include_arrete_pdf:
                arrete_pdf = _resolve_arrete_pdf(db_session, id_arrete)
                if arrete_pdf and arrete_pdf.is_file():
                    n = _append_pdf_file(master, arrete_pdf)
                    result.sections.append({
                        "type": "arrete_source", "pages": n, "source": arrete_pdf.name,
                    })
                else:
                    result.warnings.append("arrete_pdf_not_found")

            # 4) Écriture disque
            result.nb_pages = master.page_count
            out_path = _compute_output_path(id_arrete, recipient_nom)
            master.save(str(out_path), deflate=True, garbage=3)
            result.pack_path = str(out_path)
            result.pack_url = _compute_public_url(out_path)
        finally:
            master.close()

        # 5) Enregistrement en base (document_type = 'pack_envoi')
        result.document_id = _register_pack_document(
            db_session, id_arrete, recipient_nom, result,
        )
        result.ok = True

        await event_bus.emit_step_done(
            STEP, corr, confidence_score=90,
            source="pdf_pack_service",
            object_id=id_arrete, object_type="arrete",
            payload=result.to_dict(),
        )
        logger.info(
            "doc.pack arrete=%d recipient=%s pages=%d sections=%d file=%s",
            id_arrete, recipient_nom or "ALL", result.nb_pages,
            len(result.sections), out_path.name,
        )
        return result

    except Exception as exc:
        db_session.rollback()
        logger.exception("doc.pack failed arrete=%d", id_arrete)
        await event_bus.emit_step_error(
            STEP, corr, error=str(exc),
            source="pdf_pack_service",
            object_id=id_arrete, object_type="arrete",
        )
        raise


# ────────────────────────────────────────────────────────────────────
# Chargement des documents
# ────────────────────────────────────────────────────────────────────

def _load_docs_to_pack(
    db: Session, id_arrete: int, recipient_nom: str | None,
) -> list[dict[str, Any]]:
    """
    Récupère les docs à empaqueter pour l'arrêté. Priorité :
      - status='approved' ou validation_humaine_requise=0 (QA OK)
    Exclut les notes internes et les packs précédents.
    """
    placeholders = ",".join(f"'{t}'" for t in sorted(_DOC_EXCLUDE))
    sql = f"""
        SELECT id, document_type, channel, recipient_nom, recipient_email,
               sujet, content_text, qa_score, send_status,
               validation_humaine_requise
        FROM wbccgroup_document_genere
        WHERE idArreteF = :a
          AND document_type NOT IN ({placeholders})
          AND (send_status = 'approved'
               OR send_status IN ('draft','ready')
               OR validation_humaine_requise = 0)
    """
    params: dict[str, Any] = {"a": id_arrete}

    if recipient_nom:
        sql += " AND recipient_nom = :rnom"
        params["rnom"] = recipient_nom

    sql += " ORDER BY id"

    rows = db.execute(sql_text(sql), params).fetchall()
    out: list[dict[str, Any]] = []
    for r in rows:
        out.append({
            "id":              int(r[0]),
            "document_type":   r[1] or "inconnu",
            "channel":         r[2],
            "recipient_nom":   r[3],
            "recipient_email": r[4],
            "sujet":           r[5],
            "content_text":    r[6] or "",
            "qa_score":        r[7],
            "send_status":     r[8],
            "validation_humaine_requise": bool(r[9]) if r[9] is not None else True,
        })
    return out


def _doc_sort_key(d: dict[str, Any]) -> tuple[int, int]:
    dtype = d.get("document_type") or ""
    try:
        idx = _DOC_ORDER.index(dtype)
    except ValueError:
        idx = len(_DOC_ORDER) + 1
    return (idx, d.get("id") or 0)


# ────────────────────────────────────────────────────────────────────
# Écriture du texte en PDF (PyMuPDF simple et stable)
# ────────────────────────────────────────────────────────────────────

# Mise en page A4
_A4_WIDTH_PT = 595.0
_A4_HEIGHT_PT = 842.0
_MARGIN_PT = 50.0
_FONTSIZE = 10.5
_LINE_HEIGHT = 14.0


def _append_text_document(master: "fitz.Document", doc: dict[str, Any]) -> int:
    """
    Ajoute au PDF maître des pages A4 contenant le texte d'un document.
    En-tête : type + destinataire + sujet. Texte en Helvetica.
    Retourne le nombre de pages ajoutées.
    """
    import fitz

    header_lines = [
        f"{(doc.get('document_type') or 'document').upper()}",
    ]
    if doc.get("recipient_nom"):
        header_lines.append(f"Destinataire : {doc['recipient_nom']}")
    if doc.get("sujet"):
        header_lines.append(f"Objet : {doc['sujet']}")
    header_lines.append("")

    body = doc.get("content_text", "") or ""
    # Nettoyage léger : on neutralise certains caractères non-latin1 pour Helvetica
    body = _sanitize_for_pdf(body)

    full_lines: list[str] = header_lines + body.splitlines()

    # Wrapping manuel (largeur utile ≈ 495pt pour une police 10.5)
    wrapped: list[str] = []
    max_chars = 95
    for ln in full_lines:
        if not ln:
            wrapped.append("")
            continue
        # Mots trop longs : coupés par fenêtre
        while len(ln) > max_chars:
            cut = ln.rfind(" ", 0, max_chars)
            if cut <= 0:
                cut = max_chars
            wrapped.append(ln[:cut].rstrip())
            ln = ln[cut:].lstrip()
        wrapped.append(ln)

    lines_per_page = int((_A4_HEIGHT_PT - 2 * _MARGIN_PT) // _LINE_HEIGHT)
    pages_added = 0

    for chunk_start in range(0, len(wrapped), lines_per_page):
        chunk = wrapped[chunk_start: chunk_start + lines_per_page]
        page = master.new_page(width=_A4_WIDTH_PT, height=_A4_HEIGHT_PT)
        y = _MARGIN_PT
        for i, line in enumerate(chunk):
            # Premières lignes = en-tête en gras si on est sur la 1ère page du doc
            is_header = (chunk_start == 0 and i < len(header_lines))
            fontname = "helv" if not is_header else "hebo"  # hebo = Helvetica-Bold
            try:
                page.insert_text(
                    fitz.Point(_MARGIN_PT, y + _FONTSIZE),
                    line or " ",
                    fontname=fontname,
                    fontsize=_FONTSIZE,
                    color=(0, 0, 0),
                )
            except Exception:
                # En dernier recours, on force un fallback caractère par caractère
                safe = line.encode("latin-1", errors="replace").decode("latin-1")
                page.insert_text(
                    fitz.Point(_MARGIN_PT, y + _FONTSIZE),
                    safe or " ",
                    fontname="helv",
                    fontsize=_FONTSIZE,
                    color=(0, 0, 0),
                )
            y += _LINE_HEIGHT
        pages_added += 1

    return pages_added


def _sanitize_for_pdf(text: str) -> str:
    """Remplace certains caractères hors latin-1 (emojis, box-drawing, etc.)."""
    if not text:
        return ""
    # Normalisation NFC pour fusionner les graphèmes composés
    text = unicodedata.normalize("NFC", text)
    out_chars: list[str] = []
    for ch in text:
        if ord(ch) < 128:
            out_chars.append(ch)
        else:
            try:
                ch.encode("latin-1")
                out_chars.append(ch)
            except UnicodeEncodeError:
                out_chars.append("?")
    return "".join(out_chars)


# ────────────────────────────────────────────────────────────────────
# Fusion de PDF existants
# ────────────────────────────────────────────────────────────────────

def _append_pdf_file(master: "fitz.Document", pdf_path: Path) -> int:
    """Insère toutes les pages d'un PDF existant dans le pack maître."""
    import fitz

    try:
        src = fitz.open(str(pdf_path))
    except Exception as exc:
        logger.warning("pack: impossible d'ouvrir %s — %s", pdf_path, exc)
        return 0

    try:
        before = master.page_count
        master.insert_pdf(src)
        return master.page_count - before
    finally:
        src.close()


def _resolve_arrete_pdf(db: Session, id_arrete: int) -> Path | None:
    """Récupère le chemin absolu du PDF de l'arrêté si accessible localement."""
    row = db.execute(
        sql_text("SELECT pdfPath FROM wbccgroup_arrete WHERE idArrete = :id"),
        {"id": id_arrete},
    ).fetchone()
    if not row or not row[0]:
        return None

    raw = str(row[0]).strip()
    if raw.startswith(("http://", "https://")):
        return None  # pas de download distant dans le pack (P0 = local only)

    candidates = [
        Path(raw),
        _SCRAP_DIR / raw,
        _SCRAP_DIR.parent / raw,
    ]
    for c in candidates:
        if c.is_file():
            return c
    return None


# ────────────────────────────────────────────────────────────────────
# Enregistrement du pack en base
# ────────────────────────────────────────────────────────────────────

def _compute_output_path(id_arrete: int, recipient_nom: str | None) -> Path:
    key = f"{id_arrete}|{recipient_nom or 'ALL'}|{datetime.utcnow().date().isoformat()}"
    digest = hashlib.sha256(key.encode()).hexdigest()[:10]
    rcpt_slug = _slugify(recipient_nom or "all")[:40]
    return PACKS_DIR / f"pack_arrete_{id_arrete}_{rcpt_slug}_{digest}.pdf"


def _compute_public_url(path: Path) -> str | None:
    """Construit l'URL publique servie par le mount /scrap (cf. main.py)."""
    try:
        rel = path.resolve().relative_to(_SCRAP_DIR.resolve())
    except ValueError:
        return None
    base = (getattr(settings, "gestion_php_public_base_url", "") or "").rstrip("/")
    url_path = "/scrap/" + str(rel).replace("\\", "/")
    return f"{base}{url_path}" if base else url_path


def _slugify(text: str) -> str:
    text = unicodedata.normalize("NFKD", text).encode("ascii", "ignore").decode()
    return "".join(c if c.isalnum() else "_" for c in text).strip("_").lower() or "x"


def _register_pack_document(
    db: Session,
    id_arrete: int,
    recipient_nom: str | None,
    result: PackResult,
) -> int | None:
    """
    Insère (ou update) le pack dans wbccgroup_document_genere.
    document_type = 'pack_envoi', clé stable par arrêté + destinataire.
    """
    doc_key_src = f"{id_arrete}|pack_envoi|{recipient_nom or 'ALL'}"
    document_key = hashlib.sha256(doc_key_src.encode()).hexdigest()[:64]

    meta = {
        "pack_path":   result.pack_path,
        "pack_url":    result.pack_url,
        "nb_pages":    result.nb_pages,
        "sections":    result.sections,
        "plaquettes":  result.plaquettes_attached,
        "warnings":    result.warnings,
        "generated_at": datetime.utcnow().isoformat(),
    }

    sujet = f"Pack envoi arrêté {id_arrete}"
    if recipient_nom:
        sujet += f" — {recipient_nom}"

    try:
        db.execute(
            sql_text("""
                INSERT INTO wbccgroup_document_genere
                    (document_key, idArreteF, document_type, channel,
                     recipient_nom, sujet,
                     content_text,
                     prompt_version, model_used, qa_score,
                     qa_flags, validation_humaine_requise,
                     send_status, created_at)
                VALUES
                    (:key, :arrete, 'pack_envoi', 'postal',
                     :rnom, :sujet,
                     :content,
                     'pdf_pack_v1', 'pymupdf', 100,
                     :flags, 1,
                     'draft', NOW())
                ON DUPLICATE KEY UPDATE
                    content_text = VALUES(content_text),
                    qa_flags     = VALUES(qa_flags),
                    updated_at   = NOW()
            """),
            {
                "key":      document_key,
                "arrete":   id_arrete,
                "rnom":     recipient_nom,
                "sujet":    sujet,
                "content":  json.dumps(meta, ensure_ascii=False)[:65535],
                "flags":    json.dumps(result.warnings, ensure_ascii=False),
            },
        )
        db.commit()

        row = db.execute(
            sql_text("SELECT id FROM wbccgroup_document_genere WHERE document_key = :key"),
            {"key": document_key},
        ).fetchone()
        return int(row[0]) if row and row[0] is not None else None
    except Exception as exc:
        logger.warning("register_pack_document failed: %s", exc)
        db.rollback()
        return None


__all__ = ["build_pack_for_arrete", "PackResult", "PACKS_DIR", "PLAQUETTES_DIR"]
