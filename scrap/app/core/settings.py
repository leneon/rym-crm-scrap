from __future__ import annotations

from pathlib import Path

from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
    model_config = SettingsConfigDict(
        env_file=".env",
        env_file_encoding="utf-8",
        extra="ignore",
    )

    app_env: str = "dev"

    # Communes source (official GEO API)
    # Example: https://geo.api.gouv.fr/communes?fields=nom,code,codesPostaux
    communes_api_url: str = "https://geo.api.gouv.fr/communes?fields=nom,code,codesPostaux&codeRegion=11"

    # Phase 1
    phase1_limit_communes: int = 35000
    phase1_json_path: str = "data/webdelib_portails.json"
    phase1_concurrency: int = 25
    phase1_enable_ddg: bool = True
    phase1_ddg_concurrency: int = 2

    # HTTP
    http_timeout_seconds: float = 20.0
    http_rate_limit_rps: float = 1.0
    user_agent: str = "webdelib-scraper/1.0"

    # Phase 2
    pdf_dir: str = "data/pdf"
    max_crawl_pages: int = 200
    max_crawl_depth: int = 3
    # Nombre de mois en arrière à scraper (0 = mois en cours uniquement, 1 = mois en cours + mois précédent, etc.)
    phase2_months_back: int = 0
    # Types d'arrêtés à conserver (liste CSV). Permet de filtrer les arrêtés RH/affectation/etc.
    phase2_allowed_types: str = (
        "PERIL_IMMINENT,PERIL_ORDINAIRE,INSALUBRITE,MISE_EN_SECURITE,"
        "INTERDICTION_OCCUPER,EVACUATION,MISE_EN_DEMEURE,FERMETURE_ADMIN"
    )
    # Si true, déclenche Phase 3 (extraction immeubles/personnes) pendant Phase 2, après sauvegarde de l'arrêté.
    phase2_run_phase3: bool = True

    # Notifications après enregistrement d'un arrêté (API PHP communication.php)
    # Définir dans .env : gestion_php_base_url + arrete_notify_enabled=true + destinataires / template WA
    gestion_php_base_url: str = ""
    arrete_notify_enabled: bool = False
    # True = notifier seulement à la première insertion (évite le spam si le même arrêté est mis à jour).
    arrete_notify_new_only: bool = True
    arrete_notify_mail_expediteur: str = ""
    arrete_notify_mail_nom_boite: str = "Gestion arrêtés"
    # Liste séparée par virgules ou point-virgule
    arrete_notify_mail_destinataires: str = ""
    arrete_notify_mail_copies: str = ""
    arrete_notify_whatsapp_template: str = ""
    arrete_notify_whatsapp_phones: str = ""
    arrete_notify_whatsapp_lang: str = "fr"
    arrete_notify_http_timeout_seconds: float = 20.0

    # OCR
    tesseract_cmd: str | None = None
    ocr_lang: str = "fra"
    ocr_text_threshold: int = 200

    # MySQL
    mysql_dsn: str = "mysql+mysqldb://root@127.0.0.1:3306/gestion_arrete?charset=utf8mb4"

    # Tables "WBCC" (CRM) existantes
    wbcc_etat_immeuble: int = 1
    wbcc_etat_contact: int = 1
    # Historique (optionnel). `idUtilisateurF` est NOT NULL → requis si on veut écrire dans wbccgroup_history.
    wbcc_history_user_id: int | None = None
    wbcc_history_nom_complet: str = "webdelib-scraper"
    wbcc_history_action_immeuble: str = "ARRETE_IMMEUBLE"
    wbcc_history_action_contact: str = "ARRETE_CONTACT"
    wbcc_history_action_phase4_immeuble: str = "PHASE4_IMMEUBLE"
    wbcc_history_action_phase4_contact: str = "PHASE4_CONTACT"

    # Phase 4
    phase4_json_path: str = "data/phase4_contacts.json"
    phase4_enable_seloger: bool = True
    phase4_enable_annuaires: bool = True
    phase4_enable_generic_search: bool = True
    # Search engine used by Phase 4 (SeLoger / annuaires / generic search)
    # Options:
    # - "ddg_html": use https://html.duckduckgo.com/html/ (recommended, uses our httpx client + timeouts)
    # - "ddgs": use duckduckgo_search (can be flaky/blocked in some networks)
    # - "ddgs_then_html": try ddgs, then html fallback
    # - "html_then_ddgs": try html, then ddgs fallback
    # - "none": disable web search entirely (Phase 4 will rely on SIRENE fallback only)
    phase4_search_backend: str = "ddg_html"
    phase4_search_timeout_seconds: float = 8.0
    # If DDG is unreachable (timeouts), temporarily disable further DDG calls during the same run.
    phase4_search_disable_ttl_seconds: float = 300.0
    # Retries for the DDGS backend (duckduckgo_search). Keep low to avoid stalling.
    phase4_ddgs_max_attempts: int = 2
    # Auto-run Phase 4 when Phase 3 finds an immeuble
    phase4_auto_from_phase3: bool = True
    # If true, auto-run only when Phase 3 created a NEW immeuble row (avoids re-scraping)
    phase4_auto_only_on_new_immeuble: bool = True

    # BAN (api-adresse.data.gouv.fr) - optional enrichment for INSEE + lat/lon
    ban_api_url: str = "https://api-adresse.data.gouv.fr/search/"
    phase4_enrich_immeuble_with_ban: bool = True
    ban_min_score: float = 0.85

    # SIRENE (entreprise.data.gouv.fr) - fallback companies at address
    sirene_api_url: str = "https://entreprise.data.gouv.fr/api/sirene/v3/etablissements"
    phase4_enable_sirene_fallback: bool = True

    # Sources supplémentaires pour Phase 4
    phase4_enable_infogreffe: bool = True  # Infogreffe (dirigeants)
    phase4_enable_registre_syndics: bool = True  # Registre des syndics
    phase4_enable_google_business: bool = True  # Google Business
    phase4_enable_annonces_legales: bool = True  # Annonces légales
    phase4_enable_sirene_detailed: bool = True  # SIRENE détaillé (SIRET, dirigeants via data.gouv.fr)

    # URL publique du site CRM (sans slash final), ex: https://gestion.exemple.fr
    # Sert à : liens PDF absolus, proxy geoApi.php (évite JSON locaux redondants).
    gestion_php_public_base_url: str = ""
    # Mode strict: n'autorise plus de fallback DB locale côté scraper (Phase 2+).
    crm_api_only: bool = True

    # ── API Scraper → CRM PHP (push_document.php) ─────────────────────────────
    # Clé secrète Bearer partagée avec le CRM PHP.
    # Définir dans .env : SCRAPER_API_KEY=<même valeur que config.php>
    scraper_api_key: str | None = None

    # IA / LLM (extraction intelligente des arrêtés)
    # Clé API OpenAI (à définir dans .env : OPENAI_API_KEY=sk-...)
    openai_api_key: str | None = None

    # Pappers API (enrichissement entreprises - optionnel)
    pappers_api_key: str | None = None

    # SerpAPI (optionnel - bypass anti-bot PagesJaunes/Google Business)
    # Obtenez une clé gratuite (100 req/mois) sur https://serpapi.com/
    # Ajoutez dans .env : SERPAPI_KEY=votre_cle
    serpapi_key: str | None = None

    # ── V2 Pipeline — Pack envoi PDF (doc.pack) ──────────────────────────────
    # Emplacement des packs générés (PDF fusionnés courrier + plaquettes + arrêté)
    packs_dir: str = ""                # défaut: scrap/storage/packs
    # Emplacement des plaquettes statiques (plaquette A + plaquettes filiales)
    plaquettes_dir: str = ""           # défaut: scrap/storage/plaquettes
    # Nom du fichier plaquette A (présentation RYM HOLDING, toujours incluse)
    plaquette_a_file: str = "plaquette_rym_holding.pdf"

    # ── V2 Pipeline — Followup scheduler (followup.loop) ─────────────────────
    # Active le cron followup (création de RELANCE / APPEL / ESCALADE / CLOSE_CASE)
    followup_scheduler_enabled: bool = False
    # Heures cron (CSV ou expr APScheduler). Exemple: "8,14" = 8h et 14h.
    followup_cron_hours: str = "8"
    # Dry-run : le scheduler scan les dossiers mais n'insère pas les tâches.
    followup_dry_run: bool = False

    # Scheduler phase 2 (historique — rendu explicite ici)
    phase2_scheduler_enabled: bool = False
    phase2_cron_hours: str = "3"

    def ensure_dirs(self) -> None:
        Path("data").mkdir(parents=True, exist_ok=True)
        Path(self.pdf_dir).mkdir(parents=True, exist_ok=True)


settings = Settings()


