let rowsData = [];
let sheet = null;
let currentPage = 0;
let nombrePage = 0;
let totalRowIndex = -1;
let montantHTColumnIndex = -1;
let situationColumnIndex = -1;
let totalColumnIndex = -1;
let updating = false;
let situationColumnsIndexes = [];

function onClickEnregistrerCCTP() {
    //SAVE INFO CCTP FOR OP //to complete
    var montantHT = $("#montantHtDevis").val();;
    var taux = "";
    var numDevis = ""
    var dateDevis = $("#dateDevis").val();
    var mntDevis = $("#montantTtcDevis").val();;
    var superArtisan = $("#superArtisan option:selected").text().trim();
    var idSuperArtisanF = $("#superArtisan").val();
    var artisan = $("#artisan option:selected").text().trim();
    var idArtisanF = $("#artisan").val();
    var architecte = $("#architecte option:selected").text().trim();
    var idArchitecteF = $("#architecte").val();
    var comDevis = "";
    var idExpertWBCC = $("#idExpertWBCC").val();
    var idRT = $("#idRT").val();
    var idDevis = $("#idDevis").val();
    var dureeTravaux = "";
    var onSave = true;
    var opName = $('#nameOP').val();
    var fileName = opName + "_CCTP_SITUATION_" + (numSituation) + ".xlsx";
    let post = {
        idOp: $('#idOP').val(),
        idAuteur: $('#idUtilisateur').val(),
        numeroAuteur: $('#numeroAuteur').val(),
        auteur: $('#auteur').val(),
        fileName: fileName,
        opName: opName,
        regarding: "Faire Devis",
        idContact: $('#idContact').val(),
        dateRvRT: "",
        numDevis: numDevis,
        dateDevis: dateDevis,
        mntDevis: mntDevis,
        montantHT: montantHT,
        taux: taux,
        artisan: superArtisan,
        idArtisanF: idSuperArtisanF,
        idExpertWBCC: idExpertWBCC,
        comDevis: comDevis,
        idRT: idRT,
        idDevis: idDevis,
        dureeTravaux: dureeTravaux,
        publie: 0,
        societeArtisan: artisan,
        idSocieteArtisanF: idArtisanF,
        architecte: architecte,
        idArchitecteF: idArchitecteF,
        typeDevis: "CCTP"
    }

    // console.log(post);
    //return;
    let tabToImprim = [];
    console.log(rowsData)

    if (onSave) {
        var cheminFile = "/documents/opportunite/";

        $.ajax({
            url: `${URLROOT}/public/json/activity.php?action=EngDevis`,
            type: 'POST',
            data: post,
            dataType: "JSON",
            beforeSend: function () {
                $("#msgLoading").text(
                    "Enregistrement en cours..."
                );
                $("#loadingModal").modal("show");
            },
            success: function (response) {
                console.log("success devis");
                console.log(response);
                if (response == "1") {
                    //SAVE FILE TO EXCEL
                    downloadExcel("onserver", fileName);
                    //GENERER FACTURE PDF
                    console.log(numSituation);
                    $.ajax({
                        url: `${URLROOT}/public/json/devis.php?action=genererSituation2`,
                        type: 'POST',
                        data: {
                            idOP: $('#idOP').val(),
                            rows: rowsData,
                            numSituation: Number(numSituation),
                            idAuteur: $('#idUtilisateur').val(),
                            numeroAuteur: $('#numeroAuteur').val(),
                            auteur: $('#auteur').val(),
                        },
                        dataType: "JSON",
                        beforeSend: function () {

                        },
                        success: function (response2) {
                            console.log("success 2");
                            console.log(response2);
                            setTimeout(() => {
                                $("#loadingModal").modal("hide");
                            }, 1000);

                            if (response2 != "0" && response2 != "") {
                                $("#msgSuccess").text(
                                    "Enregistrement effectué avec succès !"
                                );
                                $('#successOperation').modal(
                                    'show');
                                setTimeout(() => {
                                    // location.reload();
                                }, 1000);
                            } else {
                                $("#msgError").text(
                                    "Impossible d'enregistrer ! Réessayer ou contacter l'administrateur"
                                );
                                $('#errorOperation').modal('show');
                            }
                        },
                        error: function (response2) {
                            setTimeout(() => {
                                $("#loadingModal").modal("hide");
                            }, 1000);
                            console.log(response2);
                            $("#msgError").text(
                                "Impossible d'enregistre 2! Réessayer ou contacter l'administrateur"
                            );
                            $('#errorOperation').modal('show');
                        },
                        complete: function () {
                            setTimeout(() => {
                                $("#loadingModal").modal("hide");
                            }, 1000);
                        },
                    });
                } else {
                    $("#msgError").text(
                        "Impossible d'enregistrer ! Réessayer ou contacter l'administrateur"
                    );
                    $('#errorOperation').modal('show');
                }
            },
            error: function (response) {
                setTimeout(() => {
                    $("#loadingModal").modal("hide");
                }, 1000);
                console.log(response);
                $("#msgError").text(
                    "Impossible d'enregistrer ! Réessayer ou contacter l'administrateur"
                );
                $('#errorOperation').modal('show');
            },
            complete: function () {

            },
        });
    }

}

