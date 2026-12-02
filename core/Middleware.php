<?php
declare(strict_types=1);

/**
 * Middleware pemeriksaan otentikasi dan otorisasi berbasis role (RBAC).
 */
final class Middleware
{
    public static function requireAuth(bool $json = false): void
    {
        if (!Auth::check() || !Auth::refreshFromDatabase()) {
            if ($json) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'message' => 'Sesi telah berakhir. Silakan login kembali.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            Flash::add('warning', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
            header('Location: ' . base_url('login.php'));
            exit;
        }
    }

    /**
     * Membatasi akses hanya untuk role tertentu.
     * Menyiapkan arsitektur agar halaman petugas & peminjam dapat dilindungi dengan cara yang sama.
     *
     * @param array<int, string> $allowedRoles
     */
    public static function requireRole(array $allowedRoles, bool $json = false): void
    {
        self::requireAuth($json);

        $role = Auth::role();
        if ($role === null || !in_array($role, $allowedRoles, true)) {
            if ($json) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'message' => 'Anda tidak memiliki hak akses untuk fitur ini.'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            http_response_code(403);
            self::renderForbidden($role ?? 'tamu', $allowedRoles);
            exit;
        }
    }

    public static function guestOnly(): void
    {
        if (Auth::check() && Auth::refreshFromDatabase()) {
            header('Location: ' . Auth::homePathForRole((string) Auth::role()));
            exit;
        }
    }

    /**
     * @param array<int, string> $allowedRoles
     */
    private static function renderForbidden(string $currentRole, array $allowedRoles): void
    {
        $targetHome = Auth::homePathForRole($currentRole);
        $allowedText = e(implode(', ', $allowedRoles));
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<meta name="color-scheme" content="light"><title>Akses Ditolak (403) | ' . e(APP_SHORT_NAME) . '</title>'
            . '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
            . '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">'
            . '<link rel="stylesheet" href="' . e(asset_url('assets/css/app.css')) . '"></head>'
            . '<body class="auth-body"><main class="auth-shell"><section class="auth-card">'
            . '<div class="auth-card-inner" style="text-align:center;">'
            . '<div class="brand-mark" style="margin:0 auto 1rem;background:#FDECEC;color:#A83535;box-shadow:none;" aria-hidden="true">'
            . '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></div>'
            . '<p class="badge badge-danger" style="margin-inline:auto;">403 &bull; Akses Ditolak</p>'
            . '<h1 style="margin-block:0.75rem 0.5rem;">Halaman Tidak Dapat Diakses</h1>'
            . '<p class="text-muted">Peran akun Anda (<strong>' . e($currentRole) . '</strong>) tidak diizinkan membuka area ini (khusus: ' . $allowedText . ').</p>'
            . '<div style="margin-top:1.5rem;display:flex;gap:0.75rem;justify-content:center;flex-wrap:wrap;">'
            . '<a class="btn btn-primary" href="' . e($targetHome) . '">Kembali ke Beranda</a>'
            . '<form method="POST" action="' . e(base_url('logout.php')) . '">' . Csrf::field()
            . '<button type="submit" class="btn btn-outline">Logout</button></form>'
            . '</div></div></section></main></body></html>';
    }
}
