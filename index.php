<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$database = new Database();
$conn = $database->getConnection();

// Récupérer les catégories
$stmt = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les services récents
$stmt = $conn->query("
    SELECT s.*, u.full_name, u.profile_photo, c.name as category_name 
    FROM services s 
    JOIN users u ON s.freelancer_id = u.id 
    JOIN categories c ON s.category_id = c.id 
    WHERE s.status = 'active' 
    ORDER BY s.created_at DESC 
    LIMIT 6
");
$recent_services = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les projets récents
$stmt = $conn->query("
    SELECT p.*, c.name as category_name 
    FROM projects p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.status = 'open' 
    ORDER BY p.created_at DESC 
    LIMIT 6
");
$recent_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les avis
$stmt = $conn->query("
    SELECT r.*, u.full_name, u.profile_photo 
    FROM reviews r 
    JOIN users u ON r.client_id = u.id 
    ORDER BY r.created_at DESC 
    LIMIT 3
");
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Charger les images du carrousel depuis le dossier images (exclure les logos)
$all_images = glob('images/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE);
$hero_images = [];
if ($all_images) {
    foreach ($all_images as $img) {
        $fname = strtolower(basename($img));
        // Exclure les fichiers de type logo, favicon ou icon
        if (strpos($fname, 'logo') !== false || strpos($fname, 'favicon') !== false || strpos($fname, 'icon') !== false) {
            continue;
        }
        $hero_images[] = $img;
    }
}
// Si aucun visuel non-logo trouvé, utiliser l'illustration par défaut
if (empty($hero_images)) {
    $hero_images = ['assets/img/hero-illustration.svg'];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bénin Talent Hub - Plateforme de Services Professionnels</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="index.php">
                <img src="images/logo.png" alt="Bénin Talent Hub" width="45" height="45" class="me-2 " style="object-fit: cover;"> Bénin Talent Hub
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
                
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#services">Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#projects">Projets</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="categories.php">Catégories</a>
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

    <!-- Hero Section (carousel as background, centered overlay text) -->
    <section class="hero-section position-relative text-white" style="min-height:80vh; overflow:hidden;">
        <!-- Background carousel (fills section) -->
        <div id="heroCarousel" class="carousel slide position-absolute top-0 start-0 w-100 h-100" data-bs-ride="carousel" style="z-index:0;">
            <div class="carousel-inner h-100">
                <?php foreach ($hero_images as $index => $image): ?>
                    <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?> h-100">
                        <img src="<?php echo $image; ?>" class="d-block w-100 h-100" alt="Slide <?php echo $index + 1; ?>" style="object-fit:cover;">
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="hero-overlay position-absolute top-0 start-0 w-100 h-100" style="z-index:1;"></div>
            <?php if (count($hero_images) > 1): ?>
                <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Précédent</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Suivant</span>
                </button>
            <?php endif; ?>
        </div>

        <!-- Overlay: soft aqua tint + subtle darkening for readability -->

        <!-- Centered content -->
        <div class="container position-relative" style="z-index:2;">
            <div class="row justify-content-center align-items-center" style="min-height:80vh;">
                <div class="col-12 col-lg-8 text-center" >
                    <h1 class="display-4 fw-bold mb-4 mt-5 " style="margin-top: 100px;">Trouvez les meilleurs talents du Bénin</h1>
                    <p class="lead mb-4 mt-5">Connectez-vous avec des freelancers professionnels pour tous vos projets</p>
                    <div class="d-flex gap-3 justify-content-center">
                        <a href="auth/register.php?type=client" class="btn btn-light btn-lg mt-5 mb-5">Poster un projet</a>
                        <a href="auth/register.php?type=freelancer" class="btn btn-outline-light btn-lg mt-5 mb-5">Devenir freelancer</a>
                    </div>
                    <!-- Search bar overlaid on hero -->
                    <div class="hero-search mb-5 mt-5 d-flex justify-content-center" style="position:absolute; top:50px; left:50%; width:100%; max-width:1000px; transform: translateX(-50%);">

                        <form action="search.php" method="GET" class="search-form w-100" style="max-width:1000px;margin-bottom:10vh;">
                            <div class="input-group input-group-lg shadow">
                                <input type="text" name="q" class="form-control" placeholder="Rechercher...">
                                <select name="type" class="form-select" style="max-width: 150px;">
                                    <option value="all">Tous</option>
                                    <option value="service">Services</option>
                                    <option value="project">Projets</option>
                                    <option value="freelancer">Freelancers</option>
                                </select>
                                <select name="category" class="form-select" style="max-width: 150px;">
                                    <option value="">Toutes catégories</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search"></i> Rechercher
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Search Bar moved into hero section as overlay -->

    <!-- Categories -->
    <section class="categories-section py-5">
        <div class="container">
            <h2 class="text-center mb-5">Explorez par catégorie</h2>
            <div class="row g-4">
                <?php foreach (array_slice($categories, 0, 8) as $category): ?>
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <div class="category-card card h-100 text-center border-0 shadow-sm hover-lift">
                        <div class="card-body">
                            <div class="category-icon mb-3">
                                <i class="fas <?php echo $category['icon']; ?> fa-3x text-primary"></i>
                            </div>
                            <h5 class="card-title"><?php echo $category['name']; ?></h5>
                            <p class="text-muted small"><?php echo substr($category['description'], 0, 50); ?>...</p>
                            <a href="category.php?id=<?php echo $category['id']; ?>" class="btn btn-sm btn-outline-success">Explorer</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Recent Services -->
    <section id="services" class="services-section py-5 bg-light">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Services récents</h2>
                <a href="services.php" class="btn btn-outline-success">Voir tout</a>
            </div>
            <div class="row g-4">
                <?php foreach ($recent_services as $service): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="service-card card h-100 border-0 shadow-sm hover-lift">
                        <?php if ($service['image']): ?>
                        <img src="uploads/services/<?php echo $service['image']; ?>" class="card-img-top" alt="<?php echo $service['title']; ?>" style="height: 200px; object-fit: cover;">
                        <?php endif; ?>
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <img src="<?php echo $service['profile_photo'] ? 'uploads/profiles/'.$service['profile_photo'] : 'assets/img/default-avatar.png'; ?>" 
                                     class="rounded-circle me-2" width="40" height="40" alt="">
                                <div>
                                    <h6 class="mb-0"><?php echo $service['full_name']; ?></h6>
                                    <small class="text-muted"><?php echo $service['category_name']; ?></small>
                                </div>
                            </div>
                            <h5 class="card-title"><?php echo $service['title']; ?></h5>
                            <p class="card-text text-muted"><?php echo substr($service['description'], 0, 100); ?>...</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-primary fw-bold"><?php echo formatPrice($service['price']); ?></span>
                                <a href="service-details.php?id=<?php echo $service['id']; ?>" class="btn btn-sm btn-primary">Voir détails</a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Recent Projects -->
    <section id="projects" class="projects-section py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Projets récents</h2>
                <a href="projet.php" class="btn btn-outline-success">Voir tout</a>
            </div>
            <div class="row g-4">
                <?php foreach ($recent_projects as $project): ?>
                <div class="col-lg-6">
                    <div class="project-card card border-0 shadow-sm hover-lift">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <span class="badge bg-success"><?php echo $project['category_name']; ?></span>
                                <small class="text-muted"><?php echo timeAgo($project['created_at']); ?></small>
                            </div>
                            <h5 class="card-title"><?php echo $project['title']; ?></h5>
                            <p class="card-text text-muted"><?php echo substr($project['description'], 0, 150); ?>...</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-money-bill-wave text-success me-2"></i>
                                    <span class="fw-bold"><?php echo formatPrice($project['budget']); ?></span>
                                </div>
                                <a href="project-details.php?id=<?php echo $project['id']; ?>" class="btn btn-sm btn-outline-success">Postuler</a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Pricing -->
    <section id="pricing" class="pricing-section py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-5">Nos offres d'abonnement</h2>
            <div class="row g-4 justify-content-center">
                <!-- Free -->
                <div class="col-lg-4 col-md-6">
                    <div class="pricing-card card h-100 border-0 shadow">
                        <div class="card-body text-center">
                            <h3 class="card-title">Gratuit</h3>
                            <h2 class="display-4 my-4">0 <small class="fs-6">FCFA</small></h2>
                            <ul class="list-unstyled mb-4">
                                <li class="mb-3"><i class="fas fa-check text-success me-2"></i> 3 projets/mois</li>
                                <li class="mb-3"><i class="fas fa-check text-success me-2"></i> 5 candidatures/mois</li>
                                <li class="mb-3"><i class="fas fa-check text-success me-2"></i> Support basique</li>
                                <li class="mb-3"><i class="fas fa-times text-danger me-2"></i> Badge vérifié</li>
                            </ul>
                            <a href="auth/register.php" class="btn btn-outline-success w-100">Commencer</a>
                        </div>
                    </div>
                </div>
                
                <!-- Monthly -->
                <div class="col-lg-4 col-md-6">
                    <div class="pricing-card card h-100 border-success border-2 shadow-lg">
                        <div class="card-body text-center position-relative">
                            <span class="badge bg-success position-absolute top-0 start-50 translate-middle">Populaire</span>
                            <h3 class="card-title">Mensuel</h3>
                            <h2 class="display-4 my-4">5,000 <small class="fs-6">FCFA/mois</small></h2>
                            <ul class="list-unstyled mb-4">
                                <li class="mb-3"><i class="fas fa-check text-success me-2"></i> Projets illimités</li>
                                <li class="mb-3"><i class="fas fa-check text-success me-2"></i> Candidatures illimitées</li>
                                <li class="mb-3"><i class="fas fa-check text-success me-2"></i> Support prioritaire</li>
                                <li class="mb-3"><i class="fas fa-check text-success me-2"></i> Badge vérifié</li>
                            </ul>
                            <a href="auth/register.php?plan=monthly" class="btn btn-success w-100">Choisir</a>
                        </div>
                    </div>
                </div>
                
                <!-- Yearly -->
                <div class="col-lg-4 col-md-6">
                    <div class="pricing-card card h-100 border-0 shadow">
                        <div class="card-body text-center">
                            <h3 class="card-title">Annuel</h3>
                            <h2 class="display-4 my-4">50,000 <small class="fs-6">FCFA/an</small></h2>
                            <p class="text-success mb-3">Économisez 10,000 FCFA</p>
                            <ul class="list-unstyled mb-4">
                                <li class="mb-3"><i class="fas fa-check text-success me-2"></i> Tous les avantages Mensuel</li>
                                <li class="mb-3"><i class="fas fa-check text-success me-2"></i> Profil mis en avant</li>
                                <li class="mb-3"><i class="fas fa-check text-success me-2"></i> Analytics avancés</li>
                                <li class="mb-3"><i class="fas fa-check text-success me-2"></i> Formation gratuite</li>
                            </ul>
                            <a href="auth/register.php?plan=yearly" class="btn btn-outline-success w-100">Choisir</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Reviews -->
    <section class="reviews-section py-5">
        <div class="container">
            <h2 class="text-center mb-5">Ce que disent nos utilisateurs</h2>
            <div class="row g-4">
                <?php foreach ($reviews as $review): ?>
                <div class="col-lg-4">
                    <div class="review-card card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <img src="<?php echo $review['profile_photo'] ? 'uploads/profiles/'.$review['profile_photo'] : 'assets/img/default-avatar.png'; ?>" 
                                     class="rounded-circle me-3" width="50" height="50" alt="">
                                <div>
                                    <h6 class="mb-0"><?php echo $review['full_name']; ?></h6>
                                    <div class="text-warning">
                                        <?php for ($i = 0; $i < $review['rating']; $i++): ?>
                                            <i class="fas fa-star"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                            </div>
                            <p class="card-text"><?php echo $review['comment']; ?></p>
                            <small class="text-muted"><?php echo timeAgo($review['created_at']); ?></small>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section bg-success text-white py-5">
        <div class="container text-center">
            <h2 class="mb-4">Prêt à commencer votre projet ?</h2>
            <p class="lead mb-4">Rejoignez des milliers de clients et freelancers satisfaits</p>
            <div class="d-flex gap-3 justify-content-center">
                <a href="auth/register.php?type=client" class="btn btn-light btn-lg">Poster un projet</a>
                <a href="auth/register.php?type=freelancer" class="btn btn-outline-light btn-lg">Trouver des missions</a>
            </div>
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
                        <li><a href="services.php" class="text-white-50">Pour clients</a></li>
                        <li><a href="freelancer/services.php" class="text-white-50">Pour freelancers</a></li>
                        <li><a href="categories.php" class="text-white-50">Catégories</a></li>
                        <li><a href="index.php#pricing" class="text-white-50">Tarifs</a></li>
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
                        <li><i class="fas fa-phone me-2"></i> +2290153524841</li>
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
    <script src="assets/js/main.js"></script>
</body>
</html>