<?php
require_once __DIR__ . '/../config/auth.php';
require_role(['siswa', 'tu', 'pejabat', 'admin']);

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT user_id, lampiran FROM pengajuan_surat WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $id]);
$row = $stmt->fetch();

if (!$row || empty($row['lampiran'])) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}

// Isolasi hak akses: siswa hanya boleh membuka miliknya sendiri
if ($_SESSION['role'] === 'siswa' && (int)$row['user_id'] !== (int)$_SESSION['user_id']) {
    http_response_code(403);
    exit('Akses ditolak. Anda tidak berhak melihat berkas ini.');
}

$filename = basename($row['lampiran']);
$filepath = __DIR__ . '/../uploads/' . $filename;

if (!is_file($filepath)) {
    http_response_code(404);
    exit('File fisik tidak ditemukan di server.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($filepath) ?: 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($filepath));
header('Content-Disposition: inline; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');
readfile($filepath);
exit;