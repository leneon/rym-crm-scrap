<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=UTF-8');
require_once "../../../app/config/config.php";
require_once "../../../app/libraries/Database.php";
require_once "../../../app/libraries/Utils.php";
require_once "../../../app/libraries/Model.php";
require_once "../../../app/models/Reunion.php";

if (isset($_GET['action'])) {
    $db = new Database();
    $Reunion = new Reunion();

    $action = $_GET['action'];

    if ($action === "getConfirmCoproprietaire") {
        $idImmeuble = $_GET['idImmeuble'] ?? null;
        $data = $Reunion->getConfirmCoproprietaire($idImmeuble);
        echo json_encode($data);
    }
}