<?php
// Backend API Portal Pelanggan Bolang.com (PHP Native + MySQL PDO Prepared Statements)
session_name('BOLANG_USER');
session_start();
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../bolang-admin/config/database.php';
require_once __DIR__ . '/../bolang-admin/config/midtrans.php';

const ADMIN_FEE = 5000;
const ADMIN_URL = '../bolang-admin/';
const SLOTS = [
    '06:00 - 07:00','07:00 - 08:00','08:00 - 09:00','09:00 - 10:00',
    '10:00 - 11:00','11:00 - 12:00','12:00 - 13:00','13:00 - 14:00',
    '14:00 - 15:00','15:00 - 16:00','16:00 - 17:00','17:00 - 18:00',
    '18:00 - 19:00','19:00 - 20:00','20:00 - 21:00','21:00 - 22:00'
];

function out(array $data): void {
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function fail(string $msg): void {
    out(['success' => false, 'message' => $msg]);
}
function uid(): ?int {
    return isset($_SESSION['uid']) ? (int)$_SESSION['uid'] : null;
}

$raw = file_get_contents('php://input');
$in  = json_decode($raw ?: '{}', true) ?: [];
$act = $_GET['action'] ?? '';

function resolveCourtImage(?string $url): string {
    if (!$url) return '';
    if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://') || str_starts_with($url, 'assets/')) {
        return $url;
    }
    return ADMIN_URL . ltrim($url, '/');
}

function validateVoucher(PDO $pdo, string $code, int $subtotal): ?array {
    $code = strtoupper(trim($code));
    if ($code === '') return null;
    $q = $pdo->prepare("SELECT * FROM vouchers WHERE code = ? AND status = 'active' AND valid_from <= CURDATE() AND valid_until >= CURDATE() AND used_count < quota LIMIT 1");
    $q->execute([$code]);
    $v = $q->fetch();
    if (!$v) return null;
    if ($subtotal < (int)$v['min_transaction']) return null;
    $disc = $v['discount_type'] === 'percent'
        ? (int)round($subtotal * ((int)$v['discount_value'] / 100))
        : (int)$v['discount_value'];
    $disc = min($disc, $subtotal);
    return ['voucher' => $v, 'discount' => $disc];
}

// Validasi + kalkulasi harga di sisi SERVER dengan row-level locking (FOR UPDATE) anti-bentrok
function buildBooking(PDO $pdo, $courtId, $date, $slots, bool $lock = false, string $voucherCode = ''): array {
    $c = $pdo->prepare("SELECT * FROM courts WHERE id = ? AND status = 'active'");
    $c->execute([(int)$courtId]);
    $court = $c->fetch();
    if (!$court) fail('Lapangan tidak tersedia atau sedang maintenance.');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$date) || $date < date('Y-m-d')) {
        fail('Tanggal bermain tidak valid atau sudah lewat.');
    }
    $slots = array_values(array_unique(array_filter((array)$slots, fn($s) => in_array($s, SLOTS, true))));
    if (!$slots) fail('Pilih minimal 1 slot waktu bermain.');

    $placeholders = implode(',', array_fill(0, count($slots), '?'));
    $sql = "SELECT d.time_slot
            FROM bookings b
            JOIN booking_details d ON d.booking_id = b.id
            WHERE b.court_id = ? AND b.booking_date = ? AND b.status <> 'Dibatalkan'
              AND d.time_slot IN ($placeholders)" . ($lock ? ' FOR UPDATE' : '');
    $q = $pdo->prepare($sql);
    $q->execute([$court['id'], $date, ...$slots]);
    if ($taken = $q->fetchAll(PDO::FETCH_COLUMN)) {
        fail('Slot sudah dipesan pengguna lain: ' . implode(', ', $taken));
    }

    $sub = (int)$court['price_per_hour'] * count($slots);
    $discount = 0;
    $appliedCode = null;
    if ($voucherCode !== '') {
        $vRes = validateVoucher($pdo, $voucherCode, $sub);
        if ($vRes) {
            $discount = $vRes['discount'];
            $appliedCode = $vRes['voucher']['code'];
        }
    }
    $total = max(0, $sub - $discount) + ADMIN_FEE;
    return [
        'court' => $court,
        'slots' => $slots,
        'sub' => $sub,
        'discount' => $discount,
        'voucher_code' => $appliedCode,
        'total' => $total,
    ];
}

