<?php

class NoteGroup extends Model
{
    public function  getNoteByOpportunity($id, $type = "")
    {
        if ($type == "") {
            $this->db->query("SELECT * FROM wbcc_note, wbcc_opportunity_note
            WHERE idNote = idNoteF
            AND idOpportunityF = $id AND publie=1 ORDER BY dateNote DESC");
        } else {
            $this->db->query("SELECT * FROM wbcc_note, wbcc_opportunity_note
            WHERE idNote = idNoteF
            AND idOpportunityF = $id ORDER BY dateNote DESC");
        }

        return $this->db->resultSet();
    }

    public function getNoteByCompany($id, $type = "", $publie = "")
    {
        $this->db->query("SELECT  *,n.auteur as auteurNote  FROM wbccgroup_note n, wbccgroup_company_note
            WHERE idNote = idNoteF
            AND idCompanyF = $id ORDER BY dateNote DESC");
        $result = $this->db->resultSet();
        return $result;
    }


    public function getNoteByContact($id, $type = "", $publie = "")
    {
        $this->db->query("SELECT *,n.auteur as auteurNote FROM wbccgroup_note n, wbccgroup_contact_note
            WHERE idNote = idNoteF
            AND idContactF = $id ORDER BY dateNote DESC");
        $result = $this->db->resultSet();
        return $result;
    }


    public function  deleteNoteToOpportunity($idN, $idOp)
    {
        $this->db->query("DELETE FROM wbcc_note 
        WHERE idNote = $idN");
        $this->db->execute();
    }
}
