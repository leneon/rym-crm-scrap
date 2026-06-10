<?php

class TicketBoiteMail extends Model
{

    private $table_ticket = "wbccgroup_ticket";
    private $table_contact = "wbccgroup_contact";
    private $table_contactUser = "wbcc_contact";
    private $table_ticket_programme = "wbccgroup_ticket_programme";
    private $table_ticket_contact_spamed = "wbccgroup_ticket_contact_spamed";
    private $table_utilisateur = "wbcc_utilisateur";
    private $table_ticket_email_svg = "wbccgroup_ticket_email_svg";
    private $table_boite_mail = "wbccgroup_boite_mail";
    private $table_ticket_utilisateur = "wbccgroup_boite_utilisateur";

    public function getListTicketFiltre(
        $boiteMail,
        $item = '',
        $employeWbccColoture = '',
        $dateCreation = '',
        $dateCreationOne = '',
        $dateDebutCreation = '',
        $dateFinCreation = '',
        $dateCloture = '',
        $dateClotureOne = '',
        $dateDebutCloture = '',
        $dateFinCloture = '',
        $dateDebut = '',
        $dateDebutOne = '',
        $dateDebutDebut = '',
        $dateFinDebut = '',
        $dateFin = '',
        $dateFinOne = '',
        $dateDebutFin = '',
        $dateFinFin = '',
        $statut = '',
        $categorie = '',
        $depasse = 0,
        $traitement = '',
        $start = NULL,
        $lineNumber = NULL,
        $sousAstreinte = '',
        $idUtilisateur = 0,
        $employeWbccDemClo = '',
        $idOpportunityF = '',
        $groupe = '',
        $idSite = 0,
        $numeroTicket = '',
        $numeroTicketOne = '',
        $numeroTicketDebut = '',
        $numeroTicketFin = '',
        $contextId = ""
    ) {
        $where = "1";

        $sql = "SELECT a.*, z.idTicket as idParent, z.numero as numeroParent, 
                   u.idUtilisateur, u.login as utilisateurLogin,
                   bm.idBoiteMail, bm.email as boiteMailEmail
            FROM $this->table_ticket a
            LEFT OUTER JOIN $this->table_ticket z ON a.idTicketF = z.idTicket

            -- relation Ticket ↔ Utilisateur (N-N)
            LEFT JOIN $this->table_ticket_utilisateur tu ON a.idTicket = tu.idTicketF
            LEFT JOIN $this->table_utilisateur u ON tu.idUtilisateurF = u.idUtilisateur

            -- relation Ticket ↔ Boite mail (0..1)
            LEFT JOIN $this->table_boite_mail bm ON a.idBoiteMailFk = bm.idBoiteMail
            WHERE $where ";

        if ($boiteMail) {
            if (is_numeric($boiteMail) && $boiteMail != '') {
                $sql .= " AND bm.idBoiteMail = $boiteMail ";
            } elseif ($boiteMail != '') {
                $sql .= " AND bm.email = '$boiteMail' ";
            }
        } else {
            $boiteMail = $_SESSION['boiteMail1'];
            $sql .= " AND bm.email = '$boiteMail' ";
        }

        if ($item != '') {
            $sql .= " AND ( a.numero LIKE '%$item%'
                    OR a.intitule LIKE '%$item%'
                    OR a.commentaire LIKE '%$item%')";
        }

        if ($statut != '') {
            $sql .= " AND a.statut = $statut ";
        }

        if ($traitement != '') {
            switch ($traitement) {
                case 0:
                    $sql .= " AND a.statut = 0 ";
                    break;
                case 5:
                    $sql .= " AND a.statut = 1 AND a.isNoreply = 0 ";
                    break;
                case 6:
                    $sql .= " AND a.statut = 1 AND a.isNoreply = 1 ";
                    break;
                case 1:
                    $sql .= " AND a.statut = 2 ";
                    break;
                case 2:
                    $sql .= " AND a.statut = 0 ";
                    break;
                case 3:
                    $sql .= " AND a.statut = 1 ";
                    break;
                case 4:
                    $sql .= " AND a.statut = 2 ";
                    break;
            }
        }

        if ($employeWbccDemClo != '') {
            $sql .= " AND a.idAuteurDemandeCloture = '$employeWbccDemClo' ";
        }

        if ($idUtilisateur != 0) {
            $sql .= " AND u.idUtilisateur = '$idUtilisateur' ";
        }

