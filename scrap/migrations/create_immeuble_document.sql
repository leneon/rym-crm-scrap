-- Migration: Create wbccgroup_immeuble_document junction table
-- Links documents (wbccgroup_document) to immeubles (wbccgroup_immeuble)
-- Required for: arrêté PDFs appearing in the "Pièces jointes" section of immeuble detail

CREATE TABLE IF NOT EXISTS `wbccgroup_immeuble_document` (
    `idImmeubleDocument` INT AUTO_INCREMENT PRIMARY KEY,
    `idDocumentF` INT NOT NULL,
    `idImmeubleF` INT NOT NULL,
    `dateAjout` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_idDocumentF` (`idDocumentF`),
    INDEX `idx_idImmeubleF` (`idImmeubleF`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;
