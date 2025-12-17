<?php
require_once 'includes/auth_check.php';
require_once 'config/database.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$cart_id = $data['cart_id'] ?? null;
$change = $data['change'] ?? 0;

if (!$cart_id || !$change) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

try {
    // Get current quantity
    $query = "SELECT quantity FROM cart WHERE id = :cart_id AND user_id = :user_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':cart_id', $cart_id);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $current = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$current) {
        echo json_encode(['success' => false, 'message' => 'Cart item not found']);
        exit;
    }

    $new_quantity = $current['quantity'] + $change;

    if ($new_quantity <= 0) {
        // Remove item if quantity becomes 0 or negative
        $query = "DELETE FROM cart WHERE id = :cart_id AND user_id = :user_id";
    } else {
        // Update quantity
        $query = "UPDATE cart SET quantity = :quantity WHERE id = :cart_id AND user_id = :user_id";
    }

    $stmt = $conn->prepare($query);
    if ($new_quantity > 0) {
        $stmt->bindParam(':quantity', $new_quantity);
    }
    $stmt->bindParam(':cart_id', $cart_id);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update cart']);
    }
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
