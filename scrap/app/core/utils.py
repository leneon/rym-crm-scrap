from __future__ import annotations

import hashlib
import json
import random
import re
import time
from dataclasses import dataclass
from datetime import datetime, timezone
from typing import Any
from urllib.parse import urlparse, urlunparse, urljoin


def utcnow_iso() -> str:
    return datetime.now(timezone.utc).replace(microsecond=0).isoformat().replace("+00:00", "Z")


def sha256_hex(s: str) -> str:
    return hashlib.sha256(s.encode("utf-8")).hexdigest()


def normalize_url(url: str) -> str:
    url = url.strip()
    parsed = urlparse(url)
    parsed = parsed._replace(fragment="")
    netloc = parsed.netloc
    if netloc.endswith(":80") and parsed.scheme == "http":
        netloc = netloc[:-3]
    if netloc.endswith(":443") and parsed.scheme == "https":
        netloc = netloc[:-4]
    parsed = parsed._replace(netloc=netloc)
    return urlunparse(parsed)


def url_origin(url: str) -> str:
    p = urlparse(url)
    return f"{p.scheme}://{p.netloc}"


def smart_urljoin(base_url: str, href: str) -> str:
    """
    urljoin avec correctifs spécifiques WebDelib/WebDelib+.

    Cas observé:
    - base_url = https://.../webdelibplus/jsp/...
    - href = /jsp/openfile.jsp?...   (donc urljoin => https://.../jsp/openfile.jsp => 404)
    La bonne URL est souvent sous /webdelibplus/jsp/...
    """
    href = (href or "").strip()
    if not href:
        return normalize_url(base_url)

    abs_url = normalize_url(urljoin(base_url, href))

    base_lower = base_url.lower()
    # Patch WebDelib+: si on est sous /webdelibplus et que le lien "retombe" à /jsp/...
    if "/webdelibplus" in base_lower:
        p = urlparse(abs_url)
        if p.path.startswith("/jsp/"):
            fixed = f"{url_origin(base_url)}/webdelibplus{p.path}"
            if p.query:
                fixed = f"{fixed}?{p.query}"
            return normalize_url(fixed)

    return abs_url


_WS_RE = re.compile(r"\s+")


def norm_text(s: str) -> str:
    return _WS_RE.sub(" ", (s or "").strip())


def write_json_atomic(path: str, obj: Any) -> None:
    tmp_path = f"{path}.tmp"
    with open(tmp_path, "w", encoding="utf-8") as f:
        json.dump(obj, f, ensure_ascii=False, indent=2, sort_keys=True)
        f.write("\n")
    import os

    os.replace(tmp_path, path)


@dataclass(frozen=True)
class RateLimiter:
    rps: float

    def sleep(self) -> None:
        if self.rps <= 0:
            return
        base = 1.0 / self.rps
        jitter = random.uniform(0, base * 0.2)
        time.sleep(base + jitter)


