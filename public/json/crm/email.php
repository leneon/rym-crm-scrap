<?php
ini_set('display_errors', 0);
error_reporting(0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

// Gestionnaires d'erreurs et d'exceptions
function custom_error_handler($errno, $errstr, $errfile, $errline)
{
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'error',
        'message' => 'Erreur PHP: ' . $errstr,
        'details' => ['file' => $errfile, 'line' => $errline, 'type' => $errno]
    ]);
    exit;
}

function custom_exception_handler($exception)
{
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'error',
        'message' => 'Exception: ' . $exception->getMessage(),
        'details' => [
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString()
        ]
    ]);
    exit;
}

set_error_handler('custom_error_handler');
set_exception_handler('custom_exception_handler');

// En-têtes et dépendances
try {
    header('Access-Control-Allow-Origin: *');
    header('Content-Type: application/json');

    $required_files = [
        "../../../app/config/config.php",
        "../../../app/libraries/Database.php",
        "../../../app/libraries/SMTP.php",
        "../../../app/libraries/PHPMailer.php",
        "../../../app/libraries/Role.php",
        "../../../app/libraries/Utils.php",
        "../../../app/libraries/Model.php",
        "../../../app/models/Imap.php",
        "../../../app/models/CompanyGroup.php",
        "../../../app/models/ContactGroup.php",
        "../../../app/models/Ticket.php"
    ];

    foreach ($required_files as $file) {
        require_once $file;
    }
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'error',
        'message' => 'Erreur lors du chargement des dépendances: ' . $e->getMessage()
    ]);
    exit;
}

use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Client;

$client = new stdClass();
$db = new Database();
$role = new Role();
$ImapObj = new Imap();
$ImmeubleObj = new Immeuble();
$ticketObj = new Ticket();
$dossier = IMAP_BOITE_RECEPTION;

