-- Tambah kolom yang diperlukan ke tabel orders
ALTER TABLE orders
ADD COLUMN order_id VARCHAR(50) AFTER id,
ADD COLUMN payment_method VARCHAR(20) DEFAULT 'cash',
ADD COLUMN payment_status VARCHAR(20) DEFAULT 'pending',
ADD COLUMN order_status VARCHAR(20) DEFAULT 'menunggu_pembayaran',
ADD COLUMN delivery_notes TEXT,
ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- Buat index untuk pencarian yang lebih cepat
ALTER TABLE orders ADD INDEX idx_user_id (user_id);
ALTER TABLE orders ADD INDEX idx_order_id (order_id);

-- Perbarui nilai order_id yang sudah ada (jika ada data lama)
UPDATE orders SET order_id = CONCAT('ORD-', LPAD(id, 8, '0')) WHERE order_id IS NULL;
