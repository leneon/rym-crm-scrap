<?php

class CompanyGroup extends Model
{
    private $table_company = "wbccgroup_company";

    public function __construct()
    {
        parent::__construct();
    }

    public function getCompaniesNonFranchise()
    {
        $this->db->query("SELECT * FROM $this->table_company WHERE (franchise IS NULL OR franchise = '')  AND (integre IS NULL OR integre = '') ");
        return $this->db->resultSet();
    }

    public function getIndustryCompany()
    {
        $this->db->query("SELECT DISTINCT(industry) FROM $this->table_company WHERE industry IS NOT NULL && industry != ''");
        return $this->db->resultSet();
    }
    public function findQuestScript($id, $table, $type)
    {
        $column = $type == "B2B" ||  $type == "PARTENARIAT"  || $type == "GENERALE" ? "idCompanyGroupF" : "idContactGroupF";

        $this->db->query("SELECT * FROM $table WHERE $column = $id");
        return $this->db->single();
    }

    public function findQuestScriptBatirymB2b($id)
    {
        $this->db->query("SELECT * FROM wbccgroup_quest_campagne_batirym_b2b WHERE idCompanyGroupF = $id");
        return $this->db->single();
    }
    public function findQuestScriptCbB2c($id)
    {
        $this->db->query("SELECT * FROM wbccgroup_quest_campagne_cb_b2c WHERE idCompanyGroupF = $id");
        return $this->db->single();
    }

    public function findQuestScriptHbB2c($id)
    {
        $this->db->query("SELECT * FROM wbccgroup_quest_campagne_hb_b2c WHERE idCompanyGroupF = $id");
        return $this->db->single();
    }

    public function findQuestScriptHbB2b($id)
    {
        $this->db->query("SELECT * FROM wbccgroup_quest_campagne_hb_b2b WHERE idCompanyGroupF = $id");
        return $this->db->single();
    }
    public function findQuestScriptCb($id)
    {
        $this->db->query("SELECT * FROM wbccgroup_quest_campagne_cb WHERE idCompanyGroupF = $id");
        return $this->db->single();
    }
    public function select($col = "*"): self
    {
        $this->selectAtr = '';
        $this->selectAtr = "SELECT " . $col . "FROM " . $this->table_company;
        return $this;
    }


    public function getCategoriesDO()
    {
        $sql = "SELECT * FROM wbcc_categorie_do";
        $this->db->query($sql);
        return $this->db->resultSet();
    }

    public function getSubCategoriesDO($idCategorieDO = null)
    {
        if ($idCategorieDO) {
            // Récupérer les sous-catégories pour une catégorie spécifique
            $sql = "SELECT * FROM wbcc_sous_categorie_do WHERE idCategorieF = :idCategorieF";
            $this->db->query($sql);
            $this->db->bind(':idCategorieF', $idCategorieDO);
        } else {
            // Récupérer toutes les sous-catégories
            $sql = "SELECT * FROM wbcc_sous_categorie_do";
            $this->db->query($sql);
        }

        return $this->db->resultSet();
    }

    public function update(): self
    {
        $this->updateAtr = '';
        $this->updateAtr = "UPDATE " . $this->table_company;
        return $this;
    }

    public function getCompaniesByIdStatut($idStatut)
    {
        return $this->select()
            ->where("category LIKE '%$idStatut%' OR sousCategorieDO LIKE '%$idStatut%'")
            ->doQuery();
    }

    public function getAllCompanies($type = "", $orderBy = "")
    {
        $sql = "";
        if ($type != "") {
            $sql .= " WHERE qualification = $type";
        }
        if ($orderBy != "") {
            $sql .= " ORDER BY $orderBy";
        }
        $sql = "SELECT * FROM {$this->table_company} $sql";
        $this->db->query($sql);
        return $this->db->resultSet();
    }

