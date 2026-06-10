<?php include_once APPROOT . '/views/crm/blocs/uniformCrmUi.php'; ?>
<?php
$idCompany = $documentContextId ?? ($company->idCompany ?? null);
$contacts = $contacts ?? ($data['contacts'] ?? []);
?>

<div class="card crm-section-card">
    <div class="card-header bg-secondary crm-card-header">
        <div class="row align-items-center">
            <div class="col-md-7">
                <h5 class="mt-2 text-white mb-0" id="exampleModalLabel">Contacts liés</h5>
            </div>
            <div class="col-md-5 text-right crm-header-actions">
                <button type="button" class="btn btn-sm btn-outline-light ml-1 crm-btn-icon" data-toggle="modal" data-target="#linkExistingContactModal">
                    <i class="fas fa-link"></i>
                    Lier un contact existant
                </button>
                <a type="button" rel="tooltip" title="Ajouter"
                    href="<?= linkTo('ContactGroup', 'newContactForCompany', $idCompany) ?>"
                    class="btn btn-sm btn-info ml-1 crm-btn-icon">
                    <i class="fas fa-plus" style="color: #ffffff"></i>
                    Créer un contact
                </a>
            </div>
        </div>
    </div>

    <div class="modal fade crm-lift-modal crm-modal-shell" id="linkExistingContactModal" tabindex="-1" role="dialog" aria-labelledby="linkExistingContactModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
            <div class="modal-content shadow">
                <div class="modal-header bg-secondary text-white">
                    <h5 class="modal-title text-white" id="linkExistingContactModalLabel">Associer un contact existant</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Fermer">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="font-weight-bold">Recherche</label>
                            <input type="text" class="form-control" id="existingContactSearch" placeholder="Nom, prénom, téléphone, email, ville, adresse…">
                            <small class="text-muted">Recherche AJAX pour éviter le chargement massif de tous les contacts.</small>
                        </div>
                    </div>
                    <div id="existingContactSearchFeedback"></div>
                    <div id="existingContactResults"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="table-responsive mt-2">
        <table class="table table-bordered table-sm" id="linkedContactsTable" width="100%" cellspacing="0">
            <thead>
                <tr>
                    <th>#</th>
                                        <th>Nom complet</th>
                    <th>Téléphone</th>
                    <th>Email</th>
                    <th>Statut</th>
                    <th>Adresse</th>
                    <th>Infos CRM</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($contacts)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center;">Aucun contact trouvé.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($contacts as $index => $contact): ?>
                        <?php
                        $fullAddress = trim(implode(', ', array_filter([
                            trim((string)($contact->adresse ?? '')),
                            trim((string)($contact->codePostal ?? '')),
                            trim((string)($contact->ville ?? ''))
                        ])), ', ');
                        $mapsUrl = $fullAddress !== '' ? ('https://www.google.com/maps/search/?api=1&query=' . rawurlencode($fullAddress)) : '';
                        $streetViewUrl = $fullAddress !== '' ? ('https://www.google.com/maps?q=' . rawurlencode($fullAddress) . '&layer=c') : '';
                        $phoneDigits = preg_replace('/\D+/', '', (string)($contact->tel ?? ''));
                        $contactFullName = trim(($contact->prenom ?? '') . ' ' . ($contact->nom ?? ''));
                        ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= htmlspecialchars(trim(($contact->prenom ?? '') . ' ' . ($contact->nom ?? '')), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($contact->tel ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($contact->email ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(ucfirst((string)($contact->statut ?? '—')), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($fullAddress !== ''): ?>
                                    <div><?= htmlspecialchars($contact->adresse ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="small text-muted"><?= htmlspecialchars(trim(implode(' ', array_filter([$contact->codePostal ?? '', $contact->ville ?? '']))), ENT_QUOTES, 'UTF-8') ?></div>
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
                            <td>
                                <span class="crm-data-badge mr-1 mb-1">Sociétés <?= (int)($contact->linkedCompaniesCount ?? 0) ?></span>
                                <span class="crm-data-badge mr-1 mb-1">Immeubles <?= (int)($contact->linkedImmeublesCount ?? 0) ?></span>
                                <span class="crm-data-badge mr-1 mb-1">Docs <?= (int)($contact->documentsCount ?? 0) ?></span>
                                <span class="crm-data-badge mr-1 mb-1">Notes <?= (int)($contact->notesCount ?? 0) ?></span>
                                <span class="crm-data-badge mr-1 mb-1">Hist. <?= (int)($contact->historiesCount ?? 0) ?></span>
                            </td>
                            <td style="text-align: center;">
                                <div class="d-flex justify-content-center flex-wrap" style="gap:6px;">
                                    <a rel="tooltip" title="Ouvrir la fiche"
                                        href="<?= URLROOT ?>/ContactGroup/contact/<?= (int)$contact->idContact ?>"
                                        class="btn btn-sm btn-warning crm-btn-icon crm-icon-only-btn">
                                        <i class="fas fa-edit" style="color: #ffffff"></i>
                                    </a>
                                    <?php if ($phoneDigits !== ''): ?>
                                        <a rel="tooltip" title="WhatsApp" class="btn btn-sm btn-success crm-btn-icon crm-icon-only-btn" target="_blank" rel="noopener"
                                            href="https://api.whatsapp.com/send?phone=33<?= htmlspecialchars($phoneDigits, ENT_QUOTES, 'UTF-8') ?>">
                                            <i class="fab fa-whatsapp" style="color: #ffffff"></i>
                                        </a>
                                        <a rel="tooltip" title="Téléphoner" class="btn btn-sm btn-secondary crm-btn-icon crm-icon-only-btn"
                                            href="tel:<?= htmlspecialchars((string)($contact->tel ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                            <i class="fas fa-phone-alt" style="color: #ffffff"></i>
                                        </a>
                                    <?php endif; ?>
                                    <button type="button" rel="tooltip" title="Supprimer"
                                        onclick="if (typeof onClickDelete === 'function') { onClickDelete(<?= (int)$contact->idContact ?>, '', '<?= htmlspecialchars($contactFullName, ENT_QUOTES, 'UTF-8') ?>'); } else { alert('La suppression détaillée n\'est pas disponible sur cette vue.'); }"
                                        class="btn btn-sm btn-danger crm-btn-icon crm-icon-only-btn">
                                        <i class="fas fa-trash" style="color: #ffffff"></i>
                                    </button>
                                    <button type="button" rel="tooltip" title="Dissocier"
                                        onclick="dissocierContactCRM(<?= (int)$contact->idContact ?>)"
                                        class="btn btn-sm btn-outline-danger crm-btn-icon crm-icon-only-btn">
                                        <i class="fas fa-unlink"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function() {
    const URLROOT = <?= json_encode(URLROOT) ?>;
    const idCompany = <?= json_encode((int)$idCompany) ?>;
    const searchInput = document.getElementById('existingContactSearch');
    const feedback = document.getElementById('existingContactSearchFeedback');
    const results = document.getElementById('existingContactResults');
    const modalEl = document.getElementById('linkExistingContactModal');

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

    function renderContactResults(items) {
        if (!items || !items.length) {
            results.innerHTML = '<div class="alert alert-light border text-muted mb-0">Aucun contact disponible pour cette recherche.</div>';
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
                            const fullName = [item.prenom, item.nom].filter(Boolean).join(' ');
                            const fullAddress = [item.adresse, item.codePostal, item.ville].filter(Boolean).join(', ');
                            const mapsUrl = fullAddress ? 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(fullAddress) : '#';
                            const streetViewUrl = fullAddress ? 'https://www.google.com/maps?q=' + encodeURIComponent(fullAddress) + '&layer=c' : '#';
                            return `
                                <tr>
                                    <td>${index + 1}</td>
                                    <td>
                                        <div class="font-weight-bold">${escapeHtml(fullName)}</div>
                                        <div class="small text-muted">${escapeHtml(item.statut || '')}</div>
                                    </td>
                                    <td>
                                        <div>${escapeHtml(item.tel || '—')}</div>
                                        <div>${escapeHtml(item.email || '—')}</div>
                                        <div class="small text-muted">${escapeHtml(item.statut || '')}</div>
                                    </td>
                                    <td>
                                        <div>${escapeHtml(item.adresse || '—')}</div>
                                        <div class="small text-muted">${escapeHtml([item.codePostal, item.ville].filter(Boolean).join(' '))}</div>
                                        ${fullAddress ? `
                                            <div class="mt-1 d-flex flex-wrap" style="gap:6px;">
                                                <a class="btn btn-sm btn-outline-primary crm-btn-icon crm-icon-only-btn" target="_blank" rel="noopener" href="${mapsUrl}" title="Google Maps"><i class="fas fa-map-marked-alt"></i></a>
                                                <a class="btn btn-sm btn-outline-secondary crm-btn-icon crm-icon-only-btn" target="_blank" rel="noopener" href="${streetViewUrl}" title="Street View"><i class="fas fa-street-view"></i></a>
                                            </div>` : ''}
                                    </td>
                                    <td>
                                        <span class="crm-data-badge mr-1 mb-1">Sociétés ${escapeHtml(item.linkedCompaniesCount || 0)}</span>
                                        <span class="crm-data-badge mr-1 mb-1">Immeubles ${escapeHtml(item.linkedImmeublesCount || 0)}</span>
                                        <span class="crm-data-badge mr-1 mb-1">Docs ${escapeHtml(item.documentsCount || 0)}</span>
                                        <span class="crm-data-badge mr-1 mb-1">Notes ${escapeHtml(item.notesCount || 0)}</span>
                                        <span class="crm-data-badge mr-1 mb-1">Hist. ${escapeHtml(item.historiesCount || 0)}</span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center flex-wrap" style="gap:6px;">
                                            <button type="button" class="btn btn-sm btn-success js-link-contact-existing" data-id="${escapeHtml(item.idContact || '')}">
                                                <i class="fas fa-link mr-1"></i>Associer
                                            </button>
                                            <a class="btn btn-sm btn-outline-dark crm-btn-icon crm-icon-only-btn"
                                                href="${URLROOT + '/ContactGroup/contact/' + encodeURIComponent(item.idContact || '')}"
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

    function loadContacts() {
        feedback.innerHTML = '<div class="alert alert-light border mb-2"><i class="fas fa-spinner fa-spin mr-1"></i>Recherche en cours…</div>';
        $.ajax({
            url: URLROOT + '/public/json/crm/company.php',
            method: 'GET',
            dataType: 'json',
            data: {
                action: 'searchContactsForLinking',
                idCompany: idCompany,
                search: searchInput.value || ''
            }
        }).done(function(response) {
            if (response && response.success) {
                feedback.innerHTML = '<div class="small text-muted mb-2">' + ((response.data || []).length) + ' résultat(s).</div>';
                renderContactResults(response.data || []);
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
            timer = setTimeout(loadContacts, 300);
        });
    }

    if (modalEl && window.jQuery) {
        jQuery(modalEl).on('shown.bs.modal', function() {
            ensureModalFront();
            if (searchInput) {
                searchInput.focus();
            }
            loadContacts();
        });
    }

    document.addEventListener('click', function(event) {
        const button = event.target.closest('.js-link-contact-existing');
        if (!button) {
            return;
        }

        const idContact = button.getAttribute('data-id');
        button.disabled = true;
        $.ajax({
            url: URLROOT + '/public/json/crm/company.php?action=linkContactToCompany',
            method: 'POST',
            dataType: 'json',
            data: {
                idCompany: idCompany,
                idContact: idContact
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

    window.dissocierContactCRM = function(idContact) {
        if (!confirm('Voulez-vous vraiment dissocier ce contact ?')) {
            return;
        }
        $.ajax({
            url: URLROOT + '/public/json/crm/company.php?action=unlinkContactToCompany',
            method: 'POST',
            dataType: 'json',
            data: {
                idCompany: idCompany,
                idContact: idContact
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
