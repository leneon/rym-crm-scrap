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

<style>
    a {
        color: white !important;
        text-decoration: none !important;
    }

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


<!-- ======= Avantages Section ======= -->

<div class="section-title">
    <h2><span><i class="fas fa-fw fa-envelope" style="color: #0A1F44 "></i></span> Nouveau courriel</h2>
</div>

<?php
if (isset($_SESSION['OP_Communication']) && $_SESSION['OP_Communication'] == true) {
?>
    <a href="<?= isset($_SESSION['BAK_URL_LISTE']) && $_SESSION['BAK_URL_LISTE'] != '' ? $_SESSION['BAK_URL_LISTE'] : URLROOT . '/Ticket/liste/' ?>"
        class="btn btn-primary" title="Ticket précédent"><i class='fas fa-angle-double-left'></i>
        Retour à l'opération
    </a>
    <br><br>
<?php
} else {
?>
    <a href="<?= isset($_SESSION['BAK_URL_LISTE']) && $_SESSION['BAK_URL_LISTE'] != '' ? $_SESSION['BAK_URL_LISTE'] : URLROOT . '/Ticket/liste/' ?>"
        style="background: #0A1F44 ;" class="btn btn-primary" title="Ticket précédent"><i
            class='fas fa-angle-double-left'></i>
        Liste tickets
    </a>
    &nbsp;&nbsp;&nbsp;&nbsp;
    <a href="<?= URLROOT . '/Ticket/dashboard' ?>" style="background: #0A1F44 ;" class="btn btn-primary"
        title="Ticket précédent"><i class='fas fa-angle-double-left'></i>
        Aller au tableau de bord
    </a>
    <br><br>
<?php
}
?>
<div class="card shadow mb-4">
    <div class="card-body">
        <div class="card-header py-3 text-center">
            <h3 class="m-0 mt-2 font-weight-bold text-primary">
                <font style="vertical-align: inherit;">
                    <font style="vertical-align: inherit; color: #0A1F44  !important;"><?= "Liste des Contacts" ?></font>
                </font>
            </h3>
        </div>
        <br>

        <a href="javascript:void(0)" style="background: #0A1F44 ;" onclick="destinatairesSelectedTableau()"
            class="btn btn-primary"><i class="fas fa-fw fa-envelope"></i> Envoyer un email</a>
        &nbsp;&nbsp; <a href="javascripy:void(0)" style="background: #0A1F44 ;" onclick="modalNewContact(1)"
            class="btn btn-primary">Nouveau contact</a>
        <hr>
        <div class="table-responsive" id="placeContact0">
            <p style="text-align: center; color: red; font-size: 20px;">
                Chargement en cours... <br>
            </p>
            <br><br>
            <center><img src="<?= URLROOT ?>/public/images/new-loader.gif" alt class="rounded-circle"
                    style="margin: auto; width: 10%;" /></center>
        </div>
    </div>
</div>

