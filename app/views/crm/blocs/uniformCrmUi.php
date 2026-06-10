<?php
if (defined('CRM_UNIFORM_UI_INCLUDED')) {
    return;
}
define('CRM_UNIFORM_UI_INCLUDED', true);
?>
<style>
    .crm-page-title-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 1rem;
        flex-wrap: wrap;
        margin-bottom: 0.75rem;
    }

    .crm-page-title {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.65rem;
        margin: 0;
        color: #0A1F44;
        font-weight: 700;
    }

    .crm-page-back {
        text-decoration: none;
        border: 1px solid rgba(10, 31, 68, 0.18);
        border-radius: 0.75rem;
        background: #ffffff;
        padding: 0.55rem 0.8rem;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }

    .crm-page-back:hover {
        text-decoration: none;
        transform: translateY(-1px);
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.14);
    }

    .crm-page-subtitle {
        display: block;
        margin-top: 0.35rem;
        color: #64748b;
        font-size: 0.92rem;
    }

    .crm-status-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.5rem 0.9rem;
        border-radius: 999px;
        font-weight: 700;
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
        margin-bottom: 0;
    }

    .crm-side-shell,
    .crm-section-card {
        border: none;
        border-radius: 1rem;
        box-shadow: 0 14px 32px rgba(15, 23, 42, 0.08);
        overflow: hidden;
        background: #ffffff;
    }

    .crm-side-shell {
        padding: 0;
    }

    .crm-side-nav {
        padding: 1rem 0.5rem 1.25rem;
        margin: 0;
    }

    .crm-side-nav .col-md-12,
    .crm-side-nav .col-sm-6,
    .crm-side-nav .col-xs-6 {
        margin-top: 0 !important;
        margin-bottom: 0.55rem;
    }

    .crm-side-link {
        width: 100%;
        display: flex;
        align-items: center;
        gap: 0.65rem;
        border-radius: 0.8rem;
        padding: 0.72rem 0.9rem;
        background: #eef4ff;
        color: #0A1F44 !important;
        font-weight: 700;
        border: 1px solid #d7e4ff;
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.04);
        transition: transform 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
    }

    .crm-side-link:hover,
    .crm-side-link:focus {
        text-decoration: none;
        background: #dbeafe;
        color: #0A1F44 !important;
        transform: translateY(-1px);
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
    }

    .crm-side-link.active {
        background: linear-gradient(135deg, #0A1F44 0%, #214f93 100%) !important;
        color: #ffffff !important;
        border-color: #0A1F44;
    }

    .crm-section-card {
        margin-bottom: 1rem;
    }

    .crm-card-header,
    .crm-section-card > .card-header,
    .crm-section-card .card-header {
        background: linear-gradient(135deg, #0A1F44 0%, #214f93 100%) !important;
        color: #ffffff !important;
        border-bottom: 0;
    }

    .crm-toolbar,
    .crm-header-actions,
    .crm-toolbar-actions,
    .crm-address-actions,
    .crm-action-stack {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.5rem;
    }

    .crm-header-actions,
    .crm-toolbar-actions {
        justify-content: flex-end;
    }

    .crm-btn-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        min-height: 36px;
        border-radius: 0.7rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .crm-icon-only-btn {
        width: 38px;
        min-width: 38px;
        height: 38px;
        padding: 0;
        gap: 0;
    }

    .crm-icon-only-btn i {
        margin: 0 !important;
    }

    .crm-data-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #dbe2ea;
        background: #f8fafc;
        border-radius: 999px;
        padding: 0.32rem 0.7rem;
        color: #334155;
        font-weight: 700;
        font-size: 0.82rem;
        margin-right: 0.3rem;
        margin-bottom: 0.3rem;
    }

    .crm-empty-state {
        border: 1px dashed #cbd5e1;
        background: #f8fafc;
        border-radius: 0.95rem;
        padding: 1rem 1.1rem;
    }

    .crm-modal-shell .modal-content {
        border: 0;
        border-radius: 1rem;
        box-shadow: 0 28px 70px rgba(2, 12, 27, 0.28);
    }

    .crm-modal-shell .modal-header {
        background: linear-gradient(135deg, #0A1F44 0%, #214f93 100%);
        color: #ffffff;
        border-bottom: 0;
    }

    .crm-modal-shell .modal-header .modal-title,
    .crm-modal-shell .modal-header .close,
    .crm-modal-shell .modal-header .close span {
        color: #ffffff !important;
        opacity: 1;
    }

    .crm-modal-shell .modal-body {
        background: #ffffff;
    }

    .crm-lift-modal {
        z-index: 2050 !important;
    }

    .crm-lift-modal .modal-dialog {
        pointer-events: auto;
    }

    .modal-backdrop.crm-modal-stack,
    .modal-backdrop.show.crm-modal-stack {
        z-index: 2040 !important;
    }

    .pac-container {
        z-index: 3000 !important;
    }

    .crm-form-fieldset {
        border: 1px solid #e2e8f0;
        border-radius: 1rem;
        padding: 1.1rem 1rem 1rem;
        background: #ffffff;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.06);
    }

    .crm-form-fieldset legend {
        width: auto;
        padding: 0 0.8rem;
        margin: 0 auto 1rem;
        color: #0A1F44;
        background: #ffffff;
        font-size: 1rem;
        border-radius: 999px;
    }

    .crm-form-section-card {
        border: 1px solid #e2e8f0;
        border-radius: 0.9rem;
        box-shadow: 0 8px 18px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    .crm-form-section-card .card-header {
        background: #f8fafc !important;
        color: #0A1F44 !important;
        border-bottom: 1px solid #e2e8f0;
    }

    .crm-form-submit-row {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    .crm-form-submit-row .btn {
        min-width: 180px;
        border-radius: 0.8rem;
        font-weight: 700;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.08);
    }

    .crm-result-alert {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .crm-result-alert .alert {
        width: 100%;
    }


    .crm-lots-summary {
        border: 1px solid #dbe2ea;
        background: #f8fafc;
        border-radius: 0.95rem;
        padding: 0.85rem 1rem;
    }

    .crm-lots-modal-table th,
    .crm-lots-modal-table td {
        vertical-align: middle;
    }

    .crm-lots-empty {
        border: 1px dashed #cbd5e1;
        background: #f8fafc;
        border-radius: 0.95rem;
        padding: 1.1rem;
        text-align: center;
        color: #64748b;
    }

    @media (max-width: 991.98px) {
        .crm-side-shell {
            margin-bottom: 1rem;
        }

        .crm-side-nav {
            padding: 0.8rem;
        }

        .crm-page-title-row {
            align-items: stretch;
        }
    }

</style>

<div class="modal fade crm-lift-modal crm-modal-shell" id="crmLotsModal" tabindex="-1" role="dialog"
    aria-labelledby="crmLotsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content shadow">
            <div class="modal-header">
                <h5 class="modal-title text-white" id="crmLotsModalLabel">
                    <i class="fas fa-th-large mr-2"></i>Lots liés
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Fermer">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="crmLotsModalMeta" class="crm-lots-summary mb-3" style="display:none;"></div>
                <div id="crmLotsModalContent">
                    <div class="crm-lots-empty">Sélectionnez une fiche pour consulter les lots liés.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>

(function() {
    if (window.crmUniformUiInitialized) {
        return;
    }
    window.crmUniformUiInitialized = true;

    var CRM_URLROOT = <?= json_encode(URLROOT) ?>;
    window.crmSidebarRegistry = window.crmSidebarRegistry || {};

    function crmEscapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/\"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function crmRequestedSection() {
        try {
            var params = new URLSearchParams(window.location.search);
            var requested = params.get('crm_section') || params.get('section');
            if (requested) {
                return requested;
            }
        } catch (e) {}
        if (window.location.hash) {
            return window.location.hash.replace(/^#/, '');
        }
        return null;
    }

    function currentOpenModalCount() {
        return document.querySelectorAll('.modal.show, .modal.in').length;
    }

    function syncBackdrop(modal) {
        var zIndex = 2050 + (currentOpenModalCount() * 20);
        modal.style.zIndex = zIndex;

        window.setTimeout(function() {
            var backdrops = document.querySelectorAll('.modal-backdrop');
            if (!backdrops.length) {
                return;
            }
            var backdrop = backdrops[backdrops.length - 1];
            backdrop.classList.add('crm-modal-stack');
            backdrop.style.zIndex = zIndex - 10;
        }, 0);
    }

    window.crmEnsureModalOnTop = function(modalOrSelector) {
        var modal = typeof modalOrSelector === 'string' ? document.querySelector(modalOrSelector) : modalOrSelector;
        if (!modal) {
            return;
        }
        if (modal.parentNode !== document.body) {
            document.body.appendChild(modal);
        }
        modal.classList.add('crm-lift-modal');
        modal.classList.add('crm-modal-shell');
        syncBackdrop(modal);
    };


    window.crmBuildSectionUrl = function(baseUrl, sectionId) {
        var url = String(baseUrl || '');
        if (!url) {
            return '';
        }

        var hash = '';
        if (url.indexOf('#') !== -1) {
            hash = url.substring(url.indexOf('#'));
            url = url.substring(0, url.indexOf('#'));
        }

        url = url.replace(/([?&])crm_section=[^&]*/g, '$1').replace(/[?&]$/, '');
        url += (url.indexOf('?') === -1 ? '?' : '&') + 'crm_section=' + encodeURIComponent(sectionId || 'activity');
        return url + hash;
    };

    window.crmActivateSidebarSection = function(sidebarSelector, sectionId, storageKey, fallbackUrl) {
        var registry = window.crmSidebarRegistry || {};
        if (registry[sidebarSelector] && typeof registry[sidebarSelector].activate === 'function') {
            registry[sidebarSelector].activate(sectionId || registry[sidebarSelector].defaultSection || 'activity');
            return true;
        }

        var sidebar = sidebarSelector ? document.querySelector(sidebarSelector) : null;
        if (sidebar) {
            var link = sidebar.querySelector('[data-section="' + (sectionId || 'activity') + '"]');
            if (link) {
                link.click();
                return true;
            }
        }

        if (fallbackUrl) {
            window.location.href = window.crmBuildSectionUrl(fallbackUrl, sectionId || 'activity');
        }

        return false;
    };

    window.crmPersistSidebarSections = function(sidebarSelector, storageKey) {
        var sidebar = document.querySelector(sidebarSelector);
        if (!sidebar) {
            return;
        }

        var navLinks = sidebar.querySelectorAll('[data-section]');
        var sections = document.querySelectorAll('.content-section');
        if (!navLinks.length || !sections.length) {
            return;
        }

        var firstSection = navLinks[0] ? navLinks[0].getAttribute('data-section') : null;

        function activateSection(sectionId) {
            if (!sectionId) {
                sectionId = firstSection;
            }

            var sectionExists = Array.prototype.some.call(navLinks, function(link) {
                return link.getAttribute('data-section') === sectionId;
            });

            if (!sectionExists) {
                sectionId = firstSection;
            }

            navLinks.forEach(function(link) {
                link.classList.toggle('active', link.getAttribute('data-section') === sectionId);
            });

            sections.forEach(function(section) {
                section.classList.toggle('active', section.id === sectionId);
            });

            try {
                if (storageKey) {
                    sessionStorage.setItem(storageKey, sectionId);
                }
            } catch (e) {}
        }

        navLinks.forEach(function(link) {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                activateSection(this.getAttribute('data-section'));
            });
        });

        window.crmSidebarRegistry[sidebarSelector] = {
            activate: activateSection,
            defaultSection: firstSection,
            storageKey: storageKey
        };

        var savedSection = null;
        try {
            savedSection = storageKey ? sessionStorage.getItem(storageKey) : null;
        } catch (e) {}

        activateSection(crmRequestedSection() || savedSection || firstSection);
    };

    window.crmWaitForGooglePlaces = window.crmWaitForGooglePlaces || function(callback, attempt) {
        attempt = attempt || 0;
        if (typeof callback !== 'function') {
            return;
        }
        if (typeof google !== 'undefined' && google.maps && google.maps.places) {
            callback();
            return;
        }
        if (attempt >= 80) {
            return;
        }
        window.setTimeout(function() {
            window.crmWaitForGooglePlaces(callback, attempt + 1);
        }, 250);
    };


    function crmLotsEndpoint(entityType, entityId) {
        var type = String(entityType || '').toLowerCase();
        var id = String(entityId || '').trim();
        if (!id) {
            return '';
        }

        if (type === 'company' || type === 'societe' || type === 'société') {
            return CRM_URLROOT + '/json/campagne_cabinet_bruno/CampagneCb.php?action=getLotsByCompany&idCompany=' + encodeURIComponent(id);
        }

        if (type === 'contact') {
            return CRM_URLROOT + '/json/campagne_cabinet_bruno/CampagneCb.php?action=getLotsByContact&idContact=' + encodeURIComponent(id);
        }

        return '';
    }

    function crmRenderLotsModal(options, lots) {
        var meta = document.getElementById('crmLotsModalMeta');
        var content = document.getElementById('crmLotsModalContent');
        if (!content || !meta) {
            return;
        }

        lots = Array.isArray(lots) ? lots : [];
        var entityName = options.name || 'Fiche';
        var entityTypeLabel = options.type === 'Company' ? 'Société' : (options.type === 'Contact' ? 'Contact' : String(options.type || 'Fiche'));

        meta.innerHTML = '<div class="d-flex align-items-center justify-content-between flex-wrap" style="gap:0.75rem;">' +
            '<div><div class="font-weight-bold">' + crmEscapeHtml(entityName) + '</div><div class="small text-muted">Consultation des lots liés</div></div>' +
            '<div class="crm-toolbar"><span class="crm-data-badge">' + crmEscapeHtml(entityTypeLabel) + '</span><span class="crm-data-badge">Lots ' + lots.length + '</span></div>' +
            '</div>';
        meta.style.display = 'block';

        if (!lots.length) {
            content.innerHTML = '<div class="crm-lots-empty">Aucun lot n\'est lié à cette fiche.</div>';
            return;
        }

        var html = '<div class="table-responsive">';
        html += '<table class="table table-bordered table-sm crm-lots-modal-table mb-0">';
        html += '<thead class="thead-light"><tr><th>#</th><th>Numéro App</th><th>Étage</th><th>Code Porte</th><th>Bâtiment</th><th>Tantième</th><th>Occupant</th></tr></thead><tbody>';

        lots.forEach(function(lot, index) {
            html += '<tr>' +
                '<td>' + (index + 1) + '</td>' +
                '<td>' + crmEscapeHtml(lot.numeroApp || '') + '</td>' +
                '<td>' + crmEscapeHtml(lot.etage || '') + '</td>' +
                '<td>' + crmEscapeHtml(lot.codePorte || '') + '</td>' +
                '<td>' + crmEscapeHtml(lot.batiment || '') + '</td>' +
                '<td>' + crmEscapeHtml(lot.tantieme || '') + '</td>' +
                '<td>' + crmEscapeHtml(lot.occupant || '') + '</td>' +
                '</tr>';
        });

        html += '</tbody></table></div>';
        content.innerHTML = html;
    }

    window.crmOpenLotsModal = function(options) {
        options = options || {};
        var modal = document.getElementById('crmLotsModal');
        var meta = document.getElementById('crmLotsModalMeta');
        var content = document.getElementById('crmLotsModalContent');
        var entityType = String(options.type || options.entityType || '').trim();
        var entityId = String(options.id || options.entityId || '').trim();
        var entityName = String(options.name || options.entityName || '').trim();

        if (!modal || !content) {
            return false;
        }

        var url = crmLotsEndpoint(entityType, entityId);
        if (!url) {
            meta.style.display = 'none';
            content.innerHTML = '<div class="alert alert-warning mb-0">Impossible de charger les lots pour cette fiche.</div>';
            if (window.jQuery) {
                window.crmEnsureModalOnTop(modal);
                jQuery(modal).modal('show');
            }
            return false;
        }

        meta.style.display = 'none';
        content.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"><span class="sr-only">Chargement…</span></div><div class="small text-muted mt-2">Chargement des lots…</div></div>';

        if (window.jQuery) {
            window.crmEnsureModalOnTop(modal);
            jQuery(modal).modal('show');
        }

        var onSuccess = function(lots) {
            crmRenderLotsModal({
                type: entityType,
                id: entityId,
                name: entityName
            }, lots);
        };

        var onError = function() {
            meta.style.display = 'none';
            content.innerHTML = '<div class="alert alert-danger mb-0">Erreur lors du chargement des lots.</div>';
        };

        if (typeof window.jQuery !== 'undefined') {
            jQuery.ajax({
                url: url,
                type: 'GET',
                dataType: 'json'
            }).done(onSuccess).fail(onError);
        } else if (window.fetch) {
            fetch(url, {
                credentials: 'same-origin'
            }).then(function(response) {
                return response.json();
            }).then(onSuccess).catch(onError);
        } else {
            onError();
        }

        return false;
    };

    document.addEventListener('click', function(event) {
        var lotsBtn = event.target.closest('.js-crm-open-lots');
        if (lotsBtn) {
            event.preventDefault();
            window.crmOpenLotsModal({
                type: lotsBtn.getAttribute('data-entity-type'),
                id: lotsBtn.getAttribute('data-entity-id'),
                name: lotsBtn.getAttribute('data-entity-name')
            });
            return;
        }

        var agendaBtn = event.target.closest('.js-crm-open-agenda');
        if (agendaBtn) {
            event.preventDefault();
            var sectionId = agendaBtn.getAttribute('data-section') || 'activity';
            var sidebarSelector = agendaBtn.getAttribute('data-sidebar');
            var storageKey = agendaBtn.getAttribute('data-storage-key');
            var targetUrl = agendaBtn.getAttribute('data-url') || agendaBtn.getAttribute('href') || '';

            if (sidebarSelector && window.crmActivateSidebarSection(sidebarSelector, sectionId, storageKey)) {
                return;
            }

            if (targetUrl) {
                window.location.href = window.crmBuildSectionUrl(targetUrl, sectionId);
            }
        }
    });

    function bindModalStacking() {
        if (window.crmModalStackingBound || typeof window.jQuery === 'undefined') {
            return false;
        }
        window.crmModalStackingBound = true;

        jQuery(document).on('show.bs.modal', '.crm-lift-modal', function() {
            window.crmEnsureModalOnTop(this);
        });

        jQuery(document).on('shown.bs.modal', '.crm-lift-modal', function() {
            window.crmEnsureModalOnTop(this);
        });

        jQuery(document).on('hidden.bs.modal', '.crm-lift-modal', function() {
            var bodyHasOpenModal = currentOpenModalCount() > 0;
            document.body.classList.toggle('modal-open', bodyHasOpenModal);
        });

        return true;
    }

    if (!bindModalStacking()) {
        var attempts = 0;
        var timer = window.setInterval(function() {
            attempts += 1;
            if (bindModalStacking() || attempts > 80) {
                window.clearInterval(timer);
            }
        }, 250);
    }
})();
</script>
