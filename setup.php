<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
session_start();

$message = '';
$error = '';
$adminKasirExists = false;

try {
    $pdo = iwash_pdo(false);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . IWASH_DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $schema = file_get_contents(__DIR__ . '/database.sql');
    if ($schema === false) {
        throw new RuntimeException('File database.sql tidak dapat dibaca.');
    }

    $statements = preg_split('/;\s*(?:\r?\n|$)/', $schema);
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }

    $pdo->exec('USE `' . IWASH_DB_NAME . '`');
    $adminKasirExists = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin_kasir'")->fetchColumn() > 0;

    if (empty($_SESSION['setup_csrf'])) {
        $_SESSION['setup_csrf'] = bin2hex(random_bytes(32));
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        if ($adminKasirExists) {
            throw new RuntimeException('Akun Admin/Kasir sudah dibuat. Pengaturan awal telah selesai.');
        }
        if (!hash_equals($_SESSION['setup_csrf'], $_POST['csrf'] ?? '')) {
            throw new RuntimeException('Sesi pengaturan tidak valid. Muat ulang halaman.');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Nama dan email yang valid wajib diisi.');
        }
        if (strlen($password) < 12) {
            throw new RuntimeException('Kata sandi Admin/Kasir harus terdiri dari minimal 12 karakter.');
        }

        $insert = $pdo->prepare(
            'INSERT INTO users (nama, email, password, role, aktif) VALUES (?, ?, ?, ?, 1)'
        );
        $insert->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'admin_kasir']);
        $adminKasirExists = true;
        $message = 'Akun Admin/Kasir berhasil dibuat. Silakan masuk menggunakan akun tersebut.';
    }
} catch (Throwable $exception) {
    error_log('I Wash setup: ' . $exception->getMessage());
    $error = $exception->getMessage();
}

function setup_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>I Wash · Pengaturan database</title>
<style>
body{font-family:Arial,sans-serif;background:#f1f5f5;color:#14313f;margin:0;padding:40px 16px}
main{max-width:480px;margin:auto;background:#fff;border:1px solid #e3eaec;border-radius:12px;padding:28px}
h1{font-size:22px;margin:0 0 8px}p{line-height:1.55;color:#526b77}
label{display:block;font-weight:bold;font-size:13px;margin:18px 0 6px}
input{width:100%;height:40px;padding:0 10px;border:1px solid #cbd6da;border-radius:6px;box-sizing:border-box}
button{margin-top:20px;background:#14313f;color:#fff;border:0;border-radius:6px;height:42px;padding:0 16px;font-weight:bold;cursor:pointer}
.message{padding:12px;background:#e6edf1;border-radius:6px}.error{padding:12px;background:#fbe9e7;color:#9e342b;border-radius:6px}
a{color:#14313f;font-weight:bold}
</style>
</head>
<body>
<main>
  <h1>Pengaturan database I Wash</h1>
  <p>Pengaturan ini menyiapkan database MySQL <code><?= setup_escape(IWASH_DB_NAME) ?></code> dan mempertahankan data yang sudah ada.</p>
  <?php if ($error !== ''): ?><p class="error"><?= setup_escape($error) ?></p><?php endif; ?>
  <?php if ($message !== ''): ?><p class="message"><?= setup_escape($message) ?></p><?php endif; ?>
  <?php if (!$adminKasirExists): ?>
    <p>Buat akun Admin/Kasir pertama. Gunakan kata sandi minimal 12 karakter.</p>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= setup_escape($_SESSION['setup_csrf'] ?? '') ?>">
      <label for="name">Nama Admin/Kasir</label>
      <input id="name" name="name" required maxlength="100">
      <label for="email">Email</label>
      <input id="email" name="email" type="email" required maxlength="150">
      <label for="password">Kata sandi</label>
      <input id="password" name="password" type="password" required minlength="12" autocomplete="new-password">
      <button type="submit">Simpan akun</button>
    </form>
  <?php else: ?>
    <p class="message">Skema database siap dan akun Admin/Kasir sudah tersedia.</p>
  <?php endif; ?>
  <p><a href="login.html">Buka halaman login</a></p>
</main>
</body>
</html>
