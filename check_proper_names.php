<?php
session_start();
require_once 'config/database.php';

$conn = connectDB();

// Vérifier s'il y a des étudiants avec des noms corrects (pas "Étudiant")
$sql = "SELECT matricule, nom, postnom, prenom FROM etudiants WHERE nom != 'Étudiant' LIMIT 10";
$result = $conn->query($sql);

echo "=== ÉTUDIANTS AVEC NOMS CORRECTS ===\n\n";

if ($result->num_rows > 0) {
    while ($student = $result->fetch_assoc()) {
        $nom_complet = array_filter([$student['nom'], $student['postnom']]);
        $nom_display = implode(' ', $nom_complet);
        if (empty($nom_display)) {
            $nom_display = $student['matricule'];
        }

        echo "Matricule: {$student['matricule']}\n";
        echo "Nom: '{$student['nom']}' | Postnom: '{$student['postnom']}' | Prénom: '{$student['prenom']}'\n";
        echo "Nom affiché: '$nom_display' | Prénom affiché: '{$student['prenom']}'\n";
        echo "---\n";
    }
} else {
    echo "Aucun étudiant trouvé avec un nom correct (tous ont 'Étudiant' comme nom).\n";
    echo "Cela signifie que les étudiants ont été importés avec des formats qui ne permettent pas de parser correctement les noms.\n";
}

$conn->close();
?>
