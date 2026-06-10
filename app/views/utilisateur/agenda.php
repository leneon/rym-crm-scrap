<?php
$chargerAgenda = isset($_GET['chargerAgenda']) && $_GET['chargerAgenda'] == '1';
$source = isset($_GET['source']) ? $_GET['source'] : 'wbcc'; // Par défaut, utiliser 'wbcc'
$userConnected = $_SESSION["connectedUser"];
?>

<div id="section-agenda" style="<?= $chargerAgenda ? '' : '' ?>">
    <iframe id="iframe-agenda"
        src="<?= URLROOT_GESTION_WBCC_CB . "/Home/connexion?chargerAgenda=1&source=$source&userId=$userConnected->idUtilisateur&fullName=$userConnected->fullName&libelleRole=$userConnected->libelleRole&login=$userConnected->login&isInterne=$userConnected->isInterne"  ?>"
        width="100%" height="800" frameborder="0"></iframe>
</div>