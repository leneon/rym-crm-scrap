<?php
$idRole = $_SESSION["connectedUser"]->idRole;
$hiddenFiltreContact = ($idRole == "1" || $idRole == "2") ? "" : "hidden";
$idUser = $_SESSION["connectedUser"]->idUtilisateur;
?>
<style>
    .section-header {
        background-color: #f8f9fa;
        padding: 10px;
        margin-bottom: 15px;
        border-left: 4px solid #007bff;
    }

    .text-muted-info {
        color: #6c757d;
        font-style: italic;
    }

    #tabledataActivity tbody tr:hover {
        background-color: #e6f0ff !important;
        /* Couleur bleue pâle */
        cursor: pointer;
    }
</style>

<div class="container-fluid">
    <div class="section-title mb-4">
        <h2><span><i class="fas fa-fw fa-folder" style="color: #0A1F44 "></i></span> GESTION DES TACHES</h2>
    </div>
    <div class="card mt-0">
        <div class="col-md-12">
            <div class="accordion-body pt-3 pb-3 pr-3" style="box-shadow: none !important;">
                <form method="GET" action="">
                    <div class="row">
                        <div class="col-md-2">
                            <fieldset>
                                <legend
                                    class='text-white col-md-12 text-uppercase font-weight-bold text-center py-2 badge bg-dark mx-0'>
                                    site </legend>
                                <div class="card ">
                                    <select id="typeOpSelected" name="site" class="form-control"
                                        data-live-search="true">
                                        <option value="0" disabled selected>--Choisir--</option>
                                        <!-- LISTE SITE -->
                                        <?php
                                        $i = 0;
                                        foreach ($sites as $sit) {
                                            $i++;
                                            if ((!($idRole == "1" || $idRole == "2") && $_SESSION["connectedUser"]->nomSite == $sit->nomSite) || ($idRole == "1" || $idRole == "2")) {
                                        ?>
                                                <option <?= $site == $sit->idSite ? "selected" : "" ?>
                                                    value="<?= $sit->idSite ?>">
                                                    <?= $sit->nomSite ?></option>
                                        <?php
                                            }
                                        } ?>
                                        <option value="" <?= $site == "" ? "selected" : "" ?>
                                            <?= $idRole == "1" || $idRole == "2"  || $idRole == "9" || $idRole == "8" ||  $_SESSION["connectedUser"]->isAccessAllOP == "1" ||  $_SESSION["connectedUser"]->isAccessAllOP == "1"  ?  "" : "hidden" ?>>
                                            Tous
                                        </option>
                                    </select>
                                </div>
                            </fieldset>
                        </div>

                        <div class="col-md-2">
                            <fieldset>
                                <legend
                                    class='text-white col-md-12 text-uppercase font-weight-bold text-center py-2 badge bg-dark mx-0'>
                                    <?= "Commerciaux" ?> </legend>
                                <div class="card">
                                    <select id="gestionnaireSelected" name="gestionnaire" class="form-control"
                                        data-live-search="true">
                                        <option value="0" disabled selected>--Choisir--</option>
                                        <option value="" <?= $gestionnaire == "" ? "selected" : "" ?>
                                            <?= $idRole == "1" || $idRole == "2"  || $idRole == "9" || $idRole == "25" || $idRole == "8" ||  $_SESSION["connectedUser"]->isAccessAllOP == "1" ||  $_SESSION["connectedUser"]->isAccessAllOP == "1"  ?  "" : "hidden" ?>>
                                            Tous
                                        </option>
                                        <?php
                                        $i = 1;
                                        foreach ($gestionnaires as $ges) { {
                                        ?>
                                                <option <?= $gestionnaire == $ges->idUtilisateur ? "selected" : "" ?>
                                                    value="<?= $ges->idUtilisateur ?>">
                                                    <?= $ges->fullName ?></option>
                                        <?php
                                            }
                                        } ?>
                                    </select>
                                </div>
                            </fieldset>
                        </div>

                        <div class="col-md-2">
                            <fieldset>
                                <legend
                                    class='text-white col-md-12 text-uppercase font-weight-bold text-center py-2 badge bg-dark mx-0'>
                                    Type </legend>
                                <div class="card ">
                                    <select name="type" id="type" class="form-control">

                                        <option value="aFaire" <?= $type == 'aFaire' ? "selected" : "" ?>>A faire
                                        </option>
                                        <option value="termine" <?= $type == 'termine' ? "selected" : "" ?>>Terminées
                                        </option>
                                        <option value="retard" <?= $type == 'retard' ? "selected" : "" ?>>En retard
                                        </option>
                                        <option value="" <?= $type == '' ? "selected" : "" ?>>Tous</option>
                                    </select>
                                </div>
                            </fieldset>
                        </div>

                        <div class="col-md-2">
                            <fieldset>
                                <legend
                                    class='text-white col-md-12 text-uppercase font-weight-bold text-center py-2 badge bg-dark mx-0'>
                                    Nom de la tâche </legend>
                                <div class="card ">
                                    <select name="codeActivity" id="codeActivity" class="form-control">
                                        <option value="" <?= $codeActivity == "" ? 'Selected' : '' ?>>Tous</option>
                                        <?php
                                        foreach ($typeTaches as $key => $tache) { ?>
                                            <option value="<?= $tache->codeActivity ?>"
                                                <?= $codeActivity == $tache->codeActivity ? 'Selected' : '' ?>>
                                                <?= ($key + 1) . "-" . $tache->libelleActivity ?>
                                            </option>
                                        <?php   }
                                        ?>
                                    </select>
                                </div>
                            </fieldset>
                        </div>

                        <div class="col-md-2">
                            <fieldset>
                                <legend
                                    class='text-white col-md-12 text-uppercase font-weight-bold text-center py-2 badge bg-dark mx-0'>
                                    Période </legend>
                                <div class="card ">
                                    <select name="periode" id="periode" class="form-control">
                                        <option value="" <?= $periode == '' ? "selected" : "" ?>>Toutes les dates
                                        </option>
                                        <option value="today" <?= $periode == 'today' ? "selected" : "" ?>>Aujourd'hui
                                        </option>
                                        <option value="semaine" <?= $periode == 'semaine' ? "selected" : "" ?>>Cette
                                            Semaine
                                        </option>
                                        <option value="mois" <?= $periode == 'mois' ? "selected" : "" ?>>Ce mois
                                        </option>
                                        <option value="trimestre" <?= $periode == 'trimestre' ? "selected" : "" ?>>Ce
                                            trimestre</option>
                                        <option value="semestre" <?= $periode == 'semestre' ? "selected" : "" ?>>Ce
                                            semestre
                                        </option>
                                        <option value="annuel" <?= $periode == 'annuel' ? "selected" : "" ?>>Cette année
                                        </option>
                                        <option value="jour" <?= $periode == 'jour' ? "selected" : "" ?>>A la date du :
                                        </option>
                                        <option value="perso" <?= $periode == 'perso' ? "selected" : "" ?>>Personnaliser
                                        </option>
                                    </select>
                                    <div class="row mt-2" id="changeperso"
                                        <?= $periode == "perso" ||  $periode == "jour" ? "" : "hidden" ?>>
                                        <div class="col-md-12" id="date1">
                                            <input type="date" name="date1" id="date1Input" value="<?= $date1  ?>"
                                                class="form-control">
                                        </div>
                                        <div class="col-md-12" id="date2" <?= $periode == "jour" ? "hidden" : "" ?>>
                                            Au
                                            <input type="date" name="date2" id="date2Input" value="<?= $date2  ?>"
                                                class="form-control">
                                        </div>
                                    </div>
                                </div>
                            </fieldset>
                        </div>

                        <div class="col-md-2">
                            <fieldset>
                                <legend
                                    class='text-white col-md-12 text-uppercase font-weight-bold text-center py-2 badge bg-dark mx-0'>
                                    Date de Réalisation </legend>
                                <div class="card ">
                                    <select name="periodeRealise" id="periodeRealise" class="form-control">
                                        <option value="" <?= $periodeRealise == '' ? "selected" : "" ?>>Toutes les dates
                                        </option>
                                        <option value="today" <?= $periodeRealise == 'today' ? "selected" : "" ?>>
                                            Aujourd'hui
                                        </option>
                                        <option value="semaine" <?= $periodeRealise == 'semaine' ? "selected" : "" ?>>
                                            Cette
                                            Semaine
                                        </option>
                                        <option value="mois" <?= $periodeRealise == 'mois' ? "selected" : "" ?>>Ce mois
                                        </option>
                                        <option value="trimestre"
                                            <?= $periodeRealise == 'trimestre' ? "selected" : "" ?>>Ce
                                            trimestre</option>
                                        <option value="semestre" <?= $periodeRealise == 'semestre' ? "selected" : "" ?>>
                                            Ce
                                            semestre
                                        </option>
                                        <option value="annuel" <?= $periodeRealise == 'annuel' ? "selected" : "" ?>>
                                            Cette
                                            année
                                        </option>
                                        <option value="jour" <?= $periodeRealise == 'jour' ? "selected" : "" ?>>A la
                                            date du
                                            :
                                        </option>
                                        <option value="perso" <?= $periodeRealise == 'perso' ? "selected" : "" ?>>
                                            Personnaliser
                                        </option>
                                    </select>
                                    <div class="row mt-2" id="changepersoRealise"
                                        <?= $periodeRealise == "perso" ||  $periodeRealise == "jour" ? "" : "hidden" ?>>
                                        <div class="col-md-12" id="dateRealise1">
                                            <input type="date" name="dateRealise1" id="dateRealise1Input"
                                                value="<?= $dateRealise1  ?>" class="form-control">
                                        </div>
                                        <div class="col-md-12" id="dateRealise2"
                                            <?= $periodeRealise == "jour" ? "hidden" : "" ?>>
                                            Au
                                            <input type="date" name="dateRealise2" id="dateRealise2Input"
                                                value="<?= $dateRealise2  ?>" class="form-control">
                                        </div>
                                    </div>
                                </div>
                            </fieldset>
                        </div>
                        <div class="col-md-2 offset-5 col-xs-12">
                            <button type="submit" class="btn btn-primary form-control">FILTRER</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- DataTales Example -->
    <div class="card shadow mb-4">

        <div class="card-header py-3 text-center">
            <div class="row">
                <h3 class=" mt-2 font-weight-bold text-primary offset-md-3 col-md-4">
                    <font style="vertical-align: inherit;">
                        <font style="vertical-align: inherit;" id="titre">
                        </font>
                    </font>
                </h3>
            </div>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <div class="row col-md-12" id="divBtnTransferer" style="display:none">
                    <button <?= ($idRole == "1" || $idRole == "2") ? "" : "hidden" ?>
                        class="ml-3 btn btn-warning col-md-1" onclick="ouvrirModalTransfert()"
                        id="compteurSelection">Transférer à</button>

                    <button hidden type="button" rel="tooltip" title="Clôturer l'ensemble des tâches selectionnées"
                        onclick="onClickCloturerAllTache()" class="ml-3 btn btn-sm btn-danger btn-simple"
                        id="btnExporter">
                        <i class="fas fa-close" style="color: #ffffff"></i>
                        <?= $hiddenFiltreContact == "" ? "Clôturer" : "Demande de Clôture" ?>
                    </button>
                </div>
                <table class="table table-bordered display" id="tabledataActivity" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>
                                <input onclick="selecterToutesLesTaches()" type="checkbox" name="selectAllTaches"
                                    id="selectAllTaches">
                            </th>
                            <th>#</th>
                            <th>Action</th>
                            <th>Voir</th>
                            <th>Type</th>
                            <th>Contact</th>
                            <th>Comapny</th>
                            <th>Libellé tâche</th>
                            <th>Planifie Pour</th>
                            <th>Site</th>
                            <th>Date Début</th>
                            <th>Date Fin</th>
                            <th>Date Réalisation</th>
                            <th>En Retard</th>
                            <th>Nb Jours Retard</th>
                            <th>A cloturer</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal pour le transfert des tâches - Avec checkboxes pour sélectionner plusieurs destinataires -->
    <div class="modal fade" id="modalTransfert" tabindex="-1" role="dialog" aria-labelledby="modalTransfertLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalTransfertLabel">Transférer les tâches sélectionnées</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Sélectionner un ou plusieurs destinataires</label>
                        <div style="max-height: 300px; overflow-y: auto;" class="border rounded p-2">
                            <?php foreach ($allGestionnaires as $commercial): ?>
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input destinataire-checkbox"
                                        id="dest_<?= $commercial->idUtilisateur ?>"
                                        value="<?= $commercial->idUtilisateur ?>">
                                    <label class="custom-control-label" for="dest_<?= $commercial->idUtilisateur ?>">
                                        <?= $commercial->fullName ?? ($commercial->firstName . ' ' . $commercial->lastName) ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-primary" onclick="transfererTaches()">Transférer</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal validation document (tâches Pipeline V2) -->
