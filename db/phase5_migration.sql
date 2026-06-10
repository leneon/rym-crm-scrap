-- ============================================================
-- MIGRATION PHASE 5 — CDC V2 RYM Holding
-- Pipeline 17 étapes : event.arrete_ingested → learning.feedback
-- ============================================================
-- Généré le : 2026-03-28
-- À appliquer sur : gestion_arrete (base existante)
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

START TRANSACTION;

-- ============================================================
-- 1. ENRICHISSEMENT DE wbccgroup_arrete
--    Ajout des champs IA/pipeline manquants
-- ============================================================

ALTER TABLE `wbccgroup_arrete`
  -- Confiance globale de l'extraction IA (0-100)
  ADD COLUMN IF NOT EXISTS `confidenceScore`       TINYINT UNSIGNED  DEFAULT NULL COMMENT 'Score confiance extraction IA (0-100)',
  -- Hypothèse de régime (avant normalisation manuelle)
  ADD COLUMN IF NOT EXISTS `regimeHypothesis`      VARCHAR(100)      DEFAULT NULL COMMENT 'Régime hypothèse : peril_ordinaire | peril_imminent | insalubrite | ERP | autre',
  -- Score d'urgence calculé par l'IA
  ADD COLUMN IF NOT EXISTS `urgenceScore`          TINYINT UNSIGNED  DEFAULT NULL COMMENT 'Score urgence 0-100',
  -- Statut du pipeline pour cet arrêté
  ADD COLUMN IF NOT EXISTS `pipelineStatus`        VARCHAR(50)       DEFAULT 'pending' COMMENT 'pending | processing | completed | error | manual_review',
  -- Identifiant unique du run pipeline
  ADD COLUMN IF NOT EXISTS `pipelineRunId`         VARCHAR(64)       DEFAULT NULL COMMENT 'UUID du run pipeline',
  -- Adresse extraite par l'IA (champ propre, pas le texte intégral)
  ADD COLUMN IF NOT EXISTS `adresseExtraite`       VARCHAR(512)      DEFAULT NULL COMMENT 'Adresse postale extraite par IA',
  -- Nom du propriétaire/responsable extrait
  ADD COLUMN IF NOT EXISTS `nomProprietaire`       VARCHAR(255)      DEFAULT NULL COMMENT 'Nom propriétaire extrait par IA',
  -- Ancienneté bucket calculé
  ADD COLUMN IF NOT EXISTS `ancienneteBucket`      VARCHAR(30)       DEFAULT NULL COMMENT 'recent_3m | recent_6m | recent_1y | old_1y_plus',
  -- Date de traitement Phase 5
  ADD COLUMN IF NOT EXISTS `dateTraitementP5`      DATETIME          DEFAULT NULL COMMENT 'Date traitement Phase 5',
  -- Index sur pipelineStatus pour la file de traitement
  ADD INDEX IF NOT EXISTS `ix_arrete_pipelineStatus` (`pipelineStatus`),
  ADD INDEX IF NOT EXISTS `ix_arrete_confidenceScore` (`confidenceScore`),
  ADD INDEX IF NOT EXISTS `ix_arrete_urgenceScore` (`urgenceScore`);


-- ============================================================
-- 2. ENRICHISSEMENT DE wbccgroup_immeuble
--    Champs régime, scoring, pipeline arrêtés
-- ============================================================

