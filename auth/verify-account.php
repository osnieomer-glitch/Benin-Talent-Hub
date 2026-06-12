<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Vérifier si déjà vérifié
$stmt = $conn->prepare("SELECT is_verified FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user['is_verified']) {
    header("Location: ../index.php");
    exit();
}

// Vérifier s'il y a déjà une demande en attente
$stmt = $conn->prepare("SELECT * FROM verifications WHERE user_id = ? ORDER BY submitted_at DESC LIMIT 1");
$stmt->execute([$user_id]);
$existing_verification = $stmt->fetch(PDO::FETCH_ASSOC);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Requête invalide. Veuillez réessayer.';
    } else {
        // Upload de la carte d'identité
        $id_card = null;
        if (isset($_FILES['id_card']) && $_FILES['id_card']['error'] === 0) {
            $id_card = uploadFile($_FILES['id_card'], 'verifications');
        }
        
        // Upload du selfie
        $selfie = null;
        if (isset($_FILES['selfie']) && $_FILES['selfie']['error'] === 0) {
            $selfie = uploadFile($_FILES['selfie'], 'verifications');
        }
        
        if (!$id_card || !$selfie) {
            $error = 'Veuillez fournir les deux photos requises';
        } else {
            $stmt = $conn->prepare("
                INSERT INTO verifications (user_id, id_card_photo, selfie_photo, status)
                VALUES (?, ?, ?, 'pending')
            ");
            
            if ($stmt->execute([$user_id, $id_card, $selfie])) {
                $success = "Demande de vérification envoyée ! Elle sera examinée sous peu.";
                
                // Recharger
                $stmt = $conn->prepare("SELECT * FROM verifications WHERE user_id = ? ORDER BY submitted_at DESC LIMIT 1");
                $stmt->execute([$user_id]);
                $existing_verification = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $error = "Erreur lors de la soumission";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification du compte - Bénin Talent Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: #f8f9fa;
        }
        .upload-zone {
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 40px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        .upload-zone:hover {
            border-color: #198754;
            background: #edf8f1;
        }
        .upload-zone.dragover {
            border-color: #198754;
            background: #e6f5ec;
        }
        .preview-image {
            max-width: 100%;
            max-height: 300px;
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="fas fa-briefcase text-success"></i>Bénin Talent Hub
            </a>
            <a href="../auth/logout.php" class="btn btn-outline-danger btn-sm">
                <i class="fas fa-sign-out-alt me-1"></i>Déconnexion
            </a>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <i class="fas fa-shield-alt fa-4x text-success mb-3"></i>
                            <h2>Vérification de votre compte</h2>
                            <p class="text-muted">
                                Pour garantir la sécurité de la plateforme, nous devons vérifier votre identité
                            </p>
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success alert-dismissible fade show">
                                <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if ($existing_verification): ?>
                            <!-- Existing Verification Status -->
                            <div class="alert alert-<?php echo $existing_verification['status'] === 'pending' ? 'warning' : ($existing_verification['status'] === 'approved' ? 'success' : 'danger'); ?>">
                                <h5>
                                    <i class="fas fa-<?php echo $existing_verification['status'] === 'pending' ? 'clock' : ($existing_verification['status'] === 'approved' ? 'check-circle' : 'times-circle'); ?> me-2"></i>
                                    Statut: 
                                    <?php 
                                    $status_labels = [
                                        'pending' => 'En cours d\'examen',
                                        'approved' => 'Approuvée',
                                        'rejected' => 'Rejetée'
                                    ];
                                    echo $status_labels[$existing_verification['status']];
                                    ?>
                                </h5>
                                <p class="mb-0">
                                    Soumis le <?php echo date('d/m/Y à H:i', strtotime($existing_verification['submitted_at'])); ?>
                                </p>
                                <?php if ($existing_verification['status'] === 'rejected' && $existing_verification['rejection_reason']): ?>
                                    <hr>
                                    <strong>Raison du rejet:</strong>
                                    <p><?php echo $existing_verification['rejection_reason']; ?></p>
                                    <p class="text-muted small mb-0">Vous pouvez soumettre une nouvelle demande ci-dessous.</p>
                                <?php endif; ?>
                            </div>

                            <?php if ($existing_verification['status'] === 'approved'): ?>
                                <div class="text-center">
                                    <a href="<?php echo $_SESSION['user_type'] === 'client' ? '../client/dashboard.php' : '../freelancer/dashboard.php'; ?>" 
                                       class="btn btn-primary btn-lg">
                                        <i class="fas fa-arrow-right me-2"></i>Accéder au tableau de bord
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (!$existing_verification || $existing_verification['status'] === 'rejected'): ?>
                            <!-- Verification Form -->
                            <form method="POST" enctype="multipart/form-data" id="verificationForm">
                                <input type="hidden" name="csrf_token" value="<?php echo escape(generateCsrfToken()); ?>">
                                <div class="row g-4 mb-4">
                                    <!-- ID Card Upload -->
                                    <div class="col-md-6">
                                        <h5 class="mb-3">
                                            <i class="fas fa-id-card text-success me-2"></i>
                                            Carte d'identité
                                        </h5>
                                        <div class="upload-zone" id="id-card-zone" onclick="document.getElementById('id_card').click()">
                                            <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                                            <p class="mb-0">Cliquez pour télécharger</p>
                                            <small class="text-muted">ou glissez-déposez</small>
                                        </div>
                                        <input type="file" id="id_card" name="id_card" class="d-none" accept="image/*" required onchange="previewImage(this, 'id-card-preview')">
                                        <div id="id-card-preview" class="mt-3 text-center"></div>
                                        <small class="text-muted d-block mt-2">
                                            <i class="fas fa-info-circle me-1"></i>
                                            Photo claire de votre carte d'identité nationale
                                        </small>
                                    </div>

                                    <!-- Selfie Upload -->
                                    <div class="col-md-6">
                                        <h5 class="mb-3">
                                            <i class="fas fa-user-circle text-success me-2"></i>
                                            Photo selfie
                                        </h5>
                                        <div class="upload-zone" id="selfie-zone" onclick="document.getElementById('selfie').click()">
                                            <i class="fas fa-camera fa-3x text-muted mb-3"></i>
                                            <p class="mb-0">Cliquez pour télécharger</p>
                                            <small class="text-muted">ou glissez-déposez</small>
                                        </div>
                                        <input type="file" id="selfie" name="selfie" class="d-none" accept="image/*" required onchange="previewImage(this, 'selfie-preview')">
                                        <div id="selfie-preview" class="mt-3 text-center"></div>
                                        <small class="text-muted d-block mt-2">
                                            <i class="fas fa-info-circle me-1"></i>
                                            Selfie tenant votre carte d'identité
                                        </small>
                                    </div>
                                </div>

                                <div class="alert alert-info">
                                    <h6><i class="fas fa-exclamation-circle me-2"></i>Instructions importantes</h6>
                                    <ul class="mb-0 small">
                                        <li>Les photos doivent être claires et lisibles</li>
                                        <li>Votre visage et les informations de la carte doivent être visibles</li>
                                        <li>Formats acceptés: JPG, PNG (max 2MB)</li>
                                        <li>Les documents seront examinés sous 24-48h</li>
                                    </ul>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-paper-plane me-2"></i>Soumettre pour vérification
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>

                        <hr class="my-4">

                        <div class="text-center">
                            <a href="<?php echo $_SESSION['user_type'] === 'client' ? '../client/dashboard.php' : '../freelancer/dashboard.php'; ?>" 
                               class="text-decoration-none">
                                <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function previewImage(input, previewId) {
            const preview = document.getElementById(previewId);
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" class="preview-image" alt="Preview">`;
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Drag and drop
        ['id-card-zone', 'selfie-zone'].forEach(zoneId => {
            const zone = document.getElementById(zoneId);
            const inputId = zoneId.replace('-zone', '').replace('-', '_');
            const input = document.getElementById(inputId);
            
            zone.addEventListener('dragover', (e) => {
                e.preventDefault();
                zone.classList.add('dragover');
            });
            
            zone.addEventListener('dragleave', () => {
                zone.classList.remove('dragover');
            });
            
            zone.addEventListener('drop', (e) => {
                e.preventDefault();
                zone.classList.remove('dragover');
                
                if (e.dataTransfer.files.length) {
                    input.files = e.dataTransfer.files;
                    previewImage(input, zoneId.replace('-zone', '-preview'));
                }
            });
        });
    </script>
</body>
</html>