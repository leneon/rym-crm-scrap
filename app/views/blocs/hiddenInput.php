<input name="idOP" id="idOP" hidden value="<?= $op->idOpportunity ?>">
<input name="nameOP" id="nameOP" value="<?= $op->name ?>" hidden>
<input name="numeroOP" id="numeroOP" value="<?= $op->numeroOpportunity ?>" hidden>
<input name="typeDO" id="typeDO" value="<?= $op->typeDO ?>" hidden>
<input name="signatureOP" id="signatureOP" value="<?= $op->signature ?>" hidden>
<input name="gestionnaireAppImm" id="gestionnaireAppImm" value="<?= $op->nomGestionnaireAppImm ?>" hidden>
<input name="nomDO" id="nomDO" value="<?= $op->nomDO ?>" hidden>
<input type='text' id='idUtilisateur' class='form-control' value='<?= $_SESSION['connectedUser']->idUtilisateur ?>'
    hidden>
<input type='text' id='idAuteur' class='form-control' value='<?= $_SESSION['connectedUser']->idContact ?>' hidden>
<input type='text' id='numeroAuteur' class='form-control' value='<?= $_SESSION['connectedUser']->numeroContact ?>'
    hidden>
<input type='text' id='auteur' class='form-control' value='<?= $_SESSION['connectedUser']->fullName ?>' hidden>
<input type='text' id='idRT' class='form-control' value='<?= isset($rt) && $rt  ? $rt->idRT : "0" ?>' hidden>
<input type='text' id='dateRV' class='form-control' value='<?= isset($dateRVRT) ? $dateRVRT : "" ?>' hidden>
<input type='text' id='idRV' class='form-control' value='<?= $op->rv ? $op->rv->idRV : 0 ?>' hidden>
<input name="idExpertWBCC" id="idExpertWBCC" value="<?= isset($rdv) && $rdv ? $rdv->idExpertF : 0 ?>" hidden>
<!-- //DEVIS OU AVENANT -->
<input type='idDevis' id='idDevis' class='form-control' value='<?= isset($devis) && $devis ? $devis->idDevis : "0" ?>'
    hidden>
<input type='text' id='idDevisAvenant' class='form-control'
    value='<?= isset($devisAvenant) && $devisAvenant ? $devisAvenant->idDevis : "0" ?>' hidden>

<input type='text' id='idCctpTs1' class='form-control'
    value='<?= isset($cctpTs1) && $cctpTs1 ? $cctpTs1->idDevis : "0" ?>' hidden>
<input type='text' id='idCctpTs1' class='form-control'
    value='<?= isset($cctpTs2) && $cctpTs2 ? $cctpTs2->idDevis : "0" ?>' hidden>

<input type='typeDevis' id='typeDevis' class='form-control'
    value='<?= ($op->devisAF == 'devis' && isset($devis) && $devis) ? $devis->typeDevis : (($op->devisAF == 'avenant' &&  isset($devisAvenant) && $devisAvenant) ? $devisAvenant->typeDevis : (($op->devisAF == 'cctpts1' &&  isset($cctpTs1) && $cctpTs1) ? $cctpTs1->typeDevis : (($op->devisAF == 'cctpts2' &&  isset($cctpTs2) && $cctpTs2) ? $cctpTs2->typeDevis : ''))) ?>'
    hidden>
<input type='existDevis' id='existDevis' class='form-control'
    value='<?= ($op->devisAF == 'devis' && isset($devis) && $devis) ? $devis->existDevis : (($op->devisAF == 'avenant'  &&  isset($devisAvenant) && $devisAvenant) ? $devisAvenant->existDevis : (($op->devisAF == 'cctpts1' &&  isset($cctpTs1) && $cctpTs1) ? $cctpTs1->existDevis : (($op->devisAF == 'cctpts2' &&  isset($cctpTs2) && $cctpTs2) ? $cctpTs2->existDevis : '0'))) ?>'
    hidden>
<input type='text' id='existRemise' class='form-control'
    value='<?= ($op->devisAF == 'devis' && isset($devis) && $devis) ? $devis->existRemise : (($op->devisAF == 'avenant'  &&  isset($devisAvenant) && $devisAvenant) ? $devisAvenant->existRemise : (($op->devisAF == 'cctpts1' &&  isset($cctpTs1) && $cctpTs1) ? $cctpTs1->existRemise : (($op->devisAF == 'cctpts2' &&  isset($cctpTs2) && $cctpTs2) ? $cctpTs2->existRemise : ''))) ?>'
    hidden>
