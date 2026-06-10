<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=UTF-8');
require_once "../../../app/config/config.php";
require_once "../../../app/libraries/Database.php";
require_once "../../../app/libraries/Utils.php";
require_once "../../../app/libraries/Model.php";
require_once "../../../app/models/CampagneCb.php";
require_once "../../../app/helpers/FilterHelper.php";

function campagneCbTableHasColumn($db, $table, $column)
{
    static $cache = [];
    $cacheKey = $table . '.' . $column;
    if (array_key_exists($cacheKey, $cache)) {
        return $cache[$cacheKey];
    }

    $db->query("SHOW COLUMNS FROM {$table} LIKE :column");
    $db->bind(':column', $column);
    $cache[$cacheKey] = (bool)$db->single();
    return $cache[$cacheKey];
}

function campagneCbBindParams($db, array $params)
{
    foreach ($params as $key => $val) {
        $db->bind($key, $val, null);
    }
}

function campagneCbRequestBool($value, $default = true)
{
    if ($value === null) {
        return $default;
    }

    if (is_bool($value)) {
        return $value;
    }

    $normalized = strtolower(trim((string)$value));
    if ($normalized === '') {
        return $default;
    }

    return !in_array($normalized, ['0', 'false', 'no', 'off'], true);
}

function campagneCbNormalizeIdArray($ids)
{
    if (!is_array($ids)) {
        if ($ids === null || $ids === '') {
            return [];
        }
        $ids = explode(',', (string)$ids);
    }

    $normalized = [];
    foreach ($ids as $id) {
        $id = trim((string)$id);
        if ($id === '' || !ctype_digit($id)) {
            continue;
        }
        $normalized[$id] = (int)$id;
    }

    return array_values($normalized);
}

function campagneCbExtractSearchValue($rawSearch)
{
    if (is_array($rawSearch)) {
        return trim((string)($rawSearch['value'] ?? ''));
    }

    return trim((string)$rawSearch);
}

function campagneCbNormalizeAutocompleteField($field)
{
    $allowedFields = [
        'ville' => 'i.ville',
        'codePostal' => 'i.codePostal'
    ];

    $field = trim((string)$field);
    return $allowedFields[$field] ?? null;
}

function campagneCbAppendImmeubleFilters(array &$whereParts, array &$params, array $input, string $prefix = '')
{
    $prefix = preg_replace('/[^a-zA-Z0-9_]/', '', $prefix);

    $search = trim((string)($input['search'] ?? ''));
    $arreteFilter = trim((string)($input['arreteFilter'] ?? ''));
    $typeArreteFilter = trim((string)($input['typeArreteFilter'] ?? ''));
    $departementFilter = trim((string)($input['departementFilter'] ?? ''));
    $villeFilter = trim((string)($input['villeFilter'] ?? ''));
    $codePostalFilter = trim((string)($input['codePostalFilter'] ?? ''));
    $teleoperateurFilter = trim((string)($input['teleoperateurFilter'] ?? ''));
    $numeroImmatriculationFilter = trim((string)($input['numeroImmatriculationFilter'] ?? ''));
    $arretesFilter = strtolower(trim((string)($input['arretesFilter'] ?? '')));
    $nbLotsMin = trim((string)($input['nbLotsMin'] ?? ''));
    $nbLotsMax = trim((string)($input['nbLotsMax'] ?? ''));
    $filters = $input['filters'] ?? [];

    if ($arreteFilter !== '') {
        $normalizedArreteFilter = strtolower($arreteFilter);

        if (in_array($normalizedArreteFilter, ['with', '__with__'], true)) {
            $arretesFilter = 'with';
            $typeArreteFilter = '';
        } elseif (in_array($normalizedArreteFilter, ['without', '__without__'], true)) {
            $arretesFilter = 'without';
            $typeArreteFilter = '';
        } elseif ($typeArreteFilter === '') {
            $typeArreteFilter = $arreteFilter;
            $arretesFilter = '';
        }
    }

    if ($typeArreteFilter !== '') {
        $arretesFilter = '';
    }

    if ($typeArreteFilter !== '') {
        $typeArreteParam = ':' . $prefix . 'typeArreteFilter';
        $whereParts[] = "EXISTS (
            SELECT 1
            FROM wbccgroup_arrete_immeuble ai_type_filter
            INNER JOIN wbccgroup_arrete a_type_filter ON ai_type_filter.idArreteF = a_type_filter.idArrete
            WHERE ai_type_filter.idImmeubleF = i.idImmeuble
              AND a_type_filter.typeArrete = {$typeArreteParam}
        )";
        $params[$typeArreteParam] = $typeArreteFilter;
    }

    if ($arretesFilter === 'with') {
        $whereParts[] = "EXISTS (
            SELECT 1
            FROM wbccgroup_arrete_immeuble ai_has_arrete
            WHERE ai_has_arrete.idImmeubleF = i.idImmeuble
        )";
    } elseif ($arretesFilter === 'without') {
        $whereParts[] = "NOT EXISTS (
            SELECT 1
            FROM wbccgroup_arrete_immeuble ai_no_arrete
            WHERE ai_no_arrete.idImmeubleF = i.idImmeuble
        )";
    }

    if ($search !== '') {
        $searchParam = ':' . $prefix . 'search';
        $whereParts[] = "(
            i.nomImmeubleSyndic LIKE {$searchParam}
            OR i.adresse LIKE {$searchParam}
            OR i.ville LIKE {$searchParam}
            OR i.codePostal LIKE {$searchParam}
            OR i.numeroImmeuble LIKE {$searchParam}
            OR i.numeroImmatriculation LIKE {$searchParam}
            OR i.departement LIKE {$searchParam}
            OR t.prenomContact LIKE {$searchParam}
            OR t.nomContact LIKE {$searchParam}
            OR CONCAT(COALESCE(t.prenomContact, ''), ' ', COALESCE(t.nomContact, '')) LIKE {$searchParam}
        )";
        $params[$searchParam] = '%' . $search . '%';
    }

    if ($departementFilter !== '') {
        $departementParam = ':' . $prefix . 'departementFilter';
        $whereParts[] = 'i.departement LIKE ' . $departementParam;
        $params[$departementParam] = $departementFilter . '%';
    }

    if ($villeFilter !== '') {
        $villeParam = ':' . $prefix . 'villeFilter';
        $whereParts[] = 'i.ville LIKE ' . $villeParam;
        $params[$villeParam] = '%' . $villeFilter . '%';
    }

    if ($codePostalFilter !== '') {
        $codePostalParam = ':' . $prefix . 'codePostalFilter';
        $whereParts[] = 'i.codePostal LIKE ' . $codePostalParam;
        $params[$codePostalParam] = $codePostalFilter . '%';
    }

    if ($teleoperateurFilter !== '') {
        $teleoperateurParam = ':' . $prefix . 'teleoperateurFilter';
        $whereParts[] = "(
            t.prenomContact LIKE {$teleoperateurParam}
            OR t.nomContact LIKE {$teleoperateurParam}
            OR CONCAT(COALESCE(t.prenomContact, ''), ' ', COALESCE(t.nomContact, '')) LIKE {$teleoperateurParam}
        )";
        $params[$teleoperateurParam] = '%' . $teleoperateurFilter . '%';
    }

    if ($numeroImmatriculationFilter !== '') {
        $immatriculationParam = ':' . $prefix . 'numeroImmatriculationFilter';
        $whereParts[] = 'i.numeroImmatriculation LIKE ' . $immatriculationParam;
        $params[$immatriculationParam] = '%' . $numeroImmatriculationFilter . '%';
    }

    if ($nbLotsMin !== '' && is_numeric($nbLotsMin)) {
        $nbLotsMinParam = ':' . $prefix . 'nbLotsMin';
        $whereParts[] = 'CAST(COALESCE(i.nbLots, 0) AS UNSIGNED) >= ' . $nbLotsMinParam;
        $params[$nbLotsMinParam] = (int)$nbLotsMin;
    }

    if ($nbLotsMax !== '' && is_numeric($nbLotsMax)) {
        $nbLotsMaxParam = ':' . $prefix . 'nbLotsMax';
        $whereParts[] = 'CAST(COALESCE(i.nbLots, 0) AS UNSIGNED) <= ' . $nbLotsMaxParam;
        $params[$nbLotsMaxParam] = (int)$nbLotsMax;
    }

    if (!empty($filters) && is_array($filters)) {
        $filterHelper = new FilterHelper($filters, [], []);
        $filterHelper->build();

        $advancedWhere = trim($filterHelper->getWhere());
        if ($advancedWhere !== '') {
            $advancedWhere = preg_replace('/^\s*WHERE\s+/i', '', $advancedWhere);
            if ($advancedWhere !== '') {
                $whereParts[] = $advancedWhere;
            }
        }

        $filterParams = $filterHelper->getParams();
        if (!empty($filterParams)) {
            $params = array_merge($params, $filterParams);
        }
    }
}


