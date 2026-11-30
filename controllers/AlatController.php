<?php
declare(strict_types=1);

final class AlatController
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
                'approve' => self::approveFromScan(),
                'reject' => self::rejectFromScan(),
                'process_return' => self::returnFromScan(),
                default => redirect('admin/alat.php'),
            };
        }

        $filters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'id_kategori' => (string) ($_GET['id_kategori'] ?? ''),
            'kondisi' => (string) ($_GET['kondisi'] ?? ''),
            'sort' => (string) ($_GET['sort'] ?? 'terbaru'),
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $pagination = AlatModel::paginate($filters, $page, 10);
        $categories = KategoriModel::all();
        $initialCode = trim((string) ($_GET['code'] ?? ''));

        render_admin_layout('admin/alat', [
            'pageTitle' => 'Data Alat & Scan Barcode',
            'activeMenu' => 'alat',
            'breadcrumbs' => [['label' => 'Data Alat']],
            'pageScripts' => ['assets/js/barcode.js', 'assets/js/pages.js', 'assets/js/scanner.js'],
            'filters' => $filters,
            'pagination' => $pagination,
            'tools' => $pagination['items'],
            'categories' => $categories,
            'initialCode' => $initialCode,
        ]);
    }

    private static function create(): void
    {
        $data = [
            'id_kategori' => (int) ($_POST['id_kategori'] ?? 0),
            'kode_alat' => strtoupper(trim((string) ($_POST['kode_alat'] ?? ''))),
            'barcode' => trim((string) ($_POST['barcode'] ?? '')),
            'nama_alat' => trim((string) ($_POST['nama_alat'] ?? '')),
            'stok' => $_POST['stok'] ?? '0',
            'kondisi' => (string) ($_POST['kondisi'] ?? 'baik'),
            'keterangan' => trim((string) ($_POST['keterangan'] ?? '')),
        ];

        $v = new Validator();
        $v->minInt('id_kategori', $data['id_kategori'], 1, 'Kategori')
            ->required('kode_alat', $data['kode_alat'], 'Kode alat')
            ->lengthBetween('kode_alat', $data['kode_alat'], 2, 20, 'Kode alat')
            ->maxLength('barcode', $data['barcode'], 30, 'Barcode')
            ->required('nama_alat', $data['nama_alat'], 'Nama alat')
            ->lengthBetween('nama_alat', $data['nama_alat'], 2, 100, 'Nama alat')
            ->minInt('stok', $data['stok'], 0, 'Stok')
            ->inEnum('kondisi', $data['kondisi'], ['baik', 'rusak ringan', 'rusak berat'], 'Kondisi')
            ->maxLength('keterangan', $data['keterangan'], 255, 'Keterangan');

        if ($v->passes() && !KategoriModel::findById($data['id_kategori'])) {
            $v->addError('id_kategori', 'Kategori yang dipilih tidak ditemukan.');
        }
        if ($v->passes() && AlatModel::existsKode($data['kode_alat'])) {
            $v->addError('kode_alat', 'Kode alat sudah digunakan.');
        }
        $effectiveBarcode = $data['barcode'] !== '' ? $data['barcode'] : $data['kode_alat'];
        if ($v->passes() && AlatModel::existsBarcode($effectiveBarcode)) {
            $v->addError('barcode', "Barcode '{$effectiveBarcode}' sudah terdaftar pada alat lain.");
        }

        if (!$v->passes()) {
            Flash::add('error', (string) $v->firstError());
            redirect('admin/alat.php');
        }

        try {
            $id = AlatModel::create($data);
            $unitCount = (int) $data['stok'];
            LogService::record(Auth::id(), 'TAMBAH ALAT', "Menambahkan alat {$data['kode_alat']} - {$data['nama_alat']} ({$unitCount} unit fisik)");
            Flash::add('success', "Alat '{$data['nama_alat']}' berhasil ditambahkan dengan {$unitCount} unit barcode otomatis (ID {$id}).");
        } catch (Throwable $e) {
            Flash::add('error', Database::friendlyError($e, 'Gagal menambahkan data alat.'));
        }

        redirect('admin/alat.php');
    }

    private static function update(): void
    {
        $id = (int) ($_POST['id_alat'] ?? 0);
        $existing = AlatModel::findById($id);
        if (!$existing) {
            Flash::add('error', 'Data alat tidak ditemukan.');
            redirect('admin/alat.php');
        }

        $data = [
            'id_kategori' => (int) ($_POST['id_kategori'] ?? 0),
            'kode_alat' => strtoupper(trim((string) ($_POST['kode_alat'] ?? ''))),
            'barcode' => trim((string) ($_POST['barcode'] ?? '')),
            'nama_alat' => trim((string) ($_POST['nama_alat'] ?? '')),
            'kondisi' => (string) ($_POST['kondisi'] ?? 'baik'),
            'keterangan' => trim((string) ($_POST['keterangan'] ?? '')),
        ];

        $v = new Validator();
        $v->minInt('id_kategori', $data['id_kategori'], 1, 'Kategori')
            ->required('kode_alat', $data['kode_alat'], 'Kode alat')
            ->lengthBetween('kode_alat', $data['kode_alat'], 2, 20, 'Kode alat')
            ->maxLength('barcode', $data['barcode'], 30, 'Barcode')
            ->required('nama_alat', $data['nama_alat'], 'Nama alat')
            ->lengthBetween('nama_alat', $data['nama_alat'], 2, 100, 'Nama alat')
            ->inEnum('kondisi', $data['kondisi'], ['baik', 'rusak ringan', 'rusak berat'], 'Kondisi')
            ->maxLength('keterangan', $data['keterangan'], 255, 'Keterangan');

        if ($v->passes() && !KategoriModel::findById($data['id_kategori'])) {
            $v->addError('id_kategori', 'Kategori yang dipilih tidak ditemukan.');
        }
        if ($v->passes() && AlatModel::existsKode($data['kode_alat'], $id)) {
            $v->addError('kode_alat', 'Kode alat sudah digunakan oleh alat lain.');
        }
        $effectiveBarcode = $data['barcode'] !== '' ? $data['barcode'] : $data['kode_alat'];
        if ($v->passes() && AlatModel::existsBarcode($effectiveBarcode, $id)) {
            $v->addError('barcode', "Barcode '{$effectiveBarcode}' sudah terdaftar pada alat lain.");
        }

        if (!$v->passes()) {
            Flash::add('error', (string) $v->firstError());
            redirect('admin/alat.php');
        }

        try {
            AlatModel::update($id, $data);
            LogService::record(Auth::id(), 'EDIT ALAT', "Memperbarui metadata alat {$data['kode_alat']} - {$data['nama_alat']}");
            Flash::add('success', "Data alat '{$data['nama_alat']}' berhasil diperbarui tanpa mengubah barcode unit.");
        } catch (Throwable $e) {
            Flash::add('error', Database::friendlyError($e, 'Gagal memperbarui data alat.'));
        }

        redirect('admin/alat.php');
    }

    private static function delete(): void
    {
        $id = (int) ($_POST['id_alat'] ?? 0);
        $existing = AlatModel::findById($id);
        if (!$existing) {
            Flash::add('error', 'Data alat tidak ditemukan.');
            redirect('admin/alat.php');
        }

        $relCount = AlatModel::countRelatedTransactions($id);
        if ($relCount > 0) {
            Flash::add('error', "Alat '{$existing['nama_alat']}' tidak dapat dihapus karena masih tercatat pada {$relCount} transaksi peminjaman.");
            redirect('admin/alat.php');
        }

        try {
            AlatModel::delete($id);
            LogService::record(Auth::id(), 'HAPUS ALAT', "Menghapus alat {$existing['kode_alat']} - {$existing['nama_alat']}");
            Flash::add('success', "Alat '{$existing['nama_alat']}' berhasil dihapus.");
        } catch (Throwable $e) {
            Flash::add('error', Database::friendlyError($e, 'Gagal menghapus alat.'));
        }

        redirect('admin/alat.php');
    }

    private static function approveFromScan(): void
    {
        $idPeminjaman = (int) ($_POST['id_peminjaman'] ?? 0);
        $catatan = trim((string) ($_POST['catatan'] ?? ''));
        $returnCode = trim((string) ($_POST['return_code'] ?? ''));
        $unitIds = isset($_POST['unit_ids']) && is_array($_POST['unit_ids']) ? $_POST['unit_ids'] : [];

        $res = PeminjamanService::approve($idPeminjaman, (int) Auth::id(), $catatan, $unitIds);
        Flash::add($res['ok'] ? 'success' : 'error', $res['message']);
        redirect('admin/alat.php' . ($returnCode !== '' ? '?code=' . urlencode($returnCode) . '#scanner-panel' : ''));
    }

    private static function rejectFromScan(): void
    {
        $idPeminjaman = (int) ($_POST['id_peminjaman'] ?? 0);
        $catatan = trim((string) ($_POST['catatan'] ?? ''));
        $returnCode = trim((string) ($_POST['return_code'] ?? ''));

        if ($catatan === '') {
            Flash::add('error', 'Catatan alasan penolakan wajib diisi.');
        } else {
            $res = PeminjamanService::reject($idPeminjaman, (int) Auth::id(), $catatan);
            Flash::add($res['ok'] ? 'success' : 'error', $res['message']);
        }
        redirect('admin/alat.php' . ($returnCode !== '' ? '?code=' . urlencode($returnCode) . '#scanner-panel' : ''));
    }

    private static function returnFromScan(): void
    {
        $idPeminjaman = (int) ($_POST['id_peminjaman'] ?? 0);
        $tglKembali = trim((string) ($_POST['tgl_kembali'] ?? date('Y-m-d')));
        $kondisi = (string) ($_POST['kondisi_kembali'] ?? 'baik');
        $catatan = trim((string) ($_POST['catatan'] ?? ''));
        $returnCode = trim((string) ($_POST['return_code'] ?? ''));

        $unitConditions = [];
        if (is_array($_POST['unit_kondisi'] ?? null)) {
            $rawNotes = is_array($_POST['unit_catatan'] ?? null) ? $_POST['unit_catatan'] : [];
            foreach ($_POST['unit_kondisi'] as $uid => $ukond) {
                $idUnit = (int) $uid;
                if ($idUnit > 0) {
                    $unitConditions[$idUnit] = [
                        'kondisi' => (string) $ukond,
                        'catatan' => trim((string) ($rawNotes[$uid] ?? '')),
                    ];
                }
            }
        }

        $v = new Validator();
        $v->minInt('id_peminjaman', $idPeminjaman, 1, 'Transaksi peminjaman')
            ->date('tgl_kembali', $tglKembali, 'Tanggal pengembalian')
            ->inEnum('kondisi_kembali', $kondisi, ['baik', 'rusak ringan', 'rusak berat'], 'Kondisi saat dikembalikan');

        if (!$v->passes()) {
            Flash::add('error', (string) $v->firstError());
        } else {
            $res = PengembalianService::processReturn($idPeminjaman, (int) Auth::id(), $tglKembali, $kondisi, $catatan, $unitConditions);
            Flash::add($res['ok'] ? 'success' : 'error', $res['message']);
        }

        redirect('admin/alat.php' . ($returnCode !== '' ? '?code=' . urlencode($returnCode) . '#scanner-panel' : ''));
    }
}
