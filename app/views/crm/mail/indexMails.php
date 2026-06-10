<?php


?>
<div class="tab-pane fade show active" id="email" role="tabpanel" aria-labelledby="email-tab">
    <div id="emailFormContainer" style="display: none;"></div>

    <div class="card shadow mb-4" id="emailTableCard">
        <div class="card-body">
            <div class="mb-9 d-flex justify-content-start align-items-center">
                <h2>GESTION DES MAILS CRM </h2>
            </div>
            <div class="mb-3 d-flex justify-content-end align-items-center">
                <button id="newEmailBtn" class="btn btn-sm btn-outline-danger">
                    <i class="fas fa-plus-circle"></i> Nouveau email
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered" id="datatable160" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Numéro ticket</th>
                            <th>Intitulé</th>
                            <th>Expéditeur</th>
                            <th>Destinataire</th>
                            <th>Type</th>
                            <th>Statut</th>
                            <th>Date email</th>
                            <th>Date MAJ</th>
                            <th>Date fin</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $ij = 1;
                        foreach ($data["allTickets"] as $email): ?>
                            <tr data-id="<?= $email->idTicketEmailSvg ?? $email->idTicket ?? '' ?>"
                                style="cursor: pointer;">
                                <td><?= $ij++ ?></td>
                                <td><?= $email->numero ?? $email->numero ?? 'N/A' ?></td>
                                <td><?= substr($email->objetEmail ?? '', 0, 80) . (strlen($email->objetEmail ?? '') > 80 ? '...' : '') ?>
                                </td>
                                <td><?= $email->expediteur ?? 'N/A' ?></td>
                                <td><?= substr($email->destinataire ?? '', 0, 30) . (strlen($email->destinataire ?? '') > 30 ? '...' : '') ?>
                                </td>
                                <td>
                                    <span
                                        class="badge <?= ($email->entrantSortant ?? 1) == 1 ? 'bg-info' : 'bg-primary' ?> text-white">
                                        <i
                                            class="fas fa-arrow-<?= ($email->entrantSortant ?? 1) == 1 ? 'down' : 'up' ?>"></i>
                                        <?= ($email->entrantSortant ?? 1) == 1 ? 'Reçu' : 'Envoyé' ?>
                                    </span>
                                </td>
                                <td>
                                    <span
                                        class="badge <?= ($email->statut ?? 0) == 0 ? 'bg-danger' : (($email->statut ?? 0) == 1 ? 'bg-warning text-dark' : 'bg-success') ?>">
                                        <?= ($email->statut ?? 0) == 0 ? 'Non traité' : (($email->statut ?? 0) == 1 ? 'Traité' : 'Clôturé') ?>
                                    </span>
                                </td>
                                <td><?= isset($email->dateEmail) ? date('d-m-Y H:i', strtotime($email->dateEmail)) : 'N/A' ?>
                                </td>
                                <td><?= isset($email->dateMAJ) ? date('d-m-Y', strtotime($email->dateMAJ)) : 'N/A' ?></td>
                                <td
                                    class="<?= isset($email->DateFin) && strtotime($email->DateFin) < time() ? 'text-danger fw-bold' : '' ?>">
                                    <?= isset($email->DateFin) && strtotime($email->DateFin) < time() ? '<i class="bi bi-bell-fill"></i> ' : '' ?>
                                    <?= isset($email->DateFin) ? date('d-m-Y', strtotime($email->DateFin)) : 'N/A' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal de chargement -->
<div class="modal fade" id="loadingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-body text-center">
                <div class="spinner-border text-danger"></div>
                <h5 id="msgLoading" class="mt-2">Chargement...</h5>
            </div>
        </div>
    </div>
</div>

<!-- Modal d'erreur -->
<div class="modal fade" id="errorModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-body text-center">
                <h5 id="msgError" class="text-danger">Une erreur est survenue!</h5>
                <button class="btn btn-danger mt-2" data-bs-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal de succès -->
<div class="modal fade" id="successOperation" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-body text-center">
                <h3 id="msgSuccess" class="text-success">Email envoyé avec succès!</h3>
                <button id="buttonConfirmContact" class="btn btn-success" data-bs-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>

