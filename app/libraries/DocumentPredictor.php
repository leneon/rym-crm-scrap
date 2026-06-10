<?php

require __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/PdfTextExtractor.php';
// require_once __DIR__ . '/DocumentClassifier.php';
require_once '../../app/libraries/DocumentClassifier.php';
require_once __DIR__ . '/CompanyRecognizer.php';
require_once __DIR__ . '/FolderPredictor.php';
require_once __DIR__ . '/UserPredictor.php';
    

// use Exception;

class DocumentPredictor
{
    private $extractor;
    private $classifier;
    private $companyRecognizer;
    private $folderPredictor;
    private $userPredictor;

    public function __construct()
    {
        $this->extractor = new PdfTextExtractor();
        $this->classifier = new DocumentClassifier();
        $this->companyRecognizer = new CompanyRecognizer();
        $this->folderPredictor = new FolderPredictor();
        $this->userPredictor = new UserPredictor();

        // Load document classifier model
        $modelPath = realpath(__DIR__ . '/../../public/models/document_classifier.dat');
        if (!$modelPath) {
            throw new Exception("Document classifier model not found");
        }
        $this->classifier->loadModel($modelPath);

        // Load company recognizer model
        $companyModelPath = realpath(__DIR__ . '/../../public/models/company_recognizer.dat');
        if (!$companyModelPath) {
            throw new Exception("Company recognizer model not found");
        }
        $this->companyRecognizer->loadModel($companyModelPath);
        $this->folderPredictor->loadModel();
        $this->userPredictor->loadModel();
    }

