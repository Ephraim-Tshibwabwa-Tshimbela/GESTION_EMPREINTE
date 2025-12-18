<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des étudiants - Faculté d'Informatique</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row">
            <div class="col-md-12 text-center">
                <h1 class="mb-4">📊 Faculté d'Informatique</h1>
                <h2 class="text-muted mb-5">Gestion des étudiants</h2>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Actions disponibles</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="card text-center h-100">
                                    <div class="card-body">
                                        <h5 class="card-title">📤 Importer des étudiants</h5>
                                        <p class="card-text">Importer des fichiers Excel/CSV vers la base de données</p>
                                        <a href="import/" class="btn btn-primary">Accéder à l'import</a>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <div class="card text-center h-100">
                                    <div class="card-body">
                                        <h5 class="card-title">👨‍🎓 Voir les étudiants</h5>
                                        <p class="card-text">Consulter la liste des étudiants par promotion/filière</p>
                                        <a href="students.php" class="btn btn-success">Voir la liste</a>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <div class="card text-center h-100">
                                    <div class="card-body">
                                        <h5 class="card-title">📚 Gérer les cours</h5>
                                        <p class="card-text">Gérer les cours par promotion et filière</p>
                                        <a href="courses.php" class="btn btn-info">Gérer les cours</a>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <div class="card text-center h-100">
                                    <div class="card-body">
                                        <h5 class="card-title">📊 Statistiques</h5>
                                        <p class="card-text">Voir les statistiques par promotion et filière</p>
                                        <a href="stats.php" class="btn btn-warning">Voir stats</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card mt-4 shadow">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0">📋 Résumé de la base de données</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        require_once 'config/database.php';
                        $conn = connectDB();
                        
                        // Compter les étudiants
                        $sql = "SELECT COUNT(*) as total FROM etudiants";
                        $result = $conn->query($sql);
                        $total_etudiants = $result->fetch_assoc()['total'];
                        
                        // Compter par promotion
                        $sql = "SELECT p.nom_promotion, COUNT(e.matricule) as count 
                                FROM etudiants e 
                                JOIN promotions p ON e.id_promotion = p.id_promotion 
                                GROUP BY p.nom_promotion 
                                ORDER BY p.id_promotion";
                        $result = $conn->query($sql);
                        ?>
                        
                        <h6>Nombre total d'étudiants : <span class="badge bg-primary"><?php echo $total_etudiants; ?></span></h6>
                        
                        <div class="row mt-3">
                            <?php while($row = $result->fetch_assoc()): ?>
                            <div class="col-md-3">
                                <div class="alert alert-info">
                                    <strong><?php echo $row['nom_promotion']; ?></strong><br>
                                    <span class="badge bg-secondary"><?php echo $row['count']; ?> étudiants</span>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                        
                        <?php $conn->close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="mt-5 text-center text-muted">
        <p>Faculté d'Informatique - Système de gestion des étudiants &copy; <?php echo date('Y'); ?></p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>