<?php

class cronModel extends Model
{
    public function linkImmeubleToAgent($idImmeuble = null, $idCompany = null, $idContact = null, $login = null)
    {
        $conditions = [];
        $params = [];

        if (!empty($idImmeuble)) {
            $conditions[] = "EXISTS (
                SELECT 1 FROM wbccgroup_quest_campagne_cb_generale cb
                LEFT JOIN wbccgroup_company_immeuble ci ON ci.idCompanyF = cb.idCompanyGroupF
                LEFT JOIN wbccgroup_contact_immeuble cti ON cti.idContactF = cb.idContactGroupF
                WHERE (ci.idImmeubleF = :idImmeuble OR cti.idImmeubleF = :idImmeuble)
            )";
            $params[':idImmeuble'] = $idImmeuble;
        }

        if (!empty($idCompany)) {
            $conditions[] = "idCompanyGroupF = :idCompany";
            $params[':idCompany'] = $idCompany;
        }

        if (!empty($idContact)) {
            $conditions[] = "idContactGroupF = :idContact";
            $params[':idContact'] = $idContact;
        }

        if (!empty($conditions)) {
            $whereClause = "WHERE " . implode(" OR ", $conditions);
            $sql = "SELECT COUNT(*) as count FROM wbccgroup_quest_campagne_cb_generale " . $whereClause;
            $this->db->query($sql);

            foreach ($params as $key => $value) {
                $this->db->bind($key, $value);
            }

            $result = $this->db->single();

            if ($result && $result->count > 0) {
                return ['success' => true, 'message' => 'Au moins un paramètre existe déjà dans la table wbccgroup_quest_campagne_cb_generale', 'count' => $result->count];
            }
        }

        if (!empty($login) && !empty($idImmeuble)) {
            $this->db->query("SELECT idUtilisateur FROM wbcc_utilisateur WHERE login = :login LIMIT 1");
            $this->db->bind(':login', $login);
            $user = $this->db->single();

            if ($user && !empty($user->idUtilisateur)) {
                $this->db->query("SELECT idImmeuble FROM wbccgroup_immeuble WHERE idImmeuble = :idImmeuble LIMIT 1");
                $this->db->bind(':idImmeuble', $idImmeuble);
                $immeuble = $this->db->single();

                if ($immeuble && !empty($immeuble->idImmeuble)) {
                    $this->db->query("UPDATE wbccgroup_immeuble SET idTeleoperateur = :idUtilisateur WHERE idImmeuble = :idImmeuble");
                    $this->db->bind(':idUtilisateur', $user->idUtilisateur);
                    $this->db->bind(':idImmeuble', $idImmeuble);
                    if ($this->db->execute()) {
                        return ['success' => true, 'message' => 'Téléopérateur mis à jour avec succès', 'idUtilisateur' => $user->idUtilisateur];
                    } else {
                        return ['success' => false, 'message' => 'Erreur lors de la mise à jour'];
                    }
                } else {
                    return ['success' => false, 'message' => 'Immeuble introuvable (idImmeuble: ' . $idImmeuble . ')'];
                }
            } else {
                return ['success' => false, 'message' => 'Utilisateur introuvable (login: ' . $login . ')'];
            }
        }

        return ['success' => false, 'message' => 'Paramètres insuffisants pour la mise à jour (login et idImmeuble requis)'];
    }

}

