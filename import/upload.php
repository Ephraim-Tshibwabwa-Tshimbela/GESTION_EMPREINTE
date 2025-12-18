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

            // Traiter les données
            processExcelData($conn, $data, $promotion_id, $filiere_id);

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

function processExcelData($conn, $data, $promotion_id, $filiere_id) {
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
        if (empty(array_filter($row, function($value) { return $value !== '' && $value !== null; }))) {
            continue;
        }
        
        // ADAPTATION : Votre format spécifique
        // Format: Matricule, [Groupe?], [Code?], Promotion, Filière, Date
        $matricule = isset($row[0]) ? trim($row[0]) : '';
        
        // Votre fichier n'a pas de nom/prénom, donc nous les générons
        $nom = "Étudiant";  // Valeur par défaut
        $postnom = "";      // Vide
        $prenom = "Étudiant " . $matricule;  // Utiliser le matricule comme prénom
        
        // Ignorer les colonnes 2 et 3 (index 1 et 2) car elles contiennent des codes
        // Colonne 4 (index 3) : Promotion - déjà dans le formulaire
        // Colonne 5 (index 4) : Filière - déjà dans le formulaire
        // Colonne 6 (index 5) : Date - non utilisée
        
        $email = "";  // Pas d'email dans votre fichier
        $telephone = "";  // Pas de téléphone dans votre fichier
        
        if (empty($matricule)) {
            $errors[] = "Ligne " . ($i + 1) . ": Matricule manquant";
            $errorCount++;
            continue;
        }
        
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
    
    header('Location: result.php');
    exit();
}