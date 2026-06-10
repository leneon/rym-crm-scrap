<?php
$active = "red";
$connectedUser = $data['connectedUser'] ?? null;
$companies = $data['companies'] ?? [];
$idUser = $connectedUser->idUtilisateur;
$fullNameUser = $connectedUser->fullName;
$numeroAuteur = $connectedUser->numeroContact;
$role = $connectedUser->role;
$categoriesDO = $data['categoriesDO'] ?? [];
$subCategoriesDO = $data['subCategoriesDO'] ?? [];

// Fonction pour générer un code société uniforme
function generateCompanySocietyCode($company)
{
    $prefix = 'COM';
    $year = date('y');
    $sequence = str_pad($company->idCompany, 6, '0', STR_PAD_LEFT);
    return "{$prefix}{$sequence}";
}
?>
<?php include_once APPROOT . '/views/crm/blocs/uniformCrmUi.php'; ?>

<div class="modal fade" id="previewModal" tabindex="-1" role="dialog" aria-labelledby="previewModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="previewModalLabel">Prévisualisation des données</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="previewContent">
                    <div class="text-center">
                        <i class="fas fa-spinner fa-spin fa-3x"></i>
                        <p class="mt-2">Chargement de la prévisualisation...</p>
                    </div>
                </div>
                <!-- Champs de sélection avec marges appropriées -->
                <div class="row mt-4 mb-3" id="previewSelectionFields" style="display: none;">
                    <div class="col-12">
                        <h5 class="border-bottom pb-2 mb-3">Options d'importation</h5>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold">Catégorie DO</label>
                            <select id="previewCategorieDO" class="form-control">
                                <option value="">Sélectionnez une catégorie</option>
                                <?php if (isset($categoriesDO) && !empty($categoriesDO)) : ?>
                                    <?php foreach ($categoriesDO as $categorie) : ?>
                                        <option value="<?= $categorie->idCategorieDO ?>"><?= $categorie->libelleCategorieDo ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="font-weight-bold">Sous-Catégorie DO</label>
                            <select id="previewSousCategorieDO" class="form-control">
                                <option value="">Sélectionnez une sous-catégorie</option>
                                <?php if (isset($subCategoriesDO) && !empty($subCategoriesDO)) : ?>
                                    <?php foreach ($subCategoriesDO as $sousCategorie) : ?>
                                        <option value="<?= $sousCategorie->idSousCategorieDo ?>"
                                            data-categorie-id="<?= $sousCategorie->idCategorieF ?>">
                                            <?= $sousCategorie->libelleSousCategorie ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold">Statut</label>
                            <div class="input-group">
                                <input type="text" id="previewStatus" class="form-control" readonly>
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-red" data-toggle="modal"
                                        data-target="#previewStatusModal">
                                        Charger
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="font-weight-bold">Campagne</label>
                            <div class="input-group">
                                <input type="text" id="previewCampagne" class="form-control" readonly>
                                <input type="hidden" id="previewCampagneIds">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-red" data-toggle="modal"
                                        data-target="#previewCampagneModal">
                                        Charger
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Contenu de prévisualisation -->
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-primary" id="btnConfirmImport">Confirmer l'importation</button>
            </div>
        </div>
    </div>
</div>

