<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['message'])) {
    header('Location: index.php');
    exit();
}

$conn = connectDB();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Résultats de l'importation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row">
            <div class="col-md-8 offset-md-2">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="../">Accueil</a></li>
                        <li class="breadcrumb-item"><a href="index.php">Importation</a></li>
                        <li class="breadcrumb-item active">Résultats</li>
                    </ol>
                </nav>
                
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">📊 Résultats de l'importation</h4>
                    </div>
                    <div class="card-body">
                        <?php if(isset($_SESSION['message'])): ?>
                        <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show" role="alert">
                            <?php echo $_SESSION['message']; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>
                        
                        <?php if(isset($_SESSION['import_stats'])): 
                            $stats = $_SESSION['import_stats'];
                        ?>
                        <div class="row text-center mb-4">
                            <div class="col-md-4">
                                <div class="card bg-success text-white">
                                    <div class="card-body">
                                        <h1><?php echo $stats['success']; ?></h1>
                                        <p class="mb-0">Importés</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-danger text-white">
                                    <div class="card-body">
                                        <h1><?php echo $stats['errors']; ?></h1>
                                        <p class="mb-0">Erreurs</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-info text-white">
                                    <div class="card-body">
                                        <h1><?php echo $stats['total']; ?></h1>
                                        <p class="mb-0">Total</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if(isset($_SESSION['import_errors']) && !empty($_SESSION['import_errors'])): ?>
                        <div class="card mb-4">
                            <div class="card-header bg-warning text-dark">
                                <h5>Détails des erreurs</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Message d'erreur</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($_SESSION['import_errors'] as $index => $error): ?>
                                            <tr>
                                                <td><?php echo $index + 1; ?></td>
                                                <td><?php echo htmlspecialchars($error); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php
                        // Afficher les derniers étudiants importés
                        $sql = "SELECT e.*, p.nom_promotion, f.code_filiere 
                                FROM etudiants e 
                                JOIN promotions p ON e.id_promotion = p.id_promotion 
                                JOIN filieres f ON e.id_filiere = f.id_filiere 
                                ORDER BY e.date_inscription DESC 
                                LIMIT 10";
                        $result = $conn->query($sql);
                        
                        if ($result->num_rows > 0):
                        ?>
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h5>Derniers étudiants ajoutés</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Matricule</th>
                                                <th>Nom</th>
                                                <th>Prénom</th>
                                                <th>Promotion</th>
                                                <th>Filière</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while($row = $result->fetch_assoc()): ?>
                                            <tr>
                                                <td><strong><?php echo $row['matricule']; ?></strong></td>
                                                <td><?php echo htmlspecialchars($row['nom']); ?></td>
                                                <td><?php echo htmlspecialchars($row['prenom']); ?></td>
                                                <td><span class="badge bg-primary"><?php echo $row['nom_promotion']; ?></span></td>
                                                <td><span class="badge bg-secondary"><?php echo $row['code_filiere']; ?></span></td>
                                                <td><?php echo date('d/m/Y', strtotime($row['date_inscription'])); ?></td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="mt-4">
                            <a href="index.php" class="btn btn-primary">Importer un autre fichier</a>
                            <a href="../" class="btn btn-secondary">Retour à l'accueil</a>
                            <a href="../students.php" class="btn btn-success">Voir tous les étudiants</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
// Nettoyer les données de session
unset($_SESSION['import_errors']);
unset($_SESSION['import_stats']);
$conn->close();
?>