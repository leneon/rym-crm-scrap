<?php
$active = "red";
?>
<?php include_once APPROOT . '/views/crm/blocs/uniformCrmUi.php'; ?>
<input type="hidden" name="URLROOT" id="URLROOT" value="<?= URLROOT ?>">

<div class="section-title contact-page-header">
    <div class="row align-items-center">
        <div class="col-lg-6 col-md-6 col-12 mb-2 mb-md-0">
            <h2 class="mb-0"><span><i class="fas fa-fw fa-address-card"></i></span> GESTION DES CONTACTS</h2>
        </div>
        <div class="col-lg-6 col-md-6 col-12">
            <div class="contact-page-actions">
                <a type="button" rel="tooltip" title="Ajouter" href="<?= linkTo('ContactGroup', 'contact') ?>"
                    class="btn btn-sm btn-primary">
                    <i class="fas fa-plus"></i>
                    Ajouter un contact
                </a>
                <button type="button" id="btnAgenda" class="btn btn-sm btn-outline-primary" hidden>
                    <i class="fas fa-calendar-alt"></i>
                    Agenda
                </button>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm contact-filters-panel">
    <div class="card-body py-3">
        <div class="row align-items-end">
            <div class="col-xl-4 col-lg-4 col-md-6 mb-2">
                <label class="small text-muted font-weight-bold mb-1">Recherche rapide</label>
                <input type="text" id="quickSearchContact" class="form-control" autocomplete="off"
                    placeholder="Nom, prénom, téléphone, email, adresse">
            </div>
            <div class="col-xl-2 col-lg-2 col-md-6 mb-2">
                <label class="small text-muted font-weight-bold mb-1">Code postal</label>
                <input type="text" id="codePostalFilter" class="form-control" maxlength="10" autocomplete="off"
                    list="contactCodePostalSuggestions" placeholder="92000">
                <datalist id="contactCodePostalSuggestions"></datalist>
            </div>
            <div class="col-xl-2 col-lg-2 col-md-6 mb-2">
                <label class="small text-muted font-weight-bold mb-1">Ville</label>
                <input type="text" id="villeFilter" class="form-control" autocomplete="off"
                    list="contactVilleSuggestions" placeholder="Colombes">
                <datalist id="contactVilleSuggestions"></datalist>
            </div>
            <div class="col-xl-2 col-lg-2 col-md-6 mb-2">
                <label class="small text-muted font-weight-bold mb-1">Statut</label>
                <select id="statutFilter" class="form-control">
                    <option value="">Tous les statuts</option>
                </select>
            </div>
            <div class="col-xl-1 col-lg-1 col-md-6 col-6 mb-2">
                <label class="small text-muted font-weight-bold mb-1">Email</label>
                <select id="emailFilter" class="form-control">
                    <option value="">Tous</option>
                    <option value="with">Avec</option>
                    <option value="without">Sans</option>
                </select>
            </div>
            <div class="col-xl-1 col-lg-1 col-md-6 col-6 mb-2">
                <label class="small text-muted font-weight-bold mb-1">Téléphone</label>
                <select id="phoneFilter" class="form-control">
                    <option value="">Tous</option>
                    <option value="with">Avec</option>
                    <option value="without">Sans</option>
                </select>
            </div>
        </div>

        <div class="contact-filter-actions">
            <button type="button" class="btn btn-outline-primary btn-sm" data-toggle="collapse"
                data-target="#contactAdvancedFiltersPanel" aria-expanded="false"
                aria-controls="contactAdvancedFiltersPanel">
                <i class="fas fa-sliders-h"></i> Plus de filtres
            </button>
            <button type="button" class="btn btn-light btn-sm border" id="resetContactFilters">
                <i class="fas fa-undo-alt"></i> Réinitialiser
            </button>
        </div>

        <div class="collapse" id="contactAdvancedFiltersPanel">
            <div class="row mt-2 align-items-start">
                <div class="col-lg-3 col-md-4 mb-2">
                    <a onclick="displayAvancedFilter('wbccgroup_contact')"
                        class="btn btn-warning btn-sm btn-block contact-advanced-filter-btn">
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

<div class="card shadow mb-4 contact-table-card">
    <div class="card-header contact-table-header">
        <div class="row align-items-center">
            <div class="col-lg-6 col-md-12 mb-2 mb-lg-0">
                <h2 class="font-weight-bold mb-0" id="titre">Liste des contacts
                    (<?= isset($data) && is_array($data) ? sizeof($data) : 0 ?>)</h2>
            </div>
            <div class="col-lg-6 col-md-12">
                <div class="contact-table-actions">
                    <button hidden class="btn btn-success btn-sm" type="button" id="btnEnvoiMail"
                        onclick="onClickSendMail()">
                        <i class="fas fa-envelope"></i> Envoyer
                    </button>
                    <button class="btn btn-warning btn-sm" type="button" id="btnPhase4Selected">
                        <i class="fas fa-user-secret"></i> Enrichissement contact
                        <span class="spinner-border spinner-border-sm ml-1 d-none" role="status"
                            aria-hidden="true"></span>
                    </button>
                    <button class="btn btn-danger btn-sm d-none" type="button" id="btnPhase4Stop">
                        <i class="fas fa-stop-circle"></i> Arrêter
                        <span class="spinner-border spinner-border-sm ml-1 d-none" role="status"
                            aria-hidden="true"></span>
                    </button>
                </div>
            </div>
        </div>
        <div id="phase4Banner" class="alert alert-warning mt-3 mb-0 py-2 d-none" role="alert"
            style="border-left:4px solid #e67e22;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="spinner-border spinner-border-sm mr-2 text-warning" role="status"></span>
                    <strong>Enrichissement contact en cours</strong> —
                    <span id="phase4BannerText" class="text-muted"></span>
                    <br>
                    <small id="phase4BannerProgress" class="text-muted font-italic"></small>
                </div>
                <div>
                    <span class="badge badge-warning text-dark px-2 py-1">EN COURS</span>
                </div>
            </div>
        </div>
        <div id="phase4Result" class="mt-2 d-none">
            <div class="alert mb-0" role="alert" id="phase4ResultInner">
                <div class="d-flex align-items-start justify-content-between flex-wrap">
                    <div>
                        <div><strong id="phase4ResultTitle">Enrichissement contact</strong> — <span
                                id="phase4ResultState"></span></div>
                        <small id="phase4ResultDetail" class="text-muted"></small>
                    </div>
                    <div>
                        <span id="phase4ResultBadge" class="badge badge-secondary">-</span>
                    </div>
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
                            <th>Civilité</th>
                            <th>Prénom</th>
                            <th>Nom</th>
                            <th>Téléphone</th>
                            <th>Email</th>
                            <th>Date Naissance</th>
                            <th>Adresse</th>
                            <th>Code Postal</th>
                            <th>Ville</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="<?= URLROOT ?>/public/assets/js/advanced-filter.js"></script>