$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {
    case 'creationTicket':
        // Récupération des paramètres
        $db->query("SELECT * FROM wbccgroup_ticket_param");
        $wbcc_ticket_param = $db->resultSet();
        $date = !empty($wbcc_ticket_param) ? $wbcc_ticket_param[0]->lastDate : '';

        if ($date == '') {
            echo "Erreur date dernier rafraichissement";
            break;
        }

        // Mise à jour de la date
        $dossier = IMAP_BOITE_RECEPTION;
        $folder = $client->getFolder($dossier);
        $dateF = gmdate('Y-m-d H:i:s');
        $db->query("UPDATE wbccgroup_ticket_param SET lastDate='$dateF'");
        $db->execute();

        // Calcul des périodes
        $d1 = strtotime($date);
        $d2 = strtotime($dateF);
        $diff = abs($d2 - $d1);
        $t_restant = $diff;
        $dateMin = $date;
        $nbTicketCree = 0;

        // Traitement par jour
        if ($diff - 86400 >= 0) {
            while ($t_restant > 0) {
                $tmpDate = new DateTime($dateMin);
                $tmpDate->add(new DateInterval('P1D'));
                $dateMax = $tmpDate->format('Y-m-d H:i:s');
                $t_restant -= 86400;

                // Récupération des messages
                $messages = $folder->messages()->since($dateMin)->before($dateMax)->get();

                if (isset($messages[0])) {
                    $nbTicketCree += traiterMessages($messages, $db, $ImapObj, $ticketObj, $client, $role, $dossier);
                }

                $dateMin = $dateMax;
            }
        }

        // Traitement du temps restant
        if ($t_restant > 0) {
            $dateMax = $dateF;
            $messages = $folder->messages()->since($dateMin)->get();

            if (isset($messages[0])) {
                $nbTicketCree += traiterMessages($messages, $db, $ImapObj, $ticketObj, $client, $role, $dossier);
            }
        }

        echo "$nbTicketCree tickets crées";
        break;

    case 'sendEmail':

        // Récupérer les données
        $expediteur = isset($_POST['expediteur']) ? $_POST['expediteur'] : MAIL_PROXINISTRE;
        $destinataire = isset($_POST['destinataire']) ? $_POST['destinataire'] : '';
        $destinatairecc = isset($_POST['destinatairecc']) ? $_POST['destinatairecc'] : '';
        $dateEmail = isset($_POST['dateEmail']) ? $_POST['dateEmail'] : date('Y-m-d H:i:s');
        $objetEmail = isset($_POST['objetEmail']) ? $_POST['objetEmail'] : '';
        $corpsEmail = isset($_POST['corpsEmail']) ? $_POST['corpsEmail'] : '';
        $contextType = isset($_POST['contextType']) ? $_POST['contextType'] : '';
        $contextId = isset($_POST['contextId']) ? $_POST['contextId'] : '';
        $piecesJointesEmail = isset($_POST['piecesJointesEmail']) ? $_POST['piecesJointesEmail'] : '';

        // Récupérer l'ID du ticket existant si disponible
        $existingTicketId = isset($_POST['existingTicketId']) ? $_POST['existingTicketId'] : null;

        // Récupérer les informations utilisateur envoyées depuis le formulaire
        $idExpediteurInterne = isset($_POST['idUtilisateur']) ? $_POST['idUtilisateur'] : (isset($_SESSION["connectedUser"]->idUtilisateur) ? $_SESSION["connectedUser"]->idUtilisateur : '');
        $auteur = isset($_POST['fullName']) ? $_POST['fullName'] : (isset($_SESSION["connectedUser"]->fullName) ? $_SESSION["connectedUser"]->fullName : '');

        // Configuration du mail
        if (isset($_POST['isMultiple']) && $_POST['isMultiple'] == "1") {
            $tabEmail = explode(';', $destinataire);
            $tabContext = explode(';', $contextId);
            foreach ($tabEmail as $key => $email) {
                $result = sendMail($expediteur, $email, $objetEmail, $corpsEmail, $destinatairecc, $dateEmail, $piecesJointesEmail, $idExpediteurInterne, $auteur, $tabContext[$key],  "");
            }
            echo json_encode([
                'status' => 'success',
                'message' => 'Email envoyé avec succès.',
                'isReply' => false,
                'ticketId' => $result
            ]);
        } else {

            $nextTicketNumber = sendMail($expediteur, $destinataire, $objetEmail, $corpsEmail, $destinatairecc, $dateEmail, $piecesJointesEmail, $idExpediteurInterne, $auteur, $contextId,  $existingTicketId);
            echo json_encode([
                'status' => 'success',
                'message' => 'Email envoyé avec succès.',
                'isReply' => false,
                'ticketId' => $nextTicketNumber
            ]);
        }
        // } catch (Exception $e) {
        //     echo json_encode([
        //         'status' => 'error',
        //         'message' => 'Exception: ' . $e->getMessage()
        //     ]);
        // }
        // exit;
        break;



    //remplace par ceci
    case 'getEmailsConversation':
        try {
            // Récupérer l'ID du message
            $messageID = isset($_GET['messageID']) ? $_GET['messageID'] : '';
            $conversationID = isset($_GET['conversationID']) ? $_GET['conversationID'] : '';

            if (empty($messageID) && empty($conversationID)) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'ID de message ou de conversation requis'
                ]);
                exit;
            }

            // Construire la requête pour récupérer tous les emails de la conversation
            $query = "SELECT e.* FROM wbccgroup_ticket_email_svg e WHERE 1=0";

            if (!empty($messageID)) {
                $cleanMessageID = trim($messageID, '<>');
                $bracketedMessageID = "<$cleanMessageID>";
                $query .= " OR e.messageID = :messageID OR e.messageID = :bracketedMessageID";
                $query .= " OR e.conversationID = :messageID OR e.conversationID = :bracketedMessageID";
            }

            if (!empty($conversationID)) {
                $cleanConvID = trim($conversationID, '<>');
                $bracketedConvID = "<$cleanConvID>";
                $query .= " OR e.conversationID = :convID OR e.conversationID = :bracketedConvID";
            }

            $query .= " ORDER BY e.dateEmail ASC";

            $db->query($query);

            if (!empty($messageID)) {
                $db->bind('messageID', $cleanMessageID, null);
                $db->bind('bracketedMessageID', $bracketedMessageID, null);
            }

            if (!empty($conversationID)) {
                $db->bind('convID', $cleanConvID, null);
                $db->bind('bracketedConvID', $bracketedConvID, null);
            }

            $messages = $db->resultset();

            echo json_encode([
                'status' => 'success',
                'messages' => $messages
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Erreur lors de la récupération de la conversation: ' . $e->getMessage()
            ]);
        }
        exit;
        break;


    // Modifiez également la fonction getEmailDetails pour qu'elle retourne plus d'informations sur les conversations

    case 'getEmailDetails':
        try {
            // Récupérer l'ID de l'email
            $emailId = isset($_GET['emailId']) ? intval($_GET['emailId']) : 0;

            // Vérifier si l'ID est valide
            if ($emailId <= 0) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'ID d\'email invalide'
                ]);
                exit;
            }

            // D'abord, essayer de trouver l'email dans wbccgroup_ticket
            $db->query("SELECT t.*, 
                                t.EmailId as messageID, 
                                t.intitule as objetEmail, 
                                t.numero as numero,
                                '' as corpsEmail,
                                t.EmailSender as expediteur, 
                                '' as destinataire, 
                                '' as destinatairecc,
                                t.DateReceivedEmail as dateEmail, 
                                '' as piecesJointesEmail,
                                1 as entrantSortant
                            FROM wbccgroup_ticket t
                            WHERE t.idTicket = :emailId");
            $db->bind('emailId', $emailId, null);
            $ticket = $db->single();

            if ($ticket) {
                // Si on a trouvé un ticket, on cherche plus de détails dans wbccgroup_ticket_email_svg
                $db->query("SELECT e.* 
                                  FROM wbccgroup_ticket_email_svg e
                                  WHERE e.messageID = :messageID");
                $db->bind('messageID', $ticket->messageID, null);
                $emailDetails = $db->single();

                if ($emailDetails) {
                    // Enrichir le ticket avec les détails de l'email
                    $ticket->corpsEmail = $emailDetails->corpsEmail;
                    $ticket->destinataire = $emailDetails->destinataire;
                    $ticket->destinatairecc = $emailDetails->destinatairecc;
                    $ticket->piecesJointesEmail = $emailDetails->piecesJointesEmail;
                    $ticket->entrantSortant = $emailDetails->entrantSortant;
                }

                // Compter le nombre d'emails dans la conversation
                $db->query("SELECT COUNT(*) as conversationCount 
                                  FROM wbccgroup_ticket_email_svg 
                                  WHERE messageID = :messageID");
                $db->bind('messageID', $ticket->messageID, null);
                $countResult = $db->single();

                $ticket->conversationCount = $countResult ? $countResult->conversationCount : 1;

                echo json_encode([
                    'status' => 'success',
                    'email' => $ticket
                ]);
            } else {
                // Si on ne trouve pas dans wbccgroup_ticket, chercher directement dans wbccgroup_ticket_email_svg
                $db->query("SELECT e.*,
                                   e.messageID as messageID,
                                   e.objetEmail as objetEmail,
                                   e.expediteur as expediteur,
                                   e.destinataire as destinataire,
                                   e.destinatairecc as destinatairecc,
                                   e.dateEmail as dateEmail,
                                   e.piecesJointesEmail as piecesJointesEmail,
                                   e.entrantSortant as entrantSortant
                            FROM wbccgroup_ticket_email_svg e
                            WHERE e.idTicketEmailSvg = :emailId");
                $db->bind('emailId', $emailId, null);
                $email = $db->single();

                if ($email) {
                    // Récupérer le ticket associé si existant
                    $db->query("SELECT t.numero 
                                      FROM wbccgroup_ticket t 
                                      WHERE t.EmailId = :messageID");
                    $db->bind('messageID', $email->messageID, null);
                    $ticketInfo = $db->single();

                    if ($ticketInfo) {
                        $email->numero = $ticketInfo->numero;
                    }

                    // Compter le nombre d'emails dans la conversation
                    $db->query("SELECT COUNT(*) as conversationCount 
                                      FROM wbccgroup_ticket_email_svg 
                                      WHERE messageID = :messageID");
                    $db->bind('messageID', $email->messageID, null);
                    $countResult = $db->single();

                    $email->conversationCount = $countResult ? $countResult->conversationCount : 1;

                    echo json_encode([
                        'status' => 'success',
                        'email' => $email
                    ]);
                } else {
                    echo json_encode([
                        'status' => 'error',
                        'message' => 'Email non trouvé'
                    ]);
                }
            }
        } catch (Exception $e) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Erreur lors de la récupération des détails: ' . $e->getMessage()
            ]);
        }
        exit;
        break;

    case 'syncEmailReplies':
        try {
            // Initialiser le client IMAP
            $cm = new ClientManager();
            $imap_client = $cm->make([
                'host'          => IMAP_SERVEUR,
                'port'          => 993,
                'encryption'    => 'ssl',
                'validate_cert' => true,
                'username'      => MAIL_PROXINISTRE,
                'password'      => PWD_PROXINISTRE,
                'protocol'      => 'imap'
            ]);
            $imap_client->connect();

            // Récupérer tous les MessageID et numéros des tickets existants
            $db->query("SELECT EmailId, numero, objetEmail FROM wbccgroup_ticket WHERE EmailId IS NOT NULL AND EmailId != ''");
            $ticketEmails = $db->resultSet();

            $syncCount = 0;

            foreach ($ticketEmails as $ticketEmail) {
                // Rechercher dans le dossier réception
                $folder = $imap_client->getFolder(IMAP_BOITE_RECEPTION);

                // Recherche par références et In-Reply-To
                try {
                    $search = [
                        'OR' => [
                            [
                                'HEADER',
                                'References',
                                $ticketEmail->EmailId
                            ],
                            [
                                'HEADER',
                                'In-Reply-To',
                                $ticketEmail->EmailId
                            ]
                        ]
                    ];
                    $messages = $folder->search($search);
                } catch (Exception $e) {
                    // Méthode alternative
                    try {
                        $search = [
                            'HEADER',
                            'References',
                            $ticketEmail->EmailId,
                            'OR',
                            'HEADER',
                            'In-Reply-To',
                            $ticketEmail->EmailId
                        ];
                        $messages = $folder->search($search);
                    } catch (Exception $e2) {
                        $messages = [];
                    }
                }

                // Recherche par sujet (peut trouver des réponses qui n'ont pas les headers corrects)
                if (!empty($ticketEmail->numero)) {
                    try {
                        $subjectSearch = [
                            'HEADER',
                            'Subject',
                            $ticketEmail->numero
                        ];
                        $subjectMessages = $folder->search($subjectSearch);
                        // Fusionner les résultats
                        $messages = array_merge($messages, $subjectMessages);
                    } catch (Exception $e) {
                        // Ignorer les erreurs
                    }
                }

                foreach ($messages as $message) {
                    $message_id = deleteSpecialChar($message->getMessageId());

                    // Vérifier si ce message est déjà dans la base
                    $db->query("SELECT idTicketEmailSvg FROM wbccgroup_ticket_email_svg WHERE messageID = :messageID");
                    $db->bind('messageID', $message_id, null);
                    $exists = $db->single();

                    if (empty($exists)) {
                        // Sauvegarder l'email de réponse
                        $db->query("INSERT INTO wbccgroup_ticket_email_svg(
                                            expediteur, destinataire, dateEmail, objetEmail, 
                                            corpsEmail, entrantSortant, messageID
                                        ) VALUES (
                                            :expediteur, :destinataire, :dateEmail, :objetEmail, 
                                            :corpsEmail, :entrantSortant, :messageID
                                        )");

                        $expediteur = isset($message->getFrom()[0]->mail) ? $message->getFrom()[0]->mail : '';
                        $destinataire = isset($message->getTo()[0]->mail) ? $message->getTo()[0]->mail : '';

                        $db->bind("expediteur", $expediteur, null);
                        $db->bind("destinataire", $destinataire, null);
                        $db->bind("dateEmail", $ImapObj->getParisDate($message), null);
                        $db->bind("objetEmail", isset($message->getSubject()[0]) ? decodeObjet($message->getSubject()[0]) : '', null);
                        $db->bind("corpsEmail", $message->getTextBody() ?: $message->getHTMLBody(), null);
                        $db->bind("entrantSortant", $expediteur == MAIL_PROXINISTRE ? 2 : 1, null);
                        $db->bind("messageID", $message_id, null);

                        if ($db->execute()) {
                            $syncCount++;
                        }
                    }
                }
            }

            echo json_encode([
                'status' => 'success',
                'message' => "$syncCount réponses ont été synchronisées"
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Erreur lors de la synchronisation des réponses: ' . $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
        exit;
        break;
    case 'autoSync':
        try {
            // Récupération de la dernière date de synchronisation
            $db->query("SELECT * FROM wbccgroup_ticket_param");
            $wbcc_ticket_param = $db->resultSet();
            $lastSyncDate = !empty($wbcc_ticket_param) ? $wbcc_ticket_param[0]->lastDate : '';

            if ($lastSyncDate == '') {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Erreur: date de dernier rafraîchissement non disponible'
                ]);
                exit;
            }

            // Mise à jour de la date
            $dossier = IMAP_BOITE_RECEPTION;
            $currentDate = gmdate('Y-m-d H:i:s');

            // Se connecter au serveur IMAP
            $mailbox = '{ssl0.ovh.net:993/imap/ssl/novalidate-cert}' . $dossier;
            $inbox = @imap_open($mailbox, MAIL_PROXINISTRE, PWD_PROXINISTRE);

            if (!$inbox) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Erreur de connexion IMAP: ' . imap_last_error()
                ]);
                exit;
            }

            // Rechercher les nouveaux messages (depuis la dernière synchronisation)
            $search = 'SINCE "' . date('d-M-Y H:i:s', strtotime($lastSyncDate)) . '"';
            $emails = imap_search($inbox, $search);

            // Compteurs pour statistiques
            $newEmails = 0;
            $updatedThreads = 0;

            if ($emails) {
                // Trier du plus ancien au plus récent
                sort($emails);

                foreach ($emails as $email_id) {
                    $header = imap_headerinfo($inbox, $email_id);
                    $headerText = imap_fetchheader($inbox, $email_id);

                    // Extraire le message-id
                    preg_match('/Message-ID:\s*<(.+?)>/i', $headerText, $matches);
                    $messageId = isset($matches[1]) ? $matches[1] : '';

                    if (empty($messageId)) continue;

                    // Vérifier si le message existe déjà dans la base
                    $db->query("SELECT idTicketEmailSvg FROM wbccgroup_ticket_email_svg WHERE messageID = :messageID OR messageID = :bracketedMessageID");
                    $db->bind('messageID', $messageId, null);
                    $db->bind('bracketedMessageID', '<' . $messageId . '>', null);
                    $exists = $db->single();

                    if (empty($exists)) {
                        // Extraire références et in-reply-to pour maintenir les fils de discussion
                        $references = '';
                        $inReplyTo = '';
                        $conversationID = $messageId; // Par défaut, le messageID est le conversationID

                        preg_match('/References:\s*(.*?)(\r\n|\n)/i', $headerText, $refMatches);
                        if (!empty($refMatches[1])) {
                            $references = $refMatches[1];
                        }

                        preg_match('/In-Reply-To:\s*<(.+?)>/i', $headerText, $replyMatches);
                        if (!empty($replyMatches[1])) {
                            $inReplyTo = $replyMatches[1];

                            // Chercher le conversationID associé à ce messageID
                            $db->query("SELECT conversationID FROM wbccgroup_ticket_email_svg 
                                        WHERE messageID = :messageID OR messageID = :bracketedMessageID
                                        LIMIT 1");
                            $db->bind('messageID', trim($inReplyTo, '<>'), null);
                            $db->bind('bracketedMessageID', '<' . trim($inReplyTo, '<>') . '>', null);
                            $conversationInfo = $db->single();

                            if ($conversationInfo && !empty($conversationInfo->conversationID)) {
                                // Utiliser le conversationID existant
                                $conversationID = $conversationInfo->conversationID;
                            } else {
                                // Si pas de conversationID trouvé, utiliser le messageID du message référencé
                                $conversationID = trim($inReplyTo, '<>');
                            }
                        }

                        // Récupérer le corps du message
                        $structure = imap_fetchstructure($inbox, $email_id);
                        $body = "";
                        $htmlBody = "";

                        // Message simple
                        if (!isset($structure->parts) || empty($structure->parts)) {
                            $body = imap_body($inbox, $email_id);

                            // Détecter si c'est du HTML
                            if (preg_match('/<html/i', $body) || preg_match('/<body/i', $body)) {
                                $htmlBody = $body;
                                $body = strip_tags($body);
                            }
                        }
                        // Message multipart
                        else {
                            try {
                                // Récupération générique
                                $body = imap_fetchbody($inbox, $email_id, 1);
                                $htmlBody = imap_fetchbody($inbox, $email_id, 2);

                                // Décodage si nécessaire
                                if (isset($structure->parts[0]->encoding)) {
                                    if ($structure->parts[0]->encoding == 3) { // BASE64
                                        $body = base64_decode($body);
                                    } else if ($structure->parts[0]->encoding == 4) { // QUOTED-PRINTABLE
                                        $body = quoted_printable_decode($body);
                                    }
                                }

                                if (isset($structure->parts[1]) && isset($structure->parts[1]->encoding)) {
                                    if ($structure->parts[1]->encoding == 3) {
                                        $htmlBody = base64_decode($htmlBody);
                                    } else if ($structure->parts[1]->encoding == 4) {
                                        $htmlBody = quoted_printable_decode($htmlBody);
                                    }
                                }
                            } catch (Exception $bodyEx) {
                                // Approche simplifiée en cas d'erreur
                                $body = imap_body($inbox, $email_id);
                                $htmlBody = "";
                                if (preg_match('/<html/i', $body) || preg_match('/<body/i', $body)) {
                                    $htmlBody = $body;
                                    $body = strip_tags($body);
                                }
                            }
                        }

                        // Déterminer l'expéditeur et le destinataire
                        $from = '';
                        if (isset($header->from[0]->mailbox) && isset($header->from[0]->host)) {
                            $from = $header->from[0]->mailbox . '@' . $header->from[0]->host;
                        }

                        $to = '';
                        if (isset($header->to[0]->mailbox) && isset($header->to[0]->host)) {
                            $to = $header->to[0]->mailbox . '@' . $header->to[0]->host;
                        }

                        // CC
                        $cc = '';
                        if (isset($header->cc)) {
                            $ccList = [];
                            foreach ($header->cc as $ccRecipient) {
                                if (isset($ccRecipient->mailbox) && isset($ccRecipient->host)) {
                                    $ccList[] = $ccRecipient->mailbox . '@' . $ccRecipient->host;
                                }
                            }
                            $cc = implode(';', $ccList);
                        }

                        $subject = isset($header->subject) ? imap_utf8($header->subject) : '';
                        $date = date('Y-m-d H:i:s', $header->udate);

                        // Déterminer l'ID de la société
                        $idCompanyF = null;

                        // Rechercher l'ID de la société par l'adresse email
                        if ($from != MAIL_PROXINISTRE) {
                            // Si l'expéditeur n'est pas MAIL_PROXINISTRE, chercher la société de l'expéditeur
                            $db->query("SELECT idCompany FROM wbccgroup_company WHERE email = :email");
                            $db->bind('email', $from, null);
                            $companyInfo = $db->single();

                            if ($companyInfo) {
                                $idCompanyF = $companyInfo->idCompany;
                            } else {
                                // Chercher aussi dans les contacts pour trouver l'ID de la société
                                $db->query("SELECT idCompany FROM wbccgroup_company WHERE email = :email");
                                $db->bind('email', $from, null);
                                $contactInfo = $db->single();

                                if ($contactInfo && !empty($contactInfo->idCompanyF)) {
                                    $idCompanyF = $contactInfo->idCompanyF;
                                }
                            }
                        } else {
                            // Si l'expéditeur est MAIL_PROXINISTRE, chercher la société du destinataire
                            $db->query("SELECT idCompany FROM wbccgroup_company WHERE email = :email");
                            $db->bind('email', $to, null);
                            $companyInfo = $db->single();

                            if ($companyInfo) {
                                $idCompanyF = $companyInfo->idCompany;
                            } else {
                                // // Chercher aussi dans les contacts
                                // $db->query("SELECT idCompany FROM wbccgroup_contact WHERE email = :email");
                                // $db->bind('email', $to, null);
                                // $contactInfo = $db->single();

                                // if ($contactInfo && !empty($contactInfo->idCompanyF)) {
                                //     $idCompanyF = $contactInfo->idCompanyF;
                                // }
                            }
                        }

                        // Identifier si c'est une réponse à un ticket existant
                        $existingTicket = null;
                        $originalMessageId = $inReplyTo ?: '';

                        if (!empty($originalMessageId)) {
                            // Chercher le ticket correspondant
                            $db->query("SELECT * FROM wbccgroup_ticket WHERE EmailId = :emailId OR EmailId = :bracketedEmailId");
                            $db->bind('emailId', $originalMessageId, null);
                            $db->bind('bracketedEmailId', '<' . $originalMessageId . '>', null);
                            $existingTicket = $db->single();

                            if ($existingTicket) {
                                $updatedThreads++;

                                // Mettre à jour la date du ticket
                                $db->query("UPDATE wbccgroup_ticket SET dateMAJ = :dateMAJ, messageLu = 0 WHERE idTicket = :idTicket");
                                $db->bind('dateMAJ', $date, null);
                                $db->bind('idTicket', $existingTicket->idTicket, null);
                                $db->execute();
                            }
                        }

                        // Rechercher par numéro de ticket dans le sujet si pas de ticket trouvé
                        if (!$existingTicket) {
                            $ticketNumbers = occurencesTicketNumber($subject);
                            if (!empty($ticketNumbers)) {
                                foreach ($ticketNumbers as $ticketNumber) {
                                    $db->query("SELECT * FROM wbccgroup_ticket WHERE numero = :numero");
                                    $db->bind('numero', $ticketNumber, null);
                                    $ticketByNumber = $db->single();

                                    if ($ticketByNumber) {
                                        $existingTicket = $ticketByNumber;

                                        // Si aucun lien In-Reply-To, mais on trouve un ticket associé au numéro dans l'objet
                                        // on doit établir le lien
                                        if (empty($inReplyTo)) {
                                            $inReplyTo = $ticketByNumber->EmailId;

                                            // Chercher le conversationID associé à ce messageID
                                            $db->query("SELECT conversationID FROM wbccgroup_ticket_email_svg 
                                                        WHERE messageID = :messageID OR messageID = :bracketedMessageID
                                                        LIMIT 1");
                                            $db->bind('messageID', trim($inReplyTo, '<>'), null);
                                            $db->bind('bracketedMessageID', '<' . trim($inReplyTo, '<>') . '>', null);
                                            $conversationInfo = $db->single();

                                            if ($conversationInfo && !empty($conversationInfo->conversationID)) {
                                                // Utiliser le conversationID existant
                                                $conversationID = $conversationInfo->conversationID;
                                            } else {
                                                // Si pas de conversationID trouvé, utiliser le messageID du ticket
                                                $conversationID = trim($inReplyTo, '<>');
                                            }
                                        }

                                        $updatedThreads++;

                                        // Mettre à jour la date du ticket
                                        $db->query("UPDATE wbccgroup_ticket SET dateMAJ = :dateMAJ, messageLu = 0 WHERE idTicket = :idTicket");
                                        $db->bind('dateMAJ', $date, null);
                                        $db->bind('idTicket', $ticketByNumber->idTicket, null);
                                        $db->execute();
                                        break;
                                    }
                                }
                            }
                        }

                        // Enregistrer l'email dans la base de données
                        $db->query("INSERT INTO wbccgroup_ticket_email_svg(
                                        expediteur, destinataire, destinatairecc, dateEmail, objetEmail, 
                                        corpsEmail, entrantSortant, nouveauSortant, messageID, 
                                        conversationID, replyTo, idCompanyF
                                    ) VALUES (
                                        :expediteur, :destinataire, :destinatairecc, :dateEmail, :objetEmail, 
                                        :corpsEmail, :entrantSortant, :nouveauSortant, :messageID, 
                                        :conversationID, :replyTo, :idCompanyF
                                    )");

                        $db->bind("expediteur", $from, null);
                        $db->bind("destinataire", $to, null);
                        $db->bind("destinatairecc", $cc, null);
                        $db->bind("dateEmail", $date, null);
                        $db->bind("objetEmail", mb_decode_mimeheader($subject), null);
                        $db->bind("corpsEmail", !empty($htmlBody) ? mb_decode_mimeheader($htmlBody) : $body, null);
                        $db->bind("entrantSortant", ($from == MAIL_PROXINISTRE) ? 2 : 1, null);
                        $db->bind("nouveauSortant", 0, null);
                        $db->bind("messageID", $messageId, null);  // Utiliser le messageID réel
                        $db->bind("conversationID", $conversationID, null);  // Définir le conversationID
                        $db->bind("replyTo", $inReplyTo, null);  // Définir le replyTo
                        $db->bind("idCompanyF", $idCompanyF, null);  // Définir l'ID de la société

                        if ($db->execute()) {
                            $newEmails++;

                            // Si ce n'est pas une réponse à un ticket existant, créer un nouveau ticket
                            if (!$existingTicket && $from != MAIL_PROXINISTRE) {
                                // Générer un numéro de ticket (format T + 6 chiffres)
                                $db->query("SELECT COUNT(*) as count FROM wbccgroup_ticket");
                                $ticketCount = $db->single();
                                $nextTicketNumber = 'T' . str_pad(($ticketCount->count + 1), 6, '0', STR_PAD_LEFT);

                                // Intitulé du ticket
                                $intitule = "E-mail reçu de: $from. <br/> Objet: $subject";

                                // Date actuelle pour les champs de date
                                $currentDate = date('Y-m-d H:i:s');
                                $dateFin = date('Y-m-d H:i:s', strtotime('+24 hours')); // Date fin = date actuelle + 24h

                                // Insertion dans wbccgroup_ticket
                                $db->query("INSERT INTO wbccgroup_ticket(
                                                numeroTicket, numero, intitule, priorite, statut, categorie,
                                                DateReceivedEmail, DateDebut, DateFin, DateCreation,
                                                dateMAJ, EmailId, EmailSender, isAnswered, messageNonLu,
                                                messageLu, idCompanyF
                                            ) VALUES (
                                                '', :numero, :intitule, 0, 0, 0,
                                                :dateReceived, :dateDebut, :dateFin, :dateCreation,
                                                :dateMAJ, :emailId, :emailSender, 0, 0,
                                                0, :idCompanyF
                                            )");

                                $db->bind("numero", $nextTicketNumber, null);
                                $db->bind("intitule", $intitule, null);
                                $db->bind("dateReceived", $date, null);
                                $db->bind("dateDebut", $date, null);
                                $db->bind("dateFin", $dateFin, null);
                                $db->bind("dateCreation", $date, null);
                                $db->bind("dateMAJ", $date, null);
                                $db->bind("emailId", $messageId, null);
                                $db->bind("emailSender", $from, null);
                                $db->bind("idCompanyF", $idCompanyF, null);  // Ajouter l'ID de la société

                                $db->execute();
                            }
                        }
                    }
                }
            }

            // Mettre à jour la date de dernière synchronisation
            $db->query("UPDATE wbccgroup_ticket_param SET lastDate = :lastDate");
            $db->bind("lastDate", $currentDate, null);
            $db->execute();

            // Fermer la connexion IMAP
            imap_close($inbox);

            echo json_encode([
                'status' => 'success',
                'message' => "Synchronisation réussie. $newEmails nouveaux emails, $updatedThreads fils de discussion mis à jour.",
                'newEmails' => $newEmails,
                'updatedThreads' => $updatedThreads,
                'lastSync' => $currentDate
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Erreur lors de la synchronisation: ' . $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
        exit;
        break;


    case 'test':
        echo json_encode([
            'status' => 'success',
            'message' => 'Le fichier email.php est accessible',
            'time' => date('Y-m-d H:i:s')
        ]);
        exit;
        break;
}

function sendMail($expediteur, $destinataire, $objetEmail, $corpsEmail, $destinatairecc, $dateEmail, $piecesJointesEmail, $idExpediteurInterne, $auteur, $contextId,  $existingTicketId = "")
{
    $db = new Database();

    $mail = new PHPMailer(true);
    // $mail->SMTPDebug = 3;
    $mail->isSMTP();
    $mail->Host = IMAP_SERVEUR;
    $mail->SMTPAuth = true;
    $mail->Username = MAIL_PROXINISTRE;
    $mail->Password = PWD_PROXINISTRE;
    $mail->SMTPSecure = 'tls';
    $mail->Port = IMAP_PORT2;
    $mail->setFrom($expediteur);
    $mail->CharSet = 'UTF-8';
    $mail->isHTML(true);

    // Destinataires
    $toAdress = explode(';', $destinataire);
    foreach ($toAdress as $to) {
        if (!empty(trim($to))) {
            $mail->addAddress(trim($to));
        }
    }

    // CCs
    if (!empty($destinatairecc)) {
        $ccAdress = explode(';', $destinatairecc);
        foreach ($ccAdress as $cc) {
            if (!empty(trim($cc))) {
                $mail->addCC(trim($cc));
            }
        }
    }

    // BCC
    $mail->addBCC(MAIL_PROXINISTRE);

    // Message
    $mail->Subject = $objetEmail;
    $mail->Body = $corpsEmail;

    // Variables pour gérer le threading sans modifier la base de données
    $originalMessageID = null;

    // Si nous avons un ticket existant, récupérons son message ID pour le référencer
    if ($existingTicketId && !empty($existingTicketId)) {
        // Rechercher le messageID associé au ticket en utilisant le champ numero
        $db->query("SELECT EmailId FROM wbccgroup_ticket WHERE numero = :numero");
        $db->bind('numero', $existingTicketId, null);
        $ticketInfo = $db->single();

        if ($ticketInfo && !empty($ticketInfo->EmailId)) {
            $originalMessageID = $ticketInfo->EmailId;

            // Ajouter les en-têtes pour le threading
            $mail->addCustomHeader('In-Reply-To', '<' . $originalMessageID . '>');
            $mail->addCustomHeader('References', '<' . $originalMessageID . '>');
        }
    }

    // Envoi
    if ($mail->send()) {
        // On ne génère pas un nouveau messageID aléatoire pour les réponses
        // Si c'est une réponse, on utilise le même messageID que l'original
        $messageID = ($existingTicketId && $originalMessageID) ?
            $originalMessageID : // Utiliser le même messageID pour les réponses
            md5(uniqid(mt_rand(), true)) . '@' . (isset($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : 'wbcc.fr'); // Nouveau messageID pour nouveaux emails

        // Sauvegarde dans wbccgroup_ticket_email_svg
        $db->query("INSERT INTO wbccgroup_ticket_email_svg(
                                    expediteur, destinataire, destinatairecc, dateEmail, objetEmail, 
                                    corpsEmail, piecesJointesEmail, entrantSortant, nouveauSortant, 
                                    idExpediteurInterne, auteur, messageID, idCompanyF
                                ) VALUES (
                                    :expediteur, :destinataire, :destinatairecc, :dateEmail, :objetEmail, 
                                    :corpsEmail, :piecesJointesEmail, :entrantSortant, :nouveauSortant, 
                                    :idExpediteurInterne, :auteur, :messageID, :idCompanyF
                                )");

        $db->bind("expediteur", $expediteur, null);
        $db->bind("destinataire", $destinataire, null);
        $db->bind("destinatairecc", $destinatairecc, null);
        $db->bind("dateEmail", $dateEmail, null);
        $db->bind("objetEmail", $objetEmail, null);
        $db->bind("corpsEmail", $corpsEmail, null);
        $db->bind("piecesJointesEmail", $piecesJointesEmail, null);
        $db->bind("entrantSortant", 2, null);
        $db->bind("nouveauSortant", 1, null);
        $db->bind("idExpediteurInterne", $idExpediteurInterne, null);
        $db->bind("auteur", $auteur, null);
        $db->bind("messageID", $messageID, null);
        $db->bind("idCompanyF", $contextId != null && $contextId != "" ? $contextId : null, null);

        if ($db->execute()) {
            // Date actuelle pour les champs de date
            $currentDate = date('Y-m-d H:i:s');
            $dateFin = date('Y-m-d H:i:s', strtotime('+24 hours')); // Date fin = date actuelle + 24h

            if ($existingTicketId && !empty($existingTicketId)) {
                // S'il s'agit d'une réponse à un ticket existant, mettre à jour ce ticket
                // Utiliser le champ numero pour identifier le ticket
                $db->query("UPDATE wbccgroup_ticket SET 
                                            dateMAJ = :dateMAJ,
                                            messageLu = 1
                                        WHERE numero = :numero");

                $db->bind("dateMAJ", $currentDate, null);
                $db->bind("numero", $existingTicketId, null);

                if ($db->execute()) {
                    return $existingTicketId;
                } else {
                    return 0;
                }

                // if ($db->execute()) {
                //     echo json_encode([
                //         'status' => 'success',
                //         'message' => 'Réponse envoyée avec succès.',
                //         'isReply' => true,
                //         'ticketId' => $existingTicketId
                //     ]);
                // } else {
                //     echo json_encode([
                //         'status' => 'error',
                //         'message' => 'Erreur lors de la mise à jour du ticket existant.'
                //     ]);
                // }
            } else {
                // Créer un nouveau ticket
                // Générer un numéro de ticket (format T + 6 chiffres)
                $db->query("SELECT COUNT(*) as count FROM wbccgroup_ticket");
                $ticketCount = $db->single();
                $nextTicketNumber = 'T' . str_pad(($ticketCount->count + 1), 6, '0', STR_PAD_LEFT);

                // Préparer l'intitulé du ticket
                $intitule = 'E-mail envoyé à: ' . $destinataire . ', <br/> Objet: ' . $objetEmail;

                // Insertion dans wbccgroup_ticket
                $db->query("INSERT INTO wbccgroup_ticket(
                                        numeroTicket, numero, intitule, priorite, statut, categorie,
                                        DateReceivedEmail, DateDebut, DateFin, DateCreation,
                                        dateMAJ, EmailId, EmailSender, isAnswered, messageNonLu,
                                        messageLu, idCompanyF
                                    ) VALUES (
                                        '', :numero, :intitule, 0, 0, 0,
                                        :dateReceived, :dateDebut, :dateFin, :dateCreation,
                                        :dateMAJ, :emailId, :emailSender, 0, 0,
                                        1, :idCompanyF
                                    )");

                $db->bind("numero", $nextTicketNumber, null);
                $db->bind("intitule", $intitule, null);
                $db->bind("dateReceived", $currentDate, null);
                $db->bind("dateDebut", $currentDate, null);
                $db->bind("dateFin", $dateFin, null);
                $db->bind("dateCreation", $currentDate, null);
                $db->bind("dateMAJ", $currentDate, null);
                $db->bind("emailId", $messageID, null);
                $db->bind("emailSender", $destinataire, null);
                $db->bind("idCompanyF", $contextId != null && $contextId != "" ? $contextId : null, null);
                if ($db->execute()) {
                    return $nextTicketNumber;
                } else {
                    return 0;
                }
            }
        } else {
            return 0;
        }
    } else {
        return 0;
    }
}

// Fonctions utilitaires
function traiterMessages($messages, $db, $ImapObj, $ticketObj, $client, $role, $dossier)
{
    $nbTicketCree = 0;
    $oldTicketnumber = '';

    foreach ($messages as $message) {
        if (strstr($message->getMessageId(), '"') || strstr($message->getMessageId(), "'")) {
            continue;
        }

        $message_id = deleteSpecialChar($message->getMessageId());
        $Objet = isset($message->getSubject()[0]) ? decodeObjet($message->getSubject()[0]) : '';
        $Objet = str_replace('_', ' ', $Objet);

        // Vérifier si le ticket existe déjà
        $db->query("SELECT * FROM wbccgroup_ticket WHERE EmailId=\"$message_id\"");
        $response = $db->resultSet();

        $references = $message->getHeader()->references != NULL ? $message->getHeader()->references[0] : false;

        // Déterminer l'adresse email du contact
        if (isset($message->getFrom()[0]->mail)) {
            $contactEmail = $message->getFrom()[0]->mail == MAIL_PROXINISTRE ?
                str_replace("'", "&&slash&&", $message->getTo()[0]->mail) :
                str_replace("'", "&&slash&&", $message->getFrom()[0]->mail);
        } else {
            $contactEmail = "";
        }

        if (strstr($contactEmail, "\\") || strstr($Objet, "- Note Extranet")) {
            continue;
        }

        // Traiter les nouveaux messages
        if (empty($response) && $references == false && strtolower(substr($Objet, 0, 4)) != 'lu :') {
            $nbTicketCree += traiterNouveauMessage($message, $contactEmail, $Objet, $db, $ImapObj, $ticketObj, $oldTicketnumber);
        }
        // Traiter les réponses
        elseif ($references != false) {
            $nbTicketCree += traiterReponse($message, $message_id, $references, $db, $ImapObj, $ticketObj, $client, $role, $dossier, $oldTicketnumber);
        }
    }

    return $nbTicketCree;
}

function traiterNouveauMessage($message, $contactEmail, $Objet, $db, $ImapObj, $ticketObj, &$oldTicketnumber)
{
    // Récupérer le message_id dès le début de la fonction
    $message_id = deleteSpecialChar($message->getMessageId());

    $ticketsNumbers = occurencesTicketNumber($Objet);

    // Vérifier si l'expéditeur est spammé
    $db->query("SELECT * FROM wbccgroup_ticket_contact_spamed WHERE senderEmailAdress=:senderEmailAdress");
    $db->bind('senderEmailAdress', $contactEmail, null);
    $isSpamed = $db->single();

    // Vérifier s'il y a des tickets existants
    $seachTicket = [];
    if (empty($isSpamed) && (!strstr(strtolower($contactEmail), "@wbcc.fr") || $contactEmail == MAIL_PROXINISTRE)) {
        foreach ($ticketsNumbers as $ticketsNumber) {
            $seachTicket = $ticketObj->getTicketBayNumber($ticketsNumber);
            if (!empty($seachTicket)) {
                // Réouverture de ticket existant
                $ticketObj->changeStatusTicketEmail($seachTicket->idTicket, 0, '', '', '', '');
                return 0;
            }
        }
    }

    // Créer un nouveau ticket
    if ((empty($isSpamed) || $isSpamed->etat != 1) && empty($seachTicket) && (!strstr(strtolower($contactEmail), "@wbcc.fr") || $contactEmail == MAIL_PROXINISTRE)) {
        $emailDate = $ImapObj->getParisDate($message);
        $date = new DateTime($emailDate);
        $DateFinLate = $date->add(new DateInterval('P1D'))->format('Y-m-d H:i:s');
        $newTicketNumber = $ticketObj->getNextTicketNumber();

        if ($newTicketNumber != $oldTicketnumber) {
            $oldTicketnumber = $newTicketNumber;

            // Préparer les données du ticket
            $intitule = $message->getFrom()[0]->mail == MAIL_PROXINISTRE ?
                "E-mail envoyé à: $contactEmail, <br/> Objet: $Objet" :
                "E-mail reçu de: $contactEmail. <br/> Objet: $Objet";

            // Supprimer les emojis
            $emojiRegex = '/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{1F700}-\x{1F77F}\x{1F780}-\x{1F7FF}\x{1F800}-\x{1F8FF}\x{1F900}-\x{1F9FF}\x{1FA00}-\x{1FA6F}\x{1FA70}-\x{1FAFF}\x{1F004}-\x{1F0CF}\x{1F170}-\x{1F251}\x{1F004}-\x{1F0CF}\x{1F300}-\x{1F5FF}\x{1F600}-\x{1F64F}\x{1F680}-\x{1F6FF}\x{1F700}-\x{1F77F}\x{1F780}-\x{1F7FF}\x{1F800}-\x{1F8FF}\x{1F900}-\x{1F9FF}\x{1FA00}-\x{1FA6F}\x{1FA70}-\x{1FAFF}\x{1FA70}-\x{1FAFF}\x{1F004}-\x{1F0CF}\x{1F170}-\x{1F251}\x{2B05}\x{2194}\x{25AA}\x{1F004}-\x{1F0CF}]+/u';
            $intitule = preg_replace($emojiRegex, '', $intitule);

            // Rechercher l'opération associée
            $idOpportunityF = '';
            $opportunityList = $ticketObj->getAllOpportunity();
            foreach ($opportunityList as $opportunity) {
                if ($opportunity->name != "" && $opportunity->name != NULL && strstr($Objet, $opportunity->name)) {
                    $idOpportunityF = $opportunity->idOpportunity;
                    break;
                }
            }

            try {
                // Créer le ticket
                $idTicket = $ticketObj->createTicket(
                    '', // numeroTicket
                    $newTicketNumber, // numero
                    $intitule, // intitule
                    '0', // priorite
                    '0', // statut
                    1, // categorie
                    '', // commentaire
                    $emailDate, // DateReceivedEmail
                    $emailDate, // DateDebut
                    $DateFinLate, // DateFin
                    '', // DateReelDebut
                    $emailDate, // DateCreation
                    '', // DateCloture
                    $emailDate, // dateMAJ
                    '', // auteurCreation
                    '', // numeroAuteurCreation
                    '', // auteurCloture
                    '', // idAuteurCloture
                    '', // idTicketF
                    '', // numeroTicketF
                    0, // visibilite
                    $message_id, // EmailId
                    $contactEmail, // EmailSender
                    $idOpportunityF // idOpportunityF
                );

                // Fermer automatiquement les tickets pour les emails sortants
                if ($message->getFrom()[0]->mail == MAIL_PROXINISTRE) {
                    $ticketObj->askCloseTicketEmail($idTicket, 1, '6740', '', date('Y-m-d H:i:s'), 0, 0);
                }

                return 1;
            } catch (\Throwable $th) {
                $oldTicketnumber = '';
                return 0;
            }
        }
    }

    return 0;
}

function traiterReponse($message, $message_id, $references, $db, $ImapObj, $ticketObj, $client, $role, $dossier, &$oldTicketnumber)
{
    // Formater les références
    $references = str_replace([" ", "<"], "", $references);
    $references = substr($references, 0, -1);
    $references = explode(">", $references);
    $nbMessage = count($references);
    $references[] = $message_id;

    // Récupérer le sujet pour une recherche supplémentaire par numéro de ticket
    $sujet = isset($message->getSubject()[0]) ? decodeObjet($message->getSubject()[0]) : '';
    $ticketNumbers = occurencesTicketNumber($sujet);

    // Chercher si une référence correspond à un ticket existant
    $exist = false;

    // D'abord chercher par références
    foreach ($references as $oldreference) {
        $db->query("SELECT * FROM wbccgroup_ticket WHERE EmailId=:EmailId");
        $db->bind('EmailId', $oldreference, null);
        $ticketOrigine = $db->resultSet();

        if (!empty($ticketOrigine)) {
            // Ticket trouvé, ajouter une réponse
            $exist = true;
            $ticketObj->newAnswer($ImapObj->getParisDate($message), $oldreference, $nbMessage);

            // Sauvegarder l'email de réponse dans wbccgroup_ticket_email_svg
            // en le liant au messageID original pour maintenir la conversation
            $db->query("INSERT INTO wbccgroup_ticket_email_svg(
                            expediteur, destinataire, dateEmail, objetEmail, 
                            corpsEmail, piecesJointesEmail, entrantSortant, 
                            messageID, idCompanyF
                        ) VALUES (
                            :expediteur, :destinataire, :dateEmail, :objetEmail, 
                            :corpsEmail, :piecesJointesEmail, :entrantSortant, 
                            :messageID, :idCompanyF
                        )");

            // Déterminer expéditeur et destinataire
            $expediteur = isset($message->getFrom()[0]->mail) ? $message->getFrom()[0]->mail : '';
            $destinataire = isset($message->getTo()[0]->mail) ? $message->getTo()[0]->mail : '';

            $db->bind("expediteur", $expediteur, null);
            $db->bind("destinataire", $destinataire, null);
            $db->bind("dateEmail", $ImapObj->getParisDate($message), null);
            $db->bind("objetEmail", isset($message->getSubject()[0]) ? decodeObjet($message->getSubject()[0]) : '', null);
            $db->bind("corpsEmail", $message->getTextBody() ?: $message->getHTMLBody(), null);
            $db->bind("piecesJointesEmail", '', null);
            $db->bind("entrantSortant", $expediteur == MAIL_PROXINISTRE ? 2 : 1, null);
            $db->bind("messageID", $oldreference, null); // Utiliser le messageID d'origine pour la conversation
            $db->bind("idCompanyF", $ticketOrigine[0]->idCompanyF ?? '', null);

            $db->execute();

            return 0;
        }
    }

    // Si aucun ticket trouvé par référence, chercher par numéro de ticket dans le sujet
    if (!$exist && !empty($ticketNumbers)) {
        foreach ($ticketNumbers as $ticketNumber) {
            $db->query("SELECT * FROM wbccgroup_ticket WHERE numero=:numero");
            $db->bind('numero', $ticketNumber, null);
            $ticketOrigine = $db->resultSet();

            if (!empty($ticketOrigine)) {
                // Ticket trouvé par numéro, ajouter une réponse
                $exist = true;
                $ticketObj->newAnswer($ImapObj->getParisDate($message), $ticketOrigine[0]->EmailId, $nbMessage);

                // Sauvegarder l'email de réponse
                $db->query("INSERT INTO wbccgroup_ticket_email_svg(
                                expediteur, destinataire, dateEmail, objetEmail, 
                                corpsEmail, piecesJointesEmail, entrantSortant, 
                                messageID, idCompanyF
                            ) VALUES (
                                :expediteur, :destinataire, :dateEmail, :objetEmail, 
                                :corpsEmail, :piecesJointesEmail, :entrantSortant, 
                                :messageID, :idCompanyF
                            )");

                $expediteur = isset($message->getFrom()[0]->mail) ? $message->getFrom()[0]->mail : '';
                $destinataire = isset($message->getTo()[0]->mail) ? $message->getTo()[0]->mail : '';

                $db->bind("expediteur", $expediteur, null);
                $db->bind("destinataire", $destinataire, null);
                $db->bind("dateEmail", $ImapObj->getParisDate($message), null);
                $db->bind("objetEmail", isset($message->getSubject()[0]) ? decodeObjet($message->getSubject()[0]) : '', null);
                $db->bind("corpsEmail", $message->getTextBody() ?: $message->getHTMLBody(), null);
                $db->bind("piecesJointesEmail", '', null);
                $db->bind("entrantSortant", $expediteur == MAIL_PROXINISTRE ? 2 : 1, null);
                $db->bind("messageID", $ticketOrigine[0]->EmailId, null); // Utiliser le messageID du ticket original
                $db->bind("idCompanyF", $ticketOrigine[0]->idCompanyF ?? '', null);

                $db->execute();

                return 0;
            }
        }
    }

    // Si aucun ticket trouvé, enregistrer quand même la réponse avec son propre messageID
    if (!$exist) {
        // Sauvegarder cette réponse dans la base de données avec son propre messageID
        $db->query("INSERT INTO wbccgroup_ticket_email_svg(
                        expediteur, destinataire, dateEmail, objetEmail, 
                        corpsEmail, piecesJointesEmail, entrantSortant, 
                        messageID, nouveauSortant
                    ) VALUES (
                        :expediteur, :destinataire, :dateEmail, :objetEmail, 
                        :corpsEmail, :piecesJointesEmail, :entrantSortant, 
                        :messageID, :nouveauSortant
                    )");

        // Déterminer expéditeur et destinataire
        $expediteur = isset($message->getFrom()[0]->mail) ? $message->getFrom()[0]->mail : '';
        $destinataire = isset($message->getTo()[0]->mail) ? $message->getTo()[0]->mail : '';

        $db->bind("expediteur", $expediteur, null);
        $db->bind("destinataire", $destinataire, null);
        $db->bind("dateEmail", $ImapObj->getParisDate($message), null);
        $db->bind("objetEmail", isset($message->getSubject()[0]) ? decodeObjet($message->getSubject()[0]) : '', null);
        $db->bind("corpsEmail", $message->getTextBody() ?: $message->getHTMLBody(), null);
        $db->bind("piecesJointesEmail", '', null);
        $db->bind("entrantSortant", $expediteur == MAIL_PROXINISTRE ? 2 : 1, null);
        $db->bind("messageID", $message_id, null);
        $db->bind("nouveauSortant", 0, null);

        $db->execute();

        // Tenter de trouver l'email original
        foreach ($references as $oldreference) {
            $reference = '<' . $oldreference . ">";
            $orginalmail = $ImapObj->getMessageBiId($client, $reference, $dossier);

            if (!empty($orginalmail)) {
                if (isset($orginalmail->getFrom()[0]->mail)) {
                    $originalContactEmail = $orginalmail->getFrom()[0]->mail == MAIL_PROXINISTRE ?
                        str_replace("'", "&&slash&&", $orginalmail->getTo()[0]->mail) :
                        str_replace("'", "&&slash&&", $orginalmail->getFrom()[0]->mail);
                } else {
                    $originalContactEmail = "";
                }

                $originalObjet = isset($orginalmail->getSubject()[0]) ? decodeObjet($orginalmail->getSubject()[0]) : '';
                $originalObjet = str_replace('_', ' ', $originalObjet);

                return traiterNouveauMessage($orginalmail, $originalContactEmail, $originalObjet, $db, $ImapObj, $ticketObj, $oldTicketnumber);
            }
        }
    }

    return 0;
}

function occurencesTicketNumber($objet)
{
    $ticketNumbers = array();
    $dictionnaitre = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    $objet = strtolower($objet);
    for ($i = 0; $i < strlen($objet); $i++) {
        if (substr($objet, $i, 1) == 't') {
            $possibleTicketNumber = true;
            $ticketNumber = 'T';
            for ($j = $i + 1; $j <= $i + 6; $j++) {
                if (substr($objet, $j, 1) == '' || !in_array(substr($objet, $j, 1), $dictionnaitre)) {
                    $possibleTicketNumber = false;
                    break;
                } elseif (substr($objet, $j, 1) != '') {
                    $ticketNumber .= substr($objet, $j, 1);
                }
            }
            if ($possibleTicketNumber) {
                $ticketNumbers[] = $ticketNumber;
            }
        }
    }
    return $ticketNumbers;
}

function deleteSpecialChar($objet)
{
    // Supprimer les guillemets doubles
    $objet = str_replace(['"'], '', $objet);

    // Supprimer les chevrons pour les Message-ID
    // Cette étape est cruciale pour assurer un format cohérent
    $objet = trim($objet, '<>');

    return $objet;
}
