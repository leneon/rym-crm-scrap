
    // Fonction pour fermer le modal et recharger la page
    function closeModalAndReload() {
        $('#successModal').modal('hide'); // Ferme le modal
        setTimeout(() => {
            location.reload(); // Recharge la page après 300ms
        }, 300);
    }

    // Fonction pour écouter les boutons
    function initModalListeners() {
        // Bouton OK
        document.querySelector('#successModal .btn-success')
            .addEventListener('click', closeModalAndReload);

        // Croix (X)
        document.querySelector('#successModal .close')
            .addEventListener('click', closeModalAndReload);
    }

    // Initialisation après chargement DOM
    document.addEventListener("DOMContentLoaded", initModalListeners);