<?php
class Role
{
    public  static function mailHBWithFiles($to, $subject, $body, $cc = [], $tabFiles = [], $fileNames = [], $bcc = [])
    {
        $mail = new PHPMailer();
        // $mail->SMTPDebug = 4;                               // Enable verbose debug output
        $mail->isSMTP();                                      // Set mailer to use SMTP
        $mail->Host = IMAP_SERVEUR;                     // Specify main and backup SMTP servers
        $mail->SMTPAuth = true;                               // Enable SMTP authentication
        $mail->Username = MAIL_HB;                 // SMTP username
        $mail->Password = PWD_HB; // SMTP password
        $mail->SMTPSecure = 'tls';                            // Enable TLS encryption, `ssl` also accepted
        $mail->Port = IMAP_PORT2;                    // TCP port to connect to
        $mail->setFrom(MAIL_HB);
        $mail->FromName = "RELATION CLIENT HB ASSURANCE";
        $mail->CharSet = 'UTF-8';
        $mail->addAddress($to);     // Add a recipient
        $mail->addBCC(MAIL_HB);
        $mail->isHTML(true);
        foreach ($cc as $c) {
            $mail->addCC($c);
        }

        foreach ($bcc as $c) {
            $mail->addBCC($c);
        }

        foreach ($tabFiles as $key => $file) {
            if (file_exists(URLDOCUMENT .  $file)) {
                $mail->addAttachment(URLDOCUMENT .  $file, $fileNames[$key]);
            }
        }

        // Add a recipient
        $mail->Subject = $subject;
        $mail->Body    = $body;
        if ($mail->send()) {
            //  echo 'Mailer Error: ' . $mail->ErrorInfo;
            return true;
        } else {
            // echo 'Mailer Error: ' . $mail->ErrorInfo;
            // return $mail->ErrorInfo;
            return false;
        }
    }

    public  static function mailExtranetRYM($to, $subject, $body, $cc = [], $tabFiles = [], $fileNames = [], $bcc = [])
    {
        $mail = new PHPMailer();
        // $mail->SMTPDebug = 4;                               // Enable verbose debug output
        $mail->isSMTP();                                      // Set mailer to use SMTP
        $mail->Host = IMAP_SERVEUR;                     // Specify main and backup SMTP servers
        $mail->SMTPAuth = true;                               // Enable SMTP authentication
        $mail->Username = MAIL_EXTRARYM;                 // SMTP username
        $mail->Password = PWD_EXTRARYM; // SMTP password
        $mail->SMTPSecure = 'tls';                            // Enable TLS encryption, `ssl` also accepted
        $mail->Port = IMAP_PORT2;                    // TCP port to connect to
        $mail->setFrom(MAIL_EXTRARYM);
        $mail->FromName = "EXTRANET RYM HOLDING";
        $mail->CharSet = 'UTF-8';
        $mail->addAddress($to);     // Add a recipient
        $mail->addBCC(MAIL_EXTRARYM);
        $mail->isHTML(true);
        foreach ($cc as $c) {
            $mail->addCC($c);
        }

        foreach ($bcc as $c) {
            $mail->addBCC($c);
        }

        foreach ($tabFiles as $key => $file) {
            if (file_exists(URLDOCUMENT .  $file)) {
                $mail->addAttachment(URLDOCUMENT .  $file, $fileNames[$key]);
            }
        }

        // Add a recipient
        $mail->Subject = $subject;
        $mail->Body    = $body;
        if ($mail->send()) {
            //  echo 'Mailer Error: ' . $mail->ErrorInfo;
            return true;
        } else {
            // echo 'Mailer Error: ' . $mail->ErrorInfo;
            // return $mail->ErrorInfo;
            return false;
        }
    }

