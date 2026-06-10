"""
document_push_service.py — Pousse un PDF d'arrêté vers le CRM PHP
==================================================================
Architecture multi-serveur :
  Scraper (Python/FastAPI) ──► CRM PHP (endpoint push_document.php)

Le scraper télécharge les PDFs localement pour traitement (OCR, extraction).
Après traitement, ce service envoie le PDF au CRM PHP qui :
  1. Stocke le fichier dans public/documents/crm/arretes/
  2. Crée l'enregistrement wbccgroup_document (urlDocument type crm/arretes/fichier.pdf)
  3. Crée les liaisons immeuble / contact / company
  4. Met à jour wbccgroup_arrete.pdfPath avec une URL HTTPS absolue vers ce CRM

Usage
-----
    from app.services.document_push_service import push_pdf_to_crm

    result = await push_pdf_to_crm(
        pdf_path      = "/abs/path/to/arrete.pdf",
        numero_arrete = "2024-001-PERIL",
        id_arrete     = 99,
        id_immeubles  = [12],
        id_contacts   = [7, 8],
        id_companies  = [],
    )
    if result.ok:
        print(result.url_web)   # → "documents/arretes/2024-001-PERIL_abc123.pdf"
"""

from __future__ import annotations

import json
import logging
import os
from dataclasses import dataclass, field
from pathlib import Path
from typing import Any

import httpx

from app.core.settings import settings

logger = logging.getLogger(__name__)

# Timeout généreux pour l'upload (gros PDF + latence réseau inter-serveurs)
_UPLOAD_TIMEOUT = 60.0


# ── Résultat ──────────────────────────────────────────────────────────────────

@dataclass
class PushResult:
    ok: bool
    id_document: int | None = None
    url_web: str | None = None        # chemin logique sous public/documents (ex: documents/crm/arretes/…)
    url_file: str | None = None       # nom de fichier seul
    url_pdf_public: str | None = None  # URL absolue HTTPS vers le PDF (inter-serveurs)
    numero_arrete: str | None = None
    error: str | None = None
    skipped: bool = False             # True si ignoré (CRM non configuré)


# ── Service principal ─────────────────────────────────────────────────────────

async def push_pdf_to_crm(
    pdf_path: str,
    numero_arrete: str,
    *,
    id_arrete: int | None = None,
    nom_document: str | None = None,
    date_arrete: str | None = None,
    id_immeubles: list[int] | None = None,
    id_contacts: list[int] | None = None,
    id_companies: list[int] | None = None,
    auteur: str = "scraper-v2",
    force: bool = False,
) -> PushResult:
    """
    Envoie un PDF au CRM PHP et enregistre le document dans les tables CRM.

    Parameters
    ----------
    pdf_path : str
        Chemin absolu ou relatif vers le fichier PDF (sur le serveur scraper).
    numero_arrete : str
        Clé métier de l'arrêté (idempotent — un même numéro ne génère pas deux
        entrées dans wbccgroup_document).
    id_arrete : int | None
        ID dans wbccgroup_arrete — si fourni, le CRM met à jour pdfPath.
    nom_document : str | None
        Nom lisible du document (affiché dans le CRM).
    date_arrete : str | None
        Date au format YYYY-MM-DD.
    id_immeubles : list[int]
        IDs des immeubles à lier au document.
    id_contacts : list[int]
        IDs des contacts à lier au document.
    id_companies : list[int]
        IDs des sociétés à lier au document.
    auteur : str
        Nom de l'auteur enregistré dans wbccgroup_document.
    force : bool
        Si True, pousse même si le fichier PDF est déjà sur le CRM.

    Returns
    -------
    PushResult
    """
    # ── 0. Vérification configuration ─────────────────────────────────────
    crm_base = (getattr(settings, "gestion_php_base_url", "") or "").rstrip("/")
    api_key  = getattr(settings, "scraper_api_key", "") or ""

    if not crm_base:
        logger.warning("push_pdf_to_crm: gestion_php_base_url non configuré — push ignoré")
        return PushResult(ok=True, skipped=True, numero_arrete=numero_arrete,
                          error="gestion_php_base_url non configuré")

    if not api_key:
        logger.warning("push_pdf_to_crm: scraper_api_key non configuré — push ignoré")
        return PushResult(ok=True, skipped=True, numero_arrete=numero_arrete,
                          error="scraper_api_key non configuré")

    # ── 1. Vérification fichier PDF ────────────────────────────────────────
    pdf_abs = Path(pdf_path).resolve()
    if not pdf_abs.is_file():
        logger.error("push_pdf_to_crm: PDF introuvable: %s", pdf_abs)
        return PushResult(ok=False, numero_arrete=numero_arrete,
                          error=f"PDF introuvable: {pdf_abs}")

    # ── 2. Construction de la requête multipart ────────────────────────────
    endpoint = f"{crm_base}/public/json/scraper/push_document.php"

    form_data: dict[str, Any] = {
        "numero_arrete": numero_arrete,
        "auteur":        auteur,
    }
    if id_arrete:
        form_data["id_arrete"] = str(id_arrete)
    if nom_document:
        form_data["nom_document"] = nom_document
    if date_arrete:
        form_data["date_arrete"] = date_arrete
    if id_immeubles:
        form_data["id_immeubles"] = json.dumps(id_immeubles)
    if id_contacts:
        form_data["id_contacts"] = json.dumps(id_contacts)
    if id_companies:
        form_data["id_companies"] = json.dumps(id_companies)

    headers = {"Authorization": f"Bearer {api_key}"}

    # ── 3. Envoi HTTP ──────────────────────────────────────────────────────
    try:
        async with httpx.AsyncClient(timeout=_UPLOAD_TIMEOUT) as client:
            with open(pdf_abs, "rb") as pdf_file:
                files = {"pdf_file": (pdf_abs.name, pdf_file, "application/pdf")}
                response = await client.post(
                    endpoint,
                    data=form_data,
                    files=files,
                    headers=headers,
                )

        # ── 4. Traitement réponse ──────────────────────────────────────────
        if response.status_code not in (200, 201):
            logger.error(
                "push_pdf_to_crm: HTTP %d pour arrete=%s — %s",
                response.status_code, numero_arrete, response.text[:300],
            )
            return PushResult(
                ok=False,
                numero_arrete=numero_arrete,
                error=f"HTTP {response.status_code}: {response.text[:200]}",
            )

        try:
            body = response.json()
        except Exception:
            logger.error("push_pdf_to_crm: réponse non-JSON: %s", response.text[:200])
            return PushResult(ok=False, numero_arrete=numero_arrete,
                              error="Réponse CRM non JSON")

        if not body.get("ok"):
            err = body.get("error", "Erreur inconnue")
            logger.error("push_pdf_to_crm: CRM refusé pour arrete=%s — %s", numero_arrete, err)
            return PushResult(ok=False, numero_arrete=numero_arrete, error=err)

        logger.info(
            "push_pdf_to_crm: OK arrete=%s id_document=%s url=%s",
            numero_arrete, body.get("id_document"), body.get("url_web"),
        )
        return PushResult(
            ok=True,
            id_document=body.get("id_document"),
            url_web=body.get("url_web"),
            url_file=body.get("url_file"),
            url_pdf_public=body.get("url_pdf_public"),
            numero_arrete=numero_arrete,
        )

    except httpx.TimeoutException:
        logger.error("push_pdf_to_crm: timeout après %.0fs pour arrete=%s", _UPLOAD_TIMEOUT, numero_arrete)
        return PushResult(ok=False, numero_arrete=numero_arrete,
                          error=f"Timeout ({_UPLOAD_TIMEOUT}s)")
    except httpx.RequestError as exc:
        logger.error("push_pdf_to_crm: erreur réseau pour arrete=%s — %s", numero_arrete, exc)
        return PushResult(ok=False, numero_arrete=numero_arrete, error=str(exc))
    except Exception as exc:
        logger.exception("push_pdf_to_crm: erreur inattendue pour arrete=%s", numero_arrete)
        return PushResult(ok=False, numero_arrete=numero_arrete, error=str(exc))


