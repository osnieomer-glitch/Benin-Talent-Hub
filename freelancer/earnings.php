<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isFreelancer()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$freelancer_id = $_SESSION['user_id'];

// Statistiques revenus
$stmt = $conn->prepare("
    SELECT 
        SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_earned,
        SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as pending_amount,
        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_payments,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_payments
    FROM payments 
    WHERE freelancer_id = ?
");
$stmt->execute([$freelancer_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Revenus par mois (6 derniers mois)
$stmt = $conn->prepare("
    SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(amount) as total
    FROM payments
    WHERE freelancer_id = ? AND status = 'completed'
    GROUP BY month
    ORDER BY month DESC
    LIMIT 6
");
$stmt->execute([$freelancer_id]);
$monthly_earnings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Historique des paiements
$stmt = $conn->prepare("
    SELECT p.*, u.full_name as client_name, pr.title as project_title
    FROM payments p
    JOIN users u ON p.client_id = u.id
    LEFT JOIN projects pr ON p.project_id = pr.id
    WHERE p.freelancer_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$freelancer_id]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Revenus - Bénin Talent Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="d-flex">
        <?php include 'includes/sidebar.php'; ?>

        <div class="flex-grow-1">
            <?php include 'includes/navbar.php'; ?>

            <div class="container-fluid p-4">
                <h1 class="mb-4">Mes Revenus</h1>

                <!-- Statistics -->
                <div class="row g-4 mb-4">
                    <div class="col-xl-3 col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Revenus Totaux</p>
                                        <h3 class="mb-0 text-success"><?php echo formatPrice($stats['total_earned'] ?? 0); ?></h3>
                                    </div>
                                    <div class="stat-icon bg-success bg-opacity-10 text-success rounded-circle p-3">
                                        <i class="fas fa-money-bill-wave fa-2x"></i>
                                    </div>
                                </div>
                                <small class="text-muted"><?php echo $stats['completed_payments']; ?> paiements reçus</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">En Attente</p>
                                        <h3 class="mb-0 text-warning"><?php echo formatPrice($stats['pending_amount'] ?? 0); ?></h3>
                                    </div>
                                    <div class="stat-icon bg-warning bg-opacity-10 text-warning rounded-circle p-3">
                                        <i class="fas fa-clock fa-2x"></i>
                                    </div>
                                </div>
                                <small class="text-muted"><?php echo $stats['pending_payments']; ?> paiements en attente</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Moyenne par Projet</p>
                                        <h3 class="mb-0">
                                            <?php 
                                            $avg = $stats['completed_payments'] > 0 ? $stats['total_earned'] / $stats['completed_payments'] : 0;
                                            echo formatPrice($avg); 
                                            ?>
                                        </h3>
                                    </div>
                                    <div class="stat-icon bg-info bg-opacity-10 text-info rounded-circle p-3">
                                        <i class="fas fa-chart-line fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Ce Mois-ci</p>
                                        <h3 class="mb-0 text-primary">
                                            <?php 
                                            $current_month = !empty($monthly_earnings) ? $monthly_earnings[0]['total'] : 0;
                                            echo formatPrice($current_month); 
                                            ?>
                                        </h3>
                                    </div>
                                    <div class="stat-icon bg-primary bg-opacity-10 text-primary rounded-circle p-3">
                                        <i class="fas fa-calendar fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Chart -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Évolution des revenus (6 derniers mois)</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="earningsChart" height="80"></canvas>
                    </div>
                </div>

                <!-- Payments History -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Historique des paiements</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>Client</th>
                                        <th>Projet</th>
                                        <th>Montant</th>
                                        <th>Méthode</th>
                                        <th>Statut</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($payments)): ?>
                                        <?php foreach ($payments as $payment): ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y H:i', strtotime($payment['created_at'])); ?></td>
                                            <td><?php echo $payment['client_name']; ?></td>
                                            <td><?php echo $payment['project_title'] ?? 'N/A'; ?></td>
                                            <td class="fw-bold text-success"><?php echo formatPrice($payment['amount']); ?></td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?php echo strtoupper($payment['payment_method']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php
                                                $status_config = [
                                                    'pending' => ['class' => 'warning', 'label' => 'En attente'],
                                                    'completed' => ['class' => 'success', 'label' => 'Reçu'],
                                                    'failed' => ['class' => 'danger', 'label' => 'Échoué']
                                                ];
                                                $status = $status_config[$payment['status']];
                                                ?>
                                                <span class="badge bg-<?php echo $status['class']; ?>">
                                                    <?php echo $status['label']; ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4">
                                                <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                                                <p class="text-muted">Aucun paiement reçu</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Earnings Chart
        const ctx = document.getElementById('earningsChart').getContext('2d');
        const chart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_reverse(array_column($monthly_earnings, 'month'))); ?>,
                datasets: [{
                    label: 'Revenus (FCFA)',
                    data: <?php echo json_encode(array_reverse(array_column($monthly_earnings, 'total'))); ?>,
                    borderColor: 'rgb(40, 167, 69)',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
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
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString() + ' FCFA';
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>