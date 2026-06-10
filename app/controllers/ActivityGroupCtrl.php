<?php
class ActivityGroupCtrl extends Controller
{
    // Tous les modèles
    private $activityGroup;
    private $companyGroupModel;
    private $contactGroupModel;
    private $statusModel;
    private $historyGroupModel;
    private $metierModel;
    private $utilisateurModel;
    private $siteModel;

    public function __construct()
    {
        // Initialiser tous les modèles nécessaires
        $this->siteModel = $this->model('Site');
        $this->activityGroup = $this->model('ActivityGroup');
        $this->companyGroupModel = $this->model('CompanyGroup');
        $this->contactGroupModel = $this->model('ContactGroup');
        $this->statusModel = $this->model('StatusCompany');
        $this->historyGroupModel = $this->model('HistoryGroup');
        $this->metierModel = $this->model('Metier');
        $this->utilisateurModel = $this->model('Utilisateur'); // Correction ici - le $ est en trop
    }

    /**
     * Page d'accueil de gestion des activités
     */
    public function index($page = '')
    {
        // Récupérer les filtres à partir de l'URL s'ils existent
        $role = $_SESSION['connectedUser']->role;
        $idSite = $_SESSION['connectedUser']->idSite;
        $site = ($role != 1 && $role != 2) ? "$idSite" : "";
        $periodeRealise = "";
        $dateRealise1 = "";
        $dateRealise2 = "";
        $periode = "";
        $date1 = "";
        $date2 = "";
        $type = "aFaire";
        $codeActivity = "";
        $gestionnaire =  ($role != 1 && $role != 2 && Role::connectedUser()->directeurCommercial != "1") ? Role::connectedUser()->idUtilisateur : "";
        if (isset($_GET)) {
            $form = getForm($_GET);
            extract($form);
        }

        $dataGen = [];
        $gestionnaires = [];
        $allGestionnaires = [];
        if ($site != "") {
            $gestionnaires = $this->utilisateurModel->getUserByidsRoles(12, 5, "Télé-Opérateur", ($site));
        } else {
            $gestionnaires = $this->utilisateurModel->getUserByidsRoles(12, 5, "Télé-Opérateur", "");
        }
        $allGestionnaires = $gestionnaires;
        if ($role  == 2 || $role  == 1) {
            $allGestionnaires = $this->utilisateurModel->getUserByidsRoles(12, 5, "Télé-Opérateur", "");
        }
        $typeTaches = $this->activityGroup->getActivitiesDB(0,  "priorite", 'ASC');
        $sites = $this->siteModel->getAllSites();

        $data = [
            'titre' => 'Liste des Tâches',
            "sites" => $sites,
            "site" => $site,
            "typeTaches" => $typeTaches,
            "dataGen" => $dataGen,
            "gestionnaire" => $gestionnaire,
            "periode" => $periode,
            "date1" => $date1,
            "date2" => $date2,
            "periodeRealise" => $periodeRealise,
            "dateRealise1" => $dateRealise1,
            "dateRealise2" => $dateRealise2,
            "type" => $type,
            "codeActivity" => $codeActivity,
            "gestionnaires" => $gestionnaires,
            "allGestionnaires" => $allGestionnaires
        ];

        $this->view('crm/activity/indexActivity', $data);
    }

    /**
     * Affiche les détails d'une activité
     */
    public function activity($id)
    {
        // Charger les détails de l'activité
        $activity = $this->activityGroup->findActivityById($id);

        if (!$activity) {
            $this->redirectToMethod("ActivityGroupCtrl", "activity");
            return;
        }

        $data = [
            'activity' => $activity
        ];

        $this->view('crm/activity/activity_details', $data);
    }

    /**
     * API pour charger toutes les activités avec filtres
     */
    public function allActivities()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Récupération des filtres
            $tabUsers = isset($_POST['tabUsers']) ? $_POST['tabUsers'] : [];
            $user = isset($_POST['user']) ? $_POST['user'] : '';
            $periode = isset($_POST['periode']) ? $_POST['periode'] : '';
            $date1 = isset($_POST['date1']) ? $_POST['date1'] : '';
            $date2 = isset($_POST['date2']) ? $_POST['date2'] : '';
            $type = isset($_POST['type']) ? $_POST['type'] : '';
            $rechercheRapide = isset($_POST['rechercheRapide']) ? $_POST['rechercheRapide'] : '';

            // Appliquer les filtres et retourner les résultats
            $activities = $this->activityGroup->getFilteredActivities([
                'user' => $user,
                'periode' => $periode,
                'date1' => $date1,
                'date2' => $date2,
                'type' => $type,
                'rechercheRapide' => $rechercheRapide
            ]);

            // S'assurer que c'est un tableau
            $activities = is_array($activities) ? $activities : [];

            // Formatage des données pour DataTables
            $data = [];
            foreach ($activities as $activity) {
                $startDate = new DateTime($activity->startTime);
                $endDate = new DateTime($activity->endTime ?? $activity->startTime);
                $now = new DateTime();

                // Calcul du retard
                $retard = 'Non';
                $nbrJoursRetard = '0 jours';

                if ($endDate < $now && $activity->isCleared !== 'True') {
                    $retard = 'Oui';
                    $diff = $now->diff($endDate);
                    $nbrJoursRetard = $diff->days . ' jours';
                }

                $data[] = [
                    'idActivity' => $activity->idActivity,
                    'regarding' => $activity->regarding,
                    'gestionnaire' => $activity->organizer,
                    'start' => $startDate->format('d-m-Y H:i'),
                    'end' => $endDate->format('d-m-Y H:i'),
                    'retard' => $retard,
                    'nbrJoursRetard' => $nbrJoursRetard,
                    'activityType' => $activity->activityType,
                    'location' => $activity->location,
                    'isCleared' => $activity->isCleared,
                    'codeActivity' => $activity->codeActivity,
                    'idOpportunityF' => 0, // À adapter selon votre structure
                    'role' => $_SESSION['connectedUser']->idRole
                ];
            }

            echo json_encode([
                'status' => 'success',
                'data' => $data
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Méthode non autorisée'
            ]);
        }
    }

    /**
     * Transfert d'activités entre utilisateurs
     */
    public function transfererActivity()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $idActivities = $_POST['idActivities'] ?? '';
            $user = $_POST['user'] ?? null;

            if (empty($idActivities) || !$user) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Paramètres manquants'
                ]);
                return;
            }

            // Conversion de la chaîne en tableau
            $activityIds = explode(';', rtrim($idActivities, ';'));

            $success = true;
            foreach ($activityIds as $id) {
                if (!empty($id)) {
                    $result = $this->activityGroup->updateActivity($id, [
                        'organizer' => $user['organizer'],
                        'organizerGuid' => $user['organizerGuid'],
                        'idUtilisateurF' => $user['idUtilisateur']
                    ]);

                    if (!$result) {
                        $success = false;
                    }
                }
            }

            if ($success) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Transfert effectué avec succès'
                ]);
            } else {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Erreur lors du transfert'
                ]);
            }
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Méthode non autorisée'
            ]);
        }
    }

    /**
     * Trouve une activité par son code
     */
    public function findActivityDBByCodeActivity()
    {
        if (isset($_GET['codeActivity'])) {
            $codeActivity = $_GET['codeActivity'];
            $activity = $this->activityGroup->findByCode($codeActivity);

            if ($activity) {
                echo json_encode($activity);
            } else {
                echo json_encode("0");
            }
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Code d\'activité manquant'
            ]);
        }
    }
}
