<?php
// Page Carrières
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrières - Bénin Talent Hub</title>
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
                    <li class="nav-item"><a class="nav-link active" href="careers.php">Carrières</a></li>
                    <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <header class="py-5 bg-light text-center">
        <div class="container">
            <h1 class="display-5 fw-bold">Rejoignez notre équipe</h1>
            <p class="lead mt-3">Nous recrutons des profils dynamiques pour accompagner la croissance de Bénin Talent Hub.</p>
        </div>
    </header>

    <main class="py-5">
        <div class="container">
            <div class="row gy-4">
                <div class="col-lg-6">
                    <h2>Pourquoi travailler avec nous ?</h2>
                    <p>Bénin Talent Hub est une aventure en pleine expansion. Nous valorisons l'initiative, l'autonomie et l'innovation. Rejoindre notre équipe, c'est participer à un projet qui change la manière dont les talents travaillent au Bénin.</p>
                    <ul class="list-unstyled mt-4">
                        <li class="mb-3"><i class="fas fa-briefcase text-primary me-2"></i>Ambiance flexible et collaborative.</li>
                        <li class="mb-3"><i class="fas fa-heart text-primary me-2"></i>Projets à impact local.</li>
                        <li class="mb-3"><i class="fas fa-star text-primary me-2"></i>Évolution professionnelle et formation.</li>
                    </ul>
                </div>
                <div class="col-lg-6">
                    <div class="border rounded p-4 shadow-sm bg-white">
                        <h3>Avantages</h3>
                        <p class="text-muted">Nous offrons un environnement stimulant et des opportunités de développement.</p>
                        <ul class="list-unstyled">
                            <li class="mb-3"><i class="fas fa-check-circle text-primary me-2"></i>Horaires flexibles</li>
                            <li class="mb-3"><i class="fas fa-check-circle text-primary me-2"></i>Projets motivants</li>
                            <li class="mb-3"><i class="fas fa-check-circle text-primary me-2"></i>Participation à un réseau d'experts</li>
                        </ul>
                    </div>
                </div>
            </div>

            <section class="mt-5">
                <h2>Offres d'emploi</h2>
                <div class="accordion" id="jobsAccordion">
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="jobOne">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#jobOneContent" aria-expanded="true" aria-controls="jobOneContent">
                                Responsable de la croissance
                            </button>
                        </h2>
                        <div id="jobOneContent" class="accordion-collapse collapse show" aria-labelledby="jobOne" data-bs-parent="#jobsAccordion">
                            <div class="accordion-body">
                                <p>Nous recherchons un profil commercial capable de développer le réseau de clients et de partenaires sur le marché béninois.</p>
                                <ul>
                                    <li>Expérience en vente ou acquisition de clients</li>
                                    <li>Excellentes capacités relationnelles</li>
                                    <li>Esprit d'initiative</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="jobTwo">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#jobTwoContent" aria-expanded="false" aria-controls="jobTwoContent">
                                Community manager
                            </button>
                        </h2>
                        <div id="jobTwoContent" class="accordion-collapse collapse" aria-labelledby="jobTwo" data-bs-parent="#jobsAccordion">
                            <div class="accordion-body">
                                <p>Ce rôle est idéal pour une personne créative qui souhaite animer nos réseaux, créer des contenus et engager notre communauté.</p>
                                <ul>
                                    <li>Maîtrise des réseaux sociaux</li>
                                    <li>Bon sens de la communication</li>
                                    <li>Créativité et rigueur</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="jobThree">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#jobThreeContent" aria-expanded="false" aria-controls="jobThreeContent">
                                Support client
                            </button>
                        </h2>
                        <div id="jobThreeContent" class="accordion-collapse collapse" aria-labelledby="jobThree" data-bs-parent="#jobsAccordion">
                            <div class="accordion-body">
                                <p>Nous cherchons une personne disponible et empathique pour aider nos utilisateurs et résoudre leurs demandes.</p>
                                <ul>
                                    <li>Excellente communication en français</li>
                                    <li>Capacité à gérer les priorités</li>
                                    <li>Orientation satisfaction client</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <div class="text-center mt-5">
                <a href="contact.php" class="btn btn-primary btn-lg">Nous contacter pour postuler</a>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
