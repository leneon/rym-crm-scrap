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
<div class="section-title mb-0">
    <h2 class="mb-0">
        <button onclick="location.href='<?= URLROOT ?>/Ticket2/index'">
            <i class="fas fa-fw fa-arrow-left" style="color: #0A1F44 "></i>
        </button>
        <span>
            &nbsp;&nbsp;
            <i class="fas fa-fw fa-envelope" style="color: #0A1F44 "></i>
            <?php
            if (isset($groupe) && $groupe == 'me') {
                echo "Mes emails (" . $_SESSION['nomUser']->prenomContact . ' ' . $_SESSION["nomUser"]->nomContact . ")";
            } elseif (isset($groupe) && $groupe == 'site') {
                echo "Emails par site (" . $userSite->nomSite . ")";
            } elseif (isset($groupe) && $groupe == 'site') {
                echo "Emails par site (" . $userSite->nomSite . ")";
            } elseif (isset($groupe) && $groupe == 'noOp') {
                echo "Emails sans opération";
            } elseif (isset($groupe) && $groupe == 'recept') {
                echo "BOÎTE DE RECEPTION RELATION CLIENT";
            } elseif (isset($groupe) && $groupe == 'send') {
                echo "BOÎTE D'ENVOI RELATION CLIENT";
            } else {
                echo "Messagerie gestion de sinistre";
            }
            ?>
        </span>
    </h2>
</div>

<?php
if (isset($NeverGiveUp)) {
?>
    <a href="<?= URLROOT . '/Ticket/dashboard' ?>" style="background: #0A1F44 ;" class="btn btn-primary"
        title="Ticket précédent"><i class='fas fa-angle-double-left'></i>
        Aller au tableau de bord
    </a>
    &nbsp;&nbsp;&nbsp;&nbsp;
    <a href="<?= URLROOT . '/Ticket/calendrier' ?>" style="background: #0A1F44 ;" class="btn btn-primary"
        title="Ticket précédent"><i class='fas fa-angle-double-left'></i>
        Calendrier des astreintes
    </a>
<?php
}
?>

