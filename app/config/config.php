<?php
date_default_timezone_set('Europe/Paris');
define('ENABLE_CONNEXION', true);
//Paramètres de la base de données
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
// define('DB_NAME', 'gestion_arete');
define('DB_NAME', 'gestion_arrete');
//
// define('PORT', ':8082');
define('PORT', '');

define('MAIL_HB', 'dev@rhsr.fr');
define('PWD_HB', 'LA_@Wbcc2025!');

define('MAIL_CB', 'dev@rhsr.fr');
define('PWD_CB', 'LA_@Wbcc2025!');

define('MAIL_BPA', 'rym021@rymholding.com');
define('MAIL_SECOND_RECRUTEMENT', ["wbcc021@wbcc.fr"]);

define('MAIL_EXTRARYM', 'dev@rhsr.fr');
define('PWD_EXTRARYM', 'LA_@Wbcc2025!');

define('MAIL_RAA', 'dev@rhsr.fr');
define('PWD_RAA', 'LA_@Wbcc2025!');

define('MAIL_EXTRANET_WBCC', 'dev@rhsr.fr');
define('PWD_EXTRANET_WBCC', 'LA_@Wbcc2025!');

define('EXENGE_SERVEUR', 'ex2.mail.ovh.net');
define('IMAP_PORT', 993);
define('IMAP_ENCRYPTION', 'ssl');
define('IMAP_VALIDATE_CERTIFICAT', true);
define('IMAP_PROTOCOL', 'imap');
define('IMAP_SERVEUR', 'ssl0.ovh.net');
define('IMAP_PORT2', '25');
define('EXCHANGE_PORT2', '587');
define('NOREPLY_PORT', 25);

define('IMAP_BOITE_RECEPTION', 'INBOX');
define('IMAP_MESSAGES_ENVOYES', 'Éléments envoyés');
define('IMAP_BROUILLONS', 'Trash');

//Répértoire racine
define('APPROOT', dirname(dirname(__FILE__))); // : pour acceder au dossier app
//URL Racine
define('URLROOT', "http://localhost" . PORT . "/gestion.arete.rymholding.com"); //pour acceder au dossier public
// Base publique pour les URLs PDF / documents renvoyées aux autres apps (scraper, autre serveur). Laisser vide = URLROOT.
if (!defined('CRM_DOCUMENTS_PUBLIC_BASE')) {
    define('CRM_DOCUMENTS_PUBLIC_BASE', '');
}
define('URLROOTWBCC', "http://localhost" . PORT . "/extranet.wbcc.fr"); //pour acceder au dossier public
define('URLROOT_JOB', "http://localhost" . PORT . "/job.wbcc.fr");
define('URLROOT_GESTION_WBCC_CB', "http://localhost" . PORT . "/gestion_wbcc_cb");
define('URLPUBLIC', $_SERVER['DOCUMENT_ROOT'] . "/gestion.arete.rymholding.com/public");
define('DOCUMENT_ROOT', $_SERVER['DOCUMENT_ROOT'] . "/gestion.arete.rymholding.com");

//Nom du site
define('SITENAME', 'RYM HOLDING | Extranet');
//Repertoire des photo de profil
define('URLPHOTO', $_SERVER['DOCUMENT_ROOT'] . "/gestion.arete.rymholding.com/public/img/");
//Repertoire des docments
define('URLDOCUMENT', $_SERVER['DOCUMENT_ROOT'] . "/gestion.arete.rymholding.com/public/documents/");

//Footer
define('SSD', '© 2021 Copyright : WBCC ');
//Titre
define('TITRE_APP', 'EXTRANET INFO COPRO');
//Adresse & TEL APP
define('ADRESSE', '');
define('TELEPHONES', 'Tel: ');
define('ADRESSE_COMPLET', '');
define('ID_DO_TEST', '540');
define('EMAIL_CODIR', []);

define('CLE_API_GOOGLE', '');

// ── Sécurité API Scraper ──────────────────────────────────────────────────────
// Clé secrète partagée entre le serveur scraper (Python) et ce CRM (PHP).
// Générer avec : python -c "import secrets; print(secrets.token_hex(32))"
// Définir la MÊME valeur dans scrap/.env : SCRAPER_API_KEY=<la clé>
define('SCRAPER_API_KEY', '3d80c0d46037da0500207ed8d85bfbf9d14d006c6199821efd16956142d64fe4');