switch ($act) {
case 'init':
    $icons = ['Futsal'=>'⚽','Badminton'=>'🏸','Basket'=>'🏀','Tenis'=>'🎾','Mini Soccer'=>'⚽','Padel'=>'🎾','Voli'=>'🏐'];
    $courts = [];
    $facMap = [];
    foreach ($pdo->query("SELECT court_id, facility_name FROM facilities") as $f) {
        $facMap[$f['court_id']][] = $f['facility_name'];
    }
    foreach ($pdo->query("SELECT * FROM courts WHERE status='active' ORDER BY id") as $c) {
        $img = resolveCourtImage($c['image_url']);
        $courts[$c['id']] = [
            'id'           => (string)$c['id'],
            'nama'         => $c['name'],
            'tipe'         => $c['type'],
            'harga'        => (int)$c['price_per_hour'],
            'rating'       => number_format((float)$c['rating'], 1),
            'lokasi'       => $c['location'],
            'image_url'    => $img,
            'custom_green' => !$img,
            'icon'         => $icons[$c['type']] ?? '🏟️',
            'fasilitas'    => $facMap[$c['id']] ?? [],
            'daily_quota'  => (int)($c['daily_quota'] ?? 16),
        ];
    }

    $booked = [];
    $q = $pdo->query("SELECT b.booking_date dt, b.court_id cid, d.time_slot ts
                      FROM bookings b JOIN booking_details d ON d.booking_id = b.id
                      WHERE b.status <> 'Dibatalkan' AND b.booking_date >= CURDATE()");
    foreach ($q as $r) {
        $booked[$r['dt']][$r['cid']][] = $r['ts'];
    }

    $promos = [];
    try {
        $promos = $pdo->query("SELECT code, title, description, discount_type, discount_value, min_transaction, valid_from, valid_until, quota, used_count
                               FROM vouchers WHERE status='active' AND valid_until >= CURDATE() ORDER BY id DESC")->fetchAll();
    } catch (Throwable $e) {}

    $testimonials = [];
    try {
        $testimonials = $pdo->query("SELECT t.id, t.customer_name, t.rating, t.review, t.created_at, COALESCE(c.name, 'Bolang.com') court_name
                                     FROM testimonials t LEFT JOIN courts c ON c.id = t.court_id
                                     WHERE t.status='published' ORDER BY t.id DESC LIMIT 24")->fetchAll();
    } catch (Throwable $e) {}

    $blogs = [];
    try {
        $blogs = $pdo->query("SELECT id, title, slug, category, thumbnail, excerpt, content, published_at
                              FROM blog_posts WHERE status='published' ORDER BY published_at DESC, id DESC")->fetchAll();
    } catch (Throwable $e) {}

    $mine = [];
    $wishlistIds = [];
    $userProfile = null;
    $myRma = [];
    if (uid()) {
        $pu = $pdo->prepare("SELECT id, username, email, full_name, phone, team_name, notif_email, notif_wa FROM users WHERE id = ?");
        $pu->execute([uid()]);
        $userProfile = $pu->fetch() ?: null;

        $wq = $pdo->prepare("SELECT court_id FROM wishlists WHERE user_id = ?");
        $wq->execute([uid()]);
        $wishlistIds = array_map('strval', $wq->fetchAll(PDO::FETCH_COLUMN));

        $bq = $pdo->prepare("SELECT b.*, c.name cname, c.location cloc FROM bookings b JOIN courts c ON c.id = b.court_id WHERE b.user_id = ? ORDER BY b.created_at DESC, b.id DESC");
        $bq->execute([uid()]);
        foreach ($bq->fetchAll() as $b) {
            $d = $pdo->prepare("SELECT time_slot FROM booking_details WHERE booking_id = ? ORDER BY time_slot");
            $d->execute([$b['id']]);
            $mine[] = [
                'id'             => $b['id'],
                'lapangan'       => (string)$b['court_id'],
                'lapangan_nama'  => $b['cname'],
                'lokasi'         => $b['cloc'],
                'tanggal'        => $b['booking_date'],
                'team_name'      => $b['team_name'] ?? '',
                'waktu'          => $d->fetchAll(PDO::FETCH_COLUMN),
                'subtotal'       => (int)($b['subtotal'] ?: $b['total_amount']),
                'discount'       => (int)($b['discount_amount'] ?? 0),
                'voucher_code'   => $b['voucher_code'] ?? '',
                'total'          => (int)$b['total_amount'],
                'metode'         => $b['payment_method'],
                'payment_proof'  => $b['payment_proof'] ?? '',
                'snap_token'     => $b['snap_token'] ?? '',
                'midtrans_status'=> $b['midtrans_status'] ?? '',
                'status'         => $b['status'],
                'checkin_status' => $b['checkin_status'] ?? 'Belum Check-In',
            ];
        }

        $rq = $pdo->prepare("SELECT id, booking_id, request_type, requested_date, requested_slots, reason, admin_note, status, created_at FROM rma_requests WHERE user_id = ? ORDER BY id DESC");
        $rq->execute([uid()]);
        $myRma = $rq->fetchAll();
    }

    out([
        'success'             => true,
        'daftar_lapangan'     => (object)$courts,
        'currentUser'         => $_SESSION['username'] ?? null,
        'userProfile'         => $userProfile,
        'wishlist'            => $wishlistIds,
        'global_booked_slots' => (object)$booked,
        'bookings'            => $mine,
        'rma_requests'        => $myRma,
        'promos'              => $promos,
        'testimonials'        => $testimonials,
        'blogs'               => $blogs,
        'settings'            => bolangGetSettings($pdo),
        'midtrans'            => ['enabled' => midtransIsConfigured(), 'is_production' => MIDTRANS_IS_PRODUCTION, 'client_key' => midtransIsConfigured() ? MIDTRANS_CLIENT_KEY : '', 'snap_js' => midtransSnapJsUrl()],
    ]);

case 'register':
    $u    = trim($in['username'] ?? '');
    $fn   = trim($in['full_name'] ?? '') ?: $u;
    $p    = $in['password'] ?? '';
    $e    = trim($in['email'] ?? '');
    $hp   = preg_replace('/[^0-9+]/', '', trim($in['phone'] ?? ''));
    $team = trim($in['team_name'] ?? '');

    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $u)) fail('Username 3–30 karakter (huruf, angka, underscore).');
    if (!filter_var($e, FILTER_VALIDATE_EMAIL)) fail('Format email tidak valid.');
    if (!preg_match('/^[0-9+]{10,15}$/', $hp)) fail('Nomor HP harus 10–15 digit angka.');
    if (strlen($p) < 6) fail('Password minimal 6 karakter.');

    $cek = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $cek->execute([$u, $e]);
    if ($cek->fetch()) fail('Username atau Email sudah terdaftar!');

    try {
        $pdo->prepare("INSERT INTO users (username, email, password, full_name, phone, team_name, role) VALUES (?, ?, ?, ?, ?, ?, 'user')")
            ->execute([$u, $e, password_hash($p, PASSWORD_DEFAULT), $fn, $hp, $team ?: null]);
    } catch (PDOException $ex) {
        fail('Gagal mendaftar. Periksa kembali data Anda.');
    }
    out(['success' => true, 'message' => 'Registrasi berhasil! Silakan masuk menggunakan Username, Email, atau No. HP.']);

case 'login':
    $idLogin = trim($in['username'] ?? '');
    $q = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ? OR phone = ?) AND role = 'user' LIMIT 1");
    $q->execute([$idLogin, $idLogin, $idLogin]);
    $u = $q->fetch();
    if (!$u || !password_verify($in['password'] ?? '', $u['password'])) {
        fail('Username / Email / No. HP atau password salah!');
    }
    if ($u['status'] !== 'active') fail('Akun Anda diblokir. Hubungi admin.');
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    $_SESSION['username'] = $u['username'];
    out(['success' => true, 'username' => $u['username'], 'message' => 'Login berhasil! Selamat datang, ' . $u['full_name'] . '.']);

case 'logout':
    $_SESSION = [];
    session_destroy();
    out(['success' => true]);

case 'update_profile':
    if (!uid()) fail('Silakan login terlebih dahulu.');
    $fn   = trim($in['full_name'] ?? '');
    $e    = trim($in['email'] ?? '');
    $hp   = preg_replace('/[^0-9+]/', '', trim($in['phone'] ?? ''));
    $team = trim($in['team_name'] ?? '');
    $ne   = !empty($in['notif_email']) ? 1 : 0;
    $nw   = !empty($in['notif_wa']) ? 1 : 0;
    if ($fn === '') fail('Nama lengkap wajib diisi.');
    if ($e !== '' && !filter_var($e, FILTER_VALIDATE_EMAIL)) fail('Format email tidak valid.');
    $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, team_name = ?, notif_email = ?, notif_wa = ? WHERE id = ?")
        ->execute([$fn, $e ?: null, $hp ?: null, $team ?: null, $ne, $nw, uid()]);
    out(['success' => true, 'message' => 'Profil dan preferensi notifikasi berhasil diperbarui.']);

case 'change_password':
    if (!uid()) fail('Silakan login terlebih dahulu.');
    $old = $in['old_password'] ?? '';
    $new = $in['new_password'] ?? '';
    if (strlen($new) < 6) fail('Password baru minimal 6 karakter.');
    $q = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $q->execute([uid()]);
    $hash = $q->fetchColumn();
    if (!$hash || !password_verify($old, $hash)) fail('Password lama tidak sesuai.');
    $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($new, PASSWORD_DEFAULT), uid()]);
    out(['success' => true, 'message' => 'Password berhasil diperbarui dengan enkripsi aman.']);

