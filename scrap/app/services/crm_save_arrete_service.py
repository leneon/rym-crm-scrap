"""
crm_save_arrete_service.py — Client Python du endpoint PHP saveArrete
======================================================================
Centralise l'envoi du payload complet (arrêté + immeubles + contacts +
companies) vers le CRM PHP qui orchestre toute la persistance.

Optimisations performance :
  1. CLIENT HTTPX PERSISTANT (pool de connexions réutilisé)
     → évite le coût d'un nouveau handshake TCP/TLS à chaque appel
  2. BUFFER BATCH (envoi groupé de N arrêtés en un seul POST)
     → divise par N le nombre de round-trips HTTP
  3. Compression gzip optionnelle pour les gros payloads (texteIntegral)
"""

from __future__ import annotations

import asyncio
import base64
import gzip
import json
import logging
import os
import weakref
from dataclasses import dataclass, field
from typing import Any, Optional

import httpx

from app.core.settings import settings

logger = logging.getLogger(__name__)


# ── Constantes ────────────────────────────────────────────────────────────────

BATCH_SIZE_DEFAULT  = 25     # nombre d'arrêtés par appel batch
BATCH_FLUSH_TIMEOUT = 10.0   # secondes max avant flush forcé du buffer
GZIP_THRESHOLD      = 50_000 # bytes : compresse au-delà


# ══════════════════════════════════════════════════════════════════════════════
# CLIENT HTTPX PERSISTANT (singleton)
# ══════════════════════════════════════════════════════════════════════════════

_shared_clients_by_loop: "weakref.WeakKeyDictionary[asyncio.AbstractEventLoop, httpx.AsyncClient]" = weakref.WeakKeyDictionary()


def get_shared_client() -> httpx.AsyncClient:
    """
    Retourne un client httpx partagé (pool de connexions persistant).
    Le pool réutilise les connexions TCP entre les appels → gain ~30 ms
    par requête (handshake TLS évité).
    """
    loop = asyncio.get_running_loop()
    client = _shared_clients_by_loop.get(loop)

    if client is None or client.is_closed:
        client = httpx.AsyncClient(
            timeout=httpx.Timeout(120.0),
            limits=httpx.Limits(
                max_keepalive_connections=20,
                max_connections=50,
                keepalive_expiry=60.0,
            ),
            http2=False,  # WAMP/Apache souvent en HTTP/1.1
        )
        _shared_clients_by_loop[loop] = client

    return client


async def close_shared_client():
    """À appeler en fin de processus (lifespan FastAPI)."""
    loop = asyncio.get_running_loop()
    client = _shared_clients_by_loop.pop(loop, None)
    if client and not client.is_closed:
        await client.aclose()


async def _reset_current_loop_client() -> None:
    """Ferme et supprime le client attaché à la boucle courante."""
    loop = asyncio.get_running_loop()
    client = _shared_clients_by_loop.pop(loop, None)
    if client and not client.is_closed:
        await client.aclose()


# ══════════════════════════════════════════════════════════════════════════════
# RÉSULTAT
# ══════════════════════════════════════════════════════════════════════════════

@dataclass
class SaveArreteResult:
    ok:               bool = False
    id_arrete:        int | None = None
    id_immeubles:     list[int] = field(default_factory=list)
    id_contacts:      list[int] = field(default_factory=list)
    id_companies:     list[int] = field(default_factory=list)
    id_document:      int | None = None
    was_new:          bool = False
    numero_arrete:    str = ""
    error:            str | None = None
    skipped:          bool = False     # CRM non configuré


@dataclass
class BatchResult:
    ok:          bool = False
    total:       int = 0
    successful:  int = 0
    failed:      int = 0
    duration_ms: int = 0
    results:     list[SaveArreteResult] = field(default_factory=list)
    error:       str | None = None


# ══════════════════════════════════════════════════════════════════════════════
# CONSTRUCTION DE PAYLOAD
# ══════════════════════════════════════════════════════════════════════════════