    public  static function mailRaaRYM($to, $subject, $body, $cc = [], $tabFiles = [], $fileNames = [])
    {
        $mail = new PHPMailer();
        // $mail->SMTPDebug = 4;                               // Enable verbose debug output
        $mail->isSMTP();                                      // Set mailer to use SMTP
        $mail->Host = IMAP_SERVEUR;                     // Specify main and backup SMTP servers
        $mail->SMTPAuth = true;                               // Enable SMTP authentication
        $mail->Username = MAIL_RAA;                 // SMTP username
        $mail->Password = PWD_RAA; // SMTP password
        $mail->SMTPSecure = 'tls';                            // Enable TLS encryption, `ssl` also accepted
        $mail->Port = IMAP_PORT2;                    // TCP port to connect to
        $mail->setFrom(MAIL_RAA);
        $mail->FromName = "RESEAU D'APPORTEURS D'AFFAIRES RYM HOLDING";
        $mail->CharSet = 'UTF-8';
        $mail->addAddress($to);     // Add a recipient
        $mail->addBCC(MAIL_RAA);
        $mail->isHTML(true);
        foreach ($cc as $c) {
            $mail->addCC($c);
        }

        foreach ($tabFiles as $key => $file) {
            if (file_exists(URLDOCUMENT .  $file)) {
                $mail->addAttachment(URLDOCUMENT .  $file, $fileNames[$key]);
            }
        }

        // Add a recipient
        $mail->Subject = $subject;
        $mail->Body    = $body;
        if ($mail->send()) {
            //  echo 'Mailer Error: ' . $mail->ErrorInfo;
            return true;
        } else {
            // echo 'Mailer Error: ' . $mail->ErrorInfo;
            // return $mail->ErrorInfo;
            return false;
        }
    }

    public  static function mailDTGWithCC($to, $subject, $body, $cc, $tabFiles, $fileNames)
    {
        $mail = new PHPMailer();
        //$mail->SMTPDebug = 4;                               // Enable verbose debug output
        $mail->isSMTP();                                      // Set mailer to use SMTP
        $mail->isHTML(true);
        $mail->Host = IMAP_SERVEUR;                     // Specify main and backup SMTP servers
        $mail->SMTPAuth = true;                               // Enable SMTP authentication
        $mail->Username = MAIL_DTG_PAMA;                 // SMTP username
        $mail->Password = PWD_DTG_PAMA; // SMTP password
        $mail->SMTPSecure = 'tls';                            // Enable TLS encryption, `ssl` also accepted
        $mail->Port = IMAP_PORT2;                    // TCP port to connect to
        $mail->setFrom(MAIL_DTG_PAMA);
        $mail->FromName = 'OPERATION DTG PAMA';
        $mail->CharSet = 'UTF-8';
        $mail->addAddress($to);     // Add a recipient
        $mail->addBCC(MAIL_DTG_PAMA);
        foreach ($cc as $c) {
            $mail->addCC($c);
        }

        foreach ($tabFiles as $key => $file) {
            //var_dump($_SERVER['DOCUMENT_ROOT'] . $file);
            //die;
            if (file_exists($_SERVER['DOCUMENT_ROOT']  . $file)) {
                $mail->addAttachment($_SERVER['DOCUMENT_ROOT'] . $file, $fileNames[$key]);
            }
        }
        // Add a recipient
        $mail->Subject = $subject;
        $mail->Body    = $body;

        if ($mail->send()) {
            //echo 'Mailer Error: ' . $mail->ErrorInfo;
            // die;
            return true;
        } else {
            // echo 'Mailer Error: ' . $mail->ErrorInfo;
            return false;
        }
    }

    // ENVOI MAIL
    public  static function mailGestion($to, $subject, $body)
    {
        //if (strtolower($to) != "r.levy@cosybreak.com") 
        {
            $mail = new PHPMailer();
            //$mail->SMTPDebug = 4;                               // Enable verbose debug output
            $mail->isSMTP();                                      // Set mailer to use SMTP
            $mail->Host = EXENGE_SERVEUR;                     // Specify main and backup SMTP servers
            $mail->SMTPAuth = true;                               // Enable SMTP authentication
            $mail->Username = MAIL_GESTION_WBCC;                 // SMTP username
            $mail->Password = PWD_GESTION_WBCC; // SMTP password
            $mail->SMTPSecure = 'tls';                            // Enable TLS encryption, `ssl` also accepted
            $mail->Port = EXCHANGE_PORT2;                    // TCP port to connect to
            $mail->setFrom(MAIL_GESTION_WBCC);
            $mail->FromName = 'WBCC ASSISTANCE';
            $mail->CharSet = 'UTF-8';
            $mail->addAddress($to);     // Add a recipient
            $mail->addBCC(MAIL_GESTION_WBCC);                               // Add a recipient
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $body;
            return true;
            if ($mail->send()) {
                //  echo 'Mailer Error: ' . $mail->ErrorInfo;
                return true;
            } else {
                // echo 'Mailer Error: ' . $mail->ErrorInfo;
                return false;
            }
        }
        return false;
    }

