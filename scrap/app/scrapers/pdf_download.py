from __future__ import annotations

import hashlib
import os
import re
from dataclasses import dataclass
from pathlib import Path
from urllib.parse import parse_qs, urlencode, urlparse, urlunparse, urljoin

import httpx

from app.core.http import Http
from app.core.utils import normalize_url
from app.scrapers.portal_rules import same_origin


@dataclass
class PdfDownloadResult:
    ok: bool
    local_path: str | None
    sha256: str | None
    status_code: int | None
    reason: str | None


def download_pdf(
    http: Http,
    portal_url: str,
    pdf_url: str,
    dest_path: str,
    allow_non_pdf_extension: bool = False,
    referer_url: str | None = None,
) -> PdfDownloadResult:
    # Normaliser + encoder (les href HTML contiennent souvent des espaces/accents non-encodés)
    pdf_url = normalize_url(pdf_url)

    # WebDelib+: openfile.jsp accepte généralement ?pdf=... seul.
    # Les autres paramètres (name/datePub/...) contiennent parfois des caractères non encodés
    # (espaces, accents, slash) et peuvent faire renvoyer une page HTML au lieu du PDF.
    parsed = urlparse(pdf_url)
    if parsed.path.lower().endswith("/openfile.jsp"):
        qs = parse_qs(parsed.query, keep_blank_values=True)
        if "pdf" in qs and qs["pdf"]:
            keep: dict[str, list[str]] = {"pdf": [qs["pdf"][0]]}
            # show=1 est optionnel, mais on le conserve si présent
            if "show" in qs and qs["show"]:
                keep["show"] = [qs["show"][0]]
            new_query = urlencode(keep, doseq=True)
            pdf_url = urlunparse((parsed.scheme, parsed.netloc, parsed.path, parsed.params, new_query, parsed.fragment))

    pdf_url = str(httpx.URL(pdf_url))
    if not same_origin(portal_url, pdf_url):
        return PdfDownloadResult(False, None, None, None, "external_pdf_url")

    http.limiter.sleep()
    try:
        headers = {}
        if referer_url:
            headers["Referer"] = referer_url
        resp = http.client.get(pdf_url, headers=headers or None)
    except Exception as e:
        return PdfDownloadResult(False, None, None, None, f"http_error:{type(e).__name__}")

    if resp.status_code != 200:
        return PdfDownloadResult(False, None, None, resp.status_code, "http_non_200")

    ctype = resp.headers.get("content-type") or ""
    ctype_lower = ctype.lower()

    # WebDelib+ : openfile.jsp renvoie parfois une page HTML avec un iframe vers showFile.jsp?pdf=...
    # Dans ce cas, on suit automatiquement l'iframe.
    if "text/html" in ctype_lower:
        html = resp.text or ""
        m = re.search(r'src="([^"]*showFile\.jsp\?[^"]*pdf=[^"]+)"', html, flags=re.IGNORECASE)
        follow_candidates: list[str] = []
        if m:
            iframe_src = m.group(1)
            follow_candidates.append(normalize_url(urljoin(pdf_url, iframe_src)))

        # Fallback: certains portails renvoient une page HTML sans iframe explicite.
        # Dans ce cas, showFile.jsp est généralement accessible avec la même query ?pdf=...
        parsed_open = urlparse(pdf_url)
        qs_open = parse_qs(parsed_open.query, keep_blank_values=True)
        if "pdf" in qs_open and qs_open["pdf"]:
            keep = {"pdf": [qs_open["pdf"][0]]}
            if "show" in qs_open and qs_open["show"]:
                keep["show"] = [qs_open["show"][0]]
            q = urlencode(keep, doseq=True)
            show_path = parsed_open.path.replace("openfile.jsp", "showFile.jsp")
            follow_candidates.append(
                normalize_url(
                    urlunparse(
                        (parsed_open.scheme, parsed_open.netloc, show_path, parsed_open.params, q, parsed_open.fragment)
                    )
                )
            )

        for follow_url in follow_candidates:
            http.limiter.sleep()
            try:
                resp = http.client.get(follow_url, headers=headers or None)
            except Exception:
                continue
            if resp.status_code == 200:
                ctype = resp.headers.get("content-type") or ""
                ctype_lower = ctype.lower()
                break

    # 1) Vérif "rapide" via content-type / extension (après éventuel follow)
    if "pdf" not in ctype_lower and not (allow_non_pdf_extension or pdf_url.lower().endswith(".pdf")):
        return PdfDownloadResult(False, None, None, resp.status_code, "not_pdf")

    # 2) Vérif robuste : signature PDF (%PDF) pour éviter d'écrire du HTML/erreur en .pdf
    head = (resp.content[:1024] or b"").lstrip()
    # Certains serveurs ajoutent quelques octets avant l'en-tête; on accepte si %PDF est très tôt.
    if not (head.startswith(b"%PDF") or (b"%PDF" in head[:64])):
        return PdfDownloadResult(False, None, None, resp.status_code, "not_pdf_signature")

    Path(os.path.dirname(dest_path)).mkdir(parents=True, exist_ok=True)
    h = hashlib.sha256()
    with open(dest_path, "wb") as f:
        f.write(resp.content)
        h.update(resp.content)
    return PdfDownloadResult(True, dest_path, h.hexdigest(), resp.status_code, None)


