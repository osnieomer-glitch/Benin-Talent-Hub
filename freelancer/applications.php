<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isFreelancer()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$freelancer_id = $_SESSION['user_id'];

// Filtres
$filter = $_GET['filter'] ?? 'all';

// Récupérer les candidatures
$sql = "SELECT a.*, p.title as project_title, p.budget, p.status as project_status, p.client_id as client_id,
        u.full_name as client_name, u.profile_photo as client_photo
        FROM applications a
        JOIN projects p ON a.project_id = p.id
        JOIN users u ON p.client_id = u.id
        WHERE a.freelancer_id = ?";

$params = [$freelancer_id];

if ($filter !== 'all') {
    $sql .= " AND a.status = ?";
    $params[] = $filter;
}

$sql .= " ORDER BY a.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stats = [];
$stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM applications WHERE freelancer_id = ? GROUP BY status");
$stmt->execute([$freelancer_id]);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $stats[$row['status']] = $row['count'];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Candidatures - Bénin Talent Hub</title>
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
                <h1 class="mb-4">Mes Candidatures</h1>

                <!-- Stats Cards -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="text-warning"><?php echo $stats['pending'] ?? 0; ?></h3>
                                <p class="text-muted mb-0">En attente</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="text-success"><?php echo $stats['accepted'] ?? 0; ?></h3>
                                <p class="text-muted mb-0">Acceptées</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="text-danger"><?php echo $stats['rejected'] ?? 0; ?></h3>
                                <p class="text-muted mb-0">Rejetées</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="text-primary"><?php echo count($applications); ?></h3>
                                <p class="text-muted mb-0">Total</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="btn-group mb-4" role="group">
                    <a href="?filter=all" class="btn btn-outline-primary <?php echo $filter === 'all' ? 'active' : ''; ?>">
                        Toutes
                    </a>
                    <a href="?filter=pending" class="btn btn-outline-warning <?php echo $filter === 'pending' ? 'active' : ''; ?>">
                        En attente
                    </a>
                    <a href="?filter=accepted" class="btn btn-outline-success <?php echo $filter === 'accepted' ? 'active' : ''; ?>">
                        Acceptées
                    </a>
                    <a href="?filter=rejected" class="btn btn-outline-danger <?php echo $filter === 'rejected' ? 'active' : ''; ?>">
                        Rejetées
                    </a>
                </div>

                <!-- Applications List -->
                <?php if (!empty($applications)): ?>
                    <div class="row g-4">
                        <?php foreach ($applications as $app): ?>
                        <div class="col-lg-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body p-4">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div class="flex-grow-1">
                                            <h5 class="mb-2">
                                                <a href="project-details.php?id=<?php echo $app['project_id']; ?>" 
                                                   class="text-decoration-none">
                                                    <?php echo $app['project_title']; ?>
                                                </a>
                                            </h5>
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <img src="<?php echo $app['client_photo'] ? '../uploads/profiles/'.$app['client_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                                     class="rounded-circle" width="24" height="24" alt="">
                                                <small class="text-muted"><?php echo $app['client_name']; ?></small>
                                            </div>
                                        </div>
                                        <?php
                                        $status_config = [
                                            'pending' => ['class' => 'warning', 'icon' => 'clock', 'label' => 'En attente'],
                                            'accepted' => ['class' => 'success', 'icon' => 'check-circle', 'label' => 'Acceptée'],
                                            'rejected' => ['class' => 'danger', 'icon' => 'times-circle', 'label' => 'Rejetée']
                                        ];
                                        $app_status = isset($app['status']) ? $app['status'] : '';
                                        $status = isset($status_config[$app_status]) ? $status_config[$app_status] : ['class' => 'secondary', 'icon' => 'question', 'label' => 'Inconnu'];
                                        ?>
                                        <span class="badge bg-<?php echo $status['class']; ?>">
                                            <i class="fas fa-<?php echo $status['icon']; ?> me-1"></i>
                                            <?php echo $status['label']; ?>
                                        </span>
                                    </div>

                                    <p class="text-muted small mb-3">
                                        <?php echo substr($app['cover_letter'], 0, 150); ?>...
                                    </p>

                                    <div class="row g-3 mb-3">
                                        <div class="col-6">
                                            <small class="text-muted d-block">Budget projet</small>
                                            <strong><?php echo formatPrice($app['budget']); ?></strong>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted d-block">Votre proposition</small>
                                            <strong class="text-success"><?php echo formatPrice($app['proposed_price']); ?></strong>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i>
                                            <?php echo timeAgo($app['created_at']); ?>
                                        </small>
                                        <div class="d-flex gap-2">
                                            <a href="project-details.php?id=<?php echo $app['project_id']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if (isset($app['status']) && $app['status'] === 'accepted'): ?>
                                                <a href="messages.php?user=<?php echo $app['client_id']; ?>" 
                                                   class="btn btn-sm btn-success">
                                                    <i class="fas fa-comment"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                            <h5>Aucune candidature</h5>
                            <p class="text-muted">Vous n'avez pas encore postulé à des projets</p>
                            <a href="projects.php" class="btn btn-success">
                                <i class="fas fa-search me-2"></i>Parcourir les projets
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>