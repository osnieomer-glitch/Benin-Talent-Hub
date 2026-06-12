<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$siteRoot = rtrim(dirname(dirname($_SERVER['PHP_SELF'])), '/\\');
$homeUrl = $siteRoot . '/index.php';

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Requête invalide. Veuillez réessayer.';
    } else {
        $password = $_POST['password'];
        
        // Vérifier le mot de passe
        $stmt = $conn->prepare('SELECT password FROM users WHERE id = ?');
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            try {
                // Commencer une transaction
                $conn->beginTransaction();
                
                // Supprimer les fichiers uploadés
                $stmt = $conn->prepare("SELECT profile_photo FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($user_data['profile_photo']) {
                    $file_path = "../uploads/profiles/" . $user_data['profile_photo'];
                    if (file_exists($file_path)) {
                        unlink($file_path);
                    }
                }
                
                // Supprimer l'utilisateur (les autres tables seront supprimées via CASCADE)
                $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                
                // Valider la transaction
                $conn->commit();
                
                // Déconnexion et redirection vers l'accueil
                $_SESSION = [];
                session_destroy();
                redirect($homeUrl);
            } catch (PDOException $e) {
                $conn->rollBack();
                $error = "Erreur lors de la suppression du compte";
            }
        } else {
            $error = "Mot de passe incorrect";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supprimer mon compte - Bénin Talent Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card border-danger shadow-sm">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Supprimer mon compte
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                            </div>
                        <?php endif; ?>

                        <div class="alert alert-danger">
                            <h6><i class="fas fa-exclamation-triangle me-2"></i>ATTENTION !</h6>
                            <p class="mb-0">Cette action est <strong>irréversible</strong>. Toutes vos données seront définitivement supprimées :</p>
                            <ul class="mt-2 mb-0">
                                <li>Votre profil et vos informations personnelles</li>
                                <li>Vos projets et candidatures</li>
                                <li>Vos services et réalisations</li>
                                <li>Vos messages et notifications</li>
                                <li>Votre historique de paiements</li>
                            </ul>
                        </div>

                        <form method="POST" id="deleteForm">
                            <input type="hidden" name="csrf_token" value="<?php echo escape(generateCsrfToken()); ?>">
                            <div class="mb-3">
                                <label class="form-label">Confirmez votre mot de passe</label>
                                <input type="password" name="password" class="form-control" required 
                                       placeholder="Entrez votre mot de passe">
                            </div>

                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="confirm" required>
                                <label class="form-check-label" for="confirm">
                                    Je comprends que cette action est irréversible
                                </label>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-secondary" onclick="history.back()">
                                    Annuler
                                </button>
                                <button type="submit" name="confirm_delete" class="btn btn-danger">
                                    <i class="fas fa-trash me-2"></i>Supprimer définitivement
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('deleteForm').addEventListener('submit', function(e) {
            if (!confirm('Êtes-vous ABSOLUMENT sûr de vouloir supprimer votre compte ?')) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>