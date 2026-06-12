<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isClient()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$client_id = $_SESSION['user_id'];

// Récupérer les infos utilisateur
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$client_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Traitement de l'upgrade
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upgrade'])) {
    $plan = $_POST['plan'];
    $payment_method = $_POST['payment_method'];
    $phone_number = sanitize($_POST['phone_number']);
    
    $amounts = [
        'monthly' => 5000,
        'yearly' => 50000
    ];
    
    $amount = $amounts[$plan];
    $duration = ($plan === 'monthly') ? '+1 month' : '+1 year';
    
    // Simuler le paiement (dans un cas réel, appeler l'API de paiement)
    $transaction_id = 'SUB' . time() . rand(1000, 9999);
    
    // Mettre à jour l'abonnement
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
    
    if ($stmt->execute([$plan, $start_date, $end_date, $client_id])) {
        // Enregistrer le paiement
        $stmt = $conn->prepare("
            INSERT INTO payments (client_id, freelancer_id, amount, payment_method, phone_number, transaction_id, status)
            VALUES (?, ?, ?, ?, ?, ?, 'completed')
        ");
        $stmt->execute([$client_id, $client_id, $amount, $payment_method, $phone_number, $transaction_id]);
        
        sendNotification($conn, $client_id, "Abonnement activé", "Votre abonnement " . $plan . " a été activé avec succès", "success");
        
        $success = "Abonnement activé avec succès !";
        
        // Recharger les infos utilisateur
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$client_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Abonnement - Bénin Talent Hub</title>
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
                <h1 class="mb-4">Mon Abonnement</h1>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Current Plan -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h4 class="mb-3">
                                    Plan actuel: 
                                    <?php
                                    $plan_labels = [
                                        'free' => 'Gratuit',
                                        'monthly' => 'Mensuel',
                                        'yearly' => 'Annuel'
                                    ];
                                    ?>
                                    <span class="badge bg-primary fs-5"><?php echo $plan_labels[$user['subscription_type']]; ?></span>
                                </h4>
                                
                                <?php if ($user['subscription_type'] !== 'free'): ?>
                                    <p class="mb-2">
                                        <i class="fas fa-calendar me-2"></i>
                                        Débute le: <?php echo date('d/m/Y', strtotime($user['subscription_start'])); ?>
                                    </p>
                                    <p class="mb-2">
                                        <i class="fas fa-calendar-check me-2"></i>
                                        Expire le: <?php echo date('d/m/Y', strtotime($user['subscription_end'])); ?>
                                    </p>
                                    <?php
                                    $days_left = floor((strtotime($user['subscription_end']) - time()) / (60 * 60 * 24));
                                    if ($days_left > 0):
                                    ?>
                                        <p class="mb-0">
                                            <i class="fas fa-clock me-2"></i>
                                            <strong class="text-success"><?php echo $days_left; ?> jours restants</strong>
                                        </p>
                                    <?php elseif ($days_left < 0): ?>
                                        <p class="mb-0 text-danger">
                                            <i class="fas fa-exclamation-triangle me-2"></i>
                                            Abonnement expiré
                                        </p>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-4 text-end">
                                <?php if ($user['subscription_type'] === 'free'): ?>
                                    <button class="btn btn-success btn-lg" data-bs-toggle="modal" data-bs-target="#upgradeModal">
                                        <i class="fas fa-arrow-up me-2"></i>Mettre à niveau
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-primary btn-lg" data-bs-toggle="modal" data-bs-target="#upgradeModal">
                                        <i class="fas fa-sync me-2"></i>Renouveler
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Plans Comparison -->
                <h3 class="mb-4">Comparez nos offres</h3>
                <div class="row g-4">
                    <!-- Free Plan -->
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-4 text-center">
                                <h3 class="mb-3">Gratuit</h3>
                                <h2 class="display-4 mb-4">0 <small class="fs-6">FCFA</small></h2>
                                <ul class="list-unstyled mb-4 text-start">
                                    <li class="mb-3"><i class="fas fa-check text-success me-2"></i>3 projets par mois</li>
                                    <li class="mb-3"><i class="fas fa-check text-success me-2"></i>Support basique</li>
                                    <li class="mb-3"><i class="fas fa-times text-danger me-2"></i>Badge vérifié</li>
                                    <li class="mb-3"><i class="fas fa-times text-danger me-2"></i>Projets illimités</li>
                                    <li class="mb-3"><i class="fas fa-times text-danger me-2"></i>Support prioritaire</li>
                                </ul>
                                <?php if ($user['subscription_type'] === 'free'): ?>
                                    <span class="badge bg-secondary">Plan actuel</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Monthly Plan -->
                    <div class="col-lg-4">
                        <div class="card border-primary border-2 shadow-lg h-100">
                            <div class="card-body p-4 text-center position-relative">
                                <span class="badge bg-primary position-absolute top-0 start-50 translate-middle">Populaire</span>
                                <h3 class="mb-3">Mensuel</h3>
                                <h2 class="display-4 mb-1">5,000 <small class="fs-6">FCFA</small></h2>
                                <p class="text-muted mb-4">par mois</p>
                                <ul class="list-unstyled mb-4 text-start">
                                    <li class="mb-3"><i class="fas fa-check text-success me-2"></i>Projets illimités</li>
                                    <li class="mb-3"><i class="fas fa-check text-success me-2"></i>Support prioritaire</li>
                                    <li class="mb-3"><i class="fas fa-check text-success me-2"></i>Badge vérifié</li>
                                    <li class="mb-3"><i class="fas fa-check text-success me-2"></i>Statistiques avancées</li>
                                    <li class="mb-3"><i class="fas fa-check text-success me-2"></i>Visibilité accrue</li>
                                </ul>
                                <?php if ($user['subscription_type'] === 'monthly'): ?>
                                    <span class="badge bg-success">Plan actuel</span>
                                <?php else: ?>
                                    <button class="btn btn-primary w-100" onclick="selectPlan('monthly')">
                                        Choisir ce plan
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Yearly Plan -->
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-4 text-center">
                                <h3 class="mb-3">Annuel</h3>
                                <h2 class="display-4 mb-1">50,000 <small class="fs-6">FCFA</small></h2>
                                <p class="text-success mb-4">Économisez 10,000 FCFA</p>
                                <ul class="list-unstyled mb-4 text-start">
                                    <li class="mb-3"><i class="fas fa-check text-success me-2"></i>Tous les avantages Mensuel</li>
                                    <li class="mb-3"><i class="fas fa-check text-success me-2"></i>Profil mis en avant</li>
                                    <li class="mb-3"><i class="fas fa-check text-success me-2"></i>Analytics détaillés</li>
                                    <li class="mb-3"><i class="fas fa-check text-success me-2"></i>Formation gratuite</li>
                                    <li class="mb-3"><i class="fas fa-check text-success me-2"></i>Support dédié</li>
                                </ul>
                                <?php if ($user['subscription_type'] === 'yearly'): ?>
                                    <span class="badge bg-success">Plan actuel</span>
                                <?php else: ?>
                                    <button class="btn btn-outline-primary w-100" onclick="selectPlan('yearly')">
                                        Choisir ce plan
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- FAQ -->
                <div class="card border-0 shadow-sm mt-5">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Questions Fréquentes</h5>
                    </div>
                    <div class="card-body">
                        <div class="accordion" id="faqAccordion">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                        Comment changer de plan ?
                                    </button>
                                </h2>
                                <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body">
                                        Cliquez sur "Mettre à niveau" ou "Renouveler" et suivez les instructions de paiement.
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                        Puis-je annuler mon abonnement ?
                                    </button>
                                </h2>
                                <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body">
                                        Oui, vous pouvez annuler à tout moment. Votre plan restera actif jusqu'à la fin de la période payée.
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                        Modes de paiement acceptés ?
                                    </button>
                                </h2>
                                <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body">
                                        Nous acceptons MTN Mobile Money, MOOV Money et Celtiis Mobile Money.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Upgrade Modal -->
    <div class="modal fade" id="upgradeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Mettre à niveau mon abonnement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="upgrade" value="1">
                        <input type="hidden" name="plan" id="selected_plan" value="monthly">
                        
                        <div class="mb-3">
                            <label class="form-label">Plan sélectionné</label>
                            <select class="form-select" name="plan" id="plan_select" onchange="updatePrice()">
                                <option value="monthly">Mensuel - 5,000 FCFA/mois</option>
                                <option value="yearly">Annuel - 50,000 FCFA/an (Économisez 10,000 FCFA)</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Méthode de paiement</label>
                            <select name="payment_method" class="form-select" required>
                                <option value="mtn">MTN Mobile Money</option>
                                <option value="moov">MOOV Money</option>
                                <option value="celtiis">Celtiis Mobile Money</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Numéro de téléphone</label>
                            <div class="input-group">
                                <span class="input-group-text">+229</span>
                                <input type="tel" name="phone_number" class="form-control" 
                                       pattern="[0-9]{8}" required>
                            </div>
                        </div>

                        <div class="alert alert-info">
                            <strong>Total à payer: <span id="total_amount">5,000 FCFA</span></strong>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-lock me-2"></i>Payer maintenant
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectPlan(plan) {
            document.getElementById('selected_plan').value = plan;
            document.getElementById('plan_select').value = plan;
            updatePrice();
            
            const modal = new bootstrap.Modal(document.getElementById('upgradeModal'));
            modal.show();
        }

        function updatePrice() {
            const plan = document.getElementById('plan_select').value;
            const amount = plan === 'monthly' ? '5,000 FCFA' : '50,000 FCFA';
            document.getElementById('total_amount').textContent = amount;
        }
    </script>
</body>
</html>