case 'toggle_wishlist':
    if (!uid()) fail('Silakan login untuk menyimpan lapangan ke Wishlist.');
    $cid = (int)($in['court_id'] ?? 0);
    if ($cid <= 0) fail('Lapangan tidak valid.');
    $cek = $pdo->prepare("SELECT id FROM wishlists WHERE user_id = ? AND court_id = ?");
    $cek->execute([uid(), $cid]);
    if ($cek->fetch()) {
        $pdo->prepare("DELETE FROM wishlists WHERE user_id = ? AND court_id = ?")->execute([uid(), $cid]);
        out(['success' => true, 'saved' => false, 'message' => 'Lapangan dihapus dari Wishlist.']);
    } else {
        $pdo->prepare("INSERT INTO wishlists (user_id, court_id) VALUES (?, ?)")->execute([uid(), $cid]);
        out(['success' => true, 'saved' => true, 'message' => 'Lapangan ditambahkan ke Wishlist!']);
    }

case 'apply_voucher':
    $code = strtoupper(trim($in['code'] ?? ''));
    $sub  = (int)($in['subtotal'] ?? 0);
    $res  = validateVoucher($pdo, $code, $sub);
    if (!$res) fail('Kode voucher tidak valid, sudah kedaluwarsa, kuota habis, atau belum memenuhi minimum transaksi.');
    out([
        'success'  => true,
        'code'     => $res['voucher']['code'],
        'title'    => $res['voucher']['title'],
        'discount' => $res['discount'],
        'message'  => 'Voucher ' . $res['voucher']['code'] . ' diterapkan! Hemat Rp ' . number_format($res['discount'], 0, ',', '.'),
    ]);

