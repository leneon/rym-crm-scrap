<?php
header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: *');
header('Access-Control-Allow-Methods: *');

use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Reader\Xls;

$rootPath = dirname(dirname(dirname(__DIR__)));

// Configuration
$debugMode = true;
$errors = [];
$errorCount = 0;
$successCount = 0;
$contactsImported = 0;

// Fonctions utilitaires
function debug($message, $data = null)
{
    global $debugMode;
    if ($debugMode) {
        $debugInfo = "DEBUG: " . $message;
        if ($data !== null) {
            $debugInfo .= " - " . json_encode($data, JSON_PRETTY_PRINT);
        }
        // error_log($debugInfo);
    }
}

function logInputData()
{
    global $rootPath;
    $logDir = $rootPath . '/logs/input/';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    $logFile = $logDir . 'input_log_' . date('Ymd_His') . '.txt';
    $logContent = "=== DÉBUT DU LOG D'ENTRÉE ===\n";
    $logContent .= "Date: " . date('Y-m-d H:i:s') . "\n\n";

    // Log des variables globales
    $logContent .= "=== VARIABLES GLOBALES ===\n";
    $globals = [
        '_GET' => $_GET,
        '_POST' => $_POST,
        '_FILES' => $_FILES,
        '_SERVER' => [
            'REQUEST_METHOD' => $_SERVER['REQUEST_METHOD'] ?? '',
            'CONTENT_TYPE' => $_SERVER['CONTENT_TYPE'] ?? '',
            'QUERY_STRING' => $_SERVER['QUERY_STRING'] ?? ''
        ]
    ];

    foreach ($globals as $globalName => $globalData) {
        $logContent .= "$globalName: " . print_r($globalData, true) . "\n\n";
    }

    // Log du fichier uploadé
    if (isset($_FILES['file'])) {
        $logContent .= "=== DÉTAILS DU FICHIER UPLOADÉ ===\n";
        $fileDetails = [
            'Nom original' => $_FILES['file']['name'],
            'Type MIME' => $_FILES['file']['type'],
            'Taille' => $_FILES['file']['size'] . ' octets',
            'Code d\'erreur' => $_FILES['file']['error'],
            'Chemin temporaire' => $_FILES['file']['tmp_name']
        ];

        foreach ($fileDetails as $key => $value) {
            $logContent .= "$key: $value\n";
        }

        // Aperçu du contenu du fichier
        if (is_uploaded_file($_FILES['file']['tmp_name'])) {
            $logContent .= "\n=== APERÇU DU CONTENU DU FICHIER ===\n";

            try {
                // require_once "$rootPath/vendor/autoload.php";
                require_once "$rootPath/public/excelSheet/vendor/autoload.php";
                $fileExtension = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));

                $reader = match ($fileExtension) {
                    'csv' => new Csv(),
                    'xlsx' => new Xlsx(),
                    'xls' => new Xls()
                };

                $reader->setReadDataOnly(true);
                $spreadsheet = $reader->load($_FILES['file']['tmp_name']);
                $worksheet = $spreadsheet->getActiveSheet();

                $rows = $worksheet->toArray();
                $previewRows = array_slice($rows, 0, 10);

                $logContent .= "Nombre total de lignes: " . count($rows) . "\n";
                $logContent .= "Aperçu des 10 premières lignes:\n";
                $logContent .= print_r($previewRows, true) . "\n";
            } catch (Exception $e) {
                $logContent .= "Erreur lors de la lecture du fichier: " . $e->getMessage() . "\n";
            }
        }
    }

    $logContent .= "\n=== FIN DU LOG D'ENTRÉE ===\n";
    file_put_contents($logFile, $logContent);

    return $logFile;
}

function convertExcelDate($excelDate)
{
    if (empty($excelDate) || !is_numeric($excelDate)) {
        return null;
    }

    try {
        $baseDate = new DateTime('1900-01-01');
        $baseDate->modify('+' . ($excelDate - 2) . ' days');
        $convertedDate = $baseDate->format('Y-m-d');

        // debug("Conversion de la date Excel", [
        //     'date_originale' => $excelDate,
        //     'date_convertie' => $convertedDate
        // ]);

        return $convertedDate;
    } catch (Exception $e) {
        // debug("ERREUR: Conversion de la date Excel", [
        //     'date_originale' => $excelDate,
        //     'erreur' => $e->getMessage()
        // ]);
        return null;
    }
}


function findCompanyByNameOrSiret($companyGroupModel, $name, $siret)
{
    // D'abord chercher par nom
    // $company = $companyGroupModel->findByName($name);
    // if ($company) {
    //     debug("Société trouvée par nom", ['name' => $name, 'id' => $company->idCompany]);
    //     return $company;
    // }

    // Ensuite chercher par SIRET
    $company = findItemByColumn('wbccgroup_company', 'numeroSiret', $siret);
    if ($company) {
        // debug("Société trouvée par SIRET", ['siret' => $siret, 'id' => $company->idCompany]);
    }
    return $company;
}

// Création des fonctions manquantes si nécessaire
function createMissingFunctions()
{
    if (!function_exists('createHistoriqueGroup')) {
        function createHistoriqueGroup($action, $userName, $userId, $contactId, $companyId)
        {
            // debug("Appel à la fonction factice createHistoriqueGroup", [
            //     'action' => $action,
            //     'companyId' => $companyId
            // ]);
            return true;
        }
    }
}

function normalizePhoneNumber($phoneNumber)
{
    $phoneNumber = $phoneNumber == "No Prospect" ? "" : $phoneNumber;
    // Supprimer tous les caractères non numériques
    $cleanedNumber = preg_replace('/[^\d]/', '', $phoneNumber);

    // Si le numéro fait exactement 9 chiffres, ajouter un 0 au début
    if (strlen($cleanedNumber) == 9) {
        return '0' . $cleanedNumber;
    }

    // Retourner le numéro tel quel pour tous les autres cas
    return $cleanedNumber;
}

