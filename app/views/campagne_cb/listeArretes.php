<?php
// Page "Gestion des arrêtés" (schéma: arretes.id, numero_arrete, type_arrete, date_arrete, ...)
$detailImmeubleBaseUrl = URLROOT . '/CampagneCb/detailImmeuble/';
?>

<input type="hidden" name="URLROOT" id="URLROOT" value="<?= URLROOT ?>">
<link rel="stylesheet" href="<?= URLROOT ?>/public/css/arrete-detail-ui.css">

<div class="section-title">
    <div class="row">
        <div class="col-md-6">
            <h2><span><i class="fas fa-file-signature" style="color: #0A1F44 "></i></span> GESTION DES ARRÊTÉS</h2>
        </div>
    </div>
</div>

<div class="card mt-0">
    <div class="col-md-12">
        <div class="accordion-body pb-3 pr-3" style="box-shadow: none !important;">
            <div class="row align-items-center justify-content-center mt-3">
                <div class="col-md-3 col-sm-12 mb-2">
                    <a onclick="displayAvancedFilter('wbccgroup_arrete')" class="btn btn-warning form-control">➕ Filtre
                        avancé</a>
                </div>
                <div class="col-md-3 col-sm-12 mb-2">
                    <button id="btnPhase2" class="btn btn-primary form-control" type="button"
                        title="Récupérer les arrêtés d'hier et d'aujourd'hui">
                        <i class="fas fa-spider mr-2" aria-hidden="true"></i>
                        <span class="btn-label">Scraping Arrêtés (J/J-1)</span>
                        <span class="spinner-border spinner-border-sm ml-2 d-none" role="status"
                            aria-hidden="true"></span>
                    </button>
                </div>
                <div class="col-md-3 col-sm-12 mb-2">
                    <button id="btnPhase2Initial" class="btn btn-outline-primary form-control" type="button"
                        title="Récupérer tous les arrêtés depuis janvier 2020 (opération longue)">
                        <i class="fas fa-history mr-2" aria-hidden="true"></i>
                        <span class="btn-label">Récup. depuis 2020</span>
                        <span class="spinner-border spinner-border-sm ml-2 d-none" role="status"
                            aria-hidden="true"></span>
                    </button>
                </div>
                <div class="col-md-3 col-sm-12 mb-2" hidden>
                    <button id="btnPhase1" class="btn btn-info form-control" type="button">
                        <i class="fas fa-globe mr-2" aria-hidden="true"></i>
                        <span class="btn-label">Portails Webdelib</span>
                        <span class="spinner-border spinner-border-sm ml-2 d-none" role="status"
                            aria-hidden="true"></span>
                    </button>
                </div>
                <div class="col-md-3 col-sm-12 mb-2">
                    <button id="btnStop" class="btn btn-danger form-control d-none" type="button">
                        <i class="fas fa-stop-circle mr-2" aria-hidden="true"></i>
                        <span class="btn-label">Arrêter</span>
                        <span class="spinner-border spinner-border-sm ml-2 d-none" role="status"
                            aria-hidden="true"></span>
                    </button>
                </div>
            </div>
            <!-- Filtres géographiques Île-de-France -->
            <div class="row mt-2 mb-2">
                <div class="col-12">
                    <small class="text-muted d-block mb-2"><i class="fas fa-crosshairs mr-1"></i>Cibler le
                        scraping</small>
                    <div class="d-flex flex-wrap gap-2 align-items-end">
                        <div>
                            <label for="scrapRegion" class="small text-muted mb-0 d-block">Région</label>
                            <select id="scrapRegion" class="form-control form-control-sm" style="min-width: 200px;">
                                <option value="11" selected>Île-de-France</option>
                            </select>
                        </div>
                        <div>
                            <label for="scrapDepartement" class="small text-muted mb-0 d-block">Département</label>
                            <select id="scrapDepartement" class="form-control form-control-sm"
                                style="min-width: 220px;">
                                <option value="" selected>— Tous les départements —</option>
                            </select>
                        </div>
                        <div>
                            <label for="scrapCommune" class="small text-muted mb-0 d-block">Ville / Commune</label>
                            <select id="scrapCommune" class="form-control form-control-sm" style="min-width: 240px;">
                                <option value="">— Toutes les communes —</option>
                            </select>
                        </div>
                        <div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnResetGeo"
                                title="Réinitialiser les filtres géographiques">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bandeau "scraping en cours" visible si la page est ouverte dans un nouvel onglet -->
            <div id="jobsRunningBanner" class="alert alert-warning d-none mt-2 mb-0 py-2" role="alert"
                style="border-left: 4px solid #e67e22;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="spinner-border spinner-border-sm mr-2 text-warning" role="status"></span>
                        <strong>Scraping en cours</strong> —
                        <span id="bannerPhase" class="text-muted"></span>
                        <br>
                        <small id="bannerProgress" class="text-muted font-italic"></small>
                    </div>
                    <div>
                        <span class="badge badge-warning text-dark px-2 py-1">EN COURS</span>
                    </div>
                </div>
            </div>

            <div id="jobsStatus" class="mt-2 d-none">
                <div class="alert alert-secondary mb-0" role="alert">
                    <div class="d-flex align-items-start justify-content-between flex-wrap">
                        <div>
                            <div><strong id="jobsTitle">Traitement</strong> — <span id="jobsState">en attente</span>
                            </div>
                            <small id="jobsDetail" class="text-muted"></small>
                        </div>
                        <div>
                            <span id="jobsBadge" class="badge badge-secondary">-</span>
                        </div>
                    </div>
                    <pre id="jobsResponse" class="mt-2 mb-0 d-none" style="white-space: pre-wrap;"></pre>
                </div>
            </div>
            <div class="card shadow mt-0 col-md-10 mb-2 mt-2 offset-1" id="divAvancedFilter" style="display:none">
            </div>
        </div>
    </div>
</div>

