<?php
require_once __DIR__ . '/../config/auth.php';
require_role(['admin', 'tu']);

// Deteksi kolom opsional pada tabel siswa agar kompatibel dengan variasi skema
$siswaCols = $pdo->query("SHOW COLUMNS FROM siswa")->fetchAll(PDO::FETCH_COLUMN);
$hasTmpLahir = in_array('tempat_lahir', $siswaCols, true);
$hasTglLahir = in_array('tanggal_lahir', $siswaCols, true);
$hasAlamat   = in_array('alamat', $siswaCols, true);

// Proses POST (Tambah, Edit, Hapus, Impor CSV)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tokenSesi = csrf_token();
    if ($tokenSesi === '' || !hash_equals($tokenSesi, $_POST['csrf_token'] ?? '')) {
        die('Token CSRF tidak valid.');
    }

$action = $_POST['action'] ?? '';

    try {
        if ($action === 'save') {
            $id       = (int)($_POST['id'] ?? 0);
            $nis      = trim($_POST['nis'] ?? '');
            $nisn     = trim($_POST['nisn'] ?? '');
            $nama     = trim($_POST['nama'] ?? '');
            $kelas    = trim($_POST['kelas'] ?? '');
            $jurusan  = trim($_POST['jurusan'] ?? '');
            $tmpLahir = trim($_POST['tempat_lahir'] ?? '');
            $tglLahir = trim($_POST['tanggal_lahir'] ?? '') ?: null;
            $alamat   = trim($_POST['alamat'] ?? '');

            if ($nis === '' || $nama === '' || $kelas === '' || $jurusan === '') {
                throw new RuntimeException('NIS, Nama Lengkap, Kelas, dan Jurusan wajib diisi.');
            }

            $pdo->beginTransaction();

            if ($id > 0) {
                $sets   = ['nis = :nis', 'nisn = :nisn', 'nama = :nama', 'kelas = :kelas', 'jurusan = :jurusan'];
                $params = ['nis' => $nis, 'nisn' => $nisn, 'nama' => $nama, 'kelas' => $kelas, 'jurusan' => $jurusan, 'id' => $id];

                if ($hasTmpLahir) { $sets[] = 'tempat_lahir = :tl'; $params['tl'] = $tmpLahir; }
                if ($hasTglLahir) { $sets[] = 'tanggal_lahir = :tgl'; $params['tgl'] = $tglLahir; }
                if ($hasAlamat)   { $sets[] = 'alamat = :al'; $params['al'] = $alamat; }

                $sql = "UPDATE siswa SET " . implode(', ', $sets) . " WHERE id = :id";
                $pdo->prepare($sql)->execute($params);

                // Sinkronkan nama & username pada akun users terkait
                $pdo->prepare("UPDATE users SET nama = :nama, username = :nis WHERE siswa_id = :sid AND role = 'siswa'")
                    ->execute(['nama' => $nama, 'nis' => $nis, 'sid' => $id]);

                $msg = 'Data siswa berhasil diperbarui.';
            } else {
                $cols   = ['nis', 'nisn', 'nama', 'kelas', 'jurusan'];
                $vals   = [':nis', ':nisn', ':nama', ':kelas', ':jurusan'];
                $params = ['nis' => $nis, 'nisn' => $nisn, 'nama' => $nama, 'kelas' => $kelas, 'jurusan' => $jurusan];

                if ($hasTmpLahir) { $cols[] = 'tempat_lahir'; $vals[] = ':tl'; $params['tl'] = $tmpLahir; }
                if ($hasTglLahir) { $cols[] = 'tanggal_lahir'; $vals[] = ':tgl'; $params['tgl'] = $tglLahir; }
                if ($hasAlamat)   { $cols[] = 'alamat'; $vals[] = ':al'; $params['al'] = $alamat; }

                $sql = "INSERT INTO siswa (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ")";
                $pdo->prepare($sql)->execute($params);
                $newSiswaId = (int)$pdo->lastInsertId();

                // Buat akun login otomatis (username = NIS, password default = NIS)
                $cekUser = $pdo->prepare("SELECT id FROM users WHERE username = :u LIMIT 1");
                $cekUser->execute(['u' => $nis]);
                if (!$cekUser->fetch()) {
                    $pdo->prepare("INSERT INTO users (siswa_id, nama, username, password, role) VALUES (:sid, :nama, :u, :p, 'siswa')")
                        ->execute([
                            'sid'  => $newSiswaId,
                            'nama' => $nama,
                            'u'    => $nis,
                            'p'    => password_hash($nis, PASSWORD_DEFAULT),
                        ]);
                }

                $msg = 'Data siswa dan akun login (username & password: ' . $nis . ') berhasil ditambahkan.';
            }

            $pdo->commit();
            set_flash('success', $msg);
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                $pdo->beginTransaction();
                $pdo->prepare("DELETE FROM users WHERE siswa_id = :sid AND role = 'siswa'")->execute(['sid' => $id]);
                $pdo->prepare("DELETE FROM siswa WHERE id = :id")->execute(['id' => $id]);
                $pdo->commit();
                set_flash('success', 'Data siswa beserta akun loginnya berhasil dihapus.');
            }
        } elseif ($action === 'import_csv') {
            if (empty($_FILES['file_csv']['tmp_name']) || $_FILES['file_csv']['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Pilih berkas CSV yang valid terlebih dahulu.');
            }

            $handle = fopen($_FILES['file_csv']['tmp_name'], 'r');
            if (!$handle) {
                throw new RuntimeException('Gagal membaca berkas CSV.');
            }

            $firstLine = fgets($handle);
            rewind($handle);
            $delimiter = (substr_count((string)$firstLine, ';') > substr_count((string)$firstLine, ',')) ? ';' : ',';

            $pdo->beginTransaction();
            $imported = 0;
            $rowNum   = 0;

            while (($row = fgetcsv($handle, 2000, $delimiter)) !== false) {
                $rowNum++;
                if (count($row) < 5) continue;

                $nis     = trim(preg_replace('/^\xEF\xBB\xBF/', '', (string)$row[0]));
                $nisn    = trim((string)$row[1]);
                $nama    = trim((string)$row[2]);
                $kelas   = trim((string)$row[3]);
                $jurusan = trim((string)$row[4]);

                // Lewati baris header jika ada
                if ($rowNum === 1 && stripos($nis, 'nis') !== false) {
                    continue;
                }
                if ($nis === '' || $nama === '') continue;

                $cek = $pdo->prepare("SELECT id FROM siswa WHERE nis = :nis LIMIT 1");
                $cek->execute(['nis' => $nis]);
                $exist = $cek->fetch();

                if ($exist) {
                    $pdo->prepare("UPDATE siswa SET nisn = :nisn, nama = :nama, kelas = :kelas, jurusan = :jurusan WHERE id = :id")
                        ->execute(['nisn' => $nisn, 'nama' => $nama, 'kelas' => $kelas, 'jurusan' => $jurusan, 'id' => $exist['id']]);
                } else {
                    $pdo->prepare("INSERT INTO siswa (nis, nisn, nama, kelas, jurusan) VALUES (:nis, :nisn, :nama, :kelas, :jurusan)")
                        ->execute(['nis' => $nis, 'nisn' => $nisn, 'nama' => $nama, 'kelas' => $kelas, 'jurusan' => $jurusan]);
                    $sid = (int)$pdo->lastInsertId();

                    $pdo->prepare("INSERT INTO users (siswa_id, nama, username, password, role) VALUES (:sid, :nama, :u, :p, 'siswa')")
                        ->execute([
                            'sid'  => $sid,
                            'nama' => $nama,
                            'u'    => $nis,
                            'p'    => password_hash($nis, PASSWORD_DEFAULT),
                        ]);
                }
                $imported++;
            }
            fclose($handle);
            $pdo->commit();
            set_flash('success', "Impor selesai: {$imported} data siswa berhasil diproses.");
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
    }

    header('Location: ' . BASE_URL . '/admin/siswa.php');
    exit;
}


