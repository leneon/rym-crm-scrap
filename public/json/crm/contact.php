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
require_once "../../../app/models/ContactGroup.php";
require_once "../../../app/models/ImmeubleGroup.php";
require_once "../../../app/models/CompanyGroup.php";

$action = isset($_GET['action']) ? $_GET['action'] : '';

if (!function_exists('crmContactJsonResponse')) {
    function crmContactJsonResponse($success, $data = null, $message = '')
    {
        echo json_encode([
            'success' => (bool)$success,
            'data' => $data,
            'message' => $message
        ]);
        exit;
    }
}

if (!function_exists('crmContactConnectedUserMeta')) {
    function crmContactConnectedUserMeta()
    {
        $user = class_exists('Role') && method_exists('Role', 'connectedUser') ? Role::connectedUser() : null;
        return [
            'id' => $user->idUtilisateur ?? ($_POST['idAuteur'] ?? $_GET['idAuteur'] ?? 0),
            'name' => $user->fullName ?? ($_POST['auteur'] ?? $_GET['auteur'] ?? 'Système')
        ];
    }
}

if (!function_exists('crmContactIsAdminUser')) {
    function crmContactIsAdminUser()
    {
        $sessionUser = (isset($_SESSION) && isset($_SESSION['connectedUser'])) ? $_SESSION['connectedUser'] : null;
        $user = class_exists('Role') && method_exists('Role', 'connectedUser') ? Role::connectedUser() : null;
        $user = $user ?: $sessionUser;

        if (!$user) {
            return false;
        }

        $roleValues = [];

        if (isset($user->role) && $user->role !== null && $user->role !== '') {
            $roleValues[] = (string)$user->role;
        }

        if (isset($user->idRole) && $user->idRole !== null && $user->idRole !== '') {
            $roleValues[] = (string)$user->idRole;
        }

        foreach ($roleValues as $roleValue) {
            if (in_array($roleValue, ['1', '2'], true)) {
                return true;
            }
        }

        return isset($user->role) && ((string)$user->role === '1' || (string)$user->role === '2');
    }
}


if (!function_exists('crmContactBuildAddressText')) {
    function crmContactBuildAddressText($adresse, $codePostal = '', $ville = '')
    {
        return trim(implode(', ', array_filter([
            trim((string)$adresse),
            trim((string)$codePostal),
            trim((string)$ville)
        ])), ', ');
    }
}

if (!function_exists('crmContactBuildAddressCell')) {
    function crmContactBuildAddressCell($adresse, $codePostal = '', $ville = '')
    {
        $fullAddress = crmContactBuildAddressText($adresse, $codePostal, $ville);
        if ($fullAddress === '') {
            return '—';
        }

        $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($fullAddress);
        $streetViewUrl = 'https://www.google.com/maps?q=' . rawurlencode($fullAddress) . '&layer=c';

        return '<div class="d-flex flex-column">'
            . '<div>' . htmlspecialchars($fullAddress, ENT_QUOTES, 'UTF-8') . '</div>'
            . '<div class="mt-1">'
            . '<a class="btn btn-sm btn-outline-primary mr-1" target="_blank" rel="noopener" href="' . $mapsUrl . '" title="Google Maps"><i class="fas fa-map-marked-alt"></i></a>'
            . '<a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="' . $streetViewUrl . '" title="Street View"><i class="fas fa-street-view"></i></a>'
            . '</div>'
            . '</div>';
    }
}


if (!function_exists('crmContactBindParams')) {
    function crmContactBindParams($db, array $params)
    {
        foreach ($params as $key => $val) {
            $db->bind($key, $val, null);
        }
    }
}

if (!function_exists('crmContactColumnExists')) {
    function crmContactColumnExists(string $tableName, string $columnName): bool
    {
        static $cache = [];
        $cacheKey = $tableName . '.' . $columnName;
        if (array_key_exists($cacheKey, $cache)) {
            return $cache[$cacheKey];
        }

        try {
            $db = new Database();
            $db->query("SHOW COLUMNS FROM {$tableName} LIKE :columnName");
            $db->bind(':columnName', $columnName);
            $cache[$cacheKey] = (bool)$db->single();
        } catch (Throwable $e) {
            $cache[$cacheKey] = false;
        }

        return $cache[$cacheKey];
    }
}