// Gestion du contact/dirigeant
function handleContact($contactData, $companyId, $userName, $userId, $contactTel, $rowData, $companyGroupModel, $contactGroupModel)
{
    global $db2, $contactsImported;
    if ($contactTel != null) {
        $contactTel = normalizePhoneNumber($contactTel);
    }
    try {
        // Vérification préliminaire
        // if (empty($contactData['name']) || empty($companyId)) {
        //     debug("ERREUR: Données de contact insuffisantes", [
        //         'contact_name' => $contactData['name'] ?? 'Non défini',
        //         'company_id' => $companyId ?? 'Non défini',
        //         'company_name' => $rowData['name'] ?? 'Non défini'
        //     ]);
        //     return null;
        // }

        // debug("Début du traitement du dirigeant", [
        //     'nom_dirigeant' => $contactData['name'],
        //     'société' => $rowData['name'],
        //     'tel' => $contactTel,
        //     'company_id' => $companyId
        // ]);

        // if (!$db2->beginTransac()) {
        //     throw new Exception("Impossible de démarrer une transaction pour le dirigeant");
        // }

        // Traitement du nom
        $fullName = trim($contactData['name']);
        $jobTitle = 'Gérant'; // Valeur par défaut

        // Liste des titres de poste courants
        $knownTitles = ['gérant', 'président', 'directeur', 'responsable', 'manager', 'chef', 'assistant', 'associé'];

        // Extraire le titre entre parenthèses
        if (preg_match_all('/\(([^)]+)\)/i', $fullName, $matches)) {
            foreach ($matches[1] as $match) {
                $potentialTitle = trim(strtolower($match));
                // Vérifier si ce texte est un titre connu ou contient un titre connu
                foreach ($knownTitles as $title) {
                    if ($potentialTitle === $title || strpos($potentialTitle, $title) !== false) {
                        $jobTitle = ucfirst($match); // Utiliser ce titre
                        break 2; // Sortir des deux boucles
                    }
                }
            }
        }

        // Supprimer les parenthèses et leur contenu pour le nom
        $fullName = preg_replace('/\([^)]*\)/', ' ', $fullName);
        $fullName = trim(preg_replace('/\s+/', ' ', $fullName));

        $nameParts = explode(' ', $fullName);

        // Format typique français: NOM Prénom
        if (count($nameParts) >= 2) {
            // Si le premier mot est tout en majuscules, c'est probablement le nom de famille
            if (strtoupper($nameParts[0]) === $nameParts[0]) {
                $nom = $nameParts[0];
                $prenom = implode(' ', array_slice($nameParts, 1));
            } else {
                // Sinon on suppose format Prénom Nom
                $prenom = $nameParts[0];
                $nom = implode(' ', array_slice($nameParts, 1));
            }
        } else {
            // Si un seul mot, on le met en nom de famille
            $nom = $fullName;
            $prenom = '';
        }

        // debug("Nom traité", ['nom_complet' => $fullName, 'prenom' => $prenom, 'nom' => $nom]);

        // Vérifier d'abord si cette société a déjà un dirigeant
        $db2->query("SELECT idGerantF FROM wbccgroup_company WHERE idCompany = :companyId");
        $db2->bind(':companyId', $companyId);
        $existingGerant = $db2->single();

        if ($existingGerant && !empty($existingGerant->idGerantF)) {
            // debug("ATTENTION: Cette société a déjà un dirigeant", [
            //     'company_id' => $companyId,
            //     'gerant_id' => $existingGerant->idGerantF
            // ]);

            // Vérifier si ce dirigeant correspond au dirigeant actuel
            $db2->query("SELECT * FROM wbccgroup_contact WHERE idContact = :contactId");
            $db2->bind(':contactId', $existingGerant->idGerantF);
            $gerantInfo = $db2->single();

            if ($gerantInfo) {
                $gerantNom = $gerantInfo->nom ?? '';
                $gerantPrenom = $gerantInfo->prenom ?? '';

                if (strtoupper($gerantNom) === strtoupper($nom) && strtoupper($gerantPrenom) === strtoupper($prenom)) {
                    // debug("Le dirigeant existant est le même, pas de changement nécessaire", [
                    //     'nom' => $nom,
                    //     'prenom' => $prenom
                    // ]);
                    return $existingGerant->idGerantF;
                } else {
                    // debug("Le dirigeant existant est différent du dirigeant à importer", [
                    //     'existing' => "$gerantPrenom $gerantNom",
                    //     'new' => "$prenom $nom"
                    // ]);
                }
            }
        }

        // Recherche d'un contact existant
        $existingContact = null;

        // 1. Recherche par nom/prénom
        // if (!empty($prenom) && !empty($nom)) {
        //     $db2->query("SELECT * FROM wbccgroup_contact WHERE prenom = :prenom AND nom = :nom LIMIT 1");
        //     $db2->bind(':prenom', $prenom);
        //     $db2->bind(':nom', $nom);
        //     $existingContact = $db2->single();

        //     if ($existingContact) {
        //         debug("Contact existant trouvé par nom/prénom", [
        //             'id' => $existingContact->idContact,
        //             'nom' => $nom,
        //             'prenom' => $prenom
        //         ]);
        //     }
        // }

        // 2. Recherche par téléphone si pas trouvé par nom
        if (!$existingContact && !empty($contactTel)) {
            $db2->query("SELECT * FROM wbccgroup_contact WHERE tel = :tel OR telPro = :tel LIMIT 1");
            $db2->bind(':tel', $contactTel);
            $existingContact = $db2->single();

            if ($existingContact) {
                // debug("Contact existant trouvé par téléphone", [
                //     'id' => $existingContact->idContact,
                //     'tel' => $contactTel
                // ]);
            }
        }

        // 3. Recherche par nom complet si pas trouvé autrement
        if (!$existingContact) {
            $db2->query("SELECT * FROM wbccgroup_contact 
                        WHERE CONCAT(prenom, ' ', nom) LIKE :fullname 
                        OR CONCAT(nom, ' ', prenom) LIKE :fullname LIMIT 1");
            $db2->bind(':fullname', '%' . $fullName . '%');
            $existingContact = $db2->single();

            if ($existingContact) {
                // debug("Contact existant trouvé par nom complet", [
                //     'id' => $existingContact->idContact,
                //     'fullname' => $fullName
                // ]);
            }
        }

        // Création ou mise à jour du contact
        $contactId = null;

        if ($existingContact) {
            // Pour contact existant, on ne met à jour que le téléphone
            $contactParamsData = [
                'idContact' => $existingContact->idContact,
                'prenom' => $prenom,
                'nom' => $nom,
                'email' => '', // Email laissé vide comme demandé
                'tel' => $contactTel, // Mise à jour avec le nouveau téléphone
                'jobtitle' => $jobTitle,
                'dateEdition' => date('Y-m-d H:i:s'),
                'auteur' => $userName,
                'idAuteur' => $userId,
                'statut' => 1,
                'adresse' => "",
                "ville" => ""
            ];

            // Si l'email existant n'est pas vide ou temporaire, le conserver
            if (!empty($existingContact->email) && strpos($existingContact->email, 'import-temp.com') === false) {
                $contactParamsData['email'] = $existingContact->email;
            }

            // Si pas de nouveau téléphone mais que le contact a déjà un téléphone, le conserver
            if (empty($contactTel) && !empty($existingContact->tel)) {
                $contactParamsData['tel'] = $existingContact->tel;
            }

            $contactId = $contactGroupModel->saveContact($contactParamsData, 'update');
            // debug("Contact existant mis à jour", ['id' => $contactId]);
        } else {
            // Pour nouveau contact, on crée avec email vide
            $numeroContact = 'CONT' . $userId . time() . rand(100, 999);
            $contactParamsData = [
                'numeroContact' => $numeroContact,
                'dateCreation' => date('Y-m-d H:i:s'),
                'prenom' => $prenom,
                'nom' => $nom,
                'email' => '',
                'tel' => $contactTel,
                'jobtitle' => $jobTitle,
                'dateEdition' => date('Y-m-d H:i:s'),
                'auteur' => $userName,
                'idAuteur' => $userId,
                'statut' => 1,
                'adresse' => "",
                "ville" => ""
            ];
            $contactId = $contactGroupModel->saveContact($contactParamsData, 'insert');
            // debug("Nouveau contact créé", ['id' => $contactId]);
        }

        // Association contact-société
        if ($contactId) {
            // Mise à jour idGerantF dans la table company
            $db2->query("UPDATE wbccgroup_company SET idGerantF = :contactId WHERE idCompany = :companyId");
            $db2->bind(':contactId', $contactId);
            $db2->bind(':companyId', $companyId);
            $updateResult = $db2->execute();
            // debug("idGerantF mis à jour dans wbccgroup_company", [
            //     'contactId' => $contactId,
            //     'companyId' => $companyId,
            //     'resultat' => $updateResult ? 'succès' : 'échec'
            // ]);

            // Vérification de l'existence de l'association
            $associationExists = false;

            try {
                // D'abord essayer avec la méthode du modèle si disponible
                if (method_exists($companyGroupModel, 'checkAssociation')) {
                    $associationExists = $companyGroupModel->checkAssociation($contactId, $companyId);
                    // debug("Vérification de l'association via méthode du modèle", [
                    //     'resultat' => $associationExists ? 'existe' : 'n\'existe pas'
                    // ]);
                } else {
                    // Sinon, vérifier directement dans la base de données
                    $db2->query("SELECT COUNT(*) as count FROM wbccgroup_company_contact 
                                WHERE idContactF = :contactId AND idCompanyF = :companyId");
                    $db2->bind(':contactId', $contactId);
                    $db2->bind(':companyId', $companyId);
                    $result = $db2->single();
                    $associationExists = ($result && $result->count > 0);
                    // debug("Vérification de l'association via requête directe", [
                    //     'resultat' => $associationExists ? 'existe' : 'n\'existe pas'
                    // ]);
                }
            } catch (Exception $e) {
                // debug("Erreur lors de la vérification de l'association", [
                //     'message' => $e->getMessage()
                // ]);
                // Par précaution, on suppose que l'association n'existe pas
                $associationExists = false;
            }

            // Création de l'association si elle n'existe pas
            if (!$associationExists) {
                $associationCreated = false;

                // D'abord essayer avec la méthode du modèle
                if (method_exists($contactGroupModel, 'linkContactToCompany')) {
                    try {
                        $associationCreated = $contactGroupModel->linkContactToCompany($contactId, $companyId);
                        // debug("Tentative de création d'association via méthode du modèle", [
                        //     'resultat' => $associationCreated ? 'succès' : 'échec'
                        // ]);
                    } catch (Exception $e) {
                        // debug("Erreur lors de la création de l'association via modèle", [
                        //     'message' => $e->getMessage()
                        // ]);
                    }
                }

                // Si la méthode du modèle n'existe pas ou a échoué, faire une insertion directe
                if (!$associationCreated) {
                    try {
                        $db2->query("INSERT INTO wbccgroup_company_contact 
                                   (idContactF, idCompanyF, dateAssociation) 
                                   VALUES (:contactId, :companyId, NOW())");
                        $db2->bind(':contactId', $contactId);
                        $db2->bind(':companyId', $companyId);

                        $insertResult = $db2->execute();
                        // debug("Insertion directe dans la table d'association", [
                        //     'resultat' => $insertResult ? 'succès' : 'échec'
                        // ]);

                        if ($insertResult) {
                            $associationCreated = true;
                        }
                    } catch (Exception $e) {
                        // debug("Erreur lors de l'insertion directe dans la table d'association", [
                        //     'message' => $e->getMessage()
                        // ]);
                    }
                }

                if ($associationCreated) {
                    $contactsImported++;
                    // debug("Association contact-société créée avec succès", [
                    //     'contactId' => $contactId,
                    //     'companyId' => $companyId
                    // ]);

                    // Historique si la fonction existe
                    if (function_exists('createHistoriqueGroup')) {
                        $actionLink = "Association du dirigeant " . $prenom . ' ' . $nom .
                            " à la société " . $rowData['name'] . " via importation";
                        createHistoriqueGroup(
                            $actionLink,
                            $userName,
                            $userId,
                            $contactId,
                            $companyId
                        );
                    }
                } else {
                    // debug("ÉCHEC: Impossible de créer l'association contact-société");
                }
            } else {
                // debug("Association contact-société existe déjà", [
                //     'contactId' => $contactId,
                //     'companyId' => $companyId
                // ]);
            }
        } else {
            // debug("ERREUR: Impossible de créer ou mettre à jour le contact");
        }

        // $db2->validTransac();
        return $contactId;
    } catch (Exception $e) {
        // $db2->rollBack();
        // debug("EXCEPTION: Traitement contact", [
        //     'message' => $e->getMessage(),
        //     'trace' => $e->getTraceAsString()
        // ]);
        return null;
    }
}

// Traitement d'une ligne du fichier
function processRow($i, $headers, $rowData, $companyGroupModel, $contactGroupModel, $userId, $userName, $numeroAuteur, &$processedCompanies, $categorieDO = '', $sousCategorieDO = '', $status = '', $campagneIds = '')
{
    global $db2, $errorCount, $errors, $successCount, $contactsImported, $columnMapping;

    // Nettoyer les données
    $originalData = array_combine($headers, $rowData);
    $originalData = array_map(function ($value) {
        return is_null($value) ? '' : (is_string($value) ? trim($value) : $value);
    }, $originalData);

    // debug("Données originales ligne " . ($i + 1), $originalData);

    // Préparation du résultat détaillé
    $result = [
        'line' => $i + 1,
        'success' => false,
        'company_name' => $originalData['Société'] ?? 'Non défini',
        'company_id' => null,
        'contact_id' => null,
        'message' => '',
        'siret' => $originalData['Siret'] ?? 'Non défini'
    ];

    // Transformer les données selon le mapping
    $transformedData = [];
    $commentParts = [];
    $contactData = null;
    $contactTel = null;

    // Vérifier d'abord si un téléphone de contact est présent
    if (isset($originalData['Tel.n°2']) && !empty(trim($originalData['Tel.n°2']))) {
        $contactTel = normalizePhoneNumber(trim($originalData['Tel.n°2']));
        // debug("Téléphone du contact normalisé", ['tel_original' => trim($originalData['Tel.n°2']), 'tel_normalisé' => $contactTel]);
    }
    // Ensuite vérifier si un dirigeant est présent
    if (isset($originalData['Dirigeant(s)']) && !empty(trim($originalData['Dirigeant(s)']))) {
        $contactData = [
            'name' => $originalData['Dirigeant(s)'],
            'role' => 'Gérant'
        ];
        // debug("Contact trouvé avec téléphone", ['nom' => $originalData['Dirigeant(s)'], 'tel' => $contactTel]);
    } elseif (isset($originalData['Dirigeants(s)']) && !empty(trim($originalData['Dirigeants(s)']))) {
        $contactData = [
            'name' => $originalData['Dirigeants(s)'],
            'role' => 'Gérant'
        ];
        // debug("Contact trouvé avec téléphone", ['nom' => $originalData['Dirigeants(s)'], 'tel' => $contactTel]);
    }

    // Traiter les autres colonnes normalement
    foreach ($columnMapping as $csvCol => $config) {
        if (!isset($originalData[$csvCol])) {
            continue;
        }

        $value = htmlspecialchars($originalData[$csvCol]);

        // Traitement spécial selon le type
        if (!empty($config['type'])) {
            if ($config['type'] === 'comment' && !empty($value)) {
                $fieldName = str_replace('commentaire_', '', $config['field']);
                $commentParts[] = ucfirst($fieldName) . ': ' . $value;
            }
        } else {
            //RECUPERER FORME JURIDIQUE
            if ($config['field'] == "statut") {
                $db2->query("SELECT * FROM wbcc_forme_juridique 
                WHERE libelleFormeJuridique = :statut ");
                $db2->bind('statut', $value);
                $res = $db2->single();
                $value = ($res) ? $res->idFormeJuridique : null;
            }
            $transformedData[$config['field']] = $value;
        }
    }

    // Conversion de la date
    if (!empty($transformedData['dateCreationJuridique'])) {
        $convertedDate = convertExcelDate($transformedData['dateCreationJuridique']);
        if ($convertedDate) {
            $transformedData['dateCreationJuridique'] = $convertedDate;
        }
    }

    // Combiner les commentaires
    if (!empty($commentParts)) {
        $transformedData['commentaire'] = (!empty($transformedData['commentaire']) ? $transformedData['commentaire'] . ' | ' : '') .
            implode(' | ', $commentParts);
    }

    // Vérification des champs obligatoires
    $missingRequiredFields = [];

    if (!empty($missingRequiredFields)) {
        $errorCount++;
        $errorMsg = "Données obligatoires manquantes: " . implode(', ', $missingRequiredFields);
        $errors[] = "Ligne " . ($i + 1) . ": " . $errorMsg;
        // debug("ERREUR: Données obligatoires manquantes ligne " . ($i + 1));
        $result['message'] = $errorMsg;
        return $result;
    }

    // debug("Données complètes ligne " . ($i + 1), $transformedData);

    // Traitement de la société
    $companyNameKey = md5($transformedData['name']);
    $companySiretKey = isset($transformedData['numeroSiret']) ? md5($transformedData['numeroSiret']) : "";

    // Vérifier si déjà traitée
    if ((isset($processedCompanies[$companyNameKey]))) {
        $companyId = isset($processedCompanies[$companyNameKey])
            ? $processedCompanies[$companyNameKey]
            : $processedCompanies[$companySiretKey];

        // debug("Société déjà traitée dans ce lot", ['id' => $companyId]);

        // Récupérer la société
        $company = $companyGroupModel->findById($companyId);
        if (!$company) {
            $errorCount++;
            $errorMsg = "Impossible de récupérer la société traitée précédemment";
            $errors[] = "Ligne " . ($i + 1) . ": " . $errorMsg;
            $result['message'] = $errorMsg;
            return $result;
        }

        $result['company_id'] = $companyId;
        $result['message'] = "Société déjà traitée dans ce lot";
    } else {
        // Création/mise à jour de la société
        try {
            // if (!$db2->beginTransac()) {
            //     throw new Exception("Impossible de démarrer une transaction");
            // }

            // Vérifier si existe déjà
            $existingCompany = findCompanyByNameOrSiret(
                $companyGroupModel,
                $transformedData['name'],
                (isset($transformedData['numeroSiret']) ? isset($transformedData['numeroSiret']) : "")
            );

            // Numéro unique
            $numeroCompany = $existingCompany ?
                $existingCompany->numeroCompany :
                'COMP' . $userId . time() . rand(100, 999);

            $saveParams = [
                $numeroCompany,
                $transformedData['name'] ?? '',
                $transformedData['enseigne'] ?? '',
                $transformedData['businessPhone'] ?? '',
                $transformedData['email'] ?? '',
                $transformedData['webaddress'] ?? '',
                $status ?? 'PROSPECT',
                $transformedData['businessLine1'] ?? '',
                '',
                $transformedData['businessPostalCode'] ?? '',
                $transformedData['businessCity'] ?? '',
                $transformedData['businessState'] ?? '',
                $transformedData['region'] ?? '',
                'France',
                $transformedData['numeroRCS'] ?? '',
                $transformedData['villeRCS'] ?? '',
                $transformedData['numeroSiret'] ?? '',
                $transformedData['siccode'] ?? '',
                $userId,
                $userName,
                $transformedData['numEmployees'] ?? '',
                $transformedData['revenue'] ?? '',
                "",
                $userId, // idAuteurLastEdit
                $userName, // auteurLastEdit
                $transformedData['email2'] ?? '',
                $transformedData['industry'] ?? '',
                $transformedData['metier'] ?? '',
                $transformedData['anneeAffaire'] ?? '',
                $transformedData['chiffreAffaire'] ?? '',
                $transformedData['whatsapp'] ?? '',
                $transformedData['skype'] ?? '',
                $transformedData['linkedin'] ?? '',
                $transformedData['facebook'] ?? '',
                $transformedData['instagram'] ?? '',
                $transformedData['dateCreationJuridique'] ?? '',
                $transformedData['franchise'] ?? '',
                $transformedData['integre'] ?? '',
                null, // idFederation
                $transformedData['statut'] ?? '',
                $categorieDO ?? 'Autres Professionnels',  // Utiliser la valeur du formulaire
                $sousCategorieDO ?? '',  // Utiliser la valeur du formulaire
                '',
                $transformedData['description'] ?? '',
                $transformedData['kbs'] ?? '',
                $campagneIds ?? '',
                1
            ];

            // Sauvegarde
            $companyId = call_user_func_array([$companyGroupModel, 'saveCompany'], $saveParams);

            if ($companyId) {
                // Vérification du résultat
                if (is_string($companyId) && !is_numeric($companyId)) {
                    // Message d'erreur
                    $errorCount++;
                    $errors[] = "Ligne " . ($i + 1) . ": " . $companyId;
                    $result['message'] = $companyId;
                    return $result;
                } elseif (!is_numeric($companyId) || $companyId <= 0) {
                    $errorCount++;
                    $errorMsg = "Erreur lors de l'insertion de la société";
                    $errors[] = "Ligne " . ($i + 1) . ": " . $errorMsg;
                    $result['message'] = $errorMsg;
                    return $result;
                }

                // debug("Société sauvegardée", ['id' => $companyId]);
                $result['company_id'] = $companyId;

                // Récupérer la société
                $company = $companyGroupModel->findById($companyId);
                if (!$company) {
                    throw new Exception("Impossible de récupérer la société après l'insertion");
                }

                $narDecision = $companyGroupModel->applyNarDecisionToCompany(
                    $companyId,
                    $transformedData['siccode'] ?? '',
                    $transformedData['name'] ?? '',
                    trim((string)($transformedData['industry'] ?? '') . ' ' . (string)($transformedData['metier'] ?? '')),
                    ''
                );
                if (!empty($narDecision['code_nar'])) {
                    $result['message'] .= ' | ' . $narDecision['code_nar'];
                }

                // Ajouter les statuts si fournis
                if (!empty($status)) {
                    $db2->query("UPDATE wbccgroup_company SET category = :status WHERE idCompany = :companyId");
                    $db2->bind(':status', $status);
                    $db2->bind(':companyId', $companyId);
                    $updateStatusResult = $db2->execute();
                    // debug("Mise à jour du statut pour la société", [
                    //     'company_id' => $companyId,
                    //     'status' => $status,
                    //     'result' => $updateStatusResult ? 'succès' : 'échec'
                    // ]);
                }

                // Ajouter les campagnes si fournies
                // Ajouter les campagnes si fournies
                // if (!empty($campagneIds)) {
                //     $campagneIdArray = explode(';', $campagneIds);
                //     foreach ($campagneIdArray as $campagneId) {
                //         if (!empty($campagneId)) {
                //             try {
                //                 $db2->query("INSERT INTO wbccgroup_company_campagne 
                //            (idCompanyF, idCampagneVocalcomF, statutCampagne) 
                //            VALUES (:companyId, :campagneId, 'Actif')");
                //                 $db2->bind(':companyId', $companyId);
                //                 $db2->bind(':campagneId', $campagneId);
                //                 $insertCampagneResult = $db2->execute();
                //                 // debug("Association campagne-société", [
                //                 //     'company_id' => $companyId,
                //                 //     'campagne_id' => $campagneId,
                //                 //     'result' => $insertCampagneResult ? 'succès' : 'échec'
                //                 // ]);
                //             } catch (Exception $e) {
                //                 // debug("Erreur lors de l'association campagne-société", [
                //                 //     'message' => $e->getMessage(),
                //                 //     'company_id' => $companyId,
                //                 //     'campagne_id' => $campagneId
                //                 // ]);
                //             }
                //         }
                //     }
                // }

                // Historique
                if (function_exists('createHistoriqueGroup')) {
                    $action = $existingCompany ?
                        "Mise à jour de la société via importation: " . $transformedData['name'] :
                        "Création de la société via importation: " . $transformedData['name'];

                    createHistoriqueGroup(
                        $action,
                        $userName,
                        $userId,
                        '',
                        $companyId
                    );
                }
            }

            // Activité pour nouvelles sociétés
            if (!$existingCompany) {
                $start = date("Y-m-d H:i:s");
                $end = date("Y-m-d H:i:s", strtotime($start . " +1 days"));

                // Vérifier si la fonction existe et l'exécuter dans un try/catch
                if (function_exists('createNewActivityGroup')) {
                    try {
                        createNewActivityGroup(
                            null,
                            null,
                            $companyId,
                            $transformedData['name'],
                            $userId,
                            $userName,
                            $numeroAuteur,
                            "En attente de qualification",
                            "Société importée le " . date("d/m/Y H:i"),
                            $start,
                            $end,
                            "Tâche a faire",
                            "False",
                            1,
                            1,
                            null,
                            null,
                            null
                        );
                        // debug("Activité créée avec succès pour la société", ['id' => $companyId]);
                    } catch (Exception $e) {
                        // debug("Erreur lors de la création de l'activité", ['message' => $e->getMessage()]);
                    }
                } else {
                    // debug("La fonction createNewActivityGroup n'existe pas, aucune activité créée");
                }
            }

            // Enregistrer les IDs
            $processedCompanies[$companyNameKey] = $companyId;
            $processedCompanies[$companySiretKey] = $companyId;

            $successCount++;

            $result['success'] = true;
            $result['message'] = $existingCompany ? "Société mise à jour" : "Nouvelle société créée";
        } catch (Exception $e) {
            $errorCount++;
            $errors[] = "Ligne " . ($i + 1) . ": " . $e->getMessage();
            // debug("EXCEPTION: " . $e->getMessage());
            $result['message'] = $e->getMessage();
            return $result;
        }
    }

    // Traitement du dirigeant uniquement s'il a un téléphone
    if ($contactData !== null) {
        // debug("Traitement du dirigeant pour la ligne " . ($i + 1), ['nom' => $contactData['name'], 'tel' => $contactTel]);
        $contactId = handleContact($contactData, $companyId, $userName, $userId, $contactTel, $transformedData, $companyGroupModel, $contactGroupModel);
        if ($contactId) {
            $result['contact_id'] = $contactId;
            $result['message'] .= " avec dirigeant associé";
        } else {
            $result['message'] .= " (échec association dirigeant)";
        }
    } else {
        // debug("Pas de dirigeant avec téléphone trouvé pour la ligne " . ($i + 1));
        $result['message'] .= " (sans dirigeant)";
    }

    $result['success'] = true;
    return $result;
}

function importCompanies($filePath, $fileExtension, $columnMapping, $userId, $userName, $numeroAuteur, $categorieDO = '', $sousCategorieDO = '', $status = '', $campagneIds = '')
{
    global $errorCount, $errors, $successCount, $contactsImported, $rootPath;

    $companyGroupModel = new CompanyGroup();
    $contactGroupModel = new ContactGroup();
    $processedCompanies = [];

    // Tableau pour stocker les résultats détaillés
    $detailedResults = [
        'success' => [],
        'failure' => []
    ];

    try {
        // Chargement de PhpSpreadsheet
        require_once "$rootPath/public/excelSheet/vendor/autoload.php";

        // Sélection du lecteur
        $reader = match ($fileExtension) {
            'csv' => new Csv(),
            'xlsx' => new Xlsx(),
            'xls' => new Xls()
        };

        $reader->setReadDataOnly(true);
        $reader->setLoadAllSheets(true);

        // Chargement du fichier
        $spreadsheet = $reader->load($filePath);
        $worksheets = $spreadsheet->getAllSheets();

        // Récupération des lignes
        $allRows = [];
        foreach ($worksheets as $worksheet) {
            $rows = $worksheet->toArray();
            $allRows = array_merge($allRows, $rows);
        }

        // Filtrage des lignes vides
        $allRows = array_filter($allRows, function ($row) {
            return !empty(array_filter($row, function ($value) {
                return $value !== null && $value !== '';
            }));
        });

        // Réindexation
        $allRows = array_values($allRows);

        // Vérification des données
        if (count($allRows) <= 1) {
            return [
                'success' => false,
                'message' => 'Le fichier ne contient pas de données à importer',
                'rowCount' => count($allRows)
            ];
        }

        // Récupération des en-têtes
        $headers = array_map(function ($header) {
            return is_null($header) ? '' : trim(iconv(mb_detect_encoding($header, mb_detect_order(), true), "UTF-8", $header));
        }, $allRows[0]);

        // Vérification des colonnes requises
        $requiredColumns = array_filter(array_map(
            function ($colName, $config) {
                return (!empty($config['required']) && $config['required'] === true) ? $colName : null;
            },
            array_keys($columnMapping),
            $columnMapping
        ));

        $missingColumns = array_diff($requiredColumns, $headers);
        if (!empty($missingColumns)) {
            return [
                'success' => false,
                'message' => 'Colonnes requises manquantes: ' . implode(', ', $missingColumns),
                'headers_found' => $headers,
                'missing_columns' => $missingColumns
            ];
        }

        // Traitement des lignes
        for ($i = 1; $i < count($allRows); $i++) {
            $rowResult = processRow(
                $i,
                $headers,
                $allRows[$i],
                $companyGroupModel,
                $contactGroupModel,
                $userId,
                $userName,
                $numeroAuteur,
                $processedCompanies,
                $categorieDO,
                $sousCategorieDO,
                $status,
                $campagneIds
            );

            // Classer le résultat
            if ($rowResult['success']) {
                $detailedResults['success'][] = $rowResult;
            } else {
                $detailedResults['failure'][] = $rowResult;
            }
        }

        // Préparation de la réponse
        if ($errorCount == 0) {
            return [
                'success' => true,
                'message' => "Importation réussie. $successCount sociétés et $contactsImported contacts importés.",
                'successCount' => $successCount,
                'contactsCount' => $contactsImported,
                'detailed_results' => $detailedResults
            ];
        } else {
            return [
                'success' => $successCount > 0,
                'message' => $successCount > 0
                    ? "Importation partiellement réussie avec quelques erreurs."
                    : "Des erreurs sont survenues lors de l'importation.",
                'errors_count' => $errorCount,
                'success_count' => "$successCount sociétés et $contactsImported contacts ont été importés avec succès.",
                'errors' => $errors,
                'detailed_results' => $detailedResults
            ];
        }
    } catch (Exception $e) {
        // debug("EXCEPTION CRITIQUE", [
        //     'message' => $e->getMessage(),
        //     'ligne' => $e->getLine(),
        //     'fichier' => $e->getFile()
        // ]);

        return [
            'success' => false,
            'message' => 'Erreur lors du traitement: ' . $e->getMessage(),
            'details' => [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]
        ];
    }
}


// debug("Chargement des fichiers requis");
require_once "$rootPath/app/config/config.php";
require_once "$rootPath/app/libraries/Database.php";
require_once "$rootPath/app/libraries/Utils.php";
require_once "$rootPath/app/libraries/Role.php";
require_once "$rootPath/app/libraries/Model.php";
require_once "$rootPath/app/models/CompanyGroup.php";
require_once "$rootPath/app/models/ContactGroup.php";
require_once "$rootPath/app/models/ImmeubleGroup.php";
require_once "$rootPath/app/helpers/FilterHelper.php";

// Initialisation de la base de données
$db2 = new Database();

// Récupération des données utilisateur
$userId = $_POST['user_id'] ?? '0';
$userName = $_POST['user_name'] ?? 'Système';
$numeroAuteur = $_POST['numero_auteur'] ?? '';

if (!function_exists('crmCompanyJsonResponse')) {
    function crmCompanyJsonResponse($success, $data = null, $message = '')
    {
        echo json_encode([
            'success' => (bool)$success,
            'data' => $data,
            'message' => $message
        ]);
        exit;
    }
}

if (!function_exists('crmCompanyConnectedUserMeta')) {
    function crmCompanyConnectedUserMeta()
    {
        $user = class_exists('Role') && method_exists('Role', 'connectedUser') ? Role::connectedUser() : null;
        return [
            'id' => $user->idUtilisateur ?? ($_POST['idAuteur'] ?? $_GET['idAuteur'] ?? 0),
            'name' => $user->fullName ?? ($_POST['auteur'] ?? $_GET['auteur'] ?? 'Système')
        ];
    }
}

if (!function_exists('crmCompanyBuildAddressText')) {
    function crmCompanyBuildAddressText($adresse, $codePostal = '', $ville = '')
    {
        return trim(implode(', ', array_filter([
            trim((string)$adresse),
            trim((string)$codePostal),
            trim((string)$ville)
        ])), ', ');
    }
}

if (!function_exists('crmCompanyBuildAddressCell')) {
    function crmCompanyBuildAddressCell($adresse, $codePostal = '', $ville = '')
    {
        $fullAddress = crmCompanyBuildAddressText($adresse, $codePostal, $ville);
        if ($fullAddress === '') {
            return '—';
        }

        $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($fullAddress);
        $streetViewUrl = 'https://www.google.com/maps?q=' . rawurlencode($fullAddress) . '&layer=c';

        return '<div class="d-flex flex-column">'
            . '<div>' . htmlspecialchars($fullAddress, ENT_QUOTES, 'UTF-8') . '</div>'
            . '<div class="mt-1">'
            . '<a class="btn btn-sm btn-outline-primary mr-1" target="_blank" rel="noopener" href="' . $mapsUrl . '" title="Google Maps"><i class="fas fa-map-marked-alt"></i></a>'
            . '<a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="' . $streetViewUrl . '" title="Street View"><i class="fas fa-street-view"></i></a>'
            . '</div>'
            . '</div>';
    }
}



if (!function_exists('crmCompanyBindParams')) {
    function crmCompanyBindParams($db, array $params)
    {
        foreach ($params as $key => $val) {
            $db->bind($key, $val, null);
        }
    }
}


if (!function_exists('crmCompanyResolveNarDecision')) {
    function crmCompanyResolveNarDecision(CompanyGroup $companyModel, $nafRaw, $name = '', $industry = '', $metier = '', $overrideCode = '')
    {
        return $companyModel->resolveNarDecision(
            $nafRaw,
            $name,
            trim((string)$industry . ' ' . (string)$metier),
            $overrideCode
        );
    }
}

if (!function_exists('crmCompanyColumnExists')) {
    function crmCompanyColumnExists(string $tableName, string $columnName): bool
    {
        static $cache = [];
        $cacheKey = $tableName . '.' . $columnName;
        if (array_key_exists($cacheKey, $cache)) {
            return $cache[$cacheKey];
        }

        try {
            $db = new Database();
            $db->query("SHOW COLUMNS FROM {$tableName} LIKE :columnName");
            $db->bind(':columnName', $columnName);
            $cache[$cacheKey] = (bool)$db->single();
        } catch (Throwable $e) {
            $cache[$cacheKey] = false;
        }

        return $cache[$cacheKey];
    }
}

if (!function_exists('crmCompanyCurrentUser')) {
    function crmCompanyCurrentUser()
    {
        $sessionUser = (isset($_SESSION) && isset($_SESSION['connectedUser'])) ? $_SESSION['connectedUser'] : null;
        $roleUser = class_exists('Role') && method_exists('Role', 'connectedUser') ? Role::connectedUser() : null;
        return $roleUser ?: $sessionUser;
    }
}

if (!function_exists('crmCompanyUserContext')) {
    function crmCompanyUserContext()
    {
        $user = crmCompanyCurrentUser();
        $idUser = 0;
        $roleValues = [];
        $isDirecteurCommercial = false;

        if ($user) {
            if (isset($user->idUtilisateur) && $user->idUtilisateur !== null && $user->idUtilisateur !== '') {
                $idUser = (int)$user->idUtilisateur;
            }
            if (isset($user->role) && $user->role !== null && $user->role !== '') {
                $roleValues[] = (string)$user->role;
            }
            if (isset($user->idRole) && $user->idRole !== null && $user->idRole !== '') {
                $roleValues[] = (string)$user->idRole;
            }
            $isDirecteurCommercial = isset($user->isDirecteurCommercial) && (string)$user->isDirecteurCommercial === '1';
        }

        $isAdmin = false;
        foreach ($roleValues as $roleValue) {
            if (in_array($roleValue, ['1', '2'], true)) {
                $isAdmin = true;
                break;
            }
        }

        return [
            'idUser' => $idUser,
            'isAdmin' => $isAdmin,
            'isDirecteurCommercial' => $isDirecteurCommercial,
        ];
    }
}

if (!function_exists('crmCompanyCanDelete')) {
    function crmCompanyCanDelete()
    {
        $context = crmCompanyUserContext();
        return $context['isAdmin'] || $context['isDirecteurCommercial'];
    }
}

if (!function_exists('crmCompanyBuildAccessFilter')) {
    function crmCompanyBuildAccessFilter($columnPrefix = '')
    {
        $context = crmCompanyUserContext();
        $prefix = trim((string)$columnPrefix);
        $prefix = $prefix !== '' ? rtrim($prefix, '.') . '.' : '';

        return [
            'sql' => "(COALESCE({$prefix}isPrivate, 0) = 0 OR (COALESCE({$prefix}isPrivate, 0) = 1 AND (:companyAccessIsAdmin = 1 OR :companyAccessIsDirecteurCommercial = 1 OR {$prefix}accessibiliteIds = :companyAccessUserId)))",
            'params' => [
                ':companyAccessIsAdmin' => $context['isAdmin'] ? 1 : 0,
                ':companyAccessIsDirecteurCommercial' => $context['isDirecteurCommercial'] ? 1 : 0,
                ':companyAccessUserId' => $context['idUser'],
            ]
        ];
    }
}

$action = $_GET['action'] ?? '';



if ($action === 'previewNarMapping') {
    try {
        $companyModel = new CompanyGroup();
        $decision = crmCompanyResolveNarDecision(
            $companyModel,
            $_REQUEST['naf'] ?? '',
            $_REQUEST['name'] ?? '',
            $_REQUEST['industry'] ?? '',
            $_REQUEST['metier'] ?? '',
            $_REQUEST['override'] ?? ''
        );
        crmCompanyJsonResponse(true, $decision, 'OK');
    } catch (Exception $e) {
        crmCompanyJsonResponse(false, [], $e->getMessage());
    }
}

if ($action === 'rebuildNarBatch') {
    try {
        $companyModel = new CompanyGroup();
        $limit = (int)($_REQUEST['limit'] ?? 0);
        $result = $companyModel->rebuildNarForAllCompanies($limit);
        crmCompanyJsonResponse(true, $result, 'Recalcul NAR terminé');
    } catch (Exception $e) {
        crmCompanyJsonResponse(false, [], $e->getMessage());
    }
}

if ($action === 'syncNarOnListOpen') {
    try {
        $companyModel = new CompanyGroup();
        $limit = (int)($_REQUEST['limit'] ?? 200);
        $result = $companyModel->rebuildNarForPendingCompanies($limit);
        crmCompanyJsonResponse(true, $result, 'Synchronisation NAR liste effectuée');
    } catch (Exception $e) {
        crmCompanyJsonResponse(false, [], $e->getMessage());
    }
}

if ($action === 'getCompanyFilterOptions') {
    try {
        $db = new Database();
        $access = crmCompanyBuildAccessFilter();

        $statuts = [];
        $db->query("\n            SELECT DISTINCT TRIM(category) AS value\n            FROM wbccgroup_company\n            WHERE " . $access['sql'] . "\n              AND category IS NOT NULL\n              AND TRIM(category) <> ''\n            ORDER BY value ASC\n            LIMIT 150\n        ");
        crmCompanyBindParams($db, $access['params']);
        $rows = $db->resultSet();
        foreach ($rows as $row) {
            $value = trim((string)($row->value ?? ''));
            if ($value !== '') {
                $statuts[$value] = $value;
            }
        }

        $industries = [];
        $db->query("\n            SELECT DISTINCT TRIM(industry) AS value\n            FROM wbccgroup_company\n            WHERE " . $access['sql'] . "\n              AND industry IS NOT NULL\n              AND TRIM(industry) <> ''\n            ORDER BY value ASC\n            LIMIT 200\n        ");
        crmCompanyBindParams($db, $access['params']);
        $rows = $db->resultSet();
        foreach ($rows as $row) {
            $value = trim((string)($row->value ?? ''));
            if ($value !== '') {
                $industries[$value] = $value;
            }
        }

        $nars = [];
        try {
            $companyModel = new CompanyGroup();
            if (method_exists($companyModel, 'getNarReferentiel')) {
                $narRows = $companyModel->getNarReferentiel();
                foreach ($narRows as $narRow) {
                    $narCode = trim((string)($narRow->code_nar ?? ''));
                    if ($narCode !== '') {
                        $narLabel = trim((string)($narRow->libelle_nar ?? ''));
                        $nars[$narCode] = $narCode . ($narLabel ? ' (' . $narLabel . ')' : '');
                    }
                }
            }
        } catch (Exception $narException) {
        }

        if (empty($nars) && crmCompanyColumnExists('wbccgroup_company', 'code_nar')) {
            $db->query("\n                SELECT DISTINCT TRIM(code_nar) AS value\n                FROM wbccgroup_company\n                WHERE code_nar IS NOT NULL\n                  AND TRIM(code_nar) <> ''\n                ORDER BY value ASC\n            ");
            $rows = $db->resultSet();
            foreach ($rows as $row) {
                $value = trim((string)($row->value ?? ''));
                if ($value !== '') {
                    $nars[$value] = $value;
                }
            }
        }

        crmCompanyJsonResponse(true, [
            'statuts' => array_values($statuts),
            'industries' => array_values($industries),
            'nars' => array_values($nars),
        ], 'OK');
    } catch (Exception $e) {
        crmCompanyJsonResponse(false, [
            'statuts' => [],
            'industries' => [],
            'nars' => [],
        ], $e->getMessage());
    }
}

if ($action === 'getCompanyAutocomplete') {
    try {
        $db = new Database();
        $field = trim((string)($_GET['field'] ?? ''));
        $term = trim((string)($_GET['term'] ?? ''));
        $limit = intval($_GET['limit'] ?? 12);
        $limit = ($limit <= 0) ? 12 : min($limit, 20);

        $allowedFields = [
            'ville' => 'businessCity',
            'codePostal' => 'businessPostalCode'
        ];

        if (!isset($allowedFields[$field]) || $term === '') {
            crmCompanyJsonResponse(true, [], 'OK');
        }

        $column = $allowedFields[$field];
        $access = crmCompanyBuildAccessFilter();
        $whereParts = [
            $access['sql'],
            "{$column} IS NOT NULL",
            "TRIM({$column}) <> ''",
            "{$column} LIKE :companyAutocompleteTerm"
        ];
        $params = array_merge($access['params'], [
            ':companyAutocompleteTerm' => $term . '%'
        ]);

        $relatedCodePostal = trim((string)($_GET['codePostal'] ?? ''));
        $relatedVille = trim((string)($_GET['ville'] ?? ''));

        if ($field === 'ville' && $relatedCodePostal !== '') {
            $whereParts[] = "businessPostalCode LIKE :companyAutocompleteCodePostal";
            $params[':companyAutocompleteCodePostal'] = $relatedCodePostal . '%';
        }

        if ($field === 'codePostal' && $relatedVille !== '') {
            $whereParts[] = "businessCity LIKE :companyAutocompleteVille";
            $params[':companyAutocompleteVille'] = $relatedVille . '%';
        }

        $sql = "\n            SELECT DISTINCT {$column} AS value\n            FROM wbccgroup_company\n            WHERE " . implode(' AND ', $whereParts) . "\n            ORDER BY {$column} ASC\n            LIMIT {$limit}\n        ";

        $db->query($sql);
        crmCompanyBindParams($db, $params);
        $rows = $db->resultSet();

        $items = [];
        foreach ($rows as $row) {
            $value = trim((string)($row->value ?? ''));
            if ($value !== '') {
                $items[] = $value;
            }
        }

        crmCompanyJsonResponse(true, $items, 'OK');
    } catch (Exception $e) {
        crmCompanyJsonResponse(false, [], $e->getMessage());
    }
}

if ($action === 'searchContactsForLinking') {
    try {
        $search = trim($_GET['search'] ?? '');
        $idCompany = (int)($_GET['idCompany'] ?? 0);
        $companyModel = new CompanyGroup();
        $contacts = $companyModel->searchContactsForLinking($search, $idCompany ?: null, 20);
        crmCompanyJsonResponse(true, $contacts, 'OK');
    } catch (Exception $e) {
        crmCompanyJsonResponse(false, [], $e->getMessage());
    }
}

if ($action === 'linkContactToCompany') {
    try {
        $idContact = (int)($_POST['idContact'] ?? $_GET['idContact'] ?? 0);
        $idCompany = (int)($_POST['idCompany'] ?? $_GET['idCompany'] ?? 0);
        if ($idContact <= 0 || $idCompany <= 0) {
            crmCompanyJsonResponse(false, null, 'Identifiants manquants.');
        }

        $companyModel = new CompanyGroup();
        $contactModel = new ContactGroup();
        $contact = $contactModel->findById($idContact);
        $company = $companyModel->findById($idCompany);
        if (!$contact || !$company) {
            crmCompanyJsonResponse(false, null, 'Contact ou société introuvable.');
        }

        $saved = $companyModel->createAssociation($idContact, $idCompany);
        if (!$saved) {
            crmCompanyJsonResponse(false, null, 'Association impossible.');
        }

        $user = crmCompanyConnectedUserMeta();
        createHistoriqueGroup(
            'Association du contact ' . trim(($contact->prenom ?? '') . ' ' . ($contact->nom ?? '')) . ' à la société ' . ($company->name ?? ''),
            $user['name'],
            $user['id'],
            $idContact,
            $idCompany
        );

        crmCompanyJsonResponse(true, null, 'Contact associé avec succès.');
    } catch (Exception $e) {
        crmCompanyJsonResponse(false, null, $e->getMessage());
    }
}

if ($action === 'unlinkContactToCompany') {
    try {
        $idContact = (int)($_POST['idContact'] ?? $_GET['idContact'] ?? 0);
        $idCompany = (int)($_POST['idCompany'] ?? $_GET['idCompany'] ?? 0);
        if ($idContact <= 0 || $idCompany <= 0) {
            crmCompanyJsonResponse(false, null, 'Identifiants manquants.');
        }

        $contactModel = new ContactGroup();
        $companyModel = new CompanyGroup();
        $contact = $contactModel->findById($idContact);
        $company = $companyModel->findById($idCompany);

        $removed = $contactModel->removeAssociation($idContact, $idCompany);
        if (!$removed) {
            crmCompanyJsonResponse(false, null, 'Dissociation impossible.');
        }

        $user = crmCompanyConnectedUserMeta();
        $contactLabel = $contact ? trim(($contact->prenom ?? '') . ' ' . ($contact->nom ?? '')) : ('#' . $idContact);
        $companyLabel = $company->name ?? ('#' . $idCompany);
        createHistoriqueGroup(
            'Dissociation du contact ' . $contactLabel . ' et de la société ' . $companyLabel,
            $user['name'],
            $user['id'],
            $idContact,
            $idCompany
        );

        crmCompanyJsonResponse(true, null, 'Contact dissocié avec succès.');
    } catch (Exception $e) {
        crmCompanyJsonResponse(false, null, $e->getMessage());
    }
}

// debug("Utilisateur", [
//     'id' => $userId,
//     'name' => $userName,
//     'numero' => $numeroAuteur
// ]);

// Vérification des fonctions requises
// debug("Vérification des fonctions requises");
$functionsMissing = false;

if (!function_exists('createHistoriqueGroup')) {
    // debug("ATTENTION: Fonction 'createHistoriqueGroup' manquante");
    $functionsMissing = true;
}

// Création des fonctions manquantes si nécessaire
if ($functionsMissing) {
    createMissingFunctions();
}

// Pour ajouter de nouvelles colonnes, il suffit de les ajouter ici
$columnMapping = [
    'Société' => ['field' => 'name', 'required' => false],
    'Email' => ['field' => 'email', 'required' => false],
    'Site Internet' => ['field' => 'webaddress', 'required' => false],
    'Dirigeant(s)' => ['field' => 'dg_nom', 'required' => false, 'type' => 'dirigeant'],
    'Date de création' => ['field' => 'dateCreationJuridique', 'required' => false],
    'Statut Juridique' => ['field' => 'statut', 'required' => false],
    'Activité' => ['field' => 'industry', 'required' => false],
    'Adresse' => ['field' => 'businessLine1', 'required' => false],
    'C.P.' => ['field' => 'businessPostalCode', 'required' => false],
    'Ville' => ['field' => 'businessCity', 'required' => false],
    'Tél. n°1' => ['field' => 'businessPhone', 'required' => false],
    'Tél. n°2' => ['field' => 'contact_tel', 'required' => false, 'type' => 'contact_tel'],
    'Fax' => ['field' => 'faxPhone', 'required' => false],
    'Mobile' => ['field' => 'tel', 'required' => false],
    'Siret' => ['field' => 'numeroSiret', 'required' => false],
    'Code Naf' => ['field' => 'siccode', 'required' => false],
    'Effectifs' => ['field' => 'numEmployees', 'required' => false]
];

// Fonction pour prévisualiser un fichier CSV/Excel
function previewFile($filePath, $fileExtension)
{
    global $rootPath;

    try {
        // Chargement de PhpSpreadsheet
        require_once "$rootPath/public/excelSheet/vendor/autoload.php";

        // Sélection du lecteur
        $reader = match ($fileExtension) {
            'csv' => new \PhpOffice\PhpSpreadsheet\Reader\Csv(),
            'xlsx' => new \PhpOffice\PhpSpreadsheet\Reader\Xlsx(),
            'xls' => new \PhpOffice\PhpSpreadsheet\Reader\Xls()
        };

        $reader->setReadDataOnly(true);

        // Chargement du fichier
        $spreadsheet = $reader->load($filePath);
        $worksheet = $spreadsheet->getActiveSheet();

        // foreach ($worksheet->getRowIterator() as $row) {
        //     foreach ($row->getCellIterator() as $cell) {
        //         $value = $cell->getValue();  // Utilisez getValue pour récupérer la valeur brute
        //         // Nettoyer les caractères de contrôle indésirables
        //         $value = preg_replace('/[\x00-\x1F\x7F]/', '', $value);  // Supprime les caractères de contrôle
        //         $cell->setValue($value);  // Réaffecte la valeur nettoyée à la cellule
        //     }
        // }


        // Récupération des données (limité à 20 lignes pour la prévisualisation)
        $rows = $worksheet->toArray();
        $totalRows = count($rows);

        // Filtrer les lignes vides
        $rows = array_filter($rows, function ($row) {
            return !empty(array_filter($row, function ($cell) {
                return $cell !== null && $cell !== '';
            }));
        });

        // Réindexer le tableau
        $rows = array_values($rows);

        // Vérifier si des données existent
        if (count($rows) <= 1) {
            return [
                'success' => false,
                'message' => 'Le fichier ne contient pas de données à prévisualiser'
            ];
        }

        // Récupérer les en-têtes (première ligne)
        $headers = array_map(function ($header) {
            return is_null($header) ? '' : trim($header);
        }, $rows[0]);

        // Récupérer les données (limité à 20 lignes maximum pour la prévisualisation)
        $previewLimit = 20;
        $dataRows = array_slice($rows, 1, $previewLimit);

        return [
            'success' => true,
            'headers' => $headers,
            'data' => $dataRows,
            'total_rows' => $totalRows - 1, // Exclure la ligne d'en-têtes
            'preview_rows' => count($dataRows)
        ];
    } catch (Exception $e) {
        // debug("EXCEPTION LORS DE LA PRÉVISUALISATION", [
        //     'message' => $e->getMessage(),
        //     'ligne' => $e->getLine(),
        //     'fichier' => $e->getFile()
        // ]);

        return [
            'success' => false,
            'message' => 'Erreur lors de la prévisualisation: ' . $e->getMessage()
        ];
    }
}


// Point d'entrée - controllers
if (isset($_GET['action']) && $_GET['action'] == "importCompany") {
    $inputLogFile = logInputData();

    // Vérification de l'upload
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de l\'upload du fichier',
            'details' => $_FILES['file']['error'] ?? 'Aucun fichier'
        ]);
        exit;
    }

    // Validation du type de fichier
    $allowedExtensions = ['xlsx', 'xls', 'csv'];
    $fileExtension = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));

    if (!in_array($fileExtension, $allowedExtensions)) {
        echo json_encode([
            'success' => false,
            'message' => 'Type de fichier non autorisé. Utilisez .xlsx, .xls ou .csv',
            'extension' => $fileExtension
        ]);
        exit;
    }

    // debug("Fichier valide téléchargé", [
    //     'nom' => $_FILES['file']['name'],
    //     'taille' => $_FILES['file']['size'],
    //     'type' => $fileExtension
    // ]);


    // Récupération des paramètres supplémentaires
    $categorieDO = $_POST['categorieDO'] ?? '';
    $sousCategorieDO = $_POST['sousCategorieDO'] ?? '';
    $status = $_POST['status'] ?? '';
    $campagne = $_POST['campagne'] ?? ''; // pas directement utilisé, mais bon à avoir
    $campagneIds = $_POST['campagneIds'] ?? '';

    // debug("Paramètres supplémentaires reçus", [
    //     'categorieDO' => $categorieDO,
    //     'sousCategorieDO' => $sousCategorieDO,
    //     'status' => $status,
    //     'campagne' => $campagne,
    //     'campagneIds' => $campagneIds
    // ]);

    // Traitement de l'importation
    $result = importCompanies(
        $_FILES['file']['tmp_name'],
        $fileExtension,
        $columnMapping,
        $userId,
        $userName,
        $numeroAuteur,
        $categorieDO,
        $sousCategorieDO,
        $status,
        $campagneIds
    );

    if (is_array($result)) {
        $result['input_log_file'] = $inputLogFile;
    }

    // Envoi de la réponse
    echo json_encode($result);
}

