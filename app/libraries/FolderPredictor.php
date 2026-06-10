<?php

use Phpml\FeatureExtraction\TfIdfTransformer;
use Phpml\Classification\SVC;
use Phpml\FeatureExtraction\TokenCountVectorizer;
use Phpml\Tokenization\WordTokenizer;
use Phpml\SupportVectorMachine\Kernel;

class FolderPredictor {
    

    private $vectorizer;
    private $transformer;
    private $classifier;
    private $model_path;
    private $trained_folders;

    public function __construct() {
        $this->model_path = dirname(dirname(__DIR__)) . '/public/models/folder_classifier.dat';
        $this->loadModel();
    }

    public function loadModel() {
        if (file_exists($this->model_path)) {
            $model_data = unserialize(file_get_contents($this->model_path));
            $this->vectorizer = $model_data['vectorizer'];
            $this->transformer = $model_data['transformer'];
            $this->classifier = $model_data['classifier'];
            $this->trained_folders = $model_data['trained_folders'] ?? [];
        }
        // Si le modèle n'existe pas, on initialise juste les propriétés à null
    }

    public function train(array $samples, array $labels)
{
    // 0) Sanity checks
    if (count($samples) !== count($labels)) {
        throw new \InvalidArgumentException("samples et labels doivent avoir la même taille");
    }

    // 1) Normaliser les samples (vecteur de textes)
    //    => la vectorisation attend des strings (un texte par sample)
    $samples = array_map(function ($s) {
        if (is_array($s) || is_object($s)) {
            // extraire un champ si besoin
            return json_encode($s, JSON_UNESCAPED_UNICODE);
        }
        if ($s === null) return '';
        return (string)$s;
    }, $samples);

    // 2) Normaliser les labels en scalaires (string)
    $labels = array_map(function ($y) {
        if (is_null($y)) {
            throw new \InvalidArgumentException("Label null détecté");
        }
        if (is_bool($y)) return $y ? '1' : '0';
        if (is_scalar($y)) return (string)$y;
        if (is_array($y)) {
            // ajuster selon ta structure (ex: ['category'=>'factures'])
            if (isset($y['category'])) return (string)$y['category'];
            if (isset($y['name'])) return (string)$y['name'];
            // fallback (évite Illegal offset type)
            return json_encode($y, JSON_UNESCAPED_UNICODE);
        }
        if (is_object($y)) {
            return method_exists($y, '__toString') ? (string)$y : get_class($y);
        }
        return (string)$y;
    }, $labels);

    // 3) Filtrer les paires vides (optionnel mais pratique)
    $cleanSamples = [];
    $cleanLabels  = [];
    foreach ($samples as $i => $text) {
        // on peut ignorer les textes ultra-courts
        if (trim($text) === '') continue;
        $cleanSamples[] = $text;
        $cleanLabels[]  = $labels[$i];
    }
    if (empty($cleanSamples)) {
        throw new \RuntimeException("Aucun sample valide après nettoyage");
    }

    // 4) Vectorisation + TF-IDF
    $this->vectorizer  = new TokenCountVectorizer(new WordTokenizer());
    $this->transformer = new TfIdfTransformer();
    $this->classifier  = new SVC(
        Kernel::LINEAR,   // souvent efficace en texte
        $cost = 1.0,
        $gamma = 1.0,
        $tolerance = 0.001,
        $cacheSize = 1000
    );

    $this->vectorizer->fit($cleanSamples);
    $this->vectorizer->transform($cleanSamples);
    $this->transformer->fit($cleanSamples);
    $this->transformer->transform($cleanSamples);

    // 5) Entraînement
    $this->classifier->train($cleanSamples, $cleanLabels);

    // 6) Mémoriser les classes entraînées (uniques)
    $this->trained_folders = array_values(array_unique($cleanLabels));

    return $this;
}

    // public function train(array $samples, array $labels) {
    //     $this->vectorizer = new TokenCountVectorizer(new WordTokenizer());
    //     $this->transformer = new TfIdfTransformer();
    //     $this->classifier = new SVC();

    //     // Transformation des données
    //     $this->vectorizer->fit($samples);
    //     $this->vectorizer->transform($samples);
    //     $this->transformer->fit($samples);
    //     $this->transformer->transform($samples);

    //     // Entraînement du modèle
    //     $this->classifier->train($samples, $labels);
    //     $this->trained_folders = $labels;

    //     return $this;
    // }

    public function saveModel(string $path) {
        $model_data = [
            'vectorizer' => $this->vectorizer,
            'transformer' => $this->transformer,
            'classifier' => $this->classifier,
            'trained_folders' => $this->trained_folders
        ];
        
        file_put_contents($path, serialize($model_data));
    }

    public function predict(string $text, array $availableFolders): ?object {
        if (empty($availableFolders)) {
            return null;
        }

        // Préparation des données
        $samples = [$text];
        $this->vectorizer->transform($samples);
        $this->transformer->transform($samples);

        // Prédiction simple (sans probabilités)
        $prediction = $this->classifier->predict($samples)[0];
        
        // Calcul des scores de similarité pour les dossiers disponibles
        $folderScores = [];
        foreach ($availableFolders as $folder) {
            // Calcul du score basé sur la similarité du texte avec le nom du dossier
            $similarity = $this->calculateSimilarity($text, $folder->nom);
            $folderScores[$folder->id] = $similarity;
        }

        // Retourne le dossier avec le score le plus élevé
        arsort($folderScores);
        $bestFolderId = array_key_first($folderScores);
        
        return array_values(array_filter($availableFolders, function($folder) use ($bestFolderId) {
            return $folder->id == $bestFolderId;
        }))[0] ?? null;
    }

    

    private function calculateSimilarity(string $text, string $folderName): float {
        $textWords = str_word_count(strtolower($text), 1);
        $folderWords = str_word_count(strtolower($folderName), 1);
        
        $commonWords = array_intersect($textWords, $folderWords);
        
        return count($commonWords) / (count($textWords) + count($folderWords));
    }
}
