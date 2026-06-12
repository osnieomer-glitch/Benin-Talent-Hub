<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !isClient()) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$project_id = $data['id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

// Vérifier que le projet appartient au client
$stmt = $conn->prepare("SELECT * FROM projects WHERE id = ? AND client_id = ?");
$stmt->execute([$project_id, $_SESSION['user_id']]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    echo json_encode(['success' => false, 'message' => 'Projet non trouvé']);
    exit();
}

// Supprimer le projet
$stmt = $conn->prepare("DELETE FROM projects WHERE id = ?");
if ($stmt->execute([$project_id])) {
    echo json_encode(['success' => true, 'message' => 'Projet supprimé']);
} else {
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la suppression']);
}
?>