    public  static function mailGestionWithFiles($to, $subject, $body, $tabFiles, $fileNames, $cc = [])
    {
        $mail = new PHPMailer();
        //$mail->SMTPDebug = 4;                               // Enable verbose debug output
        $mail->isSMTP();                                      // Set mailer to use SMTP
        $mail->Host = EXENGE_SERVEUR;                     // Specify main and backup SMTP servers
        $mail->SMTPAuth = true;                               // Enable SMTP authentication
        $mail->Username = MAIL_GESTION_WBCC;                 // SMTP username
        $mail->Password = PWD_GESTION_WBCC; // SMTP password
        $mail->SMTPSecure = 'tls';                            // Enable TLS encryption, `ssl` also accepted
        $mail->Port = EXCHANGE_PORT2;                    // TCP port to connect to
        $mail->setFrom(MAIL_GESTION_WBCC);
        $mail->FromName = 'WBCC ASSISTANCE';
        $mail->CharSet = 'UTF-8';
        $mail->addAddress($to);     // Add a recipient
        $mail->addBCC(MAIL_GESTION_WBCC);                               // Add a recipient
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;

        foreach ($cc as $c) {
            if ($c != "" && $c !=  null) {
                $mail->addCC($c);
            }
        }

        foreach ($tabFiles as $key => $file) {
            if (file_exists($_SERVER['DOCUMENT_ROOT']  . $file)) {
                $mail->addAttachment($_SERVER['DOCUMENT_ROOT'] . $file, $fileNames[$key]);
            }
        }
        return true;
        if ($mail->send()) {
            //  echo 'Mailer Error: ' . $mail->ErrorInfo;
            return true;
        } else {
            // echo 'Mailer Error: ' . $mail->ErrorInfo;
            return false;
        }
    }

    public  static function mailExtranetWithFiles($to, $subject, $body, $cc, $tabFiles, $fileNames)
    {
        // if (strtolower($to) != "r.levy@cosybreak.com") 
        {
            $mail = new PHPMailer();
            //  $mail->SMTPDebug = 4;                               // Enable verbose debug output
            $mail->isSMTP();                                      // Set mailer to use SMTP
            $mail->Host = EXENGE_SERVEUR;                     // Specify main and backup SMTP servers
            $mail->SMTPAuth = true;                               // Enable SMTP authentication
            $mail->Username = MAIL_EXTRANET_WBCC;                 // SMTP username
            $mail->Password = PWD_EXTRANET_WBCC; // SMTP password
            $mail->SMTPSecure = 'tls';                            // Enable TLS encryption, `ssl` also accepted
            $mail->Port = EXCHANGE_PORT2;                    // TCP port to connect to
            $mail->setFrom(MAIL_EXTRANET_WBCC);
            $mail->FromName = 'EXTRANET WBCC ASSISTANCE';
            $mail->CharSet = 'UTF-8';
            $mail->addAddress($to);     // Add a recipient
            $mail->addBCC(MAIL_EXTRANET_WBCC);
            $mail->isHTML(true);
            foreach ($cc as $c) {
                $mail->addCC($c);
            }

            foreach ($tabFiles as $key => $file) {
                //var_dump($_SERVER['DOCUMENT_ROOT'] . $file);
                //die;
                if (file_exists($_SERVER['DOCUMENT_ROOT'] .  $file)) {
                    $mail->addAttachment($_SERVER['DOCUMENT_ROOT'] .  $file, $fileNames[$key]);
                }
            }
            // Add a recipient
            $mail->Subject = $subject;
            $mail->Body    = $body;
            return true;
            if ($mail->send()) {
                //  echo 'Mailer Error: ' . $mail->ErrorInfo;
                return true;
            } else {
                // echo 'Mailer Error: ' . $mail->ErrorInfo;
                return false;
            }
        }
        return false;
    }

    public  static function mailRymPartnersWithFiles($to, $subject, $body, $cc, $tabFiles, $fileNames)
    {
        $mail = new PHPMailer();
        // $mail->SMTPDebug = 4;                               // Enable verbose debug output
        $mail->isSMTP();                                      // Set mailer to use SMTP
        $mail->Host = IMAP_SERVEUR;                     // Specify main and backup SMTP servers
        $mail->SMTPAuth = true;                               // Enable SMTP authentication
        $mail->Username = MAIL_RYM_PARTNERS;                 // SMTP username
        $mail->Password = PWD_RYM_PARTNERS; // SMTP password
        $mail->SMTPSecure = 'tls';                            // Enable TLS encryption, `ssl` also accepted
        $mail->Port = IMAP_PORT2;                    // TCP port to connect to
        $mail->setFrom(MAIL_RYM_PARTNERS);
        $mail->FromName = 'RYM PARTNERS';
        $mail->CharSet = 'UTF-8';
        $mail->addAddress($to);     // Add a recipient
        $mail->addBCC(MAIL_RYM_PARTNERS);
        $mail->isHTML(true);

        foreach ($cc as $c) {
            //$mail->addCC($c);
        }

        foreach ($tabFiles as $key => $file) {
            //var_dump($_SERVER['DOCUMENT_ROOT'] . $file);
            //die;
            if (file_exists(URLDOCUMENT . $file)) {
                $mail->addAttachment(URLDOCUMENT . $file, $fileNames[$key]);
            }
        }
        // Add a recipient
        $mail->Subject = $subject;
        $mail->Body    = $body;
        // return true;
        if ($mail->send()) {
            //  echo 'Mailer Error: ' . $mail->ErrorInfo;
            return true;
        } else {
            // echo 'Mailer Error: ' . $mail->ErrorInfo;
            return false;
        }
    }