if ($_GET['action'] == "previewCompany") {
    // Prévisualisation du fichier
    header('Content-Type: application/json; charset=utf-8');

    // Vérification de l'upload
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de l\'upload du fichier',
            'details' => $_FILES['file']['error'] ?? 'Aucun fichier'
        ]);
        exit;
    }

    // Validation du type de fichier
    $allowedExtensions = ['xlsx', 'xls', 'csv'];
    $fileExtension = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));

    if (!in_array($fileExtension, $allowedExtensions)) {
        echo json_encode([
            'success' => false,
            'message' => 'Type de fichier non autorisé. Utilisez .xlsx, .xls ou .csv',
            'extension' => $fileExtension
        ]);
        exit;
    }

    debug("Fichier valide pour prévisualisation", [
        'nom' => $_FILES['file']['name'],
        'taille' => $_FILES['file']['size'],
        'type' => $fileExtension
    ]);

    // Prévisualisation
    $result = previewFile($_FILES['file']['tmp_name'], $fileExtension);
    echo json_encode($result);
    exit;
}

if ($_GET['action'] == "getCompaniesDataTable") {
    $db = new Database();
    $draw = intval($_GET['draw'] ?? 1);
    $start = max(0, intval($_GET['start'] ?? 0));
    $length = intval($_GET['length'] ?? 50);
    $length = ($length <= 0 || $length > 500) ? 500000 : $length;

    $searchValue = trim((string)($_GET['search']['value'] ?? ''));
    $quickSearch = trim((string)($_GET['quickSearch'] ?? $searchValue));
    $codePostalFilter = trim((string)($_GET['codePostalFilter'] ?? ''));
    $villeFilter = trim((string)($_GET['villeFilter'] ?? ''));
    $statutFilter = trim((string)($_GET['statutFilter'] ?? ''));
    $industryFilter = trim((string)($_GET['industryFilter'] ?? ''));
    $qualificationFilter = trim((string)($_GET['qualificationFilter'] ?? ''));
    $emailFilter = trim((string)($_GET['emailFilter'] ?? ''));
    $phoneFilter = trim((string)($_GET['phoneFilter'] ?? ''));
    $narFilter = trim((string)($_GET['narFilter'] ?? ''));
    $narColumnsAvailable = crmCompanyColumnExists('wbccgroup_company', 'code_nar');
    $inactifTraitementColumnAvailable = crmCompanyColumnExists('wbccgroup_company', 'inactif_traitement');

    $params = [];
    $columns = ['idCompany', 'idCompany', 'idCompany', 'numeroSiret', 'name', 'businessPhone', 'email', 'businessLine1', 'businessCity', 'businessPostalCode', 'category', 'industry', 'siccode', 'code_nar', 'libelle_nar', 'auteur', 'createDate', 'qualification', 'dateDernierMailEnvoye'];

    $orderColumnIndex = isset($_GET['order'][0]['column']) ? intval($_GET['order'][0]['column']) : 0;
    $orderColumnName = $columns[$orderColumnIndex] ?? 'idCompany';
    $orderDirection = (isset($_GET['order'][0]['dir']) && strtolower($_GET['order'][0]['dir']) === 'asc') ? 'ASC' : 'DESC';

    $select = $narColumnsAvailable
        ? "idCompany, numeroSiret, name, businessPhone, email, businessLine1, businessCity, businessPostalCode, category, auteur, createDate, qualification, industry, siccode, code_nar, libelle_nar, nar_confiance, dateDernierMailEnvoye"
        : "idCompany, numeroSiret, name, businessPhone, email, businessLine1, businessCity, businessPostalCode, category, auteur, createDate, qualification, industry, siccode, '' AS code_nar, '' AS libelle_nar, '' AS nar_confiance, dateDernierMailEnvoye";

    $select .= $inactifTraitementColumnAvailable ? ", COALESCE(inactif_traitement, 0) AS inactif_traitement" : ", 0 AS inactif_traitement";

    $access = crmCompanyBuildAccessFilter();
    $baseWhereParts = [$access['sql']];
    $baseParams = $access['params'];

    $whereParts = $baseWhereParts;
    $params = $baseParams;

    $filters = $_GET['filters'] ?? [];
    if (!empty($filters)) {
        $filterHelper = new FilterHelper($filters, [], []);
        $filterHelper->build();
        $advancedWhere = trim($filterHelper->getWhere());
        if ($advancedWhere !== '') {
            $advancedWhere = preg_replace('/^\s*WHERE\s+/i', '', $advancedWhere);
            if ($advancedWhere !== '' && $advancedWhere !== '1') {
                $whereParts[] = $advancedWhere;
            }
        }
        $filterParams = $filterHelper->getParams();
        if (!empty($filterParams)) {
            $params = array_merge($params, $filterParams);
        }
    }

    if ($codePostalFilter !== '') {
        $whereParts[] = "businessPostalCode LIKE :companyCodePostalFilter";
        $params[':companyCodePostalFilter'] = $codePostalFilter . '%';
    }

    if ($villeFilter !== '') {
        $whereParts[] = "businessCity LIKE :companyVilleFilter";
        $params[':companyVilleFilter'] = $villeFilter . '%';
    }

    if ($statutFilter !== '') {
        $normalizedStatut = function_exists('mb_strtolower') ? mb_strtolower($statutFilter, 'UTF-8') : strtolower($statutFilter);
        $whereParts[] = "LOWER(TRIM(COALESCE(category, ''))) = :companyStatutFilter";
        $params[':companyStatutFilter'] = $normalizedStatut;
    }

    if ($industryFilter !== '') {
        $normalizedIndustry = function_exists('mb_strtolower') ? mb_strtolower($industryFilter, 'UTF-8') : strtolower($industryFilter);
        $whereParts[] = "LOWER(TRIM(COALESCE(industry, ''))) = :companyIndustryFilter";
        $params[':companyIndustryFilter'] = $normalizedIndustry;
    }

    if ($narColumnsAvailable && $narFilter !== '') {
        $whereParts[] = "TRIM(COALESCE(code_nar, '')) = :companyNarFilter";
        $params[':companyNarFilter'] = $narFilter;
    }

    if ($qualificationFilter === '1' || $qualificationFilter === '0') {
        $whereParts[] = "COALESCE(qualification, 0) = :companyQualificationFilter";
        $params[':companyQualificationFilter'] = (int)$qualificationFilter;
    }

    if ($emailFilter === 'with') {
        $whereParts[] = "TRIM(COALESCE(email, '')) <> ''";
    } elseif ($emailFilter === 'without') {
        $whereParts[] = "TRIM(COALESCE(email, '')) = ''";
    }

    if ($phoneFilter === 'with') {
        $whereParts[] = "TRIM(COALESCE(businessPhone, '')) <> ''";
    } elseif ($phoneFilter === 'without') {
        $whereParts[] = "TRIM(COALESCE(businessPhone, '')) = ''";
    }

    if ($quickSearch !== '') {
        $quickSearchSql = "(name LIKE :companyQuickSearch OR email LIKE :companyQuickSearch OR businessPhone LIKE :companyQuickSearch OR auteur LIKE :companyQuickSearch OR numeroSiret LIKE :companyQuickSearch OR businessLine1 LIKE :companyQuickSearch OR businessCity LIKE :companyQuickSearch OR businessPostalCode LIKE :companyQuickSearch OR category LIKE :companyQuickSearch OR industry LIKE :companyQuickSearch OR siccode LIKE :companyQuickSearch";
        if ($narColumnsAvailable) {
            $quickSearchSql .= " OR code_nar LIKE :companyQuickSearch OR libelle_nar LIKE :companyQuickSearch";
        }
        $quickSearchSql .= ")";
        $whereParts[] = $quickSearchSql;
        $params[':companyQuickSearch'] = '%' . $quickSearch . '%';
    }

    $baseWhereSql = ' WHERE ' . implode(' AND ', $baseWhereParts);
    $whereSql = ' WHERE ' . implode(' AND ', $whereParts);

    $db->query("SELECT COUNT(idCompany) AS nb FROM wbccgroup_company {$baseWhereSql}");
    crmCompanyBindParams($db, $baseParams);
    $totalRecords = intval($db->single()->nb ?? 0);

    $db->query("SELECT COUNT(idCompany) AS nb FROM wbccgroup_company {$whereSql}");
    crmCompanyBindParams($db, $params);
    $filteredRecords = intval($db->single()->nb ?? 0);

    $query = "SELECT {$select} FROM wbccgroup_company {$whereSql} ORDER BY {$orderColumnName} {$orderDirection} LIMIT {$start}, {$length}";
    $db->query($query);
    crmCompanyBindParams($db, $params);
    $result = $db->resultSet();

    $canDeleteCompany = crmCompanyCanDelete();
    $data = [];
    foreach ($result as $row) {
        $actions = "<a type='button' rel='tooltip' title='Modifier'\n                href='" . URLROOT . "/CompanyGroup/company/{$row->idCompany}'\n                class='btn btn-sm btn-outline-primary mx-1'>\n                <i class='fas fa-edit'></i>\n                </a>";

        if ($canDeleteCompany) {
            $actions .= "<a type='button' rel='tooltip' title='Supprimer'\n                href='" . URLROOT . "/CompanyGroup/delete/{$row->idCompany}'\n                class='btn btn-sm btn-outline-danger mx-1'\n                onclick=\"return confirm('Voulez-vous vraiment supprimer cette société ?')\">\n                <i class='fas fa-trash'></i>\n                </a>";
        }

        $numeroSiret = trim((string)($row->numeroSiret ?? '')) !== '' ? htmlspecialchars((string)$row->numeroSiret, ENT_QUOTES, 'UTF-8') : '—';
        $name = trim((string)($row->name ?? '')) !== '' ? htmlspecialchars((string)$row->name, ENT_QUOTES, 'UTF-8') : '—';
        $isInactifTraitement = ((string)($row->inactif_traitement ?? '0') === '1');
        if ($isInactifTraitement && $name !== '—') {
            $name .= '<div class="small text-danger"><i class="fas fa-ban"></i> Inactif traitement</div>';
        }
        $businessPhone = trim((string)($row->businessPhone ?? '')) !== '' ? htmlspecialchars((string)$row->businessPhone, ENT_QUOTES, 'UTF-8') : '—';
        $email = trim((string)($row->email ?? '')) !== '' ? htmlspecialchars((string)$row->email, ENT_QUOTES, 'UTF-8') : '—';
        $businessCity = trim((string)($row->businessCity ?? '')) !== '' ? htmlspecialchars((string)$row->businessCity, ENT_QUOTES, 'UTF-8') : '—';
        $businessPostalCode = trim((string)($row->businessPostalCode ?? '')) !== '' ? htmlspecialchars((string)$row->businessPostalCode, ENT_QUOTES, 'UTF-8') : '—';
        $category = trim((string)($row->category ?? '')) !== '' ? htmlspecialchars((string)$row->category, ENT_QUOTES, 'UTF-8') : '—';
        $industry = trim((string)($row->industry ?? '')) !== '' ? htmlspecialchars((string)$row->industry, ENT_QUOTES, 'UTF-8') : '—';
        $siccode = trim((string)($row->siccode ?? '')) !== '' ? htmlspecialchars((string)$row->siccode, ENT_QUOTES, 'UTF-8') : '—';
        $codeNar = trim((string)($row->code_nar ?? '')) !== '' ? htmlspecialchars((string)$row->code_nar, ENT_QUOTES, 'UTF-8') : '—';
        $libelleNar = trim((string)($row->libelle_nar ?? '')) !== '' ? htmlspecialchars((string)$row->libelle_nar, ENT_QUOTES, 'UTF-8') : '—';
        $narConfiance = trim((string)($row->nar_confiance ?? '')) !== '' ? htmlspecialchars((string)$row->nar_confiance, ENT_QUOTES, 'UTF-8') : '';
        if ($narConfiance !== '' && $libelleNar !== '—') {
            $libelleNar .= '<div class="small text-muted">Confiance : ' . $narConfiance . '</div>';
        }
        $auteur = trim((string)($row->auteur ?? '')) !== '' ? htmlspecialchars((string)$row->auteur, ENT_QUOTES, 'UTF-8') : '—';
        $createDate = trim((string)($row->createDate ?? '')) !== '' ? htmlspecialchars((string)$row->createDate, ENT_QUOTES, 'UTF-8') : '—';
        $dateDernierMailEnvoye = trim((string)($row->dateDernierMailEnvoye ?? '')) !== '' ? htmlspecialchars((string)$row->dateDernierMailEnvoye, ENT_QUOTES, 'UTF-8') : '';

        $checkboxHtml = $isInactifTraitement
            ? '<input type="checkbox" onclick="onCheckOne()" name="checkOne" class="checkOne" value="' . (int)$row->idCompany . '#' . htmlspecialchars((string)($row->email ?? ''), ENT_QUOTES, 'UTF-8') . '" disabled data-inactif-traitement="1" title="Société inactive de traitement : exclue des sélections de masse">'
            : '<input type="checkbox" onclick="onCheckOne()" name="checkOne" class="checkOne" value="' . (int)$row->idCompany . '#' . htmlspecialchars((string)($row->email ?? ''), ENT_QUOTES, 'UTF-8') . '">';

        $data[] = [
            $checkboxHtml,
            "",
            $actions,
            $numeroSiret,
            $name,
            $businessPhone,
            $email,
            crmCompanyBuildAddressCell($row->businessLine1 ?? '', $row->businessPostalCode ?? '', $row->businessCity ?? ''),
            $businessCity,
            $businessPostalCode,
            $category,
            $industry,
            $siccode,
            $codeNar,
            $libelleNar,
            $auteur,
            $createDate,
            ((string)($row->qualification ?? '0') === '1' ? 'Qualifiée' : 'Non qualifiée'),
            $dateDernierMailEnvoye
        ];
    }

    echo json_encode([
        "draw" => $draw,
        "recordsTotal" => $totalRecords,
        "recordsFiltered" => $filteredRecords,
        "data" => $data
    ]);
    exit;
}

