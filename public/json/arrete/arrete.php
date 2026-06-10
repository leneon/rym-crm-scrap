<?php
// ── Protection contre la pollution du JSON par des notices/warnings PHP ────
// DataTables affiche "Erreur lors du chargement" si la réponse n'est pas
// un JSON valide. On masque les notices et on capture toute sortie HTML
// parasite avant l'echo final.
@ini_set('display_errors', '0');
error_reporting(E_ERROR | E_PARSE);
ob_start();

// Handler global : si une exception non catchée remonte, retourner du JSON propre
set_exception_handler(function ($e) {
    if (ob_get_level() > 0) ob_clean();
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'error'   => 'Exception PHP : ' . $e->getMessage(),
        'data'    => [],
        'recordsTotal'    => 0,
        'recordsFiltered' => 0,
    ]);
    exit;
});

// Handler erreur fatale : capture les Fatal/ParseError pour retour JSON
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        if (ob_get_level() > 0) ob_clean();
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'error'   => 'Erreur fatale PHP : ' . $err['message'] . ' (' . basename($err['file']) . ':' . $err['line'] . ')',
            'data'    => [],
            'recordsTotal'    => 0,
            'recordsFiltered' => 0,
        ]);
    }
});

header('Access-Control-Allow-Origin: *');
require_once "../../../app/config/config.php";
require_once "../../../app/libraries/Database.php";
require_once "../../../app/libraries/Utils.php";
require_once "../../../app/libraries/Model.php";
require_once "../../../app/models/CampagneCb.php";
require_once "../../../app/helpers/FilterHelper.php";

if (!function_exists('wbccJsonTableColumns')) {
    /**
     * @return array<string, true>
     */
    function wbccJsonTableColumns(Database $db, $tableName)
    {
        $set = [];
        try {
            $db->query(
                "SELECT COLUMN_NAME AS col FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tbl"
            );
            $db->bind(':tbl', $tableName);
            foreach ($db->resultSet() as $o) {
                $nm = isset($o->col) ? (string)$o->col : (isset($o->COLUMN_NAME) ? (string)$o->COLUMN_NAME : '');
                if ($nm !== '') {
                    $set[$nm] = true;
                }
            }
        } catch (Exception $e) {
        }
        return $set;
    }
}

if (!function_exists('wbccArreteOptionalSelectSql')) {
    function wbccArreteOptionalSelectSql(Database $db)
    {
        $cols = wbccJsonTableColumns($db, 'wbccgroup_arrete');
        $optional = [
            'texteIntegral',
            'autoriteType',
            'mesuresImposees',
            'delaisEcheances',
            'portailCommuneNom',
            'portailCodeInsee',
            'portailCodePostal',
        ];
        $parts = [];
        foreach ($optional as $c) {
            $parts[] = isset($cols[$c]) ? "a.`{$c}`" : "NULL AS `{$c}`";
        }
        return implode(",\n                    ", $parts);
    }
}

if (!function_exists('wbccContactImmeubleRoleExprSql')) {
    function wbccContactImmeubleRoleExprSql(Database $db)
    {
        $c = wbccJsonTableColumns($db, 'wbccgroup_contact_immeuble');
        if (isset($c['liaison'])) {
            return "COALESCE(ci.liaison, '')";
        }
        if (isset($c['numeroContactImmeuble'])) {
            return "COALESCE(CAST(ci.numeroContactImmeuble AS CHAR), '')";
        }
        return "''";
    }
}

if (!function_exists('wbccCompanyImmeubleRoleExprSql')) {
    function wbccCompanyImmeubleRoleExprSql(Database $db)
    {
        $c = wbccJsonTableColumns($db, 'wbccgroup_company_immeuble');
        if (isset($c['liaison'])) {
            return "COALESCE(coi.liaison, '')";
        }
        return "''";
    }
}

if (!function_exists('wbccContactImmeubleRoleSelectSql')) {
    function wbccContactImmeubleRoleSelectSql(Database $db)
    {
        $c = wbccJsonTableColumns($db, 'wbccgroup_contact_immeuble');
        if (isset($c['liaison'])) {
            return 'ci.liaison AS roleContact';
        }
        if (isset($c['numeroContactImmeuble'])) {
            return 'ci.numeroContactImmeuble AS roleContact';
        }
        return "CAST(NULL AS CHAR) AS roleContact";
    }
}

if (!function_exists('wbccCompanyImmeubleRoleSelectSql')) {
    function wbccCompanyImmeubleRoleSelectSql(Database $db)
    {
        $c = wbccJsonTableColumns($db, 'wbccgroup_company_immeuble');
        if (isset($c['liaison'])) {
            return 'coi.liaison AS roleCompany';
        }
        return "CAST(NULL AS CHAR) AS roleCompany";
    }
}

/**
 * Appels geo.api.gouv.fr — mêmes URLs que public/json/geoApi.php (sans boucle HTTP locale).
 *
 * @return array<mixed>|null JSON décodé (tableau indexé ou objet associatif)
 */
if (!function_exists('wbcc_geo_gouv_json')) {
    function wbcc_geo_gouv_json(string $url, int $timeout = 12): ?array
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $raw = curl_exec($ch);
        curl_close($ch);
        if ($raw === false || $raw === '') {
            return null;
        }
        $j = json_decode($raw, true);
        return is_array($j) ? $j : null;
    }
}

/** Libellé département (ex. « 93 » → « Seine-Saint-Denis ») pour filtre liste / wbccgroup_arrete.departementArrete */
if (!function_exists('wbcc_geo_departement_nom_from_code')) {
    function wbcc_geo_departement_nom_from_code(string $code): ?string
    {
        $code = preg_replace('/[^0-9A-Za-z]/', '', $code);
        if ($code === '') {
            return null;
        }
        $data = wbcc_geo_gouv_json("https://geo.api.gouv.fr/departements/$code");
        if ($data !== null && isset($data['nom']) && !isset($data[0])) {
            return trim((string) $data['nom']);
        }
        return null;
    }
}

/** Liste des noms de départements d'une région (ex. région 11 = Île-de-France) */
if (!function_exists('wbcc_geo_departement_noms_for_region')) {
    function wbcc_geo_departement_noms_for_region(string $regionCode): array
    {
        $code = preg_replace('/[^0-9A-Za-z]/', '', $regionCode);
        if ($code === '') {
            return [];
        }
        $data = wbcc_geo_gouv_json("https://geo.api.gouv.fr/regions/$code/departements");
        if ($data === null) {
            return [];
        }
        $out = [];
        foreach ($data as $row) {
            if (!is_array($row)) {
                continue;
            }
            $n = trim((string) ($row['nom'] ?? ''));
            if ($n !== '') {
                $out[] = $n;
            }
        }
        return $out;
    }
}