case 'prebook':
    if (!uid()) fail('Silakan login terlebih dahulu.');
    $b = buildBooking($pdo, $in['court_id'] ?? 0, $in['tanggal'] ?? '', $in['slots'] ?? [], false, trim($in['voucher_code'] ?? ''));
    out([
        'success'      => true,
        'temp_booking' => [
            'court_id'      => (string)$b['court']['id'],
            'court_nama'    => $b['court']['name'],
            'harga_per_jam' => (int)$b['court']['price_per_hour'],
            'tanggal'       => $in['tanggal'],
            'team_name'     => trim($in['team_name'] ?? ''),
            'slots'         => $b['slots'],
            'subtotal'      => $b['sub'],
            'admin_fee'     => ADMIN_FEE,
            'discount'      => $b['discount'],
            'voucher_code'  => $b['voucher_code'] ?? '',
            'total'         => $b['total'],
        ],
    ]);

case 'pay':
    if (!uid()) fail('Silakan login terlebih dahulu.');
    $t = $in['temp'] ?? [];
    $voucherCode = trim($in['voucher_code'] ?? ($t['voucher_code'] ?? ''));
    $teamName = trim($in['team_name'] ?? ($t['team_name'] ?? ''));
    $pdo->beginTransaction();
    try {
        $b = buildBooking($pdo, $t['court_id'] ?? 0, $t['tanggal'] ?? '', $t['slots'] ?? [], true, $voucherCode);
        $method = $in['method'] ?? '';
        $status = $method === 'QRIS' ? 'Berhasil' : 'Pending';
        do {
            $id = 'BOL-' . random_int(1000, 9999);
            $x = $pdo->prepare('SELECT 1 FROM bookings WHERE id = ?');
            $x->execute([$id]);
        } while ($x->fetchColumn());

        $pdo->prepare('INSERT INTO bookings (id, user_id, court_id, booking_date, team_name, subtotal, admin_fee, discount_amount, voucher_code, total_amount, payment_method, status)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([
                $id, uid(), $b['court']['id'], $t['tanggal'], $teamName ?: null,
                $b['sub'], ADMIN_FEE, $b['discount'], $b['voucher_code'], $b['total'],
                mb_substr($in['detail'] ?? $method, 0, 60), $status
            ]);

        $d = $pdo->prepare('INSERT INTO booking_details (booking_id, time_slot) VALUES (?, ?)');
        foreach ($b['slots'] as $s) {
            $d->execute([$id, $s]);
        }
        if ($b['voucher_code']) {
            $pdo->prepare('UPDATE vouchers SET used_count = used_count + 1 WHERE code = ?')->execute([$b['voucher_code']]);
        }
        $pdo->commit();
        out(['success' => true, 'invoiceId' => $id, 'status' => $status]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        fail('Gagal memproses pemesanan: ' . $e->getMessage());
    }