if ($_GET['action'] == "updateAddress") {
    $departements = [];
    $jsonImms = file_get_contents(URLROOT . "/public/json/geoApi.php?action=getRegionsFrance");
    $regions = json_decode($jsonImms, true);
    foreach ($regions as $key => $region) {
        extract($region);
        $jsonImms = file_get_contents(URLROOT . "/public/json/geoApi.php?action=getDepartementsByCoderegion&code=" . $code);
        $deps = json_decode($jsonImms, true);
        foreach ($deps as $key => $dep) {
            $dep['nomRegion'] = $nom;
            $departements[] = $dep;
        }
    }

    $db = new Database();
    $db->query("SELECT * FROM wbccgroup_company");
    $companies = $db->resultSet();
    foreach ($companies as $key => $company) {
        if ($company->businessPostalCode != null && $company->businessPostalCode != "") {
            foreach ($departements as $key => $dep) {
                if (substr($company->businessPostalCode, 0, 2) == $dep['code']) {
                    $db->query("UPDATE wbccgroup_company SET businessState =:businessState , region=:region WHERE idCompany = $company->idCompany");
                    $db->bind("businessState", $dep['nom'], null);
                    $db->bind("region", $dep['nomRegion'], null);
                    $db->execute();
                }
            }
        }
    }
    echo json_encode($departements);
}

