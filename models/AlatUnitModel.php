<?php
declare(strict_types=1);

/**
 * Model unit fisik barang (alat_unit) untuk barcode unik per unit dan cetak label.
 */
final class AlatUnitModel
{
    public const STATUS_TERSEDIA = 'tersedia';
    public const STATUS_DIPINJAM = 'dipinjam';
    public const STATUS_RUSAK = 'rusak';
    public const STATUS_TIDAK_AKTIF = 'tidak aktif';

    public const VALID_STATUSES = [
        self::STATUS_TERSEDIA,
        self::STATUS_DIPINJAM,
        self::STATUS_RUSAK,
        self::STATUS_TIDAK_AKTIF,
    ];

    public const VALID_KONDISI = ['baik', 'rusak ringan', 'rusak berat'];

    public static function paginate(array $filters, int $page = 1, int $perPage = 15): array
    {
        $pdo = Database::getConnection();
        [$whereSql, $params] = self::buildFilterQuery($filters);

        $countSql = "SELECT COUNT(*)
                     FROM alat_unit u
                     JOIN alat a ON a.id_alat = u.id_alat
                     JOIN kategori k ON k.id_kategori = a.id_kategori
                     {$whereSql}";
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT u.id_unit, u.id_alat, u.barcode, u.kondisi_unit, u.status_unit,
                       u.catatan, u.created_at,
                       a.kode_alat, a.nama_alat, k.nama_kategori
                FROM alat_unit u
                JOIN alat a ON a.id_alat = u.id_alat
                JOIN kategori k ON k.id_kategori = a.id_kategori
                {$whereSql}
                ORDER BY a.kode_alat ASC, u.id_unit ASC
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

    public static function listForLabels(array $filters = []): array
    {
        $pdo = Database::getConnection();
        if (!empty($filters['unit_ids']) && is_array($filters['unit_ids'])) {
            $ids = array_values(array_unique(array_filter(array_map('intval', $filters['unit_ids']), static fn(int $id): bool => $id > 0)));
            if ($ids === []) {
                return [];
            }
            $placeholders = implode(', ', array_fill(0, count($ids), '?'));
            $sql = "SELECT u.id_unit, u.id_alat, u.barcode, u.kondisi_unit, u.status_unit,
                           u.catatan, u.created_at, a.kode_alat, a.nama_alat, k.nama_kategori
                    FROM alat_unit u
                    JOIN alat a ON a.id_alat = u.id_alat
                    JOIN kategori k ON k.id_kategori = a.id_kategori
                    WHERE u.id_unit IN ({$placeholders})
                    ORDER BY a.kode_alat ASC, u.id_unit ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($ids);
            return $stmt->fetchAll();
        }

        [$whereSql, $params] = self::buildFilterQuery($filters);
        $sql = "SELECT u.id_unit, u.id_alat, u.barcode, u.kondisi_unit, u.status_unit,
                       u.catatan, u.created_at, a.kode_alat, a.nama_alat, k.nama_kategori
                FROM alat_unit u
                JOIN alat a ON a.id_alat = u.id_alat
                JOIN kategori k ON k.id_kategori = a.id_kategori
                {$whereSql}
                ORDER BY a.kode_alat ASC, u.id_unit ASC
                LIMIT 500";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private static function buildFilterQuery(array $filters): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['id_alat'])) {
            $where[] = 'u.id_alat = ?';
            $params[] = (int) $filters['id_alat'];
        }
        if (!empty($filters['status_unit']) && in_array($filters['status_unit'], self::VALID_STATUSES, true)) {
            $where[] = 'u.status_unit = ?';
            $params[] = (string) $filters['status_unit'];
        } elseif (!empty($filters['exclude_inactive'])) {
            $where[] = "u.status_unit <> 'tidak aktif'";
        }
        if (!empty($filters['kondisi_unit']) && in_array($filters['kondisi_unit'], self::VALID_KONDISI, true)) {
            $where[] = 'u.kondisi_unit = ?';
            $params[] = (string) $filters['kondisi_unit'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(u.barcode LIKE ? OR a.kode_alat LIKE ? OR a.nama_alat LIKE ? OR COALESCE(u.catatan, "") LIKE ?)';
            $term = '%' . trim((string) $filters['search']) . '%';
            array_push($params, $term, $term, $term, $term);
        }

        $whereSql = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';
        return [$whereSql, $params];
    }

    public static function findById(int $idUnit): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT u.id_unit, u.id_alat, u.barcode, u.kondisi_unit, u.status_unit, u.catatan, u.created_at,
                    a.kode_alat, a.nama_alat, a.id_kategori, k.nama_kategori
             FROM alat_unit u
             JOIN alat a ON a.id_alat = u.id_alat
             JOIN kategori k ON k.id_kategori = a.id_kategori
             WHERE u.id_unit = ?
             LIMIT 1'
        );
        $stmt->execute([$idUnit]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByIds(array $unitIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $unitIds), static fn(int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }
        $pdo = Database::getConnection();
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare(
            "SELECT u.id_unit, u.id_alat, u.barcode, u.kondisi_unit, u.status_unit, u.catatan,
                    a.kode_alat, a.nama_alat, k.nama_kategori
             FROM alat_unit u
             JOIN alat a ON a.id_alat = u.id_alat
             JOIN kategori k ON k.id_kategori = a.id_kategori
             WHERE u.id_unit IN ({$placeholders})
             ORDER BY u.id_unit ASC"
        );
        $stmt->execute($ids);
        return $stmt->fetchAll();
    }

