<?php
$active = "red";
$isNewContact = ($data['contact'] === false);
$contact = $data['contact'] ?? null;
$company = $data['company'] ?? null;
$idCompany = $data['idCompany'] ?? null;
$allCompanies = $data['allCompanies'] ?? null;
$historique = $data['historique'] ?? [];
$campagneCbData = $data['campagneCbData'] ?? [];
$contactDisplayName = trim((string)($contact->prenom ?? '') . ' ' . (string)($contact->nom ?? ''));
// var_dump($allCompanies);
// die();


// // Debug info
// echo "<!-- Debug: idCompany = " . ($idCompany ? $idCompany : "non défini") . " -->";
// echo "<!-- Debug: company = " . ($company ? "present" : "non défini") . " -->";

// Define sidebar sections
$sections = [
    'detailComp' => ['icon' => 'info-circle', 'label' => 'Détail'],
    'company' => ['icon' => 'address-book', 'label' => 'Société'],
    'document' => ['icon' => 'file', 'label' => 'Documents'],
    'lot' => ['icon' => 'th-large', 'label' => 'Lots'],
    'history' => ['icon' => 'history', 'label' => 'Historiques'],
    'note' => ['icon' => 'clipboard', 'label' => 'Notes'],
    'activity' => ['icon' => 'tasks', 'label' => 'Tâches'],
    'agenda' => ['icon' => 'calendar-alt', 'label' => 'Agenda'],
    'communication' => ['icon' => 'clipboard-check', 'label' => 'Communication'],
    'immeuble' => ['icon' => 'fas fa-building', 'label' => 'Immeuble'],
    'arretes' => ['icon' => 'file-signature', 'label' => 'Arrêtés'],
    'campagne cabinet bruno' => ['icon' => 'fas fa-headphones', 'label' => 'Campagne Cabinet Bruno'],
    // 'socialLink' => ['icon' => 'clipboard-check', 'label' => 'Reseaux Sociaux'],
    // 'filiation' => ['icon' => 'clipboard-check', 'label' => 'Filiation'],

];
?>
<?php include_once APPROOT . '/views/crm/blocs/uniformCrmUi.php'; ?>

<!--- Styles -->
<style>
    #existingCompaniesModal.show,
    #addCompanyModal.show {
        background-color: rgba(0, 0, 0, 0.5);
    }

    .content-section {
        display: none;
    }

    .content-section.active {
        display: block;
    }

    .nav-link.active {
        background-color: #0A1F44 !important;
    }
</style>

<!-- Modal note -->
<?php
include_once dirname(__FILE__) . '/../blocs/boitesModal.php';
?>

