<?php
declare(strict_types=1);

/**
 * Helper formatting, sanitasi output XSS, URL, dan rendering view.
 */

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return BASE_URL !== '' ? BASE_URL . '/' : '/';
    }
    return (BASE_URL !== '' ? BASE_URL : '') . '/' . $clean;
}

function asset_url(string $path): string
{
    $clean = ltrim($path, '/');
    $full = APP_ROOT . '/' . $clean;
    $url = base_url($clean);
    return is_file($full) ? ($url . '?v=' . (string) filemtime($full)) : $url;
}

function redirect(string $path): never
{
    $url = str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')
        ? $path
        : base_url($path);
    header('Location: ' . $url);
    exit;
}

/**
 * @param array<string, mixed> $payload
 */
function json_response(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function format_rupiah(float|int|string|null $amount): string
{
    $num = (float) ($amount ?? 0);
    $prefix = $num < 0 ? '-Rp ' : 'Rp ';
    return $prefix . number_format(abs($num), 0, ',', '.');
}

function format_angka(float|int|string|null $number): string
{
    return number_format((float) ($number ?? 0), 0, ',', '.');
}

function format_tanggal(?string $date, bool $withTime = false): string
{
    if ($date === null || trim($date) === '') {
        return '-';
    }
    try {
        $dt = new DateTimeImmutable($date);
    } catch (Throwable) {
        return e($date);
    }

    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $m = (int) $dt->format('n');
    $formatted = $dt->format('d') . ' ' . ($bulan[$m] ?? $dt->format('M')) . ' ' . $dt->format('Y');
    if ($withTime) {
        $formatted .= ', ' . $dt->format('H:i');
    }
    return $formatted;
}

function status_peminjaman_meta(string $status): array
{
    return match ($status) {
        'menunggu' => ['label' => 'Menunggu', 'class' => 'badge-warning'],
        'disetujui' => ['label' => 'Disetujui', 'class' => 'badge-info'],
        'ditolak' => ['label' => 'Ditolak', 'class' => 'badge-danger'],
        'dikembalikan' => ['label' => 'Dikembalikan', 'class' => 'badge-success'],
        default => ['label' => ucfirst($status), 'class' => 'badge-neutral'],
    };
}

function kondisi_alat_meta(string $kondisi): array
{
    return match ($kondisi) {
        'baik' => ['label' => 'Baik', 'class' => 'badge-success'],
        'rusak ringan' => ['label' => 'Rusak Ringan', 'class' => 'badge-warning'],
        'rusak berat' => ['label' => 'Rusak Berat', 'class' => 'badge-danger'],
        default => ['label' => ucfirst($kondisi), 'class' => 'badge-neutral'],
    };
}

function status_unit_meta(string $status): array
{
    return match ($status) {
        'tersedia' => ['label' => 'Tersedia', 'class' => 'badge-success'],
        'dipinjam' => ['label' => 'Dipinjam', 'class' => 'badge-info'],
        'rusak' => ['label' => 'Rusak', 'class' => 'badge-warning'],
        'tidak aktif' => ['label' => 'Tidak Aktif', 'class' => 'badge-neutral'],
        default => ['label' => ucfirst($status), 'class' => 'badge-neutral'],
    };
}

function role_meta(string $role): array
{
    return match ($role) {
        'admin' => ['label' => 'Admin', 'class' => 'badge-primary'],
        'petugas' => ['label' => 'Petugas', 'class' => 'badge-info'],
        'peminjam' => ['label' => 'Peminjam', 'class' => 'badge-neutral'],
        default => ['label' => ucfirst($role), 'class' => 'badge-neutral'],
    };
}

function ketersediaan_alat_meta(int $stokTersedia, int $sedangDipinjam): array
{
    if ($stokTersedia <= 0) {
        return [
            'label' => $sedangDipinjam > 0 ? 'Dipinjam Semua' : 'Stok Habis',
            'class' => 'badge-danger',
        ];
    }
    if ($stokTersedia <= LOW_STOCK_THRESHOLD) {
        return ['label' => 'Stok Menipis', 'class' => 'badge-warning'];
    }
    return ['label' => 'Tersedia', 'class' => 'badge-success'];
}

function current_query_with(array $overrides): string
{
    $params = $_GET;
    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    $qs = http_build_query($params);
    return $qs !== '' ? '?' . $qs : '';
}

/**
 * Merender view PHP di dalam folder views/.
 *
 * @param array<string, mixed> $viewData
 */
function render_view(string $viewName, array $viewData = []): void
{
    $viewFile = APP_ROOT . '/views/' . ltrim($viewName, '/') . '.php';
    if (!is_file($viewFile)) {
        throw new RuntimeException("View '{$viewName}' tidak ditemukan.");
    }
    extract($viewData, EXTR_SKIP);
    require $viewFile;
}

/**
 * Merender layout Admin beserta konten view-nya.
 *
 * @param array<string, mixed> $viewData
 */
function render_admin_layout(string $contentView, array $viewData = []): void
{
    $viewData['contentView'] = $contentView;
    render_view('layouts/admin', $viewData);
}

/**
 * Merender layout portal untuk role Petugas dan Peminjam tanpa mengekspos menu Admin.
 *
 * @param array<string, mixed> $viewData
 */
function render_portal_layout(string $role, string $contentView, array $viewData = []): void
{
    $viewData['portalRole'] = $role;
    $viewData['contentView'] = $contentView;
    render_view('layouts/portal', $viewData);
}