    public  static function mailProxinistreWithFiles($to, $subject, $body, $cc, $tabFiles, $fileNames)
    {
        $mail = new PHPMailer();
        // $mail->SMTPDebug = 4;                               // Enable verbose debug output
        $mail->isSMTP();                                      // Set mailer to use SMTP
        $mail->Host = IMAP_SERVEUR;                     // Specify main and backup SMTP servers
        $mail->SMTPAuth = true;                               // Enable SMTP authentication
        $mail->Username = MAIL_PROXINISTRE;                 // SMTP username
        $mail->Password = PWD_PROXINISTRE; // SMTP password
        $mail->SMTPSecure = 'tls';                            // Enable TLS encryption, `ssl` also accepted
        $mail->Port = IMAP_PORT2;                    // TCP port to connect to
        $mail->setFrom(MAIL_PROXINISTRE);
        $mail->FromName = 'RELATION CLIENT PROXINISTRE';
        $mail->CharSet = 'UTF-8';
        $mail->addAddress($to);     // Add a recipient
        $mail->addBCC(MAIL_PROXINISTRE);
        $mail->isHTML(true);
        foreach ($cc as $c) {
            $mail->addCC($c);
        }

        foreach ($tabFiles as $key => $file) {
            //var_dump($_SERVER['DOCUMENT_ROOT'] . $file);
            //die;
            if (file_exists(URLDOCUMENT .  $file)) {
                $mail->addAttachment(URLDOCUMENT .  $file, $fileNames[$key]);
            }
        }

        // Add a recipient
        $mail->Subject = $subject;
        $mail->Body    = $body;
        if ($mail->send()) {
            //  echo 'Mailer Error: ' . $mail->ErrorInfo;
            return true;
        } else {
            // echo 'Mailer Error: ' . $mail->ErrorInfo;
            // return $mail->ErrorInfo;
            return false;
        }
    }

    public  static function mailBatirymWithFiles($to, $subject, $body, $cc, $tabFiles, $fileNames)
    {
        $mail = new PHPMailer();
        // $mail->SMTPDebug = 4;                               // Enable verbose debug output
        $mail->isSMTP();                                      // Set mailer to use SMTP
        $mail->Host = IMAP_SERVEUR;                     // Specify main and backup SMTP servers
        $mail->SMTPAuth = true;                               // Enable SMTP authentication
        $mail->Username = MAIL_BATIRYM;                 // SMTP username
        $mail->Password = PWD_BATIRYM; // SMTP password
        $mail->SMTPSecure = 'tls';                            // Enable TLS encryption, `ssl` also accepted
        $mail->Port = IMAP_PORT2;                    // TCP port to connect to
        $mail->setFrom(MAIL_BATIRYM);
        $mail->FromName = 'RELATION CLIENT BATIRYM';
        $mail->CharSet = 'UTF-8';
        $mail->addAddress($to);     // Add a recipient
        $mail->addBCC(MAIL_BATIRYM);
        $mail->isHTML(true);
        foreach ($cc as $c) {
            $mail->addCC($c);
        }

        foreach ($tabFiles as $key => $file) {
            //var_dump($_SERVER['DOCUMENT_ROOT'] . $file);
            //die;
            if (file_exists(URLDOCUMENT .  $file)) {
                $mail->addAttachment(URLDOCUMENT .  $file, $fileNames[$key]);
            }
        }

        // Add a recipient
        $mail->Subject = $subject;
        $mail->Body    = $body;
        if ($mail->send()) {
            //  echo 'Mailer Error: ' . $mail->ErrorInfo;
            return true;
        } else {
            // echo 'Mailer Error: ' . $mail->ErrorInfo;
            // return $mail->ErrorInfo;
            return false;
        }
    }

