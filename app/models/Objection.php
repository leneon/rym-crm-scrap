<?php

class Objection extends Model
{
    protected $tableObjection = "wbccgroup_objection";
    protected $tableSocieteObjection = "wbccgroup_societe_objection";
    protected $tableSociete = "gestion_societe_rym";

    /**
     * @return array
     */
    public function getAllObjections($idSociete = null, $search = null)
    {
        $where = " WHERE 1 ";
        $query = "SELECT 
                    o.*,
                    GROUP_CONCAT(DISTINCT s.idSociete) as societe_ids,
                    GROUP_CONCAT(DISTINCT s.nom_societe SEPARATOR '|||') as nom_societe
                  FROM {$this->tableObjection} o
                  LEFT JOIN {$this->tableSocieteObjection} so ON o.idObjection = so.objection_id
                  LEFT JOIN {$this->tableSociete} s ON so.societe_id = s.idSociete";

        if (!empty($idSociete)) {
            $where .= " AND s.idSociete = $idSociete ";
        }

        if ($search && !empty(trim($search))) {
            $searchWords = explode(' ', trim($search));

            $conditions = [];
            $bindings = [];
            $i = 0;
            foreach ($searchWords as $word) {
                if (!empty(trim($word))) {
                    $conditions[] = "(o.question LIKE :search$i OR o.reponseType LIKE :search$i OR s.nom_societe LIKE :search$i)";
                    $bindings[":search$i"] = '%' . trim($word) . '%';
                    $i++;
                }
            }

            if (!empty($conditions)) {
                $where .= " AND " . implode(" AND ", $conditions);
            }
        }

        $query .= " $where GROUP BY o.idObjection";

        $this->db->query($query);

        if ($search && !empty(trim($search))) {
            foreach ($bindings as $key => $value) {
                $this->db->bind($key, $value);
            }
        }

        return $this->db->resultSet();
    }

    public function createObjection($data)
    {
        try {
            $this->db->beginTransac();

            $this->db->query("INSERT INTO {$this->tableObjection} (question, objection, typologie, cible, objectif, intentionStrategique, reponseType, elementLangage, objectifTeleoperateur) 
                          VALUES (:question, :objection, :typologie, :cible, :objectif, :intentionStrategique, :reponseType, :elementLangage, :objectifTeleoperateur)");

            $this->db->bind(':question', $data['question'] ?? null);
            $this->db->bind(':objection', $data['objection'] ?? null);
            $this->db->bind(':typologie', $data['typologie'] ?? null);
            $this->db->bind(':cible', $data['cible'] ?? null);
            $this->db->bind(':objectif', $data['objectif'] ?? null);
            $this->db->bind(':intentionStrategique', $data['intentionStrategique'] ?? null);
            $this->db->bind(':reponseType', $data['reponseType'] ?? null);
            $this->db->bind(':elementLangage', $data['elementLangage'] ?? null);
            $this->db->bind(':objectifTeleoperateur', $data['objectifTeleoperateur'] ?? null);

            if (!$this->db->execute()) {
                $this->db->rollBack();
                return false;
            }

            $idObjection = $this->db->lastInsertId();

            if (isset($data['societe_ids']) && !empty($data['societe_ids'])) {
                $this->addSocietesToObjection($idObjection, $data['societe_ids']);
            }

            $this->db->validTransac();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function getObjectionById($idObjection)
    {
        $this->db->query("SELECT * FROM {$this->tableObjection} WHERE idObjection = :idObjection");
        $this->db->bind(':idObjection', $idObjection);
        return $this->db->single();
    }

    public function updateObjection($data)
    {
        try {
            $this->db->beginTransac();

            $this->db->query("UPDATE {$this->tableObjection} 
                          SET question = :question, objection = :objection, typologie = :typologie, cible = :cible, objectif = :objectif, intentionStrategique = :intentionStrategique, reponseType = :reponseType, elementLangage = :elementLangage, objectifTeleoperateur = :objectifTeleoperateur 
                          WHERE idObjection = :idObjection");

            $this->db->bind(':idObjection', $data['idObjection']);
            $this->db->bind(':question', $data['question'] ?? null);
            $this->db->bind(':objection', $data['objection'] ?? null);
            $this->db->bind(':typologie', $data['typologie'] ?? null);
            $this->db->bind(':cible', $data['cible'] ?? null);
            $this->db->bind(':objectif', $data['objectif'] ?? null);
            $this->db->bind(':intentionStrategique', $data['intentionStrategique'] ?? null);
            $this->db->bind(':reponseType', $data['reponseType'] ?? null);
            $this->db->bind(':elementLangage', $data['elementLangage'] ?? null);
            $this->db->bind(':objectifTeleoperateur', $data['objectifTeleoperateur'] ?? null);

            if (!$this->db->execute()) {
                $this->db->rollBack();
                return false;
            }

            $idObjection = $data['idObjection'];

            if (isset($data['societe_ids'])) {
                $this->removeSocietesFromObjection($idObjection);
                if (!empty($data['societe_ids'])) {
                    $this->addSocietesToObjection($idObjection, $data['societe_ids']);
                }
            }

            $this->db->validTransac();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function deleteObjection($idObjection)
    {
        try {
            $this->db->beginTransac();

            $this->removeSocietesFromObjection($idObjection);

            $this->db->query("DELETE FROM {$this->tableObjection} WHERE idObjection = :idObjection");
            $this->db->bind(':idObjection', $idObjection);
            if (!$this->db->execute()) {
                $this->db->rollBack();
                return false;
            }

            $this->db->validTransac();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function addSocietesToObjection($idObjection, $societeIds)
    {
        if (!is_array($societeIds)) {
            $societeIds = [$societeIds];
        }

        foreach ($societeIds as $societeId) {
            if (!empty(trim($societeId))) {
                $this->db->query("INSERT INTO {$this->tableSocieteObjection} (societe_id, objection_id) 
                                  VALUES (:societe_id, :objection_id)");
                $this->db->bind(':societe_id', $societeId);
                $this->db->bind(':objection_id', $idObjection);
                $this->db->execute();
            }
        }
    }

    public function removeSocietesFromObjection($idObjection)
    {
        $this->db->query("DELETE FROM {$this->tableSocieteObjection} WHERE objection_id = :objection_id");
        $this->db->bind(':objection_id', $idObjection);
        $this->db->execute();
    }

    public function getSocietesByObjection($idObjection)
    {
        $this->db->query("SELECT s.* 
                          FROM {$this->tableSociete} s
                          JOIN {$this->tableSocieteObjection} so ON s.idSociete = so.societe_id
                          WHERE so.objection_id = :objection_id");
        $this->db->bind(':objection_id', $idObjection);
        return $this->db->resultSet();
    }
}