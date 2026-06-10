<?php
$currentCompanyId = (int)($documentContextId ?? ($company->idCompany ?? 0));
?>

<?php if ($currentCompanyId > 0): ?>
    <iframe id="iframe-agenda" allow="clipboard-read; clipboard-write"
        src="<?= URLROOT . '/Campagne/script/18/' . $currentCompanyId ?>" width="100%" height="800"
        frameborder="0"></iframe>
<?php else: ?>
    <div class="alert alert-warning mb-0">
        ID société introuvable pour charger la campagne Rym Holding.
    </div>
<?php endif; ?>