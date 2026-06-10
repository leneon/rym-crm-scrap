<?php

class QueueEmail extends Model
{

    public function getAlls()
    {
        $this->db->query('SELECT * FROM ges_email_queue ORDER BY id DESC');
        return $this->db->resultSet();
    }

    public function findById($id)
    {
        $this->db->query('SELECT * FROM ges_email_queue WHERE id = :id LIMIT 1');
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    public function findFirstPending()
    {
        $this->db->query('SELECT * FROM ges_email_queue WHERE status = \'pending\' ORDER BY id ASC LIMIT 5');
        return $this->db->resultSet();
    }

    public function createQueueEmail($campaign_id, $recipient_email, $recipient_cc_email, $subject, $body, $separateSend)
    {

        $this->db->query("
            INSERT INTO ges_email_queue (campaign_id, recipient_email, recipient_cc_email, subject, body, separateSend) VALUES (:campaign_id, :recipient_email, :recipient_cc_email, :subject, :body, :separateSend)
        ");

        $this->db->bind(':campaign_id', $campaign_id);
        $this->db->bind(':recipient_email', $recipient_email);
        $this->db->bind(':recipient_cc_email', $recipient_cc_email);
        $this->db->bind(':subject', $subject);
        $this->db->bind(':body', $body);
        $this->db->bind(':separateSend', $separateSend);

        return $this->db->execute();
    }

    public function markAsSent($id)
    {
        $this->db->query("UPDATE ges_email_queue SET status = 'sent', last_attempt = NOW() WHERE id = :id");
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    public function markAsFailed($id)
    {
        $this->db->query("UPDATE ges_email_queue SET status = 'failed', last_attempt = NOW() WHERE id = :id");
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }


    public function updateQueueEmail($id, $campaign_id, $recipient_email, $recipient_cc_email, $subject, $body)
    {
        $this->db->query("
            UPDATE ges_email_queue SET
                campaign_id = :campaign_id,
                recipient_email = :recipient_email,
                recipient_cc_email = :recipient_cc_email,
                subject = :subject,
                body = :body
            WHERE id = :id
        ");

        $this->db->bind(':campaign_id', $campaign_id);
        $this->db->bind(':recipient_email', $recipient_email);
        $this->db->bind(':recipient_cc_email', $recipient_cc_email);
        $this->db->bind(':subject', $subject);
        $this->db->bind(':body', $body);
        $this->db->bind(':id', $id);

        return $this->db->execute();
    }

    public function deleteQueueEmail($id)
    {
        $this->db->query('DELETE FROM ges_email_queue WHERE id = :id');
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    public function getQueueEmailByBoiteMail($idBoiteMail)
    {
        $this->db->query("
        SELECT m.*
        FROM ges_email_queue m
        INNER JOIN ges_boite_mail bm 
            ON m.idBoiteMail = bm.id
        WHERE m.idBoiteMail = :idBoiteMail
    ");

        $this->db->bind(':idBoiteMail', $idBoiteMail);

        return $this->db->resultSet();
    }

}
