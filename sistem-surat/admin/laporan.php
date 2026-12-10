<?php
require_once __DIR__ . '/../config/auth.php';
require_role(['admin', 'tu']);

$dari   = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$status = $_GET['status'] ?? 'semua';
$jenis  = (int)($_GET['jenis'] ?? 0);

$where  = ["DATE(p.tanggal_pengajuan) BETWEEN :dari AND :sampai"];
$params = ['dari' => $dari, 'sampai' => $sampai];

if ($status !== 'semua' && $status !== '') {
    $where[] = "p.status = :status";
    $params['status'] = $status;
}
if ($jenis > 0) {
    $where[] = "p.jenis_surat_id = :jenis";
    $params['jenis'] = $jenis;
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

$stmt = $pdo->prepare("
    SELECT p.*, s.nama AS nama_siswa, s.nis, s.kelas, s.jurusan, n.nomor_lengkap, n.tanggal_terbit
    FROM pengajuan_surat p
    JOIN users u ON u.id = p.user_id
    LEFT JOIN siswa s ON s.id = u.siswa_id
    LEFT JOIN nomor_surat n ON n.pengajuan_id = p.id
    {$whereSql}
    ORDER BY p.tanggal_pengajuan DESC
");
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Hitung ringkasan KPI dari hasil filter
$totalAll   = count($rows);
$jmlTerbit  = 0;
$jmlProses  = 0;
$jmlKendala = 0;

foreach ($rows as $r) {
    if ($r['status'] === 'Disetujui') $jmlTerbit++;
    elseif (in_array($r['status'], ['Menunggu Verifikasi TU', 'Diverifikasi TU'], true)) $jmlProses++;
    else $jmlKendala++;
}

$jenisList = $pdo->query("SELECT id, nama_surat FROM jenis_surat ORDER BY nama_surat ASC")->fetchAll();

function lap_badge(string $st): string {
    return match ($st) {
        'Disetujui'       => 'badge-success',
        'Perlu Perbaikan' => 'badge-warning',
        'Ditolak TU', 'Ditolak Pejabat' => 'badge-danger',
        default           => 'badge-info',
    };
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pengajuan Surat — <?= e(INSTANSI_NAMA) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <style>
        @media print {
            .top-navbar, .no-print { display: none !important; }
            body { background: #fff; }
            .page-shell { max-width: 100%; padding: 0; }
            .card { box-shadow: none; border: none; padding: 0; }
            .stats-grid { gap: 0.75rem; margin-bottom: 1rem; }
            .stat-card { box-shadow: none; border: 1px solid #cbd5e1; padding: 0.85rem; }
            .badge { border: 1px solid #94a3b8; }
        }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<main class="page-shell">
    <div class="page-header">
        <div>
            <h1 class="page-title">Laporan & Rekapitulasi Surat</h1>
            <p class="text-muted">Periode <?= date('d M Y', strtotime($dari)) ?> s.d. <?= date('d M Y', strtotime($sampai)) ?> &bull; <?= e(INSTANSI_NAMA) ?></p>
        </div>
        <button type="button" onclick="window.print()" class="btn btn-primary no-print">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Cetak Laporan
        </button>
    </div>

    <!-- FILTER PERIODE & STATUS -->
    <div class="card no-print">
        <form method="GET" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));gap:0.9rem;align-items:end;">
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Dari Tanggal</label>
                <input type="date" name="dari" class="form-control" value="<?= e($dari) ?>">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Sampai Tanggal</label>
                <input type="date" name="sampai" class="form-control" value="<?= e($sampai) ?>">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Jenis Surat</label>
                <select name="jenis" class="form-control">
                    <option value="0">Semua Jenis Surat</option>
                    <?php foreach ($jenisList as $j): ?>
                        <option value="<?= (int)$j['id'] ?>" <?= $jenis === (int)$j['id'] ? 'selected' : '' ?>>
                            <?= e($j['nama_surat']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Status Pengajuan</label>
                <select name="status" class="form-control">
                    <option value="semua" <?= $status === 'semua' ? 'selected' : '' ?>>Semua Status</option>
                    <option value="Disetujui" <?= $status === 'Disetujui' ? 'selected' : '' ?>>Disetujui (Terbit)</option>
                    <option value="Menunggu Verifikasi TU" <?= $status === 'Menunggu Verifikasi TU' ? 'selected' : '' ?>>Menunggu Verifikasi TU</option>
                    <option value="Diverifikasi TU" <?= $status === 'Diverifikasi TU' ? 'selected' : '' ?>>Diverifikasi TU</option>
                    <option value="Perlu Perbaikan" <?= $status === 'Perlu Perbaikan' ? 'selected' : '' ?>>Perlu Perbaikan</option>
                    <option value="Ditolak TU" <?= $status === 'Ditolak TU' ? 'selected' : '' ?>>Ditolak TU</option>
                    <option value="Ditolak Pejabat" <?= $status === 'Ditolak Pejabat' ? 'selected' : '' ?>>Ditolak Pejabat</option>
                </select>
            </div>
            <div style="display:flex;gap:0.5rem;">
                <button type="submit" class="btn btn-primary w-100">Terapkan Filter</button>
                <a href="<?= BASE_URL ?>/admin/laporan.php" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </div>

    <!-- 4 KPI STAT CARDS -->
    <div class="stats-grid">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Pengajuan</div>
                <div class="stat-value"><?= $totalAll ?></div>
            </div>
            <div class="stat-icon blue">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Surat Terbit (Disetujui)</div>
                <div class="stat-value"><?= $jmlTerbit ?></div>
            </div>
            <div class="stat-icon green">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Sedang Diproses</div>
                <div class="stat-value"><?= $jmlProses ?></div>
            </div>
            <div class="stat-icon amber">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Revisi / Ditolak</div>
                <div class="stat-value"><?= $jmlKendala ?></div>
            </div>
            <div class="stat-icon red">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            </div>
        </div>
    </div>

    <!-- TABEL REKAPITULASI -->
    <div class="card">
        <div class="toolbar-row no-print">
            <h3 style="font-size:1rem;">Rincian Transaksi Surat (<?= $totalAll ?>)</h3>
            <div class="search-input-wrap">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="live-table-search" placeholder="Cari nomor surat, NIS, siswa...">
            </div>
        </div>

        <div class="table-wrap">
            <table id="searchable-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Reg & Nomor Surat</th>
                        <th>Pemohon</th>
                        <th>Jenis Surat</th>
                        <th>Tgl Pengajuan</th>
                        <th>Status</th>
                        <th class="no-print">Dokumen</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="7" class="text-muted" style="text-align:center;padding:2rem;">Tidak ada data pengajuan pada rentang tanggal yang dipilih.</td></tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($rows as $r):
                        $searchKey = strtolower($r['kode_registrasi'] . ' ' . ($r['nomor_lengkap'] ?? '') . ' ' . $r['nama_siswa'] . ' ' . $r['nis'] . ' ' . $r['jenis_surat']);
                    ?>
                        <tr data-search="<?= e($searchKey) ?>">
                            <td><?= $no++ ?></td>
                            <td>
                                <strong><?= e($r['kode_registrasi']) ?></strong>
                                <?php if ($r['nomor_lengkap']): ?>
                                    <div style="margin-top:2px;"><code><?= e($r['nomor_lengkap']) ?></code></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="font-weight:700;"><?= e($r['nama_siswa']) ?></div>
                                <small class="text-muted"><?= e($r['nis']) ?> &bull; <?= e($r['kelas']) ?></small>
                            </td>
                            <td><?= e($r['jenis_surat']) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($r['tanggal_pengajuan'])) ?></td>
                            <td><span class="badge <?= lap_badge($r['status']) ?>"><?= e($r['status']) ?></span></td>
                            <td class="no-print">
                                <?php if ($r['status'] === 'Disetujui'): ?>
                                    <a href="<?= BASE_URL ?>/surat/preview.php?id=<?= (int)$r['id'] ?>" class="btn btn-success btn-sm">Lihat Surat</a>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size:12px;">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>