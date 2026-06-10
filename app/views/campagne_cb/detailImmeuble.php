<?php
$immeuble = $data['immeuble'] ?? null;
$hasImmeuble = !empty($immeuble);
$interetTotal = $data['interetTotal'] ?? 0;

$teleoperateur = $hasImmeuble && isset($immeuble->teleoperateur) ? $immeuble->teleoperateur : null;
$teleoperateurNom = '';
if ($teleoperateur && (isset($teleoperateur->prenomContact) || isset($teleoperateur->nomContact))) {
    $teleoperateurNom = trim(($teleoperateur->prenomContact ?? '') . ' ' . ($teleoperateur->nomContact ?? ''));
}

$sidebarSections = [
    'identite' => ['icon' => 'info-circle', 'label' => 'Identité immeuble'],
    'Copros' => ['icon' => 'building', 'label' => 'Copros'],
    'communication' => ['icon' => 'comments', 'label' => 'Communication'],
    'history' => ['icon' => 'history', 'label' => 'Historique'],
    'ricView' => ['icon' => 'file-alt', 'label' => 'Voir RIC'],
    'document' => ['icon' => 'file', 'label' => 'Documents'],
    'lot' => ['icon' => 'list-ul', 'label' => 'Lots'],
    'reunion' => ['icon' => 'calendar-alt', 'label' => 'Réunions statistiques'],
    'arretes' => ['icon' => 'file-signature', 'label' => 'Voir Arrêtés'],
];

$sections = [
    'identite' => $sidebarSections['identite'],
];

$sectionFields = [
    'identite' => [
        ['label' => 'Numéro immeuble', 'name' => 'numeroImmeuble', 'value' => $immeuble->numeroImmeuble ?? ''],
        ['label' => 'Nom immeuble syndical', 'name' => 'nomImmeubleSyndic', 'value' => $immeuble->nomImmeubleSyndic ?? ''],
        ['label' => 'Téléopérateur', 'name' => 'idTeleoperateur', 'value' => $immeuble->idTeleoperateur ?? '', 'type' => 'teleoperateur'],
        ['label' => 'Nombre de lots', 'name' => 'nbLots', 'value' => $immeuble->nbLots ?? '', 'type' => 'number'],
        ['label' => 'Mandat en cours', 'name' => 'mandatEnCours', 'value' => $immeuble->mandatEnCours ?? ''],
        ['label' => 'Status campagne CB', 'name' => 'statusCampagneCB', 'value' => $immeuble->statusCampagneCB ?? '', 'type' => 'status'],
        ['label' => 'Département', 'name' => 'departement', 'value' => $immeuble->departement ?? ''],
        ['label' => 'Adresse', 'name' => 'adresse', 'value' => $immeuble->adresse ?? '', 'type' => 'textarea'],
        ['label' => 'Ville', 'name' => 'ville', 'value' => $immeuble->ville ?? ''],
        ['label' => 'Code postal', 'name' => 'codePostal', 'value' => $immeuble->codePostal ?? ''],
        ['label' => "Numéro d'immatriculation", 'name' => 'numeroImmatriculation', 'value' => $immeuble->numeroImmatriculation ?? ''],
        ['label' => 'Latitude', 'name' => 'latitude', 'value' => $immeuble->latitude ?? '', 'type' => 'number', 'step' => 'any'],
        ['label' => 'Longitude', 'name' => 'longitude', 'value' => $immeuble->longitude ?? '', 'type' => 'number', 'step' => 'any'],
    ],
];

