<?php

class CompanyGroupCtrl extends Controller
{
    private $companyGroupModel;
    private $contactGroupModel;
    private $statusModel;
    private $historyGroupModel;
    private $activityGroupModel;
    private $metierModel;
    private $campagneVocalcomModel;
    private $ticketModel;
    private $utilisateurModel;

    public function __construct()
    {
        $this->companyGroupModel = $this->model('CompanyGroup');
        $this->contactGroupModel = $this->model('ContactGroup');
        $this->statusModel = $this->model('StatusCompany');
        $this->historyGroupModel = $this->model('HistoryGroup');
        $this->activityGroupModel = $this->model('ActivityGroup');
        $this->metierModel = $this->model('Metier');
        $this->campagneVocalcomModel = $this->model('Campagne');
        $this->ticketModel = $this->model('Ticket');
        $this->utilisateurModel = $this->model('Utilisateur'); // Correction ici - le $ est en trop
    }


    public function index() {}

    public function indexSociete($type = "")
    {
        $industry = "";
        $auteur = "";
        $qualification = "";
        $periode = "all";
        $date1 = "";
        $date2 = "";
        if (isset($_GET)) {
            extract($_GET);
        }
        //PERIODE
        $titre = "";
        if ($periode != "all" && $periode != "perso" && $periode != "day" && $periode != "today") {
            $re = getPeriodDates("$periode", []);
            if (sizeof($re) != 0) {
                $date1 = $re['startDate'];
                $date2 = $re['endDate'];
            }
            $titre .= " du " . date('d/m/Y', strtotime($date1)) . " au " . date('d/m/Y', strtotime($date2));
        } else {
            if ($periode == "day") {
                $titre .= " du " . date('d/m/Y', strtotime($date1));
            } else {
                if ($periode == "today") {
                    $titre .= " Aujourd'hui";
                } else {
                    if ($periode == "perso") {
                        $titre .= " du " . date('d/m/Y', strtotime($date1)) . " au " . date('d/m/Y', strtotime($date2));
                    }
                }
            }
        }
        // $companies = $this->companyGroupModel->getAllCompanies($type,  "");
        $connectedUser = Role::connectedUser();
        $campagneVocalcom = $this->campagneVocalcomModel->getAllCampagnesVocalcom();
        $statuses = $this->statusModel->getAllStatus();
        $categoriesDO = $this->companyGroupModel->getCategoriesDO();
        $subCategoriesDO = $this->companyGroupModel->getSubCategoriesDO();
        $activities = $this->companyGroupModel->getIndustryCompany();;
        $auteurs = $this->utilisateurModel->getUserByidsRoles(1, 2,  "Télé-Opérateur");

        // var_dump($auteurs);
        $data = [
            // 'companies' => $companies,
            'connectedUser' => $connectedUser,
            'campagneVocalcom' => $campagneVocalcom,
            'statuses' => $statuses,
            'categoriesDO' => $categoriesDO,
            'subCategoriesDO' => $subCategoriesDO,
            'type' => $type,
            "activities" => $activities,
            "industry" => $industry,
            "auteur" => $auteur,
            "qualification" => $qualification,
            "auteurs" => $auteurs,
            "periode" => $periode,
            "date1" => $date1,
            "date2" => $date2
        ];
        $this->view('crm/company/indexCompany', $data);
    }

    public function redirectToCompany($idActivity)
    {
        // Récupérer l'ID de la société associée à cette activité
        $idCompany = $this->activityGroupModel->getCompanyIdForActivity($idActivity);

        if ($idCompany) {
            // Rediriger vers la page de la société
            $this->redirectToMethod("CompanyGroup", "company", $idCompany);
        } else {
            // Gérer le cas où aucune société n'est associée
            // Par exemple, rediriger vers la liste des activités
            $this->redirectToMethod("ActivityGroup", "index");
        }
    }

