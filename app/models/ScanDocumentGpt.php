<?php

class ScanDocumentGpt extends Model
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
        $db->query("SELECT idSociete, nom_societe, description, sigles, repertoire FROM gestion_societe_rym WHERE isManaged = 1");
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

        $roots = $byParent[0] ?? [];

        foreach ($roots as $root) {
            // Niveau 1 (root), on commence à 1
            $root->children = $this->buildTreeFromMap($byParent, (int) $root->id, 1);
            $root->hasChildren = (count($root->children) > 0);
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
        error_log($name);
        $db = new Database();

        // Fonction pour supprimer les accents et les caractères spéciaux
        $removeAccentsAndSpecialChars = function ($str) {
            // Remplacer les caractères accentués et spéciaux
            $unwanted_array = array(
                'á' => 'a',
                'à' => 'a',
                'ä' => 'a',
                'ã' => 'a',
                'â' => 'a',
                'é' => 'e',
                'è' => 'e',
                'ë' => 'e',
                'ê' => 'e',
                'í' => 'i',
                'ì' => 'i',
                'ï' => 'i',
                'î' => 'i',
                'ó' => 'o',
                'ò' => 'o',
                'ö' => 'o',
                'õ' => 'o',
                'ô' => 'o',
                'ú' => 'u',
                'ù' => 'u',
                'ü' => 'u',
                'û' => 'u',
                'ç' => 'c',
                'ñ' => 'n',
                'ÿ' => 'y',
                'œ' => 'oe',
                'æ' => 'ae',
                // '-' => '_', // Remplacer les tirets par des underscores
            );
            return strtolower(strtr($str, $unwanted_array)); // Convertir en minuscules après nettoyage
        };

        // Séparer le nom en parties (chemin) s'il contient des barres obliques (ex: WBCC/COMPTABILITé/2021/CLIENTS)
        $pathParts = $name != "" ? explode('/', $name) : [];

        // Initialiser le parent comme le premier répertoire du chemin (par exemple, 'WBCC')
        $rootFolder = null;
        $normalizedRootName = $removeAccentsAndSpecialChars($pathParts[0]); // Nettoyer le premier répertoire
        //FIND ID SOCIETE
        $sql2 = "";
        if ($societe) {
            $soc = findItemByColumn("gestion_societe_rym", "nom_societe", $societe['nom_societe']);
            if ($soc) {
                $sql2 = " AND idSociete=$soc->idSociete  ";
            }
        }

        $db->query("SELECT * FROM wbcc_repertoire WHERE LOWER(nom) = :name $sql2  LIMIT 1");
        $db->bind(':name', $normalizedRootName, PDO::PARAM_STR);
        $rootFolder = $db->single();

        $parents = [];
        $k = 0;
        if ($rootFolder) {
            // Initialiser le parent avec le répertoire racine
            $parentFolder = $rootFolder;
            $parentFolder->hasChildren = false;
            $parentFolder->children = [];
            $parents[$k] = $parentFolder;
            // Parcourir le chemin ($pathParts)
            for ($i = 1; $i < count($pathParts); $i++) {
                // Normaliser le nom du répertoire actuel (enlever accents et caractères spéciaux)
                $normalizedCurrentName = $removeAccentsAndSpecialChars($pathParts[$i]);

                // Rechercher le sous-répertoire en fonction du parent et du nom
                $db->query("SELECT * FROM wbcc_repertoire WHERE LOWER(nom) = :name AND idParent = :parentId LIMIT 1");
                $db->bind(':name', $normalizedCurrentName, PDO::PARAM_STR);
                $db->bind(':parentId', $parentFolder->id, PDO::PARAM_INT);
                $currentFolder = $db->single();

                // Si le sous-répertoire existe, mettre à jour le parent pour le prochain niveau
                if ($currentFolder) {
                    $parents[$k]->hasChildren = true;
                    $parents[$k]->children[] = $currentFolder;
                    $parentFolder = $currentFolder; // Mettre à jour le parent
                    $k++;
                    if ($k != count($pathParts) - 1) {
                        $parentFolder->hasChildren = false;
                        $parentFolder->children = [];
                        $parents[$k] = $parentFolder;
                    } else {
                        $db->query("SELECT * FROM wbcc_repertoire WHERE  idParent = :parentId ");
                        $db->bind(':parentId', $parentFolder->id, PDO::PARAM_INT);
                        $folders = $db->resultSet();
                        $parentFolder->hasChildren = sizeof($folders) > 0;
                        $parentFolder->children = $folders;
                        $parents[$k] = $parentFolder;
                    }
                }
            }

            // À la fin de la boucle, $rootFolder contient le dernier répertoire trouvé
            $rootFolder = $currentFolder;
        }

        if ($parents) {
            return $parents;
        }

        if (!$parents) {
            // Premier essai avec le nom exact
            $db->query("SELECT * FROM wbcc_repertoire WHERE nom = :name $sql2 LIMIT 1");
            $db->bind(':name', $removeAccentsAndSpecialChars($pathParts[0]), PDO::PARAM_STR);
            $rootFolder = $db->single();
        }


        // Si pas trouvé et qu'on a les infos de la société, essayer avec le sigle puis le nom
        if (!$parents && $societe) {
            $societeName = trim($societe['nom_societe'] ?? '');
            $societeSigle = trim($societe['sigles'] ?? '');

            // Essayer avec le sigle si disponible
            if (!empty($societeSigle) && $societeSigle !== $name) {
                $db->query("SELECT * FROM wbcc_repertoire WHERE nom = :name");
                $db->bind(':name', $societeSigle, PDO::PARAM_STR);
                $rootFolder = $db->single();
            }

            // Si toujours pas trouvé, essayer avec le nom complet de la société
            if (!$rootFolder && !empty($societeName) && $societeName !== $name && $societeName !== $societeSigle) {
                $db->query("SELECT * FROM wbcc_repertoire WHERE nom = :name");
                $db->bind(':name', $societeName, PDO::PARAM_STR);
                $rootFolder = $db->single();
            }
        }

        $rootFolder->children = $this->buildCompleteTreeFromMap($byParent, (int) $rootFolder->id);
        $rootFolder->hasChildren = (count($rootFolder->children) > 0);

        return $rootFolder;
    }

    private function buildCompleteTreeFromMap(array &$byParent, int $parentId): array
    {
        $children = is_array($byParent) ? $byParent[$parentId] : [];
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

    public function getImmeubleCB()
    {
        $this->db->query("SELECT nom FROM wbcc_repertoire WHERE idSociete = :societeId AND idParent IS NULL ORDER BY nom");
        $this->db->bind(':societeId', 11, PDO::PARAM_INT);
        $allRows = $this->db->resultSet();
        $immeubles = "";
        foreach ($allRows as $key => $value) {
            $immeubles .= $value->nom . ";";
        }
        return $immeubles;
    }
}
