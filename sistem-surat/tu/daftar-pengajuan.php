<?php
require_once __DIR__ . '/../config/auth.php';
require_role(['tu', 'admin']);

$tab = $_GET['tab'] ?? 'semua';
$whereSql = '';
if ($tab === 'menunggu') {
    $whereSql = "WHERE p.status = 'Menunggu Verifikasi TU'";
} elseif ($tab === 'perbaikan') {
    $whereSql = "WHERE p.status = 'Perlu Perbaikan'";
} elseif ($tab === 'terverifikasi') {
    $whereSql = "WHERE p.status = 'Diverifikasi TU'";
} elseif ($tab === 'disetujui') {
    $whereSql = "WHERE p.status = 'Disetujui'";
} elseif ($tab === 'ditolak') {
    $whereSql = "WHERE p.status IN ('Ditolak TU', 'Ditolak Pejabat')";
}

$list = $pdo->query("
    SELECT p.*, s.nama AS nama_siswa, s.nis, s.nisn, s.kelas, s.jurusan, n.nomor_lengkap
    FROM pengajuan_surat p
    JOIN users u ON u.id = p.user_id
    LEFT JOIN siswa s ON s.id = u.siswa_id
    LEFT JOIN nomor_surat n ON n.pengajuan_id = p.id
    {$whereSql}
    ORDER BY p.tanggal_pengajuan DESC
")->fetchAll();

$selectedId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$selected   = null;
if (!empty($list)) {
    foreach ($list as $item) {
        if ((int)$item['id'] === $selectedId) {
            $selected = $item;
            break;
        }
    }
    if (!$selected) {
        $selected = $list[0];
    }
}

$flash = get_flash();

function tu_badge(string $status): string {
    return match ($status) {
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
    <title>Verifikasi & Daftar Pengajuan — Tata Usaha</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<main class="page-shell">
    <div class="page-header">
        <div>
            <h1 class="page-title">Verifikasi & Arsip Pengajuan Surat</h1>
            <p class="text-muted">Pilih permohonan di sisi kiri untuk memeriksa berkas, memverifikasi, atau mencetak surat terbit.</p>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <div class="split-workspace">
        <!-- KOLOM KIRI: TAB FILTER & TABEL -->
        <div class="card" style="margin-bottom:0;">
            <div class="toolbar-row">
                <div class="filter-tabs">
                    <a href="?tab=semua" class="filter-tab <?= $tab === 'semua' ? 'active' : '' ?>">Semua</a>
                    <a href="?tab=menunggu" class="filter-tab <?= $tab === 'menunggu' ? 'active' : '' ?>">Menunggu TU</a>
                    <a href="?tab=perbaikan" class="filter-tab <?= $tab === 'perbaikan' ? 'active' : '' ?>">Perbaikan</a>
                    <a href="?tab=terverifikasi" class="filter-tab <?= $tab === 'terverifikasi' ? 'active' : '' ?>">Di Pejabat</a>
                    <a href="?tab=disetujui" class="filter-tab <?= $tab === 'disetujui' ? 'active' : '' ?>">Disetujui</a>
                    <a href="?tab=ditolak" class="filter-tab <?= $tab === 'ditolak' ? 'active' : '' ?>">Ditolak</a>
                </div>

                <div class="search-input-wrap">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" id="live-table-search" placeholder="Cari siswa / kode / nomor...">
                </div>
            </div>

            <div class="table-wrap">
                <table id="searchable-table">
                    <thead>
                        <tr>
                            <th>Kode Reg</th>
                            <th>Siswa</th>
                            <th>Jenis Surat</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($list)): ?>
                        <tr><td colspan="5" class="text-muted" style="text-align:center;padding:2rem;">Tidak ada data pada filter ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($list as $row):
                            $isSelected = $selected && (int)$selected['id'] === (int)$row['id'];
                            $searchKey  = strtolower($row['kode_registrasi'] . ' ' . $row['nama_siswa'] . ' ' . $row['nis'] . ' ' . $row['jenis_surat'] . ' ' . ($row['nomor_lengkap'] ?? ''));
                        ?>
                            <tr class="<?= $isSelected ? 'row-selected' : '' ?>" data-search="<?= e($searchKey) ?>">
                                <td>
                                    <strong><?= e($row['kode_registrasi']) ?></strong>
                                    <?php if ($row['nomor_lengkap']): ?>
                                        <div style="margin-top:2px;"><code><?= e($row['nomor_lengkap']) ?></code></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="font-weight:700;"><?= e($row['nama_siswa']) ?></div>
                                    <small class="text-muted"><?= e($row['nis']) ?> &bull; <?= e($row['kelas']) ?></small>
                                </td>
                                <td><?= e($row['jenis_surat']) ?></td>
                                <td><span class="badge <?= tu_badge($row['status']) ?>"><?= e($row['status']) ?></span></td>
                                <td>
                                    <a href="?tab=<?= e($tab) ?>&id=<?= (int)$row['id'] ?>" class="btn <?= $isSelected ? 'btn-primary' : 'btn-outline' ?> btn-sm">
                                        <?= $row['status'] === 'Menunggu Verifikasi TU' ? 'Verifikasi' : 'Detail' ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- KOLOM KANAN: PANEL DETAIL & TINDAKAN -->
        <aside class="detail-panel">
            <?php if (!$selected): ?>
                <div style="text-align:center;padding:2.5rem 1rem;">
                    <h3 style="margin-bottom:0.35rem;">Tidak Ada Data</h3>
                    <p class="text-muted">Pilih salah satu pengajuan pada daftar di samping untuk melihat detailnya.</p>
                </div>
            <?php else:
                $st = $selected['status'];
            ?>
                <div class="detail-header">
                    <div>
                        <div class="meta-item-label">Detail Permohonan</div>
                        <h3 style="font-size:1.1rem;margin-top:0.15rem;"><?= e($selected['kode_registrasi']) ?></h3>
                    </div>
                    <span class="badge <?= tu_badge($st) ?>"><?= e($st) ?></span>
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
                        <div class="meta-item-label">Tgl Pengajuan</div>
                        <div class="meta-item-value"><?= date('d/m/Y H:i', strtotime($selected['tanggal_pengajuan'])) ?></div>
                    </div>
                    <div style="grid-column:1 / -1;">
                        <div class="meta-item-label">Jenis Surat</div>
                        <div class="meta-item-value"><?= e($selected['jenis_surat']) ?></div>
                    </div>
                    <div style="grid-column:1 / -1;">
                        <div class="meta-item-label">Keperluan</div>
                        <div style="font-size:13px;color:var(--text-secondary);margin-top:0.2rem;"><?= nl2br(e($selected['keperluan'])) ?></div>
                    </div>
                    <?php if ($selected['nomor_lengkap']): ?>
                        <div style="grid-column:1 / -1;">
                            <div class="meta-item-label">Nomor Surat Resmi</div>
                            <div style="margin-top:0.25rem;"><code><?= e($selected['nomor_lengkap']) ?></code></div>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($selected['catatan_tu'])): ?>
                    <div class="alert <?= in_array($st, ['Perlu Perbaikan', 'Ditolak TU'], true) ? 'alert-error' : 'alert-success' ?>" style="padding:0.75rem 0.9rem;font-size:12.5px;">
                        <strong>Catatan TU:</strong><br><?= nl2br(e($selected['catatan_tu'])) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($selected['catatan_pejabat'])): ?>
                    <div class="alert <?= $st === 'Ditolak Pejabat' ? 'alert-error' : 'alert-success' ?>" style="padding:0.75rem 0.9rem;font-size:12.5px;">
                        <strong>Catatan Pejabat:</strong><br><?= nl2br(e($selected['catatan_pejabat'])) ?>
                    </div>
                <?php endif; ?>

                <div class="attachment-card">
                    <div class="attachment-info">
                        <div class="attachment-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                        </div>
                        <div>
                            <div style="font-size:12.5px;font-weight:700;">Lampiran Syarat</div>
                            <div class="text-muted" style="font-size:11.5px;"><?= $selected['lampiran'] ? 'File terunggah' : 'Tidak ada lampiran' ?></div>
                        </div>
                    </div>
                    <?php if ($selected['lampiran']): ?>
                        <a href="<?= BASE_URL ?>/proses/lihat-berkas.php?id=<?= (int)$selected['id'] ?>" target="_blank" class="btn btn-outline btn-sm">Buka File</a>
                    <?php endif; ?>
                </div>

                <?php if ($st === 'Menunggu Verifikasi TU'): ?>
                    <form action="<?= BASE_URL ?>/proses/verifikasi-proses.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="pengajuan_id" value="<?= (int)$selected['id'] ?>">

                        <div class="form-group">
                            <label class="form-label" for="aksi">Tindakan Verifikasi *</label>
                            <select id="aksi" name="aksi" class="form-control" required>
                                <option value="verifikasi">Verifikasi & Teruskan ke Pejabat</option>
                                <option value="perbaikan">Perlu Perbaikan (Kembalikan ke Siswa)</option>
                                <option value="tolak">Tolak Pengajuan</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="catatan_tu">Catatan Verifikasi</label>
                            <textarea id="catatan_tu" name="catatan_tu" rows="3" class="form-control" placeholder="Wajib diisi jika Perlu Perbaikan atau Tolak..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Simpan Keputusan Verifikasi</button>
                    </form>
                <?php elseif ($st === 'Disetujui'): ?>
                    <a href="<?= BASE_URL ?>/surat/preview.php?id=<?= (int)$selected['id'] ?>" class="btn btn-success w-100">Preview & Cetak Surat Resmi</a>
                <?php endif; ?>
            <?php endif; ?>
        </aside>
    </div>
</main>

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>