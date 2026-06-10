-- ============================================================================
-- V2 Sprint 1 — Migration CORRIGÉE (PROD SAFE)
-- Compatible MySQL 5.7+ / 8+
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. wbccgroup_event_log
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS wbccgroup_event_log (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    event_id VARCHAR(36) NOT NULL,
    event_name VARCHAR(120) NOT NULL,
    correlation_id VARCHAR(120) NOT NULL DEFAULT '',
    payload JSON NULL,
    confidence_score SMALLINT NULL,
    source VARCHAR(100) NULL,
    prompt_version VARCHAR(50) NULL,
    object_id INT NULL,
    object_type VARCHAR(50) NULL,
    created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),

    UNIQUE KEY uq_event_id (event_id),
    KEY idx_event_log_corr (correlation_id),
    KEY idx_event_log_name (event_name),
    KEY idx_event_log_created (created_at),
    KEY idx_event_log_object (object_type, object_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 2. wbccgroup_extraction_versionnee
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS wbccgroup_extraction_versionnee (
    id INT AUTO_INCREMENT PRIMARY KEY,
    idArreteF INT NOT NULL,
    prompt_version VARCHAR(50) NOT NULL,
    model_used VARCHAR(80),
    extraction_data JSON NOT NULL,
    confidence_score SMALLINT,
    review_required TINYINT NOT NULL DEFAULT 0,
    review_done TINYINT NOT NULL DEFAULT 0,
    reviewed_by VARCHAR(100),
    reviewed_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    KEY idx_extv_arrete (idArreteF),
    KEY idx_extv_review (review_required, review_done),
    KEY idx_extv_version (prompt_version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 3. wbccgroup_opportunite_filiale
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS wbccgroup_opportunite_filiale (
    id INT AUTO_INCREMENT PRIMARY KEY,
    idArreteF INT NOT NULL,
    filiale_code VARCHAR(30) NOT NULL,
    opportunity_score SMALLINT NOT NULL DEFAULT 0,
    signal_reasons JSON,
    status ENUM('ouvert','en_cours','gagne','perdu','suspendu') DEFAULT 'ouvert',
    assigned_to VARCHAR(100),
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_arrete_filiale (idArreteF, filiale_code),
    KEY idx_opf_filiale_status (filiale_code, status),
    KEY idx_opf_score (opportunity_score)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 4. wbccgroup_document_genere
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS wbccgroup_document_genere (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_key VARCHAR(64) NOT NULL,
    idArreteF INT NOT NULL,
    recipient_contact_id INT NULL,
    recipient_company_id INT NULL,
    document_type VARCHAR(60) NOT NULL,
    channel ENUM('postal','email','sms','whatsapp','note_interne','appel') DEFAULT 'note_interne',
    content_text LONGTEXT,
    content_html LONGTEXT,
    prompt_version VARCHAR(50),
    model_used VARCHAR(80),
    qa_score SMALLINT,
    qa_flags JSON,
    send_status ENUM('draft','ready','approved','sent','failed','canceled') DEFAULT 'draft',
    send_ts DATETIME,
    delivery_status VARCHAR(50),
    connector_id VARCHAR(50),
    external_message_id VARCHAR(200),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_document_key (document_key),
    KEY idx_docg_arrete (idArreteF),
    KEY idx_docg_recipient_contact (recipient_contact_id),
    KEY idx_docg_type_status (document_type, send_status),
    KEY idx_docg_qa (qa_score)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 5. wbccgroup_source_recherche
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS wbccgroup_source_recherche (
    id INT AUTO_INCREMENT PRIMARY KEY,
    idArreteF INT,
    idImmeubleF INT,
    source_type VARCHAR(30) NOT NULL,
    source_url VARCHAR(2048),
    query TEXT,
    result_summary TEXT,
    confidence SMALLINT,
    retrieved_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    KEY idx_src_arrete (idArreteF),
    KEY idx_src_immeuble (idImmeubleF),
    KEY idx_src_type (source_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 6. ALTER wbccgroup_arrete (SAFE)
-- ------------------------------------------------------------

SET @col := 'urgence_score';
SET @sql := IF(
 (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='wbccgroup_arrete' AND COLUMN_NAME=@col)=0,
 'ALTER TABLE wbccgroup_arrete ADD urgence_score SMALLINT',
 'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- anciennete_bucket
SET @col := 'anciennete_bucket';
SET @sql := IF(
 (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='wbccgroup_arrete' AND COLUMN_NAME=@col)=0,
 'ALTER TABLE wbccgroup_arrete ADD anciennete_bucket VARCHAR(30)',
 'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- notification_date
SET @col := 'notification_date';
SET @sql := IF(
 (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='wbccgroup_arrete' AND COLUMN_NAME=@col)=0,
 'ALTER TABLE wbccgroup_arrete ADD notification_date DATETIME NULL',
 'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- publication_date
SET @col := 'publication_date';
SET @sql := IF(
 (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='wbccgroup_arrete' AND COLUMN_NAME=@col)=0,
 'ALTER TABLE wbccgroup_arrete ADD publication_date DATETIME NULL',
 'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- pdf_text_content (full text extrait pour full-text search / recherche)
SET @col := 'pdf_text_content';
SET @sql := IF(
 (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='wbccgroup_arrete' AND COLUMN_NAME=@col)=0,
 'ALTER TABLE wbccgroup_arrete ADD pdf_text_content LONGTEXT NULL',
 'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ocr_score (0-100)
SET @col := 'ocr_score';
SET @sql := IF(
 (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='wbccgroup_arrete' AND COLUMN_NAME=@col)=0,
 'ALTER TABLE wbccgroup_arrete ADD ocr_score SMALLINT NULL',
 'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- page_count
SET @col := 'page_count';
SET @sql := IF(
 (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='wbccgroup_arrete' AND COLUMN_NAME=@col)=0,
 'ALTER TABLE wbccgroup_arrete ADD page_count SMALLINT NULL',
 'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- pipeline_step (preflight, extract_facts, normalize, determine_regime, research_plan, research_execute, dossier_360, score, crm_upsert, doc_generate, task_engine, outbound_send, done)
SET @col := 'pipeline_step';
SET @sql := IF(
 (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='wbccgroup_arrete' AND COLUMN_NAME=@col)=0,
 'ALTER TABLE wbccgroup_arrete ADD pipeline_step VARCHAR(60) NULL',
 'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- pipeline_confidence (0-100)
SET @col := 'pipeline_confidence';
SET @sql := IF(
 (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='wbccgroup_arrete' AND COLUMN_NAME=@col)=0,
 'ALTER TABLE wbccgroup_arrete ADD pipeline_confidence SMALLINT NULL',
 'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- pipeline_updated_at
SET @col := 'pipeline_updated_at';
SET @sql := IF(
 (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='wbccgroup_arrete' AND COLUMN_NAME=@col)=0,
 'ALTER TABLE wbccgroup_arrete ADD pipeline_updated_at DATETIME NULL',
 'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- FIX AUTO_INCREMENT sur idArrete (corrige l'erreur "Duplicata du champ '0' pour la clef PRIMARY")
SET @is_ai := (
 SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
 WHERE TABLE_NAME='wbccgroup_arrete'
   AND COLUMN_NAME='idArrete'
   AND EXTRA LIKE '%auto_increment%'
);
SET @sql := IF(@is_ai = 0,
 'ALTER TABLE wbccgroup_arrete MODIFY idArrete INT NOT NULL AUTO_INCREMENT',
 'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ------------------------------------------------------------
-- 7. ALTER wbccgroup_immeuble (SAFE)
-- ------------------------------------------------------------

SET @col := 'building_key';
SET @sql := IF(
 (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='wbccgroup_immeuble' AND COLUMN_NAME=@col)=0,
 'ALTER TABLE wbccgroup_immeuble ADD building_key VARCHAR(255)',
 'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- adresse_norm (adresse normalisée)
SET @col := 'adresse_norm';
SET @sql := IF(
 (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='wbccgroup_immeuble' AND COLUMN_NAME=@col)=0,
 'ALTER TABLE wbccgroup_immeuble ADD adresse_norm VARCHAR(500) NULL',
 'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- regime_hypothesis (COPRO, MONO, LOCATIF, INDIVISION, INCONNU)
SET @col := 'regime_hypothesis';
SET @sql := IF(
 (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='wbccgroup_immeuble' AND COLUMN_NAME=@col)=0,
 'ALTER TABLE wbccgroup_immeuble ADD regime_hypothesis VARCHAR(30) NULL',
 'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- regime_confidence (0-100)
SET @col := 'regime_confidence';
SET @sql := IF(
 (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='wbccgroup_immeuble' AND COLUMN_NAME=@col)=0,
 'ALTER TABLE wbccgroup_immeuble ADD regime_confidence SMALLINT NULL',
 'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- syndic_contact_id (FK soft vers wbccgroup_contact)
SET @col := 'syndic_contact_id';
SET @sql := IF(
 (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='wbccgroup_immeuble' AND COLUMN_NAME=@col)=0,
 'ALTER TABLE wbccgroup_immeuble ADD syndic_contact_id INT NULL',
 'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ------------------------------------------------------------
-- INDEX SAFE
-- ------------------------------------------------------------
SET @idx := 'idx_imm_building_key';
SET @sql := IF(
 (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_NAME='wbccgroup_immeuble' AND INDEX_NAME=@idx)=0,
 'CREATE INDEX idx_imm_building_key ON wbccgroup_immeuble (building_key)',
 'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- idx sur arrete.pipeline_step pour filtrage rapide dans l'UI
SET @idx := 'idx_arr_pipeline_step';
SET @sql := IF(
 (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_NAME='wbccgroup_arrete' AND INDEX_NAME=@idx)=0,
 'CREATE INDEX idx_arr_pipeline_step ON wbccgroup_arrete (pipeline_step)',
 'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- idx sur arrete.urgence_score (pour tri liste des urgents)
SET @idx := 'idx_arr_urgence';
SET @sql := IF(
 (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_NAME='wbccgroup_arrete' AND INDEX_NAME=@idx)=0,
 'CREATE INDEX idx_arr_urgence ON wbccgroup_arrete (urgence_score)',
 'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- CHECK
-- ------------------------------------------------------------
SELECT 'wbccgroup_event_log', COUNT(*) FROM wbccgroup_event_log
UNION ALL
SELECT 'wbccgroup_extraction_versionnee', COUNT(*) FROM wbccgroup_extraction_versionnee
UNION ALL
SELECT 'wbccgroup_opportunite_filiale', COUNT(*) FROM wbccgroup_opportunite_filiale
UNION ALL
SELECT 'wbccgroup_document_genere', COUNT(*) FROM wbccgroup_document_genere
UNION ALL
SELECT 'wbccgroup_source_recherche', COUNT(*) FROM wbccgroup_source_recherche;