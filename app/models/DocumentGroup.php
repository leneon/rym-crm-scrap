<?php

class DocumentGroup extends Model
{
    private $table = "wbccgroup_document";

    public function getDocumentByCompany($id, $type = "", $publie = "")
    {
        $this->db->query("SELECT * FROM wbccgroup_document, wbccgroup_company_document
            WHERE idDocument = idDocumentF
            AND idCompanyF = :id ORDER BY createDate DESC");
        $this->db->bind(':id', $id);
        return $this->db->resultSet();
    }

    public function getDocumentByContactId($idContact)
    {
        $this->db->query("SELECT * FROM wbccgroup_document, wbccgroup_contact_document
            WHERE idDocument = idDocumentF
            AND idContactF = :idContact ORDER BY createDate DESC");
        $this->db->bind(':idContact', $idContact);
        return $this->db->resultSet();
    }

    public function findByNumero($numero)
    {
        return findItemByColumn('wbccgroup_document', 'numeroDocument', $numero);
    }

    public function getAllDocuments($search = null)
    {
        $sql = "SELECT * FROM wbccgroup_document 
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
        $this->db->query("SELECT * FROM wbccgroup_document WHERE nomDocument = :filename AND isDeleted = 0");
        $this->db->bind("filename", $filename);
        return $this->db->single();
    }

    public function deleteDocument($id)
    {
        $this->db->query("UPDATE wbccgroup_document SET etatDocument = 0 WHERE idDocument = :id");
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }


    public function findById($id)
    {
        $this->db->query("SELECT * FROM wbccgroup_document WHERE idDocument = :id");
        $this->db->bind(':id', $id);
        return $this->db->single();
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

            // 1. Insérer dans la table wbccgroup_document
            $this->db->query("INSERT INTO wbccgroup_document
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
            $this->db->bind(':urlDossier', $entityType);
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
        $tableLiaison = $entityType === 'company' ? 'wbccgroup_company_document' : 'wbccgroup_contact_document';
        $champId = $entityType === 'company' ? 'idCompanyF' : 'idContactF';

        // Vérifier si l'association existe déjà
        $this->db->query("SELECT COUNT(*) as count FROM {$tableLiaison} 
                      WHERE idDocumentF = :idDocument AND {$champId} = :entityId");
        $this->db->bind(':idDocument', $idDocument);
        $this->db->bind(':entityId', $entityId);
        $result = $this->db->single();

        // Si l'association existe déjà, on ne fait rien
        if ($result && $result->count > 0) {
            return true;
        }

        // 4. Créer l'association si elle n'existe pas
        $this->db->query("INSERT INTO {$tableLiaison} 
        (idDocumentF, {$champId}, dateAjout) 
        VALUES 
        (:idDocument, :entityId, CURRENT_TIMESTAMP)");

        $this->db->bind(':idDocument', $idDocument);
        $this->db->bind(':entityId', $entityId);

        // Créer l'historique pour la nouvelle association
        createHistoriqueGroup("Document : " . $data['nomDocument'], $data['auteur'], $data['idUtilisateurF'], null, $entityId);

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
     *
     * @param int $idImmeuble L'ID de l'immeuble
     * @return array Liste des documents
     */
    public function getDocumentByImmeuble($idImmeuble)
    {
        $this->db->query("SELECT d.*, id.dateAjout as dateAjoutLien
            FROM wbccgroup_document d
            INNER JOIN wbccgroup_immeuble_document id ON d.idDocument = id.idDocumentF
            WHERE id.idImmeubleF = :idImmeuble
            AND d.isDeleted = 0
            ORDER BY d.createDate DESC");
        $this->db->bind(':idImmeuble', $idImmeuble);
        return $this->db->resultSet();
    }

    /**
     * Ajoute un document pour un immeuble
     *
     * @param array $data Les données du document et l'ID de l'immeuble
     * @return bool Succès ou échec de l'opération
     */
    public function addDocumentForImmeuble($data)
    {
        // Vérifier si un document avec le même nom existe déjà
        $existingDocument = $this->findByOriginalFilename($data['nomDocument']);
        $idDocument = null;

        if (!$existingDocument) {
            $this->db->query("INSERT INTO wbccgroup_document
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
            $this->db->bind(':urlDossier', $data['urlDossier'] ?? 'crm/pieceJointe');
            $this->db->bind(':etatDocument', 1);
            $this->db->bind(':publie', 1);
            $this->db->bind(':isDeleted', 0);

            if (!$this->db->execute()) {
                return false;
            }

            $newDocument = $this->findByNumero($data['numeroDocument']);
            if (!$newDocument || !isset($newDocument->idDocument)) {
                return false;
            }
            $idDocument = $newDocument->idDocument;
        } else {
            $idDocument = $existingDocument->idDocument;
        }

        // Vérifier si l'association immeuble↔document existe déjà
        $this->db->query("SELECT COUNT(*) as count FROM wbccgroup_immeuble_document
                      WHERE idDocumentF = :idDocument AND idImmeubleF = :idImmeuble");
        $this->db->bind(':idDocument', $idDocument);
        $this->db->bind(':idImmeuble', $data['idImmeuble']);
        $result = $this->db->single();

        if ($result && $result->count > 0) {
            return true;
        }

        // Créer l'association
        $this->db->query("INSERT INTO wbccgroup_immeuble_document
        (idDocumentF, idImmeubleF, dateAjout)
        VALUES
        (:idDocument, :idImmeuble, CURRENT_TIMESTAMP)");

        $this->db->bind(':idDocument', $idDocument);
        $this->db->bind(':idImmeuble', $data['idImmeuble']);

        return $this->db->execute();
    }
}
