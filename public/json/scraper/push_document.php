<?php

/**
 * push_document.php — Endpoint CRM pour réception de PDF depuis le scraper Python
 * =================================================================================
 * Appelé par le scraper FastAPI (serveur distinct) pour stocker un PDF d'arrêté
 * sur le serveur PHP et enregistrer les liaisons dans :
 *   - wbccgroup_document
 *   - wbccgroup_immeuble_document
 *   - wbccgroup_contact_document
 *   - wbccgroup_company_document
 *
 * Sécurité : Bearer token (SCRAPER_API_KEY dans config.php)
 *
 * POST /json/scraper/push_document.php
 * Authorization: Bearer <SCRAPER_API_KEY>
 * Content-Type: multipart/form-data
 *
 * Champs form-data :
 *   - pdf_file       : fichier PDF (requis)
 *   - numero_arrete  : string — clé métier de l'arrêté (requis)
 *   - id_arrete      : int — idArrete dans wbccgroup_arrete (optionnel)
 *   - nom_document   : string — nom lisible (optionnel, défaut = numero_arrete.pdf)
 *   - date_arrete    : string YYYY-MM-DD (optionnel)
 *   - id_immeubles   : JSON array d'int (optionnel) ex: "[12,45]"
 *   - id_contacts    : JSON array d'int (optionnel) ex: "[7]"
 *   - id_companies   : JSON array d'int (optionnel) ex: "[3]"
 *   - auteur         : string (optionnel, défaut = "scraper-v2")
 *
 * Réponse JSON :
 *   { "ok": true, "id_document": 123, "url_web": "documents/crm/arretes/xxx.pdf",
 *     "url_document_db": "crm/arretes/xxx.pdf", "url_pdf_public": "https://.../public/documents/..." }
 *   { "ok": false, "error": "..." }
 */
header('Access-Control-Allow-Origin: *');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

// Preflight CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ── Chargement config ──────────────────────────────────────────────────────
require_once '../../../app/config/config.php';
require_once '../../../app/libraries/ScraperApiAuth.php';
require_once '../../../app/libraries/Database.php';
require_once '../../../app/libraries/Utils.php';
require_once '../../../app/libraries/Model.php';
require_once '../../../app/models/DocumentGroup.php';

// ── Helper JSON ────────────────────────────────────────────────────────────
function jsonError(string $msg, int $code = 400): void
{
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $msg]);
    exit;
}

function jsonOk(array $data): void
{
    http_response_code(200);
    echo json_encode(array_merge(['ok' => true], $data));
    exit;
}

// ── Méthode ────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Méthode non autorisée. Utiliser POST.', 405);
}

// ── Authentification Bearer token (centralisée : ScraperApiAuth.php) ───────
scraper_api_require_bearer();

// ── Validation fichier PDF ─────────────────────────────────────────────────
if (!isset($_FILES['pdf_file']) || $_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK) {
    $uploadErr = $_FILES['pdf_file']['error'] ?? 'aucun fichier';
    jsonError("Fichier PDF manquant ou erreur upload: {$uploadErr}");
}

$file      = $_FILES['pdf_file'];
$tmpPath   = $file['tmp_name'];
$origName  = basename($file['name']);
$mimeType  = mime_content_type($tmpPath);

// Vérifier que c'est bien un PDF
if ($mimeType !== 'application/pdf' && !str_ends_with(strtolower($origName), '.pdf')) {
    jsonError("Seuls les fichiers PDF sont acceptés. Reçu: {$mimeType}");
}

// ── Paramètres métier ──────────────────────────────────────────────────────
$numeroArrete = trim($_POST['numero_arrete'] ?? '');
$idArrete     = isset($_POST['id_arrete']) ? intval($_POST['id_arrete']) : null;
$nomDocument  = trim($_POST['nom_document'] ?? '') ?: ($numeroArrete ?: $origName);
$dateArrete   = trim($_POST['date_arrete'] ?? '') ?: date('Y-m-d');
$auteur       = trim($_POST['auteur'] ?? 'scraper-v2');