if (isset($_GET['action'])) {
    $db = new Database();
    $CampagneCb = new CampagneCb();

    $action = $_GET['action'];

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


    if ($action === "updateImmeuble") {
        $input = $_POST;
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') !== false) {
            $raw = file_get_contents('php://input');
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                $input = array_merge($input, $decoded);
            }
        }

        $idImmeuble = $input['idImmeuble'] ?? null;

        if (empty($idImmeuble)) {
            echo json_encode(['success' => false, 'message' => 'ID immeuble manquant']);
            exit;
        }

        $db->query("SELECT idTeleoperateur FROM wbccgroup_immeuble WHERE idImmeuble = :idImmeuble LIMIT 1");
        $db->bind(':idImmeuble', $idImmeuble);
        $oldImmeuble = $db->single();
        $oldIdTeleoperateur = $oldImmeuble ? $oldImmeuble->idTeleoperateur : null;

        $setClauses = [];
        $params = [':idImmeuble' => $idImmeuble];
        $excludedKeys = ['idImmeuble'];

        foreach ($input as $field => $value) {
            if (in_array($field, $excludedKeys, true)) {
                continue;
            }
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $field)) {
                continue;
            }
            if (!campagneCbTableHasColumn($db, 'wbccgroup_immeuble', $field)) {
                continue;
            }
            $setClauses[] = "`$field` = :$field";
            $params[":$field"] = $value;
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

            $newIdTeleoperateur = $input['idTeleoperateur'] ?? null;
            if ($newIdTeleoperateur !== null && $newIdTeleoperateur != $oldIdTeleoperateur && !empty($newIdTeleoperateur)) {
                $db->query("SELECT u.idUtilisateur, u.email, u.login 
                           FROM wbcc_utilisateur u 
                           WHERE u.idContactF = :idContact 
                           LIMIT 1");
                $db->bind(':idContact', $newIdTeleoperateur);
                $user = $db->single();

                if ($user && !empty($user->email)) {
                    $db->query("SELECT idImmeuble, adresse, codePostal, ville FROM wbccgroup_immeuble WHERE idImmeuble = :idImmeuble LIMIT 1");
                    $db->bind(':idImmeuble', $idImmeuble);
                    $immeuble = $db->single();

                    if ($immeuble) {
                        $adresse = !empty($immeuble->adresse) ? $immeuble->adresse : '';
                        $codePostal = !empty($immeuble->codePostal) ? $immeuble->codePostal : '';
                        $ville = !empty($immeuble->ville) ? $immeuble->ville : '';
                        $adresseComplete = trim($adresse . ' ' . $codePostal . ' ' . $ville);

                        $bodyMessage = "<p style='text-align:justify'>Bonjour,<br><br>
                        
                        Nous vous informons qu'un immeuble vous a été assigné en tant que téléopérateur.<br><br>
                        
                        <b>Détails de l'immeuble :</b><br>
                        <ul>
                            <li><b>Adresse :</b> " . htmlspecialchars($adresseComplete) . "</li>
                        </ul>
                        
                        Vous pouvez désormais accéder aux informations de cet immeuble dans votre espace de travail.<br><br>
                        
                        N'hésitez pas à nous contacter si vous avez des questions.<br><br>
                        
                        Bien cordialement,<br><br>
                        <b>L'équipe Cabinet Bruno</b><br>
                        📞 01 40 35 53 56<br>
                        ✉ relationclient@cabinetbruno.fr<br>
                        🌐 www.cabinetbruno.fr<br>
                        🏢 218 rue de Bellevue, 92700 Colombes<br>
                        ";

                        $destinataire = $user->email;
                        $cc = [];
                        $tabFiles = [];
                        $fileNames = [];
                        $subject = "Assignation d'un immeuble – Cabinet Bruno";

                        if (!empty($destinataire)) {
                            require_once "../../../app/libraries/Role.php";
                            $role = new Role();
                            $role::mailCBWithFiles($destinataire, $subject, $bodyMessage, $cc, $tabFiles, $fileNames);
                        }
                    }
                }
            }

            echo json_encode(['success' => true, 'message' => 'Immeuble mis à jour avec succès']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage()]);
        }
        exit;
    }

    if ($action === "getImmeubleEmailsHtml") {

        header('Content-Type: application/json; charset=utf-8');

        $idImmeuble = isset($_GET['idImmeuble']) ? (int)$_GET['idImmeuble'] : 0;

        if ($idImmeuble <= 0) {
            echo json_encode('<div class="alert alert-warning mb-0">Immeuble introuvable.</div>');
            exit;
        }

        $sql = "
        SELECT
            e.idTicketEmailSvg,
            e.expediteur,
            e.destinataire,
            e.destinatairecc,
            e.dateEmail,
            e.objetEmail,
            e.entrantSortant,
            e.messageID,
            e.conversationID,
            t.idTicket,
            t.numero,
            t.statut
        FROM wbccgroup_ticket_email_svg e
        LEFT JOIN wbccgroup_ticket t
            ON (t.EmailId = e.conversationID OR t.EmailId = e.messageID)
        WHERE e.idImmeubleF = :idImmeuble
        ORDER BY e.dateEmail DESC, e.idTicketEmailSvg DESC
    ";

        $db->query($sql);
        $db->bind(':idImmeuble', $idImmeuble);
        $rows = $db->resultSet();

        $escape = function ($value) {
            return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
        };

        $formatDate = function ($value) {
            if (empty($value)) {
                return '';
            }
            $timestamp = strtotime((string)$value);
            if (!$timestamp) {
                return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
            }
            return date('d-m-Y H:i', $timestamp);
        };

        $renderStatus = function ($statut, $entrantSortant, $typeEnvoi) use ($escape) {
            if ((int)$entrantSortant === 1) {
                return '<span class="badge badge-info">Entrant</span>';
            }

            if ((int)$entrantSortant === 2) {
                $label = trim((string)$typeEnvoi);
                if ($label === '') {
                    $label = 'Sortant';
                }
                return '<span class="badge badge-success">' . $escape($label) . '</span>';
            }

            if ((string)$statut === '2') {
                return '<span class="badge badge-secondary">Clôturé</span>';
            }

            return '<span class="badge badge-light">Email</span>';
        };

        ob_start();
?>

        <?php if (empty($rows)): ?>
            <div class="alert alert-info mb-0">Aucun email lié à cet immeuble.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered" id="liste-emails-immeuble" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Ticket</th>
                            <th>Objet</th>
                            <th>Expéditeur</th>
                            <th>Destinataire</th>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $index => $row): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= $escape($row->numero ?? '') ?></td>
                                <td><?= $escape($row->objetEmail ?? '') ?></td>
                                <td><?= $escape($row->expediteur ?? '') ?></td>
                                <td><?= $escape($row->destinataire ?? '') ?></td>
                                <td><?= $formatDate($row->dateEmail ?? '') ?></td>
                                <td><?= $renderStatus($row->statut ?? '', $row->entrantSortant ?? '', $row->typeEnvoi ?? '') ?></td>
                                <td>
                                    <?php if (!empty($row->idTicket)): ?>
                                        <a href="<?= URLROOT . '/Ticket/detail/' . (int)$row->idTicket ?>" target="_blank"
                                            class="btn btn-sm btn-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

