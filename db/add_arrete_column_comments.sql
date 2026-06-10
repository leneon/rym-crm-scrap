-- Ajout des COLUMN_COMMENT pour permettre le filtre avancé sur wbccgroup_arrete
-- Le filtre avancé récupère uniquement les colonnes avec COLUMN_COMMENT != ''
-- Ajout d'index pour améliorer les performances de filtrage et tri

-- Colonnes EXCLUES du filtre avancé (COMMENT vide intentionnellement) :
--   idArrete, autoriteEmettrice, pdfPath (chemin relatif),
--   portailCodeInsee, mesuresImposees, texteIntegral, urlSource

-- 1. Colonnes VISIBLES dans le filtre avancé (COMMENT renseigné)
ALTER TABLE `wbccgroup_arrete`
  MODIFY `numeroArrete`    VARCHAR(64)   NOT NULL COMMENT 'Numéro arrêté',
  MODIFY `titreArrete`     VARCHAR(1024) NULL     COMMENT 'Titre arrêté',
  MODIFY `typeArrete`      VARCHAR(255)  NULL     COMMENT 'Type arrêté',
  MODIFY `dateArrete`      DATE          NULL     COMMENT 'Date arrêté',
  MODIFY `dateCreation`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Date création',
  MODIFY `autoriteType`    VARCHAR(50)   NULL     COMMENT 'Type autorité',
  MODIFY `communeArrete`   VARCHAR(255)  NULL     COMMENT 'Commune arrêté',
  MODIFY `departementArrete` VARCHAR(255) NULL    COMMENT 'Département arrêté',
  MODIFY `portailCodePostal` VARCHAR(10)  NULL    COMMENT 'Code postal portail';

-- 2. Colonnes MASQUÉES du filtre avancé (COMMENT vidé)
ALTER TABLE `wbccgroup_arrete`
  MODIFY `idArrete`          INT           NOT NULL AUTO_INCREMENT COMMENT '',
  MODIFY `autoriteEmettrice` VARCHAR(255)  NULL     COMMENT '',
  MODIFY `pdfPath`           VARCHAR(1024) NULL     COMMENT '',
  MODIFY `portailCodeInsee`  VARCHAR(10)   NULL     COMMENT '',
  MODIFY `urlSource`         VARCHAR(2048) NULL     COMMENT '',
  MODIFY `texteIntegral`     TEXT          NULL     COMMENT '';

-- 2. Ajout d'index pour améliorer les performances de filtrage et tri
-- Note: Si un index existe déjà, l'erreur peut être ignorée

-- Index sur numeroArrete (recherche fréquente)
ALTER TABLE `wbccgroup_arrete` ADD INDEX `ix_wbccgroup_arrete_numeroArrete` (`numeroArrete`);

-- Index sur typeArrete (filtre par type)
ALTER TABLE `wbccgroup_arrete` ADD INDEX `ix_wbccgroup_arrete_typeArrete` (`typeArrete`);

-- Index sur dateArrete (tri par date)
ALTER TABLE `wbccgroup_arrete` ADD INDEX `ix_wbccgroup_arrete_dateArrete` (`dateArrete`);

-- Index sur dateCreation (tri par date de création)
ALTER TABLE `wbccgroup_arrete` ADD INDEX `ix_wbccgroup_arrete_dateCreation` (`dateCreation`);

-- Index sur communeArrete (filtre par commune)
ALTER TABLE `wbccgroup_arrete` ADD INDEX `ix_wbccgroup_arrete_communeArrete` (`communeArrete`);

-- Index sur departementArrete (filtre par département)
ALTER TABLE `wbccgroup_arrete` ADD INDEX `ix_wbccgroup_arrete_departementArrete` (`departementArrete`);

-- Index sur autoriteEmettrice (filtre par autorité)
ALTER TABLE `wbccgroup_arrete` ADD INDEX `ix_wbccgroup_arrete_autoriteEmettrice` (`autoriteEmettrice`);

-- Index composite sur typeArrete + dateArrete (filtre + tri fréquent)
ALTER TABLE `wbccgroup_arrete` ADD INDEX `ix_wbccgroup_arrete_type_date` (`typeArrete`, `dateArrete`);

