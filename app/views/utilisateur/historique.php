<?php
$active = "red";
$roleUser = $_SESSION["connectedUser"]->libelleRole;
$hiddenFiltreContact = ($roleUser == "Administrateur" || $roleUser == "Manager" ||  $_SESSION["connectedUser"]->isAdmin == "1" ||  $_SESSION["connectedUser"]->isRecruteur == "1") ? "" : "hidden";
$idUser = $_SESSION["connectedUser"]->idUtilisateur;


$hiddenStat = ($_SESSION["connectedUser"]->libelleRole != "Gestionnaire EXTERNE" && $_SESSION["connectedUser"]->role != "27") ? "" : "hidden";
?>

<!-- ======= Avantages Section ======= -->

<div class="section-title mb-0">
    <div class="row">
        <div class="col-md-9">
            <h2 class="mb-0">
                <span>
                    <i class="fas fa-user-graduate text-primary"></i>
                    Historique
                </span>
            </h2>
        </div>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-12">
        <div class="card shadow-lg border-0 rounded-4 animate-slide-up">
            <div class="h-2 w-100" style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%)"></div>
            <div class="card-body p-4">
                <div id="filtersZone" class="mb-3">
                    <div class="filters-card">
                        <div class="bg-primary p-3">
                            <div class="title">
                                <i class="fas fa-filter"></i>
                                <span class="text-white font-weight-bold">Filtres</span>
                            </div>
                        </div>
                        <div class="filters-body">
                            <div class="row align-items-end">
                                <div class="col-md-6" <?= $hiddenFiltreContact  ?>>
                                    <label for="user" class="mb-1">Utilisateur</label>
                                    <select name="" id="user" class="form-control" onchange="getHistorique()">
                                        <?php
                                        foreach ($users as $key => $u) {
                                            if ($u->etatUser == "1") {
                                        ?>
                                        <option <?= $u->idUtilisateur == $idUser ? "selected" : "" ?>
                                            value="<?= $u->idUtilisateur ?>">
                                            <?= "$u->fullName ($u->libelleRole)" ?></option>
                                        <?php  }
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-4" hidden>
                                    <label for="company" class="mb-1">Société</label>
                                    <select name="" id="company" class="form-control" onchange="getHistorique()">
                                        <option value="">Toutes</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="periode" class="mb-1">Période</label>
                                    <select name="" id="periode" class="form-control" onchange="getHistorique()">
                                        <option value="today">Aujourd'hui</option>
                                        <option value="semaine">Cette Semaine</option>
                                        <option value="mois">Ce mois</option>
                                        <option value="trimestre">Ce trimestre</option>
                                        <option value="semestre">Ce semestre</option>
                                        <option value="annuel">Cette année</option>
                                        <option value="jour">A la date du</option>
                                        <option value="perso">Personnaliser</option>
                                        <option value="">Tous</option>
                                    </select>

                                    <div class="col-md-12" id="changeperso" hidden>
                                        <label class="mb-1">Personnaliser</label>
                                        <div class="row">
                                            <div class="col-md-6" id="date1">
                                                <input type="date" name="date1" id="date1Input"
                                                    max="<?= date("Y-m-d") ?>" class="form-control"
                                                    onchange="getHistorique()">
                                            </div>
                                            <div class="col-md-6" id="date2">
                                                <input type="date" name="date2" id="date2Input"
                                                    max="<?= date("Y-m-d") ?>" class="form-control"
                                                    onchange="getHistorique()">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

                <div class="card shadow mb-0">
                    <div class="card-header bg-white">
                        <div class="row">
                            <div class="col-md-12">
                                <h3 class="mb-0 text-primary text-center font-weight-bold" id="titre"> <?= $titre ?>
                                </h3>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered" id="tabledata" width="100%" cellspacing="0">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Action</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $i = 1;
                                    foreach ($historiques as $key =>  $historique) {
                                    ?>
                                    <tr>
                                        <td><?= $i++ ?></td>
                                        <td><?= $historique->action ?></td>
                                        <td><?= $historique->dateAction ?></td>
                                    </tr>
                                    <?php    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<script src="<?= URLROOT ?>/assets/vendor/jquery/jquery.min.js" crossorigin="anonymous"></script>
<script>
$(window).on('load', function() {
    getHistorique();
});

function loadCompanies() {
    $.ajax({
        url: `<?= URLROOT ?>/public/json/company.php?action=getAllCompanies`,
        type: 'GET',
        dataType: 'json',
        success: function(companies) {
            const $company = $("#company");
            const current = $company.val();
            const placeholder = '<option value="">Toutes</option>';
            $company.empty().append(placeholder);
            if (Array.isArray(companies)) {
                companies.forEach(function(c) {
                    if (c && c.idSociete && c.nom_societe) {
                        const selected = (current && current == c.idSociete) ? ' selected' : '';
                        $company.append('<option value="' + c.idSociete + '"' + selected + '>' + c
                            .nom_societe + '</option>');
                    }
                });
            }
        }
    });
}

$("#periode").on("change", function() {
    if ($("#periode option:selected").val() == "perso" || $("#periode option:selected").val() == "jour") {
        $("#changeperso").removeAttr("hidden");
        if ($("#periode option:selected").val() == "perso") {
            $("#date2").removeAttr("hidden");

            $("#date1").removeClass("col-md-12");
            $("#date1").addClass("col-md-6");
        } else {
            $("#date2").attr("hidden", "hidden");
            $("#date1").removeClass("col-md-6");
            $("#date1").addClass("col-md-12");
        }
    } else {
        $("#changeperso").attr("hidden", "hidden");
    }
})


function pad2(n) {
    return n < 10 ? '0' + n : '' + n;
}

function formatDate(d) {
    const y = d.getFullYear();
    const m = pad2(d.getMonth() + 1);
    const day = pad2(d.getDate());
    return `${y}-${m}-${day}`;
}

function getMonday(d) {
    const date = new Date(d);
    const day = date.getDay();
    const diff = (day === 0 ? -6 : 1) - day;
    date.setDate(date.getDate() + diff);
    return date;
}

function getQuarterRange(d) {
    const q = Math.floor(d.getMonth() / 3);
    const start = new Date(d.getFullYear(), q * 3, 1);
    const end = new Date(d.getFullYear(), q * 3 + 3, 0);
    return {
        start,
        end
    };
}

function getSemesterRange(d) {
    const semStartMonth = d.getMonth() < 6 ? 0 : 6;
    const start = new Date(d.getFullYear(), semStartMonth, 1);
    const end = new Date(d.getFullYear(), semStartMonth + 6, 0);
    return {
        start,
        end
    };
}

function computeDateRangeHistorique(val) {
    const today = new Date();
    if (!val) return null; // Tous
    if (val === 'today') {
        const s = formatDate(today);
        return {
            start: s,
            end: s
        };
    }
    if (val === 'semaine') {
        const start = getMonday(today);
        const end = new Date(start);
        end.setDate(start.getDate() + 6);
        return {
            start: formatDate(start),
            end: formatDate(end)
        };
    }
    if (val === 'mois') {
        const start = new Date(today.getFullYear(), today.getMonth(), 1);
        const end = new Date(today.getFullYear(), today.getMonth() + 1, 0);
        return {
            start: formatDate(start),
            end: formatDate(end)
        };
    }
    if (val === 'trimestre') {
        const {
            start,
            end
        } = getQuarterRange(today);
        return {
            start: formatDate(start),
            end: formatDate(end)
        };
    }
    if (val === 'semestre') {
        const {
            start,
            end
        } = getSemesterRange(today);
        return {
            start: formatDate(start),
            end: formatDate(end)
        };
    }
    if (val === 'annuel') {
        const start = new Date(today.getFullYear(), 0, 1);
        const end = new Date(today.getFullYear(), 11, 31);
        return {
            start: formatDate(start),
            end: formatDate(end)
        };
    }
    if (val === 'jour') {
        const v = $('#date1Input').val();
        if (!v) return null;
        return {
            start: v,
            end: v
        };
    }
    if (val === 'perso') {
        const s = $('#date1Input').val();
        const e = $('#date2Input').val();
        if (!s || !e) return null;
        return {
            start: s,
            end: e
        };
    }
    return null;
}

function getHistorique() {
    let id = $("#user").val();
    let user = $("#user option:selected").text();

    const params = {
        action: 'getHistorique'
    };

    const companyVal = $('#company').val();
    if (companyVal) params.idCompanyF = companyVal;

    const userVal = $('#user').val();
    if (userVal) params.idUtilisateur = userVal;


    const periodeVal = $('#periode').val();
    const range = computeDateRangeHistorique(periodeVal);
    if (range && range.start && range.end) {
        params.dateStart = range.start;
        params.dateEnd = range.end;
    }

    $.ajax({
        url: `<?= URLROOT ?>/public/json/historique.php`,
        type: 'GET',
        dataType: 'json',
        data: params,
        success: function(response) {
            // console.log(response)
            const rows = (response && response.success && Array.isArray(response.result)) ? response
                .result : [];
            // ajouter un index client-side
            rows.forEach((r, idx) => {
                r.index = idx + 1;
            });
            $("#titre").text("Historique : " + user.trim());
            $('#tabledata').DataTable({
                "Processing": true,
                "serverSide": false,
                "filter": true,
                "orderMulti": true,
                "bDestroy": true,
                'iDisplayLength': 100,
                "data": rows,
                "columns": [{
                        "data": "index"
                    },
                    {
                        "data": "action"
                    },
                    {
                        "data": "dateAction"
                    }
                ]
            });
        },
        error: function(response) {
            console.log("error")
            console.log(response)
        }
    });
}

// loadCompanies();
</script>

<style>
.animate-slide-up {
    animation: slideUp 0.6s ease-out;
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.filters-card {
    background: #ffffff;
    border: 2px solid #e9ecef;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
    transition: box-shadow .3s ease, transform .2s ease;
}

.filters-card:hover {
    box-shadow: 0 10px 26px rgba(17, 76, 202, 0.15);
}

.filters-body {
    padding: 14px 16px 6px 16px;
    background: linear-gradient(0deg, rgba(2, 6, 23, 0.012) 0%, rgba(2, 6, 23, 0) 100%);
}
</style>