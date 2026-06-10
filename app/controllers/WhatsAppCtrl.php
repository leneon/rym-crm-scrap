<?php
class WhatsAppCtrl extends Controller
{
    private $TicketModel;
    private $TicketBoiteMailModel;
    private $SocieteModel;
    private $BoiteWhatsAppModel;
    private $documentModel;
    private $modeleMailModel;
    private $expediteurMailModel;
    public function __construct()
    {
        $this->TicketModel = $this->model('Ticket');
        $this->TicketBoiteMailModel = $this->model('TicketBoiteMail');
        $this->SocieteModel = $this->model('Societe');
        $this->documentModel = $this->model('Document');
        $this->expediteurMailModel = $this->model('ExpediteurMail');
        $this->BoiteWhatsAppModel = $this->model('BoiteWhatsApp');
    }

    public function index()
    {
        if (isset($_SESSION["connectedUser"]) && $_SESSION["connectedUser"]) {
            $connectedUser = $_SESSION["connectedUser"];
            $idUtilisateur = $connectedUser->idUtilisateur;
            $userSite = $this->TicketModel->getSiteUser($_SESSION["nomUser"]->idSiteF);
            $listeSites = $this->TicketModel->getSites();
            $SocieteUser = $this->SocieteModel->findByUser($idUtilisateur);
            $data = ['userSite' => $userSite, 'listeSites' => $listeSites, 'SocieteUser' => $SocieteUser];
            $this->view('crm/whatsapp/' . __FUNCTION__, $data);
        } else {
            $this->redirectToMethod('Home', 'login');
        }
    }

    public function liste($groupe = '', $idSite = 0)
    {
        if (isset($_SESSION["connectedUser"]) && $_SESSION["connectedUser"]) {
            $connectedUser = $_SESSION["connectedUser"];
            $idUtilisateur = $connectedUser->idUtilisateur;
            $SocieteUser = $this->SocieteModel->findByUser($idUtilisateur);

            // if ($_SESSION["nomUser"]->role == 1 || $_SESSION["nomUser"]->role == 2) {
            //     $userSite = $this->TicketModel->getSiteUser($idSite);
            // } else {
            //     $userSite = $this->TicketModel->getSiteUser($_SESSION["nomUser"]->idSiteF);
            // }

            // $braa = false;
            // if ($groupe == 'site' && ! $userSite) {
            //     $braa = true;
            // }
            // if ($braa) {
            //     $this->redirectToMethod('Ticket', 'index');
            // } else 
            {

                $_SESSION['BAK_URL_LISTE'] = $_SERVER['REQUEST_URI'];
                $_SESSION['OP_Communication'] = false;
                $idSociete = (int) $_SESSION["idSociete"];
                $selectSociete = $this->SocieteModel->findById($idSociete);
                $boitesWhatsApp = $this->BoiteWhatsAppModel->getBoitesBySociete($idSociete);
                // $_SESSION['boiteMail1'] = $boitesWhatsApp->email[0];
                $listeEmploye = $this->TicketBoiteMailModel->getEmployeTicket();
                $data = [
                    'listeEmploye' => $listeEmploye,
                    // 'userSite' => $userSite,
                    'groupe' => $groupe,
                    // 'idSite' => $idSite
                    'boitesWhatsApp' => $boitesWhatsApp,
                    'SocieteUser' => $SocieteUser,
                ];
                $this->view('crm/whatsapp/' . __FUNCTION__, $data);
            }
        } else {
            $this->redirectToMethod('Home', 'login');
        }
    }

