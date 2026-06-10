<!-- Styles spécifiques pour cette section -->
<style>
    .content-section {
        display: none;
    }

    .content-section.active {
        display: block;
    }

    .nav-link.active {
        background-color: #0A1F44 !important;
    }
</style>

<!-- Contenu Principal -->
<div class="row mt-0">
    <!-- Sidebar -->
    <div class="card col-md-2">
        <div class="row" id="sidebar">
            <!-- Détail Button -->
            <div class="col-md-12 col-sm-6 col-xs-6 mt-1">
                <div class="nav-item dropdown no-arrow">
                    <a type="button" class="btn btn-sm text-white text-left ml-1 nav-link dropdown-toggle" href="#"
                        data-section="detailOp" style="background-color: deepskyblue;">
                        <i class="fas fa-info-circle text-white"></i>
                        Détail
                    </a>
                </div>
            </div>

            <!-- Statut Button -->
            <div class="col-md-12 col-sm-6 col-xs-6 mt-1">
                <div class="nav-item dropdown no-arrow">
                    <a type="button" class="btn btn-sm text-white text-left ml-1 nav-link dropdown-toggle" href="#"
                        data-section="statutOp" style="background-color: dodgerblue">
                        <i class="fas fa-info-circle text-white"></i>
                        Statut
                    </a>
                </div>
            </div>

            <!-- Intervenants Button -->
            <div class="col-md-12 col-sm-6 col-xs-6 mt-1">
                <div class="nav-item dropdown no-arrow">
                    <a type="button" class="btn btn-sm text-white text-left ml-1 nav-link dropdown-toggle" href="#"
                        data-section="intervenantsOp" style="background-color: dodgerblue">
                        <i class="fas fa-users text-white"></i>
                        Intervenants
                    </a>
                </div>
            </div>

            <!-- Document Button -->
            <div class="col-md-12 col-sm-6 col-xs-6 mt-1">
                <div class="nav-item dropdown no-arrow">
                    <a type="button" class="btn btn-sm text-white text-left ml-1 nav-link dropdown-toggle" href="#"
                        data-section="documentsOp" style="background-color: dodgerblue">
                        <i class="fas fa-file text-white"></i>
                        Document(s)
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="col-md-10">
        <!-- Détail Section -->
        <div class="card mt-0 content-section active" id="detailOp">
            <div class="card-header bg-secondary">
                <div class="row">
                    <div class="col-md-7">
                        <h5 class="mt-2 text-white">Détails du dossier</h5>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <form id="detailForm" class="mt-0">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>N° de Dossier</label>
                                <input type="text" class="form-control" id="numeroDossier" readonly>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>N° de Dossier chez l'assuré</label>
                                <input type="text" class="form-control" id="referenceDO">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Type</label>
                                <select class="form-control" id="type">
                                    <option value="">-- Choisir --</option>
                                    <option value="Sinistres">Gestion de sinistre</option>
                                    <option value="A.M.O.">A.M.O.</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-danger" type="button">Annuler</button>
                        <button class="btn btn-success" type="submit">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Autres sections comme avant -->
        <div class="card mt-0 content-section" id="statutOp">
            <!-- Contenu du statut -->
            <div class="card-header bg-secondary">
                <div class="row">
                    <div class="col-md-7">
                        <h5 class="mt-2 text-white">Statut du dossier</h5>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label>État actuel</label>
                    <input type="text" class="form-control" readonly value="En cours">
                </div>
                <div class="form-group">
                    <label>Dernière mise à jour</label>
                    <input type="text" class="form-control" readonly value="01/02/2024">
                </div>
            </div>
        </div>

        <div class="card mt-0 content-section" id="intervenantsOp">
            <!-- Contenu des intervenants -->
        </div>

        <div class="card mt-0 content-section" id="documentsOp">
            <!-- Contenu des documents -->
        </div>
    </div>
</div>

<!-- Script spécifique pour cette section -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const navLinks = document.querySelectorAll('[data-section]');

        navLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();

                navLinks.forEach(l => l.classList.remove('active'));
                document.querySelectorAll('.content-section').forEach(section => {
                    section.classList.remove('active');
                });

                this.classList.add('active');

                const sectionId = this.getAttribute('data-section');
                const section = document.getElementById(sectionId);
                if (section) {
                    section.classList.add('active');
                }
            });
        });
    });
</script>