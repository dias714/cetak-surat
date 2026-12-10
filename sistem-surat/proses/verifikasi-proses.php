<?php
require_once __DIR__ . '/../config/auth.php';
if (!isset($pdo)) {
    require_once __DIR__ . '/../config/koneksi.php';
}

require_role(['tu']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../tu/verifikasi.php');
    exit;
}

$tokenSesi = function_exists('csrf_token') ? csrf_token() : ($_SESSION['csrf_token'] ?? '');
if ($tokenSesi === '' || !hash_equals($tokenSesi, $_POST['csrf_token'] ?? '')) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Token keamanan tidak valid. Silakan muat ulang halaman.'
    ];
    header('Location: ../tu/verifikasi.php');
    exit;
}

$id        = (int) ($_POST['id'] ?? $_POST['pengajuan_id'] ?? 0);
$aksi      = trim($_POST['aksi'] ?? '');
$catatanTu = trim($_POST['catatan_tu'] ?? $_POST['catatan'] ?? '');

$stmtCheck = $pdo->prepare("SELECT id, status FROM pengajuan_surat WHERE id = :id LIMIT 1");
$stmtCheck->execute([':id' => $id]);
$pengajuan = $stmtCheck->fetch(PDO::FETCH_ASSOC);

if (!$pengajuan) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Data pengajuan tidak ditemukan.'
    ];
    header('Location: ../tu/verifikasi.php');
    exit;
}

if ($aksi === 'verifikasi' || $aksi === 'setujui') {
    $stmt = $pdo->prepare("
        UPDATE pengajuan_surat
        SET status     = 'terverifikasi',
            catatan_tu = :catatan
        WHERE id = :id
    ");
    $stmt->execute([
        ':catatan' => $catatanTu !== '' ? $catatanTu : 'Berkas lengkap dan terverifikasi oleh Staf TU.',
        ':id'      => $id,
    ]);

    $_SESSION['flash'] = [
        'type'    => 'success',
        'message' => 'Pengajuan berhasil diverifikasi dan diteruskan ke Kepala Sekolah.'
    ];
    header('Location: ../tu/verifikasi.php');
    exit;

} elseif ($aksi === 'revisi') {
    if ($catatanTu === '') {
        $_SESSION['flash'] = [
            'type'    => 'danger',
            'message' => 'Isi catatan alasan revisi agar siswa mengetahui berkas yang perlu diperbaiki.'
        ];
        header('Location: ../tu/verifikasi.php?id=' . $id);
        exit;
    }

    $stmt = $pdo->prepare("
        UPDATE pengajuan_surat
        SET status     = 'revisi',
            catatan_tu = :catatan
        WHERE id = :id
    ");
    $stmt->execute([
        ':catatan' => $catatanTu,
        ':id'      => $id,
    ]);

    $_SESSION['flash'] = [
        'type'    => 'success',
        'message' => 'Pengajuan berhasil dikembalikan ke siswa untuk revisi berkas.'
    ];
    header('Location: ../tu/verifikasi.php');
    exit;

} elseif ($aksi === 'tolak') {
    if ($catatanTu === '') {
        $_SESSION['flash'] = [
            'type'    => 'danger',
            'message' => 'Isi alasan penolakan sebelum menolak pengajuan siswa.'
        ];
        header('Location: ../tu/verifikasi.php?id=' . $id);
        exit;
    }

    $stmt = $pdo->prepare("
        UPDATE pengajuan_surat
        SET status     = 'ditolak',
            catatan_tu = :catatan
        WHERE id = :id
    ");
    $stmt->execute([
        ':catatan' => $catatanTu,
        ':id'      => $id,
    ]);

    $_SESSION['flash'] = [
        'type'    => 'success',
        'message' => 'Pengajuan surat telah ditolak.'
    ];
    header('Location: ../tu/verifikasi.php');
    exit;

} else {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Aksi verifikasi tidak dikenali.'
    ];
    header('Location: ../tu/verifikasi.php');
    exit;
}