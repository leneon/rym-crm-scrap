<?php
$roleUser = $_SESSION["connectedUser"]->idRole;
$idRole = $roleUser;
$hiddenFiltreContact = ($roleUser == "1"  || $_SESSION["connectedUser"]->isDirecteurCommercial == 1) ? "" : "hidden";
$idUser = $_SESSION["connectedUser"]->idUtilisateur;


$hiddenStat = ($_SESSION["connectedUser"]->libelleRole != "Gestionnaire EXTERNE" && $_SESSION["connectedUser"]->role != "27") ? "" : "hidden";

// var_dump($_SESSION["connectedUser"]);

?>
<!-- Ajout des bibliothèques nécessaires -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Style pour les graphiques -->
<style>
    .chart {
        position: relative;
        border: 1px solid #ddd;
        background-color: #f9f9f9;
    }

    canvas {
        display: block;
        width: 100%;
        height: 100%;
    }
</style>

<input type="hidden" name="" id="idUser" value=<?= $hiddenFiltreContact == "" ? "" : $idUser ?>>

<div class="section-title">
    <div class="row">
        <div class="col-md-6">
            <h2><span><i class="fas fa-fw fa-folder" style="color: #c00000"></i></span> Tableau de bord CRM
            </h2>
        </div>
    </div>
</div>


