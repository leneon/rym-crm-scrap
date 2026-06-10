<?php
// Utiliser les variables explicitement définies par la page appelante
$contextType = $documentContext ?? 'company';  // par défaut 'company'
$contextId = $documentContextId ?? 0;          // par défaut 0

// Vérification des données d'activité
$activities = $data['activity'] ?? [];
?>

<input type="hidden" id="contextType" value="<?= htmlspecialchars($contextType) ?>">
<input type="hidden" id="contextId" value="<?= intval($contextId) ?>">

<!-- Panneau de filtres -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="fas fa-filter"></i> Filtres</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <div class="form-group">
                    <label for="filterDate">Date</label>
                    <input type="date" id="filterDate" class="form-control">
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label for="filterRegarding">Objet</label>
                    <input type="text" id="filterRegarding" class="form-control" placeholder="Rechercher un objet...">
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label for="filterOrganizer">Planifié pour</label>
                    <input type="text" id="filterOrganizer" class="form-control"
                        placeholder="Rechercher un organisateur...">
                </div>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button id="btnApplyFilters" class="btn btn-primary mr-2">
                    <i class="fas fa-search"></i> Appliquer
                </button>
                <button id="btnResetFilters" class="btn btn-secondary">
                    <i class="fas fa-undo"></i> Réinitialiser
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Tâches à faire -->
<div class="row">
    <div class="card col-md-12">
        <div class="col-md-12 mx-0">
            <div class="row register-form mt-0">
                <fieldset>
                    <legend class="px-0 text-center legend font-weight-bold text-uppercase">
                        <i class="fas fa-file-alt text-white"></i>
                        Tâches à Faire
                        <span id="pendingTasksCount" class="badge badge-pill badge-light ml-2">0</span>
                    </legend>
                    <div class="card mt-4">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered" id="dataTable1200" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Objet</th>
                                            <th>Date</th>
                                            <th>Planifier Pour</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- <tr>
                                            <td colspan="5" class="text-center">Chargement des données...</td>
                                        </tr> -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </fieldset>
            </div>
        </div>
    </div>
</div>

<!-- Tâches réalisées -->
<div class="row mt-4">
    <div class="card col-md-12">
        <div class="col-md-12 mx-0">
            <div class="row register-form mt-0">
                <fieldset>
                    <legend class="px-0 text-center legend font-weight-bold text-uppercase">
                        <i class="fas fa-file-alt text-white"></i>
                        Tâches Réalisées
                        <span id="completedTasksCount" class="badge badge-pill badge-light ml-2">0</span>
                    </legend>
                    <div class="card mt-4">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered" id="dataTable130" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Objet</th>
                                            <th>Date</th>
                                            <th>Planifier Pour</th>
                                            <th>Réaliser Par</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- <tr>
                                            <td colspan="6" class="text-center">Chargement des données...</td>
                                        </tr> -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </fieldset>
            </div>
        </div>
    </div>
</div>

