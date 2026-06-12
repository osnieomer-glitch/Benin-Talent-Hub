<?php
// Page À propos
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>À propos - Bénin Talent Hub</title>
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
                    <li class="nav-item"><a class="nav-link active" href="about.php">À propos</a></li>
                    <li class="nav-item"><a class="nav-link" href="blog.php">Blog</a></li>
                    <li class="nav-item"><a class="nav-link" href="careers.php">Carrières</a></li>
                    <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <header class="py-5 bg-primary text-white text-center">
        <div class="container">
            <h1 class="display-5 fw-bold">À propos de Bénin Talent Hub</h1>
            <p class="lead mt-3">Nous mettons en relation les meilleurs talents du Bénin avec des entreprises et des porteurs de projets exigeants.</p>
        </div>
    </header>

    <main class="py-5">
        <div class="container">
            <div class="row align-items-center gy-4">
                <div class="col-lg-6">
                    <h2>Notre mission</h2>
                    <p>Bénin Talent Hub est une plateforme dédiée à la promotion des talents locaux et à l'accélération des projets. Nous aidons les clients à trouver rapidement des compétences qualifiées, et nous permettons aux talents de vendre leurs services en toute confiance.</p>
                    <ul class="list-unstyled mt-4">
                        <li class="mb-3"><i class="fas fa-check-circle text-primary me-2"></i>Connexion simple entre clients et freelances.</li>
                        <li class="mb-3"><i class="fas fa-check-circle text-primary me-2"></i>Un environnement sécurisé pour les paiements et la communication.</li>
                        <li class="mb-3"><i class="fas fa-check-circle text-primary me-2"></i>Visibilité pour les compétences locales et l'entrepreneuriat digital.</li>
                    </ul>
                </div>
                <div class="col-lg-6">
                    <div class="p-4 bg-light rounded shadow-sm">
                        <h3>Nos valeurs</h3>
                        <p class="text-muted">Simplicité, transparence, respect et qualité sont les piliers de notre service.</p>
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="border rounded p-3 h-100">
                                    <h4 class="mb-2 text-primary">+1 200</h4>
                                    <p class="mb-0">Talents inscrits</p>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="border rounded p-3 h-100">
                                    <h4 class="mb-2 text-primary">+4 500</h4>
                                    <p class="mb-0">Projets publiés</p>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="border rounded p-3 h-100">
                                    <h4 class="mb-2 text-primary">98%</h4>
                                    <p class="mb-0">Clients satisfaits</p>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="border rounded p-3 h-100">
                                    <h4 class="mb-2 text-primary">24/7</h4>
                                    <p class="mb-0">Support disponible</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <section class="mt-5">
                <h2>Pourquoi nous choisir ?</h2>
                <div class="row g-4 mt-3">
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body">
                                <h5 class="card-title">Expertise locale</h5>
                                <p class="card-text text-muted">Découvrez des freelances Béninois compétents et disponibles pour vos besoins.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body">
                                <h5 class="card-title">Processus rapide</h5>
                                <p class="card-text text-muted">Publiez un projet, recevez des propositions, et démarrez rapidement.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body">
                                <h5 class="card-title">Support dédié</h5>
                                <p class="card-text text-muted">Nous vous accompagnons à chaque étape du projet.</p>
                            </div>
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
