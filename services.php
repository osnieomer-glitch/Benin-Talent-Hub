<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$database = new Database();
$conn = $database->getConnection();

// Paramètres de recherche et filtres
$q = trim($_GET['q'] ?? '');
$category = isset($_GET['category']) ? (int)$_GET['category'] : null;
$subcategory = isset($_GET['subcategory']) ? (int)$_GET['subcategory'] : null;
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';
$sort = $_GET['sort'] ?? 'recent';

// Récupérer les catégories pour le filtre
$cats = $conn->query("SELECT * FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les sous-catégories si une catégorie est sélectionnée
$subcats = [];
if ($category) {
    $stmt = $conn->prepare("SELECT * FROM subcategories WHERE category_id = ? ORDER BY name");
    $stmt->execute([$category]);
    $subcats = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Construire la requête SQL
$sql = "SELECT s.*, c.name as category_name, sc.name as subcategory_name, 
        u.full_name, u.profile_photo,
        AVG(r.rating) as avg_rating, COUNT(r.id) as review_count
        FROM services s
        JOIN categories c ON s.category_id = c.id
        LEFT JOIN subcategories sc ON s.subcategory_id = sc.id
        JOIN users u ON s.freelancer_id = u.id
        LEFT JOIN reviews r ON r.freelancer_id = u.id
        WHERE s.status = 'active'";

$params = [];

// Filtre par mot-clé
if ($q !== '') {
    $sql .= " AND (s.title LIKE ? OR s.description LIKE ? OR u.full_name LIKE ?)";
    $like = "%$q%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

// Filtre par catégorie
if ($category) {
    $sql .= " AND s.category_id = ?";
    $params[] = $category;
}

// Filtre par sous-catégorie
if ($subcategory) {
    $sql .= " AND s.subcategory_id = ?";
    $params[] = $subcategory;
}

// Filtre par prix
if ($min_price !== '') {
    $sql .= " AND s.price >= ?";
    $params[] = $min_price;
}

if ($max_price !== '') {
    $sql .= " AND s.price <= ?";
    $params[] = $max_price;
}

// Grouper et trier
$sql .= " GROUP BY s.id";

switch ($sort) {
    case 'price_high': $sql .= " ORDER BY s.price DESC"; break;
    case 'price_low': $sql .= " ORDER BY s.price ASC"; break;
    case 'rating': $sql .= " ORDER BY avg_rating DESC"; break;
    default: $sql .= " ORDER BY s.created_at DESC"; break;
}

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services - Bénin Talent Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .service-card:hover { transform: translateY(-5px); transition: all 0.3s ease; }
        .service-image { height: 200px; object-fit: cover; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center fw-bold text-primary" href="index.php">
                <img src="images/logo.png" alt="Bénin Talent Hub" width="45" height="45" class="me-2 " style="object-fit: cover;">
                <span>Bénin Talent Hub</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link active" href="services.php">Services</a></li>
                    <li class="nav-item"><a class="nav-link" href="projet.php">Projets</a></li>
                    <li class="nav-item"><a class="nav-link" href="categories.php">Catégories</a></li>
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user-circle"></i> Mon Compte
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="<?php echo isAdmin() ? 'admin/index.php' : (isClient() ? 'client/dashboard.php' : 'freelancer/dashboard.php'); ?>">Tableau de bord</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="auth/logout.php">Déconnexion</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="auth/login.php">Connexion</a></li>
                        <li class="nav-item"><a class="btn btn-primary btn-sm ms-2" href="auth/register.php">S'inscrire</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <section class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="mb-0">Parcourir les services</h1>
                    <p class="text-muted mb-0"><?php echo count($services); ?> service(s) disponible(s)</p>
                </div>
                <?php if (isLoggedIn() && isFreelancer()): ?>
                    <a href="freelancer/add-service.php" class="btn btn-primary">Ajouter un service</a>
                <?php endif; ?>
            </div>

            <div class="row g-4">
                <!-- Filters Sidebar -->
                <div class="col-lg-3">
                    <div class="card border-0 shadow-sm sticky-top" style="top: 80px;">
                        <div class="card-body">
                            <h5 class="mb-3"><i class="fas fa-filter me-2"></i>Filtres</h5>
                            <form method="GET">
                                <div class="mb-3">
                                    <label class="form-label">Recherche</label>
                                    <input type="text" name="q" class="form-control" placeholder="Mot-clé..." value="<?php echo htmlspecialchars($q); ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Catégorie</label>
                                    <select name="category" class="form-select" onchange="this.form.submit()">
                                        <option value="">Toutes les catégories</option>
                                        <?php foreach ($cats as $c): ?>
                                            <option value="<?php echo $c['id']; ?>" <?php echo $category == $c['id'] ? 'selected' : ''; ?>><?php echo $c['name']; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <?php if (!empty($subcats)): ?>
                                    <div class="mb-3">
                                        <label class="form-label">Sous-catégorie</label>
                                        <select name="subcategory" class="form-select">
                                            <option value="">Toutes les sous-catégories</option>
                                            <?php foreach ($subcats as $sc): ?>
                                                <option value="<?php echo $sc['id']; ?>" <?php echo $subcategory == $sc['id'] ? 'selected' : ''; ?>><?php echo $sc['name']; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endif; ?>

                                <div class="mb-3">
                                    <label class="form-label">Prix min (FCFA)</label>
                                    <input type="number" name="min_price" class="form-control" value="<?php echo htmlspecialchars($min_price); ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Prix max (FCFA)</label>
                                    <input type="number" name="max_price" class="form-control" value="<?php echo htmlspecialchars($max_price); ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Trier par</label>
                                    <select name="sort" class="form-select">
                                        <option value="recent" <?php echo $sort == 'recent' ? 'selected' : ''; ?>>Plus récents</option>
                                        <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>Prix décroissant</option>
                                        <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>Prix croissant</option>
                                        <option value="rating" <?php echo $sort == 'rating' ? 'selected' : ''; ?>>Mieux notés</option>
                                    </select>
                                </div>

                                <div class="d-grid gap-2">
                                    <button class="btn btn-success" type="submit"><i class="fas fa-search me-2"></i>Rechercher</button>
                                    <a href="services.php" class="btn btn-outline-secondary">Réinitialiser</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Services Grid -->
                <div class="col-lg-9">
                    <?php if (empty($services)): ?>
                        <div class="alert alert-info text-center py-5">
                            <i class="fas fa-search fa-3x mb-3"></i>
                            <p>Aucun service trouvé.</p>
                        </div>
                    <?php else: ?>
                        <div class="row g-4">
                            <?php foreach ($services as $service): ?>
                                <div class="col-lg-4 col-md-6">
                                    <div class="card h-100 border-0 shadow-sm service-card">
                                        <?php if ($service['image']): ?>
                                            <img src="uploads/services/<?php echo htmlspecialchars($service['image']); ?>" class="card-img-top service-image" alt="<?php echo htmlspecialchars($service['title']); ?>">
                                        <?php else: ?>
                                            <div class="service-image bg-light d-flex align-items-center justify-content-center">
                                                <i class="fas fa-briefcase fa-3x text-muted"></i>
                                            </div>
                                        <?php endif; ?>

                                        <div class="card-body">
                                            <h6 class="card-title"><?php echo htmlspecialchars($service['title']); ?></h6>
                                            <p class="text-muted small mb-2"><?php echo htmlspecialchars($service['category_name']); ?></p>

                                            <div class="d-flex align-items-center gap-2 mb-3">
                                                <img src="<?php echo $service['profile_photo'] ? 'uploads/profiles/'.$service['profile_photo'] : 'assets/img/default-avatar.png'; ?>" 
                                                     class="rounded-circle" width="32" height="32" alt="">
                                                <small><?php echo htmlspecialchars($service['full_name']); ?></small>
                                            </div>

                                            <?php if ($service['review_count'] > 0): ?>
                                                <div class="mb-2">
                                                    <small class="text-warning">
                                                        <?php for ($i = 0; $i < 5; $i++): ?>
                                                            <?php echo $i < round($service['avg_rating']) ? '★' : '☆'; ?>
                                                        <?php endfor; ?>
                                                        <span class="text-muted">(<?php echo $service['review_count']; ?>)</span>
                                                    </small>
                                                </div>
                                            <?php endif; ?>

                                            <p class="text-muted small"><?php echo substr($service['description'], 0, 100); ?>...</p>

                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <small class="text-muted d-block">À partir de</small>
                                                    <strong class="text-success"><?php echo formatPrice($service['price']); ?></strong>
                                                </div>
                                                <a href="service-details.php?id=<?php echo $service['id']; ?>" class="btn btn-sm btn-outline-primary">Voir détails</a>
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

    <!-- Footer -->
    <footer class="footer bg-dark text-white pt-5 pb-3 mt-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <h5 class="mb-3"><i class="fas fa-briefcase"></i> Bénin Talent Hub</h5>
                    <p>La première plateforme de freelancing au Bénin connectant talents et opportunités.</p>
                </div>
                <div class="col-lg-2">
                    <h6 class="mb-3">Services</h6>
                    <ul class="list-unstyled">
                        <li><a href="services.php" class="text-white-50">Services</a></li>
                        <li><a href="projet.php" class="text-white-50">Projets</a></li>
                        <li><a href="categories.php" class="text-white-50">Catégories</a></li>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h6 class="mb-3">Contact</h6>
                    <ul class="list-unstyled text-white-50">
                        <li><i class="fas fa-map-marker-alt me-2"></i> Cotonou, Bénin</li>
                        <li><i class="fas fa-phone me-2"></i> +229 XX XX XX XX</li>
                        <li><i class="fas fa-envelope me-2"></i> contact@freelancebenin.com</li>
                    </ul>
                </div>
            </div>
            <hr class="my-4 bg-white">
            <div class="text-center">
                <p class="mb-0">&copy; 2024 Bénin Talent Hub. Tous droits réservés.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
