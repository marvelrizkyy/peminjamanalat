<?php
declare(strict_types=1);

/**
 * Wrapper koneksi PDO singleton untuk MySQL/MariaDB.
 */
final class Database
{
    private static ?PDO $instance = null;

    private function __construct()
    {
    }

    public static function getConnection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $config = require APP_ROOT . '/config/database.php';
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['dbname'],
            $config['charset']
        );

        try {
            $pdo = new PDO($dsn, $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_general_ci, time_zone = '+07:00'",
            ]);
        } catch (PDOException $e) {
            error_log('Database connection error: ' . $e->getMessage());
            throw new RuntimeException('Koneksi ke database gagal. Pastikan layanan MySQL XAMPP aktif dan konfigurasi database benar.');
        }

        self::$instance = $pdo;
        return self::$instance;
    }

    /**
     * Mengekstrak pesan error bisnis yang ramah dari exception SQLSTATE '45000' atau constraint DB.
     */
    public static function friendlyError(Throwable $e, string $fallback = 'Terjadi kesalahan saat memproses data di database.'): string
    {
        if ($e instanceof PDOException) {
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
            $driverCode = (int) ($e->errorInfo[1] ?? 0);
            $driverMessage = (string) ($e->errorInfo[2] ?? $e->getMessage());

            // Custom SIGNAL SQLSTATE '45000' dari stored procedure / trigger (MariaDB code 1644)
            if ($sqlState === '45000' || $driverCode === 1644) {
                $clean = preg_replace('/^.*?1644\s*/', '', $driverMessage);
                return trim((string) $clean) !== '' ? trim((string) $clean) : $fallback;
            }

            // Duplicate entry (1062)
            if ($driverCode === 1062) {
                if (stripos($driverMessage, 'username') !== false) {
                    return 'Username sudah digunakan oleh pengguna lain.';
                }
                if (stripos($driverMessage, 'kode_alat') !== false) {
                    return 'Kode alat sudah terdaftar. Gunakan kode alat yang berbeda.';
                }
                if (stripos($driverMessage, 'barcode') !== false) {
                    return 'Barcode alat sudah terdaftar pada alat lain.';
                }
                if (stripos($driverMessage, 'nama_kategori') !== false) {
                    return 'Nama kategori sudah terdaftar.';
                }
                if (stripos($driverMessage, 'id_peminjaman') !== false) {
                    return 'Transaksi peminjaman ini sudah pernah diproses pengembaliannya.';
                }
                return 'Data duplikat terdeteksi. Pastikan nilai unik belum terdaftar.';
            }

            // Foreign key constraint fails (1451 = delete/update parent, 1452 = invalid child ref)
            if ($driverCode === 1451) {
                return 'Data tidak dapat dihapus karena masih digunakan dalam transaksi atau data terkait.';
            }
            if ($driverCode === 1452) {
                return 'Referensi data terkait tidak ditemukan atau tidak valid.';
            }

            // CHECK constraint failed (4025 in MariaDB)
            if ($driverCode === 4025) {
                if (stripos($driverMessage, 'chk_pinjam_jumlah') !== false) {
                    return 'Jumlah peminjaman harus lebih dari 0.';
                }
                if (stripos($driverMessage, 'chk_pinjam_tanggal') !== false) {
                    return 'Tanggal kembali rencana tidak boleh lebih awal dari tanggal pinjam.';
                }
                return 'Input melanggar batasan aturan data.';
            }
        }

        error_log('Unhandled database error: ' . $e->getMessage());
        return $fallback;
    }
}