function showHideDiv(elementId, show) {
    const element = document.getElementById(elementId);
    if (show) {
        element.classList.remove("hidden");
    } else {
        element.classList.add("hidden");
    }
}

function onClickAddSituation() {
    $('#modalTypeSituation').modal('show');
}
let typeSituation = ""
let numeroFacture = ""
let dateFacture = ""
function onClickValidTypeSit() {
    typeSituation = $('.typeSituation:checked').val();
    numeroFacture = $('#numeroFacture').val();
    dateFacture = $('#dateFacture').val();
    dateDebutSituation = $('#dateDebutSituation').val();
    dateFinSituation = $('#dateFinSituation').val();

    if (typeSituation != "" && dateFacture != "" && numeroFacture != "" && dateDebutSituation != "" && dateFinSituation != "") {
        addSituation(typeSituation);
        $('#modalTypeSituation').modal('hide');
        //HIDE BTN SITUATION
        $("#btnSituation").attr("hidden", "hidden")
    } else {
        $("#msgError").text(
            "Veuillez renseigner tous les champs !"
        );
        $('#errorOperation').modal('show');
    }

}

$(document).ready(function () {

    let fileDevis = $("#urlFichierCCTP").val();
    if (fileDevis != null && fileDevis != "") {
        let url = URLROOT + '/public/documents/opportunite/' + fileDevis;
        console.log(url);
        loadExcelFromURL(url)
    }
});

async function loadExcelFromURL(url) {
    try {
        // Télécharge le fichier Excel sous forme de tableau d'octets
        const response = await fetch(url);
        const arrayBuffer = await response.arrayBuffer();

        // Lis le fichier Excel avec SheetJS
        const workbook = XLSX.read(arrayBuffer, { type: "binary" });

        const sheetName = workbook.SheetNames[0];
        sheet = workbook.Sheets[sheetName];

        // Utiliser la méthode SheetJS pour obtenir les données sous forme de tableau (avec les cellules vides)
        rowsData = XLSX.utils.sheet_to_json(sheet, {
            header: 1,
            raw: true,
            defval: ""
        });

        let btnFileCCTP = document.getElementById('btnFileCCTP');
        btnFileCCTP.classList.remove('hidden');
        let navigFile = document.getElementById('pagination-controls');
        navigFile.removeAttribute('hidden');

        removeEmptyColumns(rowsData);
        findColumnIndexes();
        findTotalRows();
        displayTable(rowsData, sheet);
    } catch (error) {
        console.error("Erreur lors du chargement du fichier Excel :", error);
    }
}

document.getElementById('download').addEventListener('click', downloadExcel, false);

