<?php

class Note extends Model
{

    public function  getNoteByEnveloppe($id)
    {
        $this->db->query("SELECT * FROM wbcc_note, wbcc_enveloppe_note
            WHERE idNote = idNoteF
            AND idEnveloppeF = $id ORDER BY dateNote DESC");

        return $this->db->resultSet();
    }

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

    public function getNoteByRepertoire($periode, $dateOne, $dateDebut, $dateFin)
    {
        $sql = "SELECT * FROM wbcc_note WHERE forRepertoire = 1"; // WHERE 1 pour permettre d'ajouter facilement des AND

        // Filtrage par période
        switch ($periode) {
            case 'today':
                $sql .= " AND DATE(dateNote) = CURDATE()";
                break;

            case 'semaine':
                $sql .= " AND YEARWEEK(dateNote, 1) = YEARWEEK(CURDATE(), 1)";
                break;

            case 'mois':
                $sql .= " AND YEAR(dateNote) = YEAR(CURDATE()) AND MONTH(dateNote) = MONTH(CURDATE())";
                break;

            case 'annee':
                $sql .= " AND YEAR(dateNote) = YEAR(CURDATE())";
                break;

            case 'trimestre':
                $month = (int)date('m');
                $quarter = ceil($month / 3);
                $startMonth = ($quarter - 1) * 3 + 1;
                $endMonth = $quarter * 3;
                $sql .= " AND MONTH(dateNote) BETWEEN $startMonth AND $endMonth AND YEAR(dateNote) = YEAR(CURDATE())";
                break;

            case 'semestre':
                $month = (int)date('m');
                if ($month <= 6) {
                    $sql .= " AND MONTH(dateNote) BETWEEN 1 AND 6 AND YEAR(dateNote) = YEAR(CURDATE())";
                } else {
                    $sql .= " AND MONTH(dateNote) BETWEEN 7 AND 12 AND YEAR(dateNote) = YEAR(CURDATE())";
                }
                break;

            case '1': // À la date du
                if ($dateOne) {
                    $dateOneFormatted = DateTime::createFromFormat('d-m-Y', $dateOne);
                    if ($dateOneFormatted) {
                        $formattedDate = $dateOneFormatted->format('Y-m-d');
                        $sql .= " AND DATE(dateNote) = '$formattedDate'";
                    } else {
                        echo json_encode(['error' => 'Invalid date format for dateOne']);
                        exit;
                    }
                }
                break;

            case '2': // Personnaliser
                if ($dateDebut && $dateFin) {
                    $dateDebutFormatted = DateTime::createFromFormat('d-m-Y', $dateDebut);
                    $dateFinFormatted = DateTime::createFromFormat('d-m-Y', $dateFin);
                    if ($dateDebutFormatted && $dateFinFormatted) {
                        $formattedDateDebut = $dateDebutFormatted->format('Y-m-d');
                        $formattedDateFin = $dateFinFormatted->format('Y-m-d');
                        $sql .= " AND DATE(dateNote) BETWEEN '$formattedDateDebut' AND '$formattedDateFin'";
                    } else {
                        echo json_encode(['error' => 'Invalid date format for dateDebut or dateFin']);
                        exit;
                    }
                }
                break;

            default:
                // Aucun filtre de date
                break;
        }

        $sql .= " ORDER BY dateNote DESC";
        $this->db->query($sql);
        return $this->db->resultSet();
    }


    public function  deleteNoteToOpportunity($idN, $idOp)
    {
        $this->db->query("DELETE FROM wbcc_note 
        WHERE idNote = $idN");
        $this->db->execute();
    }
}
