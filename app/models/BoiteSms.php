<?php

class BoiteSms extends Model
{
    /**
     * Récupère toutes les boîtes sms d'une société
     * @param int $idSociete
     * @return array
     */

    private $table = "wbccgroup_boite_sms";
    public function getBoitesBySociete($idSociete)
    {
        if (empty($idSociete)) {
            // Si idSociete est null ou vide => on retourne tout
            $this->db->query("
                SELECT *
                FROM $this->table
                ORDER BY idBoiteSms ASC
            ");
        } else {
            // Sinon on filtre par idSociete
            $this->db->query("
                SELECT *
                FROM $this->table
                WHERE idSocieteRymF = :idSociete
                ORDER BY idBoiteSms ASC
            ");
            $this->db->bind(':idSociete', $idSociete);
        }

        return $this->db->resultSet();
    }


    /**
     * Récupère une boîte sms par son ID
     * @param int $idBoitesms
     * @return object|null
     */
    public function findById($idBoiteSms)
    {
        $this->db->query("
            SELECT *
            FROM $this->table
            WHERE idBoiteSms = :idBoiteSms
            LIMIT 1
        ");
        $this->db->bind(':idBoiteSms', $idBoiteSms);
        return $this->db->single();
    }

    /**
     * Récupère une boîte sms par son numéro
     * @param string $numero
     * @return object|null
     */
    public function findByNumero($numero)
    {
        $this->db->query("
            SELECT *
            FROM $this->table
            WHERE numero = :numero
            LIMIT 1
        ");
        $this->db->bind(':numero', $numero);
        return $this->db->single();
    }

    /**
     * Récupère toutes les boîtes sms
     * @return array
     */
    public function getAll($orderBy = 'idBoiteSms ASC')
    {
        $this->db->query("
            SELECT *
            FROM $this->table
            ORDER BY $orderBy
        ");
        return $this->db->resultSet();
    }

    /**
     * Ajoute une nouvelle boîte sms
     * 
     * @param string $numero
     * @param string $nomBoitesms
     * @param string|null $description
     * @param string|null $categorie
     * @param string $passwordBoitesms
     * @param int|null $idSociete
     * @return bool
     */
    public function addSms($numero, $nomBoiteSms, $description = null, $categorie = null, $passwordBoiteSms = null, $idSociete = null)
    {
        $this->db->query("
        INSERT INTO $this->table 
        (numero, nomBoiteSms, description, categorie, passwordBoiteSms, idSocieteRymF)
        VALUES (:numero, :nomBoiteSms, :description, :categorie, :passwordBoiteSms, :idSociete)
    ");

        $this->db->bind(':numero', $numero);
        $this->db->bind(':nomBoiteSms', $nomBoiteSms);
        $this->db->bind(':description', $description);
        $this->db->bind(':categorie', $categorie);
        $this->db->bind(':passwordBoiteSms', $passwordBoiteSms);
        $this->db->bind(':idSociete', $idSociete);

        return $this->db->execute();
    }

    /**
     * Supprime une boîte sms
     * @param int $idBoiteSms
     * @return bool
     */
    public function delete($idBoiteSms)
    {
        $this->db->query("
            DELETE FROM $this->table
            WHERE idBoiteSms = :idBoiteSms
        ");
        $this->db->bind(':idBoiteSms', $idBoiteSms);
        return $this->db->execute();
    }
}
