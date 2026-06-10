<?php
$active = "red";
$connectedUser = $data['connectedUser'] ?? null;
$companies = $data['companies'] ?? [];
$idUser = $connectedUser->idUtilisateur;
$fullNameUser = $connectedUser->fullName;
$numeroAuteur = $connectedUser->numeroContact;

// Fonction pour générer un code société uniforme
function generateCompanySocietyCode($company)
{
    $prefix = 'COMP';
    $year = date('y');
    $sequence = str_pad($company->idCompany, 4, '0', STR_PAD_LEFT);
    return "{$prefix}-{$year}-{$sequence}";
}
?>
<div class="section-title">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h2><span><i class="fas fa-fw fa-building" style="color: #0A1F44 "></i></span> GESTION DES SOCIÉTÉS</h2>
        </div>
        <div class="col-md-6 d-flex justify-content-end">
            <div class="d-flex align-items-center">
                <a type="button" rel="tooltip" title="Ajouter" href="<?= linkTo('CompanyGroup', 'company') ?>"
                    class="btn btn-sm btn-red ml-1 mr-2">
                    <i class="fas fa-plus" style="color: #ffffff"></i>
                    Ajouter une société
                </a>
                <div class="input-group">
                    <div class="custom-file">
                        <input type="file" name="file" class="custom-file-input" id="file" accept=".xlsx, .xls, .csv"
                            required>
                        <label class="custom-file-label" for="file">Importer société</label>
                    </div>
                    <div class="input-group-append">
                        <button class="btn btn-sm btn-red" type="button" id="btnImportCompany">
                            <i class="fas fa-upload" style="color: #ffffff"></i> Importer
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal pour afficher les résultats d'importation -->
<div class="modal fade" id="importResultModal" tabindex="-1" role="dialog" aria-labelledby="importResultModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="importResultModalLabel">Résultats de l'importation</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="importResultContent">
                <!-- Le contenu sera rempli dynamiquement -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                <button type="button" class="btn btn-primary" id="btnReloadAfterImport">Actualiser la page</button>
            </div>
        </div>
    </div>
</div>

