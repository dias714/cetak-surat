<?php
require_once __DIR__ . '/../config/auth.php';
if (!isset($pdo)) {
    require_once __DIR__ . '/../config/koneksi.php';
}

require_role(['siswa']);

$pageTitle = 'Riwayat Pengajuan Surat - E-Surat Siswa';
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

$dateCol = 'tanggal_pengajuan';
foreach (['tanggal_pengajuan', 'tgl_pengajuan', 'created_at', 'tanggal'] as $c) {
    if (in_array($c, $colsPengajuan, true)) {
        $dateCol = $c;
        break;
    }
}

$statusFilter  = $_GET['status'] ?? 'semua';
$validStatuses = ['semua', 'menunggu', 'terverifikasi', 'revisi', 'disetujui', 'ditolak'];
if (!in_array($statusFilter, $validStatuses, true)) {
    $statusFilter = 'semua';
}

$sql = "
    SELECT p.*, j.nama_surat, n.nomor_lengkap AS nomor_surat
    FROM pengajuan_surat p
    INNER JOIN jenis_surat j ON p.jenis_surat_id = j.id
    LEFT JOIN nomor_surat n ON n.pengajuan_id = p.id
    WHERE p.{$ownerCol} = :owner
";
$params = [':owner' => $ownerVal];

if ($statusFilter !== 'semua') {
    $sql .= " AND p.status = :status";
    $params[':status'] = $statusFilter;
}

$sql .= " ORDER BY p.{$dateCol} DESC, p.id DESC";

$stmtList = $pdo->prepare($sql);
$stmtList->execute($params);
$riwayatList = $stmtList->fetchAll(PDO::FETCH_ASSOC);

