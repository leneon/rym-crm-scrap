<?php
class Questionnaire extends Model
{
    protected $tableQuestionnaire = "wbccgroup_questionnaire";
    protected $tableQuestion = "wbccgroup_question";
    protected $tableReponse = "wbccgroup_question_reponse";
    protected $tableSociete = "gestion_societe_rym";
    protected $tableTestQuizz = "wbccgroup_test_quizz";
    protected $tableUtilisateur = "wbcc_utilisateur";
    /**
     * Récupérer seulement la liste des questionnaires (sans questions)
     */
    public function getAll($orderBy = '')
    {
        try {
            $sql = "SELECT * FROM {$this->tableQuestionnaire} , {$this->tableSociete} WHERE idCompanyF = idSociete";

            if (!empty($orderBy)) {
                $sql .= " ORDER BY {$orderBy}";
            } else {
                $sql .= " ORDER BY libelle ASC";
            }

            $this->db->query($sql);
            return $this->db->resultSet() ?: [];
        } catch (Exception $e) {
            error_log("❌ Erreur getAll : " . $e->getMessage());
            return [];
        }
    }

    public function getQuestions($idQuestionnaire, $isRevisionOrTest = false)
    {
        try {
            $sql = "SELECT * FROM {$this->tableQuestion} WHERE idQuestionnaireF = $idQuestionnaire";
            $this->db->query($sql);
            $questions = $this->db->resultSet();
            $results = [];
            foreach ($questions as $key => $value) {
                $reponses = $this->getReponses($value->idQuestion);
                $value->reponses = $isRevisionOrTest ? shuffle($reponses) : $reponses;
                $results[] = $value;
            }
            return $results;
        } catch (Exception $e) {
            error_log("❌ Erreur getAll : " . $e->getMessage());
            return [];
        }
    }

    public function getReponses($idQuestion, $orderBy = '')
    {
        try {
            $sql = "SELECT * FROM {$this->tableReponse} WHERE idQuestionF = $idQuestion";
            $this->db->query($sql);
            return $this->db->resultSet();
        } catch (Exception $e) {
            error_log("❌ Erreur getAll : " . $e->getMessage());
            return [];
        }
    }

    public function findQuestionnaire($id)
    {
        return findItemByColumn($this->tableQuestionnaire, "idQuestionnaire", $id);
    }

    public function saveQuestionnaire($questionnaire, $questions = [])
    {
        // Extract($immeuble);
        $isUpdate = !empty($questionnaire['idQuestionnaire']);
        $questionnaire['editDate'] = date('Y-m-d H:i:s');
        $questionnaireResult = false;
        if ($isUpdate) {
            $columns = array_keys($questionnaire);
            $fields = implode(", ", $columns);
            $updateFields = implode(", ", array_map(fn($col) => "$col = :$col", $columns));

            $sql = "UPDATE $this->tableQuestionnaire SET $updateFields WHERE idQuestionnaire =  :idQuestionnaire";
            $this->db->query($sql);
            // Boucle pour binder chaque valeur automatiquement
            foreach ($questionnaire as $key => $value) {
                $this->db->bind(":$key", $value);
            }
            if ($this->db->execute()) {
                $questionnaireResult = findItemByColumn($this->tableQuestionnaire, "idQuestionnaire", $questionnaire['idQuestionnaire']);
            } else {
                return "Erreur lors de la modification";
            }
        } else {
            unset($questionnaire['idQuestionnaire']);
            $questionnaire['createDate'] = date('Y-m-d H:i:s');
            $questionnaire['numeroQuestionnaire'] = "QUES" . date('dmYHis') . rand(0, 9999);
            $questionnaireResult = addOnTable($this->db, $this->tableQuestionnaire, $questionnaire, "numeroQuestionnaire");
        }

        //SAVE QUESTION 1 REPONSES
        if ($questionnaireResult && !empty($questions)) {
            //QUESTION TO DELETE
            $ids = [];
            $allQuestions = $this->getQuestions($questionnaireResult->idQuestionnaire);
            // Parcours des questions
            foreach ($questions as $index => $question) {
                $ques = [
                    'libelleQuestion' => $question['question'],
                    'typeReponse' => "choix_multiples",
                    "idQuestionnaireF" => $questionnaireResult->idQuestionnaire,
                    "createDate" => date('Y-m-d H:i:s'),
                    'numeroQuestion' => "QUES" . date('dmYHis') . rand(0, 9999) . $index,
                    "auteur" => $questionnaire['auteur'],
                    "idAuteur" => $questionnaire['idAuteur']
                ];
                if (!empty($question['id'])) {
                    $idQuestion = $question['id'];
                    unset($question['id']);
                    $ids[] = $idQuestion;
                    //UPDATE QUESTION
                    updateOnTable($this->db, $this->tableQuestion, $ques, "idQuestion", $idQuestion);

                    //REPONSES TO DELETE
                    $reponses = $this->getReponses($idQuestion);
                    //ADD REPONSES
                    foreach ($question['reponses'] as $rIndex => $reponse) {
                        $resp = [
                            'texte' => $reponse['text'],
                            'points' => $reponse['correct'],
                            "commentaire" => $reponse['commentaire'],
                            "idQuestionF" => $idQuestion,
                            'createDate' => date('Y-m-d H:i:s'),
                            'numeroReponse' => "REP" . date('dmYHis') . $rIndex . rand(0, 9999),
                            "auteur" => $questionnaire['auteur'],
                            "idAuteur" => $questionnaire['idAuteur'],
                        ];
                        $reponseAdded = addOnTable($this->db, $this->tableReponse, $resp, "numeroReponse");
                    }
                    //DELETE REPONSES
                    foreach ($reponses as $key => $value) {
                        $sql = "DELETE FROM {$this->tableReponse} WHERE idReponse = " . $value->idReponse;
                        $this->db->query($sql);
                        $this->db->execute();
                    }
                } else {
                    $questionAdded = addOnTable($this->db, $this->tableQuestion, $ques, "numeroQuestion");

                    if ($questionAdded && !empty($question['reponses'])) {
                        foreach ($question['reponses'] as $rIndex => $reponse) {
                            $resp = [
                                'texte' => $reponse['text'],
                                'points' => $reponse['correct'],
                                "commentaire" => $reponse['commentaire'],
                                "idQuestionF" => $questionAdded->idQuestion,
                                'createDate' => date('Y-m-d H:i:s'),
                                'numeroReponse' => "REP" . date('dmYHis') . $rIndex . rand(0, 9999),
                                "auteur" => $questionnaire['auteur'],
                                "idAuteur" => $questionnaire['idAuteur'],
                            ];
                            $reponseAdded = addOnTable($this->db, $this->tableReponse, $resp, "numeroReponse");
                        }
                    }
                }
            }
            //DELETE QUESTION
            foreach ($allQuestions as $key => $value) {
                if (!in_array($value->idQuestion, $ids)) {
                    $sql = "DELETE FROM {$this->tableQuestion} WHERE idQuestion = " . $value->idQuestion;
                    $this->db->query($sql);
                    $this->db->execute();
                }
            }
        }
        return $questionnaireResult;
    }

