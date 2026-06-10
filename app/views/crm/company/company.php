<?php include_once APPROOT . '/views/crm/blocs/uniformCrmUi.php'; ?>
<?php
$active = "red";
$connectedUser = $data['connectedUser'] ?? null;
$narReferentiel = $data['narReferentiel'] ?? [];
// var_dump($connectedUser);
?>

<div class="container-fluid">
    <form id="msform" method="POST" enctype="multipart/form-data" action="<?= linkTo("CompanyGroup", "saveSociete") ?>"
        data-company-social-root="1" data-company-social-autosave="0">
        <?php if ($company): ?>
            <input type="hidden" name="idCompany" value="<?= htmlspecialchars($company->idCompany ?? '') ?>">
        <?php endif; ?>

        <!-- Champ caché pour stocker les IDs des campagnes sélectionnées -->
        <input type="hidden" name="campagneVocalcomIds" id="campagneVocalcomIds"
            value="<?= isset($selectedCampagneIds) ? $selectedCampagneIds : '' ?>">

        <?php
        // Récupérer l'idContact passé en paramètre
        $idContact = isset($data['idContact']) ? $data['idContact'] : null;

        // Si un idContact est présent, chercher les informations du contact
        if ($idContact) {
            $contactModel = new ContactGroup(); // Adaptez le nom selon votre modèle
            $contactInfo = $contactModel->findById($idContact);

            if ($contactInfo) {
        ?>
                <div class="row mt-2 mb-3">
                    <div class="col-md-12">
                        <div class="alert alert-info">
                            <i class="fas fa-user"></i> Cette société sera associée au contact :
                            <strong><?= $contactInfo->prenom . ' ' . $contactInfo->nom ?></strong>
                            <input type="hidden" name="idContact" value="<?= $idContact ?>">
                            <input type="hidden" name="fromContact" value="1">
                        </div>
                    </div>
                </div>
        <?php
            }
        }
        ?>

        <div class="row mt-4">
            <!-- Première colonne - Carte de visite -->
            <div class="col-md-4 text-left px-3">
                <fieldset class="crm-form-fieldset" style="height: 870px;">
                    <legend class="text-center legend font-weight-bold text-uppercase">
                        <i class="icofont-info-circle my-1"></i>1-CARTE DE VISITE
                    </legend>
                    <div class="container-fluid px-0">
                        <!-- Nom -->
                        <div class="form-group">
                            <label class="font-weight-bold">Dénomination Sociale</label>
                            <input type="text" name="name" class="form-control" required
                                value="<?= $company ? $company->name : '' ?>">
                        </div>

                        <!-- Enseigne -->
                        <div class="form-group">
                            <label class="font-weight-bold">Enseigne</label>
                            <input type="text" name="enseigne" class="form-control"
                                value="<?= $company ? $company->enseigne : '' ?>">
                        </div>

                        <!-- Téléphone -->
                        <div class="form-group">
                            <label class="font-weight-bold">Téléphone</label>
                            <div class="input-group">
                                <input type="tel" name="businessPhone" class="form-control"
                                    value="<?= $company ? $company->businessPhone : '' ?>"
                                    placeholder="Entrez le numéro de téléphone">
                                <?php if ($company && $company->businessPhone): ?>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-success" title="WhatsApp">
                                            <a target="_blank"
                                                href="https://api.whatsapp.com/send?phone=33<?= str_replace(' ', '', $company->businessPhone) ?>"
                                                style="color: #ffffff;">
                                                <i class="fab fa-whatsapp"></i>
                                            </a>
                                        </button>
                                        <button type="button" class="btn btn-info" title="Appeler"
                                            onclick="callContact('<?= $company->businessPhone ?>')">
                                            <i class="fas fa-phone-alt"></i>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Email -->
                        <div class="form-group">
                            <label class="font-weight-bold">Email</label>
                            <div class="input-group">
                                <input type="email" name="email" class="form-control"
                                    value="<?= $company ? $company->email : '' ?>" placeholder="Entrez l'adresse email">
                                <?php if ($company && $company->email): ?>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-success" title="Envoyer un email">
                                            <a href="#" data-section="communication" style="color: #ffffff;">
                                                <i class="fas fa-envelope"></i>
                                            </a>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Email 2 -->
                        <div class="form-group">
                            <label class="font-weight-bold">Email 2</label>
                            <div class="input-group">
                                <input type="email" name="email2" class="form-control"
                                    value="<?= $company ? $company->email2 : '' ?>"
                                    placeholder="Entrez le deuxième email">
                                <?php if ($company && $company->email2): ?>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-success" title="Envoyer un email">
                                            <a href="#" data-section="communication" style="color: #ffffff;">
                                                <i class="fas fa-envelope"></i>
                                            </a>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Site Web -->
                        <!-- Site Web -->
                        <div class="form-group">
                            <label class="font-weight-bold">Site Web</label>
                            <div class="input-group">
                                <?php if ($company && $company->webaddress): ?>
                                    <div class="input-group-append">
                                        <a href="<?= strpos($company->webaddress, 'http') === 0 ? $company->webaddress : 'https://' . $company->webaddress ?>"
                                            target="_blank" class="btn"
                                            style="background-color: #2196F3; color: #ffffff; border-radius: 5px;">
                                            <i class="fas fa-globe" style="color: #ffffff;"></i>
                                        </a>
                                    </div>
                                <?php endif; ?>
                                <input type="url" name="webaddress" class="form-control"
                                    value="<?= $company ? $company->webaddress : '' ?>"
                                    placeholder="https://www.exemple.com">
                            </div>
                        </div>

                        <!-- CategorieDO -->
                        <div class="form-group">
                            <label class="font-weight-bold">Catégorie DO</label>
                            <select name="categorieDO" id="idCategorieDO" class="form-control">
                                <option value="">Sélectionnez une catégorie</option>
                                <?php if (isset($data['categoriesDO']) && !empty($data['categoriesDO'])) : ?>
                                    <?php foreach ($data['categoriesDO'] as $categorie) : ?>
                                        <?php
                                        $selected = ($company && $company->categorieDO == $categorie->idCategorieDO) ? 'selected' : '';
                                        ?>
                                        <option value="<?= $categorie->idCategorieDO ?>" <?= $selected ?>>
                                            <?= $categorie->libelleCategorieDo ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <!-- SousCategorieDO -->
                        <div class="form-group">
                            <label class="font-weight-bold">Sous-Catégorie DO</label>
                            <select name="sousCategorieDO" id="idSousCategorieDO" class="form-control">
                                <option value="">Sélectionnez une sous-catégorie</option>
                                <?php if (isset($data['subCategoriesDO']) && !empty($data['subCategoriesDO'])) : ?>
                                    <?php foreach ($data['subCategoriesDO'] as $sousCategorie) : ?>
                                        <?php
                                        $selected = ($company && $company->sousCategorieDO == $sousCategorie->idSousCategorieDo) ? 'selected' : '';
                                        ?>
                                        <option value="<?= $sousCategorie->idSousCategorieDo ?>" <?= $selected ?>>
                                            <?= $sousCategorie->libelleSousCategorie ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <!-- Status -->
                        <div class="form-group">
                            <label class="font-weight-bold">Statut</label>
                            <div class="input-group">
                                <input type="text" id="statusInput" name="status" class="form-control" readonly
                                    value="<?= $company ? $company->category : '' ?>">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-red" data-toggle="modal"
                                        data-target="#statusModal">
                                        Charger
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </fieldset>
            </div>

            <!-- Deuxième colonne - Adresse -->
            <div class="col-md-4 text-left px-3">
                <fieldset class="crm-form-fieldset" style="height: 870px; overflow-y: auto;">
                    <legend class="text-center legend font-weight-bold text-uppercase">
                        <i class="icofont-info-circle"></i>2-ADRESSE
                    </legend>
                    <div class="col-md-12 px-0 mt-0">
                        <div class="row text-left mt-0">
                            <!-- Adresse -->
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Adresse 1</label>
                                </div>
                                <div class="col-md-12">
                                    <input type="text" name="businessLine1" id="businessLine1" class="form-control"
                                        value="<?= $company ? $company->businessLine1 : '' ?>">
                                </div>
                            </div>
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Adresse 2</label>
                                </div>
                                <div class="col-md-12">
                                    <input type="text" name="businessLine2" id="businessLine2" class="form-control"
                                        value="<?= $company ? $company->businessLine2 : '' ?>">
                                </div>
                            </div>

                            <!-- Code Postal -->
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Code Postal</label>
                                </div>
                                <div class="col-md-12">
                                    <input type="text" name="businessPostalCode" id="businessPostalCode"
                                        class="form-control" readonly
                                        value="<?= $company ? $company->businessPostalCode : '' ?>">
                                </div>
                            </div>

                            <!-- Ville -->
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Ville</label>
                                </div>
                                <div class="col-md-12">
                                    <input type="text" readonly name="businessCity" id="businessCity"
                                        class="form-control" value="<?= $company ? $company->businessCity : '' ?>">
                                </div>
                            </div>

                            <!-- Département -->
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Département</label>
                                </div>
                                <div class="col-md-12">
                                    <input type="text" readonly name="businessState" id="businessState"
                                        class="form-control" value="<?= $company ? $company->businessState : '' ?>">
                                </div>
                            </div>

                            <!-- Région -->
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Région</label>
                                </div>
                                <div class="col-md-12">
                                    <input type="text" readonly name="region" id="region" class="form-control"
                                        value="<?= $company ? $company->region : '' ?>">
                                </div>
                            </div>

                            <?php
                            $crmBlockId = 'companyAddressTools_' . ($company && isset($company->idCompany) ? $company->idCompany : 'new');
                            $crmAddressFieldId = 'businessLine1';
                            $crmPostalFieldId = 'businessPostalCode';
                            $crmCityFieldId = 'businessCity';
                            $crmContextType = 'company';
                            $crmContextId = $company && isset($company->idCompany) ? $company->idCompany : '';
                            $crmLinkLiaison = 'adresse';
                            $crmButtonLabel = 'Lier à un immeuble';
                            include APPROOT . '/views/crm/blocs/addressImmeubleTools.php';
                            ?>

                            <!-- businessCountryName -->
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Pays</label>
                                </div>
                                <div class="col-md-12">
                                    <input type="text" readonly name="pays" id="pays" class="form-control"
                                        value="<?= $company ? $company->businessCountryName : '' ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                </fieldset>
            </div>

            <!-- Troisième colonne - Infos juridiques -->
            <div class="col-md-4 text-left px-3">
                <fieldset class="crm-form-fieldset" style="height: 870px;">
                    <legend class="text-center legend font-weight-bold text-uppercase">
                        <i class="icofont-info-circle"></i>3-INFOS JURIDIQUES
                    </legend>
                    <div class="col-md-12 px-0 mt-0">
                        <div class="row text-left mt-0">
                            <!-- Numéro RCS -->
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Numéro RCS</label>
                                </div>
                                <div class="col-md-12">
                                    <input type="text" name="numeroRCS" id="numeroRCS" class="form-control"
                                        value="<?= $company ? $company->numeroRCS : '' ?>" onkeyup="setupRCS()"
                                        onchange="setupRCS()">
                                </div>
                            </div>

                            <!-- Numéro SIRET -->
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Numéro SIRET</label>
                                </div>
                                <div class="col-md-12">
                                    <input type="text" name="numeroSiret" id="numeroSiret" class="form-control"
                                        value="<?= $company ? $company->numeroSiret : '' ?>" onkeyup="setupSiret()"
                                        onchange="setupSiret()">
                                </div>
                            </div>

                            <!-- Ville RCS -->
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Ville RCS</label>
                                </div>
                                <div class="col-md-12">
                                    <input type="text" name="villeRCS" class="form-control"
                                        value="<?= $company ? $company->villeRCS : '' ?>">
                                </div>
                            </div>

                            <!-- Capital -->
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Capital</label>
                                </div>
                                <div class="col-md-12">
                                    <input type="text" name="revenue" class="form-control"
                                        value="<?= $company ? $company->revenue : '' ?>">
                                </div>
                            </div>

                            <!-- Année de création -->
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Année de création</label>
                                </div>
                                <div class="col-md-12">
                                    <input type="date" name="dateCreationJuridique" class="form-control"
                                        value="<?= $company ? $company->dateCreationJuridique : '' ?>">
                                </div>
                            </div>

                            <!-- Chiffre d'affaire -->
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Chiffre d'affaire</label>
                                </div>
                                <div class="col-md-12">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <label>Année</label>
                                            <select name="anneeAffaire" class="form-control">
                                                <option value="">Sélectionner une année</option>
                                                <?php for ($year = date('Y'); $year >= 1900; $year--): ?>
                                                    <option value="<?= $year ?>"
                                                        <?= $company && $company->anneeAffaire == $year ? 'selected' : '' ?>>
                                                        <?= $year ?>
                                                    </option>
                                                <?php endfor; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-8">
                                            <label>Montant</label>
                                            <input type="text" name="chiffreAffaire" class="form-control"
                                                placeholder="Montant"
                                                value="<?= $company ? $company->chiffreAffaire : '' ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Nombre employé -->
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Nombre employé</label>
                                </div>
                                <div class="col-md-12">
                                    <input type="number" name="numEmployees" class="form-control"
                                        value="<?= $company ? $company->numEmployees : '' ?>">
                                </div>
                            </div>

                            <!-- KBIS -->
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">KBIS</label>
                                </div>
                                <div class="col-md-12 d-flex align-items-center">
                                    <input type="text" name="kbs" class="form-control flex-grow-1" readonly
                                        value="<?= $company ? $company->kbs : '' ?>">
                                    <button type="button" class="btn btn-primary ml-2 btn-view-kbis"
                                        <?= (!$company || !$company->kbs) ? 'disabled' : '' ?>>
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button type="button" class="btn btn-info ml-2 btn-add-kbis">
                                        <i class="fas fa-upload"></i>
                                    </button>
                                </div>
                            </div>


                            <!-- Forme juridique -->
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Forme juridique</label>
                                </div>
                                <div class="col-md-12">
                                    <select name="idFormeJuridiqueF" class="form-control">
                                        <option value="">Sélectionner une forme juridique</option>
                                        <?php if (isset($data['formesJuridiques']) && !empty($data['formesJuridiques'])) : ?>
                                            <?php foreach ($data['formesJuridiques'] as $forme) : ?>
                                                <?php
                                                $selected = ($company && isset($company->idFormeJuridiqueF) && $company->idFormeJuridiqueF == $forme->idFormeJuridique) ? 'selected' : '';
                                                ?>
                                                <option value="<?= $forme->idFormeJuridique ?>" <?= $selected ?>>
                                                    <?= $forme->libelleFormeJuridique ?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                </fieldset>
            </div>
        </div>

        <!-- Nouvelle rangée pour Fédération et Réseaux sociaux -->
        <div class="row mt-4">
            <!-- Quatrième colonne - Activité -->
            <div class="col-md-4 text-left px-3">
                <fieldset class="crm-form-fieldset" style="height: 580px; overflow-y: auto;">
                    <legend class="text-center legend font-weight-bold text-uppercase">
                        <i class="icofont-connection"></i> 4- ACTIVITE
                    </legend>
                    <div class="col-md-12 px-0 mt-0">
                        <div class="col-md-12 px-0 mt-0">
                            <div class="row text-left mt-0">
                                <!-- SOCIÉTÉ MÈRE / FÉDÉRATION -->
                                <div class="col-md-12 mb-3">
                                    <div class="col-md-12">
                                        <label class="font-weight-bold">Société mère / Fédération</label>
                                    </div>
                                    <div class="col-md-12">
                                        <div class="input-group">
                                            <input type="text" id="federationInput" name="federationName"
                                                class="form-control" readonly
                                                value="<?= isset($federationName) ? $federationName : '' ?>">
                                            <input type="hidden" name="idFederation"
                                                value="<?= $company && property_exists($company, 'idFederation') && $company->idFederation ? $company->idFederation : '' ?>">
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-red" data-toggle="modal"
                                                    data-target="#federationModal">
                                                    Charger
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row text-left mt-0">
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Secteur Activité</label>
                                </div>
                                <div class="col-md-12">
                                    <div class="input-group">
                                        <input type="text" name="metier" class="form-control"
                                            value="<?= $company ? $company->metier : '' ?>">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-red" data-toggle="modal"
                                                data-target="#metierModal">
                                                Charger
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Code NAF</label>
                                </div>
                                <div class="col-md-12">
                                    <input type="text" name="siccode" id="siccode" class="form-control"
                                        value="<?= $company ? $company->siccode : '' ?>">
                                </div>
                            </div>

                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Code NAR calculé</label>
                                </div>
                                <div class="col-md-12">
                                    <input type="text" id="code_nar_display" class="form-control" readonly
                                        value="<?= ($company && isset($company->code_nar)) ? htmlspecialchars((string)$company->code_nar, ENT_QUOTES, 'UTF-8') : '' ?>">
                                </div>
                            </div>

                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Libellé NAR</label>
                                </div>
                                <div class="col-md-12">
                                    <input type="text" id="libelle_nar_display" class="form-control" readonly
                                        value="<?= ($company && isset($company->libelle_nar)) ? htmlspecialchars((string)$company->libelle_nar, ENT_QUOTES, 'UTF-8') : '' ?>">
                                </div>
                            </div>

                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Override NAR manuel</label>
                                </div>
                                <div class="col-md-12">
                                    <select name="nar_override_value" id="nar_override_value" class="form-control">
                                        <option value="">Automatique</option>
                                        <?php foreach ($narReferentiel as $narItem): ?>
                                            <?php $narCodeOption = $narItem->code_nar ?? ''; ?>
                                            <?php $narLabelOption = $narItem->libelle_nar ?? ''; ?>
                                            <?php $narSelected = ($company && isset($company->nar_override_manuel) && (string)$company->nar_override_manuel === '1' && isset($company->code_nar) && (string)$company->code_nar === (string)$narCodeOption) ? 'selected' : ''; ?>
                                            <option
                                                value="<?= htmlspecialchars((string)$narCodeOption, ENT_QUOTES, 'UTF-8') ?>"
                                                <?= $narSelected ?>>
                                                <?= htmlspecialchars((string)$narCodeOption . ' - ' . (string)$narLabelOption, ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">Laisse vide pour le calcul automatique. Renseigne une
                                        valeur seulement si tu veux forcer le NAR.</small>
                                </div>
                            </div>

                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Source / confiance NAR</label>
                                </div>
                                <div class="col-md-12">
                                    <input type="text" id="nar_meta_display" class="form-control" readonly
                                        value="<?= ($company && (isset($company->nar_source_regle) || isset($company->nar_confiance))) ? htmlspecialchars(trim((string)($company->nar_source_regle ?? '') . ' / ' . (string)($company->nar_confiance ?? '')), ENT_QUOTES, 'UTF-8') : '' ?>">
                                </div>
                            </div>

                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Commentaire mappage NAR</label>
                                </div>
                                <div class="col-md-12">
                                    <textarea id="nar_commentaire_display" class="form-control" rows="3"
                                        readonly><?= ($company && isset($company->nar_commentaire_calcule)) ? htmlspecialchars((string)$company->nar_commentaire_calcule, ENT_QUOTES, 'UTF-8') : '' ?></textarea>
                                </div>
                            </div>

                            <!-- Activité principale -->
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Activité principale (Métier)</label>
                                </div>
                                <div class="col-md-12">
                                    <input type="text" name="industry" class="form-control"
                                        value="<?= $company ? $company->industry : '' ?>">
                                </div>
                            </div>

                            <!-- Franchise -->
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Est-ce que la société est franchisée ?</label>
                                </div>
                                <div class="col-md-12 row">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="franchise" id="franchiseOUI"
                                            value="OUI"
                                            <?= $company && $company->franchise == 'OUI' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="franchiseOUI">OUI</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="franchise" id="franchiseNON"
                                            value="NON"
                                            <?= $company && $company->franchise == 'NON' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="franchiseNON">NON</label>
                                    </div>
                                </div>
                            </div>



                            <!-- Intégré -->
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Est-ce que la société est intégrée ?</label>
                                </div>
                                <div class="col-md-12 row">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="integre" id="integreOUI"
                                            value="OUI" <?= $company && $company->integre == 'OUI' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="integreOUI">OUI</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="integre" id="integreNON"
                                            value="NON" <?= $company && $company->integre == 'NON' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="integreNON">NON</label>
                                    </div>
                                </div>
                            </div>


                        </div>
                    </div>
                </fieldset>
            </div>

            <!-- Cinquième colonne - Réseaux sociaux -->
            <div class="col-md-4 text-left px-3">
                <fieldset class="crm-form-fieldset" style="height: 580px; overflow-y: auto;">
                    <legend class="text-center legend font-weight-bold text-uppercase mb-4">
                        5-RÉSEAUX SOCIAUX
                    </legend>
                    <div class="col-md-12 px-0 mt-0">
                        <div class="row text-left mt-0">

                            <!-- Portail arrêtés / actes -->
                            <div class="col-md-12 mb-4">
                                <label class="font-weight-bold">Lien portail arrêtés / actes</label>
                                <div class="input-group">
                                    <?php if ($company && !empty($company->lien_portail)): ?>
                                        <div class="input-group-append">
                                            <a href="<?= strpos((string)$company->lien_portail, 'http') === 0 ? $company->lien_portail : 'https://' . ltrim((string)$company->lien_portail, '/') ?>"
                                                target="_blank" class="btn"
                                                style="background-color: #6f42c1; color: #ffffff; border-radius: 5px;">
                                                <i class="fas fa-landmark" style="color: #ffffff;"></i>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <input type="url" name="lien_portail" class="form-control"
                                        value="<?= $company && isset($company->lien_portail) ? htmlspecialchars((string)$company->lien_portail, ENT_QUOTES, 'UTF-8') : '' ?>"
                                        placeholder="https://.../arretes ou https://.../actes-administratifs">
                                </div>
                                <small class="text-muted">Portail officiel où la mairie publie ses arrêtés / actes administratifs.</small>
                            </div>

                            <!-- WhatsApp -->
                            <div class="col-md-12 mb-4">
                                <label class="font-weight-bold">WhatsApp</label>
                                <div class="input-group">
                                    <?php if ($company && $company->whatsapp): ?>
                                        <div class="input-group-append">
                                            <a href="https://api.whatsapp.com/send?phone=<?= str_replace(' ', '', $company->whatsapp) ?>"
                                                target="_blank" class="btn"
                                                style="background-color: #25D366; color: #ffffff; border-radius: 5px;">
                                                <i class="fab fa-whatsapp" style="color: #ffffff;"></i>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <input type="text" name="whatsapp" class="form-control"
                                        value="<?= $company ? $company->whatsapp : '' ?>"
                                        placeholder="Entrez votre numéro WhatsApp">
                                </div>
                            </div>

                            <!-- Skype -->
                            <div class="col-md-12 mb-4">
                                <label class="font-weight-bold">Skype</label>
                                <div class="input-group">
                                    <?php if ($company && $company->skype): ?>
                                        <div class="input-group-append">
                                            <a href="skype:<?= $company->skype ?>?chat" class="btn"
                                                style="background-color: #00AFF0; color: #ffffff; border-radius: 5px;">
                                                <i class="fab fa-skype" style="color: #ffffff;"></i>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <input type="text" name="skype" class="form-control"
                                        value="<?= $company ? $company->skype : '' ?>"
                                        placeholder="Entrez votre identifiant Skype">
                                </div>
                            </div>

                            <!-- LinkedIn -->
                            <div class="col-md-12 mb-4">
                                <label class="font-weight-bold">LinkedIn</label>
                                <div class="input-group">
                                    <?php if ($company && $company->linkedin): ?>
                                        <div class="input-group-append">
                                            <a href="<?= $company->linkedin ?>" target="_blank" class="btn"
                                                style="background-color: #0077B5; color: #ffffff; border-radius: 5px;">
                                                <i class="fab fa-linkedin-in" style="color: #ffffff;"></i>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <input type="url" name="linkedin" class="form-control"
                                        value="<?= $company ? $company->linkedin : '' ?>"
                                        placeholder="https://www.linkedin.com/company/nom-entreprise">
                                </div>
                            </div>

                            <!-- Facebook -->
                            <div class="col-md-12 mb-4">
                                <label class="font-weight-bold">Facebook</label>
                                <div class="input-group">
                                    <?php if ($company && $company->facebook): ?>
                                        <div class="input-group-append">
                                            <a href="<?= $company->facebook ?>" target="_blank" class="btn"
                                                style="background-color: #3b5998; color: #ffffff; border-radius: 5px;">
                                                <i class="fab fa-facebook-f" style="color: #ffffff;"></i>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <input type="url" name="facebook" class="form-control"
                                        value="<?= $company ? $company->facebook : '' ?>"
                                        placeholder="https://www.facebook.com/nom-entreprise">
                                </div>
                            </div>

                            <!-- Instagram -->
                            <div class="col-md-12 mb-4">
                                <label class="font-weight-bold">Instagram</label>
                                <div class="input-group">
                                    <?php if ($company && $company->instagram): ?>
                                        <div class="input-group-append">
                                            <a href="<?= $company->instagram ?>" target="_blank" class="btn"
                                                style="background-color: #E1306C; color: #ffffff; border-radius: 5px;">
                                                <i class="fab fa-instagram" style="color: #ffffff;"></i>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <input type="url" name="instagram" class="form-control"
                                        value="<?= $company ? $company->instagram : '' ?>"
                                        placeholder="https://www.instagram.com/nom-entreprise">
                                </div>
                            </div>

                        </div>
                    </div>
                </fieldset>
            </div>

            <!-- Sixième colonne - Fédération -->
            <div class="col-md-4 text-left px-3">
                <fieldset class="crm-form-fieldset" style="height: 580px; overflow-y: auto;">
                    <legend class="text-center legend font-weight-bold text-uppercase">
                        <i class="icofont-connection"></i> 6-Divers
                    </legend>
                    <div class="col-md-12 px-0 mt-0">
                        <div class="row text-left mt-0">
                            <!-- CAMPAGNE -->
                            <div class="col-md-12 mb-3">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Campagne</label>
                                </div>
                                <div class="col-md-12">
                                    <div class="input-group">
                                        <input type="text" id="campagneInput" name="campagneName" class="form-control"
                                            readonly value="<?php
                                                            if (isset($companyCampagnes) && !empty($companyCampagnes)) {
                                                                $descriptions = [];
                                                                foreach ($companyCampagnes as $campagne) {
                                                                    $descriptions[] = $campagne->Description;
                                                                }
                                                                echo implode('; ', $descriptions);
                                                            }
                                                            ?>">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-red" data-toggle="modal"
                                                data-target="#campagneModal">
                                                Charger
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="font-weight-bold">Visibilité</label>
                            <select class="form-control" name="isPrivate" id="isPrivate">
                                <option value="0"
                                    <?= !$company || !isset($company->isPrivate) || (string)$company->isPrivate === '0' ? "selected" : "" ?>>
                                    Public
                                </option>
                                <option value="1"
                                    <?= $company && isset($company->isPrivate) && (string)$company->isPrivate === '1' ? "selected" : "" ?>>
                                    Privé
                                </option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="font-weight-bold">Inactivité de traitement</label>
                            <select class="form-control" name="inactif_traitement" id="inactif_traitement">
                                <option value="0" <?= !$company || !isset($company->inactif_traitement) || (string)$company->inactif_traitement === '0' ? 'selected' : '' ?>>Actif</option>
                                <option value="1" <?= $company && isset($company->inactif_traitement) && (string)$company->inactif_traitement === '1' ? 'selected' : '' ?>>Inactif</option>
                            </select>
                            <small class="text-muted">Quand une société est inactivée, elle reste visible dans l'index mais elle est ignorée dans les sélections de masse.</small>
                        </div>
                    </div>
                </fieldset>
            </div>
        </div>

        <!-- Nouvelle rangée -->
        <div class="row mt-4">
            <!-- Quatrième colonne - Activité -->
            <div class="col-12 text-left px-3">
                <fieldset class="crm-form-fieldset" style="height: 200px; overflow-y: auto;">
                    <legend class="text-center legend font-weight-bold text-uppercase">
                        <i class="icofont-connection"></i> 7- COMMENTAIRE
                    </legend>
                    <div class="col-12 px-0 mt-0">
                        <div class="row text-left mt-0">
                            <!-- Commentaire -->
                            <div class="col-12 mb-3">
                                <div class="col-12">
                                    <label class="font-weight-bold">Commentaire global</label>
                                </div>
                                <div class="col-12">
                                    <textarea name="commentaire"
                                        class="form-control"><?= $company && isset($company->commentaire) ? htmlspecialchars((string)$company->commentaire, ENT_QUOTES, 'UTF-8') : '' ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </fieldset>
            </div>

        </div>




        <!-- Boutons -->
        <div class="row mt-4 mb-3 crm-form-submit-row">
            <div class="col text-center">
                <button type="submit" class="btn btn-md text-white crm-btn-icon" style="background-color: darkgreen;">
                    <!-- <?= $company ? 'Modifier' : 'Enregistrer' ?> -->
                    Enregistrer
                </button>
            </div>
        </div>
    </form>
</div>

<?php include_once APPROOT . '/views/crm/blocs/companySocialLookup.php'; ?>

<script>
    function validateStatuses() {
        var selectedStatuses = [];
        document.querySelectorAll('.status-check:checked').forEach(function(checkbox) {
            selectedStatuses.push(checkbox.value);
        });
        document.getElementById('statusInput').value = selectedStatuses.join('; ');
        $('#statusModal').modal('hide');
    }

    function validateFederation() {
        var selectedFederation = document.querySelector('.federation-radio:checked');
        if (selectedFederation) {
            var federationId = selectedFederation.value;
            var federationName = selectedFederation.getAttribute('data-federation-name');
            var federationSiret = selectedFederation.getAttribute('data-federation-siret');
            var federationAddress = selectedFederation.getAttribute('data-federation-address');
            var federationPostal = selectedFederation.getAttribute('data-federation-postal');
            var federationCity = selectedFederation.getAttribute('data-federation-city');

            // Mettre à jour le champ visible
            document.getElementById('federationInput').value = federationName;

            // Mettre à jour le champ caché pour l'ID de la fédération
            var hiddenInput = document.querySelector('input[name="idFederation"]');
            if (!hiddenInput) {
                // Si le champ caché n'existe pas, le créer
                hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'idFederation';
                document.querySelector('form').appendChild(hiddenInput);
            }
            hiddenInput.value = federationId;

            // Option: Afficher les informations supplémentaires sous le champ
            var infoContainer = document.getElementById('federationInfoContainer');
            if (!infoContainer) {
                infoContainer = document.createElement('div');
                infoContainer.id = 'federationInfoContainer';
                infoContainer.className = 'small text-muted mt-1';
                document.getElementById('federationInput').parentNode.appendChild(infoContainer);
            }

            infoContainer.innerHTML =
                `<strong>SIRET:</strong> ${federationSiret || 'Non renseigné'} | 
             <strong>Adresse:</strong> ${federationAddress || 'Non renseignée'}, 
             ${federationPostal || ''} ${federationCity || ''}`;
        }
        $('#federationModal').modal('hide');
    }

    // Fonction pour valider la sélection du métier
    function validateMetier() {
        var selectedMetier = document.querySelector('.metier-radio:checked');
        if (selectedMetier) {
            var metierValue = selectedMetier.getAttribute('data-metier');
            var metierId = selectedMetier.value;

            // Mettre à jour le champ visible
            document.querySelector('input[name="metier"]').value = metierValue;

            // Mettre à jour le champ caché pour l'ID du métier si nécessaire
            var hiddenInput = document.querySelector('input[name="idMetier"]');
            if (!hiddenInput) {
                hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'idMetier';
                document.querySelector('form').appendChild(hiddenInput);
            }
            hiddenInput.value = metierId;

            // Afficher le métier formaté (underscores remplacés par des espaces)
            var metierDisplayName = metierValue.replace(/_/g, ' ');
            var metierDisplaySpan = document.getElementById('selectedMetierDisplay');
            if (metierDisplaySpan) {
                metierDisplaySpan.textContent = metierDisplayName;
            }
        } else {
            // Si aucun métier n'est sélectionné, vider les champs
            document.querySelector('input[name="metier"]').value = '';

            var hiddenInput = document.querySelector('input[name="idMetier"]');
            if (hiddenInput) {
                hiddenInput.value = '';
            }

            var metierDisplaySpan = document.getElementById('selectedMetierDisplay');
            if (metierDisplaySpan) {
                metierDisplaySpan.textContent = '';
            }
        }
        $('#metierModal').modal('hide');
    }


    function validateCampagnes() {
        var selectedCampagnes = [];
        var selectedCampagneIds = [];

        document.querySelectorAll('.campagne-check:checked').forEach(function(checkbox) {
            selectedCampagneIds.push(checkbox.value);
            selectedCampagnes.push(checkbox.getAttribute('data-campagne-description'));
        });

        // Mettre à jour le champ visible avec les descriptions des campagnes
        document.getElementById('campagneInput').value = selectedCampagnes.join('; ');

        // Mettre à jour le champ caché avec les IDs des campagnes
        document.getElementById('campagneVocalcomIds').value = selectedCampagneIds.join(';');

        $('#campagneModal').modal('hide');
    }

    // Ajouter la fonction de recherche de campagnes
    document.addEventListener('DOMContentLoaded', function() {
        const searchCampagne = document.getElementById('searchCampagne');
        // Récupérer les éléments du formulaire
        const categorieSelect = document.querySelector('select[name="categorieDO"]');
        const sousCategorieSelect = document.querySelector('select[name="sousCategorieDO"]');

        if (searchCampagne) {
            searchCampagne.addEventListener('keyup', function() {
                const searchValue = this.value.toLowerCase();
                const campagneItems = document.querySelectorAll('.campagne-item');

                campagneItems.forEach(item => {
                    const campagneText = item.querySelector('.form-check-label').textContent
                        .toLowerCase();
                    if (campagneText.includes(searchValue)) {
                        item.style.display = 'block';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        }

        const previewCategorieSelect = document.getElementById('idCategorieDO');
        const previewSousCategorieSelect = document.getElementById('idSousCategorieDO');
        const allSousCategories = <?= json_encode($subCategoriesDO) ?>;

        previewCategorieSelect.addEventListener('change', function() {
            filterSousCategories();
        });

        // Filtrer les sous-catégories au chargement de la page
        filterSousCategories();

        function filterSousCategories() {
            const selectedCategorieId = previewCategorieSelect.value;

            // Vider le select des sous-catégories
            previewSousCategorieSelect.innerHTML = '';

            // Ajouter l'option par défaut
            const defaultOption = document.createElement('option');
            defaultOption.value = '';
            defaultOption.text = 'Sélectionnez une sous-catégorie';
            previewSousCategorieSelect.appendChild(defaultOption);

            if (!selectedCategorieId) {
                previewSousCategorieSelect.disabled = true;
                return;
            }

            // Filtrer les sous-catégories pour la catégorie sélectionnée
            const filteredSousCategories = allSousCategories.filter(function(sousCategorie) {
                return sousCategorie.idCategorieF == selectedCategorieId;
            });

            if (filteredSousCategories.length > 0) {
                previewSousCategorieSelect.disabled = false;

                filteredSousCategories.forEach(function(sousCategorie) {
                    const option = document.createElement('option');
                    option.value = sousCategorie.idSousCategorieDo;
                    option.text = sousCategorie.libelleSousCategorie;
                    option.selected = "<?= ($company ? $company->sousCategorieDO : "") ?>" == sousCategorie
                        .idSousCategorieDo ? 'selected' :
                        '';
                    // option.setAttribute('data-categorie-id') == selectedCategorieId
                    previewSousCategorieSelect.appendChild(option);
                });
            } else {
                previewSousCategorieSelect.disabled = true;
            }
        }
    });

    function setupSiret() {
        let numeroSiretInput = document.querySelector('input[name="numeroSiret"]');
        // Récupérer la valeur du RCS et générer le SIRET
        const siret = numeroSiretInput.value.trim();
        const rcs = siret.substring(0, 9);

        // Mettre à jour le champ RCS
        document.getElementById('numeroRCS').value = rcs;
    }

    function setupRCS() {
        let numeroRCSInput = document.querySelector('input[name="numeroRCS"]');
        // Récupérer la valeur du RCS et générer le SIRET
        const rcs = numeroRCSInput.value.trim();
        const siret = rcs ? `${rcs}000` : '';

        // Mettre à jour le champ SIRET
        document.getElementById('numeroSiret').value = siret;

    }


    // const setupRCSSiretSync = () => {
    //     const numeroRCSInput = document.querySelector('input[name="numeroRCS"]');
    //     const numeroSiretInput = document.querySelector('input[name="numeroSiret"]');

    //     // Si l'un des champs n'existe pas, sortir de la fonction
    //     if (!numeroRCSInput || !numeroSiretInput) return;

    //     // Synchronisation RCS vers SIRET
    //     numeroRCSInput.addEventListener('input', function() {
    //         // Désactiver temporairement l'écouteur SIRET pour éviter les boucles
    //         // numeroSiretInput.removeEventListener('input', siretToRCSHandler);

    //         // Récupérer la valeur du RCS et générer le SIRET
    //         const rcs = this.value.trim();
    //         const siret = rcs ? `${rcs}000` : '';

    //         // Mettre à jour le champ SIRET
    //         numeroSiretInput.value = siret;


    //         // Réactiver l'écouteur SIRET après un court délai
    //         // setTimeout(() => {

    //         // numeroSiretInput.addEventListener('input', siretToRCSHandler);
    //         // }, 100);
    //     });

    //     // Fonction de gestion pour SIRET vers RCS
    //     const siretToRCSHandler = function() {
    //         // Désactiver temporairement l'écouteur RCS pour éviter les boucles
    //         // numeroRCSInput.removeEventListener('input', rcsToSiretHandler);

    //         // Récupérer la valeur du SIRET et extraire le RCS (9 premiers caractères)
    //         const siret = this.value.trim();
    //         const rcs = siret.substring(0, 9);

    //         // Mettre à jour le champ RCS
    //         numeroRCSInput.value = rcs;

    //         // Réactiver l'écouteur RCS après un court délai
    //         // setTimeout(() => {
    //         // numeroRCSInput.addEventListener('input', rcsToSiretHandler);
    //         // }, 100);
    //     };

    //     // Fonction de gestion pour RCS vers SIRET (stocker la référence pour pouvoir la supprimer)
    //     const rcsToSiretHandler = numeroRCSInput.oninput;

    //     // Ajouter l'écouteur SIRET vers RCS
    //     numeroSiretInput.addEventListener('input', siretToRCSHandler);
    // };

    // Ajouter la fonction de recherche de métiers lors du chargement du DOM
    document.addEventListener('DOMContentLoaded', function() {
        // Configuration de la synchronisation RCS/SIRET
        // setupRCSSiretSync();

        // Fonction pour la recherche de métiers
        const searchMetier = document.getElementById('searchMetier');
        if (searchMetier) {
            searchMetier.addEventListener('keyup', function() {
                const searchValue = this.value.toLowerCase();
                const metierItems = document.querySelectorAll('.metier-item');

                metierItems.forEach(item => {
                    const metierText = item.querySelector('.form-check-label').textContent
                        .toLowerCase();
                    if (metierText.includes(searchValue)) {
                        item.style.display = 'flex';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        }
    });

    function initialize() {
        var input = document.getElementById('businessLine1');
        if (input) {
            autocomplete = new google.maps.places.Autocomplete(input, {
                componentRestrictions: {
                    country: ["fr"]
                },
                fields: ["address_components", "geometry"],
                types: ["address"],
            });
            autocomplete.addListener("place_changed", fillInAddress);
        }
    }

    function fillInAddress() {
        // Get the place details from the autocomplete object.
        const place = autocomplete.getPlace();
        let address1 = "";
        let postcode = "";
        let city = "";
        let department = "";
        let region2 = "";

        for (const component of place.address_components) {
            const componentType = component.types[0];

            switch (componentType) {
                case "street_number": {
                    address1 = `${component.long_name} ${address1}`;
                    break;
                }
                case "route": {
                    address1 += component.short_name;
                    break;
                }
                case "postal_code": {
                    postcode = `${component.long_name}${postcode}`;
                    break;
                }
                case "locality": {
                    city = component.long_name;
                    break;
                }
                case "administrative_area_level_2": {
                    department = component.long_name;
                    break;
                }
                case "administrative_area_level_1": {
                    region2 = component.long_name;
                    break;
                }
            }
        }

        // Mettre à jour tous les champs
        document.getElementById('businessLine1').value = address1;
        document.getElementById('businessPostalCode').value = postcode;
        document.querySelector('input[name="businessCity"]').value = city;
        document.querySelector('input[name="businessState"]').value = department;
        document.querySelector('input[name="region"]').value = region2;

        // Déclencher les événements change manuellement pour que le système reconnaisse les changements
        businessLine1.dispatchEvent(new Event('change', {
            bubbles: true
        }));
        businessPostalCode.dispatchEvent(new Event('change', {
            bubbles: true
        }));
        businessCity.dispatchEvent(new Event('change', {
            bubbles: true
        }));
        businessState.dispatchEvent(new Event('change', {
            bubbles: true
        }));
        region.dispatchEvent(new Event('change', {
            bubbles: true
        }));
    }

    document.addEventListener('DOMContentLoaded', function() {
        function manageSocialNetworkIcons() {
            const socialInputs = {
                'webaddress': {
                    input: document.querySelector('input[name="webaddress"]'),
                    icon: 'fas fa-globe',
                    color: '#2196F3',
                    createLink: function(value) {
                        return value.startsWith('http') ? value : `https://${value}`;
                    }
                },
                'lien_portail': {
                    input: document.querySelector('input[name="lien_portail"]'),
                    icon: 'fas fa-landmark',
                    color: '#6f42c1',
                    createLink: function(value) {
                        return value.startsWith('http') ? value : `https://${value}`;
                    }
                },
                'whatsapp': {
                    input: document.querySelector('input[name="whatsapp"]'),
                    icon: 'fab fa-whatsapp',
                    color: '#25D366',
                    createLink: function(value) {
                        const cleanNumber = value.replace(/[^\d+]/g, '');
                        return `https://api.whatsapp.com/send?phone=${cleanNumber}`;
                    }
                },
                'skype': {
                    input: document.querySelector('input[name="skype"]'),
                    icon: 'fab fa-skype',
                    color: '#00AFF0',
                    createLink: function(value) {
                        return `skype:${value}?chat`;
                    }
                },
                'linkedin': {
                    input: document.querySelector('input[name="linkedin"]'),
                    icon: 'fab fa-linkedin-in',
                    color: '#0077B5',
                    createLink: function(value) {
                        return value.startsWith('http') ? value : `https://${value}`;
                    }
                },
                'facebook': {
                    input: document.querySelector('input[name="facebook"]'),
                    icon: 'fab fa-facebook-f',
                    color: '#3b5998',
                    createLink: function(value) {
                        return value.startsWith('http') ? value : `https://${value}`;
                    }
                },
                'instagram': {
                    input: document.querySelector('input[name="instagram"]'),
                    icon: 'fab fa-instagram',
                    color: '#E1306C',
                    createLink: function(value) {
                        return value.startsWith('http') ? value : `https://${value}`;
                    }
                }
            };

            Object.keys(socialInputs).forEach(key => {
                const social = socialInputs[key];
                if (!social.input) return;

                // Trouver le conteneur parent
                const parentContainer = social.input.closest('.input-group');

                // Vérifier s'il y a une valeur existante lors du chargement
                const initialValue = social.input.value.trim();

                // Ajouter un écouteur d'événements pour gérer l'affichage de l'icône
                social.input.addEventListener('input', function() {
                    const value = this.value.trim();

                    // Supprimer tous les liens existants dans le conteneur
                    const existingLinks = parentContainer.querySelectorAll('.input-group-append a');
                    existingLinks.forEach(link => link.parentElement.remove());

                    // Si le champ est vide et n'avait pas de valeur initiale, ne rien faire
                    if (!value && !initialValue) return;

                    const link = document.createElement('a');
                    link.href = social.createLink(value || initialValue);
                    link.target = '_blank';
                    link.className = 'btn';
                    link.style.backgroundColor = social.color;
                    link.style.color = '#ffffff';
                    link.style.borderRadius = '5px';

                    const icon = document.createElement('i');
                    icon.className = social.icon;
                    icon.style.color = '#ffffff';

                    link.appendChild(icon);

                    // Créer un nouveau conteneur d'icône
                    const iconContainer = document.createElement('div');
                    iconContainer.className = 'input-group-append';
                    iconContainer.appendChild(link);

                    // Remplacer ou ajouter le conteneur
                    const existingAppend = parentContainer.querySelector('.input-group-append');
                    if (existingAppend) {
                        parentContainer.removeChild(existingAppend);
                    }
                    parentContainer.appendChild(iconContainer);
                });

                // Gérer l'affichage initial si une valeur existe
                if (initialValue) {
                    // Supprimer tous les liens existants dans le conteneur
                    const existingLinks = parentContainer.querySelectorAll('.input-group-append a');
                    existingLinks.forEach(link => link.parentElement.remove());

                    // Créer le lien
                    const link = document.createElement('a');
                    link.href = social.createLink(initialValue);
                    link.target = '_blank';
                    link.className = 'btn';
                    link.style.backgroundColor = social.color;
                    link.style.color = '#ffffff';
                    link.style.borderRadius = '5px';

                    const icon = document.createElement('i');
                    icon.className = social.icon;
                    icon.style.color = '#ffffff';

                    link.appendChild(icon);

                    // Créer un nouveau conteneur d'icône
                    const iconContainer = document.createElement('div');
                    iconContainer.className = 'input-group-append';
                    iconContainer.appendChild(link);

                    // Remplacer ou ajouter le conteneur
                    const existingAppend = parentContainer.querySelector('.input-group-append');
                    if (existingAppend) {
                        parentContainer.removeChild(existingAppend);
                    }
                    parentContainer.appendChild(iconContainer);
                }
            });
        }

        // Appeler la fonction pour initialiser la gestion des icônes
        manageSocialNetworkIcons();
    });



    // Fonction pour sauvegarder automatiquement les modifications en mode update uniquement
    function crmWaitForGooglePlaces(callback, attempt) {
        attempt = attempt || 0;
        if (typeof google !== 'undefined' && google.maps && google.maps.places) {
            callback();
            return;
        }
        if (attempt > 80) {
            return;
        }
        window.setTimeout(function() {
            crmWaitForGooglePlaces(callback, attempt + 1);
        }, 250);
    }

    function refreshNarPreview() {
        const nafInput = document.getElementById('siccode');
        const nameInput = document.querySelector('input[name="name"]');
        const industryInput = document.querySelector('input[name="industry"]');
        const metierInput = document.querySelector('input[name="metier"]');
        const overrideSelect = document.getElementById('nar_override_value');

        if (!nafInput) {
            return;
        }

        $.ajax({
            url: '<?= URLROOT ?>/public/json/crm/company.php?action=previewNarMapping',
            type: 'GET',
            dataType: 'json',
            data: {
                naf: nafInput.value || '',
                name: nameInput ? nameInput.value : '',
                industry: industryInput ? industryInput.value : '',
                metier: metierInput ? metierInput.value : '',
                override: overrideSelect ? overrideSelect.value : ''
            },
            success: function(response) {
                const payload = response && response.success ? response.data : null;
                if (!payload) {
                    return;
                }

                const codeNar = document.getElementById('code_nar_display');
                const libelleNar = document.getElementById('libelle_nar_display');
                const narMeta = document.getElementById('nar_meta_display');
                const narComment = document.getElementById('nar_commentaire_display');

                if (codeNar) codeNar.value = payload.code_nar || '';
                if (libelleNar) libelleNar.value = payload.libelle_nar || '';
                if (narMeta) narMeta.value = ((payload.nar_source_regle || '') + ' / ' + (payload
                    .nar_confiance || '')).replace(/^\s*\/\s*$/, '');
                if (narComment) narComment.value = payload.nar_commentaire_calcule || '';
            }
        });
    }

    function bindNarPreviewTriggers() {
        ['siccode', 'nar_override_value'].forEach(function(id) {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('change', refreshNarPreview);
                el.addEventListener('input', refreshNarPreview);
            }
        });

        ['name', 'industry', 'metier'].forEach(function(name) {
            const el = document.querySelector('[name="' + name + '"]');
            if (el) {
                el.addEventListener('change', refreshNarPreview);
                el.addEventListener('input', refreshNarPreview);
            }
        });

        refreshNarPreview();
    }

    document.addEventListener('DOMContentLoaded', function() {
        crmWaitForGooglePlaces(initialize);
        bindNarPreviewTriggers();

        // Vérification explicite de la présence ET de la valeur valide de l'idCompany (mode modification)
        const idCompanyInput = document.querySelector('input[name="idCompany"]');

        // Vérifier si l'input existe ET a une valeur valide
        const idCompanyValue = idCompanyInput ? idCompanyInput.value.trim() : '';
        const isUpdateMode = idCompanyValue != '' && idCompanyValue != '0' && !isNaN(idCompanyValue);

        // console.log("Mode détecté:", isUpdateMode ? "MODIFICATION" : "AJOUT");

        // // Log sécurisé de l'ID
        // if (idCompanyInput) {
        //     console.log("Valeur brute de l'ID:", idCompanyValue);
        // }

        if (isUpdateMode) {
            // Créer un conteneur pour l'indicateur de sauvegarde en bas à droite
            const saveContainer = document.createElement('div');
            saveContainer.id = 'save-status-container';
            saveContainer.style.position = 'fixed';
            saveContainer.style.bottom = '20px';
            saveContainer.style.left = '87%';
            saveContainer.style.transform = 'translateX(-50%)';
            saveContainer.style.zIndex = '9999';
            saveContainer.style.padding = '10px 20px';
            saveContainer.style.borderRadius = '5px';
            saveContainer.style.backgroundColor = '#28a745';
            saveContainer.style.color = 'white';
            saveContainer.style.fontWeight = 'bold';
            saveContainer.style.boxShadow = '0 2px 10px rgba(0,0,0,0.2)';
            saveContainer.style.display = 'none';
            document.body.appendChild(saveContainer);

            // Activer la sauvegarde automatique pour tous les champs du formulaire
            const form = document.getElementById('msform');
            console.log(form)
            const formInputs = document.querySelectorAll(
                '#msform input:not([type="hidden"]):not([type="submit"]), #msform select, #msform textarea');

            formInputs.forEach(input => {
                input.addEventListener('change', function() {
                    saveContainer.style.display = 'block';
                    saveContainer.style.backgroundColor = '#ffc107';
                    saveContainer.innerHTML =
                        '<i class="fas fa-spinner fa-spin"></i> Sauvegarde en cours...';

                    const formData = new FormData(form);
                    formData.append('autoSave', '1');

                    fetch(form.action, {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.text())
                        .then(data => {
                            saveContainer.style.backgroundColor = '#28a745';
                            saveContainer.innerHTML =
                                '<i class="fas fa-check"></i> Modifications sauvegardées';
                            setTimeout(() => {
                                saveContainer.style.display = 'none';
                            }, 2000);
                        })
                        .catch(error => {
                            console.error('Erreur:', error);
                            saveContainer.style.backgroundColor = '#dc3545';
                            saveContainer.innerHTML =
                                '<i class="fas fa-times"></i> Erreur de sauvegarde';
                            setTimeout(() => {
                                saveContainer.style.display = 'none';
                            }, 2000);
                        });
                });
            });
        } else {
            console.log("Sauvegarde automatique désactivée");
        }
    });
</script>