<?php
// Pastikan tidak ada output sebelum header
if (ob_get_level()) ob_clean();

// Konfigurasi error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');

// Optimasi session
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
ini_set('session.gc_maxlifetime', 1800); // 30 menit
ini_set('session.cookie_lifetime', 0); // Sampai browser ditutup

// Mulai session dengan penanganan error
try {
    session_start();
} catch (Exception $e) {
    // Jika gagal memulai session, buat session baru
    session_destroy();
    session_start();
}

// Set header untuk response JSON
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

// Set timeout untuk eksekusi script
set_time_limit(30); // Maksimal 30 detik

// Include file konfigurasi database
require_once __DIR__ . '/config/database.php';

// Fungsi untuk mendapatkan koneksi database
function getDbConnection() {
    static $db = null;
    
    if ($db === null) {
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            // Test koneksi
            $db->query('SELECT 1');
            
            // Set charset dan timezone
            $db->exec("SET NAMES 'utf8mb4' COLLATE 'utf8mb4_unicode_ci'");
            $db->exec("SET time_zone = '+07:00'");
            
        } catch (PDOException $e) {
            $error = [
                'message' => 'Koneksi database gagal',
                'error' => $e->getMessage(),
                'code' => $e->getCode()
            ];
            
            error_log('Database Error: ' . print_r($error, true));
            throw new Exception('Tidak dapat terhubung ke database. Kode: ' . $e->getCode());
        } catch (Exception $e) {
            error_log('Error in getDbConnection: ' . $e->getMessage());
            throw new Exception('Terjadi kesalahan saat menghubungkan ke database');
        }
    }
    
    return $db;
}

// Inisialisasi response array
$response = [
    'success' => false,
    'message' => 'Terjadi kesalahan. Silakan coba lagi.',
    'redirect' => '',
    'debug' => [
        'execution_time' => 0,
        'memory_usage' => memory_get_usage() / 1024 / 1024 . ' MB',
        'peak_memory' => memory_get_peak_usage() / 1024 / 1024 . ' MB'
    ]
];

// Mulai mengukur waktu eksekusi
$startTime = microtime(true);

// Fungsi untuk mengirim response dan menghentikan eksekusi
function sendJsonResponse($data, $statusCode = 200) {
    // Pastikan tidak ada output sebelumnya
    if (headers_sent()) {
        error_log('Headers already sent when trying to send JSON response');
        exit;
    }
    
    // Hapus data debug jika tidak dalam mode pengembangan
    if (!isset($_GET['debug']) && isset($data['debug'])) {
        unset($data['debug']);
    }
    
    // Encode data ke JSON
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    
    if ($json === false) {
        // Jika gagal encode, kirim error
        $json = json_encode([
            'success' => false,
            'message' => 'Error encoding response data',
            'json_error' => json_last_error_msg()
        ]);
        $statusCode = 500;
    }
    
    // Set header
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Length: ' . strlen($json));
    http_response_code($statusCode);
    
    // Output JSON
    echo $json;
    
    // Hentikan eksekusi
    exit;
}