case 'upload_proof':
    if (!uid()) fail('Silakan login terlebih dahulu.');
    $bookingId = trim($_POST['booking_id'] ?? '');
    $q = $pdo->prepare("SELECT id FROM bookings WHERE id = ? AND user_id = ?");
    $q->execute([$bookingId, uid()]);
    if (!$q->fetch()) fail('Booking tidak ditemukan.');
    if (empty($_FILES['proof']['name']) || $_FILES['proof']['error'] !== UPLOAD_ERR_OK) {
        fail('Pilih file bukti pembayaran (JPG/PNG/WEBP, maks 2MB).');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['proof']['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext || $_FILES['proof']['size'] > 2 * 1024 * 1024) {
        fail('Format bukti bayar harus JPG/PNG/WEBP dengan ukuran maks 2MB.');
    }
    $dir = __DIR__ . '/uploads/proofs/';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $relPath = 'uploads/proofs/' . $bookingId . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($_FILES['proof']['tmp_name'], __DIR__ . '/' . $relPath)) {
        fail('Gagal menyimpan file bukti pembayaran.');
    }
    $pdo->prepare("UPDATE bookings SET payment_proof = ? WHERE id = ? AND user_id = ?")->execute([$relPath, $bookingId, uid()]);
    out(['success' => true, 'proof_url' => $relPath, 'message' => 'Bukti pembayaran berhasil diunggah! Admin akan segera memverifikasi.']);

case 'cancel':
    if (!uid()) fail('Silakan login terlebih dahulu.');
    $q = $pdo->prepare('SELECT * FROM bookings WHERE id = ? AND user_id = ?');
    $q->execute([$in['id'] ?? '', uid()]);
    $b = $q->fetch();
    if (!$b) fail('Transaksi tidak ditemukan.');
    if ($b['status'] === 'Dibatalkan') fail('Pesanan sudah dibatalkan sebelumnya.');
    $pdo->prepare("UPDATE bookings SET status = 'Dibatalkan' WHERE id = ?")->execute([$b['id']]);
    out(['success' => true, 'message' => 'Booking berhasil dibatalkan dan slot jadwal telah dibebaskan.']);

