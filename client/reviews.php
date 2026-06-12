<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isClient()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();

$user_id = $_SESSION['user_id'];
$tab = $_GET['tab'] ?? 'received';

// Avis reçus par le client (de la part des freelancers)
$receivedStmt = $conn->prepare(
    "SELECT r.*, u.full_name, u.profile_photo, p.title as project_title
     FROM reviews r
     JOIN users u ON r.freelancer_id = u.id
     JOIN projects p ON r.project_id = p.id
     WHERE p.client_id = ?
     ORDER BY r.created_at DESC"
);
$receivedStmt->execute([$user_id]);
$received_reviews = $receivedStmt->fetchAll(PDO::FETCH_ASSOC);

// Avis laissés par le client (pour les freelancers)
$givenStmt = $conn->prepare(
    "SELECT r.*, u.full_name, u.profile_photo, p.title as project_title
     FROM reviews r
     JOIN users u ON r.freelancer_id = u.id
     JOIN projects p ON r.project_id = p.id
     WHERE r.client_id = ?
     ORDER BY r.created_at DESC"
);
$givenStmt->execute([$user_id]);
$given_reviews = $givenStmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$statsStmt = $conn->prepare(
    "SELECT COUNT(*) as total, AVG(r.rating) as avg_rating
     FROM reviews r
     JOIN projects p ON r.project_id = p.id
     WHERE p.client_id = ?"
);
$statsStmt->execute([$user_id]);
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avis - Bénin Talent Hub</title>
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
                <div class="row mb-4">
                    <div class="col">
                        <h1 class="mb-0">Avis</h1>
                        <p class="text-muted">Gérez les avis que vous recevez</p>
                    </div>
                </div>

                <!-- Statistiques -->
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <h6 class="text-muted mb-2">Avis reçus</h6>
                                <h3 class="mb-0"><?php echo count($received_reviews); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <h6 class="text-muted mb-2">Note moyenne</h6>
                                <h3 class="mb-0">
                                    <?php 
                                    $avg = $stats['avg_rating'] ?? 0;
                                    echo number_format($avg, 1);
                                    ?>
                                    <small class="text-warning">
                                        <?php 
                                        for ($i = 0; $i < 5; $i++): 
                                            echo $i < round($avg) ? '★' : '☆';
                                        endfor;
                                        ?>
                                    </small>
                                </h3>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabs -->
                <ul class="nav nav-tabs mb-4" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?php echo $tab === 'received' ? 'active' : ''; ?>" 
                                id="received-tab" data-bs-toggle="tab" data-bs-target="#received" type="button" role="tab">
                            <i class="fas fa-inbox me-2"></i>Avis reçus (<?php echo count($received_reviews); ?>)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?php echo $tab === 'given' ? 'active' : ''; ?>" 
                                id="given-tab" data-bs-toggle="tab" data-bs-target="#given" type="button" role="tab">
                            <i class="fas fa-send me-2"></i>Avis laissés (<?php echo count($given_reviews); ?>)
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- Avis reçus -->
                    <div class="tab-pane fade <?php echo $tab === 'received' ? 'show active' : ''; ?>" id="received" role="tabpanel">
                        <?php if (!empty($received_reviews)): ?>
                            <div class="row g-3">
                                <?php foreach ($received_reviews as $review): ?>
                                    <div class="col-lg-6">
                                        <div class="card border-0 shadow-sm h-100">
                                            <div class="card-body">
                                                <div class="d-flex align-items-start mb-3">
                                                    <img src="<?php echo $review['profile_photo'] ? '../uploads/profiles/'.$review['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                                         class="rounded-circle me-3" width="60" height="60" alt="">
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-1"><?php echo htmlspecialchars($review['full_name']); ?></h6>
                                                        <small class="text-muted"><?php echo htmlspecialchars($review['project_title']); ?></small>
                                                        <div class="text-warning mt-1">
                                                            <?php for ($i = 0; $i < 5; $i++): ?>
                                                                <?php echo $i < $review['rating'] ? '★' : '☆'; ?>
                                                            <?php endfor; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <p class="mb-2"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar me-1"></i><?php echo date('d/m/Y', strtotime($review['created_at'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info text-center py-5">
                                <i class="fas fa-star fa-3x mb-3 d-block"></i>
                                <p>Vous n'avez pas encore reçu d'avis.</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Avis laissés -->
                    <div class="tab-pane fade <?php echo $tab === 'given' ? 'show active' : ''; ?>" id="given" role="tabpanel">
                        <?php if (!empty($given_reviews)): ?>
                            <div class="row g-3">
                                <?php foreach ($given_reviews as $review): ?>
                                    <div class="col-lg-6">
                                        <div class="card border-0 shadow-sm h-100">
                                            <div class="card-body">
                                                <div class="d-flex align-items-start mb-3">
                                                    <img src="<?php echo $review['profile_photo'] ? '../uploads/profiles/'.$review['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                                         class="rounded-circle me-3" width="60" height="60" alt="">
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-1"><?php echo htmlspecialchars($review['full_name']); ?></h6>
                                                        <small class="text-muted"><?php echo htmlspecialchars($review['project_title']); ?></small>
                                                        <div class="text-warning mt-1">
                                                            <?php for ($i = 0; $i < 5; $i++): ?>
                                                                <?php echo $i < $review['rating'] ? '★' : '☆'; ?>
                                                            <?php endfor; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <p class="mb-2"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar me-1"></i><?php echo date('d/m/Y', strtotime($review['created_at'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info text-center py-5">
                                <i class="fas fa-star fa-3x mb-3 d-block"></i>
                                <p>Vous n'avez pas encore laissé d'avis.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