<div class="modal fade" id="mailModal" data-bs-backdrop="static" tabindex="-1" style="overflow-y: auto !important;">
    <div class="modal-dialog  modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">Enoyer un email</h5>
                <button type="button" class="fas fa-window-close" data-bs-dismiss="modal" aria-label="Close"
                    style='font-size:28px; color:red; border: none !important; padding: 0px;'></button>
            </div>
            <div class="modal-body">
                <input type="text" style="width: 10%; border-radius: none; background: #E1E0DE; margin: 0px;" value="A:"
                    readonly>
                <input type="text" onclick="/*selectContacts()*/" id="toAdress"
                    style="width: 78.7%; border-radius: none; margin: 0px; border: 1px solid black;" value="">
                <button onclick="selectContacts()"
                    style="width: 10%; margin: 0px; background-color: green; color: white; margin-bottom: 3px;"> <i
                        class='fa fa-plus'></i> ajouter </button>
                <br>
                <input type="text" style="width: 10%; border-radius: none; background: #E1E0DE; margin: 0px;"
                    value="CC:" readonly>
                <input type="text" readonly onclick="selectContactsCopie()" id="ccAdress"
                    style="width: 78.7%; border-radius: none; margin: 0px; border: 1px solid black;" value="">
                <button onclick="selectContactsCopie()"
                    style="width: 10%; margin: 0px; background-color: green; color: white; margin-bottom: 3px;"> <i
                        class='fa fa-plus'></i> ajouter </button>
                <br>
                <input type="text" style="width: 10%; border-radius: none; background: #E1E0DE; margin: 0px;"
                    value="Objet: " readonly>
                <input type="text" placeholder="Saisir..." id="mailObject"
                    style="width: 89%; border-radius: none; margin: 0px; border: 1px solid black;" value="">
                <br><br>

                <div class="col-xs-2 col-md-12" style="text-align: center;">
                    <u><strong>Pièce jointe</strong></u>
                    <br><br>
                    <button onclick="selectFileImageMail()" class="btn btn-primary"
                        style="padding: 3.2px; background: #0A1F44 ;" type="button"><i class="bx bx-image-add"></i>
                        Image</button>
                    <button onclick="selectFileVideoMail()" class="btn btn-primary"
                        style="padding: 3.2px; background: #0A1F44 ;" type="button"><i class="bx bx-video-plus"></i>
                        Vidéo</button>
                    <button onclick="selectFileDocMail()" class="btn btn-primary"
                        style="padding: 3.2px; background: #0A1F44 ;" type="button"><i class="bx bx-book-add"></i>
                        Document</button>
                    <hr>
                    <div style="width: 100%; text-align: left;">
                        <ol id="attachmentsMail" style="">

                        </ol>
                    </div>
                </div>

                <span style="">Message:</span>

                <textarea required placeholder="Ecrivez ici..." class="form-control" id="emailContaint"
                    name="mailContaint">
                <p><b>Nature du sinistre:</b> Dégâts des eaux</p>
                <p><b>Gestionnaire Appartement:</b> </p>
                <p><b>Donneur d'ordre:</b> </p>
                <p><b>N° du sinistre:</b> </p>
                <p><b>Compagnie d'assurance:</b> </p>
                <p><b>N° de police:</b> </p>
                <p><b>Date du sinistre:</b> </p>
                <p><b>Adresse:</b> </p>
                <p><b>Occupants(s):</b> </p>
                <p><b>Réf-/-WBCC:</b> </p>
                <br><br>
                <table style="vertical-align: top;">
                    <tr>
                        <td style="width: 134.45pt; border: none; border-right: solid #9CC2E5 2pt; background: #D9E2F3; padding: 0cm 5.4pt 0cm 5.4pt; height: 4.1pt;">
                            <img src="<?= URLROOT . '/public/images/ticket/' . SIGNATURE_EMAIL_LOGO ?>" alt="Image"> <br/>
                            <span style="color: red; font-size: 20px; font-family: 'Century Gothic',sans-serif; font-weight: bold;">SUIVEZ-NOUS</span> <br/><br/>
                            <a href='<?= SIGNATURE_EMAIL_TWEETER_LINK ?>'>
                                <img src="<?= URLROOT ?>/public/images/ticket/<?= SIGNATURE_EMAIL_TWEETER_ICON ?>" alt="Tweeter"/>
                            </a> &nbsp;&nbsp;
                            <a href='<?= SIGNATURE_EMAIL_INSTAGRAM_LINK ?>'>
                                <img src="<?= URLROOT ?>/public/images/ticket/<?= SIGNATURE_EMAIL_INSTAGRAM_ICON ?>" alt="Instagram"/>
                            </a> &nbsp;&nbsp;
                            <a href='<?= SIGNATURE_EMAIL_LINKEDIN_LINK ?>'>
                                <img src="<?= URLROOT ?>/public/images/ticket/<?= SIGNATURE_EMAIL_LINKEDIN_ICON ?>" style="height: 40px;" alt="Linked-In"/>
                            </a>
                        </td>
                        <td style=" width: 350.5pt; background: #EDEDED; padding: 3px 5.4pt 0cm 5.4pt; height: 4.1pt; font-family: 'Century Gothic',sans-serif; color: black; vertical-align: top;">
                            <span style="font-weight: bold;"> <?= $_SESSION["nomUser"]->prenomContact . ' ' . $_SESSION["nomUser"]->nomContact ?></span>
                            <div style="padding-top: 8px; font-size: 17px;"><?= SIGNATURE_EMAIL_SERVICE ?></div>
                            <table style="width: 100%; margin-top: 5px;">
                                <tr>
                                    <td style="vertical-align: middle;"><img src="<?= URLROOT ?>/public/images/ticket/<?= SIGNATURE_EMAIL_PHONE_ICON ?>" alt=""/><span style="color: red; font-weight: bold;"> &nbsp;&nbsp;:</span></td>
                                    <td style="font-weight: bold; vertical-align: middle;"><?= SIGNATURE_EMAIL_TEL ?></td>
                                </tr>
                                <tr>
                                    <td style="vertical-align: middle; height: 10px;"></td>
                                    <td style="vertical-align: middle;"></td>
                                </tr>
                                <tr>
                                    <td style="vertical-align: middle;"><img src="<?= URLROOT ?>/public/images/ticket/<?= SIGNATURE_EMAIL_EMAIL_ICON ?>" alt=""/><span style="color: red; font-weight: bold;"> &nbsp;&nbsp;:</span></td>
                                    <td style="vertical-align: middle;"><a style="text-decoration: none; color: blue;" href='mailto:<?= SIGNATURE_EMAIL_CONTACT ?>'><?= SIGNATURE_EMAIL_CONTACT ?></td>
                                </tr>
                                <tr>
                                    <td style="vertical-align: middle;"><img src="<?= URLROOT ?>/public/images/ticket/<?= SIGNATURE_EMAIL_LOCATION_ICON ?>" alt=""/><span style="color: red; font-weight: bold;"> &nbsp;&nbsp;:</span></td>
                                    <td style="vertical-align: middle;"><?= SIGNATURE_EMAIL_ADRESSE_POSTALE ?></td>
                                </tr>
                                <tr>
                                    <td style="vertical-align: middle;"><img src="<?= URLROOT ?>/public/images/ticket/<?= SIGNATURE_EMAIL_WEBSITE_ICON ?>" alt=""/><span style="color: red; font-weight: bold;"> &nbsp;&nbsp;:</span></td>
                                    <td style="vertical-align: middle;"><a style="text-decoration: none; color: blue;"  href='<?= SIGNATURE_EMAIL_WEB_SITE ?>'><?= SIGNATURE_EMAIL_WEB_SITE ?></a></td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            
                </textarea>

            </div>
            <hr>
            <div class="modal-footer">
                <a href="javascript:void(0)" onclick="sendNewMail()" class="btn btn-success">Envoyer</a>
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
            </div>
            <a href="javascripy:void(0)" style="background: #0A1F44 ; width: 150px; margin-left: 10px;"
                onclick="modalNewContact(2)" class="btn btn-primary">Nouveau contact</a>
            <div class="modal-body" style="" id="placeContact2">

            </div>
            <div class="modal-footer">
                <a href="javascript:void(0)" onclick="contactsCopieSelectedModal()" class="btn btn-success">Valider</a>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="selectQuiEdit" data-bs-backdrop="static" tabindex="-1" style="overflow-y: auto !important;">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST" action="">
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">Principaux destinataires</h5>
            </div>
            <a href="javascripy:void(0)" style="background: #0A1F44 ; width: 150px; margin-left: 10px;"
                onclick="modalNewContact(1)" class="btn btn-primary">Nouveau contact</a>
            <div class="modal-body" style="" id="placeContact1">

            </div>
            <div class="modal-footer">
                <a href="javascript:void(0)" onclick="destinatairesSelectedModal()" class="btn btn-success">Valider</a>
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

