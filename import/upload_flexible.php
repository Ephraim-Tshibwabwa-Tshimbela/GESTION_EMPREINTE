<?php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload'])) {
    $conn = connectDB();
    
    // Récupérer les données du formulaire
    $promotion_id = isset($_POST['promotion']) ? intval($_POST['promotion']) : 0;
    $filiere_id = isset($_POST['filiere']) ? intval($_POST['filiere']) : 0;
    
    // Vérifications de base
    if ($promotion_id <= 0 || $filiere_id <= 0) {
        $_SESSION['message'] = "Veuillez sélectionner une promotion et une filière valides.";
        $_SESSION['message_type'] = 'danger';
        header('Location: index.php');
        exit();
    }
    
    // Vérifier si un fichier a été uploadé
    if (!isset($_FILES['file']) || $_FILES['file']['error'] != 0) {
        $_SESSION['message'] = "Aucun fichier sélectionné ou erreur d'upload.";
        $_SESSION['message_type'] = 'danger';
        header('Location: index.php');
        exit();
    }
    
    $file = $_FILES['file'];
    $fileTmpName = $file['tmp_name'];
    $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Charger le fichier Excel
    if (file_exists('../vendor/autoload.php') && class_exists('ZipArchive')) {
        try {
            require_once '../vendor/autoload.php';
            
            // Charger le fichier avec PhpSpreadsheet
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($fileTmpName);
            $worksheet = $spreadsheet->getActiveSheet();
            $data = $worksheet->toArray();
            
            // Analyser le format du fichier
            $format = detectFileFormat($data);

            // DEBUG: Afficher le format détecté et les premières lignes
            error_log("Format détecté: " . $format);
            error_log("Première ligne: " . implode(" | ", $data[0] ?? []));
            if (count($data) > 1) {
                error_log("Deuxième ligne: " . implode(" | ", $data[1] ?? []));
            }

            // DEBUG: Afficher les 5 premières lignes de données pour diagnostic
            error_log("=== DONNÉES BRUTES DU FICHIER ===");
            for ($debug_i = 0; $debug_i < min(5, count($data)); $debug_i++) {
                error_log("Ligne " . ($debug_i + 1) . ": " . implode(" | ", $data[$debug_i]));
            }

            // Traiter selon le format détecté
            processFlexibleData($conn, $data, $promotion_id, $filiere_id, $format);
            
        } catch (Exception $e) {
            $_SESSION['message'] = "Erreur lors de la lecture du fichier: " . $e->getMessage();
            $_SESSION['message_type'] = 'danger';
            header('Location: index.php');
            exit();
        }
    } else {
        $_SESSION['message'] = "Bibliothèque PhpSpreadsheet non disponible.";
        $_SESSION['message_type'] = 'danger';
        header('Location: index.php');
        exit();
    }
    
    $conn->close();
}

/**
 * Détecte le format du fichier
 */
function detectFileFormat($data) {
    if (empty($data)) return 'unknown';

    // Analyser d'abord les données réelles (plus fiable que les en-têtes)
    if (count($data) > 0) {
        $sampleRow = $data[0]; // Commencer par la première ligne
        $colCount = count(array_filter($sampleRow));

        // Si la première ligne semble être des en-têtes, prendre la deuxième ligne
        if (stripos(strtolower($sampleRow[0] ?? ''), 'matricule') !== false ||
            stripos(strtolower($sampleRow[1] ?? ''), 'nom') !== false) {
            if (count($data) > 1) {
                $sampleRow = $data[1];
                $colCount = count(array_filter($sampleRow));
            }
        }

        // Détection basée sur les données
        if ($colCount == 2) {
            // Format probable: Matricule, Nom complet
            if (isset($sampleRow[0]) && isset($sampleRow[1])) {
                $col1 = trim($sampleRow[0]);
                $col2 = trim($sampleRow[1]);

                // Si colonne 1 ressemble à un matricule (chiffres) et colonne 2 contient plusieurs mots
                if (is_numeric($col1) && substr_count($col2, ' ') >= 1) {
                    return 'nom_complet';
                }
            }
        } else if ($colCount >= 6) {
            // Autres formats avec plus de colonnes
            if (isset($sampleRow[3]) && isset($sampleRow[4])) {
                $col4 = strtolower($sampleRow[3]);
                $col5 = strtolower($sampleRow[4]);
                if (preg_match('/bac\d+|licence|master/i', $col4) && preg_match('/[A-Z]{3,}/', $col5)) {
                    return 'nom_prenom_promotion';
                }
            }

            // Si la colonne 2 ressemble à un code (B1-IAGE-25-26)
            if (isset($sampleRow[1]) && preg_match('/[A-Za-z]+-[A-Za-z]+-\d+-\d+/', $sampleRow[1])) {
                return 'format_special';
            }

            // Si la colonne 2 est numérique
            if (isset($sampleRow[2]) && is_numeric($sampleRow[2])) {
                return 'format_special';
            }
        }
    }

    // Vérification des en-têtes si la détection par données n'a pas marché
    $firstRow = $data[0];
    if (stripos(strtolower($firstRow[0] ?? ''), 'matricule') !== false) {
        $colCount = count(array_filter($firstRow));

        if ($colCount == 2) {
            $col2 = strtolower($firstRow[1] ?? '');
            if (stripos($col2, 'nom') !== false) {
                return 'nom_complet';
            }
        } else if ($colCount == 6) {
            $col2 = strtolower($firstRow[1] ?? '');
            $col3 = strtolower($firstRow[2] ?? '');
            $col4 = strtolower($firstRow[3] ?? '');
            $col5 = strtolower($firstRow[4] ?? '');

            if (stripos($col4, 'promotion') !== false && stripos($col5, 'filière') !== false) {
                return 'nom_prenom_promotion';
            } else if (stripos($col2, 'b1-') !== false || is_numeric($firstRow[2] ?? '')) {
                return 'format_special';
            } else if (stripos($col2, 'nom') !== false && stripos($col3, 'prénom') !== false) {
                return 'standard';
            }
        }
    }

    return 'standard'; // Par défaut
}

