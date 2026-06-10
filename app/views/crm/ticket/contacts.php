<?php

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

<style>
    .btn-primary {
        color: white !important;
        background-color: #0A1F44 !important;
        border-color: #0A1F44 !important;
        box-shadow: 0 0.125rem 0.25rem 0 rgb(105 108 255 / 40%) !important;
    }

    ul {
        list-style: none;
        padding-left: 0px !important;
    }

    .list {
        width: 100%;
        background-color: #ffffff;
        border-radius: 0 0 5px 5px;
    }

    .list-items {
        padding: 10px 5px;
    }

    .list-items:hover {
        background-color: #ffab005c;
    }
</style>

<script>
    elementTr = null, elementCheckBox = null, NewidOpportunity = '<?= $op ? $op->idOpportunity : '' ?>'
</script>


<!-- ======= Avantages Section ======= -->

<div class="section-title">
    <h2> <button onclick="history.back()">
            <i class="fas fa-fw fa-arrow-left" style="color: #0A1F44 "></i>
        </button><span><i class="fas fa-fw fa-envelope" style="color: #0A1F44 "></i></span> Nouveau courriel</h2>
</div>

<?php
if (isset($_SESSION['OP_Communication']) && $_SESSION['OP_Communication'] == true) {
?>
    <a href="<?= isset($_SESSION['BAK_URL_LISTE']) && $_SESSION['BAK_URL_LISTE'] != '' ? $_SESSION['BAK_URL_LISTE'] : URLROOT . '/Ticket2/liste/' ?>"
        class="btn btn-primary" title="Ticket précédent"><i class='fas fa-angle-double-left'></i>
        Retour
    </a>
    <br><br>
<?php
} else {
?>
    <a hidden
        href="<?= isset($_SESSION['BAK_URL_LISTE']) && $_SESSION['BAK_URL_LISTE'] != '' ? $_SESSION['BAK_URL_LISTE'] : URLROOT . '/Ticket2/liste/' ?>"
        style="background: #0A1F44 ;" class="btn btn-primary" title="Ticket précédent"><i
            class='fas fa-angle-double-left'></i>
        Liste tickets
    </a>
    &nbsp;&nbsp;&nbsp;&nbsp;
    <a hidden href="<?= URLROOT . '/Ticket2/dashboard' ?>" style="background: #0A1F44 ;" class="btn btn-primary"
        title="Ticket précédent"><i class='fas fa-angle-double-left'></i>
        Aller au tableau de bord
    </a>
<?php
}
?>

<div class="card shadow mb-4">
    <div class="card-body">
        <div class="card-header py-3  row">
            <div class="col-md-6">
                <h3 class="m-0 mt-2 font-weight-bold text-primary">
                    <font style="vertical-align: inherit;">
                        <font style="vertical-align: inherit; color: #0A1F44  !important;"><?= "NOUVEAU EMAIL" ?></font>
                    </font>
                </h3>
            </div>
            <div class="col-md-6 justify-content-end ">
                <div class="col-md-12 row">
                    <div class="col-md-8 mt-2 text-right">
                        <label>Envoi Séparé</label>
                    </div>
                    <div class="col-md-2">
                        <input type="checkbox" class="form-control" name="ifSeparateSend" id="ifSeparateSend"
                            <?= $ifSeparateSend == "1" ? "checked" : "" ?>>
                    </div>
                </div>
            </div>
        </div>
        <br>

        <!-- Opération: <strong><?= $op ? $op->name : '' ?> </strong>
        &nbsp;&nbsp;
        <a href="javascript:void(0)" class="btn btn-primary" onclick="modalChooseOpprotunity()">
            <?= $op ? "Modifier" : "Choisir" ?>
        </a>

        <hr> -->
        <input type="text"
            style="width: 10%; border-radius: none; background: #E1E0DE; margin: 0px;  margin-bottom: 3px"
            value="Expéditeur: " readonly>
        <select id="expediteur" onchange="onChangeExpediteur()"
            style="width: 89%; border-radius: none; margin: 0px; border: 1px solid black;" class="form-cotrol">
            <?php
            foreach ($expediteurs as $key => $exp) {
            ?>
                <option value="<?= $exp->idExpediteurMail  ?>"><?= ($key + 1) . "-" . $exp->emailExpediteur ?></option>
            <?php    }
            ?>
        </select>
        <br>
        <input type="text" style="width: 10%; border-radius: none; background: #E1E0DE; margin: 0px;" value="A:"
            readonly>
        <input type="text" onclick="selectContacts()" id="toAdress"
            style="width: 78.7%; border-radius: none; margin: 0px; border: 1px solid black;" value="<?= $toAdresse ?>">
        <button onclick="selectContacts()"
            style="width: 10%; margin: 0px; background-color: green; color: white; margin-bottom: 3px;" readonly> <i
                class='fa fa-plus'></i> ajouter </button>
        <br>
        <input type="text" style="width: 10%; border-radius: none; background: #E1E0DE; margin: 0px;" value="CC:"
            readonly>
        <input type="text" readonly onclick="selectContactsCopie()" id="ccAdress"
            style="width: 78.7%; border-radius: none; margin: 0px; border: 1px solid black;" value="">
        <button onclick="selectContactsCopie()"
            style="width: 10%; margin: 0px; background-color: green; color: white; margin-bottom: 3px;"> <i
                class='fa fa-plus'></i> ajouter </button>
        <br>
        <input type="text" style="width: 10%; border-radius: none; background: #E1E0DE; margin: 0px;" value="Objet: "
            readonly>
        <input type="text" placeholder="Saisir..." id="mailObject"
            style="width: 89%; border-radius: none; margin: 0px; border: 1px solid black;"
            value="<?= $op ? $op->name . ' - ' : '' ?>">
        <br><br>

        <div class="col-xs-2 col-md-12" style="text-align: center;">
            <u><strong>Pièce jointe</strong></u>
            <?php
            if ($op) {
            ?>
                <hr>
                <section id="tabs" class="project-tab col-lg-4 col-md-4 col-sm-6 col-xs-12" style="margin: auto;">
                    <div class="" style="padding: 0px;">
                        <div class="row">
                            <div class="col-md-12">
                                <nav>
                                    <div class="nav nav-tabs nav-fill" id="nav-tab" role="tablist">
                                        <a class="nav-item nav-link active" id="nav-non-traite-tab" data-toggle="tab"
                                            href="#nav-non-traite" role="tab" aria-controls="nav-non-traite"
                                            aria-selected="true">
                                            <div>
                                                Fichiers sur ce PC
                                            </div>
                                        </a>
                                        <a class="nav-item nav-link" id="nav-demande-cloture-tab" data-toggle="tab"
                                            href="#nav-demande-cloture" role="tab" aria-controls="nav-demande-cloture"
                                            aria-selected="false">
                                            <div>
                                                Documents de l'OP
                                            </div>
                                        </a>
                                    </div>
                                </nav>
                                <div class="tab-content" id="nav-tabContent" style="padding: 0px;">
                                    <div class="tab-pane fade show active" id="nav-non-traite" role="tabpanel"
                                        aria-labelledby="nav-non-traite-tab" style="background: white; padding: 10px;">
                                        <div class="table-responsive">
                                            <div class="card shadow mb-4">
                                                <div class="card-body">
                                                    <div class="table-responsive">
                                                        <button onclick="selectFileImageMail()" class="btn btn-primary"
                                                            style="padding: 3.2px; background: #0A1F44 ;" type="button"><i
                                                                class="bx bx-image-add"></i> Image</button>
                                                        <button onclick="selectFileVideoMail()" class="btn btn-primary"
                                                            style="padding: 3.2px; background: #0A1F44 ;" type="button"><i
                                                                class="bx bx-video-plus"></i> Vidéo</button>
                                                        <button onclick="selectFileDocMail()" class="btn btn-primary"
                                                            style="padding: 3.2px; background: #0A1F44 ;" type="button"><i
                                                                class="bx bx-book-add"></i> Document</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="nav-demande-cloture" role="tabpanel"
                                        aria-labelledby="nav-demande-cloture-tab" style="background: white; padding: 10px;">
                                        <div class="table-responsive">
                                            <div class="card shadow mb-4">
                                                <div class="card-body">
                                                    <div class="table-responsive">
                                                        <button onclick="selectFileOp()" class="btn btn-primary"
                                                            style="padding: 3.2px; background: #0A1F44 ;" type="button"><i
                                                                class="bx bx-image-add"></i> Sélectionner </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            <?php
            } else {
            ?>
                <div>
                    <br>
                    <button onclick="selectFileImageMail()" class="btn btn-primary"
                        style="padding: 3.2px; background: #0A1F44 ;" type="button"><i class="bx bx-image-add"></i>
                        Image</button>
                    <button onclick="selectFileVideoMail()" class="btn btn-primary"
                        style="padding: 3.2px; background: #0A1F44 ;" type="button"><i class="bx bx-video-plus"></i>
                        Vidéo</button>
                    <button onclick="selectFileDocMail()" class="btn btn-primary"
                        style="padding: 3.2px; background: #0A1F44 ;" type="button"><i class="bx bx-book-add"></i>
                        Document</button>
                </div>
            <?php
            }
            ?>
            <hr>
            <div style="width: 100%; text-align: left;">
                <ol id="attachmentsMail">

                </ol>
                <ol id="attachmentsModele">

                </ol>
            </div>
        </div>
        <br>
        <div style="display: flex; justify-content: space-between; margin-bottom : 0px">
            <span style="width: 70%">Modéle de Mail:</span>
            <span style="width: 30%">Type :</span>
        </div>
        <br>
        <select id="modeleMail" onchange="onChangeModeleMail()"
            style="width: 70%; border-radius: none; margin: 0px; border: 1px solid black;" class="form-cotrol">
            <option value="0">--Aucun Modéle Selectionné--</option>
            <?php
            foreach ($modeleMails as $key => $modele) {
            ?>
                <option value="<?= $modele->idModeleMail ?>"><?= ($key + 1) . "-" . $modele->libelleModeleMail ?></option>
            <?php    }
            ?>
        </select>
        <select id="typeEnvoi" onchange="onChangeModeleMail()"
            style="width:25%; border-radius: none; margin: 0px; border: 1px solid black;" class="form-cotrol">
            <option value="introduction">Premier</option>
            <option value="relance1">Relance 1</option>
            <option value="relance2">Relance 2</option>
        </select>
        <br>
        <span>Message:</span>
        <textarea required placeholder="Ecrivez ici..." class="form-control" id="emailContaint" name="mailContaint">
            <?php
            if ($op) {
                $dateOP = explode(' ', $op->dateSinistre)[0];
                $dateOP = isset(explode('-', $dateOP)[2]) ? explode('-', $dateOP)[2] . '-' . explode('-', $dateOP)[1] . '-' . explode('-', $dateOP)[0] : $op->dateSinistre;
            } else {
                $dateOP = '';
            }
            ?>
           <?= $defaultText ?>
            <br>
            Cordialement,
            <br>
            <?= $signature ?>
        </textarea>
        <br>
        <div style="text-align: right;">
            <a href="javascript:void(0)" onclick="sendNewMail()" class="btn btn-success"
                style="background: green; color: white; border-radius: 0px ! important; width: 300px;"><i
                    class='fas fa-fw fa-envelope'></i> Envoyer</a>
        </div>

    </div>
