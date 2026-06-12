<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_category':
                $name = sanitize($_POST['name']);
                $description = sanitize($_POST['description']);
                $icon = sanitize($_POST['icon']);
                
                $stmt = $conn->prepare("INSERT INTO categories (name, description, icon) VALUES (?, ?, ?)");
                if ($stmt->execute([$name, $description, $icon])) {
                    $success = "Catégorie ajoutée avec succès";
                } else {
                    $error = "Erreur lors de l'ajout de la catégorie";
                }
                break;
                
            case 'edit_category':
                $id = $_POST['category_id'];
                $name = sanitize($_POST['name']);
                $description = sanitize($_POST['description']);
                $icon = sanitize($_POST['icon']);
                
                $stmt = $conn->prepare("UPDATE categories SET name = ?, description = ?, icon = ? WHERE id = ?");
                if ($stmt->execute([$name, $description, $icon, $id])) {
                    $success = "Catégorie modifiée avec succès";
                } else {
                    $error = "Erreur lors de la modification";
                }
                break;
                
            case 'delete_category':
                $id = $_POST['category_id'];
                $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
                if ($stmt->execute([$id])) {
                    $success = "Catégorie supprimée avec succès";
                } else {
                    $error = "Erreur lors de la suppression";
                }
                break;
                
            case 'add_subcategory':
                $category_id = $_POST['category_id'];
                $name = sanitize($_POST['name']);
                
                $stmt = $conn->prepare("INSERT INTO subcategories (category_id, name) VALUES (?, ?)");
                if ($stmt->execute([$category_id, $name])) {
                    $success = "Sous-catégorie ajoutée avec succès";
                } else {
                    $error = "Erreur lors de l'ajout de la sous-catégorie";
                }
                break;
                
            case 'delete_subcategory':
                $id = $_POST['subcategory_id'];
                $stmt = $conn->prepare("DELETE FROM subcategories WHERE id = ?");
                if ($stmt->execute([$id])) {
                    $success = "Sous-catégorie supprimée avec succès";
                } else {
                    $error = "Erreur lors de la suppression";
                }
                break;
        }
    }
}

// Récupérer les catégories avec leurs sous-catégories
$stmt = $conn->query("
    SELECT c.*, COUNT(DISTINCT s.id) as subcategories_count,
           COUNT(DISTINCT sv.id) as services_count,
           COUNT(DISTINCT p.id) as projects_count
    FROM categories c
    LEFT JOIN subcategories s ON c.id = s.category_id
    LEFT JOIN services sv ON c.id = sv.category_id
    LEFT JOIN projects p ON c.id = p.category_id
    GROUP BY c.id
    ORDER BY c.name
");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Catégories - Admin</title>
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1>Gestion des Catégories</h1>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                        <i class="fas fa-plus me-2"></i>Ajouter une catégorie
                    </button>
                </div>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Categories Grid -->
                <div class="row g-4">
                    <?php foreach ($categories as $category): ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div class="category-icon-lg">
                                        <i class="fas <?php echo $category['icon']; ?> fa-3x text-primary"></i>
                                    </div>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-light" type="button" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a class="dropdown-item" href="#" onclick="editCategory(<?php echo htmlspecialchars(json_encode($category)); ?>)">
                                                    <i class="fas fa-edit me-2"></i>Modifier
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#addSubcategoryModal<?php echo $category['id']; ?>">
                                                    <i class="fas fa-plus me-2"></i>Ajouter sous-catégorie
                                                </a>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <form method="POST" onsubmit="return confirm('Supprimer cette catégorie et toutes ses sous-catégories ?')">
                                                    <input type="hidden" name="action" value="delete_category">
                                                    <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                                                    <button type="submit" class="dropdown-item text-danger">
                                                        <i class="fas fa-trash me-2"></i>Supprimer
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </div>

                                <h5 class="card-title"><?php echo $category['name']; ?></h5>
                                <p class="card-text text-muted small"><?php echo $category['description']; ?></p>

                                <div class="d-flex gap-3 mb-3">
                                    <small class="text-muted">
                                        <i class="fas fa-layer-group me-1"></i>
                                        <?php echo $category['subcategories_count']; ?> sous-catégories
                                    </small>
                                    <small class="text-muted">
                                        <i class="fas fa-briefcase me-1"></i>
                                        <?php echo $category['services_count']; ?> services
                                    </small>
                                    <small class="text-muted">
                                        <i class="fas fa-project-diagram me-1"></i>
                                        <?php echo $category['projects_count']; ?> projets
                                    </small>
                                </div>

                                <?php
                                // Récupérer les sous-catégories
                                $stmt_sub = $conn->prepare("SELECT * FROM subcategories WHERE category_id = ? ORDER BY name");
                                $stmt_sub->execute([$category['id']]);
                                $subcategories = $stmt_sub->fetchAll(PDO::FETCH_ASSOC);
                                ?>

                                <?php if (!empty($subcategories)): ?>
                                <div class="subcategories-list">
                                    <small class="text-muted fw-bold d-block mb-2">Sous-catégories:</small>
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php foreach ($subcategories as $sub): ?>
                                        <span class="badge bg-light text-dark border">
                                            <?php echo $sub['name']; ?>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Supprimer cette sous-catégorie ?')">
                                                <input type="hidden" name="action" value="delete_subcategory">
                                                <input type="hidden" name="subcategory_id" value="<?php echo $sub['id']; ?>">
                                                <button type="submit" class="btn btn-link btn-sm p-0 text-danger ms-1" style="font-size: 0.8em;">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </form>
                                        </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Add Subcategory Modal -->
                    <div class="modal fade" id="addSubcategoryModal<?php echo $category['id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Ajouter une sous-catégorie à "<?php echo $category['name']; ?>"</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST">
                                    <div class="modal-body">
                                        <input type="hidden" name="action" value="add_subcategory">
                                        <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                                        <div class="mb-3">
                                            <label class="form-label">Nom de la sous-catégorie *</label>
                                            <input type="text" name="name" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                        <button type="submit" class="btn btn-primary">Ajouter</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Category Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ajouter une catégorie</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_category">
                        <div class="mb-3">
                            <label class="form-label">Nom de la catégorie *</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Icône FontAwesome *</label>
                            <input type="text" name="icon" class="form-control" placeholder="fa-code" required>
                            <div class="form-text">
                                Exemples: fa-code, fa-paint-brush, fa-bullhorn
                                <a href="https://fontawesome.com/icons" target="_blank">Voir toutes les icônes</a>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Ajouter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div class="modal fade" id="editCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modifier la catégorie</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit_category">
                        <input type="hidden" name="category_id" id="edit_category_id">
                        <div class="mb-3">
                            <label class="form-label">Nom de la catégorie *</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Icône FontAwesome *</label>
                            <input type="text" name="icon" id="edit_icon" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editCategory(category) {
            document.getElementById('edit_category_id').value = category.id;
            document.getElementById('edit_name').value = category.name;
            document.getElementById('edit_description').value = category.description;
            document.getElementById('edit_icon').value = category.icon;
            
            var modal = new bootstrap.Modal(document.getElementById('editCategoryModal'));
            modal.show();
        }
    </script>
</body>
</html>