$renderValue = function ($value) {
    if ($value === null) {
        return '';
    }
    return htmlspecialchars(trim((string) $value), ENT_QUOTES, 'UTF-8');
};
?>
<?php include_once APPROOT . '/views/crm/blocs/uniformCrmUi.php'; ?>
<link rel="stylesheet" href="<?= URLROOT ?>/public/css/arrete-detail-ui.css">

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

    .detail-card {
        border: 1px solid #dee2e6;
        border-radius: 0.35rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        margin-bottom: 1.5rem;
    }

    .detail-card .card-header {
        background-color: #0A1F44;
        color: #fff;
        font-weight: 600;
    }

    .detail-form .form-group label {
        font-weight: 600;
        color: #495057;
    }

    .detail-form .form-control,
    .detail-form textarea {
        border-radius: 0.25rem;
        border: 1px solid #ced4da;
        box-shadow: none;
    }

    .detail-form .btn-save {
        background-color: #0A1F44;
        border-color: #0A1F44;
        color: #fff;
        min-width: 200px;
    }

    .detail-form .btn-save:hover {
        background-color: #06122b;
        border-color: #06122b;
    }

    .large-table-container-companies,
    .large-table-container-contacts,
    .large-table-container-tous,
    .large-table-container-dynamic,
    .large-table-container-locataires,
    .large-table-container-all-occupants {
        overflow-x: auto;
    }

    .large-table-fake-top-scroll-container-companies,
    .large-table-fake-top-scroll-container-contacts,
    .large-table-fake-top-scroll-container-tous,
    .large-table-fake-top-scroll-container-dynamic,
    .large-table-fake-top-scroll-container-locataires,
    .large-table-fake-top-scroll-container-all-occupants {
        max-height: 20px;
        overflow-x: auto;
    }

    #filtreTabs .nav-link {
        color: #495057;
        font-weight: 500;
    }

    #filtreTabs .nav-link.active {
        background-color: #0A1F44;
        color: #fff;
        border-color: #0A1F44;
    }

    #filtreTabs .nav-link:hover {
        border-color: #0A1F44;
        color: #0A1F44;
    }

    .nav-tabs .nav-link {
        color: #495057;
        font-weight: 600;
    }

    .nav-tabs .nav-link.active {
        background-color: #0A1F44;
        color: #fff;
        border-color: #0A1F44;
    }

    .nav-tabs .nav-link:hover {
        border-color: #0A1F44;
        color: #0A1F44;
    }

    .accordion .card-header {
        background-color: #0A1F44;
        color: #fff;
        border: none;
    }

    .accordion .btn-link {
        color: #fff;
        font-weight: 600;
    }

    .accordion .btn-link:hover {
        color: #fff;
        text-decoration: none;
    }

    .accordion .btn-link:focus {
        box-shadow: none;
    }

    .accordion .card {
        border: 1px solid #dee2e6;
        border-radius: 0.35rem;
    }

    .accordion .card-body {
        background-color: #fff;
    }

    .field-item {
        padding: 0.5rem 0;
    }

    .field-item label {
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .field-value {
        font-size: 1rem;
        color: #212529;
        word-wrap: break-word;
    }

    .clickable-row {
        cursor: pointer;
        transition: background-color 0.15s ease-in-out;
    }

    .clickable-row:hover {
        background-color: #e9ecef;
    }

    /* Style pour la section historique */
    #history .bg-secondary {
        background-color: #0A1F44 !important;
    }

    /* ===== Amélioration design détail immeuble ===== */
    #sidebar .nav-link.dropdown-toggle {
        width: 100%;
        border-radius: 14px;
        background: #eef3fb !important;
        color: #0A1F44 !important;
        border: 1px solid #d8e2f1;
        box-shadow: none;
        font-weight: 600;
        transition: all .2s ease;
    }

    #sidebar .nav-link.dropdown-toggle:hover {
        background: #dfe9f8 !important;
        transform: translateY(-1px);
    }

    #sidebar .nav-link.dropdown-toggle.active {
        background: linear-gradient(135deg, #0A1F44 0%, #16386d 100%) !important;
        color: #fff !important;
        border-color: #0A1F44;
        box-shadow: 0 10px 18px rgba(10, 31, 68, 0.18);
    }

    #sidebar .nav-link.dropdown-toggle i {
        width: 18px;
        text-align: center;
    }

    .detail-card {
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 10px 24px rgba(10, 31, 68, 0.08);
        border: 1px solid #dfe6f1;
    }

    .detail-card .card-header {
        border-bottom: none;
        background: linear-gradient(135deg, #0A1F44 0%, #16386d 100%) !important;
    }

    .detail-form .form-control,
    .detail-form textarea,
    .detail-form select {
        border-radius: 12px;
        border: 1px solid #d3dbe7;
        min-height: 44px;
    }

    .detail-form .form-control:focus,
    .detail-form textarea:focus,
    .detail-form select:focus {
        border-color: #0A1F44;
        box-shadow: 0 0 0 0.15rem rgba(10, 31, 68, 0.12);
    }

    .detail-form .btn-save {
        border-radius: 999px;
        padding: 10px 22px;
        box-shadow: 0 10px 18px rgba(10, 31, 68, 0.18);
    }

    #mainTabs .nav-link,
    #immeubleTabs .nav-link,
    #filtreTabs .nav-link,
    #locatairesTabs .nav-link,
    #prospecteSubTabs .nav-link {
        border-radius: 12px 12px 0 0;
        font-weight: 600;
    }

    #mainTabs .nav-link.active,
    #immeubleTabs .nav-link.active,
    #filtreTabs .nav-link.active,
    #locatairesTabs .nav-link.active,
    #prospecteSubTabs .nav-link.active {
        background-color: #0A1F44 !important;
        border-color: #0A1F44 !important;
        color: #fff !important;
    }

    #tableDynamic_wrapper,
    #tableLocataires_wrapper,
    #tableAllOccupants_wrapper,
    #tableArretes_wrapper,
    #tableLots_wrapper {
        padding-top: 5px;
    }

    #tableDynamic tbody tr:hover,
    #tableLocataires tbody tr:hover,
    #tableAllOccupants tbody tr:hover,
    #tableArretes tbody tr:hover,
    #tableLots tbody tr:hover {
        background: #f5f8fd;
    }

    .imm-summary-card {
        background: linear-gradient(135deg, #ffffff 0%, #f7faff 100%);
        border: 1px solid #dbe5f1;
        border-radius: 18px;
        padding: 24px;
        box-shadow: 0 10px 24px rgba(10, 31, 68, 0.06);
        margin-bottom: 22px;
    }

    .imm-summary-kicker {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #6b7a90;
        margin-bottom: 8px;
    }

    .imm-summary-title {
        font-size: 28px;
        line-height: 1.15;
        font-weight: 700;
        color: #0A1F44;
        margin-bottom: 8px;
    }

    .imm-summary-address {
        font-size: 15px;
        color: #4f5d73;
        display: flex;
        align-items: flex-start;
        gap: 8px;
        margin-bottom: 18px;
    }

    .imm-summary-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    .imm-meta-chip {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 14px;
        border-radius: 999px;
        background: #fff;
        border: 1px solid #dbe5f1;
        font-size: 13px;
        font-weight: 600;
        color: #24344d;
    }

    .imm-status-pill {
        display: inline-flex;
        align-items: center;
        padding: 8px 14px;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 700;
    }

    .imm-action-buttons {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        justify-content: flex-end;
        align-items: center;
    }

    .imm-btn-main {
        border-radius: 999px;
        font-weight: 600;
        padding: 10px 18px;
    }

    .imm-form-card {
        border: 1px solid #dbe5f1;
        border-radius: 18px;
        overflow: hidden;
        box-shadow: 0 10px 24px rgba(10, 31, 68, 0.05);
        margin-bottom: 20px;
    }

    .imm-form-card-header {
        background: linear-gradient(135deg, #0A1F44 0%, #16386d 100%);
        color: #fff;
        font-weight: 700;
        font-size: 15px;
        padding: 14px 18px;
        border-bottom: none;
    }

    .imm-form-card .card-body {
        padding: 20px;
        background: #fff;
    }

    .imm-field {
        margin-bottom: 18px;
    }

    .imm-field label {
        display: block;
        margin-bottom: 6px;
        font-size: 12px;
        font-weight: 700;
        color: #6c7a8f;
        text-transform: uppercase;
        letter-spacing: .6px;
    }

    .imm-field .form-control,
    .imm-field textarea,
    .imm-field select {
        min-height: 44px;
        border-radius: 12px;
        border: 1px solid #d7dee8;
        box-shadow: none !important;
        font-size: 14px;
        color: #24344d;
    }

    .imm-field textarea.form-control {
        min-height: 110px;
        resize: vertical;
    }

    .imm-field .form-control:focus,
    .imm-field textarea:focus,
    .imm-field select:focus {
        border-color: #0A1F44;
    }

    .imm-map-wrap {
        border-radius: 14px;
        overflow: hidden;
        border: 1px solid #dbe5f1;
        background: #f7f9fc;
    }

    .imm-map-empty {
        padding: 35px 20px;
        text-align: center;
        color: #7b8798;
        font-size: 14px;
    }

    .imm-map-empty i {
        font-size: 28px;
        color: #0A1F44;
        opacity: .25;
        margin-bottom: 10px;
        display: block;
    }

    .imm-save-wrap {
        display: flex;
        justify-content: flex-end;
        margin-top: 8px;
    }

    .imm-save-btn {
        background: #0A1F44;
        border-color: #0A1F44;
        color: #fff;
        min-width: 240px;
        border-radius: 999px;
        font-weight: 700;
        padding: 12px 20px;
    }

    .imm-save-btn:hover {
        background: #06122b;
        border-color: #06122b;
        color: #fff;
    }

    @media (max-width: 991px) {
        .imm-summary-title {
            font-size: 22px;
        }

        .imm-action-buttons {
            justify-content: flex-start;
            margin-top: 16px;
        }
    }

    /* ===== Harmonisation CRM immeuble ===== */
    .imm-page-shell .content-section {
        display: none;
    }

    .imm-page-shell .content-section.active {
        display: block;
    }

    .imm-page-shell .content-section:not(#identite) {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 1rem;
        box-shadow: 0 14px 32px rgba(15, 23, 42, 0.08);
        padding: 1.25rem;
    }

    .imm-page-shell .content-section#identite {
        background: transparent;
        border: 0;
        box-shadow: none;
        padding: 0;
    }

    .imm-sidebar-shell {
        min-height: 100%;
    }

    .imm-interest-card {
        min-width: 320px;
        max-width: 420px;
        background: linear-gradient(135deg, #ffffff 0%, #f8fbff 100%);
        border: 1px solid #dbe5f1;
        border-radius: 1rem;
        box-shadow: 0 14px 32px rgba(15, 23, 42, 0.08);
        padding: 1rem 1.1rem;
    }

    .imm-interest-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.85rem;
        margin-bottom: 0.75rem;
    }

    .imm-interest-kicker {
        font-size: 11px;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #64748b;
        font-weight: 700;
        margin-bottom: 0.25rem;
    }

    .imm-interest-value {
        font-size: 2rem;
        font-weight: 800;
        line-height: 1;
        color: #0A1F44;
    }

    .imm-interest-value small {
        font-size: 1rem;
        font-weight: 700;
        color: #64748b;
        margin-left: 0.2rem;
    }

    .imm-interest-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        white-space: nowrap;
        border-radius: 999px;
        font-size: 0.84rem;
        font-weight: 800;
        padding: 0.48rem 0.9rem;
    }

    .imm-interest-badge.success {
        background: #dcfce7;
        color: #166534;
    }

    .imm-interest-badge.warning {
        background: #fef3c7;
        color: #92400e;
    }

    .imm-interest-badge.danger {
        background: #fee2e2;
        color: #b91c1c;
    }

    .imm-interest-bar {
        height: 12px;
        border-radius: 999px;
        background: #e8eef8;
        overflow: hidden;
    }

    .imm-interest-bar span {
        display: block;
        height: 100%;
        border-radius: 999px;
    }

    .imm-interest-scale {
        display: flex;
        justify-content: space-between;
        margin-top: 0.45rem;
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
    }

    .imm-summary-card {
        border-radius: 1rem;
        box-shadow: 0 14px 32px rgba(15, 23, 42, 0.08);
    }

    .imm-summary-title {
        font-size: 30px;
    }

    .imm-summary-address {
        margin-bottom: 14px;
    }

    .imm-form-card {
        border-radius: 1rem;
        box-shadow: 0 14px 32px rgba(15, 23, 42, 0.08);
    }

    .imm-form-card-header {
        font-size: 0.96rem;
        letter-spacing: 0.01em;
    }

    .imm-map-wrap {
        min-height: 320px;
        background: #eef4ff;
    }

    .imm-streetview-frame {
        width: 100%;
        height: 320px;
        border: 0;
        display: block;
        background: #eef4ff;
    }

    .imm-address-helper {
        display: block;
        font-size: 12px;
        color: #64748b;
        margin-top: 0.45rem;
    }

    .imm-copro-summary-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 12px;
        margin-bottom: 1rem;
    }

    .imm-copro-summary-card {
        border: 1px solid #dbe5f1;
        border-radius: 1rem;
        background: linear-gradient(135deg, #ffffff 0%, #f8fbff 100%);
        box-shadow: 0 10px 24px rgba(10, 31, 68, 0.06);
        padding: 1rem;
    }

    .imm-copro-summary-label {
        font-size: 11px;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #64748b;
        font-weight: 800;
        margin-bottom: 0.35rem;
    }

    .imm-copro-summary-value {
        font-size: 1.8rem;
        line-height: 1;
        color: #0A1F44;
        font-weight: 800;
        margin-bottom: 0.35rem;
    }

    .imm-copro-summary-help {
        font-size: 13px;
        color: #64748b;
    }

    #mainTabs,
    #immeubleTabs,
    #filtreTabs,
    #prospecteSubTabs,
    #locatairesTabs {
        border-bottom: 0;
        gap: 8px;
        flex-wrap: wrap;
    }

    #mainTabs .nav-link,
    #immeubleTabs .nav-link,
    #filtreTabs .nav-link,
    #prospecteSubTabs .nav-link,
    #locatairesTabs .nav-link {
        border-radius: 999px !important;
        border: 1px solid #dbe5f1 !important;
        background: #f8fafc;
        color: #0A1F44 !important;
        padding: 0.65rem 1rem;
        margin-bottom: 0.25rem;
    }

    #mainTabs .nav-link.active,
    #immeubleTabs .nav-link.active,
    #filtreTabs .nav-link.active,
    #prospecteSubTabs .nav-link.active,
    #locatairesTabs .nav-link.active {
        background: linear-gradient(135deg, #0A1F44 0%, #214f93 100%) !important;
        color: #ffffff !important;
        border-color: #0A1F44 !important;
    }

    #tableDynamic thead th,
    #tableLocataires thead th,
    #tableAllOccupants thead th,
    #tableArretes thead th,
    #tableLots thead th {
        background: #f8fafc;
        color: #0A1F44;
        font-weight: 800;
        white-space: nowrap;
        border-bottom: 1px solid #dbe5f1;
    }

    #tableDynamic tbody td,
    #tableLocataires tbody td,
    #tableAllOccupants tbody td {
        vertical-align: top;
    }

    .imm-row-index {
        color: #64748b;
        font-weight: 700;
        white-space: nowrap;
    }

    .imm-type-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 0.35rem 0.7rem;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 800;
        white-space: nowrap;
    }

    .imm-type-pill.company {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .imm-type-pill.contact {
        background: #dcfce7;
        color: #15803d;
    }

    .imm-copro-primary {
        color: #0A1F44;
        font-weight: 800;
        line-height: 1.25;
    }

    .imm-copro-secondary {
        color: #64748b;
        font-size: 12px;
        line-height: 1.35;
        margin-top: 0.25rem;
    }

    .imm-copro-meta-line {
        display: flex;
        align-items: flex-start;
        gap: 7px;
        margin-bottom: 0.3rem;
        color: #334155;
        font-size: 13px;
        line-height: 1.35;
    }

    .imm-copro-meta-line i {
        width: 14px;
        text-align: center;
        color: #0A1F44;
        margin-top: 2px;
    }

    .imm-copro-soft {
        display: inline-flex;
        align-items: center;
        padding: 0.28rem 0.55rem;
        border-radius: 999px;
        background: #eef4ff;
        color: #0A1F44;
        font-size: 12px;
        font-weight: 700;
        margin-top: 0.3rem;
    }

    .imm-action-group {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
        justify-content: flex-end;
    }

    .imm-table-card .card-header {
        background: linear-gradient(135deg, #0A1F44 0%, #214f93 100%) !important;
        border-bottom: 0;
    }

    .imm-table-empty {
        padding: 1rem;
        text-align: center;
        color: #64748b;
    }

    .imm-copro-toolbar-card {
        border: 1px solid #dbe5f1;
        border-radius: 1rem;
        background: linear-gradient(135deg, #ffffff 0%, #f8fbff 100%);
        box-shadow: 0 10px 24px rgba(10, 31, 68, 0.05);
        padding: 1rem 1.1rem;
        margin-top: 0.75rem;
        margin-bottom: 1rem;
    }

    .imm-copro-toolbar-row {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        align-items: flex-end;
        justify-content: space-between;
    }

    .imm-copro-toolbar-col {
        display: flex;
        flex-direction: column;
        gap: 0.55rem;
        flex: 1 1 300px;
        min-width: 260px;
    }

    .imm-toolbar-label {
        font-size: 11px;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #64748b;
        font-weight: 800;
    }

    .imm-segmented-group {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .imm-segmented-group .btn {
        border-radius: 999px !important;
        border: 1px solid #dbe5f1;
        background: #f8fafc;
        color: #0A1F44;
        font-weight: 700;
        box-shadow: none;
        padding: 0.6rem 0.95rem;
    }

    .imm-segmented-group .btn:hover {
        background: #eef4ff;
        color: #0A1F44;
    }

    .imm-segmented-group .btn.active {
        background: linear-gradient(135deg, #0A1F44 0%, #214f93 100%) !important;
        color: #ffffff !important;
        border-color: #0A1F44 !important;
    }

    .imm-segmented-group .btn .badge {
        font-size: 11px;
    }

    .imm-copro-filter-row {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
    }

    .imm-copro-filter-row .form-control {
        min-width: 250px;
        max-width: 340px;
        border-radius: 999px;
        border: 1px solid #d3dbe7;
        min-height: 40px;
    }

    .imm-copro-filter-summary {
        margin-top: 0.9rem;
        padding-top: 0.9rem;
        border-top: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        color: #64748b;
        font-size: 13px;
    }

    .imm-copro-filter-summary strong {
        color: #0A1F44;
    }

    .imm-copro-table-help {
        color: #64748b;
        font-size: 13px;
        margin-bottom: 0.75rem;
    }

    .imm-icon-btn {
        width: 34px;
        height: 34px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
    }

    @media (max-width: 991px) {
        .imm-interest-card {
            min-width: 100%;
            max-width: 100%;
        }

        .imm-interest-head {
            flex-direction: column;
            align-items: flex-start;
        }

        .imm-summary-title {
            font-size: 24px;
        }

        .imm-action-group {
            justify-content: flex-start;
        }
    }

    /* ── Rendu texte intégral arrêté ── */
    .arrete-block {
        padding: 6px 10px;
        border-radius: 4px;
        font-size: 0.88rem;
        line-height: 1.65;
    }

    .arrete-block-icon {
        display: inline-block;
        width: 20px;
        text-align: center;
        margin-right: 4px;
        font-size: 0.75rem;
        opacity: 0.6;
    }

    .arrete-section-vu {
        background: #f8f9fa;
        border-left: 3px solid #adb5bd;
        color: #495057;
    }

    .arrete-section-considerant {
        background: #eaf2f8;
        border-left: 3px solid #2980b9;
        color: #1a3c5e;
    }

    .arrete-section-arrete {
        background: #e8f5e9;
        border-left: 3px solid #27ae60;
        color: #1b5e20;
        font-weight: 600;
    }

    .arrete-section-article {
        background: #f0faf4;
        border-left: 4px solid #27ae60;
        color: #1a3c2e;
        padding: 8px 12px;
    }

    .arrete-article-title {
        font-size: 0.9rem;
        font-weight: 700;
        margin-bottom: 4px;
        color: #1b5e20;
    }

    .arrete-section-annexe {
        background: #fafaf8;
        border-left: 3px solid #a9794e;
        color: #4a3b2a;
    }

    .arrete-section-signataire {
        background: #faf5ff;
        border-left: 3px solid #8e44ad;
        color: #4a235a;
        font-style: italic;
    }

    .arrete-list {
        font-size: 0.88rem;
        line-height: 1.6;
        margin-top: 4px;
        margin-bottom: 2px;
    }

    .arrete-list li {
        margin-bottom: 3px;
    }

    .arrete-texte-integral::-webkit-scrollbar {
        width: 6px;
    }

    .arrete-texte-integral::-webkit-scrollbar-thumb {
        background: #bdc3c7;
        border-radius: 3px;
    }

    .arrete-texte-integral::-webkit-scrollbar-track {
        background: transparent;
    }
</style>

<?php
$interestPercent = max(0, min(100, (float)$interetTotal));
if ($interetTotal >= 50) {
    $interestTone = 'success';
    $interestLabel = 'Excellent';
    $interestFill = 'linear-gradient(90deg, #16a34a 0%, #22c55e 100%)';
} elseif ($interetTotal >= 25) {
    $interestTone = 'warning';
    $interestLabel = 'Bon';
    $interestFill = 'linear-gradient(90deg, #d97706 0%, #f59e0b 100%)';
} else {
    $interestTone = 'danger';
    $interestLabel = 'À renforcer';
    $interestFill = 'linear-gradient(90deg, #dc2626 0%, #ef4444 100%)';
}
$immeubleHeaderSubtitle = trim(implode(' • ', array_filter([
    trim((string)($immeuble->adresse ?? '')),
    trim((string)(($immeuble->codePostal ?? '') . ' ' . ($immeuble->ville ?? '')))
])));
?>

<div class="col-md-12">
    <div class="crm-page-title-row">
        <div>
            <h2 class="crm-page-title">
                <a href="javascript:void(0);" onclick="window.history.back(); return false;" class="crm-page-back">
                    <i class="fas fa-fw fa-arrow-left"></i>
                </a>
                <span><i class="fa fa-regular fa-building" style="color: #0A1F44"></i></span>
                <?php if ($hasImmeuble): ?>
                    Immeuble : <?= htmlspecialchars($immeuble->nomImmeubleSyndic ?? 'Sans nom', ENT_QUOTES, 'UTF-8') ?>
                <?php else: ?>
                    Immeuble introuvable
                <?php endif; ?>
            </h2>
            <?php if ($hasImmeuble): ?>
                <span class="crm-page-subtitle">
                    <?= $immeubleHeaderSubtitle !== '' ? htmlspecialchars($immeubleHeaderSubtitle, ENT_QUOTES, 'UTF-8') : 'Fiche immeuble CRM / Campagne Cabinet Bruno' ?>
                </span>
            <?php endif; ?>
        </div>

        <?php if ($hasImmeuble): ?>
            <div class="imm-interest-card">
                <div class="imm-interest-head">
                    <div>
                        <div class="imm-interest-kicker">Score d'intérêt</div>
                        <div class="imm-interest-value">
                            <?= number_format($interetTotal, 2, ',', ' ') ?><small>%</small>
                        </div>
                    </div>
                    <span class="imm-interest-badge <?= $interestTone ?>">
                        <?= htmlspecialchars($interestLabel, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>
                <div class="imm-interest-bar">
                    <span
                        style="width: <?= htmlspecialchars((string)$interestPercent, ENT_QUOTES, 'UTF-8') ?>%; background: <?= htmlspecialchars($interestFill, ENT_QUOTES, 'UTF-8') ?>;"></span>
                </div>
                <div class="imm-interest-scale">
                    <span>Faible</span>
                    <span>Moyen</span>
                    <span>Fort</span>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (!$hasImmeuble): ?>
    <div class="alert alert-warning mt-4">
        L'immeuble demandé est introuvable ou a été supprimé.
    </div>
<?php else: ?>
    <div class="container-fluid px-0 imm-page-shell">
        <div class="row mt-4">
            <!-- Sidebar -->
            <div class="card col-md-2 crm-side-shell imm-sidebar-shell">
                <div class="row crm-side-nav" id="sidebar">
                    <?php foreach ($sidebarSections as $index => $sectionData): ?>
                        <div class="col-md-12 col-sm-6 col-xs-6 mt-<?= $index === array_key_first($sidebarSections) ? 4 : 1 ?>">
                            <div class="nav-item dropdown no-arrow">
                                <a type="button"
                                    class="btn btn-sm text-white text-left ml-1 nav-link dropdown-toggle crm-side-link <?= $index === array_key_first($sidebarSections) ? 'active' : '' ?>"
                                    href="#" data-section="<?= $index ?>">
                                    <i class="fas fa-<?= $sectionData['icon'] ?> text-white"></i>
                                    <?= $sectionData['label'] ?>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Contenu principal -->
            <div class="col-md-10">
                <?php
                $documentContext = 'immeuble';
                $documentContextId = $hasImmeuble ? ($immeuble->idImmeuble ?? 0) : 0;
                ?>
                <!-- Section Identité -->
                <div class="content-section active" id="identite">
                    <?php
                    $adressePrincipale = trim((string)($immeuble->adresse ?? ''));
                    $adresseComplement1 = trim((string)($immeuble->adresse2 ?? ''));
                    $adresseComplement2 = trim((string)($immeuble->adresse3 ?? ''));
                    $codePostalValue = trim((string)($immeuble->codePostal ?? ''));
                    $villeValue = trim((string)($immeuble->ville ?? ''));
                    $departementValue = trim((string)($immeuble->departement ?? ''));
                    $regionValue = trim((string)($immeuble->region ?? ''));
                    $streetQuery = trim(implode(' ', array_filter([
                        $adressePrincipale,
                        $codePostalValue,
                        $villeValue
                    ])));

                    $hasCoords = !empty($immeuble->latitude) && !empty($immeuble->longitude);

                    $streetViewEmbedUrl = '';
                    if ($hasCoords) {
                        $streetViewEmbedUrl = 'https://maps.google.com/maps?q=&layer=c&cbll=' . rawurlencode(trim($immeuble->latitude . ',' . $immeuble->longitude)) . '&cbp=11,0,0,0,0&output=svembed';
                    } elseif ($streetQuery !== '') {
                        $streetViewEmbedUrl = 'https://maps.google.com/maps?q=' . rawurlencode($streetQuery) . '&layer=c&output=svembed';
                    }

                    $streetViewUrl = $hasCoords
                        ? 'https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=' . rawurlencode(trim($immeuble->latitude . ',' . $immeuble->longitude))
                        : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($streetQuery);

                    $statusMap = [
                        '0' => ['label' => 'En attente', 'bg' => '#fee2e2', 'color' => '#991b1b'],
                        '1' => ['label' => 'Prospection active', 'bg' => '#dcfce7', 'color' => '#166534'],
                        '2' => ['label' => 'Préparation des votes', 'bg' => '#fef3c7', 'color' => '#92400e'],
                        '3' => ['label' => 'Réunion validée', 'bg' => '#dbeafe', 'color' => '#1d4ed8'],
                        '4' => ['label' => 'Réunion terminée', 'bg' => '#e5e7eb', 'color' => '#374151'],
                    ];

                    $statusCurrent = $statusMap[(string)($immeuble->statusCampagneCB ?? '')] ?? [
                        'label' => 'Non défini',
                        'bg' => '#f3f4f6',
                        'color' => '#4b5563'
                    ];

                    $teleopDisplay = !empty($teleoperateurNom) ? $teleoperateurNom : 'Non affecté';
                    ?>

                    <div class="imm-summary-card">
                        <div class="row align-items-start">
                            <div class="col-lg-8">
                                <div class="imm-summary-kicker">Fiche immeuble</div>
                                <div class="imm-summary-title">
                                    <?= htmlspecialchars($immeuble->nomImmeubleSyndic ?? 'Immeuble sans nom', ENT_QUOTES, 'UTF-8') ?>
                                </div>

                                <div class="imm-summary-address">
                                    <i class="fas fa-map-marker-alt" style="margin-top:3px;color:#0A1F44;"></i>
                                    <div>
                                        <?= htmlspecialchars($adressePrincipale, ENT_QUOTES, 'UTF-8') ?>
                                        <?php if ($adresseComplement1 !== ''): ?><br><?= htmlspecialchars($adresseComplement1, ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
                                            <?php if ($adresseComplement2 !== ''): ?><br><?= htmlspecialchars($adresseComplement2, ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
                                                <br><?= htmlspecialchars(trim($codePostalValue . ' ' . $villeValue), ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </div>

                                <div class="imm-summary-meta">
                                    <span class="imm-meta-chip">
                                        <i class="fas fa-user-headset" style="color:#0A1F44;"></i>
                                        Téléopérateur : <?= htmlspecialchars($teleopDisplay, ENT_QUOTES, 'UTF-8') ?>
                                    </span>

                                    <span class="imm-meta-chip">
                                        <i class="fas fa-door-open" style="color:#0A1F44;"></i>
                                        Lots : <?= htmlspecialchars($immeuble->nbLots ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </span>

                                    <span class="imm-meta-chip">
                                        <i class="fas fa-building" style="color:#0A1F44;"></i>
                                        Bâtiments :
                                        <?= htmlspecialchars($immeuble->nbreBatiment ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </span>

                                    <span class="imm-meta-chip">
                                        <i class="fas fa-briefcase" style="color:#0A1F44;"></i>
                                        Donneur d’ordre :
                                        <?= htmlspecialchars($immeuble->nomDO ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </span>

                                    <span class="imm-status-pill"
                                        style="background: <?= htmlspecialchars($statusCurrent['bg'], ENT_QUOTES, 'UTF-8') ?>; color: <?= htmlspecialchars($statusCurrent['color'], ENT_QUOTES, 'UTF-8') ?>;">
                                        <?= htmlspecialchars($statusCurrent['label'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </div>
                            </div>

                            <div class="col-lg-4">
                                <div class="imm-action-buttons">
                                    <a id="immeubleStreetViewButton"
                                        href="<?= htmlspecialchars($streetViewUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank"
                                        class="btn btn-primary imm-btn-main">
                                        <i class="fas fa-street-view mr-2"></i>Google Street View
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <form id="formIdentiteImmeuble" class="detail-form">
                        <input type="hidden" name="idImmeuble"
                            value="<?= htmlspecialchars($immeuble->idImmeuble ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" id="latitude" name="latitude"
                            value="<?= htmlspecialchars($immeuble->latitude ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" id="longitude" name="longitude"
                            value="<?= htmlspecialchars($immeuble->longitude ?? '', ENT_QUOTES, 'UTF-8') ?>">

                        <div class="row">
                            <div class="col-lg-7">
                                <div class="card imm-form-card">
                                    <div class="card-header imm-form-card-header">
                                        <i class="fas fa-map-marked-alt mr-2"></i>Identité & localisation
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-12 imm-field">
                                                <label for="nomImmeubleSyndic">Nom immeuble syndical</label>
                                                <input type="text" class="form-control" id="nomImmeubleSyndic"
                                                    name="nomImmeubleSyndic"
                                                    value="<?= htmlspecialchars($immeuble->nomImmeubleSyndic ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                            </div>

                                            <div class="col-md-12 imm-field">
                                                <label for="adresse">Adresse principale</label>
                                                <textarea class="form-control" id="adresse" name="adresse"
                                                    rows="2"><?= htmlspecialchars($immeuble->adresse ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                                <small class="imm-address-helper">
                                                    L’adresse est autocomplétée. La sélection met à jour la ville, le code
                                                    postal et le Street View.
                                                </small>
                                            </div>

                                            <div class="col-md-6 imm-field">
                                                <label for="adresse2">Complément d’adresse</label>
                                                <input type="text" class="form-control" id="adresse2" name="adresse2"
                                                    value="<?= htmlspecialchars($immeuble->adresse2 ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                            </div>

                                            <div class="col-md-6 imm-field">
                                                <label for="adresse3">Complément d’adresse 2</label>
                                                <input type="text" class="form-control" id="adresse3" name="adresse3"
                                                    value="<?= htmlspecialchars($immeuble->adresse3 ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                            </div>

                                            <div class="col-md-4 imm-field">
                                                <label for="codePostal">Code postal</label>
                                                <input type="text" class="form-control" id="codePostal" name="codePostal"
                                                    value="<?= htmlspecialchars($immeuble->codePostal ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                            </div>

                                            <div class="col-md-4 imm-field">
                                                <label for="ville">Ville</label>
                                                <input type="text" class="form-control" id="ville" name="ville"
                                                    value="<?= htmlspecialchars($immeuble->ville ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                            </div>

                                            <div class="col-md-4 imm-field">
                                                <label for="departement">Département</label>
                                                <input type="text" class="form-control" id="departement" name="departement"
                                                    value="<?= htmlspecialchars($immeuble->departement ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                            </div>

                                            <div class="col-md-6 imm-field">
                                                <label for="region">Région</label>
                                                <input type="text" class="form-control" id="region" name="region"
                                                    value="<?= htmlspecialchars($immeuble->region ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                            </div>

                                            <div class="col-md-6 imm-field">
                                                <label for="nomGardien">Nom gardien</label>
                                                <input type="text" class="form-control" id="nomGardien" name="nomGardien"
                                                    value="<?= htmlspecialchars($immeuble->nomGardien ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                            </div>

                                            <div class="col-md-6 imm-field">
                                                <label for="isPrivate">Visibilité</label>
                                                <select class="form-control" id="isPrivate" name="isPrivate">
                                                    <option value="0"
                                                        <?= !isset($immeuble->isPrivate) || (string)$immeuble->isPrivate === '0' ? 'selected' : '' ?>>
                                                        Public</option>
                                                    <option value="1"
                                                        <?= isset($immeuble->isPrivate) && (string)$immeuble->isPrivate === '1' ? 'selected' : '' ?>>
                                                        Privé</option>
                                                </select>
                                            </div>

                                            <div class="col-md-12 imm-field">
                                                <label for="commentaire">Commentaire global</label>
                                                <textarea class="form-control" id="commentaire" name="commentaire"
                                                    rows="4"><?= htmlspecialchars($immeuble->commentaire ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-5">
                                <div class="card imm-form-card">
                                    <div class="card-header imm-form-card-header">
                                        <i class="fas fa-sliders-h mr-2"></i>Pilotage & suivi
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-12 imm-field">
                                                <label for="idTeleoperateur">Téléopérateur</label>
                                                <select class="form-control" id="idTeleoperateur" name="idTeleoperateur"
                                                    data-current-value="<?= htmlspecialchars($immeuble->idTeleoperateur ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                    <option value="">-- Sélectionner un téléopérateur --</option>
                                                </select>
                                            </div>

                                            <div class="col-md-6 imm-field">
                                                <label for="nbLots">Nombre de lots</label>
                                                <input type="number" class="form-control" id="nbLots" name="nbLots"
                                                    value="<?= htmlspecialchars($immeuble->nbLots ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                            </div>

                                            <div class="col-md-6 imm-field">
                                                <label for="nbreBatiment">Nombre de bâtiments</label>
                                                <input type="number" class="form-control" id="nbreBatiment"
                                                    name="nbreBatiment"
                                                    value="<?= htmlspecialchars($immeuble->nbreBatiment ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                            </div>

                                            <div class="col-md-12 imm-field">
                                                <label for="nomDO">Donneur d’ordre</label>
                                                <input type="text" class="form-control" id="nomDO" name="nomDO"
                                                    value="<?= htmlspecialchars($immeuble->nomDO ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                            </div>

                                            <div class="col-md-12 imm-field">
                                                <label for="nomPCS">Président du conseil syndical (PCS)</label>
                                                <input type="text" class="form-control" id="nomPCS" name="nomPCS"
                                                    value="<?= htmlspecialchars($immeuble->nomPCS ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                            </div>

                                            <div class="col-md-6 imm-field">
                                                <label for="mandatEnCours">Mandat en cours</label>
                                                <input type="text" class="form-control" id="mandatEnCours"
                                                    name="mandatEnCours"
                                                    value="<?= htmlspecialchars($immeuble->mandatEnCours ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                            </div>

                                            <div class="col-md-6 imm-field">
                                                <label for="statusCampagneCB">Statut campagne</label>
                                                <select class="form-control" id="statusCampagneCB" name="statusCampagneCB">
                                                    <option value="0"
                                                        <?= (string)($immeuble->statusCampagneCB ?? '') === '0' ? 'selected' : '' ?>>
                                                        En attente</option>
                                                    <option value="1"
                                                        <?= (string)($immeuble->statusCampagneCB ?? '') === '1' ? 'selected' : '' ?>>
                                                        Prospection active</option>
                                                    <option value="2"
                                                        <?= (string)($immeuble->statusCampagneCB ?? '') === '2' ? 'selected' : '' ?>>
                                                        Préparation des votes</option>
                                                    <option value="3"
                                                        <?= (string)($immeuble->statusCampagneCB ?? '') === '3' ? 'selected' : '' ?>>
                                                        Réunion validée</option>
                                                    <option value="4"
                                                        <?= (string)($immeuble->statusCampagneCB ?? '') === '4' ? 'selected' : '' ?>>
                                                        Réunion terminée</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="card imm-form-card">
                                    <div class="card-header imm-form-card-header">
                                        <i class="fas fa-street-view mr-2"></i>Street View direct
                                    </div>
                                    <div class="card-body">
                                        <div id="streetViewPreviewWrap"
                                            class="imm-map-wrap<?= $streetViewEmbedUrl === '' ? ' d-none' : '' ?>">
                                            <iframe id="immeubleStreetViewFrame" class="imm-streetview-frame" loading="lazy"
                                                src="<?= htmlspecialchars($streetViewEmbedUrl !== '' ? $streetViewEmbedUrl : 'about:blank', ENT_QUOTES, 'UTF-8') ?>">
                                            </iframe>
                                        </div>

                                        <div id="streetViewEmptyState"
                                            class="imm-map-empty<?= $streetViewEmbedUrl !== '' ? ' d-none' : '' ?>">
                                            <i class="fas fa-map-marked-alt"></i>
                                            <div>Aucune adresse exploitable pour afficher Street View.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="imm-save-wrap">
                            <button type="submit" class="btn imm-save-btn">
                                <i class="fas fa-save mr-2"></i>Enregistrer les modifications
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Section Copros -->
                <div class="content-section" id="Copros">
                    <div class="row mt-5">
                        <div class="col-md-12">
                            <?php
                            $coproTotalCount = (isset($immeuble->companies) ? count($immeuble->companies) : 0) + (isset($immeuble->contacts) ? count($immeuble->contacts) : 0);
                            $coproProspecteCount = (isset($immeuble->companiesProspectes) ? count($immeuble->companiesProspectes) : 0) + (isset($immeuble->contactsProspectes) ? count($immeuble->contactsProspectes) : 0);
                            $coproNonProspecteCount = (isset($immeuble->companiesNonProspectes) ? count($immeuble->companiesNonProspectes) : 0) + (isset($immeuble->contactsNonProspectes) ? count($immeuble->contactsNonProspectes) : 0);
                            $coproCompaniesCount = isset($immeuble->companies) ? count($immeuble->companies) : 0;
                            $coproContactsCount = isset($immeuble->contacts) ? count($immeuble->contacts) : 0;
                            ?>
                            <div class="imm-copro-summary-grid">
                                <div class="imm-copro-summary-card">
                                    <div class="imm-copro-summary-label">Copropriétaires</div>
                                    <div class="imm-copro-summary-value"><?= $coproTotalCount ?></div>
                                    <div class="imm-copro-summary-help">Total des contacts et sociétés liés à l’immeuble.
                                    </div>
                                </div>
                                <div class="imm-copro-summary-card">
                                    <div class="imm-copro-summary-label">Prospectés</div>
                                    <div class="imm-copro-summary-value"><?= $coproProspecteCount ?></div>
                                    <div class="imm-copro-summary-help">Fiches déjà travaillées commercialement.</div>
                                </div>
                                <div class="imm-copro-summary-card">
                                    <div class="imm-copro-summary-label">Non prospectés</div>
                                    <div class="imm-copro-summary-value"><?= $coproNonProspecteCount ?></div>
                                    <div class="imm-copro-summary-help">À prioriser pour les prochains contacts.</div>
                                </div>
                                <div class="imm-copro-summary-card">
                                    <div class="imm-copro-summary-label">Répartition</div>
                                    <div class="imm-copro-summary-value"><?= $coproCompaniesCount ?> /
                                        <?= $coproContactsCount ?></div>
                                    <div class="imm-copro-summary-help">Sociétés / contacts copropriétaires.</div>
                                </div>
                            </div>

                            <!-- Onglets principaux : Copros, Locataires et Tous -->
                            <?php
                            $totalCoproprietaires = 0;
                            $totalLocataires = 0;
                            if ($hasImmeuble) {
                                $totalCoproprietaires += isset($immeuble->companies) ? count($immeuble->companies) : 0;
                                $totalCoproprietaires += isset($immeuble->contacts) ? count($immeuble->contacts) : 0;
                                $totalLocataires += isset($immeuble->locatairesContact) ? count($immeuble->locatairesContact) : 0;
                                $totalLocataires += isset($immeuble->locatairesCompany) ? count($immeuble->locatairesCompany) : 0;
                            }
                            $totalOccupants = $totalCoproprietaires + $totalLocataires;
                            ?>
                            <ul class="nav nav-tabs" id="mainTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link active" id="copros-tab" data-toggle="tab" href="#copros-content"
                                        role="tab" aria-controls="copros-content" aria-selected="true">
                                        <i class="fas fa-home mr-2"></i>Copropriétaires
                                        <span class="badge badge-secondary ml-2"><?= $totalCoproprietaires ?></span>
                                    </a>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link" id="locataires-tab" data-toggle="tab" href="#locataires-content"
                                        role="tab" aria-controls="locataires-content" aria-selected="false">
                                        <i class="fas fa-users mr-2"></i>Autres Occupants
                                        <span class="badge badge-secondary ml-2"><?= $totalLocataires ?></span>
                                    </a>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link" id="all-occupants-tab" data-toggle="tab"
                                        href="#all-occupants-content" role="tab" aria-controls="all-occupants-content"
                                        aria-selected="false">
                                        <i class="fas fa-layer-group mr-2"></i>Tous
                                        <span class="badge badge-secondary ml-2"><?= $totalOccupants ?></span>
                                    </a>
                                </li>
                            </ul>

                            <div class="tab-content mt-3" id="mainTabsContent">
                                <!-- Contenu onglet Copros -->
                                <div class="tab-pane fade show active" id="copros-content" role="tabpanel"
                                    aria-labelledby="copros-tab">
                                    <?php
                                    $totalCount = 0;
                                    if ($hasImmeuble) {
                                        $totalCount += isset($immeuble->companies) ? count($immeuble->companies) : 0;
                                        $totalCount += isset($immeuble->contacts) ? count($immeuble->contacts) : 0;
                                    }

                                    $countTous = $totalCount;
                                    $countProspectes = 0;
                                    if ($hasImmeuble) {
                                        $countProspectes += isset($immeuble->companiesProspectes) ? count($immeuble->companiesProspectes) : 0;
                                        $countProspectes += isset($immeuble->contactsProspectes) ? count($immeuble->contactsProspectes) : 0;
                                    }

                                    $countNonProspectes = 0;
                                    if ($hasImmeuble) {
                                        $countNonProspectes += isset($immeuble->companiesNonProspectes) ? count($immeuble->companiesNonProspectes) : 0;
                                        $countNonProspectes += isset($immeuble->contactsNonProspectes) ? count($immeuble->contactsNonProspectes) : 0;
                                    }

                                    $countChauds = 0;
                                    if ($hasImmeuble) {
                                        $countChauds += isset($immeuble->companiesChauds) ? count($immeuble->companiesChauds) : 0;
                                        $countChauds += isset($immeuble->contactsChauds) ? count($immeuble->contactsChauds) : 0;
                                    }

                                    $countFroids = 0;
                                    if ($hasImmeuble) {
                                        $countFroids += isset($immeuble->companiesFroids) ? count($immeuble->companiesFroids) : 0;
                                        $countFroids += isset($immeuble->contactsFroids) ? count($immeuble->contactsFroids) : 0;
                                    }
                                    ?>
                                    <div class="imm-copro-toolbar-card">
                                        <div class="imm-copro-toolbar-row">
                                            <div class="imm-copro-toolbar-col">
                                                <div class="imm-toolbar-label">Type de fiche</div>
                                                <div class="imm-segmented-group" id="coproTypeToolbar" role="group"
                                                    aria-label="Type de fiche copropriétaire">
                                                    <button type="button" class="btn active" data-type="tous">
                                                        <i class="fas fa-list mr-2"></i>Tous
                                                        <span class="badge badge-secondary ml-2"><?= $totalCount ?></span>
                                                    </button>
                                                    <button type="button" class="btn" data-type="companies">
                                                        <i class="fas fa-building mr-2"></i>Sociétés
                                                        <span
                                                            class="badge badge-secondary ml-2"><?= $hasImmeuble && isset($immeuble->companies) ? count($immeuble->companies) : 0 ?></span>
                                                    </button>
                                                    <button type="button" class="btn" data-type="contacts">
                                                        <i class="fas fa-user mr-2"></i>Contacts
                                                        <span
                                                            class="badge badge-secondary ml-2"><?= $hasImmeuble && isset($immeuble->contacts) ? count($immeuble->contacts) : 0 ?></span>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="imm-copro-toolbar-col">
                                                <div class="imm-toolbar-label">Filtre commercial</div>
                                                <div class="imm-copro-filter-row">
                                                    <select id="coproMainFilter" class="form-control form-control-sm">
                                                        <option value="tous">Tous les copropriétaires (<?= $countTous ?>)
                                                        </option>
                                                        <option value="prospectes">Copropriétaires prospectés
                                                            (<?= $countProspectes ?>)</option>
                                                        <option value="non_prospectes">Copropriétaires non prospectés
                                                            (<?= $countNonProspectes ?>)</option>
                                                    </select>
                                                    <div id="coproSubFilterWrap" class="d-none">
                                                        <select id="coproSubFilter" class="form-control form-control-sm"
                                                            disabled>
                                                            <option value="tous">Tous les prospectés
                                                                (<?= $countProspectes ?>)</option>
                                                            <option value="chauds">Copropriétaires chauds
                                                                (<?= $countChauds ?>)</option>
                                                            <option value="froids">Copropriétaires froids
                                                                (<?= $countFroids ?>)</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="imm-copro-filter-summary" id="coproFilterSummary">
                                            <div><strong>Vue CRM copropriétaires</strong></div>
                                            <div>Cliquez sur une ligne pour ouvrir la fiche.</div>
                                        </div>
                                    </div>
                                    <div class="tab-content mt-3" id="immeubleTabsContent">
                                        <div class="card shadow mb-4 imm-table-card">
                                            <div class="card-header bg-secondary text-white">
                                                <h2 class="text-center font-weight-bold mb-0" id="tableTitle">
                                                    Liste des copropriétaires
                                                </h2>
                                            </div>
                                            <div class="card-body">
                                                <div class="imm-copro-table-help">
                                                    Les icônes d’action servent uniquement à consulter les lots ou ouvrir la
                                                    fiche rapidement.
                                                </div>
                                                <div class="table-responsive">
                                                    <div class="large-table-fake-top-scroll-container-dynamic">
                                                        <div>&nbsp;</div>
                                                    </div>
                                                    <div class="large-table-container-dynamic">
                                                        <table class="table table-bordered table-sm" id="tableDynamic"
                                                            width="100%" cellspacing="0">
                                                            <thead id="tableHead">
                                                            </thead>
                                                            <tbody id="tableBody">
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Contenu onglet Locataires -->
                                <div class="tab-pane fade" id="locataires-content" role="tabpanel"
                                    aria-labelledby="locataires-tab">
                                    <ul class="nav nav-tabs" id="locatairesTabs" role="tablist">
                                        <li class="nav-item" role="presentation">
                                            <a class="nav-link active" id="locataires-tous-tab" data-locataire-type="tous"
                                                href="javascript:void(0);" role="tab" aria-controls="locataires-tous"
                                                aria-selected="true">
                                                <i class="fas fa-list mr-2"></i>Tous
                                                <span class="badge badge-secondary ml-2"><?= $totalLocataires ?></span>
                                            </a>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <a class="nav-link" id="locataires-contacts-tab" data-locataire-type="contacts"
                                                href="javascript:void(0);" role="tab" aria-controls="locataires-contacts"
                                                aria-selected="false">
                                                <i class="fas fa-user mr-2"></i>Contacts
                                                <?php if ($hasImmeuble && isset($immeuble->locatairesContact)): ?>
                                                    <span
                                                        class="badge badge-secondary ml-2"><?= count($immeuble->locatairesContact) ?></span>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary ml-2">0</span>
                                                <?php endif; ?>
                                            </a>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <a class="nav-link" id="locataires-companies-tab"
                                                data-locataire-type="companies" href="javascript:void(0);" role="tab"
                                                aria-controls="locataires-companies" aria-selected="false">
                                                <i class="fas fa-building mr-2"></i>Sociétés
                                                <?php if ($hasImmeuble && isset($immeuble->locatairesCompany)): ?>
                                                    <span
                                                        class="badge badge-secondary ml-2"><?= count($immeuble->locatairesCompany) ?></span>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary ml-2">0</span>
                                                <?php endif; ?>
                                            </a>
                                        </li>
                                    </ul>
                                    <div class="card shadow mb-4 mt-3">
                                        <div class="card-header bg-secondary text-white">
                                            <h2 class="text-center font-weight-bold mb-0" id="tableLocatairesTitle">
                                                Liste des autres occupants
                                            </h2>
                                        </div>
                                        <div class="card-body">
                                            <div class="table-responsive">
                                                <div class="large-table-fake-top-scroll-container-locataires">
                                                    <div>&nbsp;</div>
                                                </div>
                                                <div class="large-table-container-locataires">
                                                    <table class="table table-bordered" id="tableLocataires" width="100%"
                                                        cellspacing="0">
                                                        <thead id="tableLocatairesHead">
                                                        </thead>
                                                        <tbody id="tableLocatairesBody">
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="all-occupants-content" role="tabpanel"
                                    aria-labelledby="all-occupants-tab">
                                    <div class="card shadow mb-4 imm-table-card">
                                        <div class="card-header bg-secondary text-white">
                                            <h2 class="text-center font-weight-bold mb-0" id="tableAllOccupantsTitle">
                                                Tous les copropriétaires et autres occupants
                                            </h2>
                                        </div>
                                        <div class="card-body">
                                            <div class="imm-copro-table-help">
                                                Vue consolidée de l'immeuble : copropriétaires et autres occupants dans un
                                                seul tableau.
                                            </div>
                                            <div class="table-responsive">
                                                <div class="large-table-fake-top-scroll-container-all-occupants">
                                                    <div>&nbsp;</div>
                                                </div>
                                                <div class="large-table-container-all-occupants">
                                                    <table class="table table-bordered table-sm" id="tableAllOccupants"
                                                        width="100%" cellspacing="0">
                                                        <thead id="tableAllOccupantsHead">
                                                        </thead>
                                                        <tbody id="tableAllOccupantsBody">
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section Communication -->
                <div class="content-section" id="communication">
                    <?php
                    $communicationFile = APPROOT . '/views/campagne_cb/blocs/communicationImmeuble.php';
                    if (file_exists($communicationFile)) {
                        require_once $communicationFile;
                    } else {
                        echo '<div class="alert alert-warning">Bloc communication immeuble introuvable.</div>';
                    }
                    ?>
                </div>

                <!-- Section Historique -->
                <div class="content-section" id="history">

                    <div class="card-body">
                        <?php
                        $historique = $data['historique'] ?? [];

                        // Inclure le fichier d'historique
                        $historyFile = APPROOT . '/views/crm/history/history.php';
                        if (file_exists($historyFile)) {
                            require_once $historyFile;
                        } else {
                            echo '<p class="text-muted">Fichier d\'historique non trouvé.</p>';
                        }
                        ?>
                    </div>
                </div>

                <div class="content-section" id="ricView">
                    <div class="card-body">
                        <?php
                        $reunionFile = APPROOT . '/views/campagne_cb/reunion.php';
                        if (file_exists($reunionFile)) {
                            require_once $reunionFile;
                        } else {
                            echo '<p class="text-muted">Fichier des réunions non trouvé.</p>';
                        }
                        ?>
                    </div>
                </div>

                <!-- Section Documents -->
                <div class="content-section" id="document">

                    <!-- ── Pièces jointes classiques ── -->
                    <?php
                    $documentFile = APPROOT . '/views/crm/document/document.php';
                    if (file_exists($documentFile)) {
                        require_once $documentFile;
                    } else {
                        echo '<p class="text-muted">Fichier des documents non trouvé.</p>';
                    }
                    ?>
                </div>

                <!-- Section Lots -->
                <div class="content-section" id="lot">
                    <?php
                    $lots = $data['lots'] ?? [];
                    ?>
                    <div class="card shadow mb-4 mt-3">
                        <div class="card-header bg-secondary text-white">
                            <h2 class="text-center font-weight-bold mb-0">
                                Liste des lots
                            </h2>
                        </div>
                        <div class="card-body">
                            <?php if (empty($lots)): ?>
                                <div class="alert alert-info">
                                    Aucun lot trouvé pour cet immeuble.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped" id="tableLots" width="100%"
                                        cellspacing="0">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>#</th>
                                                <th>Numéro App</th>
                                                <th>Étage</th>
                                                <th>Code Porte</th>
                                                <th>Bâtiment</th>
                                                <th>Tantième</th>
                                                <th>Occupant</th>
                                                <th>Type</th>
                                                <th>Contact/Company</th>
                                                <th>Email</th>
                                                <th>Téléphone</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $index = 0;
                                            foreach ($lots as $lot):
                                                $index++;
                                                $proprietaireType = '';
                                                $proprietaireName = '';
                                                $proprietaireEmail = '';
                                                $proprietaireTel = '';

                                                if (!empty($lot->idContact) && !empty($lot->nom)) {
                                                    $proprietaireType = 'Contact';
                                                    $proprietaireName = trim(($lot->prenom ?? '') . ' ' . ($lot->nom ?? ''));
                                                    $proprietaireEmail = $lot->emailContact ?? '';
                                                    $proprietaireTel = $lot->telContact ?? '';
                                                } elseif (!empty($lot->idCompany) && !empty($lot->companyName)) {
                                                    $proprietaireType = 'Company';
                                                    $proprietaireName = $lot->companyName ?? '';
                                                    $proprietaireEmail = $lot->emailCompany ?? '';
                                                    $proprietaireTel = $lot->telCompany ?? '';
                                                }
                                            ?>
                                                <tr>
                                                    <td><?= $index ?></td>
                                                    <td><?= htmlspecialchars($lot->numeroApp ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td><?= htmlspecialchars($lot->etage ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td><?= htmlspecialchars($lot->codePorte ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td><?= htmlspecialchars($lot->batiment ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td><?= htmlspecialchars($lot->tantieme ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td><?= htmlspecialchars($lot->occupant ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td>
                                                        <?php if ($proprietaireType): ?>
                                                            <span
                                                                class="badge <?= $proprietaireType === 'Company' ? 'badge-info' : 'badge-success' ?>">
                                                                <?= htmlspecialchars($proprietaireType, ENT_QUOTES, 'UTF-8') ?>
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= htmlspecialchars($proprietaireName, ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td><?= htmlspecialchars($proprietaireEmail, ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td><?= htmlspecialchars($proprietaireTel, ENT_QUOTES, 'UTF-8') ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Section Arrêtés -->
                <div class="content-section" id="arretes">
                    <div class="card mt-3">
                        <div class="card-header font-weight-bold" style="background-color: #0A1F44;color:white;">
                            <div class="d-flex align-items-center justify-content-between flex-wrap">
                                <span>Arrêtés de l'immeuble</span>
                                <div class="d-flex align-items-center" style="gap:10px;">
                                    <span id="phase4Status" class="d-none" style="font-size:0.82rem;font-weight:400;"></span>
                                    <button id="btnRunPhase4" type="button" class="btn btn-sm btn-warning">
                                        <i class="fas fa-user-secret mr-1"></i> Enrichissement contact
                                    </button>
                                    <button id="btnStopPhase4" type="button" class="btn btn-sm btn-danger d-none">
                                        <i class="fas fa-stop mr-1"></i> Arrêter
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div id="phase4Result" class="d-none px-3 pt-2 pb-1" style="font-size:0.88rem;"></div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered" id="tableArretes" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>N° arrêté</th>
                                            <th>Titre</th>
                                            <th>Type</th>
                                            <th>Date arrêté</th>
                                            <th>Départ</th>
                                            <th>Commune</th>
                                            <th>Autorité</th>
                                            <th>Date création</th>
                                            <th>PDF</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                            <div id="arretesEmpty" class="text-muted d-none">Aucun arrêté pour cet immeuble.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Modal pour afficher les lots -->
<div class="modal fade" id="lotsModal" tabindex="-1" role="dialog" aria-labelledby="lotsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #0A1F44; color: #fff;">
                <h5 class="modal-title" id="lotsModalLabel">
                    <i class="fas fa-building mr-2"></i>Lots de <span id="lotsModalOwnerName"></span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #fff;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="lotsModalContent">
                    <div class="text-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Chargement...</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour afficher les détails d'un arrêté -->
<div class="modal fade" id="arreteDetailsModal" tabindex="-1" role="dialog" aria-labelledby="arreteDetailsModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl arrete-detail-modal-wide" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #0A1F44; color: #fff;">
                <h5 class="modal-title" id="arreteDetailsModalLabel">
                    <i class="fas fa-file-signature mr-2"></i>Détails de l'arrêté
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #fff;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="arreteDetailsContent">
                    <div class="text-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Chargement...</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                <a id="arreteDetailsPdfBtn" href="#" target="_blank" rel="noopener noreferrer"
                    class="btn btn-primary d-none">
                    <i class="fas fa-file-pdf mr-2"></i>Voir le PDF
                </a>
            </div>
        </div>
    </div>
</div>

<script src="<?= URLROOT ?>/public/js/arrete-ti.js"></script>
<script type="text/javascript">
    function openPdfViewer(idArrete) {
        const pdfUrl = '<?= URLROOT ?>/public/json/arrete/pdf.php?idArrete=' + idArrete + '&inline=1';
        window.open(pdfUrl, '_blank', 'noopener');
    }
    $(document).ready(function() {
        var currentType = 'tous';
        var currentFiltre = 'tous';
        var dataTable = null;
        var prospecteSubFiltre = 'tous';

        // Données PHP passées en JavaScript
        var immeubleData = {
            companies: <?= json_encode($hasImmeuble && isset($immeuble->companies) ? $immeuble->companies : []) ?>,
            contacts: <?= json_encode($hasImmeuble && isset($immeuble->contacts) ? $immeuble->contacts : []) ?>,
            companiesProspectes: <?= json_encode($hasImmeuble && isset($immeuble->companiesProspectes) ? $immeuble->companiesProspectes : []) ?>,
            companiesChauds: <?= json_encode($hasImmeuble && isset($immeuble->companiesChauds) ? $immeuble->companiesChauds : []) ?>,
            companiesFroids: <?= json_encode($hasImmeuble && isset($immeuble->companiesFroids) ? $immeuble->companiesFroids : []) ?>,
            contactsProspectes: <?= json_encode($hasImmeuble && isset($immeuble->contactsProspectes) ? $immeuble->contactsProspectes : []) ?>,
            contactsChauds: <?= json_encode($hasImmeuble && isset($immeuble->contactsChauds) ? $immeuble->contactsChauds : []) ?>,
            contactsFroids: <?= json_encode($hasImmeuble && isset($immeuble->contactsFroids) ? $immeuble->contactsFroids : []) ?>,
            companiesNonProspectes: <?= json_encode($hasImmeuble && isset($immeuble->companiesNonProspectes) ? $immeuble->companiesNonProspectes : []) ?>,
            contactsNonProspectes: <?= json_encode($hasImmeuble && isset($immeuble->contactsNonProspectes) ? $immeuble->contactsNonProspectes : []) ?>,
            locatairesContact: <?= json_encode($hasImmeuble && isset($immeuble->locatairesContact) ? $immeuble->locatairesContact : []) ?>,
            locatairesCompany: <?= json_encode($hasImmeuble && isset($immeuble->locatairesCompany) ? $immeuble->locatairesCompany : []) ?>
        };

        var dataTableLocataires = null;
        var dataTableAllOccupants = null;

        function loadTeleoperateurs() {
            var $select = $('#idTeleoperateur');
            var currentValue = $select.data('current-value');

            $.ajax({
                url: '<?= URLROOT ?>/json/campagne_cabinet_bruno/CampagneCb.php?action=getTeleoperateurs',
                type: 'GET',
                dataType: 'json',
                success: function(teleoperateurs) {
                    $select.find('option:not(:first)').remove();

                    $.each(teleoperateurs, function(index, teleop) {
                        var fullName = (teleop.prenomContact || '') + ' ' + (teleop
                            .nomContact || '');
                        fullName = fullName.trim() || teleop.fullName || 'Sans nom';
                        var isSelected = (teleop.idContact == currentValue) ? 'selected' : '';
                        $select.append('<option value="' + teleop.idContact + '" ' +
                            isSelected + '>' + escapeHtml(fullName) + '</option>');
                    });
                },
                error: function(xhr, status, error) {
                    console.error('Erreur lors du chargement des téléopérateurs:', error);
                }
            });
        }

        loadTeleoperateurs();

        function buildStreetViewEmbedUrl(addressQuery, latitude, longitude) {
            var lat = String(latitude || '').trim();
            var lng = String(longitude || '').trim();
            var query = String(addressQuery || '').trim();

            if (lat !== '' && lng !== '') {
                return 'https://maps.google.com/maps?q=&layer=c&cbll=' + encodeURIComponent(lat + ',' + lng) +
                    '&cbp=11,0,0,0,0&output=svembed';
            }

            if (query !== '') {
                return 'https://maps.google.com/maps?q=' + encodeURIComponent(query) + '&layer=c&output=svembed';
            }

            return '';
        }

        function buildStreetViewExternalUrl(addressQuery, latitude, longitude) {
            var lat = String(latitude || '').trim();
            var lng = String(longitude || '').trim();
            var query = String(addressQuery || '').trim();

            if (lat !== '' && lng !== '') {
                return 'https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=' + encodeURIComponent(lat +
                    ',' + lng);
            }

            if (query !== '') {
                return 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(query);
            }

            return '#';
        }

        function refreshStreetViewPreview() {
            var address = ($('#adresse').val() || '').trim();
            var postalCode = ($('#codePostal').val() || '').trim();
            var city = ($('#ville').val() || '').trim();
            var latitude = ($('#latitude').val() || '').trim();
            var longitude = ($('#longitude').val() || '').trim();

            var query = [address, postalCode, city].filter(Boolean).join(' ');
            var embedUrl = buildStreetViewEmbedUrl(query, latitude, longitude);
            var externalUrl = buildStreetViewExternalUrl(query, latitude, longitude);

            if (embedUrl) {
                $('#immeubleStreetViewFrame').attr('src', embedUrl);
                $('#streetViewPreviewWrap').removeClass('d-none');
                $('#streetViewEmptyState').addClass('d-none');
            } else {
                $('#immeubleStreetViewFrame').attr('src', 'about:blank');
                $('#streetViewPreviewWrap').addClass('d-none');
                $('#streetViewEmptyState').removeClass('d-none');
            }

            if ($('#immeubleStreetViewButton').length) {
                $('#immeubleStreetViewButton').attr('href', externalUrl);
            }
        }

        function getPlaceComponent(place, wantedType) {
            if (!place || !Array.isArray(place.address_components)) {
                return '';
            }

            for (var i = 0; i < place.address_components.length; i++) {
                var component = place.address_components[i];
                if (component.types && component.types.indexOf(wantedType) !== -1) {
                    return component.long_name || '';
                }
            }

            return '';
        }

        function initImmeubleAddressAutocomplete() {
            var input = document.getElementById('adresse');
            if (!input || input.dataset.crmAutocompleteBound === '1') {
                return;
            }
            if (typeof google === 'undefined' || !google.maps || !google.maps.places) {
                return;
            }

            input.dataset.crmAutocompleteBound = '1';
            var autocomplete = new google.maps.places.Autocomplete(input, {
                types: ['address'],
                componentRestrictions: {
                    country: ['fr']
                }
            });

            if (typeof autocomplete.setFields === 'function') {
                autocomplete.setFields(['formatted_address', 'address_components', 'geometry']);
            }

            autocomplete.addListener('place_changed', function() {
                var place = autocomplete.getPlace() || {};
                var formatted = place.formatted_address || '';
                var streetNumber = getPlaceComponent(place, 'street_number');
                var route = getPlaceComponent(place, 'route');
                var locality = getPlaceComponent(place, 'locality') || getPlaceComponent(place,
                    'postal_town');
                var postalCode = getPlaceComponent(place, 'postal_code');
                var department = getPlaceComponent(place, 'administrative_area_level_2');
                var region = getPlaceComponent(place, 'administrative_area_level_1');

                var primaryAddress = [streetNumber, route].filter(Boolean).join(' ').trim();
                if (!primaryAddress && formatted) {
                    primaryAddress = formatted.split(',')[0].trim();
                }

                if (primaryAddress) {
                    $('#adresse').val(primaryAddress);
                }
                if (postalCode) {
                    $('#codePostal').val(postalCode);
                }
                if (locality) {
                    $('#ville').val(locality);
                }
                if (department) {
                    $('#departement').val(department);
                }
                if (region) {
                    $('#region').val(region);
                }
                if (place.geometry && place.geometry.location) {
                    $('#latitude').val(place.geometry.location.lat());
                    $('#longitude').val(place.geometry.location.lng());
                }

                refreshStreetViewPreview();
            });
        }

        if (window.crmWaitForGooglePlaces) {
            window.crmWaitForGooglePlaces(initImmeubleAddressAutocomplete);
        } else {
            (function waitForGooglePlaces(attempt) {
                attempt = attempt || 0;
                if (typeof google !== 'undefined' && google.maps && google.maps.places) {
                    initImmeubleAddressAutocomplete();
                    return;
                }
                if (attempt < 80) {
                    window.setTimeout(function() {
                        waitForGooglePlaces(attempt + 1);
                    }, 250);
                }
            })();
        }

        $('#adresse, #codePostal, #ville, #latitude, #longitude').on('change blur input', function() {
            refreshStreetViewPreview();
        });

        refreshStreetViewPreview();


        // ── Phase 4 : enrichissement contacts — fire-and-forget + polling ──
        (function() {
            const idImmeuble  = <?= json_encode($immeuble->idImmeuble ?? null) ?>;
            const LAUNCH_URL  = '<?= URLROOT ?>/public/json/arrete/arrete.php?action=runPhase4ForImmeuble';
            const STATUS_URL  = '<?= URLROOT ?>/public/json/arrete/arrete.php?action=getScrapingStatus';
            const CANCEL_URL  = '<?= URLROOT ?>/public/json/arrete/arrete.php?action=cancelScraping';

            const $btn     = $('#btnRunPhase4');
            const $btnStop = $('#btnStopPhase4');
            const $status  = $('#phase4Status');
            const $result  = $('#phase4Result');

            let _pollTimer   = null;
            let _seenRunning = false;
            let _pollCount   = 0;
            let _running     = false;

            function setRunning(on, progressText) {
                _running = on;
                $btn.prop('disabled', on);
                $btnStop.toggleClass('d-none', !on);
                if (on) {
                    const prog = progressText ? ' ' + progressText : ' En cours\u2026';
                    $status.removeClass('d-none')
                           .html('<span class="spinner-border spinner-border-sm mr-1" style="width:.75rem;height:.75rem;"></span>' + prog);
                    $result.addClass('d-none').html('');
                } else {
                    $status.addClass('d-none').html('');
                }
            }

            function showResult(ok, msg, detail) {
                const bg    = ok ? '#d4edda' : '#f8d7da';
                const color = ok ? '#155724' : '#721c24';
                const icon  = ok ? 'fa-check-circle' : 'fa-exclamation-circle';
                let html = '<div style="background:' + bg + ';color:' + color + ';border-radius:4px;padding:8px 12px;">' +
                    '<i class="fas ' + icon + ' mr-1"></i><strong>' + msg + '</strong>';
                if (detail) html += '<div class="mt-1" style="font-size:0.82rem;opacity:.85;">' + detail + '</div>';
                html += '</div>';
                $result.html(html).removeClass('d-none');
                if (ok) setTimeout(function() { $result.addClass('d-none'); }, 12000);
            }

            function stopPolling() {
                if (_pollTimer) { clearInterval(_pollTimer); _pollTimer = null; }
                _pollCount = 0;
            }

            function startPolling() {
                if (_pollTimer) return;
                _pollTimer = setInterval(poll, 3000);
            }

            function poll() {
                _pollCount++;
                $.ajax({
                    url: STATUS_URL,
                    type: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        if (data && data.running && (data.phase === 'phase4' || data.phase === 'enrichissement_contact')) {
                            _seenRunning = true;
                            setRunning(true, data.progress || '');
                        } else if (_seenRunning || _pollCount >= 3) {
                            stopPolling();
                            setRunning(false);
                            _seenRunning = false;
                            const cancelled = data && data.cancel_requested;
                            showResult(!cancelled,
                                cancelled ? 'Enrichissement annul\u00e9.' : 'Enrichissement contact termin\u00e9.',
                                null);
                        }
                    }
                });
            }

            $btn.on('click', function() {
                if (!idImmeuble) { showResult(false, 'Immeuble introuvable.'); return; }
                if (_running) return;
                setRunning(true);
                _seenRunning = false;
                _pollCount   = 0;

                $.ajax({
                    url: LAUNCH_URL,
                    type: 'POST',
                    dataType: 'json',
                    data: { idImmeuble: idImmeuble },
                    success: function(resp) {
                        if (resp && resp.ok) {
                            setTimeout(startPolling, 800);
                        } else {
                            setRunning(false);
                            showResult(false, 'Erreur lancement enrichissement', resp && resp.error ? resp.error : 'R\u00e9ponse invalide');
                        }
                    },
                    error: function(xhr) {
                        setRunning(false);
                        showResult(false, 'Erreur r\u00e9seau', xhr.responseText || xhr.statusText);
                    }
                });
            });

            $btnStop.on('click', function() {
                $.ajax({
                    url: CANCEL_URL,
                    type: 'POST',
                    complete: function() {
                        stopPolling();
                        setRunning(false);
                        _seenRunning = false;
                        showResult(false, 'Enrichissement annul\u00e9 par l\'utilisateur.');
                    }
                });
            });

            $.ajax({
                url: STATUS_URL, type: 'GET', dataType: 'json',
                success: function(data) {
                    if (data && data.running && (data.phase === 'phase4' || data.phase === 'enrichissement_contact')) {
                        setRunning(true, data.progress || '');
                        _seenRunning = true;
                        startPolling();
                    }
                }
            });
        })();

        function initArretesTable() {
            const idImmeuble = <?= json_encode($immeuble->idImmeuble ?? null) ?>;
            if (!idImmeuble) {
                $('#arretesEmpty').removeClass('d-none').text("Immeuble introuvable.");
                return null;
            }

            const table = $('#tableArretes').DataTable({
                "oLanguage": {
                    "sZeroRecords": "Aucune donnée !",
                    "sProcessing": "En cours...",
                    "sLengthMenu": "Nombre d'éléments _MENU_ ",
                    "sInfo": "Affichage de _START_ à _END_ sur _TOTAL_ entrées",
                    "sInfoEmpty": "Affichage de 0 à 0 sur 0 entrée",
                    "sInfoFiltered": "(filtré à partir de _MAX_ total entrées)",
                    "sSearch": "Recherche:",
                },
                "language": {
                    "paginate": {
                        "previous": "<<",
                        "next": ">>"
                    }
                },
                "processing": true,
                "serverSide": false,
                "paging": true,
                "pageLength": 10,
                "ajax": {
                    "url": "<?= URLROOT ?>/public/json/arrete/arrete.php?action=getArretesByImmeuble",
                    "type": "GET",
                    "data": function(d) {
                        d.idImmeuble = idImmeuble;
                    },
                    "dataSrc": function(json) {
                        if (Array.isArray(json) && json.length === 0) {
                            $('#arretesEmpty').removeClass('d-none');
                        } else {
                            $('#arretesEmpty').addClass('d-none');
                        }
                        return json || [];
                    },
                    "error": function(xhr) {
                        console.error(xhr.responseText);
                        $('#arretesEmpty').removeClass('d-none').text(
                            "Erreur lors du chargement des arrêtés.");
                    }
                },
                "columns": [{
                        data: null,
                        orderable: false,
                        defaultContent: '',
                        render: function(data, type, row, meta) {
                            return meta.row + meta.settings._iDisplayStart + 1;
                        }
                    },
                    {
                        data: "numeroArrete",
                        defaultContent: '',
                        render: function(data, type) {
                            if (type !== 'display') return data || '';
                            if (!data) return '<span class="text-muted">-</span>';
                            const str = String(data);
                            return str.length > 10 ? escapeHtml(str.substring(0, 10)) + '...' :
                                escapeHtml(str);
                        }
                    },
                    {
                        data: "titreArrete",
                        defaultContent: ''
                    },
                    {
                        data: "typeArrete",
                        defaultContent: ''
                    },
                    {
                        data: "dateArrete",
                        defaultContent: ''
                    },
                    {
                        data: "departementArrete",
                        defaultContent: '',
                        render: function(data, type) {
                            if (type !== 'display') return data || '';
                            return escapeHtml(data || '');
                        }
                    },
                    {
                        data: "communeArrete",
                        defaultContent: '',
                        render: function(data, type) {
                            if (type !== 'display') return data || '';
                            return escapeHtml(data || '');
                        }
                    },
                    {
                        data: "autoriteEmettrice",
                        defaultContent: '',
                        render: function(data, type) {
                            if (type !== 'display') return data || '';
                            return escapeHtml(data || '');
                        }
                    },
                    {
                        data: "dateCreation",
                        defaultContent: ''
                    },
                    {
                        data: null,
                        defaultContent: '',
                        orderable: false,
                        render: function(data, type, row) {
                            if (type !== 'display') return '';
                            const id = row.idArrete;
                            if (!id) return '<span class="text-muted">N/A</span>';
                            // Si pdfPath présent → ouvre le viewer local (iframe)
                            // Sinon → ouvre urlSource directement dans un nouvel onglet
                            if (row.pdfPath) {
                                return `<button class="btn btn-sm btn-danger" onclick="event.stopPropagation(); openPdfViewer(${id});" title="Voir le PDF"><i class="fas fa-file-pdf"></i></button>`;
                            } else if (row.urlSource) {
                                return `<a class="btn btn-sm btn-outline-danger" href="${escapeHtml(row.urlSource)}" target="_blank" onclick="event.stopPropagation();" title="Ouvrir la source"><i class="fas fa-external-link-alt"></i></a>`;
                            }
                            return '<span class="text-muted">—</span>';
                        }
                    }
                ],
                "order": [
                    [4, "desc"]
                ],
                "createdRow": function(row, data, dataIndex) {
                    const idArrete = data.idArrete;
                    if (idArrete) {
                        $(row).css('cursor', 'pointer');
                        $(row).addClass('table-row-clickable');
                        $(row).attr('title', 'Cliquer pour voir les détails');
                        $(row).on('click', function() {
                            showArreteDetails(idArrete);
                        });
                    }
                }
            });

            return table;
        }

        // Initialiser la table des arrêtés (onglet "Voir Arrêtés")
        initArretesTable();


        var _currentArreteId = null;



        function openPdfViewerFromModal() {
            if (!_currentArreteId) return;
            const pdfUrl = '<?= URLROOT ?>/public/json/arrete/pdf.php?idArrete=' + _currentArreteId + '&inline=1';
            window.open(pdfUrl, '_blank', 'noopener');
        }

        $('#pdfViewerModal').on('hidden.bs.modal', function() {
            document.getElementById('pdfViewerFrame').src = '';
        });

        // Fonction réutilisable pour afficher les détails d'un arrêté
        function showArreteDetails(idArrete) {
            _currentArreteId = idArrete;
            if (!idArrete) {
                alert('Erreur: ID arrêté manquant');
                return;
            }

            // Afficher le modal avec spinner
            $('#arreteDetailsModalLabel').html('<i class="fas fa-file-signature mr-2"></i>Détails de l\'arrêté');
            $('#arreteDetailsContent').html(
                '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="sr-only">Chargement...</span></div></div>'
            );
            $('#arreteDetailsPdfBtn').addClass('d-none');
            $('#arreteDetailsPdfBtn').attr('href', '#');
            $('#arreteDetailsModal').modal('show');

            // Récupérer les détails de l'arrêté
            const url =
                '<?= URLROOT ?>/public/json/arrete/arrete.php?action=getArreteDetails&idArrete=' +
                idArrete;

            $.ajax({
                url: url,
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.success && response.data) {
                        displayArreteDetails(response.data);
                    } else {
                        $('#arreteDetailsContent').html(
                            '<div class="alert alert-danger">Erreur lors du chargement des détails: ' +
                            (response.message || 'Erreur inconnue') + '</div>'
                        );
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erreur AJAX:', error);
                    $('#arreteDetailsContent').html(
                        '<div class="alert alert-danger">Erreur lors du chargement des détails de l\'arrêté.</div>'
                    );
                }
            });
        }

        // ═══════════════════════════════════════════════════════════════
        //  AFFICHAGE DÉTAIL ARRÊTÉ — Vue structurée et lisible
        // ═══════════════════════════════════════════════════════════════
        function displayArreteDetails(data) {
            const esc = (text) => {
                if (!text) return '';
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            };

            const formatDate = (dateStr) => {
                if (!dateStr) return '<span class="text-muted">N/A</span>';
                try {
                    const d = new Date(dateStr);
                    if (isNaN(d.getTime())) return esc(dateStr);
                    return d.toLocaleDateString('fr-FR', {
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric'
                    });
                } catch (e) {
                    return esc(dateStr);
                }
            };

            const typeBadge = (type) => {
                if (!type) return '';
                const colors = {
                    'PERIL_IMMINENT': 'background:#c0392b;color:#fff',
                    'PERIL_ORDINAIRE': 'background:#e67e22;color:#fff',
                    'INSALUBRITE': 'background:#8e44ad;color:#fff',
                    'MISE_EN_SECURITE': 'background:#2980b9;color:#fff',
                    'INTERDICTION_OCCUPER': 'background:#e74c3c;color:#fff',
                    'EVACUATION': 'background:#c0392b;color:#fff',
                    'MISE_EN_DEMEURE': 'background:#d35400;color:#fff',
                    'FERMETURE_ADMIN': 'background:#7f8c8d;color:#fff',
                };
                const labels = {
                    'PERIL_IMMINENT': 'Péril imminent',
                    'PERIL_ORDINAIRE': 'Péril ordinaire',
                    'INSALUBRITE': 'Insalubrité',
                    'MISE_EN_SECURITE': 'Mise en sécurité',
                    'INTERDICTION_OCCUPER': 'Interdiction d\'occuper',
                    'EVACUATION': 'Évacuation',
                    'MISE_EN_DEMEURE': 'Mise en demeure',
                    'FERMETURE_ADMIN': 'Fermeture administrative',
                };
                const style = colors[type] || 'background:#6c757d;color:#fff';
                return `<span class="badge px-3 py-2" style="${style};font-size:0.85rem;border-radius:4px;">${esc(labels[type]||type)}</span>`;
            };

            const formatArreteText = (text) => {
                if (!text) return '<span class="text-muted font-italic">Aucun texte disponible</span>';
                let t = text.toString().replace(/\r\n?/g, '\n').trim();
                if (!t) return '<span class="text-muted font-italic">Aucun texte disponible</span>';

                // Étape 1 : nettoyer artefacts PDF
                t = t.replace(/(?:Publié|publie)\s+le\s+\d{1,2}\/\d{1,2}\/\d{4}/gi, '');
                if (/envoy[ée]\s+en\s+pr[ée]fecture/i.test(t) && /re[çc]u\s+en\s+pr[ée]fecture/i.test(t)) {
                    t = t.replace(/^\s*(?:Publié|publie)\s+le\b.*$/gim, '');
                }
                t = t.replace(/Page\s+\d+\s*\/\s*\d+/gi, '');
                t = t.replace(/^\s*\d{1,3}\s*$/gm, '');
                t = t.replace(/^Arr[êe]t[eé]\s+pr[eé]fectoral\s+n[°o\xb0]\s*\S+[^\n]*/gim, '');
                t = t.trim();
                if (!t) return '<span class="text-muted font-italic">Texte non disponible (PDF scanné)</span>';

                // Étape 2 : injecter \n\n avant chaque section juridique
                t = t.replace(/\n(VU\s)/gi, '\n\n$1');
                t = t.replace(/\n(CONSID[EÉ]RANT\b)/gi, '\n\n$1');
                t = t.replace(/\n(ARTICLE\s+\d)/gi, '\n\n$1');
                t = t.replace(/\n(ANNEXE\b)/gi, '\n\n$1');
                t = t.replace(/\n(SUR\s+PROPOSITION\b)/gi, '\n\n$1');
                t = t.replace(/\n(Fait\s+[àa]\s+\w)/gi, '\n\n$1');
                t = t.replace(/\n(Pour\s+le\s+pr[eé]fet\b)/gi, '\n\n$1');
                t = t.replace(/\n(Le\s+Pr[eé]fet\b)/gi, '\n\n$1');
                t = t.replace(/\n((?:Le|La)\s+Maire\b)/gi, '\n\n$1');
                t = t.replace(/\n(ARR[ÊE]T[EÉ]\s*\n)/gi, '\n\n$1');
                if (t.split('\n').length < 4 && t.length > 300) {
                    t = t
                        .replace(/([;.])\s+(VU\s)/gi, '$1\n\n$2')
                        .replace(/([;.])\s+(CONSID[EÉ]RANT\b)/gi, '$1\n\n$2')
                        .replace(/([;:])\s+(ARTICLE\s+\d)/gi, '$1\n\n$2')
                        .replace(/([;.])\s+(ANNEXE\b)/gi, '$1\n\n$2')
                        .replace(/([;:])\s+(SUR\s+PROPOSITION\b)/gi, '$1\n\n$2')
                        .replace(/([;.])\s+(Le\s+Pr[eé]fet\b)/gi, '$1\n\n$2');
                }
                t = t.replace(/\n{3,}/g, '\n\n').trim();

                // Étape 3 : blocs
                const blocks = t.split(/\n{2,}/).map(b => b.trim()).filter(Boolean);

                // Étape 4 : patterns
                const sectionPatterns = [{
                        re: /^VU\b/i,
                        cls: 'arrete-section-vu',
                        icon: 'fas fa-eye'
                    },
                    {
                        re: /^CONSID[EÉ]RANT\b/i,
                        cls: 'arrete-section-considerant',
                        icon: 'fas fa-balance-scale'
                    },
                    {
                        re: /^ARR[ÊE]T[EÉ]\s*$/i,
                        cls: 'arrete-section-arrete',
                        icon: 'fas fa-gavel'
                    },
                    {
                        re: /^ARTICLE\s+\d+/i,
                        cls: 'arrete-section-article',
                        icon: 'fas fa-paragraph'
                    },
                    {
                        re: /^ANNEXE\b/i,
                        cls: 'arrete-section-annexe',
                        icon: 'fas fa-paperclip'
                    },
                    {
                        re: /^SUR\s+PROPOSITION\b/i,
                        cls: 'arrete-section-signataire',
                        icon: 'fas fa-user-tie'
                    },
                    {
                        re: /^(?:Fait\s+[àa]|Pour\s+le\s+pr[eé]fet|Le\s+Pr[eé]fet|(?:Le|La)\s+Maire)\b/i,
                        cls: 'arrete-section-signataire',
                        icon: 'fas fa-user-tie'
                    },
                ];

                // Étape 5 : formater les lignes (texte + listes à tirets imbriquées)
                const fmtLines = (lines) => {
                    let html = '';
                    let liBuffer = [];
                    const flushLi = () => {
                        if (liBuffer.length) {
                            html += '<ul class="arrete-list pl-4">' + liBuffer.join('') + '</ul>';
                            liBuffer = [];
                        }
                    };
                    lines.forEach((line, i) => {
                        if (/^[-–•]\s+/.test(line)) {
                            liBuffer.push('<li>' + esc(line.replace(/^[-–•]\s+/, '')) + '</li>');
                        } else {
                            flushLi();
                            if (i > 0 && html && !html.endsWith('>')) html += '<br>';
                            html += esc(line);
                        }
                    });
                    flushLi();
                    return html;
                };

                // Étape 6 : rendu
                return blocks.map((block, idx) => {
                    let lines = block.split('\n').map(l => l.trim()).filter(Boolean);
                    if (!lines.length) return '';
                    let entetePrefix = '';
                    if (idx === 0 && typeof window.formatArreteEnteteAdministratif === 'function') {
                        const jurIdx = lines.findIndex(l =>
                            /^VU\b/i.test(l) || /^CONSID[EÉ]RANT\b/i.test(l) || /^ARTICLE\s+\d/i.test(l) ||
                            /^ARR[ÊE]T[EÉ]\s*$/i.test(l) || /^ANNEXE\b/i.test(l)
                        );
                        if (jurIdx > 0) {
                            entetePrefix = window.formatArreteEnteteAdministratif(lines.slice(0, jurIdx), esc);
                            lines = lines.slice(jurIdx);
                        } else if (jurIdx === -1 && lines.some(l => /^\s*:\s*\S/.test(l))) {
                            entetePrefix = window.formatArreteEnteteAdministratif(lines, esc);
                            lines = [];
                        }
                        if (!lines.length) return entetePrefix;
                    }
                    let matched = null;
                    for (const sp of sectionPatterns) {
                        if (sp.re.test(lines[0])) {
                            matched = sp;
                            break;
                        }
                    }
                    if (matched && matched.cls === 'arrete-section-article') {
                        const body = lines.length > 1 ?
                            '<div class="mt-1" style="padding-left:4px;">' + fmtLines(lines.slice(1)) +
                            '</div>' :
                            '';
                        return `<div class="arrete-block ${matched.cls} mb-3">` +
                            `<div class="arrete-article-title"><i class="${matched.icon} mr-1"></i><strong>${esc(lines[0])}</strong></div>` +
                            body + `</div>`;
                    }
                    if (matched && matched.cls === 'arrete-section-annexe') {
                        const colId = 'arrAnnexe_' + idx;
                        const body = lines.length > 1 ? fmtLines(lines.slice(1)) : '';
                        return `<div class="arrete-block ${matched.cls} mb-2">` +
                            `<div style="cursor:pointer;display:flex;justify-content:space-between;align-items:center;" ` +
                            `onclick="var el=document.getElementById('${colId}');el.style.display=el.style.display==='none'?'block':'none';">` +
                            `<span><span class="arrete-block-icon"><i class="${matched.icon}"></i></span> <strong>${esc(lines[0])}</strong></span>` +
                            `<i class="fas fa-chevron-down text-muted" style="font-size:0.75rem;"></i></div>` +
                            (body ?
                                `<div id="${colId}" style="display:none;font-size:0.85rem;padding-top:6px;">${body}</div>` :
                                '') +
                            `</div>`;
                    }
                    if (matched && matched.cls === 'arrete-section-signataire' && /^Fait\s+[àa]/i.test(lines[0] || '')) {
                        const pied = typeof window.formatArretePiedHtml === 'function'
                            ? window.formatArretePiedHtml(lines, esc)
                            : fmtLines(lines);
                        return entetePrefix + `<div class="arrete-block ${matched.cls} arrete-section-pied mb-3">${pied}</div>`;
                    }
                    if (matched) {
                        return `<div class="arrete-block ${matched.cls} mb-2">` +
                            `<span class="arrete-block-icon"><i class="${matched.icon}"></i></span> ` +
                            fmtLines(lines) + `</div>`;
                    }
                    return entetePrefix + `<p class="arrete-block mb-2">${fmtLines(lines)}</p>`;
                }).join('');
            };

            let html = '<div class="arrete-detail-container">';

            // En-tête
            html += '<div class="arrete-header mb-4">';
            html += '<div class="d-flex align-items-start justify-content-between flex-wrap">';
            html += '<div><h4 class="mb-1" style="color:#0A1F44;font-weight:700;">' + esc(data.titreArrete || data
                .numeroArrete || 'Arrêté') + '</h4>';
            if (data.numeroArrete && data.titreArrete) html +=
                '<span class="text-muted" style="font-size:0.9rem;">Réf. ' + esc(data.numeroArrete) + '</span>';
            html += '</div><div class="text-right mt-1">' + typeBadge(data.typeArrete);
            if (data.dateArrete) html +=
                '<br><small class="text-muted mt-1 d-inline-block"><i class="far fa-calendar-alt mr-1"></i>' +
                formatDate(data.dateArrete) + '</small>';
            html += '</div></div></div>';

            // Cartes info
            html += '<div class="row">';
            html += '<div class="col-md-6 mb-3"><div class="card border-0 shadow-sm h-100">';
            html +=
                '<div class="card-header border-0" style="background:#f0f4f8;"><i class="fas fa-map-marker-alt mr-2" style="color:#2980b9;"></i><strong>Localisation</strong></div>';
            html +=
                '<div class="card-body py-2"><table class="table table-sm table-borderless mb-0" style="font-size:0.9rem;">';
            html += '<tr><td class="text-muted" style="width:35%;">Commune</td><td class="font-weight-bold">' + esc(
                data.communeArrete || 'N/A') + '</td></tr>';
            html += '<tr><td class="text-muted">Département</td><td>' + esc(data.departementArrete || 'N/A') +
                '</td></tr>';
            html += '</table></div></div></div>';
            html += '<div class="col-md-6 mb-3"><div class="card border-0 shadow-sm h-100">';
            html +=
                '<div class="card-header border-0" style="background:#f0f4f8;"><i class="fas fa-university mr-2" style="color:#8e44ad;"></i><strong>Autorité</strong></div>';
            html +=
                '<div class="card-body py-2"><table class="table table-sm table-borderless mb-0" style="font-size:0.9rem;">';
            html += '<tr><td class="text-muted" style="width:35%;">Type</td><td class="font-weight-bold">' + esc(
                data.autoriteType || 'N/A') + '</td></tr>';
            html += '<tr><td class="text-muted">Signataire</td><td>' + esc(data.autoriteEmettrice || 'N/A') +
                '</td></tr>';
            html += '</table></div></div></div></div>';

            // Immeubles
            if (data.immeubles) {
                const immeubles = data.immeubles.split('||').filter(Boolean);
                if (immeubles.length > 0) {
                    html += '<div class="card border-0 shadow-sm mb-3">';
                    html +=
                        '<div class="card-header border-0" style="background:#f0f4f8;"><i class="fas fa-building mr-2" style="color:#27ae60;"></i><strong>Immeuble(s)</strong></div>';
                    html += '<div class="card-body py-2">';
                    immeubles.forEach(function(imm) {
                        const p = imm.split(':');
                        const id = p[0] || '',
                            num = p[1] || '',
                            nom = p[2] || num || '',
                            adr = p[3] || '',
                            cp = p[4] || '',
                            v = p[5] || '';
                        const full = [adr, [cp, v].filter(Boolean).join(' ')].filter(Boolean).join(', ');
                        const display = nom || full || 'Immeuble #' + id;
                        if (id) {
                            html +=
                                '<div class="d-flex align-items-center py-1"><i class="fas fa-building mr-3" style="color:#27ae60;font-size:1.2rem;"></i><div>';
                            html += '<a href="<?= URLROOT ?>/CampagneCb/detailImmeuble/' + id +
                                '#arretes" class="font-weight-bold" style="color:#0A1F44;">' + esc(
                                    display) + '</a>';
                            if (full && full !== display) html +=
                                '<br><small class="text-muted"><i class="fas fa-map-pin mr-1"></i>' + esc(
                                    full) + '</small>';
                            html += '</div></div>';
                        }
                    });
                    html += '</div></div>';
                }
            }

            // Mesures
            if (data.mesuresImposees) {
                html += '<div class="card border-0 shadow-sm mb-3">';
                html +=
                    '<div class="card-header border-0" style="background:#fef5e7;border-left:4px solid #e67e22;"><i class="fas fa-exclamation-triangle mr-2" style="color:#e67e22;"></i><strong>Mesures imposées</strong></div>';
                html +=
                    '<div class="card-body"><div class="text-justify" style="font-size:0.9rem;line-height:1.6;">' +
                    formatArreteText(data.mesuresImposees) + '</div></div></div>';
            }
            if (data.delaisEcheances) {
                html += '<div class="card border-0 shadow-sm mb-3">';
                html +=
                    '<div class="card-header border-0" style="background:#fef5e7;border-left:4px solid #d35400;"><i class="far fa-clock mr-2" style="color:#d35400;"></i><strong>Délais et échéances</strong></div>';
                html +=
                    '<div class="card-body"><div class="text-justify" style="font-size:0.9rem;line-height:1.6;">' +
                    formatArreteText(data.delaisEcheances) + '</div></div></div>';
            }

            // Texte intégral (repliable, enrichi : recherche, zoom, sommaire, copie, impression)
            if (data.texteIntegral && typeof window.buildTexteIntegralCard === 'function') {
                html += window.buildTexteIntegralCard(data.texteIntegral, data, esc, formatArreteText);
            }

            if (data.urlSource) {
                html += '<div class="text-right mt-2 mb-1"><a href="' + esc(data.urlSource) +
                    '" target="_blank" class="text-muted" style="font-size:0.8rem;"><i class="fas fa-external-link-alt mr-1"></i>Source originale</a></div>';
            }

            html += '</div>';
            $('#arreteDetailsContent').html(html);

            if (data.hasPdfLocal && _currentArreteId) {
                const localPdfUrl = '<?= URLROOT ?>/public/json/arrete/pdf.php?idArrete=' + _currentArreteId +
                    '&inline=1';
                $('#arreteDetailsPdfBtn').attr('href', localPdfUrl).removeClass('d-none');
            } else if (data.urlSource) {
                $('#arreteDetailsPdfBtn').attr('href', data.urlSource).removeClass('d-none');
            } else {
                $('#arreteDetailsPdfBtn').attr('href', '#').addClass('d-none');
            }
        }

        function syncCoproToolbarState() {
            $('#coproTypeToolbar .btn').each(function() {
                var isActive = ($(this).data('type') || 'tous') === currentType;
                $(this).toggleClass('active', isActive);
            });
            $('#coproMainFilter').val(currentFiltre);
            $('#coproSubFilter').val(prospecteSubFiltre);
            toggleProspecteSubTabs();
        }

        function updateCoproFilterSummary(titreBase, typeDisplayLabel, total) {
            var summaryHtml = '<div><strong>' + escapeHtml(titreBase) + '</strong> · ' + escapeHtml(
                    typeDisplayLabel) + '</div>' +
                '<div>' + total + ' fiche(s) affichée(s) · Cliquez sur une ligne pour ouvrir la fiche.</div>';
            $('#coproFilterSummary').html(summaryHtml);
        }

        $(document).on('click', '#coproTypeToolbar [data-type]', function(e) {
            e.preventDefault();
            currentType = $(this).data('type') || 'tous';
            syncCoproToolbarState();
            renderTable();
        });

        $('#coproMainFilter').on('change', function() {
            currentFiltre = $(this).val() || 'tous';
            if (currentFiltre !== 'prospectes') {
                prospecteSubFiltre = 'tous';
            }
            syncCoproToolbarState();
            renderTable();
        });

        $('#coproSubFilter').on('change', function() {
            prospecteSubFiltre = $(this).val() || 'tous';
            syncCoproToolbarState();
            renderTable();
        });

        function renderTable() {
            if (dataTable) {
                dataTable.destroy();
                dataTable = null;
            }

            var companies = [];
            var contacts = [];

            if (currentFiltre === 'tous') {
                companies = currentType === 'companies' || currentType === 'tous' ? immeubleData.companies : [];
                contacts = currentType === 'contacts' || currentType === 'tous' ? immeubleData.contacts : [];
            } else if (currentFiltre === 'prospectes') {
                if (prospecteSubFiltre === 'chauds') {
                    companies = currentType === 'companies' || currentType === 'tous' ? immeubleData
                        .companiesChauds : [];
                    contacts = currentType === 'contacts' || currentType === 'tous' ? immeubleData.contactsChauds : [];
                } else if (prospecteSubFiltre === 'froids') {
                    companies = currentType === 'companies' || currentType === 'tous' ? immeubleData
                        .companiesFroids : [];
                    contacts = currentType === 'contacts' || currentType === 'tous' ? immeubleData.contactsFroids : [];
                } else {
                    companies = currentType === 'companies' || currentType === 'tous' ? immeubleData
                        .companiesProspectes : [];
                    contacts = currentType === 'contacts' || currentType === 'tous' ? immeubleData
                        .contactsProspectes : [];
                }
            } else if (currentFiltre === 'non_prospectes') {
                companies = currentType === 'companies' || currentType === 'tous' ? immeubleData
                    .companiesNonProspectes : [];
                contacts = currentType === 'contacts' || currentType === 'tous' ? immeubleData
                    .contactsNonProspectes : [];
            }

            function compactText(value) {
                return String(value || '').trim();
            }

            function joinParts(parts, separator) {
                return parts.map(compactText).filter(Boolean).join(separator || ' ');
            }

            function formatReference(prefix, refValue, fallbackValue) {
                var value = compactText(refValue) || compactText(fallbackValue);
                return value ? (prefix + value) : '—';
            }

            function metaLine(iconClass, value) {
                if (!compactText(value)) {
                    return '';
                }
                return '<div class="imm-copro-meta-line"><i class="fas ' + iconClass + '"></i><span>' + escapeHtml(
                    value) + '</span></div>';
            }

            var allItems = [];
            var index = 0;

            companies.forEach(function(company) {
                var companyId = compactText(company.idCompany);
                allItems.push({
                    index: ++index,
                    type: 'Company',
                    typeLabel: 'Société',
                    typeClass: 'company',
                    id: companyId,
                    reference: formatReference('COM', company.numeroCompany, companyId),
                    primaryName: compactText(company.name) || 'Société sans nom',
                    secondary: compactText(company.numeroSiret) ? ('SIRET ' + compactText(company
                        .numeroSiret)) : '',
                    email: compactText(company.email),
                    telephone: compactText(company.businessPhone),
                    address: joinParts([company.businessLine1, company.businessPostalCode, company
                        .businessCity
                    ], ', '),
                    aside: compactText(company.commentaire),
                    ownerName: compactText(company.name) || 'Société',
                    ficheUrl: companyId ? '<?= URLROOT ?>/CompanyGroup/company/' + companyId : ''
                });
            });

            contacts.forEach(function(contact) {
                var contactId = compactText(contact.idContact);
                var fullName = joinParts([contact.prenom, contact.nom], ' ');
                allItems.push({
                    index: ++index,
                    type: 'Contact',
                    typeLabel: 'Contact',
                    typeClass: 'contact',
                    id: contactId,
                    reference: formatReference('CNT', contact.numeroContact, contactId),
                    primaryName: fullName || 'Contact sans nom',
                    secondary: compactText(contact.emailSecondaire) || '',
                    email: compactText(contact.email),
                    telephone: compactText(contact.tel),
                    address: joinParts([contact.adresse, contact.codePostal, contact.ville], ', '),
                    aside: compactText(contact.commentaire),
                    ownerName: fullName || 'Contact',
                    ficheUrl: contactId ? '<?= URLROOT ?>/ContactGroup/contact/' + contactId : ''
                });
            });

            var headerHtml = '<tr>' +
                '<th>#</th>' +
                '<th>Type</th>' +
                '<th>Référence</th>' +
                '<th>Identité</th>' +
                '<th>Coordonnées</th>' +
                '<th>Adresse / commentaire</th>' +
                '<th>Actions</th>' +
                '</tr>';

            $('#tableHead').html(headerHtml);

            var bodyHtml = '';
            if (allItems.length === 0) {
                bodyHtml = '<tr><td colspan="7" class="imm-table-empty">Aucune donnée trouvée.</td></tr>';
            } else {
                allItems.forEach(function(item) {
                    var typeIcon = item.type === 'Company' ? 'fa-building' : 'fa-user';
                    var typeBadge = '<span class="imm-type-pill ' + item.typeClass + '"><i class="fas ' +
                        typeIcon + '"></i>' + escapeHtml(item.typeLabel) + '</span>';
                    var identityHtml = '<div class="imm-copro-primary">' + escapeHtml(item.primaryName) +
                        '</div>';
                    if (item.secondary) {
                        identityHtml += '<div class="imm-copro-secondary">' + escapeHtml(item.secondary) +
                            '</div>';
                    }

                    var contactHtml = '';
                    contactHtml += metaLine('fa-envelope', item.email);
                    contactHtml += metaLine('fa-phone', item.telephone);
                    if (!contactHtml) {
                        contactHtml = '<div class="imm-copro-secondary">Coordonnées non renseignées</div>';
                    }

                    var locationHtml = '';
                    if (item.address) {
                        locationHtml += '<div class="imm-copro-primary" style="font-size: 0.96rem;">' +
                            escapeHtml(item.address) + '</div>';
                    } else {
                        locationHtml += '<div class="imm-copro-secondary">Adresse non renseignée</div>';
                    }
                    if (item.aside) {
                        locationHtml += '<div class="imm-copro-secondary">' + escapeHtml(item.aside) +
                            '</div>';
                    }

                    var actions = '';
                    if (item.id) {
                        actions = '<div class="imm-action-group">';
                        if (item.ficheUrl) {
                            actions += '<a class="btn btn-sm btn-outline-secondary imm-icon-btn" href="' +
                                item.ficheUrl + '" title="Ouvrir la fiche"><i class="fas fa-eye"></i></a>';
                        }
                        actions +=
                            '<button type="button" class="btn btn-sm btn-outline-primary btn-view-lots imm-icon-btn" title="Voir les lots" data-id="' +
                            escapeHtml(item.id) + '" data-type="' + item.type + '" data-name="' +
                            escapeHtml(item.ownerName) + '"><i class="fas fa-th-large"></i></button>';
                        actions += '</div>';
                    }

                    bodyHtml += '<tr class="clickable-row" data-id="' + escapeHtml(item.id) +
                        '" data-type="' + item.type + '">' +
                        '<td><span class="imm-row-index">' + item.index + '</span></td>' +
                        '<td>' + typeBadge + '</td>' +
                        '<td><span class="imm-copro-soft">' + escapeHtml(item.reference) + '</span></td>' +
                        '<td>' + identityHtml + '</td>' +
                        '<td>' + contactHtml + '</td>' +
                        '<td>' + locationHtml + '</td>' +
                        '<td>' + actions + '</td>' +
                        '</tr>';
                });
            }

            $('#tableBody').html(bodyHtml);

            var filtreLabels = {
                'tous': 'Tous les copropriétaires',
                'prospectes': 'Copropriétaires prospectés',
                'non_prospectes': 'Copropriétaires non prospectés'
            };
            var prospecteSubLabels = {
                'tous': 'Copropriétaires prospectés',
                'chauds': 'Copropriétaires chauds',
                'froids': 'Copropriétaires froids'
            };
            var typeLabels = {
                'tous': 'vue mixte',
                'companies': 'vue sociétés',
                'contacts': 'vue contacts'
            };
            var total = allItems.length;
            var titreBase = currentFiltre === 'prospectes' ?
                (prospecteSubLabels[prospecteSubFiltre] || filtreLabels[currentFiltre]) :
                filtreLabels[currentFiltre];

            var typeDisplayLabel = typeLabels[currentType] || 'vue mixte';
            $('#tableTitle').text(titreBase + ' - ' + typeDisplayLabel + ' (' + total + ')');
            updateCoproFilterSummary(titreBase, typeDisplayLabel, total);

            initDataTable();
            bindRowClickHandler();
            bindViewLotsHandler();
        }

        // Fonction pour initialiser DataTable
        function initDataTable() {
            if ($('#tableDynamic tbody tr').length > 0 && $('#tableDynamic tbody tr:first td').text() !==
                'Aucune donnée trouvée.') {
                dataTable = $('#tableDynamic').DataTable({
                    "oLanguage": {
                        "sZeroRecords": "Aucune donnée !",
                        "sProcessing": "En cours...",
                        "sLengthMenu": "Nombre d'éléments _MENU_ ",
                        "sInfo": "Affichage de _START_ à _END_ sur _TOTAL_ entrées",
                        "sInfoEmpty": "Affichage de 0 à 0 sur 0 entrée",
                        "sInfoFiltered": "(filtré à partir de _MAX_ total entrées)",
                        "sSearch": "Recherche:",
                    },
                    "language": {
                        "paginate": {
                            "previous": "<<",
                            "next": ">>"
                        }
                    },
                    "processing": false,
                    "serverSide": false,
                    "aLengthMenu": [
                        [5, 10, 25, 50, 100, -1],
                        [5, 10, 25, 50, 100, "Tous"]
                    ],
                    "iDisplayLength": 25
                });

                // Scroll sync
                var tableContainer = $(".large-table-container-dynamic");
                var tableElement = $(".large-table-container-dynamic table");
                var fakeContainer = $(".large-table-fake-top-scroll-container-dynamic");
                var fakeDiv = $(".large-table-fake-top-scroll-container-dynamic div");

                var tableWidth = tableElement.width() + 50;
                fakeDiv.width(tableWidth);

                fakeContainer.scroll(function() {
                    tableContainer.scrollLeft(fakeContainer.scrollLeft());
                });
            }
        }

        function buildRecordUrlByType(type, id) {
            if (!id || !type) {
                return '';
            }

            var baseUrl = '<?= URLROOT ?>';
            if (type === 'Company') {
                return baseUrl + '/CompanyGroup/company/' + id;
            }
            if (type === 'Contact') {
                return baseUrl + '/ContactGroup/contact/' + id;
            }

            return '';
        }

        // Fonction pour gérer les clics sur les lignes
        function bindRowClickHandler() {
            $('#tableDynamic tbody').off('click', '.clickable-row').on('click', '.clickable-row', function(e) {
                // Ignorer les clics sur les boutons et leurs enfants
                if ($(e.target).closest('button, .btn, .btn-view-lots').length > 0) {
                    return;
                }

                var id = $(this).data('id');
                var type = $(this).data('type');
                var url = buildRecordUrlByType(type, id);

                if (url) {
                    window.location.href = url;
                }
            });
        }

        function bindAllOccupantsRowClickHandler() {
            $('#tableAllOccupants tbody').off('click', '.clickable-row').on('click', '.clickable-row', function(e) {
                if ($(e.target).closest('button, .btn, .btn-view-lots').length > 0) {
                    return;
                }

                var id = $(this).data('id');
                var type = $(this).data('type');
                var url = buildRecordUrlByType(type, id);

                if (url) {
                    window.location.href = url;
                }
            });
        }

        // Fonction pour échapper le HTML
        function escapeHtml(text) {
            if (text === null || text === undefined) {
                return '';
            }
            var map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return String(text).replace(/[&<>"']/g, function(m) {
                return map[m];
            });
        }

        function toggleProspecteSubTabs() {
            if (currentFiltre === 'prospectes') {
                $('#coproSubFilterWrap').removeClass('d-none');
                $('#coproSubFilter').prop('disabled', false);
            } else {
                $('#coproSubFilterWrap').addClass('d-none');
                $('#coproSubFilter').prop('disabled', true).val('tous');
                prospecteSubFiltre = 'tous';
            }
        }

        // Gestion du formulaire de modification de l'immeuble
        $('#formIdentiteImmeuble').on('submit', function(e) {
            e.preventDefault();

            var formData = $(this).serialize();
            var $submitBtn = $(this).find('button[type="submit"]');
            var originalText = $submitBtn.html();

            $submitBtn.prop('disabled', true).html(
                '<i class="fas fa-spinner fa-spin mr-2"></i>Enregistrement...');

            $.ajax({
                url: '<?= URLROOT ?>/json/campagne_cabinet_bruno/CampagneCb.php?action=updateImmeuble',
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (!response.success) {
                        console.error('Erreur:', response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erreur AJAX:', error);
                },
                complete: function() {
                    $submitBtn.prop('disabled', false).html(originalText);
                }
            });
        });

        syncCoproToolbarState();
        renderTable();

        var currentLocataireType = 'tous';

        // Gestionnaire pour l'onglet Locataires
        $('#locataires-tab').on('shown.bs.tab', function(e) {
            renderTableLocataires();
        });

        // Gestionnaire pour les sous-onglets des locataires
        $('#locatairesTabs .nav-link').on('click', function(e) {
            e.preventDefault();
            $('#locatairesTabs .nav-link').removeClass('active');
            $(this).addClass('active');
            currentLocataireType = $(this).data('locataire-type');
            renderTableLocataires();
        });

        // Fonction pour afficher le tableau des locataires
        function renderTableLocataires() {
            if (dataTableLocataires) {
                dataTableLocataires.destroy();
                dataTableLocataires = null;
            }

            var locatairesContact = immeubleData.locatairesContact || [];
            var locatairesCompany = immeubleData.locatairesCompany || [];
            var allLocataires = [];
            var headerHtml = '';
            var index = 0;

            // Déterminer quels locataires afficher selon le type sélectionné
            if (currentLocataireType === 'tous') {
                headerHtml =
                    '<tr><th>#</th><th>Type</th><th>Numéro</th><th>Prénom</th><th>Nom</th><th>Email</th><th>Téléphone</th><th>Adresse / Commentaire</th><th>Statut / Catégorie</th></tr>';

                locatairesContact.forEach(function(locataire) {
                    allLocataires.push({
                        type: 'Contact',
                        id: locataire.idContact || '',
                        numero: locataire.numeroContact || '',
                        prenom: locataire.prenom || '',
                        nom: locataire.nom || '',
                        email: locataire.email || '',
                        telephone: locataire.tel || '',
                        adresse: locataire.adresse || '',
                        statut: locataire.statut || '',
                        index: ++index
                    });
                });

                locatairesCompany.forEach(function(locataire) {
                    allLocataires.push({
                        type: 'Company',
                        id: locataire.idCompany || '',
                        numero: locataire.numeroCompany || '',
                        prenom: '',
                        nom: locataire.name || '',
                        email: locataire.email || '',
                        telephone: locataire.businessPhone || '',
                        adresse: '',
                        statut: locataire.category || '',
                        index: ++index
                    });
                });
            } else if (currentLocataireType === 'contacts') {
                headerHtml =
                    '<tr><th>#</th><th>Numéro Contact</th><th>Prénom</th><th>Nom</th><th>Email</th><th>Téléphone</th><th>Adresse</th><th>Statut</th></tr>';

                locatairesContact.forEach(function(locataire) {
                    allLocataires.push({
                        type: 'Contact',
                        id: locataire.idContact || '',
                        numero: locataire.numeroContact || '',
                        prenom: locataire.prenom || '',
                        nom: locataire.nom || '',
                        email: locataire.email || '',
                        telephone: locataire.tel || '',
                        adresse: locataire.adresse || '',
                        statut: locataire.statut || '',
                        index: ++index
                    });
                });
            } else if (currentLocataireType === 'companies') {
                headerHtml =
                    '<tr><th>#</th><th>Numéro Company</th><th>Nom</th><th>Email</th><th>Téléphone</th><th>Catégorie</th></tr>';

                locatairesCompany.forEach(function(locataire) {
                    allLocataires.push({
                        type: 'Company',
                        id: locataire.idCompany || '',
                        numero: locataire.numeroCompany || '',
                        nom: locataire.name || '',
                        email: locataire.email || '',
                        telephone: locataire.businessPhone || '',
                        statut: locataire.category || '',
                        index: ++index
                    });
                });
            }

            $('#tableLocatairesHead').html(headerHtml);

            // Construire le body
            var bodyHtml = '';
            if (allLocataires.length === 0) {
                var colspan = currentLocataireType === 'tous' ? 9 : (currentLocataireType === 'contacts' ? 8 : 6);
                bodyHtml = '<tr><td colspan="' + colspan +
                    '" class="text-center">Aucun autre occupant trouvé.</td></tr>';
            } else {
                allLocataires.forEach(function(locataire) {
                    var rowClass = locataire.id ? 'clickable-row' : '';
                    var dataAttrs = locataire.id ? 'data-id="' + locataire.id + '" data-type="' + locataire
                        .type + '"' : '';

                    if (currentLocataireType === 'tous') {
                        bodyHtml += '<tr class="' + rowClass + '" ' + dataAttrs + '>' +
                            '<td>' + locataire.index + '</td>' +
                            '<td><span class="badge ' + (locataire.type === 'Company' ? 'badge-info' :
                                'badge-success') + '">' + locataire.type + '</span></td>' +
                            '<td>' + escapeHtml(locataire.numero) + '</td>' +
                            '<td>' + escapeHtml(locataire.prenom) + '</td>' +
                            '<td>' + escapeHtml(locataire.nom) + '</td>' +
                            '<td>' + escapeHtml(locataire.email) + '</td>' +
                            '<td>' + escapeHtml(locataire.telephone) + '</td>' +
                            '<td>' + escapeHtml(locataire.adresse) + '</td>' +
                            '<td>' + escapeHtml(locataire.statut) + '</td>' +
                            '</tr>';
                    } else if (currentLocataireType === 'contacts') {
                        bodyHtml += '<tr class="' + rowClass + '" ' + dataAttrs + '>' +
                            '<td>' + locataire.index + '</td>' +
                            '<td>' + escapeHtml(locataire.numero) + '</td>' +
                            '<td>' + escapeHtml(locataire.prenom) + '</td>' +
                            '<td>' + escapeHtml(locataire.nom) + '</td>' +
                            '<td>' + escapeHtml(locataire.email) + '</td>' +
                            '<td>' + escapeHtml(locataire.telephone) + '</td>' +
                            '<td>' + escapeHtml(locataire.adresse) + '</td>' +
                            '<td>' + escapeHtml(locataire.statut) + '</td>' +
                            '</tr>';
                    } else if (currentLocataireType === 'companies') {
                        bodyHtml += '<tr class="' + rowClass + '" ' + dataAttrs + '>' +
                            '<td>' + locataire.index + '</td>' +
                            '<td>' + escapeHtml(locataire.numero) + '</td>' +
                            '<td>' + escapeHtml(locataire.nom) + '</td>' +
                            '<td>' + escapeHtml(locataire.email) + '</td>' +
                            '<td>' + escapeHtml(locataire.telephone) + '</td>' +
                            '<td>' + escapeHtml(locataire.statut) + '</td>' +
                            '</tr>';
                    }
                });
            }

            $('#tableLocatairesBody').html(bodyHtml);

            // Mettre à jour le titre
            var typeLabels = {
                'tous': 'Tous les autres occupants',
                'contacts': 'Autres occupants - Contacts',
                'companies': 'Autres occupants - Companies'
            };
            $('#tableLocatairesTitle').text(typeLabels[currentLocataireType] + ' (' + allLocataires.length + ')');

            // Initialiser DataTable pour les locataires
            if (allLocataires.length > 0) {
                dataTableLocataires = $('#tableLocataires').DataTable({
                    "oLanguage": {
                        "sZeroRecords": "Aucune donnée !",
                        "sProcessing": "En cours...",
                        "sLengthMenu": "Nombre d'éléments _MENU_ ",
                        "sInfo": "Affichage de _START_ à _END_ sur _TOTAL_ entrées",
                        "sInfoEmpty": "Affichage de 0 à 0 sur 0 entrée",
                        "sInfoFiltered": "(filtré à partir de _MAX_ total entrées)",
                        "sSearch": "Recherche:",
                    },
                    "language": {
                        "paginate": {
                            "previous": "<<",
                            "next": ">>"
                        }
                    },
                    "processing": false,
                    "serverSide": false,
                    "aLengthMenu": [
                        [5, 10, 25, 50, 100, -1],
                        [5, 10, 25, 50, 100, "Tous"]
                    ],
                    "iDisplayLength": 25
                });

                // Scroll sync pour les locataires
                var tableContainer = $(".large-table-container-locataires");
                var tableElement = $(".large-table-container-locataires table");
                var fakeContainer = $(".large-table-fake-top-scroll-container-locataires");
                var fakeDiv = $(".large-table-fake-top-scroll-container-locataires div");

                var tableWidth = tableElement.width() + 50;
                fakeDiv.width(tableWidth);

                fakeContainer.scroll(function() {
                    tableContainer.scrollLeft(fakeContainer.scrollLeft());
                });

                // Gestionnaire de clic sur les lignes
                $('#tableLocataires tbody').off('click', '.clickable-row').on('click', '.clickable-row',
                    function() {
                        var id = $(this).data('id');
                        var type = $(this).data('type');

                        if (id && type) {
                            var baseUrl = '<?= URLROOT ?>';
                            var url = '';

                            if (type === 'Company') {
                                url = baseUrl + '/CompanyGroup/company/' + id;
                            } else if (type === 'Contact') {
                                url = baseUrl + '/ContactGroup/contact/' + id;
                            }

                            if (url) {
                                window.location.href = url;
                            }
                        }
                    });
            }
        }

        $('#all-occupants-tab').on('shown.bs.tab', function(e) {
            renderAllOccupantsTable();
        });

        function renderAllOccupantsTable() {
            if (dataTableAllOccupants) {
                dataTableAllOccupants.destroy();
                dataTableAllOccupants = null;
            }

            function compactText(value) {
                return String(value || '').trim();
            }

            function joinParts(parts, separator) {
                return parts.map(compactText).filter(Boolean).join(separator || ' ');
            }

            function formatReference(prefix, refValue, fallbackValue) {
                var value = compactText(refValue) || compactText(fallbackValue);
                return value ? (prefix + value) : '—';
            }

            function metaLine(iconClass, value) {
                if (!compactText(value)) {
                    return '';
                }
                return '<div class="imm-copro-meta-line"><i class="fas ' + iconClass + '"></i><span>' + escapeHtml(
                    value) + '</span></div>';
            }

            var items = [];
            var index = 0;

            (immeubleData.companies || []).forEach(function(company) {
                var companyId = compactText(company.idCompany);
                var companyName = compactText(company.name) || 'Société sans nom';
                items.push({
                    index: ++index,
                    segmentLabel: 'Copropriétaire',
                    segmentClass: 'badge-primary',
                    type: 'Company',
                    typeLabel: 'Société',
                    typeClass: 'company',
                    id: companyId,
                    reference: formatReference('COM', company.numeroCompany, companyId),
                    primaryName: companyName,
                    secondary: compactText(company.numeroSiret) ? ('SIRET ' + compactText(company
                        .numeroSiret)) : '',
                    email: compactText(company.email),
                    telephone: compactText(company.businessPhone),
                    address: joinParts([company.businessLine1, company.businessPostalCode, company
                        .businessCity
                    ], ', '),
                    aside: compactText(company.commentaire),
                    ownerName: companyName,
                    ficheUrl: buildRecordUrlByType('Company', companyId)
                });
            });

            (immeubleData.contacts || []).forEach(function(contact) {
                var contactId = compactText(contact.idContact);
                var fullName = joinParts([contact.prenom, contact.nom], ' ');
                items.push({
                    index: ++index,
                    segmentLabel: 'Copropriétaire',
                    segmentClass: 'badge-primary',
                    type: 'Contact',
                    typeLabel: 'Contact',
                    typeClass: 'contact',
                    id: contactId,
                    reference: formatReference('CNT', contact.numeroContact, contactId),
                    primaryName: fullName || 'Contact sans nom',
                    secondary: compactText(contact.emailSecondaire),
                    email: compactText(contact.email),
                    telephone: compactText(contact.tel),
                    address: joinParts([contact.adresse, contact.codePostal, contact.ville], ', '),
                    aside: compactText(contact.commentaire),
                    ownerName: fullName || 'Contact',
                    ficheUrl: buildRecordUrlByType('Contact', contactId)
                });
            });

            (immeubleData.locatairesCompany || []).forEach(function(company) {
                var companyId = compactText(company.idCompany);
                var companyName = compactText(company.name) || 'Société sans nom';
                items.push({
                    index: ++index,
                    segmentLabel: 'Autre occupant',
                    segmentClass: 'badge-dark',
                    type: 'Company',
                    typeLabel: 'Société',
                    typeClass: 'company',
                    id: companyId,
                    reference: formatReference('COM', company.numeroCompany, companyId),
                    primaryName: companyName,
                    secondary: compactText(company.numeroSiret) ? ('SIRET ' + compactText(company
                        .numeroSiret)) : '',
                    email: compactText(company.email),
                    telephone: compactText(company.businessPhone),
                    address: joinParts([company.businessLine1, company.businessPostalCode, company
                        .businessCity
                    ], ', '),
                    aside: compactText(company.category),
                    ownerName: companyName,
                    ficheUrl: buildRecordUrlByType('Company', companyId)
                });
            });

            (immeubleData.locatairesContact || []).forEach(function(contact) {
                var contactId = compactText(contact.idContact);
                var fullName = joinParts([contact.prenom, contact.nom], ' ');
                items.push({
                    index: ++index,
                    segmentLabel: 'Autre occupant',
                    segmentClass: 'badge-dark',
                    type: 'Contact',
                    typeLabel: 'Contact',
                    typeClass: 'contact',
                    id: contactId,
                    reference: formatReference('CNT', contact.numeroContact, contactId),
                    primaryName: fullName || 'Contact sans nom',
                    secondary: compactText(contact.emailSecondaire),
                    email: compactText(contact.email),
                    telephone: compactText(contact.tel),
                    address: joinParts([contact.adresse, contact.codePostal, contact.ville], ', '),
                    aside: compactText(contact.statut),
                    ownerName: fullName || 'Contact',
                    ficheUrl: buildRecordUrlByType('Contact', contactId)
                });
            });

            $('#tableAllOccupantsHead').html('<tr>' +
                '<th>#</th>' +
                '<th>Segment</th>' +
                '<th>Type</th>' +
                '<th>Référence</th>' +
                '<th>Identité</th>' +
                '<th>Coordonnées</th>' +
                '<th>Adresse / commentaire</th>' +
                '<th>Actions</th>' +
                '</tr>');

            var bodyHtml = '';
            if (items.length === 0) {
                bodyHtml = '<tr><td colspan="8" class="imm-table-empty">Aucune donnée trouvée.</td></tr>';
            } else {
                items.forEach(function(item) {
                    var typeIcon = item.type === 'Company' ? 'fa-building' : 'fa-user';
                    var typeBadge = '<span class="imm-type-pill ' + item.typeClass + '"><i class="fas ' +
                        typeIcon + '"></i>' + escapeHtml(item.typeLabel) + '</span>';
                    var segmentBadge = '<span class="badge ' + item.segmentClass + '">' + escapeHtml(item
                        .segmentLabel) + '</span>';
                    var identityHtml = '<div class="imm-copro-primary">' + escapeHtml(item.primaryName) +
                        '</div>';
                    if (item.secondary) {
                        identityHtml += '<div class="imm-copro-secondary">' + escapeHtml(item.secondary) +
                            '</div>';
                    }

                    var contactHtml = '';
                    contactHtml += metaLine('fa-envelope', item.email);
                    contactHtml += metaLine('fa-phone', item.telephone);
                    if (!contactHtml) {
                        contactHtml = '<div class="imm-copro-secondary">Coordonnées non renseignées</div>';
                    }

                    var locationHtml = item.address ?
                        '<div class="imm-copro-primary" style="font-size: 0.96rem;">' + escapeHtml(item
                            .address) + '</div>' :
                        '<div class="imm-copro-secondary">Adresse non renseignée</div>';
                    if (item.aside) {
                        locationHtml += '<div class="imm-copro-secondary">' + escapeHtml(item.aside) +
                            '</div>';
                    }

                    var actions = '';
                    if (item.id) {
                        actions = '<div class="imm-action-group">';
                        if (item.ficheUrl) {
                            actions += '<a class="btn btn-sm btn-outline-secondary imm-icon-btn" href="' +
                                item.ficheUrl + '" title="Ouvrir la fiche"><i class="fas fa-eye"></i></a>';
                        }
                        actions +=
                            '<button type="button" class="btn btn-sm btn-outline-primary btn-view-lots imm-icon-btn" title="Voir les lots" data-id="' +
                            escapeHtml(item.id) + '" data-type="' + item.type + '" data-name="' +
                            escapeHtml(item.ownerName) + '"><i class="fas fa-th-large"></i></button>';
                        actions += '</div>';
                    }

                    bodyHtml += '<tr class="clickable-row" data-id="' + escapeHtml(item.id) +
                        '" data-type="' + item.type + '">' +
                        '<td><span class="imm-row-index">' + item.index + '</span></td>' +
                        '<td>' + segmentBadge + '</td>' +
                        '<td>' + typeBadge + '</td>' +
                        '<td><span class="imm-copro-soft">' + escapeHtml(item.reference) + '</span></td>' +
                        '<td>' + identityHtml + '</td>' +
                        '<td>' + contactHtml + '</td>' +
                        '<td>' + locationHtml + '</td>' +
                        '<td>' + actions + '</td>' +
                        '</tr>';
                });
            }

            $('#tableAllOccupantsBody').html(bodyHtml);
            $('#tableAllOccupantsTitle').text('Tous les copropriétaires et autres occupants (' + items.length +
                ')');

            if (items.length > 0) {
                dataTableAllOccupants = $('#tableAllOccupants').DataTable({
                    "oLanguage": {
                        "sZeroRecords": "Aucune donnée !",
                        "sProcessing": "En cours...",
                        "sLengthMenu": "Nombre d'éléments _MENU_ ",
                        "sInfo": "Affichage de _START_ à _END_ sur _TOTAL_ entrées",
                        "sInfoEmpty": "Affichage de 0 à 0 sur 0 entrée",
                        "sInfoFiltered": "(filtré à partir de _MAX_ total entrées)",
                        "sSearch": "Recherche:",
                    },
                    "language": {
                        "paginate": {
                            "previous": "<<",
                            "next": ">>"
                        }
                    },
                    "processing": false,
                    "serverSide": false,
                    "aLengthMenu": [
                        [5, 10, 25, 50, 100, -1],
                        [5, 10, 25, 50, 100, "Tous"]
                    ],
                    "iDisplayLength": 25
                });

                var tableContainer = $(".large-table-container-all-occupants");
                var tableElement = $(".large-table-container-all-occupants table");
                var fakeContainer = $(".large-table-fake-top-scroll-container-all-occupants");
                var fakeDiv = $(".large-table-fake-top-scroll-container-all-occupants div");
                var tableWidth = tableElement.width() + 50;
                fakeDiv.width(tableWidth);
                fakeContainer.off('scroll').on('scroll', function() {
                    tableContainer.scrollLeft(fakeContainer.scrollLeft());
                });
            }

            bindAllOccupantsRowClickHandler();
            bindViewLotsHandler();
        }

        $('#sectionsAccordion').on('show.bs.collapse', function(e) {
            $(e.target).prev('.card-header').find('.fa-chevron-right').removeClass('fa-chevron-right')
                .addClass('fa-chevron-down');
        });

        $('#sectionsAccordion').on('hide.bs.collapse', function(e) {
            $(e.target).prev('.card-header').find('.fa-chevron-down').removeClass('fa-chevron-down')
                .addClass('fa-chevron-right');
        });

        // Fonction pour attacher le gestionnaire du bouton "Voir lots"
        function bindViewLotsHandler() {
            // Retirer les anciens gestionnaires pour éviter les doublons
            $(document).off('click', '.btn-view-lots');

            // Attacher le nouveau gestionnaire avec délégation d'événement
            $(document).on('click', '.btn-view-lots', function(e) {
                e.preventDefault();
                e.stopPropagation();

                console.log('Bouton "Voir lots" cliqué');

                var id = $(this).data('id');
                var type = $(this).data('type');
                var name = $(this).data('name') || '';

                console.log('ID:', id, 'Type:', type, 'Name:', name);

                if (!id || !type) {
                    alert('Erreur: ID ou type manquant');
                    console.error('ID ou type manquant - ID:', id, 'Type:', type);
                    return;
                }

                $('#lotsModalOwnerName').text(name);
                $('#lotsModalContent').html(
                    '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="sr-only">Chargement...</span></div></div>'
                );

                // Vérifier que le modal existe
                if ($('#lotsModal').length === 0) {
                    console.error('Le modal #lotsModal n\'existe pas');
                    alert('Erreur: Le modal n\'a pas été trouvé');
                    return;
                }

                console.log('Ouverture du modal');
                $('#lotsModal').modal('show');

                var url = '';
                if (type === 'Company') {
                    url =
                        '<?= URLROOT ?>/json/campagne_cabinet_bruno/CampagneCb.php?action=getLotsByCompany&idCompany=' +
                        id;
                } else if (type === 'Contact') {
                    url =
                        '<?= URLROOT ?>/json/campagne_cabinet_bruno/CampagneCb.php?action=getLotsByContact&idContact=' +
                        id;
                }

                if (url) {
                    $.ajax({
                        url: url,
                        type: 'GET',
                        dataType: 'json',
                        success: function(lots) {
                            if (!lots || lots.length === 0) {
                                $('#lotsModalContent').html(
                                    '<div class="alert alert-info">Aucun lot trouvé pour ce ' +
                                    (type === 'Company' ? 'company' : 'contact') + '.</div>'
                                );
                            } else {
                                var html =
                                    '<div class="table-responsive"><table class="table table-bordered table-striped">';
                                html += '<thead class="thead-light"><tr>';
                                html += '<th>Numéro App</th>';
                                html += '<th>Étage</th>';
                                html += '<th>Code Porte</th>';
                                html += '<th>Bâtiment</th>';
                                html += '<th>Tantième</th>';
                                html += '<th>Occupant</th>';
                                html += '<th>Liaison</th>';
                                html += '</tr></thead>';
                                html += '<tbody>';

                                var totalTantieme = 0;
                                lots.forEach(function(lot) {
                                    var tantieme = lot.tantieme;
                                    totalTantieme += tantieme;

                                    html += '<tr>';
                                    html += '<td>' + escapeHtml(lot.numeroApp || '') +
                                        '</td>';
                                    html += '<td>' + escapeHtml(lot.etage || '') +
                                        '</td>';
                                    html += '<td>' + escapeHtml(lot.codePorte || '') +
                                        '</td>';
                                    html += '<td>' + escapeHtml(lot.batiment || '') +
                                        '</td>';
                                    html += '<td>' + escapeHtml(lot.tantieme || '') +
                                        '</td>';
                                    html += '<td>' + escapeHtml(lot.occupant || '') +
                                        '</td>';
                                    html += '<td><span class="badge badge-info">' +
                                        escapeHtml(lot.liaison || 'N/A') +
                                        '</span></td>';
                                    html += '</tr>';
                                });

                                html += '</tbody></table></div>';
                                html += '<div class="mt-2"><strong>Total: ' + lots.length +
                                    ' lot(s)</strong></div>';
                                html += '<div class="mt-2"><strong>Total tantièmes: ' +
                                    totalTantieme + '</strong></div>';
                                $('#lotsModalContent').html(html);
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('Erreur lors du chargement des lots:', error);
                            $('#lotsModalContent').html(
                                '<div class="alert alert-danger">Erreur lors du chargement des lots. Veuillez réessayer.</div>'
                            );
                        }
                    });
                }
            });
        }

        // Attacher le gestionnaire au chargement initial
        bindViewLotsHandler();

        // Gestion du sidebar pour afficher/masquer les sections
        const navLinks = document.querySelectorAll('[data-section]');
        const contentSections = document.querySelectorAll('.content-section');
        const sidebarStorageKey = 'cb-immeuble-section-<?= (int)($immeuble->idImmeuble ?? 0) ?>';
        let historyTableInitialized = false;

        const activateSection = (sectionId) => {
            if (!sectionId) return;
            const target = document.getElementById(sectionId);
            if (!target) return;

            navLinks.forEach(l => l.classList.remove('active'));
            contentSections.forEach(section => section.classList.remove('active'));

            const link = document.querySelector(`[data-section="${sectionId}"]`);
            if (link) link.classList.add('active');
            target.classList.add('active');

            try {
                sessionStorage.setItem(sidebarStorageKey, sectionId);
            } catch (e) {}
        };


        navLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();

                // Retirer 'active' de tous les liens et sections
                navLinks.forEach(l => l.classList.remove('active'));
                contentSections.forEach(section => section.classList.remove('active'));

                this.classList.add('active');
                const sectionId = this.getAttribute('data-section');
                document.getElementById(sectionId).classList.add('active');

                if (sectionId === 'history' && !historyTableInitialized) {
                    setTimeout(function() {
                        if ($('#dataTable9').length > 0 && !$.fn.DataTable.isDataTable(
                                '#dataTable9')) {
                            $('#dataTable9').DataTable({
                                "oLanguage": {
                                    "sZeroRecords": "Aucune donnée !",
                                    "sProcessing": "En cours...",
                                    "sLengthMenu": "Nombre d'éléments _MENU_ ",
                                    "sInfo": "Affichage de _START_ à _END_ sur _TOTAL_ entrées",
                                    "sInfoEmpty": "Affichage de 0 à 0 sur 0 entrée",
                                    "sInfoFiltered": "(filtré à partir de _MAX_ total entrées)",
                                    "sSearch": "Recherche:",
                                },
                                "language": {
                                    "paginate": {
                                        "previous": "<<",
                                        "next": ">>"
                                    }
                                },
                                "processing": false,
                                "serverSide": false,
                                "order": [
                                    [3, "desc"]
                                ],
                                "aLengthMenu": [
                                    [5, 10, 25, 50, 100, -1],
                                    [5, 10, 25, 50, 100, "Tous"]
                                ],
                                "iDisplayLength": 25
                            });
                            historyTableInitialized = true;
                        }
                    }, 100);
                }

                if (sectionId === 'ricView') {
                    setTimeout(function() {
                        if ($('#dataTableReunions').length > 0 && !$.fn.DataTable
                            .isDataTable('#dataTableReunions')) {
                            $('#dataTableReunions').DataTable({
                                "oLanguage": {
                                    "sZeroRecords": "Aucune donnée !",
                                    "sProcessing": "En cours...",
                                    "sLengthMenu": "Nombre d'éléments _MENU_ ",
                                    "sInfo": "Affichage de _START_ à _END_ sur _TOTAL_ entrées",
                                    "sInfoEmpty": "Affichage de 0 à 0 sur 0 entrée",
                                    "sInfoFiltered": "(filtré à partir de _MAX_ total entrées)",
                                    "sSearch": "Recherche:",
                                },
                                "language": {
                                    "paginate": {
                                        "previous": "<<",
                                        "next": ">>"
                                    }
                                },
                                "processing": false,
                                "serverSide": false,
                                "order": [
                                    [4, "desc"]
                                ],
                                "aLengthMenu": [
                                    [5, 10, 25, 50, 100, -1],
                                    [5, 10, 25, 50, 100, "Tous"]
                                ],
                                "iDisplayLength": 25
                            });
                        }
                    }, 100);
                }

                if (sectionId === 'lot') {
                    setTimeout(function() {
                        if ($('#tableLots').length > 0 && !$.fn.DataTable.isDataTable(
                                '#tableLots')) {
                            $('#tableLots').DataTable({
                                "oLanguage": {
                                    "sZeroRecords": "Aucune donnée !",
                                    "sProcessing": "En cours...",
                                    "sLengthMenu": "Nombre d'éléments _MENU_ ",
                                    "sInfo": "Affichage de _START_ à _END_ sur _TOTAL_ entrées",
                                    "sInfoEmpty": "Affichage de 0 à 0 sur 0 entrée",
                                    "sInfoFiltered": "(filtré à partir de _MAX_ total entrées)",
                                    "sSearch": "Recherche:",
                                },
                                "language": {
                                    "paginate": {
                                        "previous": "<<",
                                        "next": ">>"
                                    }
                                },
                                "processing": false,
                                "serverSide": false,
                                "aLengthMenu": [
                                    [5, 10, 25, 50, 100, -1],
                                    [5, 10, 25, 50, 100, "Tous"]
                                ],
                                "iDisplayLength": 25
                            });
                        }
                    }, 100);
                }
            });
        });

        var initialSection = '';
        if (window.location.hash) {
            initialSection = window.location.hash.replace('#', '').trim();
        }

        if (!initialSection) {
            try {
                initialSection = sessionStorage.getItem(sidebarStorageKey) || '';
            } catch (e) {}
        }

        if (!initialSection && navLinks.length > 0) {
            initialSection = navLinks[0].getAttribute('data-section') || '';
        }

        if (initialSection) {
            activateSection(initialSection);
        }

    });
</script>