<?php
// Page Conditions d'utilisation
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conditions - Bénin Talent Hub</title>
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

    <header class="py-5 bg-dark text-white text-center">
        <div class="container">
            <h1 class="display-5 fw-bold">Conditions d'utilisation</h1>
            <p class="lead mt-3">Lisez les règles d'utilisation de la plateforme Bénin Talent Hub.</p>
        </div>
    </header>

    <main class="py-5">
        <div class="container">
            <section class="mb-5">
                <h2>1. Acceptation des conditions</h2>
                <p>En utilisant Bénin Talent Hub, vous acceptez nos conditions d'utilisation. Ces règles régissent votre accès à la plateforme et votre comportement sur celle-ci.</p>
            </section>
            <section class="mb-5">
                <h2>2. Utilisation de la plateforme</h2>
                <p>Vous devez fournir des informations sincères et respecter les autres utilisateurs. Toute utilisation frauduleuse, diffamatoire ou illégale est strictement interdite.</p>
            </section>
            <section class="mb-5">
                <h2>3. Contenu et responsabilités</h2>
                <p>Vous restez responsable du contenu que vous publiez. Bénin Talent Hub se réserve le droit de retirer tout contenu inapproprié.</p>
            </section>
            <section class="mb-5">
                <h2>4. Paiements et engagements</h2>
                <p>Toute transaction doit respecter les conditions de paiement définies sur la plateforme. Les engagements entre clients et freelances sont de leur seule responsabilité.</p>
            </section>
            <section>
                <h2>5. Modifications des conditions</h2>
                <p>Bénin Talent Hub peut modifier ces conditions à tout moment. Les utilisateurs seront informés des changements via la plateforme ou par email.</p>
            </section>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
