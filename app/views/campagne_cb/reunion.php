<?php
$reunions = $data['reunions'] ?? [];
$userConnected = $_SESSION["connectedUser"] ?? null;

// 🔥 Récupérer l'ID immeuble depuis plusieurs sources possibles
$idImmeuble = $data['idImmeuble'] ?? 0;

// Si pas dans $data, essayer de récupérer depuis l'URL (paramètre GET)
if ($idImmeuble == 0 && isset($_GET['idImmeuble'])) {
    $idImmeuble = (int)$_GET['idImmeuble'];
}

// Si toujours pas trouvé, essayer de l'extraire depuis l'URL actuelle (segment de route)
if ($idImmeuble == 0) {
    $currentUrl = $_SERVER['REQUEST_URI'] ?? '';
    // Pattern pour extraire l'ID depuis /CampagneCb/detailImmeuble/XXXX
    if (preg_match('/\/detailImmeuble\/(\d+)/', $currentUrl, $matches)) {
        $idImmeuble = (int)$matches[1];
    }
}

// Si toujours pas trouvé et qu'on a des réunions, prendre depuis la première réunion
if ($idImmeuble == 0 && !empty($reunions)) {
    $firstReunion = reset($reunions);
    $idImmeuble = $firstReunion->idImmeuble ?? 0;
}

