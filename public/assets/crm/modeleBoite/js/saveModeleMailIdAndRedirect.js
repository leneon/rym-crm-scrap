
    function saveModeleMailIdAndRedirect() {
        const modeleMailId = $('#modeleMail').val();

        if (!modeleMailId || modeleMailId == 0) {
            alert("Veuillez sélectionner un modele d'abord.");
            return;
        }
        $.ajax({
            url: '<?= URLROOT . "/public/json/crm/session.php?action=saveModeleMailId" ?>',
            method: "POST",
            data: {
                modeleMailId: modeleMailId
            },
            success: function(response) {
                window.location.href = "<?= linkTo('ModeleBoite', 'newModeleBoite') ?>";
            },
            error: function(err) {
                console.error("Erreur lors de la sauvegarde:", err);
                // Rediriger quand même en cas d'erreur
                window.location.href = "<?= linkTo('ModeleBoite', 'newModeleBoite') ?>";
            }
        });
    }