if ($_GET['action'] == "updateDateEnvoi") {
    $db = new Database();

    $db->query("SELECT * FROM wbccgroup_company WHERE dateDernierMailEnvoye IS NOT NULL AND email IS NOT NULL and email != '' ");
    $tickets = $db->resultSet();

    foreach ($tickets as $key => $company) {

        $db->query("SELECT * FROM wbccgroup_ticket_email_svg t , wbccgroup_ticket_company c WHERE idTicketSvgF = idTicketEmailSvg AND  c.idCompanyF = $company->idCompany AND entrantSortant = 2 ORDER BY dateEmail DESC LIMIT 1");
        $ticket = $db->single();

        //CREATE ACTIVITY
        if ($ticket) {
            createNewActivityGroup("", "", ($company ? $company->idCompany : ""), ($company ? $company->name : ""), $ticket->idExpediteurInterne, $ticket->auteur, "", "Relance Mail N°1", "", $ticket->dateEmail, $ticket->dateEmail, "Envoi Mail", "False", 0, 2, "", "", "", $ticket->idTicketEmailSvg);
        }
    }



    // $db->query("SELECT * FROM `wbccgroup_ticket_email_svg` WHERE  dateEmail LIKE '%2025-06-25%' AND entrantSortant = 2 AND idTicketEmailSvg IN (SELECT idTicketSvgF FROM wbccgroup_ticket_company )
    //             ORDER BY `wbccgroup_ticket_email_svg`.`dateEmail` DESC ");
    // $tickets = $db->resultSet();
    // foreach ($tickets as $key => $ticket) {
    //     $db->query("SELECT * FROM  wbccgroup_ticket_company WHERE idTicketSvgF = $ticket->idTicketEmailSvg LIMIT 1");
    //     $tc =  $db->single();

    //     if ($tc) {
    //         var_dump($key);
    //         var_dump($tc->idCompany);
    //         // echo json_encode($ticket->dateEmail . " / " . $tc->idCompanyF);

    //         $db->query("UPDATE wbccgroup_company SET dateDernierMailEnvoye  =:dateDernierMailEnvoye WHERE idCompany = $tc->idCompanyF");
    //         $db->bind("dateDernierMailEnvoye", $ticket->dateEmail, null);
    //         $db->execute();
    //     }
    // }
    echo json_encode("1");
}