// Configuration Vocalcom API
define('VOCALCOM_LINK', 'https://vocalcom-iis.wbcc.fr');
define('VOCALCOM_LOGIN', 'admin');
define('VOCALCOM_PWD', 'vocalcom');

define('JWT_SECRET', 'mY_v3ry_$ecure_and_r0bust_JWT_S3cr3t');
define('IP_INFO_SECRET', '7eac67a69aa3ca');
define('openaiKey', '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');
define('openaiKeyScan', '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');

// Scraping / WebDelib services (local microservices)
// Vous pouvez changer ces URLs sans toucher au code.
define('ARRETES_SCRAPING_BASE_URL',    'http://127.0.0.1:3000');
define('ARRETES_SCRAPING_PHASE2_URL', 'http://127.0.0.1:3000/phase2/run');
define('WEBDELIB_PORTAILS_PHASE1_URL', 'http://127.0.0.1:3000/phase1/run');

define('MAIL_PROXINISTRE', '');
define('PWD_PROXINISTRE', '');

//EMAIL

define('COMPANY_NAME', 'PROXINISTRE');

define('ENCRYPTY_KEY', 'MIICXAIBAAKBgHX0T8vQSxmaHHeMr8wBbx0NqXoHk6VtkDnoYCNXxuW2HrU+');
define('ENCRYPTY_IV', 'ICIAAKBIXMAHgBX0');
define('ENCRYPTY_ALGORITHM', 'aes-256-cbc');
define('ENCRYPTY_REPLACE_SLASH', '--HS--ALS--');
// remplacer '/' par cette constante
define('ENCRYPTY_SECURE_VAL', 'CB');

define('MAIL', 'testdev@rymholding.com');
define('PWD', 'Test@2K25!&');

//FIN EMAIL

define("SIGNATURE_RELATIONCLIENT_CB", '');
define('SIGNATURE_RELATIONCLIENT_BATIRYM', '<div class="col-md-12">
                          ' . (isset($_SESSION) && isset($_SESSION['connectedUser']) &&  $_SESSION['connectedUser'] ?
    $_SESSION['connectedUser']->civiliteContact . ' ' . $_SESSION['connectedUser']->prenomContact . ' ' .
    $_SESSION['connectedUser']->nomContact : '') . ' <br>BATIRYM
                    </div>');
define('SIGNATURE_EMAIL_LOGO', 'sinature-left-background.png');
define('SIGNATURE_EMAIL_CONTACT', 'gestion@wbcc.fr');
define('SIGNATURE_EMAIL_TEL', '(+33) 9 800 844 84');
define('SIGNATURE_EMAIL_COMPANY', 'Relais Habitat - Syndic de Redressement');
define('SIGNATURE_EMAIL_ADRESSE_POSTALE', '218, rue de Bellevue, 92700 Colombes');
define('SIGNATURE_EMAIL_WEB_SITE', '	www.sossinistre.fr');
define('SIGNATURE_EMAIL_FACEBOOK_ICON', 'facebook.png');
define('SIGNATURE_EMAIL_FACEBOOK_LINK', '');
define('SIGNATURE_EMAIL_INSTAGRAM_ICON', 'instagram-icon.png');
define('SIGNATURE_EMAIL_INSTAGRAM_LINK', 'https://www.instagram.com/sos_sinistre/');
define('SIGNATURE_EMAIL_TWEETER_ICON', 'x-icon.png');
define('SIGNATURE_EMAIL_TWEETER_LINK', 'https://twitter.com/SOS_sinistre');
define('SIGNATURE_EMAIL_LINKEDIN_ICON', 'linkedIn-icon.png');
define('SIGNATURE_EMAIL_LINKEDIN_LINK', 'https://www.linkedin.com/showcase/sos-sinistre-by-wbcc-assistance/about/');

define('SIGNATURE_EMAIL_SERVICE', "Service Gestion des Sinistres et de travaux TCE");
define('SIGNATURE_EMAIL_PHONE_ICON', 'phone-icon.png');
define('SIGNATURE_EMAIL_EMAIL_ICON', 'email-icon.png');
define('SIGNATURE_EMAIL_LOCATION_ICON', 'location-icon.png');
define('SIGNATURE_EMAIL_WEBSITE_ICON', 'website-icon.png');

define('SITE_PROXINISTRE', 'www.proxinistre.fr');
define('LOGO_SOSSINISTRE_BYPROXINISTRE', 'Logo-SOSINISTRE-by-PROXINISTRE.png');
define('LOGO_BATIRYM', 'Logo_batirym.png');

