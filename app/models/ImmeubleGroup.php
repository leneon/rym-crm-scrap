<?php

// "DELIMITER $$

// CREATE FUNCTION normalize_adresse(ad TEXT)
// RETURNS TEXT
// DETERMINISTIC
// BEGIN
//     DECLARE result TEXT;

//     SET result = LOWER(ad);

//     -- Supprimer les accents à la main (exemples principaux)
//     SET result = REPLACE(result, 'é', 'e');
//     SET result = REPLACE(result, 'è', 'e');
//     SET result = REPLACE(result, 'ê', 'e');
//     SET result = REPLACE(result, 'ë', 'e');
//     SET result = REPLACE(result, 'à', 'a');
//     SET result = REPLACE(result, 'â', 'a');
//     SET result = REPLACE(result, 'ä', 'a');
//     SET result = REPLACE(result, 'î', 'i');
//     SET result = REPLACE(result, 'ï', 'i');
//     SET result = REPLACE(result, 'ô', 'o');
//     SET result = REPLACE(result, 'ö', 'o');
//     SET result = REPLACE(result, 'û', 'u');
//     SET result = REPLACE(result, 'ù', 'u');
//     SET result = REPLACE(result, 'ü', 'u');
//     SET result = REPLACE(result, 'ç', 'c');
//     SET result = REPLACE(result, 'œ', 'oe');

//     -- Normaliser les abréviations
//     SET result = REPLACE(result, ' av ', ' avenue ');
//     SET result = REPLACE(result, ' bd ', ' boulevard ');
//     SET result = REPLACE(result, ' r ', ' rue ');
//     SET result = REPLACE(result, ' rte ', ' route ');
//     SET result = REPLACE(result, ' pl ', ' place ');
//     SET result = REPLACE(result, ' all ', ' allee ');

//     -- Nettoyer ponctuation
//     SET result = REPLACE(result, '.', '');
//     SET result = REPLACE(result, ',', '');
//     SET result = REPLACE(result, '-', ' ');

//     RETURN result;
// END$$

// DELIMITER ;
// ";

class ImmeubleGroup extends Model
{
    protected $tableName = "wbccgroup_immeuble";
    protected $tableCompanyImmeuble = "wbccgroup_company_immeuble";
    protected $tableContactImmeuble = "wbccgroup_contact_immeuble";
    protected $tableContact = "wbccgroup_contact";
    protected $schemaColumnCache = [];

    protected function tableHasColumn($table, $column)
    {
        $cacheKey = $table . '.' . $column;
        if (array_key_exists($cacheKey, $this->schemaColumnCache)) {
            return $this->schemaColumnCache[$cacheKey];
        }

        $this->db->query("SHOW COLUMNS FROM {$table} LIKE :column");
        $this->db->bind(':column', $column);
        $this->schemaColumnCache[$cacheKey] = (bool)$this->db->single();
        return $this->schemaColumnCache[$cacheKey];
    }

    protected function tableSupportsLiaison($table)
    {
        return $this->tableHasColumn($table, 'liaison');
    }

