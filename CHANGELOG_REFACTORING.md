# Refactoring CRM — Centralisation saveArrete

## Fichiers modifiés / créés

### Côté CRM (PHP)

| Fichier | Action | Description |
|---------|--------|-------------|
| `public/json/arrete/saveArrete.php` | **CRÉÉ** (656 lignes) | Endpoint central de persistance d'un arrêté complet |
| `public/json/arrete/saveArretesBatch.php` | **CRÉÉ** (143 lignes) | Endpoint batch — traite une liste d'arrêtés en lot |
| `public/json/arrete/arrete.php` | Modifié | Ancien bloc `saveArrete` commenté, redirige vers le nouvel endpoint |
| `public/.htaccess` | Modifié | Ajout `RewriteRule` pour transmettre le header `Authorization` à PHP |
| `app/models/ImmeubleGroup.php` | Modifié | `saveImmeuble()` retourne explicitement `idImmeuble`, génération `nomImmeubleSyndic` |
| `app/views/campagne_cb/listeArretes.php` | Modifié | Toolbar alignée à droite, boutons V2 sur une ligne, styles actions |
| `app/views/campagne_cb/listeImmeubles.php` | Modifié | Toolbar alignée à droite, actions sur une ligne, `min-width` colonne |
| `public/assets/css/scriptCampagne.css` | Modifié | CSS toolbar immeubles + actions horizontales |
| `db/create_normalize_adresse.sql` | **CRÉÉ** | Fonction MySQL `normalize_adresse()` pour déduplication adresses |

### Côté Scraper (Python / FastAPI)

| Fichier | Action | Description |
|---------|--------|-------------|
| `scrap/app/services/crm_save_arrete_service.py` | **CRÉÉ** (481 lignes) | Client Python du endpoint PHP saveArrete — buffer batch, gzip, base64 PDF |
| `scrap/app/services/phase2_service.py` | Modifié | Ajout extraction cadastre, lot, envoi payload CRM via buffer batch |
| `scrap/app/services/phase3_service.py` | Modifié | Extraction avancée contacts/companies depuis PDF texte |
| `scrap/app/services/ai_extraction_service.py` | Modifié | Amélioration extraction IA |

---

## Fonctions créées — `saveArrete.php` (PHP)

### `saveArrete(array $payload): array` — Ligne 108
Fonction principale orchestrant la sauvegarde complète d'un arrêté.
- Reçoit le payload JSON complet (arrêté, immeubles, contacts, companies, PDF)
- Gère l'upsert arrêté, immeubles, contacts, companies
- Crée toutes les liaisons (arrêté↔immeuble, contact↔immeuble, company↔immeuble, etc.)
- Attache le PDF (base64), crée le document et l'historique
- Retourne `{ok, was_new, numeroArrete, ids, counts}`

### `_upsertArrete(Database $db, array $arr): array` — Ligne 285
Insert ou update d'un arrêté dans `wbccgroup_arrete`.
- Vérifie l'existence via `numeroArrete`
- INSERT avec colonnes whitelistées si nouveau, UPDATE si existant
- Retourne `['id' => int, 'was_new' => bool]`

### `_upsertContactSafe(ContactGroup $model, array $contact, Database $db, int $idAuteur, string $auteur): ?int` — Ligne 340
Upsert sécurisé d'un contact avec déduplication.
- Cherche d'abord un contact existant via `_findExistingContact()`
- Ajoute les valeurs par défaut (`adresse`, `tel1`, `codePostal`, `ville`)
- Appelle `ContactGroup::saveContact()` avec le type (propriétaire, syndic, etc.)
- Retourne `idContact` ou `null` en cas d'erreur

### `_upsertCompanySafe(CompanyGroup $model, array $comp, int $idAuteur, string $auteur, Database $db): ?int` — Ligne 385
Upsert sécurisé d'une société avec déduplication.
- Cherche d'abord une société existante via `_findExistingCompany()`
- Génère un `numeroCompany` unique si nouvelle
- Appelle `CompanyGroup::saveCompany()` ou met à jour l'existante
- Retourne `idCompany` ou `null` en cas d'erreur

### `_buildPdfFilename(string $numeroArrete): string` — Ligne 431
Génère un nom de fichier unique et sûr pour le PDF.
- Nettoie le numéro d'arrêté (caractères spéciaux → `_`)
- Ajoute un `uniqid()` pour l'unicité
- Retourne le nom au format `NUMERO_uniqid.pdf`