case 'request_rma':
    if (!uid()) fail('Silakan login terlebih dahulu.');
    $bid   = trim($in['booking_id'] ?? '');
    $type  = ($in['request_type'] ?? '') === 'Refund' ? 'Refund' : 'Reschedule';
    $rdate = trim($in['requested_date'] ?? '') ?: null;
    $rslot = trim($in['requested_slots'] ?? '') ?: null;
    $reas  = trim($in['reason'] ?? '');
    if ($reas === '') fail('Alasan pengajuan wajib diisi.');
    $q = $pdo->prepare('SELECT id FROM bookings WHERE id = ? AND user_id = ?');
    $q->execute([$bid, uid()]);
    if (!$q->fetch()) fail('Kode booking tidak ditemukan di akun Anda.');
    $pdo->prepare("INSERT INTO rma_requests (booking_id, user_id, request_type, requested_date, requested_slots, reason) VALUES (?, ?, ?, ?, ?, ?)")
        ->execute([$bid, uid(), $type, $rdate, $rslot, mb_substr($reas, 0, 500)]);
    out(['success' => true, 'message' => "Pengajuan $type untuk $bid berhasil dikirim! Pantau statusnya di Riwayat."]);

case 'track_booking':
    $code = strtoupper(trim($in['code'] ?? ''));
    if ($code === '') fail('Masukkan kode booking (contoh: BOL-8903).');
    $q = $pdo->prepare("SELECT b.id, b.booking_date, b.team_name, b.total_amount, b.payment_method, b.status, b.checkin_status, b.checked_in_at, c.name court_name, c.location, u.full_name
                        FROM bookings b
                        JOIN courts c ON c.id = b.court_id
                        JOIN users u ON u.id = b.user_id
                        WHERE b.id = ? LIMIT 1");
    $q->execute([$code]);
    $row = $q->fetch();
    if (!$row) fail("Kode booking $code tidak ditemukan dalam sistem.");
    $d = $pdo->prepare("SELECT time_slot FROM booking_details WHERE booking_id = ? ORDER BY time_slot");
    $d->execute([$row['id']]);
    $row['slots'] = $d->fetchAll(PDO::FETCH_COLUMN);
    out(['success' => true, 'booking' => $row]);

case 'submit_testimonial':
    if (!uid()) fail('Silakan login untuk menulis ulasan.');
    $cid    = (int)($in['court_id'] ?? 0) ?: null;
    $rating = max(1, min(5, (int)($in['rating'] ?? 5)));
    $review = trim($in['review'] ?? '');
    if (strlen($review) < 10) fail('Ulasan minimal 10 karakter.');
    $u = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
    $u->execute([uid()]);
    $name = $u->fetchColumn() ?: ($_SESSION['username'] ?? 'Pelanggan');
    $pdo->prepare("INSERT INTO testimonials (user_id, customer_name, court_id, rating, review, status) VALUES (?, ?, ?, ?, ?, 'published')")
        ->execute([uid(), $name, $cid, $rating, mb_substr($review, 0, 600)]);
    out(['success' => true, 'message' => 'Terima kasih! Testimoni Anda telah dipublikasikan.']);

case 'submit_contact':
    $name  = trim($in['name'] ?? '');
    $email = trim($in['email'] ?? '');
    $subj  = trim($in['subject'] ?? 'Pertanyaan Umum');
    $msg   = trim($in['message'] ?? '');
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($msg) < 10) {
        fail('Lengkapi nama, email valid, dan pesan minimal 10 karakter.');
    }
    $pdo->prepare("INSERT INTO crm_interactions (user_id, contact_name, contact_email, channel, subject, notes, follow_up_status) VALUES (?, ?, ?, 'Website Contact', ?, ?, 'Baru')")
        ->execute([uid(), mb_substr($name, 0, 100), mb_substr($email, 0, 100), mb_substr($subj, 0, 150), mb_substr($msg, 0, 1000)]);
    out(['success' => true, 'message' => 'Pesan Anda berhasil terkirim ke tim Bolang.com! Kami akan segera menghubungi Anda.']);


