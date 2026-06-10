<?php

class VariableDynamique extends Model
{
    private $table = "wbccgroup_variable_dynamique";
    // 🔹 Lire toutes les variables dynamiques
    public function getAlls()
    {
        $this->db->query("SELECT * FROM $this->table WHERE etatVariableDynamique=1 ORDER BY ordreVariable ASC");
        return $this->db->resultSet();
    }

    // 🔹 Lire une variable dynamique par ID
    public function findById($id)
    {
        $this->db->query("SELECT * FROM $this->table WHERE idVariableDynamique = :id LIMIT 1");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    // 🔹 Créer une nouvelle variable dynamique
    public function create($data)
    {
        $this->db->query("
            INSERT INTO $this->table (
                nom, description, valeur
            ) VALUES (
                :nom, :description, :valeur
            )
        ");

        $this->db->bind(':nom', $data['nom']);
        $this->db->bind(':description', $data['description']);
        $this->db->bind(':valeur', $data['valeur']);

        return $this->db->execute();
    }

    // 🔹 Mettre à jour une variable dynamique existante
    public function updateVariable($id, $data)
    {
        $this->db->query("
            UPDATE $this->table SET
                nom = :nom,
                description = :description,
                valeur = :valeur
            WHERE idVariableDynamique = :id
        ");

        $this->db->bind(':nom', $data['nom']);
        $this->db->bind(':description', $data['description']);
        $this->db->bind(':valeur', $data['valeur']);
        $this->db->bind(':id', $id);

        return $this->db->execute();
    }

    // 🔹 Mettre à jour uniquement la valeur
    public function updateValeur($id, $valeur)
    {
        $this->db->query("
            UPDATE $this->table SET
                valeur = :valeur
            WHERE idVariableDynamique = :id
        ");

        $this->db->bind(':valeur', $valeur);
        $this->db->bind(':id', $id);

        return $this->db->execute();
    }

    // 🔹 Supprimer une variable dynamique
    public function deleteVariable($id)
    {
        $this->db->query("DELETE FROM $this->table WHERE idVariableDynamique = :id");
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    // 🔹 Chercher par nom
    public function findByNom($nom)
    {
        $this->db->query("SELECT * FROM $this->table WHERE nom = :nom LIMIT 1");
        $this->db->bind(':nom', $nom);
        return $this->db->single();
    }

    // 🔹 Chercher par valeur
    public function findByValeur($valeur)
    {
        $this->db->query("SELECT * FROM $this->table WHERE valeur = :valeur LIMIT 1");
        $this->db->bind(':valeur', $valeur);
        return $this->db->single();
    }
}
