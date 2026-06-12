<?php
// Page Confidentialité
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confidentialité - Bénin Talent Hub</title>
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

    <header class="py-5 bg-primary text-white text-center">
        <div class="container">
            <h1 class="display-5 fw-bold">Politique de confidentialité</h1>
            <p class="lead mt-3">Comment nous collectons et protégeons vos données personnelles.</p>
        </div>
    </header>

    <main class="py-5">
        <div class="container">
            <section class="mb-5">
                <h2>Collecte des informations</h2>
                <p>Nous collectons les informations nécessaires à l'inscription, à la gestion du compte et à l'utilisation de nos services. Cela inclut le nom, l'adresse e-mail, le type de compte et les données de profil.</p>
            </section>
            <section class="mb-5">
                <h2>Utilisation des données</h2>
                <p>Vos données sont utilisées pour améliorer votre expérience, gérer votre compte, envoyer des notifications et proposer des services adaptés.</p>
            </section>
            <section class="mb-5">
                <h2>Protection des données</h2>
                <p>Nous utilisons des mesures de sécurité pour protéger vos informations personnelles. Nous ne partageons pas vos données avec des partenaires externes sans votre consentement.</p>
            </section>
            <section class="mb-5">
                <h2>Cookies</h2>
                <p>La plateforme peut utiliser des cookies pour mémoriser vos préférences et améliorer la navigation.</p>
            </section>
            <section>
                <h2>Vos droits</h2>
                <p>Vous pouvez demander la modification ou la suppression de vos données en nous contactant via la page Contact.</p>
            </section>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
