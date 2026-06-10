<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');

require_once "../../../app/config/config.php";
require_once "../../../app/libraries/Database.php";
require_once "../../../app/libraries/SMTP.php";
require_once "../../../app/libraries/PHPMailer.php";
require_once "../../../app/libraries/Role.php";
require_once "../../../app/libraries/Utils.php";
require_once "../../../app/libraries/Model.php";
require_once "../../../app/helpers/FilterHelper.php";
require_once "../../../app/models/ImmeubleGroup.php";
require_once "../../../app/models/ContactGroup.php";
require_once "../../../app/models/CompanyGroup.php";

$action = $_GET['action'] ?? '';

if (!function_exists('crmImmeubleJsonResponse')) {
    function crmImmeubleJsonResponse($success, $data = null, $message = '')
    {
        echo json_encode([
            'success' => (bool)$success,
            'data' => $data,
            'message' => $message
        ]);
        exit;
    }
}

if (!function_exists('crmImmeubleConnectedUserMeta')) {
    function crmImmeubleConnectedUserMeta()
    {
        $user = class_exists('Role') && method_exists('Role', 'connectedUser') ? Role::connectedUser() : null;
        return [
            'id' => $user->idUtilisateur ?? ($_POST['idAuteur'] ?? $_GET['idAuteur'] ?? 0),
            'name' => $user->fullName ?? ($_POST['auteur'] ?? $_GET['auteur'] ?? 'Système')
        ];
    }
}

if (!function_exists('crmImmeubleAddressText')) {
    function crmImmeubleAddressText($adresse, $codePostal = '', $ville = '')
    {
        return trim(implode(', ', array_filter([
            trim((string)$adresse),
            trim((string)$codePostal),
            trim((string)$ville)
        ])), ', ');
    }
}

if (!function_exists('crmImmeubleAddressCell')) {
    function crmImmeubleAddressCell($adresse, $codePostal = '', $ville = '', $latitude = '', $longitude = '')
    {
        $fullAddress = crmImmeubleAddressText($adresse, $codePostal, $ville);
        if ($fullAddress === '') {
            return '—';
        }

        $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($fullAddress);
        $streetViewUrl = (!empty($latitude) && !empty($longitude))
            ? 'https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=' . rawurlencode($latitude . ',' . $longitude)
            : 'https://www.google.com/maps?q=' . rawurlencode($fullAddress) . '&layer=c';

        return '<div class="d-flex flex-column">'
            . '<div>' . htmlspecialchars($fullAddress, ENT_QUOTES, 'UTF-8') . '</div>'
            . '<div class="mt-1">'
            . '<a class="btn btn-sm btn-outline-primary mr-1" target="_blank" rel="noopener" href="' . $mapsUrl . '" title="Google Maps"><i class="fas fa-map-marked-alt"></i></a>'
            . '<a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="' . $streetViewUrl . '" title="Street View"><i class="fas fa-street-view"></i></a>'
            . '</div>'
            . '</div>';
    }
}

if ($action === 'getImmeublesDataTable') {
    $db = new Database();
    $draw = intval($_GET['draw'] ?? 0);
    $start = intval($_GET['start'] ?? 0);
    $length = intval($_GET['length'] ?? 10);
    $search = ($_GET['search']['value'] ?? '');

    $params = [];
    $columns = ['idImmeuble', 'idImmeuble', 'adresse', 'codePostal', 'ville', 'mandatEnCours', 'nbLots', 'latitude', 'longitude'];

    $orderColumnIndex = isset($_GET['order'][0]['column']) ? intval($_GET['order'][0]['column']) : 0;
    $orderColumnName = $columns[$orderColumnIndex] ?? 'idImmeuble';
    $orderDirection = (isset($_GET['order'][0]['dir']) && $_GET['order'][0]['dir'] === 'asc') ? 'ASC' : 'DESC';

    $select = "idImmeuble, adresse, codePostal, ville, mandatEnCours, nbLots, latitude, longitude";
    $where = " WHERE 1 ";

    $db->query("SELECT COUNT(idImmeuble) as nb FROM wbccgroup_immeuble $where");
    $totalRecords = $db->single()->nb;

    $filters = $_GET['filters'] ?? [];
    $filterHelper = new FilterHelper($filters, [], []);
    $filterHelper->build();
    $where = $filterHelper->getWhere();
    $params = $filterHelper->getParams();

    if (!empty($search)) {
        $where .= " AND (adresse LIKE :search OR codePostal LIKE :search OR ville LIKE :search OR nbLots LIKE :search OR mandatEnCours LIKE :search OR numeroImmeuble LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }

    $db->query("SELECT COUNT(idImmeuble) as nb FROM wbccgroup_immeuble $where");
    foreach ($params as $key => $val) {
        $db->bind($key, $val, null);
    }
    $filteredRecords = $db->single()->nb;

    $query = "SELECT $select FROM wbccgroup_immeuble $where ORDER BY $orderColumnName $orderDirection LIMIT $start, $length";
    $db->query($query);
    foreach ($params as $key => $val) {
        $db->bind($key, $val, null);
    }
    $result = $db->resultSet();

    $data = [];
    foreach ($result as $row) {
        $data[] = [
            $row->idImmeuble,
            $row->idImmeuble,
            crmImmeubleAddressCell($row->adresse, $row->codePostal, $row->ville, $row->latitude, $row->longitude),
            $row->codePostal,
            $row->ville,
            $row->nbLots,
            $row->mandatEnCours,
            $row->latitude,
            $row->longitude
        ];
    }

    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => $totalRecords,
        'recordsFiltered' => $filteredRecords,
        'data' => $data
    ]);
    exit;
}

