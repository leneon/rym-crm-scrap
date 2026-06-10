<?php

/**
 * Created by PhpStorm.
 * User: The Customer
 * Date: 11/12/2019
 * Time: 5:23 PM
 */
date_default_timezone_set('Europe/Paris');
// require_once "Immeuble.php";
require_once 'ContactGroup.php';
require_once 'CompanyGroup.php';

class Ticket extends Model
{
    private $table_ticket = "wbccgroup_ticket";
    private $table_contact = "wbccgroup_contact";
    private $table_contactUser = "wbcc_contact";
    private $table_company = "wbccgroup_company";
    private $table_activity = "wbccgroup_activity";
    private $table_ticket_programme = "wbccgroup_ticket_programme";
    private $table_ticket_contact_spamed = "wbccgroup_ticket_contact_spamed";
    private $table_utilisateur = "wbcc_utilisateur";
    private $table_boite_sms = "wbccgroup_boite_sms";
    private $table_ticket_email_svg = "wbccgroup_ticket_email_svg";
    private $table_ticket_sms_svg = "wbccgroup_ticket_sms_svg";
    private $table_ticket_whatsapp_svg = "wbccgroup_ticket_whatsapp_svg";
    private $table_boite_mail = "wbccgroup_boite_mail";
    private $table_boite_whatsapp = "wbccgroup_boite_whatsapp";
    private $table_boite_whatsapp_contact = "wbccgroup_boite_whatsapp_contact";
    private $table_document = "wbccgroup_document";
    private $table_boite_mail_contact = "wbccgroup_boite_mail_contact";
    private $table_site = "wbcc_site";
    private $table_opportunity_document = "wbcc_opportunity_document";
    private $table_opportunity = "wbcc_opportunity";
    private $table_boite_sms_contact = "wbccgroup_boite_sms_contact";

    public function getTicketBayEmailId($EmailId)
    {
        $sql = "  SELECT a.*, b.idTicket as idParent, 
                b.numero as numeroParent
                FROM $this->table_ticket a 
                LEFT OUTER JOIN $this->table_ticket b ON(a.idTicketF=b.idTicket)
                WHERE a.EmailId='$EmailId'";
        // echo $sql; die();
        $this->db->query($sql);
        $result = $this->db->single();
        return $result;
    }

    public function getTicketBaySmsId($smsId)
    {
        $sql = "  SELECT a.*, b.idTicket as idParent, 
                b.numero as numeroParent
                FROM $this->table_ticket a 
                LEFT OUTER JOIN $this->table_ticket b ON(a.idTicketF=b.idTicket)
                WHERE a.SmsId ='$smsId'";
        // echo $sql; die();
        $this->db->query($sql);
        $result = $this->db->single();
        return $result;
    }

    public function getTicketBayWhatsappMessageId($WhatsappMessageId)
    {
        $sql = "  SELECT a.*, b.idTicket as idParent, 
                b.numero as numeroParent
                FROM $this->table_ticket a 
                LEFT OUTER JOIN $this->table_ticket b ON(a.idTicketF=b.idTicket)
                WHERE a.WhatsappMessageId='$WhatsappMessageId'";
        // echo $sql; die();
        $this->db->query($sql);
        $result = $this->db->single();
        return $result;
    }

    /**
     * Récupère le ticket lié à une activité email spécifique
     */
    public function getTicketByActivityEmailId($idActivity)
    {
        $sql = "SELECT gt.*, b.idTicket as idParent, 
                b.numero as numeroParent,  l.idContact as idContactAffec, 
                l.nom as nomAffect, l.prenom as prenomAffect, m.prenom as prenomAuteurDemandeCloture, m.nom as nomAuteurDemandeCloture
                FROM $this->table_ticket AS gt
                LEFT OUTER JOIN $this->table_ticket b ON(gt.idTicketF=b.idTicket)
                LEFT OUTER JOIN $this->table_contact l ON(gt.idContactAffectF=l.idContact)
                LEFT OUTER JOIN $this->table_contact m ON(gt.idAuteurDemandeCloture=m.idContact)
                JOIN $this->table_ticket_email_svg  AS gtes 
                    ON gtes.messageID LIKE CONCAT('%', gt.EmailId, '%')
                JOIN $this->table_activity AS ga 
                    ON ga.idTicketEmailSvgF = gtes.idTicketEmailSvg
                WHERE ga.idActivity = :idActivity";

        $this->db->query($sql);
        $this->db->bind(':idActivity', $idActivity);
        $result = $this->db->single();
        return $result;
    }

    /**
     * Récupère le ticket lié à une activité email spécifique
     */
    public function getTicketByActivitySmsId($idActivity)
    {
        $sql = "SELECT gt.*, b.idTicket as idParent, 
                b.numero as numeroParent,  l.idContact as idContactAffec, 
                l.nom as nomAffect, l.prenom as prenomAffect, m.prenom as prenomAuteurDemandeCloture, m.nom as nomAuteurDemandeCloture
                FROM $this->table_ticket AS gt
                LEFT OUTER JOIN $this->table_ticket b ON(gt.idTicketF=b.idTicket)
                LEFT OUTER JOIN $this->table_contact l ON(gt.idContactAffectF=l.idContact)
                LEFT OUTER JOIN $this->table_contact m ON(gt.idAuteurDemandeCloture=m.idContact)
                FROM $this->table_ticket AS gt
                JOIN $this->table_ticket_sms_svg AS gtes 
                    ON gtes.messageID LIKE CONCAT('%', gt.SmsId, '%')
                JOIN $this->table_activity AS ga 
                    ON ga.idTicketSmsSvgF = gtes.idTicketSmsSvg
                WHERE ga.idActivity = :idActivity";

        $this->db->query($sql);
        $this->db->bind(':idActivity', $idActivity);
        $result = $this->db->single();
        return $result;
    }

    /**
     * Récupère le ticket lié à une activité email spécifique
     */
    public function getTicketByActivityWhatsappId($idActivity)
    {
        $sql = "SELECT gt.*, b.idTicket as idParent, 
                b.numero as numeroParent,  l.idContact as idContactAffec, 
                l.nom as nomAffect, l.prenom as prenomAffect, m.prenom as prenomAuteurDemandeCloture, m.nom as nomAuteurDemandeCloture
                FROM $this->table_ticket AS gt
                LEFT OUTER JOIN $this->table_ticket b ON(gt.idTicketF=b.idTicket)
                LEFT OUTER JOIN $this->table_contact l ON(gt.idContactAffectF=l.idContact)
                LEFT OUTER JOIN $this->table_contact m ON(gt.idAuteurDemandeCloture=m.idContact)
                FROM $this->table_ticket AS gt
                JOIN $this->table_ticket_whatsapp_svg AS gtes 
                    ON gtes.messageID LIKE CONCAT('%', gt.WhatsappMessageId, '%')
                JOIN $this->table_activity AS ga 
                    ON ga.idTicketWhatsappSvgF = gtes.idTicketWhatsappSvg
                WHERE ga.idActivity = :idActivity";

        $this->db->query($sql);
        $this->db->bind(':idActivity', $idActivity);
        $result = $this->db->single();
        return $result;
    }

    public function createTicket(
        $type,
        $numeroTicket,
        $numero,
        $intitule,
        $priorite,
        $statut,
        $categorie,
        $commentaire,
        $DateReceivedEmail,
        $DateDebut,
        $DateFin,
        $DateReelDebut,
        $DateCreation,
        $DateCloture,
        $dateMAJ,
        $auteurCreation,
        $numeroAuteurCreation,
        $auteurCloture,
        $idAuteurCloture,
        $idTicketF,
        $numeroTicketF,
        $visibilite,
        $EmailId,
        $EmailSender,
        $idOpportunityF,
        $idBoiteMailFk,
    ) {
        /* Récupérer les employé encharge durant cette période */
        if (explode(' ', $DateCreation)[1] > '18:00:00') {
            // date prochain
            $dateDebutProg = explode(' ', $DateCreation)[0] . ' 18:00:01';
            $timestamp = strtotime($dateDebutProg);
            $timestamp_future = $timestamp + (24 * 60 * 60) - 1;
            $dateFinProg = date('Y-m-d H:i:s', $timestamp_future);
            $programme = $this->findLineProgramme($dateDebutProg, $dateFinProg);
            $sousJascentPrincipal = !empty($programme) ? $programme->employePrincipal : null;
            $sousJascentScondaire = !empty($programme) ? $programme->employeSecondaire : null;
        } else {
            // cette date
            $dateFinProg = explode(' ', $DateCreation)[0] . ' 18:00:00';
            $timestamp = strtotime($dateFinProg);
            $timestamp_passe = $timestamp - (24 * 60 * 60) + 1;
            $dateDebutProg = date('Y-m-d H:i:s', $timestamp_passe);
            $programme = $this->findLineProgramme($dateDebutProg, $dateFinProg);
            $sousJascentPrincipal = !empty($programme) ? $programme->employePrincipal : null;
            $sousJascentScondaire = !empty($programme) ? $programme->employeSecondaire : null;
        }

        /* Fin récupération */
        $sql = "INSERT INTO $this->table_ticket(
            numeroTicket,
            numero,
            intitule,
            priorite,
            statut,
            categorie,
            commentaire,
            DateReceivedEmail,
            DateDebut,
            DateFin,
            DateReelDebut,
            DateCreation,
            DateCloture,
            dateMAJ,
            auteurCreation,
            numeroAuteurCreation,
            auteurCloture,
            idAuteurCloture,
            idTicketF,
            numeroTicketF,
            visibilite,
            EmailId,
            EmailSender,
            sousJascentPrincipal,
            sousJascentScondaire,
            idOpportunityF,
            idBoiteMailFk,
            type
            )
        VALUES (
            :numeroTicket,
            :numero,
            :intitule,
            :priorite,
            :statut,
            :categorie,
            :commentaire,
            :DateReceivedEmail,
            :DateDebut,
            :DateFin,
            :DateReelDebut,
            :DateCreation,
            :DateCloture,
            :dateMAJ,
            :auteurCreation,
            :numeroAuteurCreation,
            :auteurCloture,
            :idAuteurCloture,
            :idTicketF,
            :numeroTicketF,
            :visibilite,
            :EmailId,
            :EmailSender,
            :sousJascentPrincipal,
            :sousJascentScondaire,
            :idOpportunityF,
            :idBoiteMailFk,
            :type
            )";
        $this->db->query($sql);

        $this->db->bind('type', $type, null);
        $this->db->bind('numeroTicket', $numeroTicket, null);
        $this->db->bind('numero', $numero, null);
        $this->db->bind('intitule', $intitule, null);
        $this->db->bind('priorite', $priorite, null);
        $this->db->bind('statut', $statut, null);
        $this->db->bind('categorie', $categorie, null);
        $this->db->bind('commentaire', $commentaire, null);
        $this->db->bind('DateReceivedEmail', $DateReceivedEmail, null);
        $this->db->bind('DateDebut', $DateDebut, null);
        $this->db->bind('DateFin', $DateFin, null);
        $this->db->bind('DateReelDebut', $DateReelDebut, null);
        $this->db->bind('DateCreation', $DateCreation, null);
        $this->db->bind('DateCloture', $DateCloture, null);
        $this->db->bind('dateMAJ', $dateMAJ, null);
        $this->db->bind('auteurCreation', $auteurCreation, null);
        $this->db->bind('numeroAuteurCreation', $numeroAuteurCreation, null);
        $this->db->bind('auteurCloture', $auteurCloture, null);
        $this->db->bind('idAuteurCloture', $idAuteurCloture, null);
        $this->db->bind('idTicketF', $idTicketF, null);
        $this->db->bind('numeroTicketF', $numeroTicketF, null);
        $this->db->bind('visibilite', $visibilite, null);
        $this->db->bind('EmailId', $EmailId, null);
        $this->db->bind('EmailSender', str_replace('&&slash&&', "'", $EmailSender), null);
        $this->db->bind('sousJascentPrincipal', $sousJascentPrincipal, null);
        $this->db->bind('sousJascentScondaire', $sousJascentScondaire, null);
        $this->db->bind('idOpportunityF', $idOpportunityF, null);
        $this->db->bind('idBoiteMailFk', $idBoiteMailFk, null);

        $this->db->execute();

        $idTicket = $this->getTicketBayEmailId($EmailId)->idTicket;

        // LINK COMPANY OR CONTACT
        $destinataires = explode(';', $EmailSender);
        foreach ($destinataires as $key => $value) {
            if ($value != '') {
                $contact = findItemByColumn("$this->table_contact", 'email', $value);
                $company = findItemByColumn("$this->table_company", 'email', $value);
                if ($contact) {
                    $contactModel = new ContactGroup();
                    $contactModel->linkContactToTicket($contact->idContact, null, $idTicket);
                }

                if ($company) {
                    $contactModel = new CompanyGroup();
                    $contactModel->linkCompanyToTicket($company->idCompany, null, $idTicket);
                }
            }
        }

