<?php
require_once __DIR__ . '/../config/auth.php';
if (!isset($pdo)) {
    require_once __DIR__ . '/../config/koneksi.php';
}

require_role(['tu']);

$pageTitle = 'Verifikasi Pengajuan Surat - Staf TU';
$activeNav = 'verifikasi';

$colsPengajuan = $pdo->query("SHOW COLUMNS FROM pengajuan_surat")->fetchAll(PDO::FETCH_COLUMN);

if (in_array('user_id', $colsPengajuan, true)) {
    $joinPemohon = "
        INNER JOIN users u ON p.user_id = u.id
        LEFT JOIN siswa s ON s.id = u.siswa_id
    ";
    $selectPemohon = "
        COALESCE(s.nis, u.username) AS nis,
        COALESCE(s.nama, u.nama) AS nama_siswa,
        COALESCE(s.kelas, '-') AS kelas,
        COALESCE(s.jurusan, '-') AS jurusan
    ";
} elseif (in_array('nis', $colsPengajuan, true)) {
    $joinPemohon   = "INNER JOIN siswa s ON p.nis = s.nis";
    $selectPemohon = "s.nis, s.nama AS nama_siswa, s.kelas, s.jurusan";
} elseif (in_array('id_siswa', $colsPengajuan, true)) {
    $joinPemohon   = "INNER JOIN siswa s ON p.id_siswa = s.id";
    $selectPemohon = "s.nis, s.nama AS nama_siswa, s.kelas, s.jurusan";
} else {
    $joinPemohon   = "INNER JOIN siswa s ON p.siswa_id = s.id";
    $selectPemohon = "s.nis, s.nama AS nama_siswa, s.kelas, s.jurusan";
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

$statusFilter = $_GET['status'] ?? 'menunggu';
$validFilters = ['menunggu', 'revisi', 'terverifikasi', 'semua'];
if (!in_array($statusFilter, $validFilters, true)) {
    $statusFilter = 'menunggu';
}

$sql = "
    SELECT p.*, {$selectPemohon}, j.nama_surat
    FROM pengajuan_surat p
    {$joinPemohon}
    INNER JOIN jenis_surat j ON p.jenis_surat_id = j.id
";
$params = [];
if ($statusFilter !== 'semua') {
    $statusValues = [
        'menunggu'      => ['menunggu', 'menunggu verifikasi tu'],
        'revisi'        => ['revisi', 'perlu revisi', 'perlu perbaikan'],
        'terverifikasi' => ['terverifikasi', 'terverifikasi tu', 'diverifikasi tu'],
    ];
    $statusParams = [];
    foreach ($statusValues[$statusFilter] as $index => $value) {
        $parameter = ':status' . $index;
        $statusParams[] = $parameter;
        $params[$parameter] = $value;
    }
    $sql .= ' WHERE LOWER(p.status) IN (' . implode(', ', $statusParams) . ')';
}
$sql .= " ORDER BY p.{$dateCol} ASC, p.id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftarPengajuan = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    'menunggu'      => ['label' => 'Menunggu TU',   'class' => 'badge-warning'],
    'menunggu verifikasi tu' => ['label' => 'Menunggu TU', 'class' => 'badge-warning'],
    'terverifikasi' => ['label' => 'Terverifikasi', 'class' => 'badge-info'],
    'terverifikasi tu' => ['label' => 'Terverifikasi', 'class' => 'badge-info'],
    'diverifikasi tu' => ['label' => 'Terverifikasi', 'class' => 'badge-info'],
    'revisi'        => ['label' => 'Perlu Revisi',  'class' => 'badge-revisi'],
    'perlu revisi'  => ['label' => 'Perlu Revisi',  'class' => 'badge-revisi'],
    'perlu perbaikan' => ['label' => 'Perlu Revisi', 'class' => 'badge-revisi'],
    'disetujui'     => ['label' => 'Disetujui',     'class' => 'badge-success'],
    'ditolak'       => ['label' => 'Ditolak',       'class' => 'badge-danger'],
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
    <link rel="stylesheet" href="../assets/css/style.css?v=4">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container main-content">
        <div class="page-header-row">
            <div>
                <h1 class="page-title">Verifikasi Pengajuan Surat</h1>
                <p class="page-subtitle">Periksa kelengkapan berkas siswa sebelum meneruskan ke Kepala Sekolah atau mengembalikan untuk revisi.</p>
            </div>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'info') ?>" data-auto-dismiss="4500">
                <?= htmlspecialchars($flash['message'] ?? '') ?>
            </div>
        <?php endif; ?>

        <div class="filter-tabs" style="display:flex; flex-wrap:wrap; gap:0.5rem; margin-bottom:1.25rem;">
            <a href="?status=menunggu" class="filter-tab <?= $statusFilter === 'menunggu' ? 'active' : '' ?>">Menunggu Verifikasi</a>
            <a href="?status=revisi" class="filter-tab <?= $statusFilter === 'revisi' ? 'active' : '' ?>">Sedang Direvisi Siswa</a>
            <a href="?status=terverifikasi" class="filter-tab <?= $statusFilter === 'terverifikasi' ? 'active' : '' ?>">Sudah Terverifikasi</a>
            <a href="?status=semua" class="filter-tab <?= $statusFilter === 'semua' ? 'active' : '' ?>">Semua Pengajuan</a>
        </div>

        <?php if (empty($daftarPengajuan)): ?>
            <div class="card" style="text-align:center; padding:2.5rem; color:#64748b;">
                Tidak ada pengajuan surat pada filter status ini.
            </div>
        <?php else: ?>
            <div class="split-view-grid">
                <!-- Panel Kiri: Daftar Antrean -->
                <div class="card split-master-pane">
                    <h3 class="card-section-title" style="margin-top:0;">Antrean Pengajuan (<?= count($daftarPengajuan) ?>)</h3>
                    <div class="master-list">
                        <?php foreach ($daftarPengajuan as $item): ?>
                            <?php
                                $isActive = ((int) $item['id'] === (int) $detail['id']);
                                $st = $item['status'] ?? 'menunggu';
                                $statusKey = mb_strtolower(trim($st));
                                $badge = $badgeMap[$statusKey] ?? ['label' => ucfirst($st), 'class' => 'badge-secondary'];
                            ?>
                            <a href="?status=<?= urlencode($statusFilter) ?>&id=<?= (int) $item['id'] ?>" style="display:block; padding:0.9rem 1rem; border-radius:12px; border:1px solid <?= $isActive ? '#3b82f6' : '#e2e8f0' ?>; background:<?= $isActive ? '#eff6ff' : '#ffffff' ?>; margin-bottom:0.65rem; text-decoration:none; color:inherit;">
                                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.5rem; margin-bottom:0.25rem;">
                                    <strong style="font-size:0.92rem; color:#0f172a;"><?= htmlspecialchars($item['nama_siswa']) ?></strong>
                                    <span class="badge <?= htmlspecialchars($badge['class']) ?>"><?= htmlspecialchars($badge['label']) ?></span>
                                </div>
                                <div style="font-size:0.82rem; color:#334155; font-weight:600;"><?= htmlspecialchars($item['nama_surat']) ?></div>
                                <div style="font-size:0.78rem; color:#64748b; margin-top:0.2rem;">
                                    NIS: <?= htmlspecialchars($item['nis']) ?> &bull; <?= htmlspecialchars($item['kelas']) ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Panel Kanan: Pemeriksaan & Tindakan Staf TU -->
                <div class="card split-detail-pane">
                    <?php
                        $status   = $detail['status'] ?? 'menunggu';
                        $statusKey = mb_strtolower(trim($status));
                        $badge    = $badgeMap[$statusKey] ?? ['label' => ucfirst($status), 'class' => 'badge-secondary'];
                        $fileNama = $detail[$fileCol] ?? '';
                    ?>
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:0.75rem; padding-bottom:1rem; border-bottom:1px solid #e2e8f0; margin-bottom:1.25rem;">
                        <div>
                            <span style="font-size:0.78rem; color:#64748b; font-weight:600;">PEMOHON: <?= htmlspecialchars($detail['nis']) ?></span>
                            <h2 style="margin:0.2rem 0 0; font-size:1.25rem; color:#0f172a;"><?= htmlspecialchars($detail['nama_siswa']) ?></h2>
                            <p style="margin:0.2rem 0 0; font-size:0.86rem; color:#475569;"><?= htmlspecialchars($detail['kelas'] . ' - ' . $detail['jurusan']) ?></p>
                        </div>
                        <span class="badge <?= htmlspecialchars($badge['class']) ?>"><?= htmlspecialchars($badge['label']) ?></span>
                    </div>

                    <div style="display:grid; gap:0.85rem; margin-bottom:1.25rem;">
                        <div>
                            <small style="color:#64748b; display:block;">Jenis Surat Diajukan</small>
                            <strong><?= htmlspecialchars($detail['nama_surat']) ?></strong>
                        </div>
                        <div>
                            <small style="color:#64748b; display:block;">Keperluan</small>
                            <p style="margin:0.2rem 0 0; color:#1e293b;"><?= nl2br(htmlspecialchars($detail['keperluan'] ?? '')) ?></p>
                        </div>
                        <div>
                            <small style="color:#64748b; display:block; margin-bottom:0.35rem;">Berkas Lampiran Siswa</small>
                            <?php if (!empty($fileNama)): ?>
                                <a href="../proses/lihat-berkas.php?id=<?= (int) $detail['id'] ?>" target="_blank" class="btn btn-outline btn-sm">
                                    Buka &amp; Periksa Berkas Lampiran
                                </a>
                            <?php else: ?>
                                <span style="color:#dc2626; font-size:0.86rem;">Siswa belum mengunggah berkas lampiran.</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (in_array($statusKey, ['menunggu', 'menunggu verifikasi tu', 'revisi', 'perlu revisi', 'perlu perbaikan'], true)): ?>
                        <form action="../proses/verifikasi-proses.php" method="POST" style="padding-top:1.15rem; border-top:1px solid #e2e8f0;">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">

                            <div class="form-group" style="margin-bottom:1rem;">
                                <label for="catatan_tu">Catatan Verifikasi / Alasan Revisi atau Penolakan</label>
                                <textarea id="catatan_tu" name="catatan_tu" rows="3" class="form-control" placeholder="Wajib diisi jika mengembalikan berkas untuk revisi atau menolak pengajuan..."><?= htmlspecialchars($detail['catatan_tu'] ?? '') ?></textarea>
                            </div>

                            <div style="display:flex; flex-wrap:wrap; gap:0.65rem;">
                                <button type="submit" name="aksi" value="verifikasi" class="btn btn-primary">
                                    Verifikasi &amp; Teruskan
                                </button>
                                <button type="submit" name="aksi" value="revisi" class="btn btn-warning">
                                    Kembalikan untuk Revisi
                                </button>
                                <button type="submit" name="aksi" value="tolak" class="btn btn-danger" onclick="return confirm('Yakin ingin menolak permanen pengajuan surat ini?');">
                                    Tolak Pengajuan
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-info" style="margin-top:1rem;">
                            Pengajuan ini sudah diproses dengan status <strong><?= htmlspecialchars($badge['label']) ?></strong>.
                            <?php if (!empty($detail['catatan_tu'])): ?>
                                <br>Catatan TU: <?= htmlspecialchars($detail['catatan_tu']) ?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <script src="../assets/js/app.js"></script>
</body>
</html>