-- ============================================================
-- v2_perf_indexes.sql
-- Index de performance pour le pipeline V2 saveArrete
-- À exécuter dans phpMyAdmin sur la base gestion_arrete.
-- ============================================================
--
-- Objectifs :
--   1. Accélérer la déduplication par numeroArrete (lookup constant)
--   2. Accélérer les jointures arrete ↔ immeuble ↔ contact ↔ company
--   3. Accélérer les requêtes UI (DataTable) sur dateArrete + commune
--   4. Accélérer le followup (queries sur sent_at + send_status)
-- ============================================================

-- ── 1. wbccgroup_arrete : déduplication + recherches UI ──────────────────────
-- numeroArrete : clé fonctionnelle (déduplication scraper, UNIQUE attendu)
ALTER TABLE wbccgroup_arrete
    ADD UNIQUE INDEX IF NOT EXISTS uk_arrete_numero (numeroArrete);

-- Requêtes UI : tri par date + filtre commune
ALTER TABLE wbccgroup_arrete
    ADD INDEX IF NOT EXISTS idx_arrete_date     (dateArrete DESC),
    ADD INDEX IF NOT EXISTS idx_arrete_commune  (communeArrete),
    ADD INDEX IF NOT EXISTS idx_arrete_dept     (departementArrete),
    ADD INDEX IF NOT EXISTS idx_arrete_type     (typeArrete),
    ADD INDEX IF NOT EXISTS idx_arrete_creation (dateCreation DESC);

-- ── 2. wbccgroup_immeuble : déduplication par adresse normalisée ─────────────
ALTER TABLE wbccgroup_immeuble
    ADD INDEX IF NOT EXISTS idx_imm_adresse  (adresse(100), codePostal, ville),
    ADD INDEX IF NOT EXISTS idx_imm_cp_ville (codePostal, ville),
    ADD INDEX IF NOT EXISTS idx_imm_insee    (codeInseeCommune);

-- Index V2 (si colonne building_key existe)
ALTER TABLE wbccgroup_immeuble
    ADD INDEX IF NOT EXISTS idx_imm_building_key (building_key);

-- ── 3. wbccgroup_contact : déduplication email/tel ───────────────────────────
ALTER TABLE wbccgroup_contact
    ADD INDEX IF NOT EXISTS idx_contact_email  (email),
    ADD INDEX IF NOT EXISTS idx_contact_tel    (tel),
    ADD INDEX IF NOT EXISTS idx_contact_nom    (nom, prenom);

-- ── 4. wbccgroup_company : déduplication SIRET/email/nom ─────────────────────
ALTER TABLE wbccgroup_company
    ADD INDEX IF NOT EXISTS idx_comp_siret  (numeroSiret),
    ADD INDEX IF NOT EXISTS idx_comp_email  (email),
    ADD INDEX IF NOT EXISTS idx_comp_phone  (businessPhone),
    ADD INDEX IF NOT EXISTS idx_comp_name   (name);

-- ── 5. Tables de liaison : jointures rapides ─────────────────────────────────
ALTER TABLE wbccgroup_arrete_immeuble
    ADD INDEX IF NOT EXISTS idx_ai_arrete   (idArreteF),
    ADD INDEX IF NOT EXISTS idx_ai_immeuble (idImmeubleF),
    ADD INDEX IF NOT EXISTS idx_ai_couple   (idArreteF, idImmeubleF);

ALTER TABLE wbccgroup_contact_immeuble
    ADD INDEX IF NOT EXISTS idx_ci_contact  (idContactF),
    ADD INDEX IF NOT EXISTS idx_ci_immeuble (idImmeubleF),
    ADD INDEX IF NOT EXISTS idx_ci_couple   (idContactF, idImmeubleF);

ALTER TABLE wbccgroup_company_immeuble
    ADD INDEX IF NOT EXISTS idx_coi_company  (idCompanyF),
    ADD INDEX IF NOT EXISTS idx_coi_immeuble (idImmeubleF),
    ADD INDEX IF NOT EXISTS idx_coi_couple   (idCompanyF, idImmeubleF);

ALTER TABLE wbccgroup_company_contact
    ADD INDEX IF NOT EXISTS idx_cc_company (idCompanyF),
    ADD INDEX IF NOT EXISTS idx_cc_contact (idContactF);

-- ── 6. wbccgroup_document_genere : suivi V2 + followup ───────────────────────
ALTER TABLE wbccgroup_document_genere
    ADD INDEX IF NOT EXISTS idx_doc_arrete       (idArreteF),
    ADD INDEX IF NOT EXISTS idx_doc_send_status  (send_status, sent_at),
    ADD INDEX IF NOT EXISTS idx_doc_validation   (validation_humaine_requise);

-- Index composite pour le followup_service (queries J+7/J+14/...)
ALTER TABLE wbccgroup_document_genere
    ADD INDEX IF NOT EXISTS idx_doc_followup (send_status, sent_at, idArreteF);

-- ── 7. wbccgroup_task : queries du moteur de tâches ──────────────────────────
ALTER TABLE wbccgroup_task
    ADD INDEX IF NOT EXISTS idx_task_arrete_status (idArreteF, status),
    ADD INDEX IF NOT EXISTS idx_task_overdue       (status, echeance);

-- ── 8. Vérifications ─────────────────────────────────────────────────────────
SELECT
    TABLE_NAME, INDEX_NAME, COLUMN_NAME, NON_UNIQUE
FROM INFORMATION_SCHEMA.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME LIKE 'wbccgroup_%'
  AND INDEX_NAME LIKE 'idx_%' OR INDEX_NAME LIKE 'uk_%'
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;
