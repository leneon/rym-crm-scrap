<?php

class ModeleMail extends Model
{

    private $table = "wbccgroup_modele_mail";
    private $table_activity = "wbccgroup_activity";
    private $tableBoiteModel = "wbccgroup_boite_mail_model_mail";
    private $tableBoiteMail = "wbccgroup_boite_mail";
    public function getAlls()
    {
        $this->db->query("SELECT * FROM $this->table ORDER BY idModeleMail DESC");
        return $this->db->resultSet();
    }

    public function findById($id)
    {
        $this->db->query("SELECT * FROM $this->table WHERE idModeleMail = :id LIMIT 1");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    public function createModele($data)
    {
        $this->db->query("
            INSERT INTO $this->table (
                numeroModeleMail, libelleModeleMail, objetModeleMail,
                Introduction, contenuModeleMail, relance1, relance2, relance3
            ) VALUES (
                :numero, :libelle, :objet, :intro, :contenu, :relance1, :relance2, :relance3
            )
        ");

        $this->db->bind(':numero', $data['numeroModeleMail']);
        $this->db->bind(':libelle', $data['libelleModeleMail']);
        $this->db->bind(':objet', $data['objetModeleMail']);
        $this->db->bind(':intro', $data['Introduction']);
        $this->db->bind(':contenu', $data['contenuModeleMail']);
        $this->db->bind(':relance1', $data['relance1']);
        $this->db->bind(':relance2', $data['relance2']);
        $this->db->bind(':relance3', $data['relance3']);

        return $this->db->execute();
    }

    public function updateModele($id, $data)
    {
        $this->db->query("
            UPDATE $this->table SET
                numeroModeleMail = :numero,
                libelleModeleMail = :libelle,
                objetModeleMail = :objet,
                Introduction = :intro,
                contenuModeleMail = :contenu,
                relance1 = :relance1,
                relance2 = :relance2,
                relance3 = :relance3
            WHERE idModeleMail = :id
        ");

        $this->db->bind(':numero', $data['numeroModeleMail']);
        $this->db->bind(':libelle', $data['libelleModeleMail']);
        $this->db->bind(':objet', $data['objetModeleMail']);
        $this->db->bind(':intro', $data['Introduction']);
        $this->db->bind(':contenu', $data['contenuModeleMail']);
        $this->db->bind(':relance1', $data['relance1']);
        $this->db->bind(':relance2', $data['relance2']);
        $this->db->bind(':relance3', $data['relance3']);
        $this->db->bind(':id', $id);

        return $this->db->execute();
    }

    public function updateContenuModele($id, $contenu, $relance1, $relance2, $documents)
    {
        $this->db->query("
        UPDATE $this->table 
        SET contenuModeleMail = :contenu,
            relance1 = :relance1,
            relance2 = :relance2,
            documentModeleMail = :documents
        WHERE idModeleMail = :id
    ");

        $this->db->bind(':contenu', $contenu);
        $this->db->bind(':relance1', $relance1);
        $this->db->bind(':relance2', $relance2);
        $this->db->bind(':documents', $documents);
        $this->db->bind(':id', $id);

        return $this->db->execute();
    }

    public function deleteModele($id)
    {
        $this->db->query("DELETE FROM $this->table WHERE idModeleMail = :id");
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    public function getModelesByBoiteMail($idBoiteMail)
    {
        $this->db->query("
        SELECT m.*
        FROM $this->table m
        INNER JOIN $this->tableBoiteModel bm 
            ON m.idModeleMail = bm.idModeleMailF
        WHERE bm.idBoiteMailF = :idBoiteMail
    ");

        $this->db->bind(':idBoiteMail', $idBoiteMail);

        return $this->db->resultSet();
        // Retourne tous les résultats
    }

    public function getLastModeleMailIdFromActivity($emailBoite, $emailContact)
    {
        $this->db->query("
        SELECT a.idModeleMailF
        FROM $this->table_activity a
        JOIN $this->tableBoiteMail b ON b.idBoiteMail = a.idBoiteMailF
        WHERE b.email = :emailBoite
          AND a.emailContact = :emailContact
        ORDER BY a.idActivity DESC
        LIMIT 1
        ");
        $this->db->bind(':emailBoite', $emailBoite);
        $this->db->bind(':emailContact', $emailContact);
        return $this->db->single(); // retourne 1 seule ligne
    }

    public function storeModeleMail(
        $numeroModeleMail,
        $libelleModeleMail,
        $objetModeleMail,
        $introduction,
        $contenuModeleMail,
        $relance1ModeleMail,
        $relance2ModeleMail,
        $idBoiteMail,
        $idSociete,
        $dataDocument
    ) {
        $this->db->query("
        INSERT INTO $this->table (
            numeroModeleMail, libelleModeleMail, objetModeleMail, Introduction, contenuModeleMail, relance1, relance2, documentModeleMail
        ) VALUES (
            :numero, :libelle, :objet, :intro, :contenu, :relance1, :relance2, :dataDocument
        )
    ");
        $this->db->bind(':numero', $numeroModeleMail);
        $this->db->bind(':libelle', $libelleModeleMail);
        $this->db->bind(':objet', $objetModeleMail);
        $this->db->bind(':intro', $introduction);
        $this->db->bind(':contenu', $contenuModeleMail);
        $this->db->bind(':relance1', $relance1ModeleMail);
        $this->db->bind(':relance2', $relance2ModeleMail);
        $this->db->bind(':dataDocument', $dataDocument);
        $this->db->execute();

        $idModeleMail = $this->db->lastInsertId();

        $this->db->query("
        INSERT INTO $this->tableBoiteModel (idModeleMailF, idBoiteMailF)
        VALUES (:idModele, :idBoite)
    ");
        $this->db->bind(':idModele', $idModeleMail);
        $this->db->bind(':idBoite', $idBoiteMail);
        $this->db->execute();

        return $idModeleMail;
    }

    public function getModelesCountsByUserAndDate($filters = [])
    {
        // Base de la requête
        $query = "
        SELECT 
            COUNT(*) AS totalModeles
        FROM $this->table
        WHERE 1=1
    ";
        // // Filtres dynamiques
        // if ( !empty( $filters[ 'startDate' ] ) && !empty( $filters[ 'endDate' ] ) ) {
        //     $query .= ' AND DATE(dateAction ) BETWEEN :startDate AND :endDate';
        // }

        // Préparation de la requête
        $this->db->query($query);

        // Exécution et retour du résultat unique
        return $this->db->single();
    }
}
