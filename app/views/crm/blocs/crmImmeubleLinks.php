<?php include_once APPROOT . '/views/crm/blocs/uniformCrmUi.php'; ?>
<?php
$crmImmeubleContextType = $documentContext ?? '';
$crmImmeubleContextId = $documentContextId ?? 0;
if (empty($crmImmeubleContextType) || empty($crmImmeubleContextId)) {
    return;
}
$crmImmeubleBlockId = 'crmImmeubleLinks_' . $crmImmeubleContextType . '_' . $crmImmeubleContextId;
$crmImmeubleDefaultLiaison = $crmImmeubleContextType === 'company' ? 'adresse' : 'coproprietaire';
?>
<div class="card shadow mb-4 col-md-12 crm-section-card" id="<?= htmlspecialchars($crmImmeubleBlockId, ENT_QUOTES, 'UTF-8') ?>">
    <div class="card-header bg-dark text-white crm-card-header">
        <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:12px;">
            <h2 class="h5 mb-0 text-white"><i class="fas fa-building mr-2"></i>CRM - Immeubles liés</h2>
            <span class="small">Association manuelle, accès direct, Street View, volumes CRM</span>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="font-weight-bold">Rechercher un immeuble existant</label>
                <input type="text" class="form-control js-immeuble-search" placeholder="Adresse, numéro immeuble, code postal, ville…">
            </div>
            <div class="col-md-3 mb-3">
                <label class="font-weight-bold">Type de liaison</label>
                <select class="form-control js-immeuble-liaison">
                    <option value="adresse" <?= $crmImmeubleDefaultLiaison === 'adresse' ? 'selected' : '' ?>>Adresse</option>
                    <option value="adresse_pro">Adresse pro</option>
                    <option value="coproprietaire" <?= $crmImmeubleDefaultLiaison === 'coproprietaire' ? 'selected' : '' ?>>Copropriétaire</option>
                    <option value="gestion">Gestion</option>
                    <option value="syndic">Syndic</option>
                    <option value="autre">Autre</option>
                </select>
            </div>
            <div class="col-md-3 mb-3 d-flex align-items-end">
                <div class="w-100 d-flex" style="gap:8px;">
                    <button type="button" class="btn btn-outline-primary flex-fill js-immeuble-search-btn crm-btn-icon">
                        <i class="fas fa-search mr-1"></i>Rechercher
                    </button>
                    <button type="button" class="btn btn-outline-secondary js-clear-immeuble-search crm-btn-icon crm-icon-only-btn" title="Fermer la liste">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </div>

        <div class="js-immeuble-search-feedback mb-3"></div>
        <div class="js-immeuble-search-results mb-4"></div>

        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap" style="gap:12px;">
            <h3 class="h6 mb-0">Immeubles déjà associés à cette fiche</h3>
            <button type="button" class="btn btn-sm btn-outline-secondary js-refresh-immeubles-linked crm-btn-icon">
                <i class="fas fa-sync-alt mr-1"></i>Rafraîchir
            </button>
        </div>
        <div class="js-immeubles-linked-list"></div>
    </div>
</div>