    public function company($id = '')
    {
        $idUser = Role::connectedUser()->idUtilisateur;
        $connectedUser = Role::connectedUser();

        // Initialisation des variables
        $company = false;
        $contacts = [];
        $idContact = null;
        $historique = [];
        $activity = [];
        $federationName = '';
        $companyCampagnes = [];
        $selectedCampagneIds = '';
        $emails = [];
        $appels = [];
        $allContacts = [];


        // Traitement de l'ID passé en paramètre
        if ($id != 0 && $id != "") {
            // Vérifier si c'est un ID de société
            $company = $this->companyGroupModel->findById($id);

            if ($company) {
                // C'est un ID de société valide
                $contacts = $this->contactGroupModel->getContactByCompany($id);
                $allContacts = $this->contactGroupModel->getAllContacts();
                $historique = $this->historyGroupModel->getHistoriqueByCompany($id);
                $activity = $this->activityGroupModel->getActivitiesByCompany($id);

                // Récupérer les campagnes associées à cette société
                $companyCampagnes = $this->campagneVocalcomModel->getCampagnesByCompanyId($id);

                // Récupérer les IDs des campagnes associées
                $selectedCampagneIds = $this->campagneVocalcomModel->getCampagneIdsForCompany($id);

                // Obtenir le nom de la fédération si l'ID de fédération existe
                if (!empty($company->idFederation)) {
                    $federation = $this->companyGroupModel->findById($company->idFederation);
                    if ($federation) {
                        $federationName = $federation->name;
                    }
                }


                $emails = $this->ticketModel->getEmailsByContext("company", $id);
                $appels = $this->ticketModel->getAppelByContext("company", $id);
            } else {
                // Ce n'est pas une société, vérifier si c'est un contact
                $contactInfo = $this->contactGroupModel->findById($id);
                if ($contactInfo) {
                    // C'est un ID de contact, mode création de société associée
                    $idContact = $id;
                }
            }
        }

        // Récupération des statuts pour le formulaire
        $statuses = $this->statusModel->getAllStatus();
        $metier = $this->metierModel->getAllMetiers();

        // Récupération de toutes les entreprises pour le modal fédération
        // $companies = $this->companyGroupModel->getCompaniesNonFranchise();
        $companies = [];
        $campagneVocalcom = $this->campagneVocalcomModel->getAllCampagnesVocalcom();

        // Recuperer les categories DO et les sous categories DO
        $categoriesDO = $this->companyGroupModel->getCategoriesDO();
        $subCategoriesDO = $this->companyGroupModel->getSubCategoriesDO();

        // Récupérer les formes juridiques
        $formesJuridiques = $this->companyGroupModel->getFormesJuridiques();

        // Préparation des données pour la vue
        $data = [
            "connectedUser" => $connectedUser,
            "company" => $company,
            "contacts" => $contacts,
            "statuses" => $statuses,
            "historique" => $historique,
            "activity" => $activity,
            "idContact" => $idContact,
            "companiesFederation" => $companies,
            "federationName" => $federationName,
            "metiers" => $metier,
            "campagneVocalcom" => $campagneVocalcom,
            "companyCampagnes" => $companyCampagnes,
            "selectedCampagneIds" => $selectedCampagneIds,
            "categoriesDO" => $categoriesDO,
            "subCategoriesDO" => $subCategoriesDO,
            "formesJuridiques" => $formesJuridiques,
            "emails" => $emails,
            "appels" => $appels,
            "allContacts" => $allContacts
        ];

        // Chargement de la vue
        $this->view('crm/company/detailCompany', $data);
    }


    public function redirectByPhone($phone)
    {
        $contactModel = $this->model('ContactGroup');

        $result = $contactModel->findByPhoneGlobal($phone);

        if (!$result) {
            echo "<script>alert('Aucun contact ou société trouvé pour ce numéro');window.close();</script>";
            return;
        }

        if ($result['type'] === 'contact') {
            $this->redirectToMethod("ContactGroup", "contact", $result['id']);
            return;
        }

        if ($result['type'] === 'company') {
            $this->redirectToMethod("CompanyGroup", "company", $result['id']);
            return;
        }
    }



    public function addCompanyForContact($idContact = null)
    {
        $idUser = Role::connectedUser()->idUtilisateur;
        $connectedUser = Role::connectedUser();

        // Vérifier si l'ID du contact est valide
        $contact = null;
        if ($idContact) {
            $contact = $this->contactGroupModel->findById($idContact);
            if (!$contact) {
                // Si le contact n'existe pas, rediriger vers la liste des contacts
                $this->redirectToMethod("ContactGroup", "index");
                return;
            }
        }

        // Récupération des statuts pour le formulaire
        $statuses = $this->statusModel->getAllStatus();

        // Récupération de toutes les entreprises pour le modal fédération
        $companies = $this->companyGroupModel->getAllCompanies();



        // Préparation des données pour la vue
        $data = [
            "connectedUser" => $connectedUser,
            "company" => false, // Pas de société (création)
            "contacts" => [],
            "statuses" => $statuses,
            "historique" => [],
            "activity" => [],
            "idContact" => $idContact,
            "contact" => $contact,
            "companies" => $companies,
            "federationName" => '',
            "fromContact" => true,
            "forContactDisplay" => true
        ];

        // Chargement de la vue
        $this->view('crm/company/detailCompany', $data);
    }

