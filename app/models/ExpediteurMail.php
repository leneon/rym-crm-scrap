<?php

class ExpediteurMail extends Model
{
    public function getAlls()
    {
        $this->db->query("SELECT * FROM gestion_expediteur_mail ");
        $res = $this->db->resultSet();
        return $res;
    }

    public function findById($id)
    {
        $this->db->query("SELECT * FROM gestion_expediteur_mail WHERE idExpediteurMail=$id LIMIT 1");
        $res = $this->db->single();
        if ($res) {
            $res->signature = "";
            $res->password = "";
            foreach (TAB_EXPEDITEURS as $item) {
                if ($item['mail'] === $res->emailExpediteur) {
                    $res->signature = $item['signature'];
                    $res->password = $item['pwd'];
                }
            }
        }
        return $res;
    }
}
