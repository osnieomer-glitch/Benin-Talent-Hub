<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isFreelancer()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$freelancer_id = $_SESSION['user_id'];

// Marquer toutes comme lues
if (isset($_GET['mark_all_read'])) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$freelancer_id]);
    redirect('notifications.php');
}

// Marquer une notification comme lue
if (isset($_GET['read']) && $_GET['read']) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['read'], $freelancer_id]);
}

// Supprimer une notification
if (isset($_GET['delete']) && $_GET['delete']) {
    $stmt = $conn->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['delete'], $freelancer_id]);
    redirect('notifications.php');
}

// Supprimer toutes les notifications lues
if (isset($_GET['clear_read'])) {
    $stmt = $conn->prepare("DELETE FROM notifications WHERE user_id = ? AND is_read = 1");
    $stmt->execute([$freelancer_id]);
    redirect('notifications.php');
}

// Récupérer les notifications
$filter = $_GET['filter'] ?? 'all';

$sql = "SELECT * FROM notifications WHERE user_id = ?";
$params = [$freelancer_id];

if ($filter === 'unread') {
    $sql .= " AND is_read = 0";
} elseif ($filter !== 'all') {
    $sql .= " AND type = ?";
    $params[] = $filter;
}

$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compter les non lues
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$freelancer_id]);
$unread_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Freelance Bénin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="d-flex">
        <?php include 'includes/sidebar.php'; ?>

        <div class="flex-grow-1">
            <?php include 'includes/navbar.php'; ?>

            <div class="container-fluid p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1>Notifications</h1>
                        <p class="text-muted mb-0">
                            <?php echo $unread_count; ?> notification(s) non lue(s)
                        </p>
                    </div>
                    <div class="d-flex gap-2">
                        <?php if ($unread_count > 0): ?>
                        <a href="?mark_all_read=1" class="btn btn-outline-success">
                            <i class="fas fa-check-double me-2"></i>Tout marquer comme lu
                        </a>
                        <?php endif; ?>
                        <a href="?clear_read=1" class="btn btn-outline-danger" 
                           onclick="return confirm('Supprimer toutes les notifications lues ?')">
                            <i class="fas fa-trash me-2"></i>Nettoyer
                        </a>
                    </div>
                </div>

                <!-- Filters -->
                <div class="btn-group mb-4" role="group">
                    <a href="?filter=all" class="btn btn-outline-primary <?php echo $filter === 'all' ? 'active' : ''; ?>">
                        <i class="fas fa-list me-1"></i>Toutes
                    </a>
                    <a href="?filter=unread" class="btn btn-outline-warning <?php echo $filter === 'unread' ? 'active' : ''; ?>">
                        <i class="fas fa-envelope me-1"></i>Non lues (<?php echo $unread_count; ?>)
                    </a>
                    <a href="?filter=info" class="btn btn-outline-info <?php echo $filter === 'info' ? 'active' : ''; ?>">
                        <i class="fas fa-info-circle me-1"></i>Info
                    </a>
                    <a href="?filter=success" class="btn btn-outline-success <?php echo $filter === 'success' ? 'active' : ''; ?>">
                        <i class="fas fa-check-circle me-1"></i>Succès
                    </a>
                    <a href="?filter=warning" class="btn btn-outline-warning <?php echo $filter === 'warning' ? 'active' : ''; ?>">
                        <i class="fas fa-exclamation-triangle me-1"></i>Avertissement
                    </a>
                    <a href="?filter=danger" class="btn btn-outline-danger <?php echo $filter === 'danger' ? 'active' : ''; ?>">
                        <i class="fas fa-exclamation-circle me-1"></i>Urgent
                    </a>
                </div>

                <!-- Notifications List -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <?php if (!empty($notifications)): ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($notifications as $notif): ?>
                                <div class="list-group-item <?php echo !$notif['is_read'] ? 'bg-light border-start border-primary border-3' : ''; ?>">
                                    <div class="d-flex">
                                        <div class="flex-shrink-0 me-3">
                                            <?php
                                            $type_icons = [
                                                'info' => 'info-circle text-info',
                                                'success' => 'check-circle text-success',
                                                'warning' => 'exclamation-triangle text-warning',
                                                'danger' => 'exclamation-circle text-danger'
                                            ];
                                            $icon = $type_icons[$notif['type']] ?? 'bell text-primary';
                                            ?>
                                            <i class="fas fa-<?php echo $icon; ?> fa-2x"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-1">
                                                        <?php echo $notif['title']; ?>
                                                        <?php if (!$notif['is_read']): ?>
                                                            <span class="badge bg-primary ms-2">Nouveau</span>
                                                        <?php endif; ?>
                                                    </h6>
                                                    <p class="mb-2"><?php echo $notif['message']; ?></p>
                                                    <small class="text-muted">
                                                        <i class="fas fa-clock me-1"></i>
                                                        <?php echo timeAgo($notif['created_at']); ?>
                                                    </small>
                                                </div>
                                                <div class="dropdown ms-3">
                                                    <button class="btn btn-sm btn-link text-muted" type="button" 
                                                            data-bs-toggle="dropdown">
                                                        <i class="fas fa-ellipsis-v"></i>
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        <?php if (!$notif['is_read']): ?>
                                                        <li>
                                                            <a class="dropdown-item" href="?read=<?php echo $notif['id']; ?>">
                                                                <i class="fas fa-check me-2"></i>Marquer comme lu
                                                            </a>
                                                        </li>
                                                        <?php endif; ?>
                                                        <li>
                                                            <a class="dropdown-item text-danger" 
                                                               href="?delete=<?php echo $notif['id']; ?>"
                                                               onclick="return confirm('Supprimer cette notification ?')">
                                                                <i class="fas fa-trash me-2"></i>Supprimer
                                                            </a>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Pagination (simulation) -->
                            <?php if (count($notifications) >= 20): ?>
                            <div class="p-3 text-center border-top">
                                <button class="btn btn-outline-primary">
                                    <i class="fas fa-sync me-2"></i>Charger plus
                                </button>
                            </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-bell-slash fa-4x text-muted mb-3"></i>
                                <h5>Aucune notification</h5>
                                <p class="text-muted">Vous êtes à jour ! Aucune notification pour le moment.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>