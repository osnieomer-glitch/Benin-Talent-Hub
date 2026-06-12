<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isFreelancer()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$freelancer_id = $_SESSION['user_id'];

// Récupérer les infos utilisateur
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$freelancer_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Traitement du changement de mot de passe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (password_verify($current_password, $user['password'])) {
        if ($new_password === $confirm_password) {
            if (strlen($new_password) >= 8) {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                if ($stmt->execute([$hashed, $freelancer_id])) {
                    $success = "Mot de passe modifié avec succès";
                }
            } else {
                $error = "Le mot de passe doit contenir au moins 8 caractères";
            }
        } else {
            $error = "Les mots de passe ne correspondent pas";
        }
    } else {
        $error = "Mot de passe actuel incorrect";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paramètres - Bénin Talent Hub</title>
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
                <h1 class="mb-4">Paramètres</h1>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row g-4">
                    <!-- Sidebar Menu -->
                    <div class="col-lg-3">
                        <div class="card border-0 shadow-sm sticky-top" style="top: 80px;">
                            <div class="card-body p-0">
                                <div class="list-group list-group-flush">
                                    <a href="#account" class="list-group-item list-group-item-action active" data-bs-toggle="list">
                                        <i class="fas fa-user me-2"></i>Mon compte
                                    </a>
                                    <a href="#password" class="list-group-item list-group-item-action" data-bs-toggle="list">
                                        <i class="fas fa-lock me-2"></i>Mot de passe
                                    </a>
                                    <a href="#notifications" class="list-group-item list-group-item-action" data-bs-toggle="list">
                                        <i class="fas fa-bell me-2"></i>Notifications
                                    </a>
                                    <a href="#privacy" class="list-group-item list-group-item-action" data-bs-toggle="list">
                                        <i class="fas fa-shield-alt me-2"></i>Confidentialité
                                    </a>
                                    <a href="#preferences" class="list-group-item list-group-item-action" data-bs-toggle="list">
                                        <i class="fas fa-cog me-2"></i>Préférences
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Content -->
                    <div class="col-lg-9">
                        <div class="tab-content">
                            <!-- Account Tab -->
                            <div class="tab-pane fade show active" id="account">
                                <div class="card border-0 shadow-sm">
                                    <div class="card-header bg-white">
                                        <h5 class="mb-0">Informations du compte</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row align-items-center mb-4">
                                            <div class="col-auto">
                                                <img src="<?php echo $user['profile_photo'] ? '../uploads/profiles/'.$user['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                                     class="rounded-circle" width="80" height="80" alt="">
                                            </div>
                                            <div class="col">
                                                <h5 class="mb-1"><?php echo $user['full_name']; ?></h5>
                                                <p class="text-muted mb-1"><?php echo $user['email']; ?></p>
                                                <span class="badge bg-success">Freelancer</span>
                                                <?php if ($user['is_verified']): ?>
                                                    <span class="badge bg-primary">
                                                        <i class="fas fa-check-circle me-1"></i>Vérifié
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-auto">
                                                <a href="profile.php" class="btn btn-outline-primary">
                                                    <i class="fas fa-edit me-2"></i>Modifier le profil
                                                </a>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label text-muted">Email</label>
                                            <p class="fw-bold"><?php echo $user['email']; ?></p>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label text-muted">Téléphone</label>
                                            <p class="fw-bold"><?php echo $user['phone'] ? formatPhoneDisplay($user['phone']) : 'Non renseigné'; ?></p>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label text-muted">Membre depuis</label>
                                            <p class="fw-bold"><?php echo date('d F Y', strtotime($user['created_at'])); ?></p>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label text-muted">Type d'abonnement</label>
                                            <div>
                                                <span class="badge bg-<?php echo $user['subscription_type'] === 'free' ? 'secondary' : 'primary'; ?> fs-6">
                                                    <?php echo ucfirst($user['subscription_type']); ?>
                                                </span>
                                                <a href="subscription.php" class="ms-2">Modifier</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Password Tab -->
                            <div class="tab-pane fade" id="password">
                                <div class="card border-0 shadow-sm">
                                    <div class="card-header bg-white">
                                        <h5 class="mb-0">Changer le mot de passe</h5>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST">
                                            <div class="mb-3">
                                                <label class="form-label">Mot de passe actuel *</label>
                                                <input type="password" name="current_password" class="form-control" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Nouveau mot de passe *</label>
                                                <input type="password" name="new_password" class="form-control" 
                                                       minlength="8" required id="new_password">
                                                <div class="form-text">Minimum 8 caractères</div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Confirmer le mot de passe *</label>
                                                <input type="password" name="confirm_password" class="form-control" required>
                                            </div>
                                            
                                            <!-- Password Strength -->
                                            <div class="mb-3">
                                                <small class="text-muted">Force du mot de passe:</small>
                                                <div class="progress" style="height: 5px;">
                                                    <div class="progress-bar" id="password-strength" style="width: 0%"></div>
                                                </div>
                                            </div>

                                            <button type="submit" name="change_password" class="btn btn-success">
                                                <i class="fas fa-key me-2"></i>Changer le mot de passe
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Notifications Tab -->
                            <div class="tab-pane fade" id="notifications">
                                <div class="card border-0 shadow-sm">
                                    <div class="card-header bg-white">
                                        <h5 class="mb-0">Préférences de notifications</h5>
                                    </div>
                                    <div class="card-body">
                                        <h6 class="mb-3">Notifications par email</h6>
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="notif_new_project" checked>
                                            <label class="form-check-label" for="notif_new_project">
                                                Nouveaux projets dans ma catégorie
                                            </label>
                                        </div>
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="notif_application_status" checked>
                                            <label class="form-check-label" for="notif_application_status">
                                                Statut de mes candidatures
                                            </label>
                                        </div>
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="notif_messages" checked>
                                            <label class="form-check-label" for="notif_messages">
                                                Nouveaux messages
                                            </label>
                                        </div>
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="notif_payment" checked>
                                            <label class="form-check-label" for="notif_payment">
                                                Paiements reçus
                                            </label>
                                        </div>
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="notif_marketing">
                                            <label class="form-check-label" for="notif_marketing">
                                                Promotions et conseils
                                            </label>
                                        </div>

                                        <hr class="my-4">

                                        <h6 class="mb-3">Notifications push</h6>
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="push_enabled" checked>
                                            <label class="form-check-label" for="push_enabled">
                                                Activer les notifications push
                                            </label>
                                        </div>

                                        <button class="btn btn-success mt-3">
                                            <i class="fas fa-save me-2"></i>Enregistrer les préférences
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Privacy Tab -->
                            <div class="tab-pane fade" id="privacy">
                                <div class="card border-0 shadow-sm">
                                    <div class="card-header bg-white">
                                        <h5 class="mb-0">Confidentialité et sécurité</h5>
                                    </div>
                                    <div class="card-body">
                                        <h6 class="mb-3">Visibilité du profil</h6>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="radio" name="profile_visibility" id="visibility_public" checked>
                                            <label class="form-check-label" for="visibility_public">
                                                <strong>Public</strong><br>
                                                <small class="text-muted">Votre profil est visible par tous les clients</small>
                                            </label>
                                        </div>
                                        <div class="form-check mb-3">
                                            <input class="form-check-input" type="radio" name="profile_visibility" id="visibility_private">
                                            <label class="form-check-label" for="visibility_private">
                                                <strong>Privé</strong><br>
                                                <small class="text-muted">Seuls les clients avec qui vous avez travaillé peuvent voir votre profil</small>
                                            </label>
                                        </div>

                                        <hr class="my-4">

                                        <h6 class="mb-3">Données personnelles</h6>
                                        <div class="d-grid gap-2">
                                            <button class="btn btn-outline-primary" onclick="downloadData()">
                                                <i class="fas fa-download me-2"></i>Télécharger mes données
                                            </button>
                                            <button class="btn btn-outline-danger" onclick="deleteAccount()">
                                                <i class="fas fa-trash me-2"></i>Supprimer mon compte
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Preferences Tab -->
                            <div class="tab-pane fade" id="preferences">
                                <div class="card border-0 shadow-sm">
                                    <div class="card-header bg-white">
                                        <h5 class="mb-0">Préférences générales</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label class="form-label">Langue</label>
                                            <select class="form-select">
                                                <option selected>Français</option>
                                                <option>English</option>
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Fuseau horaire</label>
                                            <select class="form-select">
                                                <option selected>UTC+1 (Bénin)</option>
                                                <option>UTC+0 (GMT)</option>
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Format de date</label>
                                            <select class="form-select">
                                                <option selected>DD/MM/YYYY</option>
                                                <option>MM/DD/YYYY</option>
                                                <option>YYYY-MM-DD</option>
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Devise</label>
                                            <select class="form-select">
                                                <option selected>FCFA (XOF)</option>
                                                <option>USD ($)</option>
                                                <option>EUR (€)</option>
                                            </select>
                                        </div>

                                        <button class="btn btn-success">
                                            <i class="fas fa-save me-2"></i>Enregistrer
                                        </button>
                                    </div>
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
        // Password strength indicator
        document.getElementById('new_password')?.addEventListener('input', function(e) {
            const password = e.target.value;
            let strength = 0;
            
            if (password.length >= 8) strength += 25;
            if (password.match(/[a-z]/)) strength += 25;
            if (password.match(/[A-Z]/)) strength += 25;
            if (password.match(/[0-9]/)) strength += 25;
            
            const bar = document.getElementById('password-strength');
            bar.style.width = strength + '%';
            
            if (strength < 50) {
                bar.className = 'progress-bar bg-danger';
            } else if (strength < 75) {
                bar.className = 'progress-bar bg-warning';
            } else {
                bar.className = 'progress-bar bg-success';
            }
        });

        function downloadData() {
            if (confirm('Télécharger toutes vos données personnelles ?')) {
                window.location.href = 'actions/download-data.php';
            }
        }

        function deleteAccount() {
            if (confirm('ATTENTION: Cette action supprimera définitivement votre compte. Êtes-vous sûr ?')) {
                if (confirm('Dernière confirmation. Cette action est IRRÉVERSIBLE.')) {
                    window.location.href = 'actions/delete-account.php';
                }
            }
        }
    </script>
</body>
</html>