document.getElementById("fichierCCTP").addEventListener("change", function (e) {
    const file = e.target.files[0];
    // console.log(file);
    if (!file) return;
    let btnFileCCTP = document.getElementById('btnFileCCTP');
    btnFileCCTP.classList.remove('hidden');
    let navigFile = document.getElementById('pagination-controls');
    navigFile.removeAttribute('hidden');

    // Lire le fichier Excel avec SheetJS
    const reader = new FileReader();
    reader.onload = function (event) {
        const data = event.target.result;
        const workbook = XLSX.read(data, {
            type: 'binary'
        });
        // Récupérer la première feuille du classeur
        const sheetName = workbook.SheetNames[0];
        sheet = workbook.Sheets[sheetName];

        // Utiliser la méthode SheetJS pour obtenir les données sous forme de tableau (avec les cellules vides)
        rowsData = XLSX.utils.sheet_to_json(sheet, {
            header: 1,
            raw: true,
            defval: ""
        });

        removeEmptyColumns(rowsData);
        findColumnIndexes();
        findTotalRows();
        displayTable(rowsData, sheet);

    };
    reader.readAsBinaryString(file);
});

function applyCellStyles(worksheet, rowIndex, colIndex, td) {
    const cellAddress = XLSX.utils.encode_cell({
        r: rowIndex,
        c: colIndex
    });
    const cell = worksheet[cellAddress];

    if (cell && cell.s) {
        const cellStyle = cell.s;

        // Appliquer la couleur de fond
        if (cellStyle.fill) {
            const fill = cellStyle.fill.fgColor ? cellStyle.fill.fgColor.rgb : null;
            if (fill) {
                td.style.backgroundColor = `#${fill}`;
            }
        }

        // Appliquer la couleur du texte
        if (cellStyle.font && cellStyle.font.color) {
            const fontColor = cellStyle.font.color.rgb;
            if (fontColor) {
                td.style.color = `#${fontColor}`;
            }
        }

        // Appliquer la taille de la police
        if (cellStyle.font && cellStyle.font.sz) {
            td.style.fontSize = `${cellStyle.font.sz}px`;
        }

        // Appliquer le style de police (gras, italique, etc.)
        if (cellStyle.font && cellStyle.font.bold) {
            td.style.fontWeight = 'bold';
        }
        if (cellStyle.font && cellStyle.font.italic) {
            td.style.fontStyle = 'italic';
        }

        // Appliquer l'alignement (gauche, centre, droite)
        if (cellStyle.alignment) {
            if (cellStyle.alignment.horizontal) {
                td.style.textAlign = cellStyle.alignment.horizontal;
            }
        }
    }
    return td;
}

function downloadExcel(type = "", filename = "") {
    // Convertir les données modifiées en une feuille Excel
    var ws = XLSX.utils.aoa_to_sheet(rowsData);

    // Créer un nouveau classeur avec cette feuille
    var wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Sheet1");

    if (type == "onserver") {
        var wbout = XLSX.write(wb, { bookType: "xlsx", type: "binary" });

        var blob = new Blob([convertBinaryToAB(wbout)], { type: "application/octet-stream" });

        // Créer un FormData pour envoyer le fichier au serveur
        var formData = new FormData();
        formData.append("file", blob, filename);

        fetch(`${URLROOT}/public/json/devis.php?action=saveFile`, {
            method: "POST",
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                console.log("Fichier enregistré avec succès", data);
            })
            .catch(error => {
                console.error("Erreur lors de l'enregistrement du fichier", error);
            });
    } else {
        XLSX.writeFile(wb, 'cctp_modifie.xlsx');
    }

}

// Fonction pour convertir le binaire en ArrayBuffer
function convertBinaryToAB(s) {
    var buf = new ArrayBuffer(s.length);
    var view = new Uint8Array(buf);
    for (var i = 0; i != s.length; ++i) view[i] = s.charCodeAt(i) & 0xFF;
    return buf;
}

let totalRows;
function findTotalRows() {
    totalRows = [];
    for (let i = 0; i < rowsData.length; i++) {
        for (let j = 0; j < rowsData[i].length; j++) {
            if (typeof rowsData[i][0] == "string" && rowsData[i][0].toLowerCase().trim().startsWith("total")) {
                totalRows.push(i);
                break;
            }
        }
    }
}

