<?php
$_SESSION['BAK_URL_LISTE'] = $_SERVER['REQUEST_URI'];

$contextType = 'immeuble';
$contextId = isset($immeuble->idImmeuble) ? (int)$immeuble->idImmeuble : 0;

$coproContacts = isset($immeuble->contacts) && is_array($immeuble->contacts) ? $immeuble->contacts : [];
$coproCompanies = isset($immeuble->companies) && is_array($immeuble->companies) ? $immeuble->companies : [];
$nonCoproContacts = isset($immeuble->locatairesContact) && is_array($immeuble->locatairesContact) ? $immeuble->locatairesContact : [];
$nonCoproCompanies = isset($immeuble->locatairesCompany) && is_array($immeuble->locatairesCompany) ? $immeuble->locatairesCompany : [];

if (!function_exists('_immCommEscape')) {
    function _immCommEscape($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('_immCommPhone')) {
    function _immCommPhone($item)
    {
        $fields = ['whatsapp', 'tel', 'businessPhone', 'phone', 'telephone', 'telContact', 'phoneNumber', 'mobile'];
        foreach ($fields as $field) {
            if (is_object($item) && isset($item->$field) && trim((string)$item->$field) !== '') {
                return trim((string)$item->$field);
            }
            if (is_array($item) && isset($item[$field]) && trim((string)$item[$field]) !== '') {
                return trim((string)$item[$field]);
            }
        }
        return '';
    }
}

if (!function_exists('_immCommDigits')) {
    function _immCommDigits($value)
    {
        return preg_replace('/\D+/', '', (string)$value);
    }
}

if (!function_exists('_immCommIsValidPhone')) {
    function _immCommIsValidPhone($value)
    {
        $digits = _immCommDigits($value);
        return strlen($digits) >= 8;
    }
}

$phoneRows = [];
$seenPhoneRows = [];

$appendPhoneRow = function ($segment, $type, $id, $name, $email, $phone, $detailUrl) use (&$phoneRows, &$seenPhoneRows) {
    $email = trim((string)$email);
    $phone = trim((string)$phone);
    if ($email === '' && $phone === '') {
        return;
    }

    $key = strtolower($segment . '|' . $type . '|' . $email . '|' . $phone);
    if (isset($seenPhoneRows[$key])) {
        return;
    }
    $seenPhoneRows[$key] = true;

    $phoneRows[] = [
        'segment' => $segment,
        'type' => $type,
        'id' => (int)$id,
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'detailUrl' => $detailUrl,
    ];
};

foreach ($coproContacts as $contact) {
    $name = trim((($contact->prenom ?? '') . ' ' . ($contact->nom ?? '')));
    $email = $contact->email ?? '';
    $phone = _immCommPhone($contact);
    $detailUrl = !empty($contact->idContact) ? URLROOT . '/ContactGroup/contact/' . $contact->idContact : '';
    $appendPhoneRow('Copro', 'Contact', $contact->idContact ?? 0, $name, $email, $phone, $detailUrl);
}

foreach ($coproCompanies as $company) {
    $name = trim((string)($company->name ?? ''));
    $email = $company->email ?? '';
    $phone = _immCommPhone($company);
    $detailUrl = !empty($company->idCompany) ? URLROOT . '/CompanyGroup/company/' . $company->idCompany : '';
    $appendPhoneRow('Copro', 'Société', $company->idCompany ?? 0, $name, $email, $phone, $detailUrl);
}

foreach ($nonCoproContacts as $contact) {
    $name = trim((($contact->prenom ?? '') . ' ' . ($contact->nom ?? '')));
    $email = $contact->email ?? '';
    $phone = _immCommPhone($contact);
    $detailUrl = !empty($contact->idContact) ? URLROOT . '/ContactGroup/contact/' . $contact->idContact : '';
    $appendPhoneRow('Non copro', 'Contact', $contact->idContact ?? 0, $name, $email, $phone, $detailUrl);
}

foreach ($nonCoproCompanies as $company) {
    $name = trim((string)($company->name ?? ''));
    $email = $company->email ?? '';
    $phone = _immCommPhone($company);
    $detailUrl = !empty($company->idCompany) ? URLROOT . '/CompanyGroup/company/' . $company->idCompany : '';
    $appendPhoneRow('Non copro', 'Société', $company->idCompany ?? 0, $name, $email, $phone, $detailUrl);
}

$validPhoneRows = array_values(array_filter($phoneRows, function ($row) {
    return _immCommIsValidPhone($row['phone']);
}));

$coproCount = count($coproContacts) + count($coproCompanies);
$nonCoproCount = count($nonCoproContacts) + count($nonCoproCompanies);
$totalCount = $coproCount + $nonCoproCount;

$whatsAppUrl = URLROOT . '/WhatsAppModule/embed?embedded=1&show_sidebar=1&contextType=immeuble&contextId=' . urlencode((string)$contextId);
?>

<style>
#immeubleCommTabs .nav-link {
    color: #0A1F44 !important;
    font-weight: 600;
    background: #f4f6f8;
    border: 1px solid #dee2e6;
    border-bottom: none;
    border-radius: 8px 8px 0 0;
    margin-right: 4px;
    padding: 8px 16px;
    transition: background .15s, color .15s;
}

