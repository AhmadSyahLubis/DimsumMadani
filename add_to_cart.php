<?php
require_once 'includes/auth_check.php';
require_once 'config/database.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$product_id = $data['product_id'] ?? null;
$quantity = $data['quantity'] ?? 1;

if (!$product_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

try {
    // Check if product already exists in cart
    $check_query = "SELECT id, quantity FROM cart WHERE user_id = :user_id AND product_id = :product_id";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bindParam(':user_id', $_SESSION['user_id']);
    $check_stmt->bindParam(':product_id', $product_id);
    $check_stmt->execute();
    $existing_item = $check_stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing_item) {
        // Update quantity if product exists
        $new_quantity = $existing_item['quantity'] + $quantity;
        $query = "UPDATE cart SET quantity = :quantity WHERE id = :cart_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':quantity', $new_quantity);
        $stmt->bindParam(':cart_id', $existing_item['id']);
    } else {
        // Insert new cart item if product doesn't exist
        $query = "INSERT INTO cart (user_id, product_id, quantity) VALUES (:user_id, :product_id, :quantity)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->bindParam(':product_id', $product_id);
        $stmt->bindParam(':quantity', $quantity);
    }
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update cart']);
    }
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>