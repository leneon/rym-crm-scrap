<script>
// JavaScript pour la gestion des notes
function ShowModalNote(idNote, action) {
    console.log(idNote);
    console.log(action);
    $("#idNote").attr("value", idNote);
    $("#actionNote").attr("value", action);
    if (idNote == "0") {
        tinymce.init({
            selector: '#noteText',
            height: 300,
            menubar: false,
            plugins: ['link', 'lists', 'autolink'],
            toolbar: 'undo redo | formatselect | bold italic | alignleft aligncenter alignright | bullist numlist',
            readOnly: false,
            content_readonly: false
        });
        $("#auteurNote").val(
            '<?= $_SESSION['connectedUser']->prenomContact . ' ' . $_SESSION['connectedUser']->nomContact ?>');
        $("#dateNote").val('<?= date('d-m-Y H:i') ?>');
        tinyMCE.get("noteText").setContent("");
        tinymce.activeEditor.getBody().setAttribute('contenteditable', true);
        $("#btnSaveNote").removeAttr('hidden');
        $("#viewNote").modal("show");
    } else {
        tinymce.init({
            selector: '#noteText',
            height: 300,
            menubar: false,
            plugins: ['link', 'lists', 'autolink'],
            toolbar: 'undo redo | formatselect | bold italic | alignleft aligncenter alignright | bullist numlist',
            readOnly: true,
            content_readonly: true
        });
        $.ajax({
            url: `<?= URLROOT ?>/public/json/crm/note.php?action=findById&id=` + idNote,
            type: 'POST',
            dataType: "JSON",
            success: function(response) {
                // console.log(response)
                $("#auteurNote").val(response.auteur);
                $("#dateNote").val(response.dateNote);
                tinyMCE.get("noteText").setContent(response.noteText);

                //NOTE NON MODIFIABLE APRES 48h (172800000 ms)
                const date1 = new Date(response.createDate);
                const date2 = new Date();
                const diffTime = Math.abs(date2 - date1);

                if (response.idUtilisateurF != '<?= $_SESSION['connectedUser']->idUtilisateur ?>' ||
                    response.isAutomatique == 1 ||
                    diffTime > 172800000) {
                    tinymce.activeEditor.getBody().setAttribute('contenteditable', false);
                    $("#btnSaveNote").attr('hidden', "hidden");
                } else {
                    tinymce.init({
                        selector: '#noteText',
                        height: 300,
                        menubar: false,
                        plugins: ['link', 'lists', 'autolink'],
                        toolbar: 'undo redo | formatselect | bold italic | alignleft aligncenter alignright | bullist numlist',
                        readOnly: false,
                        content_readonly: false
                    });
                    tinymce.activeEditor.getBody().setAttribute('contenteditable', true);
                    $("#btnSaveNote").removeAttr('hidden');
                }
                $("#viewNote").modal("show");
            },
            error: function(response) {
                console.log(response);
                $("#msgError").text("Impossible d'afficher la note !");
                $('#errorOperation').modal('show');
            }
        });
    }
}

function saveNote() {
    let noteText = tinyMCE.get("noteText").getContent();
    let plainText = tinyMCE.get("noteText").getContent({
        format: 'text'
    });
    let idNote = $("#idNote").val();
    let idCompany = $("#contextType").val() == 'company' ? $("#contextId").val() : "0";
    let idContact = $("#contextType").val() == 'contact' ? $("#contextId").val() : "0";
    let auteur = $("#auteurNote").val();
    let idUtilisateur = '<?= $_SESSION['connectedUser']->idUtilisateur ?>';

    console.log("Données à envoyer:", {
        action: 'saveNoteGroup',
        noteText: noteText,
        plainText: plainText,
        idNote: idNote,
        idCompany: idCompany,
        idContact: idContact,
        auteur: auteur,
        idUtilisateurF: idUtilisateur
    });

    $.ajax({
        url: '<?= URLROOT ?>/public/json/crm/note.php?action=saveNoteGroup',
        type: 'POST',
        data: {
            action: 'saveNoteGroup',
            noteText: noteText,
            plainText: plainText,
            idNote: idNote,
            idCompany: idCompany,
            idContact: idContact,
            auteur: auteur,
            idUtilisateurF: idUtilisateur
        },
        dataType: "JSON",
        success: function(response) {
            console.log("Réponse:", response);
            if (response == "ok" || response == "ok1") {
                $("#viewNote").modal("hide");
                loadNotes();
            } else {
                $("#msgError").text("Impossible d'enregistrer la note !");
                $('#errorOperation').modal('show');
            }
        },
        error: function(response) {
            console.log("Erreur:", response);
            $("#msgError").text("Erreur lors de l'enregistrement de la note !");
            $('#errorOperation').modal('show');
        }
    });
}