<!-- DataTales Example -->
<div class="card shadow mb-4 col-md-12">
    <input type="hidden" name="URLROOT" id="URLROOT" value="<?= URLROOT ?>">
    <div class="card-header bg-secondary text-white">
        <div class="row">
            <div class="col-md-12">
                <h2 class="text-center font-weight-bold" id="titre">Liste des sociétés (<?= sizeof($companies) ?>)</h2>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered" id="dataTable16" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th>#</th>
                        
                        <th>Nom</th>
                        <th>Téléphone</th>
                        <th>Email</th>
                        <th>Ville</th>
                        <th>Catégorie</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $i = 0;
                    foreach ($companies as $company) {
                        $i++;
                        // Générer un code société uniforme
                        $companySocietyCode = generateCompanySocietyCode($company);
                    ?>
                        <tr>
                            <td><?= $i ?></td>
                            <td><?= $companySocietyCode ?></td>
                            <td><?= $company->name ?></td>
                            <td><?= $company->businessPhone ?></td>
                            <td><?= $company->email ?></td>
                            <td><?= $company->businessCity ?></td>
                            <td><?= $company->category ?></td>
                            <td style="text-align: center">
                                <a type="button" rel="tooltip" title="Modifier"
                                    href="<?= URLROOT ?>/companyGroup/company/<?= $company->idCompany ?>"
                                    class="btn btn btn-sm btn-warning  ml-1">
                                    <i class="fas fa-edit" style="color: #ffffff"></i>
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>


</div>

<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', function() {
        const fileInput = document.getElementById('file');
        const fileLabel = fileInput.nextElementSibling;

        fileInput.addEventListener('change', function() {
            if (fileInput.files.length > 0) {
                fileLabel.textContent = fileInput.files[0].name;
            } else {
                fileLabel.textContent = 'Importer société';
            }
        });

        $('#btnImportCompany').click(function() {
            if (fileInput.files.length === 0) {
                alert('Veuillez sélectionner un fichier.');
                return;
            }

            // Afficher un indicateur de chargement
            $('#importResultContent').html(
                '<div class="text-center"><i class="fas fa-spinner fa-spin fa-3x"></i><p class="mt-2">Importation en cours, veuillez patienter...</p></div>'
            );
            $('#importResultModal').modal('show');

            const formData = new FormData();
            formData.append('file', fileInput.files[0]);

            formData.append('user_id', '<?= $idUser ?>');
            formData.append('user_name', '<?= $fullNameUser ?>');
            formData.append('numero_auteur', '<?= $numeroAuteur ?>');

            $.ajax({
                url: '<?= URLROOT ?>/public/json/crm/company.php?action=importCompany',
                method: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                dataType: "json",
                success: function(response) {
                    console.log('Réponse complète:', response); // Pour le débogage

                    // Créer le conteneur pour les résultats
                    var resultHtml = '<div class="import-results">';

                    // Ajouter le message général
                    resultHtml += '<div class="alert ' + (response.success ? 'alert-success' :
                        'alert-danger') + '">';
                    resultHtml += '<h4>' + response.message + '</h4>';
                    resultHtml += '</div>';

                    // Ajouter le résumé
                    if (response.success_count) {
                        resultHtml += '<p class="text-success font-weight-bold">' + response
                            .success_count + '</p>';
                    }

                    if (response.errors_count) {
                        resultHtml += '<p class="text-danger font-weight-bold">Erreurs: ' +
                            response.errors_count + '</p>';
                    }

                    // Ajouter les détails si disponibles
                    if (response.detailed_results) {
                        // Tableau des succès
                        if (response.detailed_results.success && response.detailed_results
                            .success.length > 0) {
                            resultHtml += '<div class="card mb-4">';
                            resultHtml += '<div class="card-header bg-success text-white">';
                            resultHtml += 'Importations réussies (' + response.detailed_results
                                .success.length + ')';
                            resultHtml += '</div>';
                            resultHtml += '<div class="card-body">';
                            resultHtml += '<div class="table-responsive">';
                            resultHtml += '<table class="table table-bordered">';
                            resultHtml +=
                                '<thead><tr><th>Ligne</th><th>Société</th><th>SIRET</th><th>Détail</th></tr></thead>';
                            resultHtml += '<tbody>';

                            response.detailed_results.success.forEach(function(item) {
                                resultHtml += '<tr class="table-success">';
                                resultHtml += '<td>' + item.line + '</td>';
                                resultHtml += '<td>' + item.company_name + '</td>';
                                resultHtml += '<td>' + item.siret + '</td>';
                                resultHtml += '<td>' + (item.company_id || '-') +
                                    '</td>';
                                resultHtml += '<td>' + (item.contact_id || '-') +
                                    '</td>';
                                resultHtml += '<td>' + item.message + '</td>';
                                resultHtml += '</tr>';
                            });

                            resultHtml += '</tbody></table>';
                            resultHtml += '</div></div></div>';
                        }

                        // Tableau des échecs
                        if (response.detailed_results.failure && response.detailed_results
                            .failure.length > 0) {
                            resultHtml += '<div class="card mb-4">';
                            resultHtml += '<div class="card-header bg-danger text-white">';
                            resultHtml += 'Importations échouées (' + response.detailed_results
                                .failure.length + ')';
                            resultHtml += '</div>';
                            resultHtml += '<div class="card-body">';
                            resultHtml += '<div class="table-responsive">';
                            resultHtml += '<table class="table table-bordered">';
                            resultHtml +=
                                '<thead><tr><th>Ligne</th><th>Société</th><th>SIRET</th><th>Erreur</th></tr></thead>';
                            resultHtml += '<tbody>';

                            response.detailed_results.failure.forEach(function(item) {
                                resultHtml += '<tr class="table-danger">';
                                resultHtml += '<td>' + item.line + '</td>';
                                resultHtml += '<td>' + item.company_name + '</td>';
                                resultHtml += '<td>' + item.siret + '</td>';
                                resultHtml += '<td>' + item.message + '</td>';
                                resultHtml += '</tr>';
                            });

                            resultHtml += '</tbody></table>';
                            resultHtml += '</div></div></div>';
                        }
                    } else {
                        // Afficher les erreurs traditionnelles si detailed_results n'est pas disponible
                        if (response.errors && response.errors.length > 0) {
                            resultHtml += '<div class="card mb-4">';
                            resultHtml += '<div class="card-header bg-danger text-white">';
                            resultHtml += 'Erreurs (' + response.errors.length + ')';
                            resultHtml += '</div>';
                            resultHtml += '<div class="card-body">';
                            resultHtml += '<ul class="list-group">';

                            response.errors.forEach(function(error) {
                                resultHtml +=
                                    '<li class="list-group-item list-group-item-danger">' +
                                    error + '</li>';
                            });

                            resultHtml += '</ul>';
                            resultHtml += '</div></div>';
                        }
                    }

                    resultHtml += '</div>';

                    // Afficher les résultats
                    $('#importResultContent').html(resultHtml);
                },
                error: function(xhr, status, error) {
                    $('#importResultContent').html(
                        '<div class="alert alert-danger"><h4>Erreur lors de l\'importation</h4><p>' +
                        error +
                        '</p><p>Consultez la console pour plus de détails.</p></div>');
                    console.error("Détails de l'erreur AJAX :", xhr.responseText);
                }
            });
        });

        // Gestionnaire pour le bouton de rechargement
        $('#btnReloadAfterImport').click(function() {
            location.reload();
        });
    });
</script>

<style>
    #importResultModal.show {
        background-color: rgba(0, 0, 0, 0.5);
    }

    .import-results {
        margin-bottom: 20px;
    }

    .table-success {
        background-color: rgba(40, 167, 69, 0.1);
    }

    .table-danger {
        background-color: rgba(220, 53, 69, 0.1);
    }
</style>