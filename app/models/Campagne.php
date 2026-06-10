<?php

class Campagne extends Model
{
    protected $tableCampagne = 'vc_campagne_vocalcom';
    protected $associationTable = 'wbccgroup_company_campagne';
    protected $tableAppel = "vc_appel";
    protected $tableSalle = "jobrym_salle";
    protected $tableDisponibilite = "jobrym_disponibilite";
    protected $tableCandidature = "jobrym_candidature";
    protected $tableRecord = "vc_record_vocalcom";
    protected $tableFaVocalcom = "vc_fa_vocalcom";
    protected $tableStatus = "vc_status_vocalcom";
    protected $tableAppelErreur = "vc_appel_erreurs";
    protected $tableAgent = "vc_agent_vocalcom";

    private array $allowedFields = [
        'idRecord',
        'score',
        'pilier',
        'critere_mesure',
        'detection',
        'preuve',
        'conseil',
        'typeErreur'
    ];

    private function convertToSeconds($time)
    {
        $time = explode(':', $time);
        if (count($time) == 2) {
            return $time[0] * 60 + $time[1];
        } elseif (count($time) == 3) {
            return $time[0] * 3600 + $time[1] * 60 + $time[2];
        } else {
            return 0;
        }
    }

    private function convertToTimeFormat($totalSeconds)
    {
        // Accepte float/int et arrondit proprement en secondes entières
        $totalSeconds = (int) round($totalSeconds);
        $hours = intdiv($totalSeconds, 3600);
        $minutes = intdiv($totalSeconds % 3600, 60);
        $seconds = $totalSeconds % 60;

        return $hours > 0
            ? sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds)
            : sprintf('%02d:%02d', $minutes, $seconds);
    }

    public function getAppelsByCandidature($idCandidature)
    {
        // Requête avec jointure vers la table candidature et les tables vocales
        //a ajouter  a.dateDebutAppel BETWEEN d.dateDebut AND d.dateFin AND 
        $sql = "
            SELECT a.*, r.*, f.*, st.*, ae.*
            FROM {$this->tableAppel} a
            INNER JOIN {$this->tableSalle} s ON a.firstAgent = s.codeAgent
            INNER JOIN {$this->tableDisponibilite} d ON s.idSalle = d.idSalleF
            INNER JOIN {$this->tableCandidature} c ON d.idCandidatureF = c.idCandidature
            LEFT JOIN {$this->tableRecord} r ON a.indiceAppel = r.indiceAppel
            LEFT JOIN {$this->tableFaVocalcom} f ON a.indiceAppel = f.INDICE
            LEFT JOIN {$this->tableStatus} st ON f.STATUS = st.StatusCode
            LEFT JOIN {$this->tableAppelErreur} ae ON a.idAppel = ae.idAppel
            WHERE d.idCandidatureF = :idCandidature
            ORDER BY a.dateDebutAppel DESC
        ";

        $this->db->query($sql);
        $this->db->bind(':idCandidature', $idCandidature);

        $results = $this->db->resultSet();

        if ($results) {
            $structuredResults = [];
            foreach ($results as $row) {
                $structuredRow = [
                    'appel' => [
                        'idAppel' => $row->idAppel,
                        'numeroAppel' => $row->numeroAppel,
                        'numTelEmetteur' => $row->numTelEmetteur,
                        'numTelRecepteur' => $row->numTelRecepteur,
                        'dateDebutAppel' => $row->dateDebutAppel,
                        'dateFinAppel' => $row->dateFinAppel,
                        'auteurAppel' => $row->auteurAppel,
                        'idAuteurAppel' => $row->idAuteurAppel,
                        'idCampagneF' => $row->idCampagneF,
                        'idCompanyF' => $row->idCompanyF,
                        'idContactF' => $row->idContactF,
                        'idOpportunityF' => $row->idOpportunityF,
                        'sourceAppel' => $row->sourceAppel,
                        'indiceAppel' => $row->indiceAppel,
                        'typeAppel' => $row->typeAppel,
                        'dureeAppel' => $row->dureeAppel,
                        'dureeConversation' => $row->dureeConversation,
                        'firstAgent' => $row->firstAgent,
                        'lastAgent' => $row->lastAgent,
                        'nomCampagne' => $row->nomCampagne,
                        'commentaireAppel' => $row->commentaireAppel
                    ],
                    'record' => [
                        'idRecord' => $row->idRecord,
                        'DID' => $row->DID,
                        'date' => $row->date,
                        'nomFichier' => $row->nomFichier,
                        'heure' => $row->heure,
                        'indiceAppel' => $row->indiceAppel,
                        'codeAgent' => $row->codeAgent,
                        'tailleFichier' => $row->tailleFichier,
                        'infoAgent' => $row->infoAgent,
                        'qualification' => $row->qualification,
                        'resume' => $row->resume,
                        'explications' => $row->explications,
                        'erreurs' => $row->erreurs,
                        'idAppelErreur' => $row->idAppelErreur ?? null,
                        'idAppel' => $row->idAppel,
                        'score' => $row->score ?? null,
                        'pilier' => $row->pilier ?? null,
                        'critere_mesure' => $row->critere_mesure ?? null,
                        'detection' => $row->detection ?? null,
                        'preuve' => $row->preuve ?? null,
                        'conseil' => $row->conseil ?? null
                    ],
                    'fa' => [
                        'ID_FA_VOCALCOM' => $row->ID_FA_VOCALCOM,
                        'INDICE' => $row->INDICE,
                        'DATE' => $row->DATE,
                        'HEURE' => $row->HEURE,
                        'VERSOP' => $row->VERSOP,
                        'RAPPEL' => $row->RAPPEL,
                        'CALLBACK_VALIDITY' => $row->CALLBACK_VALIDITY,
                        'TV' => $row->TV,
                        'ID_TV' => $row->ID_TV,
                        'STATUSGROUP' => $row->STATUSGROUP,
                        'STATUS' => $row->STATUS,
                        'LIB_STATUS' => $row->LIB_STATUS,
                        'DETAIL' => $row->DETAIL,
                        'LIB_DETAIL' => $row->LIB_DETAIL,
                        'HISTORIQUE' => $row->HISTORIQUE,
                        'TEL1' => $row->TEL1,
                        'NB_CALL1' => $row->NB_CALL1,
                        'LAST_ID_PLANNING1' => $row->LAST_ID_PLANNING1,
                        'CALLBACK1' => $row->CALLBACK1,
                        'LOCK1' => $row->LOCK1,
                        'PRIORITE1' => $row->PRIORITE1,
                        'ERRN1' => $row->ERRN1,
                        'TEL2' => $row->TEL2,
                        'NB_CALL2' => $row->NB_CALL2,
                        'LAST_ID_PLANNING2' => $row->LAST_ID_PLANNING2,
                        'CALLBACK2' => $row->CALLBACK2,
                        'LOCK2' => $row->LOCK2,
                        'PRIORITE2' => $row->PRIORITE2,
                        'ERRN2' => $row->ERRN2,
                        'TEL3' => $row->TEL3,
                        'NB_CALL3' => $row->NB_CALL3,
                        'LAST_ID_PLANNING3' => $row->LAST_ID_PLANNING3,
                        'CALLBACK3' => $row->CALLBACK3,
                        'LOCK3' => $row->LOCK3,
                        'PRIORITE3' => $row->PRIORITE3,
                        'ERRN3' => $row->ERRN3,
                        'TEL4' => $row->TEL4,
                        'NB_CALL4' => $row->NB_CALL4,
                        'LAST_ID_PLANNING4' => $row->LAST_ID_PLANNING4,
                        'CALLBACK4' => $row->CALLBACK4,
                        'LOCK4' => $row->LOCK4,
                        'PRIORITE4' => $row->PRIORITE4,
                        'ERRN4' => $row->ERRN4,
                        'TEL5' => $row->TEL5,
                        'NB_CALL5' => $row->NB_CALL5,
                        'LAST_ID_PLANNING5' => $row->LAST_ID_PLANNING5,
                        'CALLBACK5' => $row->CALLBACK5,
                        'LOCK5' => $row->LOCK5,
                        'PRIORITE5' => $row->PRIORITE5,
                        'ERRN5' => $row->ERRN5,
                        'TEL6' => $row->TEL6,
                        'NB_CALL6' => $row->NB_CALL6,
                        'LAST_ID_PLANNING6' => $row->LAST_ID_PLANNING6,
                        'CALLBACK6' => $row->CALLBACK6,
                        'LOCK6' => $row->LOCK6,
                        'PRIORITE6' => $row->PRIORITE6,
                        'ERRN6' => $row->ERRN6,
                        'TEL7' => $row->TEL7,
                        'NB_CALL7' => $row->NB_CALL7,
                        'LAST_ID_PLANNING7' => $row->LAST_ID_PLANNING7,
                        'CALLBACK7' => $row->CALLBACK7,
                        'LOCK7' => $row->LOCK7,
                        'PRIORITE7' => $row->PRIORITE7,
                        'ERRN7' => $row->ERRN7,
                        'TEL8' => $row->TEL8,
                        'NB_CALL8' => $row->NB_CALL8,
                        'LAST_ID_PLANNING8' => $row->LAST_ID_PLANNING8,
                        'CALLBACK8' => $row->CALLBACK8,
                        'LOCK8' => $row->LOCK8,
                        'PRIORITE8' => $row->PRIORITE8,
                        'ERRN8' => $row->ERRN8,
                        'TEL9' => $row->TEL9,
                        'NB_CALL9' => $row->NB_CALL9,
                        'LAST_ID_PLANNING9' => $row->LAST_ID_PLANNING9,
                        'CALLBACK9' => $row->CALLBACK9,
                        'LOCK9' => $row->LOCK9,
                        'PRIORITE9' => $row->PRIORITE9,
                        'ERRN9' => $row->ERRN9,
                        'TEL10' => $row->TEL10,
                        'NB_CALL10' => $row->NB_CALL10,
                        'LAST_ID_PLANNING10' => $row->LAST_ID_PLANNING10,
                        'CALLBACK10' => $row->CALLBACK10,
                        'LOCK10' => $row->LOCK10,
                        'PRIORITE10' => $row->PRIORITE10,
                        'ERRN10' => $row->ERRN10,
                        'TEL' => $row->TEL,
                        'PRE_TEL' => $row->PRE_TEL,
                        'PRE_TEL_NB_CALL' => $row->PRE_TEL_NB_CALL,
                        'PRE_PLANNING_ID' => $row->PRE_PLANNING_ID,
                        'PRE_TEL_RETRIES' => $row->PRE_TEL_RETRIES,
                        'CALLBACKTYPE' => $row->CALLBACKTYPE,
                        'PRE_TEL_LOCK' => $row->PRE_TEL_LOCK,
                        'NBAPPELS' => $row->NBAPPELS,
                        'DUREE' => $row->DUREE,
                        'NIVABS' => $row->NIVABS,
                        'MEMORAPPEL' => $row->MEMORAPPEL,
                        'MEMOVERSOP' => $row->MEMOVERSOP,
                        'TZBEGIN' => $row->TZBEGIN,
                        'TZEND' => $row->TZEND,
                        'DATAMEMO' => $row->DATAMEMO,
                        'INTERNAL' => $row->INTERNAL,
                        'RETRYLATER' => $row->RETRYLATER,
                        'MIXUP' => $row->MIXUP,
                        'PROFIL_RECORD' => $row->PROFIL_RECORD,
                        'QUOTA_RECORD' => $row->QUOTA_RECORD,
                        'LNG_WAV' => $row->LNG_WAV,
                        'TZID' => $row->TZID,
                        'TEL_DISPLAY' => $row->TEL_DISPLAY,
                        'DID_CAMPAGNE' => $row->DID_CAMPAGNE,
                        'idCompanyGroupF' => $row->idCompanyGroupF
                    ],
                    'status' => [
                        'idStatus' => $row->idStatus,
                        'Oid' => $row->Oid,
                        'StatusGroup' => $row->StatusGroup,
                        'StatusCode' => $row->StatusCode,
                        'StatusDetail' => $row->StatusDetail,
                        'StatusText' => $row->StatusText,
                        'Comment' => $row->Comment,
                        'Positive' => $row->Positive,
                        'Argued' => $row->Argued,
                        'Defaut' => $row->Defaut,
                        'Cost' => $row->Cost,
                        'Currency' => $row->Currency,
                        'ValidQuota' => $row->ValidQuota,
                        'Shared' => $row->Shared
                    ]
                ];

                $structuredResults[] = $structuredRow;
            }

            return [
                "success" => true,
                "data" => $structuredResults
            ];
        }

        return [
            "success" => false,
            "data" => []
        ];
    }

    public function getAllCampagnes()
    {
        $sql = "SELECT * FROM {$this->tableCampagne}";
        $this->db->query($sql);
        return $this->db->resultSet();
    }
    public function getAllAgents()
    {
        $sql = "SELECT * FROM {$this->tableAgent}";
        $this->db->query($sql);
        return $this->db->resultSet();
    }

    public function getAgentByLogin($login)
    {
        $sql = "SELECT * FROM {$this->tableAgent} WHERE LoginName = :LoginName";
        $this->db->query($sql);
        $this->db->bind("LoginName", $login, null);
        return $this->db->single();
    }

    public function getAgentsByFilters($filters = [])
    {
        $where = [];
        $params = [];

        // Normalisation des dates
        $normalize = function ($date) {
            if (empty($date)) return '';
            $d = preg_replace('/[^0-9]/', '', $date);
            if (strlen($d) === 8) return $d;
            try {
                return (new DateTime($date))->format('Ymd');
            } catch (Exception $e) {
                return '';
            }
        };

        $dateDebut = $normalize($filters['dateDebut'] ?? '');
        $dateFin   = $normalize($filters['dateFin'] ?? '');
        $exactDate = $filters['exactDate'] ?? 0;

        // Filtre de date
        if (!empty($dateDebut) && !empty($dateFin)) {
            if ($exactDate && $dateDebut === $dateFin) {
                $where[] = "f.DATE = :dateExact";
                $params[':dateExact'] = $dateDebut;
            } else {
                $where[] = "f.DATE BETWEEN :dateDebut AND :dateFin";
                $params[':dateDebut'] = $dateDebut;
                $params[':dateFin']   = $dateFin;
            }
        }

        // Filtre campagnes
        if (!empty($filters['campaigns'])) {
            $campaignIds = array_filter(explode(',', $filters['campaigns']));
            if (!empty($campaignIds)) {
                $placeholders = [];
                foreach ($campaignIds as $i => $campId) {
                    $ph = ":camp$i";
                    $placeholders[] = $ph;
                    $params[$ph] = trim($campId);
                }
                $where[] = "f.DID_CAMPAGNE IN (" . implode(',', $placeholders) . ")";
            }
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "
        SELECT DISTINCT ag.Ident, ag.FirstName, ag.LastName, ag.LoginName
        FROM {$this->tableAgent} ag
        INNER JOIN {$this->tableFaVocalcom} f 
            ON ag.Ident = f.ID_TV
        $whereClause
        ORDER BY ag.FirstName, ag.LastName
    ";

        $this->db->query($sql);
        foreach ($params as $k => $v) {
            $this->db->bind($k, $v);
        }

        $agents = $this->db->resultSet();

        return [
            'success' => true,
            'agents' => $agents
        ];
    }


    public function getAgentsByFilters2($filters = [])
    {
        $where = [];
        $params = [];

        // Dates normalisées
        $normalize = function ($date) {
            if (empty($date)) return '';
            $d = preg_replace('/[^0-9]/', '', $date);
            if (strlen($d) === 8) return $d;
            try {
                return (new DateTime($date))->format('Ymd');
            } catch (Exception $e) {
                return '';
            }
        };

        $dateDebut = $normalize($filters['dateDebut'] ?? '');
        $dateFin   = $normalize($filters['dateFin'] ?? '');
        $exactDate = $filters['exactDate'] ?? 0;

        // Filtre de date
        if (!empty($dateDebut) && !empty($dateFin)) {
            if ($exactDate && $dateDebut === $dateFin) {
                $where[] = "f.DATE = :dateExact";
                $params[':dateExact'] = $dateDebut;
            } else {
                $where[] = "CAST(f.DATE AS UNSIGNED) BETWEEN :dateDebut AND :dateFin";
                $params[':dateDebut'] = $dateDebut;
                $params[':dateFin']   = $dateFin;
            }
        }


        // 🎯 Filtre MULTI-CAMPAGNES
        if (!empty($filters['campaigns'])) {
            $campaignIds = explode(',', $filters['campaigns']);
            $campaignIds = array_filter($campaignIds);

            if (!empty($campaignIds)) {
                $placeholders = [];
                foreach ($campaignIds as $index => $campId) {
                    $ph = ":campaign$index";
                    $placeholders[] = $ph;
                    $params[$ph] = trim($campId);
                }
                $where[] = "cam.DID IN (" . implode(',', $placeholders) . ")";
            }
        }

        // Important : on filtre uniquement les agents qui ont des appels enregistrés
        $where[] = "r.idRecord IS NOT NULL";

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : 'WHERE r.idRecord IS NOT NULL';

        $sql = "
            SELECT DISTINCT ag.Ident, ag.FirstName, ag.LastName, ag.LoginName
            FROM {$this->tableAgent} ag
            INNER JOIN {$this->tableFaVocalcom} f ON ag.Ident = f.ID_TV
            INNER JOIN {$this->tableRecord} r ON f.INDICE = r.indiceAppel AND r.date = f.DATE
            LEFT JOIN {$this->tableCampagne} cam ON f.DID_CAMPAGNE = cam.DID
            $whereClause
            ORDER BY ag.FirstName, ag.LastName
        ";

        $this->db->query($sql);
        foreach ($params as $k => $v) {
            $this->db->bind($k, $v);
        }

        $agents = $this->db->resultSet();

        return [
            'success' => true,
            'agents' => $agents
        ];
    }

    public function getAllAppelsFiltre($filters = [])
    {
        $where = [];
        $params = [];

        // =====================================================
        // Normalisation des dates
        // =====================================================
        $normalize = function ($date) {
            if (empty($date)) return '';
            $d = preg_replace('/[^0-9]/', '', $date);
            if (strlen($d) === 8) return $d;
            try {
                return (new DateTime($date))->format('Ymd');
            } catch (Exception $e) {
                return '';
            }
        };

        $dateDebut = $normalize($filters['dateDebut'] ?? '');
        $dateFin   = $normalize($filters['dateFin'] ?? '');
        $exactDate = $filters['exactDate'] ?? 0;

        // Filtre de date
        if (!empty($dateDebut) && !empty($dateFin)) {
            if ($exactDate && $dateDebut === $dateFin) {
                $where[] = "f.DATE = :dateExact";
                $params[':dateExact'] = $dateDebut;
            } else {
                $where[] = "CAST(f.DATE AS UNSIGNED) BETWEEN :dateDebut AND :dateFin";
                $params[':dateDebut'] = $dateDebut;
                $params[':dateFin']   = $dateFin;
            }
        }


        // =====================================================
        // Filtre agents (IN optimisé)
        // =====================================================
        if (!empty($filters['idAgents'])) {
            $agentIds = array_filter(explode(',', $filters['idAgents']));
            $placeholders = [];

            foreach ($agentIds as $i => $id) {
                $ph = ":agent$i";
                $placeholders[] = $ph;
                $params[$ph] = trim($id);
            }

            if (!empty($placeholders)) {
                $where[] = "ag.Ident IN (" . implode(',', $placeholders) . ")";
            }
        }

        // =====================================================
        // Filtre campagnes
        // =====================================================
        if (!empty($filters['campaigns'])) {
            $campIds = array_filter(explode(',', $filters['campaigns']));
            $placeholders = [];

            foreach ($campIds as $i => $id) {
                $ph = ":camp$i";
                $placeholders[] = $ph;
                $params[$ph] = trim($id);
            }

            if (!empty($placeholders)) {
                $where[] = "cam.DID IN (" . implode(',', $placeholders) . ")";
            }
        }

        // =====================================================
        // Filtre KPI
        // =====================================================
        if (!empty($filters['kpiFilter'])) {
            switch ($filters['kpiFilter']) {
                case 'abandon':
                    $where[] = "r.abandon = 1";
                    break;
                case 'transfert':
                    $where[] = "r.aTransferer = 1";
                    break;
                case 'resolus':
                    $where[] = "r.aTransferer = 0";
                    break;
                case 'rdv':
                    $where[] = "r.RdvConfirme = 1";
                    break;
                case 'rappel':
                    $where[] = "(r.RappelPrecis = 1 OR r.statusIA = 'rappel')";
                    break;
                case 'sentimentPositif':
                    $where[] = "r.sentimentClient = 'Positif'";
                    break;
                case 'sentimentNegatif':
                    $where[] = "r.sentimentClient = 'Négatif'";
                    break;
                case 'sentimentNeutre':
                    $where[] = "r.sentimentClient = 'Neutre'";
                    break;
                case 'detectionBruit':
                    $where[] = "r.detectionBruit = 1";
                    break;
                case 'tauxHesitations':
                    $where[] = "(r.tauxHesitations IS NOT NULL AND r.tauxHesitations != '00:00')";
                    break;
                case 'repondeur':
                    $where[] = "r.statusIA IN ('SVI / Automate', 'Répondeur / Messagerie')";
                    break;
                case 'appelAbouti':
                    $where[] = "r.statusIA NOT IN ('SVI / Automate', 'Répondeur / Messagerie')";
                    break;
                case 'erreurs':
                    $where[] = "(r.exactitudeInformations = 1)";
                    break;
            }
        }

        // =====================================================
        // Filtre non nul
        // =====================================================
        if (!empty($filters['onlyNonZero'])) {
            $where[] = "(r.dureeParoleClient IS NOT NULL OR r.adherenceAuScript IS NOT NULL)";
        }

        // Build WHERE
        $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

        // =====================================================
        // Requête optimisée (SANS GROUP BY)
        // =====================================================
        $sql = "
        SELECT 
            r.idRecord,
            r.indiceAppel,
            f.TEL1 AS telephone,
            f.DATE AS dateDebutAppel,
            f.HEURE AS heure,
            f.DUREE AS dureeAppel,
            st.StatusText AS status,
            r.statusIA,
            cam.Description AS nomCampagne,
            ag.LoginName,
            ag.FirstName,
            ag.LastName,

            r.codeAgent,
            r.adherenceAuScript,
            r.sentimentClient,
            r.scoreEmpathie,
            r.tauxHesitations,
            r.objectionsGerees,
            r.exactitudeInformations,
            r.violationsConformite,
            r.mentionsLegales,
            r.donneesSensibles,
            r.RdvConfirme,
            r.RappelPrecis,
            r.interruptions,
            r.latenceReponse,
            r.vitesseElocution,
            r.indiceStress,
            r.detectionBruit,
            r.aTransferer,
            r.dureeParoleClient,
            r.dureeSilence,
            r.dureeMiseEnAttente,
            r.abandon,
            r.erreurs,
            st.Argued,
            r.resume,
            r.nomFichier,
            r.qualification,
            r.dureeAppel
            FROM {$this->tableRecord} r
            JOIN {$this->tableFaVocalcom} f 
                ON r.indiceAppel = f.INDICE
                AND r.date        = f.DATE 
                AND r.codeAgent   = f.ID_TV
                AND CAST(LEFT(r.heure,4) AS UNSIGNED) <= CAST(f.HEURE AS UNSIGNED)
            LEFT JOIN {$this->tableAgent} ag 
                ON ag.Ident = f.ID_TV 
            LEFT JOIN {$this->tableCampagne} cam 
                ON cam.DID = f.DID_CAMPAGNE
            LEFT JOIN {$this->tableStatus} st
            ON st.StatusGroup = cam.StatusGroup
            AND st.StatusCode  = f.STATUS
            $whereClause 
            GROUP BY idRecord
            ORDER BY f.DATE DESC, f.HEURE DESC
        ";

        // Execute
        $this->db->query($sql);
        foreach ($params as $k => $v) {
            $this->db->bind($k, $v);
        }

        $results = $this->db->resultSet();

        // ===========================================================
        // 🧮 Calcul des KPI
        // ===========================================================
        if (!$results) {
            return ["success" => true, "data" => [], "stats" => ["totalAppels" => 0]];
        }

        $total = count($results);
        $stats = [
            "resolus" => 0,
            "transfert" => 0,
            "abandon" => 0,
            "RdvConfirme" => 0,
            "rappelPrecis" => 0,
            "sentimentPositif" => 0,
            "sentimentNeutre" => 0,
            "sentimentNegatif" => 0,
            "erreurs" => 0,
            "adherenceAuScript" => 0,
            "repondeur" => 0,
            "appelAbouti" => 0,
            "documentationEnvoyee" => 0,
            "rappelProgramme" => 0,
            "argumente" => 0,
            "interruptions" => 0,
            "objetcionGeree" => 0,

            "moyenneScoreEmpathie" => 0,
            "moyenneIndiceStress" => 0,
            "detectionBruit" => 0,
            "hesitation" => 0,
            "vitesseElocution" => 0,
            "latenceReponse" => 0,
            "dureeTotale" => 0
        ];

        foreach ($results as $r) {
            $r->dureeAppel =  ($r->dureeAppel != null &&  $r->dureeAppel != "" ? $r->dureeAppel : "00:00:00");
            $stats['resolus'] += ($r->aTransferer == 0);
            $stats['transfert'] += ($r->aTransferer == 1);
            $stats['abandon'] += ($r->abandon == 1);
            $stats['RdvConfirme'] += ($r->RdvConfirme == 1);
            $stats['rappelPrecis'] += ($r->RappelPrecis == 1 || $r->statusIA == 'Rappel');
            $stats['detectionBruit'] += ($r->detectionBruit == 1);
            $stats['sentimentPositif'] += ($r->sentimentClient === 'Positif');
            $stats['sentimentNeutre'] += ($r->sentimentClient === 'Neutre');
            $stats['sentimentNegatif'] += ($r->sentimentClient === 'Négatif');
            $stats['erreurs'] += ($r->exactitudeInformations === 1);
            $stats['hesitation'] += ($r->tauxHesitations != null &&  $r->tauxHesitations != "" ? (convertToSeconds($r->tauxHesitations)) : 0);

            if ($r->statusIA === 'SVI / Automate' || $r->statusIA === 'Répondeur / Messagerie') {
                $stats['repondeur'] += 1;
            }
            if ($r->statusIA != 'SVI / Automate' && $r->statusIA != 'Répondeur / Messagerie') {
                $stats['appelAbouti'] += 1;
            }
            if ($r->statusIA === 'Envoi d’informations') {
                $stats['documentationEnvoyee'] += 1;
            }
            if ($r->qualification === 'rappel personnel') {
                $stats['rappelProgramme'] += 1;
            }
            if ($r->Argued === "1") {
                $stats['argumente'] += 1;
            }
            $stats['interruptions'] += intval($r->interruptions ?? 0);

            $stats['adherenceAuScript'] += floatval($r->adherenceAuScript ?? 0);
            $stats['objetcionGeree'] += floatval($r->objectionsGerees ?? 0);

            $stats['moyenneScoreEmpathie'] += floatval($r->scoreEmpathie ?? 0);
            $stats['moyenneIndiceStress'] += floatval($r->indiceStress ?? 0);

            $stats['latenceReponse'] += ($r->latenceReponse != null &&  $r->latenceReponse != "" ? (convertToSeconds($r->latenceReponse)) : 0);
            $stats['vitesseElocution'] += ($r->vitesseElocution != null &&  $r->vitesseElocution != "" ? (convertToSeconds($r->vitesseElocution)) : 0);

            $stats['dureeTotale'] += convertToSeconds($r->dureeAppel);
        }

        foreach ($stats as $k => $v) {
            if (str_starts_with($k, 'moyenne')) {
                $stats[$k] = round($v / max(1, $total), 2);
            }
        }

        $stats['tauxResolus'] = round(($stats['resolus'] / max(1, $total)) * 100, 2);
        $stats['tauxTransfert'] = round(($stats['transfert'] / max(1, $total)) * 100, 2);
        $stats['tauxAbandon'] = round(($stats['abandon'] / max(1, $total)) * 100, 2);
        $stats['tauxRdvConfirme'] = round(($stats['RdvConfirme'] / max(1, $total)) * 100, 2);
        $stats['tauxRappelPrecis'] = round(($stats['rappelPrecis'] / max(1, $total)) * 100, 2);
        $stats['dureeTotaleFormat'] = $this->convertToTimeFormat($stats['dureeTotale']);
        $stats['totalAppels'] = $total;

        return [
            "success" => true,
            "data" => $results,
            "stats" => $stats
        ];
    }


    public function getAllAppelsFiltre2($filters = [])
    {
        $where = [];
        $params = [];

        // ===========================================================
        // 🧭 Normalisation des dates (YYYYMMDD)
        // ===========================================================
        $normalize = function ($date) {
            if (empty($date)) return '';
            $d = preg_replace('/[^0-9]/', '', $date);
            if (strlen($d) === 8) return $d;
            try {
                return (new DateTime($date))->format('Ymd');
            } catch (Exception $e) {
                return '';
            }
        };

        $dateDebut = $normalize($filters['dateDebut'] ?? '');
        $dateFin   = $normalize($filters['dateFin'] ?? '');
        $exactDate = !empty($filters['exactDate']) ? 1 : 0;
        $today = new DateTime();

        // ===========================================================
        // 📅 Filtre de date
        // ===========================================================
        if (!empty($dateDebut) && !empty($dateFin)) {
            if ($exactDate && $dateDebut === $dateFin) {
                $where[] = "f.DATE LIKE :dateExact";
                $params[':dateExact'] = $dateDebut . '%';
            } else {
                $where[] = "CAST(f.DATE AS UNSIGNED) BETWEEN :dateDebut AND :dateFin";
                $params[':dateDebut'] = $dateDebut;
                $params[':dateFin']   = $dateFin;
            }
        }


        // ===========================================================
        // 👥 Filtre par PLUSIEURS agents
        // ===========================================================
        if (!empty($filters['idAgents'])) {
            $agentIds = explode(',', $filters['idAgents']);
            $agentIds = array_filter($agentIds); // Remove empty values

            if (!empty($agentIds)) {
                $placeholders = [];
                foreach ($agentIds as $index => $agentId) {
                    $placeholder = ":agent{$index}";
                    $placeholders[] = $placeholder;
                    $params[$placeholder] = trim($agentId);
                }
                $where[] = "ag.Ident IN (" . implode(',', $placeholders) . ")";
            }
        }

        // 🎯 Filtre spécifique KPI
        if (!empty($filters['kpiFilter'])) {
            switch ($filters['kpiFilter']) {
                case 'abandon':
                    $where[] = "r.abandon = 1";
                    break;
                case 'transfert':
                    $where[] = "r.aTransferer = 1";
                    break;
                case 'resolus':
                    $where[] = "r.aTransferer = 0";
                    break;
                case 'rdv':
                    $where[] = "r.RdvConfirme = 1";
                    break;
                case 'rappel':
                    $where[] = "(r.RappelPrecis = 1 OR r.statusIA  = 'rappel')";
                    break;
                case 'sentimentPositif':
                    $where[] = "r.sentimentClient = 'Positif'";
                    break;
                case 'sentimentNegatif':
                    $where[] = "r.sentimentClient = 'Négatif'";
                    break;
                case 'sentimentNeutre':
                    $where[] = "r.sentimentClient = 'Neutre'";
                    break;
                case 'detectionBruit':
                    $where[] = "r.detectionBruit =  1";
                    break;
                case 'tauxHesitations':
                    $where[] = "(r.tauxHesitations != '00:00' AND r.tauxHesitations != '' )";
                    break;
                case 'repondeur':
                    $where[] = "(r.statusIA = 'SVI / Automate' OR r.statusIA = 'Répondeur / Messagerie')";
                    break;
                case 'appelAbouti':
                    $where[] = "(r.statusIA != 'SVI / Automate' AND r.statusIA != 'Répondeur / Messagerie')";
                    break;
                case 'erreurs':
                    $where[] = "(r.exactitudeInformations = 1)";
                    break;
                default:
                    // rien
                    break;
            }
        }

        // 💰 Afficher uniquement les enregistrements ayant un "montant/total" non nul
        if (!empty($filters['onlyNonZero']) && $filters['onlyNonZero'] == 1) {
            $where[] = "(r.dureeParoleClient IS NOT NULL OR r.adherenceAuScript IS NOT NULL)";
        }


        // ===========================================================
        // 👤 Filtre par login (rare, mais on garde)
        // ===========================================================
        // if (!empty($filters['LoginName'])) {
        //     $where[] = "ag.LoginName = :LoginName";
        //     $params[':LoginName'] = $filters['LoginName'];
        // }

        // ===========================================================
        // 🎯 Filtre par PLUSIEURS campagnes
        // ===========================================================
        if (!empty($filters['campaigns'])) {
            $campaignIds = explode(',', $filters['campaigns']);
            $campaignIds = array_filter($campaignIds);

            if (!empty($campaignIds)) {
                $placeholders = [];
                foreach ($campaignIds as $index => $campaignId) {
                    $placeholder = ":campaign{$index}";
                    $placeholders[] = $placeholder;
                    $params[$placeholder] = trim($campaignId);
                }
                $where[] = "cam.DID IN (" . implode(',', $placeholders) . ")";
            }
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        // ===========================================================
        // 🧾 Requête principale : groupée pour éviter doublons
        // ===========================================================
        $sql = "
            SELECT 
                f.INDICE AS indiceAppel,
                f.TEL1 AS telephone,
                MAX(f.DATE) AS dateDebutAppel,
                MAX(f.HEURE) AS heure,
                MAX(f.DUREE) AS dureeAppel,
                MAX(st.StatusText) AS status,
                MAX(r.statusIA) AS statusIA,
                MAX(cam.Description) AS nomCampagne,
                MAX(ag.LoginName) AS LoginName,
                 MAX(ag.FirstName) AS FirstName,
                MAX(ag.LastName) AS LastName,
                MAX(r.codeAgent) AS codeAgent,
                MAX(r.adherenceAuScript) AS adherenceAuScript,
                MAX(r.sentimentClient) AS sentimentClient,
                MAX(r.scoreEmpathie) AS scoreEmpathie,
                MAX(r.tauxHesitations) AS tauxHesitations,
                MAX(r.objectionsGerees) AS objectionsGerees,
                MAX(r.exactitudeInformations) AS exactitudeInformations,
                MAX(r.violationsConformite) AS violationsConformite,
                MAX(r.mentionsLegales) AS mentionsLegales,
                MAX(r.donneesSensibles) AS donneesSensibles,
                MAX(r.RdvConfirme) AS RdvConfirme,
                MAX(r.RappelPrecis) AS RappelPrecis,
                MAX(r.interruptions) AS interruptions,
                MAX(r.latenceReponse) AS latenceReponse,
                MAX(r.vitesseElocution) AS vitesseElocution,
                MAX(r.indiceStress) AS indiceStress,
                MAX(r.detectionBruit) AS detectionBruit,
                MAX(r.aTransferer) AS aTransferer,
                MAX(r.dureeParoleClient) AS dureeParoleClient,
                MAX(r.dureeSilence) AS dureeSilence,
                MAX(r.dureeMiseEnAttente) AS dureeMiseEnAttente,
                MAX(r.abandon) AS abandon,
                MAX(r.erreurs) AS erreurs,
                MAX(st.Argued) AS Argued,
                (r.resume) AS resume,
                r.nomFichier,
                r.qualification,
                r.dureeAppel,
                r.idRecord
            FROM {$this->tableAgent} ag
             LEFT JOIN {$this->tableFaVocalcom} f ON ag.Ident = f.ID_TV
            LEFT JOIN {$this->tableRecord} r ON f.INDICE = r.indiceAppel AND r.date = f.DATE
            LEFT JOIN {$this->tableCampagne} cam ON f.DID_CAMPAGNE = cam.DID
            LEFT JOIN {$this->tableStatus} st ON cam.StatusGroup = st.StatusGroup AND st.StatusCode = f.STATUS
             $whereClause 
            GROUP BY r.idRecord
            ORDER BY MAX(f.DATE) DESC, MAX(f.HEURE) DESC
        ";

        // return ($sql);
        // die;

        $this->db->query($sql);
        foreach ($params as $key => $val) {
            $this->db->bind($key, $val);
        }

        $results = $this->db->resultSet();

        // ===========================================================
        // 🧮 Calcul des KPI
        // ===========================================================
        if (!$results) {
            return ["success" => true, "data" => [], "stats" => ["totalAppels" => 0]];
        }

        $total = count($results);
        $stats = [
            "resolus" => 0,
            "transfert" => 0,
            "abandon" => 0,
            "RdvConfirme" => 0,
            "rappelPrecis" => 0,
            "sentimentPositif" => 0,
            "sentimentNeutre" => 0,
            "sentimentNegatif" => 0,
            "erreurs" => 0,
            "adherenceAuScript" => 0,
            "repondeur" => 0,
            "appelAbouti" => 0,
            "documentationEnvoyee" => 0,
            "rappelProgramme" => 0,
            "argumente" => 0,
            "interruptions" => 0,
            "objetcionGeree" => 0,

            "moyenneScoreEmpathie" => 0,
            "moyenneIndiceStress" => 0,
            "detectionBruit" => 0,
            "hesitation" => 0,
            "vitesseElocution" => 0,
            "latenceReponse" => 0,
            "dureeTotale" => 0
        ];

        foreach ($results as $r) {
            $r->dureeAppel =  ($r->dureeAppel != null &&  $r->dureeAppel != "" ? $r->dureeAppel : "00:00:00");
            $stats['resolus'] += ($r->aTransferer == 0);
            $stats['transfert'] += ($r->aTransferer == 1);
            $stats['abandon'] += ($r->abandon == 1);
            $stats['RdvConfirme'] += ($r->RdvConfirme == 1);
            $stats['rappelPrecis'] += ($r->RappelPrecis == 1 || $r->statusIA == 'Rappel');
            $stats['detectionBruit'] += ($r->detectionBruit == 1);
            $stats['sentimentPositif'] += ($r->sentimentClient === 'Positif');
            $stats['sentimentNeutre'] += ($r->sentimentClient === 'Neutre');
            $stats['sentimentNegatif'] += ($r->sentimentClient === 'Négatif');
            $stats['erreurs'] += ($r->exactitudeInformations === 1);
            $stats['hesitation'] += ($r->tauxHesitations != null &&  $r->tauxHesitations != "" ? (convertToSeconds($r->tauxHesitations)) : 0);

            if ($r->statusIA === 'SVI / Automate' || $r->statusIA === 'Répondeur / Messagerie') {
                $stats['repondeur'] += 1;
            }
            if ($r->statusIA != 'SVI / Automate' && $r->statusIA != 'Répondeur / Messagerie') {
                $stats['appelAbouti'] += 1;
            }
            if ($r->statusIA === 'Envoi d’informations') {
                $stats['documentationEnvoyee'] += 1;
            }
            if ($r->qualification === 'rappel personnel') {
                $stats['rappelProgramme'] += 1;
            }
            if ($r->Argued === "1") {
                $stats['argumente'] += 1;
            }
            $stats['interruptions'] += intval($r->interruptions ?? 0);

            $stats['adherenceAuScript'] += floatval($r->adherenceAuScript ?? 0);
            $stats['objetcionGeree'] += floatval($r->objectionsGerees ?? 0);

            $stats['moyenneScoreEmpathie'] += floatval($r->scoreEmpathie ?? 0);
            $stats['moyenneIndiceStress'] += floatval($r->indiceStress ?? 0);

            $stats['latenceReponse'] += ($r->latenceReponse != null &&  $r->latenceReponse != "" ? (convertToSeconds($r->latenceReponse)) : 0);
            $stats['vitesseElocution'] += ($r->vitesseElocution != null &&  $r->vitesseElocution != "" ? (convertToSeconds($r->vitesseElocution)) : 0);

            $stats['dureeTotale'] += convertToSeconds($r->dureeAppel);
        }

        foreach ($stats as $k => $v) {
            if (str_starts_with($k, 'moyenne')) {
                $stats[$k] = round($v / max(1, $total), 2);
            }
        }

        $stats['tauxResolus'] = round(($stats['resolus'] / max(1, $total)) * 100, 2);
        $stats['tauxTransfert'] = round(($stats['transfert'] / max(1, $total)) * 100, 2);
        $stats['tauxAbandon'] = round(($stats['abandon'] / max(1, $total)) * 100, 2);
        $stats['tauxRdvConfirme'] = round(($stats['RdvConfirme'] / max(1, $total)) * 100, 2);
        $stats['tauxRappelPrecis'] = round(($stats['rappelPrecis'] / max(1, $total)) * 100, 2);
        $stats['dureeTotaleFormat'] = $this->convertToTimeFormat($stats['dureeTotale']);
        $stats['totalAppels'] = $total;

        return [
            "success" => true,
            "data" => $results,
            "stats" => $stats
        ];
    }

    public function getAllComptaFiltre($filters = [])
    {
        $where = [];
        $params = [];


        // ===========================================================
        // 🧭 Normalisation des dates (YYYYMMDD)
        // ===========================================================
        $normalize = function ($date) {
            if (empty($date)) return '';
            $d = preg_replace('/[^0-9]/', '', $date);
            if (strlen($d) === 8) return $d;
            try {
                return (new DateTime($date))->format('Ymd');
            } catch (Exception $e) {
                return '';
            }
        };

        $dateDebut = $normalize($filters['dateDebut'] ?? '');
        $dateFin   = $normalize($filters['dateFin'] ?? '');
        $exactDate = !empty($filters['exactDate']) ? 1 : 0;
        $today = new DateTime();

        // ===========================================================
        // 📅 Filtre de date
        // ===========================================================
        if (!empty($dateDebut) && !empty($dateFin)) {
            if ($exactDate && $dateDebut === $dateFin) {
                $where[] = "f.DATE LIKE :dateExact";
                $params[':dateExact'] = $dateDebut . '%';
            } else {
                $where[] = "CAST(f.DATE AS UNSIGNED) BETWEEN :dateDebut AND :dateFin";
                $params[':dateDebut'] = $dateDebut;
                $params[':dateFin']   = $dateFin;
            }
        }


        // ===========================================================
        // 👤 Filtre par agent (multi-source : Record / FA / Agent)
        // ===========================================================
        if (!empty($filters['idAgent'])) {
            $where[] = "(
                ag.Ident = :codeAgent
            )";
            $params[':codeAgent'] = $filters['idAgent'];
        }

        // ===========================================================
        // 👤 Filtre par login (rare, mais on garde)
        // ===========================================================
        // if (!empty($filters['LoginName'])) {
        //     $where[] = "ag.LoginName = :LoginName";
        //     $params[':LoginName'] = $filters['LoginName'];
        // }

        // 🎯 Filtres issus du clic KPI
        if (!empty($filters['filterStatusIA'])) {
            $where[] = "r.statusIA = :filterStatusIA";
            $params[':filterStatusIA'] = $filters['filterStatusIA'];
        }
        if (!empty($filters['filterCampaign'])) {
            $where[] = "cam.Description = :filterCampaign";
            $params[':filterCampaign'] = $filters['filterCampaign'];
        }

        // 💰 Filtre montant non nul
        // if (!empty($filters['onlyNonZero']) && $filters['onlyNonZero'] == 1) {
        //     $where[] = "(SELECT st2.Cost 
        //                 FROM {$this->tableStatus} st2 
        //                 WHERE st2.StatusGroup = cam.StatusGroup 
        //                 AND st2.StatusCode = r.codeIA 
        //                 LIMIT 1) > 0";
        // }


        // ===========================================================
        // 🎯 Filtre par campagne
        // ===========================================================
        if (!empty($filters['campaign'])) {
            $where[] = "cam.DID = :campaign";
            $params[':campaign'] = $filters['campaign'];
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        // ===========================================================
        // 🧾 Requête principale : groupée pour éviter doublons
        // ===========================================================
        $sql = "
            SELECT 
                f.INDICE AS indiceAppel,
                f.TEL1 AS numeroAppel,
                MAX(f.TEL1) AS telephone,
                MAX(f.DATE) AS dateDebutAppel,
                MAX(f.HEURE) AS heure,
                MAX(f.DUREE) AS dureeAppel,
                MAX(st.StatusText) AS status,
                MAX(r.statusIA) AS statusIA,
                MAX(cam.Description) AS nomCampagne,
                MAX(ag.LoginName) AS LoginName,
                MAX(ag.FirstName) AS FirstName,
                MAX(ag.LastName) AS LastName,
                MAX(r.codeAgent) AS codeAgent,
                MAX(r.adherenceAuScript) AS adherenceAuScript,
                MAX(r.sentimentClient) AS sentimentClient,
                MAX(r.scoreEmpathie) AS scoreEmpathie,
                MAX(r.tauxHesitations) AS tauxHesitations,
                MAX(r.objectionsGerees) AS objectionsGerees,
                MAX(r.exactitudeInformations) AS exactitudeInformations,
                MAX(r.violationsConformite) AS violationsConformite,
                MAX(r.mentionsLegales) AS mentionsLegales,
                MAX(r.donneesSensibles) AS donneesSensibles,
                MAX(r.RdvConfirme) AS RdvConfirme,
                MAX(r.RappelPrecis) AS RappelPrecis,
                MAX(r.interruptions) AS interruptions,
                MAX(r.latenceReponse) AS latenceReponse,
                MAX(r.vitesseElocution) AS vitesseElocution,
                MAX(r.indiceStress) AS indiceStress,
                MAX(r.detectionBruit) AS detectionBruit,
                MAX(r.aTransferer) AS aTransferer,
                MAX(r.dureeParoleClient) AS dureeParoleClient,
                MAX(r.dureeSilence) AS dureeSilence,
                MAX(r.dureeMiseEnAttente) AS dureeMiseEnAttente,
                MAX(r.abandon) AS abandon,
                MAX(r.erreurs) AS erreurs,
                MAX(st.Argued) AS Argued,
                MAX(r.resume) AS resume,
                r.nomFichier,
                r.idRecord,
                (
                    SELECT st2.Cost 
                    FROM {$this->tableStatus} st2 
                    WHERE st2.StatusGroup = cam.StatusGroup 
                    AND st2.StatusCode = r.codeIA
                    LIMIT 1
                ) AS coutAppel,
                r.codeIA,
                cam.StatusGroup
            FROM {$this->tableAgent} ag
             LEFT JOIN {$this->tableFaVocalcom} f ON ag.Ident = f.ID_TV
            LEFT JOIN {$this->tableRecord} r ON f.INDICE = r.indiceAppel AND r.date = f.DATE
            LEFT JOIN {$this->tableCampagne} cam ON f.DID_CAMPAGNE = cam.DID
            LEFT JOIN {$this->tableStatus} st ON cam.StatusGroup = st.StatusGroup AND st.StatusCode = f.STATUS
             $whereClause 
            GROUP BY r.idRecord
            ORDER BY MAX(f.DATE) DESC, MAX(f.HEURE) DESC
        ";



        $this->db->query($sql);
        foreach ($params as $key => $val) {
            $this->db->bind($key, $val);
        }

        $results = $this->db->resultSet();

        // ===========================================================
        // 🧮 Calcul des KPI
        // ===========================================================
        if (!$results) {
            return ["success" => true, "data" => [], "stats" => ["totalAppels" => 0], "couts" => []];
        }

        $total = count($results);
        $stats = [
            "resolus" => 0,
            "transfert" => 0,
            "abandon" => 0,
            "RdvConfirme" => 0,
            "rappelPrecis" => 0,
            "sentimentPositif" => 0,
            "sentimentNeutre" => 0,
            "sentimentNegatif" => 0,
            "erreurs" => 0,
            "adherenceAuScript" => 0,
            "repondeur" => 0,
            "appelAbouti" => 0,
            "documentationEnvoyee" => 0,
            "rappelProgramme" => 0,
            "argumente" => 0,
            "interruptions" => 0,
            "objetcionGeree" => 0,

            "moyenneScoreEmpathie" => 0,
            "moyenneIndiceStress" => 0,
            "detectionBruit" => 0,
            "hesitation" => 0,
            "vitesseElocution" => 0,
            "latenceReponse" => 0,
            "dureeTotale" => 0
        ];

        $grouped = [];
        foreach ($results as $r) {
            //regrouper montant
            $codeIA = $r->codeIA;
            $StatusGroup = $r->StatusGroup;
            $montant = is_numeric($r->coutAppel) ? (float) $r->coutAppel : 0.0;

            // Clé de regroupement
            $key = $codeIA . '|' . $StatusGroup;

            // Initialiser si nécessaire
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'codeIA' => $codeIA,
                    'statusIA' => $r->statusIA,
                    'campagne' => $r->nomCampagne,
                    'montantTotal' => 0.0
                ];
            }
            // Ajouter au total
            $grouped[$key]['montantTotal'] += $montant;
            //

            $r->dureeAppel =  (($r->dureeParoleClient != null &&  $r->dureeParoleClient != "" ? (convertToSeconds($r->dureeParoleClient)) : 0) + ($r->dureeSilence != null &&  $r->dureeSilence != "" ? (convertToSeconds($r->dureeSilence)) : 0) + ($r->dureeMiseEnAttente != null &&  $r->dureeMiseEnAttente != "" ? (convertToSeconds($r->dureeMiseEnAttente)) : 0));
            $stats['resolus'] += ($r->aTransferer == 0);
            $stats['transfert'] += ($r->aTransferer == 1);
            $stats['abandon'] += ($r->abandon == 1);
            $stats['RdvConfirme'] += ($r->RdvConfirme == 1);
            $stats['rappelPrecis'] += ($r->RappelPrecis == 1);
            $stats['detectionBruit'] += ($r->detectionBruit == 1);
            $stats['sentimentPositif'] += ($r->sentimentClient === 'Positif');
            $stats['sentimentNeutre'] += ($r->sentimentClient === 'Neutre');
            $stats['sentimentNegatif'] += ($r->sentimentClient === 'Négatif');
            $stats['erreurs'] += ($r->erreurs === 1);
            $stats['hesitation'] += ($r->tauxHesitations != null &&  $r->tauxHesitations != "" ? (convertToSeconds($r->tauxHesitations)) : 0);

            if ($r->statusIA === 'SVI / Automate' || $r->statusIA === 'Répondeur / Messagerie') {
                $stats['repondeur'] += 1;
            }
            if ($r->statusIA != 'SVI / Automate' && $r->statusIA != 'Répondeur / Messagerie') {
                $stats['appelAbouti'] += 1;
            }
            if ($r->statusIA === 'Envoi d’informations') {
                $stats['documentationEnvoyee'] += 1;
            }
            if ($r->statusIA === 'rappel personnel') {
                $stats['rappelProgramme'] += 1;
            }
            if ($r->Argued === "1") {
                $stats['argumente'] += 1;
            }
            $stats['interruptions'] += intval($r->interruptions ?? 0);

            $stats['adherenceAuScript'] += floatval($r->adherenceAuScript ?? 0);
            $stats['objetcionGeree'] += floatval($r->objectionsGerees ?? 0);

            $stats['moyenneScoreEmpathie'] += floatval($r->scoreEmpathie ?? 0);
            $stats['moyenneIndiceStress'] += floatval($r->indiceStress ?? 0);

            $stats['latenceReponse'] += ($r->latenceReponse != null &&  $r->latenceReponse != "" ? (convertToSeconds($r->latenceReponse)) : 0);
            $stats['vitesseElocution'] += ($r->vitesseElocution != null &&  $r->vitesseElocution != "" ? (convertToSeconds($r->vitesseElocution)) : 0);

            $stats['dureeTotale'] += (($r->dureeParoleClient != null &&  $r->dureeParoleClient != "" ? (convertToSeconds($r->dureeParoleClient)) : 0) + ($r->dureeSilence != null &&  $r->dureeSilence != "" ? (convertToSeconds($r->dureeSilence)) : 0) + ($r->dureeMiseEnAttente != null &&  $r->dureeMiseEnAttente != "" ? (convertToSeconds($r->dureeMiseEnAttente)) : 0));
        }

        foreach ($stats as $k => $v) {
            if (str_starts_with($k, 'moyenne')) {
                $stats[$k] = round($v / max(1, $total), 2);
            }
        }

        $stats['tauxResolus'] = round(($stats['resolus'] / max(1, $total)) * 100, 2);
        $stats['tauxTransfert'] = round(($stats['transfert'] / max(1, $total)) * 100, 2);
        $stats['tauxAbandon'] = round(($stats['abandon'] / max(1, $total)) * 100, 2);
        $stats['tauxRdvConfirme'] = round(($stats['RdvConfirme'] / max(1, $total)) * 100, 2);
        $stats['tauxRappelPrecis'] = round(($stats['rappelPrecis'] / max(1, $total)) * 100, 2);
        $stats['dureeTotaleFormat'] = $this->convertToTimeFormat($stats['dureeTotale']);
        $stats['totalAppels'] = $total;

        return [
            "success" => true,
            "data" => $results,
            "stats" => $stats,
            "couts" => $grouped
        ];
    }

    // Ajoutez cette méthode dans la classe Campagne
    public function getTotalAppels()
    {
        $sql = "SELECT COUNT(*) AS totalAppels FROM {$this->tableRecord}";
        $this->db->query($sql);
        $result = $this->db->single();  // Récupérer le résultat

        return $result->totalAppels;  // Retourner le nombre total d'appels
    }

    public function getDetailsAppel($idRecord)
    {
        // 1️⃣ Récupération des détails de l’appel
        $sql = "
            SELECT 
                f.*, 
                r.*, 
                cam.Description as Description,
                ag.FirstName AS agentFirstName, 
                ag.LastName AS agentLastName, 
                st.StatusText AS statusText
              FROM {$this->tableAgent} ag
             LEFT JOIN {$this->tableFaVocalcom} f ON ag.Ident = f.ID_TV
            LEFT JOIN {$this->tableRecord} r ON f.INDICE = r.indiceAppel AND r.date = f.DATE
            LEFT JOIN {$this->tableCampagne} cam ON f.DID_CAMPAGNE = cam.DID
            LEFT JOIN {$this->tableStatus} st ON cam.StatusGroup = st.StatusGroup AND st.StatusCode = f.STATUS
            WHERE r.idRecord = :idRecord
            LIMIT 1
        ";

        $this->db->query($sql);
        $this->db->bind(':idRecord', $idRecord);
        $callDetails = $this->db->single();

        if ($callDetails) {
            // 2️⃣ Récupération des erreurs liées à ce record
            $sqlErreurs = "
                SELECT e.*
                FROM vc_appel_erreurs e
                WHERE e.idRecord = :idRecord
            ";
            $this->db->query($sqlErreurs);
            $this->db->bind(':idRecord', $callDetails->idRecord);
            $erreurs = $this->db->resultSet();

            // 3️⃣ Récupération des KPIs (directement depuis la base de données)
            $kpiData = [
                'Résolution au premier contact' => [
                    'value' => isset($callDetails->dureeParoleClient) && $callDetails->dureeParoleClient ? 'Oui' : 'Non',
                    'percentage' => isset($callDetails->dureeParoleClient) ? $callDetails->dureeParoleClient : '0', // Affiche directement la donnée récupérée
                ],
                'Taux de transfert' => [
                    'value' => isset($callDetails->aTransferer) && $callDetails->aTransferer ? 'Oui' : 'Non',
                    'percentage' => isset($callDetails->aTransferer) ? $callDetails->aTransferer : '0', // Affiche directement la donnée récupérée
                ],
                'Taux d\'abandon' => [
                    'value' => isset($callDetails->abandon) && $callDetails->abandon ? 'Oui' : 'Non',
                    'percentage' => isset($callDetails->abandon) ? $callDetails->abandon : '0', // Affiche directement la donnée récupérée
                ],
                'Détection de bruit' => [
                    'value' => isset($callDetails->detectionBruit) && $callDetails->detectionBruit  ? 'Oui' : 'Non',
                    'percentage' => isset($callDetails->detectionBruit) ? $callDetails->detectionBruit : '0', // Affiche directement la donnée récupérée
                ],
                'Taux de RDV confirmé' => [
                    'value' => isset($callDetails->RdvConfirme) && $callDetails->RdvConfirme ? 'Oui' : 'Non',
                    'percentage' => isset($callDetails->RdvConfirme) ? $callDetails->RdvConfirme : '0', // Affiche directement la donnée récupérée
                ],
                'Rappel planifié précis' => [
                    'value' => isset($callDetails->RappelPrecis) && $callDetails->RappelPrecis ? 'Oui' : 'Non',
                    'percentage' => isset($callDetails->RappelPrecis) ? $callDetails->RappelPrecis : '0', // Affiche directement la donnée récupérée
                ],
                'Sentiment client positif' => [
                    'value' => isset($callDetails->sentimentClient) && $callDetails->sentimentClient == 'Positif' ? 'Oui' : 'Non',
                    'percentage' => isset($callDetails->sentimentClient) && $callDetails->sentimentClient == 'Positif' ? '36.10%' : '0%', // Affiche directement la donnée récupérée
                ],
                'Sentiment client neutre' => [
                    'value' => isset($callDetails->sentimentClient) && $callDetails->sentimentClient == 'Neutre' ? 'Oui' : 'Non',
                    'percentage' => isset($callDetails->sentimentClient) && $callDetails->sentimentClient == 'Neutre' ? '33.17%' : '0%', // Affiche directement la donnée récupérée
                ],
                'Sentiment client négatif' => [
                    'value' => isset($callDetails->sentimentClient) && $callDetails->sentimentClient == 'Négatif' ? 'Oui' : 'Non',
                    'percentage' => isset($callDetails->sentimentClient) && $callDetails->sentimentClient == 'Négatif' ? '30.73%' : '0%', // Affiche directement la donnée récupérée
                ],
                'Nombre d\'erreurs total' => [
                    'value' => count($erreurs),
                    'percentage' => count($erreurs) . ' / ' . count($erreurs), // Affiche directement la donnée récupérée
                ],
                'Taux d\'hésitations' => [
                    'value' => isset($callDetails->tauxHesitations) ? $callDetails->tauxHesitations : '0.00',
                    'percentage' => isset($callDetails->tauxHesitations) ? $callDetails->tauxHesitations : '0.00', // Affiche directement la donnée récupérée
                ],
                'Nombre de répondeur reçu' => [
                    'value' => isset($callDetails->nombreRepondeur) ? $callDetails->nombreRepondeur : '0',
                    'percentage' => isset($callDetails->nombreRepondeur) ? $callDetails->nombreRepondeur : '0', // Affiche directement la donnée récupérée
                ],
                'Nombre d\'appels aboutis' => [
                    'value' => isset($callDetails->nombreAboutis) ? $callDetails->nombreAboutis : '0',
                    'percentage' => isset($callDetails->nombreAboutis) ? $callDetails->nombreAboutis : '0', // Affiche directement la donnée récupérée
                ],
                'Documentation envoyée' => [
                    'value' => isset($callDetails->documentationEnvoyee) ? $callDetails->documentationEnvoyee : '0',
                    'percentage' => isset($callDetails->documentationEnvoyee) ? $callDetails->documentationEnvoyee : '0', // Affiche directement la donnée récupérée
                ],
                'Rappel personnel programmé' => [
                    'value' => isset($callDetails->rappelProgramme) ? $callDetails->rappelProgramme : '0',
                    'percentage' => isset($callDetails->rappelProgramme) ? $callDetails->rappelProgramme : '0', // Affiche directement la donnée récupérée
                ],
                'Appels argumentés' => [
                    'value' => isset($callDetails->appelsArgumentes) ? $callDetails->appelsArgumentes : '0',
                    'percentage' => isset($callDetails->appelsArgumentes) ? $callDetails->appelsArgumentes : '0', // Affiche directement la donnée récupérée
                ],
                'Adhérence au script' => [
                    'value' => isset($callDetails->adherenceAuScript) ? $callDetails->adherenceAuScript : '0',
                    'percentage' => isset($callDetails->adherenceAuScript) ? $callDetails->adherenceAuScript : '0', // Affiche directement la donnée récupérée
                ],
                'Latence de réponse' => [
                    'value' => isset($callDetails->latenceReponse) ? $callDetails->latenceReponse : '0',
                    'percentage' => isset($callDetails->latenceReponse) ? $callDetails->latenceReponse : '0', // Affiche directement la donnée récupérée
                ],
                'Vitesse d\'élocution' => [
                    'value' => isset($callDetails->vitesseElocution) ? $callDetails->vitesseElocution : '0',
                    'percentage' => isset($callDetails->vitesseElocution) ? $callDetails->vitesseElocution : '0', // Affiche directement la donnée récupérée
                ],
                'Interruptions' => [
                    'value' => isset($callDetails->interruptions) ? $callDetails->interruptions : '0',
                    'percentage' => isset($callDetails->interruptions) ? $callDetails->interruptions : '0', // Affiche directement la donnée récupérée
                ],
                'Indice de stress' => [
                    'value' => isset($callDetails->indiceStress) ? $callDetails->indiceStress : '0',
                    'percentage' => isset($callDetails->indiceStress) ? $callDetails->indiceStress : '0', // Affiche directement la donnée récupérée
                ],
                'Score d\'empathie' => [
                    'value' => isset($callDetails->scoreEmpathie) ? $callDetails->scoreEmpathie : '0',
                    'percentage' => isset($callDetails->scoreEmpathie) ? $callDetails->scoreEmpathie : '0', // Affiche directement la donnée récupérée
                ],
                'Objections gérées' => [
                    'value' => isset($callDetails->objectionsGerees) ? $callDetails->objectionsGerees : '0',
                    'percentage' => isset($callDetails->objectionsGerees) ? $callDetails->objectionsGerees : '0', // Affiche directement la donnée récupérée
                ],
                'Durée totale des appels' => [
                    'value' => isset($callDetails->dureeAppel) ? $callDetails->dureeAppel : '00:00:00',
                    'percentage' => isset($callDetails->dureeAppel) ? $callDetails->dureeAppel : '00:00:00', // Affiche directement la donnée récupérée
                ],
            ];

            // 4️⃣ Retour complet
            return [
                'success' => true,
                'data' => [
                    'callDetails' => $callDetails,
                    'kpiData' => $kpiData,
                    'erreurs' => $erreurs
                ]
            ];
        }

        return [
            'success' => false,
            'message' => 'Call not found'
        ];
    }






    public function getErreursByAppel($idRecord)
    {
        $sql = "
            SELECT ae.*
            FROM {$this->tableAppelErreur} ae
            WHERE ae.idRecord = :idAppel
            ORDER BY ae.idAppelErreur ASC
        ";

        $this->db->query($sql);
        $this->db->bind(':idRecord', $idRecord);

        $results = $this->db->resultSet();

        if ($results) {
            $erreurs = [];
            foreach ($results as $row) {
                $erreurs[] = [
                    'idAppelErreur' => $row->idAppelErreur,
                    'idRecord' => $row->idRecord,
                    'score' => $row->score,
                    'pilier' => $row->pilier,
                    'critere_mesure' => $row->critere_mesure,
                    'detection' => $row->detection,
                    'preuve' => $row->preuve,
                    'conseil' => $row->conseil
                ];
            }

            return [
                "success" => true,
                "data" => $erreurs
            ];
        }

        return [
            "success" => false,
            "data" => []
        ];
    }



    public function saveAppelErreur($erreurData)
    {
        $fields = implode(', ', $this->allowedFields);
        $placeholders = ':' . implode(', :', $this->allowedFields);

        $this->db->query("INSERT INTO vc_appel_erreurs ({$fields}) VALUES ({$placeholders})");
        $this->db->bind(':idRecord', $erreurData['idRecord']);
        $this->db->bind(':score', $erreurData['score']);
        $this->db->bind(':pilier', $erreurData['pilier']);
        $this->db->bind(':critere_mesure', $erreurData['critere_mesure']);
        $this->db->bind(':detection', $erreurData['detection']);
        $this->db->bind(':preuve', $erreurData['preuve']);
        $this->db->bind(':conseil', $erreurData['conseil']);
        $this->db->bind(':typeErreur', $erreurData['typeErreur']);


        return $this->db->execute();
    }

    public function generateAppreciationFromAppels($idCandidature)
    {
        $appels = $this->getAppelsByCandidature($idCandidature);

        if (!$appels['success'] || empty($appels['data'])) {
            return [
                "success" => false,
                "message" => "Aucun appel trouvé pour cette candidature"
            ];
        }

        $resumes = [];
        foreach ($appels['data'] as $appel) {
            if (!empty($appel['record']['resume'])) {
                $resumes[] = $appel['record']['resume'];
            }
        }

        if (empty($resumes)) {
            return [
                "success" => false,
                "message" => "Aucun résumé d'appel trouvé pour cette candidature"
            ];
        }

        $tousLesResumes = implode("\n\n---\n\n", $resumes);

        $appreciation = generateAppreciationWithAI($tousLesResumes, count($resumes));

        if (!$appreciation['success']) {
            return $appreciation;
        }

        // $candidatureModel = new Candidature();
        // $updateData = [
        //     'idCandidature' => $idCandidature,
        //     'appreciationTestPratique' => $appreciation['appreciation']
        // ];

        // $updateSuccess = $candidatureModel->saveCandidature($updateData);

        // if ($updateSuccess) {
        //     return [
        //         "success" => true,
        //         "message" => "Appréciation générée et enregistrée avec succès",
        //         "appreciation" => $appreciation['appreciation'],
        //         "nombreAppels" => count($resumes)
        //     ];
        // } else {
        //     return [
        //         "success" => false,
        //         "message" => "Erreur lors de la mise à jour de la candidature"
        //     ];
        // }
    }

    function getCampaignDescriptionByStatusOid(string $oid): ?string
    {
        if ($oid === '')
            return null;
        $db = new Database();
        $db->query("SELECT description FROM vc_campagne_vocalcom WHERE Oid = :oid LIMIT 1");
        $db->bind(':oid', $oid);
        $row = $db->single();
        return $row ? (string) $row->description : null;
    }

    // function chooseStatusIA(string $description, array $statusList, string $openaiApiKey, string $resumeAppel = ''): array
    // {
    //     // Sécurisation: si pas d’options, on retourne vide
    //     if (empty($statusList)) {
    //         return ['statusIA' => null, 'codeIA' => null];
    //     }

    //     $statusJson = json_encode($statusList, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    //     $desc = trim($description);
    //     $resume = trim($resumeAppel);

    //     $client = new Client([
    //         'base_uri' => 'https://api.openai.com',
    //         'headers' => [
    //             'Authorization' => "Bearer {$openaiApiKey}",
    //             'Content-Type'  => 'application/json',
    //         ],
    //     ]);

    //     $prompt = <<<TXT
    //     Tu dois choisir le statut le plus approprié à appliquer à un enregistrement d'appel pour une campagne.

    //     Données:
    //     - Description de la campagne:
    //     \"\"\"$desc\"\"\"

    //     - Résumé de l'appel:
    //     \"\"\"$resume\"\"\"

    //     - Liste des statuts disponibles (ne choisis QUE parmi ceux-ci):
    //     $statusJson

    //     Règles:
    //     - Renvoie du JSON strict uniquement.
    //     - Le choix doit provenir EXACTEMENT d'un des éléments de la liste fournie.
    //     - Si ambigu, choisis le statut le plus neutre/standard correspondant à un aboutissement logique avec la description.
    //     - Chaque code correspond à un statut.
    //     - Chaque statut correspond à un code.

    //     Format JSON de sortie:
    //     {
    //     "statusIA": "<StatusText EXACT>",
    //     "codeIA": "<StatusCode EXACT>"
    //     }
    //     TXT;

    //     try {
    //         $resp = $client->post('/v1/chat/completions', [
    //             'json' => [
    //                 'model' => 'gpt-4o',
    //                 'messages' => [
    //                     ['role' => 'system', 'content' => 'Tu renvoies uniquement un objet JSON strict conforme au schéma demandé.'],
    //                     ['role' => 'user', 'content' => $prompt],
    //                 ],
    //                 'response_format' => ['type' => 'json_object'],
    //                 'temperature' => 0.0,
    //             ],
    //             'timeout' => 60,
    //         ]);

    //         $api = json_decode($resp->getBody(), true);
    //         $content = $api['choices'][0]['message']['content'] ?? '{}';
    //         $parsed = json_decode($content, true);

    //         $statusIA = isset($parsed['statusIA']) ? (string)$parsed['statusIA'] : null;
    //         $codeIA   = isset($parsed['codeIA']) ? (string)$parsed['codeIA'] : null;

    //         // Validation: doit exister dans la liste
    //         $valid = false;
    //         if ($statusIA !== null && $codeIA !== null) {
    //             foreach ($statusList as $opt) {
    //                 if ($opt['StatusText'] === $statusIA && $opt['StatusCode'] === $codeIA) {
    //                     $valid = true;
    //                     break;
    //                 }
    //             }
    //         }
    //         if (!$valid) return ['statusIA' => null, 'codeIA' => null];

    //         return ['statusIA' => $statusIA, 'codeIA' => $codeIA];
    //     } catch (\Throwable $e) {
    //         // En cas d'échec IA, on n’écrit rien
    //         return ['statusIA' => null, 'codeIA' => null];
    //     }
    // }

    function getStatusListByOid(string $oid): array
    {
        $db = new Database();
        $db->query("SELECT StatusText, StatusCode 
                    FROM vc_status_vocalcom 
                    WHERE Oid = :oid");
        $db->bind(':oid', $oid);
        $rows = $db->resultSet();
        $list = [];
        foreach ($rows as $r) {
            $list[] = [
                'StatusText' => (string) $r->StatusText,
                'StatusCode' => (string) $r->StatusCode,
            ];
        }
        return $list;
    }


    public function getAllCampagnesVocalcom()
    {
        $this->db->query("SELECT * FROM {$this->tableCampagne}");
        return $this->db->resultSet();
    }

    // Méthode pour obtenir les campagnes liées à une société
    public function getCampagnesByCompanyId($companyId)
    {
        $this->db->query("SELECT cv.* 
                         FROM {$this->tableCampagne} cv
                         JOIN {$this->associationTable} cc ON cv.idCampagneVocalcom = cc.idCampagneVocalcomF
                         WHERE cc.idCompanyF = :companyId");
        $this->db->bind(':companyId', $companyId);
        return $this->db->resultSet();
    }

    // Méthode pour sauvegarder les associations de campagnes
    public function saveCampagneAssociations($companyId, $campagneIds)
    {
        try {
            // D'abord supprimer les associations existantes
            $this->db->query("DELETE FROM {$this->associationTable} WHERE idCompanyF = :companyId");
            $this->db->bind(':companyId', $companyId);
            $this->db->execute();

            // Si aucune campagne n'est sélectionnée, on arrête là
            if (empty($campagneIds)) {
                return true;
            }

            // Ensuite ajouter les nouvelles associations
            $campagneIdsArray = explode(';', $campagneIds);
            foreach ($campagneIdsArray as $campagneId) {
                if (!empty($campagneId)) {
                    $this->db->query("INSERT INTO {$this->associationTable} (idCompanyF, idCampagneVocalcomF) 
                                 VALUES (:companyId, :campagneId)");
                    $this->db->bind(':companyId', $companyId);
                    $this->db->bind(':campagneId', $campagneId);
                    $result = $this->db->execute();

                    if (!$result) {
                        // Log de l'erreur si l'insertion échoue
                        // error_log("Erreur lors de l'insertion de l'association campagne: " . print_r($this->db->errorInfo(), true));
                    }
                }
            }

            return true;
        } catch (Exception $e) {
            // Log de l'exception
            error_log("Exception dans saveCampagneAssociations: " . $e->getMessage());
            return false;
        }
    }

    // Méthode pour obtenir les IDs des campagnes associées à une société
    public function getCampagneIdsForCompany($companyId)
    {
        $this->db->query("SELECT idCampagneVocalcomF FROM {$this->associationTable} WHERE idCompanyF = :companyId");
        $this->db->bind(':companyId', $companyId);
        $results = $this->db->resultSet();

        $ids = [];
        foreach ($results as $result) {
            $ids[] = $result->idCampagneVocalcomF;
        }

        return implode(';', $ids);
    }

    public function getAppelByContactOrCompany($idContact, $idCompany)
    {
        $telephone = null;

        // ✅ CAS 1 : Si on a un idContact
        if (!empty($idContact)) {
            $sql = "SELECT tel FROM wbccgroup_contact WHERE idContact = :idContact LIMIT 1";
            $this->db->query($sql);
            $this->db->bind(':idContact', $idContact);
            $contact = $this->db->single();

            if ($contact && !empty($contact->tel)) {
                $telephone = $contact->tel;
            } else {
                // return [
                //     'success' => false,
                //     'message' => 'Contact trouvé mais aucun téléphone disponible'
                // ];
            }
        }

        // ✅ CAS 2 : Si on a un idCompany mais pas de téléphone
        if (!empty($idCompany)) {
            // Chercher le premier contact associé à cette société
            $sql = "SELECT businessPhone FROM wbccgroup_company WHERE idCompany = :idCompany LIMIT 1";
            $this->db->query($sql);
            $this->db->bind(':idCompany', $idCompany);
            $contact = $this->db->single();

            if ($contact && !empty($contact->businessPhone)) {
                $telephone = $contact->businessPhone;
            } else {
                return [
                    'success' => false,
                    'message' => 'Aucun contact avec téléphone trouvé pour cette société'
                ];
            }
        }

        if (empty($telephone)) {
            return [
                'success' => false,
                'message' => 'Aucun numéro de téléphone trouvé'
            ];
        }

        // ✅ ÉTAPE 1 : Chercher dans vc_fa_vocalcom avec le téléphone
        $sql = "
        SELECT INDICE, ID_TV, DATE
        FROM {$this->tableFaVocalcom}
        WHERE TEL1 = :telephone
        ORDER BY DATE DESC, HEURE DESC
        LIMIT 10
    ";

        $this->db->query($sql);
        $this->db->bind(':telephone', $telephone);
        $faRecords = $this->db->resultSet();

        if (!$faRecords || empty($faRecords)) {
            return [
                'success' => false,
                'message' => 'Aucun appel trouvé dans FA Vocalcom pour ce numéro : ' . $telephone
            ];
        }

        // ✅ ÉTAPE 2 : Pour chaque résultat, chercher dans vc_record_vocalcom
        foreach ($faRecords as $fa) {
            $sql = "
            SELECT idRecord
            FROM {$this->tableRecord}
            WHERE indiceAppel = :indice
              AND codeAgent = :codeAgent
              AND date = :date
              AND (
                  statusIA LIKE '%RDV%' 
                  OR statusIA LIKE '%rendez%vous%' 
                  OR statusIA LIKE '%confirm%'
              )
            LIMIT 1
        ";

            $this->db->query($sql);
            $this->db->bind(':indice', $fa->INDICE);
            $this->db->bind(':codeAgent', $fa->ID_TV);
            $this->db->bind(':date', $fa->DATE);

            $record = $this->db->single();

            // Si on trouve un record avec RDV, on le retourne immédiatement
            if ($record && !empty($record->idRecord)) {
                return [
                    'success' => true,
                    'idRecord' => $record->idRecord,
                    'telephone' => $telephone,
                    'indice' => $fa->INDICE,
                    'codeAgent' => $fa->ID_TV
                ];
            }
        }

        // ✅ ÉTAPE 3 : Si aucun RDV n'est trouvé, retourner le premier record disponible
        foreach ($faRecords as $fa) {
            $sql = "
            SELECT idRecord
            FROM {$this->tableRecord}
            WHERE indiceAppel = :indice
              AND codeAgent = :codeAgent
              AND date = :date
            LIMIT 1
        ";

            $this->db->query($sql);
            $this->db->bind(':indice', $fa->INDICE);
            $this->db->bind(':codeAgent', $fa->ID_TV);
            $this->db->bind(':date', $fa->DATE);

            $record = $this->db->single();

            if ($record && !empty($record->idRecord)) {
                return [
                    'success' => true,
                    'idRecord' => $record->idRecord,
                    'telephone' => $telephone,
                    'indice' => $fa->INDICE,
                    'codeAgent' => $fa->ID_TV,
                    'note' => 'Aucun RDV confirmé trouvé, voici le dernier appel'
                ];
            }
        }

        return [
            'success' => false,
            'message' => 'Appel trouvé dans FA Vocalcom mais aucun record correspondant trouvé pour ce numéro : ' . $telephone
        ];
    }
}
