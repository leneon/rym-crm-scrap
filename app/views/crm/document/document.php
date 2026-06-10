<?php
// Utiliser les variables explicitement définies par la page appelante
$contextType = $documentContext ?? 'company';  // par défaut 'company'
$contextId = $documentContextId ?? 0;          // par défaut 0

// Pour le débogage (à retirer plus tard)
// echo "<!-- Contexte: $contextType, ID: $contextId -->";
?>

<div class="card crm-section-card">
    <div class="card-header crm-card-header">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h5 class="mt-2 text-white mb-0">Pièces jointes</h5>
            </div>
            <div class="col-md-4 text-right crm-header-actions">
                <a type="button" class="btn btn-sm btn-info ml-1 nav-link btn-add-document crm-btn-icon" href="#">
                    <i class="fas fa-plus"></i>
                    Ajouter un document
                </a>
            </div>
        </div>
    </div>

    <div class="card-body">
        <form id="msform" method="post" action="path/to/save" class="file-uploader mt-0" enctype="multipart/form-data">
            <input type="hidden" name="contextType" id="contextType" value="<?= $contextType ?>">
            <input type="hidden" name="contextId" id="contextId" value="<?= $contextId ?>">

            <div class="row mt-3">
                <div class="col-md-12 px-0">
                    <div class="card crm-form-section-card">
                        <div class="card-header font-weight-bold">Liste des pièces jointes</div>
                        <div class="card-body">
                            <table class="table table-bordered" id="datatable1100" width="100%" cellspacing="0">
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
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    $(document).ready(function() {
        console.log("Initialisation du système KBIS");

        // Fonction utilitaire globale pour mettre à jour le champ KBIS
        window.updateKbisField = function(fileName) {
            console.log("Tentative de mise à jour du champ KBIS avec:", fileName);

            // Approche 1: Utiliser directement le champ dans le document actuel
            let kbisField = document.querySelector('input[name="kbs"]');
            let viewBtn = document.querySelector('.btn-view-kbis');

            if (kbisField) {
                kbisField.value = fileName;
                kbisField.setAttribute("value",
                    fileName); // Pour les navigateurs qui traitent différemment les attributs
                if (viewBtn) {
                    viewBtn.disabled = false;
                    viewBtn.removeAttribute('disabled'); // Alternative pour certains navigateurs
                }
                console.log("KBIS mis à jour directement dans le document");
                return true;
            }

            // Approche 2: Utiliser localStorage pour une communication inter-fenêtres fiable
            try {
                localStorage.setItem('kbisFileName', fileName);
                localStorage.setItem('kbisUpdateTimestamp', Date.now().toString());
                console.log("KBIS stocké dans localStorage");

                // Déclencher un événement global pour signaler la mise à jour
                try {
                    window.dispatchEvent(new CustomEvent('kbisStorageUpdated'));
                } catch (e) {
                    console.error("Erreur lors du déclenchement de l'événement:", e);
                }
                return true;
            } catch (e) {
                console.error("Erreur localStorage:", e);
            }

            return false;
        };

        // Écouteur pour les changements de localStorage (pour la communication entre onglets/fenêtres)
        window.addEventListener('storage', function(e) {
            console.log("Événement storage détecté:", e.key);
            if (e.key === 'kbisUpdateTimestamp' || e.key === 'kbisFileName') {
                try {
                    const fileName = localStorage.getItem('kbisFileName');
                    if (fileName) {
                        console.log("KBIS trouvé dans localStorage via événement storage:", fileName);
                        const kbisField = document.querySelector('input[name="kbs"]');
                        if (kbisField) {
                            kbisField.value = fileName;
                            kbisField.setAttribute("value", fileName);
                            const viewBtn = document.querySelector('.btn-view-kbis');
                            if (viewBtn) {
                                viewBtn.disabled = false;
                                viewBtn.removeAttribute('disabled');
                            }
                            console.log("KBIS mis à jour via localStorage event");
                        }
                    }
                } catch (e) {
                    console.error("Erreur lors du traitement de l'événement storage:", e);
                }
            }
        });

        // Vérifier au chargement si un KBIS est en attente dans localStorage
        try {
            // Vérifier d'abord le nouveau format
            const fileName = localStorage.getItem('kbisFileName');
            const updateTime = localStorage.getItem('kbisUpdateTimestamp');

            if (fileName && updateTime) {
                console.log("KBIS trouvé dans localStorage (nouveau format):", fileName);
                const now = Date.now();
                const timeElapsed = now - parseInt(updateTime || '0');

                // Considérer la mise à jour comme valide si elle date de moins de 10 minutes
                if (timeElapsed < 600000) {
                    if (window.updateKbisField(fileName)) {
                        console.log("KBIS mis à jour depuis localStorage (nouveau format)");
                    }
                } else {
                    console.log("KBIS dans localStorage trop ancien, ignoré");
                }
            }

            // Vérifier ensuite l'ancien format pour la compatibilité
            const pendingFile = localStorage.getItem('pendingKbisFile');
            if (pendingFile) {
                console.log("Fichier KBIS trouvé dans localStorage (ancien format):", pendingFile);
                if (window.updateKbisField(pendingFile)) {
                    localStorage.removeItem('pendingKbisFile');
                    console.log("KBIS mis à jour depuis localStorage (ancien format)");
                }
            }
        } catch (e) {
            console.error("Erreur lors de la vérification du localStorage", e);
        }

        // Écouteur pour l'événement personnalisé kbisStorageUpdated
        window.addEventListener('kbisStorageUpdated', function(e) {
            console.log("Événement kbisStorageUpdated capturé");
            const fileName = localStorage.getItem('kbisFileName');
            if (fileName) {
                const kbisField = document.querySelector('input[name="kbs"]');
                if (kbisField) {
                    kbisField.value = fileName;
                    kbisField.setAttribute("value", fileName);
                    const viewBtn = document.querySelector('.btn-view-kbis');
                    if (viewBtn) {
                        viewBtn.disabled = false;
                        viewBtn.removeAttribute('disabled');
                    }
                    console.log("KBIS mis à jour via kbisStorageUpdated");
                }
            }
        });

        // Écouter l'événement personnalisé kbisDocumentUploaded globalement
        window.addEventListener('kbisDocumentUploaded', function(e) {
            console.log("Événement kbisDocumentUploaded capturé au niveau window", e);
            if (e.detail && e.detail.fileName) {
                window.updateKbisField(e.detail.fileName);
            }
        }, true);

        document.addEventListener('kbisDocumentUploaded', function(e) {
            console.log("Événement kbisDocumentUploaded capturé au niveau document", e);
            if (e.detail && e.detail.fileName) {
                window.updateKbisField(e.detail.fileName);
            }
        }, true);
    });



    // Fonction pour déclencher le modal pour ajouter un document
    function onClickAddContent() {
        // Réinitialiser le flag KBIS
        window.documentIsKbis = false;
        $('#addDocumentModal').modal('show');
    }

    document.addEventListener('DOMContentLoaded', function() {

        const boutonAjouterDocument = document.querySelector('.btn-add-document');
        if (boutonAjouterDocument) {
            boutonAjouterDocument.addEventListener('click', function(e) {
                e.preventDefault();
                // Réinitialiser le flag KBIS
                window.documentIsKbis = false;
                $('#addDocumentModal').modal('show');
            });
        }

        // Gestionnaire pour le bouton d'upload du KBIS
        const btnAddKbis = document.querySelector('.btn-add-kbis');
        if (btnAddKbis) {
            btnAddKbis.addEventListener('click', function(e) {

                e.preventDefault();

                // Préparer les variables pour le modal de document
                const companyId = document.querySelector('input[name="idCompany"]')?.value || '0';

                // Définir les variables globales pour le contexte du document
                window.documentContext = 'company';
                window.documentContextId = companyId;
                window.documentIsKbis = true; // Marquer comme document KBIS
                console.log("okkkkk")
                // Afficher le modal de document existant
                $('#addDocumentModal').modal('show');
            });
        }

        // Gestionnaire pour le bouton de visualisation du KBIS
        const btnViewKbis = document.querySelector('.btn-view-kbis');
        if (btnViewKbis) {
            btnViewKbis.addEventListener('click', function(e) {
                e.preventDefault();
                const kbisFileName = document.querySelector('input[name="kbs"]').value;
                if (kbisFileName) {
                    // Ouvrir dans un nouvel onglet
                    window.open('<?= URLROOT ?>/documents/crm/pieceJointe/' + kbisFileName, '_blank');
                }
            });
        }

        // S'abonner à l'événement personnalisé pour la mise à jour du KBIS
        document.addEventListener('kbisDocumentUploaded', function(e) {
            console.log("Événement kbisDocumentUploaded reçu avec:", e.detail);
            // Mettre à jour le champ KBIS avec le nom du fichier
            if (e.detail && e.detail.fileName) {
                // Sélectionner le champ KBIS et mettre à jour sa valeur
                let kbisField = document.querySelector('input[name="kbs"]');
                console.log(kbisField)
                if (kbisField) {
                    kbisField.setAttribute("value", e.detail.fileName);
                    kbisField.value = e.detail.fileName;
                    // Activer le bouton de visualisation
                    const viewBtn = document.querySelector('.btn-view-kbis');
                    if (viewBtn) {
                        viewBtn.disabled = false;
                        viewBtn.removeAttribute('disabled');
                    }
                    console.log("Champ KBIS mis à jour avec:", e.detail.fileName);
                } else {
                    console.error("Champ KBIS non trouvé dans le document");
                }
            }
        });
    });

    // Fonction pour téléverser un document
    function uploadDocument() {
        const fileInput = document.getElementById('documentFile');
        const file = fileInput.files[0];

        // Utiliser les variables de contexte globales si disponibles
        const contextType = window.documentContext || document.getElementById('contextType').value;
        const contextId = window.documentContextId || document.getElementById('contextId').value;

        // Vérifier si c'est un document KBIS
        const isKbis = window.documentIsKbis || false;

        console.log("Téléversement pour:", contextType, contextId, isKbis ? "(KBIS)" : "");

        if (!file) {
            alert('Veuillez sélectionner un fichier');
            return;
        }

        // Créer FormData et ajouter les informations nécessaires
        const formData = new FormData();
        formData.append('file', file);

        // Action spécifique pour KBIS
        if (isKbis) {
            formData.append('action', 'saveKbisFile');
            formData.append('documentType', 'kbis');
        } else {
            // Déterminer l'action selon le contexte
            if (contextType === 'contact') {
                formData.append('action', 'saveFileContact');
            } else if (contextType === 'immeuble') {
                formData.append('action', 'saveFileImmeuble');
            } else {
                formData.append('action', 'saveFileCompany');
            }
        }

        // Ajouter l'ID approprié selon le contexte
        if (contextType === 'contact') {
            formData.append('idContact', contextId);
        } else if (contextType === 'immeuble') {
            formData.append('idImmeuble', contextId);
        } else {
            formData.append('idCompany', contextId);
        }

        // Ajouter les informations de l'utilisateur connecté
        formData.append('idUser', '<?php echo Role::connectedUser()->idUtilisateur; ?>');
        formData.append('fullName', '<?php echo Role::connectedUser()->fullName; ?>');

        $.ajax({
            url: '<?= URLROOT ?>/public/json/crm/document.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            xhrFields: {
                withCredentials: true
            },
            success: function(response) {
                try {
                    console.log("Réponse du serveur brute:", response);

                    // Analyse de la réponse pour tous les formats possibles
                    let result;
                    let fileName = null;

                    if (typeof response === 'string') {
                        try {
                            result = JSON.parse(response);
                        } catch (e) {
                            // Peut-être un texte simple
                            console.log("Réponse non-JSON:", response);
                            if (response.includes('success')) {
                                result = {
                                    status: 'success'
                                };
                                // Essayer d'extraire un nom de fichier d'une réponse texte
                                const match = response.match(
                                    /[0-9]{14}_KBIS_[0-9]+_[a-zA-Z0-9_.-]+\.[a-zA-Z0-9]+/);
                                if (match) fileName = match[0];
                            } else {
                                result = {
                                    status: 'error',
                                    message: response
                                };
                            }
                        }
                    } else {
                        result = response;
                    }

                    console.log("Réponse du serveur traitée:", result);

                    // Si succès et c'est un KBIS, tenter d'extraire le nom du fichier
                    if (result.status === 'success' || (typeof result === 'string' && result.includes(
                            'success'))) {
                        $('#addDocumentModal').modal('hide');

                        if (isKbis) {
                            console.log("Document KBIS téléversé avec succès");

                            // Rechercher le nom du fichier dans tous les formats possibles
                            if (!fileName) {
                                fileName = result.fileName ||
                                    (result.data && result.data.filename) ||
                                    (result.data && result.data.fileName);
                            }

                            console.log("Nom du fichier KBIS détecté:", fileName);

                            if (fileName) {
                                // Utiliser la fonction globale pour mettre à jour le champ KBIS
                                const updated = window.updateKbisField(fileName);

                                // Propager un événement personnalisé dans tous les contextes accessibles
                                const event = new CustomEvent('kbisDocumentUploaded', {
                                    detail: {
                                        fileName: fileName
                                    }
                                });

                                // Tenter de propager dans différents contextes
                                try {
                                    document.dispatchEvent(event);
                                } catch (e) {}
                                try {
                                    window.dispatchEvent(event);
                                } catch (e) {}
                                try {
                                    if (window.parent) window.parent.dispatchEvent(event);
                                } catch (e) {}
                                try {
                                    if (window.top) window.top.dispatchEvent(event);
                                } catch (e) {}

                                console.log("Événements kbisDocumentUploaded propagés");

                                // Notification utilisateur
                                alert("Le document KBIS a été téléversé avec succès." +
                                    (updated ? "" :
                                        " Veuillez rafraîchir la page pour voir les changements."));

                                // En dernier recours, forcer un rechargement
                                if (!updated) {
                                    try {
                                        if (window.parent && window.parent !== window) {
                                            window.parent.location.reload();
                                        }
                                    } catch (e) {
                                        console.log("Impossible de recharger la page parent");
                                    }
                                }
                            } else {
                                console.error("Nom du fichier KBIS non trouvé dans la réponse");
                                alert(
                                    "Le KBIS a été téléversé mais son nom n'a pas pu être déterminé. Veuillez rafraîchir la page."
                                );
                            }
                        } else {
                            // Documents standards
                            loadDocuments();
                        }
                    } else {
                        console.error("Erreur:", result.message);
                        $("#msgError").text(result.message || "Erreur lors de l'upload du document");
                        $('#errorOperation').modal('show');
                    }
                } catch (e) {
                    console.error('Erreur de parsing:', e);
                    console.error('Réponse brute:', response);
                    $("#msgError").text("Erreur lors de l'upload du document");
                    $('#errorOperation').modal('show');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erreur AJAX:', {
                    xhr: xhr.responseText,
                    status: status,
                    error: error
                });
                $("#msgError").text("Erreur lors de l'upload du document");
                $('#errorOperation').modal('show');
            },
            complete: function() {
                // Réinitialiser les variables globales après utilisation
                window.documentContext = undefined;
                window.documentContextId = undefined;
                window.documentIsKbis = false;
                console.log("Variables globales réinitialisées");
            }
        });
    }


    // Fonction pour charger les documents
    function loadDocuments() {
        const contextType = document.getElementById('contextType').value;
        const contextId = document.getElementById('contextId').value;

        console.log('Chargement des documents pour:', contextType, contextId);

        if (!contextId || contextId === '0') {
            console.error("ID de contexte manquant ou invalide");
            return;
        }

        let action;
        let params = {};

        // Déterminer l'action et les paramètres selon le contexte
        if (contextType === 'contact') {
            action = 'getDocumentByContactId';
            params.action = action;
            params.idContact = contextId;
        } else if (contextType === 'immeuble') {
            action = 'getDocumentByImmeuble';
            params.action = action;
            params.idImmeuble = contextId;
        } else {
            action = 'getDocumentByIDCompany';
            params.action = action;
            params.idCompany = contextId;
        }

        console.log('Requête avec params:', params);

        $.ajax({
            url: '<?= URLROOT ?>/public/json/crm/document.php',
            type: 'GET',
            data: params,
            dataType: "JSON",
            success: function(response) {
                console.log("Réponse reçue:", response);

                if (!response || !response.data || response.data.length === 0) {
                    console.log("Aucun document trouvé");
                    // Afficher un message "Aucun document"
                    $('table#datatable1100 tbody').html(
                        '<tr><td colspan="4" class="text-center">Aucun document disponible</td></tr>');
                    return;
                }

                if ($.fn.DataTable.isDataTable('#datatable1100')) {
                    $('#datatable1100').DataTable().destroy();
                }

                const table = $('#datatable1100').DataTable({
                    data: response.data.map(doc => {
                        const contextType = document.getElementById('contextType').value;
                        let documentUrl;
                        const rawUrl = doc.urlDocument || '';
                        const dossier = doc.urlDossier || '';

                        if (rawUrl.startsWith('http://') || rawUrl.startsWith('https://')) {
                            documentUrl = rawUrl;
                        } else if (rawUrl.startsWith('crm/arretes/')) {
                            documentUrl = `<?= URLROOT ?>/public/documents/${rawUrl}`;
                        } else if (dossier) {
                            documentUrl = `<?= URLROOT ?>/documents/${dossier}/${rawUrl}`;
                        } else if (rawUrl.startsWith('data/')) {
                            documentUrl = `<?= URLROOT ?>/json/arrete/pdf.php?file=${encodeURIComponent(rawUrl)}&inline=1`;
                        } else {
                            documentUrl = `<?= URLROOT ?>/documents/crm/pieceJointe/${rawUrl}`;
                        }
                        
                        return [
                            "",
                            `<a href="${documentUrl}" 
                        target="_blank" class="text-primary font-weight-bold">
                        ${doc.nomDocument}
                        </a>`,
                            doc.createDate,
                            doc.auteurNom || doc.auteur || 'Non spécifié'
                        ];
                    }),
                    language: {
                        url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/French.json'
                    },
                    columnDefs: [{
                            targets: 0,
                            render: function(data, type, row, meta) {
                                return meta.row + 1;
                            }
                        },
                        {
                            targets: 1,
                            className: 'text-left'
                        }
                    ]
                });
            },
            error: function(xhr, status, error) {
                console.error("Erreur chargement documents:", {
                    xhr: xhr.responseText,
                    status: status,
                    error: error
                });
                $("#msgError").text("Erreur lors du chargement des documents !");
                $('#errorOperation').modal('show');
            }
        });
    }

    // Initialisation lors du chargement de la page
    $(document).ready(function() {
        console.log("Page document chargée, initialisation...");
        // Initialiser le DataTable
        loadDocuments();

        // Gestionnaire pour le bouton d'ajout de document
        $('.btn-add-document').click(function(e) {
            e.preventDefault();
            // Réinitialiser le flag KBIS
            window.documentIsKbis = false;
            $('#addDocumentModal').modal('show');
        });
    });
</script>