<div class="modal fade" id="docValidationModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#0A1F44;color:#fff;">
                <h5 class="modal-title" id="docValidationModalLabel">
                    <i class="fas fa-file-signature mr-2"></i>Validation du document
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="docValidationModalBody" style="max-height:65vh;overflow-y:auto;">
                <div class="text-center py-4"><div class="spinner-border text-primary"></div></div>
            </div>
            <div class="modal-footer" id="docValidationModalFooter">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>


<script>
    // Variable globale pour stocker les IDs des tâches sélectionnées
    let tachesSelectionnees = new Set();

    $(document).ready(function() {
        // console.log("Document prêt");
        const table = $('#tabledataActivity').DataTable({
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
            },
            "processing": true,
            "serverSide": true,
            "aLengthMenu": [
                [5, 10, 25, 50, 100, 500],
                [5, 10, 25, 50, 100, 500]
            ],
            "iDisplayLength": 50,
            "ajax": {
                "url": `<?= URLROOT ?>/public/json/crm/activity.php?action=getActivitiesDataTable&site=<?= $site ?>&gestionnaire=<?= $gestionnaire ?>&type=<?= $type ?>&codeActivity=<?= $codeActivity ?>&periode=<?= $periode ?>&date1=<?= $date1 ?>&date2=<?= $date2 ?>&periodeRealise=<?= $periodeRealise ?>&dateRealise1=<?= $dateRealise1 ?>&dateRealise2=<?= $dateRealise2 ?>`,
                "type": "GET",
                "dataSrc": function(json) {
                    return json.data;
                },
                // "success": function(response) {
                //     console.log(response);
                // },
                "error": function(xhr, error, thrown) {
                    console.log("Erreur AJAX :", xhr.responseText);
                    console.error("Erreur:", error, thrown);
                }
            },
            "columns": [{
                    "data": null,
                    "orderable": false,
                    "render": function(data, type, row, meta) {
                        return `<input type="checkbox" class="tache-checkbox" name="tache-checkbox" onclick="verifierSelections(this)" value="${row[0] || ''}">`;
                    }
                },
                {
                    "data": null,
                    "orderable": false,
                    "render": function(data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                {
                    "data": null,
                    "orderable": false,
                    "render": function(data, type, row, meta) {
                        if (row[4] === 'Validation Document' && row[16]) {
                            const loc = row[16];
                            const mDoc = loc.match(/doc:(\d+)/);
                            const mArr = loc.match(/arrete:(\d+)/);
                            const idDoc = mDoc ? mDoc[1] : '';
                            const idArr = mArr ? mArr[1] : '';
                            return `<button type="button" onclick="openDocValidation(${idDoc}, ${idArr}, ${row[0]})" class="btn btn-sm btn-success text-white"><i class="fas fa-check-circle mr-1"></i>Valider</button>`;
                        }
                        return `<button type="button" rel="tooltip" onclick="voirDetails(${row[0] || ''})" class="btn btn-sm btn-info text-white" data-toggle="modal" data-target="#modalTache">Détail</button>`;
                    }
                },
                {
                    "data": null,
                    "orderable": false,
                    "render": function(data, type, row, meta) {
                        if (row[4] === 'Validation Document' && row[16]) {
                            const loc = row[16];
                            const mArr = loc.match(/arrete:(\d+)/);
                            const idArr = mArr ? mArr[1] : '';
                            return `<a href="<?= URLROOT ?>/CampagneCb/listArretes?openArrete=${idArr}" class="btn btn-sm btn-outline-primary"><i class="fas fa-file-signature mr-1"></i>Arrêté</a>`;
                        }
                        return `<button type="button" rel="tooltip" onclick="redirectToDetail(${row[0] || ''}, '${row[4] || ''}')" class="btn btn-sm btn-primary text-white">Voir</button>`;
                    }
                },
                {
                    "data": 4
                }, // Type
                {
                    "data": 5
                }, // Contact
                {
                    "data": 6
                }, // Company
                {
                    "data": 7
                }, // Libellé tâche
                {
                    "data": 8
                }, // Planifié Pour
                {
                    "data": 9
                }, // Site
                {
                    "data": 10
                }, // Date Début
                {
                    "data": 11
                }, // Date Fin
                {
                    "data": 12
                }, // Date Réalisation
                {
                    "data": 13
                }, // En Retard
                {
                    "data": 14
                }, // Nb Jours Retard
                {
                    "data": 15
                } // A cloturer
            ],
            "rowCallback": function(row, data, index) {
                // console.log("Row data:", data); // Debug
                const enRetard = data[13]?.toLowerCase() === "oui";
                const isCleared = data[17]?.toLowerCase() === "true";
                const isClose = data[15]?.toLowerCase() !== "-";

                if (isCleared) {
                    $(row).css('text-decoration', 'line-through');
                } else {
                    if (enRetard) {
                        $(row).css('color', 'red');
                    }
                }

                if (isClose) {
                    $(row).css('background-color', '#ffcbd1');
                }
            },
            "initComplete": function(settings, json) {
                // console.log("Table initialisée:", json);
            }
        });

        // $('#tabledataActivity tbody').on('click', 'tr', function(e) {
        //     // Éviter la redirection si clic sur bouton, lien, icône, etc.
        //     if ($(e.target).is('button, input, label, a, i')) return;

        //     const data = table.row(this).data();
        //     if (!data) return;

        //     // ID de la tâche
        //     const activity = data[0];

        //     // Type de l'activité (colonne 4 dans ton cas)
        //     const type = data[4]?.trim();

        //     console.log("Type détecté:", type);
        //     console.log("ID Ticket envoyé :", activity);

        //     // Définir l’URL de base
        //     const baseUrl = "<?= URLROOT ?>";
        //     let redirectUrl = "";

        //     // Redirection selon le type
        //     switch (type) {
        //         case "Envoi SMS":
        //             redirectUrl = `${baseUrl}/Sms/detail/0/${activity}/2`;
        //             break;

        //         case "Envoi Mail":
        //             redirectUrl = `${baseUrl}/Ticket/detail/0/${activity}/1`;
        //             break;

        //         case "Envoi Message Whatsapp":
        //             redirectUrl = `${baseUrl}/WhatsApp/detail/0/${activity}/3`;
        //             break;

        //         default:
        //             // Si le type n'est pas reconnu, on va sur une page générique
        //             redirectUrl = `${baseUrl}/Ticket/detail/0/${activity}/1`;
        //             break;
        //     }

        //     console.log("Redirection vers:", redirectUrl);
        //     window.location.href = redirectUrl;
        // });


        //Écoute l'événement xhr après chargement des données
        table.on('xhr.dt', function(e, settings, json, xhr) {
            // console.log("Événement xhr:", json);
            if (json && json.recordsFiltered !== undefined) {
                const total = json.recordsFiltered;
                $('#titre').text(`Liste des activités (${total})`);
            }
        });
    });

    // Fonction pour rediriger vers la page de détail
    function redirectToDetail(activity, typeActivity) {

        // Définir l'URL de base
        const baseUrl = "<?= URLROOT ?>";
        let redirectUrl = "";

        // Nettoyer et normaliser le type d'activité
        const type = typeActivity?.trim();

        // Redirection selon le type
        switch (type) {
            case "Envoi SMS":
                redirectUrl = `${baseUrl}/Sms/detail/0/${activity}/2`;
                break;

            case "Envoi Mail":
                redirectUrl = `${baseUrl}/Ticket/detail/0/${activity}/1`;
                break;

            case "Envoi Message Whatsapp":
                redirectUrl = `${baseUrl}/WhatsApp/detail/0/${activity}/3`;
                break;

            default:
                // Si le type n'est pas reconnu, on va sur une page générique
                redirectUrl = `${baseUrl}/Ticket/detail/0/${activity}/1`;
                break;
        }

        window.location.href = redirectUrl;
    }

    $("#periode").on("change", function() {
        if ($("#periode option:selected").val() == "perso" || $("#periode option:selected").val() ==
            "jour") {
            $("#changeperso").removeAttr("hidden");
            if ($("#periode option:selected").val() == "perso") {
                $("#date2").removeAttr("hidden");

                $("#date1").removeClass("col-md-12");
                $("#date1").addClass("col-md-12");
            } else {
                $("#date2").attr("hidden", "hidden");
                $("#date1").removeClass("col-md-12");
                $("#date1").addClass("col-md-12");
            }
        } else {
            $("#changeperso").attr("hidden", "hidden");
        }
    })

    $("#periodeRealise").on("change", function() {
        if ($("#periodeRealise option:selected").val() == "perso" || $(
                "#periodeRealise option:selected").val() ==
            "jour") {
            $("#changepersoRealise").removeAttr("hidden");
            if ($("#periodeRealise option:selected").val() == "perso") {
                $("#dateRealise2").removeAttr("hidden");

                $("#dateRealise1").removeClass("col-md-12");
                $("#dateRealise1").addClass("col-md-12");
            } else {
                $("#dateRealise2").attr("hidden", "hidden");
                $("#dateRealise1").removeClass("col-md-12");
                $("#dateRealise1").addClass("col-md-12");
            }
        } else {
            $("#changepersoRealise").attr("hidden", "hidden");
        }
    })

    function voirDetails(idActivity) {
        // Logique pour voir les détails d'une tâche
        window.location.href = "<?= URLROOT ?>" + '/CompanyGroup/redirectToCompany/' + idActivity;
    }

    // Fonction pour sélectionner toutes les tâches (y compris celles des autres pages)
    function selecterToutesLesTaches() {
        const selectAll = document.getElementById('selectAllTaches');

        const checkboxesVisibles = document.querySelectorAll('.tache-checkbox');
        const compteurSelection = document.getElementById('compteurSelection');
        const tableAFaire = $('#tableAFaire').DataTable();

        // Si la case "Sélectionner tout" est cochée, sélectionner toutes les tâches de toutes les pages
        if (selectAll.checked) {
            // Sélectionner toutes les cases à cocher visibles
            checkboxesVisibles.forEach(checkbox => {
                checkbox.checked = true;
                tachesSelectionnees.add(checkbox.value);
            });

            // Parcourir toutes les lignes du tableau pour obtenir tous les ID (y compris ceux des pages non visibles)
            // tableAFaire.rows().every(function() {
            //     const rowNode = this.node();
            //     const checkbox = $(rowNode).find('.tache-checkbox');
            //     if (checkbox.length > 0) {
            //         const idActivity = checkbox.attr('data-id');
            //         if (idActivity) {
            //             tachesSelectionnees.add(idActivity);
            //         }
            //     }
            // });

            // Mettre à jour le compteur avec le nombre total de lignes
            compteurSelection.textContent = tachesSelectionnees.size > 0 ? `Transférer (${tachesSelectionnees.size})` : '';
        } else {
            // Désélectionner toutes les cases à cocher
            checkboxesVisibles.forEach(checkbox => {
                checkbox.checked = false;
            });

            // Vider le Set des tâches sélectionnées
            tachesSelectionnees.clear();

            // Réinitialiser le compteur
            compteurSelection.textContent = '';
        }

        // Afficher ou masquer le bouton de transfert
        if (tachesSelectionnees.size > 0) {
            document.getElementById('divBtnTransferer').style.display = 'block';
        } else {
            document.getElementById('divBtnTransferer').style.display = 'none';
        }
    }

    // Fonction pour vérifier les sélections (une à une)
    function verifierSelections(event) {
        const checkboxesVisibles = document.querySelectorAll('.tache-checkbox');
        const selectAll = document.getElementById('selectAllTaches');
        const divBtnTransferer = document.getElementById('divBtnTransferer');
        const compteurSelection = document.getElementById('compteurSelection');

        // Si l'événement est fourni, mettre à jour tachesSelectionnees

        if (event) {
            const checkbox = event;
            const idActivity = checkbox.value;
            if (checkbox.checked) {
                tachesSelectionnees.add(idActivity);
            } else {
                tachesSelectionnees.delete(idActivity);
            }
        } else {
            // S'il n'y a pas d'événement, reconstruire partiellement tachesSelectionnees à partir des cases cochées visibles
            checkboxesVisibles.forEach(checkbox => {
                if (checkbox.checked) {
                    const idActivity = checkbox.value;
                    if (idActivity) {
                        tachesSelectionnees.add(idActivity);
                    }
                }
            });
        }

        // Vérifier si toutes les cases visibles sont cochées
        let toutesVisiblesCochees = true;
        checkboxesVisibles.forEach(cb => {
            if (!cb.checked) {
                toutesVisiblesCochees = false;
            }
        });

        // Mettre à jour l'état de la case "Sélectionner tout" en fonction des cases visibles
        if (selectAll) {
            selectAll.checked = toutesVisiblesCochees && checkboxesVisibles.length > 0;
        }

        // Mettre à jour le compteur
        if (compteurSelection) {
            compteurSelection.textContent = tachesSelectionnees.size > 0 ? `Transférer (${tachesSelectionnees.size})` : '';
        }

        // Afficher ou masquer le bouton de transfert
        if (divBtnTransferer) {
            divBtnTransferer.style.display = tachesSelectionnees.size > 0 ? 'block' : 'none';
        }

        // Éviter la propagation du clic si nécessaire
        // if (event) {
        //     event.stopPropagation();
        // }
    }

    function ouvrirModalTransfert() {
        $('#modalTransfert').modal('show');
    }

    // Fonction pour transférer les tâches à plusieurs destinataires
    // ══════════════════════════════════════════════════════════════════
    // Validation Document — depuis la page Tâches
    // ══════════════════════════════════════════════════════════════════
    const API_ARRETE = '<?= URLROOT ?>/public/json/arrete/arrete.php';

    const VALIDATION_LABELS = {
        document_type: { courrier_proprietaire: 'Courrier propriétaire', rapport_strategique: 'Rapport stratégique', fiche_cible: 'Fiche cible' },
        channel: { email: '📧 Email', postal: '📮 Postal', note_interne: '🗒️ Note interne', sms: '📱 SMS', appel: '📞 Appel', whatsapp: '💬 WhatsApp' },
        send_status: { draft: { l: 'Brouillon', c: 'secondary' }, approved: { l: 'Approuvé', c: 'success' }, rejected: { l: 'Rejeté', c: 'danger' }, ready: { l: 'Prêt', c: 'info' }, sent: { l: 'Envoyé', c: 'primary' }, failed: { l: 'Échec', c: 'danger' } }
    };

    function _escHtml(s) {
        const d = document.createElement('div');
        d.appendChild(document.createTextNode(s || ''));
        return d.innerHTML;
    }

    function _docToast(type, msg) {
        const colors = { success: '#1a6b3c', error: '#b71c1c', warning: '#e67e22', info: '#1F4E79' };
        const bg = colors[type] || colors.info;
        let $c = $('#v2-toast-container-act');
        if (!$c.length) {
            $c = $('<div id="v2-toast-container-act"></div>').css({
                position: 'fixed', bottom: '20px', right: '20px',
                zIndex: 99999, display: 'flex', flexDirection: 'column', gap: '8px'
            }).appendTo('body');
        }
        const $t = $(`<div style="background:${bg};color:#fff;padding:12px 18px;border-radius:6px;box-shadow:0 4px 12px rgba(0,0,0,.25);font-size:13px;max-width:380px;opacity:0;transition:opacity .3s">${msg}</div>`);
        $c.append($t);
        requestAnimationFrame(() => $t.css('opacity', 1));
        setTimeout(() => $t.css('opacity', 0).delay(300).queue(function() { $(this).remove(); }), 4000);
    }

    window.openDocValidation = function(idDocument, idArrete, idActivity) {
        if (!idDocument) return;
        const $body = $('#docValidationModalBody');
        const $footer = $('#docValidationModalFooter');
        $body.html('<div class="text-center py-4"><div class="spinner-border text-success"></div></div>');
        $footer.html('<button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>');
        $('#docValidationModal').modal('show');

        $.getJSON(API_ARRETE + '?action=getDocumentContent&idDocument=' + idDocument, function(doc) {
            if (doc.error) {
                $body.html('<div class="alert alert-danger m-3">' + _escHtml(doc.error) + '</div>');
                return;
            }
            const typeLabel = VALIDATION_LABELS.document_type[doc.document_type] || doc.document_type;
            const chanLabel = VALIDATION_LABELS.channel[doc.channel] || doc.channel;
            const statusInfo = VALIDATION_LABELS.send_status[doc.send_status] || { l: doc.send_status, c: 'secondary' };
            const content = doc.content_html
                ? doc.content_html
                : '<pre style="white-space:pre-wrap;font-family:inherit">' + _escHtml(doc.content_text || '') + '</pre>';

            const qaCls = doc.qa_score >= 75 ? 'success' : doc.qa_score >= 50 ? 'warning' : 'danger';
            $body.html(`
                <div class="py-2 px-3 mb-3" style="background:#f0f4f8;border-left:4px solid #0A1F44;border-radius:4px;">
                    <div class="d-flex flex-wrap align-items-center" style="gap:12px;">
                        <span><strong>Type :</strong> ${_escHtml(typeLabel)}</span>
                        <span><strong>Destinataire :</strong> ${_escHtml(doc.recipient_nom || '—')}</span>
                        <span><strong>Canal :</strong> ${chanLabel}</span>
                        <span><strong>QA :</strong> <span class="badge badge-${qaCls}">${doc.qa_score != null ? doc.qa_score + '/100' : '—'}</span></span>
                        <span><strong>Statut :</strong> <span class="badge badge-${statusInfo.c}">${statusInfo.l}</span></span>
                    </div>
                </div>
                <h6 class="font-weight-bold" style="color:#0A1F44;">${_escHtml(doc.sujet || '')}</h6>
                <div class="border p-3 bg-white mt-2" style="border-color:#dee2e6!important;">${content}</div>
            `);

            let btns = '<button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>';
            if (doc.send_status !== 'approved' && doc.send_status !== 'sent') {
                btns += `<button type="button" class="btn btn-success" onclick="_valApprove(${idDocument}, ${idArrete})"><i class="fas fa-check mr-1"></i>Approuver</button>`;
            }
            if (doc.send_status !== 'rejected' && doc.send_status !== 'sent') {
                btns += `<button type="button" class="btn btn-danger" onclick="_valReject(${idDocument}, ${idArrete})"><i class="fas fa-times mr-1"></i>Rejeter</button>`;
            }
            if (doc.channel === 'postal') {
                btns += `<a class="btn btn-outline-dark" href="${API_ARRETE}?action=downloadDocumentPdf&idDocument=${idDocument}" target="_blank"><i class="fas fa-print mr-1"></i>Imprimer</a>`;
            }
            $footer.html(btns);
        }).fail(function() {
            $body.html('<div class="alert alert-danger m-3">Erreur lors du chargement du document.</div>');
        });
    };

    window._valApprove = function(idDoc, idArrete) {
        $.post(API_ARRETE + '?action=approveDocument', { idDocument: idDoc }, function(resp) {
            if (resp.ok) {
                _docToast('success', 'Document approuvé avec succès.');
                $('#tabledataActivity').DataTable().ajax.reload(null, false);
                _refreshValidationFooter(idDoc, idArrete);
            } else {
                _docToast('error', 'Erreur : ' + (resp.error || 'inconnue'));
            }
        }, 'json');
    };

    window._valReject = function(idDoc, idArrete) {
        if (!confirm('Rejeter ce document ? Il ne sera pas envoyé.')) return;
        $.post(API_ARRETE + '?action=rejectDocument', { idDocument: idDoc }, function(resp) {
            if (resp.ok) {
                _docToast('warning', 'Document rejeté.');
                $('#docValidationModal').modal('hide');
                $('#tabledataActivity').DataTable().ajax.reload(null, false);
            } else {
                _docToast('error', 'Erreur : ' + (resp.error || 'inconnue'));
            }
        }, 'json');
    };

    function _refreshValidationFooter(idDoc, idArrete) {
        $.getJSON(API_ARRETE + '?action=getDocumentContent&idDocument=' + idDoc, function(doc) {
            const statusInfo = VALIDATION_LABELS.send_status[doc.send_status] || { l: doc.send_status, c: 'secondary' };
            $('#docValidationModalBody .badge').last().attr('class', 'badge badge-' + statusInfo.c).text(statusInfo.l);

            let btns = '<button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>';
            if (doc.channel === 'postal') {
                btns += `<a class="btn btn-success" href="${API_ARRETE}?action=downloadDocumentPdf&idDocument=${idDoc}" target="_blank"><i class="fas fa-print mr-1"></i>Imprimer le courrier</a>`;
            }
            btns += `<span class="text-success ml-2"><i class="fas fa-check-circle mr-1"></i>Approuvé</span>`;
            $('#docValidationModalFooter').html(btns);
        });
    }

    function transfererTaches() {
        // Récupérer tous les destinataires sélectionnés
        const destinataires = [];
        $('.destinataire-checkbox:checked').each(function() {
            destinataires.push($(this).val());
        });

        if (destinataires.length === 0) {
            alert('Veuillez sélectionner au moins un destinataire');
            return;
        }

        if (tachesSelectionnees.size === 0) {
            alert('Veuillez sélectionner au moins une tâche à transférer');
            return;
        }

        // Convertir le Set en tableau
        const tachesIds = Array.from(tachesSelectionnees);

        // Ajouter la confirmation avant le transfert
        if (!confirm(
                `Êtes-vous sûr de vouloir transférer ${tachesIds.length} tâche(s) vers ${destinataires.length} destinataire(s) ?`
            )) {
            return; // Si l'utilisateur annule, on arrête le transfert
        }

        // Implémentation de l'appel AJAX pour effectuer le transfert
        $.ajax({
            url: '<?= URLROOT ?>/public/json/crm/activity.php',
            type: 'POST',
            data: {
                action: 'transfererTaches',
                tachesIds: tachesIds,
                destinataireIds: destinataires
            },
            dataType: 'JSON',
            beforeSend: function() {
                // console.log("Transfert en cours...");
            },
            success: function(response) {
                console.log(response)
                if (response && response.status === 'success') {
                    alert('Transfert effectué avec succès');
                    $('#modalTransfert').modal('hide');
                    // Rafraîchir la page pour afficher les changements
                    location.reload();
                } else {
                    alert('Erreur lors du transfert: ' + (response.message || 'Erreur inconnue'));
                }
            },
            error: function(xhr, status, error) {
                alert('Erreur lors du transfert');
                console.error("Détails de l'erreur:", error, xhr.responseText);
            }
        });
    }
</script>