def _encode_pdf_base64(pdf_path: str) -> str | None:
    """Lit un PDF et retourne son contenu encodé en base64."""
    try:
        with open(pdf_path, "rb") as f:
            return base64.b64encode(f.read()).decode("ascii")
    except (OSError, IOError) as exc:
        logger.warning("Impossible de lire le PDF %s : %s", pdf_path, exc)
        return None


def build_payload_from_phase2(
    arrete: dict,
    pdf_path: str | None = None,
    immeubles: list[dict] | None = None,
    contacts: list[dict] | None = None,
    companies: list[dict] | None = None,
    extractor: str = "phase2_v2",
    run_id: str = "",
    ai_confidence: int = 0,
) -> dict:
    """Construit le payload JSON envoyé au CRM PHP saveArrete."""
    pdf_block: dict[str, Any] = {}
    if pdf_path and os.path.isfile(pdf_path):
        b64 = _encode_pdf_base64(pdf_path)
        pdf_block = {
            "filename":       os.path.basename(pdf_path),
            "content_base64": b64,
        }

    return {
        "arrete":    arrete,
        "pdf":       pdf_block,
        "immeubles": immeubles or [],
        "contacts":  contacts  or [],
        "companies": companies or [],
        "meta": {
            "extractor":     extractor,
            "run_id":        run_id,
            "ai_confidence": ai_confidence,
            "scraped_at":    None,
        },
    }


def build_payload_from_phase3(
    arrete_numero: str,
    *,
    arrete_updates: dict | None = None,
    immeubles: list[dict] | None = None,
    contacts: list[dict] | None = None,
    companies: list[dict] | None = None,
    extractor: str = "phase3_v2",
    run_id: str = "",
) -> dict:
    """
    Construit un payload saveArrete depuis les entités extraites par Phase 3.
    Phase 3 travaille sur des arrêtés déjà existants (créés par Phase 2),
    donc le bloc arrete ne contient que le numéro + les champs à mettre à jour.
    """
    arrete_block = {"numeroArrete": arrete_numero}
    if arrete_updates:
        arrete_block.update(arrete_updates)

    return {
        "arrete":    arrete_block,
        "pdf":       {},
        "immeubles": immeubles or [],
        "contacts":  contacts  or [],
        "companies": companies or [],
        "meta": {
            "extractor":     extractor,
            "run_id":        run_id,
            "ai_confidence": 0,
            "scraped_at":    None,
        },
    }


# ══════════════════════════════════════════════════════════════════════════════
# APPEL UNITAIRE
# ══════════════════════════════════════════════════════════════════════════════

