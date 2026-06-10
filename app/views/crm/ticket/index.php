<?php
// $hidden = (isset($etape) && $etape != "") ? "" : "hidden";
// $hiddenFinal = (isset($etape) && $etape != "") ? "hidden" : "";
$active = "red";
?>

<style>
    .card-2 {
        background: #eddddd;
        padding-top: 30px;
        padding-bottom: 30px;
        text-align: center;
        color: black;
        box-shadow: 7px 7px 7px #808080;
        border: 2px solid #0A1F44;
        font-weight: bold;
        font-size: 20px;
    }
</style>
<div class="section-title mb-0">
    <h2 class="mb-0">
        <button hidden onclick="history.back()">
            <i class="fas fa-fw fa-arrow-left" style="color: #0A1F44 ">
            </i>
        </button>
        <span>
            &nbsp;&nbsp;
            <i class="fas fa-fw fa-envelope" style="color: #0A1F44 "></i>
            Gestion des emails
        </span>
    </h2>
</div>
<br>
<div class="container-xxl flex-grow-1 container-p-y">
    <br><br>
    <div class="row">
        <div class="col-md-4 col-sm-6 col-xs-12 mb-4">
            <a href="<?= URLROOT ?>/Ticket2/dashboard">
                <div class="card card-2">
                    <div class="card-body">
                        <span class="fw-semibold d-block mb-1">1.1- Tableau de bord</span>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4 col-sm-6 col-xs-12 mb-4">
            <a href="<?= URLROOT ?>/Ticket2/contacts">
                <div class="card card-2">
                    <div class="card-body">
                        <span class="fw-semibold d-block mb-1">1.2- Nouveau courriel</span>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4 col-sm-6 col-xs-12 mb-4">
            <a href="<?= URLROOT ?>/Ticket2/calendrier">
                <div class="card card-2">
                    <div class="card-body">
                        <span class="fw-semibold d-block mb-1">1.3- Gestion des astreintes</span>
                    </div>
                </div>
            </a>
        </div>
    </div>
    <br><br>
    <div class="row">
        <div class="col-md-4 col-sm-6 col-xs-12 mb-4">
            <a href="<?= URLROOT ?>/Ticket2/liste/recept">
                <div class="card card-2">
                    <div class="card-body">
                        <span class="fw-semibold d-block mb-1">2.1- Boîte de réception</span>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4 col-sm-6 col-xs-12 mb-4">
            <a href="<?= URLROOT ?>/Ticket2/liste/send">
                <div class="card card-2">
                    <div class="card-body">
                        <span class="fw-semibold d-block mb-1">2.2- Boîte d'envoi</span>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4 col-sm-6 col-xs-12 mb-4">
            <a href="<?= URLROOT ?>/Ticket2/liste/all">
                <div class="card card-2">
                    <div class="card-body">
                        <span class="fw-semibold d-block mb-1">2.3- Tous les mails</span>
                    </div>
                </div>
            </a>
        </div>
    </div>
</div>

<div class="modal fade" id="errorMessageModal" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-top">
        <form class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Message</h5>
            </div>
            <div class="modal-body">
                <div style="text-align: center;">
                    <img src="<?= URLROOT ?>/public/images/non.PNG" alt class="rounded-circle" style="width: 100px;" />
                    <br><br>
                    <p style="color: red; font-weight: bold;" id="errorMessagePDeleteDispo">

                    </p>
                </div>
            </div>
            <hr>
            <div class="modal-footer">
                <a href="javascript:void(0)" data-bs-dismiss="modal" onclick="$('#errorMessageModal').modal('hide');"
                    aria-label="Close" class="btn btn-primary">Ok</a>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="chooseSites" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-top">
        <form class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Email par site.</h5>
            </div>
            <div class="modal-body">
                <div style="text-align: center;">
                    <p style="font-weight: bold;" id="">
                        Choisissez un site.
                    </p>
                    <select name="" id="list-sites" class="form-control">
                        <option value="0">--Choisir--</option>
                        <?php
                        foreach ($listeSites as $line) {
                        ?>
                            <option value="<?= $line->idSite ?>"><?= $line->nomSite ?></option>
                        <?php
                        }
                        ?>
                    </select>
                    <div style="text-align: left; color: red; font-size: 12px; display:none;" id="field-site">
                        &nbsp;&nbsp;&nbsp; Ce champs est obligatoire
                    </div>
                </div>
            </div>
            <hr>
            <div class="modal-footer">
                <a href="javascript:void(0)" data-bs-dismiss="modal" onclick="chooseSitesNow()" aria-label="Close"
                    class="btn btn-success">Choisir</a>
                <a href="javascript:void(0)" data-bs-dismiss="modal" onclick="$('#chooseSites').modal('hide');"
                    aria-label="Close" class="btn btn-danger">Fermer</a>
            </div>
        </form>
    </div>
</div>

<script src="<?= URLROOT ?>/assets/vendor/jquery/jquery.min.js"></script>
<script>
    function siteExiste(idSite) {
        if (idSite == 0) {
            $('#errorMessagePDeleteDispo').html(
                `Vous n'êtes affecté à aucun site ! <br/> Veillez contacter l'administrateur.`);
            $('#errorMessageModal').modal('show');
        } else {
            location.href = "<?= URLROOT ?>/Ticket2/liste/site/" + idSite;
        }
    }

    function chooseSitesNow() {
        var idSite = document.getElementById('list-sites').value;
        if (idSite != 0) {
            $('#chooseSites').modal('hide');
            location.href = "<?= URLROOT ?>/Ticket2/liste/site/" + idSite;
        } else {
            $('#field-site').css('display', 'block');
        }
    }
</script>