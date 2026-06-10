<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

// Inclusion des fichiers nécessaires
require_once "../../../app/config/config.php";
require_once "../../../app/libraries/Database.php";
require_once "../../../app/libraries/SMTP.php";
require_once "../../../app/libraries/PHPMailer.php";
require_once "../../../app/libraries/Role.php";
require_once "../../../app/libraries/Utils.php";
require_once "../../../app/libraries/Model.php";
require_once "../../../app/models/ActivityGroup.php";

function handleError($errno, $errstr, $errfile, $errline)
{
    $response = [
        "status" => "error",
        "message" => $errstr,
        "file" => $errfile,
        "line" => $errline
    ];
    echo json_encode($response);
    exit;
}

set_error_handler("handleError");

$db = new Database();
$activityGroup = new ActivityGroup();

// Journaliser les requêtes pour le débogage
$requestMethod = $_SERVER['REQUEST_METHOD'];
//error_log("Requête {$requestMethod} reçue : " . json_encode($_REQUEST));

// Gestion des requêtes GET
if (isset($_GET['action'])) {
    try {
        switch ($_GET['action']) {
            case 'getActivitiesByContextId':
                // Validation des paramètres
                if (!isset($_GET['contextType']) || !isset($_GET['contextId'])) {
                    throw new Exception('Type de contexte et ID sont requis');
                }

                $contextType = $_GET['contextType'];
                $contextId = $_GET['contextId'];

                // Journalisation pour le débogage
                //error_log("Action reçue : getActivitiesByContextId");
                //error_log("Type de contexte : " . $contextType);
                //error_log("ID de contexte : " . $contextId);

                // Récupération des activités selon le contexte
                switch ($contextType) {
                    case 'contact':
                        $activities = $activityGroup->getActivitiesByContact($contextId);
                        break;
                    case 'company':
                        $activities = $activityGroup->getActivitiesByCompany($contextId);
                        break;
                    default:
                        throw new Exception('Type de contexte invalide');
                }

                // Vérification si des activités ont été trouvées
                if (empty($activities)) {
                    echo json_encode([
                        'status' => 'success',
                        'data' => [],
                        'message' => 'Aucune activité trouvée pour ce contexte'
                    ]);
                    exit;
                }

                // Conversion des dates pour formater correctement
                foreach ($activities as &$activity) {
                    // Assurer que les dates sont en format ISO
                    if (isset($activity->startTime)) {
                        $activity->startTime = date('Y-m-d\TH:i:s', strtotime($activity->startTime));
                    }
                    if (isset($activity->endTime)) {
                        $activity->endTime = date('Y-m-d\TH:i:s', strtotime($activity->endTime));
                    }
                    if (isset($activity->createDate)) {
                        $activity->createDate = date('Y-m-d\TH:i:s', strtotime($activity->createDate));
                    }
                    if (isset($activity->editDate)) {
                        $activity->editDate = date('Y-m-d\TH:i:s', strtotime($activity->editDate));
                    }
                }
                unset($activity); // Détruire la référence

                // Réponse avec les activités
                echo json_encode([
                    'status' => 'success',
                    'data' => $activities
                ]);
                break;

            case 'find':
                if (!isset($_GET['id'])) {
                    throw new Exception('ID de l\'activité manquant');
                }
                $activity = $activityGroup->findActivityById($_GET['id']);

                // Conversion des dates
                if ($activity) {
                    if (isset($activity->startTime)) {
                        $activity->startTime = date('Y-m-d\TH:i:s', strtotime($activity->startTime));
                    }
                    if (isset($activity->endTime)) {
                        $activity->endTime = date('Y-m-d\TH:i:s', strtotime($activity->endTime));
                    }
                    if (isset($activity->createDate)) {
                        $activity->createDate = date('Y-m-d\TH:i:s', strtotime($activity->createDate));
                    }
                    if (isset($activity->editDate)) {
                        $activity->editDate = date('Y-m-d\TH:i:s', strtotime($activity->editDate));
                    }
                }

                echo json_encode([
                    'status' => 'success',
                    'data' => $activity
                ]);
                break;

            case 'getFilteredActivities':
                // Obtention des paramètres de filtre
                $contextType = $_GET['contextType'] ?? '';
                $contextId = $_GET['contextId'] ?? 0;
                $date = $_GET['date'] ?? '';
                $regarding = $_GET['regarding'] ?? '';
                $organizer = $_GET['organizer'] ?? '';
                $status = $_GET['status'] ?? 'all'; // 'pending', 'completed', 'all'

                // Validation des paramètres essentiels
                if (!$contextType || !$contextId) {
                    throw new Exception('Type de contexte et ID sont requis');
                }

                // Récupération des activités selon le contexte
                switch ($contextType) {
                    case 'contact':
                        $activities = $activityGroup->getActivitiesByContact($contextId);
                        break;
                    case 'company':
                        $activities = $activityGroup->getActivitiesByCompany($contextId);
                        break;
                    default:
                        throw new Exception('Type de contexte invalide');
                }

                // Application des filtres
                $filteredActivities = [];
                foreach ($activities as $activity) {
                    // Filtre par date
                    if ($date && date('Y-m-d', strtotime($activity->startTime)) !== $date) {
                        continue;
                    }

                    // Filtre par objet
                    if ($regarding && !stripos($activity->regarding, $regarding)) {
                        continue;
                    }

                    // Filtre par organisateur
                    if ($organizer && !stripos($activity->organizer, $organizer)) {
                        continue;
                    }

                    // Filtre par statut
                    if ($status === 'pending' && $activity->isCleared === 'True') {
                        continue;
                    }
                    if ($status === 'completed' && $activity->isCleared !== 'True') {
                        continue;
                    }

                    // Conversion des dates pour formater correctement
                    if (isset($activity->startTime)) {
                        $activity->startTime = date('Y-m-d\TH:i:s', strtotime($activity->startTime));
                    }
                    if (isset($activity->endTime)) {
                        $activity->endTime = date('Y-m-d\TH:i:s', strtotime($activity->endTime));
                    }
                    if (isset($activity->createDate)) {
                        $activity->createDate = date('Y-m-d\TH:i:s', strtotime($activity->createDate));
                    }
                    if (isset($activity->editDate)) {
                        $activity->editDate = date('Y-m-d\TH:i:s', strtotime($activity->editDate));
                    }

                    $filteredActivities[] = $activity;
                }

                echo json_encode([
                    'status' => 'success',
                    'data' => $filteredActivities,
                    'count' => count($filteredActivities)
                ]);
                break;
            case 'getActivitiesDataTable':
                $db = new Database();
                $draw = intval($_GET['draw']);
                $start = intval($_GET['start']);
                $length = intval($_GET['length']);
                $search = ($_GET['search']['value']);
                $site = $_GET['site'];
                $gestionnaire = $_GET['gestionnaire'];
                $type = $_GET['type'];
                $codeActivity = $_GET['codeActivity'];
                $periode = $_GET['periode'];
                $date1 = $_GET['date1'];
                $date2 = $_GET['date2'];
                $periodeRealise = $_GET['periodeRealise'];
                $dateRealise1 = $_GET['dateRealise1'];
                $dateRealise2 = $_GET['dateRealise2'];
                $params = [];
                $columns = ['idActivity', 'idActivity', 'idActivity', 'idActivity',  'activityType', 'nomContact', 'nomCompany', 'regarding',  'organizer', 'nomSite', 'startTime', 'endTime', 'a.editDate', 'endTime', 'endTime', 'requestClose',  'location'];
                $today = date('Y-m-d');

                $orderColumnIndex = isset($_GET['order'][0]['column']) ? intval($_GET['order'][0]['column']) : 0;
                $orderColumnName = $columns[$orderColumnIndex]; // correspond à ['id', 'name', 'email']
                $orderDirection = (isset($_GET['order'][0]['dir']) && $_GET['order'][0]['dir'] === 'asc') ? 'ASC' : 'DESC';

                // Sélection des colonnes nécessaires UNIQUEMENT
                $select = "isCleared, idActivity, regarding, nomSite, startTime, endTime, a.editDate, location , requestClose, activityType, organizer, codeActivity, nomContact, nomCompany";

                $where = " WHERE  idOrganizer = u.idUtilisateur AND u.idSiteF = s.idSite AND codeActivity IS NOT NULL AND codeActivity != '' AND codeActivity != '0' ";

                //FILTRE PAR TYPE
                if (!empty($type)) {
                    if ($type == "termine") {
                        $where .= " AND a.isCleared = 'True' ";
                    } else {
                        if ($type == "aFaire") {
                            $where .= " AND a.isCleared = 'False'  ";
                        } else {
                            if ($type == "retard") {
                                $where .= " AND a.endTime < '$today' AND isCleared='False' ";
                            }
                        }
                    }
                }

                // Total Non filtré
                $db->query("SELECT COUNT(idActivity) as nb FROM wbccgroup_activity a, wbcc_site s, wbcc_utilisateur u $where  ");
                $totalRecords = $db->single()->nb;

                //FILTRER PAR SITE
                if (!empty($site)) {
                    $where .= " AND s.idSite =:site ";
                    $params[':site'] = $site;
                }

                //FILTRER PAR GESTIONNAIRE
                if (!empty($gestionnaire)) {
                    $where .= " AND a.idOrganizer =:gestionnaire ";
                    $params[':gestionnaire'] = $gestionnaire;
                }

                //FILTRE PAR TACHE
                if (!empty($codeActivity)) {
                    $where .= " AND (codeActivity = :codeActivity )";
                    $params[':codeActivity'] =  $codeActivity;
                }

                //FILTRER PAR PERIODE
                if ($periode != "" && $periode != "all") {
                    if ($periode == "today") {
                        $where .= " AND endTime LIKE '%$today%' ";
                    } else {
                        if ($periode == "day") {
                            $where .= " AND endTime LIKE '%$date1%' ";
                        } else {
                            $where .= " AND   endTime >= '$date1' AND endTime <= '$date2'  ";
                        }
                    }
                }

                //FILTRER PAR PERIODE REALISE
                if ($periodeRealise != "" && $periodeRealise != "all") {
                    if ($periodeRealise == "today") {
                        $where .= " AND a.editDate LIKE '%$today%' ";
                    } else {
                        if ($periodeRealise == "day") {
                            $where .= " AND a.editDate LIKE '%$dateRealise1%' ";
                        } else {
                            $where .= " AND   a.editDate >= '$dateRealise1' AND a.editDate <= '$dateRealise2'  ";
                        }
                    }
                }

                // Recherche 
                if (!empty($search)) {
                    $where .= " AND (regarding LIKE :search OR nomSite LIKE :search OR a.activityType LIKE :search OR a.nomContact LIKE :search OR a.nomCompany LIKE :search )";
                    $params[':search'] = '%' . $search . '%';
                }

                //Total  filtré
                $db->query("SELECT COUNT(idActivity) as nb FROM wbccgroup_activity a, wbcc_site s, wbcc_utilisateur u $where  ");
                foreach ($params as $key => $val) {
                    $db->bind($key, $val, null);
                }
                $filteredRecords = $db->single()->nb;

                //RECUPERATION DES DONNEES DE PAGINATION
                $query = "SELECT $select FROM wbccgroup_activity a, wbcc_site s, wbcc_utilisateur u $where  ORDER BY $orderColumnName $orderDirection LIMIT $start, $length";
                $db->query($query);
                // echo json_encode($query);
                // die;
                foreach ($params as $key => $val) {
                    $db->bind($key, $val, null);
                }
                $result = $db->resultSet();

                $data = [];
                foreach ($result as $key => $row) {
                    $data[] = [
                        "$row->idActivity",
                        "$row->idActivity",
                        "$row->idActivity",
                        "$row->idActivity",
                        $row->activityType,
                        $row->nomContact,
                        $row->nomCompany,
                        $row->regarding,
                        $row->organizer,
                        $row->nomSite,
                        date("d/m/Y", strtotime($row->startTime)),
                        date("d/m/Y", strtotime($row->endTime)),
                        $row->isCleared == 'True' ? date("d/m/Y", strtotime($row->editDate)) : "",
                        ($row->endTime > $today ? "Non" : "Oui"),
                        isset($row->endTime) ? (date($row->endTime) < date('Y-m-d') && date_diff(date_create($row->endTime), date_create(date("Y-m-d")))->format("%a") > 0 ? date_diff(date_create($row->endTime), date_create(date("Y-m-d")))->format("%a jours") : '') : "",
                        ($row->requestClose == "1" ? "A clôturer" : "-"),
                        $row->location,
                        $row->isCleared,
                    ];
                }

                // Réponse JSON
                echo json_encode([
                    "draw" => $draw,
                    "recordsTotal" => $totalRecords,
                    "recordsFiltered" => $filteredRecords,
                    "data" => $data
                ]);
                break;
            default:
                throw new Exception('Action non reconnue');
        }
    } catch (Exception $e) {
        //error_log('Erreur dans activity.php : ' . $e->getMessage());
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

// Si aucune action n'est spécifiée
if (!isset($_GET['action']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode([
        'status' => 'error',
        'message' => 'Aucune action spécifiée'
    ]);
    exit;
}

// Gestion des requêtes POST pour actions sur les tâches
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Décodage du JSON si c'est fourni
        $contentType = isset($_SERVER["CONTENT_TYPE"]) ? trim($_SERVER["CONTENT_TYPE"]) : '';

        if (strpos($contentType, 'application/json') !== false) {
            $postData = json_decode(file_get_contents("php://input"), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Erreur dans le format JSON: ' . json_last_error_msg());
            }

            // Fusion des données JSON avec $_POST
            if (is_array($postData)) {
                $_POST = array_merge($_POST, $postData);
            }
        }

        // Vérifier l'action demandée
        if (!isset($_POST['action'])) {
            throw new Exception('Action non spécifiée');
        }

        switch ($_POST['action']) {
            case 'qualifyContext':
                // Validation des paramètres
                $contextType = $_POST['contextType'] ?? null;
                $contextId = $_POST['contextId'] ?? null;
                $qualificationLevel = $_POST['qualificationLevel'] ?? null;
                $idUser = $_POST['idUser'] ?? null;
                $fullNameUser = $_POST['fullNameUser'] ?? null;
                $numeroAuteur = $_POST['numeroAuteur'] ?? null;

                // Journalisation des paramètres pour le débogage
                //error_log("Paramètres reçus: contextType=$contextType, contextId=$contextId, idUser=$idUser, fullName=$fullNameUser");

                // Vérification des paramètres
                if (!$contextType || !$contextId || $qualificationLevel === null || !$idUser || !$fullNameUser || !$numeroAuteur) {
                    throw new Exception('Paramètres de qualification incomplets');
                }

                // Appel de la méthode closeActivityByCode en fonction du type de contexte
                switch ($contextType) {
                    case 'company':
                        $result = closeActivityByCode(1, null, $contextId, $fullNameUser, $numeroAuteur, $idUser, 'qualifier', 'Note de
qualification', 'Qualification de la société');
                        break;
                    case 'contact':
                        $result = closeActivityByCode(1, $contextId, null, $fullNameUser, $numeroAuteur, $idUser, 'qualifier', 'Note de
qualification', 'Qualification du contact');
                        break;
                    default:
                        throw new Exception('Type de contexte invalide');
                }

                // Vérification du résultat
                if ($result) {
                    //error_log("Qualification réussie pour $contextType ID=$contextId");
                    echo json_encode([
                        'status' => 'success',
                        'message' => 'Qualification mise à jour avec succès'
                    ]);
                } else {
                    //error_log("Échec de la qualification pour $contextType ID=$contextId");
                    throw new Exception('Échec de la mise à jour de la qualification');
                }
                break;

            case 'completeActivity':
                // Validation des paramètres
                $activityId = $_POST['activityId'] ?? null;
                $idUser = $_POST['idUser'] ?? null;
                $fullNameUser = $_POST['fullNameUser'] ?? null;
                $comments = $_POST['comments'] ?? '';

                if (!$activityId || !$idUser || !$fullNameUser) {
                    throw new Exception('Paramètres incomplets pour clôturer la tâche');
                }

                // Marquer l'activité comme terminée
                $db->query("UPDATE wbccgroup_activity SET
isCleared = 'True',
realisedBy = :realisedBy,
idRealisedBy = :idRealisedBy,
editDate = NOW(),
details = CONCAT(IFNULL(details, ''), '\n\nCommentaire de clôture: ', :comments)
WHERE idActivity = :activityId");

                $db->bind(':realisedBy', $fullNameUser);
                $db->bind(':idRealisedBy', $idUser);
                $db->bind(':comments', $comments);
                $db->bind(':activityId', $activityId);

                if ($db->execute()) {
                    echo json_encode([
                        'status' => 'success',
                        'message' => 'Tâche clôturée avec succès'
                    ]);
                } else {
                    throw new Exception('Échec de la clôture de la tâche');
                }
                break;

            case 'updateActivity':
                // Validation des paramètres
                $activityId = $_POST['activityId'] ?? null;
                $regarding = $_POST['regarding'] ?? null;
                $details = $_POST['details'] ?? null;
                $organizer = $_POST['organizer'] ?? null;
                $startTime = $_POST['startTime'] ?? null;

                if (!$activityId) {
                    throw new Exception('ID d\'activité manquant');
                }

                // Préparer la requête de mise à jour
                $sql = "UPDATE wbccgroup_activity SET editDate = NOW()";
                $params = [];

                if ($regarding !== null) {
                    $sql .= ", regarding = :regarding";
                    $params[':regarding'] = $regarding;
                }

                if ($details !== null) {
                    $sql .= ", details = :details";
                    $params[':details'] = $details;
                }

                if ($organizer !== null) {
                    $sql .= ", organizer = :organizer";
                    $params[':organizer'] = $organizer;
                }

                if ($startTime !== null) {
                    $sql .= ", startTime = :startTime";
                    $params[':startTime'] = $startTime;
                }

                $sql .= " WHERE idActivity = :activityId";
                $params[':activityId'] = $activityId;

                $db->query($sql);

                foreach ($params as $param => $value) {
                    $db->bind($param, $value);
                }

                if ($db->execute()) {
                    echo json_encode([
                        'status' => 'success',
                        'message' => 'Activité mise à jour avec succès'
                    ]);
                } else {
                    throw new Exception('Échec de la mise à jour de l\'activité');
                }
                break;

            case 'createActivity':
                // Validation des paramètres
                $contextType = $_POST['contextType'] ?? null;
                $contextId = $_POST['contextId'] ?? null;
                $regarding = $_POST['regarding'] ?? null;
                $details = $_POST['details'] ?? '';
                $organizer = $_POST['organizer'] ?? null;
                $startTime = $_POST['startTime'] ?? null;
                $idUser = $_POST['idUser'] ?? null;

                if (!$contextType || !$contextId || !$regarding || !$startTime || !$idUser) {
                    throw new Exception('Paramètres incomplets pour créer une activité');
                }

                // Insérer la nouvelle activité
                $db->query("INSERT INTO wbccgroup_activity
(regarding, details, startTime, createDate, organizer, idUtilisateurF, isCleared, source)
VALUES
(:regarding, :details, :startTime, NOW(), :organizer, :idUser, 'False', 'Extranet')");

                $db->bind(':regarding', $regarding);
                $db->bind(':details', $details);
                $db->bind(':startTime', $startTime);
                $db->bind(':organizer', $organizer);
                $db->bind(':idUser', $idUser);

                if ($db->execute()) {
                    $activityId = $db->lastInsertId();

                    // Lier l'activité au contexte approprié
                    if ($contextType === 'company') {
                        $db->query("INSERT INTO wbccgroup_company_activity
(idCompanyF, idActivityF, createDate)
VALUES
(:idCompany, :idActivity, NOW())");
                        $db->bind(':idCompany', $contextId);
                        $db->bind(':idActivity', $activityId);
                        $db->execute();
                    } else if ($contextType === 'contact') {
                        $db->query("INSERT INTO wbccgroup_contact_activity
(idContactF, idActivityF, createDate)
VALUES
(:idContact, :idActivity, NOW())");
                        $db->bind(':idContact', $contextId);
                        $db->bind(':idActivity', $activityId);
                        $db->execute();
                    }

                    echo json_encode([
                        'status' => 'success',
                        'message' => 'Activité créée avec succès',
                        'data' => ['idActivity' => $activityId]
                    ]);
                } else {
                    throw new Exception('Échec de la création de l\'activité');
                }
                break;
            case 'transfererTaches':
                // Pour déboguer, commençons par journaliser les données reçues
                //error_log('transfererTaches - Données reçues: ' . json_encode($_POST));

                // Validation des paramètres
                if (!isset($_POST['tachesIds']) || !isset($_POST['destinataireIds'])) {
                    throw new Exception('Identifiants des tâches et destinataires requis');
                }

                $tachesIds = $_POST['tachesIds'];
                $destinataireIds = $_POST['destinataireIds'];

                // S'assurer que les données sont des tableaux
                if (!is_array($tachesIds)) {
                    $tachesIds = [$tachesIds];
                }
                if (!is_array($destinataireIds)) {
                    $destinataireIds = [$destinataireIds];
                }

                //error_log('tachesIds: ' . json_encode($tachesIds));
                //error_log('destinataireIds: ' . json_encode($destinataireIds));

                // Obtenir les informations des destinataires
                $destinatairesInfo = [];
                foreach ($destinataireIds as $destinataireId) {
                    // Requête pour joindre wbcc_utilisateur et wbcc_contact
                    $db->query("SELECT u.idUtilisateur, c.nomContact, c.prenomContact, c.fullName
FROM wbcc_utilisateur u
LEFT JOIN wbcc_contact c ON u.idContactF = c.idContact
WHERE u.idUtilisateur = :id");
                    $db->bind(':id', $destinataireId);
                    $info = $db->single();

                    if ($info) {
                        // Utiliser fullName s'il existe, sinon combiner prénom et nom
                        $fullName = $info->fullName;
                        if (empty($fullName)) {
                            $fullName = trim($info->prenomContact . ' ' . $info->nomContact);
                        }

                        // Si toujours vide, utiliser l'ID comme fallback
                        $destinatairesInfo[$destinataireId] = !empty($fullName) ? $fullName : ('Utilisateur ' . $destinataireId);
                    }
                }

                if (empty($destinatairesInfo)) {
                    throw new Exception('Aucun destinataire valide trouvé');
                }

                // Créer une chaîne avec tous les noms des destinataires
                $destinatairesNoms = implode(', ', array_values($destinatairesInfo));

                // Mettre à jour chaque tâche
                $updatedCount = 0;
                foreach ($tachesIds as $idActivity) {
                    $db->query("UPDATE wbccgroup_activity
SET organizerGuid = :destinataireId,
organizer = :destinataireName,
idPlanifierPar = :destinataireId,
editDate = NOW()
WHERE idActivity = :idActivity");

                    // Si plusieurs destinataires, utiliser le premier ID mais lister tous les noms
                    $db->bind(':destinataireId', $destinataireIds[0]);
                    $db->bind(':destinataireName', $destinatairesNoms);
                    $db->bind(':idActivity', $idActivity);

                    if ($db->execute()) {
                        $updatedCount++;
                    }
                }

                echo json_encode([
                    'status' => 'success',
                    'message' => "Transfert réussi : $updatedCount tâches transférées",
                    'count' => $updatedCount
                ]);
                break;

            default:
                throw new Exception('Action non reconnue');
        }
    } catch (Exception $e) {
        //error_log('Erreur dans le traitement POST : ' . $e->getMessage());
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit;
}
