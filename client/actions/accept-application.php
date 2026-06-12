<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !isClient()) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$application_id = $data['id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

// Récupérer l'application
$stmt = $conn->prepare("
    SELECT a.*, p.client_id, p.title 
    FROM applications a
    JOIN projects p ON a.project_id = p.id
    WHERE a.id = ? AND p.client_id = ?
");
$stmt->execute([$application_id, $_SESSION['user_id']]);
$application = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$application) {
    echo json_encode(['success' => false, 'message' => 'Candidature non trouvée']);
    exit();
}

// Accepter
$stmt = $conn->prepare("UPDATE applications SET status = 'accepted' WHERE id = ?");
$stmt->execute([$application_id]);

// Mettre à jour le projet
$stmt = $conn->prepare("UPDATE projects SET status = 'in_progress' WHERE id = ?");
$stmt->execute([$application['project_id']]);

// Notifier
sendNotification(
    $conn, 
    $application['freelancer_id'], 
    "Candidature acceptée", 
    "Votre candidature pour '{$application['title']}' a été acceptée !", 
    "success"
);

echo json_encode(['success' => true, 'message' => 'Candidature acceptée']);
?>