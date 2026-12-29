<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function api_send(array $body, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function api_ok($data = null): void
{
    api_send(['ok' => true, 'data' => $data]);
}

function api_error(string $message, int $status = 400, array $extra = []): void
{
    api_send(array_merge(['ok' => false, 'error' => $message], $extra), $status);
}

function api_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        api_error('Format permintaan tidak valid.');
    }
    return $data;
}

function api_method(string $expected): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $expected) {
        api_error('Metode permintaan tidak didukung.', 405);
    }
}

function api_user(): array
{
    if (empty($_SESSION['iwash_user'])) {
        api_error('Sesi berakhir. Silakan masuk kembali.', 401);
    }
    if (in_array($_SESSION['iwash_user']['role'] ?? '', ['admin', 'kasir'], true)) {
        $_SESSION['iwash_user']['role'] = 'admin_kasir';
    }
    if (!in_array($_SESSION['iwash_user']['role'] ?? '', ['admin_kasir', 'owner'], true)) {
        api_error('Sesi berakhir. Silakan masuk kembali.', 401);
    }
    return $_SESSION['iwash_user'];
}

function api_roles(array $user, array $roles): void
{
    if (!in_array($user['role'], $roles, true)) {
        api_error('Akun tidak memiliki izin untuk tindakan ini.', 403);
    }
}

function api_category(string $kind): string
{
    $values = [
        'kiloan' => 'Kiloan',
        'satuan' => 'Satuan',
        'dry_cleaning' => 'Dry cleaning',
    ];
    return $values[$kind] ?? $kind;
}

function api_kind(string $category): string
{
    $values = [
        'Kiloan' => 'kiloan',
        'Satuan' => 'satuan',
        'Dry cleaning' => 'dry_cleaning',
        'dry cleaning' => 'dry_cleaning',
    ];
    return $values[$category] ?? '';
}

function api_status_label(string $status): string
{
    $values = [
        'diproses' => 'Diproses',
        'dicuci' => 'Dicuci',
        'disetrika' => 'Disetrika',
        'selesai' => 'Selesai',
        'diambil' => 'Sudah Diambil',
    ];
    return $values[$status] ?? $status;
}

function api_status_index(string $status): int
{
    $values = ['diproses' => 0, 'dicuci' => 1, 'disetrika' => 2, 'selesai' => 3, 'diambil' => 4];
    return $values[$status] ?? 0;
}

function api_date(string $value, string $format = 'd M Y, H.i'): string
{
    $timestamp = strtotime($value);
    return $timestamp === false ? '' : date($format, $timestamp);
}

function api_order_rows(PDO $pdo, int $limit = 500): array
{
    $statement = $pdo->prepare(
        'SELECT t.id, t.no_order, t.status, t.status_pembayaran, t.total, t.created_at,
                t.estimasi_selesai, p.nama AS customer_name, p.telepon,
                COALESCE(GROUP_CONCAT(DISTINCT ti.nama_layanan ORDER BY ti.id SEPARATOR ", "), l.nama) AS service_names,
                COALESCE(SUM(ti.jumlah), t.jumlah) AS item_quantity,
                COALESCE(GROUP_CONCAT(DISTINCT ti.satuan ORDER BY ti.id SEPARATOR ", "), l.satuan) AS units,
                COALESCE(t.estimasi_selesai, DATE_ADD(t.created_at, INTERVAL COALESCE(MAX(ti.durasi_jam), l.durasi_jam, 48) HOUR)) AS due_at
         FROM transaksi t
         JOIN pelanggan p ON p.id = t.pelanggan_id
         LEFT JOIN layanan l ON l.id = t.layanan_id
         LEFT JOIN transaksi_item ti ON ti.transaksi_id = t.id
         GROUP BY t.id
         ORDER BY t.created_at DESC, t.id DESC
         LIMIT ' . max(1, min($limit, 1000))
    );
    $statement->execute();
    $rows = $statement->fetchAll();

    $historyByOrder = [];
    if ($rows) {
        $ids = array_map(static function (array $row): int {
            return (int) $row['id'];
        }, $rows);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $history = $pdo->prepare(
            'SELECT transaksi_id, status, created_at FROM riwayat_status
             WHERE transaksi_id IN (' . $placeholders . ') ORDER BY created_at, id'
        );
        $history->execute($ids);
        foreach ($history->fetchAll() as $event) {
            $historyByOrder[(int) $event['transaksi_id']][] = $event;
        }
    }
    foreach ($rows as &$row) {
        $events = [];
        foreach ($historyByOrder[(int) $row['id']] ?? [] as $event) {
            $events[api_status_index($event['status'])] = api_date($event['created_at']);
        }
        $row['n'] = substr((string) $row['no_order'], (int) strrpos((string) $row['no_order'], '-') + 1);
        $row['no'] = $row['no_order'];
        $row['name'] = $row['customer_name'];
        $row['svc'] = $row['service_names'] ?: 'Layanan laundry';
        $row['qty'] = rtrim(rtrim(number_format((float) $row['item_quantity'], 2, '.', ''), '0'), '.') . ' ' . ($row['units'] ?: '');
        $row['stage'] = api_status_index($row['status']);
        $row['due'] = api_date($row['due_at'], 'd M · H.i');
        $row['inn'] = api_date($row['created_at'], 'd M');
        $row['paid'] = $row['status_pembayaran'] === 'lunas';
        $row['hist'] = [];
        foreach ($events as $index => $eventTime) {
            $row['hist'][$index] = [$index, $eventTime];
        }
        if (!$row['hist']) {
            $row['hist'][] = [$row['stage'], api_date($row['created_at'])];
        }
        $row['hist'] = array_values($row['hist']);
        unset($row['customer_name'], $row['service_names'], $row['item_quantity'], $row['units'], $row['due_at']);
    }
    unset($row);
    return $rows;
}

