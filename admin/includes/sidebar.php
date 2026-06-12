<?php if (!isset($stats) || !is_array($stats)) { $stats = []; } ?>
<div class="sidebar bg-dark text-white" style="width: 250px;">
    <div class="p-3 border-bottom border-secondary">
        <h4 class="mb-0">
            <i class="fas fa-shield-alt"></i> Admin Panel
        </h4>
    </div>
    
    <nav class="nav flex-column p-3">
        <a class="nav-link text-white <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>" href="index.php">
            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
        </a>
        
        <a class="nav-link text-white <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>" href="profile.php">
            <i class="fas fa-user me-2"></i> Mon profil
        </a>
        
        <a class="nav-link text-white <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>" href="users.php">
            <i class="fas fa-users me-2"></i> Utilisateurs
            <?php if (($stats['total_users'] ?? 0) > 0): ?>
                <span class="badge bg-primary float-end"><?php echo $stats['total_users'] ?? 0; ?></span>
            <?php endif; ?>
        </a>
        
        <a class="nav-link text-white <?php echo basename($_SERVER['PHP_SELF']) == 'verifications.php' ? 'active' : ''; ?>" href="verifications.php">
            <i class="fas fa-user-check me-2"></i> Vérifications
            <?php if (($stats['pending_verifications'] ?? 0) > 0): ?>
                <span class="badge bg-danger float-end"><?php echo $stats['pending_verifications'] ?? 0; ?></span>
            <?php endif; ?>
        </a>
        
        <a class="nav-link text-white <?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : ''; ?>" href="categories.php">
            <i class="fas fa-layer-group me-2"></i> Catégories
        </a>
        
        <a class="nav-link text-white <?php echo basename($_SERVER['PHP_SELF']) == 'projects.php' ? 'active' : ''; ?>" href="projects.php">
            <i class="fas fa-project-diagram me-2"></i> Projets
        </a>
        
        <a class="nav-link text-white <?php echo basename($_SERVER['PHP_SELF']) == 'services.php' ? 'active' : ''; ?>" href="services.php">
            <i class="fas fa-briefcase me-2"></i> Services
        </a>
        
        <a class="nav-link text-white <?php echo basename($_SERVER['PHP_SELF']) == 'subscriptions.php' ? 'active' : ''; ?>" href="subscriptions.php">
            <i class="fas fa-crown me-2"></i> Abonnements
        </a>
        
        <a class="nav-link text-white <?php echo basename($_SERVER['PHP_SELF']) == 'payments.php' ? 'active' : ''; ?>" href="payments.php">
            <i class="fas fa-money-bill-wave me-2"></i> Paiements
        </a>
        
        <a class="nav-link text-white <?php echo basename($_SERVER['PHP_SELF']) == 'notifications.php' ? 'active' : ''; ?>" href="notifications.php">
            <i class="fas fa-bell me-2"></i> Notifications
        </a>
        
        <a class="nav-link text-white <?php echo basename($_SERVER['PHP_SELF']) == 'messages.php' ? 'active' : ''; ?>" href="messages.php">
            <i class="fas fa-comments me-2"></i> Messages
        </a>
        
        <a class="nav-link text-white <?php echo basename($_SERVER['PHP_SELF']) == 'reviews.php' ? 'active' : ''; ?>" href="reviews.php">
            <i class="fas fa-star me-2"></i> Avis
        </a>
        
        <a class="nav-link text-white <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>" href="settings.php">
            <i class="fas fa-cog me-2"></i> Paramètres
        </a>
        
        <hr class="border-secondary">
        
        <a class="nav-link text-white" href="../index.php" target="_blank">
            <i class="fas fa-external-link-alt me-2"></i> Voir le site
        </a>
        
        <a class="nav-link text-danger" href="../auth/logout.php">
            <i class="fas fa-sign-out-alt me-2"></i> Déconnexion
        </a>
    </nav>
</div>