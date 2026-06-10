<?php
$active = "red";
$isNewCompany = ($data['company'] === false);
$company = $data['company'] ?? null;
$contact = $data['contact'] ?? null;
$forContactDisplay = $data['forContactDisplay'] ?? false;
$connectedUser = $data['connectedUser'] ?? null;
$idUser = $connectedUser->idUtilisateur;
$fullNameUser = $connectedUser->fullName;
$numeroAuteur = $connectedUser->numeroContact;
$metiers = $data['metiers'] ?? null;
$historique = $data['historique'] ?? [];
$campagneCbData = $data['campagneCbData'] ?? [];
$companyDisplayName = trim((string)($company->name ?? ''));


// Define sidebar sections
$sections = [
    'detailComp' => ['icon' => 'info-circle', 'label' => 'Détail'],
    'reseaux_ia' => ['icon' => 'fas fa-share-alt', 'label' => 'Réseaux'],
    'contact' => ['icon' => 'address-book', 'label' => 'Contact'],
    'communication' => ['icon' => 'fas fa-headphones', 'label' => 'Communication'],
    'document' => ['icon' => 'file', 'label' => 'Documents'],
    'note' => ['icon' => 'clipboard', 'label' => 'Notes'],
    'agenda' => ['icon' => 'calendar-alt', 'label' => 'Agenda'],
    'lot' => ['icon' => 'th-large', 'label' => 'Lots'],
    'immeuble' => ['icon' => 'fas fa-building', 'label' => 'Immeuble'],
    'activity' => ['icon' => 'tasks', 'label' => 'Tâches'],
    'history' => ['icon' => 'history', 'label' => 'Historique'],
    'arretes' => ['icon' => 'file-signature', 'label' => 'Arrêtés'],
    'campagne cabinet bruno' => ['icon' => 'fas fa-headphones', 'label' => 'Campagne Cabinet Bruno'],
    'campagne_rym_holding' => ['icon' => 'fas fa-headphones', 'label' => 'Campagne Rym Holding']
];
?>
<?php include_once APPROOT . '/views/crm/blocs/uniformCrmUi.php'; ?>

<!--- Styles -->
<style>
    #campagneModal.show,
    #addCompanyModal.show,
    #metierModal.show,
    #statusModal.show,
    #federationModal.show,
    #qualificationModal.show {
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

<div class="col-md-12">
    <div class="crm-page-title-row">
        <div>
            <h2 class="crm-page-title">
                <a href="javascript:void(0);" onclick="window.history.back(); return false;" class="crm-page-back">
                    <i class="fas fa-fw fa-arrow-left"></i>
                </a>
                <span><i class="fa fa-regular fa-folder-open" style="color: #0A1F44 "></i></span>

                <?php if ($forContactDisplay && $contact): ?>
                    Nouvelle Société
                <?php else: ?>
                    <?= $company ? "Société : $company->name" : 'Nouvelle Société' ?>
                <?php endif; ?>
            </h2>
            <?php if ($forContactDisplay && $contact): ?>
                <span class="crm-page-subtitle">Associée à :
                    <?= htmlspecialchars(trim(($contact->prenom ?? '') . ' ' . ($contact->nom ?? '')), ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>
        <div class="crm-header-actions">
            <?php if ($company): ?>
                <span class="crm-status-pill <?= $company->qualification == 1 ? 'alert-success' : 'alert-danger' ?>">
                    <?= $company->qualification == 1 ? "Fiche Qualifiée" : "Fiche Non Qualifiée" ?>
                </span>
                <button hidden type="button" class="btn btn-primary crm-btn-icon"
                    style="background-color: #0A1F44 ; border-color: #0A1F44 ;" data-toggle="modal"
                    data-target="#qualificationModal">
                    Qualifier
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>
<div class="row mt-4">
    <?php if ($isNewCompany): ?>
        <!-- New Company Mode -->
        <div class="col-md-12">
            <div class="card mt-0 crm-section-card">
                <div class="card-header bg-secondary crm-card-header">
                    <h5 class="text-white">
                        <?php if ($forContactDisplay && $contact): ?>
                            Nouvelle Société pour <?= $contact->prenom . ' ' . $contact->nom ?>
                        <?php else: ?>
                            Nouvelle Société
                        <?php endif; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <?php require_once APPROOT . '/views/crm/company/company.php'; ?>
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
            $documentContext = 'company';
            $documentContextId = $company->idCompany;
            // Mapping des sections aux fichiers de vue correspondants
            $sectionFiles = [
                'detailComp' => 'company/company.php',
                'contact' => 'company/listContact.php',
                'document' => 'document/document.php',
                'lot' => 'lot/lot.php',
                'history' => 'history/history.php',
                'note' => 'note/note.php',
                'activity' => 'activity/activity.php',
                'agenda' => 'agenda/agenda.php',
                'communication' => 'communication/communication.php',
                'immeuble' => 'campagne cabinet bruno/immeuble.php',
                'arretes' => 'company/listeArretesCompany.php',
                'campagne cabinet bruno' => 'campagne cabinet bruno/campagneCb.php',
                'reseaux_ia' => 'company/reseauxIa.php',
                'campagne_rym_holding' => 'company/campagneRymholding.php'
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

    <?php if (!$isNewCompany): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                if (window.crmPersistSidebarSections) {
                    window.crmPersistSidebarSections('#sidebar',
                        'crm-company-section-<?= (int)($company->idCompany ?? 0) ?>');
                }

                const tab = "<?= $tab ?>";

                if (tab === 'reseaux') {

                    // 1. activer le bouton sidebar
                    const btn = document.querySelector('[data-section="reseaux_ia"]');
                    if (btn) {
                        btn.click();
                    }

                    // 2. fallback (au cas où ton système de click ne trigger pas)
                    document.querySelectorAll('.content-section').forEach(el => {
                        el.classList.remove('active');
                    });

                    const section = document.getElementById('reseaux_ia');
                    if (section) {
                        section.classList.add('active');
                    }

                    // 3. optionnel : scroll smooth
                    section?.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }

                const qualificationBtn = document.querySelector(
                    '.btn-primary[style*="background-color: #0A1F44"], .btn-primary[style*="#0A1F44"]');
                if (qualificationBtn) {
                    qualificationBtn.setAttribute('data-toggle', 'modal');
                    qualificationBtn.setAttribute('data-target', '#qualificationModal');
                }
            });



            function saveQualification() {
                const qualificationLevel = document.getElementById('qualificationLevel').value;

                if (!qualificationLevel) {
                    alert('Veuillez remplir tous les champs');
                    return;
                }

                const data = {
                    contextType: 'company',
                    contextId: <?= $company ? $company->idCompany : 'null' ?>,
                    qualificationLevel: qualificationLevel,
                    idUser: <?= $idUser ?>,
                    fullNameUser: '<?= $fullNameUser ?>',
                    numeroAuteur: '<?= $numeroAuteur ?>',
                    action: 'qualifyContext'
                };

                $.ajax({
                    url: '<?= URLROOT ?>/public/json/crm/activity.php',
                    type: 'POST',
                    data: data,
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'success') {
                            $('#qualificationModal').modal('hide');
                            alert('Société qualifiée avec succès');
                            location.reload();
                        } else {
                            alert('Erreur : ' + response.message);
                        }
                    },
                    error: function(response) {
                        console.log('Erreur lors de la qualification:');
                        console.log(response);
                    }
                });
            }
        </script>
    <?php endif; ?>