<?php

/**
 * API Communication — Envoi Mail & WhatsApp Cloud API
 *
 * Actions disponibles (?action=...) :
 *   - send_mail  (JSON ou form : expediteur, nom_boite, destinataires, copies, sujet, corps)
 *   - send_whatsapp_message  (JSON : template_name, telephones, variables, lang)
 *
 * Appelé par le scraper Phase 2 après commit d'un nouvel arrêté (voir scrap/app/services/arrete_notify.py).
 *
 * @file public/json/crm/communication.php
 */

// POST http://localhost/extranet.rymholding.com/public/json/crm/communication.php?action=send_whatsapp_message
// {
//   "template_name": "nouveau_message",
//   "telephones": ["+221770643381","+221774715759"],
//   "variables": ["bonjour sirah yangui bakh"],
//   "lang": "fr"
// }

// POST http://localhost/extranet.rymholding.com/public/json/crm/communication.php?action=send_mail
// form-data:
//   expediteur     => testdev@rymholding.com
//   nom_boite      => Test RYM
//   destinataires[] => mail1@gmail.com
//   copies[]       => copie@gmail.com
//   sujet          => TEST MAIL API
//   corps          => <b>Test complet OK</b>
//   pieces_jointes => (fichier)

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if (isset($_SERVER['REQUEST_METHOD']) && strtoupper((string)$_SERVER['REQUEST_METHOD']) === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Support JSON body + form-data + x-www-form-urlencoded
$rawInput  = file_get_contents('php://input');
$jsonInput = json_decode($rawInput, true);
if (is_array($jsonInput)) {
    $_POST = array_replace_recursive($_POST, $jsonInput);
}

require_once '../../../app/config/config.php';
require_once '../../../app/libraries/SMTP.php';
require_once '../../../app/libraries/PHPMailer.php';
require_once '../../../app/helpers/send_whatsapp.php';
require_once "../../../app/libraries/Role.php";

$action = isset($_GET['action']) ? trim((string)$_GET['action']) : '';


/* ════════════════════════════════════════════════════════════════════════════
 * ACTION : send_mail
 * ════════════════════════════════════════════════════════════════════════════ */
if ($action === 'send_mail') {

    $expediteur = trim((string)($_POST['expediteur'] ?? ''));
    $nom_boite  = trim((string)($_POST['nom_boite']  ?? ''));
    $sujet      = trim((string)($_POST['sujet']      ?? ''));
    $corps      = isset($_POST['corps']) ? (string)$_POST['corps'] : '';

    $destinataires = comm_normalize_email_list($_POST['destinataires'] ?? []);
    $copies        = comm_normalize_email_list($_POST['copies']        ?? []);


    $piecesJointes = [];
    if (isset($_FILES['pieces_jointes'])) {
        $file = $_FILES['pieces_jointes'];
        if (is_array($file['name'])) {
            for ($i = 0; $i < count($file['name']); $i++) {
                if ($file['error'][$i] === 0 && !empty($file['tmp_name'][$i])) {
                    $piecesJointes[] = [$file['tmp_name'][$i], $file['name'][$i]];
                }
            }
        } else {
            if ($file['error'] === 0 && !empty($file['tmp_name'])) {
                $piecesJointes[] = [$file['tmp_name'], $file['name']];
            }
        }
    }

    // Validation
    $errors = [];
    if (!filter_var($expediteur, FILTER_VALIDATE_EMAIL)) $errors[] = 'Champ "expediteur" invalide ou manquant.';
    if ($sujet === '')                                    $errors[] = 'Champ "sujet" manquant.';
    if ($corps === '')                                    $errors[] = 'Champ "corps" manquant.';
    if (empty($destinataires))                           $errors[] = 'Aucun destinataire valide.';

    if (!empty($errors)) {
        comm_json_response(['success' => false, 'message' => 'Données invalides', 'errors' => $errors]);
    }

    // Résolution config SMTP depuis config.php
    $smtpConfig = comm_resolve_smtp_config($expediteur);
    if ($smtpConfig === null) {
        comm_json_response(['success' => false, 'message' => 'Expéditeur non configuré dans config.php']);
    }


    $messageId = Role::sendMail(
        $smtpConfig['serveur'],
        $smtpConfig['port'],
        $smtpConfig['login'],
        $smtpConfig['password'],
        $nom_boite ?: $smtpConfig['nom'],
        $destinataires,   // array
        $copies,          // array
        $sujet,
        $corps,
        $piecesJointes    // [[path, name], ...]
    );

    if ($messageId) {
        comm_json_response([
            'success'           => true,
            'message'           => 'Email envoyé',
            'message_id'        => $messageId,
            'attachments_count' => count($piecesJointes),
        ]);
    } else {
        comm_json_response(['success' => false, 'message' => 'Erreur lors de l\'envoi SMTP']);
    }
}


/* ════════════════════════════════════════════════════════════════════════════
 * ACTION : send_whatsapp_message
 * ════════════════════════════════════════════════════════════════════════════ */
if ($action === 'send_whatsapp_message') {

    $templateName  = trim((string)($_POST['template_name']   ?? ''));
    $lang          = trim((string)($_POST['lang']            ?? 'fr'));
    $phoneNumberId = trim((string)($_POST['phone_number_id'] ?? ''));
    $variables     = comm_normalize_text_list($_POST['variables']  ?? []);
    $telephones    = comm_normalize_phone_list($_POST['telephones'] ?? []);

    if ($lang === '') $lang = 'fr';

    $errors = [];
    if ($templateName === '') $errors[] = 'Champ "template_name" manquant.';
    if (empty($telephones))   $errors[] = 'Aucun numéro valide fourni dans "telephones".';

    if (!empty($errors)) {
        comm_json_response(['success' => false, 'message' => 'Données invalides.', 'errors' => $errors]);
    }

    $results   = [];
    $sentCount = 0;
    $failCount = 0;

    foreach ($telephones as $tel) {

        // Appel dirct au helper send_whatsapp.php
        $result = whatsapp_send_template($templateName, $tel, $variables, $lang, $phoneNumberId);

        $results[] = [
            'telephone'  => $tel,
            'success'    => $result['success'],
            'message_id' => $result['message_id'],
            'http_code'  => $result['http_code'],
            'error'      => $result['success'] ? null : $result['response_raw'],
        ];

        $result['success'] ? $sentCount++ : $failCount++;
    }

    if ($failCount === 0) {
        comm_json_response([
            'success' => true,
            'message' => "WhatsApp envoyé avec succès ({$sentCount}/{$sentCount}).",
            'sent'    => $sentCount,
            'failed'  => $failCount,
            'details' => $results,
        ]);
    }

    if ($sentCount > 0) {
        comm_json_response([
            'success' => true,
            'message' => "Envoi partiel : {$sentCount} réussi(s), {$failCount} échoué(s).",
            'sent'    => $sentCount,
            'failed'  => $failCount,
            'details' => $results,
        ]);
    }

    comm_json_response([
        'success' => false,
        'message' => 'Échec total : aucun message WhatsApp envoyé.',
        'sent'    => $sentCount,
        'failed'  => $failCount,
        'details' => $results,
    ]);
}


comm_json_response([
    'success' => false,
    'message' => 'Action inconnue.',
    'actions' => ['send_mail', 'send_whatsapp_message'],
]);


/* ════════════════════════════════════════════════════════════════════════════
 * RÉPONSE JSON
 * ════════════════════════════════════════════════════════════════════════════ */
function comm_json_response(array $payload, int $httpCode = 200): void
{
    http_response_code($httpCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}


/* ════════════════════════════════════════════════════════════════════════════
 * RÉSOLUTION SMTP — depuis config.php
 * ════════════════════════════════════════════════════════════════════════════ */
function comm_resolve_smtp_config(string $expediteur): ?array
{
    // Boîtes alignées sur app/config/config.php (MAIL_* / PWD_*)
    $boites = [];
    $add = static function (string $email, string $password, string $nom) use (&$boites): void {
        $email = strtolower(trim($email));
        if ($email !== '' && $password !== '') {
            $boites[$email] = [
                'login'    => $email,
                'password' => $password,
                'nom'      => $nom,
            ];
        }
    };
    if (defined('MAIL_HB') && defined('PWD_HB')) {
        $add((string) MAIL_HB, (string) PWD_HB, 'RELATION CLIENT HB');
    }
    if (defined('MAIL_CB') && defined('PWD_CB')) {
        $add((string) MAIL_CB, (string) PWD_CB, 'Cabinet Bruno');
    }
    if (defined('MAIL_EXTRARYM') && defined('PWD_EXTRARYM')) {
        $add((string) MAIL_EXTRARYM, (string) PWD_EXTRARYM, 'EXTRANET RYM HOLDING');
    }
    if (defined('MAIL_RAA') && defined('PWD_RAA')) {
        $add((string) MAIL_RAA, (string) PWD_RAA, "RESEAU D'APPORTEURS D'AFFAIRES RYM HOLDING");
    }
    if (defined('MAIL_EXTRANET_WBCC') && defined('PWD_EXTRANET_WBCC')) {
        $add((string) MAIL_EXTRANET_WBCC, (string) PWD_EXTRANET_WBCC, 'EXTRANET WBCC');
    }

    $expediteurLower = strtolower(trim($expediteur));

    foreach ($boites as $email => $config) {
        if (strtolower(trim((string)$email)) === $expediteurLower) {
            return [
                'serveur'  => defined('EXENGE_SERVEUR') ? EXENGE_SERVEUR : (defined('IMAP_SERVEUR') ? IMAP_SERVEUR : 'ssl0.ovh.net'),
                'port'     => defined('EXCHANGE_PORT2') ? (int)EXCHANGE_PORT2 : 587,
                'login'    => $config['login'],
                'password' => $config['password'],
                'nom'      => $config['nom'],
            ];
        }
    }

    error_log('[Mail] ❌ Expéditeur non trouvé dans config : ' . $expediteur);
    return null;
}


/* ════════════════════════════════════════════════════════════════════════════
 * NORMALISATION
 * ════════════════════════════════════════════════════════════════════════════ */
function comm_input_to_array($input, ?string $splitPattern = null): array
{
    if (is_array($input)) return $input;
    if ($input === null)  return [];

    if (is_string($input)) {
        $input = trim($input);
        if ($input === '') return [];
        $decoded = json_decode($input, true);
        if (is_array($decoded)) return $decoded;
        if ($splitPattern !== null) {
            $parts = preg_split($splitPattern, $input);
            return is_array($parts) ? $parts : [$input];
        }
        return [$input];
    }

    return [(string)$input];
}

function comm_normalize_email_list($input): array
{
    $emails = [];
    foreach (comm_input_to_array($input, '/[;,]+|\r\n|\r|\n/') as $email) {
        $email = strtolower(trim((string)$email));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $emails[] = $email;
        }
    }
    return array_values(array_unique($emails));
}

function comm_normalize_phone_list($input): array
{
    // ✅ Utilise normalize_phone_for_whatsapp() du helper send_whatsapp.php
    $phones = [];
    foreach (comm_input_to_array($input, '/[;,]+|\r\n|\r|\n/') as $tel) {
        $normalized = normalize_phone_for_whatsapp((string)$tel);
        if ($normalized !== '') {
            $phones[] = '+' . $normalized;
        }
    }
    return array_values(array_unique($phones));
}

function comm_normalize_text_list($input): array
{
    $texts = [];
    foreach (comm_input_to_array($input) as $item) {
        if (is_array($item) || is_object($item)) continue;
        $texts[] = trim((string)$item);
    }
    return array_values($texts);
}