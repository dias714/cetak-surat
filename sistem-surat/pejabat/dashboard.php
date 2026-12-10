<?php
require_once __DIR__ . '/../config/auth.php';
require_role(['pejabat']);

$stat = $pdo->query("
    SELECT
        COUNT(*) AS total_valid,
        SUM(CASE WHEN status = 'Diverifikasi TU' THEN 1 ELSE 0 END) AS menunggu,
        SUM(CASE WHEN status = 'Disetujui' THEN 1 ELSE 0 END) AS disetujui,
        SUM(CASE WHEN status = 'Ditolak Pejabat' THEN 1 ELSE 0 END) AS ditolak
    FROM pengajuan_surat
    WHERE status IN ('Diverifikasi TU', 'Disetujui', 'Ditolak Pejabat')
")->fetch();

$antrean = $pdo->query("
    SELECT p.*, s.nama AS nama_siswa, s.nis, s.nisn, s.kelas, s.jurusan
    FROM pengajuan_surat p
    JOIN users u ON u.id = p.user_id
    LEFT JOIN siswa s ON s.id = u.siswa_id
    WHERE p.status = 'Diverifikasi TU'
    ORDER BY p.tanggal_pengajuan ASC
")->fetchAll();

$selectedId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$selected   = null;
if (!empty($antrean)) {
    foreach ($antrean as $item) {
        if ((int)$item['id'] === $selectedId) {
            $selected = $item;
            break;
        }
    }
    if (!$selected) {
        $selected = $antrean[0];
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pejabat — <?= e(INSTANSI_NAMA) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<main class="page-shell">
    <div class="page-header">
        <div>
            <h1 class="page-title">Dashboard Persetujuan Kepala Sekolah</h1>
            <p class="text-muted">Tinjau dan berikan persetujuan akhir penerbitan nomor surat resmi siswa.</p>
        </div>
        <a href="<?= BASE_URL ?>/pejabat/persetujuan.php" class="btn btn-outline">Semua Riwayat Persetujuan</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <!-- 4 KPI STAT CARDS -->
    <div class="stats-grid">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Terverifikasi TU</div>
                <div class="stat-value"><?= (int)$stat['total_valid'] ?></div>
            </div>
            <div class="stat-icon blue">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Menunggu Persetujuan</div>
                <div class="stat-value"><?= (int)$stat['menunggu'] ?></div>
            </div>
            <div class="stat-icon amber">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Sudah Disetujui</div>
                <div class="stat-value"><?= (int)$stat['disetujui'] ?></div>
            </div>
            <div class="stat-icon green">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Ditolak Pejabat</div>
                <div class="stat-value"><?= (int)$stat['ditolak'] ?></div>
            </div>
            <div class="stat-icon red">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
            </div>
        </div>
    </div>

    <!-- SPLIT-VIEW MASTER-DETAIL -->
    <div class="split-workspace">
        <div class="card" style="margin-bottom:0;">
            <div class="toolbar-row">
                <h3 style="font-size:1rem;">Menunggu Persetujuan Akhir (<?= count($antrean) ?>)</h3>
                <div class="search-input-wrap">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" id="live-table-search" placeholder="Cari siswa atau jenis surat...">
                </div>
            </div>

            <div class="table-wrap">
                <table id="searchable-table">
                    <thead>
                        <tr>
                            <th>Kode Reg</th>
                            <th>Siswa</th>
                            <th>Jenis Surat</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($antrean)): ?>
                        <tr><td colspan="5" class="text-muted" style="text-align:center;padding:2.25rem;">Tidak ada surat yang menunggu persetujuan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($antrean as $row):
                            $isSelected = $selected && (int)$selected['id'] === (int)$row['id'];
                            $searchKey  = strtolower($row['kode_registrasi'] . ' ' . $row['nama_siswa'] . ' ' . $row['nis'] . ' ' . $row['jenis_surat']);
                        ?>
                            <tr class="<?= $isSelected ? 'row-selected' : '' ?>" data-search="<?= e($searchKey) ?>">
                                <td><strong><?= e($row['kode_registrasi']) ?></strong></td>
                                <td>
                                    <div style="font-weight:700;"><?= e($row['nama_siswa']) ?></div>
                                    <small class="text-muted"><?= e($row['nis']) ?> &bull; <?= e($row['kelas']) ?></small>
                                </td>
                                <td><?= e($row['jenis_surat']) ?></td>
                                <td><?= date('d M Y', strtotime($row['tanggal_pengajuan'])) ?></td>
                                <td>
                                    <a href="?id=<?= (int)$row['id'] ?>" class="btn <?= $isSelected ? 'btn-primary' : 'btn-outline' ?> btn-sm">
                                        Tinjau
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- PANEL KANAN: PERSETUJUAN AKHIR -->
        <aside class="detail-panel">
            <?php if (!$selected): ?>
                <div style="text-align:center;padding:2.5rem 1rem;">
                    <h3 style="margin-bottom:0.4rem;">Tidak Ada Antrean</h3>
                    <p class="text-muted" style="margin-bottom:1.25rem;">Seluruh surat terverifikasi TU telah diproses.</p>
                    <a href="<?= BASE_URL ?>/pejabat/persetujuan.php" class="btn btn-outline btn-sm">Lihat Riwayat Persetujuan</a>
                </div>
            <?php else: ?>
                <div class="detail-header">
                    <div>
                        <div class="meta-item-label">Persetujuan Penerbitan</div>
                        <h3 style="font-size:1.1rem;margin-top:0.15rem;"><?= e($selected['kode_registrasi']) ?></h3>
                    </div>
                    <span class="badge badge-info">Diverifikasi TU</span>
                </div>

                <div class="detail-meta-grid">
                    <div>
                        <div class="meta-item-label">Nama Siswa</div>
                        <div class="meta-item-value"><?= e($selected['nama_siswa']) ?></div>
                    </div>
                    <div>
                        <div class="meta-item-label">NIS / Kelas</div>
                        <div class="meta-item-value"><?= e($selected['nis']) ?> &bull; <?= e($selected['kelas']) ?></div>
                    </div>
                    <div style="grid-column:1 / -1;">
                        <div class="meta-item-label">Jenis Surat</div>
                        <div class="meta-item-value"><?= e($selected['jenis_surat']) ?></div>
                    </div>
                    <div style="grid-column:1 / -1;">
                        <div class="meta-item-label">Keperluan</div>
                        <div style="font-size:13px;color:var(--text-secondary);margin-top:0.2rem;"><?= nl2br(e($selected['keperluan'])) ?></div>
                    </div>
                </div>

                <div class="alert alert-success" style="padding:0.75rem 0.9rem;font-size:12.5px;">
                    <strong>Hasil Verifikasi TU:</strong><br><?= nl2br(e($selected['catatan_tu'] ?? 'Berkas lengkap dan valid.')) ?>
                </div>

                <div class="attachment-card">
                    <div class="attachment-info">
                        <div class="attachment-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                        </div>
                        <div>
                            <div style="font-size:12.5px;font-weight:700;">Lampiran Dokumen</div>
                            <div class="text-muted" style="font-size:11.5px;"><?= $selected['lampiran'] ? 'Tersedia' : 'Tidak ada lampiran' ?></div>
                        </div>
                    </div>
                    <?php if ($selected['lampiran']): ?>
                        <a href="<?= BASE_URL ?>/proses/lihat-berkas.php?id=<?= (int)$selected['id'] ?>" target="_blank" class="btn btn-outline btn-sm">Buka File</a>
                    <?php endif; ?>
                </div>

                <form action="<?= BASE_URL ?>/proses/persetujuan-proses.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="pengajuan_id" value="<?= (int)$selected['id'] ?>">

                    <div class="form-group">
                        <label class="form-label" for="catatan_pejabat">Catatan Pejabat (Wajib jika menolak)</label>
                        <textarea id="catatan_pejabat" name="catatan_pejabat" rows="2" class="form-control" placeholder="Opsional saat menyetujui, wajib diisi saat menolak..."></textarea>
                    </div>

                    <div style="display:grid;grid-template-columns:1.5fr 1fr;gap:0.6rem;">
                        <button type="submit" name="keputusan" value="setujui" class="btn btn-success" onclick="return confirm('Setujui pengajuan dan terbitkan nomor surat resmi?')">
                            Setujui & Terbitkan
                        </button>
                        <button type="submit" name="keputusan" value="tolak" class="btn btn-danger" onclick="return confirm('Tolak pengajuan surat ini?')">
                            Tolak
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </aside>
    </div>
</main>

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>