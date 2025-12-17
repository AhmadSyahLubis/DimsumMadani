<?php
// Koneksi ke database
try {
    $host = 'localhost';
    $dbname = 'schema';
    $username = 'root';
    $password = '';
    
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Hapus admin yang sudah ada
    $stmt = $conn->prepare("DELETE FROM users WHERE role = 'admin'");
    $stmt->execute();

    // Buat admin baru
    $name = 'Admin';
    $email = 'admin@dimsummadani.com';
    $password = 'admin123'; // Password default, harap segera diganti
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')");
    $stmt->execute([$name, $email, $hashed_password]);

    echo "<h2>Akun Admin Berhasil Diperbarui</h2>";
    echo "<p>Email: " . htmlspecialchars($email) . "</p>";
    echo "<p>Password: " . htmlspecialchars($password) . "</p>";
    echo "<p style='color: red; font-weight: bold;'>Harap ganti password ini segera setelah login untuk keamanan!</p>";
    
    // Hapus file ini setelah digunakan
    echo "<form method='post' onsubmit='return confirm(\"Yakin ingin menghapus skrip ini?\");'>";
    echo "<input type='hidden' name='delete' value='1'>";
    echo "<button type='submit'>Hapus Skrip Ini</button>";
    echo "</form>";

} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}

// Hapus file ini setelah digunakan
if (isset($_POST['delete'])) {
    unlink(__FILE__);
    echo "<p>Skrip telah dihapus.</p>";
    echo "<a href='login.php'>Kembali ke Halaman Login</a>";
    exit();
}
?>