#immeubleCommTabs .nav-link:hover {
    background: #e2e6ea;
    color: #0A1F44 !important;
}

#immeubleCommTabs .nav-link.active {
    background: #c00000 !important;
    color: #fff !important;
    border-color: #c00000;
}

#immeubleCommTabs .nav-link i {
    margin-right: 6px;
}

.immeuble-comm-card {
    border: 1px solid #dee2e6;
    border-radius: 14px;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    margin-bottom: 1.5rem;
    overflow: hidden;
}

.immeuble-comm-card .card-header {
    background: linear-gradient(135deg, #0A1F44 0%, #16386d 100%);
    color: #fff;
    font-weight: 700;
    border-bottom: none;
}

.immeuble-comm-stat {
    border: 1px solid #dfe6f1;
    border-radius: 16px;
    background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    box-shadow: 0 8px 18px rgba(10, 31, 68, 0.05);
    padding: 18px;
    height: 100%;
}

.immeuble-comm-stat .value {
    font-size: 1.8rem;
    font-weight: 700;
    color: #0A1F44;
    line-height: 1;
}

.immeuble-comm-stat .label {
    font-size: .9rem;
    color: #5b687b;
    text-transform: uppercase;
    letter-spacing: .5px;
    margin-bottom: 10px;
}

.immeuble-comm-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.immeuble-comm-toolbar .btn {
    border-radius: 999px;
    font-weight: 600;
}

.immeuble-comm-note {
    font-size: .92rem;
    color: #6b7280;
}

.immeuble-comm-empty {
    border: 1px dashed #cfd9e7;
    border-radius: 16px;
    background: #fbfdff;
    padding: 40px 20px;
    text-align: center;
    color: #6b7280;
}

.immeuble-comm-empty i {
    font-size: 2.4rem;
    color: #0A1F44;
    opacity: .25;
    margin-bottom: 12px;
}

.immeuble-wa-wrap {
    position: relative;
    height: 78vh;
    min-height: 620px;
    border: 1px solid #dee2e6;
    border-radius: 0 0 14px 14px;
    overflow: hidden;
    background: #eae6df;
}

.immeuble-wa-wrap iframe {
    width: 100%;
    height: 100%;
    border: none;
    display: block;
}

.immeuble-wa-loader {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 14px;
    background: #eae6df;
    z-index: 5;
    transition: opacity .3s;
}

.immeuble-wa-spinner {
    width: 40px;
    height: 40px;
    border: 4px solid rgba(37, 211, 102, .2);
    border-top-color: #25D366;
    border-radius: 50%;
    animation: immWaSpin .8s linear infinite;
}

@keyframes immWaSpin {
    to {
        transform: rotate(360deg);
    }
}
</style>

<div class="container-fluid px-0">
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="immeuble-comm-stat">
                <div class="label">Destinataires copro</div>
                <div class="value"><?= $coproCount ?></div>
                <div class="mt-3">
                    <button type="button" class="btn btn-primary btn-sm js-immeuble-mail-action"
                        onclick="sendImmeubleMail('copro')">
                        <i class="fas fa-envelope mr-2"></i>Envoyer copro
                    </button>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="immeuble-comm-stat">
                <div class="label">Destinataires non copro</div>
                <div class="value"><?= $nonCoproCount ?></div>
                <div class="mt-3">
                    <button type="button" class="btn btn-warning btn-sm js-immeuble-mail-action"
                        onclick="sendImmeubleMail('non_copro')">
                        <i class="fas fa-envelope mr-2"></i>Envoyer non copro
                    </button>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="immeuble-comm-stat">
                <div class="label">Destinataires totaux</div>
                <div class="value"><?= $totalCount ?></div>
                <div class="mt-3">
                    <button type="button" class="btn btn-success btn-sm js-immeuble-mail-action"
                        onclick="sendImmeubleMail('tous')">
                        <i class="fas fa-envelope mr-2"></i>Envoyer à tous
                    </button>
                </div>
            </div>
        </div>
    </div>

    <ul class="nav nav-tabs border-0 mb-0" id="immeubleCommTabs" role="tablist">
        <li class="nav-item">
            <a class="nav-link active" id="immeuble-tab-email" data-toggle="tab" href="#immeuble-pane-email" role="tab">
                <i class="fas fa-envelope"></i>Email
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="immeuble-tab-phone" data-toggle="tab" href="#immeuble-pane-phone" role="tab">
                <i class="fas fa-phone-alt"></i>Appel téléphonique
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="immeuble-tab-sms" data-toggle="tab" href="#immeuble-pane-sms" role="tab">
                <i class="fas fa-sms"></i>SMS
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="immeuble-tab-whatsapp" data-toggle="tab" href="#immeuble-pane-whatsapp" role="tab">
                <i class="fab fa-whatsapp"></i>WhatsApp
            </a>
        </li>
    </ul>

    <div class="tab-content border border-top-0 bg-white rounded-bottom p-3" id="immeubleCommTabsContent">
        <!-- EMAIL -->
        <div class="tab-pane fade show active" id="immeuble-pane-email" role="tabpanel">
            <div class="immeuble-comm-toolbar" hidden>
                <div>
                    <button class="btn btn-danger rounded-pill" id="newImmeubleEmailBtn" type="button"
                        onclick="openImmeubleMailChooser()">
                        <i class="fas fa-plus-circle"></i> Nouveau email
                    </button>
                </div>
                <div class="immeuble-comm-note">
                    L'envoi ouvre <strong>Ticket/contacts</strong> avec les destinataires de l'immeuble déjà préparés.
                </div>
            </div>

            <div class="card immeuble-comm-card">
                <div class="card-header">
                    Historique des emails liés à l'immeuble
                </div>
                <div class="card-body">
                    <div id="placeListTicketEmailImmeuble">
                        <div class="text-center py-4">
                            <img src="<?= URLROOT ?>/public/images/loader-image.gif" style="width:80px;" alt="">
                            <p class="text-danger font-weight-bold mt-2">Chargement en cours...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- APPELS -->
        <div class="tab-pane fade" id="immeuble-pane-phone" role="tabpanel">
            <div class="card immeuble-comm-card">
                <div class="card-header">Téléphones disponibles sur l'immeuble</div>
                <div class="card-body">
                    <?php if (empty($validPhoneRows)): ?>
                    <div class="immeuble-comm-empty">
                        <i class="fas fa-phone-alt"></i>
                        <div>Aucun numéro de téléphone trouvé pour les contacts / sociétés liés à cet immeuble.</div>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered" id="immeublePhoneDataTable" width="100%">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Segment</th>
                                    <th>Type</th>
                                    <th>Nom</th>
                                    <th>Email</th>
                                    <th>Téléphone</th>
                                    <th>Fiche</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($validPhoneRows as $index => $row): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= _immCommEscape($row['segment']) ?></td>
                                    <td><?= _immCommEscape($row['type']) ?></td>
                                    <td><?= _immCommEscape($row['name']) ?></td>
                                    <td><?= _immCommEscape($row['email']) ?></td>
                                    <td><?= _immCommEscape($row['phone']) ?></td>
                                    <td>
                                        <?php if (!empty($row['detailUrl'])): ?>
                                        <a href="<?= _immCommEscape($row['detailUrl']) ?>" target="_blank"
                                            class="btn btn-sm btn-outline-primary">
                                            Voir
                                        </a>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="tel:<?= _immCommEscape(_immCommDigits($row['phone'])) ?>"
                                            class="btn btn-sm btn-success">
                                            <i class="fas fa-phone"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- SMS -->
        <div class="tab-pane fade" id="immeuble-pane-sms" role="tabpanel">
            <div class="card immeuble-comm-card">
                <div class="card-header">Envoi SMS à partir des numéros disponibles</div>
                <div class="card-body">
                    <?php if (empty($validPhoneRows)): ?>
                    <div class="immeuble-comm-empty">
                        <i class="fas fa-sms"></i>
                        <div>Aucun numéro exploitable pour un envoi SMS sur cet immeuble.</div>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered" id="immeubleSmsDataTable" width="100%">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Segment</th>
                                    <th>Type</th>
                                    <th>Nom</th>
                                    <th>Téléphone</th>
                                    <th>SMS</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($validPhoneRows as $index => $row): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= _immCommEscape($row['segment']) ?></td>
                                    <td><?= _immCommEscape($row['type']) ?></td>
                                    <td><?= _immCommEscape($row['name']) ?></td>
                                    <td><?= _immCommEscape($row['phone']) ?></td>
                                    <td>
                                        <a href="sms:<?= _immCommEscape(_immCommDigits($row['phone'])) ?>"
                                            class="btn btn-sm btn-primary">
                                            <i class="fas fa-sms mr-1"></i>Ouvrir
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- WHATSAPP -->
        <div class="tab-pane fade" id="immeuble-pane-whatsapp" role="tabpanel">
            <div class="card immeuble-comm-card">
                <div class="card-header">WhatsApp lié à l'immeuble</div>
                <div class="card-body p-0">
                    <div class="immeuble-wa-wrap">
                        <div class="immeuble-wa-loader" id="immeubleWaLoader">
                            <div class="immeuble-wa-spinner"></div>
                            <div class="text-center">
                                <strong style="color:#075E54;display:block;margin-bottom:4px;">
                                    <i class="fab fa-whatsapp" style="color:#25D366;margin-right:6px;"></i>Chargement
                                    WhatsApp
                                </strong>
                                <span style="font-size:.8rem;color:#888;">
                                    Conversations filtrées sur l'immeuble
                                </span>
                            </div>
                        </div>
                        <iframe id="immeubleWaFrame" src="<?= _immCommEscape($whatsAppUrl) ?>"
                            title="WhatsApp Immeuble"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="immeubleMailModeModal" tabindex="-1" data-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Choisir les destinataires</h5>
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
                    style="font-size:28px; color:red; border: none !important; padding: 0px;"></button>
            </div>
            <div class="modal-body text-center">
                <p class="mb-4">Sélectionnez le ciblage de votre envoi pour cet immeuble.</p>
                <div class="d-flex justify-content-center flex-wrap">
                    <button type="button" class="btn btn-primary m-2" onclick="sendImmeubleMail('copro')">
                        Copro (<?= $coproCount ?>)
                    </button>
                    <button type="button" class="btn btn-warning m-2" onclick="sendImmeubleMail('non_copro')">
                        Non copro (<?= $nonCoproCount ?>)
                    </button>
                    <button type="button" class="btn btn-success m-2" onclick="sendImmeubleMail('tous')">
                        Tous (<?= $totalCount ?>)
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

<script>
(function($) {
    const immeubleContextId = <?= (int)$contextId ?>;
    const immeubleContextType = 'immeuble';

    function initSimpleCommunicationTable(selector) {
        if (!$.fn.DataTable) return;
        if (!$(selector).length) return;
        if ($.fn.DataTable.isDataTable(selector)) return;

        $(selector).DataTable({
            oLanguage: {
                sZeroRecords: "Aucune donnée !",
                sSearch: "Recherche :",
                sLengthMenu: "Nombre d'éléments _MENU_",
                sInfo: "Affichage de _START_ à _END_ sur _TOTAL_ entrées",
                sInfoEmpty: "0 à 0 sur 0 entrée",
                sInfoFiltered: "(filtré de _MAX_ total)"
            },
            language: {
                paginate: {
                    previous: "<<",
                    next: ">>"
                }
            }
        });
    }

    function loadListTicketImmeuble() {
        $.ajax({
            url: '<?= URLROOT ?>/public/json/campagne_cabinet_bruno/CampagneCb.php?action=getImmeubleEmailsHtml',
            method: 'GET',
            data: {
                idImmeuble: immeubleContextId
            },
            success: function(response) {
                let html = '';
                try {
                    html = JSON.parse(response);
                } catch (e) {
                    html = response;
                }

                $('#placeListTicketEmailImmeuble').html(html);

                if ($.fn.DataTable && $('#liste-emails-immeuble').length > 0) {
                    $('#liste-emails-immeuble').DataTable({
                        oLanguage: {
                            sZeroRecords: "Aucune donnée !",
                            sSearch: "Recherche :",
                            sLengthMenu: "Nombre d'éléments _MENU_",
                            sInfo: "Affichage de _START_ à _END_ sur _TOTAL_ entrées",
                            sInfoEmpty: "0 à 0 sur 0 entrée",
                            sInfoFiltered: "(filtré de _MAX_ total)"
                        },
                        language: {
                            paginate: {
                                previous: "<<",
                                next: ">>"
                            }
                        }
                    });
                }
            },
            error: function(xhr) {
                console.error(xhr.responseText);
                $('#placeListTicketEmailImmeuble').html(
                    '<div class="alert alert-danger">Erreur lors du chargement des emails liés à l’immeuble.</div>'
                );
            }
        });
    }

    window.openImmeubleMailChooser = function() {
        $('#immeubleMailModeModal').modal('show');
    };

    window.sendImmeubleMail = function(mode) {
        if (!immeubleContextId) {
            alert("Immeuble introuvable.");
            return;
        }

        const $buttons = $('#immeubleMailModeModal button, #newImmeubleEmailBtn, .js-immeuble-mail-action');
        $buttons.prop('disabled', true);

        $.ajax({
            url: '<?= URLROOT ?>/public/json/campagne_cabinet_bruno/CampagneCb.php?action=getImmeubleMailRecipients',
            method: 'POST',
            dataType: 'json',
            data: {
                immeubleIds: [immeubleContextId],
                mode: mode
            },
            success: function(response) {
                let emails = Array.isArray(response) ? response : [];

                emails = emails.map(function(v) {
                    return (v || '').toString().trim();
                }).filter(function(v) {
                    return v !== '';
                });

                if (!emails.length) {
                    alert("Aucune adresse email trouvée pour ce ciblage.");
                    return;
                }

                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '<?= URLROOT . "/Ticket/contacts" ?>';

                emails.forEach(function(email) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'emailChecked[]';
                    input.value = '0#' + email;
                    form.appendChild(input);
                });

                const inputSeparate = document.createElement('input');
                inputSeparate.type = 'hidden';
                inputSeparate.name = 'ifSeparateSend';
                inputSeparate.value = '1';
                form.appendChild(inputSeparate);

                const inputContextType = document.createElement('input');
                inputContextType.type = 'hidden';
                inputContextType.name = 'contextType';
                inputContextType.value = 'immeuble';
                form.appendChild(inputContextType);

                const inputContextId = document.createElement('input');
                inputContextId.type = 'hidden';
                inputContextId.name = 'contextId';
                inputContextId.value = immeubleContextId;
                form.appendChild(inputContextId);

                const inputContextAdresse = document.createElement('input');
                inputContextAdresse.type = 'hidden';
                inputContextAdresse.name = 'contextIdadresse';
                inputContextAdresse.value = emails.join(',');
                form.appendChild(inputContextAdresse);

                document.body.appendChild(form);
                form.submit();
            },
            error: function(xhr) {
                console.error(xhr.responseText);
                alert("Une erreur est survenue lors de la récupération des destinataires.");
            },
            complete: function() {
                $buttons.prop('disabled', false);
                $('#immeubleMailModeModal').modal('hide');
            }
        });
    };

    $(document).ready(function() {
        loadListTicketImmeuble();

        initSimpleCommunicationTable('#immeublePhoneDataTable');
        initSimpleCommunicationTable('#immeubleSmsDataTable');

        $('#immeubleCommTabs a[data-toggle="tab"]').on('shown.bs.tab', function() {
            initSimpleCommunicationTable('#immeublePhoneDataTable');
            initSimpleCommunicationTable('#immeubleSmsDataTable');
        });

        const waFrame = document.getElementById('immeubleWaFrame');
        if (waFrame) {
            waFrame.addEventListener('load', function() {
                const loader = document.getElementById('immeubleWaLoader');
                if (loader) {
                    loader.style.opacity = '0';
                    setTimeout(function() {
                        loader.style.display = 'none';
                    }, 250);
                }
            });
        }
    });
})(jQuery);
</script>