### `_linkCompanyDocument(Database $db, int $idCompany, int $idDocument): void` — Ligne 441
Crée la liaison company ↔ document dans `wbccgroup_company_document`.
- Vérifie l'existence avant INSERT (évite les doublons)

### `_linkImmeubleDocument(Database $db, int $idImmeuble, int $idDocument): void` — Ligne 460
Crée la liaison immeuble ↔ document dans `wbccgroup_immeuble_document`.
- Vérifie l'existence avant INSERT (évite les doublons)

### `_linkArreteImmeuble(Database $db, int $idArrete, int $idImmeuble, float $confidence, string $sourceExcerpt, string $extractor): void` — Ligne 479
Crée la liaison arrêté ↔ immeuble dans `wbccgroup_arrete_immeuble`.
- Vérifie l'existence avant INSERT (évite les doublons)
- Stocke le score de confiance AI, un extrait source et le nom de l'extracteur

### `_findExistingContact(Database $db, array $c): ?int` — Ligne 505
Recherche un contact existant pour déduplication.
- Stratégie multi-critère : email → téléphone → nom+prénom+adresse normalisée
- Utilise la fonction MySQL `normalize_adresse()` pour la comparaison d'adresses
- Retourne `idContact` si trouvé, `null` sinon

### `_findExistingCompany(Database $db, array $comp): ?int` — Ligne 546
Recherche une société existante pour déduplication.
- Stratégie multi-critère : SIRET → nom normalisé+ville → téléphone
- Retourne `idCompany` si trouvé, `null` sinon

### `_prepareImmeubleData(array $imm): array` — Ligne 585
Prépare et normalise les données d'un immeuble avant sauvegarde.
- Extrait `departement` depuis le code postal
- Génère `nomImmeubleSyndic` si vide (format : "adresse – ville")
- Mappe les champs cadastraux (`section1`, `numeroParcelle1`, `referenceCadastrale1`)
- Mappe les champs lot, libellé bâtiment, commentaire

### `_attachPdfFromBase64(Database $db, array $pdf, string $numeroArrete, int $idAuteur, string $auteur): ?array` — Ligne 613
Décode et sauvegarde un PDF envoyé en base64 (multi-serveur).
- Décode le contenu base64
- Écrit le fichier dans `public/documents/crm/arretes/`
- Crée l'entrée document via `createDocumentGroup()` (urlDossier: `crm/arretes`)
- Retourne `['idDocument' => int, 'filename' => string]` ou `null`

---

## Fonctions créées — `crm_save_arrete_service.py` (Python)

### `get_shared_client() -> httpx.AsyncClient` — Ligne 47
Retourne un client HTTP persistant (pool de connexions réutilisé).

### `close_shared_client()` — Ligne 67
Ferme le client HTTP partagé (à appeler en fin de processus).

### `_encode_pdf_base64(pdf_path: str) -> str | None` — Ligne 108
Lit un PDF local et retourne son contenu encodé en base64 ASCII.
- Gestion d'erreur si fichier introuvable ou illisible

### `build_payload_from_phase2(arrete, immeubles, contacts, companies, pdf_info, meta) -> dict` — Ligne 118
Construit le payload JSON complet à partir des données extraites en Phase 2.
- Encode le PDF en base64 via `_encode_pdf_base64()` si présent
- Retourne un dict prêt à envoyer au CRM

### `build_payload_from_phase3(arrete_numero, ...) -> dict` — Ligne 152
Construit le payload JSON depuis les données extraites en Phase 3.

### `save_arrete_to_crm(payload: dict) -> SaveArreteResult` — Ligne 190
Envoi direct d'un seul arrêté au CRM (mode single).
- Compression gzip, authentification Bearer
- Parse la réponse JSON et retourne un `SaveArreteResult`

### `save_arretes_batch_to_crm(payloads: list[dict], ...) -> BatchResult` — Ligne 230
Envoi d'un lot d'arrêtés au CRM en un seul POST vers `saveArretesBatch.php`.
- Compression gzip, gestion des timeouts
- Parse les résultats individuels

### Classe `ArreteBatchBuffer` — Ligne 330
Buffer intelligent qui accumule les arrêtés et les envoie automatiquement.
- `__init__(batch_size, flush_timeout)` — Ligne 343
- `add(payload)` — Ligne 353 : ajoute un arrêté, flush si `batch_size` atteint
- `flush()` — Ligne 360 : flush immédiat de tout le buffer
- `_flush_locked()` — Ligne 365 : logique interne sous verrou asyncio
  - Les payloads AVEC PDF → envoi single (évite dépasser `post_max_size`)
  - Les payloads SANS PDF → envoi batch groupé
