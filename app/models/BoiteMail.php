<?php

class BoiteMail extends Model
{
    /**
     * Récupère toutes les boîtes mail d'une société
     * @param int $idSociete
     * @return array
     */

    private $table = "wbccgroup_boite_mail";
    public function getBoitesBySociete($idSociete, $isValid = 0)
    {
        if (empty($idSociete)) {
            $sql = $isValid == 1 ? " WHERE passwordBoiteMail IS NOT NULL " : "";
            // Si idSociete est null ou vide => on retourne tout
            $this->db->query("
                SELECT *
                FROM $this->table $sql
                ORDER BY email ASC
            ");
        } else {
            $sql = $isValid == 1 ? " AND passwordBoiteMail IS NOT NULL " : "";
            $this->db->query("
            SELECT *
            FROM $this->table
            WHERE idSocieteRymF = :idSociete $sql
            ORDER BY email ASC
        ");
            $this->db->bind(':idSociete', $idSociete);
        }
        return $this->db->resultSet();
    }


    /**
     * Récupère toutes les boîtes mail sans signature
     * @param int|null $idSociete si fourni, filtre aussi par société
     * @return array
     */
    public function getBoitesNullSignature($idSociete = null)
    {
        $sql = "
            SELECT *
            FROM $this->table
            WHERE idSignatureF IS NULL
        ";

        if (!is_null($idSociete)) {
            $sql .= " AND idSocieteRymF = :idSociete";
        }

        $sql .= " ORDER BY email ASC";

        $this->db->query($sql);

        if (!is_null($idSociete)) {
            $this->db->bind(':idSociete', $idSociete);
        }

        return $this->db->resultSet();
    }


    /**
     * Récupère toutes les boîtes mail sans signature
     * @param int|null $idSociete si fourni, filtre aussi par société
     * @return array
     */
    public function getBoitesNotNullSignature($idSociete = null)
    {
        $sql = "
            SELECT *
            FROM $this->table
            WHERE idSignatureF IS NOT NULL
        ";

        if (!is_null($idSociete)) {
            $sql .= " AND idSocieteRymF = :idSociete";
        }

        $sql .= " ORDER BY email ASC";

        $this->db->query($sql);

        if (!is_null($idSociete)) {
            $this->db->bind(':idSociete', $idSociete);
        }

        return $this->db->resultSet();
    }

    /**
     * Récupère une boîte mail par son ID
     * @param int $idBoiteMail
     * @return object|null
     */
    public function findById($idBoiteMail)
    {
        $this->db->query("
            SELECT *
            FROM $this->table
            WHERE idBoiteMail = :idBoiteMail
            LIMIT 1
        ");
        $this->db->bind(':idBoiteMail', $idBoiteMail);
        return $this->db->single();
    }

    /**
     * Récupère une boîte mail par son email
     * @param string $email
     * @return object|null
     */
    public function findByEmail($email)
    {
        $this->db->query("
            SELECT *
            FROM $this->table
            WHERE email = :email
            LIMIT 1
        ");
        $this->db->bind(':email', $email);
        return $this->db->single();
    }

    /**
     * Récupère toutes les boîtes mail
     * @return array
     */
    public function getAll($orderBy = 'email ASC')
    {
        $this->db->query("
            SELECT *
            FROM $this->table
            ORDER BY $orderBy
        ");
        return $this->db->resultSet();
    }

    /**
     * Ajoute une nouvelle boîte mail
     * @param string $email
     * @param int $idSociete
     * @param string|null $description
     * @return bool
     */
    public function add($email, $idSociete, $description = null)
    {
        $this->db->query("
            INSERT INTO $this->table (email, idSocieteRymF, description)
            VALUES (:email, :idSociete, :description)
        ");
        $this->db->bind(':email', $email);
        $this->db->bind(':idSociete', $idSociete);
        $this->db->bind(':description', $description);
        return $this->db->execute();
    }

    /**
     * Supprime une boîte mail
     * @param int $idBoiteMail
     * @return bool
     */
    public function delete($idBoiteMail)
    {
        $this->db->query("
            DELETE FROM $this->table
            WHERE idBoiteMail = :idBoiteMail
        ");
        $this->db->bind(':idBoiteMail', $idBoiteMail);
        return $this->db->execute();
    }
}
