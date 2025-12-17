<?php
require_once '../includes/admin_check.php';
require_once '../config/database.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$category_id = $data['category_id'] ?? null;

if (!$category_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

try {
    // Check if category has products
    $query = "SELECT COUNT(*) as count FROM products WHERE category_id = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $category_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] > 0) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete category with existing products']);
        exit;
    }
    
    // Delete category
    $query = "DELETE FROM categories WHERE id = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $category_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete category']);
    }
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}