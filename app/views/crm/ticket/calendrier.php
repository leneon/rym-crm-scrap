<?php
// $hidden = (isset($etape) && $etape != "") ? "" : "hidden";
// $hiddenFinal = (isset($etape) && $etape != "") ? "hidden" : "";
$active = "red";
?>
<link rel="stylesheet" type="text/css" href="<?= URLROOT ?>/assets/ticket/vendor/libs/multiselect/css/style.css">
<link rel="stylesheet" type="text/css" href="<?= URLROOT ?>/assets/ticket/vendor/libs/bootstrap/css/bootstrap.css" />
<link rel="stylesheet" type="text/css" href="<?= URLROOT ?>/assets/ticket/css/ticket.css" />
<link rel="stylesheet" type="text/css" href="<?= URLROOT ?>/assets/ticket/css/tenue-reunion.css" />
<link rel="stylesheet" type="text/css"
    href="<?= URLROOT ?>/assets/ticket/vendor/libs/datepicker/jquery.timepicker.css" />
<link rel="stylesheet" type="text/css"
    href="<?= URLROOT ?>/assets/ticket/vendor/libs/datepicker/documentation-assets/bootstrap-datepicker.css" />
<link rel="stylesheet" type="text/css" href="<?= URLROOT ?>/assets/ticket/vendor/libs/select2/select2.min.css"
    rel="stylesheet" />
<link rel="stylesheet" href="<?= URLROOT ?>/assets/ticket/vendor/libs/bootstrap/bootstrap-4.3.1/css/bootstrap.css" />

<!-- ======= Avantages Section ======= -->

<div class="section-title">
    <h2> <button onclick="location.href='<?= URLROOT ?>/Ticket2/index'">
            <i class="fas fa-fw fa-arrow-left" style="color: #0A1F44 "></i>
        </button><span><i class="fas fa-fw fa-envelope" style="color: #0A1F44 "></i></span> Programme de traitement
        (Tickets)</h2>
</div>

<a hidden
    href="<?= isset($_SESSION['BAK_URL_LISTE']) && $_SESSION['BAK_URL_LISTE'] != '' ? $_SESSION['BAK_URL_LISTE'] : URLROOT . '/Ticket/liste/' ?>"
    style="background: #0A1F44 ;" class="btn btn-primary" title="Ticket précédent"><i
        class='fas fa-angle-double-left'></i>
    Liste tickets
</a>
&nbsp;&nbsp;&nbsp;&nbsp;
<a hidden href="<?= URLROOT . '/Ticket/dashboard' ?>" style="background: #0A1F44 ;" class="btn btn-primary"
    title="Ticket précédent"><i class='fas fa-angle-double-left'></i>
    Aller au tableau de bord
</a>
<!-- <br><br> -->

<div class="card shadow mb-4">
    <div class="card-body">
        <div style="font-size: 20px;">
            <strong>Année:</strong>
            <select name="yearSelect" id="yearSelect" onchange="anneeChange()">
                <?php
                for ($i = date('Y'); $i < date('Y') + 5; $i++) {
                ?>
                    <option value="<?= $i ?>"><?= $i ?></option>
                <?php
                }
                ?>
            </select>
        </div>
        <hr>
        <div style="text-align: center;">
            <?php
            for ($i = 1; $i <= 12; $i++) {
            ?>
                <a href="javascript:void(0)" onclick="loadMois(<?= $i ?>)" id="btnMois_<?= $i ?>" class="btn btn-primary"
                    style="margin: 5px;"><?= moisEnChaine($i) ?></a>
            <?php
            }
            ?>
        </div>
        <hr>
        <div style="width: 100%; text-align: center;" id="containtCalendier">

        </div>
    </div>
</div>


<div class="modal fade" id="loaderModalLate" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Exécussion</h5>
            </div>
            <div class="modal-body">
                <div style="text-align: center;">
                    <img src="<?= URLROOT ?>/public/images/loader-image.gif" alt class="rounded-circle"
                        style="width: 100px;" />
                    <br><br>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="<?= URLROOT ?>/assets/ticket/vendor/libs/jquery/jquery.js"></script>
<script type="text/javascript" src="<?= URLROOT ?>/assets/ticket/vendor/libs/jquery/jquery.js"></script>
<script type="text/javascript" src="<?= URLROOT ?>/assets/ticket/vendor/libs/datepicker/jquery-3.5.1.min.js"></script>
<script type="text/javascript" src="<?= URLROOT ?>/assets/ticket/vendor/libs/bootstrap/js/bootstrap.js"></script>
<script type="text/javascript" src="<?= URLROOT ?>/assets/ticket/vendor/libs/datepicker/jquery.timepicker.js"></script>
<script type="text/javascript"
    src="<?= URLROOT ?>/assets/ticket/vendor/libs/datepicker/documentation-assets/bootstrap-datepicker.js"></script>
<script type="text/javascript" src="<?= URLROOT ?>/assets/ticket/js/datepair.js"></script>
<script type="text/javascript" src="<?= URLROOT ?>/assets/ticket/js/jquery.datepair.js"></script>
<script type="text/javascript" src="<?= URLROOT ?>/assets/ticket/vendor/libs/select2/select2.js"></script>
<script src="<?= URLROOT ?>/assets/ticket/vendor/js/bootstrap.js"></script>

<script>
    var oldMoisActif = 0;
    var defaultMois = <?= date('m') ?>;

    function saveProgramme(dateDeb, dateFin, responsabilite, employe) {
        $.ajax({
            url: '<?= URLROOT . "/public/json/ticket/Cron_Email.php?action=saveProgramme" ?>',
            data: {
                dateDeb: dateDeb,
                dateFin: dateFin,
                responsabilite: responsabilite,
                employe: employe,
                auteur: '<?= $_SESSION["nomUser"]->idContact ?>'
            },
            method: 'POST',
            beforeSend: function() {
                // $("#loaderModalLate").modal('show');
            },
            success: function(response) {
                console.log(response);
            },
        });
    }

    function anneeChange() {
        loadMois(defaultMois);
    }

    function loadMois(mois) {
        var annee = document.getElementById('yearSelect').value;
        var btnMoisActif = document.getElementById('btnMois_' + mois);
        var containtCalendier = document.getElementById('containtCalendier');
        if (oldMoisActif != 0) {
            document.getElementById('btnMois_' + oldMoisActif).classList = 'btn btn-primary';
        }
        btnMoisActif.classList = 'btn btn-success';
        oldMoisActif = mois;
        defaultMois = mois;
        $.ajax({
            url: '<?= URLROOT . "/public/json/ticket/Cron_Email.php?action=calendrierLoadMois" ?>',
            data: {
                annee: annee,
                mois: mois,
                userRole: '<?= $_SESSION["nomUser"]->role ?>',
                isAdmin: '<?= $_SESSION["nomUser"]->isAdmin ?>'
            },
            method: 'POST',
            beforeSend: function() {
                containtCalendier.innerHTML =
                    '<img src="<?= URLROOT ?>/public/images/loader-image.gif" alt class="rounded-circle" style="width: 100px;" /><br><br><p style="color: red; font-weight: bold;">Chargement en cours...</p>';
            },
            success: function(response) {
                //console.log(response);
                const obj = JSON.parse(response);
                containtCalendier.innerHTML = obj;
                $('.select3').select2();
            },
        });
    }

    $(document).ready(function() {
        $('.select3').select2();
        anneeChange();
    });
</script>