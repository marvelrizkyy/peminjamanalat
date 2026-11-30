<?php
declare(strict_types=1);

/**
 * Model agregasi data nyata untuk Dashboard Admin.
 */
final class DashboardModel
{
    public static function getSummaryCounts(): array
    {
        $pdo = Database::getConnection();

        $users = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $kategori = (int) $pdo->query('SELECT COUNT(*) FROM kategori')->fetchColumn();
        $pengembalian = (int) $pdo->query('SELECT COUNT(*) FROM pengembalian')->fetchColumn();
        $totalDenda = (float) $pdo->query('SELECT COALESCE(SUM(denda), 0) FROM pengembalian')->fetchColumn();

        $alatStats = $pdo->query(
            'SELECT COUNT(*) AS total_jenis_alat,
                    COALESCE(SUM(stok_tersedia), 0) AS total_stok_tersedia,
                    COALESCE(SUM(sedang_dipinjam), 0) AS total_dipinjam,
                    COALESCE(SUM(unit_rusak), 0) AS total_rusak,
                    COALESCE(SUM(unit_nonaktif), 0) AS total_nonaktif,
                    COALESCE(SUM(total_aset), 0) AS total_aset,
                    SUM(CASE WHEN stok_tersedia <= ' . LOW_STOCK_THRESHOLD . ' THEN 1 ELSE 0 END) AS stok_menipis
             FROM v_inventaris_alat'
        )->fetch();

        $loanStats = $pdo->query(
            "SELECT COUNT(*) AS total_peminjaman,
                    SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) AS menunggu,
                    SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) AS disetujui,
                    SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) AS ditolak,
                    SUM(CASE WHEN status = 'dikembalikan' THEN 1 ELSE 0 END) AS dikembalikan
             FROM peminjaman"
        )->fetch();

        return [
            'total_pengguna' => $users,
            'total_alat' => (int) ($alatStats['total_jenis_alat'] ?? 0),
            'total_aset' => (int) ($alatStats['total_aset'] ?? 0),
            'total_stok_tersedia' => (int) ($alatStats['total_stok_tersedia'] ?? 0),
            'total_sedang_dipinjam' => (int) ($alatStats['total_dipinjam'] ?? 0),
            'total_unit_rusak' => (int) ($alatStats['total_rusak'] ?? 0),
            'total_unit_nonaktif' => (int) ($alatStats['total_nonaktif'] ?? 0),
            'total_kategori' => $kategori,
            'total_peminjaman' => (int) ($loanStats['total_peminjaman'] ?? 0),
            'peminjaman_menunggu' => (int) ($loanStats['menunggu'] ?? 0),
            'peminjaman_disetujui' => (int) ($loanStats['disetujui'] ?? 0),
            'peminjaman_ditolak' => (int) ($loanStats['ditolak'] ?? 0),
            'peminjaman_dikembalikan' => (int) ($loanStats['dikembalikan'] ?? 0),
            'total_pengembalian' => $pengembalian,
            'total_denda' => $totalDenda,
            'stok_menipis' => (int) ($alatStats['stok_menipis'] ?? 0),
        ];
    }

    /**
     * Grafik peminjaman & pengembalian berdasarkan periode (7d, 30d, 6m, 12m).
     */
    public static function getPeriodSeries(string $period = '7d'): array
    {
        $pdo = Database::getConnection();
        $today = new DateTimeImmutable('today');

        if ($period === '6m' || $period === '12m') {
            $months = $period === '6m' ? 6 : 12;
            $maxReturnDate = $pdo->query('SELECT MAX(tgl_kembali) FROM pengembalian')->fetchColumn();
            $anchor = $today;
            if (is_string($maxReturnDate) && $maxReturnDate > $today->format('Y-m-d')) {
                $anchor = new DateTimeImmutable($maxReturnDate);
            }
            $startMonth = $anchor->modify('first day of this month')->modify('-' . ($months - 1) . ' months');
            $startDate = $startMonth->format('Y-m-d');

            $stmtP = $pdo->prepare(
                "SELECT DATE_FORMAT(tgl_pinjam, '%Y-%m') AS bucket, COUNT(*) AS total
                 FROM peminjaman
                 WHERE tgl_pinjam >= ?
                 GROUP BY DATE_FORMAT(tgl_pinjam, '%Y-%m')"
            );
            $stmtP->execute([$startDate]);
            $pinjamMap = [];
            foreach ($stmtP->fetchAll() as $r) {
                $pinjamMap[$r['bucket']] = (int) $r['total'];
            }

            $stmtK = $pdo->prepare(
                "SELECT DATE_FORMAT(tgl_kembali, '%Y-%m') AS bucket, COUNT(*) AS total
                 FROM pengembalian
                 WHERE tgl_kembali >= ?
                 GROUP BY DATE_FORMAT(tgl_kembali, '%Y-%m')"
            );
            $stmtK->execute([$startDate]);
            $kembaliMap = [];
            foreach ($stmtK->fetchAll() as $r) {
                $kembaliMap[$r['bucket']] = (int) $r['total'];
            }

            $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            $labels = [];
            $peminjaman = [];
            $pengembalian = [];

            for ($i = 0; $i < $months; $i++) {
                $dt = $startMonth->modify("+{$i} months");
                $key = $dt->format('Y-m');
                $labels[] = ($bulan[(int) $dt->format('n')] ?? $dt->format('M')) . ' ' . $dt->format('y');
                $peminjaman[] = $pinjamMap[$key] ?? 0;
                $pengembalian[] = $kembaliMap[$key] ?? 0;
            }

            return [
                'period' => $period,
                'labels' => $labels,
                'peminjaman' => $peminjaman,
                'pengembalian' => $pengembalian,
            ];
        }

        $days = $period === '30d' ? 30 : 7;
        $startDay = $today->modify('-' . ($days - 1) . ' days');
        $startDate = $startDay->format('Y-m-d');

        $stmtP = $pdo->prepare(
            'SELECT tgl_pinjam AS bucket, COUNT(*) AS total
             FROM peminjaman
             WHERE tgl_pinjam >= ?
             GROUP BY tgl_pinjam'
        );
        $stmtP->execute([$startDate]);
        $pinjamMap = [];
        foreach ($stmtP->fetchAll() as $r) {
            $pinjamMap[$r['bucket']] = (int) $r['total'];
        }

        $stmtK = $pdo->prepare(
            'SELECT tgl_kembali AS bucket, COUNT(*) AS total
             FROM pengembalian
             WHERE tgl_kembali >= ?
             GROUP BY tgl_kembali'
        );
        $stmtK->execute([$startDate]);
        $kembaliMap = [];
        foreach ($stmtK->fetchAll() as $r) {
            $kembaliMap[$r['bucket']] = (int) $r['total'];
        }

        $labels = [];
        $peminjaman = [];
        $pengembalian = [];
        for ($i = 0; $i < $days; $i++) {
            $dt = $startDay->modify("+{$i} days");
            $key = $dt->format('Y-m-d');
            $labels[] = $dt->format('d/m');
            $peminjaman[] = $pinjamMap[$key] ?? 0;
            $pengembalian[] = $kembaliMap[$key] ?? 0;
        }

        return [
            'period' => $period === '30d' ? '30d' : '7d',
            'labels' => $labels,
            'peminjaman' => $peminjaman,
            'pengembalian' => $pengembalian,
        ];
    }

    public static function getStatusDistribution(): array
    {
        $pdo = Database::getConnection();
        $rows = $pdo->query('SELECT status, COUNT(*) AS total FROM peminjaman GROUP BY status')->fetchAll();
        $map = ['menunggu' => 0, 'disetujui' => 0, 'ditolak' => 0, 'dikembalikan' => 0];
        foreach ($rows as $r) {
            $map[$r['status']] = (int) $r['total'];
        }
        return $map;
    }

    public static function getConditionSummary(): array
    {
        $pdo = Database::getConnection();
        $rows = $pdo->query(
            'SELECT kondisi, COUNT(*) AS jumlah_jenis, COALESCE(SUM(stok), 0) AS total_unit
             FROM alat
             GROUP BY kondisi'
        )->fetchAll();

        $summary = [
            'baik' => ['jumlah_jenis' => 0, 'total_unit' => 0],
            'rusak ringan' => ['jumlah_jenis' => 0, 'total_unit' => 0],
            'rusak berat' => ['jumlah_jenis' => 0, 'total_unit' => 0],
        ];
        foreach ($rows as $r) {
            $summary[$r['kondisi']] = [
                'jumlah_jenis' => (int) $r['jumlah_jenis'],
                'total_unit' => (int) $r['total_unit'],
            ];
        }
        return $summary;
    }

    public static function getRecentLoans(int $limit = 6): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT v.id_peminjaman, v.peminjam, v.nama_alat, v.jumlah,
                    v.tgl_pinjam, v.tgl_kembali_rencana, v.status, p.tgl_pengajuan
             FROM v_laporan_peminjaman v
             JOIN peminjaman p ON p.id_peminjaman = v.id_peminjaman
             ORDER BY p.id_peminjaman DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function getRecentActivities(int $limit = 7): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT l.id_log, l.aktivitas, l.keterangan, l.waktu,
                    COALESCE(u.nama_lengkap, 'Sistem') AS nama_user
             FROM log_aktivitas l
             LEFT JOIN users u ON u.id_user = l.id_user
             ORDER BY l.waktu DESC, l.id_log DESC
             LIMIT ?"
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function getLowStockTools(int $limit = 6): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id_alat, kode_alat, nama_alat, nama_kategori, kondisi, stok_tersedia, sedang_dipinjam
             FROM v_inventaris_alat
             WHERE stok_tersedia <= ?
             ORDER BY stok_tersedia ASC, nama_alat ASC
             LIMIT ?'
        );
        $stmt->bindValue(1, LOW_STOCK_THRESHOLD, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
