<?php
$statusTabs = [
    'attente' => [
        'label' => 'En attente',
        'color' => '#dc3545',
        'textColor' => '#ffffff',
        'matches' => ['3', 'en attente', 'attente', 'rouge']
    ],
    'prospection' => [
        'label' => 'Prospection active',
        'color' => '#28a745',
        'textColor' => '#ffffff',
        'matches' => ['1', 'prospection active', 'prospection_active', 'prospection', 'vert']
    ],
    'preparation' => [
        'label' => 'Préparation des votes',
        'color' => '#ffc107',
        'textColor' => '#1f1f1f',
        'matches' => ['2', 'préparation des votes', 'preparation des votes', 'preparation_votes', 'jaune']
    ],
    'validee' => [
        'label' => 'Réunion validée',
        'color' => '#007bff',
        'textColor' => '#ffffff',
        'matches' => ['4', 'réunion validée', 'reunion validée', 'reunion valider', 'bleu']
    ],
    'terminee' => [
        'label' => 'Réunion terminée',
        'color' => '#212529',
        'textColor' => '#ffffff',
        'matches' => ['5', 'réunion terminée', 'reunion terminée', 'terminee', 'terminée', 'noir']
    ],
    'all' => [
        'label' => 'Tous',
        'color' => '#ff69b4',
        'textColor' => '#ffffff',
        'matches' => []
    ],
];

$statusCodeToKey = [
    '0' => 'attente',
    '1' => 'prospection',
    '2' => 'preparation',
    '3' => 'validee',
    '4' => 'terminee',
];

$statusOrder = ['attente', 'prospection', 'preparation',  'validee', 'terminee', 'all'];

$detailImmeubleBaseUrl = URLROOT . '/CampagneCb/detailImmeuble/';
$userConnected = $_SESSION["connectedUser"];

$userRole = $userConnected->idRole ?? null;
$isTeleoperateur = ($userRole == 12);
$idTeleoperateur = $isTeleoperateur ? ($userConnected->idContact ?? null) : null;

?>
<input type="hidden" name="URLROOT" id="URLROOT" value="<?= URLROOT ?>">

<div class="section-title">
    <div class="row">
        <div class="col-md-6">
            <h2><span><i class="fas fa-building" style="color: #0A1F44 "></i></span> GESTION DES IMMEUBLES</h2>
        </div>
    </div>
</div>

<div class="card mb-3 border-0 shadow-sm immeuble-filters-panel">
    <div class="card-body py-3">
        <div class="status-tabs-wrapper">
            <ul class="nav nav-pills status-tabs mb-0">
                <?php foreach ($statusOrder as $index => $key): ?>
                    <?php $tab = $statusTabs[$key]; ?>
                    <li class="nav-item" style="cursor: pointer;">
                        <a class="nav-link status-tab <?= $key === 'all' ? 'active' : '' ?>" data-status-key="<?= $key ?>"
                            style="background-color: <?= $tab['color'] ?>; color: <?= $tab['textColor'] ?>;">
                            <?= $tab['label'] ?>
                            <span class="badge badge-dark ml-2" id="badge-<?= $key ?>">0</span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="row mt-3 align-items-end immeuble-main-filters">
            <div class="col-xl-5 col-lg-5 col-md-6 mb-2">
                <label class="small text-muted font-weight-bold mb-1">Recherche rapide</label>
                <input type="text" id="quickSearchImmeuble" class="form-control" autocomplete="off"
                    placeholder="Adresse, immeuble, immatriculation, téléopérateur">
            </div>
            <div class="col-xl-2 col-lg-2 col-md-6 mb-2">
                <label class="small text-muted font-weight-bold mb-1">Code postal</label>
                <input type="text" id="codePostalFilter" class="form-control" maxlength="10" autocomplete="off"
                    list="codePostalSuggestions" placeholder="92000">
                <datalist id="codePostalSuggestions"></datalist>
            </div>
            <div class="col-xl-2 col-lg-2 col-md-6 mb-2">
                <label class="small text-muted font-weight-bold mb-1">Ville</label>
                <input type="text" id="villeFilter" class="form-control" autocomplete="off" list="villeSuggestions"
                    placeholder="Colombes">
                <datalist id="villeSuggestions"></datalist>
            </div>
            <div class="col-xl-3 col-lg-3 col-md-6 mb-2">
                <label class="small text-muted font-weight-bold mb-1">Arrêtés / type</label>
                <select id="arreteFilter" class="form-control">
                    <option value="">Tous les immeubles</option>
                    <option value="__WITHOUT__">Immeubles sans arrêté</option>
                    <option value="__WITH__">Immeubles avec arrêté</option>
                    <optgroup label="Type d'arrêté">
                        <option value="EVACUATION">Évacuation</option>
                        <option value="INSALUBRITE">Insalubrité</option>
                        <option value="INTERDICTION_OCCUPER">Interdiction d'occuper</option>
                        <option value="MISE_EN_DEMEURE">Mise en demeure</option>
                        <option value="MISE_EN_SECURITE">Mise en sécurité</option>
                        <option value="PERIL_IMMINENT">Péril imminent</option>
                    </optgroup>
                </select>
            </div>
        </div>

        <div class="immeuble-toolbar-actions">
            <button type="button" class="btn btn-outline-primary btn-sm" data-toggle="collapse"
                data-target="#immeubleCompactFilters" aria-expanded="false" aria-controls="immeubleCompactFilters">
                <i class="fas fa-sliders-h"></i> Plus de filtres
            </button>
            <button type="button" class="btn btn-light btn-sm border" id="resetImmeubleFilters">
                <i class="fas fa-undo-alt"></i> Réinitialiser
            </button>
            <button type="button" class="btn btn-warning btn-sm" id="btnPhase4ImmeublesSelected"
                title="Lancer l'enrichissement contact sur les immeubles cochés">
                <i class="fas fa-user-secret"></i> Enrichissement contact (sélection)
                <span class="spinner-border spinner-border-sm ml-1 d-none" role="status" aria-hidden="true"></span>
            </button>
            <button type="button" class="btn btn-outline-warning btn-sm" id="btnPhase4GlobalImmeubles"
                title="Lancer l'enrichissement contact sur tous les immeubles (traitement global)">
                <i class="fas fa-globe"></i> Enrichissement contact global
                <span class="spinner-border spinner-border-sm ml-1 d-none" role="status" aria-hidden="true"></span>
            </button>
            <button type="button" class="btn btn-danger btn-sm d-none" id="btnPhase4StopImm">
                <i class="fas fa-stop-circle"></i> Arrêter
                <span class="spinner-border spinner-border-sm ml-1 d-none" role="status" aria-hidden="true"></span>
            </button>
        </div>

        <div class="collapse" id="immeubleCompactFilters">
            <div class="row mt-2">
                <div class="col-xl-2 col-lg-2 col-md-4 mb-2">
                    <label class="small text-muted font-weight-bold mb-1">Département</label>
                    <input type="text" id="departementFilter" class="form-control" maxlength="3" autocomplete="off"
                        placeholder="75">
                </div>
                <div class="col-xl-4 col-lg-4 col-md-8 mb-2">
                    <label class="small text-muted font-weight-bold mb-1">Téléopérateur</label>
                    <input type="text" id="teleoperateurFilter" class="form-control" autocomplete="off"
                        placeholder="Nom / prénom">
                </div>
                <div class="col-xl-4 col-lg-4 col-md-6 mb-2">
                    <label class="small text-muted font-weight-bold mb-1">N° immatriculation</label>
                    <input type="text" id="numeroImmatriculationFilter" class="form-control" autocomplete="off"
                        placeholder="Immatriculation">
                </div>
                <div class="col-xl-1 col-lg-1 col-md-3 col-6 mb-2">
                    <label class="small text-muted font-weight-bold mb-1">Lots min.</label>
                    <input type="number" id="nbLotsMin" min="0" step="1" class="form-control" placeholder="0">
                </div>
                <div class="col-xl-1 col-lg-1 col-md-3 col-6 mb-2">
                    <label class="small text-muted font-weight-bold mb-1">Lots max.</label>
                    <input type="number" id="nbLotsMax" min="0" step="1" class="form-control" placeholder="999">
                </div>
            </div>

            <div class="row mt-1 align-items-start">
                <div class="col-lg-3 col-md-4 mb-2">
                    <a onclick="displayAvancedFilter('wbccgroup_immeuble')" class="btn btn-warning btn-sm btn-block">
                        <i class="fas fa-filter"></i> Filtres avancés
                    </a>
                </div>
                <div class="col-lg-9 col-md-8">
                    <div class="card shadow-sm border-0 mb-2" id="divAvancedFilter" style="display:none"></div>
                </div>
            </div>
        </div>

        <div id="immeubleActiveFilters" class="immeuble-filter-summary d-none"></div>

        <!-- Bandeau enrichissement contact en cours -->
        <div id="phase4BannerImm" class="alert alert-warning mt-2 mb-0 py-2 d-none" role="alert"
            style="border-left:4px solid #e67e22;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="spinner-border spinner-border-sm mr-2 text-warning" role="status"></span>
                    <strong>Enrichissement contact en cours</strong> —
                    <span id="phase4BannerImmText" class="text-muted"></span>
                    <br>
                    <small id="phase4BannerImmProgress" class="text-muted font-italic"></small>
                </div>
                <div>
                    <span class="badge badge-warning text-dark px-2 py-1">EN COURS</span>
                </div>
            </div>
        </div>
        <!-- Résultat enrichissement contact -->
        <div id="phase4ResultImm" class="mt-2 d-none">
            <div class="alert mb-0" role="alert" id="phase4ResultImmInner">
                <div class="d-flex align-items-start justify-content-between flex-wrap">
                    <div>
                        <div><strong id="phase4ResultImmTitle">Enrichissement contact</strong> — <span
                                id="phase4ResultImmState"></span></div>
                        <small id="phase4ResultImmDetail" class="text-muted"></small>
                    </div>
                    <div>
                        <span id="phase4ResultImmBadge" class="badge badge-secondary">-</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow mb-4">
    <div class="card-header immeuble-table-header">
        <div class="row align-items-center">
            <div class="col-md-8 col-12">
                <h2 class="font-weight-bold mb-0" id="titre">
                    Liste des immeubles
                </h2>
            </div>
            <div class="col-md-4 col-12 text-md-right mt-2 mt-md-0">
                <button hidden class="btn btn-success btn-sm" type="button" id="btnEnvoiMailImmeuble"
                    onclick="onClickSendMailImmeuble()">
                    <i class="fas fa-envelope"></i> Envoyer
                </button>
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
                                <input type="checkbox" class="form-control" name="checkAllImmeuble"
                                    id="checkAllImmeuble" onclick="onCheckAllImmeuble()">
                            </th>
                            <th>Actions</th>
                            <th>#</th>
                            <th>Adresse</th>
                            <th>Code Postal</th>
                            <th>Ville</th>
                            <th>Nom immeuble</th>
                            <th>Département</th>
                            <th>État Prospect.</th>
                            <th>Numéro d'immatriculation</th>
                            <th>Nombre de lots</th>
                            <th>Nombre d'arrêtés</th>
                            <th>Téléopérateur</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTypeEnvoiImmeuble" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Type de destinataires</h5>
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
                    style="font-size:28px; color:red; border: none !important; padding: 0px;"></button>
            </div>
            <div class="modal-body text-center">
                <p style="font-size: 16px; font-weight: 600; margin-bottom: 20px;">
                    Voulez-vous envoyer aux destinataires <strong>copro</strong> ou <strong>non copro</strong> ?
                </p>

                <div class="d-flex justify-content-center flex-wrap">
                    <button type="button" class="btn btn-primary m-2" onclick="submitImmeubleMailChoice('copro')">
                        Copropriétaire
                    </button>
                    <button type="button" class="btn btn-warning m-2" onclick="submitImmeubleMailChoice('non_copro')">
                        Autres occupants
                    </button>
                    <button type="button" class="btn btn-danger m-2" onclick="submitImmeubleMailChoice('tous')">
                        Tous
                    </button>
                </div>
            </div>
            <div class="modal-footer">
                <a href="javascript:void(0)" data-dismiss="modal" aria-label="Close"
                    class="btn btn-secondary">Fermer</a>
            </div>
        </div>
    </div>
