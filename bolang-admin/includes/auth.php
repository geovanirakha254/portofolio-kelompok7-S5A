<?php
// Middleware autentikasi & keamanan sesi admin (RBAC + CSRF + Escaping)
session_start();
require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['uid']) || !in_array($_SESSION['role'] ?? '', ['admin', 'mitra'], true)) {
    header('Location: login.php');
    exit;
}

function adminOnly(): void {
    if (($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Akses ditolak: menu ini khusus Administrator.');
    }
}
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rp($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function checkCsrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('CSRF token tidak valid.');
    }
}
function flash(?string $m = null): ?string {
    if ($m !== null) { $_SESSION['flash'] = $m; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}
function badge(string $s): string {
    $map = [
        'Berhasil'       => 'success',
        'Disetujui'      => 'success',
        'Sudah Check-In' => 'info text-dark',
        'Selesai'        => 'success',
        'active'         => 'success',
        'Pending'        => 'warning text-dark',
        'Menunggu'       => 'warning text-dark',
        'Diproses'       => 'warning text-dark',
        'Belum Check-In' => 'secondary',
        'maintenance'    => 'warning text-dark',
        'Baru'           => 'primary',
        'Dibatalkan'     => 'danger',
        'Ditolak'        => 'danger',
        'blocked'        => 'danger',
        'inactive'       => 'secondary',
    ];
    $c = $map[$s] ?? 'secondary';
    return "<span class='badge bg-$c'>" . e($s) . '</span>';
}
