<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom shadow-sm">
    <div class="container-fluid">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="notificationsDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-bell"></i>
                        <span class="badge bg-danger rounded-pill">3</span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" style="width: 300px;">
                        <li><h6 class="dropdown-header">Notifications récentes</h6></li>
                        <li><a class="dropdown-item" href="#">Nouvelle inscription</a></li>
                        <li><a class="dropdown-item" href="#">Nouveau projet publié</a></li>
                        <li><a class="dropdown-item" href="#">Vérification en attente</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-center" href="notifications.php">Voir toutes</a></li>
                    </ul>
                </li>
                
                <?php
                    $admin_avatar = '../assets/img/admin-avatar.png';
                    if (!empty($_SESSION['user_id'])) {
                        if (isset($admin) && !empty($admin['profile_photo'])) {
                            $admin_avatar = '../uploads/profiles/' . $admin['profile_photo'];
                        } elseif (isset($conn)) {
                            $stmt = $conn->prepare('SELECT profile_photo FROM users WHERE id = ? LIMIT 1');
                            if ($stmt->execute([$_SESSION['user_id']])) {
                                $avatar = $stmt->fetchColumn();
                                if ($avatar) {
                                    $admin_avatar = '../uploads/profiles/' . $avatar;
                                }
                            }
                        }
                    }
                ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown">
                        <img src="<?php echo escape($admin_avatar); ?>" class="rounded-circle me-2" width="30" height="30" alt="">
                        Administrateur
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Mon profil</a></li>
                        <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Paramètres</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Déconnexion</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>