<div id="hiddenId" style="display: none;">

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
        attachmentListMail = [],
        typeDestinataire = '';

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
                url: '<?= URLROOT . "/public/json/ticket/Cron_Email.php?action=createContact" ?>',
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
                        contactSelecte(reponseObj[1]['emailContact']);
                        document.getElementById('placeContact0').innerHTML =
                            '<p style="text-align: center; color: red; font-size: 20px;">Chargement... <br></p><br><br><center><img src="<?= URLROOT ?>/public/images/new-loader.gif" alt class="rounded-circle" style="margin: auto; width: 10%;" /></center>';
                        document.getElementById('placeContact1').innerHTML =
                            '<p style="text-align: center; color: red; font-size: 20px;">Chargement... <br></p><br><br><center><img src="<?= URLROOT ?>/public/images/new-loader.gif" alt class="rounded-circle" style="margin: auto; width: 10%;" /></center>';
                        getListeContactsLoad(contactDefaulAdded, 0);
                        getListeContactsLoad(contactDefaulAdded, 1);
                        destinatairesSelected();
                    } else if (typeDestinataire == 2) {
                        contactCopieSelecte(reponseObj[1]['emailContact']);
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
                                "Contact créé et ajouté à la liste des destinataires du mail avec succès !"
                            );
                        } else if (typeDestinataire == 2) {
                            $('#sucessMessageP2').html(
                                "Contact créé et ajouté en copie du mail avec succès !");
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
            url: '<?= URLROOT . '/public/json/ticket/Cron_Email.php' ?>',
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
            url: '<?= URLROOT . '/public/json/ticket/Cron_Email.php' ?>',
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

    function destinatairesSelected() {
        var toAdress = document.getElementById('toAdress');
        let valeur = '';
        contactDefaulAdded.forEach((adresse) => {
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
        document.getElementById('placeContact0').innerHTML =
            '<p style="text-align: center; color: red; font-size: 20px;">Chargement... <br></p><br><br><center><img src="<?= URLROOT ?>/public/images/new-loader.gif" alt class="rounded-circle" style="margin: auto; width: 10%;" /></center>';
        getListeContactsLoad(contactDefaulAdded, 0);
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

    function contactUnselected(emailContact) {
        contactDefaulAdded = removeItem(contactDefaulAdded, emailContact);
    }

    function contactCopieSelecte(emailContact) {
        contactCopieDefaulAdded.push(emailContact);
    }

    function contactCopieUnselected(emailContact) {
        contactCopieDefaulAdded = removeItem(contactCopieDefaulAdded, emailContact);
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

    function getListeContactsLoad(contactDefaulAdded, modal) {
        $.ajax({
            url: '<?= URLROOT . '/public/json/ticket/Cron_Email.php?action=getListeContacts2' ?>',
            method: 'POST',
            data: {
                contactDefaulAdded: contactDefaulAdded,
                modal: modal
            },
            success: function(reponseList) {
                const reponseObjList = JSON.parse(reponseList);
                document.getElementById('placeContact' + modal).innerHTML = reponseObjList;
                $('#qui-contacts' + modal).DataTable({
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
            url: '<?= URLROOT . '/public/json/ticket/Cron_Email.php?action=getListeContacts3' ?>',
            method: 'POST',
            data: {
                contactCopieDefaulAdded: contactCopieDefaulAdded,
                modal: 3
            },
            success: function(reponseList) {
                const reponseObjList = JSON.parse(reponseList);
                document.getElementById('placeContact2').innerHTML = reponseObjList;
                $('#qui-contacts-copie').DataTable({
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
                li.innerHTML = file['name'];
                attachmentListMail.push(file);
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
                li.innerHTML = file['name'];
                attachmentListMail.push(file);
                var attachmentsMail = document.getElementById('attachmentsMail');
                attachmentsMail.appendChild(li);
            }
        }
        input.click();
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

        form_data.append("nbAttachment", i);
        form_data.append("toAdress", toAdress);
        form_data.append("ccAdress", ccAdress);
        form_data.append("mailObject", mailObject);
        form_data.append("emailContaint", emailContaint);

        $.ajax({
            url: '<?= URLROOT . "/public/json/ticket/Cron_Email.php?action=sendNewMail&contactId=" . $_SESSION["nomUser"]->idContactF ?>',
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
                const obj = JSON.parse(response);
                console.log(obj);
            },
            complete: function() {
                setTimeout(() => {
                    var message = encodeURIComponent("Email envoyé avec succès !");
                    location.href = '<?= URLROOT . '/Ticket/messageBakGlobal?message='; ?>' + message;
                }, "1000");
            },
        })
    }


    $(document).ready(function() {
        getListeContactsLoad(contactDefaulAdded, 0);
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
    });
</script>