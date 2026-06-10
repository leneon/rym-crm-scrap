<?php
ini_set('memory_limit', '2048M');
class CampagneCtrl extends Controller
{
    private $campagneModel;
    private $companyGroupModel;
    private $contactGroupModel;
    private $companyModel;
    private $scriptModel;
    private $immeubleGroupModel;
    private $supportFormationModel;
    public function __construct()
    {
        $this->companyGroupModel = $this->model('CompanyGroup');
        $this->contactGroupModel = $this->model('ContactGroup');
        $this->companyModel = $this->model('Company');
        $this->scriptModel = $this->model('Script');
        $this->campagneModel = $this->model('Campagne');
        $this->immeubleGroupModel = $this->model('ImmeubleGroup');
        $this->supportFormationModel = $this->model('SupportFormation');
    }

    public function espace()
    {
        // Vérifie si un agent est connecté
        $connectedUser = $_SESSION['connectedUser'] ?? null;
        $isAgent =  $connectedUser->idRole != 1; // à adapter selon ta structure
        $agent = false;
        if ($isAgent) {
            $agent = $this->campagneModel->getAgentByLogin($connectedUser->login);
        }

        $this->view('campagne/espace', [
            "agent" => $agent,
            "connectedUser" => $connectedUser
        ]);
    }

    public function comptabilite()
    {
        $connectedUser = $_SESSION['connectedUser'] ?? null;

        // Récupération des données initiales
        $campagnes = $this->campagneModel->getAllCampagnes();
        $agents = $this->campagneModel->getAllAgents();

        // Vérifie si un agent est connecté
        $connectedUser = $_SESSION['connectedUser'] ?? null;
        $isAgent =   $connectedUser->idRole != 1 && $connectedUser->idRole != 31; // à adapter selon ta structure
        $agent = false;
        if ($isAgent) {
            $agent = $this->campagneModel->getAgentByLogin($connectedUser->login);
        }

        // Application éventuelle de filtres (GET)
        $filters = [
            'dateDebut'   => $_GET['dateDebut'] ?? '',
            'dateFin'     => $_GET['dateFin'] ?? '',
            'idAgent'     => $_GET['idAgent'] ?? '',
            'campaign'    => $_GET['campaign'] ?? '',
            'StatusText'  => $_GET['StatusText'] ?? '',
            'Cost'        => $_GET['Cost'] ?? ''
        ];

        // $comptaData = $this->campagneModel->getAllComptaFiltre($filters);

        $this->view('campagne/comptabilite', [
            "campagnes" => $campagnes,
            "agents" => $agents,
            "filters" => $filters,
            // "comptaData" => $comptaData['data'],
            'connectedUser' => $connectedUser,
            'isAgent' => $isAgent,
            "agent" => $agent
        ]);
    }

    public function production()
    {
        $campagne = $this->campagneModel->getAllCampagnes();
        $agents = $this->campagneModel->getAllAgents();

        // Vérifie si un utilisateur est en session
        $connectedUser = $_SESSION['connectedUser'] ?? null;

        $isAgent = false;
        $agent = false;

        if ($connectedUser && isset($connectedUser->idRole)) {

            // Rôle agent
            $isAgent = ($connectedUser->idRole != 1 && $connectedUser->idRole != 31);

            if ($isAgent && isset($connectedUser->login)) {
                $agent = $this->campagneModel->getAgentByLogin($connectedUser->login);
            }
        }

        $this->view('campagne/appels', [
            'campagne' => $campagne,
            'agents'   => $agents,
            'connectedUser' => $connectedUser,
            'isAgent' => $isAgent,
            "agent" => $agent
        ]);
    }


