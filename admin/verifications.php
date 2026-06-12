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
    $verification_id = $_POST['verification_id'] ?? 0;
    $action = $_POST['action'] ?? '';
    
    if ($action === 'approve') {
        $stmt = $conn->prepare("SELECT user_id FROM verifications WHERE id = ?");
        $stmt->execute([$verification_id]);
        $verification = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($verification) {
            // Approuver la vérification
            $stmt = $conn->prepare("UPDATE verifications SET status = 'approved', reviewed_at = NOW() WHERE id = ?");
            $stmt->execute([$verification_id]);
            
            // Vérifier l'utilisateur
            $stmt = $conn->prepare("UPDATE users SET is_verified = 1 WHERE id = ?");
            $stmt->execute([$verification['user_id']]);
            
            // Envoyer notification
            sendNotification($conn, $verification['user_id'], "Vérification approuvée", "Votre compte a été vérifié avec succès !", "success");
            
            $success = "Vérification approuvée avec succès";
        }
    } elseif ($action === 'reject') {
        $reason = $_POST['reason'] ?? 'Non spécifiée';
        
        $stmt = $conn->prepare("SELECT user_id FROM verifications WHERE id = ?");
        $stmt->execute([$verification_id]);
        $verification = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($verification) {
            // Rejeter la vérification
            $stmt = $conn->prepare("UPDATE verifications SET status = 'rejected', rejection_reason = ?, reviewed_at = NOW() WHERE id = ?");
            $stmt->execute([$reason, $verification_id]);
            
            // Envoyer notification
            sendNotification($conn, $verification['user_id'], "Vérification rejetée", "Votre demande de vérification a été rejetée. Raison: " . $reason, "danger");
            
            $success = "Vérification rejetée";
        }
    }
}

// Récupérer les vérifications
$filter = $_GET['filter'] ?? 'pending';

$sql = "SELECT v.*, u.full_name, u.email, u.user_type 
        FROM verifications v
        JOIN users u ON v.user_id = u.id";

if ($filter !== 'all') {
    $sql .= " WHERE v.status = '$filter'";
}

$sql .= " ORDER BY v.submitted_at DESC";

$stmt = $conn->query($sql);
$verifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stmt = $conn->query("SELECT COUNT(*) as total FROM verifications WHERE status = 'pending'");
$stats['pending_verifications'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérifications - Admin</title>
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
                <h1 class="mb-4">Vérification des comptes</h1>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Stats -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="text-warning"><?php echo $stats['pending_verifications']; ?></h3>
                                <p class="text-muted mb-0">En attente</p>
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
                    <a href="?filter=approved" class="btn btn-outline-success <?php echo $filter === 'approved' ? 'active' : ''; ?>">
                        Approuvées
                    </a>
                    <a href="?filter=rejected" class="btn btn-outline-danger <?php echo $filter === 'rejected' ? 'active' : ''; ?>">
                        Rejetées
                    </a>
                </div>

                <!-- Verifications List -->
                <div class="row g-4">
                    <?php foreach ($verifications as $verification): ?>
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h5 class="mb-1"><?php echo $verification['full_name']; ?></h5>
                                        <small class="text-muted"><?php echo $verification['email']; ?></small>
                                        <span class="badge bg-<?php echo $verification['user_type'] === 'client' ? 'info' : 'success'; ?> ms-2">
                                            <?php echo ucfirst($verification['user_type']); ?>
                                        </span>
                                    </div>
                                    <?php
                                    $status_colors = [
                                        'pending' => 'warning',
                                        'approved' => 'success',
                                        'rejected' => 'danger'
                                    ];
                                    $status_labels = [
                                        'pending' => 'En attente',
                                        'approved' => 'Approuvée',
                                        'rejected' => 'Rejetée'
                                    ];
                                    ?>
                                    <span class="badge bg-<?php echo $status_colors[$verification['status']]; ?>">
                                        <?php echo $status_labels[$verification['status']]; ?>
                                    </span>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-6">
                                        <label class="form-label small text-muted">Carte d'identité</label>
                                        <div class="border rounded p-2">
                                            <a href="../uploads/verifications/<?php echo $verification['id_card_photo']; ?>" target="_blank">
                                                <img src="../uploads/verifications/<?php echo $verification['id_card_photo']; ?>" 
                                                     class="img-fluid rounded" alt="ID Card">
                                            </a>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small text-muted">Selfie</label>
                                        <div class="border rounded p-2">
                                            <a href="../uploads/verifications/<?php echo $verification['selfie_photo']; ?>" target="_blank">
                                                <img src="../uploads/verifications/<?php echo $verification['selfie_photo']; ?>" 
                                                     class="img-fluid rounded" alt="Selfie">
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        Soumis le <?php echo date('d/m/Y à H:i', strtotime($verification['submitted_at'])); ?>
                                    </small>
                                </div>

                                <?php if ($verification['status'] === 'rejected' && $verification['rejection_reason']): ?>
                                <div class="alert alert-danger mb-3">
                                    <strong>Raison du rejet:</strong> <?php echo $verification['rejection_reason']; ?>
                                </div>
                                <?php endif; ?>

                                <?php if ($verification['status'] === 'pending'): ?>
                                <div class="d-flex gap-2">
                                    <form method="POST" class="flex-fill" onsubmit="return confirm('Approuver cette vérification ?')">
                                        <input type="hidden" name="verification_id" value="<?php echo $verification['id']; ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="btn btn-success w-100">
                                            <i class="fas fa-check me-2"></i>Approuver
                                        </button>
                                    </form>
                                    
                                    <button type="button" class="btn btn-danger flex-fill" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#rejectModal<?php echo $verification['id']; ?>">
                                        <i class="fas fa-times me-2"></i>Rejeter
                                    </button>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Reject Modal -->
                    <div class="modal fade" id="rejectModal<?php echo $verification['id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Rejeter la vérification</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST">
                                    <div class="modal-body">
                                        <input type="hidden" name="verification_id" value="<?php echo $verification['id']; ?>">
                                        <input type="hidden" name="action" value="reject">
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Raison du rejet *</label>
                                            <textarea name="reason" class="form-control" rows="4" required></textarea>
                                            <div class="form-text">Cette raison sera envoyée à l'utilisateur</div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                        <button type="submit" class="btn btn-danger">Rejeter</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <?php if (empty($verifications)): ?>
                    <div class="col-12">
                        <div class="text-center py-5">
                            <i class="fas fa-user-check fa-4x text-muted mb-3"></i>
                            <p class="text-muted">Aucune vérification à afficher</p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>