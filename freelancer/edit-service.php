<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isFreelancer()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$freelancer_id = $_SESSION['user_id'];

$service_id = $_GET['id'] ?? 0;

// Récupérer le service
$stmt = $conn->prepare("SELECT * FROM services WHERE id = ? AND freelancer_id = ?");
$stmt->execute([$service_id, $freelancer_id]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    redirect('services.php');
}

// Récupérer les catégories
$stmt = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = $_POST['category_id'];
    $subcategory_id = $_POST['subcategory_id'] ?? null;
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $price = $_POST['price'];
    $delivery_time = $_POST['delivery_time'];
    
    // Upload image si fournie
    $image = $service['image'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $new_image = uploadFile($_FILES['image'], 'services');
        if ($new_image) {
            // Supprimer l'ancienne image
            if ($image && file_exists("../uploads/services/" . $image)) {
                unlink("../uploads/services/" . $image);
            }
            $image = $new_image;
        }
    }
    
    $stmt = $conn->prepare("
        UPDATE services 
        SET category_id = ?, subcategory_id = ?, title = ?, description = ?, 
            price = ?, delivery_time = ?, image = ?
        WHERE id = ? AND freelancer_id = ?
    ");
    
    if ($stmt->execute([$category_id, $subcategory_id, $title, $description, $price, $delivery_time, $image, $service_id, $freelancer_id])) {
        redirect('services.php');
    } else {
        $error = "Erreur lors de la modification";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier le service - Bénin Talent Hub</title>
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
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h2>Modifier le service</h2>
                            <a href="services.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Retour
                            </a>
                        </div>

                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-4">
                                <form method="POST" enctype="multipart/form-data">
                                    <div class="mb-3">
                                        <label class="form-label">Catégorie *</label>
                                        <select name="category_id" id="category_id" class="form-select" required onchange="loadSubcategories()">
                                            <option value="">-- Sélectionner --</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?php echo $cat['id']; ?>" 
                                                        <?php echo $service['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                                    <?php echo $cat['name']; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="mb-3" id="subcategory-div" style="<?php echo $service['subcategory_id'] ? '' : 'display:none;'; ?>">
                                        <label class="form-label">Sous-catégorie</label>
                                        <select name="subcategory_id" id="subcategory_id" class="form-select">
                                            <option value="">-- Sélectionner --</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Titre *</label>
                                        <input type="text" name="title" class="form-control" required
                                               value="<?php echo htmlspecialchars($service['title']); ?>">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Description *</label>
                                        <textarea name="description" class="form-control" rows="6" required><?php echo htmlspecialchars($service['description']); ?></textarea>
                                    </div>

                                    <div class="row g-3 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Prix (FCFA) *</label>
                                            <input type="number" name="price" class="form-control" required
                                                   value="<?php echo $service['price']; ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Délai (jours) *</label>
                                            <input type="number" name="delivery_time" class="form-control" required
                                                   value="<?php echo $service['delivery_time']; ?>">
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Image du service</label>
                                        <?php if ($service['image']): ?>
                                        <div class="mb-2">
                                            <img src="../uploads/services/<?php echo $service['image']; ?>" 
                                                 class="img-thumbnail" style="max-width: 200px;" alt="">
                                        </div>
                                        <?php endif; ?>
                                        <input type="file" name="image" class="form-control" accept="image/*">
                                        <small class="text-muted">Laissez vide pour conserver l'image actuelle</small>
                                    </div>

                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-success btn-lg">
                                            <i class="fas fa-save me-2"></i>Enregistrer
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function loadSubcategories() {
            const categoryId = document.getElementById('category_id').value;
            if (!categoryId) {
                document.getElementById('subcategory-div').style.display = 'none';
                return;
            }

            fetch(`../api/get-subcategories.php?category_id=${categoryId}`)
                .then(response => response.json())
                .then(data => {
                    const select = document.getElementById('subcategory_id');
                    select.innerHTML = '<option value="">-- Sélectionner --</option>';
                    
                    if (data.length > 0) {
                        data.forEach(sub => {
                            const option = document.createElement('option');
                            option.value = sub.id;
                            option.textContent = sub.name;
                            if (sub.id == <?php echo $service['subcategory_id'] ?? 0; ?>) {
                                option.selected = true;
                            }
                            select.appendChild(option);
                        });
                        document.getElementById('subcategory-div').style.display = 'block';
                    }
                });
        }

        window.addEventListener('load', loadSubcategories);
    </script>
</body>
</html>