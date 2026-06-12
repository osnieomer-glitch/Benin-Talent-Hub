<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$database = new Database();
$conn = $database->getConnection();

$query = trim($_GET['q'] ?? '');
$category_id = isset($_GET['id']) ? (int)$_GET['id'] : null;

// If a specific category id is provided, show details for that category
if ($category_id) {
    $stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$category_id]);
    $category = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$category) {
        header('Location: categories.php');
        exit;
    }

    // Get subcategories
    $stmt = $conn->prepare("SELECT * FROM subcategories WHERE category_id = ? ORDER BY name");
    $stmt->execute([$category_id]);
    $subcategories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get services in this category
    $stmt = $conn->prepare("SELECT s.*, u.full_name, u.profile_photo FROM services s JOIN users u ON s.freelancer_id = u.id WHERE s.category_id = ? AND s.status = 'active' ORDER BY s.created_at DESC");
    $stmt->execute([$category_id]);
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
else {
    // List categories, optionally filtered by search query
    if ($query !== '') {
        $stmt = $conn->prepare("SELECT * FROM categories WHERE name LIKE ? OR description LIKE ? ORDER BY name");
        $like = "%$query%";
        $stmt->execute([$like, $like]);
    } else {
        $stmt = $conn->query("SELECT * FROM categories ORDER BY name");
    }
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catégories - Bénin Talent Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .category-card .category-icon { font-size: 2.2rem; }
    </style>
</head>
<body>
    <!-- Navbar (copié depuis index.php) -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center fw-bold text-primary" href="index.php">
                <img src="images/logo.png" alt="Bénin Talent Hub" width="50" height="50" class="me-2 " style="object-fit: cover;">
                <span>Bénin Talent Hub</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php#services">Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php#projects">Projets</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="categories.php">Catégories</a>
                    </li>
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
                        <li class="nav-item">
                            <a class="nav-link" href="auth/login.php">Connexion</a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-primary btn-sm ms-2" href="auth/register.php">S'inscrire</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <section class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="mb-0"><?php echo $category_id ? htmlspecialchars($category['name']) : 'Toutes les catégories'; ?></h1>
                <form class="d-flex" method="GET" action="categories.php">
                    <input type="text" name="q" class="form-control me-2" placeholder="Rechercher une catégorie..." value="<?php echo htmlspecialchars($query); ?>">
                    <button class="btn btn-primary">Rechercher</button>
                </form>
            </div>

            <?php if ($category_id): ?>
                <p class="text-muted"><?php echo htmlspecialchars($category['description']); ?></p>

                <h5 class="mt-4">Sous-catégories</h5>
                <div class="mb-4">
                    <?php if (!empty($subcategories)): ?>
                        <?php foreach ($subcategories as $sub): ?>
                            <a href="search.php?subcategory=<?php echo $sub['id']; ?>" class="badge bg-light text-dark border me-2 mb-2"><?php echo htmlspecialchars($sub['name']); ?></a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted">Aucune sous-catégorie pour cette catégorie.</p>
                    <?php endif; ?>
                </div>

                <h5>Services dans cette catégorie</h5>
                <div class="row g-4">
                    <?php if (!empty($services)): ?>
                        <?php foreach ($services as $s): ?>
                            <div class="col-lg-4 col-md-6">
                                <div class="card h-100 border-0 shadow-sm">
                                    <?php if ($s['image']): ?>
                                        <img src="uploads/services/<?php echo $s['image']; ?>" class="card-img-top" style="height:160px; object-fit:cover;" alt="">
                                    <?php endif; ?>
                                    <div class="card-body">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($s['title']); ?></h6>
                                        <small class="text-muted d-block mb-2"><?php echo htmlspecialchars($s['full_name']); ?></small>
                                        <p class="text-muted small"><?php echo substr($s['description'],0,100); ?>...</p>
                                        <a href="service-details.php?id=<?php echo $s['id']; ?>" class="btn btn-sm btn-primary">Voir détails</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted">Aucun service trouvé pour cette catégorie.</p>
                    <?php endif; ?>
                </div>

            <?php else: ?>
                <div class="row g-4">
                    <?php if (!empty($categories)): ?>
                        <?php foreach ($categories as $cat): ?>
                        <div class="col-lg-3 col-md-4 col-sm-6">
                            <div class="category-card card h-100 text-center border-0 shadow-sm hover-lift">
                                <div class="card-body">
                                    <div class="category-icon mb-3">
                                        <i class="fas <?php echo htmlspecialchars($cat['icon']); ?> text-primary"></i>
                                    </div>
                                    <h5 class="card-title"><?php echo htmlspecialchars($cat['name']); ?></h5>
                                    <p class="text-muted small"><?php echo substr($cat['description'],0,80); ?>...</p>
                                    <a href="categories.php?id=<?php echo $cat['id']; ?>" class="btn btn-sm btn-outline-primary">Voir plus</a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted">Aucune catégorie trouvée.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer bg-dark text-white pt-5 pb-3">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <h5 class="mb-3"><i class="fas fa-briefcase"></i> Bénin Talent Hub</h5>
                    <p>La première plateforme de freelancing au Bénin connectant talents et opportunités.</p>
                    <div class="social-links mt-3">
                        <a href="#" class="text-white me-3"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-twitter fa-lg"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-linkedin fa-lg"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-instagram fa-lg"></i></a>
                    </div>
                </div>
                <div class="col-lg-2">
                    <h6 class="mb-3">Entreprise</h6>
                    <ul class="list-unstyled">
                        <li><a href="about.php" class="text-white-50">À propos</a></li>
                        <li><a href="blog.php" class="text-white-50">Blog</a></li>
                        <li><a href="careers.php" class="text-white-50">Carrières</a></li>
                        <li><a href="contact.php" class="text-white-50">Contact</a></li>
                    </ul>
                </div>
                <div class="col-lg-2">
                    <h6 class="mb-3">Services</h6>
                    <ul class="list-unstyled">
                        <li><a href="#" class="text-white-50">Pour clients</a></li>
                        <li><a href="#" class="text-white-50">Pour freelancers</a></li>
                        <li><a href="categories.php" class="text-white-50">Catégories</a></li>
                        <li><a href="#" class="text-white-50">Tarifs</a></li>
                    </ul>
                </div>
                <div class="col-lg-2">
                    <h6 class="mb-3">Support</h6>
                    <ul class="list-unstyled">
                        <li><a href="faq.php" class="text-white-50">FAQ</a></li>
                        <li><a href="help.php" class="text-white-50">Aide</a></li>
                        <li><a href="terms.php" class="text-white-50">Conditions</a></li>
                        <li><a href="privacy.php" class="text-white-50">Confidentialité</a></li>
                    </ul>
                </div>
                <div class="col-lg-2">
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
    
