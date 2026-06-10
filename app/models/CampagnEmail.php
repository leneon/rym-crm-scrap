<?php

class CampagnEmail extends Model
{
    private $table = "wbccgroup_email_campaign";
    public function getAlls()
    {
        $this->db->query("SELECT * FROM $this->table ORDER BY id DESC");
        return $this->db->resultSet();
    }

    public function findById($id)
    {
        $this->db->query("SELECT * FROM $this->table WHERE id = :id LIMIT 1");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    public function createCampaignEmail($name, $idUtilisateurF, $idBoiteEmailF, $auteur, $idModeleMailF, $typeEnvoi)
    {
        $this->db->query("
        INSERT INTO $this->table (name, idUtilisateurF, idBoiteEmailF, auteur, idModeleMailF, typeEnvoi)
        VALUES (:name, :idUtilisateurF, :idBoiteEmailF, :auteur, :idModeleMailF, :typeEnvoi)
    ");

        $this->db->bind(':name', $name);
        $this->db->bind(':idUtilisateurF', $idUtilisateurF);
        $this->db->bind(':idBoiteEmailF', $idBoiteEmailF);
        $this->db->bind(':auteur', $auteur);
        $this->db->bind(':idModeleMailF', $idModeleMailF);
        $this->db->bind(':typeEnvoi', $typeEnvoi);

        $this->db->execute();

        // Récupérer l'ID de la dernière insertion
        return $this->db->lastInsertId();
    }


    public function updateCampagnEmail($id, $name)
    {
        $this->db->query("
            UPDATE $this->table SET
                name = :name
            WHERE id = :id
        ");

        $this->db->bind(':name', $name);
        $this->db->bind(':id', $id);

        return $this->db->execute();
    }

    public function deleteCampagnEmail($id)
    {
        $this->db->query("DELETE FROM $this->table WHERE id = :id");
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    public function getCampagnEmailByBoiteMail($idBoiteMail)
    {
        $this->db->query("
        SELECT m.*
        FROM $this->table m
        INNER JOIN ges_boite_mail_model_mail bm 
            ON m.id = bm.idModeleMailF
        WHERE bm.idBoiteMailF = :idBoiteMail
    ");

        $this->db->bind(':idBoiteMail', $idBoiteMail);

        return $this->db->resultSet();
        // Retourne tous les résultats
    }
}
