-- Ajout du sous-module "Arrêtés" dans le menu (sidebar)
-- IMPORTANT: ce script calcule les IDs automatiquement (MAX+1) pour éviter les collisions.
-- Adaptez @idModuleF si vous voulez placer "Arrêtés" dans un autre module.

START TRANSACTION;

-- Placer "Arrêtés" dans le même module que "Immeubles" (idModuleF=13 dans votre dump)
SET @idModuleF := 13;

-- Nouveau idSousModule
SET @newSousModuleId := (SELECT COALESCE(MAX(idSousModule), 0) + 1 FROM wbcc_sous_module);

INSERT INTO wbcc_sous_module
    (idSousModule, nomSousModule, numeroSousModule, controller, function, icon, etatSousModule, idModuleF)
VALUES
    (@newSousModuleId, 'Arrêtés', NULL, 'CampagneCb', 'listArretes', 'fas fa-file-signature', 1, @idModuleF);

-- Donner accès au rôle Admin (idRoleF=1) par défaut
SET @newRoleSousModuleId := (SELECT COALESCE(MAX(idRoleSousModule), 0) + 1 FROM wbcc_role_sous_module);

INSERT INTO wbcc_role_sous_module
    (idRoleSousModule, numeroRoleSousModule, idRoleF, idSousModuleF, etatRoleSousModule)
VALUES
    (@newRoleSousModuleId, NULL, 1, @newSousModuleId, 1);

COMMIT;