    public function getQuestionnaireBySociete($idCompanyF)
    {
        try {
            $sql = "SELECT * FROM {$this->tableQuestionnaire} WHERE idCompanyF = :idCompanyF ORDER BY idQuestionnaire DESC LIMIT 1";
            $this->db->query($sql);
            $this->db->bind(':idCompanyF', $idCompanyF);
            return $this->db->single();
        } catch (Exception $e) {
            error_log("❌ Erreur getAll : " . $e->getMessage());
            return null;
        }
    }

    /**
     * Récupère un questionnaire complet avec ses questions et réponses
     */
    public function getQuestionnaireWithQuestionsAndAnswers($idQuestionnaire)
    {
        try {
            $questionnaire = $this->findQuestionnaire($idQuestionnaire);
            if (!$questionnaire) {
                return null;
            }
            $questions = $this->getQuestions($idQuestionnaire, true);

            shuffle($questions);

            foreach ($questions as $question) {
                $sql = "SELECT * FROM {$this->tableReponse} WHERE idQuestionF = :idQuestion ORDER BY idReponse ASC";
                $this->db->query($sql);
                $this->db->bind(':idQuestion', $question->idQuestion);
                $reponses2 = $this->db->resultSet();
                // Vérification et mélange des réponses si disponibles
                if (!empty($reponses2)) {
                    shuffle($reponses2);
                    $question->reponses = $reponses2;
                } else {
                    $question->reponses = [];
                }
            }

            $questionnaire->questions = $questions;
            return $questionnaire;
        } catch (Exception $e) {
            error_log("❌ Erreur getQuestionnaireWithQuestionsAndAnswers : " . $e->getMessage());
            return null;
        }
    }

    /**
     * Récupère le dernier questionnaire d'une société avec ses questions et réponses
     */

    public function getLastQuestionnaireBySocieteWithDetails($idCompanyF, $idUtilisateur = null, $type = "")
    {
        try {
            $questionnaire = $this->getQuestionnaireBySociete($idCompanyF);
            if (!$questionnaire) {
                return null;
            }
            $ques = $this->getQuestionnaireWithQuestionsAndAnswers($questionnaire->idQuestionnaire);
            $reponsesFinales = $ques->questions;
            if (!empty($idUtilisateur)) {
                $reponsesFinales = [];
                $idTestQuizz = $this->getOrCreateTestQuizz($questionnaire->idQuestionnaire, $idUtilisateur, $idCompanyF, $type);
                //GET REPONSES FOR QUIZZ STARTING
                $sqlReponses = "SELECT 
                                rq.*
                            FROM wbccgroup_reponse_question rq
                            WHERE rq.idTestQuizz = :idTestQuizz AND reponsesUtilisateur != '[]'
                            ORDER BY rq.id ASC";

                $this->db->query($sqlReponses);
                $this->db->bind(':idTestQuizz', $idTestQuizz);
                $reponses = $this->db->resultSet() ?: [];
                if (sizeof($reponses) != 0) {
                    foreach ($reponses as $key => $value) {

                        //create classe for questions
                        $question = new stdClass();
                        $question->hasReponse = true;
                        $question->idQuestion = $value->idQuestionF;
                        $question->libelleQuestion = $value->libelleQuestion;
                        //getreponses
                        $question->reponses = [];
                        $tabReponses = explode(";", (str_replace("[", "", str_replace("]", "", str_replace("][", ";", $value->reponsesQuestion)))));
                        $tabReponsesUsers = explode(";", (str_replace("[", "", str_replace("]", "", str_replace("][", ";", $value->reponsesUtilisateur)))));
                        $tabBonnesReponses = explode(";", (str_replace("[", "", str_replace("]", "", str_replace("][", ";", $value->bonnesReponses)))));
                        foreach ($tabReponses as $key2 => $libRep) {
                            $rep = new stdClass();
                            $rep->texte = $libRep;
                            $rep->points = in_array("$libRep", $tabBonnesReponses) ? 1 : 0;;
                            $rep->commentaire = $libRep;
                            $rep->idReponse = $key2;
                            $rep->isChecked = in_array("$libRep", $tabReponsesUsers) ? true : false;
                            $question->reponses[] = $rep;
                        }
                        $reponsesFinales[] = $question;
                        // var_dump($value);
                    }
                }

                // 2. Ajouter les questions non répondues
                foreach ($ques->questions as $key => $value) {
                    // Vérifier si la question n'est pas déjà dans le tableau des réponses
                    $trouve = !empty(array_filter($reponses, function ($q) use ($value) {
                        return $q->idQuestionF === $value->idQuestion;
                    }));

                    if (!$trouve) {
                        $reponsesFinales[] = $value;
                    }
                }
            }
            $ques->questions =  $reponsesFinales;
            return $ques;
        } catch (Exception $e) {
            error_log("❌ Erreur getLastQuestionnaireBySocieteWithDetails : " . $e->getMessage());
            return null;
        }
    }

