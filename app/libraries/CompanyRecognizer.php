<?php

use Phpml\FeatureExtraction\TfIdfTransformer;
use Phpml\FeatureExtraction\TokenCountVectorizer;
use Phpml\Tokenization\WordTokenizer;
use Phpml\Classification\SVC;
use Phpml\SupportVectorMachine\Kernel;
use Phpml\FeatureExtraction\StopWords;

class CompanyRecognizer
{
    private $vectorizer;
    private $transformer;
    private $classifier;
    // private $companyPatterns = [
    //     '/société[:]?\s*(.+)/i',
    //     '/\b(WBCC\s*ASSISTANCE)\b/i',
    //     '/\b(WORLD\s*BUSINESS\s*CONTACT\s*CENTER)\b/i',
    //     '/\b(Cabinet)\b/i',
    //     '/\b(CABINET)\b/i',
    //     '/\b(BRUNO)\b/i',
    //     '/\b(CABINET\s*BRUNO)\b/i',
    //     '/\b(ABEILLE\s*ASSURANCES)\b/i',
    //     '/\b(RELAIS\s*HABITAT)\b/i',
    //     '/\b(RELAIS\s*HABITAT\s*SYNDIC\s*DE\s*REDRESSEMENT)\b/i',
    //     '/RHSR/i', // With context this likely means Relais Habitat Syndique de Redressement
    // ];

    private $companyPatterns = [];

    public function getCompanies()
    {
        $db = new Database();
        $db->query("SELECT * FROM gestion_societe_rym WHERE isManaged = 1");
        return $db->resultset();
    }

    private function buildPatterns()
    {
        $this->companyPatterns[] = '/société[:]?\s*(.+)/i';
        $companies = $this->getCompanies();
        foreach ($companies as $company) {
            $cleanName = preg_quote($company->nom_societe, '/');
            $this->companyPatterns[] = '/\b(' . $cleanName . ')\b/i';
        }
    }

    public function __construct()
    {
        $this->buildPatterns();
        $stopWords = new StopWords([
            'le',
            'la',
            'les',
            'de',
            'des',
            'un',
            'une',
            'et',
            'à',
            'dans',
            'pour',
            'au',
            'aux',
            'avec',
            'sur',
            'par',
            'est',
            'son',
            'ses'
        ]);

        $this->vectorizer = new TokenCountVectorizer(new WordTokenizer(), $stopWords);
        $this->transformer = new TfIdfTransformer();
        $this->classifier = new SVC(Kernel::RBF, 0.5);
    }

    public function train(array $samples, array $labels): void
    {
        // First make a copy of samples since transform() works in-place
        $workingSamples = $samples;

        // Vectorize the text
        $this->vectorizer->fit($workingSamples);
        $this->vectorizer->transform($workingSamples);

        // Transform with TF-IDF
        $this->transformer->fit($workingSamples);
        $this->transformer->transform($workingSamples);

        // Train classifier
        $this->classifier->train($workingSamples, $labels);

        $this->learnPatternsFromData($samples, $labels);
    }

    public function predictCompany(string $text): string
    {
        // Récupérer la liste des entreprises valides de la base de données
        $validCompanies = $this->getCompanies();
        $companyNames = array_map(function($company) {
            return ['name' => $company->nom_societe, 'id' => $company->idSociete];
        }, $validCompanies);

        // 1. Recherche directe par nom d'entreprise dans le texte (exacte et partielle)
        foreach ($companyNames as $companyName) {
            if (stripos($text, $companyName['name']) !== false) {
                return $companyName['name'];
            }
            
            // Recherche partielle - si le nom de l'entreprise contient des mots du texte
            $companyWords = explode(' ', strtolower($companyName['name']));
            $matchCount = 0;
            foreach ($companyWords as $word) {
                if (strlen($word) > 3 && stripos($text, $word) !== false) {
                    $matchCount++;
                }
            }
            // Si au moins 60% des mots significatifs correspondent
            if ($matchCount > 0 && $matchCount / count($companyWords) >= 0.6) {
                return $companyName['name'];
            }
        }

        // 2. Recherche par patterns avec validation contre la liste
        foreach ($this->companyPatterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $foundCompany = trim($matches[1] ?? $matches[0]);
                
                // Vérifier si l'entreprise trouvée correspond à une entreprise valide
                foreach ($companyNames as $validCompany) {
                    if (stripos($foundCompany, $validCompany['name']) !== false || 
                        stripos($validCompany['name'], $foundCompany) !== false) {
                        return $validCompany['name'];
                    }
                }
            }
        }

