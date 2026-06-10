<?php

class SupportFormation extends Model
{
    protected $tableName = 'wbccgroup_support_formation';
    protected $tableNameSupportSociete = 'wbccgroup_support_societe';
    protected $tableNameGestionSociete = 'gestion_societe_rym';

    public function __construct()
    {
        parent::__construct();
    }

    public function getAllSupports()
    {
        $this->db->query("
            SELECT 
                su.*, 
                GROUP_CONCAT(so.nom_societe SEPARATOR ', ') as nom_societe,
                GROUP_CONCAT(so.idSociete) as id_societes
            FROM $this->tableName su
            LEFT JOIN $this->tableNameSupportSociete ss ON su.idSupport = ss.idSupportF
            LEFT JOIN $this->tableNameGestionSociete so ON ss.idSocieteF = so.idSociete
            GROUP BY su.idSupport
            ORDER BY su.createDate DESC
        ");
        return $this->db->resultSet();
    }

    public function getSupportsBySociete($idSociete, $etat = "")
    {
        $sql = "";
        if ($etat != '') {
            $sql = " AND etatSupport = $etat";
        }
        $this->db->query("
            SELECT * 
            FROM $this->tableName su, $this->tableNameSupportSociete ss, $this->tableNameGestionSociete so  
            WHERE su.idSupport = ss.idSupportF 
            AND ss.idSocieteF = so.idSociete 
            AND so.idSociete = :idSociete 
            $sql 
            ORDER BY createDate DESC
        ");
        $this->db->bind(':idSociete', $idSociete);
        return $this->db->resultSet();
    }

    public function getSupportById($idSupport)
    {
        $this->db->query("
            SELECT 
                su.*, 
                GROUP_CONCAT(so.idSociete) as id_societes
            FROM $this->tableName su
            LEFT JOIN $this->tableNameSupportSociete ss ON su.idSupport = ss.idSupportF
            LEFT JOIN $this->tableNameGestionSociete so ON ss.idSocieteF = so.idSociete
            WHERE su.idSupport = :idSupport
            GROUP BY su.idSupport
        ");
        $this->db->bind(':idSupport', $idSupport);
        return $this->db->single();
    }

    public function addSupport($data)
    {
        $this->db->query("
            INSERT INTO $this->tableName 
            (nomSupport, typeSupport, urlSupport, commentaireSupport, idAuteur, auteur, createDate, editDate, etatSupport) 
            VALUES 
            (:nomSupport, :typeSupport, :urlSupport, :commentaireSupport, :idAuteur, :auteur, NOW(), NOW(), 1)
        ");

        $this->db->bind(':nomSupport', $data['nomSupport']);
        $this->db->bind(':typeSupport', $data['typeSupport']);
        $this->db->bind(':urlSupport', $data['urlSupport']);
        $this->db->bind(':commentaireSupport', $data['commentaireSupport']);
        $this->db->bind(':idAuteur', $data['idAuteur']);
        $this->db->bind(':auteur', $data['auteur']);

        if ($this->db->execute()) {
            $idSupport = $this->db->lastInsertId();

            $names = [];
            // Ajouter les relations avec les sociétés
            if (!empty($data['societes'])) {
                foreach ($data['societes'] as $idSociete) {
                    $this->db->query("
                        INSERT INTO $this->tableNameSupportSociete (idSocieteF, idSupportF) 
                        VALUES (:idSociete, :idSupport)
                    ");
                    $this->db->bind(':idSociete', $idSociete);
                    $this->db->bind(':idSupport', $idSupport);
                    $this->db->execute();
                    $societe = findItemByColumn("gestion_societe_rym", "idSociete", $idSociete);
                    $names[] = $societe->nom_societe;
                }
            }
            //HISTORIQUE
            createHistorique("Ajout support : " . $data['nomSupport'], $data['auteur'],  $data['idAuteur']);
            //ALERT NEW SUPPORT
            $this->db->query("
                    SELECT * 
                    FROM wbcc_utilisateur WHERE etatUser = 1 AND (role = 12 OR isRecruteur = 1 )
            ");
            $users =  $this->db->resultSet();
            $bcc = [];
            foreach ($users as $key => $user) {
                $bcc[] = $user->login;
            }
            $to = MAIL_BPA;
            $subject = "ALERT - NOUVEAU SUPPORT DISPONIBLE";
            $txt = "Bonjour, <br><br>
                        un nouveau support vient d'être ajouté : " . $data['nomSupport'] . " pour " . implode(",", $names) . "<br><br>
                        Veuillez ne pas répondre à ce message envoyé automatiquement pour votre information.
                        <br><br>
                        <b>RYM HOLDING</b><br>
                       ";
            Role::mailExtranetRYM($to, $subject, $txt, [], [], [], $bcc);
            return true;
        }
        return false;
    }

    public function updateSupport($data)
    {
        $this->db->query("
            UPDATE $this->tableName 
            SET nomSupport = :nomSupport, 
                typeSupport = :typeSupport, 
                urlSupport = :urlSupport, 
                commentaireSupport = :commentaireSupport, 
                editDate = NOW()
            WHERE idSupport = :idSupport
        ");

        $this->db->bind(':idSupport', $data['idSupport']);
        $this->db->bind(':nomSupport', $data['nomSupport']);
        $this->db->bind(':typeSupport', $data['typeSupport']);
        $this->db->bind(':urlSupport', $data['urlSupport']);
        $this->db->bind(':commentaireSupport', $data['commentaireSupport']);

        if ($this->db->execute()) {
            // Supprimer les anciennes relations
            $this->db->query("DELETE FROM $this->tableNameSupportSociete WHERE idSupportF = :idSupport");
            $this->db->bind(':idSupport', $data['idSupport']);
            $this->db->execute();

            // Ajouter les nouvelles relations
            if (!empty($data['societes'])) {
                foreach ($data['societes'] as $idSociete) {
                    $this->db->query("
                        INSERT INTO $this->tableNameSupportSociete (idSocieteF, idSupportF) 
                        VALUES (:idSociete, :idSupport)
                    ");
                    $this->db->bind(':idSociete', $idSociete);
                    $this->db->bind(':idSupport', $data['idSupport']);
                    $this->db->execute();
                }
            }
            createHistorique("Modification support : " . $data['nomSupport'], $data['auteur'],  $data['idAuteur']);
            return true;
        }
        return false;
    }

    public function deleteSupport($idSupport, $user)
    {
        // Supprimer les relations
        $this->db->query("DELETE FROM $this->tableNameSupportSociete WHERE idSupportF = :idSupport");
        $this->db->bind(':idSupport', $idSupport);
        $this->db->execute();

        // Supprimer le support
        $this->db->query("DELETE FROM $this->tableName WHERE idSupport = :idSupport");
        $this->db->bind(':idSupport', $idSupport);

        createHistorique("SUPRESSION support : $idSupport", $user->fullName,  $user->idUtilisateur);

        return $this->db->execute();
    }
}
