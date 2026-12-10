<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database.php';

function e($str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool {
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function dashboard_url_by_role(string $role): string {
    return match ($role) {
        'siswa'   => BASE_URL . '/siswa/dashboard.php',
        'tu'      => BASE_URL . '/tu/dashboard.php',
        'pejabat' => BASE_URL . '/pejabat/dashboard.php',
        'admin'   => BASE_URL . '/admin/users.php',
        default   => BASE_URL . '/login.php',
    };
}

function require_role(array $allowed_roles): void {
    if (empty($_SESSION['user_id']) || empty($_SESSION['role'])) {
        set_flash('error', 'Silakan login terlebih dahulu.');
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    if (!in_array($_SESSION['role'], $allowed_roles, true)) {
        http_response_code(403);
        $back = dashboard_url_by_role($_SESSION['role']);
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>403 Akses Ditolak</title>
              <link rel="stylesheet" href="' . BASE_URL . '/assets/css/style.css"></head>
              <body class="auth-body"><div class="card" style="max-width:440px;text-align:center;padding:2.5rem;">
              <h2 style="color:#dc2626;margin-bottom:.5rem;">403 — Akses Ditolak</h2>
              <p class="text-muted" style="margin-bottom:1.5rem;">Anda tidak memiliki hak akses untuk membuka halaman ini.</p>
              <a href="' . $back . '" class="btn btn-primary">Kembali ke Dashboard</a>
              </div></body></html>';
        exit;
    }
}