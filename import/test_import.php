<?php
/**
 * Script de test pour vérifier la détection de format d'importation
 */

// Simuler les données de votre fichier Excel avec des vrais noms d'étudiants
$sampleData = [
    ['Matricule', 'Nom', 'Prénom', 'Promotion', 'Filière', 'Date'],
    ['2022022034', 'KABONGO', 'Jean-Pierre', 'Bac1', 'IAGE', '18/12/2025'],
    ['2023020036', 'MUKADI', 'Marie', 'Bac1', 'IAGE', '18/12/2025'],
    ['2023020217', 'ILUNGA', 'Joseph', 'Bac1', 'IAGE', '18/12/2025']
];

// Fonction de détection de format (copiée depuis upload_flexible.php)
function detectFileFormat($data) {
    if (empty($data)) return 'unknown';

    $firstRow = $data[0];

    // Si la première ligne contient des en-têtes
    if (stripos($firstRow[0] ?? '', 'matricule') !== false) {
        // Compter les colonnes
        $colCount = count(array_filter($firstRow));

        if ($colCount == 6) {
            // Vérifier le contenu des colonnes
            $col2 = strtolower($firstRow[1] ?? '');
            $col3 = strtolower($firstRow[2] ?? '');
            $col4 = strtolower($firstRow[3] ?? '');
            $col5 = strtolower($firstRow[4] ?? '');

            // Vérifier d'abord les formats plus spécifiques
            if (stripos($col4, 'promotion') !== false && stripos($col5, 'filière') !== false) {
                return 'nom_prenom_promotion'; // Matricule, Nom, Prénom, Promotion, Filière, Date
            } else if (stripos($col2, 'b1-') !== false || is_numeric($firstRow[2] ?? '')) {
                return 'format_special'; // Votre format: Matricule, Code, Numéro, ...
            } else if (stripos($col2, 'nom') !== false && stripos($col3, 'prénom') !== false) {
                return 'standard'; // Matricule, Nom, Prénom, Email, Téléphone, ...
            }
        }
    }

    // Analyser les premières lignes de données
    if (count($data) > 1) {
        $sampleRow = $data[1];
        $colCount = count(array_filter($sampleRow));

        if ($colCount >= 6) {
            // Si les colonnes 4 et 5 ressemblent à Promotion et Filière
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

            // Si la colonne 2 est numérique (comme "2" dans votre exemple)
            if (isset($sampleRow[2]) && is_numeric($sampleRow[2])) {
                return 'format_special';
            }
        }
    }

    return 'standard'; // Par défaut
}

// Tester la détection de format
$detectedFormat = detectFileFormat($sampleData);

echo "=== TEST DE DÉTECTION DE FORMAT ===\n\n";
echo "Données d'exemple :\n";
foreach ($sampleData as $row) {
    echo implode("\t", $row) . "\n";
}

echo "\nFormat détecté : " . $detectedFormat . "\n\n";

// Simuler le traitement
echo "=== SIMULATION DE TRAITEMENT ===\n";
for ($i = 1; $i < count($sampleData); $i++) {
    $row = $sampleData[$i];

    $matricule = '';
    $nom = '';
    $postnom = '';
    $prenom = '';

    switch ($detectedFormat) {
        case 'nom_complet':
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
            $matricule = isset($row[0]) ? trim($row[0]) : '';
            $nom = isset($row[1]) ? trim($row[1]) : '';
            $postnom = "";
            $prenom = isset($row[2]) ? trim($row[2]) : '';
            break;

        default:
            echo "Format non reconnu pour le traitement\n";
            break;
    }

    echo "Ligne " . ($i + 1) . ":\n";
    echo "  Matricule: $matricule\n";
    echo "  Nom: $nom\n";
    echo "  Postnom: $postnom\n";
    echo "  Prénom: $prenom\n";
    echo "  Nom complet affiché: $nom $postnom $prenom\n\n";
}

echo "=== RÉSULTAT ===\n";
if ($detectedFormat === 'nom_complet') {
    echo "✅ Le format a été correctement détecté comme 'nom_complet'\n";
    echo "✅ Les noms et prénoms devraient maintenant s'afficher correctement\n";
} else {
    echo "❌ Le format n'a pas été détecté correctement (détecté: $detectedFormat)\n";
}
?>
