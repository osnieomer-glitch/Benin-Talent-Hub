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
        $project_id = $_POST['project_id'] ?? 0;
        
        switch ($_POST['action']) {
            case 'approve':
                $stmt = $conn->prepare("UPDATE projects SET status = 'open' WHERE id = ?");
                $stmt->execute([$project_id]);
                $success = "Projet approuvé avec succès";
                break;
                
            case 'reject':
                $stmt = $conn->prepare("UPDATE projects SET status = 'cancelled' WHERE id = ?");
                $stmt->execute([$project_id]);
                $success = "Projet rejeté avec succès";
                break;
                
            case 'close':
                $stmt = $conn->prepare("UPDATE projects SET status = 'closed' WHERE id = ?");
                $stmt->execute([$project_id]);
                $success = "Projet fermé avec succès";
                break;
                
            case 'delete':
                $stmt = $conn->prepare("DELETE FROM projects WHERE id = ?");
                $stmt->execute([$project_id]);
                $success = "Projet supprimé avec succès";
                break;
        }
    }
}

// Filtres
$filter_status = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';
$filter_category = $_GET['category'] ?? '';

// Construction de la requête
$sql = "SELECT p.*, c.name as category_name, u.full_name as client_name, 
               (SELECT COUNT(*) FROM applications WHERE project_id = p.id) as applications_count
        FROM projects p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN users u ON p.client_id = u.id";

$params = [];
$where = [];

if ($filter_status !== 'all') {
    $where[] = "p.status = ?";
    $params[] = $filter_status;
}

if (!empty($search)) {
    $where[] = "(p.title LIKE ? OR p.description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($filter_category)) {
    $where[] = "p.category_id = ?";
    $params[] = $filter_category;
}

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les catégories pour le filtre
$stmt = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stmt = $conn->query("SELECT COUNT(*) as total FROM projects");
$stats['total_projects'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM projects WHERE status = 'open'");
$stats['open_projects'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM projects WHERE status = 'closed'");
$stats['closed_projects'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $conn->query("SELECT SUM(budget) as total FROM projects WHERE status = 'completed'");
$stats['total_budget'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Projets - Admin</title>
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
                    <h1><i class="fas fa-tasks me-2"></i>Gestion des Projets</h1>
                </div>

                <!-- Stats Cards -->
                <div class="row mb-4 g-3">
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <h6 class="text-muted mb-2">Total des projets</h6>
                                <h3 class="text-primary mb-0"><?php echo $stats['total_projects']; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <h6 class="text-muted mb-2">Projets ouverts</h6>
                                <h3 class="text-success mb-0"><?php echo $stats['open_projects']; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <h6 class="text-muted mb-2">Projets fermés</h6>
                                <h3 class="text-warning mb-0"><?php echo $stats['closed_projects']; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <h6 class="text-muted mb-2">Budget total</h6>
                                <h3 class="text-info mb-0"><?php echo formatPrice($stats['total_budget']); ?></h3>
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
                                    <option value="open" <?php echo $filter_status === 'open' ? 'selected' : ''; ?>>Ouverts</option>
                                    <option value="in_progress" <?php echo $filter_status === 'in_progress' ? 'selected' : ''; ?>>En cours</option>
                                    <option value="closed" <?php echo $filter_status === 'closed' ? 'selected' : ''; ?>>Fermés</option>
                                    <option value="completed" <?php echo $filter_status === 'completed' ? 'selected' : ''; ?>>Complétés</option>
                                    <option value="cancelled" <?php echo $filter_status === 'cancelled' ? 'selected' : ''; ?>>Annulés</option>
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
                                <a href="projects.php" class="btn btn-outline-secondary w-100">
                                    <i class="fas fa-redo me-2"></i>Réinitialiser
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Projects Table -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Liste des projets (<?php echo count($projects); ?>)</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Titre</th>
                                        <th>Client</th>
                                        <th>Catégorie</th>
                                        <th>Budget</th>
                                        <th>Candidatures</th>
                                        <th>Statut</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($projects as $project): ?>
                                    <tr>
                                        <td>#<?php echo $project['id']; ?></td>
                                        <td>
                                            <div>
                                                <div class="fw-bold"><?php echo substr(htmlspecialchars($project['title']), 0, 40); ?></div>
                                                <small class="text-muted"><?php echo substr(htmlspecialchars($project['description']), 0, 50); ?>...</small>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($project['client_name']); ?></td>
                                        <td><?php echo htmlspecialchars($project['category_name']); ?></td>
                                        <td>
                                            <span class="fw-bold text-success"><?php echo formatPrice($project['budget']); ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-info"><?php echo $project['applications_count']; ?> candidature(s)</span>
                                        </td>
                                        <td>
                                            <?php
                                            $status_badges = [
                                                'open' => 'success',
                                                'in_progress' => 'info',
                                                'closed' => 'warning',
                                                'completed' => 'success',
                                                'cancelled' => 'danger'
                                            ];
                                            $status_labels = [
                                                'open' => 'Ouvert',
                                                'in_progress' => 'En cours',
                                                'closed' => 'Fermé',
                                                'completed' => 'Complété',
                                                'cancelled' => 'Annulé'
                                            ];
                                            ?>
                                            <span class="badge bg-<?php echo $status_badges[$project['status']]; ?>">
                                                <?php echo $status_labels[$project['status']]; ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($project['created_at'])); ?></td>
                                        <td>
                                            <div class="btn-group table-actions">
                                                <a href="../client/project-details.php?id=<?php echo $project['id']; ?>" class="btn btn-sm btn-outline-primary" target="_blank" title="Voir">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                
                                                <?php if ($project['status'] === 'open'): ?>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Fermer ce projet ?')">
                                                    <input type="hidden" name="project_id" value="<?php echo $project['id']; ?>">
                                                    <input type="hidden" name="action" value="close">
                                                    <button type="submit" class="btn btn-sm btn-outline-warning" title="Fermer">
                                                        <i class="fas fa-lock"></i>
                                                    </button>
                                                </form>
                                                <?php endif; ?>
                                                
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce projet ?')">
                                                    <input type="hidden" name="project_id" value="<?php echo $project['id']; ?>">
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