if ($action === 'findImmeubleById') {
    $idImmeuble = (int)($_GET['id'] ?? 0);
    $immeubleGroup = new ImmeubleGroup();
    $immeuble = $immeubleGroup->findImmeubleById($idImmeuble);
    if (empty($immeuble)) {
        crmImmeubleJsonResponse(false, null, 'Immeuble introuvable.');
    }
    crmImmeubleJsonResponse(true, $immeuble, 'OK');
}

if ($action === 'searchImmeublesForLinking') {
    try {
        $search = trim($_GET['search'] ?? '');
        $contextType = trim($_GET['contextType'] ?? '');
        $contextId = (int)($_GET['contextId'] ?? 0);

        $immeubleGroup = new ImmeubleGroup();
        $immeubles = $immeubleGroup->searchImmeublesForLinking($search, $contextType, $contextId ?: null, 20);
        crmImmeubleJsonResponse(true, $immeubles, 'OK');
    } catch (Exception $e) {
        crmImmeubleJsonResponse(false, [], $e->getMessage());
    }
}

if ($action === 'resolveImmeubleByAddress') {
    try {
        $adresse = trim($_GET['adresse'] ?? '');
        $codePostal = trim($_GET['codePostal'] ?? '');
        $ville = trim($_GET['ville'] ?? '');
        $contextType = trim($_GET['contextType'] ?? '');
        $contextId = (int)($_GET['contextId'] ?? 0);

        $immeubleGroup = new ImmeubleGroup();
        $immeuble = $immeubleGroup->findBestMatchByAddress($adresse, $codePostal, $ville, $contextType, $contextId ?: null);
        if (!$immeuble) {
            crmImmeubleJsonResponse(false, null, 'Aucun immeuble CRM ne correspond à cette adresse.');
        }
        crmImmeubleJsonResponse(true, $immeuble, 'OK');
    } catch (Exception $e) {
        crmImmeubleJsonResponse(false, null, $e->getMessage());
    }
}

if ($action === 'getImmeublesByContext') {
    try {
        $contextType = trim($_GET['contextType'] ?? '');
        $contextId = (int)($_GET['contextId'] ?? 0);
        if (!in_array($contextType, ['contact', 'company'], true) || $contextId <= 0) {
            crmImmeubleJsonResponse(false, [], 'Contexte invalide.');
        }

        $immeubleGroup = new ImmeubleGroup();
        $immeubles = $immeubleGroup->getImmeublesByContextDetailed($contextType, $contextId);
        crmImmeubleJsonResponse(true, $immeubles, 'OK');
    } catch (Exception $e) {
        crmImmeubleJsonResponse(false, [], $e->getMessage());
    }
}

