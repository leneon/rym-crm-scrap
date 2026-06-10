<?php

class BienVenteGroup extends Model
{
    protected $table = 'wbccgroup_bien_vente';

    public function save($data)
    {
        $this->db->query("INSERT INTO $this->table(idQuestCampagneF, localisation, estVide, gerePar, typeMandat, souhaiteMandat, typeBien) 
                          VALUES(:idQuestCampagneF, :localisation, :estVide, :gerePar, :typeMandat, :souhaiteMandat, :typeBien)");

        $this->db->bind(':idQuestCampagneF', $data['idQuestCampagneF']);
        $this->db->bind(':localisation', $data['localisation']);
        $this->db->bind(':estVide', $data['estVide']);
        $this->db->bind(':gerePar', $data['gerePar']);
        $this->db->bind(':typeMandat', $data['typeMandat']);
        $this->db->bind(':souhaiteMandat', $data['souhaiteMandat']);
        $this->db->bind(':typeBien', $data['typeBien']);

        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    public function getAllBienVente($type = "vente")
    {
        $this->db->query("SELECT * FROM $this->table  WHERE typeBien=:typeBien ");
        $this->db->bind(':typeBien', $type);
        return $this->db->resultSet();
    }

    public function getById($idBienVente)
    {
        $this->db->query("SELECT * FROM $this->table WHERE idBienVente = :idBienVente");
        $this->db->bind(':idBienVente', $idBienVente);
        return $this->db->single();
    }

    public function updateBienVente($data): self
    {
        // Mise à jour du bien dans la table `wbccgroup_bien_vente`
        $this->db->query("UPDATE $this->table SET 
                          localisation = :localisation, 
                          estVide = :estVide, 
                          gerePar = :gerePar, 
                          typeMandat = :typeMandat, 
                          souhaiteMandat = :souhaiteMandat 
                          WHERE idBienVente = :idBienVente");

        $this->db->bind(':idBienVente', $data['idBienVente']);
        $this->db->bind(':localisation', $data['localisation']);
        $this->db->bind(':estVide', $data['estVide']);
        $this->db->bind(':gerePar', $data['gerePar']);
        $this->db->bind(':typeMandat', $data['typeMandat']);
        $this->db->bind(':souhaiteMandat', $data['souhaiteMandat']);

        return $this;
    }
}
