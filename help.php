<?php
// Page Aide
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aide - Bénin Talent Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center fw-bold text-primary" href="index.php">
                <img src="images/logo.png" alt="Bénin Talent Hub" width="42" height="42" class="me-2" style="object-fit: cover;">
                <span>Bénin Talent Hub</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Accueil</a></li>
                    <li class="nav-item"><a class="nav-link" href="about.php">À propos</a></li>
                    <li class="nav-item"><a class="nav-link" href="blog.php">Blog</a></li>
                    <li class="nav-item"><a class="nav-link" href="careers.php">Carrières</a></li>
                    <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <header class="py-5 bg-info text-white text-center">
        <div class="container">
            <h1 class="display-5 fw-bold">Centre d'aide</h1>
            <p class="lead mt-3">Trouver rapidement de l'aide pour utiliser la plateforme Bénin Talent Hub.</p>
        </div>
    </header>

    <main class="py-5">
        <div class="container">
            <div class="row gy-4">
                <div class="col-lg-8">
                    <h2>Besoin d'assistance ?</h2>
                    <p>Notre équipe support est à votre disposition pour répondre aux questions techniques, ajouter un service, ou résoudre les problèmes d’accès.</p>
                    <div class="row g-3 mt-3">
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body">
                                    <h5 class="card-title">FAQ</h5>
                                    <p class="card-text text-muted">Consultez notre foire aux questions pour des réponses immédiates.</p>
                                    <a href="faq.php" class="stretched-link text-primary">Voir la FAQ</a>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body">
                                    <h5 class="card-title">Support en ligne</h5>
                                    <p class="card-text text-muted">Ouvrez un ticket ou envoyez-nous un message via la page contact.</p>
                                    <a href="contact.php" class="stretched-link text-primary">Contacter le support</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="bg-light rounded p-4 shadow-sm">
                        <h4 class="mb-3">Informations utiles</h4>
                        <p class="text-muted"><i class="fas fa-envelope text-primary me-2"></i>contact@freelancebenin.com</p>
                        <p class="text-muted"><i class="fas fa-phone text-primary me-2"></i>+229 0153524841</p>
                        <p class="text-muted"><i class="fas fa-clock text-primary me-2"></i>Lun - Ven : 9h00 - 18h00</p>
                    </div>
                </div>
            </div>

            <section class="mt-5">
                <h2>Informations rapides</h2>
                <div class="row g-4 mt-3">
                    <div class="col-md-4">
                        <div class="border rounded p-4 h-100">
                            <h5>Partagez un problème</h5>
                            <p class="text-muted">Si vous rencontrez un bug ou une erreur, décrivez-le en détail.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-4 h-100">
                            <h5>Modification de compte</h5>
                            <p class="text-muted">Vous voulez changer vos informations ? Allez dans votre profil.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-4 h-100">
                            <h5>Guide démarrage</h5>
                            <p class="text-muted">Découvrez comment publier un projet ou proposer vos services.</p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
