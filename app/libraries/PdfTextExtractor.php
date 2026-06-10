<?php


use Smalot\PdfParser\Parser;
use thiagoalessio\TesseractOCR\TesseractOCR;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use PhpOffice\PhpSpreadsheet\IOFactory as SpreadsheetIOFactory;

class PdfTextExtractor
{
    private $parser;

    public function __construct()
    {
        $this->parser = new Parser();
    }


    /**
     * Extraction intelligente du texte d'un PDF (première page seulement) :
     * - d'abord via Smalot\PdfParser (texte normal)
     * - sinon via OCR avec Tesseract
     */
    public function extractText(string $filePath): string
    {
        return $this->extractTextFirstPageOnly($filePath);
    }

    /**
     * Extraction intelligente du texte de la première page d'un PDF :
     * - d'abord via Smalot\PdfParser (texte normal)
     * - sinon via OCR avec Tesseract
     */
    public function extractTextFirstPageOnly(string $filePath): string
    {
        if (!file_exists($filePath)) {
            throw new \Exception("Fichier PDF introuvable : $filePath");
        }

        $text = '';

        try {
            // 🧠 Étape 1 : Essayer d'extraire avec Smalot (première page seulement)
            $parser = new Parser();
            $pdf = $parser->parseFile($filePath);
            $pages = $pdf->getPages();
            
            // Ne prendre que la première page
            if (!empty($pages)) {
                $text = trim($pages[0]->getText());
            } else {
                $text = '';
            }
        } catch (\Exception $e) {
            $text = '';
        }

        // Si on a trouvé du texte → inutile d’aller plus loin
        if (!empty($text)) {
            return $text;
        }

        // 🧠 Étape 2 : OCR si le PDF est une image scannée
        if (class_exists('Imagick')) {
            $imagick = new \Imagick();
            $imagick->setResolution(200, 200);
            $imagick->readImage($filePath);

            $ocrText = '';

            // Ne traiter que la première page
            $imagick->setIteratorIndex(0);
            $page = $imagick->getImage();
            $page->setImageFormat('png');
            $tempImg = sys_get_temp_dir() . "/ocr_page_" . uniqid() . ".png";
            $page->writeImage($tempImg);

            try {
                $ocr = new TesseractOCR($tempImg);
                $ocr->lang('fra', 'eng'); // français + anglais
                $ocrText = $ocr->run();
            } catch (\Exception $e) {
                $ocrText = "[Erreur OCR première page]";
            }

            unlink($tempImg);

            $imagick->clear();
            $imagick->destroy();

            if (!empty(trim($ocrText))) {
                return trim($ocrText);
            }
        }
        throw new \Exception("Aucun texte trouvé (ni par parser ni par OCR).");
    }

    public function extractTextFromPdfWithOCR(string $filePath): string
    {
        if (!file_exists($filePath)) {
            throw new \Exception("Fichier PDF introuvable : $filePath");
        }

        $pdftoppmPath = '/usr/bin/pdftoppm';
        if (!file_exists($pdftoppmPath)) {
            throw new \Exception("pdftoppm n’existe pas sur ce serveur ($pdftoppmPath)");
        }

        $tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ocr_' . uniqid();
        if (!mkdir($tempDir, 0777, true) && !is_dir($tempDir)) {
            throw new \Exception("Impossible de créer le dossier temporaire : $tempDir");
        }

        // ⚙️ Commande complète
        $cmd = sprintf(
            '%s -png -r 150 "%s" "%s/page"',
            escapeshellcmd($pdftoppmPath),
            escapeshellarg($filePath),
            escapeshellarg($tempDir)
        );

        // 🧠 Exécution via shell_exec au lieu de exec
        $output = shell_exec($cmd . ' 2>&1');

        // Vérifie que des images ont été créées
        $images = glob("$tempDir/page-*.png");
        if (empty($images)) {
            throw new \Exception("Aucune image générée par pdftoppm. Sortie : " . $output);
        }

        $text = '';
        // Ne traiter que la première page
        $firstImage = $images[0];
        try {
            $ocr = new TesseractOCR($firstImage);
            $ocr->lang('fra', 'eng');
            $text = $ocr->run();
        } catch (\Exception $e) {
            $text = "[Erreur OCR : " . $e->getMessage() . "]";
        }

        // Nettoyer toutes les images créées
        foreach ($images as $imagePath) {
            unlink($imagePath);
        }

        rmdir($tempDir);
        return trim($text);
    }

