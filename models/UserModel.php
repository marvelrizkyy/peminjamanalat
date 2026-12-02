<?php
declare(strict_types=1);

final class UserModel
{
    public static function paginate(array $filters, int $page = 1, int $perPage = 10): array
    {
        $pdo = Database::getConnection();
        $where = [];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(u.nama_lengkap LIKE ? OR u.username LIKE ? OR COALESCE(u.no_telp, "") LIKE ?)';
            $term = '%' . trim((string) $filters['search']) . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }
        if (!empty($filters['role'])) {
            $where[] = 'u.role = ?';
            $params[] = (string) $filters['role'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'u.status = ?';
            $params[] = (string) $filters['status'];
        }

        $whereSql = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM users u {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT u.id_user, u.nama_lengkap, u.username, u.role, u.no_telp, u.status, u.created_at,
                       fn_pinjam_aktif(u.id_user) AS pinjam_aktif
                FROM users u
                {$whereSql}
                ORDER BY u.id_user DESC
                LIMIT ? OFFSET ?";

        $stmt = $pdo->prepare($sql);
        $idx = 1;
        foreach ($params as $val) {
            $stmt->bindValue($idx++, $val, PDO::PARAM_STR);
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
            'SELECT id_user, nama_lengkap, username, role, no_telp, status, created_at,
                    fn_pinjam_aktif(id_user) AS pinjam_aktif
             FROM users
             WHERE id_user = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findForDropdown(?string $role = null): array
    {
        $pdo = Database::getConnection();
        if ($role !== null && $role !== '') {
            $stmt = $pdo->prepare('SELECT id_user, nama_lengkap, username, role FROM users WHERE role = ? ORDER BY nama_lengkap ASC');
            $stmt->execute([$role]);
            return $stmt->fetchAll();
        }
        return $pdo->query('SELECT id_user, nama_lengkap, username, role FROM users ORDER BY nama_lengkap ASC')->fetchAll();
    }

    public static function findActiveBorrowersForDropdown(): array
    {
        $pdo = Database::getConnection();
        return $pdo->query(
            "SELECT id_user, nama_lengkap, username
             FROM users
             WHERE role = 'peminjam' AND status = 'aktif'
             ORDER BY nama_lengkap ASC"
        )->fetchAll();
    }

    public static function existsUsername(string $username, ?int $excludeId = null): bool
    {
        $pdo = Database::getConnection();
        if ($excludeId !== null) {
            $stmt = $pdo->prepare('SELECT 1 FROM users WHERE username = ? AND id_user <> ? LIMIT 1');
            $stmt->execute([$username, $excludeId]);
        } else {
            $stmt = $pdo->prepare('SELECT 1 FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
        }
        return (bool) $stmt->fetchColumn();
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO users (nama_lengkap, username, password, role, no_telp, status)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            trim((string) $data['nama_lengkap']),
            trim((string) $data['username']),
            password_hash((string) $data['password'], PASSWORD_DEFAULT),
            (string) $data['role'],
            trim((string) ($data['no_telp'] ?? '')) !== '' ? trim((string) $data['no_telp']) : null,
            (string) $data['status'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $pdo = Database::getConnection();
        $noTelp = trim((string) ($data['no_telp'] ?? '')) !== '' ? trim((string) $data['no_telp']) : null;

        if (!empty($data['password'])) {
            $stmt = $pdo->prepare(
                'UPDATE users
                 SET nama_lengkap = ?, username = ?, password = ?, role = ?, no_telp = ?, status = ?
                 WHERE id_user = ?'
            );
            $stmt->execute([
                trim((string) $data['nama_lengkap']),
                trim((string) $data['username']),
                password_hash((string) $data['password'], PASSWORD_DEFAULT),
                (string) $data['role'],
                $noTelp,
                (string) $data['status'],
                $id,
            ]);
        } else {
            $stmt = $pdo->prepare(
                'UPDATE users
                 SET nama_lengkap = ?, username = ?, role = ?, no_telp = ?, status = ?
                 WHERE id_user = ?'
            );
            $stmt->execute([
                trim((string) $data['nama_lengkap']),
                trim((string) $data['username']),
                (string) $data['role'],
                $noTelp,
                (string) $data['status'],
                $id,
            ]);
        }
    }

    public static function updateStatus(int $id, string $status): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE users SET status = ? WHERE id_user = ?');
        $stmt->execute([$status, $id]);
    }

    public static function updateProfile(int $id, string $namaLengkap, string $username, ?string $noTelp): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE users SET nama_lengkap = ?, username = ?, no_telp = ? WHERE id_user = ?');
        $stmt->execute([
            trim($namaLengkap),
            trim($username),
            $noTelp !== null && trim($noTelp) !== '' ? trim($noTelp) : null,
            $id,
        ]);
    }

    public static function verifyAndChangePassword(int $id, string $currentPassword, string $newPassword): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT password FROM users WHERE id_user = ? LIMIT 1');
        $stmt->execute([$id]);
        $hash = $stmt->fetchColumn();

        if (!is_string($hash) || !password_verify($currentPassword, $hash)) {
            return ['ok' => false, 'message' => 'Password lama tidak sesuai.'];
        }

        $upd = $pdo->prepare('UPDATE users SET password = ? WHERE id_user = ?');
        $upd->execute([password_hash($newPassword, PASSWORD_DEFAULT), $id]);

        return ['ok' => true, 'message' => 'Password berhasil diperbarui.'];
    }

    public static function countActiveAdmins(?int $excludeId = null): int
    {
        $pdo = Database::getConnection();
        if ($excludeId !== null) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'aktif' AND id_user <> ?");
            $stmt->execute([$excludeId]);
            return (int) $stmt->fetchColumn();
        }
        return (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'aktif'")->fetchColumn();
    }

    public static function countRelatedTransactions(int $id): array
    {
        $pdo = Database::getConnection();
        $s1 = $pdo->prepare('SELECT COUNT(*) FROM peminjaman WHERE id_user = ?');
        $s1->execute([$id]);
        $asPeminjam = (int) $s1->fetchColumn();

        $s2 = $pdo->prepare('SELECT COUNT(*) FROM peminjaman WHERE id_petugas = ?');
        $s2->execute([$id]);
        $asPetugasPinjam = (int) $s2->fetchColumn();

        $s3 = $pdo->prepare('SELECT COUNT(*) FROM pengembalian WHERE id_petugas = ?');
        $s3->execute([$id]);
        $asPetugasKembali = (int) $s3->fetchColumn();

        return [
            'as_peminjam' => $asPeminjam,
            'as_petugas_pinjam' => $asPetugasPinjam,
            'as_petugas_kembali' => $asPetugasKembali,
            'blocking' => ($asPeminjam + $asPetugasKembali) > 0,
        ];
    }

    public static function delete(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM users WHERE id_user = ?');
        $stmt->execute([$id]);
    }

    public static function recentLoansByUser(int $idUser, int $limit = 5): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT p.id_peminjaman, a.nama_alat, p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana, p.status
             FROM peminjaman p
             JOIN alat a ON a.id_alat = p.id_alat
             WHERE p.id_user = ?
             ORDER BY p.id_peminjaman DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $idUser, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
