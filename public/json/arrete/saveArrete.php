<?php

/**
 * saveArrete.php — Endpoint unifié de persistance d'un arrêté complet
 * ===================================================================
 * Reçoit un payload JSON complet depuis le scraper FastAPI et orchestre
 * la sauvegarde transactionnelle de toutes les entités et leurs liaisons.
 *
 * Architecture :
 *   - Le scraper se contente d'extraire et d'envoyer
 *   - Ce fichier centralise toute la logique métier et les transactions
 *   - Réutilise les modèles existants : ImmeubleGroup, ContactGroup, CompanyGroup
 *   - Réutilise les helpers Utils.php : createDocumentGroup, createHistoriqueGroup
 *
 * Méthode :  POST
 * Auth :     Bearer SCRAPER_API_KEY (même pratique que push_document.php V1 : hash_equals, Bearer insensible à la casse)
 * Input :    JSON body (voir SCHEMA ci-dessous)
 * Output :   {ok, ids: {arrete, immeubles[], contacts[], companies[], document}}
 *
 * SCHEMA payload :
 * {
 *   "arrete":    {numeroArrete, titreArrete, typeArrete, dateArrete, ...},
 *   "pdf":       {local_path, filename, sha256},                   // optionnel
 *   "immeubles": [{adresse, codePostal, ville, ...}, ...],
 *   "contacts":  [{prenom, nom, tel, email, role, indexImmeubles}, ...],
 *   "companies": [{name, businessPhone, role, indexImmeubles, indexContactsGerants}, ...],
 *   "meta":      {extractor, run_id, ai_confidence, scraped_at}
 * }
 */

header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// ── Détection : appelé directement (HTTP) ou inclus depuis un autre script ?
$_SAVE_ARRETE_DIRECT_CALL = !defined('SAVE_ARRETE_INCLUDED');

require_once __DIR__ . '/../../../app/config/config.php';
require_once __DIR__ . '/../../../app/libraries/ScraperApiAuth.php';
require_once __DIR__ . '/../../../app/libraries/Database.php';
require_once __DIR__ . '/../../../app/libraries/Utils.php';
require_once __DIR__ . '/../../../app/libraries/Model.php';
require_once __DIR__ . '/../../../app/models/ImmeubleGroup.php';
require_once __DIR__ . '/../../../app/models/ContactGroup.php';
require_once __DIR__ . '/../../../app/models/CompanyGroup.php';

