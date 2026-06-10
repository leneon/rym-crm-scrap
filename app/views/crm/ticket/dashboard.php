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

<?php
$dateDebut = explode(' ', $dateDebAstrente)[0];
$dateDebut = explode('-', $dateDebut)[2] . '-' . explode('-', $dateDebut)[1] . '-' . explode('-', $dateDebut)[0];
$heureDebut = explode(' ', $dateDebAstrente)[1];
$dateHeureDebut = $dateDebut . ' à ' . $heureDebut;

$dateFin = explode(' ', $dateFinAstrente)[0];
$dateFin = explode('-', $dateFin)[2] . '-' . explode('-', $dateFin)[1] . '-' . explode('-', $dateFin)[0];
$heureFin = explode(' ', $dateFinAstrente)[1];
$dateHeureFin = $dateFin . ' à ' . $heureFin;
?>

<!-- ======= Avantages Section ======= -->
<div class="section-title">
    <h2> <button onclick="location.href='<?= URLROOT ?>/Ticket2/index'">
            <i class="fas fa-fw fa-arrow-left" style="color: #0A1F44 "></i>
        </button><span><i class="fas fa-fw fa-envelope" style="color: #0A1F44 "></i></span> Tableau de bord
    </h2>
</div>
<a href="<?= URLROOT . '/Ticket2/liste/' ?>" style="background: #0A1F44 ;" class="btn btn-primary"
    title="Ticket précédent"><i class='fas fa-angle-double-left'></i>
    Aller à Liste tickets
</a>
&nbsp;&nbsp;&nbsp;&nbsp;
<a href="<?= URLROOT . '/Ticket2/calendrier' ?>" style="background: #0A1F44 ;" class="btn btn-primary"
    title="Ticket précédent"><i class='fas fa-angle-double-left'></i>
    Calendrier des astreintes
</a>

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
                    <form method="GET" action="<?= linkTo('Ticket2', 'dashboard') ?>"
                        style="border: none; margin: 0px !important; padding: 0px !important; margin: auto;">
                        <div class="row" style="width: 100%;  margin: auto;">

                            <fieldset style="min-height: 200px;  background: #E1E0DE;">
                                <legend
                                    style="width: 15%; font-size: 16px; font-weight: bold; color: red; background: white; border: 2px solid #E1E0DE; text-align: center;">
                                    &nbsp; <span>1-</span> Emails et tickets:</legend>
                                <div class="row">
                                    <div class="col-md-4 col-xs-12">
                                        <fieldset style="min-height: 200px;  background: #E1E0DE;">
                                            <legend
                                                style="background: white; width: 50%; font-size: 16px; font-weight: bold;">
                                                &nbsp;<span style="color: red;">1.1-</span> Date astreinte:</legend>

                                            <label>
                                                <span>Choisir: </span>
                                            </label>
                                            <Select name="dateAstreinte" id="dateAstreinte" class="form-control"
                                                onchange="dateAstreinteSelect(this.value)"
                                                style="appearance: auto; border-bottom-left-radius: 0px; border-bottom-right-radius: 0px; box-shadow: 5px 5px 5px #0A1F44 ;">
                                                <?php
                                                if (isset($NeverGiveUp)) {
                                                ?>
                                                    <option
                                                        <?= (isset($_GET['dateAstreinte']) && $_GET['dateAstreinte'] == '') ? 'Selected' : ''; ?>
                                                        value="">Tout</option>
                                                <?php
                                                }
                                                ?>
                                                <option
                                                    <?= (isset($_GET['dateAstreinte']) && $_GET['dateAstreinte'] == '0') || ! isset($_GET['dateAstreinte']) ? 'Selected' : ''; ?>
                                                    value="0">Aujourd'hui</option>
                                                <option
                                                    <?= (isset($_GET['dateAstreinte']) && $_GET['dateAstreinte'] == '1') ? 'Selected' : ''; ?>
                                                    value="1">A la date du</option>
                                                <option
                                                    <?= (isset($_GET['dateAstreinte']) && $_GET['dateAstreinte'] == '2') ? 'Selected' : ''; ?>
                                                    value="2">Personnaliser</option>
                                            </Select>

                                            <br>

                                            <p id="datepairAstreinteOne" style="display: none;">
                                                <label for="defaultFormControlInput" class="form-label">Date:</label>
                                                <br>
                                                <input name="dateAstreinteOne" id="dateAstreinteOne" readonly
                                                    style="border: 1px solid black;" type="text"
                                                    class="this-form-control col-xs-12 col-md-12 date start "
                                                    value="<?= (isset($_GET['dateAstreinteOne'])) ? $_GET['dateAstreinteOne'] : ''; ?>"
                                                    placeholder="Choisir..." />
                                            </p>


                                            <p id="datepairAstreinte" style="display: none;">
                                                <label for="defaultFormControlInput" class="form-label">Début:</label>
                                                <br>
                                                <input name="dateDebutAstreinte" id="dateDebutAstreinte" readonly
                                                    style="border: 1px solid black;" type="text"
                                                    class="this-form-control col-xs-12 col-md-12 date start "
                                                    value="<?= (isset($_GET['dateDebutAstreinte'])) ? $_GET['dateDebutAstreinte'] : ''; ?>"
                                                    placeholder="Choisir..." />
                                                <input name="heureDebutAstreinte" id="heureDebutAstreinte"
                                                    style="border: 1px solid black; display: none;" type="text"
                                                    class="this-form-control col-md-offset-1 col-md-4 col-xs-offset-1 col-xs-5  time start "
                                                    value="<?= (isset($_GET['heureDebutAstreinte'])) ? $_GET['heureDebutAstreinte'] : ''; ?>"
                                                    placeholder="Choisir..." />
                                                <br><br>
                                                <label for="defaultFormControlInput" class="form-label">Fin:</label>
                                                <br>
                                                <input name="dateFinAstreinte" id="dateFinAstreinte" readonly
                                                    style="border: 1px solid black;" type="text"
                                                    class="this-form-control col-xs-12 col-md-12 date end "
                                                    value="<?= (isset($_GET['dateFinAstreinte'])) ? $_GET['dateFinAstreinte'] : ''; ?>"
                                                    placeholder="Choisir..." />
                                                <input name="heureFinAstreinte" id="heureFinAstreinte"
                                                    style="border: 1px solid black; display: none;" type="text"
                                                    class="this-form-control col-md-offset-1 col-md-4 col-xs-offset-1 col-xs-5 time end "
                                                    value="<?= (isset($_GET['heureFinAstreinte'])) ? $_GET['heureFinAstreinte'] : ''; ?>"
                                                    placeholder="Choisir..." />
                                                <hr>
                                            </p>

                                        </fieldset>
                                    </div>

                                    <div class="col-md-4 col-xs-12">
                                        <fieldset style="min-height: 200px; background: #E1E0DE;">
                                            <legend
                                                style="background: white; width: 60%; font-size: 16px; font-weight: bold;">
                                                &nbsp;<span style="color: red;">1.2-</span> Employé en astreinte:
                                            </legend>

                                            <label>
                                                <span>Choisir: </span>
                                            </label>

                                            <Select name="employeAstreinte" placeholder="filtrer"
                                                class="form-control select3"
                                                style="appearance: auto; border-bottom-left-radius: 0px; border-bottom-right-radius: 0px; box-shadow: 5px 5px 5px #0A1F44 ;">
                                                <option
                                                    <?= (isset($_GET['statut']) && $_GET['statut'] == '') ? 'Selected' : ''; ?>
                                                    value="">Tout</option>
                                                <?php
                                                foreach ($data['listeEmploye'] as $line) {
                                                ?>
                                                    <option
                                                        <?= (isset($_GET['employeAstreinte']) && $_GET['employeAstreinte'] == $line->idContact) ? 'Selected' : ''; ?>
                                                        value="<?= $line->idContact ?>">
                                                        <?= $line->prenomContact . ' ' . $line->nomContact ?></option>
                                                <?php
                                                }
                                                ?>
                                            </Select>
                                        </fieldset>
                                    </div>

                                    <div class="col-md-4 col-xs-12">
                                        <fieldset style="min-height: 200px; background: #E1E0DE;">
                                            <legend
                                                style="background: white; width: 50%; font-size: 16px; font-weight: bold;">
                                                &nbsp;<span style="color: red;">1.3-</span> Etat traitement: </legend>

                                            <label>
                                                <span>Choisir: </span>
                                            </label>

                                            <Select name="statut" placeholder="filtrer" class="form-control"
                                                style="appearance: auto; border-bottom-left-radius: 0px; border-bottom-right-radius: 0px; box-shadow: 5px 5px 5px #0A1F44 ;">
                                                <option
                                                    <?= (isset($_GET['statut']) && $_GET['statut'] == '') ? 'Selected' : ''; ?>
                                                    value="">Tout</option>
                                                <option
                                                    <?= (isset($_GET['statut']) && $_GET['statut'] == '') ? 'Selected' : ''; ?>
                                                    value="">Non traité</option>
                                                <option
                                                    <?= (isset($_GET['statut']) && $_GET['statut'] == '') ? 'Selected' : ''; ?>
                                                    value="">Traité</option>
                                                <?php
                                                if (isset($NeverGiveUp)) {
                                                ?>
                                                    <option
                                                        <?= (isset($_GET['statut']) && $_GET['statut'] == '') ? 'Selected' : ''; ?>
                                                        value="">Clôturé</option>
                                                <?php
                                                }
                                                ?>
                                            </Select>
                                        </fieldset>
                                    </div>
                                </div>
                            </fieldset>



                            <?php
                            if (isset($NeverGiveUp)) {
                            ?>
                                <div class="col-md-12" style="background: white; min-height:20px;">

                                </div>


                                <fieldset style="min-height: 200px;  background: #E1E0DE;">
                                    <legend
                                        style="width: 15%; font-size: 16px; font-weight: bold; color: red; background: white; border: 2px solid #E1E0DE; text-align: center;">
                                        &nbsp;<span style="color: red;">2-</span> Tickets uniquement:</legend>
                                    <div class="row">
                                        <div class="col-md-4 col-xs-12">
                                            <fieldset style="min-height: 200px;  background: #E1E0DE;">
                                                <legend
                                                    style="background: white; width: 50%; font-size: 16px; font-weight: bold;">
                                                    &nbsp;<span style="color: red;">2.1-</span> Date de création:</legend>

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
                                                <legend
                                                    style="background: white; width: 40%; font-size: 16px; font-weight: bold;">
                                                    &nbsp;<span style="color: red;">2.2-</span> Date de fin:</legend>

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
                                                <legend
                                                    style="background: white; width: 45%; font-size: 16px; font-weight: bold;">
                                                    &nbsp;<span style="color: red;">2.3-</span> Date de clôture:</legend>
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

                                        <?php
                                        if (isset($NeverGiveUp)) {
                                        ?>
                                            <div class="col-md-6 col-xs-12">
                                                <fieldset style="min-height: 150px; background: #E1E0DE;">
                                                    <legend style="width: 35%; font-size: 16px; font-weight: bold;">
                                                        &nbsp;Clôturé par</legend>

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
                                                </fieldset>
                                            </div>

                                            <div class="col-md-6 col-xs-12">
                                                <fieldset style="min-height: 150px; background: #E1E0DE;">
                                                    <legend style="width: 35%; font-size: 16px; font-weight: bold;">
                                                        &nbsp;Affecté à</legend>

                                                    <label>
                                                        <span>Choisir: </span>
                                                    </label>

                                                    <Select name="employeWbccAffect" placeholder="filtrer"
                                                        class="form-control select3"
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
                                        <?php
                                        }
                                        ?>
                                    </div>
                                </fieldset>

                            <?php
                            }
                            ?>


                            <div class="col-md-12 col-xs-12">

                                <br>
                                <button type="submit" class="btn btn-primary form-control"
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