ALTER TABLE `wbccgroup_immeuble`
  -- Régime confirmé (après validation)
  ADD COLUMN IF NOT EXISTS `regimeImmeuble`        VARCHAR(100)      DEFAULT NULL COMMENT 'peril_ordinaire | peril_imminent | insalubrite | ERP | autre',
  -- Confiance sur la détermination du régime
  ADD COLUMN IF NOT EXISTS `confidenceRegime`      TINYINT UNSIGNED  DEFAULT NULL COMMENT 'Confiance régime 0-100',
  -- Ancienneté bucket (calculé depuis date premier arrêté)
  ADD COLUMN IF NOT EXISTS `ancienneteBucket`      VARCHAR(30)       DEFAULT NULL COMMENT 'recent_3m | recent_6m | recent_1y | old_1y_plus',
  -- Nombre d'arrêtés liés
  ADD COLUMN IF NOT EXISTS `nbArretes`             SMALLINT UNSIGNED DEFAULT '0' COMMENT 'Nombre total d arrêtés liés',
  -- Score business global
  ADD COLUMN IF NOT EXISTS `businessScore`         TINYINT UNSIGNED  DEFAULT NULL COMMENT 'Score opportunité business 0-100',
  -- Date dernier arrêté connu
  ADD COLUMN IF NOT EXISTS `dateLastArrete`        DATE              DEFAULT NULL COMMENT 'Date du dernier arrêté lié',
  -- Filiale recommandée en premier
  ADD COLUMN IF NOT EXISTS `filialeRecommandee`    VARCHAR(30)       DEFAULT NULL COMMENT 'SOS|BATIRYM|HB|ASSISTANCIA|CLEAN_NET|BRUNO|RYM_PARTNERS',
  ADD INDEX IF NOT EXISTS `ix_immeuble_businessScore` (`businessScore`),
  ADD INDEX IF NOT EXISTS `ix_immeuble_regimeImmeuble` (`regimeImmeuble`);


-- ============================================================
-- 3. wbccgroup_dossier_arrete
--    Dossier de traitement lié à un arrêté + un immeuble
--    (1 arrêté peut générer N dossiers si N immeubles)
-- ============================================================