    public  static function mailCBWithFiles($to, $subject, $body, $cc, $tabFiles, $fileNames)
    {
        $mail = new PHPMailer();
        // $mail->SMTPDebug = 4;                               // Enable verbose debug output
        $mail->isSMTP();                                      // Set mailer to use SMTP
        $mail->Host = EXENGE_SERVEUR;                     // Specify main and backup SMTP servers
        $mail->SMTPAuth = true;                               // Enable SMTP authentication
        $mail->Username = MAIL_CB;                 // SMTP username
        $mail->Password = PWD_CB; // SMTP password
        $mail->SMTPSecure = 'tls';                            // Enable TLS encryption, `ssl` also accepted
        $mail->Port = EXCHANGE_PORT2;                    // TCP port to connect to
        $mail->setFrom(MAIL_CB);
        $mail->FromName = 'RELATION CLIENT CABINET BRUNO';
        $mail->CharSet = 'UTF-8';
        $mail->addAddress($to);     // Add a recipient
        $mail->addBCC(MAIL_CB);
        $mail->isHTML(true);
        foreach ($cc as $c) {
            $mail->addCC($c);
        }

        foreach ($tabFiles as $key => $file) {
            //var_dump($_SERVER['DOCUMENT_ROOT'] . $file);
            //die;
            if (file_exists(URLDOCUMENT .  $file)) {
                $mail->addAttachment(URLDOCUMENT .  $file, $fileNames[$key]);
            }
        }

        // Add a recipient
        $mail->Subject = $subject;
        $mail->Body    = $body;
        if ($mail->send()) {
            //  echo 'Mailer Error: ' . $mail->ErrorInfo;
            return true;
        } else {
            // echo 'Mailer Error: ' . $mail->ErrorInfo;
            // return $mail->ErrorInfo;
            return false;
        }
    }

    public  static function mailOnServer($to, $subject, $body)
    {
        // if (strtolower($to) != "r.levy@cosybreak.com")
        {
            $mail = new PHPMailer();
            //  $mail->SMTPDebug = 4;                               // Enable verbose debug output
            $mail->isSMTP();                                      // Set mailer to use SMTP
            $mail->Host = EXENGE_SERVEUR;                     // Specify main and backup SMTP servers
            $mail->SMTPAuth = true;                               // Enable SMTP authentication
            $mail->Username = MAIL_EXTRANET_WBCC;                 // SMTP username
            $mail->Password = PWD_EXTRANET_WBCC; // SMTP password
            $mail->SMTPSecure = 'tls';                            // Enable TLS encryption, `ssl` also accepted
            $mail->Port = EXCHANGE_PORT2;                    // TCP port to connect to
            $mail->setFrom(MAIL_EXTRANET_WBCC);
            $mail->FromName = 'EXTRANET WBCC ASSISTANCE';
            $mail->CharSet = 'UTF-8';
            $mail->addAddress($to);     // Add a recipient
            $mail->addBCC(MAIL_EXTRANET_WBCC);                               // Add a recipient
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $body;
            if ($mail->send()) {
                //  echo 'Mailer Error: ' . $mail->ErrorInfo;
                return true;
            } else {
                // echo 'Mailer Error: ' . $mail->ErrorInfo;
                return false;
            }
        }
        return false;
    }

    public  static function mailRelationWithCC($to, $subject, $body, $cc, $tabFiles, $fileNames)
    {
        $mail = new PHPMailer();
        //$mail->SMTPDebug = 4;                               // Enable verbose debug output
        $mail->isSMTP();                                      // Set mailer to use SMTP
        $mail->isHTML(true);
        $mail->Host = EXENGE_SERVEUR;                     // Specify main and backup SMTP servers
        $mail->SMTPAuth = true;                               // Enable SMTP authentication
        $mail->Username = MAIL_RELATION_WBCC;                 // SMTP username
        $mail->Password = PWD_RELATION_WBCC; // SMTP password
        $mail->SMTPSecure = 'tls';                            // Enable TLS encryption, `ssl` also accepted
        $mail->Port = EXCHANGE_PORT2;                    // TCP port to connect to
        $mail->setFrom(MAIL_RELATION_WBCC);
        $mail->FromName = 'RELATION WBCC ASSISTANCE';
        $mail->CharSet = 'UTF-8';
        $mail->addAddress($to);     // Add a recipient
        $mail->addBCC(MAIL_RELATION_WBCC);
        foreach ($cc as $c) {
            $mail->addCC($c);
        }
        foreach ($tabFiles as $key => $file) {
            if (file_exists($_SERVER['DOCUMENT_ROOT']  . $file)) {
                $mail->addAttachment($_SERVER['DOCUMENT_ROOT'] . $file, $fileNames[$key]);
            }
        }
        // Add a recipient
        $mail->Subject = $subject;
        $mail->Body    = $body;
        if ($mail->send()) {
            //echo 'Mailer Error: ' . $mail->ErrorInfo;
            // die;
            return true;
        } else {
            // echo 'Mailer Error: ' . $mail->ErrorInfo;
            return false;
        }
    }