<div class=" mt-3" id="accordionFiltre">
    <div class="table-responsive">
        <div class="card accordion-item" style="border-radius: none !important; box-shadow: none !important;">
            <h2 class="accordion-header" id="headingTwo">
                <button type="button" class="accordion-button collapsed" data-bs-toggle="collapse"
                    data-bs-target="#bloc1" aria-expanded="false" aria-controls="bloc1"
                    style="padding-top: 35px; padding-bottom: 35px; border-radius: 0px !important; box-shadow: none !important; ">
                    <strong>Filtres:</strong>
                </button>
            </h2>
            <div id="bloc1" class="accordion-collapse collapse show" data-bs-parent="#accordionFiltre"
                style="box-shadow: none !important;">
                <div class="accordion-body" style="box-shadow: none !important;">
                    <form id="form-filtre-list" method="GET" action="<?= linkTo('Ticket2', "liste/$groupe") ?>"
                        style="border: none; margin: 0px !important; padding: 0px !important; margin: auto;">
                        <div class="row" style="width: 100%;  margin: auto;">
                            <div class="col-md-4 col-xs-12">
                                <fieldset style="min-height: 200px;  background: #E1E0DE;">
                                    <legend style="width: 60%; font-size: 16px; font-weight: bold;"> &nbsp;Date de
                                        création:</legend>

                                    <label>
                                        <span>Choisir: </span>
                                    </label>
                                    <Select name="dateCreation" id="dateCreation" class="form-control"
                                        onchange="dateCreationSelect(this.value)"
                                        style="appearance: auto; border-bottom-left-radius: 0px; border-bottom-right-radius: 0px; box-shadow: 5px 5px 5px #0A1F44 ;">
                                        <option
                                            <?= (isset($_GET['dateCreation']) && $_GET['dateCreation'] == '') ? 'Selected' : ''; ?>
                                            value="">Tout</option>
                                        <option
                                            <?= (isset($_GET['dateCreation']) && $_GET['dateCreation'] == '0') ? 'Selected' : ''; ?>
                                            value="0">Aujourd'hui</option>
                                        <option
                                            <?= (isset($_GET['dateCreation']) && $_GET['dateCreation'] == '1') ? 'Selected' : ''; ?>
                                            value="1">A la date du</option>
                                        <option
                                            <?= (isset($_GET['dateCreation']) && $_GET['dateCreation'] == '2') ? 'Selected' : ''; ?>
                                            value="2">Personnaliser</option>
                                    </Select>

                                    <br>

                                    <p id="datepairCreationOne" style="display: none;">
                                        <label for="defaultFormControlInput" class="form-label">Date:</label>
                                        <br>
                                        <input name="dateCreationOne" id="dateCreationOne" readonly
                                            style="border: 1px solid black;" type="text"
                                            class="this-form-control col-xs-12 col-md-12 date start "
                                            value="<?= (isset($_GET['dateCreationOne'])) ? $_GET['dateCreationOne'] : ''; ?>"
                                            placeholder="Choisir..." />
                                    </p>


                                    <p id="datepairCreation" style="display: none;">
                                        <label for="defaultFormControlInput" class="form-label">Début:</label>
                                        <br>
                                        <input name="dateDebutCreation" id="dateDebutCreation" readonly
                                            style="border: 1px solid black;" type="text"
                                            class="this-form-control col-xs-12 col-md-12 date start "
                                            value="<?= (isset($_GET['dateDebutCreation'])) ? $_GET['dateDebutCreation'] : ''; ?>"
                                            placeholder="Choisir..." />
                                        <input name="heureDebutCreation" id="heureDebutCreation"
                                            style="border: 1px solid black; display: none;" type="text"
                                            class="this-form-control col-md-offset-1 col-md-4 col-xs-offset-1 col-xs-5  time start "
                                            value="<?= (isset($_GET['heureDebutCreation'])) ? $_GET['heureDebutCreation'] : ''; ?>"
                                            placeholder="Choisir..." />
                                        <br><br>
                                        <label for="defaultFormControlInput" class="form-label">Fin:</label>
                                        <br>
                                        <input name="dateFinCreation" id="dateFinCreation" readonly
                                            style="border: 1px solid black;" type="text"
                                            class="this-form-control col-xs-12 col-md-12 date end "
                                            value="<?= (isset($_GET['dateFinCreation'])) ? $_GET['dateFinCreation'] : ''; ?>"
                                            placeholder="Choisir..." />
                                        <input name="heureFinCreation" id="heureFinCreation"
                                            style="border: 1px solid black; display: none;" type="text"
                                            class="this-form-control col-md-offset-1 col-md-4 col-xs-offset-1 col-xs-5 time end "
                                            value="<?= (isset($_GET['heureFinCreation'])) ? $_GET['heureFinCreation'] : ''; ?>"
                                            placeholder="Choisir..." />
                                        <hr>
                                    </p>

                                </fieldset>

                            </div>

                            <div class="col-md-4 col-xs-12">
                                <fieldset style="min-height: 200px;  background: #E1E0DE;">
                                    <legend style="width: 55%; font-size: 16px; font-weight: bold;"> &nbsp;Date de fin:
                                    </legend>

                                    <label>
                                        <span>Choisir: </span>
                                    </label>
                                    <Select name="dateFin" id="dateFin" class="form-control"
                                        onchange="dateFinSelect(this.value)"
                                        style="appearance: auto; border-bottom-left-radius: 0px; border-bottom-right-radius: 0px; box-shadow: 5px 5px 5px #0A1F44 ;">
                                        <option
                                            <?= (isset($_GET['dateFin']) && $_GET['dateFin'] == '') ? 'Selected' : ''; ?>
                                            value="">Tout</option>
                                        <option
                                            <?= (isset($_GET['dateFin']) && $_GET['dateFin'] == '0') ? 'Selected' : ''; ?>
                                            value="0">Aujourd'hui</option>
                                        <option
                                            <?= (isset($_GET['dateFin']) && $_GET['dateFin'] == '1') ? 'Selected' : ''; ?>
                                            value="1">A la date du</option>
                                        <option
                                            <?= (isset($_GET['dateFin']) && $_GET['dateFin'] == '2') ? 'Selected' : ''; ?>
                                            value="2">Personnaliser</option>
                                    </Select>

                                    <br>

                                    <p id="datepairFinOne" style="display: none;">
                                        <label for="defaultFormControlInput" class="form-label">Date:</label>
                                        <br>
                                        <input name="dateFinOne" id="dateFinOne" readonly
                                            style="border: 1px solid black;" type="text"
                                            class="this-form-control col-xs-12 col-md-12 date start "
                                            value="<?= (isset($_GET['dateFinOne'])) ? $_GET['dateFinOne'] : ''; ?>"
                                            placeholder="Choisir..." />

                                    </p>

                                    <p id="datepairFin" style="display: none;">
                                        <label for="defaultFormControlInput" class="form-label">Début:</label>
                                        <br>
                                        <input name="dateDebutFin" id="dateDebutFin" readonly
                                            style="border: 1px solid black;" type="text"
                                            class="this-form-control 12 col-md-12 date start "
                                            value="<?= (isset($_GET['dateDebutFin'])) ? $_GET['dateDebutFin'] : ''; ?>"
                                            placeholder="Choisir..." />
                                        <input name="heureDebutFin" id="heureDebutFin"
                                            style="border: 1px solid black; display: none;" type="text"
                                            class="this-form-control col-md-offset-1 col-md-4 col-xs-offset-1 col-xs-5  time start "
                                            value="<?= (isset($_GET['heureDebutFin'])) ? $_GET['heureDebutFin'] : ''; ?>"
                                            placeholder="Choisir..." />
                                        <br><br>
                                        <label for="defaultFormControlInput" class="form-label">Fin:</label>
                                        <br>
                                        <input name="dateFinFin" id="dateFinFin" readonly
                                            style="border: 1px solid black;" type="text"
                                            class="this-form-control col-xs-12 col-md-12 date end "
                                            value="<?= (isset($_GET['dateFinFin'])) ? $_GET['dateFinFin'] : ''; ?>"
                                            placeholder="Choisir..." />
                                        <input name="heureFinFin" id="heureFinFin"
                                            style="border: 1px solid black; display: none;" type="text"
                                            class="this-form-control col-md-offset-1 col-md-4 col-xs-offset-1 col-xs-5 time end "
                                            value="<?= (isset($_GET['heureFinFin'])) ? $_GET['heureFinFin'] : ''; ?>"
                                            placeholder="Choisir..." />
                                        <hr>
                                    </p>

                                </fieldset>
                            </div>

                            <div class="col-md-4 col-xs-12">
                                <fieldset style="min-height: 200px; background: #E1E0DE;">
                                    <legend style="width: 55%; font-size: 16px; font-weight: bold;"> &nbsp;Date de
                                        clôture:</legend>
                                    <label>
                                        <span>Choisir: </span>
                                    </label>
                                    <Select name="dateCloture" id="dateCloture" class="form-control"
                                        onchange="dateClotureSelect(this.value)"
                                        style="appearance: auto; border-bottom-left-radius: 0px; border-bottom-right-radius: 0px; box-shadow: 5px 5px 5px #0A1F44 ;">
                                        <option
                                            <?= (isset($_GET['dateCloture']) && $_GET['dateCloture'] == '') ? 'Selected' : ''; ?>
                                            value="">Tout</option>
                                        <option
                                            <?= (isset($_GET['dateCloture']) && $_GET['dateCloture'] == '0') ? 'Selected' : ''; ?>
                                            value="0">Aujourd'hui</option>
                                        <option
                                            <?= (isset($_GET['dateCloture']) && $_GET['dateCloture'] == '1') ? 'Selected' : ''; ?>
                                            value="1">A la date du</option>
                                        <option
                                            <?= (isset($_GET['dateCloture']) && $_GET['dateCloture'] == '2') ? 'Selected' : ''; ?>
                                            value="2">Personnaliser</option>
                                    </Select>

                                    <br>

                                    <p id="datepairClotureOne" style="display: none;">
                                        <label for="defaultFormControlInput" class="form-label">Date:</label>
                                        <br>
                                        <input name="dateClotureOne" id="dateClotureOne" readonly
                                            style="border: 1px solid black;" type="text"
                                            class="this-form-control col-xs-12 col-md-12 date start "
                                            value="<?= (isset($_GET['dateClotureOne'])) ? $_GET['dateClotureOne'] : ''; ?>"
                                            placeholder="Choisir..." />

                                    </p>

                                    <p id="datepairCloture" style="display: none;">
                                        <label for="defaultFormControlInput" class="form-label">Début:</label>
                                        <br>
                                        <input name="dateDebutCloture" id="dateDebutCloture" readonly
                                            style="border: 1px solid black;" type="text"
                                            class="this-form-control 12 col-md-12 date start "
                                            value="<?= (isset($_GET['dateDebutCloture'])) ? $_GET['dateDebutCloture'] : ''; ?>"
                                            placeholder="Choisir..." />
                                        <input name="heureDebutCloture" id="heureDebutCloture"
                                            style="border: 1px solid black; display: none;" type="text"
                                            class="this-form-control col-md-offset-1 col-md-4 col-xs-offset-1 col-xs-5  time start "
                                            value="<?= (isset($_GET['heureDebutCloture'])) ? $_GET['heureDebutCloture'] : ''; ?>"
                                            placeholder="Choisir..." />
                                        <br><br>
                                        <label for="defaultFormControlInput" class="form-label">Fin:</label>
                                        <br>
                                        <input name="dateFinCloture" id="dateFinCloture" readonly
                                            style="border: 1px solid black;" type="text"
                                            class="this-form-control col-xs-12 col-md-12 date end "
                                            value="<?= (isset($_GET['dateFinCloture'])) ? $_GET['dateFinCloture'] : ''; ?>"
                                            placeholder="Choisir..." />
                                        <input name="heureFinCloture" id="heureFinCloture"
                                            style="border: 1px solid black; display: none;" type="text"
                                            class="this-form-control col-md-offset-1 col-md-4 col-xs-offset-1 col-xs-5 time end "
                                            value="<?= (isset($_GET['heureFinCloture'])) ? $_GET['heureFinCloture'] : ''; ?>"
                                            placeholder="Choisir..." />
                                        <hr>
                                    </p>

                                </fieldset>
                            </div>

                            <div class="col-md-4 col-xs-12">
                                <fieldset style="min-height: 200px;  background: #E1E0DE;">
                                    <legend style="width: 60%; font-size: 16px; font-weight: bold;"> &nbsp;Numéro
                                        ticket:</legend>

                                    <label>
                                        <span>Choisir: </span>
                                    </label>
                                    <Select name="numeroTicket" id="numeroTicket" class="form-control"
                                        onchange="numeroTicketSelect(this.value)"
                                        style="appearance: auto; border-bottom-left-radius: 0px; border-bottom-right-radius: 0px; box-shadow: 5px 5px 5px #0A1F44 ;">
                                        <option
                                            <?= (isset($_GET['numeroTicket']) && $_GET['numeroTicket'] == '') ? 'Selected' : ''; ?>
                                            value="">Tout</option>
                                        <option
                                            <?= (isset($_GET['numeroTicket']) && $_GET['numeroTicket'] == '1') ? 'Selected' : ''; ?>
                                            value="1">Un numéro</option>
                                        <option
                                            <?= (isset($_GET['numeroTicket']) && $_GET['numeroTicket'] == '2') ? 'Selected' : ''; ?>
                                            value="2">Personnaliser</option>
                                    </Select>

                                    <br>

                                    <p id="numTicketOne" style="display: none;">
                                        <label for="defaultFormControlInput" class="form-label">N° :</label>
                                        <br>
                                        <input name="numeroTicketOne" id="numeroTicketOne"
                                            style="border: 1px solid black;" type="text"
                                            class="this-form-control col-xs-12 col-md-12 date start "
                                            value="<?= (isset($_GET['numeroTicketOne'])) ? $_GET['numeroTicketOne'] : ''; ?>"
                                            placeholder="TXXXXXX" />
                                    </p>


                                    <p id="numTicket" style="display: none;">
                                        <label for="defaultFormControlInput" class="form-label">N° début:</label>
                                        <br>
                                        <input name="numeroTicketDebut" id="numeroTicketDebut"
                                            style="border: 1px solid black;" type="text"
                                            class="this-form-control col-xs-12 col-md-12 date start "
                                            value="<?= (isset($_GET['numeroTicketDebut'])) ? $_GET['numeroTicketDebut'] : ''; ?>"
                                            placeholder="TXXXXXX" />

                                        <br><br>
                                        <label for="defaultFormControlInput" class="form-label">N° fin:</label>
                                        <br>
                                        <input name="numeroTicketFin" id="numeroTicketFin"
                                            style="border: 1px solid black;" type="text"
                                            class="this-form-control col-xs-12 col-md-12 date end "
                                            value="<?= (isset($_GET['numeroTicketFin'])) ? $_GET['numeroTicketFin'] : ''; ?>"
                                            placeholder="TXXXXXX" />

                                        <hr>
                                    </p>

                                </fieldset>

                            </div>

                            <div class="col-md-4 col-xs-12">
                                <fieldset style="min-height: 200px;  background: #E1E0DE;">
                                    <legend style="width: 35%; font-size: 16px; font-weight: bold;"> &nbsp;Clôturé par
                                    </legend>

                                    <label>
                                        <span>Choisir: </span>
                                    </label>

                                    <Select name="employeWbccColoture" placeholder="filtrer"
                                        class="form-control select3"
                                        style="appearance: auto; border-bottom-left-radius: 0px; border-bottom-right-radius: 0px; box-shadow: 5px 5px 5px #0A1F44 ;">
                                        <option
                                            <?= (isset($_GET['statut']) && $_GET['statut'] == '') ? 'Selected' : ''; ?>
                                            value="">Tout</option>
                                        <?php
                                        foreach ($data['listeEmploye'] as $line) {
                                        ?>
                                            <option
                                                <?= (isset($_GET['employeWbccColoture']) && $_GET['employeWbccColoture'] == $line->idContact) ? 'Selected' : ''; ?>
                                                value="<?= $line->idContact ?>">
                                                <?= $line->prenomContact . ' ' . $line->nomContact ?></option>
                                        <?php
                                        }
                                        ?>
                                    </Select>

                                    <br>

                                </fieldset>
                            </div>

                            <div class="col-md-4 col-xs-12">
                                <fieldset style="min-height: 200px;  background: #E1E0DE;">
                                    <legend style="width: 35%; font-size: 16px; font-weight: bold;"> &nbsp;Affecté à
                                    </legend>

                                    <label>
                                        <span>Choisir: </span>
                                    </label>

                                    <Select name="employeWbccAffect" placeholder="filtrer" class="form-control select3"
                                        style="appearance: auto; border-bottom-left-radius: 0px; border-bottom-right-radius: 0px; box-shadow: 5px 5px 5px #0A1F44 ;">
                                        <option
                                            <?= (isset($_GET['statut']) && $_GET['statut'] == '') ? 'Selected' : ''; ?>
                                            value="">Tout</option>
                                        <?php
                                        foreach ($data['listeEmploye'] as $line) {
                                        ?>
                                            <option
                                                <?= (isset($_GET['employeWbccAffect']) && $_GET['employeWbccAffect'] == $line->idContact) ? 'Selected' : ''; ?>
                                                value="<?= $line->idContact ?>">
                                                <?= $line->prenomContact . ' ' . $line->nomContact ?></option>
                                        <?php
                                        }
                                        ?>
                                    </Select>
                                </fieldset>
                            </div>

                            <div class="col-md-12 col-xs-12">

                                <br>
                                <button type="button" onclick="submitFormListe()" class="btn btn-primary form-control"
                                    style="margin-top: 20px; border-radius: 0px; background: #0A1F44 ;">FILTRER</button>
                                <br><br>
                            </div>
                        </div>



                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<section id="tabs" class="project-tab">
    <div class="" style="padding: 0px;">
        <div class="row">
            <div class="col-md-12">
                <nav>
                    <div class="nav nav-tabs nav-fill" id="nav-tab" role="tablist">
                        <a class="nav-item nav-link active" id="nav-non-traite-tab" data-toggle="tab"
                            href="#nav-non-traite" role="tab" aria-controls="nav-non-traite" aria-selected="true">
                            <div>
                                Non traités
                            </div>
                        </a>
                        <a class="nav-item nav-link" id="nav-demande-cloture-tab" data-toggle="tab"
                            href="#nav-demande-cloture" role="tab" aria-controls="nav-demande-cloture"
                            aria-selected="false">
                            <div>
                                Traités
                            </div>
                        </a>
                        <a class="nav-item nav-link" id="nav-demande-cloture-noreply-tab" data-toggle="tab"
                            href="#nav-demande-cloture-noreply" role="tab" aria-controls="nav-demande-cloture-noreply"
                            aria-selected="false">
                            <div>
                                Traités noreply
                            </div>
                        </a>
                        <a class="nav-item nav-link" id="nav-cloture-tab" data-toggle="tab" href="#nav-cloture"
                            role="tab" aria-controls="nav-cloture" aria-selected="false">
                            <div>
                                Clôturés
                            </div>
                        </a>

                        <?php
                        if (isset($NeverGiveUp)) {
                        ?>
                            <a class="nav-item nav-link" id="nav-affect-tab" data-toggle="tab" href="#nav-affect" role="tab"
                                aria-controls="nav-affect" aria-selected="false">
                                <div>
                                    Affectés
                                </div>
                            </a>
                        <?php
                        }
                        ?>
                    </div>
                </nav>
                <div class="tab-content" id="nav-tabContent" style="padding: 0px;">
                    <div class="tab-pane fade show active" id="nav-non-traite" role="tabpanel"
                        aria-labelledby="nav-non-traite-tab" style="background: white; padding: 10px;">
                        <div class="table-responsive">
                            <div class="card shadow mb-4">
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <div id="placeListTicketNonTraite">
                                            <div style="text-align: center;">
                                                <img src="<?= URLROOT ?>/public/images/loader-image.gif" alt
                                                    class="rounded-circle" style="width: 100px;" />
                                                <br><br>
                                                <p style="color: red; font-weight: bold;">
                                                    Chargement du tableau en cours...
                                                </p>
                                            </div>
                                        </div>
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
                                        <div id="placeListTicketTraite">
                                            <div style="text-align: center;">
                                                <img src="<?= URLROOT ?>/public/images/loader-image.gif" alt
                                                    class="rounded-circle" style="width: 100px;" />
                                                <br><br>
                                                <p style="color: red; font-weight: bold;">
                                                    Chargement du tableau en cours...
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="nav-demande-cloture-noreply" role="tabpanel"
                        aria-labelledby="nav-demande-cloture-noreply-tab" style="background: white; padding: 10px;">
                        <div class="table-responsive">
                            <div class="card shadow mb-4">
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <div id="placeListTicketTraiteNoreply">
                                            <div style="text-align: center;">
                                                <img src="<?= URLROOT ?>/public/images/loader-image.gif" alt
                                                    class="rounded-circle" style="width: 100px;" />
                                                <br><br>
                                                <p style="color: red; font-weight: bold;">
                                                    Chargement du tableau en cours...
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="nav-cloture" role="tabpanel" aria-labelledby="nav-cloture-tab"
                        style="background: white; padding: 10px;">
                        <div class="table-responsive">
                            <div class="card shadow mb-4">
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <div id="placeListTicketCloture">
                                            <div style="text-align: center;">
                                                <img src="<?= URLROOT ?>/public/images/loader-image.gif" alt
                                                    class="rounded-circle" style="width: 100px;" />
                                                <br><br>
                                                <p style="color: red; font-weight: bold;">
                                                    Chargement du tableau en cours...
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php
                    if (isset($NeverGiveUp)) {
                    ?>
                        <div class="tab-pane fade" id="nav-affect" role="tabpanel" aria-labelledby="nav-affect-tab"
                            style="background: white; padding: 10px;">
                            <div class="table-responsive">
                                <div class="card shadow mb-4">
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <div id="placeListTicketAffecte">
                                                <div style="text-align: center;">
                                                    <img src="<?= URLROOT ?>/public/images/loader-image.gif" alt
                                                        class="rounded-circle" style="width: 100px;" />
                                                    <br><br>
                                                    <p style="color: red; font-weight: bold;">
                                                        Chargement du tableau en cours...
                                                    </p>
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
</section>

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
    function submitFormListe() {
        personaliseNumTicketChange();
        document.getElementById('form-filtre-list').submit();
    }

    function personaliseNumTicketChange() {

        el1 = document.getElementById('numeroTicketDebut');
        el2 = document.getElementById('numeroTicketFin');

        if (el1.value == '') {
            el1.value = el2.value;
        } else if (el2.value == '') {
            el2.value = el1.value;
        } else if (el1.value > el2.value) {
            let tempon = el2.value;
            el2.value = el1.value;
            el1.value = tempon;
        } else if (el1.value > el2.value) {
            let tempon = el2.value;
            el2.value = el1.value;
            el1.value = tempon;
        }

    }

    function loadListTicket() {

        var item = '';
        var userRole = '<?= $_SESSION["nomUser"]->role ?>';
        var idContact = '<?= $_SESSION["nomUser"]->idContactF ?>';
        var idUtilisateur = '<?= $_SESSION["nomUser"]->idUtilisateur ?>';
        //console.log(idUtilisateur);

        /************ Début date création *********** */

        <?php
        $dateCreation = isset($_GET['dateCreation']) ? $_GET['dateCreation'] : '';
        $dateCreationOne = isset($_GET['dateCreationOne']) ? $_GET['dateCreationOne'] : '';
        if ($dateCreationOne != '') {
            $date = explode('-', $dateCreationOne);
            $dateCreationOne = $date[2] . '-' . $date[1] . '-' . $date[0];
        }
        ?>
        var dateCreation = '<?= $dateCreation ?>';
        var dateCreationOne = '<?= $dateCreationOne ?>';

        <?php
        $dateDebutCreation = isset($_GET['dateDebutCreation']) ? $_GET['dateDebutCreation'] : '';
        $heureDebutCreation = isset($_GET['heureDebutCreation']) ? $_GET['heureDebutCreation'] : '';
        if ($dateDebutCreation != '') {
            $date = explode('-', $dateDebutCreation);
            $dateDebutCreation = $date[2] . '-' . $date[1] . '-' . $date[0];
            $dateDebutCreation .= ($heureDebutCreation != '') ? ' ' . $heureDebutCreation . '00' : ' 00:00:00';
        }
        ?>
        var dateDebutCreation = '<?= $dateDebutCreation ?>';
        var heureDebutCreation = '<?= $heureDebutCreation ?>';

        <?php
        $dateFinCreation = isset($_GET['dateFinCreation']) ? $_GET['dateFinCreation'] : '';
        $heureFinCreation = isset($_GET['heureFinCreation']) ? $_GET['heureFinCreation'] : '';
        if ($dateFinCreation != '') {
            $date = explode('-', $dateFinCreation);
            $dateFinCreation = $date[2] . '-' . $date[1] . '-' . $date[0];
            $dateFinCreation .= ($heureFinCreation != '') ? ' ' . $heureFinCreation . '00' : ' 23:59:59';
        }
        ?>
        var dateFinCreation = '<?= $dateFinCreation ?>';
        var heureFinCreation = '<?= $heureFinCreation ?>';

        /************ Fin date création *********** */

        /************ Début date clôture *********** */

        <?php
        $dateCloture = isset($_GET['dateCloture']) ? $_GET['dateCloture'] : '';
        $dateClotureOne = isset($_GET['dateClotureOne']) ? $_GET['dateClotureOne'] : '';
        if ($dateClotureOne != '') {
            $date = explode('-', $dateClotureOne);
            $dateClotureOne = $date[2] . '-' . $date[1] . '-' . $date[0];
        }
        ?>
        var dateCloture = '<?= $dateCloture ?>';
        var dateClotureOne = '<?= $dateClotureOne ?>';

        <?php
        $dateDebutCloture = isset($_GET['dateDebutCloture']) ? $_GET['dateDebutCloture'] : '';
        $heureDebutCloture = isset($_GET['heureDebutCloture']) ? $_GET['heureDebutCloture'] : '';
        if ($dateDebutCloture != '') {
            $date = explode('-', $dateDebutCloture);
            $dateDebutCloture = $date[2] . '-' . $date[1] . '-' . $date[0];
            $dateDebutCloture .= ($heureDebutCloture != '') ? ' ' . $heureDebutCloture . '00' : ' 00:00:00';
        }
        ?>
        var dateDebutCloture = '<?= $dateDebutCloture ?>';
        var heureDebutCloture = '<?= $heureDebutCloture ?>';

        <?php
        $dateFinCloture = isset($_GET['dateFinCloture']) ? $_GET['dateFinCloture'] : '';
        $heureFinCloture = isset($_GET['heureFinCloture']) ? $_GET['heureFinCloture'] : '';
        if ($dateFinCloture != '') {
            $date = explode('-', $dateFinCloture);
            $dateFinCloture = $date[2] . '-' . $date[1] . '-' . $date[0];
            $dateFinCloture .= ($heureFinCloture != '') ? ' ' . $heureFinCloture . '00' : ' 23:59:59';
        }
        ?>
        var dateFinCloture = '<?= $dateFinCloture ?>';
        var heureFinCloture = '<?= $heureFinCloture ?>';

        /************ Fin date clôture *********** */

        /************ Début date début *********** */
        <?php
        $dateDebut = isset($_GET['dateDebut']) ? $_GET['dateDebut'] : '';
        $dateDebutOne = isset($_GET['dateDebutOne']) ? $_GET['dateDebutOne'] : '';
        if ($dateDebutOne != '') {
            $date = explode('-', $dateDebutOne);
            $dateDebutOne = $date[2] . '-' . $date[1] . '-' . $date[0];
        }
        ?>
        var dateDebut = '<?= $dateDebut ?>';
        var dateDebutOne = '<?= $dateDebutOne ?>';
        <?php
        $dateDebutDebut = isset($_GET['dateDebutDebut']) ? $_GET['dateDebutDebut'] : '';
        $heureDebutDebut = isset($_GET['heureDebutDebut']) ? $_GET['heureDebutDebut'] : '';
        if ($dateDebutDebut != '') {
            $date = explode('-', $dateDebutDebut);
            $dateDebutDebut = $date[2] . '-' . $date[1] . '-' . $date[0];
            $dateDebutDebut .= ($heureDebutDebut != '') ? ' ' . $heureDebutDebut . '00' : ' 00:00:00';
        }
        ?>
        var dateDebutDebut = '<?= $dateDebutDebut ?>';
        var heureDebutDebut = '<?= $heureDebutDebut ?>';

        <?php
        $dateFinDebut = isset($_GET['dateFinDebut']) ? $_GET['dateFinDebut'] : '';
        $heureFinDebut = isset($_GET['heureFinDebut']) ? $_GET['heureFinDebut'] : '';
        if ($dateFinDebut != '') {
            $date = explode('-', $dateFinDebut);
            $dateFinDebut = $date[2] . '-' . $date[1] . '-' . $date[0];
            $dateFinDebut .= ($heureFinDebut != '') ? ' ' . $heureFinDebut . '00' : ' 23:59:59';
        }
        ?>
        var dateFinDebut = '<?= $dateFinDebut ?>';
        var heureFinDebut = '<?= $heureFinDebut ?>';

        /************ Fin date début *********** */

        /************ Début date fin *********** */

        <?php
        $dateFin = isset($_GET['dateFin']) ? $_GET['dateFin'] : '';
        $dateFinOne = isset($_GET['dateFinOne']) ? $_GET['dateFinOne'] : '';
        if ($dateFinOne != '') {
            $date = explode('-', $dateFinOne);
            $dateFinOne = $date[2] . '-' . $date[1] . '-' . $date[0];
        }
        ?>
        var dateFin = '<?= $dateFin ?>';
        var dateFinOne = '<?= $dateFinOne ?>';
        <?php
        $dateDebutFin = isset($_GET['dateDebutFin']) ? $_GET['dateDebutFin'] : '';
        $heureDebutFin = isset($_GET['heureDebutFin']) ? $_GET['heureDebutFin'] : '';
        if ($dateDebutFin != '') {
            $date = explode('-', $dateDebutFin);
            $dateDebutFin = $date[2] . '-' . $date[1] . '-' . $date[0];
            $dateDebutFin .= ($heureDebutFin != '') ? ' ' . $heureDebutFin . '00' : ' 00:00:00';
        }
        ?>
        var dateDebutFin = '<?= $dateDebutFin ?>';
        var heureDebutFin = '<?= $heureDebutFin ?>';

        <?php
        $dateFinFin = isset($_GET['dateFinFin']) ? $_GET['dateFinFin'] : '';
        $heureFinFin = isset($_GET['heureFinFin']) ? $_GET['heureFinFin'] : '';
        if ($dateFinFin != '') {
            $date = explode('-', $dateFinFin);
            $dateFinFin = $date[2] . '-' . $date[1] . '-' . $date[0];
            $dateFinFin .= ($heureFinFin != '') ? ' ' . $heureFinFin . '00' : ' 23:59:59';
        }
        ?>
        var dateFinFin = '<?= $dateFinFin ?>';
        var heureFinFin = '<?= $heureFinFin ?>';

        /************ Fin date fin *********** */

        /************ Début numéro ticket *********** */

        <?php
        $numeroTicket = isset($_GET['numeroTicket']) ? $_GET['numeroTicket'] : '';
        $numeroTicketOne = isset($_GET['numeroTicketOne']) ? $_GET['numeroTicketOne'] : '';
        $numeroTicketDebut = isset($_GET['numeroTicketDebut']) ? $_GET['numeroTicketDebut'] : '';
        $numeroTicketFin = isset($_GET['numeroTicketFin']) ? $_GET['numeroTicketFin'] : '';
        ?>
        var numeroTicket = '<?= $numeroTicket ?>';
        var numeroTicketOne = '<?= $numeroTicketOne ?>';
        var numeroTicketDebut = '<?= $numeroTicketDebut ?>';
        var numeroTicketFin = '<?= $numeroTicketFin ?>';



        /************ Fin numéro ticket *********** */

        <?php
        $statut = isset($_GET['statut']) ? $_GET['statut'] : '';
        $categorie = isset($_GET['categorie']) ? $_GET['categorie'] : '';
        $depasse = isset($_GET['depasse']) ? $_GET['depasse'] : 0;
        $traitement = isset($_GET['traitement']) ? $_GET['traitement'] : '';
        $employeWbccColoture = isset($_GET['employeWbccColoture']) ? $_GET['employeWbccColoture'] : '';
        $employeWbccDemClo = isset($_GET['employeWbccDemClo']) ? $_GET['employeWbccDemClo'] : '';
        ?>

        var statut = '<?= $statut ?>';
        var categorie = '<?= $categorie ?>';
        var depasse = '<?= $depasse ?>';
        var traitement = '<?= $traitement ?>';
        var employeWbccColoture = '<?= $employeWbccColoture ?>';
        var employeWbccDemClo = '<?= $employeWbccDemClo ?>';

        /******** NOUVELLES VARIABLES AJOUTEES DEPUIS GESTION PAR SITE ******/
        var groupe = '<?= $groupe ?>';
        var idSite = '<?= 0 ?>';

        $.ajax({
            url: '<?= URLROOT . '/public/json/crm/ticket.php?action=listTicketNontraite' ?>',
            method: 'GET',
            dataType: 'JSON',
            data: {
                item: item,
                userRole: userRole,
                idContact: idContact,
                dateCreation: dateCreation,
                dateCreationOne: dateCreationOne,
                dateDebutCreation: dateDebutCreation,
                dateFinCreation: dateFinCreation,
                dateCloture: dateCloture,
                dateClotureOne: dateClotureOne,
                dateDebutCloture: dateDebutCloture,
                dateFinCloture: dateFinCloture,
                dateDebut: dateDebut,
                dateDebutOne: dateDebutOne,
                dateDebutDebut: dateDebutDebut,
                dateFinDebut: dateFinDebut,
                dateFin: dateFin,
                dateFinOne: dateFinOne,
                dateDebutFin: dateDebutFin,
                dateFinFin: dateFinFin,
                statut: statut,
                categorie: categorie,
                traitement: traitement,
                employeWbccColoture: employeWbccColoture,
                employeWbccDemClo: employeWbccDemClo,
                groupe: groupe,
                idSite: idSite,
                idUtilisateur: idUtilisateur,
                numeroTicket: numeroTicket,
                numeroTicketOne: numeroTicketOne,
                numeroTicketDebut: numeroTicketDebut,
                numeroTicketFin: numeroTicketFin,
            },
            success: function(response) {
                // const obj = JSON.parse(response);
                console.log("success");
                // console.log(response);
                $("#list-ticket-non-traite").remove();
                var maNouvelleTableListTicket = response;
                var placeListTicketNonTraite = document.getElementById('placeListTicketNonTraite');
                placeListTicketNonTraite.innerHTML = maNouvelleTableListTicket;
                $('#list-ticket-non-traite').DataTable({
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
            error: function(response) {
                // const obj = JSON.parse(response);
                console.log("error");
                console.log(response);
            }
        });

        $.ajax({
            url: '<?= URLROOT . '/public/json/crm/ticket.php?action=listTicketTraite' ?>',
            method: 'GET',
            data: {
                item: item,
                userRole: userRole,
                idContact: idContact,
                dateCreation: dateCreation,
                dateCreationOne: dateCreationOne,
                dateDebutCreation: dateDebutCreation,
                dateFinCreation: dateFinCreation,
                dateCloture: dateCloture,
                dateClotureOne: dateClotureOne,
                dateDebutCloture: dateDebutCloture,
                dateFinCloture: dateFinCloture,
                dateDebut: dateDebut,
                dateDebutOne: dateDebutOne,
                dateDebutDebut: dateDebutDebut,
                dateFinDebut: dateFinDebut,
                dateFin: dateFin,
                dateFinOne: dateFinOne,
                dateDebutFin: dateDebutFin,
                dateFinFin: dateFinFin,
                statut: statut,
                categorie: categorie,
                traitement: traitement,
                employeWbccColoture: employeWbccColoture,
                employeWbccDemClo: employeWbccDemClo,
                groupe: groupe,
                idSite: idSite,
                idUtilisateur: idUtilisateur,
                numeroTicket: numeroTicket,
                numeroTicketOne: numeroTicketOne,
                numeroTicketDebut: numeroTicketDebut,
                numeroTicketFin: numeroTicketFin,
            },
            success: function(response) {
                const obj = JSON.parse(response);
                $("#list-ticket-traite").remove();
                var maNouvelleTableListTicket = obj;
                var placeListTicketTraite = document.getElementById('placeListTicketTraite');
                placeListTicketTraite.innerHTML = maNouvelleTableListTicket;
                $('#list-ticket-traite').DataTable({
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

        $.ajax({
            url: '<?= URLROOT . '/public/json/crm/ticket.php?action=listTicketTraiteNoreply' ?>',
            method: 'GET',
            data: {
                item: item,
                userRole: userRole,
                idContact: idContact,
                dateCreation: dateCreation,
                dateCreationOne: dateCreationOne,
                dateDebutCreation: dateDebutCreation,
                dateFinCreation: dateFinCreation,
                dateCloture: dateCloture,
                dateClotureOne: dateClotureOne,
                dateDebutCloture: dateDebutCloture,
                dateFinCloture: dateFinCloture,
                dateDebut: dateDebut,
                dateDebutOne: dateDebutOne,
                dateDebutDebut: dateDebutDebut,
                dateFinDebut: dateFinDebut,
                dateFin: dateFin,
                dateFinOne: dateFinOne,
                dateDebutFin: dateDebutFin,
                dateFinFin: dateFinFin,
                statut: statut,
                categorie: categorie,
                traitement: traitement,
                employeWbccColoture: employeWbccColoture,
                employeWbccDemClo: employeWbccDemClo,
                groupe: groupe,
                idSite: idSite,
                idUtilisateur: idUtilisateur,
                numeroTicket: numeroTicket,
                numeroTicketOne: numeroTicketOne,
                numeroTicketDebut: numeroTicketDebut,
                numeroTicketFin: numeroTicketFin,
            },
            success: function(response) {
                const obj = JSON.parse(response);
                $("#list-ticket-traite-noreply").remove();
                var maNouvelleTableListTicket = obj;
                var placeListTicketTraiteNoreply = document.getElementById('placeListTicketTraiteNoreply');
                placeListTicketTraiteNoreply.innerHTML = maNouvelleTableListTicket;
                $('#list-ticket-traite-noreply').DataTable({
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

        $.ajax({
            url: '<?= URLROOT . '/public/json/crm/ticket.php?action=listTicketCloture' ?>',
            method: 'GET',
            data: {
                item: item,
                userRole: userRole,
                idContact: idContact,
                dateCreation: dateCreation,
                dateCreationOne: dateCreationOne,
                dateDebutCreation: dateDebutCreation,
                dateFinCreation: dateFinCreation,
                dateCloture: dateCloture,
                dateClotureOne: dateClotureOne,
                dateDebutCloture: dateDebutCloture,
                dateFinCloture: dateFinCloture,
                dateDebut: dateDebut,
                dateDebutOne: dateDebutOne,
                dateDebutDebut: dateDebutDebut,
                dateFinDebut: dateFinDebut,
                dateFin: dateFin,
                dateFinOne: dateFinOne,
                dateDebutFin: dateDebutFin,
                dateFinFin: dateFinFin,
                statut: statut,
                categorie: categorie,
                traitement: traitement,
                employeWbccColoture: employeWbccColoture,
                employeWbccDemClo: employeWbccDemClo,
                groupe: groupe,
                idSite: idSite,
                idUtilisateur: idUtilisateur,
                numeroTicket: numeroTicket,
                numeroTicketOne: numeroTicketOne,
                numeroTicketDebut: numeroTicketDebut,
                numeroTicketFin: numeroTicketFin,
            },
            success: function(response) {
                const obj = JSON.parse(response);
                $("#list-ticket-cloture").remove();
                var maNouvelleTableListTicket = obj;
                var placeListTicketCloture = document.getElementById('placeListTicketCloture');
                placeListTicketCloture.innerHTML = maNouvelleTableListTicket;
                $('#list-ticket-cloture').DataTable({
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

        /*$.ajax({
            url: '<?= URLROOT . '/public/json/crm/ticket.php?action=listTicketAffecte' ?>',
            method: 'GET',
            data: {
                item : item ,
                userRole : userRole ,
                idContact : idContact ,
                dateCreation : dateCreation ,
                dateCreationOne : dateCreationOne ,
                dateDebutCreation : dateDebutCreation ,
                dateFinCreation : dateFinCreation ,
                dateCloture : dateCloture ,
                dateClotureOne : dateClotureOne ,
                dateDebutCloture : dateDebutCloture ,
                dateFinCloture : dateFinCloture ,
                dateDebut : dateDebut ,
                dateDebutOne : dateDebutOne ,
                dateDebutDebut : dateDebutDebut ,
                dateFinDebut : dateFinDebut ,
                dateFin : dateFin,
                dateFinOne : dateFinOne ,
                dateDebutFin : dateDebutFin ,
                dateFinFin : dateFinFin,
                statut : statut ,
                categorie : categorie ,
                traitement : traitement,
                employeWbccColoture : employeWbccColoture,
                employeWbccDemClo : employeWbccDemClo,
                groupe: groupe,
                idSite:idSite,
                idUtilisateur:idUtilisateur,
                numeroTicket : numeroTicket,
                numeroTicketOne : numeroTicketOne,
                numeroTicketDebut : numeroTicketDebut,
                numeroTicketFin : numeroTicketFin,
            },
            success: function(response){
                const obj = JSON.parse(response);
                $("#list-ticket-affect").remove(); 
                var maNouvelleTableListTicket=obj;
                var placeListTicketAffecte = document.getElementById('placeListTicketAffecte');
                placeListTicketAffecte.innerHTML=maNouvelleTableListTicket;
                $('#list-ticket-affect').DataTable({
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
        });*/

    }

    function numeroTicketSelect(val) {

        if (val == 2) {
            var el = document.getElementById('numTicket');
            el.style.display = 'block';

            var el2 = document.getElementById('numTicketOne');
            el2.style.display = 'none';
        } else if (val == 1) {
            var el = document.getElementById('numTicketOne');
            el.style.display = 'block';

            var el1 = document.getElementById('numTicket');
            el1.style.display = 'none';
        } else {
            var el1 = document.getElementById('numTicket');
            el1.style.display = 'none';

            var el2 = document.getElementById('numTicketOne');
            el2.style.display = 'none';
        }

    }

    function dateCreationSelect(val) {

        if (val == 2) {
            var el = document.getElementById('datepairCreation');
            el.style.display = 'block';

            var el2 = document.getElementById('datepairCreationOne');
            el2.style.display = 'none';
        } else if (val == 1) {
            var el = document.getElementById('datepairCreationOne');
            el.style.display = 'block';

            var el1 = document.getElementById('datepairCreation');
            el1.style.display = 'none';
        } else {
            var el1 = document.getElementById('datepairCreation');
            el1.style.display = 'none';

            var el2 = document.getElementById('datepairCreationOne');
            el2.style.display = 'none';
        }

    }

    function dateClotureSelect(val) {
        if (val == 2) {
            var el = document.getElementById('datepairCloture');
            el.style.display = 'block';

            var el2 = document.getElementById('datepairClotureOne');
            el2.style.display = 'none';
        } else if (val == 1) {
            var el = document.getElementById('datepairClotureOne');
            el.style.display = 'block';

            var el1 = document.getElementById('datepairCloture');
            el1.style.display = 'none';
        } else {
            var el1 = document.getElementById('datepairCloture');
            el1.style.display = 'none';

            var el2 = document.getElementById('datepairClotureOne');
            el2.style.display = 'none';
        }

    }

    function dateDebutSelect(val) {
        if (val == 2) {
            var el = document.getElementById('datepairDebut');
            el.style.display = 'block';

            var el2 = document.getElementById('datepairDebutOne');
            el2.style.display = 'none';
        } else if (val == 1) {
            var el = document.getElementById('datepairDebutOne');
            el.style.display = 'block';

            var el1 = document.getElementById('datepairDebut');
            el1.style.display = 'none';
        } else {
            var el1 = document.getElementById('datepairDebut');
            el1.style.display = 'none';

            var el2 = document.getElementById('datepairDebutOne');
            el2.style.display = 'none';
        }

    }

    function dateFinSelect(val) {
        if (val == 2) {
            var el = document.getElementById('datepairFin');
            el.style.display = 'block';

            var el2 = document.getElementById('datepairFinOne');
            el2.style.display = 'none';
        } else if (val == 1) {
            var el = document.getElementById('datepairFinOne');
            el.style.display = 'block';

            var el1 = document.getElementById('datepairFin');
            el1.style.display = 'none';
        } else {
            var el1 = document.getElementById('datepairFin');
            el1.style.display = 'none';

            var el2 = document.getElementById('datepairFinOne');
            el2.style.display = 'none';
        }

    }

    $(document).ready(function() {
        var numeroTicket = document.getElementById('numeroTicket').value;
        var dateCreation = document.getElementById('dateCreation').value;
        var dateCloture = document.getElementById('dateCloture').value;
        //var dateDebut=document.getElementById('dateDebut').value;
        var dateFin = document.getElementById('dateFin').value;
        numeroTicketSelect(numeroTicket);
        dateCreationSelect(dateCreation);
        dateClotureSelect(dateCloture);
        //dateDebutSelect(dateDebut);
        dateFinSelect(dateFin);
        $('.select3').select2();
        loadListTicket();

        $('#datepairCreation .time').timepicker({
            'showDuration': true,
            'timeFormat': 'H:i',
            'step': 1,
            'disableTextInput': false,
            'lang': {
                am: "am",
                pm: "pm",
                AM: "AM",
                PM: "PM",
                decimal: ".",
                mins: "min",
                hr: "h",
                hrs: "h"
            },
        });

        $('#datepairCreation .date').datepicker({
            'format': 'dd-mm-yyyy',
            'autoclose': true,
            'endDate': '<?= date('d-m-Y') ?>',
            'weekStart': 1,

        });


        $('#datepairCreationOne .date').datepicker({
            'format': 'dd-mm-yyyy',
            'autoclose': true,
            'endDate': '<?= date('d-m-Y') ?>',
            'weekStart': 1,

        });

        var basicExampleEl = document.getElementById('datepairCreation');
        var datepair = new Datepair(basicExampleEl);


        $('#datepairCloture .time').timepicker({
            'showDuration': true,
            'timeFormat': 'H:i',
            'step': 1,
            'disableTextInput': false,
            'lang': {
                am: "am",
                pm: "pm",
                AM: "AM",
                PM: "PM",
                decimal: ".",
                mins: "min",
                hr: "h",
                hrs: "h"
            },
        });

        $('#datepairCloture .date').datepicker({
            'format': 'dd-mm-yyyy',
            'autoclose': true,
            'endDate': '<?= date('d-m-Y') ?>',
            'weekStart': 1,

        });

        $('#datepairClotureOne .date').datepicker({
            'format': 'dd-mm-yyyy',
            'autoclose': true,
            'endDate': '<?= date('d-m-Y') ?>',
            'weekStart': 1,

        });

        basicExampleEl = document.getElementById('datepairCloture');
        datepair = new Datepair(basicExampleEl);

        $('#datepairFin .time').timepicker({
            'showDuration': true,
            'timeFormat': 'H:i',
            'step': 1,
            'disableTextInput': false,
            'lang': {
                am: "am",
                pm: "pm",
                AM: "AM",
                PM: "PM",
                decimal: ".",
                mins: "min",
                hr: "h",
                hrs: "h"
            },
        });

        $('#datepairFin .date').datepicker({
            'format': 'dd-mm-yyyy',
            'autoclose': true,
            'weekStart': 1,

        });

        $('#datepairFinOne .date').datepicker({
            'format': 'dd-mm-yyyy',
            'autoclose': true,
            'weekStart': 1,

        });

        basicExampleEl = document.getElementById('datepairFin');
        datepair = new Datepair(basicExampleEl);

    });
</script>