    public function getTestQuizzForUser($idUtilisateur, $filters = [])
    {
        try {
            $whereClauses = ['tq.idUtilisateur = :idUtilisateur'];
            $params = [':idUtilisateur' => $idUtilisateur];

            if (!empty($filters['type'])) {
                $whereClauses[] = 'tq.type = :type';
                $params[':type'] = $filters['type'];
            }

            if (!empty($filters['idCompanyF'])) {
                $whereClauses[] = 'q.idCompanyF = :idCompanyF';
                $params[':idCompanyF'] = $filters['idCompanyF'];
            }

            if (!empty($filters['dateStart']) && !empty($filters['dateEnd'])) {
                $whereClauses[] = 'DATE(tq.dateTest) BETWEEN :dateStart AND :dateEnd';
                $params[':dateStart'] = $filters['dateStart'];
                $params[':dateEnd'] = $filters['dateEnd'];
            }

            $whereSql = 'WHERE ' . implode(' AND ', $whereClauses);

            $sql = "SELECT 
                        tq.id,
                        tq.dateTest,
                        tq.idQuestionnaire,
                        tq.idUtilisateur,
                        tq.score,
                        tq.type,
                        q.idQuestionnaire as questionnaire_id,
                        q.libelle as questionnaire_libelle,
                        q.commentaireQuestionnaire as questionnaire_commentaire,
                        q.numeroQuestionnaire as questionnaire_numero,
                        u.idUtilisateur as utilisateur_id,
                        c.fullName as contact_fullName,
                        s.nom_societe as nom_societe
                    FROM {$this->tableTestQuizz} tq
                    LEFT JOIN {$this->tableQuestionnaire} q ON tq.idQuestionnaire = q.idQuestionnaire
                    LEFT JOIN wbcc_utilisateur u ON tq.idUtilisateur = u.idUtilisateur
                    LEFT JOIN gestion_societe_rym s ON q.idCompanyF = s.idSociete
                    LEFT JOIN wbcc_contact c ON u.idContactF = c.idContact
                    $whereSql
                    ORDER BY tq.id ASC";

            $this->db->query($sql);
            foreach ($params as $key => $value) {
                $this->db->bind($key, $value);
            }
            $results = $this->db->resultSet() ?: [];

            $structuredResults = [];
            foreach ($results as $row) {
                $structuredResult = [
                    'id' => $row->id,
                    'dateTest' => $row->dateTest,
                    'score' => $row->score,
                    'type' => $row->type,
                    'idQuestionnaire' => [
                        'id' => $row->questionnaire_id,
                        'libelle' => $row->questionnaire_libelle,
                        'commentaire' => $row->questionnaire_commentaire,
                        'numeroQuestionnaire' => $row->questionnaire_numero,
                        'nomSociete' => $row->nom_societe,
                    ],
                    'idUtilisateur' => [
                        'id' => $row->utilisateur_id,
                        'fullName' => $row->contact_fullName,
                    ],
                ];
                $structuredResults[] = $structuredResult;
            }

            return $structuredResults;
        } catch (Exception $e) {
            error_log("❌ Erreur getTestQuizzForUser : " . $e->getMessage());
            return [];
        }
    }

    public function getAllTestQuizz()
    {
        try {
            $sql = "SELECT 
                        tq.id,
                        tq.dateTest,
                        tq.idQuestionnaire,
                        tq.idUtilisateur,
                        tq.score,
                        tq.type,
                        q.idQuestionnaire as questionnaire_id,
                        q.libelle as questionnaire_libelle,
                        q.commentaireQuestionnaire as questionnaire_commentaire,
                        q.numeroQuestionnaire as questionnaire_numero,
                        u.idUtilisateur as utilisateur_id,
                        c.fullName as contact_fullName,
                        s.nom_societe as nom_societe
                    FROM {$this->tableTestQuizz} tq
                    LEFT JOIN {$this->tableQuestionnaire} q ON tq.idQuestionnaire = q.idQuestionnaire
                    LEFT JOIN wbcc_utilisateur u ON tq.idUtilisateur = u.idUtilisateur
                    LEFT JOIN gestion_societe_rym s ON q.idCompanyF = s.idSociete
                    LEFT JOIN wbcc_contact c ON u.idContactF = c.idContact
                    ORDER BY tq.id ASC";
            $this->db->query($sql);
            $results = $this->db->resultSet() ?: [];

            $structuredResults = [];
            foreach ($results as $row) {
                $structuredResult = [
                    'id' => $row->id,
                    'dateTest' => $row->dateTest,
                    'score' => $row->score,
                    'type' => $row->type,
                    'idQuestionnaire' => [
                        'id' => $row->questionnaire_id,
                        'libelle' => $row->questionnaire_libelle,
                        'commentaire' => $row->questionnaire_commentaire,
                        'numeroQuestionnaire' => $row->questionnaire_numero,
                        'nomSociete' => $row->nom_societe,
                    ],
                    'idUtilisateur' => [
                        'id' => $row->utilisateur_id,
                        'fullName' => $row->contact_fullName,
                    ],
                ];
                $structuredResults[] = $structuredResult;
            }

            return $structuredResults;
        } catch (Exception $e) {
            error_log("❌ Erreur getAllTestQuizz : " . $e->getMessage());
            return [];
        }
    }

