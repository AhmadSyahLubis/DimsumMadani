<?php
require_once 'includes/auth_check.php';
require_once 'config/database.php';

if (!isset($_GET['id'])) {
    header('Location: my_orders.php');
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// Get order details
$order_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// Verify order belongs to user
$query = "SELECT o.*, 
            (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
          FROM orders o 
          WHERE o.id = :order_id AND o.user_id = :user_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':order_id', $order_id);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header('Location: my_orders.php?status=error&message=Pesanan+tidak+ditemukan');
    exit;
}

// Get order items
$query = "SELECT oi.*, p.name, p.image 
          FROM order_items oi 
          JOIN products p ON oi.product_id = p.id 
          WHERE oi.order_id = :order_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':order_id', $order_id);
$stmt->execute();
$order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format status
$status_class = '';
$status_text = '';
$payment_status_class = '';
$payment_status_text = '';

switch(strtolower($order['status'])) {
    case 'pending':
        $status_class = 'bg-yellow-100 text-yellow-800';
        $status_text = 'Menunggu Konfirmasi';
        break;
    case 'processing':
        $status_class = 'bg-blue-100 text-blue-800';
        $status_text = 'Diproses';
        break;
    case 'shipped':
        $status_class = 'bg-indigo-100 text-indigo-800';
        $status_text = 'Dikirim';
        break;
    case 'completed':
        $status_class = 'bg-green-100 text-green-800';
        $status_text = 'Selesai';
        break;
    case 'cancelled':
        $status_class = 'bg-red-100 text-red-800';
        $status_text = 'Dibatalkan';
        break;
    default:
        $status_class = 'bg-gray-100 text-gray-800';
        $status_text = 'Menunggu';
}

