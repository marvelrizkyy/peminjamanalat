<?php
declare(strict_types=1);

require_once __DIR__ . '/AlatUnitModel.php';

/**
 * Model inventaris alat memanfaatkan view v_inventaris_alat serta tabel alat.
 */
final class AlatModel
{
    public static function paginate(array $filters, int $page = 1, int $perPage = 10): array
    {
        $pdo = Database::getConnection();
        $where = [];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(v.kode_alat LIKE ? OR COALESCE(v.barcode, "") LIKE ? OR v.nama_alat LIKE ? OR v.nama_kategori LIKE ? OR EXISTS (SELECT 1 FROM alat_unit u WHERE u.id_alat = a.id_alat AND u.barcode LIKE ?))';
            $term = '%' . trim((string) $filters['search']) . '%';
            array_push($params, $term, $term, $term, $term, $term);
        }
        if (!empty($filters['id_kategori'])) {
            $where[] = 'a.id_kategori = ?';
            $params[] = (int) $filters['id_kategori'];
        }
        if (!empty($filters['kondisi'])) {
            $where[] = 'v.kondisi = ?';
            $params[] = (string) $filters['kondisi'];
        }

        $whereSql = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';

        $orderBy = match ($filters['sort'] ?? 'terbaru') {
            'stok_asc' => 'v.stok_tersedia ASC, v.nama_alat ASC',
            'stok_desc' => 'v.stok_tersedia DESC, v.nama_alat ASC',
            'nama_asc' => 'v.nama_alat ASC',
            'kode_asc' => 'v.kode_alat ASC',
            default => 'v.id_alat DESC',
        };

        $countSql = "SELECT COUNT(*)
                     FROM v_inventaris_alat v
                     JOIN alat a ON a.id_alat = v.id_alat
                     {$whereSql}";
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT v.id_alat, a.id_kategori, v.kode_alat, v.barcode, v.nama_alat,
                       v.nama_kategori, v.kondisi, v.stok_tersedia, v.sedang_dipinjam,
                       v.unit_rusak, v.unit_nonaktif, v.total_aset, a.last_unit_seq, a.keterangan
                FROM v_inventaris_alat v
                JOIN alat a ON a.id_alat = v.id_alat
                {$whereSql}
                ORDER BY {$orderBy}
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

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT v.id_alat, a.id_kategori, v.kode_alat, v.barcode, v.nama_alat,
                    v.nama_kategori, v.kondisi, v.stok_tersedia, v.sedang_dipinjam,
                    v.unit_rusak, v.unit_nonaktif, v.total_aset, a.last_unit_seq, a.keterangan
             FROM v_inventaris_alat v
             JOIN alat a ON a.id_alat = v.id_alat
             WHERE v.id_alat = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByBarcodeOrCode(string $code): ?array
    {
        $clean = trim($code);
        if ($clean === '') {
            return null;
        }
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT v.id_alat, a.id_kategori, v.kode_alat, v.barcode, v.nama_alat,
                    v.nama_kategori, v.kondisi, v.stok_tersedia, v.sedang_dipinjam,
                    v.unit_rusak, v.unit_nonaktif, v.total_aset, a.last_unit_seq, a.keterangan
             FROM v_inventaris_alat v
             JOIN alat a ON a.id_alat = v.id_alat
             WHERE UPPER(COALESCE(v.barcode, "")) = UPPER(?) OR UPPER(v.kode_alat) = UPPER(?)
             LIMIT 1'
        );
        $stmt->execute([$clean, $clean]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findForDropdown(): array
    {
        $pdo = Database::getConnection();
        return $pdo->query('SELECT id_alat, kode_alat, nama_alat, stok FROM alat ORDER BY nama_alat ASC')->fetchAll();
    }

    public static function existsKode(string $kode, ?int $excludeId = null): bool
    {
        $pdo = Database::getConnection();
        if ($excludeId !== null) {
            $stmt = $pdo->prepare('SELECT 1 FROM alat WHERE kode_alat = ? AND id_alat <> ? LIMIT 1');
            $stmt->execute([$kode, $excludeId]);
        } else {
            $stmt = $pdo->prepare('SELECT 1 FROM alat WHERE kode_alat = ? LIMIT 1');
            $stmt->execute([$kode]);
        }
        return (bool) $stmt->fetchColumn();
    }

    public static function existsBarcode(string $barcode, ?int $excludeId = null): bool
    {
        $pdo = Database::getConnection();
        if ($excludeId !== null) {
            $stmt = $pdo->prepare('SELECT 1 FROM alat WHERE barcode = ? AND id_alat <> ? LIMIT 1');
            $stmt->execute([$barcode, $excludeId]);
        } else {
            $stmt = $pdo->prepare('SELECT 1 FROM alat WHERE barcode = ? LIMIT 1');
            $stmt->execute([$barcode]);
        }
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Menambahkan master alat baru sekaligus generate unit fisik (alat_unit) secara transaksional.
     * Trigger alat_unit otomatis menjaga alat.stok tetap sinkron dengan jumlah unit tersedia.
     */
    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $barcode = trim((string) ($data['barcode'] ?? ''));
        $keterangan = trim((string) ($data['keterangan'] ?? ''));
        $initialUnits = max(0, (int) ($data['stok'] ?? 0));
        $kondisi = (string) $data['kondisi'];

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO alat (id_kategori, kode_alat, barcode, nama_alat, stok, last_unit_seq, kondisi, keterangan)
                 VALUES (?, ?, ?, ?, 0, 0, ?, ?)'
            );
            $stmt->execute([
                (int) $data['id_kategori'],
                trim((string) $data['kode_alat']),
                $barcode !== '' ? $barcode : null,
                trim((string) $data['nama_alat']),
                $kondisi,
                $keterangan !== '' ? $keterangan : null,
            ]);

            $idAlat = (int) $pdo->lastInsertId();
            if ($initialUnits > 0) {
                AlatUnitModel::createUnits($idAlat, $initialUnits, $kondisi);
            }

            $pdo->commit();
            return $idAlat;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Memperbarui metadata jenis alat tanpa mengubah barcode unit yang sudah tercatat
     * dan tanpa memanipulasi stok master di luar mekanisme unit fisik.
     */
    public static function update(int $id, array $data): void
    {
        $pdo = Database::getConnection();
        $kode = trim((string) $data['kode_alat']);
        $barcode = trim((string) ($data['barcode'] ?? ''));
        $keterangan = trim((string) ($data['keterangan'] ?? ''));

        $stmt = $pdo->prepare(
            'UPDATE alat
             SET id_kategori = ?, kode_alat = ?, barcode = ?, nama_alat = ?, kondisi = ?, keterangan = ?
             WHERE id_alat = ?'
        );
        $stmt->execute([
            (int) $data['id_kategori'],
            $kode,
            $barcode !== '' ? $barcode : $kode,
            trim((string) $data['nama_alat']),
            (string) $data['kondisi'],
            $keterangan !== '' ? $keterangan : null,
            $id,
        ]);
    }

    public static function countRelatedTransactions(int $id): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM peminjaman WHERE id_alat = ?');
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn();
    }