    public function saveCompany(
        $numeroCompany = null,
        $name = '',
        $enseigne = '',
        $businessPhone = '',
        $email = '',
        $webaddress = '',
        $category = '',
        $businessLine1 = '',
        $businessLine2 = '',
        $businessPostalCode = '',
        $businessCity = '',
        $businessState = '',
        $region = '',
        $businessCountryName = '',
        $numeroRCS = '',
        $villeRCS = '',
        $numeroSiret = '',
        $siccode = '',
        $idAuteur = '',
        $auteur = '',
        $numEmployees = '',
        $revenue = '',
        $idCompany = null,
        $idAuteurLastEdit = null,
        $auteurLastEdit = null,
        $email2 = '',
        $industry = '',
        $metier = '',
        $anneeAffaire = '',
        $chiffreAffaire = '',
        $whatsapp = '',
        $skype = '',
        $linkedin = '',
        $facebook = '',
        $instagram = '',
        $dateCreationJuridique = '',
        $franchise = '',
        $integre = '',
        $idFederation = null,
        $idFormeJuridiqueF = null,
        $categorieDO = '',
        $sousCategorieDO = '',
        $commentaire = '',
        $description = '',
        $kbs = '',
        $campagneName = "",
        $isImported = "0",
        $isPrivate = "0",
        $checkUniqueness = false,   // <-- Nouvelle variable booléenne,
        $formeJuridique = ""
    ) {
        $isUpdate = !empty($idCompany);
        // Correction numéro RCS par défaut si absent et SIRET existe
        if (empty($numeroRCS) && !empty($numeroSiret) && strlen($numeroSiret) >= 9) {
            $numeroRCS = substr($numeroSiret, 0, 9);
        }

        // Validation idFederation
        if (empty($idFederation)) {
            $idFederation = null;
        } else {
            $this->db->query("SELECT idCompany FROM {$this->table_company} WHERE idCompany = :idFederation");
            $this->db->bind(':idFederation', $idFederation);
            if (!$this->db->single()) {
                $idFederation = null;
            }
        }

        // Toujours faire les vérifications d'unicité (email, siret, tel, etc)
        // if ($checkUniqueness) 
        {
            if ($isUpdate) {
                // Vérifier unicité SIRET
                if (!empty($numeroSiret)) {
                    $this->db->query("SELECT idCompany FROM {$this->table_company} WHERE numeroSiret = :numeroSiret AND idCompany != :idCompany LIMIT 1");
                    $this->db->bind(':numeroSiret', $numeroSiret);
                    $this->db->bind(':idCompany', $idCompany);
                    if ($this->db->single()) {
                        return "Le numéro SIRET est déjà utilisé par une autre entreprise";
                    }
                } else {
                    // Vérifier unicité email
                    if (!empty($email)) {
                        $this->db->query("SELECT idCompany FROM {$this->table_company} WHERE email = :email AND idCompany != :idCompany LIMIT 1");
                        $this->db->bind(':email', $email);
                        $this->db->bind(':idCompany', $idCompany);
                        if ($this->db->single()) {
                            return "Email déjà utilisé par une autre entreprise";
                        }
                    } else {
                        // Vérifier unicité businessPhone
                        if (!empty($businessPhone)) {
                            $this->db->query("SELECT idCompany FROM {$this->table_company} WHERE businessPhone = :businessPhone AND idCompany != :idCompany LIMIT 1");
                            $this->db->bind(':businessPhone', $businessPhone);
                            $this->db->bind(':idCompany', $idCompany);
                            if ($this->db->single()) {
                                return "Le numéro de téléphone est déjà utilisé par une autre entreprise";
                            }
                        } else {
                            // Vérifier unicité name
                            if (!empty($name)) {
                                $this->db->query("SELECT idCompany FROM {$this->table_company} WHERE name = :name AND idCompany != :idCompany LIMIT 1");
                                $this->db->bind(':name', $name);
                                $this->db->bind(':idCompany', $idCompany);
                                if ($this->db->single()) {
                                    return "Le nom est déjà utilisé par une autre entreprise";
                                }
                            }
                        }
                    }
                }
            } else {
                // Ajout
                if (!$checkUniqueness) {
                    if (!empty($numeroSiret) && findItemByColumn($this->table_company, 'numeroSiret', $numeroSiret)) {
                        return "Le numéro SIRET est déjà utilisé";
                    }
                    if (!empty($email) && findItemByColumn($this->table_company, 'email', $email)) {
                        return "Email déjà utilisé";
                    }
                    if (!empty($businessPhone) && findItemByColumn($this->table_company, 'businessPhone', $businessPhone)) {
                        return "Le numéro de téléphone est déjà utilisé";
                    }
                    if (!empty($name) && findItemByColumn($this->table_company, 'name', $name)) {
                        return "Le nom est déjà utilisé";
                    }
                } else {
                    if (!empty($numeroSiret)) {
                        $company =  findItemByColumn($this->table_company, 'numeroSiret', $numeroSiret);
                        if ($company) {
                            $idCompany = $company->idCompany;
                            $isUpdate = true;
                        }
                    } else {
                        if (!empty($email)) {
                            $company =  findItemByColumn($this->table_company, 'email', $email);
                            if ($company) {
                                $idCompany = $company->idCompany;
                                $isUpdate = true;
                            }
                        } else {
                            if (!empty($businessPhone)) {
                                $company =  findItemByColumn($this->table_company, 'businessPhone', str_replace(" ", "", $businessPhone));
                                if ($company) {
                                    $idCompany = $company->idCompany;
                                    $isUpdate = true;
                                }
                            } else {
                                if (!empty($name)) {
                                    $company =  findItemByColumn($this->table_company, 'name', $name);
                                    if ($company) {
                                        $idCompany = $company->idCompany;
                                        $isUpdate = true;
                                    }
                                } else {
                                }
                            }
                        }
                    }
                }
            }
        }

        // Qualification : vérifie champs obligatoires pour qualification
        $hasAllFields = !empty($name)
            && !empty($enseigne)
            && !empty($businessPhone)
            && !empty($email)
            && !empty($categorieDO)
            && !empty($businessLine1)
            && !empty($businessPostalCode)
            && !empty($businessCity)
            && !empty($numeroSiret)
            && !empty($siccode)
            && !empty($industry)
            && !empty($metier)
            && !empty($franchise)
            && !empty($integre);

        $hasAssociatedContact = false;
        if ($isUpdate) {
            $this->db->query("SELECT * FROM wbccgroup_company_contact WHERE idCompanyF = :idCompany");
            $this->db->bind('idCompany', $idCompany);
            $result = $this->db->resultSet();
            $hasAssociatedContact = sizeof($result) > 0;
        }

        $qualification = ($hasAllFields && $hasAssociatedContact) ? 1 : 0;

        if ($isUpdate) {
            // Construction dynamique de la requête UPDATE
            $updateFields = [];
            $bindParams = [];

            // Si $checkUniqueness === true, on ne met à jour que les champs non vides
            // Sinon, on met à jour tous les champs, même vides
            $fields = [
                'name' => $name,
                'enseigne' => $enseigne,
                'businessPhone' => $businessPhone,
                'email' => $email,
                'webaddress' => $webaddress,
                'category' => $category,
                'businessLine1' => $businessLine1,
                'businessLine2' => $businessLine2,
                'businessPostalCode' => $businessPostalCode,
                'businessCity' => $businessCity,
                'businessState' => $businessState,
                'region' => $region,
                'numeroRCS' => $numeroRCS,
                'villeRCS' => $villeRCS,
                'numeroSiret' => $numeroSiret,
                'siccode' => $siccode,
                'numEmployees' => ($numEmployees !== '' && $numEmployees !== null) ? $numEmployees : 0,
                'revenue' => $revenue,
                'email2' => $email2,
                'industry' => $industry,
                'metier' => $metier,
                'anneeAffaire' => $anneeAffaire,
                'chiffreAffaire' => $chiffreAffaire,
                'whatsapp' => $whatsapp,
                'skype' => $skype,
                'linkedin' => $linkedin,
                'facebook' => $facebook,
                'instagram' => $instagram,
                'dateCreationJuridique' => $dateCreationJuridique,
                'idFormeJuridiqueF' => ($idFormeJuridiqueF !== '' && $idFormeJuridiqueF !== null) ? $idFormeJuridiqueF : null,
                'formeJuridique' => $formeJuridique,
                'franchise' => $franchise,
                'integre' => $integre,
                'categorieDO' => $categorieDO,
                'sousCategorieDO' => $sousCategorieDO,
                'commentaire' => $commentaire,
                'description' => $description,
                'kbs' => $kbs,
                'campagneName' => $campagneName,
                'isImported' => $isImported,
                'isPrivate' => $isPrivate,
                'idAuteurLastEdit' => $idAuteurLastEdit,
                'auteurLastEdit' => $auteurLastEdit,
                'qualification' => $qualification,
                'idFederation' => $idFederation
            ];

            foreach ($fields as $field => $value) {
                if ($checkUniqueness) {
                    // Ne mettre à jour que si la valeur est non vide (null ou '' exclus)
                    if ($value !== '' && $value !== null) {
                        $updateFields[] = "$field = :$field";
                        $bindParams[$field] = $value;
                    }
                } else {
                    // Mettre à jour toujours (même valeur vide)
                    $updateFields[] = "$field = :$field";
                    $bindParams[$field] = $value;
                }
            }

            if (empty($updateFields)) {
                return "Aucun champ à mettre à jour";
            }

            if ($checkUniqueness) {
                // Ne mettre à jour que si la valeur est non vide (null ou '' exclus)

                $updateFields[] = "idAuteurLastEdit = :idAuteurLastEdit";
                $bindParams['idAuteurLastEdit'] = $idAuteurLastEdit;

                $updateFields[] = "auteurLastEdit = :auteurLastEdit";
                $bindParams["auteurLastEdit"] = $auteurLastEdit;

                $updateFields[] = "editDate = :editDate";
                $bindParams['editDate'] = date('Y-m-d H:i:s');
            }

            $sql = "UPDATE {$this->table_company} SET " . implode(", ", $updateFields) . " WHERE idCompany = :idCompany";
            $this->db->query($sql);
            foreach ($bindParams as $param => $val) {
                $this->db->bind(":$param", $val);
            }
            $this->db->bind(':idCompany', $idCompany);

            if ($this->db->execute()) {
                return $idCompany;
            } else {
                return "Erreur lors de la mise à jour de l'entreprise";
            }
        } else {
            // Ajout (insert) : on insère tous les champs comme avant

            $sql = "INSERT INTO {$this->table_company} 
            (numeroCompany, name, enseigne, businessPhone, email, webaddress, category, businessLine1, businessLine2,
            businessPostalCode, businessCity, businessState, region, businessCountryName, numeroRCS, villeRCS, numeroSiret,
            siccode, idAuteur, auteur, numEmployees, revenue, email2, industry, metier, anneeAffaire, chiffreAffaire,
            whatsapp, skype, linkedin, facebook, instagram, dateCreationJuridique, franchise, integre, idFederation,
            idFormeJuridiqueF, formeJuridique, categorieDO, sousCategorieDO, commentaire, description, kbs, campagneName, isImported,
            isPrivate, qualification)
            VALUES
            (:numeroCompany, :name, :enseigne, :businessPhone, :email, :webaddress, :category, :businessLine1, :businessLine2,
            :businessPostalCode, :businessCity, :businessState, :region, :businessCountryName, :numeroRCS, :villeRCS, :numeroSiret,
            :siccode, :idAuteur, :auteur, :numEmployees, :revenue, :email2, :industry, :metier, :anneeAffaire, :chiffreAffaire,
            :whatsapp, :skype, :linkedin, :facebook, :instagram, :dateCreationJuridique, :franchise, :integre, :idFederation,
            :idFormeJuridiqueF, :formeJuridique, :categorieDO, :sousCategorieDO, :commentaire, :description, :kbs, :campagneName, :isImported,
            :isPrivate, :qualification)";

            $this->db->query($sql);

            $this->db->bind(':numeroCompany', $numeroCompany);
            $this->db->bind(':name', $name);
            $this->db->bind(':enseigne', $enseigne);
            $this->db->bind(':businessPhone', $businessPhone);
            $this->db->bind(':email', $email);
            $this->db->bind(':webaddress', $webaddress);
            $this->db->bind(':category', $category);
            $this->db->bind(':businessLine1', $businessLine1);
            $this->db->bind(':businessLine2', $businessLine2);
            $this->db->bind(':businessPostalCode', $businessPostalCode);
            $this->db->bind(':businessCity', $businessCity);
            $this->db->bind(':businessState', $businessState);
            $this->db->bind(':region', $region);
            $this->db->bind(':businessCountryName', $businessCountryName);
            $this->db->bind(':numeroRCS', $numeroRCS);
            $this->db->bind(':villeRCS', $villeRCS);
            $this->db->bind(':numeroSiret', $numeroSiret);
            $this->db->bind(':siccode', $siccode);
            $this->db->bind(':idAuteur', $idAuteur);
            $this->db->bind(':auteur', $auteur);
            $this->db->bind(':numEmployees', ($numEmployees !== '' && $numEmployees !== null) ? $numEmployees : 0);
            $this->db->bind(':revenue', $revenue);
            $this->db->bind(':email2', $email2);
            $this->db->bind(':industry', $industry);
            $this->db->bind(':metier', $metier);
            $this->db->bind(':anneeAffaire', $anneeAffaire);
            $this->db->bind(':chiffreAffaire', $chiffreAffaire);
            $this->db->bind(':whatsapp', $whatsapp);
            $this->db->bind(':skype', $skype);
            $this->db->bind(':linkedin', $linkedin);
            $this->db->bind(':facebook', $facebook);
            $this->db->bind(':instagram', $instagram);
            $this->db->bind(':dateCreationJuridique', $dateCreationJuridique);
            $this->db->bind(':franchise', $franchise);
            $this->db->bind(':integre', $integre);
            $this->db->bind(':idFederation', $idFederation);
            $this->db->bind(':idFormeJuridiqueF', $idFormeJuridiqueF);
            $this->db->bind(':formeJuridique', $formeJuridique);
            $this->db->bind(':categorieDO', $categorieDO);
            $this->db->bind(':sousCategorieDO', $sousCategorieDO);
            $this->db->bind(':commentaire', $commentaire);
            $this->db->bind(':description', $description);
            $this->db->bind(':kbs', $kbs);
            $this->db->bind(':campagneName', $campagneName);
            $this->db->bind(':isImported', $isImported);
            $this->db->bind(':isPrivate', $isPrivate);
            $this->db->bind(':qualification', $qualification);

            if ($this->db->execute()) {
                return  findItemByColumn($this->table_company, 'numeroCompany', $numeroCompany)->idCompany;
            } else {
                return "Erreur lors de l'ajout de l'entreprise";
            }
        }
    }

