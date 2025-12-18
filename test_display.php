<?php
session_start();
require_once 'config/database.php';

$conn = connectDB();

// Simuler l'affichage des étudiants comme dans students.php
$sql = "SELECT matricule, nom, postnom, prenom FROM etudiants LIMIT 10";
$result = $conn->query($sql);

echo "=== SIMULATION DE L'AFFICHAGE DANS LA TABLE ===\n\n";
echo "Matricule\t\tNom\t\t\tPrénom\n";
echo "---------\t\t----\t\t\t------\n";

while ($student = $result->fetch_assoc()) {
    // Calcul du nom (nom + postnom)
    $nom_complet = array_filter([$student['nom'], $student['postnom']]);
    $nom_display = implode(' ', $nom_complet);
    if (empty($nom_display)) {
        $nom_display = $student['matricule'];
    }

    // Prénom
    $prenom_display = htmlspecialchars($student['prenom']);

    // Affichage formaté
    printf("%-15s\t%-20s\t%s\n",
        $student['matricule'],
        $nom_display,
        $prenom_display
    );
}

$conn->close();
?>
