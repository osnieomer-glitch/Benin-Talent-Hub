<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isClient()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$client_id = $_SESSION['user_id'];

// Récupérer l'historique des paiements
$stmt = $conn->prepare("
    SELECT p.*, u.full_name as freelancer_name, pr.title as project_title
    FROM payments p
    JOIN users u ON p.freelancer_id = u.id
    LEFT JOIN projects pr ON p.project_id = pr.id
    WHERE p.client_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$client_id]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stmt = $conn->prepare("SELECT SUM(amount) as total FROM payments WHERE client_id = ? AND status = 'completed'");
$stmt->execute([$client_id]);
$total_paid = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM payments WHERE client_id = ?");
$stmt->execute([$client_id]);
$total_transactions = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Paiements - Bénin Talent Hub</title>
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
                <h1 class="mb-4">Historique des Paiements</h1>

                <!-- Statistics -->
                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="text-success"><?php echo formatPrice($total_paid); ?></h3>
                                <p class="text-muted mb-0">Total payé</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="text-primary"><?php echo $total_transactions; ?></h3>
                                <p class="text-muted mb-0">Total transactions</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payments Table -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID Transaction</th>
                                        <th>Projet</th>
                                        <th>Freelancer</th>
                                        <th>Montant</th>
                                        <th>Méthode</th>
                                        <th>Date</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($payments)): ?>
                                        <?php foreach ($payments as $payment): ?>
                                        <tr>
                                            <td>
                                                <code><?php echo $payment['transaction_id']; ?></code>
                                            </td>
                                            <td><?php echo $payment['project_title'] ?? 'N/A'; ?></td>
                                            <td><?php echo $payment['freelancer_name']; ?></td>
                                            <td class="fw-bold text-success">
                                                <?php echo formatPrice($payment['amount']); ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?php echo strtoupper($payment['payment_method']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($payment['created_at'])); ?></td>
                                            <td>
                                                <?php
                                                $status_config = [
                                                    'pending' => ['class' => 'warning', 'icon' => 'clock', 'label' => 'En attente'],
                                                    'completed' => ['class' => 'success', 'icon' => 'check-circle', 'label' => 'Complété'],
                                                    'failed' => ['class' => 'danger', 'icon' => 'times-circle', 'label' => 'Échoué']
                                                ];
                                                $status = $status_config[$payment['status']];
                                                ?>
                                                <span class="badge bg-<?php echo $status['class']; ?>">
                                                    <i class="fas fa-<?php echo $status['icon']; ?> me-1"></i>
                                                    <?php echo $status['label']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" 
                                                        onclick="viewPaymentDetails(<?php echo $payment['id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if ($payment['status'] === 'completed'): ?>
                                                <button class="btn btn-sm btn-outline-secondary" 
                                                        onclick="downloadReceipt(<?php echo $payment['id']; ?>)">
                                                    <i class="fas fa-download"></i>
                                                </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center py-5">
                                                <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                                                <p class="text-muted">Aucun paiement effectué</p>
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
        function viewPaymentDetails(id) {
            window.location.href = 'payment-details.php?id=' + id;
        }

        function downloadReceipt(id) {
            window.location.href = 'download-receipt.php?id=' + id;
        }
    </script>
</body>
</html>