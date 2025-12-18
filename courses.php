<?php
session_start();
require_once 'config/database.php';
$conn = connectDB();

// Vérifier si les tables cours existent, sinon les créer
$check_tables = $conn->query("SHOW TABLES LIKE 'cours'");
if ($check_tables->num_rows == 0) {
    // Créer la table cours si elle n'existe pas
    $sql_create_cours = "CREATE TABLE IF NOT EXISTS cours (
        id_cours INT PRIMARY KEY AUTO_INCREMENT,
        code_cours VARCHAR(20) NOT NULL UNIQUE,
        nom_cours VARCHAR(255) NOT NULL,
        description TEXT,
        credits INT DEFAULT 0,
        id_promotion INT,
        id_filiere INT,
        semestre VARCHAR(10),
        date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_promotion) REFERENCES promotions(id_promotion),
        FOREIGN KEY (id_filiere) REFERENCES filieres(id_filiere)
    )";
    $conn->query($sql_create_cours);
}

// Récupérer les filtres
$promotion_filter = isset($_GET['promotion']) ? intval($_GET['promotion']) : 0;
$filiere_filter = isset($_GET['filiere']) ? intval($_GET['filiere']) : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Construire la requête
$sql = "SELECT c.*, p.nom_promotion, f.code_filiere, f.nom_filiere
        FROM cours c
        LEFT JOIN promotions p ON c.id_promotion = p.id_promotion
        LEFT JOIN filieres f ON c.id_filiere = f.id_filiere
        WHERE 1=1";

$params = [];
$types = "";

if ($promotion_filter > 0) {
    $sql .= " AND c.id_promotion = ?";
    $params[] = $promotion_filter;
    $types .= "i";
}

if ($filiere_filter > 0) {
    $sql .= " AND c.id_filiere = ?";
    $params[] = $filiere_filter;
    $types .= "i";
}

