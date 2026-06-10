<?php

require_once __DIR__ . '/../libraries/Utils.php';
require_once __DIR__ . '/../libraries/PHPMailer.php';
require_once __DIR__ . '/../libraries/SMTP.php';
require_once __DIR__ . '/../libraries/Role.php';


class CampagneCb extends Model
{
    protected $tableCb = 'wbccgroup_quest_campagne_cb_generale';

    public function getDataCampagneCb($idCompanyGroup = null, $idContactGroup = null)
    {
        $where = '';
        $paramKey = '';
        $paramValue = null;
        $joinClause = '';

        if (!empty($idCompanyGroup)) {
            $where = 'cb.idCompanyGroupF = :company';
            $paramKey = ':company';
            $paramValue = $idCompanyGroup;
            // Pour une company, on joint avec wbccgroup_company_immeuble
            $joinClause = 'LEFT JOIN wbccgroup_company_immeuble ci ON ci.idCompanyF = cb.idCompanyGroupF';
        } elseif (!empty($idContactGroup)) {
            $where = 'cb.idContactGroupF = :contact';
            $paramKey = ':contact';
            $paramValue = $idContactGroup;
            // Pour un contact, on joint avec wbccgroup_contact_immeuble
            $joinClause = 'LEFT JOIN wbccgroup_contact_immeuble ci ON ci.idContactF = cb.idContactGroupF';
        } else {
            return [];
        }

        if (!empty($idCompanyGroup)) {
            // Requête pour une company - sélectionner uniquement les colonnes de wbccgroup_company_immeuble
            $sql = 'SELECT cb.*, '
                . 'ci.idCompanyImmeuble, '
                . 'NULL AS idContactImmeuble, '
                . 'ci.numeroCompanyImmeuble, '
                . 'NULL AS numeroContactImmeuble, '
                . 'ci.idImmeubleF, '
                . 'ci.liaison, '
                . 'imm.adresse AS immeubleAdresse, '
                . 'imm.codePostal AS immeubleCodePostal, '
                . 'imm.ville AS immeubleVille, '
                . 'imm.numeroImmeuble AS immeubleNumero '
                . 'FROM ' . $this->tableCb . ' cb '
                . 'LEFT JOIN wbccgroup_company_immeuble ci ON ci.idCompanyF = cb.idCompanyGroupF '
                . 'LEFT JOIN wbccgroup_immeuble imm ON imm.idImmeuble = ci.idImmeubleF '
                . 'WHERE cb.idCompanyGroupF = :company';
            $this->db->query($sql);
            $this->db->bind(':company', $idCompanyGroup);
        } else {
            // Requête pour un contact - sélectionner uniquement les colonnes de wbccgroup_contact_immeuble
            $sql = 'SELECT cb.*, '
                . 'NULL AS idCompanyImmeuble, '
                . 'ci.idContactImmeuble, '
                . 'NULL AS numeroCompanyImmeuble, '
                . 'ci.numeroContactImmeuble, '
                . 'ci.idImmeubleF, '
                . 'imm.adresse AS immeubleAdresse, '
                . 'imm.codePostal AS immeubleCodePostal, '
                . 'imm.ville AS immeubleVille, '
                . 'imm.numeroImmeuble AS immeubleNumero '
                . 'FROM ' . $this->tableCb . ' cb '
                . 'LEFT JOIN wbccgroup_contact_immeuble ci ON ci.idContactF = cb.idContactGroupF '
                . 'LEFT JOIN wbccgroup_immeuble imm ON imm.idImmeuble = ci.idImmeubleF '
                . 'WHERE cb.idContactGroupF = :contact';
            $this->db->query($sql);
            $this->db->bind(':contact', $idContactGroup);
        }

        $results = $this->db->resultSet();

        foreach ($results as $row) {
            $row->societeEntretien = null;
            $row->compagnie = null;
            $row->biens = [];

            if (!empty($row->idSocieteEntretien)) {
                $row->societeEntretien = $this->findCompanyById($row->idSocieteEntretien);
            }

            if (!empty($row->idCompagnie)) {
                $row->compagnie = $this->findCompanyById($row->idCompagnie);
            }

            if (!empty($row->idQuestCampagne)) {
                $row->biens = $this->findBienByIdQuestCampagne($row->idQuestCampagne);
            }
        }

        return $results;
    }
    public function findCompanyById($id)
    {
        if (empty($id)) {
            return null;
        }

        $this->db->query("SELECT idCompany, numeroCompany, commentaire, name, numeroSiret, email, businessPhone FROM wbccgroup_company WHERE idCompany = :id");
        $this->db->bind(':id', $id);

        $result = $this->db->single();

        return $result ?: null;
    }
    public function findContactById($id)
    {
        if (empty($id)) {
            return null;
        }

        $this->db->query("SELECT idContact, numeroContact, prenom, nom, email, tel, adresse FROM wbccgroup_contact WHERE idContact = :id");
        $this->db->bind(':id', $id);

        $result = $this->db->single();

        return $result ?: null;
    }
    public function findBienByIdQuestCampagne($idQuestCampagne)
    {
        $this->db->query("SELECT * FROM wbccgroup_bien WHERE idQuestCampagneF = :idQuestCampagne");
        $this->db->bind(':idQuestCampagne', $idQuestCampagne);
        return $this->db->resultSet();
    }
    public function priseRdv($idCompanyGroupF = null)
    {
        if (empty($idCompanyGroupF)) {
            return [];
        }

        $sql = 'SELECT DISTINCT cb.*, ci.idCompanyImmeuble, ci.numeroCompanyImmeuble, ci.idImmeubleF, ci.liaison 
                FROM wbccgroup_quest_campagne_cb_generale cb
                INNER JOIN wbccgroup_company_immeuble ci ON ci.idCompanyF = cb.idCompanyGroupF
                WHERE ci.idImmeubleF IN (
                    SELECT DISTINCT ci2.idImmeubleF 
                    FROM wbccgroup_company_immeuble ci2
                    WHERE ci2.idCompanyF = :idCompanyGroupF
                    AND ci2.idImmeubleF IS NOT NULL
                )';

        $this->db->query($sql);
        $this->db->bind(':idCompanyGroupF', $idCompanyGroupF);
        $results = $this->db->resultSet();

        $grouped = [];
        foreach ($results as $row) {
            $company = $this->findCompanyById($row->idCompanyGroupF);
            if ($company !== null) {
                $row->idCompanyGroupF = [
                    'idCompany' => $company->idCompany,
                    'numeroCompany' => $company->numeroCompany,
                    'commentaire' => $company->commentaire,
                    'name' => $company->name,
                    'numeroSiret' => $company->numeroSiret,
                    'email' => $company->email,
                    'businessPhone' => $company->businessPhone,
                ];
            } else {
                $row->idCompanyGroupF = null;
            }

            $idImmeubleF = $row->idImmeubleF ?? 'sans_immeuble';
            if (!isset($grouped[$idImmeubleF])) {
                $grouped[$idImmeubleF] = [];
            }
            $grouped[$idImmeubleF][] = $row;
        }

        return $grouped;
    }
    public function reunionAvantVente($auteur, $idCompanyGroupF = null, $idContactGroupF = null, $presence = 5, $delai = 1)
    {
        if (empty($idCompanyGroupF) && empty($idContactGroupF)) {
            return [];
        }

        $results = [];

        if (!empty($idCompanyGroupF)) {
            $sql = 'SELECT DISTINCT cb.*, ci.idCompanyImmeuble, ci.numeroCompanyImmeuble, ci.idImmeubleF, ci.liaison 
            FROM wbccgroup_quest_campagne_cb_generale cb
            INNER JOIN wbccgroup_company_immeuble ci ON ci.idCompanyF = cb.idCompanyGroupF
            WHERE ci.idImmeubleF IN (
                SELECT DISTINCT ci2.idImmeubleF 
                FROM wbccgroup_company_immeuble ci2
                WHERE ci2.idCompanyF = :idCompanyGroupF
                AND ci2.idImmeubleF IS NOT NULL
            )';
            $this->db->query($sql);
            $this->db->bind(':idCompanyGroupF', $idCompanyGroupF);
            $results = $this->db->resultSet();
        } elseif (!empty($idContactGroupF)) {
            $sqlContact = 'SELECT DISTINCT cb.*, ci.idContactImmeuble, ci.numeroContactImmeuble, ci.idImmeubleF 
            FROM wbccgroup_quest_campagne_cb_generale cb
            INNER JOIN wbccgroup_contact_immeuble ci ON ci.idContactF = cb.idContactGroupF
            WHERE ci.idImmeubleF IN (
                SELECT DISTINCT ci2.idImmeubleF 
                FROM wbccgroup_contact_immeuble ci2
                WHERE ci2.idContactF = :idContactGroupF
                AND ci2.idImmeubleF IS NOT NULL
            )';
            $this->db->query($sqlContact);
            $this->db->bind(':idContactGroupF', $idContactGroupF);
            $results = $this->db->resultSet();
        }

        $nombrePresence = 0;
        $reunionsParImmeuble = [];
        $immeublesAnnules = [];
        $isContactMode = !empty($idContactGroupF) && empty($idCompanyGroupF);
        $immeuble = null;
        $pourcentage = 0;
        $diff = 0;

        foreach ($results as $row) {
            if ($isContactMode) {
                $contact = $this->findContactById($row->idContactGroupF ?? null);
                if ($contact !== null) {
                    $row->idCompanyGroupF = [
                        'idContact' => $contact->idContact,
                        'numeroContact' => $contact->numeroContact ?? null,
                        'commentaire' => $contact->adresse ?? null,
                        'name' => trim(($contact->prenom ?? '') . ' ' . ($contact->nom ?? '')),
                        'email' => $contact->email ?? null,
                        'businessPhone' => $contact->tel ?? null,
                    ];
                } else {
                    $row->idCompanyGroupF = null;
                }
            } else {
                // Mode company
                $company = $this->findCompanyById($row->idCompanyGroupF ?? null);
                if ($company !== null) {
                    $row->idCompanyGroupF = [
                        'idCompany' => $company->idCompany,
                        'numeroCompany' => $company->numeroCompany,
                        'commentaire' => $company->commentaire,
                        'name' => $company->name,
                        'numeroSiret' => $company->numeroSiret,
                        'email' => $company->email,
                        'businessPhone' => $company->businessPhone,
                    ];
                } else {
                    $row->idCompanyGroupF = null;
                }
            }

            $row->numeroImmeuble = $row->numeroCompanyImmeuble ?? $row->numeroContactImmeuble ?? null;

            if (!empty($row->idImmeubleF)) {
                $sqlImmeuble = "SELECT nombreLotsHabitation, dateConvenue FROM wbccgroup_immeuble WHERE idImmeuble = :idImmeubleF";
                $this->db->query($sqlImmeuble);
                $this->db->bind(':idImmeubleF', $row->idImmeubleF);
                $immeuble = $this->db->single();
                $row->nombreLotsHabitation = $immeuble ? ($immeuble->nombreLotsHabitation ?? null) : null;
                $row->dateConvenue = $immeuble ? ($immeuble->dateConvenue ?? null) : null;
            } else {
                $row->nombreLotsHabitation = null;
                $row->dateConvenue = null;
            }

            if (!empty($row->intentionPresence) && strtolower($row->intentionPresence) === 'oui') {
                $nombrePresence++;
            }
            // var_dump($row->idCompanyGroupF['name']);die;

            $nowDay = new DateTime((new DateTime())->format('Y-m-d'));
            $convDay = new DateTime((new DateTime($row->dateConvenue))->format('Y-m-d'));

            $diff = (int) $nowDay->diff($convDay)->format('%r%a');

            $nombreLotsHabitation = $row->nombreLotsHabitation ?? null;
            if (!empty($nombreLotsHabitation) && $nombreLotsHabitation > 0) {
                $pourcentage = $nombrePresence * 100 / $nombreLotsHabitation;
            } else {
                $pourcentage = 0;
            }

            if ($pourcentage >= $presence && $diff == $delai) {

                $dateConvenue = $row->dateConvenue instanceof DateTime
                    ? clone $row->dateConvenue
                    : new DateTime($row->dateConvenue);

                $dateDebut = $dateConvenue->format("Y-m-d H:i:s");
                $dateFin = (clone $dateConvenue)->modify("+30 minutes")->format("Y-m-d H:i:s");

                $idImmeuble = $row->idImmeubleF ?? null;
                $numeroReunion = null;
                $idReunionCible = null;

                if ($idImmeuble && isset($reunionsParImmeuble[$idImmeuble])) {
                    $lienVisio = $reunionsParImmeuble[$idImmeuble]['lienVisio'];
                    $numeroReunion = $reunionsParImmeuble[$idImmeuble]['numeroReunion'];
                    $idReunionCible = $reunionsParImmeuble[$idImmeuble]['idReunion'];
                } else {
                    //SAVE RV ON AGENDA
                    $typeRV = "RDV AVANT VENTE CABINET BRUNO GENERAL";
                    $event = [
                        "source" => "wbcc",
                        "titre" => "RENDEZ-VOUS $typeRV en vision pour l'immeuble " . ($row->numeroImmeuble ?? '') . " ",
                        "typeEvenement" => "Rendez-Vous",
                        "type" => $typeRV,
                        "lieu" => "",
                        "dateDebut" => $dateDebut,
                        "dateFin" => $dateFin,
                        "description" => "Rendez-vous en visio pour CABINET BRUNO reunion avant vente pour l'immeuble " . ($row->numeroImmeuble ?? '') . " ",
                        "idOrganisateur" => 6,
                        "organisateur" => "Ben PADONOU",
                        "participants" => $row->idCompanyGroupF['name'],
                        "utilisateursAutorises" => "",
                        "nomAuteur" => "Ben PADONOU",
                        "idAuteur" => $auteur,
                        "idOpportunity" => null,
                        "opName" => null,
                        "priorite" => "1",
                        "visibilite" => "public",
                        "isVisio" => 1,
                        "typeVisio" => "MEET",
                        "emailNotif" => ["wbcc026@wbcc.fr"],
                        "duree" => 30
                    ];
                    $lienVisio = saveRVOnAgenda($event);

                    $numeroReunion = $this->insertReunionAvantVente($row, $dateDebut, $dateFin, $lienVisio);

                    if ($numeroReunion && $idImmeuble) {
                        $reunionCreee = $this->findReunionByNumero($numeroReunion);

                        if (!empty($reunionCreee) && !empty($reunionCreee->idReunion)) {
                            $this->insertReunionImmeuble($reunionCreee->idReunion, $idImmeuble);
                            $this->updateStatusCampagneCbImmeuble($idImmeuble, '3');
                            $idReunionCible = $reunionCreee->idReunion;
                            $reunionsParImmeuble[$idImmeuble] = [
                                'numeroReunion' => $numeroReunion,
                                'idReunion' => $reunionCreee->idReunion,
                                'lienVisio' => $lienVisio,
                            ];
                        }
                    }
                }

                if (!empty($idReunionCible)) {
                    if ($isContactMode && !empty($row->idContactGroupF)) {
                        // Mode contact : insérer le contact
                        $this->insertReunionParticipant($idReunionCible, $row->idContactGroupF, null);
                    } elseif (!$isContactMode) {
                        // Mode company : insérer la company ou le contact si présent
                        if (!empty($row->idContactGroupF)) {
                            $this->insertReunionParticipant($idReunionCible, $row->idContactGroupF, null);
                        } else {
                            $idCompany = $row->idCompanyGroupF['idCompany'] ?? null;
                            if (!empty($idCompany)) {
                                $this->insertReunionParticipant($idReunionCible, null, $idCompany);
                            }
                        }
                    }
                }

                // Génération du lien unique pour le dépôt de documents
                $lienDocumentParams = [];
                if (!empty($idImmeuble)) {
                    $lienDocumentParams[] = 'idImmeuble=' . urlencode($idImmeuble);
                }
                if ($isContactMode && !empty($row->idContactGroupF)) {
                    $lienDocumentParams[] = 'idContact=' . urlencode($row->idContactGroupF);
                } elseif (!$isContactMode) {
                    if (!empty($row->idContactGroupF)) {
                        $lienDocumentParams[] = 'idContact=' . urlencode($row->idContactGroupF);
                    } elseif (!empty($row->idCompanyGroupF['idCompany'])) {
                        $lienDocumentParams[] = 'idCompany=' . urlencode($row->idCompanyGroupF['idCompany']);
                    }
                }
                $lienDocument = URLROOT . '/CampagneCb/lienDocument?' . implode('&', $lienDocumentParams);

                $bodyMessage = "<p style='text-align:justify'>Bonjour " . $row->idCompanyGroupF['name'] . ",<br><br>

                Le Cabinet Bruno, situé au 130 avenue Pablo Picasso, 92000 Nanterre, vous accompagne dans la gestion de votre copropriété avec pour objectif la valorisation de votre patrimoine et la maîtrise des charges.<br><br>

                Nous proposons deux volets d'expertise : en tant que syndic classique, nous assurons la gestion administrative, technique et comptable de votre copropriété.<br><br>

                Par ailleurs, notre spécialité en redressement nous permet d'intervenir dans des copropriétés en difficulté, avec une approche complète et durable, incluant :<br><br>

                1- La mobilisation de subventions<br><br>

                2- La planification de travaux de réhabilitation<br><br>

                3- Et la restauration d'une gestion saine tant sur le plan technique, juridique et administratif.<br><br>

                Afin de vous présenter plus en détail nos solutions, nous vous invitons à une réunion en ligne pour échanger sur vos besoins spécifiques et répondre à toutes vos questions.<br><br>

                Voici les détails de la réunion :<br><br>

                Date : <b>" . $dateConvenue->format("Y-m-d") . "</b><br><br>

                Heure : <b>" . $dateConvenue->format("H:i") . "</b><br><br>

                Durée : <b>30 minutes</b><br><br>

                Plateforme : <b>Google Meet</b> – $lienVisio<br><br>

                Lors de cette réunion, nous aborderons les sujets suivants :<br><br>

                1. Présentation complète du Cabinet Bruno et de nos services en tant que syndic de copropriété.<br><br>

                2. Solutions adaptées à votre copropriété, que ce soit pour une gestion classique ou un redressement.<br><br>

                3. Mobilisation de subventions et planification de travaux pour les copropriétés en difficulté.<br><br>

                4. Questions et réponses sur notre fonctionnement et nos méthodes.<br><br>

                Afin de préparer cette réunion, nous vous invitons à nous transmettre les documents suivants :<br><br>

                <b>1. Documents administratifs :</b><br><br>

                1.1 Les deux derniers procès-verbaux de vos deux dernières assemblées Générales (PV d'AG).<br><br>

                1.2 Règlement de copropriété en vigueur.<br><br>

                1.3 Mandat du syndic actuel, si applicable.<br><br>

                <b>2. Documents financiers :</b><br><br>

                2.1 Les deux derniers comptes annuels arrêtés et approuvés.<br><br>

                2.2 Relevé des dettes impayées ou des litiges en cours, s'il y en a.<br><br>

                <b>3. Documents techniques :</b><br><br>

                3.1 Carnet d'entretien de l'immeuble.<br><br>

                3.2 Rapport d'audit technique ou diagnostics techniques éventuels.<br><br>

                <b>Autres documents :</b><br><br>

                4.1 Liste des lots et leur tantième.<br><br>

                4.2 Document relatif à l'assurance de la copropriété (police d'assurance et attestations).<br><br>

                Pour faciliter la transmission de ces documents, vous pouvez les déposer via notre espace extranet sécurisé en cliquant sur le lien ci-dessous :<br><br>

                <a href='$lienDocument' style='color: #0A1F44; text-decoration: underline; font-weight: bold;'>Accéder à l'espace de dépôt de documents</a><br><br>

                Lors de votre première connexion, vous devrez confirmer votre adresse email et créer un mot de passe.<br><br>

                Vous pourrez ensuite soumettre les documents demandés via un formulaire sécurisé, en conformité avec les normes RGPD.<br><br>

                Nous vous remercions de votre confiance et restons à votre disposition pour toute information complémentaire.<br><br>

                Nous espérons vous rencontrer lors de cette réunion et entamer une collaboration durable pour la gestion de votre copropriété.<br><br>

                Bien cordialement, <br><br>
                <b>Ben PADONOU</b><br>
                Conseiller dédié – Cabinet Bruno<br>
                📞 01 40 35 53 56 <br>
                ✉ relationclient@cabinetbruno.fr<br>
                🌐 www.cabinetbruno.fr<br>
                🏢 130 avenue Pablo Picasso, 92000 Nanterre<br>

                    ";
                $destinataire = $row->idCompanyGroupF['email'];
                $cc = [];
                $tabFiles = [];
                $fileNames = [];
                $subject = "Invitation à une réunion en ligne – Cabinet Bruno";
                $tabTo = explode(";", $destinataire);
                foreach ($tabTo as $key => $value) {
                    if ($value != "") {
                        $role = new Role();
                        $response = $role::mailCBWithFiles($value, $subject, $bodyMessage, $cc, $tabFiles, $fileNames);
                    }
                }
            } else if ($pourcentage < $presence && $diff == $delai) {
                if (!empty($row->idCompanyGroupF) && !empty($row->idCompanyGroupF['email'])) {
                    $dateConvenue = $row->dateConvenue instanceof DateTime
                        ? clone $row->dateConvenue
                        : new DateTime($row->dateConvenue);

                    $bodyMessageAnnulation = "<p style='text-align:justify'>Bonjour " . $row->idCompanyGroupF['name'] . ",<br><br><br>
                    Je vous informe que le rendez-vous en visioconférence prévu pour : <br><br>

                    Date : <b>" . $dateConvenue->format("Y-m-d") . "</b> <br>

                    Heure : <b>" . $dateConvenue->format("H:i") . "</b> <br><br>

                    est <b>annulé</b> en raison d'un nombre insuffisant de confirmations de présence.<br><br>

                    Nous avons actuellement un taux de présence de <b>" . number_format($pourcentage, 2) . "%</b>, ce qui est inférieur au minimum requis de <b>" . $presence . "%</b>.<br><br>

                    Nous restons à vous enverrons un nouveau sondage pour choisir une nouvelle date. <br><br>

                    N'hésitez pas à me contacter au 01 40 35 53 56 ou à relationclient@cabinetbruno.fr si vous avez des questions. <br><br>

                    Bien cordialement, <br><br>
                    <b>Ben PADONOU</b><br>
                    Conseiller dédié – Cabinet Bruno<br>
                    📞 01 40 35 53 56 <br>
                    ✉ relationclient@cabinetbruno.fr<br>
                    🌐 www.cabinetbruno.fr<br>
                    🏢 218, Rue de Bellevue –92700 Colombes<br>

                        ";

                    $destinataire = $row->idCompanyGroupF['email'];
                    $cc = [];
                    $tabFiles = [];
                    $fileNames = [];
                    $subject = "Annulation du rendez-vous en visioconférence – Cabinet Bruno";
                    $tabTo = explode(";", $destinataire);
                    foreach ($tabTo as $key => $value) {
                        if ($value != "") {
                            $role = new Role();
                            $response = $role::mailCBWithFiles($value, $subject, $bodyMessageAnnulation, $cc, $tabFiles, $fileNames);
                        }
                    }

                    $idImmeubleAnnule = $row->idImmeubleF ?? null;
                    if (!empty($idImmeubleAnnule) && !isset($immeublesAnnules[$idImmeubleAnnule])) {
                        createHistoriqueGroup('Annulation de la réunion avant vente pour l\'immeuble ' . $idImmeubleAnnule . ' - Taux de présence insuffisant (' . number_format($pourcentage, 2) . '%)', "systeme wbcc000", 518, null, null, $idImmeubleAnnule);

                        $this->sendAnnulationNotificationToTeleoperateur($idImmeubleAnnule, $row->dateConvenue, $pourcentage);

                        $this->getInteresseSyndic($idImmeubleAnnule);
                        $immeublesAnnules[$idImmeubleAnnule] = true;
                    }
                }
            } else {
                echo "Rendez-vous non effectué. Vérifier presence ou delai";
            }
        }

        return [
            'immeuble' => $immeuble,
            'nombre_presence' => $nombrePresence,
            'pourcentage' => $pourcentage,
            'diff' => $diff,
            'results' => $results,
        ];
    }
    public function insertReunionAvantVente($row, $dateDebut, $dateFin, $lienVisio)
    {
        try {
            $year = date("Y");
            $sqlCount = "SELECT COUNT(*) AS total 
                         FROM wbccgroup_reunion 
                         WHERE YEAR(dateCreationReunion) = :year";

            $this->db->query($sqlCount);
            $this->db->bind(':year', $year);
            $countRow = $this->db->single();
            $numeroReunion = "R" . $year . "-" . str_pad($countRow->total + 1, 5, "0", STR_PAD_LEFT);

            $sql = "INSERT INTO wbccgroup_reunion 
                        (
                            numeroReunion,
                            intituleReunion,
                            objetReunion,
                            typeReunion,
                            dateCreationReunion,
                            dateDReunion,
                            dateFinReunion,
                            detail,
                            modeReunion,
                            fait_par,
                            fait_pour,
                            etat,
                            statut,
                            modeAccessParticipant,
                            presidantReunion                          
                        )
                    VALUES
                        (
                            :numeroReunion,
                            :intituleReunion,
                            :objetReunion,
                            :typeReunion,
                            :dateCreationReunion,
                            :dateDReunion,
                            :dateFinReunion,
                            :detail,
                            :modeReunion,
                            :fait_par,
                            :fait_pour,
                            :etat,
                            :statut,
                            :modeAccessParticipant,
                            :presidantReunion
                        )";

            $this->db->query($sql);

            $this->db->bind(':numeroReunion', $numeroReunion);
            $this->db->bind(':intituleReunion', "Réunion Avant Vente immeuble– " . ($row->numeroImmeuble ?? ''));
            $this->db->bind(':objetReunion', "Préparation réunion collective – Immeuble " . ($row->numeroImmeuble ?? ''));
            $this->db->bind(':typeReunion', 3);

            $this->db->bind(':dateCreationReunion', date("Y-m-d H:i:s"));
            $this->db->bind(':dateDReunion', $dateDebut);
            $this->db->bind(':dateFinReunion', $dateFin);
            $this->db->bind(':modeReunion', "presentiel");
            $this->db->bind(':fait_par', 6);
            $this->db->bind(':fait_pour', 6);
            $this->db->bind(':etat', 1);
            $this->db->bind(':statut', 0);
            $this->db->bind(':modeAccessParticipant', 1);
            $this->db->bind(':presidantReunion', "Ben PADONOU");

            $detail = "Réunion générée automatiquement :
            Company : " . $row->idCompanyGroupF['name'] . "
            Immeuble : " . ($row->numeroImmeuble ?? '') . "
            Lien visio : " . $lienVisio;

            $this->db->bind(':detail', $detail);
            $this->db->execute();

            return $numeroReunion;
        } catch (Exception $e) {
            error_log("Erreur insertReunionAvantVente : " . $e->getMessage());
            return false;
        }
    }
    public function findReunionByNumero($numeroReunion)
    {
        $this->db->query("SELECT * FROM wbccgroup_reunion WHERE numeroReunion = :numeroReunion");
        $this->db->bind(':numeroReunion', $numeroReunion);
        return $this->db->single();
    }
    public function insertReunionImmeuble($idReunion, $immeuble)
    {
        $sql = "INSERT INTO wbccgroup_reunion_immeuble (idReunionF, idImmeubleF) VALUES (:idReunionF, :idImmeubleF)";
        $this->db->query($sql);
        $this->db->bind(':idReunionF', $idReunion);
        $this->db->bind(':idImmeubleF', $immeuble);
        $this->db->execute();
        return true;
    }
    public function insertReunionParticipant($idReunionF, $idContactF = null, $idCompanyF = null)
    {
        if (empty($idReunionF)) {
            return false;
        }

        if (is_null($idContactF) && is_null($idCompanyF)) {
            return false;
        }

        $sql = "INSERT INTO wbccgroup_reunion_participant (idReunionF, idContactF, idCompanyF) 
                VALUES (:idReunionF, :idContactF, :idCompanyF)";

        $this->db->query($sql);
        $this->db->bind(':idReunionF', $idReunionF);

        if (is_null($idContactF)) {
            $this->db->bind(':idContactF', null, PDO::PARAM_NULL);
        } else {
            $this->db->bind(':idContactF', $idContactF);
        }

        if (is_null($idCompanyF)) {
            $this->db->bind(':idCompanyF', null, PDO::PARAM_NULL);
        } else {
            $this->db->bind(':idCompanyF', $idCompanyF);
        }

        $this->db->execute();

        return true;
    }
    public function listImmeubles()
    {
        $this->db->query("SELECT * FROM wbccgroup_immeuble");
        $immeubles = $this->db->resultSet();
        foreach ($immeubles as $immeuble) {
            $immeuble->teleoperateur = $this->getUserById($immeuble->idTeleoperateur);
        }
        return $immeubles;
    }
    public function getUserById($id)
    {
        $this->db->query("SELECT prenomContact, nomContact FROM wbcc_contact WHERE idContact = :id");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }
    public function getImmeubleById($idImmeuble)
    {
        $this->db->query("SELECT * FROM wbccgroup_immeuble WHERE idImmeuble = :idImmeuble");
        $this->db->bind(':idImmeuble', $idImmeuble);
        $immeuble = $this->db->single();
        if ($immeuble) {
            $immeuble->teleoperateur = $this->getUserById($immeuble->idTeleoperateur);

            $this->db->query("SELECT ci.idCompanyF 
                              FROM wbccgroup_company_immeuble ci
                              INNER JOIN wbccgroup_company c ON ci.idCompanyF = c.idCompany
                              WHERE ci.idImmeubleF = :idImmeuble
                              AND c.category LIKE 'Copro'");
            $this->db->bind(':idImmeuble', $idImmeuble);
            $companyIds = $this->db->resultSet();
            $immeuble->companies = [];
            foreach ($companyIds as $row) {
                if (!empty($row->idCompanyF)) {
                    $company = $this->findCompanyById($row->idCompanyF);
                    if ($company) {
                        $immeuble->companies[] = $company;
                    }
                }
            }

            $this->db->query("SELECT ci.idContactF 
                              FROM wbccgroup_contact_immeuble ci
                              INNER JOIN wbccgroup_contact c ON ci.idContactF = c.idContact
                              WHERE ci.idImmeubleF = :idImmeuble
                              AND c.statut LIKE 'Copro'");
            $this->db->bind(':idImmeuble', $idImmeuble);
            $contactIds = $this->db->resultSet();
            $immeuble->contacts = [];
            foreach ($contactIds as $row) {
                if (!empty($row->idContactF)) {
                    $contact = $this->findContactById($row->idContactF);
                    if ($contact) {
                        $immeuble->contacts[] = $contact;
                    }
                }
            }

            // Locataires : contacts non copropriétaires liés à l'immeuble
            $sqlLocatairesContact = "SELECT DISTINCT c.idContact, c.numeroContact, c.prenom, c.nom, c.email, c.tel, c.adresse, c.statut
                              FROM wbccgroup_contact c
                              INNER JOIN wbccgroup_contact_immeuble ci ON ci.idContactF = c.idContact
                              WHERE ci.idImmeubleF = :idImmeuble
                              AND (c.statut NOT LIKE 'Copro')
                              ORDER BY c.nom ASC, c.prenom ASC";
            $this->db->query($sqlLocatairesContact);
            $this->db->bind(':idImmeuble', $idImmeuble);
            $immeuble->locatairesContact = $this->db->resultSet();

            // Locataires : entreprises non copropriétaires liées à l'immeuble
            $sqlLocatairesCompany = "SELECT DISTINCT c.idCompany, c.numeroCompany, c.name, c.email, c.businessPhone, c.category
                              FROM wbccgroup_company c
                              INNER JOIN wbccgroup_company_immeuble ci ON ci.idCompanyF = c.idCompany
                              WHERE ci.idImmeubleF = :idImmeuble
                              AND (c.category NOT LIKE 'Copro')
                              ORDER BY c.name ASC";
            $this->db->query($sqlLocatairesCompany);
            $this->db->bind(':idImmeuble', $idImmeuble);
            $immeuble->locatairesCompany = $this->db->resultSet();

            $immeuble->companiesProspectes = [];
            $immeuble->companiesChauds = [];
            $immeuble->companiesFroids = [];
            $immeuble->companiesNonProspectes = [];

            foreach ($companyIds as $row) {
                if (!empty($row->idCompanyF)) {
                    $company = $this->findCompanyById($row->idCompanyF);
                    if ($company) {
                        $this->db->query("SELECT nouveauSyndicQuestion FROM {$this->tableCb} 
                                        WHERE idCompanyGroupF = :idCompany 
                                        LIMIT 1");
                        $this->db->bind(':idCompany', $row->idCompanyF);
                        $questRow = $this->db->single();

                        if (!$questRow) {
                            $immeuble->companiesNonProspectes[] = $company;
                        } else {
                            $nouveauSyndicQuestion = $questRow->nouveauSyndicQuestion;
                            $normalizedAnswer = is_string($nouveauSyndicQuestion)
                                ? strtolower(trim($nouveauSyndicQuestion))
                                : $nouveauSyndicQuestion;

                            if ($normalizedAnswer === 'oui' || $normalizedAnswer === 'non') {
                                $immeuble->companiesProspectes[] = $company;

                                if ($normalizedAnswer === 'oui') {
                                    $immeuble->companiesChauds[] = $company;
                                } elseif ($normalizedAnswer === 'non') {
                                    $immeuble->companiesFroids[] = $company;
                                }
                            } else {
                                $immeuble->companiesNonProspectes[] = $company;
                            }
                        }
                    }
                }
            }

            $immeuble->contactsProspectes = [];
            $immeuble->contactsChauds = [];
            $immeuble->contactsFroids = [];
            $immeuble->contactsNonProspectes = [];

            foreach ($contactIds as $row) {
                if (!empty($row->idContactF)) {
                    $contact = $this->findContactById($row->idContactF);
                    if ($contact) {
                        $this->db->query("SELECT nouveauSyndicQuestion FROM {$this->tableCb} 
                                        WHERE idContactGroupF = :idContact 
                                        LIMIT 1");
                        $this->db->bind(':idContact', $row->idContactF);
                        $questRow = $this->db->single();

                        if (!$questRow) {
                            $immeuble->contactsNonProspectes[] = $contact;
                        } else {
                            $nouveauSyndicQuestion = $questRow->nouveauSyndicQuestion;
                            $normalizedAnswer = is_string($nouveauSyndicQuestion)
                                ? strtolower(trim($nouveauSyndicQuestion))
                                : $nouveauSyndicQuestion;

                            if ($normalizedAnswer === 'oui' || $normalizedAnswer === 'non') {
                                $immeuble->contactsProspectes[] = $contact;

                                if ($normalizedAnswer === 'oui') {
                                    $immeuble->contactsChauds[] = $contact;
                                } elseif ($normalizedAnswer === 'non') {
                                    $immeuble->contactsFroids[] = $contact;
                                }
                            } else {
                                $immeuble->contactsNonProspectes[] = $contact;
                            }
                        }
                    }
                }
            }
        }
        return $immeuble;
    }
    public function getTeleoperateurs()
    {
        $this->db->query("SELECT u.idUtilisateur, c.idContact, c.prenomContact, c.nomContact, c.fullName 
                    FROM wbcc_utilisateur u 
                    INNER JOIN wbcc_contact c ON u.idContactF = c.idContact 
                    INNER JOIN wbcc_roles r ON u.role = r.idRole 
                    WHERE (r.libelleRole = 'Télé-Opérateur' OR u.isTeleOperateur = 1) 
                 
                    ORDER BY c.fullName ASC");
        $teleoperateurs = $this->db->resultSet();
        return $teleoperateurs;
    }

    public function getLotsByCompany($idCompany)
    {
        if (empty($idCompany)) {
            return [];
        }

        $this->db->query("SELECT l.*, cl.liaison 
                         FROM wbccgroup_lot l
                         INNER JOIN wbccgroup_company_lot cl ON cl.idLotF = l.idApp
                         WHERE cl.idCompanyF = :idCompany");
        $this->db->bind(':idCompany', $idCompany);
        $lots = $this->db->resultSet();

        foreach ($lots as $lot) {
            $lot->liaison = $lot->liaison ?? null;
        }

        return $lots;
    }

    public function getLotsByContact($idContact)
    {
        if (empty($idContact)) {
            return [];
        }

        $this->db->query("SELECT l.*, cl.liaison 
                         FROM wbccgroup_lot l
                         INNER JOIN wbccgroup_contact_lot cl ON cl.idLotF = l.idApp
                         WHERE cl.idContactF = :idContact");
        $this->db->bind(':idContact', $idContact);
        $lots = $this->db->resultSet();

        foreach ($lots as $lot) {
            $lot->liaison = $lot->liaison ?? null;
        }

        return $lots;
    }

    public function interetTotal($idImmeuble)
    {
        $immeuble = $this->getImmeubleById($idImmeuble);

        if (!$immeuble) {
            return 0;
        }

        $totalChauds = count($immeuble->companiesChauds ?? []) + count($immeuble->contactsChauds ?? []);

        $totalProspectes = count($immeuble->companiesProspectes ?? []) + count($immeuble->contactsProspectes ?? []);

        if ($totalProspectes == 0) {
            return 0;
        }

        $pourcentage = ($totalChauds / $totalProspectes) * 100;

        return round($pourcentage, 2);
    }

    public function getHistoriqueByImmeuble($idImmeuble)
    {
        $this->db->query("SELECT * FROM wbccgroup_history WHERE idImmeubleF = :idImmeuble");
        $this->db->bind(':idImmeuble', $idImmeuble);
        return $this->db->resultSet();
    }

    public function getRICByImmeuble($idImmeuble)
    {
        if (empty($idImmeuble)) {
            return [];
        }

        $sql = "SELECT r.* 
                FROM wbccgroup_reunion r
                INNER JOIN wbccgroup_reunion_immeuble ri ON ri.idReunionF = r.idReunion
                WHERE ri.idImmeubleF = :idImmeuble
                ORDER BY r.dateDReunion DESC";

        $this->db->query($sql);
        $this->db->bind(':idImmeuble', $idImmeuble);
        $reunions = $this->db->resultSet();

        foreach ($reunions as $reunion) {
            $reunion->participants = [];

            $sqlParticipants = "SELECT rp.*, 
                                       c.idContact, c.numeroContact, c.prenom, c.nom, c.email AS contactEmail, c.tel,
                                       comp.idCompany, comp.numeroCompany, comp.name AS companyName, comp.email AS companyEmail, comp.businessPhone
                                FROM wbccgroup_reunion_participant rp
                                LEFT JOIN wbccgroup_contact c ON rp.idContactF = c.idContact
                                LEFT JOIN wbccgroup_company comp ON rp.idCompanyF = comp.idCompany
                                WHERE rp.idReunionF = :idReunion";

            $this->db->query($sqlParticipants);
            $this->db->bind(':idReunion', $reunion->idReunion);
            $participants = $this->db->resultSet();

            foreach ($participants as $participant) {
                $participantData = [];

                if (!empty($participant->idContact)) {
                    $participantData = [
                        'type' => 'contact',
                        'id' => $participant->idContact,
                        'numero' => $participant->numeroContact,
                        'nom' => trim(($participant->prenom ?? '') . ' ' . ($participant->nom ?? '')),
                        'email' => $participant->contactEmail,
                        'telephone' => $participant->tel
                    ];
                } elseif (!empty($participant->idCompany)) {
                    $participantData = [
                        'type' => 'company',
                        'id' => $participant->idCompany,
                        'numero' => $participant->numeroCompany,
                        'nom' => $participant->companyName,
                        'email' => $participant->companyEmail,
                        'telephone' => $participant->businessPhone
                    ];
                }

                if (!empty($participantData)) {
                    $reunion->participants[] = $participantData;
                }
            }

            $reunion->ordresDuJour = [];

            $sqlOrdresDuJour = "SELECT odj.id, odj.ordreDuJour 
                                FROM wbccgroup_ordre_du_jour odj
                                INNER JOIN wbccgroup_ordre_du_jour_reunion odjr ON odjr.idOrdreDuJourF = odj.id
                                WHERE odjr.idReunionF = :idReunion
                                ORDER BY odj.id ASC";

            $this->db->query($sqlOrdresDuJour);
            $this->db->bind(':idReunion', $reunion->idReunion);
            $ordresDuJour = $this->db->resultSet();

            foreach ($ordresDuJour as $ordreDuJour) {
                $reunion->ordresDuJour[] = [
                    'id' => $ordreDuJour->id ?? null,
                    'ordreDuJour' => $ordreDuJour->ordreDuJour ?? null
                ];
            }
        }

        return $reunions;
    }

    public function getAllOrdresDuJour()
    {
        $this->db->query("SELECT * FROM wbccgroup_ordre_du_jour");
        return $this->db->resultSet();
    }
    public function deleteOrdresDuJourByReunion($idReunion, $idOrdreDuJour)
    {
        $this->db->query("DELETE FROM wbccgroup_ordre_du_jour_reunion WHERE idReunionF = :idReunion AND idOrdreDuJourF = :idOrdreDuJour");
        $this->db->bind(':idReunion', $idReunion);
        $this->db->bind(':idOrdreDuJour', $idOrdreDuJour);
        return $this->db->execute();
    }
    public function addOrdresDuJourByReunion($idReunion, $idOrdreDuJour)
    {
        $this->db->query("INSERT INTO wbccgroup_ordre_du_jour_reunion (idReunionF, idOrdreDuJourF) VALUES (:idReunionF, :idOrdreDuJourF)");
        $this->db->bind(':idReunionF', $idReunion);
        $this->db->bind(':idOrdreDuJourF', $idOrdreDuJour);
        return $this->db->execute();
    }

    /////////////////////////////////////////////////////3 DATES////////////////////////////////////////
    public function getInteresseSyndic($idImmeuble)
    {
        if (empty($idImmeuble)) {
            return [
                'total' => 0,
                'nombreOui' => 0,
                'pourcentageOui' => 0.0,
            ];
        }

        $this->db->query("
            SELECT DISTINCT ci.idContactF AS id
            FROM wbccgroup_contact_immeuble ci
            WHERE ci.idImmeubleF = :idImmeuble
        ");
        $this->db->bind(':idImmeuble', $idImmeuble);
        $contactRows = $this->db->resultSet();
        $contactIds = [];
        foreach ($contactRows as $r) {
            if (!empty($r->id)) {
                $contactIds[] = (int) $r->id;
            }
        }

        $this->db->query("
            SELECT DISTINCT ci.idCompanyF AS id
            FROM wbccgroup_company_immeuble ci
            WHERE ci.idImmeubleF = :idImmeuble
        ");
        $this->db->bind(':idImmeuble', $idImmeuble);
        $companyRows = $this->db->resultSet();
        $companyIds = [];
        foreach ($companyRows as $r) {
            if (!empty($r->id)) {
                $companyIds[] = (int) $r->id;
            }
        }

        $total = count($contactIds) + count($companyIds);

        if ($total === 0) {
            return [
                'total' => 0,
                'nombreOui' => 0,
                'pourcentageOui' => 0.0,
            ];
        }

        $ouiContacts = 0;
        if (!empty($contactIds)) {
            $placeholders = [];
            foreach ($contactIds as $i => $_) {
                $placeholders[] = ':c' . $i;
            }
            $sqlOuiContacts = "
                SELECT DISTINCT cb.idContactGroupF AS id
                FROM {$this->tableCb} cb
                WHERE cb.idContactGroupF IN (" . implode(',', $placeholders) . ")
                  AND LOWER(TRIM(cb.nouveauSyndicQuestion)) = 'oui'
            ";
            $this->db->query($sqlOuiContacts);
            foreach ($contactIds as $i => $id) {
                $this->db->bind(':c' . $i, $id);
            }
            $rows = $this->db->resultSet();
            $ouiContacts = is_array($rows) ? count($rows) : 0;
        }

        $ouiCompanies = 0;
        if (!empty($companyIds)) {
            $placeholders = [];
            foreach ($companyIds as $i => $_) {
                $placeholders[] = ':p' . $i;
            }
            $sqlOuiCompanies = "
                SELECT DISTINCT cb.idCompanyGroupF AS id
                FROM {$this->tableCb} cb
                WHERE cb.idCompanyGroupF IN (" . implode(',', $placeholders) . ")
                  AND LOWER(TRIM(cb.nouveauSyndicQuestion)) = 'oui'
            ";
            $this->db->query($sqlOuiCompanies);
            foreach ($companyIds as $i => $id) {
                $this->db->bind(':p' . $i, $id);
            }
            $rows = $this->db->resultSet();
            $ouiCompanies = is_array($rows) ? count($rows) : 0;
        }

        $nombreOui = $ouiContacts + $ouiCompanies;

        $pourcentage = $total > 0 ? round(($nombreOui / $total) * 100, 2) : 0.0;
        $propositionsDates = [];
        $mailing = [
            'envoyes' => 0,
            'ignores' => 0,
            'erreurs' => 0,
        ];
        if ($pourcentage >= 20.0) {
            $propositionsDates = $this->generatePropositionsDates();
            $dateIds = $this->insertPropositionsDatesForImmeuble($idImmeuble, $propositionsDates);
            $mailing = $this->sendInteresseSyndicEmailToImmeuble(
                $idImmeuble,
                $propositionsDates,
                $contactIds,
                $companyIds,
                is_array($dateIds) ? $dateIds : []
            );

            if (!empty($mailing['envoyes']) && (int) $mailing['envoyes'] > 0) {
                $this->updateDeclenchementDateImmeuble($idImmeuble);
                $this->updateStatusCampagneCbImmeuble($idImmeuble, '2');
                createHistoriqueGroup('Déclenchement du mail de sondage pour l\'immeuble ' . $idImmeuble, "systeme wbcc000", 518, null, null, $idImmeuble);
                $this->sendSondageNotificationToTeleoperateur($idImmeuble, $propositionsDates);
            }
        }

        return [
            'total' => $total,
            'nombreOui' => $nombreOui,
            'pourcentageOui' => $pourcentage,
            'propositionsDates' => $propositionsDates,
            'mailing' => $mailing,
        ];
    }

    private function generatePropositionsDates()
    {
        $now = new DateTimeImmutable('now');
        $nextMonday = $now->modify('next monday')->setTime(9, 0, 0);
        $propositionsDates = [
            $nextMonday->format('Y-m-d H:i:s'),
            $nextMonday->modify('+1 day')->setTime(12, 0, 0)->format('Y-m-d H:i:s'),
            $nextMonday->modify('+2 day')->setTime(18, 0, 0)->format('Y-m-d H:i:s')
        ];
        return $propositionsDates;
    }

    private function updateStatusCampagneCbImmeuble($idImmeuble, $statusCampagneCB)
    {
        if (empty($idImmeuble)) {
            return false;
        }

        $this->db->query("
            UPDATE wbccgroup_immeuble
            SET statusCampagneCB = :status
            WHERE idImmeuble = :idImmeuble
        ");
        $this->db->bind(':status', $statusCampagneCB);
        $this->db->bind(':idImmeuble', $idImmeuble);

        return $this->db->execute();
    }

    private function updateDeclenchementDateImmeuble($idImmeuble)
    {
        if (empty($idImmeuble)) {
            return false;
        }

        $this->db->query("
            UPDATE wbccgroup_immeuble
            SET declenchementDate = NOW()
            WHERE idImmeuble = :idImmeuble
        ");
        $this->db->bind(':idImmeuble', $idImmeuble);

        return $this->db->execute();
    }

    private function insertPropositionsDatesForImmeuble($idImmeuble, array $propositionsDates)
    {
        if (empty($idImmeuble) || empty($propositionsDates)) {
            return false;
        }

        try {
            $this->db->beginTransac();
            $out = [];

            foreach ($propositionsDates as $d) {
                $dateStr = (string) $d;
                if ($dateStr === '') {
                    continue;
                }

                $numeroDate = null;
                $idDate = null;

                for ($attempt = 0; $attempt < 5; $attempt++) {
                    $numeroDate = $this->generateNumeroDate($idImmeuble);
                    try {
                        $this->db->query("INSERT INTO wbccgroup_date (date, numeroDate) VALUES (:date, :numeroDate)");
                        $this->db->bind(':date', $dateStr);
                        $this->db->bind(':numeroDate', $numeroDate);
                        $this->db->execute();
                        break;
                    } catch (Exception $e) {
                        if (stripos($e->getMessage(), 'duplicate') !== false) {
                            $numeroDate = null;
                            continue;
                        }
                        throw $e;
                    }
                }

                if (empty($numeroDate)) {
                    throw new Exception('Impossible de générer un numeroDate unique');
                }

                $this->db->query("SELECT id FROM wbccgroup_date WHERE numeroDate = :numeroDate LIMIT 1");
                $this->db->bind(':numeroDate', $numeroDate);
                $row = $this->db->single();
                if (empty($row) || empty($row->id)) {
                    throw new Exception('Insertion date OK mais id introuvable via numeroDate');
                }
                $idDate = (int) $row->id;
                $out[] = $idDate;

                $this->db->query("
                    SELECT id
                    FROM wbccgroup_date_immeuble_reunion
                    WHERE idDateF = :idDateF
                      AND idImmeubleF = :idImmeubleF
                      AND idReunionF IS NULL
                      AND validation = 0
                    LIMIT 1
                ");

                $this->db->bind(':idDateF', $idDate);
                $this->db->bind(':idImmeubleF', $idImmeuble);
                $link = $this->db->single();

                if (empty($link) || empty($link->id)) {
                    $this->db->query("
                        INSERT INTO wbccgroup_date_immeuble_reunion (idDateF, idImmeubleF, idReunionF, validation)
                        VALUES (:idDateF, :idImmeubleF, NULL, 0)
                    ");
                    $this->db->bind(':idDateF', $idDate);
                    $this->db->bind(':idImmeubleF', $idImmeuble);
                    $this->db->execute();
                }
            }

            $this->db->validTransac();
            return $out;
        } catch (Exception $e) {
            try {
                $this->db->rollBack();
            } catch (Exception $_) {
                // ignore rollback errors
            }
            error_log("Erreur insertPropositionsDatesForImmeuble ($idImmeuble) : " . $e->getMessage());
            return false;
        }
    }

    private function generateNumeroDate($idImmeuble)
    {
        $ts = (new DateTimeImmutable('now'))->format('Ymd\\THis');
        $rand = bin2hex(random_bytes(3));
        return 'CB-IM' . (int) $idImmeuble . '-' . $ts . '-' . $rand;
    }

    private function sendInteresseSyndicEmailToImmeuble($idImmeuble, array $propositionsDates, array $contactIds, array $companyIds, array $dateIds = [])
    {
        $result = [
            'envoyes' => 0,
            'ignores' => 0,
            'erreurs' => 0,
        ];

        $immeuble = $this->getImmeubleById($idImmeuble);
        $immeubleLabel = '';
        if (!empty($immeuble)) {
            $immeubleLabel = trim(($immeuble->numeroImmeuble ?? '') . ' ' . ($immeuble->adresse ?? '') . ' ' . ($immeuble->ville ?? ''));
        }
        if ($immeubleLabel === '') {
            $immeubleLabel = "ID " . $idImmeuble;
        }

        $subject = "Proposition de créneaux – Immeuble " . $immeubleLabel;

        $colors = ['#0d6efd', '#198754', '#dc3545'];
        $joursFr = [
            'Monday' => 'Lundi',
            'Tuesday' => 'Mardi',
            'Wednesday' => 'Mercredi',
            'Thursday' => 'Jeudi',
            'Friday' => 'Vendredi',
            'Saturday' => 'Samedi',
            'Sunday' => 'Dimanche',
        ];

        $cc = [];
        $tabFiles = [];
        $fileNames = [];

        $role = new Role();

        foreach ($contactIds as $idContact) {
            $c = $this->findContactById($idContact);
            $rawEmail = $c->email ?? null;
            foreach ($this->extractEmails($rawEmail) as $dest) {
                if (!filter_var($dest, FILTER_VALIDATE_EMAIL)) {
                    $result['ignores']++;
                    continue;
                }
                $buttons = $this->buildDateChoiceButtons($idImmeuble, $propositionsDates, $dateIds, (int) $idContact, null, $colors, $joursFr);
                $bodyMessage = $this->buildInteresseEmailBody($buttons);
                try {
                    $role::mailCBWithFiles($dest, $subject, $bodyMessage, $cc, $tabFiles, $fileNames);
                    $result['envoyes']++;
                } catch (Exception $e) {
                    $result['erreurs']++;
                    error_log("Erreur envoi mail getInteresseSyndic ($idImmeuble) vers $dest (contact $idContact) : " . $e->getMessage());
                }
            }
        }

        // Envoi personnalisé par company
        foreach ($companyIds as $idCompany) {
            $c = $this->findCompanyById($idCompany);
            $rawEmail = $c->email ?? null;
            foreach ($this->extractEmails($rawEmail) as $dest) {
                if (!filter_var($dest, FILTER_VALIDATE_EMAIL)) {
                    $result['ignores']++;
                    continue;
                }
                $buttons = $this->buildDateChoiceButtons($idImmeuble, $propositionsDates, $dateIds, null, (int) $idCompany, $colors, $joursFr);
                $bodyMessage = $this->buildInteresseEmailBody($buttons);
                try {
                    $role::mailCBWithFiles($dest, $subject, $bodyMessage, $cc, $tabFiles, $fileNames);
                    $result['envoyes']++;
                } catch (Exception $e) {
                    $result['erreurs']++;
                    error_log("Erreur envoi mail getInteresseSyndic ($idImmeuble) vers $dest (company $idCompany) : " . $e->getMessage());
                }
            }
        }

        return $result;
    }

    private function extractEmails($raw): array
    {
        $out = [];
        foreach (explode(';', (string) $raw) as $part) {
            $part = strtolower(trim($part));
            if ($part !== '') {
                $out[] = $part;
            }
        }
        return array_values(array_unique($out));
    }

    private function buildInteresseEmailBody(string $buttonsHtml): string
    {
        return "<p style='text-align:justify'>
            Bonjour,<br><br>
            Suite à votre intérêt, voici 3 propositions de créneaux pour la semaine prochaine :<br><br>
            $buttonsHtml<br><br>
            Cliquez sur le créneau qui vous convient pour confirmer.<br><br>
            Bien cordialement,
        </p>";
    }

    private function buildDateChoiceButtons($idImmeuble, array $propositionsDates, array $dateIds, $idContact, $idCompany, array $colors, array $joursFr): string
    {
        $buttons = '';
        foreach ($propositionsDates as $idx => $d) {
            $bg = $colors[$idx] ?? '#0d6efd';
            $idDate = $dateIds[$idx] ?? null;

            try {
                $dt = new DateTime($d);
                $jourEn = $dt->format('l');
                $jour = $joursFr[$jourEn] ?? $jourEn;
                $label = $jour . ' ' . $dt->format('d/m/Y') . " à " . $dt->format('H\\hi');
            } catch (Exception $e) {
                $label = (string) $d;
            }

            $labelEsc = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');

            if (!empty($idDate)) {
                $token = $this->buildDateChoiceToken((int) $idDate, (int) $idImmeuble, $idContact ? (int) $idContact : null, $idCompany ? (int) $idCompany : null);
                $href = URLROOT . "/public/json/campagne_cabinet_bruno/CampagneCb.php?action=chooseDateCopro&t=" . urlencode($token);
                $buttons .= "<a href=\"" . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . "\" style=\"text-decoration:none;\"><span style=\"display:inline-block;cursor:pointer;padding:10px 14px;margin:6px 8px 0 0;background:$bg;color:#ffffff;border-radius:6px;font-weight:600;font-family:Arial,sans-serif;\">$labelEsc</span></a>";
            } else {
                $buttons .= "<span style=\"display:inline-block;padding:10px 14px;margin:6px 8px 0 0;background:$bg;color:#ffffff;border-radius:6px;font-weight:600;font-family:Arial,sans-serif;\">$labelEsc</span>";
            }
        }
        return $buttons;
    }

    private function buildDateChoiceToken(int $idDate, int $idImmeuble, ?int $idContact, ?int $idCompany): string
    {
        $payload = [
            'idDate' => $idDate,
            'idImmeuble' => $idImmeuble,
            'idContact' => $idContact,
            'idCompany' => $idCompany,
            'exp' => time() + 72 * 3600,
            // 'exp' => time() + 5 * 60,
        ];
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES);
        $b64 = rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $b64, JWT_SECRET);
        return $b64 . '.' . $sig;
    }

    public function chooseDateCoproFromToken(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return ['success' => false, 'message' => 'Token invalide'];
        }
        [$b64, $sig] = $parts;
        $expected = hash_hmac('sha256', $b64, JWT_SECRET);
        if (!hash_equals($expected, $sig)) {
            return ['success' => false, 'message' => 'Signature invalide'];
        }

        $json = base64_decode(strtr($b64, '-_', '+/'));
        $data = json_decode($json, true);
        if (!is_array($data)) {
            return ['success' => false, 'message' => 'Payload invalide'];
        }
        if (!empty($data['exp']) && time() > (int) $data['exp']) {
            return ['success' => false, 'message' => 'Lien expiré'];
        }

        $idDate = (int) ($data['idDate'] ?? 0);
        $idImmeuble = (int) ($data['idImmeuble'] ?? 0);
        $idContact = !empty($data['idContact']) ? (int) $data['idContact'] : null;
        $idCompany = !empty($data['idCompany']) ? (int) $data['idCompany'] : null;

        if ($idDate <= 0 || $idImmeuble <= 0 || (empty($idContact) && empty($idCompany))) {
            return ['success' => false, 'message' => 'Données manquantes'];
        }

        // Vérifie que la date est bien associée à l'immeuble
        $this->db->query("
            SELECT id
            FROM wbccgroup_date_immeuble_reunion
            WHERE idDateF = :idDateF
              AND idImmeubleF = :idImmeubleF
              AND idReunionF IS NULL
              AND validation = 0
            LIMIT 1
        ");
        $this->db->bind(':idDateF', $idDate);
        $this->db->bind(':idImmeubleF', $idImmeuble);
        $link = $this->db->single();
        if (empty($link) || empty($link->id)) {
            return ['success' => false, 'message' => 'Date non associée à cet immeuble'];
        }

        // Anti-doublon (une seule fois par destinataire et date)
        $this->db->query("
            SELECT id
            FROM wbccgroup_date_copro
            WHERE idDateF = :idDateF
              AND " . ($idCompany ? "idCompanyF = :idCompanyF" : "idCompanyF IS NULL") . "
              AND " . ($idContact ? "idContactF = :idContactF" : "idContactF IS NULL") . "
            LIMIT 1
        ");
        $this->db->bind(':idDateF', $idDate);
        if ($idCompany) {
            $this->db->bind(':idCompanyF', $idCompany);
        }
        if ($idContact) {
            $this->db->bind(':idContactF', $idContact);
        }
        $exists = $this->db->single();
        if (!empty($exists) && !empty($exists->id)) {
            return ['success' => true, 'message' => 'Choix déjà enregistré'];
        }

        $this->db->query("
            INSERT INTO wbccgroup_date_copro (idDateF, idCompanyF, idContactF)
            VALUES (:idDateF, :idCompanyF, :idContactF)
        ");
        $this->db->bind(':idDateF', $idDate);
        $this->db->bind(':idCompanyF', $idCompany);
        $this->db->bind(':idContactF', $idContact);
        $this->db->execute();

        return ['success' => true, 'message' => 'Merci, votre créneau a bien été enregistré'];
    }

    public function croneDateConvenue($idImmeuble)
    {
        if (empty($idImmeuble)) {
            return false;
        }

        $immeuble = $this->getImmeubleById($idImmeuble);
        if (empty($immeuble)) {
            return false;
        }

        if (empty($immeuble->declenchementDate) || !empty($immeuble->dateConvenue)) {
            return false;
        }

        try {
            $dateDeclenchement = new DateTime($immeuble->declenchementDate);
            $now = new DateTime('now');
            $diff = $now->getTimestamp() - $dateDeclenchement->getTimestamp();
            $hoursDiff = $diff / 3600;

            if ($hoursDiff >= 72) {
                $this->db->query("
                    SELECT DISTINCT ci.idContactF AS id
                    FROM wbccgroup_contact_immeuble ci
                    WHERE ci.idImmeubleF = :idImmeuble
                ");
                $this->db->bind(':idImmeuble', $idImmeuble);
                $contactRows = $this->db->resultSet();
                $contactIds = [];
                foreach ($contactRows as $r) {
                    if (!empty($r->id)) {
                        $contactIds[] = (int) $r->id;
                    }
                }

                $this->db->query("
                    SELECT DISTINCT ci.idCompanyF AS id
                    FROM wbccgroup_company_immeuble ci
                    WHERE ci.idImmeubleF = :idImmeuble
                ");
                $this->db->bind(':idImmeuble', $idImmeuble);
                $companyRows = $this->db->resultSet();
                $companyIds = [];
                foreach ($companyRows as $r) {
                    if (!empty($r->id)) {
                        $companyIds[] = (int) $r->id;
                    }
                }

                if (empty($contactIds) && empty($companyIds)) {
                    return false;
                }

                $whereParts = [];
                $params = [':idImmeuble' => $idImmeuble];

                if (!empty($contactIds)) {
                    $placeholders = [];
                    foreach ($contactIds as $i => $id) {
                        $key = ':contact' . $i;
                        $placeholders[] = $key;
                        $params[$key] = $id;
                    }
                    $whereParts[] = "dc.idContactF IN (" . implode(',', $placeholders) . ")";
                }

                if (!empty($companyIds)) {
                    $placeholders = [];
                    foreach ($companyIds as $i => $id) {
                        $key = ':company' . $i;
                        $placeholders[] = $key;
                        $params[$key] = $id;
                    }
                    $whereParts[] = "dc.idCompanyF IN (" . implode(',', $placeholders) . ")";
                }

                $whereClause = "(" . implode(" OR ", $whereParts) . ")";

                $sql = "
                    SELECT dc.idDateF, COUNT(*) as nb_choix, d.date
                    FROM wbccgroup_date_copro dc
                    INNER JOIN wbccgroup_date_immeuble_reunion dir ON dir.idDateF = dc.idDateF
                    INNER JOIN wbccgroup_date d ON d.id = dc.idDateF
                    WHERE dir.idImmeubleF = :idImmeuble
                      AND dir.idReunionF IS NULL
                      AND $whereClause
                    GROUP BY dc.idDateF, d.date
                    ORDER BY nb_choix DESC, d.date ASC
                    LIMIT 1
                ";

                $this->db->query($sql);
                foreach ($params as $key => $val) {
                    $this->db->bind($key, $val);
                }
                $result = $this->db->single();

                if (!empty($result) && !empty($result->idDateF)) {
                    $this->db->query("
                        UPDATE wbccgroup_immeuble
                        SET dateConvenue = :dateConvenue
                        WHERE idImmeuble = :idImmeuble
                    ");
                    $this->db->bind(':dateConvenue', $result->date);
                    $this->db->bind(':idImmeuble', $idImmeuble);
                    $this->db->execute();

                    $this->db->query("
                        UPDATE wbccgroup_date_immeuble_reunion
                        SET validation = 1
                        WHERE idDateF = :idDateF
                          AND idImmeubleF = :idImmeubleF
                          AND idReunionF IS NULL
                    ");
                    $this->db->bind(':idDateF', $result->idDateF);
                    $this->db->bind(':idImmeubleF', $idImmeuble);
                    $this->db->execute();

                    $this->sendDateConvenueConfirmationEmail($idImmeuble, $result->date, $contactIds, $companyIds);

                    $this->sendDateConvenueNotificationToTeleoperateur($idImmeuble, $result->date);

                    return [
                        'idDate' => (int) $result->idDateF,
                        'date' => $result->date,
                        'nbChoix' => (int) $result->nb_choix
                    ];
                }

                return false;
            }
        } catch (Exception $e) {
            error_log("Erreur croneDateConvenue ($idImmeuble) : " . $e->getMessage());
            return false;
        }

        return false;
    }

    private function sendDateConvenueConfirmationEmail($idImmeuble, $dateConvenue, array $contactIds, array $companyIds)
    {
        $immeuble = $this->getImmeubleById($idImmeuble);
        $immeubleLabel = '';
        if (!empty($immeuble)) {
            $immeubleLabel = trim(($immeuble->numeroImmeuble ?? '') . ' ' . ($immeuble->adresse ?? '') . ' ' . ($immeuble->ville ?? ''));
        }
        if ($immeubleLabel === '') {
            $immeubleLabel = "ID " . $idImmeuble;
        }

        $subject = "Date de réunion confirmée – Immeuble " . $immeubleLabel;

        $joursFr = [
            'Monday' => 'Lundi',
            'Tuesday' => 'Mardi',
            'Wednesday' => 'Mercredi',
            'Thursday' => 'Jeudi',
            'Friday' => 'Vendredi',
            'Saturday' => 'Samedi',
            'Sunday' => 'Dimanche',
        ];

        try {
            $dt = new DateTime($dateConvenue);
            $jourEn = $dt->format('l');
            $jour = $joursFr[$jourEn] ?? $jourEn;
            $dateFormatee = $jour . ' ' . $dt->format('d/m/Y') . " à " . $dt->format('H\\hi');
        } catch (Exception $e) {
            $dateFormatee = $dateConvenue;
        }

        $bodyMessage = "<p style='text-align:justify'>
            Bonjour,<br><br>
            Suite au sondage effectué, la date de réunion pour l'immeuble <b>" . htmlspecialchars($immeubleLabel, ENT_QUOTES, 'UTF-8') . "</b> a été fixée au :<br><br>
            <b style='font-size:16px;color:#198754;'>" . htmlspecialchars($dateFormatee, ENT_QUOTES, 'UTF-8') . "</b><br><br>
            Vous recevrez prochainement un appel téléphonique pour confirmer votre présence à cette réunion.<br><br>
            Nous restons à votre disposition pour toute question.<br><br>
            Bien cordialement,
        </p>";

        $cc = [];
        $tabFiles = [];
        $fileNames = [];
        $role = new Role();

        foreach ($contactIds as $idContact) {
            $c = $this->findContactById($idContact);
            $rawEmail = $c->email ?? null;
            foreach ($this->extractEmails($rawEmail) as $dest) {
                if (!filter_var($dest, FILTER_VALIDATE_EMAIL)) {
                    continue;
                }
                try {
                    $role::mailCBWithFiles($dest, $subject, $bodyMessage, $cc, $tabFiles, $fileNames);
                } catch (Exception $e) {
                    error_log("Erreur envoi mail confirmation dateConvenue ($idImmeuble) vers $dest (contact $idContact) : " . $e->getMessage());
                }
            }
        }

        foreach ($companyIds as $idCompany) {
            $c = $this->findCompanyById($idCompany);
            $rawEmail = $c->email ?? null;
            foreach ($this->extractEmails($rawEmail) as $dest) {
                if (!filter_var($dest, FILTER_VALIDATE_EMAIL)) {
                    continue;
                }
                try {
                    $role::mailCBWithFiles($dest, $subject, $bodyMessage, $cc, $tabFiles, $fileNames);
                } catch (Exception $e) {
                    error_log("Erreur envoi mail confirmation dateConvenue ($idImmeuble) vers $dest (company $idCompany) : " . $e->getMessage());
                }
            }
        }
    }

    private function sendSondageNotificationToTeleoperateur($idImmeuble, array $propositionsDates)
    {
        $immeuble = $this->getImmeubleById($idImmeuble);
        if (empty($immeuble) || empty($immeuble->idTeleoperateur)) {
            return;
        }

        error_log("sendSondageNotificationToTeleoperateur ($idImmeuble): idTeleoperateur=" . $immeuble->idTeleoperateur);

        $this->db->query("
            SELECT emailContact, prenomContact, nomContact
            FROM wbcc_contact
            WHERE idContact = :idTeleoperateur
            LIMIT 1
        ");
        $this->db->bind(':idTeleoperateur', $immeuble->idTeleoperateur);
        $teleoperateur = $this->db->single();

        if (empty($teleoperateur) || empty($teleoperateur->emailContact)) {
            error_log("sendSondageNotificationToTeleoperateur ($idImmeuble): téléopérateur introuvable ou sans email (idTeleoperateur=" . $immeuble->idTeleoperateur . ")");
            return;
        }

        $immeubleLabel = '';
        if (!empty($immeuble)) {
            $immeubleLabel = trim(($immeuble->numeroImmeuble ?? '') . ' ' . ($immeuble->adresse ?? '') . ' ' . ($immeuble->ville ?? ''));
        }
        if ($immeubleLabel === '') {
            $immeubleLabel = "ID " . $idImmeuble;
        }

        $subject = "Sondage envoyé – Immeuble " . $immeubleLabel;

        $joursFr = [
            'Monday' => 'Lundi',
            'Tuesday' => 'Mardi',
            'Wednesday' => 'Mercredi',
            'Thursday' => 'Jeudi',
            'Friday' => 'Vendredi',
            'Saturday' => 'Samedi',
            'Sunday' => 'Dimanche',
        ];

        $datesListe = '';
        foreach ($propositionsDates as $idx => $d) {
            try {
                $dt = new DateTime($d);
                $jourEn = $dt->format('l');
                $jour = $joursFr[$jourEn] ?? $jourEn;
                $dateFormatee = $jour . ' ' . $dt->format('d/m/Y') . " à " . $dt->format('H\\hi');
            } catch (Exception $e) {
                $dateFormatee = (string) $d;
            }
            $datesListe .= "<li>" . htmlspecialchars($dateFormatee, ENT_QUOTES, 'UTF-8') . "</li>";
        }

        $bodyMessage = "<p style='text-align:justify'>
            Bonjour " . htmlspecialchars(($teleoperateur->prenomContact ?? '') . ' ' . ($teleoperateur->nomContact ?? ''), ENT_QUOTES, 'UTF-8') . ",<br><br>
            Un sondage a été envoyé à l'immeuble <b>" . htmlspecialchars($immeubleLabel, ENT_QUOTES, 'UTF-8') . "</b> avec les 3 dates suivantes :<br><br>
            <ul style='list-style-type:disc;padding-left:20px;'>
                $datesListe
            </ul><br>
            Les destinataires pourront choisir leur créneau préféré en cliquant sur l'une des dates proposées.<br><br>
            Bien cordialement,
        </p>";

        $cc = [];
        $tabFiles = [];
        $fileNames = [];
        $role = new Role();

        try {
            $role::mailCBWithFiles($teleoperateur->emailContact, $subject, $bodyMessage, $cc, $tabFiles, $fileNames);
            error_log("sendSondageNotificationToTeleoperateur ($idImmeuble): mail envoyé avec succès à " . $teleoperateur->emailContact);
        } catch (Exception $e) {
            error_log("Erreur envoi mail notification téléopérateur ($idImmeuble) vers " . $teleoperateur->emailContact . " : " . $e->getMessage());
        }
    }

    private function sendDateConvenueNotificationToTeleoperateur($idImmeuble, $dateConvenue)
    {
        $immeuble = $this->getImmeubleById($idImmeuble);
        if (empty($immeuble) || empty($immeuble->idTeleoperateur)) {
            return;
        }

        $this->db->query("
            SELECT emailContact, prenomContact, nomContact
            FROM wbcc_contact
            WHERE idContact = :idTeleoperateur
            LIMIT 1
        ");
        $this->db->bind(':idTeleoperateur', $immeuble->idTeleoperateur);
        $teleoperateur = $this->db->single();

        if (empty($teleoperateur) || empty($teleoperateur->emailContact)) {
            error_log("sendDateConvenueNotificationToTeleoperateur ($idImmeuble): téléopérateur introuvable ou sans email (idTeleoperateur=" . $immeuble->idTeleoperateur . ")");
            return;
        }

        $immeubleLabel = '';
        if (!empty($immeuble)) {
            $immeubleLabel = trim(($immeuble->numeroImmeuble ?? '') . ' ' . ($immeuble->adresse ?? '') . ' ' . ($immeuble->ville ?? ''));
        }
        if ($immeubleLabel === '') {
            $immeubleLabel = "ID " . $idImmeuble;
        }

        $subject = "Date de réunion convenue – Immeuble " . $immeubleLabel;

        $joursFr = [
            'Monday' => 'Lundi',
            'Tuesday' => 'Mardi',
            'Wednesday' => 'Mercredi',
            'Thursday' => 'Jeudi',
            'Friday' => 'Vendredi',
            'Saturday' => 'Samedi',
            'Sunday' => 'Dimanche',
        ];

        try {
            $dt = new DateTime($dateConvenue);
            $jourEn = $dt->format('l');
            $jour = $joursFr[$jourEn] ?? $jourEn;
            $dateFormatee = $jour . ' ' . $dt->format('d/m/Y') . " à " . $dt->format('H\\hi');
        } catch (Exception $e) {
            $dateFormatee = $dateConvenue;
        }

        $bodyMessage = "<p style='text-align:justify'>
            Bonjour " . htmlspecialchars(($teleoperateur->prenomContact ?? '') . ' ' . ($teleoperateur->nomContact ?? ''), ENT_QUOTES, 'UTF-8') . ",<br><br>
            La date de réunion pour l'immeuble <b>" . htmlspecialchars($immeubleLabel, ENT_QUOTES, 'UTF-8') . "</b> a été fixée au :<br><br>
            <b style='font-size:16px;color:#198754;'>" . htmlspecialchars($dateFormatee, ENT_QUOTES, 'UTF-8') . "</b><br><br>
            Merci d'appeler les copropriétaires de l'immeuble pour confirmer leur présence à cette réunion.<br><br>
            Bien cordialement,
        </p>";

        $cc = [];
        $tabFiles = [];
        $fileNames = [];
        $role = new Role();

        try {
            $role::mailCBWithFiles($teleoperateur->emailContact, $subject, $bodyMessage, $cc, $tabFiles, $fileNames);
            error_log("sendDateConvenueNotificationToTeleoperateur ($idImmeuble): mail envoyé avec succès à " . $teleoperateur->emailContact);
        } catch (Exception $e) {
            error_log("Erreur envoi mail notification dateConvenue téléopérateur ($idImmeuble) vers " . $teleoperateur->emailContact . " : " . $e->getMessage());
        }
    }

    private function sendAnnulationNotificationToTeleoperateur($idImmeuble, $dateConvenue, $pourcentage)
    {
        $immeuble = $this->getImmeubleById($idImmeuble);
        if (empty($immeuble) || empty($immeuble->idTeleoperateur)) {
            return;
        }

        $this->db->query("
            SELECT emailContact, prenomContact, nomContact
            FROM wbcc_contact
            WHERE idContact = :idTeleoperateur
            LIMIT 1
        ");
        $this->db->bind(':idTeleoperateur', $immeuble->idTeleoperateur);
        $teleoperateur = $this->db->single();

        if (empty($teleoperateur) || empty($teleoperateur->emailContact)) {
            error_log("sendAnnulationNotificationToTeleoperateur ($idImmeuble): téléopérateur introuvable ou sans email (idTeleoperateur=" . $immeuble->idTeleoperateur . ")");
            return;
        }

        $immeubleLabel = '';
        if (!empty($immeuble)) {
            $immeubleLabel = trim(($immeuble->numeroImmeuble ?? '') . ' ' . ($immeuble->adresse ?? '') . ' ' . ($immeuble->ville ?? ''));
        }
        if ($immeubleLabel === '') {
            $immeubleLabel = "ID " . $idImmeuble;
        }

        $subject = "Annulation de réunion – Immeuble " . $immeubleLabel;

        $joursFr = [
            'Monday' => 'Lundi',
            'Tuesday' => 'Mardi',
            'Wednesday' => 'Mercredi',
            'Thursday' => 'Jeudi',
            'Friday' => 'Vendredi',
            'Saturday' => 'Samedi',
            'Sunday' => 'Dimanche',
        ];

        $dateFormatee = '';
        if (!empty($dateConvenue)) {
            try {
                $dt = $dateConvenue instanceof DateTime ? clone $dateConvenue : new DateTime($dateConvenue);
                $jourEn = $dt->format('l');
                $jour = $joursFr[$jourEn] ?? $jourEn;
                $dateFormatee = $jour . ' ' . $dt->format('d/m/Y') . " à " . $dt->format('H\\hi');
            } catch (Exception $e) {
                $dateFormatee = is_string($dateConvenue) ? $dateConvenue : '';
            }
        }

        $bodyMessage = "<p style='text-align:justify'>
            Bonjour " . htmlspecialchars(($teleoperateur->prenomContact ?? '') . ' ' . ($teleoperateur->nomContact ?? ''), ENT_QUOTES, 'UTF-8') . ",<br><br>
            La réunion avant vente prévue pour l'immeuble <b>" . htmlspecialchars($immeubleLabel, ENT_QUOTES, 'UTF-8') . "</b> a été <b style='color:#dc3545;'>annulée</b>.<br><br>";

        if (!empty($dateFormatee)) {
            $bodyMessage .= "Date prévue : <b>" . htmlspecialchars($dateFormatee, ENT_QUOTES, 'UTF-8') . "</b><br><br>";
        }

        $bodyMessage .= "Raison : Taux de présence insuffisant (<b>" . number_format($pourcentage, 2) . "%</b>).<br><br>
            Un nouveau sondage va être envoyé pour choisir une nouvelle date.<br><br>
            Bien cordialement,
        </p>";

        $cc = [];
        $tabFiles = [];
        $fileNames = [];
        $role = new Role();

        try {
            $role::mailCBWithFiles($teleoperateur->emailContact, $subject, $bodyMessage, $cc, $tabFiles, $fileNames);
            error_log("sendAnnulationNotificationToTeleoperateur ($idImmeuble): mail envoyé avec succès à " . $teleoperateur->emailContact);
        } catch (Exception $e) {
            error_log("Erreur envoi mail notification annulation téléopérateur ($idImmeuble) vers " . $teleoperateur->emailContact . " : " . $e->getMessage());
        }
    }

    public function saveDocuments($uploadedFiles, $idImmeubleF = null, $idContactF = null, $idCompanyF = null)
    {
        $savedDocuments = [];
        $createDate = date('Y-m-d H:i:s');
        $index = 0;

        foreach ($uploadedFiles as $file) {
            $index++;

            $nomDocument = $file['originalName'];
            $urlDocument = 'documents/sondageRIC/' . $file['fileName'];
            $typeFichier = $file['category'];

            $this->db->query("SELECT idDocument, numeroDocument FROM wbccgroup_document WHERE nomDocument = :nomDocument LIMIT 1");
            $this->db->bind(':nomDocument', $nomDocument);
            $existingDocument = $this->db->single();

            if ($existingDocument) {
                $idDocument = $existingDocument->idDocument;
                $numeroDocument = $existingDocument->numeroDocument;
            } else {
                $dateFormatted = date('YmdHis');
                $numeroDocument = 'DOC_CB_' . $dateFormatted . '_' . str_pad($index, 3, '0', STR_PAD_LEFT);

                $this->db->query("INSERT INTO wbccgroup_document (
                    numeroDocument,
                    nomDocument,
                    urlDocument,
                    createDate,
                    typeFichier
                ) VALUES (:numeroDocument, :nomDocument, :urlDocument, :createDate, :typeFichier)");

                $this->db->bind(':numeroDocument', $numeroDocument);
                $this->db->bind(':nomDocument', $nomDocument);
                $this->db->bind(':urlDocument', $urlDocument);
                $this->db->bind(':createDate', $createDate);
                $this->db->bind(':typeFichier', $typeFichier);
                $this->db->execute();

                $this->db->query("SELECT idDocument FROM wbccgroup_document WHERE numeroDocument = :numeroDocument");
                $this->db->bind(':numeroDocument', $numeroDocument);
                $result = $this->db->single();
                $idDocument = $result->idDocument;
            }

            if ($idImmeubleF) {
                $this->db->query("SELECT COUNT(*) as count FROM wbccgroup_document_immeuble 
                    WHERE idDocumentF = :idDocument AND idImmeubleF = :idImmeubleF");
                $this->db->bind(':idDocument', $idDocument);
                $this->db->bind(':idImmeubleF', $idImmeubleF);
                $checkResult = $this->db->single();

                if ($checkResult->count == 0) {
                    $this->db->query("INSERT INTO wbccgroup_document_immeuble (idDocumentF, idImmeubleF) 
                    VALUES (:idDocument, :idImmeubleF)");
                    $this->db->bind(':idDocument', $idDocument);
                    $this->db->bind(':idImmeubleF', $idImmeubleF);
                    $this->db->execute();
                }
            }
            if ($idContactF) {
                $this->db->query("SELECT COUNT(*) as count FROM wbccgroup_contact_document 
                    WHERE idDocumentF = :idDocument AND idContactF = :idContactF");
                $this->db->bind(':idDocument', $idDocument);
                $this->db->bind(':idContactF', $idContactF);
                $checkResult = $this->db->single();

                if ($checkResult->count == 0) {
                    $this->db->query("INSERT INTO wbccgroup_contact_document (idDocumentF, idContactF) 
                    VALUES (:idDocument, :idContactF)");
                    $this->db->bind(':idDocument', $idDocument);
                    $this->db->bind(':idContactF', $idContactF);
                    $this->db->execute();
                }
            }
            if ($idCompanyF) {
                $this->db->query("SELECT COUNT(*) as count FROM wbccgroup_company_document 
                    WHERE idDocumentF = :idDocument AND idCompanyF = :idCompanyF");
                $this->db->bind(':idDocument', $idDocument);
                $this->db->bind(':idCompanyF', $idCompanyF);
                $checkResult = $this->db->single();

                if ($checkResult->count == 0) {
                    $this->db->query("INSERT INTO wbccgroup_company_document (idDocumentF, idCompanyF) 
                    VALUES (:idDocument, :idCompanyF)");
                    $this->db->bind(':idDocument', $idDocument);
                    $this->db->bind(':idCompanyF', $idCompanyF);
                    $this->db->execute();
                }
            }

            $savedDocuments[] = [
                'idDocument' => $idDocument,
                'numeroDocument' => $numeroDocument,
                'nomDocument' => $nomDocument,
                'urlDocument' => $urlDocument,
                'typeFichier' => $typeFichier
            ];
        }

        return $savedDocuments;
    }
    public function getLotsByImmeuble($idImmeuble)
    {
        $this->db->query("SELECT 
                            l.*,
                            cl.idContactF,
                            c.idContact,
                            c.prenom,
                            c.nom,
                            c.email as emailContact,
                            c.tel as telContact,
                            comp.idCompanyF,
                            comp.liaison as liaisonCompany,
                            co.idCompany,
                            co.name as companyName,
                            co.email as emailCompany,
                            co.businessPhone as telCompany
                         FROM wbccgroup_lot l
                         LEFT JOIN wbccgroup_contact_lot cl ON cl.idLotF = l.idApp
                         LEFT JOIN wbccgroup_contact c ON c.idContact = cl.idContactF
                         LEFT JOIN wbccgroup_company_lot comp ON comp.idLotF = l.idApp
                         LEFT JOIN wbccgroup_company co ON co.idCompany = comp.idCompanyF
                         WHERE l.idImmeubleF = :idImmeuble");
        $this->db->bind(':idImmeuble', $idImmeuble);
        return $this->db->resultSet();
    }

    private function getParticipantsByReunion($idReunion)
    {
        $sql = "
        SELECT rp.*, 
               c.idContact, c.prenom, c.nom, c.email AS contactEmail, c.tel,
               comp.idCompany, comp.name AS companyName, comp.email AS companyEmail
        FROM wbccgroup_reunion_participant rp
        LEFT JOIN wbccgroup_contact c ON rp.idContactF = c.idContact
        LEFT JOIN wbccgroup_company comp ON rp.idCompanyF = comp.idCompany
        WHERE rp.idReunionF = :idReunion
    ";

        $this->db->query($sql);
        $this->db->bind(':idReunion', $idReunion);
        $rows = $this->db->resultSet();

        $participants = [];

        foreach ($rows as $p) {
            if (!empty($p->idContact)) {
                $participants[] = [
                    'type' => 'contact',
                    'id' => $p->idContact,
                    'nom' => trim($p->prenom . ' ' . $p->nom),
                    'email' => $p->contactEmail,
                    'telephone' => $p->tel,
                ];
            } elseif (!empty($p->idCompany)) {
                $participants[] = [
                    'type' => 'company',
                    'id' => $p->idCompany,
                    'nom' => $p->companyName,
                    'email' => $p->companyEmail,
                    'telephone' => null,
                ];
            }
        }

        return $participants;
    }

    public function linkDocumentToReunion($idDocument, $idReunion)
    {
        if (empty($idDocument) || empty($idReunion)) {
            return false;
        }

        $this->db->query("
        INSERT IGNORE INTO wbccgroup_document_reunion (idDocumentF, idReunionF)
        VALUES (:idDocumentF, :idReunionF)
    ");
        $this->db->bind(':idDocumentF', $idDocument);
        $this->db->bind(':idReunionF', $idReunion);

        return $this->db->execute();
    }

    public function getDocumentsByReunion($idReunion)
    {
        if (empty($idReunion)) {
            return [];
        }

        $sql = "
        SELECT d.*
        FROM wbccgroup_document d
        INNER JOIN wbccgroup_document_reunion dr
            ON dr.idDocumentF = d.idDocument
        WHERE dr.idReunionF = :idReunion
          AND d.isDeleted = 0
        ORDER BY d.createDate DESC
    ";

        $this->db->query($sql);
        $this->db->bind(':idReunion', $idReunion);

        return $this->db->resultSet();
    }


    public function getOrdreDuJourByReunion($idReunion)
    {
        if (empty($idReunion)) {
            return [];
        }

        $sql = "
        SELECT odj.id, odj.ordreDuJour
        FROM wbccgroup_ordre_du_jour odj
        INNER JOIN wbccgroup_ordre_du_jour_reunion odjr
            ON odjr.idOrdreDuJourF = odj.id
        WHERE odjr.idReunionF = :idReunion
        ORDER BY odj.id ASC
    ";

        $this->db->query($sql);
        $this->db->bind(':idReunion', $idReunion);

        return $this->db->resultSet();
    }


    public function getReunionCompleteById($idReunion)
    {
        if (empty($idReunion)) {
            return null;
        }

        // 1️⃣ Réunion
        $this->db->query("
        SELECT r.*
        FROM wbccgroup_reunion r
        WHERE r.idReunion = :idReunion
        LIMIT 1
    ");
        $this->db->bind(':idReunion', $idReunion);
        $reunion = $this->db->single();

        if (!$reunion) {
            return null;
        }

        // 2️⃣ Immeuble
        $this->db->query("
        SELECT i.*
        FROM wbccgroup_immeuble i
        INNER JOIN wbccgroup_reunion_immeuble ri
            ON ri.idImmeubleF = i.idImmeuble
        WHERE ri.idReunionF = :idReunion
        LIMIT 1
    ");
        $this->db->bind(':idReunion', $idReunion);
        $reunion->immeuble = $this->db->single();

        // 3️⃣ Participants
        $reunion->participants = $this->getParticipantsByReunion($idReunion);

        // 4️⃣ Documents
        $reunion->documents = $this->getDocumentsByReunion($idReunion);

        // 5️⃣ Ordre du jour
        $reunion->ordreDuJour = $this->getOrdreDuJourByReunion($idReunion);

        return $reunion;
    }



    public function getProchaineReunionAvantVente($idImmeuble)
    {
        if (empty($idImmeuble)) {
            return null;
        }

        /**
         * 1️⃣ On récupère la prochaine réunion AVANT VENTE
         * typeReunion = 3
         * dateDReunion >= maintenant
         */
        $sql = "
        SELECT r.idReunion
        FROM wbccgroup_reunion r
        INNER JOIN wbccgroup_reunion_immeuble ri
            ON ri.idReunionF = r.idReunion
        WHERE ri.idImmeubleF = :idImmeuble
          AND r.typeReunion = 3
          AND r.dateDReunion >= NOW()
        ORDER BY r.dateDReunion ASC
        LIMIT 1
    ";

        $this->db->query($sql);
        $this->db->bind(':idImmeuble', $idImmeuble);
        $row = $this->db->single();

        if (!$row || empty($row->idReunion)) {
            return null;
        }

        /**
         * 2️⃣ On recharge la réunion COMPLÈTE
         * (participants + documents + ordre du jour + immeuble)
         */
        $reunion = $this->getReunionCompleteById($row->idReunion);

        return $reunion;
    }
}
