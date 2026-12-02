<?php
declare(strict_types=1);

final class PeminjamanOfflineController
{
    public static function handleRequest(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::requireValidRequest();
            self::process();
        }

        render_portal_layout(Auth::ROLE_PETUGAS, 'petugas/peminjaman_offline', [
            'pageTitle' => 'Peminjaman Offline',
            'topbarHeading' => 'Portal Operasional Petugas',
            'activeMenu' => 'peminjaman-offline',
            'breadcrumbs' => [
                ['label' => 'Peminjaman & Verifikasi', 'url' => 'petugas/peminjaman.php'],
                ['label' => 'Peminjaman Offline'],
            ],
            'pageScripts' => ['assets/js/peminjaman_offline.js'],
            'activePeminjamList' => UserModel::findActiveBorrowersForDropdown(),
        ]);
    }

    private static function process(): void
    {
        $idUserInput = $_POST['id_user'] ?? '';
        $idUser = (int) $idUserInput;
        $tglPinjam = trim((string) ($_POST['tgl_pinjam'] ?? ''));
        $tglKembali = trim((string) ($_POST['tgl_kembali_rencana'] ?? ''));
        $catatan = trim((string) ($_POST['catatan'] ?? ''));
        $rawUnitIds = $_POST['unit_ids'] ?? [];

        $v = new Validator();
        $v->minInt('id_user', $idUserInput, 1, 'Peminjam')
            ->required('tgl_pinjam', $tglPinjam, 'Tanggal pinjam')
            ->date('tgl_pinjam', $tglPinjam, 'Tanggal pinjam')
            ->required('tgl_kembali_rencana', $tglKembali, 'Rencana tanggal kembali')
            ->date('tgl_kembali_rencana', $tglKembali, 'Rencana tanggal kembali')
            ->maxLength('catatan', $catatan, 230, 'Catatan');

        if ($tglPinjam !== '' && $tglPinjam < date('Y-m-d')) {
            $v->addError('tgl_pinjam', 'Tanggal pinjam tidak boleh lebih awal dari hari ini.');
        }

        if (!is_array($rawUnitIds) || $rawUnitIds === []) {
            $v->addError('unit_ids', 'Scan minimal satu barcode unit yang akan dipinjam.');
        }

        if (!$v->passes()) {
            Flash::add('error', (string) $v->firstError());
            redirect('petugas/peminjaman_offline.php');
        }

        $unitIds = [];
        foreach ($rawUnitIds as $rawUnitId) {
            if (!is_scalar($rawUnitId) || filter_var($rawUnitId, FILTER_VALIDATE_INT) === false || (int) $rawUnitId < 1) {
                Flash::add('error', 'Daftar unit yang dipilih tidak valid. Silakan scan ulang barcode.');
                redirect('petugas/peminjaman_offline.php');
            }
            $unitIds[] = (int) $rawUnitId;
        }

        if (count(array_unique($unitIds)) !== count($unitIds)) {
            Flash::add('error', 'Barcode unit yang sama tidak dapat diproses lebih dari sekali.');
            redirect('petugas/peminjaman_offline.php');
        }

        $borrower = UserModel::findById($idUser);
        if (!$borrower || $borrower['role'] !== Auth::ROLE_PEMINJAM || $borrower['status'] !== 'aktif') {
            Flash::add('error', 'Peminjam tidak ditemukan atau akunnya tidak aktif.');
            redirect('petugas/peminjaman_offline.php');
        }

        $units = AlatUnitModel::findByIds($unitIds);
        if (count($units) !== count($unitIds)) {
            Flash::add('error', 'Ada barcode unit yang tidak ditemukan. Silakan scan ulang.');
            redirect('petugas/peminjaman_offline.php');
        }

        $idAlat = (int) $units[0]['id_alat'];
        foreach ($units as $unit) {
            if ((int) $unit['id_alat'] !== $idAlat) {
                Flash::add('error', 'Satu transaksi hanya dapat berisi unit dari jenis alat yang sama.');
                redirect('petugas/peminjaman_offline.php');
            }
            if ($unit['status_unit'] !== AlatUnitModel::STATUS_TERSEDIA || $unit['kondisi_unit'] !== 'baik') {
                Flash::add('error', "Unit {$unit['barcode']} tidak tersedia atau kondisinya tidak baik. Scan unit lain.");
                redirect('petugas/peminjaman_offline.php');
            }
        }

        $note = 'Peminjaman offline';
        if ($catatan !== '') {
            $note .= ': ' . $catatan;
        }

        $submission = PeminjamanService::submit(
            $idUser,
            $idAlat,
            count($unitIds),
            $tglPinjam,
            $tglKembali,
            $note
        );
        $loanId = (int) ($submission['id_peminjaman'] ?? 0);

        if (!$submission['ok'] || $loanId <= 0) {
            Flash::add('error', $submission['ok'] ? 'Transaksi peminjaman tidak berhasil dibuat.' : $submission['message']);
            redirect('petugas/peminjaman_offline.php');
        }

        $approval = PeminjamanService::approve($loanId, (int) Auth::id(), null, $unitIds);
        if (!$approval['ok']) {
            $cleanup = PeminjamanService::cancelByUser($loanId, $idUser);
            $message = $approval['message'];
            if (!$cleanup['ok']) {
                $message .= " Periksa status transaksi #{$loanId} dari halaman peminjaman.";
            }
            Flash::add('error', $message);
            redirect('petugas/peminjaman_offline.php');
        }

        Flash::add('success', $approval['message']);
        redirect('petugas/peminjaman_offline.php');
    }
}
