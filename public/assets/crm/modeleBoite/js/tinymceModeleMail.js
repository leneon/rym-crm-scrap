
    document.addEventListener("DOMContentLoaded", function() {

        tinymce.init({
            selector: '#modeleContaint, #relance1ModeleMail, #relance2ModeleMail',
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
                let select;

                // Associer le bon select selon l’éditeur
                if (editor.id === "modeleContaint") {
                    select = document.getElementById("variables");
                } else if (editor.id === "relance1ModeleMail") {
                    select = document.getElementById("variables1");
                } else if (editor.id === "relance2ModeleMail") {
                    select = document.getElementById("variables2");
                }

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

    })