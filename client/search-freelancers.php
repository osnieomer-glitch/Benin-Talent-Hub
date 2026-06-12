<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isClient()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();

// Récupérer les catégories
$stmt = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Filtres
$search = $_GET['q'] ?? '';
$category = $_GET['category'] ?? '';
$min_rating = $_GET['rating'] ?? '';
$sort = $_GET['sort'] ?? 'rating';

// Construction de la requête
$sql = "SELECT u.*, fp.bio, fp.hourly_rate, fp.rating, fp.total_projects, c.name as category_name
        FROM users u
        JOIN freelancer_profiles fp ON u.id = fp.user_id
        LEFT JOIN categories c ON fp.category_id = c.id
        WHERE u.user_type = 'freelancer' AND u.is_verified = 1 AND u.is_active = 1";

$params = [];

if (!empty($search)) {
    $sql .= " AND (u.full_name LIKE ? OR fp.bio LIKE ? OR fp.skills LIKE ? OR c.name LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($category)) {
    $sql .= " AND fp.category_id = ?";
    $params[] = $category;
}

if (!empty($min_rating)) {
    $sql .= " AND fp.rating >= ?";
    $params[] = $min_rating;
}

// Tri
switch ($sort) {
    case 'rating':
        $sql .= " ORDER BY fp.rating DESC";
        break;
    case 'projects':
        $sql .= " ORDER BY fp.total_projects DESC";
        break;
    case 'price_low':
        $sql .= " ORDER BY fp.hourly_rate ASC";
        break;
    case 'price_high':
        $sql .= " ORDER BY fp.hourly_rate DESC";
        break;
    default:
        $sql .= " ORDER BY fp.rating DESC";
}

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$freelancers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rechercher des Freelancers - Bénin Talent Hub</title>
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
                <h1 class="mb-4">Trouver un Freelancer</h1>

                <!-- Search & Filters -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <input type="text" name="q" class="form-control" 
                                       placeholder="Rechercher par nom, catégorie, compétences..." 
                                       value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="col-md-2">
                                <select name="category" class="form-select">
                                    <option value="">Toutes catégories</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                            <?php echo $cat['name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select name="rating" class="form-select">
                                    <option value="">Toutes notes</option>
                                    <option value="4" <?php echo $min_rating == '4' ? 'selected' : ''; ?>>4★ et plus</option>
                                    <option value="3" <?php echo $min_rating == '3' ? 'selected' : ''; ?>>3★ et plus</option>
                                    <option value="2" <?php echo $min_rating == '2' ? 'selected' : ''; ?>>2★ et plus</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select name="sort" class="form-select">
                                    <option value="rating" <?php echo $sort == 'rating' ? 'selected' : ''; ?>>Mieux notés</option>
                                    <option value="projects" <?php echo $sort == 'projects' ? 'selected' : ''; ?>>Plus de projets</option>
                                    <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>Prix croissant</option>
                                    <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>Prix décroissant</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-search me-2"></i>Rechercher
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Results -->
                <div class="mb-3">
                    <strong><?php echo count($freelancers); ?></strong> freelancer(s) trouvé(s)
                </div>

                <?php if (!empty($freelancers)): ?>
                    <div class="row g-4">
                        <?php foreach ($freelancers as $freelancer): ?>
                        <div class="col-lg-6">
                            <div class="card border-0 shadow-sm h-100 hover-lift">
                                <div class="card-body p-4">
                                    <div class="d-flex align-items-start mb-3">
                                        <img src="<?php echo $freelancer['profile_photo'] ? '../uploads/profiles/'.$freelancer['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                             class="rounded-circle me-3" width="80" height="80" alt="">
                                        <div class="flex-grow-1">
                                            <h5 class="mb-1">
                                                <a href="freelancer-profile.php?id=<?php echo $freelancer['id']; ?>" 
                                                   class="text-decoration-none">
                                                    <?php echo $freelancer['full_name']; ?>
                                                </a>
                                            </h5>
                                            <p class="text-muted mb-2"><?php echo $freelancer['category_name']; ?></p>
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="text-warning">
                                                    <?php 
                                                    $rating = $freelancer['rating'] ?? 0;
                                                    for ($i = 0; $i < 5; $i++): 
                                                        echo $i < $rating ? '★' : '☆';
                                                    endfor;
                                                    ?>
                                                    <span class="text-muted small">(<?php echo number_format($rating, 1); ?>)</span>
                                                </div>
                                                <small class="text-muted">
                                                    <?php echo $freelancer['total_projects']; ?> projets complétés
                                                </small>
                                            </div>
                                        </div>
                                    </div>

                                    <?php if ($freelancer['bio']): ?>
                                    <p class="text-muted mb-3">
                                        <?php echo substr($freelancer['bio'], 0, 120); ?>...
                                    </p>
                                    <?php endif; ?>

                                    <?php if (!empty($freelancer['skills'])): ?>
                                    <div class="mb-3">
                                        <?php 
                                        $skills = explode(',', $freelancer['skills']);
                                        foreach (array_slice($skills, 0, 5) as $skill): 
                                        ?>
                                            <span class="badge bg-light text-dark me-1"><?php echo trim($skill); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>

                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <small class="text-muted d-block">Tarif horaire</small>
                                            <strong class="text-success">
                                                <?php echo formatPrice($freelancer['hourly_rate']); ?>/h
                                            </strong>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <a href="freelancer-profile.php?id=<?php echo $freelancer['id']; ?>" 
                                               class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-eye me-1"></i>Voir profil
                                            </a>
                                            <a href="messages.php?user=<?php echo $freelancer['id']; ?>" 
                                               class="btn btn-primary btn-sm">
                                                <i class="fas fa-envelope me-1"></i>Contacter
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-search fa-4x text-muted mb-3"></i>
                            <h5>Aucun freelancer trouvé</h5>
                            <p class="text-muted">Essayez de modifier vos critères de recherche</p>
                            <a href="search-freelancers.php" class="btn btn-primary">
                                Réinitialiser la recherche
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>