<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$query = $_GET['q'] ?? '';
$type = $_GET['type'] ?? 'all'; // all, projects, freelancers, services

if (empty($query)) {
    echo json_encode(['results' => []]);
    exit();
}

$database = new Database();
$conn = $database->getConnection();
$results = [];

try {
    // Recherche de projets
    if ($type === 'all' || $type === 'projects') {
        $stmt = $conn->prepare("
            SELECT 'project' as type, id, title as name, description, created_at
            FROM projects
            WHERE (title LIKE ? OR description LIKE ?) AND status = 'open'
            LIMIT 5
        ");
        $search_term = "%$query%";
        $stmt->execute([$search_term, $search_term]);
        $results['projects'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Recherche de freelancers
    if ($type === 'all' || $type === 'freelancers') {
        $stmt = $conn->prepare("
            SELECT 'freelancer' as type, u.id, u.full_name as name, fp.bio as description, u.profile_photo
            FROM users u
            JOIN freelancer_profiles fp ON u.id = fp.user_id
            WHERE (u.full_name LIKE ? OR fp.bio LIKE ? OR fp.skills LIKE ?) 
            AND u.user_type = 'freelancer' AND u.is_verified = 1
            LIMIT 5
        ");
        $stmt->execute([$search_term, $search_term, $search_term]);
        $results['freelancers'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Recherche de services
    if ($type === 'all' || $type === 'services') {
        $stmt = $conn->prepare("
            SELECT 'service' as type, id, title as name, description, price
            FROM services
            WHERE (title LIKE ? OR description LIKE ?) AND status = 'active'
            LIMIT 5
        ");
        $stmt->execute([$search_term, $search_term]);
        $results['services'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode(['results' => $results, 'query' => $query]);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Erreur de recherche']);
}
?>