<script type="text/javascript">
    let URLROOT = "<?= URLROOT ?>";
    const CONTACTS_AJAX_URL = `<?= URLROOT ?>/public/json/crm/contact.php?action=getContactsDataTable`;
    const CONTACT_AUTOCOMPLETE_URL = `<?= URLROOT ?>/public/json/crm/contact.php?action=getContactAutocomplete`;
    const CONTACT_FILTER_OPTIONS_URL = `<?= URLROOT ?>/public/json/crm/contact.php?action=getContactFilterOptions`;
    const STATUS_URL = `<?= URLROOT ?>/public/json/arrete/arrete.php?action=getScrapingStatus`;
    const CANCEL_URL = `<?= URLROOT ?>/public/json/arrete/arrete.php?action=cancelScraping`;
    const PHASE4_CONTACT_URL = `<?= URLROOT ?>/public/json/arrete/arrete.php?action=runPhase4ForContact`;
    const PHASE4_GLOBAL_CONTACTS_URL = `<?= URLROOT ?>/public/json/arrete/arrete.php?action=runPhase4GlobalContacts`;
    const FILTER_INPUT_DEBOUNCE = 450;
    const AUTOCOMPLETE_INPUT_DEBOUNCE = 220;
    const AUTOCOMPLETE_MIN_CHARS = 2;
    const AUTOCOMPLETE_MAX_ITEMS = 12;

    // Variables globales
    const DURÉE_CRÉNEAU_MIN = 30;

    let contactTableInstance = null;
    let filterReloadTimer = null;
    const autocompleteRequests = {
        ville: null,
        codePostal: null
    };
    const autocompleteTimers = {
        ville: null,
        codePostal: null
    };
    const autocompleteCache = {};

    let toutesLesDisponibilites = [];
    let commerciaux = [];
    let pageCommerciauxActuelle = 1;
    let commerciauxParPage = 10;
    let totalPagesCommerciaux = 1;
    let creneauxSelectionnes = [];
    let affichageCreneauxDetailles = false;

    function refreshTopScrollWidth() {
        const $tableContainer = $(".large-table-container-3");
        const $table = $(".large-table-container-3 table");
        const $fakeContainer = $(".large-table-fake-top-scroll-container-3");
        const $fakeDiv = $(".large-table-fake-top-scroll-container-3 div");

        if (!$table.length) {
            return;
        }

        $fakeDiv.width($table.outerWidth() + 30);

        $fakeContainer.off('scroll.contactTopSync').on('scroll.contactTopSync', function() {
            $tableContainer.scrollLeft($fakeContainer.scrollLeft());
        });

        $tableContainer.off('scroll.contactBottomSync').on('scroll.contactBottomSync', function() {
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
        return ($('#quickSearchContact').val() || '').toString().trim();
    }

    function getSimpleContactFilters() {
        return {
            codePostalFilter: ($('#codePostalFilter').val() || '').toString().trim(),
            villeFilter: ($('#villeFilter').val() || '').toString().trim(),
            statutFilter: ($('#statutFilter').val() || '').toString().trim(),
            emailFilter: ($('#emailFilter').val() || '').toString().trim(),
            phoneFilter: ($('#phoneFilter').val() || '').toString().trim()
        };
    }

    function populateAutocompleteOptions(field, items) {
        const datalistId = field === 'codePostal' ? '#contactCodePostalSuggestions' : '#contactVilleSuggestions';
        const $list = $(datalistId);
        $list.empty();

        (items || []).forEach(function(item) {
            if (!item) {
                return;
            }
            $('<option>').attr('value', item).appendTo($list);
        });
    }

    function requestContactAutocomplete(field, term) {
        const normalizedTerm = (term || '').toString().trim();

        clearTimeout(autocompleteTimers[field]);

        if (normalizedTerm.length < AUTOCOMPLETE_MIN_CHARS) {
            populateAutocompleteOptions(field, []);
            return;
        }

        autocompleteTimers[field] = setTimeout(function() {
            const relatedCodePostal = ($('#codePostalFilter').val() || '').toString().trim();
            const relatedVille = ($('#villeFilter').val() || '').toString().trim();
            const cacheKey = [field, normalizedTerm.toLowerCase(), relatedCodePostal.toLowerCase(),
                relatedVille.toLowerCase()
            ].join('|');

            if (Object.prototype.hasOwnProperty.call(autocompleteCache, cacheKey)) {
                populateAutocompleteOptions(field, autocompleteCache[cacheKey]);
                return;
            }

            if (autocompleteRequests[field] && autocompleteRequests[field].readyState !== 4) {
                autocompleteRequests[field].abort();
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

            autocompleteRequests[field] = $.ajax({
                url: CONTACT_AUTOCOMPLETE_URL,
                type: 'GET',
                dataType: 'json',
                data: requestData,
                success: function(response) {
                    const items = response && response.success && Array.isArray(response.data) ?
                        response.data : [];
                    autocompleteCache[cacheKey] = items;
                    populateAutocompleteOptions(field, items);
                },
                error: function(xhr, status) {
                    if (status === 'abort') {
                        return;
                    }
                    populateAutocompleteOptions(field, []);
                }
            });
        }, AUTOCOMPLETE_INPUT_DEBOUNCE);
    }

    function loadContactFilterOptions() {
        $.ajax({
            url: CONTACT_FILTER_OPTIONS_URL,
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                const $statutFilter = $('#statutFilter');
                const currentValue = ($statutFilter.val() || '').toString().trim();
                const statuts = response && response.success && response.data && Array.isArray(response.data
                        .statuts) ?
                    response.data.statuts : [];

                $statutFilter.find('option:not(:first)').remove();

                statuts.forEach(function(statut) {
                    if (!statut) {
                        return;
                    }
                    const option = document.createElement('option');
                    option.value = statut;
                    option.textContent = statut;
                    if (currentValue && currentValue === statut) {
                        option.selected = true;
                    }
                    $statutFilter.append(option);
                });
            }
        });
    }

    function reloadContactTable(resetPaging = true) {
        if ($.fn.DataTable.isDataTable('#tabledata')) {
            $('#tabledata').DataTable().ajax.reload(null, resetPaging);
        }
    }

    function scheduleContactReload(resetPaging = true) {
        clearTimeout(filterReloadTimer);
        filterReloadTimer = setTimeout(function() {
            reloadContactTable(resetPaging);
        }, FILTER_INPUT_DEBOUNCE);
    }

    function resetContactFilters() {
        $('#quickSearchContact').val('');
        $('#codePostalFilter').val('');
        $('#villeFilter').val('');
        $('#statutFilter').val('');
        $('#emailFilter').val('');
        $('#phoneFilter').val('');
        $('#contactCodePostalSuggestions').empty();
        $('#contactVilleSuggestions').empty();

        $('#divAvancedFilter').empty().hide();

        if ($('#contactAdvancedFiltersPanel').hasClass('show')) {
            $('#contactAdvancedFiltersPanel').collapse('hide');
        }

        if (typeof window.updateFilterSummary === 'function') {
            window.updateFilterSummary();
        }

        const legacySummary = document.getElementById('filter-summary');
        if (legacySummary) {
            legacySummary.classList.add('d-none');
        }

        reloadContactTable(true);
    }

    function getSelectableContactCheckboxes() {
        return Array.from(document.getElementsByName('checkOne')).filter(function(element) {
            return !element.disabled && element.getAttribute('data-inactif-traitement') !== '1';
        });
    }

    function updateContactSelectionState() {
        const allCheckboxes = getSelectableContactCheckboxes();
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
            $("#btnEnvoiMail").removeAttr("hidden");
        } else {
            $("#btnEnvoiMail").attr("hidden", "hidden");
        }

        if (checkAll) {
            checkAll.disabled = allCheckboxes.length === 0;
            checkAll.checked = allCheckboxes.length > 0 && checkedCount === allCheckboxes.length;
            checkAll.indeterminate = checkedCount > 0 && checkedCount < allCheckboxes.length;
        }
    }

    function applyFilters() {
        reloadContactTable(true);

        const legacySummary = document.getElementById('filter-summary');
        if (legacySummary) {
            legacySummary.classList.add('d-none');
        }
    }

    // Initialisation de la page
    $(document).ready(function() {
        loadContactFilterOptions();
        refreshTopScrollWidth();

        $(window).on('resize', refreshTopScrollWidth);

        $('#resetContactFilters').on('click', function() {
            resetContactFilters();
        });

        $('#quickSearchContact').on('input', function() {
            scheduleContactReload(true);
        });

        $('#codePostalFilter').on('input', function() {
            requestContactAutocomplete('codePostal', this.value);
            scheduleContactReload(true);
        });

        $('#villeFilter').on('input', function() {
            requestContactAutocomplete('ville', this.value);
            scheduleContactReload(true);
        });

        $('#codePostalFilter, #villeFilter').on('change', function() {
            scheduleContactReload(true);
        });

        $('#statutFilter, #emailFilter, #phoneFilter').on('change', function() {
            reloadContactTable(true);
        });

        function runContactTableInit() {
            if (typeof jQuery.fn.DataTable !== 'function') {
                window.setTimeout(runContactTableInit, 50);
                return;
            }
            if (jQuery.fn.DataTable.isDataTable('#tabledata')) {
                return;
            }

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
                    [10, 25, 50, 100, 500, 'Tous']
                ],
                "iDisplayLength": 100,
                "ajax": {
                    "url": CONTACTS_AJAX_URL,
                    "type": "GET",
                    "dataSrc": function(json) {
                        if (json && json.error) {
                            console.error('Contacts DataTable:', json.error);
                        }
                        return json.data || [];
                    },
                    "error": function(xhr) {
                        console.log("Erreur AJAX :", xhr.responseText);
                    },
                    "data": function(d) {
                        const simpleFilters = getSimpleContactFilters();

                        d.search = d.search || {};
                        d.search.value = getQuickSearchValue();
                        d.filters = collectAdvancedFilters();
                        d.codePostalFilter = simpleFilters.codePostalFilter;
                        d.villeFilter = simpleFilters.villeFilter;
                        d.statutFilter = simpleFilters.statutFilter;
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
                }]
            });

            contactTableInstance = table;

            table.on('xhr.dt', function(e, settings, json) {
                if (json && json.recordsFiltered !== undefined) {
                    $('#titre').text(`Liste des contacts (${json.recordsFiltered})`);
                }
            });

            table.on('draw.dt', function() {
                window.setTimeout(refreshTopScrollWidth, 0);
                updateContactSelectionState();
            });

            // --- Enrichissement contact (Phase 4) : start/stop/polling/feedback ---
            const $banner = $('#phase4Banner');
            const $bannerText = $('#phase4BannerText');
            const $bannerProgress = $('#phase4BannerProgress');
            const $btnPhase4Stop = $('#btnPhase4Stop');
            const $phase4Result = $('#phase4Result');
            const $phase4ResultInner = $('#phase4ResultInner');
            const $phase4ResultTitle = $('#phase4ResultTitle');
            const $phase4ResultState = $('#phase4ResultState');
            const $phase4ResultDetail = $('#phase4ResultDetail');
            const $phase4ResultBadge = $('#phase4ResultBadge');
            let phase4PollTimer = null;
            let _phase4Running = false;
            let _phase4AbortController = null;
            let _phase4SeenJobRunning = false;
            let _phase4PollCount = 0;

            const togglePhase4BtnLoading = ($btn, isLoading) => {
                $btn.prop('disabled', isLoading);
                $btn.find('.spinner-border').toggleClass('d-none', !isLoading);
            };

            function setPhase4ResultUi({
                title,
                state,
                badgeClass,
                badgeText,
                detail
            }) {
                $phase4Result.removeClass('d-none');
                $phase4ResultInner.attr('class', 'alert mb-0 ' + (badgeClass === 'badge-success' ? 'alert-success' :
                    badgeClass === 'badge-danger' ? 'alert-danger' : badgeClass === 'badge-warning' ?
                    'alert-warning' : 'alert-secondary'));
                $phase4ResultTitle.text(title || 'Enrichissement contact');
                $phase4ResultState.text(state || '');
                $phase4ResultDetail.text(detail || '');
                $phase4ResultBadge.attr('class', 'badge ' + (badgeClass || 'badge-secondary')).text(badgeText ||
                    '-');
            }

            function setPhase4Running(running, progress) {
                _phase4Running = running;
                if (running) {
                    $banner.removeClass('d-none');
                    $btnPhase4Stop.removeClass('d-none');
                    togglePhase4BtnLoading($btnPhase4Stop, false);
                    $('#btnPhase4Selected').prop('disabled', true);
                    $bannerText.text(progress || '');
                    $phase4Result.addClass('d-none');
                } else {
                    $banner.addClass('d-none');
                    $btnPhase4Stop.addClass('d-none');
                    $('#btnPhase4Selected').prop('disabled', false);
                    togglePhase4BtnLoading($('#btnPhase4Selected'), false);
                    $bannerText.text('');
                    $bannerProgress.text('');
                }
            }

            function startPhase4Polling() {
                if (phase4PollTimer) return;
                _phase4PollCount = 0;
                phase4PollTimer = setInterval(pollPhase4Status, 3000);
            }

            function stopPhase4Polling() {
                if (phase4PollTimer) {
                    clearInterval(phase4PollTimer);
                    phase4PollTimer = null;
                }
                _phase4PollCount = 0;
            }

            async function pollPhase4Status() {
                try {
                    _phase4PollCount++;
                    const res = await fetch(STATUS_URL, {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data.running && (data.phase === 'phase4' || data.phase === 'enrichissement_contact')) {
                        _phase4SeenJobRunning = true;
                        setPhase4Running(true, data.progress);
                    } else if (_phase4Running && (_phase4SeenJobRunning || _phase4PollCount >= 3)) {
                        _phase4SeenJobRunning = false;
                        setPhase4Running(false);
                        stopPhase4Polling();
                        setPhase4ResultUi({
                            title: 'Enrichissement contact',
                            state: data.cancel_requested ? 'annulé par l\'utilisateur' : 'terminé',
                            badgeClass: data.cancel_requested ? 'badge-warning' : 'badge-success',
                            badgeText: data.cancel_requested ? 'ANNULÉ' : 'TERMINÉ',
                            detail: 'Le traitement est terminé.'
                        });
                        contactTableInstance && contactTableInstance.ajax.reload();
                    }
                } catch (_) {
                    /* ignore */
                }
            }

            (async () => {
                try {
                    const res = await fetch(STATUS_URL, {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data.running && (data.phase === 'phase4' || data.phase === 'enrichissement_contact')) {
                        _phase4SeenJobRunning = true;
                        setPhase4Running(true, data.progress);
                        startPhase4Polling();
                    }
                } catch (_) {
                    /* ignore */
                }
            })();

            $btnPhase4Stop.on('click', async function() {
                togglePhase4BtnLoading($btnPhase4Stop, true);
                try {
                    const res = await fetch(CANCEL_URL, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json();
                    setPhase4ResultUi({
                        title: 'Enrichissement contact',
                        state: 'annulation demandée…',
                        badgeClass: 'badge-warning',
                        badgeText: 'ANNULATION',
                        detail: data.message ||
                            'Demande envoyée. Le traitement va s\'arrêter rapidement.'
                    });
                } catch (e) {
                    setPhase4ResultUi({
                        title: 'Enrichissement contact',
                        state: 'erreur',
                        badgeClass: 'badge-danger',
                        badgeText: 'ERREUR',
                        detail: e?.message || 'Impossible de contacter le service.'
                    });
                    togglePhase4BtnLoading($btnPhase4Stop, false);
                }
            });

            $('#btnPhase4Selected').on('click', function() {
                const selected = [];
                $('input[name="checkOne"]:checked').each(function() {
                    const val = $(this).val();
                    const id = val.split('#')[0];
                    if (id) selected.push(id);
                });
                if (selected.length === 0) {
                    setPhase4ResultUi({
                        title: 'Enrichissement contact',
                        state: 'aucune sélection',
                        badgeClass: 'badge-warning',
                        badgeText: 'ATTENTION',
                        detail: 'Veuillez sélectionner au moins un contact.'
                    });
                    return;
                }
                _phase4SeenJobRunning = false;
                setPhase4Running(true, 'Lancement enrichissement\u2026');
                startPhase4Polling();
                togglePhase4BtnLoading($('#btnPhase4Selected'), true);

                let done = 0;
                let errors = 0;
                selected.forEach(function(idContact) {
                    $.ajax({
                        url: PHASE4_CONTACT_URL,
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            idContact: idContact
                        },
                        success: function(resp) {
                            if (!resp || !resp.ok) errors++;
                        },
                        error: function() {
                            errors++
                        },
                        complete: function() {
                            done++;
                            $bannerText.text(done + ' / ' + selected.length +
                                ' lancement(s)\u2026');
                            if (done === selected.length) {
                                togglePhase4BtnLoading($('#btnPhase4Selected'), false);
                                if (errors === selected.length) {
                                    setPhase4Running(false);
                                    stopPhase4Polling();
                                    setPhase4ResultUi({
                                        title: 'Enrichissement contact',
                                        state: 'erreur de lancement',
                                        badgeClass: 'badge-danger',
                                        badgeText: 'ERREUR',
                                        detail: 'Impossible de lancer l\'enrichissement pour les contacts sélectionnés.'
                                    });
                                } else {
                                    setPhase4Running(true, 'Enrichissement en cours\u2026');
                                    startPhase4Polling();
                                }
                            }
                        }
                    });
                });
            });

        } // end runContactTableInit

        runContactTableInit();
    });

    function onCheckAll() {
        const checkAll = document.getElementById('checkAll');
        const checked = checkAll ? checkAll.checked : false;

        getSelectableContactCheckboxes().forEach(function(element) {
            element.checked = checked;
        });

        updateContactSelectionState();
    }

    function onCheckOne() {
        updateContactSelectionState();
    }



    let tabIds = [];

    function onClickSendMail() {
        //MODAL CONFIRMATION

        //GO page new EMAIL
        const form = document.createElement("form");
        form.method = "POST";
        form.action = "<?= URLROOT . "/Ticket/contacts" ?>"
        //GET COMPANIES SELECTED
        var one = document.getElementsByName('checkOne');
        let tabIds = [];
        let emails = "";
        for (let index = 0; index < one.length; index++) {
            const element = one[index];
            if (element.checked) {
                let idComapny = element.value.split('#')[0];
                let email = element.value.split('#')[1];
                if (email != "") {
                    emails += email != "" ? (email + ";") : "";
                    tabIds.push(idComapny);
                    const input = document.createElement("input");
                    input.type = "hidden";
                    input.name = "emailChecked[]"
                    input.value = element.value
                    form.appendChild(input)

                    const input2 = document.createElement("input");
                    input2.type = "hidden";
                    input2.name = "ifSeparateSend"
                    input2.value = "1"
                    form.appendChild(input2)

                    const input3 = document.createElement("input");
                    input3.type = "hidden";
                    input3.name = "contextType"
                    input3.value = "contact"
                    form.appendChild(input3)
                }
            }
        }
        if (emails.trim() != "") {
            document.body.appendChild(form);
            form.submit();
        } else {
            $('#msgError').text("Aucune adresse email trouvée");
            $('#errorOperation').modal('show');
        }

    }


    // Attacher tous les événements
    function attacherEvenements() {
        // Gestionnaires d'événements pour les filtres
        $('#dateFilter, #commercialFilter').on('change', function() {
            if (affichageCreneauxDetailles) {
                affichageCreneauxDetailles = false;
                $('#btnRetour').hide();
            }

            filtrerCreneaux();
        });

        // Gestionnaire pour le bouton de validation
        $('#btnValiderSelection').on('click', validerSelection);
    }

    // Fonction pour valider la sélection des créneaux
    function validerSelection() {
        if (creneauxSelectionnes.length === 0) {
            alert("Veuillez sélectionner au moins un créneau.");
            return;
        }

        // Préparer les données de réservation
        const donneesReservation = creneauxSelectionnes.map(function(creneau) {
            console.log("Créneau en cours de traitement :", creneau);

            // Extraire les heures de début et de fin du créneau sélectionné
            const heuresCreneau = creneau.horaire.split(' - ');
            const heureDebutCreneau = heuresCreneau[0];
            const heureFinCreneau = heuresCreneau[1];

            // Trouver la disponibilité correspondante
            const dispoCommercial = toutesLesDisponibilites.find(function(dispo) {
                // Vérifier l'ID commercial et la date
                if (dispo.idCommercial !== creneau.commercialId || dispo.date !== creneau.date) {
                    return false;
                }

                // Extraire les heures de début et de fin de la disponibilité
                const heuresDisponibilite = dispo.horaire.split('-');
                const heureDebutDispo = heuresDisponibilite[0];
                const heureFinDispo = heuresDisponibilite[1];

                // Vérifier si le créneau sélectionné est inclus dans la plage de disponibilité
                return convertirHeureEnMinutes(heureDebutCreneau) >= convertirHeureEnMinutes(
                        heureDebutDispo) &&
                    convertirHeureEnMinutes(heureFinCreneau) <= convertirHeureEnMinutes(heureFinDispo);
            });

            // Si aucune disponibilité correspondante n'est trouvée
            if (!dispoCommercial) {
                console.error("Aucune disponibilité trouvée pour :", creneau);
                return null;
            }

            // Créer un nouvel objet avec les informations de la disponibilité
            return {
                marge: "",
                idCommercial: creneau.commercialId,
                commercial: creneau.commercial,
                email: dispoCommercial.email,
                date: creneau.date,
                horaire: creneau.horaire.replace(' - ', '-'),
                debutJ: dispoCommercial.debutJ,
                finJ: dispoCommercial.finJ,
                heureFinPause: dispoCommercial.heureFinPause,
                batiment: "",
                escalier: "",
                duree: 0,
                distance: null,
                etage: "",
                adresse: "",
                haveRV: 1, // Marquer comme réservé
                couleur: dispoCommercial.couleur
            };
        }).filter(Boolean); // Filtrer les entrées nulles

        console.log("Données finales de réservation :", donneesReservation);

        // Si aucune réservation n'est possible
        if (donneesReservation.length === 0) {
            alert("Aucune réservation n'a pu être préparée. Voir les détails dans la console.");
            return;
        }

        // Afficher un résumé pour l'utilisateur
        let message = "Créneaux sélectionnés :\n\n";
        donneesReservation.forEach(function(reservation, index) {
            message += `${index + 1}. ${reservation.commercial} - ${reservation.date} - ${reservation.horaire}\n`;
        });

        alert(message);

        $.ajax({
            url: $('#URLROOT').val() + '/public/json/crm/agenda.php?action=reserver',
            method: 'POST',
            data: donneesReservation[0],
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    let messageReussite = "Réservations effectuées avec succès !\n\n";
                    messageReussite += "Détails:\n";
                    messageReussite += "Commercial: ID " + response.data.idCommercial + "\n";
                    messageReussite += "Date: " + response.data.date + "\n";
                    messageReussite += "Horaire: " + response.data.horaire + "\n";
                    messageReussite += "Code réservation: " + response.data.reservationId;

                    alert(messageReussite);
                    $('#agendaModal').modal('hide');
                    afficherModalAgenda();
                } else {
                    alert("Erreur lors de la réservation : " + (response.message || "Erreur inconnue"));
                }
            },
            error: function(xhr, status, error) {
                console.error("Erreur lors de la réservation :", error);
                alert("Erreur lors de la réservation : " + error);
            }
        });

    }

    // Fonction pour afficher la modal et charger les données
    function afficherModalAgenda() {
        // Réinitialiser les variables
        toutesLesDisponibilites = [];
        commerciaux = [];
        pageCommerciauxActuelle = 1;
        creneauxSelectionnes = [];
        affichageCreneauxDetailles = false;

        // Cacher le bouton de retour
        $('#btnRetour').hide();

        // Afficher la modal
        $('#agendaModal').modal('show');

        // Message de chargement
        $('#listeCreneaux').html(
            '<div class="col-12 text-center loader-container">' +
            '<i class="fas fa-spinner fa-spin fa-2x"></i>' +
            '<p class="loader-text">Chargement des données...</p>' +
            '</div>'
        );

        // Charger les données depuis le serveur
        $.ajax({
            url: $('#URLROOT').val() + '/public/json/crm/agenda.php?action=agenda',
            method: 'GET',
            dataType: "json",
            success: function(response) {
                console.log('Données agenda:', response);

                if (response && response.length > 0) {
                    // Stocker les disponibilités
                    toutesLesDisponibilites = response;

                    // Extraire et traiter les données uniques
                    traiterDonneesAgenda(response);

                    // Afficher les créneaux
                    afficherCreneauxDisponibles();
                } else {
                    // Aucune disponibilité
                    afficherMessageAucuneDisponibilite();
                }
            },
            error: function(xhr, status, error) {
                console.error("Erreur AJAX:", xhr.responseText);
                afficherErreurChargement(error);
            }
        });
    }

    // Traiter les données de l'agenda (dates et commerciaux)
    function traiterDonneesAgenda(response) {
        // Extraire les dates uniques
        const dates = [];
        // Extraire les commerciaux uniques avec Map pour éviter les doublons
        const commerciauxMap = new Map();

        response.forEach(function(dispo) {
            // Ajouter la date si nouvelle
            if (!dates.includes(dispo.date)) {
                dates.push(dispo.date);
            }

            // Ajouter le commercial s'il est nouveau
            if (!commerciauxMap.has(dispo.idCommercial)) {
                commerciauxMap.set(dispo.idCommercial, {
                    id: dispo.idCommercial,
                    nom: dispo.commercial,
                    email: dispo.email,
                    couleur: dispo.couleur
                });
            }
        });

        // Convertir la Map en Array pour les commerciaux
        commerciaux = Array.from(commerciauxMap.values());

        // Remplir le filtre des dates
        const selectDate = $('#dateFilter');
        selectDate.empty();
        selectDate.append('<option value="all">Toutes les dates</option>');

        dates.sort();
        dates.forEach(function(date) {
            selectDate.append(`<option value="${date}">${date}</option>`);
        });

        // Remplir le filtre des commerciaux
        const selectCommercial = $('#commercialFilter');
        selectCommercial.empty();
        selectCommercial.append('<option value="all">Tous les commerciaux</option>');

        commerciaux.sort((a, b) => a.nom.localeCompare(b.nom));
        commerciaux.forEach(function(commercial) {
            selectCommercial.append(`<option value="${commercial.id}">${commercial.nom}</option>`);
        });
    }

    // Afficher un message lorsqu'aucune disponibilité n'est trouvée
    function afficherMessageAucuneDisponibilite() {
        $('#listeCreneaux').html(
            '<div class="col-12 text-center">' +
            '<div class="alert alert-info">' +
            'Aucune disponibilité trouvée.' +
            '</div></div>'
        );
        $('#commerciauxPagination').empty();
    }

    // Afficher un message d'erreur lors du chargement des données
    function afficherErreurChargement(error) {
        $('#listeCreneaux').html(
            '<div class="col-12 text-center">' +
            '<div class="alert alert-danger">' +
            '<h5>Erreur lors du chargement des disponibilités</h5>' +
            '<p>' + error + '</p>' +
            '</div></div>'
        );
        $('#commerciauxPagination').empty();
    }

    // Fonction pour filtrer les créneaux
    function filtrerCreneaux() {
        // Réinitialiser la pagination
        pageCommerciauxActuelle = 1;

        // Afficher les créneaux filtrés
        afficherCreneauxDisponibles();
    }

    // Fonction pour afficher les créneaux disponibles avec pagination
    function afficherCreneauxDisponibles() {
        // Si on est en mode affichage détaillé, effacer seulement la partie détaillée
        if (affichageCreneauxDetailles) {
            // Cacher la section des créneaux détaillés
            $('#sectionCreneauxDetailles').hide();
            affichageCreneauxDetailles = false;
        }

        // Obtenir les valeurs des filtres
        const dateSelectionnee = $('#dateFilter').val();
        const commercialSelectionne = $('#commercialFilter').val();

        // Filtrer les disponibilités en fonction des critères sélectionnés
        const disponibilitesFiltrees = toutesLesDisponibilites.filter(function(dispo) {
            if (dispo.haveRV !== 0) return false;
            if (dateSelectionnee !== 'all' && dispo.date !== dateSelectionnee) return false;
            if (commercialSelectionne !== 'all' && dispo.idCommercial.toString() !== commercialSelectionne)
                return false;
            return true;
        });

        // Calculer le nombre total de pages
        totalPagesCommerciaux = Math.ceil(disponibilitesFiltrees.length / commerciauxParPage);

        // Ajuster la page actuelle si nécessaire
        if (pageCommerciauxActuelle > totalPagesCommerciaux) {
            pageCommerciauxActuelle = Math.max(1, totalPagesCommerciaux);
        }

        // Calculer indices de début et fin pour la pagination
        const debut = (pageCommerciauxActuelle - 1) * commerciauxParPage;
        const fin = Math.min(debut + commerciauxParPage, disponibilitesFiltrees.length);

        // Obtenir les disponibilités pour la page actuelle
        const disponibilitesPage = disponibilitesFiltrees.slice(debut, fin);

        // Générer le HTML pour les créneaux disponibles
        let html = '';

        if (disponibilitesFiltrees.length === 0) {
            html = '<div class="col-12 text-center">' +
                '<div class="alert alert-info">Aucun créneau disponible pour les critères sélectionnés.</div>' +
                '</div>';
        } else {
            // Afficher les créneaux sous forme de cartes
            disponibilitesPage.forEach(function(dispo) {
                // Trouver le commercial correspondant
                const commercial = commerciaux.find(c => c.id === dispo.idCommercial);

                if (commercial) {
                    html += genererCarteCommercial(dispo, commercial);
                }
            });
        }

        // Mettre à jour le contenu
        $('#listeCreneaux').html(html);

        // Mettre à jour la pagination
        mettreAJourPagination();

        // Attacher les événements aux boutons
        $('.voir-creneaux').on('click', function() {
            // Récupérer les données du commercial
            const idCommercial = $(this).data('id');
            const nomCommercial = $(this).data('nom');
            const date = $(this).data('date');
            const horaire = $(this).data('horaire');
            const couleur = $(this).data('couleur');

            // Mettre en évidence le commercial sélectionné
            $('.card').removeClass('card-selected');
            $(this).closest('.card').addClass('card-selected');

            // Afficher les heures à l'intérieur de la modal
            afficherHeuresCommercial(idCommercial, nomCommercial, date, horaire, couleur);
        });
    }

    // Générer le HTML pour une carte de commercial
    function genererCarteCommercial(dispo, commercial) {
        return '<div class="col-md-2-4 mb-3">' +
            '<div class="card h-100" style="border-left: 4px solid ' + dispo.couleur + ';">' +
            '<div class="card-body p-3">' +
            '<h6 class="card-title mb-2">' + dispo.commercial + '</h6>' +
            '<p class="card-text small mb-1"><i class="fas fa-calendar-day mr-1"></i> <strong>' + dispo.date +
            '</strong></p>' +
            '<p class="card-text small mb-2"><i class="fas fa-clock mr-1"></i> <strong>' + dispo.horaire + '</strong></p>' +
            '<button class="btn btn-primary btn-sm btn-block voir-creneaux" ' +
            'data-id="' + dispo.idCommercial + '" ' +
            'data-nom="' + dispo.commercial + '" ' +
            'data-date="' + dispo.date + '" ' +
            'data-horaire="' + dispo.horaire + '" ' +
            'data-couleur="' + dispo.couleur + '">' +
            'Détails' +
            '</button>' +
            '</div>' +
            '</div>' +
            '</div>';
    }

    // Fonction pour mettre à jour la pagination
    function mettreAJourPagination() {
        const pagination = $('#commerciauxPagination');
        pagination.empty();

        if (totalPagesCommerciaux <= 1) {
            return; // Pas besoin de pagination
        }

        // Créer la pagination
        let paginationHTML = '';

        // Bouton précédent
        paginationHTML += '<li class="page-item ' + (pageCommerciauxActuelle === 1 ? 'disabled' : '') + '">' +
            '<a class="page-link" href="#" data-page="prev">Précédent</a>' +
            '</li>';

        // Pages numérotées (afficher max 5 pages)
        const startPage = Math.max(1, pageCommerciauxActuelle - 2);
        const endPage = Math.min(totalPagesCommerciaux, startPage + 4);

        if (startPage > 1) {
            paginationHTML += '<li class="page-item"><a class="page-link" href="#" data-page="1">1</a></li>';
            if (startPage > 2) {
                paginationHTML += '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
        }

        for (let i = startPage; i <= endPage; i++) {
            paginationHTML += '<li class="page-item ' + (pageCommerciauxActuelle === i ? 'active' : '') + '">' +
                '<a class="page-link" href="#" data-page="' + i + '">' + i + '</a>' +
                '</li>';
        }

        if (endPage < totalPagesCommerciaux) {
            if (endPage < totalPagesCommerciaux - 1) {
                paginationHTML += '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
            paginationHTML += '<li class="page-item"><a class="page-link" href="#" data-page="' + totalPagesCommerciaux +
                '">' + totalPagesCommerciaux + '</a></li>';
        }

        // Bouton suivant
        paginationHTML += '<li class="page-item ' + (pageCommerciauxActuelle === totalPagesCommerciaux ? 'disabled' : '') +
            '">' +
            '<a class="page-link" href="#" data-page="next">Suivant</a>' +
            '</li>';

        pagination.html(paginationHTML);

        // Attacher les événements de pagination
        $('#commerciauxPagination .page-link').on('click', function(e) {
            e.preventDefault();
            const page = $(this).data('page');

            if (page === 'prev') {
                if (pageCommerciauxActuelle > 1) {
                    pageCommerciauxActuelle--;
                    afficherCreneauxDisponibles();
                }
            } else if (page === 'next') {
                if (pageCommerciauxActuelle < totalPagesCommerciaux) {
                    pageCommerciauxActuelle++;
                    afficherCreneauxDisponibles();
                }
            } else {
                pageCommerciauxActuelle = parseInt(page);
                afficherCreneauxDisponibles();
            }
        });
    }

    // Fonction pour afficher les heures disponibles d'un commercial
    function afficherHeuresCommercial(idCommercial, nomCommercial, date, horaire, couleur) {
        // Filtrer les disponibilités pour ce commercial et cette date
        const disponibilites = toutesLesDisponibilites.filter(function(dispo) {
            return dispo.idCommercial === idCommercial &&
                dispo.date === date &&
                dispo.horaire === horaire &&
                dispo.haveRV === 0;
        });

        if (disponibilites.length === 0) {
            alert("Aucune heure disponible pour ce commercial à cette date.");
            return;
        }

        // Marquer qu'on est en mode affichage détaillé
        affichageCreneauxDetailles = true;

        // Créer ou mettre à jour la section des créneaux détaillés
        creerOuMettreAJourSectionCreneaux(nomCommercial, date, couleur);

        // Extraire les heures de début et de fin
        const dispo = disponibilites[0]; // On prend la première disponibilité
        const horaireParts = dispo.horaire.split('-');
        const heureDebut = horaireParts[0];
        const heureFin = horaireParts[1];

        // Générer des créneaux de 30 minutes
        const creneauxDetailles = genererCreneaux30Minutes(heureDebut, heureFin);

        // Générer le HTML pour les créneaux
        let html = '<div class="row">';

        // Vérifier si chaque créneau est disponible
        creneauxDetailles.forEach(function(creneau) {
            // Vérifier si le créneau est déjà réservé par quelqu'un d'autre
            const creneauOccupe = estCreneauOccupe(idCommercial, date, creneau);

            // Si le créneau n'est pas occupé, l'afficher
            if (!creneauOccupe) {
                html += genererCarteCreneau(idCommercial, nomCommercial, date, creneau);
            }
        });

        html += '</div>';

        // Mettre à jour le contenu des créneaux détaillés
        $('#listeCreneauxDetails').html(html);

        // Mettre à jour le compteur de sélection
        $('#nombreCreneauxSelectionnes').text(creneauxSelectionnes.length);

        // Afficher le bouton de validation s'il n'est pas déjà visible
        $('#btnValiderSelection').show();

        // Attacher l'événement de sélection aux créneaux
        $('.creneau-card').on('click', toggleSelectionCreneau);
    }

    // Créer ou mettre à jour la section des créneaux détaillés
    function creerOuMettreAJourSectionCreneaux(nomCommercial, date, couleur) {
        if ($('#sectionCreneauxDetailles').length === 0) {
            // Créer la section si elle n'existe pas
            const sectionHTML = '<div id="sectionCreneauxDetailles" class="mt-4">' +
                '<div class="card">' +
                '<div class="card-header" style="background-color: ' + couleur + '; color: white;">' +
                '<div class="row align-items-center">' +
                '<div class="col-md-8">' +
                '<h5 class="mb-0" id="titreCreneauxDetails">Heures disponibles - ' + nomCommercial + ' - ' + date +
                '</h5>' +
                '</div>' +
                '<div class="col-md-4 text-right" id="selectionInfoDetails">' +
                '<span class="badge badge-light p-2 d-flex align-items-center">' +
                '<i class="fas fa-check-circle mr-2 text-success"></i>' +
                '<span id="nombreCreneauxSelectionnes">0</span> créneau(x) sélectionné(s)' +
                '</span>' +
                '</div>' +
                '</div>' +
                '</div>' +
                '<div class="card-body" id="listeCreneauxDetails">' +
                '</div>' +
                '</div>' +
                '</div>';

            // Ajouter la section après la liste des créneaux
            $('#listeCreneaux').closest('.card').after(sectionHTML);
        } else {
            // Mettre à jour le titre de la section existante
            $('#titreCreneauxDetails').html('Heures disponibles - ' + nomCommercial + ' - ' + date);
            // Mettre à jour la couleur de l'en-tête
            $('#sectionCreneauxDetailles .card-header').css('background-color', couleur);
            // Afficher la section
            $('#sectionCreneauxDetailles').show();
        }
    }

    // Vérifier si un créneau est occupé
    function estCreneauOccupe(idCommercial, date, creneau) {
        return toutesLesDisponibilites.some(function(d) {
            if (d.idCommercial === idCommercial && d.date === date && d.haveRV === 1) {
                // Extraire les heures de début et de fin du créneau sélectionné
                const heuresCreneau = creneau.split(' - ');
                const heureDebutCreneau = heuresCreneau[0];
                const heureFinCreneau = heuresCreneau[1];

                // Extraire les heures de début et de fin de la disponibilité
                const heuresDisponibilite = d.horaire.split('-');
                const heureDebutDispo = heuresDisponibilite[0];
                const heureFinDispo = heuresDisponibilite[1];

                // Vérifier s'il y a un chevauchement entre le créneau et la réservation
                return !(convertirHeureEnMinutes(heureFinCreneau) <= convertirHeureEnMinutes(heureDebutDispo) ||
                    convertirHeureEnMinutes(heureDebutCreneau) >= convertirHeureEnMinutes(heureFinDispo));
            }
            return false;
        });
    }

    // Générer le HTML pour une carte de créneau
    function genererCarteCreneau(idCommercial, nomCommercial, date, creneau) {
        // Vérifier si ce créneau est déjà sélectionné par l'utilisateur actuel
        const isSelected = creneauxSelectionnes.some(function(c) {
            return c.commercial === nomCommercial &&
                c.date === date &&
                c.horaire === creneau;
        });

        const cardClass = isSelected ? 'bg-success text-white' : '';

        return '<div class="col-md-3 col-sm-6 mb-2">' +
            '<div class="card creneau-card ' + cardClass + '" ' +
            'data-commercial="' + nomCommercial + '" ' +
            'data-commercial-id="' + idCommercial + '" ' +
            'data-date="' + date + '" ' +
            'data-horaire="' + creneau + '">' +
            '<div class="card-body text-center py-2">' +
            '<h6 class="card-title mb-0">' + creneau + '</h6>' +
            '</div>' +
            '</div>' +
            '</div>';
    }

    // Fonctionnalité pour sélectionner/désélectionner un créneau
    function toggleSelectionCreneau() {
        const $this = $(this);
        const commercial = $this.data('commercial');
        const commercialId = $this.data('commercial-id');
        const date = $this.data('date');
        const horaire = $this.data('horaire');

        // Vérifier si ce créneau est déjà sélectionné
        const index = creneauxSelectionnes.findIndex(c =>
            c.commercial === commercial &&
            c.date === date &&
            c.horaire === horaire
        );

        // Si déjà sélectionné, le désélectionner
        if (index !== -1) {
            creneauxSelectionnes.splice(index, 1);
            $this.removeClass('bg-success text-white');
        }
        // Sinon, l'ajouter à la sélection
        else {
            creneauxSelectionnes.push({
                commercial,
                commercialId,
                date,
                horaire
            });
            $this.addClass('bg-success text-white');
        }

        // Mettre à jour le compteur de sélection
        $('#nombreCreneauxSelectionnes').text(creneauxSelectionnes.length);
    }

    // Ajouter cette fonction pour initialiser la modal
    function initialiserModal() {
        // Ajouter les écouteurs d'événements une seule fois
        $('#agendaModal').on('hidden.bs.modal', function() {
            // Réinitialiser les variables
            toutesLesDisponibilites = [];
            commerciaux = [];
            pageCommerciauxActuelle = 1;
            creneauxSelectionnes = [];
            affichageCreneauxDetailles = false;

            // Supprimer la section des créneaux détaillés
            $('#sectionCreneauxDetailles').remove();

            // Cacher le bouton de validation
            $('#btnValiderSelection').hide();
        });

        // Attacher l'écouteur d'événement au bouton Agenda
        $('#btnAgenda').off('click').on('click', afficherModalAgenda);
    }

    // Fonction pour générer des créneaux de 30 minutes
    function genererCreneaux30Minutes(heureDebut, heureFin) {
        const creneaux = [];

        // Convertir en minutes depuis minuit
        const debutMinutes = convertirHeureEnMinutes(heureDebut);
        const finMinutes = convertirHeureEnMinutes(heureFin);

        // Générer un créneau toutes les 30 minutes
        for (let temps = debutMinutes; temps < finMinutes; temps += DURÉE_CRÉNEAU_MIN) {
            const creneauDebut = convertirMinutesEnHeure(temps);
            const creneauFin = convertirMinutesEnHeure(temps + DURÉE_CRÉNEAU_MIN);

            creneaux.push(creneauDebut + ' - ' + creneauFin);
        }

        return creneaux;
    }

    // Fonction pour convertir une heure (HH:MM) en minutes depuis minuit
    function convertirHeureEnMinutes(heure) {
        const parties = heure.split(':');
        return parseInt(parties[0]) * 60 + parseInt(parties[1]);
    }

    // Fonction pour convertir des minutes depuis minuit en heure (HH:MM)
    function convertirMinutesEnHeure(minutes) {
        const heures = Math.floor(minutes / 60);
        const mins = minutes % 60;
        return padZero(heures) + ':' + padZero(mins);
    }

    // Fonction pour ajouter un zéro devant un nombre < 10
    function padZero(nombre) {
        return (nombre < 10) ? '0' + nombre : nombre;
    }
</script>

<style>
    /* Contact list redesign */
    .contact-page-header h2 {
        color: #0A1F44;
        font-weight: 700;
        letter-spacing: 0.01em;
    }

    .contact-page-header h2 i {
        color: #0A1F44;
    }

    .contact-page-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .contact-filters-panel {
        border-radius: 14px;
        margin-bottom: 18px;
    }

    .contact-filter-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-top: 10px;
    }

    .contact-advanced-filter-btn {
        white-space: nowrap;
    }

    .contact-table-card {
        border-radius: 14px;
        overflow: hidden;
    }

    .contact-table-card .contact-table-header {
        background: #ffffff !important;
        border-bottom: 1px solid #d9e4f0;
        padding: 16px 18px;
    }

    .contact-table-card .contact-table-header #titre {
        color: #0A1F44;
        font-size: 1.35rem;
        letter-spacing: 0.01em;
    }

    .contact-table-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .contact-filters-panel label {
        color: #5f6b7a;
    }

    .contact-filters-panel .form-control,
    .contact-table-card .form-control {
        min-height: 38px;
    }

    .contact-filters-panel .btn-outline-primary,
    .contact-page-actions .btn-primary {
        border-color: #0A1F44;
    }

    .contact-page-actions .btn-primary,
    .contact-filters-panel .btn-outline-primary:hover,
    .contact-filters-panel .btn-outline-primary:focus {
        background-color: #0A1F44;
        border-color: #0A1F44;
    }

    .contact-filters-panel .btn-outline-primary {
        color: #0A1F44;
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

    @media (max-width: 991.98px) {

        .contact-page-actions,
        .contact-table-actions {
            justify-content: flex-start;
        }

        .contact-table-card .contact-table-header {
            padding: 14px;
        }
    }

    @media (max-width: 767.98px) {
        .contact-table-card .contact-table-header #titre {
            font-size: 1.15rem;
        }

        .contact-filter-actions .btn,
        .contact-page-actions .btn,
        .contact-table-actions .btn {
            width: 100%;
        }
    }

    #agendaModal.show {
        background-color: rgba(0, 0, 0, 0.5);
    }

    /* Styles généraux */
    body {
        font-family: 'Segoe UI', Arial, sans-serif;
    }

    /* Cartes */
    .card {
        transition: all 0.2s ease;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        border-radius: 6px;
        overflow: hidden;
    }

    .card:hover {
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
    }

    .card-header {
        font-weight: 600;
        padding: 12px 15px;
    }

    .card-body {
        padding: 15px;
    }

    /* Cartes de commercial */
    .col-md-2-4 .card {
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .col-md-2-4 .card .card-body {
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    .col-md-2-4 .card .btn {
        margin-top: auto;
    }

    /* Cartes de créneaux */
    .creneau-card {
        cursor: pointer;
        border: 1px solid #dee2e6;
        border-radius: 5px;
        transition: all 0.2s ease;
    }

    .creneau-card:hover:not(.bg-success) {
        background-color: #f8f9fa;
        border-color: #007bff;
    }

    .creneau-card.bg-success {
        background-color: #28a745 !important;
        border-color: #28a745;
    }

    .creneau-card .card-body {
        padding: 10px;
    }

    /* Boutons */
    .btn {
        border-radius: 4px;
        transition: all 0.2s ease;
    }

    .btn-primary {
        background-color: #007bff;
        border-color: #007bff;
    }

    .btn-primary:hover {
        background-color: #0069d9;
        border-color: #0062cc;
    }

    .btn-success {
        background-color: #28a745;
        border-color: #28a745;
    }

    .btn-success:hover {
        background-color: #218838;
        border-color: #1e7e34;
    }

    .btn-info {
        background-color: #17a2b8;
        border-color: #17a2b8;
    }

    .btn-info:hover {
        background-color: #138496;
        border-color: #117a8b;
    }

    .btn-secondary {
        background-color: #6c757d;
        border-color: #6c757d;
    }

    .btn-secondary:hover {
        background-color: #5a6268;
        border-color: #545b62;
    }

    .btn-warning {
        background-color: #ffc107;
        border-color: #ffc107;
    }

    .btn-warning:hover {
        background-color: #e0a800;
        border-color: #d39e00;
    }

    /* Modal */
    .modal-content {
        border-radius: 6px;
        overflow: hidden;
    }

    .modal-header {
        padding: 12px 15px;
    }

    .modal-body {
        padding: 15px;
    }

    .modal-footer {
        padding: 12px 15px;
    }

    /* Formulaires */
    .form-control {
        border-radius: 4px;
        border: 1px solid #ddd;
        padding: 8px 12px;
    }

    .form-control:focus {
        border-color: #80bdff;
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    }

    .form-group label {
        font-weight: 500;
        margin-bottom: 5px;
    }
</style>