function api_month_name(int $month): string
{
    $names = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return $names[$month] ?? '';
}

function api_report_period(PDO $pdo, string $period): array
{
    $today = new DateTimeImmutable('today');
    if ($period === 'h') {
        $start = $today;
        $end = $today->modify('+1 day');
        $group = "DATE_FORMAT(t.created_at, '%H')";
        $label = "DATE_FORMAT(t.created_at, '%H.00')";
        $cols = ['Jam', 'Pesanan', 'Berat kiloan', 'Pendapatan lunas'];
        $per = $today->format('d') . ' ' . api_month_name((int) $today->format('n')) . ' ' . $today->format('Y');
        $unit = 'pesanan / jam';
    } elseif ($period === 'b') {
        $start = $today->modify('first day of this month');
        $end = $start->modify('+1 month');
        $group = 'FLOOR((DAYOFMONTH(t.created_at) - 1) / 7) + 1';
        $label = "CONCAT('Minggu ', FLOOR((DAYOFMONTH(t.created_at) - 1) / 7) + 1)";
        $cols = ['Periode', 'Pesanan', 'Berat kiloan', 'Pendapatan lunas'];
        $per = null;
        $unit = 'pesanan / minggu';
    } else {
        $start = $today->modify('monday this week');
        $end = $start->modify('+7 days');
        $group = 'DATE(t.created_at)';
        $label = "CONCAT(DATE_FORMAT(t.created_at, '%d'), ' ', CASE MONTH(t.created_at) WHEN 1 THEN 'Jan' WHEN 2 THEN 'Feb' WHEN 3 THEN 'Mar' WHEN 4 THEN 'Apr' WHEN 5 THEN 'Mei' WHEN 6 THEN 'Jun' WHEN 7 THEN 'Jul' WHEN 8 THEN 'Agu' WHEN 9 THEN 'Sep' WHEN 10 THEN 'Okt' WHEN 11 THEN 'Nov' ELSE 'Des' END, ' ', YEAR(t.created_at))";
        $cols = ['Tanggal', 'Pesanan', 'Berat kiloan', 'Pendapatan lunas'];
        $per = null;
        $unit = 'pesanan / hari';
    }

    $from = $start->format('Y-m-d H:i:s');
    $to = $end->format('Y-m-d H:i:s');
    $sql = "SELECT $label AS label, COUNT(DISTINCT t.id) AS order_count,
                   SUM(CASE WHEN t.status_pembayaran = 'lunas' THEN COALESCE(ti.subtotal, t.total) ELSE 0 END) AS revenue,
                   SUM(CASE WHEN l.satuan = 'kg' THEN COALESCE(ti.jumlah, t.jumlah) ELSE 0 END) AS kilos
            FROM transaksi t
            LEFT JOIN transaksi_item ti ON ti.transaksi_id = t.id
            LEFT JOIN layanan l ON l.id = COALESCE(ti.layanan_id, t.layanan_id)
            WHERE t.created_at >= ? AND t.created_at < ?
            GROUP BY $group ORDER BY MIN(t.created_at)";
    $statement = $pdo->prepare($sql);
    $statement->execute([$from, $to]);
    $rows = [];
    $bars = [];
    foreach ($statement->fetchAll() as $row) {
        $orders = (int) $row['order_count'];
        $revenue = (int) $row['revenue'];
        $rows[] = [$row['label'], $orders, (float) $row['kilos'], $revenue];
        $bars[] = [$row['label'], $revenue / 1000];
    }
    if (!$rows) {
        $rows[] = ['Belum ada data', 0, 0, 0];
    }

    $unpaidStatement = $pdo->prepare(
        "SELECT COALESCE(SUM(GREATEST(t.total - COALESCE(pay.amount_paid, 0), 0)), 0)
         FROM transaksi t
         LEFT JOIN (SELECT transaksi_id, SUM(jumlah) AS amount_paid FROM pembayaran GROUP BY transaksi_id) pay
           ON pay.transaksi_id = t.id
         WHERE t.status_pembayaran = 'belum_lunas' AND t.created_at >= ? AND t.created_at < ?"
    );
    $unpaidStatement->execute([$from, $to]);
    $totalUnpaid = (int) $unpaidStatement->fetchColumn();

    $serviceStatement = $pdo->prepare(
        "SELECT l.jenis, SUM(CASE WHEN t.status_pembayaran = 'lunas' THEN COALESCE(ti.subtotal, t.total) ELSE 0 END) AS amount
         FROM transaksi t
         LEFT JOIN transaksi_item ti ON ti.transaksi_id = t.id
         JOIN layanan l ON l.id = COALESCE(ti.layanan_id, t.layanan_id)
         WHERE t.created_at >= ? AND t.created_at < ?
         GROUP BY l.jenis"
    );
    $serviceStatement->execute([$from, $to]);
    $serviceValues = ['kiloan' => 0, 'satuan' => 0, 'dry_cleaning' => 0];
    foreach ($serviceStatement->fetchAll() as $serviceRow) {
        $serviceValues[$serviceRow['jenis']] = (int) $serviceRow['amount'];
    }
    $serviceTotal = array_sum($serviceValues);
    $serviceShares = [];
    foreach (['kiloan', 'satuan', 'dry_cleaning'] as $kind) {
        $serviceShares[] = $serviceTotal ? (int) round($serviceValues[$kind] * 100 / $serviceTotal) : 0;
    }

    return [
        'ct' => $period === 'h' ? 'Pendapatan per jam' : ($period === 'b' ? 'Pendapatan per minggu' : 'Pendapatan per hari'),
        'bars' => $bars,
        'cols' => $cols,
        'rows' => $rows,
        'delta' => 'Data dari transaksi tersimpan',
        'per' => $per,
        'perUnit' => $unit,
        'unpaid' => $totalUnpaid,
        'svc' => $serviceShares,
        'lim' => 5,
    ];
}

