<?php
require_once __DIR__ . '/../config/auth.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tokenSesi = csrf_token();
    if ($tokenSesi === '' || !hash_equals($tokenSesi, $_POST['csrf_token'] ?? '')) {
        die('Token CSRF tidak valid.');
    }

$action = $_POST['action'] ?? '';

    try {
        if ($action === 'save') {
            $id       = (int)($_POST['id'] ?? 0);
            $nama     = trim($_POST['nama'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $role     = $_POST['role'] ?? 'tu';
            $password = $_POST['password'] ?? '';

            if (!in_array($role, ['siswa', 'tu', 'pejabat', 'admin'], true)) {
                throw new RuntimeException('Role pengguna tidak valid.');
            }
            if ($nama === '' || $username === '') {
                throw new RuntimeException('Nama lengkap dan username wajib diisi.');
            }

            if ($id > 0) {
                $cek = $pdo->prepare("SELECT id FROM users WHERE username = :u AND id != :id LIMIT 1");
                $cek->execute(['u' => $username, 'id' => $id]);
                if ($cek->fetch()) {
                    throw new RuntimeException('Username sudah digunakan oleh akun lain.');
                }

                if ($password !== '') {
                    $pdo->prepare("UPDATE users SET nama = :nama, username = :u, role = :role, password = :p WHERE id = :id")
                        ->execute([
                            'nama' => $nama,
                            'u'    => $username,
                            'role' => $role,
                            'p'    => password_hash($password, PASSWORD_DEFAULT),
                            'id'   => $id,
                        ]);
                } else {
                    $pdo->prepare("UPDATE users SET nama = :nama, username = :u, role = :role WHERE id = :id")
                        ->execute([
                            'nama' => $nama,
                            'u'    => $username,
                            'role' => $role,
                            'id'   => $id,
                        ]);
                }
                set_flash('success', 'Data akun pengguna berhasil diperbarui.');
            } else {
                if ($password === '') {
                    throw new RuntimeException('Password wajib diisi untuk pembuatan akun baru.');
                }

                $cek = $pdo->prepare("SELECT id FROM users WHERE username = :u LIMIT 1");
                $cek->execute(['u' => $username]);
                if ($cek->fetch()) {
                    throw new RuntimeException('Username sudah terdaftar.');
                }

                $pdo->prepare("INSERT INTO users (nama, username, password, role) VALUES (:nama, :u, :p, :role)")
                    ->execute([
                        'nama' => $nama,
                        'u'    => $username,
                        'p'    => password_hash($password, PASSWORD_DEFAULT),
                        'role' => $role,
                    ]);
                set_flash('success', 'Akun pengguna baru berhasil ditambahkan.');
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id === (int)$_SESSION['user_id']) {
                throw new RuntimeException('Anda tidak dapat menghapus akun yang sedang digunakan login.');
            }
            $pdo->prepare("DELETE FROM users WHERE id = :id")->execute(['id' => $id]);
            set_flash('success', 'Akun pengguna berhasil dihapus.');
        }
    } catch (Throwable $e) {
        set_flash('error', $e->getMessage());
    }

    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

// Statistik role
$stat = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN role = 'siswa' THEN 1 ELSE 0 END) AS jml_siswa,
        SUM(CASE WHEN role = 'tu' THEN 1 ELSE 0 END) AS jml_tu,
        SUM(CASE WHEN role IN ('pejabat', 'admin') THEN 1 ELSE 0 END) AS jml_pimpinan
    FROM users
")->fetch();

$tab = $_GET['tab'] ?? 'semua';
$whereSql = '';
if (in_array($tab, ['siswa', 'tu', 'pejabat', 'admin'], true)) {
    $whereSql = "WHERE u.role = " . $pdo->quote($tab);
}

$users = $pdo->query("
    SELECT u.*, s.nis, s.kelas
    FROM users u
    LEFT JOIN siswa s ON s.id = u.siswa_id
    {$whereSql}
    ORDER BY FIELD(u.role, 'admin', 'pejabat', 'tu', 'siswa'), u.nama ASC
")->fetchAll();

$editData = null;
if (!empty($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmtEdit = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
    $stmtEdit->execute(['id' => $editId]);
    $editData = $stmtEdit->fetch();
}

$flash = get_flash();

function role_badge(string $r): string {
    return match ($r) {
        'admin'   => 'badge-danger',
        'pejabat' => 'badge-success',
        'tu'      => 'badge-warning',
        default   => 'badge-info',
    };
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengguna — <?= e(INSTANSI_NAMA) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<main class="page-shell">
    <div class="page-header">
        <div>
            <h1 class="page-title">Manajemen Pengguna & Hak Akses</h1>
            <p class="text-muted">Atur kredensial login dan pembagian peran operator TU, Kepala Sekolah, Admin, serta Siswa.</p>
        </div>
        <?php if ($editData): ?>
            <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-primary">+ Tambah Akun Baru</a>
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
                <div class="stat-label">Total Akun Aktif</div>
                <div class="stat-value"><?= (int)$stat['total'] ?></div>
            </div>
            <div class="stat-icon blue">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Akun Siswa</div>
                <div class="stat-value"><?= (int)$stat['jml_siswa'] ?></div>
            </div>
            <div class="stat-icon green">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Staf Tata Usaha</div>
                <div class="stat-value"><?= (int)$stat['jml_tu'] ?></div>
            </div>
            <div class="stat-icon amber">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Pejabat & Admin</div>
                <div class="stat-value"><?= (int)$stat['jml_pimpinan'] ?></div>
            </div>
            <div class="stat-icon red">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </div>
        </div>
    </div>

    <!-- SPLIT-VIEW MASTER-DETAIL -->
    <div class="split-workspace">
        <div class="card" style="margin-bottom:0;">
            <div class="toolbar-row">
                <div class="filter-tabs">
                    <a href="?tab=semua" class="filter-tab <?= $tab === 'semua' ? 'active' : '' ?>">Semua</a>
                    <a href="?tab=tu" class="filter-tab <?= $tab === 'tu' ? 'active' : '' ?>">Staf TU</a>
                    <a href="?tab=pejabat" class="filter-tab <?= $tab === 'pejabat' ? 'active' : '' ?>">Pejabat</a>
                    <a href="?tab=admin" class="filter-tab <?= $tab === 'admin' ? 'active' : '' ?>">Admin</a>
                    <a href="?tab=siswa" class="filter-tab <?= $tab === 'siswa' ? 'active' : '' ?>">Siswa</a>
                </div>

                <div class="search-input-wrap">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" id="live-table-search" placeholder="Cari nama atau username...">
                </div>
            </div>

            <div class="table-wrap">
                <table id="searchable-table">
                    <thead>
                        <tr>
                            <th>Nama Pengguna</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Keterangan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($users)): ?>
                        <tr><td colspan="5" class="text-muted" style="text-align:center;padding:2rem;">Tidak ada akun pada kategori ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($users as $u):
                            $isEdit = $editData && (int)$editData['id'] === (int)$u['id'];
                            $searchKey = strtolower($u['nama'] . ' ' . $u['username'] . ' ' . $u['role']);
                        ?>
                            <tr class="<?= $isEdit ? 'row-selected' : '' ?>" data-search="<?= e($searchKey) ?>">
                                <td style="font-weight:700;"><?= e($u['nama']) ?></td>
                                <td><code><?= e($u['username']) ?></code></td>
                                <td><span class="badge <?= role_badge($u['role']) ?>"><?= strtoupper(e($u['role'])) ?></span></td>
                                <td class="text-muted" style="font-size:12.5px;">
                                    <?= $u['kelas'] ? 'Kelas ' . e($u['kelas']) : 'Akun Operator Sistem' ?>
                                </td>
                                <td style="display:flex;gap:0.35rem;">
                                    <a href="?tab=<?= e($tab) ?>&edit=<?= (int)$u['id'] ?>" class="btn <?= $isEdit ? 'btn-primary' : 'btn-outline' ?> btn-sm">Edit</a>
                                    <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                                        <form method="POST" onsubmit="return confirm('Hapus akun pengguna ini?')">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- PANEL KANAN: FORM TAMBAH / EDIT AKUN -->
        <aside class="detail-panel">
            <div class="detail-header">
                <div>
                    <div class="meta-item-label"><?= $editData ? 'Ubah Kredensial' : 'Akun Operator Baru' ?></div>
                    <h3 style="font-size:1.05rem;margin-top:0.15rem;"><?= $editData ? e($editData['username']) : 'Tambah Pengguna' ?></h3>
                </div>
                <?php if ($editData): ?>
                    <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-outline btn-sm">Batal</a>
                <?php endif; ?>
            </div>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save">
                <?php if ($editData): ?>
                    <input type="hidden" name="id" value="<?= (int)$editData['id'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label class="form-label">Nama Lengkap *</label>
                    <input type="text" name="nama" class="form-control" value="<?= e($editData['nama'] ?? '') ?>" placeholder="Nama lengkap petugas / pejabat" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Username Login *</label>
                    <input type="text" name="username" class="form-control" value="<?= e($editData['username'] ?? '') ?>" placeholder="contoh: staf_tu2" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Peran (Role) *</label>
                    <select name="role" class="form-control" required>
                        <?php $curRole = $editData['role'] ?? 'tu'; ?>
                        <option value="tu" <?= $curRole === 'tu' ? 'selected' : '' ?>>Staf Tata Usaha (TU)</option>
                        <option value="pejabat" <?= $curRole === 'pejabat' ? 'selected' : '' ?>>Kepala Sekolah / Pejabat</option>
                        <option value="admin" <?= $curRole === 'admin' ? 'selected' : '' ?>>Administrator</option>
                        <?php if ($editData && $curRole === 'siswa'): ?>
                            <option value="siswa" selected>Siswa</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        Password <?= $editData ? '(Kosongkan jika tidak diubah)' : '*' ?>
                    </label>
                    <input type="password" name="password" class="form-control" placeholder="<?= $editData ? 'Isi untuk reset password...' : 'Minimal 6 karakter' ?>" <?= $editData ? '' : 'required' ?>>
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    <?= $editData ? 'Simpan Perubahan Akun' : 'Buat Akun Pengguna' ?>
                </button>
            </form>
        </aside>
    </div>
</main>

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>