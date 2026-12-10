<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'db_surat_sekolah');
define('DB_USER', 'root');
define('DB_PASS', '');
define('BASE_URL', '/sistem-surat');

// Konfigurasi Identitas Instansi (untuk kop & nomor surat)
define('INSTANSI_NAMA', 'SMK PGRI 2 PONOROGO');
define('INSTANSI_KODE', 'SMK-PGRI2');
define('INSTANSI_KOTA', 'Ponorogo');
define('INSTANSI_ALAMAT', 'Jl. Soekarno Hatta, Ponorogo, Jawa Timur');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}