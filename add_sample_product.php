<?php
session_start();
require_once 'config/database.php';

// Set default user ID (ganti dengan ID user yang valid)
$_SESSION['user_id'] = 1; // Hanya untuk testing

$database = new Database();
$conn = $database->getConnection();

// Ambil produk pertama yang tersedia
$query = "SELECT id FROM products WHERE stock > 0 LIMIT 1";
$stmt = $conn->query($query);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    die("Tidak ada produk yang tersedia di database.");
}

// Tambahkan ke keranjang
$query = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)";
$stmt = $conn->prepare($query);
$result = $stmt->execute([$_SESSION['user_id'], $product['id']]);

if ($result) {
    echo "Produk berhasil ditambahkan ke keranjang!<br>";
    echo "<a href='checkout.php'>Lanjut ke Checkout</a> | ";
    echo "<a href='index.php'>Kembali ke Beranda</a>";
} else {
    echo "Gagal menambahkan produk ke keranjang.";
    print_r($conn->errorInfo());
}

// Tampilkan isi keranjang
echo "<hr><h3>Isi Keranjang:</h3>";
$query = "SELECT c.*, p.name, p.harga 
          FROM cart c 
          JOIN products p ON c.product_id = p.id 
          WHERE c.user_id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<pre>";
print_r($items);
echo "</pre>";

// Tautan untuk menghapus isi keranjang
echo "<p><a href='clear_cart.php'>Kosongkan Keranjang</a></p>";
