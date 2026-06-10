<?php
header('Access-Control-Allow-Origin: *');
require_once "../../app/config/config.php";
require_once "../../app/libraries/Database.php";
require_once "../../app/libraries/SMTP.php";
require_once "../../app/libraries/PHPMailer.php";
require_once "../../app/libraries/Role.php";
require_once "../../app/libraries/Utils.php";

if (isset($_GET['action'])) {
    $db = new Database();

    $action = $_GET['action'];
    if ($action == "saveInterlocuteur") {
        extract($_POST);

        $db->query("SELECT * FROM wbcc_contact WHERE telContact = :telContact AND mobilePhone =:mobilePhone AND emailContact = :emailContact AND prenomContact LIKE :prenomContact AND nomContact LIKE :nomContact AND adresseContact LIKE :adresseContact LIMIT 1");
        $db->bind("telContact", $tel1, null);
        $db->bind("mobilePhone", $tel2, null);
        $db->bind("emailContact", $email, null);
        $db->bind("prenomContact", "%$prenom%", null);
        $db->bind("nomContact", "%$nom%", null);
        $db->bind("adresseContact", "%$adresse1%", null);

        $cntTrouv = $db->single();

        $idComp = "0";

        if ($cntTrouv == false) {
            $db->query("INSERT INTO wbcc_contact (numeroContact, civiliteContact, category,statutContact, fullName, departement, telContact, mobilePhone, emailContact, prenomContact, nomContact, codePostalContact, adresseContact, villeContact, businessState, businessCountryName, codePorte, batiment, etage,  source, referredBy, editDate, createDate) VALUES (:numeroContact, :civilite, :category, :statut, :fullName, :departement, :businessPhone, :mobilePhone, :businessEmail, :firstName, :lastName, :businessPostalCode, :businessLine1, :businessCity, :businessState, :businessCountryName,:codePorte, :batiment, :etage, :source, :referredBy, :editDate, :createDate)");

            $numeroContact = "CONTACT" . date("dmYHi") . (isset($idUser) ? $idUser : 0);
            $db->bind("numeroContact", $numeroContact, null);
            $db->bind("civilite", $civilite, null);
            $db->bind("category", $statut, null);
            $db->bind("statut", $statut, null);
            $db->bind("fullName", $prenom . " " . $nom, null);
            $db->bind("departement", $departement, null);
            $db->bind("businessPhone", $tel1, null);
            $db->bind("mobilePhone", $tel2, null);
            $db->bind("businessEmail", $email, null);
            $db->bind("firstName", $prenom, null);
            $db->bind("lastName", $nom, null);
            $db->bind("businessPostalCode", $codePostal, null);
            $db->bind("businessLine1", $adresse1, null);
            $db->bind("businessCity", $ville, null);
            $db->bind("businessState", $departement, null);
            $db->bind("businessCountryName", "FRANCE", null);
            $db->bind("codePorte", $porte, null);
            $db->bind("batiment", $batiment, null);
            $db->bind("etage", $etage, null);
            $db->bind("source", "Extranet", null);
            $db->bind("referredBy", "Extranet", null);
            $db->bind("editDate", date("d-M-Y H:i"), null);
            $db->bind("createDate", date("d-M-Y H:i"), null);

            if ($db->execute()) {
                $contact = findItemByColumn("wbcc_contact", "numeroContact", $numeroContact);
                if (isset($_GET['idCompany'])) {
                    $idComp = $_GET['idCompany'];
                    if ($idComp != "0") {
                        $cntComp =  $db->query("SELECT `wbcc_contact_company` WHERE `idContactF` = '$contact->idContact' AND `idCompanyF` = '$idComp'");
                        if ($cntComp == false) {
                            $db->query("INSERT INTO `wbcc_contact_company`(`idContactF`, `idCompanyF`, `numeroContactF`) VALUES ('$contact->idContact','$idComp','$numeroContact')");
                            $db->execute();
                        }
                    }
                }
                if ($idOP != '0') {
                    $suite = "";
                    if ($categoryCompany == "ARCHITECTE") {
                        $suite = "AND idContactF=idInterlocuteurArchi";
                    }
                    $db->query("SELECT * FROM  `wbcc_contact_opportunity`, wbcc_opportunity WHERE idOpportunityF=idOpportunity $suite LIMIT 1");
                    $cntInter = $db->single();
                    if ($cntInter) {
                        $db->query("DELETE FROM wbcc_contact_opportunity WHERE idOpportunityF=$idOP AND idContactF=$cntInter->idContactF");
                        $db->execute();
                    }

                    $cntComp =  $db->query("SELECT `wbcc_contact_opportunity` WHERE `idContactF` = '$contact->idContact' AND `idOpportunityF` = '$idOP'");
                    if ($cntComp == false) {
                        $db->query("INSERT INTO `wbcc_contact_opportunity`(`idContactF`, `idOpportunityF`) VALUES ('$contact->idContact','$idOP')");
                        $db->execute();
                        $db->query("UPDATE wbcc_opportunity SET idInterlocuteurArchi=$contact->idContact, interlocuteurArchi=:inter WHERE idOpportunity=$idOP");
                        $db->bind("inter", $contact->fullName);
                        $db->execute();
                    }
                }
                echo json_encode($contact);
            } else {
                echo json_encode("0");
            }
        } else {
            if (isset($_GET['idCompany'])) {
                if ($idComp != "0") {
                    $idComp = $_GET['idCompany'];
                    $db->query("SELECT * FROM  `wbcc_contact_company` WHERE `idContactF` = '$cntTrouv->idContact' AND `idCompanyF` = '$idComp' LIMIT 1");
                    $cntComp = $db->single();
                    if ($cntComp == false) {
                        $db->query("INSERT INTO `wbcc_contact_company`(`idContactF`, `idCompanyF`, `numeroContactF`) VALUES ('$cntTrouv->idContact','$idComp','$cntTrouv->numeroContact')");
                        $db->execute();
                    }
                }
            }
            if ($idOP != '0') {
                //Vérifier s'il ya un iterlocuteur 
                $suite = "";
                if ($categoryCompany == "ARCHITECTE") {
                    $suite = "AND idContactF=idInterlocuteurArchi";
                }
                $db->query("SELECT * FROM  `wbcc_contact_opportunity`, wbcc_opportunity WHERE idOpportunityF=idOpportunity $suite LIMIT 1");
                $cntInter = $db->single();
                if ($cntInter) {
                    $db->query("DELETE FROM wbcc_contact_opportunity WHERE idOpportunityF=$idOP AND idContactF=$cntInter->idContactF");
                    $db->execute();
                }

                $cntComp =  $db->query("SELECT `wbcc_contact_opportunity` WHERE `idContactF` = '$cntTrouv->idContact' AND `idOpportunityF` = '$idOP'");
                if ($cntComp == false) {
                    $db->query("INSERT INTO `wbcc_contact_opportunity`(`idContactF`, `idOpportunityF`) VALUES ($cntTrouv->idContact,$idOP)");
                    $db->execute();
                    $db->query("UPDATE wbcc_opportunity SET idInterlocuteurArchi=$cntTrouv->idContact, interlocuteurArchi=:inter WHERE idOpportunity=$idOP");
                    $db->bind("inter", $cntTrouv->fullName);
                    $db->execute();
                }
            }

            echo json_encode($cntTrouv);
        }
    }

    if ($action == "saveContactCompanyFromBD") {
        $_POST = json_decode(file_get_contents('php://input'), true);

        $insert = false;
        $create = false;
        foreach ($_POST as $key => $contact) {
            extract($contact);
            $c = findItemByColumn("wbcc_contact", "emailContact", $emailContact);
            if ($c == false) {
                $c = findItemByColumn("wbcc_contact", "telContact", $telContact);
            }
            if ($c == false) {
                $c = findItemByColumn("wbcc_contact", "telContact", $mobilePhone);
            }
            if ($c == false) {
                $c = findItemByColumn("wbcc_contact", "mobilePhone", $mobilePhone);
            }
            if ($c) {
                //UPDATE
                $db->query("UPDATE wbcc_contact SET civiliteContact=:civilite, prenomContact=:firstName, nomContact=:lastName,fullName=:fullName,mobilePhone=:mobilePhone,telContact =:businessPhone, emailContact=:businessEmail, category=:category,statutContact=:statut,departement=:departement,skype=:skype,  whatsapp =:whatsapp, commentaire=:commentaire, companyName=:companyName, adresseContact=:businessLine1, businessLine2=:businessLine2,codePostalContact=:businessPostalCode, villeContact=:businessCity, businessState=:businessState, businessCountryName=:businessCountryName, digicode1 = :digicode1,codePorte =:codePorte, batiment =:batiment, etage =:etage, source =:source, referredBy =:referredBy, editDate =:editDate,  jobTitle =:jobTitle WHERE idContact = :idContact");
                $db->bind("idContact", $c->idContact, null);
            } else {
                //CREATE
                $create = true;
                $numeroContact = "CON" . date("dmYHis") . $key . "5";
                $db->query("INSERT INTO wbcc_contact (numeroContact, civiliteContact, skype, whatsapp, commentaire, category,statutContact, companyName, fullName, departement, telContact, mobilePhone, emailContact, prenomContact, nomContact, codePostalContact, adresseContact, businessLine2, villeContact, businessState, businessCountryName,digicode1, codePorte, batiment, etage,  source, referredBy, editDate, createDate, jobTitle) VALUES (:numeroContact, :civilite, :skype, :whatsapp, :commentaire, :category, :statut, :companyName, :fullName, :departement, :businessPhone, :mobilePhone, :businessEmail, :firstName, :lastName, :businessPostalCode, :businessLine1, :businessLine2, :businessCity, :businessState, :businessCountryName,:digicode1,:codePorte, :batiment, :etage, :source, :referredBy, :editDate, :createDate, :jobTitle)");
                $db->bind("numeroContact", $numeroContact, null);
                $db->bind("createDate", date("Y-m-d H:i:s"), null);
            }
            $db->bind("civilite", isset($civiliteContact) ? $civiliteContact : "", null);
            $db->bind("skype", isset($skype) ? $skype : "", null);
            $db->bind("whatsapp", isset($whatsapp) ? $whatsapp : "", null);
            $db->bind("commentaire", isset($commentaire) ? $commentaire : "", null);
            $db->bind("category", isset($category) ? $category : "", null);
            $db->bind("statut", isset($statutContact) ? $statutContact : "", null);
            $db->bind("companyName", isset($companyName) ? $companyName : "", null);
            $db->bind("fullName", "$prenomContact $nomContact", null);
            $db->bind("departement", isset($departement) ? $departement : "", null);
            $db->bind("businessPhone", isset($telContact) ? $telContact : "", null);
            $db->bind("mobilePhone", isset($mobilePhone) ? $mobilePhone : "", null);
            $db->bind("businessEmail", isset($emailContact) ? $emailContact : "", null);
            $db->bind("firstName", isset($prenomContact) ? $prenomContact : "", null);
            $db->bind("lastName", isset($nomContact) ? $nomContact : "", null);
            $db->bind("businessPostalCode", isset($codePostalContact) ? $codePostalContact : "", null);
            $db->bind("businessLine1", isset($adresseContact) ? $adresseContact : "", null);
            $db->bind("businessLine2", isset($businessLine2) ? $businessLine2 : "", null);
            $db->bind("businessCity", isset($villeContact) ? $villeContact : "", null);
            $db->bind("businessState", isset($businessState) ? $businessState : "", null);
            $db->bind("businessCountryName", isset($businessCountryName) ? $businessCountryName : "", null);
            $db->bind("digicode1", isset($digicode1) ? $digicode1 : "", null);
            $db->bind("codePorte", isset($codePorte) ? $codePorte : "", null);
            $db->bind("batiment", isset($batiment) ? $batiment : "", null);
            $db->bind("etage", isset($etage) ? $etage : "", null);
            $db->bind("source", isset($source) ? $source : "", null);
            $db->bind("referredBy", isset($referredBy) ? $referredBy : "", null);
            $db->bind("editDate", date("Y-m-d H:i:s"), null);
            $db->bind("jobTitle", isset($jobTitle) ? $jobTitle : "", null);
            if ($db->execute()) {
                // $insert = true;
                if ($c) {
                } else {
                    $c = findItemByColumn("wbcc_contact", "numeroContact", $numeroContact);
                }
                if ($c) {
                    $company = findItemByColumn("wbcc_company", "name", $companyName);
                    if ($company && $c) {
                        $db->query("SELECT * FROM wbcc_contact_company WHERE idCompanyF =:idCompany AND idContactF =:idContact");
                        $db->bind("idCompany", $company->idCompany, null);
                        $db->bind("idContact", $c->idContact, null);
                        if ($db->single() == false) {
                            $db->query("INSERT INTO wbcc_contact_company (idCompanyF, idContactF) VALUES ( :idCompanyF, :idContactF)");
                            $db->bind("idCompanyF", $company->idCompany, null);
                            $db->bind("idContactF", $c->idContact, null);
                            if ($db->execute()) {
                                // $insert = true;
                            } else {
                                $insert = false;
                            }
                        }
                    }
                }
            } else {
                $insert = false;
            }
        }
        if ($insert) {
            echo json_encode("Contact Update");
        } else {
            echo json_encode("Error Contact Update");
        }
    }

    if ($action == "save") {
        $_POST = json_decode(file_get_contents('php://input'), true);
        extract($_POST);
        $c = false;

        if ($idContact != "" && $idContact != null && $idContact != "0") {
            $c = findItemByColumn("wbcc_contact", "idContact", $idContact);
        }
        if ($c == false && $emailContact != "" && $emailContact != null && $emailContact != "0") {
            $c = findItemByColumn("wbcc_contact", "emailContact", $emailContact);
        }
        if ($c == false && $telContact != null && $telContact != "0" && $telContact != "") {
            $c = findItemByColumn("wbcc_contact", "telContact", $telContact);
            if ($c == false) {
                $c = findItemByColumn("wbcc_contact", "mobilePhone", $telContact);
            }
        }
        if ($c) {
            $idContact = $c->idContact;
            //UPDATE
            $db->query("UPDATE wbcc_contact SET civiliteContact=:civilite, prenomContact=:firstName, nomContact=:lastName,fullName=:fullName,telContact =:businessPhone, emailContact=:businessEmail,statutContact=:statut, editDate =:editDate WHERE idContact = :idContact");
            $db->bind("idContact", $c->idContact, null);
        } else {
            //CREATE
            $create = true;
            $numeroContact = "CON" . date("dmYHis") . "$idUser";
            $db->query("INSERT INTO wbcc_contact (numeroContact, civiliteContact,statutContact,  fullName, telContact,  emailContact, prenomContact, nomContact,  editDate, createDate) VALUES (:numeroContact, :civilite, :statut, :fullName,  :businessPhone, :businessEmail, :firstName, :lastName,  :editDate, :createDate)");
            $db->bind("numeroContact", $numeroContact, null);
            $db->bind("createDate", date("Y-m-d H:i:s"), null);
        }
        $db->bind("civilite", $civiliteContact, null);
        $db->bind("statut", isset($statutContact) ? $statutContact : "", null);
        $db->bind("fullName", "$prenomContact $nomContact", null);
        $db->bind("businessPhone", isset($telContact) ? $telContact : "", null);
        $db->bind("businessEmail", isset($emailContact) ? $emailContact : "", null);
        $db->bind("firstName", isset($prenomContact) ? $prenomContact : "", null);
        $db->bind("lastName", isset($nomContact) ? $nomContact : "", null);
        $db->bind("editDate", date("Y-m-d H:i:s"), null);
        if ($db->execute()) {
            // $insert = true;
            if ($c) {
                $c = findItemByColumn("wbcc_contact", "idContact", $c->idContact);
            } else {
                $c = findItemByColumn("wbcc_contact", "numeroContact", $numeroContact);
            }

            if (isset($idCompany) && $idCompany != "0" && $idCompany != "" && $idCompany != null && $c) {
                $db->query("SELECT * FROM `wbcc_contact_company` WHERE `idContactF` = $c->idContact AND `idCompanyF` = $idCompany LIMIT 1");
                $cntComp = $db->single();
                if ($cntComp == false) {
                    $db->query("INSERT INTO `wbcc_contact_company`(`idContactF`, `idCompanyF`) VALUES ('$c->idContact','$idCompany')");
                    $db->execute();
                }
            }
            echo json_encode($c);
        } else {
            echo json_encode("0");
        }
    }

    if ($action == "deleteContactCompany") {
        $_POST = json_decode(file_get_contents('php://input'), true);
        extract($_POST);
        $db->query("DELETE FROM wbcc_contact_company WHERE idContactF = :idContact AND idCompanyF=:idCompany ");
        $db->bind("idCompany", $idCompany, null);
        $db->bind("idContact", $idContact, null);
        $db->execute();
        echo json_encode("1");
    }



    if ($action == "liste") {
        // $db->query("SELECT * FROM jwbccfr_compte, jwbccfr_utilisateur, jwbccfr_pays WHERE idPaysF = idPays AND idCompteF = idCompte AND etatCompte=1 AND editDate LIKE '$date%'");
        $db->query("SELECT * FROM wbcc_contact WHERE etatContact = 1");
        $data = $db->resultSet();
        echo json_encode($data);
    }

    if ($action == "listeByidCompany") {
        $idCompany = $_GET['idCompany'];
        $db->query("SELECT * FROM wbcc_contact, wbcc_company, wbcc_contact_company  WHERE idContact=idContactF AND idCompany=idCompanyF AND idCompany = $idCompany");
        $data = $db->resultSet();
        foreach ($data as $key => $value) {
            $value->index = $key + 1;
        }
        echo json_encode($data);
    }

    if ($action == "listeByidOpp") {
        $idCompany = $_GET['idOpp'];
        $db->query("SELECT * FROM wbcc_contact, wbcc_opportunity, wbcc_contact_opportunity  WHERE idContact=idContactF AND idOpportunity=idOpportunityF AND idOpportunity = $idCompany");
        $data = $db->resultSet();
        echo json_encode($data);
    }

    if ($action == "listeByidApp") {
        $idApp = $_GET['idApp'];
        $db->query("SELECT * FROM wbcc_contact,  wbcc_appartement_contact  WHERE idContact=idContactF AND idAppartementF = $idApp");
        $data = $db->resultSet();
        echo json_encode($data);
    }

    if ($action == "update") {
        $_POST = json_decode(file_get_contents('php://input'), true);
        // echo json_encode($_POST);
        //extract($_POST);

        $insert = false;
        $create = false;
        foreach ($_POST as $key => $contact) {
            extract($contact);
            $c = findItemByColumn("wbcc_contact", "idContact", $idContact);
            if ($c) {
                //UPDATE
                $db->query("UPDATE wbcc_contact SET numerocontact=:numeroContact,civiliteContact=:civilite, prenomContact=:firstName, nomContact=:lastName,fullName=:fullName,mobilePhone=:mobilePhone,telContact =:businessPhone, emailContact=:businessEmail, category=:category,statutContact=:statut,departement=:departement,skype=:skype,  whatsapp =:whatsapp, commentaire=:commentaire, companyName=:companyName, adresseContact=:businessLine1, businessLine2=:businessLine2,codePostalContact=:businessPostalCode, villeContact=:businessCity, businessState=:businessState, businessCountryName=:businessCountryName, digicode1 = :digicode1,codePorte =:codePorte, batiment =:batiment, etage =:etage, source =:source, referredBy =:referredBy, editDate =:editDate, createDate =:createDate, jobTitle =:jobTitle WHERE idContact = :idContact");
                $db->bind("idContact", $idContact, null);
            } else {
                $c = findItemByColumn("wbcc_contact", "numeroContact", $numeroContact);
                if ($c) {
                    //UPDATE
                    $db->query("UPDATE wbcc_contact SET numerocontact=:numeroContact,civiliteContact=:civilite, prenomContact=:firstName, nomContact=:lastName,fullName=:fullName,mobilePhone=:mobilePhone,telContact =:businessPhone, emailContact=:businessEmail, category=:category,statutContact=:statut,departement=:departement,skype=:skype,  whatsapp =:whatsapp, commentaire=:commentaire, companyName=:companyName, adresseContact=:businessLine1, businessLine2=:businessLine2,codePostalContact=:businessPostalCode, villeContact=:businessCity, businessState=:businessState, businessCountryName=:businessCountryName, digicode1 = :digicode1,codePorte =:codePorte, batiment =:batiment, etage =:etage, source =:source, referredBy =:referredBy, editDate =:editDate, createDate =:createDate, jobTitle =:jobTitle WHERE numeroContact = :numeroContact");
                } else {
                    //CREATE
                    $create = true;
                    $db->query("INSERT INTO wbcc_contact (numeroContact, civiliteContact, skype, whatsapp, commentaire, category,statutContact, companyName, fullName, departement, telContact, mobilePhone, emailContact, prenomContact, nomContact, codePostalContact, adresseContact, businessLine2, villeContact, businessState, businessCountryName,digicode1, codePorte, batiment, etage,  source, referredBy, editDate, createDate, jobTitle) VALUES (:numeroContact, :civilite, :skype, :whatsapp, :commentaire, :category, :statut, :companyName, :fullName, :departement, :businessPhone, :mobilePhone, :businessEmail, :firstName, :lastName, :businessPostalCode, :businessLine1, :businessLine2, :businessCity, :businessState, :businessCountryName,:digicode1,:codePorte, :batiment, :etage, :source, :referredBy, :editDate, :createDate, :jobTitle)");
                }
            }
            $db->bind("numeroContact", $numeroContact, null);
            $db->bind("civilite", $civiliteContact, null);
            $db->bind("skype", $skype, null);
            $db->bind("whatsapp", $whatsapp, null);
            $db->bind("commentaire", $commentaire, null);
            $db->bind("category", $category, null);
            $db->bind("statut", $statutContact, null);
            $db->bind("companyName", $companyName, null);
            $db->bind("fullName", $fullName, null);
            $db->bind("departement", $departement, null);
            $db->bind("businessPhone", $telContact, null);
            $db->bind("mobilePhone", $mobilePhone, null);
            $db->bind("businessEmail", $emailContact, null);
            $db->bind("firstName", $prenomContact, null);
            $db->bind("lastName", $nomContact, null);
            $db->bind("businessPostalCode", $codePostalContact, null);
            $db->bind("businessLine1", $adresseContact, null);
            $db->bind("businessLine2", $businessLine2, null);
            $db->bind("businessCity", $villeContact, null);
            $db->bind("businessState", $businessState, null);
            $db->bind("businessCountryName", $businessCountryName, null);
            $db->bind("digicode1", $digicode1, null);
            $db->bind("codePorte", $codePorte, null);
            $db->bind("batiment", $batiment, null);
            $db->bind("etage", $etage, null);
            $db->bind("source", $source, null);
            $db->bind("referredBy", $referredBy, null);
            $db->bind("editDate", $editDate, null);
            $db->bind("createDate", $createDate, null);
            $db->bind("jobTitle", $jobTitle, null);
            if ($db->execute()) {
                $insert = true;
                if ($c) {
                } else {
                    $c = findItemByColumn("wbcc_contact", "numeroContact", $numeroContact);
                }
                if ($create && $c && $c->jobTitle != null && $c->jobTitle != "" && (strstr(strtolower($c->jobTitle), "wbcc"))) {
                    //SEARCH IF USER HAS ACCOUNT
                    $user = findItemByColumn("wbcc_utilisateur", "idContactF", $c->idContact);
                    if ($user) {
                    } else {
                        //CREATE ACCOUNT
                        $token = md5(uniqid(rand(), true));
                        $param = $c->emailContact . "~" . $token;
                        $pass = "";
                        $possible = "0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ";
                        $i = 0;
                        while ($i < 8) {
                            $char = substr($possible, mt_rand(0, strlen($possible) - 1), 1);
                            if (!strstr($pass, $char)) {
                                $pass .= $char;
                                $i++;
                            }
                        }
                        //GET ID ROLE GESTIONNAIRE - COMMERCIAL - EXPERT
                        if ($c->jobTitle != null && $c->jobTitle != "" && strstr(strtolower($c->jobTitle), "commercial wbcc")) {
                            $idRole = 5;
                        } else {
                            if ($c->jobTitle != null && $c->jobTitle != "" && strstr(strtolower($c->jobTitle), "gestionnaire wbcc")) {
                                $idRole = 3;
                            } else {
                                if ($c->jobTitle != null && $c->jobTitle != "" && strstr(strtolower($c->jobTitle), "expert wbcc")) {
                                    $idRole = 4;
                                }
                            }
                        }
                        if ($c->emailContac != null && $c->emailContac != "") {
                            $db->query("INSERT INTO wbcc_utilisateur(login,mdp,email,role,etatUser,firstConnection,idContactF, token) 
                            VALUES (:email,:password,:email, :idRoleF, :etat, :firstConnection, :idContactF, :token)");
                            $db->bind("email", $c->emailContact, null);
                            $db->bind("password", sha1($pass), null);
                            $db->bind("idRoleF", $idRole, null);
                            $db->bind("idContactF", $c->idContact, null);
                            $db->bind("token", $token, null);
                            $db->bind("etat", 1, null);
                            $db->bind("firstConnection", 0, null);
                            if ($db->execute()) {
                                $db->query("UPDATE  wbcc_contact SET isUser=:isUser WHERE idContact=:idContact");
                                $db->bind("isUser", "1", null);
                                $db->bind("idContact", $c->idContact, null);
                                if ($db->execute()) {
                                    //MAIL inform create
                                    $subject = "Mail de confirmation de création de compte";
                                    $body = "Bonjour $c->civiliteContact $c->fullName,
                                            <br><br>Votre compte d'utilisateur vient d'être créé sur <b>WBCC ASSISTANCE EXTRANET : www.extranet.wbcc.fr </b><br><br>
                                        
                                            Pour terminer votre inscription, veuillez confirmer votre adresse e-mail en suivant ce lien : <br>
                                            <b><a href='" . URLROOT . "/Home/confirm/$param'>TERMINER VOTRE INSCRIPTION</a></b> <br><br>
                                            Merci de confirmer votre adresse e-mail, sans quoi votre inscription sera incomplète. <br><br>

                                            Information de connexion :<br>
                                            <u><b>Login</u> :</b> $c->emailContact<br>
                                            <u><b>Mot de passe</u> :</b> $pass

                                            <br><br><br>
                                            Veuillez ne pas répondre à ce message envoyé automatiquement pour votre information.  <br><br>
                                            Email envoyé depuis l'extranet de WBCC par <br>
                                            <b> WBCC ASSISTANCE </b>
                                            <br><br>Pour toutes question ou demande techniques, merci de contacter :
                                            <br><b>Tel : 09 80 08 44 84 
                                            <br>Email : supportdev@wbcc.fr</b>
                                            ";
                                    $r = new Role();
                                    if ($r::mailOnServer($c->emailContact, $subject, $body)) {
                                        $insert = true;
                                    } else {
                                        $insert = false;
                                    }
                                } else {
                                    $insert = false;
                                }
                            } else {
                                $insert = false;
                            }
                        }
                    }
                }
            } else {
                $insert = false;
            }
        }
        if ($insert) {
            echo json_encode("Contact Update");
        } else {
            echo json_encode("Error Contact Update");
        }
    }

    if ($action == "saveContact") {
        extract($_POST);

        $db->query("SELECT * FROM wbcc_contact WHERE telContact = :telContact AND mobilePhone =:mobilePhone AND emailContact = :emailContact AND prenomContact LIKE :prenomContact AND nomContact LIKE :nomContact AND adresseContact LIKE :adresseContact LIMIT 1");
        $db->bind("telContact", $tel1, null);
        $db->bind("mobilePhone", $tel2, null);
        $db->bind("emailContact", $email, null);
        $db->bind("prenomContact", "%$prenom%", null);
        $db->bind("nomContact", "%$nom%", null);
        $db->bind("adresseContact", "%$adresse1%", null);

        $cntTrouv = $db->single();

        $idComp = "0";

        if ($cntTrouv == false) {
            $db->query("INSERT INTO wbcc_contact (numeroContact, civiliteContact, category,statutContact, fullName, departement, telContact, mobilePhone, emailContact, prenomContact, nomContact, codePostalContact, adresseContact, villeContact, businessState, businessCountryName, codePorte, batiment, etage,  source, referredBy, editDate, createDate) VALUES (:numeroContact, :civilite, :category, :statut, :fullName, :departement, :businessPhone, :mobilePhone, :businessEmail, :firstName, :lastName, :businessPostalCode, :businessLine1, :businessCity, :businessState, :businessCountryName,:codePorte, :batiment, :etage, :source, :referredBy, :editDate, :createDate)");

            $numeroContact = "CONTACT" . date("dmYHi") . (isset($idUser) ? $idUser : 0);
            $db->bind("numeroContact", $numeroContact, null);
            $db->bind("civilite", $civilite, null);
            $db->bind("category", $statut, null);
            $db->bind("statut", $statut, null);
            $db->bind("fullName", $prenom . " " . $nom, null);
            $db->bind("departement", $departement, null);
            $db->bind("businessPhone", $tel1, null);
            $db->bind("mobilePhone", $tel2, null);
            $db->bind("businessEmail", $email, null);
            $db->bind("firstName", $prenom, null);
            $db->bind("lastName", $nom, null);
            $db->bind("businessPostalCode", $codePostal, null);
            $db->bind("businessLine1", $adresse1, null);
            $db->bind("businessCity", $ville, null);
            $db->bind("businessState", $departement, null);
            $db->bind("businessCountryName", "FRANCE", null);
            $db->bind("codePorte", $porte, null);
            $db->bind("batiment", $batiment, null);
            $db->bind("etage", $etage, null);
            $db->bind("source", "Extranet", null);
            $db->bind("referredBy", "Extranet", null);
            $db->bind("editDate", date("d-M-Y H:i"), null);
            $db->bind("createDate", date("d-M-Y H:i"), null);

            if ($db->execute()) {
                $contact = findItemByColumn("wbcc_contact", "numeroContact", $numeroContact);
                if (isset($_GET['idCompany'])) {
                    $idComp = $_GET['idCompany'];
                    if ($idComp != "0") {
                        $cntComp =  $db->query("SELECT `wbcc_contact_company` WHERE `idContactF` = '$contact->idContact' AND `idCompanyF` = '$idComp'");
                        if ($cntComp == false) {
                            $db->query("INSERT INTO `wbcc_contact_company`(`idContactF`, `idCompanyF`, `numeroContactF`) VALUES ('$contact->idContact','$idComp','$numeroContact')");
                            $db->execute();
                        }
                    }
                }
                echo json_encode($contact);
            } else {
                echo json_encode("0");
            }
        } else {
            if (isset($_GET['idCompany'])) {
                if ($idComp != "0") {
                    $idComp = $_GET['idCompany'];
                    $db->query("SELECT * FROM  `wbcc_contact_company` WHERE `idContactF` = '$cntTrouv->idContact' AND `idCompanyF` = '$idComp' LIMIT 1");
                    $cntComp = $db->single();
                    if ($cntComp == false) {
                        $db->query("INSERT INTO `wbcc_contact_company`(`idContactF`, `idCompanyF`, `numeroContactF`) VALUES ('$cntTrouv->idContact','$idComp','$cntTrouv->numeroContact')");
                        $db->execute();
                    }
                }
            }

            echo json_encode($cntTrouv);
        }
    }

    if ($action == 'updateContactOpportunity') {
        $_POST = json_decode(file_get_contents('php://input'), true);
        extract($_POST);
        $insert = false;
        foreach ($_POST as $key => $ContactOp) {
            extract($ContactOp);
            $db->query("SELECT * FROM wbcc_contact_opportunity WHERE numeroOpportunityF =:numeroOpportunityF AND numeroContactF =:numeroContactF LIMIT 1");
            $db->bind("numeroOpportunityF", $numeroOpportunity, null);
            $db->bind("numeroContactF", $numeroContact, null);
            if ($db->single() == false) {
                $opportunity = findItemByColumn("wbcc_opportunity", "numeroOpportunity", $numeroOpportunity);
                $contact = findItemByColumn("wbcc_contact", "numeroContact", $numeroContact);
                if ($opportunity  && $contact) {
                    $db->query("SELECT * FROM wbcc_contact_opportunity WHERE idOpportunityF =:idOpportunity AND idContactF =:idContact LIMIT 1");
                    $db->bind("idContact", $contact->idContact, null);
                    $db->bind("idOpportunity",  $opportunity->idOpportunity, null);
                    if ($db->single() == false) {
                        $db->query("INSERT INTO wbcc_contact_opportunity (numeroOpportunityF, numeroContactF, idContactF, idOpportunityF) VALUES (:numeroOpportunity,:numeroContact, :idContactF, :idOpportunityF)");
                        $db->bind("numeroContact", $numeroContact, null);
                        $db->bind("numeroOpportunity", $numeroOpportunity, null);
                        $db->bind("idContactF", $contact->idContact, null);
                        $db->bind("idOpportunityF", $opportunity->idOpportunity, null);
                        if ($db->execute()) {
                            $insert = true;
                        } else {
                            $insert = false;
                        }
                    }
                }
            }
        }
        if ($insert) {
            echo json_encode("ContactOp Update");
        } else {
            echo json_encode("Error ContactOp Update");
        }
    }

    if ($action == "find") {
        $tab = [];
        $idContact = $_GET['id'];
        $db->query("SELECT * FROM wbcc_contact WHERE idContact = $idContact");
        $contact = $db->single();

        if (empty($contact)) {
            echo json_encode("null");
        } else {
            echo json_encode($contact);
        }
    }

    if ($action == "findByEmail") {
        $tab = [];
        $email = $_GET['email'];
        $db->query("SELECT * FROM wbcc_contact WHERE emailContact = '$email' AND etatContact=1");
        $contact = $db->single();

        if (empty($contact)) {
            echo json_encode("0");
        } else {
            echo json_encode($contact->idContact);
        }
    }

    if ($action == 'updateContactCompany') {
        $_POST = json_decode(file_get_contents('php://input'), true);
        $insert = false;
        foreach ($_POST as $key => $contactCompany) {
            extract($contactCompany);
            $db->query("SELECT * FROM wbcc_contact_company WHERE numeroContactF =:numeroContactF AND numeroCompanyF =:numeroCompanyF");
            $db->bind("numeroContactF", $numeroContact, null);
            $db->bind("numeroCompanyF", $numeroCompany, null);
            if ($db->single() == false) {
                $contact = findItemByColumn("wbcc_contact", "numeroContact", $numeroContact);
                $company = findItemByColumn("wbcc_company", "numeroCompany", $numeroCompany);
                $db->query("SELECT * FROM wbcc_contact_company WHERE idCompanyF =:idCompany AND idContactF =:idContact");
                $db->bind("idCompany", $company->idCompany, null);
                $db->bind("idContact", $contact->idContact, null);
                if ($db->single() == false) {
                    if ($contact != false  && $company != false) {
                        $db->query("INSERT INTO wbcc_contact_company (numeroContactF, numeroCompanyF, idCompanyF, idContactF) VALUES (:numeroContact, :numeroCompany, :idCompanyF, :idContactF)");
                        $db->bind("numeroCompany", $numeroCompany, null);
                        $db->bind("numeroContact", $numeroContact, null);
                        $db->bind("idCompanyF", $company->idCompany, null);
                        $db->bind("idContactF", $contact->idContact, null);

                        if ($db->execute()) {
                            $insert = true;
                        } else {
                            $insert = false;
                        }
                    }
                }
            }
        }
        if ($insert) {
            echo json_encode("ContactCompany Update");
        } else {
            echo json_encode("Error ContactCompany Update");
        }
    }

    if ($action == 'updateContactCompanyPersonnel') {
        $_POST = json_decode(file_get_contents('php://input'), true);
        $insert = false;
        foreach ($_POST as $key => $contactCompany) {
            extract($contactCompany);
            if ($isPersonnal == "1") {
                $db->query("UPDATE wbcc_contact SET isPersonnel = 1  WHERE idContact = :idContact OR numeroContact = :numeroContact");
                $db->bind("idContact", $idContact, null);
                $db->bind("numeroContact", $numeroContact, null);
                if ($db->execute()) {
                } else {
                    $insert = false;
                }
            }
        }
        if ($insert) {
            echo json_encode("ContactCompany Update");
        } else {
            echo json_encode("Error ContactCompany Update");
        }
    }

    if ($action == "createCompte") {
        $_POST = json_decode(file_get_contents('php://input'), true);
        $insert = false;
        foreach ($_POST as $key => $contact) {
            extract($contact);
            if (($statutContact != null && $statutContact != "")) {
                $c = findItemByColumn("wbcc_contact", "idContact", $idContact);
                if ($c) {
                } else {
                    $c = findItemByColumn("wbcc_contact", "numeroContact", $numeroContact);
                }
                if ($c) {
                    //SEARCH IF USER HAS ACCOUNT
                    $user = findItemByColumn("wbcc_utilisateur", "idContactF", $c->idContact);
                    if ($user) {
                    } else {
                        //CREATE ACCOUNT
                        $token = md5(uniqid(rand(), true));
                        $param = $c->emailContact . "~" . $token;
                        $pass = "";
                        $possible = "0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ";
                        $i = 0;
                        while ($i < 8) {
                            $char = substr($possible, mt_rand(0, strlen($possible) - 1), 1);
                            if (!strstr($pass, $char)) {
                                $pass .= $char;
                                $i++;
                            }
                        }
                        //GET ID ROLE GESTIONNAIRE - COMMERCIAL - COPRO - OCCUPANT - INTERVENANT DO - DO PARTICULIER
                        if ($c->jobTitle != null && $c->jobTitle != "" && strstr(strtolower($c->jobTitle), "commercial wbcc")) {
                            $idRole = 5;
                        } else {
                            if ($c->jobTitle != null && $c->jobTitle != "" && strstr(strtolower($c->jobTitle), "gestionnaire wbcc")) {
                                $idRole = 3;
                            } else {
                                if ($c->jobTitle != null && $c->jobTitle != "" && strstr(strtolower($c->jobTitle), "expert wbcc")) {
                                    $idRole = 4;
                                } else {
                                    if ($c->statutContact != null && $c->statutContact != "" && strstr(strtolower($c->statutContact), "artisan")) {
                                        $idRole = 6;
                                    } else {
                                        if ($c->statutContact != null && $c->statutContact != "" && strstr(strtolower($c->statutContact), "referent")) {
                                            $idRole = 13;
                                        } else {
                                            if ($c->statutContact != null && $c->statutContact != "" && strstr(strtolower($c->statutContact), "particulier")) {
                                                $idRole = 16;
                                            } else {
                                                if ($c->statutContact != null && $c->statutContact != "" &&  strstr(strtolower($c->statutContact), "dirigeant")) {
                                                    $idRole = 13;
                                                } else {
                                                    if ($c->statutContact != null && $c->statutContact != "" &&  strstr(strtolower($c->statutContact), "responsable")) {
                                                        $idRole = 14;
                                                    } else {
                                                        if ($c->statutContact != null && $c->statutContact != "" && (strstr(strtolower($c->statutContact), "salarie") || strstr(strtolower($c->statutContact), "gardien"))) {
                                                            $idRole = 15;
                                                        } else {
                                                            if ($c->statutContact != null && $c->statutContact != "" && (strstr(strtolower($c->statutContact), "coproprietaire non ocupant") || strstr(strtolower($c->statutContact), "pno") || strtolower($c->statutContact) == "proprietaire")) {
                                                                $idRole = 22;
                                                            } else {
                                                                if ($c->statutContact != null && $c->statutContact != "" &&  (strstr(strtolower($c->statutContact), "locataire") || strstr(strtolower($c->statutContact), "coproprietaire ocupant"))) {
                                                                    $idRole = 21;
                                                                } else {
                                                                    if ($c->statutContact != null && $c->statutContact != "" &&  strstr(strtolower($c->statutContact), "architecte")) {
                                                                        $idRole = 33;
                                                                    } else {
                                                                    }
                                                                }
                                                            }
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }

                        $db->query("INSERT INTO wbcc_utilisateur(login,mdp,email,role,etatUser,firstConnection,idContactF, token) 
                                    VALUES (:email,:password,:email, :idRoleF, :etat, :firstConnection, :idContactF, :token)");
                        $db->bind("email", $c->emailContact, null);
                        $db->bind("password", sha1($pass), null);
                        $db->bind("idRoleF", $idRole, null);
                        $db->bind("idContactF", $c->idContact, null);
                        $db->bind("token", $token, null);
                        $db->bind("etat", 1, null);
                        $db->bind("firstConnection", 0, null);
                        if ($db->execute()) {
                            $db->query("UPDATE  wbcc_contact SET isUser=:isUser, isPersonnel=1 WHERE idContact=:idContact");
                            $db->bind("isUser", "1", null);
                            $db->bind("idContact", $c->idContact, null);
                            if ($db->execute()) {
                                //MAIL inform create
                                $subject = "Mail de confirmation de création de compte";
                                $body = "Bonjour $c->civiliteContact $c->fullName,
                                        <br><br>Votre compte d'utilisateur vient d'être créé sur <b>WBCC ASSISTANCE EXTRANET : www.extranet.wbcc.fr </b><br><br>
                                    
                                        Pour terminer votre inscription, veuillez confirmer votre adresse e-mail en suivant ce lien : <br>
                                        <b><a href='" . URLROOT . "/Home/confirm/$param'>TERMINER VOTRE INSCRIPTION</a></b> <br><br>
                                        Merci de confirmer votre adresse e-mail, sans quoi votre inscription sera incomplète. <br><br>

                                        Information de connexion :<br>
                                        <u><b>Login</u> :</b> $c->emailContact<br>
                                        <u><b>Mot de passe</u> :</b> $pass

                                        <br><br><br>
                                        Veuillez ne pas répondre à ce message envoyé automatiquement pour votre information.  <br><br>
                                        Email envoyé depuis l'extranet de WBCC par <br>
                                        <b> WBCC ASSISTANCE </b>
                                        <br><br>Pour toutes question ou demande techniques, merci de contacter :
                                        <br><b>Tel : 09 80 08 44 84 
                                        <br>Email : support@wbcc.fr</b>
                                        ";
                                $r = new Role();
                                if ($r::mailOnServer($c->emailContact, $subject, $body)) {
                                    $insert = true;
                                } else {
                                    $insert = false;
                                }
                            } else {
                                $insert = false;
                            }
                        } else {
                            $insert = false;
                        }
                    }
                }
            }
        }
        if ($insert) {
            echo json_encode("Compte Created");
        } else {
            echo json_encode("Error Create Compte");
        }
    }

    if ($action == "saveContactApp") {


        extract($_POST);

        $contacModel = new Contact();
        $immModel = new Immeuble();

        $numeroApp = 'APP' . date("dmYHis") . $idUser;
        $numeroContact = 'CON' . date("dmYHis") . $idUser;

        // $appartement = $immModel->saveAppartement("0", $numeroApp, $lot, $batiment, $escalier, $etage, $codePorte, $idImmeuble, $prenom . " " . $nom, "", "", $adresse, $codePostal, $ville);

        // $contact = $contacModel->saveContact("0", $numeroContact, $civilite, $prenom, $nom, $email, $tel, $statut, $adresse, $codePostal, $ville, $whatsapp, $codePorte, $batiment, $etage);

        // $appcont = $contacModel->saveContactAppertement($contact->idContact, $appartement->idApp);

        echo json_encode($contact);
    }

    if ($action == "getPersonnelCompany") {
        $id = $_GET['id'];

        $db->query("SELECT * FROM wbcc_contact, wbcc_contact_company WHERE idContact = idContactF AND idCompanyF = $id ");
        $contact["data"] = $db->resultSet();
        echo json_encode($contact);
    }

    if ($action == "updateIdCommercial") {

        $db->query("SELECT * FROM wbcc_company WHERE nomCommercial is NOT NULL OR nomCommercial = '' ");
        $listComp = $db->resultSet();

        foreach ($listComp as $key => $value) {
            $db->query("SELECT * FROM wbcc_contact WHERE fullName LIKE '%$value->nomCommercial%'");
            $contact = $db->single();

            if ($contact) {
                $db->query("UPDATE wbcc_company SET idCommercial = $contact->idContact WHERE idCompany = $value->idCompany");

                if ($db->execute()) {
                    echo 'true';
                }
            }
        }
    }

    if ($action == "getAllContacts") {
        $one = [];
        $data = [];
        $db->query("SELECT * FROM wbcc_contact WHERE etatContact = 1 ORDER BY idContact DESC");
        $response = $db->resultSet();

        foreach ($response as $key => $value) {
            $one["index"] = $key + 1;
            $one["idContact"] = $value->idContact;
            $one["contact"] = $value->prenomContact . " " . $value->nomContact;
            $one["prenomContact"] = $value->prenomContact;
            $one["nomContact"] = $value->nomContact;
            $one["whatsapp"] = $value->whatsapp;
            $one["adresse"] = $value->adresseContact;
            $one["statutContact"] = $value->statutContact;
            $one["cp"] = $value->codePostalContact;
            $one["ville"] = $value->villeContact;
            $one["pays"] = $value->departement;
            $one["telContact"] = $value->telContact;
            $one["mobilePhone"] = $value->mobilePhone;
            $one["emailContact"] = $value->emailContact;

            $data["data"][] = $one;
        }


        echo json_encode($data);
    }
}