    // public function saveSociete()
    // {
    //     if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    //         extract($_POST);

    //         $idUser = Role::connectedUser()->idUtilisateur;
    //         $fullNameUser = Role::connectedUser()->fullName;
    //         $numeroUser = Role::connectedUser()->numeroContact;

    //         // Récupérer l'ID du contact à associer s'il existe
    //         $idContactToAssociate = isset($_POST['idContact']) ? intval($_POST['idContact']) : null;
    //         $fromContact = isset($_POST['fromContact']) ? $_POST['fromContact'] : null;

    //         $numeroCompany = 'COMP' . $idUser . time();
    //         $numeroSiret = !empty($numeroSiret) ? trim($numeroSiret) : '';

    //         $idAuteur = $idUser;
    //         $auteur = $fullNameUser;


    //         // Récupérer la forme juridique
    //         $idFormeJuridiqueF = isset($_POST['idFormeJuridiqueF']) ? $_POST['idFormeJuridiqueF'] : null;

    //         // Vérifier et convertir idFormeJuridiqueF
    //         if (empty($idFormeJuridiqueF)) {
    //             $idFormeJuridiqueF = null;
    //         } else {
    //             $idFormeJuridiqueF = (int)$idFormeJuridiqueF;
    //         }

    //         // ID qui sera utilisé pour la redirection
    //         $redirectId = null;

    //         if (isset($idCompany) && !empty($idCompany)) {
    //             // Mise à jour d'une société existante
    //             $idAuteurLastEdit = $idUser;
    //             $auteurLastEdit = $fullNameUser;

    //             $result = $this->companyGroupModel->saveCompany(
    //                 null,
    //                 $name,
    //                 $enseigne,
    //                 $businessPhone,
    //                 $email,
    //                 $webaddress,
    //                 $status,
    //                 $businessLine1,
    //                 $businessLine2,
    //                 $businessPostalCode,
    //                 $businessCity,
    //                 $businessState,
    //                 $region,
    //                 null,
    //                 $numeroRCS,
    //                 $villeRCS,
    //                 $numeroSiret,
    //                 isset($siccode) ? $siccode : '',
    //                 $idAuteur,
    //                 $auteur,
    //                 $numEmployees,
    //                 $revenue,
    //                 $idCompany,
    //                 $idAuteurLastEdit,
    //                 $auteurLastEdit,
    //                 isset($email2) ? $email2 : '',
    //                 isset($industry) ? $industry : '',
    //                 isset($metier) ? $metier : '',
    //                 isset($anneeAffaire) ? $anneeAffaire : '',
    //                 isset($chiffreAffaire) ? $chiffreAffaire : '',
    //                 isset($whatsapp) ? $whatsapp : '',
    //                 isset($skype) ? $skype : '',
    //                 isset($linkedin) ? $linkedin : '',
    //                 isset($facebook) ? $facebook : '',
    //                 isset($instagram) ? $instagram : '',
    //                 isset($dateCreationJuridique) ? $dateCreationJuridique : '',
    //                 isset($franchise) ? $franchise : '',
    //                 isset($integre) ? $integre : '',
    //                 isset($idFederation) ? $idFederation : '',
    //                 $idFormeJuridiqueF,
    //                 isset($categorieDO) ? $categorieDO : '',
    //                 isset($sousCategorieDO) ? $sousCategorieDO : '',
    //                 isset($commentaire) ? $commentaire : '',
    //                 isset($description) ? $description : '',
    //                 isset($kbs) ? $kbs : ''
    //             );
    //             // Sauvegarde de l'historique
    //             if ($result) {
    //                 $action = "Mise à jour de la société: " . $name;
    //                 createHistoriqueGroup($action, $auteur, $idUser, '', $idCompany);
    //                 $redirectId = $idCompany;

    //                 // ID de la société pour l'association
    //                 $companyIdForAssociation = $idCompany;

