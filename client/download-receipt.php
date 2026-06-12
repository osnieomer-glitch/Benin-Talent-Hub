<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isClient()) {
    exit('Non autorisé');
}

$database = new Database();
$conn = $database->getConnection();

$payment_id = $_GET['id'] ?? 0;

// Récupérer le paiement
$stmt = $conn->prepare("
    SELECT p.*, u.full_name as freelancer_name, pr.title as project_title
    FROM payments p
    JOIN users u ON p.freelancer_id = u.id
    LEFT JOIN projects pr ON p.project_id = pr.id
    WHERE p.id = ? AND p.client_id = ?
");
$stmt->execute([$payment_id, $_SESSION['user_id']]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payment) {
    exit('Paiement non trouvé');
}

// Générer le HTML du reçu
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Reçu de paiement #<?php echo $payment['transaction_id']; ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; }
        .header { text-align: center; border-bottom: 2px solid #0d6efd; padding-bottom: 20px; }
        .info { margin: 30px 0; }
        .info-row { display: flex; justify-content: space-between; margin: 10px 0; }
        .total { font-size: 24px; font-weight: bold; color: #198754; }
        .footer { margin-top: 50px; text-align: center; color: #666; }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px;">
        <button onclick="window.print()" class="btn">Imprimer</button>
        <button onclick="window.close()">Fermer</button>
    </div>

    <div class="header">
        <h1>Bénin Talent Hub</h1>
        <p>Reçu de Paiement</p>
    </div>

    <div class="info">
        <div class="info-row">
            <strong>Numéro de transaction:</strong>
            <span><?php echo $payment['transaction_id']; ?></span>
        </div>
        <div class="info-row">
            <strong>Date:</strong>
            <span><?php echo date('d/m/Y H:i', strtotime($payment['created_at'])); ?></span>
        </div>
        <div class="info-row">
            <strong>Projet:</strong>
            <span><?php echo $payment['project_title'] ?? 'N/A'; ?></span>
        </div>
        <div class="info-row">
            <strong>Freelancer:</strong>
            <span><?php echo $payment['freelancer_name']; ?></span>
        </div>
        <div class="info-row">
            <strong>Méthode de paiement:</strong>
            <span><?php echo strtoupper($payment['payment_method']); ?> Mobile Money</span>
        </div>
        <div class="info-row">
            <strong>Téléphone:</strong>
            <span><?php echo $payment['phone_number']; ?></span>
        </div>
        <div class="info-row">
            <strong>Statut:</strong>
            <span style="color: <?php echo $payment['status'] === 'completed' ? 'green' : 'orange'; ?>">
                <?php echo $payment['status'] === 'completed' ? 'Complété' : 'En attente'; ?>
            </span>
        </div>
    </div>

    <div style="border-top: 2px solid #ddd; padding-top: 20px;">
        <div class="info-row total">
            <span>MONTANT TOTAL:</span>
            <span><?php echo formatPrice($payment['amount']); ?></span>
        </div>
    </div>

    <div class="footer">
        <p>Merci d'avoir utilisé Bénin Talent Hub</p>
        <p>Contact: contact@freelancebenin.com | +229 XX XX XX XX</p>
        <p><small>Ce reçu a été généré électroniquement</small></p>
    </div>
</body>
</html>