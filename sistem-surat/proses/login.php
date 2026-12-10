<?php
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    set_flash('error', 'Username dan password wajib diisi.');
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$stmt = $pdo->prepare("SELECT id, nama, username, password, role, siswa_id FROM users WHERE username = :username LIMIT 1");
$stmt->execute(['username' => $username]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    set_flash('error', 'Username atau password salah.');
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

session_regenerate_id(true);
$_SESSION['user_id']  = (int)$user['id'];
$_SESSION['nama']     = $user['nama'];
$_SESSION['username'] = $user['username'];
$_SESSION['role']     = $user['role'];
$_SESSION['siswa_id'] = $user['siswa_id'] ? (int)$user['siswa_id'] : null;

header('Location: ' . dashboard_url_by_role($user['role']));
exit;