<?php
header('Access-Control-Allow-Origin: *');
require_once "../../../app/config/config.php";
require_once "../../../app/libraries/Database.php";
require_once "../../../app/libraries/SMTP.php";
require_once "../../../app/libraries/PHPMailer.php";
require_once "../../../app/libraries/Role.php";
require_once "../../../app/libraries/Utils.php";
require_once "../../../app/libraries/Model.php";
require_once "../../../app/libraries/Database.php";
require_once "../../../app/models/Bien.php";
require_once "../../../app/models/ImmeubleGroup.php";


if ($_GET['action'] == "saveBien") {
    // Récupérer les données envoyées en JSON
    $inputData = json_decode(file_get_contents('php://input'), true);

    if (isset($inputData['typeBien'], $inputData['idQuestCampagneF'], $inputData['localisation'], $inputData['estVide'], $inputData['gerePar'], $inputData['souhaiteMandat'])) {

        // Récupérer les données envoyées
        $typeBien = $inputData['typeBien'];
        $data = [
            'idQuestCampagneF' => $inputData['idQuestCampagneF'],
            'localisation' => $inputData['localisation'],
            'estVide' => $inputData['estVide'],
            'gerePar' => $inputData['gerePar'],
            'souhaiteMandat' => $inputData['souhaiteMandat'],
            'satisfactionGestion' => $inputData['satisfactionGestion'] ?? null, // seulement pour Location et Vente
            'recevoirMandatLocation' => $inputData['recevoirMandatLocation'] ?? null, // seulement pour Location
            'recevoirMandatVente' => $inputData['recevoirMandatVente'] ?? null, // seulement pour Vente,
            'typeBien' => $typeBien
        ];

        // Vérifiez si la localisation est vide
        if (empty($data['localisation'])) {
            echo json_encode(['success' => false, 'message' => 'La localisation est obligatoire']);
            return;
        }

        // Log des données reçues pour le bien
        error_log("Données reçues pour l'enregistrement du bien: " . print_r($data, true));

        // Enregistrement en fonction du type de bien
        $insertId = null;
        if ($typeBien == 'Location') {
            $bienLocationModel = new Bien();
            $insertId = $bienLocationModel->save($data); // Enregistrer un bien en location
            error_log("Enregistrement du bien en location effectué. InsertId: " . $insertId);
        } elseif ($typeBien == 'Vente') {
            $bienVenteModel = new Bien();
            $insertId = $bienVenteModel->save($data); // Enregistrer un bien en vente
            error_log("Enregistrement du bien en vente effectué. InsertId: " . $insertId);
        }

        // Retourner la réponse en JSON
        if ($insertId) {
            error_log("Bien enregistré avec succès. Id: " . $insertId);
            echo json_encode(['success' => true, 'idBien' => $insertId]);
        } else {
            error_log("Erreur lors de l'enregistrement du bien, insertId non généré.");
            echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'enregistrement du bien']);
        }
    } else {
        error_log("Erreur: Données manquantes.");
        echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    }
}





// Récupérer tous les biens (Location et Vente)
if ($_GET['action'] == "getAllBiens") {
    // Récupérer les biens en Location
    $bienLocationModel = new Bien();
    $biensLocation = $bienLocationModel->getAllBien('Location');

    // Récupérer les biens en Vente
    $bienVenteModel = new Bien();
    $biensVente = $bienVenteModel->getAllBien('Vente');

    // Fusionner les deux tableaux de biens
    $allBiens = array_merge($biensLocation, $biensVente);

    echo json_encode(['biens' => $allBiens]);
}

