<?php
declare(strict_types=1);

final class BackupRestoreController
{
    private const MAX_UPLOAD_BYTES = 35 * 1024 * 1024;

    public static function handleRequest(): void
    {
        $downloadName = trim((string) ($_GET['download_safety'] ?? ''));
        if ($downloadName !== '') {
            self::downloadSafetyBackup($downloadName);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::requireValidRequest();
            $action = (string) ($_POST['action'] ?? '');

            if ($action === 'download_backup') {
                self::downloadBackup();
            } elseif ($action === 'restore_merge') {
                self::restoreUpload();
            } else {
                Flash::add('error', 'Tindakan backup tidak dikenali.');
                redirect('admin/backup_restore.php');
            }
        }

        $safetyBackupName = trim((string) ($_GET['safety_backup'] ?? ''));
        $safetyBackupPath = $safetyBackupName !== ''
            ? BackupRestoreService::getPreRestoreBackupPath($safetyBackupName)
            : null;

        render_admin_layout('admin/backup_restore', [
            'pageTitle' => 'Backup & Restore',
            'activeMenu' => 'backup_restore',
            'breadcrumbs' => [['label' => 'Backup & Restore']],
            'safetyBackupName' => $safetyBackupPath !== null ? $safetyBackupName : null,
        ]);
    }

    private static function downloadBackup(): void
    {
        try {
            $content = BackupRestoreService::createBackupJson();
            LogService::record(Auth::id(), 'BACKUP DATABASE', 'Mengunduh backup database SIMPATI.');
            self::sendJsonDownload($content, 'SIMPATI_backup_' . date('Ymd_His') . '.json');
        } catch (Throwable $exception) {
            self::reportFailure($exception);
            Flash::add('error', 'Backup gagal dibuat. Periksa log aplikasi dan koneksi database.');
            redirect('admin/backup_restore.php');
        }
    }

    private static function restoreUpload(): void
    {
        $safetyBackupName = null;
        try {
            if (($_POST['confirm_restore'] ?? '') !== '1') {
                throw new RuntimeException('Konfirmasi restore wajib dicentang.');
            }

            $uploadPath = self::validatedUploadPath();
            $safetyBackupName = BackupRestoreService::savePreRestoreBackup();
            $result = BackupRestoreService::restoreMerge($uploadPath);
            LogService::record(
                Auth::id(),
                'RESTORE DATABASE',
                "Restore merge selesai: {$result['inserted']} baris ditambahkan, {$result['skipped']} duplikat dilewati."
            );
            Flash::add(
                'success',
                "Restore selesai: {$result['inserted']} baris ditambahkan dan {$result['skipped']} baris duplikat dilewati."
            );
        } catch (Throwable $exception) {
            self::reportFailure($exception);
            $message = $exception instanceof PDOException
                ? 'Restore gagal karena database menolak data. Tidak ada perubahan yang disimpan.'
                : $exception->getMessage();
            Flash::add('error', $message);
        }

        $query = is_string($safetyBackupName) && $safetyBackupName !== ''
            ? '?safety_backup=' . rawurlencode((string) $safetyBackupName)
            : '';
        redirect('admin/backup_restore.php' . $query);
    }

    private static function validatedUploadPath(): string
    {
        $upload = $_FILES['backup_file'] ?? null;
        if (!is_array($upload) || !isset($upload['error'], $upload['tmp_name'], $upload['name'], $upload['size'])) {
            throw new RuntimeException('Pilih file backup SIMPATI untuk dipulihkan.');
        }

        if ((int) $upload['error'] !== UPLOAD_ERR_OK) {
            $message = match ((int) $upload['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas upload server.',
                UPLOAD_ERR_PARTIAL => 'File backup hanya terunggah sebagian. Silakan coba lagi.',
                UPLOAD_ERR_NO_FILE => 'Pilih file backup SIMPATI untuk dipulihkan.',
                default => 'File backup gagal diunggah.',
            };
            throw new RuntimeException($message);
        }

        if ((int) $upload['size'] < 1 || (int) $upload['size'] > self::MAX_UPLOAD_BYTES) {
            throw new RuntimeException('Ukuran file backup harus antara 1 byte dan 35 MB.');
        }
        if (strtolower(pathinfo((string) $upload['name'], PATHINFO_EXTENSION)) !== 'json') {
            throw new RuntimeException('Gunakan file backup SIMPATI berformat JSON.');
        }
        if (!is_uploaded_file((string) $upload['tmp_name'])) {
            throw new RuntimeException('File unggahan tidak valid. Silakan pilih ulang file backup.');
        }

        return (string) $upload['tmp_name'];
    }

    private static function downloadSafetyBackup(string $filename): void
    {
        $path = BackupRestoreService::getPreRestoreBackupPath($filename);
        if ($path === null) {
            Flash::add('error', 'Backup otomatis tidak ditemukan.');
            redirect('admin/backup_restore.php');
        }

        $content = file_get_contents($path);
        if ($content === false) {
            Flash::add('error', 'Backup otomatis tidak dapat dibaca.');
            redirect('admin/backup_restore.php');
        }

        self::sendJsonDownload($content, $filename);
    }

    private static function sendJsonDownload(string $content, string $filename): never
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($content));
        header('Cache-Control: private, no-store, max-age=0');
        header('X-Content-Type-Options: nosniff');
        echo $content;
        exit;
    }

    private static function reportFailure(Throwable $exception): void
    {
        error_log('BackupRestoreController: ' . $exception->getMessage());
    }
}