    //                 // Sauvegarder les associations de campagnes
    //                 if (isset($_POST['campagneVocalcomIds'])) {
    //                     $this->campagneVocalcomModel->saveCampagneAssociations($idCompany, $_POST['campagneVocalcomIds']);
    //                 }
    //             }
    //         } else {
    //             // Création d'une nouvelle société
    //             $result = $this->companyGroupModel->saveCompany(
    //                 $numeroCompany,
    //                 $name,
    //                 $enseigne,
    //                 $businessPhone,
    //                 $email,
    //                 $webaddress,
    //                 $status,
    //                 $businessLine1,
    //                 $businessLine2,
    //                 $businessPostalCode,
    //                 $businessCity,
    //                 $businessState,
    //                 $region,
    //                 'France', // businessCountryName
    //                 $numeroRCS,
    //                 $villeRCS,
    //                 $numeroSiret,
    //                 isset($siccode) ? $siccode : '',
    //                 $idAuteur,
    //                 $auteur,
    //                 $numEmployees,
    //                 $revenue,
    //                 null,
    //                 null,
    //                 null,
    //                 isset($email2) ? $email2 : '',
    //                 isset($industry) ? $industry : '',
    //                 isset($metier) ? $metier : '',
    //                 isset($anneeAffaire) ? $anneeAffaire : '',
    //                 isset($chiffreAffaire) ? $chiffreAffaire : '',
    //                 isset($whatsapp) ? $whatsapp : '',
    //                 isset($skype) ? $skype : '',
    //                 isset($linkedin) ? $linkedin : '',
    //                 isset($facebook) ? $facebook : '',
    //                 isset($instagram) ? $instagram : '',
    //                 isset($dateCreationJuridique) ? $dateCreationJuridique : '',
    //                 isset($franchise) ? $franchise : '',
    //                 isset($integre) ? $integre : '',
    //                 isset($idFederation) ? $idFederation : '',
    //                 $idFormeJuridiqueF,
    //                 isset($categorieDO) ? $categorieDO : '',
    //                 isset($sousCategorieDO) ? $sousCategorieDO : '',
    //                 isset($commentaire) ? $commentaire : '',
    //                 isset($description) ? $description : '',
    //                 isset($kbs) ? $kbs : ''
    //             );
    //             // Sauvegarde de l'historique
    //             if ($result && is_numeric($result)) {
    //                 $action = "Création de la société: " . $name;
    //                 createHistoriqueGroup($action, $auteur, $idUser, '', $result);
    //                 $redirectId = $result;

    //                 // ID de la société pour l'association
    //                 $companyIdForAssociation = $result;

    //                 // Sauvegarder les associations de campagnes
    //                 if (isset($_POST['campagneVocalcomIds'])) {
    //                     $this->campagneVocalcomModel->saveCampagneAssociations($result, $_POST['campagneVocalcomIds']);
    //                 }

    //                 // Création d'une activité pour l'ajout de la société
    //                 $regarding = "En attente de qualification ";
    //                 $start = date("Y-m-d H:i:s");
    //                 $end = date("Y-m-d H:i:s", strtotime($start . " +3 days"));
    //                 createNewActivityGroup(
    //                     null,           // idContact (null car c'est une société)
    //                     null,           // nomContact (null car c'est une société)
    //                     $result,        // idCompany (l'ID retourné par addCompany)
    //                     $name,          // nomCompany
    //                     $idUser,        // idAuteur
    //                     $fullNameUser,  // auteur
    //                     $numeroUser,    // numeroAuteur
    //                     $regarding,     // regarding
    //                     NULL,           // detail
    //                     $start,         // start
    //                     $end,           // end
    //                     "Tâche a faire", // typeActivity
    //                     "False",        // isCleared
    //                     1,              // publie
    //                     1,              // code
    //                     NULL,           // location
    //                     NULL,           // idRealisedBy
    //                     NULL            // realisedBy
    //                 );
    //             }
    //         }

    //         // Associer la société au contact si nécessaire
    //         if ($result && $idContactToAssociate && isset($companyIdForAssociation)) {
    //             // Utiliser la méthode linkContactToCompany du modèle ContactGroup
    //             $associationResult = $this->contactGroupModel->linkContactToCompany($idContactToAssociate, $companyIdForAssociation);

    //             if ($associationResult) {
    //                 // Ajouter un historique pour cette association
    //                 $contact = $this->contactGroupModel->findById($idContactToAssociate);
    //                 if ($contact) {
    //                     $actionLink = "Association de la société " . $name . " au contact " . $contact->prenom . ' ' . $contact->nom;
    //                     createHistoriqueGroup($actionLink, $auteur, $idUser, $idContactToAssociate, $companyIdForAssociation);
    //                 }

