<?php

/**
 * saveArretesBatch.php — Endpoint batch de persistance d'arrêtés
 * ================================================================
 * Reçoit un payload contenant une LISTE d'arrêtés et les sauvegarde
 * en lot. Beaucoup plus performant qu'un appel HTTP par arrêté
 * (élimine le round-trip + amortit l'overhead PHP/MySQL).
 *
 * Architecture :
 *   - Réutilise la fonction saveArrete() définie dans saveArrete.php
 *   - Chaque arrêté est traité dans sa PROPRE transaction (isolation)
 *   - Les erreurs sur un arrêté n'affectent pas les autres
 *
 * Méthode : POST
 * Auth    : Bearer SCRAPER_API_KEY
 * Input   : {"arretes": [<payload1>, <payload2>, ...]}
 * Output  : {ok, total, successful, failed, results: [{numeroArrete, ok, ids|error}]}
 */

ob_start();
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    ob_end_clean();
    http_response_code(204);
    exit;
}

define('SAVE_ARRETE_INCLUDED', true);
require_once __DIR__ . '/saveArrete.php';

// ── Auth Bearer (au niveau batch) ───────────────────────────────────────────
$expectedKey = defined('SCRAPER_API_KEY') ? SCRAPER_API_KEY : ($_ENV['SCRAPER_API_KEY'] ?? '');
$authHeader  = $_SERVER['HTTP_AUTHORIZATION']
    ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
    ?? apache_request_headers()['Authorization']
    ?? '';
if (!$expectedKey || !preg_match('/^Bearer\s+(.+)$/', $authHeader, $m) || trim($m[1]) !== $expectedKey) {
    ob_end_clean();
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

// ── Lecture payload batch (avec support gzip) ───────────────────────────────
$rawBody = file_get_contents('php://input');
$contentEncoding = $_SERVER['HTTP_CONTENT_ENCODING'] ?? '';
if (stripos($contentEncoding, 'gzip') !== false && function_exists('gzdecode')) {
    $decoded = gzdecode($rawBody);
    if ($decoded !== false) {
        $rawBody = $decoded;
    }
}
$payload = json_decode($rawBody, true);

if (!is_array($payload) || empty($payload['arretes']) || !is_array($payload['arretes'])) {
    ob_end_clean();
    http_response_code(400);
    echo json_encode([
        'ok'    => false,
        'error' => 'Payload invalide : { "arretes": [...] } requis',
    ]);
    exit;
}

$arretes = $payload['arretes'];
$total   = count($arretes);

if ($total > 100) {
    ob_end_clean();
    http_response_code(400);
    echo json_encode([
        'ok'    => false,
        'error' => 'Batch trop grand : 100 arrêtés maximum par appel',
    ]);
    exit;
}

// ── Traitement séquentiel : chaque arrêté = une transaction indépendante ────
$results    = [];
$successful = 0;
$failed     = 0;
$startTime  = microtime(true);

foreach ($arretes as $idx => $arretePayload) {
    $numero = $arretePayload['arrete']['numeroArrete'] ?? "(idx_$idx)";

    if (!is_array($arretePayload) || empty($arretePayload['arrete']['numeroArrete'])) {
        $results[] = [
            'index'        => $idx,
            'numeroArrete' => $numero,
            'ok'           => false,
            'error'        => 'Payload arrêté invalide : numeroArrete manquant',
        ];
        $failed++;
        continue;
    }

    try {
        $r = saveArrete($arretePayload);
        $results[] = [
            'index'        => $idx,
            'numeroArrete' => $r['numeroArrete'],
            'ok'           => true,
            'was_new'      => $r['was_new'],
            'ids'          => $r['ids'],
            'counts'       => $r['counts'],
        ];
        $successful++;
    } catch (Exception $e) {
        // Log mais on continue avec les autres arrêtés
        error_log('[saveArretesBatch idx=' . $idx . '] ' . $e->getMessage());
        $results[] = [
            'index'        => $idx,
            'numeroArrete' => $numero,
            'ok'           => false,
            'error'        => $e->getMessage(),
        ];
        $failed++;
    }
}

$duration = round((microtime(true) - $startTime) * 1000);

$warnings = ob_get_clean();
if ($warnings !== '' && $warnings !== false) {
    error_log('[saveArretesBatch] Captured PHP output: ' . substr($warnings, 0, 500));
}

echo json_encode([
    'ok'         => $failed === 0,
    'total'      => $total,
    'successful' => $successful,
    'failed'     => $failed,
    'duration_ms' => $duration,
    'results'    => $results,
]);
exit;
