<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isFreelancer()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();

$user_id = $_SESSION['user_id'];

// Avis reçus par le freelancer
$receivedStmt = $conn->prepare(
    "SELECT r.*, u.full_name, u.profile_photo, p.title as project_title
     FROM reviews r
     JOIN users u ON r.client_id = u.id
     JOIN projects p ON r.project_id = p.id
     WHERE r.freelancer_id = ?
     ORDER BY r.created_at DESC"
);
$receivedStmt->execute([$user_id]);
$received_reviews = $receivedStmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$total_reviews = count($received_reviews);
$average_rating = 0;
$rating_breakdown = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];

if ($total_reviews > 0) {
    $total_stars = 0;
    foreach ($received_reviews as $review) {
        $total_stars += intval($review['rating']);
        $rating_breakdown[intval($review['rating'])]++;
    }
    $average_rating = round($total_stars / $total_reviews, 1);
}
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
                <div class="mb-4">
                    <h1 class="mb-3">Avis et Évaluations</h1>
                    
                    <!-- Statistiques -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-3">
                            <div class="card shadow-sm border-0">
                                <div class="card-body text-center">
                                    <h2 class="text-success mb-2">
                                        <?php echo number_format($average_rating, 1); ?>/5
                                    </h2>
                                    <div class="mb-2">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= round($average_rating) ? 'text-warning' : 'text-secondary'; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <p class="text-muted mb-0">
                                        <strong><?php echo $total_reviews; ?></strong> avis
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-9">
                            <div class="card shadow-sm border-0">
                                <div class="card-body">
                                    <h5 class="card-title mb-3">Distribution des notes</h5>
                                    <?php for ($star = 5; $star >= 1; $star--): ?>
                                        <div class="d-flex align-items-center mb-2">
                                            <span class="me-2" style="width: 60px; font-size: 0.9rem;">
                                                <?php echo $star; ?> <i class="fas fa-star text-warning"></i>
                                            </span>
                                            <div class="progress flex-grow-1" style="height: 20px;">
                                                <div class="progress-bar bg-warning" style="width: <?php echo $total_reviews > 0 ? ($rating_breakdown[$star] / $total_reviews * 100) : 0; ?>%">
                                                    <?php echo $rating_breakdown[$star]; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Liste des avis -->
                    <?php if (!empty($received_reviews)): ?>
                        <div class="row">
                            <div class="col-lg-8">
                                <?php foreach ($received_reviews as $review): ?>
                                    <div class="card shadow-sm border-0 mb-3">
                                        <div class="card-body">
                                            <div class="d-flex align-items-start mb-3">
                                                <img src="<?php echo $review['profile_photo'] ? '../uploads/profiles/'.$review['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                                     class="rounded-circle me-3" width="60" height="60" alt="">
                                                <div class="flex-grow-1">
                                                    <div class="d-flex justify-content-between align-items-start">
                                                        <div>
                                                            <h5 class="mb-1"><?php echo htmlspecialchars($review['full_name'] ?: 'Client'); ?></h5>
                                                            <p class="text-muted small mb-1">
                                                                <i class="fas fa-briefcase me-1"></i>
                                                                <?php echo htmlspecialchars($review['project_title'] ?: 'Sans titre'); ?>
                                                            </p>
                                                            <p class="text-muted small mb-2">
                                                                <i class="fas fa-calendar me-1"></i>
                                                                <?php echo date('d/m/Y', strtotime($review['created_at'])); ?>
                                                            </p>
                                                            <div class="mb-2">
                                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                                    <i class="fas fa-star <?php echo $i <= intval($review['rating']) ? 'text-warning' : 'text-secondary'; ?>"></i>
                                                                <?php endfor; ?>
                                                                <span class="ms-2 text-success fw-bold">
                                                                    <?php echo intval($review['rating']); ?>/5
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <p class="card-text mb-0">
                                                <?php echo nl2br(htmlspecialchars($review['comment'] ?: 'Pas de commentaire')); ?>
                                            </p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="card shadow-sm border-0">
                            <div class="card-body text-center py-5">
                                <i class="fas fa-star fa-3x text-muted mb-3"></i>
                                <h5>Aucun avis pour le moment</h5>
                                <p class="text-muted">Les avis de vos clients apparaîtront ici une fois les projets terminés.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