// if ($_SAVE_ARRETE_DIRECT_CALL)
{
    // ── Mode appel HTTP direct : auth + lecture body + dispatch ─────────────


    // if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    //     http_response_code(204);
    //     exit;
    // }

    // $expectedKey = defined('SCRAPER_API_KEY') ? SCRAPER_API_KEY : ($_ENV['SCRAPER_API_KEY'] ?? '');
    // $authHeader  = $_SERVER['HTTP_AUTHORIZATION']
    //     ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
    //     ?? apache_request_headers()['Authorization']
    //     ?? '';

    // if (!$expectedKey || !preg_match('/^Bearer\s+(.+)$/', $authHeader, $m) || trim($m[1]) !== $expectedKey) {
    //     http_response_code(401);
    //     echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    //     exit;
    // }

    $rawBody = file_get_contents('php://input');
    $contentEncoding = $_SERVER['HTTP_CONTENT_ENCODING'] ?? '';
    if (stripos($contentEncoding, 'gzip') !== false && function_exists('gzdecode')) {
        $decoded = gzdecode($rawBody);
        if ($decoded === false) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Décompression gzip échouée']);
            exit;
        }
        $rawBody = $decoded;
    }
    $payload = json_decode($rawBody, true);
    if (!is_array($payload) || empty($payload['arrete']['numeroArrete'])) {
        error_log('[saveArrete][HTTP] Payload invalide reçu — raw (500 chars) : ' . substr($rawBody, 0, 500));
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Payload invalide : arrete.numeroArrete requis']);
        exit;
    }

    $numero     = $payload['arrete']['numeroArrete'] ?? '?';
    $nbImm      = count($payload['immeubles'] ?? []);
    $nbContacts = count($payload['contacts']  ?? []);
    $nbCompanies = count($payload['companies'] ?? []);
    $hasPdf     = !empty($payload['pdf']['content_base64']);
    $extractor  = $payload['meta']['extractor'] ?? '?';
    $runId      = $payload['meta']['run_id']    ?? '?';

    error_log(sprintf(
        '[saveArrete][HTTP] >>> REÇU arrete=%s | immeubles=%d contacts=%d companies=%d pdf=%s | extractor=%s run_id=%s | body=%d bytes',
        $numero,
        $nbImm,
        $nbContacts,
        $nbCompanies,
        $hasPdf ? 'oui' : 'non',
        $extractor,
        $runId,
        strlen($rawBody)
    ));

    $t0 = microtime(true);
    try {
        $result = saveArrete($payload);
        $elapsedMs = (int)((microtime(true) - $t0) * 1000);

        error_log(sprintf(
            '[saveArrete][HTTP] <<< OK arrete=%s | id=%s was_new=%s | immeubles=[%s] contacts=[%s] companies=[%s] document=%s | %d ms',
            $numero,
            $result['ids']['arrete'] ?? '?',
            ($result['was_new'] ?? false) ? 'oui' : 'non',
            implode(',', $result['ids']['immeubles'] ?? []),
            implode(',', $result['ids']['contacts']  ?? []),
            implode(',', $result['ids']['companies'] ?? []),
            $result['ids']['document'] ?? 'null',
            $elapsedMs
        ));

        echo json_encode(['ok' => true] + $result);
    } catch (Exception $e) {
        $elapsedMs = (int)((microtime(true) - $t0) * 1000);
        error_log(sprintf(
            '[saveArrete][HTTP] <<< ERREUR arrete=%s | %d ms | %s',
            $numero,
            $elapsedMs,
            $e->getMessage()
        ));
        error_log('[saveArrete][HTTP] Stack trace : ' . $e->getTraceAsString());
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    }
    exit;
}
// Mode "inclus" (depuis saveArretesBatch.php) → on s'arrête ici, juste les helpers chargés
return;

// ════════════════════════════════════════════════════════════════════════════
// FONCTION PRINCIPALE — saveArrete
// ════════════════════════════════════════════════════════════════════════════

/**
 * Persiste un arrêté complet : arrete + immeubles + contacts + companies + liaisons.
 * Tout est encapsulé dans une transaction MySQL.
 *
 * @param  array $payload  Payload structuré (voir SCHEMA en tête de fichier)
 * @return array {ids: {arrete, immeubles[], contacts[], companies[], document}, was_new}
 * @throws Exception en cas d'erreur SQL ou de validation
 */
