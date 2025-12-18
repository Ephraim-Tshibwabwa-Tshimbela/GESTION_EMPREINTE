<?php
session_start();
require_once 'config/database.php';

$conn = connectDB();

// Mettre à jour les étudiants qui ont nom = 'Étudiant' mais prenom vide
$update_sql = "UPDATE etudiants SET prenom = matricule WHERE nom = 'Étudiant' AND (prenom = '' OR prenom IS NULL)";
$stmt = $conn->prepare($update_sql);

if ($stmt->execute()) {
    $affected_rows = $stmt->affected_rows;
    echo "Mise à jour terminée : $affected_rows étudiants avec noms incomplets mis à jour.\n";
} else {
    echo "Erreur lors de la mise à jour : " . $conn->error . "\n";
}

$stmt->close();
$conn->close();
?>