async def save_arrete_to_crm(payload: dict) -> SaveArreteResult:
    """
    Appel HTTP unitaire vers POST /json/arrete/saveArrete.php.
    Pour de gros volumes, utiliser save_arretes_batch_to_crm() à la place.
    """
    import time

    numero = payload.get("arrete", {}).get("numeroArrete", "?")
    nb_imm = len(payload.get("immeubles", []))
    nb_con = len(payload.get("contacts", []))
    nb_comp = len(payload.get("companies", []))
    has_pdf = bool(payload.get("pdf", {}).get("content_base64"))

    base_url = settings.gestion_php_base_url
    if not base_url:
        logger.warning(
            "[CRM][SINGLE] SKIP arrete=%s — CRM non configuré (gestion_php_base_url vide)",
            numero,
        )
        return SaveArreteResult(skipped=True, error="CRM non configuré")

    api_key = settings.scraper_api_key
    if not api_key:
        logger.error("[CRM][SINGLE] arrete=%s — SCRAPER_API_KEY non configuré", numero)
        return SaveArreteResult(ok=False, error="SCRAPER_API_KEY non configuré")

    url = base_url.rstrip("/") + "/public/json/arrete/saveArrete.php"
    body, headers = _prepare_body_and_headers(payload, api_key)

    logger.info(
        "[CRM][SINGLE] >>> POST %s | arrete=%s | immeubles=%d contacts=%d companies=%d pdf=%s | body=%d bytes %s",
        url, numero, nb_imm, nb_con, nb_comp, has_pdf,
        len(body), "(gzip)" if headers.get("Content-Encoding") == "gzip" else "",
    )

    t0 = time.perf_counter()
    try:
        client = get_shared_client()
        try:
            resp = await client.post(url, content=body, headers=headers)
        except RuntimeError as exc:
            if "Event loop is closed" not in str(exc):
                raise
            logger.warning(
                "[CRM][SINGLE] client loop fermé détecté pour arrete=%s, reset du client et retry",
                numero,
            )
            await _reset_current_loop_client()
            client = get_shared_client()
            resp = await client.post(url, content=body, headers=headers)
        elapsed_ms = int((time.perf_counter() - t0) * 1000)

        logger.info(
            "[CRM][SINGLE] <<< HTTP %d | arrete=%s | %d ms | response=%d bytes",
            resp.status_code, numero, elapsed_ms, len(resp.content),
        )

        if resp.status_code != 200:
            logger.error(
                "[CRM][SINGLE] ERREUR HTTP %d pour arrete=%s — body: %s",
                resp.status_code, numero, resp.text[:1000],
            )
            return SaveArreteResult(
                ok=False,
                error=f"HTTP {resp.status_code}: {resp.text[:500]}",
            )

        raw_text = resp.text.strip()
        logger.debug("[CRM][SINGLE] Raw response arrete=%s : %s", numero, raw_text[:2000])

        data = resp.json()
        result = _parse_single_result(data)

        if result.ok:
            logger.info(
                "[CRM][SINGLE] OK arrete=%s | id_arrete=%s was_new=%s | "
                "immeubles=%s contacts=%s companies=%s document=%s",
                numero, result.id_arrete, result.was_new,
                result.id_immeubles, result.id_contacts, result.id_companies, result.id_document,
            )
        else:
            logger.error(
                "[CRM][SINGLE] KO arrete=%s | erreur=%s | réponse JSON: %s",
                numero, result.error, json.dumps(data, ensure_ascii=False)[:1000],
            )

        return result

    except httpx.TimeoutException:
        elapsed_ms = int((time.perf_counter() - t0) * 1000)
        logger.error(
            "[CRM][SINGLE] TIMEOUT arrete=%s après %d ms | url=%s",
            numero, elapsed_ms, url,
        )
        return SaveArreteResult(ok=False, error="Timeout CRM saveArrete")
    except Exception as exc:
        elapsed_ms = int((time.perf_counter() - t0) * 1000)
        logger.exception(
            "[CRM][SINGLE] EXCEPTION arrete=%s après %d ms : %s",
            numero, elapsed_ms, exc,
        )
        return SaveArreteResult(ok=False, error=str(exc))


# ══════════════════════════════════════════════════════════════════════════════
# APPEL BATCH (N arrêtés en un seul POST)
# ══════════════════════════════════════════════════════════════════════════════