// Récupérer un bien par son ID
if ($_GET['action'] == "getBienById") {
    $idBien = $_GET['idBien'];

    // Vérification dans les biens en Location
    $bienLocationModel = new Bien();
    $bienLocation = $bienLocationModel->getById($idBien);

    // Vérification dans les biens en Vente
    if (!$bienLocation) {
        $bienVenteModel = new Bien();
        $bienVente = $bienVenteModel->getById($idBien);
    }

    // Retourner le bien trouvé
    if ($bienLocation) {
        echo json_encode(['bien' => $bienLocation]);
    } elseif ($bienVente) {
        echo json_encode(['bien' => $bienVente]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Bien non trouvé']);
    }
}

// Mettre à jour un bien
if ($_GET['action'] == "updateBien") {
    $typeBien = $_POST['typeBien']; // 'Location' ou 'Vente'

    $data = [
        'idBien' => $_POST['idBien'],
        'localisation' => $_POST['localisation'],
        'estVide' => $_POST['estVide'],
        'gerePar' => $_POST['gerePar'],
        'souhaiteMandat' => $_POST['souhaiteMandat'],
        'satisfactionGestion' => $_POST['satisfactionGestion'] ?? null, // seulement pour Location et Vente
        'recevoirMandatLocation' => $_POST['recevoirMandatLocation'] ?? null, // seulement pour Location
        'recevoirMandatVente' => $_POST['recevoirMandatVente'] ?? null,
        'typeBien' => $typeBien // seulement pour Vente
    ];

    // Mise à jour du bien en fonction de son type
    if ($typeBien == 'Location') {
        $bienLocationModel = new Bien();
        $updateSuccess = $bienLocationModel->updateBien($data);
    } elseif ($typeBien == 'Vente') {
        $bienVenteModel = new Bien();
        $updateSuccess = $bienVenteModel->updateBien($data);
    }

    if ($updateSuccess) {
        echo json_encode(['success' => true, 'message' => 'Bien mis à jour avec succès']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erreur lors de la mise à jour du bien']);
    }
}



if ($_GET['action'] == "saveTravaux") {
    // Récupérer les données envoyées en JSON
    $inputData = json_decode(file_get_contents('php://input'), true);

    // Vérification des champs obligatoires
    if (isset($inputData['idQuestCampagneF'], $inputData['voteTravaux'])) {

        // Chargement du modèle
        require_once "../../../app/models/TravauxVotes.php";
        $travauxModel = new TravauxVotes();

        // Préparation des données
        $idQuestCampagneF = $inputData['idQuestCampagneF'];
        $voteTravaux = $inputData['voteTravaux'];
        $natureTravaux = isset($inputData['natureTravaux']) ? json_encode($inputData['natureTravaux']) : null;
        $autresTravaux = $inputData['autresTravaux'] ?? null;
        $dateVoteTravaux = $inputData['dateVoteTravaux'] ?? null;
        $travauxRealises = $inputData['travauxRealises'] ?? null;
        $commentaireTravaux = $inputData['commentaireTravaux'] ?? null;

        // Journaliser les données reçues
        error_log("Données reçues pour saveTravaux : " . print_r($inputData, true));

        // Enregistrer ou mettre à jour les travaux
        $saveSuccess = $travauxModel->saveTravauxVotes(
            $idQuestCampagneF,
            $voteTravaux,
            $natureTravaux,
            $autresTravaux,
            $dateVoteTravaux,
            $travauxRealises,
            $commentaireTravaux
        );

        // Réponse JSON
        if ($saveSuccess) {
            error_log("Travaux votés enregistrés avec succès pour idQuestCampagneF=$idQuestCampagneF");
            echo json_encode(['success' => true, 'message' => 'Travaux votés enregistrés avec succès']);
        } else {
            error_log("Erreur lors de l’enregistrement des travaux votés pour idQuestCampagneF=$idQuestCampagneF");
            echo json_encode(['success' => false, 'message' => 'Erreur lors de l’enregistrement des travaux votés']);
        }
    } else {
        error_log("Données manquantes pour saveTravaux : " . print_r($inputData, true));
        echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    }
}



if ($_GET['action'] == "saveImmeuble") {


    // Lecture des données envoyées depuis le front
    $inputData = json_decode(file_get_contents('php://input'), true);

    // Vérification des champs essentiels
    if (
        isset($inputData['adresse']) &&
        isset($inputData['codePostal']) &&
        isset($inputData['ville'])
    ) {
        // Préparation des données à sauvegarder
        $immeubleData = [
            'numeroImmeuble' => $inputData['numeroImmeuble'] ?? uniqid('IMM_'),
            'adresse' => trim($inputData['adresse']),
            'codePostal' => trim($inputData['codePostal']),
            'ville' => trim($inputData['ville']),
            'nomImmeubleSyndic' => $inputData['nomImmeubleSyndic'] ?? null,
            'departement' => $inputData['departement'] ?? null,
            'region' => $inputData['region'] ?? null,
            'pays' => $inputData['pays'] ?? null,
            'commentaire' => $inputData['commentaire'] ?? null,
            'idCreateur' => $inputData['idCreateur'] ?? null,
            'nomCreateur' => $inputData['nomCreateur'] ?? null,
            'etatImmeuble' => 1
        ];

        $idSyndic = $inputData['idSyndic'] ?? null;

        // Initialisation du modèle
        $immeubleModel = new ImmeubleGroup();

        try {
            // Enregistrer ou mettre à jour
            $immeubleModel->saveImmeuble($immeubleData, $idSyndic);

            error_log("Immeuble enregistré avec succès : " . print_r($immeubleData, true));

            echo json_encode([
                'success' => true,
                'message' => 'Immeuble enregistré avec succès',
                'data' => $immeubleData
            ]);
        } catch (Exception $e) {
            error_log("Erreur lors de l’enregistrement de l’immeuble : " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => 'Erreur lors de l’enregistrement : ' . $e->getMessage()
            ]);
        }
    } else {
        error_log("Données manquantes pour saveImmeuble : " . print_r($inputData, true));
        echo json_encode([
            'success' => false,
            'message' => 'Champs obligatoires manquants (adresse, codePostal, ville)'
        ]);
    }
}
