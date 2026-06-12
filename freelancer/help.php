<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isFreelancer()) {
    redirect('../auth/login.php');
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Centre d'Aide - Bénin Talent Hub</title>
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
                <h1 class="mb-4">Centre d'Aide</h1>

                <!-- Quick Links -->
                <div class="row g-4 mb-4">
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm text-center h-100">
                            <div class="card-body">
                                <i class="fas fa-book fa-3x text-primary mb-3"></i>
                                <h5>Guide du Freelancer</h5>
                                <p class="text-muted small">Commencez ici</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm text-center h-100">
                            <div class="card-body">
                                <i class="fas fa-video fa-3x text-success mb-3"></i>
                                <h5>Tutoriels Vidéo</h5>
                                <p class="text-muted small">Apprenez visuellement</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm text-center h-100">
                            <div class="card-body">
                                <i class="fas fa-question-circle fa-3x text-warning mb-3"></i>
                                <h5>FAQ</h5>
                                <p class="text-muted small">Questions fréquentes</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm text-center h-100">
                            <div class="card-body">
                                <i class="fas fa-headset fa-3x text-info mb-3"></i>
                                <h5>Support</h5>
                                <p class="text-muted small">Contactez-nous</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- FAQ -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Questions Fréquentes</h5>
                    </div>
                    <div class="card-body">
                        <div class="accordion" id="faqAccordion">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                        Comment compléter mon profil ?
                                    </button>
                                </h2>
                                <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body">
                                        Allez dans <strong>Mon Profil</strong> et remplissez toutes les sections : catégorie, bio, compétences, tarif horaire et portfolio.
                                    </div>
                                </div>
                            </div>

                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                        Comment postuler à un projet ?
                                    </button>
                                </h2>
                                <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body">
                                        Parcourez les projets, cliquez sur celui qui vous intéresse, lisez attentivement la description et cliquez sur "Postuler". Rédigez une lettre de motivation personnalisée et proposez votre prix.
                                    </div>
                                </div>
                            </div>

                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                        Comment recevoir mes paiements ?
                                    </button>
                                </h2>
                                <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body">
                                        Les paiements sont effectués via Mobile Money (MTN, MOOV, Celtiis). Assurez-vous que votre numéro de téléphone est correct dans votre profil.
                                    </div>
                                </div>
                            </div>

                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                        Quelle est la différence entre les abonnements ?
                                    </button>
                                </h2>
                                <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body">
                                        <ul>
                                            <li><strong>Gratuit:</strong> 5 candidatures par mois, support basique</li>
                                            <li><strong>Mensuel (5000 FCFA):</strong> Candidatures illimitées, badge vérifié, support prioritaire</li>
                                            <li><strong>Annuel (50000 FCFA):</strong> Tous les avantages + profil mis en avant + économies</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">
                                        Comment améliorer mes chances d'être sélectionné ?
                                    </button>
                                </h2>
                                <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body">
                                        <ul>
                                            <li>Complétez votre profil à 100%</li>
                                            <li>Ajoutez des réalisations de qualité</li>
                                            <li>Personnalisez chaque candidature</li>
                                            <li>Proposez un prix compétitif</li>
                                            <li>Répondez rapidement aux messages</li>
                                            <li>Maintenez un excellent rating</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact Support -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Besoin d'aide supplémentaire ?</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Contactez le Support</h6>
                                <p class="text-muted">Notre équipe est disponible pour vous aider</p>
                                <ul class="list-unstyled">
                                    <li class="mb-2">
                                        <i class="fas fa-envelope text-primary me-2"></i>
                                        support@freelancebenin.com
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-phone text-success me-2"></i>
                                        +229 XX XX XX XX
                                    </li>
                                    <li class="mb-2">
                                        <i class="fab fa-whatsapp text-success me-2"></i>
                                        WhatsApp Support
                                    </li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6>Horaires d'ouverture</h6>
                                <p class="text-muted">Lundi - Vendredi: 8h - 18h<br>Samedi: 9h - 13h<br>Dimanche: Fermé</p>
                                <button class="btn btn-success">
                                    <i class="fas fa-comments me-2"></i>Chat en direct
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>