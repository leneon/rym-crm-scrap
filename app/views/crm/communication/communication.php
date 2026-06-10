<?php
$_SESSION['BAK_URL_LISTE'] = $_SERVER['REQUEST_URI'];
$roleUser = isset($_SESSION["connectedUser"]->idRole)        ? $_SESSION["connectedUser"]->idRole        : "";
$idUser   = isset($_SESSION["connectedUser"]->idUtilisateur) ? $_SESSION["connectedUser"]->idUtilisateur : "";

$contextType = $documentContext    ?? 'company';
$contextId   = $documentContextId ?? 0;

$companyEmail = $contextType == "company" && isset($data['company']->email)
    ? $data['company']->email
    : ($contextType == "contact" && $contact ? $contact->email : "");

// ─── Résolution du numéro de téléphone ─────────────────────────
function _resolvePhone($obj, array $fields): string {
    if (!$obj) return '';
    foreach ($fields as $f) {
        $v = '';
        if (is_object($obj) && isset($obj->$f))   $v = (string)$obj->$f;
        elseif (is_array($obj) && isset($obj[$f])) $v = (string)$obj[$f];
        if (strlen(preg_replace('/\D/', '', $v)) >= 8) return $v;
    }
    return '';
}

$_phoneFields = ['whatsapp','tel','telPro','mobile','telephone','businessPhone','phone','phoneNumber','portable'];

$contactPhone = '';
if ($contextType === 'contact' && $contact) {
    $contactPhone = _resolvePhone($contact, $_phoneFields);
} else {
    $co = ($contextType === 'company' && isset($data['company']))
        ? $data['company']
        : ($company ?? null);
    $contactPhone = _resolvePhone($co, $_phoneFields);
}
$contactPhoneClean = preg_replace('/\D/', '', $contactPhone);

$waIframeUrl = URLROOT . '/WhatsAppModule/embed'
    . '?embedded=1'
    . ($contactPhoneClean ? '&phone=' . urlencode($contactPhoneClean) : '');
?>

<div class="section-title">
    <h2><span><i class="fas fa-fw fa-envelope" style="color:#c00000"></i></span> GESTION DE LA COMMUNICATION</h2>
</div>

<!-- ============================================================
     STYLES
============================================================ -->
<style>
/* ─── Onglets ────────────────────────────────────────────── */
#commTabs .nav-link {
    color: #0A1F44 !important;
    font-weight: 600;
    background: #f4f6f8;
    border: 1px solid #dee2e6;
    border-bottom: none;
    border-radius: 6px 6px 0 0;
    margin-right: 4px;
    padding: 8px 16px;
    transition: background .15s, color .15s;
}
#commTabs .nav-link:hover  { background: #e2e6ea; color: #0A1F44 !important; }
#commTabs .nav-link.active { background: #c00000 !important; color: #fff !important; border-color: #c00000; }
#commTabs .nav-link i      { margin-right: 6px; }

/* ─── Conteneur iframe WhatsApp ─────────────────────────── */
#wa-embed-container {
    background: #eae6df;
    border-radius: 0 0 8px 8px;
    /* overflow:hidden coupe tout ce qui dépasse */
    overflow: hidden;
    position: relative;
    height: 680px;
    max-height: 680px;
    border: 1px solid #dee2e6;
    border-top: none;
    /* Empêche tout scroll horizontal/vertical sur le conteneur */
    display: flex;
    flex-direction: column;
}

#wa-embed-frame {
    width: 100%;
    height: 100%;
    border: none;
    display: block;
    flex-shrink: 0;
}

/* ─── Loader ─────────────────────────────────────────────── */
#wa-embed-loader {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background: #eae6df;
    gap: 14px;
    color: #555;
    font-size: .9rem;
    z-index: 5;
    transition: opacity .3s;
}
#wa-embed-loader .wa-spinner-lg {
    width: 40px; height: 40px;
    border: 4px solid rgba(37,211,102,.2);
    border-top-color: #25D366;
    border-radius: 50%;
    animation: spin-comm .8s linear infinite;
}
@keyframes spin-comm { to { transform: rotate(360deg); } }

