<?php
// Aktifkan error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Periksa apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = 'Anda harus login untuk melihat halaman ini';
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Periksa apakah ada order_id yang dikirim
$order_id = $_GET['order_id'] ?? null;

if (!$order_id) {
    // Coba dapatkan dari session jika ada
    if (isset($_SESSION['order_details'])) {
        $order = $_SESSION['order_details'];
        $order_items = $order['items'] ?? [];
        $order['from_session'] = true;
    } else {
        $_SESSION['error_message'] = 'ID Pesanan tidak valid';
        header('Location: index.php');
        exit;
    }
} else {
    // Coba dapatkan pesanan dari database
    require_once 'config/database.php';
    $database = new Database();
    $conn = $database->getConnection();

    // Cari pesanan berdasarkan ID atau order_id
    $order_query = "SELECT * FROM orders WHERE (id = :order_id OR order_id = :order_id) AND user_id = :user_id LIMIT 1";
    $stmt = $conn->prepare($order_query);
    $stmt->execute([
        ':order_id' => $order_id,
        ':user_id' => $user_id
    ]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($order) {
        // Dapatkan item pesanan
        $items_query = "SELECT oi.*, p.name, p.image, p.price 
                       FROM order_items oi 
                       JOIN products p ON oi.product_id = p.id 
                       WHERE oi.order_id = :order_id";
        $stmt = $conn->prepare($items_query);
        $stmt->execute([':order_id' => $order['id']]);
        $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Simpan ke session untuk referensi
        $_SESSION['order_details'] = array_merge($order, ['items' => $order_items]);
    } else if (isset($_SESSION['order_details'])) {
        // Jika tidak ditemukan di database, coba dari session
        $order = $_SESSION['order_details'];
        $order_items = $order['items'] ?? [];
        $order['from_session'] = true;
    } else {
        $_SESSION['error_message'] = 'Pesanan tidak ditemukan. ID: ' . htmlspecialchars($order_id);
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Berhasil - Dimsum Madani</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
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
                        <i class="fas fa-home mr-1"></i> Beranda
                    </a>
                    <a href="orders.php" class="text-green-600 hover:text-green-700">
                        <i class="fas fa-receipt mr-1"></i> Pesanan Saya
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Success Message -->
    <div class="max-w-4xl mx-auto px-4 py-12">
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <!-- Header -->
            <div class="bg-green-100 px-6 py-8 text-center">
                <div class="w-20 h-20 bg-green-500 text-white rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-check text-3xl"></i>
                </div>
                <h1 class="text-2xl font-bold text-gray-900 mb-2">Pesanan Berhasil Diterima!</h1>
                <p class="text-gray-600">Terima kasih telah berbelanja di Dimsum Madani</p>
                <p class="text-gray-600">No. Pesanan: <span class="font-semibold"><?php echo htmlspecialchars($order['order_id']); ?></span></p>
            </div>

            <!-- Order Summary -->
            <div class="p-6 border-b">
                <h2 class="text-xl font-semibold mb-4">Ringkasan Pesanan</h2>
                <div class="space-y-4">
                    <?php foreach ($order_items as $item): ?>
                    <div class="flex justify-between items-center">
                        <div class="flex items-center">
                            <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($item['name']); ?>"
                                 class="w-16 h-16 object-cover rounded-lg mr-4">
                            <div>
                                <h3 class="font-medium"><?php echo htmlspecialchars($item['name']); ?></h3>
                                <p class="text-gray-600 text-sm"><?php echo $item['quantity']; ?> x Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></p>
                            </div>
                        </div>
                        <p class="font-semibold">Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-6 pt-4 border-t">
                    <div class="flex justify-between mb-2">
                        <span>Subtotal</span>
                        <span>Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></span>
                    </div>
                    <div class="flex justify-between mb-2">
                        <span>Ongkos Kirim</span>
                        <span>Gratis</span>
                    </div>
                    <div class="flex justify-between text-lg font-bold mt-4 pt-4 border-t">
                        <span>Total Pembayaran</span>
                        <span>Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Order Details -->
            <div class="p-6">
                <h2 class="text-xl font-semibold mb-4">Detail Pengiriman</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h3 class="font-medium text-gray-700 mb-2">Alamat Pengiriman</h3>
                        <p class="text-gray-600">
                            <?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?>
                        </p>
                        <?php if (!empty($order['delivery_notes'])): ?>
                        <p class="mt-2">
                            <span class="font-medium">Catatan: </span>
                            <span class="text-gray-600"><?php echo htmlspecialchars($order['delivery_notes']); ?></span>
                        </p>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h3 class="font-medium text-gray-700 mb-2">Status Pesanan</h3>
                        <div class="bg-blue-50 text-blue-700 px-4 py-2 rounded-lg inline-block">
                            <?php 
                            $status_text = [
                                'menunggu_pembayaran' => 'Menunggu Pembayaran',
                                'diproses' => 'Sedang Diproses',
                                'dikirim' => 'Sedang Dikirim',
                                'selesai' => 'Selesai',
                                'dibatalkan' => 'Dibatalkan'
                            ];
                            echo $status_text[$order['order_status']] ?? $order['order_status'];
                            ?>
                        </div>
                        
                        <div class="mt-4">
                            <h3 class="font-medium text-gray-700 mb-2">Pembayaran</h3>
                            <div class="bg-green-50 text-green-700 px-4 py-2 rounded-lg inline-block">
                                <?php 
                                $payment_status = [
                                    'pending' => 'Menunggu Pembayaran',
                                    'success' => 'Berhasil',
                                    'failed' => 'Gagal',
                                    'expired' => 'Kadaluarsa'
                                ];
                                echo $payment_status[$order['payment_status']] ?? $order['payment_status'];
                                ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="mt-8 flex flex-col sm:flex-row gap-4">
                    <a href="orders.php" 
                       class="bg-white border border-green-600 text-green-600 hover:bg-green-50 px-6 py-3 rounded-lg text-center font-medium transition duration-300">
                        Lihat Semua Pesanan
                    </a>
                    <a href="index.php" 
                       class="bg-green-600 text-white hover:bg-green-700 px-6 py-3 rounded-lg text-center font-medium transition duration-300">
                        Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-white border-t mt-12 py-8">
        <div class="max-w-7xl mx-auto px-4">
            <div class="text-center text-gray-600">
                <p>© <?php echo date('Y'); ?> Dimsum Madani. All rights reserved.</p>
                <div class="flex justify-center space-x-6 mt-4">
                    <a href="#" class="text-gray-500 hover:text-green-600">
                        <i class="fab fa-whatsapp text-xl"></i>
                    </a>
                    <a href="#" class="text-gray-500 hover:text-green-600">
                        <i class="fab fa-instagram text-xl"></i>
                    </a>
                    <a href="#" class="text-gray-500 hover:text-green-600">
                        <i class="fab fa-facebook text-xl"></i>
                    </a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