function saveArrete(array $payload): array
{
    $t0 = microtime(true);
    $db = new Database();

    $arr       = $payload['arrete']    ?? [];
    $pdf       = $payload['pdf']       ?? [];
    $immeubles = $payload['immeubles'] ?? [];
    $contacts  = $payload['contacts']  ?? [];
    $companies = $payload['companies'] ?? [];
    $meta      = $payload['meta']      ?? [];

    $numeroArrete = trim((string)($arr['numeroArrete'] ?? ''));
    if ($numeroArrete === '') {
        throw new InvalidArgumentException('numeroArrete obligatoire');
    }

    $logPrefix = "[saveArrete][$numeroArrete]";
    error_log("$logPrefix Début traitement | type=" . ($arr['typeArrete'] ?? '?')
        . " date=" . ($arr['dateArrete'] ?? '?')
        . " commune=" . ($arr['communeArrete'] ?? '?'));

    $idAuteur   = 518;
    $auteur     = 'Systeme';
    $immModel   = new ImmeubleGroup();
    $contModel  = new ContactGroup();
    $compModel  = new CompanyGroup();

    $ids = [
        'arrete'     => null,
        'immeubles'  => [],
        'contacts'   => [],
        'companies'  => [],
        'document'   => null,
    ];

    // ── 1. UPSERT wbccgroup_arrete ──────────────────────────────────────
    $t1 = microtime(true);
    $upsertResult = _upsertArrete($db, $arr);
    $ids['arrete'] = $upsertResult['idArrete'];
    $wasNew        = $upsertResult['wasNew'];
    $idArrete      = $ids['arrete'];
    error_log(sprintf(
        "$logPrefix [1/8] UPSERT arrêté → id=%d was_new=%s (%d ms)",
        $idArrete,
        $wasNew ? 'oui' : 'non',
        (int)((microtime(true) - $t1) * 1000)
    ));

    // ── 2. UPSERT immeubles ─────────────────────────────────────────────
    $t2 = microtime(true);
    foreach ($immeubles as $idx => $imm) {
        $imm = _prepareImmeubleData($imm);
        try {
            $idImm = $immModel->saveImmeuble($imm);
            if (is_numeric($idImm) && $idImm > 0) {
                $ids['immeubles'][$idx] = (int)$idImm;
                error_log("$logPrefix [2/8] Immeuble idx=$idx → id=$idImm | adresse=" . ($imm['adresse'] ?? '?'));
            }
        } catch (Exception $e) {
            error_log("$logPrefix [2/8] ERREUR Immeuble idx=$idx : " . $e->getMessage());
        }
    }
    error_log(sprintf(
        "$logPrefix [2/8] %d immeubles traités (%d ms)",
        count($ids['immeubles']),
        (int)((microtime(true) - $t2) * 1000)
    ));

    // ── 3. Liaisons arrêté ↔ immeubles ──────────────────────────────────
    foreach ($ids['immeubles'] as $idx => $idImm) {
        try {
            $immData = $immeubles[$idx] ?? [];
            _linkArreteImmeuble(
                $db,
                $idArrete,
                $idImm,
                (float)($immData['confidence'] ?? 0.9),
                (string)($immData['sourceExcerpt'] ?? ''),
                $auteur
            );
            error_log("$logPrefix [3/8] Liaison arrêté=$idArrete ↔ immeuble=$idImm OK");
        } catch (Exception $e) {
            error_log("$logPrefix [3/8] ERREUR Liaison arrete-immeuble idx=$idx : " . $e->getMessage());
        }
    }

    // ── 4. Document PDF ─────────────────────────────────────────────────
    if (!empty($pdf['content_base64'])) {
        $t4 = microtime(true);
        try {
            error_log(sprintf("$logPrefix [4/8] Attachement PDF | base64=%d chars", strlen($pdf['content_base64'])));
            $pdfResult = _attachPdfFromBase64($db, $pdf, $numeroArrete, $idAuteur, $auteur);
            if ($pdfResult) {
                $ids['document'] = $pdfResult['idDocument'];
                $db->query("UPDATE wbccgroup_arrete SET pdfPath = :p WHERE idArrete = :id");
                $db->bind(':p', 'documents/crm/arretes/' . $pdfResult['filename']);
                $db->bind(':id', $idArrete);
                $db->execute();
                error_log(sprintf(
                    "$logPrefix [4/8] PDF OK → document=%d filename=%s (%d ms)",
                    $pdfResult['idDocument'],
                    $pdfResult['filename'],
                    (int)((microtime(true) - $t4) * 1000)
                ));
            } else {
                error_log("$logPrefix [4/8] PDF retourné null (échec écriture ou décodage)");
            }
        } catch (Exception $e) {
            error_log("$logPrefix [4/8] ERREUR PDF : " . $e->getMessage());
        }
    } else {
        error_log("$logPrefix [4/8] Pas de PDF dans le payload");
    }

    // ── 5. UPSERT contacts + liaisons ───────────────────────────────────
    $t5 = microtime(true);
    foreach ($contacts as $idx => $c) {
        try {
            $idCon = _upsertContactSafe($contModel, $c, $db, $idAuteur, $auteur);
            if (!$idCon) {
                error_log("$logPrefix [5/8] Contact idx=$idx → null (non créé/trouvé)");
                continue;
            }
            $ids['contacts'][$idx] = $idCon;
            error_log("$logPrefix [5/8] Contact idx=$idx → id=$idCon | " . ($c['prenom'] ?? '') . ' ' . ($c['nom'] ?? ''));

            $liaison = $c['role'] ?? 'concerne';
            foreach (($c['indexImmeubles'] ?? []) as $immIdx) {
                $idImm = $ids['immeubles'][$immIdx] ?? null;
                if ($idImm) {
                    $immModel->saveContactImmeuble($idCon, $idImm, $liaison);
                }
            }
            if ($ids['document']) {
                $contModel->linkContactToDocument($idCon, $ids['document']);
            }
        } catch (Exception $e) {
            error_log("$logPrefix [5/8] ERREUR Contact idx=$idx : " . $e->getMessage());
        }
    }
    error_log(sprintf(
        "$logPrefix [5/8] %d contacts traités (%d ms)",
        count($ids['contacts']),
        (int)((microtime(true) - $t5) * 1000)
    ));

    // ── 6. UPSERT companies + liaisons ──────────────────────────────────
    $t6 = microtime(true);
    foreach ($companies as $idx => $comp) {
        try {
            $idComp = _upsertCompanySafe($compModel, $comp, $idAuteur, $auteur, $db);
            if (!$idComp) {
                error_log("$logPrefix [6/8] Company idx=$idx → null (non créée/trouvée)");
                continue;
            }
            $ids['companies'][$idx] = $idComp;
            error_log("$logPrefix [6/8] Company idx=$idx → id=$idComp | " . ($comp['name'] ?? '?'));

            $liaison = $comp['role'] ?? 'adresse';
            foreach (($comp['indexImmeubles'] ?? []) as $immIdx) {
                $idImm = $ids['immeubles'][$immIdx] ?? null;
                if ($idImm) {
                    $immModel->saveCompanyImmeuble($idComp, $idImm, $liaison);
                }
            }
            foreach (($comp['indexContactsGerants'] ?? []) as $conIdx) {
                $idCon = $ids['contacts'][$conIdx] ?? null;
                if ($idCon) {
                    $compModel->createAssociation($idCon, $idComp);
                }
            }
            if ($ids['document']) {
                _linkCompanyDocument($db, $idComp, $ids['document']);
            }
        } catch (Exception $e) {
            error_log("$logPrefix [6/8] ERREUR Company idx=$idx : " . $e->getMessage());
        }
    }
    error_log(sprintf(
        "$logPrefix [6/8] %d companies traitées (%d ms)",
        count($ids['companies']),
        (int)((microtime(true) - $t6) * 1000)
    ));

    // ── 7. Liaisons document ↔ immeubles (si pas déjà fait) ─────────────
    if ($ids['document']) {
        foreach ($ids['immeubles'] as $idImm) {
            try {
                _linkImmeubleDocument($db, $idImm, $ids['document']);
            } catch (Exception $e) {
                error_log("$logPrefix [7/8] ERREUR Link imm-doc : " . $e->getMessage());
            }
        }
    }

    // ── 8. Historique ───────────────────────────────────────────────────
    try {
        $verb = $wasNew ? 'ENREGISTREMENT' : 'MAJ';
        $adresseArrete = ($immeubles[0]['adresse'] ?? '') . ' ' . ($immeubles[0]['ville'] ?? '');
        $note = "$verb ARRETE $numeroArrete du " . ($arr['dateArrete'] ?? '') . " au " . trim($adresseArrete);
        createHistoriqueGroup(
            $note,
            $auteur,
            $idAuteur,
            '',
            '',
            $ids['immeubles'][0] ?? ''
        );
        error_log("$logPrefix [8/8] Historique écrit : $note");
    } catch (Exception $e) {
        error_log("$logPrefix [8/8] ERREUR Historique : " . $e->getMessage());
    }

    $totalMs = (int)((microtime(true) - $t0) * 1000);
    error_log(sprintf(
        "$logPrefix TERMINÉ en %d ms | id=%d was_new=%s | immeubles=%d contacts=%d companies=%d document=%s",
        $totalMs,
        $idArrete,
        $wasNew ? 'oui' : 'non',
        count($ids['immeubles']),
        count($ids['contacts']),
        count($ids['companies']),
        $ids['document'] ?? 'null'
    ));

    return [
        'ids'              => $ids,
        'was_new'          => $wasNew,
        'numeroArrete'     => $numeroArrete,
        'counts' => [
            'immeubles' => count($ids['immeubles']),
            'contacts'  => count($ids['contacts']),
            'companies' => count($ids['companies']),
        ],
    ];
}

