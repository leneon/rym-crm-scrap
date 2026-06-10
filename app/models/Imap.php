<?php

class Imap extends Model
{

    public function downloadAttachment($client, $attachmentId, $message_id, $dossier = 'INBOX')
    {
        $messages = $client->getFolder($dossier)->messages()->messageId($message_id)->get();
        if (!empty($messages)) {
            $attachments = $messages[0]->getAttachments();
            $indice = 0;
            foreach ($attachments as $attachment) {
                if ($indice == $attachmentId) {
                    $attachmentData = $attachment->getContent();
                    $attachmentName = $attachment->getName();
                    header('Content-Type: application/octet-stream');
                    header('Content-Disposition: attachment; filename="' . $attachmentName . '"');
                    echo $attachmentData;
                }
                $indice++;
            }
        } else {
            echo "Message introuvable";
        }
    }

    public function displayAttachment($client, $attachmentId, $message_id, $dossier = 'INBOX')
    {

        $messages = $client->getFolder($dossier)->messages()->messageId($message_id)->get();

        $messagess = $client->getFolder($dossier)->messages()->get();

        foreach ($messagess as $msg) {
            error_log('msg');
            error_log('' . $msg->getId() . '' . $message_id);
            error_log($msg->getMessageId() . "<br>");
        }

        if (!empty($messages)) {

            $attachments = $messages[0]->getAttachments();

            $indice = 0;

            foreach ($attachments as $attachment) {

                if ($indice == $attachmentId) {
                    $attachmentName = $attachment->getName();
                    file_put_contents($attachmentName, $attachment->getContent());
                    return $attachmentName;
                }

                $indice++;
            }
        } else {
            return "Message introuvable";
        }
    }

    public function getForwardAttachment($messages, $attachmentId)
    {

        if (!empty($messages)) {

            $attachments = $messages[0]->getAttachments();

            $indice = 0;

            foreach ($attachments as $attachment) {

                if ($indice == $attachmentId) {
                    $attachmentName = $attachment->getName();
                    file_put_contents("forwardAttachment/" . $attachmentName, $attachment->getContent());
                    return $attachmentName;
                }

                $indice++;
            }
        } else {
            return "Message introuvable";
        }
    }

    public function estCodeHTML($texte)
    {
        $pattern = '/<[^>]*>/';
        if (preg_match($pattern, $texte)) {
            return true;
        } else {
            return false;
        }
    }

    public function outputFirstHtlmPj($attachments)
    {
        $cpt = 0;

        $finfo = new finfo(FILEINFO_MIME);
        foreach ($attachments as $attachment) {
            $fileContent = $attachment->getContent();
            try {
                $mimeType = $finfo->buffer($fileContent);
                if (strpos($mimeType, 'text/') === 0) {
                    if (preg_match('#<[/]?.+?>#', $fileContent)) {
                        return $fileContent;
                    }
                }
            } catch (\Throwable $th) {
            }
        }
        return false;
    }

    public function outputFirstSimpleTextPj($attachments)
    {
        $finfo = new finfo(FILEINFO_MIME);
        foreach ($attachments as $attachment) {
            $fileContent = $attachment->getContent();
            $mimeType = $finfo->buffer($fileContent);
            if (strpos($mimeType, 'text/') === 0) {
                if (preg_match('#<[ /]?.+?>#', $fileContent)) {
                } else {
                    return $fileContent;
                }
            }
        }
        return '';
    }

    public function getMailsOrigines($client, $dossier = 'INBOX', $date = '', $order = 'ASC')
    {
        $messages = $client->getFolder($dossier)
            ->messages()
            ->since($date)
            ->get();

        $response = array();
        foreach ($messages as $message) {
            $references = $message->getReferences();
            if (!$references) {
                if ($order == 'DESC') {
                    array_unshift($response, $message);
                } else {
                    $response[] = $message;
                }
            }
        }
        return $response;
    }

    public function getMessagesFromAdresse($from, $client, $dossier = 'INBOX', $dateMin = "", $dateMax = "")
    {
        $messages = $client->getFolder($dossier)
            ->messages()
            ->since($dateMin)
            ->before($dateMax)
            ->from($from)
            ->get()
            ->all();

        $response = array();
        foreach ($messages as $message) {
            $references = $message->getReferences();
            if (!$references) {
                array_unshift($response, $message);
            }
        }
        return $response;
    }

    public function getMessageBiId($client, $message_id, $dossier = 'INBOX')
    {
        $messages = $client->getFolder($dossier)->messages()->messageId($message_id)->get();
        return isset($messages[0]) ? $messages[0] : array();
    }

    public function getParisDate($message)
    {
        if ($message && $message->getHeader() != null && isset($message->getHeader()->date[0])) {
            $header = $message->getHeader()->date[0]->timezone;
            $timezone = $header->getName();
            $dateHeure = $message->getDate();
            $dateTimezone = new DateTimeZone($timezone);
            $date = new DateTime($dateHeure, $dateTimezone);
            $timezoneParis = new DateTimeZone('Europe/Paris');
            $date->setTimezone($timezoneParis);
            $dateHeureParis = $date->format('Y-m-d H:i:s');
            return $dateHeureParis;
        }
        return date('Y-m-d H:i:s');
    }
}
