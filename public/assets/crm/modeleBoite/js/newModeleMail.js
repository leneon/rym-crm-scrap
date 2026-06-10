
  // Attendre que le document soit complètement chargé
  $(document).ready(function() {
    // Initialisation de TinyMCE
    tinymce.init({
      selector: '#contenuSignature',
      language: 'fr_FR',
      menubar: 'format',
      height: "400",
      branding: false,
      browser_spellcheck: true,
      contextmenu: false,
      relative_urls: false,
      remove_script_host: false,
      plugins: 'lists advlist',
      toolbar: 'undo redo || bold italic underline strikethrough || fontselect || forecolor backcolor || alignleft aligncenter alignright alignjustify || bullist numlist || outdent indent ',
      setup: function(editor) {
        // S'assurer que le contenu est sauvegardé quand on change de focus
        editor.on('blur', function() {
          editor.save();
        });

        let select;
        select = document.getElementById("variables");

        if (select) {
          select.addEventListener("change", function() {
            const variable = this.value;
            if (!variable) return;
            editor.insertContent(variable);
            this.value = "";
          });
        }
      }
    });

    function asignContenuSignature() {
      console.log("Tentative de récupération de l'ID de signature depuis la session...");

      $.ajax({
        url: '<?= URLROOT . "/public/json/crm/session.php?action=getSignatureId" ?>',
        method: "GET",
        dataType: "json",
        success: function(response) {
          console.log("Réponse session:", response);

          if (response.success && response.signatureId) {
            console.log("Signature ID en session :", response.signatureId);

            // Maintenant qu'on a l'ID, on récupère le contenu
            $.ajax({
              method: 'GET',
              dataType: 'json',
              url: '<?= URLROOT . "/public/json/crm/signature.php?action=findById" ?>',
              data: {
                id: response.signatureId
              },
              success: function(data) {
                console.log("Données de la signature:", data);

                // Vérifier le format de réponse (peut être un tableau ou un objet)
                let signatureData = Array.isArray(data) && data.length > 0 ? data[0] : data;

                if (signatureData && signatureData.contenuSignature) {
                  console.log("Contenu à afficher:", signatureData.contenuSignature);

                  // Mettre le contenu dans TinyMCE
                  if (typeof tinymce !== "undefined") {
                    const editor = tinymce.get('contenuSignature');
                    if (editor) {
                      editor.setContent(signatureData.contenuSignature);
                      console.log("Contenu inséré dans TinyMCE");
                    } else {
                      console.error("Éditeur TinyMCE non trouvé");
                    }
                  } else {
                    // Fallback si TinyMCE n'est pas encore chargé
                    $('#contenuSignature').val(signatureData.contenuSignature);
                  }

                  // Pré-remplir aussi les autres champs si nécessaire
                  if (signatureData.libelleSignature) {
                    $('#libelleSignature').val('Copie de ' + signatureData.libelleSignature);
                  }

                  if (signatureData.numeroSignature) {
                    $('#numeroSignature').val(signatureData.numeroSignature + '-COPY');
                  }
                } else {
                  console.warn("Aucun contenu de signature trouvé dans la réponse");
                }

                // Nettoyer la session après utilisation
                clearSignatureId();
              },
              error: function(jqXHR, error, errorThrown) {
                console.error("Erreur récupération signature:", error, jqXHR.responseText);

                // Nettoyer la session même en cas d'erreur
                clearSignatureId();
              }
            });
          } else {
            console.log("Aucun ID signature trouvé en session");
          }
        },
        error: function(err) {
          console.error("Erreur AJAX (getSignatureId) :", err);
        }
      });
    }

    function clearSignatureId() {
      $.ajax({
        url: '<?= URLROOT . "/public/json/crm/session.php?action=clearSignatureId" ?>',
        method: "POST",
        success: function() {
          console.log("Session nettoyée avec succès");
        },
        error: function(err) {
          console.error("Erreur nettoyage session:", err);
        }
      });
    }

    // Appeler la fonction après un court délai pour laisser TinyMCE s'initialiser
    setTimeout(function() {
      asignContenuSignature();
    }, 1000);

    // Gestion de la soumission du formulaire
    $('#signatureForm').on('submit', function(e) {
      e.preventDefault();

      // Afficher un indicateur de chargement
      $('#submitBtn').html('<i class="fas fa-spinner fa-spin"></i> En cours...').prop('disabled', true);

      // Sauvegarder explicitement le contenu de TinyMCE
      if (typeof tinymce !== "undefined") {
        const editor = tinymce.get('contenuSignature');
        if (editor) {
          editor.save();
        }
      }

      // Récupérer les données du formulaire
      const formData = new FormData(this);

      // Envoi AJAX
      $.ajax({
        url: "<?= URLROOT ?>/public/json/crm/signature.php?action=storeSignature",
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function(response) {
          try {
            // Essayer de parser la réponse JSON
            const res = JSON.parse(response);
            alert(res.message || "Opération effectuée avec succès !");
            window.location.href = "<?= URLROOT ?>/Signature/indexSignature";
          } catch (e) {
            // Si ce n'est pas du JSON, vérifier si c'est une redirection
            if (response.includes('window.location') || response.trim() === '') {
              window.location.href = "<?= URLROOT ?>/Signature/indexSignature";
            } else {
              // Afficher la réponse brute pour débogage
              console.log("Réponse serveur:", response);
              alert("Réponse inattendue du serveur. Voir la console pour les détails.");
            }
          }
        },
        error: function(xhr, status, error) {
          console.error("Erreur AJAX:", status, error);
          alert("Une erreur est survenue lors de l'enregistrement: " + error);
        },
        // complete: function() {
        //   // Réactiver le bouton
        //   $('#submitBtn').html('<i class="fas fa-save"></i> <?= $isEdit ? 'Mettre à jour' : 'Enregistrer' ?>').prop('disabled', false);
        // }
      });
    });

    // Chargement des boîtes mail en fonction de la société
    $('#societeSelect').on('change', function() {
      const idSociete = this.value;
      if (!idSociete) return;

      $.ajax({
        url: '<?= URLROOT . "/public/json/crm/boiteMail.php?action=getBoitesNullSignature" ?>',
        method: "GET",
        data: {
          idSociete: idSociete
        },
        success: function(response) {
          try {
            const boites = JSON.parse(response);
            const select = $('#boiteMail');
            select.empty().append('<option value="">Choisir une Boite Mail</option>');

            $.each(boites, function(index, b) {
              select.append($('<option>', {
                value: b.idBoiteMail,
                text: b.email
              }));
            });
          } catch (e) {
            console.error("Erreur parsing JSON:", e, response);
          }
        },
        error: function(xhr, status, error) {
          console.error("Erreur AJAX (getBoitesBySociete):", error);
        }
      });
    });
  });