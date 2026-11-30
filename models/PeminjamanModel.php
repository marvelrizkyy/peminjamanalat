<?php
declare(strict_types=1);

/**
 * Model transaksi peminjaman memanfaatkan view v_laporan_peminjaman, function fn_pinjam_aktif, dan tabel peminjaman.
 */
final class PeminjamanModel
{
    public static function paginate(array $filters, int $page = 1, int $perPage = 10): array
    {
        $pdo = Database::getConnection();
        [$whereSql, $params] = self::buildFilterQuery($filters);

        $countSql = "SELECT COUNT(*)
                     FROM v_laporan_peminjaman v
                     JOIN peminjaman p ON p.id_peminjaman = v.id_peminjaman
                     JOIN alat a ON a.id_alat = p.id_alat
                     {$whereSql}";
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT v.id_peminjaman, v.peminjam, v.nama_alat, v.nama_kategori, v.jumlah, v.barcode_unit,
                       v.tgl_pinjam, v.tgl_kembali_rencana, v.tgl_kembali, v.denda, v.status,
                       p.id_user, p.id_alat, p.id_petugas, p.tgl_pengajuan, p.catatan,
                       a.kode_alat, a.stok AS stok_tersedia,
                       pt.nama_lengkap AS nama_petugas,
                       fn_pinjam_aktif(p.id_user) AS aktif_user
                FROM v_laporan_peminjaman v
                JOIN peminjaman p ON p.id_peminjaman = v.id_peminjaman
                JOIN alat a ON a.id_alat = p.id_alat
                LEFT JOIN users pt ON pt.id_user = p.id_petugas
                {$whereSql}
                ORDER BY p.id_peminjaman DESC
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

    public static function findDetail(int $idPeminjaman): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT v.id_peminjaman, v.peminjam, v.nama_alat, v.nama_kategori, v.jumlah, v.barcode_unit,
                    v.tgl_pinjam, v.tgl_kembali_rencana, v.tgl_kembali, v.denda, v.status,
                    p.id_user, p.id_alat, p.id_petugas, p.tgl_pengajuan, p.catatan,
                    u.username AS username_peminjam, u.no_telp AS telp_peminjam,
                    a.kode_alat, a.barcode, a.stok AS stok_tersedia, a.kondisi AS kondisi_alat,
                    pt.nama_lengkap AS nama_petugas,
                    pg.id_pengembalian, pg.kondisi_kembali, pg.hari_terlambat, pg.catatan AS catatan_pengembalian,
                    pg_petugas.nama_lengkap AS petugas_pengembalian,
                    fn_pinjam_aktif(p.id_user) AS aktif_user
             FROM v_laporan_peminjaman v
             JOIN peminjaman p ON p.id_peminjaman = v.id_peminjaman
             JOIN users u ON u.id_user = p.id_user
             JOIN alat a ON a.id_alat = p.id_alat
             LEFT JOIN users pt ON pt.id_user = p.id_petugas
             LEFT JOIN pengembalian pg ON pg.id_peminjaman = p.id_peminjaman
             LEFT JOIN users pg_petugas ON pg_petugas.id_user = pg.id_petugas
             WHERE p.id_peminjaman = ?
             LIMIT 1'
        );
        $stmt->execute([$idPeminjaman]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Mengambil riwayat log & tahapan kronologis transaksi peminjaman tertentu.
     */
    public static function historyLogs(int $idPeminjaman): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT l.id_log, l.aktivitas, l.keterangan, l.waktu, u.nama_lengkap
             FROM log_aktivitas l
             LEFT JOIN users u ON u.id_user = l.id_user
             WHERE l.keterangan LIKE ?
             ORDER BY l.waktu ASC, l.id_log ASC'
        );
        $stmt->execute(['%Peminjaman ID ' . $idPeminjaman . ' %']);
        $logs = $stmt->fetchAll();

        // Fallback kecocokan akhir string (mis. 'Peminjaman ID 3')
        if ($logs === []) {
            $stmtExact = $pdo->prepare(
                'SELECT l.id_log, l.aktivitas, l.keterangan, l.waktu, u.nama_lengkap
                 FROM log_aktivitas l
                 LEFT JOIN users u ON u.id_user = l.id_user
                 WHERE l.keterangan REGEXP ?
                 ORDER BY l.waktu ASC, l.id_log ASC'
            );
            $stmtExact->execute(['Peminjaman ID ' . $idPeminjaman . '([^0-9]|$)']);
            $logs = $stmtExact->fetchAll();
        }