        if ($categorie != '') {
            $sql .= " AND a.categorie = $categorie ";
        }

        if ($idOpportunityF != '') {
            $sql .= " AND a.idOpportunityF = $idOpportunityF ";
        }

        if ($depasse != 0) {
            $dateNow = date('Y-m-d H:i:s');
            if ($depasse == 1) {
                $sql .= " AND DATEDIFF(a.DateFin, '$dateNow') < 0 AND (a.statut = 1) ";
            } elseif ($depasse == 2) {
                $sql .= " AND DATEDIFF(a.DateDebut, '$dateNow') < 0 AND (a.statut = 0) ";
            }
        }

        // Gestion des dates pour creation, cloture, debut, fin, numeroTicket
        $dateFilters = [
            'DateCreation' => [$dateCreation, $dateCreationOne, $dateDebutCreation, $dateFinCreation],
            'DateCloture' => [$dateCloture, $dateClotureOne, $dateDebutCloture, $dateFinCloture],
            'DateDebut' => [$dateDebut, $dateDebutOne, $dateDebutDebut, $dateFinDebut],
            'DateFin' => [$dateFin, $dateFinOne, $dateDebutFin, $dateFinFin]
        ];

        foreach ($dateFilters as $field => $vals) {
            [$mode, $one, $startVal, $endVal] = $vals;
            if ($mode != '') {
                if ($mode == 0) {
                    $now = date('Y-m-d');
                    $sql .= " AND a.$field LIKE '%$now%' ";
                } elseif ($mode == 1 && $one != '') {
                    $sql .= " AND a.$field LIKE '%$one%' ";
                } elseif ($mode == 2 && $startVal != '' && $endVal != '') {
                    $sql .= " AND a.$field >= '$startVal' AND a.$field <= '$endVal' ";
                }
            }
        }

        if ($numeroTicket != '') {
            if ($numeroTicket == 1 && $numeroTicketOne != '') {
                $sql .= " AND a.numero = '$numeroTicketOne' ";
            } elseif ($numeroTicket == 2 && $numeroTicketDebut != '' && $numeroTicketFin != '') {
                $sql .= " AND a.numero >= '$numeroTicketDebut' AND a.numero <= '$numeroTicketFin' ";
            }
        }

        if ($sousAstreinte != '') {
            $dateDebutSA = '';
            $dateFinSA = '';
            if ($dateCreation != '') {
                if ($dateCreation == 0) {
                    $dateDebutSA = date('Y-m-d 00:00:00');
                    $dateFinSA = date('Y-m-d 23:59:59');
                } elseif ($dateCreation == 1 && $dateCreationOne != '') {
                    $dateDebutSA = "$dateCreationOne 00:00:00";
                    $dateFinSA = "$dateCreationOne 23:59:59";
                } elseif ($dateCreation == 2 && $dateDebutCreation != '' && $dateFinCreation != '') {
                    $dateDebutSA = $dateDebutCreation;
                    $dateFinSA = $dateFinCreation;
                }
            }

            $PSAEmploye = $this->findLineProgrammeEmploye($employeWbccColoture, $dateDebutSA, $dateFinSA);
            if (!empty($PSAEmploye)) {
                $sql .= " AND (";
                $cpt = 0;
                foreach ($PSAEmploye as $JSAEmploye) {
                    if ($cpt > 0) $sql .= " OR ";
                    $sql .= " ( a.DateCreation >= '$JSAEmploye->dateDebut' AND a.DateCreation <= '$JSAEmploye->dateFin' ) ";
                    $cpt++;
                }
                $sql .= " ) ";
            } else {
                $sql .= " AND a.idTicket < 0 ";
            }
        }

        if ($groupe != '') {
            if ($groupe == 'recept') {
                $sql .= " AND a.intitule LIKE 'E-mail reçu%' ";
            } elseif ($groupe == 'send') {
                $sql .= " AND a.intitule LIKE 'E-mail envoyé%' ";
            }
        }

        $sql .= " ORDER BY a.dateMAJ DESC ";
        if (!is_null($start) && $start !== '' && !is_null($lineNumber) && $lineNumber !== '') {
            $sql .= " LIMIT $start, $lineNumber ";
        }