    public function getAllTestQuizzFiltered($filters = [])
    {
        try {
            $whereClauses = [];
            $params = [];

            if (!empty($filters['type'])) {
                $whereClauses[] = 'tq.type = :type';
                $params[':type'] = $filters['type'];
            }

            if (!empty($filters['idUtilisateur'])) {
                $whereClauses[] = 'tq.idUtilisateur = :idUtilisateur';
                $params[':idUtilisateur'] = $filters['idUtilisateur'];
            }

            if (!empty($filters['idCompanyF'])) {
                $whereClauses[] = 'q.idCompanyF = :idCompanyF';
                $params[':idCompanyF'] = $filters['idCompanyF'];
            }

            if (!empty($filters['dateStart']) && !empty($filters['dateEnd'])) {
                $whereClauses[] = 'DATE(tq.editDate) BETWEEN :dateStart AND :dateEnd';
                $params[':dateStart'] = $filters['dateStart'];
                $params[':dateEnd'] = $filters['dateEnd'];
            }

            $whereSql = '';
            if (!empty($whereClauses)) {
                $whereSql = 'WHERE ' . implode(' AND ', $whereClauses);
            }

            $sql = "SELECT 
                        tq.id,
                        tq.dateTest,
                        tq.editDate,
                        tq.idQuestionnaire,
                        tq.idUtilisateur,
                        tq.score,
                        tq.type,
                        tq.isComplete,
                        q.idQuestionnaire as questionnaire_id,
                        q.libelle as questionnaire_libelle,
                        q.commentaireQuestionnaire as questionnaire_commentaire,
                        q.numeroQuestionnaire as questionnaire_numero,
                        s.nom_societe as nom_societe,
                        u.idUtilisateur as utilisateur_id,
                        c.fullName as contact_fullName
                    FROM {$this->tableTestQuizz} tq
                    LEFT JOIN {$this->tableQuestionnaire} q ON tq.idQuestionnaire = q.idQuestionnaire
                    LEFT JOIN gestion_societe_rym s ON q.idCompanyF = s.idSociete
                    LEFT JOIN wbcc_utilisateur u ON tq.idUtilisateur = u.idUtilisateur
                    LEFT JOIN wbcc_contact c ON u.idContactF = c.idContact
                    $whereSql
                    ORDER BY tq.id DESC";

            $this->db->query($sql);
            foreach ($params as $key => $value) {
                $this->db->bind($key, $value);
            }
            $results = $this->db->resultSet() ?: [];

            $structuredResults = [];
            foreach ($results as $row) {
                $structuredResult = [
                    'id' => $row->id,
                    'dateTest' => date('d/m/Y H:i', strtotime($row->dateTest)),
                    'editDate' => date('d/m/Y H:i', strtotime($row->editDate)),
                    'score' => $row->score,
                    'type' => $row->type,
                    'isComplete' => $row->isComplete,
                    'idQuestionnaire' => [
                        'id' => $row->questionnaire_id,
                        'libelle' => $row->questionnaire_libelle,
                        'commentaire' => $row->questionnaire_commentaire,
                        'numeroQuestionnaire' => $row->questionnaire_numero,
                        'nomSociete' => $row->nom_societe,
                    ],
                    'idUtilisateur' => [
                        'id' => $row->utilisateur_id,
                        'fullName' => $row->contact_fullName,
                    ],
                ];
                $structuredResults[] = $structuredResult;
            }

            return $structuredResults;
        } catch (Exception $e) {
            error_log("❌ Erreur getAllTestQuizzFiltered : " . $e->getMessage());
            return [];
        }
    }

    public function getQuizzUsers()
    {
        try {
            $sql = "SELECT DISTINCT 
                        u.idUtilisateur,
                        COALESCE(c.fullName, CONCAT('Utilisateur #', u.idUtilisateur)) AS fullName
                    FROM {$this->tableTestQuizz} tq
                    LEFT JOIN wbcc_utilisateur u ON tq.idUtilisateur = u.idUtilisateur
                    LEFT JOIN wbcc_contact c ON u.idContactF = c.idContact
                    ORDER BY fullName ASC";
            $this->db->query($sql);
            return $this->db->resultSet() ?: [];
        } catch (Exception $e) {
            error_log("❌ Erreur getQuizzUsers : " . $e->getMessage());
            return [];
        }
    }

    public function getQuizzCompanies()
    {
        try {
            $sql = "SELECT DISTINCT 
                        s.idSociete AS idCompanyF,
                        s.nom_societe
                    FROM {$this->tableTestQuizz} tq
                    LEFT JOIN {$this->tableQuestionnaire} q ON tq.idQuestionnaire = q.idQuestionnaire
                    LEFT JOIN gestion_societe_rym s ON q.idCompanyF = s.idSociete
                    WHERE s.idSociete IS NOT NULL
                    ORDER BY s.nom_societe ASC";
            $this->db->query($sql);
            return $this->db->resultSet() ?: [];
        } catch (Exception $e) {
            error_log("❌ Erreur getQuizzCompanies : " . $e->getMessage());
            return [];
        }
    }

    public function getQuestionnairesForTest($idUtilisateur)
    {
        try {
            $sql =  "SELECT q.*, s.nom_societe 
                        FROM {$this->tableQuestionnaire} q
                        LEFT JOIN {$this->tableSociete} s ON q.idCompanyF = s.idSociete
                        WHERE q.idQuestionnaire IN (
                            SELECT (tq.idQuestionnaire)
                            FROM {$this->tableTestQuizz} tq
                            WHERE tq.idUtilisateur = $idUtilisateur
                            AND tq.score >= 80
                        )
                       ";
            $this->db->query($sql);
            return $this->db->resultSet() ?: [];
        } catch (Exception $e) {
            error_log("❌ Erreur getAllQuestionnaires : " . $e->getMessage());
            return [];
        }
    }