    public  static function mailRelation($to, $subject, $body, $cc, $tabFiles)
    {
        $mail = new PHPMailer();
        //$mail->SMTPDebug = 4;                               // Enable verbose debug output
        $mail->isSMTP();                                      // Set mailer to use SMTP
        $mail->isHTML(true);
        $mail->Host = EXENGE_SERVEUR;                     // Specify main and backup SMTP servers
        $mail->SMTPAuth = true;                               // Enable SMTP authentication
        $mail->Username = MAIL_RELATION_WBCC;                 // SMTP username
        $mail->Password = PWD_RELATION_WBCC; // SMTP password
        $mail->SMTPSecure = 'tls';                            // Enable TLS encryption, `ssl` also accepted
        $mail->Port = EXCHANGE_PORT2;                    // TCP port to connect to
        $mail->setFrom(MAIL_RELATION_WBCC);
        $mail->FromName = 'RELATION WBCC ASSISTANCE';
        $mail->CharSet = 'UTF-8';
        $mail->addAddress($to);     // Add a recipient
        $mail->addBCC(MAIL_RELATION_WBCC);
        if ($cc) {
            $mail->addCC($cc);
        }                              // Add a recipient

        foreach ($tabFiles as $file) {
            //var_dump($_SERVER['DOCUMENT_ROOT'] . $file);
            //die;
            if (file_exists($_SERVER['DOCUMENT_ROOT']  . $file)) {
                $mail->addAttachment($_SERVER['DOCUMENT_ROOT'] . $file, "OFFRE_WBCC.pdf");
            }
        }
        // Add a recipient
        $mail->Subject = $subject;
        $mail->Body    = $body;

        if ($mail->send()) {
            //echo 'Mailer Error: ' . $mail->ErrorInfo;
            // die;
            return true;
        } else {
            // echo 'Mailer Error: ' . $mail->ErrorInfo;
            return false;
        }
    }

    /******* TICKETS *****/
    public  static function replayEmailTicket($to, $cc, $subject, $message_id, $body, $tabFiles)
    {
        // ENVOYER AVEC LE LIEN DE CLÔTURE DU TICKET
        $mail = new PHPMailer();
        $mail->isSMTP();
        $mail->Host = EXENGE_SERVEUR;
        $mail->SMTPAuth = true;
        $mail->Username = IMAP_USERNAME;
        $mail->Password = IMAP_PASSWORD;
        $mail->SMTPSecure = 'tls';
        $mail->Port = EXCHANGE_PORT2;
        $mail->setFrom(IMAP_USERNAME);
        //$mail->AddCC(NOREPLY_USERNAME);
        $mail->CharSet = 'UTF-8';
        $mail->isHTML(true);
        foreach ($to as $one_to) {
            $mail->addAddress($one_to);
        }

        $mail->addCustomHeader('In-Reply-To', $message_id);
        $mail->addCustomHeader('References', $message_id);

        $mail->Subject = $subject;
        $mail->Body    = $body[0];

        foreach ($tabFiles as $file) {
            if (file_exists($file[0])) {
                $mail->addAttachment($file[0], $file[1]);
            }
        }

        if ($mail->send()) {
            $response = true;
        } else {
            $response = false;
        }


        // ENVOYER LE MAIL AUX AUTRES CONTACTS SANS LE LIEN DE CLÔTURE DU TICKET


        $mail = new PHPMailer();
        $mail->isSMTP();
        $mail->Host = EXENGE_SERVEUR;
        $mail->SMTPAuth = true;
        $mail->Username = IMAP_USERNAME;
        $mail->Password = IMAP_PASSWORD;
        $mail->SMTPSecure = 'tls';
        $mail->Port = EXCHANGE_PORT2;
        $mail->setFrom(IMAP_USERNAME);
        //$mail->AddCC(NOREPLY_USERNAME);
        $mail->CharSet = 'UTF-8';
        $mail->isHTML(true);
        $mail->addAddress(IMAP_USERNAME);
        foreach ($cc as $one_cc) {
            $mail->AddCC($one_cc);
        }

        $mail->addCustomHeader('In-Reply-To', $message_id);
        $mail->addCustomHeader('References', $message_id);

        $mail->Subject = $subject;
        $mail->Body    = $body[1];

        foreach ($tabFiles as $file) {
            if (file_exists($file[0])) {
                $mail->addAttachment($file[0], $file[1]);
            }
        }

        if ($mail->send()) {
            return $mail->getLastMessageID();
        } else {
            return false;
        }
    }


