<?php
declare(strict_types=1);

final class UserController
{
    public static function handleRequest(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::requireValidRequest();
            $action = (string) ($_POST['action'] ?? '');
            match ($action) {
                'create' => self::create(),
                'update' => self::update(),
                'toggle_status' => self::toggleStatus(),
                'delete' => self::delete(),
                default => redirect('admin/users.php'),
            };
        }

        $filters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'role' => (string) ($_GET['role'] ?? ''),
            'status' => (string) ($_GET['status'] ?? ''),
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $pagination = UserModel::paginate($filters, $page, 10);

        render_admin_layout('admin/users', [
            'pageTitle' => 'Data Pengguna',
            'activeMenu' => 'users',
            'breadcrumbs' => [['label' => 'Data Pengguna']],
            'pageScripts' => ['assets/js/pages.js'],
            'filters' => $filters,
            'pagination' => $pagination,
            'users' => $pagination['items'],
            'currentAdminId' => Auth::id(),
        ]);
    }

    private static function create(): void
    {
        $data = [
            'nama_lengkap' => trim((string) ($_POST['nama_lengkap'] ?? '')),
            'username' => trim((string) ($_POST['username'] ?? '')),
            'password' => (string) ($_POST['password'] ?? ''),
            'role' => (string) ($_POST['role'] ?? 'peminjam'),
            'no_telp' => trim((string) ($_POST['no_telp'] ?? '')),
            'status' => (string) ($_POST['status'] ?? 'aktif'),
        ];

        $v = new Validator();
        $v->required('nama_lengkap', $data['nama_lengkap'], 'Nama lengkap')
            ->lengthBetween('nama_lengkap', $data['nama_lengkap'], 2, 100, 'Nama lengkap')
            ->required('username', $data['username'], 'Username')
            ->username('username', $data['username'])
            ->required('password', $data['password'], 'Password')
            ->lengthBetween('password', $data['password'], 8, 72, 'Password')
            ->inEnum('role', $data['role'], ['admin', 'petugas', 'peminjam'], 'Role')
            ->phone('no_telp', $data['no_telp'])
            ->inEnum('status', $data['status'], ['aktif', 'nonaktif'], 'Status');

        if ($v->passes() && UserModel::existsUsername($data['username'])) {
            $v->addError('username', 'Username sudah digunakan oleh pengguna lain.');
        }

        if (!$v->passes()) {
            Flash::add('error', (string) $v->firstError());
            redirect('admin/users.php');
        }

        try {
            $newId = UserModel::create($data);
            LogService::record(Auth::id(), 'TAMBAH PENGGUNA', "Menambahkan pengguna {$data['username']} ({$data['role']}) ID {$newId}");
            Flash::add('success', "Pengguna '{$data['nama_lengkap']}' berhasil ditambahkan.");
        } catch (Throwable $e) {
            Flash::add('error', Database::friendlyError($e, 'Gagal menambahkan pengguna.'));
        }

        redirect('admin/users.php');
    }

    private static function update(): void
    {
        $id = (int) ($_POST['id_user'] ?? 0);
        $existing = UserModel::findById($id);
        if (!$existing) {
            Flash::add('error', 'Data pengguna tidak ditemukan.');
            redirect('admin/users.php');
        }

        $data = [
            'nama_lengkap' => trim((string) ($_POST['nama_lengkap'] ?? '')),
            'username' => trim((string) ($_POST['username'] ?? '')),
            'password' => (string) ($_POST['password'] ?? ''),
            'role' => (string) ($_POST['role'] ?? $existing['role']),
            'no_telp' => trim((string) ($_POST['no_telp'] ?? '')),
            'status' => (string) ($_POST['status'] ?? $existing['status']),
        ];

        $v = new Validator();
        $v->required('nama_lengkap', $data['nama_lengkap'], 'Nama lengkap')
            ->lengthBetween('nama_lengkap', $data['nama_lengkap'], 2, 100, 'Nama lengkap')
            ->required('username', $data['username'], 'Username')
            ->username('username', $data['username'])
            ->inEnum('role', $data['role'], ['admin', 'petugas', 'peminjam'], 'Role')
            ->phone('no_telp', $data['no_telp'])
            ->inEnum('status', $data['status'], ['aktif', 'nonaktif'], 'Status');

        if ($data['password'] !== '') {
            $v->lengthBetween('password', $data['password'], 8, 72, 'Password baru');
        }
        if ($v->passes() && UserModel::existsUsername($data['username'], $id)) {
            $v->addError('username', 'Username sudah digunakan oleh pengguna lain.');
        }

        // Lindungi admin aktif terakhir dan akun admin yang sedang login
        if ($id === Auth::id() && ($data['role'] !== 'admin' || $data['status'] !== 'aktif')) {
            $v->addError('status', 'Anda tidak dapat menurunkan role atau menonaktifkan akun yang sedang Anda gunakan.');
        } elseif ($existing['role'] === 'admin' && $existing['status'] === 'aktif' && ($data['role'] !== 'admin' || $data['status'] !== 'aktif')) {
            if (UserModel::countActiveAdmins($id) === 0) {
                $v->addError('role', 'Harus selalu ada minimal satu akun Admin yang aktif.');
            }
        }

        if (!$v->passes()) {
            Flash::add('error', (string) $v->firstError());
            redirect('admin/users.php');
        }

        try {
            UserModel::update($id, $data);
            if ($id === Auth::id()) {
                Auth::refreshFromDatabase();
            }
            LogService::record(Auth::id(), 'EDIT PENGGUNA', "Memperbarui pengguna ID {$id} ({$data['username']})");
            Flash::add('success', "Data pengguna '{$data['nama_lengkap']}' berhasil diperbarui.");
        } catch (Throwable $e) {
            Flash::add('error', Database::friendlyError($e, 'Gagal memperbarui data pengguna.'));
        }

        redirect('admin/users.php');
    }

    private static function toggleStatus(): void
    {
        $id = (int) ($_POST['id_user'] ?? 0);
        $existing = UserModel::findById($id);
        if (!$existing) {
            Flash::add('error', 'Data pengguna tidak ditemukan.');
            redirect('admin/users.php');
        }

        if ($id === Auth::id()) {
            Flash::add('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            redirect('admin/users.php');
        }

        $nextStatus = $existing['status'] === 'aktif' ? 'nonaktif' : 'aktif';
        if ($existing['role'] === 'admin' && $nextStatus === 'nonaktif' && UserModel::countActiveAdmins($id) === 0) {
            Flash::add('error', 'Tidak dapat menonaktifkan satu-satunya akun Admin aktif.');
            redirect('admin/users.php');
        }

        try {
            UserModel::updateStatus($id, $nextStatus);
            LogService::record(Auth::id(), 'UBAH STATUS PENGGUNA', "Mengubah status {$existing['username']} menjadi {$nextStatus}");
            Flash::add('success', "Status pengguna '{$existing['nama_lengkap']}' diubah menjadi {$nextStatus}.");
        } catch (Throwable $e) {
            Flash::add('error', Database::friendlyError($e, 'Gagal mengubah status pengguna.'));
        }

        redirect('admin/users.php');
    }

    private static function delete(): void
    {
        $id = (int) ($_POST['id_user'] ?? 0);
        $existing = UserModel::findById($id);
        if (!$existing) {
            Flash::add('error', 'Data pengguna tidak ditemukan.');
            redirect('admin/users.php');
        }

        if ($id === Auth::id()) {
            Flash::add('error', 'Anda tidak dapat menghapus akun yang sedang aktif digunakan.');
            redirect('admin/users.php');
        }

        if ($existing['role'] === 'admin' && $existing['status'] === 'aktif' && UserModel::countActiveAdmins($id) === 0) {
            Flash::add('error', 'Tidak dapat menghapus satu-satunya akun Admin aktif.');
            redirect('admin/users.php');
        }

        $rel = UserModel::countRelatedTransactions($id);
        if ($rel['blocking']) {
            Flash::add(
                'error',
                "Pengguna '{$existing['nama_lengkap']}' tidak dapat dihapus karena terkait dengan {$rel['as_peminjam']} transaksi peminjaman dan {$rel['as_petugas_kembali']} transaksi pengembalian. Gunakan opsi nonaktifkan akun."
            );
            redirect('admin/users.php');
        }

        try {
            UserModel::delete($id);
            LogService::record(Auth::id(), 'HAPUS PENGGUNA', "Menghapus pengguna {$existing['username']} (ID {$id})");
            Flash::add('success', "Pengguna '{$existing['nama_lengkap']}' berhasil dihapus.");
        } catch (Throwable $e) {
            Flash::add('error', Database::friendlyError($e, 'Gagal menghapus pengguna.'));
        }

        redirect('admin/users.php');
    }
}