let pageRows;
function displayTable(rows, sheet) {
    if (updating) return;
    console.log("ok")
    updating = true;
    findColumnIndexes();
    let tableHtml = "<table class='table table-bordered'>";
    let mergedCells = sheet['!merges'] || [];
    let headers = rows[0];

    tableHtml += "<thead><tr>";
    headers.forEach((cell, index) => {

        if (!cell) {
            cell = "  ";
        }
        tableHtml += `<th>${cell}</th>`;
    });
    tableHtml += "</tr></thead>";

    // Paginatin
    pageRows = paginate(rows);

    tableHtml += "<tbody>";
    for (let i = 1; i < pageRows.length; i++) {
        let row = pageRows[i];

        const situationSum = situationColumnsIndexes.reduce((sum, colIndex) => {
            return sum + (parseFloat(row[colIndex]) || 0);
        }, 0);

        if (situationSum > 100 || situationColumnsIndexes[situationColumnsIndexes.length - 1] < 0) {
            tableHtml += '<tr class="erreurLigne">';
        } else {
            tableHtml += "<tr>";
        }


        for (let j = 0; j < pageRows[i].length; j++) {
            let cellValue = (pageRows[i][j]) || "";
            let colspan = 1;
            let rowspan = 1;
            let editable = false;

            let headerText = j == situationColumnsIndexes[situationColumnsIndexes.length - 1] && headers[j] ? headers[j].toLowerCase() : "";
            if (headerText.includes("situation")) {
                editable = true;
            }

            // Vérifier si la cellule fait partie d'une fusion
            mergedCells.forEach(merge => {
                // console.log(merge);
                if (i >= merge.s.r && i < merge.e.r && j >= merge.s.c && j < merge.e.c) {
                    if (i == merge.s.r && j == merge.s.c) {
                        colspan = merge.e.c - merge.s.c + 1;
                        rowspan = merge.e.r - merge.s.r + 1;
                    } else {
                        // Si c'est une cellule fusionnée, on laisse vide
                        cellValue = '';
                    }
                }
            });

            if (typeof cellValue == 'number' && cellValue >= 0 && cellValue <= 1 && headers[j].toLowerCase().includes("situation")) {
                // Garder le format du pourcentage dans le tableau
                if (!editable) {
                    cellValue = (cellValue * 100) + '%';  // Multiplier par 100 et afficher le pourcentage
                } else {
                    cellValue = (cellValue * 100);
                }
            } else {
                if (typeof cellValue == 'number' && cellValue >= 0 && cellValue <= 1 && headers[j].toLowerCase() == "remise") {
                    cellValue = (cellValue * 100) + '%';  // Multiplier par 100 et afficher le pourcentage
                } else {
                    // Si ce n'est pas un pourcentage, afficher la valeur directement
                    cellValue = typeof cellValue == 'number' ? cellValue.toFixed(2) : (cellValue);
                }

            }

            let td = `<td data-row="${pageRows.indexOf(row)}" data-column="${j}" ${editable} ${editable ? 'onblur="updateTotal(event)"' : ''}  colspan="${colspan}" rowspan="${rowspan}" ${editable ? 'contenteditable="true"' : ''}>${cellValue}</td>`;
            tableHtml += td;
        }

        tableHtml += "</tr>";
    }
    tableHtml += "</tbody></table>";

    document.getElementById("table-container").innerHTML = tableHtml;

    updatePagination();
    // calculatePageTotal(pageRows);
    updating = false;
}

// Fonction de pagination, basée sur les lignes contenant "Total"
let startRowIndex, endRowIndex;
function paginate(rows) {
    console.log("ok2")
    console.log(currentPage)
    if (currentPage == 0) {
        startRowIndex = 0;
        endRowIndex = totalRows[currentPage];
    } else {
        startRowIndex = totalRows[currentPage - 1] + 1;
        endRowIndex = (currentPage + 1 < totalRows.length) ? totalRows[currentPage] : rows.length;
    }
    console.log(startRowIndex + " " + endRowIndex);

    let pageRows = rows.slice(startRowIndex, endRowIndex);

    // Ajouter la ligne "Total" à la fin de chaque page
    if (endRowIndex < rows.length) {
        pageRows.push(rows[endRowIndex]);
    }

    return pageRows;
}


