<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $service_id = $_POST['service_id'] ?? 0;
        
        switch ($_POST['action']) {
            case 'approve':
                $stmt = $conn->prepare("UPDATE services SET status = 'active' WHERE id = ?");
                $stmt->execute([$service_id]);
                $success = "Service approuvé avec succès";
                break;
                
            case 'suspend':
                $stmt = $conn->prepare("UPDATE services SET status = 'suspended' WHERE id = ?");
                $stmt->execute([$service_id]);
                $success = "Service suspendu avec succès";
                break;
                
            case 'activate':
                $stmt = $conn->prepare("UPDATE services SET status = 'active' WHERE id = ?");
                $stmt->execute([$service_id]);
                $success = "Service activé avec succès";
                break;
                
            case 'delete':
                $stmt = $conn->prepare("DELETE FROM services WHERE id = ?");
                $stmt->execute([$service_id]);
                $success = "Service supprimé avec succès";
                break;
        }
    }
}

// Filtres
$filter_status = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';
$filter_category = $_GET['category'] ?? '';

// Construction de la requête
$sql = "SELECT s.*, c.name as category_name, u.full_name as freelancer_name, u.profile_photo,
               (SELECT COUNT(*) FROM reviews WHERE freelancer_id = s.freelancer_id) as reviews_count
        FROM services s
        LEFT JOIN categories c ON s.category_id = c.id
        LEFT JOIN users u ON s.freelancer_id = u.id";

$params = [];
$where = [];

if ($filter_status !== 'all') {
    $where[] = "s.status = ?";
    $params[] = $filter_status;
}

if (!empty($search)) {
    $where[] = "(s.title LIKE ? OR s.description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($filter_category)) {
    $where[] = "s.category_id = ?";
    $params[] = $filter_category;
}

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY s.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les catégories pour le filtre
$stmt = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stmt = $conn->query("SELECT COUNT(*) as total FROM services");
$stats['total_services'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM services WHERE status = 'active'");
$stats['active_services'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM services WHERE status = 'suspended'");
$stats['suspended_services'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $conn->query("SELECT AVG(price) as average FROM services");
$stats['average_price'] = $stmt->fetch(PDO::FETCH_ASSOC)['average'] ?? 0;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Services - Admin</title>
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
                    <h1><i class="fas fa-briefcase me-2"></i>Gestion des Services</h1>
                </div>

                <!-- Stats Cards -->
                <div class="row mb-4 g-3">
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <h6 class="text-muted mb-2">Total des services</h6>
                                <h3 class="text-primary mb-0"><?php echo $stats['total_services']; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <h6 class="text-muted mb-2">Services actifs</h6>
                                <h3 class="text-success mb-0"><?php echo $stats['active_services']; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <h6 class="text-muted mb-2">Services suspendus</h6>
                                <h3 class="text-warning mb-0"><?php echo $stats['suspended_services']; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <h6 class="text-muted mb-2">Prix moyen</h6>
                                <h3 class="text-info mb-0"><?php echo formatPrice($stats['average_price']); ?></h3>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Filters -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <input type="text" name="search" class="form-control" placeholder="Rechercher par titre..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="col-md-2">
                                <select name="status" class="form-select">
                                    <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>Tous les statuts</option>
                                    <option value="active" <?php echo $filter_status === 'active' ? 'selected' : ''; ?>>Actifs</option>
                                    <option value="inactive" <?php echo $filter_status === 'inactive' ? 'selected' : ''; ?>>Inactifs</option>
                                    <option value="suspended" <?php echo $filter_status === 'suspended' ? 'selected' : ''; ?>>Suspendus</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select name="category" class="form-select">
                                    <option value="">Toutes catégories</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" <?php echo $filter_category == $cat['id'] ? 'selected' : ''; ?>>
                                            <?php echo $cat['name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-filter me-2"></i>Filtrer
                                </button>
                            </div>
                            <div class="col-md-2">
                                <a href="services.php" class="btn btn-outline-secondary w-100">
                                    <i class="fas fa-redo me-2"></i>Réinitialiser
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Services Table -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Liste des services (<?php echo count($services); ?>)</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Titre</th>
                                        <th>Freelancer</th>
                                        <th>Catégorie</th>
                                        <th>Prix</th>
                                        <th>Avis</th>
                                        <th>Statut</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($services as $service): ?>
                                    <tr>
                                        <td>#<?php echo $service['id']; ?></td>
                                        <td>
                                            <div>
                                                <div class="fw-bold"><?php echo substr(htmlspecialchars($service['title']), 0, 40); ?></div>
                                                <small class="text-muted"><?php echo substr(htmlspecialchars($service['description']), 0, 50); ?>...</small>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?php echo $service['profile_photo'] ? '../uploads/profiles/'.$service['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                                     class="rounded-circle me-2" width="35" height="35" alt="">
                                                <span><?php echo htmlspecialchars($service['freelancer_name']); ?></span>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($service['category_name']); ?></td>
                                        <td>
                                            <span class="fw-bold text-success"><?php echo formatPrice($service['price']); ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-info"><?php echo $service['reviews_count']; ?> avis</span>
                                        </td>
                                        <td>
                                            <?php
                                            $status_badges = [
                                                'active' => 'success',
                                                'inactive' => 'secondary',
                                                'suspended' => 'danger'
                                            ];
                                            $status_labels = [
                                                'active' => 'Actif',
                                                'inactive' => 'Inactif',
                                                'suspended' => 'Suspendu'
                                            ];
                                            ?>
                                            <span class="badge bg-<?php echo $status_badges[$service['status']] ?? 'secondary'; ?>">
                                                <?php echo $status_labels[$service['status']] ?? 'Inconnu'; ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($service['created_at'])); ?></td>
                                        <td>
                                            <div class="btn-group table-actions">
                                                <a href="services.php?id=<?php echo $service['id']; ?>" class="btn btn-sm btn-outline-primary" title="Voir">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                
                                                <?php if ($service['status'] === 'active'): ?>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Suspendre ce service ?')">
                                                    <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                                                    <input type="hidden" name="action" value="suspend">
                                                    <button type="submit" class="btn btn-sm btn-outline-warning" title="Suspendre">
                                                        <i class="fas fa-ban"></i>
                                                    </button>
                                                </form>
                                                <?php elseif ($service['status'] === 'suspended'): ?>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Activer ce service ?')">
                                                    <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                                                    <input type="hidden" name="action" value="activate">
                                                    <button type="submit" class="btn btn-sm btn-outline-success" title="Activer">
                                                        <i class="fas fa-check-circle"></i>
                                                    </button>
                                                </form>
                                                <?php endif; ?>
                                                
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce service ?')">
                                                    <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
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
