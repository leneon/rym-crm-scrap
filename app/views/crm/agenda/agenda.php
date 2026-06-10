<?php
$agendaContextType = strtolower((string)($documentContext ?? ''));
$agendaContextId = (int)($documentContextId ?? 0);
$agendaEvents = $data['agendaEvents'] ?? [];
$agendaEntityLabel = 'Fiche';
if ($agendaContextType === 'contact') {
    $agendaEntityLabel = trim((string)($data['contact']->prenom ?? '') . ' ' . (string)($data['contact']->nom ?? '')) ?: 'Contact';
} elseif ($agendaContextType === 'company') {
    $agendaEntityLabel = (string)($data['company']->name ?? 'Société');
}

$today = date('Y-m-d');
$upcomingEvents = [];
$pastEvents = [];
$visioCount = 0;

foreach ($agendaEvents as $event) {
    $dateEvent = substr((string)($event->dateEvenement ?? ''), 0, 10);
    $isVisio = !empty($event->isVisio) || !empty($event->lienVisio) || !empty($event->typeVisio);
    if ($isVisio) {
        $visioCount++;
    }
    if ($dateEvent !== '' && $dateEvent < $today) {
        $pastEvents[] = $event;
    } else {
        $upcomingEvents[] = $event;
    }
}

$agendaTableUpcomingId = 'crmAgendaUpcoming_' . $agendaContextType . '_' . $agendaContextId;
$agendaTablePastId = 'crmAgendaPast_' . $agendaContextType . '_' . $agendaContextId;

$formatAgendaDate = function ($value) {
    $value = trim((string)$value);
    if ($value === '') {
        return '—';
    }
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
    return date('d/m/Y', $timestamp);
};

$formatAgendaTime = function ($value) {
    $value = trim((string)$value);
    if ($value === '') {
        return '—';
    }
    if (preg_match('/^\d{2}:\d{2}/', $value, $matches)) {
        return $matches[0];
    }
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
    return date('H:i', $timestamp);
};