<!-- Template pour le formulaire d'email -->
<div class="modal fade" id="modalEmail" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <div class="card-header py-3 text-center d-flex justify-content-between align-items-center">
                    <input type="hidden" id="existingTicketId" name="existingTicketId" value="">
                    <h3 class="m-0 mt-2 font-weight-bold text-primary">
                        <font style="vertical-align: inherit; color: #0A1F44  !important;">Nouveau email</font>
                    </h3>
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal" id="closeEmailForm">
                        <i class="fas fa-times"></i> Fermer
                    </button>
                </div>
            </div>
            <div class="modal-body">
                <div class="card shadow mb-4 mt-3">
                    <div class="card-body">

                        <hr>

                        <input type="text" style="width: 10%; border-radius: none; background: #E1E0DE; margin: 0px;"
                            value="A:" readonly>
                        <input type="text" id="toAdress" readonly
                            style="width: 89%; border-radius: none; margin: 0px; border: 1px solid black;" value="">
                        <button hidden onclick="selectContacts()"
                            style="width: 10%; margin: 0px; background-color: green; color: white; margin-bottom: 3px;">
                            <i class='fa fa-plus'></i> ajouter
                        </button>
                        <br>
                        <input type="text" style="width: 10%; border-radius: none; background: #E1E0DE; margin: 0px;"
                            value="CC:" readonly>
                        <input type="text" id="ccAdress" placeholder="Saisir..."
                            style="width: 89%; border-radius: none; margin: 0px; border: 1px solid black;" value="">
                        <button hidden onclick="selectContactsCopie()"
                            style="width: 10%; margin: 0px; background-color: green; color: white; margin-bottom: 3px;">
                            <i class='fa fa-plus'></i> ajouter
                        </button>
                        <br>
                        <input type="text" style="width: 10%; border-radius: none; background: #E1E0DE; margin: 0px;"
                            value="Objet: " readonly>
                        <input type="text" placeholder="Saisir..." id="mailObject"
                            style="width: 89%; border-radius: none; margin: 0px; border: 1px solid black;" value="">
                        <br><br>



                        <span>Message:</span>
                        <textarea required placeholder="Ecrivez ici..." class="form-control" id="emailText"
                            name="emailText">
                <p><b>Cordialement,</b></p>
                <br>
                
                <?= SIGNATURE_RELATIONCLIENT_PROXINISTRE ?>
            </textarea>

                        <br>
                        <div style="text-align: right;">
                            <button hidden type="button" onclick="previewEmail()" class="btn btn-primary"
                                style="background: #2c3e50; color: white; border-radius: 0px !important; width: 200px; margin-right: 10px;">
                                <i class='fas fa-eye'></i> Prévisualiser
                            </button>
                            <button type="button" onclick="sendNewMail()" class="btn btn-success"
                                style="background: green; color: white; border-radius: 0px !important; width: 200px;">
                                <i class='fas fa-fw fa-envelope'></i> Envoyer
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<div class="section-title company-page-header">
    <div class="row align-items-center">
        <div class="col-lg-5 col-md-6 col-12 mb-2 mb-md-0">
            <h2 class="mb-0"><span><i class="fas fa-fw fa-building"></i></span> GESTION DES SOCIÉTÉS</h2>
        </div>
        <div class="col-lg-7 col-md-6 col-12">
            <div class="company-page-actions">
                <div class="company-upload-tools" <?= $role == '12' ? 'hidden' : '' ?>>
                    <input type="file" id="file" name="file" class="form-control company-file-input"
                        accept=".xlsx, .xls, .csv">
                    <button class="btn btn-sm btn-outline-primary company-import-btn" type="button"
                        id="btnImportCompany">
                        <i class="fas fa-upload"></i> Importer
                    </button>
                </div>
                <a href="<?= linkTo('CompanyGroup', 'company') ?>" class="btn btn-sm btn-primary">
                    <i class="fas fa-plus"></i> Ajouter une société
                </a>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm company-filters-panel">
    <div class="card-body py-3">
        <div class="row align-items-end">
            <div class="col-xl-4 col-lg-4 col-md-6 mb-2">
                <label class="small text-muted font-weight-bold mb-1">Recherche rapide</label>
                <input type="text" id="quickSearchCompany" class="form-control" autocomplete="off"
                    placeholder="Nom, SIRET, téléphone, email, activité">
            </div>
            <div class="col-xl-2 col-lg-2 col-md-6 mb-2">
                <label class="small text-muted font-weight-bold mb-1">Code postal</label>
                <input type="text" id="codePostalFilter" class="form-control" maxlength="10" autocomplete="off"
                    list="companyCodePostalSuggestions" placeholder="92000">
                <datalist id="companyCodePostalSuggestions"></datalist>
            </div>
            <div class="col-xl-2 col-lg-2 col-md-6 mb-2">
                <label class="small text-muted font-weight-bold mb-1">Ville</label>
                <input type="text" id="villeFilter" class="form-control" autocomplete="off"
                    list="companyVilleSuggestions" placeholder="Colombes">
                <datalist id="companyVilleSuggestions"></datalist>
            </div>
            <div class="col-xl-2 col-lg-2 col-md-6 mb-2">
                <label class="small text-muted font-weight-bold mb-1">Statut</label>
                <select id="statutFilter" class="form-control">
                    <option value="">Tous les statuts</option>
                </select>
            </div>
            <div class="col-xl-2 col-lg-2 col-md-6 mb-2">
                <label class="small text-muted font-weight-bold mb-1">Activité</label>
                <select id="industryFilter" class="form-control">
                    <option value="">Toutes les activités</option>
                </select>
            </div>
            <div class="col-xl-2 col-lg-2 col-md-6 mb-2">
                <label class="small text-muted font-weight-bold mb-1">Code NAR</label>
                <select id="narFilter" class="form-control">
                    <option value="">Tous les NAR</option>
                </select>
            </div>
            <div class="col-xl-2 col-lg-2 col-md-4 mb-2">
                <label class="small text-muted font-weight-bold mb-1">Qualification</label>
                <select id="qualificationFilter" class="form-control">
                    <option value="">Toutes</option>
                    <option value="1">Qualifiées</option>
                    <option value="0">Non qualifiées</option>
                </select>
            </div>
            <div class="col-xl-2 col-lg-2 col-md-4 col-6 mb-2">
                <label class="small text-muted font-weight-bold mb-1">Email</label>
                <select id="emailFilter" class="form-control">
                    <option value="">Tous</option>
                    <option value="with">Avec</option>
                    <option value="without">Sans</option>
                </select>
            </div>
            <div class="col-xl-2 col-lg-2 col-md-4 col-6 mb-2">
                <label class="small text-muted font-weight-bold mb-1">Téléphone</label>
                <select id="phoneFilter" class="form-control">
                    <option value="">Tous</option>
                    <option value="with">Avec</option>
                    <option value="without">Sans</option>
                </select>
            </div>
            <div class="col-xl-6 col-lg-6 col-md-12 mb-2">
                <div class="company-filter-actions justify-content-lg-end justify-content-start">
                    <button type="button" class="btn btn-outline-primary btn-sm" data-toggle="collapse"
                        data-target="#companyAdvancedFiltersPanel" aria-expanded="false"
                        aria-controls="companyAdvancedFiltersPanel">
                        <i class="fas fa-sliders-h"></i> Plus de filtres
                    </button>
                    <button type="button" class="btn btn-light btn-sm border" id="resetCompanyFilters">
                        <i class="fas fa-undo-alt"></i> Réinitialiser
                    </button>
                </div>
            </div>
        </div>

        <div class="collapse" id="companyAdvancedFiltersPanel">
            <div class="row mt-2 align-items-start">
                <div class="col-lg-3 col-md-4 mb-2">
                    <a onclick="displayAvancedFilter('wbccgroup_company')"
                        class="btn btn-warning btn-sm btn-block company-advanced-filter-btn">
                        <i class="fas fa-filter"></i> Filtres avancés
                    </a>
                </div>
                <div class="col-lg-9 col-md-8">
                    <div class="card shadow-sm border-0 mb-0" id="divAvancedFilter" style="display:none"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<input type="hidden" name="URLROOT" id="URLROOT" value="<?= URLROOT ?>">