    public function findByNumero($numeroCompany)
    {
        return findItemByColumn($this->table_company, 'numeroCompany', $numeroCompany);
    }

    public function findByName($name)
    {
        return findItemByColumn($this->table_company, 'name', $name);
    }

    public function findById($idCompany)
    {
        return findItemByColumn($this->table_company, 'idCompany', $idCompany);
    }

    public function deleteCompany($idCompany)
    {
        $this->db->query("DELETE FROM {$this->table_company} WHERE idCompany = :idCompany");
        $this->db->bind('idCompany', $idCompany, null);
        return $this->db->execute();
    }

    public function getFormesJuridiques()
    {
        $sql = "SELECT * FROM wbcc_forme_juridique ORDER BY libelleFormeJuridique";
        $this->db->query($sql);
        return $this->db->resultSet();
    }

    public function checkAssociation($idContact, $idCompany)
    {
        $this->db->query("SELECT idCompanyContact FROM wbccgroup_company_contact 
                      WHERE idContactF = :idContact AND idCompanyF = :idCompany");
        $this->db->bind(':idContact', $idContact);
        $this->db->bind(':idCompany', $idCompany);

        $row = $this->db->single();

        return !empty($row);
    }

    public function createAssociation($idContact, $idCompany)
    {
        // Vérifier si l'association existe déjà
        if ($this->checkAssociation($idContact, $idCompany)) {
            return true; // L'association existe déjà, on considère que c'est un succès
        }

        $this->db->query("INSERT INTO wbccgroup_company_contact (idContactF, idCompanyF, dateAssociation) 
                     VALUES (:idContact, :idCompany, NOW())");
        $this->db->bind(':idContact', $idContact);
        $this->db->bind(':idCompany', $idCompany);

        return $this->db->execute();
    }

    public function linkCompanyToTicket($contactId, $ticketSvg = null,  $idTicket = null)
    {
        // Vérification de l'existence préalable de la relation
        $this->db->query("SELECT * FROM wbccgroup_ticket_company 
                          WHERE idCompanyF = :contactId AND idTicketSvgF = :ticketSvg AND idTicketF=:idTicket  LIMIT 1");
        $this->db->bind(':contactId', $contactId);
        $this->db->bind(':ticketSvg', $ticketSvg);
        $this->db->bind(':idTicket', $idTicket);
        $existing = $this->db->single();
        if ($existing) {
            // La relation existe déjà, pas besoin de la recréer
            return true;
        } else {
            // Création de la relation
            $this->db->query("INSERT INTO wbccgroup_ticket_company (idCompanyF, idTicketSvgF, idTicketF) 
                         VALUES (:contactId, :ticketSvg, :idTicket)");
            $this->db->bind(':contactId', $contactId);
            $this->db->bind(':ticketSvg', $ticketSvg);
            $this->db->bind(':idTicket', $idTicket);
            return $this->db->execute();
        }
    }

    public function linkCompanyToCampagne($idCompanyF, $idCampagneVocalcomF)
    {
        // Création de la relation
        $this->db->query("INSERT INTO wbccgroup_company_campagne (idCampagneVocalcomF , idCompanyF) 
                         VALUES (:idCampagneVocalcomF , :idCompanyF)");
        $this->db->bind(':idCampagneVocalcomF', $idCampagneVocalcomF);
        $this->db->bind(':idCompanyF', $idCompanyF);
        return $this->db->execute();
    }
}