    public function getAllQuestionnaires()
    {
        try {
            $sql = "SELECT q.*, s.nom_societe FROM {$this->tableQuestionnaire} q
            LEFT JOIN {$this->tableSociete} s ON q.idCompanyF = s.idSociete
            WHERE q.idQuestionnaire IN (
                SELECT MAX(idQuestionnaire) 
                FROM {$this->tableQuestionnaire} 
                GROUP BY idCompanyF
            )
            ORDER BY s.nom_societe ASC";
            $this->db->query($sql);
            return $this->db->resultSet() ?: [];
        } catch (Exception $e) {
            error_log("❌ Erreur getAllQuestionnaires : " . $e->getMessage());
            return [];
        }
    }

    public function saveTestQuizzAndReponses($data)
    {
        try {
            $this->db->beginTransac();

            $idTestQuizz = null;
            if ($data['type'] == "revision") {
                if (isset($data['idQuestionnaire']) && isset($data['idUtilisateur']) && isset($data['score'])) {
                    $idQuestionnaire = $data['idQuestionnaire'];
                    $idUtilisateur = $data['idUtilisateur'];
                    $type = $data['type'];
                    $sql = "SELECT id FROM {$this->tableTestQuizz}
                    WHERE idQuestionnaire = :idQuestionnaire
                    AND idUtilisateur = :idUtilisateur
                    AND type = :type
                    AND isComplete = 0
                    ORDER BY id DESC LIMIT 1";
                    $this->db->query($sql);
                    $this->db->bind(':idQuestionnaire', $idQuestionnaire);
                    $this->db->bind(':idUtilisateur', $idUtilisateur);
                    $this->db->bind(':type', $type);
                    $test = $this->db->single();
                    $idTestQuizz = $test->id;

                    $data['dateTest'] = date('Y-m-d H:i:s');
                    $sql = "UPDATE {$this->tableTestQuizz} SET score=:score, editDate=:dateTest, isComplete=:isComplete WHERE id = $idTestQuizz";
                    $this->db->query($sql);
                    $this->db->bind(':score', $data['score']);
                    $this->db->bind(':dateTest', $data['dateTest']);
                    $this->db->bind(':isComplete', ($data['typeEnreg'] == "fin" ? 1 : 0), null);
                    $this->db->execute();
                }

                //DELETE QUESTION
                $sql = "DELETE FROM wbccgroup_reponse_question WHERE idTestQuizz =  $idTestQuizz";
                $this->db->query($sql);
                $this->db->execute();

                //INSERTE QUESTION
                if (isset($data['questions']) && is_array($data['questions'])) {
                    foreach ($data['questions'] as $question) {
                        $sql = "INSERT INTO wbccgroup_reponse_question (idTestQuizz, idUtilisateur, libelleQuestion, reponsesQuestion, bonnesReponses, reponsesUtilisateur, idQuestionF) VALUES (:idTestQuizz, :idUtilisateur, :libelleQuestion, :reponsesQuestion, :bonnesReponses, :reponsesUtilisateur, :idQuestionF)";
                        $this->db->query($sql);
                        $this->db->bind(':idTestQuizz', $idTestQuizz);
                        $this->db->bind(':idUtilisateur', $data['idUtilisateur']);
                        $this->db->bind(':libelleQuestion', $question['libelleQuestion']);
                        $this->db->bind(':reponsesQuestion', $question['reponsesQuestion']);
                        $this->db->bind(':bonnesReponses', $question['bonnesReponses']);
                        $this->db->bind(':reponsesUtilisateur', $question['reponsesUtilisateur']);
                        $this->db->bind(':idQuestionF', $question['idQuestion'] ?? null);
                        $this->db->execute();
                    }
                }

                $this->db->validTransac();
                // $questionnaire = findItemByColumn($this->tableQuestionnaire, "idQuestionnaire",  $data['idQuestionnaire']);
                // $userSql = "SELECT c.emailContact, c.civiliteContact, c.fullName 
                //         FROM {$this->tableUtilisateur} u 
                //         LEFT JOIN wbcc_contact c ON u.idContactF = c.idContact 
                //         WHERE u.idUtilisateur = :idUtilisateur";
                // $this->db->query($userSql);
                // $this->db->bind(':idUtilisateur', $data['idUtilisateur']);
                // $user = $this->db->single();
                // if ($fin) {
                //     createHistorique("Validation question", $user->fullName, $user->idUtilisateur);
                //     $to = MAIL_BPA;
                //     $cc = MAIL_SECOND_RECRUTEMENT;
                //     $subject = "ALERT REVISON QUIZZ";
                //     $txt = "Bonjour, <br><br>
                //         $user->fullName vient de faire le test '<b>$questionnaire->libelle</b>' avec un score de " . $data['score'] . " %. <br><br>
                //         Veuillez ne pas répondre à ce message envoyé automatiquement pour votre information.
                //         <br><br>
                //         <b>RYM HOLDING</b><br>
                //        ";
                //     Role::mailExtranetRYM($to, $subject, $txt, $cc);
                // }

                return $data;
            } else {
                if (isset($data['idQuestionnaire']) && isset($data['idUtilisateur']) && isset($data['score'])) {

                    $data['dateTest'] = date('Y-m-d H:i:s');
                    $sql = "INSERT INTO {$this->tableTestQuizz} (idQuestionnaire, idUtilisateur, score, dateTest) VALUES (:idQuestionnaire, :idUtilisateur, :score, :dateTest)";
                    $this->db->query($sql);
                    $this->db->bind(':idQuestionnaire', $data['idQuestionnaire']);
                    $this->db->bind(':idUtilisateur', $data['idUtilisateur']);
                    $this->db->bind(':score', $data['score']);
                    $this->db->bind(':dateTest', $data['dateTest']);
                    $this->db->execute();

                    $sql = "SELECT id FROM {$this->tableTestQuizz} WHERE idQuestionnaire = :idQuestionnaire AND idUtilisateur = :idUtilisateur AND dateTest = :dateTest";
                    $this->db->query($sql);
                    $this->db->bind(':idQuestionnaire', $data['idQuestionnaire']);
                    $this->db->bind(':idUtilisateur', $data['idUtilisateur']);
                    $this->db->bind(':dateTest', $data['dateTest']);
                    $result = $this->db->single();
                    $idTestQuizz = $result ? $result->id : null;
                }

                if (isset($data['questions']) && is_array($data['questions'])) {
                    foreach ($data['questions'] as $question) {
                        if ($question['reponsesUtilisateur'] != "[]") {
                            $sql = "INSERT INTO wbccgroup_reponse_question (idTestQuizz, idUtilisateur, libelleQuestion, reponsesQuestion, bonnesReponses, reponsesUtilisateur, idQuestionF) VALUES (:idTestQuizz, :idUtilisateur, :libelleQuestion, :reponsesQuestion, :bonnesReponses, :reponsesUtilisateur, :idQuestionF)";
                            $this->db->query($sql);
                            $this->db->bind(':idTestQuizz', $idTestQuizz);
                            $this->db->bind(':idUtilisateur', $data['idUtilisateur']);
                            $this->db->bind(':libelleQuestion', $question['libelleQuestion']);
                            $this->db->bind(':reponsesQuestion', $question['reponsesQuestion']);
                            $this->db->bind(':bonnesReponses', $question['bonnesReponses']);
                            $this->db->bind(':reponsesUtilisateur', $question['reponsesUtilisateur']);
                            $this->db->bind(':idQuestionF', $question['idQuestion'] ?? null);
                            $this->db->execute();
                        }
                    }
                }

                $this->db->validTransac();
                $questionnaire = findItemByColumn($this->tableQuestionnaire, "idQuestionnaire",  $data['idQuestionnaire']);
                $userSql = "SELECT c.emailContact, c.civiliteContact, c.fullName 
                        FROM {$this->tableUtilisateur} u 
                        LEFT JOIN wbcc_contact c ON u.idContactF = c.idContact 
                        WHERE u.idUtilisateur = :idUtilisateur";
                $this->db->query($userSql);
                $this->db->bind(':idUtilisateur', $data['idUtilisateur']);
                $user = $this->db->single();
                createHistorique("Test QUIZZ effectué", $user->fullName, $user->idUtilisateur);
                $to = MAIL_BPA;
                $cc = MAIL_SECOND_RECRUTEMENT;
                $subject = "ALERT REVISON QUIZZ";
                $txt = "Bonjour, <br><br>
                        $user->fullName vient de faire le test '<b>$questionnaire->libelle</b>' avec un score de " . $data['score'] . " %. <br><br>
                        Veuillez ne pas répondre à ce message envoyé automatiquement pour votre information.
                        <br><br>
                        <b>RYM HOLDING</b><br>
                       ";
                Role::mailExtranetRYM($to, $subject, $txt, $cc);
                return $data;
            }
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("❌ Erreur saveTestQuizzAndReponses : " . $e->getMessage());
            throw $e;
        }
    }

