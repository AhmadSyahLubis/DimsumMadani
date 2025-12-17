<?php
require_once 'includes/auth_check.php';
require_once 'config/database.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$order_id = $data['order_id'] ?? null;
$user_id = $_SESSION['user_id'];

if (!$order_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

try {
    // First check if the order belongs to the user and is cancelled
    $check_query = "SELECT id FROM orders WHERE id = :order_id AND user_id = :user_id AND status = 'cancelled'";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bindParam(':order_id', $order_id);
    $check_stmt->bindParam(':user_id', $user_id);
    $check_stmt->execute();
    
    if ($check_stmt->rowCount() === 0) {
        echo json_encode(['success' => false, 'message' => 'Order not found or cannot be deleted']);
        exit;
    }

    // Begin transaction
    $conn->beginTransaction();

    // Delete order items first
    $delete_items_query = "DELETE FROM order_items WHERE order_id = :order_id";
    $delete_items_stmt = $conn->prepare($delete_items_query);
    $delete_items_stmt->bindParam(':order_id', $order_id);
    $delete_items_stmt->execute();

    // Then delete the order
    $delete_order_query = "DELETE FROM orders WHERE id = :order_id AND user_id = :user_id AND status = 'cancelled'";
    $delete_order_stmt = $conn->prepare($delete_order_query);
    $delete_order_stmt->bindParam(':order_id', $order_id);
    $delete_order_stmt->bindParam(':user_id', $user_id);
    $delete_order_stmt->execute();

    // Commit transaction
    $conn->commit();
    
    echo json_encode(['success' => true]);
} catch(PDOException $e) {
    // Rollback transaction on error
    $conn->rollBack();
    echo json_encode(['success' => false, 'message' => 'Database error']);
}