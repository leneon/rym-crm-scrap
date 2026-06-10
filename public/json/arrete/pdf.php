<?php

/**
 * Endpoint pour servir les PDF d'arrêtés stockés localement dans scrap/data/pdf/
 * Usage : /public/json/arrete/pdf.php?idArrete=123
 *         /public/json/arrete/pdf.php?idArrete=123&inline=1  (pour affichage dans iframe)
 */
header('Access-Control-Allow-Origin: *');
require_once "../../../app/config/config.php";
require_once "../../../app/libraries/Database.php";

header('X-Content-Type-Options: nosniff');

$idArrete = isset($_GET['idArrete']) ? intval($_GET['idArrete']) : 0;

if (!$idArrete) {
    http_response_code(400);
    exit('Paramètre idArrete manquant.');
}

$db = new Database();

try {
    $db->query("SELECT pdfPath, urlSource FROM wbccgroup_arrete WHERE idArrete = :id LIMIT 1");
    $db->bind(':id', $idArrete);
    $row = $db->single();
} catch (Exception $e) {
    http_response_code(500);
    exit('Erreur base de données.');
}

if (!$row) {
    http_response_code(404);
    exit('Arrêté non trouvé.');
}

$pdfPath = $row->pdfPath ?? '';

// Lien absolu vers le PDF hébergé sur le CRM (autre domaine / pas de fichier local)
if ($pdfPath && preg_match('#^https?://#i', $pdfPath)) {
    header('Location: ' . $pdfPath);
    exit;
}

if (empty($pdfPath)) {
    // Pas de PDF local : rediriger vers la source externe
    $urlSource = $row->urlSource ?? '';
    if ($urlSource) {
        header('Location: ' . $urlSource);
        exit;
    }
    http_response_code(404);
    exit('Aucun PDF disponible pour cet arrêté.');
}

// Sécuriser le chemin (éviter path traversal)
$normalizedPath = str_replace(['../', '.\\', '../', '..\\'], '', $pdfPath);
$normalizedPath = ltrim($normalizedPath, '/\\');

// Stockage standard CRM : public/documents/crm/arretes/<fichier>
if (stripos($normalizedPath, 'crm/arretes/') === 0) {
    $projectRoot = realpath(APPROOT . DIRECTORY_SEPARATOR . '..');
    $publicDir   = $projectRoot ? realpath($projectRoot . DIRECTORY_SEPARATOR . 'public') : false;
    if ($publicDir) {
        $local = $publicDir . DIRECTORY_SEPARATOR . 'documents' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalizedPath);
        $resolved = realpath($local);
        if ($resolved && strpos($resolved, $publicDir) === 0 && is_readable($resolved)) {
            $realFull = $resolved;
            $fileSize = filesize($realFull);
            $inline = isset($_GET['inline']) && $_GET['inline'] === '1' ? 'inline' : 'attachment';
            $filename = 'arrete_' . $idArrete . '.pdf';
            header('Content-Type: application/pdf');
            header('Content-Disposition: ' . $inline . '; filename="' . $filename . '"');
            header('Content-Length: ' . $fileSize);
            header('Cache-Control: private, max-age=3600');
            header('X-Frame-Options: SAMEORIGIN');
            readfile($realFull);
            exit;
        }
    }
}

$projectRoot = realpath(APPROOT . DIRECTORY_SEPARATOR . '..');
$scrapDir    = realpath($projectRoot . DIRECTORY_SEPARATOR . 'scrap');
$publicDir   = realpath($projectRoot . DIRECTORY_SEPARATOR . 'public');

$candidates = [];
if ($scrapDir) {
    $candidates[] = $scrapDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalizedPath);
}
if ($publicDir) {
    $candidates[] = $publicDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalizedPath);
}
$candidates[] = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalizedPath);

$realFull = false;
$allowedDirs = array_filter([$scrapDir, $publicDir, $projectRoot]);
foreach ($candidates as $candidate) {
    $resolved = realpath($candidate);
    if (!$resolved) continue;
    foreach ($allowedDirs as $allowed) {
        if (strpos($resolved, $allowed) === 0) {
            $realFull = $resolved;
            break 2;
        }
    }
}

if (!$realFull) {
    http_response_code(403);
    exit('Accès refusé.');
}

if (!file_exists($realFull) || !is_readable($realFull)) {
    // Fichier non présent localement : rediriger vers la source
    $urlSource = $row->urlSource ?? '';
    if ($urlSource) {
        header('Location: ' . $urlSource);
        exit;
    }
    http_response_code(404);
    exit('Fichier PDF introuvable sur le serveur.');
}

// Vérifier la signature PDF (magic bytes)
$handle = fopen($realFull, 'rb');
$magic = fread($handle, 5);
fclose($handle);
if ($magic !== '%PDF-') {
    http_response_code(415);
    exit('Le fichier n\'est pas un PDF valide.');
}

$fileSize = filesize($realFull);
$inline = isset($_GET['inline']) && $_GET['inline'] === '1' ? 'inline' : 'attachment';
$filename = 'arrete_' . $idArrete . '.pdf';

header('Content-Type: application/pdf');
header('Content-Disposition: ' . $inline . '; filename="' . $filename . '"');
header('Content-Length: ' . $fileSize);
header('Cache-Control: private, max-age=3600');
header('X-Frame-Options: SAMEORIGIN');

readfile($realFull);
exit;
