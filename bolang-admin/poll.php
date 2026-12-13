<?php
require 'includes/auth.php';
header('Content-Type: application/json');
$r = $pdo->query("SELECT COUNT(*) n, COALESCE(MAX(created_at),'') m, COALESCE(SUM(status='Pending'),0) p, COALESCE(SUM(status='Berhasil'),0) s, COALESCE(SUM(status='Dibatalkan'),0) c FROM bookings")->fetch();
echo json_encode(['sig' => implode('|', $r)]);