    //                 // Si on venait de la page contact et qu'on veut y retourner
    //                 if ($fromContact) {
    //                     $this->redirectToMethod("ContactGroup", "contact", $idContactToAssociate);
    //                     return;
    //                 }
    //             }
    //         }

    //         // Redirection par défaut vers la page de la société
    //         $this->redirectToMethod("CompanyGroup", "company", $redirectId);
    //     }
    // }

    public function saveSociete()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            extract($_POST);

            $idUser = Role::connectedUser()->idUtilisateur;
            $fullNameUser = Role::connectedUser()->fullName;
            $numeroUser = Role::connectedUser()->numeroContact;

            // Récupérer l'ID du contact à associer s'il existe
            $idContactToAssociate = isset($_POST['idContact']) ? intval($_POST['idContact']) : null;
            $fromContact = isset($_POST['fromContact']) ? $_POST['fromContact'] : null;

            $numeroCompany = 'COMP' . $idUser . time();
            $numeroSiret = !empty($numeroSiret) ? trim($numeroSiret) : '';

            $idAuteur = $idUser;
            $auteur = $fullNameUser;


            // Récupérer la forme juridique
            $idFormeJuridiqueF = isset($_POST['idFormeJuridiqueF']) ? $_POST['idFormeJuridiqueF'] : null;

            // Vérifier et convertir idFormeJuridiqueF
            if (empty($idFormeJuridiqueF)) {
                $idFormeJuridiqueF = null;
            } else {
                $idFormeJuridiqueF = (int)$idFormeJuridiqueF;
            }

            // ID qui sera utilisé pour la redirection
            $redirectId = null;

