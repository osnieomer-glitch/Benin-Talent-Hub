<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$category_id = $_GET['category_id'] ?? 0;

if (!$category_id) {
    echo json_encode([]);
    exit();
}

$database = new Database();
$conn = $database->getConnection();

$stmt = $conn->prepare("SELECT id, name FROM subcategories WHERE category_id = ? ORDER BY name");
$stmt->execute([$category_id]);
$subcategories = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($subcategories);
?>