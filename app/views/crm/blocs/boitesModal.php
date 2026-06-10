<!-- modal note -->
<div class="modal fade" id="viewNote" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg bg-white">
        <div class="modal-content">
            <div class="modal-header bg-secondary text-white">
                <h2 class="text-center font-weight-bold">Note</h2>
            </div>
            <input type="text" id="idNote" readonly hidden class="form-control" value="">
            <input type="text" id="actionNote" readonly hidden class="form-control" value="">
            <div class="modal-body">
                <form class="form">
                    <div class="form-group">
                        <label for="">Date</label>
                        <input type="text" name="" id="dateNote" readonly class="form-control"
                            value="<?= date('d-m-Y H:i') ?>">
                    </div>
                    <div class="form-group">
                        <label for="">Auteur</label>
                        <input type="text" name="" id="auteurNote" readonly class="form-control"
                            value="<?= $_SESSION['connectedUser']->prenomContact . ' ' . $_SESSION['connectedUser']->nomContact ?>">
                    </div>
                    <div class="form-group">
                        <label for="">Note</label>
                        <textarea name="" id="noteText" cols="30" rows="10" readonly class="form-control"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer" id="actionForNote">
                <button onclick='' class='btn btn-danger' data-dismiss='modal'>Annuler</button>
                <button id="btnSaveNote" onclick="saveNote('note')" class='btn btn-success'>Enregistrer</button>
            </div>
        </div>
    </div>
</div>

<!-- modal question NOTE -->
<div class="modal fade" id="questionPublicationNote" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg bg-white">
        <div class="modal-content">
            <input hidden readonly id="publieNote" value="">
            <div class="modal-body text-center">
                <h3 id="msgPublicationNote" class="text-danger font-weight-bold">Voulez-vous Publier cette note ?
                </h3>
            </div>
            <div class="modal-footer">
                <div class="offset-8 col-md-1">
                    <button class="btn btn-danger" id="nonPublicationNote" data-dismiss="modal"
                        onclick='location.reload()'>Non</button>
                </div>
                <div class="offset-1 col-md-1">
                    <button class="btn btn-success" id="okPublicationNote" onclick="confirmPublierNote()">Oui</button>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- modal de confirmation -->
<div class="modal fade modal-center" id="successOperation" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg bg-white">
        <div class="modal-content">
            <div class="modal-body text-center">
                <h3 id="msgSuccess" class="" style="color:green">Email envoyé !!</h3>
                <button onclick="" id="buttonConf" class="btn btn-success" data-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>


<!-- Modal d'ajout de copropriétaire  -->
<div class="modal fade" id="addCoproprietaireModal" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg bg-white">
        <div class="modal-content">
            <div class="modal-header bg-secondary text-white">
                <h2 class="text-center font-weight-bold">Ajouter un copropriétaire</h2>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <form id="addCoproprietaireForm">
                    <input type="hidden" name="idImmeuble" value="<?= $immeuble->idImmeuble ?? '' ?>">

                    <div class="row">
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label for="civilite" class="form-label">Civilité *</label>
                                <select class="form-control" id="civilite" name="civilite" required>
                                    <option value="">Choisir</option>
                                    <option value="M.">M.</option>
                                    <option value="Mme">Mme</option>
                                    <option value="Mlle">Mlle</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="nom" class="form-label">Nom *</label>
                                <input type="text" class="form-control" id="nom" name="nom" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="prenom" class="form-label">Prénom *</label>
                                <input type="text" class="form-control" id="prenom" name="prenom" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="tel" class="form-label">Téléphone *</label>
                                <input type="tel" class="form-control" id="tel" name="tel" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label for="dateRappel" class="form-label">Date de rappel</label>
                                <input type="datetime-local" class="form-control" id="dateRappel" name="dateRappel"
                                    min="<?= date('Y-m-d\TH:i') ?>">
                                <small class="text-muted">Heure automatique +1h à l'enregistrement</small>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-success" id="btnSaveCoproprietaire" onclick="saveCoproprietaire()">
                    Enregistrer
                </button>
            </div>
        </div>
    </div>
</div>