try {
    $pdo = iwash_pdo();
} catch (Throwable $exception) {
    error_log('I Wash database connection: ' . $exception->getMessage());
    api_error('Database belum siap. Jalankan setup.php terlebih dahulu.', 503);
}

$action = (string) ($_GET['action'] ?? '');
$method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
$input = $method === 'POST' ? api_input() : [];

try {
if ($action === 'login') {
    api_method('POST');
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $password = (string) ($input['password'] ?? '');
    $statement = $pdo->prepare('SELECT id, nama, email, password, role, aktif FROM users WHERE email = ? LIMIT 1');
    $statement->execute([$email]);
    $user = $statement->fetch();
    if (!$user || !password_verify($password, $user['password'])) {
        api_error('Email atau kata sandi salah.', 401);
    }
    if (!(int) $user['aktif']) {
        api_error('Akun ini sedang dinonaktifkan.', 403);
    }
    session_regenerate_id(true);
    $_SESSION['iwash_user'] = [
        'id' => (int) $user['id'],
        'name' => $user['nama'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
    api_ok($_SESSION['iwash_user']);
}

if ($action === 'logout') {
    api_method('POST');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    api_ok(['logged_out' => true]);
}

$user = api_user();
if ($action === 'me') {
    api_ok($user);
}

switch ($action) {
    case 'customers.list':
        api_method('GET');
        $search = trim((string) ($_GET['q'] ?? ''));
        $sql = 'SELECT p.id, p.nama AS name, p.telepon AS phone, p.alamat AS address, p.catatan AS notes,
                       p.created_at, COUNT(t.id) AS orders,
                       COALESCE(SUM(CASE WHEN t.status_pembayaran = \'lunas\' THEN t.total ELSE 0 END), 0) AS total_spent
                FROM pelanggan p LEFT JOIN transaksi t ON t.pelanggan_id = p.id';
        $params = [];
        if ($search !== '') {
            $sql .= ' WHERE p.nama LIKE ? OR p.telepon LIKE ?';
            $params = ['%' . $search . '%', '%' . $search . '%'];
        }
        $sql .= ' GROUP BY p.id ORDER BY p.nama LIMIT 1000';
        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        api_ok($statement->fetchAll());

    case 'customers.save':
        api_method('POST');
        api_roles($user, ['admin_kasir']);
        $id = (int) ($input['id'] ?? 0);
        $name = trim((string) ($input['name'] ?? ''));
        $phone = preg_replace('/\s+/', ' ', trim((string) ($input['phone'] ?? '')));
        $digits = preg_replace('/\D+/', '', $phone);
        $address = trim((string) ($input['address'] ?? ''));
        $notes = trim((string) ($input['notes'] ?? ''));
        if ($name === '' || strlen((string) $digits) < 9) {
            api_error('Nama dan nomor telepon valid wajib diisi.');
        }
        if ($id > 0) {
            $statement = $pdo->prepare('UPDATE pelanggan SET nama = ?, telepon = ?, alamat = ?, catatan = ? WHERE id = ?');
            $statement->execute([$name, $phone, $address, $notes, $id]);
            if ($statement->rowCount() === 0 && !customer_exists($pdo, $id)) {
                api_error('Pelanggan tidak ditemukan.', 404);
            }
        } else {
            $statement = $pdo->prepare('INSERT INTO pelanggan (nama, telepon, alamat, catatan) VALUES (?, ?, ?, ?)');
            $statement->execute([$name, $phone, $address, $notes]);
            $id = (int) $pdo->lastInsertId();
        }
        api_ok(['id' => $id]);

    case 'customers.history':
        api_method('GET');
        $customerId = (int) ($_GET['id'] ?? 0);
        $statement = $pdo->prepare(
            'SELECT no_order, total, status, created_at
             FROM transaksi WHERE pelanggan_id = ? ORDER BY created_at DESC, id DESC LIMIT 50'
        );
        $statement->execute([$customerId]);
        $history = [];
        foreach ($statement->fetchAll() as $row) {
            $history[] = [
                'order_no' => $row['no_order'],
                'total' => (int) $row['total'],
                'status' => api_status_label($row['status']),
                'created_at' => api_date($row['created_at'], 'd M'),
            ];
        }
        api_ok($history);

    case 'services.list':
        api_method('GET');
        $activeOnly = (string) ($_GET['active'] ?? '') === '1';
        $sql = 'SELECT id, nama AS name, jenis, satuan AS unit, harga AS price, durasi_jam AS duration_hours, aktif AS active FROM layanan';
        if ($activeOnly) {
            $sql .= ' WHERE aktif = 1';
        }
        $sql .= ' ORDER BY jenis, nama';
        $services = $pdo->query($sql)->fetchAll();
        foreach ($services as &$service) {
            $service['category'] = api_category($service['jenis']);
            $service['active'] = (bool) $service['active'];
        }
        unset($service);
        api_ok($services);

    case 'services.save':
        api_method('POST');
        api_roles($user, ['owner', 'admin_kasir']);
        $id = (int) ($input['id'] ?? 0);
        $name = trim((string) ($input['name'] ?? ''));
        $kind = api_kind((string) ($input['category'] ?? ''));
        $unit = trim((string) ($input['unit'] ?? ''));
        $price = (int) ($input['price'] ?? 0);
        $duration = (int) ($input['duration_hours'] ?? 0);
        if ($name === '' || $kind === '' || $unit === '' || $price <= 0 || $duration <= 0) {
            api_error('Nama, jenis, satuan, harga, dan durasi wajib diisi dengan benar.');
        }
        if ($id > 0) {
            $statement = $pdo->prepare('UPDATE layanan SET nama = ?, jenis = ?, satuan = ?, harga = ?, durasi_jam = ? WHERE id = ?');
            $statement->execute([$name, $kind, $unit, $price, $duration, $id]);
            if ($statement->rowCount() === 0 && !service_exists($pdo, $id)) {
                api_error('Layanan tidak ditemukan.', 404);
            }
        } else {
            $statement = $pdo->prepare('INSERT INTO layanan (nama, jenis, satuan, harga, durasi_jam, aktif) VALUES (?, ?, ?, ?, ?, 1)');
            $statement->execute([$name, $kind, $unit, $price, $duration]);
            $id = (int) $pdo->lastInsertId();
        }
        api_ok(['id' => $id]);

    case 'services.toggle':
        api_method('POST');
        api_roles($user, ['owner', 'admin_kasir']);
        $id = (int) ($input['id'] ?? 0);
        $statement = $pdo->prepare('UPDATE layanan SET aktif = IF(aktif = 1, 0, 1) WHERE id = ?');
        $statement->execute([$id]);
        if ($statement->rowCount() === 0 && !service_exists($pdo, $id)) {
            api_error('Layanan tidak ditemukan.', 404);
        }
        $active = $pdo->prepare('SELECT aktif FROM layanan WHERE id = ?');
        $active->execute([$id]);
        api_ok(['active' => (bool) $active->fetchColumn()]);

    case 'orders.create':
        api_method('POST');
        api_roles($user, ['admin_kasir']);
        $customerId = (int) ($input['customer_id'] ?? 0);
        $itemsInput = $input['items'] ?? [];
        $methodName = strtolower(trim((string) ($input['method'] ?? 'tunai')));
        $methods = ['tunai', 'transfer', 'qris'];
        if (!in_array($methodName, $methods, true)) {
            api_error('Metode pembayaran tidak valid.');
        }
        if (!is_array($itemsInput) || count($itemsInput) < 1 || count($itemsInput) > 30) {
            api_error('Transaksi harus memiliki setidaknya satu layanan.');
        }
        $customerQuery = $pdo->prepare('SELECT id FROM pelanggan WHERE id = ?');
        $customerQuery->execute([$customerId]);
        if (!$customerQuery->fetchColumn()) {
            api_error('Pilih pelanggan yang valid.');
        }

        $items = [];
        $total = 0;
        $totalQuantity = 0;
        $maxDuration = 0;
        foreach ($itemsInput as $item) {
            $serviceId = (int) ($item['service_id'] ?? 0);
            $quantity = (float) ($item['quantity'] ?? 0);
            if ($serviceId <= 0 || $quantity <= 0 || $quantity > 9999) {
                api_error('Layanan atau jumlah tidak valid.');
            }
            $serviceQuery = $pdo->prepare('SELECT id, nama, jenis, satuan, harga, durasi_jam FROM layanan WHERE id = ? AND aktif = 1');
            $serviceQuery->execute([$serviceId]);
            $service = $serviceQuery->fetch();
            if (!$service) {
                api_error('Salah satu layanan sudah tidak tersedia. Muat ulang halaman.');
            }
            $subtotal = (int) round($quantity * (int) $service['harga']);
            $items[] = [
                'service_id' => (int) $service['id'],
                'name' => $service['nama'],
                'unit' => $service['satuan'],
                'quantity' => $quantity,
                'price' => (int) $service['harga'],
                'subtotal' => $subtotal,
                'duration' => (int) $service['durasi_jam'],
            ];
            $total += $subtotal;
            $totalQuantity += $quantity;
            $maxDuration = max($maxDuration, (int) $service['durasi_jam']);
        }
        $cash = max(0, (int) ($input['cash_received'] ?? 0));
        $paid = $methodName !== 'tunai' || $cash >= $total;
        if (!$paid && empty($input['allow_unpaid'])) {
            api_error('Uang diterima kurang dari total. Konfirmasi untuk menyimpan sebagai belum lunas.', 409, ['code' => 'payment_short', 'total' => $total]);
        }
        $paidAmount = $paid ? $total : min($cash, $total);
        $change = $methodName === 'tunai' ? max(0, $cash - $total) : 0;
        $note = trim((string) ($input['notes'] ?? ''));
        $due = (new DateTimeImmutable())->modify('+' . max(1, $maxDuration) . ' hours')->format('Y-m-d H:i:s');
        $first = $items[0];

        $pdo->beginTransaction();
        try {
            $temporaryNo = 'TMP-' . bin2hex(random_bytes(6));
            $insert = $pdo->prepare(
                'INSERT INTO transaksi
                 (no_order, pelanggan_id, layanan_id, jumlah, harga_satuan, total, status, user_id, catatan, estimasi_selesai,
                  diskon, metode_pembayaran, status_pembayaran, uang_diterima, kembalian)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?)'
            );
            $insert->execute([
                $temporaryNo, $customerId, $first['service_id'], $totalQuantity, $first['price'], $total,
                'diproses', $user['id'], $note, $due, $methodName, $paid ? 'lunas' : 'belum_lunas',
                $methodName === 'tunai' ? $cash : 0, $change,
            ]);
            $orderId = (int) $pdo->lastInsertId();
            $orderNo = 'IW-' . date('md') . '-' . str_pad((string) $orderId, 5, '0', STR_PAD_LEFT);
            $pdo->prepare('UPDATE transaksi SET no_order = ? WHERE id = ?')->execute([$orderNo, $orderId]);

            $itemInsert = $pdo->prepare(
                'INSERT INTO transaksi_item (transaksi_id, layanan_id, nama_layanan, satuan, jumlah, harga_satuan, subtotal, durasi_jam)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($items as $item) {
                $itemInsert->execute([
                    $orderId, $item['service_id'], $item['name'], $item['unit'],
                    $item['quantity'], $item['price'], $item['subtotal'], $item['duration'],
                ]);
            }
            if ($paidAmount > 0) {
                $pdo->prepare('INSERT INTO pembayaran (transaksi_id, jumlah, metode, user_id) VALUES (?, ?, ?, ?)')
                    ->execute([$orderId, $paidAmount, $methodName, $user['id']]);
            }
            $pdo->prepare('INSERT INTO riwayat_status (transaksi_id, status, user_id) VALUES (?, ?, ?)')
                ->execute([$orderId, 'diproses', $user['id']]);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
        api_ok(['id' => $orderId, 'order_no' => $orderNo]);

    case 'orders.list':
        api_method('GET');
        api_roles($user, ['admin_kasir']);
        api_ok(api_order_rows($pdo, 1000));

    case 'orders.status':
        api_method('POST');
        api_roles($user, ['admin_kasir']);
        $id = (int) ($input['id'] ?? 0);
        $status = strtolower(trim((string) ($input['status'] ?? '')));
        $validStatuses = ['diproses', 'dicuci', 'disetrika', 'selesai', 'diambil'];
        if (!in_array($status, $validStatuses, true)) {
            api_error('Status transaksi tidak valid.');
        }
        $pdo->beginTransaction();
        try {
            $currentQuery = $pdo->prepare('SELECT status, status_pembayaran FROM transaksi WHERE id = ? FOR UPDATE');
            $currentQuery->execute([$id]);
            $current = $currentQuery->fetch();
            if (!$current) {
                $pdo->rollBack();
                api_error('Transaksi tidak ditemukan.', 404);
            }
            if (api_status_index($status) !== api_status_index((string) $current['status']) + 1) {
                $pdo->rollBack();
                api_error('Status hanya dapat dilanjutkan ke tahap berikutnya.', 409);
            }
            if ($status === 'diambil' && $current['status_pembayaran'] !== 'lunas') {
                $pdo->rollBack();
                api_error('Lunasi pembayaran sebelum mengonfirmasi pengambilan.', 409, ['code' => 'payment_required']);
            }
            $pdo->prepare('UPDATE transaksi SET status = ? WHERE id = ?')->execute([$status, $id]);
            $pdo->prepare('INSERT INTO riwayat_status (transaksi_id, status, user_id) VALUES (?, ?, ?)')
                ->execute([$id, $status, $user['id']]);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
        api_ok(['status' => api_status_label($status)]);

    case 'orders.payment':
        api_method('POST');
        api_roles($user, ['admin_kasir']);
        $id = (int) ($input['id'] ?? 0);
        $paymentMethod = strtolower(trim((string) ($input['method'] ?? '')));
        if (!in_array($paymentMethod, ['tunai', 'transfer', 'qris'], true)) {
            api_error('Metode pembayaran tidak valid.');
        }
        $pdo->beginTransaction();
        try {
            $orderQuery = $pdo->prepare('SELECT total, status_pembayaran, uang_diterima, kembalian FROM transaksi WHERE id = ? FOR UPDATE');
            $orderQuery->execute([$id]);
            $order = $orderQuery->fetch();
            if (!$order) {
                $pdo->rollBack();
                api_error('Transaksi tidak ditemukan.', 404);
            }
            if ($order['status_pembayaran'] === 'lunas') {
                $pdo->rollBack();
                api_error('Transaksi sudah lunas.', 409);
            }
            $paidQuery = $pdo->prepare('SELECT COALESCE(SUM(jumlah), 0) FROM pembayaran WHERE transaksi_id = ?');
            $paidQuery->execute([$id]);
            $remaining = max(0, (int) $order['total'] - (int) $paidQuery->fetchColumn());
            if ($remaining === 0) {
                $pdo->prepare("UPDATE transaksi SET status_pembayaran = 'lunas' WHERE id = ?")->execute([$id]);
                $pdo->commit();
                api_ok(['status' => 'Lunas']);
            }
            $cash = max(0, (int) ($input['cash_received'] ?? 0));
            if ($paymentMethod === 'tunai' && $cash < $remaining) {
                $pdo->rollBack();
                api_error('Uang diterima kurang dari sisa tagihan.', 409, ['code' => 'payment_short', 'remaining' => $remaining]);
            }
            $pdo->prepare('INSERT INTO pembayaran (transaksi_id, jumlah, metode, user_id) VALUES (?, ?, ?, ?)')
                ->execute([$id, $remaining, $paymentMethod, $user['id']]);
            $received = $paymentMethod === 'tunai' ? (int) $order['uang_diterima'] + $cash : (int) $order['uang_diterima'];
            $change = $paymentMethod === 'tunai' ? max(0, $received - (int) $order['total']) : (int) $order['kembalian'];
            $pdo->prepare(
                "UPDATE transaksi SET status_pembayaran = 'lunas', metode_pembayaran = ?, uang_diterima = ?, kembalian = ? WHERE id = ?"
            )->execute([$paymentMethod, $received, $change, $id]);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
        api_ok(['status' => 'Lunas']);

    case 'orders.get':
        api_method('GET');
        api_roles($user, ['admin_kasir']);
        $id = (int) ($_GET['id'] ?? 0);
        $statement = $pdo->prepare(
            'SELECT t.*, p.nama AS customer_name, p.telepon, u.nama AS cashier_name,
                    COALESCE(pay.amount_paid, 0) AS amount_paid, pay.last_payment_at
             FROM transaksi t
             JOIN pelanggan p ON p.id = t.pelanggan_id
             LEFT JOIN users u ON u.id = t.user_id
             LEFT JOIN (
                 SELECT transaksi_id, SUM(jumlah) AS amount_paid, MAX(created_at) AS last_payment_at
                 FROM pembayaran GROUP BY transaksi_id
             ) pay ON pay.transaksi_id = t.id
             WHERE t.id = ?'
        );
        $statement->execute([$id]);
        $order = $statement->fetch();
        if (!$order) {
            api_error('Transaksi tidak ditemukan.', 404);
        }
        $itemQuery = $pdo->prepare(
            'SELECT nama_layanan AS n, jumlah AS q, satuan AS u, harga_satuan AS p, subtotal AS s
             FROM transaksi_item WHERE transaksi_id = ? ORDER BY id'
        );
        $itemQuery->execute([$id]);
        $items = $itemQuery->fetchAll();
        if (!$items) {
            $legacy = $pdo->prepare(
                'SELECT l.nama AS n, t.jumlah AS q, l.satuan AS u, t.harga_satuan AS p, t.total AS s
                 FROM transaksi t LEFT JOIN layanan l ON l.id = t.layanan_id WHERE t.id = ?'
            );
            $legacy->execute([$id]);
            $items = $legacy->fetchAll();
        }
        $historyQuery = $pdo->prepare(
            'SELECT r.status, r.created_at, u.nama
             FROM riwayat_status r LEFT JOIN users u ON u.id = r.user_id
             WHERE r.transaksi_id = ? ORDER BY r.created_at DESC, r.id DESC'
        );
        $historyQuery->execute([$id]);
        $logs = [];
        foreach ($historyQuery->fetchAll() as $entry) {
            $logs[] = [api_date($entry['created_at'], 'H.i'), 'Status diubah ke ' . api_status_label($entry['status']) . ' oleh ' . ($entry['nama'] ?: 'staf')];
        }
        if (!$logs) {
            $logs[] = [api_date($order['created_at'], 'H.i'), 'Pesanan dibuat oleh ' . ($order['cashier_name'] ?: 'staf')];
        }
        $paymentMethod = ucfirst((string) $order['metode_pembayaran']);
        $paid = $order['status_pembayaran'] === 'lunas';
        if ($order['amount_paid'] > 0) {
            array_unshift($logs, [
                api_date($order['last_payment_at'] ?: $order['created_at'], 'H.i'),
                'Pembayaran ' . ($paid ? '' : 'sebagian ') . strtolower($paymentMethod) . ' · Rp' . number_format((int) $order['amount_paid'], 0, ',', '.'),
            ]);
        }
        api_ok([
            'no' => $order['no_order'],
            'cust' => $order['customer_name'],
            'phone' => $order['telepon'] ?: '',
            'items' => $items,
            'total' => (int) $order['total'],
            'paid_amount' => (int) $order['amount_paid'],
            'method' => $paymentMethod,
            'cash' => (int) $order['uang_diterima'],
            'change' => (int) $order['kembalian'],
            'paid' => $paid,
            'note' => $order['catatan'] ?: '',
            'inD' => api_date($order['created_at']),
            'outD' => api_date($order['estimasi_selesai'] ?: date('Y-m-d H:i:s', strtotime($order['created_at'] . ' + 48 hours'))),
            'kasir' => $order['cashier_name'] ?: 'staf',
            'status' => api_status_label($order['status']),
            'log' => $logs,
        ]);

    case 'dashboard':
        api_method('GET');
        api_roles($user, ['owner', 'admin_kasir']);
        $stats = $pdo->query(
            "SELECT COUNT(*) AS today_orders,
                    COALESCE(SUM(CASE WHEN status_pembayaran = 'lunas' THEN total ELSE 0 END), 0) AS revenue,
                    COALESCE(SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END), 0) AS ready_orders
             FROM transaksi WHERE DATE(created_at) = CURDATE()"
        )->fetch();
        $queueRows = $pdo->query("SELECT status, COUNT(*) AS amount FROM transaksi GROUP BY status")->fetchAll();
        $queue = ['diproses' => 0, 'dicuci' => 0, 'disetrika' => 0, 'selesai' => 0, 'diambil' => 0];
        foreach ($queueRows as $row) {
            $queue[$row['status']] = (int) $row['amount'];
        }
        $kilos = (float) $pdo->query(
            "SELECT COALESCE(SUM(q.quantity), 0) FROM (
                SELECT ti.jumlah AS quantity
                FROM transaksi_item ti JOIN layanan l ON l.id = ti.layanan_id
                JOIN transaksi t ON t.id = ti.transaksi_id
                WHERE DATE(t.created_at) = CURDATE() AND l.satuan = 'kg'
                UNION ALL
                SELECT t.jumlah AS quantity
                FROM transaksi t JOIN layanan l ON l.id = t.layanan_id
                WHERE DATE(t.created_at) = CURDATE() AND l.satuan = 'kg'
                  AND NOT EXISTS (SELECT 1 FROM transaksi_item ti WHERE ti.transaksi_id = t.id)
            ) q"
        )->fetchColumn();
        $recent = api_order_rows($pdo, 5);
        api_ok([
            'stats' => [
                'today_orders' => (int) $stats['today_orders'],
                'revenue' => (int) $stats['revenue'],
                'ready_orders' => (int) $stats['ready_orders'],
                'kilos' => $kilos,
            ],
            'queue' => $queue,
            'recent' => $recent,
        ]);

    case 'reports':
        api_method('GET');
        api_roles($user, ['owner']);
        api_ok([
            'h' => api_report_period($pdo, 'h'),
            'm' => api_report_period($pdo, 'm'),
            'b' => api_report_period($pdo, 'b'),
        ]);

    default:
        api_error('Endpoint tidak ditemukan.', 404);
}
} catch (Throwable $exception) {
    error_log('I Wash API: ' . $exception->getMessage());
    api_error('Terjadi kesalahan server. Silakan coba kembali.', 500);
}

function customer_exists(PDO $pdo, int $id): bool
{
    $statement = $pdo->prepare('SELECT 1 FROM pelanggan WHERE id = ?');
    $statement->execute([$id]);
    return (bool) $statement->fetchColumn();
}

function service_exists(PDO $pdo, int $id): bool
{
    $statement = $pdo->prepare('SELECT 1 FROM layanan WHERE id = ?');
    $statement->execute([$id]);
    return (bool) $statement->fetchColumn();
}