</div>

<script src="<?= URLROOT ?>/public/assets/js/advanced-filter.js"></script>
<script type="text/javascript">
    const URLROOT = '<?= URLROOT ?>';
    const STATUS_TABS = <?= json_encode($statusTabs, JSON_UNESCAPED_UNICODE) ?>;
    const STATUS_CODE_TO_KEY = <?= json_encode($statusCodeToKey, JSON_UNESCAPED_UNICODE) ?>;
    const STATUS_FALLBACK_FIELDS = ['etatCampagne', 'etat', 'etatImmeuble', 'statut'];
    const DETAIL_IMMEUBLE_BASE_URL = '<?= $detailImmeubleBaseUrl ?>';
    const LIST_TELEOPERATEUR_ID = <?= json_encode($idTeleoperateur ? (string)$idTeleoperateur : '') ?>;
    const IMMEUBLE_LIST_AJAX_URL =
        '<?= URLROOT ?>/public/json/campagne_cabinet_bruno/CampagneCb.php?action=listImmeublesDataTable<?= $isTeleoperateur && $idTeleoperateur ? '&idTeleoperateur=' . urlencode($idTeleoperateur) : '' ?>';
    const IMMEUBLE_STATUS_COUNTS_URL =
        '<?= URLROOT ?>/public/json/campagne_cabinet_bruno/CampagneCb.php?action=getImmeubleStatusCounts<?= $isTeleoperateur && $idTeleoperateur ? '&idTeleoperateur=' . urlencode($idTeleoperateur) : '' ?>';
    const IMMEUBLE_ROW_COUNTS_URL =
        '<?= URLROOT ?>/public/json/campagne_cabinet_bruno/CampagneCb.php?action=getImmeubleCountsByIds';
    const IMMEUBLE_AUTOCOMPLETE_URL =
        '<?= URLROOT ?>/public/json/campagne_cabinet_bruno/CampagneCb.php?action=getImmeubleAutocomplete';
    const PHASE4_IMMEUBLE_URL = '<?= URLROOT ?>/public/json/arrete/arrete.php?action=runPhase4ForImmeuble';
    const PHASE4_GLOBAL_IMMEUBLES_URL = '<?= URLROOT ?>/public/json/arrete/arrete.php?action=runPhase4GlobalImmeubles';
    const STATUS_URL_IMM = '<?= URLROOT ?>/public/json/arrete/arrete.php?action=getScrapingStatus';
    const CANCEL_URL_IMM = '<?= URLROOT ?>/public/json/arrete/arrete.php?action=cancelScraping';
    const ROW_ARRETES_PLACEHOLDER =
        '<span class="immeuble-count-placeholder"><span class="spinner-border spinner-border-sm text-secondary" role="status" aria-hidden="true"></span></span>';
    const FILTER_INPUT_DEBOUNCE = 450;
    const AUTOCOMPLETE_INPUT_DEBOUNCE = 220;
    const AUTOCOMPLETE_MIN_CHARS = 2;
    const AUTOCOMPLETE_MAX_ITEMS = 12;
    const ARRETE_FILTER_WITH_VALUE = '__WITH__';
    const ARRETE_FILTER_WITHOUT_VALUE = '__WITHOUT__';

    let activeStatusKey = 'all';
    let statusCountsRequest = null;
    let rowCountsRequest = null;
    let lastStatusCountsSignature = '';
    let filterReloadTimer = null;
    let immeubleTableInstance = null;
    const autocompleteRequests = {
        ville: null,
        codePostal: null
    };
    const autocompleteTimers = {
        ville: null,
        codePostal: null
    };
    const autocompleteCache = {};

    function applyFilters() {
        if (typeof window.updateFilterSummary === 'function') {
            window.updateFilterSummary();
        }

        renderActiveFiltersSummary();

        if ($.fn.DataTable.isDataTable('#tabledata')) {
            syncQuickSearchToTable($('#tabledata').DataTable());
            $('#tabledata').DataTable().ajax.reload(null, true);
        }

        const legacySummary = document.getElementById('filter-summary');
        if (legacySummary) {
            legacySummary.classList.add('d-none');
        }
    }

    const normalizeCoordinate = (value) => {
        if (value === undefined || value === null) {
            return '';
        }
        const normalized = value.toString().trim();
        return normalized === '' ? '' : normalized;
    };

    const getRowValue = (row, key) => {
        if (!row || row[key] === undefined || row[key] === null) {
            return '';
        }
        return row[key];
    };

    const buildImmeubleAddressQuery = (row) => {
        return [getRowValue(row, 'adresse'), getRowValue(row, 'codePostal'), getRowValue(row, 'ville')]
            .map(value => (value === undefined || value === null ? '' : value.toString().trim()))
            .filter(Boolean)
            .join(' ')
            .trim();
    };

    const buildImmeubleMapUrl = (row) => {
        const lat = normalizeCoordinate(getRowValue(row, 'latitude') || getRowValue(row, 'lat'));
        const lng = normalizeCoordinate(getRowValue(row, 'longitude') || getRowValue(row, 'lng'));
        if (lat && lng) {
            return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(lat + ',' + lng)}`;
        }

        const query = buildImmeubleAddressQuery(row);
        return query ? `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(query)}` : '#';
    };

    const buildImmeubleStreetViewUrl = (row) => {
        const lat = normalizeCoordinate(getRowValue(row, 'latitude') || getRowValue(row, 'lat'));
        const lng = normalizeCoordinate(getRowValue(row, 'longitude') || getRowValue(row, 'lng'));
        if (lat && lng) {
            return `https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=${encodeURIComponent(lat + ',' + lng)}`;
        }

        const query = buildImmeubleAddressQuery(row);
        return query ? `https://www.google.com/maps?q=${encodeURIComponent(query)}&layer=c` : '#';
    };

    function getSelectedImmeubleIds() {
        const ids = [];
        document.querySelectorAll('input[name="checkOneImmeuble"]:checked').forEach(function(el) {
            if (el.value) {
                ids.push(el.value);
            }
        });
        return ids;
    }

    function updateImmeubleSendButton() {
        const selected = getSelectedImmeubleIds();
        const btn = document.getElementById('btnEnvoiMailImmeuble');
        const checkAll = document.getElementById('checkAllImmeuble');
        const allCheckboxes = document.querySelectorAll('input[name="checkOneImmeuble"]');

        if (selected.length > 0) {
            btn.removeAttribute('hidden');
            btn.innerHTML = "<i class='fas fa-envelope'></i> Envoyer (" + selected.length + ")";
        } else {
            btn.setAttribute('hidden', 'hidden');
            btn.innerHTML = "<i class='fas fa-envelope'></i> Envoyer";
        }

        if (checkAll) {
            let allChecked = allCheckboxes.length > 0;
            allCheckboxes.forEach(function(el) {
                if (!el.checked) {
                    allChecked = false;
                }
            });
            checkAll.checked = allChecked;
        }
    }

    function onCheckAllImmeuble() {
        const checkAll = document.getElementById('checkAllImmeuble');
        const checked = checkAll.checked;

        document.querySelectorAll('input[name="checkOneImmeuble"]').forEach(function(el) {
            el.checked = checked;
        });

        updateImmeubleSendButton();
    }

    function onCheckOneImmeuble() {
        updateImmeubleSendButton();
    }

    function onClickSendMailImmeuble() {
        const selected = getSelectedImmeubleIds();

        if (!selected.length) {
            alert("Veuillez sélectionner au moins un immeuble.");
            return;
        }

        $('#modalTypeEnvoiImmeuble').modal('show');
    }

    function submitImmeubleMailChoice(coproMode) {
        const selected = getSelectedImmeubleIds();

        if (!selected.length) {
            alert("Veuillez sélectionner au moins un immeuble.");
            return;
        }

        $.ajax({
            url: '<?= URLROOT ?>/public/json/campagne_cabinet_bruno/CampagneCb.php?action=getImmeubleMailRecipients',
            method: 'POST',
            traditional: true,
            dataType: 'json',
            data: {
                "immeubleIds[]": selected,
                'mode': coproMode
            },
            beforeSend: function() {
                $('#modalTypeEnvoiImmeuble button').prop('disabled', true);
            },
            success: function(response) {
                if (!response || !response.length) {
                    alert((response && response.message) ? response.message : "Aucune adresse email trouvée.");
                    return;
                }

                const form = document.createElement("form");
                form.method = "POST";
                form.action = "<?= URLROOT . "/Ticket/contacts" ?>";

                response.forEach(function(value) {
                    const input = document.createElement("input");
                    input.type = "hidden";
                    input.name = "emailChecked[]";
                    input.value = value;
                    form.appendChild(input);
                });

                const inputSeparate = document.createElement("input");
                inputSeparate.type = "hidden";
                inputSeparate.name = "ifSeparateSend";
                inputSeparate.value = "1";
                form.appendChild(inputSeparate);

                const inputContextType = document.createElement("input");
                inputContextType.type = "hidden";
                inputContextType.name = "contextType";
                inputContextType.value = "immeuble";
                form.appendChild(inputContextType);

                const inputContextId = document.createElement("input");
                inputContextId.type = "hidden";
                inputContextId.name = "contextId";
                inputContextId.value = response.contextId || "";
                form.appendChild(inputContextId);

                const inputContextAdresse = document.createElement("input");
                inputContextAdresse.type = "hidden";
                inputContextAdresse.name = "contextIdadresse";
                inputContextAdresse.value = (response || []).join(',');
                form.appendChild(inputContextAdresse);

                document.body.appendChild(form);
                form.submit();
            },
            error: function(xhr) {
                console.log(xhr.responseText);
                alert("Une erreur est survenue lors de la récupération des destinataires.");
            },
            complete: function() {
                $('#modalTypeEnvoiImmeuble button').prop('disabled', false);
                $('#modalTypeEnvoiImmeuble').modal('hide');
            }
        });
    }

    const escapeHtml = (value) => {
        if (value === undefined || value === null) {
            return '';
        }
        return value
            .toString()
            .replace(/[&<>"']/g, function(char) {
                const entityMap = {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;'
                };
                return entityMap[char] || char;
            });
    };

    const normalizeStatusKey = (rawValue) => {
        const value = (rawValue ?? '').toString().trim().toLowerCase();
        if (!value) {
            return 'all';
        }
        return Object.entries(STATUS_TABS).reduce((acc, [key, tab]) => {
            if (acc !== 'all') {
                return acc;
            }
            if (!Array.isArray(tab.matches)) {
                return acc;
            }
            const hasMatch = tab.matches.some(match => value === match.toString().trim().toLowerCase());
            return hasMatch ? key : acc;
        }, 'all');
    };

    const getStatusKeyFromCode = (code) => {
        if (code === undefined || code === null) {
            return null;
        }
        const normalized = code.toString().trim();
        return Object.prototype.hasOwnProperty.call(STATUS_CODE_TO_KEY, normalized) ?
            STATUS_CODE_TO_KEY[normalized] :
            null;
    };

    const extractFallbackRawStatus = (value) => {
        if (typeof value === 'string') {
            return value;
        }
        if (!value || typeof value !== 'object') {
            return '';
        }
        for (const field of STATUS_FALLBACK_FIELDS) {
            const candidate = value[field];
            if (candidate !== undefined && candidate !== null && candidate !== '') {
                return candidate;
            }
        }
        return '';
    };

    const resolveStatusInfo = (value) => {
        const code = value && typeof value === 'object' ?
            (value.statusCampagneCB ?? value.statuscampagnecb) :
            value;
        const keyFromCode = getStatusKeyFromCode(code);
        if (keyFromCode) {
            const tab = STATUS_TABS[keyFromCode] || {};
            return {
                key: keyFromCode,
                label: tab.label || 'Non défini',
                color: tab.color || '#6c757d',
                textColor: tab.textColor || '#ffffff'
            };
        }

        const raw = extractFallbackRawStatus(value);
        const fallbackKey = normalizeStatusKey(raw);
        const tab = STATUS_TABS[fallbackKey] || {};
        return {
            key: fallbackKey,
            label: tab.label || (raw || 'Non défini'),
            color: tab.color || '#6c757d',
            textColor: tab.textColor || '#ffffff'
        };
    };

    const renderStatusBadge = (statusInfo) => {
        return `<span class="badge status-badge" data-status-key="${statusInfo.key}" style="background-color:${statusInfo.color}; color:${statusInfo.textColor};">${statusInfo.label}</span>`;
    };

    const getFilterColumnMeta = (columnName) => {
        const columnsMeta = Array.isArray(window.tableColumns) ? window.tableColumns : [];
        return columnsMeta.find(column => column.name === columnName) || null;
    };

    const collectAdvancedFilters = () => {
        const filterRows = document.querySelectorAll('.filter-row');
        const filters = [];

        filterRows.forEach(row => {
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
    };

    const getQuickSearchValue = () => ($('#quickSearchImmeuble').val() || '').toString().trim();

    const resolveArreteFilterState = (selectedValue) => {
        const arreteFilter = (selectedValue || '').toString().trim();

        if (arreteFilter === ARRETE_FILTER_WITH_VALUE) {
            return {
                arreteFilter,
                typeArreteFilter: '',
                arretesFilter: 'with'
            };
        }

        if (arreteFilter === ARRETE_FILTER_WITHOUT_VALUE) {
            return {
                arreteFilter,
                typeArreteFilter: '',
                arretesFilter: 'without'
            };
        }

        return {
            arreteFilter,
            typeArreteFilter: arreteFilter,
            arretesFilter: ''
        };
    };

    const resolveSavedArreteFilter = (savedFilters = {}) => {
        const explicitArreteFilter = (savedFilters.arreteFilter || '').toString().trim();
        if (explicitArreteFilter) {
            return explicitArreteFilter;
        }

        const legacyTypeArreteFilter = (savedFilters.typeArreteFilter || '').toString().trim();
        if (legacyTypeArreteFilter) {
            return legacyTypeArreteFilter;
        }

        const legacyArretesFilter = (savedFilters.arretesFilter || '').toString().trim().toLowerCase();
        if (legacyArretesFilter === 'with') {
            return ARRETE_FILTER_WITH_VALUE;
        }

        if (legacyArretesFilter === 'without') {
            return ARRETE_FILTER_WITHOUT_VALUE;
        }

        return '';
    };

    const collectSimpleFilters = () => ({
        ...resolveArreteFilterState($('#arreteFilter').val()),
        departementFilter: ($('#departementFilter').val() || '').toString().trim(),
        villeFilter: ($('#villeFilter').val() || '').toString().trim(),
        codePostalFilter: ($('#codePostalFilter').val() || '').toString().trim(),
        teleoperateurFilter: ($('#teleoperateurFilter').val() || '').toString().trim(),
        numeroImmatriculationFilter: ($('#numeroImmatriculationFilter').val() || '').toString().trim(),
        nbLotsMin: ($('#nbLotsMin').val() || '').toString().trim(),
        nbLotsMax: ($('#nbLotsMax').val() || '').toString().trim()
    });

    const hydrateSimpleFilters = (savedFilters = {}) => {
        $('#arreteFilter').val(resolveSavedArreteFilter(savedFilters));
        $('#departementFilter').val(savedFilters.departementFilter || '');
        $('#villeFilter').val(savedFilters.villeFilter || '');
        $('#codePostalFilter').val(savedFilters.codePostalFilter || '');
        $('#teleoperateurFilter').val(savedFilters.teleoperateurFilter || '');
        $('#numeroImmatriculationFilter').val(savedFilters.numeroImmatriculationFilter || '');
        $('#nbLotsMin').val(savedFilters.nbLotsMin || '');
        $('#nbLotsMax').val(savedFilters.nbLotsMax || '');
    };

    const getAutocompleteDependencies = (field) => {
        if (field === 'ville') {
            return {
                codePostalFilter: ($('#codePostalFilter').val() || '').toString().trim(),
                villeFilter: ''
            };
        }

        return {
            codePostalFilter: '',
            villeFilter: ($('#villeFilter').val() || '').toString().trim()
        };
    };

    const getAutocompleteDatalistId = (field) => field === 'ville' ? 'villeSuggestions' : 'codePostalSuggestions';

    const populateAutocompleteOptions = (field, items = []) => {
        const datalist = document.getElementById(getAutocompleteDatalistId(field));
        if (!datalist) {
            return;
        }

        datalist.innerHTML = '';
        (items || []).forEach((item) => {
            const value = (item || '').toString().trim();
            if (!value) {
                return;
            }

            const option = document.createElement('option');
            option.value = value;
            datalist.appendChild(option);
        });
    };

    const clearAutocompleteOptions = (field) => {
        populateAutocompleteOptions(field, []);
    };

    const buildAutocompleteCacheKey = (field, term, dependencies) => {
        return [
            field,
            term,
            dependencies.codePostalFilter || '',
            dependencies.villeFilter || '',
            LIST_TELEOPERATEUR_ID || ''
        ].join('|');
    };

    const requestImmeubleAutocomplete = (field) => {
        const $input = field === 'ville' ? $('#villeFilter') : $('#codePostalFilter');
        const term = ($input.val() || '').toString().trim();
        const dependencies = getAutocompleteDependencies(field);
        const dependencyValue = field === 'ville' ? dependencies.codePostalFilter : dependencies.villeFilter;
        const shouldSearch = term.length >= AUTOCOMPLETE_MIN_CHARS || dependencyValue.length >= AUTOCOMPLETE_MIN_CHARS;

        if (!shouldSearch) {
            clearAutocompleteOptions(field);
            return;
        }

        const cacheKey = buildAutocompleteCacheKey(field, term, dependencies);
        if (Object.prototype.hasOwnProperty.call(autocompleteCache, cacheKey)) {
            populateAutocompleteOptions(field, autocompleteCache[cacheKey]);
            return;
        }

        if (autocompleteRequests[field] && autocompleteRequests[field].readyState !== 4) {
            autocompleteRequests[field].abort();
        }

        const requestData = {
            field: field,
            term: term,
            limit: AUTOCOMPLETE_MAX_ITEMS,
            ...dependencies
        };

        if (LIST_TELEOPERATEUR_ID) {
            requestData.idTeleoperateur = LIST_TELEOPERATEUR_ID;
        }

        autocompleteRequests[field] = $.ajax({
            url: IMMEUBLE_AUTOCOMPLETE_URL,
            type: 'GET',
            dataType: 'json',
            data: requestData,
            success: function(response) {
                const items = response && Array.isArray(response.items) ? response.items : [];
                autocompleteCache[cacheKey] = items;
                populateAutocompleteOptions(field, items);
            },
            error: function(xhr, status) {
                if (status === 'abort') {
                    return;
                }

                console.log('Erreur auto-complétion immeubles', xhr.responseText || xhr);
                clearAutocompleteOptions(field);
            }
        });
    };

    const scheduleAutocomplete = (field, immediate = false) => {
        clearTimeout(autocompleteTimers[field]);

        if (immediate) {
            requestImmeubleAutocomplete(field);
            return;
        }

        autocompleteTimers[field] = setTimeout(function() {
            requestImmeubleAutocomplete(field);
        }, AUTOCOMPLETE_INPUT_DEBOUNCE);
    };


    const getImmeubleListAjaxState = (table) => {
        const state = {
            search: table ? (table.search() || '') : getQuickSearchValue(),
            ...collectSimpleFilters(),
            filters: collectAdvancedFilters()
        };

        if (LIST_TELEOPERATEUR_ID) {
            state.idTeleoperateur = LIST_TELEOPERATEUR_ID;
        }

        return state;
    };

    const getActiveFilterChips = () => {
        const chips = [];
        const simpleFilters = collectSimpleFilters();
        const quickSearch = getQuickSearchValue();
        const advancedCount = collectAdvancedFilters().length;

        if (activeStatusKey !== 'all' && STATUS_TABS[activeStatusKey]) {
            chips.push(`Statut : ${STATUS_TABS[activeStatusKey].label}`);
        }

        if (quickSearch) {
            chips.push(`Recherche : ${escapeHtml(quickSearch)}`);
        }

        if (simpleFilters.arreteFilter) {
            const arreteLabel = $('#arreteFilter option:selected').text() || simpleFilters.arreteFilter;
            chips.push(`Arrêtés : ${escapeHtml(arreteLabel)}`);
        }

        if (simpleFilters.departementFilter) {
            chips.push(`Dépt. : ${escapeHtml(simpleFilters.departementFilter)}`);
        }

        if (simpleFilters.villeFilter) {
            chips.push(`Ville : ${escapeHtml(simpleFilters.villeFilter)}`);
        }

        if (simpleFilters.codePostalFilter) {
            chips.push(`CP : ${escapeHtml(simpleFilters.codePostalFilter)}`);
        }

        if (simpleFilters.teleoperateurFilter) {
            chips.push(`Téléopérateur : ${escapeHtml(simpleFilters.teleoperateurFilter)}`);
        }

        if (simpleFilters.numeroImmatriculationFilter) {
            chips.push(`Immatriculation : ${escapeHtml(simpleFilters.numeroImmatriculationFilter)}`);
        }

        if (simpleFilters.nbLotsMin) {
            chips.push(`Lots ≥ ${escapeHtml(simpleFilters.nbLotsMin)}`);
        }

        if (simpleFilters.nbLotsMax) {
            chips.push(`Lots ≤ ${escapeHtml(simpleFilters.nbLotsMax)}`);
        }

        if (advancedCount > 0) {
            chips.push(`Filtres avancés : ${advancedCount}`);
        }

        return chips;
    };

    const renderActiveFiltersSummary = () => {
        const container = document.getElementById('immeubleActiveFilters');
        if (!container) {
            return;
        }

        const chips = getActiveFilterChips();
        if (!chips.length) {
            container.innerHTML = '';
            container.classList.add('d-none');
            return;
        }

        container.innerHTML = chips.map(chip => `<span class="immeuble-filter-chip">${chip}</span>`).join('');
        container.classList.remove('d-none');
    };

    const syncQuickSearchToTable = (table) => {
        const quickSearch = getQuickSearchValue();
        if (table.search() !== quickSearch) {
            table.search(quickSearch);
        }
    };

    const syncStatusTabUi = () => {
        $('.status-tab').removeClass('active');
        $(`.status-tab[data-status-key="${activeStatusKey}"]`).addClass('active');
    };

    const reloadImmeubleTable = (resetPaging = true) => {
        if (!immeubleTableInstance) {
            return;
        }

        syncQuickSearchToTable(immeubleTableInstance);
        renderActiveFiltersSummary();
        immeubleTableInstance.ajax.reload(null, resetPaging);
    };

    const scheduleImmeubleReload = (resetPaging = true, immediate = false) => {
        clearTimeout(filterReloadTimer);

        if (immediate) {
            reloadImmeubleTable(resetPaging);
            return;
        }

        filterReloadTimer = setTimeout(function() {
            reloadImmeubleTable(resetPaging);
        }, FILTER_INPUT_DEBOUNCE);
    };

    const clearAdvancedFiltersInputs = () => {
        const advancedContainer = document.getElementById('divAvancedFilter');
        if (!advancedContainer) {
            return;
        }

        advancedContainer.querySelectorAll('input, select, textarea').forEach(function(field) {
            if (field.type === 'checkbox' || field.type === 'radio') {
                field.checked = false;
            } else if (field.name === 'logic[]') {
                field.value = 'AND';
            } else {
                field.value = '';
            }

            $(field).trigger('change');
        });
    };

    const resetImmeubleFilters = () => {
        $('#quickSearchImmeuble').val('');
        $('#arreteFilter').val('');
        $('#departementFilter').val('');
        $('#villeFilter').val('');
        $('#codePostalFilter').val('');
        $('#teleoperateurFilter').val('');
        $('#numeroImmatriculationFilter').val('');
        $('#nbLotsMin').val('');
        $('#nbLotsMax').val('');
        clearAutocompleteOptions('ville');
        clearAutocompleteOptions('codePostal');
        clearAdvancedFiltersInputs();

        activeStatusKey = 'all';
        syncStatusTabUi();
        renderActiveFiltersSummary();

        if (immeubleTableInstance) {
            immeubleTableInstance.search('');
        }

        lastStatusCountsSignature = '';
        scheduleImmeubleReload(true, true);
    };

    const setStatusBadgesLoading = () => {
        Object.keys(STATUS_TABS).forEach((key) => {
            $(`#badge-${key}`).text('…');
        });
    };

    const applyStatusCounts = (statusCounts) => {
        const normalizedCounts = {
            attente: 0,
            prospection: 0,
            preparation: 0,
            validee: 0,
            terminee: 0,
            all: 0,
            ...(statusCounts || {})
        };

        Object.entries(normalizedCounts).forEach(([key, count]) => {
            const numericCount = parseInt(count, 10);
            $(`#badge-${key}`).text(Number.isNaN(numericCount) ? 0 : numericCount);
        });
    };

    const maybeLoadStatusCounts = (table, force = false) => {
        const requestData = getImmeubleListAjaxState(table);
        const signature = JSON.stringify(requestData);

        if (!force && signature === lastStatusCountsSignature) {
            return;
        }

        lastStatusCountsSignature = signature;

        if (statusCountsRequest && statusCountsRequest.readyState !== 4) {
            statusCountsRequest.abort();
        }

        setStatusBadgesLoading();

        statusCountsRequest = $.ajax({
            url: IMMEUBLE_STATUS_COUNTS_URL,
            type: 'GET',
            dataType: 'json',
            data: requestData,
            success: function(response) {
                applyStatusCounts(response && response.statusCounts ? response.statusCounts : response);
            },
            error: function(xhr, status) {
                if (status === 'abort') {
                    return;
                }
                console.log('Erreur chargement compteurs statuts immeubles', xhr.responseText || xhr);
                applyStatusCounts();
            }
        });
    };

    const setRowCountsLoading = (ids) => {
        ids.forEach((id) => {
            const $target = $(`.immeuble-arretes-count[data-immeuble-id="${id}"]`);
            if ($target.length) {
                $target.html(ROW_ARRETES_PLACEHOLDER);
            }
        });
    };

    const writeRowCountValue = (id, value) => {
        const $target = $(`.immeuble-arretes-count[data-immeuble-id="${id}"]`);
        if (!$target.length) {
            return;
        }

        const numericValue = parseInt(value, 10) || 0;
        if (numericValue === 0) {
            $target.html('<span class="text-muted">0</span>');
            return;
        }

        $target.text(numericValue);
    };

    const loadVisibleImmeubleCounts = (table) => {
        const rows = table.rows({
            page: 'current'
        }).data().toArray();
        const idsToLoad = rows
            .filter((row) => row && row.idImmeuble && (row.nbArretes === null || row.nbArretes === undefined || row
                .nbArretes === ''))
            .map((row) => row.idImmeuble);

        if (!idsToLoad.length) {
            return;
        }

        if (rowCountsRequest && rowCountsRequest.readyState !== 4) {
            rowCountsRequest.abort();
        }

        setRowCountsLoading(idsToLoad);

        rowCountsRequest = $.ajax({
            url: IMMEUBLE_ROW_COUNTS_URL,
            type: 'GET',
            dataType: 'json',
            data: {
                ids: idsToLoad
            },
            success: function(response) {
                const counts = response && response.counts ? response.counts : {};
                idsToLoad.forEach((id) => {
                    const rowCounts = counts[id] || counts[id.toString()] || {};
                    writeRowCountValue(id, rowCounts.nbArretes || 0);
                });
            },
            error: function(xhr, status) {
                if (status === 'abort') {
                    return;
                }
                console.log('Erreur chargement décomptes immeubles', xhr.responseText || xhr);
                idsToLoad.forEach((id) => writeRowCountValue(id, 0));
            }
        });
    };

    const syncTopScrollWidth = () => {
        const $tableElement = $(".large-table-container-3 table");
        const $fakeDiv = $(".large-table-fake-top-scroll-container-3 div");

        if (!$tableElement.length || !$fakeDiv.length) {
            return;
        }

        $fakeDiv.width(($tableElement.outerWidth() || 0) + 50);
    };

    $(document).ready(function() {
        setStatusBadgesLoading();

        function runImmeublePageInit() {
            if (typeof jQuery.fn.DataTable !== 'function') {
                window.setTimeout(runImmeublePageInit, 50);
                return;
            }
            if (jQuery.fn.DataTable.isDataTable('#tabledata')) {
                return;
            }

            const dataTableOptions = {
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
                "dom": "<'row align-items-center mb-2'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-md-right'>>rt<'row align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
                "deferRender": true,
                "processing": true,
                "serverSide": true,
                "searchDelay": 0,
                "stateSave": true,
                "stateDuration": 0,
                "stateLoadParams": function(settings, data) {
                    hydrateSimpleFilters(data.immeubleSimpleFilters || {});

                    if (data.immeubleStatusKey && STATUS_TABS[data.immeubleStatusKey]) {
                        activeStatusKey = data.immeubleStatusKey;
                    }
                },
                "stateSaveParams": function(settings, data) {
                    data.immeubleSimpleFilters = collectSimpleFilters();
                    data.immeubleStatusKey = activeStatusKey;
                },
                "aLengthMenu": [
                    [5, 10, 25, 50, 100, 500, -1],
                    [5, 10, 25, 50, 100, 500, 'Tous']
                ],
                "iDisplayLength": 100,
                "ajax": {
                    "url": IMMEUBLE_LIST_AJAX_URL,
                    "type": "GET",
                    "dataSrc": function(json) {
                        if (json && json.error) {
                            console.error('Immeubles DataTable:', json.error);
                        }
                        return json.data || [];
                    },
                    "error": function(response) {
                        console.log(response);
                    },
                    "data": function(d) {
                        const simpleFilters = collectSimpleFilters();

                        d.statusFilter = activeStatusKey;
                        d.arreteFilter = simpleFilters.arreteFilter;
                        d.typeArreteFilter = simpleFilters.typeArreteFilter;
                        d.departementFilter = simpleFilters.departementFilter;
                        d.villeFilter = simpleFilters.villeFilter;
                        d.codePostalFilter = simpleFilters.codePostalFilter;
                        d.teleoperateurFilter = simpleFilters.teleoperateurFilter;
                        d.numeroImmatriculationFilter = simpleFilters.numeroImmatriculationFilter;
                        d.arretesFilter = simpleFilters.arretesFilter;
                        d.nbLotsMin = simpleFilters.nbLotsMin;
                        d.nbLotsMax = simpleFilters.nbLotsMax;
                        d.filters = collectAdvancedFilters();
                        d.includeStatusCounts = 0;
                        d.includeArreteCounts = 0;

                        if (LIST_TELEOPERATEUR_ID) {
                            d.idTeleoperateur = LIST_TELEOPERATEUR_ID;
                        }
                    }
                },
                "columns": [{
                        data: null,
                        orderable: false,
                        searchable: false,
                        render: function(data, type, row) {
                            const id = row && row.idImmeuble ? row.idImmeuble : '';
                            if (!id) return '';
                            return `
                <input type="checkbox"
                       name="checkOneImmeuble"
                       class="checkOneImmeuble"
                       value="${id}"
                       onclick="event.stopPropagation();"
                       onchange="onCheckOneImmeuble()">
            `;
                        }
                    },
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        render: function(data, type, row) {
                            const id = row && row.idImmeuble ? row.idImmeuble : '';
                            if (!id) return '';
                            const detailUrl = DETAIL_IMMEUBLE_BASE_URL + id;
                            const arretesUrl = `${detailUrl}#arretes`;
                            const mapUrl = buildImmeubleMapUrl(row);
                            const streetViewUrl = buildImmeubleStreetViewUrl(row);

                            return `<div class="imm-list-actions">
                        <a class="btn btn-sm btn-outline-primary imm-list-icon-btn" title="Voir le détail" href="${detailUrl}">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a class="btn btn-sm btn-outline-info imm-list-icon-btn ${mapUrl === '#' ? 'disabled' : ''}" title="Google Maps" href="${mapUrl}" target="_blank" rel="noopener" ${mapUrl === '#' ? 'tabindex="-1" aria-disabled="true"' : ''}>
                            <i class="fas fa-map-marked-alt"></i>
                        </a>
                        <a class="btn btn-sm btn-outline-secondary imm-list-icon-btn ${streetViewUrl === '#' ? 'disabled' : ''}" title="Street View" href="${streetViewUrl}" target="_blank" rel="noopener" ${streetViewUrl === '#' ? 'tabindex="-1" aria-disabled="true"' : ''}>
                            <i class="fas fa-street-view"></i>
                        </a>
                        <a class="btn btn-sm btn-outline-warning imm-list-icon-btn" title="Voir les arrêtés" href="${arretesUrl}">
                            <i class="fas fa-list"></i>
                        </a>
                        <button type="button"
                            class="btn btn-sm btn-warning imm-list-icon-btn btnRunPhase4Immeuble"
                            title="Enrichissement contact"
                            data-immeuble-id="${id}">
                            <i class="fas fa-user-secret"></i>
                        </button>
                    </div>`;
                        }
                    },
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        render: function(data, type, row, meta) {
                            return meta.row + meta.settings._iDisplayStart + 1;
                        }
                    },
                    {
                        data: "adresse"
                    },
                    {
                        data: "codePostal"
                    },
                    {
                        data: "ville"
                    },
                    {
                        data: "nomImmeubleSyndic"
                    },
                    {
                        data: "departement"
                    },
                    {
                        data: null,
                        render: function(data, type, row) {
                            const statusInfo = resolveStatusInfo(row);
                            if (type === 'sort' || type === 'type') {
                                return statusInfo.label;
                            }
                            return renderStatusBadge(statusInfo);
                        }
                    },
                    {
                        data: "numeroImmatriculation"
                    },
                    {
                        data: "nbLots"
                    },
                    {
                        data: "nbArretes",
                        render: function(data, type, row) {
                            const numericValue = parseInt(data, 10);
                            if (type !== 'display') {
                                return Number.isNaN(numericValue) ? 0 : numericValue;
                            }

                            if (!Number.isNaN(numericValue)) {
                                if (numericValue === 0) {
                                    return '<span class="text-muted">0</span>';
                                }
                                return numericValue;
                            }

                            const immeubleId = row && row.idImmeuble ? row.idImmeuble : '';
                            if (!immeubleId) {
                                return '<span class="text-muted">0</span>';
                            }

                            return `<span class="immeuble-arretes-count" data-immeuble-id="${immeubleId}">${ROW_ARRETES_PLACEHOLDER}</span>`;
                        }
                    },
                    {
                        data: null,
                        render: function(data, type, row) {
                            const teleoperateur = row.teleoperateur || {};
                            const prenom = teleoperateur.prenomContact || '';
                            const nom = teleoperateur.nomContact || '';
                            const fullName = `${prenom} ${nom}`.trim();
                            if (type === 'display') {
                                return escapeHtml(fullName);
                            }
                            return fullName;
                        }
                    }
                ],
                "order": [],
                "columnDefs": [{
                    "targets": [0, 1, 2],
                    "orderable": false,
                    "searchable": false
                }],
                "createdRow": function(row, data) {
                    const statusInfo = resolveStatusInfo(data);
                    $(row).attr('data-status-key', statusInfo.key);
                    if (data && data.idImmeuble) {
                        $(row).attr('data-detail-url', DETAIL_IMMEUBLE_BASE_URL + data.idImmeuble);
                        $(row).attr('data-immeuble-id', data.idImmeuble);
                    }
                }
            };

            const table = $('#tabledata').DataTable(dataTableOptions);
            immeubleTableInstance = table;

            $('#quickSearchImmeuble').val(table.search() || getQuickSearchValue());
            syncStatusTabUi();
            renderActiveFiltersSummary();

            table.on('xhr.dt', function(e, settings, json) {
                if (json && json.recordsFiltered !== undefined) {
                    const statusLabel = activeStatusKey !== 'all' ?
                        ` - ${STATUS_TABS[activeStatusKey]?.label || ''}` : '';
                    $('#titre').text(`Liste des immeubles (${json.recordsFiltered})${statusLabel}`);
                }

                if (json && json.statusCounts) {
                    applyStatusCounts(json.statusCounts);
                } else {
                    maybeLoadStatusCounts(table);
                }
            });

            table.on('draw.dt', function() {
                loadVisibleImmeubleCounts(table);
                updateImmeubleSendButton();
                syncTopScrollWidth();
            });

            const $tableContainer = $(".large-table-container-3");
            const $fakeContainer = $(".large-table-fake-top-scroll-container-3");

            $fakeContainer.on('scroll', function() {
                $tableContainer.scrollLeft($fakeContainer.scrollLeft());
            });

            $tableContainer.on('scroll', function() {
                $fakeContainer.scrollLeft($tableContainer.scrollLeft());
            });

            $('.status-tab').on('click', function(e) {
                e.preventDefault();
                const key = $(this).data('statusKey');

                if (!key || key === activeStatusKey) {
                    return;
                }

                activeStatusKey = key;
                syncStatusTabUi();
                scheduleImmeubleReload(true, true);
            });

            $('#arreteFilter').on('change', function() {
                scheduleImmeubleReload(true, true);
            });

            $('#resetImmeubleFilters').on('click', function() {
                resetImmeubleFilters();
            });

            $('#quickSearchImmeuble, #departementFilter, #teleoperateurFilter, #numeroImmatriculationFilter, #nbLotsMin, #nbLotsMax')
                .on('input', function() {
                    scheduleImmeubleReload(true, false);
                });

            $('#villeFilter, #codePostalFilter').on('input', function() {
                const field = this.id === 'villeFilter' ? 'ville' : 'codePostal';
                scheduleAutocomplete(field, false);
                scheduleImmeubleReload(true, false);
            });

            $('#villeFilter, #codePostalFilter').on('focus', function() {
                const field = this.id === 'villeFilter' ? 'ville' : 'codePostal';
                scheduleAutocomplete(field, true);
            });

            $('#villeFilter, #codePostalFilter').on('change', function() {
                scheduleImmeubleReload(true, true);
            });

            $('#tabledata tbody').on('click', 'tr[data-detail-url]', function(event) {
                if ($(event.target).closest('a, button, input, label').length) {
                    return;
                }

                const detailUrl = $(this).data('detail-url');
                if (detailUrl) {
                    window.location.href = detailUrl;
                }
            });

            $('#immeubleCompactFilters').on('shown.bs.collapse hidden.bs.collapse', function() {
                syncTopScrollWidth();
            });

            $(window).on('resize', function() {
                syncTopScrollWidth();
            });

            // --- Enrichissement contact (Phase 4) : start/stop/polling/feedback ---
            const $bannerImm = $('#phase4BannerImm');
            const $bannerImmText = $('#phase4BannerImmText');
            const $bannerImmProgress = $('#phase4BannerImmProgress');
            const $btnPhase4StopImm = $('#btnPhase4StopImm');
            const $phase4ResultImm = $('#phase4ResultImm');
            const $phase4ResultImmInner = $('#phase4ResultImmInner');
            const $phase4ResultImmTitle = $('#phase4ResultImmTitle');
            const $phase4ResultImmState = $('#phase4ResultImmState');
            const $phase4ResultImmDetail = $('#phase4ResultImmDetail');
            const $phase4ResultImmBadge = $('#phase4ResultImmBadge');
            let phase4ImmPollTimer = null;
            let _phase4ImmRunning = false;

            const togglePhase4ImmBtnLoading = ($btn, isLoading) => {
                $btn.prop('disabled', isLoading);
                $btn.find('.spinner-border').toggleClass('d-none', !isLoading);
            };

            function setPhase4ImmResultUi({
                title,
                state,
                badgeClass,
                badgeText,
                detail
            }) {
                $phase4ResultImm.removeClass('d-none');
                $phase4ResultImmInner.attr('class', 'alert mb-0 ' + (badgeClass === 'badge-success' ?
                    'alert-success' : badgeClass === 'badge-danger' ? 'alert-danger' : badgeClass ===
                    'badge-warning' ? 'alert-warning' : 'alert-secondary'));
                $phase4ResultImmTitle.text(title || 'Enrichissement contact');
                $phase4ResultImmState.text(state || '');
                $phase4ResultImmDetail.text(detail || '');
                $phase4ResultImmBadge.attr('class', 'badge ' + (badgeClass || 'badge-secondary')).text(badgeText ||
                    '-');
            }

            function setPhase4ImmRunning(running, progress) {
                _phase4ImmRunning = running;
                if (running) {
                    $bannerImm.removeClass('d-none');
                    $btnPhase4StopImm.removeClass('d-none');
                    togglePhase4ImmBtnLoading($btnPhase4StopImm, false);
                    $('#btnPhase4ImmeublesSelected, #btnPhase4GlobalImmeubles').prop('disabled', true);
                    $bannerImmText.text(progress || '');
                    $phase4ResultImm.addClass('d-none');
                } else {
                    $bannerImm.addClass('d-none');
                    $btnPhase4StopImm.addClass('d-none');
                    $('#btnPhase4ImmeublesSelected, #btnPhase4GlobalImmeubles').prop('disabled', false);
                    togglePhase4ImmBtnLoading($('#btnPhase4ImmeublesSelected'), false);
                    togglePhase4ImmBtnLoading($('#btnPhase4GlobalImmeubles'), false);
                    $bannerImmText.text('');
                    $bannerImmProgress.text('');
                }
            }

            function startPhase4ImmPolling() {
                if (phase4ImmPollTimer) return;
                phase4ImmPollTimer = setInterval(pollPhase4ImmStatus, 3000);
            }

            function stopPhase4ImmPolling() {
                if (phase4ImmPollTimer) {
                    clearInterval(phase4ImmPollTimer);
                    phase4ImmPollTimer = null;
                }
            }

            function formatPhase4Result(lastResult) {
                if (!lastResult) return 'Le traitement est termin\u00e9.';
                if (lastResult.error) return 'Erreur : ' + lastResult.error;
                const parts = [];
                if (lastResult.addresses_processed !== undefined)
                    parts.push(lastResult.addresses_processed + ' adresse(s) trait\u00e9e(s)');
                if (lastResult.total_contacts !== undefined)
                    parts.push(lastResult.total_contacts + ' contact(s) trouv\u00e9(s)');
                if (lastResult.total_contacts_created)
                    parts.push(lastResult.total_contacts_created + ' contact(s) cr\u00e9\u00e9(s)');
                if (lastResult.total_companies_created)
                    parts.push(lastResult.total_companies_created + ' soci\u00e9t\u00e9(s) cr\u00e9\u00e9e(s)');
                return parts.length ? parts.join(' \u2014 ') : 'Le traitement est termin\u00e9.';
            }

            async function pollPhase4ImmStatus() {
                try {
                    const res = await fetch(STATUS_URL_IMM, {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data.running && (data.phase === 'phase4' || data.phase === 'enrichissement_contact')) {
                        setPhase4ImmRunning(true, data.progress);
                    } else if (_phase4ImmRunning) {
                        setPhase4ImmRunning(false);
                        stopPhase4ImmPolling();

                        const lr = data.last_result || {};
                        const hasError = !!lr.error;
                        const wasCancelled = !!data.cancel_requested;

                        let state, badgeClass, badgeText;
                        if (wasCancelled) {
                            state = 'annul\u00e9 par l\'utilisateur';
                            badgeClass = 'badge-warning';
                            badgeText = 'ANNUL\u00c9';
                        } else if (hasError) {
                            state = 'erreur';
                            badgeClass = 'badge-danger';
                            badgeText = 'ERREUR';
                        } else {
                            state = 'termin\u00e9';
                            badgeClass = 'badge-success';
                            badgeText = 'TERMIN\u00c9';
                        }

                        setPhase4ImmResultUi({
                            title: 'Enrichissement contact',
                            state: state,
                            badgeClass: badgeClass,
                            badgeText: badgeText,
                            detail: formatPhase4Result(lr)
                        });

                        // Restaurer les boutons individuels
                        $('.btnRunPhase4Immeuble').each(function() {
                            $(this).prop('disabled', false).html('<i class="fas fa-user-secret"></i>');
                        });

                        table.ajax.reload();
                    }
                } catch (_) {
                    /* ignore */
                }
            }

            (async () => {
                try {
                    const res = await fetch(STATUS_URL_IMM, {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data.running && (data.phase === 'phase4' || data.phase ===
                            'enrichissement_contact')) {
                        setPhase4ImmRunning(true, data.progress);
                        startPhase4ImmPolling();
                    } else if (!data.running && data.last_result && data.finished_at) {
                        const finishedAgo = Date.now() - new Date(data.finished_at).getTime();
                        if (finishedAgo < 120000) {
                            const lr = data.last_result || {};
                            const hasError = !!lr.error;
                            setPhase4ImmResultUi({
                                title: 'Enrichissement contact',
                                state: hasError ? 'erreur' : 'termin\u00e9',
                                badgeClass: hasError ? 'badge-danger' : 'badge-success',
                                badgeText: hasError ? 'ERREUR' : 'TERMIN\u00c9',
                                detail: formatPhase4Result(lr)
                            });
                        }
                    }
                } catch (_) {
                    /* ignore */
                }
            })();

            $btnPhase4StopImm.on('click', async function() {
                togglePhase4ImmBtnLoading($btnPhase4StopImm, true);
                try {
                    const res = await fetch(CANCEL_URL_IMM, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json();
                    setPhase4ImmResultUi({
                        title: 'Enrichissement contact',
                        state: 'annulation demand\u00e9e\u2026',
                        badgeClass: 'badge-warning',
                        badgeText: 'ANNULATION',
                        detail: data.message ||
                            'Demande envoy\u00e9e. Le traitement va s\'arr\u00eater rapidement.'
                    });
                } catch (e) {
                    setPhase4ImmResultUi({
                        title: 'Enrichissement contact',
                        state: 'erreur',
                        badgeClass: 'badge-danger',
                        badgeText: 'ERREUR',
                        detail: e?.message || 'Impossible de contacter le service.'
                    });
                    togglePhase4ImmBtnLoading($btnPhase4StopImm, false);
                }
            });

            function runPhase4SingleImmeuble(idImmeuble, $btn, originalHtml) {
                if (!idImmeuble) return;
                const finish = function() {
                    if ($btn && $btn.length) {
                        $btn.prop('disabled', false);
                        if (originalHtml !== undefined) $btn.html(originalHtml);
                    }
                };
                if ($btn && $btn.length) {
                    $btn.prop('disabled', true);
                    if (originalHtml !== undefined) {
                        $btn.html('<span class="spinner-border spinner-border-sm mr-1"></span>');
                    }
                }
                setPhase4ImmRunning(true, 'Lancement enrichissement\u2026');
                $.ajax({
                    url: PHASE4_IMMEUBLE_URL,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        idImmeuble: idImmeuble
                    },
                    success: function(resp) {
                        if (resp && resp.ok) {
                            setPhase4ImmRunning(true, 'Enrichissement en cours\u2026');
                            startPhase4ImmPolling();
                        } else {
                            finish();
                            setPhase4ImmRunning(false);
                            setPhase4ImmResultUi({
                                title: 'Enrichissement contact',
                                state: 'erreur',
                                badgeClass: 'badge-danger',
                                badgeText: 'ERREUR',
                                detail: (resp && resp.error) ? resp.error : 'R\u00e9ponse invalide'
                            });
                        }
                    },
                    error: function(xhr) {
                        finish();
                        setPhase4ImmRunning(false);
                        setPhase4ImmResultUi({
                            title: 'Enrichissement contact',
                            state: 'erreur r\u00e9seau',
                            badgeClass: 'badge-danger',
                            badgeText: 'ERREUR',
                            detail: xhr.responseText || xhr.statusText || 'Erreur r\u00e9seau'
                        });
                    }
                });
            }

            $('#tabledata').on('click', '.btnRunPhase4Immeuble', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const idImmeuble = parseInt($(this).attr('data-immeuble-id') || '0', 10);
                if (!idImmeuble) {
                    setPhase4ImmResultUi({
                        title: 'Enrichissement contact',
                        state: 'erreur',
                        badgeClass: 'badge-warning',
                        badgeText: 'ATTENTION',
                        detail: 'Immeuble introuvable.'
                    });
                    return;
                }
                const $btn = $(this);
                const originalHtml = $btn.html();
                runPhase4SingleImmeuble(idImmeuble, $btn, originalHtml);
            });

            $('#btnPhase4ImmeublesSelected').on('click', function() {
                const selected = [];
                $('input[name="checkOneImmeuble"]:checked').each(function() {
                    const id = parseInt($(this).val() || '0', 10);
                    if (id) selected.push(id);
                });
                if (selected.length === 0) {
                    setPhase4ImmResultUi({
                        title: 'Enrichissement contact',
                        state: 'aucune s\u00e9lection',
                        badgeClass: 'badge-warning',
                        badgeText: 'ATTENTION',
                        detail: 'Veuillez cocher au moins un immeuble.'
                    });
                    return;
                }
                setPhase4ImmRunning(true, 'Lancement pour ' + selected.length + ' immeuble(s)\u2026');
                togglePhase4ImmBtnLoading($('#btnPhase4ImmeublesSelected'), true);

                let launched = 0;
                let launchErrors = 0;
                selected.forEach(function(idImmeuble) {
                    $.ajax({
                        url: PHASE4_IMMEUBLE_URL,
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            idImmeuble: idImmeuble
                        },
                        success: function(resp) {
                            if (!resp || !resp.ok) launchErrors++;
                        },
                        error: function() {
                            launchErrors++;
                        },
                        complete: function() {
                            launched++;
                            if (launched === selected.length) {
                                if (launchErrors === selected.length) {
                                    setPhase4ImmRunning(false);
                                    togglePhase4ImmBtnLoading($(
                                        '#btnPhase4ImmeublesSelected'), false);
                                    setPhase4ImmResultUi({
                                        title: 'Enrichissement contact',
                                        state: 'erreur de lancement',
                                        badgeClass: 'badge-danger',
                                        badgeText: 'ERREUR',
                                        detail: 'Impossible de lancer l\'enrichissement.'
                                    });
                                } else {
                                    setPhase4ImmRunning(true, selected.length +
                                        ' immeuble(s) en cours de traitement\u2026');
                                    startPhase4ImmPolling();
                                }
                            }
                        }
                    });
                });
            });

            // Bouton global
            $('#btnPhase4GlobalImmeubles').on('click', function() {
                if (_phase4ImmRunning) return;
                setPhase4ImmRunning(true, 'Lancement enrichissement global\u2026');
                togglePhase4ImmBtnLoading($('#btnPhase4GlobalImmeubles'), true);
                $.ajax({
                    url: PHASE4_GLOBAL_IMMEUBLES_URL,
                    type: 'POST',
                    dataType: 'json',
                    success: function(resp) {
                        togglePhase4ImmBtnLoading($('#btnPhase4GlobalImmeubles'), false);
                        if (!resp || !resp.ok) {
                            setPhase4ImmRunning(false);
                            setPhase4ImmResultUi({
                                title: 'Enrichissement contact',
                                state: 'erreur lancement',
                                badgeClass: 'badge-danger',
                                badgeText: 'ERREUR',
                                detail: (resp && resp.error) ? resp.error : 'R\u00e9ponse invalide.'
                            });
                        } else {
                            setPhase4ImmRunning(true, 'Enrichissement global en cours\u2026');
                            startPhase4ImmPolling();
                        }
                    },
                    error: function(xhr) {
                        togglePhase4ImmBtnLoading($('#btnPhase4GlobalImmeubles'), false);
                        setPhase4ImmRunning(false);
                        setPhase4ImmResultUi({
                            title: 'Enrichissement contact',
                            state: 'erreur r\u00e9seau',
                            badgeClass: 'badge-danger',
                            badgeText: 'ERREUR',
                            detail: xhr.responseText || xhr.statusText ||
                                'Erreur inconnue.'
                        });
                    }
                });
            });

        } // end runImmeublePageInit

        runImmeublePageInit();
    }); // end $(document).ready
</script>