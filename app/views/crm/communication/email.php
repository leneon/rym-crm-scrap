<?php
// Variables pour les conditions d'affichage
$_SESSION['BAK_URL_LISTE'] = $_SERVER['REQUEST_URI'];
$roleUser = isset($_SESSION["connectedUser"]->idRole) ? $_SESSION["connectedUser"]->idRole : "";
$idUser = isset($_SESSION["connectedUser"]->idUtilisateur) ? $_SESSION["connectedUser"]->idUtilisateur : "";
// Utiliser les variables de contexte
$contextType = $documentContext ?? 'company';
$contextId = $documentContextId ?? 0;

$companyEmail = $contextType == "company" && isset($data['company']->email) ? $data['company']->email : ($contextType == "contact" && $contact ? $contact->email : "");

// URL pour la redirection du nouvel email
$newEmailUrl = URLROOT . "/Ticket/contacts/"; // Modifiez ce chemin
?>

<div class="section-title">
    <h2><span><i class="fas fa-fw fa-envelope" style="color: #c00000"></i></span> GESTION DE LA COMMUNICATION EMAILS</h2>
</div>

<!-- Navigation par onglets -->
<div class="container-fluid p-0">

    <!-- Contenu des onglets -->
    <div class="tab-content" id="communicationTabsContent">
        <!-- Onglet Email -->
        <div class="tab-pane fade show active" id="email" role="tabpanel" aria-labelledby="email-tab">
            <button type="button"
                class="btn btn-danger rounded-pill my-3"
                id="newEmailBtn"
                data-url="<?= $newEmailUrl ?>"
                data-context-type="<?= htmlspecialchars($contextType, ENT_QUOTES) ?>"
                data-context-id="<?= (int) $contextId ?>"
                data-email="<?= htmlspecialchars($companyEmail, ENT_QUOTES) ?>">
                <i class="fas fa-plus-circle"></i> Nouveau email
            </button>

            <!-- Table des emails -->
            <div class="card shadow mb-4" id="emailTableCard">
                <div class="card-body">
                    <div id="placeListTicketEmail">
                        <div style="text-align: center;">
                            <img src="<?= URLROOT ?>/public/images/loader-image.gif" alt class="rounded-circle"
                                style="width: 100px;" />
                            <br><br>
                            <p style="color: red; font-weight: bold;">
                                Chargement du tableau en cours...
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php
include_once dirname(__FILE__) . '/../blocs/boitesModal.php';
?>

<script>
    $(document).ready(function() {
        const companyEmail = "<?= $companyEmail ?>";
        const contextId = "<?= $contextId ?>";
        const contextType = "<?= $contextType ?>";

        // Désactiver bouton email si pas d'email
        if (!companyEmail || companyEmail.trim() === '') {
            $('#newEmailBtn').addClass('disabled').attr('title', 'La société n\'a pas d\'adresse email');
        }

        // Gestion du clic sur le bouton "Nouveau email"
        $('#newEmailBtn').on('click', function() {
            const button = $(this);

            if (button.hasClass('disabled')) {
                return false;
            }

            const newEmailUrl = button.data('url');
            const contextType = button.data('context-type') || '';
            const contextId = button.data('context-id') || '';
            const email = button.data('email') || '';

            const form = $('<form>', {
                method: 'POST',
                action: newEmailUrl,
                style: 'display:none;'
            });

            form.append($('<input>', { type: 'hidden', name: 'ifSeparateSend', value: '1' }));
            form.append($('<input>', { type: 'hidden', name: 'contextType', value: contextType }));
            form.append($('<input>', { type: 'hidden', name: 'contextId', value: contextId }));
            form.append($('<input>', { type: 'hidden', name: 'contextIdadresse', value: email }));

            if (email) {
                form.append($('<input>', {
                    type: 'hidden',
                    name: 'emailChecked[]',
                    value: '0#' + email
                }));
            }

            $('body').append(form);
            form.trigger('submit');
        });

        // Fonction générique pour charger le tableau
        function loadTable(type) {
            let url = '';
            let target = '';
            url = '<?= URLROOT . "/public/json/crm/ticket.php?action=listTicketByContext" ?>';
            target = '#placeListTicketEmail';

            $.ajax({
                url: url,
                method: 'GET',
                data: {
                    contextId: contextId,
                    contextType: contextType,
                    contactEmail: companyEmail,
                    type: type
                },
                success: function(response) {
                    const obj = JSON.parse(response);
                    if (type === 'email') {
                        $(target).html(obj); // Email tableau HTML complet
                        $('#liste-emails-OP').DataTable({
                            "oLanguage": {
                                "sZeroRecords": "Aucune donnée !"
                            },
                            "language": {
                                "paginate": {
                                    "previous": "<<",
                                    "next": ">>"
                                }
                            }
                        });
                    } else {
                        // Pour SMS, WhatsApp et téléphone : remplissage tbody
                        let html = '';
                        obj.forEach((row, index) => {
                            html += '<tr>';
                            html += `<td>${index+1}</td>`;
                            html += `<td>${row.ticketNumber || row.phoneNumber || ''}</td>`;
                            html += `<td>${row.contact || ''}</td>`;
                            html += `<td>${row.phone || ''}</td>`;
                            html += `<td>${row.message || ''}</td>`;
                            html += `<td>${row.date || ''}</td>`;
                            html += `<td>${row.status || ''}</td>`;
                            html += '</tr>';
                        });
                        $(target).html(html);

                        // Initialiser DataTable si ce n'est pas déjà fait
                        if (!$.fn.DataTable.isDataTable(target.replace(' tbody', ''))) {
                            $(target.replace(' tbody', '')).DataTable({
                                "oLanguage": {
                                    "sZeroRecords": "Aucune donnée !"
                                },
                                "language": {
                                    "paginate": {
                                        "previous": "<<",
                                        "next": ">>"
                                    }
                                }
                            });
                        }
                    }
                },
                error: function(err) {
                    console.error("Erreur de chargement", err);
                }
            });
        }

        // Charger l'email par défaut
        loadTable('email');
    });
</script>