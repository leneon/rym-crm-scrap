<?php

class Societe extends Model
{
    /**
     * Récupère toutes les sociétés d'un utilisateur
     * @param int $idUtilisateur
     * @return array
     */
    private $tableName = "gestion_societe_rym";
    private $tableNameUserSociete = "gestion_utilisateur_societe";
    public function findByUser($idUtilisateur)
    {
        if (isset($_SESSION['connectedUser']) && isset($_SESSION['connectedUser']->idRole) && $_SESSION['connectedUser']->idRole == 1) {
            $this->db->query("
            SELECT s.idSociete, s.nom_societe
            FROM $this->tableName s
            ORDER BY s.nom_societe ASC
        ");
        } else {
            $this->db->query("
            SELECT s.idSociete, s.nom_societe
            FROM $this->tableName s
            INNER JOIN $this->tableNameUserSociete us ON s.idSociete = us.societe_id
            WHERE us.utilisateur_id = :idUtilisateur
            ORDER BY s.nom_societe ASC
        ");
            $this->db->bind(':idUtilisateur', $idUtilisateur);
        }

        return $this->db->resultSet();
    }

    /**
     * Récupère une société par son ID
     * @param int $idSociete
     * @return object|null
     */
    public function findById($idSociete)
    {
        $this->db->query("
            SELECT *
            FROM $this->tableName
            WHERE idSociete = :idSociete
            LIMIT 1
        ");
        $this->db->bind(':idSociete', $idSociete);
        return $this->db->single();
    }

    /**
     * Récupère toutes les sociétés
     * @return array
     */
    public function getAll($orderBy = 'nom_societe ASC')
    {
        $this->db->query("
            SELECT *
            FROM $this->tableName
            ORDER BY $orderBy
        ");
        return $this->db->resultSet();
    }
}