if ($_GET['action'] == "saveCompanyGlobal") {
    extract($_POST);
    $companyGroupModel = new CompanyGroup();

    $numeroCompany = "COMP" . date('dmYHis') . rand(0, 999);
    $enseigneValue = $enseigne ?? ($sigle ?? '');
    $industryValue = trim((string)($industry ?? $metier ?? $secteur ?? ''));
    $metierValue = trim((string)($metier ?? $industryValue));
    $businessStateValue = $businessState ?? ($departement ?? '');
    $numeroRcsValue = $numeroRCS ?? ($siren ?? '');
    $numeroSiretValue = $numeroSiret ?? ($siret ?? '');
    $villeRcsValue = $villeRCS ?? ($villeSiret ?? '');
    $numEmployeesValue = $numEmployees ?? ($effectifs ?? '');
    $dateCreationValue = $dateCreationJuridique ?? ($dateCreation ?? '');
    $idFormeJuridiqueValue = $idFormeJuridiqueF ?? ($idFormeJuridique ?? null);

    $saveParams = [
        $numeroCompany,
        $name ?? '',
        $enseigneValue,
        $businessPhone ?? '',
        $email ?? '',
        $webaddress ?? '',
        $category ?? ($status ?? ''),
        $businessLine1 ?? '',
        $businessLine2 ?? '',
        $businessPostalCode ?? '',
        $businessCity ?? '',
        $businessStateValue,
        $region ?? '',
        $businessCountryName ?? 'France',
        $numeroRcsValue,
        $villeRcsValue,
        $numeroSiretValue,
        $siccode ?? '',
        $idAuteur ?? null,
        $auteur ?? '',
        $numEmployeesValue,
        $revenue ?? '',
        $idCompany ?? null,
        $idAuteurLastEdit ?? ($idAuteur ?? null),
        $auteurLastEdit ?? ($auteur ?? ''),
        $email2 ?? '',
        $industryValue,
        $metierValue,
        $anneeAffaire ?? '',
        $chiffreAffaire ?? '',
        $whatsapp ?? '',
        $skype ?? '',
        $linkedin ?? '',
        $facebook ?? '',
        $instagram ?? '',
        $dateCreationValue,
        $franchise ?? null,
        $integre ?? null,
        $idFederation ?? null,
        $idFormeJuridiqueValue,
        $categorieDO ?? '',
        $sousCategorieDO ?? '',
        $commentaire ?? '',
        $description ?? '',
        $kbs ?? '',
        $campagneName ?? '',
        $isImported ?? null,
        $isPrivate ?? null,
        true,
        $formeJuridique ?? ''
    ];

    $companyId = call_user_func_array([$companyGroupModel, 'saveCompany'], $saveParams);

    if (is_numeric($companyId) && (int)$companyId > 0) {
        $companyGroupModel->applyNarDecisionToCompany(
            (int)$companyId,
            $siccode ?? '',
            $name ?? '',
            trim((string)($industryValue ?? '') . ' ' . (string)($metierValue ?? '')),
            $nar_override_value ?? ''
        );
    }

    if (isset($idImmeuble) && $idImmeuble && isset($liaison) && $liaison) {
        $immeubleGroupModel = new ImmeubleGroup();
        $immeubleGroupModel->saveCompanyImmeuble($companyId, $idImmeuble, $liaison, true);
    }
    echo json_encode($companyId);
}