        $this->db->query($sql);
        return $this->db->resultSet();
    }

    public function getListTicketNoreply($boiteMail = '', $categorie = '', $idUtilisateur = '', $dateDebut  = '', $dateFin  = '', $isNoreply = '', $idBoiteMail = '')
    {
        $sql = "SELECT a.*, 
                   z.idTicket as idParent, z.numero as numeroParent, 
                   u.idUtilisateur, u.login as utilisateurLogin, 
                   bm.idBoiteMail, bm.email as boiteMailEmail
            FROM $this->table_ticket a
            LEFT OUTER JOIN $this->table_ticket z ON a.idTicketF = z.idTicket

            -- relation Ticket ↔ Utilisateur (N-N)
            LEFT JOIN $this->table_ticket_utilisateur tu ON a.idTicket = tu.idTicketF
            LEFT JOIN $this->table_utilisateur u ON tu.idUtilisateurF = u.idUtilisateur

            -- relation Ticket ↔ Boite mail (0..1)
            LEFT JOIN $this->table_boite_mail bm ON a.idBoiteMailFk = bm.idBoiteMail
            WHERE 1 
                  AND (a.DateCreation >= '$dateDebut' AND a.DateCreation <= '$dateFin') 
                  AND a.intitule NOT LIKE 'E-mail envoyé à%' ";

        // Statut traité
        $sql .= " AND a.statut = 1 ";

        if (is_numeric($boiteMail) && $boiteMail != '') {
            $sql .= " AND bm.idBoiteMail = $boiteMail ";
        } elseif ($boiteMail != '') {
            $sql .= " AND bm.email = '$boiteMail' ";
        }

        // Gestion du noreply
        if ($isNoreply !== '') {
            $sql .= " AND a.isNoreply = $isNoreply ";
            if ($isNoreply == 0) {
                $sql .= " AND a.isAnswered = 0 ";
            }
        }

        // Filtre par utilisateur
        if ($idUtilisateur != '') {
            $sql .= " AND u.idUtilisateur = '$idUtilisateur' ";
        }

        // Filtre par boîte mail
        if ($idBoiteMail != '') {
            $sql .= " AND bm.idBoiteMail = '$idBoiteMail' ";
        }

        // Filtre par catégorie
        if ($categorie != '') {
            $sql .= " AND a.categorie = $categorie ";
        }

        $sql .= " ORDER BY a.dateMAJ DESC ";

        $this->db->query($sql);
        return $this->db->resultSet();
    }

    public function dashboardTicket($boiteMail = '', $categorie = '', $dateDebut  = '', $dateFin  = '', $isNoreply = '', $statut = '', $isAnswered = '', $employeId = '')
    {
        $sql = "SELECT a.*, z.idTicket as idParent, z.numero as numeroParent, l.idContact as idContactAffec, 
                    l.nomContact as nomAffect, l.prenomContact as prenomAffect, m.prenomContact as prenomAuteurDemandeCloture, m.nomContact as nomAuteurDemandeCloture
                FROM $this->table_ticket a
                LEFT OUTER JOIN $this->table_ticket z ON(a.idTicketF=z.idTicket)
                LEFT OUTER JOIN $this->table_contactUser l ON(a.idContactAffectF=l.idContact)
                LEFT OUTER JOIN $this->table_contactUser m ON(a.idAuteurDemandeCloture=m.idContact)
                LEFT JOIN $this->table_boite_mail bm ON a.idBoiteMailFk = bm.idBoiteMail
            WHERE 1 AND ( a.DateCreation >='$dateDebut' AND a.DateCreation <='$dateFin' )  ";


        if ($boiteMail) {
            if (is_numeric($boiteMail) && $boiteMail != '') {
                $sql .= " AND a.idBoiteMailFk = $boiteMail ";
            } elseif ($boiteMail != '') {
                $sql .= " AND bm.email = '$boiteMail' ";
            }
        } else {
            $boiteMail = $_SESSION['boiteMail1'];
            $sql .= " AND bm.email = '$boiteMail' ";
        }

        if ($isNoreply != '') {
            $sql .= " AND a.isNoreply=$isNoreply  AND ( a.DateDemandeCloture >='$dateDebut' AND a.DateDemandeCloture <='$dateFin' )   ";
            if ($isNoreply == 0) {
                $sql .= " AND a.isAnswered=0 ";
            }
        }

        if ($categorie != '') {
            $sql .= " AND a.categorie=$categorie ";
        }

        if ($statut != '') {
            $sql .= " AND a.statut=$statut ";
        }

        if ($isAnswered != '') {
            $sql .= " AND a.isAnswered=$isAnswered AND ( a.DateDemandeCloture >='$dateDebut' AND a.DateDemandeCloture <='$dateFin' )   ";
        }

        if ($employeId != '') {
            $sql .= " AND a.idAuteurDemandeCloture=$employeId ";
        }

        $sql .= " ORDER BY a.dateMAJ DESC ";

        /*if($employeId==3109 && $isNoreply==1){
            echo $sql; die();
        }*/

        //echo $sql; die();
        $this->db->query($sql);
        return $this->db->resultSet();
    }

    public function getListEmailsFiltre($boiteMail = '', $item = '', $entrantSortant = '', $nouveauSortant = '', $dateDeb = '', $dateFin = '', $idExpediteurInterne = '', $employeAstreinte = '')
    {
        $exclusEntrant = " SELECT b.idTicketEmailSvg  
            FROM $this->table_ticket_email_svg b 
            LEFT JOIN $this->table_boite_mail bm ON b.idBoiteEmailF = bm.idBoiteMail
            WHERE b.dateEmail >='$dateDeb' AND b.dateEmail <='$dateFin'
            AND (b.expediteur IN (SELECT c.senderEmailAdress FROM $this->table_ticket_contact_spamed c )
                OR b.objetEmail LIKE '%- Note Extranet%'
                OR b.expediteur LIKE '%@wbcc.fr%'
                ) 
        ";


        if ($boiteMail) {
            if (is_numeric($boiteMail) && $boiteMail != '') {
                $exclusEntrant .= " AND b.idBoiteEmailF = $boiteMail ";
            } elseif ($boiteMail != '') {
                $exclusEntrant .= " AND bm.email = '$boiteMail' ";
            }
        } else {
            $boiteMail = $_SESSION['boiteMail1'];
            $exclusEntrant .= " AND bm.email = '$boiteMail' ";
        }

        //echo $exclusEntrant; die();

        $sql = "SELECT a.*
                FROM $this->table_ticket_email_svg a
            LEFT JOIN $this->table_boite_mail bm ON a.idBoiteEmailF = bm.idBoiteMail
            WHERE 1 AND ( a.dateEmail >='$dateDeb' AND a.dateEmail <='$dateFin' )  ";

        if ($boiteMail) {
            if (is_numeric($boiteMail) && $boiteMail != '') {
                $sql .= " AND a.idBoiteEmailF = $boiteMail ";
            } elseif ($boiteMail != '') {
                $sql .= " AND bm.email = '$boiteMail' ";
            }
        } else {
            $boiteMail = $_SESSION['boiteMail1'];
            $sql .= " AND bm.email = '$boiteMail' ";
        }

        if ($entrantSortant != '') {
            $sql .= " AND a.entrantSortant=$entrantSortant  ";
            if ($entrantSortant == 1) {
                $sql .= " AND a.idTicketEmailSvg NOT IN ( $exclusEntrant ) ";
            } elseif ($entrantSortant == 2) {
                $sql .= " AND a.idExpediteurInterne <> '' AND NOT ISNULL(idExpediteurInterne) ";
            }
        }

        if ($nouveauSortant != '') {
            $sql .= " AND a.nouveauSortant=$nouveauSortant ";
        }

        if ($idExpediteurInterne != '') {
            $sql .= " AND a.idExpediteurInterne=$idExpediteurInterne ";
        }

        /*if($entrantSortant == 1){
            echo $sql; die();
        }*/

        //echo $sql; die();
        $this->db->query($sql);
        return $this->db->resultSet();
    }


    public function findLineProgrammeEmploye($idUtilisateur, $dateDebut = '', $dateFin = '')
    {
        $sql = "SELECT * FROM $this->table_ticket_programme
            WHERE employePrincipal = '$idUtilisateur' ";

        if ($dateDebut != '') {
            $sql .= " AND dateDebut >= '$dateDebut' ";
        }

        if ($dateFin != '') {
            $sql .= " AND dateDebut <= '$dateFin' ";
        }

        $sql .= " ORDER BY dateDebut ASC ";

        $this->db->query($sql);
        return $this->db->resultSet();
    }


    public function getEmployeTicket()
    {
        $sql = "SELECT * FROM $this->table_contactUser a
        JOIN $this->table_utilisateur b ON (a.idContact = b.idContactF)
        WHERE (role=1 OR role=2 OR role=8 OR isCommercial=1  OR isTeleOperateur = 1) 
        ORDER BY a.prenomContact, a.nomContact  ASC";
        $this->db->query($sql);
        //echo $sql; die();
        return $this->db->resultSet();
    }
}
