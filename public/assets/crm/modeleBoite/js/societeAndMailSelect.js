
    document.addEventListener("DOMContentLoaded", function() {

        document.getElementById("societeSelect").addEventListener("change", function() {
            let idSociete = this.value;
            if (!idSociete) return;

            $.ajax({
                url: '<?= URLROOT . "/public/json/crm/boiteMail.php?action=getBoitesBySociete" ?>',
                method: "GET",
                data: {
                    idSociete: idSociete
                },
                success: function(response) {
                    let boites = JSON.parse(response);
                    let select = document.getElementById("boiteMail");
                    select.innerHTML = "<option value=''>Tous</option>";

                    boites.forEach(function(b) {
                        select.innerHTML += `<option value="${b.idBoiteMail}">${b.email}</option>`;
                    });
                },
                error: function(err) {
                    console.error("Erreur AJAX (getBoitesBySociete) :", err);
                }
            });
        });

        document.getElementById("boiteMail").addEventListener("change", function() {
            let idBoiteMail = this.value;
            let select = $("#modeleMail");

            // Cas 1️⃣ : aucune boîte mail → charger tous les modèles
            if (idBoiteMail == 0 || !idBoiteMail || idBoiteMail == "Tous" || idBoiteMail == "") {
                $.ajax({
                    url: '<?= URLROOT . "/public/json/crm/modeleMail.php?action=getAlls" ?>',
                    method: "GET",
                    dataType: "json",
                    success: function(response) {
                        select.empty();
                        select.append('<option value="0">--Aucun Modèle Sélectionné--</option>');

                        if (response && response.length > 0) {
                            response.forEach((modele, index) => {
                                select.append(
                                    `<option value="${modele.idModeleMail}">${(index+1)} - ${modele.libelleModeleMail}</option>`
                                );
                            });

                            // ✅ Sélectionner automatiquement le premier modèle
                            select.val(response[0].idModeleMail).trigger("change");
                        } else {
                            // Aucun modèle → reset TinyMCE
                            if (tinymce.get("modeleContaint") || tinymce.get("relance1ModeleMail") || tinymce.get("relance2ModeleMail")) {
                                tinymce.get("modeleContaint").setContent("");
                                tinymce.get("relance1ModeleMail").setContent("");
                                tinymce.get("relance2ModeleMail").setContent("");
                            } else {
                                $("#modeleContaint").val("");
                                $("#relance1ModeleMail").val("");
                                $("#relance2ModeleMail").val("");
                            }
                        }
                    },
                    error: function(err) {
                        console.error("Erreur AJAX (getAlls modèles) :", err);
                    }
                });
            }
            // Cas 2️⃣ : une boîte mail sélectionnée
            else {
                $.ajax({
                    url: '<?= URLROOT . "/public/json/crm/modeleMail.php?action=getModelesByBoiteMail" ?>',
                    method: "GET",
                    data: {
                        idBoiteMail: idBoiteMail
                    },
                    dataType: "json",
                    success: function(response) {
                        select.empty();
                        select.append('<option value="0">--Aucun Modèle Sélectionné--</option>');

                        if (response && response.length > 0) {
                            response.forEach((modele, index) => {
                                select.append(
                                    `<option value="${modele.idModeleMail}">${(index+1)} - ${modele.libelleModeleMail}</option>`
                                );
                            });

                            // ✅ Sélectionner automatiquement le premier modèle
                            select.val(response[0].idModeleMail).trigger("change");
                        } else {
                            // Aucun modèle → reset TinyMCE
                            if (tinymce.get("modeleContaint") || tinymce.get("relance1ModeleMail") || tinymce.get("relance2ModeleMail")) {
                                tinymce.get("modeleContaint").setContent("");
                                tinymce.get("relance1ModeleMail").setContent("");
                                tinymce.get("relance2ModeleMail").setContent("");
                            } else {
                                $("#modeleContaint").val("");
                                $("#relance1ModeleMail").val("");
                                $("#relance2ModeleMail").val("");
                            }
                        }
                    },
                    error: function(err) {
                        console.error("Erreur AJAX (getModelesByBoiteMail) :", err);
                    }
                });
            }
        });

    });