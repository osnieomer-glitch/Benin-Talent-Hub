<?php
require_once __DIR__ . '/../../includes/functions.php';

if (!isset($conn) || !$conn) {
    require_once __DIR__ . '/../../config/database.php';
    $database = new Database();
    $conn = $database->getConnection();
}

if (!isset($_SESSION['user_id'])) {
    return;
}

// Récupérer les infos utilisateur
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer le profil freelancer
$stmt = $conn->prepare("SELECT * FROM freelancer_profiles WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$freelancer_profile = $stmt->fetch(PDO::FETCH_ASSOC);

// Notifications non lues
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$_SESSION['user_id']]);
$unread_notifs = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Messages non lus
$unread_messages = getUnreadMessages($conn, $_SESSION['user_id']);

// Projets disponibles dans ma catégorie
$new_projects_count = 0;
if ($freelancer_profile && $freelancer_profile['category_id']) {
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM projects 
        WHERE status = 'open' 
        AND category_id = ? 
        AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
    ");
    $stmt->execute([$freelancer_profile['category_id']]);
    $new_projects_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}
?>

<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom shadow-sm sticky-top">
    <div class="container-fluid">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <!-- Search Bar -->
            <form class="d-flex flex-grow-1 me-3" action="projects.php" method="GET">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="fas fa-search text-muted"></i>
                    </span>
                    <input type="text" name="q" class="form-control border-start-0" 
                           placeholder="Rechercher des projets..." 
                           style="box-shadow: none;">
                    <button class="btn btn-success" type="submit">
                        Rechercher
                    </button>
                </div>
            </form>
            
            <ul class="navbar-nav ms-auto align-items-center gap-2">
                <!-- New Projects Alert -->
                <?php if ($new_projects_count > 0): ?>
                <li class="nav-item">
                    <a href="projects.php" class="btn btn-sm btn-outline-success position-relative">
                        <i class="fas fa-plus-circle me-1"></i>
                        <?php echo $new_projects_count; ?> nouveau<?php echo $new_projects_count > 1 ? 'x' : ''; ?> projet<?php echo $new_projects_count > 1 ? 's' : ''; ?>
                        <span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle">
                            <span class="visually-hidden">New alerts</span>
                        </span>
                    </a>
                </li>
                <?php endif; ?>

                <!-- Notifications -->
                <li class="nav-item dropdown">
                    <a class="nav-link position-relative" href="#" id="notificationsDropdown" 
                       role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-bell fa-lg text-success"></i>
                        <?php if ($unread_notifs > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                <?php echo $unread_notifs > 9 ? '9+' : $unread_notifs; ?>
                                <span class="visually-hidden">notifications non lues</span>
                            </span>
                        <?php endif; ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow" style="width: 350px; max-height: 400px; overflow-y: auto;">
                        <li>
                            <div class="dropdown-header d-flex justify-content-between align-items-center">
                                <span class="fw-bold">Notifications</span>
                                <?php if ($unread_notifs > 0): ?>
                                    <a href="notifications.php?mark_all_read=1" class="text-primary small">Tout marquer</a>
                                <?php endif; ?>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <?php
                        $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
                        $stmt->execute([$_SESSION['user_id']]);
                        $notifs = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        if (!empty($notifs)):
                            foreach ($notifs as $notif):
                        ?>
                            <li>
                                <a class="dropdown-item <?php echo !$notif['is_read'] ? 'bg-light' : ''; ?>" 
                                   href="notifications.php?read=<?php echo $notif['id']; ?>">
                                    <div class="d-flex align-items-start">
                                        <?php
                                        $type_icons = [
                                            'info' => 'info-circle text-info',
                                            'success' => 'check-circle text-success',
                                            'warning' => 'exclamation-triangle text-warning',
                                            'danger' => 'exclamation-circle text-danger'
                                        ];
                                        ?>
                                        <i class="fas fa-<?php echo $type_icons[$notif['type']] ?? 'bell text-primary'; ?> me-2 mt-1"></i>
                                        <div class="flex-grow-1">
                                            <strong class="d-block"><?php echo $notif['title']; ?></strong>
                                            <small class="text-muted d-block mb-1">
                                                <?php echo substr($notif['message'], 0, 60); ?>...
                                            </small>
                                            <small class="text-muted">
                                                <i class="fas fa-clock me-1"></i><?php echo timeAgo($notif['created_at']); ?>
                                            </small>
                                        </div>
                                    </div>
                                </a>
                            </li>
                        <?php 
                            endforeach;
                        else:
                        ?>
                            <li>
                                <div class="dropdown-item text-center py-3">
                                    <i class="fas fa-bell-slash fa-2x text-muted mb-2"></i>
                                    <p class="text-muted mb-0">Aucune notification</p>
                                </div>
                            </li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-center text-primary fw-bold" href="notifications.php">
                                Voir toutes les notifications
                            </a>
                        </li>
                    </ul>
                </li>
                
                <!-- Messages -->
                <li class="nav-item">
                    <a class="nav-link position-relative" href="messages.php">
                        <i class="fas fa-envelope fa-lg text-success"></i>
                        <?php if ($unread_messages > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                <?php echo $unread_messages > 9 ? '9+' : $unread_messages; ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>

                <!-- Profile Completion Progress -->
                <?php if ($freelancer_profile): 
                    // Calculer le pourcentage de complétion
                    $completion = 0;
                    if ($user['profile_photo']) $completion += 20;
                    if ($freelancer_profile['bio']) $completion += 20;
                    if ($freelancer_profile['skills']) $completion += 20;
                    if ($freelancer_profile['hourly_rate']) $completion += 20;
                    if ($freelancer_profile['portfolio_file']) $completion += 20;
                    
                    if ($completion < 100):
                ?>
                <li class="nav-item dropdown">
                    <a class="nav-link" href="#" data-bs-toggle="dropdown">
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress" style="width: 60px; height: 6px;">
                                <div class="progress-bar bg-<?php echo $completion < 50 ? 'danger' : ($completion < 80 ? 'warning' : 'success'); ?>" 
                                     style="width: <?php echo $completion; ?>%"></div>
                            </div>
                            <small class="text-muted"><?php echo $completion; ?>%</small>
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><h6 class="dropdown-header">Complétez votre profil</h6></li>
                        <li><hr class="dropdown-divider"></li>
                        <li class="dropdown-item-text">
                            <small class="text-muted">Profil à <?php echo $completion; ?>%</small>
                            <div class="progress mt-2" style="height: 8px;">
                                <div class="progress-bar bg-success" style="width: <?php echo $completion; ?>%"></div>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="profile.php">Compléter mon profil</a></li>
                    </ul>
                </li>
                <?php endif; endif; ?>
                
                <!-- User Menu -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" 
                       id="userDropdown" role="button" data-bs-toggle="dropdown">
                        <img src="<?php echo $user['profile_photo'] ? '../uploads/profiles/'.$user['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                             class="rounded-circle me-2 border border-2 border-success" 
                             width="35" height="35" alt="">
                        <span class="d-none d-md-inline"><?php echo explode(' ', $user['full_name'])[0]; ?></span>
                        <?php if ($user['is_verified']): ?>
                            <i class="fas fa-check-circle text-success ms-1" title="Compte vérifié"></i>
                        <?php endif; ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li>
                            <div class="dropdown-item-text">
                                <div class="d-flex align-items-center">
                                    <img src="<?php echo $user['profile_photo'] ? '../uploads/profiles/'.$user['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                         class="rounded-circle me-2" width="50" height="50" alt="">
                                    <div>
                                        <strong class="d-block"><?php echo $user['full_name']; ?></strong>
                                        <small class="text-muted d-block"><?php echo $user['email']; ?></small>
                                        <?php if ($freelancer_profile): ?>
                                            <small class="text-success">
                                                <i class="fas fa-star"></i> 
                                                <?php echo number_format($freelancer_profile['rating'], 1); ?> • 
                                                <?php echo $freelancer_profile['total_projects']; ?> projets
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="dashboard.php">
                                <i class="fas fa-home me-2"></i>Dashboard
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="profile.php">
                                <i class="fas fa-user me-2"></i>Mon profil
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="earnings.php">
                                <i class="fas fa-money-bill-wave me-2"></i>Mes revenus
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="subscription.php">
                                <i class="fas fa-crown me-2"></i>
                                Abonnement
                                <span class="badge bg-<?php echo $user['subscription_type'] === 'free' ? 'secondary' : 'primary'; ?> ms-2">
                                    <?php echo ucfirst($user['subscription_type']); ?>
                                </span>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="settings.php">
                                <i class="fas fa-cog me-2"></i>Paramètres
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="help.php">
                                <i class="fas fa-question-circle me-2"></i>Aide
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="../index.php" target="_blank">
                                <i class="fas fa-external-link-alt me-2"></i>Voir le site public
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger" href="../auth/logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Déconnexion
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<style>
/* Animation pour le pulse sur les badges */
@keyframes pulse-ring {
    0% {
        transform: scale(0.95);
        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7);
    }
    
    70% {
        transform: scale(1);
        box-shadow: 0 0 0 10px rgba(220, 53, 69, 0);
    }
    
    100% {
        transform: scale(0.95);
        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0);
    }
}

.navbar .badge.bg-danger {
    animation: pulse-ring 1.5s infinite;
}

/* Hover effect sur les icônes */
.navbar .nav-link i {
    transition: all 0.3s ease;
}

.navbar .nav-link:hover i {
    transform: scale(1.1);
    color: #28a745 !important;
}

/* Dropdown improvements */
.dropdown-menu {
    border: none;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}

.dropdown-item {
    padding: 0.6rem 1rem;
    transition: all 0.2s ease;
}

.dropdown-item:hover {
    background-color: #f8f9fa;
    padding-left: 1.2rem;
}

/* Notification items */
.dropdown-menu .dropdown-item.bg-light {
    background-color: #e7f5ed !important;
    border-left: 3px solid #198754;
}

/* Search bar focus */
.navbar .form-control:focus {
    border-color: #28a745;
    box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
}
</style>