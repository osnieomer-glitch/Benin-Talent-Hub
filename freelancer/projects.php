<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isFreelancer()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$freelancer_id = $_SESSION['user_id'];

// Vérifier si le profil existe
$stmt = $conn->prepare("SELECT * FROM freelancer_profiles WHERE user_id = ?");
$stmt->execute([$freelancer_id]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer les catégories
$stmt = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Filtres
$search = $_GET['q'] ?? '';
$category = $_GET['category'] ?? ($profile['category_id'] ?? '');
$min_budget = $_GET['min_budget'] ?? '';
$max_budget = $_GET['max_budget'] ?? '';
$sort = $_GET['sort'] ?? 'recent';

// Construction de la requête
$sql = "SELECT p.*, c.name as category_name, sc.name as subcategory_name,
        u.full_name as client_name, u.profile_photo as client_photo,
        (SELECT COUNT(*) FROM applications WHERE project_id = p.id) as applications_count,
        (SELECT COUNT(*) FROM applications WHERE project_id = p.id AND freelancer_id = ?) as my_application
        FROM projects p
        JOIN categories c ON p.category_id = c.id
        LEFT JOIN subcategories sc ON p.subcategory_id = sc.id
        JOIN users u ON p.client_id = u.id
        WHERE p.status = 'open'";

$params = [$freelancer_id];

if (!empty($search)) {
    $sql .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($category)) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category;
}

if (!empty($min_budget)) {
    $sql .= " AND p.budget >= ?";
    $params[] = $min_budget;
}

if (!empty($max_budget)) {
    $sql .= " AND p.budget <= ?";
    $params[] = $max_budget;
}

