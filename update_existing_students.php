<?php
session_start();
require_once 'config/database.php';

$conn = connectDB();

// Mettre à jour les étudiants existants qui ont des noms par défaut
$update_sql = "UPDATE etudiants SET nom = 'Étudiant', prenom = matricule WHERE nom = matricule AND prenom = ''";
$stmt = $conn->prepare($update_sql);

if ($stmt->execute()) {
    $affected_rows = $stmt->affected_rows;
    echo "Mise à jour terminée : $affected_rows étudiants mis à jour.\n";
} else {
    echo "Erreur lors de la mise à jour : " . $conn->error . "\n";
}

$stmt->close();
$conn->close();
?>
