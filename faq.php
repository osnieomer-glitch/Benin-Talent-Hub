<?php
// Page FAQ
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ - Bénin Talent Hub</title>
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

    <header class="py-5 bg-secondary text-white text-center">
        <div class="container">
            <h1 class="display-5 fw-bold">Foire aux questions</h1>
            <p class="lead mt-3">Trouvez rapidement des réponses aux questions les plus fréquentes.</p>
        </div>
    </header>

    <main class="py-5">
        <div class="container">
            <div class="accordion" id="faqAccordion">
                <div class="accordion-item">
                    <h2 class="accordion-header" id="faqOne">
                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faqOneContent" aria-expanded="true" aria-controls="faqOneContent">
                            Comment publier un projet ?
                        </button>
                    </h2>
                    <div id="faqOneContent" class="accordion-collapse collapse show" aria-labelledby="faqOne" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            Connectez-vous en tant que client, puis cliquez sur "Poster un projet". Remplissez les détails et publiez pour recevoir rapidement des candidatures.
                        </div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header" id="faqTwo">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqTwoContent" aria-expanded="false" aria-controls="faqTwoContent">
                            Comment contacter un freelance ?
                        </button>
                    </h2>
                    <div id="faqTwoContent" class="accordion-collapse collapse" aria-labelledby="faqTwo" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            Ouvrez le profil du freelance ou le service, puis utilisez le bouton de contact pour envoyer un message direct.
                        </div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header" id="faqThree">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqThreeContent" aria-expanded="false" aria-controls="faqThreeContent">
                            Comment accepter une candidature ?
                        </button>
                    </h2>
                    <div id="faqThreeContent" class="accordion-collapse collapse" aria-labelledby="faqThree" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            En tant que client, allez dans "Mes projets", choisissez le projet, puis acceptez l'application la plus adaptée à vos besoins.
                        </div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header" id="faqFour">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqFourContent" aria-expanded="false" aria-controls="faqFourContent">
                            Puis-je modifier mon profil ?
                        </button>
                    </h2>
                    <div id="faqFourContent" class="accordion-collapse collapse" aria-labelledby="faqFour" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            Oui. Connectez-vous à votre tableau de bord et cliquez sur "Profil" pour mettre à jour vos informations.
                        </div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header" id="faqFive">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqFiveContent" aria-expanded="false" aria-controls="faqFiveContent">
                            Comment fonctionnent les abonnements ?
                        </button>
                    </h2>
                    <div id="faqFiveContent" class="accordion-collapse collapse" aria-labelledby="faqFive" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            Les abonnements donnent accès à des fonctionnalités avancées : plus de projets, visibilité augmentée et support prioritaire.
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