    /**
     * Vérifie si une commande système est disponible
     */
    private function commandExists(string $cmd): bool
    {
        $where = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') ? 'where' : 'which';
        exec("$where $cmd", $output, $return);
        return $return === 0;
    }


    public function extractTextFromPdf(string $filePath): string
    {
        try {
            $pdf = $this->parser->parseFile($filePath);
            $text = $pdf->getText();

            // Add email markers if detected
            if ($this->isEmail($text)) {
                $text = "EMAIL_MARKER\n" . $text;
            }

            return $text;
        } catch (\Exception $e) {
            throw new \Exception("PDF text extraction failed: " . $e->getMessage());
        }
    }

    private function isEmail(string $text): bool
    {
        return preg_match('/^From:\s*.+@.+\..+/im', $text)
            || preg_match('/^Subject:\s*.+/im', $text);
    }

    private function containsTargetText(string $text): bool
    {
        $targets = [
            'WBCC ASSISTANCE',
            'Relais Habitat Syndique de Redressement',
            'RHSR' // Abbreviation seen in your PDF
        ];

        foreach ($targets as $target) {
            if (stripos($text, $target) !== false) {
                return true;
            }
        }

        return false;
    }

    public function extractTextFromPdfImages(string $filePath): string
    {
        // Initialize with empty string
        $text = '';

        try {
            // 1. Convert PDF to images using Ghostscript
            $imagePaths = $this->convertPdfToImagesWithGhostscript($filePath);

            // 2. Process each image with Tesseract
            foreach ($imagePaths as $imagePath) {
                try {
                    $pageText = (new TesseractOCR($imagePath))
                        ->lang('fra', 'eng')
                        ->psm(11)
                        ->oem(3)
                        ->config('preserve_interword_spaces', '1')
                        ->config('tessedit_char_blacklist', '0123456789')
                        ->config('tessedit_char_whitelist', 'ABCDEFGHIJKLMNOPQRSTUVWXYZÀÂÇÉÈÊËÎÏÔÙÛÜÝàâçéèêëîïôùûüý& -')
                        ->run();

                    $text .= $pageText . "\n";
                } finally {
                    if (file_exists($imagePath)) {
                        unlink($imagePath);
                    }
                }
            }

            // 3. Extract companies from the combined text
            $companies = $this->extractPotentialCompanies($text);
            return implode("\n", array_unique($companies));
        } catch (\Exception $e) {
            // Return empty string if processing fails
            error_log("PDF processing failed: " . $e->getMessage());
            return '';
        }
    }

    private function clean_path(string $p): string
    {
        // Supprime BOM/contrôles/espaces exotiques en fin/début
        $p = preg_replace('/[\x00-\x1F\x7F]/u', '', $p);
        $p = trim($p);
        // Normalise séparateurs
        $p = preg_replace('#/{2,}#', '/', $p);
        return $p;
    }

    private function convertPdfToImagesWithGhostscript(string $pdfPath): array
    {
        $realPath = realpath($pdfPath);
        $realPath = $this->clean_path($realPath);

        if (!$realPath) {
            throw new \RuntimeException("realpath() a échoué pour : $pdfPath");
        }
        if (!is_file($realPath)) {
            throw new \RuntimeException("Introuvable : $realPath");
        }
        if (!is_readable($realPath)) {
            throw new \RuntimeException("Non lisible : $realPath");
        }

        error_log("Chemin final PDF : $realPath");

        $tempDir = rtrim(sys_get_temp_dir(), '/') . '/pdf_images_' . uniqid('', true);
        if (!@mkdir($tempDir, 0755, true) && !is_dir($tempDir)) {
            throw new \RuntimeException("Impossible de créer $tempDir");
        }

        $outputPattern = "$tempDir/page-%03d.jpg";
        // $gsPath = '/usr/bin/gs';
        $gsPath = 'gswin64c';

        // ÉCHAPPEMENTS: une seule fois, au moment de construire la commande
        $cmd = sprintf(
            '%s -dNOSAFER -dBATCH -dNOPAUSE -sDEVICE=jpeg -r300 -o %s %s 2>&1',
            escapeshellarg($gsPath),
            escapeshellarg($outputPattern),
            escapeshellarg($realPath) // <— une seule fois, ici
        );

        // (Optionnel) Loguer la commande pour debug
        error_log("GS CMD: $cmd");

        $output = [];
        $returnCode = 0;
        exec($cmd, $output, $returnCode);

        if ($returnCode !== 0) {
            // file_put_contents('/tmp/gs_error.log', implode("\n", $output));
            throw new \RuntimeException("Ghostscript failed ($returnCode): " . implode("\n", $output));
        }

        $images = glob("$tempDir/page-*.jpg");
        if (empty($images)) {
            throw new \RuntimeException("Aucune image générée depuis le PDF");
        }

        return $images;
    }