try {
    // Validasi CSRF token
    if (!isset($_POST['csrf_token'])) {
        throw new Exception('CSRF token tidak ditemukan');
    }
    
    if (!isset($_SESSION['csrf_token'])) {
        throw new Exception('Sesi tidak valid. Silakan refresh halaman.');
    }
    
    if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        throw new Exception('Token keamanan tidak valid. Silakan coba lagi.');
    }
    
    // Debug: Tampilkan session dan POST data
    error_log('Session ID: ' . session_id());
    error_log('CSRF Token in Session: ' . ($_SESSION['csrf_token'] ?? 'Not set'));
    error_log('CSRF Token in POST: ' . ($_POST['csrf_token'] ?? 'Not provided'));
    error_log('POST Data: ' . print_r($_POST, true));
    error_log('Session Data: ' . print_r($_SESSION, true));

    // Debug: Tampilkan semua data POST
    error_log('Data POST: ' . print_r($_POST, true));
    
    // Validasi input
    $required_fields = ['name', 'email', 'phone', 'address', 'payment_method'];
    $missing_fields = [];
    
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || trim($_POST[$field]) === '') {
            $missing_fields[] = $field;
        }
    }
    
    if (!empty($missing_fields)) {
        throw new Exception("Field berikut tidak boleh kosong: " . implode(', ', $missing_fields));
    }

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $payment_method = $_POST['payment_method'];
    $notes = trim($_POST['notes'] ?? '');
    $user_id = $_SESSION['user_id'];

    // Koneksi database
    $database = new Database();
    $conn = $database->getConnection();

    // Mulai transaksi
    $conn->beginTransaction();

    try {
        // 1. Dapatkan item keranjang dan hitung total
        $stmt = $conn->prepare("
            SELECT c.*, p.name, p.harga as price 
            FROM cart c 
            JOIN products p ON c.product_id = p.id 
            WHERE c.user_id = ?
        ");
        $stmt->execute([$user_id]);
        $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($cart_items)) {
            throw new Exception('Keranjang belanja kosong');
        }

        // Hitung total
        $subtotal = 0;
        foreach ($cart_items as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }

        $shipping_cost = 15000; // Biaya pengiriman
        $total = $subtotal + $shipping_cost;

        // 2. Buat nomor order
        $order_number = 'ORD-' . date('Ymd') . '-' . strtoupper(uniqid());
        $order_status = $payment_method === 'cod' ? 'pending' : 'waiting_payment';
        $payment_status = $payment_method === 'cod' ? 'pending' : 'pending';

        // 3. Simpan data order
        $stmt = $conn->prepare("
            INSERT INTO orders (
                order_id, user_id, customer_name, customer_phone, 
                total_amount, status, payment_status, order_status, 
                payment_method, delivery_address, delivery_notes, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");

        $stmt->execute([
            $order_number,  // order_id
            $user_id,
            $name,
            $phone,
            $total,         // total_amount (sudah termasuk shipping)
            $order_status,  // status
            $payment_status,
            $order_status,  // order_status
            $payment_method,
            $address,       // delivery_address
            $notes          // delivery_notes
        ]);

        $order_id = $conn->lastInsertId();

        // 4. Simpan order details
        $stmt_detail = $conn->prepare("
            INSERT INTO order_details (
                order_id, product_id, quantity, price
            ) VALUES (?, ?, ?, ?)
        ");

        foreach ($cart_items as $item) {
            // Dapatkan harga terbaru dari database untuk memastikan konsistensi
            $stmt_price = $conn->prepare("SELECT harga FROM products WHERE id = ?");
            $stmt_price->execute([$item['product_id']]);
            $product = $stmt_price->fetch(PDO::FETCH_ASSOC);
            
            if (!$product) {
                throw new Exception('Produk tidak ditemukan');
            }
            
            $price = $product['harga'];
            
            // Simpan order detail
            $stmt_detail->execute([
                $order_id,
                $item['product_id'],
                $item['quantity'],
                $price
            ]);

            // Update stok produk - dinonaktifkan karena kolom stock tidak ada
            // $stmt_update_stock = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            // $stmt_update_stock->execute([$item['quantity'], $item['product_id']]);
        }

        // 5. Kosongkan keranjang
        $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->execute([$user_id]);

        // Commit transaksi
        $conn->commit();

        // Set response sukses
        $response['success'] = true;
        $response['message'] = 'Pesanan berhasil dibuat';
        $response['order_id'] = $order_id;
        $response['order_number'] = $order_number;
        
        // Tentukan halaman redirect berdasarkan metode pembayaran
        if ($payment_method === 'transfer') {
            $response['redirect'] = 'payment_confirmation.php?order_id=' . $order_id;
        } else {
            $response['redirect'] = 'order_success.php?order_id=' . $order_id;
        }

    } catch (Exception $e) {
        // Rollback transaksi jika terjadi error
        $conn->rollBack();
        throw $e;
    }

} catch (Exception $e) {
    // Log error
    $errorMessage = 'Error in process_checkout.php: ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine();
    error_log($errorMessage);
    
    // Update response dengan waktu eksekusi
    $response['debug']['execution_time'] = round((microtime(true) - $startTime) * 1000, 2) . ' ms';
    
    // Hanya tambahkan detail error di mode debug
    if (isset($_GET['debug'])) {
        $response['debug']['error'] = [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => explode("\n", $e->getTraceAsString())
        ];
    } else {
        $response['message'] = 'Terjadi kesalahan: ' . $e->getMessage();
    }
    
    sendJsonResponse($response, 400);
    exit;
}

// Tangkap error yang tidak tertangkap
register_shutdown_function(function() use ($startTime) {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        $response = [
            'success' => false,
            'message' => 'Terjadi kesalahan fatal. Silakan coba lagi nanti.',
            'debug' => [
                'execution_time' => round((microtime(true) - $startTime) * 1000, 2) . ' ms',
                'error' => [
                    'type' => $error['type'],
                    'message' => $error['message'],
                    'file' => $error['file'],
                    'line' => $error['line']
                ]
            ]
        ];
        
        // Pastikan tidak ada output sebelumnya
        while (ob_get_level()) ob_end_clean();
        
        // Hapus debug info jika tidak di mode debug
        if (!isset($_GET['debug'])) {
            unset($response['debug']);
        }
        
        // Kirim response
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(500);
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
});

// Update response dengan waktu eksekusi
$response['debug']['execution_time'] = round((microtime(true) - $startTime) * 1000, 2) . ' ms';

// Kirim response terakhir jika belum dikirim
if (!headers_sent()) {
    sendJsonResponse($response, $response['success'] ? 200 : 400);
}

// Pastikan response terakhir terkirim
if (!headers_sent()) {
    if (!isset($response['success'])) {
        $response = [
            'success' => false,
            'message' => 'Terjadi kesalahan yang tidak diketahui',
            'debug' => [
                'execution_time' => round((microtime(true) - $startTime) * 1000, 2) . ' ms',
                'memory_usage' => memory_get_usage() / 1024 / 1024 . ' MB'
            ]
        ];
    }
    // Hapus debug info jika tidak di mode debug
    if (!isset($_GET['debug']) && isset($response['debug'])) {
        unset($response['debug']);
    }
    sendJsonResponse($response, $response['success'] ? 200 : 400);
}
