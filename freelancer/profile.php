<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isFreelancer()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$freelancer_id = $_SESSION['user_id'];

// Récupérer les infos utilisateur
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$freelancer_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$error = '';

// Récupérer le profil freelancer
$stmt = $conn->prepare("
    SELECT fp.*, c.name as category_name 
    FROM freelancer_profiles fp
    LEFT JOIN categories c ON fp.category_id = c.id
    WHERE fp.user_id = ?
");
$stmt->execute([$freelancer_id]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer les sous-catégories sélectionnées
$selected_subcategories = [];
if ($profile) {
    $stmt = $conn->prepare("
        SELECT subcategory_id 
        FROM freelancer_subcategories 
        WHERE freelancer_id = ?
    ");
    $stmt->execute([$profile['id']]);
    $selected_subcategories = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Récupérer toutes les catégories
$stmt = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_basic') {
        // Mise à jour des infos de base
        $full_name = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        
        // Valider le téléphone s'il est fourni
        if (!isValidPhone($phone)) {
            $error = "Format de téléphone invalide. Utilisez +229XXXXXXXXXX ou 10 chiffres sans espaces.";
        }
        
        if (!$error) {
            // Upload photo de profil
            $profile_photo = $user['profile_photo'];
            if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === 0) {
                $uploaded = uploadFile($_FILES['profile_photo'], 'profiles');
                if ($uploaded) {
                    if ($profile_photo && file_exists("../uploads/profiles/" . $profile_photo)) {
                        unlink("../uploads/profiles/" . $profile_photo);
                    }
                    $profile_photo = $uploaded;
                }
            }

            $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, profile_photo = ? WHERE id = ?");
            if ($stmt->execute([$full_name, $email, $phone, $profile_photo, $freelancer_id])) {
                $success = "Informations de base mises à jour";
                // Recharger
                $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$freelancer_id]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            }
        }
    }
    elseif ($action === 'update_profile') {
        // Mise à jour du profil professionnel
        $category_id = $_POST['category_id'];
        $bio = sanitize($_POST['bio']);
        $skills = sanitize($_POST['skills']);
        $hourly_rate = $_POST['hourly_rate'];
        
        // Upload portfolio
        $portfolio_file = $profile['portfolio_file'] ?? null;
        if (isset($_FILES['portfolio_file']) && $_FILES['portfolio_file']['error'] === 0) {
            $uploaded = uploadFile($_FILES['portfolio_file'], 'portfolios');
            if ($uploaded) {
                if ($portfolio_file && file_exists("../uploads/portfolios/" . $portfolio_file)) {
                    unlink("../uploads/portfolios/" . $portfolio_file);
                }
                $portfolio_file = $uploaded;
            }
        }
        
        if ($profile) {
            // Update
            $stmt = $conn->prepare("
                UPDATE freelancer_profiles 
                SET category_id = ?, bio = ?, skills = ?, hourly_rate = ?, portfolio_file = ?
                WHERE user_id = ?
            ");
            $stmt->execute([$category_id, $bio, $skills, $hourly_rate, $portfolio_file, $freelancer_id]);
            $profile_id = $profile['id'];
        } else {
            // Insert
            $stmt = $conn->prepare("
                INSERT INTO freelancer_profiles (user_id, category_id, bio, skills, hourly_rate, portfolio_file)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$freelancer_id, $category_id, $bio, $skills, $hourly_rate, $portfolio_file]);
            $profile_id = $conn->lastInsertId();
        }
        
        // Gérer les sous-catégories
        if (isset($_POST['subcategories'])) {
            // Supprimer les anciennes
            $stmt = $conn->prepare("DELETE FROM freelancer_subcategories WHERE freelancer_id = ?");
            $stmt->execute([$profile_id]);
            
            // Ajouter les nouvelles
            foreach ($_POST['subcategories'] as $subcat_id) {
                $stmt = $conn->prepare("INSERT INTO freelancer_subcategories (freelancer_id, subcategory_id) VALUES (?, ?)");
                $stmt->execute([$profile_id, $subcat_id]);
            }
        }
        
        $success = "Profil professionnel mis à jour avec succès !";
        
        // Recharger le profil
        $stmt = $conn->prepare("
            SELECT fp.*, c.name as category_name 
            FROM freelancer_profiles fp
            LEFT JOIN categories c ON fp.category_id = c.id
            WHERE fp.user_id = ?
        ");
        $stmt->execute([$freelancer_id]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Recharger les sous-catégories
        $stmt = $conn->prepare("SELECT subcategory_id FROM freelancer_subcategories WHERE freelancer_id = ?");
        $stmt->execute([$profile['id']]);
        $selected_subcategories = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}

// Calculer le pourcentage de complétion
$completion = 0;
if ($user['profile_photo']) $completion += 15;
if ($user['phone']) $completion += 10;
if ($profile) {
    if ($profile['category_id']) $completion += 15;
    if ($profile['bio']) $completion += 20;
    if ($profile['skills']) $completion += 15;
    if ($profile['hourly_rate']) $completion += 15;
    if ($profile['portfolio_file']) $completion += 10;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - Bénin Talent Hub</title>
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
                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if (isset($error) && $error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row g-4">
                    <!-- Left Column -->
                    <div class="col-lg-8">
                        <h2 class="mb-4">Mon Profil Professionnel</h2>

                        <!-- Profile Completion -->
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5 class="mb-0">Complétion du profil</h5>
                                    <span class="badge bg-<?php echo $completion < 50 ? 'danger' : ($completion < 80 ? 'warning' : 'success'); ?> fs-6">
                                        <?php echo $completion; ?>%
                                    </span>
                                </div>
                                <div class="progress" style="height: 10px;">
                                    <div class="progress-bar bg-<?php echo $completion < 50 ? 'danger' : ($completion < 80 ? 'warning' : 'success'); ?>" 
                                         style="width: <?php echo $completion; ?>%"></div>
                                </div>
                                <?php if ($completion < 100): ?>
                                <small class="text-muted mt-2 d-block">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Complétez votre profil à 100% pour maximiser vos chances de trouver des projets
                                </small>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Basic Information -->
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Informations de base</h5>
                            </div>
                            <div class="card-body p-4">
                                <form method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="action" value="update_basic">
                                    
                                    <div class="text-center mb-4">
                                        <div class="position-relative d-inline-block">
                                            <img src="<?php echo $user['profile_photo'] ? '../uploads/profiles/'.$user['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                                 class="rounded-circle border border-3 border-success mb-3" 
                                                 width="150" height="150" 
                                                 id="profile-preview" 
                                                 alt="Photo de profil">
                                            <label for="profile_photo" class="position-absolute bottom-0 end-0 btn btn-success btn-sm rounded-circle" 
                                                   style="width: 40px; height: 40px; cursor: pointer;">
                                                <i class="fas fa-camera"></i>
                                            </label>
                                        </div>
                                        <input type="file" name="profile_photo" id="profile_photo" class="d-none" 
                                               accept="image/*" onchange="previewProfileImage(this)">
                                        <div class="text-muted small">JPG, PNG ou GIF. Max 2MB</div>
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Nom complet *</label>
                                            <input type="text" name="full_name" class="form-control" 
                                                   value="<?php echo $user['full_name']; ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Email *</label>
                                            <input type="email" name="email" class="form-control" 
                                                   value="<?php echo $user['email']; ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Téléphone</label>
                                            <div class="input-group">
                                                <span class="input-group-text">+229</span>
                                                <input type="tel" name="phone" class="form-control" 
                                                       placeholder="XXXXXXXXXX" inputmode="numeric"
                                                       pattern="^[0-9]{10}$"
                                                       value="<?php echo htmlspecialchars(formatPhone($_POST['phone'] ?? $user['phone'])); ?>">
                                            </div>
                                            <div class="form-text">Format : 10 chiffres sans espaces</div>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-success">
                                                <i class="fas fa-save me-2"></i>Enregistrer les modifications
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Professional Profile -->
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Profil Professionnel</h5>
                            </div>
                            <div class="card-body p-4">
                                <form method="POST" enctype="multipart/form-data" id="professionalForm">
                                    <input type="hidden" name="action" value="update_profile">
                                    
                                    <!-- Category -->
                                    <div class="mb-4">
                                        <label class="form-label">Catégorie principale *</label>
                                        <select name="category_id" id="category_id" class="form-select" required onchange="loadSubcategories()">
                                            <option value="">-- Sélectionner une catégorie --</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?php echo $cat['id']; ?>" 
                                                        <?php echo ($profile && $profile['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                                    <?php echo $cat['name']; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="form-text">Choisissez votre domaine d'expertise principal</div>
                                    </div>

                                    <!-- Subcategories -->
                                    <div class="mb-4" id="subcategories-section" style="<?php echo !$profile || !$profile['category_id'] ? 'display:none;' : ''; ?>">
                                        <label class="form-label">Spécialisations (optionnel)</label>
                                        <div id="subcategories-list" class="border rounded p-3">
                                            <div class="text-muted text-center">
                                                <i class="fas fa-spinner fa-spin"></i> Chargement...
                                            </div>
                                        </div>
                                        <div class="form-text">Sélectionnez vos domaines de spécialisation</div>
                                    </div>

                                    <!-- Bio -->
                                    <div class="mb-4">
                                        <label class="form-label">Présentation *</label>
                                        <textarea name="bio" class="form-control" rows="6" required 
                                                  placeholder="Présentez-vous, parlez de votre expérience, vos compétences..."><?php echo $profile['bio'] ?? ''; ?></textarea>
                                        <div class="form-text">
                                            <span id="bio-count">0</span> caractères. Minimum 100 caractères recommandés.
                                        </div>
                                    </div>

                                    <!-- Skills -->
                                    <div class="mb-4">
                                        <label class="form-label">Compétences *</label>
                                        <input type="text" name="skills" class="form-control" 
                                               value="<?php echo $profile['skills'] ?? ''; ?>" 
                                               placeholder="Ex: PHP, WordPress, Design graphique, SEO..."
                                               required>
                                        <div class="form-text">Séparez les compétences par des virgules</div>
                                    </div>

                                    <!-- Hourly Rate -->
                                    <div class="mb-4">
                                        <label class="form-label">Tarif horaire *</label>
                                        <div class="input-group">
                                            <input type="number" name="hourly_rate" class="form-control" 
                                                   value="<?php echo $profile['hourly_rate'] ?? ''; ?>" 
                                                   min="500" step="500" required>
                                            <span class="input-group-text">FCFA/heure</span>
                                        </div>
                                        <div class="form-text">Tarif indicatif. Vous pourrez négocier pour chaque projet.</div>
                                    </div>

                                    <!-- Portfolio Upload -->
                                    <div class="mb-4">
                                        <label class="form-label">Portfolio (PDF)</label>
                                        <?php if ($profile && $profile['portfolio_file']): ?>
                                        <div class="alert alert-info mb-2">
                                            <i class="fas fa-file-pdf me-2"></i>
                                            Portfolio actuel: 
                                            <a href="../uploads/portfolios/<?php echo $profile['portfolio_file']; ?>" target="_blank">
                                                Télécharger
                                            </a>
                                        </div>
                                        <?php endif; ?>
                                        <input type="file" name="portfolio_file" class="form-control" accept=".pdf">
                                        <div class="form-text">Format PDF uniquement. Max 5MB. Optionnel mais recommandé.</div>
                                    </div>

                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-success btn-lg">
                                            <i class="fas fa-save me-2"></i>Enregistrer le profil
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary" onclick="previewProfile()">
                                            <i class="fas fa-eye me-2"></i>Prévisualiser
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div class="col-lg-4">
                        <!-- Profile Tips -->
                        <div class="card border-0 shadow-sm mb-4 bg-light">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">
                                    <i class="fas fa-lightbulb me-2"></i>Conseils pour un bon profil
                                </h5>
                            </div>
                            <div class="card-body">
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-3">
                                        <i class="fas fa-check-circle text-success me-2"></i>
                                        <strong>Photo professionnelle</strong><br>
                                        <small class="text-muted">Utilisez une photo claire et professionnelle</small>
                                    </li>
                                    <li class="mb-3">
                                        <i class="fas fa-check-circle text-success me-2"></i>
                                        <strong>Présentation détaillée</strong><br>
                                        <small class="text-muted">Décrivez votre expérience et vos compétences</small>
                                    </li>
                                    <li class="mb-3">
                                        <i class="fas fa-check-circle text-success me-2"></i>
                                        <strong>Compétences précises</strong><br>
                                        <small class="text-muted">Listez vos compétences techniques</small>
                                    </li>
                                    <li class="mb-3">
                                        <i class="fas fa-check-circle text-success me-2"></i>
                                        <strong>Tarifs réalistes</strong><br>
                                        <small class="text-muted">Fixez un tarif cohérent avec le marché</small>
                                    </li>
                                    <li class="mb-0">
                                        <i class="fas fa-check-circle text-success me-2"></i>
                                        <strong>Portfolio à jour</strong><br>
                                        <small class="text-muted">Montrez vos meilleurs travaux</small>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <!-- Profile Stats -->
                        <?php if ($profile): ?>
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Statistiques du profil</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <small class="text-muted d-block">Note moyenne</small>
                                    <div class="text-warning fs-4">
                                        <?php 
                                        $rating = $profile['rating'];
                                        for ($i = 0; $i < 5; $i++): 
                                            echo $i < $rating ? '★' : '☆';
                                        endfor;
                                        ?>
                                        <span class="text-dark fs-6">(<?php echo number_format($rating, 1); ?>)</span>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <small class="text-muted d-block">Projets complétés</small>
                                    <h4 class="mb-0"><?php echo $profile['total_projects']; ?></h4>
                                </div>
                                <div>
                                    <small class="text-muted d-block">Membre depuis</small>
                                    <strong><?php echo date('F Y', strtotime($user['created_at'])); ?></strong>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Account Verification -->
                        <?php if (!$user['is_verified']): ?>
                        <div class="card border-0 shadow-sm border-warning">
                            <div class="card-body text-center p-4">
                                <i class="fas fa-shield-alt fa-3x text-warning mb-3"></i>
                                <h5>Compte non vérifié</h5>
                                <p class="text-muted small">
                                    Vérifiez votre compte pour gagner la confiance des clients et accéder à plus d'opportunités.
                                </p>
                                <a href="../auth/verify-account.php" class="btn btn-warning w-100">
                                    <i class="fas fa-check-circle me-2"></i>Vérifier mon compte
                                </a>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="card border-0 shadow-sm border-success">
                            <div class="card-body text-center p-4">
                                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                <h5 class="text-success">Compte vérifié</h5>
                                <p class="text-muted small mb-0">
                                    Votre compte est vérifié. Vous inspirez confiance aux clients !
                                </p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Preview profile image
        function previewProfileImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('profile-preview').src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        const phoneInput = document.querySelector('input[name="phone"]');
        if (phoneInput) {
            phoneInput.addEventListener('input', function() {
                let numbers = this.value.replace(/\D/g, '').slice(0, 10);
                this.value = numbers.replace(/(\d{2})(?=\d)/g, '$1 ').trim();
            });
        }

        // Character counter for bio
        document.querySelector('textarea[name="bio"]')?.addEventListener('input', function(e) {
            document.getElementById('bio-count').textContent = e.target.value.length;
        });

        // Initialize bio counter
        const bioTextarea = document.querySelector('textarea[name="bio"]');
        if (bioTextarea) {
            document.getElementById('bio-count').textContent = bioTextarea.value.length;
        }

        // Load subcategories when category changes
        function loadSubcategories() {
            const categoryId = document.getElementById('category_id').value;
            
            if (!categoryId) {
                document.getElementById('subcategories-section').style.display = 'none';
                return;
            }

            document.getElementById('subcategories-section').style.display = 'block';
            document.getElementById('subcategories-list').innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin"></i> Chargement...</div>';

            fetch(`../api/get-subcategories.php?category_id=${categoryId}`)
                .then(response => response.json())
                .then(data => {
                    let html = '';
                    
                    if (data.length > 0) {
                        data.forEach(sub => {
                            const isChecked = <?php echo json_encode($selected_subcategories); ?>.includes(sub.id.toString());
                            html += `
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="subcategories[]" 
                                           value="${sub.id}" id="sub_${sub.id}" ${isChecked ? 'checked' : ''}>
                                    <label class="form-check-label" for="sub_${sub.id}">
                                        ${sub.name}
                                    </label>
                                </div>
                            `;
                        });
                    } else {
                        html = '<p class="text-muted mb-0">Aucune sous-catégorie disponible</p>';
                    }
                    
                    document.getElementById('subcategories-list').innerHTML = html;
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('subcategories-list').innerHTML = '<p class="text-danger">Erreur de chargement</p>';
                });
        }

        // Load subcategories on page load if category is selected
        window.addEventListener('load', function() {
            const categoryId = document.getElementById('category_id').value;
            if (categoryId) {
                loadSubcategories();
            }
        });

        // Preview profile
        function previewProfile() {
            alert('Fonctionnalité de prévisualisation à venir');
        }

        // Form validation
        document.getElementById('professionalForm')?.addEventListener('submit', function(e) {
            const bio = document.querySelector('textarea[name="bio"]').value;
            if (bio.length < 100) {
                if (!confirm('Votre présentation est courte (moins de 100 caractères). Voulez-vous continuer ?')) {
                    e.preventDefault();
                }
            }
        });
    </script>
</body>
</html>