<!-- modal ERROR -->
<div class="modal fade modal-center" id="errorOperation" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg bg-white">
        <div class="modal-content">
            <div class="modal-body text-center">
                <h3 id="msgError" class="" style="color:red">Email envoyé !!</h3>
                <button onclick="" class="btn btn-danger" data-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>



<!-- Modal pour sélectionner un immeuble -->
<div class="modal fade" id="selectImmeuble" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" method="POST" action="" id="formChoiceImmeuble">
            <input name="oldIdImmeuble" id="oldIdImmeuble"
                value="<?= isset($immeuble) && $immeuble ? $immeuble->idImmeuble : '' ?>" hidden>
            <input name="action" value="" id="actionImmeuble" hidden>
            <div class="modal-header bg-secondary text-white">
                <h2 class="text-center font-weight-bold">Choisissez un immeuble</h2>
                <button type="button" onclick="showModalAddImmeuble()" class="btn btn-info">Ajouter un immeuble</button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTableImmeuble" width="100%" cellspacing="0">
                        <thead class="bg-primary text-white">
                            <tr>
                                <th width="5%"></th>
                                <th width="5%">#</th>
                                <th width="20%">Adresse</th>
                                <th width="15%">Code Postal</th>
                                <th width="20%">Ville</th>
                                <th width="15%">Nombre de lots</th>
                                <th width="20%">Mandat</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-dismiss="modal">Annuler</button>
                <button type="button" onclick="selectImmeuble()" class="btn btn-success">Valider</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour ajouter un immeuble -->
<div class="modal fade" id="addImmeubleModal" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-secondary text-white">
                <h5 class="modal-title font-weight-bold">Ajouter un immeuble</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>

            <div class="modal-body">
                <form id="addImmeubleForm" autocomplete="on">
                    <div class="form-group">
                        <label for="adresse">Adresse *</label>
                        <input type="text" class="form-control" id="adresse" name="adresse"
                            placeholder="Ex : 20 Rue de la République" required />
                    </div>

                    <div class="form-group">
                        <label for="codePostal">Code postal *</label>
                        <input type="text" class="form-control" id="codePostal" name="codePostal" required />
                    </div>

                    <div class="form-group">
                        <label for="ville">Ville *</label>
                        <input type="text" class="form-control" id="ville" name="ville" required />
                    </div>

                    <div class="form-group">
                        <label for="nomImmeubleSyndic">Nom de l’immeuble</label>
                        <input type="text" class="form-control" id="nomImmeubleSyndic" name="nomImmeubleSyndic" />
                    </div>

                    <div class="form-group">
                        <label for="commentaire">Commentaire</label>
                        <textarea class="form-control" id="commentaire" name="commentaire" rows="2"></textarea>
                    </div>

                    <!-- Champs cachés pour stocker les coordonnées GPS -->
                    <input type="hidden" id="latitude" name="latitude" />
                    <input type="hidden" id="longitude" name="longitude" />
                </form>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-success" onclick="submitImmeuble()">Enregistrer</button>
            </div>
        </div>
    </div>
</div>






<!-- modal de chargement -->
<div class="modal fade" id="loadingModal" data-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg bg-white">
        <div class="modal-content">
            <div class="modal-body text-center">
                <div class="spinner-border text-danger" style="width: 5vw; height: 10vh;">
                </div>
                <br><br><br>
                <h3 id="msgLoading">Génération de délégation en cours...</h3>
            </div>
        </div>
    </div>
</div>


<!-- Modal pour ajouter un document -->
<div class="modal fade crm-lift-modal crm-modal-shell" id="addDocumentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Ajouter un Document</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <form id="uploadForm" enctype="multipart/form-data">
                    <input type="hidden" name="idCompany"
                        value="<?= isset($company) && $company ? $company->idCompany : "0" ?>">
                    <div class="mb-3">
                        <label for="documentFile" class="form-label">Choisir un fichier</label>
                        <input type="file" class="form-control" id="documentFile" name="file" required>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                        <button type="button" class="btn btn-red" onclick="uploadDocument()">
                            <i class="fas fa-save me-2"></i>Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour Qualifier -->