switch(strtolower($order['payment_status'])) {
    case 'paid':
        $payment_status_class = 'bg-green-100 text-green-800';
        $payment_status_text = 'Lunas';
        break;
    case 'processing':
        $payment_status_class = 'bg-blue-100 text-blue-800';
        $payment_status_text = 'Sedang Diproses';
        break;
    case 'pending':
        $payment_status_class = 'bg-yellow-100 text-yellow-800';
        $payment_status_text = 'Menunggu Pembayaran';
        break;
    case 'failed':
        $payment_status_class = 'bg-red-100 text-red-800';
        $payment_status_text = 'Gagal';
        break;
    default:
        $payment_status_class = 'bg-gray-100 text-gray-800';
        $payment_status_text = 'Menunggu';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan #<?php echo htmlspecialchars($order['order_number']); ?> - Dimsum Madani</title>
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
                    <a href="my_orders.php" class="text-gray-600 hover:text-green-600">
                        <i class="fas fa-arrow-left mr-2"></i>Kembali ke Daftar Pesanan
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-4xl mx-auto px-4 py-8">
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Pesanan #<?php echo htmlspecialchars($order['order_number']); ?></h1>
                <p class="text-sm text-gray-500">
                    Tanggal Pesan: <?php echo date('d M Y H:i', strtotime($order['created_at'])); ?>
                </p>
            </div>
            <div class="text-right">
                <span class="px-3 py-1 text-sm font-medium rounded-full <?php echo $status_class; ?>">
                    <?php echo $status_text; ?>
                </span>
                <div class="mt-1 text-sm text-gray-500">
                    Status Pembayaran: 
                    <span class="font-medium <?php echo $payment_status_class; ?> px-2 py-0.5 rounded-full">
                        <?php echo $payment_status_text; ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Order Items -->
            <div class="md:col-span-2">
                <div class="bg-white shadow overflow-hidden sm:rounded-lg">
                    <div class="px-4 py-5 sm:px-6 bg-gray-50">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">
                            Detail Pesanan
                        </h3>
                    </div>
                    <div class="border-t border-gray-200">
                        <ul class="divide-y divide-gray-200">
                            <?php foreach ($order_items as $item): ?>
                            <li class="p-4">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-16 w-16 rounded-md overflow-hidden bg-gray-100">
                                        <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="h-full w-full object-cover">
                                    </div>
                                    <div class="ml-4 flex-1">
                                        <div class="flex justify-between text-base font-medium text-gray-900">
                                            <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                                            <p class="ml-4">Rp <?php echo number_format($item['unit_price'], 0, ',', '.'); ?></p>
                                        </div>
                                        <p class="mt-1 text-sm text-gray-500">
                                            Jumlah: <?php echo $item['quantity']; ?>
                                        </p>
                                        <p class="mt-1 text-sm font-medium text-gray-900">
                                            Subtotal: Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?>
                                        </p>
                                    </div>
                                </div>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="border-t border-gray-200 px-4 py-4 sm:px-6">
                            <div class="flex justify-between text-base font-medium text-gray-900">
                                <p>Total Pembayaran</p>
                                <p>Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></p>
                            </div>
                            <p class="mt-1 text-sm text-gray-500">
                                <?php if ($order['payment_method'] === 'transfer'): ?>
                                    Pembayaran via Transfer Bank
                                <?php else: ?>
                                    Pembayaran di Tempat (Cash)
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="space-y-6">
                <!-- Customer Info -->
                <div class="bg-white shadow overflow-hidden sm:rounded-lg">
                    <div class="px-4 py-5 sm:px-6 bg-gray-50">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">
                            Informasi Pelanggan
                        </h3>
                    </div>
                    <div class="border-t border-gray-200 px-4 py-5 sm:p-6">
                        <dl class="grid grid-cols-1 gap-x-4 gap-y-4">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Nama</dt>
                                <dd class="mt-1 text-sm text-gray-900"><?php echo htmlspecialchars($order['customer_name']); ?></dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">No. Telepon</dt>
                                <dd class="mt-1 text-sm text-gray-900"><?php echo htmlspecialchars($order['customer_phone']); ?></dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Alamat Pengiriman</dt>
                                <dd class="mt-1 text-sm text-gray-900"><?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?></dd>
                            </div>
                            <?php if (!empty($order['delivery_notes'])): ?>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Catatan</dt>
                                <dd class="mt-1 text-sm text-gray-900"><?php echo nl2br(htmlspecialchars($order['delivery_notes'])); ?></dd>
                            </div>
                            <?php endif; ?>
                        </dl>
                    </div>
                </div>

                <!-- Payment Info -->
                <?php if ($order['payment_status'] === 'processing' && !empty($order['payment_proof'])): ?>
                <div class="bg-white shadow overflow-hidden sm:rounded-lg">
                    <div class="px-4 py-5 sm:px-6 bg-gray-50">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">
                            Bukti Pembayaran
                        </h3>
                    </div>
                    <div class="border-t border-gray-200 p-4">
                        <div class="aspect-w-16 aspect-h-9 bg-gray-100 rounded-lg overflow-hidden">
                            <img src="uploads/payments/<?php echo htmlspecialchars($order['payment_proof']); ?>" 
                                 alt="Bukti Pembayaran" 
                                 class="w-full h-full object-contain">
                        </div>
                        <p class="mt-2 text-sm text-gray-500 text-center">
                            Menunggu verifikasi admin
                        </p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Order Actions -->
                <div class="bg-white shadow overflow-hidden sm:rounded-lg">
                    <div class="px-4 py-5 sm:px-6 bg-gray-50">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">
                            Aksi
                        </h3>
                    </div>
                    <div class="border-t border-gray-200 p-4 space-y-4">
                        <?php if ($order['payment_status'] === 'pending' && $order['payment_method'] === 'transfer'): ?>
                            <a href="payment_confirmation.php?order_id=<?php echo $order['id']; ?>" 
                               class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                                <i class="fas fa-credit-card mr-2"></i> Konfirmasi Pembayaran
                            </a>
                        <?php endif; ?>
                        
                        <a href="#" 
                           class="w-full flex justify-center py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                            <i class="fas fa-print mr-2"></i> Cetak Invoice
                        </a>
                        
                        <?php if (in_array(strtolower($order['status']), ['pending', 'processing'])): ?>
                        <button type="button" 
                                onclick="cancelOrder(<?php echo $order['id']; ?>)"
                                class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500">
                            <i class="fas fa-times mr-2"></i> Batalkan Pesanan
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    function cancelOrder(orderId) {
        if (confirm('Apakah Anda yakin ingin membatalkan pesanan ini?')) {
            fetch('cancel_order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    order_id: orderId,
                    csrf_token: '<?php echo $_SESSION['csrf_token'] ?? ''; ?>'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Pesanan berhasil dibatalkan');
                    window.location.reload();
                } else {
                    alert(data.message || 'Gagal membatalkan pesanan');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan. Silakan coba lagi.');
            });
        }
    }

    // Tampilkan notifikasi dari URL jika ada
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const status = urlParams.get('status');
        const message = urlParams.get('message');
        
        if (status && message) {
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 ${
                status === 'success' ? 'bg-green-100 border-l-4 border-green-500 text-green-700' : 
                status === 'error' ? 'bg-red-100 border-l-4 border-red-500 text-red-700' :
                'bg-blue-100 border-l-4 border-blue-500 text-blue-700'
            }`;
            
            notification.innerHTML = `
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        ${status === 'success' ? '<i class="fas fa-check-circle"></i>' : 
                          status === 'error' ? '<i class="fas fa-exclamation-circle"></i>' :
                          '<i class="fas fa-info-circle"></i>'}
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium">${decodeURIComponent(message)}</p>
                    </div>
                    <div class="ml-4">
                        <button onclick="this.parentNode.parentNode.remove()" class="text-gray-500 hover:text-gray-700">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(notification);
            
            // Hapus notifikasi setelah 5 detik
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 5000);
            
            // Hapus parameter dari URL tanpa reload halaman
            const url = new URL(window.location);
            url.searchParams.delete('status');
            url.searchParams.delete('message');
            window.history.replaceState({}, '', url);
        }
    });
    </script>
</body>
</html>
