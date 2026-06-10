

let filterIndex = 0;
let tableColumns = [];
function loadAdvancedFilter(tableName, containerId = 'divAvancedFilter') {
    console.log(tableName)
    $.ajax({
        url: `${URLROOT}/public/json/advanced-filter.php?action=getTableColumns&table=${tableName}`,
        dataType: 'json',
        success: function (response) {

            response.forEach(element => {
                if (element.name.toLowerCase().includes('date')) {
                    element.type = "date"
                }
            });
            // console.log("success")
            // console.log(response)
            renderAdvancedFilter(response, containerId);
        },
        error: function (response) {
            console.log("error")
            console.log(response);
        }
    });
}

function renderAdvancedFilter(columns, containerId) {
    tableColumns = columns; // utilisé par addFilter()
    const container = document.getElementById(containerId);
    container.innerHTML = `
        <div class="card-body">
            <form id="filterForm" class="row g-2 mt-2"></form>
            <button type="button" class="btn btn-sm btn-primary col-md-4 offset-4 mt-2"
                id="applyFilterBtn" onclick="applyFilters()">🔍 Appliquer les filtres</button>
            <button hidden type="button" class="btn btn-sm btn-secondary col-md-4 offset-4 mt-2"
                onclick="resetFilters()">🔁 Réinitialiser</button>
        </div>
        <div hidden  id="filter-summary" class="alert alert-info d-none mt-2">
            <strong>Filtres actifs :</strong>
            <ul id="active-filters" class="mb-0"></ul>
        </div>
    `;

    // Démarre avec un filtre
    addFilter();
}

function displayAvancedFilter(tableName) {
    const target = document.getElementById('divAvancedFilter');
    if (target.style.display === 'none') {
        target.style.display = 'block';
        loadAdvancedFilter(tableName, 'divAvancedFilter');
    } else {
        target.style.display = 'none';
        document.getElementById('filterForm').innerHTML = '';
        filterIndex = 0;
    }
}


function startFilter() {
    document.getElementById('initAddFilter').style.display = 'none';
    addFilter(); // Affiche la première ligne
    document.getElementById('applyFilterBtn').style.display = 'inline-block';
}

function addFilter() {
    const container = document.getElementById("filterForm");
    const row = document.createElement("div");
    row.className = "row align-items-center col-md-12 mb-2 filter-row";
    row.setAttribute("data-index", filterIndex);
    row.innerHTML = `  <div class="row col-md-12">
        ${filterIndex > 0 ? `
      
        <div class="col-md-1">
            <select name="logic[]" class="form-control">
                <option value="AND">ET</option>
                <option value="OR">OU</option>
            </select>
        </div>` : '<div class="col-md-1"></div>'}
        <div class="col-md-3">
            <select name="column[]" class="form-control" onchange="updateOperators(this)">
                ${tableColumns.map(col => `<option value="${col.name}" title="${col.description || ''}">${col.description || ''}</option>`).join('')}
            </select>
        </div>
        <div class="col-md-2">
            <select name="operator[]" class="form-control">
            </select>
        </div>
        <div class="col-md-3 value-container">
        <!-- le champ input sera inséré ici dynamiquement -->
        </div>
          <div class="col-md-3 d-flex gap-1">
            <button type="button" class="btn btn-sm btn-danger" onclick="removeFilter(this)">🗑</button>
        </div>
        </div>
    `;

    container.appendChild(row);
    const columnSelect = row.querySelector('[name="column[]"]');
    updateOperators(columnSelect);
    updateAddButton();
    filterIndex++;
}

function removeFilter(button) {
    const row = button.closest(".filter-row");
    row.remove();
    updateAddButton();

    // Si plus de filtres => réactiver le bouton initial
    if (document.querySelectorAll(".filter-row").length === 0) {
        // document.getElementById('initAddFilter').style.display = 'inline-block';

        filterIndex = 0;
        document.getElementById('applyFilterBtn').style.display = 'none';
        document.getElementById('divAvancedFilter').style.display = 'none';
    }
}


function updateAddButton() {
    // Supprime tous les "+" existants
    document.querySelectorAll(".btn-add-filter").forEach(btn => btn.remove());

    // Ajoute le "+" uniquement à la dernière ligne
    const rows = document.querySelectorAll(".filter-row");
    if (rows.length > 0) {
        const lastRow = rows[rows.length - 1];
        const container = lastRow.querySelector(".col-md-3.d-flex");
        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = "btn btn-sm btn-success btn-add-filter";
        btn.innerHTML = "➕";
        btn.onclick = addFilter;
        container.appendChild(btn);
    }
}

function applyFilters() {
    updateFilterSummary();
    $('#tabledata').DataTable().ajax.reload();
    document.getElementById('filter-summary').classList.add('d-none');
}

