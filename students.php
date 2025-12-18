<?php
session_start();
require_once 'config/database.php';
$conn = connectDB();

// Récupérer les filtres
$promotion_filter = isset($_GET['promotion']) ? intval($_GET['promotion']) : 0;
$filiere_filter = isset($_GET['filiere']) ? intval($_GET['filiere']) : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Construire la requête
$sql = "SELECT e.*, p.nom_promotion, f.code_filiere, f.nom_filiere
        FROM etudiants e
        JOIN promotions p ON e.id_promotion = p.id_promotion
        JOIN filieres f ON e.id_filiere = f.id_filiere
        WHERE 1=1";

$params = [];
$types = "";

if ($promotion_filter > 0) {
    $sql .= " AND e.id_promotion = ?";
    $params[] = $promotion_filter;
    $types .= "i";
}

if ($filiere_filter > 0) {
    $sql .= " AND e.id_filiere = ?";
    $params[] = $filiere_filter;
    $types .= "i";
}

if (!empty($search)) {
    $sql .= " AND (e.matricule LIKE ? OR e.nom LIKE ? OR e.prenom LIKE ? OR e.postnom LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ssss";
}

$sql .= " ORDER BY e.date_inscription DESC, e.nom ASC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Récupérer les promotions et filières pour les filtres
$promotions = $conn->query("SELECT * FROM promotions ORDER BY nom_promotion");
$filieres = $conn->query("SELECT * FROM filieres ORDER BY code_filiere");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des étudiants</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        .student-card {
            transition: transform 0.2s;
        }
        .student-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container-fluid mt-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                <li class="breadcrumb-item active">Étudiants</li>
            </ol>
        </nav>

        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h4 class="mb-0"><i class="bi bi-people-fill"></i> Liste des étudiants</h4>
                        <a href="import/" class="btn btn-light btn-sm">
                            <i class="bi bi-plus-circle"></i> Importer
                        </a>
                    </div>
                    <div class="card-body">
                        <!-- Filtres -->
                        <form method="GET" class="row g-3 mb-4">
                            <div class="col-md-3">
                                <label for="promotion" class="form-label">Promotion</label>
                                <select class="form-select" id="promotion" name="promotion">
                                    <option value="">Toutes les promotions</option>
                                    <?php while($promo = $promotions->fetch_assoc()): ?>
                                    <option value="<?php echo $promo['id_promotion']; ?>"
                                            <?php echo $promotion_filter == $promo['id_promotion'] ? 'selected' : ''; ?>>
                                        <?php echo $promo['nom_promotion']; ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label for="filiere" class="form-label">Filière</label>
                                <select class="form-select" id="filiere" name="filiere">
                                    <option value="">Toutes les filières</option>
                                    <?php while($filiere = $filieres->fetch_assoc()): ?>
                                    <option value="<?php echo $filiere['id_filiere']; ?>"
                                            <?php echo $filiere_filter == $filiere['id_filiere'] ? 'selected' : ''; ?>>
                                        <?php echo $filiere['code_filiere']; ?> - <?php echo $filiere['nom_filiere']; ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="search" class="form-label">Rechercher</label>
                                <input type="text" class="form-control" id="search" name="search"
                                       placeholder="Matricule, nom, prénom..."
                                       value="<?php echo htmlspecialchars($search); ?>">
                            </div>

                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="bi bi-search"></i> Filtrer
                                </button>
                                <a href="students.php" class="btn btn-secondary">
                                    <i class="bi bi-x-circle"></i> Reset
                                </a>
                            </div>
                        </form>

                        <!-- Statistiques -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="card bg-info text-white">
                                    <div class="card-body text-center">
                                        <h3><?php echo $result->num_rows; ?></h3>
                                        <p class="mb-0">Étudiants trouvés</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Table des étudiants -->
                        <?php if ($result->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Matricule</th>
                                        <th>Nom</th>
                                        <th>Prénom</th>
                                        <th>Promotion</th>
                                        <th>Filière</th>
                                        <th>Email</th>
                                        <th>Téléphone</th>
                                        <th>Date d'inscription</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($student = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <strong class="text-primary"><?php echo $student['matricule']; ?></strong>
                                        </td>
                                        <td>
                                            <?php
                                            $nom_complet = array_filter([$student['nom'], $student['postnom']]);
                                            $nom_display = implode(' ', $nom_complet);
                                            if (empty($nom_display)) {
                                                $nom_display = $student['matricule'];
                                            }
                                            echo htmlspecialchars($nom_display);
                                            ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($student['prenom']); ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary"><?php echo $student['nom_promotion']; ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary"><?php echo $student['code_filiere']; ?></span>
                                        </td>
                                        <td>
                                            <?php if (!empty($student['email'])): ?>
                                                <a href="mailto:<?php echo $student['email']; ?>">
                                                    <?php echo htmlspecialchars($student['email']); ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($student['telephone'])): ?>
                                                <a href="tel:<?php echo $student['telephone']; ?>">
                                                    <?php echo htmlspecialchars($student['telephone']); ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($student['date_inscription'])); ?></td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <button class="btn btn-sm btn-outline-primary" title="Voir détails">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                <a href="edit_student.php?matricule=<?php echo $student['matricule']; ?>" class="btn btn-sm btn-outline-warning" title="Modifier">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="delete_student.php?matricule=<?php echo $student['matricule']; ?>" class="btn btn-sm btn-outline-danger" title="Supprimer" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet étudiant ?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-info text-center">
                            <h5>Aucun étudiant trouvé</h5>
                            <p>Essayez de modifier vos critères de recherche ou <a href="import/">importez des étudiants</a>.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>
