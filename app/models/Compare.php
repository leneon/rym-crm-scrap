<?php
require_once APPROOT . '/services/RpaService.php';

class Compare extends Model
{
    public function compareNetvox($data)
    {
        $rpa = new RpaService('netvox.js');
        return $rpa->run($data);
    }
}