async def save_arretes_batch_to_crm(
    payloads: list[dict],
    *,
    chunk_size: int = BATCH_SIZE_DEFAULT,
) -> BatchResult:
    """
    Envoie une liste d'arrêtés au endpoint batch en chunks de chunk_size.
    Chaque chunk est un seul POST → divise par chunk_size le nombre
    de round-trips HTTP.

    Si len(payloads) > chunk_size, plusieurs POST séquentiels sont effectués
    (toujours sur le client httpx partagé pour réutiliser les connexions).
    """
    import time

    base_url = settings.gestion_php_base_url
    if not base_url:
        logger.warning("[CRM][BATCH] SKIP — CRM non configuré (gestion_php_base_url vide)")
        return BatchResult(skipped=False, error="CRM non configuré")

    api_key = settings.scraper_api_key
    if not api_key:
        logger.error("[CRM][BATCH] SCRAPER_API_KEY non configuré")
        return BatchResult(error="SCRAPER_API_KEY non configuré")

    if not payloads:
        logger.debug("[CRM][BATCH] Aucun payload à envoyer")
        return BatchResult(ok=True, total=0)

    numeros = [p.get("arrete", {}).get("numeroArrete", "?") for p in payloads]
    logger.info(
        "[CRM][BATCH] Démarrage envoi de %d arrêtés en chunks de %d | numeros=%s",
        len(payloads), chunk_size, numeros[:10],
    )

    url = base_url.rstrip("/") + "/public/json/arrete/saveArretesBatch.php"
    aggregated = BatchResult(ok=True, total=len(payloads))
    t0_total = time.perf_counter()

    chunks = [payloads[i:i + chunk_size] for i in range(0, len(payloads), chunk_size)]

    for chunk_idx, chunk in enumerate(chunks):
        chunk_numeros = [p.get("arrete", {}).get("numeroArrete", "?") for p in chunk]
        body_json = {"arretes": chunk}
        body, headers = _prepare_body_and_headers(body_json, api_key)

        logger.info(
            "[CRM][BATCH] >>> POST chunk %d/%d | %d arrêtés | body=%d bytes %s | numeros=%s",
            chunk_idx + 1, len(chunks), len(chunk), len(body),
            "(gzip)" if headers.get("Content-Encoding") == "gzip" else "",
            chunk_numeros,
        )

        t0_chunk = time.perf_counter()
        try:
            client = get_shared_client()
            try:
                resp = await client.post(url, content=body, headers=headers)
            except RuntimeError as exc:
                if "Event loop is closed" not in str(exc):
                    raise
                logger.warning(
                    "[CRM][BATCH] client loop fermé détecté chunk %d/%d, reset du client et retry",
                    chunk_idx + 1, len(chunks),
                )
                await _reset_current_loop_client()
                client = get_shared_client()
                resp = await client.post(url, content=body, headers=headers)
            elapsed_ms = int((time.perf_counter() - t0_chunk) * 1000)

            logger.info(
                "[CRM][BATCH] <<< HTTP %d | chunk %d/%d | %d ms | response=%d bytes",
                resp.status_code, chunk_idx + 1, len(chunks), elapsed_ms, len(resp.content),
            )

            if resp.status_code != 200:
                aggregated.failed += len(chunk)
                aggregated.ok = False
                aggregated.error = f"chunk {chunk_idx}: HTTP {resp.status_code}"
                logger.error(
                    "[CRM][BATCH] ERREUR HTTP %d chunk %d/%d | numeros=%s | body: %s",
                    resp.status_code, chunk_idx + 1, len(chunks), chunk_numeros, resp.text[:500],
                )
                continue

            raw_text = resp.text.strip()
            if not raw_text:
                aggregated.failed += len(chunk)
                aggregated.ok = False
                aggregated.error = f"chunk {chunk_idx}: empty response body (PHP crash?)"
                logger.error(
                    "[CRM][BATCH] REPONSE VIDE chunk %d/%d (PHP crash?) | "
                    "status=%d headers=%s | numeros=%s",
                    chunk_idx + 1, len(chunks), resp.status_code, dict(resp.headers), chunk_numeros,
                )
                continue

            logger.debug(
                "[CRM][BATCH] Raw response chunk %d/%d : %s",
                chunk_idx + 1, len(chunks), raw_text[:2000],
            )

            try:
                data = resp.json()
            except Exception as json_err:
                aggregated.failed += len(chunk)
                aggregated.ok = False
                aggregated.error = f"chunk {chunk_idx}: invalid JSON"
                logger.error(
                    "[CRM][BATCH] JSON INVALIDE chunk %d/%d : %s | raw (500 chars): %s",
                    chunk_idx + 1, len(chunks), json_err, raw_text[:500],
                )
                continue

            chunk_ok = int(data.get("successful", 0))
            chunk_ko = int(data.get("failed", 0))
            chunk_dur = int(data.get("duration_ms", 0))

            aggregated.successful += chunk_ok
            aggregated.failed     += chunk_ko
            aggregated.duration_ms += chunk_dur

            for r in data.get("results", []):
                parsed = _parse_batch_item(r)
                aggregated.results.append(parsed)
                if not parsed.ok:
                    logger.warning(
                        "[CRM][BATCH] KO item arrete=%s : %s",
                        parsed.numero_arrete, parsed.error,
                    )

            logger.info(
                "[CRM][BATCH] Chunk %d/%d résultat : %d OK, %d KO, %d ms PHP",
                chunk_idx + 1, len(chunks), chunk_ok, chunk_ko, chunk_dur,
            )

        except httpx.TimeoutException:
            elapsed_ms = int((time.perf_counter() - t0_chunk) * 1000)
            aggregated.failed += len(chunk)
            aggregated.ok = False
            aggregated.error = f"chunk {chunk_idx}: timeout"
            logger.error(
                "[CRM][BATCH] TIMEOUT chunk %d/%d après %d ms | numeros=%s",
                chunk_idx + 1, len(chunks), elapsed_ms, chunk_numeros,
            )
        except Exception as exc:
            elapsed_ms = int((time.perf_counter() - t0_chunk) * 1000)
            logger.exception(
                "[CRM][BATCH] EXCEPTION chunk %d/%d après %d ms : %s | numeros=%s",
                chunk_idx + 1, len(chunks), elapsed_ms, exc, chunk_numeros,
            )
            aggregated.failed += len(chunk)
            aggregated.ok = False
            aggregated.error = f"chunk {chunk_idx}: {exc}"

    if aggregated.failed > 0:
        aggregated.ok = False

    total_elapsed_ms = int((time.perf_counter() - t0_total) * 1000)
    logger.info(
        "[CRM][BATCH] TERMINÉ : %d/%d OK, %d KO | %d ms total Python, %d ms total PHP",
        aggregated.successful, aggregated.total, aggregated.failed,
        total_elapsed_ms, aggregated.duration_ms,
    )
    return aggregated


