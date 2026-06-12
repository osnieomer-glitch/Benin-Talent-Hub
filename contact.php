<?php
// Page Contact
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - Bénin Talent Hub</title>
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
                    <li class="nav-item"><a class="nav-link active" href="contact.php">Contact</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <header class="py-5 bg-primary text-white text-center">
        <div class="container">
            <h1 class="display-5 fw-bold">Contactez-nous</h1>
            <p class="lead mt-3">Une question ? Une suggestion ? Notre équipe est là pour vous aider.</p>
        </div>
    </header>

    <main class="py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="p-4 bg-light rounded shadow-sm h-100">
                        <h3>Nos coordonnées</h3>
                        <p class="text-muted">Vous pouvez nous écrire ou nous appeler selon ce qui vous convient le mieux.</p>
                        <ul class="list-unstyled mt-4">
                            <li class="mb-3"><i class="fas fa-map-marker-alt text-primary me-2"></i>Cotonou, Bénin</li>
                            <li class="mb-3"><i class="fas fa-phone text-primary me-2"></i>+229 0153524841</li>
                            <li class="mb-3"><i class="fas fa-envelope text-primary me-2"></i>contact@freelancebenin.com</li>
                        </ul>

                        <div class="mt-4">
                            <h5>Horaires</h5>
                            <p class="text-muted mb-1">Lundi - Vendredi : 9h00 - 18h00</p>
                            <p class="text-muted">Samedi : 10h00 - 14h00</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <h3>Envoyez-nous un message</h3>
                            <form action="#" method="post" class="mt-4">
                                <div class="mb-3">
                                    <label class="form-label">Nom complet</label>
                                    <input type="text" class="form-control" placeholder="Votre nom" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Adresse e-mail</label>
                                    <input type="email" class="form-control" placeholder="email@exemple.com" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Objet</label>
                                    <input type="text" class="form-control" placeholder="Sujet de votre demande" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Message</label>
                                    <textarea class="form-control" rows="5" placeholder="Écrivez votre message ici..." required></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Envoyer le message</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