// Debug
error_log("🏢 ID Immeuble récupéré: " . $idImmeuble . " (depuis URL: " . ($_SERVER['REQUEST_URI'] ?? 'N/A') . ")");
?>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card shadow-lg border-0 mb-4">
            <div class="card-header text-white py-3" style="background: linear-gradient(135deg, #0A1F44 0%, #1a3a6e 100%);">
                <div class="d-flex align-items-center justify-content-between">
                    <h2 class="mb-0 font-weight-bold">
                        <i class="fas fa-users mr-2"></i>Réunions - RIC
                    </h2>
                    <span class="badge badge-light font-weight-bold px-3 py-2">
                        <?= count($reunions) ?> réunion(s)
                    </span>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($reunions)): ?>
                    <div class="p-5 text-center">
                        <div class="mb-3">
                            <i class="fas fa-calendar-times fa-4x text-muted"></i>
                        </div>
                        <h5 class="text-muted">Aucune réunion trouvée</h5>
                        <p class="text-muted">Aucune réunion n'a été programmée pour cet immeuble.</p>
                    </div>
                <?php else: ?>
                   <div class="table-responsive table-scroll-wrapper">
                        <table class="table table-hover mb-0" id="dataTableReunions">
                            <thead style="background: linear-gradient(135deg, #e8f4f8 0%, #d4e9f2 100%);">
                                <tr>
                                    <th class="border-0 text-center" style="color: #0A1F44; font-weight: 600;">
                                        <i class="fas fa-hashtag mr-1"></i>#
                                    </th>
                                    <th class="border-0" style="color: #0A1F44; font-weight: 600;">
                                        <i class="fas fa-file-alt mr-1"></i>Numéro
                                    </th>
                                    <th class="border-0" style="color: #0A1F44; font-weight: 600;">
                                        <i class="fas fa-heading mr-1"></i>Intitulé
                                    </th>
                                    <th class="border-0 text-center" style="color: #0A1F44; font-weight: 600;">
                                        <i class="fas fa-tag mr-1"></i>Type
                                    </th>
                                    <th class="border-0 text-center" style="color: #0A1F44; font-weight: 600;">
                                        <i class="fas fa-calendar-day mr-1"></i>Date début
                                    </th>
                                    <th class="border-0 text-center" style="color: #0A1F44; font-weight: 600;">
                                        <i class="fas fa-calendar-check mr-1"></i>Date fin
                                    </th>
                                    <th class="border-0 text-center" style="color: #0A1F44; font-weight: 600;">
                                        <i class="fas fa-users mr-1"></i>Participants
                                    </th>
                                    <th class="border-0 text-center" style="color: #0A1F44; font-weight: 600;">
                                        <i class="fas fa-list-ol mr-1"></i>Ordres du jour
                                    </th>
                                    <th class="border-0 text-center" style="color: #0A1F44; font-weight: 600;">
                                        <i class="fas fa-cog mr-1"></i>Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $index = 1;
                                $now = time(); // Timestamp actuel
                                
                                foreach ($reunions as $reunion): 
                                    $typeLabels = [
                                        1 => 'AG Ordinaire',
                                        2 => 'AG Extraordinaire',
                                        3 => 'Réunion Avant Vente',
                                        4 => 'Conseil Syndical',
                                        5 => 'Autre'
                                    ];
                                    $typeReunion = $typeLabels[$reunion->typeReunion ?? 0] ?? 'Non défini';
                                    
                                    $typeColors = [
                                        1 => '#4A90E2',
                                        2 => '#E94B3C',
                                        3 => '#50C878',
                                        4 => '#F5A623',
                                        5 => '#8E44AD'
                                    ];
                                    $typeColor = $typeColors[$reunion->typeReunion ?? 0] ?? '#6c757d';
                                    
                                    $dateDebut = !empty($reunion->dateDReunion) ? date('d/m/Y H:i', strtotime($reunion->dateDReunion)) : '-';
                                    $dateFin = !empty($reunion->dateFinReunion) ? date('d/m/Y H:i', strtotime($reunion->dateFinReunion)) : '-';
                                    
                                    $nbParticipants = isset($reunion->participants) ? count($reunion->participants) : 0;
                                    $nbOrdresDuJour = isset($reunion->ordresDuJour) ? count($reunion->ordresDuJour) : 0;
                                    
                                    // 🔥 VÉRIFIER SI LA RÉUNION EST ACCESSIBLE
                                    $dateDebutTimestamp = !empty($reunion->dateDReunion) ? strtotime($reunion->dateDReunion) : 0;
                                    $reunionAccessible = $dateDebutTimestamp > 0 && $dateDebutTimestamp >= $now;

                                    $idReunion = $reunion->idReunion ?? 0;
                                    
                                    if ($idImmeuble == 0) {
                                        $idImmeubleReunion = $reunion->idImmeuble ?? 0;
                                    } else {
                                        $idImmeubleReunion = $idImmeuble;
                                    }
                                    
                                    // Vérifier si l'utilisateur connecté est organisateur
                                    $isOrganisateur = false;
                                    if ($userConnected && isset($userConnected->idUtilisateur)) {
                                        $idUserConnected = $userConnected->idUtilisateur;
                                        $faitPar = $reunion->fait_par ?? 0;
                                        $faitPour = $reunion->fait_pour ?? 0;
                                        $isOrganisateur = ($faitPar == $idUserConnected) || ($faitPour == $idUserConnected);
                                    }
                                ?>
                                <tr style="transition: all 0.3s ease;">
                                    <td class="text-center align-middle">
                                        <span class="badge badge-pill" style="background: linear-gradient(135deg, #0A1F44 0%, #1a3a6e 100%); color: white; font-size: 0.9rem; padding: 0.4rem 0.8rem;">
                                            <?= $index++ ?>
                                        </span>
                                    </td>
                                    <td class="align-middle">
                                        <strong style="color: #0A1F44; font-size: 0.95rem;">
                                            <?= htmlspecialchars($reunion->numeroReunion ?? '', ENT_QUOTES, 'UTF-8') ?>
                                        </strong>
                                    </td>
                                    <td class="align-middle">
                                        <span style="color: #495057; font-size: 0.9rem;">
                                            <?= htmlspecialchars($reunion->intituleReunion ?? '', ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td class="text-center align-middle">
                                        <span class="badge badge-pill px-3 py-2" style="background-color: <?= $typeColor ?>; color: white; font-size: 0.85rem;">
                                            <?= htmlspecialchars($typeReunion, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td class="text-center align-middle">
                                        <div style="color: #495057; font-size: 0.9rem;">
                                            <i class="far fa-calendar-alt mr-1" style="color: #6c757d;"></i>
                                            <?= htmlspecialchars($dateDebut, ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    </td>
                                    <td class="text-center align-middle">
                                        <div style="color: #495057; font-size: 0.9rem;">
                                            <i class="far fa-calendar-check mr-1" style="color: #6c757d;"></i>
                                            <?= htmlspecialchars($dateFin, ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    </td>
                                    <td class="text-center align-middle">
                                        <button type="button" 
                                                class="btn btn-sm btn-participants" 
                                                data-reunion-id="<?= $reunion->idReunion ?? '' ?>"
                                                data-reunion-numero="<?= htmlspecialchars($reunion->numeroReunion ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); border: none; color: white; border-radius: 20px; padding: 0.4rem 1rem; font-size: 0.85rem; transition: all 0.3s ease;">
                                            <i class="fas fa-users mr-1"></i><?= $nbParticipants ?>
                                        </button>
                                    </td>
                                    <td class="text-center align-middle">
                                        <button type="button" 
                                                class="btn btn-sm btn-ordres" 
                                                data-reunion-id="<?= $reunion->idReunion ?? '' ?>"
                                                data-reunion-numero="<?= htmlspecialchars($reunion->numeroReunion ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                style="background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%); border: none; color: white; border-radius: 20px; padding: 0.4rem 1rem; font-size: 0.85rem; transition: all 0.3s ease;">
                                            <i class="fas fa-list mr-1"></i><?= $nbOrdresDuJour ?>
                                        </button>
                                    </td>
                                    <td class="text-center align-middle">
                                        <div class="btn-group-vertical" role="group" style="gap: 0.5rem;">
                                            <?php if ($reunionAccessible): ?>
                                                <button type="button"
                                                        class="btn btn-sm btn-join-reunion"
                                                        onclick="rejoindreReunion(<?= $idImmeubleReunion ?>, <?= $idReunion ?>)"
                                                        title="Rejoindre la réunion"
                                                        style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); border: none; color: white; border-radius: 20px; padding: 0.4rem 1rem; font-size: 0.85rem; transition: all 0.3s ease;">
                                                    <i class="fas fa-video mr-1"></i>Rejoindre
                                                </button>
                                            <?php else: ?>
                                                <button type="button"
                                                        class="btn btn-sm btn-reunion-terminee"
                                                        disabled
                                                        title="Réunion terminée"
                                                        style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); border: none; color: white; border-radius: 20px; padding: 0.4rem 1rem; font-size: 0.85rem; opacity: 0.7; cursor: not-allowed;">
                                                    <i class="fas fa-video-slash mr-1"></i>Terminée
                                                </button>
                                            <?php endif; ?>

                                            <button type="button"
                                                    class="btn btn-sm btn-view-report"
                                                    data-reunion-id="<?= $idReunion ?>"
                                                    data-reunion-numero="<?= htmlspecialchars($reunion->numeroReunion ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                    data-is-organisateur="<?= $isOrganisateur ? '1' : '0' ?>"
                                                    data-fait-par="<?= $reunion->fait_par ?? 0 ?>"
                                                    data-fait-pour="<?= $reunion->fait_pour ?? 0 ?>"
                                                    style="background: linear-gradient(135deg, <?= $isOrganisateur ? '#6c757d' : '#17a2b8' ?> 0%, <?= $isOrganisateur ? '#5a6268' : '#138496' ?> 100%); border: none; color: white; border-radius: 20px; padding: 0.4rem 1rem; font-size: 0.85rem; transition: all 0.3s ease;"
                                                    title="<?= $isOrganisateur ? 'Voir le rapport complet' : 'Voir les informations de base' ?>">
                                                <i class="fas fa-<?= $isOrganisateur ? 'chart-bar' : 'info-circle' ?> mr-1"></i>Détails<?= $isOrganisateur ? ' ★' : '' ?>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour afficher les participants -->
<div class="modal fade" id="participantsModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #0A1F44 0%, #1a3a6e 100%); border: none;">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-users mr-2"></i>Participants - <span id="participantsModalReunionNumero"></span>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <div id="participantsModalContent">
                    <div class="text-center py-5">
                        <div class="spinner-border" style="color: #0A1F44;" role="status">
                            <span class="sr-only">Chargement...</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 bg-light">
                <button type="button" class="btn btn-secondary" data-dismiss="modal" style="border-radius: 20px;">
                    <i class="fas fa-times mr-1"></i>Fermer
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour afficher et gérer les ordres du jour -->
<div class="modal fade" id="ordresDuJourModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #0A1F44 0%, #1a3a6e 100%); border: none;">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-list mr-2"></i>Gestion des ordres du jour - <span id="ordresDuJourModalReunionNumero"></span>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4" style="min-height: 400px;">
                <div id="ordresDuJourModalContent">
                    <div class="text-center py-5">
                        <div class="spinner-border" style="color: #0A1F44;" role="status">
                            <span class="sr-only">Chargement...</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 bg-light">
                <button type="button" class="btn btn-secondary" data-dismiss="modal" style="border-radius: 20px;">
                    <i class="fas fa-times mr-1"></i>Fermer
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour le rapport complet de la réunion -->
<div class="modal fade" id="reportModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #0A1F44 0%, #1a3a6e 100%); border: none;">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-chart-bar mr-2"></i>Rapport détaillé - <span id="reportModalReunionNumero"></span>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4" style="max-height: 75vh; overflow-y: auto;">
                <div id="reportModalContent">
                    <div class="text-center py-5">
                        <div class="spinner-border" style="color: #0A1F44;" role="status">
                            <span class="sr-only">Chargement...</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 bg-light">
                <button type="button" class="btn btn-secondary" data-dismiss="modal" style="border-radius: 20px;">
                    <i class="fas fa-times mr-1"></i>Fermer
                </button>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
/**
 * 🎥 FONCTION POUR REJOINDRE LA RÉUNION
 */
function rejoindreReunion(idImmeuble, idReunion) {
    console.log('=================================');
    console.log('🎥 REJOINDRE LA RÉUNION');
    console.log('📍 ID Immeuble:', idImmeuble, 'Type:', typeof idImmeuble);
    console.log('📋 ID Réunion:', idReunion, 'Type:', typeof idReunion);
    
    const immeubleId = parseInt(idImmeuble);
    const reunionId = parseInt(idReunion);
    
    console.log('📍 ID Immeuble (converti):', immeubleId);
    console.log('📋 ID Réunion (converti):', reunionId);
    console.log('=================================');
    
    if (!immeubleId || immeubleId === 0 || isNaN(immeubleId)) {
        console.error('❌ ID Immeuble invalide:', idImmeuble);
        alert('❌ Erreur: ID Immeuble manquant ou invalide');
        return;
    }
    
    if (!reunionId || reunionId === 0 || isNaN(reunionId)) {
        console.error('❌ ID Réunion invalide:', idReunion);
        alert('❌ Erreur: ID Réunion manquant ou invalide');
        return;
    }
    
    const reunionUrl = '<?= URLROOT ?>/Reunion/ReunionRym?idImmeuble=' + immeubleId + '&idReunion=' + reunionId;
    console.log('🔀 Redirection vers:', reunionUrl);
    window.location.href = reunionUrl;
}

$(document).ready(function () {
    // Données des réunions
    var reunionsData = <?= json_encode($reunions) ?>;
    var currentUserId = <?= isset($userConnected) && $userConnected ? $userConnected->idUtilisateur : 0 ?>;
    
    console.log('📊 Nombre de réunions chargées:', reunionsData.length);
    console.log('👤 ID Utilisateur connecté:', currentUserId);
    
    // 🔧 Détection automatique des URLs d'API
    var apiBaseUrl = '<?= URLROOT ?>';
    var gestionRymMeetUrl = '<?= defined("URLROOT_GESTION_RYM_MEET") ? URLROOT_GESTION_RYM_MEET : URLROOT ?>';
    
    console.log('🔧 API Base URL:', apiBaseUrl);
    console.log('🔧 Gestion RYM Meet URL:', gestionRymMeetUrl);
    
    // Fonction pour échapper le HTML
    function escapeHtml(text) {
        if (text === null || text === undefined) {
            return '';
        }
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return String(text).replace(/[&<>"']/g, function (m) { return map[m]; });
    }

    // Double scrollbar pour le tableau
    if ($('#dataTableReunions').length > 0) {
        var $tableWrapper = $('.table-scroll-wrapper');
        
        // Créer une scrollbar en haut
        var $topScroll = $('<div class="top-scrollbar"><div></div></div>');
        $tableWrapper.before($topScroll);
        
        // Synchroniser les largeurs
        $topScroll.find('div').width($tableWrapper[0].scrollWidth);
        
        // Synchroniser le scroll
        $topScroll.on('scroll', function() {
            $tableWrapper.scrollLeft($topScroll.scrollLeft());
        });
        
        $tableWrapper.on('scroll', function() {
            $topScroll.scrollLeft($tableWrapper.scrollLeft());
        });
    }
    
    // Fonction pour obtenir les informations de type d'événement (icône, couleur, label)
    function getEventTypeInfo(eventType) {
        var eventTypes = {
            'participant_joined': { icon: 'fas fa-sign-in-alt', color: '#28a745', label: 'Arrivée' },
            'participant_left': { icon: 'fas fa-sign-out-alt', color: '#dc3545', label: 'Départ' },
            'participant_reconnected': { icon: 'fas fa-sync-alt', color: '#17a2b8', label: 'Reconnexion' },
            'participant_approved': { icon: 'fas fa-check-circle', color: '#20c997', label: 'Approuvé' },
            'waiting_room_request': { icon: 'fas fa-door-open', color: '#ffc107', label: 'Salle d\'attente' },
            'waiting_room_joined': { icon: 'fas fa-hourglass-half', color: '#ff9800', label: 'En attente' },
            'moderator_added': { icon: 'fas fa-user-shield', color: '#6f42c1', label: 'Modérateur ajouté' },
            'moderator_removed': { icon: 'fas fa-user-times', color: '#e83e8c', label: 'Modérateur retiré' },
            'agenda_item_activated': { icon: 'fas fa-list-check', color: '#17a2b8', label: 'Ordre activé' },
            'agenda_vote_enabled': { icon: 'fas fa-vote-yea', color: '#28a745', label: 'Vote activé' },
            'agenda_vote_disabled': { icon: 'fas fa-ban', color: '#dc3545', label: 'Vote désactivé' },
            'agenda_vote_cast': { icon: 'fas fa-check-to-slot', color: '#20c997', label: 'Vote enregistré' },
            'resolutions_access_changed': { icon: 'fas fa-gavel', color: '#6f42c1', label: 'Accès résolutions' },
            'recording_started': { icon: 'fas fa-video', color: '#e74c3c', label: 'Enreg. démarré' },
            'recording_stopped': { icon: 'fas fa-stop-circle', color: '#95a5a6', label: 'Enreg. arrêté' },
            'recording_on': { icon: 'fas fa-record-vinyl', color: '#e74c3c', label: 'Enreg. ON' },
            'recording_off': { icon: 'fas fa-pause-circle', color: '#95a5a6', label: 'Enreg. OFF' },
            'chat_message': { icon: 'fas fa-comment', color: '#3498db', label: 'Message' },
            'access_code_requested': { icon: 'fas fa-key', color: '#f39c12', label: 'Code demandé' },
            'access_code_used': { icon: 'fas fa-unlock', color: '#27ae60', label: 'Code utilisé' },
            'access_code_invalid': { icon: 'fas fa-lock', color: '#e74c3c', label: 'Code invalide' }
        };
        
        return eventTypes[eventType] || { icon: 'fas fa-circle', color: '#6c757d', label: eventType };
    }
    
    // Fonction pour formater le payload des logs
    function formatLogPayload(eventType, payloadStr) {
        if (!payloadStr) return '-';
        
        try {
            var payload = JSON.parse(payloadStr);
            
            switch(eventType) {
                case 'participant_joined':
                case 'participant_left':
                case 'participant_reconnected':
                case 'participant_approved':
                case 'waiting_room_request':
                case 'waiting_room_joined':
                    return payload.nom + ' (' + payload.email + ')';
                    
                case 'agenda_item_activated':
                    return 'Ordre du jour #' + payload.idOrdreDuJour;
                    
                case 'agenda_vote_enabled':
                    return 'Vote #' + payload.voteId + ': ' + payload.question;
                    
                case 'agenda_vote_disabled':
                    return 'Ordre du jour #' + payload.idOrdreDuJour;
                    
                case 'agenda_vote_cast':
                    return 'Vote #' + payload.voteId + ' - ' + payload.vote;
                    
                case 'resolutions_access_changed':
                    return payload.enabled ? 'Accès activé' : 'Accès désactivé';
                    
                case 'access_code_requested':
                case 'access_code_used':
                case 'access_code_invalid':
                    return payload.nom ? (payload.nom + ' - Code: ' + payload.code) : 'Code: ' + payload.code;
                    
                case 'chat_message':
                    return 'Message #' + payload.id;
                    
                default:
                    return JSON.stringify(payload).substring(0, 100);
            }
        } catch(e) {
            return payloadStr.substring(0, 100);
        }
    }
    
    // 🎨 Style hover pour les boutons
    $('body').on('mouseenter', '.btn-participants, .btn-ordres, .btn-join-reunion, .btn-view-report', function() {
        $(this).css({
            'transform': 'translateY(-2px)',
            'box-shadow': '0 4px 12px rgba(0,0,0,0.2)'
        });
    }).on('mouseleave', '.btn-participants, .btn-ordres, .btn-join-reunion, .btn-view-report', function() {
        $(this).css({
            'transform': 'translateY(0)',
            'box-shadow': 'none'
        });
    });
    
    // 🎨 Style hover pour les lignes du tableau
    $('#dataTableReunions tbody tr').hover(
        function() {
            $(this).css('background-color', '#f8f9fa');
        },
        function() {
            $(this).css('background-color', '');
        }
    );
    
    // ========== GESTION DES PARTICIPANTS ==========
    $(document).on('click', '.btn-participants', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        var reunionId = $(this).data('reunion-id');
        var reunionNumero = $(this).data('reunion-numero');
        
        var reunion = reunionsData.find(function(r) {
            return r.idReunion == reunionId;
        });
        
        $('#participantsModalReunionNumero').text(reunionNumero);
        
        if (!reunion || !reunion.participants || reunion.participants.length === 0) {
            $('#participantsModalContent').html(
                '<div class="alert alert-info border-0" style="background-color: #d1ecf1;">' +
                '<i class="fas fa-info-circle mr-2"></i>Aucun participant pour cette réunion.' +
                '</div>'
            );
        } else {
            var html = '<div class="table-responsive">';
            html += '<table class="table table-hover mb-0">';
            html += '<thead style="background: linear-gradient(135deg, #e8f4f8 0%, #d4e9f2 100%);">';
            html += '<tr>';
            html += '<th class="border-0" style="color: #0A1F44;"><i class="fas fa-hashtag mr-1"></i>#</th>';
            html += '<th class="border-0" style="color: #0A1F44;"><i class="fas fa-tag mr-1"></i>Type</th>';
            html += '<th class="border-0" style="color: #0A1F44;"><i class="fas fa-barcode mr-1"></i>Numéro</th>';
            html += '<th class="border-0" style="color: #0A1F44;"><i class="fas fa-user mr-1"></i>Nom</th>';
            html += '<th class="border-0" style="color: #0A1F44;"><i class="fas fa-envelope mr-1"></i>Email</th>';
            html += '<th class="border-0" style="color: #0A1F44;"><i class="fas fa-phone mr-1"></i>Téléphone</th>';
            html += '</tr></thead>';
            html += '<tbody>';
            
            reunion.participants.forEach(function(participant, index) {
                var badgeColor = participant.type === 'company' ? '#17a2b8' : '#28a745';
                var typeLabel = participant.type === 'company' ? 'Company' : 'Contact';
                
                html += '<tr>';
                html += '<td class="align-middle">' + (index + 1) + '</td>';
                html += '<td class="align-middle"><span class="badge badge-pill px-3 py-2" style="background-color: ' + badgeColor + '; color: white;">' + typeLabel + '</span></td>';
                html += '<td class="align-middle">' + escapeHtml(participant.numero || '-') + '</td>';
                html += '<td class="align-middle"><strong>' + escapeHtml(participant.nom || '') + '</strong></td>';
                html += '<td class="align-middle"><i class="far fa-envelope mr-1"></i>' + escapeHtml(participant.email || '-') + '</td>';
                html += '<td class="align-middle"><i class="fas fa-phone mr-1"></i>' + escapeHtml(participant.telephone || '-') + '</td>';
                html += '</tr>';
            });
            
            html += '</tbody></table></div>';
            html += '<div class="mt-3 p-3 bg-light rounded">';
            html += '<strong style="color: #0A1F44;"><i class="fas fa-users mr-2"></i>Total: ' + reunion.participants.length + ' participant(s)</strong>';
            html += '</div>';
            $('#participantsModalContent').html(html);
        }
        
        $('#participantsModal').modal('show');
    });
    
    // ========== GESTION DES ORDRES DU JOUR ==========
    var currentReunionId = null;
    var allOrdresDuJour = [];
    var ordresDuJourReunion = [];
    
    function loadAllOrdresDuJour() {
        // Essayer plusieurs URLs possibles
        var possibleUrls = [
            apiBaseUrl + '/public/json/campagne_cabinet_bruno/CampagneCb.php?action=getAllOrdresDuJour',
            gestionRymMeetUrl + '/public/json/campagne_cabinet_bruno/CampagneCb.php?action=getAllOrdresDuJour'
        ];
        
        console.log('🔍 Tentative de chargement des ordres du jour...');
        console.log('URLs à tester:', possibleUrls);
        
        return $.ajax({
            url: possibleUrls[0],
            method: 'GET',
            dataType: 'json',
            success: function(data) {
                allOrdresDuJour = data || [];
                console.log('✅ Ordres du jour chargés:', allOrdresDuJour.length);
            },
            error: function(xhr, status, error) {
                console.error('❌ Erreur avec URL 1:', possibleUrls[0]);
                console.error('Response:', xhr.responseText);
                
                // Essayer la deuxième URL
                if (possibleUrls.length > 1 && possibleUrls[0] !== possibleUrls[1]) {
                    console.log('🔄 Tentative avec URL 2:', possibleUrls[1]);
                    $.ajax({
                        url: possibleUrls[1],
                        method: 'GET',
                        dataType: 'json',
                        success: function(data) {
                            allOrdresDuJour = data || [];
                            console.log('✅ Ordres du jour chargés (URL 2):', allOrdresDuJour.length);
                            renderOrdresDuJour();
                        },
                        error: function(xhr2, status2, error2) {
                            console.error('❌ Erreur avec URL 2 aussi:', possibleUrls[1]);
                            console.error('Response:', xhr2.responseText);
                            allOrdresDuJour = [];
                            
                            // Afficher un message d'erreur dans le modal
                            $('#ordresDuJourModalContent').html(
                                '<div class="alert alert-danger border-0">' +
                                '<i class="fas fa-exclamation-triangle mr-2"></i>' +
                                '<strong>Erreur de chargement des ordres du jour</strong><br>' +
                                '<small>Vérifiez que l\'API est accessible.</small>' +
                                '</div>'
                            );
                        }
                    });
                } else {
                    allOrdresDuJour = [];
                }
            }
        });
    }
    
    function displayOrdresDuJour(reunionId, reunionNumero) {
        currentReunionId = reunionId;
        
        var reunion = reunionsData.find(function(r) {
            return r.idReunion == reunionId;
        });
        
        ordresDuJourReunion = (reunion && reunion.ordresDuJour) ? reunion.ordresDuJour : [];
        
        $('#ordresDuJourModalReunionNumero').text(reunionNumero);
        
        $('#ordresDuJourModalContent').html(
            '<div class="text-center py-5">' +
            '<div class="spinner-border" style="color: #0A1F44;" role="status">' +
            '<span class="sr-only">Chargement...</span>' +
            '</div>' +
            '</div>'
        );
        
        loadAllOrdresDuJour().then(function() {
            renderOrdresDuJour();
        });
    }
    
    function renderOrdresDuJour() {
        if (!currentReunionId) return;
        
        var html = '<div class="row">';
        
        // Ordres du jour de la réunion
        html += '<div class="col-md-6 mb-3 mb-md-0">';
        html += '<div class="card border-0 shadow-sm h-100">';
        html += '<div class="card-header text-white" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); border: none;">';
        html += '<h6 class="mb-0 font-weight-bold"><i class="fas fa-check-circle mr-2"></i>Ordres du jour associés</h6>';
        html += '</div>';
        html += '<div class="card-body">';
        
        if (ordresDuJourReunion.length === 0) {
            html += '<div class="alert alert-info border-0" style="background-color: #d1ecf1;">';
            html += '<i class="fas fa-info-circle mr-2"></i>Aucun ordre du jour associé.';
            html += '</div>';
        } else {
            html += '<div class="list-group list-group-flush" id="ordresDuJourReunionList">';
            ordresDuJourReunion.forEach(function(ordre, index) {
                html += '<div class="list-group-item d-flex justify-content-between align-items-center border-0 mb-2" style="background-color: #f8f9fa; border-radius: 8px;" data-ordre-id="' + escapeHtml(ordre.id || '') + '">';
                html += '<div class="flex-grow-1">';
                html += '<span class="badge badge-pill mr-2" style="background: linear-gradient(135deg, #0A1F44 0%, #1a3a6e 100%); color: white;">' + (index + 1) + '</span>';
                html += '<span>' + escapeHtml(ordre.ordreDuJour || '') + '</span>';
                html += '</div>';
                html += '<button type="button" class="btn btn-sm btn-danger btn-remove-ordre" data-ordre-id="' + escapeHtml(ordre.id || '') + '" title="Supprimer" style="border-radius: 20px;">';
                html += '<i class="fas fa-times"></i>';
                html += '</button>';
                html += '</div>';
            });
            html += '</div>';
            html += '<div class="mt-3 p-3 bg-light rounded">';
            html += '<strong style="color: #0A1F44;"><i class="fas fa-list mr-2"></i>Total: ' + ordresDuJourReunion.length + ' ordre(s) du jour</strong>';
            html += '</div>';
        }
        html += '</div></div></div>';
        
        // Ordres du jour disponibles
        html += '<div class="col-md-6">';
        html += '<div class="card border-0 shadow-sm h-100">';
        html += '<div class="card-header text-white" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); border: none;">';
        html += '<h6 class="mb-0 font-weight-bold"><i class="fas fa-plus-circle mr-2"></i>Ordres du jour disponibles</h6>';
        html += '</div>';
        html += '<div class="card-body">';
        
        var ordresDisponibles = allOrdresDuJour.filter(function(ordre) {
            return !ordresDuJourReunion.some(function(ordreReunion) {
                return ordreReunion.id == ordre.id;
            });
        });
        
        if (ordresDisponibles.length === 0) {
            html += '<div class="alert alert-warning border-0" style="background-color: #fff3cd;">';
            html += '<i class="fas fa-exclamation-triangle mr-2"></i>Tous les ordres du jour sont déjà associés.';
            html += '</div>';
        } else {
            html += '<div class="list-group list-group-flush" id="ordresDuJourDisponiblesList">';
            ordresDisponibles.forEach(function(ordre) {
                html += '<div class="list-group-item d-flex justify-content-between align-items-center border-0 mb-2" style="background-color: #f8f9fa; border-radius: 8px;" data-ordre-id="' + escapeHtml(ordre.id || '') + '">';
                html += '<div class="flex-grow-1">';
                html += '<span>' + escapeHtml(ordre.ordreDuJour || '') + '</span>';
                html += '</div>';
                html += '<button type="button" class="btn btn-sm btn-success btn-add-ordre" data-ordre-id="' + escapeHtml(ordre.id || '') + '" title="Ajouter" style="border-radius: 20px;">';
                html += '<i class="fas fa-plus"></i>';
                html += '</button>';
                html += '</div>';
            });
            html += '</div>';
            html += '<div class="mt-3 p-3 bg-light rounded">';
            html += '<strong style="color: #0A1F44;"><i class="fas fa-list mr-2"></i>Total: ' + ordresDisponibles.length + ' ordre(s) disponible(s)</strong>';
            html += '</div>';
        }
        html += '</div></div></div>';
        
        html += '</div>';
        
        $('#ordresDuJourModalContent').html(html);
    }
    
    function addOrdreDuJour(idOrdreDuJour) {
        if (!currentReunionId || !idOrdreDuJour) return;
        
        $.ajax({
            url: '<?= URLROOT ?>/public/json/campagne_cabinet_bruno/CampagneCb.php?action=addOrdresDuJourByReunion&idReunion=' + currentReunionId + '&idOrdreDuJour=' + idOrdreDuJour,
            method: 'GET',
            dataType: 'json',
            success: function(data) {
                var ordreAjoute = allOrdresDuJour.find(function(ordre) {
                    return ordre.id == idOrdreDuJour;
                });
                
                if (ordreAjoute) {
                    ordresDuJourReunion.push({
                        id: ordreAjoute.id,
                        ordreDuJour: ordreAjoute.ordreDuJour
                    });
                    
                    var reunion = reunionsData.find(function(r) {
                        return r.idReunion == currentReunionId;
                    });
                    if (reunion) {
                        reunion.ordresDuJour = ordresDuJourReunion;
                        
                        var btn = $('.btn-ordres[data-reunion-id="' + currentReunionId + '"]');
                        var count = ordresDuJourReunion.length;
                        btn.html('<i class="fas fa-list mr-1"></i>' + count);
                    }
                    
                    renderOrdresDuJour();
                }
            },
            error: function(xhr, status, error) {
                console.error('Erreur lors de l\'ajout de l\'ordre du jour:', error);
                alert('Une erreur est survenue lors de l\'ajout de l\'ordre du jour.');
            }
        });
    }
    
    function removeOrdreDuJour(idOrdreDuJour) {
        if (!currentReunionId || !idOrdreDuJour) return;
        
        $.ajax({
            url: '<?= URLROOT ?>/public/json/campagne_cabinet_bruno/CampagneCb.php?action=deleteOrdresDuJourByReunion&idReunion=' + currentReunionId + '&idOrdreDuJour=' + idOrdreDuJour,
            method: 'GET',
            dataType: 'json',
            success: function(data) {
                ordresDuJourReunion = ordresDuJourReunion.filter(function(ordre) {
                    return ordre.id != idOrdreDuJour;
                });
                
                var reunion = reunionsData.find(function(r) {
                    return r.idReunion == currentReunionId;
                });
                if (reunion) {
                    reunion.ordresDuJour = ordresDuJourReunion;
                    
                    var btn = $('.btn-ordres[data-reunion-id="' + currentReunionId + '"]');
                    var count = ordresDuJourReunion.length;
                    btn.html('<i class="fas fa-list mr-1"></i>' + count);
                }
                
                renderOrdresDuJour();
            },
            error: function(xhr, status, error) {
                console.error('Erreur lors de la suppression de l\'ordre du jour:', error);
                alert('Une erreur est survenue lors de la suppression de l\'ordre du jour.');
            }
        });
    }
    
    $(document).on('click', '.btn-ordres', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        var reunionId = $(this).data('reunion-id');
        var reunionNumero = $(this).data('reunion-numero');
        
        displayOrdresDuJour(reunionId, reunionNumero);
        $('#ordresDuJourModal').modal('show');
    });
    
    $(document).on('click', '.btn-add-ordre', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        var idOrdreDuJour = $(this).data('ordre-id');
        addOrdreDuJour(idOrdreDuJour);
    });
    
    $(document).on('click', '.btn-remove-ordre', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        var idOrdreDuJour = $(this).data('ordre-id');
        removeOrdreDuJour(idOrdreDuJour);
    });
    
    // ========== GESTION DU RAPPORT DÉTAILLÉ ==========
    $(document).on('click', '.btn-view-report', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        var reunionId = $(this).data('reunion-id');
        var reunionNumero = $(this).data('reunion-numero');
        var isOrganisateur = $(this).data('is-organisateur') === 1;
        var faitPar = $(this).data('fait-par');
        var faitPour = $(this).data('fait-pour');
        
        console.log('🔍 Vérification des droits:');
        console.log('   - ID Réunion:', reunionId);
        console.log('   - Fait par:', faitPar);
        console.log('   - Fait pour:', faitPour);
        console.log('   - ID User connecté:', currentUserId);
        console.log('   - Est organisateur:', isOrganisateur);
        
        $('#reportModalReunionNumero').text(reunionNumero);
        $('#reportModalContent').html(
            '<div class="text-center py-5">' +
            '<div class="spinner-border" style="color: #0A1F44;" role="status">' +
            '<span class="sr-only">Chargement...</span>' +
            '</div>' +
            '</div>'
        );
        
        $('#reportModal').modal('show');
        
        // Si l'utilisateur n'est pas organisateur, afficher directement les infos de base
        if (!isOrganisateur) {
            console.log('⚠️ Utilisateur non organisateur - affichage des informations de base');
            displayBasicReunionInfo(reunionId);
            return;
        }
        
        // Sinon, essayer de charger le rapport complet
        console.log('✅ Utilisateur organisateur - chargement du rapport complet');
        
        // URLs possibles pour l'API de rapport - 🔥 AJOUT DU PARAMETRE userId
        var reportUrls = [
            'http://localhost/gestion_rym_meet/public/json/reunion/reunion.php?action=getReunionFullReport&idReunion=' + reunionId + '&userId=' + currentUserId,
            gestionRymMeetUrl + '/public/json/reunion/reunion.php?action=getReunionFullReport&idReunion=' + reunionId + '&userId=' + currentUserId,
            apiBaseUrl + '/public/json/reunion/reunion.php?action=getReunionFullReport&idReunion=' + reunionId + '&userId=' + currentUserId
        ];
        
        console.log('🔍 Tentative de chargement du rapport...');
        console.log('URLs à tester:', reportUrls);
        
        // Appel AJAX pour récupérer le rapport complet
        $.ajax({
            url: reportUrls[0],
            method: 'GET',
            dataType: 'json',
            // 🔥 CREDENTIALS POUR INCLURE LES COOKIES DE SESSION
            xhrFields: {
                withCredentials: true
            },
            success: function(response) {
                console.log('✅ Rapport reçu:', response);
                if (response.success && response.report) {
                    displayReunionReport(response.report);
                } else if (response.message === "Accès refusé" || response.message === "idReunion requis") {
                    console.warn('⚠️ API retourne refus d\'accès - affichage des informations de base');
                    displayBasicReunionInfo(reunionId);
                } else {
                    $('#reportModalContent').html(
                        '<div class="alert alert-danger border-0">' +
                        '<i class="fas fa-exclamation-triangle mr-2"></i>Impossible de charger le rapport.' +
                        '<br><small>Réponse: ' + JSON.stringify(response) + '</small>' +
                        '</div>'
                    );
                }
            },
            error: function(xhr, status, error) {
                console.error('❌ Erreur avec URL 1:', reportUrls[0]);
                console.error('Response:', xhr.responseText);
                console.error('Status:', xhr.status);
                
                // Essayer la deuxième URL
                if (reportUrls.length > 1 && reportUrls[0] !== reportUrls[1]) {
                    console.log('🔄 Tentative avec URL 2:', reportUrls[1]);
                    $.ajax({
                        url: reportUrls[1],
                        method: 'GET',
                        dataType: 'json',
                        xhrFields: {
                            withCredentials: true
                        },
                        success: function(response) {
                            console.log('✅ Rapport reçu (URL 2):', response);
                            if (response.success && response.report) {
                                displayReunionReport(response.report);
                            } else if (response.message === "Accès refusé" || response.message === "idReunion requis") {
                                console.warn('⚠️ API retourne refus d\'accès - affichage des informations de base');
                                displayBasicReunionInfo(reunionId);
                            } else {
                                $('#reportModalContent').html(
                                    '<div class="alert alert-danger border-0">' +
                                    '<i class="fas fa-exclamation-triangle mr-2"></i>Impossible de charger le rapport.' +
                                    '<br><small>Réponse: ' + JSON.stringify(response) + '</small>' +
                                    '</div>'
                                );
                            }
                        },
                        error: function(xhr2, status2, error2) {
                            console.error('❌ Erreur avec URL 2 aussi:', reportUrls[1]);
                            console.error('Response:', xhr2.responseText);
                            console.error('Status:', xhr2.status);
                            
                            // Afficher les infos de base en cas d'erreur
                            console.warn('⚠️ Erreur API - affichage des informations de base');
                            displayBasicReunionInfo(reunionId);
                        }
                    });
                } else {
                    console.warn('⚠️ Erreur API - affichage des informations de base');
                    displayBasicReunionInfo(reunionId);
                }
            }
        });
    });
    
    function displayBasicReunionInfo(reunionId) {
        // Trouver la réunion dans les données locales
        var reunion = reunionsData.find(function(r) {
            return r.idReunion == reunionId;
        });
        
        if (!reunion) {
            $('#reportModalContent').html(
                '<div class="alert alert-warning border-0">' +
                '<i class="fas fa-exclamation-triangle mr-2"></i>Réunion non trouvée.' +
                '</div>'
            );
            return;
        }
        
        var html = '';
        
        // Informations générales
        html += '<div class="card border-0 shadow-sm mb-4">';
        html += '<div class="card-header text-white" style="background: linear-gradient(135deg, #0A1F44 0%, #1a3a6e 100%); border: none;">';
        html += '<h5 class="mb-0 font-weight-bold"><i class="fas fa-info-circle mr-2"></i>Informations générales</h5>';
        html += '</div>';
        html += '<div class="card-body">';
        html += '<div class="row">';
        html += '<div class="col-md-6 mb-3">';
        html += '<p class="mb-2"><strong style="color: #0A1F44;"><i class="fas fa-hashtag mr-2"></i>Numéro:</strong> ' + escapeHtml(reunion.numeroReunion || '') + '</p>';
        html += '<p class="mb-2"><strong style="color: #0A1F44;"><i class="fas fa-heading mr-2"></i>Intitulé:</strong> ' + escapeHtml(reunion.intituleReunion || '') + '</p>';
        html += '<p class="mb-2"><strong style="color: #0A1F44;"><i class="fas fa-align-left mr-2"></i>Objet:</strong> ' + escapeHtml(reunion.objetReunion || '-') + '</p>';
        html += '</div>';
        html += '<div class="col-md-6 mb-3">';
        html += '<p class="mb-2"><strong style="color: #0A1F44;"><i class="fas fa-calendar-alt mr-2"></i>Date début:</strong> ' + (reunion.dateDReunion ? new Date(reunion.dateDReunion).toLocaleString('fr-FR') : '-') + '</p>';
        html += '<p class="mb-2"><strong style="color: #0A1F44;"><i class="fas fa-calendar-check mr-2"></i>Date fin:</strong> ' + (reunion.dateFinReunion ? new Date(reunion.dateFinReunion).toLocaleString('fr-FR') : '-') + '</p>';
        html += '<p class="mb-2"><strong style="color: #0A1F44;"><i class="fas fa-map-marker-alt mr-2"></i>Mode:</strong> ' + escapeHtml(reunion.modeReunion || '-') + '</p>';
        html += '</div>';
        html += '</div>';
        
        if (reunion.detail) {
            html += '<div class="alert alert-light border-0 mt-3" style="background-color: #f8f9fa;">';
            html += '<strong style="color: #0A1F44;"><i class="fas fa-file-alt mr-2"></i>Détails:</strong><br>';
            html += '<div class="mt-2">' + escapeHtml(reunion.detail).replace(/\n/g, '<br>') + '</div>';
            html += '</div>';
        }
        html += '</div></div>';
        
        // Participants disponibles localement
        if (reunion.participants && reunion.participants.length > 0) {
            html += '<div class="card border-0 shadow-sm mb-4">';
            html += '<div class="card-header text-white" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); border: none;">';
            html += '<h5 class="mb-0 font-weight-bold"><i class="fas fa-users mr-2"></i>Participants (' + reunion.participants.length + ')</h5>';
            html += '</div>';
            html += '<div class="card-body p-0">';
            html += '<div class="table-responsive">';
            html += '<table class="table table-hover mb-0">';
            html += '<thead style="background: linear-gradient(135deg, #e8f4f8 0%, #d4e9f2 100%);">';
            html += '<tr>';
            html += '<th class="border-0" style="color: #0A1F44;"><i class="fas fa-hashtag mr-1"></i>#</th>';
            html += '<th class="border-0" style="color: #0A1F44;"><i class="fas fa-tag mr-1"></i>Type</th>';
            html += '<th class="border-0" style="color: #0A1F44;"><i class="fas fa-barcode mr-1"></i>Numéro</th>';
            html += '<th class="border-0" style="color: #0A1F44;"><i class="fas fa-user mr-1"></i>Nom</th>';
            html += '<th class="border-0" style="color: #0A1F44;"><i class="fas fa-envelope mr-1"></i>Email</th>';
            html += '<th class="border-0" style="color: #0A1F44;"><i class="fas fa-phone mr-1"></i>Téléphone</th>';
            html += '</tr></thead><tbody>';
            
            reunion.participants.forEach(function(participant, index) {
                var badgeColor = participant.type === 'company' ? '#17a2b8' : '#28a745';
                var typeLabel = participant.type === 'company' ? 'Company' : 'Contact';
                
                html += '<tr>';
                html += '<td class="align-middle">' + (index + 1) + '</td>';
                html += '<td class="align-middle"><span class="badge badge-pill px-3 py-2" style="background-color: ' + badgeColor + '; color: white;">' + typeLabel + '</span></td>';
                html += '<td class="align-middle">' + escapeHtml(participant.numero || '-') + '</td>';
                html += '<td class="align-middle"><strong>' + escapeHtml(participant.nom || '') + '</strong></td>';
                html += '<td class="align-middle"><i class="far fa-envelope mr-1"></i>' + escapeHtml(participant.email || '-') + '</td>';
                html += '<td class="align-middle"><i class="fas fa-phone mr-1"></i>' + escapeHtml(participant.telephone || '-') + '</td>';
                html += '</tr>';
            });
            
            html += '</tbody></table></div></div></div>';
        }
        
        // Ordres du jour disponibles localement
        if (reunion.ordresDuJour && reunion.ordresDuJour.length > 0) {
            html += '<div class="card border-0 shadow-sm mb-4">';
            html += '<div class="card-header text-white" style="background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%); border: none;">';
            html += '<h5 class="mb-0 font-weight-bold"><i class="fas fa-list mr-2"></i>Ordres du jour (' + reunion.ordresDuJour.length + ')</h5>';
            html += '</div>';
            html += '<div class="card-body">';
            html += '<div class="list-group">';
            
            reunion.ordresDuJour.forEach(function(ordre, index) {
                html += '<div class="list-group-item d-flex align-items-center border-0 mb-2" style="background-color: #f8f9fa; border-radius: 8px;">';
                html += '<span class="badge badge-pill mr-3" style="background: linear-gradient(135deg, #0A1F44 0%, #1a3a6e 100%); color: white; font-size: 1rem; padding: 0.5rem 0.8rem;">' + (index + 1) + '</span>';
                html += '<span style="font-size: 0.95rem;">' + escapeHtml(ordre.ordreDuJour || '') + '</span>';
                html += '</div>';
            });
            
            html += '</div></div></div>';
        }
        
        // Message d'information
        html += '<div class="alert alert-info border-0">';
        html += '<i class="fas fa-info-circle mr-2"></i>';
        html += '<strong>Information :</strong> Vous consultez les informations de base de cette réunion. ';
        html += 'Pour voir le rapport complet (votes, messages du chat, statistiques détaillées, enregistrements), ';
        html += 'vous devez être l\'organisateur de la réunion.';
        html += '</div>';
        
        $('#reportModalContent').html(html);
    }
    
    function displayReunionReport(report) {
        var reunion = report.reunion;
        var participants = report.participants || [];
        var resolutionsVotes = report.resolutionsVotes || [];
        var agendaVotes = report.agendaVotes || [];
        var chat = report.chat || [];
        var stats = report.stats || {};
        
        var html = '';
        
        // Informations générales
        html += '<div class="card border-0 shadow-sm mb-4">';
        html += '<div class="card-header text-white" style="background: linear-gradient(135deg, #0A1F44 0%, #1a3a6e 100%); border: none;">';
        html += '<h5 class="mb-0 font-weight-bold"><i class="fas fa-info-circle mr-2"></i>Informations générales</h5>';
        html += '</div>';
        html += '<div class="card-body">';
        html += '<div class="row">';
        html += '<div class="col-md-6 mb-3">';
        html += '<p class="mb-2"><strong style="color: #0A1F44;"><i class="fas fa-hashtag mr-2"></i>Numéro:</strong> ' + escapeHtml(reunion.numeroReunion) + '</p>';
        html += '<p class="mb-2"><strong style="color: #0A1F44;"><i class="fas fa-heading mr-2"></i>Intitulé:</strong> ' + escapeHtml(reunion.intituleReunion) + '</p>';
        html += '<p class="mb-2"><strong style="color: #0A1F44;"><i class="fas fa-align-left mr-2"></i>Objet:</strong> ' + escapeHtml(reunion.objetReunion || '-') + '</p>';
        html += '</div>';
        html += '<div class="col-md-6 mb-3">';
        html += '<p class="mb-2"><strong style="color: #0A1F44;"><i class="fas fa-calendar-alt mr-2"></i>Date début:</strong> ' + (reunion.dateDReunion ? new Date(reunion.dateDReunion).toLocaleString('fr-FR') : '-') + '</p>';
        html += '<p class="mb-2"><strong style="color: #0A1F44;"><i class="fas fa-calendar-check mr-2"></i>Date fin:</strong> ' + (reunion.dateFinReunion ? new Date(reunion.dateFinReunion).toLocaleString('fr-FR') : '-') + '</p>';
        html += '<p class="mb-2"><strong style="color: #0A1F44;"><i class="fas fa-map-marker-alt mr-2"></i>Mode:</strong> ' + escapeHtml(reunion.modeReunion || '-') + '</p>';
        html += '</div>';
        html += '</div>';
        
        if (reunion.detail) {
            html += '<div class="alert alert-light border-0 mt-3" style="background-color: #f8f9fa;">';
            html += '<strong style="color: #0A1F44;"><i class="fas fa-file-alt mr-2"></i>Détails:</strong><br>';
            html += '<div class="mt-2">' + escapeHtml(reunion.detail).replace(/\n/g, '<br>') + '</div>';
            html += '</div>';
        }
        html += '</div></div>';
        
        // Statistiques
        html += '<div class="card border-0 shadow-sm mb-4">';
        html += '<div class="card-header text-white" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); border: none;">';
        html += '<h5 class="mb-0 font-weight-bold"><i class="fas fa-chart-pie mr-2"></i>Statistiques</h5>';
        html += '</div>';
        html += '<div class="card-body">';
        html += '<div class="row text-center">';
        html += '<div class="col-md-3 mb-3">';
        html += '<div class="p-3 rounded" style="background: linear-gradient(135deg, #e8f4f8 0%, #d4e9f2 100%);">';
        html += '<h3 class="mb-1" style="color: #0A1F44;">' + (stats.totalParticipants || 0) + '</h3>';
        html += '<p class="mb-0 text-muted"><i class="fas fa-users mr-1"></i>Participants</p>';
        html += '</div></div>';
        html += '<div class="col-md-3 mb-3">';
        html += '<div class="p-3 rounded" style="background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);">';
        html += '<h3 class="mb-1" style="color: #0A1F44;">' + (stats.connectedParticipants || 0) + '</h3>';
        html += '<p class="mb-0 text-muted"><i class="fas fa-plug mr-1"></i>Connectés</p>';
        html += '</div></div>';
        html += '<div class="col-md-3 mb-3">';
        html += '<div class="p-3 rounded" style="background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%);">';
        html += '<h3 class="mb-1" style="color: #0A1F44;">' + (stats.totalMessages || 0) + '</h3>';
        html += '<p class="mb-0 text-muted"><i class="fas fa-comments mr-1"></i>Messages</p>';
        html += '</div></div>';
        html += '<div class="col-md-3 mb-3">';
        html += '<div class="p-3 rounded" style="background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);">';
        html += '<h3 class="mb-1" style="color: #0A1F44;">' + (stats.totalRecordings || 0) + '</h3>';
        html += '<p class="mb-0 text-muted"><i class="fas fa-video mr-1"></i>Enregistrements</p>';
        html += '</div></div>';
        html += '</div></div></div>';
        
        // Participants
        if (participants.length > 0) {
            html += '<div class="card border-0 shadow-sm mb-4">';
            html += '<div class="card-header text-white" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); border: none;">';
            html += '<h5 class="mb-0 font-weight-bold"><i class="fas fa-users mr-2"></i>Participants (' + participants.length + ')</h5>';
            html += '</div>';
            html += '<div class="card-body p-0">';
            html += '<div class="table-responsive">';
            html += '<table class="table table-hover mb-0">';
            html += '<thead style="background: linear-gradient(135deg, #e8f4f8 0%, #d4e9f2 100%);">';
            html += '<tr>';
            html += '<th class="border-0" style="color: #0A1F44;"><i class="fas fa-user mr-1"></i>Nom</th>';
            html += '<th class="border-0" style="color: #0A1F44;"><i class="fas fa-envelope mr-1"></i>Email</th>';
            html += '<th class="border-0 text-center" style="color: #0A1F44;"><i class="fas fa-sign-in-alt mr-1"></i>Date d\'arrivée</th>';
            html += '<th class="border-0 text-center" style="color: #0A1F44;"><i class="fas fa-sign-out-alt mr-1"></i>Date de départ</th>';
            html += '<th class="border-0 text-center" style="color: #0A1F44;"><i class="fas fa-check-circle mr-1"></i>Statut</th>';
            html += '</tr></thead><tbody>';
            
            participants.forEach(function(p) {
                var isActive = p.is_active == 1 && p.is_connected == 1;
                var statusBadge = isActive 
                    ? '<span class="badge badge-success"><i class="fas fa-circle mr-1"></i>En ligne</span>'
                    : '<span class="badge badge-secondary"><i class="fas fa-circle mr-1"></i>Hors ligne</span>';
                
                html += '<tr>';
                html += '<td class="align-middle"><strong>' + escapeHtml(p.nom) + '</strong></td>';
                html += '<td class="align-middle">' + escapeHtml(p.email) + '</td>';
                html += '<td class="align-middle text-center">' + (p.joined_at ? new Date(p.joined_at).toLocaleString('fr-FR') : '-') + '</td>';
                html += '<td class="align-middle text-center">' + (p.left_at ? new Date(p.left_at).toLocaleString('fr-FR') : '-') + '</td>';
                html += '<td class="align-middle text-center">' + statusBadge + '</td>';
                html += '</tr>';
            });
            
            html += '</tbody></table></div></div></div>';
        }
        
        // Votes sur les résolutions
        if (resolutionsVotes.length > 0) {
            html += '<div class="card border-0 shadow-sm mb-4">';
            html += '<div class="card-header text-white" style="background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%); border: none;">';
            html += '<h5 class="mb-0 font-weight-bold"><i class="fas fa-vote-yea mr-2"></i>Votes sur les résolutions</h5>';
            html += '</div>';
            html += '<div class="card-body p-0">';
            html += '<div class="table-responsive">';
            html += '<table class="table table-hover mb-0">';
            html += '<thead style="background: linear-gradient(135deg, #e8f4f8 0%, #d4e9f2 100%);">';
            html += '<tr>';
            html += '<th class="border-0" style="color: #0A1F44;"><i class="fas fa-hashtag mr-1"></i>Résolution</th>';
            html += '<th class="border-0" style="color: #0A1F44;"><i class="fas fa-user mr-1"></i>Participant</th>';
            html += '<th class="border-0 text-center" style="color: #0A1F44;"><i class="fas fa-check-square mr-1"></i>Vote</th>';
            html += '<th class="border-0 text-center" style="color: #0A1F44;"><i class="fas fa-calendar mr-1"></i>Date</th>';
            html += '</tr></thead><tbody>';
            
            resolutionsVotes.forEach(function(v) {
                var voteBadge = '';
                if (v.vote === 'pour') {
                    voteBadge = '<span class="badge badge-success"><i class="fas fa-thumbs-up mr-1"></i>Pour</span>';
                } else if (v.vote === 'contre') {
                    voteBadge = '<span class="badge badge-danger"><i class="fas fa-thumbs-down mr-1"></i>Contre</span>';
                } else {
                    voteBadge = '<span class="badge badge-warning"><i class="fas fa-minus mr-1"></i>Abstention</span>';
                }
                
                html += '<tr>';
                html += '<td class="align-middle"><strong>' + escapeHtml(v.numero) + ':</strong> ' + escapeHtml(v.titre) + '</td>';
                html += '<td class="align-middle">' + escapeHtml(v.participant_nom) + '</td>';
                html += '<td class="align-middle text-center">' + voteBadge + '</td>';
                html += '<td class="align-middle text-center">' + new Date(v.voted_at).toLocaleString('fr-FR') + '</td>';
                html += '</tr>';
            });
            
            html += '</tbody></table></div></div></div>';
        }
        
        // Votes sur l'agenda
        if (agendaVotes.length > 0) {
            html += '<div class="card border-0 shadow-sm mb-4">';
            html += '<div class="card-header text-white" style="background: linear-gradient(135deg, #6f42c1 0%, #5a32a3 100%); border: none;">';
            html += '<h5 class="mb-0 font-weight-bold"><i class="fas fa-tasks mr-2"></i>Votes sur l\'ordre du jour</h5>';
            html += '</div>';
            html += '<div class="card-body p-0">';
            html += '<div class="table-responsive">';
            html += '<table class="table table-hover mb-0">';
            html += '<thead style="background: linear-gradient(135deg, #e8f4f8 0%, #d4e9f2 100%);">';
            html += '<tr>';
            html += '<th class="border-0" style="color: #0A1F44;"><i class="fas fa-list mr-1"></i>Ordre du jour</th>';
            html += '<th class="border-0 text-center" style="color: #0A1F44;"><i class="fas fa-thumbs-up mr-1"></i>Pour</th>';
            html += '<th class="border-0 text-center" style="color: #0A1F44;"><i class="fas fa-thumbs-down mr-1"></i>Contre</th>';
            html += '<th class="border-0 text-center" style="color: #0A1F44;"><i class="fas fa-minus mr-1"></i>Abstention</th>';
            html += '<th class="border-0 text-center" style="color: #0A1F44;"><i class="fas fa-check-circle mr-1"></i>Statut</th>';
            html += '</tr></thead><tbody>';
            
            agendaVotes.forEach(function(v) {
                var statusBadge = v.vote_status === 'active' 
                    ? '<span class="badge badge-success">Actif</span>'
                    : '<span class="badge badge-secondary">Fermé</span>';
                
                html += '<tr>';
                html += '<td class="align-middle">' + escapeHtml(v.ordreDuJour) + '</td>';
                html += '<td class="align-middle text-center"><span class="badge badge-success">' + (v.total_pour || 0) + '</span></td>';
                html += '<td class="align-middle text-center"><span class="badge badge-danger">' + (v.total_contre || 0) + '</span></td>';
                html += '<td class="align-middle text-center"><span class="badge badge-warning">' + (v.total_abstention || 0) + '</span></td>';
                html += '<td class="align-middle text-center">' + statusBadge + '</td>';
                html += '</tr>';
            });
            
            html += '</tbody></table></div></div></div>';
        }
        
        // ================== ENREGISTREMENTS VIDÉO (STYLE YOUTUBE) ==================
        var recordings = report.recordings || [];
        if (recordings.length > 0) {

            html += '<div class="card border-0 shadow-sm mb-4">';
            html += '<div class="card-header text-white" style="background:linear-gradient(135deg,#e74c3c,#c0392b)">';
            html += '<h5 class="mb-0 font-weight-bold"><i class="fas fa-video mr-2"></i>Enregistrements (' + recordings.length + ')</h5>';
            html += '</div>';

            html += '<div class="card-body">';
            html += '<div class="row">';

            recordings.forEach(function (recording, index) {

                var videoUrl = recording.url || recording.file_path;

                html += '<div class="col-xl-3 col-lg-4 col-md-6 col-sm-12 mb-4">';
                html += '  <div class="video-card">';

                // VIDEO
                html += '    <div class="video-wrapper">';
                html += '      <video preload="metadata" controls>';
                html += '        <source src="' + escapeHtml(videoUrl) + '" type="video/webm">';
                html += '      </video>';
                html += '    </div>';

                // INFOS
                html += '    <div class="video-info">';
                html += '      <div class="video-title">Enregistrement #' + (index + 1) + '</div>';

                html += '      <div class="video-meta">';
                if (recording.duration) {
                    html += '⏱ ' + recording.duration;
                }
                if (recording.recordedBy) {
                    html += ' • 👤 ' + escapeHtml(recording.recordedBy);
                }
                html += '      </div>';

                // ACTIONS
                html += '      <div class="video-actions">';
                html += '        <a href="' + escapeHtml(videoUrl) + '" download class="btn btn-sm btn-outline-danger">';
                html += '          <i class="fas fa-download"></i>';
                html += '        </a>';
                html += '      </div>';

                html += '    </div>';
                html += '  </div>';
                html += '</div>';
            });

            html += '</div></div></div>';
        }

        
        // Logs de la réunion
        var logs = report.logs || [];
        if (logs.length > 0) {
            html += '<div class="card border-0 shadow-sm mb-4">';
            html += '<div class="card-header text-white" style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); border: none;">';
            html += '<h5 class="mb-0 font-weight-bold"><i class="fas fa-history mr-2"></i>Historique des événements (' + logs.length + ')</h5>';
            html += '</div>';
            html += '<div class="card-body p-0">';
            html += '<div class="table-responsive" style="max-height: 500px; overflow-y: auto;">';
            html += '<table class="table table-hover table-sm mb-0">';
            html += '<thead style="background: linear-gradient(135deg, #e8f4f8 0%, #d4e9f2 100%); position: sticky; top: 0; z-index: 10;">';
            html += '<tr>';
            html += '<th class="border-0" style="color: #0A1F44; width: 10%;"><i class="fas fa-hashtag mr-1"></i>ID</th>';
            html += '<th class="border-0" style="color: #0A1F44; width: 20%;"><i class="fas fa-tag mr-1"></i>Type</th>';
            html += '<th class="border-0" style="color: #0A1F44; width: 40%;"><i class="fas fa-info-circle mr-1"></i>Détails</th>';
            html += '<th class="border-0" style="color: #0A1F44; width: 30%;"><i class="far fa-clock mr-1"></i>Date</th>';
            html += '</tr></thead><tbody>';
            
            // Afficher les logs en ordre chronologique inverse (plus récent en premier)
            var sortedLogs = logs.slice().reverse();
            sortedLogs.forEach(function(log) {
                html += '<tr>';
                html += '<td class="align-middle"><small>#' + log.id + '</small></td>';
                
                // Type d'événement avec icône et couleur
                var eventTypeInfo = getEventTypeInfo(log.eventType);
                html += '<td class="align-middle">';
                html += '<span class="badge badge-pill px-2 py-1" style="background-color: ' + eventTypeInfo.color + '; color: white; font-size: 0.75rem;">';
                html += '<i class="' + eventTypeInfo.icon + ' mr-1"></i>' + eventTypeInfo.label;
                html += '</span>';
                html += '</td>';
                
                // Détails de l'événement
                html += '<td class="align-middle"><small>' + formatLogPayload(log.eventType, log.payload) + '</small></td>';
                
                // Date
                html += '<td class="align-middle"><small>' + new Date(log.createdAt).toLocaleString('fr-FR') + '</small></td>';
                html += '</tr>';
            });
            
            html += '</tbody></table></div></div></div>';
        }
        

        // ================== DOCUMENTS ==================
        var documents = (report.reunion && report.reunion.documents) ? report.reunion.documents : [];
        if (documents.length > 0) {
            html += '<div class="card border-0 shadow-sm mb-4">';
            html += '<div class="card-header text-white" style="background: linear-gradient(135deg, #34495e 0%, #2c3e50 100%); border: none;">';
            html += '<h5 class="mb-0 font-weight-bold"><i class="fas fa-file-pdf mr-2"></i>Documents (' + documents.length + ')</h5>';
            html += '</div>';
            html += '<div class="card-body">';

            documents.forEach(function(doc, index) {
                var docUrl = apiBaseUrl + '/' + doc.urlDocument;

                html += '<div class="d-flex justify-content-between align-items-center mb-3 p-3 rounded" style="background:#f8f9fa;border-left:4px solid #34495e;">';

                // Infos document
                html += '<div>';
                html += '<h6 class="mb-1"><i class="fas fa-file-alt mr-2"></i>Document #' + (index + 1) + '</h6>';
                html += '<small class="text-muted">';
                html += escapeHtml(decodeURIComponent(doc.nomDocument || 'Document'));
                if (doc.typeFichier) {
                    html += ' <span class="badge badge-info ml-2">' + escapeHtml(doc.typeFichier) + '</span>';
                }
                html += '</small>';
                html += '</div>';

                // Actions
                html += '<div class="btn-group">';
                html += '<a href="' + escapeHtml(docUrl) + '" target="_blank" class="btn btn-sm btn-primary">';
                html += '<i class="fas fa-eye mr-1"></i>Ouvrir';
                html += '</a>';
                html += '<a href="' + escapeHtml(docUrl) + '" download class="btn btn-sm btn-secondary">';
                html += '<i class="fas fa-download mr-1"></i>Télécharger';
                html += '</a>';
                html += '</div>';

                html += '</div>';
            });

            html += '</div></div>';
        }

        // Messages du chat
        if (chat.length > 0) {
            html += '<div class="card border-0 shadow-sm mb-4">';
            html += '<div class="card-header text-white" style="background: linear-gradient(135deg, #e83e8c 0%, #d63384 100%); border: none;">';
            html += '<h5 class="mb-0 font-weight-bold"><i class="fas fa-comments mr-2"></i>Messages du chat (' + chat.length + ')</h5>';
            html += '</div>';
            html += '<div class="card-body" style="max-height: 400px; overflow-y: auto;">';
            
            chat.forEach(function(m) {
                html += '<div class="mb-3 p-3 rounded" style="background-color: #f8f9fa;">';
                html += '<div class="d-flex justify-content-between align-items-start mb-2">';
                html += '<strong style="color: #0A1F44;"><i class="fas fa-user mr-1"></i>' + escapeHtml(m.senderName) + '</strong>';
                html += '<small class="text-muted"><i class="far fa-clock mr-1"></i>' + new Date(m.sentAt).toLocaleString('fr-FR') + '</small>';
                html += '</div>';
                html += '<p class="mb-0">' + escapeHtml(m.message) + '</p>';
                html += '</div>';
            });
            
            html += '</div></div>';
        }
        
        $('#reportModalContent').html(html);
    }
});
</script>