    public function getTestQuizzHistory($idTestQuizz)
    {
        try {
            $sql = "SELECT 
                        tq.*,
                        q.libelle as questionnaire_libelle,
                        q.commentaireQuestionnaire as questionnaire_commentaire,
                        q.numeroQuestionnaire as questionnaire_numero,
                        u.idUtilisateur as utilisateur_id,
                        c.fullName as contact_fullName,
                        s.nom_societe as nom_societe
                    FROM {$this->tableTestQuizz} tq
                    LEFT JOIN {$this->tableQuestionnaire} q ON tq.idQuestionnaire = q.idQuestionnaire
                    LEFT JOIN wbcc_utilisateur u ON tq.idUtilisateur = u.idUtilisateur
                    LEFT JOIN gestion_societe_rym s ON q.idCompanyF = s.idSociete
                    LEFT JOIN wbcc_contact c ON u.idContactF = c.idContact
                    WHERE tq.id = :idTestQuizz";

            $this->db->query($sql);
            $this->db->bind(':idTestQuizz', $idTestQuizz);
            $testInfo = $this->db->single();

            if (!$testInfo) {
                return null;
            }

            $sqlReponses = "SELECT 
                                rq.id,
                                rq.libelleQuestion,
                                rq.reponsesQuestion,
                                rq.bonnesReponses,
                                rq.reponsesUtilisateur
                            FROM wbccgroup_reponse_question rq
                            WHERE rq.idTestQuizz = :idTestQuizz AND reponsesUtilisateur != '[]'
                            ORDER BY rq.id ASC";

            $this->db->query($sqlReponses);
            $this->db->bind(':idTestQuizz', $idTestQuizz);
            $reponses = $this->db->resultSet() ?: [];

            $history = [
                'test' => [
                    'id' => $testInfo->id,
                    'dateTest' => date('d/m/Y à H:i', strtotime($testInfo->dateTest)),
                    'score' => $testInfo->score,
                    'isComplete' => $testInfo->isComplete,
                    'type' => $testInfo->type,
                    'editDate' => date('d/m/Y à H:i', strtotime($testInfo->editDate)),
                    'questionnaire' => [
                        'id' => $testInfo->idQuestionnaire,
                        'libelle' => $testInfo->questionnaire_libelle,
                        'commentaire' => $testInfo->questionnaire_commentaire,
                        'numeroQuestionnaire' => $testInfo->questionnaire_numero,
                        'nomSociete' => $testInfo->nom_societe,
                    ],
                    'utilisateur' => [
                        'id' => $testInfo->utilisateur_id,
                        'fullName' => $testInfo->contact_fullName,
                    ]
                ],
                'questions' => []
            ];

            foreach ($reponses as $reponse) {
                $decodeData = function ($data) {
                    if (empty($data))
                        return [];

                    $decoded = json_decode($data, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        return $decoded;
                    }
                    return $data;
                };

                $questionData = [
                    'id' => $reponse->id,
                    'libelleQuestion' => $reponse->libelleQuestion,
                    'reponsesQuestion' => $decodeData($reponse->reponsesQuestion),
                    'bonnesReponses' => $decodeData($reponse->bonnesReponses),
                    'reponsesUtilisateur' => $decodeData($reponse->reponsesUtilisateur)
                ];

                $history['questions'][] = $questionData;
            }

            return $history;
        } catch (Exception $e) {
            error_log("❌ Erreur getTestQuizzHistory : " . $e->getMessage());
            return null;
        }
    }

