<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isFreelancer()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$freelancer_id = $_SESSION['user_id'];

// Récupérer le profil freelancer
$stmt = $conn->prepare("SELECT * FROM freelancer_profiles WHERE user_id = ?");
$stmt->execute([$freelancer_id]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer les réalisations
$stmt = $conn->prepare("SELECT * FROM achievements WHERE freelancer_id = ? ORDER BY created_at DESC");
$stmt->execute([$profile['id'] ?? 0]);
$achievements = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_achievement' && $profile) {
        $title = sanitize($_POST['title']);
        $description = sanitize($_POST['description']);
        $project_url = sanitize($_POST['project_url']);

        $image = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $image = uploadFile($_FILES['image'], 'achievements');
        }

        $stmt = $conn->prepare("INSERT INTO achievements (freelancer_id, title, description, image, project_url) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$profile['id'], $title, $description, $image, $project_url])) {
            $success = "Réalisation ajoutée avec succès";
            $stmt = $conn->prepare("SELECT * FROM achievements WHERE freelancer_id = ? ORDER BY created_at DESC");
            $stmt->execute([$profile['id']]);
            $achievements = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
    elseif ($action === 'delete_achievement' && $profile) {
        $achievement_id = $_POST['achievement_id'];

        $stmt = $conn->prepare("SELECT image FROM achievements WHERE id = ? AND freelancer_id = ?");
        $stmt->execute([$achievement_id, $profile['id']]);
        $achievement = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($achievement && $achievement['image']) {
            $file_path = "../uploads/achievements/" . $achievement['image'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }

        $stmt = $conn->prepare("DELETE FROM achievements WHERE id = ? AND freelancer_id = ?");
        $stmt->execute([$achievement_id, $profile['id']]);
        $success = "Réalisation supprimée";

        $stmt = $conn->prepare("SELECT * FROM achievements WHERE freelancer_id = ? ORDER BY created_at DESC");
        $stmt->execute([$profile['id']]);
        $achievements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Réalisations - Bénin Talent Hub</title>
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
                        <h1>Mes Réalisations</h1>
                        <p class="text-muted mb-0">Présentez vos meilleurs projets et succès aux clients.</p>
                    </div>
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addAchievementModal">
                        <i class="fas fa-plus me-2"></i>Ajouter une réalisation
                    </button>
                </div>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (!$profile): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Vous devez d'abord <a href="profile.php">compléter votre profil</a> pour gérer vos réalisations.
                    </div>
                <?php endif; ?>

                <?php if (!empty($achievements)): ?>
                    <div class="row g-4">
                        <?php foreach ($achievements as $achievement): ?>
                        <div class="col-lg-4 col-md-6">
                            <div class="card border-0 shadow-sm h-100">
                                <?php if ($achievement['image']): ?>
                                <div class="position-relative">
                                    <img src="../uploads/achievements/<?php echo $achievement['image']; ?>" 
                                         class="card-img-top" alt="<?php echo htmlspecialchars($achievement['title']); ?>"
                                         style="height: 250px; object-fit: cover; cursor: pointer;"
                                         onclick="showImageModal('<?php echo $achievement['image']; ?>', '<?php echo addslashes(htmlspecialchars($achievement['title'])); ?>')">
                                    <div class="position-absolute top-0 end-0 m-2">
                                        <button type="button" class="btn btn-sm btn-danger" onclick="deleteAchievement(<?php echo $achievement['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($achievement['title']); ?></h5>
                                    <p class="card-text text-muted"><?php echo nl2br(htmlspecialchars($achievement['description'])); ?></p>
                                    <?php if ($achievement['project_url']): ?>
                                    <a href="<?php echo htmlspecialchars($achievement['project_url']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-external-link-alt me-1"></i>Voir le projet
                                    </a>
                                    <?php endif; ?>
                                </div>
                                <div class="card-footer bg-white border-top-0">
                                    <small class="text-muted">Ajouté le <?php echo date('d/m/Y', strtotime($achievement['created_at'])); ?></small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-folder-open fa-4x text-muted mb-3"></i>
                            <h5>Aucune réalisation</h5>
                            <p class="text-muted">Ajoutez vos meilleurs travaux pour rendre votre profil plus attractif.</p>
                            <?php if ($profile): ?>
                            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addAchievementModal">
                                <i class="fas fa-plus me-2"></i>Ajouter ma première réalisation
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addAchievementModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ajouter une réalisation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_achievement">

                        <div class="mb-3">
                            <label class="form-label">Titre *</label>
                            <input type="text" name="title" class="form-control" required placeholder="Ex: Site e-commerce pour boutique de vêtements">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description *</label>
                            <textarea name="description" class="form-control" rows="4" required placeholder="Décrivez le projet, les technologies utilisées et les résultats"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Image *</label>
                            <input type="file" name="image" class="form-control" accept="image/*" required>
                            <div class="form-text">Capture d'écran ou photo du projet</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">URL du projet (optionnel)</label>
                            <input type="url" name="project_url" class="form-control" placeholder="https://exemple.com">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-success"><i class="fas fa-plus me-2"></i>Ajouter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="imageModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="imageModalTitle"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-0">
                    <img id="imageModalImg" src="" class="img-fluid" alt="">
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showImageModal(image, title) {
            document.getElementById('imageModalImg').src = '../uploads/achievements/' + image;
            document.getElementById('imageModalTitle').textContent = title;
            new bootstrap.Modal(document.getElementById('imageModal')).show();
        }

        function deleteAchievement(id) {
            if (confirm('Supprimer cette réalisation ?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_achievement">
                    <input type="hidden" name="achievement_id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