<!-- Template pour le formulaire d'email -->
<script type="text/template" id="emailFormTemplate">
    <div class="card shadow mb-4 mt-3">
        <div class="card-body">
            <div class="card-header py-3 text-center d-flex justify-content-between align-items-center">
            <input type="hidden" id="existingTicketId" name="existingTicketId" value="">
                <h3 class="m-0 mt-2 font-weight-bold text-primary">
                    <font style="vertical-align: inherit; color: #0A1F44  !important;">Nouveau email</font>
                </h3> 
                <button type="button" class="btn btn-sm btn-secondary" id="closeEmailForm">
                    <i class="fas fa-times"></i> Fermer
                </button>
            </div>
            <hr>

            <input type="text" style="width: 10%; border-radius: none; background: #E1E0DE; margin: 0px;" value="A:" readonly>
            <input type="text" onclick="selectContacts()" id="toAdress" readonly style="width: 78.7%; border-radius: none; margin: 0px; border: 1px solid black;" value="">
            <button onclick="selectContacts()" style="width: 10%; margin: 0px; background-color: green; color: white; margin-bottom: 3px;"> 
                <i class='fa fa-plus'></i> ajouter 
            </button>
            <br>
            <input type="text" style="width: 10%; border-radius: none; background: #E1E0DE; margin: 0px;" value="CC:" readonly>
            <input type="text" onclick="selectContactsCopie()" id="ccAdress" readonly style="width: 78.7%; border-radius: none; margin: 0px; border: 1px solid black;" value="">
            <button onclick="selectContactsCopie()" style="width: 10%; margin: 0px; background-color: green; color: white; margin-bottom: 3px;"> 
                <i class='fa fa-plus'></i> ajouter 
            </button>
            <br>
            <input type="text" style="width: 10%; border-radius: none; background: #E1E0DE; margin: 0px;" value="Objet: " readonly>
            <input type="text" placeholder="Saisir..." id="mailObject" style="width: 89%; border-radius: none; margin: 0px; border: 1px solid black;" value="">
            <br><br>

            <!-- <div class="col-xs-2 col-md-12" style="text-align: center;">
                <u><strong>Pièce jointe</strong></u>
                <section class="project-tab col-lg-4 col-md-4 col-sm-6 col-xs-12" style="margin: auto;">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between border-bottom" id="pieceJointeTabs">
                            <button class="btn btn-link text-primary active" id="pc-files-tab" onclick="switchTab('pc-files')">
                                Fichiers sur ce PC
                            </button>
                            <button class="btn btn-link text-primary" id="company-docs-tab" onclick="switchTab('company-docs')">
                                Documents de la société
                            </button>
                        </div>
                        <div class="border border-top-0 p-2">
                            <div id="pc-files-content" class="tab-content-custom">
                                <div class="d-flex gap-2 mb-3">
                                    <button onclick="selectFileImageMail()" class="btn btn-primary" style="background: #0A1F44 ;" type="button">
                                        <i class="fas fa-image"></i> Image
                                    </button>
                                    <button onclick="selectFileVideoMail()" class="btn btn-primary" style="background: #0A1F44 ;" type="button">
                                        <i class="fas fa-video"></i> Vidéo
                                    </button>
                                    <button onclick="selectFileDocMail()" class="btn btn-primary" style="background: #0A1F44 ;" type="button">
                                        <i class="fas fa-file"></i> Document
                                    </button>
                                </div>
                            </div>
                            <div id="company-docs-content" class="tab-content-custom" style="display: none;">
                                <button onclick="selectFileOp()" class="btn btn-primary" style="background: #0A1F44 ;" type="button">
                                    <i class="fas fa-folder-open"></i> Sélectionner
                                </button>
                            </div>
                        </div>
                    </div>
                </section>
                <hr>
                <div style="width: 100%; text-align: left;">
                    <ol id="attachmentsMail"></ol>
                </div>
            </div> -->

            <span>Message:</span>
            <textarea required placeholder="Ecrivez ici..." class="form-control" id="emailContaint" name="mailContaint">
                <p><b>Cordialement,</b></p>
                <br>
                
                <?= SIGNATURE_RELATIONCLIENT_PROXINISTRE ?>
            </textarea>

            <br>
            <div style="text-align: right;">
                <button type="button" onclick="previewEmail()" class="btn btn-primary" style="background: #2c3e50; color: white; border-radius: 0px !important; width: 200px; margin-right: 10px;">
                    <i class='fas fa-eye'></i> Prévisualiser
                </button>
                <button type="button" onclick="sendNewMail()" class="btn btn-success" style="background: green; color: white; border-radius: 0px !important; width: 200px;">
                    <i class='fas fa-fw fa-envelope'></i> Envoyer
                </button>
            </div>
        </div>
    </div>
</script>

<!-- Modal de prévisualisation d'email -->
<div class="modal fade" id="previewEmailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Prévisualisation de l'email</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Le contenu sera inséré dynamiquement -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                <button type="button" class="btn btn-success" onclick="sendNewMail()">Envoyer</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour la sélection des contacts et sociétés -->
<div class="modal fade" id="contactSocieteModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Sélection des destinataires</h5>
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
                    style="font-size:28px; color:red; border: none !important; padding: 0px;"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center bg-primary text-white border-bottom pb-2"
                        id="contactsHeader">
                        <h5 class="mb-0">Contacts</h5>
                        <!-- <button class="btn btn-sm btn-primary" onclick="modalNewContact()">
                            <i class="fas fa-plus"></i> Nouveau contact
                        </button> -->
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div id="contactsContainer" style="display: none;">
                        <div class="table-responsive mt-3">
                            <table class="table table-bordered" id="dataTable12" width="100%" cellspacing="0">
                                <thead>
                                    <tr>
                                        <th></th>
                                        <th>Nom</th>
                                        <th>Prénom</th>
                                        <th>Fonction</th>
                                        <th>Email</th>
                                    </tr>
                                </thead>
                                <tbody id="contactsList">
                                    <!-- Les contacts seront chargés dynamiquement -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center bg-primary text-white border-bottom pb-2"
                        id="societesHeader">
                        <h5 class="mb-0">Sociétés</h5>
                        <!-- <button class="btn btn-sm btn-primary" onclick="modalNewCompany()">
                            <i class="fas fa-plus"></i> Nouvelle société
                        </button> -->
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div id="societesContainer" style="display: none;">
                        <div class="table-responsive mt-3">
                            <table class="table table-bordered" id="dataTable13" width="100%" cellspacing="0">
                                <thead>
                                    <tr>
                                        <th></th>
                                        <th>Nom</th>
                                        <th>Ville</th>
                                        <th>Téléphone</th>
                                        <th>Email</th>
                                    </tr>
                                </thead>
                                <tbody id="societesList">
                                    <!-- Les sociétés seront chargées dynamiquement -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-dismiss="modal">Fermer</button>
                <button type="button" class="btn btn-primary" onclick="validerSelection()">Valider</button>
            </div>
        </div>
    </div>
</div>


