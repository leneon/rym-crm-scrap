<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: *');
header('Access-Control-Allow-Methods: *');

require_once "../../app/config/config.php";
require_once "../../app/libraries/Database.php";
require_once "../../app/libraries/Model.php";
require_once "../../app/models/Historique.php";

$db = new Database();

if (isset($_GET['action'])) {

    $action = $_GET['action'];

    if ($action == "getHistorique") {
        $historiqueModel = new Historique();

        $filters = [];

        // if (isset($_GET['idCompanyF']) && $_GET['idCompanyF'] !== '') {
        //     $filters['idCompanyF'] = $_GET['idCompanyF'];
        // }


        // Filtre période: n'appliquer que si fourni (alignement avec Questionnaire)
        if (isset($_GET['dateStart']) && isset($_GET['dateEnd']) && $_GET['dateStart'] !== '' && $_GET['dateEnd'] !== '') {
            $filters['dateStart'] = $_GET['dateStart'];
            $filters['dateEnd'] = $_GET['dateEnd'];
        }

        $historique = $historiqueModel->getHistoriqueByUser($_GET['idUtilisateur'], $filters);
        echo json_encode(['success' => true, "result" => $historique]);
    }
}