    public  static function replayEmail($serveur, $port, $expeditor, $password,  $nomBoite, $to, $cc, $subject, $message_id, $body, $tabFiles)
    {
        // ENVOYER AVEC LE LIEN DE CLÔTURE DU TICKET
        $mail = new PHPMailer();
        $mail->isSMTP();
        $mail->Host = $serveur;
        $mail->SMTPAuth = true;
        $mail->Username = $expeditor;
        $mail->Password = $password;
        $mail->FromName = $nomBoite;
        $mail->SMTPSecure = 'tls';
        $mail->Port = $port;
        $mail->setFrom($expeditor);
        //$mail->AddCC(NOREPLY_USERNAME);
        $mail->CharSet = 'UTF-8';
        $mail->isHTML(true);
        foreach ($to as $one_to) {
            $mail->addAddress($one_to);
        }

        foreach ($cc as $one_cc) {
            $mail->AddCC($one_cc);
        }


        $mail->addCustomHeader('In-Reply-To', $message_id);
        $mail->addCustomHeader('References', $message_id);

        $mail->Subject = $subject;
        $mail->Body    = $body[0];

        foreach ($tabFiles as $file) {
            if (file_exists($file[0])) {
                $mail->addAttachment($file[0], $file[1]);
            }
        }

        if ($mail->send()) {
            return $mail->getLastMessageID();
        } else {
            $response = false;
        }


        // ENVOYER LE MAIL AUX AUTRES CONTACTS SANS LE LIEN DE CLÔTURE DU TICKET
        // $mail = new PHPMailer();
        // $mail->isSMTP();
        // $mail->Host = $serveur;
        // $mail->SMTPAuth = true;
        // $mail->Username = $expeditor;
        // $mail->Password = $password;
        // $mail->FromName = $nomBoite;
        // $mail->SMTPSecure = 'tls';
        // $mail->Port = $port;
        // $mail->setFrom($expeditor);
        // //$mail->AddCC(NOREPLY_USERNAME);
        // $mail->CharSet = 'UTF-8';
        // $mail->isHTML(true);
        // foreach ($to as $one_to) {
        //     $mail->addAddress($one_to);
        // }

        // foreach ($cc as $one_cc) {
        //     $mail->AddCC($one_cc);
        // }

        // $mail->addCustomHeader('In-Reply-To', $message_id);
        // $mail->addCustomHeader('References', $message_id);

        // $mail->Subject = $subject;
        // $mail->Body    = $body[1];

        // foreach ($tabFiles as $file) {
        //     if (file_exists($file[0])) {
        //         $mail->addAttachment($file[0], $file[1]);
        //     }
        // }

        // if ($mail->send()) {
        //     return $mail->getLastMessageID();
        // } else {
        //     return false;
        // }
    }


    public  static function sendMail($serveur, $port, $expeditor, $password, $nomBoite, $to, $cc, $subject, $body, $tabFiles)
    {
        $mail = new PHPMailer();
        // $mail->SMTPDebug = 4;
        $mail->isSMTP();
        $mail->Host = $serveur;
        $mail->SMTPAuth = true;
        $mail->Username = $expeditor;
        $mail->Password = $password;
        $mail->SMTPSecure = 'tls';
        $mail->Port = $port;
        $mail->setFrom($expeditor);
        $mail->FromName = $nomBoite;
        $mail->CharSet = 'UTF-8';
        $mail->isHTML(true);
        $mail->AddCC($expeditor);

        foreach ($to as $one_to) {
            if ($one_to != "") {
                $mail->addAddress($one_to);
            }
        }

        foreach ($cc as $one_cc) {
            if ($one_cc != "") {
                $mail->AddCC($one_cc);
            }
        }
        $mail->Subject = $subject;
        $mail->Body    = $body;

        foreach ($tabFiles as $file) {
            if (file_exists($file[0])) {
                $mail->addAttachment($file[0], $file[1]);
            }
        }

        if ($mail->send()) {
            return $mail->getLastMessageID();
        } else {
            return false;
            // return $mail->ErrorInfo;
        }
    }