// Tri
switch ($sort) {
    case 'recent':
        $sql .= " ORDER BY p.created_at DESC";
        break;
    case 'budget_high':
        $sql .= " ORDER BY p.budget DESC";
        break;
    case 'budget_low':
        $sql .= " ORDER BY p.budget ASC";
        break;
    case 'deadline':
        $sql .= " ORDER BY p.deadline ASC";
        break;
    default:
        $sql .= " ORDER BY p.created_at DESC";
}

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stmt = $conn->query("SELECT COUNT(*) as total FROM projects WHERE status = 'open'");
$total_projects = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trouver des Projets - Bénin Talent Hub</title>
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
                    <div>
                        <h1>Trouver des Projets</h1>
                        <p class="text-muted mb-0"><?php echo $total_projects; ?> projets disponibles</p>
                    </div>
                    <?php if (!$profile): ?>
                        <a href="profile.php" class="btn btn-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>Compléter mon profil
                        </a>
                    <?php endif; ?>
                </div>

                <?php if (!$profile): ?>
                <!-- Alert: Complete Profile -->
                <div class="alert alert-warning alert-dismissible fade show mb-4">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Action requise !</strong> Complétez votre profil pour postuler aux projets.
                    <a href="profile.php" class="alert-link">Compléter maintenant</a>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <div class="row g-4">
                    <!-- Filters Sidebar -->
                    <div class="col-lg-3">
                        <div class="card border-0 shadow-sm sticky-top" style="top: 80px;">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">
                                    <i class="fas fa-filter me-2"></i>Filtres
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="GET" id="filterForm">
                                    <!-- Search -->
                                    <div class="mb-3">
                                        <label class="form-label">Recherche</label>
                                        <input type="text" name="q" class="form-control" 
                                               placeholder="Mot-clé..." 
                                               value="<?php echo htmlspecialchars($search); ?>">
                                    </div>

                                    <!-- Category -->
                                    <div class="mb-3">
                                        <label class="form-label">Catégorie</label>
                                        <select name="category" class="form-select">
                                            <option value="">Toutes les catégories</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?php echo $cat['id']; ?>" 
                                                        <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                                    <?php echo $cat['name']; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <!-- Budget Range -->
                                    <div class="mb-3">
                                        <label class="form-label">Budget (FCFA)</label>
                                        <div class="row g-2">
                                            <div class="col-6">
                                                <input type="number" name="min_budget" class="form-control form-control-sm" 
                                                       placeholder="Min" value="<?php echo $min_budget; ?>">
                                            </div>
                                            <div class="col-6">
                                                <input type="number" name="max_budget" class="form-control form-control-sm" 
                                                       placeholder="Max" value="<?php echo $max_budget; ?>">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Sort -->
                                    <div class="mb-3">
                                        <label class="form-label">Trier par</label>
                                        <select name="sort" class="form-select">
                                            <option value="recent" <?php echo $sort == 'recent' ? 'selected' : ''; ?>>
                                                Plus récents
                                            </option>
                                            <option value="budget_high" <?php echo $sort == 'budget_high' ? 'selected' : ''; ?>>
                                                Budget décroissant
                                            </option>
                                            <option value="budget_low" <?php echo $sort == 'budget_low' ? 'selected' : ''; ?>>
                                                Budget croissant
                                            </option>
                                            <option value="deadline" <?php echo $sort == 'deadline' ? 'selected' : ''; ?>>
                                                Date limite proche
                                            </option>
                                        </select>
                                    </div>

                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-success">
                                            <i class="fas fa-search me-2"></i>Appliquer les filtres
                                        </button>
                                        <a href="projects.php" class="btn btn-outline-secondary">
                                            <i class="fas fa-redo me-2"></i>Réinitialiser
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Projects List -->
                    <div class="col-lg-9">
                        <!-- Results Info -->
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-muted">
                                <strong><?php echo count($projects); ?></strong> projet(s) trouvé(s)
                            </span>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-secondary active" onclick="setView('list')">
                                    <i class="fas fa-list"></i>
                                </button>
                                <button class="btn btn-outline-secondary" onclick="setView('grid')">
                                    <i class="fas fa-th"></i>
                                </button>
                            </div>
                        </div>

                        <?php if (!empty($projects)): ?>
                            <div id="projects-container">
                                <?php foreach ($projects as $project): ?>
                                <div class="card border-0 shadow-sm mb-3 hover-lift project-card">
                                    <div class="card-body p-4">
                                        <div class="row">
                                            <div class="col-md-9">
                                                <!-- Header -->
                                                <div class="d-flex justify-content-between align-items-start mb-3">
                                                    <div class="flex-grow-1">
                                                        <h5 class="mb-2">
                                                            <a href="project-details.php?id=<?php echo $project['id']; ?>" 
                                                               class="text-decoration-none text-dark">
                                                                <?php echo $project['title']; ?>
                                                            </a>
                                                        </h5>
                                                        <div class="d-flex gap-2 flex-wrap">
                                                            <span class="badge bg-secondary">
                                                                <?php echo $project['category_name']; ?>
                                                            </span>
                                                            <?php if ($project['subcategory_name']): ?>
                                                                <span class="badge bg-light text-dark">
                                                                    <?php echo $project['subcategory_name']; ?>
                                                                </span>
                                                            <?php endif; ?>
                                                            <?php if ($project['my_application'] > 0): ?>
                                                                <span class="badge bg-info">
                                                                    <i class="fas fa-check me-1"></i>Postulé
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Description -->
                                                <p class="text-muted mb-3">
                                                    <?php echo substr($project['description'], 0, 200); ?>...
                                                </p>

                                                <!-- Meta Info -->
                                                <div class="d-flex flex-wrap gap-3 small text-muted">
                                                    <span>
                                                        <i class="fas fa-user me-1"></i>
                                                        <?php echo $project['client_name']; ?>
                                                    </span>
                                                    <span>
                                                        <i class="fas fa-users me-1"></i>
                                                        <?php echo $project['applications_count']; ?> candidature(s)
                                                    </span>
                                                    <span>
                                                        <i class="fas fa-calendar me-1"></i>
                                                        Deadline: <?php echo date('d/m/Y', strtotime($project['deadline'])); ?>
                                                    </span>
                                                    <span>
                                                        <i class="fas fa-clock me-1"></i>
                                                        <?php echo timeAgo($project['created_at']); ?>
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="col-md-3 text-end">
                                                <div class="mb-3">
                                                    <small class="text-muted d-block">Budget</small>
                                                    <h4 class="text-success mb-0">
                                                        <?php echo formatPrice($project['budget']); ?>
                                                    </h4>
                                                </div>

                                                <?php if ($profile): ?>
                                                    <?php if ($project['my_application'] > 0): ?>
                                                        <button class="btn btn-outline-secondary w-100" disabled>
                                                            <i class="fas fa-check me-2"></i>Déjà postulé
                                                        </button>
                                                    <?php else: ?>
                                                        <a href="project-details.php?id=<?php echo $project['id']; ?>" 
                                                           class="btn btn-success w-100 mb-2">
                                                            <i class="fas fa-paper-plane me-2"></i>Postuler
                                                        </a>
                                                    <?php endif; ?>
                                                    <a href="project-details.php?id=<?php echo $project['id']; ?>" 
                                                       class="btn btn-outline-primary w-100 btn-sm">
                                                        <i class="fas fa-eye me-2"></i>Voir détails
                                                    </a>
                                                <?php else: ?>
                                                    <a href="profile.php" class="btn btn-warning w-100">
                                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                                        Compléter le profil
                                                    </a>
                                                <?php endif; ?>

                                                <?php
                                                $days_left = floor((strtotime($project['deadline']) - time()) / (60 * 60 * 24));
                                                if ($days_left <= 3 && $days_left > 0):
                                                ?>
                                                    <div class="alert alert-warning mt-2 p-2 small mb-0">
                                                        <i class="fas fa-exclamation-triangle me-1"></i>
                                                        Expire dans <?php echo $days_left; ?> jour(s)
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <!-- No Projects Found -->
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center py-5">
                                    <i class="fas fa-search fa-4x text-muted mb-3"></i>
                                    <h5>Aucun projet trouvé</h5>
                                    <p class="text-muted">
                                        Essayez de modifier vos critères de recherche ou 
                                        <a href="projects.php">réinitialiser les filtres</a>
                                    </p>
                                    <?php if ($category): ?>
                                        <a href="projects.php" class="btn btn-primary">
                                            Voir tous les projets
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Load More (Pagination simulation) -->
                        <?php if (count($projects) > 0): ?>
                        <div class="text-center mt-4">
                            <button class="btn btn-outline-primary" id="loadMore" style="display: none;">
                                <i class="fas fa-sync me-2"></i>Charger plus de projets
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // View toggle
        function setView(view) {
            const container = document.getElementById('projects-container');
            const cards = container.querySelectorAll('.project-card');
            
            document.querySelectorAll('.btn-group button').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.closest('button').classList.add('active');
            
            if (view === 'grid') {
                container.classList.add('row', 'g-3');
                cards.forEach(card => {
                    card.classList.add('col-md-6');
                    // Adjust card content for grid view
                    const col9 = card.querySelector('.col-md-9');
                    const col3 = card.querySelector('.col-md-3');
                    if (col9) col9.classList.remove('col-md-9');
                    if (col3) col3.classList.remove('col-md-3', 'text-end');
                });
            } else {
                container.classList.remove('row', 'g-3');
                cards.forEach(card => {
                    card.classList.remove('col-md-6');
                    // Restore list view
                    const firstCol = card.querySelector('.row > div:first-child');
                    const secondCol = card.querySelector('.row > div:last-child');
                    if (firstCol) firstCol.classList.add('col-md-9');
                    if (secondCol) secondCol.classList.add('col-md-3', 'text-end');
                });
            }
        }

        // Save project
        function saveProject(projectId) {
            // Implement save/bookmark functionality
            alert('Fonctionnalité à venir : Sauvegarder le projet #' + projectId);
        }

        // Quick apply
        function quickApply(projectId) {
            if (confirm('Postuler rapidement à ce projet ?')) {
                window.location.href = 'project-details.php?id=' + projectId + '&quick_apply=1';
            }
        }
    </script>
</body>
</html>