<style>
/* Animations et transitions */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.modal.show .modal-dialog {
    animation: fadeIn 0.3s ease-out;
}

/* Table responsive améliorée */
.table-responsive {
    border-radius: 8px;
    overflow: hidden;
}

.table thead th {
    font-size: 0.9rem;
    padding: 1rem 0.75rem;
    white-space: nowrap;
}

.table tbody td {
    padding: 0.9rem 0.75rem;
    vertical-align: middle;
}

.table-hover tbody tr:hover {
    background-color: #f8f9fa;
    transition: background-color 0.2s ease;
}

/* Badges personnalisés */
.badge {
    font-weight: 500;
    letter-spacing: 0.3px;
}

/* Boutons avec gradient */
.btn-participants:hover,
.btn-ordres:hover,
.btn-join-reunion:hover,
.btn-view-report:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
}

/* Cards avec ombres douces */
.card {
    transition: all 0.3s ease;
}

.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.1);
}

/* Modal content */
.modal-content {
    border-radius: 15px;
    overflow: hidden;
}

.modal-header {
    border-bottom: none;
    padding: 1.5rem;
}

.modal-body {
    padding: 1.5rem;
}

.modal-footer {
    border-top: none;
    padding: 1rem 1.5rem;
}

/* Scrollbar personnalisée */
.modal-body::-webkit-scrollbar {
    width: 8px;
}

