<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isFreelancer()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$freelancer_id = $_SESSION['user_id'];

// Récupérer le profil
$stmt = $conn->prepare("SELECT * FROM freelancer_profiles WHERE user_id = ?");
$stmt->execute([$freelancer_id]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer les réalisations
$stmt = $conn->prepare("
    SELECT * FROM achievements 
    WHERE freelancer_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$profile['id'] ?? 0]);
$achievements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_achievement') {
        $title = sanitize($_POST['title']);
        $description = sanitize($_POST['description']);
        $project_url = sanitize($_POST['project_url']);
        
        // Upload image
        $image = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $image = uploadFile($_FILES['image'], 'achievements');
        }
        
        if ($profile) {
            $stmt = $conn->prepare("
                INSERT INTO achievements (freelancer_id, title, description, image, project_url)
                VALUES (?, ?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$profile['id'], $title, $description, $image, $project_url])) {
                $success = "Réalisation ajoutée avec succès";
                // Recharger
                $stmt = $conn->prepare("SELECT * FROM achievements WHERE freelancer_id = ? ORDER BY created_at DESC");
                $stmt->execute([$profile['id']]);
                $achievements = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        }
    }
    elseif ($action === 'delete_achievement') {
        $achievement_id = $_POST['achievement_id'];
        
        // Récupérer l'image pour la supprimer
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
        
        // Recharger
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
    <title>Mon Portfolio - Bénin Talent Hub</title>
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
                    <h1>Mon Portfolio</h1>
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
                        Vous devez d'abord <a href="profile.php">compléter votre profil</a> pour ajouter des réalisations.
                    </div>
                <?php endif; ?>

                <!-- Portfolio File -->
                <?php if ($profile && $profile['portfolio_file']): ?>
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-file-pdf fa-3x text-danger me-3"></i>
                            <div class="flex-grow-1">
                                <h5 class="mb-1">Portfolio PDF</h5>
                                <p class="text-muted mb-0">Document complet de présentation</p>
                            </div>
                            <a href="../uploads/portfolios/<?php echo $profile['portfolio_file']; ?>" 
                               class="btn btn-outline-primary" download>
                                <i class="fas fa-download me-2"></i>Télécharger
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Achievements Gallery -->
                <?php if (!empty($achievements)): ?>
                    <div class="row g-4">
                        <?php foreach ($achievements as $achievement): ?>
                        <div class="col-lg-4 col-md-6">
                            <div class="card border-0 shadow-sm h-100 hover-lift">
                                <?php if ($achievement['image']): ?>
                                <div class="position-relative">
                                    <img src="../uploads/achievements/<?php echo $achievement['image']; ?>" 
                                         class="card-img-top" alt="<?php echo $achievement['title']; ?>"
                                         style="height: 250px; object-fit: cover; cursor: pointer;"
                                         onclick="showImageModal('<?php echo $achievement['image']; ?>', '<?php echo addslashes($achievement['title']); ?>')">
                                    <div class="position-absolute top-0 end-0 m-2">
                                        <button class="btn btn-sm btn-danger" 
                                                onclick="deleteAchievement(<?php echo $achievement['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo $achievement['title']; ?></h5>
                                    <p class="card-text text-muted"><?php echo $achievement['description']; ?></p>
                                    <?php if ($achievement['project_url']): ?>
                                    <a href="<?php echo $achievement['project_url']; ?>" 
                                       target="_blank" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-external-link-alt me-1"></i>Voir le projet
                                    </a>
                                    <?php endif; ?>
                                </div>
                                <div class="card-footer bg-white border-top-0">
                                    <small class="text-muted">
                                        Ajouté le <?php echo date('d/m/Y', strtotime($achievement['created_at'])); ?>
                                    </small>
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
                            <p class="text-muted">Ajoutez vos meilleurs travaux pour impressionner les clients</p>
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

    <!-- Add Achievement Modal -->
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
                            <input type="text" name="title" class="form-control" required
                                   placeholder="Ex: Site e-commerce pour boutique de vêtements">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description *</label>
                            <textarea name="description" class="form-control" rows="4" required
                                      placeholder="Décrivez le projet, les technologies utilisées, le résultat..."></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Image *</label>
                            <input type="file" name="image" class="form-control" accept="image/*" required>
                            <div class="form-text">Capture d'écran ou photo du projet</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">URL du projet (optionnel)</label>
                            <input type="url" name="project_url" class="form-control"
                                   placeholder="https://exemple.com">
                            <div class="form-text">Lien vers le projet en ligne</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-plus me-2"></i>Ajouter
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Image Modal -->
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