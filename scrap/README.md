## WebDelib scraper (3 phases) — FastAPI + MySQL + PDFs + OCR

### Objectif
- **Phase 1**: trouver des portails **WebDelib/WebDelib+ accessibles** (HTTP OK) pour des communes FR (source **data.gouv**) et écrire un JSON persistant.
- **Phase 2**: lire ce JSON, scraper uniquement les **arrêtés** ciblés, **télécharger les PDFs**, **extraire le texte** (OCR si scanné), et sauvegarder en **MySQL** (idempotent, sans doublons).
- **Phase 3**: à partir de `arretes.pdf_text`, extraire et lier **immeubles/adresses** + **personnes/organisations** (occupant, locataire, propriétaire, syndic, gestionnaire), avec **source** + **confiance**.

### Prérequis système (Windows)
- Python 3.11+ recommandé
- MySQL 8+
- **Tesseract OCR** installé (pour PDFs scannés)
  - Définir `TESSERACT_CMD` si non dans le PATH (ex: `C:\\Program Files\\Tesseract-OCR\\tesseract.exe`)

### Installation
```bash
python -m venv .venv
.venv\Scripts\activate
pip install -r requirements.txt
```

### Configuration
Créer un fichier `.env` (non versionné) en copiant `config.example.env` → `.env`, puis renseigner au minimum `MYSQL_DSN`.

Source communes utilisée (Phase 1) : API officielle GEO `COMMUNES_API_URL`.

### Lancer l’API
```bash
uvicorn app.main:app --host 0.0.0.0 --port 8000
```

### Exécuter Phase 1 (JSON dans `data/`)
```bash
python -m app.cli phase1
```

### Exécuter Phase 2 (MySQL + PDFs + texte/OCR)
```bash
python -m app.cli phase2
```

### Exécuter Phase 3 (Extraction immeubles & personnes)
```bash
python -m app.cli phase3 --limit 200
```

API:

- `POST /phase3/run?limit=200`

### Notes importantes
- **Phase 1**: “portail actif” = **accessible** (HTTP 200/3xx→200). On ne fait **pas** de validation “indice fort”.
- **Zéro dérive** en Phase 2: scraping **strictement** limité au domaine du portail (liens internes uniquement).
- **Idempotence**: SHA-256 pour `portal_id` (Phase 1) et `document_id` (Phase 2), + contraintes uniques en base.

### Gouvernance / conformité (Phase 3 → Phase 4)
- **Ne jamais inventer**: si non détecté dans le texte, ne pas créer.
- **Toujours stocker la source**: `source_excerpt` + métadonnées d’extraction.
- **Toujours stocker une confiance**: `confidence` (heuristique).
- **Séparer** donnée extraite (Phase 3) et donnée enrichie (Phase 4).