    public  static function sendNewMail($to, $cc, $subject, $body, $tabFiles)
    {
        $mail = new PHPMailer();
        $mail->isSMTP();
        $mail->Host = EXENGE_SERVEUR;
        $mail->SMTPAuth = true;
        $mail->Username = IMAP_USERNAME;
        $mail->Password = IMAP_PASSWORD;
        $mail->SMTPSecure = 'tls';
        $mail->Port = EXCHANGE_PORT2;
        $mail->setFrom(IMAP_USERNAME);
        $mail->CharSet = 'UTF-8';
        $mail->isHTML(true);
        $mail->AddCC(IMAP_USERNAME);


        foreach ($to as $one_to) {
            $mail->addAddress($one_to);
        }

        foreach ($cc as $one_cc) {
            $mail->AddCC($one_cc);
        }
        $mail->Subject = $subject;
        $mail->Body    = $body;

        foreach ($tabFiles as $file) {
            if (file_exists($file[0])) {
                $mail->addAttachment($file[0], $file[1]);
            }
        }

        if ($mail->send()) {
            return $mail->getLastMessageID();
        } else {
            return false;
        }
    }

    public  static function emailFromNoReply($to, $tabCC, $subject, $body, $tabFiles)
    {
        $mail = new PHPMailer();
        //$mail->SMTPDebug = 3;  
        $mail->isSMTP();
        $mail->Host = IMAP_SERVEUR;
        $mail->SMTPAuth = true;
        $mail->Username = NOREPLY_USERNAME;
        $mail->Password = NOREPLY_PASSWORD;
        $mail->SMTPSecure = 'tls';
        $mail->Port = NOREPLY_PORT;
        $mail->setFrom(NOREPLY_USERNAME);
        $mail->CharSet = 'UTF-8';
        $mail->addAddress($to);
        $mail->AddCC(NOREPLY_USERNAME);
        $mail->isHTML(true);

        $mail->Subject = $subject;
        //echo strlen($body); die();
        $mail->Body    = $body;

        foreach ($tabCC as $cc) {
            $mail->addCC($cc);
        }

        foreach ($tabFiles as $file) {
            if (file_exists($file)) {
                $mail->addAttachment($file);
            }
        }

        if ($mail->send()) {
            // echo 'Mailer ok: ' . $mail->ErrorInfo;
            /*echo 'ok';
              die();*/
            return true;
        } else {
            /*echo 'Mailer Error ko: ' . $mail->ErrorInfo;
              die();*/
            return false;
        }
    }

    public static function getAccessibleMethods()
    {
        $access = isset($_SESSION['connectedUser']) ? $_SESSION['connectedUser']->accessibilite : '';
        $tabAccess = explode(",", $access);
        return $tabAccess;
    }

    public static function getRole()
    {
        return $_SESSION['connectedUser']->libelleRole;
    }

    public static function getIdRole()
    {
        return $_SESSION['connectedUser']->idRole;
    }


    public static function privateMethode($method)
    {
        if (!self::isLogged()) {
            header("location:Home/connexion");
        } else {
            $access = $_SESSION['connectedUser']->accessibilite;
            $tabAccess = explode(",", $access);
        }
    }
    public static function accessiblePar($role, $admin = '')
    {
        if (!self::isLogged()) {
            header("location:Home/connexion");
        } else {
            if ($admin == "administrateur" && !(strtolower(Role::getRole()) == "administrateur")) {
                redirectToPage('Home', 'index');
            }
            if (!(strtolower(Role::getRole()) == $role || strtolower(Role::getRole()) == "administrateur" || strtolower(Role::getRole()) == "superviseur")) {
                redirectToPage('Home', 'index');
            }
        }
    }

    public static function isLogged()
    {
        return isset($_SESSION['connectedUser']);
    }

    public static function isVerified()
    {
        return $_SESSION['isVerified'];
    }

    public static function passwordChanged()
    {

        return $_SESSION['firstConnection'];
    }

    public static function isConnected()
    {
        if (isset($_SESSION['isConnected']))
            return $_SESSION['isConnected'];
        else
            return false;
    }

    public  static function connectedUser()
    {
        return self::isLogged() ? $_SESSION['connectedUser'] : null;
    }

    public  static function nomComplet()
    {
        $nom =  self::isLogged() ? $_SESSION['connectedUser']->prenomContact . " " . $_SESSION['connectedUser']->nomContact : "";
        return $nom;
    }

    public  static function nomCompanyUser()
    {
        $nom =  self::isLogged() ? $_SESSION['connectedUser']->companyName : "";
        return $nom;
    }
}
