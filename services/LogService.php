<?php
declare(strict_types=1);

/**
 * Mencatat aktivitas administratif ke tabel log_aktivitas.
 * Catatan: perubahan status peminjaman dan pengajuan sudah dicatat otomatis oleh trigger DB.
 */
final class LogService
{
    public static function record(?int $idUser, string $aktivitas, ?string $keterangan = null): void
    {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare(
                'INSERT INTO log_aktivitas (id_user, aktivitas, keterangan)
                 VALUES (:id_user, :aktivitas, :keterangan)'
            );
            $stmt->execute([
                'id_user' => $idUser,
                'aktivitas' => mb_substr(trim($aktivitas), 0, 100, 'UTF-8'),
                'keterangan' => $keterangan,
            ]);
        } catch (Throwable $e) {
            error_log('LogService::record error: ' . $e->getMessage());
        }
    }
}