if ($action === 'searchCompaniesForLinking') {
    try {
        $search = trim($_GET['search'] ?? '');
        $idContact = (int)($_GET['idContact'] ?? 0);
        $contactModel = new ContactGroup();
        $companies = $contactModel->searchCompaniesForLinking($search, $idContact ?: null, 20);
        crmContactJsonResponse(true, $companies, 'OK');
    } catch (Exception $e) {
        crmContactJsonResponse(false, [], $e->getMessage());
    }
}

if ($action === 'linkCompanyToContact') {
    try {
        $idContact = (int)($_POST['idContact'] ?? $_GET['idContact'] ?? 0);
        $idCompany = (int)($_POST['idCompany'] ?? $_GET['idCompany'] ?? 0);
        if ($idContact <= 0 || $idCompany <= 0) {
            crmContactJsonResponse(false, null, 'Identifiants manquants.');
        }

        $contactModel = new ContactGroup();
        $companyModel = new CompanyGroup();
        $contact = $contactModel->findById($idContact);
        $company = $companyModel->findById($idCompany);
        if (!$contact || !$company) {
            crmContactJsonResponse(false, null, 'Contact ou société introuvable.');
        }

        $saved = $contactModel->linkContactToCompany($idContact, $idCompany);
        if (!$saved) {
            crmContactJsonResponse(false, null, 'Association impossible.');
        }

        $user = crmContactConnectedUserMeta();
        createHistoriqueGroup(
            'Association du contact ' . trim(($contact->prenom ?? '') . ' ' . ($contact->nom ?? '')) . ' à la société ' . ($company->name ?? ''),
            $user['name'],
            $user['id'],
            $idContact,
            $idCompany
        );

        crmContactJsonResponse(true, null, 'Société associée avec succès.');
    } catch (Exception $e) {
        crmContactJsonResponse(false, null, $e->getMessage());
    }
}

if ($action === 'unlinkCompanyFromContact') {
    try {
        $idContact = (int)($_POST['idContact'] ?? $_GET['idContact'] ?? 0);
        $idCompany = (int)($_POST['idCompany'] ?? $_GET['idCompany'] ?? 0);
        if ($idContact <= 0 || $idCompany <= 0) {
            crmContactJsonResponse(false, null, 'Identifiants manquants.');
        }

        $contactModel = new ContactGroup();
        $companyModel = new CompanyGroup();
        $contact = $contactModel->findById($idContact);
        $company = $companyModel->findById($idCompany);

        $removed = $contactModel->removeAssociation($idContact, $idCompany);
        if (!$removed) {
            crmContactJsonResponse(false, null, 'Dissociation impossible.');
        }

        $user = crmContactConnectedUserMeta();
        $contactLabel = $contact ? trim(($contact->prenom ?? '') . ' ' . ($contact->nom ?? '')) : ('#' . $idContact);
        $companyLabel = $company->name ?? ('#' . $idCompany);
        createHistoriqueGroup(
            'Dissociation du contact ' . $contactLabel . ' et de la société ' . $companyLabel,
            $user['name'],
            $user['id'],
            $idContact,
            $idCompany
        );

        crmContactJsonResponse(true, null, 'Société dissociée avec succès.');
    } catch (Exception $e) {
        crmContactJsonResponse(false, null, $e->getMessage());
    }
}



