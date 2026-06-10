<?php
header('Access-Control-Allow-Origin: *');
require_once "../../app/config/config.php";
require_once "../../app/libraries/Utils.php";
require_once "../../app/libraries/Database.php";

if (isset($_GET['action'])) {
    $db = new Database();

    $action = $_GET['action'];


    if ($action == "linkCompanyArchi") {
        extract($_POST);
        // error_log($op->immeuble);
        $op1 = json_decode($op, true);
        $db->query("INSERT INTO wbcc_company_immeuble(numeroImmeubleF, numeroCompanyF, idCompanyF, idImmeubleF) VALUES (:numeroImmeuble,:numeroCompany,:idCompany,:idImmeuble)");
        $db->bind("numeroImmeuble", $op1['immeuble']['numeroImmeuble']);
        $db->bind("numeroCompany", $company['numeroCompany']);
        $db->bind("idCompany", $company['idCompany']);
        $db->bind("idImmeuble", $op1['immeuble']['idImmeuble']);
        if ($db->execute()) {
            echo json_encode("1");
        } else {
            echo json_encode("0");
        }
    }

    if ($action == "AddOrEditDO") {
        extract($_POST);
        $newIdDO = "0";
        $newNumeroDO = "";
        if (isset($checkDO)) {
            $newDO = explode(";", $checkDO);
            $newIdDO = $newDO[0];
            $newNumeroDO = $newDO[1];
        }
        $result = false;
        if ($oldIdDO != "" && $oldIdDO != "0") {
            $db->query("DELETE FROM wbcc_company_opportunity WHERE idOpportunityF = $idOp AND idCompanyF = $oldIdDO");
            $db->execute();
            $result = true;
        }
        if ($newIdDO != "0" && $newIdDO != "") {
            $coop = false;
            $db->query("SELECT * FROM wbcc_company_opportunity WHERE idOpportunityF = $idOp AND idCompanyF = $newIdDO LIMIT 1");
            $coop = $db->single();
            if (!$coop) {
                $db->query("INSERT INTO wbcc_company_opportunity (`idCompanyF`, `idOpportunityF`) Values ($newIdDO, $idOp)");
                $db->execute();
            }
            $db->query("SELECT * FROM `wbcc_company`  WHERE idCompany= $newIdDO LIMIT 1");
            $result = $db->single();
            if ($result) {
                $db->query("UPDATE `wbcc_opportunity` SET nomGestionnaireAppImm = :nomGestionnaireAppImm, guidGestionnaireAppImm=:guidGestionnaireAppImm, idGestionnaireAppImm=:idGestionnaireAppImm WHERE idOpportunity = $idOp");
                $db->bind('nomGestionnaireAppImm', $result->name, null);
                $db->bind('guidGestionnaireAppImm', $result->numeroCompany, null);
                $db->bind('idGestionnaireAppImm', $result->idCompany, null);
                $db->execute();
                if (isset($idImmeuble) && $idImmeuble != "" && $idImmeuble != "0") {
                    $db->query("UPDATE `wbcc_immeuble` SET nomDO = :nomDO, guidDO=:guidDO, idDO=:idDO WHERE idImmeuble = $idImmeuble");
                    $db->bind('nomDO', $result->name, null);
                    $db->bind('guidDO', $result->numeroCompany, null);
                    $db->bind('idDO', $result->idCompany, null);
                    $db->execute();
                }
            }
        }

        echo json_encode($result);
    }

    if ($action == "getBS") {
        $db->query("SELECT * FROM wbcc_company WHERE  (category LIKE '%bailleur%' OR sousCategorieDO LIKE '%bailleur%') ORDER BY name ");
        $result = $db->resultSet();
        echo json_encode($result);
    }


    if ($action == "updateCompanyConvention") {
        $_POST = json_decode(file_get_contents('php://input'), true);
        extract($_POST);
        $db->query("UPDATE wbcc_company SET name=:name, email=:email,businessPhone=:businessPhone,businessLine1=:businessLine1,businessPostalCode=:businessPostalCode,businessCity=:businessCity, etatConvention=:etatConvention WHERE idCompany=:idCompany");
        $db->bind("name", $name, null);
        $db->bind("businessPhone", $businessPhone, null);
        $db->bind("businessLine1", $businessLine1, null);
        $db->bind("businessPostalCode", $businessPostalCode, null);
        $db->bind("businessCity", $businessCity, null);
        $db->bind("etatConvention", $etatConvention, null);
        $db->bind("email", $email, null);
        $db->bind("idCompany", $idCompany, null);

        if ($db->execute()) {
            echo json_encode("1");
        } else {
            echo json_encode("0");
        }
    }

    if ($action == 'saveCompanyOP') {
        $_POST = json_decode(file_get_contents('php://input'), true);
        extract($_POST);
        if ($name != "") {
            $search = findItemByColumn("wbcc_company", "name", $name);
            if ($search) {
                //UPDATE
                $db->query("UPDATE wbcc_company SET email=:email, enseigne =:enseigne, name=:name,businessPostalCode = :businessPostalCode, businessLine1 = :businessLine1, businessLine2 = :businessLine2,  businessCity = :businessCity,businessCountryName = :businessCountryName, businessState = :businessState,businessPhone = :businessPhone, category = :category, webaddress = :webaddress, referredBy = :referredBy,editDate=:editDate,createDate =:createDate  WHERE wbcc_company.idCompany  = $search->idCompany");
            } else {
                //CREATE
                $numero = "COM" . date('dmYHis') . $idAuteur;
                $db->query("INSERT INTO wbcc_company (numeroCompany, email, enseigne, name, businessPostalCode, businessLine1, businessLine2, businessCity, businessCountryName,businessState, businessPhone, category,webaddress, referredBy, editDate, createDate) VALUES (:numeroCompany,:email,:enseigne, :name,:businessPostalCode, :businessLine1, :businessLine2, :businessCity,:businessCountryName, :businessState, :businessPhone,  :category,:webaddress, :referredBy, :editDate, :createDate)");
                $db->bind("numeroCompany", $numero, null);
            }

            $db->bind("email", $email, null);
            $db->bind("enseigne", $enseigne, null);
            $db->bind("name", $name, null);
            $db->bind("referredBy", "Extranet", null);
            $db->bind("editDate", date("Y-m-d H:i:s"), null);
            $db->bind("createDate", date("Y-m-d H:i:s"), null);
            $db->bind("businessPostalCode", $businessPostalCode, null);
            $db->bind("businessLine1", $businessLine1, null);
            $db->bind("businessLine2", $businessLine1, null);
            $db->bind("businessCity", $businessCity, null);
            $db->bind("businessCountryName", "France", null);
            $db->bind("businessState", $businessState, null);
            $db->bind("businessPhone", $businessPhone, null);
            $db->bind("category", $category, null);
            $db->bind("webaddress", $webaddress, null);
            if ($db->execute()) {
                $comp = false;
                if ($search) {
                    $comp = $search;
                } else {
                    $comp = findItemByColumn("wbcc_company", "numeroCompany", $numero);
                }
                if ($comp) {
                    $db->query("INSERT INTO wbcc_company_opportunity (idCompanyF, idOpportunityF) VALUES ( :idCompanyF, :idOpportunityF)");
                    $db->bind("idCompanyF", $comp->idCompany, null);
                    $db->bind("idOpportunityF", $idOP, null);
                    if ($db->execute()) {
                        echo json_encode($comp);
                    } else {
                        echo json_encode("0");
                    }
                }
            } else {
                echo json_encode("0");
            }
        } else {
            echo json_encode("0");
        }
    }

    if ($action == "deleteComapnyAndReplace") {
        extract($_POST);

        $toDelete = findItemByColumn("wbcc_company", "idCompany", $idCompanyToDelete);
        $toReplace = findItemByColumn("wbcc_company", "idCompany", $idCompanyReplace);


        /**************  DEBUT TABLE OPPROTUNITY *************/
        $db->query("SELECT * FROM wbcc_company_opportunity, wbcc_opportunity WHERE idOpportunityF = idOpportunity AND idCompanyF = $idCompanyToDelete ");
        $OpsCompany = $db->resultSet();

        // Si société à supprimer est COMPAGNIE D'ASSURANCE
        if (strstr($toDelete->category, "COMPAGNIE D'ASSURANCE")) {
            foreach ($OpsCompany as $OpCompany) {
                if ($OpCompany->typeSinistre == 'Partie privative exclusive') {
                    $db->query(" UPDATE wbcc_opportunity SET denominationComMRH=:newCompanyName, 
                                                             guidComMRH=:newNumeroCompanyF,
                                                             idComMRHF=:newIdCompanyF
                                                      WHERE idOpportunity=:idOpportunity ");
                    $db->bind('newCompanyName', $toReplace->name, null);
                    $db->bind('newNumeroCompanyF', $toReplace->numeroCompany, null);
                    $db->bind('newIdCompanyF', $toReplace->idCompany, null);
                    $db->bind('idOpportunity', $OpCompany->idOpportunity, null);
                    $db->execute();
                } elseif ($OpCompany->typeSinistre == 'Partie commune exclusive') {
                    $db->query(" UPDATE wbcc_opportunity SET denominationComMRI=:newCompanyName, 
                                                             guidComMRI=:newNumeroCompanyF,
                                                             idComMRIF=:newIdCompanyF
                                                      WHERE idOpportunity=:idOpportunity ");
                    $db->bind('newCompanyName', $toReplace->name, null);
                    $db->bind('newNumeroCompanyF', $toReplace->numeroCompany, null);
                    $db->bind('newIdCompanyF', $toReplace->idCompany, null);
                    $db->bind('idOpportunity', $OpCompany->idOpportunity, null);
                    $db->execute();
                }
            }
        }

        // Si société à supprimer est SOCIETE DE COURTAGE
        if (strstr($toDelete->category, "SOCIETE DE COURTAGE")) {
            foreach ($OpsCompany as $OpCompany) {
                if ($OpCompany->typeSinistre == 'Partie privative exclusive') {
                    $db->query(" UPDATE wbcc_opportunity SET denominationCouMRH=:newCompanyName, 
                                                            guidCouMRH=:newNumeroCompanyF,
                                                            idCouMRHF=:newIdCompanyF
                                                    WHERE idOpportunity=:idOpportunity ");
                    $db->bind('newCompanyName', $toReplace->name, null);
                    $db->bind('newNumeroCompanyF', $toReplace->numeroCompany, null);
                    $db->bind('newIdCompanyF', $toReplace->idCompany, null);
                    $db->bind('idOpportunity', $OpCompany->idOpportunity, null);
                    $db->execute();
                } elseif ($OpCompany->typeSinistre == 'Partie commune exclusive') {
                    $db->query(" UPDATE wbcc_opportunity SET denominationCouMRI=:newCompanyName, 
                                                            guidCouMRI=:newNumeroCompanyF,
                                                            idCouMRIF=:newIdCompanyF
                                                    WHERE idOpportunity=:idOpportunity ");
                    $db->bind('newCompanyName', $toReplace->name, null);
                    $db->bind('newNumeroCompanyF', $toReplace->numeroCompany, null);
                    $db->bind('newIdCompanyF', $toReplace->idCompany, null);
                    $db->bind('idOpportunity', $OpCompany->idOpportunity, null);
                    $db->execute();
                }
            }
        }

        // Si société à supprimer est DONNEUR D'ORDRE
        if (strstr($toDelete->category, "DONNEUR D'ORDRE")) {
            foreach ($OpsCompany as $OpCompany) {
                $db->query(" UPDATE wbcc_opportunity SET nomDO=:newCompanyName, 
                                                            guidDO=:newNumeroCompanyF,
                                                            idDOF=:newIdCompanyF
                                                    WHERE idOpportunity=:idOpportunity ");
                $db->bind('newCompanyName', $toReplace->name, null);
                $db->bind('newNumeroCompanyF', $toReplace->numeroCompany, null);
                $db->bind('newIdCompanyF', $toReplace->idCompany, null);
                $db->bind('idOpportunity', $OpCompany->idOpportunity, null);
                $db->execute();
            }
        }

        /**************  FIN TABLE OPPROTUNITY *************/


        // Mise à jour dans la table *****wbcc_contrat***
        $db->query(" UPDATE wbcc_contrat SET idCompanyF=:newIdCompanyF, guidCompany=:newNumeroCompanyF WHERE idCompanyF=:oldIdCompanyF ");
        $db->bind('newIdCompanyF', $toReplace->idCompany, null);
        $db->bind('newNumeroCompanyF', $toReplace->numeroCompany, null);
        $db->bind('oldIdCompanyF', $toDelete->idCompany, null);
        $db->execute();

        // Mise à jour dans la table *****wbcc_company_immeuble***
        $db->query(" UPDATE wbcc_company_immeuble SET idCompanyF=:newIdCompanyF, numeroCompanyF=:newNumeroCompanyF WHERE idCompanyF=:oldIdCompanyF ");
        $db->bind('newIdCompanyF', $toReplace->idCompany, null);
        $db->bind('newNumeroCompanyF', $toReplace->numeroCompany, null);
        $db->bind('oldIdCompanyF', $toDelete->idCompany, null);
        $db->execute();

        // Mise à jour dans la table *****wbcc_company_opportunity***
        $db->query(" UPDATE wbcc_company_opportunity SET idCompanyF=:newIdCompanyF, numeroCompanyF=:newNumeroCompanyF WHERE idCompanyF=:oldIdCompanyF ");
        $db->bind('newIdCompanyF', $toReplace->idCompany, null);
        $db->bind('newNumeroCompanyF', $toReplace->numeroCompany, null);
        $db->bind('oldIdCompanyF', $toDelete->idCompany, null);
        $db->execute();

        // Mise à jour dans la table *****wbcc_contact_company***
        $db->query(" UPDATE wbcc_contact_company SET idCompanyF=:newIdCompanyF, numeroCompanyF=:newNumeroCompanyF WHERE idCompanyF=:oldIdCompanyF ");
        $db->bind('newIdCompanyF', $toReplace->idCompany, null);
        $db->bind('newNumeroCompanyF', $toReplace->numeroCompany, null);
        $db->bind('oldIdCompanyF', $toDelete->idCompany, null);
        $db->execute();

        // Mise à jour dans la table *****wbcc_company_appartement***
        $db->query(" UPDATE wbcc_company_appartement SET idCompanyF=:newIdCompanyF, numeroCompanyF=:newNumeroCompanyF WHERE idCompanyF=:oldIdCompanyF ");
        $db->bind('newIdCompanyF', $toReplace->idCompany, null);
        $db->bind('newNumeroCompanyF', $toReplace->numeroCompany, null);
        $db->bind('oldIdCompanyF', $toDelete->idCompany, null);
        $db->execute();

        // Mise à jour dans la table *****wbcc_virement_aa***
        $db->query(" UPDATE wbcc_virement_aa SET idCompanyF=:newIdCompanyF WHERE idCompanyF=:oldIdCompanyF ");
        $db->bind('newIdCompanyF', $toReplace->idCompany, null);
        $db->bind('oldIdCompanyF', $toDelete->idCompany, null);
        $db->execute();

        // Mise à jour dans la table *****wbcc_contact***
        $db->query(" UPDATE wbcc_contact SET companyName=:newCompanyName 
                    WHERE companyName=:oldCompanyName ");
        $db->bind('newCompanyName', $toReplace->name, null);
        $db->bind('oldCompanyName', $toDelete->name, null);
        $db->execute();

        // Mise à jour dans la table *****wbcc_immeuble***
        $db->query(" UPDATE wbcc_immeuble SET nomCompagnieAssurance=:newCompanyName 
                    WHERE nomCompagnieAssurance=:oldCompanyName ");
        $db->bind('newCompanyName', $toReplace->name, null);
        $db->bind('oldCompanyName', $toDelete->name, null);
        $db->execute();

        // Mise à jour dans la table *****wbcc_appartement***
        $db->query(" UPDATE wbcc_appartement SET compagnieAssuranceOccupant=:newCompanyName 
                    WHERE compagnieAssuranceOccupant=:oldCompanyName ");
        $db->bind('newCompanyName', $toReplace->name, null);
        $db->bind('oldCompanyName', $toDelete->name, null);
        $db->execute();

        $db->query(" UPDATE wbcc_appartement SET compagnieAssuranceProprietaire=:newCompanyName 
                    WHERE compagnieAssuranceProprietaire=:oldCompanyName ");
        $db->bind('newCompanyName', $toReplace->name, null);
        $db->bind('oldCompanyName', $toDelete->name, null);
        $db->execute();

        $db->query(" UPDATE wbcc_appartement SET idCompanyCopro=:newIdCompanyF 
                    WHERE idCompanyCopro=:oldIdCompanyF ");
        $db->bind('newIdCompanyF', $toReplace->idCompany, null);
        $db->bind('oldIdCompanyF', $toDelete->idCompany, null);
        $db->execute();

        // SUPPRESSION DE LA SOCIETE 
        $db->query(" DELETE FROM wbcc_company WHERE idCompany=:oldIdCompany ");
        $db->bind('oldIdCompany', $toDelete->idCompany, null);

        echo json_encode($db->execute());
    }

    if ($action == "saveInfosTelMailCie") {
        extract($_POST);
        $db->query("UPDATE wbcc_company SET email = :email, businessPhone = :businessPhone  WHERE idCompany =:id");
        $db->bind("id", $id, null);
        $db->bind("businessPhone",  $tel, null);
        $db->bind("email",  $email, null);
        $res = $db->execute();
        echo json_encode($res);
    }

    if ($action == "listeByidImmeuble") {
        $idImmeuble = $_GET['idImmeuble'];
        $db->query("SELECT * FROM wbcc_company, wbcc_company_immeuble WHERE idCompany=idCompanyF AND idImmeubleF = $idImmeuble");
        $data = $db->resultSet();
        echo json_encode($data);
    }

    if ($action == "getDOs") {
        $db->query("SELECT * FROM wbcc_company WHERE  (category LIKE '%donneur%' OR category LIKE '%syndic%' OR category LIKE '%agence immobiliére%') ORDER BY name ");
        $result = $db->resultSet();
        echo json_encode($result);
    }

    if ($action == "save") {
        $_POST = json_decode(file_get_contents('php://input'), true);
        extract($_POST);
        $dateCreation = date('d-m-Y H:i');

        $db->query("INSERT INTO wbcc_company(name,email,businessPhone,webaddress,category,numeroSiret, businessLine1, businessPostalCode, businessCity, commentaire, createDate, editDate) VALUES (:nom,:email,:tel,:site,:activite,:siret, :adresse, :codePostal, :ville, :commentaire, '$dateCreation', '$dateCreation')");

        $db->bind("nom", $nom, null);
        $db->bind("email", $email, null);
        $db->bind("tel", $tel, null);
        $db->bind("site", $site, null);
        $db->bind("activite", $category, null);
        $db->bind("siret", $siret, null);
        $db->bind("adresse", $adresse, null);
        $db->bind("codePostal", $codePostal, null);
        $db->bind("ville", $ville, null);
        $db->bind("commentaire", $commentaire, null);

        if ($db->execute()) {
            echo json_encode("1");
        } else {
            echo json_encode("0");
        }
    }

    if ($action == "listeByCategory") {
        if (isset($_GET['source'])) {
            $category = $_POST['category'];
        } else {
            $category = $_GET['category'];
        }

        $db->query("SELECT * FROM wbcc_company WHERE lower(category) LIKE :category");
        $db->bind('category', "%$category%", null);
        $data = $db->resultSet();
        echo json_encode($data);
    }


    if ($action == "listeByidOpportunity") {
        $idOpportunity = $_GET['idOpportunity'];
        $db->query("SELECT * FROM wbcc_company, wbcc_company_opportunity  WHERE idCompany=idCompanyF AND idOpportunityF = $idOpportunity");
        $data = $db->resultSet();
        echo json_encode($data);
    }

    if ($action == "getImmeublesByIdCompany") {
        $atb = [];
        $id = $_GET['id'];
        $db->query("SELECT * FROM wbcc_immeuble, wbcc_company_immeuble WHERE idImmeuble = idImmeubleF AND idCompanyF = $id");
        $data = $db->resultSet();

        echo json_encode($data);
    }

    if ($action == "liste") {
        $db->query("SELECT * FROM wbcc_company");
        $data = $db->resultSet();
        echo json_encode($data);
    }

    if ($action == "listeSyndic") {

        $db->query("SELECT * FROM wbcc_syndic_prospect LIMIT 3");
        $data = $db->resultSet();

        echo json_encode($data);
    }

    if ($action == 'update') {
        $_POST = json_decode(file_get_contents('php://input'), true);
        // extract($_POST);
        $insert = false;
        foreach ($_POST as $key => $company) {
            extract($company);
            $search = findItemByColumn("wbcc_company", "numeroCompany", $numeroCompany);
            if ($search) {
                //UPDATE
                $db->query("UPDATE wbcc_company SET numeroCompany = :numeroCompany,numeroRCS = :numeroRCS, villeRCS = :villeRCS, numeroSiret =:numeroSiret, codeSociete=:codeSociete,  dateCreationJuridique = :dateCreationJuridique, dateEffetConvention = :dateEffetConvention, dateEcheanceConvention = :dateEcheanceConvention,categorieDO = :categorieDO,sousCategorieDO = :sousCategorieDO,commentaire = :commentaire,industry =:industry, convention=:convention,kbs =:kbs, nomCommercial = :nomCommercial, codeCommercial = :codeCommercial,  region = :region, enseigne =:enseigne, name=:name,businessPostalCode = :businessPostalCode, businessLine1 = :businessLine1, businessLine2 = :businessLine2,  businessCity = :businessCity,businessCountryName = :businessCountryName, businessState = :businessState,businessPhone = :businessPhone,faxPhone = :faxPhone, category = :category,description =:description, webaddress = :webaddress,   siccode=:siccode, revenue =:revenue, numEmployees =:numEmployees, referredBy = :referredBy,editDate=:editDate,createDate =:createDate  WHERE wbcc_company.numeroCompany  =:numeroCompany");
            } else {
                $search = findItemByColumn("wbcc_company", "name", $name);
                if ($search) {
                    //UPDATE
                    $db->query("UPDATE wbcc_company SET numeroCompany = :numeroCompany,numeroRCS = :numeroRCS, villeRCS = :villeRCS, numeroSiret =:numeroSiret, codeSociete=:codeSociete,  dateCreationJuridique = :dateCreationJuridique, dateEffetConvention = :dateEffetConvention, dateEcheanceConvention = :dateEcheanceConvention,categorieDO = :categorieDO,sousCategorieDO = :sousCategorieDO,commentaire = :commentaire,industry =:industry, convention=:convention,kbs =:kbs, nomCommercial = :nomCommercial, codeCommercial = :codeCommercial,  region = :region, enseigne =:enseigne, name=:name,businessPostalCode = :businessPostalCode, businessLine1 = :businessLine1, businessLine2 = :businessLine2,  businessCity = :businessCity,businessCountryName = :businessCountryName, businessState = :businessState,businessPhone = :businessPhone,faxPhone = :faxPhone, category = :category,description =:description, webaddress = :webaddress,   siccode=:siccode, revenue =:revenue, numEmployees =:numEmployees, referredBy = :referredBy,editDate=:editDate,createDate =:createDate  WHERE wbcc_company.numeroCompany  =:numeroCompany");
                } else {
                    //CREATE
                    $db->query("INSERT INTO wbcc_company (numeroCompany, numeroRCS, villeRCS, numeroSiret, codeSociete, dateCreationJuridique, dateEffetConvention, dateEcheanceConvention, categorieDO, sousCategorieDO, commentaire,industry, convention, kbs, nomCommercial, codeCommercial, region,enseigne, name, businessPostalCode, businessLine1, businessLine2, businessCity, businessCountryName,businessState, businessPhone,faxPhone, category,description,webaddress,siccode, revenue, numEmployees, referredBy, editDate, createDate) VALUES (:numeroCompany, :numeroRCS, :villeRCS, :numeroSiret,:codeSociete, :dateCreationJuridique, :dateEffetConvention, :dateEcheanceConvention, :categorieDO, :sousCategorieDO, :commentaire,:industry, :convention,:kbs,  :nomCommercial, :codeCommercial, :region,:enseigne, :name,:businessPostalCode, :businessLine1, :businessLine2, :businessCity,:businessCountryName, :businessState, :businessPhone, :faxPhone, :category, :description,:webaddress, :siccode, :revenue, :numEmployees, :referredBy, :editDate, :createDate)");
                }
            }

            $db->bind("numeroCompany", $numeroCompany, null);
            $db->bind("numeroRCS", $numeroRCS, null);
            $db->bind("villeRCS", $villeRCS, null);
            $db->bind("numeroSiret", $numeroSiret, null);
            $db->bind("codeSociete", $codeSociete, null);
            $db->bind("dateCreationJuridique", $dateCreationJuridique, null);
            $db->bind("dateEffetConvention", $dateEffetConvention, null);
            $db->bind("dateEcheanceConvention", $dateEcheanceConvention, null);
            $db->bind("categorieDO", $categorieDO, null);
            $db->bind("sousCategorieDO", $sousCategorieDO, null);
            $db->bind("commentaire", $commentaire, null);
            $db->bind("industry", $industry, null);
            $db->bind("convention", $convention, null);
            $db->bind("kbs", $kbs, null);
            // $db->bind("email", $email, null);
            $db->bind("nomCommercial", $nomCommercial, null);
            $db->bind("codeCommercial", $codeCommercial, null);
            $db->bind("region", $region, null);
            $db->bind("enseigne", $enseigne, null);
            $db->bind("name", $name, null);
            $db->bind("revenue", $revenue, null);
            $db->bind("numEmployees", $numEmployees, null);
            $db->bind("referredBy", $referredBy, null);
            $db->bind("editDate", $editDate, null);
            $db->bind("createDate", $createDate, null);
            $db->bind("businessPostalCode", $businessPostalCode, null);
            $db->bind("businessLine1", $businessLine1, null);
            $db->bind("businessLine2", $businessLine2, null);
            $db->bind("businessCity", $businessCity, null);
            $db->bind("businessCountryName", $businessCountryName, null);
            $db->bind("businessState", $businessState, null);
            $db->bind("businessPhone", $businessPhone, null);
            $db->bind("faxPhone", $faxPhone, null);
            $db->bind("category", $category, null);
            $db->bind("description", $description, null);
            $db->bind("webaddress", $webaddress, null);
            $db->bind("siccode", $siccode, null);
            if ($db->execute()) {
                $insert = true;
            } else {
                $insert = false;
            }
        }
        if ($insert) {
            echo json_encode("Company Update");
        } else {
            echo json_encode("Error Company Update");
        }
    }

    if ($action == 'updateCompanyOpportunity') {
        $_POST = json_decode(file_get_contents('php://input'), true);
        extract($_POST);
        $insert = false;
        foreach ($_POST as $key => $companyOp) {
            extract($companyOp);
            $db->query("SELECT * FROM wbcc_company_opportunity WHERE numeroOpportunityF =:numeroOpportunityF AND numeroCompanyF =:numeroCompanyF LIMIT 1");
            $db->bind("numeroOpportunityF", $numeroOpportunity, null);
            $db->bind("numeroCompanyF", $numeroCompany, null);
            if ($db->single() == false) {
                //GET BY ID
                $opportunity = findItemByColumn("wbcc_opportunity", "numeroOpportunity", $numeroOpportunity);
                $company = findItemByColumn("wbcc_company", "numeroCompany", $numeroCompany);
                if ($opportunity != false  && $company != false) {
                    $db->query("SELECT * FROM wbcc_company_opportunity WHERE idCompanyF =:idCompany AND idOpportunityF =:idOpportunity LIMIT 1");
                    $db->bind("idCompany", $company->idCompany, null);
                    $db->bind("idOpportunity", $opportunity->idOpportunity, null);
                    if ($db->single() == false) {
                        $db->query("INSERT INTO wbcc_company_opportunity (numeroOpportunityF, numeroCompanyF, idCompanyF, idOpportunityF) VALUES (:numeroOpportunity,:numeroCompany,  :idCompanyF, :idOpportunityF)");
                        $db->bind("numeroCompany", $numeroCompany, null);
                        $db->bind("numeroOpportunity", $numeroOpportunity, null);
                        $db->bind("idCompanyF", $company->idCompany, null);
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
            echo json_encode("CompanyOp Update");
        } else {
            echo json_encode("Error CompanyOp Update");
        }
    }

    if ($action == "find") {
        $tab = [];
        $idContact = $_GET['id'];
        $db->query("SELECT * FROM wbcc_company WHERE idCompany = $idContact");
        $contact = $db->single();

        if (empty($contact)) {
            echo json_encode("null");
        } else {
            echo json_encode($contact);
        }
    }

    if ($action == "findBySiret") {
        $tab = [];
        $num = $_GET['numero'];
        $db->query("SELECT * FROM wbcc_company WHERE numeroSiret = '$num'");
        $contact = $db->single();

        if (empty($contact)) {
            echo json_encode("null");
        } else {
            echo json_encode($contact);
        }
    }

    if ($action == "findByContact") {
        $idContact = $_GET['idContact'];
        $db->query("SELECT * FROM wbcc_contact_company, wbcc_company WHERE idCompanyF = idCompany AND idContactF = $idContact");
        $company = $db->single();

        if (empty($company)) {
            echo json_encode("null");
        } else {
            echo json_encode($company);
        }
    }

    if ($action == "getDOByContact") {
        $idContact = $_GET['idContact'];
        $res = [];
        $db->query("SELECT * FROM wbcc_contact_company, wbcc_company WHERE idCompanyF = idCompany AND idContactF = $idContact AND (category LIKE '%donneur%' OR category LIKE '%syndic%' OR category LIKE '%agence immobiliére%') ORDER BY name ");
        $result = $db->resultSet();
        if (!empty($result)) {
            foreach ($result as $row) {

                $db->query("SELECT COUNT(idOpportunity) as nb FROM wbcc_opportunity, wbcc_contact_opportunity, wbcc_company_opportunity WHERE idOpportunity = wbcc_contact_opportunity.idOpportunityF AND idOpportunity = wbcc_company_opportunity.idOpportunityF AND idContactF = $idContact AND idCompanyF = $row->idCompany AND (status='Open' OR status='Inactive') LIMIT 1");
                $rt = $db->single();
                $row->nbOp = $rt->nb;
                $res[] = $row;
            }
        }
        echo json_encode($res);
    }

    if ($action == "getSousCategorieByCategorie") {
        $categorie = $_GET['categorie'];
        $categorie = trim(str_replace('\'', '\\\'', htmlspecialchars($categorie)));
        $db->query("SELECT * FROM wbcc_sous_categorie_do WHERE categorie = '$categorie' ");
        $datas = $db->resultSet();
        echo json_encode($datas);
    }

    if ($action == 'delete') {
        $_POST = json_decode(file_get_contents('php://input'), true);
        // extract($_POST);
        $insert = false;
        foreach ($_POST as $key => $company) {
            extract($company);
            $db->query("DELETE FROM wbcc_company WHERE idCompany = :idCompany");
            $db->bind("idCompany", $idCompany, null);
            if ($db->execute()) {
                $insert = true;
            } else {
                $insert = false;
            }
        }
        if ($insert) {
            echo json_encode("Company DELETE");
        } else {
            echo json_encode("Error Company DELETE");
        }
    }

    if ($action == "findByName") {
        $tab = [];
        extract($_POST);

        $db->query("SELECT * FROM wbcc_company WHERE lower(name) LIKE '%$name%' ");
        $comp = $db->single();


        if (empty($comp)) {
            echo json_encode("null");
        } else {
            echo json_encode($comp);
        }
    }

    if ($action == "createCompletCompany") {
        $_POST = json_decode(file_get_contents('php://input'), true);
        extract($_POST);
        $numero = "COM" . date('dmYHis') . $idAuteur;
        $sousCategorieDO = isset($sousCategorieDO) ? $sousCategorieDO : '';
        $categorieDO = isset($categorieDO) ? $categorieDO : '';
        if (isset($idSociete) && $idSociete != null && $idSociete != "" && $idSociete != "0") {
            $db->query("UPDATE wbcc_company SET 
          name =:nomSociete, enseigne=:enseigneSociete, businessPhone=:telephoneSociete, email=:emailSociete, webAddress=:siteWebSociete, category=:idStatut, 
            businessLine1=:adresseSociete, businessPostalCode=:codePostalSociete, businessState=:departementSociete, region=:regionSociete, businessCity=:villeSociete, 
            businessCountryName=:paysSociete, numeroRCS=:rcsSociete, villeRCS=:villeRcsSociete, numeroSiret=:siretSociete, siccode=:codeNafSociete, industry=:activiteSociete,numEmployees=:effectifSociete, categorieDO=:categorieDO, sousCategorieDO=:sousCategorieDO, idArtisanDevisF=:idArtisanDevisF WHERE idCompany=:idSociete");
            $db->bind('idSociete', $idSociete, null);
        } else {
            $id = "0";
            $db->query("
               INSERT INTO wbcc_company 
               (numeroCompany, name, enseigne, businessPhone,email,
               webAddress, category, businessLine1, businessPostalCode, businessState, region, businessCity, 
               businessCountryName,numeroRCS,villeRCS,numeroSiret,siccode,industry,numEmployees, categorieDO, sousCategorieDO, idArtisanDevisF) 
               VALUES (:numero,:nomSociete, :enseigneSociete, :telephoneSociete,:emailSociete, :siteWebSociete, :idStatut, 
               :adresseSociete, :codePostalSociete, :departementSociete,:regionSociete, :villeSociete, 
               :paysSociete,:rcsSociete,:villeRcsSociete,:siretSociete,:codeNafSociete,:activiteSociete,:effectifSociete, :categorieDO, :sousCategorieDO, :idArtisanDevisF)");
            $db->bind('numero', $numero, null);
        }
        $db->bind('nomSociete', $nomSociete, null);
        $db->bind('enseigneSociete', $enseigneSociete, null);
        $db->bind('telephoneSociete', $telephoneSociete, null);
        $db->bind('emailSociete', $emailSociete, null);
        $db->bind('siteWebSociete', $siteWebSociete, null);
        $db->bind('idStatut', $categorieDO, null);
        $db->bind('adresseSociete', $adresseSociete, null);
        $db->bind('codePostalSociete', $codePostalSociete, null);
        $db->bind('departementSociete', $departementSociete, null);
        $db->bind('regionSociete', $regionSociete, null);
        $db->bind('villeSociete', $villeSociete, null);
        $db->bind('paysSociete', $paysSociete, null);
        $db->bind('rcsSociete', $rcsSociete, null);
        $db->bind('villeRcsSociete', $villeRcsSociete, null);
        $db->bind('siretSociete', $siretSociete, null);
        $db->bind('codeNafSociete', $codeNafSociete, null);
        $db->bind('activiteSociete', $activiteSociete, null);
        $db->bind('effectifSociete', $effectifSociete, null);
        $db->bind('categorieDO', $categorieDO, null);
        $db->bind('sousCategorieDO', $sousCategorieDO, null);
        $db->bind('idArtisanDevisF', isset($idArtisanDevisF) ? $idArtisanDevisF : null, null);
        $company = false;
        if ($db->execute()) {
            if (isset($idSociete) && $idSociete != null && $idSociete != "" && $idSociete != "0") {
                $company = findItemByColumn("wbcc_company", "idCompany", $idSociete);
            } else {
                $company = findItemByColumn("wbcc_company", "numeroCompany", $numero);
            }
        }

        if (sizeof($personnel) != 0) {
            foreach ($personnel as $key => $pers) {
                $data = insertCompanyContact($pers["civilite"], $pers["prenom"],  $pers["nom"], $pers["telephone"],  $pers["email"],  $pers["statut"], $id, $key);
            }
        }

        echo json_encode($company);
    }

    //A CHANGER

    if ($action == "getCompanyByCategory") {
        $one = [];
        $data = [];
        $category = $_GET['category'];
        $db->query("SELECT * FROM wbcc_company WHERE lower(sousCategorieDO) LIKE :category");
        $db->bind("category", '%' . $category . '%', null);
        $response = $db->resultSet();

        foreach ($response as $key => $value) {
            $one["index"] = $key + 1;
            $one["idCompany"] = $value->idCompany;
            $one["code"] = $value->codeSociete;
            $one["societe"] = $value->name;
            $one["adresse"] = $value->businessLine1;
            $one["cp"] = $value->businessPostalCode;
            $one["siret"] = $value->numeroSiret;
            $one["ville"] = $value->villeRCS;
            $one["pays"] = $value->businessCountryName;
            $one["telephone"] = $value->businessPhone;
            $one["categorie"] = $value->categorieDO;
            $one["scategore"] = $value->sousCategorieDO;
            $one["email"] = $value->email;

            $data["data"][] = $one;
        }


        echo json_encode($data);
    }

    if ($action == "getCabinetsExpert") {
        $idCompany = isset($_POST['idCompany']) ? $_POST['idCompany'] : 0;
        $idStatut = isset($_GET['typeCompany']) ? strtolower($_GET['typeCompany']) : "cabinet d'expertise";
        $sql = "SELECT * FROM wbcc_company WHERE LOWER(category) LIKE :idStatut ORDER BY idCompany DESC";
        $db->query($sql);
        $db->bind("idStatut", "%" . $idStatut . "%", null);
        $listCabinetsExpertise = $db->resultSet();
        $response = ' <table id="qui-societes" class=" table-bordered styled-table table-tr-clickable" style="width: 100%;">
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Nom</th>
                    <th>Téléphone</th>
                    <th>Email</th>
                    <th>Adresse</th>
                    <th>Code postal</th>
                    <th>Ville</th>
                    <th>Statut</th>

                </tr>
            </thead>
            <tbody>';
        $compt = 0;
        foreach ($listCabinetsExpertise as $line) {
            $compt++;
            $response .= ' <tr id="tr_Edit_checkBoxCompany_' . $line->idCompany . '"
                        ondblclick="companyNewEvent(\'' . $line->idCompany . '\', \'' . $line->name . '\'); chooseCabinetNow();" onclick=" companyNewEvent(\'' . $line->idCompany . '\', \'' . $line->name . '\')  ">
                        <td style="padding-top: 10px; padding-bottom: 10px;">' . $compt . '<input hidden type="checkbox" name="' . $line->idCompany . '" id="Edit_checkBoxCompany_' . $line->idCompany . '"></td>
                        <td>' . $line->name . '</td>
                        <td>' . $line->businessPhone . '</td>
                        <td>' . $line->email . '</td>
                        <td>' . $line->businessLine1 . '</td>
                        <td>' . $line->businessPostalCode . '</td>
                        <td>' . $line->businessCity . '</td>
                        <td>' . $line->category . '</td>
                    </tr>';
        }
        $response .= '</tbody>
        </table>';
        echo json_encode($response);
    }

    if ($action == "getListInterlocuteurs") {
        $idCompany = isset($_POST['idCompany']) ? $_POST['idCompany'] : 0;
        $db->query("SELECT * FROM wbcc_contact, wbcc_contact_company WHERE idContact = idContactF ");
        //$db->query("SELECT * FROM wbcc_contact, wbcc_contact_company WHERE idContact = idContactF AND idCompanyF = $idCompany ");
        $tousContactsCie = $db->resultSet();
        $response = '<table id="qui-interlocuteurs" class="table table-bordered styled-table table-tr-clickable">
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Nom </th>
                    <th>Prenom </th>
                    <th>Email</th>
                    <th>Telephone</th>
                </tr>
            </thead>
            <tbody>';
        $compt = 0;
        foreach ($tousContactsCie as $line) {
            $compt++;
            $response .= '<tr id="tr_Edit_checkBoxCompanyInterlocuteur_' . $line->idContact . '"
                        ondblclick="companyNewEventInterlocuteur(\'' . $line->idContact . '\', \'' . $line->prenomContact . ' ' . $line->nomContact . '\'); chooseInterlocuteurNow();" onclick="companyNewEventInterlocuteur(\'' . $line->idContact . '\', \'' . $line->prenomContact . ' ' . $line->nomContact . '\');">
                        <td>' . $compt . ' <input hidden type="checkbox" name="' . $line->idContact . '" id="Edit_checkBoxInterlocuteurCompany_' . $line->idContact . '"></td>
                        <td>' . $line->nomContact . '</td>
                        <td>' . $line->prenomContact . '</td>
                        <td>' . $line->emailContact . '</td>
                        <td>' . $line->telContact . '</td>
                    </tr>';
        }
        $response .= '</tbody>
        </table>';
        echo json_encode($response);
    }

    // Nouveau

    if ($action == "getListInterlocuteursCabinet") {
        $idCompany = isset($_POST['idCompany']) ? $_POST['idCompany'] : 0;
        //$db->query("SELECT * FROM wbcc_contact, wbcc_contact_company WHERE idContact = idContactF ");
        $db->query("SELECT * FROM wbcc_contact, wbcc_contact_company WHERE idContact = idContactF AND idCompanyF = $idCompany ");
        $tousContactsCie = $db->resultSet();
        $response = '<table id="qui-interlocuteurs-cabinet" class="table table-bordered styled-table table-tr-clickable">
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Nom </th>
                    <th>Prenom </th>
                    <th>Email</th>
                    <th>Telephone</th>
                </tr>
            </thead>
            <tbody>';
        $compt = 0;
        foreach ($tousContactsCie as $line) {
            $compt++;
            $response .= '<tr id="tr_Edit_checkBoxCompanyInterlocuteurCabinet_' . $line->idContact . '"
                        ondblclick="companyNewEventInterlocuteurCabinet(\'' . $line->idContact . '\', \'' . $line->prenomContact . ' ' . $line->nomContact . '\'); chooseInterlocuteurCabinetNow();" onclick="companyNewEventInterlocuteurCabinet(\'' . $line->idContact . '\', \'' . $line->prenomContact . ' ' . $line->nomContact . '\');">
                        <td>' . $compt . ' <input hidden type="checkbox" name="' . $line->idContact . '" id="Edit_checkBoxInterlocuteurCabinetCompany_' . $line->idContact . '"></td>
                        <td>' . $line->nomContact . '</td>
                        <td>' . $line->prenomContact . '</td>
                        <td>' . $line->emailContact . '</td>
                        <td>' . $line->telContact . '</td>
                    </tr>';
        }
        $response .= '</tbody>
        </table>';
        echo json_encode($response);
    }
}

function insertCompanyContact($civiliteGerantMorale, $prenomGerantMorale, $nomGerantMorale, $telGerantMoral, $emailGerantMoral, $statut, $idCompany, $index)
{
    $db = new Database();
    $numero = "contact_" . date("dmYHis") . $idCompany . $index;
    $db->query("INSERT INTO wbcc_contact(numeroContact, nomContact, prenomContact,telContact,emailContact, civiliteContact,statutContact) 
    VALUES(:numero, :nom, :prenom,:tel,:email, :civilite,:statut)");
    $db->bind("numero", $numero, null);
    $db->bind("nom", $nomGerantMorale, null);
    $db->bind("prenom", $prenomGerantMorale, null);
    $db->bind("tel", $telGerantMoral, null);
    $db->bind("email", $emailGerantMoral, null);
    $db->bind("civilite", $civiliteGerantMorale, null);
    $db->bind("statut", $statut, null);
    //INSERT CONTACT_APP
    if ($db->execute()) {
        //Get_CONTACT_By_Numero
        $contact = findItemByColumn("wbcc_contact", "numeroContact", $numero);
        if ($contact != null) {
            //Insert Contact_App
            $idContact = $contact->idContact;
            $db->query("INSERT INTO wbcc_contact_company(idCompanyF, idContactF) VALUES ($idCompany, $idContact)");
            if ($db->execute()) {
                return $idContact;
            } else {
                return "Erreur insertion app_contact";
            }
        } else {
            return "Contact vide";
        }
    } else {
        return "Erreur insertion contact";
    }
    return null;
}
