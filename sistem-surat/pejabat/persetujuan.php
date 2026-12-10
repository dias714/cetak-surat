<?php
require_once __DIR__ . '/../config/auth.php';
if (!isset($pdo)) {
    require_once __DIR__ . '/../config/koneksi.php';
}

require_role(['pejabat']);

$pageTitle = 'Persetujuan Surat - Kepala Sekolah';
$activeNav = 'persetujuan';

$statusFilter = $_GET['status'] ?? 'terverifikasi';
$validFilters = ['terverifikasi', 'disetujui', 'revisi', 'semua'];
if (!in_array($statusFilter, $validFilters, true)) {
    $statusFilter = 'terverifikasi';
}

$sql = "
    SELECT p.*, s.nis, s.nama AS nama_siswa, s.kelas, s.jurusan, j.nama_surat,
           n.nomor_lengkap AS nomor_surat, n.tanggal_terbit
    FROM pengajuan_surat p
    INNER JOIN users u ON u.id = p.user_id
    LEFT JOIN siswa s ON s.id = u.siswa_id
    INNER JOIN jenis_surat j ON p.jenis_surat_id = j.id
    LEFT JOIN nomor_surat n ON n.pengajuan_id = p.id
";
$params = [];
if ($statusFilter !== 'semua') {
    $sql .= " WHERE p.status = :status";
    $params[':status'] = $statusFilter;
}
$sql .= " ORDER BY p.tanggal_pengajuan ASC, p.id ASC";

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
    'menunggu'      => ['label' => 'Menunggu TU',      'class' => 'badge-warning'],
    'terverifikasi' => ['label' => 'Terverifikasi TU', 'class' => 'badge-info'],
    'revisi'        => ['label' => 'Perlu Revisi',     'class' => 'badge-revisi'],
    'disetujui'     => ['label' => 'Disetujui',        'class' => 'badge-success'],
    'ditolak'       => ['label' => 'Ditolak',          'class' => 'badge-danger'],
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
                <h1 class="page-title">Persetujuan &amp; Penerbitan Surat</h1>
                <p class="page-subtitle">Tinjau pengajuan terverifikasi TU untuk menerbitkan nomor surat resmi atau mengembalikan berkas revisi.</p>
            </div>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'info') ?>" data-auto-dismiss="4500">
                <?= htmlspecialchars($flash['message'] ?? '') ?>
            </div>
        <?php endif; ?>

        <div class="filter-tabs" style="display:flex; flex-wrap:wrap; gap:0.5rem; margin-bottom:1.25rem;">
            <a href="?status=terverifikasi" class="filter-tab <?= $statusFilter === 'terverifikasi' ? 'active' : '' ?>">Menunggu Persetujuan</a>
            <a href="?status=disetujui" class="filter-tab <?= $statusFilter === 'disetujui' ? 'active' : '' ?>">Sudah Disetujui</a>
            <a href="?status=revisi" class="filter-tab <?= $statusFilter === 'revisi' ? 'active' : '' ?>">Dikembalikan Revisi</a>
            <a href="?status=semua" class="filter-tab <?= $statusFilter === 'semua' ? 'active' : '' ?>">Semua Pengajuan</a>
        </div>

        <?php if (empty($daftarPengajuan)): ?>
            <div class="card" style="text-align:center; padding:2.5rem; color:#64748b;">
                Tidak ada pengajuan surat pada kategori ini.
            </div>
        <?php else: ?>
            <div class="split-view-grid">
                <!-- Panel Kiri: Daftar Pengajuan -->
                <div class="card split-master-pane">
                    <h3 class="card-section-title" style="margin-top:0;">Daftar Pengajuan (<?= count($daftarPengajuan) ?>)</h3>
                    <div class="master-list">
                        <?php foreach ($daftarPengajuan as $item): ?>
                            <?php
                                $isActive = ((int) $item['id'] === (int) $detail['id']);
                                $st = $item['status'] ?? 'terverifikasi';
                                $badge = $badgeMap[$st] ?? ['label' => ucfirst($st), 'class' => 'badge-secondary'];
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

                <!-- Panel Kanan: Detail & Pengesahan Kepala Sekolah -->
                <div class="card split-detail-pane">
                    <?php
                        $status = $detail['status'] ?? 'terverifikasi';
                        $badge  = $badgeMap[$status] ?? ['label' => ucfirst($status), 'class' => 'badge-secondary'];
                    ?>
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:0.75rem; padding-bottom:1rem; border-bottom:1px solid #e2e8f0; margin-bottom:1.25rem;">
                        <div>
                            <span style="font-size:0.78rem; color:#64748b; font-weight:600;">NIS: <?= htmlspecialchars($detail['nis']) ?></span>
                            <h2 style="margin:0.2rem 0 0; font-size:1.25rem; color:#0f172a;"><?= htmlspecialchars($detail['nama_siswa']) ?></h2>
                            <p style="margin:0.2rem 0 0; font-size:0.86rem; color:#475569;"><?= htmlspecialchars($detail['kelas'] . ' - ' . $detail['jurusan']) ?></p>
                        </div>
                        <span class="badge <?= htmlspecialchars($badge['class']) ?>"><?= htmlspecialchars($badge['label']) ?></span>
                    </div>

                    <div style="display:grid; gap:0.85rem; margin-bottom:1.25rem;">
                        <div>
                            <small style="color:#64748b; display:block;">Jenis Surat</small>
                            <strong><?= htmlspecialchars($detail['nama_surat']) ?></strong>
                        </div>
                        <div>
                            <small style="color:#64748b; display:block;">Keperluan</small>
                            <p style="margin:0.2rem 0 0; color:#1e293b;"><?= nl2br(htmlspecialchars($detail['keperluan'])) ?></p>
                        </div>
                        <?php if (!empty($detail['catatan_tu'])): ?>
                            <div>
                                <small style="color:#64748b; display:block;">Catatan Verifikasi Staf TU</small>
                                <span style="font-size:0.88rem; color:#0f766e;"><?= htmlspecialchars($detail['catatan_tu']) ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($detail['nomor_surat'])): ?>
                            <div>
                                <small style="color:#64748b; display:block;">Nomor Surat Terbit</small>
                                <strong style="color:#1d4ed8;"><?= htmlspecialchars($detail['nomor_surat']) ?></strong>
                            </div>
                        <?php endif; ?>
                        <div>
                            <small style="color:#64748b; display:block; margin-bottom:0.35rem;">Berkas Lampiran</small>
                            <?php if (!empty($detail['lampiran'])): ?>
                                <a href="../proses/lihat-berkas.php?id=<?= (int) $detail['id'] ?>" target="_blank" class="btn btn-outline btn-sm">
                                    Lihat Berkas Lampiran
                                </a>
                            <?php else: ?>
                                <span style="color:#94a3b8;">Tidak ada lampiran</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($status === 'terverifikasi'): ?>
                        <form action="../proses/persetujuan-proses.php" method="POST" style="padding-top:1.15rem; border-top:1px solid #e2e8f0;">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">

                            <div class="form-group" style="margin-bottom:1rem;">
                                <label for="catatan_pejabat">Catatan Kepala Sekolah (Wajib diisi jika meminta revisi atau menolak)</label>
                                <textarea id="catatan_pejabat" name="catatan_pejabat" rows="3" class="form-control" placeholder="Tambahkan catatan pengesahan atau instruksi revisi berkas..."><?= htmlspecialchars($detail['catatan_pejabat'] ?? '') ?></textarea>
                            </div>

                            <div style="display:flex; flex-wrap:wrap; gap:0.65rem;">
                                <button type="submit" name="aksi" value="setujui" class="btn btn-primary">
                                    Setujui &amp; Terbitkan Nomor
                                </button>
                                <button type="submit" name="aksi" value="revisi" class="btn btn-warning">
                                    Kembalikan untuk Revisi
                                </button>
                                <button type="submit" name="aksi" value="tolak" class="btn btn-danger" onclick="return confirm('Yakin ingin menolak permanen pengajuan surat ini?');">
                                    Tolak Pengajuan
                                </button>
                            </div>
                        </form>
                    <?php elseif ($status === 'disetujui'): ?>
                        <div style="padding-top:1rem; border-top:1px solid #e2e8f0; display:flex; justify-content:flex-end;">
                            <a href="../surat/preview.php?id=<?= (int) $detail['id'] ?>" target="_blank" class="btn btn-primary">
                                Lihat Surat Resmi Terbit
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <script src="../assets/js/app.js"></script>
</body>
</html>