<script>
(function() {
    const root = document.getElementById(<?= json_encode($crmImmeubleBlockId) ?>);
    if (!root) {
        return;
    }

    const URLROOT = <?= json_encode(URLROOT) ?>;
    const contextType = <?= json_encode($crmImmeubleContextType) ?>;
    const contextId = <?= json_encode((string)$crmImmeubleContextId) ?>;
    const searchInput = root.querySelector('.js-immeuble-search');
    const liaisonSelect = root.querySelector('.js-immeuble-liaison');
    const searchBtn = root.querySelector('.js-immeuble-search-btn');
    const clearSearchBtn = root.querySelector('.js-clear-immeuble-search');
    const searchFeedback = root.querySelector('.js-immeuble-search-feedback');
    const searchResults = root.querySelector('.js-immeuble-search-results');
    const linkedList = root.querySelector('.js-immeubles-linked-list');
    const refreshBtn = root.querySelector('.js-refresh-immeubles-linked');

    function escapeHtml(value) {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function badge(label, value) {
        return '<span class="crm-data-badge">' + escapeHtml(label) + ' ' + escapeHtml(value || 0) + '</span>';
    }

    function mapsLink(address) {
        return 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(address || '');
    }

    function streetLink(item) {
        if (item && item.latitude && item.longitude) {
            return 'https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=' + encodeURIComponent(item.latitude + ',' + item.longitude);
        }
        return 'https://www.google.com/maps?q=' + encodeURIComponent([item.adresse, item.codePostal, item.ville].filter(Boolean).join(', ')) + '&layer=c';
    }

    function clearSearchResults(options) {
        options = options || {};
        if (!options.keepInput) {
            searchInput.value = '';
        }
        if (!options.keepFeedback) {
            searchFeedback.innerHTML = '';
        }
        searchResults.innerHTML = '';
    }

    function renderSearchResults(items) {
        if (!items || !items.length) {
            searchResults.innerHTML = '<div class="alert alert-light border text-muted mb-0">Aucun immeuble disponible pour cette recherche.</div>';
            return;
        }

        const rows = items.map(function(item, index) {
            const address = [item.adresse, item.codePostal, item.ville].filter(Boolean).join(', ');
            return `
                <tr>
                    <td>${index + 1}</td>
                    <td>${escapeHtml(item.numeroImmeuble || item.idImmeuble)}</td>
                    <td>
                        <div class="font-weight-bold">${escapeHtml(item.adresse || '—')}</div>
                    </td>
                    <td>
                        ${badge('Docs', item.documentsCount)}
                        ${badge('Contacts', item.contactsCount)}
                        ${badge('Sociétés', item.companiesCount)}
                        ${badge('Historiques', item.historiesCount)}
                        ${badge('Lots', item.lotsCount)}
                    </td>
                    <td class="text-center">
                        <div class="d-flex justify-content-center flex-wrap" style="gap:6px;">
                            <a class="btn btn-sm btn-outline-primary crm-btn-icon crm-icon-only-btn" target="_blank" rel="noopener" href="${mapsLink(address)}" title="Google Maps">
                                <i class="fas fa-map-marked-alt"></i>
                            </a>
                            <a class="btn btn-sm btn-outline-secondary crm-btn-icon crm-icon-only-btn" target="_blank" rel="noopener" href="${streetLink(item)}" title="Street View">
                                <i class="fas fa-street-view"></i>
                            </a>
                            <a class="btn btn-sm btn-outline-dark crm-btn-icon crm-icon-only-btn" target="_blank" rel="noopener" href="${URLROOT + '/CampagneCb/detailImmeuble/' + item.idImmeuble}" title="Voir la fiche">
                                <i class="fas fa-eye"></i>
                            </a>
                            <button type="button" class="btn btn-sm btn-success js-link-immeuble crm-btn-icon" data-id="${item.idImmeuble}">
                                <i class="fas fa-link mr-1"></i>Associer
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        searchResults.innerHTML = `
            <div class="table-responsive border rounded">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Réf.</th>
                            <th>Adresse</th>
                            <th>Informations CRM</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>${rows}</tbody>
                </table>
            </div>
        `;
    }

    function renderLinkedItems(items) {
        if (!items || !items.length) {
            linkedList.innerHTML = '<div class="alert alert-info mb-0">Aucun immeuble CRM lié à cette fiche.</div>';
            return;
        }

        linkedList.innerHTML = items.map(function(item) {
            const address = [item.adresse, item.codePostal, item.ville].filter(Boolean).join(', ');
            return `
                <div class="card shadow-sm mb-3 border-left-primary crm-section-card">
                    <div class="card-body py-3">
                        <div class="d-flex justify-content-between align-items-start flex-wrap" style="gap:12px;">
                            <div class="pr-3">
                                <div class="font-weight-bold text-dark">${escapeHtml(item.adresse || 'Adresse non renseignée')}</div>
                                <span class="crm-data-badge">${escapeHtml(item.liaison || 'liaison')}</span>
                                <div class="small text-muted">Réf. immeuble : ${escapeHtml(item.numeroImmeuble || item.idImmeuble)}</div>
                            </div>
                            <div class="text-right">
                                ${badge('Docs', item.documentsCount)}
                                ${badge('Contacts', item.contactsCount)}
                                ${badge('Sociétés', item.companiesCount)}
                                ${badge('Historiques', item.historiesCount)}
                                ${badge('Lots', item.lotsCount)}
                            </div>
                        </div>
                        <div class="mt-3 d-flex flex-wrap" style="gap:8px;">
                            <a class="btn btn-sm btn-outline-primary crm-btn-icon" target="_blank" rel="noopener" href="${mapsLink(address)}">
                                <i class="fas fa-map-marked-alt mr-1"></i>Google Maps
                            </a>
                            <a class="btn btn-sm btn-outline-secondary crm-btn-icon" target="_blank" rel="noopener" href="${streetLink(item)}">
                                <i class="fas fa-street-view mr-1"></i>Street View
                            </a>
                            <a class="btn btn-sm btn-outline-dark crm-btn-icon" target="_blank" rel="noopener" href="${URLROOT + '/CampagneCb/detailImmeuble/' + item.idImmeuble}">
                                <i class="fas fa-eye mr-1"></i>Voir la fiche
                            </a>
                            <button type="button" class="btn btn-sm btn-danger js-unlink-immeuble crm-btn-icon" data-id="${item.idImmeuble}" data-liaison="${escapeHtml(item.liaison || '')}">
                                <i class="fas fa-unlink mr-1"></i>Dissocier
                            </button>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    function searchImmeubles() {
        const query = searchInput.value.trim();
        searchFeedback.innerHTML = '<div class="alert alert-light border mb-0"><i class="fas fa-spinner fa-spin mr-1"></i>Recherche en cours…</div>';
        $.ajax({
            url: URLROOT + '/public/json/crm/immeuble.php',
            method: 'GET',
            dataType: 'json',
            data: {
                action: 'searchImmeublesForLinking',
                search: query,
                contextType: contextType,
                contextId: contextId
            }
        }).done(function(response) {
            if (response && response.success) {
                searchFeedback.innerHTML = '<div class="small text-muted">' + (response.data ? response.data.length : 0) + ' résultat(s) disponibles.</div>';
                renderSearchResults(response.data || []);
            } else {
                searchFeedback.innerHTML = '<div class="alert alert-warning mb-0">' + escapeHtml(response && response.message ? response.message : 'Aucun résultat.') + '</div>';
                searchResults.innerHTML = '';
            }
        }).fail(function() {
            searchFeedback.innerHTML = '<div class="alert alert-danger mb-0">Erreur réseau pendant la recherche.</div>';
            searchResults.innerHTML = '';
        });
    }

    function refreshLinkedList() {
        linkedList.innerHTML = '<div class="alert alert-light border mb-0"><i class="fas fa-spinner fa-spin mr-1"></i>Chargement des immeubles liés…</div>';
        $.ajax({
            url: URLROOT + '/public/json/crm/immeuble.php',
            method: 'GET',
            dataType: 'json',
            data: {
                action: 'getImmeublesByContext',
                contextType: contextType,
                contextId: contextId
            }
        }).done(function(response) {
            if (response && response.success) {
                renderLinkedItems(response.data || []);
            } else {
                linkedList.innerHTML = '<div class="alert alert-warning mb-0">' + escapeHtml(response && response.message ? response.message : 'Chargement impossible.') + '</div>';
            }
        }).fail(function() {
            linkedList.innerHTML = '<div class="alert alert-danger mb-0">Erreur réseau pendant le chargement des immeubles liés.</div>';
        });
    }

    function linkImmeuble(idImmeuble) {
        $.ajax({
            url: URLROOT + '/public/json/crm/immeuble.php?action=linkImmeubleToContext',
            method: 'POST',
            dataType: 'json',
            data: {
                contextType: contextType,
                contextId: contextId,
                idImmeuble: idImmeuble,
                liaison: liaisonSelect.value || 'adresse'
            }
        }).done(function(response) {
            if (response && response.success) {
                searchFeedback.innerHTML = '<div class="alert alert-success mb-0">Immeuble associé avec succès.</div>';
                clearSearchResults({keepFeedback: true});
                refreshLinkedList();
            } else {
                searchFeedback.innerHTML = '<div class="alert alert-danger mb-0">' + escapeHtml(response && response.message ? response.message : 'Association impossible.') + '</div>';
            }
        }).fail(function() {
            searchFeedback.innerHTML = '<div class="alert alert-danger mb-0">Erreur réseau pendant l’association.</div>';
        });
    }

    function unlinkImmeuble(idImmeuble, liaison) {
        $.ajax({
            url: URLROOT + '/public/json/crm/immeuble.php?action=unlinkImmeubleFromContext',
            method: 'POST',
            dataType: 'json',
            data: {
                contextType: contextType,
                contextId: contextId,
                idImmeuble: idImmeuble,
                liaison: liaison
            }
        }).done(function(response) {
            if (response && response.success) {
                refreshLinkedList();
                if (searchInput.value.trim() !== '') {
                    searchImmeubles();
                }
            } else {
                alert(response && response.message ? response.message : 'Dissociation impossible.');
            }
        }).fail(function() {
            alert('Erreur réseau pendant la dissociation.');
        });
    }

    searchBtn.addEventListener('click', searchImmeubles);
    refreshBtn.addEventListener('click', refreshLinkedList);
    clearSearchBtn.addEventListener('click', function() {
        clearSearchResults();
    });

    let debounceTimer = null;
    searchInput.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function() {
            if (searchInput.value.trim() === '') {
                clearSearchResults();
                return;
            }
            searchImmeubles();
        }, 300);
    });

    root.addEventListener('click', function(event) {
        const linkBtn = event.target.closest('.js-link-immeuble');
        if (linkBtn) {
            linkImmeuble(linkBtn.getAttribute('data-id'));
            return;
        }

        const unlinkBtn = event.target.closest('.js-unlink-immeuble');
        if (unlinkBtn) {
            if (confirm('Voulez-vous vraiment dissocier cet immeuble ?')) {
                unlinkImmeuble(unlinkBtn.getAttribute('data-id'), unlinkBtn.getAttribute('data-liaison'));
            }
        }
    });

    window.addEventListener('crm:immeuble-linked', function(evt) {
        if (!evt || !evt.detail) {
            return;
        }
        if (String(evt.detail.contextType) === String(contextType) && String(evt.detail.contextId) === String(contextId)) {
            refreshLinkedList();
            clearSearchResults({keepFeedback: true});
        }
    });

    refreshLinkedList();
})();
</script>
