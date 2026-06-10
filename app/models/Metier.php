<?php

class Metier extends Model
{

    // Récupérer tous les métiers
    public function getAllMetiers()
    {
        $this->db->query("SELECT * FROM wbcc_metier ORDER BY idMetier DESC");
        $res = $this->db->resultSet();
        return $res;
    }
}
