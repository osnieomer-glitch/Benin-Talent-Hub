<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$database = new Database();
$conn = $database->getConnection();

$q = trim($_GET['q'] ?? '');
$category = isset($_GET['category']) ? (int)$_GET['category'] : null;
$subcategory = isset($_GET['subcategory']) ? (int)$_GET['subcategory'] : null;
$min_budget = $_GET['min_budget'] ?? '';
$max_budget = $_GET['max_budget'] ?? '';
$sort = $_GET['sort'] ?? 'recent';

// Categories and subcategories for filters
$cats = $conn->query("SELECT * FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

$sql = "SELECT p.*, c.name as category_name, sc.name as subcategory_name, u.full_name as client_name
        FROM projects p
        JOIN categories c ON p.category_id = c.id
        LEFT JOIN subcategories sc ON p.subcategory_id = sc.id
        JOIN users u ON p.client_id = u.id
        WHERE p.status = 'open'";

$params = [];
if ($q !== '') {
    $sql .= " AND (p.title LIKE ? OR p.description LIKE ? OR u.full_name LIKE ? )";
    $like = "%$q%";
    $params[] = $like; $params[] = $like; $params[] = $like;
}

if ($category) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category;
}

if ($subcategory) {
    $sql .= " AND p.subcategory_id = ?";
    $params[] = $subcategory;
}

if ($min_budget !== '') {
    $sql .= " AND p.budget >= ?";
    $params[] = $min_budget;
}

if ($max_budget !== '') {
    $sql .= " AND p.budget <= ?";
    $params[] = $max_budget;
}

switch ($sort) {
    case 'budget_high': $sql .= " ORDER BY p.budget DESC"; break;
    case 'budget_low': $sql .= " ORDER BY p.budget ASC"; break;
    case 'deadline': $sql .= " ORDER BY p.deadline ASC"; break;
    default: $sql .= " ORDER BY p.created_at DESC"; break;
}

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// helper: fetch subcategories via AJAX could be added later
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Projets - Bénin Talent Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>.project-card .card-body {padding:1rem 1.25rem;}</style>
</head>
<body>
    <!-- Navbar (copied from index.php) -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center fw-bold text-primary" href="index.php">
                <img src="images/logo.png" alt="Bénin Talent Hub" width="42" height="42" class="me-2 " style="object-fit: cover;">
                <span>Bénin Talent Hub</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php#services">Services</a></li>
                    <li class="nav-item"><a class="nav-link active" href="projet.php">Projets</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#pricing">Abonnements</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <section class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="mb-0">Parcourir les projets</h1>
                    <p class="text-muted mb-0"><?php echo count($projects); ?> projet(s) disponible(s)</p>
                </div>
                <?php if (!isLoggedIn()): ?>
                    <a href="auth/login.php" class="btn btn-primary">Poster un projet</a>
                <?php elseif (isClient()): ?>
                    <a href="client/post-project.php" class="btn btn-primary">Poster un projet</a>
                <?php else: ?>
                    <button class="btn btn-primary" disabled title="Seuls les clients peuvent poster des projets">Poster un projet</button>
                <?php endif; ?>
            </div>

            <div class="row g-4">
                <div class="col-lg-3">
                    <div class="card border-0 shadow-sm sticky-top" style="top:80px;">
                        <div class="card-body">
                            <form method="GET">
                                <div class="mb-3">
                                    <label class="form-label">Recherche</label>
                                    <input type="text" name="q" class="form-control" placeholder="Mot-clé..." value="<?php echo htmlspecialchars($q); ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Catégorie</label>
                                    <select name="category" class="form-select">
                                        <option value="">Toutes les catégories</option>
                                        <?php foreach ($cats as $c): ?>
                                            <option value="<?php echo $c['id']; ?>" <?php echo $category == $c['id'] ? 'selected' : ''; ?>><?php echo $c['name']; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Budget min</label>
                                    <input type="number" name="min_budget" class="form-control" value="<?php echo htmlspecialchars($min_budget); ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Budget max</label>
                                    <input type="number" name="max_budget" class="form-control" value="<?php echo htmlspecialchars($max_budget); ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Trier</label>
                                    <select name="sort" class="form-select">
                                        <option value="recent" <?php echo $sort=='recent' ? 'selected' : ''; ?>>Plus récents</option>
                                        <option value="budget_high" <?php echo $sort=='budget_high' ? 'selected' : ''; ?>>Budget décroissant</option>
                                        <option value="budget_low" <?php echo $sort=='budget_low' ? 'selected' : ''; ?>>Budget croissant</option>
                                        <option value="deadline" <?php echo $sort=='deadline' ? 'selected' : ''; ?>>Date limite</option>
                                    </select>
                                </div>
                                <div class="d-grid gap-2">
                                    <button class="btn btn-success" type="submit"><i class="fas fa-search me-2"></i>Rechercher</button>
                                    <a href="projet.php" class="btn btn-outline-secondary">Réinitialiser</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-9">
                    <?php if (empty($projects)): ?>
                        <div class="alert alert-info">Aucun projet trouvé.</div>
                    <?php else: ?>
                        <div class="row g-4">
                            <?php foreach ($projects as $p): ?>
                                <div class="col-12">
                                    <div class="card border-0 shadow-sm project-card">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h5><a href="project-details.php?id=<?php echo $p['id']; ?>" class="text-decoration-none"><?php echo htmlspecialchars($p['title']); ?></a></h5>
                                                    <small class="text-muted"><?php echo htmlspecialchars($p['category_name']); ?><?php echo $p['subcategory_name'] ? ' • '.$p['subcategory_name'] : ''; ?></small>
                                                    <p class="mb-1 text-muted small"><?php echo substr($p['description'],0,180); ?>...</p>
                                                </div>
                                                <div class="text-end">
                                                    <div class="fw-bold text-primary"><?php echo formatPrice($p['budget']); ?></div>
                                                    <small class="text-muted"><?php echo $p['deadline'] ? date('d/m/Y', strtotime($p['deadline'])) : ''; ?></small>
                                                    <div class="mt-2">
                                                        <a href="project-details.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-primary">Voir détails</a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer bg-dark text-white pt-5 pb-3 mt-5">
        <div class="container text-center"><p class="mb-0">&copy; 2024 Bénin Talent Hub</p></div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
