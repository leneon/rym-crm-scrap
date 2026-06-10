<div class="container-fluid mt-4">
    <div class="section-title mb-4">
        <div class="row">
            <div class="col-md-12">
                <h2>
                    <span><i class="fas fa-file-upload" style="color: #0A1F44"></i></span>
                    Ajout de Documents
                </h2>
            </div>
        </div>
    </div>

    <?php if (empty($idImmeuble) && empty($idContact) && empty($idCompany)): ?>
    <div class="alert alert-danger" role="alert">
        <i class="fas fa-exclamation-triangle mr-2"></i>
        <strong>Erreur :</strong> Les paramètres d'identification sont manquants. Veuillez utiliser le lien fourni dans l'email.
    </div>
    <?php endif; ?>

    <div class="card shadow mb-4">
        <div class="card-header bg-secondary text-white">
            <h4 class="mb-0">
                <i class="fas fa-info-circle mr-2"></i>
                Nous vous invitons à nous transmettre les documents suivants :
            </h4>
        </div>
        <div class="card-body">
            <form id="documentForm" enctype="multipart/form-data">
                <!-- Documents administratifs -->
                <div class="document-category mb-4">
                    <div class="category-header mb-3">
                        <h5 class="font-weight-bold text-primary">
                            <i class="fas fa-folder-open mr-2"></i>
                            1. Documents administratifs
                        </h5>
                    </div>
                    <div class="file-upload-section" data-category="administratifs">
                        <div class="file-upload-zone" onclick="document.getElementById('files_administratifs').click()">
                            <i class="fas fa-cloud-upload-alt fa-3x mb-3"></i>
                            <p class="mb-2">Cliquez pour sélectionner des fichiers</p>
                            <small class="text-muted">Vous pouvez sélectionner plusieurs fichiers</small>
                        </div>
                        <input type="file" name="files_administratifs[]" id="files_administratifs" class="d-none"
                            accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" multiple>
                        <div id="fileList_administratifs" class="file-list mt-3"></div>
                    </div>
                </div>

                <!-- Documents financiers -->
                <div class="document-category mb-4">
                    <div class="category-header mb-3">
                        <h5 class="font-weight-bold text-success">
                            <i class="fas fa-money-bill-wave mr-2"></i>
                            2. Documents financiers
                        </h5>
                    </div>
                    <div class="file-upload-section" data-category="financiers">
                        <div class="file-upload-zone" onclick="document.getElementById('files_financiers').click()">
                            <i class="fas fa-cloud-upload-alt fa-3x mb-3"></i>
                            <p class="mb-2">Cliquez pour sélectionner des fichiers</p>
                            <small class="text-muted">Vous pouvez sélectionner plusieurs fichiers</small>
                        </div>
                        <input type="file" name="files_financiers[]" id="files_financiers" class="d-none"
                            accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" multiple>
                        <div id="fileList_financiers" class="file-list mt-3"></div>
                    </div>
                </div>

                <!-- Documents techniques -->
                <div class="document-category mb-4">
                    <div class="category-header mb-3">
                        <h5 class="font-weight-bold text-warning">
                            <i class="fas fa-tools mr-2"></i>
                            3. Documents techniques
                        </h5>
                    </div>
                    <div class="file-upload-section" data-category="techniques">
                        <div class="file-upload-zone" onclick="document.getElementById('files_techniques').click()">
                            <i class="fas fa-cloud-upload-alt fa-3x mb-3"></i>
                            <p class="mb-2">Cliquez pour sélectionner des fichiers</p>
                            <small class="text-muted">Vous pouvez sélectionner plusieurs fichiers</small>
                        </div>
                        <input type="file" name="files_techniques[]" id="files_techniques" class="d-none"
                            accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" multiple>
                        <div id="fileList_techniques" class="file-list mt-3"></div>
                    </div>
                </div>

                <!-- Autres documents -->
                <div class="document-category mb-4">
                    <div class="category-header mb-3">
                        <h5 class="font-weight-bold text-info">
                            <i class="fas fa-file-alt mr-2"></i>
                            4. Autres documents
                        </h5>
                    </div>
                    <div class="file-upload-section" data-category="autres">
                        <div class="file-upload-zone" onclick="document.getElementById('files_autres').click()">
                            <i class="fas fa-cloud-upload-alt fa-3x mb-3"></i>
                            <p class="mb-2">Cliquez pour sélectionner des fichiers</p>
                            <small class="text-muted">Vous pouvez sélectionner plusieurs fichiers</small>
                        </div>
                        <input type="file" name="files_autres[]" id="files_autres" class="d-none"
                            accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" multiple>
                        <div id="fileList_autres" class="file-list mt-3"></div>
                    </div>
                </div>

                <!-- Boutons d'action -->
                <div class="row mt-4">
                    <div class="col-12 text-right">
                        <button type="button" class="btn btn-secondary mr-2" onclick="resetForm()">
                            <i class="fas fa-redo mr-2"></i>Réinitialiser
                        </button>
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <i class="fas fa-save mr-2"></i>Enregistrer les documents
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    .document-category {
        border: 1px solid #dee2e6;
        border-radius: 0.5rem;
        padding: 1.5rem;
        background-color: #f8f9fa;
        transition: all 0.3s ease;
    }

    .document-category:hover {
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        border-color: #0A1F44;
    }

    .category-header {
        border-bottom: 2px solid #dee2e6;
        padding-bottom: 0.75rem;
    }

    .file-upload-zone {
        border: 2px dashed #ced4da;
        border-radius: 0.5rem;
        padding: 2rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        background-color: #fff;
    }

    .file-upload-zone:hover {
        border-color: #0A1F44;
        background-color: #f8f9fa;
    }

    .file-upload-zone i {
        color: #0A1F44;
    }

    .file-list {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }

    .file-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.75rem;
        background-color: #fff;
        border: 1px solid #dee2e6;
        border-radius: 0.25rem;
        transition: all 0.2s ease;
    }

    .file-item:hover {
        background-color: #f8f9fa;
        border-color: #0A1F44;
    }

    .file-item-info {
        display: flex;
        align-items: center;
        flex: 1;
    }

    .file-item-info i {
        margin-right: 0.5rem;
        color: #0A1F44;
    }

    .file-item-name {
        font-weight: 500;
        color: #212529;
    }

    .file-item-size {
        color: #6c757d;
        font-size: 0.875rem;
        margin-left: 0.5rem;
    }

    .file-item-remove {
        background-color: #dc3545;
        color: #fff;
        border: none;
        border-radius: 0.25rem;
        padding: 0.25rem 0.5rem;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .file-item-remove:hover {
        background-color: #c82333;
    }

    .empty-state {
        text-align: center;
        padding: 1rem;
        color: #6c757d;
        font-style: italic;
    }

    #submitBtn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    /* Styles pour les notifications toast */
    .toast-notification {
        position: fixed;
        top: 20px;
        right: 20px;
        min-width: 300px;
        max-width: 500px;
        padding: 1rem 1.5rem;
        margin-bottom: 1rem;
        border-radius: 0.5rem;
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        z-index: 9999;
        opacity: 0;
        transform: translateX(400px);
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
    }

    .toast-notification.show {
        opacity: 1;
        transform: translateX(0);
    }

    .toast-notification-success {
        background-color: #28a745;
        color: white;
        border-left: 4px solid #1e7e34;
    }

    .toast-notification-error {
        background-color: #dc3545;
        color: white;
        border-left: 4px solid #c82333;
    }

    .toast-notification-content {
        display: flex;
        align-items: center;
        width: 100%;
    }

    .toast-notification-content i {
        font-size: 1.25rem;
        margin-right: 0.75rem;
    }
</style>

<script>
    const URLROOT = '<?= URLROOT ?>';
    
    const urlParams = new URLSearchParams(window.location.search);
    const idImmeuble = urlParams.get('idImmeuble') || null;
    const idContact = urlParams.get('idContact') || null;
    const idCompany = urlParams.get('idCompany') || null;
    
    // Vérifier que les paramètres sont présents
    if (!idImmeuble && !idContact && !idCompany) {
        document.getElementById('documentForm').style.display = 'none';
    }
    
    const fileLists = {
        'administratifs': [],
        'financiers': [],
        'techniques': [],
        'autres': []
    };

    // Gestion des fichiers pour chaque catégorie
    const categories = ['administratifs', 'financiers', 'techniques', 'autres'];

    categories.forEach(category => {
        const input = document.getElementById(`files_${category}`);
        const fileListDiv = document.getElementById(`fileList_${category}`);

        input.addEventListener('change', function (e) {
            handleFiles(e.target.files, category);
        });

        // Gestion du drag and drop
        const uploadZone = input.closest('.file-upload-section').querySelector('.file-upload-zone');

        uploadZone.addEventListener('dragover', function (e) {
            e.preventDefault();
            e.stopPropagation();
            this.style.borderColor = '#0A1F44';
            this.style.backgroundColor = '#e9ecef';
        });

        uploadZone.addEventListener('dragleave', function (e) {
            e.preventDefault();
            e.stopPropagation();
            this.style.borderColor = '#ced4da';
            this.style.backgroundColor = '#fff';
        });

        uploadZone.addEventListener('drop', function (e) {
            e.preventDefault();
            e.stopPropagation();
            this.style.borderColor = '#ced4da';
            this.style.backgroundColor = '#fff';

            const files = e.dataTransfer.files;
            handleFiles(files, category);
        });
    });

    function handleFiles(files, category) {
        Array.from(files).forEach(file => {
            // Vérifier si le fichier n'est pas déjà dans la liste
            const isDuplicate = fileLists[category].some(f =>
                f.name === file.name && f.size === file.size
            );

            if (!isDuplicate) {
                fileLists[category].push(file);
                updateFileList(category);
            }
        });
    }

    function updateFileList(category) {
        const fileListDiv = document.getElementById(`fileList_${category}`);
        const files = fileLists[category];

        if (files.length === 0) {
            fileListDiv.innerHTML = '<div class="empty-state">Aucun fichier sélectionné</div>';
            return;
        }

        let html = '';
        files.forEach((file, index) => {
            const fileSize = formatFileSize(file.size);
            const fileIcon = getFileIcon(file.name);

            html += `
                <div class="file-item">
                    <div class="file-item-info">
                        <i class="${fileIcon}"></i>
                        <span class="file-item-name">${escapeHtml(file.name)}</span>
                        <span class="file-item-size">(${fileSize})</span>
                    </div>
                    <button type="button" class="file-item-remove" onclick="removeFile('${category}', ${index})">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
        });

        fileListDiv.innerHTML = html;
    }

    function removeFile(category, index) {
        fileLists[category].splice(index, 1);
        updateFileList(category);
    }

    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
    }

    function getFileIcon(fileName) {
        const ext = fileName.split('.').pop().toLowerCase();
        const iconMap = {
            'pdf': 'fas fa-file-pdf text-danger',
            'doc': 'fas fa-file-word text-primary',
            'docx': 'fas fa-file-word text-primary',
            'xls': 'fas fa-file-excel text-success',
            'xlsx': 'fas fa-file-excel text-success',
            'jpg': 'fas fa-file-image text-info',
            'jpeg': 'fas fa-file-image text-info',
            'png': 'fas fa-file-image text-info'
        };
        return iconMap[ext] || 'fas fa-file text-secondary';
    }

    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, m => map[m]);
    }

    function resetForm() {
        categories.forEach(category => {
            fileLists[category] = [];
            document.getElementById(`files_${category}`).value = '';
            updateFileList(category);
        });
    }

    function showNotification(message, type = 'success') {
        // Créer l'élément de notification
        const notification = $(`
            <div class="toast-notification toast-notification-${type}" role="alert">
                <div class="toast-notification-content">
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} mr-2"></i>
                    <span>${message}</span>
                </div>
            </div>
        `);

        // Ajouter au body
        $('body').append(notification);

        // Afficher avec animation
        setTimeout(() => {
            notification.addClass('show');
        }, 100);

        // Masquer après 3 secondes
        setTimeout(() => {
            notification.removeClass('show');
            setTimeout(() => {
                notification.remove();
            }, 300);
        }, 3000);
    }

    // Gestion de la soumission du formulaire
    document.getElementById('documentForm').addEventListener('submit', function (e) {
        e.preventDefault();

        // Vérifier s'il y a au moins un fichier
        const totalFiles = Object.values(fileLists).reduce((sum, files) => sum + files.length, 0);

        if (totalFiles === 0) {
            showNotification('Veuillez sélectionner au moins un document à télécharger.', 'error');
            return;
        }

        const submitBtn = document.getElementById('submitBtn');
        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Enregistrement en cours...';

        // Créer FormData
        const formData = new FormData();

        categories.forEach(category => {
            fileLists[category].forEach((file, index) => {
                formData.append(`files_${category}[]`, file);
            });
        });

        // Ajouter les paramètres d'identification
        if (idImmeuble) {
            formData.append('idImmeubleF', idImmeuble);
        }
        if (idContact) {
            formData.append('idContactF', idContact);
        }
        if (idCompany) {
            formData.append('idCompanyF', idCompany);
        }

        // Envoyer les fichiers via AJAX vers l'endpoint JSON
        $.ajax({
            url: "<?= URLROOT ?>/public/json/campagne_cabinet_bruno/CampagneCb.php?action=saveDocuments",
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(data) {
                if (data.success) {
                    showNotification('Les documents ont été enregistrés avec succès !', 'success');
                    resetForm();
                } else {
                    showNotification('Erreur lors de l\'enregistrement : ' + (data.message || 'Une erreur est survenue'), 'error');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erreur:', error);
                console.error('Réponse:', xhr.responseText);
                showNotification('Une erreur est survenue lors de l\'enregistrement des documents.', 'error');
            },
            complete: function() {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        });
    });

    // Initialiser les listes de fichiers vides
    categories.forEach(category => {
        updateFileList(category);
    });
</script>