<?php
require_once '../includes/admin_check.php';
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $category_id = $_POST['category_id'];
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    
    // Handle image upload
    $image_path = '';
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['product_image']['name'];
        $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($file_ext, $allowed)) {
            // Generate unique filename
            $new_filename = uniqid() . '.' . $file_ext;
            $upload_path = '../uploads/' . $new_filename;
            
            if (move_uploaded_file($_FILES['product_image']['tmp_name'], $upload_path)) {
                $image_path = 'uploads/' . $new_filename;
            }
        }
    }
    
    try {
        $query = "INSERT INTO products (name, description, price, category_id, is_featured, image) 
                  VALUES (:name, :description, :price, :category_id, :is_featured, :image)";
        $stmt = $conn->prepare($query);
        
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':price', $price);
        $stmt->bindParam(':category_id', $category_id);
        $stmt->bindParam(':is_featured', $is_featured);
        $stmt->bindParam(':image', $image_path);
        
        if ($stmt->execute()) {
            header('Location: products.php?success=1');
            exit();
        } else {
            header('Location: add_product.php?error=1');
            exit();
        }
    } catch(PDOException $e) {
        header('Location: add_product.php?error=1');
        exit();
    }
}
?>