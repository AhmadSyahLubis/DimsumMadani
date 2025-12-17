<?php
session_start();
require_once 'includes/auth_check.php';
require_once 'config/database.php';

// Ambil order_id dari URL
$order_id = $_GET['order_id'] ?? 0;

if (!$order_id) {
    header('Location: index.php');
    exit();
}

// Dapatkan detail pesanan
$order = [];
$order_items = [];

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // Dapatkan data pesanan
    $stmt = $conn->prepare("
        SELECT o.*, 
               CASE 
                   WHEN o.payment_method = 'cod' THEN 'Bayar di Tempat (COD)'
                   WHEN o.payment_method = 'transfer' THEN 'Transfer Bank'
                   ELSE o.payment_method 
               END as payment_method_display,
               DATE_FORMAT(o.created_at, '%d %M %Y %H:%i') as order_date
        FROM orders o 
        WHERE o.id = ? AND o.user_id = ?
    ");
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        throw new Exception('Pesanan tidak ditemukan');
    }
    
    // Dapatkan item pesanan
    $stmt = $conn->prepare("
        SELECT oi.*, p.image 
        FROM order_items oi
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Berhasil - Dimsum Madani</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <!-- Header -->
    <?php include 'includes/header.php'; ?>

    <div class="container mx-auto px-4 py-12 max-w-4xl">
        <?php if (isset($error)): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
                <p><?php echo htmlspecialchars($error); ?></p>
            </div>
            <div class="text-center">
                <a href="index.php" class="inline-block bg-blue-600 text-white py-2 px-6 rounded-lg hover:bg-blue-700 transition">
                    Kembali ke Beranda
                </a>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-lg shadow-md p-8 text-center">
                <div class="mb-6">
                    <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-check-circle text-4xl text-green-500"></i>
                    </div>
                    <h1 class="text-3xl font-bold text-gray-800 mb-2">Pesanan Berhasil Ditempatkan!</h1>
                    <p class="text-gray-600">Terima kasih telah berbelanja di Dimsum Madani</p>
                    <p class="text-gray-500 text-sm mt-2">No. Pesanan: <?php echo htmlspecialchars($order['order_number']); ?></p>
                </div>
                
                <div class="bg-blue-50 p-6 rounded-lg mb-8 text-left">
                    <h2 class="text-lg font-semibold mb-4">Detail Pesanan</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                        <div>
                            <h3 class="font-medium text-gray-700">Tanggal Pesanan</h3>
                            <p class="text-gray-600"><?php echo $order['order_date']; ?></p>
                        </div>
                        <div>
                            <h3 class="font-medium text-gray-700">Metode Pembayaran</h3>
                            <p class="text-gray-600"><?php echo htmlspecialchars($order['payment_method_display']); ?></p>
                        </div>
                        <div>
                            <h3 class="font-medium text-gray-700">Status Pesanan</h3>
                            <p class="text-gray-600 capitalize">
                                <?php 
                                $status = str_replace('_', ' ', $order['status']);
                                echo ucfirst($status); 
                                ?>
                            </p>
                        </div>
                        <div>
                            <h3 class="font-medium text-gray-700">Total Pembayaran</h3>
                            <p class="text-xl font-bold text-blue-600">Rp <?php echo number_format($order['total'], 0, ',', '.'); ?></p>
                        </div>
                    </div>
                    
                    <?php if ($order['payment_method'] === 'transfer'): ?>
                        <div class="mt-4 p-4 bg-white rounded border border-blue-200">
                            <h3 class="font-semibold text-gray-700 mb-2">Instruksi Pembayaran:</h3>
                            <ol class="list-decimal list-inside space-y-1 text-gray-700">
                                <li>Lakukan transfer sebesar <span class="font-semibold">Rp <?php echo number_format($order['total'], 0, ',', '.'); ?></span></li>
                                <li>Ke rekening BCA: <span class="font-mono">123 456 7890</span> a.n. DIMSUM MADANI</li>
                                <li>Unggah bukti transfer di halaman <a href="payment_confirmation.php?order_id=<?php echo $order_id; ?>" class="text-blue-600 hover:underline">Konfirmasi Pembayaran</a></li>
                            </ol>
                        </div>
                    <?php endif; ?>
                </div>
                
                <h2 class="text-xl font-semibold mb-4 text-left">Rincian Pesanan</h2>
                <div class="border rounded-lg overflow-hidden mb-8">
                    <?php foreach ($order_items as $item): ?>
                        <div class="p-4 border-b last:border-b-0 flex justify-between items-center">
                            <div class="flex items-center">
                                <?php if (!empty($item['image'])): ?>
                                    <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                         class="w-16 h-16 object-cover rounded">
                                <?php endif; ?>
                                <div class="ml-4">
                                    <h4 class="font-medium"><?php echo htmlspecialchars($item['product_name']); ?></h4>
                                    <p class="text-sm text-gray-600"><?php echo $item['quantity']; ?> x Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></p>
                                </div>
                            </div>
                            <span class="font-medium">Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></span>
                        </div>
                    <?php endforeach; ?>
                    
                    <div class="p-4 bg-gray-50 border-t">
                        <div class="flex justify-between py-1">
                            <span>Subtotal</span>
                            <span>Rp <?php echo number_format($order['subtotal'], 0, ',', '.'); ?></span>
                        </div>
                        <div class="flex justify-between py-1">
                            <span>Ongkos Kirim</span>
                            <span>Rp <?php echo number_format($order['shipping_cost'], 0, ',', '.'); ?></span>
                        </div>
                        <div class="flex justify-between py-1 font-semibold text-lg">
                            <span>Total</span>
                            <span>Rp <?php echo number_format($order['total'], 0, ',', '.'); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="flex flex-col sm:flex-row gap-4 justify-center mt-8">
                    <a href="index.php" class="inline-block bg-white border border-blue-600 text-blue-600 py-2 px-6 rounded-lg hover:bg-blue-50 transition text-center">
                        Kembali ke Beranda
                    </a>
                    <a href="orders.php" class="inline-block bg-blue-600 text-white py-2 px-6 rounded-lg hover:bg-blue-700 transition text-center">
                        Lihat Pesanan Saya
                    </a>
                    <?php if ($order['payment_method'] === 'transfer'): ?>
                        <a href="payment_confirmation.php?order_id=<?php echo $order_id; ?>" class="inline-block bg-green-600 text-white py-2 px-6 rounded-lg hover:bg-green-700 transition text-center">
                            Konfirmasi Pembayaran
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Scroll ke atas saat halaman dimuat
        window.onload = function() {
            window.scrollTo(0, 0);
        };
    </script>
</body>
</html>
