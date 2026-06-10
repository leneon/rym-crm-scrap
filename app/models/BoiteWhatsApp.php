<?php

class BoiteWhatsApp extends Model
{
    /**
     * Récupère toutes les boîtes whatsapp d'une société
     * @param int $idSociete
     * @return array
     */

    private $table = "wbccgroup_boite_whatsapp";
    public function getBoitesBySociete($idSociete)
    {
        if (empty($idSociete)) {
            // Si idSociete est null ou vide => on retourne tout
            $this->db->query("
                SELECT *
                FROM $this->table
                ORDER BY idBoiteWhatsapp ASC
            ");
        } else {
            $this->db->query("
            SELECT *
            FROM $this->table
            WHERE idSocieteRymF = :idSociete
            ORDER BY idBoiteWhatsapp ASC
        ");
            $this->db->bind(':idSociete', $idSociete);
        }
        return $this->db->resultSet();
    }

    /**
     * Récupère une boîte whatsapp par son ID
     * @param int $idBoiteWhatsApp
     * @return object|null
     */
    public function findById($idBoiteWhatsApp)
    {
        $this->db->query("
            SELECT *
            FROM $this->table
            WHERE idBoiteWhatsapp = :idBoiteWhatsApp
            LIMIT 1
        ");
        $this->db->bind(':idBoiteWhatsApp', $idBoiteWhatsApp);
        return $this->db->single();
    }

    /**
     * Récupère une boîte whatsapp par son numéro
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
     * Recherche des boîtes whatsapp par numéro (approximation)
     * @param string $numero
     * @return array
     */
    public function searchByNumero($numero)
    {
        $this->db->query("
            SELECT *
            FROM $this->table
            WHERE numero LIKE :numero
            ORDER BY idBoiteWhatsapp ASC
        ");
        $this->db->bind(':numero', '%' . $numero . '%');
        return $this->db->resultSet();
    }


    /**
     * Récupère toutes les boîtes whatsapp
     * @return array
     */
    public function getAll($orderBy = 'idBoiteWhatsapp ASC')
    {
        $this->db->query("
            SELECT *
            FROM $this->table
            ORDER BY $orderBy
        ");
        return $this->db->resultSet();
    }

    /**
     * Ajoute une nouvelle boîte WhatsApp
     * 
     * @param string $numero
     * @param string $nomBoiteWhatsapp
     * @param string|null $description
     * @param string|null $categorie
     * @param string $passwordBoiteWhatsapp
     * @param int|null $idSociete
     * @return bool
     */
    public function addWhatsapp($numero, $nomBoiteWhatsapp, $description = '', $categorie = '', $passwordBoiteWhatsapp = '', $idSociete = '')
    {
        $this->db->query("
        INSERT INTO $this->table 
        (numero, nomBoiteWhatsapp, description, categorie, passwordBoiteWhatsapp, idSocieteRymF)
        VALUES (:numero, :nomBoiteWhatsapp, :description, :categorie, :passwordBoiteWhatsapp, :idSociete)
    ");

        $this->db->bind(':numero', $numero);
        $this->db->bind(':nomBoiteWhatsapp', $nomBoiteWhatsapp);
        $this->db->bind(':description', $description);
        $this->db->bind(':categorie', $categorie);
        $this->db->bind(':passwordBoiteWhatsapp', $passwordBoiteWhatsapp);
        $this->db->bind(':idSociete', $idSociete);

        return $this->db->execute();
    }

    /**
     * Supprime une boîte whatsapp
     * @param int $idBoiteWhatsApp
     * @return bool
     */
    public function delete($idBoiteWhatsApp)
    {
        $this->db->query("
            DELETE FROM $this->table
            WHERE idBoiteWhatsapp = :idBoiteWhatsApp
        ");
        $this->db->bind(':idBoiteWhatsApp', $idBoiteWhatsApp);
        return $this->db->execute();
    }
}
