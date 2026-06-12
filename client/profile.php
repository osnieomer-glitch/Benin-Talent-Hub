<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isClient()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$client_id = $_SESSION['user_id'];

// Récupérer les infos du client
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$client_id]);
$client = $stmt->fetch(PDO::FETCH_ASSOC);
$error = '';

// Traitement de la mise à jour
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $full_name = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        
        if (!isValidPhone($phone)) {
            $error = "Format de téléphone invalide. Utilisez +229XXXXXXXXXX ou 10 chiffres sans espaces.";
        } else {
            // Upload photo
            $profile_photo = $client['profile_photo'];
            if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === 0) {
                $uploaded = uploadFile($_FILES['profile_photo'], 'profiles');
                if ($uploaded) {
                    // Supprimer l'ancienne photo
                    if ($profile_photo && file_exists("../uploads/profiles/" . $profile_photo)) {
                        unlink("../uploads/profiles/" . $profile_photo);
                    }
                    $profile_photo = $uploaded;
                }
            }

            $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, profile_photo = ? WHERE id = ?");
            if ($stmt->execute([$full_name, $email, $phone, $profile_photo, $client_id])) {
                $success = "Profil mis à jour avec succès";
                // Recharger les données
                $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$client_id]);
                $client = $stmt->fetch(PDO::FETCH_ASSOC);
            }
        }
    }
}

// Statistiques du profil
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM projects WHERE client_id = ?");
$stmt->execute([$client_id]);
$total_projects = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM projects WHERE client_id = ? AND status = 'completed'");
$stmt->execute([$client_id]);
$completed_projects = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $conn->prepare("SELECT SUM(amount) as total FROM payments WHERE client_id = ? AND status = 'completed'");
$stmt->execute([$client_id]);
$total_spent = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - Bénin Talent Hub</title>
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
                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if (isset($error) && $error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Profile Header -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <div class="row align-items-center">
                            <div class="col-md-3 text-center">
                                <img src="<?php echo $client['profile_photo'] ? '../uploads/profiles/'.$client['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                     class="rounded-circle mb-3 profile-photo" width="150" height="150" alt="">
                                <h4><?php echo $client['full_name']; ?></h4>
                                <p class="text-muted">Client</p>
                                <?php if ($client['is_verified']): ?>
                                    <span class="badge bg-success">
                                        <i class="fas fa-check-circle me-1"></i>Vérifié
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-9">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <div class="card bg-light">
                                            <div class="card-body text-center">
                                                <h3 class="text-primary"><?php echo $total_projects; ?></h3>
                                                <p class="text-muted mb-0">Projets publiés</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card bg-light">
                                            <div class="card-body text-center">
                                                <h3 class="text-success"><?php echo $completed_projects; ?></h3>
                                                <p class="text-muted mb-0">Projets complétés</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card bg-light">
                                            <div class="card-body text-center">
                                                <h3 class="text-warning"><?php echo formatPrice($total_spent); ?></h3>
                                                <p class="text-muted mb-0">Total dépensé</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-4">
                                    <p><i class="fas fa-envelope me-2 text-muted"></i><?php echo $client['email']; ?></p>
                                    <?php if ($client['phone']): ?>
                                    <p><i class="fas fa-phone me-2 text-muted"></i><?php echo formatPhoneDisplay($client['phone']); ?></p>
                                    <?php endif; ?>
                                    <p><i class="fas fa-calendar me-2 text-muted"></i>Membre depuis <?php echo date('F Y', strtotime($client['created_at'])); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Edit Profile -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Modifier mon profil</h5>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div class="mb-4">
                                <label class="form-label">Photo de profil</label>
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?php echo $client['profile_photo'] ? '../uploads/profiles/'.$client['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                         class="rounded-circle" width="80" height="80" id="preview-photo" alt="">
                                    <div>
                                        <input type="file" name="profile_photo" class="form-control" accept="image/*" onchange="previewImage(this)">
                                        <small class="text-muted">JPG, PNG ou GIF. Max 2MB</small>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Nom complet *</label>
                                    <input type="text" name="full_name" class="form-control" 
                                           value="<?php echo $client['full_name']; ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email *</label>
                                    <input type="email" name="email" class="form-control" 
                                           value="<?php echo $client['email']; ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Téléphone</label>
                                    <input type="tel" name="phone" class="form-control" 
                                           placeholder="+229XXXXXXXXXX" inputmode="numeric"
                                           pattern="^\+?229?[0-9]{10}$"
                                           value="<?php echo htmlspecialchars(formatPhone($_POST['phone'] ?? $client['phone'])); ?>">
                                    <div class="form-text">Format : +229XXXXXXXXXX ou 10 chiffres sans espaces</div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Enregistrer les modifications
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Account Verification -->
                <?php if (!$client['is_verified']): ?>
                <div class="card border-0 shadow-sm mb-4 border-warning">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-start">
                            <i class="fas fa-exclamation-triangle fa-2x text-warning me-3"></i>
                            <div class="flex-grow-1">
                                <h5 class="mb-2">Vérifiez votre compte</h5>
                                <p class="text-muted mb-3">
                                    La vérification de votre compte vous permet de gagner la confiance des freelancers 
                                    et d'accéder à plus de fonctionnalités.
                                </p>
                                <a href="../auth/verify-account.php" class="btn btn-warning">
                                    <i class="fas fa-shield-alt me-2"></i>Vérifier mon compte
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Security -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Sécurité du compte</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
                            <div>
                                <h6 class="mb-1">Mot de passe</h6>
                                <small class="text-muted">Dernière modification: <?php echo date('d/m/Y', strtotime($client['updated_at'])); ?></small>
                            </div>
                            <a href="settings.php#password" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-key me-1"></i>Modifier
                            </a>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
                            <div>
                                <h6 class="mb-1">Authentification à deux facteurs</h6>
                                <small class="text-muted">Sécurité renforcée pour votre compte</small>
                            </div>
                            <button class="btn btn-outline-secondary btn-sm" disabled>
                                Bientôt disponible
                            </button>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1 text-danger">Supprimer mon compte</h6>
                                <small class="text-muted">Action irréversible</small>
                            </div>
                            <button class="btn btn-outline-danger btn-sm" onclick="deleteAccount()">
                                <i class="fas fa-trash me-1"></i>Supprimer
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('preview-photo').src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        const phoneInput = document.querySelector('input[name="phone"]');
        if (phoneInput) {
            phoneInput.addEventListener('input', function() {
                let numbers = this.value.replace(/\D/g, '').slice(0, 10);
                this.value = numbers.replace(/(\d{2})(?=\d)/g, '$1 ').trim();
            });
        }

        function deleteAccount() {
            if (confirm('Êtes-vous sûr de vouloir supprimer votre compte ? Cette action est irréversible.')) {
                if (confirm('Dernière confirmation : Toutes vos données seront perdues définitivement.')) {
                    window.location.href = 'actions/delete-account.php';
                }
            }
        }
    </script>
</body>
</html>