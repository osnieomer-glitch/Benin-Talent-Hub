<?php
// Assurer que la connexion à la base de données est disponible
if (!isset($conn)) {
    require_once dirname(__DIR__) . '/../config/database.php';
    require_once dirname(__DIR__) . '/../includes/functions.php';
    $database = new Database();
    $conn = $database->getConnection();
}

// Récupérer les infos utilisateur
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Notifications non lues
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$_SESSION['user_id']]);
$unread_notifs = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
?>

<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom shadow-sm sticky-top">
    <div class="container-fluid">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <!-- Search Bar -->
            <form class="d-flex flex-grow-1 me-3" action="search-freelancers.php" method="GET">
                <div class="input-group">
                    <input type="text" name="q" class="form-control" placeholder="Rechercher des freelancers...">
                    <button class="btn btn-outline-primary" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>
            
            <ul class="navbar-nav ms-auto align-items-center">
                <!-- Notifications -->
                <li class="nav-item dropdown">
                    <a class="nav-link position-relative" href="#" id="notificationsDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-bell fa-lg"></i>
                        <?php if ($unread_notifs > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                <?php echo $unread_notifs; ?>
                            </span>
                        <?php endif; ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" style="width: 350px; max-height: 400px; overflow-y: auto;">
                        <li><h6 class="dropdown-header">Notifications</h6></li>
                        <?php
                        $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
                        $stmt->execute([$_SESSION['user_id']]);
                        $notifs = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        if (!empty($notifs)):
                            foreach ($notifs as $notif):
                        ?>
                            <li>
                                <a class="dropdown-item <?php echo !$notif['is_read'] ? 'bg-light' : ''; ?>" href="notifications.php">
                                    <div class="d-flex">
                                        <i class="fas fa-circle text-primary me-2 mt-1" style="font-size: 8px;"></i>
                                        <div>
                                            <strong><?php echo $notif['title']; ?></strong>
                                            <p class="mb-0 small text-muted"><?php echo substr($notif['message'], 0, 50); ?>...</p>
                                            <small class="text-muted"><?php echo timeAgo($notif['created_at']); ?></small>
                                        </div>
                                    </div>
                                </a>
                            </li>
                        <?php 
                            endforeach;
                        else:
                        ?>
                            <li><span class="dropdown-item text-muted">Aucune notification</span></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-center text-primary" href="notifications.php">Voir tout</a></li>
                    </ul>
                </li>
                
                <!-- Messages -->
                <li class="nav-item">
                    <a class="nav-link position-relative" href="messages.php">
                        <i class="fas fa-envelope fa-lg"></i>
                        <?php
                        $unread_msgs = getUnreadMessages($conn, $_SESSION['user_id']);
                        if ($unread_msgs > 0):
                        ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                <?php echo $unread_msgs; ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>
                
                <!-- User Menu -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                        <img src="<?php echo $user['profile_photo'] ? '../uploads/profiles/'.$user['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                             class="rounded-circle me-2" width="35" height="35" alt="">
                        <span><?php echo explode(' ', $user['full_name'])[0]; ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <span class="dropdown-item-text">
                                <strong><?php echo $user['full_name']; ?></strong><br>
                                <small class="text-muted"><?php echo $user['email']; ?></small>
                            </span>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Mon profil</a></li>
                        <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Paramètres</a></li>
                        <li><a class="dropdown-item" href="subscription.php"><i class="fas fa-crown me-2"></i>Abonnement</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="../index.php" target="_blank"><i class="fas fa-external-link-alt me-2"></i>Voir le site</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Déconnexion</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>