if (empty($numeroArrete)) {
    jsonError("Champ 'numero_arrete' requis.");
}

// Parse des tableaux JSON
$idImmeubles = json_decode($_POST['id_immeubles'] ?? '[]', true) ?: [];
$idContacts  = json_decode($_POST['id_contacts']  ?? '[]', true) ?: [];
$idCompanies = json_decode($_POST['id_companies'] ?? '[]', true) ?: [];

// ── Stockage fichier ───────────────────────────────────────────────────────
$uploadFolder  = 'crm/arretes';
$uploadDirAbs  = __DIR__ . '/../../documents/' . $uploadFolder . '/';

if (!is_dir($uploadDirAbs)) {
    if (!mkdir($uploadDirAbs, 0755, true)) {
        jsonError('Impossible de créer le dossier de destination.', 500);
    }
}

// Nom de fichier unique et sécurisé
$safeNumero  = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $numeroArrete);
$uniqueName  = $safeNumero . '_' . uniqid() . '.pdf';
$destPath    = $uploadDirAbs . $uniqueName;
// Chemin logique sous public/documents/ (fichier physique : public/documents/crm/arretes/…)
$urlRelative = 'documents/' . $uploadFolder . '/' . $uniqueName;
// Valeur stockée en wbccgroup_document : crm/arretes/<fichier> (affichage / liens CRM)
$urlDocumentDb = $uploadFolder . '/' . $uniqueName;
// URL absolue pour apps sur un autre serveur (définir CRM_DOCUMENTS_PUBLIC_BASE dans config.php si besoin)
$publicBase = rtrim(URLROOT, '/');
if (defined('CRM_DOCUMENTS_PUBLIC_BASE') && is_string(CRM_DOCUMENTS_PUBLIC_BASE) && CRM_DOCUMENTS_PUBLIC_BASE !== '') {
    $publicBase = rtrim(CRM_DOCUMENTS_PUBLIC_BASE, '/');
}
$urlPdfPublic = $publicBase . '/public/' . $urlRelative;

if (!move_uploaded_file($tmpPath, $destPath)) {
    jsonError('Échec du déplacement du fichier PDF.', 500);
}

// ── Enregistrement DB ──────────────────────────────────────────────────────
$db            = new Database();
$documentGroup = new DocumentGroup();

// Clé idempotente basée sur le numéro d'arrêté
$numeroDoc = 'arrete|' . substr($numeroArrete, 0, 240);

// Chercher document existant
$db->query("SELECT idDocument FROM wbccgroup_document WHERE numeroDocument = :num LIMIT 1");
$db->bind(':num', $numeroDoc);
$existingDoc = $db->single();

