<?php
require_once __DIR__ . '/../config/auth.php';
require_role(['siswa']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/siswa/pengajuan.php');
    exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Token keamanan tidak valid.');
    header('Location: ' . BASE_URL . '/siswa/pengajuan.php');
    exit;
}

$userId       = $_SESSION['user_id'];
$editId       = isset($_POST['edit_id']) ? (int)$_POST['edit_id'] : 0;
$jenisSuratId = (int)($_POST['jenis_surat_id'] ?? 0);
$keperluan    = trim($_POST['keperluan'] ?? '');

$redirectBack = $editId > 0
    ? BASE_URL . '/siswa/pengajuan.php?edit=' . $editId
    : BASE_URL . '/siswa/pengajuan.php';

if ($jenisSuratId <= 0 || $keperluan === '') {
    set_flash('error', 'Jenis surat dan keperluan wajib diisi.');
    header('Location: ' . $redirectBack);
    exit;
}

// Validasi master jenis surat
$stmtJenis = $pdo->prepare("SELECT id, nama_surat FROM jenis_surat WHERE id = :id AND is_active = 1 LIMIT 1");
$stmtJenis->execute(['id' => $jenisSuratId]);
$jenisRow = $stmtJenis->fetch();

if (!$jenisRow) {
    set_flash('error', 'Jenis surat tidak valid.');
    header('Location: ' . $redirectBack);
    exit;
}

// Jika mode revisi, pastikan pengajuan milik siswa ini & berstatus Perlu Perbaikan
$existing = null;
if ($editId > 0) {
    $stmtCheck = $pdo->prepare("SELECT * FROM pengajuan_surat WHERE id = :id AND user_id = :uid AND status = 'Perlu Perbaikan' LIMIT 1");
    $stmtCheck->execute(['id' => $editId, 'uid' => $userId]);
    $existing = $stmtCheck->fetch();
    if (!$existing) {
        set_flash('error', 'Pengajuan tidak dapat direvisi.');
        header('Location: ' . BASE_URL . '/siswa/riwayat.php');
        exit;
    }
}

// Proses validasi file lampiran jika diunggah
$uploadedFilename = $existing['lampiran'] ?? null;
$newFileSavedPath = null;

if (isset($_FILES['lampiran']) && $_FILES['lampiran']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['lampiran'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        set_flash('error', 'Terjadi kesalahan saat mengunggah berkas.');
        header('Location: ' . $redirectBack);
        exit;
    }

    // Maksimal 2 MB
    if ($file['size'] > 2 * 1024 * 1024) {
        set_flash('error', 'Ukuran berkas maksimal 2 MB.');
        header('Location: ' . $redirectBack);
        exit;
    }

    // Validasi ekstensi dan MIME sebenarnya dari isi file
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);

    $allowedMap = [
        'pdf'  => 'application/pdf',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
    ];

    if (!isset($allowedMap[$ext]) || $allowedMap[$ext] !== $mime) {
        set_flash('error', 'Format file tidak valid. Hanya diperbolehkan PDF, JPG, atau PNG asli.');
        header('Location: ' . $redirectBack);
        exit;
    }

    $uploadDir = __DIR__ . '/../uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
    $destPath = $uploadDir . $safeName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        set_flash('error', 'Gagal menyimpan berkas ke server.');
        header('Location: ' . $redirectBack);
        exit;
    }

    $uploadedFilename = $safeName;
    $newFileSavedPath = $destPath;
}

try {
    $pdo->beginTransaction();

    if ($editId > 0) {
        $stmtUpd = $pdo->prepare("
            UPDATE pengajuan_surat
            SET jenis_surat_id = :jid,
                jenis_surat = :jnama,
                keperluan = :keperluan,
                lampiran = :lampiran,
                status = 'Menunggu Verifikasi TU'
            WHERE id = :id AND user_id = :uid
        ");
        $stmtUpd->execute([
            'jid'       => $jenisRow['id'],
            'jnama'     => $jenisRow['nama_surat'],
            'keperluan' => $keperluan,
            'lampiran'  => $uploadedFilename,
            'id'        => $editId,
            'uid'       => $userId,
        ]);

        // Catat riwayat perubahan status
        $stmtLog = $pdo->prepare("
            INSERT INTO riwayat_pengajuan (pengajuan_id, user_id, status_sebelumnya, status_baru, catatan)
            VALUES (:pid, :uid, 'Perlu Perbaikan', 'Menunggu Verifikasi TU', 'Siswa mengirim ulang hasil perbaikan pengajuan.')
        ");
        $stmtLog->execute(['pid' => $editId, 'uid' => $userId]);

        // Hapus berkas lama jika diganti berkas baru
        if ($newFileSavedPath && !empty($existing['lampiran']) && $existing['lampiran'] !== $uploadedFilename) {
            $oldPath = __DIR__ . '/../uploads/' . basename($existing['lampiran']);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        $pdo->commit();
        set_flash('success', 'Perbaikan pengajuan berhasil dikirim ulang untuk diverifikasi TU.');
        header('Location: ' . BASE_URL . '/siswa/detail.php?id=' . $editId);
        exit;
    } else {
        // Generate nomor registrasi unik: REG-YYYY-XXXX
        $tahun = date('Y');
        $prefix = "REG-{$tahun}-";
        $stmtLast = $pdo->prepare("SELECT kode_registrasi FROM pengajuan_surat WHERE kode_registrasi LIKE :pref ORDER BY id DESC LIMIT 1 FOR UPDATE");
        $stmtLast->execute(['pref' => $prefix . '%']);
        $lastCode = $stmtLast->fetchColumn();

        $nextSeq = 1;
        if ($lastCode) {
            $parts = explode('-', $lastCode);
            $nextSeq = ((int)end($parts)) + 1;
        }
        $kodeRegistrasi = $prefix . str_pad((string)$nextSeq, 4, '0', STR_PAD_LEFT);

        $stmtIns = $pdo->prepare("
            INSERT INTO pengajuan_surat (kode_registrasi, user_id, jenis_surat_id, jenis_surat, keperluan, lampiran, status)
            VALUES (:kode, :uid, :jid, :jnama, :keperluan, :lampiran, 'Menunggu Verifikasi TU')
        ");
        $stmtIns->execute([
            'kode'      => $kodeRegistrasi,
            'uid'       => $userId,
            'jid'       => $jenisRow['id'],
            'jnama'     => $jenisRow['nama_surat'],
            'keperluan' => $keperluan,
            'lampiran'  => $uploadedFilename,
        ]);
        $newId = (int)$pdo->lastInsertId();

        $stmtLog = $pdo->prepare("
            INSERT INTO riwayat_pengajuan (pengajuan_id, user_id, status_sebelumnya, status_baru, catatan)
            VALUES (:pid, :uid, NULL, 'Menunggu Verifikasi TU', 'Pengajuan surat dibuat oleh siswa.')
        ");
        $stmtLog->execute(['pid' => $newId, 'uid' => $userId]);

        $pdo->commit();
        set_flash('success', "Pengajuan berhasil dikirim dengan Nomor Registrasi: {$kodeRegistrasi}");
        header('Location: ' . BASE_URL . '/siswa/detail.php?id=' . $newId);
        exit;
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($newFileSavedPath && is_file($newFileSavedPath)) {
        @unlink($newFileSavedPath);
    }
    set_flash('error', 'Gagal menyimpan pengajuan: ' . $e->getMessage());
    header('Location: ' . $redirectBack);
    exit;
}