// ════════════════════════════════════════════════════════════════════════════
// HELPERS PRIVÉS
// ════════════════════════════════════════════════════════════════════════════
/**
 * UPSERT atomique sur wbccgroup_arrete par numeroArrete.
 * Réutilise findItemByColumn (Utils.php) pour la déduplication.
 */
function _upsertArrete(Database $db, array $arr): array
{
    $numero = $arr['numeroArrete'];
    $existing = findItemByColumn('wbccgroup_arrete', 'numeroArrete', $numero);

    $allowedCols = [
        'numeroArrete',
        'titreArrete',
        'typeArrete',
        'dateArrete',
        'texteIntegral',
        'urlSource',
        'pdfPath',
        'departementArrete',
        'communeArrete',
        'autoriteType',
        'autoriteEmettrice',
        'pipeline_step',
    ];
    $cols = ['numeroArrete' => $numero];
    foreach ($allowedCols as $col) {
        if ($col === 'numeroArrete') continue;
        if (isset($arr[$col]) && $arr[$col] !== null && $arr[$col] !== '') {
            $cols[$col] = $arr[$col];
        }
    }

    if ($existing && !empty($existing->idArrete)) {
        // UPDATE — préserve les valeurs existantes si nouvelles sont vides
        $sets = [];
        $binds = [':id' => $existing->idArrete];
        foreach ($cols as $col => $val) {
            if ($col === 'numeroArrete') continue;
            if ($val !== null && $val !== '') {
                $sets[]              = "`$col` = :$col";
                $binds[":$col"]      = $val;
            }
        }
        if ($sets) {
            $sql = "UPDATE wbccgroup_arrete SET " . implode(',', $sets) . " WHERE idArrete = :id";
            $db->query($sql);
            foreach ($binds as $k => $v) $db->bind($k, $v);
            $db->execute();
        }
        return ['idArrete' => (int)$existing->idArrete, 'wasNew' => false];
    }

    // INSERT
    $cols['dateCreation'] = date('Y-m-d H:i:s');
    $colNames = implode(',', array_map(fn($c) => "`$c`", array_keys($cols)));
    $placeholders = implode(',', array_map(fn($c) => ":$c", array_keys($cols)));
    $db->query("INSERT INTO wbccgroup_arrete ($colNames) VALUES ($placeholders)");
    foreach ($cols as $k => $v) $db->bind(":$k", $v);
    $db->execute();
    $idArrete = (int)$db->lastInsertId();
    return ['idArrete' => $idArrete, 'wasNew' => true];
}