    public static function findByBarcode(string $barcode): ?array
    {
        $clean = trim($barcode);
        if ($clean === '') {
            return null;
        }
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT u.id_unit, u.id_alat, u.barcode, u.kondisi_unit, u.status_unit, u.catatan, u.created_at,
                    a.kode_alat, a.nama_alat, a.stok, a.id_kategori, k.nama_kategori,
                    p.id_peminjaman AS active_peminjaman_id, p.tgl_pinjam AS active_tgl_pinjam,
                    p.tgl_kembali_rencana AS active_tgl_kembali_rencana, p.jumlah AS active_jumlah,
                    usr.nama_lengkap AS active_peminjam_nama
             FROM alat_unit u
             JOIN alat a ON a.id_alat = u.id_alat
             JOIN kategori k ON k.id_kategori = a.id_kategori
             LEFT JOIN peminjaman_detail pd ON pd.id_unit = u.id_unit
             LEFT JOIN peminjaman p ON p.id_peminjaman = pd.id_peminjaman AND p.status = "disetujui"
             LEFT JOIN users usr ON usr.id_user = p.id_user
             WHERE UPPER(u.barcode) = UPPER(?)
             ORDER BY p.id_peminjaman DESC
             LIMIT 1'
        );
        $stmt->execute([$clean]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByTool(int $idAlat, int $limit = 100): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id_unit, id_alat, barcode, kondisi_unit, status_unit, catatan, created_at
             FROM alat_unit
             WHERE id_alat = ?
             ORDER BY id_unit ASC
             LIMIT ?'
        );
        $stmt->bindValue(1, $idAlat, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function findAvailableForTool(int $idAlat): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id_unit, id_alat, barcode, kondisi_unit, status_unit, catatan
             FROM alat_unit u
             WHERE u.id_alat = ?
               AND u.status_unit = "tersedia"
               AND u.kondisi_unit = "baik"
               AND NOT EXISTS (
                   SELECT 1
                   FROM peminjaman_detail pd
                   JOIN peminjaman p ON p.id_peminjaman = pd.id_peminjaman
                   WHERE pd.id_unit = u.id_unit AND p.status = "disetujui"
               )
             ORDER BY u.id_unit ASC'
        );
        $stmt->execute([$idAlat]);
        return $stmt->fetchAll();
    }

    /**
     * Membuat 1..N unit fisik baru dengan nomor urut otomatis dalam transaksi DB.
     * Sequence diambil dari alat.last_unit_seq + FOR UPDATE agar aman dari duplikasi & reuse.
     */
    public static function createUnits(int $idAlat, int $qty, string $kondisi = 'baik', ?string $catatan = null): array
    {
        if ($qty < 1 || $qty > 200) {
            throw new InvalidArgumentException('Jumlah unit yang ditambahkan harus antara 1 sampai 200.');
        }
        if (!in_array($kondisi, self::VALID_KONDISI, true)) {
            throw new InvalidArgumentException('Kondisi unit tidak valid.');
        }

        $pdo = Database::getConnection();
        $ownTx = !$pdo->inTransaction();
        if ($ownTx) {
            $pdo->beginTransaction();
        }

        try {
            $lockStmt = $pdo->prepare('SELECT id_alat, kode_alat, last_unit_seq FROM alat WHERE id_alat = ? FOR UPDATE');
            $lockStmt->execute([$idAlat]);
            $alat = $lockStmt->fetch();
            if (!$alat) {
                throw new RuntimeException('Data alat tidak ditemukan.');
            }

            $prefix = strtoupper(trim((string) $alat['kode_alat']));
            if ($prefix === '') {
                $prefix = 'ALT-' . str_pad((string) $idAlat, 3, '0', STR_PAD_LEFT);
            }

            $seq = max(0, (int) $alat['last_unit_seq']);
            $statusUnit = $kondisi === 'baik' ? self::STATUS_TERSEDIA : self::STATUS_RUSAK;
            $noteClean = $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null;

            $checkStmt = $pdo->prepare('SELECT 1 FROM alat_unit WHERE barcode = ? LIMIT 1');
            $insertStmt = $pdo->prepare(
                'INSERT INTO alat_unit (id_alat, barcode, kondisi_unit, status_unit, catatan)
                 VALUES (?, ?, ?, ?, ?)'
            );

            $created = [];
            for ($i = 0; $i < $qty; $i++) {
                do {
                    $seq++;
                    $barcode = $prefix . '-' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
                    $checkStmt->execute([$barcode]);
                } while ((bool) $checkStmt->fetchColumn());

                $insertStmt->execute([$idAlat, $barcode, $kondisi, $statusUnit, $noteClean]);
                $created[] = [
                    'id_unit' => (int) $pdo->lastInsertId(),
                    'id_alat' => $idAlat,
                    'barcode' => $barcode,
                    'kondisi_unit' => $kondisi,
                    'status_unit' => $statusUnit,
                ];
            }

            $seqStmt = $pdo->prepare('UPDATE alat SET last_unit_seq = ? WHERE id_alat = ?');
            $seqStmt->execute([$seq, $idAlat]);

            if ($ownTx) {
                $pdo->commit();
            }
            return $created;
        } catch (Throwable $e) {
            if ($ownTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function updateUnit(int $idUnit, string $kondisi, ?string $status = null, ?string $catatan = null): array
    {
        if (!in_array($kondisi, self::VALID_KONDISI, true)) {
            throw new InvalidArgumentException('Kondisi unit tidak valid.');
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $lockStmt = $pdo->prepare('SELECT id_unit, id_alat, barcode, kondisi_unit, status_unit FROM alat_unit WHERE id_unit = ? FOR UPDATE');
            $lockStmt->execute([$idUnit]);
            $unit = $lockStmt->fetch();
            if (!$unit) {
                throw new RuntimeException('Unit barang tidak ditemukan.');
            }

            $activeStmt = $pdo->prepare(
                'SELECT COUNT(*) FROM peminjaman_detail pd
                 JOIN peminjaman p ON p.id_peminjaman = pd.id_peminjaman
                 WHERE pd.id_unit = ? AND p.status = "disetujui"'
            );
            $activeStmt->execute([$idUnit]);
            $isBorrowed = ((int) $activeStmt->fetchColumn() > 0) || ($unit['status_unit'] === self::STATUS_DIPINJAM);

            if ($isBorrowed) {
                throw new RuntimeException('Unit sedang dipinjam. Status/kondisi unit hanya dapat diubah melalui proses pengembalian.');
            }

            if ($status === self::STATUS_TIDAK_AKTIF) {
                $newStatus = self::STATUS_TIDAK_AKTIF;
            } elseif ($kondisi !== 'baik') {
                $newStatus = self::STATUS_RUSAK;
            } else {
                $newStatus = self::STATUS_TERSEDIA;
            }

            $noteClean = $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null;
            $updStmt = $pdo->prepare(
                'UPDATE alat_unit SET kondisi_unit = ?, status_unit = ?, catatan = ? WHERE id_unit = ?'
            );
            $updStmt->execute([$kondisi, $newStatus, $noteClean, $idUnit]);

            $pdo->commit();

            return [
                'id_unit' => $idUnit,
                'id_alat' => (int) $unit['id_alat'],
                'barcode' => (string) $unit['barcode'],
                'kondisi_unit' => $kondisi,
                'status_unit' => $newStatus,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function setActiveState(int $idUnit, bool $active, ?string $catatan = null): array
    {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $lockStmt = $pdo->prepare('SELECT id_unit, id_alat, barcode, kondisi_unit, status_unit FROM alat_unit WHERE id_unit = ? FOR UPDATE');
            $lockStmt->execute([$idUnit]);
            $unit = $lockStmt->fetch();
            if (!$unit) {
                throw new RuntimeException('Unit barang tidak ditemukan.');
            }

            $activeStmt = $pdo->prepare(
                'SELECT COUNT(*) FROM peminjaman_detail pd
                 JOIN peminjaman p ON p.id_peminjaman = pd.id_peminjaman
                 WHERE pd.id_unit = ? AND p.status = "disetujui"'
            );
            $activeStmt->execute([$idUnit]);
            $isBorrowed = ((int) $activeStmt->fetchColumn() > 0) || ($unit['status_unit'] === self::STATUS_DIPINJAM);

            if ($isBorrowed) {
                throw new RuntimeException('Unit sedang dipinjam dan tidak dapat dinonaktifkan atau diaktifkan ulang.');
            }

            if (!$active) {
                $newStatus = self::STATUS_TIDAK_AKTIF;
            } else {
                $newStatus = $unit['kondisi_unit'] === 'baik' ? self::STATUS_TERSEDIA : self::STATUS_RUSAK;
            }

            if ($catatan !== null) {
                $noteClean = trim($catatan) !== '' ? trim($catatan) : null;
                $upd = $pdo->prepare('UPDATE alat_unit SET status_unit = ?, catatan = ? WHERE id_unit = ?');
                $upd->execute([$newStatus, $noteClean, $idUnit]);
            } else {
                $upd = $pdo->prepare('UPDATE alat_unit SET status_unit = ? WHERE id_unit = ?');
                $upd->execute([$newStatus, $idUnit]);
            }

            $pdo->commit();

            return [
                'id_unit' => $idUnit,
                'id_alat' => (int) $unit['id_alat'],
                'barcode' => (string) $unit['barcode'],
                'status_unit' => $newStatus,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function getStatsSummary(?int $idAlat = null): array
    {
        $pdo = Database::getConnection();
        if ($idAlat !== null && $idAlat > 0) {
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) AS total_unit,
                        COALESCE(SUM(status_unit = "tersedia"), 0) AS unit_tersedia,
                        COALESCE(SUM(status_unit = "dipinjam"), 0) AS unit_dipinjam,
                        COALESCE(SUM(status_unit = "rusak"), 0) AS unit_rusak,
                        COALESCE(SUM(status_unit = "tidak aktif"), 0) AS unit_nonaktif
                 FROM alat_unit
                 WHERE id_alat = ?'
            );
            $stmt->execute([$idAlat]);
            $row = $stmt->fetch() ?: [];
        } else {
            $row = $pdo->query(
                'SELECT COUNT(*) AS total_unit,
                        COALESCE(SUM(status_unit = "tersedia"), 0) AS unit_tersedia,
                        COALESCE(SUM(status_unit = "dipinjam"), 0) AS unit_dipinjam,
                        COALESCE(SUM(status_unit = "rusak"), 0) AS unit_rusak,
                        COALESCE(SUM(status_unit = "tidak aktif"), 0) AS unit_nonaktif
                 FROM alat_unit'
            )->fetch() ?: [];
        }

        return [
            'total_unit' => (int) ($row['total_unit'] ?? 0),
            'unit_tersedia' => (int) ($row['unit_tersedia'] ?? 0),
            'unit_dipinjam' => (int) ($row['unit_dipinjam'] ?? 0),
            'unit_rusak' => (int) ($row['unit_rusak'] ?? 0),
            'unit_nonaktif' => (int) ($row['unit_nonaktif'] ?? 0),
        ];
    }

    /**
     * Daftar unit fisik aktif (selain status tidak aktif) milik satu jenis alat,
     * diurutkan dari unit terlama ke terbaru sesuai urutan nomor seri barcode.
     */
    public static function findActiveUnitsByTool(int $idAlat): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT u.id_unit, u.id_alat, u.barcode, u.kondisi_unit, u.status_unit,
                    u.catatan, u.created_at, a.kode_alat, a.nama_alat, k.nama_kategori
             FROM alat_unit u
             JOIN alat a ON a.id_alat = u.id_alat
             JOIN kategori k ON k.id_kategori = a.id_kategori
             WHERE u.id_alat = ? AND u.status_unit <> ?
             ORDER BY u.id_unit ASC'
        );
        $stmt->execute([$idAlat, self::STATUS_TIDAK_AKTIF]);
        return $stmt->fetchAll();
    }

    /**
     * Daftar seluruh alat beserta kelompok unit fisik aktifnya untuk halaman Cetak Label.
     */
    public static function getGroupedActiveUnitsByTool(): array
    {
        $pdo = Database::getConnection();

        $tools = $pdo->query(
            'SELECT a.id_alat, a.id_kategori, a.kode_alat, a.nama_alat, k.nama_kategori
             FROM alat a
             JOIN kategori k ON k.id_kategori = a.id_kategori
             ORDER BY a.nama_alat ASC, a.id_alat ASC'
        )->fetchAll();

        $unitStmt = $pdo->prepare(
            'SELECT u.id_unit, u.id_alat, u.barcode, u.kondisi_unit, u.status_unit,
                    a.kode_alat, a.nama_alat, k.nama_kategori
             FROM alat_unit u
             JOIN alat a ON a.id_alat = u.id_alat
             JOIN kategori k ON k.id_kategori = a.id_kategori
             WHERE u.status_unit <> ?
             ORDER BY u.id_alat ASC, u.id_unit ASC'
        );
        $unitStmt->execute([self::STATUS_TIDAK_AKTIF]);
        $allUnits = $unitStmt->fetchAll();

        $unitsByTool = [];
        foreach ($allUnits as $unit) {
            $idAlat = (int) $unit['id_alat'];
            $unitsByTool[$idAlat][] = [
                'id_unit' => (int) $unit['id_unit'],
                'id_alat' => $idAlat,
                'barcode' => (string) $unit['barcode'],
                'kondisi_unit' => (string) $unit['kondisi_unit'],
                'status_unit' => (string) $unit['status_unit'],
                'kode_alat' => (string) $unit['kode_alat'],
                'nama_alat' => (string) $unit['nama_alat'],
                'nama_kategori' => (string) $unit['nama_kategori'],
            ];
        }

        $grouped = [];
        foreach ($tools as $tool) {
            $idAlat = (int) $tool['id_alat'];
            $units = $unitsByTool[$idAlat] ?? [];
            $grouped[] = [
                'id_alat' => $idAlat,
                'id_kategori' => (int) $tool['id_kategori'],
                'kode_alat' => (string) $tool['kode_alat'],
                'nama_alat' => (string) $tool['nama_alat'],
                'nama_kategori' => (string) ($tool['nama_kategori'] ?? '-'),
                'unit_count' => count($units),
                'units' => $units,
            ];
        }

        return $grouped;
    }
}
