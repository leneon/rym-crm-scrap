<?php
redirectToConnection();
?>

<link rel="stylesheet" type="text/css" href="<?= URLROOT ?>/assets/ticket/vendor/libs/multiselect/css/style.css">
<link rel="stylesheet" type="text/css" href="<?= URLROOT ?>/assets/ticket/vendor/libs/bootstrap/css/bootstrap.css" />
<link rel="stylesheet" type="text/css" href="<?= URLROOT ?>/assets/ticket/css/ticket.css" />
<link rel="stylesheet" type="text/css" href="<?= URLROOT ?>/assets/ticket/css/tenue-reunion.css" />


<link rel="stylesheet" type="text/css" href="<?= URLROOT ?>/assets/ticket/vendor/libs/tinymce/skin.css" />
<link rel="stylesheet" type="text/css" href="<?= URLROOT ?>/assets/ticket/css/ticket.css" />
<link rel="stylesheet" href="<?= URLROOT ?>/assets/ticket/css/tenue-reunion.css" />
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
    var idTicketOld = idTicket = 0;
    var urlRoot = '<?= URLROOT ?>',
        listNote = [],
        attachmentListMail = [],
        attachmentListMailFwd = [],
        attachmentListMailFwdDefault = [],
        myMailAdress = '<?= $_SESSION["nomUser"]->emailContact ?>';
    var elementTr = null,
        elementCheckBox = null,
        elementContactTr = null,
        elementContactCheckBox = null;
    replyTo = '';
    var isTansfert = false;
</script>


