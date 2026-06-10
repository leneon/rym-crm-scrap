-- ================================================================
-- SCRIPT DE NETTOYAGE DES DOUBLONS - wbccgroup_contact_immeuble
-- Généré le 2026-03-29
-- Analyse de 186 enregistrements → 5 doublons exacts détectés
-- ================================================================

-- ÉTAPE 0 : Sauvegarde de sécurité (toujours faire avant !)
CREATE TABLE IF NOT EXISTS `wbccgroup_contact_immeuble_backup_20260329`
  SELECT * FROM `wbccgroup_contact_immeuble`;

-- ================================================================
-- ÉTAPE 1 : Supprimer les 5 doublons exacts
--   Critère : même (idImmeubleF, idContactF, liaison) → garder le plus ancien
-- ================================================================

-- Doublon 1/5 : Immeuble 14, Contact 23 (Joan TURLEY), rôle=proprietaire
-- → garder idContactImmeuble=23, supprimer id=24
DELETE FROM `wbccgroup_contact_immeuble` WHERE `idContactImmeuble` = 24;

-- Doublon 2/5 : Immeuble 23, Contact 46 (Patrick LE MAGNEN), rôle=proprietaire
-- → garder idContactImmeuble=47, supprimer id=49
DELETE FROM `wbccgroup_contact_immeuble` WHERE `idContactImmeuble` = 49;

-- Doublon 3/5 : Immeuble 25, Contact 49 (Khader BELAYACHI), rôle=proprietaire
-- → garder idContactImmeuble=52, supprimer id=54
DELETE FROM `wbccgroup_contact_immeuble` WHERE `idContactImmeuble` = 54;

-- Doublon 4/5 : Immeuble 58, Contact 103, rôle=proprietaire
-- → garder idContactImmeuble=108, supprimer id=110
DELETE FROM `wbccgroup_contact_immeuble` WHERE `idContactImmeuble` = 110;

-- Doublon 5/5 : Immeuble 85, Contact 157, rôle=proprietaire
-- → garder idContactImmeuble=168, supprimer id=169
DELETE FROM `wbccgroup_contact_immeuble` WHERE `idContactImmeuble` = 169;

-- ================================================================
-- ÉTAPE 2 : Ajouter la contrainte UNIQUE pour prévenir les futurs doublons
-- ================================================================

-- Vérification préalable (doit retourner 0 lignes avant d'appliquer l'ALTER) :
-- SELECT idImmeubleF, idContactF, liaison, COUNT(*) as n
-- FROM wbccgroup_contact_immeuble
-- GROUP BY idImmeubleF, idContactF, liaison HAVING n > 1;

ALTER TABLE `wbccgroup_contact_immeuble`
  ADD UNIQUE KEY `uq_immeuble_contact_liaison` (`idImmeubleF`, `idContactF`, `liaison`(100));

-- ================================================================
-- ÉTAPE 3 : (Optionnel) Nettoyer le contact #2 'Vacant'
-- Ce contact unique est réutilisé pour 8 immeubles différents comme
-- placeholder d'occupant vide. Ce n'est pas un doublon exact mais
-- une mauvaise pratique qui empêche de distinguer les cas "vraiment vacant"
-- immeuble par immeuble.
-- Immeubles concernés : 1, 23, 25, 39, 58, 67, 68, 82
--
-- Option A : ne rien faire (acceptable si le Vacant est informatif)
-- Option B : supprimer les liaisons Vacant (occupant non identifié)
-- DELETE FROM wbccgroup_contact_immeuble WHERE idContactF = 2;
-- ================================================================

-- ================================================================
-- VÉRIFICATION FINALE
-- ================================================================
SELECT
  COUNT(*) AS total_enregistrements,
  COUNT(DISTINCT CONCAT(idImmeubleF, '-', idContactF, '-', COALESCE(liaison,''))) AS triplets_uniques
FROM `wbccgroup_contact_immeuble`;
-- → Les deux valeurs doivent être identiques (=181 après suppression des 5 doublons)