<!-- Modal Ajout Société -->
<div class="modal fade crm-lift-modal crm-modal-shell" id="addCompanyModal" tabindex="-1" role="dialog"
    aria-labelledby="companyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content shadow">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Ajouter une société</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body py-4">
                <div class="row justify-content-center">
                    <div class="col-md-10">
                        <div class="d-flex flex-column gap-3">
                            <a href="#" id="openLinkExistingCompanyFromAdd"
                                class="btn btn-lg btn-danger py-3 mb-3 d-flex align-items-center justify-content-center crm-btn-icon">
                                <i class="fas fa-plus-circle mr-2" style="font-size: 1.2rem;"></i>
                                <span class="font-weight-bold">Ajouter une société existante</span>
                            </a>

                            <a href="<?= linkTo('CompanyGroup', 'addCompanyForContact', isset($contact) && $contact ? $contact->idContact : 0) ?>"
                                class="btn btn-lg btn-outline-danger py-3 d-flex align-items-center justify-content-center crm-btn-icon">
                                <i class="fas fa-file-plus mr-2" style="font-size: 1.2rem;"></i>
                                <span class="font-weight-bold">Créer une nouvelle société</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary px-4" data-dismiss="modal">
                    <i class="fas fa-times mr-1"></i>Fermer
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Liste des Sociétés Existantes -->
<div class="modal fade crm-lift-modal crm-modal-shell" id="existingCompaniesModal" tabindex="-1" role="dialog"
    aria-labelledby="existingCompaniesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-secondary text-white border-top-0">
                <h5 class="modal-title font-weight-bold text-white">Sélectionner des sociétés existantes</h5>
                <button class="close text-white btn" type="button" data-dismiss="modal" aria-label="Close"
                    style='font-size:28px; color:white; border: none !important; padding: 0px;'>
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form action="#" method="post" id="addCompaniesForm">
                <div class="modal-body">
                    <div class="flex p-3 table-responsive table-1 border shadow-02 rounded">
                        <table class="table table-bordered p-3" id="companiesDataTable" cellspacing="0">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">
                                        <input type="checkbox" id="selectAllCompanies">
                                    </th>
                                    <th>#</th>
                                    <th>Nom de la société</th>
                                    <th>Téléphone</th>
                                    <th>Adresse</th>
                                    <th>Email</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if ($allCompanies):
                                    $i = 0;
                                    foreach ($allCompanies as $company2):
                                        $i++;
                                ?>
                                        <tr class="p-0 m-0 company-row" data-company-id="<?= $company2->idCompany ?>">
                                            <td class="text-center">
                                                <i class="fa fa-square text-white border border-1 company-checkbox-icon"
                                                    id="icon_<?= $company2->idCompany ?>"
                                                    onclick="selectCompany('<?= $company2->idCompany ?>')"></i>
                                                <input type="checkbox" name="selectedCompanies[]"
                                                    value="<?= $company2->idCompany ?>" id="company_<?= $company2->idCompany ?>"
                                                    style="display:none;">
                                            </td>
                                            <td onclick="selectCompany('<?= $company2->idCompany ?>')"><?= $i ?></td>
                                            <td onclick="selectCompany('<?= $company2->idCompany ?>')"><?= $company2->name ?>
                                            </td>
                                            <td onclick="selectCompany('<?= $company2->idCompany ?>')">
                                                <?= $company2->businessPhone ?? 'N/A' ?></td>
                                            <td onclick="selectCompany('<?= $company2->idCompany ?>')">
                                                <?= $company2->businessCity ?? 'N/A' ?></td>
                                            <td onclick="selectCompany('<?= $company2->idCompany ?>')">
                                                <?= $company2->email ?? 'N/A' ?>
                                            </td>
                                        </tr>
                                <?php
                                    endforeach;
                                endif;
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer" <?= isset($allCompanies) && sizeof($allCompanies) != 0 ? "" : " hidden" ?>>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-danger" id="addSelectedCompanies">
                        <i class="fas fa-check mr-1"></i>Ajouter les sociétés sélectionnées
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="col-md-12">
    <div class="crm-page-title-row">
        <div>
            <h2 class="crm-page-title">
                <a href="javascript:void(0);" onclick="window.history.back(); return false;" class="crm-page-back">
                    <i class="fas fa-fw fa-arrow-left"></i>
                </a>
                <span><i class="fa fa-regular fa-folder-open" style="color: #0A1F44 "></i></span>

                <?php if ($contact): ?>
                    Contact : <?= $contact->prenom . ' ' . $contact->nom ?>
                <?php else: ?>
                    Nouveau Contact
                <?php endif; ?>
            </h2>
            <?php if (!$contact && $company): ?>
                <span class="crm-page-subtitle">Pour la société :
                    <?= htmlspecialchars($company->name, ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row mt-4">
    <?php if ($isNewContact): ?>
        <!-- New Company Mode -->
        <div class="col-md-12">
            <div class="card mt-0 crm-section-card">
                <div class="card-header bg-secondary crm-card-header">
                    <h5 class="text-white">Nouveau Contact</h5>
                </div>
                <div class="card-body">
                    <?php require_once APPROOT . '/views/crm/contact/contact.php'; ?>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Edit/View Mode -->
        <div class="card col-md-2 crm-side-shell">
            <div class="row crm-side-nav" id="sidebar">
                <?php foreach ($sections as $index => $sectionData): ?>
                    <?php $sectionIconClass = htmlspecialchars((strpos($sectionData['icon'], 'fa') !== false ? $sectionData['icon'] : 'fas fa-' . $sectionData['icon']), ENT_QUOTES, 'UTF-8'); ?>
                    <div class="col-md-12 col-sm-6 col-xs-6 mt-<?= $index === array_key_first($sections) ? 4 : 1 ?>">
                        <div class="nav-item dropdown no-arrow">
                            <a type="button" class="btn btn-sm text-white text-left ml-1 nav-link dropdown-toggle crm-side-link"
                                href="#" data-section="<?= $index ?>" style="background-color: dodgerblue;">
                                <i class="<?= $sectionIconClass ?> text-white"></i>
                                <?= $sectionData['label'] ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="col-md-10">
            <?php
            $documentContext = 'contact';
            $documentContextId = $contact->idContact;
            // Mapping des sections aux fichiers de vue correspondants
            $sectionFiles = [
                'detailComp' => 'contact/contact.php',
                'company' => 'contact/listCompany.php',
                'document' => 'document/document.php',
                'lot' => 'lot/lot.php',
                'history' => 'history/history.php',
                'note' => 'note/note.php',
                'activity' => 'activity/activity.php',
                'agenda' => 'agenda/agenda.php',
                'communication' => 'communication/communication.php',
                'immeuble' => 'campagne cabinet bruno/immeuble.php',
                'arretes' => 'contact/listeArretesContact.php',
                'campagne cabinet bruno' => 'campagne cabinet bruno/campagneCb.php',
                // 'socialLink' => 'socialLink/socialLink.php',
                // 'filiation' => 'filiation/filiation.php',
            ];

            foreach ($sections as $sectionId => $sectionData):
            ?>
                <div class="card mt-0 content-section crm-section-card <?= $sectionId === 'detailComp' ? 'active' : '' ?>"
                    id="<?= $sectionId ?>">
                    <?php
                    $viewFile = $sectionFiles[$sectionId] ?? null;
                    if ($viewFile) {
                        require_once APPROOT . "/views/crm/{$viewFile}";
                    }
                    ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Modal pour Qualifier -->

    <div class="modal fade crm-lift-modal crm-modal-shell" id="qualificationModal" tabindex="-1" role="dialog"
        aria-labelledby="qualificationModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="qualificationModalLabel">Qualifier la Société</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="qualificationForm">
                        <div class="form-group">
                            <label for="qualificationLevel">Niveau de Qualification</label>
                            <select class="form-control" id="qualificationLevel" name="qualificationLevel">
                                <option value="">Sélectionner un niveau</option>
                                <option value="0">Non Qualifier</option>
                                <option value="1">Qualifier</option>
                            </select>
                        </div>

                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-primary">Enregistrer</button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (!$isNewContact): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (window.crmPersistSidebarSections) {
                window.crmPersistSidebarSections('#sidebar',
                    'crm-contact-section-<?= (int)($contact->idContact ?? 0) ?>');
            }

            const qualificationBtn = document.querySelector(
                '.btn-primary[style*="#0A1F44"], .btn-primary[style*="background-color: #0A1F44"]');
            if (qualificationBtn) {
                qualificationBtn.setAttribute('data-toggle', 'modal');
                qualificationBtn.setAttribute('data-target', '#qualificationModal');
            }
        });
    </script>
