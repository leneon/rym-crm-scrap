<?php include_once APPROOT . '/views/crm/blocs/uniformCrmUi.php'; ?>
<?php
$crmBlockId = $crmBlockId ?? ('crmAddressTools_' . uniqid());
$crmAddressFieldId = $crmAddressFieldId ?? '';
$crmPostalFieldId = $crmPostalFieldId ?? '';
$crmCityFieldId = $crmCityFieldId ?? '';
$crmContextType = $crmContextType ?? '';
$crmContextId = $crmContextId ?? '';
$crmLinkLiaison = $crmLinkLiaison ?? 'adresse';
$crmButtonLabel = $crmButtonLabel ?? 'Lier un immeuble';
?>
<div class="col-md-12 mb-3 crm-address-immeuble-tools" id="<?= htmlspecialchars($crmBlockId, ENT_QUOTES, 'UTF-8') ?>">
    <div class="crm-toolbar-actions justify-content-start" style="gap: 6px;">
        <button type="button" class="btn btn-sm btn-outline-primary js-open-maps crm-btn-icon crm-icon-only-btn" title="Google Maps" aria-label="Google Maps">
            <i class="fas fa-map-marked-alt"></i>
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary js-open-streetview crm-btn-icon crm-icon-only-btn" title="Street View" aria-label="Street View">
            <i class="fas fa-street-view"></i>
        </button>
        <button type="button" class="btn btn-sm btn-outline-dark js-resolve-immeuble crm-btn-icon crm-icon-only-btn" title="<?= htmlspecialchars($crmButtonLabel, ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars($crmButtonLabel, ENT_QUOTES, 'UTF-8') ?>">
            <i class="fas fa-building"></i>
        </button>
        <button type="button" class="btn btn-sm btn-outline-danger js-clear-result crm-btn-icon crm-icon-only-btn d-none" title="Fermer le résultat" aria-label="Fermer le résultat">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <div class="js-immeuble-result mt-2"></div>
</div>

