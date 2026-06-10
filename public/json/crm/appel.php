<?php
header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: *');
header('Access-Control-Allow-Methods: *');

$rootPath = dirname(dirname(dirname(__DIR__)));
require_once "$rootPath/app/config/config.php";
require_once "$rootPath/app/libraries/Database.php";
require_once "$rootPath/app/libraries/Utils.php";
require_once "$rootPath/app/libraries/Model.php";
require_once "$rootPath/app/models/Campagne.php";
require_once "$rootPath/app/helpers/FilterHelper.php";

function crmAppelSecondsToDuration($totalSeconds): string
{
    $totalSeconds = (int) round((float) $totalSeconds);
    $hours = intdiv($totalSeconds, 3600);
    $minutes = intdiv($totalSeconds % 3600, 60);
    $seconds = $totalSeconds % 60;

    return $hours > 0
        ? sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds)
        : sprintf('%02d:%02d', $minutes, $seconds);
}

$db = new Database();

if (isset($_GET['action']) && $_GET['action'] === 'getAppelsDataTable') {
    if (($_GET['isAgentNonProd'] ?? '') === '1') {
        echo json_encode([
            'draw' => 0,
            'recordsTotal' => 0,
            'recordsFiltered' => 0,
            'data' => [],
            'stats' => []
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $draw   = (int) ($_GET['draw'] ?? 0);
    $start  = (int) ($_GET['start'] ?? 0);
    $length = (int) ($_GET['length'] ?? 10);

    $filters = [
        'dateDebut'   => $_GET['dateDebut'] ?? '',
        'dateFin'     => $_GET['dateFin'] ?? '',
        'exactDate'   => $_GET['exactDate'] ?? 0,
        'campaigns'   => $_GET['campaigns'] ?? '',
        'idAgents'    => $_GET['idAgents'] ?? '',
        'LoginName'   => $_GET['LoginName'] ?? '',
        'kpiFilter'   => $_GET['kpiFilter'] ?? '',
        'onlyNonZero' => $_GET['onlyNonZero'] ?? 0,
        'narFilter'   => $_GET['narCodeFilter'] ?? ($_GET['narFilter'] ?? ''),
    ];

    $campagneModel = new Campagne();
    $result = $campagneModel->getAllAppelsFiltre($filters);

    $recordsTotal = count($result['data']);
    $data = [];

    foreach ($result['data'] as $r) {
        $date = $r->dateDebutAppel ? DateTime::createFromFormat('Ymd', $r->dateDebutAppel)->format('d/m/Y') : '';
        $heure = $r->heure ? DateTime::createFromFormat('Hi', $r->heure)->format('H:i') : '';

        $data[] = [
            $r->numeroAppel ?? '',
            $r->indiceAppel ?? '',
            $r->codeAgent ?? '',
            ($r->FirstName ?? '') . ' ' . ($r->LastName ?? ''),
            $r->telephone ?? '',
            $r->dureeAppel ?? '',
            $date,
            $heure,
            $r->nomCampagne ?? '',
            $r->status ?? '',
            $r->statusIA ?? '',
            $r->dureeMiseEnAttente ?? '',
            $r->adherenceAuScript ?? '',
            $r->sentimentClient ?? '',
            $r->scoreEmpathie ?? '',
            $r->tauxHesitations ?? '',
            $r->objectionsGerees ?? '',
            $r->exactitudeInformations ?? '',
            $r->donneesSensibles ?? '',
            $r->RdvConfirme ?? '',
            $r->RappelPrecis ?? '',
            $r->interruptions ?? '',
            $r->latenceReponse ?? '',
            $r->vitesseElocution ?? '',
            $r->indiceStress ?? '',
            $r->detectionBruit ?? '',
            $r->aTransferer ?? '',
            $r->abandon ?? '',
            $r->mentionsLegales ?? '',
            $r->violationsConformite ?? '',
            $r->resume ?? '',
            $r->nomFichier ?? '',
            $r->idRecord ?? '',
            $r->Argued ?? '',
            $r->codeNar ?? '',
            $r->libelleNar ?? '',
        ];
    }

    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => $recordsTotal,
        'recordsFiltered' => $recordsTotal,
        'data' => $data,
        'stats' => $result['stats'] ?? []
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'getResultatsParCodeNar') {

    if (ob_get_level() > 0) {
        ob_clean();
    }
    try {
        $filters = [
            'dateDebut'   => $_GET['dateDebut'] ?? '',
            'dateFin'     => $_GET['dateFin'] ?? '',
            'exactDate'   => $_GET['exactDate'] ?? 0,
            'campaigns'   => $_GET['campaigns'] ?? '',
            'idAgents'    => $_GET['idAgents'] ?? '',
            'LoginName'   => $_GET['LoginName'] ?? '',
            'kpiFilter'   => $_GET['kpiFilter'] ?? '',
            'onlyNonZero' => $_GET['onlyNonZero'] ?? 0,
        ];

        $campagneModel = new Campagne();
        $result = $campagneModel->getResultatsParCodeNar($filters);

        $rows = [];
        foreach (($result['data'] ?? []) as $row) {
            if (is_object($row)) {
                $row = (array) $row;
            }

            $rows[] = [
                'code_nar'          => (string)($row['code_nar'] ?? ''),
                'libelle_nar'       => (string)($row['libelle_nar'] ?? ''),
                'description'       => (string)($row['description'] ?? ''),
                'total_appels'      => (int)($row['total_appels'] ?? 0),
                'rdv_confirmes'     => (int)($row['rdv_confirmes'] ?? 0),
                'appels_argumentes' => (int)($row['appels_argumentes'] ?? 0),
                'appels_aboutis'    => (int)($row['appels_aboutis'] ?? 0),
                'sentiment_positif' => (int)($row['sentiment_positif'] ?? 0),
                'sentiment_negatif' => (int)($row['sentiment_negatif'] ?? 0),
                'duree_total'       => (string)($row['duree_total'] ?? crmAppelSecondsToDuration((int)($row['duree_total_sec'] ?? 0))),
                'duree_total_sec'   => (int)($row['duree_total_sec'] ?? 0),
                'attente_total'     => (string)($row['attente_total'] ?? crmAppelSecondsToDuration((int)($row['attente_total_sec'] ?? 0))),
                'attente_total_sec' => (int)($row['attente_total_sec'] ?? 0),
            ];
        }

        echo json_encode([
            'draw'            => intval($_GET['draw'] ?? 1),
            'recordsTotal'    => count($rows),
            'recordsFiltered' => count($rows),
            'data'            => $rows,
        ], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        echo json_encode([
            'draw'            => intval($_GET['draw'] ?? 1),
            'recordsTotal'    => 0,
            'recordsFiltered' => 0,
            'data'            => [],
            'error'           => $e->getMessage(),
        ], JSON_UNESCAPED_UNICODE);
    }

    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'getFilteredAgents') {
    $filters = [
        'dateDebut' => $_GET['dateDebut'] ?? '',
        'dateFin' => $_GET['dateFin'] ?? '',
        'exactDate' => $_GET['exactDate'] ?? '',
        'campaigns' => $_GET['campaigns'] ?? '',
    ];

    $campagneModel = new Campagne();
    echo json_encode($campagneModel->getAgentsByFilters2($filters), JSON_UNESCAPED_UNICODE);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'getComptaDataTable') {
    $draw   = (int) ($_GET['draw'] ?? 0);
    $start  = (int) ($_GET['start'] ?? 0);
    $length = (int) ($_GET['length'] ?? 10);

    $filters = [
        'dateDebut'       => $_GET['dateDebut'] ?? '',
        'dateFin'         => $_GET['dateFin'] ?? '',
        'exactDate'       => $_GET['exactDate'] ?? 0,
        'campaign'        => $_GET['campaign'] ?? '',
        'idAgent'         => $_GET['idAgent'] ?? '',
        'LoginName'       => $_GET['LoginName'] ?? '',
        'filterStatusIA'  => $_GET['filterStatusIA'] ?? '',
        'filterCampaign'  => $_GET['filterCampaign'] ?? '',
        'onlyNonZero'     => $_GET['onlyNonZero'] ?? 0,
    ];

    $campagneModel = new Campagne();
    $result = $campagneModel->getAllComptaFiltre($filters);

    $recordsTotal = count($result['data']);
    $data = [];

    foreach ($result['data'] as $r) {
        $date = '';
        if (!empty($r->dateDebutAppel) && preg_match('/^\d{8}$/', $r->dateDebutAppel)) {
            $dt = DateTime::createFromFormat('Ymd', $r->dateDebutAppel);
            $date = $dt ? $dt->format('d/m/Y') : '';
        }

        $heure = '';
        if (!empty($r->heure)) {
            $h = preg_replace('/\D/', '', (string)$r->heure);
            if (strlen($h) >= 4) {
                $heure = substr($h, 0, 2) . ':' . substr($h, 2, 2);
            }
        }

        $data[] = [
            '',
            $r->indiceAppel ?? '',
            $r->codeAgent ?? '',
            trim(($r->FirstName ?? '') . ' ' . ($r->LastName ?? '')),
            $r->dureeAppel ?? '',
            $r->status ?? '',
            $r->statusIA ?? '',
            $date,
            $heure,
            $r->nomCampagne ?? '',
            (float)($r->coutAppel ?? 0),
            $r->resume ?? '',
            $r->nomFichier ?? '',
            $r->idRecord ?? ''
        ];
    }

    echo json_encode([
        'draw'            => $draw,
        'recordsTotal'    => $recordsTotal,
        'recordsFiltered' => $recordsTotal,
        'data'            => $data,
        'stats'           => $result['stats'] ?? [],
        'couts'           => $result['couts'] ?? [],
        'montantLatent'   => $result['montantLatent'] ?? 0,
        'montantReel'     => $result['montantReel'] ?? 0
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'getComptaDataTable2') {
    $draw   = (int) ($_GET['draw'] ?? 0);
    $start  = (int) ($_GET['start'] ?? 0);
    $length = (int) ($_GET['length'] ?? 10);

    $filters = [
        'dateDebut'       => $_GET['dateDebut'] ?? '',
        'dateFin'         => $_GET['dateFin'] ?? '',
        'exactDate'       => $_GET['exactDate'] ?? 0,
        'campaign'        => $_GET['campaign'] ?? '',
        'idAgent'         => $_GET['idAgent'] ?? '',
        'LoginName'       => $_GET['LoginName'] ?? '',
        'filterStatusIA'  => $_GET['filterStatusIA'] ?? '',
        'filterCampaign'  => $_GET['filterCampaign'] ?? '',
        'onlyNonZero'     => $_GET['onlyNonZero'] ?? 0,
    ];

    $campagneModel = new Campagne();
    $result = $campagneModel->getAllComptaFiltre($filters);

    $recordsTotal = count($result['data']);
    $data = [];

    foreach ($result['data'] as $r) {
        $date = $r->dateDebutAppel ? DateTime::createFromFormat('Ymd',  $r->dateDebutAppel)->format('d/m/Y') : '';
        $heure = $r->heure ? DateTime::createFromFormat('Hi',  $r->heure)->format('H:i') : '';

        $data[] = [
            $r->numeroAppel ?? '',
            $r->indiceAppel ?? '',
            $r->codeAgent ?? '',
            ($r->FirstName ?? '') . ' ' . ($r->LastName ?? ''),
            $r->dureeAppel ?? '',
            $r->status ?? '',
            $r->statusIA ?? '',
            $r->nomCampagne ?? '',
            $date,
            $heure,
            $r->coutAppel ?? 0,
            $r->resume ?? '',
            $r->nomFichier ?? '',
            $r->idRecord ?? ''
        ];
    }

    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => $recordsTotal,
        'recordsFiltered' => $recordsTotal,
        'data' => $data,
        'stats' => $result['stats'] ?? [],
        'couts' => $result['couts'] ?? [],
        'montantLatent' => $result['montantLatent'] ?? 0,
        'montantReel' => $result['montantReel'] ?? 0
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'getDetailsAppel') {
    if (isset($_GET['idRecord'])) {
        $idRecord = $_GET['idRecord'];

        $campagneModel = new Campagne();
        $result = $campagneModel->getDetailsAppel($idRecord);

        if ($result['success']) {
            echo json_encode([
                'success' => true,
                'data' => $result['data']
            ], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode([
                'success' => false,
                'message' => $result['message'] ?? 'Error retrieving call details.'
            ], JSON_UNESCAPED_UNICODE);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Call index (INDICE) is required.'
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'getAppelByContactOrCompany') {
    $idContact = $_GET['idContact'] ?? '';
    $idCompany = $_GET['idCompany'] ?? '';
    $typeRDV   = $_GET['typeRDV'] ?? '';

    if (empty($idContact) && empty($idCompany)) {
        echo json_encode([
            'success' => false,
            'message' => 'ID Contact ou ID Company requis'
        ]);
        exit;
    }

    if (empty($typeRDV)) {
        echo json_encode([
            'success' => false,
            'message' => 'Type RDV requis'
        ]);
        exit;
    }

    $campagneModel = new Campagne();
    $result = $campagneModel->getAppelByContactOrCompany(
        $idContact,
        $idCompany,
        $typeRDV
    );

    echo json_encode($result, JSON_UNESCAPED_UNICODE);
    exit;
}


// if ($_GET['action'] == "getAppelsDataTable") {
//     $draw = intval($_GET['draw']);
//     $start = intval($_GET['start']);
//     $length = intval($_GET['length']);
//     $search = ($_GET['search']['value']);
//     $isDeleted = $_GET['isDeleted'];
//     $params = [];
//     $columns = [
//         'idAppel',
//         'numeroAppel',
//         'numTelEmetteur',
//         'numTelRecepteur',
//         'dateDebutAppel',
//         'dateFinAppel',
//         'auteurAppel',
//         'idAuteurAppel',
//         'idCampagneF',
//         'idCompanyF',
//         'idContactF',
//         'idOpportunityF',
//         'sourceAppel',
//         'indiceAppel',
//         'typeAppel',
//         'dureeAppel',
//         'dureeConversation',
//         'firstAgent',
//         'lastAgent',
//         'nomCampagne',
//         'commentaireAppel'
//     ];

//     $orderColumnIndex = isset($_GET['order'][0]['column']) ? intval($_GET['order'][0]['column']) : 0;
//     $orderColumnName = $columns[$orderColumnIndex]; // correspond à ['id', 'name', 'email']
//     $orderDirection = (isset($_GET['order'][0]['dir']) && $_GET['order'][0]['dir'] === 'asc') ? 'ASC' : 'DESC';

//     // Sélection des colonnes nécessaires UNIQUEMENT
//     $select = "idAppel, numeroAppel, numTelEmetteur, numTelRecepteur, dateDebutAppel, dateFinAppel, auteurAppel,
//      idAuteurAppel, idCampagneF, idCompanyF, idContactF, idOpportunityF, sourceAppel, indiceAppel, typeAppel, dureeAppel,
//       dureeConversation, firstAgent, lastAgent, nomCampagne, commentaireAppel";
//     $filters = $_GET['filters'] ?? [];
//     $filterHelper = new FilterHelper($filters, [], []);
//     $filterHelper->build();

//     $where = $filterHelper->getWhere();
//     $params = $filterHelper->getParams();

//     $campagneModel = new Campagne();
//     $appels = $campagneModel->getAllAppels();
//     // $appels = $db->resultSet();
//     echo json_encode($appels);
// }