    public static function delete(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM alat WHERE id_alat = ?');
        $stmt->execute([$id]);
    }

    public static function recentLoansForTool(int $idAlat, int $limit = 5): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT p.id_peminjaman, u.nama_lengkap AS peminjam, p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana, p.status
             FROM peminjaman p
             JOIN users u ON u.id_user = p.id_user
             WHERE p.id_alat = ?
             ORDER BY p.id_peminjaman DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $idAlat, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Mengambil semua data inventaris alat dari v_inventaris_alat untuk kebutuhan laporan/ekspor.
     */
    public static function forReport(array $filters): array
    {
        $pdo = Database::getConnection();
        $where = [];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(v.kode_alat LIKE ? OR COALESCE(v.barcode, "") LIKE ? OR v.nama_alat LIKE ?)';
            $term = '%' . trim((string) $filters['search']) . '%';
            array_push($params, $term, $term, $term);
        }
        if (!empty($filters['id_kategori'])) {
            $where[] = 'a.id_kategori = ?';
            $params[] = (int) $filters['id_kategori'];
        }
        if (!empty($filters['kondisi'])) {
            $where[] = 'v.kondisi = ?';
            $params[] = (string) $filters['kondisi'];
        }

        $whereSql = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';

        $sql = "SELECT v.id_alat, v.kode_alat, v.barcode, v.nama_alat, v.nama_kategori,
                       v.kondisi, v.stok_tersedia, v.sedang_dipinjam, v.unit_rusak, v.unit_nonaktif, v.total_aset, a.keterangan
                FROM v_inventaris_alat v
                JOIN alat a ON a.id_alat = v.id_alat
                {$whereSql}
                ORDER BY v.kode_alat ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
