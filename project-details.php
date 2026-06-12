<?php
require_once 'includes/functions.php';

$project_id = $_GET['id'] ?? null;

if (!$project_id) {
    header("Location: index.php");
    exit();
}

// Rediriger selon le type d'utilisateur
if (!isLoggedIn()) {
    // Non connecté : rediriger vers la page client (pour voir les détails)
    header("Location: client/project-details.php?id=" . urlencode($project_id));
    exit();
} elseif (isFreelancer()) {
    // Freelancer : rediriger vers la page freelancer pour postuler
    header("Location: freelancer/project-details.php?id=" . urlencode($project_id));
    exit();
} elseif (isClient()) {
    // Client : rediriger vers la page client
    header("Location: client/project-details.php?id=" . urlencode($project_id));
    exit();
} else {
    // Admin ou autre : rediriger vers la page client par défaut
    header("Location: client/project-details.php?id=" . urlencode($project_id));
    exit();
}
?>
