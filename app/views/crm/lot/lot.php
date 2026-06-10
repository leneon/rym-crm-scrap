<?php
$lotContextType = strtolower((string)($documentContext ?? ''));
$lotContextId = (int)($documentContextId ?? 0);
$lotItems = $data['lots'] ?? [];
$lotOwnerLabel = 'Fiche';
if ($lotContextType === 'contact') {
    $lotOwnerLabel = trim((string)($data['contact']->prenom ?? '') . ' ' . (string)($data['contact']->nom ?? '')) ?: 'Contact';
} elseif ($lotContextType === 'company') {
    $lotOwnerLabel = (string)($data['company']->name ?? 'Société');
}

$lotSummaryImmeubles = [];
$totalTantiemes = 0.0;
$hasTantiemes = false;

foreach ($lotItems as $lot) {
    $immeubleId = (int)($lot->idImmeubleF ?? $lot->idImmeuble ?? 0);
    if ($immeubleId > 0) {
        $immeubleLabel = trim((string)($lot->numeroImmeuble ?? ''));
        if ($immeubleLabel === '') {
            $immeubleLabel = trim((string)($lot->nomImmeubleSyndic ?? ''));
        }
        if ($immeubleLabel === '') {
            $immeubleLabel = 'Immeuble';
        }
        $adresse = trim((string)($lot->adresseImmeuble ?? ''));
        $lotSummaryImmeubles[$immeubleId] = trim($immeubleLabel . ($adresse !== '' ? ' · ' . $adresse : ''));
    }

    $tantiemeRaw = str_replace(',', '.', (string)($lot->tantieme ?? ''));
    if ($tantiemeRaw !== '' && is_numeric($tantiemeRaw)) {
        $totalTantiemes += (float)$tantiemeRaw;
        $hasTantiemes = true;
    }
}

$lotTableId = 'crmLotTable_' . $lotContextType . '_' . $lotContextId;
?>

<div class="card shadow-sm border-0 crm-section-card">
    <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center flex-wrap" style="gap:.75rem;">
        <h5 class="mb-0"><i class="fas fa-th-large mr-2"></i>Lots liés</h5>
        <div class="crm-toolbar">
            <span class="crm-data-badge">Fiche : <?= htmlspecialchars($lotOwnerLabel, ENT_QUOTES, 'UTF-8') ?></span>
            <span class="crm-data-badge">Lots : <?= count($lotItems) ?></span>
            <span class="crm-data-badge">Immeubles : <?= count($lotSummaryImmeubles) ?></span>
            <?php if ($hasTantiemes): ?>
                <span class="crm-data-badge">Tantièmes : <?= htmlspecialchars(number_format($totalTantiemes, 2, ',', ' '), ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($lotItems)): ?>
            <div class="alert alert-info mb-0">
                Aucun lot lié à cette fiche pour le moment.
            </div>
        <?php else: ?>
            <div class="row mb-3">
                <div class="col-md-4 mb-3">
                    <div class="border rounded h-100 p-3 bg-light">
                        <div class="text-muted text-uppercase small font-weight-bold mb-1">Volume</div>
                        <div class="h4 mb-1"><?= count($lotItems) ?></div>
                        <div class="small text-muted">lots rattachés à cette fiche</div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="border rounded h-100 p-3 bg-light">
                        <div class="text-muted text-uppercase small font-weight-bold mb-1">Parc adressé</div>
                        <div class="h4 mb-1"><?= count($lotSummaryImmeubles) ?></div>
                        <div class="small text-muted">immeuble<?= count($lotSummaryImmeubles) > 1 ? 's' : '' ?> distinct<?= count($lotSummaryImmeubles) > 1 ? 's' : '' ?></div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="border rounded h-100 p-3 bg-light">
                        <div class="text-muted text-uppercase small font-weight-bold mb-1">Vue CRM</div>
                        <div class="small text-muted">Même logique de lecture que la fiche immeuble, avec accès direct aux immeubles liés.</div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="<?= htmlspecialchars($lotTableId, ENT_QUOTES, 'UTF-8') ?>" width="100%" cellspacing="0">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Immeuble</th>
                            <th>Adresse</th>
                            <th>Lot</th>
                            <th>Étage</th>
                            <th>Porte</th>
                            <th>Bâtiment</th>
                            <th>Tantième</th>
                            <th>Occupant</th>
                            <th>Liaison</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lotItems as $index => $lot): ?>
                            <?php
                            $immeubleId = (int)($lot->idImmeubleF ?? $lot->idImmeuble ?? 0);
                            $immeubleLabel = trim((string)($lot->numeroImmeuble ?? ''));
                            if ($immeubleLabel === '') {
                                $immeubleLabel = trim((string)($lot->nomImmeubleSyndic ?? ''));
                            }
                            if ($immeubleLabel === '') {
                                $immeubleLabel = $immeubleId > 0 ? 'Immeuble lié' : '—';
                            }
                            $adresseImmeuble = trim((string)($lot->adresseImmeuble ?? ''));
                            $liaisonLabel = trim((string)($lot->liaison ?? ''));
                            ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars($immeubleLabel, ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <div><?= htmlspecialchars($adresseImmeuble !== '' ? $adresseImmeuble : '—', ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td><?= htmlspecialchars((string)($lot->numeroApp ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string)($lot->etage ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string)($lot->codePorte ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string)($lot->batiment ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string)($lot->tantieme ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string)($lot->occupant ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <?php if ($liaisonLabel !== ''): ?>
                                        <span class="badge badge-info"><?= htmlspecialchars($liaisonLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($immeubleId > 0): ?>
                                        <a class="btn btn-sm btn-outline-dark crm-btn-icon" target="_blank" rel="noopener" href="<?= URLROOT ?>/CampagneCb/detailImmeuble/<?= $immeubleId ?>" title="Ouvrir la fiche immeuble">
                                            <i class="fas fa-building mr-1"></i>Fiche immeuble
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    function initLotTable() {
        if (typeof window.jQuery === 'undefined' || !window.jQuery.fn || !window.jQuery.fn.DataTable) {
            return;
        }
        var selector = '#<?= addslashes($lotTableId) ?>';
        if (window.jQuery(selector).length && !window.jQuery.fn.DataTable.isDataTable(selector)) {
            window.jQuery(selector).DataTable({
                pageLength: 25,
                order: [[1, 'asc'], [3, 'asc']],
                responsive: true,
                language: {
                    emptyTable: 'Aucun lot disponible',
                    info: '_START_ à _END_ sur _TOTAL_ lots',
                    infoEmpty: '0 lot',
                    lengthMenu: '_MENU_ lots',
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
    }

    if (document.getElementById('lot') && document.getElementById('lot').classList.contains('active')) {
        initLotTable();
    }

    document.querySelectorAll('#sidebar [data-section="lot"]').forEach(function(link) {
        link.addEventListener('click', function() {
            window.setTimeout(initLotTable, 80);
        });
    });
});
</script>
