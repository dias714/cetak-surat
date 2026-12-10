<?php
require_once __DIR__ . '/../config/auth.php';
if (!isset($pdo)) {
    require_once __DIR__ . '/../config/koneksi.php';
}
if (file_exists(__DIR__ . '/nomor-surat.php')) {
    require_once __DIR__ . '/nomor-surat.php';
}

require_role(['pejabat']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pejabat/persetujuan.php');
    exit;
}

$tokenSesi = function_exists('csrf_token') ? csrf_token() : ($_SESSION['csrf_token'] ?? '');
if ($tokenSesi === '' || !hash_equals($tokenSesi, $_POST['csrf_token'] ?? '')) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Token keamanan tidak valid. Silakan muat ulang halaman.'
    ];
    header('Location: ../pejabat/persetujuan.php');
    exit;
}

$id             = (int) ($_POST['id'] ?? $_POST['pengajuan_id'] ?? 0);
$aksi           = trim($_POST['aksi'] ?? '');
$catatanPejabat = trim($_POST['catatan_pejabat'] ?? $_POST['catatan'] ?? '');

$stmtCheck = $pdo->prepare("
    SELECT p.id, p.status, n.nomor_lengkap AS nomor_surat, j.*
    FROM pengajuan_surat p
    INNER JOIN jenis_surat j ON p.jenis_surat_id = j.id
    LEFT JOIN nomor_surat n ON n.pengajuan_id = p.id
    WHERE p.id = :id
    LIMIT 1
");
$stmtCheck->execute([':id' => $id]);
$pengajuan = $stmtCheck->fetch(PDO::FETCH_ASSOC);

if (!$pengajuan) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Data pengajuan tidak ditemukan.'
    ];
    header('Location: ../pejabat/persetujuan.php');
    exit;
}

$statusSaatIni = mb_strtolower(trim((string) $pengajuan['status']));
if (!in_array($statusSaatIni, ['terverifikasi', 'terverifikasi tu', 'diverifikasi tu'], true)) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Pengajuan ini tidak sedang menunggu persetujuan Kepala Sekolah.'
    ];
    header('Location: ../pejabat/persetujuan.php');
    exit;
}

if ($aksi === 'setujui') {
    try {
        $pdo->beginTransaction();
        $nomorSurat = $pengajuan['nomor_surat'] ?? '';
        if ($nomorSurat === '') {
            $nomorSurat = generate_nomor_surat_resmi($pdo, $id);
        }

        $stmt = $pdo->prepare("
            UPDATE pengajuan_surat
            SET status = 'disetujui',
                catatan_pejabat = :catatan
            WHERE id = :id
        ");
        $stmt->execute([
            ':catatan' => $catatanPejabat !== '' ? $catatanPejabat : 'Disetujui oleh Kepala Sekolah.',
            ':id'      => $id,
        ]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash'] = [
            'type'    => 'danger',
            'message' => 'Gagal menerbitkan nomor surat: ' . $e->getMessage()
        ];
        header('Location: ../pejabat/persetujuan.php?id=' . $id);
        exit;
    }

    $_SESSION['flash'] = [
        'type'    => 'success',
        'message' => 'Pengajuan disetujui dan nomor surat (' . $nomorSurat . ') berhasil diterbitkan.'
    ];
    header('Location: ../pejabat/persetujuan.php');
    exit;

} elseif ($aksi === 'revisi') {
    if ($catatanPejabat === '') {
        $_SESSION['flash'] = [
            'type'    => 'danger',
            'message' => 'Tuliskan catatan revisi sebelum mengembalikan berkas ke siswa.'
        ];
        header('Location: ../pejabat/persetujuan.php?id=' . $id);
        exit;
    }

    $stmt = $pdo->prepare("
        UPDATE pengajuan_surat
        SET status          = 'revisi',
            catatan_pejabat = :catatan
        WHERE id = :id
    ");
    $stmt->execute([
        ':catatan' => $catatanPejabat,
        ':id'      => $id,
    ]);

    $_SESSION['flash'] = [
        'type'    => 'success',
        'message' => 'Pengajuan dikembalikan kepada siswa untuk perbaikan berkas.'
    ];
    header('Location: ../pejabat/persetujuan.php');
    exit;

} elseif ($aksi === 'tolak') {
    if ($catatanPejabat === '') {
        $_SESSION['flash'] = [
            'type'    => 'danger',
            'message' => 'Tuliskan alasan penolakan sebelum menolak pengajuan.'
        ];
        header('Location: ../pejabat/persetujuan.php?id=' . $id);
        exit;
    }

    $stmt = $pdo->prepare("
        UPDATE pengajuan_surat
        SET status          = 'ditolak',
            catatan_pejabat = :catatan
        WHERE id = :id
    ");
    $stmt->execute([
        ':catatan' => $catatanPejabat,
        ':id'      => $id,
    ]);

    $_SESSION['flash'] = [
        'type'    => 'success',
        'message' => 'Pengajuan surat telah ditolak.'
    ];
    header('Location: ../pejabat/persetujuan.php');
    exit;

} else {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Aksi persetujuan tidak dikenali.'
    ];
    header('Location: ../pejabat/persetujuan.php');
    exit;
}