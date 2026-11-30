<?php
declare(strict_types=1);

final class KategoriController
{
    public static function handleRequest(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::requireValidRequest();
            $action = (string) ($_POST['action'] ?? '');
            match ($action) {
                'create' => self::create(),
                'update' => self::update(),
                'delete' => self::delete(),
                default => redirect('admin/kategori.php'),
            };
        }

        $search = trim((string) ($_GET['search'] ?? ''));
        $categories = KategoriModel::all($search);

        render_admin_layout('admin/kategori', [
            'pageTitle' => 'Kategori Alat',
            'activeMenu' => 'kategori',
            'breadcrumbs' => [['label' => 'Kategori Alat']],
            'pageScripts' => ['assets/js/pages.js'],
            'search' => $search,
            'categories' => $categories,
        ]);
    }

    private static function create(): void
    {
        $nama = trim((string) ($_POST['nama_kategori'] ?? ''));
        $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));

        $v = new Validator();
        $v->required('nama_kategori', $nama, 'Nama kategori')
            ->lengthBetween('nama_kategori', $nama, 2, 50, 'Nama kategori')
            ->maxLength('deskripsi', $deskripsi, 255, 'Deskripsi');

        if ($v->passes() && KategoriModel::existsName($nama)) {
            $v->addError('nama_kategori', 'Nama kategori sudah terdaftar.');
        }

        if (!$v->passes()) {
            Flash::add('error', (string) $v->firstError());
            redirect('admin/kategori.php');
        }

        try {
            $id = KategoriModel::create($nama, $deskripsi);
            LogService::record(Auth::id(), 'TAMBAH KATEGORI', "Menambahkan kategori '{$nama}' (ID {$id})");
            Flash::add('success', "Kategori '{$nama}' berhasil ditambahkan.");
        } catch (Throwable $e) {
            Flash::add('error', Database::friendlyError($e, 'Gagal menambahkan kategori.'));
        }

        redirect('admin/kategori.php');
    }

    private static function update(): void
    {
        $id = (int) ($_POST['id_kategori'] ?? 0);
        $existing = KategoriModel::findById($id);
        if (!$existing) {
            Flash::add('error', 'Kategori tidak ditemukan.');
            redirect('admin/kategori.php');
        }

        $nama = trim((string) ($_POST['nama_kategori'] ?? ''));
        $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));

        $v = new Validator();
        $v->required('nama_kategori', $nama, 'Nama kategori')
            ->lengthBetween('nama_kategori', $nama, 2, 50, 'Nama kategori')
            ->maxLength('deskripsi', $deskripsi, 255, 'Deskripsi');

        if ($v->passes() && KategoriModel::existsName($nama, $id)) {
            $v->addError('nama_kategori', 'Nama kategori sudah terdaftar.');
        }

        if (!$v->passes()) {
            Flash::add('error', (string) $v->firstError());
            redirect('admin/kategori.php');
        }

        try {
            KategoriModel::update($id, $nama, $deskripsi);
            LogService::record(Auth::id(), 'EDIT KATEGORI', "Memperbarui kategori ID {$id} menjadi '{$nama}'");
            Flash::add('success', "Kategori '{$nama}' berhasil diperbarui.");
        } catch (Throwable $e) {
            Flash::add('error', Database::friendlyError($e, 'Gagal memperbarui kategori.'));
        }

        redirect('admin/kategori.php');
    }

    private static function delete(): void
    {
        $id = (int) ($_POST['id_kategori'] ?? 0);
        $existing = KategoriModel::findById($id);
        if (!$existing) {
            Flash::add('error', 'Kategori tidak ditemukan.');
            redirect('admin/kategori.php');
        }

        $countAlat = KategoriModel::countAlat($id);
        if ($countAlat > 0) {
            Flash::add('error', "Kategori '{$existing['nama_kategori']}' tidak dapat dihapus karena masih memiliki {$countAlat} alat terdaftar.");
            redirect('admin/kategori.php');
        }

        try {
            KategoriModel::delete($id);
            LogService::record(Auth::id(), 'HAPUS KATEGORI', "Menghapus kategori '{$existing['nama_kategori']}' (ID {$id})");
            Flash::add('success', "Kategori '{$existing['nama_kategori']}' berhasil dihapus.");
        } catch (Throwable $e) {
            Flash::add('error', Database::friendlyError($e, 'Gagal menghapus kategori.'));
        }

        redirect('admin/kategori.php');
    }
}
