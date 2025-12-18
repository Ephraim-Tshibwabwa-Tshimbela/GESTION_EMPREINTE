<?php
session_start();
require_once 'config/database.php';
$conn = connectDB();

// Statistiques générales
$total_students = $conn->query("SELECT COUNT(*) as total FROM etudiants")->fetch_assoc()['total'];
$total_courses = $conn->query("SELECT COUNT(*) as total FROM cours")->fetch_assoc()['total'];
$total_promotions = $conn->query("SELECT COUNT(*) as total FROM promotions")->fetch_assoc()['total'];
$total_filieres = $conn->query("SELECT COUNT(*) as total FROM filieres")->fetch_assoc()['total'];

// Étudiants par promotion
$students_by_promotion = $conn->query("
    SELECT p.nom_promotion, COUNT(e.matricule) as count
    FROM promotions p
    LEFT JOIN etudiants e ON p.id_promotion = e.id_promotion
    GROUP BY p.id_promotion, p.nom_promotion
    ORDER BY p.nom_promotion
");

// Étudiants par filière
$students_by_filiere = $conn->query("
    SELECT f.code_filiere, f.nom_filiere, COUNT(e.matricule) as count
    FROM filieres f
    LEFT JOIN etudiants e ON f.id_filiere = e.id_filiere
    GROUP BY f.id_filiere, f.code_filiere, f.nom_filiere
    ORDER BY f.code_filiere
");

// Cours par promotion
$courses_by_promotion = $conn->query("
    SELECT p.nom_promotion, COUNT(c.id_cours) as count
    FROM promotions p
    LEFT JOIN cours c ON p.id_promotion = c.id_promotion
    GROUP BY p.id_promotion, p.nom_promotion
    ORDER BY p.nom_promotion
");

// Cours par filière
$courses_by_filiere = $conn->query("
    SELECT f.code_filiere, f.nom_filiere, COUNT(c.id_cours) as count
    FROM filieres f
    LEFT JOIN cours c ON f.id_filiere = c.id_filiere
    GROUP BY f.id_filiere, f.code_filiere, f.nom_filiere
    ORDER BY f.code_filiere
");

// Statistiques temporelles - étudiants par année d'inscription
$students_by_year = $conn->query("
    SELECT YEAR(date_inscription) as year, COUNT(*) as count
    FROM etudiants
    GROUP BY YEAR(date_inscription)
    ORDER BY year DESC
");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques - Faculté d'Informatique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .stat-card {
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
        }
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="container-fluid mt-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                <li class="breadcrumb-item active">Statistiques</li>
            </ol>
        </nav>

        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-warning text-dark">
                        <h4 class="mb-0"><i class="bi bi-bar-chart"></i> Statistiques de la Faculté d'Informatique</h4>
                    </div>
                    <div class="card-body">
                        <!-- Statistiques générales -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="card stat-card bg-primary text-white">
                                    <div class="card-body text-center">
                                        <i class="bi bi-people-fill fs-1 mb-2"></i>
                                        <h3><?php echo $total_students; ?></h3>
                                        <p class="mb-0">Total Étudiants</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card stat-card bg-success text-white">
                                    <div class="card-body text-center">
                                        <i class="bi bi-book fs-1 mb-2"></i>
                                        <h3><?php echo $total_courses; ?></h3>
                                        <p class="mb-0">Total Cours</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card stat-card bg-info text-white">
                                    <div class="card-body text-center">
                                        <i class="bi bi-mortarboard fs-1 mb-2"></i>
                                        <h3><?php echo $total_promotions; ?></h3>
                                        <p class="mb-0">Promotions</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card stat-card bg-secondary text-white">
                                    <div class="card-body text-center">
                                        <i class="bi bi-diagram-3 fs-1 mb-2"></i>
                                        <h3><?php echo $total_filieres; ?></h3>
                                        <p class="mb-0">Filières</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Graphiques -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5>Étudiants par Promotion</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="chart-container">
                                            <canvas id="studentsPromotionChart"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5>Cours par Promotion</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="chart-container">
                                            <canvas id="coursesPromotionChart"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5>Étudiants par Filière</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="chart-container">
                                            <canvas id="studentsFiliereChart"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5>Cours par Filière</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="chart-container">
                                            <canvas id="coursesFiliereChart"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tableaux détaillés -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5>Détail par Promotion</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-striped">
                                                <thead>
                                                    <tr>
                                                        <th>Promotion</th>
                                                        <th>Étudiants</th>
                                                        <th>Cours</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    $promo_students = $students_by_promotion->fetch_all(MYSQLI_ASSOC);
                                                    $promo_courses = $courses_by_promotion->fetch_all(MYSQLI_ASSOC);
                                                    $max_rows = max(count($promo_students), count($promo_courses));
                                                    for ($i = 0; $i < $max_rows; $i++):
                                                        $student = $promo_students[$i] ?? ['nom_promotion' => '', 'count' => 0];
                                                        $course = $promo_courses[$i] ?? ['nom_promotion' => '', 'count' => 0];
                                                    ?>
                                                    <tr>
                                                        <td><?php echo $student['nom_promotion'] ?: $course['nom_promotion']; ?></td>
                                                        <td><span class="badge bg-primary"><?php echo $student['count']; ?></span></td>
                                                        <td><span class="badge bg-success"><?php echo $course['count']; ?></span></td>
                                                    </tr>
                                                    <?php endfor; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5>Détail par Filière</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-striped">
                                                <thead>
                                                    <tr>
                                                        <th>Filière</th>
                                                        <th>Étudiants</th>
                                                        <th>Cours</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    $filiere_students = $students_by_filiere->fetch_all(MYSQLI_ASSOC);
                                                    $filiere_courses = $courses_by_filiere->fetch_all(MYSQLI_ASSOC);
                                                    $max_rows = max(count($filiere_students), count($filiere_courses));
                                                    for ($i = 0; $i < $max_rows; $i++):
                                                        $student = $filiere_students[$i] ?? ['code_filiere' => '', 'nom_filiere' => '', 'count' => 0];
                                                        $course = $filiere_courses[$i] ?? ['code_filiere' => '', 'nom_filiere' => '', 'count' => 0];
                                                        $filiere_name = $student['code_filiere'] ?: $course['code_filiere'];
                                                        $filiere_full = $filiere_name . ' - ' . ($student['nom_filiere'] ?: $course['nom_filiere']);
                                                    ?>
                                                    <tr>
                                                        <td><?php echo $filiere_full; ?></td>
                                                        <td><span class="badge bg-primary"><?php echo $student['count']; ?></span></td>
                                                        <td><span class="badge bg-success"><?php echo $course['count']; ?></span></td>
                                                    </tr>
                                                    <?php endfor; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Statistiques temporelles -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5>Évolution des inscriptions par année</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-striped">
                                                <thead>
                                                    <tr>
                                                        <th>Année</th>
                                                        <th>Nombre d'inscriptions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php while($year = $students_by_year->fetch_assoc()): ?>
                                                    <tr>
                                                        <td><?php echo $year['year']; ?></td>
                                                        <td><span class="badge bg-info"><?php echo $year['count']; ?></span></td>
                                                    </tr>
                                                    <?php endwhile; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Données pour les graphiques
        const studentsPromotionData = {
            labels: [<?php $students_by_promotion->data_seek(0); while($row = $students_by_promotion->fetch_assoc()) { echo "'" . $row['nom_promotion'] . "', "; } ?>],
            datasets: [{
                label: 'Étudiants',
                data: [<?php $students_by_promotion->data_seek(0); while($row = $students_by_promotion->fetch_assoc()) { echo $row['count'] . ", "; } ?>],
                backgroundColor: 'rgba(13, 110, 253, 0.5)',
                borderColor: 'rgba(13, 110, 253, 1)',
                borderWidth: 1
            }]
        };

        const coursesPromotionData = {
            labels: [<?php $courses_by_promotion->data_seek(0); while($row = $courses_by_promotion->fetch_assoc()) { echo "'" . $row['nom_promotion'] . "', "; } ?>],
            datasets: [{
                label: 'Cours',
                data: [<?php $courses_by_promotion->data_seek(0); while($row = $courses_by_promotion->fetch_assoc()) { echo $row['count'] . ", "; } ?>],
                backgroundColor: 'rgba(25, 135, 84, 0.5)',
                borderColor: 'rgba(25, 135, 84, 1)',
                borderWidth: 1
            }]
        };

        const studentsFiliereData = {
            labels: [<?php $students_by_filiere->data_seek(0); while($row = $students_by_filiere->fetch_assoc()) { echo "'" . $row['code_filiere'] . "', "; } ?>],
            datasets: [{
                label: 'Étudiants',
                data: [<?php $students_by_filiere->data_seek(0); while($row = $students_by_filiere->fetch_assoc()) { echo $row['count'] . ", "; } ?>],
                backgroundColor: 'rgba(13, 202, 240, 0.5)',
                borderColor: 'rgba(13, 202, 240, 1)',
                borderWidth: 1
            }]
        };

        const coursesFiliereData = {
            labels: [<?php $courses_by_filiere->data_seek(0); while($row = $courses_by_filiere->fetch_assoc()) { echo "'" . $row['code_filiere'] . "', "; } ?>],
            datasets: [{
                label: 'Cours',
                data: [<?php $courses_by_filiere->data_seek(0); while($row = $courses_by_filiere->fetch_assoc()) { echo $row['count'] . ", "; } ?>],
                backgroundColor: 'rgba(108, 117, 125, 0.5)',
                borderColor: 'rgba(108, 117, 125, 1)',
                borderWidth: 1
            }]
        };

        // Création des graphiques
        new Chart(document.getElementById('studentsPromotionChart'), {
            type: 'bar',
            data: studentsPromotionData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        new Chart(document.getElementById('coursesPromotionChart'), {
            type: 'bar',
            data: coursesPromotionData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        new Chart(document.getElementById('studentsFiliereChart'), {
            type: 'pie',
            data: studentsFiliereData,
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });

        new Chart(document.getElementById('coursesFiliereChart'), {
            type: 'pie',
            data: coursesFiliereData,
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
