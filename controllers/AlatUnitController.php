<?php
declare(strict_types=1);

final class AlatUnitController
{
    public static function handleRequest(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::requireValidRequest();
            $action = (string) ($_POST['action'] ?? '');
            match ($action) {
                'create_units' => self::createUnits(),
                'update_unit' => self::updateUnit(),
                'deactivate' => self::toggleActive(false),
                'activate' => self::toggleActive(true),
                default => self::redirectBack(),
            };
        }

        $idAlat = max(0, (int) ($_GET['id_alat'] ?? 0));
        $selectedTool = $idAlat > 0 ? AlatModel::findById($idAlat) : null;
        if ($idAlat > 0 && !$selectedTool) {
            Flash::add('error', 'Jenis alat tidak ditemukan.');
            redirect('admin/alat_units.php');
        }

        $filters = [
            'id_alat' => $idAlat > 0 ? (string) $idAlat : '',
            'search' => trim((string) ($_GET['search'] ?? '')),
            'status_unit' => (string) ($_GET['status_unit'] ?? ''),
            'kondisi_unit' => (string) ($_GET['kondisi_unit'] ?? ''),
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $pagination = AlatUnitModel::paginate($filters, $page, 15);
        $stats = AlatUnitModel::getStatsSummary($idAlat > 0 ? $idAlat : null);
        $tools = AlatModel::findForDropdown();

        render_admin_layout('admin/alat_units', [
            'pageTitle' => $selectedTool
                ? ('Kelola Unit — ' . $selectedTool['nama_alat'])
                : 'Manajemen Unit & Barcode Aset',
            'activeMenu' => 'alat',
            'breadcrumbs' => [
                ['label' => 'Data Alat', 'url' => 'admin/alat.php'],
                ['label' => $selectedTool ? ('Unit ' . $selectedTool['kode_alat']) : 'Semua Unit Barang'],
            ],
            'pageScripts' => ['assets/js/barcode.js', 'assets/js/pages.js'],
            'filters' => $filters,
            'selectedTool' => $selectedTool,
            'stats' => $stats,
            'pagination' => $pagination,
            'units' => $pagination['items'],
            'tools' => $tools,
        ]);
    }

    private static function redirectBack(?int $fallbackAlatId = null): never
    {
        $returnIdAlat = (int) ($_POST['return_id_alat'] ?? ($fallbackAlatId ?? 0));
        $search = trim((string) ($_POST['return_search'] ?? ''));
        $status = trim((string) ($_POST['return_status'] ?? ''));
        $kondisi = trim((string) ($_POST['return_kondisi'] ?? ''));

        $qs = array_filter([
            'id_alat' => $returnIdAlat > 0 ? $returnIdAlat : null,
            'search' => $search !== '' ? $search : null,
            'status_unit' => $status !== '' ? $status : null,
            'kondisi_unit' => $kondisi !== '' ? $kondisi : null,
        ], static fn(mixed $v): bool => $v !== null);

        $suffix = $qs !== [] ? ('?' . http_build_query($qs)) : '';
        redirect('admin/alat_units.php' . $suffix);
    }

