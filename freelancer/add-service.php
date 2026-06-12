<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isFreelancer()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$freelancer_id = $_SESSION['user_id'];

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
    
    // Upload image
    $image = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $image = uploadFile($_FILES['image'], 'services');
    }
    
    $stmt = $conn->prepare("
        INSERT INTO services (freelancer_id, category_id, subcategory_id, title, description, price, delivery_time, image, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')
    ");
    
    if ($stmt->execute([$freelancer_id, $category_id, $subcategory_id, $title, $description, $price, $delivery_time, $image])) {
        redirect('services.php');
    } else {
        $error = "Erreur lors de la création du service";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un Service - Bénin Talent Hub</title>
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
                            <h2>Créer un nouveau service</h2>
                            <a href="services.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Retour
                            </a>
                        </div>

                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-4">
                                <form method="POST" enctype="multipart/form-data">
                                    <!-- Category -->
                                    <div class="mb-4">
                                        <label class="form-label">Catégorie *</label>
                                        <select name="category_id" id="category_id" class="form-select" required 
                                                onchange="loadSubcategories()">
                                            <option value="">-- Sélectionner --</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <!-- Subcategory -->
                                    <div class="mb-4" id="subcategory-div" style="display:none;">
                                        <label class="form-label">Sous-catégorie</label>
                                        <select name="subcategory_id" id="subcategory_id" class="form-select">
                                            <option value="">-- Sélectionner --</option>
                                        </select>
                                    </div>

                                    <!-- Title -->
                                    <div class="mb-4">
                                        <label class="form-label">Titre du service *</label>
                                        <input type="text" name="title" class="form-control" required
                                               placeholder="Ex: Je créerai votre site web professionnel">
                                        <div class="form-text">Soyez clair et attractif</div>
                                    </div>

                                    <!-- Description -->
                                    <div class="mb-4">
                                        <label class="form-label">Description détaillée *</label>
                                        <textarea name="description" class="form-control" rows="8" required
                                                  placeholder="Décrivez votre service en détail..."></textarea>
                                        <div class="form-text">Expliquez ce que vous offrez, votre processus, etc.</div>
                                    </div>

                                    <!-- Price & Delivery -->
                                    <div class="row g-3 mb-4">
                                        <div class="col-md-6">
                                            <label class="form-label">Prix (FCFA) *</label>
                                            <div class="input-group">
                                                <input type="number" name="price" class="form-control" 
                                                       min="1000" step="500" required>
                                                <span class="input-group-text">FCFA</span>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Délai de livraison *</label>
                                            <div class="input-group">
                                                <input type="number" name="delivery_time" class="form-control" 
                                                       min="1" required>
                                                <span class="input-group-text">jours</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Image -->
                                    <div class="mb-4">
                                        <label class="form-label">Image du service</label>
                                        <input type="file" name="image" class="form-control" accept="image/*">
                                        <div class="form-text">JPG, PNG ou GIF. Recommandé: 800x600px</div>
                                    </div>

                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-success btn-lg">
                                            <i class="fas fa-check me-2"></i>Publier le service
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
                            select.innerHTML += `<option value="${sub.id}">${sub.name}</option>`;
                        });
                        document.getElementById('subcategory-div').style.display = 'block';
                    } else {
                        document.getElementById('subcategory-div').style.display = 'none';
                    }
                });
        }
    </script>
</body>
</html>