# ── Wrapper synchrone (pour phase3 si besoin en contexte sync) ───────────────

def push_pdf_to_crm_sync(
    pdf_path: str,
    numero_arrete: str,
    **kwargs: Any,
) -> PushResult:
    """
    Version synchrone de push_pdf_to_crm.
    Utilise httpx.Client directement (pas d'asyncio requis).
    """
    crm_base = (getattr(settings, "gestion_php_base_url", "") or "").rstrip("/")
    api_key  = getattr(settings, "scraper_api_key", "") or ""

    if not crm_base or not api_key:
        return PushResult(ok=True, skipped=True, numero_arrete=numero_arrete,
                          error="CRM non configuré")

    pdf_abs = Path(pdf_path).resolve()
    if not pdf_abs.is_file():
        return PushResult(ok=False, numero_arrete=numero_arrete,
                          error=f"PDF introuvable: {pdf_abs}")

    endpoint = f"{crm_base}/public/json/scraper/push_document.php"
    headers  = {"Authorization": f"Bearer {api_key}"}
    form_data: dict[str, Any] = {"numero_arrete": numero_arrete,
                                  "auteur": kwargs.get("auteur", "scraper-v2")}

    for key in ("id_arrete", "nom_document", "date_arrete"):
        val = kwargs.get(key)
        if val:
            form_data[key] = str(val)
    for key in ("id_immeubles", "id_contacts", "id_companies"):
        val = kwargs.get(key)
        if val:
            form_data[key] = json.dumps(val)

    try:
        with httpx.Client(timeout=_UPLOAD_TIMEOUT) as client:
            with open(pdf_abs, "rb") as pdf_file:
                files = {"pdf_file": (pdf_abs.name, pdf_file, "application/pdf")}
                response = client.post(endpoint, data=form_data, files=files, headers=headers)

        if response.status_code not in (200, 201):
            return PushResult(ok=False, numero_arrete=numero_arrete,
                              error=f"HTTP {response.status_code}")
        body = response.json()
        if not body.get("ok"):
            return PushResult(ok=False, numero_arrete=numero_arrete,
                              error=body.get("error", "Erreur inconnue"))
        return PushResult(
            ok=True,
            id_document=body.get("id_document"),
            url_web=body.get("url_web"),
            url_file=body.get("url_file"),
            url_pdf_public=body.get("url_pdf_public"),
            numero_arrete=numero_arrete,
        )
    except Exception as exc:
        logger.error("push_pdf_to_crm_sync: %s", exc)
        return PushResult(ok=False, numero_arrete=numero_arrete, error=str(exc))
