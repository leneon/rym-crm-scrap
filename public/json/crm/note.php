<?php
header('Access-Control-Allow-Origin: *');
require_once "../../../app/config/config.php";
require_once "../../../app/libraries/Database.php";
require_once "../../../app/libraries/SMTP.php";
require_once "../../../app/libraries/PHPMailer.php";
require_once "../../../app/libraries/Role.php";
require_once "../../../app/libraries/Utils.php";
require_once "../../../app/libraries/Model.php";
require_once "../../../app/models/NoteGroup.php";

if (isset($_GET['action'])) {
    $db = new Database();
    $Note = new NoteGroup();

    $action = $_GET['action'];

    if ($action == "findById") {
        $id = $_GET['id'];
        $note = findItemByColumn("wbccgroup_note", "idNote", $id);

        echo json_encode($note);
    }

    if ($action == "saveNoteGroup") {
        try {
            // error_log("POST data: " . print_r($_POST, true));
            extract($_POST);
            $numero = date("YmdHis") . "$idContact$idCompany";
            if ($idNote == "0") {
                createNoteGroup($idCompany, $idContact, $idUtilisateurF, $auteur, $noteText, $plainText, 0, "", 0);
                echo json_encode("ok");
            } else {
                // Mise à jour d'une note existante
                $db->query("UPDATE wbccgroup_note SET noteText = :note, plainText = :plainText, editDate = :editDate 
                           WHERE idNote = :idNote");
                $db->bind(":note", $noteText);
                $db->bind(":plainText", $plainText);
                $db->bind(":editDate", date("Y-m-d H:i:s"));
                $db->bind(":idNote", $idNote);

                if ($db->execute()) {
                    echo json_encode("ok");
                } else {
                    echo json_encode("ko");
                }
            }
        } catch (Exception $e) {
            // error_log("Erreur dans saveNoteGroup: " . $e->getMessage());
            echo json_encode("error: " . $e->getMessage());
        }
    }

    if ($action == "getByIdCompany") {
        $idCompany = $_GET['idCompany'];
        $notes = $Note->getNoteByCompany($idCompany);
        // error_log("getByIdCompany: " . print_r($notes, true));
        echo json_encode($notes);
    }

    if ($action == "getByIdContact") {
        $idContact = $_GET['idContact'];
        $notes = $Note->getNoteByContact($idContact);
        // error_log("getByIdContact: " . print_r($notes, true));
        echo json_encode($notes);
    }
}