    public function saveImmeuble(
        $immeuble,
        $idSyndic = null
    ) {
        // Extract($immeuble);
        $isUpdate = !empty($immeuble['idImmeuble']);
        $immeuble['editDate'] = date('Y-m-d H:i:s');
        //VERIFIER UNICITE ADRESSE
        if (!$isUpdate) {
            if (!empty($immeuble['adresse']) && !empty($immeuble['codePostal']) && !empty($immeuble['ville'])) {
                $this->db->query("SELECT * FROM $this->tableName
                                    WHERE normalize_adresse(adresse) = normalize_adresse(:adresse)
                                    AND codePostal = :codePostal
                                    AND LOWER(ville) = LOWER(:ville)
                                    LIMIT 1");
                $this->db->bind(':adresse',  $immeuble['adresse']);
                $this->db->bind(':codePostal',  $immeuble['codePostal']);
                $this->db->bind(':ville',  $immeuble['ville']);
                $imm = $this->db->single();
                if ($imm) {
                    $isUpdate = true;
                    $immeuble['idImmeuble'] = $idImmeuble = $imm->idImmeuble;
                }
            }
        }

        if ($isUpdate) {
            $columns = array_keys($immeuble);
            $fields = implode(", ", $columns);
            $updateFields = implode(", ", array_map(fn($col) => "$col = :$col", $columns));

            $sql = "UPDATE $this->tableName SET $updateFields WHERE idImmeuble =  $idImmeuble";
            $this->db->query($sql);
            // Boucle pour binder chaque valeur automatiquement
            foreach ($immeuble as $key => $value) {
                $this->db->bind(":$key", $value);
            }
            if ($this->db->execute()) {
                $imm =  findItemByColumn($this->tableName, "idImmeuble", $idImmeuble);
            } else {
                return "Erreur lors de la modification de l'immeuble";
            }
        } else {
            $immeuble['createDate'] = date('Y-m-d H:i:s');

            // Si nomImmeubleSyndic est vide, utiliser adresse + codePostal
            if (empty($immeuble['nomImmeubleSyndic']) || trim($immeuble['nomImmeubleSyndic']) === '') {
                $adresse = trim($immeuble['adresse'] ?? '');
                $codePostal = trim($immeuble['codePostal'] ?? '');
                if (!empty($adresse) && !empty($codePostal)) {
                    $immeuble['nomImmeubleSyndic'] = $adresse . ', ' . $codePostal;
                } elseif (!empty($adresse)) {
                    $immeuble['nomImmeubleSyndic'] = $adresse;
                }
            }

            $columns = array_keys($immeuble);

            $fields = implode(", ", $columns);
            $placeholders = implode(", ", array_map(fn($col) => ":$col", $columns));
            $updateFields = implode(", ", array_map(fn($col) => "$col = :$col", $columns));

            $sql = "INSERT INTO $this->tableName ($fields)  VALUES ($placeholders) ";

            $this->db->query($sql);
            // Boucle pour binder chaque valeur automatiquement
            foreach ($immeuble as $key => $value) {
                $this->db->bind(":$key", $value);
            }
            if ($this->db->execute()) {
                $imm =  findItemByColumn($this->tableName, "numeroImmeuble", $immeuble['numeroImmeuble']);
            } else {
                return "Erreur lors de l'ajout de l'immeuble";
            }
        }
        //LINK SYNDIC - IMMEUBLE
        if ($imm && $idSyndic && $idSyndic != 0) {
            $this->saveCompanyImmeuble($idSyndic, $imm->idImmeuble);
        }

        return $imm ? $imm->idImmeuble : null;
    }


    public function saveContactImmeuble($idContact, $idImmeuble, $liaison = "coproprietaire", $isRemplace = false)
    {
        $hasLiaison = $this->tableSupportsLiaison($this->tableContactImmeuble);

        if ($isRemplace) {
            $sql = "DELETE FROM {$this->tableContactImmeuble} WHERE idContactF = :idc";
            if ($hasLiaison) {
                $sql .= " AND liaison = :liaison";
            }
            $this->db->query($sql);
            $this->db->bind(':idc', $idContact);
            if ($hasLiaison) {
                $this->db->bind(':liaison', $liaison);
            }
            $this->db->execute();
            $contactImm = false;
        } else {
            $sql = "SELECT * FROM {$this->tableContactImmeuble}
                    WHERE idImmeubleF = :idm AND idContactF = :idc";
            if ($hasLiaison) {
                $sql .= " AND liaison = :liaison";
            }
            $sql .= " LIMIT 1";
            $this->db->query($sql);
            $this->db->bind(':idm', $idImmeuble);
            $this->db->bind(':idc', $idContact);
            if ($hasLiaison) {
                $this->db->bind(':liaison', $liaison);
            }
            $contactImm = $this->db->single();
        }

        if ($contactImm) {
            return true;
        }

        if ($hasLiaison) {
            $this->db->query("INSERT INTO {$this->tableContactImmeuble} (idImmeubleF, idContactF, liaison)
                              VALUES (:idm, :idc, :liaison)");
            $this->db->bind(':liaison', $liaison);
        } else {
            $this->db->query("INSERT INTO {$this->tableContactImmeuble} (idImmeubleF, idContactF)
                              VALUES (:idm, :idc)");
        }
        $this->db->bind(':idm', $idImmeuble);
        $this->db->bind(':idc', $idContact);
        return $this->db->execute();
    }

    public function  findImmeubleById($id)
    {
        $this->db->query("SELECT * FROM $this->tableName
        WHERE idImmeuble = $id");
        return $this->db->single();
    }

    public function  findById($id)
    {
        $this->db->query("SELECT * FROM $this->tableName
        WHERE idImmeuble = $id");
        return $this->db->single();
    }

    public function  getAllImmeubles($source = "", $columnOrder = "idImmeuble", $orderBy = "DESC", $etat = "")
    {
        $sql = "";
        if ($source != "") {
            $sql = " WHERE source='$source' ";
        }
        if ($etat != "") {
            $sql .= $sql !=  "" ? " AND " : " WHERE source='$etat' ";
            $sql .= " etatImmeuble = $etat";
        }
        $this->db->query("SELECT * FROM $this->tableName $sql ORDER BY $columnOrder $orderBy ");
        return $this->db->resultSet();
    }

    public function findImmeubleByAdresse($adresse)
    {
        $this->db->query("SELECT * FROM $this->tableName  WHERE adresse =:adresse LIMIT 1");
        $this->db->bind('adresse', "$adresse", null);
        return $this->db->single();
    }

    public function  getImmeubleByCompany($id, $liaison = "")
    {
        $hasLiaison = $this->tableSupportsLiaison($this->tableCompanyImmeuble);
        $sql = "SELECT i.* FROM {$this->tableName} i
                INNER JOIN {$this->tableCompanyImmeuble} ci ON i.idImmeuble = ci.idImmeubleF
                WHERE ci.idCompanyF = :id";
        if ($liaison != "" && $hasLiaison) {
            $sql .= " AND ci.liaison = :liaison";
        }
        $sql .= " GROUP BY i.idImmeuble";
        $this->db->query($sql);
        $this->db->bind(':id', $id);
        if ($liaison != "" && $hasLiaison) {
            $this->db->bind(':liaison', $liaison);
        }
        return $this->db->resultSet();
    }


    public function  getImmeubleByContact($id, $liaison = "")
    {
        $hasLiaison = $this->tableSupportsLiaison($this->tableContactImmeuble);
        $sql = "SELECT i.* FROM {$this->tableName} i
                INNER JOIN {$this->tableContactImmeuble} ci ON i.idImmeuble = ci.idImmeubleF
                WHERE ci.idContactF = :id";
        if ($liaison != "" && $hasLiaison) {
            $sql .= " AND ci.liaison = :liaison";
        }
        $sql .= " GROUP BY i.idImmeuble";
        $this->db->query($sql);
        $this->db->bind(':id', $id);
        if ($liaison != "" && $hasLiaison) {
            $this->db->bind(':liaison', $liaison);
        }
        return $this->db->resultSet();
    }

    public function getLotsByImmeuble($idImmeuble)
    {
        if (empty($idImmeuble)) {
            return [];
        }

        $this->db->query("SELECT numeroApp, etage, codePorte, tantieme, batiment, occupant 
                          FROM wbccgroup_lot 
                          WHERE idImmeubleF = :idImmeuble
                          ORDER BY numeroApp ASC");
        $this->db->bind(':idImmeuble', $idImmeuble);
        return $this->db->resultSet();
    }

    public function  saveCompanyImmeuble($idCompany, $idImmeuble, $liaison = "adresse", $isRemplace = false)
    {
        $hasLiaison = $this->tableSupportsLiaison($this->tableCompanyImmeuble);

        if ($isRemplace) {
            $sql = "DELETE FROM {$this->tableCompanyImmeuble} WHERE idCompanyF = :idCompany";
            if ($hasLiaison) {
                $sql .= " AND liaison = :liaison";
            }
            $this->db->query($sql);
            $this->db->bind(':idCompany', $idCompany);
            if ($hasLiaison) {
                $this->db->bind(':liaison', $liaison);
            }
            $this->db->execute();
            $immCom = false;
        } else {
            $sql = "SELECT * FROM {$this->tableCompanyImmeuble}
                    WHERE idImmeubleF = :idImmeuble AND idCompanyF = :idCompany";
            if ($hasLiaison) {
                $sql .= " AND liaison = :liaison";
            }
            $sql .= " LIMIT 1";
            $this->db->query($sql);
            $this->db->bind(':idImmeuble', $idImmeuble);
            $this->db->bind(':idCompany', $idCompany);
            if ($hasLiaison) {
                $this->db->bind(':liaison', $liaison);
            }
            $immCom = $this->db->single();
        }
        if ($immCom) {
            return true;
        }

        if ($hasLiaison) {
            $this->db->query("INSERT INTO {$this->tableCompanyImmeuble}(idCompanyF, idImmeubleF, liaison) VALUES(:idCompany, :idImmeuble, :liaison)");
            $this->db->bind(':liaison', $liaison);
        } else {
            $this->db->query("INSERT INTO {$this->tableCompanyImmeuble}(idCompanyF, idImmeubleF) VALUES(:idCompany, :idImmeuble)");
        }
        $this->db->bind(':idCompany', $idCompany);
        $this->db->bind(':idImmeuble', $idImmeuble);
        return $this->db->execute();
    }


    public function getCoproprietaires($idImmeuble, $typeContact = null)
    {
        $sql = "SELECT 
                    c.idContact,
                    c.numeroContact,
                    c.civilite,
                    c.prenom,
                    c.nom,
                    c.poste,
                    c.tel,
                    c.email,
                    c.adresse,
                    c.codePostal,
                    c.ville,
                    c.dateNaissance,
                    ci.numeroContactImmeuble,
                    ci.idContactImmeuble
                FROM {$this->tableContactImmeuble} ci
                INNER JOIN {$this->tableContact} c ON ci.idContactF = c.idContact
                WHERE ci.idImmeubleF = :idImmeuble";

        // Filtre par type de contact si spécifié
        if ($typeContact) {
            $sql .= " AND c.statut = :typeContact";
        }

        $sql .= " ORDER BY c.nom, c.prenom";

        $this->db->query($sql);
        $this->db->bind(':idImmeuble', $idImmeuble);

        if ($typeContact) {
            $this->db->bind(':typeContact', $typeContact);
        }

        return $this->db->resultSet();
    }

    public function addCoproprietaire($idImmeuble, $idContact, $numeroContactImmeuble = null)
    {
        // Vérifie si la liaison existe déjà
        $this->db->query("SELECT idContactImmeuble FROM wbccgroup_contact_immeuble 
                     WHERE idImmeubleF = :idImmeuble AND idContactF = :idContact LIMIT 1");
        $this->db->bind(':idImmeuble', $idImmeuble);
        $this->db->bind(':idContact', $idContact);

        $existing = $this->db->single();

        if ($existing) {
            return "Ce copropriétaire est déjà associé à cet immeuble";
        }

        // Crée la liaison
        $this->db->query("INSERT INTO wbccgroup_contact_immeuble 
                     (idImmeubleF, idContactF, numeroContactImmeuble) 
                     VALUES (:idImmeuble, :idContact, :numero)");

        $this->db->bind(':idImmeuble', $idImmeuble);
        $this->db->bind(':idContact', $idContact);
        $this->db->bind(':numero', $numeroContactImmeuble);

        return $this->db->execute();
    }

    public function saveDateRappel($idContact, $idImmeuble, $dateRappel)
    {
        // Mettre à jour la date de rappel
        $this->db->query("UPDATE wbccgroup_contact
                         SET dateRappel = :dateRappel 
                         WHERE idContact = :id");
        $this->db->bind(':dateRappel', $dateRappel);
        $this->db->bind(':id', $idContact);
        return $this->db->execute();

        return false;
    }

    public function getCoproprietaireDetails($idContact, $idImmeuble)
    {
        $this->db->query("SELECT c.*, ci.idContactImmeuble, ci.numeroContactImmeuble
                     FROM wbccgroup_contact c
                     INNER JOIN wbccgroup_contact_immeuble ci ON c.idContact = ci.idContactF
                     WHERE c.idContact = :idContact AND ci.idImmeubleF = :idImmeuble");
        $this->db->bind(':idContact', $idContact);
        $this->db->bind(':idImmeuble', $idImmeuble);
        return $this->db->single();
    }

    public function removeCoproprietaire($idContactImmeuble)
    {
        $this->db->query("DELETE FROM wbccgroup_contact_immeuble 
                     WHERE idContactImmeuble = :id");
        $this->db->bind(':id', $idContactImmeuble);

        return $this->db->execute();
    }


    protected function normalizeAddressForComparison($adresse)
    {
        $adresse = (string)($adresse ?? '');
        if (function_exists('normaliserAdresse')) {
            return normaliserAdresse($adresse);
        }
        $adresse = strtolower(trim($adresse));
        $adresse = preg_replace('/[^a-z0-9 ]/i', ' ', $adresse);
        $adresse = preg_replace('/\s+/', ' ', $adresse);
        return trim($adresse);
    }

    protected function buildImmeubleCountsSelect($alias = 'i')
    {
        return "{$alias}.*,
            (SELECT COUNT(*) FROM wbccgroup_immeuble_document di WHERE di.idImmeubleF = {$alias}.idImmeuble) AS documentsCount,
            (SELECT COUNT(*) FROM wbccgroup_contact_immeuble ci WHERE ci.idImmeubleF = {$alias}.idImmeuble) AS contactsCount,
            (SELECT COUNT(*) FROM wbccgroup_company_immeuble si WHERE si.idImmeubleF = {$alias}.idImmeuble) AS companiesCount,
            (SELECT COUNT(*) FROM wbccgroup_history h WHERE h.idImmeubleF = {$alias}.idImmeuble) AS historiesCount,
            (SELECT COUNT(*) FROM wbccgroup_lot l WHERE l.idImmeubleF = {$alias}.idImmeuble) AS lotsCount";
    }

    public function isLinkedToContext($contextType, $contextId, $idImmeuble, $liaison = null)
    {
        if (empty($contextType) || empty($contextId) || empty($idImmeuble)) {
            return false;
        }

        if ($contextType === 'contact') {
            $table = $this->tableContactImmeuble;
            $sql = "SELECT idContactImmeuble AS idLink FROM {$table} WHERE idContactF = :contextId AND idImmeubleF = :idImmeuble";
        } elseif ($contextType === 'company') {
            $table = $this->tableCompanyImmeuble;
            $sql = "SELECT idCompanyImmeuble AS idLink FROM {$table} WHERE idCompanyF = :contextId AND idImmeubleF = :idImmeuble";
        } else {
            return false;
        }

        if ($liaison !== null && $liaison !== '' && $this->tableSupportsLiaison($table)) {
            $sql .= " AND liaison = :liaison";
        }
        $sql .= " LIMIT 1";

        $this->db->query($sql);
        $this->db->bind(':contextId', $contextId);
        $this->db->bind(':idImmeuble', $idImmeuble);
        if ($liaison !== null && $liaison !== '' && $this->tableSupportsLiaison($table)) {
            $this->db->bind(':liaison', $liaison);
        }

        return (bool)$this->db->single();
    }

    public function findBestMatchByAddress($adresse, $codePostal = '', $ville = '', $contextType = null, $contextId = null)
    {
        $adresse = trim((string)$adresse);
        $codePostal = trim((string)$codePostal);
        $ville = trim((string)$ville);

        if ($adresse === '' && $codePostal === '' && $ville === '') {
            return null;
        }

        $targetAddress = $this->normalizeAddressForComparison(trim($adresse . ' ' . $codePostal . ' ' . $ville));
        $select = $this->buildImmeubleCountsSelect('i');
        $sql = "SELECT $select FROM {$this->tableName} i WHERE 1";

        if ($codePostal !== '') {
            $sql .= " AND i.codePostal = :codePostal";
        }
        if ($ville !== '') {
            $sql .= " AND LOWER(i.ville) LIKE :ville";
        }
        if ($adresse !== '') {
            $sql .= " AND i.adresse LIKE :adresse";
        }

        $sql .= " ORDER BY i.idImmeuble DESC LIMIT 80";
        $this->db->query($sql);
        if ($codePostal !== '') {
            $this->db->bind(':codePostal', $codePostal);
        }
        if ($ville !== '') {
            $this->db->bind(':ville', '%' . strtolower($ville) . '%');
        }
        if ($adresse !== '') {
            $this->db->bind(':adresse', '%' . $adresse . '%');
        }
        $candidates = $this->db->resultSet();

        $best = null;
        $bestScore = -1;
        foreach ($candidates as $candidate) {
            $candidateAddress = $this->normalizeAddressForComparison(trim(($candidate->adresse ?? '') . ' ' . ($candidate->codePostal ?? '') . ' ' . ($candidate->ville ?? '')));
            $score = 0;

            if ($targetAddress !== '' && $candidateAddress === $targetAddress) {
                $score = 200;
            } else {
                $normalizedAdresse = $this->normalizeAddressForComparison($adresse);
                $candidateNormalizedAdresse = $this->normalizeAddressForComparison((string)($candidate->adresse ?? ''));

                if ($normalizedAdresse !== '' && $candidateNormalizedAdresse === $normalizedAdresse) {
                    $score += 130;
                }
                if ($codePostal !== '' && (string)($candidate->codePostal ?? '') === $codePostal) {
                    $score += 35;
                }
                if ($ville !== '' && strtolower((string)($candidate->ville ?? '')) === strtolower($ville)) {
                    $score += 20;
                }
                if ($normalizedAdresse !== '' && $candidateNormalizedAdresse !== '') {
                    similar_text($normalizedAdresse, $candidateNormalizedAdresse, $percent);
                    $score += (int)round($percent / 2);
                }
            }

            if ($score > $bestScore) {
                $best = $candidate;
                $bestScore = $score;
            }
        }

        if (!$best || $bestScore < 80) {
            return null;
        }

        $best->matchScore = $bestScore;
        $best->alreadyLinked = (!empty($contextType) && !empty($contextId))
            ? $this->isLinkedToContext($contextType, $contextId, $best->idImmeuble)
            : false;

        return $best;
    }

    public function searchImmeublesForLinking($search = '', $contextType = null, $contextId = null, $limit = 20)
    {
        $search = trim((string)$search);
        $limit = max(1, min((int)$limit, 50));
        $select = $this->buildImmeubleCountsSelect('i');
        $sql = "SELECT $select FROM {$this->tableName} i WHERE 1";

        if ($search !== '') {
            $sql .= " AND (i.adresse LIKE :search OR i.codePostal LIKE :search OR i.ville LIKE :search OR i.numeroImmeuble LIKE :search)";
        }

        if (!empty($contextType) && !empty($contextId)) {
            if ($contextType === 'contact') {
                $sql .= " AND NOT EXISTS (SELECT 1 FROM {$this->tableContactImmeuble} x WHERE x.idImmeubleF = i.idImmeuble AND x.idContactF = :contextId)";
            } elseif ($contextType === 'company') {
                $sql .= " AND NOT EXISTS (SELECT 1 FROM {$this->tableCompanyImmeuble} x WHERE x.idImmeubleF = i.idImmeuble AND x.idCompanyF = :contextId)";
            }
        }

        $sql .= " ORDER BY i.codePostal DESC, i.ville ASC, i.adresse ASC LIMIT $limit";
        $this->db->query($sql);
        if ($search !== '') {
            $this->db->bind(':search', '%' . $search . '%');
        }
        if (!empty($contextType) && !empty($contextId) && ($contextType === 'contact' || $contextType === 'company')) {
            $this->db->bind(':contextId', $contextId);
        }
        return $this->db->resultSet();
    }

    public function getImmeublesByContextDetailed($contextType, $contextId)
    {
        $contextType = (string)$contextType;
        if ($contextType === 'contact') {
            $linkTable = $this->tableContactImmeuble;
            $contextColumn = 'idContactF';
            $linkIdColumn = 'idContactImmeuble';
        } elseif ($contextType === 'company') {
            $linkTable = $this->tableCompanyImmeuble;
            $contextColumn = 'idCompanyF';
            $linkIdColumn = 'idCompanyImmeuble';
        } else {
            return [];
        }

        $select = $this->buildImmeubleCountsSelect('i');
        $liaisonSelect = $this->tableSupportsLiaison($linkTable) ? 'link.liaison' : "'' AS liaison";
        $this->db->query("SELECT $select, {$liaisonSelect}, link.$linkIdColumn AS idLink
            FROM {$this->tableName} i
            INNER JOIN {$linkTable} link ON link.idImmeubleF = i.idImmeuble
            WHERE link.$contextColumn = :contextId
            ORDER BY i.ville ASC, i.adresse ASC");
        $this->db->bind(':contextId', $contextId);
        return $this->db->resultSet();
    }

    public function removeContactImmeubleAssociation($idContact, $idImmeuble, $liaison = null)
    {
        $sql = "DELETE FROM {$this->tableContactImmeuble} WHERE idContactF = :idContact AND idImmeubleF = :idImmeuble";
        if ($liaison !== null && $liaison !== '' && $this->tableSupportsLiaison($this->tableContactImmeuble)) {
            $sql .= " AND liaison = :liaison";
        }
        $this->db->query($sql);
        $this->db->bind(':idContact', $idContact);
        $this->db->bind(':idImmeuble', $idImmeuble);
        if ($liaison !== null && $liaison !== '' && $this->tableSupportsLiaison($this->tableContactImmeuble)) {
            $this->db->bind(':liaison', $liaison);
        }
        return $this->db->execute();
    }

    public function removeCompanyImmeubleAssociation($idCompany, $idImmeuble, $liaison = null)
    {
        $sql = "DELETE FROM {$this->tableCompanyImmeuble} WHERE idCompanyF = :idCompany AND idImmeubleF = :idImmeuble";
        if ($liaison !== null && $liaison !== '' && $this->tableSupportsLiaison($this->tableCompanyImmeuble)) {
            $sql .= " AND liaison = :liaison";
        }
        $this->db->query($sql);
        $this->db->bind(':idCompany', $idCompany);
        $this->db->bind(':idImmeuble', $idImmeuble);
        if ($liaison !== null && $liaison !== '' && $this->tableSupportsLiaison($this->tableCompanyImmeuble)) {
            $this->db->bind(':liaison', $liaison);
        }
        return $this->db->execute();
    }
}
