<?php include_once APPROOT . '/views/crm/blocs/uniformCrmUi.php'; ?>
<div class="container-fluid">
    <form id="msform" method="POST" enctype="multipart/form-data" action="<?= linkTo('ContactGroup', 'saveContact') ?>">
        <!-- Champ caché pour l'ID de la société - Uniquement si vous êtes en mode édition ou si idCompany est explicitement fourni -->
        <?php if ((isset($contact) && $contact) || (isset($idCompany) && !empty($idCompany))): ?>
            <input type="hidden" name="idCompany" value="<?= isset($idCompany) && !empty($idCompany) ? $idCompany : '' ?>">
        <?php endif; ?>

        <!-- Champ caché pour l'ID de la société -->
        <?php if (isset($idCompany) && !empty($idCompany)): ?>
            <input type="hidden" name="idCompany" value="<?= $idCompany ?>">
        <?php endif; ?>

        <!-- Alerte si une société est associée -->
        <?php if (isset($company) && $company && isset($company->name)): ?>
            <div class="alert alert-info">
                Ce contact sera associé à la société: <strong><?= $company->name ?></strong>
            </div>
        <?php elseif (isset($idCompany) && !empty($idCompany)): ?>
            <div class="alert alert-info">
                Ce contact sera associé à la société sélectionnée.
            </div>
        <?php endif; ?>

        <?php if (isset($contact) && $contact && isset($contact->idContact)): ?>
            <input type="hidden" name="idContact" value="<?= $contact->idContact ?>">
        <?php endif; ?>

        <?php if (isset($contact) && $contact && isset($contact->idContact)): ?>
            <div class="alert alert-warning">
                Mode modification du contact <strong><?= $contact->nom  . ' ' . $contact->prenom ?></strong>
            </div>
        <?php endif; ?>

        <div class="row mt-4">
            <!-- Carte de visite -->
            <div class="col-md-4 text-left px-3">
                <fieldset class="crm-form-fieldset" style="height: 900px;">
                    <legend class="text-center legend font-weight-bold text-uppercase">
                        <i class="icofont-info-circle my-1"></i>1-CARTE DE VISITE
                    </legend>

                    <!-- BLOC INFORMATIONS PERSONNELLES -->
                    <div class="card mb-3">
                        <div class="card-header bg-secondary">
                            <h5 class="mb-0 text-white"> 1 .1 - Informations Personnelles</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <!-- Civilité -->
                                <div class="col-md-12 mb-3">
                                    <label class="font-weight-bold">Civilité</label>
                                    <select name="civilite" id="civilite" class="form-control">
                                        <option value="">-- Choisir --</option>
                                        <option value="M"
                                            <?= (isset($contact) && $contact && isset($contact->civilite) && $contact->civilite == 'M') ? 'selected' : '' ?>>
                                            Monsieur</option>
                                        <option value="Mme"
                                            <?= (isset($contact) && $contact && isset($contact->civilite) && $contact->civilite == 'Mme') ? 'selected' : '' ?>>
                                            Madame</option>
                                    </select>
                                </div>

                                <!-- Prénom et Nom sur la même ligne -->
                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Prénom <small class="text-danger">*</small></label>
                                    <input type="text" name="prenom" class="form-control" required
                                        value="<?= isset($contact) && $contact && isset($contact->prenom) ? $contact->prenom : '' ?>">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Nom <small class="text-danger">*</small></label>
                                    <input type="text" name="nom" class="form-control" required
                                        value="<?= isset($contact) && $contact && isset($contact->nom) ? $contact->nom : '' ?>">
                                </div>

                                <!-- Date Naissance -->
                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Date de naissance</label>
                                    <input type="date" name="dateNaissance" class="form-control"
                                        value="<?= isset($contact) && $contact && isset($contact->dateNaissance) ? date('Y-m-d', strtotime($contact->dateNaissance)) : '' ?>">
                                </div>

                                <!-- Email Personnel -->
                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Email Personnel</label>
                                    <input type="email" name="email" class="form-control"
                                        value="<?= isset($contact) && $contact && isset($contact->email) ? $contact->email : '' ?>">
                                </div>

                                <!-- Téléphone personnel -->
                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Téléphone Personnel</label>
                                    <input type="tel" name="tel1" class="form-control"
                                        value="<?= isset($contact) && $contact && isset($contact->tel) ? $contact->tel : '' ?>">
                                </div>

                                <!-- Téléphone fixe -->
                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Téléphone fixe</label>
                                    <input type="tel" name="telFixe" class="form-control"
                                        value="<?= isset($contact) && $contact && isset($contact->telFixe) ? $contact->telFixe : '' ?>">
                                </div>

                                <!-- Statut -->
                                <div class="col-md-12 mb-3">
                                    <label class="font-weight-bold">Statut</label>
                                    <div class="input-group">
                                        <input type="text" id="statusInput" name="statut" class="form-control" readonly
                                            value="<?= isset($contact) && $contact ? $contact->statut : '' ?>">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-red" data-toggle="modal"
                                                data-target="#statusModalContact">
                                                Charger
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- BLOC INFORMATIONS PROFESSIONNELLES -->
                    <div class="card">
                        <div class="card-header bg-secondary">
                            <h5 class="mb-0 text-white">1 .2 - Informations Professionnelles</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <!-- Fonction -->
                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Fonction</label>
                                    <input type="text" name="jobtitle" class="form-control"
                                        value="<?= isset($contact) && $contact && isset($contact->jobtitle) ? $contact->jobtitle : '' ?>">
                                </div>

                                <!-- Département -->
                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Département</label>
                                    <input type="text" name="departementFonction" class="form-control"
                                        value="<?= isset($contact) && $contact && isset($contact->departementFonction) ? $contact->departementFonction : '' ?>">
                                </div>

                                <!-- Téléphone professionnel -->
                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Ligne Pro</label>
                                    <input type="tel" name="tel2" class="form-control"
                                        value="<?= isset($contact) && $contact && isset($contact->telPro) ? $contact->telPro : '' ?>">
                                </div>
                                <!-- Téléphone Fixe -->
                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Ligne Fixe</label>
                                    <input type="tel" name="telFixePro" class="form-control"
                                        value="<?= isset($contact) && $contact && isset($contact->telFixePro) ? $contact->telFixePro : '' ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                </fieldset>
            </div>

            <!-- Adresse -->
            <div class="col-md-4 text-left px-3">
                <fieldset class="crm-form-fieldset" style="height: 900px;">
                    <legend class="text-center legend font-weight-bold text-uppercase">
                        <i class="icofont-location-pin"></i>2-ADRESSE
                    </legend>

                    <!-- BLOC ADRESSE PERSONNELLE -->
                    <div class="card mb-3">
                        <div class="card-header bg-secondary">
                            <h5 class="mb-0 text-white">2 .1 - Adresse Personnelle</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <!-- Adresse -->
                                <div class="col-md-12 mb-3">
                                    <label class="font-weight-bold">Adresse</label>
                                    <input type="text" name="adresse1" class="form-control" id="adresse1C"
                                        value="<?= isset($contact) && $contact && isset($contact->adresse) ? $contact->adresse : '' ?>">
                                </div>

                                <!-- Code Postal -->
                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Code Postal</label>
                                    <input type="text" readonly name="codePostal" id="codePostal" class="form-control"
                                        value="<?= isset($contact) && $contact && isset($contact->codePostal) ? $contact->codePostal : '' ?>">
                                </div>

                                <!-- Ville -->
                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Ville</label>
                                    <input type="text" readonly name="ville" class="form-control" id="villeC"
                                        value="<?= isset($contact) && $contact && isset($contact->ville) ? $contact->ville : '' ?>">
                                </div>

                                <!-- Département -->
                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Département</label>
                                    <input type="text" readonly name="departement" class="form-control"
                                        id="departementC"
                                        value="<?= isset($contact) && $contact && isset($contact->departement) ? $contact->departement : '' ?>">
                                </div>

                                <!-- Région -->
                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Région</label>
                                    <input type="text" readonly name="region" class="form-control" id="regionC"
                                        value="<?= isset($contact) && $contact && isset($contact->businessState) ? $contact->businessState : '' ?>">
                                </div>
                            </div>
                            <?php
                            $crmBlockId = 'contactAddressToolsPerso_' . ((isset($contact) && $contact && isset($contact->idContact)) ? $contact->idContact : 'new');
                            $crmAddressFieldId = 'adresse1C';
                            $crmPostalFieldId = 'codePostal';
                            $crmCityFieldId = 'villeC';
                            $crmContextType = 'contact';
                            $crmContextId = isset($contact) && $contact && isset($contact->idContact) ? $contact->idContact : '';
                            $crmLinkLiaison = 'adresse';
                            $crmButtonLabel = 'Lier à un immeuble';
                            include APPROOT . '/views/crm/blocs/addressImmeubleTools.php';
                            ?>
                        </div>
                    </div>

                    <!-- BLOC ADRESSE PROFESSIONNELLE -->
                    <div class="card">
                        <div class="card-header bg-secondary">
                            <h5 class="mb-0 text-white"> 2 .2 - Adresse Professionnelle</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <!-- Adresse Professionnelle -->
                                <div class="col-md-12 mb-3">
                                    <label class="font-weight-bold">Adresse</label>
                                    <input type="text" name="adresse2" class="form-control" id="adresseProC"
                                        value="<?= isset($contact) && $contact && isset($contact->adressePro) ? $contact->adressePro : '' ?>">
                                </div>
                                <!-- Code Postal Pro -->
                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Code Postal</label>
                                    <input type="text" readonly name="codePostalPro" id="codePostalPro"
                                        class="form-control"
                                        value="<?= isset($contact) && $contact && isset($contact->codePostalPro) ? $contact->codePostalPro : '' ?>">
                                </div>

                                <!-- Ville Pro -->
                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Ville</label>
                                    <input type="text" readonly name="villePro" class="form-control" id="villeProC"
                                        value="<?= isset($contact) && $contact && isset($contact->villePro) ? $contact->villePro : '' ?>">
                                </div>

                                <!-- Département Pro -->
                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Département</label>
                                    <input type="text" readonly name="departementPro" class="form-control"
                                        id="departementProC"
                                        value="<?= isset($contact) && $contact && isset($contact->departementPro) ? $contact->departementPro : '' ?>">
                                </div>

                                <!-- Région Pro -->
                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Région</label>
                                    <input type="text" readonly name="regionPro" class="form-control" id="regionProC"
                                        value="<?= isset($contact) && $contact && isset($contact->regionPro) ? $contact->regionPro : '' ?>">
                                </div>
                            </div>
                            <?php
                            $crmBlockId = 'contactAddressToolsPro_' . ((isset($contact) && $contact && isset($contact->idContact)) ? $contact->idContact : 'new');
                            $crmAddressFieldId = 'adresseProC';
                            $crmPostalFieldId = 'codePostalPro';
                            $crmCityFieldId = 'villeProC';
                            $crmContextType = 'contact';
                            $crmContextId = isset($contact) && $contact && isset($contact->idContact) ? $contact->idContact : '';
                            $crmLinkLiaison = 'adresse_pro';
                            $crmButtonLabel = 'Lier à un immeuble';
                            include APPROOT . '/views/crm/blocs/addressImmeubleTools.php';
                            ?>
                        </div>
                    </div>
                </fieldset>
            </div>

            <!-- Réseaux Sociaux -->
            <div class="col-md-4 text-left px-3">
                <fieldset class="crm-form-fieldset" style="height: 900px;">
                    <legend class="text-center legend font-weight-bold text-uppercase mb-4">
                        3-RÉSEAUX SOCIAUX
                    </legend>
                    <div class="col-md-12 px-0 mt-0">
                        <div class="row text-left mt-0">

                            <!-- WhatsApp -->
                            <div class="col-md-12 mb-4">
                                <label class="font-weight-bold">WhatsApp</label>
                                <div class="input-group">
                                    <?php if ($contact && $contact->whatsapp): ?>
                                        <div class="input-group-append">
                                            <a href="https://api.whatsapp.com/send?phone=<?= str_replace(' ', '', $contact->whatsapp) ?>"
                                                target="_blank" class="btn"
                                                style="background-color: #25D366; color: #ffffff; border-radius: 5px;">
                                                <i class="fab fa-whatsapp" style="color: #ffffff;"></i>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <input type="text" name="whatsapp" class="form-control"
                                        value="<?= $contact ? $contact->whatsapp : '' ?>"
                                        placeholder="Entrez votre numéro WhatsApp">
                                </div>
                            </div>

                            <!-- Skype -->
                            <div class="col-md-12 mb-4">
                                <label class="font-weight-bold">Skype</label>
                                <div class="input-group">
                                    <?php if ($contact && $contact->skype): ?>
                                        <div class="input-group-append">
                                            <a href="skype:<?= $contact->skype ?>?chat" class="btn"
                                                style="background-color: #00AFF0; color: #ffffff; border-radius: 5px;">
                                                <i class="fab fa-skype" style="color: #ffffff;"></i>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <input type="text" name="skype" class="form-control"
                                        value="<?= $contact ? $contact->skype : '' ?>"
                                        placeholder="Entrez votre identifiant Skype">
                                </div>
                            </div>

                            <!-- LinkedIn -->
                            <div class="col-md-12 mb-4">
                                <label class="font-weight-bold">LinkedIn</label>
                                <div class="input-group">
                                    <?php if ($contact && $contact->linkedin): ?>
                                        <div class="input-group-append">
                                            <a href="<?= $contact->linkedin ?>" target="_blank" class="btn"
                                                style="background-color: #0077B5; color: #ffffff; border-radius: 5px;">
                                                <i class="fab fa-linkedin-in" style="color: #ffffff;"></i>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <input type="url" name="linkedin" class="form-control"
                                        value="<?= $contact ? $contact->linkedin : '' ?>"
                                        placeholder="https://www.linkedin.com/in/nom-utilisateur">
                                </div>
                            </div>

                            <!-- Facebook -->
                            <div class="col-md-12 mb-4">
                                <label class="font-weight-bold">Facebook</label>
                                <div class="input-group">
                                    <?php if ($contact && $contact->facebook): ?>
                                        <div class="input-group-append">
                                            <a href="<?= $contact->facebook ?>" target="_blank" class="btn"
                                                style="background-color: #3b5998; color: #ffffff; border-radius: 5px;">
                                                <i class="fab fa-facebook-f" style="color: #ffffff;"></i>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <input type="url" name="facebook" class="form-control"
                                        value="<?= $contact ? $contact->facebook : '' ?>"
                                        placeholder="https://www.facebook.com/nom-utilisateur">
                                </div>
                            </div>

                            <!-- Instagram -->
                            <div class="col-md-12 mb-4">
                                <label class="font-weight-bold">Instagram</label>
                                <div class="input-group">
                                    <?php if ($contact && $contact->instagram): ?>
                                        <div class="input-group-append">
                                            <a href="<?= $contact->instagram ?>" target="_blank" class="btn"
                                                style="background-color: #E1306C; color: #ffffff; border-radius: 5px;">
                                                <i class="fab fa-instagram" style="color: #ffffff;"></i>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <input type="url" name="instagram" class="form-control"
                                        value="<?= $contact ? $contact->instagram : '' ?>"
                                        placeholder="https://www.instagram.com/nom-utilisateur">
                                </div>
                            </div>

                        </div>
                    </div>
                </fieldset>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-12 text-left px-3">
                <fieldset class="crm-form-fieldset" style="min-height: 220px; overflow-y: auto;">
                    <legend class="text-center legend font-weight-bold text-uppercase">
                        <i class="icofont-gear"></i>4- CRM
                    </legend>
                    <div class="row text-left mt-0">
                        <div class="col-md-3 mb-3">
                            <label class="font-weight-bold">Visibilité</label>
                            <select class="form-control" name="isPrivate" id="isPrivate">
                                <option value="0" <?= !isset($contact) || !$contact || !isset($contact->isPrivate) || (string)$contact->isPrivate === '0' ? 'selected' : '' ?>>Public</option>
                                <option value="1" <?= isset($contact) && $contact && isset($contact->isPrivate) && (string)$contact->isPrivate === '1' ? 'selected' : '' ?>>Privé</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="font-weight-bold">Inactivité de traitement</label>
                            <select class="form-control" name="inactif_traitement" id="inactif_traitement_contact">
                                <option value="0" <?= !isset($contact) || !$contact || !isset($contact->inactif_traitement) || (string)$contact->inactif_traitement === '0' ? 'selected' : '' ?>>Actif</option>
                                <option value="1" <?= isset($contact) && $contact && isset($contact->inactif_traitement) && (string)$contact->inactif_traitement === '1' ? 'selected' : '' ?>>Inactif</option>
                            </select>
                            <small class="text-muted">Un contact inactif de traitement reste visible mais ne peut plus être inclus dans les sélections de masse.</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold">Commentaire global</label>
                            <textarea name="commentaire" class="form-control" rows="5" placeholder="Commentaire global CRM, contexte, vigilance, informations utiles..."><?= isset($contact) && $contact && isset($contact->commentaire) ? htmlspecialchars((string)$contact->commentaire, ENT_QUOTES, 'UTF-8') : '' ?></textarea>
                        </div>
                    </div>
                </fieldset>
            </div>
        </div>

        <!-- Boutons -->
        <div class="row mt-4 mb-3 crm-form-submit-row">
            <div class="col text-center">
                <button type="submit" class="btn btn-md text-white crm-btn-icon" style="background-color: darkgreen;">
                    <!-- <?= isset($contact) && $contact ? 'Modifier' : 'Enregistrer' ?> -->
                    Enregistrer
                </button>
            </div>
        </div>
    </form>
