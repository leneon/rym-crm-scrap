<?php
// Utiliser les variables explicitement définies par la page appelante
$contextType = $documentContext ?? 'company';  // par défaut 'company'
$contextId = $documentContextId ?? 0;          // par défaut 0

// Pour le débogage (à retirer plus tard)
// echo "<!-- Contexte: $contextType, ID: $contextId -->";
?>

<div class="container-fluid">
    <div class="card-header bg-secondary">
        <div class="row">
            <div class="col-md-6">
                <h5 class="font-weight-bold text-white mt-2" id="exampleModalLabel">LISTE DES NOTES</h5>
            </div>
            <div class="col-md-6">
                <div class="float-right">
                    <button type="button" rel="tooltip" title="Ajouter" onclick="ShowModalNote(0, 'add')"
                        class="btn btn-sm btn-info  ml-1 nav-link" href="#" id="alertsDropdown" role="button">
                        <i class="fas fa-edit" style="color: #ffffff"></i>
                        Ajouter une Note
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="table-responsive mt-2">
        <div class="table-responsive">
            <table class="table table-bordered" id="dataTable200" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Voir</th>
                        <th>Note</th>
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

<!-- Champs cachés pour stocker le contexte -->
<input type="hidden" id="contextType" value="<?= $contextType ?>">
<input type="hidden" id="contextId" value="<?= $contextId ?>">

<?php
include_once dirname(__FILE__) . '/../blocs/functionBoiteModal.php';
?>
<script>
    // Initialisation au chargement de la page
    $(document).ready(function() {
        loadNotes();
    });
</script>