    private function cleanupTempDir(string $dir): void
    {
        if (is_dir($dir)) {
            array_map('unlink', glob("$dir/*"));
            rmdir($dir);
        }
    }

    private function extractPotentialCompanies(string $text): array
    {
        $companies = [];
        $patterns = [
            '/WBCC/i',
            '/\b(WBCC\s*ASSISTANCE)\b/i',
            '/\b(WORLD\s*BUSINESS\s*CONTACT\s*CENTER)\b/i',
            '/\b(Cabinet)\b/i',
            '/\b(CABINET)\b/i',
            '/\b(BRUNO)\b/i',
            '/\b(CABINET\s*BRUNO)\b/i',
            '/\b(HB\s*ASSURANCES)\b/i',
            '/\b(RELAIS\s*HABITAT)\b/i',
            '/\b(RELAIS\s*HABITAT\s*SYNDIC\s*DE\s*REDRESSEMENT)\b/i',
            '/RHSR/i',
            '/RYM/i',
            '/PROXINISTRE/i',
            '/\b(RYM\s*HOLDING)\b/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $text, $matches)) {
                if (isset($matches[1])) {
                    foreach ($matches[1] as $match) {
                        $company = trim(preg_replace('/[^\w\s&.-]/', '', $match));
                        //Normalize company names
                        if (preg_match('/bruno/i', $company)) {
                            $normalized = 'CABINET BRUNO';
                        } elseif (preg_match('/relais/i', $company)) {
                            $normalized = 'RHSR';
                        } elseif (preg_match('/WBCC|WORLD BUSINESS CONTACT CENTER/i', $company)) {
                            $normalized = 'WBCC';
                        } elseif (preg_match('/RHSR/i', $company)) {
                            $normalized = 'Relais Habitat Syndique de Redressement';
                        } else {
                            $normalized = $company;
                        }
                        if (strlen($normalized) > 3 && !in_array($normalized, $companies)) {
                            $companies[] = $normalized;
                        }
                    }
                }
            }
        }

