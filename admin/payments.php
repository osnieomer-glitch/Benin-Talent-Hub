<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();

// Statistiques de base pour le sidebar
$stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE user_type != 'admin'");
$stats['total_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM verifications WHERE status = 'pending'");
$stats['pending_verifications'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Statistiques de paiements
$stmt = $conn->query("SELECT COUNT(*) as total FROM payments");
$paymentStats['total_payments'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $conn->query("SELECT SUM(amount) as total FROM payments WHERE status = 'completed'");
$paymentStats['completed_amount'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

$stmt = $conn->query("SELECT COUNT(*) as total FROM payments WHERE status = 'pending'");
$paymentStats['pending_payments'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM payments WHERE status = 'failed'");
$paymentStats['failed_payments'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Liste des paiements
$stmt = $conn->query(
    "SELECT p.*, c.full_name AS client_name, f.full_name AS freelancer_name, pr.title AS project_title
     FROM payments p
     LEFT JOIN users c ON p.client_id = c.id
     LEFT JOIN users f ON p.freelancer_id = f.id
     LEFT JOIN projects pr ON p.project_id = pr.id
     ORDER BY p.created_at DESC"
);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Paiements - Admin</title>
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
                    <h1>Gestion des Paiements</h1>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-3">
                        <div class="card shadow-sm border-0">
                            <div class="card-body">
                                <p class="text-muted mb-2">Nombre de paiements</p>
                                <h3><?php echo number_format($paymentStats['total_payments']); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card shadow-sm border-0">
                            <div class="card-body">
                                <p class="text-muted mb-2">Total encaissé</p>
                                <h3><?php echo formatPrice($paymentStats['completed_amount']); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card shadow-sm border-0">
                            <div class="card-body">
                                <p class="text-muted mb-2">Paiements en attente</p>
                                <h3><?php echo number_format($paymentStats['pending_payments']); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card shadow-sm border-0">
                            <div class="card-body">
                                <p class="text-muted mb-2">Paiements échoués</p>
                                <h3><?php echo number_format($paymentStats['failed_payments']); ?></h3>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Liste des paiements</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Client</th>
                                        <th>Freelancer</th>
                                        <th>Projet</th>
                                        <th>Montant</th>
                                        <th>Méthode</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payments as $payment): ?>
                                    <tr>
                                        <td>#<?php echo $payment['id']; ?></td>
                                        <td><?php echo htmlspecialchars($payment['client_name'] ?: 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($payment['freelancer_name'] ?: 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($payment['project_title'] ?: 'N/A'); ?></td>
                                        <td><?php echo formatPrice($payment['amount']); ?></td>
                                        <td><?php echo strtoupper($payment['payment_method']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $payment['status'] === 'completed' ? 'success' : ($payment['status'] === 'pending' ? 'warning' : 'danger'); ?>">
                                                <?php echo ucfirst($payment['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($payment['created_at'])); ?></td>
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