<div class="card mt-0">
    <div class="col-md-12">
        <div class="accordion-body pt-3 pb-3 pr-3" style="box-shadow: none !important;">

            <form method="GET" id="msform" action="<?= linkTo('TdbCrm', 'indexTdbCrm') ?>">
                <div class="row" style="width: 100%; margin: auto;">
                    <!-- Site dropdown -->
                    <div class="col-md-3">
                        <fieldset>
                            <legend
                                class='text-white col-md-12 text-uppercase font-weight-bold text-center py-2 badge bg-dark mx-0'>
                                SITE
                            </legend>
                            <div class="card">
                                <select id="site" name="site" class="form-control">
                                    <option value="0" disabled>--Choisir--</option>
                                    <option value="tous" <?= ($site == "tous" || $site == "") ? 'selected' : '' ?>>Tous
                                    </option>
                                    <?php foreach ($sites as $s): ?>
                                        <option value="<?= $s->idSite ?>" <?= ($site == $s->idSite) ? 'selected' : '' ?>>
                                            <?= $s->nomSite ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </fieldset>
                    </div>

                    <!-- <div class="col-md-3">
                        <fieldset>
                            <legend class='text-white col-md-12 text-uppercase font-weight-bold text-center py-2 badge bg-dark mx-0'>
                                ETAPE CRM
                            </legend>
                            <div class="card">
                                <select id="statut" name="statut" class="form-control" data-live-search="true">
                                    <option value="" disabled>--Choisir--</option>
                                    <option value="tous" selected>Tous</option>
                                    <option value="enCours">En cours</option>
                                    <option value="attenteCloture">Attente de clôture</option>
                                    <option value="1">1- Prise de contact</option>
                                    <option value="2">2- Analyse des besoins</option>
                                    <option value="3">3- Proposition commerciale</option>
                                    <option value="4">4- Négociation</option>
                                    <option value="5">5- Finalisation</option>
                                </select>
                            </div>
                        </fieldset>
                    </div> -->

                    <!-- <div class="col-md-2">
                        <fieldset>
                            <legend class='text-white col-md-12 text-uppercase font-weight-bold text-center py-2 badge bg-dark mx-0'>
                                TYPE ACTIVITÉ
                            </legend>
                            <div class="card">
                                <select id="typeIntervention" name="typeIntervention" class="form-control" data-live-search="true">
                                    <option value="0" disabled>--Choisir--</option>
                                    <option value="tous" selected>Tous</option>
                                    <option value="AMO">A.M.O.</option>
                                    <option value="SINISTRE">Sinistres</option>
                                </select>
                            </div>
                        </fieldset>
                    </div> -->

                    <!-- Gestionnaire dropdown -->
                    <div class="col-md-3">
                        <fieldset>
                            <legend
                                class='text-white col-md-12 text-uppercase font-weight-bold text-center py-2 badge bg-dark mx-0'>
                                Utilisateurs
                            </legend>
                            <div class="card">
                                <select id="gestSelection" name="gestionnaire" class="form-control"
                                    data-live-search="true">
                                    <option value="tous" <?= ($gestionnaire === "tous") ? 'selected' : '' ?>>Tous
                                    </option>
                                    <?php foreach ($gestionnaires as $g): ?>
                                        <option value="<?= $g->idUtilisateur ?>"
                                            <?= ($gestionnaire == $g->idUtilisateur) ? 'selected' : '' ?>>
                                            <?= $g->prenomContact ?> <?= $g->nomContact ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </fieldset>
                    </div>

                    <!-- Date period selection -->
                    <div class="col-md-3">
                        <div class="row">
                            <fieldset>
                                <legend
                                    class='text-white col-md-12 text-uppercase font-weight-bold text-center py-2 badge bg-dark mx-0'>
                                    Date
                                </legend>
                                <div class="card">
                                    <select name="periode" id="periode" class="form-control"
                                        onchange="onChangePeriode()">
                                        <option value="all" <?= ($periode == 'all' ? 'selected' : '') ?>>Tous</option>
                                        <option value="today" <?= ($periode == 'today' ? 'selected' : '') ?>>Aujourd'hui
                                        </option>
                                        <option value="semaine" <?= ($periode == 'semaine' ? 'selected' : '') ?>>Semaine
                                            en cours</option>
                                        <option value="mois" <?= ($periode == 'mois' ? 'selected' : '') ?>>Mois en cours
                                        </option>
                                        <option value="trimestre" <?= ($periode == 'trimestre' ? 'selected' : '') ?>>
                                            Trimestre en cours</option>
                                        <option value="semestre" <?= ($periode == 'semestre' ? 'selected' : '') ?>>
                                            Semestre en cours</option>
                                        <option value="annuel" <?= ($periode == 'annuel' ? 'selected' : '') ?>>Année en
                                            cours</option>
                                        <option value="day" <?= ($periode == 'day' ? 'selected' : '') ?>>A la date :
                                        </option>
                                        <option value="perso" <?= ($periode == 'perso' ? 'selected' : '') ?>>
                                            Personnaliser</option>
                                    </select>
                                    <div class="card mt-0" id="changeperso"
                                        <?= ($periode == 'perso' || $periode == 'day' ? '' : 'hidden') ?>>
                                        <div class="row mt-0">
                                            <div class="col-md-12" id="date1">
                                                Du
                                                <input type="date" name="date1" id="date1Input"
                                                    value="<?= $date1 ? $date1 : date('Y-m-d') ?>" class="form-control">
                                            </div>
                                            <div class="col-md-12" id="date2"
                                                <?= ($periode == 'day' ? 'hidden' : '') ?>>
                                                Au
                                                <input type="date" name="date2" id="date2Input"
                                                    value="<?= $date2 ? $date2 : date('Y-m-d') ?>" class="form-control">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </fieldset>
                        </div>
                        <!-- Date selection elements -->

                    </div>

                    <!-- Filtre table -->
                    <div class="col-md-3">
                        <fieldset>
                            <legend
                                class='text-white col-md-12 text-uppercase font-weight-bold text-center py-2 badge bg-dark mx-0'>
                                TYPE D'ENTITÉ
                            </legend>
                            <div class="card">
                                <select id="entityType" name="entityType" class="form-control">
                                    <option hidden value="all"
                                        <?= ($entityType == 'all' || $entityType == "") ? 'selected' : '' ?>>Tous
                                    </option>
                                    <option value="company" <?= ($entityType == 'company') ? 'selected' : '' ?>>Sociétés
                                        uniquement</option>
                                    <option hidden value="contact" <?= ($entityType == 'contact') ? 'selected' : '' ?>>
                                        Contacts
                                        uniquement</option>
                                </select>
                            </div>
                        </fieldset>
                    </div>

                    <!-- Filter button -->
                    <div class="col-md-2 offset-5 col-xs-12 mt-3">
                        <button type="submit" class="btn btn-primary form-control">FILTRER</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="mt-5 mb-4 card py-2 bg-danger text-white rounded font-weight-bold shadow-sm">
    <div class="row col-md-12 mx-0">
        <div class="row col-md-3 mx-0">
            <div class="col-md-6 my-auto text-center">
                <i class="fas fa-envelope bounce" style="font-size: 22px;"></i>
                Mails : <span><?= $nbMails["total"] ?></span>
            </div>
            <div class="col-md-6 text-center">
                <div class="row col-md-12 p-1 space-x-1">
                    <i class="fas fa-arrow-up"></i>
                    <span><?= $nbMails["sortant"] ?></span>
                </div>
                <div class="row col-md-12 p-1 space-x-1">
                    <i class="fas fa-arrow-down"></i>
                    <span><?= $nbMails["entrant"] ?></span>
                </div>
            </div>
        </div>
        <div class="row col-md-3 mx-0">
            <div class="col-md-6 my-auto text-center">
                <i class="fas fa-phone-alt bounce" style="font-size: 22px;"></i>
                Appels : <span><?= $nbAppels["total"] ?></span>
            </div>
            <div class="col-md-6 text-center">
                <div class="row col-md-12 p-1 space-x-1">
                    <i class="fas fa-arrow-up"></i>
                    <span><?= $nbAppels["sortant"] ?></span>
                </div>
                <div class="row col-md-12 p-1 space-x-1">
                    <i class="fas fa-arrow-down"></i>
                    <span><?= $nbAppels["entrant"] ?></span>
                </div>
            </div>
        </div>
        <div class="row col-md-4 mx-0">
            <div class="col-md-6 my-auto text-center">
                <i class="fas fa-comment bounce" style="font-size: 22px;"></i>
                Messages : <span><?= $nbMessages["total"] ?></span>
            </div>
            <div class="col-md-6 text-center">
                <div class="row col-md-12 p-1 space-x-1">
                    <i class="fas fa-arrow-up"></i>
                    <span><?= $nbMessages["sortant"] ?></span>
                </div>
                <div class="row col-md-12 p-1 space-x-1">
                    <i class="fas fa-arrow-down"></i>
                    <span><?= $nbMessages["entrant"] ?></span>
                </div>
            </div>
        </div>
        <div class="row col-md-2 mx-0 my-auto space-x-1">
            <i class="fas fa-tasks bounce" style="font-size: 22px;"></i>
            <span> Total : <?= $Total ?> taches </span>
        </div>
    </div>
