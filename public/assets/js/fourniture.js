

const fournitures = [];


function renderTable() {
    const tbody = document.querySelector('#fournitureTable tbody');
    tbody.innerHTML = ''; // Reset

    fournitures.forEach((f, index) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
    <td>${f.libelleMP}</td>
    <td>${f.descriptionMP || ''}</td>
    <td>${f.dateAchat}</td>
    <td>${f.numeroFacture || ''}</td>
    <td>${f.fournisseur || ''}</td>
    <td>${parseFloat(f.montantAchat).toFixed(2)}</td>
   
    <td>
        <button class="btn btn-sm btn-outline-warning me-2" onclick="editRow(${index})"><i class="fa fa-edit"></i></button>
        <button class="btn btn-sm btn-outline-danger" onclick="deleteRow(${index})"><i class="fa fa-trash"></i></button>
    </td>`;
        tbody.appendChild(tr);
    });

    // <td>${f.fichier.name ? `<a href="/path/to/uploads/${f.fichier.name}" target="_blank">${f.fichier.name}</a>` : ''}</td>
}

// Soumission du formulaire
document.getElementById('fournitureForm').addEventListener('submit', function (e) {
    e.preventDefault();

    const fichier = document.getElementById('fichierFourniture').files[0]; // objet File
    const data = {
        libelleMP: document.getElementById('libelleMP').value.trim(),
        descriptionMP: document.getElementById('descriptionMP').value.trim(),
        dateAchat: document.getElementById('dateAchat').value,
        numeroFacture: document.getElementById('numeroFacture').value.trim(),
        fournisseur: document.getElementById('fournisseur').value.trim(),
        montantAchat: document.getElementById('montantAchat').value,
        fichier: fichier || null // on garde l'objet File
    };

    const index = parseInt(document.getElementById('rowIndex').value, 10);

    if (index === -1) { // Ajout
        fournitures.push(data);
    } else { // Mise à jour
        fournitures[index] = data;
    }

    // console.log(fournitures)

    renderTable();
    this.reset(); // Réinitialise le formulaire
    document.getElementById('rowIndex').value = -1;
    $('#fournitureModal').modal('hide');
});

// Modification
window.editRow = function (index) {
    const f = fournitures[index];
    document.getElementById('rowIndex').value = index;
    document.getElementById('libelleMP').value = f.libelleMP;
    document.getElementById('descriptionMP').value = f.descriptionMP;
    document.getElementById('dateAchat').value = f.dateAchat;
    document.getElementById('numeroFacture').value = f.numeroFacture;
    document.getElementById('fournisseur').value = f.fournisseur;
    document.getElementById('montantAchat').value = f.montantAchat;

    document.querySelector('#fournitureModal .modal-title').textContent = 'Modifier la fourniture';
    $('#fournitureModal').modal('show');
};

// Suppression
window.deleteRow = function (index) {
    if (confirm('Supprimer cette fourniture ?')) {
        fournitures.splice(index, 1);
        renderTable();
    }
};

function onClickSiAchatFourniture() {
    if ($('.siAchatFourniture:checked').val() == '1') {
        $('#divFourniture').removeAttr('hidden');
    } else {
        $('#divFourniture').attr('hidden', '');

    }
}