if (!empty($search)) {
    $sql .= " AND (c.code_cours LIKE ? OR c.nom_cours LIKE ? OR c.description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

$sql .= " ORDER BY c.date_creation DESC, c.nom_cours ASC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Récupérer les promotions et filières pour les filtres
$promotions = $conn->query("SELECT * FROM promotions ORDER BY nom_promotion");
$filieres = $conn->query("SELECT * FROM filieres ORDER BY code_filiere");

// Compter le nombre total de cours
$total_cours = $conn->query("SELECT COUNT(*) as total FROM cours")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des cours</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
</head>
<body>
    <div class="container-fluid mt-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                <li class="breadcrumb-item active">Cours</li>
            </ol>
        </nav>

        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                        <h4 class="mb-0"><i class="bi bi-book"></i> Gestion des cours</h4>
                        <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#addCourseModal">
                            <i class="bi bi-plus-circle"></i> Ajouter un cours
                        </button>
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
                                       placeholder="Code, nom, description..."
                                       value="<?php echo htmlspecialchars($search); ?>">
                            </div>

                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="bi bi-search"></i> Filtrer
                                </button>
                                <a href="courses.php" class="btn btn-secondary">
                                    <i class="bi bi-x-circle"></i> Reset
                                </a>
                            </div>
                        </form>

                        <!-- Statistiques -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="card bg-success text-white">
                                    <div class="card-body text-center">
                                        <h3><?php echo $total_cours; ?></h3>
                                        <p class="mb-0">Total cours</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-info text-white">
                                    <div class="card-body text-center">
                                        <h3><?php echo $result->num_rows; ?></h3>
                                        <p class="mb-0">Cours filtrés</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Table des cours -->
                        <?php if ($result->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Code</th>
                                        <th>Nom du cours</th>
                                        <th>Promotion</th>
                                        <th>Filière</th>
                                        <th>Crédits</th>
                                        <th>Semestre</th>
                                        <th>Description</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($course = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <strong class="text-primary"><?php echo $course['code_cours']; ?></strong>
                                        </td>
                                        <td><?php echo htmlspecialchars($course['nom_cours']); ?></td>
                                        <td>
                                            <?php if ($course['nom_promotion']): ?>
                                                <span class="badge bg-primary"><?php echo $course['nom_promotion']; ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($course['code_filiere']): ?>
                                                <span class="badge bg-secondary"><?php echo $course['code_filiere']; ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $course['credits']; ?></td>
                                        <td><?php echo $course['semestre'] ?: '-'; ?></td>
                                        <td>
                                            <?php if (!empty($course['description'])): ?>
                                                <span title="<?php echo htmlspecialchars($course['description']); ?>">
                                                    <?php echo strlen($course['description']) > 50 ?
                                                          htmlspecialchars(substr($course['description'], 0, 50)) . '...' :
                                                          htmlspecialchars($course['description']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <button class="btn btn-sm btn-outline-primary" title="Voir détails">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-warning" title="Modifier">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger" title="Supprimer">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-info text-center">
                            <h5>Aucun cours trouvé</h5>
                            <p>Commencez par <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addCourseModal">ajouter un cours</button>.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Ajouter un cours -->
    <div class="modal fade" id="addCourseModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ajouter un cours</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="code_cours" class="form-label">Code du cours *</label>
                                <input type="text" class="form-control" id="code_cours" name="code_cours" required>
                            </div>
                            <div class="col-md-6">
                                <label for="nom_cours" class="form-label">Nom du cours *</label>
                                <input type="text" class="form-control" id="nom_cours" name="nom_cours" required>
                            </div>
                            <div class="col-md-6">
                                <label for="credits" class="form-label">Crédits</label>
                                <input type="number" class="form-control" id="credits" name="credits" min="0" value="0">
                            </div>
                            <div class="col-md-6">
                                <label for="semestre" class="form-label">Semestre</label>
                                <select class="form-select" id="semestre" name="semestre">
                                    <option value="">Sélectionner</option>
                                    <option value="S1">Semestre 1</option>
                                    <option value="S2">Semestre 2</option>
                                    <option value="S3">Semestre 3</option>
                                    <option value="S4">Semestre 4</option>
                                    <option value="S5">Semestre 5</option>
                                    <option value="S6">Semestre 6</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="id_promotion" class="form-label">Promotion</label>
                                <select class="form-select" id="id_promotion" name="id_promotion">
                                    <option value="">Toutes les promotions</option>
                                    <?php
                                    $promotions->data_seek(0);
                                    while($promo = $promotions->fetch_assoc()):
                                    ?>
                                    <option value="<?php echo $promo['id_promotion']; ?>">
                                        <?php echo $promo['nom_promotion']; ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="id_filiere" class="form-label">Filière</label>
                                <select class="form-select" id="id_filiere" name="id_filiere">
                                    <option value="">Toutes les filières</option>
                                    <?php
                                    $filieres->data_seek(0);
                                    while($filiere = $filieres->fetch_assoc()):
                                    ?>
                                    <option value="<?php echo $filiere['id_filiere']; ?>">
                                        <?php echo $filiere['code_filiere']; ?> - <?php echo $filiere['nom_filiere']; ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="add_course" class="btn btn-primary">Ajouter le cours</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php
    // Traitement de l'ajout de cours
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_course'])) {
        $code_cours = trim($_POST['code_cours']);
        $nom_cours = trim($_POST['nom_cours']);
        $credits = intval($_POST['credits']);
        $semestre = trim($_POST['semestre']);
        $id_promotion = !empty($_POST['id_promotion']) ? intval($_POST['id_promotion']) : null;
        $id_filiere = !empty($_POST['id_filiere']) ? intval($_POST['id_filiere']) : null;
        $description = trim($_POST['description']);

        if (!empty($code_cours) && !empty($nom_cours)) {
            $sql = "INSERT INTO cours (code_cours, nom_cours, credits, semestre, id_promotion, id_filiere, description)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssissis", $code_cours, $nom_cours, $credits, $semestre, $id_promotion, $id_filiere, $description);

            if ($stmt->execute()) {
                echo "<script>alert('Cours ajouté avec succès!'); window.location.href='courses.php';</script>";
            } else {
                echo "<script>alert('Erreur lors de l\'ajout du cours: " . $stmt->error . "');</script>";
            }
            $stmt->close();
        }
    }
    ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>