/**
 * Traitement flexible selon le format
 */
function processFlexibleData($conn, $data, $promotion_id, $filiere_id, $format) {
    $successCount = 0;
    $errorCount = 0;
    $errors = [];
    
    // Ignorer l'en-tête si présent
    $startRow = 0;
    if (isset($data[0][0]) && stripos($data[0][0], 'matricule') !== false) {
        $startRow = 1;
    }
    
    for ($i = $startRow; $i < count($data); $i++) {
        $row = $data[$i];
        
        // Vérifier que la ligne n'est pas vide
        if (empty(array_filter($row, function($v) { return $v !== '' && $v !== null; }))) {
            continue;
        }
        
        $matricule = '';
        $nom = '';
        $postnom = '';
        $prenom = '';
        $email = '';
        $telephone = '';
        
        // Traiter selon le format
        switch ($format) {
            case 'nom_complet':
                // Format: Matricule, Nom complet
                $matricule = isset($row[0]) ? trim($row[0]) : '';
                $nom_complet = isset($row[1]) ? trim($row[1]) : '';

                // Parser le nom complet (format congolais: NOM POSTNOM(S) PRÉNOM(S))
                $parts = explode(' ', $nom_complet);
                if (count($parts) >= 2) {
                    $nom = $parts[0]; // Premier mot = nom de famille
                    $postnom = "";
                    // Si plus de 2 parties, les parties intermédiaires sont les postnoms
                    if (count($parts) > 2) {
                        $postnom = implode(' ', array_slice($parts, 1, -1));
                    }
                    $prenom = end($parts); // Dernier mot = prénom
                } else {
                    $nom = $nom_complet;
                    $postnom = "";
                    $prenom = "";
                }
                break;

            case 'nom_prenom_promotion':
                // Format: Matricule, Nom, Prénom, Promotion, Filière, Date
                $matricule = isset($row[0]) ? trim($row[0]) : '';
                $nom = isset($row[1]) ? trim($row[1]) : '';
                $postnom = "";
                $prenom = isset($row[2]) ? trim($row[2]) : '';
                // Colonnes 3 et 4 sont Promotion et Filière, mais on utilise celles sélectionnées dans le formulaire
                break;

            case 'format_special':
                // Votre format: Matricule, Code, Numéro, Promotion, Filière, Date
                $matricule = isset($row[0]) ? trim($row[0]) : '';
                $nom = "Étudiant " . $matricule;
                $postnom = "";
                $prenom = "Étudiant";
                break;

            case 'standard':
            default:
                // Format standard: Matricule, Nom, Postnom, Prénom, Email, Téléphone
                $matricule = isset($row[0]) ? trim($row[0]) : '';
                $nom = isset($row[1]) ? trim($row[1]) : '';
                $postnom = isset($row[2]) ? trim($row[2]) : '';
                $prenom = isset($row[3]) ? trim($row[3]) : '';
                $email = isset($row[4]) ? trim($row[4]) : '';
                $telephone = isset($row[5]) ? trim($row[5]) : '';
                break;
        }
        
        // Validation
        if (empty($matricule)) {
            $errors[] = "Ligne " . ($i + 1) . ": Matricule manquant";
            $errorCount++;
            continue;
        }
        
        // Si pas de nom/prénom dans le fichier, utiliser des valeurs par défaut
        if (empty($nom)) $nom = "Étudiant";
        if (empty($prenom)) $prenom = $matricule;
        
        // Vérifier si le matricule existe déjà
        $check_sql = "SELECT COUNT(*) as count FROM etudiants WHERE matricule = ?";
        $stmt = $conn->prepare($check_sql);
        $stmt->bind_param("s", $matricule);
        $stmt->execute();
        $stmt->store_result();
        $stmt->bind_result($count);
        $stmt->fetch();
        $exists = ($count > 0);
        $stmt->close();
        
        if ($exists) {
            $errors[] = "Ligne " . ($i + 1) . ": Matricule '$matricule' existe déjà";
            $errorCount++;
            continue;
        }
        
        // Insérer l'étudiant
        $sql = "INSERT INTO etudiants (matricule, nom, postnom, prenom, id_promotion, id_filiere, email, telephone) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssiiss", $matricule, $nom, $postnom, $prenom, $promotion_id, $filiere_id, $email, $telephone);
        
        if ($stmt->execute()) {
            $successCount++;
        } else {
            $errors[] = "Ligne " . ($i + 1) . ": Erreur d'insertion - " . $stmt->error;
            $errorCount++;
        }
        $stmt->close();
    }
    
    // Message de résultat
    $message = "Importation terminée : $successCount étudiants importés avec succès.";
    if ($errorCount > 0) {
        $message .= " $errorCount erreurs.";
    }
    
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $errorCount > 0 ? 'warning' : 'success';
    
    if (!empty($errors)) {
        $_SESSION['import_errors'] = $errors;
    }
    
    $_SESSION['import_stats'] = [
        'success' => $successCount,
        'errors' => $errorCount,
        'total' => $successCount + $errorCount
    ];
    
    $_SESSION['import_format'] = $format;
    
    header('Location: result.php');
    exit();
}
?>