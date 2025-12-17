<?php
// Test PHP configuration
echo "PHP Version: " . phpversion() . "<br>\n";

// Test database connection
require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    echo "Database connection successful!<br>\n";
    
    // Test query
    $stmt = $conn->query("SELECT COUNT(*) as count FROM products");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Number of products in database: " . $result['count'] . "<br>\n";
    
    // Test if session is working
    session_start();
    $_SESSION['test'] = 'Session is working';
    echo "Session test: " . ($_SESSION['test'] ?? 'Session not working') . "<br>\n";
    
} else {
    echo "Database connection failed!<br>\n";
    print_r(error_get_last());
}

// Display PHP errors if any
ini_set('display_errors', 1);
error_reporting(E_ALL);
