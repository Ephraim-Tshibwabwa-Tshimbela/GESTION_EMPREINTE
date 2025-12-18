<?php
session_start();
require_once '../config/database.php';
$conn = connectDB();

// Récupérer les données
$promotions = $conn->query("SELECT * FROM promotions");
$filieres = $conn->query("SELECT * FROM filieres");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Formulaire</title>
</head>
<body>
    <h1>Test du formulaire d'import</h1>
    
    <form method="POST" action="upload.php" enctype="multipart/form-data">
        <h3>Promotions disponibles :</h3>
        <select name="promotion">
            <option value="">Sélectionner</option>
            <?php while($p = $promotions->fetch_assoc()): ?>
            <option value="<?php echo $p['id_promotion']; ?>">
                <?php echo $p['id_promotion'] . ' - ' . $p['nom_promotion']; ?>
            </option>
            <?php endwhile; ?>
        </select>
        
        <h3>Filières disponibles :</h3>
        <select name="filiere">
            <option value="">Sélectionner</option>
            <?php while($f = $filieres->fetch_assoc()): ?>
            <option value="<?php echo $f['id_filiere']; ?>">
                <?php echo $f['id_filiere'] . ' - ' . $f['code_filiere'] . ' (' . $f['nom_filiere'] . ')'; ?>
            </option>
            <?php endwhile; ?>
        </select>
        
        <h3>Fichier :</h3>
        <input type="file" name="file">
        
        <br><br>
        <button type="submit" name="upload">Tester l'envoi</button>
    </form>
    
    <hr>
    <h2>Données en base :</h2>
    
    <h3>Promotions :</h3>
    <?php
    $result = $conn->query("SELECT * FROM promotions");
    while($row = $result->fetch_assoc()) {
        echo "ID: " . $row['id_promotion'] . " - Nom: " . $row['nom_promotion'] . "<br>";
    }
    ?>
    
    <h3>Filières :</h3>
    <?php
    $result = $conn->query("SELECT * FROM filieres");
    while($row = $result->fetch_assoc()) {
        echo "ID: " . $row['id_filiere'] . " - Code: " . $row['code_filiere'] . " - Nom: " . $row['nom_filiere'] . "<br>";
    }
    ?>
</body>
</html>
<?php $conn->close(); ?>