if ($_GET['action'] == "findCompanyById") {
    $idCompany = $_GET['id'];
    $companyGroup = new CompanyGroup();
    $company = $companyGroup->findById($idCompany);
    if (empty($company)) {
        echo json_encode("null");
    } else {
        echo json_encode($company);
    }
}

if ($_GET['action'] == "saveCompany") {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($contentType, 'application/json') !== false) {
        $jsonData = json_decode(file_get_contents('php://input'), true);
        if ($jsonData) {
            $_POST = array_merge($_POST, $jsonData);
        }
    }

    extract($_POST);

    $companyGroupModel = new CompanyGroup();

    $enseigne = $enseigne ?? ($sigle ?? '');
    $numeroRCS = $numeroRCS ?? ($siren ?? '');
    $numeroSiret = $numeroSiret ?? ($siret ?? '');
    $businessState = $businessState ?? ($departement ?? '');
    $industry = $industry ?? ($secteur ?? $metier ?? '');
    $metier = $metier ?? ($industry ?? $secteur ?? '');
    $dateCreationJuridique = $dateCreationJuridique ?? ($dateCreation ?? '');

    if (isset($idCompany)) {
        $idCompany = !empty($idCompany) ? (int) $idCompany : null;
    }

    $idUser = isset($idUser) ? $idUser : (isset($idAuteur) ? $idAuteur : null);
    $fullNameUser = isset($fullNameUser) ? $fullNameUser : (isset($auteur) ? $auteur : '');
    $numeroUser = isset($numeroUser) ? $numeroUser : (isset($numeroAuteur) ? $numeroAuteur : '');

    $numeroCompany = isset($numeroCompany) ? $numeroCompany : ('COMP' . ($idUser ?? '') . time());

    $numeroSiret = isset($numeroSiret) ? trim($numeroSiret) : '';

    $idFormeJuridiqueF = isset($idFormeJuridiqueF) ? $idFormeJuridiqueF : null;
    if (empty($idFormeJuridiqueF)) {
        $idFormeJuridiqueF = null;
    } else {
        $idFormeJuridiqueF = (int) $idFormeJuridiqueF;
    }

    $isUpdate = isset($idCompany) && !empty($idCompany) && is_numeric($idCompany) && (int) $idCompany > 0;

    $saveParams = [
        $isUpdate ? null : $numeroCompany,
        $name ?? '',
        $enseigne ?? '',
        $businessPhone ?? '',
        $email ?? '',
        $webaddress ?? '',
        $status ?? ($category ?? ''),
        $businessLine1 ?? '',
        $businessLine2 ?? '',
        $businessPostalCode ?? '',
        $businessCity ?? '',
        $businessState ?? '',
        $region ?? '',
        $isUpdate ? null : ($businessCountryName ?? 'France'),
        $numeroRCS ?? '',
        $villeRCS ?? '',
        $numeroSiret,
        $siccode ?? '',
        $idUser ?? null,
        $fullNameUser ?? '',
        $numEmployees ?? '',
        $revenue ?? '',
        $isUpdate ? (int) $idCompany : null,
        $isUpdate ? ($idUser ?? null) : null,
        $isUpdate ? ($fullNameUser ?? '') : null,
        $email2 ?? '',
        $industry ?? '',
        $metier ?? '',
        $anneeAffaire ?? '',
        $chiffreAffaire ?? '',
        $whatsapp ?? '',
        $skype ?? '',
        $linkedin ?? '',
        $facebook ?? '',
        $instagram ?? '',
        $dateCreationJuridique ?? '',
        $franchise ?? '',
        $integre ?? '',
        $idFederation ?? null,
        $idFormeJuridiqueF,
        $categorieDO ?? '',
        $sousCategorieDO ?? '',
        $commentaire ?? '',
        $description ?? '',
        $kbs ?? '',
        $campagneName ?? '',
        0,
        $isPrivate ?? '0',
        false,
        $formeJuridique ?? ''
    ];

    $result = call_user_func_array([$companyGroupModel, 'saveCompany'], $saveParams);

    if (is_numeric($result)) {
        $narDecision = $companyGroupModel->applyNarDecisionToCompany(
            (int)$result,
            $siccode ?? '',
            $name ?? '',
            trim((string)($industry ?? '') . ' ' . (string)($metier ?? '')),
            $nar_override_value ?? ''
        );

        $response = [
            'status' => 'success',
            'message' => $isUpdate ? 'Société mise à jour avec succès' : 'Société créée avec succès',
            'idCompany' => $result,
            'nar' => $narDecision
        ];

        if (isset($campagneVocalcomIds) && !empty($campagneVocalcomIds)) {
            require_once "$rootPath/app/models/Campagne.php";
            $campagneVocalcomModel = new Campagne();
            $campagneVocalcomModel->saveCampagneAssociations($result, $campagneVocalcomIds);
        }

        echo json_encode($response);
    } else {
        $response = [
            'status' => 'error',
            'message' => $result
        ];
        echo json_encode($response);
    }
}