    public function selectSociete()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['idSociete'])) {
            $_SESSION['idSociete'] = $_POST['idSociete'];
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error']);
        }
        exit;
    }


    public function calendrier()
    {
        if (isset($_SESSION["connectedUser"]) && $_SESSION["connectedUser"]) {
            $listeEmploye = $this->TicketModel->getEmployeWbccTicket();
            $idSociete = (int) $_SESSION["idSociete"];
            $boitesWhatsApp = $this->BoiteWhatsAppModel->getBoitesBySociete($idSociete);
            $data = ['listeEmploye' => $listeEmploye, 'boitesWhatsApp' => $boitesWhatsApp];
            $this->view('crm/whatsapp/' . __FUNCTION__, $data);
        } else {
            $this->redirectToMethod('Home', 'login');
        }
    }

    public function detail($idTicket)
    {
        if (isset($_SESSION["connectedUser"]) && $_SESSION["connectedUser"]) {
            $connectedUser = $_SESSION["connectedUser"];
            $idUtilisateur = $connectedUser->idUtilisateur;
            $SocieteUser = $this->SocieteModel->findByUser($idUtilisateur);
            $ticket = $this->TicketModel->getTicketBayId($idTicket);
            $opportunityList = [];
            $listToAddCompany = $listToAddContact = array();
            $listeEmploye = $this->TicketModel->getEmployeWbccTicket();
            $documents = $this->documentModel->findByUserId($idUtilisateur);
            //$documents = [];
            if ($ticket->categorie == 1) {
                // $listToAddContact = $this->TicketModel->getAllContact('');
                // $listToAddCompany = $this->TicketModel->getAllConpany('');
            }
            $data = [
                'ticket' => $ticket,
                'listToAddCompany' => $listToAddCompany,
                'listToAddContact' => $listToAddContact,
                'opportunityList' => $opportunityList,
                'listeEmploye' => $listeEmploye,
                'documents' => $documents,
            ];

            $this->view('crm/whatsapp/' . __FUNCTION__, $data);
        } else {
            $this->redirectToMethod('Home', 'login');
        }
    }

    public function closeTicketWhatsApp($idTicket)
    {
        if (isset($_POST['closeTicketWhatsApp'])) {
            $commentaire = $_POST['commentaire'] ? $_POST['commentaire'] : '';
            $auteurCloture = '';
            $idAuteurCloture = '';
            if (isset($_SESSION["connectedUser"])) {
                $auteurCloture = $_SESSION["nomUser"]->nom . ' ' . $_SESSION["nomUser"]->prenom;
                $idAuteurCloture = $_SESSION["nomUser"]->idContact;
            } elseif (isset($_POST['identiteAuteurCloture'])) {
                $auteurCloture = $_POST['identiteAuteurCloture'];
            }

            $DateCloture = date('Y-m-d H:i:s');
            $statut = 2;
            $this->TicketModel->changeStatusTicketEmail($idTicket, $statut, $auteurCloture, $idAuteurCloture, $commentaire, $DateCloture);
            if (isset($_SERVER['HTTP_REFERER'])) {
                $_SESSION['message'] = "Ticket fermé avec succès !";
                header("location:" . $_SERVER['HTTP_REFERER']);
            } else {
                $this->redirectToMethod('WhatsApp', 'liste');
            }
        } else {
            $this->redirectToMethod('Home', 'login');
        }
    }

    public function askCloseTicketWhatsApp($idTicket)
    {
        if (isset($_SESSION["connectedUser"]) && $_SESSION["connectedUser"]) {
            $isNoreply = isset($_POST['isNoreply']) && $_POST['isNoreply'] = 'on' ? 1 : 0;
            $commentaireDemandeCloture = $_POST['commentaire'] ? $_POST['commentaire'] : '';
            $idAuteurDemandeCloture = $_SESSION["nomUser"]->idContact;
            $DateDemandeCloture = date('Y-m-d H:i:s');
            $statut = 1;
            $this->TicketModel->askCloseTicketEmail($idTicket, $statut, $idAuteurDemandeCloture, $commentaireDemandeCloture, $DateDemandeCloture, $isNoreply);

            if (isset($_SERVER['HTTP_REFERER'])) {
                $_SESSION['message'] = "Demande de clôture effectuée avec succès !";
                header("location:" . $_SERVER['HTTP_REFERER']);
            } else {
                $this->redirectToMethod('WhatsApp', 'liste');
            }
        } else {
            $this->redirectToMethod('Home', 'login');
        }
    }

    public function reopenTicketWhatsApp($idOpportunity)
    {
        if (isset($_SESSION["connectedUser"]) && ($_SESSION["nomUser"]->role == 1 || $_SESSION["nomUser"]->role == 2 || $_SESSION["nomUser"]->role == 25)) {
            $auteurCloture = '';
            $idAuteurCloture = '';
            $commentaire = '';
            $DateCloture = '';
            $statut = 0;
            $this->TicketModel->changeStatusTicketEmail($idOpportunity, $statut, $auteurCloture, $idAuteurCloture, $commentaire, $DateCloture);
            if (isset($_SERVER['HTTP_REFERER'])) {
                $_SESSION['message'] = "Ticket réouvert avec succès !";
                header("location:" . $_SERVER['HTTP_REFERER']);
            } else {
                $this->redirectToMethod('WhatsApp', 'liste');
            }
        } else {
            $this->redirectToMethod('Home', 'login');
        }
    }

    public function messageBakGlobal()
    {
        if (isset($_SESSION["connectedUser"]) && $_SESSION["connectedUser"]) {
            if (isset($_SERVER['HTTP_REFERER'])) {
                $_SESSION['message'] = isset($_GET['message']) ? $_GET['message'] : '';
                header("location:" . $_SERVER['HTTP_REFERER']);
            } else {
                $this->redirectToMethod('Home', 'login');
            }
        } else {
            $this->redirectToMethod('Home', 'login');
        }
    }

    public function contacts($idOp = 0)
    {
        if (isset($_SESSION["connectedUser"]) && $_SESSION["connectedUser"]) {
            $connectedUser = $_SESSION["connectedUser"];
            $idUtilisateur = $connectedUser->idUtilisateur;
            $SocieteUser = $this->SocieteModel->findByUser($idUtilisateur);
            $idSociete = (int) $_SESSION["idSociete"];
            // $op = $idOp != 0 ? $this->opportunityModel->findByIdOp($idOp) : false;
            $op = $idOp != 0 ? 1 : false;
            $opportunityList = [];
            $documents = $this->documentModel->getAllDocuments();
            //$documents = [];
            $tabCompanies = [];
            $ifSeparateSend = "1";
            $contextType = "company";
            $toAdresse = "";
            if (isset($_POST)) {
                $tabCompanies = $_POST['whatsappChecked'] ?? [];
                $ifSeparateSend = $_POST['ifSeparateSend'] ?? "1";
                $contextType = $_POST['contextType'] ?? "";
                $toAdresse = $_POST['contextIdadresse'] ??"";
            }
            foreach ($tabCompanies as $key => $com) {
                $numero = $com != "" && isset(explode("#", $com)[1]) ? explode("#", $com)[1] : "";
                if ($numero != "" && strpos($toAdresse, $numero) === false) {
                    $toAdresse .= ($toAdresse == "") ? $numero : "," . $numero;
                }
            }
            // $defaultText = " <p><b>Nature du sinistre:</b> " . ($op ? $op->typeIntervention : 'Dégâts des eaux') . "</p>
            //         <p><b>Gestionnaire Appartement:</b> " . ($op ? $op->nomGestionnaireAppImm : '') . "</p>
            //         <p><b>Donneur d'ordre:</b> " . ($op ? $op->nomDO : '') . "</p>
            //         <p><b>N° du sinistre:</b>
            //         <p><b>Compagnie d'assurance:</b> </p>
            //         <p><b>N° de police:</b> </p>
            //         <p><b>Date du sinistre:</b> " .   "</p>
            //         </p>
            //         <p><b>Adresse:</b> " . ($op ? $op->adresse : '') . "</p>
            //         <p><b>Occupants(s):</b> </p>
            //         <p><b>Réf-/-WBCC:</b> </p>";
            //$expediteurs = $this->expediteurMailModel->getAlls();;
            $expediteurs = $this->BoiteWhatsAppModel->getBoitesBySociete($idSociete);
            $data = [
                'op' => $op,
                'idOp' => $idOp,
                'opportunityList' => $opportunityList,
                'documents' => $documents,
                "defaultText" => "",
                "toAdresse" => $toAdresse,
                "contextType" => $contextType,
                "ifSeparateSend" => $ifSeparateSend,
                "expediteurs" => $expediteurs
            ];
            $this->view('crm/whatsapp/' . __FUNCTION__, $data);
        } else {
            $this->redirectToMethod('Home', 'login');
        }
    }

    public function dashboard()
    {
        if (isset($_SESSION["connectedUser"]) && $_SESSION["connectedUser"]) {
            $connectedUser = $_SESSION["connectedUser"];
            $idUtilisateur = $connectedUser->idUtilisateur;
            $SocieteUser = $this->SocieteModel->findByUser($idUtilisateur);

            $idSociete = (int) $_SESSION["idSociete"];
            $selectSociete = $this->SocieteModel->findById($idSociete);
            $boitesWhatsApp = $this->BoiteWhatsAppModel->getBoitesBySociete($idSociete);
            $_SESSION['boiteWhatsApp1'] = $boitesWhatsApp[0]->numero;

            $item = '';
            $userRole = $_SESSION["nomUser"]->role;
            $idContact = $_SESSION["nomUser"]->idContactF;

            $dateDebAstrente = $dateFinAstrente = '';
            $dateAstreinte = isset($_GET['dateAstreinte']) ? $_GET['dateAstreinte'] : 0;
            if ($dateAstreinte == 0 || $dateAstreinte == 1) {
                if ($dateAstreinte == 0) {
                    $dateAstreinteOne = date('d-m-Y');
                    //$dateAstreinteOne="2024-01-29";
                } else {
                    $dateAstreinteOne = isset($_GET['dateAstreinteOne']) ? $_GET['dateAstreinteOne'] : '';
                }
                $date = explode('-', $dateAstreinteOne);
                $dateAstreinteOne = $date[2] . '-' . $date[1] . '-' . $date[0];
                $dateFinAstrente = $dateAstreinteOne . ' 18:00:00';
                $timestamp = strtotime($dateFinAstrente);
                $timestampHier = $timestamp - 86400;
                $dateDebAstrente = date("Y-m-d H:i:s", $timestampHier);
            } else {
                $dateDebutAstreinte = isset($_GET['dateDebutAstreinte']) ? $_GET['dateDebutAstreinte'] : '';
                $dateFinAstreinte = isset($_GET['dateFinAstreinte']) ? $_GET['dateFinAstreinte'] : '';
                $date = explode('-', $dateDebutAstreinte);
                $dateDebutAstreinte = $date[2] . '-' . $date[1] . '-' . $date[0];
                $dateDebutAstreinte = $dateDebutAstreinte . ' 18:00:00';
                $timestamp = strtotime($dateDebutAstreinte);
                $timestampHier = $timestamp - 86400;
                $dateDebAstrente = date("Y-m-d H:i:s", $timestampHier);

                $date = explode('-', $dateFinAstreinte);
                $dateFinAstrente = $date[2] . '-' . $date[1] . '-' . $date[0] . ' 18:00:00';
            }

            //var_dump($dateDebAstrente, $dateFinAstrente); die();

            /************* */


            $dateCreation = isset($_GET['dateCreation']) ? $_GET['dateCreation'] : '';
            $dateCreationOne = isset($_GET['dateCreationOne']) ? $_GET['dateCreationOne'] : '';
            if ($dateCreationOne != '') {
                $date = explode('-', $dateCreationOne);
                $dateCreationOne = $date[2] . '-' . $date[1] . '-' . $date[0];
            }

            $dateDebutCreation = isset($_GET['dateDebutCreation']) ? $_GET['dateDebutCreation'] : '';
            $heureDebutCreation = isset($_GET['heureDebutCreation']) ? $_GET['heureDebutCreation'] : '';
            if ($dateDebutCreation != '') {
                $date = explode('-', $dateDebutCreation);
                $dateDebutCreation = $date[2] . '-' . $date[1] . '-' . $date[0];
                $dateDebutCreation .= ($heureDebutCreation != '') ? ' ' . $heureDebutCreation . '00' : ' 00:00:00';
            }

            $dateFinCreation = isset($_GET['dateFinCreation']) ? $_GET['dateFinCreation'] : '';
            $heureFinCreation = isset($_GET['heureFinCreation']) ? $_GET['heureFinCreation'] : '';
            if ($dateFinCreation != '') {
                $date = explode('-', $dateFinCreation);
                $dateFinCreation = $date[2] . '-' . $date[1] . '-' . $date[0];
                $dateFinCreation .= ($heureFinCreation != '') ? ' ' . $heureFinCreation . '00' : ' 23:59:59';
            }

            $dateCloture = isset($_GET['dateCloture']) ? $_GET['dateCloture'] : '';
            $dateClotureOne = isset($_GET['dateClotureOne']) ? $_GET['dateClotureOne'] : '';
            if ($dateClotureOne != '') {
                $date = explode('-', $dateClotureOne);
                $dateClotureOne = $date[2] . '-' . $date[1] . '-' . $date[0];
            }


            $dateDebutCloture = isset($_GET['dateDebutCloture']) ? $_GET['dateDebutCloture'] : '';
            $heureDebutCloture = isset($_GET['heureDebutCloture']) ? $_GET['heureDebutCloture'] : '';
            if ($dateDebutCloture != '') {
                $date = explode('-', $dateDebutCloture);
                $dateDebutCloture = $date[2] . '-' . $date[1] . '-' . $date[0];
                $dateDebutCloture .= ($heureDebutCloture != '') ? ' ' . $heureDebutCloture . '00' : ' 00:00:00';
            }

            $dateFinCloture = isset($_GET['dateFinCloture']) ? $_GET['dateFinCloture'] : '';
            $heureFinCloture = isset($_GET['heureFinCloture']) ? $_GET['heureFinCloture'] : '';
            if ($dateFinCloture != '') {
                $date = explode('-', $dateFinCloture);
                $dateFinCloture = $date[2] . '-' . $date[1] . '-' . $date[0];
                $dateFinCloture .= ($heureFinCloture != '') ? ' ' . $heureFinCloture . '00' : ' 23:59:59';
            }

            $dateFin = isset($_GET['dateFin']) ? $_GET['dateFin'] : '';
            $dateFinOne = isset($_GET['dateFinOne']) ? $_GET['dateFinOne'] : '';
            if ($dateFinOne != '') {
                $date = explode('-', $dateFinOne);
                $dateFinOne = $date[2] . '-' . $date[1] . '-' . $date[0];
            }


            $dateDebutFin = isset($_GET['dateDebutFin']) ? $_GET['dateDebutFin'] : '';
            $heureDebutFin = isset($_GET['heureDebutFin']) ? $_GET['heureDebutFin'] : '';
            if ($dateDebutFin != '') {
                $date = explode('-', $dateDebutFin);
                $dateDebutFin = $date[2] . '-' . $date[1] . '-' . $date[0];
                $dateDebutFin .= ($heureDebutFin != '') ? ' ' . $heureDebutFin . '00' : ' 00:00:00';
            }

            $dateFinFin = isset($_GET['dateFinFin']) ? $_GET['dateFinFin'] : '';
            $heureFinFin = isset($_GET['heureFinFin']) ? $_GET['heureFinFin'] : '';
            if ($dateFinFin != '') {
                $date = explode('-', $dateFinFin);
                $dateFinFin = $date[2] . '-' . $date[1] . '-' . $date[0];
                $dateFinFin .= ($heureFinFin != '') ? ' ' . $heureFinFin . '00' : ' 23:59:59';
            }


            $dateDebut = isset($_GET['dateDebut']) ? $_GET['dateDebut'] : '';
            $dateDebutOne = isset($_GET['dateDebutOne']) ? $_GET['dateDebutOne'] : '';
            if ($dateDebutOne != '') {
                $date = explode('-', $dateDebutOne);
                $dateDebutOne = $date[2] . '-' . $date[1] . '-' . $date[0];
            }


            $dateDebutDebut = isset($_GET['dateDebutDebut']) ? $_GET['dateDebutDebut'] : '';
            $heureDebutDebut = isset($_GET['heureDebutDebut']) ? $_GET['heureDebutDebut'] : '';
            if ($dateDebutDebut != '') {
                $date = explode('-', $dateDebutDebut);
                $dateDebutDebut = $date[2] . '-' . $date[1] . '-' . $date[0];
                $dateDebutDebut .= ($heureDebutDebut != '') ? ' ' . $heureDebutDebut . '00' : ' 00:00:00';
            }

            $dateFinDebut = isset($_GET['dateFinDebut']) ? $_GET['dateFinDebut'] : '';
            $heureFinDebut = isset($_GET['heureFinDebut']) ? $_GET['heureFinDebut'] : '';
            if ($dateFinDebut != '') {
                $date = explode('-', $dateFinDebut);
                $dateFinDebut = $date[2] . '-' . $date[1] . '-' . $date[0];
                $dateFinDebut .= ($heureFinDebut != '') ? ' ' . $heureFinDebut . '00' : ' 23:59:59';
            }

            $boiteWhatsApp = isset($_GET['boiteWhatsapp']) ? $_GET['boiteWhatsapp'] : '';

            $statut = isset($_GET['statut']) ? $_GET['statut'] : '';
            $traitement = isset($_GET['traitement']) ? $_GET['traitement'] : '';
            $categorie = isset($_GET['categorie']) ? $_GET['categorie'] : '';
            $employeWbccColoture = isset($_GET['employeWbccColoture']) ? $_GET['employeWbccColoture'] : '';
            $employeWbccAffect = isset($_GET['employeWbccAffect']) ? $_GET['employeWbccAffect'] : '';
            $employeWbccDemClo = isset($_GET['employeWbccDemClo']) ? $_GET['employeWbccDemClo'] : '';
            $depasse = isset($_GET['depasse']) ? $_GET['depasse'] : 0;
            $listeEmploye = $this->TicketModel->getEmployeWbccTicket();

            $allTicketStatBefore = $this->TicketModel->dashboardTicket('', $boiteWhatsApp, '', 1, '2023-01-01 00:00:00', $dateDebAstrente, '');
            $allTicketReponduBefore = $this->TicketModel->dashboardTicket('', $boiteWhatsApp, '', 1, '2023-01-01 00:00:00', $dateDebAstrente, '', 1, 1);
            $allTicketDemandeCloBefore = $this->TicketModel->dashboardTicket('', $boiteWhatsApp, '', 1, '2023-01-01 00:00:00', $dateDebAstrente, 0, 1, 0);
            $allTicketNoreplyBefore = $this->TicketModel->dashboardTicket('', $boiteWhatsApp, '', 1, '2023-01-01 00:00:00', $dateDebAstrente, 1, 1);
            $allTicketClotureBefore = $this->TicketModel->dashboardTicket('', $boiteWhatsApp, '', 1, '2023-01-01 00:00:00', $dateDebAstrente, '', 2);

            $allTicketStat = $this->TicketModel->dashboardTicket('', $boiteWhatsApp, '', 1, $dateDebAstrente, $dateFinAstrente, '');
            $allTicketRepondu = $this->TicketModel->dashboardTicket('', $boiteWhatsApp, '', 1, $dateDebAstrente, $dateFinAstrente, '', 1, 1);
            $allTicketDemandeClo = $this->TicketModel->dashboardTicket('', $boiteWhatsApp, '', 1, $dateDebAstrente, $dateFinAstrente, 0, 1, 0);
            $allTicketNoreply = $this->TicketModel->dashboardTicket('', $boiteWhatsApp, '', 1, $dateDebAstrente, $dateFinAstrente, 1, 1);
            $allTicketCloture = $this->TicketModel->dashboardTicket('', $boiteWhatsApp, '', 1, $dateDebAstrente, $dateFinAstrente, '', 2);

            $dataStat = [
                'TreçuBefore' => count($allTicketStatBefore),
                'TreponduBefore' => count($allTicketReponduBefore),
                'TdemandeCloBefore' => count($allTicketDemandeCloBefore),
                'TNoreplyBefore' => count($allTicketNoreplyBefore),
                'TClotureBefore' => count($allTicketClotureBefore),
                'Treçu' => count($allTicketStat),
                'Trepondu' => count($allTicketRepondu),
                'TdemandeClo' => count($allTicketDemandeClo),
                'TNoreply' => count($allTicketNoreply),
                'TCloture' => count($allTicketCloture)
            ];

            $tReçuBefore = $this->TicketModel->getListWhatsappFiltre($boiteWhatsApp, '', 1, '', '2023-01-01 00:00:00', $dateDebAstrente, '', '');
            $tReponseBefore = $this->TicketModel->getListWhatsappFiltre($boiteWhatsApp, '', 2, '', '2023-01-01 00:00:00', $dateDebAstrente, '', '');
            $demandeCloBefore = $this->TicketModel->getListTicketNoreply('', $boiteWhatsApp, '', 1, '', '2023-01-01 00:00:00', $dateDebAstrente, 0);
            $TNoreplyBefore = $this->TicketModel->getListTicketNoreply('', $boiteWhatsApp, '', 1, '', '2023-01-01 00:00:00', $dateDebAstrente, 1);

            //var_dump( count($tReçuBefore),count($tReponseBefore),count($demandeCloBefore),count($TNoreplyBefore) ); die();

            $tReçu = $this->TicketModel->getListWhatsappFiltre($boiteWhatsApp, '', 1, '', $dateDebAstrente, $dateFinAstrente, '', '');
            $tReponse = $this->TicketModel->getListWhatsappFiltre($boiteWhatsApp, '', 2, '', $dateDebAstrente, $dateFinAstrente, '', '');
            $demandeClo = $this->TicketModel->getListTicketNoreply('', $boiteWhatsApp, '', 1, '', $dateDebAstrente, $dateFinAstrente, 0);
            $TNoreply = $this->TicketModel->getListTicketNoreply('', $boiteWhatsApp, '', 1, '', $dateDebAstrente, $dateFinAstrente, 1);

            $dataStatMessage = [
                'TreçuBefore' => count($tReçuBefore),
                'TreponduBefore' => count($tReponseBefore),
                'TdemandeCloBefore' => count($demandeCloBefore),
                'TNoreplyBefore' => count($TNoreplyBefore),
                'Treçu' => count($tReçu),
                'Trepondu' => count($tReponse),
                'TdemandeClo' => count($demandeClo),
                'TNoreply' => count($TNoreply)
            ];

            $messageParEmplye = array();
            $etatTraitementParEmploye = array();
            foreach ($listeEmploye as $employe) {
                $nomPrenom = $employe->prenom . ' ' . $employe->nom;
                $statut = $employe->statut;

                $demandeClo = $this->TicketModel->getListTicketNoreply('', $boiteWhatsApp, '', 1, $employe->idContact, $dateDebAstrente, $dateFinAstrente, 0);
                $TNoreply = $this->TicketModel->getListTicketNoreply('', $boiteWhatsApp, '', 1, $employe->idContact, $dateDebAstrente, $dateFinAstrente, 1);
                //$tReçu=$this->TicketModel->getListWhatsappFiltre($boitesMail, '',1,'',$dateDebAstrente, $dateFinAstrente,'',$employe->idContact);
                $tReponse = $this->TicketModel->getListWhatsappFiltre(
                    '',
                    '',
                    2,
                    '',
                    $dateDebAstrente,
                    $dateFinAstrente,
                    $employe->idContact,
                    $employe->idContact
                );
                $messageParEmplye[] = [
                    'idContact' => $employe->idContact,
                    'nomPrenom' => $nomPrenom,
                    'statut' => $statut,
                    'tReçu' => count($tReçu),
                    'tReponse' => count($tReponse),
                    'TdemandeClo' => count($demandeClo),
                    'TNoreply' => count($TNoreply),
                    'avancement' => count($tReçu) != 0 ? ((count($tReponse) + count($TNoreply) + count($demandeClo)) / count($tReçu)) * 100
                        : 0
                ];

                $ttReçu = $this->TicketModel->dashboardTicket('', $boiteWhatsApp, '', 1, $dateDebAstrente, $dateFinAstrente, '');
                $ttReponse = $this->TicketModel->dashboardTicket('', $boiteWhatsApp, '', 1, $dateDebAstrente, $dateFinAstrente, '', 1, 1, $employe->idContact);
                $tdemandeClo = $this->TicketModel->dashboardTicket('', $boiteWhatsApp, '', 1, $dateDebAstrente, $dateFinAstrente, 0, 1, 0, $employe->idContact);
                $tTNoreply = $this->TicketModel->dashboardTicket('', $boiteWhatsApp, '', 1, $dateDebAstrente, $dateFinAstrente, 1, 1, '', $employe->idContact);
                $tTcloture = $this->TicketModel->dashboardTicket('', $boiteWhatsApp, '', 1, $dateDebAstrente, $dateFinAstrente, '', 2, '', $employe->idContact);
                $etatTraitementParEmploye[] = [
                    'idContact' => $employe->idContact,
                    'nomPrenom' => $nomPrenom,
                    'statut' => $statut,
                    'tReçu' => count($ttReçu),
                    'tReponse' => count($ttReponse),
                    'TdemandeClo' => count($tdemandeClo),
                    'TNoreply' => count($tTNoreply),
                    'TCloture' => count($tTcloture),
                    'avancement' => count($ttReçu) != 0 ? ((count($ttReponse) + count($tdemandeClo) + count($tTNoreply)) / count($ttReçu)) *
                        100 : 0,
                    'avancement2' => count($ttReçu) != 0 ? ((count($tTcloture)) / count($ttReçu)) * 100 : 0
                ];
            }

            $columns = array_column($messageParEmplye, 'avancement');
            array_multisort($columns, SORT_DESC, $messageParEmplye);

            $columns = array_column($etatTraitementParEmploye, 'avancement');
            array_multisort($columns, SORT_DESC, $etatTraitementParEmploye);
            $idContactAsstreinte = (strtotime($dateFinAstrente) - 86400 - strtotime($dateDebAstrente)) == 0 ?
                $this->TicketModel->getEmployeAstreinte(substr($dateFinAstrente, 0, 10)) : 0;

            $data = [
                'messageParEmplye' => $messageParEmplye,
                'etatTraitementParEmploye' => $etatTraitementParEmploye,
                'listeEmploye' => $listeEmploye,
                'dataStat' => $dataStat,
                'dataStatMessage' => $dataStatMessage,
                'idContactAsstreinte' => $idContactAsstreinte,
                'dateDebAstrente' => $dateDebAstrente,
                'dateFinAstrente' => $dateFinAstrente,
                'boitesWhatsApp' => $boitesWhatsApp,
                'SocieteUser' => $SocieteUser,
            ];

            $this->view('crm/whatsapp/' . __FUNCTION__, $data);
        } else {
            $this->redirectToMethod('Home', 'login');
        }
    }
}
