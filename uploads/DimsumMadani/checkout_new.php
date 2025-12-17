<?php
session_start();
require_once 'includes/auth_check.php';
require_once 'config/database.php';

// Inisialisasi variabel
$error = '';
$success = '';
$cart_items = [];
$user = [];
$total = 0;
$subtotal = 0;
$shipping_cost = 15000; // Biaya pengiriman default

// Koneksi database
$database = new Database();
$conn = $database->getConnection();

try {
    // Dapatkan data user
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Dapatkan item keranjang
    $stmt = $conn->prepare("
        SELECT c.*, p.name, p.price, p.image, p.stock
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Hitung subtotal dan periksa stok
    foreach ($cart_items as $item) {
        if ($item['quantity'] > $item['stock']) {
            $error = "Maaf, stok untuk produk " . htmlspecialchars($item['name']) . " tidak mencukupi.";
            break;
        }
        $subtotal += $item['price'] * $item['quantity'];
    }
    
    $total = $subtotal + $shipping_cost;

} catch (PDOException $e) {
    $error = "Terjadi kesalahan: " . $e->getMessage();
}

// Jika keranjang kosong, arahkan ke halaman keranjang
if (empty($cart_items) && empty($error)) {
    header('Location: cart.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Dimsum Madani</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <!-- Header -->
    <?php include 'includes/header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold mb-8">Checkout</h1>
        
        <?php if ($error): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
                <p><?php echo $error; ?></p>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <!-- Form Data Pengiriman -->
            <div class="md:col-span-2">
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                    <h2 class="text-xl font-semibold mb-4">Data Pengiriman</h2>
                    
                    <form id="checkoutForm" action="process_checkout.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                        
                        <div class="mb-4">
                            <label class="block text-gray-700 mb-2" for="name">Nama Lengkap</label>
                            <input type="text" id="name" name="name" required
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                   value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>">
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-gray-700 mb-2" for="email">Email</label>
                                <input type="email" id="email" name="email" required
                                       class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                       value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-gray-700 mb-2" for="phone">Nomor Telepon</label>
                                <input type="tel" id="phone" name="phone" required
                                       class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-gray-700 mb-2" for="address">Alamat Lengkap</label>
                            <textarea id="address" name="address" rows="3" required
                                      class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold mb-3">Metode Pembayaran</h3>
                            <div class="space-y-2">
                                <label class="flex items-center p-3 border rounded-lg hover:bg-gray-50 cursor-pointer">
                                    <input type="radio" name="payment_method" value="cod" class="form-radio h-5 w-5 text-blue-600" checked>
                                    <span class="ml-3">Bayar di Tempat (COD)</span>
                                </label>
                                <label class="flex items-center p-3 border rounded-lg hover:bg-gray-50 cursor-pointer">
                                    <input type="radio" name="payment_method" value="transfer" class="form-radio h-5 w-5 text-blue-600">
                                    <span class="ml-3">Transfer Bank</span>
                                </label>
                            </div>
                        </div>
                        
                        <div id="transferDetails" class="hidden bg-blue-50 p-4 rounded-lg mb-6">
                            <h4 class="font-semibold mb-2">Rekening Pembayaran:</h4>
                            <p>Bank: BCA (Bank Central Asia)</p>
                            <p>No. Rekening: 123 456 7890</p>
                            <p>Atas Nama: DIMSUM MADANI</p>
                            <p class="mt-2 text-sm text-gray-600">Harap transfer sesuai total pesanan Anda.</p>
                        </div>
                        
                        <div class="mb-4">
                            <label class="block text-gray-700 mb-2" for="notes">Catatan Pesanan (Opsional)</label>
                            <textarea id="notes" name="notes" rows="2"
                                      class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                      placeholder="Contoh: Jangan pakai sambal, dll."></textarea>
                        </div>
                        
                        <button type="submit" id="submitBtn" class="w-full bg-blue-600 text-white py-3 px-4 rounded-lg hover:bg-blue-700 transition duration-300 flex items-center justify-center">
                            <span id="submitText">Buat Pesanan</span>
                            <span id="submitSpinner" class="hidden ml-2">
                                <i class="fas fa-spinner fa-spin"></i>
                            </span>
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Ringkasan Pesanan -->
            <div class="md:col-span-1">
                <div class="bg-white rounded-lg shadow-md p-6 sticky top-4">
                    <h2 class="text-xl font-semibold mb-4">Ringkasan Pesanan</h2>
                    
                    <div class="space-y-4">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="flex justify-between items-start pb-4 border-b">
                                <div class="flex items-center">
                                    <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                         class="w-16 h-16 object-cover rounded">
                                    <div class="ml-3">
                                        <h4 class="font-medium"><?php echo htmlspecialchars($item['name']); ?></h4>
                                        <p class="text-sm text-gray-600"><?php echo $item['quantity']; ?> x Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></p>
                                    </div>
                                </div>
                                <span class="font-medium">Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?></span>
                            </div>
                        <?php endforeach; ?>
                        
                        <div class="space-y-2 pt-2">
                            <div class="flex justify-between">
                                <span>Subtotal</span>
                                <span>Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span>Ongkos Kirim</span>
                                <span>Rp <?php echo number_format($shipping_cost, 0, ',', '.'); ?></span>
                            </div>
                            <div class="flex justify-between font-semibold text-lg pt-2 border-t">
                                <span>Total</span>
                                <span>Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Tampilkan detail transfer jika metode pembayaran transfer dipilih
        document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const transferDetails = document.getElementById('transferDetails');
                if (this.value === 'transfer') {
                    transferDetails.classList.remove('hidden');
                } else {
                    transferDetails.classList.add('hidden');
                }
            });
        });

        // Handle form submission
        document.getElementById('checkoutForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            const submitText = document.getElementById('submitText');
            const submitSpinner = document.getElementById('submitSpinner');
            
            // Tampilkan loading
            submitBtn.disabled = true;
            submitText.textContent = 'Memproses...';
            submitSpinner.classList.remove('hidden');
            
            // Lanjutkan submit form
            return true;
        });
    </script>
</body>
</html>
