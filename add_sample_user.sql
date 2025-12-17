-- Menambahkan user biasa
INSERT INTO users (name, email, password, phone, address, role, created_at, updated_at) 
VALUES (
    'Pelanggan Biasa', 
    'user@dimsummadani.com', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: user123
    '081234567890',
    'Jl. Contoh No. 123, Kota Bandung',
    'customer',
    NOW(),
    NOW()
);

-- Menampilkan data user yang baru ditambahkan
SELECT * FROM users WHERE email = 'user@dimsummadani.com';
