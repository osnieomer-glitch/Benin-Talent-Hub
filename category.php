<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$database = new Database();
$conn = $database->getConnection();

$category_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Récupérer la catégorie
$stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
$stmt->execute([$category_id]);
$category = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$category) {
    header('HTTP/1.1 404 Not Found');
    echo 'Catégorie introuvable.';
    exit;
}

// Récupérer services dans la catégorie
$stmt = $conn->prepare("SELECT s.*, u.full_name, u.profile_photo, c.name as category_name
    FROM services s
    JOIN users u ON s.freelancer_id = u.id
    LEFT JOIN categories c ON s.category_id = c.id
    WHERE s.status = 'active' AND s.category_id = ?
    ORDER BY s.created_at DESC");
$stmt->execute([$category_id]);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer projets dans la catégorie
$stmt = $conn->prepare("SELECT p.*, c.name as category_name
    FROM projects p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.status = 'open' AND p.category_id = ?
    ORDER BY p.created_at DESC");
$stmt->execute([$category_id]);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($category['name']); ?> - Bénin Talent Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="d-flex flex-column min-vh-100">
        <?php include 'includes/navbar.php'; ?>

        <div class="flex-grow-1 py-5">
            <div class="container">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="mb-0"><?php echo htmlspecialchars($category['name']); ?></h1>
                        <p class="text-muted mb-0"><?php echo htmlspecialchars($category['description']); ?></p>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-lg-8">
                        <!-- Services List -->
                        <h4 class="mb-3"><i class="fas fa-briefcase text-success me-2"></i>Services</h4>
                        <?php if (empty($services)): ?>
                            <div class="alert alert-info">Aucun service trouvé pour cette catégorie.</div>
                        <?php else: ?>
                            <div class="row g-3 mb-4">
                                <?php foreach ($services as $service): ?>
                                    <div class="col-md-6">
                                        <div class="card border-0 shadow-sm h-100">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <h6 class="card-title"><?php echo htmlspecialchars($service['title']); ?></h6>
                                                    <span class="badge bg-info"><?php echo htmlspecialchars($service['category_name']); ?></span>
                                                </div>
                                                <p class="card-text small text-muted mb-3"><?php echo substr(htmlspecialchars($service['description']), 0, 100); ?>...</p>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="fw-bold text-primary"><?php echo formatPrice($service['price']); ?></span>
                                                    <a href="service-details.php?id=<?php echo $service['id']; ?>" class="btn btn-sm btn-outline-primary">Voir plus</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Projects List -->
                        <h4 class="mb-3 mt-4"><i class="fas fa-tasks text-warning me-2"></i>Projets</h4>
                        <?php if (empty($projects)): ?>
                            <div class="alert alert-info">Aucun projet trouvé pour cette catégorie.</div>
                        <?php else: ?>
                            <div class="row g-3">
                                <?php foreach ($projects as $p): ?>
                                    <div class="col-12">
                                        <div class="card border-0 shadow-sm">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <div>
                                                        <h6 class="mb-1"><a href="project-details.php?id=<?php echo $p['id']; ?>" class="text-decoration-none"><?php echo htmlspecialchars($p['title']); ?></a></h6>
                                                        <small class="text-muted"><?php echo htmlspecialchars($p['category_name']); ?></small>
                                                        <p class="mb-1 text-muted small"><?php echo substr($p['description'],0,150); ?>...</p>
                                                    </div>
                                                    <div class="text-end">
                                                        <div class="fw-bold text-primary"><?php echo formatPrice($p['budget']); ?></div>
                                                        <small class="text-muted"><?php echo $p['deadline'] ? date('d/m/Y', strtotime($p['deadline'])) : ''; ?></small>
                                                        <div class="mt-2">
                                                            <a href="project-details.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-primary">Voir détails</a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                    </div>

                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm sticky-top" style="top:80px;">
                            <div class="card-body">
                                <h5 class="mb-3">Filtrer</h5>
                                <form method="GET" action="services.php">
                                    <input type="hidden" name="category" value="<?php echo $category_id; ?>">
                                    <button class="btn btn-success w-100 mb-2">Voir tous les services</button>
                                </form>
                                <form method="GET" action="projet.php">
                                    <input type="hidden" name="category" value="<?php echo $category_id; ?>">
                                    <button class="btn btn-warning w-100">Voir tous les projets</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <?php include 'includes/footer.php'; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>