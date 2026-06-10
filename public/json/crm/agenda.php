<?php
error_reporting(E_ERROR);
ini_set('display_errors', 0);

// Fonction pour renvoyer une réponse JSON
function sendJsonResponse($data, $statusCode = 200)
{
    header('Content-Type: application/json');
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

// Vérification de l'action demandée
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Traitement selon l'action
switch ($action) {
    case 'agenda':
        // Nous utilisons les données de démonstration fournies
        // Dans un système réel, vous les récupéreriez de votre base de données

        $disponibilites = [
            [
                "marge" => "",
                "idCommercial" => 605,
                "commercial" => "Jean-Marc DJOSSINOU",
                "email" => "jeanmarc.d@wbcc.fr",
                "date" => "Mercredi 21-05-2025",
                "horaire" => "09:00-12:00",
                "debutJ" => "09:00",
                "finJ" => "16:00",
                "heureFinPause" => "13:00",
                "batiment" => "",
                "escalier" => "",
                "duree" => 0,
                "distance" => null,
                "etage" => "",
                "adresse" => "",
                "haveRV" => 0,
                "couleur" => "#FF4C4C"
            ],
            // Ajout d'un troisième commercial pour plus de diversité
            [
                "marge" => "",
                "idCommercial" => 615,
                "commercial" => "Thomas DUBOIS",
                "email" => "thomas.d@wbcc.fr",
                "date" => "Jeudi 22-05-2025",
                "horaire" => "09:00-12:00",
                "debutJ" => "09:00",
                "finJ" => "17:00",
                "heureFinPause" => "13:00",
                "batiment" => "",
                "escalier" => "",
                "duree" => 0,
                "distance" => null,
                "etage" => "",
                "adresse" => "",
                "haveRV" => 0,
                "couleur" => "#2196F3"
            ],
            [
                "marge" => "",
                "idCommercial" => 605,
                "commercial" => "Jean-Marc DJOSSINOU",
                "email" => "jeanmarc.d@wbcc.fr",
                "date" => "Mercredi 21-05-2025",
                "horaire" => "13:00-16:00",
                "debutJ" => "09:00",
                "finJ" => "16:00",
                "heureFinPause" => "13:00",
                "batiment" => "",
                "escalier" => "",
                "duree" => 0,
                "distance" => null,
                "etage" => "",
                "adresse" => "",
                "haveRV" => 0,
                "couleur" => "#FF4C4C"
            ],
            [
                "marge" => "",
                "idCommercial" => 605,
                "commercial" => "Jean-Marc DJOSSINOU",
                "email" => "jeanmarc.d@wbcc.fr",
                "date" => "Jeudi 22-05-2025",
                "horaire" => "09:00-12:00",
                "debutJ" => "09:00",
                "finJ" => "16:00",
                "heureFinPause" => "13:00",
                "batiment" => "",
                "escalier" => "",
                "duree" => 0,
                "distance" => null,
                "etage" => "",
                "adresse" => "",
                "haveRV" => 0,
                "couleur" => "#FF4C4C"
            ],
            [
                "marge" => "",
                "idCommercial" => 605,
                "commercial" => "Jean-Marc DJOSSINOU",
                "email" => "jeanmarc.d@wbcc.fr",
                "date" => "Jeudi 22-05-2025",
                "horaire" => "13:00-16:00",
                "debutJ" => "09:00",
                "finJ" => "16:00",
                "heureFinPause" => "13:00",
                "batiment" => "",
                "escalier" => "",
                "duree" => 0,
                "distance" => null,
                "etage" => "",
                "adresse" => "",
                "haveRV" => 0,
                "couleur" => "#FF4C4C"
            ],
            [
                "marge" => "",
                "idCommercial" => 605,
                "commercial" => "Jean-Marc DJOSSINOU",
                "email" => "jeanmarc.d@wbcc.fr",
                "date" => "Vendredi 23-05-2025",
                "horaire" => "09:00-12:00",
                "debutJ" => "09:00",
                "finJ" => "16:00",
                "heureFinPause" => "13:00",
                "batiment" => "",
                "escalier" => "",
                "duree" => 0,
                "distance" => null,
                "etage" => "",
                "adresse" => "",
                "haveRV" => 0,
                "couleur" => "#FF4C4C"
            ],
            [
                "marge" => "",
                "idCommercial" => 605,
                "commercial" => "Jean-Marc DJOSSINOU",
                "email" => "jeanmarc.d@wbcc.fr",
                "date" => "Vendredi 23-05-2025",
                "horaire" => "13:00-16:00",
                "debutJ" => "09:00",
                "finJ" => "16:00",
                "heureFinPause" => "13:00",
                "batiment" => "",
                "escalier" => "",
                "duree" => 0,
                "distance" => null,
                "etage" => "",
                "adresse" => "",
                "haveRV" => 0,
                "couleur" => "#FF4C4C"
            ],
            [
                "marge" => "",
                "idCommercial" => 610,
                "commercial" => "Sophie MARTIN",
                "email" => "sophie.m@wbcc.fr",
                "date" => "Mercredi 21-05-2025",
                "horaire" => "09:00-12:00",
                "debutJ" => "09:00",
                "finJ" => "17:00",
                "heureFinPause" => "13:00",
                "batiment" => "",
                "escalier" => "",
                "duree" => 0,
                "distance" => null,
                "etage" => "",
                "adresse" => "",
                "haveRV" => 0,
                "couleur" => "#4CAF50"
            ],
            [
                "marge" => "",
                "idCommercial" => 610,
                "commercial" => "Sophie MARTIN",
                "email" => "sophie.m@wbcc.fr",
                "date" => "Mercredi 21-05-2025",
                "horaire" => "13:00-17:00",
                "debutJ" => "09:00",
                "finJ" => "17:00",
                "heureFinPause" => "13:00",
                "batiment" => "",
                "escalier" => "",
                "duree" => 0,
                "distance" => null,
                "etage" => "",
                "adresse" => "",
                "haveRV" => 0,
                "couleur" => "#4CAF50"
            ],
            [
                "marge" => "",
                "idCommercial" => 615,
                "commercial" => "Thomas DUBOIS",
                "email" => "thomas.d@wbcc.fr",
                "date" => "Jeudi 22-05-2025",
                "horaire" => "13:00-17:00",
                "debutJ" => "09:00",
                "finJ" => "17:00",
                "heureFinPause" => "13:00",
                "batiment" => "",
                "escalier" => "",
                "duree" => 0,
                "distance" => null,
                "etage" => "",
                "adresse" => "",
                "haveRV" => 0,
                "couleur" => "#2196F3"
            ],
            [
                "marge" => "",
                "idCommercial" => 615,
                "commercial" => "Thomas DUBOIS",
                "email" => "thomas.d@wbcc.fr",
                "date" => "Jeudi 22-05-2025",
                "horaire" => "13:00-17:00",
                "debutJ" => "09:00",
                "finJ" => "17:00",
                "heureFinPause" => "13:00",
                "batiment" => "",
                "escalier" => "",
                "duree" => 0,
                "distance" => null,
                "etage" => "",
                "adresse" => "",
                "haveRV" => 0,
                "couleur" => "#2196F3"
            ],
            [
                "marge" => "",
                "idCommercial" => 615,
                "commercial" => "Thomas DUBOIS",
                "email" => "thomas.d@wbcc.fr",
                "date" => "Jeudi 22-05-2025",
                "horaire" => "13:00-17:00",
                "debutJ" => "09:00",
                "finJ" => "17:00",
                "heureFinPause" => "13:00",
                "batiment" => "",
                "escalier" => "",
                "duree" => 0,
                "distance" => null,
                "etage" => "",
                "adresse" => "",
                "haveRV" => 0,
                "couleur" => "#2196F3"
            ],
            [
                "marge" => "",
                "idCommercial" => 615,
                "commercial" => "Thomas DUBOIS",
                "email" => "thomas.d@wbcc.fr",
                "date" => "Jeudi 22-05-2025",
                "horaire" => "13:00-17:00",
                "debutJ" => "09:00",
                "finJ" => "17:00",
                "heureFinPause" => "13:00",
                "batiment" => "",
                "escalier" => "",
                "duree" => 0,
                "distance" => null,
                "etage" => "",
                "adresse" => "",
                "haveRV" => 0,
                "couleur" => "#2196F3"
            ]
        ];

        // Renvoyer les disponibilités en JSON
        sendJsonResponse($disponibilites);
        break;

    case 'reserver':
        // Vérification des paramètres
        $idCommercial = isset($_POST['idCommercial']) ? intval($_POST['idCommercial']) : 0;
        $date = isset($_POST['date']) ? $_POST['date'] : '';
        $horaire = isset($_POST['horaire']) ? $_POST['horaire'] : '';

        if (!$idCommercial || empty($date) || empty($horaire)) {
            sendJsonResponse(['success' => false, 'message' => 'Paramètres manquants'], 400);
        }

        $response = [
            'success' => true,
            'message' => 'Créneau réservé avec succès',
            'data' => [
                'idCommercial' => $idCommercial,
                'date' => $date,
                'horaire' => $horaire,
                'reservationId' => mt_rand(1000, 9999)
            ]
        ];

        sendJsonResponse($response);
        break;

    default:
        // Action non reconnue
        sendJsonResponse(['success' => false, 'message' => 'Action non reconnue'], 400);
        break;
}
