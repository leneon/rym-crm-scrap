// ===============================
// Configuration globale
// ===============================
const BASE_URL = "<?= URLROOT ?>/public/json/crm/indexActivities.php";

// ===============================
// Initialisation au chargement
// ===============================
$(document).ready(function () {
    initSelect2();
    initFiltersToggle();
    initFilterButtons();
    loadUserOptions();
    initDataTable();
    loadStats();
});

// ===============================
// Gestion des filtres
// ===============================
function initSelect2() {
    $('#filterAssignedTo').select2({
        placeholder: "Sélectionner un utilisateur",
        allowClear: true
    });
}

function initFiltersToggle() {
    $('#toggleFilters').click(function () {
        $('#advancedFilters').slideToggle();
        $(this).toggleClass('active');
    });
}

function initFilterButtons() {
    $('#resetFilters').click(function () {
        resetFilters();
    });

    $('#applyFilters').click(function () {
        reloadTableAndStats();
    });
}

function resetFilters() {
    $('.form-select').val('').trigger('change');
    $('.form-control').val('');
    reloadTableAndStats();
}

function reloadTableAndStats() {
    $('#tasksTable').DataTable().ajax.reload();
    loadStats();
}

// ===============================
// Chargement des utilisateurs
// ===============================
function loadUserOptions() {
    $.ajax({
        url: BASE_URL + "?action=get_users",
        method: "GET",
        dataType: "json",
        success: function (response) {
            if (response.status === "success") {
                let options = '<option value="">Tous les utilisateurs</option>';
                $.each(response.data, function (index, user) {
                    options += `<option value="${user.id}">${user.name}</option>`;
                });
                $('#filterAssignedTo').html(options);
            }
        }
    });
}

// ===============================
// Statistiques
// ===============================
function loadStats() {
    $.ajax({
        url: BASE_URL + "?action=get_stats",
        method: "GET",
        data: getFilterData(),
        dataType: "json",
        success: function (response) {
            if (response.status === "success") {
                $('#totalTasks').text(response.data.total);
                $('#pendingTasks').text(response.data.pending);
                $('#completedTasks').text(response.data.completed);
                $('#lateTasks').text(response.data.late);
            }
        }
    });
}

// ===============================
// DataTable
// ===============================
function initDataTable() {
    $('#tasksTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: BASE_URL + "?action=get_tasks",
            type: "GET",
            data: function (d) {
                return $.extend({}, d, getFilterData());
            }
        },
        columns: [
            { data: "idActivity" },
            { data: "numeroActivity" },
            { data: "activityType" },
            { data: "nomCompany" },
            { data: "nomContact" },
            { data: "assignedTo" },
            { data: "startTime" },
            { data: "endTime" },
            {
                data: "status",
                render: renderStatusBadge
            },
            {
                data: null,
                render: renderActionButtons
            }
        ],
        language: {
            url: "//cdn.datatables.net/plug-ins/1.13.5/i18n/fr-FR.json"
        },
        order: [[0, "desc"]],
        drawCallback: function () {
            loadStats();
        }
    });

    // Événements table
    $(document).on("click", ".view-task", handleViewTask);
    $(document).on("click", ".edit-task", handleEditTask);
    $(document).on("click", ".delete-task", handleDeleteTask);
}

// ===============================
// Helpers - Rendu des colonnes
// ===============================
function renderStatusBadge(data) {
    let badgeClass = "bg-secondary";
    if (data === "completed") badgeClass = "bg-success";
    else if (data === "inprogress") badgeClass = "bg-primary";
    else if (data === "pending") badgeClass = "bg-warning";
    else if (data === "cancelled") badgeClass = "bg-danger";

    return `<span class="badge ${badgeClass} badge-status">${data}</span>`;
}

function renderActionButtons(row) {
    return `
        <button class="btn btn-sm btn-info action-btn view-task" data-id="${row.idActivity}">
            <i class="fas fa-eye"></i>
        </button>
        <button class="btn btn-sm btn-primary action-btn edit-task" data-id="${row.idActivity}">
            <i class="fas fa-edit"></i>
        </button>
        <button class="btn btn-sm btn-danger action-btn delete-task" data-id="${row.idActivity}">
            <i class="fas fa-trash"></i>
        </button>
    `;
}

// ===============================
// Gestion des actions
// ===============================
function handleViewTask() {
    let taskId = $(this).data("id");
    $.ajax({
        url: BASE_URL + "?action=get_task_details",
        method: "GET",
        data: { id: taskId },
        success: function (response) {
            $('#taskDetails').html(response);
            $('#viewTaskModal').modal("show");
        }
    });
}

function handleEditTask() {
    let taskId = $(this).data("id");
    alert("Éditer la tâche avec ID: " + taskId);
    // TODO: implémenter la logique d’édition
}

function handleDeleteTask() {
    let taskId = $(this).data("id");

    if (confirm("Êtes-vous sûr de vouloir supprimer cette tâche ?")) {
        $.ajax({
            url: BASE_URL + "?action=delete_task",
            method: "POST",
            data: { id: taskId },
            success: function (response) {
                let result = JSON.parse(response);
                if (result.status === "success") {
                    $('#tasksTable').DataTable().ajax.reload();
                    loadStats();
                } else {
                    alert("Erreur: " + result.message);
                }
            }
        });
    }
}

// ===============================
// Récupération des filtres
// ===============================
function getFilterData() {
    return {
        activityType: $('#filterActivityType').val(),
        status: $('#filterStatus').val(),
        priority: $('#filterPriority').val(),
        assignedTo: $('#filterAssignedTo').val(),
        startDate: $('#filterStartDate').val(),
        endDate: $('#filterEndDate').val(),
        company: $('#filterCompany').val(),
        contact: $('#filterContact').val()
    };
}