case 'midtrans_pay':
    if (!uid()) fail('Silakan login terlebih dahulu.');
    if (!midtransIsConfigured()) fail('Midtrans belum dikonfigurasi. Isi Client Key & Server Key di bolang-admin/config/midtrans.php');
    $t = $in['temp'] ?? [];
    $voucherCode = trim($in['voucher_code'] ?? ($t['voucher_code'] ?? ''));
    $teamName = trim($in['team_name'] ?? ($t['team_name'] ?? ''));
    $pdo->beginTransaction();
    try {
        $b = buildBooking($pdo, $t['court_id'] ?? 0, $t['tanggal'] ?? '', $t['slots'] ?? [], true, $voucherCode);
        do {
            $id = 'BOL-' . random_int(1000, 9999);
            $x = $pdo->prepare('SELECT 1 FROM bookings WHERE id = ?');
            $x->execute([$id]);
        } while ($x->fetchColumn());

        $uq = $pdo->prepare("SELECT full_name, email, phone FROM users WHERE id = ?");
        $uq->execute([uid()]);
        $uRow = $uq->fetch() ?: ['full_name' => $_SESSION['username'] ?? 'Pelanggan', 'email' => '', 'phone' => ''];

        $snapPayload = [
            'transaction_details' => [
                'order_id'     => $id,
                'gross_amount' => (int)$b['total'],
            ],
            'customer_details' => [
                'first_name' => $uRow['full_name'] ?: ($_SESSION['username'] ?? 'Pelanggan'),
                'email'      => $uRow['email'] ?: 'pelanggan@bolang.com',
                'phone'      => $uRow['phone'] ?: '081200000000',
            ],
            'item_details' => [
                [
                    'id'       => 'COURT-' . $b['court']['id'],
                    'price'    => (int)$b['total'],
                    'quantity' => 1,
                    'name'     => mb_substr($b['court']['name'] . ' (' . count($b['slots']) . ' jam)', 0, 50),
                ],
            ],
        ];
        $snap = midtransCreateSnapToken($snapPayload);
        if (!$snap['ok']) {
            $pdo->rollBack();
            fail($snap['message']);
        }

        $pdo->prepare('INSERT INTO bookings (id, user_id, court_id, booking_date, team_name, subtotal, admin_fee, discount_amount, voucher_code, total_amount, payment_method, snap_token, midtrans_status, status)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([
                $id, uid(), $b['court']['id'], $t['tanggal'], $teamName ?: null,
                $b['sub'], ADMIN_FEE, $b['discount'], $b['voucher_code'], $b['total'],
                'Midtrans Snap', $snap['token'], 'pending', 'Pending'
            ]);

        $d = $pdo->prepare('INSERT INTO booking_details (booking_id, time_slot) VALUES (?, ?)');
        foreach ($b['slots'] as $s) {
            $d->execute([$id, $s]);
        }
        if ($b['voucher_code']) {
            $pdo->prepare('UPDATE vouchers SET used_count = used_count + 1 WHERE code = ?')->execute([$b['voucher_code']]);
        }
        $pdo->commit();
        out([
            'success'      => true,
            'invoiceId'    => $id,
            'snap_token'   => $snap['token'],
            'redirect_url' => $snap['redirect_url'],
            'status'       => 'Pending',
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        fail('Gagal membuat transaksi Midtrans: ' . $e->getMessage());
    }

case 'check_midtrans_status':
    if (!uid()) fail('Silakan login terlebih dahulu.');
    $id = strtoupper(trim($in['id'] ?? ''));
    $q = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
    $q->execute([$id, uid()]);
    $bk = $q->fetch();
    if (!$bk) fail('Booking tidak ditemukan.');

    $res = midtransGetStatus($id);
    if (!$res['ok']) fail($res['message']);
    $txStatus    = (string)($res['data']['transaction_status'] ?? 'pending');
    $fraudStatus = (string)($res['data']['fraud_status'] ?? 'accept');
    $newStatus   = midtransMapBookingStatus($txStatus, $fraudStatus);

    $pdo->prepare("UPDATE bookings SET status = ?, midtrans_status = ? WHERE id = ?")
        ->execute([$newStatus, $txStatus, $id]);

    out([
        'success'         => true,
        'invoiceId'       => $id,
        'midtrans_status' => $txStatus,
        'status'          => $newStatus,
        'message'         => "Status Midtrans ($id): $txStatus → Pesanan kini berstatus $newStatus.",
    ]);

default:
    fail('Aksi API tidak dikenal.');
}