<div class="modal fade" id="qualificationModal" tabindex="-1" role="dialog" aria-labelledby="qualificationModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="qualificationModalLabel">Qualifier la Société</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="qualificationForm">
                    <div class="form-group">
                        <label for="qualificationLevel">Niveau de Qualification</label>
                        <select class="form-control" id="qualificationLevel" name="qualificationLevel">
                            <option value="">Sélectionner un niveau</option>
                            <option value="0">Non Qualifier</option>
                            <option value="1">Qualifier</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-primary" onclick="saveQualification()">Enregistrer</button>
            </div>
        </div>
    </div>
</div>


<!-- Modal -->
<div class="modal fade" id="statusModalContact" tabindex="-1" role="dialog" aria-labelledby="statusModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="statusModalLabel">Sélectionner les statuts</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <?php
                if (isset($statusesContact)) {
                    $currentStatuses = $contact ? explode(';', $contact->statut) : [];
                    foreach ($statusesContact as $statusCon) {
                        $isChecked = in_array(trim($statusCon->libelle), array_map('trim', $currentStatuses));
                ?>
                        <div class="form-check d-flex align-items-center">
                            <div class="mr-3">
                                <i class="fas fa-tag" style="color: #0A1F44 ;"></i>
                            </div>
                            <div class="flex-grow-1">
                                <input class="form-check-input status-check" type="checkbox" value="<?= $statusCon->libelle ?>"
                                    id="status_<?= $statusCon->id ?>" <?= $isChecked ? 'checked' : '' ?>>
                                <label class="form-check-label" for="status_<?= $statusCon->id ?>">
                                    <?= $statusCon->libelle ?>
                                </label>
                            </div>
                        </div>
                <?php }
                } ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                <button type="button" class="btn btn-primary" onclick="validateStatuses()">Valider</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour la sélection des statuts -->
<div class="modal fade" id="statusModal" tabindex="-1" role="dialog" aria-labelledby="statusModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="statusModalLabel">Sélectionner les statuts</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <?php
                // Vérification sécurisée des statuts
                if (isset($statuses)) {
                    $currentStatuses = isset($company) && $company && property_exists($company, 'category') && $company->category ?
                        explode(';', $company->category) :
                        [];

                    // Vérification de l'existence de $statuses
                    if (!isset($statuses) || !is_array($statuses)) {
                        $statuses = [];
                    }

                    foreach ($statuses as $status) {
                        // Vérification des propriétés de $status
                        $statusLibelle = property_exists($status, 'libelle') ? $status->libelle : '';
                        $statusId = property_exists($status, 'id') ? $status->id : '';

                        $isChecked = in_array(trim($statusLibelle), array_map('trim', $currentStatuses));
                ?>
                        <div class="form-check d-flex align-items-center">
                            <div class="mr-3">
                                <i class="fas fa-tag" style="color: #0A1F44 ;"></i>
                            </div>
                            <div class="flex-grow-1">
                                <input class="form-check-input status-check" type="checkbox" value="<?= $statusLibelle ?>"
                                    id="status_<?= $statusId ?>" <?= $isChecked ? 'checked' : '' ?>>
                                <label class="form-check-label" for="status_<?= $statusId ?>">
                                    <?= $statusLibelle ?>
                                </label>
                            </div>
                        </div>
                <?php }
                } ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                <button type="button" class="btn btn-primary" onclick="validateStatuses()">Valider</button>
            </div>
        </div>
    </div>
</div>


