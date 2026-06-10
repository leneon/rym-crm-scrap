</div>
<!-- Footer -->
<footer class="sticky-footer bg-grey">
    <div class="copyright text-center my-auto mt-4 p-3">
        <span>Copyright 2025 - RYM HOLDING &copy; . All rights reserved.</span>
    </div>
</footer>
<!-- End of Footer -->

</div>
</div>
<!-- Scroll to Top Button-->
<a class="scroll-to-top rounded " href="#page-top">
    <i class="fas fa-angle-up"></i>
</a>
<!-- Logout Modal-->
<div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
    aria-hidden="true">
    <div class="modal-dialog " role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Module inactif</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body">Fonctionnalité Non Disponible !</div>

        </div>
    </div>
</div>

<!-- modal Alert copy -->
<div class="modal fade" id="modalAlertCopy" data-dismiss="modal" tabindex="-1">
    <div class="modal-dialog modal-md bg-white">
        <div class="modal-content">
            <div class="modal-body text-center">
                <div class="alert alert-success" role="alert">
                    Numéro de téléphone copié !
                </div>
            </div>
        </div>
    </div>
</div>


<!-- jQuery : une seule instance (déjà chargée dans inc/header.php). Ne pas recharger ici : cela remplace window.$ et casse les plugins chargés après (ex. $.fn.DataTable). -->
<!-- ESPOIR -->
<?php
// Anciennement : second chargement conditionnel de jquery.min.js — supprimé (voir commentaire ci-dessus).
?>
<!-- ESPOIR -->
<script src="<?= URLROOT ?>/public/assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

<!-- Core plugin JavaScript-->
<script src="<?= URLROOT ?>/public/assets/vendor/jquery-easing/jquery.easing.min.js"></script>

<!-- Custom scripts for all pages-->
<script src="<?= URLROOT ?>/public/assets/js/sb-admin-2.min.js"></script>
<script src="<?= URLROOT ?>/public/assets/js/scriptNA.js"></script>
<!-- DataTables : chargé dans inc/header.php (après jQuery) pour éviter $(...).DataTable is not a function sur les vues dont le JS est dans le corps. -->
<!-- <script src="<?= URLROOT ?>/public/assets/js/projet/projet.js"></script> -->

<!-- Page level custom scripts -->
<script src="<?= URLROOT ?>/public/assets/js/demo/datatables-demo.js?v=1.2"></script>
<script src="<?= URLROOT ?>/public/assets/js/tiny.js" referrerpolicy="origin"></script>

<!-- Espoir datepicker -->
<script type="text/javascript" src="<?= URLROOT ?>/assets/ticket/vendor/libs/select2/select2.js"></script>
<script type="text/javascript" src="<?= URLROOT ?>/assets/vendor/datepicker/jquery.timepicker.js"></script>
<script type="text/javascript"
    src="<?= URLROOT ?>/assets/vendor/datepicker/documentation-assets/bootstrap-datepicker.js"></script>
<script type="text/javascript" src="<?= URLROOT ?>/assets/vendor/datepair/datepair.js"></script>
<script type="text/javascript" src="<?= URLROOT ?>/assets/vendor/datepair/jquery.datepair.js"></script>
<!-- fIN Espoir datepicker -->

<!-- NABILA à ajouter début  -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.9.4/Chart.js"></script>
<!-- NABILA à ajouter fin  -->

<!-- agenda -->
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js'></script>

