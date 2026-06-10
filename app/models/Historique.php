<?php

class Historique extends Model
{
    public function save($action)
    {
        $nomComplet = $_SESSION['connectedUser']->fullName;
        $idUtilisateurF = $_SESSION['connectedUser']->idUtilisateur;
        $this->db->query("INSERT INTO wbcc_historique(action, nomComplet, idUtilisateurF) 
                        VALUES(:action, :nomComplet, $idUtilisateurF) ");
        $this->db->bind("action", $action, null);
        $this->db->bind("nomComplet", $nomComplet, null);
        if ($this->db->execute()) {
            return "1";
        }
        return "0";
    }

    public function getAllHistorique($filters = [])
    {
        try {
            $whereClauses = [];
            $params = [];

            if (!empty($filters['idUtilisateurF'])) {
                $whereClauses[] = 'h.idUtilisateurF = :idUtilisateurF';
                $params[':idUtilisateurF'] = $filters['idUtilisateurF'];
            }

            if (!empty($filters['idCompanyF'])) {
                $whereClauses[] = 'us.societe_id = :idCompanyF';
                $params[':idCompanyF'] = $filters['idCompanyF'];
            }

            if (!empty($filters['dateStart']) && !empty($filters['dateEnd'])) {
                // Utilise des bornes horaires pour exploiter les index et couvrir toute la journée
                $start = $filters['dateStart'];
                $end = $filters['dateEnd'];

                // Normaliser en YYYY-MM-DD si une date seule est fournie
                $startDateTime = (new DateTime($start))->format('Y-m-d');
                $endPlusOne = (new DateTime($end))->modify('+1 day')->format('Y-m-d 00:00:00');

                $whereClauses[] = 'h.dateAction >= :dateStart AND h.dateAction < :dateEndPlusOne';
                $params[':dateStart'] = $startDateTime;
                $params[':dateEndPlusOne'] = $endPlusOne;
            }

            $whereSql = '';
            if (!empty($whereClauses)) {
                $whereSql = 'WHERE ' . implode(' AND ', $whereClauses);
            }

            $sql = "SELECT h.*, s.idSociete AS idCompanyF, s.nom_societe, u.fullName
            FROM wbcc_historique h
            LEFT JOIN wbcc_utilisateur u ON h.idUtilisateurF = u.idUtilisateur
            LEFT JOIN gestion_utilisateur_societe us ON us.utilisateur_id = h.idUtilisateurF
            LEFT JOIN gestion_societe_rym s ON s.idSociete = us.societe_id
            $whereSql
            ORDER BY h.dateAction DESC";
            $this->db->query($sql);
            foreach ($params as $key => $value) {
                $this->db->bind($key, $value, null);
            }
            return $this->db->resultSet() ?: [];
        } catch (Exception $e) {
            error_log("Erreur getAllHistorique : " . $e->getMessage());
            return [];
        }
    }

    public function getHistoriqueByUser($idUser, $filters = [])
    {
        try {
            $whereClauses = [];
            $params = [];

            $whereClauses[] = 'h.idUtilisateurF = :idUser';
            $params[':idUser'] = $idUser;

            if (!empty($filters['idCompanyF'])) {
                $whereClauses[] = 'us.societe_id = :idCompanyF';
                $params[':idCompanyF'] = $filters['idCompanyF'];
            }

            if (!empty($filters['dateStart']) && !empty($filters['dateEnd'])) {
                // Utilise des bornes horaires pour exploiter les index et couvrir toute la journée
                $start = $filters['dateStart'];
                $end = $filters['dateEnd'];

                if ($start == $end) {
                    $start = explode(' ', $start)[0];
                    $whereClauses[] = 'h.dateAction LIKE :dateStart ';
                    $params[':dateStart'] = "%$start%";
                } else {
                    $startDateTime = (new DateTime($start))->format('Y-m-d 00:00:00');
                    $endPlusOne = (new DateTime($end))->format('Y-m-d 00:00:00');

                    $whereClauses[] = 'h.dateAction >= :dateStart AND h.dateAction <= :dateEndPlusOne';
                    $params[':dateStart'] = $startDateTime;
                    $params[':dateEndPlusOne'] = $endPlusOne;
                }
            }

            $whereSql = 'WHERE ' . implode(' AND ', $whereClauses);
            $sql = "SELECT h.*
            FROM wbcc_historique h
            INNER JOIN wbcc_utilisateur u ON h.idUtilisateurF = u.idUtilisateur
            $whereSql
            ORDER BY h.dateAction DESC";

            $this->db->query($sql);
            foreach ($params as $key => $value) {
                $this->db->bind($key, $value, null);
            }
            $results = $this->db->resultSet() ?: [];
            return $results;
        } catch (Exception $e) {
            error_log("Erreur getHistoriqueByUser : " . $e->getMessage());
            return [];
        }
    }
}