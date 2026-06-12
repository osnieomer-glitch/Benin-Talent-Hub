<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Requête invalide. Veuillez réessayer.';
    } else {
        $email = trim($_POST['email']);
        if (empty($email)) {
            $error = "Veuillez entrer votre adresse email";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Adresse email invalide";
        } else {
            // Vérifier si l'email existe
            $stmt = $conn->prepare("SELECT id, full_name FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // Générer un token de réinitialisation
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Stocker le token (créer une table password_resets si nécessaire)
                $stmt = $conn->prepare("
                    INSERT INTO password_resets (user_id, token, expires_at) 
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE token = ?, expires_at = ?
                ");
                $stmt->execute([$user['id'], $token, $expires, $token, $expires]);
                
                // Créer le lien de réinitialisation
                $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/auth/reset-password.php?token=" . $token;
                
                // Dans un cas réel, envoyer un email
                // Pour cette démo, on affiche juste le lien
                $success = "Un lien de réinitialisation a été envoyé à votre adresse email.";
                
                // Simuler l'email (à remplacer par un vrai service d'email)
                $email_message = "
                    Bonjour {$user['full_name']},
                    
                    Vous avez demandé la réinitialisation de votre mot de passe.
                    Cliquez sur le lien ci-dessous pour réinitialiser votre mot de passe :
                    
                    $reset_link
                    
                    Ce lien expire dans 1 heure.
                    
                    Si vous n'avez pas fait cette demande, ignorez cet email.
                ";
                
                // Pour la démo, stocker dans une session
                $_SESSION['demo_reset_link'] = $reset_link;
            } else {
                // Pour la sécurité, on affiche le même message même si l'email n'existe pas
                $success = "Un lien de réinitialisation a été envoyé à votre adresse email.";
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
    <title>Mot de passe oublié - Bénin Talent Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: #125e35;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .forgot-card {
            max-width: 450px;
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="card forgot-card shadow-lg border-0 mx-auto">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <i class="fas fa-key fa-3x text-success mb-3"></i>
                            <h2>Mot de passe oublié ?</h2>
                            <p class="text-muted">
                                Entrez votre email pour recevoir un lien de réinitialisation
                            </p>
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
                                
                                <?php if (isset($_SESSION['demo_reset_link'])): ?>
                                    <hr>
                                    <small class="text-muted d-block mb-2">
                                        <strong>Mode Démo:</strong> Voici votre lien de réinitialisation:
                                    </small>
                                    <div class="input-group input-group-sm">
                                        <input type="text" class="form-control" value="<?php echo $_SESSION['demo_reset_link']; ?>" id="resetLink" readonly>
                                        <button class="btn btn-outline-secondary" onclick="copyLink()">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo escape(generateCsrfToken()); ?>">
                            <div class="mb-4">
                                <label class="form-label">Adresse email</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                    <input type="email" name="email" class="form-control" 
                                           placeholder="votre@email.com" required autofocus
                                           value="<?php echo escape($_POST['email'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="fas fa-paper-plane me-2"></i>Envoyer le lien
                                </button>
                            </div>

                            <div class="text-center">
                                <a href="login.php" class="text-decoration-none">
                                    <i class="fas fa-arrow-left me-2"></i>Retour à la connexion
                                </a>
                            </div>
                        </form>

                        <hr class="my-4">

                        <div class="text-center">
                            <small class="text-muted">
                                Vous n'avez pas de compte ?
                                <a href="register.php">S'inscrire</a>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function copyLink() {
            const link = document.getElementById('resetLink');
            link.select();
            document.execCommand('copy');
            alert('Lien copié !');
        }
    </script>
</body>
</html>