<!-- Modal pour la sélection des fédérations -->
<div class="modal fade" id="federationModal" tabindex="-1" role="dialog" aria-labelledby="federationModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="federationModalLabel">Sélectionner une fédération</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" id="dataTable13" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th width="5%">Sélection</th>
                                <th width="25%">Nom</th>
                                <th width="15%">SIRET</th>
                                <th width="25%">Adresse</th>
                                <th width="10%">Code Postal</th>
                                <th width="20%">Ville</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Vérifier si $companies est défini et est un tableau
                            $companiesFederation = isset($companiesFederation) && is_array($companiesFederation) ? $companiesFederation : [];

                            // Déterminer l'ID de fédération actuel (s'il existe)
                            $currentFederationId = isset($company) && $company && property_exists($company, 'idFederation') ? $company->idFederation : null;
                            foreach ($companiesFederation as $potentialFederation):
                                // Ne pas inclure la société actuelle dans la liste
                                if (isset($company) && $company && $potentialFederation->idCompany == $company->idCompany) {
                                    continue;
                                }

                                $federationName = property_exists($potentialFederation, 'name') ? $potentialFederation->name : '';
                                $federationId = property_exists($potentialFederation, 'idCompany') ? $potentialFederation->idCompany : '';
                                $federationSiret = property_exists($potentialFederation, 'numeroSiret') ? $potentialFederation->numeroSiret : '';
                                $federationAddress = property_exists($potentialFederation, 'businessLine1') ? $potentialFederation->businessLine1 : '';
                                $federationPostal = property_exists($potentialFederation, 'businessPostalCode') ? $potentialFederation->businessPostalCode : '';
                                $federationCity = property_exists($potentialFederation, 'businessCity') ? $potentialFederation->businessCity : '';

                                $isChecked = ($currentFederationId == $federationId);
                            ?>
                                <tr class="<?= $isChecked ? 'table-active' : '' ?>">
                                    <td class="text-center">
                                        <div class="form-check">
                                            <input class="form-check-input federation-radio" type="radio"
                                                name="federationRadio" value="<?= $federationId ?>"
                                                data-federation-name="<?= htmlspecialchars($federationName) ?>"
                                                data-federation-siret="<?= htmlspecialchars($federationSiret) ?>"
                                                data-federation-address="<?= htmlspecialchars($federationAddress) ?>"
                                                data-federation-postal="<?= htmlspecialchars($federationPostal) ?>"
                                                data-federation-city="<?= htmlspecialchars($federationCity) ?>"
                                                id="federation_<?= $federationId ?>" <?= $isChecked ? 'checked' : '' ?>>
                                        </div>
                                    </td>
                                    <td>
                                        <label class="mb-0" for="federation_<?= $federationId ?>">
                                            <i class="fas fa-building mr-2" style="color: #0066cc;"></i>
                                            <?= htmlspecialchars($federationName) ?>
                                        </label>
                                    </td>
                                    <td><?= htmlspecialchars($federationSiret) ?></td>
                                    <td><?= htmlspecialchars($federationAddress) ?></td>
                                    <td><?= htmlspecialchars($federationPostal) ?></td>
                                    <td><?= htmlspecialchars($federationCity) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                <button type="button" class="btn btn-primary" onclick="validateFederation()">Valider</button>
            </div>
        </div>
    </div>
</div>



<!-- Modal pour la sélection des métiers -->
<div class="modal fade" id="metierModal" tabindex="-1" role="dialog" aria-labelledby="metierModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="metierModalLabel">Sélectionner un métier</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" id="dataTable12" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th width="10%">Sélection</th>
                                <th width="90%">Métier</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Vérifier si $metiers est défini et est un tableau
                            $metiers = isset($metiers) && is_array($metiers) ? $metiers : [];

                            // Déterminer l'ID de métier actuel (s'il existe)
                            $currentMetierId = isset($company) && $company && property_exists($company, 'idMetier') ? $company->idMetier : null;

                            foreach ($metiers as $metier):
                                $metierId = property_exists($metier, 'idMetier') ? $metier->idMetier : '';
                                $metierLibelle = property_exists($metier, 'libelle') ? $metier->libelle : '';
                                // Remplacer les underscores par des espaces pour l'affichage
                                $metierDisplayName = str_replace('_', ' ', $metierLibelle);

                                $isChecked = ($currentMetierId == $metierId);
                            ?>
                                <tr class="<?= $isChecked ? 'table-active' : '' ?>">
                                    <td class="text-center">
                                        <div class="form-check">
                                            <input class="form-check-input metier-radio" type="radio" name="metierRadio"
                                                value="<?= $metierId ?>" data-metier="<?= $metierLibelle ?>"
                                                id="metier_<?= $metierId ?>" <?= $isChecked ? 'checked' : '' ?>>
                                        </div>
                                    </td>
                                    <td>
                                        <label class="mb-0" for="metier_<?= $metierId ?>">
                                            <i class="fas fa-briefcase mr-2" style="color: #0066cc;"></i>
                                            <?= htmlspecialchars($metierDisplayName) ?>
                                        </label>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-primary" onclick="validateMetier()">Valider</button>
            </div>
        </div>
    </div>