.modal-body::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

.modal-body::-webkit-scrollbar-thumb {
    background: #0A1F44;
    border-radius: 10px;
}

.modal-body::-webkit-scrollbar-thumb:hover {
    background: #1a3a6e;
}

/* Alertes personnalisées */
.alert {
    border-radius: 8px;
    border: none;
}

/* Liste des ordres du jour */
.list-group-item {
    transition: all 0.2s ease;
}

.list-group-item:hover {
    transform: translateX(5px);
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

/* Responsive */
@media (max-width: 768px) {
    .card-header h2 {
        font-size: 1.3rem;
    }
    
    .table thead th {
        font-size: 0.8rem;
        padding: 0.75rem 0.5rem;
    }
    
    .table tbody td {
        font-size: 0.85rem;
        padding: 0.75rem 0.5rem;
    }
    
    .btn-sm {
        font-size: 0.75rem;
        padding: 0.3rem 0.8rem;
    }
}

/* Animation de chargement */
.spinner-border {
    width: 3rem;
    height: 3rem;
    border-width: 0.3rem;
}

/* ================= VIDEO GRID STYLE ================= */

.video-card {
    background: #fff;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(0,0,0,.08);
    transition: transform .2s ease, box-shadow .2s ease;
}

.video-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 20px rgba(0,0,0,.15);
}

