-- ============================================================================
-- V2 Migration — Sprints 6-9 (VERSION CORRIGÉE)
-- Compatible MySQL 5.7+ / 8+
-- ============================================================================

-- ──────────────────────────────────────────────────────────────────────────────
-- Sprint 8 : Table des tâches CRM
-- ──────────────────────────────────────────────────────────────────────────────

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


-- ──────────────────────────────────────────────────────────────────────────────
-- Sprint 9 : Ajout colonnes sur wbccgroup_document_genere
-- ──────────────────────────────────────────────────────────────────────────────

-- send_status
SET @col_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_NAME = 'wbccgroup_document_genere' 
      AND COLUMN_NAME = 'send_status'
);
SET @sql = IF(@col_exists = 0,
    'ALTER TABLE wbccgroup_document_genere ADD COLUMN send_status VARCHAR(20) NULL DEFAULT ''draft'' COMMENT ''draft, ready, approved, sent, failed, canceled''',
    'SELECT "send_status exists"'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;


-- send_ext_id
SET @col_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_NAME = 'wbccgroup_document_genere' 
      AND COLUMN_NAME = 'send_ext_id'
);
SET @sql = IF(@col_exists = 0,
    'ALTER TABLE wbccgroup_document_genere ADD COLUMN send_ext_id VARCHAR(255) NULL',
    'SELECT "send_ext_id exists"'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;


-- send_error
SET @col_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_NAME = 'wbccgroup_document_genere' 
      AND COLUMN_NAME = 'send_error'
);
SET @sql = IF(@col_exists = 0,
    'ALTER TABLE wbccgroup_document_genere ADD COLUMN send_error TEXT NULL',
    'SELECT "send_error exists"'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;


-- sent_at
SET @col_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_NAME = 'wbccgroup_document_genere' 
      AND COLUMN_NAME = 'sent_at'
);
SET @sql = IF(@col_exists = 0,
    'ALTER TABLE wbccgroup_document_genere ADD COLUMN sent_at DATETIME NULL',
    'SELECT "sent_at exists"'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;


-- approved_by
SET @col_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_NAME = 'wbccgroup_document_genere' 
      AND COLUMN_NAME = 'approved_by'
);
SET @sql = IF(@col_exists = 0,
    'ALTER TABLE wbccgroup_document_genere ADD COLUMN approved_by VARCHAR(100) NULL',
    'SELECT "approved_by exists"'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;


-- approved_at
SET @col_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_NAME = 'wbccgroup_document_genere' 
      AND COLUMN_NAME = 'approved_at'
);
SET @sql = IF(@col_exists = 0,
    'ALTER TABLE wbccgroup_document_genere ADD COLUMN approved_at DATETIME NULL',
    'SELECT "approved_at exists"'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;


-- ──────────────────────────────────────────────────────────────────────────────
-- Index (gestion safe)
-- ──────────────────────────────────────────────────────────────────────────────

-- idx_docgen_send_status
SET @idx_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_NAME = 'wbccgroup_document_genere' 
      AND INDEX_NAME = 'idx_docgen_send_status'
);
SET @sql = IF(@idx_exists = 0,
    'CREATE INDEX idx_docgen_send_status ON wbccgroup_document_genere (send_status)',
    'SELECT "idx_docgen_send_status exists"'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;


-- idx_docgen_arrete_status
SET @idx_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_NAME = 'wbccgroup_document_genere' 
      AND INDEX_NAME = 'idx_docgen_arrete_status'
);
SET @sql = IF(@idx_exists = 0,
    'CREATE INDEX idx_docgen_arrete_status ON wbccgroup_document_genere (idArreteF, send_status)',
    'SELECT "idx_docgen_arrete_status exists"'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;


-- ──────────────────────────────────────────────────────────────────────────────
-- Vérification
-- ──────────────────────────────────────────────────────────────────────────────

SELECT 'wbccgroup_task' AS table_name, COUNT(*) AS row_count FROM wbccgroup_task
UNION ALL
SELECT 'wbccgroup_document_genere', COUNT(*) FROM wbccgroup_document_genere;