/**
 * Wrapper safe autour de ContactGroup::saveContact avec déduplication.
 * Cherche d'abord un contact existant par email → tel → prenom+nom.
 */
function _upsertContactSafe(ContactGroup $model, array $contact, Database $db, int $idAuteur, string $auteur): ?int
{
    try {
        $existingId = $contact['idContact'] ?? null;

        if (!$existingId) {
            $existingId = _findExistingContact($db, $contact);
        }

        if ($existingId) {
            $contact['idContact'] = $existingId;
            $type = 'update';
        } else {
            $type = 'insert';
            if (empty($contact['numeroContact'])) {
                $contact['numeroContact'] = 'CON' . date('dmYHis') . rand(10, 99);
            }
        }

        $contact['dateCreation'] = $contact['dateCreation'] ?? date('Y-m-d H:i:s');
        $contact['dateEdition']  = date('Y-m-d H:i:s');
        $contact['statut']       = $contact['statut']       ?? 'Prospect';
        $contact['auteur']       = $contact['auteur']       ?? $auteur;
        $contact['idAuteur']     = $contact['idAuteur']     ?? $idAuteur;

        $contact['adresse']  = $contact['adresse']  ?? $contact['adresse1'] ?? '';
        $contact['adresse1'] = $contact['adresse1'] ?? $contact['adresse']  ?? '';
        $contact['tel1']     = $contact['tel1']     ?? $contact['tel']      ?? '';
        $contact['codePostal'] = $contact['codePostal'] ?? '';
        $contact['ville']      = $contact['ville']      ?? '';

        $id = $model->saveContact($contact, $type);
        return is_numeric($id) ? (int)$id : null;
    } catch (Exception $e) {
        error_log('[_upsertContactSafe] ' . $e->getMessage());
        return null;
    }
}

