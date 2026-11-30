<?php
declare(strict_types=1);

/**
 * Utilitas CLI Setup & Reset Password Admin yang aman menggunakan password_hash().
 *
 * Penggunaan:
 *   php scripts/setup_admin.php
 *   php scripts/setup_admin.php --unlock
 *   php scripts/setup_admin.php --username=admin --password=PasswordKuat123 --name="Administrator"
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script ini hanya dapat dijalankan melalui CLI.');
}

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../services/LogService.php';
require_once __DIR__ . '/../controllers/AuthController.php';

$options = getopt('', ['username::', 'password::', 'name::', 'unlock']);

if (isset($options['unlock'])) {
    if (!is_dir(STORAGE_PATH)) {
        mkdir(STORAGE_PATH, 0755, true);
    }
    file_put_contents(STORAGE_PATH . DIRECTORY_SEPARATOR . 'setup_reset.flag', date('c') . PHP_EOL, LOCK_EX);
    echo "Mode Setup/Reset web dibuka sementara untuk localhost.\n";
    echo "Buka: http://localhost/peminjaman_alat/setup_admin.php\n";
    exit(0);
}

$username = isset($options['username']) ? trim((string) $options['username']) : '';
$password = isset($options['password']) ? (string) $options['password'] : '';
$name = isset($options['name']) ? trim((string) $options['name']) : '';

if ($username === '') {
    echo "=== SETUP AKUN ADMIN SIMPATI ===\n";
    echo "Username admin [admin]: ";
    $input = trim((string) fgets(STDIN));
    $username = $input !== '' ? $input : 'admin';
}

if ($password === '') {
    echo "Masukkan password baru (minimal 8 karakter): ";
    $password = rtrim((string) fgets(STDIN), "\r\n");
}

if (mb_strlen($password, 'UTF-8') < 8) {
    fwrite(STDERR, "ERROR: Password minimal 8 karakter.\n");
    exit(1);
}

$pdo = Database::getConnection();
$stmt = $pdo->prepare('SELECT id_user, role FROM users WHERE username = ? LIMIT 1');
$stmt->execute([$username]);
$existing = $stmt->fetch();

if ($existing) {
    if ($existing['role'] !== 'admin') {
        fwrite(STDERR, "ERROR: Username '{$username}' terdaftar bukan sebagai admin (role: {$existing['role']}).\n");
        exit(1);
    }
    $upd = $pdo->prepare("UPDATE users SET password = ?, status = 'aktif' WHERE id_user = ?");
    $upd->execute([password_hash($password, PASSWORD_DEFAULT), (int) $existing['id_user']]);
    LogService::record((int) $existing['id_user'], 'SETUP ADMIN CLI', 'Password admin diperbarui via CLI setup_admin.php');
    echo "BERHASIL: Password akun admin '{$username}' telah diperbarui dengan password_hash().\n";
} else {
    $finalName = $name !== '' ? $name : 'Administrator';
    $newId = UserModel::create([
        'nama_lengkap' => $finalName,
        'username' => $username,
        'password' => $password,
        'role' => 'admin',
        'no_telp' => null,
        'status' => 'aktif',
    ]);
    LogService::record($newId, 'SETUP ADMIN CLI', 'Akun admin baru dibuat via CLI setup_admin.php');
    echo "BERHASIL: Akun admin baru '{$username}' dibuat (ID {$newId}).\n";
}

@unlink(STORAGE_PATH . DIRECTORY_SEPARATOR . 'setup_token.txt');
@unlink(STORAGE_PATH . DIRECTORY_SEPARATOR . 'setup_reset.flag');
exit(0);