$stmtCount = $pdo->prepare("
    SELECT status, COUNT(*) AS total
    FROM pengajuan_surat
    WHERE {$ownerCol} = :owner
    GROUP BY status
");
$stmtCount->execute([':owner' => $ownerVal]);
$counts = [
    'semua'         => 0,
    'menunggu'      => 0,
    'terverifikasi' => 0,
    'revisi'        => 0,
    'disetujui'     => 0,
    'ditolak'       => 0,
];
foreach ($stmtCount->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $st = $row['status'];
    if (isset($counts[$st])) {
        $counts[$st] = (int) $row['total'];
    }
    $counts['semua'] += (int) $row['total'];
}

$badgeMap = [
    'menunggu'      => ['label' => 'Menunggu TU',    'class' => 'badge-warning'],
    'terverifikasi' => ['label' => 'Terverifikasi',  'class' => 'badge-info'],
    'revisi'        => ['label' => 'Perlu Revisi',   'class' => 'badge-revisi'],
    'disetujui'     => ['label' => 'Disetujui',      'class' => 'badge-success'],
    'ditolak'       => ['label' => 'Ditolak',        'class' => 'badge-danger'],
];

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

    <main class="page-shell student-page student-history-page">
        <div class="page-header student-page-header">
            <div>
                <h1 class="page-title">Riwayat Pengajuan Surat</h1>
                <p class="page-subtitle">Pantau status verifikasi, lakukan revisi berkas, atau cetak surat yang telah terbit.</p>
            </div>
            <a href="<?= BASE_URL ?>/siswa/pengajuan.php" class="btn btn-primary">+ Ajukan Surat Baru</a>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'info') ?>" data-auto-dismiss="4500">
                <?= htmlspecialchars($flash['message'] ?? '') ?>
            </div>
        <?php endif; ?>

        <section class="history-summary" aria-label="Ringkasan pengajuan">
            <div class="history-summary-item">
                <span class="history-summary-label">Total pengajuan</span>
                <strong class="history-summary-value"><?= $counts['semua'] ?></strong>
            </div>
            <div class="history-summary-item history-summary-attention">
                <span class="history-summary-label">Perlu revisi</span>
                <strong class="history-summary-value"><?= $counts['revisi'] ?></strong>
            </div>
            <div class="history-summary-item history-summary-complete">
                <span class="history-summary-label">Surat diterbitkan</span>
                <strong class="history-summary-value"><?= $counts['disetujui'] ?></strong>
            </div>
        </section>

        <section class="card history-card" aria-label="Daftar riwayat pengajuan">
            <div class="history-toolbar">
                <nav class="filter-tabs history-filters" aria-label="Filter status pengajuan">
                    <a href="?status=semua" class="filter-tab <?= $statusFilter === 'semua' ? 'active' : '' ?>" <?= $statusFilter === 'semua' ? 'aria-current="page"' : '' ?>>
                        Semua (<?= $counts['semua'] ?>)
                    </a>
                    <a href="?status=menunggu" class="filter-tab <?= $statusFilter === 'menunggu' ? 'active' : '' ?>" <?= $statusFilter === 'menunggu' ? 'aria-current="page"' : '' ?>>
                        Menunggu (<?= $counts['menunggu'] ?>)
                    </a>
                    <a href="?status=terverifikasi" class="filter-tab <?= $statusFilter === 'terverifikasi' ? 'active' : '' ?>" <?= $statusFilter === 'terverifikasi' ? 'aria-current="page"' : '' ?>>
                        Terverifikasi (<?= $counts['terverifikasi'] ?>)
                    </a>
                    <a href="?status=revisi" class="filter-tab <?= $statusFilter === 'revisi' ? 'active' : '' ?>" <?= $statusFilter === 'revisi' ? 'aria-current="page"' : '' ?>>
                        Perlu Revisi (<?= $counts['revisi'] ?>)
                    </a>
                    <a href="?status=disetujui" class="filter-tab <?= $statusFilter === 'disetujui' ? 'active' : '' ?>" <?= $statusFilter === 'disetujui' ? 'aria-current="page"' : '' ?>>
                        Disetujui (<?= $counts['disetujui'] ?>)
                    </a>
                    <a href="?status=ditolak" class="filter-tab <?= $statusFilter === 'ditolak' ? 'active' : '' ?>" <?= $statusFilter === 'ditolak' ? 'aria-current="page"' : '' ?>>
                        Ditolak (<?= $counts['ditolak'] ?>)
                    </a>
                </nav>

                <label class="history-search" for="live-table-search">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="7"></circle>
                        <path d="m20 20-4-4"></path>
                    </svg>
                    <span class="visually-hidden">Cari riwayat pengajuan</span>
                    <input type="search" id="live-table-search" class="form-control" placeholder="Cari jenis surat atau keperluan...">
                </label>
            </div>

            <div class="history-table-wrap">
                <table class="history-table" id="searchable-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal Ajuan</th>
                            <th>Jenis Surat</th>
                            <th>Keperluan</th>
                            <th>Nomor Surat</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($riwayatList)): ?>
                            <tr>
                                <td colspan="7">
                                    <div class="history-empty-state">
                                        <span class="history-empty-icon" aria-hidden="true">—</span>
                                        <strong>Belum ada pengajuan di kategori ini</strong>
                                        <span>Ajukan surat baru atau pilih filter status lainnya.</span>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($riwayatList as $idx => $item): ?>
                                <?php
                                    $st = $item['status'] ?? 'menunggu';
                                    $badge = $badgeMap[$st] ?? ['label' => ucfirst($st), 'class' => 'badge-secondary'];
                                    $tglItem = $item[$dateCol] ?? '';
                                    $searchKey = mb_strtolower(
                                        ($item['nama_surat'] ?? '') . ' ' .
                                        ($item['keperluan'] ?? '') . ' ' .
                                        ($item['nomor_surat'] ?? '') . ' ' .
                                        $badge['label']
                                    );
                                ?>
                                <tr data-search="<?= htmlspecialchars($searchKey) ?>">
                                    <td class="history-row-number"><?= $idx + 1 ?></td>
                                    <td class="history-date"><?= $tglItem ? htmlspecialchars(date('d M Y, H:i', strtotime($tglItem))) : '-' ?></td>
                                    <td><strong class="history-service-name"><?= htmlspecialchars($item['nama_surat']) ?></strong></td>
                                    <td class="history-purpose"><?= htmlspecialchars(mb_strimwidth($item['keperluan'] ?? '', 0, 55, '...')) ?></td>
                                    <td class="history-letter-number">
                                        <?= !empty($item['nomor_surat']) ? htmlspecialchars($item['nomor_surat']) : '<span>Belum terbit</span>' ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= htmlspecialchars($badge['class']) ?>">
                                            <?= htmlspecialchars($badge['label']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="history-actions">
                                            <?php if ($st === 'revisi'): ?>
                                                <a href="<?= BASE_URL ?>/siswa/detail.php?id=<?= (int) $item['id'] ?>" class="btn btn-warning btn-sm">
                                                    Perbaiki
                                                </a>
                                            <?php else: ?>
                                                <a href="<?= BASE_URL ?>/siswa/detail.php?id=<?= (int) $item['id'] ?>" class="btn btn-outline btn-sm">
                                                    Lihat detail
                                                </a>
                                            <?php endif; ?>

                                            <?php if ($st === 'disetujui'): ?>
                                                <a href="<?= BASE_URL ?>/surat/preview.php?id=<?= (int) $item['id'] ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm">
                                                    Cetak Surat
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>