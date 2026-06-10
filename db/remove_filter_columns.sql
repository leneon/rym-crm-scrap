-- Migration : retirer certaines colonnes du filtre avancé des arrêtés
-- Action : vider le COLUMN_COMMENT des colonnes à masquer
-- (le filtre avancé ne montre que les colonnes avec COLUMN_COMMENT != '')

ALTER TABLE `wbccgroup_arrete`
  MODIFY `autoriteEmettrice` VARCHAR(255)  NULL     COMMENT '',
  MODIFY `pdfPath`           VARCHAR(1024) NULL     COMMENT '',
  MODIFY `portailCodeInsee`  VARCHAR(10)   NULL     COMMENT '',
  MODIFY `urlSource`         VARCHAR(2048) NULL     COMMENT '',
  MODIFY `idArrete`          INT           NOT NULL COMMENT '',  
  MODIFY `texteIntegral`     TEXT          NULL     COMMENT '';

-- idArrete : clé primaire AUTO_INCREMENT, déjà sans comment en général,
-- mais au cas où elle aurait été commentée :
-- ALTER TABLE `wbccgroup_arrete` MODIFY `idArrete` INT NOT NULL AUTO_INCREMENT COMMENT '';

-- mesuresImposees : si la colonne existe
-- ALTER TABLE `wbccgroup_arrete` MODIFY `mesuresImposees` TEXT NULL COMMENT '';
