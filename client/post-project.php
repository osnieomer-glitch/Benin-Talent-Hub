<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isClient()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$client_id = $_SESSION['user_id'];

// Vérifier l'abonnement
checkSubscription($conn, $client_id);

// Récupérer les catégories
$stmt = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = isset($_POST['category_id']) ? (int) $_POST['category_id'] : null;
    $subcategory_id = isset($_POST['subcategory_id']) && $_POST['subcategory_id'] !== '' ? (int) $_POST['subcategory_id'] : null;
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $budget = $_POST['budget'];
    $deadline = $_POST['deadline'];

    if (!$category_id) {
        $error = "Veuillez sélectionner une catégorie.";
    }

    // Vérification des limites selon l'abonnement
    $stmt = $conn->prepare("SELECT subscription_type FROM users WHERE id = ?");
    $stmt->execute([$client_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user['subscription_type'] === 'free') {
        // Vérifier le nombre de projets ce mois
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM projects 
            WHERE client_id = ? 
            AND MONTH(created_at) = MONTH(CURRENT_DATE())
            AND YEAR(created_at) = YEAR(CURRENT_DATE())
        ");
        $stmt->execute([$client_id]);
        $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        if ($count >= 3) {
            $error = "Limite de 3 projets par mois atteinte. Passez à un plan premium.";
        }
    }
    
    if (!isset($error)) {
        $stmt = $conn->prepare("
            INSERT INTO projects (client_id, category_id, subcategory_id, title, description, budget, deadline, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'open')
        ");
        
        if ($stmt->execute([$client_id, $category_id, $subcategory_id, $title, $description, $budget, $deadline])) {
            $success = "Projet publié avec succès !";
            $project_id = $conn->lastInsertId();
            
            // Rediriger vers les détails du projet
            header("Location: project-details.php?id=" . $project_id);
            exit();
        } else {
            $error = "Erreur lors de la publication du projet";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publier un Projet - Bénin Talent Hub</title>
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
                    <div class="col-lg-10">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white">
                                <h4 class="mb-0">
                                    <i class="fas fa-plus-circle text-primary me-2"></i>
                                    Publier un nouveau projet
                                </h4>
                            </div>
                            <div class="card-body p-4">
                                <?php if (isset($error)): ?>
                                    <div class="alert alert-danger alert-dismissible fade show">
                                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>

                                <?php if (isset($success)): ?>
                                    <div class="alert alert-success alert-dismissible fade show">
                                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>

                                <form method="POST" id="projectForm">
                                    <!-- Step 1: Catégorie -->
                                    <div class="step" id="step1">
                                        <h5 class="mb-4">Étape 1: Choisissez une catégorie</h5>
                                        
                                        <div class="mb-4">
                                            <label class="form-label">Catégorie principale *</label>
                                            <select name="category_id" id="category_id" class="form-select form-select-lg" required onchange="loadSubcategories()">
                                                <option value="">-- Sélectionner une catégorie --</option>
                                                <?php foreach ($categories as $cat): ?>
                                                    <option value="<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="mb-4" id="subcategory_div" style="display: none;">
                                            <label class="form-label">Sous-catégorie (optionnel)</label>
                                            <select name="subcategory_id" id="subcategory_id" class="form-select">
                                                <option value="">-- Sélectionner --</option>
                                            </select>
                                        </div>

                                        <button type="button" class="btn btn-primary" onclick="nextStep(2)">
                                            Suivant <i class="fas fa-arrow-right ms-2"></i>
                                        </button>
                                    </div>

                                    <!-- Step 2: Détails du projet -->
                                    <div class="step" id="step2" style="display: none;">
                                        <h5 class="mb-4">Étape 2: Détails du projet</h5>

                                        <div class="mb-4">
                                            <label class="form-label">Titre du projet *</label>
                                            <input type="text" name="title" class="form-control" required 
                                                   placeholder="Ex: Création d'un site web e-commerce">
                                            <div class="form-text">Soyez clair et précis (50 caractères minimum)</div>
                                        </div>

                                        <div class="mb-4">
                                            <label class="form-label">Description détaillée *</label>
                                            <textarea name="description" class="form-control" rows="8" required 
                                                      placeholder="Décrivez votre projet en détail : objectifs, fonctionnalités attendues, délais, etc."></textarea>
                                            <div class="form-text">Minimum 100 caractères. Plus votre description est détaillée, meilleures seront les candidatures.</div>
                                        </div>

                                        <div class="d-flex gap-2">
                                            <button type="button" class="btn btn-secondary" onclick="prevStep(1)">
                                                <i class="fas fa-arrow-left me-2"></i>Précédent
                                            </button>
                                            <button type="button" class="btn btn-primary" onclick="nextStep(3)">
                                                Suivant <i class="fas fa-arrow-right ms-2"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Step 3: Budget et délai -->
                                    <div class="step" id="step3" style="display: none;">
                                        <h5 class="mb-4">Étape 3: Budget et délai</h5>

                                        <div class="row">
                                            <div class="col-md-6 mb-4">
                                                <label class="form-label">Budget (FCFA) *</label>
                                                <div class="input-group">
                                                    <input type="number" name="budget" class="form-control" required min="5000" 
                                                           placeholder="50000">
                                                    <span class="input-group-text">FCFA</span>
                                                </div>
                                                <div class="form-text">Budget minimum: 5,000 FCFA</div>
                                            </div>

                                            <div class="col-md-6 mb-4">
                                                <label class="form-label">Date limite *</label>
                                                <input type="date" name="deadline" class="form-control" required 
                                                       min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                                                <div class="form-text">Au moins 24h à partir d'aujourd'hui</div>
                                            </div>
                                        </div>

                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i>
                                            <strong>Bon à savoir:</strong> Un budget réaliste et des délais raisonnables attirent plus de candidatures de qualité.
                                        </div>

                                        <div class="d-flex gap-2">
                                            <button type="button" class="btn btn-secondary" onclick="prevStep(2)">
                                                <i class="fas fa-arrow-left me-2"></i>Précédent
                                            </button>
                                            <button type="button" class="btn btn-primary" onclick="nextStep(4)">
                                                Suivant <i class="fas fa-arrow-right ms-2"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Step 4: Récapitulatif -->
                                    <div class="step" id="step4" style="display: none;">
                                        <h5 class="mb-4">Étape 4: Récapitulatif et publication</h5>

                                        <div class="card mb-4">
                                            <div class="card-body">
                                                <h6 class="text-muted mb-3">Aperçu de votre projet</h6>
                                                <div id="project-preview"></div>
                                            </div>
                                        </div>

                                        <div class="form-check mb-4">
                                            <input class="form-check-input" type="checkbox" id="terms" required>
                                            <label class="form-check-label" for="terms">
                                                J'accepte les <a href="../terms.php" target="_blank">conditions d'utilisation</a> et 
                                                la <a href="../privacy.php" target="_blank">politique de confidentialité</a>
                                            </label>
                                        </div>

                                        <div class="d-flex gap-2">
                                            <button type="button" class="btn btn-secondary" onclick="prevStep(3)">
                                                <i class="fas fa-arrow-left me-2"></i>Précédent
                                            </button>
                                            <button type="submit" class="btn btn-success btn-lg">
                                                <i class="fas fa-check me-2"></i>Publier le projet
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Tips Card -->
                        <div class="card border-0 shadow-sm mt-4">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-lightbulb me-2"></i>Conseils pour un projet réussi</h5>
                            </div>
                            <div class="card-body">
                                <ul class="mb-0">
                                    <li class="mb-2">✅ Soyez précis dans votre description</li>
                                    <li class="mb-2">✅ Définissez un budget réaliste</li>
                                    <li class="mb-2">✅ Donnez des délais raisonnables</li>
                                    <li class="mb-2">✅ Mentionnez les compétences requises</li>
                                    <li class="mb-2">✅ Répondez rapidement aux questions des freelancers</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentStep = 1;

        function nextStep(step) {
            // Validation basique avant de passer à l'étape suivante
            const currentStepElement = document.getElementById('step' + currentStep);
            const inputs = currentStepElement.querySelectorAll('input[required], select[required], textarea[required]');
            
            let valid = true;
            inputs.forEach(input => {
                if (!input.value) {
                    input.classList.add('is-invalid');
                    valid = false;
                } else {
                    input.classList.remove('is-invalid');
                }
            });

            if (!valid) {
                alert('Veuillez remplir tous les champs obligatoires');
                return;
            }

            // Mise à jour du récapitulatif à l'étape 4
            if (step === 4) {
                updatePreview();
            }

            document.getElementById('step' + currentStep).style.display = 'none';
            document.getElementById('step' + step).style.display = 'block';
            currentStep = step;

            // Scroll to top
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function prevStep(step) {
            document.getElementById('step' + currentStep).style.display = 'none';
            document.getElementById('step' + step).style.display = 'block';
            currentStep = step;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function loadSubcategories() {
            const categoryId = document.getElementById('category_id').value;
            if (!categoryId) {
                document.getElementById('subcategory_div').style.display = 'none';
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
                        document.getElementById('subcategory_div').style.display = 'block';
                    } else {
                        document.getElementById('subcategory_div').style.display = 'none';
                    }
                });
        }

        function updatePreview() {
            const category = document.getElementById('category_id').selectedOptions[0].text;
            const subcategory = document.getElementById('subcategory_id').selectedOptions[0]?.text || 'N/A';
            const title = document.querySelector('input[name="title"]').value;
            const description = document.querySelector('textarea[name="description"]').value;
            const budget = document.querySelector('input[name="budget"]').value;
            const deadline = document.querySelector('input[name="deadline"]').value;

            const preview = `
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Catégorie:</strong> ${category}</p>
                        <p><strong>Sous-catégorie:</strong> ${subcategory}</p>
                        <p><strong>Budget:</strong> ${parseInt(budget).toLocaleString()} FCFA</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Date limite:</strong> ${new Date(deadline).toLocaleDateString('fr-FR')}</p>
                    </div>
                </div>
                <hr>
                <h6>${title}</h6>
                <p class="text-muted">${description}</p>
            `;

            document.getElementById('project-preview').innerHTML = preview;
        }

        // Validation du formulaire
        document.getElementById('projectForm').addEventListener('submit', function(e) {
            const terms = document.getElementById('terms');
            if (!terms.checked) {
                e.preventDefault();
                alert('Vous devez accepter les conditions d\'utilisation');
            }
        });
    </script>
</body>
</html>