-- Schéma de liaison Arrêtés <-> Immeubles
-- Objectif: pouvoir afficher "Arrêtés de cet immeuble" tout en gardant votre table `arretes` telle quelle.

START TRANSACTION;


 CREATE TABLE IF NOT EXISTS `arretes_immeubles` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `arrete_id` INT NOT NULL,
  `immeuble_id` INT NOT NULL,
  `date_liaison` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
   UNIQUE KEY `uk_arretes_immeubles` (`arrete_id`, `immeuble_id`),
   KEY `ix_arretes_immeubles_arrete` (`arrete_id`),
   KEY `ix_arretes_immeubles_immeuble` (`immeuble_id`),
   CONSTRAINT `fk_arretes_immeubles_arrete` FOREIGN KEY (`arrete_id`) REFERENCES `arretes` (`id`) ON DELETE CASCADE,
   CONSTRAINT `fk_arretes_immeubles_immeuble` FOREIGN KEY (`immeuble_id`) REFERENCES `wbccgroup_immeuble` (`idImmeuble`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `arretes`
  MODIFY `numero_arrete` VARCHAR(64) NULL COMMENT 'Numéro arrêté',
  MODIFY `type_arrete` VARCHAR(255) NULL COMMENT 'Type arrêté',
  MODIFY `date_arrete` DATE NULL COMMENT 'Date arrêté',
  MODIFY `texte_integral` LONGTEXT NULL COMMENT 'Texte intégral',
  MODIFY `url_source` VARCHAR(2048) NULL COMMENT 'URL source',
  MODIFY `dataset_id` VARCHAR(128) NULL COMMENT 'Dataset ID',
  MODIFY `resource_id` VARCHAR(128) NULL COMMENT 'Resource ID',
  MODIFY `date_insertion` DATETIME NOT NULL COMMENT 'Date insertion';

COMMIT;


