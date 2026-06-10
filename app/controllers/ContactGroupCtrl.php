<?php

class ContactGroupCtrl extends Controller
{
    private $contactGroupModel;
    private $companyGroupModel;
    private $statusModel;
    private $historyGroupModel;
    private $activityGroupModel;


    public function __construct()
    {
        $this->companyGroupModel = $this->model('CompanyGroup');
        $this->contactGroupModel = $this->model('ContactGroup');
        $this->statusModel = $this->model('StatusContact');
        $this->historyGroupModel = $this->model('HistoryGroup');
        $this->activityGroupModel = $this->model('ActivityGroup');
    }


    public function index()
    {
        // $contacts = $this->contactGroupModel->getAllContacts();
        $contacts = [];
        $this->view('crm/contact/indexContact', $contacts);
    }

    /**
     * Alias d’URL : /ContactGroup/indexContact (menus / favoris).
     * Sans cette méthode, le noyau peut invoquer index('indexContact') → ArgumentCountError en PHP 8+.
     */
    public function indexContact()
    {
        $this->index();
    }

    public function contact($id = '')
    {
        $idUser = Role::connectedUser()->idUtilisateur;

        // Initialisation des variables
        $contact = false;
        $company = false;
        $idCompany = null;
        $companies = [];
        $historique = [];
        $activity = [];

        // Traitement de l'ID passé en paramètre
        if ($id != 0 && $id != "") {
            // Vérifier si c'est un ID de contact
            $contact = $this->contactGroupModel->findById($id);

            if ($contact) {
                // C'est un ID de contact valide
                $companies = $this->contactGroupModel->getCompanyByContact($id);
                $historique = $this->historyGroupModel->getHistoriqueByContact($id);
                $activity = $this->activityGroupModel->getActivitiesByContact($id);
            } else {
                // Ce n'est pas un contact, vérifier si c'est une société
                $possibleCompany = $this->companyGroupModel->findById($id);
                if ($possibleCompany) {
                    // C'est un ID de société, mode création de contact associé
                    $idCompany = $id;
                    $company = $possibleCompany; // Assurez-vous de définir l'objet company ici
                }
            }
        }

        // Si nous avons un ID de société (soit passé directement, soit détecté), récupérer ses informations
        if (!empty($idCompany) && !$company) {
            $company = $this->companyGroupModel->findById($idCompany);
        }

        // Récupération des statuts pour le formulaire
        $statusesContact = $this->statusModel->getAllStatus();
        $allCompanies = [];
        // $allCompanies = $this->companyGroupModel->getAllCompanies("",  "");

        // Préparation des données pour la vue
        $data = [
            "allCompanies" => $allCompanies,
            "contact" => $contact,
            "company" => $company,
            "companies" => $companies,
            "statusesContact" => $statusesContact,
            "historique" => $historique,
            "activity" => $activity,
            "idCompany" => $idCompany
        ];

        // Chargement de la vue
        $this->view('crm/contact/detailContact', $data);
    }


    public function newContactForCompany($idCompany)
    {
        if (empty($idCompany)) {
            $this->redirectToMethod("CompanyGroup", "indexSociete", "error=Société non spécifiée");
            return;
        }

        // Vérifier si la société existe
        $company = $this->companyGroupModel->findById($idCompany);
        if (!$company) {
            $this->redirectToMethod("CompanyGroup", "indexSociete", "error=Société introuvable");
            return;
        }

        // Récupération des statuts pour le formulaire
        $statusesContact  = $this->statusModel->getAllStatus();

        // Préparation des données pour la vue
        $data = [
            "contact" => false, // Pas de contact car c'est une création
            "company" => $company,
            "companies" => [],
            "statusesContact " => $statusesContact,
            "historique" => [],
            "activity" => [],
            "idCompany" => $idCompany,
            "isCreationMode" => true // Indiquer clairement qu'il s'agit d'une création
        ];

        // Chargement de la vue
        $this->view('crm/contact/detailContact', $data);
    }


    public function saveContact()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Vérifiez d'abord que les données POST sont présentes
            if (empty($_POST)) {
                $this->redirectToMethod("ContactGroupCtrl", "contact", "error=Aucune donnée reçue");
                return;
            }

            // Récupérer l'ID de la société si présent
            $idCompany = isset($_POST['idCompany']) && !empty($_POST['idCompany']) ? $_POST['idCompany'] : null;
            $prenom = $_POST['prenom'] ?? '';
            $nom = $_POST['nom'] ?? '';
            $email = $_POST['email'] ?? '';

            // Décommenter pour le débogage
            // var_dump($_POST);
            // die();

            $idUser = Role::connectedUser()->idUtilisateur;
            $fullNameUser = Role::connectedUser()->fullName;

            // Vérification des champs obligatoires
            if (empty($prenom) || empty($nom)) {
                $this->redirectToMethod("ContactGroupCtrl", "contact", "error=Veuillez remplir tous les champs obligatoires");
                return;
            }

            // Vérifier s'il s'agit d'une mise à jour ou d'une création
            $isUpdate = isset($_POST['idContact']) && !empty($_POST['idContact']);

