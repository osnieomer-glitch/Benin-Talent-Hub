<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isClient()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$client_id = $_SESSION['user_id'];

// Vérifier l'abonnement
checkSubscription($conn, $client_id);

// Récupérer les informations du client
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$client_id]);
$client = $stmt->fetch(PDO::FETCH_ASSOC);

// Statistiques
$stats = [];

// Mes projets
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM projects WHERE client_id = ?");
$stmt->execute([$client_id]);
$stats['total_projects'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Projets ouverts
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM projects WHERE client_id = ? AND status = 'open'");
$stmt->execute([$client_id]);
$stats['open_projects'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Projets en cours
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM projects WHERE client_id = ? AND status = 'in_progress'");
$stmt->execute([$client_id]);
$stats['in_progress'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Projets complétés
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM projects WHERE client_id = ? AND status = 'completed'");
$stmt->execute([$client_id]);
$stats['completed'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total candidatures
$stmt = $conn->prepare("
    SELECT COUNT(*) as total 
    FROM applications a
    JOIN projects p ON a.project_id = p.id
    WHERE p.client_id = ?
");
$stmt->execute([$client_id]);
$stats['total_applications'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Messages non lus
$stats['unread_messages'] = getUnreadMessages($conn, $client_id);

// Mes projets récents
$stmt = $conn->prepare("
    SELECT p.*, c.name as category_name,
           (SELECT COUNT(*) FROM applications WHERE project_id = p.id) as applications_count
    FROM projects p
    JOIN categories c ON p.category_id = c.id
    WHERE p.client_id = ?
    ORDER BY p.created_at DESC
    LIMIT 5
");
$stmt->execute([$client_id]);
$recent_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Candidatures récentes
$stmt = $conn->prepare("
    SELECT a.*, p.title as project_title, u.full_name, u.profile_photo,
           fp.rating, fp.total_projects as freelancer_projects
    FROM applications a
    JOIN projects p ON a.project_id = p.id
    JOIN users u ON a.freelancer_id = u.id
    LEFT JOIN freelancer_profiles fp ON u.id = fp.user_id
    WHERE p.client_id = ? AND a.status = 'pending'
    ORDER BY a.created_at DESC
    LIMIT 5
");
$stmt->execute([$client_id]);
$recent_applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Notifications
$stmt = $conn->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmt->execute([$client_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Client - Bénin Talent Hub</title>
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
                        <div class="card border-0 shadow-sm bg-gradient-primary text-white">
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h2 class="mb-2">Bienvenue, <?php echo $client['full_name']; ?> ! 👋</h2>
                                        <p class="mb-0">Gérez vos projets et trouvez les meilleurs freelancers</p>
                                    </div>
                                    <a href="post-project.php" class="btn btn-light btn-lg">
                                        <i class="fas fa-plus me-2"></i>Publier un projet
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-xl-3 col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Total Projets</p>
                                        <h3 class="mb-0"><?php echo $stats['total_projects']; ?></h3>
                                    </div>
                                    <div class="stat-icon bg-primary bg-opacity-10 text-primary rounded-circle p-3">
                                        <i class="fas fa-project-diagram fa-2x"></i>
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
                                        <p class="text-muted mb-1">Projets Ouverts</p>
                                        <h3 class="mb-0"><?php echo $stats['open_projects']; ?></h3>
                                    </div>
                                    <div class="stat-icon bg-success bg-opacity-10 text-success rounded-circle p-3">
                                        <i class="fas fa-folder-open fa-2x"></i>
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
                                        <p class="text-muted mb-1">En Cours</p>
                                        <h3 class="mb-0"><?php echo $stats['in_progress']; ?></h3>
                                    </div>
                                    <div class="stat-icon bg-warning bg-opacity-10 text-warning rounded-circle p-3">
                                        <i class="fas fa-spinner fa-2x"></i>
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
                                    <div class="stat-icon bg-info bg-opacity-10 text-info rounded-circle p-3">
                                        <i class="fas fa-users fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Content Row -->
                <div class="row g-4">
                    <!-- Recent Projects -->
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Mes Projets Récents</h5>
                                <a href="my-projects.php" class="btn btn-sm btn-outline-primary">Voir tout</a>
                            </div>
                            <div class="card-body p-0">
                                <?php if (!empty($recent_projects)): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($recent_projects as $project): ?>
                                        <div class="list-group-item">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <div>
                                                            <h6 class="mb-1"><?php echo $project['title']; ?></h6>
                                                            <span class="badge bg-secondary"><?php echo $project['category_name']; ?></span>
                                                        </div>
                                                        <?php
                                                        $status_config = [
                                                            'open' => ['class' => 'primary', 'label' => 'Ouvert'],
                                                            'in_progress' => ['class' => 'warning', 'label' => 'En cours'],
                                                            'completed' => ['class' => 'success', 'label' => 'Complété'],
                                                            'cancelled' => ['class' => 'danger', 'label' => 'Annulé']
                                                        ];
                                                        $status = $status_config[$project['status']];
                                                        ?>
                                                        <span class="badge bg-<?php echo $status['class']; ?>">
                                                            <?php echo $status['label']; ?>
                                                        </span>
                                                    </div>
                                                    <p class="mb-2 text-muted small">
                                                        <?php echo substr($project['description'], 0, 100); ?>...
                                                    </p>
                                                    <div class="d-flex gap-3 small text-muted">
                                                        <span><i class="fas fa-money-bill-wave me-1"></i><?php echo formatPrice($project['budget']); ?></span>
                                                        <span><i class="fas fa-user-tie me-1"></i><?php echo $project['applications_count']; ?> candidatures</span>
                                                        <span><i class="fas fa-clock me-1"></i><?php echo timeAgo($project['created_at']); ?></span>
                                                    </div>
                                                </div>
                                                <div class="ms-3">
                                                    <a href="project-details.php?id=<?php echo $project['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                        Voir détails
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">Vous n'avez pas encore de projets</p>
                                        <a href="post-project.php" class="btn btn-primary">
                                            <i class="fas fa-plus me-2"></i>Publier un projet
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Recent Applications -->
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Nouvelles Candidatures</h5>
                            </div>
                            <div class="card-body p-0">
                                <?php if (!empty($recent_applications)): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($recent_applications as $app): ?>
                                        <div class="list-group-item">
                                            <div class="d-flex align-items-start">
                                                <img src="<?php echo $app['profile_photo'] ? '../uploads/profiles/'.$app['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                                     class="rounded-circle me-3" width="50" height="50" alt="">
                                                <div class="flex-grow-1">
                                                    <div class="d-flex justify-content-between align-items-start">
                                                        <div>
                                                            <h6 class="mb-1"><?php echo $app['full_name']; ?></h6>
                                                            <p class="text-muted small mb-1">Projet: <?php echo $app['project_title']; ?></p>
                                                        </div>
                                                        <div class="text-end">
                                                            <div class="fw-bold text-success"><?php echo formatPrice($app['proposed_price']); ?></div>
                                                            <div class="text-warning small">
                                                                <?php 
                                                                $rating = $app['rating'] ?? 0;
                                                                for ($i = 0; $i < 5; $i++): 
                                                                    echo $i < $rating ? '★' : '☆';
                                                                endfor; 
                                                                ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <p class="mb-2 small"><?php echo substr($app['cover_letter'], 0, 100); ?>...</p>
                                                    <div class="d-flex gap-2">
                                                        <a href="application-details.php?id=<?php echo $app['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                            Voir profil
                                                        </a>
                                                        <button class="btn btn-sm btn-success" onclick="acceptApplication(<?php echo $app['id']; ?>)">
                                                            Accepter
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-danger" onclick="rejectApplication(<?php echo $app['id']; ?>)">
                                                            Refuser
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">Aucune nouvelle candidature</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar -->
                    <div class="col-lg-4">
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
                                $plan = $plan_config[$client['subscription_type']];
                                ?>
                                <div class="mb-3">
                                    <i class="fas fa-<?php echo $plan['icon']; ?> fa-4x text-<?php echo $plan['color']; ?>"></i>
                                </div>
                                <h4>Plan <?php echo $plan['label']; ?></h4>
                                
                                <?php if ($client['subscription_type'] !== 'free'): ?>
                                    <p class="text-muted">
                                        Expire le <?php echo date('d/m/Y', strtotime($client['subscription_end'])); ?>
                                    </p>
                                    <?php
                                    $days_left = floor((strtotime($client['subscription_end']) - time()) / (60 * 60 * 24));
                                    if ($days_left <= 7 && $days_left > 0): ?>
                                        <div class="alert alert-warning">
                                            Expire dans <?php echo $days_left; ?> jours
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <p class="text-muted">Passez à un plan premium pour plus de fonctionnalités</p>
                                    <a href="subscription.php" class="btn btn-primary">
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
                                                <i class="fas fa-<?php echo $type_icons[$notif['type']] ?? 'bell'; ?> me-3 mt-1"></i>
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-1"><?php echo $notif['title']; ?></h6>
                                                    <p class="mb-1 small text-muted"><?php echo $notif['message']; ?></p>
                                                    <small class="text-muted"><?php echo timeAgo($notif['created_at']); ?></small>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-bell-slash fa-2x text-muted mb-2"></i>
                                        <p class="text-muted mb-0">Aucune notification</p>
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
                                    <a href="post-project.php" class="btn btn-primary">
                                        <i class="fas fa-plus me-2"></i>Publier un projet
                                    </a>
                                    <a href="search-freelancers.php" class="btn btn-outline-primary">
                                        <i class="fas fa-search me-2"></i>Trouver un freelancer
                                    </a>
                                    <a href="messages.php" class="btn btn-outline-primary">
                                        <i class="fas fa-comments me-2"></i>Messages
                                        <?php if ($stats['unread_messages'] > 0): ?>
                                            <span class="badge bg-danger"><?php echo $stats['unread_messages']; ?></span>
                                        <?php endif; ?>
                                    </a>
                                    <a href="profile.php" class="btn btn-outline-primary">
                                        <i class="fas fa-user me-2"></i>Mon Profil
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
    <script>
        function acceptApplication(id) {
            if (confirm('Accepter cette candidature ?')) {
                fetch('actions/accept-application.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({id: id})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                });
            }
        }

        function rejectApplication(id) {
            if (confirm('Refuser cette candidature ?')) {
                fetch('actions/reject-application.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({id: id})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                });
            }
        }
    </script>
</body>
</html>