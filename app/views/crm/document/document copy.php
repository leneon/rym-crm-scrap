    <div class="modal-content">
        <div class="card-header bg-secondary">
            <div class="row">
                <div class="col-md-9">
                    <h5 class="mt-2 text-white">Document(s) du dossier</h5>
                </div>
                <div class="col-md-3">
                    <a type="button" onclick="onClickAddContent('listIntervenantsExistants','listIntervenants;addImmeuble;listImmeubles;addLot;listLots;addSociete;listSocietes;addIntervenant')" class="btn btn-sm btn-info  ml-1 nav-link " href="#" id="alertsDropdown" role="button">
                        <div class="mr-3">
                            <div class="bg-info ">
                                <i class="fas fa-list text-white p-2"></i><span class="font-weight-bold p-2 text-white">Ajouter document</span>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>

        <div class="card-body">
            <form id="msform" method="post" action="path/to/save" class="file-uploader mt-0" enctype="multipart/form-data">
                <!-- Hidden Inputs -->
                <input type="hidden" name="num" id="num" value="0">
                <input type="hidden" name="numeroOp" id="numeroOp" value="0">
                <input type="hidden" name="numU" id="numU" value="0">
                <input type="hidden" name="numeroContact" id="numeroContact" value="">
                <input type="hidden" name="URLROOT" id="URLROOT" value="your_url_root">
                <input type="hidden" name="idGestionnaire" id="idGestionnaire" value="0">
                <input type="hidden" name="nomUser" id="nomUser" value="John Doe">
                <input type="hidden" name="emailUser" id="emailUser" value="user@example.com">
                <input type="hidden" name="idUser" id="idUser" value="123">
                <input type="hidden" name="nomSyndic" id="nomSyndic" value="">

                <div class="row mt-3">
                    <div class="card col-md-12">
                        <div class="col-md-12 mx-0">
                            <div class="row register-form mt-0">
                                <fieldset>
                                    <legend class="px-0 text-center legend font-weight-bold text-uppercase">
                                        <i class="fas fa-file-alt text-white"></i>
                                        Pièces Jointes
                                    </legend>

                                    <!-- Documents Section -->
                                    <div class="card mt-4">
                                        <div class="card-header font-weight-bold">Liste des pièces jointes</div>
                                        <div class="card-body">
                                            <table class="table table-bordered" id="dataTable10" width="100%" cellspacing="0">
                                                <thead>
                                                    <tr>
                                                        <th>#</th>
                                                        <th>Nom du document</th>
                                                        <th>Date</th>
                                                        <th>Auteur</th>
                                                    </tr>
                                                </thead>
                                                <tbody>

                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </fieldset>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>






    <script>
        // Fonction pour déclencher le modal pour ajouter un document
        function onClickAddContent(param1, param2) {
            console.log("onClickAddContent appelé avec", param1, param2);
            $('#addDocumentModal').modal('show');
        }

        document.addEventListener('DOMContentLoaded', function() {
            const boutonAjouterDocument = document.querySelector('[onclick*="onClickAddContent"]');
            if (boutonAjouterDocument) {
                boutonAjouterDocument.addEventListener('click', function(e) {
                    $('#addDocumentModal').modal('show');
                });
            }
        });

        function saveDocumentModal() {
            const fileInput = document.getElementById('documentFile');
            const file = fileInput.files[0];

            if (!file) {
                alert('Veuillez sélectionner un fichier');
                return;
            }

            const formData = new FormData();
            formData.append('file', file);
            const newFileName = Date.now() + '_' + file.name;
            formData.append('newName', newFileName);
            formData.append('action', 'saveFileCompany'); // Ajout de l'action dans le formData

            const URLROOT = document.getElementById('URLROOT').value;

            // Premier appel pour sauvegarder le fichier
            $.ajax({
                url: `${URLROOT}/public/json/crm/document.php?action=saveFileCompany`,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    console.log('Réponse upload:', response);
                    try {
                        const jsonResponse = typeof response === 'string' ? JSON.parse(response) : response;

                        if (jsonResponse === "Success move file") {
                            // Créer l'entrée dans la base de données
                            const idCompany = document.querySelector('[name="idCompany"]')?.value || '0';
                            const idUser = document.querySelector('[name="idUser"]')?.value;
                            const nomUser = document.querySelector('[name="nomUser"]')?.value;

                            $.ajax({
                                url: `${URLROOT}/public/json/crm/document.php?action=createDocumentGroup`,
                                type: 'GET',
                                data: {
                                    idCompany: idCompany,
                                    idAuteur: idUser,
                                    auteur: nomUser,
                                    nomDocument: file.name,
                                    urlDocument: newFileName,
                                    urlDossier: 'company',
                                    publie: '0'
                                },
                                success: function(response) {
                                    console.log('Réponse création:', response);
                                    if (response.error) {
                                        console.error('Erreur:', response.error);
                                        alert('Erreur lors de l\'enregistrement: ' + response.error);
                                        return;
                                    }
                                    $('#addDocumentModal').modal('hide');
                                    loadDocuments();
                                    alert('Document enregistré avec succès');
                                },
                                error: function(xhr, status, error) {
                                    console.error('Erreur création document:', {
                                        xhr,
                                        status,
                                        error
                                    });
                                    alert('Erreur lors de l\'enregistrement du document');
                                }
                            });
                        } else {
                            console.error('Réponse upload invalide:', jsonResponse);
                            alert('Erreur lors du téléchargement du fichier');
                        }
                    } catch (e) {
                        console.error('Erreur parse:', e);
                        console.error('Réponse reçue:', response);
                        alert('Erreur lors du traitement de la réponse du serveur');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erreur upload:', {
                        xhr,
                        status,
                        error
                    });
                    alert('Erreur lors du téléchargement du fichier');
                }
            });
        }
        // Fonction pour charger les documents en utilisant AJAX
        function loadDocuments() {
            const URLROOT = document.getElementById('URLROOT').value;
            const idCompany = document.getElementById('idCompany').value;

            console.log("Loading documents for company:", idCompany); // Debug

            $.ajax({
                url: `${URLROOT}/public/json/crm/document.php?action=getDocumentByIDCompany`,
                type: 'GET',
                data: {
                    idCompany: idCompany
                },
                dataType: "JSON",
                success: function(documents) {
                    console.log("Documents received:", documents); // Debug

                    if ($.fn.DataTable.isDataTable('#dataTable10')) {
                        $('#dataTable10').DataTable().clear().destroy();
                        $('#dataTable10 tbody').empty();
                    }

                    let data = [];

                    if (documents && documents.length > 0) {
                        data = documents.map((document) => {
                            return [
                                "",
                                `<u><a style="color:blue; font-weight:bold" class="dropdown-item d-flex align-items-center" href="${URLROOT}/documents/company/${document.urlDocument}" target="_blank">${document.nomDocument}</a></u>`,
                                document.createDate || document.dateAjout,
                                document.auteur
                            ];
                        });
                    }

                    $('#dataTable10').DataTable({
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
                        }]
                    });
                },
                error: function(xhr, status, error) {
                    console.error("Error details:", {
                        status: status,
                        error: error,
                        response: xhr.responseText
                    });
                    $("#msgError").text("Erreur lors du chargement des documents !");
                    $('#errorOperation').modal('show');
                }
            });
        }
    </script>