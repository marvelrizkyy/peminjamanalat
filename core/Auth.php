<?php
declare(strict_types=1);

/**
 * Manajemen otentikasi, sesi PHP aman, verifikasi password, dan RBAC.
 */
final class Auth
{
    public const ROLE_ADMIN = 'admin';
    public const ROLE_PETUGAS = 'petugas';
    public const ROLE_PEMINJAM = 'peminjam';

    public static function startSecureSession(): void
    {
        if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_name('SIMPATISESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => BASE_URL !== '' ? BASE_URL . '/' : '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_start();
    }

    public static function check(): bool
    {
        return !empty($_SESSION['user']['id_user']);
    }

    /**
     * Mengambil data pengguna yang sedang login (disegarkan secara ringan jika perlu).
     *
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        return self::check() ? $_SESSION['user'] : null;
    }

    public static function id(): ?int
    {
        return self::check() ? (int) $_SESSION['user']['id_user'] : null;
    }

    public static function role(): ?string
    {
        return self::check() ? (string) $_SESSION['user']['role'] : null;
    }

    /**
     * Melakukan verifikasi login menggunakan password_verify() dan memeriksa status aktif.
     *
     * @return array{ok: bool, message: string, needs_setup?: bool}
     */
    public static function attempt(string $username, string $password): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id_user, nama_lengkap, username, password, role, no_telp, status
             FROM users
             WHERE username = :username
             LIMIT 1'
        );
        $stmt->execute(['username' => trim($username)]);
        $user = $stmt->fetch();

        if (!$user) {
            return ['ok' => false, 'message' => 'Username atau password tidak sesuai.'];
        }

        // Pastikan hash menggunakan password_hash() standar PHP (bukan teks biasa atau hash mentah)
        $hashInfo = password_get_info((string) $user['password']);
        if ($hashInfo['algo'] === null || $hashInfo['algoName'] === 'unknown') {
            if ($user['role'] === self::ROLE_ADMIN) {
                return [
                    'ok' => false,
                    'needs_setup' => true,
                    'message' => 'Akun Admin bawaan belum memakai hash password_hash() PHP. Jalankan prosedur Setup Admin untuk mengatur password yang aman.',
                ];
            }
            return ['ok' => false, 'message' => 'Kredensial akun belum diaktivasi dengan format keamanan terbaru. Hubungi Administrator.'];
        }

        if (!password_verify($password, (string) $user['password'])) {
            return ['ok' => false, 'message' => 'Username atau password tidak sesuai.'];
        }

        if ($user['status'] !== 'aktif') {
            return ['ok' => false, 'message' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Administrator.'];
        }

        // Rehash otomatis jika parameter algoritma PHP diperbarui
        if (password_needs_rehash((string) $user['password'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $upd = $pdo->prepare('UPDATE users SET password = :pwd WHERE id_user = :id');
            $upd->execute(['pwd' => $newHash, 'id' => (int) $user['id_user']]);
        }

        self::loginUser($user);
        LogService::record((int) $user['id_user'], 'LOGIN', 'Pengguna berhasil masuk ke sistem (' . $user['role'] . ')');

        return ['ok' => true, 'message' => 'Berhasil masuk.'];
    }

    /**
     * Menyimpan sesi pengguna dan meregenerasi session ID untuk mencegah session fixation.
     *
     * @param array<string, mixed> $user
     */
    public static function loginUser(array $user): void
    {
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION['user'] = [
            'id_user' => (int) $user['id_user'],
            'nama_lengkap' => (string) $user['nama_lengkap'],
            'username' => (string) $user['username'],
            'role' => (string) $user['role'],
            'no_telp' => $user['no_telp'] !== null ? (string) $user['no_telp'] : null,
            'status' => (string) $user['status'],
        ];
        $_SESSION['_last_auth_refresh'] = time();
    }

    /**
     * Menyinkronkan data sesi dengan state terbaru di database (mis. jika role/status diubah).
     */
    public static function refreshFromDatabase(): bool
    {
        if (!self::check()) {
            return false;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id_user, nama_lengkap, username, role, no_telp, status
             FROM users
             WHERE id_user = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => self::id()]);
        $user = $stmt->fetch();

        if (!$user || $user['status'] !== 'aktif') {
            self::logout(false);
            return false;
        }

        $_SESSION['user'] = [
            'id_user' => (int) $user['id_user'],
            'nama_lengkap' => (string) $user['nama_lengkap'],
            'username' => (string) $user['username'],
            'role' => (string) $user['role'],
            'no_telp' => $user['no_telp'] !== null ? (string) $user['no_telp'] : null,
            'status' => (string) $user['status'],
        ];
        return true;
    }

    public static function logout(bool $writeLog = true): void
    {
        $userId = self::id();
        if ($writeLog && $userId !== null) {
            try {
                LogService::record($userId, 'LOGOUT', 'Pengguna keluar dari sistem');
            } catch (Throwable $e) {
                error_log('Failed to log logout: ' . $e->getMessage());
            }
        }

        $_SESSION = [];

        if (PHP_SAPI !== 'cli' && ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /**
     * Memeriksa apakah sudah terdapat minimal satu akun admin aktif dengan password_hash() valid.
     */
    public static function hasConfiguredAdmin(): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT password FROM users WHERE role = 'admin' AND status = 'aktif'");
        $rows = $stmt->fetchAll();
        foreach ($rows as $row) {
            $info = password_get_info((string) $row['password']);
            if ($info['algo'] !== null && $info['algoName'] !== 'unknown') {
                return true;
            }
        }
        return false;
    }

    public static function homePathForRole(string $role): string
    {
        return match ($role) {
            self::ROLE_ADMIN => base_url('admin/dashboard.php'),
            self::ROLE_PETUGAS => base_url('petugas/index.php'),
            self::ROLE_PEMINJAM => base_url('peminjam/index.php'),
            default => base_url('login.php'),
        };
    }
}