define('SIGNATURE_RELATIONCLIENT_PROXINISTRE', '<div class="col-md-12">
                            <table style="vertical-align: top;">
                                <tr>
                                    <td style="width: 134.45pt; border: none; border-right: solid #9CC2E5 2pt; background: #D9E2F3; padding: 0cm 5.4pt 0cm 5.4pt; height: 4.1pt;">
                                        <img src="' .  URLROOT . '/public/img/' . LOGO_SOSSINISTRE_BYPROXINISTRE . '" alt="Image" widht="100" height="80"> <br/>
                                        <span style="color: red; font-size: 20px; font-family: Century Gothic,sans-serif; font-weight: bold;">SUIVEZ-NOUS</span><br /><br />
                                        <a href="' . SIGNATURE_EMAIL_TWEETER_LINK . '">
                                            <img src="' . URLROOT . '/public/img/' .  SIGNATURE_EMAIL_TWEETER_ICON . '" alt="Tweeter" />
                                        </a> &nbsp;&nbsp;
                                        <a href="' . SIGNATURE_EMAIL_INSTAGRAM_LINK . '">
                                            <img src="' . URLROOT . '/public/img/' . SIGNATURE_EMAIL_INSTAGRAM_ICON . '" alt="Instagram" />
                                        </a> &nbsp;&nbsp;
                                        <a href="' . SIGNATURE_EMAIL_LINKEDIN_LINK . '">
                                            <img src="' . URLROOT . '/public/img/' . SIGNATURE_EMAIL_LINKEDIN_ICON . '" style="height: 40px;" alt="Linked-In" />
                                        </a>
                                    </td>
                                    <td style=" width: 350.5pt; background: #EDEDED; padding: 3px 5.4pt 0cm 5.4pt; height: 4.1pt; font-family: Century Gothic,sans-serif; color: black; vertical-align: top;">
                                        <span style="font-weight: bold;">' . (isset($_SESSION) && isset($_SESSION['connectedUser']) &&  $_SESSION['connectedUser'] ?
    $_SESSION['connectedUser']->civiliteContact . ' ' . $_SESSION['connectedUser']->prenomContact . ' ' .
    $_SESSION['connectedUser']->nomContact : '') .
    '</span>
                                    <div style="padding-top: 8px; font-size: 17px;">Direction Commerciale</div>
                                    <table style="width: 100%; margin-top: 5px;">
                                        <tr>
                                            <td style="vertical-align: middle;">
                                                <img src="' . URLROOT . '/public/img/' . SIGNATURE_EMAIL_PHONE_ICON . '" alt="" />
                                                <span style="color: red   font-weight: bold;">&nbsp;&nbsp;:</span>
                                            </td>
                                            <td style="font-weight: bold; vertical-align: middle;">' . "(+33) 7 68 08 70 68 - " . SIGNATURE_EMAIL_TEL . '</td>
                                        </tr>
                                        <tr>
                                            <td style="vertical-align: middle;">
                                                <img src="' . URLROOT . '/public/img/' . SIGNATURE_EMAIL_EMAIL_ICON . '"  alt="" />
                                                <span style="color: red; font-weight: bold;">  &nbsp;&nbsp;:</span>
                                            </td>
                                            <td style="vertical-align: middle;">
                                                <a style="text-decoration: none; color: blue;" href="mailto:' . MAIL_PROXINISTRE . '">' . MAIL_PROXINISTRE . '
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="vertical-align: middle;">
                                                <img src="' . URLROOT . '/public/img/' . SIGNATURE_EMAIL_LOCATION_ICON . '" alt="" />
                                                <span style="color: red; font-weight: bold;"> &nbsp;&nbsp;:</span>
                                            </td>
                                            <td style="vertical-align: middle;">' . SIGNATURE_EMAIL_ADRESSE_POSTALE . '</td>
                                        </tr>
                                        <tr>
                                            <td style="vertical-align: middle;">
                                                <img src="' . URLROOT . '/public/img/' . SIGNATURE_EMAIL_WEBSITE_ICON . '" alt="" />
                                                <span style="color: red; font-weight: bold;">&nbsp;&nbsp;:</span>
                                            </td>
                                            <td style="vertical-align: middle;">
                                                <a style="text-decoration: none; color: blue;" href="' . SITE_PROXINISTRE . '">' . SITE_PROXINISTRE . '</a>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </div>');