if (isset($_GET['action'])) {
    $db = new Database();
    $CampagneCb = new CampagneCb();

    $action = $_GET['action'];

    if ($action === "saveArrete") {
        // Redirigé vers public/json/arrete/saveArrete.php (endpoint dédié avec auth + transaction)
        echo json_encode(['ok' => false, 'error' => 'Utiliser POST /json/arrete/saveArrete.php']);
        exit;
    }

    if ($action === "getDataCampagneCb") {
        $idCompanyGroup = $_GET['idCompanyGroup'] ?? null;
        $idContactGroup = $_GET['idContactGroup'] ?? null;


        if (empty($idCompanyGroup) && empty($idContactGroup)) {
            echo json_encode([]);
            exit;
        }

        $data = $CampagneCb->getDataCampagneCb($idCompanyGroup, $idContactGroup);
        echo json_encode($data);
    }

    if ($action === "findCompanyById") {
        $id = $_GET['id'] ?? null;
        $data = $CampagneCb->findCompanyById($id);
        echo json_encode($data);
    }

    if ($action === "reunionAvantVente") {
        $idCompanyGroupF = $_GET['idCompanyGroupF'] ?? null;
        $idContactGroupF = $_GET['idContactGroupF'] ?? null;
        $auteur = $_GET['auteur'] ?? null;
        // $auteur = $_SESSION['connectedUser']->idUtilisateur;
        $data = $CampagneCb->reunionAvantVente($auteur, $idCompanyGroupF, $idContactGroupF);
        echo json_encode($data);
    }

    if ($action === "getImmeubleById") {
        $idImmeuble = $_GET['idImmeuble'] ?? null;
        $data = $CampagneCb->getImmeubleById($idImmeuble);
        echo json_encode($data);
    }

    if ($action === "getTeleoperateurs") {
        $data = $CampagneCb->getTeleoperateurs();
        echo json_encode($data);
    }

    if ($action === "getArretesByImmeuble") {
        $idImmeuble = $_GET['idImmeuble'] ?? null;
        if (empty($idImmeuble)) {
            echo json_encode([]);
            exit;
        }

        try {
            // Liaison via wbccgroup_arrete_immeuble (structure DB: wbccgroup_arrete / wbccgroup_arrete_immeuble)
            $db->query("
                SELECT 
                    a.idArrete,
                    a.numeroArrete,
                    a.titreArrete,
                    a.typeArrete,
                    a.dateArrete,
                    a.departementArrete,
                    a.communeArrete,
                    a.autoriteEmettrice,
                    a.urlSource,
                    a.pdfPath,
                    a.dateCreation
                FROM wbccgroup_arrete_immeuble ai
                INNER JOIN wbccgroup_arrete a ON a.idArrete = ai.idArreteF
                WHERE ai.idImmeubleF = :idImmeuble
                ORDER BY a.dateArrete DESC, a.idArrete DESC
            ");
            $db->bind(':idImmeuble', $idImmeuble);
            $data = $db->resultSet();
            echo json_encode($data);
        } catch (Exception $e) {
            echo json_encode([]);
        }
        exit;
    }

    if ($action === "getArreteDetails") {
        $idArrete = $_GET['idArrete'] ?? 0;

        if (empty($idArrete)) {
            echo json_encode(['success' => false, 'message' => 'ID arrêté manquant']);
            exit;
        }

        $optArrete = wbccArreteOptionalSelectSql($db);
        $ciRoleSql = wbccContactImmeubleRoleExprSql($db);
        $coiRoleSql = wbccCompanyImmeubleRoleExprSql($db);

        $db->query("
        SELECT 
            a.idArrete,
            a.numeroArrete,
            a.titreArrete,
            a.typeArrete,
            a.dateArrete,
            {$optArrete},
            a.urlSource,
            a.pdfPath,
            a.dateCreation,
            a.autoriteEmettrice,
            a.communeArrete,
            a.departementArrete,

            /* ================= IMMEUBLES ================= */
            GROUP_CONCAT(DISTINCT CONCAT(
                i.idImmeuble, ':',
                COALESCE(i.numeroImmeuble, ''), ':',
                COALESCE(i.nomImmeubleSyndic, ''), ':',
                COALESCE(i.adresse, ''), ':',
                COALESCE(i.adresse2, ''), ':',
                COALESCE(i.adresse3, ''), ':',
                COALESCE(i.codePostal, ''), ':',
                COALESCE(i.ville, '')
            ) SEPARATOR '||') AS immeubles,

            /* ================= CONTACTS ================= */
            GROUP_CONCAT(DISTINCT CONCAT(
                c.idContact, ':',
                TRIM(CONCAT(COALESCE(c.prenom, ''), ' ', COALESCE(c.nom, ''))), ':',
                {$ciRoleSql}
            ) SEPARATOR '||') AS contacts,

            /* ================= COMPANIES ================= */
            GROUP_CONCAT(DISTINCT CONCAT(
                co.idCompany, ':',
                COALESCE(co.name, ''), ':',
                {$coiRoleSql}
            ) SEPARATOR '||') AS companies

        FROM wbccgroup_arrete a

        /* ==== LIEN IMMEUBLE ==== */
        LEFT JOIN wbccgroup_arrete_immeuble ai 
            ON ai.idArreteF = a.idArrete
        LEFT JOIN wbccgroup_immeuble i 
            ON i.idImmeuble = ai.idImmeubleF

        /* ==== CONTACT ==== */
        LEFT JOIN wbccgroup_contact_immeuble ci 
            ON ci.idImmeubleF = i.idImmeuble
        LEFT JOIN wbccgroup_contact c 
            ON c.idContact = ci.idContactF

        /* ==== COMPANY ==== */
        LEFT JOIN wbccgroup_company_immeuble coi 
            ON coi.idImmeubleF = i.idImmeuble
        LEFT JOIN wbccgroup_company co 
            ON co.idCompany = coi.idCompanyF

        WHERE a.idArrete = :idArrete
        GROUP BY a.idArrete
    ");

        $db->bind(':idArrete', $idArrete);
        $arrete = $db->single();

        if (!$arrete) {
            echo json_encode(['success' => false, 'message' => 'Arrêté non trouvé']);
            exit;
        }

        /* ================= PDF LOCAL =================  a chnager */
        $pdfPath = $arrete->pdfPath ?? '';
        $hasPdfLocal = false;

        if ($pdfPath) {
            $scrapDir = realpath(DOCUMENT_ROOT . '/public');
            if ($scrapDir) {
                $fullPdfPath = $scrapDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $pdfPath);
                $hasPdfLocal = file_exists($fullPdfPath);
            }
        }

        /* ================= DOCUMENTS ================= */
        $docsGeneres = [];
        try {
            $db->query("
            SELECT id, document_type, channel, recipient_nom, recipient_role,
                   recipient_email, sujet, qa_score, send_status,
                   validation_humaine_requise, created_at
            FROM wbccgroup_document_genere
            WHERE idArreteF = :id
            ORDER BY created_at DESC
        ");
            $db->bind(':id', $idArrete);

            foreach ($db->resultSet() as $row) {
                $docsGeneres[] = [
                    'id' => $row->id,
                    'document_type' => $row->document_type,
                    'channel' => $row->channel,
                    'recipient_nom' => $row->recipient_nom ?? '',
                    'recipient_role' => $row->recipient_role ?? '',
                    'recipient_email' => $row->recipient_email ?? '',
                    'sujet' => $row->sujet ?? '',
                    'qa_score' => $row->qa_score,
                    'send_status' => $row->send_status ?? 'draft',
                    'validation_humaine_requise' => (bool)($row->validation_humaine_requise ?? true),
                    'created_at' => $row->created_at,
                ];
            }
        } catch (Exception $e) {
        }

        /* ================= TASKS ================= */
        $tasks = [];
        try {
            $db->query("
            SELECT id, task_type, priority, status, title, contact_nom,
                   filiale, echeance, created_at
            FROM wbccgroup_task
            WHERE idArreteF = :id
            ORDER BY FIELD(priority,'CRITIQUE','HAUTE','NORMALE','BASSE'), echeance
        ");
            $db->bind(':id', $idArrete);

            foreach ($db->resultSet() as $row) {
                $tasks[] = [
                    'id' => $row->id,
                    'task_type' => $row->task_type,
                    'priority' => $row->priority,
                    'status' => $row->status,
                    'title' => $row->title,
                    'contact_nom' => $row->contact_nom ?? '',
                    'filiale' => $row->filiale ?? '',
                    'echeance' => $row->echeance ?? '',
                    'created_at' => $row->created_at,
                ];
            }
        } catch (Exception $e) {
        }

        /* ================= FORMAT FINAL ================= */
        $data = [
            'idArrete' => $arrete->idArrete,
            'numeroArrete' => $arrete->numeroArrete ?? '',
            'titreArrete' => $arrete->titreArrete ?? '',
            'typeArrete' => $arrete->typeArrete ?? '',
            'dateArrete' => $arrete->dateArrete ?? '',
            'texteIntegral' => $arrete->texteIntegral ?? '',
            'urlSource' => $arrete->urlSource ?? '',
            'pdfPath' => $pdfPath,
            'hasPdfLocal' => $hasPdfLocal,
            'dateCreation' => $arrete->dateCreation ?? '',
            'autoriteType' => $arrete->autoriteType ?? '',
            'autoriteEmettrice' => $arrete->autoriteEmettrice ?? '',
            'communeArrete' => $arrete->communeArrete ?? '',
            'departementArrete' => $arrete->departementArrete ?? '',
            'mesuresImposees' => $arrete->mesuresImposees ?? '',
            'delaisEcheances' => $arrete->delaisEcheances ?? '',
            'portailCommuneNom' => $arrete->portailCommuneNom ?? '',
            'portailCodeInsee' => $arrete->portailCodeInsee ?? '',
            'portailCodePostal' => $arrete->portailCodePostal ?? '',
            'immeubles' => $arrete->immeubles ?? '',
            'contacts' => $arrete->contacts ?? '',
            'companies' => $arrete->companies ?? '',
            'documents_generes' => $docsGeneres,
            'tasks' => $tasks,
        ];

        echo json_encode(['success' => true, 'data' => $data]);
        exit;
    }

    if ($action === "deleteArrete") {
        // Suppression d'un arrêté et de ses liaisons avec les immeubles
        header('Content-Type: application/json; charset=utf-8');

        $idArrete = $_POST['idArrete'] ?? null;
        if (empty($idArrete)) {
            echo json_encode(['success' => false, 'message' => 'ID arrêté manquant']);
            exit;
        }

        try {
            // Démarrer une transaction (API locale Database)
            $db->beginTransac();

            // Supprimer les liaisons immeuble <-> arrêté
            $db->query("DELETE FROM wbccgroup_arrete_immeuble WHERE idArreteF = :idArrete");
            $db->bind(':idArrete', $idArrete);
            $db->execute();

            // Supprimer l'arrêté lui-même
            $db->query("DELETE FROM wbccgroup_arrete WHERE idArrete = :idArrete");
            $db->bind(':idArrete', $idArrete);
            $db->execute();

            // Commit
            $db->validTransac();

            echo json_encode(['success' => true, 'message' => 'Arrêté supprimé avec succès']);
        } catch (Exception $e) {
            // Rollback en cas d'erreur
            try {
                $db->rollBack();
            } catch (Exception $ignored) {
            }
            echo json_encode(['success' => false, 'message' => 'Erreur lors de la suppression : ' . $e->getMessage()]);
        }
        exit;
    }

    if ($action === "getScrapingStatus" || $action === "cancelScraping") {
        header('Content-Type: application/json; charset=utf-8');

        $baseUrl = defined('ARRETES_SCRAPING_BASE_URL')
            ? ARRETES_SCRAPING_BASE_URL
            : "http://127.0.0.1:3000";

        $targetUrl = $baseUrl . ($action === "cancelScraping" ? "/cancel" : "/status");
        $isPost    = ($action === "cancelScraping");

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $targetUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
        if ($isPost) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, '');
        }

        $body    = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $httpCode === 0) {
            echo json_encode(['ok' => false, 'running' => false, 'error' => $curlErr ?: 'Service inaccessible']);
            exit;
        }

        $decoded = json_decode($body, true);
        if ($decoded === null) {
            echo json_encode(['ok' => false, 'running' => false, 'error' => 'Réponse invalide']);
            exit;
        }

        echo json_encode(array_merge(['ok' => true], $decoded));
        exit;
    }

    if (
        $action === "runPhase4ForImmeuble" ||
        $action === "runPhase4ForContact" ||
        $action === "runPhase4ForCompany" ||
        $action === "runPhase4GlobalImmeubles" ||
        $action === "runPhase4GlobalContacts"
    ) {
        header('Content-Type: application/json; charset=utf-8');

        $baseUrl = defined('ARRETES_SCRAPING_BASE_URL')
            ? ARRETES_SCRAPING_BASE_URL
            : "http://127.0.0.1:3000";
        $targetUrl = rtrim($baseUrl, "/") . "/phase4/run";

        // Construire le payload en fonction du type de cible
        $reqBody = ["force" => false];
        if ($action === "runPhase4ForImmeuble") {
            $idImmeuble = isset($_POST['idImmeuble']) ? (int) $_POST['idImmeuble'] : 0;
            if (!$idImmeuble) {
                echo json_encode(['ok' => false, 'error' => 'idImmeuble manquant']);
                exit;
            }
            $reqBody["immeuble_id"] = $idImmeuble;
        } elseif ($action === "runPhase4ForContact") {
            $idContact = isset($_POST['idContact']) ? (int) $_POST['idContact'] : 0;
            if (!$idContact) {
                echo json_encode(['ok' => false, 'error' => 'idContact manquant']);
                exit;
            }
            $reqBody["contact_id"] = $idContact;
        } elseif ($action === "runPhase4ForCompany") {
            $idCompany = isset($_POST['idCompany']) ? (int) $_POST['idCompany'] : 0;
            if (!$idCompany) {
                echo json_encode(['ok' => false, 'error' => 'idCompany manquant']);
                exit;
            }
            $reqBody["company_id"] = $idCompany;
        } elseif ($action === "runPhase4GlobalImmeubles") {
            // Mode global immeubles : pas d'identifiant ciblé => traitement global côté API
            $reqBody["scope"] = "immeubles";
        } elseif ($action === "runPhase4GlobalContacts") {
            // Mode global contacts : pas d'identifiant ciblé => traitement global côté API
            $reqBody["scope"] = "contacts";
        }

        $payload = json_encode($reqBody);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $targetUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 0);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'Content-Type: application/json',
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);

        $body = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false) {
            http_response_code(502);
            echo json_encode([
                'ok' => false,
                'state' => 'inaccessible',
                'error' => $curlErr ?: 'Erreur réseau',
                'target' => $targetUrl,
            ]);
            exit;
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            http_response_code(502);
            echo json_encode([
                'ok' => false,
                'state' => 'error',
                'http_code' => $httpCode,
                'target' => $targetUrl,
                'body' => $body,
            ]);
            exit;
        }

        echo json_encode([
            'ok' => true,
            'http_code' => $httpCode,
            'target' => $targetUrl,
            'body' => $body,
        ]);
        exit;
    }

    // ── Proxy geo.api.gouv.fr ──────────────────────────────────────────────
    if ($action === "getAllDepartements") {
        header('Content-Type: application/json; charset=utf-8');
        $ch = curl_init('https://geo.api.gouv.fr/departements');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        echo curl_exec($ch) ?: '[]';
        curl_close($ch);
        exit;
    }

    if ($action === "getDepartementsByRegion") {
        header('Content-Type: application/json; charset=utf-8');
        $code = preg_replace('/[^0-9A-Za-z]/', '', $_GET['code'] ?? '');
        if ($code === '') {
            echo '[]';
            exit;
        }
        $ch = curl_init("https://geo.api.gouv.fr/regions/$code/departements");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        echo curl_exec($ch) ?: '[]';
        curl_close($ch);
        exit;
    }

    if ($action === "getCommunesByRegion") {
        header('Content-Type: application/json; charset=utf-8');
        $code = preg_replace('/[^0-9A-Za-z]/', '', $_GET['code'] ?? '');
        if ($code === '') {
            echo '[]';
            exit;
        }

        $ch = curl_init("https://geo.api.gouv.fr/regions/$code/departements");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $deptsJson = curl_exec($ch);
        curl_close($ch);
        $depts = json_decode($deptsJson, true) ?: [];

        $all = [];
        foreach ($depts as $dept) {
            $deptCode = $dept['code'] ?? '';
            if ($deptCode === '') continue;
            $ch = curl_init("https://geo.api.gouv.fr/departements/$deptCode/communes");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $json = curl_exec($ch);
            curl_close($ch);
            $communes = json_decode($json, true);
            if (is_array($communes)) {
                foreach ($communes as $c) {
                    $all[] = ['nom' => $c['nom'] ?? '', 'code' => $c['code'] ?? '', 'departement_code' => $deptCode];
                }
            }
        }
        usort($all, fn($a, $b) => strcmp($a['nom'], $b['nom']));
        echo json_encode($all);
        exit;
    }

    if ($action === "getDepartementsByRegion") {
        header('Content-Type: application/json; charset=utf-8');
        $code = preg_replace('/[^0-9A-Za-z]/', '', $_GET['code'] ?? '');
        if ($code === '') {
            echo '[]';
            exit;
        }
        $ch = curl_init("https://geo.api.gouv.fr/departements/$code/communes");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        echo curl_exec($ch) ?: '[]';
        curl_close($ch);
        exit;
    }

    if ($action === "getCommunesIDF") {
        header('Content-Type: application/json; charset=utf-8');
        $idfCodes = ['75', '77', '78', '91', '92', '93', '94', '95'];
        $all = [];
        foreach ($idfCodes as $code) {
            $ch = curl_init("https://geo.api.gouv.fr/departements/$code/communes");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $json = curl_exec($ch);
            curl_close($ch);
            $communes = json_decode($json, true);
            if (is_array($communes)) {
                foreach ($communes as $c) {
                    $all[] = ['nom' => $c['nom'] ?? '', 'code' => $c['code'] ?? '', 'departement_code' => $code];
                }
            }
        }
        usort($all, fn($a, $b) => strcmp($a['nom'], $b['nom']));
        echo json_encode($all);
        exit;
    }

    if ($action === "getPortailsGeo") {
        header('Content-Type: application/json; charset=utf-8');

        $scrapServicesPath = dirname(__FILE__) . '/../../../public/';
        $rootPath = dirname(__FILE__) . '/../../..';

        $deptToRegion = [];
        $deptToRegionFile = $scrapServicesPath . 'dept_to_region.json';
        if (file_exists($deptToRegionFile)) {
            $deptToRegion = json_decode(file_get_contents($deptToRegionFile), true) ?: [];
        }

        $deptNames = [];
        $deptNamesFile = $scrapServicesPath . 'departements.json';
        if (file_exists($deptNamesFile)) {
            $deptNames = json_decode(file_get_contents($deptNamesFile), true) ?: [];
        }
        $deptNameToCode = [];
        foreach ($deptNames as $cde => $lib) {
            if ($lib !== '' && !isset($deptNameToCode[$lib])) {
                $deptNameToCode[$lib] = $cde;
            }
        }

        $portailsCandidates = [
            $rootPath . '/scrap/data/webdelib_portails.json',
            $rootPath . '/webdelib_portails.json',
        ];
        $portailsPath = null;
        foreach ($portailsCandidates as $p) {
            if (is_readable($p)) {
                $portailsPath = $p;
                break;
            }
        }

        $arreteDeptFromInsee = static function (?string $code_insee): ?string {
            if ($code_insee === null || $code_insee === '' || strlen($code_insee) < 2) {
                return null;
            }
            if (strpos($code_insee, '2A') === 0) {
                return '2A';
            }
            if (strpos($code_insee, '2B') === 0) {
                return '2B';
            }
            if (strpos($code_insee, '97') === 0 || strpos($code_insee, '98') === 0) {
                return substr($code_insee, 0, 3);
            }
            return substr($code_insee, 0, 2);
        };

        /** Inclut tout portail du JSON ayant une URL + commune (sans exiger validation HTTP ni WebDelib strict). */
        $arreteIncludePortalForGeo = static function (array $e): bool {
            $p = $e['portal'] ?? [];
            $url = isset($p['final_url']) ? trim((string)$p['final_url']) : '';
            if ($url === '') {
                return false;
            }
            $c = $e['commune'] ?? [];
            if (!is_array($c)) {
                return false;
            }
            $nom = isset($c['nom']) ? trim((string)$c['nom']) : '';
            $insee = isset($c['code_insee']) ? trim((string)$c['code_insee']) : '';
            return $nom !== '' && $insee !== '';
        };

        $pushGeo = static function (
            array &$departementsByCode,
            array &$communesKey,
            string $deptCode,
            string $communeNom,
            array $deptNames,
            array $deptToRegion
        ): void {
            if ($deptCode === '' || $communeNom === '') {
                return;
            }
            $deptNom = $deptNames[$deptCode] ?? $deptCode;
            $departementsByCode[$deptCode] = ['code' => $deptCode, 'nom' => $deptNom];
            $regionNom = $deptToRegion[$deptCode] ?? '';
            $cn = function_exists('mb_strtolower')
                ? mb_strtolower($communeNom, 'UTF-8')
                : strtolower($communeNom);
            $ck = $deptCode . '|' . $cn;
            $communesKey[$ck] = [
                'nom' => $communeNom,
                'departement_code' => $deptCode,
                'region' => $regionNom,
            ];
        };

        $departementsByCode = [];
        $communesKey = [];

        // 1) Île-de-France : les 8 départements + toutes les communes (fichier dérivé de geo.api.gouv.fr)
        $idfDeptCodes = ['75', '77', '78', '91', '92', '93', '94', '95'];
        $idfCommunesFile = $scrapServicesPath . 'idf_communes.json';
        if (is_readable($idfCommunesFile)) {
            $idfRaw = json_decode(file_get_contents($idfCommunesFile), true);
            if (is_array($idfRaw)) {
                foreach ($idfRaw as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $dc = isset($row['departement_code']) ? trim((string)$row['departement_code']) : '';
                    $nom = isset($row['nom']) ? trim((string)$row['nom']) : '';
                    if ($dc === '' || $nom === '') {
                        continue;
                    }
                    $pushGeo($departementsByCode, $communesKey, $dc, $nom, $deptNames, $deptToRegion);
                }
            }
        }
        foreach ($idfDeptCodes as $idc) {
            if (isset($deptNames[$idc])) {
                $departementsByCode[$idc] = ['code' => $idc, 'nom' => $deptNames[$idc]];
            }
        }

        // 2) Portails du JSON phase 1 (autres régions + communes présentes dans le fichier)
        if ($portailsPath !== null) {
            $raw = json_decode(file_get_contents($portailsPath), true);
            if (is_array($raw)) {
                foreach ($raw as $entry) {
                    if (!is_array($entry) || !$arreteIncludePortalForGeo($entry)) {
                        continue;
                    }
                    $c = $entry['commune'] ?? [];
                    $communeNom = trim((string)$c['nom']);
                    $codeInsee = trim((string)$c['code_insee']);
                    $deptCode = $arreteDeptFromInsee($codeInsee);
                    if ($deptCode === null || $deptCode === '') {
                        continue;
                    }
                    $pushGeo($departementsByCode, $communesKey, $deptCode, $communeNom, $deptNames, $deptToRegion);
                }
            }
        }

        // 3) Fusion : départements / communes déjà présents en base mais pas (encore) dans le JSON
        try {
            $db->query("
                SELECT DISTINCT departementArrete AS dnom, communeArrete AS cnom
                FROM wbccgroup_arrete
                WHERE departementArrete IS NOT NULL AND TRIM(departementArrete) != ''
                  AND communeArrete IS NOT NULL AND TRIM(communeArrete) != ''
            ");
            $dbRows = $db->resultSet();
            foreach ($dbRows as $row) {
                $dn = trim((string)$row->dnom);
                $cnom = trim((string)$row->cnom);
                if ($dn === '' || $cnom === '') {
                    continue;
                }
                if (isset($deptNames[$dn])) {
                    $deptCode = $dn;
                } else {
                    $deptCode = $deptNameToCode[$dn] ?? '';
                }
                if ($deptCode === '') {
                    continue;
                }
                $pushGeo($departementsByCode, $communesKey, $deptCode, $cnom, $deptNames, $deptToRegion);
            }
        } catch (Exception $e) {
            // Table absente ou erreur SQL : on garde uniquement le JSON
        }

        $departements = array_values($departementsByCode);
        usort($departements, static function ($a, $b) {
            return strcmp($a['nom'], $b['nom']);
        });

        $communes = array_values($communesKey);
        usort($communes, static function ($a, $b) {
            return strcmp($a['nom'], $b['nom']);
        });

        $regionsSet = [];
        foreach ($communes as $co) {
            $r = $co['region'] ?? '';
            if ($r !== '') {
                $regionsSet[$r] = true;
            }
        }
        $regions = array_keys($regionsSet);
        sort($regions);

        echo json_encode([
            'regions' => $regions,
            'departements' => $departements,
            'communes' => $communes,
            'portails_source' => $portailsPath !== null ? basename($portailsPath) : null,
        ]);
        exit;
    }

    if ($action === "runScrapingArretes" || $action === "runRefreshWebDelib") {
        header('Content-Type: application/json; charset=utf-8');

        $targetUrl = null;
        if ($action === "runScrapingArretes") {
            $targetUrl = defined('ARRETES_SCRAPING_PHASE2_URL')
                ? ARRETES_SCRAPING_PHASE2_URL
                : "http://127.0.0.1:3000/phase2/run";

            $mode = trim($_POST['mode'] ?? '');
            $region = trim($_POST['region'] ?? '');
            $departement = trim($_POST['departement'] ?? '');
            $commune = trim($_POST['commune'] ?? '');

            $filters = [];

            if ($mode === 'initial') {
                // Récupération initiale : tous les arrêtés depuis janvier 2020
                $filters[] = 'date_from=2020-01-01';
            } else {
                // Mode normal : récupérer J et J-1 (hier)
                $yesterday = date('Y-m-d', strtotime('-1 day'));
                $filters[] = 'date_from=' . urlencode($yesterday);
            }

            if ($region !== '') $filters[] = 'region=' . urlencode($region);
            if ($departement !== '') $filters[] = 'departement=' . urlencode($departement);
            if ($commune !== '') $filters[] = 'commune=' . urlencode($commune);
            $targetUrl .= (strpos($targetUrl, '?') !== false ? '&' : '?') . implode('&', $filters);
        } else if ($action === "runRefreshWebDelib") {
            $targetUrl = defined('WEBDELIB_PORTAILS_PHASE1_URL')
                ? WEBDELIB_PORTAILS_PHASE1_URL
                : "http://127.0.0.1:3000/phase1/run";
        }

        if (!$targetUrl) {
            echo json_encode(['ok' => false, 'error' => 'URL cible manquante']);
            exit;
        }

        // Proxy backend : démarrage asynchrone côté FastAPI (retour immédiat attendu)
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $targetUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        // Timeout court : on attend uniquement l'accusé de réception "started"
        curl_setopt($ch, CURLOPT_TIMEOUT, 12);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);

        $body = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false) {
            // "Bad Gateway" (proxy -> service down)
            http_response_code(502);
            echo json_encode([
                'ok' => false,
                'state' => 'inaccessible',
                'error' => $curlErr ?: 'Erreur réseau',
                'target' => $targetUrl
            ]);
            exit;
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            http_response_code(502);
            echo json_encode([
                'ok' => false,
                'state' => 'error',
                'http_code' => $httpCode,
                'target' => $targetUrl,
                'body' => $body
            ]);
            exit;
        }

        $decoded = json_decode($body, true);
        if (is_array($decoded) && isset($decoded['status']) && $decoded['status'] === 'already_running') {
            echo json_encode([
                'ok' => true,
                'state' => 'already_running',
                'message' => $decoded['message'] ?? 'Un scraping est déjà en cours',
                'http_code' => $httpCode,
                'target' => $targetUrl
            ]);
            exit;
        }

        // Réponse immédiate: le traitement continue ensuite via polling /status
        echo json_encode([
            'ok' => true,
            'state' => 'started',
            'message' => 'Scraping lancé',
            'http_code' => $httpCode,
            'target' => $targetUrl,
            'body' => $body
        ]);
        exit;
    }


    if ($action === "updateImmeuble") {
        $idImmeuble = $_POST['idImmeuble'] ?? null;
        
        if (empty($idImmeuble)) {
            echo json_encode(['success' => false, 'message' => 'ID immeuble manquant']);
            exit;
        }

        $fieldsToUpdate = [
            'nomImmeubleSyndic' => $_POST['nomImmeubleSyndic'] ?? null,
            'idTeleoperateur' => $_POST['idTeleoperateur'] ?? null,
            'nbLots' => $_POST['nbLots'] ?? null,
            'mandatEnCours' => $_POST['mandatEnCours'] ?? null,
            'statusCampagneCB' => $_POST['statusCampagneCB'] ?? null,
            'departement' => $_POST['departement'] ?? null,
            'adresse' => $_POST['adresse'] ?? null,
            'ville' => $_POST['ville'] ?? null,
            'codePostal' => $_POST['codePostal'] ?? null,
            'numeroImmatriculation' => $_POST['numeroImmatriculation'] ?? null,
            'latitude' => $_POST['latitude'] ?? null,
            'longitude' => $_POST['longitude'] ?? null
        ];

        $setClauses = [];
        $params = [':idImmeuble' => $idImmeuble];

        foreach ($fieldsToUpdate as $field => $value) {
            if ($value !== null) {
                $setClauses[] = "$field = :$field";
                $params[":$field"] = $value;
            }
        }

        if (empty($setClauses)) {
            echo json_encode(['success' => false, 'message' => 'Aucun champ à mettre à jour']);
            exit;
        }

        $sql = "UPDATE wbccgroup_immeuble SET " . implode(', ', $setClauses) . " WHERE idImmeuble = :idImmeuble";

        try {
            $db->query($sql);
            foreach ($params as $key => $val) {
                $db->bind($key, $val, null);
            }
            $db->execute();

            echo json_encode(['success' => true, 'message' => 'Immeuble mis à jour avec succès']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage()]);
        }
        exit;
    }

    if ($action === "listImmeublesDataTable") {
        $draw = intval($_GET['draw'] ?? 1);
        $start = intval($_GET['start'] ?? 0);
        $length = intval($_GET['length'] ?? 25);
        $search = $_GET['search']['value'] ?? '';
        $statusFilter = $_GET['statusFilter'] ?? 'all';
        $typeArreteFilter = $_GET['typeArreteFilter'] ?? '';

        $params = [];

        // IMPORTANT: l'ordre de ce tableau doit correspondre à l'ordre des colonnes DataTables
        // (en tenant compte des colonnes affichées qui ne sont pas directement mappées à une colonne SQL).
        // Index DataTables -> colonne SQL utilisée pour le tri :
        // 0: # (non orderable)                -> n/a
        // 1: Etat (badge) (non orderable)     -> n/a
        // 2: Téléopérateur                    -> idTeleoperateur
        // 3: Numéro                           -> numeroImmeuble
        // 4: Nom immeuble syndical            -> nomImmeubleSyndic
        // 5: Département                      -> departement
        // 6: Adresse                          -> adresse
        // 7: Ville                            -> ville
        // 8: Code postal                      -> codePostal
        // 9: Numéro immatriculation           -> numeroImmatriculation
        // 10: Nombre de lots                  -> nbLots
        // 11: Arrêtés                         -> nbArretes (alias calculé dans la requête)
        // 12: Latitude                        -> latitude
        // 13: Longitude                       -> longitude
        // 14: Actions (non orderable)         -> n/a
        $columns = [
            'idImmeuble',            // 0 (non utilisé directement, colonne # non orderable)
            'statusCampagneCB',      // 1 (colonne Etat, non orderable côté DataTables)
            'idTeleoperateur',       // 2
            'numeroImmeuble',        // 3
            'nomImmeubleSyndic',     // 4
            'departement',           // 5
            'adresse',               // 6
            'ville',                 // 7
            'codePostal',            // 8
            'numeroImmatriculation', // 9
            'nbLots',                // 10
            'nbArretes',             // 11 (alias dans le SELECT)
            'latitude',              // 12
            'longitude'              // 13
        ];

        $orderColumnIndex = isset($_GET['order'][0]['column']) ? intval($_GET['order'][0]['column']) : 0;
        $orderColumnName = $columns[$orderColumnIndex] ?? 'idImmeuble';
        $orderDirection = (isset($_GET['order'][0]['dir']) && $_GET['order'][0]['dir'] === 'asc') ? 'ASC' : 'DESC';

        $statusCodeMapping = [
            'attente' => '0',
            'prospection' => '1',
            'preparation' => '2',
            'validee' => '3',
            'terminee' => '4'
        ];

        $where = " WHERE 1=1";

        if ($statusFilter !== 'all' && isset($statusCodeMapping[$statusFilter])) {
            $where .= " AND statusCampagneCB = :statusFilter";
            $params[':statusFilter'] = $statusCodeMapping[$statusFilter];
        }

        // Filtre par type d'arrêté
        if (!empty($typeArreteFilter)) {
            $where .= " AND EXISTS (
                SELECT 1 
                FROM wbccgroup_arrete_immeuble ai
                INNER JOIN wbccgroup_arrete a ON ai.idArreteF = a.idArrete
                WHERE ai.idImmeubleF = wbccgroup_immeuble.idImmeuble
                AND a.typeArrete = :typeArreteFilter
            )";
            $params[':typeArreteFilter'] = $typeArreteFilter;
        }

        $db->query("SELECT COUNT(idImmeuble) as nb FROM wbccgroup_immeuble");
        $totalRecords = $db->single()->nb;

        // FILTRE DYNAMIQUE (filtres avancés)
        $filters = $_GET['filters'] ?? [];
        if (!empty($filters)) {
            $filterHelper = new FilterHelper($filters, [], []);
            $filterHelper->build();
            $where .= " " . str_replace(" WHERE 1 ", "", $filterHelper->getWhere());
            $params = array_merge($params, $filterHelper->getParams());
        }

        $statusCounts = [
            'prospection' => 0,
            'preparation' => 0,
            'attente' => 0,
            'validee' => 0,
            'terminee' => 0,
            'all' => $totalRecords
        ];

        $db->query("SELECT statusCampagneCB, COUNT(*) as count FROM wbccgroup_immeuble GROUP BY statusCampagneCB");
        $countResults = $db->resultSet();

        $codeToKeyMapping = [
            '0' => 'attente',
            '1' => 'prospection',
            '2' => 'preparation',
            '3' => 'validee',
            '4' => 'terminee'
        ];

        foreach ($countResults as $countRow) {
            $code = $countRow->statusCampagneCB ?? '';
            if (isset($codeToKeyMapping[$code])) {
                $statusCounts[$codeToKeyMapping[$code]] = intval($countRow->count);
            }
        }

        if (!empty($search)) {
            $where .= " AND (
                nomImmeubleSyndic LIKE :search 
                OR adresse LIKE :search 
                OR ville LIKE :search 
                OR codePostal LIKE :search 
                OR numeroImmeuble LIKE :search 
                OR numeroImmatriculation LIKE :search
                OR departement LIKE :search
            )";
            $params[':search'] = '%' . $search . '%';
        }

        $db->query("SELECT COUNT(idImmeuble) as nb FROM wbccgroup_immeuble $where");
        foreach ($params as $key => $val) {
            $db->bind($key, $val, null);
        }
        $filteredRecords = $db->single()->nb;

        // Compter les arrêtés par immeuble avec sous-requête corrélée
        $query = "SELECT *, 
                         (SELECT COUNT(DISTINCT ai.idArreteF) 
                          FROM wbccgroup_arrete_immeuble ai 
                          WHERE ai.idImmeubleF = wbccgroup_immeuble.idImmeuble) as nbArretes
                  FROM wbccgroup_immeuble 
                  $where 
                  ORDER BY $orderColumnName $orderDirection 
                  LIMIT $start, $length";
        $db->query($query);
        foreach ($params as $key => $val) {
            $db->bind($key, $val, null);
        }
        $result = $db->resultSet();

        $data = [];
        foreach ($result as $row) {
            $teleoperateur = null;
            if (!empty($row->idTeleoperateur)) {
                $teleoperateur = $CampagneCb->getUserById($row->idTeleoperateur);
            }

            // Si nomImmeubleSyndic est vide, utiliser adresse + codePostal
            $nomImmeuble = $row->nomImmeubleSyndic ?? '';
            if (empty(trim($nomImmeuble))) {
                $adresse = trim($row->adresse ?? '');
                $codePostal = trim($row->codePostal ?? '');
                if (!empty($adresse) && !empty($codePostal)) {
                    $nomImmeuble = $adresse . ', ' . $codePostal;
                } elseif (!empty($adresse)) {
                    $nomImmeuble = $adresse;
                }
            }

            $data[] = [
                'idImmeuble' => $row->idImmeuble,
                'statusCampagneCB' => $row->statusCampagneCB ?? '',
                'teleoperateur' => $teleoperateur,
                'numeroImmeuble' => $row->numeroImmeuble ?? '',
                'nomImmeubleSyndic' => $nomImmeuble,
                'departement' => $row->departement ?? '',
                'adresse' => $row->adresse ?? '',
                'ville' => $row->ville ?? '',
                'codePostal' => $row->codePostal ?? '',
                'numeroImmatriculation' => $row->numeroImmatriculation ?? '',
                'nbLots' => $row->nbLots ?? '',
                'nbArretes' => intval($row->nbArretes ?? 0),
                'latitude' => $row->latitude ?? '',
                'longitude' => $row->longitude ?? ''
            ];
        }

        echo json_encode([
            "draw" => $draw,
            "recordsTotal" => $totalRecords,
            "recordsFiltered" => $filteredRecords,
            "statusCounts" => $statusCounts,
            "data" => $data
        ]);
    }

    if ($action === "listArretesDataTable") {
        // Purger tout buffer accidentel avant de produire le JSON
        if (ob_get_level() > 0) ob_clean();
        header('Content-Type: application/json; charset=utf-8');

        $draw = intval($_GET['draw'] ?? 1);
        $start = intval($_GET['start'] ?? 0);
        $length = intval($_GET['length'] ?? 25);
        $search = $_GET['search']['value'] ?? '';

        $params = [];

        // Colonnes V2 sur wbccgroup_arrete (migration sprint 1) — absentes sur certaines bases
        $wbccV2ColsOk = false;
        try {
            $db->query("
                SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'wbccgroup_arrete'
                  AND COLUMN_NAME IN ('pipeline_step','urgence_score','anciennete_bucket')
            ");
            $v2Hits = [];
            foreach ($db->resultSet() as $o) {
                $nm = isset($o->COLUMN_NAME) ? (string)$o->COLUMN_NAME : (isset($o->column_name) ? (string)$o->column_name : '');
                if ($nm !== '') {
                    $v2Hits[$nm] = true;
                }
            }
            $wbccV2ColsOk = isset($v2Hits['pipeline_step'], $v2Hits['urgence_score'], $v2Hits['anciennete_bucket']);
        } catch (Exception $e) {
            $wbccV2ColsOk = false;
        }

        $selectV2 = $wbccV2ColsOk
            ? "a.pipeline_step, a.urgence_score, a.anciennete_bucket"
            : "NULL AS pipeline_step, NULL AS urgence_score, NULL AS anciennete_bucket";

        // Colonnes DataTables (doivent correspondre à l'ordre d'affichage)
        $columns = [
            'idArrete',            // # (non orderable)
            'idArrete',            // Actions (non orderable)
            'numeroArrete',
            'titreArrete',
            'typeArrete',
            'dateArrete',
            'departementArrete',   // Département
            'communeArrete',       // Commune
            'autoriteEmettrice',   // Autorité émettrice
            'immeubles',
            'dateCreation',
            'pipeline_step',       // V2 — Étape pipeline
            'urgence_score',       // V2 — Score urgence
            'anciennete_bucket',   // V2 — Ancienneté
            'idArrete',            // Source / PDF (non orderable)
        ];

        $orderColumnIndex = isset($_GET['order'][0]['column']) ? intval($_GET['order'][0]['column']) : 0;
        $orderColumnName = $columns[$orderColumnIndex] ?? 'dateArrete';
        $orderDirection = (isset($_GET['order'][0]['dir']) && $_GET['order'][0]['dir'] === 'asc') ? 'ASC' : 'DESC';

        $baseWhere = " WHERE 1=1 ";
        $where = $baseWhere;

        // Total non filtré (uniquement etatArrete, sans filtre statut/recherche/filtre avancé)
        try {
            $db->query("SELECT COUNT(a.idArrete) as nb FROM wbccgroup_arrete a $baseWhere");
            $totalRecords = intval(($db->single()->nb ?? 0));
        } catch (Exception $e) {
            echo json_encode([
                "draw" => $draw,
                "recordsTotal" => 0,
                "recordsFiltered" => 0,
                "data" => []
            ]);
            exit;
        }

        // FILTRE DYNAMIQUE (filtres avancés) - sur la table wbccgroup_arrete uniquement
        $filters = $_GET['filters'] ?? [];
        if (!empty($filters)) {
            // Préfixer les colonnes avec 'a.' pour correspondre à l'alias de la requête
            $prefixedFilters = [];
            foreach ($filters as $filter) {
                $col = $filter['column'] ?? '';
                // Ne pas préfixer si c'est déjà préfixé ou si c'est une colonne calculée
                if (!empty($col) && strpos($col, '.') === false) {
                    $filter['column'] = 'a.' . $col;
                }
                $prefixedFilters[] = $filter;
            }

            $filterHelper = new FilterHelper($prefixedFilters, [], []);
            $filterHelper->build();
            $where .= " " . str_replace(" WHERE 1 ", "", $filterHelper->getWhere());
            $params = array_merge($params, $filterHelper->getParams());
        }

        // Filtres géographiques (sélecteurs : région, département, commune)
        $geoRegion  = trim($_GET['geo_region'] ?? '');
        $geoDept    = trim($_GET['geo_departement'] ?? '');
        $geoCommune = trim($_GET['geo_commune'] ?? '');

        // Filtre département / région : libellés officiels via geo.api.gouv.fr (comme geoApi.php)
        if (!empty($geoDept)) {
            $resolved = wbcc_geo_departement_nom_from_code($geoDept);
            $where .= " AND a.departementArrete = :geoDept";
            $params[':geoDept'] = $resolved ?? $geoDept;
        } elseif (!empty($geoRegion)) {
            $deptNoms = wbcc_geo_departement_noms_for_region($geoRegion);
            if (!empty($deptNoms)) {
                $placeholders = [];
                foreach ($deptNoms as $idx => $name) {
                    $ph = ':geoRegDept' . $idx;
                    $placeholders[] = $ph;
                    $params[$ph] = $name;
                }
                $where .= " AND a.departementArrete IN (" . implode(',', $placeholders) . ")";
            }
        }
        if (!empty($geoCommune)) {
            $where .= " AND a.communeArrete = :geoCommune";
            $params[':geoCommune'] = $geoCommune;
        }

        // Sous-requête d'agrégation des immeubles liés à chaque arrêté (évite GROUP BY / ONLY_FULL_GROUP_BY)
        $immeublesJoin = "
            LEFT JOIN (
                SELECT
                    ai.idArreteF AS arrete_id,
                    SUBSTRING_INDEX(
                        GROUP_CONCAT(
                            DISTINCT CONCAT(
                                i.idImmeuble, ':',
                                COALESCE(i.adresse, ''), ':',
                                COALESCE(i.codePostal, ''), ':',
                                COALESCE(i.ville, '')
                            )
                            ORDER BY i.idImmeuble SEPARATOR '||'
                        ),
                        '||',
                        1
                    ) AS immeubles,
                    MIN(i.idImmeuble) AS immeuble_sort
                FROM wbccgroup_arrete_immeuble ai
                LEFT JOIN wbccgroup_immeuble i ON i.idImmeuble = ai.idImmeubleF
                GROUP BY ai.idArreteF
            ) im ON im.arrete_id = a.idArrete
        ";

        // Recherche
        if (!empty($search)) {
            $where .= " AND (
                a.numeroArrete LIKE :search
                OR a.titreArrete LIKE :search
                OR a.typeArrete LIKE :search
                OR a.departementArrete LIKE :search
                OR a.communeArrete LIKE :search
                OR a.autoriteEmettrice LIKE :search
                OR im.immeubles LIKE :search
            )";
            $params[':search'] = '%' . $search . '%';
        }

        // Total filtré (try/catch pour éviter HTTP 500 si table de jointure manque)
        try {
            $db->query("SELECT COUNT(DISTINCT a.idArrete) as nb FROM wbccgroup_arrete a $immeublesJoin $where");
            foreach ($params as $key => $val) {
                $db->bind($key, $val, null);
            }
            $row = $db->single();
            $filteredRecords = intval(($row && isset($row->nb)) ? $row->nb : 0);
        } catch (Exception $e) {
            $filteredRecords = 0;
            // Fallback : pas de jointure immeubles → COUNT direct sur arrete
            try {
                $db->query("SELECT COUNT(a.idArrete) as nb FROM wbccgroup_arrete a $where");
                foreach ($params as $key => $val) {
                    $db->bind($key, $val, null);
                }
                $row = $db->single();
                $filteredRecords = intval(($row && isset($row->nb)) ? $row->nb : 0);
            } catch (Exception $e2) {
                $filteredRecords = 0;
            }
        }

        // Données paginées
        $select = "a.idArrete,
                   a.numeroArrete,
                   a.titreArrete,
                   a.typeArrete,
                   a.dateArrete,
                   a.departementArrete,
                   a.communeArrete,
                   a.autoriteEmettrice,
                   a.urlSource,
                   a.dateCreation,
                   im.immeubles,
                   $selectV2";

        if ($orderColumnName === 'immeubles') {
            $orderExpr = "im.immeuble_sort";
        } elseif (!$wbccV2ColsOk && in_array($orderColumnName, ['pipeline_step', 'urgence_score', 'anciennete_bucket'], true)) {
            $orderExpr = "a.dateArrete";
        } else {
            $orderExpr = "a." . $orderColumnName;
        }

        $query = "SELECT $select
                  FROM wbccgroup_arrete a
                  $immeublesJoin
                  $where
                  ORDER BY $orderExpr $orderDirection
                  LIMIT $start, $length";

        try {
            $db->query($query);
            foreach ($params as $key => $val) {
                $db->bind($key, $val, null);
            }
            $result = $db->resultSet();
        } catch (Exception $e) {
            // Fallback : retry sans la jointure immeubles (table manquante ?)
            $result = [];
            try {
                $simpleQuery = "SELECT $select FROM wbccgroup_arrete a $where ORDER BY a.dateArrete $orderDirection LIMIT $start, $length";
                // Remplacer im.immeubles par NULL dans le SELECT pour éviter erreur de référence
                $simpleQuery = str_replace('im.immeubles', "NULL AS immeubles", $simpleQuery);
                $simpleQuery = str_replace('im.immeuble_sort', "a.idArrete", $simpleQuery);
                $db->query($simpleQuery);
                foreach ($params as $key => $val) {
                    $db->bind($key, $val, null);
                }
                $result = $db->resultSet();
            } catch (Exception $e2) {
                if (ob_get_level() > 0) ob_clean();
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    "draw" => $draw,
                    "recordsTotal" => 0,
                    "recordsFiltered" => 0,
                    "data" => [],
                    "error" => "Erreur SQL : " . $e->getMessage(),
                ]);
                exit;
            }
        }

        $data = [];
        foreach ($result as $row) {
            $data[] = [
                'idArrete'          => $row->idArrete,
                'numeroArrete'      => $row->numeroArrete ?? '',
                'titreArrete'       => $row->titreArrete ?? '',
                'typeArrete'        => $row->typeArrete ?? '',
                'dateArrete'        => $row->dateArrete ?? '',
                'departementArrete' => $row->departementArrete ?? '',
                'communeArrete'     => $row->communeArrete ?? '',
                'autoriteEmettrice' => $row->autoriteEmettrice ?? '',
                'dateCreation'      => $row->dateCreation ?? '',
                'urlSource'         => $row->urlSource ?? '',
                'immeubles'         => $row->immeubles ?? '',
                // Colonnes V2 pipeline
                'pipeline_step'     => $row->pipeline_step ?? null,
                'urgence_score'     => isset($row->urgence_score) ? intval($row->urgence_score) : null,
                'anciennete_bucket' => $row->anciennete_bucket ?? null,
            ];
        }

        if (ob_get_level() > 0) ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            "draw" => $draw,
            "recordsTotal" => $totalRecords,
            "recordsFiltered" => $filteredRecords,
            "data" => $data
        ]);
        exit;
    }

    if ($action === "getArretesByContact") {
        $idContact = $_GET['idContact'] ?? null;
        if (empty($idContact)) {
            echo json_encode([]);
            exit;
        }
        try {
            $roleContactSel = wbccContactImmeubleRoleSelectSql($db);
            $db->query("
                SELECT DISTINCT
                    a.idArrete,
                    a.numeroArrete,
                    a.titreArrete,
                    a.typeArrete,
                    a.dateArrete,
                    a.departementArrete,
                    a.communeArrete,
                    a.autoriteEmettrice,
                    a.urlSource,
                    a.pdfPath,
                    a.dateCreation,
                    i.idImmeuble,
                    CONCAT(COALESCE(i.adresse,''), IF(i.codePostal IS NOT NULL AND i.codePostal != '', CONCAT(' ', i.codePostal), ''), IF(i.ville IS NOT NULL AND i.ville != '', CONCAT(' ', i.ville), '')) AS adresseImmeuble,
                    {$roleContactSel}
                FROM wbccgroup_contact_immeuble ci
                INNER JOIN wbccgroup_immeuble i ON i.idImmeuble = ci.idImmeubleF
                INNER JOIN wbccgroup_arrete_immeuble ai ON ai.idImmeubleF = i.idImmeuble
                INNER JOIN wbccgroup_arrete a ON a.idArrete = ai.idArreteF
                WHERE ci.idContactF = :idContact
                ORDER BY a.dateArrete DESC, a.idArrete DESC
            ");
            $db->bind(':idContact', $idContact);
            echo json_encode($db->resultSet());
        } catch (Exception $e) {
            echo json_encode([]);
        }
        exit;
    }

    if ($action === "getArretesByCompany") {
        $idCompany = $_GET['idCompany'] ?? null;
        if (empty($idCompany)) {
            echo json_encode([]);
            exit;
        }
        try {
            $roleCompanySel = wbccCompanyImmeubleRoleSelectSql($db);
            $db->query("
                SELECT DISTINCT
                    a.idArrete,
                    a.numeroArrete,
                    a.titreArrete,
                    a.typeArrete,
                    a.dateArrete,
                    a.departementArrete,
                    a.communeArrete,
                    a.autoriteEmettrice,
                    a.urlSource,
                    a.pdfPath,
                    a.dateCreation,
                    i.idImmeuble,
                    CONCAT(COALESCE(i.adresse,''), IF(i.codePostal IS NOT NULL AND i.codePostal != '', CONCAT(' ', i.codePostal), ''), IF(i.ville IS NOT NULL AND i.ville != '', CONCAT(' ', i.ville), '')) AS adresseImmeuble,
                    {$roleCompanySel}
                FROM wbccgroup_company_immeuble coi
                INNER JOIN wbccgroup_immeuble i ON i.idImmeuble = coi.idImmeubleF
                INNER JOIN wbccgroup_arrete_immeuble ai ON ai.idImmeubleF = i.idImmeuble
                INNER JOIN wbccgroup_arrete a ON a.idArrete = ai.idArreteF
                WHERE coi.idCompanyF = :idCompany
                ORDER BY a.dateArrete DESC, a.idArrete DESC
            ");
            $db->bind(':idCompany', $idCompany);
            echo json_encode($db->resultSet());
        } catch (Exception $e) {
            echo json_encode([]);
        }
        exit;
    }

    if ($action === "getArretesByImmeuble_withContacts") {
        // Retourne les arrêtés d'un immeuble avec les contacts/sociétés associés
        $idImmeuble = $_GET['idImmeuble'] ?? null;
        if (empty($idImmeuble)) {
            echo json_encode([]);
            exit;
        }
        try {
            $ciRoleSql = wbccContactImmeubleRoleExprSql($db);
            $coiRoleSql = wbccCompanyImmeubleRoleExprSql($db);
            $db->query("
                SELECT 
                    a.idArrete,
                    a.numeroArrete,
                    a.titreArrete,
                    a.typeArrete,
                    a.dateArrete,
                    a.departementArrete,
                    a.communeArrete,
                    a.autoriteEmettrice,
                    a.urlSource,
                    a.pdfPath,
                    a.dateCreation,
                    GROUP_CONCAT(DISTINCT CONCAT(c.idContact,':',COALESCE(c.prenom,''),' ',COALESCE(c.nom,''),':',{$ciRoleSql}) SEPARATOR '||') AS contacts,
                    GROUP_CONCAT(DISTINCT CONCAT(co.idCompany,':',COALESCE(co.name,''),':',{$coiRoleSql}) SEPARATOR '||') AS companies
                FROM wbccgroup_arrete_immeuble ai
                INNER JOIN wbccgroup_arrete a ON a.idArrete = ai.idArreteF
                LEFT JOIN wbccgroup_contact_immeuble ci ON ci.idImmeubleF = ai.idImmeubleF
                LEFT JOIN wbccgroup_contact c ON c.idContact = ci.idContactF
                LEFT JOIN wbccgroup_company_immeuble coi ON coi.idImmeubleF = ai.idImmeubleF
                LEFT JOIN wbccgroup_company co ON co.idCompany = coi.idCompanyF
                WHERE ai.idImmeubleF = :idImmeuble
                GROUP BY a.idArrete
                ORDER BY a.dateArrete DESC
            ");
            $db->bind(':idImmeuble', $idImmeuble);
            echo json_encode($db->resultSet());
        } catch (Exception $e) {
            echo json_encode([]);
        }
        exit;
    }

    /*  ── Fragment orphelin conservé pour référence ──
            FROM wbccgroup_arrete a
            LEFT JOIN wbccgroup_arrete_immeuble ai ON ai.idArreteF = a.idArrete
            LEFT JOIN wbccgroup_immeuble i  ON i.idImmeuble = ai.idImmeubleF
            LEFT JOIN wbccgroup_contact_immeuble ci ON ci.idImmeubleF = i.idImmeuble
            WHERE ci.idContactF = :idContact
            ORDER BY a.dateArrete DESC
    */

    // ══════════════════════════════════════════════════════════════════════
    // DOCUMENTS GÉNÉRÉS V2 — Validation humaine + courrier physique
    // ══════════════════════════════════════════════════════════════════════

    // ── GET : liste des documents générés pour un arrêté ─────────────────
    if ($action === "getDocumentsArrete") {
        $idArrete = intval($_GET['idArrete'] ?? 0);
        if (!$idArrete) {
            echo json_encode([]);
            exit;
        }
        try {
            $db->query("
                SELECT id, document_type, channel,
                       recipient_nom, recipient_role, recipient_email,
                       sujet, qa_score, qa_flags,
                       validation_humaine_requise, send_status,
                       created_at, updated_at
                FROM wbccgroup_document_genere
                WHERE idArreteF = :id
                ORDER BY created_at DESC
            ");
            $db->bind(':id', $idArrete);
            $rows = $db->resultSet();
            $result = [];
            foreach ($rows as $row) {
                $result[] = [
                    'id'                        => $row->id,
                    'document_type'             => $row->document_type,
                    'channel'                   => $row->channel,
                    'recipient_nom'             => $row->recipient_nom,
                    'recipient_role'            => $row->recipient_role,
                    'recipient_email'           => $row->recipient_email,
                    'sujet'                     => $row->sujet,
                    'qa_score'                  => $row->qa_score,
                    'qa_flags'                  => $row->qa_flags,
                    'validation_humaine_requise' => (bool)$row->validation_humaine_requise,
                    'send_status'               => $row->send_status,
                    'created_at'                => $row->created_at,
                    'updated_at'                => $row->updated_at,
                ];
            }
            echo json_encode($result);
        } catch (Exception $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit;
    }

    // ── GET : contenu complet d'un document ──────────────────────────────
    if ($action === "getDocumentContent") {
        $idDoc = intval($_GET['idDocument'] ?? 0);
        if (!$idDoc) {
            echo json_encode(['error' => 'idDocument manquant']);
            exit;
        }
        try {
            $db->query("
                SELECT id, document_type, channel, recipient_nom, recipient_email,
                       sujet, content_text, content_html,
                       qa_score, validation_humaine_requise, send_status
                FROM wbccgroup_document_genere WHERE id = :id
            ");
            $db->bind(':id', $idDoc);
            $row = $db->single();
            if (!$row) {
                echo json_encode(['error' => 'Document introuvable']);
                exit;
            }
            echo json_encode([
                'id'            => $row->id,
                'document_type' => $row->document_type,
                'channel'       => $row->channel,
                'recipient_nom' => $row->recipient_nom,
                'recipient_email' => $row->recipient_email,
                'sujet'         => $row->sujet,
                'content_text'  => $row->content_text,
                'content_html'  => $row->content_html,
                'qa_score'      => $row->qa_score,
                'validation_humaine_requise' => (bool)$row->validation_humaine_requise,
                'send_status'   => $row->send_status,
            ]);
        } catch (Exception $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit;
    }

    // ── POST : approuver un document (lever la validation humaine) ────────
    if ($action === "approveDocument") {
        $idDoc = intval($_POST['idDocument'] ?? $_GET['idDocument'] ?? 0);
        if (!$idDoc) {
            echo json_encode(['ok' => false, 'error' => 'idDocument manquant']);
            exit;
        }
        try {
            $db->query("
                UPDATE wbccgroup_document_genere
                SET validation_humaine_requise = 0,
                    send_status = 'approved',
                    updated_at  = NOW()
                WHERE id = :id
            ");
            $db->bind(':id', $idDoc);
            $db->execute();

            $db->query("UPDATE wbccgroup_activity SET isCleared = 'True', editDate = NOW() WHERE source = 'PIPELINE_V2' AND location LIKE :loc AND isCleared = 'False'");
            $db->bind(':loc', '%doc:' . $idDoc . '%');
            $db->execute();

            echo json_encode(['ok' => true, 'id' => $idDoc, 'send_status' => 'approved']);
        } catch (Exception $e) {
            echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }


    // ── POST : rejeter un document ────────────────────────────────────────
    if ($action === "rejectDocument") {
        $idDoc = intval($_POST['idDocument'] ?? $_GET['idDocument'] ?? 0);
        if (!$idDoc) {
            echo json_encode(['ok' => false, 'error' => 'idDocument manquant']);
            exit;
        }
        try {
            $db->query("
                UPDATE wbccgroup_document_genere
                SET send_status = 'rejected',
                    updated_at  = NOW()
                WHERE id = :id
            ");
            $db->bind(':id', $idDoc);
            $db->execute();

            $db->query("UPDATE wbccgroup_activity SET isCleared = 'True', editDate = NOW() WHERE source = 'PIPELINE_V2' AND location LIKE :loc AND isCleared = 'False'");
            $db->bind(':loc', '%doc:' . $idDoc . '%');
            $db->execute();

            echo json_encode(['ok' => true, 'id' => $idDoc, 'send_status' => 'rejected']);
        } catch (Exception $e) {
            echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    // ── GET : générer courrier PDF imprimable (entête + pied de page standards) ──
    if ($action === "downloadDocumentPdf") {
        $idDoc = intval($_GET['idDocument'] ?? 0);
        if (!$idDoc) {
            echo "idDocument manquant";
            exit;
        }
        try {
            $db->query("
                SELECT d.id, d.document_type, d.recipient_nom, d.recipient_role,
                       d.recipient_email, d.sujet, d.content_text,
                       a.numeroArrete, a.communeArrete, a.dateArrete
                FROM wbccgroup_document_genere d
                LEFT JOIN wbccgroup_arrete a ON a.idArrete = d.idArreteF
                WHERE d.id = :id
            ");
            $db->bind(':id', $idDoc);
            $row = $db->single();
            if (!$row) {
                echo "Document introuvable";
                exit;
            }

            $titre        = htmlspecialchars($row->sujet ?? 'Courrier');
            $destinataire = htmlspecialchars($row->recipient_nom ?? '');
            $recipRole    = htmlspecialchars($row->recipient_role ?? '');
            $contenu      = nl2br(htmlspecialchars($row->content_text ?? ''));
            $numArrete    = htmlspecialchars($row->numeroArrete ?? '');
            $commune      = htmlspecialchars($row->communeArrete ?? '');
            $dateArrete   = !empty($row->dateArrete) ? date('d/m/Y', strtotime($row->dateArrete)) : '';
            $today        = date('d/m/Y');
            $ref          = 'RYM-' . date('Y') . '-' . str_pad($row->id, 5, '0', STR_PAD_LEFT);
            $rolePart     = $recipRole ? "<br><em style='font-size:8.5pt;color:#666'>{$recipRole}</em>" : '';
            $communeDate  = $commune . ($dateArrete ? ' — ' . $dateArrete : '');

            $logoUrl = URLROOT . '/images/logo_rym_holding.jpg';

            $html = "<!DOCTYPE html>
<html lang='fr'><head>
<meta charset='UTF-8'><title>{$titre}</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Segoe UI',Arial,Helvetica,sans-serif;font-size:10.5pt;color:#1a1a1a;background:#fff}
.page{width:210mm;min-height:297mm;margin:0 auto;position:relative;padding-bottom:42mm}

/* ── EN-TÊTE ── */
.header{position:relative;padding:15mm 20mm 10mm 20mm;overflow:hidden}
.header-inner{display:flex;align-items:center;justify-content:space-between}
.header-logo img{height:50px;width:auto}
.header-title{font-size:16pt;font-weight:700;color:#0A1F44;letter-spacing:.3px}
.header-geo{position:absolute;top:0;right:0;width:120px;height:100%;overflow:hidden}
.header-geo .g1{position:absolute;top:-20px;right:-30px;width:140px;height:140px;
  background:linear-gradient(135deg,#1B3A6B 0%,#2E5EA6 100%);transform:rotate(25deg);opacity:.9}
.header-geo .g2{position:absolute;top:20px;right:-50px;width:120px;height:120px;
  background:linear-gradient(135deg,#4A7DC7 0%,#6FA3E0 100%);transform:rotate(25deg);opacity:.7}
.header-geo .g3{position:absolute;top:50px;right:-15px;width:80px;height:80px;
  background:linear-gradient(135deg,#A8C8E8 0%,#D0E4F5 100%);transform:rotate(25deg);opacity:.6}
.header-line{border:none;border-top:2.5px solid #0A1F44;margin:0 20mm}

/* ── INFOS RÉFÉRENCE ── */
.ref-band{display:flex;justify-content:space-between;padding:6mm 20mm 2mm 20mm;font-size:8.5pt;color:#444}
.ref-band .rl{font-size:7.5pt;text-transform:uppercase;letter-spacing:.5px;color:#888}
.ref-band .rv{font-size:9pt;font-weight:600;color:#0A1F44}

/* ── BANDEAU OBJET ── */
.objet-band{background:#0A1F44;color:#fff;padding:7px 20mm;
  font-size:10pt;font-weight:600;letter-spacing:.2px}

/* ── CORPS ── */
.body-wrap{padding:8mm 20mm 8mm 20mm}
.dest-block{float:right;width:62mm;border:1px solid #ccc;
  padding:8px 10px;font-size:9pt;line-height:1.5;margin-bottom:8mm}
.dest-block .dl{font-size:7.5pt;text-transform:uppercase;color:#888;
  border-bottom:1px solid #eee;padding-bottom:3px;margin-bottom:4px}
.date-lieu{margin-bottom:10mm;font-size:9.5pt;color:#444}
.corps{clear:both;line-height:1.65;text-align:justify;font-size:10.5pt}
.sig-block{margin-top:18mm;text-align:right;font-size:9.5pt}
.sig-block .sn{font-weight:700;color:#0A1F44}
.sig-block .st{font-size:8.5pt;color:#555}
.sig-line{border-bottom:1px solid #ccc;width:50mm;margin:15mm 0 3px auto}
.legal{background:#f8f8f8;border:1px solid #e0e0e0;padding:6px 10px;
  margin-top:12mm;font-size:7pt;color:#888;line-height:1.4;text-align:center}

/* ── PIED DE PAGE (fixe en bas de chaque page) ── */
.letterfoot{
  position:fixed;bottom:0;left:0;right:0;
  height:38mm;background:#fff;overflow:hidden
}
.foot-geo{position:absolute;bottom:0;left:0;width:140px;height:100%;overflow:hidden}
.foot-geo .g1{position:absolute;bottom:-30px;left:-40px;width:150px;height:150px;
  background:linear-gradient(135deg,#4A7DC7 0%,#2E5EA6 100%);transform:rotate(25deg);opacity:.8}
.foot-geo .g2{position:absolute;bottom:-10px;left:10px;width:100px;height:100px;
  background:linear-gradient(135deg,#A8C8E8 0%,#6FA3E0 100%);transform:rotate(25deg);opacity:.6}
.foot-geo .g3{position:absolute;bottom:20px;left:-20px;width:80px;height:80px;
  background:linear-gradient(135deg,#1B3A6B 0%,#2E5EA6 100%);transform:rotate(25deg);opacity:.9}
.foot-line{position:absolute;top:0;left:20mm;right:20mm;border-top:2px solid #7A8BA6}
.foot-content{position:absolute;top:5mm;left:0;right:0;text-align:center;
  font-size:7.5pt;color:#666;line-height:1.6}
.foot-content .fc-line1{font-weight:400}
.foot-content .fc-line2{font-weight:400}
.foot-page{position:absolute;bottom:4mm;right:20mm;font-size:7.5pt;color:#888}

/* ── Barre impression (masquée à l'impression) ── */
.print-bar{background:#0A1F44;padding:10px 16px;text-align:center;display:flex;align-items:center;justify-content:center;gap:15px}
.print-bar button{background:#fff;color:#0A1F44;border:none;padding:8px 24px;
  border-radius:4px;font-weight:600;cursor:pointer;font-size:10pt}
.print-bar button:hover{background:#e8eef5}
.print-bar .ref-info{color:#a8c8e8;font-size:9pt}
@media print{.print-bar{display:none}.page{padding-bottom:42mm}}
</style>
</head>
<body>

<div class='print-bar'>
  <button onclick='window.print()'>🖨️ Imprimer / Exporter en PDF</button>
  <span class='ref-info'>Courrier prêt — Réf. {$ref}</span>
</div>

<div class='page'>

  <!-- EN-TÊTE -->
  <div class='header'>
    <div class='header-inner'>
      <div class='header-logo'>
        <img src='{$logoUrl}' alt='RYM HOLDING'>
      </div>
      <div class='header-title'>Courrier RYM Holding</div>
    </div>
    <div class='header-geo'>
      <div class='g1'></div>
      <div class='g2'></div>
      <div class='g3'></div>
    </div>
  </div>
  <hr class='header-line'>

  <!-- INFOS RÉFÉRENCE -->
  <div class='ref-band'>
    <div>
      <div class='rl'>Référence</div>
      <div class='rv'>{$ref}</div>
    </div>
    <div style='text-align:center'>
      <div class='rl'>Arrêté concerné</div>
      <div>N° {$numArrete} — {$communeDate}</div>
    </div>
    <div style='text-align:right'>
      <div class='rl'>Date</div>
      <div>Colombes, le {$today}</div>
    </div>
  </div>

  <!-- BANDEAU OBJET -->
  <div class='objet-band'>Objet : {$titre}</div>

  <!-- CORPS -->
  <div class='body-wrap'>

    <div class='dest-block'>
      <div class='dl'>Destinataire</div>
      <strong>{$destinataire}</strong>{$rolePart}
    </div>

    <div class='date-lieu'>Colombes, le {$today}</div>

    <div class='corps'>{$contenu}</div>

    <div class='sig-block'>
      <div class='sn'>RYM HOLDING</div>
      <div class='st'>Service Gestion des Arrêtés</div>
      <div class='sig-line'></div>
      <div style='font-size:7.5pt;color:#999'>Signature</div>
    </div>

    <div class='legal'>
      Ce courrier a été généré automatiquement par le système de gestion des arrêtés RYM HOLDING.
      Réf. {$ref} — Document confidentiel destiné au seul destinataire mentionné.
      Toute reproduction ou diffusion est interdite sans autorisation écrite.
    </div>

  </div><!-- /body-wrap -->

  <!-- PIED DE PAGE -->
  <div class='letterfoot'>
    <div class='foot-geo'>
      <div class='g1'></div>
      <div class='g2'></div>
      <div class='g3'></div>
    </div>
    <div class='foot-line'></div>
    <div class='foot-content'>
      <div class='fc-line1'>RYM HOLDING SAS AU CAPITAL DE 1 000 &euro; | Si&egrave;ge social : 218, rue de Bellevue &ndash; 92700 Colombes</div>
      <div class='fc-line2'>T&eacute;l. 06 95 49 73 49 | contact@rymholding.com | www.rymholding.com</div>
    </div>
    <div class='foot-page'>Page <span class='page-num'></span></div>
  </div>

</div>

<script>
(function(){
  var pn = document.querySelector('.page-num');
  if(pn) pn.textContent = '1';
})();
</script>
</body></html>";

            // Marquer comme prêt à imprimer
            $db->query("UPDATE wbccgroup_document_genere SET send_status='ready', updated_at=NOW() WHERE id=:id AND send_status IN ('draft','approved')");
            $db->bind(':id', $idDoc);
            $db->execute();

            header('Content-Type: text/html; charset=UTF-8');
            header('Content-Disposition: inline; filename="courrier_' . $idDoc . '.html"');
            echo $html;
        } catch (Exception $e) {
            echo "Erreur : " . $e->getMessage();
        }
        exit;
    }

    // ── POST : créer une tâche de validation dans wbccgroup_activity ───
    if ($action === "createDocValidationTask") {
        $idArrete     = intval($_POST['idArrete'] ?? 0);
        $idDocument   = intval($_POST['idDocument'] ?? 0);
        $recipientNom = trim($_POST['recipient_nom'] ?? '');
        $documentType = trim($_POST['document_type'] ?? '');
        $sujet        = trim($_POST['sujet'] ?? '');

        if (!$idArrete || !$idDocument) {
            echo json_encode(['ok' => false, 'error' => 'idArrete et idDocument requis']);
            exit;
        }

        try {
            $db->query("
                SELECT COUNT(*) AS cnt FROM wbccgroup_activity
                WHERE source = 'PIPELINE_V2'
                  AND location LIKE :loc
                  AND isCleared = 'False'
            ");
            $db->bind(':loc', '%doc:' . $idDocument . '%');
            $existing = $db->single();
            if ($existing && $existing->cnt > 0) {
                echo json_encode(['ok' => true, 'skipped' => true, 'message' => 'Tâche déjà existante']);
                exit;
            }

            $regarding = 'Valider : ' . ($sujet ?: $documentType);
            $location  = 'arrete:' . $idArrete . '|doc:' . $idDocument;
            $now       = date('Y-m-d H:i:s');
            $endTime   = date('Y-m-d H:i:s', strtotime('+3 days'));
            $numero    = date('YmdHis') . '99' . $idArrete . $idDocument . rand(1000, 9999);

            $db->query("SELECT idUtilisateur, login FROM wbcc_utilisateur WHERE etatUser = 1 ORDER BY idUtilisateur ASC LIMIT 1");
            $defaultUser = $db->single();
            $orgId   = $defaultUser ? $defaultUser->idUtilisateur : 4;
            $orgName = $defaultUser ? $defaultUser->login : 'Système';

            $db->query("
                INSERT INTO wbccgroup_activity
                    (numeroActivity, regarding, details, startTime, endTime,
                     createDate, editDate, location, isDeleted, source,
                     activityType, isCleared, codeActivity, nomContact, publie,
                     organizer, idOrganizer, planifierPar, IdPlanifierPar)
                VALUES
                    (:numero, :regarding, :details, :startTime, :endTime,
                     :createDate, :editDate, :location, 0, 'PIPELINE_V2',
                     'Validation Document', 'False', 99, :nomContact, 0,
                     :orgName, :orgId, :orgName2, :orgId2)
            ");
            $db->bind(':numero', $numero);
            $db->bind(':regarding', $regarding);
            $db->bind(':details', 'Document ' . $documentType . ' pour ' . $recipientNom . ' — Arrêté #' . $idArrete);
            $db->bind(':startTime', $now);
            $db->bind(':endTime', $endTime);
            $db->bind(':createDate', $now);
            $db->bind(':editDate', $now);
            $db->bind(':location', $location);
            $db->bind(':nomContact', $recipientNom);
            $db->bind(':orgName', $orgName);
            $db->bind(':orgId', $orgId);
            $db->bind(':orgName2', $orgName);
            $db->bind(':orgId2', $orgId);
            $db->execute();

            echo json_encode(['ok' => true, 'idArrete' => $idArrete, 'idDocument' => $idDocument]);
        } catch (Exception $e) {
            echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }
}
