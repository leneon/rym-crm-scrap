<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

//error_log("Chemin complet du fichier actuel: " . __FILE__);

// Inclusion des fichiers avec les chemins relatifs
require_once "../../../app/config/config.php";
require_once "../../../app/libraries/Database.php";
require_once "../../../app/libraries/SMTP.php";
require_once "../../../app/libraries/PHPMailer.php";
require_once "../../../app/libraries/Role.php";
require_once "../../../app/libraries/Utils.php";
require_once "../../../app/libraries/Model.php";
require_once "../../../app/models/DocumentGroup.php";

function handleError($errno, $errstr, $errfile, $errline)
{
    $response = [
        "status" => "error",
        "message" => $errstr,
        "file" => $errfile,
        "line" => $errline
    ];
    echo json_encode($response);
    exit;
}

set_error_handler("handleError");

$db = new Database();
$documentGroup = new DocumentGroup();

// Gestion des requêtes POST pour l'upload de fichiers
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Vérifier si l'action est définie
        if (!isset($_POST['action'])) {
            throw new Exception('Action non valide');
        }

        // Vérifier le fichier
        if (!isset($_FILES['file'])) {
            throw new Exception('Aucun fichier reçu');
        }

        $isContactAction = ($_POST['action'] === 'saveFileContact');
        $isImmeubleAction = ($_POST['action'] === 'saveFileImmeuble');
        $isCompanyAction = ($_POST['action'] === 'saveFileCompany' || (!$isContactAction && !$isImmeubleAction));

        // Vérifier les paramètres selon l'action
        if ($isContactAction && !isset($_POST['idContact'])) {
            throw new Exception('ID du contact manquant');
        } elseif ($isImmeubleAction && !isset($_POST['idImmeuble'])) {
            throw new Exception('ID de l\'immeuble manquant');
        } elseif ($isCompanyAction && !isset($_POST['idCompany'])) {
            throw new Exception('ID de la société manquant');
        }

        // Vérifier les informations utilisateur
        if (!isset($_POST['idUser']) || !isset($_POST['fullName'])) {
            throw new Exception('Informations utilisateur manquantes');
        }

        // Traitement du fichier
        $file = $_FILES['file'];
        $name = $file['name'];
        $filepath = $file['tmp_name'];

        $uploadFolder = "crm/pieceJointe";
        $uploadDir = "../../documents/{$uploadFolder}/";

        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0777, true)) {
                throw new Exception('Impossible de créer le dossier de destination');
            }
        }

        $newname = uniqid() . '_' . $name;
        $numeroDocument = 'DOC_' . $_POST['idUser'] . '_' . time();

        if (move_uploaded_file($filepath, $uploadDir . $newname)) {
            $data = [
                'idUtilisateurF' => $_POST['idUser'],
                'numeroDocument' => $numeroDocument,
                'nomDocument' => $name,
                'urlDocument' => $newname,
                'auteur' => $_POST['fullName'],
                'createDate' => date('Y-m-d H:i:s'),
                'source' => 'EXTRA',
                'urlDossier' => $uploadFolder
            ];

            if ($isContactAction) {
                $data['idContact'] = $_POST['idContact'];
                $result = $documentGroup->addDocumentForContact($data);
            } elseif ($isImmeubleAction) {
                $data['idImmeuble'] = $_POST['idImmeuble'];
                $result = $documentGroup->addDocumentForImmeuble($data);
            } else {
                $data['idCompany'] = $_POST['idCompany'];
                $result = $documentGroup->addDocument($data);
            }

            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Document enregistré avec succès',
                    'data' => [
                        'filename' => $newname,
                        'originalName' => $name
                    ]
                ]);
            } else {
                throw new Exception('Erreur lors de l\'enregistrement en base de données');
            }
        } else {
            throw new Exception('Erreur lors du déplacement du fichier');
        }
    } catch (Exception $e) {
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

// SAVE KBIS FILE
if ($_GET['action'] == 'saveKbisFile') {
    if (isset($_FILES["file"])) {
        $name = $_FILES["file"]["name"];
        $filepath = $_FILES["file"]["tmp_name"];
        $size = $_FILES["file"]["size"];

        // Récupérer les paramètres
        $idCompany = $_POST['idCompany'] ?? 0;
        $idUser = $_POST['idUser'] ?? 0;
        $fullName = $_POST['fullName'] ?? 'Utilisateur';

        if (empty($idCompany) || $idCompany == 0) {
            //error_log("Erreur KBIS: ID de la société manquant");
            echo json_encode([
                'status' => 'error',
                'message' => 'ID de la société manquant'
            ]);
            exit;
        }

        // Vérifier si la société existe
        $db->query("SELECT idCompany FROM wbccgroup_company WHERE idCompany = :idCompany");
        $db->bind("idCompany", $idCompany, null);
        $company = $db->single();

        if (!$company) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Société non trouvée dans la base de données'
            ]);
            exit;
        }

        // Générer un nom de fichier unique avec préfixe KBIS
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $fileName = date('YmdHis') . '_KBIS_' . $idCompany . '_' . cleanFileName($name);

        // Déplacer le fichier
        if (move_uploaded_file($filepath, "../documents/crm/pieceJointe/" . $fileName)) {

            // METTRE À JOUR DIRECTEMENT LA TABLE COMPANY AVEC LE NOM DU FICHIER KBIS
            try {
                $db->query("UPDATE wbccgroup_company SET kbs = :kbs WHERE idCompany = :idCompany");
                $db->bind("kbs", $fileName, null);
                $db->bind("idCompany", $idCompany, null);
                $updateResult = $db->execute();


                // VÉRIFICATION DE LA MISE À JOUR
                $db->query("SELECT kbs FROM wbccgroup_company WHERE idCompany = :idCompany");
                $db->bind("idCompany", $idCompany, null);
                $result = $db->single();

                if (!$updateResult || !$result || $result->kbs !== $fileName) {

                    $sql = "UPDATE wbccgroup_company SET kbs = '$fileName' WHERE idCompany = $idCompany";
                    $directResult = $db->execute($sql);
                }
            } catch (Exception $e) {
                //error_log("Exception lors de la mise à jour du champ kbs: " . $e->getMessage());
            }

            // Enregistrer dans la table document (secondaire)
            try {
                $db->query("INSERT INTO wbccgroup_document (idCompany, nomDocument, urlDocument, idUtilisateur, auteur, typeDocument, createDate) 
                  VALUES (:idCompany, :nomDocument, :urlDocument, :idUtilisateur, :auteur, :typeDocument, :createDate)");

                $db->bind("idCompany", $idCompany, null);
                $db->bind("nomDocument", $fileName, null);
                $db->bind("urlDocument", $fileName, null);
                $db->bind("idUtilisateur", $idUser, null);
                $db->bind("auteur", $fullName, null);
                $db->bind("typeDocument", 'KBIS', null);
                $db->bind("createDate", date('Y-m-d H:i:s'), null);

                $insertResult = $db->execute();
            } catch (Exception $e) {
                //error_log("Exception lors de l'insertion dans wbccgroup_document: " . $e->getMessage());
            }

            // Réponse au client
            echo json_encode([
                'status' => 'success',
                'message' => 'Document enregistré avec succès',
                'fileName' => $fileName,
                'data' => [
                    'filename' => $fileName
                ]
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Erreur lors du téléversement du fichier'
            ]);
        }
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Aucun fichier envoyé'
        ]);
    }
}
// Ajoutez cette fonction si elle n'existe pas déjà dans votre fichier
if (!function_exists('cleanFileName')) {
    function cleanFileName($fileName)
    {
        // Supprimer les caractères spéciaux et les accents
        $fileName = preg_replace('/[^a-zA-Z0-9_.-]/', '_', $fileName);
        // Limiter la longueur
        return substr($fileName, -100);
    }
}

