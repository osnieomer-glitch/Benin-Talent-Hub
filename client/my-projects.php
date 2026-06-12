<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isClient()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$client_id = $_SESSION['user_id'];

// Filtres
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

// Construction de la requête
$sql = "SELECT p.*, c.name as category_name, sc.name as subcategory_name,
        (SELECT COUNT(*) FROM applications WHERE project_id = p.id) as applications_count,
        (SELECT COUNT(*) FROM applications WHERE project_id = p.id AND status = 'pending') as pending_count
        FROM projects p
        JOIN categories c ON p.category_id = c.id
        LEFT JOIN subcategories sc ON p.subcategory_id = sc.id
        WHERE p.client_id = ?";

$params = [$client_id];

if ($filter !== 'all') {
    $sql .= " AND p.status = ?";
    $params[] = $filter;
}

if (!empty($search)) {
    $sql .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stats = [];
$stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM projects WHERE client_id = ? GROUP BY status");
$stmt->execute([$client_id]);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $stats[$row['status']] = $row['count'];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Projets - Bénin Talent Hub</title>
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
                    <h1>Mes Projets</h1>
                    <a href="post-project.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Nouveau projet
                    </a>
                </div>

                <!-- Stats Cards -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="text-primary"><?php echo $stats['open'] ?? 0; ?></h3>
                                <p class="text-muted mb-0">Ouverts</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="text-warning"><?php echo $stats['in_progress'] ?? 0; ?></h3>
                                <p class="text-muted mb-0">En cours</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="text-success"><?php echo $stats['completed'] ?? 0; ?></h3>
                                <p class="text-muted mb-0">Complétés</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="text-danger"><?php echo $stats['cancelled'] ?? 0; ?></h3>
                                <p class="text-muted mb-0">Annulés</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-5">
                                <input type="text" name="search" class="form-control" 
                                       placeholder="Rechercher un projet..." 
                                       value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="col-md-3">
                                <select name="filter" class="form-select">
                                    <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>Tous les statuts</option>
                                    <option value="open" <?php echo $filter === 'open' ? 'selected' : ''; ?>>Ouverts</option>
                                    <option value="in_progress" <?php echo $filter === 'in_progress' ? 'selected' : ''; ?>>En cours</option>
                                    <option value="completed" <?php echo $filter === 'completed' ? 'selected' : ''; ?>>Complétés</option>
                                    <option value="cancelled" <?php echo $filter === 'cancelled' ? 'selected' : ''; ?>>Annulés</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-filter me-2"></i>Filtrer
                                </button>
                            </div>
                            <div class="col-md-2">
                                <a href="my-projects.php" class="btn btn-outline-secondary w-100">
                                    <i class="fas fa-redo me-2"></i>Réinitialiser
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Projects List -->
                <?php if (!empty($projects)): ?>
                    <div class="row g-4">
                        <?php foreach ($projects as $project): ?>
                        <div class="col-lg-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <span class="badge bg-secondary"><?php echo $project['category_name']; ?></span>
                                            <?php if ($project['subcategory_name']): ?>
                                                <span class="badge bg-light text-dark"><?php echo $project['subcategory_name']; ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php
                                        $status_config = [
                                            'open' => ['class' => 'primary', 'label' => 'Ouvert', 'icon' => 'folder-open'],
                                            'in_progress' => ['class' => 'warning', 'label' => 'En cours', 'icon' => 'spinner'],
                                            'completed' => ['class' => 'success', 'label' => 'Complété', 'icon' => 'check-circle'],
                                            'cancelled' => ['class' => 'danger', 'label' => 'Annulé', 'icon' => 'times-circle']
                                        ];
                                        $status = $status_config[$project['status']];
                                        ?>
                                        <span class="badge bg-<?php echo $status['class']; ?>">
                                            <i class="fas fa-<?php echo $status['icon']; ?> me-1"></i>
                                            <?php echo $status['label']; ?>
                                        </span>
                                    </div>

                                    <h5 class="card-title mb-3"><?php echo $project['title']; ?></h5>
                                    <p class="card-text text-muted">
                                        <?php echo substr($project['description'], 0, 150); ?>...
                                    </p>

                                    <div class="row g-3 mb-3">
                                        <div class="col-6">
                                            <small class="text-muted d-block">Budget</small>
                                            <strong class="text-success"><?php echo formatPrice($project['budget']); ?></strong>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted d-block">Date limite</small>
                                            <strong><?php echo date('d/m/Y', strtotime($project['deadline'])); ?></strong>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <div>
                                            <i class="fas fa-user-tie text-muted me-1"></i>
                                            <strong><?php echo $project['applications_count']; ?></strong>
                                            <small class="text-muted">candidatures</small>
                                            <?php if ($project['pending_count'] > 0): ?>
                                                <span class="badge bg-warning ms-2"><?php echo $project['pending_count']; ?> nouvelles</span>
                                            <?php endif; ?>
                                        </div>
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i>
                                            <?php echo timeAgo($project['created_at']); ?>
                                        </small>
                                    </div>

                                    <div class="d-flex gap-2">
                                        <a href="project-details.php?id=<?php echo $project['id']; ?>" class="btn btn-primary btn-sm flex-grow-1">
                                            <i class="fas fa-eye me-1"></i>Voir détails
                                        </a>
                                        
                                        <?php if ($project['status'] === 'open'): ?>
                                        <button class="btn btn-outline-secondary btn-sm" onclick="editProject(<?php echo $project['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-outline-danger btn-sm" onclick="deleteProject(<?php echo $project['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-folder-open fa-4x text-muted mb-3"></i>
                            <h5>Aucun projet trouvé</h5>
                            <p class="text-muted">Commencez par publier votre premier projet</p>
                            <a href="post-project.php" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Publier un projet
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editProject(id) {
            window.location.href = 'edit-project.php?id=' + id;
        }

        function deleteProject(id) {
            if (confirm('Êtes-vous sûr de vouloir supprimer ce projet ?')) {
                fetch('actions/delete-project.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({id: id})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                });
            }
        }
    </script>
</body>
</html>