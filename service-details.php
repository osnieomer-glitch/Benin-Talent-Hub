<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$database = new Database();
$conn = $database->getConnection();

$service_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $conn->prepare(
    "SELECT s.*, c.name AS category_name, sc.name AS subcategory_name, u.full_name, u.profile_photo, u.id AS freelancer_id,
            AVG(r.rating) AS avg_rating, COUNT(r.id) AS review_count
     FROM services s
     JOIN categories c ON s.category_id = c.id
     LEFT JOIN subcategories sc ON s.subcategory_id = sc.id
     JOIN users u ON s.freelancer_id = u.id
     LEFT JOIN reviews r ON r.freelancer_id = u.id
     WHERE s.id = ? AND s.status = 'active'
     GROUP BY s.id"
);
$stmt->execute([$service_id]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    header('Location: services.php');
    exit;
}

$reviewStmt = $conn->prepare(
    "SELECT r.*, u.full_name, u.profile_photo
     FROM reviews r
     JOIN users u ON r.client_id = u.id
     WHERE r.freelancer_id = ?
     ORDER BY r.created_at DESC
     LIMIT 5"
);
$reviewStmt->execute([$service['freelancer_id']]);
$reviews = $reviewStmt->fetchAll(PDO::FETCH_ASSOC);

$relatedStmt = $conn->prepare(
    "SELECT s.id, s.title, s.price, s.image, u.full_name, c.name AS category_name
     FROM services s
     JOIN users u ON s.freelancer_id = u.id
     JOIN categories c ON s.category_id = c.id
     WHERE s.category_id = ? AND s.id <> ? AND s.status = 'active'
     ORDER BY s.created_at DESC
     LIMIT 4"
);
$relatedStmt->execute([$service['category_id'], $service_id]);
$related_services = $relatedStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($service['title']); ?> - Bénin Talent Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .service-header { background: #f8f9fa; }
        .service-image { object-fit: cover; height: 100%; width: 100%; }
        .star-rating { font-size: 1rem; color: #ffbf00; }
    </style>
</head>
<body>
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
                    <li class="nav-item"><a class="nav-link" href="services.php">Services</a></li>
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
            <div class="mb-4">
                <a href="services.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-2"></i>Retour aux services</a>
            </div>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm">
                        <?php if ($service['image']): ?>
                            <img src="uploads/services/<?php echo htmlspecialchars($service['image']); ?>" class="card-img-top service-image" alt="<?php echo htmlspecialchars($service['title']); ?>">
                        <?php else: ?>
                            <div class="service-image bg-light d-flex align-items-center justify-content-center" style="height: 400px;">
                                <i class="fas fa-briefcase fa-4x text-muted"></i>
                            </div>
                        <?php endif; ?>
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <span class="badge bg-primary mb-2"><?php echo htmlspecialchars($service['category_name']); ?></span>
                                    <?php if ($service['subcategory_name']): ?>
                                        <span class="badge bg-secondary mb-2"><?php echo htmlspecialchars($service['subcategory_name']); ?></span>
                                    <?php endif; ?>
                                    <h1 class="h3 mb-2"><?php echo htmlspecialchars($service['title']); ?></h1>
                                </div>
                                <div class="text-end">
                                    <h3 class="text-success mb-1"><?php echo formatPrice($service['price']); ?></h3>
                                    <small class="text-muted">Prix unique</small>
                                </div>
                            </div>

                            <div class="mb-4">
                                <?php if ($service['review_count'] > 0): ?>
                                    <div class="star-rating mb-1">
                                        <?php for ($i = 0; $i < 5; $i++): ?>
                                            <?php echo $i < round($service['avg_rating']) ? '★' : '☆'; ?>
                                        <?php endfor; ?>
                                        <span class="text-muted ms-2"><?php echo number_format($service['avg_rating'], 1); ?> / 5</span>
                                    </div>
                                    <small class="text-muted"><?php echo $service['review_count']; ?> avis</small>
                                <?php else: ?>
                                    <small class="text-muted">Aucun avis pour le moment</small>
                                <?php endif; ?>
                            </div>

                            <div class="mb-4">
                                <h5>Description</h5>
                                <p class="text-muted" style="white-space: pre-line;"><?php echo nl2br(htmlspecialchars($service['description'])); ?></p>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-4">
                                    <div class="border rounded-3 p-3 h-100">
                                        <h6 class="mb-2">Créé le</h6>
                                        <p class="mb-0 text-muted"><?php echo date('d/m/Y', strtotime($service['created_at'])); ?></p>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="border rounded-3 p-3 h-100">
                                        <h6 class="mb-2">Freelance</h6>
                                        <p class="mb-0 text-muted"><?php echo htmlspecialchars($service['full_name']); ?></p>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="border rounded-3 p-3 h-100">
                                        <h6 class="mb-2">Statut</h6>
                                        <p class="mb-0 text-success">En ligne</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4 mt-3">
                        <div class="col-lg-6">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body">
                                    <h5 class="card-title">Détails du freelance</h5>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?php echo $service['profile_photo'] ? 'uploads/profiles/'.htmlspecialchars($service['profile_photo']) : 'assets/img/default-avatar.png'; ?>" class="rounded-circle" width="70" height="70" alt="<?php echo htmlspecialchars($service['full_name']); ?>">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($service['full_name']); ?></h6>
                                            <p class="text-muted mb-0">Freelance sur Bénin Talent Hub</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body">
                                    <h5 class="card-title">Plus de services</h5>
                                    <p class="text-muted mb-0">Découvrez d'autres services dans la même catégorie ou recherchez un autre service.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($related_services)): ?>
                        <div class="card border-0 shadow-sm mt-3">
                            <div class="card-body">
                                <h5 class="mb-3">Services similaires</h5>
                                <div class="row g-3">
                                    <?php foreach ($related_services as $related): ?>
                                        <div class="col-md-6">
                                            <div class="border rounded-3 p-3 h-100">
                                                <h6><?php echo htmlspecialchars($related['title']); ?></h6>
                                                <p class="text-muted small mb-2"><?php echo htmlspecialchars($related['category_name']); ?></p>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="text-success"><?php echo formatPrice($related['price']); ?></span>
                                                    <a href="service-details.php?id=<?php echo $related['id']; ?>" class="btn btn-sm btn-outline-primary">Voir</a>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body">
                            <h5 class="card-title">Action</h5>
                            <p class="text-muted">Envoyer une demande ou ajouter ce service à vos favoris après connexion.</p>
                            <div class="d-grid gap-2">
                                <a href="services.php?category=<?php echo $service['category_id']; ?>" class="btn btn-outline-primary">Voir plus de services</a>
                                <?php if (!isLoggedIn()): ?>
                                    <a href="auth/login.php" class="btn btn-primary">Se connecter pour contacter</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title">Avis récents</h5>
                            <?php if ($reviews): ?>
                                <?php foreach ($reviews as $review): ?>
                                    <div class="mb-3 border-bottom pb-3">
                                        <div class="d-flex align-items-center mb-2">
                                            <img src="<?php echo $review['profile_photo'] ? 'uploads/profiles/'.htmlspecialchars($review['profile_photo']) : 'assets/img/default-avatar.png'; ?>" class="rounded-circle me-3" width="40" height="40" alt="<?php echo htmlspecialchars($review['full_name']); ?>">
                                            <div>
                                                <strong><?php echo htmlspecialchars($review['full_name']); ?></strong>
                                                <div class="star-rating">
                                                    <?php for ($i = 0; $i < 5; $i++): ?>
                                                        <?php echo $i < $review['rating'] ? '★' : '☆'; ?>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <p class="mb-1 text-muted small"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                                        <small class="text-muted"><?php echo date('d/m/Y', strtotime($review['created_at'])); ?></small>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted">Aucun avis n'a encore été publié pour ce freelance.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
