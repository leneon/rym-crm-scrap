<?php

class Script extends Model
{
    public function getAlls()
    {
        $this->db->query("SELECT * FROM rym_script sc, gestion_societe_rym s WHERE sc.idSocieteF = s.idSociete GROUP BY idSocieteF ");
        $res = $this->db->resultSet();
        $lignes = [];
        foreach ($res as $key => $value) {
            $soc = new stdClass();
            $soc->societe = $value;
            $this->db->query("SELECT * FROM rym_script sc  WHERE sc.idSocieteF = $value->idSociete ");
            $soc->scripts = $this->db->resultSet();
            $lignes[] = $soc;
        }
        return $lignes;
    }

    public function getByIdSociete($idSociete)
    {
        $this->db->query("SELECT * FROM rym_script sc, gestion_societe_rym s WHERE sc.idSocieteF = s.idSociete AND idSocieteF = $idSociete ");
        $res = $this->db->resultSet();
        return $res;
    }

    public function findById($id)
    {
        $this->db->query("SELECT * FROM rym_script sc, gestion_societe_rym s WHERE sc.idSocieteF = s.idSociete AND idScript = $id ");
        $res = $this->db->single();
        return $res;
    }
}
