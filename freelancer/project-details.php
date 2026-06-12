<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isFreelancer()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$freelancer_id = $_SESSION['user_id'];

$project_id = $_GET['id'] ?? 0;

// Vérifier le profil
$stmt = $conn->prepare("SELECT * FROM freelancer_profiles WHERE user_id = ?");
$stmt->execute([$freelancer_id]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer le projet
$stmt = $conn->prepare("
    SELECT p.*, c.name as category_name, sc.name as subcategory_name,
           u.full_name as client_name, u.email as client_email, u.profile_photo as client_photo,
           u.created_at as client_member_since
    FROM projects p
    JOIN categories c ON p.category_id = c.id
    LEFT JOIN subcategories sc ON p.subcategory_id = sc.id
    JOIN users u ON p.client_id = u.id
    WHERE p.id = ?
");
$stmt->execute([$project_id]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    redirect('projects.php');
}

// Vérifier si déjà postulé
$stmt = $conn->prepare("SELECT * FROM applications WHERE project_id = ? AND freelancer_id = ?");
$stmt->execute([$project_id, $freelancer_id]);
$my_application = $stmt->fetch(PDO::FETCH_ASSOC);

// Nombre de candidatures
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM applications WHERE project_id = ?");
$stmt->execute([$project_id]);
$applications_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Traitement de la candidature
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply'])) {
    if (!$profile) {
        $error = "Vous devez compléter votre profil avant de postuler";
    } elseif ($my_application) {
        $error = "Vous avez déjà postulé à ce projet";
    } else {
        $cover_letter = sanitize($_POST['cover_letter']);
        $proposed_price = $_POST['proposed_price'];
        
        $stmt = $conn->prepare("
            INSERT INTO applications (project_id, freelancer_id, cover_letter, proposed_price, status)
            VALUES (?, ?, ?, ?, 'pending')
        ");
        
        if ($stmt->execute([$project_id, $freelancer_id, $cover_letter, $proposed_price])) {
            // Notifier le client
            sendNotification(
                $conn, 
                $project['client_id'], 
                "Nouvelle candidature", 
                "Vous avez reçu une candidature pour votre projet '{$project['title']}'", 
                "info"
            );
            
            $success = "Candidature envoyée avec succès !";
            
            // Recharger l'application
            $stmt = $conn->prepare("SELECT * FROM applications WHERE project_id = ? AND freelancer_id = ?");
            $stmt->execute([$project_id, $freelancer_id]);
            $my_application = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $error = "Erreur lors de l'envoi de la candidature";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $project['title']; ?> - Bénin Talent Hub</title>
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
                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Back Button -->
                <div class="mb-3">
                    <a href="projects.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Retour aux projets
                    </a>
                </div>

                <div class="row g-4">
                    <!-- Project Details -->
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-body p-4">
                                <!-- Header -->
                                <div class="mb-4">
                                    <h2 class="mb-3"><?php echo $project['title']; ?></h2>
                                    <div class="d-flex gap-2 flex-wrap">
                                        <span class="badge bg-secondary">
                                            <?php echo $project['category_name']; ?>
                                        </span>
                                        <?php if ($project['subcategory_name']): ?>
                                            <span class="badge bg-light text-dark">
                                                <?php echo $project['subcategory_name']; ?>
                                            </span>
                                        <?php endif; ?>
                                        <span class="badge bg-<?php echo $project['status'] === 'open' ? 'success' : 'secondary'; ?>">
                                            <?php echo $project['status'] === 'open' ? 'Ouvert' : 'Fermé'; ?>
                                        </span>
                                        <?php if ($my_application): ?>
                                            <span class="badge bg-info">
                                                <i class="fas fa-check me-1"></i>Vous avez postulé
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Key Info -->
                                <div class="row g-3 mb-4">
                                    <div class="col-md-4">
                                        <div class="border rounded p-3 text-center">
                                            <small class="text-muted d-block mb-1">Budget</small>
                                            <h4 class="text-success mb-0"><?php echo formatPrice($project['budget']); ?></h4>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="border rounded p-3 text-center">
                                            <small class="text-muted d-block mb-1">Date limite</small>
                                            <h5 class="mb-0"><?php echo date('d/m/Y', strtotime($project['deadline'])); ?></h5>
                                            <?php
                                            $days_left = floor((strtotime($project['deadline']) - time()) / (60 * 60 * 24));
                                            if ($days_left > 0):
                                            ?>
                                                <small class="text-muted"><?php echo $days_left; ?> jours restants</small>
                                            <?php elseif ($days_left < 0): ?>
                                                <small class="text-danger">Échue</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="border rounded p-3 text-center">
                                            <small class="text-muted d-block mb-1">Candidatures</small>
                                            <h4 class="mb-0"><?php echo $applications_count; ?></h4>
                                        </div>
                                    </div>
                                </div>

                                <!-- Description -->
                                <div class="mb-4">
                                    <h5 class="mb-3">Description du projet</h5>
                                    <div style="white-space: pre-line;"><?php echo $project['description']; ?></div>
                                </div>

                                <!-- Meta Info -->
                                <div class="border-top pt-3">
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        Publié le <?php echo date('d/m/Y à H:i', strtotime($project['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>

                        <!-- Application Form or Status -->
                        <?php if ($my_application): ?>
                            <!-- My Application Status -->
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0">Ma Candidature</h5>
                                </div>
                                <div class="card-body p-4">
                                    <?php
                                    $status_config = [
                                        'pending' => ['class' => 'warning', 'icon' => 'clock', 'label' => 'En attente', 'message' => 'Votre candidature est en cours d\'examen'],
                                        'accepted' => ['class' => 'success', 'icon' => 'check-circle', 'label' => 'Acceptée', 'message' => 'Félicitations ! Votre candidature a été acceptée'],
                                        'rejected' => ['class' => 'danger', 'icon' => 'times-circle', 'label' => 'Rejetée', 'message' => 'Votre candidature n\'a pas été retenue']
                                    ];
                                    $status = $status_config[$my_application['status']];
                                    ?>
                                    
                                    <div class="alert alert-<?php echo $status['class']; ?> mb-4">
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-<?php echo $status['icon']; ?> fa-2x me-3"></i>
                                            <div>
                                                <strong><?php echo $status['label']; ?></strong><br>
                                                <?php echo $status['message']; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <h6>Votre proposition</h6>
                                        <p class="mb-2"><?php echo nl2br($my_application['cover_letter']); ?></p>
                                        <div class="d-flex gap-3">
                                            <span class="text-muted">
                                                <strong>Prix proposé:</strong> 
                                                <?php echo formatPrice($my_application['proposed_price']); ?>
                                            </span>
                                            <span class="text-muted">
                                                <strong>Postulé le:</strong> 
                                                <?php echo date('d/m/Y', strtotime($my_application['created_at'])); ?>
                                            </span>
                                        </div>
                                    </div>

                                    <?php if ($my_application['status'] === 'accepted'): ?>
                                        <div class="d-grid gap-2">
                                            <a href="messages.php?user=<?php echo $project['client_id']; ?>" 
                                               class="btn btn-success">
                                                <i class="fas fa-comment me-2"></i>Contacter le client
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php elseif (!$profile): ?>
                            <!-- Complete Profile Alert -->
                            <div class="card border-0 shadow-sm border-warning">
                                <div class="card-body text-center p-5">
                                    <i class="fas fa-user-circle fa-4x text-warning mb-3"></i>
                                    <h5>Complétez votre profil pour postuler</h5>
                                    <p class="text-muted">
                                        Vous devez avoir un profil complet pour pouvoir postuler aux projets.
                                    </p>
                                    <a href="profile.php" class="btn btn-warning btn-lg">
                                        <i class="fas fa-user-edit me-2"></i>Compléter mon profil
                                    </a>
                                </div>
                            </div>
                        <?php elseif ($project['status'] === 'open'): ?>
                            <!-- Application Form -->
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0">Postuler à ce projet</h5>
                                </div>
                                <div class="card-body p-4">
                                    <form method="POST">
                                        <div class="mb-4">
                                            <label class="form-label">Lettre de motivation *</label>
                                            <textarea name="cover_letter" class="form-control" rows="8" required 
                                                      placeholder="Expliquez pourquoi vous êtes le meilleur candidat pour ce projet..."></textarea>
                                            <div class="form-text">
                                                Décrivez votre expérience pertinente, votre approche et ce qui vous différencie.
                                            </div>
                                        </div>

                                        <div class="mb-4">
                                            <label class="form-label">Votre prix proposé (FCFA) *</label>
                                            <div class="input-group">
                                                <input type="number" name="proposed_price" class="form-control" 
                                                       min="1000" step="1000" 
                                                       value="<?php echo $project['budget']; ?>" 
                                                       required>
                                                <span class="input-group-text">FCFA</span>
                                            </div>
                                            <div class="form-text">
                                                Budget du projet: <?php echo formatPrice($project['budget']); ?>
                                            </div>
                                        </div>

                                        <?php if ($profile['hourly_rate']): ?>
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i>
                                            Votre tarif horaire: <?php echo formatPrice($profile['hourly_rate']); ?>/h
                                        </div>
                                        <?php endif; ?>

                                        <div class="form-check mb-4">
                                            <input class="form-check-input" type="checkbox" id="terms" required>
                                            <label class="form-check-label" for="terms">
                                                Je m'engage à respecter les conditions et à livrer un travail de qualité
                                            </label>
                                        </div>

                                        <div class="d-grid">
                                            <button type="submit" name="apply" class="btn btn-success btn-lg">
                                                <i class="fas fa-paper-plane me-2"></i>Envoyer ma candidature
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-secondary">
                                <i class="fas fa-lock me-2"></i>
                                Ce projet n'est plus ouvert aux candidatures
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Sidebar -->
                    <div class="col-lg-4">
                        <!-- Client Info -->
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">À propos du client</h5>
                            </div>
                            <div class="card-body text-center">
                                <img src="<?php echo $project['client_photo'] ? '../uploads/profiles/'.$project['client_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                     class="rounded-circle mb-3" width="80" height="80" alt="">
                                <h6><?php echo $project['client_name']; ?></h6>
                                <p class="text-muted small mb-3">
                                    Membre depuis <?php echo date('F Y', strtotime($project['client_member_since'])); ?>
                                </p>
                                <?php if ($my_application && $my_application['status'] !== 'rejected'): ?>
                                    <a href="messages.php?user=<?php echo $project['client_id']; ?>" 
                                       class="btn btn-outline-primary w-100">
                                        <i class="fas fa-envelope me-2"></i>Contacter
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Project Stats -->
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Informations</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <small class="text-muted d-block">Candidatures reçues</small>
                                    <strong><?php echo $applications_count; ?></strong>
                                </div>
                                <div class="mb-3">
                                    <small class="text-muted d-block">Temps restant</small>
                                    <?php
                                    $days_left = floor((strtotime($project['deadline']) - time()) / (60 * 60 * 24));
                                    if ($days_left > 0):
                                    ?>
                                        <strong class="text-success"><?php echo $days_left; ?> jours</strong>
                                    <?php else: ?>
                                        <strong class="text-danger">Échue</strong>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <small class="text-muted d-block">Publié</small>
                                    <strong><?php echo timeAgo($project['created_at']); ?></strong>
                                </div>
                            </div>
                        </div>

                        <!-- Similar Projects -->
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Projets similaires</h5>
                            </div>
                            <div class="card-body p-0">
                                <?php
                                $stmt = $conn->prepare("
                                    SELECT * FROM projects 
                                    WHERE category_id = ? 
                                    AND id != ? 
                                    AND status = 'open'
                                    LIMIT 3
                                ");
                                $stmt->execute([$project['category_id'], $project_id]);
                                $similar = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                
                                if (!empty($similar)):
                                ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($similar as $sim): ?>
                                        <a href="project-details.php?id=<?php echo $sim['id']; ?>" 
                                           class="list-group-item list-group-item-action">
                                            <h6 class="mb-1"><?php echo substr($sim['title'], 0, 50); ?>...</h6>
                                            <div class="d-flex justify-content-between">
                                                <small class="text-success">
                                                    <?php echo formatPrice($sim['budget']); ?>
                                                </small>
                                                <small class="text-muted">
                                                    <?php echo timeAgo($sim['created_at']); ?>
                                                </small>
                                            </div>
                                        </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-3">
                                        <small class="text-muted">Aucun projet similaire</small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation
        document.querySelector('form')?.addEventListener('submit', function(e) {
            const terms = document.getElementById('terms');
            if (terms && !terms.checked) {
                e.preventDefault();
                alert('Vous devez accepter les conditions pour postuler');
                return false;
            }

            const coverLetter = document.querySelector('textarea[name="cover_letter"]')?.value;
            if (coverLetter && coverLetter.length < 50) {
                if (!confirm('Votre lettre de motivation est courte. Voulez-vous continuer ?')) {
                    e.preventDefault();
                    return false;
                }
            }
        });
    </script>
</body>
</html>