    private static function createUnits(): void
    {
        $idAlat = (int) ($_POST['id_alat'] ?? 0);
        $qty = (int) ($_POST['jumlah_unit'] ?? 0);
        $kondisi = (string) ($_POST['kondisi_unit'] ?? 'baik');
        $catatan = trim((string) ($_POST['catatan'] ?? ''));

        $v = new Validator();
        $v->minInt('id_alat', $idAlat, 1, 'Jenis alat')
            ->minInt('jumlah_unit', $qty, 1, 'Jumlah unit')
            ->inEnum('kondisi_unit', $kondisi, AlatUnitModel::VALID_KONDISI, 'Kondisi unit')
            ->maxLength('catatan', $catatan, 255, 'Catatan');

        if ($qty > 200) {
            $v->addError('jumlah_unit', 'Penambahan massal maksimal 200 unit dalam satu kali proses.');
        }

        if (!$v->passes()) {
            Flash::add('error', (string) $v->firstError());
            self::redirectBack($idAlat);
        }

        try {
            $tool = AlatModel::findById($idAlat);
            if (!$tool) {
                throw new RuntimeException('Data alat tidak ditemukan.');
            }
            $created = AlatUnitModel::createUnits($idAlat, $qty, $kondisi, $catatan !== '' ? $catatan : null);
            $firstCode = $created[0]['barcode'] ?? '';
            $lastCode = $created[count($created) - 1]['barcode'] ?? '';
            $rangeInfo = count($created) > 1 ? "{$firstCode} s.d. {$lastCode}" : $firstCode;

            LogService::record(
                Auth::id(),
                'TAMBAH UNIT ALAT',
                "Menambahkan {$qty} unit {$tool['kode_alat']} - {$tool['nama_alat']} ({$rangeInfo})"
            );
            Flash::add('success', "Berhasil menambahkan {$qty} unit baru dengan barcode {$rangeInfo}.");
        } catch (Throwable $e) {
            Flash::add('error', Database::friendlyError($e, 'Gagal menambahkan unit barang baru.'));
        }

        self::redirectBack($idAlat);
    }

    private static function updateUnit(): void
    {
        $idUnit = (int) ($_POST['id_unit'] ?? 0);
        $kondisi = (string) ($_POST['kondisi_unit'] ?? 'baik');
        $statusReq = trim((string) ($_POST['status_unit'] ?? ''));
        $catatan = trim((string) ($_POST['catatan'] ?? ''));

        $v = new Validator();
        $v->minInt('id_unit', $idUnit, 1, 'Unit barang')
            ->inEnum('kondisi_unit', $kondisi, AlatUnitModel::VALID_KONDISI, 'Kondisi unit')
            ->maxLength('catatan', $catatan, 255, 'Catatan');

        if (!$v->passes()) {
            Flash::add('error', (string) $v->firstError());
            self::redirectBack();
        }

        try {
            $existing = AlatUnitModel::findById($idUnit);
            if (!$existing) {
                throw new RuntimeException('Unit barang tidak ditemukan.');
            }

            $status = $statusReq === AlatUnitModel::STATUS_TIDAK_AKTIF ? AlatUnitModel::STATUS_TIDAK_AKTIF : null;
            $updated = AlatUnitModel::updateUnit($idUnit, $kondisi, $status, $catatan !== '' ? $catatan : null);

            LogService::record(
                Auth::id(),
                'EDIT UNIT ALAT',
                "Memperbarui unit {$updated['barcode']} -> kondisi {$updated['kondisi_unit']}, status {$updated['status_unit']}"
            );
            Flash::add('success', "Unit {$updated['barcode']} berhasil diperbarui.");
        } catch (Throwable $e) {
            Flash::add('error', Database::friendlyError($e, 'Gagal memperbarui kondisi/status unit.'));
        }

        self::redirectBack();
    }

    private static function toggleActive(bool $active): void
    {
        $idUnit = (int) ($_POST['id_unit'] ?? 0);
        if ($idUnit < 1) {
            Flash::add('error', 'Unit barang tidak valid.');
            self::redirectBack();
        }

        try {
            $res = AlatUnitModel::setActiveState($idUnit, $active);
            $aksiLabel = $active ? 'AKTIFKAN UNIT ALAT' : 'NONAKTIFKAN UNIT ALAT';
            $pesan = $active
                ? "Unit {$res['barcode']} berhasil diaktifkan kembali (status: {$res['status_unit']})."
                : "Unit {$res['barcode']} berhasil dinonaktifkan. Barcode tetap tersimpan permanen di arsip.";
            LogService::record(Auth::id(), $aksiLabel, "Mengubah status aktif unit {$res['barcode']} -> {$res['status_unit']}");
            Flash::add('success', $pesan);
        } catch (Throwable $e) {
            Flash::add('error', Database::friendlyError($e, 'Gagal mengubah status aktif unit.'));
        }

        self::redirectBack();
    }
}