        return array_unique(array_filter($companies));
    }

    /**
     * Méthode universelle pour extraire du texte de différents formats de fichiers
     * Supporte : PDF, DOCX, XLSX, TXT
     */
    public function extractTextFromFile(string $filePath): string
    {
        if (!file_exists($filePath)) {
            throw new \Exception("Fichier introuvable : $filePath");
        }

        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        switch ($extension) {
            case 'pdf':
                return $this->extractTextFirstPageOnly($filePath);
            
            case 'docx':
                return $this->extractTextFromDocx($filePath);
            
            case 'xlsx':
                return $this->extractTextFromXlsx($filePath);
            
            case 'txt':
                return $this->extractTextFromTxt($filePath);
            
            default:
                throw new \Exception("Format de fichier non supporté : $extension");
        }
    }

    /**
     * Extrait le texte d'un fichier DOCX
     */
    public function extractTextFromDocx(string $filePath): string
    {
        try {
            $phpWord = WordIOFactory::load($filePath);
            $text = '';

            foreach ($phpWord->getSections() as $section) {
                foreach ($section->getElements() as $element) {
                    if (method_exists($element, 'getText')) {
                        $text .= $element->getText() . "\n";
                    } elseif (method_exists($element, 'getElements')) {
                        foreach ($element->getElements() as $subElement) {
                            if (method_exists($subElement, 'getText')) {
                                $text .= $subElement->getText() . "\n";
                            }
                        }
                    }
                }
            }

            return trim($text);
        } catch (\Exception $e) {
            throw new \Exception("Erreur lors de l'extraction du texte DOCX : " . $e->getMessage());
        }
    }

    /**
     * Extrait le texte d'un fichier XLSX
     */
    public function extractTextFromXlsx(string $filePath): string
    {
        try {
            $spreadsheet = SpreadsheetIOFactory::load($filePath);
            $text = '';

            foreach ($spreadsheet->getWorksheetIterator() as $worksheet) {
                $text .= "Feuille: " . $worksheet->getTitle() . "\n";
                
                foreach ($worksheet->getRowIterator() as $row) {
                    $rowData = [];
                    foreach ($row->getCellIterator() as $cell) {
                        $value = $cell->getCalculatedValue();
                        if ($value !== null && $value !== '') {
                            $rowData[] = (string)$value;
                        }
                    }
                    if (!empty($rowData)) {
                        $text .= implode("\t", $rowData) . "\n";
                    }
                }
                $text .= "\n";
            }

            return trim($text);
        } catch (\Exception $e) {
            throw new \Exception("Erreur lors de l'extraction du texte XLSX : " . $e->getMessage());
        }
    }

    /**
     * Extrait le texte d'un fichier TXT
     */
    public function extractTextFromTxt(string $filePath): string
    {
        try {
            $content = file_get_contents($filePath);
            
            // Détecter l'encodage et convertir en UTF-8 si nécessaire
            $encoding = mb_detect_encoding($content, ['UTF-8', 'ISO-8859-1', 'Windows-1252'], true);
            if ($encoding && $encoding !== 'UTF-8') {
                $content = mb_convert_encoding($content, 'UTF-8', $encoding);
            }
            
            return trim($content);
        } catch (\Exception $e) {
            throw new \Exception("Erreur lors de la lecture du fichier TXT : " . $e->getMessage());
        }
    }

    /**
     * Vérifie si un fichier est supporté par l'extracteur
     */
    public function isFileSupported(string $filePath): bool
    {
        $supportedExtensions = ['pdf', 'docx', 'xlsx', 'txt'];
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        return in_array($extension, $supportedExtensions);
    }

    /**
     * Obtient la liste des extensions supportées
     */
    public function getSupportedExtensions(): array
    {
        return ['pdf', 'docx', 'xlsx', 'txt'];
    }

    // private function extractPotentialCompanies(string $text): array {
    //     $companies = [];
    //     $text = preg_replace('/\s+/', ' ', $text); // Normalize spaces

    //     // Patterns for company names with capture groups
    //         $patterns = [
    //         // French patterns
    //         // '/\b(?:société|client|fournisseur)[:\s]*(.+?)(?=\n|$)/i',
    //         // '/\b(?:entreprise|compagnie)[:\s]*(.+?)(?=\n|$)/i',
    //         // '/\b([A-Z][A-Z0-9&]+(?:\s+[A-Z][A-Z0-9&]+)+)\b/', // ALL CAPS names
    //         // '/\b(?:pour|à l\'attention de)[:\s]*(.+?)(?=\n|$)/i',

    //         // Legal entities
    //         '/\b([A-Z][a-zA-Z0-9& \.-]+?(?:\s+SA|\s+SAS|\s+SARL|\s+GmbH|\s+Inc|\s+Ltd))\b/',

    //         // Specific to your case
    //         '/\b(WBCC\s*ASSISTANCE)\b/i',
    //         '/\b(WORLD\s*BUSINESS\s*CONTACT\s*CENTER)\b/i',
    //         '/\b(Cabinet)\b/i',
    //         '/\b(CABINET)\b/i',
    //         '/\b(BRUNO)\b/i',
    //         '/\b(CABINET\s*BRUNO)\b/i',
    //         '/\b(ABEILLE\s*ASSURANCES)\b/i',
    //         '/\b(RELAIS\s*HABITAT)\b/i',
    //         '/\b(RELAIS\s*HABITAT\s*SYNDIC\s*DE\s*REDRESSEMENT)\b/i',
    //         '/RHSR/i', // With context this likely means Relais Habitat Syndique de Redressement
    //     ];
    //     foreach ($patterns as $pattern) {
    //         if (preg_match_all($pattern, $text, $matches)) {
    //             foreach ($matches[1] as $match) {
    //                 $company = trim(preg_replace('/[^\w\s&.-]/', '', $match));
    //                 //Normalize company names
    //                 if (preg_match('/bruno/i', $company)) {
    //                     $normalized = 'CABINET BRUNO';
    //                 } elseif (preg_match('/relais/i', $company)) {
    //                     $normalized = 'RHSE';
    //                 } elseif (preg_match('/WBCC|WORLD BUSINESS CONTACT CENTER/i', $company)) {
    //                     $normalized = 'WBCC';
    //                 } elseif (preg_match('/RHSR/i', $company)) {
    //                    $normalized = 'Relais Habitat Syndique de Redressement';
    //                 } else {
    //                     $normalized = $company;
    //                 }
    //                 if (strlen($normalized) > 3 && !in_array($normalized, $companies)) {
    //                     $companies[] = $normalized;
    //                 }
    //             }
    //         }
    //     }

    //     return $companies;
    // }
}
// namespace App\Libraries;

