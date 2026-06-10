<?php

class Bien extends Model
{
    protected $table = 'wbccgroup_bien';

    public function save($data)
    {
        $this->db->query("INSERT INTO $this->table(idQuestCampagneF, localisation, estVide, gerePar, satisfactionGestion, souhaiteMandat) 
                          VALUES(:idQuestCampagneF, :localisation, :estVide, :gerePar, :satisfactionGestion, :souhaiteMandat)");

        $this->db->bind(':idQuestCampagneF', $data['idQuestCampagneF']);
        $this->db->bind(':localisation', $data['localisation']);
        $this->db->bind(':estVide', $data['estVide']);
        $this->db->bind(':gerePar', $data['gerePar']);
        $this->db->bind(':satisfactionGestion', $data['satisfactionGestion']);
        $this->db->bind(':souhaiteMandat', $data['souhaiteMandat']);

        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    public function getAllBien()
    {
        $this->db->query("SELECT * FROM $this->table");
        return $this->db->resultSet();
    }

    public function getById($idBienLocation)
    {
        $this->db->query("SELECT * FROM $this->table WHERE idBienLocation = :idBienLocation");
        $this->db->bind(':idBienLocation', $idBienLocation);
        return $this->db->single();
    }

    public function updateBien($data): self
    {
        $this->db->query("UPDATE $this->table SET 
                          localisation = :localisation, 
                          estVide = :estVide, 
                          gerePar = :gerePar, 
                          satisfactionGestion = :satisfactionGestion, 
                          souhaiteMandat = :souhaiteMandat 
                          WHERE idBienLocation = :idBienLocation");

        $this->db->bind(':idBienLocation', $data['idBienLocation']);
        $this->db->bind(':localisation', $data['localisation']);
        $this->db->bind(':estVide', $data['estVide']);
        $this->db->bind(':gerePar', $data['gerePar']);
        $this->db->bind(':satisfactionGestion', $data['satisfactionGestion']);
        $this->db->bind(':souhaiteMandat', $data['souhaiteMandat']);

        return $this;
    }
}
