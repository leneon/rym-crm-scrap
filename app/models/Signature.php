<?php

class Signature extends Model
{
    private $table = "wbccgroup_signature";
    private $tableBoiteMail = "wbccgroup_boite_mail";
    // 🔹 Lire toutes les signatures

    public function getAlls()
    {
        $this->db->query("SELECT * FROM $this->table ORDER BY idSignature DESC");
        return $this->db->resultSet();
    }

    // 🔹 Lire une signature par ID

    public function findById($id)
    {
        $this->db->query("SELECT * FROM $this->table WHERE idSignature = :id LIMIT 1");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    // 🔹 Créer une nouvelle signature

    public function create($data)
    {
        $this->db->query("
            INSERT INTO $this->table (
                numeroSignature, libelleSignature, contenuSignature
            ) VALUES (
                :numero, :libelle, :contenu
            )
        ");

        $this->db->bind(':numero', $data['numeroSignature']);
        $this->db->bind(':libelle', $data['libelleSignature']);
        $this->db->bind(':contenu', $data['contenuSignature']);

        return $this->db->execute();
    }

    // 🔹 Mettre à jour une signature existante

    public function updateSignature($id, $data)
    {
        $this->db->query("
            UPDATE $this->table SET
                numeroSignature = :numero,
                libelleSignature = :libelle,
                contenuSignature = :contenu
            WHERE idSignature = :id
        ");

        $this->db->bind(':numero', $data['numeroSignature']);
        $this->db->bind(':libelle', $data['libelleSignature']);
        $this->db->bind(':contenu', $data['contenuSignature']);
        $this->db->bind(':id', $id);

        return $this->db->execute();
    }

    public function updateSignatureContent($id, $contenu)
    {
        $this->db->query("
        UPDATE $this->table SET
            contenuSignature = :contenu
        WHERE idSignature = :id
    ");

        $this->db->bind(':contenu', $contenu);
        $this->db->bind(':id', $id);

        return $this->db->execute();
    }

    // 🔹 Supprimer une signature

    public function deleteSignature($id)
    {
        $this->db->query("DELETE FROM $this->table WHERE idSignature = :id");
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    public function getSignatureByBoiteMail($idBoiteMail)
    {
        $this->db->query("
            SELECT s.*
            FROM $this->tableBoiteMail bm
            INNER JOIN $this->table s ON bm.idSignatureF = s.idSignature
            WHERE bm.idBoiteMail = :idBoiteMail
            LIMIT 1
        ");
        $this->db->bind(':idBoiteMail', $idBoiteMail);
        return $this->db->single();
    }

    public function getSignatureByEmail($email)
    {
        $this->db->query("
        SELECT s.*
        FROM $this->tableBoiteMail bm
        INNER JOIN $this->table s ON bm.idSignatureF = s.idSignature
        WHERE bm.email = :email
        LIMIT 1
    ");
        $this->db->bind(':email', $email);
        return $this->db->single();
    }

    public function storeSignature($numeroSignature, $libelleSignature, $contenuSignature, $idBoiteMail)
    {
        $this->db->query("
            INSERT INTO $this->table (numeroSignature, libelleSignature, contenuSignature)
            VALUES (:numero, :libelle, :contenu)
        ");
        $this->db->bind(':numero', $numeroSignature);
        $this->db->bind(':libelle', $libelleSignature);
        $this->db->bind(':contenu', $contenuSignature);
        $this->db->execute();

        $idSignature = $this->db->lastInsertId();
        $this->db->query("
            UPDATE $this->tableBoiteMail
            SET idSignatureF = :idSignature
            WHERE idBoiteMail = :idBoiteMail
        ");
        $this->db->bind(':idSignature', $idSignature);
        $this->db->bind(':idBoiteMail', $idBoiteMail);
        $this->db->execute();

        return $idSignature;
    }

    public function getSignaturesCountsByUserAndDate($filters = [])
    {
        // Base de la requête
        $query = "
        SELECT 
            COUNT(*) AS totalSignatures
        FROM $this->table
        WHERE 1=1
    ";
        // // Filtres dynamiques
        // if ( !empty( $filters[ 'startDate' ] ) && !empty( $filters[ 'endDate' ] ) ) {
        //     $query .= ' AND DATE(dateAction ) BETWEEN :startDate AND :endDate';
        // }

        // Préparation de la requête
        $this->db->query($query);
        // Exécution et retour du résultat unique
        return $this->db->single();
    }
}
