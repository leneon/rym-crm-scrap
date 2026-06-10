<?php

require __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/PdfTextExtractor.php';
// require_once __DIR__ . '/DocumentClassifier.php';
require_once '../../app/libraries/DocumentClassifier.php';

require_once __DIR__ . '/CompanyRecognizer.php';
require_once __DIR__ . '/FolderPredictor.php';
require_once __DIR__ . '/UserPredictor.php';


// use Exception;


class ModelTrainer
{
    private $extractor;
    private $docClassifier;
    private $companyRecognizer;
    private $folderPredictor;
    private $userPredictor;

    public function __construct()
    {
        $this->extractor = new PdfTextExtractor();
        $this->docClassifier = new DocumentClassifier();
        $this->companyRecognizer = new CompanyRecognizer();
        $this->folderPredictor = new FolderPredictor();
        $this->userPredictor = new UserPredictor();
    }

    public function trainFromDirectory(string $baseDir = null)
    {
        $categories = [
            'factures',
            'contrats',
            'releves',
            'plaquette',
            'bordereau',
            'delegation',
            'devis',
            'courriers',
            'administratifs'
        ];
        $docSamples = [];
        $docLabels = [];
        $companySamples = [];
        $companyLabels = [];

        $baseDir = $baseDir ?? __DIR__ . '/../../public/documents/trainingData';

        // Traiter chaque fichier PDF une seule fois
        $dir = __DIR__ . '/../../public/documents/trainingData';
        if (!is_dir($dir)) {
            throw new Exception("Training data directory not found - $dir");
        }
        
        $pdfFiles = glob($dir . '/*.pdf');
        echo "Found " . count($pdfFiles) . " PDF files for training\n";
        
        foreach ($pdfFiles as $pdfFile) {
            try {
                $text = $this->extractor->extractTextFromPdf($pdfFile);
                $originalFilename = basename($pdfFile);

                // Déterminer la catégorie depuis le nom de fichier ou le contenu
                $category = $this->detectCategoryFromFile($originalFilename, $text);

                // Extract company from content
                $companyFromText = $this->extractCompanyFromContent($text);
                $source = 'content';
                $companyFromImage = $this->extractor->extractTextFromPdfImages($pdfFile);
                $company = $companyFromImage;

                // Fallback to filename if needed
                if ($companyFromText === 'Unknown' || empty($companyFromText)) {
                    $source = 'image';
                }
                if ($companyFromImage === 'Unknown' || empty($companyFromImage)) {
                    $company = $companyFromText;
                }
                
                // Debug output
                echo sprintf(
                    "Processed: %s\nCategory: %s\nCompany: %s (from %s)\nText sample: %s\n\n",
                    $originalFilename,
                    $category,
                    $company,
                    $source,
                    substr($text, 0, 200) . '...'
                );

                $docSamples[] = $text;
                $docLabels[] = $category;
                $companySamples[] = $text;
                $companyLabels[] = $company;
            } catch (Exception $e) {
                echo "Error with $pdfFile: " . $e->getMessage() . "\n";
            }
        }

        if (empty($docSamples)) {
            throw new Exception("No valid documents found for training");
        }

        // Train models
        $this->docClassifier->train($docSamples, $docLabels, $companyLabels);
        $this->companyRecognizer->train($companySamples, $companyLabels);

        // Récupérer les données pour l'entraînement des dossiers et utilisateurs
        $db = new Database();
        
        // Données pour les dossiers
        $folderSamples = [];
        $folderLabels = [];
        $db->query("SELECT * FROM wbcc_repertoire");
        $folders = $db->resultSet();
        foreach ($docSamples as $text) {
            foreach ($folders as $folder) {
                $folderSamples[] = $text;
                $folderLabels[] = [
                    'id' => $folder->id,
                    'nom' => $folder->nom,
                    'idParent' => $folder->idParent,
                    'idSociete' => $folder->idSociete
                ];
            }
        }
        
        // Données pour les utilisateurs - CORRECTION: utiliser des IDs simples
        $userSamples = [];
        $userLabels = [];
        $db->query("SELECT u.idUtilisateur, c.fullName 
                    FROM wbcc_utilisateur u 
                    LEFT JOIN wbcc_contact c ON u.idContactF = c.idContact 
                    WHERE u.etatUser = 1");
        $users = $db->resultSet();
        foreach ($docSamples as $text) {
            foreach ($users as $user) {
                $userSamples[] = $text;
                // Utiliser l'ID utilisateur comme label simple
                $userLabels[] = $user->idUtilisateur;
            }
        }

        // Entraîner les prédicteurs de dossiers et d'utilisateurs
        $this->folderPredictor->train($folderSamples, $folderLabels);
        $this->userPredictor->train($userSamples, $userLabels);

        $this->saveModels();

        echo sprintf(
            "Trained with %d documents and %d company references\n",
            count($docSamples),
            count(array_filter($companyLabels, fn($c) => $c !== 'Unknown'))
        );
    }

    private function extractCompanyFromContent(string $text): string
    {
        // Normalize text for better matching
        $text = preg_replace('/\s+/', ' ', $text);

        // Enhanced patterns with better matching
        $patterns = [
            // French patterns
            '/client\s*[:]?\s*([a-zA-Z0-9&][^\n\r,;]+)/i',
            '/société\s*[:]?\s*([a-zA-Z0-9&][^\n\r,;]+)/i',
            '/entre\s+([a-zA-Z0-9&][^\n\r]+?)\s+et/i',
            '/fournisseur\s*[:]?\s*([a-zA-Z0-9&][^\n\r,;]+)/i',
            '/à l\'attention de\s+([a-zA-Z0-9&][^\n\r,;]+)/i',

            // English patterns
            '/company\s*[:]?\s*([a-zA-Z0-9&][^\n\r,;]+)/i',
            '/vendor\s*[:]?\s*([a-zA-Z0-9&][^\n\r,;]+)/i',
            '/between\s+([a-zA-Z0-9&][^\n\r]+?)\s+and/i',
            '/for\s+([a-zA-Z0-9&][^\n\r,;]+)/i',

            // Legal entity patterns
            '/([A-Z][a-zA-Z0-9& \.-]+?(?:\s+SA|\s+SAS|\s+SARL|\s+GmbH|\s+Inc|\s+Ltd|\s+LLC))/'
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $company = trim($matches[1]);
                // Basic cleanup
                $company = preg_replace('/^\W+|\W+$/', '', $company);
                if ($this->isValidCompanyName($company)) {
                    return $company;
                }
            }
        }

        return 'Unknown';
    }