if ($existingDoc && isset($existingDoc->idDocument)) {
    // Mise à jour de l'URL si le document existait déjà
    $idDocument = (int) $existingDoc->idDocument;
    $db->query("UPDATE wbccgroup_document SET urlDocument = :url, urlDossier = :dossier WHERE idDocument = :id");
    $db->bind(':url',    $urlDocumentDb);
    $db->bind(':dossier', '');
    $db->bind(':id',     $idDocument);
    $db->execute();
} else {
    // Insertion nouveau document
    $db->query("INSERT INTO wbccgroup_document
        (numeroDocument, nomDocument, urlDocument, createDate, auteur,
         idUtilisateurF, source, urlDossier, etatDocument, publie, isDeleted)
        VALUES
        (:numeroDocument, :nomDocument, :urlDocument, :createDate, :auteur,
         1, 'SCRAPER', :urlDossier, 1, 1, 0)");
    $db->bind(':numeroDocument', $numeroDoc);
    $db->bind(':nomDocument',    $nomDocument);
    $db->bind(':urlDocument',    $urlDocumentDb);
    $db->bind(':createDate',     $dateArrete);
    $db->bind(':auteur',         $auteur);
    $db->bind(':urlDossier',     '');

    if (!$db->execute()) {
        // Supprimer le fichier si DB échoue
        @unlink($destPath);
        jsonError('Erreur insertion wbccgroup_document.', 500);
    }

    $db->query("SELECT idDocument FROM wbccgroup_document WHERE numeroDocument = :num LIMIT 1");
    $db->bind(':num', $numeroDoc);
    $newDoc = $db->single();
    if (!$newDoc || !isset($newDoc->idDocument)) {
        @unlink($destPath);
        jsonError('Document inséré mais introuvable.', 500);
    }
    $idDocument = (int) $newDoc->idDocument;
}

// ── Mettre à jour pdfPath dans wbccgroup_arrete ───────────────────────────
if ($idArrete) {
    // Lien exploitable depuis n'importe quel serveur : URL absolue vers ce CRM
    $db->query("UPDATE wbccgroup_arrete SET pdfPath = :path WHERE idArrete = :id");
    $db->bind(':path', $urlPdfPublic);
    $db->bind(':id',   $idArrete);
    $db->execute();
}

// ── Liaisons immeuble ──────────────────────────────────────────────────────
foreach ($idImmeubles as $idImm) {
    $idImm = intval($idImm);
    if ($idImm <= 0) continue;
    $db->query("SELECT COUNT(*) as cnt FROM wbccgroup_immeuble_document
                WHERE idDocumentF = :doc AND idImmeubleF = :imm");
    $db->bind(':doc', $idDocument);
    $db->bind(':imm', $idImm);
    $r = $db->single();
    if (!$r || $r->cnt == 0) {
        $db->query("INSERT INTO wbccgroup_immeuble_document (idDocumentF, idImmeubleF, dateAjout)
                    VALUES (:doc, :imm, NOW())");
        $db->bind(':doc', $idDocument);
        $db->bind(':imm', $idImm);
        $db->execute();
    }
}

// ── Liaisons contact ───────────────────────────────────────────────────────
foreach ($idContacts as $idCt) {
    $idCt = intval($idCt);
    if ($idCt <= 0) continue;
    $db->query("SELECT COUNT(*) as cnt FROM wbccgroup_contact_document
                WHERE idDocumentF = :doc AND idContactF = :ct");
    $db->bind(':doc', $idDocument);
    $db->bind(':ct',  $idCt);
    $r = $db->single();
    if (!$r || $r->cnt == 0) {
        $db->query("INSERT INTO wbccgroup_contact_document (idDocumentF, idContactF, dateAjout)
                    VALUES (:doc, :ct, NOW())");
        $db->bind(':doc', $idDocument);
        $db->bind(':ct',  $idCt);
        $db->execute();
    }
}

// ── Liaisons company ───────────────────────────────────────────────────────
foreach ($idCompanies as $idCo) {
    $idCo = intval($idCo);
    if ($idCo <= 0) continue;
    $db->query("SELECT COUNT(*) as cnt FROM wbccgroup_company_document
                WHERE idDocumentF = :doc AND idCompanyF = :co");
    $db->bind(':doc', $idDocument);
    $db->bind(':co',  $idCo);
    $r = $db->single();
    if (!$r || $r->cnt == 0) {
        $db->query("INSERT INTO wbccgroup_company_document (idDocumentF, idCompanyF, dateAjout)
                    VALUES (:doc, :co, NOW())");
        $db->bind(':doc', $idDocument);
        $db->bind(':co',  $idCo);
        $db->execute();
    }
}

// ── Réponse succès ─────────────────────────────────────────────────────────
jsonOk([
    'id_document'       => $idDocument,
    'url_file'          => $uniqueName,
    'url_web'           => $urlRelative,
    'url_document_db'   => $urlDocumentDb,
    'url_pdf_public'    => $urlPdfPublic,
    'numero_arrete'     => $numeroArrete,
]);
