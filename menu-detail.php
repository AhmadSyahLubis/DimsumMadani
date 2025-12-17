<?php
require_once 'includes/auth_check.php';
require_once 'config/database.php';

// Get product ID from URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Initialize database connection
$database = new Database();
$conn = $database->getConnection();

// Get product details
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          WHERE p.id = :product_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':product_id', $product_id);
$stmt->execute();
$product = $stmt->fetch(PDO::FETCH_ASSOC);

// Get product reviews
$review_query = "SELECT r.*, u.name as user_name 
                 FROM reviews r 
                 JOIN users u ON r.user_id = u.id 
                 WHERE r.product_id = :product_id 
                 ORDER BY r.created_at DESC";
$review_stmt = $conn->prepare($review_query);
$review_stmt->bindParam(':product_id', $product_id);
$review_stmt->execute();
$reviews = $review_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> | Dimsum Madani</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-gray-50 font-[Poppins]">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="index.php" class="flex items-center">
                        <img src="https://img.icons8.com/color/48/000000/dim-sum.png" alt="Logo" class="h-8 w-8 mr-2">
                        <span class="text-2xl font-bold text-green-600">Dimsum Madani</span>
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="index.php" class="text-gray-600 hover:text-green-600">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Menu
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Product Detail -->
    <?php if ($product): ?>
    <div class="max-w-7xl mx-auto px-4 py-8">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="relative">
                <?php if ($product['image']): ?>
                    <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                         class="w-full h-96 object-cover rounded-lg shadow-lg">
                <?php else: ?>
                    <img src="https://source.unsplash.com/800x600/?dimsum,<?php echo urlencode($product['name']); ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                         class="w-full h-96 object-cover rounded-lg shadow-lg">
                <?php endif; ?>
            </div>
            <div class="p-8">
                <div class="mb-4">
                    <span class="text-sm text-green-600 font-semibold"><?php echo htmlspecialchars($product['category_name']); ?></span>
                    <h1 class="text-3xl font-bold mt-2"><?php echo htmlspecialchars($product['name']); ?></h1>
                </div>
                <p class="text-gray-600 mb-6"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                <div class="flex items-center justify-between mb-8">
                    <span class="text-3xl font-bold text-green-600">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></span>
                    <button onclick="addToCart(<?php echo $product['id']; ?>)" 
                            class="bg-green-600 text-white px-6 py-3 rounded-full hover:bg-green-700 transition duration-300">
                        <i class="fas fa-shopping-cart mr-2"></i>Add to Cart
                    </button>
                </div>
                <?php if ($product['is_featured']): ?>
                <div class="mb-4">
                    <span class="bg-yellow-100 text-yellow-800 text-xs font-semibold px-2.5 py-0.5 rounded-full">
                        Featured Item
                    </span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Reviews Section -->
        <div class="mt-12">
            <h2 class="text-2xl font-bold mb-6">Customer Reviews</h2>
            <?php if ($reviews): ?>
                <div class="space-y-6">
                    <?php foreach ($reviews as $review): ?>
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center mb-4">
                            <div>
                                <p class="font-semibold"><?php echo htmlspecialchars($review['user_name']); ?></p>
                                <div class="flex items-center mt-1">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-yellow-400' : 'text-gray-300'; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <span class="ml-auto text-sm text-gray-500">
                                <?php echo date('M d, Y', strtotime($review['created_at'])); ?>
                            </span>
                        </div>
                        <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-gray-600">No reviews yet.</p>
            <?php endif; ?>
        </div>
    </div>
    <?php else: ?>
    <div class="text-center py-12">
        <h2 class="text-2xl font-bold text-gray-900">Product not found</h2>
        <p class="mt-2 text-gray-600">The product you're looking for doesn't exist or has been removed.</p>
        <a href="index.php" class="mt-6 inline-block bg-green-600 text-white px-6 py-3 rounded-full hover:bg-green-700 transition duration-300">
            Return to Menu
        </a>
    </div>
    <?php endif; ?>

    <script>
function addToCart(productId) {
    fetch('add_to_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            product_id: productId,
            quantity: 1
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Product added to cart successfully!');
            // Update cart count
            updateCartCount();
        } else {
            alert(data.message || 'Failed to add product to cart. Please try again.');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
    });
}

// Add new function to update cart count
function updateCartCount() {
    fetch('get_cart_count.php')
        .then(response => response.json())
        .then(data => {
            const cartCount = document.getElementById('cart-count');
            if (cartCount) {
                cartCount.textContent = data.count;
            }
        })
        .catch(error => {
            console.error('Error updating cart count:', error);
        });
}

// Call updateCartCount when page loads
document.addEventListener('DOMContentLoaded', updateCartCount);
    </script>
</body>
</html>