</div>


<style>
    #statusModalContact.show {
        background-color: rgba(0, 0, 0, 0.5);
    }
</style>

<script>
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

    document.addEventListener('DOMContentLoaded', function() {
        crmWaitForGooglePlaces(initializeAddressAutocomplete);
    });

    function validateStatuses() {
        // Récupérer tous les statuts cochés
        var selectedStatuses = [];
        document.querySelectorAll('.status-check:checked').forEach(function(checkbox) {
            selectedStatuses.push(checkbox.value);
        });

        // Récupérer le statut actuel (s'il existe)
        var currentStatus = document.getElementById('statusInput').value;
        var currentStatuses = currentStatus ? currentStatus.split('; ') : [];

        // Fusionner les statuts existants avec les nouveaux
        var combinedStatuses = [...new Set([...currentStatuses, ...selectedStatuses])];

        // Mettre à jour le champ de statut
        document.getElementById('statusInput').value = combinedStatuses.join('; ');

        // Fermer le modal
        $('#statusModalContact').modal('hide');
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

    // Fonction pour pré-cocher les statuts existants au chargement du modal
    $(document).ready(function() {
        $('#statusModalContact').on('show.bs.modal', function() {
            var currentStatus = document.getElementById('statusInput').value;
            var currentStatuses = currentStatus ? currentStatus.split('; ') : [];

            // Décocher tous les statuts
            document.querySelectorAll('.status-check').forEach(function(checkbox) {
                checkbox.checked = currentStatuses.includes(checkbox.value);
            });
        });

        // Fonction de recherche pour le modal métier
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

    // Fonction pour initialiser l'autocomplétion des adresses
    function initializeAddressAutocomplete() {
        // Initialiser l'autocomplete pour l'adresse personnelle
        var inputPersonnel = document.getElementById('adresse1C');
        if (inputPersonnel && inputPersonnel.dataset.crmAutocompleteBound !== '1') {
            inputPersonnel.dataset.crmAutocompleteBound = '1';
            var autocompletePersonnel = new google.maps.places.Autocomplete(inputPersonnel, {
                componentRestrictions: {
                    country: ["fr"]
                },
                fields: ["address_components", "geometry"],
                types: ["address"],
            });
            autocompletePersonnel.addListener("place_changed", function() {
                fillInAddressPersonnel(autocompletePersonnel);
            });
        }

        // Initialiser l'autocomplete pour l'adresse professionnelle
        var inputProfessionnel = document.getElementById('adresseProC');
        if (inputProfessionnel && inputProfessionnel.dataset.crmAutocompleteBound !== '1') {
            inputProfessionnel.dataset.crmAutocompleteBound = '1';
            var autocompleteProfessionnel = new google.maps.places.Autocomplete(inputProfessionnel, {
                componentRestrictions: {
                    country: ["fr"]
                },
                fields: ["address_components", "geometry"],
                types: ["address"],
            });
            autocompleteProfessionnel.addListener("place_changed", function() {
                fillInAddressProfessionnel(autocompleteProfessionnel);
            });
        }
    }

    // Fonction pour remplir les champs d'adresse personnelle
    function fillInAddressPersonnel(autocomplete) {
        const place = autocomplete.getPlace();
        let address1 = "";
        let postcode = "";
        let city = "";
        let department = "";
        let region = "";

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
                    postcode = component.long_name;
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
                    region = component.long_name;
                    break;
                }
            }
        }

        // Mettre à jour tous les champs d'adresse personnelle
        document.getElementById('adresse1C').value = address1;
        document.getElementById('codePostal').value = postcode;
        document.getElementById('villeC').value = city;
        document.getElementById('departementC').value = department;
        document.getElementById('regionC').value = region;
    }

    // Fonction pour remplir les champs d'adresse professionnelle
    function fillInAddressProfessionnel(autocomplete) {
        const place = autocomplete.getPlace();
        let address1 = "";
        let postcode = "";
        let city = "";
        let department = "";
        let region = "";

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
                    postcode = component.long_name;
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
                    region = component.long_name;
                    break;
                }
            }
        }

        // Mettre à jour tous les champs d'adresse professionnelle
        document.getElementById('adresseProC').value = address1;
        document.getElementById('codePostalPro').value = postcode;
        document.getElementById('villeProC').value = city;
        document.getElementById('departementProC').value = department;
        document.getElementById('regionProC').value = region;
    }
</script>