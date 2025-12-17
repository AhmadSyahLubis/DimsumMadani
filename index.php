<?php
// Hapus auth_check.php agar halaman utama bisa diakses tanpa login
require_once 'config/database.php';

// Get products from database
$database = new Database();
$conn = $database->getConnection();

$query = "SELECT * FROM products";
$stmt = $conn->prepare($query);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dimsum Madani | Authentic Chinese Dimsum Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 25%, #d1fae5 50%, #ccfbf1 75%, #ecfeff 100%);
        }
        .hero-section {
            background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('https://images.unsplash.com/photo-1563245372-f21724e3856d?auto=format&fit=crop&w=2000');
            background-size: cover;
            background-position: center;
            height: 500px;
        }
        .product-card {
            transition: transform 0.3s ease;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
        }
        .product-card:hover {
            transform: translateY(-5px);
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <img src="https://img.icons8.com/color/48/000000/dim-sum.png" alt="Logo" class="h-8 w-8 mr-2">
                    <a href="index.php" class="text-2xl font-bold text-green-600">Dimsum Madani</a>
                </div>
                <div class="flex items-center space-x-6">
                    <?php if (isset($_SESSION['profile_picture']) || isset($_SESSION['user_name'])): ?>
                    <a href="profile.php" class="flex items-center space-x-2 text-gray-700 hover:text-green-600">
                        <img class="h-8 w-8 rounded-full object-cover" 
                             src="<?php echo $_SESSION['profile_picture'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($_SESSION['user_name']); ?>" 
                             alt="Profile">
                        <span class="text-sm font-medium"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Profil'); ?></span>
                    </a>
                    <?php endif; ?>
                    <a href="orders.php" class="text-green-600 hover:text-green-700 flex items-center">
                        <i class="fas fa-receipt mr-2"></i>Pesanan Saya
                    </a>
                    <a href="cart.php" class="text-green-600 hover:text-green-700 relative">
                        <i class="fas fa-shopping-cart text-xl"></i>
                        <?php
                        // Hitung jumlah item di keranjang
                        $cart_count = 0;
                        if (isset($_SESSION['user_id'])) {
                            $user_id = $_SESSION['user_id'];
                            $cart_query = "SELECT SUM(quantity) as total FROM cart WHERE user_id = :user_id";
                            $cart_stmt = $conn->prepare($cart_query);
                            $cart_stmt->bindParam(':user_id', $user_id);
                            $cart_stmt->execute();
                            $cart_data = $cart_stmt->fetch(PDO::FETCH_ASSOC);
                            $cart_count = $cart_data['total'] ?? 0;
                        }
                        ?>
                        <span id="cart-count" class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full px-2 py-1 text-xs"><?php echo $cart_count; ?></span>
                    </a>
                    <a href="logout.php" class="text-sm font-medium text-red-600 hover:text-red-700 flex items-center">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section flex items-center justify-center">
        <div class="text-center text-white">
            <h1 class="text-5xl font-bold mb-4">Authentic Halal Dimsum</h1>
            <p class="text-xl mb-8">Fresh, delicious, and delivered to your doorstep</p>
            <a href="#menu" class="bg-green-600 text-white px-8 py-3 rounded-full hover:bg-green-700 transition duration-300 inline-flex items-center">
                <i class="fas fa-utensils mr-2"></i>View Our Menu
            </a>
        </div>
    </div>

    <!-- Products Section -->
    <div id="menu" class="max-w-7xl mx-auto px-4 py-16">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-bold mb-2">Our Menu</h2>
            <p class="text-gray-600">Discover our selection of handcrafted dimsum</p>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            <?php foreach ($products as $product): ?>
                <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition-shadow duration-300">
                    <a href="menu-detail.php?id=<?php echo $product['id']; ?>" class="block">
                        <?php if ($product['image']): ?>
                            <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 class="w-full h-48 object-cover transition-transform duration-300 hover:scale-105">
                        <?php else: ?>
                            <img src="https://source.unsplash.com/400x300/?dimsum,chinese-food,<?php echo urlencode($product['name']); ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 class="w-full h-48 object-cover transition-transform duration-300 hover:scale-105">
                        <?php endif; ?>
                    </a>
                    <div class="p-6">
                        <div class="flex justify-between items-start mb-2">
                            <h3 class="text-xl font-bold"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <span class="bg-green-100 text-green-800 text-xs font-semibold px-2.5 py-0.5 rounded-full">
                                <?php echo $product['is_featured'] ? 'Featured' : 'Regular'; ?>
                            </span>
                        </div>
                        <p class="text-gray-600 mb-4"><?php echo htmlspecialchars($product['description']); ?></p>
                        <div class="flex justify-between items-center">
                            <span class="text-2xl font-bold text-green-600">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></span>
                            <button onclick="addToCart(<?php echo $product['id']; ?>)" 
                                    class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition duration-300 flex items-center">
                                <i class="fas fa-cart-plus mr-2"></i>Add to Cart
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Chart Section -->
    <div class="max-w-7xl mx-auto px-4 py-16">
        <div class="bg-white p-6 rounded-lg shadow-lg">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800">Trending Menu 🔥</h2>
                    <p class="text-gray-600">Most ordered items this month!</p>
                </div>
                <div class="text-sm text-gray-500">
                    <i class="fas fa-chart-line mr-2"></i>Real-time sales data
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-4">
                <?php
                // Get real-time sales data for trending products
                $trending_query = "SELECT p.*, 
                                    COALESCE(order_count, 0) as order_count,
                                    COALESCE(total_sales, 0) as total_sales
                                FROM products p
                                LEFT JOIN (
                                    SELECT oi.product_id, 
                                           COUNT(*) as order_count,
                                           SUM(oi.quantity) as total_sales
                                    FROM order_items oi
                                    JOIN orders o ON oi.order_id = o.id
                                    WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                                      AND o.status != 'cancelled'
                                    GROUP BY oi.product_id
                                ) AS order_stats ON p.id = order_stats.product_id
                                ORDER BY total_sales DESC, order_count DESC
                                LIMIT 4";
                $trending_stmt = $conn->prepare($trending_query);
                $trending_stmt->execute();
                $trending_products = $trending_stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($trending_products as $product): ?>
                    <div class="bg-gray-50 rounded-lg p-4 text-center hover:shadow-lg transition-shadow duration-300">
                        <a href="menu-detail.php?id=<?php echo $product['id']; ?>" class="block">
                            <?php if ($product['image']): ?>
                                <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                                     class="w-full h-32 object-cover rounded-lg mb-3 hover:opacity-80 transition-opacity duration-300">
                            <?php else: ?>
                                <img src="https://source.unsplash.com/400x300/?dimsum,chinese-food,<?php echo urlencode($product['name']); ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                                     class="w-full h-32 object-cover rounded-lg mb-3 hover:opacity-80 transition-opacity duration-300">
                            <?php endif; ?>
                            <h3 class="font-semibold text-gray-800"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p class="text-green-600 font-bold mt-1">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></p>
                            <div class="flex items-center justify-center mt-2 text-sm text-gray-600">
                                <i class="fas fa-fire text-orange-500 mr-2"></i>
                                <?php echo $product['total_sales']; ?> sold this month
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Shopping Cart Modal -->
    <div id="cartModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold">Shopping Cart</h3>
                <button onclick="closeCart()" class="text-gray-600 hover:text-gray-800">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="cartItems" class="space-y-4 mb-4">
                <!-- Cart items will be inserted here -->
            </div>
            <div class="border-t pt-4">
                <div class="flex justify-between mb-4">
                    <span class="font-bold">Total:</span>
                    <span id="cartTotal" class="font-bold">$0.00</span>
                </div>
                <button onclick="checkout()" 
                        class="w-full bg-green-600 text-white py-2 px-4 rounded-lg hover:bg-green-700 transition duration-300">
                    Proceed to Checkout
                </button>
            </div>
        </div>
    </div>

    <script>
        let cart = [];
        
        function addToCart(productId) {
            // Show quantity selector modal
            const modal = document.createElement('div');
            modal.className = 'fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center z-50';
            modal.innerHTML = `
                <div class="bg-white p-6 rounded-lg shadow-lg w-96">
                    <h3 class="text-xl font-bold mb-4">Select Quantity</h3>
                    <div class="flex items-center justify-center space-x-4 mb-6">
                        <button onclick="updateModalQuantity(-1)" class="text-2xl text-green-600 hover:text-green-700">-</button>
                        <input type="number" id="quantityInput" value="1" min="1" class="w-20 text-center border rounded-lg py-2" readonly>
                        <button onclick="updateModalQuantity(1)" class="text-2xl text-green-600 hover:text-green-700">+</button>
                    </div>
                    <div class="flex justify-end space-x-3">
                        <button onclick="closeQuantityModal()" class="px-4 py-2 text-gray-600 hover:text-gray-800">Cancel</button>
                        <button onclick="confirmAddToCart(${productId})" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                            Add to Cart
                        </button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }

        function updateModalQuantity(change) {
            const input = document.getElementById('quantityInput');
            const newValue = parseInt(input.value) + change;
            if (newValue >= 1) {
                input.value = newValue;
            }
        }

        function closeQuantityModal() {
            const modal = document.querySelector('.fixed.inset-0');
            if (modal) {
                modal.remove();
            }
        }

        function confirmAddToCart(productId) {
            const quantity = parseInt(document.getElementById('quantityInput').value);
            fetch('add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    product_id: productId,
                    quantity: quantity
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    closeQuantityModal();
                    showSuccessNotification();
                    updateCartCount();
                } else {
                    alert('Failed to add item to cart. Please try again.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        }

        function showSuccessNotification() {
            const notification = document.createElement('div');
            notification.className = 'fixed bottom-4 right-4 bg-green-600 text-white px-6 py-3 rounded-lg shadow-lg z-50 flex items-center';
            notification.innerHTML = `
                <i class="fas fa-check-circle mr-2"></i>
                Item added to cart!
                <a href="cart.php" class="ml-4 underline">View Cart</a>
            `;
            document.body.appendChild(notification);
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }

        function updateCartCount() {
            fetch('get_cart_count.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const cartCount = document.getElementById('cart-count');
                    if (cartCount) {
                        cartCount.textContent = data.count || '0';
                    }
                }
            })
            .catch(error => {
                console.error('Error updating cart count:', error);
            });
        }
        
        function removeFromCart(productId) {
            cart = cart.filter(item => item.id !== productId);
            updateCartUI();
        }
        
        function updateQuantity(productId, change) {
            const item = cart.find(item => item.id === productId);
            if (item) {
                item.quantity += change;
                if (item.quantity <= 0) {
                    removeFromCart(productId);
                } else {
                    updateCartUI();
                }
            }
        }
        
        function updateCartUI() {
            const cartItems = document.getElementById('cartItems');
            const cartTotal = document.getElementById('cartTotal');
            
            // Remove the local cart count update and use the server-side count instead
            updateCartCount();
            
            // Update cart items
            cartItems.innerHTML = cart.map(item => `
                <div class="flex justify-between items-center border-b pb-4">
                    <div>
                        <h4 class="font-semibold">${item.name}</h4>
                        <p class="text-gray-600">Rp ${item.price.toLocaleString('id-ID')} each</p>
                    </div>
                    <div class="flex items-center space-x-2">
                        <button onclick="updateQuantity(${item.id}, -1)" 
                                class="text-gray-500 hover:text-gray-700">
                            <i class="fas fa-minus"></i>
                        </button>
                        <span class="mx-2">${item.quantity}</span>
                        <button onclick="updateQuantity(${item.id}, 1)" 
                                class="text-gray-500 hover:text-gray-700">
                            <i class="fas fa-plus"></i>
                        </button>
                        <button onclick="removeFromCart(${item.id})" 
                                class="ml-4 text-red-500 hover:text-red-700">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            `).join('');
            
            // Update total with proper currency format
            const total = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            cartTotal.textContent = `Rp ${total.toLocaleString('id-ID')}`;
        }

        function showCart() {
            document.getElementById('cartModal').classList.remove('hidden');
        }
        
        function closeCart() {
            document.getElementById('cartModal').classList.add('hidden');
        }
        
        function checkout() {
            if (cart.length === 0) {
                alert('Your cart is empty!');
                return;
            }
            // Redirect to cart.php instead of showing alert
            window.location.href = 'cart.php';
        }

        // Add click event to cart button
        document.querySelector('.fa-shopping-cart').parentElement.addEventListener('click', showCart);

        // Add smooth scrolling
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
        
        // Update cart count when page loads and set interval for real-time updates
        document.addEventListener('DOMContentLoaded', function() {
            updateCartCount();
            // Update cart count every 5 seconds
            setInterval(updateCartCount, 5000);
        });
        
        // Chart initialization
        const ctx = document.getElementById('salesChart').getContext('2d');
        
        // Fetch sales data from the database
        fetch('get_sales_data.php')
            .then(response => response.json())
            .then(data => {
                const salesChart = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: data.labels,
                        datasets: [{
                            label: 'Sales This Month',
                            data: data.values,
                            backgroundColor: Array(data.labels.length).fill('rgba(22, 163, 74, 0.2)'),
                            borderColor: Array(data.labels.length).fill('rgb(22, 163, 74)'),
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: 'Number of Orders'
                                }
                            },
                            x: {
                                title: {
                                    display: true,
                                    text: 'Products'
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                position: 'top',
                            },
                            title: {
                                display: true,
                                text: 'Product Sales Performance'
                            }
                        }
                    }
                });
            })
            .catch(error => console.error('Error fetching sales data:', error));
    </script>
</body>
</html>
