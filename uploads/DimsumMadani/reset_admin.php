<?php
require_once 'config/database.php';

try {
    // Create database connection
    $database = new Database();
    $conn = $database->getConnection();

    // Delete existing admin accounts
    $query = "DELETE FROM users WHERE role = 'admin'";
    $stmt = $conn->prepare($query);
    $stmt->execute();

    // New admin credentials
    $name = 'Admin';
    $email = 'admin@dimsummadani.com';
    $password = 'admin123'; // You should change this to a more secure password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert new admin account
    $query = "INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, 'admin')";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':name', $name);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':password', $hashed_password);
    
    if ($stmt->execute()) {
        echo "Admin account has been reset successfully.<br>";
        echo "Email: " . htmlspecialchars($email) . "<br>";
        echo "Password: " . htmlspecialchars($password) . "<br>";
        echo "<strong>Please change this password after logging in for security reasons.</strong>";
    } else {
        echo "Error creating admin account.";
    }
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>

<!-- Add a button to delete this file after use -->
<div style="margin-top: 20px;">
    <form action="delete_self.php" method="post" onsubmit="return confirm('Are you sure you want to delete this reset script?');">
        <button type="submit" style="padding: 10px 15px; background-color: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer;">
            Delete This Reset Script for Security
        </button>
    </form>
</div>