// use Smalot\PdfParser\Parser;
// use thiagoalessio\TesseractOCR\TesseractOCR;
// use Imagick;

// class PdfTextExtractor 
// {
//     private $pdfParser;

//     public function __construct() 
//     {
//         $this->pdfParser = new Parser();
//     }

//     /**
//      * Extrait le texte d'un PDF, avec OCR si nécessaire
//      */
//     public function extractTextFromPdf(string $filePath): string 
//     {
//         if ($this->isSearchablePdf($filePath)) {
//             return $this->extractSearchableText($filePath);
//         }
//         return $this->extractTextViaOcr($filePath);
//     }

//     /**
//      * Vérifie si le PDF contient du texte extractible
//      */
//     private function isSearchablePdf(string $filePath): bool 
//     {
//         try {
//             $pdf = $this->pdfParser->parseFile($filePath);
//             $text = $pdf->getText();
//             return strlen(trim($text)) > 50;
//         } catch (\Exception $e) {
//             return false;
//         }
//     }

//     /**
//      * Extraction standard pour PDF avec texte
//      */
//     private function extractSearchableText(string $filePath): string 
//     {
//         $pdf = $this->pdfParser->parseFile($filePath);
//         return $pdf->getText();
//     }

//     /**
//      * Extraction par OCR pour PDF scannés
//      */
//     private function extractTextViaOcr(string $filePath): string {
//         $tempImagePath = sys_get_temp_dir() . '\\' . uniqid('ocr_') . '.png';

//         // Use absolute path to Ghostscript
//         $gsPath = '"C:\\Programmes\\gs\\gs10.05.1\\bin\\gswin64c"';

//         $command = $gsPath . ' -dSAFER -dBATCH -dNOPAUSE -sDEVICE=png16m -r300 ' .
//                 '-sOutputFile="' . $tempImagePath . '" "' . $filePath . '"';

//         exec($command, $output, $returnCode);

//         if ($returnCode !== 0) {
//             throw new Exception("PDF to image conversion failed. Command: $command");
//         }
//         try {
//             // Use Imagick to convert PDF to image
//             $imagick = new \Imagick();
//             $imagick->setResolution(300, 300); // High DPI for OCR
//             $imagick->readImage($filePath . '[0]'); // First page only
//             $imagick->setImageFormat('png');

//             $tempImagePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('ocr_') . '.png';
//             $imagick->writeImage($tempImagePath);
//             $imagick->clear();

//             // OCR with Tesseract
//             $ocr = new \TesseractOCR($tempImagePath);
//             $ocr->setLanguage('fra'); // French
//             $text = $ocr->run();

//             unlink($tempImagePath);
//             return $text;
//         } catch (\Exception $e) {
//             throw new \Exception("Imagick PDF processing failed: " . $e->getMessage());
//         }
//     }
// }