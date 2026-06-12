<?php
require_once __DIR__ . '/../../includes/functions.php';

// Ensure a PDO connection is available in $conn
if (!isset($conn) || !$conn) {
    $dbPath = __DIR__ . '/../../config/database.php';
    if (file_exists($dbPath)) {
        require_once $dbPath;
        if (class_exists('Database')) {
            $database = new Database();
            $conn = $database->getConnection();
        }
    }
}

$current_page = basename($_SERVER['PHP_SELF']);

// Initialize defaults
$pending_apps = 0;
$has_profile = false;

// Récupérer les stats pour les badges si possible
if (isset($conn) && $conn && isset($_SESSION['user_id'])) {
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM applications WHERE freelancer_id = ? AND status = 'pending'");
        $stmt->execute([$_SESSION['user_id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $pending_apps = $row ? (int)$row['count'] : 0;

        // Vérifier si le profil existe
        $stmt = $conn->prepare("SELECT id FROM freelancer_profiles WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $has_profile = $stmt->fetch(PDO::FETCH_ASSOC) ? true : false;
    } catch (Exception $e) {
        // Fail quietly to avoid breaking the sidebar; keep defaults
        $pending_apps = 0;
        $has_profile = false;
    }
}
?>

<div class="sidebar freelancer-sidebar shadow-sm" style="width: 260px;">
    <div class="p-3 border-bottom">
        <a href="../index.php" class="text-decoration-none">
            <h4 class="mb-0 text-success">
                <i class="fas fa-briefcase"></i> Bénin Talent Hub
            </h4>
        </a>
        <small class="text-muted">Espace Freelancer</small>
    </div>
    
    <nav class="nav flex-column p-3">
        <a class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
            <i class="fas fa-home me-2"></i> Dashboard
        </a>

        <div class="nav-section-title mt-3 mb-2">
            <small class="text-muted text-uppercase fw-bold">Projets</small>
        </div>
        
        <a class="nav-link <?php echo $current_page == 'projects.php' ? 'active' : ''; ?>" href="projects.php">
            <i class="fas fa-search me-2"></i> Trouver des projets
        </a>
        
        <a class="nav-link <?php echo $current_page == 'applications.php' ? 'active' : ''; ?>" href="applications.php">
            <i class="fas fa-paper-plane me-2"></i> Mes candidatures
            <?php if ($pending_apps > 0): ?>
                <span class="badge bg-warning float-end"><?php echo $pending_apps; ?></span>
            <?php endif; ?>
        </a>

        <div class="nav-section-title mt-3 mb-2">
            <small class="text-muted text-uppercase fw-bold">Mes Services</small>
        </div>
        
        <a class="nav-link <?php echo $current_page == 'services.php' ? 'active' : ''; ?>" href="services.php">
            <i class="fas fa-briefcase me-2"></i> Mes services
        </a>
        
        <a class="nav-link <?php echo $current_page == 'add-service.php' ? 'active' : ''; ?>" href="add-service.php">
            <i class="fas fa-plus-circle me-2"></i> Ajouter un service
        </a>

        <div class="nav-section-title mt-3 mb-2">
            <small class="text-muted text-uppercase fw-bold">Mon Profil</small>
        </div>
        
        <a class="nav-link <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>" href="profile.php">
            <i class="fas fa-user me-2"></i> Mon profil
            <?php if (!$has_profile): ?>
                <span class="badge bg-danger float-end">!</span>
            <?php endif; ?>
        </a>
        
        <a class="nav-link <?php echo $current_page == 'portfolio.php' ? 'active' : ''; ?>" href="portfolio.php">
            <i class="fas fa-folder-open me-2"></i> Portfolio
        </a>
        
        <a class="nav-link <?php echo $current_page == 'achievements.php' ? 'active' : ''; ?>" href="achievements.php">
            <i class="fas fa-trophy me-2"></i> Réalisations
        </a>

        <div class="nav-section-title mt-3 mb-2">
            <small class="text-muted text-uppercase fw-bold">Communication</small>
        </div>
        
        <a class="nav-link <?php echo $current_page == 'messages.php' ? 'active' : ''; ?>" href="messages.php">
            <i class="fas fa-comments me-2"></i> Messages
            <?php 
            $unread = getUnreadMessages($conn, $_SESSION['user_id']);
            if ($unread > 0): 
            ?>
                <span class="badge bg-danger float-end"><?php echo $unread; ?></span>
            <?php endif; ?>
        </a>
        
        <a class="nav-link <?php echo $current_page == 'notifications.php' ? 'active' : ''; ?>" href="notifications.php">
            <i class="fas fa-bell me-2"></i> Notifications
        </a>

        <div class="nav-section-title mt-3 mb-2">
            <small class="text-muted text-uppercase fw-bold">Finances</small>
        </div>
        
        <a class="nav-link <?php echo $current_page == 'earnings.php' ? 'active' : ''; ?>" href="earnings.php">
            <i class="fas fa-money-bill-wave me-2"></i> Mes revenus
        </a>
        
        <a class="nav-link <?php echo $current_page == 'subscription.php' ? 'active' : ''; ?>" href="subscription.php">
            <i class="fas fa-crown me-2"></i> Abonnement
        </a>
        
        <hr class="my-2">
        
        <a class="nav-link <?php echo $current_page == 'settings.php' ? 'active' : ''; ?>" href="settings.php">
            <i class="fas fa-cog me-2"></i> Paramètres
        </a>
        
        <a class="nav-link <?php echo $current_page == 'help.php' ? 'active' : ''; ?>" href="help.php">
            <i class="fas fa-question-circle me-2"></i> Aide
        </a>
        
        <hr class="my-2">
        
        <a class="nav-link text-danger" href="../auth/logout.php">
            <i class="fas fa-sign-out-alt me-2"></i> Déconnexion
        </a>
    </nav>
</div>

<style>
.sidebar .nav-link {
    color: #333;
    padding: 10px 15px;
    border-radius: 8px;
    transition: all 0.3s ease;
    margin-bottom: 3px;
    font-size: 0.95rem;
}

.sidebar .nav-link:hover {
    background: #f8f9fa;
    color: #28a745;
    padding-left: 20px;
}

.sidebar .nav-link.active {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    color: white;
    font-weight: 500;
    box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
}

.sidebar .nav-link.active i {
    color: white;
}

.sidebar .nav-link .badge {
    font-size: 0.7rem;
    padding: 0.25em 0.5em;
}

.nav-section-title {
    padding: 0 15px;
}

/* Animation pour les badges */
@keyframes pulse {
    0% {
        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(220, 53, 69, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0);
    }
}

.sidebar .badge.bg-danger {
    animation: pulse 2s infinite;
}
</style>