        if ($categorie == 1) {
            $api_url = URLROOT . '/public/json/ticket/Cron_Email.php?action=notifEmailReceved&idTicket=' . $idTicket;
            file_get_contents($api_url);
            return $idTicket;
        } else {
            return $idTicket;
        }
    }

    public function createTicketWhatsapp(
        $type,
        $numeroTicket,
        $numero,
        $intitule,
        $priorite,
        $statut,
        $categorie,
        $commentaire,
        $DateReceivedWhatsapp,
        $DateDebut,
        $DateFin,
        $DateReelDebut,
        $DateCreation,
        $DateCloture,
        $dateMAJ,
        $auteurCreation,
        $numeroAuteurCreation,
        $auteurCloture,
        $idAuteurCloture,
        $idTicketF,
        $numeroTicketF,
        $visibilite,
        $WhatsappMessageId,
        $WhatsappMessageSender,
        $idOpportunityF,
        $idBoiteWhatsappF
    ) {
        /* Récupérer les employé encharge durant cette période */
        if (explode(' ', $DateCreation)[1] > '18:00:00') {
            // date prochain
            $dateDebutProg = explode(' ', $DateCreation)[0] . ' 18:00:01';
            $timestamp = strtotime($dateDebutProg);
            $timestamp_future = $timestamp + (24 * 60 * 60) - 1;
            $dateFinProg = date('Y-m-d H:i:s', $timestamp_future);
            $programme = $this->findLineProgramme($dateDebutProg, $dateFinProg);
            $sousJascentPrincipal = !empty($programme) ? $programme->employePrincipal : null;
            $sousJascentScondaire = !empty($programme) ? $programme->employeSecondaire : null;
        } else {
            // cette date
            $dateFinProg = explode(' ', $DateCreation)[0] . ' 18:00:00';
            $timestamp = strtotime($dateFinProg);
            $timestamp_passe = $timestamp - (24 * 60 * 60) + 1;
            $dateDebutProg = date('Y-m-d H:i:s', $timestamp_passe);
            $programme = $this->findLineProgramme($dateDebutProg, $dateFinProg);
            $sousJascentPrincipal = !empty($programme) ? $programme->employePrincipal : null;
            $sousJascentScondaire = !empty($programme) ? $programme->employeSecondaire : null;
        }

        /* Fin récupération */
        $sql = "INSERT INTO $this->table_ticket(
            numeroTicket,
            numero,
            intitule,
            priorite,
            statut,
            categorie,
            commentaire,
            DateReceivedWhatsapp,
            DateDebut,
            DateFin,
            DateReelDebut,
            DateCreation,
            DateCloture,
            dateMAJ,
            auteurCreation,
            numeroAuteurCreation,
            auteurCloture,
            idAuteurCloture,
            idTicketF,
            numeroTicketF,
            visibilite,
            WhatsappMessageId,
            WhatsappMessageSender,
            sousJascentPrincipal,
            sousJascentScondaire,
            idOpportunityF,
            idBoiteWhatsappF,
            type
            )
        VALUES (
            :numeroTicket,
            :numero,
            :intitule,
            :priorite,
            :statut,
            :categorie,
            :commentaire,
            :DateReceivedWhatsapp,
            :DateDebut,
            :DateFin,
            :DateReelDebut,
            :DateCreation,
            :DateCloture,
            :dateMAJ,
            :auteurCreation,
            :numeroAuteurCreation,
            :auteurCloture,
            :idAuteurCloture,
            :idTicketF,
            :numeroTicketF,
            :visibilite,
            :WhatsappMessageId,
            :WhatsappMessageSender,
            :sousJascentPrincipal,
            :sousJascentScondaire,
            :idOpportunityF,
            :idBoiteWhatsappF,
            :type
            )";
        $this->db->query($sql);

        $this->db->bind('type', $type, null);
        $this->db->bind('numeroTicket', $numeroTicket, null);
        $this->db->bind('numero', $numero, null);
        $this->db->bind('intitule', $intitule, null);
        $this->db->bind('priorite', $priorite, null);
        $this->db->bind('statut', $statut, null);
        $this->db->bind('categorie', $categorie, null);
        $this->db->bind('commentaire', $commentaire, null);
        $this->db->bind('DateReceivedWhatsapp', $DateReceivedWhatsapp, null);
        $this->db->bind('DateDebut', $DateDebut, null);
        $this->db->bind('DateFin', $DateFin, null);
        $this->db->bind('DateReelDebut', $DateReelDebut, null);
        $this->db->bind('DateCreation', $DateCreation, null);
        $this->db->bind('DateCloture', $DateCloture, null);
        $this->db->bind('dateMAJ', $dateMAJ, null);
        $this->db->bind('auteurCreation', $auteurCreation, null);
        $this->db->bind('numeroAuteurCreation', $numeroAuteurCreation, null);
        $this->db->bind('auteurCloture', $auteurCloture, null);
        $this->db->bind('idAuteurCloture', $idAuteurCloture, null);
        $this->db->bind('idTicketF', $idTicketF, null);
        $this->db->bind('numeroTicketF', $numeroTicketF, null);
        $this->db->bind('visibilite', $visibilite, null);
        $this->db->bind('WhatsappMessageId', $WhatsappMessageId, null);
        $this->db->bind('WhatsappMessageSender', str_replace('&&slash&&', "'", $WhatsappMessageSender), null);
        $this->db->bind('sousJascentPrincipal', $sousJascentPrincipal, null);
        $this->db->bind('sousJascentScondaire', $sousJascentScondaire, null);
        $this->db->bind('idOpportunityF', $idOpportunityF, null);
        $this->db->bind('idBoiteWhatsappF', $idBoiteWhatsappF, null);

        $this->db->execute();

        $idTicket = $this->getTicketBayWhatsappMessageId($WhatsappMessageId)->idTicket;

        // LINK COMPANY OR CONTACT
        $destinataires = explode(';', $WhatsappMessageSender);
        foreach ($destinataires as $key => $value) {
            if ($value != '') {
                $contact = findItemByColumn("$this->table_contact", 'whatsapp', $value);
                $company = findItemByColumn("$this->table_company", 'whatsapp', $value);
                if ($contact) {
                    $contactModel = new ContactGroup();
                    $contactModel->linkContactToTicketWhatsapp($contact->idContact, null, $idTicket);
                }

                if ($company) {
                    $contactModel = new CompanyGroup();
                    $contactModel->linkCompanyToTicket($company->idCompany, null, $idTicket);
                }
            }
        }

        // if ($categorie == 1) {
        //     $api_url = URLROOT . '/public/json/ticket/Cron_Email.php?action=notifEmailReceved&idTicket=' . $idTicket;
        //     file_get_contents($api_url);
        //     return $idTicket;
        // } else {
        //     return $idTicket;
        // }
        return $idTicket;
    }

    public function createTicketSms(
        $type,
        $numeroTicket,
        $numero,
        $intitule,
        $priorite,
        $statut,
        $categorie,
        $commentaire,
        $DateReceivedSms,
        $DateDebut,
        $DateFin,
        $DateReelDebut,
        $DateCreation,
        $DateCloture,
        $dateMAJ,
        $auteurCreation,
        $numeroAuteurCreation,
        $auteurCloture,
        $idAuteurCloture,
        $idTicketF,
        $numeroTicketF,
        $visibilite,
        $SmsId,
        $SmsSender,
        $idOpportunityF,
        $idBoiteSmsF
    ) {
        /* Récupérer les employé encharge durant cette période */
        if (explode(' ', $DateCreation)[1] > '18:00:00') {
            // date prochain
            $dateDebutProg = explode(' ', $DateCreation)[0] . ' 18:00:01';
            $timestamp = strtotime($dateDebutProg);
            $timestamp_future = $timestamp + (24 * 60 * 60) - 1;
            $dateFinProg = date('Y-m-d H:i:s', $timestamp_future);
            $programme = $this->findLineProgramme($dateDebutProg, $dateFinProg);
            $sousJascentPrincipal = !empty($programme) ? $programme->employePrincipal : null;
            $sousJascentScondaire = !empty($programme) ? $programme->employeSecondaire : null;
        } else {
            // cette date
            $dateFinProg = explode(' ', $DateCreation)[0] . ' 18:00:00';
            $timestamp = strtotime($dateFinProg);
            $timestamp_passe = $timestamp - (24 * 60 * 60) + 1;
            $dateDebutProg = date('Y-m-d H:i:s', $timestamp_passe);
            $programme = $this->findLineProgramme($dateDebutProg, $dateFinProg);
            $sousJascentPrincipal = !empty($programme) ? $programme->employePrincipal : null;
            $sousJascentScondaire = !empty($programme) ? $programme->employeSecondaire : null;
        }

        /* Fin récupération */
        $sql = "INSERT INTO $this->table_ticket(
            numeroTicket,
            numero,
            intitule,
            priorite,
            statut,
            categorie,
            commentaire,
            DateReceivedSms ,
            DateDebut,
            DateFin,
            DateReelDebut,
            DateCreation,
            DateCloture,
            dateMAJ,
            auteurCreation,
            numeroAuteurCreation,
            auteurCloture,
            idAuteurCloture,
            idTicketF,
            numeroTicketF,
            visibilite,
            SmsId,
            SmsSender,
            sousJascentPrincipal,
            sousJascentScondaire,
            idOpportunityF,
            idBoiteSmsF,
            type
            )
        VALUES (
            :numeroTicket,
            :numero,
            :intitule,
            :priorite,
            :statut,
            :categorie,
            :commentaire,
            :DateReceivedSms ,
            :DateDebut,
            :DateFin,
            :DateReelDebut,
            :DateCreation,
            :DateCloture,
            :dateMAJ,
            :auteurCreation,
            :numeroAuteurCreation,
            :auteurCloture,
            :idAuteurCloture,
            :idTicketF,
            :numeroTicketF,
            :visibilite,
            :SmsId,
            :SmsSender,
            :sousJascentPrincipal,
            :sousJascentScondaire,
            :idOpportunityF,
            :idBoiteSmsF,
            :type
            )";
        $this->db->query($sql);

        $this->db->bind('type', $type, null);
        $this->db->bind('numeroTicket', $numeroTicket, null);
        $this->db->bind('numero', $numero, null);
        $this->db->bind('intitule', $intitule, null);
        $this->db->bind('priorite', $priorite, null);
        $this->db->bind('statut', $statut, null);
        $this->db->bind('categorie', $categorie, null);
        $this->db->bind('commentaire', $commentaire, null);
        $this->db->bind('DateReceivedSms', $DateReceivedSms, null);
        $this->db->bind('DateDebut', $DateDebut, null);
        $this->db->bind('DateFin', $DateFin, null);
        $this->db->bind('DateReelDebut', $DateReelDebut, null);
        $this->db->bind('DateCreation', $DateCreation, null);
        $this->db->bind('DateCloture', $DateCloture, null);
        $this->db->bind('dateMAJ', $dateMAJ, null);
        $this->db->bind('auteurCreation', $auteurCreation, null);
        $this->db->bind('numeroAuteurCreation', $numeroAuteurCreation, null);
        $this->db->bind('auteurCloture', $auteurCloture, null);
        $this->db->bind('idAuteurCloture', $idAuteurCloture, null);
        $this->db->bind('idTicketF', $idTicketF, null);
        $this->db->bind('numeroTicketF', $numeroTicketF, null);
        $this->db->bind('visibilite', $visibilite, null);
        $this->db->bind('SmsId', $SmsId, null);
        $this->db->bind('SmsSender', str_replace('&&slash&&', "'", $SmsSender), null);
        $this->db->bind('sousJascentPrincipal', $sousJascentPrincipal, null);
        $this->db->bind('sousJascentScondaire', $sousJascentScondaire, null);
        $this->db->bind('idOpportunityF', $idOpportunityF, null);
        $this->db->bind('idBoiteSmsF', $idBoiteSmsF, null);

        $this->db->execute();

        $idTicket = $this->getTicketBaySmsId($SmsId)->idTicket;

        // LINK COMPANY OR CONTACT
        $destinataires = explode(';', $SmsSender);
        foreach ($destinataires as $key => $value) {
            if ($value != '') {
                $contact = findItemByColumn("$this->table_contact", 'tel', $value);
                $company = findItemByColumn("$this->table_company", 'tel', $value);
                if ($contact) {
                    $contactModel = new ContactGroup();
                    $contactModel->linkContactToTicketSms($contact->idContact, null, $idTicket);
                }

                if ($company) {
                    $contactModel = new CompanyGroup();
                    $contactModel->linkCompanyToTicket($company->idCompany, null, $idTicket);
                }
            }
        }

        // if ($categorie == 1) {
        //     $api_url = URLROOT . '/public/json/ticket/Cron_Email.php?action=notifEmailReceved&idTicket=' . $idTicket;
        //     file_get_contents($api_url);
        //     return $idTicket;
        // } else {
        //     return $idTicket;
        // }
        return $idTicket;
    }

    public function saveEmail(
        $expediteur,
        $destinataire,
        $destinatairecc,
        $dateEmail,
        $objetEmail,
        $corpsEmail,
        $piecesJointesEmail,
        $entrantSortant,
        $idExpediteurInterne,
        $auteur = '',
        $messageID = '',
        $nouveauSortant = 0,
        $idBoiteEmailF = null,
        $idModeleMail = null,
        $typeEnvoi = ''
    ) {
        // search OP
        $idOpportunity = null;
        // $opportunityList = $this->getAllOpportunity();
        // if ($objetEmail != null && $objetEmail != "") {
        //     foreach ($opportunityList as $opportunity) {
        //         if ($opportunity->name != "" && $opportunity->name != NULL && strstr($objetEmail, $opportunity->name)) {
        //             $idOpportunity = $opportunity->idOpportunity;
        //             break;
        //         }
        //     }
        // }

        $sql = "INSERT INTO $this->table_ticket_email_svg (
        numeroTicketGenerate,
            expediteur,
            destinataire,
            destinatairecc,
            dateEmail,
            objetEmail,
            corpsEmail,
            piecesJointesEmail,
            entrantSortant,
            nouveauSortant,
            idExpediteurInterne,
            auteur,
            messageID,
            idOpportunityF,
            idBoiteEmailF
            )
        VALUES (
        :numeroTicketGenerate,
            :expediteur,
            :destinataire,
            :destinatairecc,
            :dateEmail,
            :objetEmail,
            :corpsEmail,
            :piecesJointesEmail,
            :entrantSortant,
            :nouveauSortant,
            :idExpediteurInterne,
            :auteur,
            :messageID,
            :idOpportunity,
            :idBoiteEmailF
            )";
        $this->db->query($sql);
        $numeroTicketGenerate = 'TICKET' . date('dmYHis') . $idExpediteurInterne;
        $this->db->bind('numeroTicketGenerate', $numeroTicketGenerate, null);
        $this->db->bind('expediteur', str_replace('&&slash&&', "'", $expediteur), null);
        $this->db->bind('destinataire', $destinataire, null);
        $this->db->bind('destinatairecc', $destinatairecc, null);
        $this->db->bind('dateEmail', $dateEmail, null);
        $this->db->bind('objetEmail', $objetEmail, null);
        $this->db->bind('corpsEmail', $corpsEmail, null);
        $this->db->bind('piecesJointesEmail', $piecesJointesEmail, null);
        $this->db->bind('entrantSortant', $entrantSortant, null);
        $this->db->bind('nouveauSortant', $nouveauSortant, null);
        $this->db->bind('idExpediteurInterne', $idExpediteurInterne, null);
        $this->db->bind('auteur', $auteur, null);
        $this->db->bind('messageID', $messageID, null);
        $this->db->bind('idOpportunity', $idOpportunity, null);
        $this->db->bind('idBoiteEmailF', $idBoiteEmailF, null);
        if ($this->db->execute()) {
            $ticket = findItemByColumn("$this->table_ticket_email_svg", 'numeroTicketGenerate', $numeroTicketGenerate);
            // LINK COMPANY OR CONTACT
            $destinataires = explode(';', $destinataire);
            foreach ($destinataires as $key => $value) {
                if ($value != '') {
                    $contact = findItemByColumn("$this->table_contact", 'email', $value);
                    $company = findItemByColumn("$this->table_company", 'email', $value);
                    if ($contact) {
                        $contactModel = new ContactGroup();
                        $contactModel->linkContactToTicket($contact->idContact, $ticket->idTicketEmailSvg);
                        $contactModel->linkContactToBoiteMail($contact->idContact, $idBoiteEmailF);

                        // UPDATE MAIL
                        $this->db->query("UPDATE $this->table_contact SET dateDernierMailEnvoye ='$dateEmail'  WHERE idContact = $contact->idContact");
                        $this->db->execute();
                    }

                    if ($company) {
                        $contactModel = new CompanyGroup();
                        $contactModel->linkCompanyToTicket($company->idCompany, $ticket->idTicketEmailSvg);

                        // UPDATE MAIL
                        $this->db->query("UPDATE $this->table_company SET dateDernierMailEnvoye ='$dateEmail'  WHERE email =:email ");
                        $this->db->bind('email', $company->email, null);
                        $this->db->execute();
                    }
                    // CREATE ACTIVITY
                    $activity = createNewActivityGroup(
                        ($contact ? $contact->idContact : ''),
                        ($contact ? "$contact->prenom $contact->nom" : ''),
                        ($company ? $company->idCompany : ''),
                        ($company ? $company->name : ''),
                        $idExpediteurInterne,
                        $auteur,
                        '',
                        $typeEnvoi,
                        '',
                        date('Y-m-d H:i:s'),
                        date('Y-m-d H:i:s'),
                        'Envoi Mail',
                        'False',
                        0,
                        2,
                        '',
                        '',
                        '',
                        $ticket->idTicketEmailSvg,
                        null,
                        null,
                        '',
                        '',
                        ($contact ? "$contact->email " : ''),
                        '',
                        '',
                        $corpsEmail,
                        '',
                        '',
                        $typeEnvoi,
                        $idModeleMail,
                        null,
                        null,
                        $idBoiteEmailF
                    );

                    $idActivity = $activity->idActivity;
                    createHistoriqueGroup(
                        "Envoi Mail : $objetEmail",
                        $auteur,
                        $idExpediteurInterne,
                        ($contact ? $contact->idContact : ''),
                        ($company ? $company->idCompany : ''),
                        null,
                        $idActivity,
                        '',
                        '',
                        $idBoiteEmailF
                    );
                }
            }
            return true;
        }
        return false;
    }

    public function saveMessage(
        $expediteur,
        $destinataire,
        $dateMessage,
        $objetMessage,
        $corpsMessage,
        $piecesJointes,
        $entrantSortant,
        $idExpediteurInterne,
        $auteur = '',
        $messageID = '',
        $replyTo = '',
        $answerID = '',
        $conversationID = '',
        $nouveauSortant = 0,
        $idBoiteWhatsappF = null,
        $typeEnvoi = ''
    ) {
        $idOpportunity = null;

        $sql = "INSERT INTO $this->table_ticket_whatsapp_svg(
        numeroTicketGenerate,
        expediteur,
        destinataire,
        dateMessage,
        objetMessage,
        corpsMessage,
        piecesJointes,
        entrantSortant,
        nouveauSortant,
        idExpediteurInterne,
        auteur,
        messageID,
        replyTo,
        answerID,
        conversationID,
        idOpportunityF,
        idCompanyF,
        idContactF,
        idBoiteWhatsappF
    ) VALUES (
        :numeroTicketGenerate,
        :expediteur,
        :destinataire,
        :dateMessage,
        :objetMessage,
        :corpsMessage,
        :piecesJointes,
        :entrantSortant,
        :nouveauSortant,
        :idExpediteurInterne,
        :auteur,
        :messageID,
        :replyTo,
        :answerID,
        :conversationID,
        :idOpportunity,
        :idCompanyF,
        :idContactF,
        :idBoiteWhatsappF
    )";

        $this->db->query($sql);

        $numeroTicketGenerate = 'WHA' . date('dmYHis') . $idExpediteurInterne;

        $this->db->bind('numeroTicketGenerate', $numeroTicketGenerate, null);
        $this->db->bind('expediteur', $expediteur, null);
        $this->db->bind('destinataire', $destinataire, null);
        // $this->db->bind("destinatairecc", $destinatairecc, null);
        $this->db->bind('dateMessage', $dateMessage, null);
        $this->db->bind('objetMessage', $objetMessage, null);
        $this->db->bind('corpsMessage', $corpsMessage, null);
        $this->db->bind('piecesJointes', $piecesJointes, null);
        $this->db->bind('entrantSortant', $entrantSortant, null);
        $this->db->bind('nouveauSortant', $nouveauSortant, null);
        $this->db->bind('idExpediteurInterne', $idExpediteurInterne, null);
        $this->db->bind('auteur', $auteur, null);
        $this->db->bind('messageID', $messageID, null);
        $this->db->bind('replyTo', $replyTo, null);
        $this->db->bind('answerID', $answerID, null);
        $this->db->bind('conversationID', $conversationID, null);
        $this->db->bind('idOpportunity', $idOpportunity, null);
        $this->db->bind('idCompanyF', null, null);
        $this->db->bind('idContactF', null, null);
        $this->db->bind('idBoiteWhatsappF', $idBoiteWhatsappF, null);

        if ($this->db->execute()) {
            $ticket = findItemByColumn("$this->table_ticket_whatsapp_svg", 'numeroTicketGenerate', $numeroTicketGenerate);

            if ($typeEnvoi == 'entrant') {
                $activeEnvoi = 'reception message whatsapp';
            } else {
                $activeEnvoi = 'Envoi Message Whatsapp';
            }

            // Vérification destinataire(s)
            // $destinataires = explode(";", $destinataire);
            if ($destinataire != '') {
                $contact = findItemByColumn("$this->table_contact", 'whatsapp', $destinataire);
                $company = findItemByColumn("$this->table_company", 'whatsapp', $destinataire);
                // echo json_encode($contact);
                // die();

                if ($contact) {
                    $contactModel = new ContactGroup();
                    $contactModel->linkContactToBoiteWhatsapp($contact->idContact, $idBoiteWhatsappF);
                    $contactModel->linkContactToTicketWhatsapp($contact->idContact, $ticket->idTicketWhatsappSvg, null);

                    $this->db->query("UPDATE $this->table_contact SET dateDernierMessageEnvoye = :dateMessage WHERE idContact = :idContact");
                    $this->db->bind('dateMessage', $dateMessage, null);
                    $this->db->bind('idContact', $contact->idContact, null);
                    $this->db->execute();
                }

                if ($company) {
                    $companyModel = new CompanyGroup();
                    $companyModel->linkCompanyToTicket($company->idCompany, $ticket->idTicketWhatsappSvg);

                    $this->db->query("UPDATE $this->table_company SET dateDernierMessageEnvoye = :dateMessage WHERE idCompany = :idCompany");
                    $this->db->bind('dateMessage', $dateMessage, null);
                    $this->db->bind('idCompany', $company->idCompany, null);
                    $this->db->execute();
                }

                // Créer activité liée au message
                $activity = createNewActivityGroup(
                    ($contact ? $contact->idContact : ''),
                    ($contact ? "$contact->prenom $contact->nom" : ''),
                    ($company ? $company->idCompany : ''),
                    ($company ? $company->name : ''),
                    $idExpediteurInterne,
                    $auteur,
                    '',
                    $typeEnvoi,
                    '',
                    date('Y-m-d H:i:s'),
                    date('Y-m-d H:i:s'),
                    $activeEnvoi,
                    'False',
                    0,
                    2,
                    '',
                    '',
                    '',
                    null,
                    $ticket->idTicketWhatsappSvg,
                    null,
                    '',
                    ($contact ? $contact->whatsapp : ''),
                    '',
                    '',
                    $corpsMessage,
                    '',
                    '',
                    $typeEnvoi,
                    '',
                    null,
                    $idBoiteWhatsappF,
                    null,
                    null
                );

                $idActivity = $activity->idActivity;
                createHistoriqueGroup(
                    $activeEnvoi,
                    $auteur,
                    $idExpediteurInterne,
                    ($contact ? $contact->idContact : ''),
                    ($company ? $company->idCompany : ''),
                    $idActivity,
                    '',
                    $idBoiteWhatsappF,
                    ''
                );
            }
            return true;
        }
        return false;
    }

    public function saveSms(
        $expediteur,
        $destinataire,
        $dateMessage,
        $corpsMessage,
        $entrantSortant,
        $idExpediteurInterne,
        $auteur = '',
        $messageID = '',
        $conversationID = '',
        $nouveauSortant = 0,
        $idBoiteSmsF = null,
        $typeEnvoi = ''
    ) {
        $idOpportunity = null;

        $sql = "INSERT INTO $this->table_ticket_sms_svg(
        numeroTicketGenerate,
        expediteur,
        destinataire,
        dateMessage,
        corpsMessage,
        entrantSortant,
        nouveauSortant,
        idExpediteurInterne,
        auteur,
        messageID,
        conversationID,
        idOpportunityF,
        idCompanyF,
        idContactF,
        idBoiteSmsF
    ) VALUES (
        :numeroTicketGenerate,
        :expediteur,
        :destinataire,
        :dateMessage,
        :corpsMessage,
        :entrantSortant,
        :nouveauSortant,
        :idExpediteurInterne,
        :auteur,
        :messageID,
        :conversationID,
        :idOpportunity,
        :idCompanyF,
        :idContactF,
        :idBoiteSmsF
    )";

        $this->db->query($sql);

        // Génération du numéro unique pour le ticket SMS
        $numeroTicketGenerate = 'SMS' . date('dmYHis') . $idExpediteurInterne;

        $this->db->bind('numeroTicketGenerate', $numeroTicketGenerate, null);
        $this->db->bind('expediteur', $expediteur, null);
        $this->db->bind('destinataire', $destinataire, null);
        $this->db->bind('dateMessage', $dateMessage, null);
        $this->db->bind('corpsMessage', $corpsMessage, null);
        $this->db->bind('entrantSortant', $entrantSortant, null);
        $this->db->bind('nouveauSortant', $nouveauSortant, null);
        $this->db->bind('idExpediteurInterne', $idExpediteurInterne, null);
        $this->db->bind('auteur', $auteur, null);
        $this->db->bind('messageID', $messageID, null);
        $this->db->bind('conversationID', $conversationID, null);
        $this->db->bind('idOpportunity', $idOpportunity, null);
        $this->db->bind('idCompanyF', null, null);
        $this->db->bind('idContactF', null, null);
        $this->db->bind('idBoiteSmsF', $idBoiteSmsF, null);

        if ($this->db->execute()) {
            $ticket = findItemByColumn("$this->table_ticket_sms_svg", 'numeroTicketGenerate', $numeroTicketGenerate);

            // echo json_encode($destinataire);
            // echo json_encode($ticket);
            // die();

            // Vérification destinataire (contact ou company)
            if ($destinataire != '') {
                $contact = findItemByColumn("$this->table_contact", 'tel', $destinataire);

                // echo json_encode($destinataire);
                // echo json_encode($ticket);
                // echo json_encode($contact);
                // die();
                $company = findItemByColumn("$this->table_company", 'tel', $destinataire);

                // echo json_encode($destinataire);
                // echo json_encode($contact);
                // echo json_encode($company);
                // die();

                if ($contact) {
                    $contactModel = new ContactGroup();
                    $contactModel->linkContactToBoiteSms($contact->idContact, $idBoiteSmsF);
                    $contactModel->linkContactToTicketSms($contact->idContact, $ticket->idTicketSmsSvg, null);

                    $this->db->query("UPDATE $this->table_contact SET dateDernierSmsEnvoye = :dateMessage WHERE idContact = :idContact");
                    $this->db->bind('dateMessage', $dateMessage, null);
                    $this->db->bind('idContact', $contact->idContact, null);
                    $this->db->execute();
                }

                if ($company) {
                    $companyModel = new CompanyGroup();
                    $companyModel->linkCompanyToTicket($company->idCompany, $ticket->idTicketSmsSvg);

                    $this->db->query("UPDATE $this->table_company SET dateDernierSmsEnvoye = :dateMessage WHERE idCompany = :idCompany");
                    $this->db->bind('dateMessage', $dateMessage, null);
                    $this->db->bind('idCompany', $company->idCompany, null);
                    $this->db->execute();
                }

                // Créer une activité liée au SMS
                $activity = createNewActivityGroup(
                    ($contact ? $contact->idContact : ''),
                    ($contact ? "$contact->prenom $contact->nom" : ''),
                    ($company ? $company->idCompany : ''),
                    ($company ? $company->name : ''),
                    $idExpediteurInterne,
                    $auteur,
                    '',
                    $typeEnvoi,
                    '',
                    date('Y-m-d H:i:s'),
                    date('Y-m-d H:i:s'),
                    'Envoi SMS',
                    'False',
                    0,
                    2,
                    '',
                    '',
                    '',
                    null,
                    null,
                    $ticket->idTicketSmsSvg,
                    $destinataire,
                    '',
                    '',
                    $corpsMessage,
                    '',
                    '',
                    $typeEnvoi,
                    '',
                    '',
                    null,
                    null,
                    $idBoiteSmsF,
                    null
                );

                $idActivity = $activity->idActivity;
                createHistoriqueGroup(
                    'Envoi SMS',
                    $auteur,
                    $idExpediteurInterne,
                    ($contact ? $contact->idContact : ''),
                    ($company ? $company->idCompany : ''),
                    '',
                    $idActivity,
                    $idBoiteSmsF,
                    '',
                    ''
                );
            }
            return true;
        }
        return false;
    }

    public function getNextTicketNumber()
    {
        /*$nbTicket= $this->getListTicket('');
        $nString=count($nbTicket)+1;
        $num =  str_pad($nString, 9, '0', STR_PAD_LEFT);
        $numero='T'.$num;*/

        $sql = "SELECT * FROM $this->table_ticket ORDER BY idTicket DESC ";
        $this->db->query($sql);
        $result = $this->db->resultSet();
        if (!empty($result)) {
            $nbTicket = $result[0]->idTicket;
        } else {
            $nbTicket = 0;
        }

        $nString = $nbTicket + 1;
        $numero = 'T';
        if (strlen(strval($nString)) == 1) {
            $numero .= '00000' . strval($nString);
        } elseif (strlen(strval($nString)) == 2) {
            $numero .= '0000' . strval($nString);
        } elseif (strlen(strval($nString)) == 3) {
            $numero .= '000' . strval($nString);
        } elseif (strlen(strval($nString)) == 4) {
            $numero .= '00' . strval($nString);
        } elseif (strlen(strval($nString)) == 5) {
            $numero .= '0' . strval($nString);
        } else {
            $numero .= strval($nString);
        }

        // echo "Numéro : $nString <br/>";

        return $numero;
    }

    public function getListTicket($item)
    {
        $sql = "SELECT * FROM $this->table_ticket ORDER BY idTicket  DESC";
        $this->db->query($sql);
        return $this->db->resultSet();
    }

    public function getTicketBayNumber($numero)
    {
        $sql = " SELECT * FROM $this->table_ticket
                WHERE numero='$numero'";
        // echo $sql; die();
        $this->db->query($sql);
        $result = $this->db->single();
        return $result;
    }

    public function changeStatusTicketEmail($idTicket, $statut, $auteurCloture, $idAuteurCloture, $commentaire, $DateCloture)
    {
        $sql = "UPDATE $this->table_ticket SET 
            statut = :statut, 
            DateCloture=:DateCloture,
            auteurCloture=:auteurCloture,
            idAuteurCloture=:idAuteurCloture,
            commentaire=:commentaire
            WHERE idTicket = $idTicket";
        $this->db->query($sql);
        $this->db->bind('statut', $statut, null);
        $this->db->bind('DateCloture', $DateCloture, null);
        $this->db->bind('auteurCloture', $auteurCloture, null);
        $this->db->bind('idAuteurCloture', $idAuteurCloture, null);
        $this->db->bind('commentaire', $commentaire, null);

        return $this->db->execute();
    }

    public function askCloseTicketEmail($idTicket, $statut, $idAuteurDemandeCloture, $commentaireDemandeCloture, $DateDemandeCloture, $isNoreply = 0, $isAnswered = 0)
    {
        $sql = "UPDATE $this->table_ticket SET 
            statut = :statut, 
            DateDemandeCloture=:DateDemandeCloture,
            idAuteurDemandeCloture=:idAuteurDemandeCloture,
            commentaireDemandeCloture=:commentaireDemandeCloture,
            isNoreply =:isNoreply,
            isAnswered =:isAnswered
            WHERE idTicket = $idTicket";
        $this->db->query($sql);
        $this->db->bind('statut', $statut, null);
        $this->db->bind('DateDemandeCloture', $DateDemandeCloture, null);
        $this->db->bind('idAuteurDemandeCloture', $idAuteurDemandeCloture, null);
        $this->db->bind('commentaireDemandeCloture', $commentaireDemandeCloture, null);
        $this->db->bind('isNoreply', $isNoreply, null);
        $this->db->bind('isAnswered', $isAnswered, null);

        return $this->db->execute();
    }

    public function newAnswer($dateMAJ, $EmailId, $messageNonLu, $isEntrant = false, $contactEmail = '', $Objet = '')
    {
        $sql = "SELECT messageLu as nbMessageLu, dateMAJ, DateDemandeCloture, DateCloture  FROM $this->table_ticket 
                WHERE EmailId = '$EmailId' ";
        $this->db->query($sql);
        $theTicket = $this->db->single();
        $nbMessage = !empty($theTicket) ? $messageNonLu - intval($theTicket->nbMessageLu) : $messageNonLu;

        $df = new DateTime($dateMAJ);
        $DateFin = $df->add(new DateInterval('P1D'));
        $DateFin = $DateFin->format('Y-m-d H:i:s');

        $intitule = $isEntrant == false ? "E-mail envoyé à: $contactEmail, <br/> Objet: $Objet" : "E-mail reçu de: $contactEmail. <br/> Objet: $Objet";
        $sql = "UPDATE $this->table_ticket SET 
                intitule = :intitule,
                messageNonLu = '$nbMessage',
                DateFin = '$DateFin',
                dateMAJ = '$dateMAJ' ";
        $sql .= $isEntrant = true &&
            ((($theTicket->DateDemandeCloture != '' && $theTicket->DateDemandeCloture < $dateMAJ) || ($theTicket->DateCloture != '' && $theTicket->DateCloture < $dateMAJ)) ||
                ($theTicket->DateDemandeCloture == '' && $theTicket->DateCloture == '')) ? ", statut=0, DateCloture='', idAuteurCloture='', DateDemandeCloture='', idAuteurDemandeCloture='' " : '';
        $sql .= "WHERE EmailId = '$EmailId' ";

        $this->db->query($sql);
        $this->db->bind('intitule', $intitule, null);
        return $this->db->execute();
    }

    public function getListTicketFiltre($idContact = '', $type = '', $contactEmail = '', $contactWhatsapp = '', $contactSms = '', $boiteSms = '', $boiteWhatsApp = '', $boiteMail = '', $item = '', $employeWbccColoture = '', $dateCreation = '', $dateCreationOne = '', $dateDebutCreation = '', $dateFinCreation = '', $dateCloture = '', $dateClotureOne = '', $dateDebutCloture = '', $dateFinCloture = '', $dateDebut = '', $dateDebutOne = '', $dateDebutDebut = '', $dateFinDebut = '', $dateFin = '', $dateFinOne = '', $dateDebutFin = '', $dateFinFin = '', $statut = '', $categorie = '', $depasse = 0, $traitement = '', $start = NULL, $lineNumber = NULL, $sousAstreinte = '', $idContactAffectF = '', $employeWbccDemClo = '', $idOpportunityF = '', $groupe = '', $idSite = 0, $idUtilisateur = 0, $numeroTicket = '', $numeroTicketOne = '', $numeroTicketDebut = '', $numeroTicketFin = '', $contextType = '', $contextId = '')
    {
        $where = '1';
        if ($contextType == 'company') {
            $where = "a.idTicket IN (SELECT idTicketF FROM $this->table_ticket" . "_" . "$contextType WHERE idCompanyF = $contextId)";
        } else {
            if ($contextType == 'contact') {
                $where = "a.idTicket IN (SELECT idTicketF FROM $this->table_ticket" . "_" . "$contextType WHERE idContactF = $contextId)";
            }
        }
        $sql = "SELECT a.*, z.idTicket as idParent, z.numero as numeroParent,  l.idContact as idContactAffec, 
                    l.nom as nomAffect, l.prenom as prenomAffect, m.prenom as prenomAuteurDemandeCloture, m.nom as nomAuteurDemandeCloture
                FROM $this->table_ticket a
                LEFT OUTER JOIN $this->table_ticket z ON(a.idTicketF=z.idTicket)
               
                LEFT OUTER JOIN $this->table_contact l ON(a.idContactAffectF=l.idContact)
                LEFT OUTER JOIN $this->table_contact m ON(a.idAuteurDemandeCloture=m.idContact)
            LEFT JOIN $this->table_boite_mail bm ON a.idBoiteMailFk = bm.idBoiteMail
            WHERE  $where ";

        if ($type) {
            $sql .= " AND a.type = '$type'";
        }

        // if ($idContact) {
        //     $sql .= " AND a.idContactAffectF = $idContact";
        // }

        // if ($contactWhatsapp) {
        //     $sql .= " AND l.whatsapp = $contactWhatsapp ";
        // }

        // if ($contactSms) {
        //     $sql .= " AND l.tel = $contactSms ";
        // }

        if ($boiteSms) {
            $sql .= " AND a.idBoiteSmsF = $boiteSms ";
        }

        if ($boiteWhatsApp) {
            $sql .= " AND a.idBoiteWhatsappF = $boiteWhatsApp ";
        }

        if ($boiteMail) {
            if (is_numeric($boiteMail) && $boiteMail != '') {
                $sql .= " AND bm.idBoiteMail = $boiteMail ";
            } elseif ($boiteMail != '') {
                $sql .= " AND bm.emailBoite = '$boiteMail' ";
            }
        }

        // else {
        //     $boiteMail = $_SESSION['boiteMail1'];
        //     $sql .= " AND bm.email = '$boiteMail' ";
        // }

        if ($item != '') {
            $sql .= "
                AND ( a.numero LIKE '%$item%'
                OR a.intitule LIKE '%$item%'
                OR a.commentaire LIKE '%$item%'
                OR i.codeRHSR LIKE '%$item%' ) ";
        }

        if ($statut != '') {
            $sql .= " AND a.statut=$statut ";
        }
        if ($traitement != '') {
            if ($traitement == 0) {  //  non traité
                $sql .= ' AND a.statut=0 ';
            } elseif ($traitement == 5) {  // Traité
                $sql .= ' AND a.statut=1 AND a.isNoreply=0 ';
            } elseif ($traitement == 6) {  // Traité
                $sql .= ' AND a.statut=1 AND a.isNoreply=1 ';
            } elseif ($traitement == 1) {  // Clôturé
                $sql .= ' AND a.statut=2 ';
            } elseif ($traitement == 2) {  // en attente
                $sql .= ' AND a.statut=0 ';
            } elseif ($traitement == 3) {  // en cours
                $sql .= ' AND a.statut=1 ';
            } elseif ($traitement == 4) {  // termine
                $sql .= ' AND a.statut=2 ';
            }
        }

        /*if($employeWbccColoture !='' && $sousAstreinte==''){
            $sql.=" AND a.idAuteurCloture='$employeWbccColoture' ";
        }*/

        if ($employeWbccDemClo != '') {
            $sql .= " AND a.idAuteurDemandeCloture='$employeWbccDemClo' ";
        }

        if ($idContactAffectF != '') {
            if (strstr($idContactAffectF, '/')) {
                $idContactAffectFArray = explode('/', $idContactAffectF);
                $idContactAffectFVal = $idContactAffectFArray[0];
                if ($idContactAffectFVal != '') {
                    $sql .= " AND a.idContactAffectF='$idContactAffectFVal' ";
                }
                $sql .= " AND NOT ISNULL(a.idContactAffectF) AND a.idContactAffectF<>'' ";
            } else {
                $sql .= " AND a.idContactAffectF='$idContactAffectF' ";
            }
        }

        if ($categorie != '') {
            $sql .= " AND a.categorie=$categorie ";
        }

        if ($idOpportunityF != '') {
            $sql .= " AND a.idOpportunityF=$idOpportunityF ";
        }

        if ($depasse != 0) {
            if ($depasse == 1) {
                $dateNow = date('Y-m-d H:i:s');
                $sql .= " AND DATEDIFF(a.DateFin, '$dateNow') < 0 AND (a.statut = 1) ";
            } elseif ($depasse == 2) {
                $dateNow = date('Y-m-d H:i:s');
                $sql .= " AND DATEDIFF(a.DateDebut, '$dateNow') < 0 AND (a.statut = 0) ";
            }
        }

        if ($dateCreation != '') {
            if ($dateCreation == 0) {
                $now = date('Y-m-d');
                $sql .= " AND a.DateCreation LIKE '%$now%' ";
            } elseif ($dateCreation == 1) {
                if ($dateCreationOne != '') {
                    $sql .= " AND a.DateCreation LIKE '%$dateCreationOne%' ";
                }
            } elseif ($dateCreation == 2) {
                if ($dateDebutCreation != '' && $dateFinCreation != '') {
                    $sql .= " AND a.DateCreation >= '$dateDebutCreation' AND a.DateCreation <= '$dateFinCreation'";
                }
            }
        }

        if ($dateCloture != '') {
            if ($dateCloture == 0) {
                $now = date('Y-m-d');
                $sql .= " AND a.DateCloture LIKE '%$now%' ";
            } elseif ($dateCloture == 1) {
                if ($dateClotureOne != '') {
                    $sql .= " AND a.DateCloture LIKE '%$dateClotureOne%' ";
                }
            } elseif ($dateCloture == 2) {
                if ($dateDebutCloture != '' && $dateFinCloture != '') {
                    $sql .= " AND a.DateCloture >= '$dateDebutCloture' AND a.DateCloture <= '$dateFinCloture'";
                }
            }
        }

        if ($dateDebut != '') {
            if ($dateDebut == 0) {
                $now = date('Y-m-d');
                $sql .= " AND a.DateDebut LIKE '%$now%' ";
            } elseif ($dateDebut == 1) {
                if ($dateDebutOne != '') {
                    $sql .= " AND a.DateDebut LIKE '%$dateDebutOne%' ";
                }
            } elseif ($dateDebut == 2) {
                if ($dateDebutDebut != '' && $dateFinDebut != '') {
                    $sql .= " AND a.DateDebut >= '$dateDebutDebut' AND a.DateDebut <= '$dateFinDebut'";
                }
            }
        }

        if ($dateFin != '') {
            if ($dateFin == 0) {
                $now = date('Y-m-d');
                $sql .= " AND a.DateFin LIKE '%$now%' ";
            } elseif ($dateFin == 1) {
                if ($dateFinOne != '') {
                    $sql .= " AND a.DateFin LIKE '%$dateFinOne%' ";
                }
            } elseif ($dateFin == 2) {
                if ($dateDebutFin != '' && $dateFinFin != '') {
                    $sql .= " AND a.DateFin >= '$dateDebutFin' AND a.DateFin <= '$dateFinFin'";
                }
            }
        }

        if ($numeroTicket != '') {
            if ($numeroTicket == 1) {
                if ($numeroTicketOne != '') {
                    $sql .= " AND a.numero = '$numeroTicketOne' ";
                }
            } elseif ($numeroTicket == 2) {
                if ($numeroTicketDebut != '' && $numeroTicketFin != '') {
                    $sql .= " AND a.numero >= '$numeroTicketDebut' AND a.numero <= '$numeroTicketFin'";
                }
            }
        }

        if ($sousAstreinte != '') {
            $dateDebutSA = '';
            $dateFinSA = '';
            if ($dateCreation != '') {
                if ($dateCreation == 0) {
                    $dateDebutSA = date('Y-m-d 00:00:00');
                    $dateFinSA = date('Y-m-d 23:59:59');
                } elseif ($dateCreation == 1) {
                    if ($dateCreationOne != '') {
                        $dateDebutSA = "$dateCreationOne 00:00:00";
                        $dateFinSA = "$dateCreationOne 23:59:59";
                    }
                } elseif ($dateCreation == 2) {
                    if ($dateDebutCreation != '' && $dateFinCreation != '') {
                        $dateDebutSA = $dateDebutCreation;
                        $dateFinSA = $dateFinCreation;
                    }
                }
            }
            // SA=Sous Astreinte
            $PSAEmploye = $this->findLineProgrammeEmploye($employeWbccColoture, $dateDebutSA, $dateFinSA);
            if (!empty($PSAEmploye)) {
                $JSAEmploye = $PSAEmploye[0];
                // var_dump($PSAEmploye);  echo "<br/><br/>";
                $sql .= " AND ( ( a.DateCreation >= '$JSAEmploye->dateDebut' AND a.DateCreation <= '$JSAEmploye->dateFin' ) ";
                $cpt = 0;
                foreach ($PSAEmploye as $JSAEmploye) {
                    if ($cpt > 0) {
                        $sql .= " OR ( a.DateCreation >= '$JSAEmploye->dateDebut' AND a.DateCreation <= '$JSAEmploye->dateFin' ) ";
                    }
                    $cpt++;
                }
                $sql .= ' ) ';
            } else {
                $sql .= ' AND a.idTicket < 0 ';
            }
        }

        if ($groupe != '') {
            if ($groupe == 'recept') {
                $sql .= " AND a.intitule LIKE '%reçu%' ";
            }
            if ($groupe == 'send') {
                $sql .= " AND a.intitule LIKE '%envoyé%' ";
            }
        }

        $sql .= ' ORDER BY a.dateMAJ DESC ';
        if (!is_null($start) && $start != '' && !is_null($lineNumber) && $lineNumber != '') {
            $sql .= " LIMIT $start , $lineNumber ";
        }

        // echo $sql; die();
        $this->db->query($sql);
        return $this->db->resultSet();
    }

    public function getListTicketNoreply($boiteSms = '', $boiteWhatsApp = '', $boiteMail = '', $categorie = '', $idContact = '', $dateDebut = '', $dateFin = '', $isNoreply = '')
    {
        $sql = "SELECT a.*, z.idTicket as idParent, z.numero as numeroParent, l.idContact as idContactAffec, 
                    l.nom as nomAffect, l.prenom as prenomAffect, m.prenom as prenomAuteurDemandeCloture, m.nom as nomAuteurDemandeCloture
                FROM $this->table_ticket a
                LEFT OUTER JOIN $this->table_ticket z ON(a.idTicketF=z.idTicket)
                LEFT OUTER JOIN $this->table_contact l ON(a.idContactAffectF=l.idContact)
                LEFT OUTER JOIN $this->table_contact m ON(a.idAuteurDemandeCloture=m.idContact)
                LEFT JOIN $this->table_boite_mail bm ON a.idBoiteMailFk = bm.idBoiteMail
            WHERE 1 AND ( a.DateCreation >='$dateDebut' AND a.DateCreation <='$dateFin' ) 
                    /*AND ( a.DateDemandeCloture >='$dateDebut' AND a.DateDemandeCloture <='$dateFin' ) */
                    AND a.intitule NOT LIKE 'E-mail envoyé à%' ";

        $sql .= ' AND a.statut=1 ';

        if ($boiteSms != '') {
            $sql .= " AND a.idBoiteSmsF = $boiteSms ";
        }

        if ($boiteWhatsApp != '') {
            $sql .= " AND a.idBoiteWhatsAppF = $boiteWhatsApp ";
        }

        if ($boiteMail) {
            if (is_numeric($boiteMail) && $boiteMail != '') {
                $sql .= " AND a.idBoiteMailFk = $boiteMail ";
            } elseif ($boiteMail != '') {
                $sql .= " AND bm.email = '$boiteMail' ";
            }
        } else {
            $boiteMail = $_SESSION['boiteMail1'];
            $sql .= " AND bm.email = '$boiteMail' ";
        }

        if ($isNoreply != '') {
            $sql .= " AND a.isNoreply=$isNoreply ";
            if ($isNoreply == 0) {
                $sql .= ' AND a.isAnswered=0 ';
            }
        }

        if ($idContact != '') {
            $sql .= " AND a.idAuteurDemandeCloture='$idContact' ";
        }

        if ($categorie != '') {
            $sql .= " AND a.categorie=$categorie ";
        }

        $sql .= ' ORDER BY a.dateMAJ DESC ';

        // echo $sql; die();
        $this->db->query($sql);
        return $this->db->resultSet();
    }

    public function dashboardTicket($boiteSms = '', $boiteWhatsApp = '', $boiteMail = '', $categorie = '', $dateDebut = '', $dateFin = '', $isNoreply = '', $statut = '', $isAnswered = '', $employeId = '')
    {
        $sql = "SELECT a.*, z.idTicket as idParent, z.numero as numeroParent, l.idContact as idContactAffec, 
                    l.nom as nomAffect, l.prenom as prenomAffect, m.prenom as prenomAuteurDemandeCloture, m.nom as nomAuteurDemandeCloture
                FROM $this->table_ticket a
                LEFT OUTER JOIN $this->table_ticket z ON(a.idTicketF=z.idTicket)
                LEFT OUTER JOIN $this->table_contact l ON(a.idContactAffectF=l.idContact)
                LEFT OUTER JOIN $this->table_contact m ON(a.idAuteurDemandeCloture=m.idContact)
                LEFT JOIN $this->table_boite_mail bm ON a.idBoiteMailFk = bm.idBoiteMail
            WHERE 1 AND ( a.DateCreation >='$dateDebut' AND a.DateCreation <='$dateFin' )  ";

        if ($boiteSms) {
            $sql .= " AND a.idBoiteSmsF = $boiteSms ";
        }

        if ($boiteWhatsApp) {
            $sql .= " AND a.idBoiteWhatsappF = $boiteWhatsApp ";
        }

        if ($boiteMail) {
            if (is_numeric($boiteMail) && $boiteMail != '') {
                $sql .= " AND a.idBoiteMailFk = $boiteMail ";
            } elseif ($boiteMail != '') {
                $sql .= " AND bm.email = '$boiteMail' ";
            }
        }

        if ($isNoreply != '') {
            $sql .= " AND a.isNoreply=$isNoreply  AND ( a.DateDemandeCloture >='$dateDebut' AND a.DateDemandeCloture <='$dateFin' )   ";
            if ($isNoreply == 0) {
                $sql .= ' AND a.isAnswered=0 ';
            }
        }

        if ($categorie != '') {
            $sql .= " AND a.categorie=$categorie ";
        }

        if ($statut != '') {
            $sql .= " AND a.statut=$statut ";
        }

        if ($isAnswered != '') {
            $sql .= " AND a.isAnswered=$isAnswered AND ( a.DateDemandeCloture >='$dateDebut' AND a.DateDemandeCloture <='$dateFin' )   ";
        }

        if ($employeId != '') {
            $sql .= " AND a.idAuteurDemandeCloture=$employeId ";
        }

        $sql .= ' ORDER BY a.dateMAJ DESC ';

        /*if($employeId==3109 && $isNoreply==1){
            echo $sql; die();
        }*/

        // echo $sql; die();
        $this->db->query($sql);
        return $this->db->resultSet();
    }

    public function getListEmailsFiltre($boiteMail = '', $item = '', $entrantSortant = '', $nouveauSortant = '', $dateDeb = '', $dateFin = '', $idExpediteurInterne = '', $employeAstreinte = '')
    {
        $exclusEntrant = " SELECT b.idTicketEmailSvg  
            FROM $this->table_ticket_email_svg  b 
            LEFT JOIN $this->table_boite_mail bm ON b.idBoiteEmailF = bm.idBoiteMail
            WHERE b.dateEmail >='$dateDeb' AND b.dateEmail <='$dateFin'
            AND (b.expediteur IN (SELECT c.senderEmailAdress FROM $this->table_ticket_contact_spamed c )
                OR b.objetEmail LIKE '%- Note Extranet%'
                OR b.expediteur LIKE '%@wbcc.fr%'
                ) 
        ";

        if ($boiteMail) {
            if (is_numeric($boiteMail) && $boiteMail != '') {
                $exclusEntrant .= " AND b.idBoiteEmailF = $boiteMail ";
            } elseif ($boiteMail != '') {
                $exclusEntrant .= " AND bm.email = '$boiteMail' ";
            }
        } else {
            $boiteMail = $_SESSION['boiteMail1'];
            $exclusEntrant .= " AND bm.email = '$boiteMail' ";
        }

        // echo $exclusEntrant; die();

        $sql = "SELECT a.*
                FROM $this->table_ticket_email_svg  a
            LEFT JOIN $this->table_boite_mail bm ON a.idBoiteEmailF = bm.idBoiteMail
            WHERE 1 AND ( a.dateEmail >='$dateDeb' AND a.dateEmail <='$dateFin' )  ";

        if ($boiteMail) {
            if (is_numeric($boiteMail) && $boiteMail != '') {
                $sql .= " AND a.idBoiteEmailF = $boiteMail ";
            } elseif ($boiteMail != '') {
                $sql .= " AND bm.email = '$boiteMail' ";
            }
        } else {
            $boiteMail = $_SESSION['boiteMail1'];
            $sql .= " AND bm.email = '$boiteMail' ";
        }

        if ($entrantSortant != '') {
            $sql .= " AND a.entrantSortant=$entrantSortant  ";
            if ($entrantSortant == 1) {
                $sql .= " AND a.idTicketEmailSvg NOT IN ( $exclusEntrant ) ";
            } elseif ($entrantSortant == 2) {
                $sql .= " AND a.idExpediteurInterne <> '' AND NOT ISNULL(idExpediteurInterne) ";
            }
        }

        if ($nouveauSortant != '') {
            $sql .= " AND a.nouveauSortant=$nouveauSortant ";
        }

        if ($idExpediteurInterne != '') {
            $sql .= " AND a.idExpediteurInterne=$idExpediteurInterne ";
        }

        /*if($entrantSortant == 1){
            echo $sql; die();
        }*/

        // echo $sql; die();
        $this->db->query($sql);
        return $this->db->resultSet();
    }

    public function getListWhatsappFiltre($boiteWhatsapp = '', $item = '', $entrantSortant = '', $nouveauSortant = '', $dateDeb = '', $dateFin = '', $idExpediteurInterne = '', $employeAstreinte = '')
    {
        $sql = "SELECT a.*
            FROM $this->table_ticket_whatsapp_svg a
            LEFT JOIN $this->table_boite_whatsapp bw ON a.idBoiteWhatsappF = bw.idBoiteWhatsapp
            WHERE 1 AND ( a.dateMessage >='$dateDeb' AND a.dateMessage <='$dateFin' ) ";

        if ($boiteWhatsapp != '') {
            $sql .= " AND a.idBoiteWhatsappF = $boiteWhatsapp ";
        }

        if ($entrantSortant != '') {
            $sql .= " AND a.entrantSortant=$entrantSortant  ";
            if ($entrantSortant == 2) {
                $sql .= " AND a.idExpediteurInterne <> '' AND NOT ISNULL(idExpediteurInterne) ";
            }
        }

        if ($nouveauSortant != '') {
            $sql .= " AND a.nouveauSortant=$nouveauSortant ";
        }

        if ($idExpediteurInterne != '') {
            $sql .= " AND a.idExpediteurInterne=$idExpediteurInterne ";
        }

        $this->db->query($sql);
        return $this->db->resultSet();
    }

    public function getListSmsFiltre($boiteSms = '', $item = '', $entrantSortant = '', $nouveauSortant = '', $dateDeb = '', $dateFin = '', $idExpediteurInterne = '', $employeAstreinte = '')
    {
        $sql = "SELECT a.*
            FROM $this->table_ticket_sms_svg a
            LEFT JOIN $this->table_boite_sms bs ON a.IdBoiteSmsF = bs.idBoiteSms
            WHERE 1 AND ( a.dateMessage >='$dateDeb' AND a.dateMessage <='$dateFin' ) ";

        if ($boiteSms != '') {
            $sql .= " AND a.IdBoiteSmsF = $boiteSms ";
        }

        if ($entrantSortant != '') {
            $sql .= " AND a.entrantSortant=$entrantSortant  ";
            if ($entrantSortant == 2) {
                $sql .= " AND a.idExpediteurInterne <> '' AND NOT ISNULL(idExpediteurInterne) ";
            }
        }

        if ($nouveauSortant != '') {
            $sql .= " AND a.nouveauSortant=$nouveauSortant ";
        }

        if ($idExpediteurInterne != '') {
            $sql .= " AND a.idExpediteurInterne=$idExpediteurInterne ";
        }

        $this->db->query($sql);
        return $this->db->resultSet();
    }

    public function getEmployeTicket($idBoiteMailF)
    {
        $sql = "SELECT * 
            FROM $this->table_contactUser a
            JOIN $this->table_utilisateur  b ON a.idContact = b.idContactF
            JOIN $this->table_boite_mail_contact c ON a.idContact = c.idContactF
            WHERE c.idBoiteMailF = :idBoiteMailF
            AND (role = 1 OR role = 2 OR role = 8 OR isCommercial = 1 OR isTeleOperateur = 1)
            ORDER BY a.nomContact, a.prenomContact ASC";

        $this->db->query($sql);
        $this->db->bind(':idBoiteMailF', $idBoiteMailF);

        return $this->db->resultSet();
    }

    public function getEmployeTicketWhatsapp($idBoiteWhatsappF)
    {
        $sql = "SELECT * 
            FROM $this->table_contactUser a
            JOIN $this->table_utilisateur  b ON a.idContact = b.idContactF
            JOIN $this->table_boite_whatsapp_contact c ON a.idContact = c.idContactF
            WHERE c.idBoiteWhatsappF = :idBoiteWhatsappF
            AND (role = 1 OR role = 2 OR role = 8 OR isCommercial = 1 OR isTeleOperateur = 1)
            ORDER BY a.nom, a.prenom ASC";

        $this->db->query($sql);
        $this->db->bind(':idBoiteWhatsappF', $idBoiteWhatsappF);

        return $this->db->resultSet();
    }

    public function getEmployeTicketSms($idBoiteSmsF)
    {
        $sql = "SELECT * 
            FROM $this->table_contactUser a
            JOIN $this->table_utilisateur  b ON a.idContact = b.idContactF
            JOIN $this->table_boite_sms_contact c ON a.idContact = c.idContactF
            WHERE c.idBoiteSmsF = :idBoiteSmsF
            AND (role = 1 OR role = 2 OR role = 8 OR isCommercial = 1 OR isTeleOperateur = 1)
            ORDER BY a.nomContact, a.prenomContact ASC";

        $this->db->query($sql);
        $this->db->bind(':idBoiteSmsF', $idBoiteSmsF);

        return $this->db->resultSet();
    }


    public function getEmployeWbccTicket()
    {
        $sql = "SELECT * FROM $this->table_contactUser a
        JOIN $this->table_utilisateur  b ON (a.idContact = b.idContactF)
        WHERE (role=1 OR role=2 OR role=8 OR isCommercial=1  OR isTeleOperateur = 1) 
        ORDER BY a.nomContact, a.prenomContact  ASC";
        $this->db->query($sql);
        return $this->db->resultSet();
    }

    public function checkAccessTicket($idContact)
    {
        $listEmploye = $this->getEmployeWbccTicket();
        $response = false;
        foreach ($listEmploye as $oneEmp) {
            if ($idContact == $oneEmp->idContact) {
                $response = true;
                break;
            }
        }
        if (!$response) {
            $sql = "SELECT * FROM $this->table_contactUser a
                    JOIN $this->table_utilisateur  b ON (a.idContact = b.idContactF)
                    WHERE (b.isInterne = 1 AND etatUesr=1) AND a.idContact='$idContact' ";
            $this->db->query($sql);
            $res = $this->db->single();
            if (!empty($res)) {
                $response = true;
            }
        }
        return $response;
    }

    public function getTicketBayId($idTicket)
    {
        $sql = "  SELECT a.*, b.idTicket as idParent, 
                b.numero as numeroParent,  l.idContact as idContactAffec, 
                l.nomContact as nomAffect, l.prenomContact as prenomAffect, m.prenomContact as prenomAuteurDemandeCloture, m.nomContact as nomAuteurDemandeCloture
                FROM $this->table_ticket a 
                LEFT OUTER JOIN $this->table_ticket b ON(a.idTicketF=b.idTicket)
               
                LEFT OUTER JOIN $this->table_contactUser l ON(a.idContactAffectF=l.idContact)
                LEFT OUTER JOIN $this->table_contactUser m ON(a.idAuteurDemandeCloture=m.idContact)
                WHERE a.idTicket='$idTicket'";

        $this->db->query($sql);
        $result = $this->db->single();
        return $result;
    }

    // public function getTicketByActivityEmail($idActivity)
    // {
    //     $sql = "  SELECT a.*, b.idTicket as idParent, 
    //             b.numero as numeroParent,  l.idContact as idContactAffec, 
    //             l.nom as nomAffect, l.prenom as prenomAffect, m.prenom as prenomAuteurDemandeCloture, m.nom as nomAuteurDemandeCloture
    //             FROM $this->table_ticket a 
    //             LEFT OUTER JOIN $this->table_ticket b ON(a.idTicketF=b.idTicket)

    //             LEFT OUTER JOIN $this->table_contact l ON(a.idContactAffectF=l.idContact)
    //             LEFT OUTER JOIN $this->table_contact m ON(a.idAuteurDemandeCloture=m.idContact)
    //             WHERE a.idTicket='$idTicket'";

    //     $this->db->query($sql);
    //     $result = $this->db->single();
    //     return $result;
    // }

    public function getAllContact($item = '')
    {
        $sql = "SELECT * FROM $this->table_contact ORDER BY nom,prenom ASC  ";
        // echo $sql; die();
        $this->db->query($sql);
        $result = $this->db->resultSet();
        return $result;
    }

    public function getAllConpany($item = '')
    {
        $sql = "SELECT * FROM $this->table_company ORDER BY name ASC  ";
        // echo $sql; die();
        $this->db->query($sql);
        $result = $this->db->resultSet();
        return $result;
    }

    public function getContactById($idContact)
    {
        $sql = " SELECT * FROM $this->table_contact WHERE idContact=$idContact";
        // echo $sql; die();
        $this->db->query($sql);
        $result = $this->db->single();
        return $result;
    }

    public function messageReaded($EmailId, $messageLu)
    {
        $sql = "UPDATE $this->table_ticket SET 
                messageNonLu = '0'
                WHERE EmailId = '$EmailId' ";
        $this->db->query($sql);
        $this->db->execute();
        // $messageLu-=1;
        $sql = "UPDATE $this->table_ticket SET 
                messageLu = '$messageLu'
                WHERE EmailId = '$EmailId' ";
        $this->db->query($sql);
        return $this->db->execute();
    }

    public function messageReadedMessage($MessageId, $messageLu)
    {
        $sql = "UPDATE $this->table_ticket SET 
                messageNonLu = '0'
                WHERE WhatsappMessageId = '$MessageId' ";
        $this->db->query($sql);
        $this->db->execute();
        // $messageLu-=1;
        $sql = "UPDATE $this->table_ticket SET 
                messageLu = '$messageLu'
                WHERE WhatsappMessageId = '$MessageId' ";
        $this->db->query($sql);
        return $this->db->execute();
    }

    public function messageReadedSms($SmsId, $messageLu)
    {
        $sql = "UPDATE $this->table_ticket SET 
                messageNonLu = '0'
                WHERE SmsId = '$SmsId' ";
        $this->db->query($sql);
        $this->db->execute();
        // $messageLu-=1;
        $sql = "UPDATE $this->table_ticket SET 
                messageLu = '$messageLu'
                WHERE SmsId = '$SmsId' ";
        $this->db->query($sql);
        return $this->db->execute();
    }

    public function chekSpamedContact($email)
    {
        $sql = "SELECT * FROM $this->table_ticket_contact_spamed 
                WHERE senderEmailAdress=:Email AND etat=1";
        $this->db->query($sql);
        $this->db->bind('Email', str_replace('&&slash&&', "'", $email), null);
        $res = $this->db->single();
        if (!empty($res)) {
            return true;
        } else {
            return false;
        }
    }

    public function spammerContact($senderName, $senderEmailAdress, $auteurSpam, $idAuteurCloture)
    {
        $sql = "SELECT * FROM $this->table_ticket_contact_spamed 
                WHERE senderEmailAdress='$senderEmailAdress'";
        $this->db->query($sql);
        $res = $this->db->single();
        $spamedDate = date('Y-m-d H:i:s');
        if (!empty($res)) {
            $sql = "UPDATE $this->table_ticket_contact_spamed SET etat=1, spamedDate = NOW(), auteurSpam='$auteurSpam'
             WHERE senderEmailAdress='$senderEmailAdress'  ";
            $this->db->query($sql);
            $this->db->execute();
        } else {
            $sql = "INSERT INTO $this->table_ticket_contact_spamed(senderName,senderEmailAdress,spamedDate,etat,auteurSpam)
                        VALUES(:senderName,:senderEmailAdress,:spamedDate,:etat,:auteurSpam)";
            $this->db->query($sql);
            $this->db->bind('senderName', $senderName, null);
            $this->db->bind('senderEmailAdress', $senderEmailAdress, null);
            $this->db->bind('spamedDate', $spamedDate, null);
            $this->db->bind('etat', 1, null);
            $this->db->bind('auteurSpam', $auteurSpam, null);
            $this->db->execute();
        }

        $sql = "UPDATE $this->table_ticket SET statut=2, auteurCloture='$auteurSpam', idAuteurCloture='$idAuteurCloture', DateCloture='$spamedDate', commentaire= 'Le ticket a été fermé automatiquement en raison de spam du contact.'
             WHERE EmailSender='$senderEmailAdress' AND statut <>2 ";
        $this->db->query($sql);
        $this->db->execute();

        return true;
    }

    public function findLineProgramme($dateDebut, $dateFin)
    {
        $sql = "SELECT * FROM $this->table_ticket_programme
                WHERE dateDebut='$dateDebut' AND dateFin='$dateFin' ";
        $this->db->query($sql);
        $response = $this->db->single();

        return $response;
    }

    public function findLinesProgrammePeriode($dateDebut, $dateFin)
    {
        $sql = "SELECT * FROM $this->table_ticket_programme
                WHERE dateDebut>='$dateDebut' AND dateFin<='$dateFin' ";
        $this->db->query($sql);
        $response = $this->db->resultSet();

        return $response;
    }

    public function findLineProgrammeEmploye($idContact, $dateDebut = '', $dateFin = '')
    {
        $sql = "SELECT * FROM $this->table_ticket_programme
                WHERE employePrincipal='$idContact' ";
        if ($dateDebut != '') {
            $sql .= " AND dateDebut >= '$dateDebut' ";
        }

        if ($dateFin != '') {
            $sql .= " AND dateDebut <= '$dateFin' ";
        }
        $sql .= ' ORDER BY dateDebut ASC ';
        $this->db->query($sql);
        $response = $this->db->resultSet();
        return $response;
    }

    public function getAllOpportunity()
    {
        $sql = "SELECT a.*, c.nom, c.prenom FROM $this->table_opportunity a
              LEFT OUTER JOIN $this->table_utilisateur  b ON(b.matricule=a.gestionnaire)
              LEFT OUTER JOIN $this->table_contact c ON(c.idContact=b.idContactF)
              ORDER BY a.name DESC
            ";
        $this->db->query($sql);
        $response = $this->db->resultSet();
        return $response;
    }

    public function getEmployeAstreinte($date)
    {
        $dateFin = $date . ' 18:00:00';
        $timestamp = strtotime($dateFin);
        $timestampHier = $timestamp - 86400;
        $dateDebut = date('Y-m-d H:i:s', $timestampHier);
        $sql = "SELECT * FROM $this->table_ticket_programme WHERE dateDebut>='$dateDebut' AND dateFin<='$dateFin' ";
        $this->db->query($sql);
        $response = $this->db->single();
        return !empty($response) ? $response->employePrincipal : 0;
    }

    public function saveProgramme($dateDebut, $dateFin, $responsabilite, $employe, $auteur, $idBoiteMail)
    {
        if ($responsabilite == 1) {
            $employePrincipal = $employe;
            $employeSecondaire = null;
        } else {
            $employePrincipal = null;
            $employeSecondaire = $employe;
        }

        $res = $this->findLineProgramme($dateDebut, $dateFin);

        if (!empty($res)) {
            if ($responsabilite == 1) {
                $sql = "UPDATE $this->table_ticket_programme 
                    SET employePrincipal = :employePrincipal,
                        auteur = :auteur,
                        idBoiteMailF = :idBoiteMail
                    WHERE dateDebut = :dateDebut 
                      AND dateFin = :dateFin";
            } else {
                $sql = "UPDATE $this->table_ticket_programme 
                    SET employeSecondaire = :employeSecondaire,
                        auteur = :auteur,
                        idBoiteMailF = :idBoiteMail
                    WHERE dateDebut = :dateDebut 
                      AND dateFin = :dateFin";
            }

            $this->db->query($sql);
            $this->db->bind(':employePrincipal', $employePrincipal);
            $this->db->bind(':employeSecondaire', $employeSecondaire);
            $this->db->bind(':auteur', $auteur);
            $this->db->bind(':idBoiteMail', $idBoiteMail);
            $this->db->bind(':dateDebut', $dateDebut);
            $this->db->bind(':dateFin', $dateFin);
            $this->db->execute();
        } else {
            $sql = "INSERT INTO $this->table_ticket_programme 
                    (dateDebut, dateFin, employePrincipal, employeSecondaire, auteur, idBoiteMailF)
                VALUES 
                    (:dateDebut, :dateFin, :employePrincipal, :employeSecondaire, :auteur, :idBoiteMail)";
            $this->db->query($sql);
            $this->db->bind(':dateDebut', $dateDebut);
            $this->db->bind(':dateFin', $dateFin);
            $this->db->bind(':employePrincipal', $employePrincipal);
            $this->db->bind(':employeSecondaire', $employeSecondaire);
            $this->db->bind(':auteur', $auteur);
            $this->db->bind(':idBoiteMail', $idBoiteMail);
            $this->db->execute();
        }

        $ticketToUpdateSousjascence = $this->getTicketsBetweenDates($dateDebut, $dateFin);


        if ($responsabilite == 1) {
            foreach ($ticketToUpdateSousjascence as $tick) {
                $sql = "UPDATE $this->table_ticket 
                    SET sousJascentPrincipal = :employePrincipal 
                    WHERE idTicket = :idTicket";
                $this->db->query($sql);
                $this->db->bind(':employePrincipal', $employePrincipal);
                $this->db->bind(':idTicket', $tick->idTicket);
                $this->db->execute();
            }
        } else {
            foreach ($ticketToUpdateSousjascence as $tick) {
                $sql = "UPDATE $this->table_ticket 
                    SET sousJascentScondaire = :employeSecondaire 
                    WHERE idTicket = :idTicket";
                $this->db->query($sql);
                $this->db->bind(':employeSecondaire', $employeSecondaire);
                $this->db->bind(':idTicket', $tick->idTicket);
                $this->db->execute();
            }
        }

        return true;
    }


    public function saveProgrammeWhatsapp($dateDebut, $dateFin, $responsabilite, $employe, $auteur, $idBoiteWhatsapp)
    {
        if ($responsabilite == 1) {
            $employePrincipal = $employe;
            $employeSecondaire = null;
        } else {
            $employePrincipal = null;
            $employeSecondaire = $employe;
        }

        $res = $this->findLineProgramme($dateDebut, $dateFin);

        if (!empty($res)) {
            if ($responsabilite == 1) {
                $sql = "UPDATE $this->table_ticket_programme 
                    SET employePrincipal = :employePrincipal,
                        auteur = :auteur,
                        idBoiteWhatsappF = :idBoiteWhatsapp
                    WHERE dateDebut = :dateDebut 
                      AND dateFin = :dateFin";
            } else {
                $sql = "UPDATE $this->table_ticket_programme 
                    SET employeSecondaire = :employeSecondaire,
                        auteur = :auteur,
                        idBoiteWhatsappF = :idBoiteWhatsapp
                    WHERE dateDebut = :dateDebut 
                      AND dateFin = :dateFin";
            }

            $this->db->query($sql);
            $this->db->bind(':employePrincipal', $employePrincipal);
            $this->db->bind(':employeSecondaire', $employeSecondaire);
            $this->db->bind(':auteur', $auteur);
            $this->db->bind(':idBoiteWhatsapp', $idBoiteWhatsapp);
            $this->db->bind(':dateDebut', $dateDebut);
            $this->db->bind(':dateFin', $dateFin);
            $this->db->execute();
        } else {
            $sql = "INSERT INTO $this->table_ticket_programme 
                    (dateDebut, dateFin, employePrincipal, employeSecondaire, auteur, idBoiteWhatsappF)
                VALUES 
                    (:dateDebut, :dateFin, :employePrincipal, :employeSecondaire, :auteur, :idBoiteWhatsapp)";
            $this->db->query($sql);
            $this->db->bind(':dateDebut', $dateDebut);
            $this->db->bind(':dateFin', $dateFin);
            $this->db->bind(':employePrincipal', $employePrincipal);
            $this->db->bind(':employeSecondaire', $employeSecondaire);
            $this->db->bind(':auteur', $auteur);
            $this->db->bind(':idBoiteWhatsapp', $idBoiteWhatsapp);
            $this->db->execute();
        }

        $ticketToUpdateSousjascence = $this->getTicketsBetweenDates($dateDebut, $dateFin);


        if ($responsabilite == 1) {
            foreach ($ticketToUpdateSousjascence as $tick) {
                $sql = "UPDATE $this->table_ticket 
                    SET sousJascentPrincipal = :employePrincipal 
                    WHERE idTicket = :idTicket";
                $this->db->query($sql);
                $this->db->bind(':employePrincipal', $employePrincipal);
                $this->db->bind(':idTicket', $tick->idTicket);
                $this->db->execute();
            }
        } else {
            foreach ($ticketToUpdateSousjascence as $tick) {
                $sql = "UPDATE $this->table_ticket 
                    SET sousJascentScondaire = :employeSecondaire 
                    WHERE idTicket = :idTicket";
                $this->db->query($sql);
                $this->db->bind(':employeSecondaire', $employeSecondaire);
                $this->db->bind(':idTicket', $tick->idTicket);
                $this->db->execute();
            }
        }

        return true;
    }

    public function saveProgrammeSms($dateDebut, $dateFin, $responsabilite, $employe, $auteur, $idBoiteSms)
    {
        if ($responsabilite == 1) {
            $employePrincipal = $employe;
            $employeSecondaire = null;
        } else {
            $employePrincipal = null;
            $employeSecondaire = $employe;
        }

        $res = $this->findLineProgramme($dateDebut, $dateFin);

        if (!empty($res)) {
            if ($responsabilite == 1) {
                $sql = "UPDATE $this->table_ticket_programme 
                    SET employePrincipal = :employePrincipal,
                        auteur = :auteur,
                        idBoiteSmsF = :idBoiteSms
                    WHERE dateDebut = :dateDebut 
                      AND dateFin = :dateFin";
            } else {
                $sql = "UPDATE $this->table_ticket_programme 
                    SET employeSecondaire = :employeSecondaire,
                        auteur = :auteur,
                        idBoiteSmsF = :idBoiteSms
                    WHERE dateDebut = :dateDebut 
                      AND dateFin = :dateFin";
            }

            $this->db->query($sql);
            $this->db->bind(':employePrincipal', $employePrincipal);
            $this->db->bind(':employeSecondaire', $employeSecondaire);
            $this->db->bind(':auteur', $auteur);
            $this->db->bind(':idBoiteSms', $idBoiteSms);
            $this->db->bind(':dateDebut', $dateDebut);
            $this->db->bind(':dateFin', $dateFin);
            $this->db->execute();
        } else {
            $sql = "INSERT INTO $this->table_ticket_programme 
                    (dateDebut, dateFin, employePrincipal, employeSecondaire, auteur, idBoiteSmsF)
                VALUES 
                    (:dateDebut, :dateFin, :employePrincipal, :employeSecondaire, :auteur, :idBoiteSms)";
            $this->db->query($sql);
            $this->db->bind(':dateDebut', $dateDebut);
            $this->db->bind(':dateFin', $dateFin);
            $this->db->bind(':employePrincipal', $employePrincipal);
            $this->db->bind(':employeSecondaire', $employeSecondaire);
            $this->db->bind(':auteur', $auteur);
            $this->db->bind(':idBoiteSms', $idBoiteSms);
            $this->db->execute();
        }

        $ticketToUpdateSousjascence = $this->getTicketsBetweenDates($dateDebut, $dateFin);


        if ($responsabilite == 1) {
            foreach ($ticketToUpdateSousjascence as $tick) {
                $sql = "UPDATE $this->table_ticket 
                    SET sousJascentPrincipal = :employePrincipal 
                    WHERE idTicket = :idTicket";
                $this->db->query($sql);
                $this->db->bind(':employePrincipal', $employePrincipal);
                $this->db->bind(':idTicket', $tick->idTicket);
                $this->db->execute();
            }
        } else {
            foreach ($ticketToUpdateSousjascence as $tick) {
                $sql = "UPDATE $this->table_ticket 
                    SET sousJascentScondaire = :employeSecondaire 
                    WHERE idTicket = :idTicket";
                $this->db->query($sql);
                $this->db->bind(':employeSecondaire', $employeSecondaire);
                $this->db->bind(':idTicket', $tick->idTicket);
                $this->db->execute();
            }
        }

        return true;
    }

    public function getTicketsBetweenDates($dateDebut, $dateFin)
    {
        return $this->getListTicketFiltre(
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            2,
            '',
            $dateDebut,
            $dateFin,
            '',
            '',
            '',
            '',
            '',
            0,
            '',
            NULL,
            NULL,
            '',
            '',
            '',
            '',
            '',
            0,
            0
        );
    }



    public function saveOpportunity($idTicket, $idOpportunityF)
    {
        $sql = "UPDATE $this->table_ticket SET idOpportunityF='$idOpportunityF'
        WHERE idTicket ='$idTicket' ";
        $this->db->query($sql);
        return $this->db->execute();
    }

    public function saveContactAffect($idTicket, $idContactAffectF)
    {
        $sql = "UPDATE $this->table_ticket SET idContactAffectF='$idContactAffectF'
        WHERE idTicket ='$idTicket' ";
        $this->db->query($sql);
        return $this->db->execute();
    }

    public function encryptMessage($message)
    {
        $encryptedMessage = openssl_encrypt(ENCRYPTY_SECURE_VAL . $message . ENCRYPTY_SECURE_VAL, ENCRYPTY_ALGORITHM, ENCRYPTY_KEY, 0, ENCRYPTY_IV);
        return str_replace('/', ENCRYPTY_REPLACE_SLASH, $encryptedMessage);
    }

    public function decrypetMessage($encryptedMessage)
    {
        $encryptedMessage = str_replace(ENCRYPTY_REPLACE_SLASH, '/', $encryptedMessage);
        $clear_vam = openssl_decrypt($encryptedMessage, ENCRYPTY_ALGORITHM, ENCRYPTY_KEY, 0, ENCRYPTY_IV);
        return substr($clear_vam, strlen(ENCRYPTY_SECURE_VAL), -strlen(ENCRYPTY_SECURE_VAL));
    }

    public function findContactByEmail($emailContact)
    {
        $sql = "SELECT * FROM $this->table_contact WHERE email = :email";
        $this->db->query($sql);
        $this->db->bind('email', $emailContact, null);
        return $this->db->single();
    }

    public function findCompanyByEmail($email)
    {
        $sql = "SELECT * FROM $this->table_company WHERE email =:email";
        $this->db->query($sql);
        $this->db->bind('email', $email, null);
        return $this->db->single();
    }

    public function fichExistContact($contact)
    {
        $sql = "  SELECT * FROM $this->table_contact
                WHERE (tel = '" . $contact['tel'] . "' AND (tel <> '' OR telC <> NULL OR tel <> ' '))
                AND    (email = '" . $contact['emailContact'] . "' AND (email <> '' OR email <> NULL OR email <> ' '))
                AND    (nom = '" . $contact['nom'] . "' AND (nom <> '' OR nom <> NULL OR nom <> ' '))
                AND    (prenom = '" . $contact['prenom'] . "' AND (prenom <> '' OR prenom <> NULL OR prenom <> ' '))
               ";

        $this->db->query($sql);
        return $this->db->resultSet();
    }

    public function addContact($contact, $idAuteur)
    {
        $res = $this->fichExistContact($contact);
        if (empty($res)) {
            $numeroContact = 'CON' . date('dmYHis') . $idAuteur;
            $fullName = $contact['prenom'] . ' ' . $contact['nom'];
            $sql = "INSERT INTO $this->table_contact(
                numeroContact, 
                nom, 
                prenom, 
                fullName, 
                tel, 
                emailContact, 
                adresseContact, 
                codePostalContact,   
                villeContact, 
                statut, 
                civilite, 
                copieCNI, 
                copieCA, 
                copieTP, 
                commentaireCNI, 
                commentaireCA, 
                commentaireTP, 
                skype, 
                whatsapp
                ) 
            VALUES (
                :numeroContact, 
                :nom, 
                :prenom, 
                :fullName, 
                :tel, 
                :emailContact, 
                :adresseContact, 
                :codePostalContact,   
                :villeContact, 
                :statut, 
                :civiliteContact, 
                :copieCNI, 
                :copieCA, 
                :copieTP, 
                :commentaireCNI, 
                :commentaireCA, 
                :commentaireTP, 
                :skype, 
                :whatsapp
            )";

            $this->db->query($sql);
            $this->db->bind('numeroContact', $numeroContact, null);
            $this->db->bind('nom', $contact['nom'], null);
            $this->db->bind('prenom', $contact['prenom'], null);
            $this->db->bind('fullName', $fullName, null);
            $this->db->bind('tel', $contact['tel'], null);
            $this->db->bind('emailContact', $contact['emailContact'], null);
            $this->db->bind('adresseContact', $contact['adresseContact'], null);
            $this->db->bind('codePostalContact', $contact['codePostalContact'], null);
            $this->db->bind('villeContact', $contact['villeContact'], null);
            $this->db->bind('statut', $contact['statut'], null);
            $this->db->bind('civiliteContact', $contact['civiliteContact'], null);
            $this->db->bind('copieCNI', $contact['copieCNI'], null);
            $this->db->bind('copieCA', $contact['copieCA'], null);
            $this->db->bind('copieTP', $contact['copieTP'], null);
            $this->db->bind('commentaireCNI', $contact['commentaireCNI'], null);
            $this->db->bind('commentaireCA', $contact['commentaireCA'], null);
            $this->db->bind('commentaireTP', $contact['commentaireTP'], null);
            $this->db->bind('skype', $contact['skype'], null);
            $this->db->bind('whatsapp', $contact['whatsapp'], null);
            $this->db->execute();

            $this->db->query("SELECT * FROM `$this->table_contact` WHERE numeroContact = '$numeroContact' ");
            $response = $this->db->single();
            return array(true, $response);
        } else {
            return array(false, $res[0]);
        }
    }

    public function saveDocOp($opportunity, $attachments, $createDate)
    {
        $index = 0;
        foreach ($attachments as $attachment) {
            if ($attachment->name != 'undefined') {
                $index++;
                $CDLateDate = explode(' ', $createDate)[0];
                $CDLateHeure = explode(' ', $createDate)[1];
                $CDLate = str_replace('-', '', $CDLateDate);
                $CD = substr($CDLate, 6, 2) . substr($CDLate, 4, 2) . substr($CDLate, 0, 4) . str_replace(':', '', $CDLateHeure);
                $attachmentName = $attachment->getName();

                $numeroDocument = 'DOC' . $CD . $opportunity->idOpportunity . $index;
                $nomDocument = !strstr($attachmentName, $opportunity->name) ? $opportunity->name . '_' . $attachmentName : $attachmentName;
                $urlDocument = !strstr($attachmentName, $opportunity->name) ? $opportunity->name . '_' . $attachmentName : $attachmentName;

                $nomDocument = mb_convert_encoding($nomDocument, 'UTF-8', 'UTF-8');
                $urlDocument = mb_convert_encoding($urlDocument, 'UTF-8', 'UTF-8');

                $sql = "SELECT * FROM $this->table_document WHERE urlDocument=:urlDocument ";
                $this->db->query($sql);
                $this->db->bind('urlDocument', $nomDocument, null);
                $line = $this->db->single();

                if (empty($line)) {
                    // 1 - suavegarder le fichier dans document OP
                    if (!file_exists('../../documents/opportunite/' . $nomDocument)) {
                        file_put_contents('../../documents/opportunite/' . $nomDocument, $attachment->getContent());
                    }

                    // 2- enregistrer la référence dans table document et retourner l'id de la ligne inséré
                    $this->db->query("INSERT INTO $this->table_document (numeroDocument, nomDocument,urlDocument, createDate,  source, publie) 
                                    VALUES (:numeroDocument, :nomDocument, :urlDocument, :createDate,  :source, :publie)");

                    $this->db->bind('numeroDocument', $numeroDocument, null);
                    $this->db->bind('nomDocument', $nomDocument, null);
                    $this->db->bind('urlDocument', $urlDocument, null);
                    $this->db->bind('createDate', $createDate, null);
                    $this->db->bind('source', 'EMAIL', null);
                    $this->db->bind('publie', 0, null);
                    $this->db->execute();

                    // 3- enregistrer dans la table domument OP

                    $this->db->query("SELECT * FROM $this->table_opportunity_document WHERE numeroOpportunityF =:numeroOpportunityF AND numeroDocumentF =:numeroDocumentF");
                    $this->db->bind('numeroOpportunityF', $opportunity->numeroOpportunity, null);
                    $this->db->bind('numeroDocumentF', $numeroDocument, null);
                    if ($this->db->single() == false) {
                        $document = $this->getItemByGuid('wbccgroup_document', 'numeroDocument', $numeroDocument);
                        if ($opportunity && $document) {
                            $this->db->query("SELECT * FROM $this->table_opportunity_document WHERE idOpportunityF =:idOpportunity AND idDocumentF =:idDocument");
                            $this->db->bind('idOpportunity', $opportunity->idOpportunity, null);
                            $this->db->bind('idDocument', $document->idDocument, null);
                            if ($this->db->single() == false) {
                                $this->db->query("INSERT INTO $this->table_opportunity_document (numeroOpportunityF, numeroDocumentF, idDocumentF, idOpportunityF) VALUES (:numeroOpportunityF, :numeroDocumentF,  :idDocumentF, :idOpportunityF)");
                                $this->db->bind('numeroDocumentF', $numeroDocument, null);
                                $this->db->bind('numeroOpportunityF', $opportunity->numeroOpportunity, null);
                                $this->db->bind('idDocumentF', $document->idDocument, null);
                                $this->db->bind('idOpportunityF', $opportunity->idOpportunity, null);
                                $this->db->execute();
                            }
                        }
                    }
                }
            }
        }
    }

    public function getItemByGuid($nomTable, $col, $value)
    {
        $this->db->query("SELECT * FROM $nomTable WHERE $col = :numero");
        $this->db->bind('numero', $value, null);
        $data = $this->db->single();
        return $data;
    }

    /* NEW **************************** */

    public function getSiteUser($idSite)
    {
        $sql = "SELECT * FROM $this->table_site WHERE idSite=:idSite ";
        $this->db->query($sql);
        $this->db->bind('idSite', $idSite, null);
        $data = $this->db->single();
        return $data;
    }

    public function getSites()
    {
        $sql = "SELECT * FROM $this->table_site WHERE etatSite=1 ORDER BY nomSite ";
        $this->db->query($sql);
        $data = $this->db->resultSet();
        return $data;
    }

    // PAPIII

    /**
     * Récupère les e-mails liées à un contexte donné (société ou contact)
     *
     * @param string $contextType Type de contexte ('company' ou 'contact')
     * @param int    $contextId   ID du contexte
     * @return array Tableau des e-mails
     */
    public function getEmailsByContext($contextType, $contextId)
    {
        // Requête de base qui combine les informations des deux tables
        $sql = "SELECT 
                    e.idTicketEmailSvg, e.expediteur, e.destinataire, e.dateEmail, 
                    e.objetEmail, e.entrantSortant, e.idCompanyF as emailCompanyId,
                    t.idTicket, t.numero as numero, t.statut, t.dateMAJ, 
                    t.DateFin, t.EmailId, t.idCompanyF as ticketCompanyId
                FROM $this->table_ticket_email_svg  e, $this->table_ticket t WHERE e.messageID = t.EmailId
                AND 1=1 ";

        // Filtre selon le contexte
        if ($contextType == 'company') {
            // Rechercher les emails liés à cette société dans l'une ou l'autre des tables
            $sql .= ' AND (e.idCompanyF = :contextId OR t.idCompanyF = :contextId) ';
        } elseif ($contextType == 'contact') {
            // Pour un contact, utiliser l'ID de contact dans la table $this->table_ticket
            $sql .= ' AND t.idContactAffectF = :contextId ';
        }
        $sql .= ' ORDER BY e.dateEmail DESC';
        // var_dump($sql);
        $this->db->query($sql);
        $this->db->bind('contextId', $contextId, null);

        return $this->db->resultSet();
    }

    public function getAppelByContext($contextType, $contextId)
    {
        // $sql = "SELECT
        //             a.idAppel, a.numeroAppel, a.numTelEmetteur, a.numTelRecepteur,
        //             a.dureeAppel, a.dureeConversation, a.commentaireAppel,
        //             a.dateDebutAppel, a.dateFinAppel, a.auteurAppel, a.typeAppel,
        //             a.firstAgent, a.lastAgent, a.sourceAppel, a.indiceAppel
        //         FROM ges_appel a
        //         WHERE 1=1 ";

        // // Filtre selon le contexte
        // if ($contextType == 'company') {
        //     // Rechercher les appels liés à cette société
        //     $sql .= " AND a.idCompanyF = :contextId ";
        // } elseif ($contextType == 'contact') {
        //     // Pour un contact, utiliser l'ID de contact
        //     $sql .= " AND a.idContactF = :contextId ";
        // }

        // $sql .= " ORDER BY a.dateDebutAppel DESC";

        // $this->db->query($sql);
        // $this->db->bind('contextId', $contextId, null);

        return [];
    }

    public function countEmails($idGestionnaire, $dateFilters, $entityType)
    {
        $contextType = ($entityType == 'all') ? '' : $entityType;
        $contextId = '';  // Pas de filtre par ID spécifique pour le tableau de bord global

        // Construire la requête SQL pour compter les emails
        $sql = "SELECT COUNT(*) as count 
            FROM $this->table_ticket_email_svg  e
            LEFT JOIN $this->table_ticket t ON e.messageID = t.EmailId
            WHERE 1=1 ";

        // Filtre par ges_tionnaire (expéditeur interne)
        if (!empty($idGestionnaire)) {
            $sql .= ' AND e.idExpediteurInterne = :idGestionnaire ';
        }

        // Filtre par type d'entité
        // if ($contextType == 'company') {
        //     $sql .= " AND (e.idCompanyF IS NOT NULL OR t.idCompanyF IS NOT NULL) ";
        // } elseif ($contextType == 'contact') {
        //     $sql .= " AND t.idContactAffectF IS NOT NULL ";
        // }

        // Filtre par date
        if ($dateFilters['periode'] != 'all' && !empty($dateFilters['startDate']) && !empty($dateFilters['endDate'])) {
            $sql .= ' AND e.dateEmail BETWEEN :startDate AND :endDate ';
        }

        // Exécuter la requête
        $db = new Database();
        $db->query($sql);

        if (!empty($idGestionnaire)) {
            $db->bind('idGestionnaire', $idGestionnaire, null);
        }

        if ($dateFilters['periode'] != 'all' && !empty($dateFilters['startDate']) && !empty($dateFilters['endDate'])) {
            $db->bind('startDate', $dateFilters['startDate'], null);
            $db->bind('endDate', $dateFilters['endDate'], null);
        }

        $result = $db->single();
        return $result->count ?? 0;
    }

    // Méthode pour compter les appels selon les filtres
    public function countAppels($idGestionnaire, $dateFilters, $entityType)
    {
        $contextType = ($entityType == 'all') ? '' : $entityType;

        // Construire la requête SQL pour compter les appels
        $sql = "SELECT COUNT(*) as count 
            FROM ges_appel a
            WHERE 1=1 ";

        // Filtre par ges_tionnaire (auteur de l'appel)
        if (!empty($idGestionnaire)) {
            $sql .= ' AND a.idAuteurAppel = :idGestionnaire ';
        }

        // Filtre par type d'entité
        // if ($contextType == 'company') {
        //     $sql .= " AND a.idCompanyF IS NOT NULL ";
        // } elseif ($contextType == 'contact') {
        //     $sql .= " AND a.idContactF IS NOT NULL ";
        // }

        // Filtre par date
        if ($dateFilters['periode'] != 'all' && !empty($dateFilters['startDate']) && !empty($dateFilters['endDate'])) {
            $sql .= ' AND a.dateDebutAppel >= :startDate AND  a.dateFinAppel <= :endDate ';
        }

        // Exécuter la requête
        $db = new Database();
        $db->query($sql);

        if (!empty($idGestionnaire)) {
            $db->bind('idGestionnaire', $idGestionnaire, null);
        }

        if ($dateFilters['periode'] != 'all' && !empty($dateFilters['startDate']) && !empty($dateFilters['endDate'])) {
            $db->bind('startDate', $dateFilters['startDate'], null);
            $db->bind('endDate', $dateFilters['endDate'], null);
        }

        $result = $db->single();
        return $result->count ?? 0;
    }

    // Méthode pour compter les messages selon les filtres (si vous avez une table pour les messages)
    public function countMessages($idGestionnaire, $dateFilters, $entityType)
    {
        // Si vous n'avez pas encore de table pour les messages, vous pouvez conserver une estimation
        // Vous pourriez adapter cette méthode plus tard quand vous aurez une table pour les messages

        // Base de données fictive des messages par ges_tionnaire
        $data = [
            '1' => 12,
            '2' => 14,
            '3' => 9,
            '4' => 13,
            '5' => 8,
            '6' => 11
        ];

        // Facteur de modification en fonction de la période
        $facteur = 1.0;
        if (isset($dateFilters['startDate']) && isset($dateFilters['endDate'])) {
            $start = new DateTime($dateFilters['startDate']);
            $end = new DateTime($dateFilters['endDate']);
            $diff = $start->diff($end);

            if ($diff->days == 0) {  // Aujourd'hui
                $facteur = 0.2;
            } elseif ($diff->days <= 7) {  // Semaine
                $facteur = 0.6;
            } elseif ($diff->days <= 31) {  // Mois
                $facteur = 0.8;
            }
        }

        // Facteur supplémentaire en fonction du type d'entité
        $facteurEntite = 1.0;
        if ($entityType == 'company') {
            $facteurEntite = 0.6;
        } elseif ($entityType == 'contact') {
            $facteurEntite = 0.4;
        }

        // Si ges_tionnaire spécifié, retourner sa valeur ajustée
        if ($idGestionnaire && isset($data[$idGestionnaire])) {
            return round($data[$idGestionnaire] * $facteur * $facteurEntite);
        }

        // Sinon, retourner le total ajusté
        $total = array_sum($data);
        return 0;
    }

    public function getAllTickets()
    {
        $sql = "SELECT * FROM $this->table_ticket_email_svg  ts, $this->table_ticket t WHERE ts.messageID = t.EmailId ORDER BY dateEmail DESC";
        $this->db->query($sql);
        return $this->db->resultSet();
    }

    /**
     * Compte les communications (emails, appels, messages) dans $this->table_ticket
     *
     * Conditions acceptées :
     * - 'realisedBy'  => id ou nom de l'auteur (selon ta colonne de référence)
     * - 'type'        => 'mail' | 'appel' | 'message'
     * - 'startDate'   => filtre date >= (utilise DateCreation)
     * - 'endDate'     => filtre date <= (utilise DateCreation)
     *
     * Retourne int
     */
    public function countCommunications($conditions = [])
    {
        $where = [];
        $bindings = [];

        // Type => correspondance avec categorie
        if (!empty($conditions['type'])) {
            switch ($conditions['type']) {
                case 'mail':
                    $where[] = 'categorie = 1';
                    break;
                case 'whatsapp':
                    $where[] = 'categorie = 2';
                    break;
                case 'message':
                    $where[] = 'categorie = 3';
                    break;
            }
        }

        // Filtre utilisateur (par auteurCreation ou idAuteurCloture par ex.)
        // if ($conditions['type'] != "mail" && !empty($conditions['realisedBy'])) {
        //     $where[] = "(auteurCreation = :realisedBy OR idAuteurCloture = :realisedBy)";
        //     $bindings['realisedBy'] = $conditions['realisedBy'];
        // }

        // Période (sur DateCreation qui contient timestamp)
        if (!empty($conditions['startDate'])) {
            $where[] = 'DateCreation >= :startDate';
            $bindings['startDate'] = $conditions['startDate'];
        }
        if (!empty($conditions['endDate'])) {
            $end = $conditions['endDate'];
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
                $end .= ' 23:59:59';
            }
            $where[] = 'DateCreation <= :endDate';
            $bindings['endDate'] = $end;
        }

        $sql = "SELECT COUNT(*) as cnt FROM $this->table_ticket";
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $this->db->query($sql);
        foreach ($bindings as $k => $v) {
            $this->db->bind($k, $v, null);
        }

        $row = $this->db->single();
        return $row ? intval($row->cnt) : 0;
    }

    // public function getTicketSmsCountsByAuteurAndDate($auteur, $filters)
    // {

    //     $query = "SELECT 
    //             SUM(CASE WHEN entrantSortant = 1 THEN 1 ELSE 0 END) AS totalSmsEntrant,
    //             SUM(CASE WHEN entrantSortant = 2 THEN 1 ELSE 0 END) AS totalSmsSortant
    //           FROM $this->table_ticket_sms_svg
    //           WHERE auteur = :auteur';

    //     // Ajout du filtre de date
    //     if (!empty($filters['startDate']) && !empty($filters['endDate'])) {
    //         $query .= ' AND DATE(dateMessage) BETWEEN :startDate AND :endDate';
    //     }

    //     $this->db->query($query);
    //     $this->db->bind(':auteur', value: $auteur);

    //     if (!empty($filters['startDate']) && !empty($filters['endDate'])) {
    //         $this->db->bind(':startDate', $filters['startDate']);
    //         $this->db->bind(':endDate', $filters['endDate']);
    //     }

    //     return $this->db->single();
    // }

    public function getActivityPivotByOrganizerAndType($filters = [])
    {
        // 1️⃣ Récupérer la liste des activityType distincts
        $this->db->query("SELECT DISTINCT activityType FROM $this->table_activity WHERE (isDeleted = 0 OR isDeleted IS NULL)");
        $types = $this->db->resultSet();

        // 2️⃣ Construire dynamiquement les colonnes SUM(CASE WHEN ...)
        $columns = [];
        foreach ($types as $type) {
            $colName = str_replace([' ', '-', "'"], '_', $type->activityType);
            $columns[] = "SUM(CASE WHEN activityType = '" . addslashes($type->activityType) . "' THEN 1 ELSE 0 END) AS `" . $colName . "`";
        }

        // 3️⃣ Construire la requête principale
        $query = "SELECT organizer, " . implode(", ", $columns) . " FROM $this->table_activity";

        // Conditions dynamiques
        $conditions = ["isDeleted = 0 OR isDeleted IS NULL"];

        if (!empty($filters['startDate']) && !empty($filters['endDate'])) {
            $conditions[] = "DATE(createDate) BETWEEN :startDate AND :endDate";
        }

        if (!empty($conditions)) {
            $query .= " WHERE " . implode(" AND ", $conditions);
        }

        $query .= " GROUP BY organizer ORDER BY organizer ASC";

        // 4️⃣ Préparer la requête
        $this->db->query($query);

        // 5️⃣ Lier uniquement les dates
        if (!empty($filters['startDate']) && !empty($filters['endDate'])) {
            $this->db->bind(':startDate', $filters['startDate']);
            $this->db->bind(':endDate', $filters['endDate']);
        }

        // 6️⃣ Exécution
        return $this->db->resultSet();
    }


    public function getActivityCountsByOrganizerAndType($organizer = null, $filters = [])
    {
        $query = "SELECT 
                organizer,
                activityType,
                COUNT(*) AS total
              FROM activities
              WHERE 1=1";

        // 🔹 Filtrer par organizer si fourni
        if (!empty($organizer)) {
            $query .= " AND organizer = :organizer";
        }

        // 🔹 Filtrer par date de création si les bornes existent
        if (!empty($filters['startDate']) && !empty($filters['endDate'])) {
            $query .= " AND DATE(createDate) BETWEEN :startDate AND :endDate";
        }

        // 🔹 Exclure les activités supprimées
        // $query .= " AND (isDeleted = 0 OR isDeleted IS NULL)";

        // 🔹 Groupement et tri
        $query .= " GROUP BY organizer, activityType
                ORDER BY organizer ASC, total DESC";

        $this->db->query($query);

        // 🔹 Liaison des paramètres
        if (!empty($organizer)) {
            $this->db->bind(':organizer', $organizer);
        }

        if (!empty($filters['startDate']) && !empty($filters['endDate'])) {
            $this->db->bind(':startDate', $filters['startDate']);
            $this->db->bind(':endDate', $filters['endDate']);
        }

        // 🔹 Récupération de tous les résultats
        return $this->db->resultSet();
    }


    public function getTicketSmsCountsByAuteurAndDate($idBoiteSmsF = '', $filters = [])
    {
        $query = "SELECT 
                SUM(CASE WHEN entrantSortant = 1 THEN 1 ELSE 0 END) AS totalEntrant,
                SUM(CASE WHEN entrantSortant = 2 THEN 1 ELSE 0 END) AS totalSortant,
                COUNT(*) AS total";

        // Si idBoiteSmsF est fourni, on ajoute le filtre
        if (!empty($idBoiteSmsF)) {
            $query .= ", idBoiteSmsF";
        }

        $query .= " FROM $this->table_ticket_sms_svg WHERE 1=1";

        // Filtrer par idBoiteSmsF uniquement si spécifié
        if (!empty($idBoiteSmsF)) {
            $query .= " AND idBoiteSmsF = :idBoiteSmsF";
        }

        // Filtrer par date si période définie
        if (!empty($filters['startDate']) && !empty($filters['endDate'])) {
            $query .= " AND DATE(dateMessage) BETWEEN :startDate AND :endDate";
        }

        $this->db->query($query);

        // Liaison des paramètres
        if (!empty($idBoiteSmsF)) {
            $this->db->bind(':idBoiteSmsF', $idBoiteSmsF);
        }

        if (!empty($filters['startDate']) && !empty($filters['endDate'])) {
            $this->db->bind(':startDate', $filters['startDate']);
            $this->db->bind(':endDate', $filters['endDate']);
        }

        // Si on a un idBoiteSmsF, on attend une seule ligne
        return $this->db->single();
    }


    public function getTicketEmailCountsByAuteurAndDate($IdBoiteEmailF = '', $filters = [])
    {
        $query = "SELECT 
                SUM(CASE WHEN entrantSortant = 1 THEN 1 ELSE 0 END) AS totalEntrant,
                SUM(CASE WHEN entrantSortant = 2 THEN 1 ELSE 0 END) AS totalSortant,
                COUNT(*) AS total";

        // Si IdBoiteEmailF est fourni, on ajoute le filtre
        if (!empty($IdBoiteEmailF)) {
            $query .= ", IdBoiteEmailF";
        }

        $query .= " FROM $this->table_ticket_email_svg  WHERE 1=1";

        // Filtrer par IdBoiteEmailF uniquement si spécifié
        if (!empty($IdBoiteEmailF)) {
            $query .= " AND IdBoiteEmailF = :IdBoiteEmailF";
        }

        // Filtrer par date si période définie
        if (!empty($filters['startDate']) && !empty($filters['endDate'])) {
            $query .= " AND DATE(dateEmail) BETWEEN :startDate AND :endDate";
        }

        $this->db->query($query);

        // Liaison des paramètres
        if (!empty($IdBoiteEmailF)) {
            $this->db->bind(':IdBoiteEmailF', $IdBoiteEmailF);
        }

        if (!empty($filters['startDate']) && !empty($filters['endDate'])) {
            $this->db->bind(':startDate', $filters['startDate']);
            $this->db->bind(':endDate', $filters['endDate']);
        }

        // Si on a un IdBoiteEmailF, on attend une seule ligne
        return $this->db->single();
    }


    public function getTicketWhatsappCountsByAuteurAndDate($idBoiteWhatsappF = '', $filters = [])
    {
        $query = "SELECT 
                SUM(CASE WHEN entrantSortant = 1 THEN 1 ELSE 0 END) AS totalEntrant,
                SUM(CASE WHEN entrantSortant = 2 THEN 1 ELSE 0 END) AS totalSortant,
                COUNT(*) AS total";

        // Si idBoiteWhatsappF est fourni, on ajoute le filtre
        if (!empty($idBoiteWhatsappF)) {
            $query .= ", idBoiteWhatsappF";
        }

        $query .= " FROM $this->table_ticket_whatsapp_svg WHERE 1=1";

        // Filtrer par idBoiteWhatsappF uniquement si spécifié
        if (!empty($idBoiteWhatsappF)) {
            $query .= " AND idBoiteWhatsappF = :idBoiteWhatsappF";
        }

        // Filtrer par date si période définie
        if (!empty($filters['startDate']) && !empty($filters['endDate'])) {
            $query .= " AND DATE(dateMessage) BETWEEN :startDate AND :endDate";
        }

        $this->db->query($query);

        // Liaison des paramètres
        if (!empty($idBoiteWhatsappF)) {
            $this->db->bind(':idBoiteWhatsappF', $idBoiteWhatsappF);
        }

        if (!empty($filters['startDate']) && !empty($filters['endDate'])) {
            $this->db->bind(':startDate', $filters['startDate']);
            $this->db->bind(':endDate', $filters['endDate']);
        }

        // Si on a un auteur, on attend une seule ligne
        return $this->db->single();
    }

    public function getTicketsCountsByAuteurAndDate($boxType, $boites, $filters = [])
    {
        // Base de la requête
        $query = "
            SELECT 
                SUM(CASE WHEN isAnswered = 1 THEN 1 ELSE 0 END) AS totalTraite,
                SUM(CASE WHEN isAnswered = 0 THEN 1 ELSE 0 END) AS totalNonTraite,
                SUM(CASE WHEN auteurCloture IS NOT NULL AND auteurCloture != '' THEN 1 ELSE 0 END) AS totalCloture,
                COUNT(*) AS total
            FROM $this->table_ticket
            WHERE 1=1
        ";

        // Filtre sur le type de boîte
        if (!empty($boxType)) {
            $query .= " AND type = :boxType";
        }

        // Filtre sur la boîte seulement si elle est renseignée
        if (!empty($boites)) {
            if ($boxType === "email") {
                $query .= " AND idBoiteMailFk = :boites";
            } elseif ($boxType === "sms") {
                $query .= " AND idBoiteSmsF = :boites";
            } elseif ($boxType === "whatsapp") {
                $query .= " AND idBoiteWhatsappF = :boites";
            }
        }

        // Filtres sur la date
        if (!empty($filters['startDate']) && !empty($filters['endDate'])) {
            $query .= " AND DATE(DateCreation) BETWEEN :startDate AND :endDate";
        }

        // Préparation de la requête
        $this->db->query($query);

        // Liaison des paramètres
        if (!empty($boxType)) {
            $this->db->bind(':boxType', $boxType);
        }

        if (!empty($boites)) {
            $this->db->bind(':boites', $boites);
        }

        if (!empty($filters['startDate']) && !empty($filters['endDate'])) {
            $this->db->bind(':startDate', $filters['startDate']);
            $this->db->bind(':endDate', $filters['endDate']);
        }

        // Exécution et retour du résultat unique
        return $this->db->single();
    }
}
