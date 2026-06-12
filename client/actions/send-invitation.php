<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !isClient()) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

$freelancer_id = $data['freelancer_id'] ?? 0;
$project_id = $data['project_id'] ?? 0;
$message = $data['message'] ?? '';

$database = new Database();
$conn = $database->getConnection();

try {
    // Vérifier que le projet appartient au client
    $stmt = $conn->prepare("SELECT title FROM projects WHERE id = ? AND client_id = ?");
    $stmt->execute([$project_id, $_SESSION['user_id']]);
    $project = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$project) {
        echo json_encode(['success' => false, 'message' => 'Projet non trouvé']);
        exit();
    }
    
    // Envoyer une notification au freelancer
    $notification_message = "Vous avez été invité à postuler au projet: " . $project['title'];
    if ($message) {
        $notification_message .= "\n\nMessage: " . $message;
    }
    
    sendNotification($conn, $freelancer_id, "Invitation à un projet", $notification_message, "info");
    
    // Envoyer un message
    $stmt = $conn->prepare("
        INSERT INTO messages (sender_id, receiver_id, project_id, message) 
        VALUES (?, ?, ?, ?)
    ");
    $full_message = "Je vous invite à postuler à mon projet: " . $project['title'];
    if ($message) {
        $full_message .= "\n\n" . $message;
    }
    
    $stmt->execute([$_SESSION['user_id'], $freelancer_id, $project_id, $full_message]);
    
    echo json_encode(['success' => true, 'message' => 'Invitation envoyée']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>