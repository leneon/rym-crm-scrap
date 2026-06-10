        document.getElementById("deleteModeleBtn").addEventListener("click", function() {
            let select = document.getElementById("modeleMail");
            let idModeleMail = select.value;

            if (!idModeleMail || idModeleMail == 0) {
                alert("Veuillez sélectionner un modele à supprimer.");
                return;
            }

            if (!confirm("Voulez-vous vraiment supprimer ce modele ?")) return;

            $.ajax({
                url: '<?= URLROOT . "/public/json/crm/modeleMail.php?action=deleteModele" ?>',
                method: "POST",
                data: {
                    idModeleMail: idModeleMail
                },
                success: function(response) {
                    alert(response.message || "Modele supprimé avec succès !");

                    // Retirer l'option du select
                    select.querySelector(`option[value='${idModeleMail}']`).remove();
                    select.value = 0; // remettre à la valeur par défaut
                },
                error: function(err) {
                    console.error("Erreur AJAX (deleteModele) :", err);
                    alert("Erreur lors de la suppression du modele.");
                }
            });
        });