        // Tambahkan ringkasan tahapan verifikasi & pengembalian dari record transaksi
        // (karena trigger trg_peminjaman_au_log di DB tidak mencantumkan ID pada keterangan)
        $detail = self::findDetail($idPeminjaman);
        if ($detail) {
            if (in_array($detail['status'], ['disetujui', 'dikembalikan'], true)) {
                $logs[] = [
                    'id_log' => 0,
                    'aktivitas' => 'STATUS DISETUJUI',
                    'keterangan' => 'Pengajuan disetujui' . ($detail['catatan'] ? ' (' . $detail['catatan'] . ')' : ''),
                    'waktu' => $detail['tgl_pinjam'],
                    'nama_lengkap' => $detail['nama_petugas'] ?? 'Petugas/Admin',
                ];
            } elseif ($detail['status'] === 'ditolak') {
                $logs[] = [
                    'id_log' => 0,
                    'aktivitas' => 'STATUS DITOLAK',
                    'keterangan' => 'Pengajuan ditolak' . ($detail['catatan'] ? ': ' . $detail['catatan'] : ''),
                    'waktu' => $detail['tgl_pengajuan'],
                    'nama_lengkap' => $detail['nama_petugas'] ?? 'Petugas/Admin',
                ];
            }

            if (!empty($detail['id_pengembalian'])) {
                $logs[] = [
                    'id_log' => 0,
                    'aktivitas' => 'STATUS DIKEMBALIKAN',
                    'keterangan' => 'Dikembalikan (kondisi: ' . $detail['kondisi_kembali'] . ', terlambat: ' . (int) $detail['hari_terlambat'] . ' hari, denda: ' . format_rupiah($detail['denda']) . ')',
                    'waktu' => $detail['tgl_kembali'],
                    'nama_lengkap' => $detail['petugas_pengembalian'] ?? 'Petugas/Admin',
                ];
            }
        }

