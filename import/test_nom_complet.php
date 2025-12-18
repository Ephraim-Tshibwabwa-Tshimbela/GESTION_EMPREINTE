<?php
/**
 * Script de test pour vérifier la détection et le traitement du format "nom complet"
 */

// Simuler les données de votre fichier Excel (format avec 2 colonnes)
$sampleData = [
    ['Matricule', 'Nom complet'],
    ['2025022003', 'KAKESA KAZAKA GRADI'],
    ['2025022004', 'MUKADI LUMBU TSHIBANGU'],
    ['2025022005', 'ILUNGA KASONGO']
];

// Fonction de détection de format (copiée depuis upload_flexible.php)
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

// Tester la détection de format
$detectedFormat = detectFileFormat($sampleData);

echo "=== TEST DE DÉTECTION DE FORMAT NOM COMPLET ===\n\n";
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

        default:
            echo "Format non reconnu pour le traitement\n";
            break;
    }

    echo "Ligne " . ($i + 1) . ":\n";
    echo "  Matricule: $matricule\n";
    echo "  Nom complet original: $nom_complet\n";
    echo "  → Nom: $nom\n";
    echo "  → Postnom: $postnom\n";
    echo "  → Prénom: $prenom\n";
    echo "  → Nom complet affiché: $nom $postnom $prenom\n\n";
}

echo "=== RÉSULTAT ===\n";
if ($detectedFormat === 'nom_complet') {
    echo "✅ Le format a été correctement détecté comme 'nom_complet'\n";
    echo "✅ Les noms et prénoms devraient maintenant s'afficher correctement\n";
} else {
    echo "❌ Le format n'a pas été détecté correctement (détecté: $detectedFormat)\n";
}
?>