<?php
        $html = ob_get_clean();
        echo json_encode($html);
        exit;
    }


    if ($action === "getImmeubleMailRecipients") {

        header('Content-Type: application/json; charset=utf-8');

        $db = new Database();

        $immeubleIds = $_POST['immeubleIds'] ?? [];
        $mode = strtolower(trim($_POST['mode'] ?? 'copro'));

        // if (!is_array($immeubleIds) || empty($immeubleIds)) {
        //     echo json_encode([]);
        //     exit;
        // }

        // Nettoyage IDs
        $immeubleIds = array_values(array_filter(array_map('intval', $immeubleIds), function ($id) {
            return $id > 0;
        }));

        if (empty($immeubleIds)) {
            echo json_encode([]);
            exit;
        }

        // Construction placeholders
        $placeholders = [];
        foreach ($immeubleIds as $index => $id) {
            $placeholders[] = ":immeuble_" . $index;
        }

        $inClause = implode(',', $placeholders);

        /*
    ==========================
    FILTRE COPRO / NON COPRO
    ==========================
    */

        $contactCondition = "";
        $companyCondition = "";

        if ($mode === "copro") {
            $contactCondition = " AND LOWER(COALESCE(c.statut,'')) LIKE '%copro%'";
            $companyCondition = " AND LOWER(COALESCE(s.category,'')) LIKE '%copro%'";
        } elseif ($mode === "non_copro") {

            $contactCondition = " AND LOWER(COALESCE(c.statut,'')) NOT LIKE '%copro%'";
            $companyCondition = " AND LOWER(COALESCE(s.category,'')) NOT LIKE '%copro%'";
        }
        // mode "tous" → pas de filtre

        /*
    ==========================
    CONTACTS
    ==========================
    */

        $sqlContacts = "
        SELECT DISTINCT
            c.idContact AS id,
            TRIM(c.email) AS email
        FROM wbccgroup_contact_immeuble ci
        INNER JOIN wbccgroup_contact c
            ON c.idContact = ci.idContactF
        WHERE ci.idImmeubleF IN ($inClause)
        AND c.email IS NOT NULL
        AND TRIM(c.email) <> ''
        $contactCondition
    ";

        $db->query($sqlContacts);

        foreach ($immeubleIds as $index => $id) {
            $db->bind(":immeuble_" . $index, $id);
        }

        $contacts = $db->resultSet();

        /*
    ==========================
    SOCIETES
    ==========================
    */

        $sqlCompanies = "
        SELECT DISTINCT
            s.idCompany AS id,
            TRIM(s.email) AS email
        FROM wbccgroup_company_immeuble ci
        INNER JOIN wbccgroup_company s
            ON s.idCompany = ci.idCompanyF
        WHERE ci.idImmeubleF IN ($inClause)
        AND s.email IS NOT NULL
        AND TRIM(s.email) <> ''
        $companyCondition
    ";

        $db->query($sqlCompanies);

        foreach ($immeubleIds as $index => $id) {
            $db->bind(":immeuble_" . $index, $id);
        }

        $companies = $db->resultSet();

        /*
    ==========================
    MERGE CONTACT + SOCIETE
    ==========================
    */

        $emails = [];
        $seen = [];

        foreach ($contacts as $c) {

            $email = trim($c->email ?? '');
            $id = intval($c->id ?? 0);

            if ($email !== "" && $id > 0) {

                $key = strtolower($email);

                if (!isset($seen[$key])) {
                    // $emails[] = $id . "#" . $email;
                    $emails[] =  $email;
                    $seen[$key] = true;
                }
            }
        }


        foreach ($companies as $s) {

            $email = trim($s->email ?? '');
            $id = intval($s->id ?? 0);

            if ($email !== "" && $id > 0) {

                $key = strtolower($email);

                if (!isset($seen[$key])) {
                    // $emails[] = $id . "#" . $email;
                    $emails[] = $email;
                    $seen[$key] = true;
                }
            }
        }

        echo json_encode($emails);
        exit;
    }

    if ($action === "getImmeubleAutocomplete") {
        header('Content-Type: application/json; charset=utf-8');

        $field = trim((string)($_GET['field'] ?? ''));
        $column = campagneCbNormalizeAutocompleteField($field);
        $term = trim((string)($_GET['term'] ?? ''));
        $scopeTeleoperateurId = trim((string)($_GET['idTeleoperateur'] ?? ''));
        $codePostalFilter = trim((string)($_GET['codePostalFilter'] ?? ''));
        $villeFilter = trim((string)($_GET['villeFilter'] ?? ''));
        $limit = intval($_GET['limit'] ?? 10);
        $limit = ($limit <= 0) ? 10 : min($limit, 20);

        if ($column === null) {
            echo json_encode(['items' => []]);
            exit;
        }

        $whereParts = [
            "{$column} IS NOT NULL",
            "TRIM({$column}) <> ''"
        ];
        $params = [];

        if ($scopeTeleoperateurId !== '' && ctype_digit($scopeTeleoperateurId)) {
            $whereParts[] = 'i.idTeleoperateur = :scopeTeleoperateurId';
            $params[':scopeTeleoperateurId'] = (int)$scopeTeleoperateurId;
        }

        if ($field === 'ville' && $codePostalFilter !== '') {
            $whereParts[] = 'i.codePostal LIKE :autoCodePostalFilter';
            $params[':autoCodePostalFilter'] = $codePostalFilter . '%';
        }

        if ($field === 'codePostal' && $villeFilter !== '') {
            $whereParts[] = 'i.ville LIKE :autoVilleFilter';
            $params[':autoVilleFilter'] = $villeFilter . '%';
        }

        if ($term !== '') {
            $whereParts[] = "{$column} LIKE :autoTerm";
            $params[':autoTerm'] = $term . '%';
        } else {
            $hasDependency = ($field === 'ville' && $codePostalFilter !== '') || ($field === 'codePostal' && $villeFilter !== '');
            if (!$hasDependency) {
                echo json_encode(['items' => []]);
                exit;
            }
        }

        $sql = "
            SELECT DISTINCT TRIM({$column}) AS value
            FROM wbccgroup_immeuble i
            WHERE " . implode(' AND ', $whereParts) . "
            ORDER BY value ASC
            LIMIT {$limit}
        ";

        $db->query($sql);
        campagneCbBindParams($db, $params);
        $rows = $db->resultSet();

        $items = [];
        foreach ($rows as $row) {
            $value = trim((string)($row->value ?? ''));
            if ($value === '') {
                continue;
            }
            $items[] = $value;
        }

        echo json_encode(['items' => $items]);
        exit;
    }

    if ($action === "listImmeublesDataTable") {
        header('Content-Type: application/json; charset=utf-8');

        $draw = intval($_GET['draw'] ?? 1);
        $start = max(0, intval($_GET['start'] ?? 0));
        $length = intval($_GET['length'] ?? 1000000);
        $length = ($length <= 0) ? 1000000 : min($length, 1000000);

        $statusFilter = trim((string)($_GET['statusFilter'] ?? 'all'));
        $scopeTeleoperateurId = trim((string)($_GET['idTeleoperateur'] ?? ''));
        $includeStatusCounts = campagneCbRequestBool($_GET['includeStatusCounts'] ?? null, true);
        $includeArreteCounts = campagneCbRequestBool($_GET['includeArreteCounts'] ?? null, true);

        $requestFilters = [
            'search' => campagneCbExtractSearchValue($_GET['search'] ?? ''),
            'arreteFilter' => trim((string)($_GET['arreteFilter'] ?? '')),
            'typeArreteFilter' => trim((string)($_GET['typeArreteFilter'] ?? '')),
            'departementFilter' => trim((string)($_GET['departementFilter'] ?? '')),
            'villeFilter' => trim((string)($_GET['villeFilter'] ?? '')),
            'codePostalFilter' => trim((string)($_GET['codePostalFilter'] ?? '')),
            'teleoperateurFilter' => trim((string)($_GET['teleoperateurFilter'] ?? '')),
            'numeroImmatriculationFilter' => trim((string)($_GET['numeroImmatriculationFilter'] ?? '')),
            'arretesFilter' => trim((string)($_GET['arretesFilter'] ?? '')),
            'nbLotsMin' => trim((string)($_GET['nbLotsMin'] ?? '')),
            'nbLotsMax' => trim((string)($_GET['nbLotsMax'] ?? '')),
            'filters' => $_GET['filters'] ?? []
        ];

        $baseParams = [];
        $params = [];

        $orderableColumns = [
            0  => 'i.idImmeuble',
            1  => 'i.idImmeuble',
            2  => 'i.idImmeuble',
            3  => 'i.adresse',
            4  => 'i.codePostal',
            5  => 'i.ville',
            6  => 'i.nomImmeubleSyndic',
            7  => 'i.departement',
            8  => 'i.statusCampagneCB',
            9  => 'i.numeroImmatriculation',
            10 => 'CAST(COALESCE(i.nbLots, 0) AS UNSIGNED)',
            11 => 'nbArretes',
            12 => 'teleoperateurNom'
        ];

        $orderColumnIndex = isset($_GET['order'][0]['column']) ? intval($_GET['order'][0]['column']) : 0;
        $orderColumnName = $orderableColumns[$orderColumnIndex] ?? 'i.idImmeuble';
        $orderDirection = (isset($_GET['order'][0]['dir']) && strtolower($_GET['order'][0]['dir']) === 'asc') ? 'ASC' : 'DESC';

        $statusCodeMapping = [
            'attente'     => '0',
            'prospection' => '1',
            'preparation' => '2',
            'validee'     => '3',
            'terminee'    => '4'
        ];

        $codeToKeyMapping = [
            '0' => 'attente',
            '1' => 'prospection',
            '2' => 'preparation',
            '3' => 'validee',
            '4' => 'terminee'
        ];

        $baseFromSql = "
            FROM wbccgroup_immeuble i
            LEFT JOIN wbcc_utilisateur u
                ON u.idUtilisateur = i.idTeleoperateur
            LEFT JOIN wbcc_contact t
                ON t.idContact = u.idContactF
        ";

        $needsArreteCounts = ($orderColumnIndex === 11) || $includeArreteCounts;
        $fromSql = $baseFromSql;
        if ($needsArreteCounts) {
            $fromSql .= "
            LEFT JOIN (
                SELECT ai.idImmeubleF, COUNT(DISTINCT ai.idArreteF) AS nbArretes
                FROM wbccgroup_arrete_immeuble ai
                GROUP BY ai.idImmeubleF
            ) arretes
                ON arretes.idImmeubleF = i.idImmeuble
            ";
        }

        $baseWhereParts = ['1=1'];
        if ($scopeTeleoperateurId !== '' && ctype_digit($scopeTeleoperateurId)) {
            $baseWhereParts[] = 'i.idTeleoperateur = :scopeTeleoperateurId';
            $baseParams[':scopeTeleoperateurId'] = (int)$scopeTeleoperateurId;
        }

        $whereParts = $baseWhereParts;
        $params = $baseParams;

        campagneCbAppendImmeubleFilters($whereParts, $params, $requestFilters, 'list_');

        if ($statusFilter !== 'all' && isset($statusCodeMapping[$statusFilter])) {
            $whereParts[] = 'i.statusCampagneCB = :statusFilter';
            $params[':statusFilter'] = $statusCodeMapping[$statusFilter];
        }

        $baseWhereSql = ' WHERE ' . implode(' AND ', $baseWhereParts);
        $whereSql = ' WHERE ' . implode(' AND ', $whereParts);

        $totalRecordsSql = "SELECT COUNT(*) AS nb FROM wbccgroup_immeuble i $baseWhereSql";
        $db->query($totalRecordsSql);
        campagneCbBindParams($db, $baseParams);
        $totalRecordsRow = $db->single();
        $totalRecords = intval($totalRecordsRow->nb ?? 0);

        $countFilteredSql = "
        SELECT COUNT(DISTINCT i.idImmeuble) AS nb
        $baseFromSql
        $whereSql
        ";
        $db->query($countFilteredSql);
        campagneCbBindParams($db, $params);
        $filteredRow = $db->single();
        $filteredRecords = intval($filteredRow->nb ?? 0);

        $statusCounts = null;
        if ($includeStatusCounts) {
            $statusCounts = [
                'prospection' => 0,
                'preparation' => 0,
                'attente'     => 0,
                'validee'     => 0,
                'terminee'    => 0,
                'all'         => 0
            ];

            $statusParams = $baseParams;
            $statusWhereParts = $baseWhereParts;
            campagneCbAppendImmeubleFilters($statusWhereParts, $statusParams, $requestFilters, 'status_');
            $statusWhereSql = ' WHERE ' . implode(' AND ', $statusWhereParts);

            $statusCountSql = "
            SELECT i.statusCampagneCB, COUNT(DISTINCT i.idImmeuble) AS count
            $baseFromSql
            $statusWhereSql
            GROUP BY i.statusCampagneCB
            ";
            $db->query($statusCountSql);
            campagneCbBindParams($db, $statusParams);
            $countResults = $db->resultSet();

            foreach ($countResults as $countRow) {
                $code = (string)($countRow->statusCampagneCB ?? '');
                if (isset($codeToKeyMapping[$code])) {
                    $statusCounts[$codeToKeyMapping[$code]] = intval($countRow->count ?? 0);
                }
            }

            $statusCounts['all'] = array_sum([
                intval($statusCounts['attente'] ?? 0),
                intval($statusCounts['prospection'] ?? 0),
                intval($statusCounts['preparation'] ?? 0),
                intval($statusCounts['validee'] ?? 0),
                intval($statusCounts['terminee'] ?? 0)
            ]);
        }

        $nbArretesSelect = $needsArreteCounts ? 'COALESCE(arretes.nbArretes, 0) AS nbArretes' : 'NULL AS nbArretes';

        $dataSql = "
        SELECT
            i.idImmeuble,
            i.statusCampagneCB,
            i.idTeleoperateur,
            i.numeroImmeuble,
            i.nomImmeubleSyndic,
            i.departement,
            i.adresse,
            i.ville,
            i.codePostal,
            i.numeroImmatriculation,
            i.nbLots,
            i.latitude,
            i.longitude,
            t.prenomContact,
            t.nomContact,
            CONCAT(COALESCE(t.prenomContact, ''), ' ', COALESCE(t.nomContact, '')) AS teleoperateurNom,
            $nbArretesSelect
        $fromSql
        $whereSql
        ORDER BY $orderColumnName $orderDirection
        LIMIT $start, $length
        ";

        $db->query($dataSql);
        campagneCbBindParams($db, $params);
        $result = $db->resultSet();

        $data = [];
        foreach ($result as $row) {
            $data[] = [
                'idImmeuble' => $row->idImmeuble,
                'statusCampagneCB' => $row->statusCampagneCB ?? '',
                'teleoperateur' => [
                    'prenomContact' => $row->prenomContact ?? '',
                    'nomContact' => $row->nomContact ?? ''
                ],
                'numeroImmeuble' => $row->numeroImmeuble ?? '',
                'nomImmeubleSyndic' => $row->nomImmeubleSyndic ?? '',
                'departement' => $row->departement ?? '',
                'adresse' => $row->adresse ?? '',
                'ville' => $row->ville ?? '',
                'codePostal' => $row->codePostal ?? '',
                'numeroImmatriculation' => $row->numeroImmatriculation ?? '',
                'nbLots' => $row->nbLots ?? '',
                'nbArretes' => $row->nbArretes,
                'latitude' => $row->latitude ?? '',
                'longitude' => $row->longitude ?? ''
            ];
        }

        $payload = [
            'draw' => $draw,
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $data
        ];

        if ($statusCounts !== null) {
            $payload['statusCounts'] = $statusCounts;
        }

        echo json_encode($payload);
        exit;
    }

    if ($action === "getImmeubleStatusCounts") {
        header('Content-Type: application/json; charset=utf-8');

        $scopeTeleoperateurId = trim((string)($_GET['idTeleoperateur'] ?? ''));
        $requestFilters = [
            'search' => campagneCbExtractSearchValue($_GET['search'] ?? ''),
            'arreteFilter' => trim((string)($_GET['arreteFilter'] ?? '')),
            'typeArreteFilter' => trim((string)($_GET['typeArreteFilter'] ?? '')),
            'departementFilter' => trim((string)($_GET['departementFilter'] ?? '')),
            'villeFilter' => trim((string)($_GET['villeFilter'] ?? '')),
            'codePostalFilter' => trim((string)($_GET['codePostalFilter'] ?? '')),
            'teleoperateurFilter' => trim((string)($_GET['teleoperateurFilter'] ?? '')),
            'numeroImmatriculationFilter' => trim((string)($_GET['numeroImmatriculationFilter'] ?? '')),
            'arretesFilter' => trim((string)($_GET['arretesFilter'] ?? '')),
            'nbLotsMin' => trim((string)($_GET['nbLotsMin'] ?? '')),
            'nbLotsMax' => trim((string)($_GET['nbLotsMax'] ?? '')),
            'filters' => $_GET['filters'] ?? []
        ];

        $statusCounts = [
            'prospection' => 0,
            'preparation' => 0,
            'attente'     => 0,
            'validee'     => 0,
            'terminee'    => 0,
            'all'         => 0
        ];

        $codeToKeyMapping = [
            '0' => 'attente',
            '1' => 'prospection',
            '2' => 'preparation',
            '3' => 'validee',
            '4' => 'terminee'
        ];

        $params = [];
        $fromSql = "
            FROM wbccgroup_immeuble i
            LEFT JOIN wbcc_utilisateur u ON u.idUtilisateur = i.idTeleoperateur
            LEFT JOIN wbcc_contact t ON t.idContact = u.idContactF
        ";
        $whereParts = ['1=1'];

        if ($scopeTeleoperateurId !== '' && ctype_digit($scopeTeleoperateurId)) {
            $whereParts[] = 'i.idTeleoperateur = :scopeTeleoperateurId';
            $params[':scopeTeleoperateurId'] = (int)$scopeTeleoperateurId;
        }

        campagneCbAppendImmeubleFilters($whereParts, $params, $requestFilters, 'count_');

        $whereSql = ' WHERE ' . implode(' AND ', $whereParts);
        $statusCountSql = "
            SELECT i.statusCampagneCB, COUNT(DISTINCT i.idImmeuble) AS count
            $fromSql
            $whereSql
            GROUP BY i.statusCampagneCB
        ";

        $db->query($statusCountSql);
        campagneCbBindParams($db, $params);
        $countResults = $db->resultSet();

        foreach ($countResults as $countRow) {
            $code = (string)($countRow->statusCampagneCB ?? '');
            if (isset($codeToKeyMapping[$code])) {
                $statusCounts[$codeToKeyMapping[$code]] = intval($countRow->count ?? 0);
            }
        }

        $statusCounts['all'] = array_sum([
            intval($statusCounts['attente'] ?? 0),
            intval($statusCounts['prospection'] ?? 0),
            intval($statusCounts['preparation'] ?? 0),
            intval($statusCounts['validee'] ?? 0),
            intval($statusCounts['terminee'] ?? 0)
        ]);

        echo json_encode(['statusCounts' => $statusCounts]);
        exit;
    }

    if ($action === "getImmeubleCountsByIds") {
        header('Content-Type: application/json; charset=utf-8');

        $ids = campagneCbNormalizeIdArray($_GET['ids'] ?? []);
        if (empty($ids)) {
            echo json_encode(['counts' => []]);
            exit;
        }

        $placeholders = [];
        $params = [];
        foreach ($ids as $index => $id) {
            $placeholder = ':id' . $index;
            $placeholders[] = $placeholder;
            $params[$placeholder] = (int)$id;
        }

        $sql = "
            SELECT i.idImmeuble, COALESCE(i.nbLots, 0) AS nbLots, COUNT(DISTINCT ai.idArreteF) AS nbArretes
            FROM wbccgroup_immeuble i
            LEFT JOIN wbccgroup_arrete_immeuble ai ON ai.idImmeubleF = i.idImmeuble
            WHERE i.idImmeuble IN (" . implode(', ', $placeholders) . ")
            GROUP BY i.idImmeuble, i.nbLots
        ";

        $db->query($sql);
        campagneCbBindParams($db, $params);
        $rows = $db->resultSet();

        $counts = [];
        foreach ($ids as $id) {
            $counts[(string)$id] = [
                'nbLots' => 0,
                'nbArretes' => 0
            ];
        }

        foreach ($rows as $row) {
            $counts[(string)$row->idImmeuble] = [
                'nbLots' => intval($row->nbLots ?? 0),
                'nbArretes' => intval($row->nbArretes ?? 0)
            ];
        }

        echo json_encode(['counts' => $counts]);
        exit;
    }

    if ($action === "listImmeublesByTeleoperateurDataTable") {
        $draw = intval($_GET['draw'] ?? 1);
        $start = intval($_GET['start'] ?? 0);
        $length = intval($_GET['length'] ?? 25);
        $search = $_GET['search']['value'] ?? '';
        $statusFilter = $_GET['statusFilter'] ?? 'all';
        $idTeleoperateur = $_GET['idTeleoperateur'] ?? null;

        if (empty($idTeleoperateur)) {
            echo json_encode([
                "draw" => $draw,
                "recordsTotal" => 0,
                "recordsFiltered" => 0,
                "statusCounts" => [
                    'prospection' => 0,
                    'preparation' => 0,
                    'attente' => 0,
                    'validee' => 0,
                    'terminee' => 0,
                    'all' => 0
                ],
                "data" => []
            ]);
            exit;
        }

        $params = [':idTeleoperateur' => $idTeleoperateur];

        $columns = [
            'idImmeuble',
            'statusCampagneCB',
            'idTeleoperateur',
            'numeroImmeuble',
            'nomImmeubleSyndic',
            'departement',
            'adresse',
            'ville',
            'codePostal',
            'numeroImmatriculation',
            'nbLots',
            'latitude',
            'longitude'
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

        $where = " WHERE idTeleoperateur = :idTeleoperateur";

        if ($statusFilter !== 'all' && isset($statusCodeMapping[$statusFilter])) {
            $where .= " AND statusCampagneCB = :statusFilter";
            $params[':statusFilter'] = $statusCodeMapping[$statusFilter];
        }

        $db->query("SELECT COUNT(idImmeuble) as nb FROM wbccgroup_immeuble WHERE idTeleoperateur = :idTeleoperateur");
        $db->bind(':idTeleoperateur', $idTeleoperateur);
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

        $db->query("SELECT statusCampagneCB, COUNT(*) as count FROM wbccgroup_immeuble WHERE idTeleoperateur = :idTeleoperateur GROUP BY statusCampagneCB");
        $db->bind(':idTeleoperateur', $idTeleoperateur);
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

        $query = "SELECT * FROM wbccgroup_immeuble $where ORDER BY $orderColumnName $orderDirection LIMIT $start, $length";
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

            $data[] = [
                'idImmeuble' => $row->idImmeuble,
                'statusCampagneCB' => $row->statusCampagneCB ?? '',
                'teleoperateur' => $teleoperateur,
                'numeroImmeuble' => $row->numeroImmeuble ?? '',
                'nomImmeubleSyndic' => $row->nomImmeubleSyndic ?? '',
                'departement' => $row->departement ?? '',
                'adresse' => $row->adresse ?? '',
                'ville' => $row->ville ?? '',
                'codePostal' => $row->codePostal ?? '',
                'numeroImmatriculation' => $row->numeroImmatriculation ?? '',
                'nbLots' => $row->nbLots ?? '',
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

    if ($action === "getLotsByCompany") {
        $idCompany = $_GET['idCompany'] ?? null;
        $data = $CampagneCb->getLotsByCompany($idCompany);
        echo json_encode($data);
    }

    if ($action === "getLotsByContact") {
        $idContact = $_GET['idContact'] ?? null;
        $data = $CampagneCb->getLotsByContact($idContact);
        echo json_encode($data);
    }

    if ($action === "getRICByImmeuble") {
        $idImmeuble = $_GET['idImmeuble'] ?? null;
        $data = $CampagneCb->getRICByImmeuble($idImmeuble);
        echo json_encode($data);
    }

    if ($action === "getAllOrdresDuJour") {
        $data = $CampagneCb->getAllOrdresDuJour();
        echo json_encode($data);
    }

    if ($action === "deleteOrdresDuJourByReunion") {
        $idReunion = $_GET['idReunion'] ?? null;
        $idOrdreDuJour = $_GET['idOrdreDuJour'] ?? null;
        $data = $CampagneCb->deleteOrdresDuJourByReunion($idReunion, $idOrdreDuJour);
        echo json_encode($data);
    }

    if ($action === "addOrdresDuJourByReunion") {
        $idReunion = $_GET['idReunion'] ?? null;
        $idOrdreDuJour = $_GET['idOrdreDuJour'] ?? null;
        $data = $CampagneCb->addOrdresDuJourByReunion($idReunion, $idOrdreDuJour);
        echo json_encode($data);
    }

    if ($action === "getInteresseSyndic") {
        $idImmeuble = $_GET['idImmeuble'] ?? null;
        $data = $CampagneCb->getInteresseSyndic($idImmeuble);
        echo json_encode($data);
    }

    if ($action === "chooseDateCopro") {
        $token = $_GET['t'] ?? '';
        $data = $CampagneCb->chooseDateCoproFromToken((string) $token);
        echo json_encode($data);
    }

    if ($action === "croneDateConvenue") {
        $idImmeuble = $_GET['idImmeuble'] ?? null;
        $data = $CampagneCb->croneDateConvenue($idImmeuble);
        echo json_encode($data);
    }

    if ($action === "saveDocuments") {
        try {
            // Récupérer les paramètres d'identification
            $idImmeubleF = $_POST['idImmeubleF'] ?? null;
            $idContactF = $_POST['idContactF'] ?? null;
            $idCompanyF = $_POST['idCompanyF'] ?? null;

            // Vérifier qu'au moins un paramètre d'identification est présent
            if (empty($idImmeubleF) && empty($idContactF) && empty($idCompanyF)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Paramètres d\'identification manquants'
                ]);
                exit;
            }

            // Dossier de destination
            $uploadDir = __DIR__ . '/../../../public/documents/sondageRic/';

            $uploadedFiles = [];
            $categories = ['administratifs', 'financiers', 'techniques', 'autres'];

            // Traiter chaque catégorie de fichiers
            foreach ($categories as $category) {
                $fileKey = 'files_' . $category;

                if (isset($_FILES[$fileKey]) && !empty($_FILES[$fileKey]['tmp_name'][0])) {
                    $files = $_FILES[$fileKey];

                    // Parcourir tous les fichiers de cette catégorie
                    foreach ($files['tmp_name'] as $index => $tmpName) {
                        if ($files['error'][$index] === UPLOAD_ERR_OK) {
                            $originalName = $files['name'][$index];
                            $extension = pathinfo($originalName, PATHINFO_EXTENSION);

                            // Générer un nom de fichier unique
                            $safeFileName = date('YmdHis') . '_' . uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
                            $targetPath = $uploadDir . $safeFileName;

                            // Déplacer le fichier
                            if (move_uploaded_file($tmpName, $targetPath)) {
                                $uploadedFiles[] = [
                                    'originalName' => $originalName,
                                    'fileName' => $safeFileName,
                                    'category' => $category
                                ];
                            }
                        }
                    }
                }
            }

            // Vérifier qu'au moins un fichier a été uploadé
            if (empty($uploadedFiles)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Aucun fichier n\'a été téléchargé'
                ]);
                exit;
            }

            // Sauvegarder les documents dans la base de données
            $savedDocuments = $CampagneCb->saveDocuments(
                $uploadedFiles,
                $idImmeubleF,
                $idContactF,
                $idCompanyF
            );

            echo json_encode([
                'success' => true,
                'message' => 'Les documents ont été enregistrés avec succès',
                'documents' => $savedDocuments
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Erreur lors de l\'enregistrement : ' . $e->getMessage()
            ]);
        }
    }


    if ($action === "getProchaineReunion") {
        $idImmeuble = $_GET['idImmeuble'] ?? null;

        $reunion = $CampagneCb->getProchaineReunionAvantVente($idImmeuble);

        echo json_encode([
            'success' => true,
            'reunion' => $reunion
        ]);
        exit;
    }



    if ($action === "getLotsByImmeuble") {
        $idImmeuble = $_GET['idImmeuble'] ?? null;
        $data = $CampagneCb->getLotsByImmeuble($idImmeuble);
        echo json_encode($data);
    }


    if ($action === "getMeetConfig") {

        $idReunion = $_GET['idReunion'] ?? null;

        if (!$idReunion) {
            echo json_encode([
                'success' => false,
                'message' => 'ID réunion manquant'
            ]);
            exit;
        }

        // TODO plus tard : contrôle droits utilisateur

        echo json_encode([
            'success' => true,
            'provider' => 'jitsi',
            'domain' => 'meet.jit.si',
            'room' => 'reunion_' . intval($idReunion),
            'options' => [
                'startWithAudioMuted' => true,
                'startWithVideoMuted' => true,
                'disableInviteFunctions' => true,
                'prejoinPageEnabled' => false,
                'enableWelcomePage' => false,
                'enableClosePage' => false
            ]
        ]);
        exit;
    }
}