<?php if (isset($_SESSION['connectedUser'])) {
?>
    <script>
        tinymce.init({
            menubar: false,
            statusbar: false,
            selector: 'textarea#noteText',
            height: 500,
            content_css: '<?= URLROOT ?>/public/assets/css/skin.css',
            browser_spellcheck: true,
            language: "fr_FR"
        });
        tinymce.init({
            menubar: false,
            statusbar: false,
            selector: 'textarea#bodyMailEnvoiDoc',
            height: 500,
            content_css: '<?= URLROOT ?>/public/assets/css/skin.css',
            browser_spellcheck: true,
            language: "fr_FR"
        });
        tinymce.init({
            menubar: false,
            statusbar: false,
            selector: 'textarea#emailText',
            height: 800,
            content_css: '<?= URLROOT ?>/public/assets/css/skin.css',
            browser_spellcheck: false,
            language: "fr_FR"
        });

        tinymce.init({
            menubar: false,
            statusbar: false,
            selector: 'textarea#emailTextLA',
            height: 800,
            content_css: '<?= URLROOT ?>/public/assets/css/skin.css',
            browser_spellcheck: false,
            language: "fr_FR"
        });

        tinymce.init({
            menubar: false,
            statusbar: false,
            selector: 'textarea#noteTextCampagne',
            height: 270,
            content_css: '<?= URLROOT ?>/public/assets/css/skin.css',
            browser_spellcheck: false,
            language: "fr_FR"
        });
    </script>

    <script>
        function showTooltipAlert(message, type = 'success') {
            // Crée une nouvelle div pour l'alerte
            const alert = document.createElement('div');

            // Ajoute les classes Bootstrap pour le style et l'animation
            alert.classList.add('tooltip-alert', `alert-${type}`, 'fade', 'show');
            alert.setAttribute('role', 'alert');
            alert.innerHTML = `
        <span>${message}</span>
    `;

            // Ajoute l'alerte à la page
            document.body.appendChild(alert);

            // Disparaît après 5 secondes
            setTimeout(() => {
                alert.classList.remove('show');
                alert.classList.add('fade');
                alert.remove();
            }, 5000); // Disparition après 5 secondes
        }


        function createCompte(contact) {
            let post = [];
            post[0] = contact;

            $.ajax({
                type: "POST",
                dataType: "JSON",
                url: "<?= URLROOT ?>" + "/public/json/contact.php?action=createCompte",
                data: JSON.stringify(post),
                success: function(data) {
                    console.log(data);
                },
                error: function(jqXHR, error, errorThrown) {
                    console.log("Error Create Account !");
                    console.log(jqXHR.responseText);
                    $("#msgError").text(
                        "Impossible de charger les infos, contacter l'administrateur !"
                    );
                    $('#errorOperation').modal('show');
                }
            });
        }


        function popitup(url, name, lien = "") {
            let url2 = url.replaceAll('"', '');
            let uri = ""
            if (lien == "") {
                uri = "opportunite/" + url2;
            } else {
                uri = lien + "/" + url2;
            }

            // Détecter les extensions de fichiers Excel et Word
            let fileExtension = url2.toLowerCase().split('.').pop();
            let isExcelOrWord = ['xlsx', 'xls', 'docx', 'doc'].includes(fileExtension);

            if (isExcelOrWord) {
                // Utiliser notre endpoint de conversion pour les fichiers Excel/Word
                // Passer seulement le chemin relatif du fichier
                showDocumentViewer(uri, name);
            } else {
                // Comportement normal pour les autres fichiers (PDF, TXT, etc.)
                let newwindow = window.open(("<?= URLROOT ?>" + '/public/documents/' + uri), name,
                    'height=900,width=1000');
                if (window.focus) {
                    newwindow.focus()
                }
            }
            return false;
        }

        function showDocumentViewer(filePath, title) {
            // Créer une modal pour afficher le contenu converti
            let modalHtml = `
                <div class="modal fade" id="documentViewerModal" tabindex="-1" role="dialog" aria-labelledby="documentViewerModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-xl" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="documentViewerModalLabel">
                                    <i class="fas fa-file-alt"></i> ${title}
                                </h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body">
                                <div id="documentContent" class="text-center">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="sr-only">Chargement...</span>
                                    </div>
                                    <p class="mt-2">Conversion du document en cours...</p>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            // Supprimer la modal existante si elle existe
            $('#documentViewerModal').remove();

            // Ajouter la modal au body
            $('body').append(modalHtml);

            // Afficher la modal
            $('#documentViewerModal').modal('show');

            // Charger le contenu via AJAX
            $.ajax({
                url: "<?= URLROOT ?>/public/json/documentViewer.php",
                method: 'GET',
                data: {
                    file: filePath
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        $('#documentContent').html(response.html);
                    } else {
                        $('#documentContent').html(`
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i>
                                Erreur lors de la conversion : ${response.error}
                            </div>
                        `);
                    }
                },
                error: function(xhr, status, error) {
                    $('#documentContent').html(`
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            Erreur lors du chargement du document : ${error}
                        </div>
                    `);
                }
            });
        }

        //Conversion milliseconds en time
        function msToTime(s) {
            var ms = s % 1000;
            s = (s - ms) / 1000;
            var secs = s % 60;
            s = (s - secs) / 60;
            var mins = ((s % 60) >= 10) ? s % 60 : "0" + s % 60;
            var hrs = (((s - mins) / 60) >= 10) ? (s - mins) / 60 : "0" + (s - mins) / 60;

            return hrs + ':' + mins;
        }

        function copy() {
            window.location.href = "tel:+33980084484";
        }

        function callContact(tel) {
            let value = tel != null && tel != "" ? tel.replaceAll(" ", "") : "";
            value = (value.length >= 10 ? ("33" + value.substr(value.length - 9, 9)) : "33" + value);
            console.log(value);
            let role = "<?= isset($_SESSION['connectedUser']->role) ?  $_SESSION['connectedUser']->role : "" ?>";
            // alert("tel:+" + value);
            if (role == "3" || role == "25") {
                navigator.clipboard.writeText(value);
                $("#modalAlertCopy").modal("show");
                setTimeout(() => {
                    $("#modalAlertCopy").modal("hide");
                }, 1000)
            } else {
                window.location.href = "tel:+" + value;
            }
        }

        function goBack() {
            document.referrer;
        }

        function padTo2Digits(num) {
            return num.toString().padStart(2, '0');
        }

        function formatDate(date) {
            return (
                [
                    date.getFullYear(),
                    padTo2Digits(date.getMonth() + 1),
                    padTo2Digits(date.getDate()),
                ].join('-') +
                ' ' + [
                    padTo2Digits(date.getHours()),
                    padTo2Digits(date.getMinutes()),
                    // padTo2Digits(date.getSeconds()),  // 👈️ can also add seconds
                ].join(':')
            );
        }

        (function($) {
            $.fn.uploader = function(options) {
                var settings = $.extend({
                        MessageAreaText: "",
                        MessageAreaTextWithFiles: "",
                        DefaultErrorMessage: "Impossible d'ouvrir ce fichier.",
                        BadTypeErrorMessage: "Ce type de fichier n'est pas accepté.",
                        acceptedFileTypes: [
                            "pdf",
                            "doc",
                            "docx",
                            "xls",
                            "xlsx",
                            "png",
                            "jpg",
                            "jpeg",
                            "mp4"
                        ]
                    },
                    options
                );

                var uploadId = 1;
                //update the messaging
                $(".file-uploader__message-area p").text(
                    options.MessageAreaText || settings.MessageAreaText
                );

                //create and add the file list and the hidden input list
                var fileList = $('<ul class="file-list"></ul>');
                var hiddenInputs = $('<div class="hidden-inputs hidden"></div>');
                $(".file-uploader__message-area").after(fileList);
                $(".file-list").after(hiddenInputs);

                //when choosing a file, add the name to the list and copy the file input into the hidden inputs
                $(".file-chooser__input").on("change", function() {
                    var files = document.querySelector(".file-chooser__input").files;

                    for (var i = 0; i < files.length; i++) {
                        console.log(files[i]);

                        var file = files[i];
                        var fileName = file.name.match(/([^\\\/]+)$/)[0];

                        //clear any error condition
                        $(".file-chooser").removeClass("error");
                        $(".error-message").remove();

                        //validate the file
                        var check = checkFile(fileName);
                        if (check === "valid") {
                            // move the 'real' one to hidden list
                            $(".hidden-inputs").append($(".file-chooser__input"));

                            //insert a clone after the hiddens (copy the event handlers too)
                            $(".file-chooser").append(
                                $(".file-chooser__input").clone({
                                    withDataAndEvents: true
                                })
                            );

                            //add the name and a remove button to the file-list
                            $(".file-list").append(
                                `<li style="display: none;">
                        <div class="row">
                            <div class="col-md-5">
                                 <input type="text" required name="nom${uploadId}" class="form-control" placeholder="Nom du fichier">
                            </div>
                            <div class="col-md-7">
                                    <span class="file-list__name">${fileName}</span>
                                    <button class="removal-button" data-uploadid="${uploadId}"><i class="fas fa-trash"></i></button>
                            </div>
                        </div>
                        </li>
                        `
                            );
                            $(".file-list").find("li:last").show(800);

                            //removal button handler
                            $(".removal-button").on("click", function(e) {
                                e.preventDefault();

                                //remove the corresponding hidden input
                                $(
                                    '.hidden-inputs input[data-uploadid="' +
                                    $(this).data("uploadid") +
                                    '"]'
                                ).remove();

                                //remove the name from file-list that corresponds to the button clicked
                                $(this)
                                    .parent()
                                    .hide("puff")
                                    .delay(10)
                                    .queue(function() {
                                        $(this).remove();
                                    });

                                //if the list is now empty, change the text back
                                if ($(".file-list li").length === 0) {
                                    $(".file-uploader__message-area").text(
                                        options.MessageAreaText || settings.MessageAreaText
                                    );
                                }
                            });

                            //so the event handler works on the new "real" one
                            $(".hidden-inputs .file-chooser__input")
                                .removeClass("file-chooser__input")
                                .attr("data-uploadId", uploadId);

                            //update the message area
                            $(".file-uploader__message-area").text(
                                options.MessageAreaTextWithFiles ||
                                settings.MessageAreaTextWithFiles
                            );

                            uploadId++;
                        } else {
                            //indicate that the file is not ok
                            $(".file-chooser").addClass("error");
                            var errorText =
                                options.DefaultErrorMessage || settings.DefaultErrorMessage;

                            if (check === "badFileName") {
                                errorText =
                                    options.BadTypeErrorMessage || settings.BadTypeErrorMessage;
                            }

                            $(".file-chooser__input").after(
                                '<p class="error-message">' + errorText + "</p>"
                            );
                        }
                    }
                });

                var checkFile = function(fileName) {
                    var accepted = "invalid",
                        acceptedFileTypes =
                        this.acceptedFileTypes || settings.acceptedFileTypes,
                        regex;

                    for (var i = 0; i < acceptedFileTypes.length; i++) {
                        regex = new RegExp("\\." + acceptedFileTypes[i] + "$", "i");

                        if (regex.test(fileName)) {
                            accepted = "valid";
                            break;
                        } else {
                            accepted = "badFileName";
                        }
                    }

                    return accepted;
                };
            };
        })($);

        //init
        $(document).ready(function() {
            $(".number-input").keyup(function(e) {
                if ($(this).val().length >= 11)
                    $(".call-button").addClass("show");
                if (e.which == 8)
                    $(".call-button").removeClass("show");
            })

            $(".number-input").keypress(function(e) {
                if ($(".number-input").val() == 0) {
                    $(".number-input").val('');
                    $(".number-input").focus();
                }
                if (e.which != 8 && e.which != 0 && (e.which < 48 || e.which > 57)) {
                    return false;
                }
            });


            $("[data-number]").on('click', function() {
                if ($(".number-input").val().length < 11) {
                    var phoneNumber = $(".number-input").val() + $(this).data("number");
                    $(".number-input").val(phoneNumber);
                }
                if ($(".number-input").val().length == 11)
                    $(".call-button").addClass("show");
            });

            $(".delete").on('click', function() {
                var phoneNumber = $(".number-input").val().slice(0, -1);
                $(".number-input").val("");
                $(".number-input").val(phoneNumber);
                $(".call-button").removeClass("show");
            });
            $('#mySearchText').on('keyup', function() {
                table.search($('#mySearchText').val()).draw();
            });

            $(".fileUploader").uploader({
                MessageAreaText: ""
            });

        });

        $(document).ready(function() {

            var current_fs, next_fs, previous_fs; //fieldsets
            var opacity;

            $(".next").click(function() {

                current_fs = $(this).parent();
                next_fs = $(this).parent().next();

                //Add Class Active
                $("#progressbar li").eq($("fieldset").index(next_fs)).addClass("active");

                //show the next fieldset
                next_fs.show();
                //hide the current fieldset with style
                current_fs.animate({
                    opacity: 0
                }, {
                    step: function(now) {
                        // for making fielset appear animation
                        opacity = 1 - now;

                        current_fs.css({
                            'display': 'none',
                            'position': 'relative'
                        });
                        next_fs.css({
                            'opacity': opacity
                        });
                    },
                    duration: 600
                });
            });

            $(".previous").click(function() {

                current_fs = $(this).parent();
                previous_fs = $(this).parent().prev();

                //Remove class active
                $("#progressbar li").eq($("fieldset").index(current_fs)).removeClass("active");

                //show the previous fieldset
                previous_fs.show();

                //hide the current fieldset with style
                current_fs.animate({
                    opacity: 0
                }, {
                    step: function(now) {
                        // for making fielset appear animation
                        opacity = 1 - now;

                        current_fs.css({
                            'display': 'none',
                            'position': 'relative'
                        });
                        previous_fs.css({
                            'opacity': opacity
                        });
                    },
                    duration: 600
                });
            });

            $('.radio-group .radio').click(function() {
                $(this).parent().find('.radio').removeClass('selected');
                $(this).addClass('selected');
            });

            $(".submit").click(function() {
                return false;
            })

        });
    </script>
<?php }
?>

</body>

</html>