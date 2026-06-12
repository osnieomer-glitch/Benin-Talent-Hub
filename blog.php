<?php
// Page Blog
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog - Bénin Talent Hub</title>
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
                    <li class="nav-item"><a class="nav-link active" href="blog.php">Blog</a></li>
                    <li class="nav-item"><a class="nav-link" href="careers.php">Carrières</a></li>
                    <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <header class="py-5 bg-secondary text-white text-center">
        <div class="container">
            <h1 class="display-5 fw-bold">Blog</h1>
            <p class="lead mt-3">Nos conseils pour réussir vos projets, trouver des freelances, et lancer votre activité.</p>
        </div>
    </header>

    <main class="py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <article class="card h-100 border-0 shadow-sm">
                        <img src="images/blog-1.jpg" class="card-img-top" alt="Conseils de freelancing">
                        <div class="card-body">
                            <h5 class="card-title">5 astuces pour réussir avec un freelance</h5>
                            <p class="card-text text-muted">Découvrez comment choisir le bon freelance, clarifier vos objectifs et garantir une livraison de qualité.</p>
                            <a href="#" class="stretched-link text-primary">Lire la suite</a>
                        </div>
                    </article>
                </div>
                <div class="col-lg-4">
                    <article class="card h-100 border-0 shadow-sm">
                        <img src="images/blog-2.jpg" class="card-img-top" alt="Création de profil">
                        <div class="card-body">
                            <h5 class="card-title">Comment soigner votre profil freelance</h5>
                            <p class="card-text text-muted">Améliorez votre visibilité grâce à un portfolio clair, un titre précis et des témoignages clients.</p>
                            <a href="#" class="stretched-link text-primary">Lire la suite</a>
                        </div>
                    </article>
                </div>
                <div class="col-lg-4">
                    <article class="card h-100 border-0 shadow-sm">
                        <img src="images/blog-3.jpg" class="card-img-top" alt="Paiement sécurisé">
                        <div class="card-body">
                            <h5 class="card-title">Sécuriser vos paiements en ligne</h5>
                            <p class="card-text text-muted">Conseils pratiques pour utiliser les outils de paiement et éviter les litiges.</p>
                            <a href="#" class="stretched-link text-primary">Lire la suite</a>
                        </div>
                    </article>
                </div>
            </div>

            <div class="text-center mt-5">
                <a href="#" class="btn btn-primary btn-lg">Voir tous les articles</a>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
