<?php
require_once 'includes/auth_check.php';
require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Get user's cart items if they exist
$user_id = $_SESSION['user_id'];
$query = "SELECT c.id, c.product_id, c.quantity, p.name, p.price, p.image 
          FROM cart c 
          JOIN products p ON c.product_id = p.id 
          WHERE c.user_id = :user_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - Dimsum Madani</title>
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
                        <i class="fas fa-arrow-left mr-2"></i>Kembali ke Menu
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Cart Content -->
    <div class="max-w-7xl mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold mb-8">Keranjang Belanja Anda</h1>
        
        <?php if (!empty($cart_items)): ?>
            <div class="grid grid-cols-1 gap-6">
                <?php 
                $total = 0;
                foreach ($cart_items as $item): 
                    $subtotal = $item['price'] * $item['quantity'];
                    $total += $subtotal;
                ?>
                <div class="bg-white rounded-lg shadow-md overflow-hidden">
                    <div class="p-6 flex items-center">
                        <img src="<?php echo htmlspecialchars($item['image'] ?? 'placeholder.jpg'); ?>" 
                             alt="<?php echo htmlspecialchars($item['name']); ?>"
                             class="w-24 h-24 object-cover rounded-lg">
                        <div class="ml-6 flex-grow">
                            <h3 class="text-xl font-semibold"><?php echo htmlspecialchars($item['name']); ?></h3>
                            <p class="text-green-600 font-bold mt-2">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></p>
                            <div class="flex items-center mt-4">
                                <button onclick="updateQuantity(<?php echo $item['id']; ?>, -1)" 
                                        class="bg-gray-200 text-gray-700 px-3 py-1 rounded-l hover:bg-gray-300">
                                    <i class="fas fa-minus"></i>
                                </button>
                                <span class="bg-gray-100 px-4 py-1"><?php echo $item['quantity']; ?></span>
                                <button onclick="updateQuantity(<?php echo $item['id']; ?>, 1)" 
                                        class="bg-gray-200 text-gray-700 px-3 py-1 rounded-r hover:bg-gray-300">
                                    <i class="fas fa-plus"></i>
                                </button>
                                <button onclick="removeItem(<?php echo $item['id']; ?>)" 
                                        class="ml-4 text-red-500 hover:text-red-700">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        <div class="ml-6">
                            <p class="text-lg font-bold">Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>

                <!-- Order Summary -->
                <div class="bg-white rounded-lg shadow-md p-6 mt-6">
                    <h2 class="text-xl font-bold mb-4">Ringkasan Pesanan</h2>
                    <div class="flex justify-between mb-4">
                        <span>Total</span>
                        <span class="font-bold">Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                    </div>
                    <button onclick="checkout()" 
                            class="w-full bg-green-600 text-white py-3 rounded-lg hover:bg-green-700 transition duration-300">
                        Lanjut ke Pembayaran
                    </button>
                </div>
            </div>
        <?php else: ?>
            <div class="text-center py-12">
                <div class="text-gray-500 mb-4">
                    <i class="fas fa-shopping-cart text-6xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-gray-900">Keranjang belanja Anda kosong</h2>
                <p class="mt-2 text-gray-600">Tambahkan beberapa item ke keranjang Anda</p>
                <a href="index.php" class="mt-6 inline-block bg-green-600 text-white px-6 py-3 rounded-full hover:bg-green-700 transition duration-300">
                    Lihat Menu
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script>
    function updateQuantity(cartId, change) {
        fetch('update_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                cart_id: cartId,
                change: change
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Gagal memperbarui jumlah. Silakan coba lagi.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan. Silakan coba lagi.');
        });
    }

    function removeItem(cartId) {
        if (confirm('Apakah Anda yakin ingin menghapus item ini?')) {
            fetch('remove_cart_item.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    cart_id: cartId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Gagal menghapus item. Silakan coba lagi.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan. Silakan coba lagi.');
            });
        }
    }

    function checkout() {
        // Periksa apakah keranjang kosong
        const cartItems = document.querySelectorAll('.bg-white.rounded-lg.shadow-md.overflow-hidden');
        if (cartItems.length === 0) {
            alert('Keranjang belanja Anda kosong!');
            return;
        }
        // Arahkan ke halaman checkout
        window.location.href = 'checkout.php';
    }
    </script>
</body>
</html>
