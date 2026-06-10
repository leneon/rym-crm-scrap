<?php
class StatusContact extends Model
{
    protected $tableName = 'wbcc_status_contact';

    public function getAllStatus()
    {
        $this->db->query("SELECT * FROM {$this->tableName}");
        return $this->db->resultSet();
    }
}
