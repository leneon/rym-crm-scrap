<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">
    <link rel="apple-touch-icon" sizes="76x76" href="<?= URLROOT ?>/images/logo_rym_holding.jpg">
    <link rel="icon" type="image/png" href="<?= URLROOT ?>/images/logo_rym_holding.jpg">
    <title><?= SITENAME ?></title>
    <link href="<?= URLROOT ?>/assets/vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link
        href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"
        rel="stylesheet">
    <link href="<?= URLROOT ?>/assets/css/sb-admin-2.css?v1.0" rel="stylesheet">
    <link href="<?= URLROOT ?>/assets/css/cv.css" rel="stylesheet">
    <link href="<?= URLROOT ?>/assets/css/style.css" rel="stylesheet">
    <link href="<?= URLROOT ?>/assets/css/style2.css" rel="stylesheet">
    <link href="<?= URLROOT ?>/assets/css/style3.css" rel="stylesheet">
    <link href="<?= URLROOT ?>/assets/css/style5.css" rel="stylesheet">
    <link href="<?= URLROOT ?>/assets/css/sommaire.css" rel="stylesheet">
    <link href="<?= URLROOT ?>/assets/css/sommaireSidebar.css" rel="stylesheet">
    <link href="<?= URLROOT ?>/assets/css/projet.css" rel="stylesheet">
    <link href="<?= URLROOT ?>/assets/css/tail.css" rel="stylesheet">
    <link href="<?= URLROOT ?>/assets/css/chat-script.css" rel="stylesheet">
    <link href="<?= URLROOT ?>/assets/css/scriptCampagne.css?v=1.3" rel="stylesheet">
    <link href="<?= URLROOT ?>/public/assets/css/document-viewer.css" rel="stylesheet">
    <link href="<?= URLROOT ?>/public/assets/vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">
    <!-- <link href="<?= URLROOT ?>/assets/css/modalAgenda.css?v=1.2" rel="stylesheet"> -->

    <!-- Debut date Espoir picker -->
    <link rel="stylesheet" type="text/css" href="<?= URLROOT ?>/assets/vendor/datepicker/jquery.timepicker.css" />
    <link rel="stylesheet" type="text/css"
        href="<?= URLROOT ?>/assets/vendor/datepicker/documentation-assets/bootstrap-datepicker.css" />
    <!-- Fin Debut Espoir date picker -->
    <script src="<?= URLROOT ?>/public/assets/vendor/jquery/jquery.min.js"></script>
    <?php
    $__crm_gmaps_key = defined('CLE_API_GOOGLE') ? trim((string) CLE_API_GOOGLE) : '';
    if ($__crm_gmaps_key !== '') :
    ?>
    <script>
        window.initGoogleMaps = window.initGoogleMaps || function() {};
    </script>
    <script
        src="https://maps.googleapis.com/maps/api/js?key=<?= htmlspecialchars($__crm_gmaps_key, ENT_QUOTES, 'UTF-8') ?>&libraries=places&loading=async&callback=initGoogleMaps"
        async
        defer></script>
    <?php endif; ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.3/xlsx.full.min.js"></script>
    <script src="https://bossanova.uk/jspreadsheet/v5/jspreadsheet.js"></script>
    <script src="<?= URLROOT ?>/assets/js/jsuites.js"></script>
    <link rel="stylesheet" href="https://bossanova.uk/jspreadsheet/v5/jspreadsheet.css" type="text/css" />
    <link rel="stylesheet" href="<?= URLROOT ?>/assets/css/jsuites.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Material+Icons" />
    <!-- DataTables : chargé en fin de <head> après jQuery (et libs tierces) pour que $.fn.DataTable existe avant les scripts du corps de page -->
    <script src="<?= URLROOT ?>/public/assets/vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="<?= URLROOT ?>/public/assets/vendor/datatables/dataTables.bootstrap4.min.js"></script>
</head>

<body id="page-top">


    <script>
    </script>