<input type='typeDevis' id='typeRemise' class='form-control'
    value='<?= ($op->devisAF == 'devis' && isset($devis) && $devis) ? $devis->typeRemise : (($op->devisAF == 'avenant'  &&  isset($devisAvenant) && $devisAvenant) ? $devisAvenant->typeRemise : (($op->devisAF == 'cctpts1' &&  isset($cctpTs1) && $cctpTs1) ? $cctpTs1->typeRemise : (($op->devisAF == 'cctpts2' &&  isset($cctpTs2) && $cctpTs2) ? $cctpTs2->typeRemise : ''))) ?>'
    hidden>
<input type='typeDevis' id='tauxRemiseDevis' class='form-control'
    value='<?= ($op->devisAF == 'devis' && isset($devis) && $devis) ? $devis->tauxRemise : (($op->devisAF == 'avenant'  &&  isset($devisAvenant) && $devisAvenant) ? $devisAvenant->tauxRemise : (($op->devisAF == 'cctpts1'  &&  isset($cctpTs1) && $cctpTs1) ? $cctpTs1->tauxRemise : (($op->devisAF == 'cctpts2' &&  isset($cctpTs2) && $cctpTs2) ? $cctpTs2->tauxRemise : '0'))) ?>'
    hidden>

<input name="nbOtherOP" id="nbOtherOP" value="<?= isset($otherOpWSameCie) ? sizeof($otherOpWSameCie) : 0 ?>" hidden>
<input type='text' id='idActivity' class='form-control'
    value='<?= isset($activityTE) && ($activityTE) ? $activityTE->idActivity  : (isset($activity) && ($activity) ? $activity->idActivity : 0) ?>'
    hidden>
<input name="typeSinistre" id="typeSinistre" value="<?= $op->typeSinistre ?>" hidden>
<input name="typeLot" id="typeLot" value="<?= $op->typeSinistre == "Partie commune exclusive" ? "PC" : "PP" ?>" hidden>
<input type='text' id='isCleared' class='form-control'
    value='<?= isset($activity) && ($activity) ? $activity->isCleared : 'False' ?>' hidden>
<input name="nbOtherOPRelance" id="nbOtherOPRelance"
    value="<?= isset($otherOpWSameCieForRelance) && sizeof($otherOpWSameCieForRelance) ?>" hidden>
<input name="idExpertWBCC" id="idExpertWBCC" value="<?= isset($rdv) && ($rdv) ? $rdv->idExpertF : 0 ?>" hidden>

<input name="idAuteurRF" id="idAuteurRF"
    value="<?= isset($rf) && $rf ? $rf->idAuteurRF : $_SESSION["connectedUser"]->idUtilisateur  ?>" hidden>
<input name="nomAuteurRF" id="nomAuteurRF"
    value="<?= isset($rf) && $rf ? $rf->auteurRF : $_SESSION["connectedUser"]->fullName ?>" hidden>
<input name="pieceFuyarde" id="pieceFuyarde" value="<?= isset($rf) && $rf ? $rf->pieceFuyarde : ""  ?>" hidden>
<input name="equipementFuyard" id="equipementFuyard" value="<?= isset($rf) && $rf ? $rf->equipementFuyard : "" ?>"
    hidden>
<input name="origineFuiteEquipement" id="origineFuiteEquipement"
    value="<?= isset($rf) && $rf ? $rf->origineFuiteEquipement : ""  ?>" hidden>
<input name="faireRF" id="faireRF" value="<?= isset($rf) && $rf ? $rf->siFaireRF : 0  ?>" hidden>
<input name="siDegatVoisin" id="siDegatVoisin" value="<?= isset($rf) && $rf ? $rf->siDegatVoisin :  0 ?>" hidden>
<input name="siConfierSinistre" id="siConfierSinistre" value="<?= isset($rf) && $rf ? $rf->siConfierSinistre :  0 ?>"
    hidden>
<input name="siJustificatif" id="siJustificatif" value="<?= isset($rf) && $rf ? $rf->siJustificatif : 0 ?>" hidden>
<input name="siSignatureJustificatif" id="siSignatureJustificatif"
    value="<?= isset($rf) && $rf ? $rf->siSignatureJustificatif : 0  ?>" hidden>
<input type="text" name="documentJustificatif" id="documentJustificatif"
    value="<?= isset($rf) && $rf ? $rf->documentJustificatif : ""  ?>" hidden>
<input name="siAccessible" id="siAccessible" value="<?= isset($rf) && $rf ? $rf->siAccessible : 0 ?>" hidden>