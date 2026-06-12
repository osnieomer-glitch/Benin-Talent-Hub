<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar client-sidebar shadow-sm" style="width: 260px;">
    <div class="p-3 border-bottom">
        <a href="../index.php" class="text-decoration-none">
            <h4 class="mb-0 text-primary">
                <i class="fas fa-briefcase"></i> Bénin Talent Hub
            </h4>
        </a>
        <small class="text-muted">Espace Client</small>
    </div>
    
    <nav class="nav flex-column p-3">
        <a class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
            <i class="fas fa-home me-2"></i> Dashboard
        </a>
        
        <a class="nav-link <?php echo $current_page == 'post-project.php' ? 'active' : ''; ?>" href="post-project.php">
            <i class="fas fa-plus-circle me-2"></i> Publier un projet
        </a>
        
        <a class="nav-link <?php echo $current_page == 'my-projects.php' ? 'active' : ''; ?>" href="my-projects.php">
            <i class="fas fa-project-diagram me-2"></i> Mes projets
            <?php if (isset($stats['open_projects']) && $stats['open_projects'] > 0): ?>
                <span class="badge bg-primary float-end"><?php echo $stats['open_projects']; ?></span>
            <?php endif; ?>
        </a>
        
        <a class="nav-link <?php echo $current_page == 'search-freelancers.php' ? 'active' : ''; ?>" href="search-freelancers.php">
            <i class="fas fa-search me-2"></i> Trouver un freelancer
        </a>
        
        <a class="nav-link <?php echo $current_page == 'messages.php' ? 'active' : ''; ?>" href="messages.php">
            <i class="fas fa-comments me-2"></i> Messages
            <?php 
            if (isset($conn) && isset($_SESSION['user_id'])) {
                $unread = getUnreadMessages($conn, $_SESSION['user_id']);
                if ($unread > 0): 
            ?>
                <span class="badge bg-danger float-end"><?php echo $unread; ?></span>
            <?php 
                endif;
            }
            ?>
        </a>
        
        <a class="nav-link <?php echo $current_page == 'payments.php' ? 'active' : ''; ?>" href="payments.php">
            <i class="fas fa-credit-card me-2"></i> Paiements
        </a>
        
        <a class="nav-link <?php echo $current_page == 'subscription.php' ? 'active' : ''; ?>" href="subscription.php">
            <i class="fas fa-crown me-2"></i> Abonnement
        </a>
        
        <hr class="my-2">
        
        <a class="nav-link <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>" href="profile.php">
            <i class="fas fa-user me-2"></i> Mon profil
        </a>
        
        <a class="nav-link <?php echo $current_page == 'notifications.php' ? 'active' : ''; ?>" href="notifications.php">
            <i class="fas fa-bell me-2"></i> Notifications
        </a>
        
        <a class="nav-link <?php echo $current_page == 'settings.php' ? 'active' : ''; ?>" href="settings.php">
            <i class="fas fa-cog me-2"></i> Paramètres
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
    padding: 12px 15px;
    border-radius: 8px;
    transition: all 0.3s ease;
    margin-bottom: 5px;
}

.sidebar .nav-link:hover {
    background: #f8f9fa;
    color: #198754;
}

.sidebar .nav-link.active {
    background: #198754;
    color: white;
}

.sidebar .nav-link.active i {
    color: white;
}
</style>