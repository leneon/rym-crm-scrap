<?php

class Document extends Model
{
    private $table = "wbccgroup_document";
    private $tableCompanyDocument = "wbccgroup_company_document";
    private $tableContactDocument = "wbccgroup_contact_document";

    public function getDocumentByCompany($id, $type = "", $publie = "")
    {
        $this->db->query("SELECT * FROM $this->table, $this->tableCompanyDocument
            WHERE idDocument = idDocumentF
            AND idCompanyF = :id ORDER BY createDate DESC");
        $this->db->bind(':id', $id);
        return $this->db->resultSet();
    }

    public function getDocumentByContactId($idContact)
    {
        $this->db->query("SELECT * FROM $this->table, $this->tableContactDocument
            WHERE idDocument = idDocumentF
            AND idContactF = :idContact ORDER BY createDate DESC");
        $this->db->bind(':idContact', $idContact);
        return $this->db->resultSet();
    }

    /**
     * Récupère un document par son numeroDocument
     * 
     * @param string $numero Le numero du document
     * @return object|null Objet document complet ou null si inexistant
     */
    public function findByNumero($numero)
    {
        $this->db->query("SELECT * FROM $this->table WHERE numeroDocument = :numero LIMIT 1");
        $this->db->bind(':numero', $numero);
        return $this->db->single();
    }

    public function getAllDocuments($search = null)
    {
        $sql = "SELECT * FROM $this->table 
            WHERE etatDocument = 1 
            AND source = 'EXTRA'";

        if ($search) {
            $sql .= " AND (nomDocument LIKE :search 
                 OR numeroDocument LIKE :search 
                 OR auteur LIKE :search)";
        }

        $sql .= " ORDER BY createDate DESC";

        $this->db->query($sql);

        if ($search) {
            $searchTerm = "%$search%";
            $this->db->bind("search", $searchTerm);
        }

        return $this->db->resultSet();
    }

    public function findByName($name)
    {
        return $this->findBy('urlDocument', $name);
    }

    public function findByOriginalFilename($filename)
    {
        // Utiliser la méthode findBy de la classe parente
        $this->db->query("SELECT * FROM $this->table WHERE nomDocument = :filename AND isDeleted = 0");
        $this->db->bind("filename", $filename);
        return $this->db->single();
    }

    public function deleteDocument($id)
    {
        $this->db->query("UPDATE $this->table SET etatDocument = 0 WHERE idDocument = :id");
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }


    public function findById($id)
    {
        $this->db->query("SELECT * FROM $this->table WHERE idDocument = :id");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }


    public function findByUserId($id)
    {
        $this->db->query("SELECT * FROM $this->table WHERE idUtilisateurF = :id");
        $this->db->bind(':id', $id);
        return $this->db->resultSet();
    }


    /**
     * Méthode générique pour ajouter un document et créer le lien avec une entité
     * Évite la duplication des documents en vérifiant le nom de fichier original
     * 
     * @param array $data Les données du document
     * @param string $entityType Le type d'entité ('company' ou 'contact')
     * @param int $entityId L'ID de l'entité
     * @return bool Succès ou échec de l'opération
     */
    private function addDocumentGeneric($data, $entityType, $entityId)
    {

        // Vérifier si un document avec le même nom existe déjà
        $existingDocument = $this->findByOriginalFilename($data['nomDocument']);

        $idDocument = null;

        // Si le document n'existe pas, on l'ajoute
        if (!$existingDocument) {
            // error_log("[DocumentGroup::addDocumentGeneric] Nouveau document à créer");

            // 1. Insérer dans la table $this->table
            $this->db->query("INSERT INTO $this->table
            (numeroDocument, nomDocument, urlDocument, createDate, auteur, 
             idUtilisateurF, source, urlDossier, etatDocument, publie, isDeleted) 
            VALUES 
            (:numeroDocument, :nomDocument, :urlDocument, :createDate, :auteur, 
             :idUtilisateurF, :source, :urlDossier, :etatDocument, :publie, :isDeleted)");

            $this->db->bind(':numeroDocument', $data['numeroDocument']);
            $this->db->bind(':nomDocument', $data['nomDocument']);
            $this->db->bind(':urlDocument', $data['urlDocument']);
            $this->db->bind(':createDate', $data['createDate']);
            $this->db->bind(':auteur', $data['auteur']);
            $this->db->bind(':idUtilisateurF', $data['idUtilisateurF']);
            $this->db->bind(':source', 'EXTRA');
            $this->db->bind(':urlDossier', $data['urlDossier']);
            $this->db->bind(':etatDocument', 1);
            $this->db->bind(':publie', 1);
            $this->db->bind(':isDeleted', 0);

            // Exécuter la première insertion
            if (!$this->db->execute()) {
                return false;
            }

            // 2. Récupérer l'ID du document en utilisant le numeroDocument
            $newDocument = $this->findByNumero($data['numeroDocument']);

            if (!$newDocument || !isset($newDocument->idDocument)) {
                // error_log("[DocumentGroup::addDocumentGeneric] Document créé mais introuvable");
                return false;
            }

            $idDocument = $newDocument->idDocument;
        } else {
            // Utiliser l'ID du document existant
            $idDocument = $existingDocument->idDocument;
        }

        // 3. Déterminer la table de liaison et le champ ID appropriés
        // $tableLiaison = $entityType === 'company' ? 'wbccgroup_company_document' : 'wbccgroup_contact_document';
        // $champId = $entityType === 'company' ? 'idCompanyF' : 'idContactF';

        // // Vérifier si l'association existe déjà
        // $this->db->query("SELECT COUNT(*) as count FROM {$tableLiaison} 
        //               WHERE idDocumentF = :idDocument AND {$champId} = :entityId");
        // $this->db->bind(':idDocument', $idDocument);
        // $this->db->bind(':entityId', $entityId);
        // $result = $this->db->single();

        // // Si l'association existe déjà, on ne fait rien
        // if ($result && $result->count > 0) {
        //     return true;
        // }

        // // 4. Créer l'association si elle n'existe pas
        // $this->db->query("INSERT INTO {$tableLiaison} 
        // (idDocumentF, {$champId}, dateAjout) 
        // VALUES 
        // (:idDocument, :entityId, CURRENT_TIMESTAMP)");

        // $this->db->bind(':idDocument', $idDocument);
        // $this->db->bind(':entityId', $entityId);

        // Créer l'historique pour la nouvelle association
        //createHistoriqueGroup("Document : " . $data['nomDocument'], $data['auteur'], $data['idUtilisateurF'], null, $entityId);

        // Exécuter l'insertion dans la table de liaison
        $result = $this->db->execute();
        // error_log("[DocumentGroup::addDocumentGeneric] Résultat de l'association: " . ($result ? "Succès" : "Échec"));
        return $result;
    }

    /**
     * Ajoute un document pour une société
     * 
     * @param array $data Les données du document et l'ID de la société
     * @return bool Succès ou échec de l'opération
     */
    public function addDocument($data)
    {
        return $this->addDocumentGeneric($data, 'company', $data['idCompany']);
    }

    /**
     * Ajoute un document pour un contact
     * 
     * @param array $data Les données du document et l'ID du contact
     * @return bool Succès ou échec de l'opération
     */
    public function addDocumentForContact($data)
    {
        return $this->addDocumentGeneric($data, 'contact', $data['idContact']);
    }

    /**
     * Récupère les documents liés à un immeuble via wbccgroup_immeuble_document
     */
    public function getDocumentByImmeuble($idImmeuble)
    {
        $this->db->query("SELECT d.*
            FROM {$this->table} d
            INNER JOIN wbccgroup_immeuble_document imd ON d.idDocument = imd.idDocumentF
            WHERE imd.idImmeubleF = :idImmeuble
            AND d.isDeleted = 0
            ORDER BY d.createDate DESC");
        $this->db->bind(':idImmeuble', $idImmeuble);
        return $this->db->resultSet();
    }
}
