<?php
declare(strict_types=1);

final class KategoriModel
{
    public static function all(?string $search = null): array
    {
        $pdo = Database::getConnection();
        $where = '';
        $params = [];
        if ($search !== null && trim($search) !== '') {
            $where = 'WHERE k.nama_kategori LIKE ? OR COALESCE(k.deskripsi, "") LIKE ?';
            $term = '%' . trim($search) . '%';
            $params = [$term, $term];
        }

        $sql = "SELECT k.id_kategori, k.nama_kategori, k.deskripsi,
                       COUNT(a.id_alat) AS jumlah_alat,
                       COALESCE(SUM(a.stok), 0) AS total_stok
                FROM kategori k
                LEFT JOIN alat a ON a.id_kategori = k.id_kategori
                {$where}
                GROUP BY k.id_kategori, k.nama_kategori, k.deskripsi
                ORDER BY k.nama_kategori ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT k.id_kategori, k.nama_kategori, k.deskripsi, COUNT(a.id_alat) AS jumlah_alat
             FROM kategori k
             LEFT JOIN alat a ON a.id_kategori = k.id_kategori
             WHERE k.id_kategori = ?
             GROUP BY k.id_kategori, k.nama_kategori, k.deskripsi
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function existsName(string $name, ?int $excludeId = null): bool
    {
        $pdo = Database::getConnection();
        if ($excludeId !== null) {
            $stmt = $pdo->prepare('SELECT 1 FROM kategori WHERE nama_kategori = ? AND id_kategori <> ? LIMIT 1');
            $stmt->execute([$name, $excludeId]);
        } else {
            $stmt = $pdo->prepare('SELECT 1 FROM kategori WHERE nama_kategori = ? LIMIT 1');
            $stmt->execute([$name]);
        }
        return (bool) $stmt->fetchColumn();
    }

    public static function create(string $namaKategori, ?string $deskripsi): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)');
        $stmt->execute([
            trim($namaKategori),
            $deskripsi !== null && trim($deskripsi) !== '' ? trim($deskripsi) : null,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, string $namaKategori, ?string $deskripsi): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE kategori SET nama_kategori = ?, deskripsi = ? WHERE id_kategori = ?');
        $stmt->execute([
            trim($namaKategori),
            $deskripsi !== null && trim($deskripsi) !== '' ? trim($deskripsi) : null,
            $id,
        ]);
    }

    public static function countAlat(int $id): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM alat WHERE id_kategori = ?');
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn();
    }

    public static function delete(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM kategori WHERE id_kategori = ?');
        $stmt->execute([$id]);
    }
}
