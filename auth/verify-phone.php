<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

$database = new Database();
$conn = $database->getConnection();

$errors = [];
$success = '';

$verificationId = $_SESSION['phone_verification_id'] ?? null;
$sessionVerif = $verificationId ? getPhoneVerificationRecord($conn, $verificationId) : null;

if (!$sessionVerif && isset($_SESSION['phone_verification']) && is_array($_SESSION['phone_verification'])) {
    $sessionVerif = $_SESSION['phone_verification'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'resend') {
        if ($sessionVerif && isset($sessionVerif['user_id']) && isset($sessionVerif['phone'])) {
            list($code, $verification_id) = createPhoneVerificationCode($conn, $sessionVerif['user_id'], $sessionVerif['phone'], 'reverification');
            $_SESSION['phone_verification_id'] = $verification_id;
            sendSmsVerificationCode($sessionVerif['phone'], $code);
            $success = 'Un nouveau code a été envoyé sur votre téléphone.';
            $sessionVerif = getPhoneVerificationRecord($conn, $verification_id);
        } else {
            $errors[] = 'Impossible de renvoyer le code. Veuillez vous reconnecter ou vous réinscrire.';
        }
    } else {
        $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!verifyCsrfToken($token)) {
            $errors[] = 'Jeton CSRF invalide.';
        } else {
            $code = isset($_POST['code']) ? trim($_POST['code']) : '';
            if (empty($code)) {
                $errors[] = 'Veuillez entrer le code de vérification.';
            } elseif (!$sessionVerif) {
                $errors[] = 'Aucune tentative de vérification en cours. Commencez par vous connecter ou vous inscrire.';
            } else {
                if (!empty($sessionVerif['is_used'])) {
                    $errors[] = 'Ce code a déjà été utilisé. Demandez un nouveau code.';
                } elseif (strtotime($sessionVerif['expires_at']) < time()) {
                    $errors[] = 'Le code a expiré. Demandez un nouveau code.';
                } elseif ($code !== $sessionVerif['code']) {
                    incrementPhoneVerificationAttempts($conn, $sessionVerif['id']);
                    $errors[] = 'Code incorrect. Réessayez.';
                } else {
                    try {
                        $stmt = $conn->prepare('UPDATE users SET is_active = 1 WHERE id = ?');
                        $stmt->execute([$sessionVerif['user_id']]);
                        markPhoneVerificationUsed($conn, $sessionVerif['id']);
                        unset($_SESSION['phone_verification_id'], $_SESSION['phone_verification']);
                        redirect('login.php?verified=1');
                    } catch (Exception $e) {
                        $errors[] = 'Erreur serveur lors de l\'activation du compte.';
                    }
                }
            }
        }
    }
}

// Render simple verification page
?><!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vérification du numéro</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <h3>Vérification du numéro</h3>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $err): ?>
                        <div><?php echo escape($err); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo escape($success); ?></div>
            <?php endif; ?>

            <?php if ($sessionVerif): ?>
                <p>Nous avons envoyé un code au numéro: <strong><?php echo escape(formatPhoneDisplay($sessionVerif['phone'])); ?></strong></p>
                <form method="POST" class="mb-3">
                    <input type="hidden" name="csrf_token" value="<?php echo escape(generateCsrfToken()); ?>">
                    <div class="mb-3">
                        <label for="code" class="form-label">Code de vérification</label>
                        <input type="text" name="code" id="code" class="form-control" maxlength="6" required>
                    </div>
                    <button class="btn btn-primary" type="submit">Vérifier</button>
                </form>

                <form method="POST" class="mt-2">
                    <input type="hidden" name="action" value="resend">
                    <input type="hidden" name="csrf_token" value="<?php echo escape(generateCsrfToken()); ?>">
                    <button class="btn btn-link" type="submit">Renvoyer le code</button>
                </form>
            <?php else: ?>
                <div class="alert alert-info">Aucune tentative de vérification détectée. Si vous venez de vous inscrire, retournez à la page d'inscription.</div>
                <a href="register.php" class="btn btn-secondary">S'inscrire</a>
                <a href="login.php" class="btn btn-link">Se connecter</a>
            <?php endif; ?>

        </div>
    </div>
</div>
</body>
</html>
