<?php
session_start();
require_once 'config/database.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    die(json_encode(['error' => 'Anda belum login'], JSON_PRETTY_PRINT));
}

$database = new Database();
$conn = $database->getConnection();

// Dapatkan user ID dari session
$user_id = $_SESSION['user_id'];

// Query untuk mendapatkan isi keranjang
$query = "
    SELECT c.*, p.name, p.harga, p.stock 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = :user_id
";

$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
$stmt->execute();

$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Dapatkan total item di keranjang
$total_items = array_sum(array_column($cart_items, 'quantity'));

header('Content-Type: application/json');
echo json_encode([
    'status' => 'success',
    'user_id' => $user_id,
    'cart_count' => count($cart_items),
    'total_items' => $total_items,
    'items' => $cart_items,
    'session' => [
        'user_id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null
    ]
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
