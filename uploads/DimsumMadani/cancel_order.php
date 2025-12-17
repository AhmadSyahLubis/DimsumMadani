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
    // Check if the order belongs to the user and is in pending status
    $check_query = "SELECT id FROM orders 
                   WHERE id = :order_id 
                   AND user_id = :user_id 
                   AND status = 'pending'";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bindParam(':order_id', $order_id);
    $check_stmt->bindParam(':user_id', $user_id);
    $check_stmt->execute();

    if ($check_stmt->rowCount() > 0) {
        // Update order status to cancelled
        $update_query = "UPDATE orders 
                        SET status = 'cancelled' 
                        WHERE id = :order_id";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bindParam(':order_id', $order_id);
        
        if ($update_stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to cancel order']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Order not found or cannot be cancelled']);
    }
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>