</div>

<div class="row mt-2">
    <div class="col-md-12">
        <div class="card">
            <div class="modal-content">
                <div class="card-header bg-secondary text-white">
                    <div class="row">
                        <div class="col-md-12">
                            <h2 class="text-center font-weight-bold">Nombre d'activités réalisées par gestionnaire</h2>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive col-md-12 offset-0">
                        <table class="table table-bordered" id="tabledata" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>N°</th>
                                    <th>Gestionnaire</th>
                                    <?php foreach ($activites as $activite): ?>
                                        <?php if ($activite->codeActivity >= 1 && $activite->codeActivity <= 5): ?>
                                            <th>Nb de Tâches '<?= $activite->libelleActivity ?>'</th>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                    <th>Total activités</th>
                                </tr>
                            </thead>
                            <tbody id="tableStat">
                                <?php $i = 0; ?>
                                <?php foreach ($tabGes as $idGest => $gest): ?>
                                    <?php $i++; ?>
                                    <tr>
                                        <td><?= $i ?></td>
                                        <td><?= $gest->prenomContact ?? '' ?> <?= $gest->nomContact ?? '' ?></td>
                                        <?php foreach ($activites as $activite): ?>
                                            <?php if ($activite->codeActivity >= 1 && $activite->codeActivity <= 5): ?>
                                                <td id="<?= $activite->codeActivity ?>_<?= $idGest ?>">
                                                    <?= $gest->codes[$activite->codeActivity] ?? 0 ?></td>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                        <td id="total_<?= $idGest ?>"><?= $gest->Total ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="font-weight-bold bg-primary text-white">
                                    <td colspan="2">TOTAL</td>
                                    <?php foreach ($activites as $activite): ?>
                                        <?php if ($activite->codeActivity >= 1 && $activite->codeActivity <= 5): ?>
                                            <td id="total_col_<?= $activite->codeActivity ?>">0</td>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                    <td id="total_all">0</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- La partie chartsGen contenant les graphiques -->
