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

$settings = $_SESSION['admin_settings'] ?? [
    'site_name' => 'Bénin Talent Hub',
    'support_email' => 'contact@freelancebenin.com',
    'maintenance_mode' => 'off'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $settings['site_name'] = trim($_POST['site_name'] ?? $settings['site_name']);
    $settings['support_email'] = trim($_POST['support_email'] ?? $settings['support_email']);
    $settings['maintenance_mode'] = ($_POST['maintenance_mode'] ?? 'off') === 'on' ? 'on' : 'off';

    $_SESSION['admin_settings'] = $settings;
    $success = 'Paramètres enregistrés avec succès.';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paramètres - Admin</title>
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
                    <h1>Paramètres</h1>
                </div>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <form method="POST" class="row g-4">
                            <div class="col-lg-6">
                                <label class="form-label">Nom du site</label>
                                <input type="text" name="site_name" class="form-control" value="<?php echo htmlspecialchars($settings['site_name']); ?>">
                            </div>
                            <div class="col-lg-6">
                                <label class="form-label">Email de support</label>
                                <input type="email" name="support_email" class="form-control" value="<?php echo htmlspecialchars($settings['support_email']); ?>">
                            </div>
                            <div class="col-lg-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="maintenance_mode" name="maintenance_mode" <?php echo $settings['maintenance_mode'] === 'on' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="maintenance_mode">Mode maintenance</label>
                                </div>
                            </div>
                            <div class="col-lg-12">
                                <button class="btn btn-primary"><i class="fas fa-save me-2"></i>Enregistrer</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm border-0 mt-4">
                    <div class="card-header bg-white">
                        <h5>Informations</h5>
                    </div>
                    <div class="card-body">
                        <p>Ces paramètres sont actuellement stockés en session pour l'administration. Pour une application en production, enregistrez-les dans une table dédiée ou un fichier de configuration.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