CREATE TABLE IF NOT EXISTS `wbccgroup_dossier_arrete` (
  `idDossier`           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `idArreteF`           INT             NOT NULL COMMENT 'FK wbccgroup_arrete.idArrete',
  `idImmeubleF`         INT             DEFAULT NULL COMMENT 'FK wbccgroup_immeuble.idImmeuble',

  -- Scoring et qualification
  `urgenceScore`        TINYINT UNSIGNED DEFAULT NULL COMMENT 'Score urgence 0-100',
  `businessScore`       TINYINT UNSIGNED DEFAULT NULL COMMENT 'Score opportunité 0-100',
  `confidenceScore`     TINYINT UNSIGNED DEFAULT NULL COMMENT 'Confiance globale extraction 0-100',
  `ancienneteBucket`    VARCHAR(30)     DEFAULT NULL COMMENT 'recent_3m | recent_6m | recent_1y | old_1y_plus',

  -- Régime juridique
  `regimeHypothesis`    VARCHAR(100)    DEFAULT NULL COMMENT 'Régime hypothèse IA',
  `regimeConfirme`      VARCHAR(100)    DEFAULT NULL COMMENT 'Régime confirmé (humain ou IA ≥90)',
  `regimeSource`        VARCHAR(20)     DEFAULT NULL COMMENT 'auto | supervised | manual',

  -- Statut pipeline
  `statut`              VARCHAR(50)     DEFAULT 'pending' COMMENT 'pending | processing | completed | error | manual_review | closed',
  `pipelineRunId`       VARCHAR(64)     DEFAULT NULL COMMENT 'UUID run pipeline',
  `pipelineStep`        VARCHAR(80)     DEFAULT NULL COMMENT 'Dernière étape atteinte',
  `pipelineError`       TEXT            DEFAULT NULL COMMENT 'Erreur pipeline si applicable',

  -- Dates
  `dateCreation`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dateEdition`         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `dateCloture`         DATETIME        DEFAULT NULL,

  -- Assignation
  `idAssigne`           INT             DEFAULT NULL COMMENT 'FK wbcc_utilisateur.idUtilisateur',
  `noteInterne`         TEXT            DEFAULT NULL,

  PRIMARY KEY (`idDossier`),
  KEY `ix_dossier_arrete` (`idArreteF`),
  KEY `ix_dossier_immeuble` (`idImmeubleF`),
  KEY `ix_dossier_statut` (`statut`),
  KEY `ix_dossier_urgence` (`urgenceScore`),
  CONSTRAINT `fk_dossier_arrete` FOREIGN KEY (`idArreteF`)
      REFERENCES `wbccgroup_arrete` (`idArrete`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Dossier de traitement Phase 5 — 1 par arrêté × immeuble';


-- ============================================================
-- 4. wbccgroup_contact_role
--    Rôle d'un contact vis-à-vis d'un immeuble/dossier
-- ============================================================

CREATE TABLE IF NOT EXISTS `wbccgroup_contact_role` (
  `idContactRole`   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `idContactF`      INT             NOT NULL COMMENT 'FK wbccgroup_contact.idContact',
  `idImmeubleF`     INT             DEFAULT NULL COMMENT 'FK wbccgroup_immeuble.idImmeuble',
  `idDossierF`      INT UNSIGNED    DEFAULT NULL COMMENT 'FK wbccgroup_dossier_arrete.idDossier',

  -- Rôle principal
  `role`            VARCHAR(50)     NOT NULL COMMENT 'proprietaire | syndic | locataire | gardien | avocat | notaire | expert | autre',
  -- Lot(s) concerné(s) si propriétaire
  `lotsRef`         VARCHAR(255)    DEFAULT NULL COMMENT 'Références lots séparées par virgule',
  -- Confiance sur ce rôle
  `confidenceRole`  TINYINT UNSIGNED DEFAULT NULL COMMENT 'Confiance 0-100',
  -- Source de la détermination
  `sourceRole`      VARCHAR(30)     DEFAULT NULL COMMENT 'sirene | pagesjaunes | arrete_text | manual',

  `dateCreation`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dateEdition`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  PRIMARY KEY (`idContactRole`),
  KEY `ix_contactrole_contact` (`idContactF`),
  KEY `ix_contactrole_immeuble` (`idImmeubleF`),
  KEY `ix_contactrole_dossier` (`idDossierF`),
  KEY `ix_contactrole_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Rôle d un contact vis-à-vis d un immeuble ou dossier';


-- ============================================================
-- 5. wbccgroup_source_recherche
--    Traçabilité des sources consultées par le pipeline
-- ============================================================

CREATE TABLE IF NOT EXISTS `wbccgroup_source_recherche` (
  `idSource`        INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `idDossierF`      INT UNSIGNED    NOT NULL COMMENT 'FK wbccgroup_dossier_arrete.idDossier',
  `idContactF`      INT             DEFAULT NULL COMMENT 'FK wbccgroup_contact.idContact (si résultat lié à un contact)',

  -- Source
  `typeSource`      VARCHAR(50)     NOT NULL COMMENT 'pagesjaunes | sirene | ban | annuaire | infogreffe | autre',
  `urlConsultee`    VARCHAR(2048)   DEFAULT NULL,
  `requete`         VARCHAR(512)    DEFAULT NULL COMMENT 'Requête envoyée',
  `nbResultats`     SMALLINT        DEFAULT NULL COMMENT 'Nombre de résultats obtenus',
  `succes`          TINYINT(1)      DEFAULT NULL COMMENT '1=trouvé, 0=non trouvé',
  `donneesRetenues` JSON            DEFAULT NULL COMMENT 'Données conservées (téléphone, adresse...)',

  `dateConsultation` DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (`idSource`),
  KEY `ix_source_dossier` (`idDossierF`),
  KEY `ix_source_type` (`typeSource`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Traçabilité recherches pipeline (BAN, PJ, SIRENE...)';


-- ============================================================
-- 6. wbccgroup_opportunite_filiale
--    Opportunité commerciale par filiale pour un dossier
-- ============================================================

CREATE TABLE IF NOT EXISTS `wbccgroup_opportunite_filiale` (
  `idOpportunite`   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `idDossierF`      INT UNSIGNED    NOT NULL COMMENT 'FK wbccgroup_dossier_arrete.idDossier',

  -- Filiale cible (codes CDC)
  `filialeCode`     VARCHAR(30)     NOT NULL COMMENT 'SOS|BATIRYM|HB|ASSISTANCIA|CLEAN_NET|BRUNO|RYM_PARTNERS',
  `filialePriorite` TINYINT UNSIGNED DEFAULT NULL COMMENT 'Rang (1=prioritaire)',

  -- Scoring
  `scoreOpportunite` TINYINT UNSIGNED DEFAULT NULL COMMENT 'Score 0-100',
  `motifScore`      TEXT            DEFAULT NULL COMMENT 'Justification IA du score',

  -- Statut CRM
  `statut`          VARCHAR(50)     DEFAULT 'identifiee' COMMENT 'identifiee | contactee | en_cours | gagnee | perdue | abandonee',
  `dateStatut`      DATETIME        DEFAULT NULL,

  -- Lien CRM existant
  `idContactCRM`    INT             DEFAULT NULL COMMENT 'Contact CRM assigné',
  `idCompanyCRM`    INT             DEFAULT NULL COMMENT 'Société CRM assignée',

  -- Proposition commerciale
  `montantEstime`   DECIMAL(12,2)   DEFAULT NULL COMMENT 'Montant estimé en euros',
  `noteCommerciale` TEXT            DEFAULT NULL,

  `dateCreation`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dateEdition`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  PRIMARY KEY (`idOpportunite`),
  UNIQUE KEY `uk_opportunite_dossier_filiale` (`idDossierF`, `filialeCode`),
  KEY `ix_opportunite_dossier` (`idDossierF`),
  KEY `ix_opportunite_filiale` (`filialeCode`),
  KEY `ix_opportunite_statut` (`statut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Opportunité commerciale par filiale — SOS, BATIRYM, HB, ASSISTANCIA, CLEAN_NET, BRUNO, RYM_PARTNERS';


-- ============================================================
-- 7. wbccgroup_document_genere
--    Documents rédigés par le moteur LLM (jamais de template)
-- ============================================================

CREATE TABLE IF NOT EXISTS `wbccgroup_document_genere` (
  `idDocGenere`     INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `idDossierF`      INT UNSIGNED    NOT NULL COMMENT 'FK wbccgroup_dossier_arrete.idDossier',
  `idOpportuniteF`  INT UNSIGNED    DEFAULT NULL COMMENT 'FK wbccgroup_opportunite_filiale.idOpportunite',
  `idContactCible`  INT             DEFAULT NULL COMMENT 'Destinataire principal',

  -- Identification du document
  `typeDocument`    VARCHAR(80)     NOT NULL COMMENT 'lettre_proprietaire | courrier_syndic | proposition_commerciale | rapport_expertise | autre',
  `filialeEmettrice` VARCHAR(30)    DEFAULT NULL COMMENT 'Filiale qui envoie (SOS|BATIRYM|...)',
  `titre`           VARCHAR(512)    DEFAULT NULL,
  `contenu`         LONGTEXT        DEFAULT NULL COMMENT 'Contenu généré par LLM',
  `format`          VARCHAR(20)     DEFAULT 'pdf' COMMENT 'pdf | docx | email | sms',
  `cheminFichier`   VARCHAR(512)    DEFAULT NULL COMMENT 'Chemin relatif du fichier généré',

  -- Contrôle qualité LLM (QA)
  `qaScore`         TINYINT UNSIGNED DEFAULT NULL COMMENT 'Score QA auto 0-100',
  `qaRaison`        TEXT            DEFAULT NULL COMMENT 'Raisons QA si échec',
  `qaStatut`        VARCHAR(20)     DEFAULT 'pending' COMMENT 'pending | passed | failed | manual_review',

  -- Envoi
  `statutEnvoi`     VARCHAR(30)     DEFAULT 'draft' COMMENT 'draft | queued | sent | delivered | failed | bounced',
  `dateEnvoi`       DATETIME        DEFAULT NULL,
  `canalEnvoi`      VARCHAR(30)     DEFAULT NULL COMMENT 'myleva | email | sms | whatsapp | main_propre',
  `refEnvoiExterne` VARCHAR(255)    DEFAULT NULL COMMENT 'ID externe (Myleva, SMTP...)',

  -- Versioning
  `version`         TINYINT UNSIGNED DEFAULT '1',
  `idParentDocF`    INT UNSIGNED    DEFAULT NULL COMMENT 'Version précédente',

  `dateCreation`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dateEdition`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  PRIMARY KEY (`idDocGenere`),
  KEY `ix_docgenere_dossier` (`idDossierF`),
  KEY `ix_docgenere_opportunite` (`idOpportuniteF`),
  KEY `ix_docgenere_statut_envoi` (`statutEnvoi`),
  KEY `ix_docgenere_qa_statut` (`qaStatut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Documents rédigés à neuf par le moteur LLM (jamais de template)';


-- ============================================================
-- 8. wbccgroup_task
--    Tâches créées par le pipeline ou manuellement
-- ============================================================

CREATE TABLE IF NOT EXISTS `wbccgroup_task` (
  `idTask`          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `idDossierF`      INT UNSIGNED    DEFAULT NULL COMMENT 'FK wbccgroup_dossier_arrete.idDossier',
  `idDocGenereF`    INT UNSIGNED    DEFAULT NULL COMMENT 'FK wbccgroup_document_genere (tâche liée à un doc)',
  `idAssigneF`      INT             DEFAULT NULL COMMENT 'FK wbcc_utilisateur.idUtilisateur',

  -- Description
  `titre`           VARCHAR(512)    NOT NULL,
  `description`     TEXT            DEFAULT NULL,
  `typeTask`        VARCHAR(50)     DEFAULT 'manuel' COMMENT 'validation_doc | rappel_contact | relance | visite | expertise | autre',

  -- Règle de déclenchement suivant (CDC : next_task_rule)
  `nextTaskRule`    VARCHAR(255)    DEFAULT NULL COMMENT 'Règle JSON ou code pour créer la tâche suivante',

  -- Priorité et statut
  `priorite`        TINYINT UNSIGNED DEFAULT '2' COMMENT '1=haute 2=normale 3=basse',
  `statut`          VARCHAR(30)     DEFAULT 'open' COMMENT 'open | in_progress | done | cancelled',
  `dateEcheance`    DATETIME        DEFAULT NULL,
  `dateRealisation` DATETIME        DEFAULT NULL,

  -- Source
  `declenchePar`    VARCHAR(50)     DEFAULT 'pipeline' COMMENT 'pipeline | humain | système',
  `pipelineStep`    VARCHAR(80)     DEFAULT NULL COMMENT 'Étape pipeline qui a créé la tâche',

  `dateCreation`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dateEdition`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  PRIMARY KEY (`idTask`),
  KEY `ix_task_dossier` (`idDossierF`),
  KEY `ix_task_assigne` (`idAssigneF`),
  KEY `ix_task_statut` (`statut`),
  KEY `ix_task_echeance` (`dateEcheance`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Tâches pipeline et manuelles avec règle next_task_rule';


-- ============================================================
-- 9. wbccgroup_communication
--    Historique de toutes les communications sortantes
-- ============================================================

CREATE TABLE IF NOT EXISTS `wbccgroup_communication` (
  `idCommunication` INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `idDossierF`      INT UNSIGNED    DEFAULT NULL COMMENT 'FK wbccgroup_dossier_arrete.idDossier',
  `idDocGenereF`    INT UNSIGNED    DEFAULT NULL COMMENT 'FK wbccgroup_document_genere',
  `idContactF`      INT             DEFAULT NULL COMMENT 'FK wbccgroup_contact.idContact',
  `idTaskF`         INT UNSIGNED    DEFAULT NULL COMMENT 'FK wbccgroup_task',

  -- Canal
  `canal`           VARCHAR(30)     NOT NULL COMMENT 'email | sms | whatsapp | courrier | appel | myleva',
  `direction`       VARCHAR(10)     DEFAULT 'out' COMMENT 'out | in',

  -- Contenu
  `sujet`           VARCHAR(512)    DEFAULT NULL,
  `corps`           LONGTEXT        DEFAULT NULL,
  `destinataire`    VARCHAR(512)    DEFAULT NULL COMMENT 'Adresse email, numéro, adresse postale...',
  `expediteur`      VARCHAR(255)    DEFAULT NULL,
  `filialeCode`     VARCHAR(30)     DEFAULT NULL COMMENT 'Filiale émettrice',

  -- Statut d'envoi
  `sendStatus`      VARCHAR(30)     DEFAULT 'draft' COMMENT 'draft | queued | sent | delivered | read | failed | bounced',
  `dateEnvoi`       DATETIME        DEFAULT NULL,
  `dateLecture`     DATETIME        DEFAULT NULL,
  `refExterne`      VARCHAR(255)    DEFAULT NULL COMMENT 'Message-ID, SID Twilio, ref Myleva...',
  `erreurEnvoi`     TEXT            DEFAULT NULL,

  `dateCreation`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (`idCommunication`),
  KEY `ix_comm_dossier` (`idDossierF`),
  KEY `ix_comm_contact` (`idContactF`),
  KEY `ix_comm_canal` (`canal`),
  KEY `ix_comm_statut` (`sendStatus`),
  KEY `ix_comm_date` (`dateEnvoi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Journal de toutes les communications sortantes et entrantes';


-- ============================================================
-- 10. wbccgroup_partie_commune
--     Parties communes d'un immeuble (CDC : partie_commune)
-- ============================================================

CREATE TABLE IF NOT EXISTS `wbccgroup_partie_commune` (
  `idPartieCommune` INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `idImmeubleF`     INT             NOT NULL COMMENT 'FK wbccgroup_immeuble.idImmeuble',
  `idDossierF`      INT UNSIGNED    DEFAULT NULL COMMENT 'FK wbccgroup_dossier_arrete.idDossier',

  `libelle`         VARCHAR(255)    NOT NULL COMMENT 'Ex: Toiture, Façade, Cave, Escalier A...',
  `typePartie`      VARCHAR(80)     DEFAULT NULL COMMENT 'toiture | facade | cave | escalier | sous-sol | autre',
  `etatConstateIA`  VARCHAR(50)     DEFAULT NULL COMMENT 'bon | moyen | mauvais | dangereux',
  `descriptionEtat` TEXT            DEFAULT NULL COMMENT 'Description extraite de l arrêté',
  `mesuresImposees` TEXT            DEFAULT NULL COMMENT 'Mesures spécifiques à cette partie',
  `prioriteIntervention` TINYINT UNSIGNED DEFAULT NULL COMMENT 'Priorité 1-5',

  `dateCreation`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dateEdition`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  PRIMARY KEY (`idPartieCommune`),
  KEY `ix_partiecommune_immeuble` (`idImmeubleF`),
  KEY `ix_partiecommune_dossier` (`idDossierF`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Parties communes identifiées dans un arrêté';


-- ============================================================
-- 11. wbccgroup_aide_potentielle
--     Aides financières potentielles pour un dossier/immeuble
-- ============================================================

CREATE TABLE IF NOT EXISTS `wbccgroup_aide_potentielle` (
  `idAide`          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `idDossierF`      INT UNSIGNED    NOT NULL COMMENT 'FK wbccgroup_dossier_arrete.idDossier',
  `idImmeubleF`     INT             DEFAULT NULL COMMENT 'FK wbccgroup_immeuble.idImmeuble',

  `nomAide`         VARCHAR(255)    NOT NULL COMMENT 'Ex: MaPrimeRénov, Anah, OPAH-RU...',
  `typeAide`        VARCHAR(80)     DEFAULT NULL COMMENT 'subvention | pret | credit_impot | autre',
  `organisme`       VARCHAR(255)    DEFAULT NULL COMMENT 'Anah, ADEME, mairie, région...',
  `montantEstime`   DECIMAL(12,2)   DEFAULT NULL,
  `tauxCouverture`  DECIMAL(5,2)    DEFAULT NULL COMMENT 'Pourcentage pris en charge',
  `eligibilite`     VARCHAR(30)     DEFAULT 'a_verifier' COMMENT 'eligible | non_eligible | a_verifier',
  `conditionsResume` TEXT           DEFAULT NULL COMMENT 'Résumé des conditions IA',
  `urlReference`    VARCHAR(2048)   DEFAULT NULL,
  `dateExpiration`  DATE            DEFAULT NULL,

  `dateCreation`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (`idAide`),
  KEY `ix_aide_dossier` (`idDossierF`),
  KEY `ix_aide_type` (`typeAide`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Aides financières potentielles identifiées par le pipeline';


-- ============================================================
-- 12. wbccgroup_event_log
--     Journal complet des événements pipeline (audit trail)
-- ============================================================

CREATE TABLE IF NOT EXISTS `wbccgroup_event_log` (
  `idEvent`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pipelineRunId`   VARCHAR(64)     DEFAULT NULL COMMENT 'UUID run pipeline',
  `idDossierF`      INT UNSIGNED    DEFAULT NULL COMMENT 'FK wbccgroup_dossier_arrete.idDossier',
  `idArreteF`       INT             DEFAULT NULL COMMENT 'FK wbccgroup_arrete.idArrete',

  -- Événement
  `eventType`       VARCHAR(80)     NOT NULL COMMENT 'event.arrete_ingested | llm.extract_facts | entity.normalize | ... (17 étapes CDC)',
  `eventStatut`     VARCHAR(20)     DEFAULT 'ok' COMMENT 'ok | warning | error | skipped',
  `eventMessage`    TEXT            DEFAULT NULL,
  `eventPayload`    JSON            DEFAULT NULL COMMENT 'Données de l événement (input/output)',

  -- Durée d'exécution
  `durationMs`      INT UNSIGNED    DEFAULT NULL COMMENT 'Durée en millisecondes',

  -- Confiance à ce stade
  `confidenceAtStep` TINYINT UNSIGNED DEFAULT NULL COMMENT 'Confiance après cette étape 0-100',

  -- Opérateur (humain ou IA)
  `acteur`          VARCHAR(30)     DEFAULT 'pipeline' COMMENT 'pipeline | humain | système',
  `idUtilisateurF`  INT             DEFAULT NULL COMMENT 'FK wbcc_utilisateur si acteur humain',

  `dateEvent`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (`idEvent`),
  KEY `ix_eventlog_dossier` (`idDossierF`),
  KEY `ix_eventlog_arrete` (`idArreteF`),
  KEY `ix_eventlog_run` (`pipelineRunId`),
  KEY `ix_eventlog_type` (`eventType`),
  KEY `ix_eventlog_date` (`dateEvent`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Audit trail complet de toutes les étapes du pipeline Phase 5';


-- ============================================================
-- 13. wbccgroup_feedback_learning
--     Retours humains pour améliorer le modèle (learning.feedback)
-- ============================================================

CREATE TABLE IF NOT EXISTS `wbccgroup_feedback_learning` (
  `idFeedback`      INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `idDossierF`      INT UNSIGNED    DEFAULT NULL COMMENT 'FK wbccgroup_dossier_arrete.idDossier',
  `idDocGenereF`    INT UNSIGNED    DEFAULT NULL COMMENT 'FK wbccgroup_document_genere',
  `idTaskF`         INT UNSIGNED    DEFAULT NULL COMMENT 'FK wbccgroup_task',
  `idUtilisateurF`  INT             DEFAULT NULL COMMENT 'FK wbcc_utilisateur',

  -- Type de feedback
  `typeFeedback`    VARCHAR(50)     NOT NULL COMMENT 'extraction_quality | regime_validation | document_quality | contact_found | opportunite_validee | autre',
  `valeurAttendue`  TEXT            DEFAULT NULL COMMENT 'Ce qui aurait dû être produit',
  `valeurProduite`  TEXT            DEFAULT NULL COMMENT 'Ce que le pipeline a produit',
  `noteQualite`     TINYINT         DEFAULT NULL COMMENT 'Note 1-5',
  `commentaire`     TEXT            DEFAULT NULL,

  -- Statut traitement (pour ré-entraînement)
  `utiliseEntrainement` TINYINT(1)  DEFAULT '0' COMMENT '1=intégré dans les données d entraînement',

  `dateCreation`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (`idFeedback`),
  KEY `ix_feedback_dossier` (`idDossierF`),
  KEY `ix_feedback_type` (`typeFeedback`),
  KEY `ix_feedback_entrainement` (`utiliseEntrainement`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Retours humains pour amélioration continue (learning.feedback)';


-- ============================================================
-- 14. ENTRÉES MENU — Sous-module "Dossiers Arrêtés Phase 5"
--     (à adapter selon vos IDs réels en base)
-- ============================================================

-- Récupère l'idModuleF du module Immeubles (supposé = 13, à vérifier)
SET @idModuleImmeubles := 13;

-- Sous-module "Dossiers Arrêtés"
SET @idSousModuleDossiers := (SELECT COALESCE(MAX(idSousModule), 0) + 1 FROM wbcc_sous_module);
INSERT IGNORE INTO `wbcc_sous_module`
  (idSousModule, nomSousModule, numeroSousModule, controller, function, icon, etatSousModule, idModuleF)
VALUES
  (@idSousModuleDossiers, 'Dossiers Arrêtés', NULL, 'CampagneCb', 'listDossiers', 'fas fa-folder-open', 1, @idModuleImmeubles);

-- Accès rôle Admin
SET @idRoleSM := (SELECT COALESCE(MAX(idRoleSousModule), 0) + 1 FROM wbcc_role_sous_module);
INSERT IGNORE INTO `wbcc_role_sous_module`
  (idRoleSousModule, numeroRoleSousModule, idRoleF, idSousModuleF, etatRoleSousModule)
VALUES
  (@idRoleSM, NULL, 1, @idSousModuleDossiers, 1);

-- Sous-module "Opportunités Filiales"
SET @idSousModuleOpportunites := @idSousModuleDossiers + 1;
INSERT IGNORE INTO `wbcc_sous_module`
  (idSousModule, nomSousModule, numeroSousModule, controller, function, icon, etatSousModule, idModuleF)
VALUES
  (@idSousModuleOpportunites, 'Opportunités Filiales', NULL, 'CampagneCb', 'listOpportunites', 'fas fa-chart-line', 1, @idModuleImmeubles);

SET @idRoleSM2 := @idRoleSM + 1;
INSERT IGNORE INTO `wbcc_role_sous_module`
  (idRoleSousModule, numeroRoleSousModule, idRoleF, idSousModuleF, etatRoleSousModule)
VALUES
  (@idRoleSM2, NULL, 1, @idSousModuleOpportunites, 1);


COMMIT;

-- ============================================================
-- FIN MIGRATION PHASE 5
-- Tables créées :
--   wbccgroup_dossier_arrete
--   wbccgroup_contact_role
--   wbccgroup_source_recherche
--   wbccgroup_opportunite_filiale
--   wbccgroup_document_genere
--   wbccgroup_task
--   wbccgroup_communication
--   wbccgroup_partie_commune
--   wbccgroup_aide_potentielle
--   wbccgroup_event_log
--   wbccgroup_feedback_learning
--
-- Tables modifiées :
--   wbccgroup_arrete  (+7 colonnes)
--   wbccgroup_immeuble (+7 colonnes)
-- ============================================================
