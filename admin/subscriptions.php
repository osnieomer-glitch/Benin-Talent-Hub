<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_POST['user_id'] ?? 0;
    $action = $_POST['action'] ?? '';
    
    if ($action === 'activate') {
        $subscription_type = $_POST['subscription_type'];
        $duration = ($subscription_type === 'monthly') ? '+1 month' : '+1 year';
        
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d', strtotime($duration));
        
        $stmt = $conn->prepare("
            UPDATE users 
            SET subscription_type = ?, 
                subscription_start = ?, 
                subscription_end = ?,
                is_active = 1
            WHERE id = ?
        ");
        
        if ($stmt->execute([$subscription_type, $start_date, $end_date, $user_id])) {
            sendNotification($conn, $user_id, "Abonnement activé", "Votre abonnement " . $subscription_type . " a été activé avec succès", "success");
            $success = "Abonnement activé avec succès";
        }
    } elseif ($action === 'deactivate') {
        $stmt = $conn->prepare("
            UPDATE users 
            SET subscription_type = 'free', 
                subscription_end = NULL,
                is_active = 0
            WHERE id = ?
        ");
        
        if ($stmt->execute([$user_id])) {
            sendNotification($conn, $user_id, "Abonnement désactivé", "Votre abonnement a été désactivé", "warning");
            $success = "Abonnement désactivé avec succès";
        }
    }
}

// Récupérer les abonnements
$filter = $_GET['filter'] ?? 'all';

$sql = "SELECT * FROM users WHERE user_type != 'admin'";

if ($filter === 'premium') {
    $sql .= " AND subscription_type != 'free'";
} elseif ($filter === 'expired') {
    $sql .= " AND subscription_end < CURDATE()";
} elseif ($filter === 'expiring') {
    $sql .= " AND subscription_end BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
}

$sql .= " ORDER BY subscription_end DESC";

$stmt = $conn->query($sql);
$subscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE subscription_type = 'monthly' AND subscription_end > CURDATE()");
$stats['monthly'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE subscription_type = 'yearly' AND subscription_end > CURDATE()");
$stats['yearly'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE subscription_type = 'free'");
$stats['free'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE subscription_end < CURDATE() AND subscription_type != 'free'");
$stats['expired'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Revenus mensuels
$stmt = $conn->query("
    SELECT SUM(CASE WHEN subscription_type = 'monthly' THEN 5000 ELSE 0 END) as monthly_revenue,
           SUM(CASE WHEN subscription_type = 'yearly' THEN 50000 ELSE 0 END) as yearly_revenue
    FROM users 
    WHERE subscription_end > CURDATE()
");
$revenue = $stmt->fetch(PDO::FETCH_ASSOC);
$total_revenue = ($revenue['monthly_revenue'] ?? 0) + ($revenue['yearly_revenue'] ?? 0);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Abonnements - Admin</title>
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
                <h1 class="mb-4">Gestion des Abonnements</h1>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistics -->
                <div class="row g-4 mb-4">
                    <div class="col-xl-3 col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Abonnement Mensuel</p>
                                        <h3 class="mb-0"><?php echo $stats['monthly']; ?></h3>
                                    </div>
                                    <div class="stat-icon bg-primary bg-opacity-10 text-primary rounded-circle p-3">
                                        <i class="fas fa-calendar-alt fa-2x"></i>
                                    </div>
                                </div>
                                <small class="text-muted">5,000 FCFA/mois</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Abonnement Annuel</p>
                                        <h3 class="mb-0"><?php echo $stats['yearly']; ?></h3>
                                    </div>
                                    <div class="stat-icon bg-warning bg-opacity-10 text-warning rounded-circle p-3">
                                        <i class="fas fa-crown fa-2x"></i>
                                    </div>
                                </div>
                                <small class="text-muted">50,000 FCFA/an</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Comptes Gratuits</p>
                                        <h3 class="mb-0"><?php echo $stats['free']; ?></h3>
                                    </div>
                                    <div class="stat-icon bg-secondary bg-opacity-10 text-secondary rounded-circle p-3">
                                        <i class="fas fa-user fa-2x"></i>
                                    </div>
                                </div>
                                <small class="text-muted">Plan Free</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Revenus Totaux</p>
                                        <h3 class="mb-0"><?php echo formatPrice($total_revenue); ?></h3>
                                    </div>
                                    <div class="stat-icon bg-success bg-opacity-10 text-success rounded-circle p-3">
                                        <i class="fas fa-money-bill-wave fa-2x"></i>
                                    </div>
                                </div>
                                <small class="text-muted">Abonnements actifs</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="btn-group mb-4" role="group">
                    <a href="?filter=all" class="btn btn-outline-primary <?php echo $filter === 'all' ? 'active' : ''; ?>">
                        Tous
                    </a>
                    <a href="?filter=premium" class="btn btn-outline-success <?php echo $filter === 'premium' ? 'active' : ''; ?>">
                        Premium
                    </a>
                    <a href="?filter=expiring" class="btn btn-outline-warning <?php echo $filter === 'expiring' ? 'active' : ''; ?>">
                        Expire bientôt
                    </a>
                    <a href="?filter=expired" class="btn btn-outline-danger <?php echo $filter === 'expired' ? 'active' : ''; ?>">
                        Expirés (<?php echo $stats['expired']; ?>)
                    </a>
                </div>

                <!-- Subscriptions Table -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Utilisateur</th>
                                        <th>Type</th>
                                        <th>Plan</th>
                                        <th>Date début</th>
                                        <th>Date fin</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($subscriptions as $sub): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?php echo $sub['profile_photo'] ? '../uploads/profiles/'.$sub['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                                     class="rounded-circle me-2" width="40" height="40" alt="">
                                                <div>
                                                    <div class="fw-bold"><?php echo $sub['full_name']; ?></div>
                                                    <small class="text-muted"><?php echo $sub['email']; ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $sub['user_type'] === 'client' ? 'info' : 'success'; ?>">
                                                <?php echo ucfirst($sub['user_type']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php
                                            $plan_badges = [
                                                'free' => ['class' => 'secondary', 'label' => 'Gratuit'],
                                                'monthly' => ['class' => 'primary', 'label' => 'Mensuel'],
                                                'yearly' => ['class' => 'warning', 'label' => 'Annuel']
                                            ];
                                            $plan = $plan_badges[$sub['subscription_type']];
                                            ?>
                                            <span class="badge bg-<?php echo $plan['class']; ?>">
                                                <?php echo $plan['label']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo $sub['subscription_start'] ? date('d/m/Y', strtotime($sub['subscription_start'])) : 'N/A'; ?>
                                        </td>
                                        <td>
                                            <?php if ($sub['subscription_end']): ?>
                                                <?php echo date('d/m/Y', strtotime($sub['subscription_end'])); ?>
                                                <?php
                                                $days_left = floor((strtotime($sub['subscription_end']) - time()) / (60 * 60 * 24));
                                                if ($days_left > 0 && $days_left <= 7): ?>
                                                    <br><small class="text-warning">Dans <?php echo $days_left; ?> jours</small>
                                                <?php elseif ($days_left < 0): ?>
                                                    <br><small class="text-danger">Expiré</small>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                N/A
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($sub['subscription_type'] === 'free'): ?>
                                                <span class="badge bg-secondary">Gratuit</span>
                                            <?php elseif ($sub['subscription_end'] && strtotime($sub['subscription_end']) < time()): ?>
                                                <span class="badge bg-danger">Expiré</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">Actif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group table-actions">
                                                <?php if ($sub['subscription_type'] === 'free'): ?>
                                                    <button class="btn btn-sm btn-outline-primary" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#activateModal<?php echo $sub['id']; ?>">
                                                        <i class="fas fa-crown"></i> Activer
                                                    </button>
                                                <?php else: ?>
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Désactiver cet abonnement ?')">
                                                        <input type="hidden" name="user_id" value="<?php echo $sub['id']; ?>">
                                                        <input type="hidden" name="action" value="deactivate">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                                            <i class="fas fa-times"></i> Désactiver
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- Activate Modal -->
                                    <div class="modal fade" id="activateModal<?php echo $sub['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Activer un abonnement</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="user_id" value="<?php echo $sub['id']; ?>">
                                                        <input type="hidden" name="action" value="activate">
                                                        
                                                        <p>Activer un abonnement pour <strong><?php echo $sub['full_name']; ?></strong></p>
                                                        
                                                        <div class="mb-3">
                                                            <label class="form-label">Type d'abonnement</label>
                                                            <select name="subscription_type" class="form-select" required>
                                                                <option value="monthly">Mensuel - 5,000 FCFA</option>
                                                                <option value="yearly">Annuel - 50,000 FCFA</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                                        <button type="submit" class="btn btn-primary">Activer</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>