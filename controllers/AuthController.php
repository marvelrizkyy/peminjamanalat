<?php
declare(strict_types=1);

/**
 * Controller otentikasi: Login, Logout, dan Setup Admin aman.
 */
final class AuthController
{
    public static function handleLogin(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        Csrf::requireValidRequest();

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            Flash::add('error', 'Username dan password wajib diisi.');
            redirect('login.php');
        }

        $result = Auth::attempt($username, $password);
        if (!$result['ok']) {
            Flash::add('error', $result['message']);
            redirect('login.php');
        }

        Flash::add('success', 'Selamat datang kembali, ' . (Auth::user()['nama_lengkap'] ?? 'Admin') . '.');
        redirect(Auth::homePathForRole((string) Auth::role()));
    }

    public static function handleLogout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(Auth::check() ? Auth::homePathForRole((string) Auth::role()) : 'login.php');
        }

        Csrf::requireValidRequest();
        Auth::logout(true);
        Auth::startSecureSession();
        Flash::add('success', 'Anda telah keluar dari sistem dengan aman.');
        redirect('login.php');
    }

    /**
     * Memeriksa apakah halaman Setup Admin boleh diakses (hanya loopback + belum ada admin valid atau di-unlock CLI).
     */
    public static function isSetupAllowed(): array
    {
        $remoteAddr = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $isLocal = in_array($remoteAddr, ['127.0.0.1', '::1', 'localhost'], true);
        if (!$isLocal) {
            return ['allowed' => false, 'reason' => 'Setup Admin hanya dapat diakses dari host lokal (localhost / 127.0.0.1).'];
        }

        $resetFlag = STORAGE_PATH . DIRECTORY_SEPARATOR . 'setup_reset.flag';
        $hasAdmin = Auth::hasConfiguredAdmin();
        $isUnlockedForReset = is_file($resetFlag);

        if ($hasAdmin && !$isUnlockedForReset) {
            return [
                'allowed' => false,
                'reason' => 'Akun Admin sudah terkonfigurasi dengan password_hash(). Untuk reset darurat, jalankan: php scripts/setup_admin.php --unlock',
            ];
        }

        return ['allowed' => true, 'is_reset' => $isUnlockedForReset];
    }

    public static function handleSetupAdmin(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        Csrf::requireValidRequest();

        $access = self::isSetupAllowed();
        if (!$access['allowed']) {
            Flash::add('error', $access['reason']);
            redirect('login.php');
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $v = new Validator();
        $v->required('username', $username, 'Username')->username('username', $username);
        $v->required('password', $password, 'Password')->lengthBetween('password', $password, 6, 72, 'Password');

        if (!$v->passes()) {
            Flash::add('error', (string) $v->firstError());
            redirect('setup_admin.php');
        }

        $pdo = Database::getConnection();
        $hash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare('SELECT id_user, role FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            $existing = $stmt->fetch();

            if ($existing) {
                if ($existing['role'] !== Auth::ROLE_ADMIN) {
                    Flash::add('error', "Username '{$username}' sudah terdaftar dengan role {$existing['role']}. Gunakan username lain.");
                    redirect('setup_admin.php');
                }
                $upd = $pdo->prepare("UPDATE users SET password = ?, status = 'aktif' WHERE id_user = ?");
                $upd->execute([$hash, (int) $existing['id_user']]);
                LogService::record((int) $existing['id_user'], 'SETUP ADMIN', 'Password admin dikonfigurasi via Setup Admin');
            } else {
                $namaDefault = strtolower($username) === 'admin' ? 'Administrator' : ucfirst($username);
                $newId = UserModel::create([
                    'nama_lengkap' => $namaDefault,
                    'username' => $username,
                    'password' => $password,
                    'role' => Auth::ROLE_ADMIN,
                    'no_telp' => null,
                    'status' => 'aktif',
                ]);
                LogService::record($newId, 'SETUP ADMIN', 'Akun admin baru dibuat melalui Setup Admin');
            }

            $resetFlag = STORAGE_PATH . DIRECTORY_SEPARATOR . 'setup_reset.flag';
            if (is_file($resetFlag)) {
                @unlink($resetFlag);
            }

            Flash::add('success', "Akun Admin '{$username}' siap digunakan. Silakan login.");
            redirect('login.php');
        } catch (Throwable $e) {
            Flash::add('error', Database::friendlyError($e, 'Gagal menyimpan akun Admin.'));
            redirect('setup_admin.php');
        }
    }
}
