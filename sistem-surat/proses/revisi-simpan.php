<?php
require_once __DIR__ . '/../config/auth.php';
if (!isset($pdo)) {
    require_once __DIR__ . '/../config/koneksi.php';
}

require_role(['siswa']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../siswa/riwayat.php');
    exit;
}

$tokenSesi = function_exists('csrf_token') ? csrf_token() : ($_SESSION['csrf_token'] ?? '');
if ($tokenSesi === '' || !hash_equals($tokenSesi, $_POST['csrf_token'] ?? '')) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Token keamanan tidak valid. Silakan muat ulang halaman.'
    ];
    header('Location: ../siswa/riwayat.php');
    exit;
}

$pengajuanId  = (int) ($_POST['pengajuan_id'] ?? 0);
$sessionUser  = $_SESSION['user'] ?? $_SESSION;
$userId       = (int) ($sessionUser['id'] ?? $_SESSION['user_id'] ?? 0);
$siswaIdSess  = (int) ($sessionUser['siswa_id'] ?? $_SESSION['siswa_id'] ?? 0);
$usernameSess = trim((string) ($sessionUser['username'] ?? $_SESSION['username'] ?? ''));

$siswa = null;
if ($siswaIdSess > 0) {
    $stmtSiswa = $pdo->prepare("SELECT id, nis FROM siswa WHERE id = :sid LIMIT 1");
    $stmtSiswa->execute([':sid' => $siswaIdSess]);
    $siswa = $stmtSiswa->fetch(PDO::FETCH_ASSOC);
} elseif ($usernameSess !== '') {
    $stmtSiswa = $pdo->prepare("SELECT id, nis FROM siswa WHERE nis = :nis LIMIT 1");
    $stmtSiswa->execute([':nis' => $usernameSess]);
    $siswa = $stmtSiswa->fetch(PDO::FETCH_ASSOC);
} else {
    $stmtSiswa = $pdo->prepare("
        SELECT s.id, s.nis
        FROM siswa s
        INNER JOIN users u ON u.username = s.nis
        WHERE u.id = :uid
        LIMIT 1
    ");
    $stmtSiswa->execute([':uid' => $userId]);
    $siswa = $stmtSiswa->fetch(PDO::FETCH_ASSOC);
}

$colsPengajuan = $pdo->query("SHOW COLUMNS FROM pengajuan_surat")->fetchAll(PDO::FETCH_COLUMN);

if (in_array('user_id', $colsPengajuan, true)) {
    $ownerCol = 'user_id';
    $ownerVal = $userId;
} elseif (in_array('nis', $colsPengajuan, true)) {
    $ownerCol = 'nis';
    $ownerVal = $siswa['nis'] ?? $usernameSess;
} elseif (in_array('id_siswa', $colsPengajuan, true)) {
    $ownerCol = 'id_siswa';
    $ownerVal = $siswa['id'] ?? $siswaIdSess;
} else {
    $ownerCol = 'siswa_id';
    $ownerVal = $siswa['id'] ?? $siswaIdSess;
}

$fileCol = 'file_berkas';
foreach (['file_berkas', 'berkas', 'lampiran', 'file_syarat', 'dokumen'] as $c) {
    if (in_array($c, $colsPengajuan, true)) {
        $fileCol = $c;
        break;
    }
}

$stmt = $pdo->prepare("
    SELECT id, keperluan, {$fileCol} AS file_lama, status
    FROM pengajuan_surat
    WHERE id = :pid AND {$ownerCol} = :owner
    LIMIT 1
");
$stmt->execute([
    ':pid'   => $pengajuanId,
    ':owner' => $ownerVal,
]);
$pengajuan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pengajuan || $pengajuan['status'] !== 'revisi') {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Pengajuan tidak ditemukan atau tidak berstatus perlu revisi.'
    ];
    header('Location: ../siswa/riwayat.php');
    exit;
}

$keperluanInput = trim($_POST['keperluan'] ?? '');
$keperluanFinal = $keperluanInput !== '' ? $keperluanInput : $pengajuan['keperluan'];

if (empty($_FILES['file_berkas']['name']) || $_FILES['file_berkas']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Silakan pilih file dokumen perbaikan terlebih dahulu.'
    ];
    header('Location: ../siswa/detail.php?id=' . $pengajuanId);
    exit;
}

$file    = $_FILES['file_berkas'];
$maxSize = 2 * 1024 * 1024;
$ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowed = ['pdf', 'jpg', 'jpeg', 'png'];

if (!in_array($ext, $allowed, true)) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Format berkas harus berupa PDF, JPG, atau PNG.'
    ];
    header('Location: ../siswa/detail.php?id=' . $pengajuanId);
    exit;
}

if ($file['size'] > $maxSize) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Ukuran file perbaikan maksimal 2 MB.'
    ];
    header('Location: ../siswa/detail.php?id=' . $pengajuanId);
    exit;
}

$finfo    = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Tipe file tidak valid atau rusak.'
    ];
    header('Location: ../siswa/detail.php?id=' . $pengajuanId);
    exit;
}

$uploadDir = __DIR__ . '/../uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$nisBersih    = preg_replace('/[^a-zA-Z0-9]/', '', (string) ($siswa['nis'] ?? $usernameSess ?: $userId));
$namaFileBaru = 'revisi_' . $nisBersih . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;

if (!move_uploaded_file($file['tmp_name'], $uploadDir . $namaFileBaru)) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Gagal menyimpan berkas perbaikan ke server.'
    ];
    header('Location: ../siswa/detail.php?id=' . $pengajuanId);
    exit;
}

if (!empty($pengajuan['file_lama'])) {
    $fileLamaPath = $uploadDir . basename($pengajuan['file_lama']);
    if (is_file($fileLamaPath)) {
        @unlink($fileLamaPath);
    }
}

$update = $pdo->prepare("
    UPDATE pengajuan_surat
    SET {$fileCol} = :file_berkas,
        keperluan  = :keperluan,
        status     = 'menunggu'
    WHERE id = :id
");
$update->execute([
    ':file_berkas' => $namaFileBaru,
    ':keperluan'   => $keperluanFinal,
    ':id'          => $pengajuanId,
]);

$_SESSION['flash'] = [
    'type'    => 'success',
    'message' => 'Dokumen perbaikan berhasil dikirim ulang dan sedang menunggu verifikasi Staf TU.'
];
header('Location: ../siswa/detail.php?id=' . $pengajuanId);
exit;