        return $logs;
    }

    /**
     * Daftar transaksi aktif/menunggu untuk alat tertentu (dipakai oleh fitur Scan Barcode).
     *
     * @param array<int, string> $statuses
     */
    public static function findForToolByStatuses(int $idAlat, array $statuses): array
    {
        if ($statuses === []) {
            return [];
        }
        $pdo = Database::getConnection();
        $placeholders = implode(', ', array_fill(0, count($statuses), '?'));
        $sql = "SELECT p.id_peminjaman, p.id_user, u.nama_lengkap AS peminjam, u.username,
                       p.jumlah, p.tgl_pengajuan, p.tgl_pinjam, p.tgl_kembali_rencana,
                       p.status, p.catatan, fn_pinjam_aktif(p.id_user) AS aktif_user,
                       COALESCE(pd.barcode_unit_list, '-') AS barcode_unit,
                       GREATEST(DATEDIFF(CURDATE(), p.tgl_kembali_rencana), 0) AS estimasi_terlambat,
                       fn_hitung_denda(p.tgl_kembali_rencana, CURDATE(), p.jumlah) AS estimasi_denda
                FROM peminjaman p
                JOIN users u ON u.id_user = p.id_user
                LEFT JOIN (
                    SELECT id_peminjaman, GROUP_CONCAT(barcode_unit ORDER BY barcode_unit SEPARATOR ', ') AS barcode_unit_list
                    FROM peminjaman_detail
                    GROUP BY id_peminjaman
                ) pd ON pd.id_peminjaman = p.id_peminjaman
                WHERE p.id_alat = ? AND p.status IN ({$placeholders})
                ORDER BY p.id_peminjaman DESC";

        $stmt = $pdo->prepare($sql);
        $idx = 1;
        $stmt->bindValue($idx++, $idAlat, PDO::PARAM_INT);
        foreach ($statuses as $st) {
            $stmt->bindValue($idx++, (string) $st, PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Daftar peminjaman yang berstatus 'disetujui' untuk pilihan pengembalian.
     */
    public static function activeApprovedList(): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT p.id_peminjaman, u.nama_lengkap AS peminjam, a.kode_alat, a.nama_alat,
                       p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana,
                       COALESCE(pd.barcode_unit_list, '-') AS barcode_unit,
                       GREATEST(DATEDIFF(CURDATE(), p.tgl_kembali_rencana), 0) AS estimasi_terlambat,
                       fn_hitung_denda(p.tgl_kembali_rencana, CURDATE(), p.jumlah) AS estimasi_denda
                FROM peminjaman p
                JOIN users u ON u.id_user = p.id_user
                JOIN alat a ON a.id_alat = p.id_alat
                LEFT JOIN (
                    SELECT id_peminjaman, GROUP_CONCAT(barcode_unit ORDER BY barcode_unit SEPARATOR ', ') AS barcode_unit_list
                    FROM peminjaman_detail
                    GROUP BY id_peminjaman
                ) pd ON pd.id_peminjaman = p.id_peminjaman
                WHERE p.status = 'disetujui'
                ORDER BY p.tgl_kembali_rencana ASC, p.id_peminjaman ASC";
        return $pdo->query($sql)->fetchAll();
    }

    public static function findLoanUnits(int $idPeminjaman): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT pd.id_detail, pd.id_unit, pd.barcode_unit,
                    u.kondisi_unit, u.status_unit, u.id_alat,
                    a.kode_alat, a.nama_alat,
                    pgd.kondisi_kembali, pgd.catatan AS catatan_kembali
             FROM peminjaman_detail pd
             JOIN alat_unit u ON u.id_unit = pd.id_unit
             JOIN alat a ON a.id_alat = u.id_alat
             LEFT JOIN pengembalian pg ON pg.id_peminjaman = pd.id_peminjaman
             LEFT JOIN pengembalian_detail pgd ON pgd.id_pengembalian = pg.id_pengembalian AND pgd.id_unit = pd.id_unit
             WHERE pd.id_peminjaman = ?
             ORDER BY pd.barcode_unit ASC'
        );
        $stmt->execute([$idPeminjaman]);
        return $stmt->fetchAll();
    }

    public static function forReport(array $filters): array
    {
        $pdo = Database::getConnection();
        [$whereSql, $params] = self::buildFilterQuery($filters);

        $sql = "SELECT v.id_peminjaman, v.peminjam, v.nama_alat, v.nama_kategori, v.jumlah, v.barcode_unit,
                       v.tgl_pinjam, v.tgl_kembali_rencana, v.tgl_kembali, v.denda, v.status,
                       p.tgl_pengajuan, p.catatan, pt.nama_lengkap AS nama_petugas
                FROM v_laporan_peminjaman v
                JOIN peminjaman p ON p.id_peminjaman = v.id_peminjaman
                JOIN alat a ON a.id_alat = p.id_alat
                LEFT JOIN users pt ON pt.id_user = p.id_petugas
                {$whereSql}
                ORDER BY p.tgl_pinjam DESC, p.id_peminjaman DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array{0: string, 1: array<int, mixed>}
     */
    private static function buildFilterQuery(array $filters): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['search'])) {
            $term = '%' . trim((string) $filters['search']) . '%';
            $where[] = '(CAST(v.id_peminjaman AS CHAR) LIKE ? OR v.peminjam LIKE ? OR v.nama_alat LIKE ? OR COALESCE(v.barcode_unit, "") LIKE ? OR COALESCE(p.catatan, "") LIKE ?)';
            array_push($params, $term, $term, $term, $term, $term);
        }
        if (!empty($filters['status'])) {
            $where[] = 'v.status = ?';
            $params[] = (string) $filters['status'];
        }
        if (!empty($filters['id_user'])) {
            $where[] = 'p.id_user = ?';
            $params[] = (int) $filters['id_user'];
        }
        if (!empty($filters['id_alat'])) {
            $where[] = 'p.id_alat = ?';
            $params[] = (int) $filters['id_alat'];
        }
        if (!empty($filters['id_kategori'])) {
            $where[] = 'a.id_kategori = ?';
            $params[] = (int) $filters['id_kategori'];
        }
        if (!empty($filters['tgl_awal'])) {
            $where[] = 'p.tgl_pinjam >= ?';
            $params[] = (string) $filters['tgl_awal'];
        }
        if (!empty($filters['tgl_akhir'])) {
            $where[] = 'p.tgl_pinjam <= ?';
            $params[] = (string) $filters['tgl_akhir'];
        }

        $whereSql = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';
        return [$whereSql, $params];
    }
}