# ══════════════════════════════════════════════════════════════════════════════
# BUFFER BATCH (accumulation auto dans le scraper)
# ══════════════════════════════════════════════════════════════════════════════

class ArreteBatchBuffer:
    """
    Buffer thread-safe pour accumuler des payloads et flush en batch.

    Usage dans phase2_service :
        buf = ArreteBatchBuffer(batch_size=25, flush_timeout=10)
        for arrete in stream:
            await buf.add(payload)        # flush auto si full
        await buf.flush()                  # flush final avant return

    L'asyncio.Lock garantit qu'un seul flush concurrent ne tourne.
    """

    def __init__(self, batch_size: int = BATCH_SIZE_DEFAULT,
                 flush_timeout: float = BATCH_FLUSH_TIMEOUT):
        self.batch_size    = batch_size
        self.flush_timeout = flush_timeout
        self._buffer:      list[dict] = []
        self._lock         = asyncio.Lock()
        self._results:     list[SaveArreteResult] = []
        self._total_ok     = 0
        self._total_ko     = 0

    async def add(self, payload: dict) -> None:
        """Ajoute un arrêté au buffer. Flush automatique si batch_size atteint."""
        async with self._lock:
            self._buffer.append(payload)
            if len(self._buffer) >= self.batch_size:
                await self._flush_locked()

    async def flush(self) -> BatchResult:
        """Flush immédiat de tout le buffer restant. À appeler en fin de run."""
        async with self._lock:
            return await self._flush_locked()

    async def _flush_locked(self) -> BatchResult:
        """Doit être appelé sous le lock."""
        if not self._buffer:
            return BatchResult(ok=True)

        to_send = self._buffer[:]
        self._buffer.clear()

        with_pdf = [p for p in to_send if p.get("pdf", {}).get("content_base64")]
        without_pdf = [p for p in to_send if not p.get("pdf", {}).get("content_base64")]

        for single in with_pdf:
            r = await save_arrete_to_crm(single)
            self._results.append(r)
            if r.ok:
                self._total_ok += 1
            else:
                self._total_ko += 1
                logger.warning("Single PDF send KO for %s: %s",
                               single.get("arrete", {}).get("numeroArrete", "?"), r.error)

        if without_pdf:
            result = await save_arretes_batch_to_crm(without_pdf, chunk_size=self.batch_size)
            self._results.extend(result.results)
            self._total_ok += result.successful
            self._total_ko += result.failed
            return result

        return BatchResult(
            ok=self._total_ko == 0,
            total=len(with_pdf),
            successful=sum(1 for r in self._results[-len(with_pdf):] if r.ok),
            failed=sum(1 for r in self._results[-len(with_pdf):] if not r.ok),
        )

    @property
    def stats(self) -> dict:
        return {
            "total_ok": self._total_ok,
            "total_ko": self._total_ko,
            "buffered": len(self._buffer),
        }