    public function autoriserAFaireTest($idUtilisateur)
    {
        try {
            $sql = "UPDATE {$this->tableUtilisateur} SET autoriserAFaireTeste = 1 WHERE idUtilisateur = :idUtilisateur";
            $this->db->query($sql);
            $this->db->bind(':idUtilisateur', $idUtilisateur);
            $this->db->execute();

            $userSql = "SELECT c.emailContact, c.civiliteContact, c.fullName 
                        FROM {$this->tableUtilisateur} u 
                        LEFT JOIN wbcc_contact c ON u.idContactF = c.idContact 
                        WHERE u.idUtilisateur = :idUtilisateur";
            $this->db->query($userSql);
            $this->db->bind(':idUtilisateur', $idUtilisateur);
            $user = $this->db->single();

            if (isset($_SESSION) && isset($_SESSION['connectedUser'])) {
                $_SESSION['connectedUser']->autoriserAFaireTeste = 1;
            }

            if ($user) {
                $to = $user->emailContact;
                $subject = "Autorisation pour passer le test";
                $txt = "Bonjour {$user->civiliteContact} {$user->fullName}, <br><br>
                        Vous êtes maintenant autorisé à passer le test de questionnaire. <br>
                        Vous pouvez accéder à la section questionnaire pour commencer votre évaluation. <br><br>
                        Veuillez ne pas répondre à ce message envoyé automatiquement pour votre information.
                        <br><br>
                        <b>RYM HOLDING</b><br>
                        ";

                Role::mailRaaRYM($to, $subject, $txt);
            }

            return true;
        } catch (Exception $e) {
            error_log("❌ Erreur autoriserAFaireTestQuizz : " . $e->getMessage());
            return false;
        }
    }

    public function autoriseAProduire($idUtilisateur)
    {
        try {
            $sql = "UPDATE {$this->tableUtilisateur} SET autoriseAProduire = 1 WHERE idUtilisateur = :idUtilisateur";
            $this->db->query($sql);
            $this->db->bind(':idUtilisateur', $idUtilisateur);
            $this->db->execute();

            $userSql = "SELECT c.emailContact, c.civiliteContact, c.fullName 
                        FROM {$this->tableUtilisateur} u 
                        LEFT JOIN wbcc_contact c ON u.idContactF = c.idContact 
                        WHERE u.idUtilisateur = :idUtilisateur";
            $this->db->query($userSql);
            $this->db->bind(':idUtilisateur', $idUtilisateur);
            $user = $this->db->single();

            if (isset($_SESSION) && isset($_SESSION['connectedUser'])) {
                $_SESSION['connectedUser']->autoriseAProduire = 1;
            }
            createHistorique("Autorisation à produire", $user->fullName, $idUtilisateur);

            if ($user) {
                $to = $user->emailContact;
                $subject = "Autorisation pour produire";
                $txt = "Bonjour {$user->civiliteContact} {$user->fullName}, <br><br>
                        Vous êtes maintenant autorisé à produire sur Hermes vocalcom. <br>
                        Vous pouvez accéder aux fonctionnalités de production dans votre espace personnel. <br><br>
                        Veuillez ne pas répondre à ce message envoyé automatiquement pour votre information.
                        <br><br>
                        <b>RYM HOLDING</b><br>
                        ";

                Role::mailRaaRYM($to, $subject, $txt);
            }

            return true;
        } catch (Exception $e) {
            error_log("❌ Erreur autoriseAProduire : " . $e->getMessage());
            return false;
        }
    }

    public function retourRevision($idUtilisateur)
    {
        try {
            // $sql = "UPDATE {$this->tableUtilisateur} SET autoriserAFaireTeste = 0 WHERE idUtilisateur = :idUtilisateur";
            // $this->db->query($sql);
            // $this->db->bind(':idUtilisateur', $idUtilisateur);
            // $this->db->execute();
            return true;
        } catch (Exception $e) {
            error_log("❌ Erreur retourRevisionPourUneSemaine : " . $e->getMessage());
            return false;
        }
    }

    public function nouveauTest($idUtilisateur)
    {
        try {
            $sql = "UPDATE {$this->tableUtilisateur} SET autoriserAFaireTeste = 1 WHERE idUtilisateur = :idUtilisateur";
            $this->db->query($sql);
            $this->db->bind(':idUtilisateur', $idUtilisateur);
            $this->db->execute();
            if (isset($_SESSION) && isset($_SESSION['connectedUser'])) {
                $_SESSION['connectedUser']->autoriserAFaireTeste = 1;
            }
            return true;
        } catch (Exception $e) {
            error_log("❌ Erreur nouveauTest : " . $e->getMessage());
            return false;
        }
    }