<div class="row" id="chartsGen">
    <?php
    // Fonction pour générer une section graphique
    function generateChartSection($code, $libelle, $total, $index)
    {
        $type = strtolower(str_replace(' ', '', $libelle));
        if ($code < 0) {
            $type = 'communication';
        } else {
            switch ($code) {
                case 1:
                    $type = 'contact';
                    break;
                case 2:
                    $type = 'analyse';
                    break;
                case 3:
                    $type = 'proposition';
                    break;
                case 4:
                    $type = 'negociation';
                    break;
                case 5:
                    $type = 'finalisation';
                    break;
                default:
                    $type = strtolower(str_replace(' ', '', $libelle));
            }
        }

        return <<<EOT
        <div  class="col-md-12 mt-3 p-2" style="height: 58vh;">
            <div class="card-header bg-danger font-weight-bold text-white">
                <div class="row">
                    <span class="col-md-10">
                        $index. Activités réalisées : $libelle
                    </span>
                    <span class="col-md-1">Total <span id="total_$code">$total</span></span>
                    <button hidden class="col-md-1 btn btn-secondary" onclick="ListOP('$code', '$type')">Liste</button>
                </div>
            </div>
            <div class="card chart p-2" style="height: 80%;" id="chart_$code">
                <canvas id="myChart_$code" style="width:100%; height:100%;"></canvas>
            </div>
        </div>
EOT;
    }

    // Générer les sections pour les activités
    $index = 1;
    foreach ($activites as $activite) {
        if ($activite->codeActivity >= 1 && $activite->codeActivity <= 5) {
            $total = $tabTotalAllOP[$activite->codeActivity] ?? 0;
            echo generateChartSection($activite->codeActivity, $activite->libelleActivity, $total, $index);
            $index++;
        }
    }

    // Générer les sections pour les communications
    echo generateChartSection(-1, "Mails", $nbMails["total"], $index++);
    echo generateChartSection(-2, "Appels", $nbAppels["total"], $index++);
    echo generateChartSection(-3, "Messages", $nbMessages["total"], $index++);
    ?>
</div>

