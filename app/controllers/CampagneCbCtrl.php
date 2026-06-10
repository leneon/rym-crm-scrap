<?php

class CampagneCbCtrl extends Controller
{
    private $campagneCbModel;
    public function __construct()
    {
        $this->campagneCbModel = $this->model('CampagneCb');
    }
    public function listImmeubles()
    {
        $immeubles = $this->campagneCbModel->listImmeubles();
        $this->view('campagne_cb/listeImmeubles', [
            'immeubles' => $immeubles
        ]);
    }

    public function listArretes()
    {
        // La liste est chargée en DataTable via endpoint JSON (server-side)
        $this->view('campagne_cb/listeArretes');
    }

    public function detailImmeuble($idImmeuble)
    {
        $immeuble = $this->campagneCbModel->getImmeubleById($idImmeuble);
        $interetTotal = $this->campagneCbModel->interetTotal($idImmeuble);
        $historique = $this->campagneCbModel->getHistoriqueByImmeuble($idImmeuble);
        $reunions = $this->campagneCbModel->getRICByImmeuble($idImmeuble);
        $this->view('campagne_cb/detailImmeuble', [
            'immeuble' => $immeuble,
            'interetTotal' => $interetTotal,
            'historique' => $historique,
            'reunions' => $reunions
        ]);
    }
}