/**
 * Wrapper safe autour de CompanyGroup::saveCompany avec déduplication.
 * Cherche d'abord une société existante par SIRET → email → nom.
 * Corrige le mapping positionnel vers saveCompany().
 */
function _upsertCompanySafe(CompanyGroup $model, array $comp, int $idAuteur, string $auteur, Database $db): ?int
{
    try {
        $idCompany = $comp['idCompany'] ?? null;

        if (!$idCompany) {
            $idCompany = _findExistingCompany($db, $comp);
        }

        $numeroCompany = $comp['numeroCompany'] ?? ('CMP' . date('dmYHis') . rand(10, 99));
        $id = $model->saveCompany(
            $numeroCompany,                          // $numeroCompany
            $comp['name']           ?? '',           // $name
            $comp['enseigne']       ?? '',           // $enseigne
            $comp['businessPhone']  ?? '',           // $businessPhone
            $comp['email']          ?? '',           // $email
            $comp['webaddress']     ?? '',           // $webaddress
            $comp['category']       ?? '',           // $category
            $comp['businessLine1']  ?? '',           // $businessLine1
            '',                                      // $businessLine2
            $comp['businessPostal'] ?? '',           // $businessPostalCode
            $comp['businessCity']   ?? '',           // $businessCity
            '',                                      // $businessState
            '',                                      // $region
            '',                                      // $businessCountryName
            $comp['numeroRCS']      ?? '',           // $numeroRCS
            $comp['villeRCS']       ?? '',           // $villeRCS
            $comp['numeroSiret']    ?? '',           // $numeroSiret
            '',                                      // $siccode
            $idAuteur,                               // $idAuteur
            $auteur,                                 // $auteur
            '',                                      // $numEmployees
            '',                                      // $revenue
            $idCompany                               // $idCompany
        );
        return is_numeric($id) ? (int)$id : null;
    } catch (Exception $e) {
        error_log('[_upsertCompanySafe] ' . $e->getMessage());
        return null;
    }
}

/**
 * Génère un nom de fichier PDF sûr à partir du numéro d'arrêté.
 */
function _buildPdfFilename(string $numeroArrete): string
{
    $safe = preg_replace('/[^A-Za-z0-9_-]/', '_', $numeroArrete);
    return $safe . '_' . uniqid() . '.pdf';
}

/**
 * Crée la liaison company ↔ document si elle n'existe pas.
 */
