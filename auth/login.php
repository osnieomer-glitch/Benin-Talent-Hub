<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();

// Rediriger si déjà connecté
if (isset($_SESSION['user_id'])) {
    if (!isset($_SESSION['user_type'])) {
        $stmt = $conn->prepare('SELECT user_type FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && !empty($user['user_type'])) {
            $_SESSION['user_type'] = $user['user_type'];
        }
    }

    if (isset($_SESSION['user_type'])) {
        $user_type = $_SESSION['user_type'];
        if ($user_type === 'admin') {
            redirect('../admin/index.php');
        } elseif ($user_type === 'client') {
            redirect('../client/dashboard.php');
        } elseif ($user_type === 'freelancer') {
            redirect('../freelancer/dashboard.php');
        }
    }
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Requête invalide. Veuillez réessayer.';
    } else {
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $remember = isset($_POST['remember']);
        
        if (empty($email) || empty($password)) {
            $error = 'Veuillez remplir tous les champs';
        } else {
            $stmt = $conn->prepare('SELECT * FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                if (!$user['is_active']) {
                    $error = 'Votre compte a été désactivé. Contactez l\'administrateur.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_type'] = $user['user_type'];
                    $_SESSION['user_name'] = $user['full_name'];
                    
                    if ($remember) {
                        $token = bin2hex(random_bytes(32));
                        setSecureCookie('remember_token', $token, time() + (86400 * 30));
                        // Dans un cas réel, stocker le token hashé en base de données
                    }
                    
                    if ($user['user_type'] === 'admin') {
                        redirect('../admin/index.php');
                    } elseif ($user['user_type'] === 'client') {
                        redirect('../client/dashboard.php');
                    } elseif ($user['user_type'] === 'freelancer') {
                        redirect('../freelancer/dashboard.php');
                    }
                }
            } else {
                $error = 'Email ou mot de passe incorrect';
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
    <title>Connexion - Bénin Talent Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #198754 0%, #145e3c 100%);
            min-height: 100vh;
            margin: 0;
            color: #fff;
        }
        .auth-wrapper {
            min-height: 100vh;
        }
        .auth-row {
            min-height: auto;
        }
        .auth-photo-col {
            display: none;
            padding: 0;
        }
        .auth-photo {
            width: 100%;
            height: 100%;
            position: relative;
            overflow: hidden;
        }
        .auth-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .auth-photo-overlay {
            position: absolute;
            inset: 0;
            background: rgba(7, 85, 37, 0.68);
        }
        .auth-form-column {
            padding: 0;
        }
        @media (min-width: 992px) {
            .auth-photo-col {
                display: flex;
                align-items: stretch;
                justify-content: center;
            }
            .auth-photo {
                border-radius: 0;
            }
            .auth-form-column {
                min-height: auto;
                display: flex;
                align-items: center;
            }
        }
        @media (max-width: 991.98px) {
            .auth-wrapper .auth-row {
                min-height: auto;
            }
        }
        .auth-photo-copy {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 2rem;
            color: #fff;
            z-index: 1;
        }
        .auth-photo-copy h2 {
            font-size: clamp(2rem, 3vw, 3rem);
            font-weight: 700;
            margin-bottom: 1rem;
        }
        .auth-photo-copy p {
            max-width: 26rem;
            margin: 0 auto;
            opacity: 0.95;
        }
        .auth-panel {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }
        .auth-panel .card {
            color: #212529;
            background: #fff;
        }
        .login-card {
            width: 100%;
            max-width: 480px;
        }
        .logo {
            font-size: 3rem;
            color: #198754;
        }
        @media (max-width: 991.98px) {
            .auth-panel {
                padding-top: 3rem;
                padding-bottom: 3rem;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid auth-wrapper px-0">
        <div class="row gx-0 auth-row align-items-stretch">
            <div class="col-lg-6 auth-photo-col">
                <div class="auth-photo h-100">
                    <img class="auth-image" src="../images/developpement.png" alt="Développement">
                    <div class="auth-photo-overlay"></div>
                    <div class="auth-photo-copy">
                        <h2>Développement et innovation</h2>
                        <p>Accédez à votre espace de connexion pour gérer vos projets, trouver des talents ou proposer des services.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 col-12 auth-form-column">
                <div class="auth-panel w-100">
                    <div class="card login-card shadow-lg border-0">
                        <div class="card-body p-5">
                            <div class="text-center mb-4">
                                <i class="fas fa-briefcase logo"></i>
                                <h2 class="mt-3 mb-1 text-dark">Bénin Talent Hub</h2>
                                <p class="text-muted">Connectez-vous à votre compte</p>
                            </div>

                            <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($_GET['registered'])): ?>
                            <div class="alert alert-success alert-dismissible fade show">
                                <i class="fas fa-check-circle me-2"></i>Inscription réussie ! Connectez-vous.
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($_GET['verified'])): ?>
                            <div class="alert alert-success alert-dismissible fade show">
                                <i class="fas fa-check-circle me-2"></i>Compte vérifié avec succès !
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST" id="loginForm">
                            <input type="hidden" name="csrf_token" value="<?php echo escape(generateCsrfToken()); ?>">
                            <div class="mb-3">
                                <label class="form-label">Adresse email</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                    <input type="email" name="email" class="form-control" 
                                           placeholder="votre@email.com" required autofocus
                                           value="<?php echo escape($_POST['email'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Mot de passe</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" name="password" id="password" class="form-control" 
                                           placeholder="Votre mot de passe" required>
                                    <button class="btn btn-outline-success" type="button" onclick="togglePassword()">
                                        <i class="fas fa-eye" id="toggleIcon"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="mb-3 d-flex justify-content-between align-items-center">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                                    <label class="form-check-label" for="remember">
                                        Se souvenir de moi
                                    </label>
                                </div>
                                <a href="forgot-password.php" class="text-decoration-none">
                                    Mot de passe oublié ?
                                </a>
                            </div>

                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="fas fa-sign-in-alt me-2"></i>Se connecter
                                </button>
                            </div>

                            <div class="text-center">
                                <p class="text-muted mb-2">Vous n'avez pas de compte ?</p>
                                <div class="d-flex gap-2">
                                    <a href="register.php?type=client" class="btn btn-outline-success flex-fill">
                                        <i class="fas fa-user me-1"></i>Client
                                    </a>
                                    <a href="register.php?type=freelancer" class="btn btn-outline-success flex-fill">
                                        <i class="fas fa-briefcase me-1"></i>Freelancer
                                    </a>
                                </div>
                            </div>
                        </form>

                        <hr class="my-4">

                        <div class="text-center">
                            <a href="../index.php" class="text-decoration-none">
                                <i class="fas fa-arrow-left me-2"></i>Retour à l'accueil
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Demo Credentials 
                <div class="card mt-3 bg-light border-0">
                    <div class="card-body text-center">
                        <small class="text-muted">
                            <strong>Comptes de démonstration:</strong><br>
                            Admin: admin@freelancebenin.com / password<br>
                            Client: client@demo.com / password<br>
                            Freelancer: freelancer@demo.com / password
                        </small>
                    </div>
                </div>-->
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
    </script>
</body>
</html>