<div class="card shadow mb-4 company-table-card">
    <div class="card-header company-table-header">
        <div class="row align-items-center">
            <div class="col-lg-6 col-md-12 mb-2 mb-lg-0">
                <h2 class="font-weight-bold mb-0" id="titre">Liste des sociétés</h2>
            </div>
            <div class="col-lg-6 col-md-12">
                <div class="company-table-actions">
                    <button hidden class="btn btn-success btn-sm" type="button" id="btnEnvoiMail"
                        onclick="onClickSendMail()">
                        <i class="fas fa-envelope"></i> Envoyer
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <div class="large-table-fake-top-scroll-container-3">
                <div>&nbsp;</div>
            </div>
            <div class="large-table-container-3">
                <table class="table table-bordered" id="tabledata" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th style="width:40px;">
                                <input type="checkbox" class="form-control" name="checkAll" id="checkAll"
                                    onclick="onCheckAll()">
                            </th>
                            <th>#</th>
                            <th>Actions</th>
                            <th>Numéro SIRET</th>
                            <th>Nom</th>
                            <th>Téléphone</th>
                            <th>Email</th>
                            <th>Adresse</th>
                            <th>Ville</th>
                            <th>Code Postal</th>
                            <th>Statut</th>
                            <th>Activité</th>
                            <th>Code NAF</th>
                            <th>Code NAR</th>
                            <th>Libellé NAR</th>
                            <th>Auteur</th>
                            <th>Date de création</th>
                            <th>Qualifié Vocalcom</th>
                            <th>Date dernier email</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
