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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $review_id = $_POST['review_id'] ?? 0;
    if (!empty($review_id)) {
        $stmt = $conn->prepare("DELETE FROM reviews WHERE id = ?");
        $stmt->execute([$review_id]);
        $success = 'Avis supprimé avec succès.';
    }
}

$stmt = $conn->query(
    "SELECT r.*, c.full_name AS client_name, f.full_name AS freelancer_name, p.title AS project_title
     FROM reviews r
     LEFT JOIN users c ON r.client_id = c.id
     LEFT JOIN users f ON r.freelancer_id = f.id
     LEFT JOIN projects p ON r.project_id = p.id
     ORDER BY r.created_at DESC"
);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avis - Admin</title>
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
                    <h1>Avis</h1>
                </div>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card shadow-sm border-0">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Client</th>
                                        <th>Freelancer</th>
                                        <th>Projet</th>
                                        <th>Note</th>
                                        <th>Avis</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reviews as $review): ?>
                                    <tr>
                                        <td>#<?php echo $review['id']; ?></td>
                                        <td><?php echo htmlspecialchars($review['client_name'] ?: 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($review['freelancer_name'] ?: 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($review['project_title'] ?: 'N/A'); ?></td>
                                        <td>
                                            <span class="badge bg-warning text-dark">
                                                <?php echo intval($review['rating']); ?>/5
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars(mb_strimwidth($review['comment'], 0, 80, '...')); ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($review['created_at'])); ?></td>
                                        <td>
                                            <form method="POST" onsubmit="return confirm('Supprimer cet avis ?');" class="d-inline">
                                                <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                                <button class="btn btn-sm btn-outline-danger" type="submit">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
