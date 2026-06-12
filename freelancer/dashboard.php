<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isFreelancer()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$freelancer_id = $_SESSION['user_id'];

// Vérifier l'abonnement
checkSubscription($conn, $freelancer_id);

// Récupérer les informations du freelancer
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$freelancer_id]);
$freelancer = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer le profil freelancer
$stmt = $conn->prepare("
    SELECT fp.*, c.name as category_name 
    FROM freelancer_profiles fp
    LEFT JOIN categories c ON fp.category_id = c.id
    WHERE fp.user_id = ?
");
$stmt->execute([$freelancer_id]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

// Statistiques
$stats = [];

// Mes services
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM services WHERE freelancer_id = ?");
$stmt->execute([$freelancer_id]);
$stats['total_services'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Services actifs
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM services WHERE freelancer_id = ? AND status = 'active'");
$stmt->execute([$freelancer_id]);
$stats['active_services'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Mes candidatures
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM applications WHERE freelancer_id = ?");
$stmt->execute([$freelancer_id]);
$stats['total_applications'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Candidatures en attente
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM applications WHERE freelancer_id = ? AND status = 'pending'");
$stmt->execute([$freelancer_id]);
$stats['pending_applications'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Candidatures acceptées
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM applications WHERE freelancer_id = ? AND status = 'accepted'");
$stmt->execute([$freelancer_id]);
$stats['accepted_applications'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Projets complétés
if ($profile) {
    $stats['completed_projects'] = $profile['total_projects'];
    $stats['rating'] = $profile['rating'];
} else {
    $stats['completed_projects'] = 0;
    $stats['rating'] = 0;
}

// Messages non lus
$stats['unread_messages'] = getUnreadMessages($conn, $freelancer_id);

// Revenus totaux
$stmt = $conn->prepare("SELECT SUM(amount) as total FROM payments WHERE freelancer_id = ? AND status = 'completed'");
$stmt->execute([$freelancer_id]);
$stats['total_earnings'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Projets disponibles récents (selon la catégorie du freelancer)
if ($profile && $profile['category_id']) {
    $stmt = $conn->prepare("
        SELECT p.*, c.name as category_name, u.full_name as client_name,
               (SELECT COUNT(*) FROM applications WHERE project_id = p.id) as applications_count
        FROM projects p
        JOIN categories c ON p.category_id = c.id
        JOIN users u ON p.client_id = u.id
        WHERE p.status = 'open' AND p.category_id = ?
        ORDER BY p.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$profile['category_id']]);
    $available_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $available_projects = [];
}

// Mes candidatures récentes
$stmt = $conn->prepare("
    SELECT a.*, p.title as project_title, p.budget, u.full_name as client_name
    FROM applications a
    JOIN projects p ON a.project_id = p.id
    JOIN users u ON p.client_id = u.id
    WHERE a.freelancer_id = ?
    ORDER BY a.created_at DESC
    LIMIT 5
");
$stmt->execute([$freelancer_id]);
$recent_applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Notifications
$stmt = $conn->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmt->execute([$freelancer_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Freelancer - Bénin Talent Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <div class="flex-grow-1">
            <!-- Navbar -->
            <?php include 'includes/navbar.php'; ?>

            <!-- Content -->
            <div class="container-fluid p-4">
                <!-- Welcome Section -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card border-0 shadow-sm bg-gradient-success text-blak">
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h2 class="mb-2">Bienvenue, <?php echo $freelancer['full_name']; ?> ! 👋</h2>
                                        <p class="mb-0">
                                            <?php if ($profile): ?>
                                                Trouvez de nouveaux projets et développez votre activité
                                            <?php else: ?>
                                                Complétez votre profil pour commencer à recevoir des projets
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    <?php if (!$profile): ?>
                                        <a href="profile.php" class="btn btn-light btn-lg">
                                            <i class="fas fa-user-edit me-2"></i>Compléter mon profil
                                        </a>
                                    <?php else: ?>
                                        <a href="projects.php" class="btn btn-light btn-lg">
                                            <i class="fas fa-search me-2"></i>Trouver des projets
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (!$profile): ?>
                <!-- Alert: Complete Profile -->
                <div class="alert alert-warning alert-dismissible fade show mb-4" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Action requise !</strong> Complétez votre profil pour apparaître dans les recherches et postuler aux projets.
                    <a href="profile.php" class="alert-link">Compléter maintenant</a>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-xl-3 col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Projets Complétés</p>
                                        <h3 class="mb-0"><?php echo $stats['completed_projects']; ?></h3>
                                    </div>
                                    <div class="stat-icon bg-success bg-opacity-10 text-success rounded-circle p-3">
                                        <i class="fas fa-check-circle fa-2x"></i>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <div class="text-warning">
                                        <?php 
                                        $rating = $stats['rating'];
                                        for ($i = 0; $i < 5; $i++): 
                                            echo $i < $rating ? '★' : '☆';
                                        endfor;
                                        ?>
                                        <span class="text-muted small">(<?php echo number_format($rating, 1); ?>)</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Candidatures</p>
                                        <h3 class="mb-0"><?php echo $stats['total_applications']; ?></h3>
                                    </div>
                                    <div class="stat-icon bg-primary bg-opacity-10 text-primary rounded-circle p-3">
                                        <i class="fas fa-paper-plane fa-2x"></i>
                                    </div>
                                </div>
                                <div class="d-flex gap-3 mt-2 small text-muted">
                                    <span class="text-warning"><?php echo $stats['pending_applications']; ?> en attente</span>
                                    <span class="text-success"><?php echo $stats['accepted_applications']; ?> acceptées</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Mes Services</p>
                                        <h3 class="mb-0"><?php echo $stats['total_services']; ?></h3>
                                    </div>
                                    <div class="stat-icon bg-info bg-opacity-10 text-info rounded-circle p-3">
                                        <i class="fas fa-briefcase fa-2x"></i>
                                    </div>
                                </div>
                                <small class="text-muted"><?php echo $stats['active_services']; ?> actifs</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Revenus Totaux</p>
                                        <h3 class="mb-0 text-success"><?php echo formatPrice($stats['total_earnings']); ?></h3>
                                    </div>
                                    <div class="stat-icon bg-warning bg-opacity-10 text-warning rounded-circle p-3">
                                        <i class="fas fa-money-bill-wave fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Content Row -->
                <div class="row g-4">
                    <!-- Available Projects -->
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Projets Disponibles</h5>
                                <a href="projects.php" class="btn btn-sm btn-outline-primary">Voir tout</a>
                            </div>
                            <div class="card-body p-0">
                                <?php if (!empty($available_projects)): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($available_projects as $project): ?>
                                        <div class="list-group-item">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <div>
                                                            <h6 class="mb-1"><?php echo $project['title']; ?></h6>
                                                            <span class="badge bg-secondary"><?php echo $project['category_name']; ?></span>
                                                        </div>
                                                        <span class="badge bg-success"><?php echo formatPrice($project['budget']); ?></span>
                                                    </div>
                                                    <p class="mb-2 text-muted small">
                                                        <?php echo substr($project['description'], 0, 120); ?>...
                                                    </p>
                                                    <div class="d-flex gap-3 small text-muted">
                                                        <span><i class="fas fa-user me-1"></i><?php echo $project['client_name']; ?></span>
                                                        <span><i class="fas fa-users me-1"></i><?php echo $project['applications_count']; ?> candidatures</span>
                                                        <span><i class="fas fa-clock me-1"></i><?php echo timeAgo($project['created_at']); ?></span>
                                                    </div>
                                                </div>
                                                <div class="ms-3">
                                                    <a href="project-details.php?id=<?php echo $project['id']; ?>" class="btn btn-sm btn-primary">
                                                        Postuler
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">
                                            <?php if (!$profile): ?>
                                                Complétez votre profil pour voir les projets disponibles
                                            <?php else: ?>
                                                Aucun projet disponible dans votre catégorie
                                            <?php endif; ?>
                                        </p>
                                        <?php if (!$profile): ?>
                                            <a href="profile.php" class="btn btn-primary">Compléter mon profil</a>
                                        <?php else: ?>
                                            <a href="projects.php" class="btn btn-primary">Voir tous les projets</a>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- My Applications -->
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Mes Candidatures Récentes</h5>
                                <a href="applications.php" class="btn btn-sm btn-outline-primary">Voir tout</a>
                            </div>
                            <div class="card-body p-0">
                                <?php if (!empty($recent_applications)): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($recent_applications as $app): ?>
                                        <div class="list-group-item">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-1"><?php echo $app['project_title']; ?></h6>
                                                    <p class="mb-2 text-muted small">
                                                        Client: <?php echo $app['client_name']; ?> • 
                                                        Budget: <?php echo formatPrice($app['budget']); ?>
                                                    </p>
                                                    <div class="d-flex gap-2 align-items-center">
                                                        <?php
                                                        $status_config = [
                                                            'pending' => ['class' => 'warning', 'icon' => 'clock', 'label' => 'En attente'],
                                                            'accepted' => ['class' => 'success', 'icon' => 'check-circle', 'label' => 'Acceptée'],
                                                            'rejected' => ['class' => 'danger', 'icon' => 'times-circle', 'label' => 'Rejetée']
                                                        ];
                                                        $status = $status_config[$app['status']];
                                                        ?>
                                                        <span class="badge bg-<?php echo $status['class']; ?>">
                                                            <i class="fas fa-<?php echo $status['icon']; ?> me-1"></i>
                                                            <?php echo $status['label']; ?>
                                                        </span>
                                                        <small class="text-muted"><?php echo timeAgo($app['created_at']); ?></small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">Vous n'avez pas encore postulé à des projets</p>
                                        <a href="projects.php" class="btn btn-primary">Parcourir les projets</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar -->
                    <div class="col-lg-4">
                        <!-- Profile Completion -->
                        <?php if ($profile): ?>
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Mon Profil</h5>
                            </div>
                            <div class="card-body text-center">
                                <img src="<?php echo $freelancer['profile_photo'] ? '../uploads/profiles/'.$freelancer['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                     class="rounded-circle mb-3" width="100" height="100" alt="">
                                <h5><?php echo $freelancer['full_name']; ?></h5>
                                <p class="text-muted"><?php echo $profile['category_name'] ?? 'Non défini'; ?></p>
                                <div class="mb-3">
                                    <div class="text-warning">
                                        <?php 
                                        for ($i = 0; $i < 5; $i++): 
                                            echo $i < $stats['rating'] ? '★' : '☆';
                                        endfor;
                                        ?>
                                    </div>
                                    <small class="text-muted"><?php echo $stats['completed_projects']; ?> projets complétés</small>
                                </div>
                                <?php if ($profile['hourly_rate']): ?>
                                <div class="mb-3">
                                    <small class="text-muted d-block">Tarif horaire</small>
                                    <strong class="text-success"><?php echo formatPrice($profile['hourly_rate']); ?>/h</strong>
                                </div>
                                <?php endif; ?>
                                <a href="profile.php" class="btn btn-outline-primary w-100">
                                    <i class="fas fa-edit me-2"></i>Modifier mon profil
                                </a>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="card border-0 shadow-sm border-warning mb-4">
                            <div class="card-body text-center p-4">
                                <i class="fas fa-user-circle fa-4x text-warning mb-3"></i>
                                <h5>Profil incomplet</h5>
                                <p class="text-muted">Complétez votre profil pour:</p>
                                <ul class="text-start mb-3">
                                    <li>Apparaître dans les recherches</li>
                                    <li>Postuler aux projets</li>
                                    <li>Publier vos services</li>
                                    <li>Être contacté par des clients</li>
                                </ul>
                                <a href="profile.php" class="btn btn-warning w-100">
                                    <i class="fas fa-arrow-right me-2"></i>Compléter maintenant
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Subscription Status -->
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Mon Abonnement</h5>
                            </div>
                            <div class="card-body text-center">
                                <?php
                                $plan_config = [
                                    'free' => ['icon' => 'user', 'color' => 'secondary', 'label' => 'Gratuit'],
                                    'monthly' => ['icon' => 'crown', 'color' => 'primary', 'label' => 'Mensuel'],
                                    'yearly' => ['icon' => 'star', 'color' => 'warning', 'label' => 'Annuel']
                                ];
                                $plan = $plan_config[$freelancer['subscription_type']];
                                ?>
                                <div class="mb-3">
                                    <i class="fas fa-<?php echo $plan['icon']; ?> fa-3x text-<?php echo $plan['color']; ?>"></i>
                                </div>
                                <h5>Plan <?php echo $plan['label']; ?></h5>
                                
                                <?php if ($freelancer['subscription_type'] !== 'free'): ?>
                                    <p class="text-muted small">
                                        Expire le <?php echo date('d/m/Y', strtotime($freelancer['subscription_end'])); ?>
                                    </p>
                                <?php else: ?>
                                    <p class="text-muted small">Passez au premium pour plus d'opportunités</p>
                                    <a href="subscription.php" class="btn btn-primary btn-sm">
                                        Mettre à niveau
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Notifications -->
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Notifications</h5>
                                <?php if (!empty($notifications)): ?>
                                    <a href="notifications.php" class="btn btn-sm btn-outline-primary">Voir tout</a>
                                <?php endif; ?>
                            </div>
                            <div class="card-body p-0">
                                <?php if (!empty($notifications)): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($notifications as $notif): ?>
                                        <div class="list-group-item <?php echo !$notif['is_read'] ? 'bg-light' : ''; ?>">
                                            <div class="d-flex">
                                                <?php
                                                $type_icons = [
                                                    'info' => 'info-circle text-info',
                                                    'success' => 'check-circle text-success',
                                                    'warning' => 'exclamation-triangle text-warning',
                                                    'danger' => 'exclamation-circle text-danger'
                                                ];
                                                ?>
                                                <i class="fas fa-<?php echo $type_icons[$notif['type']] ?? 'bell'; ?> me-2 mt-1"></i>
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-1 small"><?php echo $notif['title']; ?></h6>
                                                    <p class="mb-1 small text-muted"><?php echo substr($notif['message'], 0, 50); ?>...</p>
                                                    <small class="text-muted"><?php echo timeAgo($notif['created_at']); ?></small>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-bell-slash fa-2x text-muted mb-2"></i>
                                        <p class="text-muted small mb-0">Aucune notification</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Quick Actions -->
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Actions Rapides</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="projects.php" class="btn btn-primary">
                                        <i class="fas fa-search me-2"></i>Trouver des projets
                                    </a>
                                    <a href="services.php" class="btn btn-outline-primary">
                                        <i class="fas fa-plus me-2"></i>Publier un service
                                    </a>
                                    <a href="messages.php" class="btn btn-outline-primary">
                                        <i class="fas fa-comments me-2"></i>Messages
                                        <?php if ($stats['unread_messages'] > 0): ?>
                                            <span class="badge bg-danger"><?php echo $stats['unread_messages']; ?></span>
                                        <?php endif; ?>
                                    </a>
                                    <a href="portfolio.php" class="btn btn-outline-primary">
                                        <i class="fas fa-briefcase me-2"></i>Mon Portfolio
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
</body>
</html>