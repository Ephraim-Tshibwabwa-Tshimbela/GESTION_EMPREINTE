<?php
session_start();
require_once 'config/database.php';

$conn = connectDB();

// Vérifier les étudiants qui ont des noms vides ou problématiques
$sql = "SELECT matricule, nom, postnom, prenom FROM etudiants LIMIT 20";
$result = $conn->query($sql);

echo "Vérification des noms des étudiants :\n";
echo "=====================================\n";

while ($student = $result->fetch_assoc()) {
    $full_name = trim($student['nom'] . ' ' . $student['postnom'] . ' ' . $student['prenom']);
    $display_name = empty($full_name) ? $student['matricule'] : $full_name;

    echo "Matricule: {$student['matricule']}\n";
    echo "Nom: '{$student['nom']}' | Postnom: '{$student['postnom']}' | Prénom: '{$student['prenom']}'\n";
    echo "Nom complet calculé: '$full_name'\n";
    echo "Nom affiché: '$display_name'\n";
    echo "---\n";
}

$conn->close();
?>
