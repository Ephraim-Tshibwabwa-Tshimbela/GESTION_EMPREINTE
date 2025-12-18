<?php
session_start();
require_once '../config/database.php';
$conn = connectDB();

// Vérifier les promotions et filières disponibles
$sql_promotions = "SELECT * FROM promotions ORDER BY id_promotion";
$promotions = $conn->query($sql_promotions);

$sql_filieres = "SELECT * FROM filieres ORDER BY code_filiere";
$filieres = $conn->query($sql_filieres);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Importation des étudiants</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .drop-zone {
            border: 2px dashed #007bff;
            border-radius: 10px;
            padding: 40px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        .drop-zone:hover {
            background-color: #f8f9fa;
            border-color: #0056b3;
        }
        .drop-zone.dragover {
            background-color: #e7f3ff;
            border-color: #28a745;
        }
        .template-download {
            text-decoration: none;
        }
        .template-download:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="row">
            <div class="col-md-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="../">Accueil</a></li>
                        <li class="breadcrumb-item active">Importation</li>
                    </ol>
                </nav>
                
                <div class="card shadow">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">📤 Importation des étudiants</h4>
                        <a href="../" class="btn btn-light btn-sm">Retour à l'accueil</a>
                    </div>
                    <div class="card-body">
                        
                        <?php if(isset($_SESSION['message'])): ?>
                        <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show" role="alert">
                            <?php echo $_SESSION['message']; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php 
                        unset($_SESSION['message']);
                        unset($_SESSION['message_type']);
                        endif; 
                        ?>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card mb-4">
                                    <div class="card-header bg-info text-white">
                                        <h5>1. Télécharger le modèle</h5>
                                    </div>
                                    <div class="card-body">
                                        <p>Téléchargez le modèle Excel/CSV pour assurer un format correct :</p>
                                        <a href="javascript:void(0)" onclick="downloadTemplate()" class="btn btn-success template-download">
                                            📥 Télécharger le modèle Excel
                                        </a>
                                        <p class="mt-2 text-muted small">
                                            Formats supportés :<br>
                                            • Standard : Matricule, Nom, Postnom, Prénom, Email, Téléphone<br>
                                            • Nom-Prénom : Matricule, Nom, Prénom, Promotion, Filière, Date<br>
                                            • Spécial : Matricule, Code, Numéro, Promotion, Filière, Date
                                        </p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="card mb-4">
                                    <div class="card-header bg-warning text-dark">
                                        <h5>2. Sélectionner promotion & filière</h5>
                                    </div>
                                    <div class="card-body">
                                        <form id="importForm" action="upload.php" method="POST" enctype="multipart/form-data">
                                            <div class="mb-3">
                                                <label for="promotion" class="form-label">Promotion :</label>
                                                <select class="form-select" id="promotion" name="promotion" required>
                                                    <option value="">Sélectionner une promotion</option>
                                                    <?php while($promo = $promotions->fetch_assoc()): ?>
                                                    <option value="<?php echo $promo['id_promotion']; ?>">
                                                        <?php echo $promo['nom_promotion']; ?>
                                                    </option>
                                                    <?php endwhile; ?>
                                                </select>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="filiere" class="form-label">Filière :</label>
                                                <select class="form-select" id="filiere" name="filiere" required>
                                                    <option value="">Sélectionner une filière</option>
                                                    <?php while($filiere = $filieres->fetch_assoc()): ?>
                                                    <option value="<?php echo $filiere['id_filiere']; ?>">
                                                        <?php echo $filiere['code_filiere']; ?> - <?php echo $filiere['nom_filiere']; ?>
                                                    </option>
                                                    <?php endwhile; ?>
                                                </select>
                                            </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card mb-4">
                            <div class="card-header bg-success text-white">
                                <h5>3. Importer le fichier</h5>
                            </div>
                            <div class="card-body">
                                <div class="drop-zone" id="dropZone">
                                    <input type="file" id="fileInput" name="file" accept=".csv, .xlsx, .xls" hidden required>
                                    <div class="drop-content">
                                        <h5>Glissez-déposez votre fichier ici</h5>
                                        <p class="text-muted">ou cliquez pour sélectionner</p>
                                        <p class="small">Formats acceptés : CSV, Excel (.xlsx, .xls)</p>
                                    </div>
                                </div>
                                
                                <div class="mt-3" id="fileName"></div>
                                
                                <div class="mt-4">
                                    <button type="submit" class="btn btn-primary btn-lg" name="upload">
                                        <span class="spinner-border spinner-border-sm d-none" role="status" id="loadingSpinner"></span>
                                        📤 Importer le fichier
                                    </button>
                                    <a href="../" class="btn btn-secondary btn-lg">Annuler</a>
                                </div>
                                </form>
                            </div>
                        </div>
                        
                        <div class="card">
                            <div class="card-header bg-secondary text-white">
                                <h5>Instructions</h5>
                            </div>
                            <div class="card-body">
                                <ol>
                                    <li>Assurez-vous que votre fichier Excel/CSV contient les colonnes dans cet ordre :
                                        <ul>
                                            <li><strong>Colonne A :</strong> Matricule (ex: INF2023001)</li>
                                            <li><strong>Colonne B :</strong> Nom</li>
                                            <li><strong>Colonne C :</strong> Postnom (peut être vide)</li>
                                            <li><strong>Colonne D :</strong> Prénom</li>
                                            <li><strong>Colonne E :</strong> Email (optionnel)</li>
                                            <li><strong>Colonne F :</strong> Téléphone (optionnel)</li>
                                        </ul>
                                    </li>
                                    <li>Sélectionnez la promotion et la filière correspondantes</li>
                                    <li>Importez le fichier</li>
                                    <li>Vérifiez les erreurs éventuelles</li>
                                </ol>
                                
                                <div class="alert alert-info">
                                    <strong>Note :</strong> Les doublons de matricule seront ignorés automatiquement.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Gestion du drag & drop
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('fileInput');
        const fileName = document.getElementById('fileName');
        const importForm = document.getElementById('importForm');
        const loadingSpinner = document.getElementById('loadingSpinner');
        
        dropZone.addEventListener('click', () => fileInput.click());
        
        fileInput.addEventListener('change', function() {
            if(this.files.length) {
                fileName.innerHTML = `<div class="alert alert-success">
                    <strong>Fichier sélectionné :</strong> ${this.files[0].name}
                </div>`;
            }
        });
        
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('dragover');
        });
        
        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('dragover');
        });
        
        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('dragover');
            
            if(e.dataTransfer.files.length) {
                fileInput.files = e.dataTransfer.files;
                fileName.innerHTML = `<div class="alert alert-success">
                    <strong>Fichier sélectionné :</strong> ${e.dataTransfer.files[0].name}
                </div>`;
            }
        });
        
        // Téléchargement du modèle
        function downloadTemplate() {
            // Créer un fichier CSV modèle
            const csvContent = "data:text/csv;charset=utf-8,Matricule,Nom,Postnom,Prénom,Email,Téléphone\n" +
                             "INF2023001,KABONGO,MUKE,David,david.kabongo@faculte.edu,0812345678\n" +
                             "INF2023002,KABEYA,MWAMBA,Sarah,sarah.kabeya@faculte.edu,0823456789\n" +
                             "INF2023003,ILUNGA,TSHIBANGU,Paul,paul.ilunga@faculte.edu,0834567890";
            
            const encodedUri = encodeURI(csvContent);
            const link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", "modele_etudiants.csv");
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
        
        // Gestion du chargement
        importForm.addEventListener('submit', function() {
            loadingSpinner.classList.remove('d-none');
        });
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<div class="mb-3">
    <label for="format" class="form-label">Format du fichier :</label>
    <select class="form-select" id="format" name="format" required>
        <option value="standard">Standard (Matricule, Nom, Postnom, Prénom...)</option>
        <option value="special" selected>Format spécial (Matricule, Code, Promotion...)</option>
        <option value="auto">Détection automatique</option>
    </select>
    <div class="form-text">
        <strong>Format spécial :</strong> Pour les fichiers avec colonnes : Matricule, [Code], [Numéro], Promotion, Filière, Date
    </div>
</div>
<?php $conn->close(); ?>