define("SIGNATURE_GESTION_EMAIL", '<table style="vertical-align: top;">
                                        <tr>
                                            <td style="width: 134.45pt; border: none; border-right: solid #9CC2E5 2pt; background: #D9E2F3; padding: 0cm 5.4pt 0cm 5.4pt; height: 4.1pt;">
                                                <img src="' . URLROOT . '/public/images/ticket/' . SIGNATURE_EMAIL_LOGO . '" alt="Image"> <br/>
                                                <span style="color: red; font-size: 20px; font-family: \'Century Gothic\',sans-serif; font-weight: bold;">SUIVEZ-NOUS</span> <br/><br/>
                                                <a href="' . SIGNATURE_EMAIL_TWEETER_LINK . '">
                                                    <img src="' . URLROOT . '/public/images/ticket/' . SIGNATURE_EMAIL_TWEETER_ICON . '" alt="Tweeter"/>
                                                </a> &nbsp;&nbsp;
                                                <a href="' . SIGNATURE_EMAIL_INSTAGRAM_LINK . '">
                                                    <img src="' . URLROOT . '/public/images/ticket/' . SIGNATURE_EMAIL_INSTAGRAM_ICON . '" alt="Instagram"/>
                                                </a> &nbsp;&nbsp;
                                                <a href="' . SIGNATURE_EMAIL_LINKEDIN_LINK . '">
                                                    <img src="' . URLROOT . '/public/images/ticket/' . SIGNATURE_EMAIL_LINKEDIN_ICON . '" style="height: 40px;" alt="Linked-In"/>
                                                </a>
                                            </td>
                                            <td style=" width: 350.5pt; background: #EDEDED; padding: 3px 5.4pt 0cm 5.4pt; height: 4.1pt; font-family: \'Century Gothic\',sans-serif; color: black; vertical-align: top;">
                                                <span style="font-weight: bold;"> ' . (isset($_SESSION) && isset($_SESSION['connectedUser']) &&  $_SESSION['connectedUser'] ?
    $_SESSION['connectedUser']->civiliteContact . ' ' . $_SESSION['connectedUser']->prenomContact . ' ' . $_SESSION['connectedUser']->nomContact : '')  . '</span>
                                                <div style="padding-top: 8px; font-size: 17px;">' . SIGNATURE_EMAIL_SERVICE . '</div>
                                                <table style="width: 100%; margin-top: 5px;">
                                                    <tr>
                                                        <td style="vertical-align: middle;"><img src="' . URLROOT . '/public/images/ticket/' . SIGNATURE_EMAIL_PHONE_ICON . '" alt=""/><span style="color: red; font-weight: bold;"> &nbsp;&nbsp;:</span></td>
                                                        <td style="font-weight: bold; vertical-align: middle;">' . SIGNATURE_EMAIL_TEL . '</td>
                                                    </tr>
                                                    <tr>
                                                        <td style="vertical-align: middle; height: 10px;"></td>
                                                        <td style="vertical-align: middle;"></td>
                                                    </tr>
                                                    <tr>
                                                        <td style="vertical-align: middle;"><img src="' . URLROOT . '/public/images/ticket/' . SIGNATURE_EMAIL_EMAIL_ICON . '" alt=""/><span style="color: red; font-weight: bold;"> &nbsp;&nbsp;:</span></td>
                                                        <td style="vertical-align: middle;"><a style="text-decoration: none; color: blue;" href="mailto:' . SIGNATURE_EMAIL_CONTACT . '">' . SIGNATURE_EMAIL_CONTACT . '</td>
                                                    </tr>
                                                    <tr>
                                                        <td style="vertical-align: middle;"><img src="' . URLROOT . '/public/images/ticket/' . SIGNATURE_EMAIL_LOCATION_ICON . '" alt=""/><span style="color: red; font-weight: bold;"> &nbsp;&nbsp;:</span></td>
                                                        <td style="vertical-align: middle;">' . SIGNATURE_EMAIL_ADRESSE_POSTALE . '</td>
                                                    </tr>
                                                    <tr>
                                                        <td style="vertical-align: middle;"><img src="' . URLROOT . '/public/images/ticket/' . SIGNATURE_EMAIL_WEBSITE_ICON . '" alt=""/><span style="color: red; font-weight: bold;"> &nbsp;&nbsp;:</span></td>
                                                        <td style="vertical-align: middle;"><a style="text-decoration: none; color: blue;"  href="' . SIGNATURE_EMAIL_WEB_SITE . '">' . SIGNATURE_EMAIL_WEB_SITE . '</a></td>
                                                    </tr>
                                                </table>
                                            </td>
                                        </tr>
                                    </table>');
