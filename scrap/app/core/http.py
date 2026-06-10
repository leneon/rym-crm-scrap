from __future__ import annotations

from dataclasses import dataclass

import httpx

from app.core.settings import settings
from app.core.utils import RateLimiter


@dataclass
class Http:
    client: httpx.Client
    limiter: RateLimiter


def make_http() -> Http:
    headers = {"User-Agent": settings.user_agent}
    client = httpx.Client(
        headers=headers,
        timeout=httpx.Timeout(settings.http_timeout_seconds),
        follow_redirects=True,
    )
    limiter = RateLimiter(rps=settings.http_rate_limit_rps)
    return Http(client=client, limiter=limiter)


