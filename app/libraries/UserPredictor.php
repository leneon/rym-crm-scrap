<?php

use Phpml\Classification\SVC;
use Phpml\SupportVectorMachine\Kernel;
use Phpml\FeatureExtraction\TokenCountVectorizer;
use Phpml\FeatureExtraction\TfIdfTransformer;
use Phpml\Tokenization\WordTokenizer;

class UserPredictor {
    private $vectorizer;
    private $transformer;
    private $classifier;
    private $model_path;
    private $trained_users;

    public function __construct() {
        $this->model_path = dirname(dirname(__DIR__)) . '/public/models/user_classifier.dat';
        $this->loadModel();
    }

    public function loadModel() {
        if (file_exists($this->model_path)) {
            $model_data = unserialize(file_get_contents($this->model_path));
            $this->vectorizer = $model_data['vectorizer'];
            $this->transformer = $model_data['transformer'];
            $this->classifier = $model_data['classifier'];
            $this->trained_users = $model_data['trained_users'] ?? [];
        }
        // Si le modèle n'existe pas, on initialise juste les propriétés à null
    }

    public function predict(string $text, array $availableUsers, string $category, string $company): ?object {
        if (empty($availableUsers)) {
            return null;
        }

        // Combine le texte avec la catégorie et la société pour la prédiction
        $sample = $text . " " . $category . " " . $company;
        $samples = [$sample];

        // Transforme le texte pour la prédiction
        $this->vectorizer->transform($samples);
        $this->transformer->transform($samples);

        // Prédit l'ID de l'utilisateur
        $predictedUserId = $this->classifier->predict($samples)[0];

        // Trouve l'utilisateur correspondant parmi les disponibles
        foreach ($availableUsers as $user) {
            if ($user->idUtilisateur == $predictedUserId) {
                return $user;
            }
        }

        // Si l'utilisateur prédit n'est pas disponible, retourne le premier
        return $availableUsers[0];
    }

    public function train(array $samples, array $userIds): void {
        // Initialise les composants ML
        $this->vectorizer = new TokenCountVectorizer(new WordTokenizer());
        $this->transformer = new TfIdfTransformer();
        $this->classifier = new SVC(Kernel::RBF, 1.0, 3);

        // Prépare et transforme les données
        $this->vectorizer->fit($samples);
        $this->vectorizer->transform($samples);
        
        $this->transformer->fit($samples);
        $this->transformer->transform($samples);

        // Entraîne le modèle avec les IDs utilisateurs comme labels
        $this->classifier->train($samples, $userIds);

        // Les données sont sauvegardées via saveModel()
    }

    public function saveModel(string $path): void {
        $modelData = [
            'vectorizer' => $this->vectorizer,
            'transformer' => $this->transformer,
            'classifier' => $this->classifier,
            'trained_users' => $this->trained_users ?? []
        ];
        file_put_contents($path, serialize($modelData));
    }
}