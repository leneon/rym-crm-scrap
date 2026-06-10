
    function enregistrer() {
        if (typeof tinyMCE == "undefined" || !tinymce.get('modeleContaint')) {
            alert("veuillez selectionner un modele.");
        }
        if (!confirm("Êtes-vous sûr de vouloir modifier ce modele ?")) {
            return;
        }
        if (typeof tinymce !== "undefined") {
            const editor = tinymce.get('modeleContaint');
            const editor1 = tinymce.get('relance1ModeleMail');
            const editor2 = tinymce.get('relance2ModeleMail');
            if (editor) {
                editor.save();
                editor1.save();
                editor2.save();
            }
        }
        let idModeleMail = $('#modeleMail').val();

        let contenu = $('#modeleContaint').val();
        let contenu1 = $('#relance1ModeleMail').val();
        let contenu2 = $('#relance2ModeleMail').val();

        let formData = new FormData();
        formData.append("idModeleMail", idModeleMail);
        formData.append("modeleContaint", contenu);
        formData.append("relance1ModeleMail", contenu1);
        formData.append("relance2ModeleMail", contenu2);

        $.ajax({
            url: "<?= URLROOT ?>/public/json/crm/modeleMail.php?action=updateContenuModele",
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                try {
                    const res = JSON.parse(response);
                    alert(res.message || "Mise à jour effectuée avec succès !");
                    window.location.href = "<?= URLROOT ?>/ModeleBoite/indexModeleBoite";
                } catch (e) {
                    if (response.includes('window.location') || response.trim() === '') {
                        window.location.href = "<?= URLROOT ?>/ModeleBoite/indexModeleBoite";
                    } else {
                        console.log("Réponse serveur:", response);
                        alert("Réponse inattendue du serveur. Voir la console pour les détails.");
                    }
                }
            },
            error: function(xhr, status, error) {
                console.error("Erreur AJAX:", status, error);
                alert("Une erreur est survenue lors de l'enregistrement: " + error);
            },
        });
    }