<br>

<div class="card shadow mb-4">
    <div class="card-body">

        <div class="row">
            <div class="col-md-12  responsive-x">

                <div class="row">
                    <div class="col-md-12">
                        <div class="col-md-12" style="border-top: 2px solid #f3eded; text-align: center;">
                            <br>
                            <strong style="text-transform: uppercase;">1- Emails (TOUS LES EMPLOYÉS)</strong>
                            <br><br>
                        </div>
                        <div class="col-md-12 responsive-x">
                            <table id="" class="table table-bordered styled-table table-tr-clickable">
                                <thead>
                                    <tr>
                                        <th rowspan="2"
                                            style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                            En attente de réponse
                                            avant<br /> le "<span
                                                style="background: #5050ad;"><?= $dateHeureDebut ?></span>"
                                        </th>
                                        <th rowspan="2"
                                            style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Reçu entre <br />le "<span
                                                style="background: #5050ad;"><?= $dateHeureDebut ?></span>"
                                            <br />et le "<span style="background: #5050ad;"><?= $dateHeureFin ?></span>"
                                        </th>
                                        <th rowspan="2"
                                            style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Total à traiter</th>
                                        <th colspan="3"
                                            style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Traitement </th>
                                        <th colspan="2"
                                            style="background:#0A1F44 ; color: white; font-weight: bold !important; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Total traité</th>
                                        <th colspan="2"
                                            style="background:#0A1F44 ; color: white; font-weight: bold !important; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Total Non traité</th>
                                    </tr>
                                    <tr>
                                        <th
                                            style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Répondu </th>
                                        <th
                                            style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Réponse pas <br> nécéssaire</th>
                                        <th
                                            style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Noreply</th>
                                        <th
                                            style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Quantité</th>
                                        <th
                                            style="background:#0A1F44 ; color: white; font-weight: bold !important; vertical-align: top; padding-top: 20px; text-align: center;">
                                            %</th>
                                        <th
                                            style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Quantité</th>
                                        <th
                                            style="background:#0A1F44 ; color: white; font-weight: bold !important; vertical-align: top; padding-top: 20px; text-align: center;">
                                            %</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $NonTraiteBefore = $data['dataStatEmail']['TreçuBefore'] - ($data['dataStatEmail']['TreponduBefore'] + $data['dataStatEmail']['TdemandeCloBefore'] + $data['dataStatEmail']['TNoreplyBefore']);
                                    $TreçuDate = $data['dataStatEmail']['Treçu'];
                                    $TReponduDate = $data['dataStatEmail']['Trepondu'];
                                    $TdemandeCloDate = $data['dataStatEmail']['TdemandeClo'];
                                    $TNoreplyDate = $data['dataStatEmail']['TNoreply'];
                                    $Ttraitedate = $data['dataStatEmail']['Trepondu'] + $data['dataStatEmail']['TdemandeClo'] + $data['dataStatEmail']['TNoreply'];
                                    ?>
                                    <tr>
                                        <td onclick="
                                            var count = window.location.href.split('?').length - 1;
                                            if(count ==0 ){
                                                var lien= window.location.href.split('statut')[0]+'?statut=0'.replace('dashboard', 'liste');
                                                var destination=lien.replace('dashboard', 'liste');
                                                location.href = destination;
                                            }
                                            else{
                                                var lien1= window.location.href.split('&statut=')[0];
                                                var lien2=window.location.href.split('&statut=')[1];
                                                if(lien2.substring(0,1) != '&'){
                                                    lien2=lien2.substring(1);
                                                }
                                                var lien = lien1 + '&statut=0' + lien2 ;
                                                var destination=lien.replace('dashboard', 'liste');
                                                location.href = destination;
                                            }
                                        "
                                            style="text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px;">
                                            <?= number_format($NonTraiteBefore, 0, ',', ' ') ?>
                                        </td>
                                        <td onclick="
                                            var count = window.location.href.split('?').length - 1;
                                            if(count ==0 ){
                                                var lien= window.location.href.split('statut')[0]+'?statut=0'.replace('dashboard', 'liste');
                                                var destination=lien.replace('dashboard', 'liste');
                                                location.href = destination;
                                            }
                                            else{
                                                var lien1= window.location.href.split('&statut=')[0];
                                                var lien2=window.location.href.split('&statut=')[1];
                                                if(lien2.substring(0,1) != '&'){
                                                    lien2=lien2.substring(1);
                                                }
                                                var lien = lien1 + '&statut=0' + lien2 ;
                                                var destination=lien.replace('dashboard', 'liste');
                                                location.href = destination;
                                            }
                                        "
                                            style="text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px;">
                                            <?= number_format($TreçuDate, 0, ',', ' ') ?>
                                        </td>
                                        <td onclick="
                                            var count = window.location.href.split('?').length - 1;
                                            if(count ==0 ){
                                                var lien= window.location.href.split('statut')[0]+'?statut=0'.replace('dashboard', 'liste');
                                                var destination=lien.replace('dashboard', 'liste');
                                                location.href = destination;
                                            }
                                            else{
                                                var lien1= window.location.href.split('&statut=')[0];
                                                var lien2=window.location.href.split('&statut=')[1];
                                                if(lien2.substring(0,1) != '&'){
                                                    lien2=lien2.substring(1);
                                                }
                                                var lien = lien1 + '&statut=0' + lien2 ;
                                                var destination=lien.replace('dashboard', 'liste');
                                                location.href = destination;
                                            }
                                        "
                                            style="text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px;">
                                            <?= number_format($NonTraiteBefore + $TreçuDate, 0, ',', ' ') ?>
                                        </td>

                                        <td onclick="
                                                var count = window.location.href.split('?').length - 1;
                                                if(count ==0 ){
                                                    var lien= window.location.href.split('statut')[0]+'?statut=1'.replace('dashboard', 'liste');
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                                else{
                                                    var lien1= window.location.href.split('&statut=')[0];
                                                    var lien2=window.location.href.split('&statut=')[1];
                                                    if(lien2.substring(0,1) != '&'){
                                                        lien2=lien2.substring(1);
                                                    }
                                                    var lien = lien1 + '&statut=1' + lien2 ;
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                            "
                                            style="text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px;">
                                            <?= number_format($TReponduDate, 0, ',', ' ') ?>
                                        </td>
                                        <td onclick="
                                                var count = window.location.href.split('?').length - 1;
                                                if(count ==0 ){
                                                    var lien= window.location.href.split('statut')[0]+'?statut=2'.replace('dashboard', 'liste');
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                                else{
                                                    var lien1= window.location.href.split('&statut=')[0];
                                                    var lien2=window.location.href.split('&statut=')[1];
                                                    if(lien2.substring(0,1) != '&'){
                                                        lien2=lien2.substring(1);
                                                    }
                                                    var lien = lien1 + '&statut=2' + lien2 ;
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                            "
                                            style="text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px;">
                                            <?= number_format($TdemandeCloDate, 0, ',', ' ') ?>
                                        </td>
                                        <td onclick="
                                                var count = window.location.href.split('?').length - 1;
                                                if(count ==0 ){
                                                    var lien= window.location.href.split('statut')[0]+'?statut=2'.replace('dashboard', 'liste');
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                                else{
                                                    var lien1= window.location.href.split('&statut=')[0];
                                                    var lien2=window.location.href.split('&statut=')[1];
                                                    if(lien2.substring(0,1) != '&'){
                                                        lien2=lien2.substring(1);
                                                    }
                                                    var lien = lien1 + '&statut=2' + lien2 ;
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                            "
                                            style="text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px;">
                                            <?= number_format($TNoreplyDate, 0, ',', ' ') ?>
                                        </td>
                                        <td onclick="
                                                var count = window.location.href.split('?').length - 1;
                                                if(count ==0 ){
                                                    var lien= window.location.href.split('statut')[0]+'?statut=2'.replace('dashboard', 'liste');
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                                else{
                                                    var lien1= window.location.href.split('&statut=')[0];
                                                    var lien2=window.location.href.split('&statut=')[1];
                                                    if(lien2.substring(0,1) != '&'){
                                                        lien2=lien2.substring(1);
                                                    }
                                                    var lien = lien1 + '&statut=2' + lien2 ;
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                            "
                                            style="text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px;">
                                            <?= number_format($Ttraitedate, 0, ',', ' ') ?>
                                        </td>
                                        <td onclick="
                                                    var lien= window.location.href;
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                "
                                            style="font-weight: bold; text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px;">
                                            <?php
                                            $avancement = ($NonTraiteBefore + $TreçuDate) != 0 ? ($Ttraitedate) / ($NonTraiteBefore + $TreçuDate) * 100 : 0;
                                            if ($avancement != '') {
                                                $virgule = explode('.', $avancement);
                                                if (count($virgule) > 1) {
                                                    $avancementVal = number_format($avancement, 2, ',', ' ') . '%';
                                                } else {
                                                    $avancementVal = number_format($avancement, 0, ',', ' ') . '%';
                                                }
                                            }
                                            ?>
                                            <?= $avancementVal ?>
                                        </td>
                                        <td onclick="
                                            var count = window.location.href.split('?').length - 1;
                                            if(count ==0 ){
                                                var lien= window.location.href.split('statut')[0]+'?statut=0'.replace('dashboard', 'liste');
                                                var destination=lien.replace('dashboard', 'liste');
                                                location.href = destination;
                                            }
                                            else{
                                                var lien1= window.location.href.split('&statut=')[0];
                                                var lien2=window.location.href.split('&statut=')[1];
                                                if(lien2.substring(0,1) != '&'){
                                                    lien2=lien2.substring(1);
                                                }
                                                var lien = lien1 + '&statut=0' + lien2 ;
                                                var destination=lien.replace('dashboard', 'liste');
                                                location.href = destination;
                                            }
                                        "
                                            style="text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px; color: red;">
                                            <?= number_format($NonTraiteBefore + $TreçuDate - $Ttraitedate, 0, ',', ' ') ?>
                                        </td>
                                        <td onclick="
                                                    var lien= window.location.href;
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                "
                                            style="font-weight: bold; text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px; color: red;">
                                            <?php
                                            $avancement = ($NonTraiteBefore + $TreçuDate) != 0 ? (($NonTraiteBefore + $TreçuDate) - ($Ttraitedate)) / ($NonTraiteBefore + $TreçuDate) * 100 : 0;
                                            if ($avancement != '') {
                                                $virgule = explode('.', $avancement);
                                                if (count($virgule) > 1) {
                                                    $avancementVal = number_format($avancement, 2, ',', ' ') . '%';
                                                } else {
                                                    $avancementVal = number_format($avancement, 0, ',', ' ') . '%';
                                                }
                                            }
                                            ?>
                                            <?= $avancementVal ?>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="col-md-12" style="border-top: 2px solid #f3eded; text-align: center;">
                            <br>
                            <strong style="text-transform: uppercase;">2- Tickets (TOUS LES EMPLOYÉS)</strong>
                            <br><br>
                        </div>
                        <div class="col-md-12 responsive-x">
                            <table id="" class="table table-bordered styled-table table-tr-clickable">
                                <thead>
                                    <tr>
                                        <th rowspan="2"
                                            style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Non traité
                                            avant<br /> le "<span
                                                style="background: #5050ad;"><?= $dateHeureDebut ?></span>"
                                        </th>
                                        <th rowspan="2"
                                            style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Nouveaux tickets entre <br />le "<span
                                                style="background: #5050ad;"><?= $dateHeureDebut ?></span>"
                                            <br />et le "<span style="background: #5050ad;"><?= $dateHeureFin ?></span>"
                                        </th>
                                        <th rowspan="2"
                                            style="background:#0A1F44 ; color: white; font-weight: bold !important; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Total à traiter</th>
                                        <th colspan="3"
                                            style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Traitement</th>
                                        <th colspan="2"
                                            style="background:#0A1F44 ; color: white; font-weight: bold !important; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Total traité</th>
                                        <th colspan="2"
                                            style="background:#0A1F44 ; color: white; font-weight: bold !important; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Total Non traité</th>
                                        <th colspan="2"
                                            style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Clôturé</th>
                                    </tr>
                                    <tr>
                                        <th
                                            style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Répondu </th>
                                        <th
                                            style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Réponse pas <br> nécéssaire</th>
                                        <th
                                            style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Noreply</th>
                                        <th
                                            style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Quantité</th>
                                        <th
                                            style="background:#0A1F44 ; color: white; font-weight: bold !important; vertical-align: top; padding-top: 20px; text-align: center;">
                                            %</th>
                                        <th
                                            style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Quantité</th>
                                        <th
                                            style="background:#0A1F44 ; color: white; font-weight: bold !important; vertical-align: top; padding-top: 20px; text-align: center;">
                                            %</th>
                                        <th
                                            style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                            Quantité</th>
                                        <th
                                            style="background:#0A1F44 ; color: white; font-weight: bold !important; vertical-align: top; padding-top: 20px; text-align: center;">
                                            %</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $NonTraiteBeforeTicket = $data['dataStat']['TreçuBefore'] - $data['dataStat']['TreponduBefore'] - $data['dataStat']['TdemandeCloBefore'] - $data['dataStat']['TNoreplyBefore'];
                                    ?>
                                    <tr>
                                        <td onclick="
                                                    var lien= window.location.href;
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                "
                                            style=" text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px;">
                                            <?= number_format(($NonTraiteBeforeTicket), 0, ',', ' ') ?>
                                        </td>
                                        <td onclick="
                                                    var lien= window.location.href;
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                "
                                            style=" text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px;">
                                            <?= number_format(($data['dataStat']['Treçu']), 0, ',', ' ') ?>
                                        </td>
                                        <td onclick="
                                                    var lien= window.location.href;
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                "
                                            style=" text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px;">
                                            <?= number_format(($NonTraiteBeforeTicket + $data['dataStat']['Treçu']), 0, ',', ' ') ?>
                                        </td>

                                        <td onclick="
                                                var count = window.location.href.split('?').length - 1;
                                                if(count ==0 ){
                                                    var lien= window.location.href.split('statut')[0]+'?statut=1'.replace('dashboard', 'liste');
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                                else{
                                                    var lien1= window.location.href.split('&statut=')[0];
                                                    var lien2=window.location.href.split('&statut=')[1];
                                                    if(lien2.substring(0,1) != '&'){
                                                        lien2=lien2.substring(1);
                                                    }
                                                    var lien = lien1 + '&statut=1' + lien2 ;
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                            "
                                            style="text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px;">
                                            <?= number_format($data['dataStat']['Trepondu'], 0, ',', ' ') ?>
                                        </td>
                                        </td>
                                        <td onclick="
                                                var count = window.location.href.split('?').length - 1;
                                                if(count ==0 ){
                                                    var lien= window.location.href.split('statut')[0]+'?statut=1'.replace('dashboard', 'liste');
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                                else{
                                                    var lien1= window.location.href.split('&statut=')[0];
                                                    var lien2=window.location.href.split('&statut=')[1];
                                                    if(lien2.substring(0,1) != '&'){
                                                        lien2=lien2.substring(1);
                                                    }
                                                    var lien = lien1 + '&statut=1' + lien2 ;
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                            "
                                            style="text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px;">
                                            <?= number_format($data['dataStat']['TdemandeClo'], 0, ',', ' ') ?>
                                        </td>
                                        <td onclick="
                                                var count = window.location.href.split('?').length - 1;
                                                if(count ==0 ){
                                                    var lien= window.location.href.split('statut')[0]+'?statut=2'.replace('dashboard', 'liste');
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                                else{
                                                    var lien1= window.location.href.split('&statut=')[0];
                                                    var lien2=window.location.href.split('&statut=')[1];
                                                    if(lien2.substring(0,1) != '&'){
                                                        lien2=lien2.substring(1);
                                                    }
                                                    var lien = lien1 + '&statut=2' + lien2 ;
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                            "
                                            style="text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px;">
                                            <?= number_format($data['dataStat']['TNoreply'], 0, ',', ' ') ?>
                                        </td>
                                        </td>

                                        <td onclick="
                                                var count = window.location.href.split('?').length - 1;
                                                if(count ==0 ){
                                                    var lien= window.location.href.split('statut')[0]+'?statut=2'.replace('dashboard', 'liste');
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                                else{
                                                    var lien1= window.location.href.split('&statut=')[0];
                                                    var lien2=window.location.href.split('&statut=')[1];
                                                    if(lien2.substring(0,1) != '&'){
                                                        lien2=lien2.substring(1);
                                                    }
                                                    var lien = lien1 + '&statut=2' + lien2 ;
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                            "
                                            style="text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px;">
                                            <?= number_format($data['dataStat']['Trepondu'] + $data['dataStat']['TdemandeClo'] + $data['dataStat']['TNoreply'], 0, ',', ' ') ?>
                                        </td>
                                        <td onclick="
                                                    var lien= window.location.href;
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                "
                                            style="font-weight: bold; text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px;">
                                            <?php
                                            $avancement = ($NonTraiteBeforeTicket + $data['dataStat']['Treçu']) != 0 ? (($data['dataStat']['Trepondu'] + $data['dataStat']['TdemandeClo'] + $data['dataStat']['TNoreply']) / ($NonTraiteBeforeTicket + $data['dataStat']['Treçu'])) * 100 : 0;
                                            if ($avancement != '') {
                                                $virgule = explode('.', $avancement);
                                                if (count($virgule) > 1) {
                                                    $avancementVal = number_format($avancement, 2, ',', ' ') . '%';
                                                } else {
                                                    $avancementVal = number_format($avancement, 0, ',', ' ') . '%';
                                                }
                                            }
                                            ?>
                                            <?= $avancementVal ?>
                                        </td>


                                        <td onclick="
                                                var count = window.location.href.split('?').length - 1;
                                                if(count ==0 ){
                                                    var lien= window.location.href.split('statut')[0]+'?statut=0'.replace('dashboard', 'liste');
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                                else{
                                                    var lien1= window.location.href.split('&statut=')[0];
                                                    var lien2=window.location.href.split('&statut=')[1];
                                                    if(lien2.substring(0,1) != '&'){
                                                        lien2=lien2.substring(1);
                                                    }
                                                    var lien = lien1 + '&statut=0' + lien2 ;
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                            "
                                            style="text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px; color: red;">
                                            <?= number_format(($NonTraiteBeforeTicket + $data['dataStat']['Treçu'] - $data['dataStat']['Trepondu'] - $data['dataStat']['TdemandeClo'] - $data['dataStat']['TNoreply']), 0, ',', ' ') ?>
                                        </td>

                                        <td onclick="
                                                    var lien= window.location.href;
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                "
                                            style="font-weight: bold; text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px; color: red;">
                                            <?php
                                            $avancement = ($NonTraiteBeforeTicket + $data['dataStat']['Treçu']) != 0 ? (($NonTraiteBeforeTicket + $data['dataStat']['Treçu'] - $data['dataStat']['Trepondu'] - $data['dataStat']['TdemandeClo'] - $data['dataStat']['TNoreply']) / ($NonTraiteBeforeTicket + $data['dataStat']['Treçu'])) * 100 : 0;
                                            if ($avancement != '') {
                                                $virgule = explode('.', $avancement);
                                                if (count($virgule) > 1) {
                                                    $avancementVal = number_format($avancement, 2, ',', ' ') . '%';
                                                } else {
                                                    $avancementVal = number_format($avancement, 0, ',', ' ') . '%';
                                                }
                                            }
                                            ?>
                                            <?= $avancementVal ?>
                                        </td>

                                        <td onclick="
                                                var count = window.location.href.split('?').length - 1;
                                                if(count ==0 ){
                                                    var lien= window.location.href.split('statut')[0]+'?statut=2'.replace('dashboard', 'liste');
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                                else{
                                                    var lien1= window.location.href.split('&statut=')[0];
                                                    var lien2=window.location.href.split('&statut=')[1];
                                                    if(lien2.substring(0,1) != '&'){
                                                        lien2=lien2.substring(1);
                                                    }
                                                    var lien = lien1 + '&statut=2' + lien2 ;
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                            "
                                            style="text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px; color: green;">
                                            <?= number_format($data['dataStat']['TCloture'], 0, ',', ' ') ?>
                                        </td>
                                        <td onclick="
                                                    var lien= window.location.href;
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                "
                                            style="font-weight: bold; text-align: center; font-size: 25px; padding-top: 20px;  padding-bottom: 20px;  color: green;">
                                            <?php
                                            $avancement = ($NonTraiteBeforeTicket + $data['dataStat']['Treçu']) != 0 ? (($data['dataStat']['TCloture']) / ($NonTraiteBeforeTicket + $data['dataStat']['Treçu'])) * 100 : 0;
                                            if ($avancement != '') {
                                                $virgule = explode('.', $avancement);
                                                if (count($virgule) > 1) {
                                                    $avancementVal = number_format($avancement, 2, ',', ' ') . '%';
                                                } else {
                                                    $avancementVal = number_format($avancement, 0, ',', ' ') . '%';
                                                }
                                            }
                                            ?>
                                            <?= $avancementVal ?>
                                        </td>

                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="col-md-12" style="border-top: 2px solid #f3eded; text-align: center;">
                            <br>
                            <strong style="text-transform: uppercase;">3. Représentation graphique (Emails)</strong>
                            <br><br>
                        </div>

                        <div class="col-md-12  responsive-x" style="border-left: 2px solid #f3eded;">

                            <div class="col-md-12">
                                <div id="statutchartEmail"></div>
                            </div>

                            <div class="col-md-12">
                                <div style="margin-left: 30%;">
                                    <u><span>Statuts</span></u>
                                    <table>
                                        <tr>
                                            <td>
                                                <div
                                                    style="height: 12px; border: 1px solid black; width: 12px; background: #E1E0DE; border-radius: 50%;">
                                                </div>
                                            </td>
                                            <td>&nbsp;&nbsp;Non traité
                                                (<?= number_format($NonTraiteBefore + $data['dataStatEmail']['Treçu'] - ($data['dataStatEmail']['Trepondu'] + $data['dataStatEmail']['TdemandeClo'] + $data['dataStatEmail']['TNoreply']), 0, ',', ' ') ?>)
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>
                                                <div
                                                    style="height: 12px; border: 1px solid black; width: 12px; background: #eb7f15; border-radius: 50%;">
                                                </div>
                                            </td>
                                            <td>&nbsp;&nbsp;Traité
                                                (<?= number_format($data['dataStatEmail']['Trepondu'] + $data['dataStatEmail']['TdemandeClo'] + $data['dataStatEmail']['TNoreply'], 0, ',', ' ') ?>)
                                            </td>
                                        </tr>

                                    </table>
                                </div>
                            </div>
                            <br><br>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="col-md-12" style="border-top: 2px solid #f3eded; text-align: center;">
                            <br>
                            <strong style="text-transform: uppercase;">4. Représentation graphique (Tickets)</strong>
                            <br><br>
                        </div>

                        <div class="col-md-12  responsive-x" style="border-left: 2px solid #f3eded;">

                            <div class="col-md-12">
                                <div id="statutchart"></div>
                            </div>

                            <div class="col-md-12">
                                <div style="margin-left: 30%;">
                                    <u><span>Statuts</span></u>
                                    <table>
                                        <tr>
                                            <td>
                                                <div
                                                    style="height: 12px; border: 1px solid black; width: 12px; background: #E1E0DE; border-radius: 50%;">
                                                </div>
                                            </td>
                                            <td>&nbsp;&nbsp;Non traité
                                                (<?= $NonTraiteBeforeTicket + $data['dataStat']['Treçu'] - ($data['dataStat']['Trepondu'] + $data['dataStat']['TdemandeClo'] + $data['dataStat']['TNoreply']) ?>)
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>
                                                <div
                                                    style="height: 12px; border: 1px solid black; width: 12px; background: #eb7f15; border-radius: 50%;">
                                                </div>
                                            </td>
                                            <td>&nbsp;&nbsp;Traité
                                                (<?= $data['dataStat']['Trepondu'] + $data['dataStat']['TdemandeClo'] + $data['dataStat']['TNoreply'] ?>)
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>
                                                <div
                                                    style="height: 12px; border: 1px solid black; width: 12px; background: #28a745; border-radius: 50%;">
                                                </div>
                                            </td>
                                            <td>&nbsp;&nbsp;Clôturé (<?= $data['dataStat']['TCloture'] ?>)</td>
                                        </tr>

                                    </table>
                                </div>
                            </div>
                            <br><br>
                        </div>
                    </div>

                </div>


                <div class="row">
                    <div class="col-md-12">
                        <div class="col-md-12" style="border-top: 2px solid #f3eded; text-align: center;">
                            <br>
                            </button>
                            <strong style="text-transform: uppercase;">5. Emails par employé</strong>
                            <br><br>
                        </div>

                        <div class="col-md-12  responsive-x">
                            <div class="col-md-12">
                                <table class=" table table-bordered styled-table table-tr-clickable"
                                    style="width: 100%;">
                                    <thead>
                                        <tr>
                                            <th rowspan="2"
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                N°</th>
                                            <th rowspan="2"
                                                style="background:#0A1F44 ; color: white; text-transform: uppercase; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Nom prénom</th>
                                            <th rowspan="2"
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                En attente de réponse
                                                avant<br /> le "<span
                                                    style="background: #5050ad;"><?= $dateHeureDebut ?></span>"
                                            </th>
                                            <th rowspan="2"
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Reçu entre <br />le "<span
                                                    style="background: #5050ad;"><?= $dateHeureDebut ?></span>"
                                                <br />et le "<span
                                                    style="background: #5050ad;"><?= $dateHeureFin ?></span>"
                                            </th>
                                            <th rowspan="2"
                                                style="background:#0A1F44 ; color: white; text-transform: uppercase; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Total à traiter</th>
                                            <th colspan="3"
                                                style="background:#0A1F44 ; color: white; text-transform: uppercase; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Traitement</th>
                                            <th colspan="2"
                                                style="background:#0A1F44 ; color: white; text-transform: uppercase; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Total traité</th>
                                            <th colspan="2"
                                                style="background:#0A1F44 ; color: white; font-weight: bold !important; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Total Non traité</th>
                                        </tr>
                                        <tr>
                                            <th
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Répondu</th>
                                            <th
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Réponse pas <br> nécéssaire</th>
                                            <th
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Noreply</th>
                                            <th
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Quantité</th>
                                            <th
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                %</th>
                                            <th
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Quantité</th>
                                            <th
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                %</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $cpt = 1;
                                        foreach ($data['emailParEmplye'] as $line) {
                                            $avancementLate = $line['tReçu'] + $NonTraiteBefore != 0 ? (($line['tReponse'] + $line['TNoreply'] + $line['TdemandeClo']) / ($line['tReçu'] + $NonTraiteBefore)) * 100 : 0;
                                            if (! ($avancementLate > 0) && $idContactAsstreinte != $line['idContact']) {
                                                continue;
                                            }
                                            if ($avancementLate != '') {
                                                $virgule = explode('.', $avancementLate);
                                                if (count($virgule) > 1) {
                                                    $avancement = number_format($avancementLate, 2, ',', ' ') . '%';
                                                } else {
                                                    $avancement = number_format($avancementLate, 0, ',', ' ') . '%';
                                                }
                                            }

                                            $idContact = $line['idContact'];
                                        ?>
                                            <tr>
                                                <td><?= $cpt ?></td>
                                                <td><?= $line['nomPrenom'] ?>
                                                    <?= $idContactAsstreinte == $line['idContact'] ? ' <sapan class="badge badge-success" style="text-transform: none; border-radius: 0px; color: white;">En astreinte</sapan> ' : '' ?>
                                                </td>
                                                <td onclick="
                                                    
                                                    " style="font-size: 20px !important;">
                                                    <?= number_format($NonTraiteBefore, 0, ',', ' ') ?></td>
                                                <td onclick="
                                                    
                                                    " style="font-size: 20px !important;">
                                                    <?= number_format($TreçuDate, 0, ',', ' ') ?></td>
                                                <td onclick="
                                                    
                                                    " style="font-size: 20px !important;">
                                                    <?= number_format($NonTraiteBefore + $TreçuDate, 0, ',', ' ') ?></td>
                                                <td onclick="
                                                    var count = window.location.href.split('?').length - 1;
                                                    if(count ==0 ){
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'?statut=2&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');
                                                        location.href = destination;
                                                    }
                                                    else{
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');

                                                        var lien1= destination.split('&statut=')[0];
                                                        var lien2=destination.split('&statut=')[1];
                                                        if(lien2.substring(0,1) != '&'){
                                                            lien2=lien2.substring(1);
                                                        }
                                                        destination = lien1 + '&statut=1' + lien2 ;
                                                        location.href = destination;
                                                    } " style="font-size: 20px !important;"><?= $line['tReponse'] ?>
                                                </td>
                                                <td onclick="
                                                    var count = window.location.href.split('?').length - 1;
                                                    if(count ==0 ){
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'?statut=2&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');
                                                        location.href = destination;
                                                    }
                                                    else{
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');

                                                        var lien1= destination.split('&statut=')[0];
                                                        var lien2=destination.split('&statut=')[1];
                                                        if(lien2.substring(0,1) != '&'){
                                                            lien2=lien2.substring(1);
                                                        }
                                                        destination = lien1 + '&statut=1' + lien2 ;
                                                        location.href = destination;
                                                    } " style="font-size: 20px !important;"><?= $line['TdemandeClo'] ?>
                                                </td>

                                                <td onclick="
                                                    var count = window.location.href.split('?').length - 1;
                                                    if(count ==0 ){
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'?statut=2&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');
                                                        location.href = destination;
                                                    }
                                                    else{
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');

                                                        var lien1= destination.split('&statut=')[0];
                                                        var lien2=destination.split('&statut=')[1];
                                                        if(lien2.substring(0,1) != '&'){
                                                            lien2=lien2.substring(1);
                                                        }
                                                        destination = lien1 + '&statut=1' + lien2 ;
                                                        location.href = destination;
                                                    } " style="font-size: 20px !important;"><?= $line['TNoreply'] ?>
                                                </td>

                                                <td onclick="
                                                    var count = window.location.href.split('?').length - 1;
                                                    if(count ==0 ){
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'?statut=2&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');
                                                        location.href = destination;
                                                    }
                                                    else{
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');

                                                        var lien1= destination.split('&statut=')[0];
                                                        var lien2=destination.split('&statut=')[1];
                                                        if(lien2.substring(0,1) != '&'){
                                                            lien2=lien2.substring(1);
                                                        }
                                                        destination = lien1 + '&statut=1' + lien2 ;
                                                        location.href = destination;
                                                    } " style="font-size: 20px !important;">
                                                    <?= $line['tReponse'] + $line['TdemandeClo'] + $line['TNoreply'] ?></td>

                                                <td onclick="
                                                    var count = window.location.href.split('?').length - 1;
                                                    if(count ==0 ){
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'?statut=2&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');
                                                        location.href = destination;
                                                    }
                                                    else{
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');

                                                        var lien1= destination.split('&statut=')[0];
                                                        var lien2=destination.split('&statut=')[1];
                                                        if(lien2.substring(0,1) != '&'){
                                                            lien2=lien2.substring(1);
                                                        }
                                                        destination = lien1 + '&statut=1' + lien2 ;
                                                        location.href = destination;
                                                    } " style="font-weight: bold; font-size: 15px !important;">
                                                    <?= $avancement ?>
                                                </td>
                                                <td onclick="
                                                var count = window.location.href.split('?').length - 1;
                                                if(count ==0 ){
                                                    var lien= window.location.href.split('statut')[0]+'?statut=0'.replace('dashboard', 'liste');
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                                else{
                                                    var lien1= window.location.href.split('&statut=')[0];
                                                    var lien2=window.location.href.split('&statut=')[1];
                                                    if(lien2.substring(0,1) != '&'){
                                                        lien2=lien2.substring(1);
                                                    }
                                                    var lien = lien1 + '&statut=0' + lien2 ;
                                                    var destination=lien.replace('dashboard', 'liste');
                                                    location.href = destination;
                                                }
                                            " style="font-size: 20px !important; color: red;">
                                                    <?= $idContactAsstreinte == 0 || $idContactAsstreinte == $line['idContact'] ? number_format($NonTraiteBefore + $TreçuDate - $Ttraitedate, 0, ',', ' ') : 0 ?>
                                                </td>
                                                <td onclick="
                                                        var lien= window.location.href;
                                                        var destination=lien.replace('dashboard', 'liste');
                                                        location.href = destination;
                                                    " style="font-size: 20px !important; color: red;">
                                                    <?php
                                                    $avancement = ($NonTraiteBefore + $TreçuDate) != 0 ? (($NonTraiteBefore + $TreçuDate) - ($Ttraitedate)) / ($NonTraiteBefore + $TreçuDate) * 100 : 0;
                                                    if ($avancement != '') {
                                                        $virgule = explode('.', $avancement);
                                                        if (count($virgule) > 1) {
                                                            $avancementVal = $idContactAsstreinte == 0 || $idContactAsstreinte == $line['idContact'] ? number_format($avancement, 2, ',', ' ') . '%' : '0%';
                                                        } else {
                                                            $avancementVal = $idContactAsstreinte == 0 || $idContactAsstreinte == $line['idContact'] ? number_format($avancement, 0, ',', ' ') . '%' : '0%';
                                                        }
                                                    }
                                                    ?>
                                                    <?= $avancementVal ?>
                                                </td>
                                            </tr>
                                        <?php
                                            $cpt++;
                                        }

                                        ?>
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="col-md-12" style="border-top: 2px solid #f3eded; text-align: center;">
                            <br>
                            </button>
                            <strong style="text-transform: uppercase;">6. Tickets par employé</strong>
                            <br><br>
                        </div>

                        <div class="col-md-12  responsive-x">
                            <div class="col-md-12">
                                <table class=" table table-bordered styled-table table-tr-clickable"
                                    style="width: 100%;">
                                    <thead>
                                        <tr>
                                            <th rowspan="2"
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                N°</th>
                                            <th rowspan="2"
                                                style="background:#0A1F44 ; color: white; text-transform: uppercase; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Nom prénom</th>
                                            <th rowspan="2"
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Non traité
                                                avant<br /> le "<span
                                                    style="background: #5050ad;"><?= $dateHeureDebut ?></span>"
                                            </th>
                                            <th rowspan="2"
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Nouveaux tickets entre <br />le "<span
                                                    style="background: #5050ad;"><?= $dateHeureDebut ?></span>"
                                                <br />et le "<span
                                                    style="background: #5050ad;"><?= $dateHeureFin ?></span>"
                                            </th>
                                            <th rowspan="2"
                                                style="background:#0A1F44 ; color: white; font-weight: bold !important; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Total à traiter</th>
                                            <th colspan="3"
                                                style="background:#0A1F44 ; color: white; text-transform: uppercase; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Traitement</th>
                                            <th colspan="2"
                                                style="background:#0A1F44 ; color: white; text-transform: uppercase; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Total traité</th>
                                            <th colspan="2"
                                                style="background:#0A1F44 ; color: white; font-weight: bold !important; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Total Non traité</th>
                                            <th colspan="2"
                                                style="background:#0A1F44 ; color: white; text-transform: uppercase; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Total clôturé</th>
                                        </tr>
                                        <tr>
                                            <th
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Répondu</th>
                                            <th
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Réponse pas <br> nécéssaire</th>
                                            <th
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Noreply</th>
                                            <th
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Quantité</th>
                                            <th
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                %</th>
                                            <th
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Quantité</th>
                                            <th
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                %</th>
                                            <th
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                Quantité</th>
                                            <th
                                                style="background:#0A1F44 ; color: white; vertical-align: top; padding-top: 20px; text-align: center;">
                                                %</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $cpt = 1;
                                        foreach ($data['etatTraitementParEmploye'] as $line) {
                                            if (! ($line['avancement'] > 0) && $idContactAsstreinte != $line['idContact']) {
                                                continue;
                                            }
                                            if ($line['avancement'] != '') {
                                                $virgule = explode('.', $line['avancement']);
                                                if (count($virgule) > 1) {
                                                    $avancement = number_format($line['avancement'], 2, ',', ' ') . '%';
                                                } else {
                                                    $avancement = number_format($line['avancement'], 0, ',', ' ') . '%';
                                                }
                                            }

                                            if ($line['avancement2'] != '') {
                                                $virgule = explode('.', $line['avancement2']);
                                                if (count($virgule) > 1) {
                                                    $avancement2 = number_format($line['avancement2'], 2, ',', ' ') . '%';
                                                } else {
                                                    $avancement2 = number_format($line['avancement2'], 0, ',', ' ') . '%';
                                                }
                                            }

                                            $idContact = $line['idContact'];
                                        ?>
                                            <tr>
                                                <td><?= $cpt ?></td>
                                                <td><?= $line['nomPrenom'] ?>
                                                    <?= $idContactAsstreinte == $line['idContact'] ? ' <sapan class="badge badge-success" style="text-transform: none; border-radius: 0px; color: white;">En astreinte</sapan> ' : '' ?>
                                                </td>
                                                <td onclick="
                                                    
                                                    " style="font-size: 15px !important;">
                                                    <?= number_format($NonTraiteBeforeTicket, 0, ',', ' ') ?></td>
                                                <td onclick="
                                                    
                                                    " style="font-size: 15px !important;">
                                                    <?= number_format($line['tReçu'], 0, ',', ' ') ?></td>

                                                <td onclick="
                                                    var count = window.location.href.split('?').length - 1;
                                                    if(count ==0 ){
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'?statut=2&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');
                                                        location.href = destination;
                                                    }
                                                    else{
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');

                                                        var lien1= destination.split('&statut=')[0];
                                                        var lien2=destination.split('&statut=')[1];
                                                        if(lien2.substring(0,1) != '&'){
                                                            lien2=lien2.substring(1);
                                                        }
                                                        destination = lien1 + '&statut=1' + lien2 ;
                                                        location.href = destination;
                                                    } " style="font-size: 15px !important;">
                                                    <?= number_format($NonTraiteBeforeTicket + $line['tReçu'], 0, ',', ' ') ?>
                                                </td>
                                                <td onclick="
                                                    var count = window.location.href.split('?').length - 1;
                                                    if(count ==0 ){
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'?statut=2&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');
                                                        location.href = destination;
                                                    }
                                                    else{
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');

                                                        var lien1= destination.split('&statut=')[0];
                                                        var lien2=destination.split('&statut=')[1];
                                                        if(lien2.substring(0,1) != '&'){
                                                            lien2=lien2.substring(1);
                                                        }
                                                        destination = lien1 + '&statut=1' + lien2 ;
                                                        location.href = destination;
                                                    } " style="font-size: 15px !important;"><?= $line['tReponse'] ?>
                                                </td>
                                                <td onclick="
                                                    var count = window.location.href.split('?').length - 1;
                                                    if(count ==0 ){
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'?statut=2&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');
                                                        location.href = destination;
                                                    }
                                                    else{
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');

                                                        var lien1= destination.split('&statut=')[0];
                                                        var lien2=destination.split('&statut=')[1];
                                                        if(lien2.substring(0,1) != '&'){
                                                            lien2=lien2.substring(1);
                                                        }
                                                        destination = lien1 + '&statut=1' + lien2 ;
                                                        location.href = destination;
                                                    } " style="font-size: 15px !important;"><?= $line['TdemandeClo'] ?>
                                                </td>

                                                <td onclick="
                                                    var count = window.location.href.split('?').length - 1;
                                                    if(count ==0 ){
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'?statut=2&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');
                                                        location.href = destination;
                                                    }
                                                    else{
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');

                                                        var lien1= destination.split('&statut=')[0];
                                                        var lien2=destination.split('&statut=')[1];
                                                        if(lien2.substring(0,1) != '&'){
                                                            lien2=lien2.substring(1);
                                                        }
                                                        destination = lien1 + '&statut=1' + lien2 ;
                                                        location.href = destination;
                                                    } " style="font-size: 15px !important;"><?= $line['TNoreply'] ?>
                                                </td>

                                                <td onclick="
                                                    var count = window.location.href.split('?').length - 1;
                                                    if(count ==0 ){
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'?statut=2&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');
                                                        location.href = destination;
                                                    }
                                                    else{
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');

                                                        var lien1= destination.split('&statut=')[0];
                                                        var lien2=destination.split('&statut=')[1];
                                                        if(lien2.substring(0,1) != '&'){
                                                            lien2=lien2.substring(1);
                                                        }
                                                        destination = lien1 + '&statut=1' + lien2 ;
                                                        location.href = destination;
                                                    } " style="font-size: 15px !important;">
                                                    <?= $line['tReponse'] + $line['TdemandeClo'] + $line['TNoreply'] ?></td>

                                                <td onclick="
                                                    var count = window.location.href.split('?').length - 1;
                                                    if(count ==0 ){
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'?statut=2&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');
                                                        location.href = destination;
                                                    }
                                                    else{
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');

                                                        var lien1= destination.split('&statut=')[0];
                                                        var lien2=destination.split('&statut=')[1];
                                                        if(lien2.substring(0,1) != '&'){
                                                            lien2=lien2.substring(1);
                                                        }
                                                        destination = lien1 + '&statut=1' + lien2 ;
                                                        location.href = destination;
                                                    } " style="font-weight: bold; font-size: 15px !important;">
                                                    <?php
                                                    $avancementTraite = ($NonTraiteBeforeTicket + $line['tReçu']) != 0 ? (($line['tReponse'] + $line['TdemandeClo'] + $line['TNoreply']) / ($NonTraiteBeforeTicket + $line['tReçu'])) * 100 : 0;
                                                    if ($avancementTraite != '') {
                                                        $virgule = explode('.', $avancementTraite);
                                                        if (count($virgule) > 1) {
                                                            $avancementTraiteVal = number_format($avancementTraite, 2, ',', ' ') . '%';
                                                        } else {
                                                            $avancementTraiteVal = number_format($avancementTraite, 0, ',', ' ') . '%';
                                                        }
                                                    }
                                                    echo $avancementTraiteVal;
                                                    ?>

                                                </td>
                                                <td onclick="
                                                    var count = window.location.href.split('?').length - 1;
                                                    if(count ==0 ){
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'?statut=2&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');
                                                        location.href = destination;
                                                    }
                                                    else{
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');

                                                        var lien1= destination.split('&statut=')[0];
                                                        var lien2=destination.split('&statut=')[1];
                                                        if(lien2.substring(0,1) != '&'){
                                                            lien2=lien2.substring(1);
                                                        }
                                                        destination = lien1 + '&statut=1' + lien2 ;
                                                        location.href = destination;
                                                    } " style="font-size: 15px !important;">
                                                    <?= $idContactAsstreinte == 0 || $idContactAsstreinte == $line['idContact'] ? ($NonTraiteBeforeTicket + $line['tReçu']) - ($line['tReponse'] + $line['TdemandeClo'] + $line['TNoreply']) : 0 ?>
                                                </td>
                                                <td onclick="
                                                    var count = window.location.href.split('?').length - 1;
                                                    if(count ==0 ){
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'?statut=2&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');
                                                        location.href = destination;
                                                    }
                                                    else{
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');

                                                        var lien1= destination.split('&statut=')[0];
                                                        var lien2=destination.split('&statut=')[1];
                                                        if(lien2.substring(0,1) != '&'){
                                                            lien2=lien2.substring(1);
                                                        }
                                                        destination = lien1 + '&statut=1' + lien2 ;
                                                        location.href = destination;
                                                    } " style="font-size: 15px !important;">
                                                    <?php
                                                    $avancementNonTraite = ($NonTraiteBeforeTicket + $line['tReçu']) != 0 ? (($NonTraiteBeforeTicket + $line['tReçu'] - ($line['tReponse'] + $line['TdemandeClo'] + $line['TNoreply'])) / ($NonTraiteBeforeTicket + $line['tReçu'])) * 100 : 0;
                                                    if ($avancementNonTraite != '') {
                                                        $virgule = explode('.', $avancementNonTraite);
                                                        if (count($virgule) > 1) {
                                                            $avancementNonTraiteVal = number_format($avancementNonTraite, 2, ',', ' ') . '%';
                                                        } else {
                                                            $avancementNonTraiteVal = number_format($avancementNonTraite, 0, ',', ' ') . '%';
                                                        }
                                                    }
                                                    echo $avancementNonTraiteVal;
                                                    ?>
                                                </td>

                                                <td onclick="
                                                    var count = window.location.href.split('?').length - 1;
                                                    if(count ==0 ){
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'?statut=2&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');
                                                        location.href = destination;
                                                    }
                                                    else{
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');

                                                        var lien1= destination.split('&statut=')[0];
                                                        var lien2=destination.split('&statut=')[1];
                                                        if(lien2.substring(0,1) != '&'){
                                                            lien2=lien2.substring(1);
                                                        }
                                                        destination = lien1 + '&statut=1' + lien2 ;
                                                        location.href = destination;
                                                    } " style="font-weight: bold; font-size: 15px !important;">
                                                    <?= $line['TCloture'] ?>
                                                </td>

                                                <td onclick="
                                                    var count = window.location.href.split('?').length - 1;
                                                    if(count ==0 ){
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'?statut=2&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');
                                                        location.href = destination;
                                                    }
                                                    else{
                                                        var lien= window.location.href.split('employeWbccColoture')[0]+'&employeWbccColoture=<?= $idContact ?>'.replace('dashboard', 'liste');
                                                        var destination=lien.replace('dashboard', 'liste');

                                                        var lien1= destination.split('&statut=')[0];
                                                        var lien2=destination.split('&statut=')[1];
                                                        if(lien2.substring(0,1) != '&'){
                                                            lien2=lien2.substring(1);
                                                        }
                                                        destination = lien1 + '&statut=1' + lien2 ;
                                                        location.href = destination;
                                                    } " style="font-weight: bold; font-size: 15px !important;">
                                                    <?php
                                                    $avancementCloture = ($NonTraiteBeforeTicket + $line['tReçu']) != 0 ? (($NonTraiteBeforeTicket + $line['TCloture']) / ($NonTraiteBeforeTicket + $line['tReçu'])) * 100 : 0;
                                                    if ($avancementCloture != '') {
                                                        $virgule = explode('.', $avancementCloture);
                                                        if (count($virgule) > 1) {
                                                            $avancementClotureVal = number_format($avancementCloture, 2, ',', ' ') . '%';
                                                        } else {
                                                            $avancementClotureVal = number_format($avancementCloture, 0, ',', ' ') . '%';
                                                        }
                                                    }
                                                    echo $avancementClotureVal;
                                                    ?>
                                                </td>
                                            </tr>
                                        <?php
                                            $cpt++;
                                        }

                                        ?>
                                    </tbody>
                                </table>



                            </div>

                        </div>
                    </div>
                </div>



            </div>
        </div>

        <script src="<?= URLROOT ?>/assets/ticket/vendor/libs/jquery/jquery.js"></script>
        <script type="text/javascript" src="<?= URLROOT ?>/assets/ticket/vendor/libs/jquery/jquery.js"></script>
        <script type="text/javascript" src="<?= URLROOT ?>/assets/ticket/vendor/libs/datepicker/jquery-3.5.1.min.js">
        </script>
        <script type="text/javascript" src="<?= URLROOT ?>/assets/ticket/vendor/libs/bootstrap/js/bootstrap.js">
        </script>
        <script type="text/javascript" src="<?= URLROOT ?>/assets/ticket/vendor/libs/datepicker/jquery.timepicker.js">
        </script>
        <script type="text/javascript"
            src="<?= URLROOT ?>/assets/ticket/vendor/libs/datepicker/documentation-assets/bootstrap-datepicker.js">
        </script>
        <script type="text/javascript" src="<?= URLROOT ?>/assets/ticket/js/datepair.js"></script>
        <script type="text/javascript" src="<?= URLROOT ?>/assets/ticket/js/jquery.datepair.js"></script>
        <script type="text/javascript" src="<?= URLROOT ?>/assets/ticket/vendor/libs/select2/select2.js"></script>
        <script src="<?= URLROOT ?>/assets/ticket/vendor/js/bootstrap.js"></script>
        <script src="<?= URLROOT ?>/assets/ticket/js/loader.js"></script>

        <script>
            function dateAstreinteSelect(val) {
                if (val == 2) {
                    var el = document.getElementById('datepairAstreinte');
                    el.style.display = 'block';

                    var el2 = document.getElementById('datepairAstreinteOne');
                    el2.style.display = 'none';
                } else if (val == 1) {
                    var el = document.getElementById('datepairAstreinteOne');
                    el.style.display = 'block';

                    var el1 = document.getElementById('datepairAstreinte');
                    el1.style.display = 'none';
                } else {
                    var el1 = document.getElementById('datepairAstreinte');
                    el1.style.display = 'none';

                    var el2 = document.getElementById('datepairAstreinteOne');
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

            function drawChartStatut() {
                var data = google.visualization.arrayToDataTable([
                    ['Statut', 'Hpourcentage'],
                    ['Non traité',
                        <?= $NonTraiteBeforeTicket + $data['dataStat']['Treçu'] - ($data['dataStat']['Trepondu'] + $data['dataStat']['TdemandeClo'] + $data['dataStat']['TNoreply']) ?>
                    ],
                    ['Traité',
                        <?= intval($data['dataStat']['Trepondu'] + $data['dataStat']['TdemandeClo'] + $data['dataStat']['TNoreply']) ?>
                    ],
                    ['Clôturé', <?= $data['dataStat']['TCloture'] ?>]
                ]);

                var options = {
                    title: '',
                    legend: {
                        position: 'none',
                        alignment: 'start',
                        maxLines: 10

                    },
                    pieSliceText: 'value-and-percentage',
                    pieSliceTextStyle: {
                        color: 'black',

                    },
                    chartArea: {
                        height: '100%',
                        width: '100%',
                    },
                    height: '100%',
                    width: '100%',
                    colors: ['#E1E0DE', '#ff9007', '#28a745']
                };

                var chart = new google.visualization.PieChart(document.getElementById('statutchart'));

                chart.draw(data, options);
            }

            function drawChartStatutEmail() {
                var data = google.visualization.arrayToDataTable([
                    ['Statut', 'Hpourcentage'],
                    ['Non traité',
                        <?= $NonTraiteBefore + $data['dataStatEmail']['Treçu'] - ($data['dataStatEmail']['Trepondu'] + $data['dataStatEmail']['TdemandeClo'] + $data['dataStatEmail']['TNoreply']) ?>
                    ],
                    ['Traité',
                        <?= intval($data['dataStatEmail']['Trepondu'] + $data['dataStatEmail']['TdemandeClo'] + $data['dataStatEmail']['TNoreply']) ?>
                    ],
                ]);

                var options = {
                    title: '',
                    legend: {
                        position: 'none',
                        alignment: 'start',
                        maxLines: 10

                    },
                    pieSliceText: 'value-and-percentage',
                    pieSliceTextStyle: {
                        color: 'black',

                    },
                    chartArea: {
                        height: '100%',
                        width: '100%',
                    },
                    height: '100%',
                    width: '100%',
                    colors: ['#E1E0DE', '#ff9007']
                };

                var chart = new google.visualization.PieChart(document.getElementById('statutchartEmail'));

                chart.draw(data, options);
            }

            $(document).ready(function() {
                var dateAstreinte = document.getElementById('dateAstreinte').value;
                dateAstreinteSelect(dateAstreinte);

                /*var dateCreation=document.getElementById('dateCreation').value;
                var dateCloture=document.getElementById('dateCloture').value;
                var dateDebut=document.getElementById('dateDebut').value;
                var dateFin=document.getElementById('dateFin').value;
                dateCreationSelect(dateCreation);
                dateClotureSelect(dateCloture);
                dateDebutSelect(dateDebut);
                dateFinSelect(dateFin);*/
                $('.select3').select2();

                google.charts.load('current', {
                    'packages': ['corechart']
                });
                google.charts.setOnLoadCallback(drawChartStatut);
                google.charts.setOnLoadCallback(drawChartStatutEmail);

                $('#datepairAstreinte .time').timepicker({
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

                $('#datepairAstreinte .date').datepicker({
                    'format': 'dd-mm-yyyy',
                    'autoclose': true,
                    'endDate': '<?= date('d-m-Y') ?>',
                    'weekStart': 1,

                });


                $('#datepairAstreinteOne .date').datepicker({
                    'format': 'dd-mm-yyyy',
                    'autoclose': true,
                    'endDate': '<?= date('d-m-Y') ?>',
                    'weekStart': 1,

                });

                var basicExampleEl = document.getElementById('datepairAstreinte');
                var datepair = new Datepair(basicExampleEl);

                /*$('#datepairCreation .time').timepicker({
                    'showDuration': true,
                    'timeFormat': 'H:i',
                    'step' : 1,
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
                    'step' : 1,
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
                    'step' : 1,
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
                datepair = new Datepair(basicExampleEl);*/

            });
        </script>