            // Préparation des données pour le modèle
            $contactData = [
                'prenom' => $prenom,
                'nom' => $nom,
                'civilite' => $_POST['civilite'] ?? '',
                'dateNaissance' => $_POST['dateNaissance'] ?? '',
                'email' => $email,

                // Téléphones personnels
                'tel' => $_POST['tel1'] ?? '',
                'telFixe' => $_POST['telFixe'] ?? '', // Nouveau champ pour téléphone fixe personnel

                // Informations professionnelles
                'jobtitle' => $_POST['jobtitle'] ?? '',
                'departementFonction' => $_POST['departementFonction'] ?? '',
                'telPro' => $_POST['tel2'] ?? '', // Ligne professionnelle
                'telFixePro' => $_POST['telFixePro'] ?? '', // Nouveau champ pour téléphone fixe professionnel

                // Adresse personnelle
                'adresse' => $_POST['adresse1'] ?? '',
                'codePostal' => $_POST['codePostal'] ?? '',
                'ville' => $_POST['ville'] ?? '',
                'departement' => $_POST['departement'] ?? '',
                'region' => $_POST['region'] ?? '',

                // Adresse professionnelle
                'adressePro' => $_POST['adresse2'] ?? '',
                'codePostalPro' => $_POST['codePostalPro'] ?? '',
                'villePro' => $_POST['villePro'] ?? '',
                'departementPro' => $_POST['departementPro'] ?? '',
                'regionPro' => $_POST['regionPro'] ?? '',

                // Réseaux sociaux
                'whatsapp' => $_POST['whatsapp'] ?? '',
                'skype' => $_POST['skype'] ?? '',
                'linkedin' => $_POST['linkedin'] ?? '',
                'facebook' => $_POST['facebook'] ?? '',
                'instagram' => $_POST['instagram'] ?? '',

                // Métadonnées
                'statut' => $_POST['statut'] ?? 'Salarie',
                'dateEdition' => date('Y-m-d H:i:s'),
                'auteur' => $fullNameUser,
                'idAuteur' => $idUser
            ];

            // Ajouter le numero de contact pour une nouvelle création
            if (!$isUpdate) {
                $contactData['numeroContact'] = 'CONT' . $idUser . time();
                $contactData['dateCreation'] = date('Y-m-d H:i:s');
            }

            // Si c'est une mise à jour, ajouter l'ID du contact
            if ($isUpdate) {
                $contactData['idContact'] = $_POST['idContact'];
            }

            // Appel du modèle pour sauvegarder ou mettre à jour le contact
            $contactId = $isUpdate
                ? $this->contactGroupModel->saveContact($contactData, 'update')
                : $this->contactGroupModel->saveContact($contactData, 'insert');

            // Créer une activité pour les nouveaux contacts
            if (!$isUpdate && $contactId) {
                $regarding = "En attente de qualification";
                $start = date("Y-m-d H:i:s");
                $end = date("Y-m-d H:i:s", strtotime($start . " +3 days"));
                $typeActivity = "Tâche à faire";
                $numeroAuteur = Role::connectedUser()->numeroContact;

                createNewActivityGroup(
                    $contactId,                     // idContact 
                    $prenom . ' ' . $nom,           // nomContact
                    $idCompany,                     // idCompany
                    null,                           // nomCompany
                    $idUser,                        // idAuteur
                    $fullNameUser,                  // auteur
                    $numeroAuteur,                  // numeroAuteur
                    $regarding,                     // regarding
                    "Nouveau contact à qualifier",  // detail
                    $start,                         // start
                    $end,                           // end
                    $typeActivity,                  // typeActivity
                    "False",                        // isCleared
                    1,                              // publie
                    1,                              // code
                    null,                           // location
                    null,                           // idRealisedBy
                    null                            // realisedBy
                );
            }

            if ($contactId) {
                // Créer un historique
                $action = $isUpdate
                    ? "Modification du contact: " . $prenom . ' ' . $nom
                    : "Création du contact: " . $prenom . ' ' . $nom;
                createHistoriqueGroup($action, $fullNameUser, $idUser, '', $contactId);

                // Lier le contact à la société si nécessaire
                if ($idCompany && method_exists($this->contactGroupModel, 'linkContactToCompany')) {
                    $this->contactGroupModel->linkContactToCompany($contactId, $idCompany);

                    // Ajouter un historique pour l'association
                    $company = $this->companyGroupModel->findById($idCompany);
                    if ($company) {
                        $actionLink = "Association du contact " . $prenom . ' ' . $nom . " à la société " . $company->name;
                        createHistoriqueGroup($actionLink, $fullNameUser, $idUser, $contactId, $idCompany);
                    }
                }

                // Redirection vers la page du contact
                $this->redirectToMethod("ContactGroup", "contact", $contactId);
            } else {
                // Redirection en cas d'échec
                $idParam = $isUpdate ? $_POST['idContact'] : '';
                $this->redirectToMethod("ContactGroupCtrl", "contact", $idParam . "?error=Échec de l'opération sur le contact");
            }
        } else {
            $this->redirectToMethod("ContactGroupCtrl", "contact", "error=Méthode de requête invalide");
        }
    }

    public function delete($id)
    {
        $this->contactGroupModel->deleteCompany($id);
        $this->redirectToMethod("CompanyGroup", "indexSociete");
    }

    public function companiesByStatut($idStatut)
    {
        $companies = $this->contactGroupModel->getCompaniesByIdStatut($idStatut);
        $this->view('crm/companyGroup/statut', ['companies' => $companies]);
    }
}