    private function isValidCompanyName(string $name): bool
    {
        $name = trim($name);
        if (empty($name))
            return false;
        if (strlen($name) < 3)
            return false;

        // Should contain at least some letters and spaces/dots between words
        return preg_match('/[a-zA-Z]{2,}/', $name) &&
            preg_match('/^[\w\s&.,-]+$/u', $name);
    }

    private function findCompanyContexts(string $text, string $company): array
    {
        $sentences = preg_split('/[.!?]\s+/', $text);
        $matches = [];

        foreach ($sentences as $sentence) {
            if (stripos($sentence, $company) !== false) {
                $matches[] = $sentence;
            }
        }

        return $matches ?: ["Client: $company"]; // Fallback pattern
    }

    private function saveModels(): void
    {
        $modelDir = __DIR__ . '/../../public/models/';
        if (!is_dir($modelDir)) {
            mkdir($modelDir, 0755, true);
        }

        $this->docClassifier->saveModel($modelDir . 'document_classifier.dat');
        $this->companyRecognizer->saveModel($modelDir . 'company_recognizer.dat');
        $this->folderPredictor->saveModel($modelDir . 'folder_classifier.dat');
        $this->userPredictor->saveModel($modelDir . 'user_classifier.dat');
    }

    private function extractCompanyFromFilename(string $filename): string
    {
        // Extract from filename pattern like "CompanyName_DocType_Date.pdf"
        if (preg_match('/^([^_]+)_/', basename($filename), $matches)) {
            return $matches[1];
        }
        return '';
    }

    private function detectCategoryFromFile(string $filename, string $text): string
    {
        $filename = strtolower($filename);
        $text = strtolower($text);
        
        // Détection par nom de fichier
        if (strpos($filename, 'proces') !== false || strpos($filename, 'verbal') !== false) {
            return 'administratifs';
        }
        if (strpos($filename, 'contrat') !== false || strpos($filename, 'syndic') !== false) {
            return 'contrats';
        }
        if (strpos($filename, 'facture') !== false) {
            return 'factures';
        }
        
        // Détection par contenu
        if (strpos($text, 'proces-verbal') !== false || strpos($text, 'assemblée') !== false) {
            return 'administratifs';
        }
        if (strpos($text, 'contrat') !== false && strpos($text, 'syndic') !== false) {
            return 'contrats';
        }
        if (strpos($text, 'facture') !== false || strpos($text, 'montant') !== false) {
            return 'factures';
        }
        
        // Par défaut
        return 'administratifs';
    }

    private function mapFolderToCategory(string $folder): string
    {
        $mapping = [
            'factures' => 'factures',
            'contrats' => 'contrats',
            'releves' => 'releves',
            'plaquette' => 'plaquette',
            'bordereau' => 'bordereau',
            'delegation' => 'delegation',
            'devis' => 'devis',
            'courriers' => 'courriers',
            'administratifs' => 'administratifs'
        ];

        return $mapping[$folder] ?? 'administratifs';
    }
}

// Exécution seulement si appelé directement
if (isset($argv) && in_array(basename(__FILE__), $argv)) {
    try {
        echo "11111";
        $trainer = new ModelTrainer();
        $trainer->trainFromDirectory(__DIR__ . '/../../documents');
        echo "Entraînement terminé avec succès!\n";
    } catch (Exception $e) {
        echo "ERREUR: " . $e->getMessage() . "\n";
        exit(1);
    }
}

// Utilisation
// try {
//     echo "2222222";
//     $trainer = new ModelTrainer();
//     $trainer->trainFromDirectory('documents'); // Chemin vers votre dossier de documents

//     echo "Entraînement terminé avec succès!\n";
// } catch (Exception $e) {
//     echo "ERREUR: " . $e->getMessage() . "\n";
//     exit(1);
// }