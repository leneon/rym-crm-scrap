<?php
require_once "Model.php";
require_once __DIR__ . "/../models/RepertoireCommun.php";

use Phpml\Classification\SVC;
use Phpml\SupportVectorMachine\Kernel;
use Phpml\FeatureExtraction\TokenCountVectorizer;
use Phpml\FeatureExtraction\TfIdfTransformer;
use Phpml\Tokenization\WordTokenizer;

class DocumentClassifier
{
    private $classifier;
    private $vectorizer;
    private $transformer;
    public $doc_categories = [
        'factures' => [
            'patterns' => [
                '/FACTURE\s+D\'ÉLECTRICITÉ/i',
                '/N°[0-9]+\s*$/m',
                '/Total\s+(TTC|HT)/i',
                '/Montant\s+à\s+payer/i',
                '/Référence\s+client/i',
                '/Date\s+de\s+facturation/i',
                '/Invoice\s+No\.?/i'
            ],
            'keywords' => ['facture', 'invoice', 'payment', '€', 'montant']
        ],
        'courriers' => [
            'patterns' => [
                '/Objet\s*:/i',
                '/^From:\s*.+@.+\..+/im',
                '/^To:\s*.+@.+\..+/im',
                '/^Subject\s*:/im',
                '/^Date\s*:/im',
                '/Madame,\s*Monsieur,/i',
                '/Je vous prie d\'agréer/i',
                '/Cordialement,/i'
            ],
            'keywords' => ['email', 'courrier', 'lettre', 'objet']
        ],
        'contrats' => [
            'patterns' => [
                '/CONTRAT\s+DE/i',
                '/ENTRE\s+LES\s+SOUSSIGNÉS/i',
                '/CLAUSE\s+[IVXLCDM]+/i',
                '/Durée\s+du\s+contrat/i'
            ],
            'keywords' => ['contrat', 'agreement', 'signature', 'clause']
        ],
        'releves' => [
            'patterns' => [
                '/RELEVE\s+DE\s+COMPTE/i',
                '/SOLDE\s+PRECEDENT/i',
                '/MOUVEMENTS\s+DU\s+COMPTE/i',
                '/Date\s+Valeur\s+Libellé/i'
            ],
            'keywords' => ['releve', 'statement', 'compte', 'solde']
        ],
        'administratifs' => [
            'patterns' => [
                '/DECISION\s+ADMINISTRATIVE/i',
                '/ARRETE\s+MUNICIPAL/i',
                '/PROCES-VERBAL/i',
                '/DELIBERATION/i'
            ],
            'keywords' => ['administratif', 'decision', 'arrete', 'deliberation']
        ],
    ];

    private $companyPatterns = [
        '/société[:]?\s*(.+)/i',
        '/\b(WBCC\s*ASSISTANCE)\b/i',
        '/\b(WORLD\s*BUSINESS\s*CONTACT\s*CENTER)\b/i',
        '/\b(Cabinet)\b/i',
        '/\b(CABINET)\b/i',
        '/\b(BRUNO)\b/i',
        '/\b(CABINET\s*BRUNO)\b/i',
        '/\b(ABEILLE\s*ASSURANCES)\b/i',
        '/\b(RELAIS\s*HABITAT)\b/i',
        '/\b(RELAIS\s*HABITAT\s*SYNDIC\s*DE\s*REDRESSEMENT)\b/i',
        '/RHSR/i',
    ];

    public function __construct()
    {
        $this->classifier = new SVC(Kernel::RBF, 1.0, 3, 0.0, 0.0);
        $this->vectorizer = new TokenCountVectorizer(new WordTokenizer());
        $this->transformer = new TfIdfTransformer();
        $repertoireCommun = new RepertoireCommun();
        $this->doc_categories = $repertoireCommun->getDocCategories();
    }

    private function toRegex(string $pattern): string
    {
        $escaped = preg_quote($pattern, "/");
        return "/" . $escaped . "/i";
    }

    public function train(array $samples, array $labels, array $companies)
    {
        // Process samples in batches to save memory
        $batchSize = 100;
        $totalSamples = count($samples);

        for ($i = 0; $i < $totalSamples; $i += $batchSize) {
            $batchSamples = array_slice($samples, $i, $batchSize);
            $batchLabels = array_slice($labels, $i, $batchSize);

            $this->vectorizer->fit($batchSamples);
            $this->vectorizer->transform($batchSamples);
            $this->transformer->fit($batchSamples);
            $this->transformer->transform($batchSamples);

            if ($i === 0) {
                $this->classifier->train($batchSamples, $batchLabels);
            } else {
                $this->classifier->partialTrain($batchSamples, $batchLabels);
            }
        }

        $this->companyPatterns = array_merge(
            $this->companyPatterns,
            $this->learnCompanyPatterns($samples, $companies)
        );
    }

    public function predict(string $text): string
    {
        foreach ($this->doc_categories as $category => $config) {
            foreach ($config['patterns'] as $pattern) {
                $regex = $this->toRegex($pattern); // conversion texte → regex
                if (preg_match($regex, $text)) {
                    return $category;
                }
            }
        }

        $textLower = strtolower($text);
        foreach ($this->doc_categories as $category => $config) {
            foreach ($config['keywords'] as $keyword) {
                if (strpos($textLower, strtolower($keyword)) !== false) {
                    return $category;
                }
            }
        }

        $samples = [$text];
        $this->vectorizer->transform($samples);
        $this->transformer->transform($samples);

        $prediction = $this->classifier->predict($samples)[0];

        return array_key_exists($prediction, $this->doc_categories) ? $prediction : 'administratifs';
    }

    public function predictCompany(string $text): string
    {
        foreach ($this->companyPatterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                return trim($matches[1]);
            }
        }
        return 'Unknown';
    }

    private function learnCompanyPatterns(array $samples, array $companies): array
    {
        $patterns = [];
        foreach ($companies as $index => $company) {
            if (!empty($company) && !empty($samples[$index])) {
                $cleanCompany = preg_quote($company, '/');
                $patterns[] = '/\b' . $cleanCompany . '\b/i';
            }
        }
        return $patterns;
    }

    public function saveModel(string $path)
    {
        file_put_contents($path, serialize([
            'classifier' => $this->classifier,
            'vectorizer' => $this->vectorizer,
            'transformer' => $this->transformer
        ]));
    }

    public function loadModel(string $path)
    {
        if (!file_exists($path)) {
            throw new Exception("Model file not found at: $path");
        }
        $data = unserialize(file_get_contents($path));
        if ($data === false) {
            throw new Exception("Failed to unserialize model data");
        }
        $this->classifier = $data['classifier'];
        $this->vectorizer = $data['vectorizer'];
        $this->transformer = $data['transformer'];
    }
}