    public function index()
    {

        if ($_SESSION && $_SESSION['connectedUser']) {
        } else {
            if (isset($_GET) && isset($_GET['source']) && $_GET['source'] == "jobrym") {
                // var_dump($_GET);
                extract($_GET);
                $user = new stdClass();
                $user->idUtilisateur = 21;
                $user->numeroContact = 21;
                $user->fullName = $fullName;
                $user->civiliteContact = $civilite;
                $user->prenomContact = $prenom;
                $user->nomContact = $nom;
                $user->prenom = $prenom;
                $user->nom = $nom;
                $user->idRole = 24;
                $user->accessibilite = "";
                $_SESSION['source'] = $_GET['source'];
                $_SESSION['nomUser'] = $user;
                $_SESSION['connectedUser'] = $user;
                $_SESSION['connectedUser']->nomSite = "";
                $_SESSION['connectedUser']->idSite = "";
                $_SESSION['connectedUser']->idUtilisateur = 21;
                $_SESSION['connectedUser']->fullName = $fullName;
                $site = false;
                if ($site) {
                    $_SESSION['connectedUser']->nomSite = $site->nomSite;
                    $_SESSION['connectedUser']->idSite = $site->idSite;
                }
            }
        }


        if ($_SESSION && $_SESSION['connectedUser']) {
            $scripts = $this->scriptModel->getAlls();
            $data =
                [
                    "scripts" => $scripts,
                    'connectedUser' => $_SESSION
                ];
            $this->view('campagne/index', $data);
        } else {
            $this->redirectToMethod("Home", "index");
        }
    }

    public function indexSociete($idSociete)
    {
        if ($_SESSION && isset($_SESSION['connectedUser']) && $_SESSION['connectedUser']) {
        } else {
            if (isset($_GET) && isset($_GET['source']) && $_GET['source'] == "jobrym") {
                // var_dump($_GET);
                extract($_GET);
                $user = new stdClass();
                $user->idUtilisateur = 21;
                $user->numeroContact = 21;
                $user->fullName = $fullName;
                $user->civiliteContact = $civilite;
                $user->prenomContact = $prenom;
                $user->nomContact = $nom;
                $user->prenom = $prenom;
                $user->nom = $nom;
                $user->idRole = 24;
                $user->accessibilite = "";
                $_SESSION['source'] = $_GET['source'];
                $_SESSION['nomUser'] = $user;
                $_SESSION['connectedUser'] = $user;
                $_SESSION['connectedUser']->nomSite = "";
                $_SESSION['connectedUser']->idSite = "";
                $_SESSION['connectedUser']->idUtilisateur = 21;
                $_SESSION['connectedUser']->fullName = $fullName;
                $site = false;
                if ($site) {
                    $_SESSION['connectedUser']->nomSite = $site->nomSite;
                    $_SESSION['connectedUser']->idSite = $site->idSite;
                }
            }
        }

        if ($_SESSION && $_SESSION['connectedUser']) {
            $scripts = $this->scriptModel->getByIdSociete($idSociete);
            $societe = findItemByColumn("gestion_societe_rym", "idSociete", $idSociete);
            $supports = $this->supportFormationModel->getSupportsBySociete($idSociete, 1);
            $data = [
                "scripts" => $scripts,
                "societe" => $societe,
                'connectedUser' => $_SESSION,
                "supports" => $supports
            ];
            $this->view('campagne/indexSociete', $data);
        } else {
            $this->redirectToMethod("Home", "index");
        }
    }

