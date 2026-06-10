<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: *');
header('Access-Control-Allow-Methods: *');

require_once "../../app/config/config.php";
require_once "../../app/libraries/Database.php";

$db = new Database();

if (isset($_GET['action'])) {

    $action = $_GET['action'];

    if ($action == 'updateHistory') {
        $_POST = json_decode(file_get_contents('php://input'), true);
        // extract($_POST);
        $insert = false;
        foreach ($_POST as $key => $op) {
            extract($op);
            $search = getItemByGuid("wbccgroup_history_act", "numeroHistory", $numeroHistory);
            if ($search) {
            } else {
                //CREATE
                $db->query("INSERT INTO wbccgroup_history_act (numeroHistory, regarding, details, date, heure, typeName, responsableEnregistrement, auteurModification, auteur, editDate, createDate, adresseEmail) VALUES (:numeroHistory, :regarding, :details, :date, :heure, :typeName, :responsableEnregistrement, :auteurModification, :auteur, :editDate, :createDate, :adresseEmail)");
                $db->bind("numeroHistory", $numeroHistory, null);
                $db->bind("regarding", $regarding, null);
                $db->bind("details", $details, null);
                $db->bind("date", $date, null);
                $db->bind("heure", $heure, null);
                $db->bind("typeName", $typeName, null);
                $db->bind("responsableEnregistrement", $responsableEnregistrement, null);
                $db->bind("auteurModification", $auteurModification, null);
                $db->bind("auteur", $auteur, null);
                $db->bind("editDate", $editDate, null);
                $db->bind("createDate", $createDate, null);
                $db->bind("adresseEmail", $adresseEmail, null);
                if ($db->execute()) {
                    $insert = true;
                } else {
                    $insert = false;
                }
            }
        }
        if ($insert) {
            echo json_encode("History Update");
        } else {
            echo json_encode("Error History Update");
        }
    }
}

function getItemByGuid($nomTable, $col, $value)
{
    $db = new Database();
    $db->query("SELECT * FROM $nomTable WHERE $col = :numero");
    $db->bind("numero", $value, null);
    $data = $db->single();
    return $data;
}