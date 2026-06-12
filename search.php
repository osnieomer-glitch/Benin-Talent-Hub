<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$database = new Database();
$conn = $database->getConnection();

// Récupérer les filtres
$search_query = trim($_GET['q'] ?? '');
$search_type = $_GET['type'] ?? 'all'; // all, freelancer, service, project
$category_id = $_GET['category'] ?? '';

// Valider le type
if (!in_array($search_type, ['all', 'freelancer', 'service', 'project'])) {
    $search_type = 'all';
}

// Récupérer les catégories pour le filtre
$stmt = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

$results = [
    'freelancers' => [],
    'services' => [],
    'projects' => []
];

$search_made = false;

if (!empty($search_query) || !empty($category_id) || $search_type !== 'all') {
    $search_made = true;
    $search_term = "%$search_query%";

    // Recherche de freelancers
    if ($search_type === 'all' || $search_type === 'freelancer') {
        $query = "
            SELECT u.*, fp.bio, fp.skills, fp.hourly_rate, c.name as category_name
            FROM users u
            LEFT JOIN freelancer_profiles fp ON u.id = fp.user_id
            LEFT JOIN categories c ON fp.category_id = c.id
            WHERE u.user_type = 'freelancer' AND u.is_active = 1
        ";
        
        if (!empty($search_query)) {
            $query .= " AND (u.full_name LIKE ? OR fp.bio LIKE ? OR fp.skills LIKE ?)";
        }
        
        if (!empty($category_id)) {
            $query .= " AND fp.category_id = ?";
        }
        
        $query .= " ORDER BY u.is_verified DESC, u.full_name ASC LIMIT 20";

        $stmt = $conn->prepare($query);
        
        $params = [];
        if (!empty($search_query)) {
            $params = [$search_term, $search_term, $search_term];
        }
        if (!empty($category_id)) {
            $params[] = $category_id;
        }
        
        $stmt->execute($params);
        $results['freelancers'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Recherche de services
    if ($search_type === 'all' || $search_type === 'service') {
        $query = "
            SELECT s.*, u.full_name, u.profile_photo, c.name as category_name
            FROM services s
            JOIN users u ON s.freelancer_id = u.id
            LEFT JOIN categories c ON s.category_id = c.id
            WHERE s.status = 'active'
        ";
        
        if (!empty($search_query)) {
            $query .= " AND (s.title LIKE ? OR s.description LIKE ?)";
        }
        
        if (!empty($category_id)) {
            $query .= " AND s.category_id = ?";
        }
        
        $query .= " ORDER BY s.created_at DESC LIMIT 20";

        $stmt = $conn->prepare($query);
        
        $params = [];
        if (!empty($search_query)) {
            $params = [$search_term, $search_term];
        }
        if (!empty($category_id)) {
            $params[] = $category_id;
        }
        
        $stmt->execute($params);
        $results['services'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Recherche de projets
    if ($search_type === 'all' || $search_type === 'project') {
        $query = "
            SELECT p.*, c.name as category_name
            FROM projects p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.status = 'open'
        ";
        
        if (!empty($search_query)) {
            $query .= " AND (p.title LIKE ? OR p.description LIKE ?)";
        }
        
        if (!empty($category_id)) {
            $query .= " AND p.category_id = ?";
        }
        
        $query .= " ORDER BY p.created_at DESC LIMIT 20";

        $stmt = $conn->prepare($query);
        
        $params = [];
        if (!empty($search_query)) {
            $params = [$search_term, $search_term];
        }
        if (!empty($category_id)) {
            $params[] = $category_id;
        }
        
        $stmt->execute($params);
        $results['projects'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$total_results = count($results['freelancers']) + count($results['services']) + count($results['projects']);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Résultats de recherche - Bénin Talent Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="d-flex flex-column min-vh-100">
        <?php include 'includes/navbar.php'; ?>

        <div class="flex-grow-1">
            <div class="container-fluid p-4">
                <!-- Search Header -->
                <div class="row mb-4">
                    <div class="col-lg-8 mx-auto">
                        <h2 class="mb-4">
                            <i class="fas fa-search me-2 text-primary"></i>Résultats de recherche
                        </h2>

                        <form method="GET" class="card border-0 shadow-sm p-4 mb-4">
                            <div class="row g-3">
                                <div class="col-lg-6">
                                    <input type="text" name="q" class="form-control form-control-lg" 
                                           placeholder="Rechercher..." value="<?php echo htmlspecialchars($search_query); ?>">
                                </div>
                                <div class="col-lg-3">
                                    <select name="category" class="form-select form-select-lg">
                                        <option value="">Toutes catégories</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo $cat['id']; ?>" 
                                                    <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                                                <?php echo $cat['name']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-lg-2">
                                    <select name="type" class="form-select form-select-lg">
                                        <option value="all" <?php echo $search_type === 'all' ? 'selected' : ''; ?>>Tous types</option>
                                        <option value="freelancer" <?php echo $search_type === 'freelancer' ? 'selected' : ''; ?>>Freelancers</option>
                                        <option value="service" <?php echo $search_type === 'service' ? 'selected' : ''; ?>>Services</option>
                                        <option value="project" <?php echo $search_type === 'project' ? 'selected' : ''; ?>>Projets</option>
                                    </select>
                                </div>
                                <div class="col-lg-1">
                                    <button type="submit" class="btn btn-primary btn-lg w-100">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if ($search_made): ?>
                    <!-- Results Summary -->
                    <div class="row mb-4">
                        <div class="col-lg-8 mx-auto">
                            <p class="text-muted mb-4">
                                <?php if (!empty($search_query)): ?>
                                    Résultats pour <strong>"<?php echo htmlspecialchars($search_query); ?>"</strong>
                                    <?php if (!empty($category_id)): ?>
                                        dans <strong><?php echo htmlspecialchars($category_id); ?></strong>
                                    <?php endif; ?>
                                    : <strong><?php echo $total_results; ?></strong> résultat(s) trouvé(s)
                                <?php else: ?>
                                    <strong><?php echo $total_results; ?></strong> résultat(s) trouvé(s)
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>

                    <?php if ($total_results === 0): ?>
                        <div class="row">
                            <div class="col-lg-8 mx-auto">
                                <div class="alert alert-info text-center py-5">
                                    <i class="fas fa-search fa-3x mb-3 d-block text-muted"></i>
                                    <h4>Aucun résultat trouvé</h4>
                                    <p class="text-muted">Essayez avec d'autres mots-clés ou filtres</p>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Freelancers Results -->
                        <?php if (!empty($results['freelancers'])): ?>
                            <div class="row mb-5">
                                <div class="col-lg-8 mx-auto">
                                    <h4 class="mb-3">
                                        <i class="fas fa-user text-primary me-2"></i>Freelancers
                                        <span class="badge bg-primary"><?php echo count($results['freelancers']); ?></span>
                                    </h4>
                                    <div class="row g-3">
                                        <?php foreach ($results['freelancers'] as $freelancer): ?>
                                            <div class="col-md-6">
                                                <div class="card border-0 shadow-sm h-100">
                                                    <div class="card-body">
                                                        <div class="d-flex align-items-start mb-3">
                                                            <img src="<?php echo $freelancer['profile_photo'] ? 'uploads/profiles/'.$freelancer['profile_photo'] : 'assets/img/default-avatar.png'; ?>" 
                                                                 class="rounded-circle me-3" width="50" height="50" alt="">
                                                            <div class="flex-grow-1">
                                                                <h6 class="mb-1">
                                                                    <?php echo htmlspecialchars($freelancer['full_name']); ?>
                                                                    <?php if ($freelancer['is_verified']): ?>
                                                                        <i class="fas fa-check-circle text-success ms-1" title="Vérifié"></i>
                                                                    <?php endif; ?>
                                                                </h6>
                                                                <?php if ($freelancer['category_name']): ?>
                                                                    <small class="text-muted"><?php echo htmlspecialchars($freelancer['category_name']); ?></small>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                        <?php if ($freelancer['bio']): ?>
                                                            <p class="card-text small text-muted mb-3"><?php echo substr(htmlspecialchars($freelancer['bio']), 0, 100); ?>...</p>
                                                        <?php endif; ?>
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <?php if ($freelancer['hourly_rate']): ?>
                                                                <span class="fw-bold text-success"><?php echo formatPrice($freelancer['hourly_rate']); ?>/h</span>
                                                            <?php endif; ?>
                                                            <a href="freelancer/profile.php?id=<?php echo $freelancer['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                                Voir profil
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Services Results -->
                        <?php if (!empty($results['services'])): ?>
                            <div class="row mb-5">
                                <div class="col-lg-8 mx-auto">
                                    <h4 class="mb-3">
                                        <i class="fas fa-briefcase text-success me-2"></i>Services
                                        <span class="badge bg-success"><?php echo count($results['services']); ?></span>
                                    </h4>
                                    <div class="row g-3">
                                        <?php foreach ($results['services'] as $service): ?>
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
                                                            <a href="services.php?id=<?php echo $service['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                                Voir plus
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Projects Results -->
                        <?php if (!empty($results['projects'])): ?>
                            <div class="row">
                                <div class="col-lg-8 mx-auto">
                                    <h4 class="mb-3">
                                        <i class="fas fa-tasks text-warning me-2"></i>Projets
                                        <span class="badge bg-warning"><?php echo count($results['projects']); ?></span>
                                    </h4>
                                    <div class="row g-3">
                                        <?php foreach ($results['projects'] as $project): ?>
                                            <div class="col-12">
                                                <div class="card border-0 shadow-sm">
                                                    <div class="card-body">
                                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                                            <h6 class="card-title"><?php echo htmlspecialchars($project['title']); ?></h6>
                                                            <span class="badge bg-info"><?php echo htmlspecialchars($project['category_name']); ?></span>
                                                        </div>
                                                        <p class="card-text small text-muted mb-3"><?php echo substr(htmlspecialchars($project['description']), 0, 150); ?>...</p>
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <div>
                                                                <span class="fw-bold text-success me-3"><?php echo formatPrice($project['budget']); ?></span>
                                                                <small class="text-muted"><?php echo timeAgo($project['created_at']); ?></small>
                                                            </div>
                                                            <?php if (!isLoggedIn()): ?>
                                                                <a href="auth/login.php" class="btn btn-sm btn-outline-primary">Se connecter</a>
                                                            <?php elseif (isFreelancer()): ?>
                                                                <a href="project-details.php?id=<?php echo $project['id']; ?>" class="btn btn-sm btn-outline-primary">Postuler</a>
                                                            <?php else: ?>
                                                                <button class="btn btn-sm btn-secondary" disabled>Postuler</button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="row">
                        <div class="col-lg-8 mx-auto">
                            <div class="alert alert-light text-center py-5">
                                <i class="fas fa-search fa-3x mb-3 d-block text-muted"></i>
                                <h4 class="text-muted">Entrez vos critères de recherche</h4>
                                <p class="text-muted">Recherchez des freelancers, des services ou des projets</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php include 'includes/footer.php'; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
