<?php
require_once __DIR__ . '/config/auth.php';

if (!empty($_SESSION['user'])) {
    $role = $_SESSION['user']['role'] ?? '';
    $redirectMap = [
        'siswa'   => 'siswa/dashboard.php',
        'tu'      => 'tu/dashboard.php',
        'pejabat' => 'pejabat/dashboard.php',
        'kepsek'  => 'pejabat/dashboard.php',
        'admin'   => 'admin/users.php',
    ];
    if (isset($redirectMap[$role])) {
        header('Location: ' . $redirectMap[$role]);
        exit;
    }
}

header('Location: login.php');
exit;