/* ─── Placeholder sans numéro ───────────────────────────── */
#wa-no-phone {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 320px;
    padding: 40px 20px;
    text-align: center;
    color: #888;
    border: 1px solid #dee2e6;
    border-top: none;
    border-radius: 0 0 8px 8px;
    background: #fafafa;
}
#wa-no-phone i { font-size: 3.5rem; color: #25D366; opacity: .35; margin-bottom: 16px; display: block; }
#wa-no-phone h5 { color: #555; margin-bottom: 8px; }
#wa-no-phone p  { color: #999; font-size: .88rem; margin-bottom: 20px; max-width: 340px; }
.wa-goto-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #075E54;
    color: white !important;
    border-radius: 20px;
    padding: 9px 20px;
    font-size: .85rem;
    font-weight: 600;
    text-decoration: none;
    transition: background .15s;
}
.wa-goto-btn:hover { background: #25D366; text-decoration: none; color: white !important; }
</style>

<!-- ============================================================
     ONGLETS
============================================================ -->
<div class="container-fluid p-0">
    <ul class="nav nav-tabs border-0 mb-0" id="commTabs" role="tablist">
        <li class="nav-item">
            <a class="nav-link active" id="tab-email" data-toggle="tab" href="#pane-email" role="tab">
                <i class="fas fa-envelope"></i> Email
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="tab-phone" data-toggle="tab" href="#pane-phone" role="tab">
                <i class="fas fa-phone-alt"></i> Appel téléphonique
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="tab-sms" data-toggle="tab" href="#pane-sms" role="tab">
                <i class="fas fa-sms"></i> SMS
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="tab-whatsapp" data-toggle="tab" href="#pane-whatsapp" role="tab">
                <i class="fab fa-whatsapp"></i> WhatsApp
            </a>
        </li>
    </ul>

    <div class="tab-content border border-top-0 bg-white rounded-bottom p-0" id="commTabsContent">

        <!-- ═══ EMAIL ══════════════════════════════════════════ -->
        <div class="tab-pane fade show active p-3" id="pane-email" role="tabpanel">
            <button class="btn btn-danger rounded-pill my-3" id="newEmailBtn">
                <i class="fas fa-plus-circle"></i> Nouveau email
            </button>
            <div class="card shadow mb-4" id="emailTableCard">
                <div class="card-body">
                    <div id="placeListTicketEmail">
                        <div class="text-center py-4">
                            <img src="<?= URLROOT ?>/public/images/loader-image.gif" style="width:80px;" alt="">
                            <p class="text-danger font-weight-bold mt-2">Chargement en cours...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══ APPEL ══════════════════════════════════════════ -->
        <div class="tab-pane fade p-3" id="pane-phone" role="tabpanel">
            <button class="btn btn-danger rounded-pill my-3"
                onclick="callContact('<?= $company ? $company->businessPhone : '' ?>')">
                <i class="fas fa-phone"></i> Nouvel appel
            </button>
            <div class="card shadow mb-4">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="phoneDataTable" width="100%">
                            <thead><tr>
                                <th>#</th><th>Numéro</th><th>Contact</th>
                                <th>Téléphone</th><th>Date</th><th>Durée</th><th>Commentaire</th>
                            </tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══ SMS ════════════════════════════════════════════ -->
        <div class="tab-pane fade p-3" id="pane-sms" role="tabpanel">
            <div class="card shadow mb-4">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="smsDataTable" width="100%">
                            <thead><tr>
                                <th>#</th><th>N° ticket</th><th>Contact</th>
                                <th>Téléphone</th><th>Message</th><th>Date</th><th>Statut</th>
                            </tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══ WHATSAPP ════════════════════════════════════════ -->
        <div class="tab-pane fade" id="pane-whatsapp" role="tabpanel">

            <?php if ($contactPhoneClean): ?>
            <div id="wa-embed-container">
                <div id="wa-embed-loader">
                    <div class="wa-spinner-lg"></div>
                    <div style="text-align:center;">
                        <strong style="color:#075E54;display:block;margin-bottom:4px;">
                            <i class="fab fa-whatsapp" style="color:#25D366;margin-right:6px;"></i>Chargement WhatsApp
                        </strong>
                        <span style="font-size:.8rem;color:#888;">
                            Numéro : <?= htmlspecialchars($contactPhone) ?>
                        </span>
                    </div>
                </div>
                <iframe
                    id="wa-embed-frame"
                    data-src="<?= htmlspecialchars($waIframeUrl) ?>"
                    title="WhatsApp Center"
                    sandbox="allow-scripts allow-same-origin allow-forms allow-popups allow-modals">
                </iframe>
            </div>

            <?php else: ?>
            <div id="wa-no-phone">
                <i class="fab fa-whatsapp"></i>
                <h5>Aucun numéro disponible</h5>
                <p>Aucun numéro de téléphone n'est renseigné pour ce contact.<br>
                   Ajoutez un numéro WhatsApp dans la fiche pour accéder à la messagerie.</p>
                <a href="<?= URLROOT ?>/WhatsAppModule/index" class="wa-goto-btn" target="_blank">
                    <i class="fab fa-whatsapp"></i> Ouvrir WhatsApp Center
                </a>
            </div>
            <?php endif; ?>

        </div><!-- /pane-whatsapp -->

    </div><!-- /tab-content -->
</div>

<?php
@include_once dirname(__FILE__) . '/../../blocs/boitesModal.php';
@include_once dirname(__FILE__) . '/../blocs/boitesModal.php';
?>

<!-- ============================================================
     JAVASCRIPT
============================================================ -->
<script>
$(document).ready(function () {

    /* ── Email ──────────────────────────────────────────────── */
    const companyEmail = "<?= addslashes($companyEmail) ?>";
    if (!companyEmail.trim()) {
        $('#newEmailBtn').addClass('disabled').attr('title', "Pas d'adresse email");
    }

    loadListTicket();

    function loadListTicket() {
        $.ajax({
            url: '<?= URLROOT ?>/public/json/crm/ticket.php?action=listTicketByContext',
            method: 'GET',
            data: { contextId: '<?= $contextId ?>', contextType: '<?= $contextType ?>' },
            success: function (response) {
                const obj = JSON.parse(response);
                $("#liste-emails-OP").remove();
                document.getElementById('placeListTicketEmail').innerHTML = obj;
                if ($.fn.DataTable) {
                    $('#liste-emails-OP').DataTable({
                        oLanguage: {
                            sZeroRecords: "Aucune donnée !",
                            sSearch: "Recherche :",
                            sLengthMenu: "Nombre d'éléments _MENU_",
                            sInfo: "Affichage de _START_ à _END_ sur _TOTAL_ entrées",
                            sInfoEmpty: "0 à 0 sur 0 entrée",
                            sInfoFiltered: "(filtré de _MAX_ total)"
                        },
                        language: { paginate: { previous: "<<", next: ">>" } }
                    });
                }
            }
        });
    }

    $('#newEmailBtn').on('click', function () {
        if (!companyEmail.trim()) { alert("Pas d'adresse email."); return; }
        const form = document.createElement("form");
        form.method = "POST";
        form.action = "<?= URLROOT . '/Ticket/contacts' ?>";
        [
            { name: "emailChecked[]", value: "<?= $contextId ?>#" + companyEmail },
            { name: "ifSeparateSend",  value: "0" },
            { name: "contextType",     value: "<?= $contextType ?>" }
        ].forEach(function (d) {
            const el = document.createElement("input");
            el.type = "hidden"; el.name = d.name; el.value = d.value;
            form.appendChild(el);
        });
        document.body.appendChild(form);
        form.submit();
    });

    /* ══════════════════════════════════════════════════════════
       WhatsApp — chargement paresseux de l'iframe
    ══════════════════════════════════════════════════════════ */
    let waEmbedLoaded = false;

    function loadWaEmbed() {
        if (waEmbedLoaded) return;
        const frame = document.getElementById('wa-embed-frame');
        if (!frame) return;
        const src = frame.getAttribute('data-src');
        if (!src) return;

        frame.addEventListener('load', function () {
            /* ─────────────────────────────────────────────────────────
             * INJECTION CSS dans l'iframe (même domaine uniquement)
             * On masque la navbar et la sidebar du layout CRM
             * pour ne montrer que le composant WhatsApp.
             * ───────────────────────────────────────────────────────── */
            try {
                const iDoc = frame.contentDocument || frame.contentWindow.document;
                if (iDoc) {
                    const style = iDoc.createElement('style');
                    style.textContent = [
                        /* Navbar principale CRM */
                        'nav, .navbar, #navbar, .top-bar, .topbar,',
                        '.header, #header, .app-header { display:none !important; }',

                        /* Sidebar / menu latéral CRM */
                        '.sidebar, #sidebar, .side-nav, .sidenav,',
                        '.left-panel, #left-panel, .nav-sidebar,',
                        '.main-sidebar, #main-sidebar { display:none !important; }',

                        /* Ajuste le contenu principal pour prendre tout l'espace */
                        '.content-wrapper, #content-wrapper, .main-content,',
                        '#main-content, .page-wrapper, .wrapper {',
                        '    margin: 0 !important;',
                        '    padding: 0 !important;',
                        '    width: 100% !important;',
                        '    min-height: 100vh !important;',
                        '}',

                        /* Supprime tout scroll parasite */
                        'body, html {',
                        '    overflow: hidden !important;',
                        '    margin: 0 !important;',
                        '    padding: 0 !important;',
                        '}'
                    ].join('\n');
                    iDoc.head.appendChild(style);
                }
            } catch (e) {
                /* Cross-origin : impossible d'injecter — la vue embed
                   doit gérer elle-même la suppression du layout */
                console.warn('WA iframe CSS injection blocked (cross-origin):', e);
            }

            const loader = document.getElementById('wa-embed-loader');
            if (loader) {
                loader.style.opacity = '0';
                setTimeout(function () { loader.style.display = 'none'; }, 300);
            }
            waEmbedLoaded = true;
        });

        frame.src = src;
    }

    // Bootstrap 4 : déclencher au clic sur l'onglet WhatsApp
    $('a[href="#pane-whatsapp"]').on('shown.bs.tab', function () {
        loadWaEmbed();
    });

    // Compatibilité extra (data-toggle direct)
    $('#tab-whatsapp').on('click', function () {
        setTimeout(loadWaEmbed, 100);
    });

    // Si l'onglet est déjà actif au chargement
    if ($('#tab-whatsapp').hasClass('active') || $('#pane-whatsapp').hasClass('show')) {
        setTimeout(loadWaEmbed, 200);
    }

});
</script>