if ($_GET['action'] == "importMairiesIDF") {

    $db = new Database();

    $departements = ['75', '77', '78', '91', '92', '93', '94', '95'];

    $inserted = 0;
    $skipped = 0;
    $errors = [];

    foreach ($departements as $depCode) {

        $url = "https://geo.api.gouv.fr/departements/" . $depCode . "/communes?fields=nom,codesPostaux,siren,codeDepartement,departement,codeRegion,region&format=json";

        $json = @file_get_contents($url);

        if ($json === false || empty($json)) {
            $errors[] = "Erreur API département " . $depCode;
            continue;
        }

        $data = json_decode($json, true);

        if (!is_array($data)) {
            $errors[] = "Réponse JSON invalide département " . $depCode;
            continue;
        }

        foreach ($data as $commune) {

            $nomCommune   = trim($commune['nom'] ?? '');
            $siren        = trim($commune['siren'] ?? '');
            $postalCode   = '';
            $departement  = trim($commune['departement']['nom'] ?? '');
            $region       = trim($commune['region']['nom'] ?? '');

            if (!empty($commune['codesPostaux']) && is_array($commune['codesPostaux'])) {
                $postalCode = trim($commune['codesPostaux'][0]);
            }

            if ($nomCommune === '' || $siren === '') {
                $skipped++;
                continue;
            }

            $name = 'Mairie de ' . $nomCommune;

            // =========================
            // ANTI DOUBLON
            // =========================
            $db2->query("
                SELECT idCompany
                FROM wbccgroup_company
                WHERE siren = :siren
                LIMIT 1
            ");
            $db2->bind(':siren', $siren);

            $existing = $db2->single();

            if (!empty($existing)) {
                $skipped++;
                continue;
            }

            try {
                $db2->query("
                    INSERT INTO wbccgroup_company (
                        name,
                        nomCommercial,
                        businessLine1,
                        businessLine2,
                        businessPostalCode,
                        businessCity,
                        businessCountryName,
                        businessState,
                        region,
                        category,
                        description,
                        industry,
                        secteur,
                        siren,
                        code_naf_ape_raw,
                        code_naf_ape_normalise,
                        siccode,
                        isImported,
                        etatCompany,
                        createDate,
                        editDate
                    ) VALUES (
                        :name,
                        :nomCommercial,
                        :businessLine1,
                        :businessLine2,
                        :businessPostalCode,
                        :businessCity,
                        :businessCountryName,
                        :businessState,
                        :region,
                        :category,
                        :description,
                        :industry,
                        :secteur,
                        :siren,
                        :code_naf_ape_raw,
                        :code_naf_ape_normalise,
                        :siccode,
                        :isImported,
                        :etatCompany,
                        NOW(),
                        NOW()
                    )
                ");

                $db2->bind(':name', $name);
                $db2->bind(':nomCommercial', $name);
                $db2->bind(':businessLine1', 'Hôtel de ville');
                $db2->bind(':businessLine2', '');
                $db2->bind(':businessPostalCode', $postalCode);
                $db2->bind(':businessCity', $nomCommune);
                $db2->bind(':businessCountryName', 'France');
                $db2->bind(':businessState', $departement);
                $db2->bind(':region', $region !== '' ? $region : 'Île-de-France');
                $db2->bind(':category', 'Mairie');
                $db2->bind(':description', 'Collectivité territoriale - mairie');
                $db2->bind(':industry', 'Administration publique');
                $db2->bind(':secteur', 'Collectivité territoriale');
                $db2->bind(':siren', $siren);
                $db2->bind(':code_naf_ape_raw', '8411Z');
                $db2->bind(':code_naf_ape_normalise', '8411Z');
                $db2->bind(':siccode', '8411Z');
                $db2->bind(':isImported', 1);
                $db2->bind(':etatCompany', 1);

                $ok = $db2->execute();

                if ($ok) {
                    $inserted++;
                } else {
                    $errors[] = $name . ' : insertion refusée';
                }
            } catch (Exception $e) {
                $errors[] = $name . ' : ' . $e->getMessage();
            }
        }
    }

    echo json_encode([
        'success'  => true,
        'inserted' => $inserted,
        'skipped'  => $skipped,
        'errors'   => $errors
    ]);
    exit;
}
