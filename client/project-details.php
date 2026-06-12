<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isClient()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$client_id = $_SESSION['user_id'];

$project_id = $_GET['id'] ?? 0;

// Récupérer les détails du projet
$stmt = $conn->prepare("
    SELECT p.*, c.name as category_name, sc.name as subcategory_name
    FROM projects p
    JOIN categories c ON p.category_id = c.id
    LEFT JOIN subcategories sc ON p.subcategory_id = sc.id
    WHERE p.id = ? AND p.client_id = ?
");
$stmt->execute([$project_id, $client_id]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    redirect('my-projects.php');
}

// Récupérer les candidatures
$stmt = $conn->prepare("
    SELECT a.*, u.full_name, u.email, u.phone, u.profile_photo,
           fp.bio, fp.hourly_rate, fp.rating, fp.total_projects as freelancer_projects
    FROM applications a
    JOIN users u ON a.freelancer_id = u.id
    LEFT JOIN freelancer_profiles fp ON u.id = fp.user_id
    WHERE a.project_id = ?
    ORDER BY 
        CASE a.status 
            WHEN 'pending' THEN 1 
            WHEN 'accepted' THEN 2 
            WHEN 'rejected' THEN 3 
        END,
        a.created_at DESC
");
$stmt->execute([$project_id]);
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'accept_application') {
        $application_id = $_POST['application_id'];
        
        // Accepter la candidature
        $stmt = $conn->prepare("UPDATE applications SET status = 'accepted' WHERE id = ?");
        $stmt->execute([$application_id]);
        
        // Mettre le projet en cours
        $stmt = $conn->prepare("UPDATE projects SET status = 'in_progress' WHERE id = ?");
        $stmt->execute([$project_id]);
        
        // Récupérer l'ID du freelancer
        $stmt = $conn->prepare("SELECT freelancer_id FROM applications WHERE id = ?");
        $stmt->execute([$application_id]);
        $freelancer_id = $stmt->fetch(PDO::FETCH_ASSOC)['freelancer_id'];
        
        // Notifier le freelancer
        sendNotification($conn, $freelancer_id, "Candidature acceptée", "Votre candidature pour le projet '{$project['title']}' a été acceptée !", "success");
        
        $success = "Candidature acceptée avec succès";
        
    } elseif ($action === 'reject_application') {
        $application_id = $_POST['application_id'];
        
        $stmt = $conn->prepare("UPDATE applications SET status = 'rejected' WHERE id = ?");
        $stmt->execute([$application_id]);
        
        // Récupérer l'ID du freelancer
        $stmt = $conn->prepare("SELECT freelancer_id FROM applications WHERE id = ?");
        $stmt->execute([$application_id]);
        $freelancer_id = $stmt->fetch(PDO::FETCH_ASSOC)['freelancer_id'];
        
        sendNotification($conn, $freelancer_id, "Candidature rejetée", "Votre candidature pour le projet '{$project['title']}' n'a pas été retenue.", "info");
        
        $success = "Candidature rejetée";
        
    } elseif ($action === 'complete_project') {
        $stmt = $conn->prepare("UPDATE projects SET status = 'completed' WHERE id = ?");
        $stmt->execute([$project_id]);
        $success = "Projet marqué comme complété";
        
    } elseif ($action === 'cancel_project') {
        $stmt = $conn->prepare("UPDATE projects SET status = 'cancelled' WHERE id = ?");
        $stmt->execute([$project_id]);
        $success = "Projet annulé";
    }
    
    // Recharger la page pour afficher les changements
    header("Location: project-details.php?id=" . $project_id);
    exit();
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

                <!-- Back Button -->
                <div class="mb-3">
                    <a href="my-projects.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Retour à mes projets
                    </a>
                </div>

                <div class="row g-4">
                    <!-- Project Details -->
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between align-items-start mb-4">
                                    <div>
                                        <h2 class="mb-2"><?php echo $project['title']; ?></h2>
                                        <div class="d-flex gap-2">
                                            <span class="badge bg-secondary"><?php echo $project['category_name']; ?></span>
                                            <?php if ($project['subcategory_name']): ?>
                                                <span class="badge bg-light text-dark"><?php echo $project['subcategory_name']; ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php
                                    $status_config = [
                                        'open' => ['class' => 'primary', 'label' => 'Ouvert'],
                                        'in_progress' => ['class' => 'warning', 'label' => 'En cours'],
                                        'completed' => ['class' => 'success', 'label' => 'Complété'],
                                        'cancelled' => ['class' => 'danger', 'label' => 'Annulé']
                                    ];
                                    $status = $status_config[$project['status']];
                                    ?>
                                    <span class="badge bg-<?php echo $status['class']; ?> fs-6">
                                        <?php echo $status['label']; ?>
                                    </span>
                                </div>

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
                                            <h4 class="mb-0"><?php echo count($applications); ?></h4>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <h5 class="mb-3">Description du projet</h5>
                                    <p class="text-muted" style="white-space: pre-line;"><?php echo $project['description']; ?></p>
                                </div>

                                <div class="mb-4">
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        Publié le <?php echo date('d/m/Y à H:i', strtotime($project['created_at'])); ?>
                                    </small>
                                </div>

                                <!-- Actions -->
                                <?php if ($project['status'] === 'open'): ?>
                                <div class="d-flex gap-2">
                                    <a href="edit-project.php?id=<?php echo $project['id']; ?>" class="btn btn-outline-primary">
                                        <i class="fas fa-edit me-2"></i>Modifier
                                    </a>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Annuler ce projet ?')">
                                        <input type="hidden" name="action" value="cancel_project">
                                        <button type="submit" class="btn btn-outline-danger">
                                            <i class="fas fa-times me-2"></i>Annuler le projet
                                        </button>
                                    </form>
                                </div>
                                <?php elseif ($project['status'] === 'in_progress'): ?>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Marquer ce projet comme complété ?')">
                                    <input type="hidden" name="action" value="complete_project">
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-check me-2"></i>Marquer comme complété
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Applications -->
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">
                                    Candidatures (<?php echo count($applications); ?>)
                                </h5>
                            </div>
                            <div class="card-body p-0">
                                <?php if (!empty($applications)): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($applications as $app): ?>
                                        <div class="list-group-item p-4">
                                            <div class="row">
                                                <div class="col-md-8">
                                                    <div class="d-flex align-items-start mb-3">
                                                        <img src="<?php echo $app['profile_photo'] ? '../uploads/profiles/'.$app['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                                             class="rounded-circle me-3" width="60" height="60" alt="">
                                                        <div class="flex-grow-1">
                                                            <div class="d-flex justify-content-between align-items-start">
                                                                <div>
                                                                    <h5 class="mb-1">
                                                                        <a href="freelancer-profile.php?id=<?php echo $app['freelancer_id']; ?>" 
                                                                           class="text-decoration-none">
                                                                            <?php echo $app['full_name']; ?>
                                                                        </a>
                                                                    </h5>
                                                                    <div class="text-warning mb-2">
                                                                        <?php 
                                                                        $rating = $app['rating'] ?? 0;
                                                                        for ($i = 0; $i < 5; $i++): 
                                                                            echo $i < $rating ? '★' : '☆';
                                                                        endfor;
                                                                        ?>
                                                                        <small class="text-muted ms-1">(<?php echo $app['freelancer_projects'] ?? 0; ?> projets)</small>
                                                                    </div>
                                                                </div>
                                                                <?php
                                                                $app_status_config = [
                                                                    'pending' => ['class' => 'warning', 'label' => 'En attente'],
                                                                    'accepted' => ['class' => 'success', 'label' => 'Acceptée'],
                                                                    'rejected' => ['class' => 'secondary', 'label' => 'Rejetée']
                                                                ];
                                                                $app_status = $app_status_config[$app['status']];
                                                                ?>
                                                                <span class="badge bg-<?php echo $app_status['class']; ?>">
                                                                    <?php echo $app_status['label']; ?>
                                                                </span>
                                                            </div>
                                                            <?php if ($app['bio']): ?>
                                                                <p class="text-muted small mb-2">
                                                                    <?php echo substr($app['bio'], 0, 100); ?>...
                                                                </p>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>

                                                    <div class="mb-3">
                                                        <h6>Lettre de motivation</h6>
                                                        <p class="text-muted"><?php echo $app['cover_letter']; ?></p>
                                                    </div>

                                                    <div class="d-flex gap-3 small text-muted">
                                                        <span>
                                                            <i class="fas fa-envelope me-1"></i>
                                                            <?php echo $app['email']; ?>
                                                        </span>
                                                        <?php if ($app['phone']): ?>
                                                        <span>
                                                            <i class="fas fa-phone me-1"></i>
                                                            <?php echo formatPhoneDisplay($app['phone']); ?>
                                                        </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>

                                                <div class="col-md-4 text-end">
                                                    <div class="mb-3">
                                                        <small class="text-muted d-block">Prix proposé</small>
                                                        <h4 class="text-success"><?php echo formatPrice($app['proposed_price']); ?></h4>
                                                    </div>

                                                    <div class="mb-3">
                                                        <small class="text-muted">
                                                            Candidature le <?php echo date('d/m/Y', strtotime($app['created_at'])); ?>
                                                        </small>
                                                    </div>

                                                    <?php if ($app['status'] === 'pending' && $project['status'] === 'open'): ?>
                                                    <div class="d-grid gap-2">
                                                        <a href="freelancer-profile.php?id=<?php echo $app['freelancer_id']; ?>" 
                                                           class="btn btn-outline-primary btn-sm">
                                                            <i class="fas fa-user me-1"></i>Voir profil
                                                        </a>
                                                        <form method="POST" onsubmit="return confirm('Accepter cette candidature ?')">
                                                            <input type="hidden" name="action" value="accept_application">
                                                            <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                                            <button type="submit" class="btn btn-success btn-sm w-100">
                                                                <i class="fas fa-check me-1"></i>Accepter
                                                            </button>
                                                        </form>
                                                        <form method="POST" onsubmit="return confirm('Rejeter cette candidature ?')">
                                                            <input type="hidden" name="action" value="reject_application">
                                                            <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                                            <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                                                <i class="fas fa-times me-1"></i>Refuser
                                                            </button>
                                                        </form>
                                                        <a href="messages.php?user=<?php echo $app['freelancer_id']; ?>" 
                                                           class="btn btn-outline-secondary btn-sm">
                                                            <i class="fas fa-comment me-1"></i>Contacter
                                                        </a>
                                                    </div>
                                                    <?php elseif ($app['status'] === 'accepted'): ?>
                                                    <div class="d-grid gap-2">
                                                        <a href="messages.php?user=<?php echo $app['freelancer_id']; ?>" 
                                                           class="btn btn-primary btn-sm">
                                                            <i class="fas fa-comment me-1"></i>Discuter
                                                        </a>
                                                        <a href="payment.php?project=<?php echo $project_id; ?>&freelancer=<?php echo $app['freelancer_id']; ?>" 
                                                           class="btn btn-success btn-sm">
                                                            <i class="fas fa-money-bill-wave me-1"></i>Payer
                                                        </a>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">Aucune candidature pour le moment</p>
                                        <small class="text-muted">Les freelancers vont bientôt postuler à votre projet</small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar -->
                    <div class="col-lg-4">
                        <!-- Quick Actions -->
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Actions rapides</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <?php if ($project['status'] === 'open'): ?>
                                    <a href="edit-project.php?id=<?php echo $project['id']; ?>" class="btn btn-outline-primary">
                                        <i class="fas fa-edit me-2"></i>Modifier le projet
                                    </a>
                                    <?php endif; ?>
                                    
                                    <button class="btn btn-outline-secondary" onclick="shareProject()">
                                        <i class="fas fa-share-alt me-2"></i>Partager
                                    </button>
                                    
                                    <a href="my-projects.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-list me-2"></i>Tous mes projets
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Project Stats -->
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Statistiques</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $pending = count(array_filter($applications, fn($a) => $a['status'] === 'pending'));
                                $accepted = count(array_filter($applications, fn($a) => $a['status'] === 'accepted'));
                                $rejected = count(array_filter($applications, fn($a) => $a['status'] === 'rejected'));
                                ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <small>Candidatures en attente</small>
                                        <strong class="text-warning"><?php echo $pending; ?></strong>
                                    </div>
                                    <div class="progress" style="height: 5px;">
                                        <div class="progress-bar bg-warning" style="width: <?php echo count($applications) > 0 ? ($pending / count($applications) * 100) : 0; ?>%"></div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <small>Candidatures acceptées</small>
                                        <strong class="text-success"><?php echo $accepted; ?></strong>
                                    </div>
                                    <div class="progress" style="height: 5px;">
                                        <div class="progress-bar bg-success" style="width: <?php echo count($applications) > 0 ? ($accepted / count($applications) * 100) : 0; ?>%"></div>
                                    </div>
                                </div>
                                <div class="mb-0">
                                    <div class="d-flex justify-content-between mb-1">
                                        <small>Candidatures rejetées</small>
                                        <strong class="text-secondary"><?php echo $rejected; ?></strong>
                                    </div>
                                    <div class="progress" style="height: 5px;">
                                        <div class="progress-bar bg-secondary" style="width: <?php echo count($applications) > 0 ? ($rejected / count($applications) * 100) : 0; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tips -->
                        <div class="card border-0 shadow-sm bg-light">
                            <div class="card-body">
                                <h6 class="mb-3">
                                    <i class="fas fa-lightbulb text-warning me-2"></i>
                                    Conseils
                                </h6>
                                <ul class="small mb-0">
                                    <li class="mb-2">Examinez attentivement chaque candidature</li>
                                    <li class="mb-2">Vérifiez le profil et les réalisations du freelancer</li>
                                    <li class="mb-2">Communiquez clairement vos attentes</li>
                                    <li class="mb-2">Définissez des jalons de paiement</li>
                                    <li class="mb-0">Laissez un avis après le projet</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function shareProject() {
            const url = window.location.href;
            if (navigator.share) {
                navigator.share({
                    title: '<?php echo addslashes($project['title']); ?>',
                    text: 'Découvrez ce projet sur Bénin Talent Hub',
                    url: url
                });
            } else {
                navigator.clipboard.writeText(url);
                alert('Lien copié dans le presse-papiers !');
            }
        }
    </script>
</body>
</html>