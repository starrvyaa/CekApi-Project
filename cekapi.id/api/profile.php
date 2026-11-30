<?php
/**
 * POST /api/profile.php - perbarui profil admin (nama, email, dan opsional password)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Metode tidak didukung'], 405);
}

require_login_api();
csrf_require_api();

$in          = read_json_body();
$name        = trim((string) ($in['name'] ?? ''));
$email       = trim((string) ($in['email'] ?? ''));
$currentPass = (string) ($in['current_password'] ?? '');
$newPass     = (string) ($in['new_password'] ?? '');
$confirmPass = (string) ($in['confirm_password'] ?? '');

if ($name === '' || strlen($name) < 2) {
    json_response(['ok' => false, 'error' => 'Nama minimal 2 karakter.'], 422);
}
if (strlen($name) > 100) {
    json_response(['ok' => false, 'error' => 'Nama maksimal 100 karakter.'], 422);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['ok' => false, 'error' => 'Format email tidak valid.'], 422);
}

$adminId = (int) ($_SESSION['admin_id'] ?? 0);
if ($adminId <= 0) {
    json_response(['ok' => false, 'error' => 'Sesi admin tidak valid.'], 401);
}

try {
    $pdo = db();

    $st = $pdo->prepare(
        "SELECT id_user, name, email, password
         FROM `user`
         WHERE id_user = ? AND role = 'Admin'
         LIMIT 1"
    );
    $st->execute([$adminId]);
    $admin = $st->fetch();

    if (!$admin) {
        json_response(['ok' => false, 'error' => 'Akun admin tidak ditemukan.'], 404);
    }

    // Pastikan email belum dipakai akun lain
    $dup = $pdo->prepare('SELECT id_user FROM `user` WHERE email = ? AND id_user <> ? LIMIT 1');
    $dup->execute([$email, $adminId]);
    if ($dup->fetch()) {
        json_response(['ok' => false, 'error' => 'Email sudah digunakan akun lain.'], 422);
    }

    if ($newPass !== '' || $confirmPass !== '') {
        if ($currentPass === '' || !password_verify($currentPass, (string) $admin['password'])) {
            json_response(['ok' => false, 'error' => 'Password saat ini tidak sesuai.'], 422);
        }
        if (strlen($newPass) < 6) {
            json_response(['ok' => false, 'error' => 'Password baru minimal 6 karakter.'], 422);
        }
        if ($newPass !== $confirmPass) {
            json_response(['ok' => false, 'error' => 'Konfirmasi password baru tidak cocok.'], 422);
        }

        $hash = password_hash($newPass, PASSWORD_DEFAULT);
        $upd  = $pdo->prepare('UPDATE `user` SET name = ?, email = ?, password = ? WHERE id_user = ?');
        $upd->execute([$name, $email, $hash, $adminId]);
    } else {
        $upd = $pdo->prepare('UPDATE `user` SET name = ?, email = ? WHERE id_user = ?');
        $upd->execute([$name, $email, $adminId]);
    }

    $_SESSION['admin_nama']  = $name;
    $_SESSION['admin_email'] = $email;

    $initial = function_exists('mb_strtoupper')
        ? mb_strtoupper(mb_substr($name, 0, 1))
        : strtoupper(substr($name, 0, 1));

    json_response([
        'ok'    => true,
        'admin' => [
            'nama'    => $name,
            'email'   => $email,
            'initial' => $initial,
        ],
    ]);
} catch (Throwable $e) {
    error_log('[cekapi] profile.php: ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'Gagal menyimpan profil admin.'], 500);
}
