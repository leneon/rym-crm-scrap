<?php

class ScanDocumentGpt2 extends Model
{
    public function getAllDocumentGpt(): array
    {
        $allData = [];
        $societes = $this->getCompanies();

        foreach ($societes as $societe) {
            $societeId = $societe->idSociete;
            $folders = $this->getFoldersForPrediction($societeId);
            $users = $this->getUsersForPrediction($societeId);
            $allData[] = [
                "societe" => $societe,
                "folders" => $folders,
                "users" => $users
            ];
        }
        return $allData;
    }
    public function getCompanies()
    {
        $db = new Database();
        $db->query("SELECT idSociete, nom_societe, description, sigles FROM gestion_societe_rym WHERE isManaged = 1");
        return $db->resultset();
    }
    public function getDocCategories()
    {
        $this->db->query("SELECT * FROM ia_categorie_document");
        $data = $this->db->resultSet();
        $doc_categories = [];

        foreach ($data as $cat) {
            $nom_categorie = $cat->nom_categorie;
            $catId = $cat->id;

            $this->db->query("SELECT motif FROM ia_categorie_motif WHERE categorie_document_id = :catId");
            $this->db->bind(':catId', $catId);
            $dataMotif = $this->db->resultSet();
            $patterns = [];
            foreach ($dataMotif as $motif) {
                $patterns[] = $motif->motif;
            }

            $this->db->query("SELECT mot_cle FROM ia_categorie_mot_cle WHERE categorie_document_id = :catId");
            $this->db->bind(':catId', $catId);
            $dataMotCle = $this->db->resultSet();
            $keywords = [];
            foreach ($dataMotCle as $motCle) {
                $keywords[] = $motCle->mot_cle;
            }

            $doc_categories[$nom_categorie] = [
                'patterns' => $patterns,
                'keywords' => $keywords
            ];
        }

        return $doc_categories;
    }
    public function getUsersForPrediction($idSociete): array
    {
        $db = new Database();
        $sql = "SELECT u.idUtilisateur, c.fullName, us.statutContact FROM wbcc_utilisateur u 
        LEFT JOIN wbcc_contact c ON u.idContactF = c.idContact 
        JOIN gestion_utilisateur_societe us ON u.idUtilisateur = us.utilisateur_id 
        JOIN gestion_societe_rym s ON us.societe_id = s.idSociete WHERE u.etatUser = 1 AND s.idSociete = $idSociete";
        $db->query($sql);
        return $db->resultset();
    }

    private function getFoldersForPrediction($idSociete): array
    {
        $db = new Database();
        $allFolders = [];

        $db->query("SELECT id,nom, idParent FROM wbcc_repertoire WHERE idSociete = :societeId ORDER BY nom");
        $db->bind(':societeId', $idSociete, PDO::PARAM_INT);
        $allRows = $db->resultSet();

        $byParent = [];
        foreach ($allRows as $row) {
            $parentKey = (isset($row->idParent) && (int) $row->idParent > 0) ? (int) $row->idParent : 0;
            if (!isset($byParent[$parentKey])) {
                $byParent[$parentKey] = [];
            }
            $row->children = [];
            $row->hasChildren = false;
            $byParent[$parentKey][] = $row;
        }

        $roots = array_filter($allRows, function ($row) {
            return empty($row->idParent) || (int)$row->idParent === 0;
        });


        foreach ($roots as $root) {
            $root->children = $this->buildTreeFromMap($byParent, (int)$root->id, 1);
            $root->hasChildren = count($root->children) > 0;
            $allFolders[] = $root;
        }

        return $allFolders;
    }

    private function buildTreeFromMap(array &$byParent, int $parentId, int $level): array
    {
        // On limite à 3 niveaux (niveau 1: root, 2: child, 3: grandchild)
        if ($level >= 2) {
            return [];
        }

        $children = $byParent[$parentId] ?? [];
        foreach ($children as $child) {
            $child->children = $this->buildTreeFromMap($byParent, (int) $child->id, $level + 1);
            $child->hasChildren = (count($child->children) > 0);
        }
        return $children;
    }

