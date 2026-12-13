<?php
// =====================================================================
// KONFIGURASI MIDTRANS PAYMENT GATEWAY (PHP Native cURL — Tanpa Composer)
// Salin file ini menjadi midtrans.php lalu isi Client Key & Server Key
// dari Dashboard Midtrans -> Settings -> Access Keys -> General Credentials
// =====================================================================

define('MIDTRANS_IS_PRODUCTION', false); // false = Sandbox (uji coba), true = Production
define('MIDTRANS_CLIENT_KEY', 'Mid-client-YPibFGjDvmSd9cKo'); // contoh: SB-Mid-client-xxxxxxxx
define('MIDTRANS_SERVER_KEY', 'SB-Mid-server-KDgnw_KQkL~xRE5k9..Qz3z7'); // contoh: SB-Mid-server-xxxxxxxx

function midtransIsConfigured(): bool {
    $ck = trim((string)MIDTRANS_CLIENT_KEY);
    $sk = trim((string)MIDTRANS_SERVER_KEY);
    return $ck !== '' && $sk !== ''
        && !str_contains($ck, 'ISI_CLIENT_KEY')
        && !str_contains($sk, 'ISI_SERVER_KEY');
}

function midtransSnapUrl(): string {
    return MIDTRANS_IS_PRODUCTION
        ? 'https://app.midtrans.com/snap/v1/transactions'
        : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
}

function midtransSnapJsUrl(): string {
    return MIDTRANS_IS_PRODUCTION
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js';
}

function midtransApiBase(): string {
    return MIDTRANS_IS_PRODUCTION
        ? 'https://api.midtrans.com'
        : 'https://api.sandbox.midtrans.com';
}

function midtransCreateSnapToken(array $payload): array {
    if (!midtransIsConfigured()) {
        return ['ok' => false, 'message' => 'Midtrans belum dikonfigurasi. Isi Client Key & Server Key di bolang-admin/config/midtrans.php'];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'message' => 'Ekstensi PHP cURL tidak aktif di server ini.'];
    }
    $ch = curl_init(midtransSnapUrl());
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode(MIDTRANS_SERVER_KEY . ':'),
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
    ]);
    $raw  = curl_exec($ch);
    $err  = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'message' => 'Gagal menghubungi server Midtrans: ' . $err];
    }
    $json = json_decode($raw, true);
    if ($code >= 200 && $code < 300 && !empty($json['token'])) {
        return [
            'ok'           => true,
            'token'        => $json['token'],
            'redirect_url' => $json['redirect_url'] ?? '',
        ];
    }
    $msg = is_array($json['error_messages'] ?? null)
        ? implode('; ', $json['error_messages'])
        : ($json['status_message'] ?? "Midtrans HTTP $code");
    return ['ok' => false, 'message' => 'Midtrans menolak permintaan: ' . $msg];
}

// Outbound GET Status API (kompatibel 100% dengan InfinityFree Free Hosting)
function midtransGetStatus(string $orderId): array {
    if (!midtransIsConfigured()) {
        return ['ok' => false, 'message' => 'Midtrans belum dikonfigurasi.'];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'message' => 'Ekstensi PHP cURL tidak aktif.'];
    }
    $url = midtransApiBase() . '/v2/' . rawurlencode($orderId) . '/status';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json',
            'Authorization: Basic ' . base64_encode(MIDTRANS_SERVER_KEY . ':'),
        ],
    ]);
    $raw  = curl_exec($ch);
    $err  = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'message' => 'Gagal cek status ke Midtrans: ' . $err];
    }
    $json = json_decode($raw, true);
    if ($code >= 200 && $code < 300 && !empty($json['transaction_status'])) {
        return ['ok' => true, 'data' => $json];
    }
    return ['ok' => false, 'message' => $json['status_message'] ?? "Transaksi belum ditemukan di Midtrans (HTTP $code)."];
}

function midtransMapBookingStatus(string $txStatus, string $fraudStatus = 'accept'): string {
    if ($txStatus === 'settlement') return 'Berhasil';
    if ($txStatus === 'capture' && $fraudStatus !== 'challenge') return 'Berhasil';
    if (in_array($txStatus, ['deny', 'cancel', 'expire', 'failure'], true)) return 'Dibatalkan';
    return 'Pending';
}