<?php endif; ?>




<script>
    // Fonction globale de sélection de société
    function selectCompany(companyId) {
        // Récupérer les éléments
        const checkbox = document.getElementById(`company_${companyId}`);
        const icon = document.getElementById(`icon_${companyId}`);

        // Inverser l'état de la case à cocher
        checkbox.checked = !checkbox.checked;

        // Mettre à jour l'icône
        if (checkbox.checked) {
            icon.classList.remove('fa-square', 'text-white', 'border');
            icon.classList.add('fa-check-square', 'text-success');
        } else {
            icon.classList.remove('fa-check-square', 'text-success');
            icon.classList.add('fa-square', 'text-white', 'border');
        }

        // Mettre à jour le bouton et les sélections
        updateSelectedCompanies();
    }

    // Fonction pour mettre à jour les sociétés sélectionnées
    function updateSelectedCompanies() {
        const selectedCheckboxes = document.querySelectorAll('input[name="selectedCompanies[]"]:checked');
        const submitButton = document.getElementById('addSelectedCompanies');
        const selectAllCheckbox = document.getElementById('selectAllCompanies');

        // Mettre à jour le texte et l'état du bouton
        const selectedCount = selectedCheckboxes.length;
        if (selectedCount > 0) {
            submitButton.disabled = false;
            submitButton.innerHTML =
                `<i class="fas fa-check mr-1"></i>Ajouter ${selectedCount} société${selectedCount > 1 ? 's' : ''} sélectionnée${selectedCount > 1 ? 's' : ''}`;
        } else {
            submitButton.disabled = true;
            submitButton.innerHTML = '<i class="fas fa-check mr-1"></i>Aucune société sélectionnée';
        }

        // Gérer l'état de la case "Tout sélectionner"
        const visibleCheckboxes = document.querySelectorAll('#companiesDataTable tbody input[name="selectedCompanies[]"]');
        const visibleSelectedCheckboxes = document.querySelectorAll(
            '#companiesDataTable tbody input[name="selectedCompanies[]"]:checked');

        if (visibleSelectedCheckboxes.length === 0) {
            selectAllCheckbox.indeterminate = false;
            selectAllCheckbox.checked = false;
        } else if (visibleSelectedCheckboxes.length === visibleCheckboxes.length) {
            selectAllCheckbox.indeterminate = false;
            selectAllCheckbox.checked = true;
        } else {
            selectAllCheckbox.indeterminate = true;
        }
    }

    // Initialisation au chargement du document
    document.addEventListener('DOMContentLoaded', function() {
        // Ajouter des écouteurs d'événements à toutes les lignes du tableau
        const companyRows = document.querySelectorAll('#companiesDataTable tbody tr');
        companyRows.forEach(row => {
            // Ajouter un écouteur sur l'icône de sélection
            const icon = row.querySelector('.company-checkbox-icon');
            icon.addEventListener('click', function() {
                const companyId = row.dataset.companyId;
                selectCompany(companyId);
            });

            // Ajouter un écouteur sur toute la ligne (sauf l'icône)
            const otherCells = row.querySelectorAll('td:not(:first-child)');
            otherCells.forEach(cell => {
                cell.addEventListener('click', function() {
                    const companyId = row.dataset.companyId;
                    selectCompany(companyId);
                });
            });
        });

        // Gestion de la sélection "Tout sélectionner"
        const selectAllCheckbox = document.getElementById('selectAllCompanies');
        selectAllCheckbox.addEventListener('change', function() {
            const isChecked = this.checked;
            const checkboxes = document.querySelectorAll(
                '#companiesDataTable tbody input[name="selectedCompanies[]"]');
            const icons = document.querySelectorAll('#companiesDataTable tbody .company-checkbox-icon');

            checkboxes.forEach((checkbox, index) => {
                checkbox.checked = isChecked;
                const icon = icons[index];

                if (isChecked) {
                    icon.classList.remove('fa-square', 'text-white', 'border');
                    icon.classList.add('fa-check-square', 'text-success');
                } else {
                    icon.classList.remove('fa-check-square', 'text-success');
                    icon.classList.add('fa-square', 'text-white', 'border');
                }
            });

            updateSelectedCompanies();
        });

        // Initialisation
        updateSelectedCompanies();
    });

    // Initialisation DataTables
    $(document).ready(function() {
        // Configuration de DataTables
        const table = $('#companiesDataTable').DataTable({
            "pageLength": 10,
            "language": {
                "sProcessing": "Traitement en cours...",
                "sSearch": "Rechercher:",
                "sLengthMenu": "Afficher _MENU_ éléments",
                "sInfo": "Affichage de l'élément _START_ à _END_ sur _TOTAL_ éléments",
                "sInfoEmpty": "Affichage de l'élément 0 à 0 sur 0 élément",
                "sInfoFiltered": "(filtré de _MAX_ éléments au total)",
                "sInfoPostFix": "",
                "sLoadingRecords": "Chargement en cours...",
                "sZeroRecords": "Aucun élément à afficher",
                "sEmptyTable": "Aucune donnée disponible dans le tableau",
                "oPaginate": {
                    "sFirst": "Premier",
                    "sPrevious": "Précédent",
                    "sNext": "Suivant",
                    "sLast": "Dernier"
                }
            },
            "columnDefs": [{
                "orderable": false,
                "targets": 0
            }],
            "drawCallback": function() {
                updateSelectedCompanies();
            }
        });

        // Gestion des événements de changement de page
        table.on('page.dt', function() {
            updateSelectedCompanies();
        });

        const openLinkExistingCompanyFromAdd = document.getElementById('openLinkExistingCompanyFromAdd');
        if (openLinkExistingCompanyFromAdd && window.jQuery) {
            openLinkExistingCompanyFromAdd.addEventListener('click', function(event) {
                event.preventDefault();
                const addModal = jQuery('#addCompanyModal');
                const existingModal = document.getElementById('linkExistingCompanyModal') || document
                    .getElementById('existingCompaniesModal');
                addModal.one('hidden.bs.modal', function() {
                    if (existingModal && window.crmEnsureModalOnTop) {
                        window.crmEnsureModalOnTop(existingModal);
                    }
                    if (existingModal) {
                        jQuery(existingModal).modal('show');
                    }
                });
                addModal.modal('hide');
            });
        }
    });
</script>