// Data statistik & daftar siswa
$list = $pdo->query("
    SELECT s.*, u.username
    FROM siswa s
    LEFT JOIN users u ON u.siswa_id = s.id AND u.role = 'siswa'
    ORDER BY s.kelas ASC, s.nama ASC
")->fetchAll();

$totalSiswa = count($list);
$kelasX     = 0;
$kelasXI    = 0;
$kelasXII   = 0;
foreach ($list as $s) {
    $k = strtoupper(trim($s['kelas']));
    if (str_starts_with($k, 'XII')) $kelasXII++;
    elseif (str_starts_with($k, 'XI')) $kelasXI++;
    elseif (str_starts_with($k, 'X')) $kelasX++;
}

$editData = null;
if (!empty($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    foreach ($list as $item) {
        if ((int)$item['id'] === $editId) {
            $editData = $item;
            break;
        }
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Data Siswa — <?= e(INSTANSI_NAMA) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<main class="page-shell">
    <div class="page-header">
        <div>
            <h1 class="page-title">Master Data Siswa</h1>
            <p class="text-muted">Kelola data induk siswa beserta sinkronisasi akun login portal pengajuan surat.</p>
        </div>
        <?php if ($editData): ?>
            <a href="<?= BASE_URL ?>/admin/siswa.php" class="btn btn-primary">+ Tambah Siswa Baru</a>
        <?php endif; ?>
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
                <div class="stat-label">Total Siswa Terdaftar</div>
                <div class="stat-value"><?= $totalSiswa ?></div>
            </div>
            <div class="stat-icon blue">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Tingkat Kelas X</div>
                <div class="stat-value"><?= $kelasX ?></div>
            </div>
            <div class="stat-icon amber">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Tingkat Kelas XI</div>
                <div class="stat-value"><?= $kelasXI ?></div>
            </div>
            <div class="stat-icon green">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Tingkat Kelas XII</div>
                <div class="stat-value"><?= $kelasXII ?></div>
            </div>
            <div class="stat-icon blue">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/></svg>
            </div>
        </div>
    </div>

    <!-- SPLIT-VIEW MASTER-DETAIL -->
    <div class="split-workspace">
        <!-- KOLOM KIRI: TABEL MASTER SISWA -->
        <div class="card" style="margin-bottom:0;">
            <div class="toolbar-row">
                <h3 style="font-size:1rem;">Direktori Siswa (<?= $totalSiswa ?>)</h3>
                <div class="search-input-wrap">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" id="live-table-search" placeholder="Cari NIS, nama, kelas, jurusan...">
                </div>
            </div>

            <div class="table-wrap">
                <table id="searchable-table">
                    <thead>
                        <tr>
                            <th>NIS / NISN</th>
                            <th>Nama Lengkap</th>
                            <th>Kelas & Jurusan</th>
                            <th>Akun Login</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($list)): ?>
                        <tr><td colspan="5" class="text-muted" style="text-align:center;padding:2rem;">Belum ada data siswa.</td></tr>
                    <?php else: ?>
                        <?php foreach ($list as $row):
                            $isEdit = $editData && (int)$editData['id'] === (int)$row['id'];
                            $searchKey = strtolower($row['nis'] . ' ' . $row['nisn'] . ' ' . $row['nama'] . ' ' . $row['kelas'] . ' ' . $row['jurusan']);
                        ?>
                            <tr class="<?= $isEdit ? 'row-selected' : '' ?>" data-search="<?= e($searchKey) ?>">
                                <td>
                                    <strong><?= e($row['nis']) ?></strong>
                                    <div class="text-muted" style="font-size:11.5px;"><?= e($row['nisn'] ?: '-') ?></div>
                                </td>
                                <td style="font-weight:700;"><?= e($row['nama']) ?></td>
                                <td>
                                    <div><?= e($row['kelas']) ?></div>
                                    <small class="text-muted"><?= e($row['jurusan']) ?></small>
                                </td>
                                <td>
                                    <?php if ($row['username']): ?>
                                        <code><?= e($row['username']) ?></code>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Belum Ada</span>
                                    <?php endif; ?>
                                </td>
                                <td style="display:flex;gap:0.35rem;">
                                    <a href="?edit=<?= (int)$row['id'] ?>" class="btn <?= $isEdit ? 'btn-primary' : 'btn-outline' ?> btn-sm">Edit</a>
                                    <form method="POST" onsubmit="return confirm('Hapus data siswa ini beserta akun loginnya?')">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- KOLOM KANAN: FORM TAMBAH/EDIT & IMPOR CSV -->
        <aside class="detail-panel">
            <div class="detail-header">
                <div>
                    <div class="meta-item-label"><?= $editData ? 'Perbarui Data' : 'Registrasi Siswa' ?></div>
                    <h3 style="font-size:1.05rem;margin-top:0.15rem;"><?= $editData ? e($editData['nama']) : 'Tambah Siswa Baru' ?></h3>
                </div>
                <?php if ($editData): ?>
                    <a href="<?= BASE_URL ?>/admin/siswa.php" class="btn btn-outline btn-sm">Batal</a>
                <?php endif; ?>
            </div>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save">
                <?php if ($editData): ?>
                    <input type="hidden" name="id" value="<?= (int)$editData['id'] ?>">
                <?php endif; ?>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;">
                    <div class="form-group">
                        <label class="form-label">NIS *</label>
                        <input type="text" name="nis" class="form-control" value="<?= e($editData['nis'] ?? '') ?>" placeholder="241019" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">NISN</label>
                        <input type="text" name="nisn" class="form-control" value="<?= e($editData['nisn'] ?? '') ?>" placeholder="0081234567">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Nama Lengkap *</label>
                    <input type="text" name="nama" class="form-control" value="<?= e($editData['nama'] ?? '') ?>" placeholder="Nama lengkap sesuai ijazah" required>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1.3fr;gap:0.75rem;">
                    <div class="form-group">
                        <label class="form-label">Kelas *</label>
                        <input type="text" name="kelas" class="form-control" value="<?= e($editData['kelas'] ?? '') ?>" placeholder="XII RPL 1" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kompetensi Keahlian *</label>
                        <input type="text" name="jurusan" class="form-control" value="<?= e($editData['jurusan'] ?? '') ?>" placeholder="Rekayasa Perangkat Lunak" required>
                    </div>
                </div>

                <?php if ($hasTmpLahir || $hasTglLahir): ?>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;">
                        <?php if ($hasTmpLahir): ?>
                            <div class="form-group">
                                <label class="form-label">Tempat Lahir</label>
                                <input type="text" name="tempat_lahir" class="form-control" value="<?= e($editData['tempat_lahir'] ?? '') ?>" placeholder="Ponorogo">
                            </div>
                        <?php endif; ?>
                        <?php if ($hasTglLahir): ?>
                            <div class="form-group">
                                <label class="form-label">Tanggal Lahir</label>
                                <input type="date" name="tanggal_lahir" class="form-control" value="<?= e($editData['tanggal_lahir'] ?? '') ?>">
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($hasAlamat): ?>
                    <div class="form-group">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" rows="2" class="form-control" placeholder="Alamat tempat tinggal siswa..."><?= e($editData['alamat'] ?? '') ?></textarea>
                    </div>
                <?php endif; ?>

                <button type="submit" class="btn btn-primary w-100">
                    <?= $editData ? 'Simpan Perubahan Siswa' : 'Simpan & Buat Akun Siswa' ?>
                </button>
            </form>

            <hr style="border:none;border-top:1px solid var(--border);margin:1.35rem 0;">

            <!-- IMPOR CSV MASSAL -->
            <div>
                <div class="meta-item-label" style="margin-bottom:0.35rem;">Impor Massal (CSV)</div>
                <p class="text-muted" style="font-size:12px;margin-bottom:0.75rem;">
                    Format kolom: <code>nis,nisn,nama,kelas,jurusan</code>. Password akun baru otomatis disetel sama dengan NIS.
                </p>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="import_csv">
                    <div class="form-group" style="margin-bottom:0.75rem;">
                        <input type="file" name="file_csv" class="form-control" accept=".csv,text/csv" required>
                    </div>
                    <button type="submit" class="btn btn-outline w-100">Unggah & Impor CSV</button>
                </form>
            </div>
        </aside>
    </div>
</main>

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>