if ($action === 'linkImmeubleToContext') {
    try {
        $contextType = trim($_POST['contextType'] ?? $_GET['contextType'] ?? '');
        $contextId = (int)($_POST['contextId'] ?? $_GET['contextId'] ?? 0);
        $idImmeuble = (int)($_POST['idImmeuble'] ?? $_GET['idImmeuble'] ?? 0);
        $liaison = trim($_POST['liaison'] ?? $_GET['liaison'] ?? ($contextType === 'company' ? 'adresse' : 'coproprietaire'));

        if (!in_array($contextType, ['contact', 'company'], true) || $contextId <= 0 || $idImmeuble <= 0) {
            crmImmeubleJsonResponse(false, null, 'Paramètres invalides.');
        }

        $immeubleGroup = new ImmeubleGroup();
        $contactModel = new ContactGroup();
        $companyModel = new CompanyGroup();
        $immeuble = $immeubleGroup->findImmeubleById($idImmeuble);
        if (!$immeuble) {
            crmImmeubleJsonResponse(false, null, 'Immeuble introuvable.');
        }

        if ($contextType === 'contact') {
            $context = $contactModel->findById($contextId);
            if (!$context) {
                crmImmeubleJsonResponse(false, null, 'Contact introuvable.');
            }
            $saved = $immeubleGroup->saveContactImmeuble($contextId, $idImmeuble, $liaison, false);
            $contextLabel = trim(($context->prenom ?? '') . ' ' . ($context->nom ?? ''));
            $historyContactId = $contextId;
            $historyCompanyId = '';
        } else {
            $context = $companyModel->findById($contextId);
            if (!$context) {
                crmImmeubleJsonResponse(false, null, 'Société introuvable.');
            }
            $saved = $immeubleGroup->saveCompanyImmeuble($contextId, $idImmeuble, $liaison, false);
            $contextLabel = $context->name ?? ('#' . $contextId);
            $historyContactId = '';
            $historyCompanyId = $contextId;
        }

        if (!$saved) {
            crmImmeubleJsonResponse(false, null, 'Association impossible.');
        }

        $user = crmImmeubleConnectedUserMeta();
        createHistoriqueGroup(
            'Association ' . $contextType . ' / immeuble : ' . $contextLabel . ' ↔ ' . crmImmeubleAddressText($immeuble->adresse ?? '', $immeuble->codePostal ?? '', $immeuble->ville ?? '') . ' [' . $liaison . ']',
            $user['name'],
            $user['id'],
            $historyContactId,
            $historyCompanyId,
            $idImmeuble
        );

        crmImmeubleJsonResponse(true, null, 'Immeuble associé avec succès.');
    } catch (Exception $e) {
        crmImmeubleJsonResponse(false, null, $e->getMessage());
    }
}

if ($action === 'unlinkImmeubleFromContext') {
    try {
        $contextType = trim($_POST['contextType'] ?? $_GET['contextType'] ?? '');
        $contextId = (int)($_POST['contextId'] ?? $_GET['contextId'] ?? 0);
        $idImmeuble = (int)($_POST['idImmeuble'] ?? $_GET['idImmeuble'] ?? 0);
        $liaison = trim($_POST['liaison'] ?? $_GET['liaison'] ?? '');

        if (!in_array($contextType, ['contact', 'company'], true) || $contextId <= 0 || $idImmeuble <= 0) {
            crmImmeubleJsonResponse(false, null, 'Paramètres invalides.');
        }

        $immeubleGroup = new ImmeubleGroup();
        $contactModel = new ContactGroup();
        $companyModel = new CompanyGroup();
        $immeuble = $immeubleGroup->findImmeubleById($idImmeuble);

        if ($contextType === 'contact') {
            $context = $contactModel->findById($contextId);
            $removed = $immeubleGroup->removeContactImmeubleAssociation($contextId, $idImmeuble, $liaison);
            $contextLabel = $context ? trim(($context->prenom ?? '') . ' ' . ($context->nom ?? '')) : ('#' . $contextId);
            $historyContactId = $contextId;
            $historyCompanyId = '';
        } else {
            $context = $companyModel->findById($contextId);
            $removed = $immeubleGroup->removeCompanyImmeubleAssociation($contextId, $idImmeuble, $liaison);
            $contextLabel = $context->name ?? ('#' . $contextId);
            $historyContactId = '';
            $historyCompanyId = $contextId;
        }

        if (!$removed) {
            crmImmeubleJsonResponse(false, null, 'Dissociation impossible.');
        }

        $user = crmImmeubleConnectedUserMeta();
        createHistoriqueGroup(
            'Dissociation ' . $contextType . ' / immeuble : ' . $contextLabel . ' ↔ ' . ($immeuble ? crmImmeubleAddressText($immeuble->adresse ?? '', $immeuble->codePostal ?? '', $immeuble->ville ?? '') : ('#' . $idImmeuble)) . ($liaison !== '' ? ' [' . $liaison . ']' : ''),
            $user['name'],
            $user['id'],
            $historyContactId,
            $historyCompanyId,
            $idImmeuble
        );

        crmImmeubleJsonResponse(true, null, 'Immeuble dissocié avec succès.');
    } catch (Exception $e) {
        crmImmeubleJsonResponse(false, null, $e->getMessage());
    }
}

crmImmeubleJsonResponse(false, null, 'Action inconnue.');
