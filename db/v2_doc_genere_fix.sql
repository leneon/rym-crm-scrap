-- ============================================================
-- v2_doc_genere_fix.sql
-- Ajoute les colonnes manquantes à wbccgroup_document_genere
-- et crée wbccgroup_task si elle n'existe pas encore.
-- Compatible MySQL 8+ / 9+
-- À exécuter dans phpMyAdmin sur la base gestion_arrete.
-- ============================================================

-- 1. Colonnes manquantes dans wbccgroup_document_genere

ALTER TABLE wbccgroup_document_genere
    ADD COLUMN IF NOT EXISTS recipient_nom              VARCHAR(255)   NULL        AFTER recipient_company_id,
    ADD COLUMN IF NOT EXISTS recipient_role             VARCHAR(50)    NULL        AFTER recipient_nom,
    ADD COLUMN IF NOT EXISTS recipient_email            VARCHAR(255)   NULL        AFTER recipient_role,
    ADD COLUMN IF NOT EXISTS sujet                      VARCHAR(500)   NULL        AFTER recipient_email,
    ADD COLUMN IF NOT EXISTS validation_humaine_requise TINYINT(1)     NOT NULL DEFAULT 1 AFTER qa_flags;


-- 2. Table wbccgroup_task (Sprint 8) si pas encore créée

CREATE TABLE IF NOT EXISTS wbccgroup_task (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    idArreteF       INT            NULL,
    task_type       VARCHAR(30)    NOT NULL COMMENT 'APPEL_SORTANT, ENVOI_COURRIER, ENVOI_EMAIL, ENVOI_SMS, RDV_TERRAIN, RELANCE, VALIDATION_DOC, REVIEW_EXTRACTION',
    priority        VARCHAR(15)    NOT NULL DEFAULT 'NORMALE' COMMENT 'CRITIQUE, HAUTE, NORMALE, BASSE',
    status          VARCHAR(15)    NOT NULL DEFAULT 'A_FAIRE' COMMENT 'A_FAIRE, EN_COURS, TERMINEE, ANNULEE',
    title           VARCHAR(255)   NOT NULL,
    description     TEXT           NULL,
    assigned_to     VARCHAR(100)   NULL,
    contact_nom     VARCHAR(255)   NULL,
    contact_id      INT            NULL,
    filiale         VARCHAR(20)    NULL,
    echeance        DATETIME       NULL,
    completed_at    DATETIME       NULL,
    metadata        JSON           NULL,
    created_at      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME       NULL ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_task_arrete  (idArreteF),
    INDEX idx_task_status  (status),
    INDEX idx_task_type    (task_type),
    INDEX idx_task_prio    (priority),
    INDEX idx_task_ech     (echeance)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 3. Vérification

SELECT 'wbccgroup_document_genere' AS tbl, COUNT(*) AS row_count FROM wbccgroup_document_genere
UNION ALL
SELECT 'wbccgroup_task',                     COUNT(*) FROM wbccgroup_task;
