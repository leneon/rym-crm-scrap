<?php

class TravauxVotes extends Model
{
    protected $table = 'wbccgroup_travaux_votes';


    public function saveTravauxVotes($idQuestCampagneF, $voteTravaux, $natureTravaux = null, $autresTravaux = null, $dateVoteTravaux = null, $travauxRealises = null, $commentaireTravaux = null)
    {
        // Vérifier si un enregistrement existe déjà pour cette campagne
        $existing = $this->findByIdCampagne($idQuestCampagneF);
        if ($existing) {
            // Si déjà existant => mise à jour
            $this->db->query("
                UPDATE {$this->table}
                SET voteTravaux = :voteTravaux,
                    natureTravaux = :natureTravaux,
                    autresTravaux = :autresTravaux,
                    dateVoteTravaux = :dateVoteTravaux,
                    travauxRealises = :travauxRealises,
                    commentaireTravaux = :commentaireTravaux,
                    dateEdition = NOW()
                WHERE idQuestCampagneF = :idQuestCampagneF
            ");

            $this->db->bind(':voteTravaux', $voteTravaux);
            $this->db->bind(':natureTravaux', $natureTravaux);
            $this->db->bind(':autresTravaux', $autresTravaux);
            $this->db->bind(':dateVoteTravaux', $dateVoteTravaux);
            $this->db->bind(':travauxRealises', $travauxRealises);
            $this->db->bind(':commentaireTravaux', $commentaireTravaux);
            $this->db->bind(':idQuestCampagneF', $idQuestCampagneF);

            return $this->db->execute();
        } else {
            // Sinon => création
            $this->db->query("
                INSERT INTO {$this->table} 
                    (idQuestCampagneF, voteTravaux, natureTravaux, autresTravaux, dateVoteTravaux, travauxRealises, commentaireTravaux)
                VALUES 
                    (:idQuestCampagneF, :voteTravaux, :natureTravaux, :autresTravaux, :dateVoteTravaux, :travauxRealises, :commentaireTravaux)
            ");

            $this->db->bind(':idQuestCampagneF', $idQuestCampagneF);
            $this->db->bind(':voteTravaux', $voteTravaux);
            $this->db->bind(':natureTravaux', $natureTravaux);
            $this->db->bind(':autresTravaux', $autresTravaux);
            $this->db->bind(':dateVoteTravaux', $dateVoteTravaux);
            $this->db->bind(':travauxRealises', $travauxRealises);
            $this->db->bind(':commentaireTravaux', $commentaireTravaux);

            return $this->db->execute();
        }
    }


    public function getAllTravaux()
    {
        $this->db->query("SELECT * FROM {$this->table} ORDER BY dateCreation DESC");
        return $this->db->resultSet();
    }


    public function findByIdCampagne($idQuestCampagneF)
    {
        $this->db->query("SELECT * FROM {$this->table} WHERE idQuestCampagneF = :idQuestCampagneF");
        $this->db->bind(':idQuestCampagneF', $idQuestCampagneF);
        return $this->db->single();
    }


    public function deleteByIdCampagne($idQuestCampagneF)
    {
        $this->db->query("DELETE FROM {$this->table} WHERE idQuestCampagneF = :idQuestCampagneF");
        $this->db->bind(':idQuestCampagneF', $idQuestCampagneF);
        return $this->db->execute();
    }
}