    public function getFolders($idSociete, $idParent)
    {
        header('Content-Type: application/json');
        $db = new Database();
        try {
            $societeId = $idSociete ?? null;
            $parentId = $idParent ?? null;
            $db->query("SELECT idSociete, nom_societe as name FROM gestion_societe_rym WHERE isManaged=1 ORDER BY nom_societe");
            $societies = $db->resultSet();

            $folders = [];
            if (!empty($parentId)) {
                $db->query("SELECT *
                           FROM wbcc_repertoire 
                           WHERE idParent = :parentId 
                           ORDER BY nom");
                $db->bind(':parentId', $parentId);
                $folders = $db->resultSet();
            } elseif (!empty($societeId)) {
                $db->query("SELECT *
                           FROM wbcc_repertoire 
                           WHERE idSociete = :societeId AND (idParent IS NULL OR idParent = 0)
                           ORDER BY nom");
                $db->bind(':societeId', $societeId);
                $folders = $db->resultSet();
            }

            foreach ($folders as $folder) {
                $db->query("SELECT COUNT(*) as count FROM wbcc_repertoire WHERE idParent = :id");
                $db->bind(':id', $folder->id);
                $folder->hasChildren = ($db->single()->count > 0);
            }

            echo json_encode([
                'success' => true,
                'societies' => $societies,
                'folders' => $folders
            ]);
        } catch (Exception $e) {
            error_log($e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
        exit;
    }
    public function getUsersByCompany($companyId)
    {
        $user = $_SESSION["connectedUser"];
        $connectedUserId = $user->idUtilisateur;
        $role = $user->idRole;
        $isAdmin = ($role == "1" || $role == "2") ? true : false;

        $db = new Database();
        $sql = "SELECT u.idUtilisateur, c.fullName
                  FROM wbcc_utilisateur u
                  LEFT JOIN wbcc_contact c ON u.idContactF = c.idContact
                  JOIN gestion_utilisateur_societe us ON u.idUtilisateur = us.utilisateur_id
                  JOIN gestion_societe_rym s ON us.societe_id = s.idSociete
                  WHERE u.etatUser = 1 AND s.idSociete = $companyId";
        if ($isAdmin == "false") {
            $sql .= " AND u.idUtilisateur = $connectedUserId";
        }
        $db->query($sql);
        $users = $db->resultset();
        echo json_encode($users);
    }

    // Méthode pour la prédiction (retourne les données au lieu de les afficher)
    private function getUsersForPrediction($companyId): array
    {
        $db = new Database();
        $sql = "SELECT u.idUtilisateur, c.fullName FROM wbcc_utilisateur u 
        LEFT JOIN wbcc_contact c ON u.idContactF = c.idContact 
        JOIN gestion_utilisateur_societe us ON u.idUtilisateur = us.utilisateur_id 
        JOIN gestion_societe_rym s ON us.societe_id = s.idSociete WHERE u.etatUser = 1 AND s.idSociete = $companyId";
        $db->query($sql);
        return $db->resultset();
    }

    // Méthode pour récupérer les dossiers pour la prédiction (retourne les données)
    public function getFoldersForPrediction($idSociete): array
    {
        $db = new Database();
        $allFolders = [];
    
        $db->query("SELECT * 
                    FROM wbcc_repertoire 
                    WHERE idSociete = :societeId AND (idParent IS NULL OR idParent = 0)
                    ORDER BY nom");
        $db->bind(':societeId', $idSociete, PDO::PARAM_INT);
        $roots = $db->resultSet();
    
        foreach ($roots as $root) {
            $db->query("SELECT * FROM wbcc_repertoire WHERE idParent = :id ORDER BY nom");
            $db->bind(':id', $root->id, PDO::PARAM_INT);
            $children = $db->resultSet();
    
            $root->hasChildren = (count($children) > 0);
            $root->children = $children;
    
            foreach ($root->children as $child) {
                $db->query("SELECT COUNT(*) as count FROM wbcc_repertoire WHERE idParent = :id");
                $db->bind(':id', $child->id, PDO::PARAM_INT);
                $child->hasChildren = ($db->single()->count > 0);
                $child->children = [];
            }
    
            $allFolders[] = $root;
        }
    
        return $allFolders;
    }

    public function predictDocument(string $filePath): array
    {
        $absolutePath = realpath($filePath);
        if (!$absolutePath) {
            throw new Exception(
                "File not found: $filePath"
            );
        }

        $text = $this->extractor->extractTextFromPdf($absolutePath);
        $companyName = $this->companyRecognizer->predictCompany($text);

        $db = new Database();
        $db->query("SELECT idSociete FROM gestion_societe_rym WHERE nom_societe = :company");
        $db->bind(':company', $companyName);
        $societe = $db->single();
        
        $company = [
            'idSociete' => $societe ? $societe->idSociete : null,
            'nom_societe' => $companyName
        ];
        
        $allFolders = [];
        $users = [];
        if ($societe) {
            $allFolders = $this->getFoldersForPrediction($societe->idSociete);
            $users = $this->getUsersForPrediction($societe->idSociete);
        }

        $predictedCategory = $this->classifier->predict($text);
        $predictedFolder = $this->folderPredictor->predict($text, $allFolders);
        $predictedUser = $this->userPredictor->predict($text, $users, $predictedCategory, $companyName);

        return [
            'file' => basename($absolutePath),
            'category' => $predictedCategory,
            'company' => $company,
            'folders' => $predictedFolder,
            'users' => $predictedUser,
            'text_sample' => substr($text, 0, 200) . '...'
        ];
    }

    // public function predictDocument(string $filePath): array
    // {
    //     $absolutePath = realpath($filePath);
    //     if (!$absolutePath) {
    //         throw new Exception(
    //             "File not found: $filePath"
    //         );
    //     }

    //     $text = $this->extractor->extractTextFromPdf($absolutePath);

    //     return [
    //         'file' => basename($absolutePath),
    //         'category' => $this->classifier->predict($text),
    //         'company' => $this->companyRecognizer->predictCompany($text),
    //         'folders' => $this->getFolders($idSociete, $idParent),
    //         'text_sample' => substr($text, 0, 200) . '...'
    //     ];
    // }

    private function extractCompanyFromText(string $text): string
    {
        $companyPatterns = [
            '/client[:\s]*([^\n\r]+)/i',
            '/société[:\s]*([^\n\r]+)/i',
            '/between (.+?) and/i'
        ];

        foreach ($companyPatterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                return trim($matches[1]);
            }
        }

        return 'Unknown';
    }
}

//CLI Usage
if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($_SERVER['argv'][0])) {
    if (!isset($_SERVER['argv'][1])) {
        echo "Usage: php " . basename(__FILE__) . " \"<path_to_pdf>\"\n";
        exit(1);
    }

    try {
        $predictor = new DocumentPredictor();
        $result = $predictor->predictDocument($_SERVER['argv'][1]);
        //$_SERVER['argv'][1] => path to document
        echo "File: " . $result['file'] . "\n";
        echo "Category: " . $result['category'] . "\n";
        echo "Company: " . $result['company'] . "\n";
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
        exit(1);
    }
}