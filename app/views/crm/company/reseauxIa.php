<?php
$companySocialLookupPanelId = 'crmCompanySocialLookupPanelSection';
$companySocialLookupTitle = 'Réseaux IA';
$companySocialLookupRootSelector = '#detailComp';
$companySocialLookupAutosave = false;
$companySocialLookupCompact = false;
$companySocialLookupIntro = 'Analyse web assistée : contrôle registre, site officiel, réseaux sociaux, commentaire IA et remplissage direct des champs de la fiche société.';
$companySocialLookupNarReferentiel = $data['narReferentiel'] ?? ($narReferentiel ?? []);
include APPROOT . '/views/crm/blocs/companySocialLookupPanel.php';
?>
<script>
(function() {
    function autoRunWhenActive() {
        const section = document.getElementById('reseaux_ia');
        if (!section) {
            return;
        }
        const panel = section.querySelector('[data-company-social-panel="1"]');
        if (!panel) {
            return;
        }

        const tryRun = function() {
            if (!section.classList.contains('active')) {
                return;
            }
            if (section.getAttribute('data-company-social-loaded') === '1') {
                return;
            }
            section.setAttribute('data-company-social-loaded', '1');
            if (typeof window.crmCompanySocialLookupRun === 'function') {
                window.crmCompanySocialLookupRun(panel);
            }
        };

        const observer = new MutationObserver(function() {
            tryRun();
        });
        observer.observe(section, { attributes: true, attributeFilter: ['class'] });
        tryRun();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', autoRunWhenActive);
    } else {
        autoRunWhenActive();
    }
})();
</script>