include_once dirname(__FILE__) . '/../blocs/boitesModal.php';
?>
<script src="<?= URLROOT ?>/public/assets/js/advanced-filter.js"></script>
<script type="text/javascript">
    let URLROOT = "<?= URLROOT ?>";
    const COMPANY_NAR_SYNC_URL = `<?= URLROOT ?>/public/json/crm/company.php?action=syncNarOnListOpen`;
    const COMPANIES_AJAX_URL = `<?= URLROOT ?>/public/json/crm/company.php?action=getCompaniesDataTable`;
    const COMPANY_AUTOCOMPLETE_URL = `<?= URLROOT ?>/public/json/crm/company.php?action=getCompanyAutocomplete`;
    const COMPANY_FILTER_OPTIONS_URL = `<?= URLROOT ?>/public/json/crm/company.php?action=getCompanyFilterOptions`;
    const FILTER_INPUT_DEBOUNCE = 450;
    const AUTOCOMPLETE_INPUT_DEBOUNCE = 220;
    const AUTOCOMPLETE_MIN_CHARS = 2;
    const AUTOCOMPLETE_MAX_ITEMS = 12;

    let companyTableInstance = null;
    let companyFilterReloadTimer = null;
    let tabIds = [];

    const companyAutocompleteRequests = {
        ville: null,
        codePostal: null
    };

    const companyAutocompleteTimers = {
        ville: null,
        codePostal: null
    };

    const companyAutocompleteCache = {};

    function refreshCompanyTopScrollWidth() {
        const $tableContainer = $(".large-table-container-3");
        const $table = $(".large-table-container-3 table");
        const $fakeContainer = $(".large-table-fake-top-scroll-container-3");
        const $fakeDiv = $(".large-table-fake-top-scroll-container-3 div");

        if (!$table.length) {
            return;
        }

        $fakeDiv.width($table.outerWidth() + 30);

        $fakeContainer.off('scroll.companyTopSync').on('scroll.companyTopSync', function() {
            $tableContainer.scrollLeft($fakeContainer.scrollLeft());
        });

        $tableContainer.off('scroll.companyBottomSync').on('scroll.companyBottomSync', function() {
            $fakeContainer.scrollLeft($tableContainer.scrollLeft());
        });
    }

    function getFilterColumnMeta(columnName) {
        const columnsMeta = Array.isArray(window.tableColumns) ? window.tableColumns : [];
        for (let i = 0; i < columnsMeta.length; i++) {
            if (columnsMeta[i] && columnsMeta[i].name === columnName) {
                return columnsMeta[i];
            }
        }
        return null;
    }

    function collectAdvancedFilters() {
        const filterRows = document.querySelectorAll('.filter-row');
        const filters = [];

        filterRows.forEach(function(row) {
            const col = row.querySelector('[name="column[]"]');
            const op = row.querySelector('[name="operator[]"]');
            const logic = row.querySelector('[name="logic[]"]');

            const colName = col ? col.value : '';
            const operator = op ? op.value : '';

            if (!colName || !operator) {
                return;
            }

            const columnMeta = getFilterColumnMeta(colName);
            const type = columnMeta && columnMeta.type ? columnMeta.type : 'text';

            const filter = {
                column: colName,
                operator: operator,
                logic: logic ? logic.value : null,
                type: type
            };

            if (type.indexOf('date') !== -1) {
                const select = row.querySelector('[name="date_filter[]"]');
                const dateOption = select ? select.value : '';
                filter.date_filter = dateOption;

                if (dateOption === 'on_date') {
                    const dateVal = row.querySelector('[name="date_value[]"]');
                    if (dateVal && dateVal.value) {
                        filter.date_value = dateVal.value;
                    }
                } else if (dateOption === 'custom_range') {
                    const from = row.querySelector('[name="date_from[]"]');
                    const to = row.querySelector('[name="date_to[]"]');
                    if (from && from.value) {
                        filter.date_from = from.value;
                    }
                    if (to && to.value) {
                        filter.date_to = to.value;
                    }
                }
            } else {
                const val = row.querySelector('[name="value[]"]');
                filter.value = val ? val.value : '';
            }

            filters.push(filter);
        });

        return filters;
    }

    function getQuickSearchValue() {
        return ($('#quickSearchCompany').val() || '').toString().trim();
    }

    function getSimpleCompanyFilters() {
        return {
            codePostalFilter: ($('#codePostalFilter').val() || '').toString().trim(),
            villeFilter: ($('#villeFilter').val() || '').toString().trim(),
            statutFilter: ($('#statutFilter').val() || '').toString().trim(),
            industryFilter: ($('#industryFilter').val() || '').toString().trim(),
            narFilter: ($('#narFilter').val() || '').toString().trim(),
            qualificationFilter: ($('#qualificationFilter').val() || '').toString().trim(),
            emailFilter: ($('#emailFilter').val() || '').toString().trim(),
            phoneFilter: ($('#phoneFilter').val() || '').toString().trim()
        };
    }

    function populateCompanyAutocompleteOptions(field, items) {
        const datalistId = field === 'codePostal' ? '#companyCodePostalSuggestions' : '#companyVilleSuggestions';
        const $list = $(datalistId);
        $list.empty();

        (items || []).forEach(function(item) {
            if (!item) {
                return;
            }
            $('<option>').attr('value', item).appendTo($list);
        });
    }

    function requestCompanyAutocomplete(field, term) {
        const normalizedTerm = (term || '').toString().trim();

        clearTimeout(companyAutocompleteTimers[field]);

        if (normalizedTerm.length < AUTOCOMPLETE_MIN_CHARS) {
            populateCompanyAutocompleteOptions(field, []);
            return;
        }

        companyAutocompleteTimers[field] = setTimeout(function() {
            const relatedCodePostal = ($('#codePostalFilter').val() || '').toString().trim();
            const relatedVille = ($('#villeFilter').val() || '').toString().trim();
            const cacheKey = [field, normalizedTerm.toLowerCase(), relatedCodePostal.toLowerCase(),
                relatedVille.toLowerCase()
            ].join('|');

            if (Object.prototype.hasOwnProperty.call(companyAutocompleteCache, cacheKey)) {
                populateCompanyAutocompleteOptions(field, companyAutocompleteCache[cacheKey]);
                return;
            }

            if (companyAutocompleteRequests[field] && companyAutocompleteRequests[field].readyState !== 4) {
                companyAutocompleteRequests[field].abort();
            }

            const requestData = {
                field: field,
                term: normalizedTerm,
                limit: AUTOCOMPLETE_MAX_ITEMS
            };

            if (field === 'ville' && relatedCodePostal) {
                requestData.codePostal = relatedCodePostal;
            }

            if (field === 'codePostal' && relatedVille) {
                requestData.ville = relatedVille;
            }

            companyAutocompleteRequests[field] = $.ajax({
                url: COMPANY_AUTOCOMPLETE_URL,
                type: 'GET',
                dataType: 'json',
                data: requestData,
                success: function(response) {
                    const items = response && response.success && Array.isArray(response.data) ?
                        response.data : [];
                    companyAutocompleteCache[cacheKey] = items;
                    populateCompanyAutocompleteOptions(field, items);
                },
                error: function(xhr, status) {
                    if (status === 'abort') {
                        return;
                    }
                    populateCompanyAutocompleteOptions(field, []);
                }
            });
        }, AUTOCOMPLETE_INPUT_DEBOUNCE);
    }

    function loadCompanyFilterOptions() {
        $.ajax({
            url: COMPANY_FILTER_OPTIONS_URL,
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                const data = response && response.success && response.data ? response.data : {};
                const statuts = Array.isArray(data.statuts) ? data.statuts : [];
                const industries = Array.isArray(data.industries) ? data.industries : [];
                const nars = Array.isArray(data.nars) ? data.nars : [];

                const $statutFilter = $('#statutFilter');
                const $industryFilter = $('#industryFilter');
                const $narFilter = $('#narFilter');
                const currentStatut = ($statutFilter.val() || '').toString().trim();
                const currentIndustry = ($industryFilter.val() || '').toString().trim();
                const currentNar = ($narFilter.val() || '').toString().trim();

                $statutFilter.find('option:not(:first)').remove();
                statuts.forEach(function(statut) {
                    if (!statut) {
                        return;
                    }
                    const option = document.createElement('option');
                    option.value = statut;
                    option.textContent = statut;
                    if (currentStatut && currentStatut === statut) {
                        option.selected = true;
                    }
                    $statutFilter.append(option);
                });

                $industryFilter.find('option:not(:first)').remove();
                industries.forEach(function(industry) {
                    if (!industry) {
                        return;
                    }
                    const option = document.createElement('option');
                    option.value = industry;
                    option.textContent = industry;
                    if (currentIndustry && currentIndustry === industry) {
                        option.selected = true;
                    }
                    $industryFilter.append(option);
                });

                if ($narFilter.length) {
                    $narFilter.find('option:not(:first)').remove();
                    nars.forEach(function(nar) {
                        if (!nar) return;

                        const code = nar.split(' (')[0]; // garder seulement NAR-01 pour value

                        const option = document.createElement('option');
                        option.value = code;
                        option.textContent = nar;

                        $narFilter.append(option);
                    });
                }
            }
        });
    }

    function reloadCompanyTable(resetPaging = true) {
        if ($.fn.DataTable.isDataTable('#tabledata')) {
            $('#tabledata').DataTable().ajax.reload(null, resetPaging);
        }
    }

    function scheduleCompanyReload(resetPaging = true) {
        clearTimeout(companyFilterReloadTimer);
        companyFilterReloadTimer = setTimeout(function() {
            reloadCompanyTable(resetPaging);
        }, FILTER_INPUT_DEBOUNCE);
    }

    function resetCompanyFilters() {
        $('#quickSearchCompany').val('');
        $('#codePostalFilter').val('');
        $('#villeFilter').val('');
        $('#statutFilter').val('');
        $('#industryFilter').val('');
        $('#narFilter').val('');
        $('#qualificationFilter').val('');
        $('#emailFilter').val('');
        $('#phoneFilter').val('');
        $('#companyCodePostalSuggestions').empty();
        $('#companyVilleSuggestions').empty();

        $('#divAvancedFilter').empty().hide();

        if ($('#companyAdvancedFiltersPanel').hasClass('show')) {
            $('#companyAdvancedFiltersPanel').collapse('hide');
        }

        if (typeof window.updateFilterSummary === 'function') {
            window.updateFilterSummary();
        }

        const legacySummary = document.getElementById('filter-summary');
        if (legacySummary) {
            legacySummary.classList.add('d-none');
        }

        reloadCompanyTable(true);
    }

    function getSelectableCompanyCheckboxes() {
        return Array.from(document.getElementsByName('checkOne')).filter(function(element) {
            return !element.disabled && element.getAttribute('data-inactif-traitement') !== '1';
        });
    }

    function updateCompanySelectionState() {
        const allCheckboxes = getSelectableCompanyCheckboxes();
        const checkedCheckboxes = allCheckboxes.filter(function(element) {
            return element.checked;
        });

        const checkedCount = checkedCheckboxes.length;
        const checkAll = document.getElementById('checkAll');
        const btnTransferer = document.getElementById('btnEnvoiMail');

        if (!btnTransferer) {
            return;
        }

        btnTransferer.innerHTML = "<i class='fas fa-envelope'></i> Envoyer (" + checkedCount + ")";

        if (checkedCount > 0) {
            $('#btnEnvoiMail').removeAttr('hidden');
        } else {
            $('#btnEnvoiMail').attr('hidden', 'hidden');
        }

        if (checkAll) {
            checkAll.disabled = allCheckboxes.length === 0;
            checkAll.checked = allCheckboxes.length > 0 && checkedCount === allCheckboxes.length;
            checkAll.indeterminate = checkedCount > 0 && checkedCount < allCheckboxes.length;
        }
    }

    function applyFilters() {
        reloadCompanyTable(true);

        const legacySummary = document.getElementById('filter-summary');
        if (legacySummary) {
            legacySummary.classList.add('d-none');
        }
    }

    function onCheckAll() {
        const checkAll = document.getElementById('checkAll');
        const checked = checkAll ? checkAll.checked : false;
        getSelectableCompanyCheckboxes().forEach(function(element) {
            element.checked = checked;
        });
        updateCompanySelectionState();
    }

    function onCheckOne() {
        updateCompanySelectionState();
    }

    function onClickSendMail() {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '<?= URLROOT . "/Ticket/contacts" ?>';
        form.target = '_blank';

        const one = document.getElementsByName('checkOne');
        tabIds = [];
        let emails = '';

        for (let index = 0; index < one.length; index++) {
            const element = one[index];
            if (element.checked) {
                const parts = element.value.split('#');
                const idCompany = parts[0] || '';
                const email = parts[1] || '';
                if (email !== '') {
                    emails += email + ';';
                    tabIds.push(idCompany);

                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'emailChecked[]';
                    input.value = element.value;
                    form.appendChild(input);

                    const input2 = document.createElement('input');
                    input2.type = 'hidden';
                    input2.name = 'ifSeparateSend';
                    input2.value = '1';
                    form.appendChild(input2);

                    const input3 = document.createElement('input');
                    input3.type = 'hidden';
                    input3.name = 'contextType';
                    input3.value = 'company';
                    form.appendChild(input3);
                }
            }
        }

        if (emails.trim() !== '') {
            document.body.appendChild(form);
            form.submit();
        } else if ($('#msgError').length) {
            $('#msgError').text('Aucune adresse email trouvée');
            $('#errorOperation').modal('show');
        } else {
            alert('Aucune adresse email trouvée');
        }
    }

    function sendNewMail() {
        if ($('#toAdress').val().trim() === '' || $('#mailObject').val().trim() === '') {
            alert('Veuillez saisir au moins un destinataire et un objet pour l\'email');
            return;
        }

        const emailContent = (typeof tinymce !== 'undefined' && tinymce.get('emailText')) ?
            tinymce.get('emailText').getContent() : $('#emailText').val();

        if (emailContent.trim() === '') {
            alert('Veuillez saisir un contenu pour l\'email');
            return;
        }

        $('#previewEmailModal').modal('hide');
        $('#loadingModal').modal('show').find('#msgLoading').text('Envoi de l\'email en cours...');

        const destinataires = $('#toAdress').val().split(';').filter(email => email.trim() !== '');
        const destinatairesCc = $('#ccAdress').val().split(';').filter(email => email.trim() !== '');

        const formData = new FormData();
        formData.append('isMultiple', '1');
        formData.append('expediteur', '<?= MAIL_PROXINISTRE ?>');
        formData.append('destinataire', destinataires.join(';'));
        formData.append('destinatairecc', destinatairesCc.join(';'));
        formData.append('dateEmail', new Date().toISOString());
        formData.append('objetEmail', $('#mailObject').val());
        formData.append('corpsEmail', emailContent);
        formData.append('contextType', 'company');
        formData.append('contextId', tabIds.join(';'));
        formData.append('idUtilisateur',
            '<?= isset($_SESSION["connectedUser"]->idUtilisateur) ? $_SESSION["connectedUser"]->idUtilisateur : "" ?>'
        );
        formData.append('fullName',
            '<?= isset($_SESSION["connectedUser"]->fullName) ? $_SESSION["connectedUser"]->fullName : "" ?>'
        );

        const attachments = [];
        $('#attachmentsMail li').each(function() {
            const fileName = $(this).text().replace($(this).find('a').text(), '').trim();
            attachments.push(fileName);
        });
        formData.append('piecesJointesEmail', attachments.join(', '));

        $.ajax({
            url: '<?= URLROOT ?>/public/json/crm/email.php?action=sendEmail',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function() {
                setTimeout(function() {
                    $('#loadingModal').modal('hide');
                }, 5000);

                setTimeout(function() {
                    $('#msgSuccess').text('Envoi avec succès');
                    $('#successOperation').modal('show');
                }, 500);

                setTimeout(function() {
                    location.reload();
                }, 100);
            },
            error: function(response) {
                setTimeout(function() {
                    $('#loadingModal').modal('hide');
                }, 500);
                console.log(response);
            }
        });
    }

    function validatePreviewStatuses() {
        const statusChecks = document.querySelectorAll('.preview-status-check:checked');
        const selectedStatuses = [];

        statusChecks.forEach(function(check) {
            selectedStatuses.push(check.value);
        });

        document.getElementById('previewStatus').value = selectedStatuses.join(';');
        $('#previewStatusModal').modal('hide');
    }

    function validatePreviewCampagnes() {
        const campagneChecks = document.querySelectorAll('.preview-campagne-check:checked');
        const selectedCampagnes = [];
        const selectedCampagneIds = [];

        campagneChecks.forEach(function(check) {
            selectedCampagnes.push(check.getAttribute('data-campagne-description'));
            selectedCampagneIds.push(check.value);
        });

        document.getElementById('previewCampagne').value = selectedCampagnes.join('; ');
        document.getElementById('previewCampagneIds').value = selectedCampagneIds.join(';');
        $('#previewCampagneModal').modal('hide');
    }

    function initializePreviewFields() {
        const previewCategorieSelect = document.getElementById('previewCategorieDO');
        const previewSousCategorieSelect = document.getElementById('previewSousCategorieDO');
        const allSousCategories = <?= json_encode($subCategoriesDO) ?>;

        if (!previewCategorieSelect || !previewSousCategorieSelect) {
            return;
        }

        previewCategorieSelect.addEventListener('change', function() {
            const selectedCategorieId = previewCategorieSelect.value;
            previewSousCategorieSelect.innerHTML = '';

            const defaultOption = document.createElement('option');
            defaultOption.value = '';
            defaultOption.text = 'Sélectionnez une sous-catégorie';
            previewSousCategorieSelect.appendChild(defaultOption);

            if (!selectedCategorieId) {
                previewSousCategorieSelect.disabled = true;
                return;
            }

            const filteredSousCategories = allSousCategories.filter(function(sousCategorie) {
                return sousCategorie.idCategorieF == selectedCategorieId;
            });

            if (filteredSousCategories.length > 0) {
                previewSousCategorieSelect.disabled = false;

                filteredSousCategories.forEach(function(sousCategorie) {
                    const option = document.createElement('option');
                    option.value = sousCategorie.idSousCategorieDo;
                    option.text = sousCategorie.libelleSousCategorie;
                    previewSousCategorieSelect.appendChild(option);
                });
            } else {
                previewSousCategorieSelect.disabled = true;
            }
        });

        document.querySelectorAll('.preview-status-check').forEach(function(checkbox) {
            checkbox.checked = false;
        });

        document.querySelectorAll('.preview-campagne-check').forEach(function(checkbox) {
            checkbox.checked = false;
        });

        document.getElementById('previewStatus').value = '';
        document.getElementById('previewCampagne').value = '';
        document.getElementById('previewCampagneIds').value = '';
    }

    function syncNarBeforeFirstLoad() {
        return $.ajax({
            url: COMPANY_NAR_SYNC_URL,
            type: 'GET',
            dataType: 'json',
            data: {
                limit: 50
            }
        });
    }

    $(document).ready(function() {

        loadCompanyFilterOptions();
        refreshCompanyTopScrollWidth();

        // 🔥 SYNCHRO NAR EN BACKGROUND (NE BLOQUE PAS)
        setTimeout(function() {
            syncNarBeforeFirstLoad();
        }, 300);

        $(window).on('resize', refreshCompanyTopScrollWidth);

        $('#resetCompanyFilters').on('click', function() {
            resetCompanyFilters();
        });

        $('#quickSearchCompany').on('input', function() {
            scheduleCompanyReload(true);
        });

        $('#codePostalFilter').on('input', function() {
            requestCompanyAutocomplete('codePostal', this.value);
            scheduleCompanyReload(true);
        });

        $('#villeFilter').on('input', function() {
            requestCompanyAutocomplete('ville', this.value);
            scheduleCompanyReload(true);
        });

        $('#codePostalFilter, #villeFilter').on('change', function() {
            scheduleCompanyReload(true);
        });

        $('#statutFilter, #industryFilter, #narFilter, #qualificationFilter, #emailFilter, #phoneFilter').on(
            'change',
            function() {
                reloadCompanyTable(true);
            });

        const table = $('#tabledata').DataTable({
            "dom": 'lrtip',
            "oLanguage": {
                "sZeroRecords": "Aucune donnée !",
                "sProcessing": "En cours...",
                "sLengthMenu": "Nombre d'éléments _MENU_ ",
                "sInfo": "Affichage de _START_ à _END_ sur _TOTAL_ entrées",
                "sInfoEmpty": "Affichage de 0 à 0 sur 0 entrée",
                "sInfoFiltered": "(filtré à partir de _MAX_ total entrées)",
                "sSearch": "Recherche:"
            },
            "language": {
                "paginate": {
                    "previous": "<<",
                    "next": ">>"
                }
            },
            "deferRender": true,
            "searchDelay": 400,
            "processing": true,
            "serverSide": true,
            "aLengthMenu": [
                [10, 25, 50, 100, 500, -1],
                [10, 25, 50, 100, 500, "tous"]
            ],
            "iDisplayLength": 100,
            "ajax": {
                "url": COMPANIES_AJAX_URL,
                "type": "GET",
                "error": function(xhr) {
                    console.log('Erreur AJAX :', xhr.responseText);
                },
                "data": function(d) {
                    const simpleFilters = getSimpleCompanyFilters();

                    d.search = d.search || {};
                    d.search.value = getQuickSearchValue();
                    d.quickSearch = getQuickSearchValue();
                    d.filters = collectAdvancedFilters();
                    d.codePostalFilter = simpleFilters.codePostalFilter;
                    d.villeFilter = simpleFilters.villeFilter;
                    d.statutFilter = simpleFilters.statutFilter;
                    d.industryFilter = simpleFilters.industryFilter;
                    d.narFilter = simpleFilters.narFilter;
                    d.qualificationFilter = simpleFilters.qualificationFilter;
                    d.emailFilter = simpleFilters.emailFilter;
                    d.phoneFilter = simpleFilters.phoneFilter;
                }
            },
            "order": [
                [0, 'desc']
            ],
            "columnDefs": [{
                "targets": 1,
                "render": function(data, type, row, meta) {
                    return meta.row + meta.settings._iDisplayStart + 1;
                }
            }, {
                "targets": [0, 2],
                "orderable": false
            }],
            "rowCallback": function(row, data) {
                const dateDernierMail = data[18];
                if (dateDernierMail != null && dateDernierMail !== '') {
                    $(row).css('background-color', '#fffbe6');
                }
            }
        });

        companyTableInstance = table;

        table.on('xhr.dt', function(e, settings, json) {
            if (json && json.recordsFiltered !== undefined) {
                $('#titre').text(`Liste des sociétés (${json.recordsFiltered})`);
            }
        });

        table.on('draw.dt', function() {
            window.setTimeout(refreshCompanyTopScrollWidth, 0);
            updateCompanySelectionState();
        });

    });
