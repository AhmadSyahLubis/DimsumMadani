<?php
require_once 'config/database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // Cek apakah tabel order_items ada
    $tableExists = $conn->query("SHOW TABLES LIKE 'order_items'")->rowCount() > 0;
    
    if (!$tableExists) {
        die("Tabel order_items tidak ditemukan");
    }
    
    // Dapatkan kolom dari information_schema
    $stmt = $conn->query("
        SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA 
        FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_NAME = 'order_items' AND TABLE_SCHEMA = DATABASE()
    ");
    
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h2>Struktur Tabel order_items:</h2>";
    
    if (empty($columns)) {
        echo "Tidak ada kolom yang ditemukan di tabel order_items";
    } else {
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr style='background-color: #f2f2f2;'><th>Nama Kolom</th><th>Tipe Data</th><th>Boleh Null</th><th>Default</th><th>Extra</th></tr>";
        
        foreach ($columns as $column) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($column['COLUMN_NAME']) . "</td>";
            echo "<td>" . htmlspecialchars($column['DATA_TYPE']) . "</td>";
            echo "<td>" . htmlspecialchars($column['IS_NULLABLE']) . "</td>";
            echo "<td>" . htmlspecialchars($column['COLUMN_DEFAULT'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($column['EXTRA'] ?? '') . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    }
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
