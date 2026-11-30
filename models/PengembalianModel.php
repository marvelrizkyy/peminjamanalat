<?php
declare(strict_types=1);

final class PengembalianModel
{
    public static function paginate(array $filters, int $page = 1, int $perPage = 10): array
    {
        $pdo = Database::getConnection();
        [$whereSql, $params] = self::buildFilterQuery($filters);

        $countSql = "SELECT COUNT(*)
                     FROM pengembalian pg
                     JOIN peminjaman p ON p.id_peminjaman = pg.id_peminjaman
                     JOIN users u ON u.id_user = p.id_user
                     JOIN alat a ON a.id_alat = p.id_alat
                     JOIN kategori k ON k.id_kategori = a.id_kategori
                     JOIN users pt ON pt.id_user = pg.id_petugas
                     LEFT JOIN (
                         SELECT id_peminjaman, GROUP_CONCAT(barcode_unit ORDER BY barcode_unit SEPARATOR ', ') AS barcode_unit_list
                         FROM peminjaman_detail
                         GROUP BY id_peminjaman
                     ) pd ON pd.id_peminjaman = p.id_peminjaman
                     {$whereSql}";
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT pg.id_pengembalian, pg.id_peminjaman, pg.tgl_kembali, pg.kondisi_kembali,
                       pg.hari_terlambat, pg.denda, pg.catatan,
                       p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana,
                       COALESCE(pd.barcode_unit_list, '-') AS barcode_unit,
                       u.nama_lengkap AS nama_peminjam,
                       a.kode_alat, a.nama_alat, k.nama_kategori,
                       pt.nama_lengkap AS nama_petugas
                FROM pengembalian pg
                JOIN peminjaman p ON p.id_peminjaman = pg.id_peminjaman
                JOIN users u ON u.id_user = p.id_user
                JOIN alat a ON a.id_alat = p.id_alat
                JOIN kategori k ON k.id_kategori = a.id_kategori
                JOIN users pt ON pt.id_user = pg.id_petugas
                LEFT JOIN (
                    SELECT id_peminjaman, GROUP_CONCAT(barcode_unit ORDER BY barcode_unit SEPARATOR ', ') AS barcode_unit_list
                    FROM peminjaman_detail
                    GROUP BY id_peminjaman
                ) pd ON pd.id_peminjaman = p.id_peminjaman
                {$whereSql}
                ORDER BY pg.id_pengembalian DESC
                LIMIT ? OFFSET ?";

        $stmt = $pdo->prepare($sql);
        $idx = 1;
        foreach ($params as $val) {
            $stmt->bindValue($idx++, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    public static function findDetail(int $idPengembalian): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT pg.id_pengembalian, pg.id_peminjaman, pg.tgl_kembali, pg.kondisi_kembali,
                    pg.hari_terlambat, pg.denda, pg.catatan,
                    p.jumlah, p.tgl_pengajuan, p.tgl_pinjam, p.tgl_kembali_rencana, p.catatan AS catatan_peminjaman,
                    COALESCE(pd.barcode_unit_list, "-") AS barcode_unit,
                    u.nama_lengkap AS nama_peminjam, u.username AS username_peminjam, u.no_telp AS telp_peminjam,
                    a.kode_alat, a.barcode, a.nama_alat, k.nama_kategori,
                    pt.nama_lengkap AS nama_petugas,
                    pt_approve.nama_lengkap AS petugas_persetujuan
             FROM pengembalian pg
             JOIN peminjaman p ON p.id_peminjaman = pg.id_peminjaman
             JOIN users u ON u.id_user = p.id_user
             JOIN alat a ON a.id_alat = p.id_alat
             JOIN kategori k ON k.id_kategori = a.id_kategori
             JOIN users pt ON pt.id_user = pg.id_petugas
             LEFT JOIN users pt_approve ON pt_approve.id_user = p.id_petugas
             LEFT JOIN (
                 SELECT id_peminjaman, GROUP_CONCAT(barcode_unit ORDER BY barcode_unit SEPARATOR ", ") AS barcode_unit_list
                 FROM peminjaman_detail
                 GROUP BY id_peminjaman
             ) pd ON pd.id_peminjaman = p.id_peminjaman
             WHERE pg.id_pengembalian = ?
             LIMIT 1'
        );
        $stmt->execute([$idPengembalian]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findReturnUnits(int $idPengembalian): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT pgd.id_pengembalian_detail, pgd.id_unit, u.barcode AS barcode_unit,
                    pgd.kondisi_kembali, pgd.catatan, u.status_unit,
                    a.kode_alat, a.nama_alat
             FROM pengembalian_detail pgd
             JOIN alat_unit u ON u.id_unit = pgd.id_unit
             JOIN alat a ON a.id_alat = u.id_alat
             WHERE pgd.id_pengembalian = ?
             ORDER BY u.barcode ASC'
        );
        $stmt->execute([$idPengembalian]);
        return $stmt->fetchAll();
    }

    public static function summaryStats(): array
    {
        $pdo = Database::getConnection();
        $row = $pdo->query(
            'SELECT COUNT(*) AS total_pengembalian,
                    COALESCE(SUM(hari_terlambat), 0) AS total_hari_terlambat,
                    COALESCE(SUM(denda), 0) AS total_denda,
                    SUM(CASE WHEN hari_terlambat > 0 THEN 1 ELSE 0 END) AS total_terlambat
             FROM pengembalian'
        )->fetch();
        return $row ?: [
            'total_pengembalian' => 0,
            'total_hari_terlambat' => 0,
            'total_denda' => 0,
            'total_terlambat' => 0,
        ];
    }

    public static function forReport(array $filters, bool $onlyLate = false, bool $onlyFine = false): array
    {
        $pdo = Database::getConnection();
        [$whereSql, $params] = self::buildFilterQuery($filters, $onlyLate, $onlyFine);

        $sql = "SELECT pg.id_pengembalian, pg.id_peminjaman, pg.tgl_kembali, pg.kondisi_kembali,
                       pg.hari_terlambat, pg.denda, pg.catatan,
                       p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana,
                       COALESCE(pd.barcode_unit_list, '-') AS barcode_unit,
                       u.nama_lengkap AS nama_peminjam,
                       a.kode_alat, a.nama_alat, k.nama_kategori,
                       pt.nama_lengkap AS nama_petugas
                FROM pengembalian pg
                JOIN peminjaman p ON p.id_peminjaman = pg.id_peminjaman
                JOIN users u ON u.id_user = p.id_user
                JOIN alat a ON a.id_alat = p.id_alat
                JOIN kategori k ON k.id_kategori = a.id_kategori
                JOIN users pt ON pt.id_user = pg.id_petugas
                LEFT JOIN (
                    SELECT id_peminjaman, GROUP_CONCAT(barcode_unit ORDER BY barcode_unit SEPARATOR ', ') AS barcode_unit_list
                    FROM peminjaman_detail
                    GROUP BY id_peminjaman
                ) pd ON pd.id_peminjaman = p.id_peminjaman
                {$whereSql}
                ORDER BY pg.tgl_kembali DESC, pg.id_pengembalian DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Peminjaman aktif (disetujui) yang sudah melewati tgl_kembali_rencana untuk laporan keterlambatan berjalan.
     */
    public static function overdueActiveLoans(array $filters): array
    {
        $pdo = Database::getConnection();
        $where = ["p.status = 'disetujui'", "p.tgl_kembali_rencana < CURDATE()"];
        $params = [];

        if (!empty($filters['search'])) {
            $term = '%' . trim((string) $filters['search']) . '%';
            $where[] = '(u.nama_lengkap LIKE ? OR a.nama_alat LIKE ? OR a.kode_alat LIKE ?)';
            array_push($params, $term, $term, $term);
        }
        if (!empty($filters['id_kategori'])) {
            $where[] = 'a.id_kategori = ?';
            $params[] = (int) $filters['id_kategori'];
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $sql = "SELECT p.id_peminjaman, u.nama_lengkap AS nama_peminjam, a.kode_alat, a.nama_alat,
                       k.nama_kategori, p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana,
                       DATEDIFF(CURDATE(), p.tgl_kembali_rencana) AS hari_terlambat,
                       fn_hitung_denda(p.tgl_kembali_rencana, CURDATE(), p.jumlah) AS estimasi_denda
                FROM peminjaman p
                JOIN users u ON u.id_user = p.id_user
                JOIN alat a ON a.id_alat = p.id_alat
                JOIN kategori k ON k.id_kategori = a.id_kategori
                {$whereSql}
                ORDER BY hari_terlambat DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array{0: string, 1: array<int, mixed>}
     */
    private static function buildFilterQuery(array $filters, bool $onlyLate = false, bool $onlyFine = false): array
    {
        $where = [];
        $params = [];

        if ($onlyLate) {
            $where[] = 'pg.hari_terlambat > 0';
        }
        if ($onlyFine) {
            $where[] = 'pg.denda > 0';
        }
        if (!empty($filters['search'])) {
            $term = '%' . trim((string) $filters['search']) . '%';
            $where[] = '(CAST(pg.id_pengembalian AS CHAR) LIKE ? OR CAST(pg.id_peminjaman AS CHAR) LIKE ? OR u.nama_lengkap LIKE ? OR a.nama_alat LIKE ? OR COALESCE(pd.barcode_unit_list, "") LIKE ? OR COALESCE(pg.catatan, "") LIKE ?)';
            array_push($params, $term, $term, $term, $term, $term, $term);
        }
        if (!empty($filters['kondisi'])) {
            $where[] = 'pg.kondisi_kembali = ?';
            $params[] = (string) $filters['kondisi'];
        }
        if (!empty($filters['id_kategori'])) {
            $where[] = 'a.id_kategori = ?';
            $params[] = (int) $filters['id_kategori'];
        }
        if (!empty($filters['tgl_awal'])) {
            $where[] = 'pg.tgl_kembali >= ?';
            $params[] = (string) $filters['tgl_awal'];
        }
        if (!empty($filters['tgl_akhir'])) {
            $where[] = 'pg.tgl_kembali <= ?';
            $params[] = (string) $filters['tgl_akhir'];
        }

        $whereSql = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';
        return [$whereSql, $params];
    }
}
