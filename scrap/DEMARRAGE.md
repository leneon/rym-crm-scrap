 Guide de démarrage rapide

1. Prérequis

- Python 3.11+ installé
- MySQL 8+ installé et démarré
- Tesseract OCR installé (optionnel, pour les PDFs scannés)

 2. Installation des dépendances
    BASH
    Se placer dans le dossier (scrap) 

 Créer l'environnement virtuel (si pas déjà fait)

```bash
python -m venv .venv
```

 Activer l'environnement virtuel

**Windows (PowerShell):**
```powershell
.venv\Scripts\Activate.ps1
```

**Windows (CMD):**
```cmd
.venv\Scripts\activate.bat
```

 Installer les dépendances
```bash
pip install -r requirements.txt
```

 3. Configuration

 Créer le fichier .env
Copier `config.example.env` vers `.env` et configurer :


 Éditer le fichier .env
Ouvrir `.env` et configurer au minimum :
==================EXEMPLE==============
```env
 MySQL - IMPORTANT: Configurer selon votre installation
MYSQL_DSN=mysql+mysqldb://root:VOTRE_MOT_DE_PASSE@127.0.0.1:3306/gestion_arrete?charset=utf8mb4

 Tesseract OCR (si installé)
TESSERACT_CMD=C:\Program Files\Tesseract-OCR\tesseract.exe
```

 4. Lancer l'API FastAPI

 Démarrer le serveur
```bash
uvicorn app.main:app --host 0.0.0.0 --port 3000
```

 Accéder à l'API
- **API**: http://localhost:3000

 5. Exécuter les phases (via CLI)

 Phase 1 : Trouver les portails WebDelib (toutes les communes seront lancer et ca prends du temps)
```bash
python -m app.cli phase1
```

 Phase 2 : Scraper les arrêtés
```bash
python -m app.cli phase2
```

 Phase 3 : Extraire immeubles et personnes
```bash
python -m app.cli phase3 --limit 200
```

 Phase 4 : Enrichir les contacts
```bash
python -m app.cli phase4
```

Avec options :
```bash
 Pour un immeuble spécifique
python -m app.cli phase4 --immeuble-id 123

 Pour une adresse spécifique
python -m app.cli phase4 --address "123 rue Example, 75001 Paris"

 Forcer l'écrasement des données existantes
python -m app.cli phase4 --force
```

 6. Exécuter les phases (via API) POSTMAN

 Phase 1
```bash
POST http://localhost:3000/phase1/run?limit=35000
```

 Phase 2
```bash
POST http://localhost:3000/phase2/run
```

 Phase 3
```bash
POST http://localhost:3000/phase3/run?limit=200
```

 Phase 4
```bash
POST http://localhost:3000/phase4/run
```

 7. Dépannage

 Erreur de connexion MySQL
- Vérifier que MySQL est démarré
- Vérifier les identifiants dans `.env`
- Vérifier que la base de données existe

 Erreur Tesseract
- Vérifier que Tesseract est installé
- Vérifier le chemin dans `TESSERACT_CMD` dans `.env`
- Ou laisser vide si vous n'avez pas besoin d'OCR

 Erreur d'import
- Vérifier que l'environnement virtuel est activé
- Réinstaller les dépendances : `pip install -r requirements.txt`

 8. Structure des données

Les données sont stockées dans :
- **JSON**: `data/webdelib_portails.json` (Phase 1)
- **PDFs**: `data/pdf/` (Phase 2)
- **MySQL**: Tables `wbcc_arrete`, `wbcc_immeuble`, `wbcc_contact`, etc.