</div>

<div class="modal" id="modalChooseDocOpprotunity" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">Choisir les fichiers</h5>
                <button type="button" class="fas fa-window-close" data-bs-dismiss="modal" aria-label="Close"
                    style='font-size:28px; color:red; border: none !important; padding: 0px;'></button>
            </div>
            <div class="modal-body">

                <table id="" class="table-class styled-table table table-bordered">
                    <thead>
                        <tr>
                            <th></th>
                            <th>N°</th>
                            <th>Nom du document</th>
                            <th>date</th>
                            <th>Fichier</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $compt = 0;
                        $existe = false;
                        foreach ($documents as $doc) {
                            $compt++;
                        ?>
                            <tr style="<?= $existe ? 'background: #ffab005c' : 'none' ?>"
                                id="trCheckBoxDocOpprotunity_<?= $doc->idDocument ?>">
                                <td>
                                    <input type="checkbox" name="<?= $doc->idDocument  ?>"
                                        id="CheckBoxDocOpprotunity_<?= $doc->idDocument  ?>"
                                        style="width: 25px; height: 25px;"
                                        onclick="docOppClick(<?= $doc->idDocument ?>,'<?= URLROOT . '/public/documents/opportunite/' . $doc->urlDocument ?>', '<?= $doc->nomDocument ?>')">
                                </td>
                                <td><?= $compt ?>
                                </td>
                                <td style="width: 30% !important;"><?= $doc->nomDocument ?></td>
                                <td style="width: 20% !important;"><?= $doc->createDate ?></td>
                                <td>
                                    <a href="javascript:void(0)" class="btn btn-primary"
                                        onclick="showDocToModal(<?= $doc->idDocument  ?>,'<?= URLROOT . '/public/documents/opportunite/' . $doc->urlDocument ?>')">
                                        Voir
                                    </a>
                                </td>
                            </tr>
                        <?php
                        }
                        ?>
                    </tbody>
                </table>

            </div>
            <hr>
            <div class="modal-footer">
                <button type="button" onclick="opportunityDocChoosed()" class="btn btn-success">Valider</button>
            </div>
        </div>
    </div>
</div>

<?php
foreach ($documents as $doc) {
    $compt++;
?>
    <div class="modal fade" id="showDocOp_<?= $doc->idDocument ?>" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-dialog-top">
            <form class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Aperçu du document</h5>
                </div>
                <div class="modal-body">
                    <iframe style="width: 100%; margin: auto; height: 400px;" autoplay="0"
                        id="iframeDoc_<?= $doc->idDocument ?>" src="" frameborder="0"></iframe>
                </div>
                <hr>
                <div class="modal-footer">
                    <a href="javascript:void(0)" onclick="closeShowDocModal(<?= $doc->idDocument ?>)"
                        data-bs-dismiss="modal" aria-label="Close" class="btn btn-primary">Ok</a>
                </div>
            </form>
        </div>
    </div>
<?php
}
?>