    public function getFolderTreeByName($name, $societe = null)
    {
        $db = new Database();

        $searchNames = [];
        $name = trim($name);
        $parts = explode('/', $name);
        $mainName = trim($parts[0] ?? '');

        // Ajouter le nom exact et sa première partie
        if (!empty($name)) $searchNames[] = $name;
        if (!empty($mainName) && $mainName !== $name) $searchNames[] = $mainName;

        // Ajouter sigle et nom société si fournis
        if ($societe) {
            $societeName = trim($societe['nom_societe'] ?? '');
            $societeSigle = trim($societe['sigles'] ?? '');
            if (!empty($societeSigle)) $searchNames[] = $societeSigle;
            if (!empty($societeName)) $searchNames[] = $societeName;
        }

        $rootFolder = null;
        foreach ($searchNames as $tryName) {
            $db->query("SELECT * FROM wbcc_repertoire WHERE nom = :name AND idSociete = :societeId ");
            $db->bind(':name', $tryName, PDO::PARAM_STR);
            $db->bind(':societeId', $societe['idSociete'], PDO::PARAM_INT);
            $result = $db->single();
            if ($result) {
                $rootFolder = $result;
                break;
            }
        }

        // Fallback si aucun dossier trouvé
        if (!$rootFolder && $societe && !empty($societe['idSociete'])) {
            $db->query("SELECT * FROM wbcc_repertoire WHERE idSociete = :societeId AND (idParent IS NULL OR idParent = 0) ORDER BY nom LIMIT 10");
            $db->bind(':societeId', $societe['idSociete'], PDO::PARAM_INT);
            return $db->resultSet(); // Renvoie les racines si rien n’est trouvé
        }

        if (!$rootFolder) {
            return []; // Aucun dossier trouvé du tout
        }

        // Récupérer tous les dossiers de la société
        $db->query("SELECT id, nom, idParent FROM wbcc_repertoire WHERE idSociete = :societeId ORDER BY nom");
        $db->bind(':societeId', $rootFolder->idSociete, PDO::PARAM_INT);
        $allRows = $db->resultSet();

        // Reindexer les dossiers par parent
        $byParent = [];
        foreach ($allRows as $row) {
            $parentKey = (int)($row->idParent ?? 0);
            if (!isset($byParent[$parentKey])) $byParent[$parentKey] = [];
            $row->children = [];
            $row->hasChildren = false;
            $byParent[$parentKey][] = $row;
        }

        // 🔁 Remonter jusqu’à la racine pour avoir le chemin complet
        $path = $this->getFullPathToRoot((int) $rootFolder->id, $db);

        // Construire l’arbre progressif en partant de la racine
        $tree = null;
        $current = null;

        foreach ($path as $folder) {
            $id = (int)$folder->id;
            $folder->children = $byParent[$id] ?? [];
            $folder->hasChildren = count($folder->children) > 0;

            if ($current) {
                foreach ($folder->children as $child) {
                    if ((int)$child->id === (int)$current->id) {
                        $child = $current;
                        break;
                    }
                }
                $folder->children = [$current];
            }

            $current = $folder;
            $tree = $folder;
        }

        return $tree;
    }

    private function buildCompleteTreeFromMap(array &$byParent, int $parentId): array
    {
        $children = $byParent[$parentId] ?? [];
        foreach ($children as $child) {
            $child->children = $this->buildCompleteTreeFromMap($byParent, (int) $child->id);
            $child->hasChildren = (count($child->children) > 0);
        }
        return $children;
    }

    public function deleteDocument($idDocuments, $etat, $auteur, $idAuteur)
    {
        // Convertir en tableau si c'est un seul ID
        $ids = is_array($idDocuments) ? $idDocuments : [$idDocuments];

        $db = new Database();

        foreach ($ids as $idDocument) {
            $idDocument = trim($idDocument); // Nettoyer les espaces
            if (empty($idDocument))
                continue;

            $document = findItemByColumn("wbcc_repertoire_commun", "idDocument", $idDocument);

            if ($etat == 1) {
                // Mise en corbeille : enregistrer la date de suppression
                $db->query("UPDATE wbcc_repertoire_commun SET etat_suppression = 1, date_suppression = NOW(), auteurSuppression=:auteurSuppression, idAuteurSuppression=:idAuteurSuppression WHERE idDocument = :idDocument");
                $db->bind(':idDocument', $idDocument, PDO::PARAM_INT);
                $db->bind(':auteurSuppression', $auteur, null);
                $db->bind(':idAuteurSuppression', $idAuteur, null);
                $db->execute();
                createHistorique("Déplacer document '$document->nomDocument' dans la corbeille", $auteur, $idAuteur, null);
            }
            if ($etat == 2) {
                // Suppression définitive
                $db->query("DELETE FROM wbcc_repertoire_commun WHERE idDocument = :idDocument");
                $db->bind(':idDocument', $idDocument, PDO::PARAM_INT);
                $db->execute();
                createHistorique("Suppression définitive du document '$document->nomDocument'", $auteur, $idAuteur, null);
            }
        }
    }