/* Ratio 16:9 */
.video-wrapper {
    position: relative;
    padding-top: 56.25%;
    background: #000;
}

.video-wrapper video {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* Infos */
.video-info {
    padding: 10px 12px;
}

.video-title {
    font-size: 0.9rem;
    font-weight: 600;
    color: #0A1F44;
    margin-bottom: 4px;
}

.video-meta {
    font-size: 0.75rem;
    color: #6c757d;
    margin-bottom: 6px;
}

.video-actions {
    display: flex;
    justify-content: flex-end;
}
/* Double scrollbar (haut et bas) pour le tableau des réunions */
.table-scroll-wrapper {
    overflow-x: auto;
    position: relative;
}

/* Scrollbar en haut */
.table-scroll-wrapper::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 12px;
    overflow-x: auto;
    overflow-y: hidden;
}

/* Alternative plus compatible : wrapper double */
.table-responsive {
    max-width: 100%;
    overflow-x: auto;
    margin-bottom: 1rem;
}

/* Scrollbar visible en permanence */
.table-responsive::-webkit-scrollbar {
    height: 10px;
}

.table-responsive::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

.table-responsive::-webkit-scrollbar-thumb {
    background: #0A1F44;
    border-radius: 10px;
}

.table-responsive::-webkit-scrollbar-thumb:hover {
    background: #1a3a6e;
}
</style>