<div class="modal fade" id="modalChooseOpprotunity" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">Choisir une opprorunité</h5>
                <button type="button" class="fas fa-window-close" data-bs-dismiss="modal" aria-label="Close"
                    style='font-size:28px; color:red; border: none !important; padding: 0px;'></button>
            </div>
            <div class="modal-body">
                <table id="" class="table-class styled-table table-tr-clickable table table-bordered">
                    <thead>
                        <tr>
                            <th>N°</th>
                            <th>Nom dossier</th>
                            <th>Nom Do</th>
                            <th>Gestinnaire</th>
                            <th>Statut</th>
                            <th>Date ouverture</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $compt = 0;
                        foreach ($opportunityList as $line) {
                            $existe = false;
                            if ($op && $op->idOpportunity == $line->idOpportunity) {
                                $existe = true;
                            }

                            $statutOp = '';
                            if ($line->status == 'Lost') {
                                $statutOp = 'Clôturé perdu';
                            } elseif ($line->status == 'Inactive') {
                                $statutOp = 'Inactive';
                            } elseif ($line->status == 'Open') {
                                $statutOp = 'Ouverte';
                            } elseif ($line->status == 'Won') {
                                $statutOp = 'Clôturé gagné';
                            }
                            $compt++;
                        ?>
                            <tr style="<?= $existe ? 'background: #ffab005c' : 'none' ?>"
                                id="trCheckBoxOpprotunity_<?= $line->idOpportunity ?>"
                                onclick="opportunityNewEvent(this,'<?= $line->idOpportunity ?>')"
                                ondblclick="opportunityNewEvent(this,'<?= $line->idOpportunity ?>'); opportunityChoosed();">
                                <td><?= $compt ?>
                                    <input hidden type="checkbox" name="<?= $line->idOpportunity ?>"
                                        id="CheckBoxOpprotunity_<?= $line->idOpportunity ?>" <?php
                                                                                                if ($existe) {
                                                                                                ?> value="on"
                                        checked="true" <?php
                                                                                                }
                                                        ?>>
                                </td>
                                <td><?= $line->name ?></td>
                                <td><?= $line->nomDO ?></td>
                                <td><?= $line->prenomContact . ' ' . $line->nomContact ?></td>
                                <td><?= $statutOp ?></td>
                                <td><?= $line->createDate ?></td>
                            </tr>
                            <script>
                                <?php
                                if ($existe) {
                                ?>
                                    elementTr = document.getElementById('trCheckBoxOpprotunity_<?= $line->idOpportunity ?>');
                                    elementCheckBox = document.getElementById('CheckBoxOpprotunity_<?= $line->idOpportunity ?>');
                                <?php
                                }
                                ?>
                            </script>
                        <?php
                        }
                        ?>
                    </tbody>
                </table>

            </div>
            <hr>
            <div class="modal-footer">
                <button type="button" onclick="opportunityChoosed()" class="btn btn-success">Choisir</button>
                <a href="javascript:void(0)" data-bs-dismiss="modal" aria-label="Close"
                    class="btn btn-primary">Fermer</a>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="selectQuiEditCopie" data-bs-backdrop="static" tabindex="-1"
    style="overflow-y: auto !important;">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST" action="">
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">Contacts en copie</h5>
                <button type="button" class="fas fa-window-close" data-bs-dismiss="modal" aria-label="Close"
                    style='font-size:28px; color:red; border: none !important; padding: 0px;'></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <a href="javascripy:void(0)" style="background: #0A1F44 ; width: 150px; margin-left: 32px;"
                        onclick="modalNewContact(2)" class="btn btn-primary">Céer un contact</a>
                    <a href="javascripy:void(0)" style="background: #0A1F44 ; width: 150px; margin-left: 30px;"
                        onclick="modalNewCompany(2)" class="btn btn-primary">Céer une société</a>
                </div>
                <div id="placeContact2">

                </div>
            </div>
            <div class="modal-footer">
                <a href="javascript:void(0)" onclick="contactsCopieSelectedModal()" class="btn btn-success">Valider</a>
                <a href="javascript:void(0)" data-bs-dismiss="modal" aria-label="Close"
                    class="btn btn-danger">Fermer</a>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="selectQuiEdit" data-bs-backdrop="static" tabindex="-1" style="overflow-y: auto !important;">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST" action="">
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">Principaux destinataires</h5>
                <button type="button" class="fas fa-window-close" data-bs-dismiss="modal" aria-label="Close"
                    style='font-size:28px; color:red; border: none !important; padding: 0px;'></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <a href="javascripy:void(0)" style="background: #0A1F44 ; width: 150px; margin-left: 32px;"
                        onclick="modalNewContact(1)" class="btn btn-primary">Céer un contact</a>
                    <a href="javascripy:void(0)" style="background: #0A1F44 ; width: 150px; margin-left: 30px;"
                        onclick="modalNewCompany(1)" class="btn btn-primary">Céer une société</a>
                </div>

                <div id="placeContact1">

                </div>

            </div>
            <div class="modal-footer">
                <a href="javascript:void(0)" onclick="destinatairesSelectedModal()" class="btn btn-success">Valider</a>
                <a href="javascript:void(0)" data-bs-dismiss="modal" aria-label="Close"
                    class="btn btn-danger">Fermer</a>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="loaderModal" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Message</h5>
            </div>
            <div class="modal-body">
                <div style="text-align: center;">
                    <img src="<?= URLROOT ?>/public/images/loader-image.gif" alt class="rounded-circle"
                        style="width: 100px;" />
                    <br><br>
                    <p style="color: red; font-weight: bold;">
                        Exécution en cours...
                    </p>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="sucessMessageModal" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Message</h5>
            </div>
            <div class="modal-body">
                <div style="text-align: center;">
                    <img src="<?= URLROOT ?>/public/images/ok.PNG" alt class="rounded-circle" style="width: 100px;" />
                    <br><br>
                    <p style="color: red; font-weight: bold;" id="sucessMessageP">

                    </p>
                </div>
            </div>
            <hr>
            <div class="modal-footer">
                <a href="javascript:void(0)" data-bs-dismiss="modal" aria-label="Close" class="btn btn-primary">Ok</a>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalNewContact" data-bs-backdrop="static" tabindex="-1"
    style="overflow-y: auto !important;">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">Création de contact</h5>
                <button type="button" class="fas fa-window-close" data-bs-dismiss="modal" aria-label="Close"
                    style='font-size:28px; color:red; border: none !important; padding: 0px;'></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6 col-xs-12">
                        <br>
                        <label for="">Civilité:</label>
                        <select name="civiliteContact" id="civiliteContact" class="form-control">
                            <option value=""></option>
                            <option value="Mme">Mme</option>
                            <option value="Mlle">Mlle</option>
                            <option value="M.">M.</option>
                        </select>
                    </div>


                    <div class="col-md-6 col-xs-12">
                        <br>
                        <label for="">Nom: </label>
                        <input required type="text" name="nomContact" id="nomContact" class="form-control"
                            placeholder="Nom du contact">
                        <div style="text-align: left; color: red; font-size: 12px; display: none;"
                            id="field-nomContact">
                            &nbsp;&nbsp;&nbsp; Ce champs est obligatoire
                        </div>
                    </div>

                    <div class="col-md-6 col-xs-12">
                        <br>
                        <label for="">Prénom:</label>
                        <input type="text" name="prenomContact" id="prenomContact" class="form-control"
                            placeholder="Prénom du contact">
                        <div style="text-align: left; color: red; font-size: 12px; display: none;"
                            id="field-prenomContact">
                            &nbsp;&nbsp;&nbsp; Ce champs est obligatoire
                        </div>
                    </div>

                    <div class="col-md-6 col-xs-12">
                        <br>
                        <label for="">Adresse:</label>
                        <input onkeyup="completAdress2(this.value)" autocomplete="off" type="text" name="adresseContact"
                            id="adresseContact" class="form-control" placeholder="Adresse du contact" value="">
                        <ul class="list list">

                        </ul>
                    </div>

                    <div class="col-md-6 col-xs-12">
                        <label for="">Code postal:</label>
                        <input readonly type="text" id="codePostalContact" name="codePostalContact" class="form-control"
                            placeholder="Code postal du contact" value="">
                    </div>

                    <div class="col-md-6 col-xs-12">
                        <label for="">Ville:</label>
                        <input readonly type="text" id="villeContact" name="villeContact" class="form-control"
                            placeholder="Ville du contact" value="">
                    </div>

                    <div class="col-md-6 col-xs-12">
                        <br>
                        <label for="">Téléphone:</label>
                        <input required type="text" name="telContact" id="telContact" class="form-control"
                            placeholder="Nuémro de téléphone du contact" value="">
                        <!-- <div style="text-align: left; color: red; font-size: 12px; display: none;" id="field-objet">
                            &nbsp;&nbsp;&nbsp; Ce champs est obligatoire
                        </div> -->
                    </div>

                    <div class="col-md-6 col-xs-12">
                        <br>
                        <label for="">Email:</label>
                        <input type="email" name="emailContact" id="emailContact" class="form-control"
                            placeholder="Adresse mail du contact" value="">
                        <div style="text-align: left; color: red; font-size: 12px; display: none;"
                            id="field-emailContact">
                            &nbsp;&nbsp;&nbsp; Ce champs est obligatoire
                        </div>
                        <div style="text-align: left; color: red; font-size: 12px; display: none;"
                            id="fieldEmailContactinvalide">
                            &nbsp;&nbsp;&nbsp; Format de l'e-mail invalide
                        </div>
                    </div>

                    <div class="col-md-6 col-xs-12">
                        <br>
                        <label for="">Whatsapp:</label>
                        <input type="text" name="whatsapp" id="whatsapp" class="form-control"
                            placeholder="Numéro whatsapp du contact" value="">
                    </div>

                    <div class="col-md-6 col-xs-12">
                        <br>
                        <label for="">Skype:</label>
                        <input type="text" name="skype" id="skype" class="form-control" placeholder="Skype du contact"
                            value="">
                    </div>
                </div>

            </div>
            <hr>
            <div class="modal-footer">
                <button type="button" onclick="submitCrateContact()" class="btn btn-success">Enregistrer</button>
                <button data-bs-dismiss="modal" aria-label="Close" class="btn btn-primary">Fermer</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalNewCompany" data-bs-backdrop="static" tabindex="-1"
    style="overflow-y: auto !important;">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">Création de société</h5>
                <button type="button" class="fas fa-window-close" data-bs-dismiss="modal" aria-label="Close"
                    style='font-size:28px; color:red; border: none !important; padding: 0px;'></button>
            </div>
            <div class="modal-body">

                <div class="row mt-0">
                    <div class="col-md-12 text-left ">
                        <div class="card ">
                            <div class="col-md-12 mx-0">
                                <!-- progressbar -->
                                <div class="row register-form mt-0">
                                    <fieldset>
                                        <legend class="text-center legend font-weight-bold text-uppercase"
                                            style="width: 100vh;"><i class="icofont-info-circle"></i>Infos Juridiques
                                            (1)</legend>
                                        <div class="row">
                                            <div class="row ">
                                                <div class="col-md-4 mb-1">
                                                    <div class="col-md-12">
                                                        <label for="">N° Siret<small
                                                                class="text-danger">*</small></label>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <input required onchange="onChangeSiret()" type="text" value=""
                                                            name="siretSociete" class="form-control" id="siretSociete">
                                                        <div style="text-align: left; color: red; font-size: 12px; display: none;"
                                                            id="fieldsiretSociete">
                                                            &nbsp;&nbsp;&nbsp; Ce champs est obligatoire
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-md-4 mb-1">
                                                    <div class="col-md-12">
                                                        <label for="">N° RCS </label>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <input type="text" value="" name="rcsSociete"
                                                            class="form-control" id="rcsSociete">
                                                    </div>
                                                </div>

                                                <div class="col-md-4 mb-1">
                                                    <div class="col-md-12">
                                                        <label for="">Ville RCS</label>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <input type="text" value="" name="villeRcsSociete"
                                                            class="form-control" id="villeRcsSociete">
                                                    </div>
                                                </div>
                                                <div class="col-md-4 mb-1">
                                                    <div class="col-md-12">
                                                        <label for="">Code NAF</label>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <input type="text" value="" name="codeNafSociete"
                                                            class="form-control" id="codeNafSociete">
                                                    </div>
                                                </div>
                                                <div class="col-md-4 mb-1">
                                                    <div class="col-md-12">
                                                        <label for="">Activité Principale</label>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <input type="text" value="" name="activiteSociete"
                                                            class="form-control" id="activiteSociete">
                                                    </div>
                                                </div>
                                                <div class="col-md-4 mb-1">
                                                    <div class="col-md-12">
                                                        <label for="">Effectif</label>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <input type="text" value="" name="effectifSociete"
                                                            class="form-control" id="effectifSociete">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </fieldset>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
                <div class="row mt-2">
                    <div class="col-md-6 text-left">
                        <div class="card ">
                            <div class="col-md-12 mx-0">
                                <!-- progressbar -->
                                <div class="row register-form mt-0">
                                    <fieldset>
                                        <legend class="text-center legend font-weight-bold text-uppercase"
                                            style="width: 50vh;"><i class="icofont-law"></i> CARTE DE VISITE (2)
                                        </legend>
                                        <div class="row">
                                            <div class="row col-md-12">
                                                <div class="col-md-12 mb-1">
                                                    <div class="col-md-12">
                                                        <label for="">Nom<small class="text-danger">*</small></label>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <input type="text" value="" name="nomSociete"
                                                            class="form-control" id="nomSociete">
                                                    </div>
                                                </div>
                                                <div class="col-md-12 mb-1">
                                                    <div class="col-md-12">
                                                        <label for="">Enseigne</label>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <input type="text" value="" name="enseigneSociete"
                                                            class="form-control" id="enseigneSociete">
                                                    </div>
                                                </div>
                                                <div class="col-md-12 mb-1">
                                                    <div class="col-md-12">
                                                        <label for="">Email<small class="text-danger">*</small></label>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <input onchange="onChangeEmail()" type="email" value=""
                                                            name="emailSociete" class="form-control" id="emailSociete">
                                                        <div style="text-align: left; color: red; font-size: 12px; display: none;"
                                                            id="fieldemailSociete">
                                                            &nbsp;&nbsp;&nbsp; Ce champs est obligatoire
                                                        </div>
                                                        <div style="text-align: left; color: red; font-size: 12px; display: none;"
                                                            id="fieldemailSocieteinvalide">
                                                            &nbsp;&nbsp;&nbsp; Format de l'e-mail invalide
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-12 mb-1" style="padding-bottom: 15px;">
                                                    <div class="col-md-12">
                                                        <label for="">Téléphone<small
                                                                class="text-danger">*</small></label>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <input type="tel" value="" name="telephoneSociete"
                                                            class="form-control" id="telephoneSociete">
                                                        <div style="text-align: left; color: red; font-size: 12px; display: none;"
                                                            id="fieldtelephoneSociete">
                                                            &nbsp;&nbsp;&nbsp; Ce champs est obligatoire
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-md-12 mb-1">
                                                    <div class="col-md-12">
                                                        <label for="">Site Web </label>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <input value="" name="siteWebSociete" class="form-control"
                                                            id="siteWebSociete">
                                                    </div>
                                                </div>
                                                <div class="col-md-12 mb-1">
                                                    <div class="col-md-12">
                                                        <label for="">Catégorie</label>
                                                    </div>
                                                    <div class="row" style="padding-left: 10px;">
                                                        <div class="col-md-10">
                                                            <input type="text" readonly value=""
                                                                onclick="chooseCategories()" name="categorieSociete"
                                                                class="form-control" id="categorieSociete">
                                                        </div>
                                                        <a class="col-md-2 btn btn-success"
                                                            href="javascript:chooseCategories()">Choisir</a>
                                                    </div>
                                                </div>


                                            </div>
                                        </div>
                                    </fieldset>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 text-left ">
                        <div class="card ">
                            <div class="col-md-12 mx-0">
                                <!-- progressbar -->
                                <div class="row register-form mt-0">
                                    <fieldset>
                                        <legend class="text-center legend font-weight-bold text-uppercase"
                                            style="width: 50vh;"><i class="icofont-info-circle"></i>Adresse (3)</legend>
                                        <input type="hidden" name="idSociete" id="idSociete" value="">
                                        <input type="hidden" name="URLROOT" id="URLROOT" value="<?= URLROOT ?>">
                                        <div class="row">
                                            <div class="row ">
                                                <div class="col-md-12 mb-1">
                                                    <div class="col-md-12">
                                                        <label for="">Adresse 1 </label>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <input onkeyup="completAdress3(this.value)" autocomplete="off"
                                                            type="text" value="" name="adresseSociete"
                                                            class="form-control" id="adresseSociete">
                                                    </div>
                                                    <ul class="list-company">

                                                    </ul>
                                                </div>
                                                <div class="col-md-12 mb-1">
                                                    <div class="col-md-12">
                                                        <label for="">Code Postal</label>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <input readonly value="" type="text" name="codePostalSociete"
                                                            class="form-control" id="codePostalSociete">
                                                    </div>
                                                </div>
                                                <div class="col-md-12 mb-1">
                                                    <div class="col-md-12">
                                                        <label for="">Ville</label>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <input value="" readonly type="text" name="villeSociete"
                                                            class="form-control" id="villeSociete">
                                                    </div>
                                                </div>
                                                <div class="col-md-12 mb-1">
                                                    <div class="col-md-12">
                                                        <label for="">Département</label>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <input type="text" value="" readonly name="departementSociete"
                                                            class="form-control" id="departementSociete">
                                                    </div>
                                                </div>
                                                <div class="col-md-12 mb-1">
                                                    <div class="col-md-12">
                                                        <label for="">Région</label>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <input type="text" value="" readonly name="regionSociete"
                                                            class="form-control" id="regionSociete">
                                                    </div>
                                                </div>
                                                <div class="col-md-12 mb-1">
                                                    <div class="col-md-12">
                                                        <label for="">Pays</label>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <input type="text" readonly name="paysSociete"
                                                            class="form-control" id="paysSociete" value="">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </fieldset>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            <hr>
            <div class="modal-footer">
                <button type="button" onclick="submitCrateCompany()" class="btn btn-success">Enregistrer</button>
                <button data-bs-dismiss="modal" aria-label="Close" class="btn btn-primary">Fermer</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="sucessMessageModal2" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Message</h5>
            </div>
            <div class="modal-body">
                <div style="text-align: center;">
                    <img src="<?= URLROOT ?>/public/images/ok.PNG" alt class="rounded-circle" style="width: 100px;" />
                    <br><br>
                    <p style="color: red; font-weight: bold;" id="sucessMessageP2">

                    </p>
                </div>
            </div>
            <hr>
            <div class="modal-footer">
                <a href="javascript:void(0)" onclick="$('#selectQuiEdit').modal('show');" data-bs-dismiss="modal"
                    aria-label="Close" class="btn btn-primary">Ok</a>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="chooseCategories" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header" id="modalHeader">
                <h5 class="modal-title" id="exampleModalLabel2">Catégories</h5>
                <button type="button" class="fas fa-window-close" data-bs-dismiss="modal" aria-label="Close"
                    style='font-size:28px; color:red; border: none !important; padding: 0px;'></button>
            </div>
            <div class="modal-body row">
                <div class="col-md-6 ">
                    <label class="container-checkbox">
                        COMPAGNIE D'ASSURANCE
                        <input type="checkbox" id="categorie1" value="COMPAGNIE D'ASSURANCE">
                        <span class="checkmark-checkbox"></span>
                    </label>

                    <label class="container-checkbox">
                        DONNEUR D'ORDRE
                        <input type="checkbox" id="categorie2" value="DONNEUR D'ORDRE">
                        <span class="checkmark-checkbox"></span>
                    </label>

                    <label class="container-checkbox">
                        SOCIETE DE COURTAGE
                        <input type="checkbox" id="categorie3" value="SOCIETE DE COURTAGE">
                        <span class="checkmark-checkbox"></span>
                    </label>

                    <label class="container-checkbox">
                        CABINET D'EXPERTISE
                        <input type="checkbox" id="categorie4" value="CABINET D'EXPERTISE">
                        <span class="checkmark-checkbox"></span>
                    </label>

                    <label class="container-checkbox">
                        AGENCE IMMOBILIÉRE
                        <input type="checkbox" id="categorie5" value="AGENCE IMMOBILIÉRE">
                        <span class="checkmark-checkbox"></span>
                    </label>

                    <label class="container-checkbox">
                        AGENT IMMOBILIER
                        <input type="checkbox" id="categorie6" value="AGENT IMMOBILIER">
                        <span class="checkmark-checkbox"></span>
                    </label>

                    <label class="container-checkbox">
                        BAILLEUR SOCIAL
                        <input type="checkbox" id="categorie7" value="BAILLEUR SOCIAL">
                        <span class="checkmark-checkbox"></span>
                    </label>

                    <label class="container-checkbox">
                        CLIENT POTENTIEL
                        <input type="checkbox" id="categorie8" value="Client potentiel">
                        <span class="checkmark-checkbox"></span>
                    </label>

                    <label class="container-checkbox">
                        PRESTATAIRE
                        <input type="checkbox" id="categorie9" value="PRESTATAIRE">
                        <span class="checkmark-checkbox"></span>
                    </label>

                    <label class="container-checkbox">
                        PRESTATAIRE REPA
                        <input type="checkbox" id="categorie10" value="PRESTATAIRE REPA">
                        <span class="checkmark-checkbox"></span>
                    </label>
                </div>
                <div class="col-md-6">

                    <label class="container-checkbox">
                        CONSULTANTS
                        <input type="checkbox" id="categorie11" value="Consultants">
                        <span class="checkmark-checkbox"></span>
                    </label>

                    <label class="container-checkbox">
                        PROPRIETAIRE
                        <input type="checkbox" id="categorie12" value="PROPRIETAIRE">
                        <span class="checkmark-checkbox"></span>
                    </label>

                    <label class="container-checkbox">
                        SOUS-TRAITANT
                        <input type="checkbox" id="categorie13" value="Sous-traitant">
                        <span class="checkmark-checkbox"></span>
                    </label>

                    <label class="container-checkbox">
                        LOCATAIRE
                        <input type="checkbox" id="categorie14" value="Locataire">
                        <span class="checkmark-checkbox"></span>
                    </label>

                    <label class="container-checkbox">
                        FOURNISSEUR
                        <input type="checkbox" id="categorie15" value="Fournisseur">
                        <span class="checkmark-checkbox"></span>
                    </label>

                    <label class="container-checkbox">
                        SYNDIC
                        <input type="checkbox" id="categorie16" value="SYNDIC">
                        <span class="checkmark-checkbox"></span>
                    </label>

                    <label class="container-checkbox">
                        COPROPRIETAIRE NON OCCUPANT
                        <input type="checkbox" id="categorie17" value="COPROPRIETAIRE NON OCCUPANT">
                        <span class="checkmark-checkbox"></span>
                    </label>

                    <label class="container-checkbox">
                        ENTREPRISE DE TRAVAUX
                        <input type="checkbox" id="categorie18" value="Entreprise de Travaux">
                        <span class="checkmark-checkbox"></span>
                    </label>

                    <label class="container-checkbox">
                        MAIRIE
                        <input type="checkbox" id="categorie19" value="MAIRIE">
                        <span class="checkmark-checkbox"></span>
                    </label>

                    <label class="container-checkbox">
                        AUTRES PROFESSIONNELS
                        <input type="checkbox" id="categorie20" value="AUTRES PROFESSIONNELS">
                        <span class="checkmark-checkbox"></span>
                    </label>

                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-success" onclick="validateCategories()" type="button"
                    data-dismiss="modal">Valider</button>
                <button class="btn btn-danger" data-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<div id="hiddenId" hidden>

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
    var contactDefaulAdded = [],
        contactCopieDefaulAdded = [],
        companyDefaulAdded = [],
        companyCopieDefaulAdded = [],
        attachmentListMail = [],
        typeDestinataire = '',
        existSiretSociete = false,
        existEmail = false;

    //DOCUMENT GET READY
    $(document).ready(function() {
        let adresses = "<?= $toAdresse ?>";
        let context = "<?= $contextType ?>";
        if (adresses != "") {
            adresses.split(",").forEach(element => {
                if (context == "company") {
                    companyDefaulAdded.push(element);
                }

                if (context == "contact") {
                    contactDefaulAdded.push(element);
                }
            });
        }
    });


    function onChangeModeleMail() {
        //findModeleById
        let id = $('#modeleMail').val();
        let type = $('#typeEnvoi').val();
        $.ajax({
            method: 'GET',
            dataType: 'JSON',
            url: '<?= URLROOT . "/public/json/modeleMail.php?action=findById&id=" ?>' + id,
            success: function(data) {
                // console.log(data)
                let content = "";
                let objet = "";
                if (data != null && data != undefined && data) {
                    content = (data[type] != null ? data[type] : "") + "" + data.contenuModeleMail
                }
                content += `<br>Cordialment,<br><br><?= SIGNATURE_RELATIONCLIENT_PROXINISTRE ?>`;
                tinyMCE.get("emailContaint").setContent(content);
                $('#mailObject').val(data.objetModeleMail);

                //INIT DOCUMENTS
                var attachmentsMail = document.getElementById('attachmentsModele');
                attachmentsMail.innerHTML = "";
                attachmentListMail = attachmentListMail.filter(el => el.typeDoc !== "modeleMail");

                //ADD DOCUMENTS
                if (data.hasDocument == "1" && data.documents != null) {
                    let docs = data.documents.split(";");
                    docs.forEach(doc => {
                        let urlDocument = "<?= URLROOT ?>/public/documents/crm/" + doc;
                        let nomDocument = doc;
                        const regex = /\.(\w+)$/;
                        const match = urlDocument.match(regex);
                        if (match) {
                            const extension = match[1];
                            nomDocument = nomDocument.replace('.' + extension, "");
                            fetch(urlDocument)
                                .then(response => response.blob())
                                .then(blob => {
                                    const file = new File([blob], nomDocument + '.' + extension, {
                                        type: `application/${extension}`
                                    });
                                    file['typeDoc'] = "modeleMail";
                                    var span = document.createElement('span');
                                    span.innerHTML = "- Documents du modéle"
                                    attachmentsMail.appendChild(span);
                                    var li = document.createElement('li');
                                    attachmentListMail.push(file);
                                    const indice = attachmentListMail.indexOf(file);
                                    li.innerHTML =
                                        `<a href="${urlDocument}" target="_BLANK">${file['name']}</a>`;
                                    attachmentsMail.appendChild(li);
                                });
                        }
                    });
                }
            },
            error: function(jqXHR, error, errorThrown) {
                console.log("Error");
                console.log(jqXHR.responseText);
            }
        });

    }

    function onChangeExpediteur() {
        //findModeleById
        let id = $('#expediteur').val();
        $.ajax({
            method: 'GET',
            dataType: 'JSON',
            url: '<?= URLROOT . "/public/json/expediteurMail.php?action=findById&id=" ?>' + id,
            success: function(data) {
                console.log(data);
                let content = `<br>Cordialment,<br><br>`;
                if (data != null && data != undefined && data) {
                    content += data.signature;
                }
                tinyMCE.get("emailContaint").setContent(content);
            },
            error: function(jqXHR, error, errorThrown) {
                console.log("Error");
                console.log(jqXHR.responseText);
            }
        });
    }

    function closeShowDocModal(idDocument) {
        $('body').addClass('modal-open');
        $('#modalChooseDocOpprotunity').css('overflow-y', 'auto');
        document.getElementById('iframeDoc_' + idDocument).src = '';
    }


    function showDocToModal(idDocument, urlDocument) {
        document.getElementById('iframeDoc_' + idDocument).src = urlDocument;
        $('#modalChooseDocOpprotunity').css('overflow-y', 'hidden');
        $('#showDocOp_' + idDocument).modal('show');
    }

    function opportunityChoosed() {
        if (NewidOpportunity != '' && NewidOpportunity != null) {
            location.href = '<?= URLROOT ?>/Ticket2/contacts/' + NewidOpportunity;
        } else {
            alert("Veullez sélectionner une ligne");
        }
    }

    function modalChooseOpprotunity() {
        $('#modalChooseOpprotunity').modal('show');
    }

    function selectFileOp() {
        $('#modalChooseDocOpprotunity').modal('show');
    }

    function opportunityNewEvent(element, idOpportunity) {
        if (elementTr != null) {
            elementCheckBox.value = 'off';
            elementCheckBox.checked = false;
            elementTr.style.background = 'none';
        }
        elementTr = element;
        elementCheckBox = document.getElementById('CheckBoxOpprotunity_' + idOpportunity);
        NewidOpportunity = idOpportunity;

        document.getElementById('CheckBoxOpprotunity_' + idOpportunity).value = 'on';
        document.getElementById('CheckBoxOpprotunity_' + idOpportunity).checked = true;
        element.style.background = '#ffab005c';
    }

    function validateCategories() {
        let categorieVal = '';
        for (let i = 1; i <= 20; i++) {
            categorieVal += document.getElementById('categorie' + i).checked == true ? document
                .getElementById('categorie' +
                    i).value + ';' : '';
        }
        document.getElementById('categorieSociete').value = categorieVal;
        $('#chooseCategories').modal('hide');
    }

    function strstr(haystack, needle) {
        const index = haystack.indexOf(needle);
        return index !== -1 ? true : false;
    }

    function chooseCategories() {
        var champs = document.getElementById('categorieSociete').value;
        for (let i = 1; i <= 20; i++) {
            if (strstr(champs, document.getElementById('categorie' + i).value)) {
                document.getElementById('categorie' + i).checked = true;
            }
        }
        $('#chooseCategories').modal('show');
    }

    function onChangeSiret() {
        let siret = document.getElementById("siretSociete").value;
        $.ajax({
            method: 'GET',
            url: '<?= URLROOT . "/public/json/crm/Cron_Email.php?action=findBySiret&numero=" ?>' +
                siret,
            success: function(data) {
                existSiretSociete = JSON.parse(data);
                let obj = JSON.parse(data);
                if (obj != false) {
                    alert("Ce numéro de siret est enregistré pour la société '" + obj.name +
                        '\'');
                }
            },
            error: function(jqXHR, error, errorThrown) {
                console.log(jqXHR.responseText);
            }
        });
    }

    function modalNewCompany(typeDesti) {
        typeDestinataire = typeDesti;
        $('#modalNewCompany').modal('show');
    }

    function modalNewContact(typeDesti) {
        typeDestinataire = typeDesti;
        $('#modalNewContact').modal('show');
    }

    function validateEmail(email) {
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email);
    }

    function submitCrateContact() {
        var civiliteContact = document.getElementById('civiliteContact');
        var nomContact = document.getElementById('nomContact');
        var prenomContact = document.getElementById('prenomContact');
        var adresseContact = document.getElementById('adresseContact');
        var codePostalContact = document.getElementById('codePostalContact');
        var villeContact = document.getElementById('villeContact');
        var telContact = document.getElementById('telContact');
        var whatsapp = document.getElementById('whatsapp');
        var skype = document.getElementById('skype');
        var emailContact = document.getElementById('emailContact');

        var fieldEmailContact = document.getElementById('field-emailContact');
        var fieldEmailContactinvalide = document.getElementById('fieldEmailContactinvalide');
        var fieldPrenomContact = document.getElementById('field-prenomContact');
        var fieldNomContact = document.getElementById('field-nomContact');

        var submit = true;
        if (nomContact.value == '' || nomContact.value == ' ') {
            submit = false;
            fieldNomContact.style.display = 'block';
        } else {
            fieldNomContact.style.display = 'none';
        }

        if (prenomContact.value == '' || prenomContact.value == ' ') {
            submit = false;
            fieldPrenomContact.style.display = 'block';
        } else {
            fieldPrenomContact.style.display = 'none';
        }

        if (emailContact.value == '' || emailContact.value == ' ') {
            submit = false;
            fieldEmailContact.style.display = 'block';
        } else {
            fieldEmailContact.style.display = 'none';
            if (!validateEmail(emailContact.value)) {
                submit = false;
                fieldEmailContactinvalide.style.display = 'block';
            } else {
                fieldEmailContactinvalide.style.display = 'none';
            }
        }
        if (submit == true) {
            $.ajax({
                url: '<?= URLROOT . "/public/json/crm/Cron_Email.php?action=createContact" ?>',
                method: 'GET',
                dataType: 'JSON',
                data: {
                    civiliteContact: civiliteContact.value,
                    nomContact: nomContact.value,
                    prenomContact: prenomContact.value,
                    adresseContact: adresseContact.value,
                    codePostalContact: codePostalContact.value,
                    villeContact: villeContact.value,
                    telContact: telContact.value,
                    whatsapp: whatsapp.value,
                    skype: skype.value,
                    emailContact: emailContact.value,
                    idAuteur: '<?= $_SESSION["connectedUser"]->idUtilisateur ?>',
                    auteur: '<?= $_SESSION["connectedUser"]->fullName ?>'
                },
                beforeSend: function() {
                    $('#modalNewContact').modal('hide');
                    $('#loaderModal').modal('show');
                },
                success: function(response) {
                    console.log(response)
                    $('#loaderModal').modal('hide');
                    const reponseObj = (response);
                    if (typeDestinataire == 1) {
                        contactSelecte(reponseObj.email);
                        document.getElementById('placeContact1').innerHTML =
                            '<p style="text-align: center; color: red; font-size: 20px;">Chargement... <br></p><br><br><center><img src="<?= URLROOT ?>/public/images/new-loader.gif" alt class="rounded-circle" style="margin: auto; width: 10%;" /></center>';
                        getListeContactsLoad(contactDefaulAdded, 1);
                        destinatairesSelected();
                    } else if (typeDestinataire == 2) {
                        contactCopieSelecte(reponseObj.email);
                        document.getElementById('placeContact2').innerHTML =
                            '<p style="text-align: center; color: red; font-size: 20px;">Chargement... <br></p><br><br><center><img src="<?= URLROOT ?>/public/images/new-loader.gif" alt class="rounded-circle" style="margin: auto; width: 10%;" /></center>';
                        getListeContactsCopieLoad(contactCopieDefaulAdded);
                        contactCopieSelected()
                    }
                },
                error: function(response) {
                    console.log("error")
                    console.log(response)
                    $('#loaderModal').modal('hide');
                },
                complete: function() {
                    setTimeout(() => {
                        $('#loaderModal').modal('hide');
                        if (typeDestinataire == 1) {
                            $('#sucessMessageP2').html(
                                "Contact créé et ajouté à la liste des destinataires du mail avec succès !"
                            );
                        } else if (typeDestinataire == 2) {
                            $('#sucessMessageP2').html(
                                "Contact créé et ajouté en copie du mail avec succès !"
                            );
                        }
                        $('#sucessMessageModal2').modal('show');
                    }, "1000");
                },
            });
        }

    }

    function onChangeEmail() {
        let emailSociete = document.getElementById("emailSociete").value;
        $.ajax({
            method: 'GET',
            url: '<?= URLROOT . "/public/json/crm/Cron_Email.php?action=findByEmailSociete&email=" ?>' +
                emailSociete,
            success: function(data) {
                existEmail = JSON.parse(data);
                let obj = JSON.parse(data);
                if (obj != false) {
                    alert("Cet email est enregistré pour la société '" + obj.name + '\'');
                }
            },
            error: function(jqXHR, error, errorThrown) {
                console.log(jqXHR.responseText);
            }
        });
    }

    function submitCrateCompany() {

        var siretSociete = document.getElementById('siretSociete');
        var rcsSociete = document.getElementById('rcsSociete');
        var villeRcsSociete = document.getElementById('villeRcsSociete');
        var codeNafSociete = document.getElementById('codeNafSociete');
        var activiteSociete = document.getElementById('activiteSociete');
        var effectifSociete = document.getElementById('effectifSociete');

        var nomSociete = document.getElementById('nomSociete');
        var enseigneSociete = document.getElementById('enseigneSociete');
        var emailSociete = document.getElementById('emailSociete');
        var telephoneSociete = document.getElementById('telephoneSociete');
        var siteWebSociete = document.getElementById('siteWebSociete');
        var categorieSociete = document.getElementById('categorieSociete');

        var adresseSociete = document.getElementById('adresseSociete');
        var codePostalSociete = document.getElementById('codePostalSociete');
        var villeSociete = document.getElementById('villeSociete');
        var departementSociete = document.getElementById('departementSociete');
        var regionSociete = document.getElementById('regionSociete');
        var paysSociete = document.getElementById('paysSociete');

        var fieldnomsiretSociete = document.getElementById('fieldnomsiretSociete');
        var fieldemailSociete = document.getElementById('fieldemailSociete');
        var fieldemailSocieteinvalide = document.getElementById('fieldemailSocieteinvalide');

        var submit = true;
        if (siretSociete.value == '' || siretSociete.value == ' ') {
            submit = false;
            fieldsiretSociete.style.display = 'block';
        } else {
            fieldsiretSociete.style.display = 'none';
        }

        if (emailSociete.value == '' || emailSociete.value == ' ') {
            submit = false;
            fieldemailSociete.style.display = 'block';
        } else {
            fieldemailSociete.style.display = 'none';
            if (!validateEmail(emailSociete.value)) {
                submit = false;
                fieldemailSocieteinvalide.style.display = 'block';
            } else {
                fieldemailSocieteinvalide.style.display = 'none';
            }
        }

        if (telephoneSociete.value == '' || telephoneSociete.value == ' ') {
            submit = false;
            fieldtelephoneSociete.style.display = 'block';
        } else {
            fieldtelephoneSociete.style.display = 'none';
        }

        if (existSiretSociete != false) {
            alert("Ce numéro de siret est enregistré pour la société '" + existSiretSociete.name + '\'');
            submit = false;
        }

        if (existEmail != false) {
            alert("Cet email est enregistré pour la société '" + existEmail.name + '\'');
            submit = false;
        }

        if (submit == true) {
            $.ajax({
                url: '<?= URLROOT . "/public/json/crm/Cron_Email.php?action=createCompany" ?>',
                method: 'POST',
                dataType: "JSON",
                data: {
                    siretSociete: siretSociete.value,
                    rcsSociete: rcsSociete.value,
                    villeRcsSociete: villeRcsSociete.value,
                    codeNafSociete: codeNafSociete.value,
                    activiteSociete: activiteSociete.value,
                    effectifSociete: effectifSociete.value,
                    nomSociete: nomSociete.value,
                    enseigneSociete: enseigneSociete.value,
                    emailSociete: emailSociete.value,
                    telephoneSociete: telephoneSociete.value,
                    siteWebSociete: siteWebSociete.value,
                    categorieSociete: categorieSociete.value,
                    adresseSociete: adresseSociete.value,
                    codePostalSociete: codePostalSociete.value,
                    villeSociete: villeSociete.value,
                    departementSociete: departementSociete.value,
                    regionSociete: regionSociete.value,
                    paysSociete: paysSociete.value,
                    idAuteur: '<?= $_SESSION["connectedUser"]->idUtilisateur ?>',
                    auteur: '<?= $_SESSION["connectedUser"]->fullName ?>'
                },
                beforeSend: function() {
                    $('#modalNewCompany').modal('hide');
                    $('#loaderModal').modal('show');
                },
                success: function(response) {
                    //console.log(response);
                    const reponseObj = (response);
                    if (typeDestinataire == 1) {
                        companySelecte(reponseObj.email);
                        document.getElementById('placeContact1').innerHTML =
                            '<p style="text-align: center; color: red; font-size: 20px;">Chargement... <br></p><br><br><center><img src="<?= URLROOT ?>/public/images/new-loader.gif" alt class="rounded-circle" style="margin: auto; width: 10%;" /></center>';
                        getListeContactsLoad(contactDefaulAdded, 1);
                        destinatairesSelected();
                    } else if (typeDestinataire == 2) {
                        contactCopieSelecte(reponseObj.email);
                        document.getElementById('placeContact2').innerHTML =
                            '<p style="text-align: center; color: red; font-size: 20px;">Chargement... <br></p><br><br><center><img src="<?= URLROOT ?>/public/images/new-loader.gif" alt class="rounded-circle" style="margin: auto; width: 10%;" /></center>';
                        getListeContactsCopieLoad(contactCopieDefaulAdded);
                        contactCopieSelected()
                    }
                },
                complete: function() {
                    setTimeout(() => {
                        $('#loaderModal').modal('hide');
                        if (typeDestinataire == 1) {
                            $('#sucessMessageP2').html(
                                "Société créé et ajouté à la liste des destinataires du email avec succès !"
                            );
                        } else if (typeDestinataire == 2) {
                            $('#sucessMessageP2').html(
                                "Société créé et ajouté en copie du email avec succès !"
                            );
                        }
                        $('#sucessMessageModal2').modal('show');
                    }, "1000");
                },
            });
        }

    }

    function displayNames2(value) {
        removeElements();
        $.ajax({
            url: '<?= URLROOT . '/public/json/crm/Cron_Email.php' ?>',
            method: 'GET',
            data: {
                action: 'autoCompletPlaceId',
                item: value[1]
            },
            success: function(response2) {
                const obj2 = JSON.parse(response2);
                var adresss = obj2['result']['adr_address'];
                document.getElementById('hiddenId').innerHTML = adresss;
                var addr = $(".street-address").html();
                var cp = $(".postal-code").html();
                var locality = $(".locality").html();

                if (addr != null && cp != null && locality != null) {
                    document.getElementById('adresseContact').value = addr;
                    document.getElementById('codePostalContact').value = cp;
                    document.getElementById('villeContact').value = locality;
                } else {
                    document.getElementById('adresseContact').value = addr;
                    document.getElementById('codePostalContact').value = '';
                    document.getElementById('villeContact').value = '';
                }

            }
        });
    }

    function removeElements() {
        let items = document.querySelectorAll(".list-items");
        items.forEach((item) => {
            item.remove();
        });
    }


    function completAdress2(val) {
        $.ajax({
            url: '<?= URLROOT . '/public/json/crm/Cron_Email.php' ?>',
            method: 'GET',
            data: {
                action: 'autoCompletString',
                item: val
            },
            success: function(response) {
                const obj = JSON.parse(response);
                removeElements();
                names = [];
                for (var k = 0; k < obj['predictions'].length; k++) {
                    var name = [obj['predictions'][k]['description'], obj['predictions'][k][
                        'place_id'
                    ]];
                    names.push(name);
                }
                refreshAutocomplate2(val);
            }
        });
    }

    function refreshAutocomplate2(value) {
        removeElements();
        for (let i of names) {
            let listItem = document.createElement("li");
            listItem.classList.add("list-items");
            listItem.style.cursor = "pointer";
            listItem.setAttribute("onclick", 'displayNames2(["' + i[0] + '","' + i[1] + '"])');
            let word = i[0].substr(0, value.length);
            word += i[0].substr(value.length);
            listItem.innerHTML = word;
            document.querySelector(".list").appendChild(listItem);
        }
    }


    function displayNames3(value) {
        removeElements();
        $.ajax({
            url: '<?= URLROOT . '/public/json/crm/Cron_Email.php' ?>',
            method: 'GET',
            data: {
                action: 'autoCompletPlaceId',
                item: value[1]
            },
            success: function(response2) {
                const obj2 = JSON.parse(response2);
                var adresss = obj2['result']['adr_address'];
                document.getElementById('hiddenId').innerHTML = adresss;
                var addr = $(".street-address").html();
                console.log(obj2.result.address_components);
                document.getElementById('adresseSociete').value = addr;
                document.getElementById('codePostalSociete').value = obj2.result
                    .address_components[6][
                        'long_name'
                    ];
                document.getElementById('villeSociete').value = obj2.result.address_components[
                    2]['long_name'];
                document.getElementById('departementSociete').value = obj2.result
                    .address_components[3][
                        'long_name'
                    ];
                document.getElementById('regionSociete').value = obj2.result.address_components[
                    4]['long_name'];
                document.getElementById('paysSociete').value = obj2.result.address_components[5]
                    ['long_name'];


            }
        });
    }

    function completAdress3(val) {
        $.ajax({
            url: '<?= URLROOT . '/public/json/crm/Cron_Email.php' ?>',
            method: 'GET',
            data: {
                action: 'autoCompletString',
                item: val
            },
            success: function(response) {
                const obj = JSON.parse(response);
                removeElements();
                names = [];
                for (var k = 0; k < obj['predictions'].length; k++) {
                    var name = [obj['predictions'][k]['description'], obj['predictions'][k][
                        'place_id'
                    ]];
                    names.push(name);
                }
                refreshAutocomplate3(val);
            }
        });
    }

    function refreshAutocomplate3(value) {
        removeElements();
        for (let i of names) {
            let listItem = document.createElement("li");
            listItem.style.margin = "10px";
            listItem.classList.add("list-items");
            listItem.style.cursor = "pointer";
            listItem.setAttribute("onclick", 'displayNames3(["' + i[0] + '","' + i[1] + '"])');
            let word = i[0].substr(0, value.length);
            word += i[0].substr(value.length);
            listItem.innerHTML = word;
            document.querySelector(".list-company").appendChild(listItem);
        }
    }

    function destinatairesSelected() {
        var toAdress = document.getElementById('toAdress');
        let valeur = '';
        contactDefaulAdded.forEach((adresse) => {
            valeur += adresse + ',';
        });
        companyDefaulAdded.forEach((adresse) => {
            valeur += adresse + ',';
        });
        toAdress.value = valeur;
    }

    function contactCopieSelected() {
        var ccAdress = document.getElementById('ccAdress');
        let valeur = '';
        contactCopieDefaulAdded.forEach((adresse) => {
            valeur += adresse + ',';
        });

        companyCopieDefaulAdded.forEach((adresse) => {
            valeur += adresse + ',';
        });
        ccAdress.value = valeur;
    }

    function removeItem(array, item) {
        var newArray = [];
        array.forEach((value) => {
            if (value != item) {
                newArray.push(value);
            }
        });
        return newArray;
    }

    function destinatairesSelectedModal() {
        destinatairesSelected();
        $('#selectQuiEdit').modal('hide');
    }

    function contactsCopieSelectedModal() {
        contactCopieSelected();
        $('#selectQuiEditCopie').modal('hide');
    }

    function destinatairesSelectedTableau() {
        document.getElementById('placeContact1').innerHTML =
            '<p style="text-align: center; color: red; font-size: 20px;">Chargement... <br></p><br><br><center><img src="<?= URLROOT ?>/public/images/new-loader.gif" alt class="rounded-circle" style="margin: auto; width: 10%;" /></center>';
        getListeContactsLoad(contactDefaulAdded, 1);
        destinatairesSelected();
        $('#mailModal').modal('show');
    }

    function selectContactsCopie() {
        $('#selectQuiEditCopie').modal('show');
    }

    function selectContacts() {
        $('#selectQuiEdit').modal('show');
    }

    function contactSelecte(emailContact) {
        contactDefaulAdded.push(emailContact);
    }

    function companySelecte(email) {
        companyDefaulAdded.push(email);
    }

    function contactUnselected(emailContact) {
        contactDefaulAdded = removeItem(contactDefaulAdded, emailContact);
    }

    function contactCopieSelecte(emailContact) {
        contactCopieDefaulAdded.push(emailContact);
    }

    function contactCopieUnselected(emailContact) {
        contactCopieDefaulAdded = removeItem(contactCopieDefaulAdded, emailContact);
    }

    function prestataireSelectedEdit(emailCompany) {
        companyDefaulAdded.push(emailCompany);
    }

    function prestataireUnselectedEdit(emailCompany) {
        companyDefaulAdded = removeItem(companyDefaulAdded, emailCompany);
    }

    function prestataireCopieSelectedEdit(emailCompany) {
        companyCopieDefaulAdded.push(emailCompany);
    }

    function prestataireCopieUnselectedEdit(emailCompany) {
        companyCopieDefaulAdded = removeItem(companyCopieDefaulAdded, emailCompany);
    }

    function contactNewEvent(element, idContact, emailContact, modal) {
        document.getElementById('Edit_checkBoxContact_' + idContact + '_' + modal).value = (document
            .getElementById(
                'Edit_checkBoxContact_' + idContact + '_' + modal).checked == false) ? 'on' : 'off';
        document.getElementById('Edit_checkBoxContact_' + idContact + '_' + modal).checked = (document
            .getElementById(
                'Edit_checkBoxContact_' + idContact + '_' + modal).value == 'on') ? true : false;
        document.getElementById('trEdit_checkBoxContact_' + idContact + '_' + modal).style.background = (
                document
                .getElementById('Edit_checkBoxContact_' + idContact + '_' + modal).checked == false) ?
            'none' : '#ffab005c';
        if (document.getElementById('Edit_checkBoxContact_' + idContact + '_' + modal).checked == true) {
            contactSelecte(emailContact);
        } else {
            contactUnselected(emailContact);
        }
    }

    function contactCopieNewEvent(element, idContact, emailCopie, modal) {
        document.getElementById('Edit_checkBoxContact_' + idContact + '_' + modal).value = (document
            .getElementById(
                'Edit_checkBoxContact_' + idContact + '_' + modal).checked == false) ? 'on' : 'off';
        document.getElementById('Edit_checkBoxContact_' + idContact + '_' + modal).checked = (document
            .getElementById(
                'Edit_checkBoxContact_' + idContact + '_' + modal).value == 'on') ? true : false;
        document.getElementById('trEdit_checkBoxContact_' + idContact + '_' + modal).style.background = (
                document
                .getElementById('Edit_checkBoxContact_' + idContact + '_' + modal).checked == false) ?
            'none' : '#ffab005c';
        if (document.getElementById('Edit_checkBoxContact_' + idContact + '_' + modal).checked == true) {
            contactCopieSelecte(emailCopie);
        } else {
            contactCopieUnselected(emailCopie);
        }
    }

    function contactCopieNewEvent(element, idContact, emailCopie, modal) {
        document.getElementById('Edit_checkBoxContact_' + idContact + '_' + modal).value = (document
            .getElementById(
                'Edit_checkBoxContact_' + idContact + '_' + modal).checked == false) ? 'on' : 'off';
        document.getElementById('Edit_checkBoxContact_' + idContact + '_' + modal).checked = (document
            .getElementById(
                'Edit_checkBoxContact_' + idContact + '_' + modal).value == 'on') ? true : false;
        document.getElementById('trEdit_checkBoxContact_' + idContact + '_' + modal).style.background = (
                document
                .getElementById('Edit_checkBoxContact_' + idContact + '_' + modal).checked == false) ?
            'none' : '#ffab005c';
        if (document.getElementById('Edit_checkBoxContact_' + idContact + '_' + modal).checked == true) {
            contactCopieSelecte(emailCopie);
        } else {
            contactCopieUnselected(emailCopie);
        }
    }

    function companyNewEvent(element, idCompany, email) {
        document.getElementById('Edit_checkBoxPrestataire_' + idCompany).value = (document.getElementById(
            'Edit_checkBoxPrestataire_' + idCompany).checked == false) ? 'on' : 'off';
        document.getElementById('Edit_checkBoxPrestataire_' + idCompany).checked = (document.getElementById(
            'Edit_checkBoxPrestataire_' + idCompany).value == 'on') ? true : false;
        element.style.background = (document.getElementById('Edit_checkBoxPrestataire_' + idCompany)
                .checked == false) ?
            'none' : '#ffab005c';
        if (document.getElementById('Edit_checkBoxPrestataire_' + idCompany).checked == true) {
            prestataireSelectedEdit(email);
        } else {
            prestataireUnselectedEdit(email);
        }
    }

    function companyCopieNewEvent(element, idCompany, email) {
        document.getElementById('Edit_checkBoxPrestataireCopie_' + idCompany).value = (document
            .getElementById(
                'Edit_checkBoxPrestataireCopie_' + idCompany).checked == false) ? 'on' : 'off';
        document.getElementById('Edit_checkBoxPrestataireCopie_' + idCompany).checked = (document
            .getElementById(
                'Edit_checkBoxPrestataireCopie_' + idCompany).value == 'on') ? true : false;
        element.style.background = (document.getElementById('Edit_checkBoxPrestataireCopie_' + idCompany)
            .checked ==
            false) ? 'none' : '#ffab005c';
        if (document.getElementById('Edit_checkBoxPrestataireCopie_' + idCompany).checked == true) {
            prestataireCopieSelectedEdit(email);
        } else {
            prestataireCopieUnselectedEdit(email);
        }
    }


    function getListeContactsLoad(contactDefaulAdded, modal) {
        $.ajax({
            url: '<?= URLROOT . '/public/json/crm/Cron_Email.php?action=getListeContacts2' ?>',
            method: 'POST',
            data: {
                contactDefaulAdded: contactDefaulAdded,
                companyDefaulAdded: companyDefaulAdded,
                modal: modal,
                idOp: "0"
            },
            success: function(reponseList) {
                // console.log(reponseList)
                const reponseObjList = JSON.parse(reponseList);
                document.getElementById('placeContact' + modal).innerHTML = reponseObjList;
                $('.qui-contacts').DataTable({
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
                    }
                });

                $('.qui-societes').DataTable({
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
                    }
                });
            }
        });
    }

    function getListeContactsCopieLoad(contactCopieDefaulAdded) {
        $.ajax({
            url: '<?= URLROOT . '/public/json/crm/Cron_Email.php?action=getListeContacts3' ?>',
            method: 'POST',
            data: {
                contactCopieDefaulAdded: contactCopieDefaulAdded,
                modal: 3,
                idOp: <?= $idOp ?>
            },
            success: function(reponseList) {
                // console.log("success")
                // console.log(reponseList)
                const reponseObjList = JSON.parse(reponseList);
                document.getElementById('placeContact2').innerHTML = reponseObjList;
                $('.qui-contacts-copie').DataTable({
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
                    }
                });
            },
            error: function(reponseList) {
                console.log("error")
                console.log(reponseList)
            }
        });
    }

    function supprimerPJ(element, indice) {
        attachmentListMail.splice(indice);
        var parentDiv = element.parentNode;
        //parentDiv.parentNode.remove();
        parentDiv.remove();
    }


    function selectFileImageMail() {
        var input = document.createElement('input');
        input.accept = 'image/*';
        input.type = 'file';
        input.multiple = 'multiple';
        input.hidden = true;

        input.onchange = e => {
            var files = e.target.files;
            for (const file of files) {
                var li = document.createElement('li');
                attachmentListMail.push(file);
                const indice = attachmentListMail.indexOf(file);
                const url = URL.createObjectURL(file);
                li.innerHTML = '<a style="color: #0A1F44  !important;" href="' + url +
                    '" target="_blank">' + file[
                        'name'] +
                    '<spam>&nbsp;&nbsp;&nbsp; <a href="javascript:void(0)" onclick="supprimerPJ(this,' +
                    indice +
                    ')" title="Supprimer ce fichier" style="color: red; background: red; color: white; padding: 0px 2px 2px; margin-bottom: 5px;"><i class="fas fa-window-close"></i></a></spam>';
                var attachmentsMail = document.getElementById('attachmentsMail');
                attachmentsMail.appendChild(li);
            }
        }
        input.click();
    }

    function selectFileVideoMail() {
        var input = document.createElement('input');
        input.accept = 'video/*';
        input.type = 'file';
        input.multiple = 'multiple';
        input.hidden = true;

        input.onchange = e => {
            var files = e.target.files;
            for (const file of files) {
                var li = document.createElement('li');
                attachmentListMail.push(file);
                const indice = attachmentListMail.indexOf(file);
                const url = URL.createObjectURL(file);
                li.innerHTML = '<a style="color: #0A1F44  !important;" href="' + url +
                    '" target="_blank">' + file[
                        'name'] +
                    '<spam>&nbsp;&nbsp;&nbsp; <a href="javascript:void(0)" onclick="supprimerPJ(this,' +
                    indice +
                    ')" title="Supprimer ce fichier" style="color: red; background: red; color: white; padding: 0px 2px 2px; margin-bottom: 5px;"><i class="fas fa-window-close"></i></a></spam>';
                var attachmentsMail = document.getElementById('attachmentsMail');
                attachmentsMail.appendChild(li);
            }
        }
        input.click();
    }

    function selectFileDocMail() {
        var input = document.createElement('input');
        input.accept = '.xlsx,.xls,.doc, .docx,.ppt, .pptx,.txt,.pdf';
        input.type = 'file';
        input.multiple = 'multiple';
        input.hidden = true;

        input.onchange = e => {
            var files = e.target.files;
            for (const file of files) {
                var li = document.createElement('li');
                attachmentListMail.push(file);
                const indice = attachmentListMail.indexOf(file);
                const url = URL.createObjectURL(file);
                li.innerHTML = '<a style="color: #0A1F44  !important;" href="' + url +
                    '" target="_blank">' + file[
                        'name'] +
                    '<spam>&nbsp;&nbsp;&nbsp; <a href="javascript:void(0)" onclick="supprimerPJ(this,' +
                    indice +
                    ')" title="Supprimer ce fichier" style="color: red; background: red; color: white; padding: 0px 2px 2px; margin-bottom: 5px;"><i class="fas fa-window-close"></i></a></spam>';
                var attachmentsMail = document.getElementById('attachmentsMail');
                attachmentsMail.appendChild(li);
            }
        }
        input.click();
    }

    function opportunityDocChoosed() {
        $('#modalChooseDocOpprotunity').modal('hide');
    }

    function supprimerPJOp(element, indice, idDoc) {
        attachmentListMail.splice(indice);
        var parentDiv = element.parentNode;
        parentDiv.parentNode.remove();
        document.getElementById('trCheckBoxDocOpprotunity_' + idDoc).style.background = 'none';
        document.getElementById('CheckBoxDocOpprotunity_' + idDoc).checked = false;
    }

    function docOppClick(idDoc, urlDocument, nomDocument) {
        if (document.getElementById('CheckBoxDocOpprotunity_' + idDoc).checked == false) {
            const regex = /\.(\w+)$/;
            const match = urlDocument.match(regex);
            if (match) {
                const extension = match[1];
                nomDocument = nomDocument.replace('.' + extension, "");
                fetch(urlDocument)
                    .then(response => response.blob())
                    .then(blob => {
                        const file = new File([blob], nomDocument + '.' + extension, {
                            type: `application/${extension}`
                        });
                        var li = document.createElement('li');
                        attachmentListMail.push(file);
                        const indice = attachmentListMail.indexOf(file);
                        var element = document.getElementById("idPjOp" + idDoc);
                        supprimerPJOp(element, indice, idDoc);
                    });
            }
        } else {
            document.getElementById('trCheckBoxDocOpprotunity_' + idDoc).style.background = '#ffab005c';
            const regex = /\.(\w+)$/;
            const match = urlDocument.match(regex);
            if (match) {
                const extension = match[1];
                nomDocument = nomDocument.replace('.' + extension, "");
                fetch(urlDocument)
                    .then(response => response.blob())
                    .then(blob => {
                        const file = new File([blob], nomDocument + '.' + extension, {
                            type: `application/${extension}`
                        });
                        var li = document.createElement('li');
                        attachmentListMail.push(file);
                        const indice = attachmentListMail.indexOf(file);
                        li.innerHTML = file['name'] +
                            '<spam>&nbsp;&nbsp;&nbsp; <a href="javascript:void(0)" id="idPjOp' + idDoc +
                            '" onclick="supprimerPJOp(this,' + indice + ',' + idDoc +
                            ')" title="Supprimer ce fichier" style="color: red; background: red; color: white; padding: 0px 2px 2px; margin-bottom: 15px;"><i class="fas fa-window-close"></i></a></spam>';
                        var attachmentsMail = document.getElementById('attachmentsMail');
                        attachmentsMail.appendChild(li);

                    });
            }
        }
    }

    function sendNewMail() {
        var form_data = new FormData();
        var i = 0;
        attachmentListMail.forEach(file_data => {
            i++;
            form_data.append("file_" + i, file_data);
        });

        var emailContaint = tinyMCE.editors['emailContaint'].getContent();
        var toAdress = document.getElementById('toAdress').value;
        var ccAdress = document.getElementById('ccAdress').value;
        var mailObject = document.getElementById('mailObject').value;
        var ifSeparateSend = document.getElementById('ifSeparateSend').value == "on" ? "1" : "0";
        var idExpediteur = document.getElementById('expediteur').value;

        form_data.append("nbAttachment", i);
        form_data.append("toAdress", toAdress);
        form_data.append("ccAdress", ccAdress);
        form_data.append("mailObject", mailObject);
        form_data.append("emailContaint", emailContaint);
        form_data.append("ifSeparateSend", ifSeparateSend);
        form_data.append("idExpediteur", idExpediteur);
        form_data.append("fullName", "<?= $_SESSION["connectedUser"]->fullName ?>");

        $.ajax({
            url: '<?= URLROOT . "/public/json/crm/Cron_Email.php?action=sendNewMail&idUser=" . $_SESSION["connectedUser"]->idUtilisateur ?>',
            dataType: 'script',
            cache: false,
            contentType: false,
            processData: false,
            data: form_data,
            method: 'POST',
            beforeSend: function() {
                $('#mailModal').modal('hide');
                $('#loaderModal').modal('show');
            },
            success: function(response) {
                console.log(response)
                $('#loaderModal').modal('hide');
                const obj = JSON.parse(response);
                console.log("success");
                console.log(obj);
            },
            error: function(response) {
                $('#loaderModal').modal('hide');
                const obj = JSON.parse(response);
                console.log("error");
                console.log(obj);
            },
            complete: function() {
                setTimeout(() => {
                    var message = encodeURIComponent("Email envoyé avec succès !");
                    history.back();
                    // location.href = '<?= URLROOT . '/Ticket2/messageBakGlobal?message='; ?>' + message;
                }, "1000");
            },
        })
    }


    $(document).ready(function() {
        document.getElementById('placeContact1').innerHTML =
            '<p style="text-align: center; color: red; font-size: 20px;">Chargement... <br></p><br><br><center><img src="<?= URLROOT ?>/public/images/new-loader.gif" alt class="rounded-circle" style="margin: auto; width: 10%;" /></center>';
        document.getElementById('placeContact2').innerHTML =
            '<p style="text-align: center; color: red; font-size: 20px;">Chargement... <br></p><br><br><center><img src="<?= URLROOT ?>/public/images/new-loader.gif" alt class="rounded-circle" style="margin: auto; width: 10%;" /></center>';
        getListeContactsLoad(contactDefaulAdded, 1);
        getListeContactsCopieLoad(contactCopieDefaulAdded);

        <?php
        if (isset($_SESSION['message'])) {
        ?>
            document.getElementById('sucessMessageP').innerHTML = "<?= $_SESSION['message'] ?>";
            $('#sucessMessageModal').modal('show');
        <?php
        }
        unset($_SESSION['message']);
        ?>

        tinymce.init({
            selector: '#emailContaint',
            language: 'fr_FR',
            menubar: 'format',
            height: "400",
            branding: false,
            browser_spellcheck: true,
            contextmenu: false,
            relative_urls: false,
            remove_script_host: false,
            plugins: 'lists advlist',
            toolbar: 'undo redo || bold italic underline strikethrough || fontselect || forecolor backcolor || alignleft aligncenter alignright alignjustify || bullist numlist || outdent indent '

        });

        $('.table-class').DataTable({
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
            }
        });
    });
</script>