-- v2_preflight_cache_migration.sql
-- Empreinte SHA-256 du PDF au dernier preflight : invalide le cache si le fichier change.
-- Exécuter après v2_sprint1_migration.sql (colonnes pdf_text_content, etc.).

SET @col := 'preflight_pdf_sha256';
SET @sql := IF(
 (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='wbccgroup_arrete' AND COLUMN_NAME=@col)=0,
 'ALTER TABLE wbccgroup_arrete ADD preflight_pdf_sha256 CHAR(64) NULL COMMENT ''SHA-256 hex du PDF au dernier preflight''',
 'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
