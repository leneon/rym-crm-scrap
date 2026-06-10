$(document).ready(function () {



});

function loadImmeuble(displayLength, idImmeuble) {
    const table = $(`#${idImmeuble}`).DataTable({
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
        "iDisplayLength": displayLength,
        "ajax": {
            "url": `${URLROOT}/public/json/crm/immeuble.php?action=getImmeublesDataTable`,
            "type": "GET",
            // "success": function (response) {
            //     console.log(response);
            // },
            "error": function (response) {
                console.error(response);
                alert("Erreur lors du chargement des données. Vérifie la console.");
            },
            "data": function (d) {
                const filterRows = document.querySelectorAll(".filter-row");
                const filters = [];

                filterRows.forEach(row => {
                    const col = row.querySelector('[name="column[]"]');
                    const op = row.querySelector('[name="operator[]"]');
                    const logic = row.querySelector('[name="logic[]"]');
                    const colName = col?.value;
                    const operator = op?.value;
                    const columnMeta = tableColumns.find(c => c.name === colName);
                    const type = columnMeta?.type || 'text';

                    let filter = {
                        column: colName,
                        operator: operator,
                        logic: logic ? logic.value : null,
                        type: type
                    };

                    if (type.includes("date")) {
                        const select = row.querySelector('[name="date_filter[]"]');
                        const dateOption = select?.value;

                        filter.date_filter = dateOption;

                        if (dateOption === "on_date") {
                            const dateVal = row.querySelector('[name="date_value[]"]')
                                ?.value;
                            if (dateVal) filter.date_value = dateVal;
                        } else if (dateOption === "custom_range") {
                            const from = row.querySelector('[name="date_from[]"]')?.value;
                            const to = row.querySelector('[name="date_to[]"]')?.value;
                            if (from) filter.date_from = from;
                            if (to) filter.date_to = to;
                        }
                        // Sinon pas besoin de valeur directe
                    } else {
                        const val = row.querySelector('[name="value[]"]')?.value;
                        filter.value = val;
                    }

                    filters.push(filter);
                });

                d.filters = filters; // Envoyé en tant que ?filters[0][column]=...&...

                // Optional: Pour debug
                // console.log(JSON.stringify(d.filters, null, 2));
            }

        },
        order: [
            [3, 'desc']
        ],
        "columnDefs": [{
            "targets": 1,
            "render": function (data, type, row, meta) {
                return meta.row + meta.settings._iDisplayStart + 1; // numéro absolu
            }
        },
        {
            "targets": 0,
            "render": function (data, type, row, meta) {

                return `
                <input type="checkbox" class="oneselectionImmeuble" name="oneselectionImmeuble"
                                                                value="${row[0]};${row[2]}"
                                                                data-adresse="${(row[2])}"
                                                                data-codepostal="${(row[3])}"
                                                                data-ville="${(row[4])}"
                                                                data-latitude="${(row[7])}"
                                                                data-logitude="${(row[8])}"
                                                                >
                `;
            }
        }
        ],
        "rowCallback": function (row, data, index) {
            const dateDernierMail = data[16]

            if (dateDernierMail != null && dateDernierMail != "") {
                $(row).css('background-color', 'lightyellow');
            }
        }
    });


    // Écoute l'événement xhr après chargement des données
    table.on('xhr.dt', function (e, settings, json, xhr) {
        if (json && json.recordsFiltered !== undefined) {
            const total = json.recordsFiltered;
            // document.title = `Résultats : ${total} entreprises trouvées`; // Modifie le <title>
            // ou mettre à jour un élément dans la page :
            $('#titre').text(
                `Liste des immeubles}`
            );
        }
    });
}