<!-- Modal d'erreur -->
<div class="modal fade" id="errorOperation" tabindex="-1" role="dialog" aria-labelledby="errorOperationLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="errorOperationLabel">Erreur</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p id="msgError">Une erreur est survenue lors de l'opération.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<script>
    // Variables globales pour stocker les données
    let allActivities = [];
    let pendingActivities = [];
    let completedActivities = [];
    let table12, table13;

    // Fonction pour charger les activités
    function loadActivities() {
        const contextType = document.getElementById('contextType').value;
        const contextId = document.getElementById('contextId').value;

        console.log('Chargement des activités pour:', contextType, contextId);

        // Validation de l'ID de contexte
        if (!contextId || contextId === '0') {
            console.error("ID de contexte manquant ou invalide");
            $('#dataTable1200 tbody').html('<tr><td colspan="5" class="text-center">Aucun contexte sélectionné</td></tr>');
            $('#dataTable130 tbody').html('<tr><td colspan="6" class="text-center">Aucun contexte sélectionné</td></tr>');
            return;
        }

        // Afficher l'indicateur de chargement
        // $('#dataTable1200 tbody').html(
        //     '<tr><td colspan="5" class="text-center"><i class="fas fa-spinner fa-spin"></i> Chargement en cours...</td></tr>'
        // );
        // $('#dataTable130 tbody').html(
        //     '<tr><td colspan="6" class="text-center"><i class="fas fa-spinner fa-spin"></i> Chargement en cours...</td></tr>'
        // );

        // Requête AJAX pour charger les activités
        $.ajax({
            url: '<?= URLROOT ?>/public/json/email/activity.php',
            type: 'GET',
            data: {
                action: 'getActivitiesByContextId',
                contextType: contextType,
                contextId: contextId
            },
            dataType: "JSON",
            success: function(response) {
                console.log("Réponse complète du serveur:", response);

                // Gestion des cas où aucune activité n'est trouvée
                if (!response || response.status !== 'success' || !response.data || response.data.length ===
                    0) {
                    console.log("Aucune activité trouvée ou réponse invalide");
                    $('#dataTable1200 tbody').html(
                        '<tr><td colspan="5" class="text-center">Aucune tâche à faire</td></tr>');
                    $('#dataTable130 tbody').html(
                        '<tr><td colspan="6" class="text-center">Aucune tâche réalisée</td></tr>');
                    updateCounters(0, 0);
                    return;
                }

                // Stocker toutes les activités
                allActivities = response.data;

                // Appliquer les filtres initiaux (aucun filtre)
                applyFilters();
            },
            error: function(xhr, status, error) {
                // Gestion détaillée des erreurs
                console.error("Erreur complète de chargement des activités:", {
                    status: status,
                    error: error,
                    responseText: xhr.responseText,
                    readyState: xhr.readyState,
                    responseJSON: xhr.responseJSON
                });

                // Affichage d'informations détaillées
                let errorMessage = "Erreur lors du chargement des activités : ";

                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage += xhr.responseJSON.message;
                } else if (xhr.responseText) {
                    errorMessage += xhr.responseText;
                } else {
                    errorMessage += error;
                }

                $("#msgError").text(errorMessage);
                $('#errorOperation').modal('show');

                // Réinitialisation des tableaux
                $('#dataTable1200 tbody').html(
                    '<tr><td colspan="5" class="text-center">Erreur de chargement : ' +
                    status + '</td></tr>');
                $('#dataTable130 tbody').html(
                    '<tr><td colspan="6" class="text-center">Erreur de chargement : ' +
                    status + '</td></tr>');
                updateCounters(0, 0);
            }
        });
    }

    // Fonction pour appliquer les filtres
    function applyFilters() {
        const filterDate = $('#filterDate').val();
        const filterRegarding = $('#filterRegarding').val().toLowerCase();
        const filterOrganizer = $('#filterOrganizer').val().toLowerCase();

        // Filtrer les activités
        const filteredActivities = allActivities.filter(activity => {
            // Vérifier la date si un filtre de date est appliqué
            if (filterDate) {
                const activityDate = new Date(activity.startTime).toISOString().split('T')[0];
                if (activityDate !== filterDate) {
                    return false;
                }
            }

            // Vérifier l'objet
            if (filterRegarding && !activity.regarding?.toLowerCase().includes(filterRegarding)) {
                return false;
            }

            // Vérifier l'organisateur
            if (filterOrganizer && !activity.organizer?.toLowerCase().includes(filterOrganizer)) {
                return false;
            }

            return true;
        });

        // Séparer les activités par statut
        pendingActivities = filteredActivities.filter(activity => activity.isCleared !== 'True');
        completedActivities = filteredActivities.filter(activity => activity.isCleared === 'True');

        // Mettre à jour les compteurs
        updateCounters(pendingActivities.length, completedActivities.length);

        // Détruire les DataTables existants s'ils existent
        if ($.fn.DataTable.isDataTable('#dataTable1200')) {
            $('#dataTable1200').DataTable().clear().destroy();
            $('#dataTable1200 tbody').empty();
            // table12.destroy();
        }
        if ($.fn.DataTable.isDataTable('#dataTable130')) {
            $('#dataTable130').DataTable().clear().destroy();
            $('#dataTable130 tbody').empty();
            //table13.destroy();
        }

        // Afficher les activités filtrées
        renderPendingActivities();
        renderCompletedActivities();
    }

    // Fonction pour mettre à jour les compteurs
    function updateCounters(pendingCount, completedCount) {
        $('#pendingTasksCount').text(pendingCount);
        $('#completedTasksCount').text(completedCount);
    }

    // Fonction pour afficher les activités en attente
    function renderPendingActivities() {
        // Gérer l'absence d'activités
        if (pendingActivities.length === 0) {
            $('#dataTable1200 tbody').html('<tr><td colspan="5" class="text-center">Aucune tâche à faire</td></tr>');
            return;
        }

        // Initialiser le DataTable pour les tâches à faire
        table12 = $('#dataTable1200').DataTable({
            data: pendingActivities.map(activity => [
                "", // Index sera ajouté automatiquement
                activity.regarding || 'N/A',
                (activity.startTime),
                activity.organizer || 'Non attribué',
                generateActionButtons(activity)
            ]),
            language: {
                url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/French.json'
            },
            columnDefs: [{
                targets: 0,
                render: function(data, type, row, meta) {
                    return meta.row + 1;
                }
            }],
            responsive: true,
            pageLength: 10,
            order: [
                [2, 'desc']
            ] // Trier par date (colonne 2) par défaut
        });
    }

    // Fonction pour afficher les activités complétées
    function renderCompletedActivities() {
        // Gérer l'absence d'activités
        if (completedActivities.length === 0) {
            $('#dataTable130 tbody').html(
                '<tr><td colspan="6" class="text-center">Aucune tâche réalisée</td></tr>');
            return;
        }

        // Initialiser le DataTable pour les tâches réalisées
        table13 = $('#dataTable130').DataTable({
            data: completedActivities.map(activity => [
                "", // Index sera ajouté automatiquement
                activity.regarding || 'N/A',
                (activity.startTime),
                activity.organizer || 'Non attribué',
                activity.realisedBy || 'Non spécifié',
                ""
                // `<button hidden type="button" class="btn btn-sm btn-info text-white" 
                //     onclick="onClickFaireTache(${activity.idActivity}, ${activity.codeActivity || 0}, ${document.getElementById('contextId').value})">
                //     Détail
                // </button>`
            ]),
            language: {
                url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/French.json'
            },
            columnDefs: [{
                targets: 0,
                render: function(data, type, row, meta) {
                    return meta.row + 1;
                }
            }],
            responsive: true,
            pageLength: 10,
            order: [
                [2, 'desc']
            ] // Trier par date (colonne 2) par défaut
        });
    }

    // Fonction pour générer les boutons d'action
    function generateActionButtons(activity) {
        const contextId = document.getElementById('contextId').value;
        const activityId = activity.idActivity;
        const codeActivity = activity.codeActivity || 0;

        // Déterminer les boutons à afficher en fonction du type d'activité
        if (activity.codeActivity === null && activity.regarding === "En attente de qualification ") {
            return `<div class="btn-group" role="group">
                <button hidden type="button" class="btn btn-sm btn-danger text-white" 
                    onclick="onClickCloturerTache(${activityId}, ${codeActivity}, ${contextId})"
                    data-toggle="modal" data-target="#modalTache">
                    Clôturer
                </button>
            </div>`;
        } else {
            return `<div class="btn-group" role="group">
                <button hidden type="button" class="btn btn-sm btn-info text-white" 
                    onclick="onClickFaireTache(${activityId}, ${codeActivity}, ${contextId})"
                    data-toggle="modal" data-target="#modalTache">
                    Faire la tâche
                </button>
                <button hidden type="button" class="btn btn-sm btn-danger text-white" 
                    onclick="onClickCloturerTache(${activityId}, ${codeActivity}, ${contextId})"
                    data-toggle="modal" data-target="#modalTache">
                    Clôturer
                </button>
            </div>`;
        }
    }

    // Fonction de rafraîchissement des activités
    function refreshActivities() {
        loadActivities();
    }

    // Initialisation lors du chargement de la page
    $(document).ready(function() {
        console.log("Page activités chargée, initialisation...");

        // Charger les activités
        loadActivities();

        // Gestionnaires d'événements pour les filtres
        $('#btnApplyFilters').click(function() {
            applyFilters();
        });

        $('#btnResetFilters').click(function() {
            // Réinitialiser les filtres
            $('#filterDate').val('');
            $('#filterRegarding').val('');
            $('#filterOrganizer').val('');

            // Appliquer les filtres réinitialisés
            applyFilters();
        });

        // Appliquer les filtres lors de l'appui sur Entrée dans les champs de filtre
        $('#filterRegarding, #filterOrganizer').on('keyup', function(e) {
            if (e.key === 'Enter') {
                applyFilters();
            }
        });

        // Optionnel : Rafraîchissement périodique
        // setInterval(refreshActivities, 5 * 60 * 1000); // Rafraîchit toutes les 5 minutes
    });

    // Fonctions pour gérer les tâches (à implémenter selon vos besoins)
    function onClickFaireTache(idActivity, codeActivity, contextId) {
        console.log("Faire la tâche:", idActivity, codeActivity, contextId);
        // Implémentez votre logique ici
        // Vous pouvez ouvrir une modal avec les détails de la tâche
    }

    function onClickCloturerTache(idActivity, codeActivity, contextId) {
        console.log("Clôturer la tâche:", idActivity, codeActivity, contextId);
        // Implémentez votre logique ici
        // Vous pouvez afficher une confirmation avant de clôturer la tâche
    }
</script>