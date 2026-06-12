<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isClient()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$client_id = $_SESSION['user_id'];

$project_id = $_GET['project'] ?? 0;
$freelancer_id = $_GET['freelancer'] ?? 0;

// Récupérer les infos du projet
$stmt = $conn->prepare("
    SELECT p.*, u.full_name as freelancer_name
    FROM projects p
    JOIN applications a ON p.id = a.project_id
    JOIN users u ON a.freelancer_id = u.id
    WHERE p.id = ? AND p.client_id = ? AND a.freelancer_id = ? AND a.status = 'accepted'
");
$stmt->execute([$project_id, $client_id, $freelancer_id]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    redirect('my-projects.php');
}

// Traitement du paiement
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = $_POST['payment_method'];
    $phone_number = sanitize($_POST['phone_number']);
    $amount = $_POST['amount'];
    
    // Générer un ID de transaction
    $transaction_id = 'TXN' . time() . rand(1000, 9999);
    
    // Enregistrer le paiement
    $stmt = $conn->prepare("
        INSERT INTO payments (client_id, freelancer_id, project_id, amount, payment_method, phone_number, transaction_id, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    
    if ($stmt->execute([$client_id, $freelancer_id, $project_id, $amount, $payment_method, $phone_number, $transaction_id])) {
        $payment_id = $conn->lastInsertId();
        
        // Dans un cas réel, ici on appellerait l'API du service de paiement
        // Pour cette démo, on simule un paiement réussi
        
        // Notifier le freelancer
        sendNotification($conn, $freelancer_id, "Nouveau paiement", "Un paiement de " . formatPrice($amount) . " a été initié", "success");
        
        $success = "Paiement initié avec succès ! Transaction ID: " . $transaction_id;
        $show_success = true;
    } else {
        $error = "Erreur lors du traitement du paiement";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiement - Bénin Talent Hub</title>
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
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <?php if (isset($show_success)): ?>
                            <!-- Success Message -->
                            <div class="card border-0 shadow-sm mb-4 border-success">
                                <div class="card-body text-center py-5">
                                    <i class="fas fa-check-circle fa-5x text-success mb-4"></i>
                                    <h3 class="text-success mb-3">Paiement initié avec succès !</h3>
                                    <p class="text-muted mb-4"><?php echo $success; ?></p>
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle me-2"></i>
                                        Vous allez recevoir un message de confirmation sur votre numéro. 
                                        Veuillez valider la transaction.
                                    </div>
                                    <div class="d-flex gap-2 justify-content-center">
                                        <a href="my-projects.php" class="btn btn-primary">
                                            <i class="fas fa-arrow-left me-2"></i>Retour aux projets
                                        </a>
                                        <a href="payments.php" class="btn btn-outline-primary">
                                            Voir mes paiements
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <h2 class="mb-4">Effectuer un paiement</h2>

                            <?php if (isset($error)): ?>
                                <div class="alert alert-danger alert-dismissible fade show">
                                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <!-- Project Info -->
                            <div class="card border-0 shadow-sm mb-4">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0">Détails du projet</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p><strong>Projet:</strong> <?php echo $project['title']; ?></p>
                                            <p><strong>Freelancer:</strong> <?php echo $project['freelancer_name']; ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <p><strong>Budget:</strong> <span class="text-success fs-5"><?php echo formatPrice($project['budget']); ?></span></p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Payment Form -->
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0">Informations de paiement</h5>
                                </div>
                                <div class="card-body p-4">
                                    <form method="POST" id="paymentForm">
                                        <!-- Payment Method Selection -->
                                        <div class="mb-4">
                                            <label class="form-label">Choisissez votre méthode de paiement *</label>
                                            <div class="row g-3">
                                                <div class="col-md-4">
                                                    <div class="payment-method-card border rounded p-3 text-center cursor-pointer" 
                                                         onclick="selectPaymentMethod('mtn')">
                                                        <input type="radio" name="payment_method" value="mtn" id="mtn" class="d-none" required>
                                                        <i class="fas fa-mobile-alt fa-3x text-warning mb-2"></i>
                                                        <h6>MTN Mobile Money</h6>
                                                        <small class="text-muted">Paiement sécurisé</small>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="payment-method-card border rounded p-3 text-center cursor-pointer" 
                                                         onclick="selectPaymentMethod('moov')">
                                                        <input type="radio" name="payment_method" value="moov" id="moov" class="d-none" required>
                                                        <i class="fas fa-mobile-alt fa-3x text-info mb-2"></i>
                                                        <h6>MOOV Money</h6>
                                                        <small class="text-muted">Paiement sécurisé</small>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="payment-method-card border rounded p-3 text-center cursor-pointer" 
                                                         onclick="selectPaymentMethod('celtiis')">
                                                        <input type="radio" name="payment_method" value="celtiis" id="celtiis" class="d-none" required>
                                                        <i class="fas fa-mobile-alt fa-3x text-success mb-2"></i>
                                                        <h6>Celtiis Mobile Money</h6>
                                                        <small class="text-muted">Paiement sécurisé</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Payment Details -->
                                        <div class="row g-3 mb-4">
                                            <div class="col-md-6">
                                                <label class="form-label">Numéro de téléphone *</label>
                                                <div class="input-group">
                                                    <span class="input-group-text">+229</span>
                                                    <input type="tel" name="phone_number" class="form-control" 
                                                           placeholder="XX XX XX XX" 
                                                           pattern="[0-9]{8}" 
                                                           required>
                                                </div>
                                                <div class="form-text">Format: 8 chiffres (ex: 97123456)</div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Montant à payer *</label>
                                                <div class="input-group">
                                                    <input type="number" name="amount" class="form-control" 
                                                           value="<?php echo $project['budget']; ?>" 
                                                           min="100" 
                                                           max="<?php echo $project['budget']; ?>"
                                                           required>
                                                    <span class="input-group-text">FCFA</span>
                                                </div>
                                                <div class="form-text">Montant maximum: <?php echo formatPrice($project['budget']); ?></div>
                                            </div>
                                        </div>

                                        <!-- Security Notice -->
                                        <div class="alert alert-info mb-4">
                                            <i class="fas fa-shield-alt me-2"></i>
                                            <strong>Paiement sécurisé</strong><br>
                                            Vos informations de paiement sont protégées et cryptées. 
                                            Vous recevrez un code de confirmation par SMS pour valider la transaction.
                                        </div>

                                        <!-- Payment Summary -->
                                        <div class="card bg-light mb-4">
                                            <div class="card-body">
                                                <h6 class="mb-3">Récapitulatif</h6>
                                                <div class="d-flex justify-content-between mb-2">
                                                    <span>Montant du projet:</span>
                                                    <strong><?php echo formatPrice($project['budget']); ?></strong>
                                                </div>
                                                <div class="d-flex justify-content-between mb-2">
                                                    <span>Frais de service (0%):</span>
                                                    <strong>0 FCFA</strong>
                                                </div>
                                                <hr>
                                                <div class="d-flex justify-content-between">
                                                    <strong>Total à payer:</strong>
                                                    <strong class="text-success fs-5"><?php echo formatPrice($project['budget']); ?></strong>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Terms -->
                                        <div class="form-check mb-4">
                                            <input class="form-check-input" type="checkbox" id="terms" required>
                                            <label class="form-check-label" for="terms">
                                                J'accepte les <a href="#" target="_blank">conditions de paiement</a> et 
                                                confirme que ce paiement est destiné au projet "<?php echo $project['title']; ?>"
                                            </label>
                                        </div>

                                        <!-- Submit -->
                                        <div class="d-flex gap-2">
                                            <a href="project-details.php?id=<?php echo $project_id; ?>" class="btn btn-outline-secondary">
                                                <i class="fas fa-arrow-left me-2"></i>Retour
                                            </a>
                                            <button type="submit" class="btn btn-success btn-lg flex-grow-1">
                                                <i class="fas fa-lock me-2"></i>Payer <?php echo formatPrice($project['budget']); ?>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <!-- How it works -->
                            <div class="card border-0 shadow-sm mt-4">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0">
                                        <i class="fas fa-question-circle me-2"></i>Comment ça marche ?
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <ol class="mb-0">
                                        <li class="mb-2">Sélectionnez votre méthode de paiement (MTN, MOOV ou Celtiis)</li>
                                        <li class="mb-2">Entrez votre numéro de téléphone mobile money</li>
                                        <li class="mb-2">Confirmez le montant à payer</li>
                                        <li class="mb-2">Vous recevrez un SMS avec un code de confirmation</li>
                                        <li class="mb-2">Entrez le code pour valider le paiement</li>
                                        <li class="mb-0">Le freelancer sera notifié et recevra le paiement</li>
                                    </ol>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectPaymentMethod(method) {
            // Désélectionner tous
            document.querySelectorAll('.payment-method-card').forEach(card => {
                card.classList.remove('border-primary', 'border-2');
            });
            
            // Sélectionner celui cliqué
            event.currentTarget.classList.add('border-primary', 'border-2');
            document.getElementById(method).checked = true;
        }

        // Validation du formulaire
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            const terms = document.getElementById('terms');
            if (!terms.checked) {
                e.preventDefault();
                alert('Vous devez accepter les conditions de paiement');
                return false;
            }

            const method = document.querySelector('input[name="payment_method"]:checked');
            if (!method) {
                e.preventDefault();
                alert('Veuillez sélectionner une méthode de paiement');
                return false;
            }

            // Confirmation
            if (!confirm('Confirmer le paiement de ' + document.querySelector('input[name="amount"]').value + ' FCFA ?')) {
                e.preventDefault();
                return false;
            }
        });

        // Style cursor
        document.querySelectorAll('.cursor-pointer').forEach(el => {
            el.style.cursor = 'pointer';
        });
    </script>
</body>
</html>