<!-- Script JavaScript pour les graphiques -->
<script>
    var role = "<?= $_SESSION["connectedUser"]->role ?>";
    var isAdmin = "<?= ($_SESSION["connectedUser"]->role == '1' || $_SESSION["connectedUser"]->role == '2') ? '1' : '0' ?>";

    $(document).ready(function() {
        // Initialiser DataTable
        $('#tabledata').DataTable({
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.25/i18n/French.json"
            },
            "ordering": true,
            "paging": true,
            "pageLength": 20,
            "info": true,
            "searching": true,
            "drawCallback": function() {
                calculateColumnTotals(); // Calcule les totaux après chaque redessinage du tableau
            }
        });

        // Calculer les totaux immédiatement après le chargement initial
        calculateColumnTotals();

        // Code de débogage pour vérifier les éléments canvas
        console.log("Éléments canvas disponibles :");
        <?php foreach ($activites as $activite): ?>
            <?php if ($activite->codeActivity >= 1 && $activite->codeActivity <= 5): ?>
                console.log("Canvas myChart_<?= $activite->codeActivity ?> : ", document.getElementById(
                    'myChart_<?= $activite->codeActivity ?>'));
            <?php endif; ?>
        <?php endforeach; ?>
        console.log("Canvas myChart_-1 : ", document.getElementById('myChart_-1'));
        console.log("Canvas myChart_-2 : ", document.getElementById('myChart_-2'));
        console.log("Canvas myChart_-3 : ", document.getElementById('myChart_-3'));

        // Initialiser les graphiques
        chartjsOP();

        // Écouter les changements de période
        $('#periode').on('change', function() {
            onChangePeriode();
        });
    });

    function onChangePeriode() {
        var periode = $('#periode').val();
        if (periode == 'perso' || periode == 'day') {
            $('#changeperso').removeAttr('hidden');
            if (periode == 'day') {
                $('#date2').attr('hidden', true);
                $('#legendPeriode').text('A la date du');
            } else {
                $('#date2').removeAttr('hidden');
                $('#legendPeriode').text('Personnaliser');
            }
        } else {
            $('#changeperso').attr('hidden', true);
        }
    }

    function chartjsOP() {
        try {
            console.log("Début de la génération des graphiques");

            // Conversion des données PHP en JavaScript
            var tabGesData = <?= json_encode($tabGes) ?>;
            var tabTotalAllOP = <?= json_encode($tabTotalAllOP) ?>;
            var activites = <?= json_encode($activites) ?>;
            var entityType = "<?= $entityType ?>"; // Récupérer le type d'entité actuel

            console.log("Type d'entité actuel pour les graphiques : " + entityType);

            // Fonction de génération de graphique
            function generateChart(code, libelle) {
                try {
                    console.log("Génération du graphique pour " + libelle + " (code: " + code + ")");
                    var canvasElement = document.getElementById('myChart_' + code);

                    if (!canvasElement) {
                        console.error("L'élément canvas myChart_" + code + " n'existe pas");
                        return;
                    }

                    var ctx = canvasElement.getContext('2d');
                    if (!ctx) {
                        console.error("Impossible d'obtenir le contexte 2d pour myChart_" + code);
                        return;
                    }

                    // Préparer les données pour le graphique
                    var labels = [];
                    var data = [];
                    var backgroundColor = [];

                    // Parcourir tous les gestionnaires pour ce code d'activité
                    for (var idGest in tabGesData) {
                        if (tabGesData.hasOwnProperty(idGest)) {
                            var gest = tabGesData[idGest];
                            var nom = (gest.prenomContact || '') + ' ' + (gest.nomContact || '');
                            if (nom.trim() === '') {
                                nom = 'Gestionnaire ' + idGest;
                            }

                            var val = 0;
                            if (gest.codes && gest.codes.hasOwnProperty(code)) {
                                val = gest.codes[code];
                            }

                            labels.push(nom + " : " + val);
                            data.push(val);
                            backgroundColor.push(gest.color || getRandomColor());
                        }
                    }

                    // Si aucune donnée, ajouter une valeur par défaut
                    if (data.length === 0 || data.every(function(v) {
                            return v === 0;
                        })) {
                        labels = ["Aucune donnée"];
                        data = [0];
                        backgroundColor = ["#cccccc"];
                    }

                    // Créer le graphique
                    new Chart(ctx, {
                        type: 'pie',
                        data: {
                            labels: labels,
                            datasets: [{
                                data: data,
                                backgroundColor: backgroundColor,
                                hoverOffset: 4
                            }]
                        },
                        options: {
                            aspectRatio: 2,
                            responsive: true,
                            legend: {
                                display: true,
                                position: 'left',
                                align: "end"
                            },
                            tooltips: {
                                callbacks: {
                                    label: function(tooltipItem, data) {
                                        return data.labels[tooltipItem.index];
                                    }
                                }
                            },
                            elements: {
                                arc: {
                                    borderWidth: 1,
                                    borderColor: '#fff'
                                }
                            }
                        }
                    });

                    // Mettre à jour le total dans l'en-tête si nécessaire
                    var totalElement = document.getElementById('total_' + code);
                    if (totalElement) {
                        var total = tabTotalAllOP[code] || data.reduce(function(a, b) {
                            return a + b;
                        }, 0);
                        totalElement.textContent = total;
                    }

                    console.log("Graphique " + code + " généré avec succès");
                } catch (error) {
                    console.error("Erreur lors de la génération du graphique " + code + ":", error);
                }
            }

            // Fonction pour générer une couleur aléatoire (fallback)
            function getRandomColor() {
                var r = Math.floor(Math.random() * 200) + 55;
                var g = Math.floor(Math.random() * 200) + 55;
                var b = Math.floor(Math.random() * 200) + 55;
                return 'rgb(' + r + ',' + g + ',' + b + ')';
            }

            // Générer les graphiques pour les activités CRM
            for (var i = 0; i < activites.length; i++) {
                var activite = activites[i];
                if (activite.codeActivity >= 1 && activite.codeActivity <= 5) {
                    generateChart(activite.codeActivity, activite.libelleActivity);
                }
            }

            // Générer les graphiques pour les communications
            generateChart(-1, "Mails");
            generateChart(-2, "Appels");
            generateChart(-3, "Messages");

            console.log("Fin de la génération des graphiques");
        } catch (error) {
            console.error("Erreur globale lors de la génération des graphiques:", error);
        }
    }

    // Fonction pour calculer les totaux des colonnes
    function calculateColumnTotals() {
        // Récupérer toutes les activités
        var activites = <?= json_encode($activites) ?>;
        var entityType = "<?= $entityType ?>"; // Récupérer le type d'entité depuis PHP

        console.log("Calcul des totaux pour le type d'entité : " + entityType);

        // Pour chaque activité, calculer le total de la colonne
        activites.forEach(function(activite) {
            if (activite.codeActivity >= 1 && activite.codeActivity <= 5) {
                var total = 0;
                // Parcourir toutes les lignes pour additionner les valeurs
                $("#tableStat tr").each(function() {
                    var cellValue = parseInt($(this).find("td[id^='" + activite.codeActivity + "_']")
                        .text()) || 0;
                    total += cellValue;
                });
                // Mettre à jour la cellule de total pour cette colonne
                $("#total_col_" + activite.codeActivity).text(total);
            }
        });

        // Calculer le total général des activités
        var grandTotal = 0;
        $("#tableStat tr").each(function() {
            var rowTotal = parseInt($(this).find("td[id^='total_']").text()) || 0;
            grandTotal += rowTotal;
        });
        // Mettre à jour la cellule de total général
        $("#total_all").text(grandTotal);

        // Mettre à jour les totaux des charts également
        updateChartTotals();
    }

    // Fonction pour mettre à jour les totaux des graphiques
    function updateChartTotals() {
        var totals = {};

        // Récupérer les activités
        var activites = <?= json_encode($activites) ?>;

        // Pour chaque activité, récupérer le total depuis la ligne de total du tableau
        activites.forEach(function(activite) {
            if (activite.codeActivity >= 1 && activite.codeActivity <= 5) {
                totals[activite.codeActivity] = parseInt($("#total_col_" + activite.codeActivity).text()) || 0;
            }
        });

        // Ajouter les communications
        totals[-1] = parseInt($("#total_mails").text()) || <?= $nbMails["total"] ?>;
        totals[-2] = parseInt($("#total_appels").text()) || <?= $nbAppels["total"] ?>;
        totals[-3] = parseInt($("#total_messages").text()) || <?= $nbMessages["total"] ?>;

        // Mettre à jour les totaux dans les en-têtes des graphiques
        for (var code in totals) {
            if (totals.hasOwnProperty(code)) {
                var totalElement = document.getElementById('total_' + code);
                if (totalElement) {
                    totalElement.textContent = totals[code];
                }
            }
        }

        // Mettre à jour le total global des tâches
        var totalTasks = totals[-1] + totals[-2] + totals[-3];
        $("#total_tasks").text(totalTasks);
    }

    // Fonction pour afficher la liste des activités
    function ListOP(code, type) {
        window.location.href = "<?= URLROOT ?>/liste-activities?code=" + code + "&type=" + type;
    }
</script>