if ($action === 'getContactFilterOptions') {
    try {
        $db = new Database();
        $db->query("
            SELECT DISTINCT TRIM(statut) AS statut
            FROM wbccgroup_contact
            WHERE statut IS NOT NULL
              AND TRIM(statut) <> ''
            ORDER BY statut ASC
            LIMIT 150
        ");
        $rows = $db->resultSet();

        $statuts = [];
        foreach ($rows as $row) {
            $value = trim((string)($row->statut ?? ''));
            if ($value !== '') {
                $statuts[] = $value;
            }
        }

        crmContactJsonResponse(true, ['statuts' => $statuts], 'OK');
    } catch (Exception $e) {
        crmContactJsonResponse(false, ['statuts' => []], $e->getMessage());
    }
}

if ($action === 'getContactAutocomplete') {
    try {
        $db = new Database();
        $field = trim((string)($_GET['field'] ?? ''));
        $term = trim((string)($_GET['term'] ?? ''));
        $limit = intval($_GET['limit'] ?? 12);
        $limit = ($limit <= 0) ? 12 : min($limit, 20);

        $allowedFields = [
            'ville' => 'ville',
            'codePostal' => 'codePostal'
        ];

        if (!isset($allowedFields[$field]) || $term === '') {
            crmContactJsonResponse(true, [], 'OK');
        }

        $column = $allowedFields[$field];
        $params = [
            ':term' => $term . '%'
        ];
        $whereParts = [
            "{$column} IS NOT NULL",
            "TRIM({$column}) <> ''",
            "{$column} LIKE :term"
        ];

        $relatedCodePostal = trim((string)($_GET['codePostal'] ?? ''));
        $relatedVille = trim((string)($_GET['ville'] ?? ''));

        if ($field === 'ville' && $relatedCodePostal !== '') {
            $whereParts[] = "codePostal LIKE :relatedCodePostal";
            $params[':relatedCodePostal'] = $relatedCodePostal . '%';
        }

        if ($field === 'codePostal' && $relatedVille !== '') {
            $whereParts[] = "ville LIKE :relatedVille";
            $params[':relatedVille'] = $relatedVille . '%';
        }

        $sql = "
            SELECT DISTINCT {$column} AS value
            FROM wbccgroup_contact
            WHERE " . implode(' AND ', $whereParts) . "
            ORDER BY {$column} ASC
            LIMIT {$limit}
        ";

        $db->query($sql);
        crmContactBindParams($db, $params);
        $rows = $db->resultSet();

        $items = [];
        foreach ($rows as $row) {
            $value = trim((string)($row->value ?? ''));
            if ($value !== '') {
                $items[] = $value;
            }
        }

        crmContactJsonResponse(true, $items, 'OK');
    } catch (Exception $e) {
        crmContactJsonResponse(false, [], $e->getMessage());
    }
}

if ($action === "getContactsDataTable") {
    $db = new Database();
    $draw = intval($_GET['draw'] ?? 1);
    $start = max(0, intval($_GET['start'] ?? 0));
    $length = intval($_GET['length'] ?? 50);
    $length = ($length <= 0 || $length > 500) ? 1000000 : $length;

    $search = trim((string)($_GET['search']['value'] ?? ''));
    $quickSearch = trim((string)($_GET['quickSearch'] ?? $search));
    $canDeleteContact = crmContactIsAdminUser();

    $codePostalFilter = trim((string)($_GET['codePostalFilter'] ?? ''));
    $villeFilter = trim((string)($_GET['villeFilter'] ?? ''));
    $statutFilter = trim((string)($_GET['statutFilter'] ?? ''));
    $emailFilter = trim((string)($_GET['emailFilter'] ?? ''));
    $phoneFilter = trim((string)($_GET['phoneFilter'] ?? ''));
    $inactifTraitementColumnAvailable = crmContactColumnExists('wbccgroup_contact', 'inactif_traitement');

    $params = [];
    $columns = ['idContact', 'idContact', 'idContact', 'civilite', 'prenom', 'nom', 'tel', 'email', 'dateNaissance', 'adresse', 'codePostal', 'ville'];

    $orderColumnIndex = isset($_GET['order'][0]['column']) ? intval($_GET['order'][0]['column']) : 0;
    $orderColumnName = $columns[$orderColumnIndex] ?? 'idContact';
    $orderDirection = (isset($_GET['order'][0]['dir']) && strtolower($_GET['order'][0]['dir']) === 'asc') ? 'ASC' : 'DESC';

    $select = "idContact, prenom, nom, civilite, email, tel, adresse, codePostal, ville, dateNaissance, statut";
    $select .= $inactifTraitementColumnAvailable ? ", COALESCE(inactif_traitement, 0) AS inactif_traitement" : ", 0 AS inactif_traitement";

    $db->query("SELECT COUNT(idContact) AS nb FROM wbccgroup_contact");
    $totalRecords = intval($db->single()->nb ?? 0);

    $where = " WHERE 1 ";
    $filters = $_GET['filters'] ?? [];

    if (!empty($filters)) {
        $filterHelper = new FilterHelper($filters, [], []);
        $filterHelper->build();
        $where = $filterHelper->getWhere();
        $params = $filterHelper->getParams();
    }

    if ($codePostalFilter !== '') {
        $where .= " AND codePostal LIKE :contactCodePostalFilter";
        $params[':contactCodePostalFilter'] = $codePostalFilter . '%';
    }

    if ($villeFilter !== '') {
        $where .= " AND ville LIKE :contactVilleFilter";
        $params[':contactVilleFilter'] = $villeFilter . '%';
    }

    if ($statutFilter !== '') {
        $normalizedStatut = function_exists('mb_strtolower') ? mb_strtolower($statutFilter, 'UTF-8') : strtolower($statutFilter);
        $where .= " AND LOWER(TRIM(COALESCE(statut, ''))) = :contactStatutFilter";
        $params[':contactStatutFilter'] = $normalizedStatut;
    }

    if ($emailFilter === 'with') {
        $where .= " AND TRIM(COALESCE(email, '')) <> ''";
    } elseif ($emailFilter === 'without') {
        $where .= " AND TRIM(COALESCE(email, '')) = ''";
    }

    if ($phoneFilter === 'with') {
        $where .= " AND TRIM(COALESCE(tel, '')) <> ''";
    } elseif ($phoneFilter === 'without') {
        $where .= " AND TRIM(COALESCE(tel, '')) = ''";
    }

    if ($quickSearch !== '') {
        $where .= " AND (
            prenom LIKE :contactQuickSearch
            OR nom LIKE :contactQuickSearch
            OR tel LIKE :contactQuickSearch
            OR email LIKE :contactQuickSearch
            OR adresse LIKE :contactQuickSearch
            OR codePostal LIKE :contactQuickSearch
            OR ville LIKE :contactQuickSearch
            OR statut LIKE :contactQuickSearch
            OR jobtitle LIKE :contactQuickSearch
        )";
        $params[':contactQuickSearch'] = '%' . $quickSearch . '%';
    }

    $db->query("SELECT COUNT(idContact) AS nb FROM wbccgroup_contact {$where}");
    crmContactBindParams($db, $params);
    $filteredRecords = intval($db->single()->nb ?? 0);

    $query = "SELECT {$select} FROM wbccgroup_contact {$where} ORDER BY {$orderColumnName} {$orderDirection} LIMIT {$start}, {$length}";
    $db->query($query);
    crmContactBindParams($db, $params);
    $result = $db->resultSet();

    $data = [];
    foreach ($result as $row) {
        $actions = "<a type='button' rel='tooltip' title='Modifier'
                href='" . URLROOT . "/ContactGroup/contact/{$row->idContact}'
                class='btn btn-sm btn-outline-primary mx-1'>
                <i class='fas fa-edit'></i>
                </a>";

        if ($canDeleteContact) {
            $actions .= "<a type='button' rel='tooltip' title='Supprimer'
                href='" . URLROOT . "/ContactGroup/delete/{$row->idContact}'
                class='btn btn-sm btn-outline-danger mx-1'
                onclick=\"return confirm('Voulez-vous vraiment supprimer ce contact ?')\">
                <i class='fas fa-trash'></i>
                </a>";
        }

        $civilite = trim((string)($row->civilite ?? '')) !== '' ? htmlspecialchars((string)$row->civilite, ENT_QUOTES, 'UTF-8') : '—';
        $prenom = trim((string)($row->prenom ?? '')) !== '' ? htmlspecialchars((string)$row->prenom, ENT_QUOTES, 'UTF-8') : '—';
        $nom = trim((string)($row->nom ?? '')) !== '' ? htmlspecialchars((string)$row->nom, ENT_QUOTES, 'UTF-8') : '—';
        $isInactifTraitement = ((string)($row->inactif_traitement ?? '0') === '1');
        if ($isInactifTraitement && $nom !== '—') {
            $nom .= '<div class="small text-danger"><i class="fas fa-ban"></i> Inactif traitement</div>';
        }
        $telephone = trim((string)($row->tel ?? '')) !== '' ? htmlspecialchars((string)$row->tel, ENT_QUOTES, 'UTF-8') : '—';
        $email = trim((string)($row->email ?? '')) !== '' ? htmlspecialchars((string)$row->email, ENT_QUOTES, 'UTF-8') : '—';
        $dateNaissance = trim((string)($row->dateNaissance ?? '')) !== '' ? htmlspecialchars((string)$row->dateNaissance, ENT_QUOTES, 'UTF-8') : '—';
        $codePostal = trim((string)($row->codePostal ?? '')) !== '' ? htmlspecialchars((string)$row->codePostal, ENT_QUOTES, 'UTF-8') : '—';
        $ville = trim((string)($row->ville ?? '')) !== '' ? htmlspecialchars((string)$row->ville, ENT_QUOTES, 'UTF-8') : '—';

        $checkboxHtml = $isInactifTraitement
            ? '<input type="checkbox" onclick="onCheckOne()" name="checkOne" class="checkOne" value="' . (int)$row->idContact . '#' . htmlspecialchars((string)($row->email ?? ''), ENT_QUOTES, 'UTF-8') . '" disabled data-inactif-traitement="1" title="Contact inactif de traitement : exclu des sélections de masse">'
            : '<input type="checkbox" onclick="onCheckOne()" name="checkOne" class="checkOne" value="' . (int)$row->idContact . '#' . htmlspecialchars((string)($row->email ?? ''), ENT_QUOTES, 'UTF-8') . '">';

        $data[] = [
            $checkboxHtml,
            "",
            $actions,
            $civilite,
            $prenom,
            $nom,
            $telephone,
            $email,
            $dateNaissance,
            crmContactBuildAddressCell($row->adresse ?? '', $row->codePostal ?? '', $row->ville ?? ''),
            $codePostal,
            $ville,
        ];
    }

    echo json_encode([
        "draw" => $draw,
        "recordsTotal" => $totalRecords,
        "recordsFiltered" => $filteredRecords,
        "data" => $data
    ]);
}

