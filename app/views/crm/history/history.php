<div class="card shadow mb-4 col-md-12">
    <input type="hidden" name="URLROOT" id="URLROOT" value="<?= URLROOT ?>">
    <div class="card-header bg-secondary text-white">
        <div class="row">
            <div class="col-md-12">
                <h2 class="text-center font-weight-bold" id="titre">Historique des Actions</h2>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered" id="dataTable9" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Action</th>
                        <th>Nom de l'utilisateur</th>
                        <th>Date de l'action</th>
                        <!-- <th>Actions</th> -->
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $i = 0;
                    foreach ($historique as $action) {
                        $i++;
                    ?>
                        <tr>
                            <td><?= $i ?></td>
                            <td><?= $action->action ?></td>
                            <td><?= $action->nomComplet ?></td>
                            <td><?= $action->dateAction ?></td>
                            <!-- <td style="text-align: center">
                                <button type="button" class="btn btn-info btn-sm" data-toggle="tooltip" title="Voir Détails">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="btn btn-danger btn-sm delete-action"
                                    data-id="<?= $action->idHistorique ?>" data-action="<?= $action->action ?>"
                                    data-toggle="tooltip" title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td> -->
                        </tr>
                    <?php }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>