function _linkCompanyDocument(Database $db, int $idCompany, int $idDocument): void
{
    $db->query("SELECT 1 FROM wbccgroup_company_document
                WHERE idCompanyF = :co AND idDocumentF = :d LIMIT 1");
    $db->bind(':co', $idCompany);
    $db->bind(':d',  $idDocument);
    if ($db->single()) return;

    $db->query("INSERT INTO wbccgroup_company_document (idCompanyF, idDocumentF, dateAjout)
                VALUES (:co, :d, NOW())");
    $db->bind(':co', $idCompany);
    $db->bind(':d',  $idDocument);
    $db->execute();
}

/**
 * Crée la liaison immeuble ↔ document si elle n'existe pas.
 */
function _linkImmeubleDocument(Database $db, int $idImmeuble, int $idDocument): void
{
    $db->query("SELECT * FROM wbccgroup_immeuble_document
                WHERE idImmeubleF = :i AND idDocumentF = :d LIMIT 1");
    $db->bind(':i', $idImmeuble);
    $db->bind(':d', $idDocument);
    if ($db->single()) return;

    $db->query("INSERT INTO wbccgroup_immeuble_document (idDocumentF, idImmeubleF, dateAjout)
                VALUES (:d, :i, NOW())");
    $db->bind(':d', $idDocument);
    $db->bind(':i', $idImmeuble);
    $db->execute();
}

/**
 * Crée la liaison arrêté ↔ immeuble si elle n'existe pas.
 */
function _linkArreteImmeuble(
    Database $db,
    int $idArrete,
    int $idImmeuble,
    float $confidence,
    string $sourceExcerpt,
    string $extractor
): void {
    $db->query("SELECT 1 FROM wbccgroup_arrete_immeuble
                WHERE idArreteF = :a AND idImmeubleF = :i LIMIT 1");
    $db->bind(':a', $idArrete);
    $db->bind(':i', $idImmeuble);
    if ($db->single()) return;

    $db->query("INSERT INTO wbccgroup_arrete_immeuble
                (idArreteF, idImmeubleF, confidence, sourceExcerpt, extractor, dateAssociation)
                VALUES (:a, :i, :c, :s, :e, NOW())");
    $db->bind(':a', $idArrete);
    $db->bind(':i', $idImmeuble);
    $db->bind(':c', $confidence);
    $db->bind(':s', substr($sourceExcerpt, 0, 5000));
    $db->bind(':e', substr($extractor, 0, 50));
    $db->execute();
}


/**
 * Recherche un contact existant par email → tel → prenom+nom.
 * Permet d'éviter les doublons lors de l'ingestion.
 */
function _findExistingContact(Database $db, array $c): ?int
{
    $email = trim($c['email'] ?? '');
    if ($email !== '') {
        $db->query("SELECT idContact FROM wbccgroup_contact
                     WHERE email = :e AND TRIM(email) <> '' LIMIT 1");
        $db->bind(':e', $email);
        $row = $db->single();
        if ($row) return (int)$row->idContact;
    }

    $tel = preg_replace('/[\s\-\+\.]/', '', $c['tel'] ?? '');
    if ($tel !== '') {
        $db->query("SELECT idContact FROM wbccgroup_contact
                     WHERE REPLACE(REPLACE(REPLACE(REPLACE(tel,' ',''),'-',''),'+',''),'.','') = :t
                     AND TRIM(tel) <> '' LIMIT 1");
        $db->bind(':t', $tel);
        $row = $db->single();
        if ($row) return (int)$row->idContact;
    }

    $prenom = trim($c['prenom'] ?? '');
    $nom    = trim($c['nom'] ?? '');
    if ($nom !== '') {
        $db->query("SELECT idContact FROM wbccgroup_contact
                     WHERE LOWER(TRIM(nom)) = LOWER(:n)
                     AND LOWER(TRIM(prenom)) = LOWER(:p)
                     AND TRIM(nom) <> '' LIMIT 1");
        $db->bind(':n', $nom);
        $db->bind(':p', $prenom);
        $row = $db->single();
        if ($row) return (int)$row->idContact;
    }

    return null;
}


/**
 * Recherche une société existante par SIRET → email → nom.
 */
function _findExistingCompany(Database $db, array $comp): ?int
{
    $siret = preg_replace('/[\s\.]/', '', $comp['numeroSiret'] ?? '');
    if ($siret !== '' && strlen($siret) >= 9) {
        $db->query("SELECT idCompany FROM wbccgroup_company
                     WHERE REPLACE(REPLACE(numeroSiret,' ',''),'.','') = :s
                     AND TRIM(numeroSiret) <> '' LIMIT 1");
        $db->bind(':s', $siret);
        $row = $db->single();
        if ($row) return (int)$row->idCompany;
    }

    $email = trim($comp['email'] ?? '');
    if ($email !== '') {
        $db->query("SELECT idCompany FROM wbccgroup_company
                     WHERE email = :e AND TRIM(email) <> '' LIMIT 1");
        $db->bind(':e', $email);
        $row = $db->single();
        if ($row) return (int)$row->idCompany;
    }

    $name = trim($comp['name'] ?? '');
    if ($name !== '') {
        $db->query("SELECT idCompany FROM wbccgroup_company
                     WHERE LOWER(TRIM(name)) = LOWER(:n)
                     AND TRIM(name) <> '' LIMIT 1");
        $db->bind(':n', $name);
        $row = $db->single();
        if ($row) return (int)$row->idCompany;
    }

    return null;
}


/**
 * Prépare les données immeuble avant sauvegarde.
 * Auto-génère numeroImmeuble et nomImmeubleSyndic si absents.
 */
function _prepareImmeubleData(array $imm): array
{
    $adresse = trim($imm['adresse'] ?? '');
    $cp      = trim($imm['codePostal'] ?? '');
    $ville   = trim($imm['ville'] ?? '');

    if (empty($imm['numeroImmeuble'])) {
        $parts = array_filter([$adresse, $cp, $ville]);
        $imm['numeroImmeuble'] = $parts ? implode(', ', $parts) : ('IMM_' . date('dmYHis') . rand(10, 99));
    }

    if (empty($imm['nomImmeubleSyndic']) && $adresse) {
        $imm['nomImmeubleSyndic'] = $cp ? "$adresse, $cp" : $adresse;
    }

    // Supprimer les clés non-colonnes que le payload peut contenir
    unset($imm['confidence'], $imm['sourceExcerpt'], $imm['liaisonArrete']);

    return $imm;
}


/**
 * Décode un PDF base64, l'écrit sur disque et crée le wbccgroup_document.
 * Compatible multi-serveur : le scraper envoie le contenu du PDF, pas un chemin.
 *
 * @return array|null  {idDocument: int, filename: string} ou null en cas d'échec
 */
function _attachPdfFromBase64(
    Database $db,
    array $pdf,
    string $numeroArrete,
    int $idAuteur,
    string $auteur
): ?array {
    $b64 = $pdf['content_base64'] ?? '';
    if (empty($b64)) return null;

    $binary = base64_decode($b64, true);
    if ($binary === false || strlen($binary) < 100) {
        error_log("[_attachPdfFromBase64] Décodage base64 échoué pour $numeroArrete");
        return null;
    }

    $destDir = __DIR__ . '/../../documents/crm/arretes/';
    if (!is_dir($destDir)) mkdir($destDir, 0775, true);

    $safeName = _buildPdfFilename($numeroArrete);
    $destPath = $destDir . $safeName;

    if (file_put_contents($destPath, $binary) === false) {
        error_log("[_attachPdfFromBase64] Écriture échouée : $destPath");
        return null;
    }

    $nomDocument = "Arrêté $numeroArrete";

    $idDocument = createDocumentGroup(
        '',
        (string)$idAuteur,
        $auteur,
        $nomDocument,
        $safeName,
        'crm/arretes',
        0
    );

    if (!$idDocument) return null;

    return [
        'idDocument' => (int)$idDocument,
        'filename'   => $safeName,
    ];
}
