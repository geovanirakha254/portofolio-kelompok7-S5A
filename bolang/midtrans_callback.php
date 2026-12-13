<?php
// Endpoint HTTP Notification / Webhook Midtrans (untuk VPS / hosting tanpa blokir aes.js)
// Catatan: Pada InfinityFree Free Hosting, gunakan tombol "Cek Status Midtrans" (GET Status API).
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../bolang-admin/config/database.php';
require_once __DIR__ . '/../bolang-admin/config/midtrans.php';

if (!midtransIsConfigured()) {
    http_response_code(503);
    echo json_encode(['status' => 'error', 'message' => 'Midtrans not configured']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '{}', true);
if (!is_array($data) || empty($data['order_id'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid payload']);
    exit;
}

$orderId     = (string)($data['order_id'] ?? '');
$statusCode  = (string)($data['status_code'] ?? '');
$grossAmount = (string)($data['gross_amount'] ?? '');
$sigKey      = (string)($data['signature_key'] ?? '');
$expectedSig = hash('sha512', $orderId . $statusCode . $grossAmount . MIDTRANS_SERVER_KEY);

if (!hash_equals($expectedSig, $sigKey)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Invalid signature_key']);
    exit;
}

$txStatus    = (string)($data['transaction_status'] ?? 'pending');
$fraudStatus = (string)($data['fraud_status'] ?? 'accept');
$newStatus   = midtransMapBookingStatus($txStatus, $fraudStatus);

$pdo->prepare("UPDATE bookings SET status = ?, midtrans_status = ? WHERE id = ?")
    ->execute([$newStatus, $txStatus, $orderId]);

echo json_encode(['status' => 'ok', 'order_id' => $orderId, 'booking_status' => $newStatus]);
