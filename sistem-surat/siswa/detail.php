<?php
require_once __DIR__ . '/../config/auth.php';
if (!isset($pdo)) {
    require_once __DIR__ . '/../config/koneksi.php';
}

require_role(['siswa']);

$pageTitle = 'Detail Progres Pengajuan - E-Surat Siswa';
$activeNav = 'riwayat';

$sessionUser  = $_SESSION['user'] ?? $_SESSION;
$userId       = (int) ($sessionUser['id'] ?? $_SESSION['user_id'] ?? 0);
$siswaIdSess  = (int) ($sessionUser['siswa_id'] ?? $_SESSION['siswa_id'] ?? 0);
$usernameSess = trim((string) ($sessionUser['username'] ?? $_SESSION['username'] ?? ''));

$siswa = null;
if ($siswaIdSess > 0) {
    $stmtSiswa = $pdo->prepare("SELECT * FROM siswa WHERE id = :sid LIMIT 1");
    $stmtSiswa->execute([':sid' => $siswaIdSess]);
    $siswa = $stmtSiswa->fetch(PDO::FETCH_ASSOC);
} elseif ($usernameSess !== '') {
    $stmtSiswa = $pdo->prepare("SELECT * FROM siswa WHERE nis = :nis LIMIT 1");
    $stmtSiswa->execute([':nis' => $usernameSess]);
    $siswa = $stmtSiswa->fetch(PDO::FETCH_ASSOC);
} else {
    $stmtSiswa = $pdo->prepare("
        SELECT s.*
        FROM siswa s
        INNER JOIN users u ON u.username = s.nis
        WHERE u.id = :uid
        LIMIT 1
    ");
    $stmtSiswa->execute([':uid' => $userId]);
    $siswa = $stmtSiswa->fetch(PDO::FETCH_ASSOC);
}

// Deteksi otomatis kolom penghubung & kolom berkas/tanggal pada tabel pengajuan_surat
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

$dateCol = 'tanggal_pengajuan';
foreach (['tanggal_pengajuan', 'tgl_pengajuan', 'created_at', 'tanggal'] as $c) {
    if (in_array($c, $colsPengajuan, true)) {
        $dateCol = $c;
        break;
    }
}

// Ambil seluruh daftar pengajuan siswa untuk panel kiri Split-View
$stmtAll = $pdo->prepare("
    SELECT p.*, j.nama_surat, n.nomor_lengkap AS nomor_surat, n.tanggal_terbit
    FROM pengajuan_surat p
    INNER JOIN jenis_surat j ON p.jenis_surat_id = j.id
    LEFT JOIN nomor_surat n ON n.pengajuan_id = p.id
    WHERE p.{$ownerCol} = :owner
    ORDER BY p.{$dateCol} DESC, p.id DESC
");
$stmtAll->execute([':owner' => $ownerVal]);
$daftarPengajuan = $stmtAll->fetchAll(PDO::FETCH_ASSOC);

$selectedId = (int) ($_GET['id'] ?? ($daftarPengajuan[0]['id'] ?? 0));
$detail = null;
foreach ($daftarPengajuan as $row) {
    if ((int) $row['id'] === $selectedId) {
        $detail = $row;
        break;
    }
}
if (!$detail && !empty($daftarPengajuan)) {
    $detail = $daftarPengajuan[0];
}

$badgeMap = [
    'menunggu'      => ['label' => 'Menunggu Verifikasi TU', 'class' => 'badge-warning'],
    'terverifikasi' => ['label' => 'Terverifikasi TU',       'class' => 'badge-info'],
    'revisi'        => ['label' => 'Perlu Revisi Berkas',   'class' => 'badge-revisi'],
    'disetujui'     => ['label' => 'Disetujui & Terbit',     'class' => 'badge-success'],
    'ditolak'       => ['label' => 'Ditolak',                'class' => 'badge-danger'],
];

$csrfToken = function_exists('csrf_token') ? csrf_token() : ($_SESSION['csrf_token'] ?? '');
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=5">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <main class="page-shell student-page student-detail-page">
        <div class="page-header student-page-header">
            <div>
                <h1 class="page-title">Detail &amp; Pelacakan Pengajuan</h1>
                <p class="page-subtitle">Pantau tahapan pemeriksaan dan tindak lanjuti catatan pada pengajuan surat Anda.</p>
            </div>
            <a href="<?= BASE_URL ?>/siswa/riwayat.php" class="btn btn-outline">&larr; Kembali ke Riwayat</a>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'info') ?>" data-auto-dismiss="4500">
                <?= htmlspecialchars($flash['message'] ?? '') ?>
            </div>
        <?php endif; ?>

        <?php if (empty($daftarPengajuan)): ?>
            <div class="card student-empty-state">
                <span class="student-empty-mark" aria-hidden="true">—</span>
                <h2>Belum ada pengajuan surat</h2>
                <p>Pengajuan yang Anda kirim akan tampil di sini beserta status dan catatan pemeriksaannya.</p>
                <a href="<?= BASE_URL ?>/siswa/pengajuan.php" class="btn btn-primary">Ajukan surat</a>
            </div>
        <?php else: ?>
            <div class="detail-layout">
                <aside class="card detail-list-panel" aria-label="Daftar pengajuan">
                    <div class="detail-list-header">
                        <div>
                            <h2>Pengajuan Anda</h2>
                            <p><?= count($daftarPengajuan) ?> surat tercatat</p>
                        </div>
                    </div>
                    <div class="detail-list">
                        <?php foreach ($daftarPengajuan as $item): ?>
                            <?php
                                $isActive = ((int) $item['id'] === (int) $detail['id']);
                                $st = $item['status'] ?? 'menunggu';
                                $badge = $badgeMap[$st] ?? ['label' => ucfirst($st), 'class' => 'badge-secondary'];
                                $tglItem = $item[$dateCol] ?? '';
                            ?>
                            <a href="?id=<?= (int) $item['id'] ?>" class="detail-list-item <?= $isActive ? 'active' : '' ?>" <?= $isActive ? 'aria-current="page"' : '' ?>>
                                <span class="detail-list-item-title"><?= htmlspecialchars($item['nama_surat']) ?></span>
                                <span class="badge <?= htmlspecialchars($badge['class']) ?>"><?= htmlspecialchars($badge['label']) ?></span>
                                <span class="detail-list-item-date">
                                    <?= $tglItem ? htmlspecialchars(date('d M Y, H:i', strtotime($tglItem))) : '-' ?>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </aside>

                <section class="card application-card" aria-label="Rincian pengajuan">
                    <?php
                        $status    = $detail['status'] ?? 'menunggu';
                        $badge     = $badgeMap[$status] ?? ['label' => ucfirst($status), 'class' => 'badge-secondary'];
                        $tglDetail = $detail[$dateCol] ?? '';
                        $fileNama  = $detail[$fileCol] ?? '';
                    ?>
                    <header class="application-heading">
                        <div>
                            <span class="application-reference">Nomor pengajuan · #<?= (int) $detail['id'] ?></span>
                            <h2><?= htmlspecialchars($detail['nama_surat']) ?></h2>
                        </div>
                        <span class="badge <?= htmlspecialchars($badge['class']) ?>"><?= htmlspecialchars($badge['label']) ?></span>
                    </header>

                    <div class="application-summary">
                        <div class="summary-field">
                            <span class="summary-label">Tanggal pengajuan</span>
                            <strong class="summary-value"><?= $tglDetail ? htmlspecialchars(date('d F Y, H:i', strtotime($tglDetail))) . ' WIB' : '-' ?></strong>
                        </div>
                        <div class="summary-field">
                            <span class="summary-label">Nomor surat resmi</span>
                            <strong class="summary-value"><?= !empty($detail['nomor_surat']) ? htmlspecialchars($detail['nomor_surat']) : 'Menunggu penerbitan' ?></strong>
                        </div>
                        <div class="summary-field summary-field-wide">
                            <span class="summary-label">Keperluan</span>
                            <p class="summary-value"><?= nl2br(htmlspecialchars($detail['keperluan'] ?? '')) ?></p>
                        </div>
                        <div class="summary-field summary-field-wide">
                            <span class="summary-label">Berkas lampiran</span>
                            <?php if (!empty($fileNama)): ?>
                                <a href="<?= BASE_URL ?>/proses/lihat-berkas.php?id=<?= (int) $detail['id'] ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">
                                    Lihat berkas
                                </a>
                            <?php else: ?>
                                <span class="attachment-missing">Belum ada lampiran</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($status === 'revisi'): ?>
                        <section class="revisi-alert-card" aria-labelledby="revisi-heading">
                            <div class="revisi-alert-header">
                                <span class="badge badge-revisi">Perlu revisi</span>
                                <h3 id="revisi-heading">Perbaiki berkas pengajuan</h3>
                            </div>

                            <?php if (!empty($detail['catatan_tu'])): ?>
                                <p class="revisi-note"><strong>Catatan Staf TU</strong><?= nl2br(htmlspecialchars($detail['catatan_tu'])) ?></p>
                            <?php endif; ?>

                            <?php if (!empty($detail['catatan_pejabat'])): ?>
                                <p class="revisi-note"><strong>Catatan Kepala Sekolah</strong><?= nl2br(htmlspecialchars($detail['catatan_pejabat'])) ?></p>
                            <?php endif; ?>

                            <form action="<?= BASE_URL ?>/proses/revisi-simpan.php" method="POST" enctype="multipart/form-data" class="revisi-upload-form">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                <input type="hidden" name="pengajuan_id" value="<?= (int) $detail['id'] ?>">

                                <div class="form-group">
                                    <label for="revisi-jenis">Jenis surat</label>
                                    <input id="revisi-jenis" type="text" class="form-control" value="<?= htmlspecialchars($detail['nama_surat']) ?>" readonly>
                                </div>

                                <div class="form-group">
                                    <label for="revisi-keperluan">Keperluan</label>
                                    <textarea id="revisi-keperluan" name="keperluan" rows="3" class="form-control"><?= htmlspecialchars($detail['keperluan'] ?? '') ?></textarea>
                                </div>

                                <div class="form-group">
                                    <label for="revisi-file">Berkas perbaikan <span class="required-mark">*</span></label>
                                    <small class="form-help">PDF, JPG, atau PNG · Maksimal 2 MB</small>
                                    <input type="file" id="revisi-file" name="file_berkas" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                                    <?php if (!empty($fileNama)): ?>
                                        <small class="form-help">Berkas sebelumnya:
                                            <a href="<?= BASE_URL ?>/proses/lihat-berkas.php?id=<?= (int) $detail['id'] ?>" target="_blank" rel="noopener">Lihat lampiran lama</a>
                                        </small>
                                    <?php endif; ?>
                                </div>

                                <button type="submit" class="btn btn-primary">Kirim ulang berkas</button>
                            </form>
                        </section>
                    <?php endif; ?>

                    <?php if ($status === 'ditolak'): ?>
                        <div class="alert alert-error application-rejection">
                            <strong>Pengajuan ditolak</strong>
                            <p><?= nl2br(htmlspecialchars(($detail['catatan_pejabat'] ?? '') ?: (($detail['catatan_tu'] ?? '') ?: 'Tidak memenuhi persyaratan administrasi.'))) ?></p>
                        </div>
                    <?php endif; ?>

                    <section class="approval-progress" aria-labelledby="approval-heading">
                        <h3 id="approval-heading">Tahapan persetujuan</h3>
                        <div class="vertical-stepper">
                            <div class="stepper-item completed">
                                <span class="stepper-marker">1</span>
                                <div class="stepper-content">
                                    <strong>Pengajuan terkirim</strong>
                                    <p>Formulir dan berkas persyaratan telah diterima sistem.</p>
                                </div>
                            </div>

                            <?php
                                $step2Class = 'pending';
                                if ($status === 'menunggu' || $status === 'revisi') {
                                    $step2Class = 'active';
                                } elseif (in_array($status, ['terverifikasi', 'disetujui'], true)) {
                                    $step2Class = 'completed';
                                }
                            ?>
                            <div class="stepper-item <?= $step2Class ?>">
                                <span class="stepper-marker">2</span>
                                <div class="stepper-content">
                                    <strong>Verifikasi Staf Tata Usaha</strong>
                                    <p>
                                        <?php if ($status === 'revisi'): ?>
                                            Pengajuan dikembalikan untuk perbaikan berkas.
                                        <?php elseif ($status === 'menunggu'): ?>
                                            Menunggu pemeriksaan Staf TU.
                                        <?php elseif (!empty($detail['catatan_tu'])): ?>
                                            Catatan TU: <?= htmlspecialchars($detail['catatan_tu']) ?>
                                        <?php else: ?>
                                            Berkas dinyatakan lengkap oleh Staf TU.
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>

                            <?php
                                $step3Class = 'pending';
                                if ($status === 'terverifikasi') {
                                    $step3Class = 'active';
                                } elseif ($status === 'disetujui') {
                                    $step3Class = 'completed';
                                }
                            ?>
                            <div class="stepper-item <?= $step3Class ?>">
                                <span class="stepper-marker">3</span>
                                <div class="stepper-content">
                                    <strong>Persetujuan Kepala Sekolah</strong>
                                    <p>
                                        <?= $status === 'disetujui'
                                            ? 'Disetujui dan nomor surat resmi telah diterbitkan.'
                                            : 'Menunggu pengesahan akhir Kepala Sekolah.' ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <?php if ($status === 'disetujui'): ?>
                        <div class="document-actions">
                            <a href="<?= BASE_URL ?>/surat/preview.php?id=<?= (int) $detail['id'] ?>" target="_blank" rel="noopener" class="btn btn-primary">
                                Pratinjau dan cetak surat
                            </a>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        <?php endif; ?>
    </main>

    <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
