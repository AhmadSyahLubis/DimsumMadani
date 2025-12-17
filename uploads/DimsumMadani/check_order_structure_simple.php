<?php
require_once 'config/database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // Cek apakah tabel order_details ada
    $tableExists = $conn->query("SHOW TABLES LIKE 'order_details'")->rowCount() > 0;
    
    if (!$tableExists) {
        die("Tabel order_details tidak ditemukan di database");
    }
    
    // Dapatkan informasi kolom
    $stmt = $conn->query("SELECT * FROM order_details LIMIT 1");
    $columns = [];
    
    if ($stmt) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $columns = array_keys($row);
        }
    }
    
    echo "<h2>Kolom dalam Tabel order_details:</h2>";
    
    if (empty($columns)) {
        // Jika tidak ada data, coba dapatkan struktur kolom langsung
        $stmt = $conn->query("SHOW COLUMNS FROM order_details");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($columns)) {
            echo "Tidak dapat mengambil informasi kolom dari tabel order_details";
        } else {
            echo "<pre>";
            print_r($columns);
            echo "</pre>";
        }
    } else {
        echo "<pre>";
        print_r($columns);
        echo "</pre>";
    }
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
