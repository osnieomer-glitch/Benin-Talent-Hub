<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$database = new Database();
$conn = $database->getConnection();

$sort = $_GET['sort'] ?? 'recent';

// Récupérer les avis approuvés sur la plateforme
$sql = "SELECT pr.*, u.full_name, u.profile_photo, u.user_type
        FROM platform_reviews pr
        JOIN users u ON pr.user_id = u.id
        WHERE pr.status = 'approved'";

switch ($sort) {
    case 'rating_high':
        $sql .= " ORDER BY pr.rating DESC";
        break;
    case 'rating_low':
        $sql .= " ORDER BY pr.rating ASC";
        break;
    default:
        $sql .= " ORDER BY pr.created_at DESC";
}

$stmt = $conn->prepare($sql);
$stmt->execute();
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques globales
$statsStmt = $conn->query(
    "SELECT COUNT(*) as total, AVG(rating) as avg_rating
     FROM platform_reviews
     WHERE status = 'approved'"
);
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

// Distribution des notes
$distributionStmt = $conn->query(
    "SELECT rating, COUNT(*) as count
     FROM platform_reviews
     WHERE status = 'approved'
     GROUP BY rating
     ORDER BY rating DESC"
);
$distribution = $distributionStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avis Utilisateurs - Bénin Talent Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .rating-badge { font-size: 2.5rem; color: #ffbf00; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center fw-bold text-primary" href="index.php">
                <img src="images/logo.png" alt="Bénin Talent Hub" width="60" height="60" class="me-2 rounded-circle" style="object-fit: cover;">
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
                    <li class="nav-item"><a class="nav-link active" href="reviews.php">Avis</a></li>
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
            <!-- Header -->
            <div class="text-center mb-5">
                <h1 class="mb-3">Avis sur Bénin Talent Hub</h1>
                <p class="text-muted fs-5">Découvrez ce que disent nos utilisateurs de notre plateforme</p>
            </div>

            <!-- Statistiques globales -->
            <div class="row g-4 mb-5">
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm text-center py-4">
                        <div class="rating-badge mb-3">
                            <?php 
                            $avg = $stats['avg_rating'] ?? 0;
                            echo number_format($avg, 1);
                            ?>
                        </div>
                        <h6 class="text-muted mb-2">Note moyenne</h6>
                        <div class="text-warning">
                            <?php 
                            for ($i = 0; $i < 5; $i++): 
                                echo $i < round($avg) ? '★' : '☆';
                            endfor;
                            ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm text-center py-4">
                        <h3 class="mb-3"><?php echo $stats['total']; ?></h3>
                        <h6 class="text-muted">Avis publiés</h6>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm text-center py-4">
                        <h3 class="mb-3 text-success">+<?php echo count($reviews); ?></h3>
                        <h6 class="text-muted">Utilisateurs satisfaits</h6>
                    </div>
                </div>
            </div>

            <!-- Distribution des notes -->
            <div class="row g-4 mb-5">
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title mb-4">Distribution des notes</h5>
                            <?php 
                            $max_count = max(array_column($distribution, 'count')) ?: 1;
                            for ($i = 5; $i >= 1; $i--):
                                $count = 0;
                                foreach ($distribution as $d):
                                    if ($d['rating'] == $i):
                                        $count = $d['count'];
                                        break;
                                    endif;
                                endforeach;
                                $percentage = ($count / $stats['total']) * 100 ?? 0;
                            ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="text-warning">
                                            <?php for ($j = 0; $j < $i; $j++): ?>★<?php endfor; ?>
                                        </span>
                                        <span class="text-muted small"><?php echo $count; ?> avis</span>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-warning" style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>

                <!-- Tri -->
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title mb-4">Filtrer les avis</h5>
                            <form method="GET" class="d-flex gap-2">
                                <select name="sort" class="form-select" onchange="this.form.submit()">
                                    <option value="recent" <?php echo $sort === 'recent' ? 'selected' : ''; ?>>Plus récents</option>
                                    <option value="rating_high" <?php echo $sort === 'rating_high' ? 'selected' : ''; ?>>Mieux notés</option>
                                    <option value="rating_low" <?php echo $sort === 'rating_low' ? 'selected' : ''; ?>>Moins notés</option>
                                </select>
                            </form>
                            <div class="mt-4">
                                <p class="text-muted small mb-2">Avis sur la plateforme</p>
                                <p class="text-muted small">Les avis sont modérés par nos équipes pour garantir leur authenticité.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Liste des avis -->
            <div class="row g-4">
                <?php if (!empty($reviews)): ?>
                    <?php foreach ($reviews as $review): ?>
                        <div class="col-lg-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body">
                                    <div class="d-flex align-items-start mb-3">
                                        <img src="<?php echo $review['profile_photo'] ? 'uploads/profiles/'.$review['profile_photo'] : 'assets/img/default-avatar.png'; ?>" 
                                             class="rounded-circle me-3" width="60" height="60" alt="">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($review['full_name']); ?></h6>
                                            <small class="text-muted">
                                                <i class="fas fa-user me-1"></i>
                                                <?php 
                                                $types = [
                                                    'client' => 'Client',
                                                    'freelancer' => 'Freelancer',
                                                    'admin' => 'Administrateur'
                                                ];
                                                echo $types[$review['user_type']] ?? $review['user_type'];
                                                ?>
                                            </small>
                                        </div>
                                    </div>

                                    <div class="text-warning mb-3">
                                        <?php for ($i = 0; $i < 5; $i++): ?>
                                            <?php echo $i < $review['rating'] ? '★' : '☆'; ?>
                                        <?php endfor; ?>
                                    </div>

                                    <p class="mb-3"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>

                                    <small class="text-muted">
                                        <i class="fas fa-calendar me-1"></i><?php echo date('d/m/Y', strtotime($review['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info text-center py-5">
                            <i class="fas fa-star fa-3x mb-3 d-block text-muted"></i>
                            <p>Aucun avis n'a été publié pour le moment.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- CTA pour laisser un avis -->
            <?php if (isLoggedIn()): ?>
                <div class="row mt-5">
                    <div class="col">
                        <div class="card border-0 bg-primary text-white text-center py-5">
                            <div class="card-body">
                                <h4 class="card-title mb-3">Partagez votre expérience</h4>
                                <p class="mb-4">Votre avis nous aide à améliorer continuellement notre plateforme</p>
                                <a href="<?php echo isAdmin() ? 'admin' : (isClient() ? 'client' : 'freelancer'); ?>/reviews.php" class="btn btn-light">
                                    Laisser un avis
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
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
                <div class="col-lg-2">
                    <h6 class="mb-3">Entreprise</h6>
                    <ul class="list-unstyled">
                        <li><a href="about.php" class="text-white-50">À propos</a></li>
                        <li><a href="contact.php" class="text-white-50">Contactez-nous</a></li>
                        <li><a href="blog.php" class="text-white-50">Blog</a></li>
                    </ul>
                </div>
                <div class="col-lg-4 text-end">
                    <p class="text-white-50">&copy; 2024 Bénin Talent Hub. Tous droits réservés.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