    public function getLastTestDate($idUtilisateur)
    {
        try {
            $sql = "SELECT dateTest FROM {$this->tableTestQuizz} 
                    WHERE idUtilisateur = :idUtilisateur 
                    ORDER BY dateTest DESC 
                    LIMIT 1";
            $this->db->query($sql);
            $this->db->bind(':idUtilisateur', $idUtilisateur);
            $result = $this->db->single();

            if ($result && isset($result->dateTest)) {
                return $result->dateTest;
            }
            return null;
        } catch (Exception $e) {
            error_log("❌ Erreur getLastTestDate : " . $e->getMessage());
            return null;
        }
    }

    public function alertAdminToTest($data)
    {
        try {
            if (isset($data['idQuestionnaire']) && isset($data['idUtilisateur']) && isset($data['score'])) {
                $idUtilisateur = $data['idUtilisateur'];
                $data['dateTest'] = date('Y-m-d H:i:s');
                $questionnaire = findItemByColumn($this->tableQuestionnaire, "idQuestionnaire", $data['idQuestionnaire']);
                $auteur =  $data['auteur'];
                $score =  $data['score'];
                createHistorique("$questionnaire->libelle avec un score de $score %", $auteur, $idUtilisateur);
                $to = MAIL_BPA;
                $cc = MAIL_SECOND_RECRUTEMENT;
                $subject = "ALERT REVISON QUIZZ";
                $txt = "Bonjour, <br><br>
                        $auteur vient de terminer la révision pour le <b>$questionnaire->libelle</b> avec un score de $score %. <br><br>
                        Veuillez ne pas répondre à ce message envoyé automatiquement pour votre information.
                        <br><br>
                        <b>RYM HOLDING</b><br>
                       ";
                Role::mailExtranetRYM($to, $subject, $txt, $cc);
            }
            return $data;
        } catch (Exception $e) {
            error_log("❌ Erreur saveTestQuizzAndReponses : " . $e->getMessage());
            throw $e;
        }
    }

    public function alert($data)
    {
        try {
            if (isset($data['user']) && isset($data['type'])) {
                $idUtilisateur = $data['user']->idUtilisateur;
                $societe = $data['societe'] ?? false;
                $auteur =  $data['user']->fullName;
                //historique salle REVISION
                createHistorique("Entrée " . $data['type'] . " de $societe->nom_societe", $auteur, $idUtilisateur);
                $to = MAIL_BPA;
                $cc = MAIL_SECOND_RECRUTEMENT;
                $subject = "Entrée " . $data['type'] . " : $auteur";
                $txt = "Bonjour, <br><br>
                        $auteur vient d'entrer dans la " . $data['type'] . " de <b>$societe->nom_societe</b>. <br><br>
                        Veuillez ne pas répondre à ce message envoyé automatiquement pour votre information.
                        <br><br>
                        <b>RYM HOLDING</b><br>
                       ";
                Role::mailExtranetRYM($to, $subject, $txt, $cc);
            }
            return $data;
        } catch (Exception $e) {
            error_log("❌ Erreur saveTestQuizzAndReponses : " . $e->getMessage());
            throw $e;
        }
    }

    public function getOrCreateTestQuizz($idQuestionnaire, $idUtilisateur, $idSociete, $type = 'test', $forceNew = false)
    {
        // try 
        {
            // 🔹 Étape 1 : rechercher s'il y a un test en cours

            $sql = "SELECT id FROM {$this->tableTestQuizz}
                    WHERE idQuestionnaire = :idQuestionnaire
                    AND idUtilisateur = :idUtilisateur
                    AND type = :type
                    AND isComplete = 0
                    ORDER BY id DESC LIMIT 1";
            $this->db->query($sql);
            $this->db->bind(':idQuestionnaire', $idQuestionnaire);
            $this->db->bind(':idUtilisateur', $idUtilisateur);
            $this->db->bind(':type', $type);
            $test = $this->db->single();
            if ($test) {
                //ALERT EXIST revision
                $societe = findItemByColumn("gestion_societe_rym", "idSociete", $idSociete);
                if ($societe) {
                    //ALERT SALLE REVISION
                    $this->alert(["user" => $_SESSION['connectedUser'], 'type' => 'salle de révision pour continuer la révison du quizz', "societe" => $societe]);
                }
                // ✅ Test existant non terminé → on le réutilise
                return $test->id;
            } else {
                // 🔹 Étape 2 : créer un nouveau test si aucun test actif
                $numeroTestQuizz = "QUIZZ" . date('dmYhis') . $idUtilisateur . $idQuestionnaire;
                $dateTest = date('Y-m-d H:i:s');
                $sqlInsert = "INSERT INTO {$this->tableTestQuizz}
                    (numeroTestQuizz, idQuestionnaire, idUtilisateur, score, type, dateTest, isComplete)
                    VALUES (:numeroTestQuizz, :idQuestionnaire, :idUtilisateur, 0.00, :type, :dateTest, 0)";
                $this->db->query($sqlInsert);
                $this->db->bind(':numeroTestQuizz', $numeroTestQuizz);
                $this->db->bind(':idQuestionnaire', $idQuestionnaire);
                $this->db->bind(':idUtilisateur', $idUtilisateur);
                $this->db->bind(':type', $type);
                $this->db->bind(':dateTest', $dateTest);
                $this->db->execute();
                //ALERT NEW REVISON
                $societe = findItemByColumn("gestion_societe_rym", "idSociete", $idSociete);
                if ($societe) {
                    //ALERT SALLE REVISION
                    $this->alert(["user" => $_SESSION['connectedUser'], 'type' => 'salle de révision pour commencer la révision du quizz', "societe" => $societe]);
                }

                return findItemByColumn($this->tableTestQuizz, "numeroTestQuizz", $numeroTestQuizz)->id;
            }
        }
        // catch (Exception $e) {
        //     error_log("❌ Erreur getOrCreateTestQuizz : " . $e->getMessage());
        //     return null;
        // }
    }
}
