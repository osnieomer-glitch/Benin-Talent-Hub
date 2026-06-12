<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
// Firebase verification removed — registration now activates account immediately

// Rediriger si déjà connecté
if (isset($_SESSION['user_id'])) {
    redirect('../index.php');
}

$database = new Database();
$conn = $database->getConnection();

$error = '';
$success = '';

$user_type = $_GET['type'] ?? 'client';

// Valider le type
if (!in_array($user_type, ['client', 'freelancer'])) {
    $user_type = 'client';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Requête invalide. Veuillez réessayer.';
    } else {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $phone_digits = preg_replace('/\D/', '', $phone);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $user_type = $_POST['user_type'];
        $terms = isset($_POST['terms']);
        
        // Validation
        if (empty($full_name) || empty($email) || empty($password) || empty($phone)) {
            $error = 'Veuillez remplir tous les champs obligatoires';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Adresse email invalide";
        } elseif (strlen($phone_digits) !== 10) {
            $error = "Format de téléphone invalide. Utilisez 10 chiffres sans espaces.";
        } elseif (strlen($password) < 8) {
            $error = "Le mot de passe doit contenir au moins 8 caractères";
        } elseif ($password !== $confirm_password) {
            $error = "Les mots de passe ne correspondent pas";
        } elseif (!$terms) {
            $error = "Vous devez accepter les conditions d'utilisation";
        } else {
            // Vérifier si l'email existe déjà
            $stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                $error = 'Cet email est déjà utilisé';
            } else {
                // Vérifier si le téléphone existe déjà
                $formatted_phone = formatPhoneE164($phone);
                $stmt = $conn->prepare('SELECT id FROM users WHERE phone = ?');
                $stmt->execute([$formatted_phone]);
                
                if ($stmt->fetch()) {
                    $error = 'Ce numéro de téléphone est déjà associé à un compte';
                } else {
                    // Créer l'utilisateur
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    $stmt = $conn->prepare(
                        'INSERT INTO users (email, password, user_type, full_name, phone, is_active) VALUES (?, ?, ?, ?, ?, 1)'
                    );
                    
                    if ($stmt->execute([$email, $hashed_password, $user_type, $full_name, $formatted_phone])) {
                        $user_id = $conn->lastInsertId();
                        
                        if ($user_type === 'freelancer') {
                            $stmt = $conn->prepare('INSERT INTO freelancer_profiles (user_id) VALUES (?)');
                            $stmt->execute([$user_id]);
                        }
                        
                        // Activer le compte immédiatement (vérification Firebase retirée)
                        $stmt = $conn->prepare(
                            'INSERT INTO notifications (user_id, title, message, type) VALUES (?, \'Bienvenue !\', ?, \'success\')'
                        );
                        $stmt->execute([$user_id, 'Bienvenue sur Bénin Talent Hub ! Votre compte est actif.']);

                        // Rediriger vers la page de connexion avec message de succès
                        header('Location: login.php?registered=1');
                        exit();
                    } else {
                        $error = 'Erreur lors de la création du compte';
                    }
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
    <title>Inscription - Bénin Talent Hub</title>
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
        .register-card {
            width: 100%;
            max-width: 520px;
        }
        .logo {
            font-size: 3rem;
            color: #198754;
        }
        .password-strength {
            height: 5px;
            margin-top: 5px;
            border-radius: 3px;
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
                    <img class="auth-image" src="../images/traduction.png" alt="Traduction">
                    <div class="auth-photo-overlay"></div>
                    <div class="auth-photo-copy">
                        <h2>Traduction et communication</h2>
                        <p>Créez un compte, trouvez des missions ou des talents dans le secteur de la traduction et des langues.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 col-12 auth-form-column">
                <div class="auth-panel w-100">
                    <div class="card register-card shadow-lg border-0">
                        <div class="card-body p-5">
                            <div class="text-center mb-4">
                            <i class="fas fa-briefcase logo"></i>
                            <h2 class="mt-3 mb-1">Créer un compte</h2>
                            <p class="text-muted">
                                Inscription en tant que 
                                <strong class="text-success">
                                    <?php echo $user_type === 'client' ? 'Client' : 'Freelancer'; ?>
                                </strong>
                            </p>
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <!-- Type Selection -->
                        <div class="text-center mb-4">
                            <div class="btn-group w-100" role="group">
                                <a href="?type=client" class="btn btn-<?php echo $user_type === 'client' ? 'success' : 'outline-success'; ?>">
                                    <i class="fas fa-user me-2"></i>Client
                                </a>
                                <a href="?type=freelancer" class="btn btn-<?php echo $user_type === 'freelancer' ? 'success' : 'outline-success'; ?>">
                                    <i class="fas fa-briefcase me-2"></i>Freelancer
                                </a>
                            </div>
                        </div>

                        <form method="POST" id="registerForm">
                            <input type="hidden" name="csrf_token" value="<?php echo escape(generateCsrfToken()); ?>">
                            <input type="hidden" name="user_type" value="<?php echo escape($user_type); ?>">
                            
                            <div class="mb-3">
                                <label class="form-label">Nom complet *</label>
                                <input type="text" name="full_name" class="form-control" 
                                       placeholder="Votre nom complet" required
                                       value="<?php echo escape($_POST['full_name'] ?? ''); ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Adresse email *</label>
                                <input type="email" name="email" class="form-control" 
                                       placeholder="votre@email.com" required
                                       value="<?php echo escape($_POST['email'] ?? ''); ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Téléphone</label>
                                <div class="input-group">
                                    <span class="input-group-text">+229</span>
                                    <input type="tel" name="phone" class="form-control"
                                           placeholder="XXXXXXXXXX" inputmode="numeric"
                                           pattern="^[0-9]{10}$"
                                           value="<?php echo escape(formatPhone($_POST['phone'] ?? '')); ?>">
                                </div>
                        <!-- <div class="form-text">Format: 10 chiffres avec espaces, ex. 01 23 45 67 89 (optionnel)</div> -->

                            <div class="mb-3">
                                <label class="form-label">Mot de passe *</label>
                                <div class="input-group">
                                    <input type="password" name="password" id="password" class="form-control" 
                                           placeholder="Minimum 8 caractères" required minlength="8">
                                    <button class="btn btn-outline-success" type="button" onclick="togglePassword('password')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="password-strength bg-secondary" id="strength-bar"></div>
                                <small class="text-muted" id="strength-text"></small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Confirmer le mot de passe *</label>
                                <div class="input-group">
                                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" 
                                           placeholder="Retapez votre mot de passe" required>
                                    <button class="btn btn-outline-success" type="button" onclick="togglePassword('confirm_password')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="terms" id="terms" required>
                                    <label class="form-check-label" for="terms">
                                        J'accepte les <a href="../terms.php" target="_blank">conditions d'utilisation</a> 
                                        et la <a href="../privacy.php" target="_blank">politique de confidentialité</a>
                                    </label>
                                </div>
                            </div>

                            <?php if ($user_type === 'freelancer'): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <small>Après inscription, vous devrez compléter votre profil professionnel pour postuler aux projets.</small>
                            </div>
                            <?php endif; ?>

                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-<?php echo $user_type === 'client' ? 'primary' : 'success'; ?> btn-lg">
                                    <i class="fas fa-user-plus me-2"></i>Créer mon compte
                                </button>
                            </div>

                            <div class="text-center">
                                <p class="text-muted">
                                    Vous avez déjà un compte ? 
                                    <a href="login.php" class="text-decoration-none">Se connecter</a>
                                </p>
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
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = event.target;
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        const phoneField = document.querySelector('input[name="phone"]');
        if (phoneField) {
            phoneField.addEventListener('input', function(e) {
                let digits = this.value.replace(/\D/g, '').slice(0, 10);
                this.value = digits.replace(/(\d{2})(?=\d)/g, '$1 ').trim();
            });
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
                text.textContent = 'Faible';
                text.className = 'text-danger small';
            } else if (strength <= 3) {
                bar.className = 'password-strength bg-warning';
                text.textContent = 'Moyen';
                text.className = 'text-warning small';
            } else {
                bar.className = 'password-strength bg-success';
                text.textContent = 'Fort';
                text.className = 'text-success small';
            }
        });

        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            
            if (password !== confirm) {
                e.preventDefault();
                alert('Les mots de passe ne correspondent pas');
                return false;
            }
        });
    </script>
</body>
</html>