<script>
    $(document).ready(function() {
        // Initialiser le tableau de données
        $('#datatable160').DataTable({
            order: [
                [0, "asc"]
            ],
            lengthMenu: [
                [10, 25, 50, 100, -1],
                [10, 25, 50, 100, "Tous"]
            ],
            language: {
                emptyTable: "Aucun email trouvé",
                info: "Affichage de _START_ à _END_ sur _TOTAL_ emails",
                search: "Rechercher:",
                paginate: {
                    first: "Premier",
                    last: "Dernier",
                    next: "Suivant",
                    previous: "Précédent"
                },
                lengthMenu: "Afficher _MENU_ emails par page"
            }
        });



        $('#contactSocieteModal').on('shown.bs.modal', function() {
            console.log("Modal affiché avec succès");

            // Forcer la visibilité des conteneurs
            setTimeout(function() {
                if ($('#contactsList').children().length > 0 && !$('#contactsContainer').is(
                        ':visible')) {
                    $('#contactsContainer').show();
                    $('#contactsHeader i').removeClass('fa-chevron-down').addClass('fa-chevron-up');
                    console.log("Section contacts forcée à s'afficher");
                }

                if ($('#societesList').children().length > 0 && !$('#societesContainer').is(
                        ':visible')) {
                    $('#societesContainer').show();
                    $('#societesHeader i').removeClass('fa-chevron-down').addClass('fa-chevron-up');
                    console.log("Section sociétés forcée à s'afficher");
                }
            }, 200);
        });

        // Déclaration des variables globales nécessaires
        let isEmailFormVisible = false;
        window.currentModalType = 0; // 1 pour To, 2 pour CC
        window.selectedContactsA = []; // Contacts pour destinataires principaux
        window.selectedSocietesA = []; // Sociétés pour destinataires principaux
        window.selectedContactsCC = []; // Contacts en copie
        window.selectedSocietesCC = []; // Sociétés en copie


        // Initialiser les données de contacts et de sociétés à partir des variables PHP
        window.contactsData = <?= json_encode($data["allContacts"] ?? []) ?>;
        window.societesData = <?= json_encode($data["allCompanies"] ?? []) ?>;





        // Conserver les données complètes pour une utilisation future si nécessaire
        window.allContactsData = window.contactsData;
        window.allSocietesData = window.societesData;


        // Afficher les contacts et sociétés dans la console
        // console.log("Contacts chargés:", window.contactsData);
        // console.log("Sociétés chargées:", window.societesData);

        // Ne pas filtrer les contacts, mais les marquer s'ils n'ont pas d'email
        if (window.contactsData && window.contactsData.length > 0) {
            // Compter combien ont un email valide
            const contactsWithEmail = window.contactsData.filter(contact => contact.email && contact.email
                .trim() !== '').length;
            console.log(`Sur ${window.contactsData.length} contacts, ${contactsWithEmail} ont un email valide`);
        }

        if (window.societesData && window.societesData.length > 0) {
            // Compter combien ont un email valide
            const societesWithEmail = window.societesData.filter(societe => societe.email && societe.email
                .trim() !== '').length;
            console.log(`Sur ${window.societesData.length} sociétés, ${societesWithEmail} ont un email valide`);
        }

        // Gestionnaire de clic sur une ligne du tableau
        $('#datatable160 tbody').on('click', 'tr', function() {
            const emailId = $(this).data('id');
            if (!emailId) return;

            // Afficher le modal de chargement
            $('#loadingModal').modal('show');

            // Appel AJAX pour récupérer les détails de l'email
            $.ajax({
                url: '<?= URLROOT ?>/public/json/crm/email.php',
                type: 'GET',
                data: {
                    action: 'getEmailDetails',
                    emailId: emailId
                },
                dataType: 'json',
                success: function(response) {
                    setTimeout(() => {
                        $('#loadingModal').modal('hide');
                    }, 500)

                    if (response.status === 'success' && response.email) {
                        showEmailDetails(response.email);
                    } else {
                        showError(response.message ||
                            'Impossible de récupérer les détails de l\'email');
                    }
                },
                error: function(xhr, status, error) {
                    setTimeout(() => {
                        $('#loadingModal').modal('hide');
                    }, 500)
                    showError('Erreur serveur: ' + error);
                }
            });
        });



        // Gestionnaire de clic sur le bouton "Nouveau email"
        $('#newEmailBtn').on('click', function() {
            // Charger le template du formulaire d'email
            $('#emailFormContainer').html($('#emailFormTemplate').html());

            // Rendre les champs email modifiables directement
            $('#toAdress, #ccAdress').removeAttr('readonly');
            $('#toAdress, #ccAdress').css('background-color', '#fff');

            // Mettre à jour le titre pour indiquer qu'il s'agit d'un nouvel email
            $('#emailFormContainer .card-header h3 font').text('Nouveau email');

            // Mettre à jour l'état de visibilité des éléments UI
            isEmailFormVisible = true;
            $('#emailFormContainer').show();
            $('#newEmailBtn, #emailTableCard').hide();

            // Initialiser l'éditeur TinyMCE pour le contenu de l'email
            initializeTinyMCE();

            // Configurer le gestionnaire d'événement pour le bouton de fermeture
            $('#closeEmailForm').on('click', function() {
                if (isEmailFormModified() && !confirm(
                        'Voulez-vous vraiment fermer ce formulaire ? Les données saisies seront perdues.'
                    )) {
                    return;
                }
                destroyTinyMCE();
                isEmailFormVisible = false;
                $('#emailFormContainer').hide().empty();
                $('#newEmailBtn, #emailTableCard').show();
            });
        });

        // Ajout des gestionnaires d'événements pour les sections dépliables (contacts et sociétés)
        $('#contactsHeader').off('click').on('click', function() {
            $('#contactsContainer').slideToggle();
            $(this).find('i').toggleClass('fa-chevron-down fa-chevron-up');

            if ($('#contactsContainer').is(':visible') && $('#contactsList').children().length === 0) {
                window.chargerContacts();
            }
        });

        $('#societesHeader').off('click').on('click', function() {
            $('#societesContainer').slideToggle();
            $(this).find('i').toggleClass('fa-chevron-down fa-chevron-up');

            if ($('#societesContainer').is(':visible') && $('#societesList').children().length === 0) {
                window.chargerSocietes();
            }
        });
    });

    // Fonction pour afficher les détails d'un email
    function showEmailDetails(email) {
        // Préparer le type d'email (reçu/envoyé)
        const emailType = (email.entrantSortant == 1) ? 'reçu' : 'envoyé';
        const emailDate = new Date(email.dateEmail).toLocaleString('fr-FR');

        // Créer le HTML
        const emailHTML = `
            <div class="card shadow mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="m-0 font-weight-bold text-primary">Détails de l'email</h5>
                    <button type="button" class="btn btn-sm btn-secondary" id="closeEmailBtn">
                        <i class="fas fa-times"></i> Fermer
                    </button>
                </div>
                <div class="card-body">
                    <div class="card bg-light mb-3">
                        <div class="card-header d-flex justify-content-between">
                            <span><strong>Message ${emailType}</strong> ${email.numeroTicket ? `- Ticket: ${email.numeroTicket}` : ''}</span>
                            <span>${emailDate}</span>
                        </div>
                        <div class="card-body">
                            <p><strong>De:</strong> ${email.expediteur || 'Non spécifié'}</p>
                            <p><strong>À:</strong> ${email.destinataire || 'Non spécifié'}</p>
                            ${email.destinatairecc ? `<p><strong>CC:</strong> ${email.destinatairecc}</p>` : ''}
                            <p><strong>Objet:</strong> ${email.objetEmail || 'Sans objet'}</p>
                            <hr>
                            <div>${email.corpsEmail || 'Aucun contenu disponible'}</div>
                        </div>
                    </div>
                    <div class="text-center mt-3">
                        <button type="button" class="btn btn-primary" onclick="replyToEmail(${email.idTicket || email.idTicketEmailSvg})" style="background: #0A1F44 ; color: white; border-radius: 0px !important; width: 200px;">
                            <i class="fas fa-reply"></i> Répondre
                        </button>
                    </div>
                </div>
            </div>`;

        // Afficher le contenu et masquer le tableau
        $('#emailFormContainer').html(emailHTML).show();
        $('#emailTableCard').hide();

        // Gérer le bouton de fermeture
        $('#closeEmailBtn').on('click', function() {
            $('#emailFormContainer').hide().empty();
            $('#emailTableCard').show();
        });
    }

    // Fonction pour vérifier si le formulaire a été modifié
    function isEmailFormModified() {
        return $('#toAdress, #ccAdress, #mailObject').val().trim() !== '' ||
            $('#attachmentsMail li').length > 0 ||
            (typeof tinymce !== 'undefined' && tinymce.get('emailContaint') &&
                tinymce.get('emailContaint').getContent().length > 1000);
    }

    // Fonction pour détruire TinyMCE
    function destroyTinyMCE() {
        if (typeof tinymce !== 'undefined' && tinymce.get('emailContaint')) {
            tinymce.remove('#emailContaint');
        }
    }

    // Fonction pour afficher les erreurs
    function showError(message) {
        $('#msgError').text(message);
        $('#errorModal').modal('show');
    }

    // Fonction pour initialiser TinyMCE
    function initializeTinyMCE() {
        if (typeof tinymce !== 'undefined') {
            tinymce.remove('#emailContaint');
            tinymce.init({
                selector: '#emailContaint',
                language: 'fr_FR',
                menubar: 'format',
                height: "400",
                branding: false,
                browser_spellcheck: true,
                contextmenu: false,
                relative_urls: false,
                remove_script_host: false,
                plugins: 'lists advlist',
                toolbar: 'undo redo || bold italic underline strikethrough || fontselect || forecolor backcolor || alignleft aligncenter alignright alignjustify || bullist numlist || outdent indent'
            });
        }
    }
    // Fonction pour répondre à un email
    window.replyToEmail = function(emailId) {
        // Appel AJAX pour récupérer les détails complets de l'email
        $.ajax({
            url: '<?= URLROOT ?>/public/json/crm/email.php',
            type: 'GET',
            data: {
                action: 'getEmailDetails',
                emailId: emailId
            },
            dataType: 'json',
            beforeSend: function() {
                // Afficher le modal de chargement
                $('#loadingModal').modal('show');
            },
            success: function(response) {
                setTimeout(() => {
                    $('#loadingModal').modal('hide');
                }, 500)

                if (response.status === 'success' && response.email) {
                    prepareReplyForm(response.email);
                } else {
                    showError('Erreur: ' + (response.message ||
                        'Impossible de récupérer les détails de l\'email'));
                }
            },
            error: function(xhr, status, error) {
                setTimeout(() => {
                    $('#loadingModal').modal('hide');
                }, 500)
                showError('Erreur serveur: ' + error);
            },
            complete: function() {
                setTimeout(() => {
                    $('#loadingModal').modal('hide');
                }, 500)
            }
        });
    };

    // Fonction pour préparer le formulaire de réponse
    function prepareReplyForm(email) {
        // Charger le template du formulaire d'email
        $('#emailFormContainer').html($('#emailFormTemplate').html());

        // Mettre à jour le titre pour indiquer qu'il s'agit d'une réponse
        $('#emailFormContainer .card-header h3 font').text('Réponse à l\'email');

        // Déterminer le type d'email (reçu/envoyé)
        const isReceived = email.entrantSortant == 1;

        // Remplir les champs du formulaire
        if (isReceived) {
            // Pour un email reçu, l'expéditeur devient le destinataire
            $('#toAdress').val(email.expediteur || '');
        } else {
            // Pour un email envoyé, conserver le destinataire
            $('#toAdress').val(email.destinataire || '');
        }

        // Conserver le CC s'il existe
        if (email.destinatairecc) {
            $('#ccAdress').val(email.destinatairecc);
        }

        // Préfixer l'objet avec "Re:" s'il n'est pas déjà préfixé
        const subject = email.objetEmail || '';
        $('#mailObject').val(subject.startsWith('Re:') ? subject : 'Re: ' + subject);

        // Ajouter l'identifiant du ticket s'il existe
        if (email.idTicket || email.numeroTicket) {
            $('#existingTicketId').val(email.idTicket || email.numeroTicket);
        }

        // Mettre à jour l'état de visibilité des éléments UI
        isEmailFormVisible = true;
        $('#emailFormContainer').show();
        $('#newEmailBtn, #emailTableCard').hide();

        // Initialiser l'éditeur TinyMCE
        initializeTinyMCE();

        // Formater la date de l'email original
        const originalDate = new Date(email.dateEmail).toLocaleString('fr-FR');

        // Ajouter la citation de l'email original après un délai pour s'assurer que TinyMCE est initialisé
        setTimeout(function() {
            if (typeof tinymce !== 'undefined' && tinymce.get('emailContaint')) {
                // Préparer le contenu avec la citation de l'email original
                const replyContent = `
                <p></p>
                <p><b>Cordialement,</b></p>
                <br>
                <?= SIGNATURE_RELATIONCLIENT_PROXINISTRE ?>
                <hr>
                <p><strong>De:</strong> ${email.expediteur || 'Non spécifié'}</p>
                <p><strong>Envoyé le:</strong> ${originalDate}</p>
                <p><strong>À:</strong> ${email.destinataire || 'Non spécifié'}</p>
                ${email.destinatairecc ? `<p><strong>CC:</strong> ${email.destinatairecc}</p>` : ''}
                <p><strong>Objet:</strong> ${email.objetEmail || 'Sans objet'}</p>
                <br>
                <blockquote style="border-left: 2px solid #ccc; padding-left: 10px; color: #777;">
                    ${email.corpsEmail || 'Aucun contenu disponible'}
                </blockquote>
                `;

                tinymce.get('emailContaint').setContent(replyContent);

                // Placer le curseur au début du contenu
                tinymce.get('emailContaint').focus();
                tinymce.get('emailContaint').selection.select(tinymce.get('emailContaint').getBody(), true);
                tinymce.get('emailContaint').selection.collapse(true);
            }
        }, 500);

        // Configurer le gestionnaire d'événement pour le bouton de fermeture
        $('#closeEmailForm').on('click', function() {
            if (isEmailFormModified() && !confirm(
                    'Voulez-vous vraiment fermer ce formulaire ? Les données saisies seront perdues.')) {
                return;
            }
            destroyTinyMCE();
            isEmailFormVisible = false;
            $('#emailFormContainer').hide().empty();
            $('#newEmailBtn, #emailTableCard').show();
        });

        // Initialiser les onglets pour les pièces jointes
        setTimeout(function() {
            window.switchTab('pc-files');
        }, 100);
    }

    // Fonctions pour la gestion des pièces jointes
    window.selectFileImageMail = function() {
        selectFile('image/*');
    };

    window.selectFileVideoMail = function() {
        selectFile('video/*');
    };

    window.selectFileDocMail = function() {
        selectFile();
    };

    window.removeAttachment = function(element) {
        $(element).closest('li').remove();
    };

    // Fonction pour sélectionner un fichier
    function selectFile(accept = '') {
        const input = $(`<input type="file" accept="${accept}" style="display: none" multiple>`);
        $('body').append(input);
        input.on('change', function(e) {
            const files = e.target.files;
            for (let file of files) {
                $('#attachmentsMail').append(
                    `<li>${file.name} <a href="javascript:void(0)" onclick="removeAttachment(this)"><i class="fas fa-times text-danger"></i></a></li>`
                );
            }
            $(this).remove();
        }).trigger('click');
    }

    // Fonction pour changer l'onglet de pièces jointes
    window.switchTab = function(tabId) {
        // Cacher tous les contenus d'onglets
        $('.tab-content-custom').hide();

        // Afficher le contenu de l'onglet sélectionné
        $(`#${tabId}-content`).show();

        // Retirer la classe active des boutons d'onglets
        $('#pieceJointeTabs button').removeClass('active');

        // Ajouter la classe active au bouton sélectionné
        $(`#${tabId}-tab`).addClass('active');
    };

    // Fonctions pour la sélection de contacts
    window.selectContacts = function() {
        window.openContactModal(1);
    };

    window.selectContactsCopie = function() {
        window.openContactModal(2);
    };

    // Fonction pour ouvrir le modal de contacts
    window.openContactModal = function(type) {
        window.currentModalType = type;
        $('#modalTitle').text(type === 1 ? 'Sélection des destinataires principaux' :
            'Sélection des destinataires en copie');

        // Réinitialiser les sections
        $('#contactsContainer, #societesContainer').hide();
        $('#contactsHeader i, #societesHeader i').removeClass('fa-chevron-up').addClass('fa-chevron-down');

        // Afficher le modal
        $('#contactSocieteModal').modal('show');

        // Charger les données et afficher la section automatiquement
        window.chargerContacts();
        $('#contactsContainer').show();
        $('#contactsHeader i').removeClass('fa-chevron-down').addClass('fa-chevron-up');

        window.chargerSocietes();
        if (window.societesData && window.societesData.length > 0) {
            $('#societesContainer').show();
            $('#societesHeader i').removeClass('fa-chevron-down').addClass('fa-chevron-up');
        }
    };

    // Fonction pour charger les contacts
    window.chargerContacts = function() {
        console.log("Chargement des contacts...");
        const selectedContacts = window.currentModalType === 1 ? window.selectedContactsA : window.selectedContactsCC;

        if (window.contactsData && window.contactsData.length > 0) {
            // Filtrer uniquement les contacts avec un email valide
            const contactsWithEmail = window.contactsData.filter(contact =>
                contact.email && contact.email.trim() !== ''
            );

            console.log("Contacts avec email :", contactsWithEmail);
            console.log(
                `Affichage de ${contactsWithEmail.length} contacts avec email sur ${window.contactsData.length} total`
            );

            // Supprimer complètement le contenu actuel
            $('#contactsContainer').empty();

            // Créer le nouveau contenu
            const contactsContent = `
        <div class="mt-3">
            <div class="alert alert-info">${contactsWithEmail.length} contacts avec email trouvés sur ${window.contactsData.length} contacts</div>
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="dataTableContacts">
                    <thead>
                        <tr>
                            <th style="width: 40px;"></th>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Fonction</th>
                            <th>Email</th>
                        </tr>
                    </thead>
                    <tbody id="contactsListBody">
                    </tbody>
                </table>
            </div>
        </div>`;

            // Ajouter le contenu
            $('#contactsContainer').html(contactsContent);

            // Ajouter les contacts au tbody
            let contactsHTML = '';
            if (contactsWithEmail.length > 0) {
                contactsWithEmail.forEach(contact => {
                    const isChecked = selectedContacts.some(c => c.id == contact.idContact);
                    contactsHTML += `
                <tr>
                    <td class="text-center">
                        <input type="checkbox" class="contact-checkbox" value="${contact.idContact}" 
                            data-nom="${contact.nom || ''}" 
                            data-prenom="${contact.prenom || ''}" 
                            data-email="${contact.email || ''}" 
                            ${isChecked ? 'checked' : ''}>
                    </td>
                    <td>${contact.nom || ''}</td>
                    <td>${contact.prenom || ''}</td>
                    <td>${contact.jobtitle || contact.poste || ''}</td>
                    <td>${contact.email || ''}</td>
                </tr>`;
                });
            }
            $('#contactsListBody').html(contactsHTML);

            // Afficher le conteneur
            $('#contactsContainer').show();
            $('#contactsHeader i').removeClass('fa-chevron-down').addClass('fa-chevron-up');

            // Initialiser DataTable sans les plugins qui posent problème
            try {
                $('#dataTableContacts').DataTable({
                    paging: true,
                    searching: true,
                    info: true,
                    ordering: true,
                    autoWidth: false,
                    language: {
                        emptyTable: "Aucun contact avec email trouvé",
                        info: "Affichage _START_ à _END_ sur _TOTAL_ contacts",
                        search: "Rechercher:",
                        paginate: {
                            first: "Premier",
                            last: "Dernier",
                            next: "Suivant",
                            previous: "Précédent"
                        }
                    }
                });
                console.log("DataTable contacts initialisée avec succès");
            } catch (e) {
                console.error("Erreur lors de l'initialisation de DataTable pour contacts:", e);
            }
        } else {
            $('#contactsContainer').html('<div class="alert alert-warning mt-3">Aucun contact disponible</div>').show();
        }
    };

    // Fonction pour charger les sociétés
    window.chargerSocietes = function() {
        console.log("Chargement des sociétés...");
        const selectedSocietes = window.currentModalType === 1 ? window.selectedSocietesA : window.selectedSocietesCC;

        // Corriger la variable allCompanies vs allcompanies
        if (!window.societesData || window.societesData.length === 0) {
            console.warn("La variable window.societesData est vide ou non définie");
            // Essayer d'accéder à la variable avec une casse différente (temporaire)
            if (window.allcompanies && window.allcompanies.length > 0) {
                window.societesData = window.allcompanies;
            } else if (window.allCompanies && window.allCompanies.length > 0) {
                window.societesData = window.allCompanies;
            }
        }

        if (window.societesData && window.societesData.length > 0) {
            // Filtrer uniquement les sociétés avec un email valide
            const societesWithEmail = window.societesData.filter(societe =>
                societe.email && societe.email.trim() !== ''
            );

            console.log("Sociétés avec email :", societesWithEmail);
            console.log(
                `Affichage de ${societesWithEmail.length} sociétés avec email sur ${window.societesData.length} total`
            );

            // Supprimer complètement le contenu actuel
            $('#societesContainer').empty();

            // Créer le nouveau contenu
            const societesContent = `
        <div class="mt-3">
            <div class="alert alert-info">${societesWithEmail.length} sociétés avec email trouvées sur ${window.societesData.length} sociétés</div>
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="dataTableSocietes">
                    <thead>
                        <tr>
                            <th style="width: 40px;"></th>
                            <th>Nom</th>
                            <th>Ville</th>
                            <th>Téléphone</th>
                            <th>Email</th>
                        </tr>
                    </thead>
                    <tbody id="societesListBody">
                    </tbody>
                </table>
            </div>
        </div>`;

            // Ajouter le contenu
            $('#societesContainer').html(societesContent);

            // Ajouter les sociétés au tbody
            let societesHTML = '';
            if (societesWithEmail.length > 0) {
                societesWithEmail.forEach(societe => {
                    const isChecked = selectedSocietes.some(s => s.id == societe.idCompany);
                    societesHTML += `
                <tr>
                    <td class="text-center">
                        <input type="checkbox" class="societe-checkbox" value="${societe.idCompany}" 
                            data-name="${societe.name || ''}" 
                            data-email="${societe.email || ''}" 
                            ${isChecked ? 'checked' : ''}>
                    </td>
                    <td>${societe.name || ''}</td>
                    <td>${societe.businessCity || ''}</td>
                    <td>${societe.businessPhone || ''}</td>
                    <td>${societe.email || ''}</td>
                </tr>`;
                });
            }
            $('#societesListBody').html(societesHTML);

            // Afficher le conteneur
            $('#societesContainer').show();
            $('#societesHeader i').removeClass('fa-chevron-down').addClass('fa-chevron-up');

            // Initialiser DataTable avec une configuration minimale
            try {
                $('#dataTableSocietes').DataTable({
                    paging: true,
                    searching: true,
                    info: true,
                    ordering: true,
                    autoWidth: false,
                    language: {
                        emptyTable: "Aucune société avec email trouvée",
                        info: "Affichage _START_ à _END_ sur _TOTAL_ sociétés",
                        search: "Rechercher:",
                        paginate: {
                            first: "Premier",
                            last: "Dernier",
                            next: "Suivant",
                            previous: "Précédent"
                        }
                    }
                });
                console.log("DataTable sociétés initialisée avec succès");
            } catch (e) {
                console.error("Erreur lors de l'initialisation de DataTable pour sociétés:", e);
            }
        } else {
            $('#societesContainer').html('<div class="alert alert-warning mt-3">Aucune société disponible</div>')
                .show();
        }
    };
    // Fonction pour valider la sélection
    window.validerSelection = function() {
        // Récupérer les contacts sélectionnés
        let newSelectedContacts = [];
        $('.contact-checkbox:checked').each(function() {
            newSelectedContacts.push({
                id: $(this).val(),
                nom: $(this).data('nom'),
                prenom: $(this).data('prenom'),
                email: $(this).data('email')
            });
        });

        // Récupérer les sociétés sélectionnées
        let newSelectedSocietes = [];
        $('.societe-checkbox:checked').each(function() {
            newSelectedSocietes.push({
                id: $(this).val(),
                name: $(this).data('name'),
                email: $(this).data('email')
            });
        });

        // Mettre à jour les sélections selon le type
        if (window.currentModalType === 1) {
            window.selectedContactsA = newSelectedContacts;
            window.selectedSocietesA = newSelectedSocietes;

            // Créer la liste des emails pour "A:"
            let emailListA = [];
            newSelectedContacts.forEach(contact => {
                if (contact.email && contact.email.trim() !== '') {
                    emailListA.push(contact.email.trim());
                }
            });

            newSelectedSocietes.forEach(societe => {
                if (societe.email && societe.email.trim() !== '') {
                    emailListA.push(societe.email.trim());
                }
            });

            $('#toAdress').val(emailListA.join(';'));
        } else {
            window.selectedContactsCC = newSelectedContacts;
            window.selectedSocietesCC = newSelectedSocietes;

            // Créer la liste des emails pour "CC:"
            let emailListCC = [];
            newSelectedContacts.forEach(contact => {
                if (contact.email && contact.email.trim() !== '') {
                    emailListCC.push(contact.email.trim());
                }
            });

            newSelectedSocietes.forEach(societe => {
                if (societe.email && societe.email.trim() !== '') {
                    emailListCC.push(societe.email.trim());
                }
            });

            $('#ccAdress').val(emailListCC.join(';'));
        }

        // Fermer le modal
        $('#contactSocieteModal').modal('hide');
    };

    // Fonctions pour créer de nouveaux contacts/sociétés
    window.modalNewContact = function() {
        alert('Fonctionnalité "Créer un contact" à implémenter');
    };

    window.modalNewCompany = function() {
        alert('Fonctionnalité "Créer une société" à implémenter');
    };

    // Fonction pour prévisualiser l'email
    window.previewEmail = function() {
        if ($('#toAdress').val().trim() === '' || $('#mailObject').val().trim() === '') {
            alert('Veuillez saisir au moins un destinataire et un objet pour l\'email');
            return;
        }

        const emailContent = (typeof tinymce !== 'undefined' && tinymce.get('emailContaint')) ?
            tinymce.get('emailContaint').getContent() : $('#emailContaint').val();

        if (emailContent.trim() === '') {
            alert('Veuillez saisir un contenu pour l\'email');
            return;
        }

        // Préparer les données de prévisualisation
        const emailPreview = {
            expediteur: '<?= MAIL_PROXINISTRE ?>',
            destinataire: $('#toAdress').val(),
            destinatairecc: $('#ccAdress').val(),
            dateEmail: new Date().toISOString(),
            objetEmail: $('#mailObject').val(),
            corpsEmail: emailContent,
            attachments: []
        };

        // Récupérer les pièces jointes
        $('#attachmentsMail li').each(function() {
            const fileName = $(this).text().replace($(this).find('a').text(), '').trim();
            emailPreview.attachments.push(fileName);
        });

        // Afficher la prévisualisation
        $('#previewEmailModal .modal-body').html(`
        <div class="card">
            <div class="card-body">
                <p><strong>De:</strong> ${emailPreview.expediteur}</p>
                <p><strong>À:</strong> ${emailPreview.destinataire || 'Aucun'}</p>
                <p><strong>CC:</strong> ${emailPreview.destinatairecc || 'Aucun'}</p>
                <p><strong>Objet:</strong> ${emailPreview.objetEmail}</p>
                <p><strong>Pièces jointes:</strong> ${emailPreview.attachments.length > 0 ? emailPreview.attachments.join(', ') : 'Aucune'}</p>
                <hr>
                <div class="email-content border p-3 overflow-auto" style="max-height: 300px;">
                    ${emailPreview.corpsEmail}
                </div>
            </div>
        </div>
        `);

        $('#previewEmailModal').modal('show');
    };

    window.sendNewMail = function() {
        // Vérifier les champs requis
        if ($('#toAdress').val().trim() === '' || $('#mailObject').val().trim() === '') {
            alert('Veuillez saisir au moins un destinataire et un objet pour l\'email');
            return;
        }

        const emailContent = (typeof tinymce !== 'undefined' && tinymce.get('emailContaint')) ?
            tinymce.get('emailContaint').getContent() : $('#emailContaint').val();

        if (emailContent.trim() === '') {
            alert('Veuillez saisir un contenu pour l\'email');
            return;
        }

        // Fermer les modals ouverts
        $('#previewEmailModal').modal('hide');

        // Afficher le modal de chargement
        $('#loadingModal').modal('show').find('#msgLoading').text('Envoi de l\'email en cours...');

        // Récupérer les adresses email
        let destinataires = $('#toAdress').val().split(';').filter(email => email.trim() !== '');
        const destinatairesCc = $('#ccAdress').val().split(';').filter(email => email.trim() !== '');

        // Préparer les données pour l'API
        const formData = new FormData();
        formData.append('action', 'sendEmail');
        formData.append('expediteur', '<?= MAIL_PROXINISTRE ?>');
        formData.append('destinataire', destinataires.join(';'));
        formData.append('destinatairecc', destinatairesCc.join(';'));
        formData.append('dateEmail', new Date().toISOString());
        formData.append('objetEmail', $('#mailObject').val());
        formData.append('corpsEmail', emailContent);

        // Ajouter l'ID de ticket existant s'il est présent
        const existingTicketId = $('#existingTicketId').val();
        if (existingTicketId && existingTicketId.trim() !== '') {
            formData.append('existingTicketId', existingTicketId);
        }

        // Ajouter les informations contextuelles si disponibles
        formData.append('contextType', '<?= $contextType ?? "" ?>');
        formData.append('contextId', '<?= $contextId ?? "" ?>');
        formData.append('idUtilisateur',
            '<?= isset($_SESSION["connectedUser"]->idUtilisateur) ? $_SESSION["connectedUser"]->idUtilisateur : "" ?>'
        );
        formData.append('fullName',
            '<?= isset($_SESSION["connectedUser"]->fullName) ? $_SESSION["connectedUser"]->fullName : "" ?>');

        // Ajouter les pièces jointes
        const attachments = [];
        $('#attachmentsMail li').each(function() {
            const fileName = $(this).text().replace($(this).find('a').text(), '').trim();
            attachments.push(fileName);
        });
        formData.append('piecesJointesEmail', attachments.join(', '));

        // Envoyer la requête
        $.ajax({
            url: '<?= URLROOT ?>/public/json/crm/email.php?action=sendEmail',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                setTimeout(() => {
                    $('#loadingModal').modal('hide');
                }, 500)
                if (response && response.status === "success") {
                    // Afficher le message de succès
                    $('#msgSuccess').text(response.message || 'Email envoyé avec succès!');
                    $('#successOperation').modal('show');

                    // Fermer automatiquement après 1.5 seconde
                    setTimeout(function() {
                        $('#successOperation').modal('hide');
                        // Nettoyer et fermer le formulaire
                        destroyTinyMCE();
                        isEmailFormVisible = false;
                        $('#emailFormContainer').hide().empty();
                        $('#newEmailBtn, #emailTableCard').show();

                        // Recharger la page pour mettre à jour la liste des emails
                        setTimeout(function() {
                            location.reload();
                        }, 500);
                    }, 1500);
                } else {
                    showError('Erreur: ' + (response && response.message ? response.message :
                        'Une erreur est survenue lors de l\'envoi de l\'email'));
                }
            },
            error: function(xhr, status, errorThrown) {
                setTimeout(() => {
                    $('#loadingModal').modal('hide');
                }, 500)
                // Améliorations de la gestion d'erreur
                let errorMessage = 'Erreur serveur';

                // Tenter d'analyser la réponse JSON (si elle existe)
                try {
                    if (xhr.responseText && xhr.responseText.trim() !== '') {
                        const jsonResponse = JSON.parse(xhr.responseText);
                        if (jsonResponse && jsonResponse.message) {
                            errorMessage = jsonResponse.message;
                        }
                    } else {
                        errorMessage += ': Réponse vide du serveur';
                    }
                } catch (e) {
                    console.error('Réponse non-JSON reçue:', xhr);
                    errorMessage += ': ' + xhr.statusText + ' (Réponse non-JSON)';
                }

                console.error('Erreur AJAX:', errorThrown);
                console.error('Statut:', status);
                console.error('Réponse:', xhr.responseText);
                showError(errorMessage);
            }
        });
    };

    // Définir la fonction showError si elle n'existe pas
    if (typeof window.showError !== 'function') {
        window.showError = function(message) {
            if ($('#errorModal').length) {
                $('#msgError').text(message);
                $('#errorModal').modal('show');
            } else {
                alert(message);
            }
        };
    }

    // Fonction pour sélectionner des documents de la société
    window.selectFileOp = function() {
        alert('Fonction pour sélectionner des documents de la société à implémenter');
    };
</script>