    public function addCommentaire($idDocument, $commentaire, $auteur = null, $idAuteur = null)
    {
        $db = new Database();
        $document = findItemByColumn("wbcc_repertoire_commun", "idDocument", $idDocument);

        if (!$document) {
            throw new Exception("Document introuvable");
        }

        $db->query("UPDATE wbcc_repertoire_commun SET commentaire = :commentaire WHERE idDocument = :idDocument");
        $db->bind(':idDocument', $idDocument, PDO::PARAM_INT);
        $db->bind(':commentaire', $commentaire, PDO::PARAM_STR);

        if (!$db->execute()) {
            throw new Exception("Erreur lors de la mise à jour du commentaire");
        }

        if ($auteur && $idAuteur) {
            createHistorique("Ajout d'un commentaire au document '" . $document->nomDocument . "'", $auteur, $idAuteur, null);
        }

        return true;
    }

    public function cleanupOldDeletedDocuments()
    {
        $db = new Database();

        // Trouver tous les documents en corbeille depuis plus de 30 jours
        $db->query("
            SELECT idDocument, nomDocument, urlDocument, date_suppression 
            FROM wbcc_repertoire_commun 
            WHERE etat_suppression = 1 
            AND date_suppression IS NOT NULL 
            AND DATEDIFF(NOW(), date_suppression) >= 30
        ");

        $documentsToDelete = $db->resultSet();

        if (empty($documentsToDelete)) {
            return [
                'success' => true,
                'message' => 'Aucun document à supprimer',
                'deleted_count' => 0,
                'documents' => []
            ];
        }

        $deletedDocuments = [];
        $deletedCount = 0;
        $errors = [];

        foreach ($documentsToDelete as $doc) {
            try {
                // Supprimer le fichier physique
                $filePath = __DIR__ . '/../../public/documents/repertoireCommun/' . $doc->urlDocument;
                if (file_exists($filePath)) {
                    unlink($filePath);
                }

                // Supprimer l'enregistrement de la base de données
                $db->query("DELETE FROM wbcc_repertoire_commun WHERE idDocument = :idDocument");
                $db->bind(':idDocument', $doc->idDocument, PDO::PARAM_INT);
                $db->execute();

                $deletedDocuments[] = [
                    'id' => $doc->idDocument,
                    'nom' => $doc->nomDocument,
                    'date_suppression' => $doc->date_suppression
                ];
                $deletedCount++;
            } catch (Exception $e) {
                $errors[] = [
                    'id' => $doc->idDocument,
                    'nom' => $doc->nomDocument,
                    'error' => $e->getMessage()
                ];
            }
        }

        return [
            'success' => true,
            'message' => "$deletedCount document(s) supprimé(s) définitivement",
            'deleted_count' => $deletedCount,
            'documents' => $deletedDocuments,
            'errors' => $errors
        ];
    }

    public function cheminDocumentsAffectes() {}

    public function getSomeRootTreesForSociete($societe)
    {
        // Retourne un petit nombre (ex: 5–10) de dossiers racines de la société
        // pour laisser finalPathDossier décider lequel est pertinent.

        $db = new Database();
        if (!$societe || empty($societe['idSociete'])) {
            return [];
        }

        // On prend les racines les plus fréquentes ou alphabétiques
        $db->query("SELECT id, nom, idParent FROM wbcc_repertoire WHERE idSociete = :sid AND (idParent = 0 OR idParent IS NULL) ORDER BY nom LIMIT 8");
        $db->bind(':sid', $societe['idSociete'], PDO::PARAM_INT);
        $roots = $db->resultSet();
        if (empty($roots)) {
            return [];
        }

        // On récupère tous les dossiers de la société pour construire les arbres
        $db->query("SELECT id, nom, idParent FROM wbcc_repertoire WHERE idSociete = :sid ORDER BY nom");
        $db->bind(':sid', $societe['idSociete'], PDO::PARAM_INT);
        $all = $db->resultSet();

        $byParent = [];
        foreach ($all as $row) {
            $pk = (int)($row->idParent ?? 0);
            if (!isset($byParent[$pk])) {
                $byParent[$pk] = [];
            }
            $row->children = [];
            $row->hasChildren = false;
            $byParent[$pk][] = $row;
        }

        $trees = [];
        foreach ($roots as $root) {
            $root->children = $this->buildCompleteTreeFromMap($byParent, $root->id);
            $root->hasChildren = count($root->children) > 0;
            $trees[] = $root;
        }

        return $trees;
    }

    private function getFullPathToRoot($folderId, $db): array
    {
        $path = [];
        while ($folderId) {
            $db->query("SELECT id, nom, idParent FROM wbcc_repertoire WHERE id = :id");
            $db->bind(':id', $folderId, PDO::PARAM_INT);
            $folder = $db->single();

            if (!$folder) break;

            array_unshift($path, $folder); // On insère au début pour construire le chemin racine -> feuille
            $folderId = $folder->idParent;
        }
        return $path;
    }
}
