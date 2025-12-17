<?php
require_once 'config/database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // Cek kolom di tabel products
    $stmt = $conn->query("SHOW COLUMNS FROM products");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h2>Kolom dalam Tabel Products:</h2>";
    echo "<pre>";
    print_r($columns);
    echo "</pre>";
    
    // Cek isi tabel products (5 data pertama)
    echo "<h2>Contoh Data Products:</h2>";
    $stmt = $conn->query("SELECT * FROM products LIMIT 5");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<pre>";
    print_r($products);
    echo "</pre>";
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