// Gestion des requêtes GET
if (isset($_GET['action'])) {
    try {
        switch ($_GET['action']) {
            case 'getDocumentByIDCompany':
                if (!isset($_GET['idCompany'])) {
                    throw new Exception('ID de la société manquant');
                }
                $documents = $documentGroup->getDocumentByCompany($_GET['idCompany']);
                echo json_encode([
                    'status' => 'success',
                    'data' => $documents
                ]);
                break;

            case 'find':
                if (!isset($_GET['id'])) {
                    throw new Exception('ID du document manquant');
                }
                $document = $documentGroup->findById($_GET['id']);
                //error_log("TESTE POUR VOIR DOCUMENTS ", $document);
                echo json_encode([
                    'status' => 'success',
                    'data' => $document
                ]);
                break;

            case 'getDocumentByContactId':
                if (!isset($_GET['idContact'])) {
                    throw new Exception('ID du contact manquant');
                }
                $document = $documentGroup->getDocumentByContactId($_GET['idContact']);
                echo json_encode([
                    'status' => 'success',
                    'data' => $document
                ]);
                break;

            case 'getDocumentByImmeuble':
                if (!isset($_GET['idImmeuble'])) {
                    throw new Exception('ID de l\'immeuble manquant');
                }
                $documents = $documentGroup->getDocumentByImmeuble($_GET['idImmeuble']);
                echo json_encode([
                    'status' => 'success',
                    'data' => $documents
                ]);
                break;

            default:
                throw new Exception('Action non reconnue');
        }
    } catch (Exception $e) {
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

// Si aucune action n'est spécifiée
if (!isset($_GET['action']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode([
        'status' => 'error',
        'message' => 'Aucune action spécifiée'
    ]);
}