        // 3. Utiliser la prédiction ML mais valider contre la liste
        if ($this->classifier) {
            try {
                $vectorized = [$text];
                $this->vectorizer->transform($vectorized);
                $this->transformer->transform($vectorized);
                $prediction = $this->classifier->predict($vectorized);

                $predictedCompany = $prediction[0] ?? 'Unknown';
                
                // Vérifier si la prédiction correspond à une entreprise valide
                foreach ($companyNames as $validCompany) {
                    if (stripos($predictedCompany, $validCompany['name']) !== false || 
                        stripos($validCompany['name'], $predictedCompany) !== false) {
                        return $validCompany['name'];
                    }
                }
            } catch (Exception $e) {
                error_log("ML prediction failed: " . $e->getMessage());
            }
        }

        // 4. Si aucune correspondance trouvée, essayer une recherche plus flexible
        $textLower = strtolower($text);
        $bestMatch = null;
        $bestScore = 0;
        
        foreach ($companyNames as $companyName) {
            $companyLower = strtolower($companyName['name']);
            $words = explode(' ', $companyLower);
            $score = 0;
            
            foreach ($words as $word) {
                if (strlen($word) > 2 && strpos($textLower, $word) !== false) {
                    $score += strlen($word); // Les mots plus longs ont plus de poids
                }
            }
            
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMatch = $companyName;
            }
        }
        
        // Retourner la meilleure correspondance ou la première entreprise par défaut
        return $bestMatch ?? (!empty($companyNames) ? $companyNames[0] : 'Unknown');
    }

    private function findPotentialCompanyName(string $text): ?string
    {
        // Look for ALL CAPS or Capitalized multi-word phrases
        if (preg_match_all('/((?:[A-Z][a-zA-Z0-9&]+\s+){1,}[A-Z][a-zA-Z0-9&]+)/', $text, $matches)) {
            foreach ($matches[1] as $candidate) {
                if ($this->isValidCompanyName($candidate)) {
                    return $candidate;
                }
            }
        }

        // Look for phrases before common suffixes
        if (preg_match_all('/([A-Z][a-zA-Z0-9& ]+?)\s+(?:SA|SAS|SARL|GmbH|Inc|Ltd|LLC)/', $text, $matches)) {
            foreach ($matches[1] as $candidate) {
                if ($this->isValidCompanyName($candidate)) {
                    return trim($candidate);
                }
            }
        }

        return null;
    }

    private function isValidCompanyName(string $name): bool
    {
        // Basic validation for company names
        return !empty($name) &&
            strlen($name) > 2 &&
            preg_match('/[a-zA-Z]/', $name);
    }


    private function learnPatternsFromData(array $samples, array $labels): void
    {
        $newPatterns = [];

        foreach ($samples as $index => $text) {
            $company = $labels[$index];
            if ($company !== 'Unknown' && $this->isValidCompanyName($company)) {
                $escaped = preg_quote($company, '/');
                $newPatterns[] = '/\b' . $escaped . '\b/i';
            }
        }

        $this->companyPatterns = array_merge($this->companyPatterns, array_unique($newPatterns));
    }

    private function findCompanyContext(string $text, string $company): ?string
    {
        $sentences = preg_split('/[.!?]\s+/', $text);

        foreach ($sentences as $sentence) {
            if (stripos($sentence, $company) !== false) {
                // Create a pattern from the sentence structure
                $pattern = preg_replace(
                    '/\b' . preg_quote($company, '/') . '\b/i',
                    '(.+)',
                    preg_quote(trim($sentence), '/')
                );
                return '/' . $pattern . '/i';
            }
        }

        return null;
    }


    private function looksLikeCompanyName(string $name): bool
    {
        // Basic checks for company name characteristics
        return preg_match('/\b(?:SA|SAS|SARL|GmbH|Inc|Ltd|LLC|Corp|Co)\b/i', $name) ||
            preg_match('/[A-Z][a-z]+(?:\s+[A-Z][a-z]+)*/', $name);
    }

    private function extractFromCommonPositions(string $text): string
    {
        // Check common positions where company names appear
        $lines = explode("\n", $text);

        // First few lines often contain company names
        foreach (array_slice($lines, 0, 5) as $line) {
            if ($this->looksLikeCompanyName($line)) {
                return trim($line);
            }
        }

        // Footer area might have company names
        foreach (array_slice($lines, -5) as $line) {
            if ($this->looksLikeCompanyName($line)) {
                return trim($line);
            }
        }

        return 'Unknown';
    }

    public function saveModel(string $path): void
    {
        file_put_contents($path, serialize([
            'vectorizer' => $this->vectorizer,
            'transformer' => $this->transformer,
            'classifier' => $this->classifier,
            'patterns' => $this->companyPatterns
        ]));
    }


    public function loadModel(string $path): void
    {
        if (!file_exists($path)) {
            throw new \RuntimeException("Model file not found at: $path");
        }

        $data = unserialize(file_get_contents($path));
        if ($data === false) {
            throw new \RuntimeException("Failed to unserialize model data");
        }

        $this->vectorizer = $data['vectorizer'];
        $this->transformer = $data['transformer'];
        $this->classifier = $data['classifier'];
        $this->companyPatterns = $data['patterns'] ?? $this->companyPatterns;
    }
}