if ($_GET['action'] === "saveContactGlobal") {
    $idContact   = $_POST['idContact']   ?? null;
    $civilite    = $_POST['civilite']    ?? ($_POST['civ'] ?? null);
    $prenom      = $_POST['prenom']      ?? '';
    $nom         = $_POST['nom']         ?? '';
    $email       = $_POST['email']       ?? '';
    $tel         = $_POST['phone']       ?? ($_POST['tel'] ?? '');
    $jobtitle    = $_POST['fonction']    ?? ($_POST['jobtitle'] ?? '');
    $adresse     = $_POST['adresse']     ?? '';
    $codePostal  = $_POST['codePostal']  ?? '';
    $ville       = $_POST['ville']       ?? '';
    $statut      = $_POST['statut']      ?? '';
    $referent    = $_POST['referent']    ?? null;
    $dateRappel  = $_POST['dateRappel']  ?? null;
    $commentaire = $_POST['commentaire'] ?? '';
    $isPrivate   = $_POST['isPrivate']   ?? '0';
    $idAuteur    = $_POST['idAuteur']    ?? null;
    $auteur      = $_POST['auteur']      ?? '';

    $idImmeuble  = $_POST['idImmeuble']  ?? null;
    $liaison     = $_POST['liaison']     ?? null;

    try {
        $now = date('Y-m-d H:i:s');
        $numeroContact = $idContact ? null : ('CON' . date('dmYHis') . rand(10, 99));

        $contactModel = new ContactGroup();
        $data = [
            'idContact'   => $idContact ?: null,
            'civilite'    => $civilite,
            'prenom'      => $prenom,
            'nom'         => $nom,
            'email'       => $email,
            'tel'         => $tel,
            'jobtitle'    => $jobtitle,
            'adresse'     => $adresse,
            'codePostal'  => $codePostal,
            'ville'       => $ville,
            'statut'      => $statut,
            'commentaire' => $commentaire,
            'isPrivate'   => $isPrivate,
            'inactif_traitement' => isset($_POST['inactif_traitement']) ? (string)(int)$_POST['inactif_traitement'] : '0',
            'auteur'      => $auteur,
            'idAuteur'    => $idAuteur,
            'dateEdition' => $now,
        ];
        $text = "";
        if (!$idContact) {
            $data['numeroContact'] = $numeroContact;
            $data['dateCreation']  = $now;
            $text = "Création du contact";
        } else {
            $text = "Modification du contact";
        }
        if (!empty($referent))   $data['referent']   = $referent;
        if (!empty($dateRappel)) $data['dateRappel'] = $dateRappel;

        $mode = $idContact ? 'update' : 'insert';
        $savedId = $contactModel->saveContact($data, $mode);
        if (is_object($savedId) && isset($savedId->idContact)) $savedId = $savedId->idContact;
        if (!$savedId || !is_numeric($savedId)) {
            // Logguer l'erreur dans un fichier log
            // error_log("Erreur lors de l'enregistrement du contact. Données : " . json_encode($data));
            // echo json_encode(['success' => false, 'message' => 'Échec enregistrement contact']);
            exit;
        }

        if (!empty($idImmeuble)) {
            $immModel = new ImmeubleGroup();
            $immModel->saveContactImmeuble((int)$savedId, (int)$idImmeuble, $liaison ?? "coproprietaire", true);
        }

        createHistoriqueGroup("$text", $auteur, $idAuteur, (int)$savedId, '');

        echo json_encode(['success' => true, 'idContact' => (int)$savedId]);
        exit;
    } catch (Exception $e) {
        // Logguer l'exception
        error_log("Erreur lors de l'enregistrement du contact : " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

if ($action == "findContactById") {
    $idContact = $_GET['id'];
    $contactGroup = new ContactGroup();
    $contact = $contactGroup->findById($idContact);
    if (empty($contact)) {
        echo json_encode("null");
    } else {
        echo json_encode($contact);
    }
}

// ── Action : getWhatsappConversations (résumé contact) ────────
if ($action === 'getWhatsappConversations') {
    header('Content-Type: application/json');
    $idContact = isset($_GET['idContact']) ? intval($_GET['idContact']) : 0;
    if (!$idContact) {
        echo json_encode(['success' => false, 'message' => 'idContact manquant']);
        exit;
    }
    $contactModel  = new ContactGroup();
    $conversations = $contactModel->getWhatsappConversationsByContact($idContact);
    echo json_encode(['success' => true, 'data' => $conversations]);
    exit;
}

// ── Action : getWhatsappMessages (messages contact) ───────────
if ($action === 'getWhatsappMessages') {
    header('Content-Type: application/json');
    $idContact = isset($_GET['idContact']) ? intval($_GET['idContact']) : 0;
    if (!$idContact) {
        echo json_encode(['success' => false, 'message' => 'idContact manquant']);
        exit;
    }
    $contactModel = new ContactGroup();
    $result       = $contactModel->getWhatsappMessagesByContact($idContact);
    echo json_encode([
        'success'      => true,
        'conversation' => $result['conversation'],
        'messages'     => $result['messages']
    ]);
    exit;
}

// ── Action : getWhatsappMessagesCompany (messages société) ─────
if ($action === 'getWhatsappMessagesCompany') {
    header('Content-Type: application/json');
    $idCompany = isset($_GET['idCompany']) ? intval($_GET['idCompany']) : 0;
    if (!$idCompany) {
        echo json_encode(['success' => false, 'message' => 'idCompany manquant']);
        exit;
    }
    $companyModel = new CompanyGroup(); // ← utiliser CompanyGroup, pas ContactGroup
    $result       = $companyModel->getWhatsappMessagesByCompany($idCompany);
    echo json_encode([
        'success'      => true,
        'conversation' => $result['conversation'],
        'messages'     => $result['messages']
    ]);
    exit;
}

if ($action == "saveContact") {
    header('Content-Type: application/json');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Méthode de requête invalide']);
        exit;
    }

    $data = [];
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (strpos($contentType, 'application/json') !== false) {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            echo json_encode(['success' => false, 'message' => 'Erreur de décodage JSON: ' . json_last_error_msg()]);
            exit;
        }
    } else {
        $data = $_POST;
    }

    if (empty($data)) {
        echo json_encode(['success' => false, 'message' => 'Aucune donnée reçue']);
        exit;
    }

    $idCompany = isset($data['idCompany']) && !empty($data['idCompany']) ? $data['idCompany'] : null;
    $prenom = $data['prenom'] ?? '';
    $nom = $data['nom'] ?? '';
    $email = $data['email'] ?? '';

    if (empty($prenom) || empty($nom)) {
        echo json_encode(['success' => false, 'message' => 'Veuillez remplir tous les champs obligatoires']);
        exit;
    }

    try {
        $connectedUser = Role::connectedUser();

        if ($connectedUser) {
            $idUser = $connectedUser->idUtilisateur;
            $fullNameUser = $connectedUser->fullName;
            $numeroAuteur = $connectedUser->numeroContact ?? '';
        } else {
            $idUser = $data['idAuteur'] ?? $data['idUser'] ?? 0;
            $fullNameUser = $data['auteur'] ?? $data['fullName'] ?? 'Système';
            $numeroAuteur = $data['numeroAuteur'] ?? $data['numeroContact'] ?? '';
        }

        $isUpdate = isset($data['idContact']) && !empty($data['idContact']);

        $contactData = [
            'prenom' => $prenom,
            'nom' => $nom,
            'civilite' => $data['civilite'] ?? '',
            'dateNaissance' => $data['dateNaissance'] ?? '',
            'email' => $email,

            'tel1' => $data['tel1'] ?? '',
            'tel' => $data['tel1'] ?? '',
            'telFixe' => $data['telFixe'] ?? '',

            'jobtitle' => $data['jobtitle'] ?? '',
            'departementFonction' => $data['departementFonction'] ?? '',
            'telPro' => $data['tel2'] ?? '',
            'telFixePro' => $data['telFixePro'] ?? '',

            'adresse1' => $data['adresse1'] ?? '',
            'adresse' => $data['adresse1'] ?? '',
            'codePostal' => $data['codePostal'] ?? '',
            'ville' => $data['ville'] ?? '',
            'departement' => $data['departement'] ?? '',
            'region' => $data['region'] ?? '',

            'adressePro' => $data['adresse2'] ?? '',
            'codePostalPro' => $data['codePostalPro'] ?? '',
            'villePro' => $data['villePro'] ?? '',
            'departementPro' => $data['departementPro'] ?? '',
            'regionPro' => $data['regionPro'] ?? '',

            'whatsapp' => $data['whatsapp'] ?? '',
            'skype' => $data['skype'] ?? '',
            'linkedin' => $data['linkedin'] ?? '',
            'facebook' => $data['facebook'] ?? '',
            'instagram' => $data['instagram'] ?? '',

            'commentaire' => $data['commentaire'] ?? '',
            'isPrivate' => $data['isPrivate'] ?? '0',
            'inactif_traitement' => isset($data['inactif_traitement']) ? (string)(int)$data['inactif_traitement'] : '0',
            'statut' => $data['statut'] ?? 'Salarie',
            'dateEdition' => date('Y-m-d H:i:s'),
            'auteur' => $fullNameUser,
            'idAuteur' => $idUser
        ];

        if (!$isUpdate) {
            $contactData['numeroContact'] = 'CONT' . $idUser . time();
            $contactData['dateCreation'] = date('Y-m-d H:i:s');
        }

        if ($isUpdate) {
            $contactData['idContact'] = $data['idContact'];
        }

        $contactModel = new ContactGroup();
        $contactId = $isUpdate
            ? $contactModel->saveContact($contactData, 'update')
            : $contactModel->saveContact($contactData, 'insert');

        if (!$contactId) {
            echo json_encode(['success' => false, 'message' => 'Échec de l\'opération sur le contact']);
            exit;
        }

        if (!$isUpdate && $contactId && function_exists('createNewActivityGroup')) {
            $regarding = "En attente de qualification";
            $start = date("Y-m-d H:i:s");
            $end = date("Y-m-d H:i:s", strtotime($start . " +3 days"));
            $typeActivity = "Tâche à faire";

            createNewActivityGroup(
                $contactId,
                $prenom . ' ' . $nom,
                $idCompany,
                null,
                $idUser,
                $fullNameUser,
                $numeroAuteur,
                $regarding,
                "Nouveau contact à qualifier",
                $start,
                $end,
                $typeActivity,
                "False",
                1,
                1,
                null,
                null,
                null
            );
        }

        if (function_exists('createHistoriqueGroup') && !empty($fullNameUser)) {
            $actionHistorique = $isUpdate
                ? "Modification du contact: " . $prenom . ' ' . $nom
                : "Création du contact: " . $prenom . ' ' . $nom;
            createHistoriqueGroup($actionHistorique, $fullNameUser, $idUser, $contactId, '');
        }

        if ($idCompany && method_exists($contactModel, 'linkContactToCompany')) {
            $contactModel->linkContactToCompany($contactId, $idCompany);

            if (function_exists('createHistoriqueGroup') && !empty($fullNameUser)) {
                require_once "../../../app/models/CompanyGroup.php";
                $companyModel = new CompanyGroup();
                $company = $companyModel->findById($idCompany);
                if ($company) {
                    $actionLink = "Association du contact " . $prenom . ' ' . $nom . " à la société " . $company->name;
                    createHistoriqueGroup($actionLink, $fullNameUser, $idUser, $contactId, $idCompany);
                }
            }
        }

        echo json_encode([
            'success' => true,
            'idContact' => (int)$contactId,
            'message' => $isUpdate ? 'Contact mis à jour avec succès' : 'Contact créé avec succès'
        ]);
        exit;
    } catch (Exception $e) {
        error_log("Erreur lors de l'enregistrement du contact : " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
        exit;
    }
}
