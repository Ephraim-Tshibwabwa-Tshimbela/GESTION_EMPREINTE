<?php
session_start();
require_once 'config/database.php';
$conn = connectDB();

// Vérifier si un matricule est fourni
if (!isset($_GET['matricule'])) {
    header('Location: students.php');
    exit();
}

$matricule = $_GET['matricule'];

// Récupérer les données de l'étudiant
$sql = "SELECT e.*, p.nom_promotion, f.code_filiere, f.nom_filiere
        FROM etudiants e
        JOIN promotions p ON e.id_promotion = p.id_promotion
        JOIN filieres f ON e.id_filiere = f.id_filiere
        WHERE e.matricule = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $matricule);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: students.php');
    exit();
}

$student = $result->fetch_assoc();

// Récupérer les promotions et filières pour les listes déroulantes
$promotions = $conn->query("SELECT * FROM promotions ORDER BY nom_promotion");
$filieres = $conn->query("SELECT * FROM filieres ORDER BY code_filiere");

// Traiter la soumission du formulaire
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $postnom = trim($_POST['postnom']);
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $id_promotion = intval($_POST['id_promotion']);
    $id_filiere = intval($_POST['id_filiere']);

    // Validation basique
    $errors = [];
    if (empty($nom)) $errors[] = "Le nom est requis.";
    if (empty($prenom)) $errors[] = "Le prénom est requis.";
    if ($id_promotion <= 0) $errors[] = "Veuillez sélectionner une promotion.";
    if ($id_filiere <= 0) $errors[] = "Veuillez sélectionner une filière.";

    if (empty($errors)) {
        // Mettre à jour l'étudiant
        $update_sql = "UPDATE etudiants SET nom = ?, prenom = ?, postnom = ?, email = ?, telephone = ?, id_promotion = ?, id_filiere = ? WHERE matricule = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("sssssiis", $nom, $prenom, $postnom, $email, $telephone, $id_promotion, $id_filiere, $matricule);

        if ($update_stmt->execute()) {
            $_SESSION['success'] = "Étudiant mis à jour avec succès.";
            header('Location: students.php');
            exit();
        } else {
            $errors[] = "Erreur lors de la mise à jour: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier l'étudiant</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
</head>
<body>
    <div class="container mt-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                <li class="breadcrumb-item"><a href="students.php">Étudiants</a></li>
                <li class="breadcrumb-item active">Modifier</li>
            </ol>
        </nav>

        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-warning text-dark">
                        <h4 class="mb-0"><i class="bi bi-pencil-square"></i> Modifier l'étudiant</h4>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="matricule" class="form-label">Matricule</label>
                                    <input type="text" class="form-control" id="matricule" value="<?php echo htmlspecialchars($student['matricule']); ?>" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label for="nom" class="form-label">Nom *</label>
                                    <input type="text" class="form-control" id="nom" name="nom" value="<?php echo htmlspecialchars($student['nom']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="prenom" class="form-label">Prénom *</label>
                                    <input type="text" class="form-control" id="prenom" name="prenom" value="<?php echo htmlspecialchars($student['prenom']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="postnom" class="form-label">Postnom</label>
                                    <input type="text" class="form-control" id="postnom" name="postnom" value="<?php echo htmlspecialchars($student['postnom']); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($student['email']); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="telephone" class="form-label">Téléphone</label>
                                    <input type="tel" class="form-control" id="telephone" name="telephone" value="<?php echo htmlspecialchars($student['telephone']); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="id_promotion" class="form-label">Promotion *</label>
                                    <select class="form-select" id="id_promotion" name="id_promotion" required>
                                        <option value="">Sélectionner une promotion</option>
                                        <?php while($promo = $promotions->fetch_assoc()): ?>
                                        <option value="<?php echo $promo['id_promotion']; ?>" <?php echo $student['id_promotion'] == $promo['id_promotion'] ? 'selected' : ''; ?>>
                                            <?php echo $promo['nom_promotion']; ?>
                                        </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="id_filiere" class="form-label">Filière *</label>
                                    <select class="form-select" id="id_filiere" name="id_filiere" required>
                                        <option value="">Sélectionner une filière</option>
                                        <?php while($filiere = $filieres->fetch_assoc()): ?>
                                        <option value="<?php echo $filiere['id_filiere']; ?>" <?php echo $student['id_filiere'] == $filiere['id_filiere'] ? 'selected' : ''; ?>>
                                            <?php echo $filiere['code_filiere']; ?> - <?php echo $filiere['nom_filiere']; ?>
                                        </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="mt-4">
                                <button type="submit" class="btn btn-warning me-2">
                                    <i class="bi bi-check-circle"></i> Mettre à jour
                                </button>
                                <a href="students.php" class="btn btn-secondary">
                                    <i class="bi bi-arrow-left"></i> Annuler
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>
