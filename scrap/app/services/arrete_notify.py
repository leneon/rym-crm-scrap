"""
Notifications après enregistrement d'un arrêté (Phase 2).

Appelle l'API PHP `public/json/crm/communication.php` :
  - ?action=send_mail
  - ?action=send_whatsapp_message

Configuration via `.env` / Settings (voir `app.core.settings`).
"""

from __future__ import annotations

import logging
from datetime import date, datetime
from typing import Any

import httpx

from app.core.settings import settings

logger = logging.getLogger("phase2")


def _format_date(d: Any) -> str:
    if d is None:
        return ""
    if isinstance(d, (date, datetime)):
        return d.isoformat() if isinstance(d, date) else d.date().isoformat()
    return str(d)


def _parse_csv_emails(raw: str) -> list[str]:
    out: list[str] = []
    for part in (raw or "").replace(";", ",").split(","):
        e = part.strip().lower()
        if e:
            out.append(e)
    return list(dict.fromkeys(out))


def _parse_csv_phones(raw: str) -> list[str]:
    out: list[str] = []
    for part in (raw or "").replace(";", ",").split(","):
        p = part.strip()
        if p:
            out.append(p)
    return list(dict.fromkeys(out))


def _build_mail_html(payload: dict[str, Any], commune: str | None) -> str:
    numero = payload.get("numeroArrete") or ""
    titre = payload.get("titreArrete") or ""
    typ = payload.get("typeArrete") or ""
    dept = payload.get("departementArrete") or ""
    com = commune or payload.get("communeArrete") or ""
    url = payload.get("urlSource") or ""
    d = _format_date(payload.get("dateArrete"))

    return f"""\
<p><strong>Nouvel arrêté enregistré</strong> (scraping Phase 2)</p>
<ul>
  <li><strong>Numéro / réf.</strong> {numero}</li>
  <li><strong>Titre</strong> {titre}</li>
  <li><strong>Type</strong> {typ}</li>
  <li><strong>Date</strong> {d}</li>
  <li><strong>Département</strong> {dept}</li>
  <li><strong>Commune</strong> {com}</li>
  <li><strong>Source</strong> <a href="{url}">{url}</a></li>
</ul>
"""


def notify_arrete_after_save(
    payload: dict[str, Any],
    *,
    was_new: bool,
    commune: str | None,
) -> None:
    """
    Envoie mail et WhatsApp (si configurés) via communication.php.
    """
    if not settings.arrete_notify_enabled:
        return
    if settings.arrete_notify_new_only and not was_new:
        return

    base = (settings.gestion_php_base_url or "").strip().rstrip("/")
    if not base:
        logger.warning("arrete_notify: gestion_php_base_url est vide — notifications désactivées.")
        return

    timeout = float(settings.arrete_notify_http_timeout_seconds or 15.0)
    expediteur = (settings.arrete_notify_mail_expediteur or "").strip()
    destinataires = _parse_csv_emails(settings.arrete_notify_mail_destinataires)
    copies = _parse_csv_emails(settings.arrete_notify_mail_copies)
    nom_boite = (settings.arrete_notify_mail_nom_boite or "Gestion arrêtés").strip()
    numero = str(payload.get("numeroArrete") or "")
    sujet = f"[Arrêté] {numero}"[:200]

    template = (settings.arrete_notify_whatsapp_template or "").strip()
    phones = _parse_csv_phones(settings.arrete_notify_whatsapp_phones)

    with httpx.Client(timeout=timeout) as client:
        if expediteur and destinataires:
            mail_url = f"{base}/public/json/crm/communication.php?action=send_mail"
            try:
                r = client.post(
                    mail_url,
                    json={
                        "expediteur": expediteur,
                        "nom_boite": nom_boite,
                        "destinataires": destinataires,
                        "copies": copies,
                        "sujet": sujet,
                        "corps": _build_mail_html(payload, commune),
                    },
                    headers={"Accept": "application/json"},
                )
                data = {}
                if r.content.strip() and r.headers.get("content-type", "").startswith("application/json"):
                    try:
                        data = r.json()
                    except Exception:
                        pass
                if r.status_code >= 400 or not data.get("success"):
                    logger.warning(
                        "arrete_notify mail: HTTP %s — %s",
                        r.status_code,
                        data.get("message") or r.text[:300],
                    )
                else:
                    logger.info("arrete_notify: mail envoyé pour arrêté %s", numero)
            except Exception:
                logger.exception("arrete_notify: échec envoi mail pour %s", numero)
        elif destinataires and not expediteur:
            logger.warning("arrete_notify: destinataires mail définis mais expediteur vide — mail ignoré.")

        if template and phones:
            wa_url = f"{base}/public/json/crm/communication.php?action=send_whatsapp_message"
            titre = str(payload.get("titreArrete") or "")[:180]
            typ = str(payload.get("typeArrete") or "")
            com = str(commune or payload.get("communeArrete") or "")
            url_src = str(payload.get("urlSource") or "")[:200]
            # Un seul corps de variable : le modèle WhatsApp doit avoir 1 placeholder (ex. {{1}}).
            summary = " — ".join(
                p
                for p in (
                    f"Réf. {numero}",
                    f"Type {typ}" if typ else "",
                    com,
                    titre if titre else "",
                    url_src if url_src else "",
                )
                if p
            )[:900]
            variables = [summary]
            try:
                r = client.post(
                    wa_url,
                    json={
                        "template_name": template,
                        "lang": settings.arrete_notify_whatsapp_lang,
                        "telephones": phones,
                        "variables": variables,
                    },
                    headers={"Accept": "application/json"},
                )
                data = {}
                if r.content.strip() and r.headers.get("content-type", "").startswith("application/json"):
                    try:
                        data = r.json()
                    except Exception:
                        pass
                if r.status_code >= 400 or not data.get("success"):
                    logger.warning(
                        "arrete_notify WhatsApp: HTTP %s — %s",
                        r.status_code,
                        data.get("message") or r.text[:300],
                    )
                else:
                    logger.info("arrete_notify: WhatsApp envoyé pour arrêté %s", numero)
            except Exception:
                logger.exception("arrete_notify: échec WhatsApp pour %s", numero)