let notesTable;

function loadNotes(typeChargement = '') {

    const contextType = $("#contextType").val();
    const contextId = $("#contextId").val();

    let url, data;

    if (contextType == 'company') {
        url = '<?= URLROOT ?>/public/json/crm/note.php?action=getByIdCompany';
        data = {
            action: 'getByIdCompany',
            idCompany: contextId
        };
    } else if (contextType == 'contact') {
        url = '<?= URLROOT ?>/public/json/crm/note.php?action=getByIdContact';
        data = {
            action: 'getByIdContact',
            idContact: contextId
        };
    } else {
        console.error("Type de contexte non reconnu:", contextType);
        return;
    }

    $.ajax({
        url: url,
        type: 'GET',
        data: data,
        dataType: "JSON",
        success: function(notes) {
            // console.log(notes);
            // Détruire proprement l'instance existante si elle existe
            if ($.fn.DataTable != undefined && $.fn.DataTable.isDataTable('#dataTable200')) {
                $('#dataTable200').DataTable().clear().destroy();
                $('#dataTable200 tbody').empty();
            }

            let data = [];

            if (notes && notes.length > 0) {
                data = notes.map((note) => {
                    return [
                        "", // Colonne vide pour l'index, sera remplie par DataTables
                        `<a type="button" rel="tooltip" title="Voir la note"
                            onclick="ShowModalNote('${note.idNote}', 'edit')" class="btn btn-sm btn-info btn-simple btn-link">
                            <i class="fa fa-eye" aria-hidden="true"></i>
                        </a>`,
                        note.plainText,
                        formatDate2(note.dateNote),
                        note.auteurNote
                    ];
                });
            }

            // Initialiser une nouvelle instance de DataTable
            if ($.fn.DataTable != undefined) {
                notesTable = $('#dataTable200').DataTable({
                    data: data,
                    language: {
                        url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/French.json'
                    },
                    order: [
                        [0, 'asc']
                    ],
                    destroy: true,
                    columnDefs: [{
                            targets: 0,
                            orderable: false,
                            searchable: false,
                            render: function(data, type, row, meta) {
                                return meta.row + 1;
                            }
                        },
                        {
                            targets: 1,
                            orderable: false,
                            className: 'text-center'
                        }
                    ],
                    initComplete: function() {
                        $('#dataTable200 tbody').on('click', 'td:not(:nth-child(2))',
                            function() {
                                const rowData = notesTable.row(this.parentElement).data();
                                if (rowData) {
                                    const idNote = $(this.parentElement).find('a').attr(
                                        'onclick').match(/'([^']+)'/)[1];
                                    if (typeChargement == 'modal') {
                                        $('#modalListNotes').modal('show');
                                    } else {
                                        ShowModalNote(idNote, 'edit');
                                    }
                                }
                            });
                    }
                });
                if (typeChargement == 'modal') {
                    $('#modalListNotes').modal('show');
                }

            } else {
                console.log(contextType);
            }
        },
        error: function(response) {
            console.log("Erreur lors du chargement des notes:", response);
            $("#msgError").text("Erreur lors du chargement des notes !");
            $('#errorOperation').modal('show');
        }
    });
}



function formatDate2(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleString('fr-FR', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    });
}
</script>