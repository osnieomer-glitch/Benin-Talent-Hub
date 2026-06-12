<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isFreelancer()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$freelancer_id = $_SESSION['user_id'];

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'toggle_status') {
        $service_id = $_POST['service_id'];
        $new_status = $_POST['new_status'];
        
        $stmt = $conn->prepare("UPDATE services SET status = ? WHERE id = ? AND freelancer_id = ?");
        $stmt->execute([$new_status, $service_id, $freelancer_id]);
        $success = "Statut du service mis à jour";
    }
    elseif ($action === 'delete') {
        $service_id = $_POST['service_id'];
        $stmt = $conn->prepare("DELETE FROM services WHERE id = ? AND freelancer_id = ?");
        $stmt->execute([$service_id, $freelancer_id]);
        $success = "Service supprimé avec succès";
    }
}

// Récupérer les services
$stmt = $conn->prepare("
    SELECT s.*, c.name as category_name, sc.name as subcategory_name
    FROM services s
    JOIN categories c ON s.category_id = c.id
    LEFT JOIN subcategories sc ON s.subcategory_id = sc.id
    WHERE s.freelancer_id = ?
    ORDER BY s.created_at DESC
");
$stmt->execute([$freelancer_id]);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM services WHERE freelancer_id = ? AND status = 'active'");
$stmt->execute([$freelancer_id]);
$active_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Services - Bénin Talent Hub</title>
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
                    <div>
                        <h1>Mes Services</h1>
                        <p class="text-muted mb-0"><?php echo $active_count; ?> service(s) actif(s)</p>
                    </div>
                    <a href="add-service.php" class="btn btn-success">
                        <i class="fas fa-plus me-2"></i>Ajouter un service
                    </a>
                </div>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($services)): ?>
                    <div class="row g-4">
                        <?php foreach ($services as $service): ?>
                        <div class="col-lg-4 col-md-6">
                            <div class="card border-0 shadow-sm h-100">
                                <?php if ($service['image']): ?>
                                <img src="../uploads/services/<?php echo $service['image']; ?>" 
                                     class="card-img-top" alt="<?php echo $service['title']; ?>"
                                     style="height: 200px; object-fit: cover;">
                                <?php endif; ?>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <span class="badge bg-secondary"><?php echo $service['category_name']; ?></span>
                                        <span class="badge bg-<?php echo $service['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo $service['status'] === 'active' ? 'Actif' : 'Inactif'; ?>
                                        </span>
                                    </div>
                                    <h5 class="card-title"><?php echo $service['title']; ?></h5>
                                    <p class="card-text text-muted small">
                                        <?php echo substr($service['description'], 0, 100); ?>...
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <strong class="text-success"><?php echo formatPrice($service['price']); ?></strong>
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i>
                                            <?php echo $service['delivery_time']; ?> jours
                                        </small>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <a href="edit-service.php?id=<?php echo $service['id']; ?>" 
                                           class="btn btn-sm btn-outline-primary flex-grow-1">
                                            <i class="fas fa-edit"></i> Modifier
                                        </a>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="dropdown">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="action" value="toggle_status">
                                                        <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                                                        <input type="hidden" name="new_status" 
                                                               value="<?php echo $service['status'] === 'active' ? 'inactive' : 'active'; ?>">
                                                        <button type="submit" class="dropdown-item">
                                                            <i class="fas fa-<?php echo $service['status'] === 'active' ? 'pause' : 'play'; ?> me-2"></i>
                                                            <?php echo $service['status'] === 'active' ? 'Désactiver' : 'Activer'; ?>
                                                        </button>
                                                    </form>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <form method="POST" class="d-inline" 
                                                          onsubmit="return confirm('Supprimer ce service ?')">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                                                        <button type="submit" class="dropdown-item text-danger">
                                                            <i class="fas fa-trash me-2"></i>Supprimer
                                                        </button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer bg-white border-top-0">
                                    <small class="text-muted">
                                        Créé le <?php echo date('d/m/Y', strtotime($service['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-briefcase fa-4x text-muted mb-3"></i>
                            <h5>Aucun service publié</h5>
                            <p class="text-muted">Commencez par créer votre premier service</p>
                            <a href="add-service.php" class="btn btn-success">
                                <i class="fas fa-plus me-2"></i>Créer un service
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