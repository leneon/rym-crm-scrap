<?php

class Contact extends Model
{

    public function  getContactByGuidCompany($guid)
    {
        $this->db->query("SELECT * FROM wbcc_contact, wbcc_contact_company, wbcc_company WHERE idContact = idContactF AND idCompany=idCompanyF AND numeroCompany LIKE '%$guid%' ");
        // $this->db->bind(":guid", $guid, null);
        return $this->db->resultSet();
    }

    public function getAllContacts()
    {
        $this->db->query("SELECT * FROM wbcc_contact ORDER BY idContact DESC");
        return $this->db->resultSet();
    }

    public function getInterlocuteurCie($idOpportunity, $idCompany)
    {
        $this->db->query("SELECT * FROM `wbcc_contact` c WHERE c.idContact IN (SELECT idContactF FROM wbcc_contact_opportunity co WHERE co.idOpportunityF = $idOpportunity) AND c.idContact IN (SELECT idContactF FROM wbcc_contact_company cc WHERE cc.idCompanyF = '$idCompany') LIMIT 1");
        return $this->db->single();
    }

    public function  getPersonnelByCompany($id)
    {
        $this->db->query("SELECT * FROM wbcc_contact, wbcc_contact_company WHERE idContact = idContactF AND idCompanyF = $id ");
        return $this->db->resultSet();
    }

    //
    public function  getContactByOpportunity($id)
    {
        $this->db->query("SELECT * FROM wbcc_contact, wbcc_contact_opportunity WHERE idContact = idContactF AND idOpportunityF = $id ");
        return $this->db->resultSet();
    }

    public function save($idContact, $sexe, $prenom, $nom, $tel, $email,  $dateNaissance, $pseudoSkype, $telWhatsapp, $idStatut, $isUser = "1", $referredBy = "Extranet WBCC", $refSource = "", $idCompany = null, $adresse = "", $cp = "", $ville = "")
    {
        $numero = "CON" . date("YmdHis") . $refSource;
        if ($dateNaissance == "") {
            $dateNaissance = null;
        }
        $contact = false;
        if ($idContact != null && $idContact != "" && $idContact != "0") {
            $contact = $this->findById($idContact);
        } else {


            //FIND BY REF SOURCE
            if ($refSource != null && $refSource != "") {
                $this->db->query("SELECT * FROM wbcc_contact WHERE refSource = :refSource LIMIT 1");
                $this->db->bind("refSource", $refSource, null);
                $contact =  $this->db->single();
            } else {
                //FIND BY TELEPHONE
                if ($tel != null && $tel != "") {
                    $this->db->query("SELECT * FROM wbcc_contact WHERE telContact = :tel OR mobilePhone=:tel LIMIT 1");
                    $this->db->bind("tel", $tel, null);
                    $contact = $this->db->single();
                } else {
                    if ($email != null && $email != "") {
                        $this->db->query("SELECT * FROM wbcc_contact WHERE emailContact = :email LIMIT 1");
                        $this->db->bind("email", $email, null);
                        $contact = $this->db->single();
                    } else {
                        // if ($email != null && $email != "") {
                        //     $this->db->query("SELECT * FROM wbcc_contact WHERE emailContact = :email LIMIT 1");
                        //     $this->db->bind("email", $email, null);
                        //     $contact = $this->db->single();
                        // }
                    }
                }
            }
        }

        if ($contact) {
            $idContact = $contact->idContact;
            $isUser = $contact->isUser;
            $referredBy = $contact->referredBy;
            $dateNaissance = $dateNaissance != "" && $dateNaissance != null ? $dateNaissance : $contact->dateNaissance;
            $refSource = $refSource != "" && $refSource != null ? $refSource : $contact->refSource;
            $idStatut = $idStatut != "" && $idStatut != null ? $idStatut : $contact->statutContact;
            $adresse = $adresse != "" && $adresse != null ? $adresse : $contact->adresseContact;
            $cp = $cp != "" && $cp != null ? $cp : $contact->codePostalContact;
            $ville = $ville != "" && $ville != null ? $ville : $contact->villeContact;
            $this->db->query("UPDATE wbcc_contact SET  civiliteContact=:civilite, prenomContact=:firstName, nomContact=:lastName, fullName=:fullName, telContact=:businessPhone, emailContact=:businessEmail, dateNaissance=:birthDate, skype=:skype, whatsapp=:whatsapp, statutContact=:category, referredBy=:referredBy, editDate=:editDate, isUser=:isUser, etatContact=:etatContact, refSource=:refSource, adresseContact=:adresse, codePostalContact=:cp, villeContact=:ville WHERE idContact=$idContact");
        } else {
            $this->db->query("INSERT INTO wbcc_contact(numeroContact, civiliteContact, prenomContact, nomContact, fullName, telContact, emailContact, dateNaissance, skype, whatsapp, statutContact, referredBy, editDate, createDate, isUser, etatContact, refSource, adresseContact, codePostalContact, villeContact) VALUES (:numeroContact, :civilite, :firstName, :lastName, :fullName, :businessPhone, :businessEmail, :birthDate, :skype, :whatsapp, :category, :referredBy, :editDate, :createDate, :isUser, :etatContact, :refSource, :adresse, :cp, :ville)");
            $this->db->bind("createDate",  date('Y-m-d h:i:s'), null);
            $this->db->bind("numeroContact", $numero, null);
        }


        $this->db->bind("civilite", $sexe, null);
        $this->db->bind("firstName", $prenom, null);
        $this->db->bind("lastName", $nom, null);
        $this->db->bind("fullName", $prenom . ' ' . $nom, null);
        $this->db->bind("businessPhone", $tel, null);
        $this->db->bind("businessEmail", $email, null);
        $this->db->bind("birthDate", $dateNaissance, null);
        $this->db->bind("skype", $pseudoSkype, null);
        $this->db->bind("whatsapp", $telWhatsapp, null);
        $this->db->bind("category", "$idStatut", null);
        $this->db->bind("referredBy", $referredBy, null);
        $this->db->bind("editDate", date('Y-m-d h:i:s'), null);
        $this->db->bind("isUser", $isUser != null && $isUser != "" ? $isUser : 0, null);
        $this->db->bind("etatContact", 1, null);
        $this->db->bind("refSource", $refSource, null);
        $this->db->bind("adresse", $adresse, null);
        $this->db->bind("ville", $ville, null);
        $this->db->bind("cp", $cp, null);
        if ($this->db->execute()) {
            if ($idContact != null && $idContact != "" && $idContact != "0") {
                $contact = $this->findById($idContact);
            } else {
                $contact = $this->findByNumero($numero);
            }
            if ($idCompany != "" && $idCompany != null && $idCompany != "0") {
                $this->insertContactCompany($contact->idContact, $idCompany);
            }
            return $contact;
        }
        return 0;
    }