            if (isset($idCompany) && !empty($idCompany)) {
                // Mise à jour d'une société existante
                $idAuteurLastEdit = $idUser;
                $auteurLastEdit = $fullNameUser;

                // AJOUT: Récupérer l'ancienne version pour comparer
                $oldCompany = $this->companyGroupModel->findById($idCompany);

                $result = $this->companyGroupModel->saveCompany(
                    null,
                    $name,
                    $enseigne,
                    $businessPhone,
                    $email,
                    $webaddress,
                    $status,
                    $businessLine1,
                    $businessLine2,
                    $businessPostalCode,
                    $businessCity,
                    $businessState,
                    $region,
                    null,
                    $numeroRCS,
                    $villeRCS,
                    $numeroSiret,
                    isset($siccode) ? $siccode : '',
                    $idAuteur,
                    $auteur,
                    $numEmployees,
                    $revenue,
                    $idCompany,
                    $idAuteurLastEdit,
                    $auteurLastEdit,
                    isset($email2) ? $email2 : '',
                    isset($industry) ? $industry : '',
                    isset($metier) ? $metier : '',
                    isset($anneeAffaire) ? $anneeAffaire : '',
                    isset($chiffreAffaire) ? $chiffreAffaire : '',
                    isset($whatsapp) ? $whatsapp : '',
                    isset($skype) ? $skype : '',
                    isset($linkedin) ? $linkedin : '',
                    isset($facebook) ? $facebook : '',
                    isset($instagram) ? $instagram : '',
                    isset($dateCreationJuridique) ? $dateCreationJuridique : '',
                    isset($franchise) ? $franchise : '',
                    isset($integre) ? $integre : '',
                    isset($idFederation) ? $idFederation : '',
                    $idFormeJuridiqueF,
                    isset($categorieDO) ? $categorieDO : '',
                    isset($sousCategorieDO) ? $sousCategorieDO : '',
                    isset($commentaire) ? $commentaire : '',
                    isset($description) ? $description : '',
                    isset($kbs) ? $kbs : '',
                    isset($campagneName) ? $campagneName : "",
                    0,
                    $isPrivate
                );
                // Sauvegarde de l'historique
                if ($result) {
                    $action = "Mise à jour de la société: " . $name;
                    // createHistoriqueGroup($action, $auteur, $idUser, '', $idCompany);
                    $redirectId = $idCompany;

                    // AJOUT: Enregistrer les modifications de champs spécifiques
                    if ($oldCompany) {
                        // Vérifier les changements dans les champs principaux
                        $fieldsMap = [
                            // Carte de visite
                            'name' => 'Dénomination sociale',
                            'enseigne' => 'Enseigne',
                            'businessPhone' => 'Téléphone',
                            'email' => 'Email',
                            'email2' => 'Email 2',
                            'webaddress' => 'Site web',
                            'categorieDO' => 'Catégorie DO',
                            'sousCategorieDO' => 'Sous-catégorie DO',
                            'status' => 'Statut',

                            // Adresse
                            'businessLine1' => 'Adresse 1',
                            'businessLine2' => 'Adresse 2',
                            'businessPostalCode' => 'Code postal',
                            'businessCity' => 'Ville',
                            'businessState' => 'Département',
                            'region' => 'Région',

                            // Infos juridiques
                            'numeroRCS' => 'Numéro RCS',
                            'numeroSiret' => 'Numéro SIRET',
                            'villeRCS' => 'Ville RCS',
                            'revenue' => 'Capital',
                            'dateCreationJuridique' => 'Date de création',
                            'chiffreAffaire' => 'Chiffre d\'affaire',
                            'anneeAffaire' => 'Année du chiffre d\'affaire',
                            'numEmployees' => 'Nombre d\'employés',
                            'kbs' => 'KBIS',
                            'idFormeJuridiqueF' => 'Forme juridique',

                            // Activité
                            'metier' => 'Secteur d\'activité',
                            'siccode' => 'Code NAF',
                            'industry' => 'Activité principale',
                            'franchise' => 'Franchise',
                            'integre' => 'Intégré',

                            // Réseaux sociaux
                            'whatsapp' => 'WhatsApp',
                            'skype' => 'Skype',
                            'linkedin' => 'LinkedIn',
                            'facebook' => 'Facebook',
                            'instagram' => 'Instagram',

                            // Fédération
                            'idFederation' => 'Société mère / Fédération',

                            // Commentaire
                            'commentaire' => 'Commentaire',
                            'description' => 'Description',
                            'isPrivate' => 'Privé'
                        ];

                        foreach ($fieldsMap as $field => $label) {
                            if (isset($_POST[$field]) && property_exists($oldCompany, $field) && $oldCompany->$field != $_POST[$field]) {
                                $oldValue = empty($oldCompany->$field) ? '(vide)' : $oldCompany->$field;
                                $newValue = empty($_POST[$field]) ? '(vide)' : $_POST[$field];

                                $changeMsg =  $fullNameUser . "  a modifié le champ \"$label\" en remplaçant la valeur \"$oldValue\" par \"$newValue\"";
                                createHistoriqueGroup($changeMsg, $auteur, $idUser, '', $idCompany);
                            }
                        }
                    }

                    // ID de la société pour l'association
                    $companyIdForAssociation = $idCompany;

                    // Sauvegarder les associations de campagnes
                    if (isset($_POST['campagneVocalcomIds'])) {
                        $this->campagneVocalcomModel->saveCampagneAssociations($idCompany, $_POST['campagneVocalcomIds']);
                    }
                }
            } else {
                // Création d'une nouvelle société
                $result = $this->companyGroupModel->saveCompany(
                    $numeroCompany,
                    $name,
                    $enseigne,
                    $businessPhone,
                    $email,
                    $webaddress,
                    $status,
                    $businessLine1,
                    $businessLine2,
                    $businessPostalCode,
                    $businessCity,
                    $businessState,
                    $region,
                    'France', // businessCountryName
                    $numeroRCS,
                    $villeRCS,
                    $numeroSiret,
                    isset($siccode) ? $siccode : '',
                    $idAuteur,
                    $auteur,
                    $numEmployees,
                    $revenue,
                    null,
                    null,
                    null,
                    isset($email2) ? $email2 : '',
                    isset($industry) ? $industry : '',
                    isset($metier) ? $metier : '',
                    isset($anneeAffaire) ? $anneeAffaire : '',
                    isset($chiffreAffaire) ? $chiffreAffaire : '',
                    isset($whatsapp) ? $whatsapp : '',
                    isset($skype) ? $skype : '',
                    isset($linkedin) ? $linkedin : '',
                    isset($facebook) ? $facebook : '',
                    isset($instagram) ? $instagram : '',
                    isset($dateCreationJuridique) ? $dateCreationJuridique : '',
                    isset($franchise) ? $franchise : '',
                    isset($integre) ? $integre : '',
                    isset($idFederation) ? $idFederation : '',
                    $idFormeJuridiqueF,
                    isset($categorieDO) ? $categorieDO : '',
                    isset($sousCategorieDO) ? $sousCategorieDO : '',
                    isset($commentaire) ? $commentaire : '',
                    isset($description) ? $description : '',
                    isset($kbs) ? $kbs : '',
                    isset($campagneName) ? $campagneName : "",
                    0,
                    $isPrivate
                );
                // Sauvegarde de l'historique
                if ($result && is_numeric($result)) {
                    $action = "Création de la société: " . $name;
                    createHistoriqueGroup($action, $auteur, $idUser, '', $result);
                    $redirectId = $result;

                    // ID de la société pour l'association
                    $companyIdForAssociation = $result;

                    // Sauvegarder les associations de campagnes
                    if (isset($_POST['campagneVocalcomIds'])) {
                        $this->campagneVocalcomModel->saveCampagneAssociations($result, $_POST['campagneVocalcomIds']);
                    }

                    // Création d'une activité pour l'ajout de la société
                    $regarding = "En attente de qualification ";
                    $start = date("Y-m-d H:i:s");
                    $end = date("Y-m-d H:i:s", strtotime($start . " +3 days"));
                    createNewActivityGroup(
                        null,           // idContact (null car c'est une société)
                        null,           // nomContact (null car c'est une société)
                        $result,        // idCompany (l'ID retourné par addCompany)
                        $name,          // nomCompany
                        $idUser,        // idAuteur
                        $fullNameUser,  // auteur
                        $numeroUser,    // numeroAuteur
                        $regarding,     // regarding
                        NULL,           // detail
                        $start,         // start
                        $end,           // end
                        "Tâche a faire", // typeActivity
                        "False",        // isCleared
                        1,              // publie
                        1,              // code
                        NULL,           // location
                        NULL,           // idRealisedBy
                        NULL            // realisedBy
                    );
                }
            }