function changePage(direction) {
    if (direction == 'previous' && currentPage > 0) {
        currentPage--;
    } else if (direction == 'next' && (currentPage + 1) < totalRows.length) {
        currentPage++;
    }
    displayTable(rowsData, sheet);
}

function updatePagination() {

    const paginationControls = document.getElementById("pagination-controls");
    paginationControls.innerHTML = '';

    const prevButton = document.createElement("button");
    prevButton.textContent = "Précédent";
    prevButton.onclick = function () {
        changePage('previous');
    };
    prevButton.classList.add("btn", "btn-sm", "btn-primary");
    paginationControls.appendChild(prevButton);

    // numéros de page
    const totalPages = totalRows.length;
    nombrePage = totalPages;
    for (let i = 0; i < totalPages; i++) {
        const pageButton = document.createElement("button");
        pageButton.textContent = i + 1;
        pageButton.classList.add("page-number", "btn", "btn-sm", "btn-rounded", "btn-outline-primary", 'text-primary');
        if (i == currentPage) {
            pageButton.classList.add("active");
        }
        pageButton.onclick = function () {
            currentPage = i;
            displayTable(rowsData, sheet);
        };
        paginationControls.appendChild(pageButton);
    }
    console.log("paginate : " + nombrePage)

    const nextButton = document.createElement("button");
    nextButton.textContent = "Suivant";
    nextButton.onclick = function () {
        changePage('next');
    };
    nextButton.classList.add("btn", "btn-sm", "btn-primary");
    paginationControls.appendChild(nextButton);
}

let indexSituation = 0;

function findColumnIndexes() {
    const headerRow = rowsData[0];
    montantHTColumnIndex = headerRow.indexOf("Montant HT");
    situationColumnIndex = headerRow.indexOf("Situation");
    totalColumnIndex = headerRow.findIndex(element => element.toLowerCase().includes("total"));

    situationColumnsIndexes = [];
    for (let i = 0; i < headerRow.length; i++) {
        if (headerRow[i].toLowerCase().includes("situation")) {
            situationColumnsIndexes.push(i);
        }
    }

}


// total pour chaque situation modifiée
function updateTotal(event) {
    const rowIndex = (Number(event.target.dataset.row) + startRowIndex);
    const columnIndex = event.target.dataset.column;

    // const situationValue = parseFloat(rowsData[rowIndex][columnIndex]) || 0;
    const montantHTValue = rowsData[rowIndex][montantHTColumnIndex] != null && rowsData[rowIndex][montantHTColumnIndex] != "" ? parseFloat(rowsData[rowIndex][montantHTColumnIndex]) : 0;
    let taux = event.target.textContent != null && event.target.textContent != "" ? parseFloat(event.target.textContent) : 0;

    rowsData[rowIndex][parseInt(columnIndex) + 1] = (taux * montantHTValue) / 100;
    rowsData[rowIndex][parseInt(columnIndex)] = parseFloat(taux);
    calculatePageTotal(pageRows, parseInt(columnIndex) + 1);

}

let totalGene = 0;
function calculatePageTotal(pageRows, column) {
    let pageTotal = 0;
    // console.log('taille ' + pageRows.length);
    for (let index = 0; index < pageRows.length - 3; index++) {
        const row = pageRows[index];
        let test = false;
        for (let i = 0; i < 4; i++) {
            console.log(row[i])
            if (row[i] != null && row[i] != undefined && row[i] != "" && row[i].toString().toLowerCase().startsWith('total') || row[i].toString().toLowerCase().startsWith('tva')) {
                test = true;
            }
        }
        if (!test) {
            const totalValue = parseFloat(row[column]) || 0;
            pageTotal += totalValue;
        }

    }

    const lastRowIndex = pageRows.length - 1;
    if (pageRows[lastRowIndex]) {
        let val = pageRows[lastRowIndex - 1][3];
        let tva = (val != null && val !== undefined && val != "") ? ((val.split(' ')[1]).toString().trim()) : 10;
        let t = tva == '10' ? 10 : 5.5;
        pageRows[lastRowIndex - 2][column] = pageTotal.toFixed(2);
        pageRows[lastRowIndex - 1][column] = (pageTotal * t / 100).toFixed(2);
        pageRows[lastRowIndex][column] = (pageTotal + pageTotal * t / 100).toFixed(2);
    }
    //CALCUL TOTAL GENE
    totalGene = 0;
    totalTVA = 0;
    totalHT = 0;
    rowsData.forEach((element, index) => {
        if (element[0] != null && element[0] != "" && element[0].toLowerCase().trim().startsWith("total") && index != rowsData.length - 1) {
            totalGene += Number(element[column])
            totalTVA += Number(rowsData[index - 1][column])
            totalHT += Number(rowsData[index - 2][column])
        }
    });
    rowsData[rowsData.length - 3][(column)] = totalHT
    rowsData[rowsData.length - 2][(column)] = totalTVA
    rowsData[rowsData.length - 1][(column)] = totalGene
    displayTable(rowsData, sheet);
}



