<?php
require_once __DIR__ . '/../config/database.php';

function secureSessionStart() {
    if (session_status() === PHP_SESSION_NONE) {
        $cookieDomain = explode(':', $_SERVER['HTTP_HOST'])[0];
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $_SERVER['SERVER_PORT'] == 443;

        ini_set('session.use_strict_mode', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_samesite', 'Strict');

        session_name('FreelanceBeninSession');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => $cookieDomain,
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Strict'
        ]);

        session_start();
    }
}

function sendSecurityHeaders() {
    if (!headers_sent()) {
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; style-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; font-src 'self' https://cdnjs.cloudflare.com; img-src 'self' data:;");
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
    }
}

secureSessionStart();
sendSecurityHeaders();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function ensureUserTypeLoaded() {
    if (!isset($_SESSION['user_type']) && isset($_SESSION['user_id'])) {
        try {
            $database = new Database();
            $conn = $database->getConnection();
            $stmt = $conn->prepare('SELECT user_type FROM users WHERE id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user && !empty($user['user_type'])) {
                $_SESSION['user_type'] = $user['user_type'];
            }
        } catch (Exception $e) {
            // Si la base de données n'est pas accessible, on ne bloque pas l'exécution.
        }
    }
}

function isAdmin() {
    ensureUserTypeLoaded();
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

function isClient() {
    ensureUserTypeLoaded();
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'client';
}

function isFreelancer() {
    ensureUserTypeLoaded();
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'freelancer';
}

function redirect($url) {
    if (!headers_sent()) {
        header('Location: ' . $url);
    }
    exit();
}

function escape($data) {
    return htmlspecialchars($data, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sanitize($data) {
    return escape(strip_tags(trim($data)));
}

function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken($token) {
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function ensurePhoneVerificationTableExists($conn) {
    $conn->exec("CREATE TABLE IF NOT EXISTS phone_verification_codes (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        phone VARCHAR(20) NOT NULL,
        code VARCHAR(10) NOT NULL,
        purpose ENUM('signup', 'reverification') NOT NULL DEFAULT 'signup',
        attempts INT NOT NULL DEFAULT 0,
        is_used TINYINT(1) NOT NULL DEFAULT 0,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
}

function createPhoneVerificationCode($conn, $user_id, $phone, $purpose = 'signup', $expiresIn = 600) {
    ensurePhoneVerificationTableExists($conn);
    $code = generateVerificationCode(6);
    $expiresAt = date('Y-m-d H:i:s', time() + $expiresIn);
    $formattedPhone = formatPhoneE164($phone);

    $stmt = $conn->prepare(
        'INSERT INTO phone_verification_codes (user_id, phone, code, purpose, expires_at) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$user_id, $formattedPhone, $code, $purpose, $expiresAt]);
    return [$code, $conn->lastInsertId()];
}

function getPhoneVerificationRecord($conn, $verification_id) {
    ensurePhoneVerificationTableExists($conn);
    $stmt = $conn->prepare('SELECT * FROM phone_verification_codes WHERE id = ?');
    $stmt->execute([$verification_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getLatestPhoneVerification($conn, $user_id, $purpose = 'signup') {
    ensurePhoneVerificationTableExists($conn);
    $stmt = $conn->prepare(
        'SELECT * FROM phone_verification_codes WHERE user_id = ? AND purpose = ? AND is_used = 0 ORDER BY created_at DESC LIMIT 1'
    );
    $stmt->execute([$user_id, $purpose]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function markPhoneVerificationUsed($conn, $verification_id) {
    ensurePhoneVerificationTableExists($conn);
    $stmt = $conn->prepare('UPDATE phone_verification_codes SET is_used = 1 WHERE id = ?');
    return $stmt->execute([$verification_id]);
}

function incrementPhoneVerificationAttempts($conn, $verification_id) {
    ensurePhoneVerificationTableExists($conn);
    $stmt = $conn->prepare('UPDATE phone_verification_codes SET attempts = attempts + 1 WHERE id = ?');
    return $stmt->execute([$verification_id]);
}

function setSecureCookie($name, $value, $expire = 0, $path = '/', $domain = '') {
    $cookieDomain = $domain ?: explode(':', $_SERVER['HTTP_HOST'])[0];
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $_SERVER['SERVER_PORT'] == 443;

    setcookie($name, $value, [
        'expires' => $expire,
        'path' => $path,
        'domain' => $cookieDomain,
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
}

function normalizePhone($phone) {
    return preg_replace('/\D/', '', $phone);
}

function formatPhone($phone) {
    $digits = normalizePhone($phone);
    return strlen($digits) === 10 ? $digits : $digits;
}

function formatPhoneE164($phone) {
    $digits = normalizePhone($phone);
    if (strlen($digits) === 10) {
        return '+229' . $digits;
    }
    if (strlen($digits) === 13 && substr($digits, 0, 3) === '229') {
        return '+'.$digits;
    }
    return $phone;
}

function formatPhoneDisplay($phone) {
    return formatPhoneE164($phone);
}

function generateVerificationCode($length = 6) {
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= random_int(0, 9);
    }
    return $code;
}

function sendSmsVerificationCode($phone, $code) {
    $destination = formatPhoneDisplay($phone);
    $message = "Votre code de vérification Bénin Talent Hub est : $code";
    $log = sprintf("[%s] SMS vers %s : %s\n", date('Y-m-d H:i:s'), $destination, $message);
    file_put_contents(__DIR__ . '/../sms-verification.log', $log, FILE_APPEND);
    return true;
}

function isValidPhone($phone) {
    $digits = normalizePhone($phone);
    return $digits === '' || preg_match('/^\d{10}$/', $digits) || preg_match('/^229\d{10}$/', $digits);
}

function uploadFile($file, $directory) {
    $target_dir = "../uploads/" . $directory . "/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $new_filename = bin2hex(random_bytes(16)) . '.' . $file_extension;
    $target_file = $target_dir . $new_filename;

    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx'];
    $allowed_mime_types = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ];

    if (!in_array($file_extension, $allowed_extensions, true)) {
        return false;
    }

    if ($file['size'] > 5000000) {
        return false;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime_type = $finfo->file($file['tmp_name']);
    if (!in_array($mime_type, $allowed_mime_types, true)) {
        return false;
    }

    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return $new_filename;
    }

    return false;
}

function sendNotification($conn, $user_id, $title, $message, $type = 'info') {
    $stmt = $conn->prepare('INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)');
    return $stmt->execute([$user_id, $title, $message, $type]);
}

function getUnreadMessages($conn, $user_id) {
    $stmt = $conn->prepare('SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND is_read = 0');
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'];
}

function checkSubscription($conn, $user_id) {
    $stmt = $conn->prepare('SELECT subscription_type, subscription_end FROM users WHERE id = ?');
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user['subscription_type'] === 'free') {
        return true;
    }

    if ($user['subscription_end'] && strtotime($user['subscription_end']) < time()) {
        $stmt = $conn->prepare("UPDATE users SET subscription_type = 'free', is_active = 0 WHERE id = ?");
        $stmt->execute([$user_id]);
        return false;
    }

    return true;
}

function formatPrice($price) {
    return number_format($price, 0, ',', ' ') . ' FCFA';
}

function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;

    if ($diff < 60) return 'Il y a quelques secondes';
    if ($diff < 3600) return 'Il y a ' . floor($diff/60) . ' minutes';
    if ($diff < 86400) return 'Il y a ' . floor($diff/3600) . ' heures';
    if ($diff < 604800) return 'Il y a ' . floor($diff/86400) . ' jours';

    return date('d/m/Y', $timestamp);
}
?>