<?php
require_once __DIR__ . '/../config/auth.php';
require_role(['tu', 'admin']);

$stat = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Menunggu Verifikasi TU' THEN 1 ELSE 0 END) AS menunggu,
        SUM(CASE WHEN status = 'Perlu Perbaikan' THEN 1 ELSE 0 END) AS perbaikan,
        SUM(CASE WHEN status = 'Disetujui' THEN 1 ELSE 0 END) AS selesai
    FROM pengajuan_surat
")->fetch();

$antrean = $pdo->query("
    SELECT p.*, s.nama AS nama_siswa, s.nis, s.nisn, s.kelas, s.jurusan
    FROM pengajuan_surat p
    JOIN users u ON u.id = p.user_id
    LEFT JOIN siswa s ON s.id = u.siswa_id
    WHERE p.status = 'Menunggu Verifikasi TU'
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
    <title>Dashboard Tata Usaha — <?= e(INSTANSI_NAMA) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<main class="page-shell">
    <div class="page-header">
        <div>
            <h1 class="page-title">Dashboard Staf Tata Usaha</h1>
            <p class="text-muted">Ringkasan antrean verifikasi kelengkapan berkas pengajuan surat siswa.</p>
        </div>
        <a href="<?= BASE_URL ?>/tu/daftar-pengajuan.php" class="btn btn-outline">Semua Pengajuan Surat</a>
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
                <div class="stat-label">Total Pengajuan Masuk</div>
                <div class="stat-value"><?= (int)$stat['total'] ?></div>
            </div>
            <div class="stat-icon blue">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Menunggu Verifikasi TU</div>
                <div class="stat-value"><?= (int)$stat['menunggu'] ?></div>
            </div>
            <div class="stat-icon amber">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Dikembalikan (Perbaikan)</div>
                <div class="stat-value"><?= (int)$stat['perbaikan'] ?></div>
            </div>
            <div class="stat-icon red">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Selesai & Terbit</div>
                <div class="stat-value"><?= (int)$stat['selesai'] ?></div>
            </div>
            <div class="stat-icon green">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
        </div>
    </div>

    <!-- SPLIT-VIEW MASTER-DETAIL -->
    <div class="split-workspace">
        <!-- KOLOM KIRI: ANTREAN VERIFIKASI -->
        <div class="card" style="margin-bottom:0;">
            <div class="toolbar-row">
                <h3 style="font-size:1rem;">Antrean Menunggu Verifikasi (<?= count($antrean) ?>)</h3>
                <div class="search-input-wrap">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" id="live-table-search" placeholder="Cari NIS, nama siswa, atau surat...">
                </div>
            </div>

            <div class="table-wrap">
                <table id="searchable-table">
                    <thead>
                        <tr>
                            <th>Kode Reg</th>
                            <th>Pemohon</th>
                            <th>Jenis Surat</th>
                            <th>Waktu Masuk</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($antrean)): ?>
                        <tr>
                            <td colspan="5" class="text-muted" style="text-align:center;padding:2.25rem;">
                                Seluruh antrean telah diverifikasi. Tidak ada pengajuan tertunda.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($antrean as $row):
                            $isSelected = $selected && (int)$selected['id'] === (int)$row['id'];
                            $searchKey  = strtolower($row['kode_registrasi'] . ' ' . $row['nama_siswa'] . ' ' . $row['nis'] . ' ' . $row['kelas'] . ' ' . $row['jenis_surat']);
                        ?>
                            <tr class="<?= $isSelected ? 'row-selected' : '' ?>" data-search="<?= e($searchKey) ?>">
                                <td><strong><?= e($row['kode_registrasi']) ?></strong></td>
                                <td>
                                    <div style="font-weight:700;"><?= e($row['nama_siswa']) ?></div>
                                    <small class="text-muted"><?= e($row['nis']) ?> &bull; <?= e($row['kelas']) ?></small>
                                </td>
                                <td><?= e($row['jenis_surat']) ?></td>
                                <td><?= date('d M Y, H:i', strtotime($row['tanggal_pengajuan'])) ?></td>
                                <td>
                                    <a href="?id=<?= (int)$row['id'] ?>" class="btn <?= $isSelected ? 'btn-primary' : 'btn-outline' ?> btn-sm">
                                        Periksa
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- KOLOM KANAN: PANEL VERIFIKASI CEPAT -->
        <aside class="detail-panel">
            <?php if (!$selected): ?>
                <div style="text-align:center;padding:2.5rem 1rem;">
                    <h3 style="margin-bottom:0.4rem;">Antrean Kosong</h3>
                    <p class="text-muted" style="margin-bottom:1.25rem;">Belum ada pengajuan baru yang memerlukan verifikasi Tata Usaha.</p>
                    <a href="<?= BASE_URL ?>/tu/daftar-pengajuan.php" class="btn btn-outline btn-sm">Lihat Riwayat Pengajuan</a>
                </div>
            <?php else: ?>
                <div class="detail-header">
                    <div>
                        <div class="meta-item-label">Pemeriksaan Berkas</div>
                        <h3 style="font-size:1.1rem;margin-top:0.15rem;"><?= e($selected['kode_registrasi']) ?></h3>
                    </div>
                    <span class="badge badge-info"><?= e($selected['status']) ?></span>
                </div>

                <div class="detail-meta-grid">
                    <div>
                        <div class="meta-item-label">Nama Siswa</div>
                        <div class="meta-item-value"><?= e($selected['nama_siswa']) ?></div>
                    </div>
                    <div>
                        <div class="meta-item-label">NIS / NISN</div>
                        <div class="meta-item-value"><?= e($selected['nis']) ?> / <?= e($selected['nisn']) ?></div>
                    </div>
                    <div>
                        <div class="meta-item-label">Kelas / Jurusan</div>
                        <div class="meta-item-value"><?= e($selected['kelas']) ?> — <?= e($selected['jurusan']) ?></div>
                    </div>
                    <div>
                        <div class="meta-item-label">Jenis Surat</div>
                        <div class="meta-item-value"><?= e($selected['jenis_surat']) ?></div>
                    </div>
                    <div style="grid-column:1 / -1;">
                        <div class="meta-item-label">Keperluan Pengajuan</div>
                        <div style="font-size:13px;color:var(--text-secondary);margin-top:0.2rem;"><?= nl2br(e($selected['keperluan'])) ?></div>
                    </div>
                </div>

                <!-- LAMPIRAN PERSYARATAN -->
                <div class="attachment-card">
                    <div class="attachment-info">
                        <div class="attachment-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                        </div>
                        <div>
                            <div style="font-size:12.5px;font-weight:700;">Berkas Persyaratan</div>
                            <div class="text-muted" style="font-size:11.5px;"><?= $selected['lampiran'] ? 'Tersedia untuk diperiksa' : 'Tidak ada lampiran' ?></div>
                        </div>
                    </div>
                    <?php if ($selected['lampiran']): ?>
                        <a href="<?= BASE_URL ?>/proses/lihat-berkas.php?id=<?= (int)$selected['id'] ?>" target="_blank" class="btn btn-outline btn-sm">Buka File</a>
                    <?php endif; ?>
                </div>

                <!-- FORM KEPUTUSAN VERIFIKASI TU -->
                <form action="<?= BASE_URL ?>/proses/verifikasi-proses.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="pengajuan_id" value="<?= (int)$selected['id'] ?>">

                    <div class="form-group">
                        <label class="form-label" for="aksi">Keputusan Verifikasi *</label>
                        <select id="aksi" name="aksi" class="form-control" required>
                            <option value="verifikasi">Verifikasi & Teruskan ke Kepala Sekolah</option>
                            <option value="perbaikan">Perlu Perbaikan (Kembalikan ke Siswa)</option>
                            <option value="tolak">Tolak Pengajuan</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="catatan_tu">Catatan Verifikasi</label>
                        <textarea id="catatan_tu" name="catatan_tu" rows="3" class="form-control" placeholder="Wajib diisi jika memilih Perlu Perbaikan atau Tolak..."><?= e($selected['catatan_tu'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Simpan Keputusan Verifikasi</button>
                </form>
            <?php endif; ?>
        </aside>
    </div>
</main>

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>