# ══════════════════════════════════════════════════════════════════════════════
# HELPERS PRIVÉS
# ══════════════════════════════════════════════════════════════════════════════

def _prepare_body_and_headers(payload: dict, api_key: str) -> tuple[bytes, dict]:
    """
    Sérialise le payload en JSON. Compresse en gzip si > GZIP_THRESHOLD.
    Retourne (body_bytes, headers).
    """
    body_json = json.dumps(payload, ensure_ascii=False, default=str)
    body_bytes = body_json.encode("utf-8")

    headers = {
        "Authorization": f"Bearer {api_key}",
        "Content-Type":  "application/json; charset=utf-8",
        "Accept":        "application/json",
    }

    # Compression si payload volumineux (texteIntegral peut faire 100k+)
    if len(body_bytes) > GZIP_THRESHOLD:
        body_bytes = gzip.compress(body_bytes, compresslevel=6)
        headers["Content-Encoding"] = "gzip"

    return body_bytes, headers


def _parse_single_result(data: dict) -> SaveArreteResult:
    """Parse la réponse de saveArrete.php (mode single)."""
    if not data.get("ok"):
        return SaveArreteResult(ok=False, error=data.get("error", "Erreur CRM inconnue"))

    ids = data.get("ids", {})
    return SaveArreteResult(
        ok=True,
        id_arrete=ids.get("arrete"),
        id_immeubles=_normalize_ids(ids.get("immeubles")),
        id_contacts=_normalize_ids(ids.get("contacts")),
        id_companies=_normalize_ids(ids.get("companies")),
        id_document=ids.get("document"),
        was_new=bool(data.get("was_new")),
        numero_arrete=data.get("numeroArrete", ""),
    )


def _parse_batch_item(item: dict) -> SaveArreteResult:
    """Parse un item du tableau results de saveArretesBatch.php."""
    if not item.get("ok"):
        return SaveArreteResult(
            ok=False,
            numero_arrete=item.get("numeroArrete", ""),
            error=item.get("error", "Erreur"),
        )
    ids = item.get("ids", {})
    return SaveArreteResult(
        ok=True,
        id_arrete=ids.get("arrete"),
        id_immeubles=_normalize_ids(ids.get("immeubles")),
        id_contacts=_normalize_ids(ids.get("contacts")),
        id_companies=_normalize_ids(ids.get("companies")),
        id_document=ids.get("document"),
        was_new=bool(item.get("was_new")),
        numero_arrete=item.get("numeroArrete", ""),
    )


def _normalize_ids(value) -> list[int]:
    """Le PHP retourne tantôt dict {idx: id}, tantôt list[id]. Normalise."""
    if isinstance(value, dict):
        return [int(v) for v in value.values() if v]
    if isinstance(value, list):
        return [int(v) for v in value if v]
    return []