    public function script($idScript = '', $id = '')
    {
        if ($_SESSION && isset($_SESSION['connectedUser']) && $_SESSION['connectedUser']) {
        } else {
            if (isset($_GET) && isset($_GET['source']) && $_GET['source'] == "jobrym") {
                // var_dump($_GET);
                extract($_GET);
                $user = new stdClass();
                $user->idUtilisateur = 21;
                $user->numeroContact = 21;
                $user->fullName = $fullName;
                $user->civiliteContact = $civilite;
                $user->prenomContact = $prenom;
                $user->nomContact = $nom;
                $user->prenom = $prenom;
                $user->nom = $nom;
                $user->idRole = 24;
                $user->accessibilite = "";
                $_SESSION['source'] = $_GET['source'];
                $_SESSION['nomUser'] = $user;
                $_SESSION['connectedUser'] = $user;
                $_SESSION['connectedUser']->nomSite = "";
                $_SESSION['connectedUser']->idSite = "";
                $_SESSION['connectedUser']->idUtilisateur = 21;
                $_SESSION['connectedUser']->fullName = $fullName;
                $site = false;
                if ($site) {
                    $_SESSION['connectedUser']->nomSite = $site->nomSite;
                    $_SESSION['connectedUser']->idSite = $site->idSite;
                }
            }
        }

        if ($_SESSION && $_SESSION['connectedUser']) {
            $connectedUser = $_SESSION['connectedUser'];
            $tousCieAssurance = $this->companyModel->getCompaniesByIdStatut("ASSURANCE");

            if ($id != null && $id != '' && $idScript != null && $idScript != '') {
                $contact = false;
                $company = false;
                $gerant = false;
                $interlocuteur = false;
                $immeuble = false;
                $agence = false;
                $copro = false;
                $presiCS = false;
                $cie = false;
                $administrateur = false;
                $syndic = false;
                $societeEntretien = false;
                $contactSyndicBene = false;
                $architecte = false;

                $listCoproprietaires = [];

                $script = $this->scriptModel->findById($idScript);
                $lotsHabitationDetails = [];

                if ($script->typeContact == "B2B" || $script->typeContact == "PARTENARIAT" || $script->typeContact == "GENERALE") {
                    $company = $this->companyGroupModel->findById($id);
                    $immeubles = [];
                    $immeuble = false;
                    if ($company) {
                        $gerant = $this->contactGroupModel->findById($company->idGerantF);
                        $immeubles = $this->immeubleGroupModel->getImmeubleByCompany($company->idCompany, "adresse");
                        $immeuble = sizeof($immeubles) != 0 ? $immeubles[0] : false;
                    }


                    // AJOUT: Récupération des copropriétaires pour tous les types ou seulement GENERALE
                    if ($immeuble) {
                        $listCoproprietaires = $this->immeubleGroupModel->getCoproprietaires($immeuble->idImmeuble);
                        $lots = $this->immeubleGroupModel->getLotsByImmeuble($immeuble->idImmeuble);
                        if (!empty($lots)) {
                            $lotsHabitationDetails = array_map(function ($lot) {
                                return [
                                    'numero' => $lot->numeroApp ?? '',
                                    'etage' => $lot->etage ?? '',
                                    'codePorte' => $lot->codePorte ?? '',
                                    'tantieme' => $lot->tantieme ?? '',
                                    'batiment' => $lot->batiment ?? '',
                                    'occupant' => $lot->occupant ?? ''
                                ];
                            }, $lots);
                        }
                    }
                } else {
                    $contact = $this->contactGroupModel->findById($id);
                    $interlocuteur = $this->contactGroupModel->findById($id);
                    $gerant = $contact;
                }

                $questScript = $this->companyGroupModel->findQuestScript($id, $script->tableName, $script->typeContact);

                if (empty($lotsHabitationDetails) && $questScript && isset($questScript->idImmeuble) && !empty($questScript->idImmeuble)) {
                    $lots = $this->immeubleGroupModel->getLotsByImmeuble($questScript->idImmeuble);
                    if (!empty($lots)) {
                        $lotsHabitationDetails = array_map(function ($lot) {
                            return [
                                'numero' => $lot->numeroApp ?? '',
                                'etage' => $lot->etage ?? '',
                                'codePorte' => $lot->codePorte ?? '',
                                'tantieme' => $lot->tantieme ?? '',
                                'batiment' => $lot->batiment ?? '',
                                'occupant' => $lot->occupant ?? ''
                            ];
                        }, $lots);
                    }
                }

                if ($questScript) {
                    $questScript->lotsHabitationDetails = $lotsHabitationDetails;
                }

                if (!$gerant) {
                    if ($questScript && isset($questScript->idContactGroupF) && $questScript->idContactGroupF != null && $questScript->idContactGroupF != "") {
                        $gerant = $this->contactGroupModel->findById($questScript->idContactGroupF);
                    }
                }
                $interlocuteur = $gerant;

                if ($questScript && isset($questScript->idInterlocuteur) && $questScript->idInterlocuteur != null && $questScript->idInterlocuteur != "") {
                    $interlocuteur = $this->contactGroupModel->findById($questScript->idInterlocuteur);
                }

                if ($questScript && isset($questScript->idCompagnie) && $questScript->idCompagnie != null && $questScript->idCompagnie != "") {
                    $cie = $this->companyGroupModel->findById($questScript->idCompagnie);
                }

                if ($questScript && isset($questScript->idAdministrateur) && $questScript->idAdministrateur != null && $questScript->idAdministrateur != "") {
                    $administrateur = $this->companyGroupModel->findById($questScript->idAdministrateur);
                }

                if ($questScript && isset($questScript->idSyndicBene) && $questScript->idSyndicBene != null && $questScript->idSyndicBene != "") {
                    $contactSyndicBene = $this->contactGroupModel->findById($questScript->idSyndicBene);
                }

                if ($questScript && isset($questScript->idCoproprietaire) && $questScript->idCoproprietaire != null && $questScript->idCoproprietaire != "") {
                    $copro = $this->contactGroupModel->findById($questScript->idCoproprietaire);
                }

                if ($questScript && isset($questScript->idArchitecteF) && $questScript->idArchitecteF != null && $questScript->idArchitecteF != "") {
                    $architecte = $this->contactGroupModel->findById($questScript->idArchitecteF);
                }

                if ($questScript && isset($questScript->idPresidentCS) && $questScript->idPresidentCS != null && $questScript->idPresidentCS != "") {
                    $presiCS = $this->contactGroupModel->findById($questScript->idPresidentCS);
                }

                if ($questScript && isset($questScript->idSyndicCopro) && $questScript->idSyndicCopro != null && $questScript->idSyndicCopro != "") {
                    $syndic = $this->companyGroupModel->findById($questScript->idSyndicCopro);
                }

                if ($questScript && isset($questScript->idSocieteEntretien) && $questScript->idSocieteEntretien != null && $questScript->idSocieteEntretien != "") {
                    $societeEntretien = $this->companyGroupModel->findById($questScript->idSocieteEntretien);
                }

                if ($questScript && isset($questScript->idAgence) && $questScript->idAgence  != null && $questScript->idAgence  != "") {
                    $agence = $this->companyGroupModel->findById($questScript->idAgence);
                }

                $typeSinistres = [
                    'degatEaux' => 'a. Dégâts des eaux',
                    'incendie' => 'b. Incendies',
                    'brisGlace' => 'c. Bris de glace',
                    'defense' => 'd. Defense Recours',
                    'evenementClimatique' => 'e. Evènements Climatiques',
                    'vol' => 'f. Vol, Tentative de vol',
                    'vandalisme' => 'g. Vandalisme',
                    'autre' => 'Autre type de sinistre'
                ];

                // error_log("Afficche de contactSyndicBene: " . json_encode($contactSyndicBene));

                $data = [
                    "connectedUser" => $connectedUser,
                    "company" => $company,
                    "gerant" => $gerant,
                    "questScript" => $questScript,
                    "typeSinistres" => $typeSinistres,
                    "tousCieAssurance" => $tousCieAssurance,
                    "script" => $script,
                    "contact" => $contact,
                    "interlocuteur" => $interlocuteur,
                    "immeuble" => $immeuble,
                    "listCoproprietaires" => $listCoproprietaires,
                    "tousImmeubles" => [],
                    "copro" => $copro,
                    "presiCS" => $presiCS,
                    "agence" => $agence,
                    "cie" => $cie,
                    "administrateur" => $administrateur,
                    "syndic" => $syndic,
                    "societeEntretien" => $societeEntretien,
                    "contactSyndicBene" => $contactSyndicBene,
                    "architecte" => $architecte
                ];

                $this->view('campagne/script', $data);
            } else {
                $this->redirectToMethod("Campagne", "index");
            }
        } else {
            $this->redirectToMethod("Home", "index");
        }
    }
}
