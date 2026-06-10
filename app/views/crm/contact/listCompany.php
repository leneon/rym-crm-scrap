<?php include_once APPROOT . '/views/crm/blocs/uniformCrmUi.php'; ?>
<?php
$active = "red";
$idContact = $documentContextId ?? ($contact->idContact ?? null);
$companies = $companies ?? ($data['companies'] ?? []);
?>

<div class="section-title crm-section-card p-3 mb-3">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h2><span><i class="fas fa-fw fa-building" style="color: #0A1F44 "></i></span> GESTION DES SOCIÉTÉS</h2>
        </div>
        <div class="col-md-6 text-right crm-header-actions">
            <button type="button" class="btn btn-sm btn-outline-primary ml-1 crm-btn-icon" data-toggle="modal" data-target="#linkExistingCompanyModal">
                <i class="fas fa-link"></i>
                Lier une société existante
            </button>
            <a type="button" rel="tooltip" title="Ajouter" href="<?= linkTo('CompanyGroup', 'addCompanyForContact', $idContact) ?>"
                class="btn btn-sm btn-red ml-1 crm-btn-icon">
                <i class="fas fa-plus" style="color: #ffffff"></i>
                Créer une société
            </a>
        </div>
    </div>
</div>

<div class="modal fade crm-lift-modal crm-modal-shell" id="linkExistingCompanyModal" tabindex="-1" role="dialog" aria-labelledby="linkExistingCompanyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content shadow">
            <div class="modal-header bg-secondary text-white">
                <h5 class="modal-title text-white" id="linkExistingCompanyModalLabel">Associer une société existante</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Fermer">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-md-12">
                        <label class="font-weight-bold">Recherche</label>
                        <input type="text" class="form-control" id="existingCompanySearch" placeholder="Nom, SIRET, téléphone, email, ville, adresse…">
                        <small class="text-muted">Chargement limité aux résultats utiles, sans précharger toute la base.</small>
                    </div>
                </div>
                <div id="existingCompanySearchFeedback"></div>
                <div id="existingCompanyResults"></div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow mb-4 col-md-12 crm-section-card">
    <div class="card-header bg-secondary text-white crm-card-header">
        <div class="row">
            <div class="col-md-12">
                <h2 class="text-center font-weight-bold mb-0">
                    Liste des sociétés liées (<?= count($companies) ?>)
                </h2>
            </div>
        </div>
    </div>
    <div class="card-body">
        <?php if (!empty($companies)): ?>
            <div class="table-responsive">
                <table class="table table-bordered table-sm" id="linkedCompaniesTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>#</th>
                                                        <th>Nom</th>
                            <th>Téléphone</th>
                            <th>Email</th>
                            <th>Adresse</th>
                            <th>Ville</th>
                            <th>Infos CRM</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($companies as $index => $company): ?>
                            <?php
                            $fullAddress = trim(implode(', ', array_filter([
                                trim((string)($company->businessLine1 ?? '')),
                                trim((string)($company->businessPostalCode ?? '')),
                                trim((string)($company->businessCity ?? ''))
                            ])), ', ');
                            $mapsUrl = $fullAddress !== '' ? ('https://www.google.com/maps/search/?api=1&query=' . rawurlencode($fullAddress)) : '';
                            $streetViewUrl = $fullAddress !== '' ? ('https://www.google.com/maps?q=' . rawurlencode($fullAddress) . '&layer=c') : '';
                            ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars((string)($company->name ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string)($company->businessPhone ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string)($company->email ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <?php if ($fullAddress !== ''): ?>
                                        <div><?= htmlspecialchars($company->businessLine1 ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                                        <div class="mt-1 d-flex flex-wrap" style="gap:6px;">
                                            <a class="btn btn-sm btn-outline-primary crm-btn-icon crm-icon-only-btn" target="_blank" rel="noopener" href="<?= htmlspecialchars($mapsUrl, ENT_QUOTES, 'UTF-8') ?>" title="Google Maps">
                                                <i class="fas fa-map-marked-alt"></i>
                                            </a>
                                            <a class="btn btn-sm btn-outline-secondary crm-btn-icon crm-icon-only-btn" target="_blank" rel="noopener" href="<?= htmlspecialchars($streetViewUrl, ENT_QUOTES, 'UTF-8') ?>" title="Street View">
                                                <i class="fas fa-street-view"></i>
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars(trim(implode(' ', array_filter([$company->businessPostalCode ?? '', $company->businessCity ?? '']))) ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <span class="crm-data-badge mr-1 mb-1">Contacts <?= (int)($company->linkedContactsCount ?? 0) ?></span>
                                    <span class="crm-data-badge mr-1 mb-1">Immeubles <?= (int)($company->linkedImmeublesCount ?? 0) ?></span>
                                    <span class="crm-data-badge mr-1 mb-1">Docs <?= (int)($company->documentsCount ?? 0) ?></span>
                                    <span class="crm-data-badge mr-1 mb-1">Notes <?= (int)($company->notesCount ?? 0) ?></span>
                                    <span class="crm-data-badge mr-1 mb-1">Hist. <?= (int)($company->historiesCount ?? 0) ?></span>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center flex-wrap" style="gap:6px;">
                                        <a rel="tooltip" title="Ouvrir la fiche" href="<?= URLROOT ?>/CompanyGroup/company/<?= (int)$company->idCompany ?>"
                                            class="btn btn-sm btn-warning crm-btn-icon crm-icon-only-btn">
                                            <i class="fas fa-edit" style="color: #ffffff"></i>
                                        </a>
                                        <button type="button" rel="tooltip" title="Dissocier"
                                            onclick="dissocierSocieteCRM(<?= (int)$company->idCompany ?>)"
                                            class="btn btn-sm btn-danger crm-btn-icon crm-icon-only-btn">
                                            <i class="fas fa-unlink" style="color: #ffffff"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center mb-0 crm-empty-state">
                Aucune société n'est associée à ce contact.
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function() {
    const URLROOT = <?= json_encode(URLROOT) ?>;
    const idContact = <?= json_encode((int)$idContact) ?>;
    const searchInput = document.getElementById('existingCompanySearch');
    const feedback = document.getElementById('existingCompanySearchFeedback');
    const results = document.getElementById('existingCompanyResults');
    const modalEl = document.getElementById('linkExistingCompanyModal');

    function escapeHtml(value) {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function ensureModalFront() {
        if (!modalEl) {
            return;
        }
        if (window.crmEnsureModalOnTop) {
            window.crmEnsureModalOnTop(modalEl);
            return;
        }
        if (modalEl.parentNode !== document.body) {
            document.body.appendChild(modalEl);
        }
        modalEl.style.zIndex = 2050;
    }

    if (modalEl && window.jQuery) {
        ensureModalFront();
        jQuery(modalEl).on('show.bs.modal shown.bs.modal', function() {
            ensureModalFront();
        });
    }

    function renderCompanyResults(items) {
        if (!items || !items.length) {
            results.innerHTML = '<div class="alert alert-light border text-muted mb-0">Aucune société disponible pour cette recherche.</div>';
            return;
        }

        results.innerHTML = `
            <div class="table-responsive border rounded">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Nom</th>
                            <th>Coordonnées</th>
                            <th>Adresse</th>
                            <th>Infos CRM</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${items.map(function(item, index) {
                            const fullAddress = [item.businessLine1, item.businessPostalCode, item.businessCity].filter(Boolean).join(', ');
                            const mapsUrl = fullAddress ? 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(fullAddress) : '#';
                            const streetViewUrl = fullAddress ? 'https://www.google.com/maps?q=' + encodeURIComponent(fullAddress) + '&layer=c' : '#';
                            return `
                                <tr>
                                    <td>${index + 1}</td>
                                    <td>
                                        <div class="font-weight-bold">${escapeHtml(item.name || '')}</div>
                                        ${item.numeroSiret ? `<div class="small text-muted">SIRET ${escapeHtml(item.numeroSiret)}</div>` : ''}
                                    </td>
                                    <td>
                                        <div>${escapeHtml(item.businessPhone || '—')}</div>
                                        <div>${escapeHtml(item.email || '—')}</div>
                                    </td>
                                    <td>
                                        <div>${escapeHtml(item.businessLine1 || '—')}</div>
                                        <div class="small text-muted">${escapeHtml([item.businessPostalCode, item.businessCity].filter(Boolean).join(' '))}</div>
                                        ${fullAddress ? `
                                            <div class="mt-1 d-flex flex-wrap" style="gap:6px;">
                                                <a class="btn btn-sm btn-outline-primary crm-btn-icon crm-icon-only-btn" target="_blank" rel="noopener" href="${mapsUrl}" title="Google Maps"><i class="fas fa-map-marked-alt"></i></a>
                                                <a class="btn btn-sm btn-outline-secondary crm-btn-icon crm-icon-only-btn" target="_blank" rel="noopener" href="${streetViewUrl}" title="Street View"><i class="fas fa-street-view"></i></a>
                                            </div>` : ''}
                                    </td>
                                    <td>
                                        <span class="crm-data-badge mr-1 mb-1">Contacts ${escapeHtml(item.linkedContactsCount || 0)}</span>
                                        <span class="crm-data-badge mr-1 mb-1">Immeubles ${escapeHtml(item.linkedImmeublesCount || 0)}</span>
                                        <span class="crm-data-badge mr-1 mb-1">Docs ${escapeHtml(item.documentsCount || 0)}</span>
                                        <span class="crm-data-badge mr-1 mb-1">Notes ${escapeHtml(item.notesCount || 0)}</span>
                                        <span class="crm-data-badge mr-1 mb-1">Hist. ${escapeHtml(item.historiesCount || 0)}</span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center flex-wrap" style="gap:6px;">
                                            <button type="button" class="btn btn-sm btn-success js-link-company-existing" data-id="${escapeHtml(item.idCompany || '')}">
                                                <i class="fas fa-link mr-1"></i>Associer
                                            </button>
                                            <a class="btn btn-sm btn-outline-dark crm-btn-icon crm-icon-only-btn"
                                                href="${URLROOT + '/CompanyGroup/company/' + encodeURIComponent(item.idCompany || '')}"
                                                title="Ouvrir la fiche">
                                                <i class="fas fa-external-link-alt"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        }).join('')}
                    </tbody>
                </table>
            </div>`;
    }

    function loadCompanies() {
        feedback.innerHTML = '<div class="alert alert-light border mb-2"><i class="fas fa-spinner fa-spin mr-1"></i>Recherche en cours…</div>';
        $.ajax({
            url: URLROOT + '/public/json/crm/contact.php',
            method: 'GET',
            dataType: 'json',
            data: {
                action: 'searchCompaniesForLinking',
                idContact: idContact,
                search: searchInput.value || ''
            }
        }).done(function(response) {
            if (response && response.success) {
                feedback.innerHTML = '<div class="small text-muted mb-2">' + ((response.data || []).length) + ' résultat(s).</div>';
                renderCompanyResults(response.data || []);
            } else {
                feedback.innerHTML = '<div class="alert alert-warning mb-2">' + escapeHtml(response && response.message ? response.message : 'Recherche impossible.') + '</div>';
                results.innerHTML = '';
            }
        }).fail(function() {
            feedback.innerHTML = '<div class="alert alert-danger mb-2">Erreur réseau pendant la recherche.</div>';
            results.innerHTML = '';
        });
    }

    let timer = null;
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(timer);
            timer = setTimeout(loadCompanies, 300);
        });
    }

    if (modalEl && window.jQuery) {
        jQuery(modalEl).on('shown.bs.modal', function() {
            ensureModalFront();
            if (searchInput) {
                searchInput.focus();
            }
            loadCompanies();
        });
    }

    document.addEventListener('click', function(event) {
        const button = event.target.closest('.js-link-company-existing');
        if (!button) {
            return;
        }

        const idCompany = button.getAttribute('data-id');
        button.disabled = true;
        $.ajax({
            url: URLROOT + '/public/json/crm/contact.php?action=linkCompanyToContact',
            method: 'POST',
            dataType: 'json',
            data: {
                idContact: idContact,
                idCompany: idCompany
            }
        }).done(function(response) {
            if (response && response.success) {
                if (window.jQuery && modalEl) {
                    jQuery(modalEl).modal('hide');
                }
                location.reload();
            } else {
                alert(response && response.message ? response.message : 'Association impossible.');
            }
        }).fail(function() {
            alert('Erreur réseau pendant l’association.');
        }).always(function() {
            button.disabled = false;
        });
    });

    window.dissocierSocieteCRM = function(idCompany) {
        if (!confirm('Voulez-vous vraiment dissocier cette société ?')) {
            return;
        }
        $.ajax({
            url: URLROOT + '/public/json/crm/contact.php?action=unlinkCompanyToContact',
            method: 'POST',
            dataType: 'json',
            data: {
                idContact: idContact,
                idCompany: idCompany
            }
        }).done(function(response) {
            if (response && response.success) {
                location.reload();
            } else {
                alert(response && response.message ? response.message : 'Erreur lors de la dissociation.');
            }
        }).fail(function() {
            alert('Erreur réseau pendant la dissociation.');
        });
    };
})();
</script>