function updateFilterSummary() {
    const summaryBox = document.getElementById("filter-summary");
    const list = document.getElementById("active-filters");
    list.innerHTML = '';

    const rows = document.querySelectorAll(".filter-row");

    if (rows.length === 0) {
        summaryBox.classList.add("d-none");
        return;
    }

    rows.forEach((row, i) => {
        const logic = row.querySelector('[name="logic[]"]');
        const col = row.querySelector('[name="column[]"]');
        const op = row.querySelector('[name="operator[]"]');
        const val = row.querySelector('[name="value[]"]');

        if (!col || !op || !val) return;

        const text =
            `${i > 0 ? (logic?.value || "AND") + ' ' : ''}<strong>${col.value}</strong> ${op.value} "<em>${val.value}</em>"`;
        const li = document.createElement("li");
        li.innerHTML = text;
        list.appendChild(li);
    });

    summaryBox.classList.remove("d-none");
}

function resetFilters() {
    document.getElementById('filterForm').innerHTML = '';
    document.getElementById('filter-summary').classList.add('d-none');
    document.getElementById('initAddFilter').style.display = 'inline-block';
    filterIndex = 0;
    $('#tabledata').DataTable().ajax.reload();
}

// À adapter selon type SQL si tu veux pousser plus loin
function getOperatorsForType(sqlType, name) {
    if (sqlType.includes('int') || sqlType.includes('float') || sqlType.includes('double')) {
        return ['=', '!=', '<', '>', '<=', '>='];
    }
    if (sqlType.includes('date') || name.toLowerCase().includes('date')) {
        return ['=', '!=', '<', '>', '<=', '>='];
    }
    return ['=', '!=', 'LIKE', 'NOT LIKE', '-%', '%-'];
}

function updateOperators(columnSelect) {
    const selectedCol = columnSelect.value;
    const row = columnSelect.closest(".filter-row");
    const operatorSelect = row.querySelector('[name="operator[]"]');
    const valueContainer = row.querySelector(".value-container");

    const column = tableColumns.find(col => col.name === selectedCol);
    if (!column || !column.type) return;

    const operators = getOperatorsForType(column.type, column.name);
    operatorSelect.innerHTML = operators.map(op => {
        let label = op;
        if (op === "=") label = "Egal";
        if (op === "!=") label = "Différent";
        if (op === ">") label = "Supérieur";
        if (op === "<") label = "Inférieur";
        if (op === ">=") label = "Supérieur ou Egal";
        if (op === "<=") label = "Inférieur ou Egal";
        if (op === "LIKE") label = "Contient";
        if (op === "NOT LIKE") label = "Ne Contient Pas";
        if (op === "-%") label = "Commence Par";
        if (op === "%-") label = "Termine Par";
        return `<option value="${op}">${label}</option>`;
    }).join('');

    // Met à jour le champ de valeur
    let inputType = 'text';
    valueContainer.innerHTML = `<input name="value[]" class="form-control" type="${inputType}" placeholder="Valeur">`;
    if (column.type.includes('date') || column.name.toLowerCase().includes('date')) {
        inputType = 'date';
        valueContainer.innerHTML = `
        <select name="date_filter[]" class="form-control" onchange="handleDateOptionChange(this)">
            <option value="today">Aujourd'hui</option>
            <option value="this_week">Semaine en cours</option>
            <option value="this_month">Mois en cours</option>
            <option value="this_quarter">Trimestre en cours</option>
            <option value="this_semester">Semestre en cours</option>
            <option value="this_year">Année en cours</option>
            <option value="on_date">À la date du…</option>
            <option value="custom_range">Personnaliser</option>
        </select>
        <div class="custom-date-inputs mt-2"></div>`;
    } else if (
        column.type.includes('int') ||
        column.type.includes('float') ||
        column.type.includes('double') ||
        column.type.includes('decimal')
    ) {
        inputType = 'number';
        valueContainer.innerHTML = `<input name="value[]" class="form-control" type="${inputType}" placeholder="Valeur">`;
    }

}

function handleDateOptionChange(select) {
    const container = select.closest(".value-container").querySelector(".custom-date-inputs");
    const value = select.value;

    if (value === "on_date") {
        container.innerHTML = `
            <input type="date" name="date_value[]" class="form-control mt-1" />
        `;
    } else if (value === "custom_range") {
        container.innerHTML = `
            <div class="row g-1 mt-1">
                <div class="col"><input type="date" name="date_from[]" class="form-control" placeholder="Du"></div>
                <div class="col"><input type="date" name="date_to[]" class="form-control" placeholder="Au"></div>
            </div>
        `;
    } else {
        container.innerHTML = ''; // Pas besoin d’inputs pour les autres cas
    }
}