</script>

<style>
    .company-page-header h2 {
        color: #0A1F44;
        font-weight: 700;
        letter-spacing: 0.01em;
    }

    .company-page-header h2 i {
        color: #0A1F44;
    }

    .company-page-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .company-upload-tools {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .company-file-input {
        min-width: 240px;
        max-width: 280px;
    }

    .company-filters-panel {
        border-radius: 14px;
        margin-bottom: 18px;
    }

    .company-filter-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-top: 8px;
    }

    .company-advanced-filter-btn {
        white-space: nowrap;
    }

    .company-table-card {
        border-radius: 14px;
        overflow: hidden;
    }

    .company-table-card .company-table-header {
        background: #ffffff !important;
        border-bottom: 1px solid #d9e4f0;
        padding: 16px 18px;
    }

    .company-table-card .company-table-header #titre {
        color: #0A1F44;
        font-size: 1.35rem;
        letter-spacing: 0.01em;
    }

    .company-table-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .company-filters-panel label {
        color: #5f6b7a;
    }

    .company-filters-panel .form-control,
    .company-table-card .form-control,
    .company-upload-tools .form-control {
        min-height: 38px;
    }

    .company-filters-panel .btn-outline-primary,
    .company-page-actions .btn-primary {
        border-color: #0A1F44;
    }

    .company-page-actions .btn-primary,
    .company-filters-panel .btn-outline-primary:hover,
    .company-filters-panel .btn-outline-primary:focus,
    .company-import-btn:hover,
    .company-import-btn:focus {
        background-color: #0A1F44;
        border-color: #0A1F44;
    }

    .company-filters-panel .btn-outline-primary,
    .company-import-btn {
        color: #0A1F44;
    }

    .large-table-container-3 {
        overflow-x: auto;
    }

    .large-table-fake-top-scroll-container-3 {
        max-height: 20px;
        overflow-x: auto;
    }

    #tabledata thead th {
        background: #f7f9fc;
        color: #0A1F44;
        border-color: #d9e4f0;
        white-space: nowrap;
    }

    #tabledata tbody td {
        vertical-align: middle;
    }

    #tabledata tbody td:nth-child(3) {
        white-space: nowrap;
    }

    #tabledata_wrapper .dataTables_length {
        margin-bottom: 10px;
    }

    #previewModal.show,
    #importResultModal.show,
    #previewCampagneModal.show,
    #previewStatusModal.show {
        background-color: rgba(0, 0, 0, 0.5);
    }

    .import-results {
        margin-bottom: 20px;
    }

    .table-success {
        background-color: rgba(40, 167, 69, 0.1);
    }

    .table-danger {
        background-color: rgba(220, 53, 69, 0.1);
    }

    @media (max-width: 991.98px) {

        .company-page-actions,
        .company-table-actions,
        .company-filter-actions {
            justify-content: flex-start;
        }

        .company-table-card .company-table-header {
            padding: 14px;
        }
    }

    @media (max-width: 767.98px) {
        .company-file-input {
            min-width: 100%;
            max-width: 100%;
        }

        .company-table-card .company-table-header #titre {
            font-size: 1.15rem;
        }

        .company-filter-actions .btn,
        .company-page-actions .btn,
        .company-upload-tools .btn,
        .company-table-actions .btn {
            width: 100%;
        }
    }
</style>