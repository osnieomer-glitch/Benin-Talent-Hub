<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();

// Statistiques générales
$stats = [];

// Total utilisateurs
$stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE user_type != 'admin'");
$stats['total_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total clients
$stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE user_type = 'client'");
$stats['total_clients'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total freelancers
$stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE user_type = 'freelancer'");
$stats['total_freelancers'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total projets
$stmt = $conn->query("SELECT COUNT(*) as total FROM projects");
$stats['total_projects'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total services
$stmt = $conn->query("SELECT COUNT(*) as total FROM services");
$stats['total_services'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Vérifications en attente
$stmt = $conn->query("SELECT COUNT(*) as total FROM verifications WHERE status = 'pending'");
$stats['pending_verifications'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Revenus totaux
$stmt = $conn->query("SELECT SUM(amount) as total FROM payments WHERE status = 'completed'");
$stats['total_revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Abonnements actifs
$stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE subscription_type != 'free' AND subscription_end > CURDATE()");
$stats['active_subscriptions'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Utilisateurs récents
$stmt = $conn->query("
    SELECT * FROM users 
    WHERE user_type != 'admin' 
    ORDER BY created_at DESC 
    LIMIT 5
");
$recent_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Projets récents
$stmt = $conn->query("
    SELECT p.*, u.full_name, c.name as category_name 
    FROM projects p
    JOIN users u ON p.client_id = u.id
    JOIN categories c ON p.category_id = c.id
    ORDER BY p.created_at DESC
    LIMIT 5
");
$recent_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Graphique - Inscriptions par mois
$stmt = $conn->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count
    FROM users
    WHERE user_type != 'admin'
    GROUP BY month
    ORDER BY month DESC
    LIMIT 6
");
$registrations_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Bénin Talent Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <div class="flex-grow-1">
            <!-- Top Navbar -->
            <?php include 'includes/navbar.php'; ?>

            <!-- Content -->
            <div class="container-fluid p-4">
                <h1 class="mb-4">Tableau de bord administrateur</h1>

                <!-- Statistics Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-xl-3 col-md-6">
                        <div class="card stat-card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Total Utilisateurs</p>
                                        <h3 class="mb-0"><?php echo number_format($stats['total_users']); ?></h3>
                                    </div>
                                    <div class="stat-icon bg-primary bg-opacity-10 text-primary rounded-circle p-3">
                                        <i class="fas fa-users fa-2x"></i>
                                    </div>
                                </div>
                                <small class="text-success">
                                    <i class="fas fa-arrow-up me-1"></i>
                                    Clients: <?php echo $stats['total_clients']; ?> | Freelancers: <?php echo $stats['total_freelancers']; ?>
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <div class="card stat-card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Total Projets</p>
                                        <h3 class="mb-0"><?php echo number_format($stats['total_projects']); ?></h3>
                                    </div>
                                    <div class="stat-icon bg-success bg-opacity-10 text-success rounded-circle p-3">
                                        <i class="fas fa-project-diagram fa-2x"></i>
                                    </div>
                                </div>
                                <small class="text-muted">Services publiés: <?php echo $stats['total_services']; ?></small>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <div class="card stat-card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Revenus Totaux</p>
                                        <h3 class="mb-0"><?php echo formatPrice($stats['total_revenue']); ?></h3>
                                    </div>
                                    <div class="stat-icon bg-warning bg-opacity-10 text-warning rounded-circle p-3">
                                        <i class="fas fa-money-bill-wave fa-2x"></i>
                                    </div>
                                </div>
                                <small class="text-muted">Abonnements actifs: <?php echo $stats['active_subscriptions']; ?></small>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <div class="card stat-card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Vérifications</p>
                                        <h3 class="mb-0"><?php echo number_format($stats['pending_verifications']); ?></h3>
                                    </div>
                                    <div class="stat-icon bg-danger bg-opacity-10 text-danger rounded-circle p-3">
                                        <i class="fas fa-user-check fa-2x"></i>
                                    </div>
                                </div>
                                <small class="text-danger">
                                    <i class="fas fa-exclamation-circle me-1"></i>En attente
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Inscriptions des 6 derniers mois</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="registrationsChart" height="100"></canvas>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Répartition des utilisateurs</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="usersChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Users & Projects -->
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Utilisateurs récents</h5>
                                <a href="users.php" class="btn btn-sm btn-outline-primary">Voir tout</a>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Utilisateur</th>
                                                <th>Type</th>
                                                <th>Date</th>
                                                <th>Statut</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recent_users as $user): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo $user['profile_photo'] ? '../uploads/profiles/'.$user['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                                             class="rounded-circle me-2" width="35" height="35" alt="">
                                                        <div>
                                                            <div class="fw-bold"><?php echo $user['full_name']; ?></div>
                                                            <small class="text-muted"><?php echo $user['email']; ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php echo $user['user_type'] === 'client' ? 'info' : 'success'; ?>">
                                                        <?php echo ucfirst($user['user_type']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                                <td>
                                                    <?php if ($user['is_verified']): ?>
                                                        <span class="badge bg-success"><i class="fas fa-check"></i> Vérifié</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning"><i class="fas fa-clock"></i> En attente</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Projets récents</h5>
                                <a href="projects.php" class="btn btn-sm btn-outline-primary">Voir tout</a>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Projet</th>
                                                <th>Client</th>
                                                <th>Budget</th>
                                                <th>Statut</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recent_projects as $project): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-bold"><?php echo substr($project['title'], 0, 30); ?>...</div>
                                                    <small class="text-muted"><?php echo $project['category_name']; ?></small>
                                                </td>
                                                <td><?php echo $project['full_name']; ?></td>
                                                <td class="fw-bold text-success"><?php echo formatPrice($project['budget']); ?></td>
                                                <td>
                                                    <?php
                                                    $status_colors = [
                                                        'open' => 'primary',
                                                        'in_progress' => 'warning',
                                                        'completed' => 'success',
                                                        'cancelled' => 'danger'
                                                    ];
                                                    $status_labels = [
                                                        'open' => 'Ouvert',
                                                        'in_progress' => 'En cours',
                                                        'completed' => 'Terminé',
                                                        'cancelled' => 'Annulé'
                                                    ];
                                                    ?>
                                                    <span class="badge bg-<?php echo $status_colors[$project['status']]; ?>">
                                                        <?php echo $status_labels[$project['status']]; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Registrations Chart
        const registrationsCtx = document.getElementById('registrationsChart').getContext('2d');
        const registrationsChart = new Chart(registrationsCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_reverse(array_column($registrations_data, 'month'))); ?>,
                datasets: [{
                    label: 'Inscriptions',
                    data: <?php echo json_encode(array_reverse(array_column($registrations_data, 'count'))); ?>,
                    borderColor: 'rgb(13, 110, 253)',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Users Chart
        const usersCtx = document.getElementById('usersChart').getContext('2d');
        const usersChart = new Chart(usersCtx, {
            type: 'doughnut',
            data: {
                labels: ['Clients', 'Freelancers'],
                datasets: [{
                    data: [<?php echo $stats['total_clients']; ?>, <?php echo $stats['total_freelancers']; ?>],
                    backgroundColor: [
                        'rgb(13, 202, 240)',
                        'rgb(25, 135, 84)'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    </script>
</body>
</html>