<div class="container-fluid">
    <form id="msform" method="POST" enctype="multipart/form-data" action="<?= linkTo("CompanyGroup", "saveSociete") ?>">
        <?php if ($company): ?>
            <input type="hidden" name="idCompany" value="<?= $company->idCompany ?>">
        <?php endif; ?>

        <?php
        // Récupérer l'idContact passé en paramètre
        $idContact = isset($data['idContact']) ? $data['idContact'] : null;

        // Si un idContact est présent, chercher les informations du contact
        if ($idContact) {
            $contactModel = new ContactGroup();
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

        <!-- Barre de progression -->
        <div class="progressbar-wrapper">
            <ul id="progressbar">
                <li class="active" id="step1"><strong>Carte de visite</strong></li>
                <li id="step2"><strong>Adresse</strong></li>
                <li id="step3"><strong>Infos juridiques</strong></li>
                <li id="step4"><strong>Activité</strong></li>
                <li id="step5"><strong>Réseaux sociaux</strong></li>
                <li id="step6"><strong>Fédération</strong></li>
            </ul>
        </div>

        <!-- Étape 1: Carte de visite -->
        <fieldset class="step-form active-step">
            <div class="step-header">
                <h2 class="fs-title"><i class="icofont-info-circle my-1"></i> CARTE DE VISITE</h2>
            </div>
            <div class="form-card">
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
                                    <a target="_blank" href="https://api.whatsapp.com/send?phone=33<?= str_replace(' ', '', $company->businessPhone) ?>" style="color: #ffffff;">
                                        <i class="fab fa-whatsapp"></i>
                                    </a>
                                </button>
                                <button type="button" class="btn btn-info" title="Appeler" onclick="callContact('<?= $company->businessPhone ?>')">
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
                            value="<?= $company ? $company->email : '' ?>"
                            placeholder="Entrez l'adresse email">
                        <?php if ($company && $company->email): ?>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-success" title="Envoyer un email">
                                    <a href="mailto:<?= $company->email ?>" style="color: #ffffff;">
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
                                    <a href="mailto:<?= $company->email2 ?>" style="color: #ffffff;">
                                        <i class="fas fa-envelope"></i>
                                    </a>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Site Web -->
                <div class="form-group">
                    <label class="font-weight-bold">Site Web</label>
                    <input type="url" name="webaddress" class="form-control"
                        value="<?= $company ? $company->webaddress : '' ?>">
                </div>

                <!-- Status -->
                <div class="form-group">
                    <label class="font-weight-bold">Statut</label>
                    <div class="input-group">
                        <input type="text" id="statusInput" name="status" class="form-control" readonly
                            value="<?= $company ? $company->category : '' ?>">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-red" data-toggle="modal" data-target="#statusModal">
                                Charger
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="step-actions">
                <button type="button" class="btn btn-next">Suivant</button>
            </div>
        </fieldset>

        <!-- Étape 2: Adresse -->
        <fieldset class="step-form">
            <div class="step-header">
                <h2 class="fs-title"><i class="icofont-info-circle"></i> ADRESSE</h2>
            </div>
            <div class="form-card">
                <!-- Adresse -->
                <div class="form-group">
                    <label class="font-weight-bold">Adresse</label>
                    <input type="text" name="businessLine1" id="businessLine1" class="form-control"
                        value="<?= $company ? $company->businessLine1 : '' ?>">
                </div>

                <!-- Code Postal -->
                <div class="form-group">
                    <label class="font-weight-bold">Code Postal</label>
                    <input type="text" name="businessPostalCode" id="businessPostalCode" class="form-control" readonly
                        value="<?= $company ? $company->businessPostalCode : '' ?>">
                </div>

                <!-- Ville -->
                <div class="form-group">
                    <label class="font-weight-bold">Ville</label>
                    <input type="text" readonly name="businessCity" class="form-control"
                        value="<?= $company ? $company->businessCity : '' ?>">
                </div>

                <!-- Département -->
                <div class="form-group">
                    <label class="font-weight-bold">Département</label>
                    <input type="text" readonly name="businessState" class="form-control"
                        value="<?= $company ? $company->businessState : '' ?>">
                </div>

                <!-- Région -->
                <div class="form-group">
                    <label class="font-weight-bold">Région</label>
                    <input type="text" readonly name="region" class="form-control"
                        value="<?= $company ? $company->businessState : '' ?>">
                </div>

                <!-- businessCountryName -->
                <div class="form-group">
                    <label class="font-weight-bold">Pays</label>
                    <input type="text" readonly name="businessCountryName" class="form-control"
                        value="<?= $company ? $company->businessCountryName : '' ?>">
                </div>
            </div>
            <div class="step-actions">
                <button type="button" class="btn btn-prev">Précédent</button>
                <button type="button" class="btn btn-next">Suivant</button>
            </div>
        </fieldset>

        <!-- Étape 3: Infos juridiques -->
        <fieldset class="step-form">
            <div class="step-header">
                <h2 class="fs-title"><i class="icofont-info-circle"></i> INFOS JURIDIQUES</h2>
            </div>
            <div class="form-card">
                <!-- Numéro RCS -->
                <div class="form-group">
                    <label class="font-weight-bold">Numéro RCS</label>
                    <input type="text" name="numeroRCS" class="form-control"
                        value="<?= $company ? $company->numeroRCS : '' ?>">
                </div>

                <!-- Numéro SIRET -->
                <div class="form-group">
                    <label class="font-weight-bold">Numéro SIRET</label>
                    <input type="text" name="numeroSiret" class="form-control"
                        value="<?= $company ? $company->numeroSiret : '' ?>">
                </div>

                <!-- Ville RCS -->
                <div class="form-group">
                    <label class="font-weight-bold">Ville RCS</label>
                    <input type="text" name="villeRCS" class="form-control"
                        value="<?= $company ? $company->villeRCS : '' ?>">
                </div>

                <!-- Effectif -->
                <div class="form-group">
                    <label class="font-weight-bold">Effectif</label>
                    <input type="number" name="numEmployees" class="form-control"
                        value="<?= $company ? $company->numEmployees : '' ?>">
                </div>

                <!-- Capital -->
                <div class="form-group">
                    <label class="font-weight-bold">Capital</label>
                    <input type="text" name="revenue" class="form-control"
                        value="<?= $company ? $company->revenue : '' ?>">
                </div>

                <!-- Année de création -->
                <div class="form-group">
                    <label class="font-weight-bold">Année de création</label>
                    <input type="date" name="dateCreationJuridique" class="form-control"
                        value="<?= $company ? $company->dateCreationJuridique : '' ?>">
                </div>

                <!-- Chiffre d'affaire -->
                <div class="form-group">
                    <label class="font-weight-bold">Chiffre d'affaire</label>
                    <div class="row">
                        <div class="col-md-4">
                            <label>Année</label>
                            <select name="anneeAffaire" class="form-control">
                                <option value="">Sélectionner une année</option>
                                <?php for ($year = date('Y'); $year >= 1900; $year--): ?>
                                    <option value="<?= $year ?>" <?= $company && $company->anneeAffaire == $year ? 'selected' : '' ?>>
                                        <?= $year ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label>Montant</label>
                            <input type="text" name="chiffreAffaire" class="form-control" placeholder="Montant"
                                value="<?= $company ? $company->chiffreAffaire : '' ?>">
                        </div>
                    </div>
                </div>
            </div>
            <div class="step-actions">
                <button type="button" class="btn btn-prev">Précédent</button>
                <button type="button" class="btn btn-next">Suivant</button>
            </div>
        </fieldset>

        <!-- Étape 4: Activité -->
        <fieldset class="step-form">
            <div class="step-header">
                <h2 class="fs-title"><i class="icofont-connection"></i> ACTIVITÉ</h2>
            </div>
            <div class="form-card">
                <!-- Code NAF -->
                <div class="form-group">
                    <label class="font-weight-bold">Code NAF</label>
                    <input type="text" name="siccode" class="form-control"
                        value="<?= $company ? $company->siccode : '' ?>">
                </div>

                <!-- Activité principale -->
                <div class="form-group">
                    <label class="font-weight-bold">Activité principale</label>
                    <input type="text" name="industry" class="form-control"
                        value="<?= $company ? $company->industry : '' ?>">
                </div>

                <!-- Métier -->
                <div class="form-group">
                    <label class="font-weight-bold">Métier</label>
                    <div class="input-group">
                        <input type="text" name="metier" class="form-control"
                            value="<?= $company ? $company->metier : '' ?>">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-red" data-toggle="modal" data-target="#metierModal">
                                Charger
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Franchise -->
                <div class="form-group">
                    <label class="font-weight-bold">EST-CE QUE LA SOCIÉTÉ EST FRANCHISÉE ?</label>
                    <div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="franchise" id="franchiseOUI" value="OUI" <?= $company && $company->franchise == 'OUI' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="franchiseOUI">OUI</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="franchise" id="franchiseNON" value="NON" <?= $company && $company->franchise == 'NON' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="franchiseNON">NON</label>
                        </div>
                    </div>
                </div>

                <!-- Intégré -->
                <div class="form-group">
                    <label class="font-weight-bold">EST-CE QUE LA SOCIÉTÉ EST INTÉGRÉE ?</label>
                    <div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="integre" id="integreOUI" value="OUI" <?= $company && $company->integre == 'OUI' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="integreOUI">OUI</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="integre" id="integreNON" value="NON" <?= $company && $company->integre == 'NON' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="integreNON">NON</label>
                        </div>
                    </div>
                </div>

                <!-- CategorieDO -->
                <div class="form-group">
                    <label class="font-weight-bold">CatégorieDO</label>
                    <input type="text" name="categorieDO" class="form-control"
                        value="<?= $company ? $company->categorieDO : '' ?>">
                </div>

                <!-- Commentaire -->
                <div class="form-group">
                    <label class="font-weight-bold">Commentaire</label>
                    <input type="text" name="commentaire" class="form-control"
                        value="<?= $company ? $company->commentaire : '' ?>">
                </div>

                <!-- SousCategorieDO -->
                <div class="form-group">
                    <label class="font-weight-bold">Sous-CatégorieDO</label>
                    <input type="text" name="sousCategorieDO" class="form-control"
                        value="<?= $company ? $company->sousCategorieDO : '' ?>">
                </div>

                <!-- Description -->
                <div class="form-group">
                    <label class="font-weight-bold">Description</label>
                    <input type="text" name="description" class="form-control"
                        value="<?= $company ? $company->description : '' ?>">
                </div>

                <!-- KBS -->
                <div class="form-group">
                    <label class="font-weight-bold">KBS</label>
                    <input type="text" name="kbs" class="form-control"
                        value="<?= $company ? $company->kbs : '' ?>">
                </div>
            </div>
            <div class="step-actions">
                <button type="button" class="btn btn-prev">Précédent</button>
                <button type="button" class="btn btn-next">Suivant</button>
            </div>
        </fieldset>

        <!-- Étape 5: Réseaux sociaux -->
        <fieldset class="step-form">
            <div class="step-header">
                <h2 class="fs-title">RÉSEAUX SOCIAUX</h2>
            </div>
            <div class="form-card">
                <!-- WhatsApp -->
                <div class="form-group">
                    <label class="font-weight-bold">WhatsApp</label>
                    <div class="input-group">
                        <?php if ($company && $company->whatsapp): ?>
                            <div class="input-group-append">
                                <a href="https://api.whatsapp.com/send?phone=<?= str_replace(' ', '', $company->whatsapp) ?>" target="_blank" class="btn" style="background-color: #25D366; color: #ffffff; border-radius: 5px;">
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
                <div class="form-group">
                    <label class="font-weight-bold">Skype</label>
                    <div class="input-group">
                        <?php if ($company && $company->skype): ?>
                            <div class="input-group-append">
                                <a href="skype:<?= $company->skype ?>?chat" class="btn" style="background-color: #00AFF0; color: #ffffff; border-radius: 5px;">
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
                <div class="form-group">
                    <label class="font-weight-bold">LinkedIn</label>
                    <div class="input-group">
                        <?php if ($company && $company->linkedin): ?>
                            <div class="input-group-append">
                                <a href="<?= $company->linkedin ?>" target="_blank" class="btn" style="background-color: #0077B5; color: #ffffff; border-radius: 5px;">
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
                <div class="form-group">
                    <label class="font-weight-bold">Facebook</label>
                    <div class="input-group">
                        <?php if ($company && $company->facebook): ?>
                            <div class="input-group-append">
                                <a href="<?= $company->facebook ?>" target="_blank" class="btn" style="background-color: #3b5998; color: #ffffff; border-radius: 5px;">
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
                <div class="form-group">
                    <label class="font-weight-bold">Instagram</label>
                    <div class="input-group">
                        <?php if ($company && $company->instagram): ?>
                            <div class="input-group-append">
                                <a href="<?= $company->instagram ?>" target="_blank" class="btn" style="background-color: #E1306C; color: #ffffff; border-radius: 5px;">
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
            <div class="step-actions">
                <button type="button" class="btn btn-prev">Précédent</button>
                <button type="button" class="btn btn-next">Suivant</button>
            </div>
        </fieldset>

        <!-- Étape 6: Fédération -->
        <fieldset class="step-form">
            <div class="step-header">
                <h2 class="fs-title"><i class="icofont-connection"></i> FÉDÉRATION</h2>
            </div>
            <div class="form-card">
                <!-- SOCIÉTÉ MÈRE / FÉDÉRATION -->
                <div class="form-group">
                    <label class="font-weight-bold">Société mère / Fédération</label>
                    <div class="input-group">
                        <input type="text" id="federationInput" name="federationName" class="form-control" readonly
                            value="<?= isset($federationName) ? $federationName : '' ?>">
                        <input type="hidden" name="idFederation" value="<?= $company && property_exists($company, 'idFederation') && $company->idFederation ? $company->idFederation : '' ?>">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-red" data-toggle="modal" data-target="#federationModal">
                                Charger
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="step-actions">
                <button type="button" class="btn btn-prev">Précédent</button>
                <button type="submit" class="btn btn-submit" style="background-color: darkgreen; color: white">Enregistrer</button>
            </div>
        </fieldset>
    </form>
</div>



<style>
    /* Styles pour le formulaire en étapes */
    #msform {
        width: 100%;
        margin: 0 auto;
        text-align: center;
        position: relative;
    }

    #msform fieldset {
        background: white;
        border: 0 none;
        border-radius: 3px;
        box-shadow: 0 0 15px 1px rgba(0, 0, 0, 0.2);
        padding: 20px 30px;
        box-sizing: border-box;
        width: 100%;
        margin: 0 auto;
        position: relative;
        display: none;
    }

    #msform fieldset.active-step {
        display: block;
    }

    #msform .step-header {
        text-align: center;
        margin-bottom: 20px;
    }

    .fs-title {
        font-size: 18px;
        text-transform: uppercase;
        color: #333;
        margin-bottom: 10px;
        font-weight: bold;
    }

    .progressbar-wrapper {
        width: 100%;
        margin: 0 auto;
        padding: 0;
        overflow: hidden;
        margin-bottom: 30px;
    }

    #progressbar {
        margin-bottom: 30px;
        overflow: hidden;
        counter-reset: step;
        width: 100%;
        padding: 0;
        display: flex;
        justify-content: space-between;
    }

    #progressbar li {
        list-style-type: none;
        color: #666;
        text-transform: uppercase;
        font-size: 12px;
        width: calc(100% / 6);
        /* 6 étapes */
        position: relative;
        text-align: center;
    }

    #progressbar li:before {
        content: counter(step);
        counter-increment: step;
        width: 30px;
        line-height: 30px;
        display: block;
        font-size: 14px;
        color: #fff;
        background: #666;
        border-radius: 50%;
        margin: 0 auto 5px auto;
    }

    #progressbar li.active:before,
    #progressbar li.active:after {
        background: darkgreen;
        color: white;
    }

    .form-card {
        text-align: left;
    }

    .step-actions {
        margin-top: 20px;
        text-align: right;
    }

    .btn {
        padding: 8px 15px;
        border-radius: 5px;
        font-weight: bold;
        margin-left: 10px;
    }

    .btn-red {
        background-color: #ff0000;
        color: white;
    }

    .btn-prev {
        background-color: #ccc;
        color: #000;
    }

    .btn-next {
        background-color: #007bff;
        color: white;
    }

    .btn-submit {
        background-color: darkgreen;
        color: white;
    }

    input:focus,
    select:focus {
        border-color: #007bff;
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    }

    /* Styles responsive */
    @media screen and (max-width: 768px) {
        #progressbar li {
            font-size: 10px;
        }

        #progressbar li:before {
            width: 25px;
            line-height: 25px;
            font-size: 12px;
        }

        .fs-title {
            font-size: 16px;
        }
    }