<div class="card shadow mb-4 col-md-12">
    <div class="card-header bg-secondary text-white">
        <h2 class="text-center font-weight-bold mb-0" id="titre">
            Liste des arrêtés
        </h2>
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
                            <th>#</th>
                            <th>Actions</th>
                            <th>N° arrêté</th>
                            <th>Titre</th>
                            <th>Type</th>
                            <th>Date arrêté</th>
                            <th>Départ</th>
                            <th>Commune</th>
                            <th>Autorité</th>
                            <th>Immeuble</th>
                            <th>Date création</th>
                            <th title="Étape actuelle du Pipeline V2">Pipeline V2</th>
                            <th title="Score d'urgence calculé par le Pipeline V2 (0–100)">Urgence</th>
                            <th title="Ancienneté de l'arrêté (très_récent, récent, moyen, ancien)">Ancienneté</th>
                            <th>Source</th>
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
    const URLROOT = '<?= URLROOT ?>';
    const DETAIL_IMMEUBLE_BASE_URL = '<?= $detailImmeubleBaseUrl ?>';
    const RUN_PHASE2_URL = "<?= URLROOT ?>/public/json/arrete/arrete.php?action=runScrapingArretes";
    const RUN_PHASE1_URL = "<?= URLROOT ?>/public/json/arrete/arrete.php?action=runRefreshWebDelib";
    const STATUS_URL = "<?= URLROOT ?>/public/json/arrete/arrete.php?action=getScrapingStatus";
    const CANCEL_URL = "<?= URLROOT ?>/public/json/arrete/arrete.php?action=cancelScraping";
    const GEO_URL = "<?= URLROOT ?>/public/json/arrete/arrete.php?action=getPortailsGeo";
    const GEO_API_URL = "<?= URLROOT ?>/public/json/geoApi.php";
    const V2_BASE_URL = "<?= ARRETES_SCRAPING_BASE_URL ?>";

    let _geoData = {
        departements: [],
        communes: []
    };

    function applyFilters() {
        updateFilterSummary();
        $('#tabledata').DataTable().ajax.reload();
        document.getElementById('filter-summary').classList.add('d-none');
    }

    const escapeHtml = (value) => {
        if (value === undefined || value === null) return '';
        return value.toString().replace(/[&<>"']/g, function(char) {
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

    $(document).ready(function() {
        const _urlParams = new URLSearchParams(window.location.search);
        const _openArrete = _urlParams.get('openArrete');
        if (_openArrete) {
            setTimeout(function() {
                showArreteDetails(parseInt(_openArrete));
            }, 500);
        }

        const $status = $('#jobsStatus');
        const $title = $('#jobsTitle');
        const $state = $('#jobsState');
        const $detail = $('#jobsDetail');
        const $badge = $('#jobsBadge');
        const $resp = $('#jobsResponse');
        const $btnStop = $('#btnStop');
        const $banner = $('#jobsRunningBanner');
        const $region = $('#scrapRegion');
        const $dept = $('#scrapDepartement');
        const $commune = $('#scrapCommune');

        let _pollTimer = null;
        let _jobRunning = false;

        const refillSelect = ($select, placeholder, rows, valueKey, textKey) => {
            const current = $select.val();
            $select.empty().append($('<option>').val('').text(placeholder));
            rows.forEach(row => $select.append($('<option>').val(row[valueKey]).text(row[textKey])));
            if (current && rows.some(r => String(r[valueKey]) === String(current))) {
                $select.val(current);
            }
        };

        const _communeCache = {};
        let _allRegionCommunes = [];

        const loadAllRegionCommunes = async () => {
            const regionCode = $region.val() || '';
            if (!regionCode) return;

            const cacheKey = '_region_' + regionCode;
            if (_communeCache[cacheKey]) {
                _allRegionCommunes = _communeCache[cacheKey];
                return;
            }

            try {
                const res = await fetch(GEO_API_URL + '?action=getCommunesByRegion&code=' + regionCode);
                const data = await res.json();
                const rows = Array.isArray(data) ? data : [];
                _allRegionCommunes = rows.map(c => ({
                    nom: c.nom,
                    departement_code: c.departement_code || ''
                })).sort((a, b) => a.nom.localeCompare(b.nom));
                _communeCache[cacheKey] = _allRegionCommunes;
            } catch (e) {
                console.warn('Erreur chargement communes région:', e);
            }
        };

        const refreshCommuneSelect = async () => {
            const selectedDept = $dept.val() || '';

            if (!selectedDept) {
                if (_allRegionCommunes.length === 0) {
                    await loadAllRegionCommunes();
                }
                refillSelect($commune, '— Toutes les communes —', _allRegionCommunes, 'nom', 'nom');
                return;
            }

            if (_communeCache[selectedDept]) {
                refillSelect($commune, '— Toutes les communes —', _communeCache[selectedDept], 'nom',
                    'nom');
                return;
            }

            try {
                const res = await fetch(GEO_API_URL + '?action=getCommunesByDept&code=' + selectedDept);
                const data = await res.json();
                const rows = Array.isArray(data) ? data : [];
                const mapped = rows.map(c => ({
                    nom: c.nom,
                    departement_code: selectedDept
                })).sort((a, b) => a.nom.localeCompare(b.nom));
                _communeCache[selectedDept] = mapped;
                _geoData.communes = mapped;
                refillSelect($commune, '— Toutes les communes —', mapped, 'nom', 'nom');
            } catch (e) {
                console.warn('Erreur chargement communes dept ' + selectedDept + ':', e);
            }
        };

        const refreshDeptSelect = async () => {
            const regionCode = $region.val() || '';
            $dept.empty().append($('<option>').val('').text('— Tous les départements —'));
            $commune.empty().append($('<option>').val('').text('— Toutes les communes —'));
            _allRegionCommunes = [];

            if (!regionCode) return;

            try {
                const res = await fetch(GEO_API_URL + '?action=getDepartementsByRegion&code=' + regionCode);
                const depts = await res.json();
                const deptRows = Array.isArray(depts) ? depts : [];
                _geoData.departements = deptRows
                    .map(d => ({
                        code: d.code,
                        nom: d.code + ' - ' + d.nom
                    }))
                    .sort((a, b) => a.code.localeCompare(b.code));
                _geoData.departements.forEach(row =>
                    $dept.append($('<option>').val(row.code).text(row.nom))
                );
            } catch (e) {
                console.warn('Erreur chargement départements région ' + regionCode + ':', e);
            }

            await refreshCommuneSelect();
        };

        (async function loadGeoOptions() {
            await refreshDeptSelect();
        })();

        $region.on('change', async function() {
            await refreshDeptSelect();
            $('#tabledata').DataTable().ajax.reload();
        });

        $dept.on('change', async function() {
            await refreshCommuneSelect();
            $('#tabledata').DataTable().ajax.reload();
        });

        $commune.on('change', function() {
            $('#tabledata').DataTable().ajax.reload();
        });

        $('#btnResetGeo').on('click', async function() {
            $region.val('11');
            $dept.val('');
            $commune.val('');
            await refreshDeptSelect();
            $('#tabledata').DataTable().ajax.reload();
        });

        // ── helpers UI ─────────────────────────────────────────────────────

        const setJobUi = ({
            title,
            state,
            badgeClass,
            badgeText,
            detail,
            responseText,
            showResponse
        }) => {
            $status.removeClass('d-none');
            $title.text(title || 'Traitement');
            $state.text(state || '');
            $detail.text(detail || '');
            $badge.attr('class', `badge ${badgeClass || 'badge-secondary'}`).text(badgeText || '-');
            if (showResponse && responseText) {
                $resp.removeClass('d-none').text(responseText);
            } else {
                $resp.addClass('d-none').text('');
            }
        };

        const toggleBtnLoading = ($btn, isLoading) => {
            $btn.prop('disabled', isLoading);
            $btn.find('.spinner-border').toggleClass('d-none', !isLoading);
        };

        const setRunningState = (running, phase, progress) => {
            _jobRunning = running;
            if (running) {
                $btnStop.removeClass('d-none');
                $('#btnPhase1, #btnPhase2, #btnPhase2Initial').prop('disabled', true);
                $banner.removeClass('d-none');
                $status.addClass(
                    'd-none'); // Masquer la carte grise pendant l'exécution (éviter doublon avec le bandeau)
                const phaseLabels = {
                    phase1: 'Phase 1 — Portails WebDelib',
                    phase2: 'Phase 2 — Scraping arrêtés',
                    phase3: 'Phase 3 — Extraction entités'
                };
                $('#bannerPhase').text(phaseLabels[phase] || phase || '');
                $('#bannerProgress').text(progress || '');
            } else {
                $btnStop.addClass('d-none');
                toggleBtnLoading($btnStop, false);
                $('#btnPhase1, #btnPhase2, #btnPhase2Initial').prop('disabled', false);
                $banner.addClass('d-none');
                $status.removeClass('d-none'); // Réafficher pour le résultat final (terminé/annulé)
            }
        };

        // ── polling statut ─────────────────────────────────────────────────

        const startPolling = () => {
            if (_pollTimer) return;
            _pollTimer = setInterval(pollStatus, 3000);
        };

        const stopPolling = () => {
            if (_pollTimer) {
                clearInterval(_pollTimer);
                _pollTimer = null;
            }
        };

        const pollStatus = async () => {
            try {
                const res = await fetch(STATUS_URL, {
                    headers: {
                        'Accept': 'application/json'
                    }
                });
                if (!res.ok) return;
                const data = await res.json();
                if (data.running) {
                    setRunningState(true, data.phase, data.progress);
                } else if (_jobRunning) {
                    // Le job vient de se terminer (détecté par polling)
                    setRunningState(false);
                    stopPolling();
                    setJobUi({
                        title: 'Scraping',
                        state: data.cancel_requested ? 'annulé par l\'utilisateur' : 'terminé',
                        badgeClass: data.cancel_requested ? 'badge-warning' : 'badge-success',
                        badgeText: data.cancel_requested ? 'ANNULÉ' : 'TERMINÉ',
                        detail: 'Le job s\'est terminé.',
                        showResponse: false
                    });
                    $('#tabledata').DataTable().ajax.reload();
                }
            } catch (_) {
                /* service inaccessible — on ignore silencieusement */
            }
        };

        // ── vérification au chargement de la page ─────────────────────────

        (async () => {
            try {
                const res = await fetch(STATUS_URL, {
                    headers: {
                        'Accept': 'application/json'
                    }
                });
                if (!res.ok) return;
                const data = await res.json();
                if (data.running) {
                    // Si un scraping était déjà en cours avant l'ouverture de cette page,
                    // on affiche UNIQUEMENT le bandeau jaune + bouton Arrêter,
                    // sans dupliquer l'information dans la carte grise \"jobsStatus\".
                    setRunningState(true, data.phase, data.progress);
                    startPolling();
                }
            } catch (_) {
                /* service non disponible, on ignore */
            }
        })();

        // ── bouton Stop ────────────────────────────────────────────────────

        $btnStop.on('click', async function() {
            toggleBtnLoading($btnStop, true);
            $btnStop.find('.btn-label').text('Annulation…');
            try {
                const res = await fetch(CANCEL_URL, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                setJobUi({
                    title: 'Scraping',
                    state: 'annulation demandée…',
                    badgeClass: 'badge-warning',
                    badgeText: 'ANNULATION',
                    detail: data.message ||
                        'Demande envoyée. Le job s\'arrêtera à la prochaine itération.',
                    showResponse: false
                });
            } catch (e) {
                setJobUi({
                    title: 'Arrêt',
                    state: 'erreur',
                    badgeClass: 'badge-danger',
                    badgeText: 'ERREUR',
                    detail: e?.message || 'Impossible de contacter le service.',
                    showResponse: false
                });
                toggleBtnLoading($btnStop, false);
                $btnStop.find('.btn-label').text('Arrêter');
            }
        });

        // ── lancement d'un job ─────────────────────────────────────────────

        const buildResponseText = (payload) => {
            if (!payload || payload.body === undefined || payload.body === null || payload.body === '')
                return '';
            try {
                const parsedBody = JSON.parse(payload.body.toString());
                const items = parsedBody?.items_saved_or_updated;
                const pdfs = parsedBody?.pdfs_downloaded;
                const message = parsedBody?.message;
                const lines = [];
                if (items !== undefined) lines.push(`Arrêtés : ${items}`);
                if (pdfs !== undefined) lines.push(`PDFs : ${pdfs}`);
                if (message) lines.push(`Message : ${message}`);
                return lines.join('\n');
            } catch (e) {
                return '';
            }
        };

        const runJob = async ({
            url,
            title,
            $btn,
            postData
        }) => {
            setJobUi({
                title,
                state: 'en cours…',
                badgeClass: 'badge-info',
                badgeText: 'EN COURS',
                detail: 'Appel du service… (cela peut prendre du temps)',
                showResponse: false
            });
            toggleBtnLoading($btn, true);
            setRunningState(true, url.includes('Phase2') || url.includes('phase2') || url.includes(
                'Arretes') ? 'phase2' : 'phase1', '');
            startPolling();

            try {
                const fetchOpts = {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json'
                    }
                };
                if (postData && Object.keys(postData).length > 0) {
                    fetchOpts.headers['Content-Type'] = 'application/x-www-form-urlencoded';
                    fetchOpts.body = new URLSearchParams(postData).toString();
                }
                const res = await fetch(url, fetchOpts);
                const text = await res.text();
                let payload = null;
                try {
                    payload = JSON.parse(text);
                } catch (e) {}

                const responseForUi = buildResponseText(payload);
                const inlineSummary = responseForUi ? responseForUi.replace(/\n+/g, ' | ') : '';
                const wasCancelled = payload?.body ? (() => {
                    try {
                        return JSON.parse(payload.body)?.cancelled;
                    } catch (e) {
                        return false;
                    }
                })() : false;

                if (!res.ok || (payload && payload.ok === false)) {
                    const st = payload?.state || (res.ok ? 'error' : 'inaccessible');
                    setJobUi({
                        title,
                        state: st === 'inaccessible' ? 'serveur inaccessible' : 'erreur',
                        badgeClass: 'badge-danger',
                        badgeText: st === 'inaccessible' ? 'INACCESSIBLE' : 'ERREUR',
                        detail: payload?.error || `HTTP ${res.status}`,
                        responseText: responseForUi,
                        showResponse: !!responseForUi
                    });
                    return;
                }

                setJobUi({
                    title,
                    state: wasCancelled ? 'annulé par l\'utilisateur' : 'succès',
                    badgeClass: wasCancelled ? 'badge-warning' : 'badge-success',
                    badgeText: wasCancelled ? 'ANNULÉ' : 'OK',
                    detail: inlineSummary ? `Terminé. — ${inlineSummary}` : 'Traitement terminé.',
                    responseText: '',
                    showResponse: false
                });
                $('#tabledata').DataTable().ajax.reload();
            } catch (e) {
                setJobUi({
                    title,
                    state: 'serveur inaccessible',
                    badgeClass: 'badge-danger',
                    badgeText: 'INACCESSIBLE',
                    detail: e?.message || 'Erreur réseau',
                    responseText: String(e),
                    showResponse: true
                });
            } finally {
                toggleBtnLoading($btn, false);
                setRunningState(false);
                stopPolling();
            }
        };

        $('#btnPhase2').on('click', function() {
            const postData = {
                departement: $dept.val() || '',
                commune: $commune.val() || '',
                mode: ''
            };
            runJob({
                url: RUN_PHASE2_URL,
                title: 'Scraping arrêtés J/J-1',
                $btn: $(this),
                postData
            });
        });

        $('#btnPhase2Initial').on('click', function() {
            if (!confirm(
                    'Cette opération va récupérer tous les arrêtés depuis janvier 2020.\nCela peut prendre plusieurs heures.\n\nContinuer ?'
                )) {
                return;
            }
            const postData = {
                departement: $dept.val() || '',
                commune: $commune.val() || '',
                mode: 'initial'
            };
            runJob({
                url: RUN_PHASE2_URL,
                title: 'Récupération historique arrêtés (depuis 2020)',
                $btn: $(this),
                postData
            });
        });

        $('#btnPhase1').on('click', function() {
            runJob({
                url: RUN_PHASE1_URL,
                title: 'Actualisation liens WebDelib (phase 1)',
                $btn: $(this)
            });
        });

        const table = $('#tabledata').DataTable({
            "oLanguage": {
                "sZeroRecords": "Aucune donnée !",
                "sProcessing": "En cours...",
                "sLengthMenu": "Nombre d'éléments _MENU_ ",
                "sInfo": "Affichage de _START_ à _END_ sur _TOTAL_ entrées",
                "sInfoEmpty": "Affichage de 0 à 0 sur 0 entrée",
                "sInfoFiltered": "(filtré à partir de _MAX_ total entrées)",
                "sSearch": "Recherche:",
            },
            "language": {
                "paginate": {
                    "previous": "<<",
                    "next": ">>"
                }
            },
            "processing": true,
            "serverSide": true,
            "aLengthMenu": [
                [5, 10, 25, 50, 100, 500],
                [5, 10, 25, 50, 100, 500]
            ],
            "iDisplayLength": 100,
            order: [
                [5, 'desc']
            ],
            "ajax": {
                "url": "<?= URLROOT ?>/public/json/arrete/arrete.php?action=listArretesDataTable",
                "type": "GET",
                "dataSrc": function(json) {
                    if (json && json.error) {
                        console.error(json.error);
                        alert(json.error);
                    }
                    return (json && json.data) ? json.data : [];
                },
                "error": function(xhr) {
                    console.error(xhr.responseText);
                    alert("Erreur lors du chargement des arrêtés. Consultez la console.");
                },
                "data": function(d) {
                    const filterRows = document.querySelectorAll(".filter-row");
                    const filters = [];

                    filterRows.forEach(row => {
                        const col = row.querySelector('[name="column[]"]');
                        const op = row.querySelector('[name="operator[]"]');
                        const logic = row.querySelector('[name="logic[]"]');
                        const colName = col?.value;
                        const operator = op?.value;
                        // tableColumns est défini dans advanced-filter.js comme variable globale
                        const columnMeta = (typeof tableColumns !== 'undefined' ? tableColumns : []).find(c => c.name === colName);
                        const type = columnMeta?.type || 'text';

                        let filter = {
                            column: colName,
                            operator: operator,
                            logic: logic ? logic.value : null,
                            type: type
                        };

                        if (type.includes("date")) {
                            const select = row.querySelector('[name="date_filter[]"]');
                            const dateOption = select?.value;
                            filter.date_filter = dateOption;

                            if (dateOption === "on_date") {
                                const dateVal = row.querySelector('[name="date_value[]"]')
                                    ?.value;
                                if (dateVal) filter.date_value = dateVal;
                            } else if (dateOption === "custom_range") {
                                const from = row.querySelector('[name="date_from[]"]')?.value;
                                const to = row.querySelector('[name="date_to[]"]')?.value;
                                if (from) filter.date_from = from;
                                if (to) filter.date_to = to;
                            }
                        } else {
                            const val = row.querySelector('[name="value[]"]')?.value;
                            filter.value = val;
                        }

                        filters.push(filter);
                    });

                    d.filters = filters;

                    // Filtre liste : mêmes sélecteurs que le ciblage scraping ; résolution département / région côté API (geoApi + gouv)
                    d.geo_region = $region.val() || '';
                    d.geo_departement = $dept.val() || '';
                    d.geo_commune = $commune.val() || '';
                }
            },
            "columns": [{
                    data: null,
                    orderable: true,
                    render: function(data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row) {
                        if (type !== 'display') return '';
                        const id = row.idArrete;
                        if (!id) return '';

                        const eyeBtn = `
                            <button class="btn btn-sm btn-info mr-1"
                                    onclick="event.stopPropagation(); showArreteDetails(${id});"
                                    title="Voir le détail">
                                <i class="fas fa-eye"></i>
                            </button>
                        `;

                        const deleteBtn = `
                            <button class="btn btn-sm btn-danger mr-1"
                                    onclick="event.stopPropagation(); deleteArrete(${id});"
                                    title="Supprimer l'arrêté">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        `;

                        const v2Done = row.pipeline_step === 'done' || row.pipeline_step ===
                            'outbound_send';
                        const v2Btn = `
                            <button class="btn btn-sm btn-v2 btn-run-v2"
                                    data-id="${id}"
                                    onclick="event.stopPropagation(); runPipelineV2(${id}, this);"
                                    title="${v2Done ? 'Relancer le pipeline V2' : 'Lancer le pipeline V2'}">
                                <i class="fas fa-robot"></i>
                            </button>
                        `;

                        return `<div style="white-space: nowrap">${eyeBtn}${deleteBtn}${v2Btn}</div>`;
                    }
                },
                {
                    data: "numeroArrete",
                    render: function(data, type, row) {
                        if (type !== 'display') return data || '';
                        if (!data) return '<span class="text-muted">-</span>';
                        const str = String(data);
                        return str.length > 10 ? escapeHtml(str.substring(0, 10)) + '...' :
                            escapeHtml(str);
                    }
                },
                {
                    data: "titreArrete",
                    render: function(data, type) {
                        if (type !== 'display') return data || '';
                        return escapeHtml(data || '');
                    }
                },
                {
                    data: "typeArrete"
                },
                {
                    data: "dateArrete"
                },
                {
                    data: "departementArrete",
                    render: function(data, type) {
                        if (type !== 'display') return data || '';
                        return escapeHtml(data || '');
                    }
                },
                {
                    data: "communeArrete",
                    render: function(data, type) {
                        if (type !== 'display') return data || '';
                        return escapeHtml(data || '');
                    }
                },
                {
                    data: "autoriteEmettrice",
                    render: function(data, type) {
                        if (type !== 'display') return data || '';
                        return escapeHtml(data || '');
                    }
                },
                {
                    data: "immeubles",
                    orderable: true,
                    searchable: true,
                    render: function(data, type) {
                        if (type !== 'display') return data || '';
                        if (!data) return '<span class="text-muted">N/A</span>';

                        // Format backend: "id:adresse:codePostal:ville" (affichage = adresse principale seule)
                        const item = data.toString().split('||').filter(Boolean)[0] || '';
                        const parts = item.split(':');
                        const id = parts[0] || '';
                        const adresse = parts[1] || '';
                        if (!id) return '<span class="text-muted">N/A</span>';
                        const url = `${DETAIL_IMMEUBLE_BASE_URL}${id}#arretes`;
                        return `<a href="${url}" style="color: #007bff; text-decoration: underline;">${escapeHtml(adresse.trim() || 'Adresse inconnue')}</a>`;
                    }
                },
                {
                    data: "dateCreation"
                },
                {
                    // Colonne V2 : Pipeline step
                    data: "pipeline_step",
                    orderable: true,
                    searchable: false,
                    render: function(data, type, row) {
                        if (type !== 'display') return data || '';
                        if (!data) return '<span class="v2-badge v2-badge-none">—</span>';
                        const steps = {
                            'preflight': {
                                label: '1/12 Preflight',
                                cls: 'secondary'
                            },
                            'extract_facts': {
                                label: '2/12 Extraction',
                                cls: 'info'
                            },
                            'normalize': {
                                label: '3/12 Normalize',
                                cls: 'info'
                            },
                            'determine_regime': {
                                label: '4/12 Régime',
                                cls: 'info'
                            },
                            'research_plan': {
                                label: '5/12 Plan rech.',
                                cls: 'info'
                            },
                            'research_execute': {
                                label: '6/12 Recherche',
                                cls: 'primary'
                            },
                            'dossier_360': {
                                label: '7/12 Dossier 360',
                                cls: 'primary'
                            },
                            'score': {
                                label: '8/12 Scoring',
                                cls: 'primary'
                            },
                            'crm_upsert': {
                                label: '9/12 CRM',
                                cls: 'warning'
                            },
                            'doc_generate': {
                                label: '10/12 Docs',
                                cls: 'warning'
                            },
                            'task_engine': {
                                label: '11/12 Tâches',
                                cls: 'warning'
                            },
                            'outbound_send': {
                                label: '12/12 Envoyé',
                                cls: 'success'
                            },
                            'done': {
                                label: '✓ Terminé',
                                cls: 'success'
                            },
                            'error': {
                                label: '✗ Erreur',
                                cls: 'danger'
                            },
                        };
                        const s = steps[data];
                        if (!s) return `<span class="v2-badge v2-badge-secondary">${data}</span>`;
                        return `<span class="v2-badge v2-badge-${s.cls}">${s.label}</span>`;
                    }
                },
                {
                    // Colonne V2 : Urgence score
                    data: "urgence_score",
                    orderable: true,
                    searchable: false,
                    render: function(data, type, row) {
                        if (type !== 'display') return (data !== null && data !== undefined) ?
                            data : -1;
                        if (data === null || data === undefined || data === '') {
                            return '<span class="text-muted">—</span>';
                        }
                        const score = parseInt(data, 10);
                        let cls = 'secondary',
                            icon = '';
                        if (score >= 80) {
                            cls = 'danger';
                            icon = '🔥 ';
                        } else if (score >= 60) {
                            cls = 'warning';
                            icon = '⚡ ';
                        } else if (score >= 40) {
                            cls = 'info';
                            icon = '';
                        }
                        return `<span class="v2-badge v2-badge-${cls}" title="Urgence : ${score}/100">${icon}${score}/100</span>`;
                    }
                },
                {
                    // Colonne V2 : Ancienneté
                    data: "anciennete_bucket",
                    orderable: true,
                    searchable: false,
                    render: function(data, type, row) {
                        if (type !== 'display') return data || '';
                        if (!data) return '<span class="text-muted">—</span>';
                        const labels = {
                            'tres_recent': {
                                label: 'Très récent',
                                cls: 'danger'
                            },
                            'recent': {
                                label: 'Récent',
                                cls: 'warning'
                            },
                            'moyen': {
                                label: 'Moyen',
                                cls: 'info'
                            },
                            'ancien': {
                                label: 'Ancien',
                                cls: 'secondary'
                            },
                        };
                        const b = labels[data];
                        if (!b) return `<span class="v2-badge v2-badge-secondary">${data}</span>`;
                        return `<span class="v2-badge v2-badge-${b.cls}">${b.label}</span>`;
                    }
                },
                {
                    // Colonne Source / PDF
                    data: null,
                    orderable: false,
                    render: function(data, type, row) {
                        if (type !== 'display') return '';
                        const id = row.idArrete;
                        if (!id) return '<span class="text-muted">N/A</span>';
                        return `<button class="btn btn-sm btn-danger" onclick="event.stopPropagation(); openPdfViewer(${id});" title="Voir le PDF"><i class="fas fa-file-pdf"></i> PDF</button>`;
                    }
                }
            ],
            "createdRow": function(row, data, dataIndex) {
                // Rendre toute la ligne cliquable
                const idArrete = data.idArrete;
                if (idArrete) {
                    $(row).css('cursor', 'pointer');
                    $(row).addClass('table-row-clickable');
                    $(row).attr('title', 'Cliquer pour voir les détails');
                    $(row).on('click', function() {
                        showArreteDetails(idArrete);
                    });
                }
            }
        });

        table.on('xhr.dt', function(e, settings, json) {
            if (json && json.recordsFiltered !== undefined) {
                $('#titre').text(`Liste des arrêtés (${json.recordsFiltered})`);
            }
        });

        // ──────────────────────────────────────────────────────────────────
        //  PIPELINE V2 — Lancement et suivi
        // ──────────────────────────────────────────────────────────────────

        window.runPipelineV2 = function(idArrete, btn) {
            const $btn = $(btn);
            $btn.prop('disabled', true).html(
                '<span class="spinner-border spinner-border-sm" role="status"></span>');

            showV2Toast('info', `Pipeline V2 lancé pour l'arrêté #${idArrete}…`);

            $.ajax({
                url: V2_BASE_URL + '/v2/run-full-pipeline',
                method: 'POST',
                contentType: 'application/json',
                timeout: 300000, // 5 min max
                data: JSON.stringify({
                    id_arrete: idArrete,
                    correlation_id: 'ui_' + idArrete + '_' + Date.now(),
                    use_llm_score: true,
                    skip_research: false
                }),
                success: function(resp) {
                    if (resp && resp.ok) {
                        const score = resp.score_global ?? '?';
                        const chaud = resp.dossier_chaud ? ' 🔥' : '';
                        const step = resp.steps && resp.steps.score ? resp.steps.score
                            .urgence_score : null;
                        const urgStr = step !== null ? ` | Urgence : ${step}/100` : '';
                        showV2Toast('success',
                            `#${idArrete} — Score : ${score}/100${urgStr}${chaud}`);
                        // Rechargement de la ligne sans reset pagination
                        $('#tabledata').DataTable().ajax.reload(null, false);
                    } else {
                        const err = (resp && resp.error) ? resp.error : 'Erreur inconnue';
                        showV2Toast('error', `#${idArrete} — Erreur V2 : ${err}`);
                        console.error('V2 error', resp);
                    }
                },
                error: function(xhr, status, error) {
                    const msg = xhr.status === 0 ?
                        'Le serveur FastAPI (port 3000) est inaccessible' :
                        `HTTP ${xhr.status} — ${error}`;
                    showV2Toast('error', `#${idArrete} — ${msg}`);
                    console.error('V2 AJAX error', xhr.responseText);
                },
                complete: function() {
                    $btn.prop('disabled', false).html('<i class="fas fa-robot"></i>');
                }
            });
        };

        // Notification toast légère (ne dépend pas de Bootstrap toast)
        window.showV2Toast = function showV2Toast(type, message) {
            const colors = {
                success: {
                    bg: '#1a6b3c',
                    icon: '✓'
                },
                error: {
                    bg: '#b71c1c',
                    icon: '✗'
                },
                warning: {
                    bg: '#e67e22',
                    icon: '⚠'
                },
                info: {
                    bg: '#1F4E79',
                    icon: '⟳'
                },
            };
            const c = colors[type] || colors.info;

            // Conteneur unique
            let $container = $('#v2-toast-container');
            if (!$container.length) {
                $container = $('<div id="v2-toast-container"></div>').css({
                    position: 'fixed',
                    bottom: '20px',
                    right: '20px',
                    zIndex: 9999,
                    display: 'flex',
                    flexDirection: 'column',
                    gap: '8px'
                }).appendTo('body');
            }

            const $toast = $(`
                <div style="
                    background:${c.bg}; color:#fff; padding:12px 18px; border-radius:6px;
                    box-shadow:0 4px 12px rgba(0,0,0,0.3); font-size:0.9rem;
                    max-width:380px; display:flex; align-items:flex-start; gap:10px;
                    animation: v2FadeIn 0.25s ease;">
                    <span style="font-size:1.1rem; line-height:1;">${c.icon}</span>
                    <span>${message}</span>
                </div>
            `).appendTo($container);

            setTimeout(function() {
                $toast.css({
                    opacity: 0,
                    transition: 'opacity 0.4s'
                });
                setTimeout(function() {
                    $toast.remove();
                }, 420);
            }, type === 'info' ? 3500 : 6000);
        };

        // scroll sync
        $(function() {
            var tableContainer = $(".large-table-container-3");
            var tableElement = $(".large-table-container-3 table");
            var fakeContainer = $(".large-table-fake-top-scroll-container-3");
            var fakeDiv = $(".large-table-fake-top-scroll-container-3 div");
            var tableWidth = tableElement.width() + 50;
            fakeDiv.width(tableWidth);
            fakeContainer.scroll(function() {
                tableContainer.scrollLeft(fakeContainer.scrollLeft());
            });
        });

    });
</script>

<style>
    .large-table-container-3 {
        overflow-x: auto;
    }

    .large-table-fake-top-scroll-container-3 {
        max-height: 20px;
        overflow-x: auto;
    }

    .table-row-clickable:hover {
        background-color: #f0f8ff !important;
    }

    /* ═══ Badges Pipeline V2 ══════════════════════════════════════════ */
    .v2-badge {
        display: inline-block;
        padding: 2px 7px;
        border-radius: 10px;
        font-size: 0.75rem;
        font-weight: 600;
        white-space: nowrap;
        letter-spacing: 0.01em;
    }

    .v2-badge-none {
        background: #e9ecef;
        color: #6c757d;
    }

    .v2-badge-secondary {
        background: #6c757d;
        color: #fff;
    }

    .v2-badge-info {
        background: #17a2b8;
        color: #fff;
    }

    .v2-badge-primary {
        background: #1F4E79;
        color: #fff;
    }

    .v2-badge-warning {
        background: #fd7e14;
        color: #fff;
    }

    .v2-badge-success {
        background: #1a6b3c;
        color: #fff;
    }

    .v2-badge-danger {
        background: #c0392b;
        color: #fff;
    }

    /* ═══ Bouton lancer V2 ════════════════════════════════════════════ */
    .btn-v2 {
        background: linear-gradient(135deg, #1F4E79, #2E75B6);
        color: #fff;
        border: none;
        padding: 2px 7px;
        font-size: 0.78rem;
        border-radius: 4px;
        transition: opacity 0.2s;
    }

    .btn-v2:hover {
        opacity: 0.85;
        color: #fff;
    }

    .btn-v2:disabled {
        opacity: 0.5;
    }

    /* ═══ Animation toast V2 ═════════════════════════════════════════ */
    @keyframes v2FadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .arrete-detail-container {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    }

    .arrete-header {
        border-bottom: 2px solid #e9ecef;
        padding-bottom: 12px;
    }

    .arrete-block {
        padding: 6px 10px;
        border-radius: 4px;
        font-size: 0.88rem;
        line-height: 1.65;
    }

    .arrete-block-icon {
        display: inline-block;
        width: 20px;
        text-align: center;
        margin-right: 4px;
        font-size: 0.75rem;
        opacity: 0.6;
    }

    /* VU — gris léger */
    .arrete-section-vu {
        background: #f8f9fa;
        border-left: 3px solid #adb5bd;
        color: #495057;
    }

    /* CONSIDÉRANT — bleu léger */
    .arrete-section-considerant {
        background: #eaf2f8;
        border-left: 3px solid #2980b9;
        color: #1a3c5e;
    }

    /* ARRÊTE (dispositif) — vert foncé */
    .arrete-section-arrete {
        background: #e8f5e9;
        border-left: 3px solid #27ae60;
        color: #1b5e20;
        font-weight: 600;
    }

    /* Articles — titre vert + corps */
    .arrete-section-article {
        background: #f0faf4;
        border-left: 4px solid #27ae60;
        color: #1a3c2e;
        padding: 8px 12px;
    }

    .arrete-article-title {
        font-size: 0.9rem;
        font-weight: 700;
        margin-bottom: 4px;
        color: #1b5e20;
    }

    /* ANNEXE — brun discret, repliable */
    .arrete-section-annexe {
        background: #fafaf8;
        border-left: 3px solid #a9794e;
        color: #4a3b2a;
    }

    /* Signataire — accent sobre */
    .arrete-section-signataire {
        background: #faf5ff;
        border-left: 3px solid #8e44ad;
        color: #4a235a;
        font-style: italic;
    }

    .arrete-list {
        font-size: 0.88rem;
        line-height: 1.6;
        margin-top: 4px;
        margin-bottom: 2px;
    }

    .arrete-list li {
        margin-bottom: 3px;
    }

    .arrete-texte-integral::-webkit-scrollbar {
        width: 6px;
    }

    .arrete-texte-integral::-webkit-scrollbar-thumb {
        background: #bdc3c7;
        border-radius: 3px;
    }

    .arrete-texte-integral::-webkit-scrollbar-track {
        background: transparent;
    }
</style>

<!-- Modal pour afficher les détails d'un arrêté -->
<div class="modal fade" id="arreteDetailsModal" tabindex="-1" role="dialog" aria-labelledby="arreteDetailsModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl arrete-detail-modal-wide" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #0A1F44; color: #fff;">
                <h5 class="modal-title" id="arreteDetailsModalLabel">
                    <i class="fas fa-file-signature mr-2"></i>Détails de l'arrêté
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #fff;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="arreteDetailsContent">
                    <div class="text-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Chargement...</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                <button id="arreteDetailsPdfBtn" class="btn btn-danger d-none" onclick="openPdfViewerFromModal()">
                    <i class="fas fa-file-pdf mr-2"></i>Voir le PDF
                </button>
                <button id="arreteDetailsDocsBtn" class="btn btn-success d-none"
                    onclick="openDocumentsModal(_currentArreteId)">
                    <i class="fas fa-envelope-open-text mr-2"></i>Documents générés
                    <span id="arreteDetailsDocsBadge" class="badge badge-light ml-1"></span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ══ Modal Documents générés V2 ═══════════════════════════════════════ -->
<div class="modal fade" id="documentsModal" tabindex="-1" role="dialog" aria-labelledby="documentsModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#1a6b3c;color:#fff;">
                <h5 class="modal-title" id="documentsModalLabel">
                    <i class="fas fa-envelope-open-text mr-2"></i>Documents générés — Validation &amp; Envoi
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="documentsModalBody">
                <div class="text-center py-4">
                    <div class="spinner-border text-success" role="status"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<!-- ══ Modal Lecture contenu document ═══════════════════════════════════ -->
<div class="modal fade" id="docContentModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document" style="max-width:92vw;">
        <div class="modal-content">
            <div class="modal-header" style="background:#1F4E79;color:#fff;">
                <h5 class="modal-title" id="docContentModalLabel">
                    <i class="fas fa-file-alt mr-2"></i>Contenu du document
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="docContentModalBody" style="max-height:72vh;overflow-y:auto;background:#f8fafc;">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                <button type="button" class="btn btn-success" id="docContentApproveBtn">
                    <i class="fas fa-check mr-1"></i>Approuver &amp; préparer l'envoi
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal visionneur PDF -->
<div class="modal fade" id="pdfViewerModal" tabindex="-1" role="dialog" aria-labelledby="pdfViewerModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document" style="max-width:95vw;">
        <div class="modal-content" style="height:90vh;">
            <div class="modal-header" style="background-color: #c0392b; color: #fff;">
                <h5 class="modal-title" id="pdfViewerModalLabel">
                    <i class="fas fa-file-pdf mr-2"></i>PDF de l'arrêté
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0" style="height:calc(90vh - 56px - 56px); overflow:hidden;">
                <iframe id="pdfViewerFrame" src="" style="width:100%;height:100%;border:none;"></iframe>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                <a id="pdfViewerDownload" href="#" target="_blank" class="btn btn-outline-danger">
                    <i class="fas fa-external-link-alt mr-1"></i>Ouvrir dans un onglet
                </a>
            </div>
        </div>
    </div>
</div>

<script src="<?= URLROOT ?>/public/js/arrete-ti.js"></script>
<script type="text/javascript">
    var _currentArreteId = null;
    var _currentPdfUrl = null;

    function openPdfViewer(idArrete) {
        const pdfUrl = '<?= URLROOT ?>/public/json/arrete/pdf.php?idArrete=' + idArrete + '&inline=1';
        _currentPdfUrl = pdfUrl;
        document.getElementById('pdfViewerFrame').src = pdfUrl;
        document.getElementById('pdfViewerDownload').href = pdfUrl;
        $('#pdfViewerModal').modal('show');
    }

    function openPdfViewerFromModal() {
        if (_currentArreteId) openPdfViewer(_currentArreteId);
    }

    // Fermer l'iframe quand le modal se ferme (évite que le PDF continue à charger)
    $('#pdfViewerModal').on('hidden.bs.modal', function() {
        document.getElementById('pdfViewerFrame').src = '';
    });

    // Fonction réutilisable pour afficher les détails d'un arrêté
    function showArreteDetails(idArrete) {
        _currentArreteId = idArrete;
        if (!idArrete) {
            alert('Erreur: ID arrêté manquant');
            return;
        }

        // Afficher le modal avec spinner
        $('#arreteDetailsModalLabel').html('<i class="fas fa-file-signature mr-2"></i>Détails de l\'arrêté');
        $('#arreteDetailsContent').html(
            '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="sr-only">Chargement...</span></div></div>'
        );
        $('#arreteDetailsPdfBtn').addClass('d-none');
        $('#arreteDetailsModal').modal('show');

        // Récupérer les détails de l'arrêté
        const url = '<?= URLROOT ?>/public/json/arrete/arrete.php?action=getArreteDetails&idArrete=' + idArrete;
        $.ajax({
            url: url,
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success && response.data) {
                    displayArreteDetails(response.data);
                } else {
                    $('#arreteDetailsContent').html(
                        '<div class="alert alert-danger">Erreur lors du chargement des détails: ' +
                        (response.message || 'Erreur inconnue') + '</div>'
                    );
                }
            },
            error: function(xhr, status, error) {
                console.error('Erreur AJAX:', error, xhr.responseText);
                let detail = '';
                try {
                    const j = JSON.parse(xhr.responseText || '{}');
                    if (j.message) {
                        detail = '<br><small class="text-monospace">' + $('<div/>').text(j.message).html() +
                            '</small>';
                    }
                } catch (e) {
                    /* ignore */
                }
                $('#arreteDetailsContent').html(
                    '<div class="alert alert-danger">Erreur lors du chargement des détails de l\'arrêté.' +
                    detail + '</div>'
                );
            }
        });
    }

    // Fonction pour supprimer un arrêté
    function deleteArrete(idArrete) {
        if (!idArrete) {
            alert('Erreur: ID arrêté manquant');
            return;
        }

        if (!confirm("Voulez-vous vraiment supprimer cet arrêté ?")) {
            return;
        }

        $.ajax({
            url: '<?= URLROOT ?>/public/json/arrete/arrete.php?action=deleteArrete',
            type: 'POST',
            dataType: 'json',
            data: {
                idArrete: idArrete
            },
            success: function(response) {
                if (response.success) {
                    alert('Arrêté supprimé avec succès.');
                    $('#tabledata').DataTable().ajax.reload(null, false);
                } else {
                    alert('Erreur lors de la suppression: ' + (response.message || 'Erreur inconnue'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Erreur AJAX:', error);
                alert("Erreur lors de la suppression de l'arrêté.");
            }
        });
    }

    // ═══════════════════════════════════════════════════════════════════
    //  AFFICHAGE DÉTAIL ARRÊTÉ — Vue structurée et lisible
    // ═══════════════════════════════════════════════════════════════════

    function displayArreteDetails(data) {

        // ── Utilitaires ─────────────────────────────────────────────────
        const esc = (text) => {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        };

        const formatDate = (dateStr) => {
            if (!dateStr) return '<span class="text-muted">N/A</span>';
            try {
                const d = new Date(dateStr);
                if (isNaN(d.getTime())) return esc(dateStr);
                return d.toLocaleDateString('fr-FR', {
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
                });
            } catch (e) {
                return esc(dateStr);
            }
        };

        // ── Badge de type d'arrêté avec couleurs sémantiques ───────────
        const typeBadge = (type) => {
            if (!type) return '';
            const colors = {
                'PERIL_IMMINENT': 'background:#c0392b;color:#fff',
                'PERIL_ORDINAIRE': 'background:#e67e22;color:#fff',
                'INSALUBRITE': 'background:#8e44ad;color:#fff',
                'MISE_EN_SECURITE': 'background:#2980b9;color:#fff',
                'INTERDICTION_OCCUPER': 'background:#e74c3c;color:#fff',
                'EVACUATION': 'background:#c0392b;color:#fff;',
                'MISE_EN_DEMEURE': 'background:#d35400;color:#fff',
                'FERMETURE_ADMIN': 'background:#7f8c8d;color:#fff',
            };
            const labels = {
                'PERIL_IMMINENT': 'Péril imminent',
                'PERIL_ORDINAIRE': 'Péril ordinaire',
                'INSALUBRITE': 'Insalubrité',
                'MISE_EN_SECURITE': 'Mise en sécurité',
                'INTERDICTION_OCCUPER': 'Interdiction d\'occuper',
                'EVACUATION': 'Évacuation',
                'MISE_EN_DEMEURE': 'Mise en demeure',
                'FERMETURE_ADMIN': 'Fermeture administrative',
            };
            const style = colors[type] || 'background:#6c757d;color:#fff';
            const label = labels[type] || type;
            return `<span class="badge px-3 py-2" style="${style};font-size:0.85rem;border-radius:4px;">${esc(label)}</span>`;
        };

        // ── Formateur de texte intégral — Détecte les sections juridiques ──
        const formatArreteText = (text) => {
            if (!text) return '<span class="text-muted font-italic">Aucun texte disponible</span>';
            let t = text.toString().replace(/\r\n?/g, '\n').trim();
            if (!t) return '<span class="text-muted font-italic">Aucun texte disponible</span>';

            // ── Étape 1 : Nettoyer les artefacts PDF ──
            t = t.replace(/(?:Publié|publie)\s+le\s+\d{1,2}\/\d{1,2}\/\d{4}/gi, '');
            if (/envoy[ée]\s+en\s+pr[ée]fecture/i.test(t) && /re[çc]u\s+en\s+pr[ée]fecture/i.test(t)) {
                t = t.replace(/^\s*(?:Publié|publie)\s+le\b.*$/gim, '');
            }
            t = t.replace(/Page\s+\d+\s*\/\s*\d+/gi, '');
            // Numéros de page seuls sur une ligne
            t = t.replace(/^\s*\d{1,3}\s*$/gm, '');
            // En-têtes de page répétés (titre arrêté répété au haut de chaque page PDF)
            t = t.replace(/^Arr[êe]t[eé]\s+pr[eé]fectoral\s+n[°o\xb0]\s*\S+[^\n]*/gim, '');
            t = t.trim();
            if (!t) return '<span class="text-muted font-italic">Texte non disponible (PDF scanné)</span>';

            // ── Étape 2 : Injecter des doubles sauts de ligne avant chaque section ──
            // Cas A — texte avec \n simples (extraction PDF ligne par ligne)
            t = t.replace(/\n(VU\s)/gi, '\n\n$1');
            t = t.replace(/\n(CONSID[EÉ]RANT\b)/gi, '\n\n$1');
            t = t.replace(/\n(ARTICLE\s+\d)/gi, '\n\n$1');
            t = t.replace(/\n(ANNEXE\b)/gi, '\n\n$1');
            t = t.replace(/\n(SUR\s+PROPOSITION\b)/gi, '\n\n$1');
            t = t.replace(/\n(Fait\s+[àa]\s+\w)/gi, '\n\n$1');
            t = t.replace(/\n(Pour\s+le\s+pr[eé]fet\b)/gi, '\n\n$1');
            t = t.replace(/\n(Le\s+Pr[eé]fet\b)/gi, '\n\n$1');
            t = t.replace(/\n((?:Le|La)\s+Maire\b)/gi, '\n\n$1');
            t = t.replace(/\n(ARR[ÊE]T[EÉ]\s*\n)/gi, '\n\n$1');
            // Cas B — tout collé sans \n (ancien format norm_text)
            if (t.split('\n').length < 4 && t.length > 300) {
                t = t
                    .replace(/([;.])\s+(VU\s)/gi, '$1\n\n$2')
                    .replace(/([;.])\s+(CONSID[EÉ]RANT\b)/gi, '$1\n\n$2')
                    .replace(/([;:])\s+(ARTICLE\s+\d)/gi, '$1\n\n$2')
                    .replace(/([;.])\s+(ANNEXE\b)/gi, '$1\n\n$2')
                    .replace(/([;:])\s+(SUR\s+PROPOSITION\b)/gi, '$1\n\n$2')
                    .replace(/([;.])\s+(Fait\s+[àa]\s+\w)/gi, '$1\n\n$2')
                    .replace(/([;.])\s+(Le\s+Pr[eé]fet\b)/gi, '$1\n\n$2');
            }
            t = t.replace(/\n{3,}/g, '\n\n').trim();

            // ── Étape 3 : Découper en blocs ──
            const blocks = t.split(/\n{2,}/).map(b => b.trim()).filter(Boolean);

            // ── Étape 4 : Patterns de sections juridiques ──
            const sectionPatterns = [{
                    re: /^VU\b/i,
                    cls: 'arrete-section-vu',
                    icon: 'fas fa-eye'
                },
                {
                    re: /^CONSID[EÉ]RANT\b/i,
                    cls: 'arrete-section-considerant',
                    icon: 'fas fa-balance-scale'
                },
                {
                    re: /^ARR[ÊE]T[EÉ]\s*$/i,
                    cls: 'arrete-section-arrete',
                    icon: 'fas fa-gavel'
                },
                {
                    re: /^ARTICLE\s+\d+/i,
                    cls: 'arrete-section-article',
                    icon: 'fas fa-paragraph'
                },
                {
                    re: /^ANNEXE\b/i,
                    cls: 'arrete-section-annexe',
                    icon: 'fas fa-paperclip'
                },
                {
                    re: /^SUR\s+PROPOSITION\b/i,
                    cls: 'arrete-section-signataire',
                    icon: 'fas fa-user-tie'
                },
                {
                    re: /^(?:Fait\s+[àa]|Pour\s+le\s+pr[eé]fet|Le\s+Pr[eé]fet|(?:Le|La)\s+Maire)\b/i,
                    cls: 'arrete-section-signataire',
                    icon: 'fas fa-user-tie'
                },
            ];

            // ── Étape 5 : Formater les lignes d'un bloc (texte + listes imbriquées) ──
            const fmtLines = (lines) => {
                let html = '';
                let liBuffer = [];
                const flushLi = () => {
                    if (liBuffer.length) {
                        html += '<ul class="arrete-list pl-4">' + liBuffer.join('') + '</ul>';
                        liBuffer = [];
                    }
                };
                lines.forEach((line, i) => {
                    if (/^[-–•]\s+/.test(line)) {
                        liBuffer.push('<li>' + esc(line.replace(/^[-–•]\s+/, '')) + '</li>');
                    } else {
                        flushLi();
                        if (i > 0 && html && !html.endsWith('>')) html += '<br>';
                        html += esc(line);
                    }
                });
                flushLi();
                return html;
            };

            // ── Étape 6 : Rendu de chaque bloc ──
            return blocks.map((block, idx) => {
                let lines = block.split('\n').map(l => l.trim()).filter(Boolean);
                if (!lines.length) return '';
                let entetePrefix = '';
                if (idx === 0 && typeof window.formatArreteEnteteAdministratif === 'function') {
                    const jurIdx = lines.findIndex(l =>
                        /^VU\b/i.test(l) || /^CONSID[EÉ]RANT\b/i.test(l) || /^ARTICLE\s+\d/i.test(l) ||
                        /^ARR[ÊE]T[EÉ]\s*$/i.test(l) || /^ANNEXE\b/i.test(l)
                    );
                    if (jurIdx > 0) {
                        entetePrefix = window.formatArreteEnteteAdministratif(lines.slice(0, jurIdx), esc);
                        lines = lines.slice(jurIdx);
                    } else if (jurIdx === -1 && lines.some(l => /^\s*:\s*\S/.test(l))) {
                        entetePrefix = window.formatArreteEnteteAdministratif(lines, esc);
                        lines = [];
                    }
                    if (!lines.length) return entetePrefix;
                }

                let matched = null;
                for (const sp of sectionPatterns) {
                    if (sp.re.test(lines[0])) {
                        matched = sp;
                        break;
                    }
                }

                // ARTICLE : titre mis en valeur + corps avec listes
                if (matched && matched.cls === 'arrete-section-article') {
                    const title = '<strong>' + esc(lines[0]) + '</strong>';
                    const body = lines.length > 1 ?
                        '<div class="mt-1" style="padding-left:4px;">' + fmtLines(lines.slice(1)) + '</div>' :
                        '';
                    return '<div class="arrete-block ' + matched.cls + ' mb-3">' +
                        '<div class="arrete-article-title"><i class="' + matched.icon + ' mr-1"></i>' + title +
                        '</div>' +
                        body + '</div>';
                }

                // ANNEXE : titre visible + corps collapsible
                if (matched && matched.cls === 'arrete-section-annexe') {
                    const colId = 'arrAnnexe_' + idx;
                    const body = lines.length > 1 ? fmtLines(lines.slice(1)) : '';
                    return '<div class="arrete-block ' + matched.cls + ' mb-2">' +
                        '<div style="cursor:pointer;display:flex;justify-content:space-between;align-items:center;" ' +
                        'onclick="var el=document.getElementById(\'' + colId +
                        '\');el.style.display=el.style.display===\'none\'?\'block\':\'none\';">' +
                        '<span><span class="arrete-block-icon"><i class="' + matched.icon +
                        '"></i></span> <strong>' + esc(lines[0]) + '</strong></span>' +
                        '<i class="fas fa-chevron-down text-muted" style="font-size:0.75rem;"></i></div>' +
                        (body ? '<div id="' + colId +
                            '" style="display:none;font-size:0.85rem;padding-top:6px;">' + body + '</div>' : ''
                        ) +
                        '</div>';
                }

                if (matched && matched.cls === 'arrete-section-signataire' && /^Fait\s+[àa]/i.test(lines[0] || '')) {
                    var piedHtml = (typeof window.formatArretePiedHtml === 'function')
                        ? window.formatArretePiedHtml(lines, esc)
                        : fmtLines(lines);
                    return entetePrefix + '<div class="arrete-block ' + matched.cls + ' arrete-section-pied mb-3">' + piedHtml + '</div>';
                }

                // Sections standard (VU, CONSIDÉRANT, ARRÊTE, signataire)
                if (matched) {
                    return '<div class="arrete-block ' + matched.cls + ' mb-2">' +
                        '<span class="arrete-block-icon"><i class="' + matched.icon + '"></i></span> ' +
                        fmtLines(lines) + '</div>';
                }

                // Bloc générique (en-tête, conclusion…)
                return entetePrefix + '<p class="arrete-block mb-2">' + fmtLines(lines) + '</p>';
            }).join('');
        };

        // ── Construction du HTML ────────────────────────────────────────
        let html = '<div class="arrete-detail-container">';

        // ─ En-tête : référence + type + date ─
        html += '<div class="arrete-header mb-4">';
        html += '  <div class="d-flex align-items-start justify-content-between flex-wrap">';
        html += '    <div>';
        html += '      <h4 class="mb-1" style="color:#0A1F44;font-weight:700;">' +
            esc(data.titreArrete || data.numeroArrete || 'Arrêté') + '</h4>';
        if (data.numeroArrete && data.titreArrete) {
            html += '  <span class="text-muted" style="font-size:0.9rem;">Réf. ' + esc(data.numeroArrete) + '</span>';
        }
        html += '    </div>';
        html += '    <div class="text-right mt-1">';
        html += typeBadge(data.typeArrete);
        if (data.dateArrete) {
            html += '<br><small class="text-muted mt-1 d-inline-block"><i class="far fa-calendar-alt mr-1"></i>' +
                formatDate(data.dateArrete) + '</small>';
        }
        html += '    </div>';
        html += '  </div>';
        html += '</div>';

        // ─ Cartes info : 2 colonnes ─
        html += '<div class="row">';

        // Carte gauche : Localisation
        html += '<div class="col-md-6 mb-3">';
        html += '  <div class="card border-0 shadow-sm h-100">';
        html +=
            '    <div class="card-header border-0" style="background:#f0f4f8;"><i class="fas fa-map-marker-alt mr-2" style="color:#2980b9;"></i><strong>Localisation</strong></div>';
        html += '    <div class="card-body py-2">';
        html += '      <table class="table table-sm table-borderless mb-0" style="font-size:0.9rem;">';
        html += '        <tr><td class="text-muted" style="width:35%;">Commune</td><td class="font-weight-bold">' + esc(data
            .communeArrete || 'N/A') + '</td></tr>';
        html += '        <tr><td class="text-muted">Département</td><td>' + esc(data.departementArrete || 'N/A') +
            '</td></tr>';
        if (data.portailCodeInsee) {
            html += '    <tr><td class="text-muted">Code INSEE</td><td>' + esc(data.portailCodeInsee) + '</td></tr>';
        }
        if (data.portailCodePostal) {
            html += '    <tr><td class="text-muted">Code postal</td><td>' + esc(data.portailCodePostal) + '</td></tr>';
        }
        html += '      </table>';
        html += '    </div>';
        html += '  </div>';
        html += '</div>';

        // Carte droite : Autorité
        html += '<div class="col-md-6 mb-3">';
        html += '  <div class="card border-0 shadow-sm h-100">';
        html +=
            '    <div class="card-header border-0" style="background:#f0f4f8;"><i class="fas fa-university mr-2" style="color:#8e44ad;"></i><strong>Autorité émettrice</strong></div>';
        html += '    <div class="card-body py-2">';
        html += '      <table class="table table-sm table-borderless mb-0" style="font-size:0.9rem;">';
        html += '        <tr><td class="text-muted" style="width:35%;">Type</td><td class="font-weight-bold">' + esc(data
            .autoriteType || 'N/A') + '</td></tr>';
        html += '        <tr><td class="text-muted">Signataire</td><td>' + esc(data.autoriteEmettrice || 'N/A') +
            '</td></tr>';
        if (data.portailCommuneNom) {
            html += '    <tr><td class="text-muted">Portail</td><td>' + esc(data.portailCommuneNom) + '</td></tr>';
        }
        html += '        <tr><td class="text-muted">Enregistré le</td><td>' + formatDate(data.dateCreation) + '</td></tr>';
        html += '      </table>';
        html += '    </div>';
        html += '  </div>';
        html += '</div>';
        html += '</div>'; // row

        // ─ Immeubles associés (tous les liens wbccgroup_arrete_immeuble) ─
        html += '<div class="card border-0 shadow-sm mb-3">';
        html +=
            '  <div class="card-header border-0" style="background:#f0f4f8;"><i class="fas fa-building mr-2" style="color:#27ae60;"></i><strong>Immeuble(s) associé(s)</strong></div>';
        html += '  <div class="card-body py-2">';
        const immeubles = (data.immeubles || '').split('||').filter(Boolean);
        if (immeubles.length === 0) {
            html +=
                '<p class="text-muted mb-0 small"><i class="fas fa-info-circle mr-1"></i>Aucun immeuble lié pour l’instant (extraction phase 3 ou liaison CRM).</p>';
        } else {
            immeubles.forEach(function(immeuble) {
                const parts = immeuble.split(':');
                const idImmeuble = parts[0] || '';
                const adressePrincipale = (parts[3] || '').trim();
                const displayName = adressePrincipale || 'Immeuble #' + idImmeuble;
                if (idImmeuble) {
                    const url = '<?= $detailImmeubleBaseUrl ?>' + idImmeuble + '#arretes';
                    html += '<div class="d-flex align-items-center py-1">';
                    html += '  <i class="fas fa-building mr-3" style="color:#27ae60;font-size:1.2rem;"></i>';
                    html += '  <div>';
                    html += '    <a href="' + esc(url) +
                        '" target="_blank" class="font-weight-bold" style="color:#0A1F44;">' + esc(
                            displayName) + '</a>';
                    html += '  </div>';
                    html += '</div>';
                }
            });
        }
        html += '  </div>';
        html += '</div>';

        // ─ Contacts liés (via immeuble : wbccgroup_contact_immeuble) ─
        const contacts = (data.contacts || '').split('||').filter(Boolean);
        const contactsCollapseId = 'contactsCollapse_' + (data.idArrete || 'x');
        html += '<div class="card border-0 shadow-sm mb-3">';
        html +=
            '  <div class="card-header border-0 d-flex align-items-center justify-content-between" style="background:#f0f4f8;border-left:4px solid #2980b9;cursor:pointer;" data-toggle="collapse" data-target="#' +
            contactsCollapseId + '">';
        html +=
            '    <div><i class="fas fa-user mr-2" style="color:#2980b9;"></i><strong>Contact(s) lié(s)</strong><span class="badge badge-secondary ml-2">' +
            contacts.length + '</span></div>';
        html += '    <i class="fas fa-chevron-down toggle-icon text-muted"></i>';
        html += '  </div>';
        html += '  <div id="' + contactsCollapseId + '" class="collapse">';
        html += '    <div class="card-body py-2">';
        if (contacts.length === 0) {
            html +=
                '<p class="text-muted mb-0 small"><i class="fas fa-info-circle mr-1"></i>Aucun contact lié aux immeubles de cet arrêté.</p>';
        } else {
            contacts.forEach(function(line) {
                const idx = line.indexOf(':');
                const idContact = idx >= 0 ? line.slice(0, idx).trim() : line.trim();
                const rest = idx >= 0 ? line.slice(idx + 1) : '';
                const liaIdx = rest.lastIndexOf(':');
                const nom = (liaIdx >= 0 ? rest.slice(0, liaIdx) : rest).trim() || 'Contact';
                const liaison = liaIdx >= 0 ? rest.slice(liaIdx + 1).trim() : '';
                const url = URLROOT + '/ContactGroup/contact/' + encodeURIComponent(idContact);
                html += '<div class="d-flex align-items-center py-1">';
                html += '  <i class="fas fa-user mr-3 text-muted"></i>';
                html += '  <div>';
                html += '    <a href="' + esc(url) +
                    '" target="_blank" class="font-weight-bold" style="color:#0A1F44;">' + esc(nom) + '</a>';
                if (liaison) {
                    html += '<br><small class="text-muted">' + esc(liaison) + '</small>';
                }
                html += '  </div>';
                html += '</div>';
            });
        }
        html += '    </div>';
        html += '  </div>';
        html += '</div>';

        // ─ Sociétés liées (via immeuble : wbccgroup_company_immeuble) ─
        const companies = (data.companies || '').split('||').filter(Boolean);
        const companiesCollapseId = 'companiesCollapse_' + (data.idArrete || 'x');
        html += '<div class="card border-0 shadow-sm mb-3">';
        html +=
            '  <div class="card-header border-0 d-flex align-items-center justify-content-between" style="background:#f0f4f8;border-left:4px solid #8e44ad;cursor:pointer;" data-toggle="collapse" data-target="#' +
            companiesCollapseId + '">';
        html +=
            '    <div><i class="fas fa-briefcase mr-2" style="color:#8e44ad;"></i><strong>Société(s) liée(s)</strong><span class="badge badge-secondary ml-2">' +
            companies.length + '</span></div>';
        html += '    <i class="fas fa-chevron-down toggle-icon text-muted"></i>';
        html += '  </div>';
        html += '  <div id="' + companiesCollapseId + '" class="collapse">';
        html += '    <div class="card-body py-2">';
        if (companies.length === 0) {
            html +=
                '<p class="text-muted mb-0 small"><i class="fas fa-info-circle mr-1"></i>Aucune société liée aux immeubles de cet arrêté.</p>';
        } else {
            companies.forEach(function(line) {
                const idx = line.indexOf(':');
                const idCompany = idx >= 0 ? line.slice(0, idx).trim() : line.trim();
                const rest = idx >= 0 ? line.slice(idx + 1) : '';
                const liaIdx = rest.lastIndexOf(':');
                const name = (liaIdx >= 0 ? rest.slice(0, liaIdx) : rest).trim() || 'Société';
                const liaison = liaIdx >= 0 ? rest.slice(liaIdx + 1).trim() : '';
                const url = URLROOT + '/CompanyGroup/company/' + encodeURIComponent(idCompany);
                html += '<div class="d-flex align-items-center py-1">';
                html += '  <i class="fas fa-briefcase mr-3 text-muted"></i>';
                html += '  <div>';
                html += '    <a href="' + esc(url) +
                    '" target="_blank" class="font-weight-bold" style="color:#0A1F44;">' + esc(name) + '</a>';
                if (liaison) {
                    html += '<br><small class="text-muted">' + esc(liaison) + '</small>';
                }
                html += '  </div>';
                html += '</div>';
            });
        }
        html += '    </div>';
        html += '  </div>';
        html += '</div>';

        // ─ Mesures imposées ─
        if (data.mesuresImposees) {
            html += '<div class="card border-0 shadow-sm mb-3">';
            html += '  <div class="card-header border-0" style="background:#fef5e7;border-left:4px solid #e67e22;">';
            html +=
                '    <i class="fas fa-exclamation-triangle mr-2" style="color:#e67e22;"></i><strong>Mesures imposées</strong>';
            html += '  </div>';
            html += '  <div class="card-body"><div class="text-justify" style="font-size:0.9rem;line-height:1.6;">' +
                formatArreteText(data.mesuresImposees) + '</div></div>';
            html += '</div>';
        }

        // ─ Délais et échéances ─
        if (data.delaisEcheances) {
            html += '<div class="card border-0 shadow-sm mb-3">';
            html += '  <div class="card-header border-0" style="background:#fef5e7;border-left:4px solid #d35400;">';
            html += '    <i class="far fa-clock mr-2" style="color:#d35400;"></i><strong>Délais et échéances</strong>';
            html += '  </div>';
            html += '  <div class="card-body"><div class="text-justify" style="font-size:0.9rem;line-height:1.6;">' +
                formatArreteText(data.delaisEcheances) + '</div></div>';
            html += '</div>';
        }

        // ─ Texte intégral (repliable) ─
        if (data.texteIntegral) {
            const collapseId = 'texteIntegralCollapse_' + (data.idArrete || 'x');
            html += '<div class="card border-0 shadow-sm mb-3">';
            html +=
                '  <div class="card-header border-0" style="background:#f8f9fa;border-left:4px solid #6c757d;cursor:pointer;" data-toggle="collapse" data-target="#' +
                collapseId + '">';
            html +=
                '    <i class="fas fa-file-alt mr-2" style="color:#6c757d;"></i><strong>Texte intégral</strong> <small class="text-muted ml-2">(cliquer pour déplier)</small>';
            html += '  </div>';
            html += '  <div id="' + collapseId + '" class="collapse">';
            html +=
                '    <div class="card-body"><div class="text-justify" style="font-size:0.85rem;line-height:1.6;max-height:420px;overflow-y:auto;">' +
                formatArreteText(data.texteIntegral) + '</div></div>';
            html += '  </div>';
            html += '</div>';
        }

        // ─ Documents générés par le pipeline V2 ─────────────────────────
        const docsGeneres = data.documents_generes || [];
        const docsCollapseId = 'docsGenCollapse_' + (data.idArrete || 'x');
        html += '<div class="card border-0 shadow-sm mb-3">';
        html +=
            '  <div class="card-header border-0 d-flex align-items-center justify-content-between" style="background:#f0faf0;border-left:4px solid #27ae60;cursor:pointer;" data-toggle="collapse" data-target="#' +
            docsCollapseId + '">';
        html +=
            '    <div><i class="fas fa-file-alt mr-2" style="color:#27ae60;"></i><strong>Documents générés</strong><span class="badge badge-secondary ml-2">' +
            docsGeneres.length + '</span></div>';
        html += '    <i class="fas fa-chevron-down toggle-icon text-muted"></i>';
        html += '  </div>';
        html += '  <div id="' + docsCollapseId + '" class="collapse' + (docsGeneres.length > 0 ? ' show' : '') + '">';
        html += '    <div class="card-body p-2">';
        if (docsGeneres.length === 0) {
            html +=
                '<p class="text-muted mb-0 small"><i class="fas fa-info-circle mr-1"></i>Aucun document généré — relancez le pipeline V2 pour générer des courriers et rapports.</p>';
        } else {
            const docTypeLabels = {
                'courrier_proprietaire': {
                    label: 'Courrier propriétaire',
                    icon: 'fa-envelope',
                    color: '#2980b9'
                },
                'rapport_strategique': {
                    label: 'Rapport stratégique',
                    icon: 'fa-chart-bar',
                    color: '#8e44ad'
                },
                'fiche_cible': {
                    label: 'Fiche cible',
                    icon: 'fa-crosshairs',
                    color: '#e67e22'
                },
            };
            const channelLabels = {
                'email': '<span class="badge badge-info">Email</span>',
                'postal': '<span class="badge badge-secondary">Postal</span>',
                'note_interne': '<span class="badge badge-light border">Note interne</span>',
                'sms': '<span class="badge badge-warning">SMS</span>',
            };
            const sendStatusLabels = {
                'draft': '<span class="badge badge-light border text-muted">Brouillon</span>',
                'ready': '<span class="badge badge-primary">Prêt</span>',
                'approved': '<span class="badge badge-success">Approuvé</span>',
                'sent': '<span class="badge badge-success">✓ Envoyé</span>',
                'failed': '<span class="badge badge-danger">Échec</span>',
                'canceled': '<span class="badge badge-secondary">Annulé</span>',
            };
            const pendingValidation = docsGeneres.filter(function(d) {
                return d.validation_humaine_requise && d.send_status !== 'rejected' && d.send_status !==
                    'sent';
            }).length;
            if (pendingValidation > 0) {
                html += '<div class="alert alert-warning py-2 mb-2" style="font-size:0.85rem;">' +
                    '<i class="fas fa-exclamation-triangle mr-2"></i><strong>' + pendingValidation +
                    ' document(s) en attente de validation</strong> — lisez, puis approuvez ou rejetez directement ci-dessous.' +
                    '</div>';
            }
            html += '<div class="list-group list-group-flush">';
            docsGeneres.forEach(function(doc) {
                const tInfo = docTypeLabels[doc.document_type] || {
                    label: doc.document_type,
                    icon: 'fa-file',
                    color: '#6c757d'
                };
                const qaColor = doc.qa_score >= 75 ? '#27ae60' : doc.qa_score >= 50 ? '#e67e22' : '#e74c3c';
                const qaIcon = doc.qa_score >= 75 ? 'fa-check-circle' : doc.qa_score >= 50 ?
                    'fa-exclamation-circle' : 'fa-times-circle';
                const chanHtml = channelLabels[doc.channel] || ('<span class="badge badge-light">' + esc(doc
                    .channel) + '</span>');
                const statHtml = sendStatusLabels[doc.send_status] || ('<span class="badge badge-light">' + esc(doc
                    .send_status) + '</span>');

                const idArreteSafe = parseInt(data.idArrete, 10) || 0;
                const docIdSafe = parseInt(doc.id, 10) || 0;
                const canApprove = doc.send_status !== 'approved' && doc.send_status !== 'sent' && doc
                    .send_status !== 'rejected';
                const canReject = doc.send_status !== 'rejected' && doc.send_status !== 'sent';

                html += '<div class="list-group-item list-group-item-action p-2" style="border-left:3px solid ' +
                    tInfo.color + ';">';
                html += '  <div class="d-flex align-items-start justify-content-between flex-wrap">';
                html += '    <div>';
                html += '      <i class="fas ' + tInfo.icon + ' mr-1" style="color:' + tInfo.color + ';"></i>';
                html += '      <strong style="font-size:0.9rem;">' + esc(tInfo.label) + '</strong>';
                if (doc.recipient_nom) {
                    html += '      <span class="text-muted ml-2" style="font-size:0.85rem;">→ ' + esc(doc
                        .recipient_nom) + '</span>';
                }
                html += '    </div>';
                html += '    <div class="d-flex align-items-center" style="gap:4px;">';
                html += chanHtml + ' ' + statHtml;
                if (doc.qa_score !== null && doc.qa_score !== undefined) {
                    html += ' <span style="font-size:0.8rem;color:' + qaColor + ';"><i class="fas ' + qaIcon +
                        ' mr-1"></i>QA&nbsp;' + doc.qa_score + '/100</span>';
                }
                html += '    </div>';
                html += '  </div>';
                if (doc.sujet) {
                    html +=
                        '  <div class="mt-1" style="font-size:0.82rem;color:#555;"><i class="fas fa-heading mr-1"></i>' +
                        esc(doc.sujet) + '</div>';
                }
                if (doc.validation_humaine_requise && canApprove) {
                    html +=
                        '  <div class="mt-1"><span class="badge badge-warning" style="font-size:0.75rem;"><i class="fas fa-user-check mr-1"></i>Validation humaine requise</span></div>';
                }

                html += '  <div class="mt-2 d-flex flex-wrap justify-content-end" style="gap:4px;">';
                html += '    <button type="button" class="btn btn-xs btn-outline-info" title="Lire le document" onclick="readDocument(' +
                    docIdSafe + ', ' + idArreteSafe + ')"><i class="fas fa-eye mr-1"></i>Lire</button>';
                if (canApprove) {
                    html += '    <button type="button" class="btn btn-xs btn-success" title="Approuver le document" onclick="approveDocumentInline(' +
                        docIdSafe + ', ' + idArreteSafe + ')"><i class="fas fa-check mr-1"></i>Approuver</button>';
                }
                if (canReject) {
                    html += '    <button type="button" class="btn btn-xs btn-danger" title="Rejeter le document" onclick="rejectDocumentInline(' +
                        docIdSafe + ', ' + idArreteSafe + ')"><i class="fas fa-times mr-1"></i>Rejeter</button>';
                }
                if (doc.channel === 'postal') {
                    html += '    <a class="btn btn-xs btn-outline-secondary" title="Télécharger le courrier PDF imprimable" href="' +
                        API_DOC + '?action=downloadDocumentPdf&idDocument=' + docIdSafe +
                        '" target="_blank"><i class="fas fa-print mr-1"></i>Imprimer</a>';
                }
                html += '  </div>';

                html += '</div>';
            });
            html += '</div>';
        }
        html += '    </div>';
        html += '  </div>';
        html += '</div>';

        // ─ Tâches CRM (wbccgroup_task) ───────────────────────────────────
        const tasks = data.tasks || [];
        const tasksCollapseId = 'tasksCollapse_' + (data.idArrete || 'x');
        html += '<div class="card border-0 shadow-sm mb-3">';
        html +=
            '  <div class="card-header border-0 d-flex align-items-center justify-content-between" style="background:#f5f0ff;border-left:4px solid #8e44ad;cursor:pointer;" data-toggle="collapse" data-target="#' +
            tasksCollapseId + '">';
        html +=
            '    <div><i class="fas fa-tasks mr-2" style="color:#8e44ad;"></i><strong>Tâches CRM</strong><span class="badge badge-secondary ml-2">' +
            tasks.length + '</span></div>';
        html += '    <i class="fas fa-chevron-down toggle-icon text-muted"></i>';
        html += '  </div>';
        html += '  <div id="' + tasksCollapseId + '" class="collapse' + (tasks.length > 0 ? ' show' : '') + '">';
        html += '    <div class="card-body p-2">';
        if (tasks.length === 0) {
            html +=
                '<p class="text-muted mb-0 small"><i class="fas fa-info-circle mr-1"></i>Aucune tâche créée pour cet arrêté.</p>';
        } else {
            const taskTypeLabels = {
                'APPEL_SORTANT': {
                    label: 'Appel',
                    icon: 'fa-phone',
                    color: '#27ae60'
                },
                'ENVOI_EMAIL': {
                    label: 'Email',
                    icon: 'fa-envelope',
                    color: '#2980b9'
                },
                'ENVOI_COURRIER': {
                    label: 'Courrier',
                    icon: 'fa-mail-bulk',
                    color: '#8e44ad'
                },
                'ENVOI_SMS': {
                    label: 'SMS',
                    icon: 'fa-sms',
                    color: '#e67e22'
                },
                'RDV_TERRAIN': {
                    label: 'RDV terrain',
                    icon: 'fa-map-marker-alt',
                    color: '#c0392b'
                },
                'RELANCE': {
                    label: 'Relance',
                    icon: 'fa-redo',
                    color: '#d35400'
                },
                'VALIDATION_DOC': {
                    label: 'Validation doc',
                    icon: 'fa-check-double',
                    color: '#1a6b3c'
                },
                'REVIEW_EXTRACTION': {
                    label: 'Review',
                    icon: 'fa-search',
                    color: '#6c757d'
                },
            };
            const prioColors = {
                CRITIQUE: '#c0392b',
                HAUTE: '#e67e22',
                NORMALE: '#2980b9',
                BASSE: '#6c757d'
            };
            const statusBadges = {
                'A_FAIRE': '<span class="badge badge-primary">À faire</span>',
                'EN_COURS': '<span class="badge badge-warning">En cours</span>',
                'TERMINEE': '<span class="badge badge-success">✓ Terminée</span>',
                'ANNULEE': '<span class="badge badge-secondary">Annulée</span>',
            };
            html += '<div class="list-group list-group-flush">';
            tasks.forEach(function(task) {
                const tInfo = taskTypeLabels[task.task_type] || {
                    label: task.task_type,
                    icon: 'fa-circle',
                    color: '#6c757d'
                };
                const prioColor = prioColors[task.priority] || '#6c757d';
                const statHtml = statusBadges[task.status] || ('<span class="badge badge-light">' + esc(task
                    .status) + '</span>');
                const echeance = task.echeance ? new Date(task.echeance).toLocaleDateString('fr-FR') : '';

                html += '<div class="list-group-item p-2" style="border-left:3px solid ' + prioColor + ';">';
                html += '  <div class="d-flex align-items-start justify-content-between flex-wrap">';
                html += '    <div>';
                html += '      <i class="fas ' + tInfo.icon + ' mr-1" style="color:' + tInfo.color + ';"></i>';
                html += '      <strong style="font-size:0.9rem;">' + esc(task.title) + '</strong>';
                html += '    </div>';
                html += '    <div>' + statHtml + '</div>';
                html += '  </div>';
                html += '  <div class="mt-1 d-flex flex-wrap" style="gap:6px;font-size:0.8rem;color:#555;">';
                html += '    <span><i class="fas fa-tag mr-1"></i>' + esc(tInfo.label) + '</span>';
                if (task.contact_nom) html += '<span><i class="fas fa-user mr-1"></i>' + esc(task.contact_nom) +
                    '</span>';
                if (task.filiale) html += '<span><i class="fas fa-building mr-1"></i>' + esc(task.filiale) +
                    '</span>';
                if (echeance) html += '<span><i class="fas fa-calendar mr-1"></i>' + esc(echeance) + '</span>';
                html += '  </div>';
                html += '</div>';
            });
            html += '</div>';
        }
        html += '    </div>';
        html += '  </div>';
        html += '</div>';

        // ─ Liens source ─
        html += '<div class="mt-2 mb-1 d-flex justify-content-end" style="gap:0.5rem;">';
        if (data.urlSource) {
            html += '<a href="' + esc(data.urlSource) +
                '" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="fas fa-external-link-alt mr-1"></i>Source originale</a>';
        }
        html += '</div>';

        html += '</div>'; // arrete-detail-container

        $('#arreteDetailsContent').html(html);

        $('#arreteDetailsContent').on('show.bs.collapse', '.collapse', function() {
            $(this).prev('.card-header').find('.toggle-icon').removeClass('fa-chevron-down').addClass(
                'fa-chevron-up');
        }).on('hide.bs.collapse', '.collapse', function() {
            $(this).prev('.card-header').find('.toggle-icon').removeClass('fa-chevron-up').addClass(
                'fa-chevron-down');
        });

        // ─ Bouton PDF dans le footer du modal ─
        if (data.hasPdfLocal || data.urlSource) {
            $('#arreteDetailsPdfBtn').removeClass('d-none');
        } else {
            $('#arreteDetailsPdfBtn').addClass('d-none');
        }

        // ─ Bouton Documents V2 ─
        loadDocumentsBadge(idArrete);
    }

    // ══════════════════════════════════════════════════════════════════════
    //  DOCUMENTS GÉNÉRÉS V2 — badge, liste, validation, courrier physique
    // ══════════════════════════════════════════════════════════════════════

    const API_DOC = '<?= URLROOT ?>/public/json/arrete/arrete.php';

    const DOC_LABELS = {
        document_type: {
            courrier_proprietaire: 'Courrier propriétaire',
            rapport_strategique: 'Rapport stratégique',
            fiche_cible: 'Fiche cible'
        },
        channel: {
            email: '📧 Email',
            postal: '📮 Courrier postal',
            note_interne: '🗒️ Note interne',
            sms: '📱 SMS',
            appel: '📞 Appel',
            whatsapp: '💬 WhatsApp'
        },
        send_status: {
            draft: {
                label: 'Brouillon',
                cls: 'secondary'
            },
            approved: {
                label: 'Approuvé',
                cls: 'success'
            },
            rejected: {
                label: 'Rejeté',
                cls: 'danger'
            },
            ready: {
                label: 'Prêt à envoyer',
                cls: 'info'
            },
            sent: {
                label: 'Envoyé',
                cls: 'primary'
            },
            failed: {
                label: 'Échec envoi',
                cls: 'danger'
            }
        }
    };

    function loadDocumentsBadge(idArrete) {
        if (!idArrete) return;
        $.getJSON(API_DOC + '?action=getDocumentsArrete&idArrete=' + idArrete, function(docs) {
            if (!Array.isArray(docs) || docs.length === 0) {
                $('#arreteDetailsDocsBtn').addClass('d-none');
                return;
            }
            const needsValidation = docs.filter(d => d.validation_humaine_requise).length;
            const badge = needsValidation > 0 ?
                `<span class="badge badge-warning ml-1">${needsValidation} à valider</span>` : '';
            $('#arreteDetailsDocsBadge').html(badge);
            $('#arreteDetailsDocsBtn').removeClass('d-none');
        });
    }

    window.openDocumentsModal = function(idArrete) {
        if (!idArrete) return;
        $('#documentsModalBody').html(
            '<div class="text-center py-4"><div class="spinner-border text-success"></div></div>');
        $('#documentsModal').modal('show');

        $.getJSON(API_DOC + '?action=getDocumentsArrete&idArrete=' + idArrete, function(docs) {
            if (!Array.isArray(docs) || docs.length === 0) {
                $('#documentsModalBody').html(
                    '<div class="alert alert-info m-3">' +
                    '<i class="fas fa-info-circle mr-2"></i>' +
                    'Aucun document généré pour cet arrêté.<br>' +
                    '<small>Lancez le pipeline V2 (bouton <i class="fas fa-robot"></i>) pour générer les courriers et rapports.</small>' +
                    '</div>'
                );
                return;
            }

            let html = '<div class="p-3">';

            // Résumé
            const toValidate = docs.filter(d => d.validation_humaine_requise && d.send_status !== 'rejected')
                .length;
            const postal = docs.filter(d => d.channel === 'postal' && d.send_status !== 'rejected').length;
            if (toValidate > 0) {
                html +=
                    `<div class="alert alert-warning py-2"><i class="fas fa-exclamation-triangle mr-2"></i><strong>${toValidate} document(s) en attente de validation humaine</strong> — lisez et approuvez avant envoi.</div>`;
            }
            if (postal > 0) {
                html +=
                    `<div class="alert alert-info py-2"><i class="fas fa-print mr-2"></i><strong>${postal} courrier(s) postal(aux)</strong> — téléchargez le PDF, imprimez et envoyez manuellement.</div>`;
            }

            // Tableau des documents
            html += `<table class="table table-sm table-bordered mt-2">
            <thead class="thead-dark">
                <tr>
                    <th>Type</th><th>Destinataire</th><th>Canal</th>
                    <th>QA</th><th>Statut</th><th>Actions</th>
                </tr>
            </thead><tbody>`;

            docs.forEach(doc => {
                const typeLabel = DOC_LABELS.document_type[doc.document_type] || doc.document_type;
                const chanLabel = DOC_LABELS.channel[doc.channel] || doc.channel;
                const statusInfo = DOC_LABELS.send_status[doc.send_status] || {
                    label: doc.send_status,
                    cls: 'secondary'
                };
                const qaCls = doc.qa_score >= 75 ? 'success' : doc.qa_score >= 50 ? 'warning' :
                    'danger';
                const qaTxt = doc.qa_score !== null ? doc.qa_score + '/100' : '—';
                const validFlag = doc.validation_humaine_requise ?
                    '<span class="badge badge-warning">⚠️ À valider</span>' :
                    '';

                // Boutons action selon état
                let actions = `<button class="btn btn-xs btn-info mr-1" title="Lire le document"
                    onclick="readDocument(${doc.id}, ${idArrete})">
                    <i class="fas fa-eye"></i> Lire
                </button>`;

                if (doc.send_status !== 'approved' && doc.send_status !== 'sent') {
                    actions += `<button class="btn btn-xs btn-success mr-1" title="Approuver"
                        onclick="approveDocument(${doc.id}, ${idArrete})">
                        <i class="fas fa-check"></i> Approuver
                    </button>`;
                }
                if (doc.send_status !== 'rejected' && doc.send_status !== 'sent') {
                    actions += `<button class="btn btn-xs btn-danger mr-1" title="Rejeter"
                        onclick="rejectDocument(${doc.id}, ${idArrete})">
                        <i class="fas fa-times"></i> Rejeter
                    </button>`;
                }
                if (doc.channel === 'postal') {
                    actions += `<a class="btn btn-xs btn-outline-secondary" title="Télécharger courrier PDF imprimable"
                        href="${API_DOC}?action=downloadDocumentPdf&idDocument=${doc.id}" target="_blank">
                        <i class="fas fa-print"></i> Imprimer
                    </a>`;
                }

                html += `<tr>
                    <td>${escapeHtml(typeLabel)}</td>
                    <td>${escapeHtml(doc.recipient_nom || '—')}<br><small class="text-muted">${escapeHtml(doc.recipient_email || '')}</small></td>
                    <td>${chanLabel}</td>
                    <td><span class="badge badge-${qaCls}">${qaTxt}</span></td>
                    <td><span class="badge badge-${statusInfo.cls}">${statusInfo.label}</span> ${validFlag}</td>
                    <td style="white-space:nowrap">${actions}</td>
                </tr>`;
            });

            html += '</tbody></table></div>';
            $('#documentsModalBody').html(html);
        }).fail(function() {
            $('#documentsModalBody').html(
                '<div class="alert alert-danger m-3">Erreur lors du chargement des documents.</div>');
        });
    };

    let _currentDocId = null;

    function renderReadableDocContent(rawText) {
        const text = (rawText || '').replace(/\r\n/g, '\n').trim();
        if (!text) {
            return '<div class="text-muted">Aucun contenu.</div>';
        }

        const lines = text.split('\n');
        let html = '';
        let inList = false;

        const closeList = function() {
            if (inList) {
                html += '</ul>';
                inList = false;
            }
        };

        lines.forEach(function(line) {
            const l = line.trim();

            if (!l) {
                closeList();
                html += '<div style="height:8px;"></div>';
                return;
            }

            // Titres markdown (#, ##, ###)
            if (/^###\s+/.test(l)) {
                closeList();
                html += '<h6 class="mt-3 mb-2" style="font-weight:700;color:#1f2937;">' + escapeHtml(l.replace(/^###\s+/, '')) + '</h6>';
                return;
            }
            if (/^##\s+/.test(l)) {
                closeList();
                html += '<h5 class="mt-3 mb-2" style="font-weight:700;color:#111827;">' + escapeHtml(l.replace(/^##\s+/, '')) + '</h5>';
                return;
            }
            if (/^#\s+/.test(l)) {
                closeList();
                html += '<h4 class="mt-3 mb-2" style="font-weight:700;color:#0f172a;">' + escapeHtml(l.replace(/^#\s+/, '')) + '</h4>';
                return;
            }

            // Listes markdown (-, *, •)
            if (/^[-*•]\s+/.test(l)) {
                if (!inList) {
                    html += '<ul class="mb-2 pl-4" style="line-height:1.7;">';
                    inList = true;
                }
                html += '<li>' + escapeHtml(l.replace(/^[-*•]\s+/, '')) + '</li>';
                return;
            }

            // Séparateur markdown (---)
            if (/^-{3,}$/.test(l)) {
                closeList();
                html += '<hr class="my-3">';
                return;
            }

            // Paragraphe normal
            closeList();
            html += '<p class="mb-2" style="line-height:1.7;color:#1f2937;">' + escapeHtml(l) + '</p>';
        });

        closeList();
        return html;
    }

    window.readDocument = function(idDoc, idArrete) {
        _currentDocId = idDoc;
        $('#docContentModalLabel').html('<i class="fas fa-file-alt mr-2"></i>Lecture du document');
        $('#docContentModalBody').html(
            '<div class="text-center py-4"><div class="spinner-border text-primary"></div><div class="small text-muted mt-2">Chargement du contenu...</div></div>'
        );
        $('#docContentApproveBtn').data('idDoc', idDoc).data('idArrete', idArrete);
        $('#docContentModal').modal('show');

        $.getJSON(API_DOC + '?action=getDocumentContent&idDocument=' + idDoc, function(doc) {
            const typeLabel = DOC_LABELS.document_type[doc.document_type] || doc.document_type;
            const channelLabel = DOC_LABELS.channel[doc.channel] || doc.channel;
            const statusInfo = DOC_LABELS.send_status[doc.send_status] || {
                label: doc.send_status,
                cls: 'secondary'
            };
            const qaScore = (doc.qa_score === null || doc.qa_score === undefined) ? null : Number(doc.qa_score);
            const qaCls = qaScore === null ? 'secondary' : (qaScore >= 75 ? 'success' : (qaScore >= 50 ? 'warning' : 'danger'));
            const qaText = qaScore === null ? 'Non évalué' : (qaScore + '/100');

            const metaBadges = `
                <span class="badge badge-${qaCls} px-2 py-1 mr-1"><i class="fas fa-check-circle mr-1"></i>QA ${qaText}</span>
                <span class="badge badge-${statusInfo.cls || 'secondary'} px-2 py-1 mr-1"><i class="fas fa-paper-plane mr-1"></i>${statusInfo.label}</span>
                <span class="badge badge-info px-2 py-1"><i class="fas fa-broadcast-tower mr-1"></i>${escapeHtml(channelLabel)}</span>`;

            const hasHtml = !!(doc.content_html && /<[^>]+>/.test(doc.content_html));
            const content = hasHtml ?
                `<div class="doc-content-html" style="font-size:0.96rem;line-height:1.7;color:#1f2937;">${doc.content_html}</div>` :
                `<div class="doc-content-readable" style="font-size:0.96rem;">${renderReadableDocContent(doc.content_text || '')}</div>`;

            $('#docContentModalLabel').html('<i class="fas fa-file-signature mr-2"></i>' + escapeHtml(typeLabel));
            $('#docContentModalBody').html(`
                <div class="border rounded bg-white p-3 mb-3" style="box-shadow:0 1px 3px rgba(0,0,0,.05);">
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                        <div class="font-weight-bold text-dark" style="font-size:1rem;">${escapeHtml(doc.sujet || typeLabel)}</div>
                        <div>${metaBadges}</div>
                    </div>
                    <div class="small text-muted">
                        <div><i class="fas fa-user mr-1"></i><strong>Destinataire :</strong> ${escapeHtml(doc.recipient_nom || '—')}</div>
                        <div><i class="fas fa-envelope mr-1"></i><strong>Email :</strong> ${escapeHtml(doc.recipient_email || '—')}</div>
                    </div>
                </div>

                <div class="border rounded bg-white p-4" style="box-shadow:0 1px 2px rgba(0,0,0,.04);">
                    ${content}
                </div>
            `);
        }).fail(function() {
            $('#docContentModalBody').html(
                '<div class="alert alert-danger mb-0"><i class="fas fa-exclamation-triangle mr-2"></i>Impossible de charger le document.</div>'
            );
        });
    };

    $('#docContentApproveBtn').on('click', function() {
        const id = $(this).data('idDoc');
        const idArrete = $(this).data('idArrete');
        if (id) {
            approveDocument(id, idArrete);
            $('#docContentModal').modal('hide');
        }
    });

    window.approveDocument = function(idDoc, idArrete) {
        $.post(API_DOC + '?action=approveDocument', {
            idDocument: idDoc
        }, function(resp) {
            if (resp.ok) {
                showV2Toast('success', 'Document approuvé — prêt pour l\'envoi.');
                openDocumentsModal(idArrete);
                loadDocumentsBadge(idArrete);
            } else {
                showV2Toast('error', 'Erreur : ' + (resp.error || 'inconnue'));
            }
        }, 'json');
    };

    window.rejectDocument = function(idDoc, idArrete) {
        if (!confirm('Rejeter ce document ? Il ne sera pas envoyé.')) return;
        $.post(API_DOC + '?action=rejectDocument', {
            idDocument: idDoc
        }, function(resp) {
            if (resp.ok) {
                showV2Toast('warning', 'Document rejeté.');
                openDocumentsModal(idArrete);
                loadDocumentsBadge(idArrete);
            } else {
                showV2Toast('error', 'Erreur : ' + (resp.error || 'inconnue'));
            }
        }, 'json');
    };

    // ── Validation inline depuis le détail arrêté ────────────────────────
    // Refresh le modal de détail (au lieu d'ouvrir le modal documents séparé)
    window.approveDocumentInline = function(idDoc, idArrete) {
        $.post(API_DOC + '?action=approveDocument', {
            idDocument: idDoc
        }, function(resp) {
            if (resp && resp.ok) {
                showV2Toast('success', 'Document approuvé — prêt pour l\'envoi.');
                if (idArrete && typeof showArreteDetails === 'function') {
                    showArreteDetails(idArrete);
                }
                loadDocumentsBadge(idArrete);
            } else {
                showV2Toast('error', 'Erreur : ' + ((resp && resp.error) || 'inconnue'));
            }
        }, 'json').fail(function(xhr) {
            showV2Toast('error', 'Erreur réseau : ' + (xhr.statusText || 'inconnue'));
        });
    };

    window.rejectDocumentInline = function(idDoc, idArrete) {
        if (!confirm('Rejeter ce document ? Il ne sera pas envoyé.')) return;
        $.post(API_DOC + '?action=rejectDocument', {
            idDocument: idDoc
        }, function(resp) {
            if (resp && resp.ok) {
                showV2Toast('warning', 'Document rejeté.');
                if (idArrete && typeof showArreteDetails === 'function') {
                    showArreteDetails(idArrete);
                }
                loadDocumentsBadge(idArrete);
            } else {
                showV2Toast('error', 'Erreur : ' + ((resp && resp.error) || 'inconnue'));
            }
        }, 'json').fail(function(xhr) {
            showV2Toast('error', 'Erreur réseau : ' + (xhr.statusText || 'inconnue'));
        });
    };
</script>