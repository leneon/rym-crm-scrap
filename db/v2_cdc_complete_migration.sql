-- ============================================================
-- v2_cdc_complete_migration.sql
-- Compléments CDC V2 : feedback learning, colonnes tâches,
-- types de tâches étendus, colonnes document_genere
-- À exécuter dans phpMyAdmin sur la base gestion_arrete.
-- ============================================================

-- 1. Table feedback learning (étape 17 CDC)
CREATE TABLE IF NOT EXISTS wbccgroup_feedback_learning (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    feedback_type   VARCHAR(50)    NOT NULL COMMENT 'EXTRACTION_CORRECT, DOC_APPROVED, SEND_SUCCESS, etc.',
    object_id       INT            NOT NULL COMMENT 'ID de l objet concerné (arrete, document, task)',
    object_type     VARCHAR(30)    NOT NULL COMMENT 'arrete, document, extraction, contact, immeuble',
    score           INT            NULL     COMMENT 'Note 0-100 (optionnel)',
    comment         TEXT           NULL     COMMENT 'Commentaire humain',
    corrected_data  JSON           NULL     COMMENT 'Données corrigées (ex: adresse corrigée, type corrigé)',
    user_id         INT            NULL     COMMENT 'ID utilisateur CRM ayant soumis le feedback',
    created_at      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_fb_type    (feedback_type),
    INDEX idx_fb_obj     (object_type, object_id),
    INDEX idx_fb_date    (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Colonnes tâches étendues (dépendances parent/fille CDC section 8)
-- parent_task_id : référence vers la tâche parente
-- next_task_rule : règle de création de tâche fille à la clôture
ALTER TABLE wbccgroup_task
    ADD COLUMN IF NOT EXISTS parent_task_id INT NULL AFTER metadata,
    ADD COLUMN IF NOT EXISTS next_task_rule VARCHAR(100) NULL COMMENT 'Règle création tâche fille (ex: followup_owner_postal)' AFTER parent_task_id,
    ADD COLUMN IF NOT EXISTS completed_at   DATETIME NULL AFTER next_task_rule;

-- Index pour les requêtes de suivi
ALTER TABLE wbccgroup_task
    ADD INDEX IF NOT EXISTS idx_task_parent (parent_task_id);

-- 3. Colonnes document_genere étendues
-- S assurer que toutes les colonnes CDC sont présentes
ALTER TABLE wbccgroup_document_genere
    ADD COLUMN IF NOT EXISTS recipient_nom             VARCHAR(255)   NULL AFTER channel,
    ADD COLUMN IF NOT EXISTS recipient_role            VARCHAR(50)    NULL AFTER recipient_nom,
    ADD COLUMN IF NOT EXISTS recipient_email           VARCHAR(255)   NULL AFTER recipient_role,
    ADD COLUMN IF NOT EXISTS recipient_contact_id      INT            NULL AFTER recipient_email,
    ADD COLUMN IF NOT EXISTS sujet                     VARCHAR(500)   NULL AFTER recipient_contact_id,
    ADD COLUMN IF NOT EXISTS content_text              MEDIUMTEXT     NULL,
    ADD COLUMN IF NOT EXISTS content_html              MEDIUMTEXT     NULL,
    ADD COLUMN IF NOT EXISTS validation_humaine_requise TINYINT(1)   NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS send_ext_id               VARCHAR(255)  NULL COMMENT 'ID externe (message_id email, wa_id...)',
    ADD COLUMN IF NOT EXISTS send_error                TEXT          NULL,
    ADD COLUMN IF NOT EXISTS sent_at                   DATETIME      NULL,
    ADD COLUMN IF NOT EXISTS approved_by               INT           NULL,
    ADD COLUMN IF NOT EXISTS approved_at               DATETIME      NULL,
    ADD COLUMN IF NOT EXISTS updated_at                DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP;

-- 4. Table opportunités filiale (si pas encore créée)
CREATE TABLE IF NOT EXISTS wbccgroup_opportunite_filiale (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    idArreteF       INT            NOT NULL,
    filiale_code    VARCHAR(20)    NOT NULL COMMENT 'SOS, BATIRYM, HB_ASSURANCE, ASSISTANCIA, CLEAN_NET, BRUNO, RYM_PARTNERS',
    opportunity_score INT          NOT NULL DEFAULT 0 COMMENT 'Score 0-100',
    signal_reasons  JSON           NULL     COMMENT 'Signaux déclencheurs',
    status          VARCHAR(20)    NOT NULL DEFAULT 'identified' COMMENT 'identified, qualified, assigned, closed',
    assigned_to     VARCHAR(100)   NULL,
    created_at      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME       NULL ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_opp_arrete  (idArreteF),
    INDEX idx_opp_filiale (filiale_code),
    INDEX idx_opp_score   (opportunity_score),
    UNIQUE KEY uk_opp (idArreteF, filiale_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Table source recherche (si pas encore créée)
CREATE TABLE IF NOT EXISTS wbccgroup_source_recherche (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    idArreteF       INT            NOT NULL,
    source_type     VARCHAR(30)    NOT NULL COMMENT 'BAN, SIRENE, PAPPERS, INFOGREFFE, etc.',
    source_url      VARCHAR(2048)  NULL,
    query_text      VARCHAR(500)   NULL,
    result_summary  TEXT           NULL,
    confidence      INT            NULL DEFAULT 0,
    retrieved_at    DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_src_arrete (idArreteF),
    INDEX idx_src_type   (source_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Vérification finale
SELECT 'wbccgroup_feedback_learning'   AS tbl, COUNT(*) AS rows FROM wbccgroup_feedback_learning
UNION ALL SELECT 'wbccgroup_task',                     COUNT(*) FROM wbccgroup_task
UNION ALL SELECT 'wbccgroup_document_genere',          COUNT(*) FROM wbccgroup_document_genere
UNION ALL SELECT 'wbccgroup_opportunite_filiale',      COUNT(*) FROM wbccgroup_opportunite_filiale
UNION ALL SELECT 'wbccgroup_source_recherche',         COUNT(*) FROM wbccgroup_source_recherche;
