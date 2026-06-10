from __future__ import annotations

from urllib.parse import urlparse


def is_webdelib_url(url: str) -> bool:
    """
    Vérifie qu'une URL pointe vers un vrai portail WebDelib/WebDelib+.
    Rejette les pages de communes classiques (commune.fr/arretes, etc.).
    """
    p = urlparse(url)
    hay = f"{p.netloc}{p.path}".lower()
    if "webdelib" in hay:
        return True
    # Domaines dédiés actes.* (souvent WebDelib derrière)
    if p.netloc.lower().startswith("actes."):
        return True
    return False


def same_origin(url_a: str, url_b: str) -> bool:
    pa = urlparse(url_a)
    pb = urlparse(url_b)
    return (pa.scheme, pa.netloc) == (pb.scheme, pb.netloc)
