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

$admin_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND user_type = 'admin'");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    redirect('../auth/logout.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Jeton CSRF invalide. Veuillez réessayer.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_profile') {
            $full_name = sanitize($_POST['full_name'] ?? '');
            $email = sanitize($_POST['email'] ?? '');

            if (empty($full_name) || empty($email)) {
                $error = 'Le nom et l’email sont requis.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'L’adresse email n’est pas valide.';
            } else {
                $profile_photo = $admin['profile_photo'];
                if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === 0) {
                    $uploaded = uploadFile($_FILES['profile_photo'], 'profiles');
                    if ($uploaded) {
                        if ($profile_photo && file_exists(__DIR__ . '/../uploads/profiles/' . $profile_photo)) {
                            unlink(__DIR__ . '/../uploads/profiles/' . $profile_photo);
                        }
                        $profile_photo = $uploaded;
                    } else {
                        $error = 'Impossible de téléverser la photo. Vérifiez le format et la taille (max 5 Mo).';
                    }
                }

                if (!$error) {
                    $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, profile_photo = ? WHERE id = ?");
                    if ($stmt->execute([$full_name, $email, $profile_photo, $admin_id])) {
                        $success = 'Profil mis à jour avec succès.';
                        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND user_type = 'admin'");
                        $stmt->execute([$admin_id]);
                        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
                    } else {
                        $error = 'Impossible de mettre à jour le profil pour le moment.';
                    }
                }
            }
        }

        if ($action === 'change_password' && !$error) {
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';

            if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                $error = 'Tous les champs de mot de passe sont requis.';
            } elseif (!password_verify($current_password, $admin['password'])) {
                $error = 'Le mot de passe actuel est incorrect.';
            } elseif (strlen($new_password) < 8) {
                $error = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
            } elseif ($new_password !== $confirm_password) {
                $error = 'Les nouveaux mots de passe ne correspondent pas.';
            } else {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                if ($stmt->execute([$hashed_password, $admin_id])) {
                    $success = 'Mot de passe modifié avec succès.';
                    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND user_type = 'admin'");
                    $stmt->execute([$admin_id]);
                    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
                } else {
                    $error = 'Impossible de modifier le mot de passe pour le moment.';
                }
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
    <title>Mon profil - Admin</title>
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
                    <div>
                        <h1 class="h3">Mon profil</h1>
                        <p class="text-muted mb-0">Gérez vos informations de compte administrateur.</p>
                    </div>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo escape($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo escape($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row g-4">
                    <div class="col-xl-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center p-4">
                                        <img src="<?php echo $admin['profile_photo'] ? '../uploads/profiles/'.$admin['profile_photo'] : '../assets/img/admin-avatar.png'; ?>" class="rounded-circle mb-3" width="120" height="120" alt="Admin Avatar">
                                <h4 class="mb-1"><?php echo escape($admin['full_name']); ?></h4>
                                <p class="text-muted mb-2">Administrateur</p>
                                <p class="mb-1"><i class="fas fa-envelope me-2"></i><?php echo escape($admin['email']); ?></p>
                                <?php if (!empty($admin['phone'])): ?>
                                    <p class="mb-1"><i class="fas fa-phone me-2"></i><?php echo escape($admin['phone']); ?></p>
                                <?php endif; ?>
                                <p class="text-muted small mb-0">Membre depuis <?php echo date('d/m/Y', strtotime($admin['created_at'])); ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-8">
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Modifier mes informations</h5>
                            </div>
                            <div class="card-body p-4">
                                <form method="POST" enctype="multipart/form-data" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?php echo escape(generateCsrfToken()); ?>">
                                    <input type="hidden" name="action" value="update_profile">

                                    <div class="mb-4">
                                        <label class="form-label">Photo de profil</label>
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="<?php echo $admin['profile_photo'] ? '../uploads/profiles/'.$admin['profile_photo'] : '../assets/img/admin-avatar.png'; ?>" class="rounded-circle" width="90" height="90" alt="Avatar admin">
                                            <div>
                                                <input type="file" name="profile_photo" class="form-control" accept="image/*">
                                                <small class="text-muted">JPG, PNG ou GIF. Max 5 Mo.</small>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Nom complet</label>
                                            <input type="text" name="full_name" class="form-control" required value="<?php echo escape($admin['full_name']); ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Email</label>
                                            <input type="email" name="email" class="form-control" required value="<?php echo escape($admin['email']); ?>">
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

                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Changer mon mot de passe</h5>
                            </div>
                            <div class="card-body p-4">
                                <form method="POST" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?php echo escape(generateCsrfToken()); ?>">
                                    <input type="hidden" name="action" value="change_password">

                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label">Mot de passe actuel</label>
                                            <input type="password" name="current_password" class="form-control" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Nouveau mot de passe</label>
                                            <input type="password" name="new_password" class="form-control" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Confirmer</label>
                                            <input type="password" name="confirm_password" class="form-control" required>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-secondary">
                                                <i class="fas fa-key me-2"></i>Changer le mot de passe
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
