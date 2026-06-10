<?php

class ContactGroup extends Model
{
    private $table_contact = "wbccgroup_contact";
    private $table_company = "wbccgroup_company";
    private $table_company_contact = "wbccgroup_company_contact";
    private $table_ticket_contact = "wbccgroup_ticket_contact";
    private $table_boite_mail_contact = "wbccgroup_boite_mail_contact";
    private $table_boite_whatsapp_contact = "wbccgroup_boite_whatsapp_contact";
    private $table_boite_sms_contact = "wbccgroup_boite_sms_contact";
    private $table_contact_document = "wbccgroup_contact_document";
    public function saveContactInCompany($idContact, $civilite, $prenom, $nom, $tel, $email, $poste, $statut, $idCompany)
    {
        $today = date("Y-m-d H:i");
        $numeroContact = "CON" . date("dmYHis");

        $contact = false;
        if ($email != "") {
            $contact = findItemByColumn("$this->table_contact", "email", $email);
        }
        if (!$contact) {
            if ($tel != "") {
                $contact = findItemByColumn("$this->table_contact", "tel", $tel);
            }
        }
        if ($contact) {
            $idContact = $contact->idContact;
        }

        if ($idContact != '0' && $idContact != null && $idContact != '') {
            $this->db->query("UPDATE $this->table_contact SET 
                    prenom = :prenom, 
                    nom = :nom, 
                    tel = :tel, 
                    email = :email, 
                    dateEdition = '$today',
                    statut = :statut, 
                    poste = :poste, 
                    civilite = :civilite
                    WHERE idContact = $idContact");
        } else {
            $this->db->query("INSERT INTO $this->table_contact(numeroContact,prenom,nom,tel,email,statut,civilite,poste) VALUES ('$numeroContact',:prenom,:nom,:tel,:email,:statut,:civilite,:poste)");
        }
        $this->db->bind(':civilite', $civilite);
        $this->db->bind(':prenom', $prenom);
        $this->db->bind(':nom', $nom);
        $this->db->bind(':tel', $tel);
        $this->db->bind(':email', $email);
        $this->db->bind(':statut', $statut);
        $this->db->bind(':poste', $poste);
        if ($this->db->execute()) {
            if ($idCompany != null) {
                if ($idContact == '0' || $idContact == null || $idContact == '') {
                    $this->db->query("SELECT * FROM $this->table_contact WHERE numeroContact = '$numeroContact'");
                    $contact = $this->db->single();
                    if ($contact) {
                        $idContact = $contact->idContact;
                    }
                }
                if ($idContact != '0' && $idContact != null && $idContact != '') {
                    if (strtolower($poste) == 'responsable' || strtolower($poste) == 'gerant') {
                        $this->db->query("UPDATE $this->table_company SET idGerantF=$idContact WHERE idCompany=$idCompany");
                        $this->db->execute();
                    }
                    $this->db->query("SELECT * FROM $this->table_company_contact  WHERE idCompanyF=$idCompany AND idContactF=$idContact");
                    $conComp = $this->db->single();
                    if ($conComp) {
                        return $idContact;
                    } else {
                        $this->db->query("INSERT INTO $this->table_company_contact (idCompanyF,idContactF) VALUES($idCompany,$idContact)");
                        $this->db->execute();
                        return $idContact;
                    }
                }
            } else {
                return $idContact;
            }
        }
    }


    public function findByPhone($phone)
    {
        if (!$phone || trim($phone) === '') return null;

        // Nettoyage du numéro (supprimer espaces / + / tirets)
        $clean = preg_replace('/\D+/', '', $phone);

        // 1️⃣ Chercher dans les contacts
        $this->db->query("SELECT idContact AS id FROM $this->table_contact 
                        WHERE REPLACE(REPLACE(REPLACE(tel, ' ', ''), '-', ''), '+', '') LIKE :tel 
                        LIMIT 1");
        $this->db->bind(':tel', "%$clean%");
        $contact = $this->db->single();

        if ($contact) {
            return [
                'type' => 'contact',
                'id' => $contact->id
            ];
        }

        // 2️⃣ Chercher dans les sociétés
        $this->db->query("SELECT idCompany AS id FROM $this->table_company 
                        WHERE REPLACE(REPLACE(REPLACE(businessPhone, ' ', ''), '-', ''), '+', '') LIKE :tel 
                        LIMIT 1");
        $this->db->bind(':tel', "%$clean%");
        $company = $this->db->single();

        if ($company) {
            return [
                'type' => 'company',
                'id' => $company->id
            ];
        }

        return null;
    }


    public function findByPhoneGlobal($phone)
    {
        if (!$phone || trim($phone) === '') {
            return null;
        }

        // Nettoyage du numéro
        $clean = preg_replace('/\D+/', '', $phone);

        // 1️⃣ Recherche dans CONTACTS
        $this->db->query("
            SELECT idContact AS id
            FROM $this->table_contact
            WHERE REPLACE(REPLACE(REPLACE(tel, ' ', ''), '-', ''), '+', '') LIKE :tel 
            LIMIT 1
        ");
        $this->db->bind(':tel', "%$clean%");
        $contact = $this->db->single();

        if ($contact) {
            return [
                "type" => "contact",
                "id"   => $contact->id
            ];
        }

        // 2️⃣ Recherche dans SOCIÉTÉS
        $this->db->query("
            SELECT idCompany AS id
            FROM $this->table_company 
            WHERE REPLACE(REPLACE(REPLACE(businessPhone, ' ', ''), '-', ''), '+', '') LIKE :tel
            LIMIT 1
        ");
        $this->db->bind(':tel', "%$clean%");
        $company = $this->db->single();

        if ($company) {
            return [
                "type" => "company",
                "id"   => $company->id
            ];
        }

        return null;
    }



    public function getAllContacts()
    {
        $this->db->query("SELECT * FROM $this->table_contact ORDER BY idContact DESC");
        return $this->db->resultSet();
    }


    public function getContactByCompany($id)
    {
        $this->db->query("SELECT * FROM $this->table_contact, $this->table_company_contact  WHERE idContact = idContactF AND idCompanyF = $id ");
        return $this->db->resultSet();
    }

    public function getCompanyByContact($idContact)
    {
        $this->db->query("SELECT c.* FROM $this->table_company c JOIN $this->table_company_contact  cc ON c.idCompany = cc.idCompanyF
            WHERE cc.idContactF = :idContact
        ");
        $this->db->bind(':idContact', $idContact);
        return $this->db->resultSet();
    }

    public function getIdContactByTel($tel)
    {
        $this->db->query("SELECT idContact FROM $this->table_contact WHERE tel = :tel LIMIT 1");
        $this->db->bind(':tel', $tel);
        $contact = $this->db->single();
        return $contact ? $contact->idContact : null;
    }

    public function getIdContactByEmail($email)
    {
        $this->db->query("SELECT idContact FROM $this->table_contact WHERE email = :email LIMIT 1");
        $this->db->bind(':email', $email);
        $contact = $this->db->single();
        return $contact ? $contact->idContact : null;
    }

    public function getIdContactByWhatsapp($whatsapp)
    {
        $this->db->query("SELECT idContact FROM $this->table_contact WHERE whatsapp = :whatsapp LIMIT 1");
        $this->db->bind(':whatsapp', $whatsapp);
        $contact = $this->db->single();
        return $contact ? $contact->idContact : null;
    }

    public function saveContact($data, $type = 'insert')
    {
        try {
            // Log détaillé des données avant traitement
            // error_log('DÉBUT ' . ($type === 'insert' ? 'INSERTION' : 'MISE À JOUR') . ' CONTACT - Données reçues: ' . print_r($data, true));

            // Vérification pour update
            if ($type === 'update') {
                $this->db->query("SELECT idContact FROM $this->table_contact WHERE idContact = :id");
                $this->db->bind(':id', $data['idContact']);
                $existingContact = $this->db->single();
            }

            // Choix de la requête basé sur le type
            $query = $type === 'insert'
                ? "INSERT INTO $this->table_contact (
                    numeroContact, prenom, nom, tel, telFixe, telPro, telFixePro, email, adresse, codePostal, ville,  
                    dateCreation, dateEdition, auteur, idAuteur, statut, civilite,
                    departement, businessState, whatsapp, instagram, facebook, skype, linkedin,
                    jobtitle, referent, dateRappel, departementFonction, adressePro, codePostalPro, villePro, departementPro, regionPro
                ) VALUES (
                    :numeroContact, :prenom, :nom, :tel, :telFixe,:telPro, :telFixePro, :email, :adresse, :codePostal, :ville,
                    :dateCreation, :dateEdition, :auteur, :idAuteur, :statut, :civilite,
                    :departement, :region, :whatsapp, :instagram, :facebook, :skype, :linkedin,
                    :jobtitle, :referent, :dateRappel, :departementFonction, :adressePro, :codePostalPro, :villePro, :departementPro, :regionPro
                )"
                : "UPDATE $this->table_contact SET 
                    prenom = :prenom, 
                    nom = :nom, 
                    tel = :tel, 
                    telFixe = :telFixe, 
                    telPro = :telPro, 
                    telFixePro = :telFixePro, 
                    email = :email, 
                    adresse = :adresse, 
                    codePostal = :codePostal, 
                    ville = :ville, 
                    dateEdition = :dateEdition, 
                    auteur = :auteur, 
                    idAuteur = :idAuteur, 
                    statut = :statut, 
                    civilite = :civilite,
                    departement = :departement,
                    businessState = :region,
                    whatsapp = :whatsapp, 
                    instagram = :instagram, 
                    facebook = :facebook, 
                    skype = :skype, 
                    linkedin = :linkedin,
                    jobtitle = :jobtitle,
                    referent = :referent,
                    dateRappel = :dateRappel,
                    departementFonction =:departementFonction,
                    adressePro=:adressePro,
                    codePostalPro =:codePostalPro,
                    villePro =:villePro,
                    departementPro =:departementPro,
                    regionPro =:regionPro
                    WHERE idContact = :idContact";

            $this->db->query($query);

            // Préparation des bindings
            $bindings = [
                ':prenom' => $data['prenom'],
                ':nom' => $data['nom'],
                ':tel' => $data['tel1'] ?? $data['tel'],
                ':telFixe' => $data['telFixe'] ?? "",
                ':telPro' => $data['telPro'] ?? "",
                ':telFixePro' => $data['telFixePro'] ?? "",
                ':email' => $data['email'],
                ':adresse' => $data['adresse1'] ?? $data['adresse'],
                ':codePostal' => $data['codePostal'] ?? '',
                ':ville' => $data['ville'] ?? '',
                ':dateEdition' => $data['dateEdition'],
                ':auteur' => $data['auteur'],
                ':idAuteur' => $data['idAuteur'],
                ':statut' => $data['statut'] ?? "",
                ':civilite' => $data['civilite'] ?? '',
                ':departement' => $data['departement'] ?? '',
                ':region' => $data['region'] ?? '',
                ':whatsapp' => $data['whatsapp'] ?? '',
                ':instagram' => $data['instagram'] ?? '',
                ':facebook' => $data['facebook'] ?? '',
                ':skype' => $data['skype'] ?? '',
                ':linkedin' => $data['linkedin'] ?? '',
                ':jobtitle' => $data['jobtitle'] ?? '',
                ':referent' => $data['referent'] ?? null,
                ':dateRappel' => $data['dateRappel'] ?? null,
                ':departementFonction' => $data['departementFonction'] ?? null,
                ':adressePro' => $data['adressePro'] ?? null,
                ':codePostalPro' => $data['codePostalPro'] ?? null,
                ':villePro' => $data['villePro'] ?? null,
                ':departementPro' => $data['departementPro'] ?? null,
                ':regionPro' => $data['regionPro'] ?? null,
            ];

            // Ajouts spécifiques selon le type
            if ($type === 'insert') {
                $bindings[':numeroContact'] = $data['numeroContact'];
                $bindings[':dateCreation'] = $data['dateCreation'];
            } else {
                $bindings[':idContact'] = $data['idContact'];
            }

            // error_log('Binding des paramètres: ' . print_r($bindings, true));

            // Binding des paramètres
            foreach ($bindings as $param => $value) {
                $this->db->bind($param, $value);
            }

            // Exécution de la requête
            $result = $this->db->execute();
            // error_log('Résultat de l\'exécution: ' . ($result ? 'Succès' : 'Échec'));

            if ($result) {
                $returnId = $type === 'insert'
                    ? $this->db->lastInsertId()
                    : $data['idContact'];

                // error_log($type === 'insert'
                //     ? 'Contact inséré avec succès. ID: ' . $returnId
                //     : 'Contact mis à jour avec succès. ID: ' . $returnId);

                return $returnId;
            } else {
                // error_log($type === 'insert'
                //     ? 'Échec de l\'insertion du contact.'
                //     : 'Échec de la mise à jour du contact.');
                return false;
            }
        } catch (Exception $e) {
            // error_log(($type === 'insert'
            //     ? 'Exception lors de l\'insertion'
            //     : 'Exception lors de la mise à jour') . ' du contact: ' . $e->getMessage());
            return false;
        }
    }

    public function findById($idContact)
    {
        $this->db->query("SELECT * FROM $this->table_contact WHERE idContact = :idContact");
        $this->db->bind(':idContact', $idContact);
        return $this->db->single();
    }

    public function findByNumero($numero)
    {
        $this->db->query("SELECT * FROM $this->table_contact WHERE numeroContact = '$numero'");
        return $this->db->single();
    }


    public function updateContactQualification($contactId, $qualificationLevel)
    {
        $this->db->query("UPDATE $this->table_contact 
                      SET qualification_level = :qualificationLevel 
                      WHERE idContact = :contactId");

        $this->db->bind(':qualificationLevel', $qualificationLevel);
        $this->db->bind(':contactId', $contactId);
        return $this->db->execute();
    }


    public function removeAssociation($contactId, $companyId)
    {
        $this->db->query("DELETE FROM $this->table_company_contact  
                          WHERE idContactF = :contactId AND idCompanyF = :companyId");
        $this->db->bind(':contactId', $contactId);
        $this->db->bind(':companyId', $companyId);
        return $this->db->execute();
    }


    public function linkContactToCompany($contactId, $companyId)
    {
        // Vérification de l'existence préalable de la relation
        $this->db->query("SELECT idCompanyContact FROM $this->table_company_contact 
                          WHERE idContactF = :contactId AND idCompanyF = :companyId");
        $this->db->bind(':contactId', $contactId);
        $this->db->bind(':companyId', $companyId);
        $existing = $this->db->single();
        if ($existing) {
            // La relation existe déjà, pas besoin de la recréer
            return true;
        }

        // Création de la relation
        $this->db->query("INSERT INTO $this->table_company_contact (idContactF, idCompanyF, dateAssociation) 
                         VALUES (:contactId, :companyId, NOW())");
        $this->db->bind(':contactId', $contactId);
        $this->db->bind(':companyId', $companyId);
        return $this->db->execute();
    }

    public function linkContactToTicket($contactId, $ticketSvg = null, $idTicket = null)
    {
        // Vérification de l'existence préalable de la relation
        $this->db->query("SELECT * FROM $this->table_ticket_contact 
                          WHERE idContactF = :contactId AND idTicketSvgF = :ticketSvg AND idTicketF=:idTicket LIMIT 1");
        $this->db->bind(':contactId', $contactId);
        $this->db->bind(':ticketSvg', $ticketSvg);
        $this->db->bind(':idTicket', $idTicket);
        $existing = $this->db->single();
        if ($existing) {
            // La relation existe déjà, pas besoin de la recréer
            return true;
        } else {
            // Création de la relation
            $this->db->query("INSERT INTO $this->table_ticket_contact (idContactF, idTicketSvgF, idTicketF) 
                         VALUES (:contactId, :ticketSvg, :idTicket)");
            $this->db->bind(':contactId', $contactId);
            $this->db->bind(':ticketSvg', $ticketSvg);
            $this->db->bind(':idTicket', $idTicket);
            return $this->db->execute();
        }
    }


    public function linkContactToTicketWhatsapp($contactId, $ticketSvgWhatsapp = null, $idTicket = null)
    {
        // Vérification de l'existence préalable de la relation
        $this->db->query("SELECT * FROM $this->table_ticket_contact 
                          WHERE idContactF = :contactId AND ticketSvgWhatsappF = :ticketSvgWhatsapp AND idTicketF=:idTicket LIMIT 1");
        $this->db->bind(':contactId', $contactId);
        $this->db->bind(':ticketSvgWhatsapp', $ticketSvgWhatsapp);
        $this->db->bind(':idTicket', $idTicket);
        $existing = $this->db->single();
        if ($existing) {
            // La relation existe déjà, pas besoin de la recréer
            return true;
        } else {
            // Création de la relation
            $this->db->query("INSERT INTO $this->table_ticket_contact (idContactF, ticketSvgWhatsappF, idTicketF) 
                         VALUES (:contactId, :ticketSvgWhatsapp, :idTicket)");
            $this->db->bind(':contactId', $contactId);
            $this->db->bind(':ticketSvgWhatsapp', $ticketSvgWhatsapp);
            $this->db->bind(':idTicket', $idTicket);
            return $this->db->execute();
        }
    }

    public function linkContactToTicketSms($contactId, $ticketSvgSms = null, $idTicket = null)
    {
        // Vérification de l'existence préalable de la relation
        $this->db->query("SELECT * FROM $this->table_ticket_contact 
                          WHERE idContactF = :contactId AND ticketSvgSmsF = :ticketSvgSms AND idTicketF=:idTicket LIMIT 1");
        $this->db->bind(':contactId', $contactId);
        $this->db->bind(':ticketSvgSms', $ticketSvgSms);
        $this->db->bind(':idTicket', $idTicket);
        $existing = $this->db->single();
        if ($existing) {
            // La relation existe déjà, pas besoin de la recréer
            return true;
        } else {
            // Création de la relation
            $this->db->query("INSERT INTO $this->table_ticket_contact (idContactF, ticketSvgSmsF, idTicketF) 
                         VALUES (:contactId, :ticketSvgSms, :idTicket)");
            $this->db->bind(':contactId', $contactId);
            $this->db->bind(':ticketSvgSms', $ticketSvgSms);
            $this->db->bind(':idTicket', $idTicket);
            return $this->db->execute();
        }
    }


    public function linkContactToBoiteMail($contactId, $boiteMail = null)
    {
        // Vérification de l'existence préalable de la relation
        $this->db->query("SELECT * FROM $this->table_boite_mail_contact 
                          WHERE idContactF = :contactId AND idBoiteMailF = :idBoiteMailF LIMIT 1");
        $this->db->bind(':contactId', $contactId);
        $this->db->bind(':idBoiteMailF', $boiteMail);
        $existing = $this->db->single();
        if ($existing) {
            // La relation existe déjà, pas besoin de la recréer
            return true;
        } else {
            // Création de la relation
            $this->db->query("INSERT INTO $this->table_boite_mail_contact (idContactF, idBoiteMailF) 
                         VALUES (:contactId, :idBoiteMailF)");
            $this->db->bind(':contactId', $contactId);
            $this->db->bind(':idBoiteMailF', $boiteMail);
            return $this->db->execute();
        }
    }


    public function linkContactToBoiteWhatsapp($contactId, $idBoiteWhatsapp = null)
    {
        // Vérification de l'existence préalable de la relation
        $this->db->query("SELECT * FROM $this->table_boite_whatsapp_contact
                          WHERE idContactF = :contactId AND idBoiteWhatsappF = :idBoiteWhatsappF LIMIT 1");
        $this->db->bind(':contactId', $contactId);
        $this->db->bind(':idBoiteWhatsappF', $idBoiteWhatsapp);
        $existing = $this->db->single();
        if ($existing) {
            // La relation existe déjà, pas besoin de la recréer
            return true;
        } else {
            // Création de la relation
            $this->db->query("INSERT INTO $this->table_boite_whatsapp_contact(idContactF, idBoiteWhatsappF) 
                         VALUES (:contactId, :idBoiteWhatsappF)");
            $this->db->bind(':contactId', $contactId);
            $this->db->bind(':idBoiteWhatsappF', $idBoiteWhatsapp);

            return $this->db->execute();
        }
    }

    public function linkContactToBoiteSms($contactId, $idBoiteSms = null)
    {
        // Vérification de l'existence préalable de la relation
        $this->db->query("SELECT * FROM $this->table_boite_sms_contact 
                          WHERE idContactF = :contactId AND idBoiteSmsF = :idBoiteSmsF LIMIT 1");
        $this->db->bind(':contactId', $contactId);
        $this->db->bind(':idBoiteSmsF', $idBoiteSms);
        $existing = $this->db->single();
        if ($existing) {
            // La relation existe déjà, pas besoin de la recréer
            return true;
        } else {
            // Création de la relation
            $this->db->query("INSERT INTO $this->table_boite_sms_contact (idContactF, idBoiteSmsF) 
                         VALUES (:contactId, :idBoiteSmsF)");
            $this->db->bind(':contactId', $contactId);
            $this->db->bind(':idBoiteSmsF', $idBoiteSms);

            return $this->db->execute();
        }
    }

    public function linkContactToDocument($contactId, $documentId)
    {
        // Vérification si la relation existe déjà
        $this->db->query("SELECT * FROM $this->table_contact_document
                      WHERE idContactF = :contactId AND idDocumentF = :documentId
                      LIMIT 1");
        $this->db->bind(':contactId', $contactId);
        $this->db->bind(':documentId', $documentId);
        $existing = $this->db->single();

        if ($existing) {
            // La relation existe déjà
            return true;
        } else {
            // Création de la relation
            $this->db->query("INSERT INTO $this->table_contact_document (idContactF, idDocumentF) 
                          VALUES (:contactId, :documentId)");
            $this->db->bind(':contactId', $contactId);
            $this->db->bind(':documentId', $documentId);

            return $this->db->execute();
        }
    }

    public function findContactByEmailOrPhone($email, $phone)
    {
        $this->db->query("SELECT * FROM $this->table_contact 
                     WHERE (email = :email AND email != '') 
                     OR (tel = :tel AND tel != '') 
                     LIMIT 1");
        $this->db->bind(':email', $email);
        $this->db->bind(':tel', $phone);
        return $this->db->single();
    }

    public function updateContact($idContact, $data)
    {
        $columns = array_keys($data);
        $updateFields = implode(", ", array_map(fn($col) => "$col = :$col", $columns));

        $sql = "UPDATE $this->table_contact SET $updateFields WHERE idContact = :idContact";
        $this->db->query($sql);

        foreach ($data as $key => $value) {
            $this->db->bind(":$key", $value);
        }
        $this->db->bind(':idContact', $idContact);

        return $this->db->execute();
    }

    public function createContact($data)
    {
        $columns = array_keys($data);
        $fields = implode(", ", $columns);
        $placeholders = implode(", ", array_map(fn($col) => ":$col", $columns));

        $sql = "INSERT INTO $this->table_contact ($fields) VALUES ($placeholders)";
        $this->db->query($sql);

        foreach ($data as $key => $value) {
            $this->db->bind(":$key", $value);
        }

        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }
        return false;
    }
}
