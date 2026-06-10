<?php
header('Access-Control-Allow-Origin: *');
require_once "../../../app/config/config.php";
require_once "../../../app/libraries/Database.php";
require_once "../../../app/libraries/Utils.php";
require_once "../../../app/libraries/Model.php";
require_once "../../../vendor/autoload.php";

$db = new Database();

$action = isset($_GET['action']) ? $_GET['action'] : '';

$tableDocument = "wbccgroup_document";
$tableContactDocument = "wbccgroup_contact_document";
$tableCompanyDocument = "wbccgroup_company_document";
$tableGestionDocumentAgenda = "gestion_document_agenda";

function insertCompteRenduDocument(
    Database $db,
    string $tableDocument,
    string $filename,
    string $nowStamp,
    string $nowSql
) {
    $numeroDocument = 'DOC_CR_' . $nowStamp . '_' . substr(md5($filename . $nowSql), 0, 6);

    $db->query("INSERT INTO {$tableDocument} (
                    numeroDocument,
                    nomDocument,
                    urlDocument,
                    createDate,
                    urlDossier
                ) VALUES (
                    :numeroDocument,
                    :nomDocument,
                    :urlDocument,
                    :createDate,
                    'compte_rendus'
                )");

    $db->bind(':numeroDocument', $numeroDocument, null);
    $db->bind(':nomDocument', $filename, null);
    $db->bind(':urlDocument', $filename, null);
    $db->bind(':createDate', $nowSql, null);
    $db->execute();

    $db->query("SELECT idDocument FROM {$tableDocument} WHERE numeroDocument = :numeroDocument");
    $db->bind(':numeroDocument', $numeroDocument, null);
    $doc = $db->single();

    return $doc ? $doc->idDocument : null;
}

function linkAgendaDocument(Database $db, string $tableGestionDocumentAgenda, string $idEvenement, int $idDocument): void
{
    $db->query("INSERT INTO {$tableGestionDocumentAgenda} (idOpportunityDocument, idAgendaF, idDocumentF)
                VALUES (:idOpportunityDocument, :idAgendaF, :idDocumentF)");
    $db->bind('idOpportunityDocument', null, null);
    $db->bind('idAgendaF', $idEvenement, null);
    $db->bind('idDocumentF', $idDocument, null);
    $db->execute();
}

function linkContactDocument(Database $db, string $tableContactDocument, string $idContact, int $idDocument): void
{
    $db->query("INSERT INTO {$tableContactDocument} (idContactF, idDocumentF) 
                VALUES (:idContactF, :idDocumentF)");
    $db->bind('idContactF', $idContact, null);
    $db->bind('idDocumentF', $idDocument, null);
    $db->execute();
}

function linkCompanyDocument(Database $db, string $tableCompanyDocument, string $idCompany, int $idDocument): void
{
    $db->query("INSERT INTO {$tableCompanyDocument} (idCompanyF, idDocumentF) 
                VALUES (:idCompanyF, :idDocumentF)");
    $db->bind('idCompanyF', $idCompany, null);
    $db->bind('idDocumentF', $idDocument, null);
    $db->execute();
}

if ($action === 'saveCompteRenduEvenement') {
    header('Content-Type: application/json; charset=utf-8');

    try {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new Exception('Méthode HTTP invalide, POST requis');
        }

        $rawInput = file_get_contents('php://input');
        $jsonData = json_decode($rawInput, true);

        $data = (is_array($jsonData) && !empty($jsonData)) ? $jsonData : $_POST;

        $texteInterne = $data['texteInterne'] ?? '';
        $texteExterne = $data['texteExterne'] ?? '';
        $idContact = $data['idContact'] ?? '';
        $idCompany = $data['idCompany'] ?? '';
        $idEvenement = $data['idEvenement'] ?? '';

        if (trim($texteInterne) === '' || trim($texteExterne) === '') {
            throw new Exception('Les textes interne et externe sont obligatoires');
        }

        $uploadFolder = "compte_rendus";
        $uploadDir = "../../documents/{$uploadFolder}/";

        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0777, true)) {
                throw new Exception('Impossible de créer le dossier de destination pour les PDF');
            }
        }

        $now = date('YmdHis');

        $fileInterne = "compteRendu_interne_{$now}.pdf";
        $fileExterne = "compteRendu_externe_{$now}.pdf";

        $mpdfInterne = new \Mpdf\Mpdf();
        $mpdfInterne->WriteHTML(
            '<h2>Compte-rendu interne</h2><div style="font-size:12px;">' .
                nl2br(htmlspecialchars($texteInterne, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) .
                '</div>'
        );
        $mpdfInterne->Output($uploadDir . $fileInterne, 'F');
        $mpdfInterne->Output($uploadDir . $fileInterne, 'F');

        $mpdfExterne = new \Mpdf\Mpdf();
        $mpdfExterne->WriteHTML(
            '<h2>Compte-rendu externe</h2><div style="font-size:12px;">' .
                nl2br(htmlspecialchars($texteExterne, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) .
                '</div>'
        );
        $mpdfExterne->Output($uploadDir . $fileExterne, 'F');

        // Enregistrement des documents dans la table document
        $nowSql = date('Y-m-d H:i:s');

        $idDocumentInterne = insertCompteRenduDocument(
            $db,
            $tableDocument,
            $fileInterne,
            'COMPTE_RENDU_INTERNE',
            $now,
            $nowSql
        );

        $idDocumentExterne = insertCompteRenduDocument(
            $db,
            $tableDocument,
            $fileExterne,
            'COMPTE_RENDU_EXTERNE',
            $now,
            $nowSql
        );

        if ($idEvenement && $idDocumentInterne) {
            linkAgendaDocument($db, $tableGestionDocumentAgenda, $idEvenement, $idDocumentInterne);
        }

        if ($idEvenement && $idDocumentExterne) {
            linkAgendaDocument($db, $tableGestionDocumentAgenda, $idEvenement, $idDocumentExterne);
        }

        // Lier aux tables contact/company si présent
        if ($idContact && $idDocumentInterne) {
            linkContactDocument($db, $tableContactDocument, $idContact, $idDocumentInterne);
        }

        if ($idContact && $idDocumentExterne) {
            linkContactDocument($db, $tableContactDocument, $idContact, $idDocumentExterne);
        }

        if ($idCompany && $idDocumentInterne) {
            linkCompanyDocument($db, $tableCompanyDocument, $idCompany, $idDocumentInterne);
        }

        if ($idCompany && $idDocumentExterne) {
            linkCompanyDocument($db, $tableCompanyDocument, $idCompany, $idDocumentExterne);
        }

        echo json_encode([
            'status' => 'success',
            'message' => 'Compte-rendu généré avec succès',
            'data' => [
                'interne' => [
                    'filename' => $fileInterne,
                    'url' => "/documents/{$uploadFolder}/{$fileInterne}",
                    'idDocument' => $idDocumentInterne
                ],
                'externe' => [
                    'filename' => $fileExterne,
                    'url' => "/documents/{$uploadFolder}/{$fileExterne}",
                    'idDocument' => $idDocumentExterne
                ]
            ]

        ]);
    } catch (Exception $e) {
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
}