            // Associer la société au contact si nécessaire
            if ($result && $idContactToAssociate && isset($companyIdForAssociation)) {
                // Utiliser la méthode linkContactToCompany du modèle ContactGroup
                $associationResult = $this->contactGroupModel->linkContactToCompany($idContactToAssociate, $companyIdForAssociation);
                if ($associationResult) {
                    // Ajouter un historique pour cette association
                    $contact = $this->contactGroupModel->findById($idContactToAssociate);
                    if ($contact) {
                        $actionLink = "Association de la société " . $name . " au contact " . $contact->prenom . ' ' . $contact->nom;
                        createHistoriqueGroup($actionLink, $auteur, $idUser, $idContactToAssociate, $companyIdForAssociation);
                    }

                    // Si on venait de la page contact et qu'on veut y retourner
                    if ($fromContact) {
                        $this->redirectToMethod("ContactGroup", "contact", $idContactToAssociate);
                        return;
                    }
                }
            }

            // Redirection par défaut vers la page de la société
            $this->redirectToMethod("CompanyGroup", "company", $redirectId);
        }
    }

    public function getStatus()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            return;
        }

        header('Content-Type: application/json');
        $statusModel = $this->model('StatusCompany');
        $statuses = $statusModel->getAllStatus();

        if ($statuses !== false) {
            echo json_encode(['status' => 'success', 'data' => array_values($statuses)]);
        } else {
            echo json_encode(['status' => 'error']);
        }
        exit;
    }

    public function delete($id)
    {
        // $role = Role::connectedUser()->idRole;

        // Vérifier si l'ID est valide
        // if (!empty($id) && is_numeric($id) && $role == 1) 
        {
            // Récupérer les informations de la société pour l'historique
            $company = $this->companyGroupModel->findById($id);

            // if ($company) 
            {
                // Supprimer la société
                $result = $this->companyGroupModel->deleteCompany($id);

                if ($result) {
                    $idUser = Role::connectedUser()->idUtilisateur;
                    $fullNameUser = Role::connectedUser()->fullName;
                    $action = "Suppression de la société: " . $company->name;
                    createHistoriqueGroup($action, $fullNameUser, $idUser, '', '');
                }
            }
        }

        // Rediriger vers la liste des sociétés
        $this->redirectToMethod("CompanyGroup", "indexSociete");
    }

    public function companiesByStatut($idStatut)
    {
        $companies = $this->companyGroupModel->getCompaniesByIdStatut($idStatut);
        $this->view('crm/companyGroup/statut', ['companies' => $companies]);
    }
}
