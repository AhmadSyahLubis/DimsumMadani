<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    die("Anda belum login");
}

$database = new Database();
$conn = $database->getConnection();

// Hapus semua item di keranjang untuk user ini
$query = "DELETE FROM cart WHERE user_id = ?";
$stmt = $conn->prepare($query);
$result = $stmt->execute([$_SESSION['user_id']]);

if ($result) {
    echo "Keranjang berhasil dikosongkan.<br>";
} else {
    echo "Gagal mengosongkan keranjang.<br>";
}

echo "<a href='index.php'>Kembali ke Beranda</a>";