- `stats` — Ligne 401 : statistiques (sent, failed, skipped)

### `_prepare_body_and_headers(payload, api_key) -> tuple[bytes, dict]` — Ligne 413
Sérialise et compresse (gzip) le payload pour l'envoi HTTP.

### `_parse_single_result(data) -> SaveArreteResult` — Ligne 435
Parse la réponse JSON de `saveArrete.php` (mode single).

### `_parse_batch_item(item) -> SaveArreteResult` — Ligne 453
Parse un item du tableau `results` de `saveArretesBatch.php`.

### `_normalize_ids(value) -> list[int]` — Ligne 474
Normalise les IDs retournés par PHP (dict ou list → list).

---

## Fonctions créées/modifiées — `phase2_service.py` (Python)

### `_parse_cadastre(ref: str) -> tuple[str, str]` — Ligne 90
Décompose une référence cadastrale (`"AI 85"`, `"Section D Parcelle 146"`) en `(section, parcelle)`.

### `_build_entities_from_ai(ai_data, ...) -> ...` — Ligne 710
Construit les entités (immeubles, contacts, companies) depuis les données AI.
- Extraction des champs cadastre, lot, bâtiment, commentaire
- Construction du payload pour `build_payload_from_phase2()`

### `_reject_pdf(pdf_path, skip_path, logger)` — Ligne 444
Supprime un PDF non pertinent et pose un marqueur `.skip` pour éviter le re-téléchargement.

### `_process_pdf_link(link, ...)` — Ligne 458
Traitement complet d'un lien PDF : téléchargement, extraction texte, classification AI, construction payload CRM.

### `run_phase2(...)` — Ligne 975
Fonction principale Phase 2 — modifiée pour :
- Utiliser `ArreteBatchBuffer` pour l'envoi groupé
- Flush final en fin de run
- Déduplication PDF via SHA256 + `.skip`

---

## Fichier `saveArretesBatch.php` (143 lignes)

Script procédural (pas de fonctions nommées) :
- Authentification Bearer token (ligne 37-47)
- Décompression gzip (ligne 50-57)
- Validation payload `{arretes: [...]}` (ligne 60-81)
- Itération + appel `saveArrete()` pour chaque arrêté (ligne 89-125)
- Capture warnings PHP via `ob_start()`/`ob_get_clean()` (ligne 20, 129-132)
- Retour bilan `{ok, total, successful, failed, results}` (ligne 134-141)

---

## Fichier `db/create_normalize_adresse.sql`

### `normalize_adresse(ad TEXT) RETURNS TEXT` — Fonction MySQL
Normalise une adresse pour la comparaison/déduplication :
- Passage en minuscules
- Suppression des accents
- Standardisation des abréviations (rue, boulevard, avenue, etc.)
- Suppression des espaces multiples

---

## Modifications CSS / UI

| Fichier | Modification |
|---------|-------------|
| `public/assets/css/scriptCampagne.css` | `.immeuble-toolbar-actions` : `justify-content: flex-end !important`, `width: 100%` |
| `public/assets/css/scriptCampagne.css` | `.imm-list-actions` : `display: inline-flex`, `white-space: nowrap` |
| `public/assets/css/scriptCampagne.css` | `#tabledata th:nth-child(2), td:nth-child(2)` : `min-width: 170px` |
| `listeArretes.php` | Toolbar → `d-flex justify-content-end` (boutons à droite) |
| `listeArretes.php` | Actions → `.arrete-list-actions` (inline-flex, nowrap) |
| `listeArretes.php` | `<th>` Actions → `min-width: 120px` |
| `listeImmeubles.php` | `<th>` Actions → `min-width: 170px`, `white-space: nowrap` |

---

## Classes de données (Python)

| Classe | Fichier | Ligne | Description |
|--------|---------|-------|-------------|
| `SaveArreteResult` | `crm_save_arrete_service.py` | 80 | Résultat d'un envoi single (ok, was_new, ids, error) |
| `BatchResult` | `crm_save_arrete_service.py` | 94 | Résultat d'un envoi batch (ok, total, successful, failed, results) |
| `ArreteBatchBuffer` | `crm_save_arrete_service.py` | 330 | Buffer intelligent avec auto-flush |
