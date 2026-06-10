<!-- Main Navigation -->
<div id="wrapper">
    <?php
    if (Role::isConnected()) {
        $icon = 'fa fa-sign-out fa-1x';
        $text = 'Déconnexion';
        $lien = linkTo('Home', 'logout');
    }
    ?>

    <?php
    $ctrl = explode("/", $_SERVER['REQUEST_URI'])[2];
    $function = isset(explode("/", $_SERVER['REQUEST_URI'])[3]) ? explode("/", $_SERVER['REQUEST_URI'])[3] : "";
    $value1 = isset(explode("/", $_SERVER['REQUEST_URI'])[4]) ? explode("/", $_SERVER['REQUEST_URI'])[4] : "";
    $isShow = (($ctrl == "Objection" && $function == "gererObjections" && !empty($value1)) || ($ctrl == "Campagne" && ($function == "indexSociete" || $function == "script")) || ($ctrl == "Questionnaire" && $function == "getQuestionnaireBySociete") || ($ctrl == "Objection" && $function == "index")) ? false : true;

    Role::isConnected() && $isShow ? include_once APPROOT . '/views/inc/sideBar.php' : ''

    ?>
    <!-- Content Wrapper -->
    <div id="content-wrapper" class="d-flex flex-column">
        <!-- Main Content -->
        <div id="content">
            <?php
            Role::isConnected() && $isShow ? include_once APPROOT . '/views/inc/topBar.php' : '' ?>

            <!-- Main Navigation -->