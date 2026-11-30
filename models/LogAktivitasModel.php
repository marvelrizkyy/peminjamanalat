<?php
declare(strict_types=1);

final class LogAktivitasModel
{
    public static function paginate(array $filters, int $page = 1, int $perPage = 15): array
    {
        $pdo = Database::getConnection();
        [$whereSql, $params] = self::buildFilterQuery($filters);

        $countSql = "SELECT COUNT(*)
                     FROM log_aktivitas l
                     LEFT JOIN users u ON u.id_user = l.id_user
                     {$whereSql}";
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT l.id_log, l.id_user, l.aktivitas, l.keterangan, l.waktu,
                       COALESCE(u.nama_lengkap, 'Sistem / Pengguna Dihapus') AS nama_user,
                       u.username, u.role
                FROM log_aktivitas l
                LEFT JOIN users u ON u.id_user = l.id_user
                {$whereSql}
                ORDER BY l.waktu DESC, l.id_log DESC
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

    public static function distinctActivities(): array
    {
        $pdo = Database::getConnection();
        return $pdo->query('SELECT DISTINCT aktivitas FROM log_aktivitas ORDER BY aktivitas ASC')->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function forReport(array $filters): array
    {
        $pdo = Database::getConnection();
        [$whereSql, $params] = self::buildFilterQuery($filters);

        $sql = "SELECT l.id_log, l.aktivitas, l.keterangan, l.waktu,
                       COALESCE(u.nama_lengkap, 'Sistem / Pengguna Dihapus') AS nama_user,
                       COALESCE(u.role, '-') AS role
                FROM log_aktivitas l
                LEFT JOIN users u ON u.id_user = l.id_user
                {$whereSql}
                ORDER BY l.waktu DESC, l.id_log DESC";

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
            $where[] = '(l.aktivitas LIKE ? OR COALESCE(l.keterangan, "") LIKE ? OR COALESCE(u.nama_lengkap, "") LIKE ?)';
            array_push($params, $term, $term, $term);
        }
        if (!empty($filters['id_user'])) {
            $where[] = 'l.id_user = ?';
            $params[] = (int) $filters['id_user'];
        }
        if (!empty($filters['aktivitas'])) {
            $where[] = 'l.aktivitas = ?';
            $params[] = (string) $filters['aktivitas'];
        }
        if (!empty($filters['tgl_awal'])) {
            $where[] = 'DATE(l.waktu) >= ?';
            $params[] = (string) $filters['tgl_awal'];
        }
        if (!empty($filters['tgl_akhir'])) {
            $where[] = 'DATE(l.waktu) <= ?';
            $params[] = (string) $filters['tgl_akhir'];
        }

        $whereSql = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';
        return [$whereSql, $params];
    }
}