</style>

<script>
    // Solution simplifiée avec jQuery standard - à placer en bas de page
    document.addEventListener('DOMContentLoaded', function() {
        // S'assurer que jQuery est disponible
        if (typeof jQuery === 'undefined') {
            // Si jQuery n'est pas disponible, on charge une version depuis CDN
            var script = document.createElement('script');
            script.src = 'https://code.jquery.com/jquery-3.6.4.min.js';
            script.onload = initializeForm;
            document.head.appendChild(script);
        } else {
            // Si jQuery est déjà disponible, on initialise directement
            initializeForm();
        }
    });

    function initializeForm() {
        // Navigation entre les étapes
        $('.btn-next').on('click', function() {
            // Alternative brutale mais efficace
            var currentFieldset = $(this).closest('fieldset');
            var nextFieldset = currentFieldset.next('fieldset');

            // Cache l'étape actuelle
            currentFieldset.hide();

            // Affiche l'étape suivante
            nextFieldset.show();

            // Met à jour la barre de progression
            var stepIndex = $('fieldset').index(nextFieldset);
            $('#progressbar li').eq(stepIndex).addClass('active');

            // Scroll en haut
            $('html, body').animate({
                scrollTop: 0
            }, 'slow');
        });

        $('.btn-prev').on('click', function() {
            // Alternative brutale mais efficace
            var currentFieldset = $(this).closest('fieldset');
            var prevFieldset = currentFieldset.prev('fieldset');

            // Cache l'étape actuelle
            currentFieldset.hide();

            // Affiche l'étape précédente
            prevFieldset.show();

            // Met à jour la barre de progression
            var stepIndex = $('fieldset').index(currentFieldset);
            $('#progressbar li').eq(stepIndex).removeClass('active');

            // Scroll en haut
            $('html, body').animate({
                scrollTop: 0
            }, 'slow');
        });

        // Recherche dans les modales
        $('#searchStatus').on('keyup', function() {
            var value = $(this).val().toLowerCase();
            $('.status-list .form-check').filter(function() {
                $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
            });
        });

        $('#searchMetier').on('keyup', function() {
            var value = $(this).val().toLowerCase();
            $('.metier-item').filter(function() {
                $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
            });
        });

        $('#searchFederation').on('keyup', function() {
            var value = $(this).val().toLowerCase();
            $('.federation-item').filter(function() {
                $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
            });
        });

        // Génération automatique du SIRET à partir du RCS
        $('input[name="numeroRCS"]').on('input', function() {
            var rcs = $(this).val().trim();
            var siret = rcs + '000';
            $('input[name="numeroSiret"]').val(siret);
        });
    }

    // Fonctions pour les modales
    function validateStatuses() {
        var selectedStatuses = [];
        $('.status-check:checked').each(function() {
            selectedStatuses.push($(this).val());
        });
        $('#statusInput').val(selectedStatuses.join('; '));
        $('#statusModal').modal('hide');
    }

    function validateMetier() {
        var selectedMetier = $('.metier-radio:checked');
        if (selectedMetier.length > 0) {
            var metierValue = selectedMetier.data('metier');
            var metierId = selectedMetier.val();

            // Mettre à jour le champ visible
            $('input[name="metier"]').val(metierValue);

            // Ajouter un champ caché pour l'ID du métier si nécessaire
            if ($('input[name="idMetier"]').length === 0) {
                $('<input>').attr({
                    type: 'hidden',
                    name: 'idMetier',
                    value: metierId
                }).appendTo('form');
            } else {
                $('input[name="idMetier"]').val(metierId);
            }
        }
        $('#metierModal').modal('hide');
    }

    function validateFederation() {
        var selectedFederation = $('.federation-radio:checked');
        if (selectedFederation.length > 0) {
            var federationName = selectedFederation.data('federation-name');
            var federationId = selectedFederation.val();

            // Mettre à jour le champ visible
            $('#federationInput').val(federationName);

            // Mettre à jour le champ caché
            $('input[name="idFederation"]').val(federationId);
        }
        $('#federationModal').modal('hide');
    }

    // Initialisation de Google Maps Autocomplete
    function initialize() {
        var input = document.getElementById('businessLine1');
        if (input && typeof google !== 'undefined' && google.maps && google.maps.places) {
            var autocomplete = new google.maps.places.Autocomplete(input, {
                componentRestrictions: {
                    country: ["fr"]
                },
                fields: ["address_components", "geometry"],
                types: ["address"]
            });
            autocomplete.addListener("place_changed", fillInAddress);
        }
    }

    function fillInAddress() {
        const place = autocomplete.getPlace();
        let address1 = "";
        let postcode = "";
        let city = "";
        let department = "";
        let region = "";

        for (const component of place.address_components) {
            const componentType = component.types[0];

            switch (componentType) {
                case "street_number":
                    address1 = `${component.long_name} ${address1}`;
                    break;
                case "route":
                    address1 += component.short_name;
                    break;
                case "postal_code":
                    postcode = `${component.long_name}${postcode}`;
                    break;
                case "locality":
                    city = component.long_name;
                    break;
                case "administrative_area_level_2":
                    department = component.long_name;
                    break;
                case "administrative_area_level_1":
                    region = component.long_name;
                    break;
            }
        }

        // Mettre à jour les champs
        document.getElementById('businessLine1').value = address1;
        document.getElementById('businessPostalCode').value = postcode;
        document.querySelector('input[name="businessCity"]').value = city;
        document.querySelector('input[name="businessState"]').value = department;
        document.querySelector('input[name="region"]').value = region;
    }

    // Initialiser Google Maps si disponible
    if (typeof google !== 'undefined' && google.maps) {
        google.maps.event.addDomListener(window, 'load', initialize);
    }

    // Fonction pour appeler un contact
    function callContact(phoneNumber) {
        window.location.href = 'tel:' + phoneNumber;
    }
</script>">