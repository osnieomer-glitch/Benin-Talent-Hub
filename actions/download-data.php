<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Récupérer toutes les données de l'utilisateur
$data = [];

// Informations utilisateur
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$data['user'] = $stmt->fetch(PDO::FETCH_ASSOC);
unset($data['user']['password']); // Ne pas inclure le mot de passe

// Profil freelancer (si applicable)
if ($_SESSION['user_type'] === 'freelancer') {
    $stmt = $conn->prepare("SELECT * FROM freelancer_profiles WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $data['freelancer_profile'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Services
    $stmt = $conn->prepare("SELECT * FROM services WHERE freelancer_id = ?");
    $stmt->execute([$user_id]);
    $data['services'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Réalisations
    $stmt = $conn->prepare("
        SELECT * FROM achievements 
        WHERE freelancer_id = (SELECT id FROM freelancer_profiles WHERE user_id = ?)
    ");
    $stmt->execute([$user_id]);
    $data['achievements'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Candidatures
    $stmt = $conn->prepare("SELECT * FROM applications WHERE freelancer_id = ?");
    $stmt->execute([$user_id]);
    $data['applications'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Projets (si client)
if ($_SESSION['user_type'] === 'client') {
    $stmt = $conn->prepare("SELECT * FROM projects WHERE client_id = ?");
    $stmt->execute([$user_id]);
    $data['projects'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Messages
$stmt = $conn->prepare("SELECT * FROM messages WHERE sender_id = ? OR receiver_id = ?");
$stmt->execute([$user_id, $user_id]);
$data['messages'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Notifications
$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ?");
$stmt->execute([$user_id]);
$data['notifications'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Paiements
$stmt = $conn->prepare("SELECT * FROM payments WHERE client_id = ? OR freelancer_id = ?");
$stmt->execute([$user_id, $user_id]);
$data['payments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Créer le fichier JSON
$filename = 'mes_donnees_' . date('Y-m-d_H-i-s') . '.json';
$json_data = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

// Headers pour téléchargement
header('Content-Type: application/json');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($json_data));

echo $json_data;
exit();
?>