<script>
(function() {
    const root = document.getElementById(<?= json_encode($crmBlockId) ?>);
    if (!root) {
        return;
    }

    const urlRoot = <?= json_encode(URLROOT) ?>;
    const addressFieldId = <?= json_encode($crmAddressFieldId) ?>;
    const postalFieldId = <?= json_encode($crmPostalFieldId) ?>;
    const cityFieldId = <?= json_encode($crmCityFieldId) ?>;
    const contextType = <?= json_encode($crmContextType) ?>;
    const contextId = <?= json_encode((string)$crmContextId) ?>;
    const liaison = <?= json_encode($crmLinkLiaison) ?>;

    const mapsBtn = root.querySelector('.js-open-maps');
    const streetBtn = root.querySelector('.js-open-streetview');
    const resolveBtn = root.querySelector('.js-resolve-immeuble');
    const clearBtn = root.querySelector('.js-clear-result');
    const resultBox = root.querySelector('.js-immeuble-result');

    function escapeHtml(value) {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function fieldValue(id) {
        const el = document.getElementById(id);
        return el ? String(el.value || '').trim() : '';
    }

    function getAddressData() {
        return {
            adresse: fieldValue(addressFieldId),
            codePostal: fieldValue(postalFieldId),
            ville: fieldValue(cityFieldId)
        };
    }

    function getFullAddress() {
        const values = getAddressData();
        return [values.adresse, values.codePostal, values.ville].filter(Boolean).join(', ');
    }

    function openMaps(url) {
        window.open(url, '_blank', 'noopener');
    }

    function toggleClearButton(show) {
        if (!clearBtn) {
            return;
        }
        clearBtn.classList.toggle('d-none', !show);
    }

    function clearResultBox() {
        resultBox.innerHTML = '';
        toggleClearButton(false);
    }

    function showMessage(html, type) {
        type = type || 'info';
        resultBox.innerHTML = '<div class="alert alert-' + type + ' mb-0 py-2 crm-result-alert"><div>' + html + '</div><button type="button" class="btn btn-sm btn-outline-secondary js-dismiss-alert crm-icon-only-btn" title="Fermer"><i class="fas fa-times"></i></button></div>';
        toggleClearButton(true);
    }

    function bindDismissAction() {
        const dismissBtn = resultBox.querySelector('.js-dismiss-alert');
        if (dismissBtn) {
            dismissBtn.addEventListener('click', clearResultBox);
        }
    }

    mapsBtn.addEventListener('click', function() {
        const address = getFullAddress();
        if (!address) {
            showMessage('Renseigne une adresse avant d’ouvrir Google Maps.', 'warning');
            bindDismissAction();
            return;
        }
        openMaps('https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(address));
    });

    streetBtn.addEventListener('click', function() {
        const address = getFullAddress();
        if (!address) {
            showMessage('Renseigne une adresse avant d’ouvrir Street View.', 'warning');
            bindDismissAction();
            return;
        }
        openMaps('https://www.google.com/maps?q=' + encodeURIComponent(address) + '&layer=c');
    });

    clearBtn.addEventListener('click', clearResultBox);

    function renderImmeubleCard(payload) {
        if (!payload || !payload.idImmeuble) {
            showMessage('Aucun immeuble CRM trouvé pour cette adresse.', 'warning');
            bindDismissAction();
            return;
        }

        const isSavedContext = contextType && contextId && contextId !== '0';
        const alreadyLinked = !!payload.alreadyLinked;
        const address = [payload.adresse, payload.codePostal, payload.ville].filter(Boolean).join(', ');
        let actionButtons = '';

        actionButtons += '<a class="btn btn-sm btn-outline-primary crm-btn-icon mr-2 mb-2" target="_blank" rel="noopener" href="' +
            urlRoot + '/CampagneCb/detailImmeuble/' + payload.idImmeuble + '"><i class="fas fa-eye mr-1"></i>Fiche</a>';
        actionButtons += '<a class="btn btn-sm btn-outline-secondary crm-btn-icon mr-2 mb-2" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=' +
            encodeURIComponent(address) + '"><i class="fas fa-map-marked-alt mr-1"></i>Maps</a>';

        if (payload.latitude && payload.longitude) {
            actionButtons += '<a class="btn btn-sm btn-outline-secondary crm-btn-icon mr-2 mb-2" target="_blank" rel="noopener" href="https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=' +
                encodeURIComponent(payload.latitude + ',' + payload.longitude) + '"><i class="fas fa-street-view mr-1"></i>Street View</a>';
        } else {
            actionButtons += '<a class="btn btn-sm btn-outline-secondary crm-btn-icon mr-2 mb-2" target="_blank" rel="noopener" href="https://www.google.com/maps?q=' +
                encodeURIComponent(address) + '&layer=c"><i class="fas fa-street-view mr-1"></i>Street View</a>';
        }

        if (isSavedContext && !alreadyLinked) {
            actionButtons += '<button type="button" class="btn btn-sm btn-success mb-2 js-link-address-immeuble crm-btn-icon" data-id="' + payload.idImmeuble + '"><i class="fas fa-link mr-1"></i>Associer</button>';
        }

        let statusBadge = '';
        if (alreadyLinked) {
            statusBadge = '<span class="crm-data-badge">Déjà lié</span>';
        } else if (!isSavedContext) {
            statusBadge = '<span class="crm-data-badge">Enregistre la fiche pour lier l’immeuble</span>';
        }

        resultBox.innerHTML = `
            <div class="card border-left-primary shadow-sm crm-section-card">
                <div class="card-body py-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-start" style="gap:12px;">
                        <div class="pr-3">
                            <div class="font-weight-bold text-dark mb-1">${escapeHtml(payload.adresse || 'Adresse inconnue')}</div>
                            ${statusBadge}
                            <div class="small text-muted mt-1">
                                Immeuble CRM #${escapeHtml(payload.numeroImmeuble || payload.idImmeuble)}
                                ${payload.matchScore ? ' · score ' + escapeHtml(payload.matchScore) : ''}
                            </div>
                        </div>
                        <div class="text-right">
                            <button type="button" class="btn btn-sm btn-outline-danger js-dismiss-alert crm-icon-only-btn mb-2" title="Fermer le résultat">
                                <i class="fas fa-times"></i>
                            </button>
                            <div>
                                <span class="crm-data-badge">Docs ${escapeHtml(payload.documentsCount || 0)}</span>
                                <span class="crm-data-badge">Contacts ${escapeHtml(payload.contactsCount || 0)}</span>
                                <span class="crm-data-badge">Sociétés ${escapeHtml(payload.companiesCount || 0)}</span>
                                <span class="crm-data-badge">Historiques ${escapeHtml(payload.historiesCount || 0)}</span>
                                <span class="crm-data-badge">Lots ${escapeHtml(payload.lotsCount || 0)}</span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 d-flex flex-wrap" style="gap:8px;">${actionButtons}</div>
                </div>
            </div>
        `;
        toggleClearButton(true);
        bindDismissAction();

        const linkBtn = resultBox.querySelector('.js-link-address-immeuble');
        if (linkBtn) {
            linkBtn.addEventListener('click', function() {
                const idImmeuble = this.getAttribute('data-id');
                this.disabled = true;
                $.ajax({
                    url: urlRoot + '/public/json/crm/immeuble.php?action=linkImmeubleToContext',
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
                        showMessage('Immeuble associé avec succès.', 'success');
                        bindDismissAction();
                        window.dispatchEvent(new CustomEvent('crm:immeuble-linked', {
                            detail: {
                                contextType: contextType,
                                contextId: contextId,
                                idImmeuble: idImmeuble,
                                liaison: liaison
                            }
                        }));
                    } else {
                        showMessage(escapeHtml(response && response.message ? response.message : 'Association impossible.'), 'danger');
                        bindDismissAction();
                    }
                }).fail(function() {
                    showMessage('Erreur réseau pendant l’association.', 'danger');
                    bindDismissAction();
                }).always(function() {
                    linkBtn.disabled = false;
                });
            });
        }
    }

    resolveBtn.addEventListener('click', function() {
        const values = getAddressData();
        if (!values.adresse && !values.codePostal && !values.ville) {
            showMessage('Renseigne une adresse avant de chercher un immeuble lié.', 'warning');
            bindDismissAction();
            return;
        }

        resultBox.innerHTML = '<div class="alert alert-info mb-0 py-2 crm-result-alert"><div><i class="fas fa-spinner fa-spin mr-1"></i>Recherche de l’immeuble CRM…</div><button type="button" class="btn btn-sm btn-outline-secondary js-dismiss-alert crm-icon-only-btn" title="Fermer"><i class="fas fa-times"></i></button></div>';
        toggleClearButton(true);
        bindDismissAction();

        $.ajax({
            url: urlRoot + '/public/json/crm/immeuble.php',
            method: 'GET',
            dataType: 'json',
            data: {
                action: 'resolveImmeubleByAddress',
                adresse: values.adresse,
                codePostal: values.codePostal,
                ville: values.ville,
                contextType: contextType,
                contextId: contextId,
                liaison: liaison
            }
        }).done(function(response) {
            if (response && response.success && response.data) {
                renderImmeubleCard(response.data);
            } else {
                showMessage(response && response.message ? escapeHtml(response.message) : 'Aucun immeuble CRM trouvé pour cette adresse.', 'warning');
                bindDismissAction();
            }
        }).fail(function() {
            showMessage('Erreur réseau pendant la recherche d’immeuble.', 'danger');
            bindDismissAction();
        });
    });
})();
</script>
