<?php
// Script pour convertir votre fichier au format standard
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['convert_file'])) {
    $file = $_FILES['convert_file'];
    
    if (file_exists('../vendor/autoload.php')) {
        require_once '../vendor/autoload.php';
        
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file['tmp_name']);
        $worksheet = $spreadsheet->getActiveSheet();
        $data = $worksheet->toArray();
        
        // Nouveau tableau avec le format standard
        $newData = [
            ['Matricule', 'Nom', 'Postnom', 'Prénom', 'Email', 'Téléphone']
        ];
        
        // Convertir chaque ligne
        $startRow = (stripos($data[0][0] ?? '', 'matricule') !== false) ? 1 : 0;
        
        for ($i = $startRow; $i < count($data); $i++) {
            $row = $data[$i];
            if (empty($row[0])) continue;
            
            // Votre format: Matricule, [Code], [Numéro], Promotion, Filière, Date
            // Format standard: Matricule, Nom, Postnom, Prénom, Email, Téléphone
            
            $matricule = $row[0];
            $nom = "Étudiant " . $matricule;
            $postnom = "";
            $prenom = "Étudiant";
            $email = "";
            $telephone = "";
            
            $newData[] = [$matricule, $nom, $postnom, $prenom, $email, $telephone];
        }
        
        // Créer un nouveau fichier Excel
        $newSpreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $newSpreadsheet->getActiveSheet()->fromArray($newData);
        
        // Sauvegarder
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($newSpreadsheet);
        $outputFile = 'converted_' . date('Ymd_His') . '.xlsx';
        $writer->save($outputFile);
        
        // Télécharger
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $outputFile . '"');
        header('Cache-Control: max-age=0');
        readfile($outputFile);
        unlink($outputFile);
        exit;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Convertir le fichier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4>🔄 Convertir votre fichier au format standard</h4>
            </div>
            <div class="card-body">
                <p>Votre fichier a un format différent. Ce convertisseur le transformera au format attendu :</p>
                
                <div class="row">
                    <div class="col-md-6">
                        <h5>Format actuel :</h5>
                        <ul>
                            <li>Matricule</li>
                            <li>[Code groupe]</li>
                            <li>[Numéro]</li>
                            <li>Promotion</li>
                            <li>Filière</li>
                            <li>Date</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h5>Format standard :</h5>
                        <ul>
                            <li>Matricule</li>
                            <li>Nom (généré)</li>
                            <li>Postnom (vide)</li>
                            <li>Prénom (généré)</li>
                            <li>Email (vide)</li>
                            <li>Téléphone (vide)</li>
                        </ul>
                    </div>
                </div>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Sélectionnez votre fichier Excel :</label>
                        <input type="file" name="convert_file" class="form-control" accept=".xlsx,.xls" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Convertir et télécharger</button>
                    <a href="index.php" class="btn btn-secondary">Retour à l'import</a>
                </form>
            </div>
        </div>
    </div>
</body>
</html>