</div>


<!-- Modal pour sélectionner les campagnes -->
<div class="modal fade" id="campagneModal" tabindex="-1" role="dialog" aria-labelledby="campagneModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="campagneModalLabel">Sélectionner les campagnes</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- <div class="input-group mb-3">
                       <input type="text" class="form-control" id="searchCampagne" placeholder="Rechercher une campagne..." aria-label="Rechercher une campagne">
                       <div class="input-group-append">
                           <span class="input-group-text"><i class="fas fa-search"></i></span>
                       </div>
                   </div> -->
                <div class="campagne-list" style="max-height: 400px; overflow-y: auto;">
                    <?php if (isset($campagneVocalcom) && is_array($campagneVocalcom)): ?>
                        <?php
                        // Récupérer les IDs des campagnes déjà associées à cette société
                        $selectedCampagnes = [];
                        if (!empty($selectedCampagneIds)) {
                            $selectedCampagnes = explode(';', $selectedCampagneIds);
                        }
                        ?>
                        <?php foreach ($campagneVocalcom as $campagne): ?>
                            <?php $isChecked = in_array($campagne->idCampagneVocalcom, $selectedCampagnes) ? 'checked' : ''; ?>
                            <div class="form-check d-flex align-items-center campagne-item">
                                <div class="mr-3">
                                    <i class="fas fa-bullhorn" style="color: #0066cc;"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <input class="form-check-input campagne-check" type="checkbox"
                                        id="campagne_<?= $campagne->idCampagneVocalcom ?>"
                                        value="<?= $campagne->idCampagneVocalcom ?>"
                                        data-campagne-description="<?= htmlspecialchars($campagne->Description) ?>"
                                        <?= $isChecked ?>>
                                    <label class="form-check-label" for="campagne_<?= $campagne->idCampagneVocalcom ?>">
                                        <?= htmlspecialchars($campagne->Description) ?>
                                        <?php if (isset($campagne->Oid) && !empty($campagne->Oid)): ?>
                                            <small class="text-muted">(ID: <?= $campagne->Oid ?>)</small>
                                        <?php endif; ?>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-primary" onclick="validateCampagnes()">Valider</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour le statut dans le prévisualisation -->
<div class="modal fade" id="previewStatusModal" tabindex="-1" role="dialog" aria-labelledby="previewStatusModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="previewStatusModalLabel">Sélectionner les statuts</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- Contenu adapté du modal statusModal existant -->
                <?php
                // Vérification de l'existence de $statuses
                if (!isset($statuses) || !is_array($statuses)) {
                    $statuses = [];
                }
                if (isset($statuses)) {
                    foreach ($statuses as $stat) {
                        $statusLibelle =  $stat->libelle;
                        $statusId =   $stat->idStatusCompany;
                        $isChecked = in_array(trim($stat->libelle), array_map('trim', $currentStatuses));
                ?>
                        <div class="form-check d-flex align-items-center">
                            <div class="mr-3">
                                <i class="fas fa-tag" style="color: #0A1F44 ;"></i>
                            </div>
                            <div class="flex-grow-1">
                                <input class="form-check-input preview-status-check" type="checkbox"
                                    value="<?= $statusLibelle ?>" id="preview_status_<?= $statusId ?>">
                                <label class="form-check-label" for="preview_status_<?= $statusId ?>">
                                    <?= $statusLibelle ?>
                                </label>
                            </div>
                        </div>
                <?php }
                } ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                <button type="button" class="btn btn-primary" onclick="validatePreviewStatuses()">Valider</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour les campagnes dans le prévisualisation -->
