<?php
// ══════════════════════════════════════════════════════════════════════
//  public/json/crm/ai_qualify.php
//  Proxy IA sécurisé — Analyse qualification RYM HOLDING
//  Anthropic prioritaire + OpenAI fallback (API moderne)
// ══════════════════════════════════════════════════════════════════════

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success'=>false,'message'=>'Méthode non autorisée']);
    exit;
}

require_once "../../../app/config/config.php";

// ── Lecture body ──────────────────────────────────────────────────────
$data = json_decode(file_get_contents('php://input'), true) ?? [];

function rq_c(string $v): string {
    return htmlspecialchars(strip_tags(trim($v)), ENT_QUOTES, 'UTF-8');
}

$name   = rq_c($data['name']   ?? '');
$ville  = rq_c($data['ville']  ?? '');
$phone  = rq_c($data['phone']  ?? '');
$email  = rq_c($data['email']  ?? '');
$ape    = rq_c($data['ape']    ?? '');
$cont   = rq_c($data['cont']   ?? '');
$poste  = rq_c($data['poste']  ?? '');
$imm    = rq_c($data['imm']    ?? '');
$siret  = rq_c($data['siret']  ?? '');
$state  = (int)($data['state'] ?? 0);
$statut = $state === 1 ? 'Qualifiée' : 'Non qualifiée';

// ── Prompt ────────────────────────────────────────────────────────────
$prompt = "Tu es un assistant expert en qualification BtoB immobilier copropriété pour RYM Holding.\n\n"
    . "Données CRM :\n"
    . "• Société      : $name\n"
    . "• Ville        : $ville\n"
    . "• Téléphone    : $phone\n"
    . "• Email        : $email\n"
    . "• Code APE     : $ape\n"
    . "• SIRET        : $siret\n"
    . "• Contact      : $cont ($poste)\n"
    . "• Immeuble     : $imm\n"
    . "• Statut actuel: $statut\n\n"
    . "Réponds en 3 blocs clairs :\n"
    . "1. ✅ Points bien renseignés\n"
    . "2. ⚠️ Informations manquantes ou à vérifier\n"
    . "3. 🎯 Recommandation : QUALIFIER / NE PAS QUALIFIER / INCOMPLET + justification courte (2-3 phrases)\n\n"
    . "Si statut Non qualifiée, liste précisément ce qui manque.";

$system = "Tu es un assistant de qualification commerciale BtoB spécialisé en gestion immobilière et copropriété pour RYM Holding. Sois concis et structuré.";

// ─────────────────────────────────────────────────────────────────────
// 1) ANTHROPIC (PRIORITAIRE)
// ─────────────────────────────────────────────────────────────────────
$anthropicKey = '';

if (defined('ANTHROPIC_API_KEY')) {
    $anthropicKey = ANTHROPIC_API_KEY;
} elseif (defined('anthropicKey')) {
    $anthropicKey = anthropicKey;
}

if (!empty($anthropicKey)) {

    $payload = json_encode([
        'model'      => 'claude-3-haiku-20240307',
        'max_tokens' => 800,
        'system'     => $system,
        'messages'   => [
            ['role'=>'user','content'=>$prompt]
        ]
    ]);

    $ch = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'x-api-key: ' . $anthropicKey,
            'anthropic-version: 2023-06-01',
        ],
    ]);

    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code === 200) {
        $r = json_decode($resp, true);
        $txt = $r['content'][0]['text'] ?? '';

        if (!empty($txt)) {
            echo json_encode([
                'success'=>true,
                'result'=>$txt,
                'model'=>'claude'
            ]);
            exit;
        }
    }

    error_log("[ai_qualify] Anthropic error HTTP $code : $resp");
}

// ─────────────────────────────────────────────────────────────────────
// 2) OPENAI (FALLBACK PROPRE)
// ─────────────────────────────────────────────────────────────────────
$openAiKey = '';

if (defined('OPENAI_API_KEY')) {
    $openAiKey = OPENAI_API_KEY;
} elseif (defined('openaiKey')) {
    $openAiKey = openaiKey;
}

if (empty($openAiKey)) {
    echo json_encode([
        'success'=>false,
        'message'=>'Aucune clé IA disponible'
    ]);
    exit;
}

// API MODERNE (responses)
$payload = json_encode([
    'model' => 'gpt-4.1-mini',
    'input' => $system . "\n\n" . $prompt
]);

$ch = curl_init('https://api.openai.com/v1/responses');

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $openAiKey,
    ],
]);

$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);

curl_close($ch);

if ($err) {
    echo json_encode([
        'success'=>false,
        'message'=>'Erreur réseau : ' . $err
    ]);
    exit;
}

if ($code === 429) {
    echo json_encode([
        'success'=>false,
        'message'=>'Quota OpenAI dépassé'
    ]);
    exit;
}

if ($code !== 200) {
    $e = json_decode($resp, true);

    echo json_encode([
        'success'=>false,
        'message'=>$e['error']['message'] ?? "Erreur HTTP $code"
    ]);
    exit;
}

// Parsing réponse moderne
$r = json_decode($resp, true);
$txt = $r['output'][0]['content'][0]['text'] ?? '';

if (empty($txt)) {
    echo json_encode([
        'success'=>false,
        'message'=>'Réponse vide IA'
    ]);
    exit;
}

echo json_encode([
    'success'=>true,
    'result'=>$txt,
    'model'=>'gpt-4.1-mini'
]);

exit;