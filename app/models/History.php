<?php

class History extends Model
{
    // public function save($data)
    // {
    //     $nomComplet = $_SESSION['connectedUser']->fullName;
    //     $idUtilisateurF = $_SESSION['connectedUser']->idUtilisateur;

    //     $this->db->query("INSERT INTO $this->table(action, nomComplet, idUtilisateurF, idCompanyF) 
    //                 VALUES(:action, :nomComplet, :idUtilisateurF, :idCompanyF)");

    //     $this->db->bind(':action', $data['action']);
    //     $this->db->bind(':nomComplet', $nomComplet);
    //     $this->db->bind(':idUtilisateurF', $idUtilisateurF);
    //     $this->db->bind(':idCompanyF', $data['idCompanyF']);

    //     if ($this->db->execute()) {
    //         return "1";
    //     }
    //     return "0";
    // }

    private $table = "wbccgroup_history";
    public function save($data)
    {
        // Récupération des infos de session (si elles existent)
        $nomComplet = isset($_SESSION['connectedUser']) && is_object($_SESSION['connectedUser']) && isset($_SESSION['connectedUser']->fullName)
            ? $_SESSION['connectedUser']->fullName
            : null;

        $idUtilisateurF = isset($_SESSION['connectedUser']) && is_object($_SESSION['connectedUser']) && isset($_SESSION['connectedUser']->idUtilisateur)
            ? $_SESSION['connectedUser']->idUtilisateur
            : null;

        // Récupération des données envoyées (si elles existent)
        $action = isset($data['action']) ? $data['action'] : null;
        $idCompanyF = isset($data['idCompanyF']) ? $data['idCompanyF'] : null;

        // Requête d’insertion
        $this->db->query("
        INSERT INTO $this->table (action, nomComplet, idUtilisateurF, idCompanyF)
        VALUES (:action, :nomComplet, :idUtilisateurF, :idCompanyF)
    ");

        // Liaison des valeurs (null si non renseignées)
        $this->db->bind(':action', $action);
        $this->db->bind(':nomComplet', $nomComplet);
        $this->db->bind(':idUtilisateurF', $idUtilisateurF);
        $this->db->bind(':idCompanyF', $idCompanyF);

        // Exécution tranquille (pas d’erreur bloquante)
        $this->db->execute();

        return "1";
    }

    public function getAllHistorique()
    {
        $this->db->query("SELECT * FROM $this->table ORDER BY dateAction DESC");
        return $this->db->resultSet();
    }

    public function getHistoriqueByUser($idUser)
    {
        $this->db->query("SELECT * FROM $this->table WHERE idUtilisateurF = :idUser ORDER BY dateAction DESC");
        $this->db->bind(':idUser', $idUser);
        return $this->db->resultSet();
    }

    public function getHistoriqueByCompany($idCompany)
    {
        $this->db->query("SELECT * FROM $this->table WHERE idCompanyF = :idCompany ORDER BY dateAction DESC");
        $this->db->bind(':idCompany', $idCompany);
        return $this->db->resultSet();
    }

    public function getHistoriqueByContact($idContact)
    {
        $this->db->query("SELECT * FROM $this->table WHERE idContactF = :idContact ORDER BY dateAction DESC");
        $this->db->bind(':idContact', $idContact);
        return $this->db->resultSet();
    }

    public function getHistoryCountsByUserAndDate($filters = [])
    {
        // Base de la requête
        $query = "
        SELECT 
            COUNT(*) AS totalHistory
        FROM $this->table
        WHERE 1=1
    ";

        // Filtres dynamiques
        if (!empty($filters['startDate']) && !empty($filters['endDate'])) {
            $query .= ' AND DATE(dateAction ) BETWEEN :startDate AND :endDate';
        }

        // Préparation de la requête
        $this->db->query($query);

        // Liaison des paramètres
        if (!empty($filters['startDate']) && !empty($filters['endDate'])) {
            $this->db->bind(':startDate', $filters['startDate']);
            $this->db->bind(':endDate', $filters['endDate']);
        }

        // Exécution et retour du résultat unique
        return $this->db->single();
    }
}
