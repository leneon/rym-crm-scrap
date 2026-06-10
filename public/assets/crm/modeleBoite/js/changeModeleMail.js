
    var contactDefaulAdded = [],
        contactCopieDefaulAdded = [],
        companyDefaulAdded = [],
        companyCopieDefaulAdded = [],
        attachmentListMail = [],
        typeDestinataire = '',
        existSiretSociete = false,
        existEmail = false;

    //DOCUMENT GET READY
    $(document).ready(function() {
        let adresses = "<?= $toAdresse ?>";
        let context = "<?= $contextType ?>";
        if (adresses != "") {
            adresses.split(",").forEach(element => {
                if (context == "company") {
                    companyDefaulAdded.push(element);
                }

                if (context == "contact") {
                    contactDefaulAdded.push(element);
                }
            });
        }
    });

    function onChangeModeleMail() {
        //findModeleById
        let id = $('#modeleMail').val();
        let type = $('#typeEnvoi').val();
        $.ajax({
            method: 'GET',
            dataType: 'JSON',
            url: '<?= URLROOT . "/public/json/crm/modeleMail.php?action=findById&id=" ?>' + id,
            success: function(data) {
                // console.log(data)
                let content = "";
                let objet = "";
                if (data != null && data != undefined && data) {
                    content = (data[type] != null ? data[type] : "") + "" + data.contenuModeleMail
                    content1 = (data[type] != null ? data[type] : "") + "" + data.relance1
                    content2 = (data[type] != null ? data[type] : "") + "" + data.relance2
                }
                tinyMCE.get("modeleContaint").setContent(content);
                tinyMCE.get("relance1ModeleMail").setContent(content1);
                tinyMCE.get("relance2ModeleMail").setContent(content2);
                $('#mailObject').val(data.objetModeleMail);

                //INIT DOCUMENTS
                var attachmentsMail = document.getElementById('attachmentsModele');
                attachmentsMail.innerHTML = "";
                attachmentListMail = attachmentListMail.filter(el => el.typeDoc !== "modeleMail");

                //ADD DOCUMENTS
                if (data.hasDocument == "1" && data.documents != null) {
                    let docs = data.documents.split(";");
                    docs.forEach(doc => {
                        let urlDocument = "<?= URLROOT ?>/public/documents/crm/" + doc;
                        let nomDocument = doc;
                        const regex = /\.(\w+)$/;
                        const match = urlDocument.match(regex);
                        if (match) {
                            const extension = match[1];
                            nomDocument = nomDocument.replace('.' + extension, "");
                            fetch(urlDocument)
                                .then(response => response.blob())
                                .then(blob => {
                                    const file = new File([blob], nomDocument + '.' + extension, {
                                        type: `application/${extension}`
                                    });
                                    file['typeDoc'] = "modeleMail";
                                    var span = document.createElement('span');
                                    span.innerHTML = "- Documents du modéle"
                                    attachmentsMail.appendChild(span);
                                    var li = document.createElement('li');
                                    attachmentListMail.push(file);
                                    const indice = attachmentListMail.indexOf(file);
                                    li.innerHTML =
                                        `<a href="${urlDocument}" target="_BLANK">${file['name']}</a>`;
                                    attachmentsMail.appendChild(li);
                                });
                        }
                    });
                }
            },
            error: function(jqXHR, error, errorThrown) {
                console.log("Error");
                console.log(jqXHR.responseText);
            }
        });

    }