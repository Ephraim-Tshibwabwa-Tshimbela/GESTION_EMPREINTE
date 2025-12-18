<?php
session_start();
require_once 'config/database.php';

$conn = connectDB();

// Traiter la mise à jour si le formulaire est soumis
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    $matricule = trim($_POST['matricule']);
    $nom = trim($_POST['nom']);
    $postnom = trim($_POST['postnom']);
    $prenom = trim($_POST['prenom']);

    if (!empty($matricule) && !empty($nom) && !empty($prenom)) {
        $sql = "UPDATE etudiants SET nom = ?, postnom = ?, prenom = ? WHERE matricule = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $nom, $postnom, $prenom, $matricule);

        if ($stmt->execute()) {
            $_SESSION['success'] = "Étudiant mis à jour avec succès.";
        } else {
            $_SESSION['error'] = "Erreur lors de la mise à jour: " . $conn->error;
        }
        $stmt->close();

        header('Location: update_student_names.php');
        exit();
    } else {
        $_SESSION['error'] = "Tous les champs sont requis.";
    }
}

// Récupérer les étudiants avec noms par défaut (pour mise à jour)
$sql = "SELECT matricule, nom, postnom, prenom FROM etudiants WHERE nom = 'Étudiant' ORDER BY matricule LIMIT 50";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mettre à jour les noms des étudiants</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
</head>
<body>
    <div class="container-fluid mt-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                <li class="breadcrumb-item"><a href="students.php">Étudiants</a></li>
                <li class="breadcrumb-item active">Mettre à jour noms</li>
            </ol>
        </nav>

        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-warning text-dark">
                        <h4 class="mb-0"><i class="bi bi-pencil-square"></i> Mettre à jour les noms des étudiants</h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['success'])): ?>
                            <div class="alert alert-success alert-dismissible fade show">
                                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <div class="alert alert-info">
                            <strong>Instructions:</strong> Les étudiants ci-dessous ont des noms par défaut. Entrez les vrais noms et prénoms pour chaque étudiant.
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Matricule</th>
                                        <th>Nom actuel</th>
                                        <th>Postnom actuel</th>
                                        <th>Prénom actuel</th>
                                        <th>Nouveau nom</th>
                                        <th>Nouveau postnom</th>
                                        <th>Nouveau prénom</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($student = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong><?php echo $student['matricule']; ?></strong></td>
                                        <td><?php echo htmlspecialchars($student['nom']); ?></td>
                                        <td><?php echo htmlspecialchars($student['postnom']); ?></td>
                                        <td><?php echo htmlspecialchars($student['prenom']); ?></td>
                                        <form method="POST" class="d-inline">
                                            <td>
                                                <input type="text" class="form-control form-control-sm" name="nom" placeholder="Nom" required>
                                            </td>
                                            <td>
                                                <input type="text" class="form-control form-control-sm" name="postnom" placeholder="Postnom (optionnel)">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control form-control-sm" name="prenom" placeholder="Prénom" required>
                                            </td>
                                            <td>
                                                <input type="hidden" name="matricule" value="<?php echo $student['matricule']; ?>">
                                                <button type="submit" name="update" class="btn btn-sm btn-success">
                                                    <i class="bi bi-check-circle"></i> Mettre à jour
                                                </button>
                                            </td>
                                        </form>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3">
                            <a href="students.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Retour à la liste
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>
