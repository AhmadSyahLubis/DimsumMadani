<?php
session_start();
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $conn = $database->getConnection();
    
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    try {
        // Include role in the SELECT query
        $query = "SELECT id, name, email, password, role FROM users WHERE email = :email";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = $user['role'];
                
                // Redirect based on role
                if ($_SESSION['user_role'] === 'admin') {
                    header('Location: admin/dashboard.php');
                } else {
                    header('Location: index.php');
                }
                exit();
            }
        }
        
        header('Location: login.php?error=invalid');
        exit();
    } catch(PDOException $e) {
        error_log("Login error: " . $e->getMessage());
        header('Location: login.php?error=system');
        exit();
    }
}
?>