<div class="modal fade" id="previewCampagneModal" tabindex="-1" role="dialog"
    aria-labelledby="previewCampagneModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="previewCampagneModalLabel">Sélectionner les campagnes</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="campagne-list" style="max-height: 400px; overflow-y: auto;">
                    <?php if (isset($campagneVocalcom) && is_array($campagneVocalcom)): ?>
                        <?php foreach ($campagneVocalcom as $campagne): ?>
                            <div class="form-check d-flex align-items-center campagne-item">
                                <div class="mr-3">
                                    <i class="fas fa-bullhorn" style="color: #0066cc;"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <input class="form-check-input preview-campagne-check" type="checkbox"
                                        id="preview_campagne_<?= $campagne->idCampagneVocalcom ?>"
                                        value="<?= $campagne->idCampagneVocalcom ?>"
                                        data-campagne-description="<?= htmlspecialchars($campagne->Description) ?>">
                                    <label class="form-check-label" for="preview_campagne_<?= $campagne->idCampagneVocalcom ?>">
                                        <?= htmlspecialchars($campagne->Description) ?>
                                        <?php if (isset($campagne->Oid) && !empty($campagne->Oid)): ?>
                                            <small class="text-muted">(ID: <?= $campagne->Oid ?>)</small>
                                        <?php endif; ?>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-primary" onclick="validatePreviewCampagnes()">Valider</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour afficher les résultats d'importation -->
<div class="modal fade" id="importResultModal" tabindex="-1" role="dialog" aria-labelledby="importResultModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="importResultModalLabel">Résultats de l'importation</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="importResultContent">
                <!-- Le contenu sera rempli dynamiquement -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                <button type="button" class="btn btn-primary" id="btnReloadAfterImport">Actualiser la page</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour la prévisualisation des emails -->
<div class="modal fade" id="previewEmailModal" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Prévisualisation de l'email</h5>
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
                    style='font-size:28px; color:red; border: none !important; padding: 0px;'></button>
            </div>
            <div class="modal-body">
                <!-- Le contenu sera injecté dynamiquement -->
            </div>
            <div class="modal-footer">
                <button type="button" onclick="sendNewMail()" class="btn btn-success">Envoyer</button>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour la sélection des contacts et sociétés -->
<div class="modal fade" id="contactSocieteModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Sélection de contacts/sociétés</h5>
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
                    style='font-size:28px; color:red; border: none !important; padding: 0px;'></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <a href="javascript:void(0)" style="background: #0A1F44 ; width: 100%;"
                            onclick="modalNewContact()" class="btn btn-primary">Créer un contact</a>
                    </div>
                    <div class="col-md-6">
                        <a href="javascript:void(0)" style="background: #0A1F44 ; width: 100%;"
                            onclick="modalNewCompany()" class="btn btn-primary">Créer une société</a>
                    </div>
                </div>

                <!-- Section des contacts -->
                <div class="card mb-3">
                    <div class="card-header bg-primary text-white" id="contactsHeader" style="cursor: pointer;">
                        <h5 class="mb-0 d-flex justify-content-between align-items-center">
                            Contacts
                            <i class="fas fa-chevron-down"></i>
                        </h5>
                    </div>
                    <div class="card-body" id="contactsContainer" style="display: none;">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" id="dataTable12" width="100%"
                                cellspacing="0">
                                <thead>
                                    <tr>
                                        <th>Sélectionner</th>
                                        <th>Nom</th>
                                        <th>Prénom</th>
                                        <th>Fonction</th>
                                        <th>Email</th>
                                    </tr>
                                </thead>
                                <tbody id="contactsList">
                                    <!-- La liste des contacts sera chargée ici -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Section des sociétés -->
                <div class="card">
                    <div class="card-header bg-primary text-white" id="societesHeader" style="cursor: pointer;">
                        <h5 class="mb-0 d-flex justify-content-between align-items-center">
                            Sociétés
                            <i class="fas fa-chevron-down"></i>
                        </h5>
                    </div>
                    <div class="card-body" id="societesContainer" style="display: none;">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" id="dataTable13" width="100%"
                                cellspacing="0">
                                <thead>
                                    <tr>
                                        <th>Sélectionner</th>
                                        <th>Nom</th>
                                        <th>Ville</th>
                                        <th>Téléphone</th>
                                        <th>Email</th>
                                    </tr>
                                </thead>
                                <tbody id="societesList">
                                    <!-- La liste des sociétés sera chargée ici -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="validerSelection()" class="btn btn-success">Valider</button>
                <button type="button" class="btn btn-danger" data-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>