// Fonction pour ajouter une colonne au tableau
let numSituation = Number($('#numeroSituation').val());
// let numSituation = 3;
function addSituation(type) {
    numSituation = 0;
    rowsData[0].forEach(element => {
        if (element.toLowerCase().includes("situation")) {
            numSituation++;
        }
    });
    //SAVE SITUATION TO BD
    $.ajax({
        url: `${URLROOT}/public/json/devis.php?action=saveSituation`,
        type: 'POST',
        data: {
            idOP: $('#idOP').val(),
            typeSituation: type,
            numeroFacture: numeroFacture,
            dateFacture: dateFacture,
            numeroSituation: numSituation + 1,
            dateDebutSituation: dateDebutSituation,
            dateFinSituation: dateFinSituation,
            idAuteur: $('#idAuteur').val(),
            auteur: $('#auteur').val(),
            idDevis: $('#idDevis').val(),
        },
        dataType: "JSON",
        beforeSend: function () {

        },
        success: function (response2) {
            console.log("success 2");
            console.log(response2);
            if (response2 != "0" && response2 != "") {
                rowsData.forEach((row, index) => {
                    if (index == 0) {
                        row.push("Situation " + (numSituation + 1));
                        row.push("Total");
                        findColumnIndexes();
                    } else {
                        if (type == 'finale') {
                            const situationSum = situationColumnsIndexes.reduce((sum, colIndex) => {
                                return sum + (parseFloat(row[colIndex]) || 0);
                            }, 0);
                            let sit = (100 - situationSum);
                            row.push(sit);
                            let total = (sit * row[montantHTColumnIndex]) / 100;
                            row.push(total);
                        } else {
                            row.push("");
                            row.push("");
                        }
                    }

                });

                if (type == 'finale') {
                    $('#btnSituation').attr('hidden', 'true');
                }
                removeEmptyColumns(rowsData);

                displayTable(rowsData, sheet);
                setTimeout(() => {
                    $("#loadingModal").modal("hide");
                }, 1000);
            } else {
                setTimeout(() => {
                    $("#loadingModal").modal("hide");
                }, 1000);
                $("#msgError").text(
                    "Impossible d'ajouter la situation ! Réessayer ou contacter l'administrateur"
                );
                $('#errorOperation').modal('show');
            }
        },
        error: function (response2) {
            setTimeout(() => {
                $("#loadingModal").modal("hide");
            }, 1000);
            console.log(response2);
            $("#msgError").text(
                "Impossible d'ajouter la situation 2! Réessayer ou contacter l'administrateur"
            );
            $('#errorOperation').modal('show');
        },
        complete: function () {
            setTimeout(() => {
                $("#loadingModal").modal("hide");
            }, 1000);
        },
    });


}


function removeEmptyColumns(data) {
    let maxColumns = 0;

    for (let i = 0; i < data.length; i++) {
        for (let j = 0; j < data[i].length; j++) {
            if (data[i][j] !== "") {
                maxColumns = Math.max(maxColumns, j + 1);
            }
        }
    }
    for (let i = 0; i < data.length; i++) {
        data[i] = data[i].slice(0, maxColumns); // Garder seulement les colonnes avec des données
    }
}