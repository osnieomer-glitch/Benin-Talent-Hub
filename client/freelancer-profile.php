<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isClient()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();

$freelancer_id = $_GET['id'] ?? 0;

// Récupérer le profil du freelancer
$stmt = $conn->prepare("
    SELECT u.*, fp.bio, fp.hourly_rate, fp.rating, fp.total_projects, fp.skills, fp.portfolio_file,
           c.name as category_name
    FROM users u
    JOIN freelancer_profiles fp ON u.id = fp.user_id
    LEFT JOIN categories c ON fp.category_id = c.id
    WHERE u.id = ? AND u.user_type = 'freelancer'
");
$stmt->execute([$freelancer_id]);
$freelancer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$freelancer) {
    redirect('search-freelancers.php');
}

// Récupérer les sous-catégories
$stmt = $conn->prepare("
    SELECT sc.name 
    FROM freelancer_subcategories fsc
    JOIN subcategories sc ON fsc.subcategory_id = sc.id
    WHERE fsc.freelancer_id = (SELECT id FROM freelancer_profiles WHERE user_id = ?)
");
$stmt->execute([$freelancer_id]);
$subcategories = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Récupérer les réalisations
$stmt = $conn->prepare("
    SELECT * FROM achievements 
    WHERE freelancer_id = (SELECT id FROM freelancer_profiles WHERE user_id = ?)
    ORDER BY created_at DESC
");
$stmt->execute([$freelancer_id]);
$achievements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les services
$stmt = $conn->prepare("
    SELECT s.*, c.name as category_name 
    FROM services s
    JOIN categories c ON s.category_id = c.id
    WHERE s.freelancer_id = ? AND s.status = 'active'
    ORDER BY s.created_at DESC
");
$stmt->execute([$freelancer_id]);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les avis
$stmt = $conn->prepare("
    SELECT r.*, u.full_name, u.profile_photo, p.title as project_title
    FROM reviews r
    JOIN users u ON r.client_id = u.id
    JOIN projects p ON r.project_id = p.id
    WHERE r.freelancer_id = ?
    ORDER BY r.created_at DESC
    LIMIT 10
");
$stmt->execute([$freelancer_id]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $freelancer['full_name']; ?> - Bénin Talent Hub</title>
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
                <!-- Back Button -->
                <div class="mb-3">
                    <a href="search-freelancers.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Retour à la recherche
                    </a>
                </div>

                <!-- Profile Header -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="d-flex align-items-start">
                                    <img src="<?php echo $freelancer['profile_photo'] ? '../uploads/profiles/'.$freelancer['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                         class="rounded-circle me-4" width="120" height="120" alt="">
                                    <div class="flex-grow-1">
                                        <h2 class="mb-2"><?php echo $freelancer['full_name']; ?></h2>
                                        <p class="text-muted mb-2"><?php echo $freelancer['category_name']; ?></p>
                                        
                                        <div class="d-flex align-items-center gap-3 mb-3">
                                            <div class="text-warning fs-5">
                                                <?php 
                                                $rating = $freelancer['rating'] ?? 0;
                                                for ($i = 0; $i < 5; $i++): 
                                                    echo $i < $rating ? '★' : '☆';
                                                endfor;
                                                ?>
                                                <span class="text-muted fs-6">(<?php echo number_format($rating, 1); ?>)</span>
                                            </div>
                                            <span class="badge bg-success">
                                                <i class="fas fa-check-circle me-1"></i>Vérifié
                                            </span>
                                        </div>

                                        <div class="d-flex gap-3 text-muted">
                                            <span><i class="fas fa-project-diagram me-2"></i><?php echo $freelancer['total_projects']; ?> projets complétés</span>
                                            <span><i class="fas fa-envelope me-2"></i><?php echo $freelancer['email']; ?></span>
                                            <?php if ($freelancer['phone']): ?>
                                                <span><i class="fas fa-phone me-2"></i><?php echo formatPhoneDisplay($freelancer['phone']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 text-end">
                                <div class="mb-3">
                                    <small class="text-muted d-block">Tarif horaire</small>
                                    <h3 class="text-success mb-0"><?php echo formatPrice($freelancer['hourly_rate']); ?>/h</h3>
                                </div>
                                <div class="d-grid gap-2">
                                    <a href="messages.php?user=<?php echo $freelancer_id; ?>" class="btn btn-primary btn-lg">
                                        <i class="fas fa-envelope me-2"></i>Contacter
                                    </a>
                                    <button class="btn btn-outline-primary" onclick="inviteToProject(<?php echo $freelancer_id; ?>)">
                                        <i class="fas fa-paper-plane me-2"></i>Inviter à un projet
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <!-- Main Content -->
                    <div class="col-lg-8">
                        <!-- About -->
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">À propos</h5>
                            </div>
                            <div class="card-body">
                                <p class="mb-0" style="white-space: pre-line;"><?php echo $freelancer['bio'] ?? 'Aucune description'; ?></p>
                            </div>
                        </div>

                        <!-- Skills -->
                        <?php if ($freelancer['skills']): ?>
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Compétences</h5>
                            </div>
                            <div class="card-body">
                                <?php 
                                $skills = explode(',', $freelancer['skills']);
                                foreach ($skills as $skill): 
                                ?>
                                    <span class="badge bg-light text-dark me-2 mb-2 p-2"><?php echo trim($skill); ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Portfolio/Achievements -->
                        <?php if (!empty($achievements)): ?>
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Portfolio & Réalisations</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <?php foreach ($achievements as $achievement): ?>
                                    <div class="col-md-6">
                                        <div class="card border h-100">
                                            <?php if ($achievement['image']): ?>
                                            <img src="../uploads/achievements/<?php echo $achievement['image']; ?>" 
                                                 class="card-img-top" alt="<?php echo $achievement['title']; ?>"
                                                 style="height: 200px; object-fit: cover;">
                                            <?php endif; ?>
                                            <div class="card-body">
                                                <h6 class="card-title"><?php echo $achievement['title']; ?></h6>
                                                <p class="card-text text-muted small"><?php echo $achievement['description']; ?></p>
                                                <?php if ($achievement['project_url']): ?>
                                                <a href="<?php echo $achievement['project_url']; ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-external-link-alt me-1"></i>Voir le projet
                                                </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Services -->
                        <?php if (!empty($services)): ?>
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Services proposés</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <?php foreach ($services as $service): ?>
                                    <div class="col-md-6">
                                        <div class="card border h-100">
                                            <?php if ($service['image']): ?>
                                            <img src="../uploads/services/<?php echo $service['image']; ?>" 
                                                 class="card-img-top" alt="<?php echo $service['title']; ?>"
                                                 style="height: 150px; object-fit: cover;">
                                            <?php endif; ?>
                                            <div class="card-body">
                                                <span class="badge bg-secondary mb-2"><?php echo $service['category_name']; ?></span>
                                                <h6 class="card-title"><?php echo $service['title']; ?></h6>
                                                <p class="card-text text-muted small">
                                                    <?php echo substr($service['description'], 0, 80); ?>...
                                                </p>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <strong class="text-success"><?php echo formatPrice($service['price']); ?></strong>
                                                    <small class="text-muted">
                                                        <i class="fas fa-clock me-1"></i>
                                                        <?php echo $service['delivery_time']; ?> jours
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Reviews -->
                        <?php if (!empty($reviews)): ?>
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Avis clients (<?php echo count($reviews); ?>)</h5>
                            </div>
                            <div class="card-body">
                                <?php foreach ($reviews as $review): ?>
                                <div class="d-flex mb-4">
                                    <img src="<?php echo $review['profile_photo'] ? '../uploads/profiles/'.$review['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                         class="rounded-circle me-3" width="50" height="50" alt="">
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <h6 class="mb-0"><?php echo $review['full_name']; ?></h6>
                                                <small class="text-muted"><?php echo $review['project_title']; ?></small>
                                            </div>
                                            <div class="text-warning">
                                                <?php for ($i = 0; $i < 5; $i++): 
                                                    echo $i < $review['rating'] ? '★' : '☆';
                                                endfor; ?>
                                            </div>
                                        </div>
                                        <p class="mb-1"><?php echo $review['comment']; ?></p>
                                        <small class="text-muted"><?php echo timeAgo($review['created_at']); ?></small>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Sidebar -->
                    <div class="col-lg-4">
                        <!-- Stats -->
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Statistiques</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <small class="text-muted d-block">Projets complétés</small>
                                    <h4 class="mb-0"><?php echo $freelancer['total_projects']; ?></h4>
                                </div>
                                <div class="mb-3">
                                    <small class="text-muted d-block">Note moyenne</small>
                                    <h4 class="mb-0"><?php echo number_format($freelancer['rating'], 1); ?> / 5.0</h4>
                                </div>
                                <div>
                                    <small class="text-muted d-block">Membre depuis</small>
                                    <strong><?php echo date('F Y', strtotime($freelancer['created_at'])); ?></strong>
                                </div>
                            </div>
                        </div>

                        <!-- Subcategories -->
                        <?php if (!empty($subcategories)): ?>
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Spécialisations</h5>
                            </div>
                            <div class="card-body">
                                <?php foreach ($subcategories as $sub): ?>
                                    <span class="badge bg-primary me-1 mb-2"><?php echo $sub; ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Portfolio Download -->
                        <?php if ($freelancer['portfolio_file']): ?>
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-body text-center">
                                <i class="fas fa-file-pdf fa-3x text-danger mb-3"></i>
                                <h6>Portfolio disponible</h6>
                                <a href="../uploads/portfolios/<?php echo $freelancer['portfolio_file']; ?>" 
                                   class="btn btn-outline-primary" download>
                                    <i class="fas fa-download me-2"></i>Télécharger le portfolio
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Report -->
                        <div class="card border-0 bg-light">
                            <div class="card-body text-center">
                                <small class="text-muted">Un problème avec ce profil ?</small><br>
                                <a href="#" class="text-danger small">
                                    <i class="fas fa-flag me-1"></i>Signaler
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Invite to Project Modal -->
    <div class="modal fade" id="inviteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Inviter à un projet</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="inviteForm">
                        <input type="hidden" id="invite_freelancer_id" value="<?php echo $freelancer_id; ?>">
                        <div class="mb-3">
                            <label class="form-label">Sélectionner un projet</label>
                            <select class="form-select" id="invite_project_id" required>
                                <option value="">-- Choisir un projet --</option>
                                <?php
                                $stmt = $conn->prepare("SELECT id, title FROM projects WHERE client_id = ? AND status = 'open'");
                                $stmt->execute([$_SESSION['user_id']]);
                                $client_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                foreach ($client_projects as $proj):
                                ?>
                                    <option value="<?php echo $proj['id']; ?>"><?php echo $proj['title']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Message d'invitation</label>
                            <textarea class="form-control" rows="4" id="invite_message" 
                                      placeholder="Expliquez pourquoi vous souhaitez travailler avec ce freelancer..."></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-primary" onclick="sendInvitation()">
                        <i class="fas fa-paper-plane me-2"></i>Envoyer l'invitation
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function inviteToProject(freelancerId) {
            const modal = new bootstrap.Modal(document.getElementById('inviteModal'));
            modal.show();
        }

        function sendInvitation() {
            const freelancerId = document.getElementById('invite_freelancer_id').value;
            const projectId = document.getElementById('invite_project_id').value;
            const message = document.getElementById('invite_message').value;

            if (!projectId) {
                alert('Veuillez sélectionner un projet');
                return;
            }

            fetch('actions/send-invitation.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    freelancer_id: freelancerId,
                    project_id: projectId,
                    message: message
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Invitation envoyée avec succès !');
                    location.reload();
                } else {
                    alert('Erreur: ' + data.message);
                }
            });
        }
    </script>
</body>
</html>