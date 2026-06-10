from __future__ import annotations

import asyncio
import logging

from apscheduler.schedulers.background import BackgroundScheduler
from apscheduler.triggers.cron import CronTrigger

from app.core.settings import settings

logger = logging.getLogger("scheduler")

_scheduler: BackgroundScheduler | None = None


# ────────────────────────────────────────────────────────────────────
# JOB 1 — Phase 2 quotidien
# ────────────────────────────────────────────────────────────────────

def _run_phase2_today() -> None:
    from app.core.job_state import job_state
    from app.services.phase2_service import run_phase2

    if job_state.to_dict()["running"]:
        logger.warning("CRON: un job est déjà en cours, exécution ignorée.")
        return

    logger.info("CRON: lancement phase 2 (arrêtés du jour)")
    try:
        result = run_phase2(today_only=True)
        logger.info(
            f"CRON: phase 2 terminée — "
            f"{result.get('items_saved_or_updated', 0)} arrêtés, "
            f"{result.get('pdfs_downloaded', 0)} PDFs"
        )
    except Exception:
        logger.exception("CRON: erreur phase 2")


# ────────────────────────────────────────────────────────────────────
# JOB 2 — Followup loop (étape 16 CDC)
# ────────────────────────────────────────────────────────────────────

def _run_followup_loop() -> None:
    """
    Exécute la boucle followup (RELANCE / APPEL / ESCALADE / CLOSE_CASE).
    Wrapper synchrone pour APScheduler : ouvre sa propre session DB
    et appelle l'implémentation asyncio via asyncio.run().
    """
    from app.models.db import SessionLocal
    from app.services.followup_service import run_followup_loop

    dry = bool(getattr(settings, "followup_dry_run", False))
    logger.info("CRON: followup.loop dry_run=%s", dry)

    db = SessionLocal()
    try:
        result = asyncio.run(run_followup_loop(db_session=db, dry_run=dry))
        logger.info(
            "CRON: followup.loop terminé — scannés=%d relances=%d appels=%d "
            "escalades=%d clôtures=%d",
            result.dossiers_scanned, result.relances_created,
            result.appels_created, result.escalations, result.closures_proposed,
        )
    except Exception:
        logger.exception("CRON: erreur followup.loop")
    finally:
        try:
            db.close()
        except Exception:
            pass


# ────────────────────────────────────────────────────────────────────
# Helper — parse "8,14" → [8, 14]
# ────────────────────────────────────────────────────────────────────

def _parse_hours(spec: str, default: int = 8) -> str:
    """
    Convertit un CSV d'heures en expression CronTrigger `hour=`.
    Accepte déjà une expr cron (ex: "*/2", "0,12"). Retourne une string.
    """
    if not spec:
        return str(default)
    spec = str(spec).strip()
    # Nettoyage minimal : on tolère les virgules et espaces
    if "," in spec:
        try:
            hours = [int(h.strip()) for h in spec.split(",") if h.strip()]
            hours = [h for h in hours if 0 <= h <= 23]
            if hours:
                return ",".join(str(h) for h in hours)
        except ValueError:
            pass
    return spec


# ────────────────────────────────────────────────────────────────────
# Lifecycle
# ────────────────────────────────────────────────────────────────────

def start_scheduler() -> None:
    global _scheduler
    _scheduler = BackgroundScheduler(daemon=True)
    jobs_registered = 0

    # ── Phase 2 ────────────────────────────────────────────────────
    if getattr(settings, "phase2_scheduler_enabled", False):
        hours = _parse_hours(getattr(settings, "phase2_cron_hours", "3"), default=3)
        _scheduler.add_job(
            _run_phase2_today,
            CronTrigger(hour=hours, minute=0),
            id="phase2_daily",
            replace_existing=True,
            misfire_grace_time=3600,
        )
        logger.info("Scheduler: phase 2 programmée à %sh", hours)
        jobs_registered += 1
    else:
        logger.info("Scheduler: phase 2 désactivée (PHASE2_SCHEDULER_ENABLED=false)")

    # ── Followup loop ──────────────────────────────────────────────
    if getattr(settings, "followup_scheduler_enabled", False):
        hours = _parse_hours(getattr(settings, "followup_cron_hours", "8"), default=8)
        _scheduler.add_job(
            _run_followup_loop,
            CronTrigger(hour=hours, minute=15),
            id="followup_loop",
            replace_existing=True,
            misfire_grace_time=1800,
            max_instances=1,
            coalesce=True,
        )
        logger.info("Scheduler: followup.loop programmé à %sh15", hours)
        jobs_registered += 1
    else:
        logger.info("Scheduler: followup.loop désactivé (FOLLOWUP_SCHEDULER_ENABLED=false)")

    if jobs_registered == 0:
        logger.info("Scheduler: aucun job actif — non démarré")
        _scheduler = None
        return

    _scheduler.start()
    logger.info("Scheduler démarré (%d job(s) actif(s))", jobs_registered)


def stop_scheduler() -> None:
    global _scheduler
    if _scheduler:
        _scheduler.shutdown(wait=False)
        _scheduler = None
        logger.info("Scheduler arrêté")