<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row">
        <div class="col-lg-12 col-md-12 col-12 mb-12">
            <div class="card" style="padding: 5px; background: white; border: 1px solid #8f8f8f;">
                <div class="card-body">
                    <h4 class="" style="color: black; ">
                        Détails ticket
                    </h4>
                    <hr>

                    <?php
                    if (isset($_SESSION['fromContext']) && $_SESSION['fromContext'] == true) {
                    ?>
                        <a href="<?= isset($_SESSION['BAK_URL_LISTE']) && $_SESSION['BAK_URL_LISTE'] != '' ? $_SESSION['BAK_URL_LISTE'] : URLROOT . '/Ticket2/liste/' ?>"
                            class="btn btn-primary" title="Ticket précédent"><i class='fas fa-angle-double-left'></i>
                            Retour à la fiche
                        </a>
                    <?php
                    } else {
                    ?>
                        <a href="<?= isset($_SESSION['BAK_URL_LISTE']) && $_SESSION['BAK_URL_LISTE'] != '' ? $_SESSION['BAK_URL_LISTE'] : URLROOT . '/Ticket2/liste/' ?>"
                            class="btn btn-primary" title="Ticket précédent"><i class='fas fa-angle-double-left'></i>
                            Liste tickets
                        </a>
                        &nbsp;&nbsp;&nbsp;&nbsp;
                        <a href="<?= URLROOT . '/Ticket2/dashboard' ?>" style="background: #0A1F44 ;" class="btn btn-primary"
                            title="Ticket précédent"><i class='fas fa-angle-double-left'></i>
                            Aller au tableau de bord
                        </a>
                        &nbsp;&nbsp;&nbsp;&nbsp;
                        <a href="<?= URLROOT . '/Ticket2/calendrier' ?>" style="background: #0A1F44 ;"
                            class="btn btn-primary" title="Ticket précédent"><i class='fas fa-angle-double-left'></i>
                            Calendrier des astreintes
                        </a>
                    <?php
                    }
                    ?>
                    <hr>
                    <?php
                    $statut = '';
                    if ($data['ticket']->statut == 2) {
                        $statut = '<sapan class="badge badge-success" style="text-transform: none; border-radius: 0px; color: white;">Clôturé</sapan>';
                    } elseif ($data['ticket']->statut == 1) {
                        $statut = '<sapan class="badge badge-warning" style="text-transform: none; border-radius: 0px; color: black; background: #ff9007;">Traité</sapan>';
                    } elseif ($data['ticket']->statut == 0) {
                        $statut = '<sapan class="badge badge-danger" style="text-transform: none; border-radius: 0px; color: black; background: #E1E0DE; border: 1px solid;">Non traité</sapan>';
                    }

                    $categorie = '';
                    if ($data['ticket']->categorie == 1) {
                        $categorie = 'E-mail';
                    }

                    ?>

                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="border: 2px solid #f3eded; padding: 10px;">
                                <strong>Numéro ticket:</strong> <?= $data['ticket']->numero ?>
                                <?php
                                $date1 = $data['ticket']->DateFin;
                                $date2 = date('Y-m-d H:i:s');
                                $timestamp1 = strtotime($date1);
                                $timestamp2 = strtotime($date2);
                                if ($data['ticket']->statut != 2 && $data['ticket']->statut != 3 && ($timestamp1 < $timestamp2)) {
                                ?>
                                    (
                                    <span style="color: red;">
                                        <i class="bx bx-alarm-off bx-sm align-middle"></i> Délais de traitement dépassé !
                                    </span>
                                    )
                                <?php
                                }
                                ?>
                                <br>
                            </td>
                            <td style="border: 2px solid #f3eded; padding: 10px;">
                                Contact/Société: <strong><?= $data['ticket']->EmailSender ?> </strong>
                                &nbsp;&nbsp;&nbsp;&nbsp;
                                <a hidden href="javascript:void(0)" class="btn btn-primary"
                                    onclick="modalChooseOpprotunity()">
                                    <?= isset($data['ticket']->idOpportunity) && $data['ticket']->idOpportunity != null ? "Changer l'opprtunité" : "Rattacher à une opération" ?>
                                </a>
                                <br>
                            </td>
                        </tr>
                        <tr>
                            <td style="width: 50%;  border: 2px solid #f3eded; padding: 10px;">
                                <strong>Intitulé:</strong> <?= $data['ticket']->intitule ?>
                            </td>
                            <td style="width: 50%;  border: 2px solid #f3eded; padding: 10px;">
                                <strong>Statut: </strong> <?= $statut ?>
                            </td>
                        </tr>
                        <tr>
                            <td style="width: 50%;  border: 2px solid #f3eded; padding: 10px;">
                                <strong>Date création du ticket: </strong>
                                <?= substr($data['ticket']->DateCreation, 8, 2) . '-' . substr($data['ticket']->DateCreation, 5, 2) . '-' . substr($data['ticket']->DateCreation, 0, 4) . '  ' . substr($data['ticket']->DateCreation, 11, 2) . ':' . substr($data['ticket']->DateCreation, 14, 2) ?>

                            <td style="width: 50%;  border: 2px solid #f3eded; padding: 10px;">
                                <strong>Date début traitement: </strong>
                                <?= substr($data['ticket']->DateDebut, 8, 2) . '-' . substr($data['ticket']->DateDebut, 5, 2) . '-' . substr($data['ticket']->DateDebut, 0, 4) . '  ' . substr($data['ticket']->DateDebut, 11, 2) . ':' . substr($data['ticket']->DateDebut, 14, 2) ?>

                            </td>
                        </tr>

                        <tr>
                            <td style="width: 50%;  border: 2px solid #f3eded; padding: 10px;">
                                <strong>Date clôture du ticket: </strong>
                                <?= substr($data['ticket']->DateCloture, 8, 2) . '-' . substr($data['ticket']->DateCloture, 5, 2) . '-' . substr($data['ticket']->DateCloture, 0, 4) . '  ' . substr($data['ticket']->DateCloture, 11, 2) . ':' . substr($data['ticket']->DateCloture, 14, 2) ?>
                            </td>


                            <td style="width: 50%;  border: 2px solid #f3eded; padding: 10px;">
                                <strong>Date fin traitement: </strong>
                                <?= substr($data['ticket']->DateFin, 8, 2) . '-' . substr($data['ticket']->DateFin, 5, 2) . '-' . substr($data['ticket']->DateFin, 0, 4) . '  ' . substr($data['ticket']->DateFin, 11, 2) . ':' . substr($data['ticket']->DateFin, 14, 2) ?>
                            </td>
                        </tr>

                        <tr>
                            <td style="width: 50%;  border: 2px solid #f3eded; padding: 10px;">
                                <strong>Date dernière mise à jour: </strong>
                                <?= substr($data['ticket']->dateMAJ, 8, 2) . '-' . substr($data['ticket']->dateMAJ, 5, 2) . '-' . substr($data['ticket']->dateMAJ, 0, 4) . '  ' . substr($data['ticket']->dateMAJ, 11, 2) . ':' . substr($data['ticket']->dateMAJ, 14, 2) ?>
                            </td>
                            <td style="width: 50%;  border: 2px solid #f3eded; padding: 10px;">
                            </td>
                        </tr>

                        <tr>
                            <td style="width: 50%;  border: 2px solid #f3eded; padding: 10px;">
                                <strong>Type ticket:</strong> <?= $categorie ?>
                            </td>
                            <td style="width: 50%;  border: 2px solid #f3eded; padding: 10px;">
                                <strong>Ticket affecté à:</strong>
                                <?= $data['ticket']->prenomAffect . ' ' . $data['ticket']->nomAffect ?>
                                &nbsp;&nbsp;&nbsp;&nbsp;
                                <a href="javascript:void(0)" class="btn btn-primary"
                                    onclick="modalChooseContactAffect()">
                                    <?= $data['ticket']->idContactAffec == null ? "Affecter à" : "Réaffecter à" ?>
                                </a>
                            </td>
                        </tr>


                    </table>
                    <br>

                    <br><br>
                    <?php
                    if ($data['ticket']->categorie  == 1) {

                    ?>

                        <div class="card accordion-item"
                            style="border-radius: none !important; box-shadow: none !important; margin-bottom: 10px !important;">
                            <h2 class="accordion-header" onclick="">
                                <button type="button" class="accordion-button collapsed" data-toggle="collapse"
                                    data-target="#action_TACHE" aria-expanded="false" aria-controls="action_TACHE"
                                    style="padding-top: 15px; padding-bottom: 25px; border-radius: 0px !important; box-shadow: none !important;<?= $data['ticket']->statut == 2 ? " background-color: green;color: white;" : ($data['ticket']->statut == 1 ? " background-color: green;color:" : "") ?>">
                                    <table style="width: 95%;">
                                        <?php
                                        if (true) {
                                        ?>
                                            <tr>
                                                <td style="text-align: right;">
                                                    <?php
                                                    if ($data['ticket']->statut == 0) {
                                                    ?>
                                                        <span style=" color: red;">(Non traité)</span>
                                                    <?php
                                                    } elseif ($data['ticket']->statut == 1) {
                                                    ?>
                                                        <span>(Traité)</span>
                                                    <?php
                                                    } elseif ($data['ticket']->statut == 2) {
                                                    ?>
                                                        <span>(Clôturé)</span>
                                                    <?php
                                                    }

                                                    ?>
                                                </td>
                                            </tr>
                                        <?php
                                        }
                                        ?>
                                        <tr>
                                            <td style="text-transform: uppercase;">
                                                E-mail
                                            </td>
                                        </tr>
                                    </table>

                                </button>
                            </h2>
                            <div id="action_TACHE" class="accordion-collapse collapse show"
                                data-bs-parent="#lisActionOj_<?= '0' ?>" style="box-shadow: none !important;">
                                <div class="accordion-body" style="box-shadow: none !important; padding: 0px;">
                                    <div
                                        style="width: 100%; background: #E1E0DE; text-align: justify; padding-bottom: 5px !important;">
                                        <table>
                                            <tr>

                                                <?php
                                                if ($data['ticket']->statut == 0  || $data['ticket']->statut == 1) {
                                                ?>
                                                    <td style="padding: 10px;">
                                                        <a href="javascript:void(0)" id="answerBtn" data-toggle="modal"
                                                            data-target="#answerModal" class="btn btn-primary" onclick="
                                                            resetdefaultData();
                                                            isTansfert=false;" style="display: none;">Répondre</a>
                                                    </td>

                                                    <td style="padding: 10px;">
                                                        <a href="javascript:void(0)" id="forwardBtn" class="btn btn-primary"
                                                            onclick="tranfertConversation();" style="display: none;">Transférer
                                                            Discussion</a>
                                                    </td>
                                                <?php
                                                }
                                                ?>

                                                <td style="padding: 10px;">
                                                    <a href="javascript:void(0)" data-toggle="modal"
                                                        data-target="#closeTicketEmail" class="btn btn-primary" onclick=""
                                                        style="display: none;" id="btnCloturerEmail">Clôturer le
                                                        ticket</a>
                                                </td>
                                                <td style="padding: 10px;">
                                                    <a href="javascript:void(0)" data-toggle="modal"
                                                        data-target="#askCloseTicketEmail" class="btn btn-primary"
                                                        onclick="" style="display: none;" id="btnAscCloturerEmail">Demander
                                                        la clôture</a>
                                                </td>
                                                <td style="padding: 10px;">
                                                    <?php
                                                    if ($_SESSION["nomUser"]->role == 1 || $_SESSION["nomUser"]->role == 2) {
                                                    ?>
                                                        <a href="javascript:void(0)" id="btnsapmmContact" data-toggle="modal"
                                                            data-target="#sapmmContact" class="btn btn-primary"
                                                            style="display: none;">Spammer le contact</a>
                                                    <?php
                                                    }
                                                    ?>
                                                </td>
                                                <td style="padding: 10px;">
                                                    <?php
                                                    if ($data['ticket']->statut == 2 && ($_SESSION["nomUser"]->role == 2 || $_SESSION["nomUser"]->role == 3 || $_SESSION["nomUser"]->role == 25)) {
                                                    ?>
                                                        <a href="<?= URLROOT . '/Ticket2/reopenTicketEmail/' . $data['ticket']->idTicket ?>"
                                                            class="btn btn-primary" onclick="" id="btnRouvrirEmail">Rouvrir le
                                                            ticket</a>
                                                    <?php
                                                    }
                                                    ?>
                                                </td>
                                                <td>
                                                    <div id="contactSpamed"
                                                        style="display: none; color: red; font-weight: bold;">( Ce contact
                                                        est spammé ! )</div>
                                                </td>
                                            </tr>
                                        </table>



                                    </div>

                                    <?php
                                    if ($data['ticket']->statut == 2 || $data['ticket']->statut == 1) {
                                    ?>
                                        <div class=" mt-3" id="accordeonHistoriqueEmail">
                                            <div class="table-responsive"
                                                style="padding-left: 20px; padding-right: 20px; padding-bottom: 20px;">
                                                <div class="card accordion-item"
                                                    style="border-radius: none !important; box-shadow: none !important;">
                                                    <h2 class="accordion-header" id="headingTwo">
                                                        <button type="button" class="accordion-button collapsed"
                                                            data-toggle="collapse" data-target="#blocHistorique"
                                                            aria-expanded="false" aria-controls="blocHistorique"
                                                            style="padding-top: 35px; padding-bottom: 35px; border-radius: 0px !important; box-shadow: none !important;">
                                                            <strong>Historique</strong>
                                                        </button>
                                                    </h2>
                                                    <div id="blocHistorique" class="accordion-collapse collapse show"
                                                        data-bs-parent="#accordeonHistoriqueEmail"
                                                        style="box-shadow: none !important;">
                                                        <div class="accordion-body" style="box-shadow: none !important;">
                                                            <br>

                                                            <div style="margin-left: 15px; margin-right: 15px;">
                                                                <table style="width: 100%;">
                                                                    <?php
                                                                    if ($data['ticket']->DateDemandeCloture != '') {
                                                                    ?>
                                                                        <tr>
                                                                            <td>
                                                                                <div
                                                                                    style="padding: 10px; padding-top: 10px; padding-bottom: 20px; width: 100%; border-radius: 0% 0px 20px 0%; border: 2px solid #E1E0DE; ">

                                                                                    <?php
                                                                                    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $data['ticket']->DateDemandeCloture);
                                                                                    ?>
                                                                                    <span style="font-weight: bold;">Auteur: </span>
                                                                                    <?= $data['ticket']->prenomAuteurDemandeCloture . ' ' . $data['ticket']->nomAuteurDemandeCloture; ?>
                                                                                    <br />
                                                                                    <span style="font-weight: bold;">Action:
                                                                                        <?= '<sapan class="badge badge-danger" style="text-transform: none; border-radius: 0px; color: black; background: #ff9007;">Traité</sapan>' ?><br />
                                                                                    </span>
                                                                                    <span style="font-weight: bold;">Date:
                                                                                    </span><?= $dt->format('d-m-Y H:i') ?>
                                                                                    <br /></span>
                                                                                    <hr>
                                                                                    <span style="font-weight: bold;">Commentaire:
                                                                                    </span><?= $data['ticket']->commentaireDemandeCloture ?>

                                                                                </div>
                                                                            </td>
                                                                        </tr>
                                                                    <?php
                                                                    }

                                                                    if ($data['ticket']->statut == 2) {
                                                                    ?>
                                                                        <tr>
                                                                            <td>
                                                                                <div
                                                                                    style="padding: 10px; padding-top: 10px; padding-bottom: 20px; width: 100%; border-radius: 0% 0px 20px 0%; border: 2px solid #E1E0DE; ">

                                                                                    <?php
                                                                                    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $data['ticket']->DateCloture);
                                                                                    ?>
                                                                                    <span style="font-weight: bold;">Auteur: </span>
                                                                                    <?= explode('/', $data['ticket']->auteurCloture)[0]; ?>
                                                                                    <br />
                                                                                    <span style="font-weight: bold;">Action:
                                                                                        <?= '<sapan class="badge badge-success" style="text-transform: none; border-radius: 0px; color: white; background: green;">Fermé</sapan>' ?><br />
                                                                                    </span>
                                                                                    <span style="font-weight: bold;">Date:
                                                                                    </span><?= $dt->format('d-m-Y H:i') ?>
                                                                                    <br /></span>
                                                                                    <hr>
                                                                                    <span style="font-weight: bold;">Commentaire:
                                                                                    </span><?= $data['ticket']->commentaire ?>

                                                                                </div>
                                                                            </td>
                                                                        </tr>
                                                                    <?php
                                                                    }
                                                                    ?>
                                                                </table>
                                                                <br>
                                                            </div>


                                                        </div>
                                                    </div>
                                                </div>
                                            </div>


                                        </div>
                                    <?php
                                    }
                                    ?>

                                    <div class=" mt-3" id="accordionorBlocAfterTenueAcion_<?= $data['ticket']->idTicket ?>">
                                        <div class="table-responsive"
                                            style="padding-left: 20px; padding-right: 20px; padding-bottom: 20px;">
                                            <div class="card accordion-item"
                                                style="border-radius: none !important; box-shadow: none !important;">
                                                <h2 class="accordion-header" id="headingTwo">
                                                    <button type="button" class="accordion-button collapsed"
                                                        data-toggle="collapse" data-target="#blocPj" aria-expanded="false"
                                                        aria-controls="blocPj"
                                                        style="padding-top: 35px; padding-bottom: 35px; border-radius: 0px !important; box-shadow: none !important; ">
                                                        <strong>Conversation</strong>
                                                    </button>
                                                </h2>
                                                <div id="blocPj" class="accordion-collapse collapse show"
                                                    data-bs-parent="#accordionorBlocAfterTenueAcion_<?= $data['ticket']->idTicket ?>"
                                                    style="box-shadow: none !important;">
                                                    <div class="accordion-body" style="box-shadow: none !important;">
                                                        <div id="loaderConversation">
                                                            <p style="text-align: center; color: red; font-size: 20px;">
                                                                Veuillez patienter... <br>
                                                            </p>
                                                            <br><br>
                                                            <center><img src="<?= URLROOT ?>/public/images/new-loader.gif"
                                                                    alt class="rounded-circle"
                                                                    style="margin: auto; width: 20%;" /></center>
                                                        </div>

                                                        <br>

                                                        <iframe id="iframConversation"
                                                            style="width: 100%; height: 100vh; border: none; display: none;"
                                                            src="<?= URLROOT . '/public/json/crm/Cron_Email.php?action=showConversation&ticket_id=' . $data['ticket']->idTicket ?>"></iframe>



                                                    </div>
                                                </div>
                                            </div>
                                        </div>


                                        <div hidden class="table-responsive"
                                            style="padding-left: 20px; padding-right: 20px; padding-bottom: 20px;">
                                            <div class="card accordion-item"
                                                style="border-radius: none !important; box-shadow: none !important;">
                                                <h2 class="accordion-header" id="headingTwo">
                                                    <button type="button" class="accordion-button collapsed"
                                                        data-toggle="collapse" data-target="#blocComm" aria-expanded="false"
                                                        aria-controls="blocComm"
                                                        style="padding-top: 35px; padding-bottom: 35px; border-radius: 0px !important; box-shadow: none !important; ">
                                                        <strong>Commentaires</strong>
                                                    </button>
                                                </h2>
                                                <div id="blocComm" class="accordion-collapse collapse"
                                                    data-bs-parent="#accordionorBlocAfterTenueAcion_<?= $data['ticket']->idTicket ?>"
                                                    style="box-shadow: none !important;">
                                                    <div class="accordion-body" style="box-shadow: none !important;">
                                                        <br>
                                                        <?php
                                                        if (($data['ticket']->statut != 2)) {
                                                        ?>
                                                            &nbsp;&nbsp;&nbsp;&nbsp;
                                                            <a href="javascript:void(0)" data-toggle="modal"
                                                                data-target="#add_Comment_<?= $data['ticket']->idTicket ?>"
                                                                class="btn btn-primary" onclick="">Ajouter</a>

                                                        <?php
                                                        }
                                                        ?>

                                                        <hr>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php
                    }

                    ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="add_Comment_<?= $data['ticket']->idTicket ?>" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" novalidate method="POST"
            action="<?= linkTo('Reunion', 'addCommentaireTAF', $data['ticket']->idTicket) ?>">
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">
                    Ajout d'un commentaire</h5>
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
                    style='font-size:28px; color:red; border: none !important; padding: 0px;'></button>
            </div>
            <div class="modal-body">
                <br><br>
                <textarea required placeholder="Ecrivez ici..." class="form-control"
                    id="addCommentTicket_<?= $data['ticket']->idTicket ?>" name="commentaire"></textarea>
            </div>
            <hr>
            <div class="modal-footer">
                <button type="submit" name="publierBtn" class="btn btn-success">Enregistrer</button>
                <a href="javascript:void(0)" data-dismiss="modal" aria-label="Close" class="btn btn-primary">Fermer</a>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="answerModal" data-bs-backdrop="static" tabindex="-1" style="overflow-y: auto !important;">
    <div class="modal-dialog  modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">Réponse</h5>
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
                    style='font-size:28px; color:red; border: none !important; padding: 0px;'></button>
            </div>
            <div class="modal-body">

                <div class="card accordion-item" style="border-radius: none !important; box-shadow: none !important;">
                    <h2 class="accordion-header" id="headingTwo">
                        <button type="button" class="accordion-button collapsed" data-toggle="collapse"
                            data-target="#conversationModal" aria-expanded="false" aria-controls="conversationModal"
                            style="padding-top: 35px; padding-bottom: 35px; border-radius: 0px !important; box-shadow: none !important; ">
                            <strong>Conversation</strong>
                        </button>
                    </h2>
                    <div id="conversationModal" class="accordion-collapse collapse"
                        data-bs-parent="#conversationAccordeon" style="box-shadow: none !important;">
                        <div class="accordion-body" style="box-shadow: none !important;">
                            <div id="awaittinMesageModal">
                                <p style="text-align: center; color: red; font-size: 20px;">
                                    Chargement des messages en cours... <br>
                                </p>
                                <br><br>
                                <center><img src="<?= URLROOT ?>/public/images/new-loader.gif" alt
                                        class="rounded-circle" style="margin: auto; width: 20%;" /></center>
                            </div>

                        </div>
                    </div>
                </div>

                <input type="text" style="width: 10%; border-radius: none; background: #E1E0DE; margin: 0px;"
                    value="De:" readonly>
                <input type="text" id="toName"
                    style="width: 88%; border-radius: none; background: #E1E0DE; margin: 0px;" value="">


                <br>
                <input type="text" style="width: 10%; border-radius: none; background: #E1E0DE; margin: 0px;" value="A:"
                    readonly>
                <input type="text" readonly id="toAdress" onclick="selectContacts()/*selectQuiEdit()*/"
                    style="width: 77.5%; background: #E1E0DE; border-radius: none; margin: 0px; border: 1px solid black;"
                    value="">
                <button onclick="selectContacts()"
                    style="width: 10%; margin: 0px; background-color: red; color: white;"> <i class='bx bx-trash'></i>
                    Ajouter </button>
                <br>
                <input type="text" style="width: 10%; border-radius: none; background: #E1E0DE; margin: 0px;"
                    value="CC:" readonly>
                <input type="text" readonly onclick="selectContactsCopie()/*selectQuiEdit()*/" id="ccAdress"
                    style="width: 77.5%; border-radius: none; margin: 0px; border: 1px solid black;" value="">
                <button onclick="effacer()" style="width: 10%; margin: 0px; background-color: red; color: white;"> <i
                        class='bx bx-trash'></i> effacer </button>
                <br>
                <input type="text" style="width: 10%; border-radius: none; background: #E1E0DE; margin: 0px;"
                    value="Objet: " readonly>
                <?php
                if (isset($NeverGiveUp)) {
                ?>
                    <input type="text" id="mailObjectPrefix"
                        style="width: 30%; background: #E1E0DE; border-radius: none;  margin: 0px;"
                        value="RE : N° de Ticket  : <?= $data['ticket']->numero ?><?= $data['ticket']->codeRHSR != NULL ? " - Immeuble : " . $data['ticket']->codeRHSR : '' ?> - "
                        readonly>

                    <input type="text" id="mailObjectPrefix"
                        style="width: 30%; background: #E1E0DE; border-radius: none;  margin: 0px;" value="RE : " readonly>
                <?php
                }
                ?>

                <input type="text" id="mailObject"
                    style="width: 88%; border-radius: none; margin: 0px; border: 1px solid black;" value="">
                <br><br>


                <div class="col-xs-2 col-md-12" style="text-align: center;">
                    <u><strong>Pièce jointe</strong></u>
                    <?php
                    if (isset($ticket->idOpportunity) && $ticket->idOpportunity != null) {
                    ?>
                        <hr>
                        <section id="tabs" class="project-tab col-lg-6 col-md-6 col-sm-8 col-xs-12" style="margin: auto;">
                            <div class="" style="padding: 0px;">
                                <div class="row">
                                    <div class="col-md-12">
                                        <nav>
                                            <div class="nav nav-tabs nav-fill" id="nav-tab" role="tablist">
                                                <a class="nav-item nav-link active" id="nav-non-traite-tab"
                                                    data-toggle="tab" href="#nav-non-traite" role="tab"
                                                    aria-controls="nav-non-traite" aria-selected="true">
                                                    <div>
                                                        Fichiers sur ce PC
                                                    </div>
                                                </a>
                                                <a class="nav-item nav-link" id="nav-demande-cloture-tab" data-toggle="tab"
                                                    href="#nav-demande-cloture" role="tab"
                                                    aria-controls="nav-demande-cloture" aria-selected="false">
                                                    <div>
                                                        Documents de l'OP
                                                    </div>
                                                </a>
                                            </div>
                                        </nav>
                                        <div class="tab-content" id="nav-tabContent" style="padding: 0px;">
                                            <div class="tab-pane fade show active" id="nav-non-traite" role="tabpanel"
                                                aria-labelledby="nav-non-traite-tab"
                                                style="background: white; padding: 10px;">
                                                <div class="table-responsive">
                                                    <div class="card shadow mb-4">
                                                        <div class="card-body">
                                                            <div class="table-responsive">
                                                                <button onclick="selectFileImageMail()"
                                                                    class="btn btn-primary"
                                                                    style="padding: 3.2px; background: #0A1F44 ;"
                                                                    type="button"><i class="bx bx-image-add"></i>
                                                                    Image</button>
                                                                <button onclick="selectFileVideoMail()"
                                                                    class="btn btn-primary"
                                                                    style="padding: 3.2px; background: #0A1F44 ;"
                                                                    type="button"><i class="bx bx-video-plus"></i>
                                                                    Vidéo</button>
                                                                <button onclick="selectFileDocMail()"
                                                                    class="btn btn-primary"
                                                                    style="padding: 3.2px; background: #0A1F44 ;"
                                                                    type="button"><i class="bx bx-book-add"></i>
                                                                    Document</button>

                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>


                                            </div>

                                            <div class="tab-pane fade" id="nav-demande-cloture" role="tabpanel"
                                                aria-labelledby="nav-demande-cloture-tab"
                                                style="background: white; padding: 10px;">
                                                <div class="table-responsive">
                                                    <div class="card shadow mb-4">
                                                        <div class="card-body">
                                                            <div class="table-responsive">
                                                                <button onclick="selectFileOp()" class="btn btn-primary"
                                                                    style="padding: 3.2px; background: #0A1F44 ;"
                                                                    type="button"><i class="bx bx-image-add"></i>
                                                                    Sélectionner </button>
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
                    </div>
                </div>

                <span>Message:</span>

                <textarea required placeholder="Ecrivez ici..." class="form-control" id="emailContaint"
                    name="mailContaint">
                <!-- <p><b>Nature du sinistre:</b> Dégâts des eaux</p>
                <p><b>Gestionnaire Appartement:</b> </p>
                <p><b>Donneur d'ordre:</b> </p>
                <p><b>N° du sinistre:</b> </p>
                <p><b>Compagnie d'assurance:</b> </p>
                <p><b>N° de police:</b> </p>
                <p><b>Date du sinistre:</b> </p>
                <p><b>Adresse:</b> </p>
                <p><b>Occupants(s):</b> </p>
                <p><b>Réf-/-WBCC:</b> </p> -->
                <br>
                Cordialement,
                <br>
                <?= SIGNATURE_RELATIONCLIENT_PROXINISTRE ?>
                </textarea>

            </div>
            <hr>
            <div class="modal-footer">
                <a href="javascript:void(0)" onclick="sendReplayMail()" class="btn btn-success">Envoyer</a>
                <a href="javascript:void(0)" data-dismiss="modal" aria-label="Close" class="btn btn-primary">Fermer</a>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="forwardEmailModal" data-bs-backdrop="static" tabindex="-1"
    style="overflow-y: auto !important;">
    <div class="modal-dialog  modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">Transfert d'email</h5>
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
                    style='font-size:28px; color:red; border: none !important; padding: 0px;'></button>
            </div>
            <div class="modal-body">

                <input type="text" style="width: 10%; border-radius: none; background: #E1E0DE; margin: 0px;" value="A:"
                    readonly>
                <input type="text" id="toAdressFwd" readonly onclick="selectQuiEdit()"
                    style="width: 87.9%; border-radius: none; margin: 0px; border: 1px solid black;" value="">
                <button onclick="effacerTo()"
                    style="display: none; width: 10%; margin: 0px; background-color: red; color: white;"> <i
                        class='bx bx-trash'></i> effacer </button>
                <br>

                <input type="text" style="width: 10%; border-radius: none; background: #E1E0DE; margin: 0px;"
                    value="CC:" readonly>
                <input type="text" readonly onclick="selectContactsCopie()" id="ccAdressFwd"
                    style="width: 87.9%; border-radius: none; margin: 0px; border: 1px solid black;" value="">
                <button onclick="effacer()"
                    style="display: none; width: 10%; margin: 0px; background-color: red; color: white;"> <i
                        class='bx bx-trash'></i> effacer </button>

                <br>
                <input type="text" style="width: 10%; border-radius: none; background: #E1E0DE; margin: 0px;"
                    value="Objet: " readonly>

                <input type="text" id="mailObjectFwd"
                    style="width: 87.9%; border-radius: none; margin: 0px; border: 1px solid black;" value="">
                <br><br>


                <div class="col-xs-2 col-md-12" style="text-align: center;">
                    <u><strong>Pièce jointe</strong></u>
                    <div style="display: block;">
                        <?php
                        if (isset($ticket->idOpportunity) && $ticket->idOpportunity != null) {
                        ?>
                            <hr>
                            <section id="tabsFwd" class="project-tab col-lg-6 col-md-6 col-sm-8 col-xs-12"
                                style="margin: auto;">
                                <div class="" style="padding: 0px;">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <nav>
                                                <div class="nav nav-tabs nav-fill" id="nav-tab" role="tablist">
                                                    <a class="nav-item nav-link active" id="nav-from-pc-tab"
                                                        data-toggle="tab" href="#nav-from-pc" role="tab"
                                                        aria-controls="nav-from-pc" aria-selected="true">
                                                        <div>
                                                            Fichiers sur ce PC
                                                        </div>
                                                    </a>
                                                    <a class="nav-item nav-link" id="nav-from-op-tab" data-toggle="tab"
                                                        href="#nav-from-op" role="tab" aria-controls="nav-from-op"
                                                        aria-selected="false">
                                                        <div>
                                                            Documents de l'OP
                                                        </div>
                                                    </a>
                                                </div>
                                            </nav>
                                            <div class="tab-content" id="nav-tabContent" style="padding: 0px;">
                                                <div class="tab-pane fade show active" id="nav-from-pc" role="tabpanel"
                                                    aria-labelledby="nav-from-pc-tab"
                                                    style="background: white; padding: 10px;">
                                                    <div class="table-responsive">
                                                        <div class="card shadow mb-4">
                                                            <div class="card-body">
                                                                <div class="table-responsive">
                                                                    <button onclick="selectFileImageMailFwd()"
                                                                        class="btn btn-primary"
                                                                        style="padding: 3.2px; background: #0A1F44 ;"
                                                                        type="button"><i class="bx bx-image-add"></i>
                                                                        Image</button>
                                                                    <button onclick="selectFileVideoMailFwd()"
                                                                        class="btn btn-primary"
                                                                        style="padding: 3.2px; background: #0A1F44 ;"
                                                                        type="button"><i class="bx bx-video-plus"></i>
                                                                        Vidéo</button>
                                                                    <button onclick="selectFileDocMailFwd()"
                                                                        class="btn btn-primary"
                                                                        style="padding: 3.2px; background: #0A1F44 ;"
                                                                        type="button"><i class="bx bx-book-add"></i>
                                                                        Document</button>

                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>


                                                </div>

                                                <div class="tab-pane fade" id="nav-from-op" role="tabpanel"
                                                    aria-labelledby="nav-from-op-tab"
                                                    style="background: white; padding: 10px;">
                                                    <div class="table-responsive">
                                                        <div class="card shadow mb-4">
                                                            <div class="card-body">
                                                                <div class="table-responsive">
                                                                    <button onclick="selectFileOpFwd()"
                                                                        class="btn btn-primary"
                                                                        style="padding: 3.2px; background: #0A1F44 ;"
                                                                        type="button"><i class="bx bx-image-add"></i>
                                                                        Sélectionner </button>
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
                                <button onclick="selectFileImageMailFwd()" class="btn btn-primary"
                                    style="padding: 3.2px; background: #0A1F44 ;" type="button"><i
                                        class="bx bx-image-add"></i>
                                    Image</button>
                                <button onclick="selectFileVideoMailFwd()" class="btn btn-primary"
                                    style="padding: 3.2px; background: #0A1F44 ;" type="button"><i
                                        class="bx bx-video-plus"></i>
                                    Vidéo</button>
                                <button onclick="selectFileDocMailFwd()" class="btn btn-primary"
                                    style="padding: 3.2px; background: #0A1F44 ;" type="button"><i
                                        class="bx bx-book-add"></i>
                                    Document</button>
                            </div>
                        <?php
                        }
                        ?>
                    </div>


                    <hr>
                    <div style="width: 100%; text-align: left;">
                        <ol id="attachmentsMailFwd">

                        </ol>
                    </div>
                </div>

                <span>Message:</span>

                <textarea required placeholder="Ecrivez ici..." class="form-control" id="fwdEmailBody"
                    name="fwdEmailBody"></textarea>

            </div>
            <hr>
            <div class="modal-footer">
                <a href="javascript:void(0)" onclick="forwardEmail()" class="btn btn-success">Envoyer</a>
                <a href="javascript:void(0)" data-dismiss="modal" aria-label="Close" class="btn btn-primary">Fermer</a>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="closeTicketEmail" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST"
            action="<?= linkTo('Ticket2', 'closeTicketEmail',  $data['ticket']->idTicket) ?>" novalidate>
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">Fermeture du ticket</h5>
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
                    style='font-size:28px; color:red; border: none !important; padding: 0px;'></button>
            </div>
            <div class="modal-body">
                <center><span style="color: red; font-weight: bold;">
                        Vous êtes sur le point de fermer ce ticket !
                    </span>
                </center>
                <hr>
                <span>Commentaire:</span>
                <textarea required placeholder="Ecrivez ici..." class="form-control"
                    id="putFinishAction_<?= $data['ticket']->idTicket ?>" name="commentaire"></textarea>

            </div>
            <hr>
            <div class="modal-footer">
                <button type="submit" name="closeTicketEmail" class="btn btn-success">Valider</button>
                <a href="javascript:void(0)" data-dismiss="modal" aria-label="Close" class="btn btn-primary">Fermer</a>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="askCloseTicketEmail" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST"
            action="<?= linkTo('Ticket2', 'askCloseTicketEmail',  $data['ticket']->idTicket) ?>" novalidate>
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">Demande de clôture du ticket</h5>
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
                    style='font-size:28px; color:red; border: none !important; padding: 0px;'></button>
            </div>
            <div class="modal-body">
                <center><span style="color: red; font-weight: bold;">
                        <input type="checkbox" name="isNoreply" style="width: 15px; height: 15px;"> <span
                            style="width: 20px; font-weight: bold;">&nbsp;&nbsp;Est-ce un e-mail noreply ?</span>
                    </span>
                </center>
                <hr>

                <span>Commentaire:</span>
                <textarea required placeholder="Facultatif..." class="form-control"
                    id="putAskFinishAction_<?= $data['ticket']->idTicket ?>" name="commentaire"></textarea>

            </div>
            <hr>
            <div class="modal-footer">
                <button type="submit" name="askCloseTicketEmail" class="btn btn-success">Valider</button>
                <a href="javascript:void(0)" data-dismiss="modal" aria-label="Close" class="btn btn-primary">Fermer</a>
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
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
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
                <button data-dismiss="modal" aria-label="Close" class="btn btn-primary">Fermer</button>
            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="sapmmContact" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">Spammer le contact</h5>
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
                    style='font-size:28px; color:red; border: none !important; padding: 0px;'></button>
            </div>
            <div class="modal-body">
                <div style="text-align: center;">
                    <div style="text-align: left;">
                        <div class="row">
                            <div class="col-md-2">
                                <label for="">Nom:</label>
                            </div>
                            <div class="col-md-10">
                                <input type="text" id="senderName" class="form-control" readonly>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-2">
                                <label for="">E-mail:</label>
                            </div>
                            <div class="col-md-10">
                                <input type="text" id="senderEmailAdress" class="form-control" readonly>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <img src="<?= URLROOT ?>/public/images/alert.png" alt class="rounded-circle"
                        style="width: 100px;" />
                    <br><br>
                    <p style="color: red; font-weight: bold;">
                        Si vous le spammez, les e-mails en provenance de ce contact ne vont plus générer des tickets à
                        l'avenir.
                    </p>
                </div>
            </div>
            <hr>
            <div class="modal-footer">
                <a href="javascript:void(0)" onclick="spammContact()" class="btn btn-success">Valider</a>
                <a href="javascript:void(0)" data-dismiss="modal" aria-label="Close" class="btn btn-primary">Fermer</a>
            </div>
        </div>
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

<div class="modal fade" id="modalChooseContactAffect" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">Choisir</h5>
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
                    style='font-size:28px; color:red; border: none !important; padding: 0px;'></button>
            </div>
            <div class="modal-body">
                <table id="" class="table-class styled-table table-tr-clickable table table-bordered">
                    <strong>Intitulé:</strong> <?= $data['ticket']->intitule ?>
                    <hr>
                    <thead>
                        <tr>
                            <th>N°</th>
                            <th>Nom et prénom</th>
                            <th>Statut</th>
                            <th>Contact</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $compt = 0;
                        foreach ($listeEmploye as $line) {
                            $existe = false;
                            if ($data['ticket']->idContactAffectF != null && $data['ticket']->idContactAffectF == $line->idContact) {
                                $existe = true;
                            }
                        ?>
                            <tr style="<?= $existe ? 'background: #ffab005c' : 'none' ?>"
                                id="trCheckBoxContact_<?= $line->idContact ?>"
                                onclick="contactAffectNewEvent(this,'<?= $line->idContact ?>')">
                                <td><?= $compt ?>
                                    <input hidden type="checkbox" name="<?= $line->idContact ?>"
                                        id="CheckBoxContact_<?= $line->idContact ?>" <?php
                                                                                        if ($existe) {
                                                                                        ?> value="on" checked="true"
                                        <?php
                                                                                        }
                                        ?>>
                                </td>
                                <td><?= $line->prenomContact . ' ' . $line->nomContact ?></td>
                                <td><?= $line->statutContact ?></td>
                                <td><?= $line->emailContact ?></td>
                            </tr>
                            <script>
                                <?php
                                if ($existe) {
                                ?>
                                    elementContactTr = document.getElementById('trCheckBoxContact_<?= $line->idContact ?>');
                                    elementContactCheckBox = document.getElementById('CheckBoxContact_<?= $line->idContact  ?>');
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
                <button type="button" onclick="saveContactAffect()" class="btn btn-success">Enregistrer</button>
                <a href="javascript:void(0)" data-dismiss="modal" aria-label="Close" class="btn btn-primary">Fermer</a>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalChooseOpprotunity" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">Choisir une opprorunité</h5>
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
                    style='font-size:28px; color:red; border: none !important; padding: 0px;'></button>
            </div>
            <div class="modal-body">
                <table id="" class="table-class styled-table table-tr-clickable table table-bordered">
                    <strong>Intitulé:</strong> <?= $data['ticket']->intitule ?>
                    <hr>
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
                            if (isset($data['ticket']->idOpportunity) && $data['ticket']->idOpportunity != null && isset($data['ticket']->idOpportunity) && $data['ticket']->idOpportunity == $line->idOpportunity) {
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
                                onclick="opportunityNewEvent(this,'<?= $line->idOpportunity ?>')">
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
                <button type="button" onclick="saveOpportunity()" class="btn btn-success">Enregistrer</button>
                <a href="javascript:void(0)" data-dismiss="modal" aria-label="Close" class="btn btn-primary">Fermer</a>
            </div>
        </div>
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
                <a href="javascript:void(0)" data-dismiss="modal" aria-label="Close" class="btn btn-primary">Ok</a>
            </div>
        </form>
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
                <a href="javascript:void(0)" onclick="contactAded();" data-dismiss="modal" aria-label="Close"
                    class="btn btn-primary">Ok</a>
            </div>
        </form>
    </div>
</div>


<div class="modal fade" id="selectQuiEditCopie" data-bs-backdrop="static" tabindex="-1"
    style="overflow-y: auto !important;">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST" action="">
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">Contacts en copie</h5>
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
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
                <a href="javascript:void(0)" data-dismiss="modal" aria-label="Close" class="btn btn-danger">Fermer</a>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="selectQuiEdit" data-bs-backdrop="static" tabindex="-1" style="overflow-y: auto !important;">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST" action="">
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">Principaux destinataires</h5>
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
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
                <a href="javascript:void(0)" data-dismiss="modal" aria-label="Close" class="btn btn-danger">Fermer</a>
            </div>
        </form>
    </div>
</div>


<!-- <div class="modal fade" id="selectQuiEdit" data-bs-backdrop="static" tabindex="-1" style="overflow-y: auto !important;">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST" action="">
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">Principaux destinaitaires</h5>
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
                    style='font-size:28px; color:red; border: none !important; padding: 0px;'></button>
            </div>
            <div class="modal-body"  id="accordeonSelectQuiEdit">



        </form>
    </div>
</div>
</div> -->


<div class="modal" id="modalChooseDocOpprotunity" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">Choisir les fichiers</h5>
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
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
                                        onclick="$('#modalChooseDocOpprotunity').css('overflow-y', 'hidden'); $('#showDocOp_<?= $doc->idDocument ?>').modal('show')">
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




<div class="modal" id="modalChooseDocOpprotunityFwd" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitleFwd">Choisir les fichiers</h5>
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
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
                        foreach ($documents as $doc) {
                            $compt++;
                        ?>
                            <tr style="<?= $existe ? 'background: #ffab005c' : 'none' ?>"
                                id="trCheckBoxDocOpprotunityFwd_<?= $doc->idDocument ?>">
                                <td>
                                    <input type="checkbox" name="<?= $doc->idDocument  ?>"
                                        id="CheckBoxDocOpprotunityFwd_<?= $doc->idDocument  ?>"
                                        style="width: 25px; height: 25px;"
                                        onclick="docOppClickFwd(<?= $doc->idDocument ?>,'<?= URLROOT . '/public/documents/opportunite/' . $doc->urlDocument ?>', '<?= $doc->nomDocument ?>')">
                                </td>
                                <td><?= $compt ?>
                                </td>
                                <td style="width: 30% !important;"><?= $doc->nomDocument ?></td>
                                <td style="width: 20% !important;"><?= $doc->createDate ?></td>
                                <td>
                                    <a href="javascript:void(0)" class="btn btn-primary"
                                        onclick="$('#modalChooseDocOpprotunityFwd').css('overflow-y', 'hidden'); $('#showDocOpFwd_<?= $doc->idDocument ?>').modal('show')">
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
                <button type="button" onclick="opportunityDocChoosedFwd()" class="btn btn-success">Valider</button>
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
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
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
                <button data-dismiss="modal" aria-label="Close" class="btn btn-primary">Fermer</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="chooseCategories" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header" id="modalHeader">
                <h5 class="modal-title" id="exampleModalLabel2">Catégories</h5>
                <button type="button" class="fas fa-window-close" data-dismiss="modal" aria-label="Close"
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
                    <iframe style="width: 100%; margin: auto; height: 400px;"
                        src="<?= URLROOT . "/public/documents/opportunite/" . $doc->urlDocument ?>"
                        frameborder="0"></iframe>
                </div>
                <hr>
                <div class="modal-footer">
                    <a href="javascript:void(0)"
                        onclick="$('body').addClass('modal-open'); $('#modalChooseDocOpprotunity').css('overflow-y', 'auto');"
                        data-dismiss="modal" aria-label="Close" class="btn btn-primary">Ok</a>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="showDocOpFwd_<?= $doc->idDocument ?>" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-dialog-top">
            <form class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Aperçu du document</h5>
                </div>
                <div class="modal-body">
                    <iframe style="width: 100%; margin: auto; height: 400px;"
                        src="<?= URLROOT . "/public/documents/opportunite/" . $doc->urlDocument ?>"
                        frameborder="0"></iframe>
                </div>
                <hr>
                <div class="modal-footer">
                    <a href="javascript:void(0)"
                        onclick="$('body').addClass('modal-open'); $('#modalChooseDocOpprotunityFwd').css('overflow-y', 'auto');"
                        data-dismiss="modal" aria-label="Close" class="btn btn-primary">Ok</a>
                </div>
            </form>
        </div>
    </div>
<?php
}
?>




<div id="hiddenId" style="display: none;">

</div>


<!-- <script src="<?= URLROOT ?>/assets/ticket/vendor/js/bootstrap.js"></script> -->
<script src="<?= URLROOT ?>/assets/ticket/vendor/libs/jquery/jquery.js"></script>
<script src="<?= URLROOT ?>/assets/ticket/js/loader.js"></script>
<script src="<?= URLROOT ?>/assets/ticket/vendor/libs/tinymce/tiny.js" referrerpolicy="origin"></script>


<script>
    var contactDefaulAddedReplay = [];
    var companyDefaulAddedReplay = [];
    var contactDefaulAdded = [],
        companyDefaulAdded = [],
        companyCopieDefaulAdded = [],
        NewidCondact = '<?= $data['ticket']->idContactAffectF != null ? $data['ticket']->idContactAffectF : '' ?> ',
        NewidOpportunity = '<?= '' ?> ',
        // NewidOpportunity = '<?=  /*isset($data['ticket']->idOpportunity) && $data['ticket']->idOpportunity != null ? isset($data['ticket']->idOpportunity) && $data['ticket']->idOpportunity :*/ '' ?> ',
        excuter = false;
    let names = [];
    var contactCopieDefaulAdded = [];
    var fwdMessage_id = '';
    var conversationHTML = '';
    var this_id = 0,
        this_message_id = '',
        thisObjet = '';
    var typeDestinataire = '',
        existSiretSociete = false,
        existEmail = false;


    function contactAded() {
        if (typeDestinataire == 1) {
            $('#selectQuiEdit').modal('show');
        } else {
            $('#selectQuiEditCopie').modal('show');
        }
    }

    function onChangeSiret() {
        let siret = document.getElementById("siretSociete").value;
        $.ajax({
            method: 'GET',
            url: '<?= URLROOT . "/public/json/crm/Cron_Email.php?action=findBySiret&numero=" ?>' + siret,
            success: function(data) {
                existSiretSociete = JSON.parse(data);
                let obj = JSON.parse(data);
                if (obj != false) {
                    alert("Ce numéro de siret est enregistré pour la société '" + obj.name + '\'');
                }
            },
            error: function(jqXHR, error, errorThrown) {
                console.log(jqXHR.responseText);
            }
        });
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


    /*********** Auto complète *********** */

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
                    var name = [obj['predictions'][k]['description'], obj['predictions'][k]['place_id']];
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
                document.getElementById('codePostalSociete').value = obj2.result.address_components[6][
                    'long_name'
                ];
                document.getElementById('villeSociete').value = obj2.result.address_components[2]['long_name'];
                document.getElementById('departementSociete').value = obj2.result.address_components[3][
                    'long_name'
                ];
                document.getElementById('regionSociete').value = obj2.result.address_components[4]['long_name'];
                document.getElementById('paysSociete').value = obj2.result.address_components[5]['long_name'];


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
                    var name = [obj['predictions'][k]['description'], obj['predictions'][k]['place_id']];
                    names.push(name);
                }
                refreshAutocomplate3(val);
            }
        });
    }


    /***********Fin Auto complète************/

    /******************* */
    function forwardEmail() {
        var form_data = new FormData();
        var i = 0;
        attachmentListMailFwd.forEach(file_data => {
            i++;
            form_data.append("file_" + i, file_data);
        });

        var attachmenDefaultFwd = '';
        attachmentListMailFwdDefault.forEach(element => {
            attachmenDefaultFwd += attachmenDefaultFwd == '' ? element : ',' + element;
        });

        var emailContaint = tinyMCE.editors['fwdEmailBody'].getContent();
        var toAdress = document.getElementById('toAdressFwd').value;
        var ccAdress = document.getElementById('ccAdressFwd').value;
        var mailObject = document.getElementById('mailObjectFwd').value;

        form_data.append("nbAttachment", i);
        form_data.append("toAdress", toAdress);
        form_data.append("ccAdress", ccAdress);
        form_data.append("mailObject", mailObject);
        form_data.append("emailContaint", emailContaint);
        form_data.append("attachmenDefaultFwd", attachmenDefaultFwd);

        form_data.append("isForward", true);
        form_data.append("fwdMessage_id", fwdMessage_id);

        $.ajax({
            url: '<?= URLROOT . "/public/json/crm/Cron_Email.php?action=sendNewMail&contactId=" . $_SESSION["nomUser"]->idContactF ?>',
            dataType: 'script',
            cache: false,
            contentType: false,
            processData: false,
            data: form_data,
            method: 'POST',
            beforeSend: function() {
                $('#forwardEmailModal').modal('hide');
                $('#loaderModal').modal('show');
            },
            success: function(response) {
                const obj = JSON.parse(response);
                console.log(obj);
            },
            complete: function() {
                setTimeout(() => {
                    $('#loaderModal').modal('hide');
                    $("#sucessMessageP").html("Email transféré avec succès !");
                    $('#sucessMessageModal').modal("show");
                }, "1000");
            },
        })
    }

    function validateCategories() {
        let categorieVal = '';
        for (let i = 1; i <= 20; i++) {
            categorieVal += document.getElementById('categorie' + i).checked == true ? document.getElementById('categorie' +
                i).value + ';' : '';
        }
        document.getElementById('categorieSociete').value = categorieVal;
        $('#chooseCategories').modal('hide');
    }

    function contactsCopieSelectedModal() {
        contactCopieSelected();
        $('#selectQuiEditCopie').modal('hide');
    }

    function destinatairesSelectedModal() {
        destinatairesSelected();
        $('#selectQuiEdit').modal('hide');
    }

    function companyCopieNewEvent(element, idCompany, email) {
        document.getElementById('Edit_checkBoxPrestataireCopie_' + idCompany).value = (document.getElementById(
            'Edit_checkBoxPrestataireCopie_' + idCompany).checked == false) ? 'on' : 'off';
        document.getElementById('Edit_checkBoxPrestataireCopie_' + idCompany).checked = (document.getElementById(
            'Edit_checkBoxPrestataireCopie_' + idCompany).value == 'on') ? true : false;
        element.style.background = (document.getElementById('Edit_checkBoxPrestataireCopie_' + idCompany).checked ==
            false) ? 'none' : '#ffab005c';
        if (document.getElementById('Edit_checkBoxPrestataireCopie_' + idCompany).checked == true) {
            prestataireCopieSelectedEdit(email);
        } else {
            prestataireCopieUnselectedEdit(email);
        }
    }

    function prestataireCopieSelectedEdit(emailCompany) {
        companyCopieDefaulAdded.push(emailCompany);
    }

    function prestataireCopieUnselectedEdit(emailCompany) {
        companyCopieDefaulAdded = removeItem(companyCopieDefaulAdded, emailCompany);
    }

    function getListeContactsLoad(modal) {
        $.ajax({
            url: '<?= URLROOT . '/public/json/crm/Cron_Email.php?action=getListeContacts2' ?>',
            method: 'POST',
            data: {
                contactDefaulAdded: contactDefaulAdded,
                companyDefaulAdded: companyDefaulAdded,
                modal: modal,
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


    function destinatairesSelectedTableau() {
        document.getElementById('placeContact1').innerHTML =
            '<p style="text-align: center; color: red; font-size: 20px;">Chargement... <br></p><br><br><center><img src="<?= URLROOT ?>/public/images/new-loader.gif" alt class="rounded-circle" style="margin: auto; width: 10%;" /></center>';
        getListeContactsLoad(1);
        destinatairesSelected();
        $('#mailModal').modal('show');
    }


    function contactCopieNewEvent(element, idContact, emailCopie, modal) {
        document.getElementById('Edit_checkBoxContact_' + idContact + '_' + modal).value = (document.getElementById(
            'Edit_checkBoxContact_' + idContact + '_' + modal).checked == false) ? 'on' : 'off';
        document.getElementById('Edit_checkBoxContact_' + idContact + '_' + modal).checked = (document.getElementById(
            'Edit_checkBoxContact_' + idContact + '_' + modal).value == 'on') ? true : false;
        document.getElementById('trEdit_checkBoxContact_' + idContact + '_' + modal).style.background = (document
            .getElementById('Edit_checkBoxContact_' + idContact + '_' + modal).checked == false) ? 'none' : '#ffab005c';
        if (document.getElementById('Edit_checkBoxContact_' + idContact + '_' + modal).checked == true) {
            contactCopieSelecte(emailCopie);
        } else {
            contactCopieUnselected(emailCopie);
        }
    }


    function contactCopieSelecte(emailContact) {
        contactCopieDefaulAdded.push(emailContact);
    }

    function contactCopieUnselected(emailContact) {
        contactCopieDefaulAdded = removeItem(contactCopieDefaulAdded, emailContact);
    }

    function selectContactsCopie() {
        $('#selectQuiEditCopie').modal('show');
    }

    function selectContacts() {
        $('#selectQuiEdit').modal('show');
    }

    function getListeContactsCopieLoad(contactCopieDefaulAdded) {
        $.ajax({
            url: '<?= URLROOT . '/public/json/crm/Cron_Email.php?action=getListeContacts3' ?>',
            method: 'POST',
            data: {
                contactCopieDefaulAdded: contactCopieDefaulAdded,
                companyCopieDefaulAdded: companyCopieDefaulAdded,
                modal: 3,
            },
            success: function(reponseList) {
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
            }
        });
    }

    function strstr(haystack, needle) {
        const index = haystack.indexOf(needle);
        return index !== -1 ? true : false;
    }

    function chooseCategories() {
        var champs = document.getElementById('categorieSociete').value;
        console.log(champs);
        for (let i = 1; i <= 20; i++) {
            if (strstr(champs, document.getElementById('categorie' + i).value)) {
                document.getElementById('categorie' + i).checked = true;
            }
        }
        $('#chooseCategories').modal('show');
    }


    /************* Last added ******** */
    function tranfertEmail(id, emailId, from, date, to, cc, objet) {
        contactDefaulAdded = [];
        companyDefaulAdded = [];
        contactCopieDefaulAdded = [];
        companyCopieDefaulAdded = [];
        attachmentListMail = [];
        attachmentListMailFwd = [];
        attachmentListMailFwdDefault = [];
        getListeContactsLoad(1);
        getListeContactsCopieLoad(contactCopieDefaulAdded);
        fwdMessage_id = emailId;

        $('#toAdressFwd').val('');
        $('#ccAdressFwd').val('');


        isTansfert = true;
        const iframe = document.getElementById("iframConversation");
        const iframeDoc = iframe.contentWindow.document;

        const attachments = iframe.contentWindow.attachmentsFWD[id];

        var attachmentsMailFwd = document.getElementById('attachmentsMailFwd');
        attachmentsMailFwd.innerHTML = Array.isArray(attachments) && attachments.length > 0 ? '' :
            '<div style="color: red; text-align: center; font-size: 15px; font-weight: bold;"></div>';
        attachments.forEach(attachment => {
            var li = document.createElement('li');
            attachmentListMailFwdDefault.push(attachment.indice);
            const indice = attachmentListMailFwdDefault.indexOf(attachment.indice);
            li.innerHTML =
                '<a style="color: #0A1F44  !important;" href="<?= URLROOT ?>/public/json/crm/Cron_Email.php?action=downloadAttachment&id=' +
                attachment.indice + '&message_id=' + attachment.message_id + '&dossier=' + attachment.dossier +
                '" target="_blank">' + attachment.attachmentName +
                '</a> <spam>&nbsp;&nbsp;&nbsp; <a href="javascript:void(0)" onclick="supprimerPJEmail(this,' +
                indice +
                ')" title="Supprimer ce fichier" style="color: red; background: red; color: white; padding: 0px 2px 2px; margin-bottom: 5px;"><i class="fas fa-window-close"></i></a></spam>';
            attachmentsMailFwd.appendChild(li);
        });

        const bodyElement = iframeDoc.getElementById("message-body-" + id);
        if (!bodyElement) {
            console.error("Element message-body-" + id + " introuvable dans l’iframe.");
            return;
        }
        const body = bodyElement.innerHTML;
        var addToBody = `
                        <br/><br/>
                        <hr>
                        <div style="font-size: 13px;">
                            <strong>De :</strong> ${from} <br/>
                            <strong>Envoyé :</strong> ${date} <br/>
                            <strong>À :</strong> ${to} <br/>
                            <strong>Cc :</strong> ${cc} <br/>
                            <strong>Objet :</strong> ${objet} <br/><br/>
                        </div>`;

        tinymce.remove('#fwdEmailBody');
        document.getElementById('fwdEmailBody').value = `<hr><?= SIGNATURE_GESTION_EMAIL ?>` + addToBody + body;
        tinymce.init({
            selector: '#fwdEmailBody',
            language: 'fr_FR',
            menubar: '',
            height: "500",
            branding: false,
            browser_spellcheck: true,
            contextmenu: false,
            relative_urls: false,
            remove_script_host: false,
            plugins: 'lists advlist link',
            toolbar: 'undo redo || link || bold italic underline strikethrough || fontselect || forecolor backcolor || alignleft aligncenter alignright alignjustify || bullist numlist || outdent indent '

        });

        $('#mailObjectFwd').val('TR: ' + objet);
        $('#forwardEmailModal').modal('show');
    }

    function tranfertConversation() {
        contactDefaulAdded = [];
        companyDefaulAdded = [];
        contactCopieDefaulAdded = [];
        companyCopieDefaulAdded = [];
        attachmentListMail = [];
        attachmentListMailFwd = [];
        attachmentListMailFwdDefault = [];
        getListeContactsLoad(1);
        getListeContactsCopieLoad(contactCopieDefaulAdded);
        fwdMessage_id = this_message_id;

        $('#toAdressFwd').val('');
        $('#ccAdressFwd').val('');
        var attachmentsMailFwd = document.getElementById('attachmentsMailFwd');

        isTansfert = true;
        const iframe = document.getElementById("iframConversation");
        const iframeDoc = iframe.contentWindow.document;

        const attachments = iframe.contentWindow.attachmentsFWD[this_id];

        attachmentsMailFwd.innerHTML = Array.isArray(attachments) && attachments.length > 0 ? '' :
            '<div style="color: red; text-align: center; font-size: 15px; font-weight: bold;"></div>';
        attachments.forEach(attachment => {
            var li = document.createElement('li');
            attachmentListMailFwdDefault.push(attachment.indice);
            const indice = attachmentListMailFwdDefault.indexOf(attachment.indice);
            li.innerHTML =
                '<a style="color: #0A1F44  !important;" href="<?= URLROOT ?>/public/json/crm/Cron_Email.php?action=downloadAttachment&id=' +
                attachment.indice + '&message_id=' + attachment.message_id + '&dossier=' + attachment.dossier +
                '" target="_blank">' + attachment.attachmentName +
                '</a> <spam>&nbsp;&nbsp;&nbsp; <a href="javascript:void(0)" onclick="supprimerPJEmail(this,' +
                indice +
                ')" title="Supprimer ce fichier" style="color: red; background: red; color: white; padding: 0px 2px 2px; margin-bottom: 5px;"><i class="fas fa-window-close"></i></a></spam>';
            attachmentsMailFwd.appendChild(li);
        });

        const bodyElement = iframeDoc.getElementById("message-body-" + this_id);
        if (!bodyElement) {
            console.error("Element message-body-" + this_id + " introuvable dans l’iframe.");
            return;
        }

        tinymce.remove('#fwdEmailBody');
        document.getElementById('fwdEmailBody').value = `<?= SIGNATURE_GESTION_EMAIL ?><hr>` + conversationHTML;
        tinymce.init({
            selector: '#fwdEmailBody',
            language: 'fr_FR',
            menubar: '',
            height: "500",
            branding: false,
            browser_spellcheck: true,
            contextmenu: false,
            relative_urls: false,
            remove_script_host: false,
            plugins: 'lists advlist link',
            toolbar: 'undo redo || link || bold italic underline strikethrough || fontselect || forecolor backcolor || alignleft aligncenter alignright alignjustify || bullist numlist || outdent indent '

        });

        $('#mailObjectFwd').val('TR: ' + thisObjet);
        $('#forwardEmailModal').modal('show');
    }




    /************* Last added ******** */

    function modalChooseOpprotunity() {
        $('#modalChooseOpprotunity').modal('show');
    }

    function modalChooseContactAffect() {
        $('#modalChooseContactAffect').modal('show');
    }

    function supprimerPJOp(element, indice, idDoc) {
        attachmentListMail.splice(indice);
        var parentDiv = element.parentNode;
        //parentDiv.parentNode.remove();
        parentDiv.remove();
        document.getElementById('trCheckBoxDocOpprotunity_' + idDoc).style.background = 'none';
        document.getElementById('CheckBoxDocOpprotunity_' + idDoc).checked = false;
    }

    function supprimerPJOpFwd(element, indice, idDoc) {
        attachmentListMailFwd.splice(indice);
        var parentDiv = element.parentNode;
        parentDiv.remove();
        document.getElementById('trCheckBoxDocOpprotunityFwd_' + idDoc).style.background = 'none';
        document.getElementById('CheckBoxDocOpprotunityFwd_' + idDoc).checked = false;
    }

    function supprimerPJEmail(element, indice) {
        attachmentListMailFwdDefault = attachmentListMailFwdDefault.filter(item => item !== indice);
        var parentDiv = element.parentNode;
        parentDiv.parentNode.remove();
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
                        li.innerHTML = '<a style="color: #0A1F44  !important;" href="' + urlDocument +
                            '" target="_blank" >' + file['name'] +
                            '<spam>&nbsp;&nbsp;&nbsp; <a href="javascript:void(0)" id="idPjOp' + idDoc +
                            '" onclick="supprimerPJOp(this,' + indice + ',' + idDoc +
                            ')" title="Supprimer ce fichier" style="color: red; background: red; color: white; padding: 0px 2px 2px; margin-bottom: 15px;"><i class="fas fa-window-close"></i></a></spam>';
                        var attachmentsMail = document.getElementById('attachmentsMail');
                        attachmentsMail.appendChild(li);

                    });
            }
        }
    }

    function docOppClickFwd(idDoc, urlDocument, nomDocument) {
        if (document.getElementById('CheckBoxDocOpprotunityFwd_' + idDoc).checked == false) {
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
                        attachmentListMailFwd.push(file);
                        const indice = attachmentListMailFwd.indexOf(file);
                        var element = document.getElementById("idPjOp" + idDoc);
                        supprimerPJOpFwd(element, indice, idDoc);
                    });
            }
        } else {
            document.getElementById('trCheckBoxDocOpprotunityFwd_' + idDoc).style.background = '#ffab005c';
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
                        attachmentListMailFwd.push(file);
                        const indice = attachmentListMailFwd.indexOf(file);
                        li.innerHTML = '<a style="color: #0A1F44  !important;" href="' + urlDocument +
                            '" target="_blank" >' + file['name'] +
                            '<spam>&nbsp;&nbsp;&nbsp; <a href="javascript:void(0)" id="idPjOp' + idDoc +
                            '" onclick="supprimerPJOpFwd(this,' + indice + ',' + idDoc +
                            ')" title="Supprimer ce fichier" style="color: red; background: red; color: white; padding: 0px 2px 2px; margin-bottom: 15px;"><i class="fas fa-window-close"></i></a></spam>';
                        var attachmentsMailFwd = document.getElementById('attachmentsMailFwd');
                        attachmentsMailFwd.appendChild(li);
                    });
            }
        }
    }



    /**************************************** */

    function validateEmail(email) {
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email);
    }

    function selectFileOp() {
        $('#modalChooseDocOpprotunity').modal('show');
    }

    function selectFileOpFwd() {
        $('#modalChooseDocOpprotunityFwd').modal('show');
    }

    function opportunityDocChoosed() {
        $('#modalChooseDocOpprotunity').modal('hide');
    }

    function opportunityDocChoosedFwd() {
        $('#modalChooseDocOpprotunityFwd').modal('hide');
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
                    idAuteur: '<?= $_SESSION["nomUser"]->idContact ?>'
                },
                beforeSend: function() {
                    $('#modalNewContact').modal('hide');
                    $('#loaderModal').modal('show');
                },
                success: function(response) {
                    const reponseObj = JSON.parse(response);

                    if (typeDestinataire == 1) {
                        contactDefaulAdded.push(reponseObj[1]['emailContact']);
                    } else {
                        contactCopieDefaulAdded.push(reponseObj[1]['emailContact']);
                    }
                },
                complete: function() {
                    setTimeout(() => {
                        if (typeDestinataire == 1) {
                            document.getElementById('placeContact1').innerHTML =
                                '<p style="text-align: center; color: red; font-size: 20px;">Chargement... <br></p><br><br><center><img src="<?= URLROOT ?>/public/images/new-loader.gif" alt class="rounded-circle" style="margin: auto; width: 10%;" /></center>';
                            getListeContactsLoad(1);
                            destinatairesSelected();
                            $('#sucessMessageP2').html(
                                "Contact créé et ajouté à la liste des destinataires du mail avec succès !"
                            );
                        } else {
                            document.getElementById('placeContact2').innerHTML =
                                '<p style="text-align: center; color: red; font-size: 20px;">Chargement... <br></p><br><br><center><img src="<?= URLROOT ?>/public/images/new-loader.gif" alt class="rounded-circle" style="margin: auto; width: 10%;" /></center>';
                            getListeContactsCopieLoad(contactCopieDefaulAdded);
                            contactCopieSelected();
                            $('#sucessMessageP2').html(
                                "Contact créé et ajouté à la liste des contacts en copie du mail avec succès !"
                            );
                        }

                        $('#loaderModal').modal('hide');
                        $('#sucessMessageModal2').modal('show');
                    }, "1000");
                },
            });
        }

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
                    idAuteur: '<?= $_SESSION["nomUser"]->idUtilisateur ?>'
                },
                beforeSend: function() {
                    $('#modalNewCompany').modal('hide');
                    $('#loaderModal').modal('show');
                },
                success: function(response) {
                    //console.log(response);
                    const reponseObj = JSON.parse(response);
                    if (typeDestinataire == 1) {
                        companyDefaulAdded.push(reponseObj['email']);
                    } else {
                        companyCopieDefaulAdded.push(reponseObj['email']);
                    }
                },
                complete: function() {
                    setTimeout(() => {
                        $('#loaderModal').modal('hide');

                        if (typeDestinataire == 1) {
                            document.getElementById('placeContact1').innerHTML =
                                '<p style="text-align: center; color: red; font-size: 20px;">Chargement... <br></p><br><br><center><img src="<?= URLROOT ?>/public/images/new-loader.gif" alt class="rounded-circle" style="margin: auto; width: 10%;" /></center>';
                            getListeContactsLoad(1);
                            destinatairesSelected();
                            $('#sucessMessageP2').html(
                                "Société créé et ajouté à la liste des destinataires du email avec succès !"
                            );
                        } else {
                            document.getElementById('placeContact2').innerHTML =
                                '<p style="text-align: center; color: red; font-size: 20px;">Chargement... <br></p><br><br><center><img src="<?= URLROOT ?>/public/images/new-loader.gif" alt class="rounded-circle" style="margin: auto; width: 10%;" /></center>';
                            getListeContactsCopieLoad(contactCopieDefaulAdded);
                            contactCopieSelected();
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
                    var name = [obj['predictions'][k]['description'], obj['predictions'][k]['place_id']];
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

    function modalNewContact(typeDesti) {
        typeDestinataire = typeDesti;
        if (typeDestinataire == 1) {
            $('#selectQuiEdit').modal('hide');
        } else {
            $('#selectQuiEditCopie').modal('hide');
        }
        $('#modalNewContact').modal('show');
    }

    function modalNewCompany(typeDesti) {
        typeDestinataire = typeDesti;
        if (typeDestinataire == 1) {
            $('#selectQuiEdit').modal('hide');
        } else {
            $('#selectQuiEditCopie').modal('hide');
        }
        $('#modalNewCompany').modal('show');
    }

    function contactNewEvent(element, idContact, emailContact, modal) {
        document.getElementById('Edit_checkBoxContact_' + idContact + '_' + modal).value = (document.getElementById(
            'Edit_checkBoxContact_' + idContact + '_' + modal).checked == false) ? 'on' : 'off';
        document.getElementById('Edit_checkBoxContact_' + idContact + '_' + modal).checked = (document.getElementById(
            'Edit_checkBoxContact_' + idContact + '_' + modal).value == 'on') ? true : false;
        document.getElementById('trEdit_checkBoxContact_' + idContact + '_' + modal).style.background = (document
            .getElementById('Edit_checkBoxContact_' + idContact + '_' + modal).checked == false) ? 'none' : '#ffab005c';
        if (document.getElementById('Edit_checkBoxContact_' + idContact + '_' + modal).checked == true) {
            contactSelecte(emailContact);
        } else {
            contactUnselected(emailContact);
        }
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

    function opportunityNewEvent(element, idOpportunity) {
        document.getElementById('CheckBoxOpprotunity_' + idOpportunity).value = (document.getElementById(
            'CheckBoxOpprotunity_' + idOpportunity).checked == false) ? 'on' : 'off';
        document.getElementById('CheckBoxOpprotunity_' + idOpportunity).checked = (document.getElementById(
            'CheckBoxOpprotunity_' + idOpportunity).value == 'on') ? true : false;
        element.style.background = (document.getElementById('CheckBoxOpprotunity_' + idOpportunity).checked == false) ?
            'none' : '#ffab005c';
        if (elementTr != null) {
            elementCheckBox.value = 'off';
            elementCheckBox.checked = false;
            elementTr.style.background = 'none';
        }
        elementTr = element;
        elementCheckBox = document.getElementById('CheckBoxOpprotunity_' + idOpportunity);
        NewidOpportunity = idOpportunity;
    }

    function contactAffectNewEvent(element, idCondact) {
        document.getElementById('CheckBoxContact_' + idCondact).value = (document.getElementById('CheckBoxContact_' +
            idCondact).checked == false) ? 'on' : 'off';
        document.getElementById('CheckBoxContact_' + idCondact).checked = (document.getElementById('CheckBoxContact_' +
            idCondact).value == 'on') ? true : false;
        element.style.background = (document.getElementById('CheckBoxContact_' + idCondact).checked == false) ? 'none' :
            '#ffab005c';
        if (elementContactTr != null) {
            elementContactCheckBox.value = 'off';
            elementContactCheckBox.checked = false;
            elementContactTr.style.background = 'none';
        }
        elementContactTr = element;
        elementContactCheckBox = document.getElementById('CheckBoxContact_' + idCondact);
        NewidCondact = idCondact;
    }

    function companyNewEvent(element, idCompany, email) {
        document.getElementById('Edit_checkBoxPrestataire_' + idCompany).value = (document.getElementById(
            'Edit_checkBoxPrestataire_' + idCompany).checked == false) ? 'on' : 'off';
        document.getElementById('Edit_checkBoxPrestataire_' + idCompany).checked = (document.getElementById(
            'Edit_checkBoxPrestataire_' + idCompany).value == 'on') ? true : false;
        element.style.background = (document.getElementById('Edit_checkBoxPrestataire_' + idCompany).checked == false) ?
            'none' : '#ffab005c';
        if (document.getElementById('Edit_checkBoxPrestataire_' + idCompany).checked == true) {
            prestataireSelectedEdit(email);
        } else {
            prestataireUnselectedEdit(email);
        }
    }



    function spammContact() {
        var senderName = document.getElementById('senderName').value;
        var senderEmailAdress = document.getElementById('senderEmailAdress').value;
        $.ajax({
            url: '<?= URLROOT . "/public/json/crm/Cron_Email.php?action=spammContact" ?>',
            data: {
                senderName: senderName,
                senderEmailAdress: senderEmailAdress,
                auteurSpam: '<?= $_SESSION["nomUser"]->nomContact . ' ' . $_SESSION["nomUser"]->prenomContact ?>',
                idAuteurCloture: '<?= $_SESSION["nomUser"]->idContact ?>'
            },
            method: 'POST',
            beforeSend: function() {
                $('#sapmmContact').modal('hide');
                $('#loaderModal').modal('show');
            },
            success: function(response) {
                //console.log(response);
            },
            complete: function() {
                setTimeout(() => {
                    var message = encodeURIComponent("Contact spammé avec succès !");
                    location.href = '<?= URLROOT . '/Ticket2/messageBakGlobal?message='; ?>' + message;
                }, "1000");
            },
        });
    }

    function saveContactAffect() {
        $.ajax({
            url: '<?= URLROOT . "/public/json/crm/Cron_Email.php?action=saveContactAffect" ?>',
            data: {
                idTicket: '<?= $data['ticket']->idTicket ?>',
                idContactAffectF: NewidCondact
            },
            method: 'GET',
            beforeSend: function() {
                $('#modalChooseContactAffect').modal('hide');
                $('#loaderModal').modal('show');
            },
            success: function(response) {
                //console.log(response);
            },
            complete: function() {
                setTimeout(() => {
                    <?php
                    if ($data['ticket']->idContactAffectF != null) {
                    ?>
                        var message = encodeURIComponent("Ticket réaffecté avec succès !");
                    <?php
                    } else {
                    ?>
                        var message = encodeURIComponent("Ticket affecté avec succès !");
                    <?php
                    }
                    ?>
                    location.href = '<?= URLROOT . '/Ticket2/messageBakGlobal?message='; ?>' + message;
                }, "1000");
            },
        });
    }

    function saveOpportunity() {
        $.ajax({
            url: '<?= URLROOT . "/public/json/crm/Cron_Email.php?action=saveOpportunity" ?>',
            data: {
                idTicket: '<?= $data['ticket']->idTicket ?>',
                idOpportunityF: NewidOpportunity
            },
            method: 'GET',
            beforeSend: function() {
                $('#modalChooseOpprotunity').modal('hide');
                $('#loaderModal').modal('show');
            },
            success: function(response) {
                //console.log(response);
            },
            complete: function() {
                setTimeout(() => {
                    <?php
                    if (isset($data['ticket']->idOpportunity) && $data['ticket']->idOpportunity != null) {
                    ?>
                        var message = encodeURIComponent("Opération changé avec success !");
                    <?php
                    } else {
                    ?>
                        var message = encodeURIComponent("Opération rattaché avec succès !");
                    <?php
                    }
                    ?>
                    location.href = '<?= URLROOT . '/Ticket2/messageBakGlobal?message='; ?>' + message;
                }, "1000");
            },
        });
    }

    function selectQuiAffect() {
        $('#newTicket').modal('hide');
        $('#selectQuiAffect').modal('show');
    }

    /********************************* */

    function removeItem(array, item) {
        var newArray = [];
        array.forEach((value) => {
            if (value != item) {
                newArray.push(value);
            }
        });
        return newArray;
    }

    function contactSelectedEdit(idContact) {
        window['quiContactEdit_'].push(idContact);
    }

    function contactUnselectedEdit(idContact) {
        window['quiContactEdit_'] = removeItem(window['quiContactEdit_'], idContact);
    }

    /*function prestataireSelectedEdit(idPrestataire) {
        window['quiPrestataireEdit_'].push(idPrestataire);
    }*/

    function prestataireSelectedEdit(emailCompany) {
        companyDefaulAdded.push(emailCompany);
    }

    /*function prestataireUnselectedEdit(idPrestataire) {
        window['quiPrestataireEdit_'] = removeItem(window['quiPrestataireEdit_'], idPrestataire);
    }*/

    function prestataireUnselectedEdit(emailCompany) {
        companyDefaulAdded = removeItem(companyDefaulAdded, emailCompany);
    }

    function contactCopieSelected() {
        if (!isTansfert) {
            contactCopieSelectedSubmit();
        } else {
            contactCopieSelectedFwdSubmit();
        }
    }

    function contactCopieSelectedSubmit() {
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

    function contactCopieSelectedFwdSubmit() {
        var ccAdress = document.getElementById('ccAdressFwd');
        let valeur = '';
        contactCopieDefaulAdded.forEach((adresse) => {
            valeur += adresse + ',';
        });

        companyCopieDefaulAdded.forEach((adresse) => {
            valeur += adresse + ',';
        });
        ccAdress.value = valeur;
    }

    function quiSelectedFuctionEdit() {
        if (!isTansfert) {
            quiSelectedFuctionEditSubmit();
        } else {
            quiSelectedFuctionEditFwdSubmit();
        }
    }

    function destinatairesSelected() {
        if (!isTansfert) {
            destinatairesSelectedSubmit();
        } else {
            destinatairesSelectedFwdSubmit();
        }
    }

    function destinatairesSelectedSubmit() {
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

    function destinatairesSelectedFwdSubmit() {
        ;
        var toAdress = document.getElementById('toAdressFwd');
        let valeur = '';
        contactDefaulAdded.forEach((adresse) => {
            valeur += adresse + ',';
        });
        companyDefaulAdded.forEach((adresse) => {
            valeur += adresse + ',';
        });
        toAdress.value = valeur;
    }

    function quiSelectedFuctionEditFwdSubmit() {
        let valeur = '';
        window['quiContactEdit_'].forEach((adresse) => {
            valeur += adresse + ',';
        });

        window['quiPrestataireEdit_'].forEach((adresse) => {
            valeur += adresse + ',';
        });

        var toAdress = document.getElementById('toAdress');
        toAdress.value = valeur;
        $('#selectQuiEdit').modal('hide');
    }

    /*function destinatairesSelectedFwdSubmit(){
        let valeur = '';
        window['quiContactEdit_'].forEach((adresse) => {
            valeur += adresse + ',';
        });

        window['quiPrestataireEdit_'].forEach((adresse) => {
            valeur += adresse + ',';
        });

        var toAdress = document.getElementById('toAdress');
        toAdress.value = valeur;
        $('#selectQuiEdit').modal('hide');
    }*/



    function sendReplayMail() {
        var form_data = new FormData();
        var i = 0;
        attachmentListMail.forEach(file_data => {
            i++;
            form_data.append("file_" + i, file_data);
        });

        var emailContaint = tinyMCE.editors['emailContaint'].getContent();

        var toAdress = document.getElementById('toAdress').value;
        var ccAdress = document.getElementById('ccAdress').value;
        //var mailObjectPrefix = document.getElementById('mailObjectPrefix').value;
        var mailObject = document.getElementById('mailObject').value;
        var objet = mailObject;

        form_data.append("nbAttachment", i);
        form_data.append("toAdress", toAdress);
        form_data.append("ccAdress", ccAdress);
        form_data.append("mailObject", objet);
        form_data.append("emailContaint", emailContaint);
        form_data.append("replyTo", replyTo);
        // console.log(replyTo);

        $.ajax({
            url: '<?= URLROOT . "/public/json/crm/Cron_Email.php?action=sendReplayMail&ticket_id=" . $data['ticket']->idTicket . "&contactId=" . $_SESSION["nomUser"]->idContactF ?>',
            dataType: 'script',
            cache: false,
            contentType: false,
            processData: false,
            data: form_data,
            method: 'POST',
            beforeSend: function() {
                $('#answerModal').modal('hide');
                $('#loaderModal').modal('show');
            },
            success: function(response) {
                console.log("success");
                console.log(response);
                const obj = JSON.parse(response);
                console.log(obj);
            },
            error: function(response) {
                console.log("error");
                console.log(response);
            },
            complete: function() {
                setTimeout(() => {
                    var message = encodeURIComponent("Votre réponse est envoyée avec succès !");
                    location.href = '<?= URLROOT . '/Ticket2/messageBakGlobal?message='; ?>' + message;
                }, "1000");
            },
        });
    }


    function getConversation() {
        $.ajax({
            url: '<?= URLROOT . '/public/json/crm/Cron_Email.php' ?>',
            method: 'GET',
            dataType: 'JSON',
            data: {
                action: 'getConversation',
                ticket_id: '<?= $data['ticket']->idTicket  ?>',
            },
            success: function(response) {
                // console.log(response)
                const obj = (response);
                document.getElementById('loaderConversation').innerHTML = '';
                document.getElementById('iframConversation').style.display = 'block';

                document.getElementById('toAdress').value = '<?= MAIL_PROXINISTRE ?>' == obj['from']['mail'] ?
                    obj[
                        'to']['mail'] : obj['from']['mail'];
                document.getElementById('toName').value = '<?= MAIL_PROXINISTRE ?>' == obj['from']['mail'] ?
                    obj[
                        'from']['mail'] : obj['to']['mail'];
                document.getElementById('ccAdress').value = obj['cc'];
                document.getElementById('mailObject').value = "RE: " + obj['objet'];
                //console.log(obj['objet']);
                replyTo = obj['replyTo'];

                conversationHTML = obj['conversation'];
                this_id = obj['this_id'];
                this_message_id = obj['this_message_id'];
                thisObjet = obj['objet'];

                //console.log(replyTo);
                var defaultSelectedCC = obj['cc'].split(";");

                let completedRequests = 0;
                defaultSelectedCC.forEach((emailContact) => {
                    $.ajax({
                        url: '<?= URLROOT . '/public/json/crm/Cron_Email.php' ?>',
                        method: 'GET',
                        data: {
                            action: 'findContactByEmail',
                            emailContact: emailContact.replace(' ', '')
                        },
                        success: function(reponse) {
                            const reponseObj = JSON.parse(reponse);
                            if (reponseObj[0] == 1) {
                                contactDefaulAddedReplay.push(reponseObj[1][
                                    'email'
                                ]);
                                contactSelectedEdit(reponseObj[1]['email']);
                            } else if (reponseObj[0] == 2) {
                                companyDefaulAddedReplay.push(reponseObj[1]['email']);
                                prestataireSelectedEdit(reponseObj[1]['email']);
                            }
                            completedRequests++;
                            if (completedRequests === defaultSelectedCC.length) {
                                getListeContactsLoad(1);
                            }
                        }
                    });
                });

                if (obj['spamed'] == false && <?= $_SESSION["nomUser"]->role ?> == 1) {
                    document.getElementById('btnsapmmContact').style.display = 'block';
                    document.getElementById('btnsapmmContact').style.width = '200px';
                }

                document.getElementById('senderName').value = '<?= MAIL_PROXINISTRE ?>' == obj['from']['mail'] ?
                    obj['to']['personal'] : obj['from']['personal'];
                document.getElementById('senderEmailAdress').value = '<?= MAIL_PROXINISTRE ?>' == obj['from'][
                    'mail'
                ] ? obj['to']['mail'] : obj['from']['mail'];
                <?php
                if (($data['ticket']->statut == 0 || $data['ticket']->statut == 1 || $data['ticket']->statut == 3) &&  ($_SESSION["nomUser"]->role == 1 || $_SESSION["nomUser"]->role == 2  ||   $_SESSION["nomUser"]->role == 25 ||  $_SESSION["nomUser"]->isDirecteurCommercial == 1)) {
                ?>
                    document.getElementById('btnCloturerEmail').style.display = 'block';
                    document.getElementById('btnCloturerEmail').style.width = '200px';
                <?php
                } else {
                ?>
                    document.getElementById('btnCloturerEmail').style.display = myMailAdress == obj['from'][
                        'mail'
                    ] ? 'block' : 'none';
                    document.getElementById('btnCloturerEmail').style.width = myMailAdress == obj['from']['mail'] ?
                        '200px' : '0px';
                    document.getElementById('btnCloturerEmail').remove();
                <?php
                }

                if (($data['ticket']->statut == 0) && ($_SESSION["nomUser"]->role == 3 || $_SESSION["nomUser"]->role == 8)) {
                ?>
                    document.getElementById('btnAscCloturerEmail').style.display = 'block';
                    document.getElementById('btnAscCloturerEmail').style.width = '200px';
                <?php
                } else {
                ?>
                    document.getElementById('btnAscCloturerEmail').style.display = myMailAdress == obj['from'][
                        'mail'
                    ] ? 'block' : 'none';
                    document.getElementById('btnAscCloturerEmail').style.width = myMailAdress == obj['from'][
                        'mail'
                    ] ? '200px' : '0px';
                <?php
                }

                if ($_SESSION["nomUser"]->role != 3 && $_SESSION["nomUser"]->role != 8) {
                ?>
                    document.getElementById('btnAscCloturerEmail').remove();
                <?php
                }

                if (isset($_GET['closeEmailTicket']) && $_GET['closeEmailTicket'] == 1 && ! isset($_SESSION['message']) && $data['ticket']->statut != 4) {
                ?>
                    //document.getElementById('objetModalClusure').innerHTML = obj['objet'];
                    if (myMailAdress == obj['from']['mail']) {
                        $('#loaderModal2').modal('hide');
                        $('#closeTicketEmail').modal('show');
                    } else {
                        location.href = '<?= URLROOT . '/Ticket2/liste' ?>';
                    }
                <?php
                }
                ?>
                <?php
                if ($data['ticket']->statut == 0  || $data['ticket']->statut == 1) {
                ?>
                    document.getElementById('answerBtn').style.display = 'block';
                    document.getElementById('answerBtn').style.width = '200px';

                    document.getElementById('forwardBtn').style.display = 'block';
                    document.getElementById('forwardBtn').style.width = '200px';
                <?php
                }
                ?>
            },
            error: function(response) {
                console.log("error")
                console.log(response)
            }
        });
    }

    function resetdefaultData() {
        contactCopieDefaulAdded = contactDefaulAddedReplay;
        companyCopieDefaulAdded = companyDefaulAddedReplay;
        getListeContactsLoad(1);
        getListeContactsCopieLoad(contactCopieDefaulAdded);
    }

    $(document).ready(function() {

        document.getElementById('placeContact2').innerHTML =
            '<p style="text-align: center; color: red; font-size: 20px;">Chargement... <br></p><br><br><center><img src="<?= URLROOT ?>/public/images/new-loader.gif" alt class="rounded-circle" style="margin: auto; width: 10%;" /></center>';
        getListeContactsCopieLoad(contactCopieDefaulAdded);

        window['quiContactEdit_'] = [];
        window['quiPrestataireEdit_'] = [];
        window['quiToremovetEdit_'] = [];
        window['quiToremovePrestataireEdit_'] = [];

        <?php
        if ($data['ticket']->categorie  == 1) {
        ?>
            getConversation();
        <?php
        }

        if (isset($_SESSION['message'])) {
        ?>
            document.getElementById('sucessMessageP').innerHTML = "<?= $_SESSION['message'] ?>";
            $('#sucessMessageModal').modal('show');
        <?php
        }
        unset($_SESSION['message']);
        ?>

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

        tinymce.init({
            selector: '#putFinishAction_<?= $data['ticket']->idTicket ?>',
            language: 'fr_FR',
            menubar: 'format',
            browser_spellcheck: true,
            contextmenu: false,
            branding: false,
            plugins: 'lists advlist',
            toolbar: 'undo redo || bold italic underline strikethrough || fontselect || forecolor backcolor || alignleft aligncenter alignright alignjustify || bullist numlist || outdent indent '
        });

        tinymce.init({
            selector: '#putAskFinishAction_<?= $data['ticket']->idTicket ?>',
            language: 'fr_FR',
            menubar: 'format',
            browser_spellcheck: true,
            contextmenu: false,
            branding: false,
            plugins: 'lists advlist',
            toolbar: 'undo redo || bold italic underline strikethrough || fontselect || forecolor backcolor || alignleft aligncenter alignright alignjustify || bullist numlist || outdent indent '
        });

        tinymce.init({
            selector: '#addCommentTicket_<?= $data['ticket']->idTicket ?>',
            language: 'fr_FR',
            menubar: 'format',
            browser_spellcheck: true,
            contextmenu: false,
            branding: false,
            plugins: 'lists advlist',
            toolbar: 'undo redo || bold italic underline strikethrough || fontselect || forecolor backcolor || alignleft aligncenter alignright alignjustify || bullist numlist || outdent indent '
        });
    });

    function supprimerPJ(element, indice) {
        attachmentListMail.splice(indice);
        var parentDiv = element.parentNode;
        //parentDiv.parentNode.remove();
        parentDiv.remove();
    }

    function supprimerPJFwd(element, indice) {
        attachmentListMail.splice(indice);
        var parentDiv = element.parentNode;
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
                li.innerHTML = file['name'];
                attachmentListMail.push(file);
                const indice = attachmentListMail.indexOf(file);
                const url = URL.createObjectURL(file);
                li.innerHTML = '<a style="color: #0A1F44  !important;" href="' + url + '" target="_blank">' + file[
                        'name'] +
                    '<spam>&nbsp;&nbsp;&nbsp; <a href="javascript:void(0)" onclick="supprimerPJ(this,' + indice +
                    ')" title="Supprimer ce fichier" style="color: red; background: red; color: white; padding: 0px 2px 2px; margin-bottom: 5px;"><i class="fas fa-window-close"></i></a></spam>';
                attachmentsMail.appendChild(li);
            }
        }
        input.click();
    }

    function selectFileImageMailFwd() {
        var input = document.createElement('input');
        input.accept = 'image/*';
        input.type = 'file';
        input.multiple = 'multiple';
        input.hidden = true;

        input.onchange = e => {
            var files = e.target.files;
            for (const file of files) {
                var li = document.createElement('li');
                li.innerHTML = file['name'];
                attachmentListMailFwd.push(file);
                const indice = attachmentListMailFwd.indexOf(file);
                const url = URL.createObjectURL(file);
                li.innerHTML = '<a style="color: #0A1F44  !important;" href="' + url + '" target="_blank">' + file[
                        'name'] +
                    '<spam>&nbsp;&nbsp;&nbsp; <a href="javascript:void(0)" onclick="supprimerPJFwd(this,' + indice +
                    ')" title="Supprimer ce fichier" style="color: red; background: red; color: white; padding: 0px 2px 2px; margin-bottom: 5px;"><i class="fas fa-window-close"></i></a></spam>';
                var attachmentsMailFwd = document.getElementById('attachmentsMailFwd');
                attachmentsMailFwd.appendChild(li);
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
                li.innerHTML = file['name'];
                attachmentListMail.push(file);
                const indice = attachmentListMail.indexOf(file);
                const url = URL.createObjectURL(file);
                li.innerHTML = '<a style="color: #0A1F44  !important;" href="' + url + '" target="_blank">' + file[
                        'name'] +
                    '<spam>&nbsp;&nbsp;&nbsp; <a href="javascript:void(0)" onclick="supprimerPJ(this,' + indice +
                    ')" title="Supprimer ce fichier" style="color: red; background: red; color: white; padding: 0px 2px 2px; margin-bottom: 5px;"><i class="fas fa-window-close"></i></a></spam>';
                var attachmentsMail = document.getElementById('attachmentsMail');
                attachmentsMail.appendChild(li);
            }
        }
        input.click();
    }

    function selectFileVideoMailFwd() {
        var input = document.createElement('input');
        input.accept = 'video/*';
        input.type = 'file';
        input.multiple = 'multiple';
        input.hidden = true;

        input.onchange = e => {
            var files = e.target.files;
            for (const file of files) {
                var li = document.createElement('li');
                li.innerHTML = file['name'];
                attachmentListMailFwd.push(file);
                const indice = attachmentListMailFwd.indexOf(file);
                const url = URL.createObjectURL(file);
                li.innerHTML = '<a style="color: #0A1F44  !important;" href="' + url + '" target="_blank">' + file[
                        'name'] +
                    '<spam>&nbsp;&nbsp;&nbsp; <a href="javascript:void(0)" onclick="supprimerPJFwd(this,' + indice +
                    ')" title="Supprimer ce fichier" style="color: red; background: red; color: white; padding: 0px 2px 2px; margin-bottom: 5px;"><i class="fas fa-window-close"></i></a></spam>';
                var attachmentsMailFwd = document.getElementById('attachmentsMailFwd');
                attachmentsMailFwd.appendChild(li);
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
                li.innerHTML = file['name'];
                attachmentListMail.push(file);
                const indice = attachmentListMail.indexOf(file);
                const url = URL.createObjectURL(file);
                li.innerHTML = '<a style="color: #0A1F44  !important;" href="' + url + '" target="_blank">' + file[
                        'name'] +
                    '<spam>&nbsp;&nbsp;&nbsp; <a href="javascript:void(0)" onclick="supprimerPJ(this,' + indice +
                    ')" title="Supprimer ce fichier" style="color: red; background: red; color: white; padding: 0px 2px 2px; margin-bottom: 5px;"><i class="fas fa-window-close"></i></a></spam>';
                attachmentsMail.appendChild(li);
            }
        }
        input.click();
    }

    function selectFileDocMailFwd() {
        var input = document.createElement('input');
        input.accept = '.xlsx,.xls,.doc, .docx,.ppt, .pptx,.txt,.pdf';
        input.type = 'file';
        input.multiple = 'multiple';
        input.hidden = true;

        input.onchange = e => {
            var files = e.target.files;
            for (const file of files) {
                var li = document.createElement('li');
                li.innerHTML = file['name'];
                attachmentListMailFwd.push(file);
                const indice = attachmentListMailFwd.indexOf(file);
                const url = URL.createObjectURL(file);
                li.innerHTML = '<a style="color: #0A1F44  !important;" href="' + url + '" target="_blank">' + file[
                        'name'] +
                    '<spam>&nbsp;&nbsp;&nbsp; <a href="javascript:void(0)" onclick="supprimerPJFwd(this,' + indice +
                    ')" title="Supprimer ce fichier" style="color: red; background: red; color: white; padding: 0px 2px 2px; margin-bottom: 5px;"><i class="fas fa-window-close"></i></a></spam>';
                var attachmentsMailFwd = document.getElementById('attachmentsMailFwd');
                attachmentsMailFwd.appendChild(li);
            }
        }
        input.click();
    }


    function selectQuiEdit() {
        $('#selectQuiEdit').modal('show');
    }

    function effacer() {
        window['quiContactEdit_'] = [];
        window['quiPrestataireEdit_'] = [];
        quiSelectedFuctionEdit();
    }
</script>