$renderAgendaRows = function (array $events, $contextType) use ($formatAgendaDate, $formatAgendaTime) {
    foreach ($events as $index => $event) {
        $relationLabel = trim((string)($event->relationAgenda ?? ''));
        if ($relationLabel === '') {
            $relationLabel = $contextType === 'contact' ? 'Contact lié' : 'Société liée';
        }
        $typeEvenement = trim((string)($event->typeEvenement ?? $event->type ?? ''));
        $titre = trim((string)($event->titreEvenement ?? ''));
        $lieu = trim((string)($event->lieu ?? ''));
        $organisateur = trim((string)($event->organisateur ?? ''));
        $participants = (int)($event->nbParticipantsAssocies ?? 0);
        $description = trim(strip_tags((string)($event->description ?? '')));
        $descriptionShort = function_exists('mb_substr') ? mb_substr($description, 0, 140) : substr($description, 0, 140);
        $hasVisio = !empty($event->isVisio) || !empty($event->lienVisio) || !empty($event->typeVisio);
        ?>
        <tr>
            <td><?= $index + 1 ?></td>
            <td>
                <div class="font-weight-bold"><?= htmlspecialchars($titre !== '' ? $titre : 'Sans titre', ENT_QUOTES, 'UTF-8') ?></div>
                <?php if ($descriptionShort !== ''): ?>
                    <div class="small text-muted"><?= htmlspecialchars($descriptionShort . ((function_exists('mb_strlen') ? mb_strlen($description) : strlen($description)) > 140 ? '…' : ''), ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($typeEvenement !== '' ? $typeEvenement : '—', ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= $formatAgendaDate($event->dateEvenement ?? '') ?></td>
            <td>
                <?= $formatAgendaTime($event->heureDebutEvenement ?? '') ?>
                <?php if (!empty($event->heureFinEvenement)): ?>
                    <span class="text-muted">→ <?= $formatAgendaTime($event->heureFinEvenement ?? '') ?></span>
                <?php endif; ?>
            </td>
            <td>
                <?php if ($lieu !== ''): ?>
                    <div><?= htmlspecialchars($lieu, ENT_QUOTES, 'UTF-8') ?></div>
                <?php else: ?>
                    <div class="text-muted">—</div>
                <?php endif; ?>
                <?php if ($hasVisio): ?>
                    <div class="small mt-1">
                        <span class="badge badge-primary">Visio</span>
                        <?php if (!empty($event->lienVisio)): ?>
                            <a class="ml-1" href="<?= htmlspecialchars((string)$event->lienVisio, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">Ouvrir</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </td>
            <td>
                <div><?= htmlspecialchars($organisateur !== '' ? $organisateur : '—', ENT_QUOTES, 'UTF-8') ?></div>
                <?php if ($participants > 0): ?>
                    <div class="small text-muted"><?= $participants ?> participant<?= $participants > 1 ? 's' : '' ?></div>
                <?php endif; ?>
            </td>
            <td>
                <span class="badge badge-info"><?= htmlspecialchars(ucfirst($relationLabel), ENT_QUOTES, 'UTF-8') ?></span>
            </td>
        </tr>
        <?php
    }
};
?>

<div class="card shadow-sm border-0 crm-section-card">
    <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center flex-wrap" style="gap:.75rem;">
        <h5 class="mb-0"><i class="fas fa-calendar-alt mr-2"></i>Agenda</h5>
        <div class="crm-toolbar">
            <span class="crm-data-badge">Fiche : <?= htmlspecialchars($agendaEntityLabel, ENT_QUOTES, 'UTF-8') ?></span>
            <span class="crm-data-badge">Total : <?= count($agendaEvents) ?></span>
            <span class="crm-data-badge">À venir : <?= count($upcomingEvents) ?></span>
            <span class="crm-data-badge">Passés : <?= count($pastEvents) ?></span>
            <span class="crm-data-badge">Visio : <?= $visioCount ?></span>
        </div>
    </div>
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap:.75rem;">
            <div class="text-muted">Lecture directe des événements agenda liés à cette fiche via <code>gestion_evenement_agenda</code>.</div>
            <a class="btn btn-outline-primary crm-btn-icon" href="<?= URLROOT ?>/Utilisateur/agenda" target="_blank" rel="noopener">
                <i class="fas fa-external-link-alt mr-1"></i>Ouvrir l'agenda global
            </a>
        </div>

        <?php if (empty($agendaEvents)): ?>
            <div class="alert alert-info mb-0">Aucun événement agenda lié à cette fiche.</div>
        <?php else: ?>
            <div class="row mb-3">
                <div class="col-md-4 mb-3">
                    <div class="border rounded h-100 p-3 bg-light">
                        <div class="text-muted text-uppercase small font-weight-bold mb-1">À venir</div>
                        <div class="h4 mb-1"><?= count($upcomingEvents) ?></div>
                        <div class="small text-muted">événements à traiter ou à suivre</div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="border rounded h-100 p-3 bg-light">
                        <div class="text-muted text-uppercase small font-weight-bold mb-1">Passés</div>
                        <div class="h4 mb-1"><?= count($pastEvents) ?></div>
                        <div class="small text-muted">historique agenda de la fiche</div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="border rounded h-100 p-3 bg-light">
                        <div class="text-muted text-uppercase small font-weight-bold mb-1">Source CRM</div>
                        <div class="small text-muted">
                            Contact : <code>idContactF</code> ou <code>gestion_contacts_evenement</code><br>
                            Société : <code>idCompanyF</code>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <strong><i class="fas fa-bolt mr-2 text-warning"></i>Événements à venir</strong>
                    <span class="badge badge-primary"><?= count($upcomingEvents) ?></span>
                </div>
                <div class="card-body">
                    <?php if (empty($upcomingEvents)): ?>
                        <div class="alert alert-light border mb-0">Aucun événement à venir.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover" id="<?= htmlspecialchars($agendaTableUpcomingId, ENT_QUOTES, 'UTF-8') ?>" width="100%" cellspacing="0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Objet</th>
                                        <th>Type</th>
                                        <th>Date</th>
                                        <th>Horaire</th>
                                        <th>Lieu / visio</th>
                                        <th>Organisateur</th>
                                        <th>Relation</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $renderAgendaRows($upcomingEvents, $agendaContextType); ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <strong><i class="fas fa-history mr-2 text-secondary"></i>Événements passés</strong>
                    <span class="badge badge-secondary"><?= count($pastEvents) ?></span>
                </div>
                <div class="card-body">
                    <?php if (empty($pastEvents)): ?>
                        <div class="alert alert-light border mb-0">Aucun événement passé.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover" id="<?= htmlspecialchars($agendaTablePastId, ENT_QUOTES, 'UTF-8') ?>" width="100%" cellspacing="0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Objet</th>
                                        <th>Type</th>
                                        <th>Date</th>
                                        <th>Horaire</th>
                                        <th>Lieu / visio</th>
                                        <th>Organisateur</th>
                                        <th>Relation</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $renderAgendaRows($pastEvents, $agendaContextType); ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    function initAgendaTables() {
        if (typeof window.jQuery === 'undefined' || !window.jQuery.fn || !window.jQuery.fn.DataTable) {
            return;
        }

        ['#<?= addslashes($agendaTableUpcomingId) ?>', '#<?= addslashes($agendaTablePastId) ?>'].forEach(function(selector) {
            if (window.jQuery(selector).length && !window.jQuery.fn.DataTable.isDataTable(selector)) {
                window.jQuery(selector).DataTable({
                    pageLength: 10,
                    order: [[3, 'asc'], [4, 'asc']],
                    responsive: true,
                    language: {
                        emptyTable: 'Aucun événement disponible',
                        info: '_START_ à _END_ sur _TOTAL_ événements',
                        infoEmpty: '0 événement',
                        lengthMenu: '_MENU_ événements',
                        search: 'Rechercher :',
                        paginate: {
                            first: 'Premier',
                            last: 'Dernier',
                            next: 'Suivant',
                            previous: 'Précédent'
                        }
                    }
                });
            } else if (window.jQuery.fn.DataTable.isDataTable(selector)) {
                window.jQuery(selector).DataTable().columns.adjust();
            }
        });
    }

    if (document.getElementById('agenda') && document.getElementById('agenda').classList.contains('active')) {
        initAgendaTables();
    }

    document.querySelectorAll('#sidebar [data-section="agenda"]').forEach(function(link) {
        link.addEventListener('click', function() {
            window.setTimeout(initAgendaTables, 80);
        });
    });
});
</script>
