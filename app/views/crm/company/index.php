<?php
$active = "red";
$isNewCompany = ($data['company'] === false);
$company = $data['company'] ?? null;

// Define sidebar sections
$sections = [
    'detailComp' => ['icon' => 'info-circle', 'label' => 'Détail'],
    'contact' => ['icon' => 'address-book', 'label' => 'Contact'],
    'document' => ['icon' => 'file', 'label' => 'Documents'],
    'history' => ['icon' => 'history', 'label' => 'Historique'],
    'note' => ['icon' => 'clipboard', 'label' => 'Notes']
];
?>

<!--- Styles -->
<style>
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

<div class="col-md-6">
    <h2>
        <button onclick="document.location.href='<?= URLROOT; ?>/companyGroup/indexSociete'">
            <i class="fas fa-fw fa-arrow-left" style="color: #0A1F44 "></i>
        </button>
        <span><i class="fa fa-regular fa-folder-open" style="color: #0A1F44 "></i></span>
        <?= $company ? "Société : $company->name" : 'Société' ?>
    </h2>
</div>

<div class="row mt-4">
    <?php if ($isNewCompany): ?>
        <!-- New Company Mode -->
        <div class="col-md-12">
            <div class="card mt-0">
                <div class="card-header bg-secondary">
                    <h5 class="text-white">Nouvelle Société</h5>
                </div>
                <div class="card-body">
                    <?php require_once APPROOT . '/views/crm/companyGroup/companyForm.php'; ?>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Edit/View Mode -->
        <div class="card col-md-2">
            <div class="row" id="sidebar">
                <?php foreach ($sections as $index => $sectionData): ?>
                    <div class="col-md-12 col-sm-6 col-xs-6 mt-<?= $index === array_key_first($sections) ? 4 : 1 ?>">
                        <div class="nav-item dropdown no-arrow">
                            <a type="button" class="btn btn-sm text-white text-left ml-1 nav-link dropdown-toggle"
                                href="#"
                                data-section="<?= $index ?>"
                                style="background-color: dodgerblue;">
                                <i class="fas fa-<?= $sectionData['icon'] ?> text-white"></i>
                                <?= $sectionData['label'] ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="col-md-10">
            <?php
            // Mapping des sections aux fichiers de vue correspondants
            $sectionFiles = [
                'detailComp' => 'companyForm.php',
                'contact' => 'contact.php',
                'document' => 'document.php',
                'history' => 'historique.php',
                'note' => 'note.php'
            ];

            foreach ($sections as $sectionId => $sectionData):
            ?>
                <div class="card mt-0 content-section <?= $sectionId === 'detailComp' ? 'active' : '' ?>" id="<?= $sectionId ?>">
                    <?php
                    $viewFile = $sectionFiles[$sectionId] ?? null;
                    if ($viewFile) {
                        require_once APPROOT . "/views/crm/companyGroup/{$viewFile}";
                    }
                    ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if (!$isNewCompany): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const navLinks = document.querySelectorAll('[data-section]');
            const sections = document.querySelectorAll('.content-section');

            navLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();

                    // Remove 'active' from all links and sections
                    navLinks.forEach(l => l.classList.remove('active'));
                    sections.forEach(section => section.classList.remove('active'));

                    // Add 'active' to clicked link and corresponding section
                    this.classList.add('active');
                    document.getElementById(this.getAttribute('data-section')).classList.add('active');
                });
            });
        });
    </script>
<?php endif; ?>


<!-- Modal note -->
<?php
include_once dirname(__FILE__) . '/../../blocs/boitesModal.php';
?>