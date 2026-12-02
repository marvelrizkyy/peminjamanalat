<?php
declare(strict_types=1);

final class PengembalianController
{
    public static function handleRequest(string $portal = 'admin'): void
    {
        $portalPrefix = $portal === 'petugas' ? 'petugas' : 'admin';
        $routeSelf = $portalPrefix . '/pengembalian.php';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::requireValidRequest();
            if ($portalPrefix !== 'petugas') {
                Flash::add('error', 'Pemrosesan pengembalian hanya dapat dilakukan oleh Petugas.');
                redirect($routeSelf);
            }

            $action = (string) ($_POST['action'] ?? '');
            if ($action === 'process_return') {
                self::processReturn($routeSelf);
            }
            redirect($routeSelf);
        }

        $filters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'kondisi' => (string) ($_GET['kondisi'] ?? ''),
            'tgl_awal' => (string) ($_GET['tgl_awal'] ?? ''),
            'tgl_akhir' => (string) ($_GET['tgl_akhir'] ?? ''),
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $pagination = PengembalianModel::paginate($filters, $page, 10);
        $summary = PengembalianModel::summaryStats();
        $activeLoans = PeminjamanModel::activeApprovedList();
        $preselectLoanId = (int) ($_GET['proses_id'] ?? 0);

        $viewData = [
            'pageTitle' => $portalPrefix === 'petugas' ? 'Proses Pengembalian' : 'Data Pengembalian',
            'activeMenu' => 'pengembalian',
            'breadcrumbs' => [['label' => $portalPrefix === 'petugas' ? 'Proses Pengembalian' : 'Data Pengembalian']],
            'pageScripts' => ['assets/js/pages.js'],
            'portalPrefix' => $portalPrefix,
            'filters' => $filters,
            'pagination' => $pagination,
            'returns' => $pagination['items'],
            'summary' => $summary,
            'activeLoans' => $activeLoans,
            'preselectLoanId' => $preselectLoanId,
        ];

        if ($portalPrefix === 'petugas') {
            render_portal_layout(Auth::ROLE_PETUGAS, 'admin/pengembalian', $viewData);
        } else {
            render_admin_layout('admin/pengembalian', $viewData);
        }
    }

    private static function processReturn(string $routeSelf): void
    {
        $idPeminjaman = (int) ($_POST['id_peminjaman'] ?? 0);
        $tglKembali = trim((string) ($_POST['tgl_kembali'] ?? ''));
        $kondisi = (string) ($_POST['kondisi_kembali'] ?? 'baik');
        $catatan = trim((string) ($_POST['catatan'] ?? ''));

        $unitConditions = self::extractUnitConditionsFromPost();
        if ($unitConditions !== []) {
            $kondisi = self::worstConditionFromUnits($unitConditions, $kondisi);
        }

        $v = new Validator();
        $v->minInt('id_peminjaman', $idPeminjaman, 1, 'Transaksi peminjaman')
            ->required('tgl_kembali', $tglKembali, 'Tanggal pengembalian')
            ->date('tgl_kembali', $tglKembali, 'Tanggal pengembalian')
            ->inEnum('kondisi_kembali', $kondisi, ['baik', 'rusak ringan', 'rusak berat'], 'Kondisi saat dikembalikan')
            ->maxLength('catatan', $catatan, 255, 'Catatan pengembalian');

        if (!$v->passes()) {
            Flash::add('error', (string) $v->firstError());
            redirect($routeSelf);
        }

        $res = PengembalianService::processReturn($idPeminjaman, (int) Auth::id(), $tglKembali, $kondisi, $catatan, $unitConditions);
        Flash::add($res['ok'] ? 'success' : 'error', $res['message']);
        redirect($routeSelf);
    }

    /**
     * @return array<int, array{kondisi: string, catatan: string}>
     */
    private static function extractUnitConditionsFromPost(): array
    {
        $rawKondisi = $_POST['unit_kondisi'] ?? null;
        if (!is_array($rawKondisi) || $rawKondisi === []) {
            return [];
        }
        $rawNotes = is_array($_POST['unit_catatan'] ?? null) ? $_POST['unit_catatan'] : [];
        $out = [];
        foreach ($rawKondisi as $uid => $kond) {
            $idUnit = (int) $uid;
            if ($idUnit > 0) {
                $out[$idUnit] = [
                    'kondisi' => (string) $kond,
                    'catatan' => trim((string) ($rawNotes[$uid] ?? '')),
                ];
            }
        }
        return $out;
    }

    /**
     * @param array<int, array{kondisi: string, catatan: string}> $unitConditions
     */
    private static function worstConditionFromUnits(array $unitConditions, string $fallback): string
    {
        $weights = ['baik' => 1, 'rusak ringan' => 2, 'rusak berat' => 3];
        $worst = $fallback;
        $maxW = $weights[$fallback] ?? 1;
        foreach ($unitConditions as $u) {
            $w = $weights[$u['kondisi']] ?? 0;
            if ($w > $maxW) {
                $maxW = $w;
                $worst = $u['kondisi'];
            }
        }
        return $worst;
    }
}