    public function insertContactCompany($idContact, $idCompany)
    {
        $conCom =  $this->findByContactAndCompany($idContact, $idCompany);
        if (!$conCom) {
            $this->db->query("INSERT INTO wbcc_contact_company (idContactF, idCompanyF) VALUES ($idContact, $idCompany)");
            return $this->db->execute();
        }
    }

    public function findByContactAndCompany($idContact, $idCompany)
    {
        $this->db->query("SELECT * FROM wbcc_contact_company WHERE idContactF = $idContact AND idCompanyF = $idCompany LIMIT 1");
        return $this->db->single();
    }

    public function findById($idContact)
    {
        $this->db->query("SELECT * FROM wbcc_contact WHERE idContact = $idContact");
        return $this->db->single();
    }

    public function findByNumero($numero)
    {
        $this->db->query("SELECT * FROM wbcc_contact WHERE numeroContact = '$numero'");
        return $this->db->single();
    }

    public function getExperiences($idCompte)
    {
        $this->db->query("SELECT * FROM ewbcc_experience WHERE idCompteF = $idCompte");
        return $this->db->resultSet();
    }

    public function getFormations($idCompte)
    {
        $this->db->query("SELECT * FROM ewbcc_formation WHERE idCompteF = $idCompte");
        return $this->db->resultSet();
    }

    public function getCompetences($idCompte)
    {
        $this->db->query("SELECT * FROM ewbcc_competence WHERE idCompteF = $idCompte");
        return $this->db->resultSet();
    }

    public function getLangues($idCompte)
    {
        $this->db->query("SELECT * FROM ewbcc_langue, ewbcc_compte_langue WHERE idCompteF = $idCompte AND idLangueF = idLangue");
        return $this->db->resultSet();
    }

    public function getDivers($idCompte)
    {
        $this->db->query("SELECT * FROM ewbcc_divers WHERE idCompteF = $idCompte");
        return $this->db->resultSet();
    }
    /***********   ESPOIR  ********* */


    public function getInterlocuteurExpertCie($idOpportunity)
    {
        $this->db->query("SELECT * FROM wbcc_contact c 
                            JOIN wbcc_opportunity op ON(c.idContact=op.idExpertCompanyF)
                            WHERE op.idOpportunity =$idOpportunity ");
        return $this->db->single();
    }
}
