<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isClient()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$client_id = $_SESSION['user_id'];

$project_id = $_GET['id'] ?? 0;

// Récupérer le projet
$stmt = $conn->prepare("SELECT * FROM projects WHERE id = ? AND client_id = ?");
$stmt->execute([$project_id, $client_id]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    redirect('my-projects.php');
}

// Récupérer les catégories
$stmt = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = $_POST['category_id'];
    $subcategory_id = $_POST['subcategory_id'] ?? null;
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $budget = $_POST['budget'];
    $deadline = $_POST['deadline'];
    
    $stmt = $conn->prepare("
        UPDATE projects 
        SET category_id = ?, subcategory_id = ?, title = ?, description = ?, budget = ?, deadline = ?
        WHERE id = ? AND client_id = ?
    ");
    
    if ($stmt->execute([$category_id, $subcategory_id, $title, $description, $budget, $deadline, $project_id, $client_id])) {
        redirect('project-details.php?id=' . $project_id);
    } else {
        $error = "Erreur lors de la modification";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier le projet - Bénin Talent Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="d-flex">
        <?php include 'includes/sidebar.php'; ?>

        <div class="flex-grow-1">
            <?php include 'includes/navbar.php'; ?>

            <div class="container-fluid p-4">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h2>Modifier le projet</h2>
                            <a href="project-details.php?id=<?php echo $project_id; ?>" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Retour
                            </a>
                        </div>

                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-4">
                                <form method="POST">
                                    <div class="mb-4">
                                        <label class="form-label">Catégorie *</label>
                                        <select name="category_id" id="category_id" class="form-select" required onchange="loadSubcategories()">
                                            <option value="">-- Sélectionner --</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?php echo $cat['id']; ?>" 
                                                        <?php echo $project['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                                    <?php echo $cat['name']; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="mb-4" id="subcategory-div" style="<?php echo $project['subcategory_id'] ? '' : 'display:none;'; ?>">
                                        <label class="form-label">Sous-catégorie</label>
                                        <select name="subcategory_id" id="subcategory_id" class="form-select">
                                            <option value="">-- Sélectionner --</option>
                                        </select>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label">Titre *</label>
                                        <input type="text" name="title" class="form-control" required
                                               value="<?php echo htmlspecialchars($project['title']); ?>">
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label">Description *</label>
                                        <textarea name="description" class="form-control" rows="8" required><?php echo htmlspecialchars($project['description']); ?></textarea>
                                    </div>

                                    <div class="row g-3 mb-4">
                                        <div class="col-md-6">
                                            <label class="form-label">Budget (FCFA) *</label>
                                            <input type="number" name="budget" class="form-control" required
                                                   value="<?php echo $project['budget']; ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Date limite *</label>
                                            <input type="date" name="deadline" class="form-control" required
                                                   value="<?php echo $project['deadline']; ?>">
                                        </div>
                                    </div>

                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary btn-lg">
                                            <i class="fas fa-save me-2"></i>Enregistrer les modifications
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function loadSubcategories() {
            const categoryId = document.getElementById('category_id').value;
            if (!categoryId) {
                document.getElementById('subcategory-div').style.display = 'none';
                return;
            }

            fetch(`../api/get-subcategories.php?category_id=${categoryId}`)
                .then(response => response.json())
                .then(data => {
                    const select = document.getElementById('subcategory_id');
                    select.innerHTML = '<option value="">-- Sélectionner --</option>';
                    
                    if (data.length > 0) {
                        data.forEach(sub => {
                            const option = document.createElement('option');
                            option.value = sub.id;
                            option.textContent = sub.name;
                            if (sub.id == <?php echo $project['subcategory_id'] ?? 0; ?>) {
                                option.selected = true;
                            }
                            select.appendChild(option);
                        });
                        document.getElementById('subcategory-div').style.display = 'block';
                    }
                });
        }

        // Charger les sous-catégories au chargement
        window.addEventListener('load', loadSubcategories);
    </script>
</body>
</html>