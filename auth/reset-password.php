<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();

$error = '';
$success = '';
$token = $_GET['token'] ?? '';

// Vérifier le token
$valid_token = false;
$user_id = null;

if ($token) {
    $stmt = $conn->prepare("
        SELECT user_id 
        FROM password_resets 
        WHERE token = ? AND expires_at > NOW()
    ");
    $stmt->execute([$token]);
    $reset = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($reset) {
        $valid_token = true;
        $user_id = $reset['user_id'];
    } else {
        $error = "Ce lien est invalide ou a expiré";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid_token) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Requête invalide. Veuillez réessayer.';
    } else {
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (strlen($password) < 8) {
            $error = "Le mot de passe doit contenir au moins 8 caractères";
        } elseif ($password !== $confirm_password) {
            $error = "Les mots de passe ne correspondent pas";
        } else {
            // Mettre à jour le mot de passe
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($stmt->execute([$hashed_password, $user_id])) {
                // Supprimer le token utilisé
                $stmt = $conn->prepare("DELETE FROM password_resets WHERE user_id = ?");
                $stmt->execute([$user_id]);
                
                $success = "Votre mot de passe a été réinitialisé avec succès !";
                
                // Redirection après 3 secondes
                header("refresh:3;url=login.php");
            } else {
                $error = "Erreur lors de la réinitialisation du mot de passe";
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
    <title>Réinitialiser le mot de passe - Bénin Talent Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .reset-card {
            max-width: 450px;
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card reset-card shadow-lg border-0 mx-auto">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <i class="fas fa-lock fa-3x text-primary mb-3"></i>
                            <h2>Nouveau mot de passe</h2>
                            <p class="text-muted">Choisissez un nouveau mot de passe sécurisé</p>
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                                <p class="mb-0 mt-2">
                                    <small>Redirection vers la connexion...</small>
                                </p>
                            </div>
                        <?php endif; ?>

                        <?php if ($valid_token && !$success): ?>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo escape(generateCsrfToken()); ?>">
                            <div class="mb-3">
                                <label class="form-label">Nouveau mot de passe</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" name="password" id="password" class="form-control" 
                                           placeholder="Minimum 8 caractères" required minlength="8">
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()">
                                        <i class="fas fa-eye" id="toggleIcon"></i>
                                    </button>
                                </div>
                                <div class="password-strength mt-2" id="strength-bar" style="height: 5px; border-radius: 3px;"></div>
                                <small class="text-muted" id="strength-text"></small>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Confirmer le mot de passe</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" name="confirm_password" class="form-control" 
                                           placeholder="Retapez votre mot de passe" required>
                                </div>
                            </div>

                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-check me-2"></i>Réinitialiser le mot de passe
                                </button>
                            </div>
                        </form>
                        <?php elseif (!$valid_token): ?>
                            <div class="text-center">
                                <p class="text-danger">Le lien de réinitialisation est invalide ou a expiré.</p>
                                <a href="forgot-password.php" class="btn btn-primary">
                                    Demander un nouveau lien
                                </a>
                            </div>
                        <?php endif; ?>

                        <hr class="my-4">

                        <div class="text-center">
                            <a href="login.php" class="text-decoration-none">
                                <i class="fas fa-arrow-left me-2"></i>Retour à la connexion
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword() {
            const password = document.getElementById('password');
            const icon = document.getElementById('toggleIcon');
            
            if (password.type === 'password') {
                password.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                password.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Password strength
        document.getElementById('password').addEventListener('input', function(e) {
            const password = e.target.value;
            let strength = 0;
            const bar = document.getElementById('strength-bar');
            const text = document.getElementById('strength-text');
            
            if (password.length >= 8) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            
            const percentage = (strength / 5) * 100;
            bar.style.width = percentage + '%';
            
            if (strength <= 2) {
                bar.className = 'password-strength bg-danger';
                bar.style.width = '100%';
                text.textContent = 'Faible';
                text.className = 'text-danger small';
            } else if (strength <= 3) {
                bar.className = 'password-strength bg-warning';
                bar.style.width = '100%';
                text.textContent = 'Moyen';
                text.className = 'text-warning small';
            } else {
                bar.className = 'password-strength bg-success';
                bar.style.width = '100%';
                text.textContent = 'Fort';
                text.className = 'text-success small';
            }
        });
    </script>
</body>
</html>