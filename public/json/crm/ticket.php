<?php
header('Access-Control-Allow-Origin: *');
require_once "../../../app/config/config.php";
require_once "../../../app/libraries/Database.php";
require_once "../../../app/libraries/Model.php";
require_once "../../../app/libraries/SMTP.php";
require_once "../../../app/libraries/PHPMailer.php";
require_once "../../../app/libraries/Role.php";
require_once "../../../app/models/Ticket2.php";
session_start();

if (isset($_GET['action'])) {
    $db = new Database();
    $action = $_GET['action'];

    switch ($action) {
        case 'listTicketNontraite':

            $item = isset($_GET['item']) ? $_GET['item'] : '';
            $userRole = isset($_GET['userRole']) ? $_GET['userRole'] : '';
            $idContact = isset($_GET['idContact']) ? $_GET['idContact'] : '';
            $dateCreation = isset($_GET['dateCreation']) ? $_GET['dateCreation'] : '';
            $dateCreationOne = isset($_GET['dateCreationOne']) ? $_GET['dateCreationOne'] : '';
            $dateDebutCreation = isset($_GET['dateDebutCreation']) ? $_GET['dateDebutCreation'] : '';
            $dateFinCreation = isset($_GET['dateFinCreation']) ? $_GET['dateFinCreation'] : '';
            $dateCloture = isset($_GET['dateCloture']) ? $_GET['dateCloture'] : '';
            $dateClotureOne = isset($_GET['dateClotureOne']) ? $_GET['dateClotureOne'] : '';
            $dateDebutCloture = isset($_GET['dateDebutCloture']) ? $_GET['dateDebutCloture'] : '';
            $dateFinCloture = isset($_GET['dateFinCloture']) ? $_GET['dateFinCloture'] : '';
            $dateDebut = isset($_GET['dateDebut']) ? $_GET['dateDebut'] : '';
            $dateDebutOne = isset($_GET['dateDebutOne']) ? $_GET['dateDebutOne'] : '';
            $dateDebutDebut = isset($_GET['dateDebutDebut']) ? $_GET['dateDebutDebut'] : '';
            $dateFinDebut = isset($_GET['dateFinDebut']) ? $_GET['dateFinDebut'] : '';
            $dateFin = isset($_GET['dateFin']) ? $_GET['dateFin'] : '';
            $dateFinOne = isset($_GET['dateFinOne']) ? $_GET['dateFinOne'] : '';
            $dateDebutFin = isset($_GET['dateDebutFin']) ? $_GET['dateDebutFin'] : '';
            $dateFinFin = isset($_GET['dateFinFin']) ? $_GET['dateFinFin'] : '';
            $statut = isset($_GET['statut']) ? $_GET['statut'] : '';
            $categorie = isset($_GET['categorie']) ? $_GET['categorie'] : '';
            $employerhsr = isset($_GET['employerhsr']) ? $_GET['employerhsr'] : '';
            $depasse = isset($_GET['depasse']) ? $_GET['depasse'] : '';
            $traitement = isset($_GET['traitement']) ? $_GET['traitement'] : '';
            $employeWbccColoture = isset($_GET['employeWbccColoture']) ? $_GET['employeWbccColoture'] : '';
            $employeWbccAffect = isset($_GET['employeWbccAffect']) ? $_GET['employeWbccAffect'] : '';
            $employeWbccDemClo = isset($_GET['employeWbccDemClo']) ? $_GET['employeWbccDemClo'] : '';
            $groupe = isset($_GET['groupe']) ? $_GET['groupe'] : '';
            $idSite = isset($_GET['idSite']) ? $_GET['idSite'] : '';
            $idUtilisateur = isset($_GET['idUtilisateur']) ? $_GET['idUtilisateur'] : '';


            $numeroTicket = isset($_GET['numeroTicket']) ? $_GET['numeroTicket'] : '';
            $numeroTicketOne = isset($_GET['numeroTicketOne']) ? $_GET['numeroTicketOne'] : '';
            $numeroTicketDebut = isset($_GET['numeroTicketDebut']) ? $_GET['numeroTicketDebut'] : '';
            $numeroTicketFin = isset($_GET['numeroTicketFin']) ? $_GET['numeroTicketFin'] : '';


            $ticketObj = new Ticket2();
            $listenontraite = $ticketObj->getListTicketFiltre(
                $item,
                $employeWbccColoture,
                $dateCreation,
                $dateCreationOne,
                $dateDebutCreation,
                $dateFinCreation,
                $dateCloture,
                $dateClotureOne,
                $dateDebutCloture,
                $dateFinCloture,
                $dateDebut,
                $dateDebutOne,
                $dateDebutDebut,
                $dateFinDebut,
                $dateFin,
                $dateFinOne,
                $dateDebutFin,
                $dateFinFin,
                $statut,
                $categorie,
                $depasse,
                0,
                NULL,
                NULL,
                '',
                $employeWbccAffect,
                $employeWbccDemClo,
                '',
                $groupe,
                $idSite,
                $idUtilisateur,
                $numeroTicket,
                $numeroTicketOne,
                $numeroTicketDebut,
                $numeroTicketFin
            );
            ob_start();
?>
            <table class="styled-table table-tr-clickable table table-bordered" id="list-ticket-non-traite" width="100%"
                cellspacing="0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Numéro ticket</th>
                        <th>Email</th>
                        <th style="max-width: 20% !important;">Intitulé</th>
                        <th>Type</th>
                        <th>Statut</th>
                        <th>Date dernière MAJ</th>
                        <th>Date création</th>
                        <th>Date clôture</th>
                        <th>Date début</th>
                        <th>Date fin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $i = 0;
                    foreach ($listenontraite as $line) {
                        $i++;
                        $statut = '';
                        if ($line->statut == 0) {
                            $statut = '<sapan class="badge badge-danger" style="text-transform: none; border-radius: 0px; color: black; background: #E1E0DE; border: 1px solid;">Non traité</sapan>';
                        } elseif ($line->statut == 1) {
                            $statut = '<sapan class="badge badge-warning" style="text-transform: none; border-radius: 0px; color: black; background: #ff9007;">Traité</sapan>';
                        } elseif ($line->statut == 2) {
                            $statut = '<sapan class="badge badge-success" style="text-transform: none; border-radius: 0px; color: white;">Clôturé</sapan>';
                        } elseif ($line->statut == 3) {
                            $statut = '<sapan class="badge badge-danger" style="text-transform: none; border-radius: 0px; color: black; background: #eddc12;">Demande de clôture</sapan>';
                        }

                        $categorie = '';
                        if ($line->categorie == 1) {
                            $categorie = 'Email';
                            if ($line->messageNonLu > 0) {
                                $categorie .= '&nbsp;&nbsp;&nbsp;<i class="fas fa-comment-dots"></i>
                                        <span class="badge" id="" style="background: red; color: white;">' . $line->messageNonLu . '</span>';
                            }
                        }
                    ?>
                        <tr onclick=" location.href='<?= URLROOT . '/Ticket2/detail/' . $line->idTicket ?>' ">
                            <td><?= $i ?></td>
                            <td><?= $line->numero ?></td>
                            <td><?= $line->EmailSender ?></td>
                            <td><?= $line->intitule ?></td>
                            <td><?= $categorie ?></td>
                            <td><?= $statut ?></td>
                            <td><?= substr($line->dateMAJ, 8, 2) . '-' . substr($line->dateMAJ, 5, 2) . '-' . substr($line->dateMAJ, 0, 4) . ' ' . substr($line->dateMAJ, 11, 2) . ':' . substr($line->dateMAJ, 14, 2) ?>
                            </td>
                            <td><?= substr($line->DateCreation, 8, 2) . '-' . substr($line->DateCreation, 5, 2) . '-' . substr($line->DateCreation, 0, 4) . ' ' . substr($line->DateCreation, 11, 2) . ':' . substr($line->DateCreation, 14, 2) ?>
                            </td>
                            <td><?= substr($line->DateCloture, 8, 2) . '-' . substr($line->DateCloture, 5, 2) . '-' . substr($line->DateCloture, 0, 4) . ' ' . substr($line->DateCloture, 11, 2) . ':' . substr($line->DateCloture, 14, 2) ?>
                            </td>
                            <td style=" text-align: center; width: 10%;">
                                <?= substr($line->DateDebut, 8, 2) . '-' . substr($line->DateDebut, 5, 2) . '-' . substr($line->DateDebut, 0, 4) . ' ' . substr($line->DateDebut, 11, 2) . ':' . substr($line->DateDebut, 14, 2) ?>
                            </td>
                            <td
                                style=" text-align: center; width: 10%; <?= $line->DateFin < date('Y-m-d H:i:s') ? 'font-weight: bold; color: red' : '' ?>">
                                <?= $line->DateFin < date('Y-m-d H:i:s') ? '(<i class="fas fa-bell"></i>) <br/>' : '' ?>
                                <?= substr($line->DateFin, 8, 2) . '-' . substr($line->DateFin, 5, 2) . '-' . substr($line->DateFin, 0, 4) . ' ' . substr($line->DateFin, 11, 2) . ':' . substr($line->DateFin, 14, 2) ?>
                            </td>
                        </tr>
                    <?php
                    }
                    ?>
                </tbody>
            </table>
        <?php
            $response = ob_get_contents();
            ob_end_clean();
            echo json_encode($response);
            break;

        case 'listTicketTraite':
            $item = isset($_GET['item']) ? $_GET['item'] : '';
            $userRole = isset($_GET['userRole']) ? $_GET['userRole'] : '';
            $idContact = isset($_GET['idContact']) ? $_GET['idContact'] : '';
            $dateCreation = isset($_GET['dateCreation']) ? $_GET['dateCreation'] : '';
            $dateCreationOne = isset($_GET['dateCreationOne']) ? $_GET['dateCreationOne'] : '';
            $dateDebutCreation = isset($_GET['dateDebutCreation']) ? $_GET['dateDebutCreation'] : '';
            $dateFinCreation = isset($_GET['dateFinCreation']) ? $_GET['dateFinCreation'] : '';
            $dateCloture = isset($_GET['dateCloture']) ? $_GET['dateCloture'] : '';
            $dateClotureOne = isset($_GET['dateClotureOne']) ? $_GET['dateClotureOne'] : '';
            $dateDebutCloture = isset($_GET['dateDebutCloture']) ? $_GET['dateDebutCloture'] : '';
            $dateFinCloture = isset($_GET['dateFinCloture']) ? $_GET['dateFinCloture'] : '';
            $dateDebut = isset($_GET['dateDebut']) ? $_GET['dateDebut'] : '';
            $dateDebutOne = isset($_GET['dateDebutOne']) ? $_GET['dateDebutOne'] : '';
            $dateDebutDebut = isset($_GET['dateDebutDebut']) ? $_GET['dateDebutDebut'] : '';
            $dateFinDebut = isset($_GET['dateFinDebut']) ? $_GET['dateFinDebut'] : '';
            $dateFin = isset($_GET['dateFin']) ? $_GET['dateFin'] : '';
            $dateFinOne = isset($_GET['dateFinOne']) ? $_GET['dateFinOne'] : '';
            $dateDebutFin = isset($_GET['dateDebutFin']) ? $_GET['dateDebutFin'] : '';
            $dateFinFin = isset($_GET['dateFinFin']) ? $_GET['dateFinFin'] : '';
            $statut = isset($_GET['statut']) ? $_GET['statut'] : '';
            $categorie = isset($_GET['categorie']) ? $_GET['categorie'] : '';
            $employerhsr = isset($_GET['employerhsr']) ? $_GET['employerhsr'] : '';
            $depasse = isset($_GET['depasse']) ? $_GET['depasse'] : '';
            $traitement = isset($_GET['traitement']) ? $_GET['traitement'] : '';
            $employeWbccColoture = isset($_GET['employeWbccColoture']) ? $_GET['employeWbccColoture'] : '';
            $employeWbccAffect = isset($_GET['employeWbccAffect']) ? $_GET['employeWbccAffect'] : '';
            $employeWbccDemClo = isset($_GET['employeWbccDemClo']) ? $_GET['employeWbccDemClo'] : '';
            $ticketObj = new Ticket2();
            /*if($employeWbccDemClo =='' && $userRole != 1){
                $employeWbccDemClo=$idContact;
            }*/
            $groupe = isset($_GET['groupe']) ? $_GET['groupe'] : '';
            $idSite = isset($_GET['idSite']) ? $_GET['idSite'] : '';
            $idUtilisateur = isset($_GET['idUtilisateur']) ? $_GET['idUtilisateur'] : '';

            $numeroTicket = isset($_GET['numeroTicket']) ? $_GET['numeroTicket'] : '';
            $numeroTicketOne = isset($_GET['numeroTicketOne']) ? $_GET['numeroTicketOne'] : '';
            $numeroTicketDebut = isset($_GET['numeroTicketDebut']) ? $_GET['numeroTicketDebut'] : '';
            $numeroTicketFin = isset($_GET['numeroTicketFin']) ? $_GET['numeroTicketFin'] : '';


            $listetraite = $ticketObj->getListTicketFiltre(
                $item,
                $employeWbccColoture,
                $dateCreation,
                $dateCreationOne,
                $dateDebutCreation,
                $dateFinCreation,
                $dateCloture,
                $dateClotureOne,
                $dateDebutCloture,
                $dateFinCloture,
                $dateDebut,
                $dateDebutOne,
                $dateDebutDebut,
                $dateFinDebut,
                $dateFin,
                $dateFinOne,
                $dateDebutFin,
                $dateFinFin,
                $statut,
                $categorie,
                $depasse,
                5,
                NULL,
                NULL,
                '',
                $employeWbccAffect,
                $employeWbccDemClo,
                '',
                $groupe,
                $idSite,
                $idUtilisateur,
                $numeroTicket,
                $numeroTicketOne,
                $numeroTicketDebut,
                $numeroTicketFin
            );

            ob_start();
        ?>
            <table class="styled-table table-tr-clickable table table-bordered" id="list-ticket-traite" width="100%"
                cellspacing="0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Numéro ticket</th>
                        <th>Email</th>
                        <th style="max-width: 20% !important;">Intitulé</th>
                        <th>Type</th>
                        <th>Statut</th>
                        <th>Date dernière MAJ</th>
                        <th>Date création</th>
                        <th>Date début</th>
                        <th>Date fin</th>
                        <th>Auteur</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $i = 0;
                    foreach ($listetraite as $line) {
                        $i++;
                        $statut = '';
                        if ($line->statut == 0) {
                            $statut = '<sapan class="badge badge-danger" style="text-transform: none; border-radius: 0px; color: black; background: #E1E0DE; border: 1px solid;">Non traité</sapan>';
                        } elseif ($line->statut == 1) {
                            $statut = '<sapan class="badge badge-warning" style="text-transform: none; border-radius: 0px; color: black; background: #ff9007;">Traité</sapan>';
                        } elseif ($line->statut == 2) {
                            $statut = '<sapan class="badge badge-success" style="text-transform: none; border-radius: 0px; color: white;">Clôturé</sapan>';
                        } elseif ($line->statut == 3) {
                            $statut = '<sapan class="badge badge-danger" style="text-transform: none; border-radius: 0px; color: black; background: #eddc12;">Demande de clôture</sapan>';
                        }

                        $categorie = '';
                        if ($line->categorie == 1) {
                            $categorie = 'Email';
                            if ($line->messageNonLu > 0) {
                                $categorie .= '&nbsp;&nbsp;&nbsp;<i class="fas fa-comment-dots"></i>
                                        <span class="badge" id="" style="background: red; color: white;">' . $line->messageNonLu . '</span>';
                            }
                        }
                    ?>
                        <tr onclick=" location.href='<?= URLROOT . '/Ticket2/detail/' . $line->idTicket ?>' ">
                            <td><?= $i ?></td>
                            <td><?= $line->numero ?></td>
                            <td><?= $line->EmailSender ?></td>
                            <td><?= $line->intitule ?></td>
                            <td><?= $categorie ?></td>
                            <td><?= $statut ?></td>
                            <td><?= substr($line->dateMAJ, 8, 2) . '-' . substr($line->dateMAJ, 5, 2) . '-' . substr($line->dateMAJ, 0, 4) . ' ' . substr($line->dateMAJ, 11, 2) . ':' . substr($line->dateMAJ, 14, 2) ?>
                            </td>
                            <td><?= substr($line->DateCreation, 8, 2) . '-' . substr($line->DateCreation, 5, 2) . '-' . substr($line->DateCreation, 0, 4) . ' ' . substr($line->DateCreation, 11, 2) . ':' . substr($line->DateCreation, 14, 2) ?>
                            </td>
                            <td style=" text-align: center; width: 10%;">
                                <?= substr($line->DateDebut, 8, 2) . '-' . substr($line->DateDebut, 5, 2) . '-' . substr($line->DateDebut, 0, 4) . ' ' . substr($line->DateDebut, 11, 2) . ':' . substr($line->DateDebut, 14, 2) ?>
                            </td>
                            <td style=" text-align: center; width: 10%;">
                                <?= substr($line->DateFin, 8, 2) . '-' . substr($line->DateFin, 5, 2) . '-' . substr($line->DateFin, 0, 4) . ' ' . substr($line->DateFin, 11, 2) . ':' . substr($line->DateFin, 14, 2) ?>
                            </td>
                            <td><?= $line->prenomAuteurDemandeCloture . ' ' . $line->nomAuteurDemandeCloture  ?></td>
                        </tr>
                    <?php
                    }
                    ?>
                </tbody>
            </table>
        <?php
            $response = ob_get_contents();
            ob_end_clean();
            echo json_encode($response);
            break;

        case 'listTicketTraiteNoreply':
            $item = isset($_GET['item']) ? $_GET['item'] : '';
            $userRole = isset($_GET['userRole']) ? $_GET['userRole'] : '';
            $idContact = isset($_GET['idContact']) ? $_GET['idContact'] : '';
            $dateCreation = isset($_GET['dateCreation']) ? $_GET['dateCreation'] : '';
            $dateCreationOne = isset($_GET['dateCreationOne']) ? $_GET['dateCreationOne'] : '';
            $dateDebutCreation = isset($_GET['dateDebutCreation']) ? $_GET['dateDebutCreation'] : '';
            $dateFinCreation = isset($_GET['dateFinCreation']) ? $_GET['dateFinCreation'] : '';
            $dateCloture = isset($_GET['dateCloture']) ? $_GET['dateCloture'] : '';
            $dateClotureOne = isset($_GET['dateClotureOne']) ? $_GET['dateClotureOne'] : '';
            $dateDebutCloture = isset($_GET['dateDebutCloture']) ? $_GET['dateDebutCloture'] : '';
            $dateFinCloture = isset($_GET['dateFinCloture']) ? $_GET['dateFinCloture'] : '';
            $dateDebut = isset($_GET['dateDebut']) ? $_GET['dateDebut'] : '';
            $dateDebutOne = isset($_GET['dateDebutOne']) ? $_GET['dateDebutOne'] : '';
            $dateDebutDebut = isset($_GET['dateDebutDebut']) ? $_GET['dateDebutDebut'] : '';
            $dateFinDebut = isset($_GET['dateFinDebut']) ? $_GET['dateFinDebut'] : '';
            $dateFin = isset($_GET['dateFin']) ? $_GET['dateFin'] : '';
            $dateFinOne = isset($_GET['dateFinOne']) ? $_GET['dateFinOne'] : '';
            $dateDebutFin = isset($_GET['dateDebutFin']) ? $_GET['dateDebutFin'] : '';
            $dateFinFin = isset($_GET['dateFinFin']) ? $_GET['dateFinFin'] : '';
            $statut = isset($_GET['statut']) ? $_GET['statut'] : '';
            $categorie = isset($_GET['categorie']) ? $_GET['categorie'] : '';
            $employerhsr = isset($_GET['employerhsr']) ? $_GET['employerhsr'] : '';
            $depasse = isset($_GET['depasse']) ? $_GET['depasse'] : '';
            $traitement = isset($_GET['traitement']) ? $_GET['traitement'] : '';
            $employeWbccColoture = isset($_GET['employeWbccColoture']) ? $_GET['employeWbccColoture'] : '';
            $employeWbccAffect = isset($_GET['employeWbccAffect']) ? $_GET['employeWbccAffect'] : '';
            $employeWbccDemClo = isset($_GET['employeWbccDemClo']) ? $_GET['employeWbccDemClo'] : '';
            $ticketObj = new Ticket2();
            /*if($employeWbccDemClo =='' && $userRole != 1){
                $employeWbccDemClo=$idContact;
            }*/
            $groupe = isset($_GET['groupe']) ? $_GET['groupe'] : '';
            $idSite = isset($_GET['idSite']) ? $_GET['idSite'] : '';
            $idUtilisateur = isset($_GET['idUtilisateur']) ? $_GET['idUtilisateur'] : '';

            $numeroTicket = isset($_GET['numeroTicket']) ? $_GET['numeroTicket'] : '';
            $numeroTicketOne = isset($_GET['numeroTicketOne']) ? $_GET['numeroTicketOne'] : '';
            $numeroTicketDebut = isset($_GET['numeroTicketDebut']) ? $_GET['numeroTicketDebut'] : '';
            $numeroTicketFin = isset($_GET['numeroTicketFin']) ? $_GET['numeroTicketFin'] : '';


            $listetraite = $ticketObj->getListTicketFiltre(
                $item,
                $employeWbccColoture,
                $dateCreation,
                $dateCreationOne,
                $dateDebutCreation,
                $dateFinCreation,
                $dateCloture,
                $dateClotureOne,
                $dateDebutCloture,
                $dateFinCloture,
                $dateDebut,
                $dateDebutOne,
                $dateDebutDebut,
                $dateFinDebut,
                $dateFin,
                $dateFinOne,
                $dateDebutFin,
                $dateFinFin,
                $statut,
                $categorie,
                $depasse,
                6,
                NULL,
                NULL,
                '',
                $employeWbccAffect,
                $employeWbccDemClo,
                '',
                $groupe,
                $idSite,
                $idUtilisateur,
                $numeroTicket,
                $numeroTicketOne,
                $numeroTicketDebut,
                $numeroTicketFin
            );

            ob_start();
        ?>
            <table class="styled-table table-tr-clickable table table-bordered" id="list-ticket-traite-noreply" width="100%"
                cellspacing="0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Numéro ticket</th>
                        <th>Email</th>
                        <th style="max-width: 20% !important;">Intitulé</th>
                        <th>Type</th>
                        <th>Statut</th>
                        <th>Date dernière MAJ</th>
                        <th>Date création</th>
                        <th>Date début</th>
                        <th>Date fin</th>
                        <th>Auteur</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $i = 0;
                    foreach ($listetraite as $line) {
                        $i++;
                        $statut = '';
                        if ($line->statut == 0) {
                            $statut = '<sapan class="badge badge-danger" style="text-transform: none; border-radius: 0px; color: black; background: #E1E0DE; border: 1px solid;">Non traité</sapan>';
                        } elseif ($line->statut == 1) {
                            $statut = '<sapan class="badge badge-warning" style="text-transform: none; border-radius: 0px; color: black; background: #ff9007;">Traité</sapan>';
                        } elseif ($line->statut == 2) {
                            $statut = '<sapan class="badge badge-success" style="text-transform: none; border-radius: 0px; color: white;">Clôturé</sapan>';
                        } elseif ($line->statut == 3) {
                            $statut = '<sapan class="badge badge-danger" style="text-transform: none; border-radius: 0px; color: black; background: #eddc12;">Demande de clôture</sapan>';
                        }

                        $categorie = '';
                        if ($line->categorie == 1) {
                            $categorie = 'Email';
                            if ($line->messageNonLu > 0) {
                                $categorie .= '&nbsp;&nbsp;&nbsp;<i class="fas fa-comment-dots"></i>
                                        <span class="badge" id="" style="background: red; color: white;">' . $line->messageNonLu . '</span>';
                            }
                        }
                    ?>
                        <tr onclick=" location.href='<?= URLROOT . '/Ticket2/detail/' . $line->idTicket ?>' ">
                            <td><?= $i ?></td>
                            <td><?= $line->numero ?></td>
                            <td><?= $line->EmailSender ?></td>
                            <td><?= $line->intitule ?></td>
                            <td><?= $categorie ?></td>
                            <td><?= $statut ?></td>
                            <td><?= substr($line->dateMAJ, 8, 2) . '-' . substr($line->dateMAJ, 5, 2) . '-' . substr($line->dateMAJ, 0, 4) . ' ' . substr($line->dateMAJ, 11, 2) . ':' . substr($line->dateMAJ, 14, 2) ?>
                            </td>
                            <td><?= substr($line->DateCreation, 8, 2) . '-' . substr($line->DateCreation, 5, 2) . '-' . substr($line->DateCreation, 0, 4) . ' ' . substr($line->DateCreation, 11, 2) . ':' . substr($line->DateCreation, 14, 2) ?>
                            </td>
                            <td style=" text-align: center; width: 10%;">
                                <?= substr($line->DateDebut, 8, 2) . '-' . substr($line->DateDebut, 5, 2) . '-' . substr($line->DateDebut, 0, 4) . ' ' . substr($line->DateDebut, 11, 2) . ':' . substr($line->DateDebut, 14, 2) ?>
                            </td>
                            <td style=" text-align: center; width: 10%;">
                                <?= substr($line->DateFin, 8, 2) . '-' . substr($line->DateFin, 5, 2) . '-' . substr($line->DateFin, 0, 4) . ' ' . substr($line->DateFin, 11, 2) . ':' . substr($line->DateFin, 14, 2) ?>
                            </td>
                            <td><?= $line->prenomAuteurDemandeCloture . ' ' . $line->nomAuteurDemandeCloture  ?></td>
                        </tr>
                    <?php
                    }
                    ?>
                </tbody>
            </table>
        <?php
            $response = ob_get_contents();
            ob_end_clean();
            echo json_encode($response);
            break;

        case 'listTicketCloture':

            $item = isset($_GET['item']) ? $_GET['item'] : '';
            $userRole = isset($_GET['userRole']) ? $_GET['userRole'] : '';
            $idContact = isset($_GET['idContact']) ? $_GET['idContact'] : '';
            $dateCreation = isset($_GET['dateCreation']) ? $_GET['dateCreation'] : '';
            $dateCreationOne = isset($_GET['dateCreationOne']) ? $_GET['dateCreationOne'] : '';
            $dateDebutCreation = isset($_GET['dateDebutCreation']) ? $_GET['dateDebutCreation'] : '';
            $dateFinCreation = isset($_GET['dateFinCreation']) ? $_GET['dateFinCreation'] : '';
            $dateCloture = isset($_GET['dateCloture']) ? $_GET['dateCloture'] : '';
            $dateClotureOne = isset($_GET['dateClotureOne']) ? $_GET['dateClotureOne'] : '';
            $dateDebutCloture = isset($_GET['dateDebutCloture']) ? $_GET['dateDebutCloture'] : '';
            $dateFinCloture = isset($_GET['dateFinCloture']) ? $_GET['dateFinCloture'] : '';
            $dateDebut = isset($_GET['dateDebut']) ? $_GET['dateDebut'] : '';
            $dateDebutOne = isset($_GET['dateDebutOne']) ? $_GET['dateDebutOne'] : '';
            $dateDebutDebut = isset($_GET['dateDebutDebut']) ? $_GET['dateDebutDebut'] : '';
            $dateFinDebut = isset($_GET['dateFinDebut']) ? $_GET['dateFinDebut'] : '';
            $dateFin = isset($_GET['dateFin']) ? $_GET['dateFin'] : '';
            $dateFinOne = isset($_GET['dateFinOne']) ? $_GET['dateFinOne'] : '';
            $dateDebutFin = isset($_GET['dateDebutFin']) ? $_GET['dateDebutFin'] : '';
            $dateFinFin = isset($_GET['dateFinFin']) ? $_GET['dateFinFin'] : '';
            $statut = isset($_GET['statut']) ? $_GET['statut'] : '';
            $categorie = isset($_GET['categorie']) ? $_GET['categorie'] : '';
            $employerhsr = isset($_GET['employerhsr']) ? $_GET['employerhsr'] : '';
            $depasse = isset($_GET['depasse']) ? $_GET['depasse'] : '';
            $traitement = isset($_GET['traitement']) ? $_GET['traitement'] : '';
            $employeWbccColoture = isset($_GET['employeWbccColoture']) ? $_GET['employeWbccColoture'] : '';
            $employeWbccAffect = isset($_GET['employeWbccAffect']) ? $_GET['employeWbccAffect'] : '';
            $employeWbccDemClo = isset($_GET['employeWbccDemClo']) ? $_GET['employeWbccDemClo'] : '';
            $ticketObj = new Ticket2();
            /*if($employeWbccDemClo =='' && $userRole != 1){
                $employeWbccDemClo=$idContact;
            }*/
            $groupe = isset($_GET['groupe']) ? $_GET['groupe'] : '';
            $idSite = isset($_GET['idSite']) ? $_GET['idSite'] : '';
            $idUtilisateur = isset($_GET['idUtilisateur']) ? $_GET['idUtilisateur'] : '';

            $numeroTicket = isset($_GET['numeroTicket']) ? $_GET['numeroTicket'] : '';
            $numeroTicketOne = isset($_GET['numeroTicketOne']) ? $_GET['numeroTicketOne'] : '';
            $numeroTicketDebut = isset($_GET['numeroTicketDebut']) ? $_GET['numeroTicketDebut'] : '';
            $numeroTicketFin = isset($_GET['numeroTicketFin']) ? $_GET['numeroTicketFin'] : '';


            $listeCloture = $ticketObj->getListTicketFiltre(
                $item,
                $employeWbccColoture,
                $dateCreation,
                $dateCreationOne,
                $dateDebutCreation,
                $dateFinCreation,
                $dateCloture,
                $dateClotureOne,
                $dateDebutCloture,
                $dateFinCloture,
                $dateDebut,
                $dateDebutOne,
                $dateDebutDebut,
                $dateFinDebut,
                $dateFin,
                $dateFinOne,
                $dateDebutFin,
                $dateFinFin,
                $statut,
                $categorie,
                $depasse,
                1,
                NULL,
                NULL,
                '',
                $employeWbccAffect,
                $employeWbccDemClo,
                '',
                $groupe,
                $idSite,
                $idUtilisateur,
                $numeroTicket,
                $numeroTicketOne,
                $numeroTicketDebut,
                $numeroTicketFin
            );

            ob_start();
        ?>
            <table class="styled-table table-tr-clickable table table-bordered" id="list-ticket-cloture" width="100%"
                cellspacing="0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Numéro ticket</th>
                        <th>Email</th>
                        <th>Intitulé</th>
                        <th>Type</th>
                        <th>Statut</th>
                        <th>Date dernière MAJ</th>
                        <th>Date création</th>
                        <th>Date clôture</th>
                        <th>Date début</th>
                        <th>Date fin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $i = 0;
                    foreach ($listeCloture as $line) {
                        $i++;
                        $statut = '';
                        if ($line->statut == 0) {
                            $statut = '<sapan class="badge badge-danger" style="text-transform: none; border-radius: 0px; color: black; background: #E1E0DE; border: 1px solid;">Non traité</sapan>';
                        } elseif ($line->statut == 1) {
                            $statut = '<sapan class="badge badge-warning" style="text-transform: none; border-radius: 0px; color: black; background: #ff9007;">Traité</sapan>';
                        } elseif ($line->statut == 2) {
                            $statut = '<sapan class="badge badge-success" style="text-transform: none; border-radius: 0px; color: white;">Clôturé</sapan>';
                        } elseif ($line->statut == 3) {
                            $statut = '<sapan class="badge badge-danger" style="text-transform: none; border-radius: 0px; color: black; background: #eddc12;">Demande de clôture</sapan>';
                        }

                        $categorie = '';
                        if ($line->categorie == 1) {
                            $categorie = 'Email';
                            if ($line->messageNonLu > 0) {
                                $categorie .= '&nbsp;&nbsp;&nbsp;<i class="fas fa-comment-dots"></i>
                                        <span class="badge" id="" style="background: red; color: white;">' . $line->messageNonLu . '</span>';
                            }
                        }
                    ?>
                        <tr onclick=" location.href='<?= URLROOT . '/Ticket2/detail/' . $line->idTicket ?>' ">
                            <td><?= $i ?></td>
                            <td><?= $line->numero ?></td>
                            <td><?= $line->EmailSender ?></td>
                            <td><?= $line->intitule ?></td>
                            <td><?= $categorie ?></td>
                            <td><?= $statut ?></td>
                            <td><?= substr($line->dateMAJ, 8, 2) . '-' . substr($line->dateMAJ, 5, 2) . '-' . substr($line->dateMAJ, 0, 4) . ' ' . substr($line->dateMAJ, 11, 2) . ':' . substr($line->dateMAJ, 14, 2) ?>
                            </td>
                            <td><?= substr($line->DateCreation, 8, 2) . '-' . substr($line->DateCreation, 5, 2) . '-' . substr($line->DateCreation, 0, 4) . ' ' . substr($line->DateCreation, 11, 2) . ':' . substr($line->DateCreation, 14, 2) ?>
                            </td>
                            <td><?= substr($line->DateCloture, 8, 2) . '-' . substr($line->DateCloture, 5, 2) . '-' . substr($line->DateCloture, 0, 4) . ' ' . substr($line->DateCloture, 11, 2) . ':' . substr($line->DateCloture, 14, 2) ?>
                            </td>
                            <td><?= substr($line->DateDebut, 8, 2) . '-' . substr($line->DateDebut, 5, 2) . '-' . substr($line->DateDebut, 0, 4) . ' ' . substr($line->DateDebut, 11, 2) . ':' . substr($line->DateDebut, 14, 2) ?>
                            </td>
                            <td><?= substr($line->DateFin, 8, 2) . '-' . substr($line->DateFin, 5, 2) . '-' . substr($line->DateFin, 0, 4) . ' ' . substr($line->DateFin, 11, 2) . ':' . substr($line->DateFin, 14, 2) ?>
                            </td>

                        </tr>
                    <?php
                    }
                    ?>
                </tbody>
            </table>
        <?php
            $response = ob_get_contents();
            ob_end_clean();
            echo json_encode($response);
            break;

        case 'listTicketAffecte':
            $item = isset($_GET['item']) ? $_GET['item'] : '';
            $userRole = isset($_GET['userRole']) ? $_GET['userRole'] : '';
            $idContact = isset($_GET['idContact']) ? $_GET['idContact'] : '';
            $dateCreation = isset($_GET['dateCreation']) ? $_GET['dateCreation'] : '';
            $dateCreationOne = isset($_GET['dateCreationOne']) ? $_GET['dateCreationOne'] : '';
            $dateDebutCreation = isset($_GET['dateDebutCreation']) ? $_GET['dateDebutCreation'] : '';
            $dateFinCreation = isset($_GET['dateFinCreation']) ? $_GET['dateFinCreation'] : '';
            $dateCloture = isset($_GET['dateCloture']) ? $_GET['dateCloture'] : '';
            $dateClotureOne = isset($_GET['dateClotureOne']) ? $_GET['dateClotureOne'] : '';
            $dateDebutCloture = isset($_GET['dateDebutCloture']) ? $_GET['dateDebutCloture'] : '';
            $dateFinCloture = isset($_GET['dateFinCloture']) ? $_GET['dateFinCloture'] : '';
            $dateDebut = isset($_GET['dateDebut']) ? $_GET['dateDebut'] : '';
            $dateDebutOne = isset($_GET['dateDebutOne']) ? $_GET['dateDebutOne'] : '';
            $dateDebutDebut = isset($_GET['dateDebutDebut']) ? $_GET['dateDebutDebut'] : '';
            $dateFinDebut = isset($_GET['dateFinDebut']) ? $_GET['dateFinDebut'] : '';
            $dateFin = isset($_GET['dateFin']) ? $_GET['dateFin'] : '';
            $dateFinOne = isset($_GET['dateFinOne']) ? $_GET['dateFinOne'] : '';
            $dateDebutFin = isset($_GET['dateDebutFin']) ? $_GET['dateDebutFin'] : '';
            $dateFinFin = isset($_GET['dateFinFin']) ? $_GET['dateFinFin'] : '';
            $statut = isset($_GET['statut']) ? $_GET['statut'] : '';
            $categorie = isset($_GET['categorie']) ? $_GET['categorie'] : '';
            $employerhsr = isset($_GET['employerhsr']) ? $_GET['employerhsr'] : '';
            $depasse = isset($_GET['depasse']) ? $_GET['depasse'] : '';
            $traitement = isset($_GET['traitement']) ? $_GET['traitement'] : '';
            $employeWbccColoture = isset($_GET['employeWbccColoture']) ? $_GET['employeWbccColoture'] : '';
            $employeWbccAffect = isset($_GET['employeWbccAffect']) ? $_GET['employeWbccAffect'] : '';
            $employeWbccDemClo = isset($_GET['employeWbccDemClo']) ? $_GET['employeWbccDemClo'] : '';
            $ticketObj = new Ticket2();
            $employeWbccAffect .= '/1';
            $groupe = isset($_GET['groupe']) ? $_GET['groupe'] : '';
            $idSite = isset($_GET['idSite']) ? $_GET['idSite'] : '';
            $idUtilisateur = isset($_GET['idUtilisateur']) ? $_GET['idUtilisateur'] : '';

            $numeroTicket = isset($_GET['numeroTicket']) ? $_GET['numeroTicket'] : '';
            $numeroTicketOne = isset($_GET['numeroTicketOne']) ? $_GET['numeroTicketOne'] : '';
            $numeroTicketDebut = isset($_GET['numeroTicketDebut']) ? $_GET['numeroTicketDebut'] : '';
            $numeroTicketFin = isset($_GET['numeroTicketFin']) ? $_GET['numeroTicketFin'] : '';


            $listeAffectet = $ticketObj->getListTicketFiltre(
                $item,
                $employeWbccColoture,
                $dateCreation,
                $dateCreationOne,
                $dateDebutCreation,
                $dateFinCreation,
                $dateCloture,
                $dateClotureOne,
                $dateDebutCloture,
                $dateFinCloture,
                $dateDebut,
                $dateDebutOne,
                $dateDebutDebut,
                $dateFinDebut,
                $dateFin,
                $dateFinOne,
                $dateDebutFin,
                $dateFinFin,
                $statut,
                $categorie,
                $depasse,
                $traitement,
                NULL,
                NULL,
                '',
                $employeWbccAffect,
                $employeWbccDemClo,
                '',
                $groupe,
                $idSite,
                $idUtilisateur,
                $numeroTicket,
                $numeroTicketOne,
                $numeroTicketDebut,
                $numeroTicketFin
            );

            ob_start();
        ?>
            <table class="styled-table table-tr-clickable table table-bordered" id="list-ticket-affect" width="100%"
                cellspacing="0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Numéro ticket</th>
                        <th>Opération</th>
                        <th>Intitulé</th>
                        <th>Type</th>
                        <th>Statut</th>
                        <th>Date dernière MAJ</th>
                        <th>Date création</th>
                        <th>Date fin</th>
                        <th>Affecté à</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $i = 0;
                    foreach ($listeAffectet as $line) {
                        $i++;
                        $statut = '';
                        if ($line->statut == 0) {
                            $statut = '<sapan class="badge badge-danger" style="text-transform: none; border-radius: 0px; color: black; background: #E1E0DE; border: 1px solid;">Non traité</sapan>';
                        } elseif ($line->statut == 1) {
                            $statut = '<sapan class="badge badge-warning" style="text-transform: none; border-radius: 0px; color: black; background: #ff9007;">Traité</sapan>';
                        } elseif ($line->statut == 2) {
                            $statut = '<sapan class="badge badge-success" style="text-transform: none; border-radius: 0px; color: white;">Clôturé</sapan>';
                        } elseif ($line->statut == 3) {
                            $statut = '<sapan class="badge badge-danger" style="text-transform: none; border-radius: 0px; color: black; background: #eddc12;">Demande de clôture</sapan>';
                        }

                        $categorie = '';
                        if ($line->categorie == 1) {
                            $categorie = 'Email';
                            if ($line->messageNonLu > 0) {
                                $categorie .= '&nbsp;&nbsp;&nbsp;<i class="fas fa-comment-dots"></i>
                                        <span class="badge" id="" style="background: red; color: white;">' . $line->messageNonLu . '</span>';
                            }
                        }
                    ?>
                        <tr onclick=" location.href='<?= URLROOT . '/Ticket2/detail/' . $line->idTicket ?>' ">
                            <td><?= $i ?></td>
                            <td><?= $line->numero ?></td>
                            <td><?= $line->name ?></td>
                            <td><?= $line->intitule ?></td>
                            <td><?= $categorie ?></td>
                            <td><?= $statut ?></td>
                            <td><?= substr($line->dateMAJ, 8, 2) . '-' . substr($line->dateMAJ, 5, 2) . '-' . substr($line->dateMAJ, 0, 4) . ' ' . substr($line->dateMAJ, 11, 2) . ':' . substr($line->dateMAJ, 14, 2) ?>
                            </td>
                            <td><?= substr($line->DateCreation, 8, 2) . '-' . substr($line->DateCreation, 5, 2) . '-' . substr($line->DateCreation, 0, 4) . ' ' . substr($line->DateCreation, 11, 2) . ':' . substr($line->DateCreation, 14, 2) ?>
                            </td>
                            <td><?= substr($line->DateFin, 8, 2) . '-' . substr($line->DateFin, 5, 2) . '-' . substr($line->DateFin, 0, 4) . ' ' . substr($line->DateFin, 11, 2) . ':' . substr($line->DateFin, 14, 2) ?>
                            </td>
                            <td><?= $line->prenomAffect . ' ' . $line->nomAffect ?></td>
                        </tr>
                    <?php
                    }
                    ?>
                </tbody>
            </table>
        <?php
            $response = ob_get_contents();
            ob_end_clean();
            echo json_encode($response);
            break;

        case 'listTicketByContext':
            $_SESSION['fromContext'] = true;
            $contextType = isset($_GET['contextType']) ? $_GET['contextType'] : '';
            $contextId = isset($_GET['contextId']) ? $_GET['contextId'] : '';
            $groupe = isset($_GET['groupe']) ? $_GET['groupe'] : '';
            $idSite = isset($_GET['idSite']) ? $_GET['idSite'] : '';
            $idUtilisateur = isset($_GET['idUtilisateur']) ? $_GET['idUtilisateur'] : '';
            $ticketObj = new Ticket2();
            $listeOp = $ticketObj->getListTicketFiltre(
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                NULL,
                NULL,
                '',
                '',
                '',
                null,
                $groupe,
                $idSite,
                $idUtilisateur,
                '',
                '',
                '',
                '',
                $contextType,
                $contextId
            );
            ob_start();
        ?>
            <table class="styled-table table-tr-clickable table table-bordered" id="liste-emails-OP" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Numéro ticket</th>
                        <th>Email</th>
                        <th style="max-width: 20% !important;">Intitulé</th>
                        <th>Type</th>
                        <th>Statut</th>
                        <th>Date dernière MAJ</th>
                        <th>Date création</th>
                        <th>Date clôture</th>
                        <th>Date début</th>
                        <th>Date fin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $i = 0;
                    foreach ($listeOp as $line) {
                        $i++;
                        $statut = '';
                        if ($line->statut == 0) {
                            $statut = '<sapan class="badge badge-danger" style="text-transform: none; border-radius: 0px; color: black; background: #E1E0DE; border: 1px solid;">Non traité</sapan>';
                        } elseif ($line->statut == 1) {
                            $statut = '<sapan class="badge badge-warning" style="text-transform: none; border-radius: 0px; color: black; background: #ff9007;">Traité</sapan>';
                        } elseif ($line->statut == 2) {
                            $statut = '<sapan class="badge badge-success" style="text-transform: none; border-radius: 0px; color: white;">Clôturé</sapan>';
                        } elseif ($line->statut == 3) {
                            $statut = '<sapan class="badge badge-danger" style="text-transform: none; border-radius: 0px; color: black; background: #eddc12;">Demande de clôture</sapan>';
                        }

                        $categorie = '';
                        if ($line->categorie == 1) {
                            $categorie = 'Email';
                            if ($line->messageNonLu > 0) {
                                $categorie .= '&nbsp;&nbsp;&nbsp;<i class="fas fa-comment-dots"></i>
                                        <span class="badge" id="" style="background: red; color: white;">' . $line->messageNonLu . '</span>';
                            }
                        }
                    ?>
                        <tr onclick=" location.href='<?= URLROOT . '/Ticket2/detail/' . $line->idTicket ?>' ">
                            <td><?= $i ?></td>
                            <td><?= $line->numero ?></td>
                            <td><?= $line->EmailSender ?></td>
                            <td><?= $line->intitule ?></td>
                            <td><?= $categorie ?></td>
                            <td><?= $statut ?></td>
                            <td><?= substr($line->dateMAJ, 8, 2) . '-' . substr($line->dateMAJ, 5, 2) . '-' . substr($line->dateMAJ, 0, 4) . ' ' . substr($line->dateMAJ, 11, 2) . ':' . substr($line->dateMAJ, 14, 2) ?>
                            </td>
                            <td><?= substr($line->DateCreation, 8, 2) . '-' . substr($line->DateCreation, 5, 2) . '-' . substr($line->DateCreation, 0, 4) . ' ' . substr($line->DateCreation, 11, 2) . ':' . substr($line->DateCreation, 14, 2) ?>
                            </td>
                            <td><?= substr($line->DateCloture, 8, 2) . '-' . substr($line->DateCloture, 5, 2) . '-' . substr($line->DateCloture, 0, 4) . ' ' . substr($line->DateCloture, 11, 2) . ':' . substr($line->DateCloture, 14, 2) ?>
                            </td>
                            <td style=" text-align: center; width: 10%;">
                                <?= substr($line->DateDebut, 8, 2) . '-' . substr($line->DateDebut, 5, 2) . '-' . substr($line->DateDebut, 0, 4) . ' ' . substr($line->DateDebut, 11, 2) . ':' . substr($line->DateDebut, 14, 2) ?>
                            </td>
                            <td
                                style=" text-align: center; width: 10%; <?= $line->DateFin && $line->statut == 0 < date('Y-m-d H:i:s') ? 'font-weight: bold; color: red' : '' ?>">
                                <?= $line->DateFin && $line->statut == 0 < date('Y-m-d H:i:s') ? '(<i class="fas fa-bell"></i>) <br/>' : '' ?>
                                <?= substr($line->DateFin, 8, 2) . '-' . substr($line->DateFin, 5, 2) . '-' . substr($line->DateFin, 0, 4) . ' ' . substr($line->DateFin, 11, 2) . ':' . substr($line->DateFin, 14, 2) ?>
                            </td>
                        </tr>
                    <?php
                    }
                    ?>
                </tbody>
            </table>
        <?php
            $response = ob_get_contents();
            ob_end_clean();
            echo json_encode($response);
            break;

        case 'listTicketOpportunitySamePage':
            $_SESSION['fromContext'] = true;
            $idOpportunityF = isset($_GET['idOpportunityF']) ? $_GET['idOpportunityF'] : '';
            $groupe = isset($_GET['groupe']) ? $_GET['groupe'] : '';
            $idSite = isset($_GET['idSite']) ? $_GET['idSite'] : '';
            $idUtilisateur = isset($_GET['idUtilisateur']) ? $_GET['idUtilisateur'] : '';
            $ticketObj = new Ticket2();
            $listeOp = $ticketObj->getListTicketFiltre(
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                NULL,
                NULL,
                '',
                '',
                '',
                $idOpportunityF,
                $groupe,
                $idSite,
                $idUtilisateur,
                '',
                '',
                '',
                ''
            );
            ob_start();
        ?>
            <table class="styled-table table-tr-clickable table table-bordered" id="liste-emails-OP" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Numéro ticket</th>
                        <th>Opération</th>
                        <th style="max-width: 20% !important;">Intitulé</th>
                        <th>Type</th>
                        <th>Statut</th>
                        <th>Date dernière MAJ</th>
                        <th>Date création</th>
                        <th>Date clôture</th>
                        <th>Date début</th>
                        <th>Date fin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $i = 0;
                    foreach ($listeOp as $line) {
                        $i++;
                        $statut = '';
                        if ($line->statut == 0) {
                            $statut = '<sapan class="badge badge-danger" style="text-transform: none; border-radius: 0px; color: black; background: #E1E0DE; border: 1px solid;">Non traité</sapan>';
                        } elseif ($line->statut == 1) {
                            $statut = '<sapan class="badge badge-warning" style="text-transform: none; border-radius: 0px; color: black; background: #ff9007;">Traité</sapan>';
                        } elseif ($line->statut == 2) {
                            $statut = '<sapan class="badge badge-success" style="text-transform: none; border-radius: 0px; color: white;">Clôturé</sapan>';
                        } elseif ($line->statut == 3) {
                            $statut = '<sapan class="badge badge-danger" style="text-transform: none; border-radius: 0px; color: black; background: #eddc12;">Demande de clôture</sapan>';
                        }

                        $categorie = '';
                        if ($line->categorie == 1) {
                            $categorie = 'Email';
                            if ($line->messageNonLu > 0) {
                                $categorie .= '&nbsp;&nbsp;&nbsp;<i class="fas fa-comment-dots"></i>
                                        <span class="badge" id="" style="background: red; color: white;">' . $line->messageNonLu . '</span>';
                            }
                        }
                    ?>
                        <tr onclick=" 
                                    checkHideLoaderModalConversation(<?= $line->idTicket ?>);
                                    $('#title-modal-conv').html('Ticket N°: <?= $line->numero ?>'); 
                                    $('#intitule-containt').html(`<?php echo 'Intitulé: ' . htmlspecialchars($line->intitule) ?>`); 
                                    $('#modalConversationSamePage').modal('show');
                                    
                                    ">
                            <td><?= $i ?></td>
                            <td><?= $line->numero ?></td>
                            <td><?= $line->name ?></td>
                            <td><?= $line->intitule ?></td>
                            <td><?= $categorie ?></td>
                            <td><?= $statut ?></td>
                            <td><?= substr($line->dateMAJ, 8, 2) . '-' . substr($line->dateMAJ, 5, 2) . '-' . substr($line->dateMAJ, 0, 4) . ' ' . substr($line->dateMAJ, 11, 2) . ':' . substr($line->dateMAJ, 14, 2) ?>
                            </td>
                            <td><?= substr($line->DateCreation, 8, 2) . '-' . substr($line->DateCreation, 5, 2) . '-' . substr($line->DateCreation, 0, 4) . ' ' . substr($line->DateCreation, 11, 2) . ':' . substr($line->DateCreation, 14, 2) ?>
                            </td>
                            <td><?= substr($line->DateCloture, 8, 2) . '-' . substr($line->DateCloture, 5, 2) . '-' . substr($line->DateCloture, 0, 4) . ' ' . substr($line->DateCloture, 11, 2) . ':' . substr($line->DateCloture, 14, 2) ?>
                            </td>
                            <td style=" text-align: center; width: 10%;">
                                <?= substr($line->DateDebut, 8, 2) . '-' . substr($line->DateDebut, 5, 2) . '-' . substr($line->DateDebut, 0, 4) . ' ' . substr($line->DateDebut, 11, 2) . ':' . substr($line->DateDebut, 14, 2) ?>
                            </td>
                            <td
                                style=" text-align: center; width: 10%; <?= $line->DateFin && $line->statut == 0 < date('Y-m-d H:i:s') ? 'font-weight: bold; color: red' : '' ?>">
                                <?= $line->DateFin && $line->statut == 0 < date('Y-m-d H:i:s') ? '(<i class="fas fa-bell"></i>) <br/>' : '' ?>
                                <?= substr($line->DateFin, 8, 2) . '-' . substr($line->DateFin, 5, 2) . '-' . substr($line->DateFin, 0, 4) . ' ' . substr($line->DateFin, 11, 2) . ':' . substr($line->DateFin, 14, 2) ?>
                            </td>
                        </tr>
                    <?php
                    }
                    ?>
                </tbody>
            </table>
<?php
            $response = ob_get_contents();
            ob_end_clean();
            echo json_encode($response);
            break;

        case 'unsetSessionLoadTicket':
            $_SESSION['fromContext'] = false;
            echo json_encode($_SESSION['fromContext']);
            break;
    }
}
