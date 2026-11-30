<?php
declare(strict_types=1);

require_once APP_ROOT . '/helpers/export.php';

final class LaporanController
{
    public const TYPES = [
        'alat' => 'Laporan Data Alat',
        'peminjaman' => 'Laporan Peminjaman',
        'pengembalian' => 'Laporan Pengembalian',
        'keterlambatan' => 'Laporan Keterlambatan',
        'denda' => 'Laporan Denda',
        'aktivitas' => 'Laporan Aktivitas',
    ];

    public static function handleRequest(): void
    {
        $type = (string) ($_GET['jenis'] ?? 'peminjaman');
        if (!array_key_exists($type, self::TYPES)) {
            $type = 'peminjaman';
        }

        $filters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'tgl_awal' => (string) ($_GET['tgl_awal'] ?? ''),
            'tgl_akhir' => (string) ($_GET['tgl_akhir'] ?? ''),
            'status' => (string) ($_GET['status'] ?? ''),
            'id_kategori' => (string) ($_GET['id_kategori'] ?? ''),
        ];

        $report = self::buildReportData($type, $filters);
        $action = (string) ($_GET['export'] ?? '');

        if ($action === 'pdf') {
            LogService::record(Auth::id(), 'EXPORT PDF', "Mengekspor {$report['title']} (PDF)");
            $pdfRows = array_map(
                static fn(array $r): array => array_map(static fn($v): string => (string) $v, $r),
                $report['export_rows']
            );
            SimplePdfWriter::downloadTableReport(
                'laporan_' . $type . '_' . date('Ymd_His') . '.pdf',
                $report['title'],
                APP_TAGLINE,
                $report['pdf_columns'],
                $pdfRows,
                self::buildFilterMeta($filters, $report['summary_line'])
            );
        }

        if ($action === 'excel') {
            LogService::record(Auth::id(), 'EXPORT EXCEL', "Mengekspor {$report['title']} (XLSX)");
            SimpleXlsxWriter::download(
                'laporan_' . $type . '_' . date('Ymd_His') . '.xlsx',
                $report['title'],
                $report['headers'],
                $report['excel_rows']
            );
        }

        if ($action === 'print') {
            render_view('admin/laporan_print', [
                'report' => $report,
                'filters' => $filters,
                'filterMeta' => self::buildFilterMeta($filters, $report['summary_line']),
            ]);
            exit;
        }

        $categories = KategoriModel::all();

        render_admin_layout('admin/laporan', [
            'pageTitle' => 'Laporan',
            'activeMenu' => 'laporan',
            'breadcrumbs' => [['label' => 'Laporan']],
            'type' => $type,
            'types' => self::TYPES,
            'filters' => $filters,
            'categories' => $categories,
            'report' => $report,
        ]);
    }

    private static function buildFilterMeta(array $filters, string $summaryLine): array
    {
        $meta = [];
        if ($filters['tgl_awal'] !== '' || $filters['tgl_akhir'] !== '') {
            $meta['Periode'] = ($filters['tgl_awal'] ?: 'Awal') . ' s.d. ' . ($filters['tgl_akhir'] ?: 'Sekarang');
        } else {
            $meta['Periode'] = 'Semua Tanggal';
        }
        if ($filters['status'] !== '') {
            $meta['Status'] = ucfirst($filters['status']);
        }
        if ($filters['id_kategori'] !== '') {
            $kat = KategoriModel::findById((int) $filters['id_kategori']);
            if ($kat) {
                $meta['Kategori'] = (string) $kat['nama_kategori'];
            }
        }
        if ($filters['search'] !== '') {
            $meta['Kata Kunci'] = $filters['search'];
        }
        $meta['Ringkasan'] = $summaryLine;
        return $meta;
    }

    private static function buildReportData(string $type, array $filters): array
    {
        if ($type === 'alat') {
            $alatFilters = $filters;
            if (in_array($filters['status'], ['baik', 'rusak ringan', 'rusak berat'], true)) {
                $alatFilters['kondisi'] = $filters['status'];
            }
            $rows = AlatModel::forReport($alatFilters);
            $totalStok = 0;
            $totalDipinjam = 0;
            $totalRusak = 0;
            $totalAset = 0;
            $tableRows = [];
            $excelRows = [];

            foreach ($rows as $r) {
                $stok = (int) $r['stok_tersedia'];
                $dipinjam = (int) $r['sedang_dipinjam'];
                $rusak = (int) ($r['unit_rusak'] ?? 0);
                $nonaktif = (int) ($r['unit_nonaktif'] ?? 0);
                $aset = (int) $r['total_aset'];
                $totalStok += $stok;
                $totalDipinjam += $dipinjam;
                $totalRusak += $rusak;
                $totalAset += $aset;

                $rowArr = [
                    $r['kode_alat'],
                    $r['barcode'] ?: '-',
                    $r['nama_alat'],
                    $r['nama_kategori'],
                    ucfirst((string) $r['kondisi']),
                    (string) $stok,
                    (string) $dipinjam,
                    (string) $rusak . ($nonaktif > 0 ? " (+{$nonaktif} nonaktif)" : ''),
                    (string) $aset,
                ];
                $tableRows[] = $rowArr;
                $excelRows[] = [
                    $r['kode_alat'],
                    $r['barcode'] ?: '-',
                    $r['nama_alat'],
                    $r['nama_kategori'],
                    ucfirst((string) $r['kondisi']),
                    $stok,
                    $dipinjam,
                    $rusak,
                    $nonaktif,
                    $aset,
                ];
            }

            return [
                'title' => self::TYPES['alat'],
                'headers' => ['Kode Alat', 'Barcode', 'Nama Alat', 'Kategori', 'Kondisi', 'Tersedia', 'Dipinjam', 'Rusak / Nonaktif', 'Total Unit'],
                'pdf_columns' => [
                    ['label' => 'Kode', 'width' => 60],
                    ['label' => 'Barcode', 'width' => 72],
                    ['label' => 'Nama Alat', 'width' => 136],
                    ['label' => 'Kategori', 'width' => 86],
                    ['label' => 'Kondisi', 'width' => 70],
                    ['label' => 'Tersedia', 'width' => 54, 'align' => 'R'],
                    ['label' => 'Dipinjam', 'width' => 54, 'align' => 'R'],
                    ['label' => 'Rusak', 'width' => 76, 'align' => 'R'],
                    ['label' => 'Total', 'width' => 62, 'align' => 'R'],
                ],
                'export_rows' => $tableRows,
                'excel_rows' => $excelRows,
                'kpis' => [
                    ['label' => 'Jenis Alat', 'value' => format_angka(count($rows))],
                    ['label' => 'Unit Tersedia', 'value' => format_angka($totalStok) . ' unit'],
                    ['label' => 'Sedang Dipinjam', 'value' => format_angka($totalDipinjam) . ' unit'],
                    ['label' => 'Unit Rusak', 'value' => format_angka($totalRusak) . ' unit'],
                    ['label' => 'Total Unit Aset', 'value' => format_angka($totalAset) . ' unit'],
                ],
                'summary_line' => count($rows) . " jenis alat, {$totalAset} total unit fisik",
            ];
        }

        if ($type === 'peminjaman') {
            $rows = PeminjamanModel::forReport($filters);
            $totalUnit = 0;
            $totalDenda = 0.0;
            $tableRows = [];
            $excelRows = [];

            foreach ($rows as $r) {
                $totalUnit += (int) $r['jumlah'];
                $totalDenda += (float) $r['denda'];
                $barcodeUnits = (string) ($r['barcode_unit'] ?? '-');
                $tableRows[] = [
                    '#' . $r['id_peminjaman'],
                    $r['peminjam'],
                    $r['nama_alat'],
                    $barcodeUnits,
                    (string) $r['jumlah'],
                    format_tanggal((string) $r['tgl_pinjam']),
                    format_tanggal((string) $r['tgl_kembali_rencana']),
                    $r['tgl_kembali'] ? format_tanggal((string) $r['tgl_kembali']) : '-',
                    ucfirst((string) $r['status']),
                    format_rupiah($r['denda']),
                ];
                $excelRows[] = [
                    (int) $r['id_peminjaman'],
                    $r['peminjam'],
                    $r['nama_alat'],
                    $barcodeUnits,
                    (int) $r['jumlah'],
                    $r['tgl_pinjam'],
                    $r['tgl_kembali_rencana'],
                    $r['tgl_kembali'] ?: '-',
                    ucfirst((string) $r['status']),
                    (float) $r['denda'],
                ];
            }

            return [
                'title' => self::TYPES['peminjaman'],
                'headers' => ['ID', 'Peminjam', 'Nama Alat', 'Barcode Unit', 'Qty', 'Tgl Pinjam', 'Rencana Kembali', 'Tgl Kembali', 'Status', 'Denda'],
                'pdf_columns' => [
                    ['label' => 'ID', 'width' => 32],
                    ['label' => 'Peminjam', 'width' => 80],
                    ['label' => 'Nama Alat', 'width' => 92],
                    ['label' => 'Barcode Unit', 'width' => 118],
                    ['label' => 'Qty', 'width' => 28, 'align' => 'R'],
                    ['label' => 'Tgl Pinjam', 'width' => 64],
                    ['label' => 'Rencana', 'width' => 64],
                    ['label' => 'Dikembalikan', 'width' => 64],
                    ['label' => 'Status', 'width' => 60],
                    ['label' => 'Denda', 'width' => 68, 'align' => 'R'],
                ],
                'export_rows' => $tableRows,
                'excel_rows' => $excelRows,
                'kpis' => [
                    ['label' => 'Total Transaksi', 'value' => format_angka(count($rows))],
                    ['label' => 'Total Unit Dipinjam', 'value' => format_angka($totalUnit) . ' unit'],
                    ['label' => 'Total Denda Tercatat', 'value' => format_rupiah($totalDenda)],
                ],
                'summary_line' => count($rows) . ' transaksi, total denda ' . format_rupiah($totalDenda),
            ];
        }

        if ($type === 'pengembalian' || $type === 'denda') {
            $retFilters = $filters;
            if (in_array($filters['status'], ['baik', 'rusak ringan', 'rusak berat'], true)) {
                $retFilters['kondisi'] = $filters['status'];
            }
            $onlyFine = ($type === 'denda');
            $rows = PengembalianModel::forReport($retFilters, false, $onlyFine);

            $totalDenda = 0.0;
            $totalHari = 0;
            $tableRows = [];
            $excelRows = [];

            foreach ($rows as $r) {
                $totalDenda += (float) $r['denda'];
                $totalHari += (int) $r['hari_terlambat'];
                $barcodeUnits = (string) ($r['barcode_unit'] ?? '-');
                $tableRows[] = [
                    '#' . $r['id_pengembalian'],
                    '#' . $r['id_peminjaman'],
                    $r['nama_peminjam'],
                    $r['nama_alat'],
                    $barcodeUnits,
                    (string) $r['jumlah'],
                    format_tanggal((string) $r['tgl_kembali']),
                    ucfirst((string) $r['kondisi_kembali']),
                    (string) $r['hari_terlambat'] . ' hr',
                    format_rupiah($r['denda']),
                    $r['nama_petugas'],
                ];
                $excelRows[] = [
                    (int) $r['id_pengembalian'],
                    (int) $r['id_peminjaman'],
                    $r['nama_peminjam'],
                    $r['nama_alat'],
                    $barcodeUnits,
                    (int) $r['jumlah'],
                    $r['tgl_kembali'],
                    ucfirst((string) $r['kondisi_kembali']),
                    (int) $r['hari_terlambat'],
                    (float) $r['denda'],
                    $r['nama_petugas'],
                ];
            }

            return [
                'title' => self::TYPES[$type],
                'headers' => ['ID Kembali', 'ID Pinjam', 'Peminjam', 'Nama Alat', 'Barcode Unit', 'Qty', 'Tgl Kembali', 'Kondisi', 'Terlambat', 'Denda', 'Petugas'],
                'pdf_columns' => [
                    ['label' => 'ID Kmb', 'width' => 38],
                    ['label' => 'ID Pnj', 'width' => 38],
                    ['label' => 'Peminjam', 'width' => 76],
                    ['label' => 'Nama Alat', 'width' => 86],
                    ['label' => 'Barcode Unit', 'width' => 108],
                    ['label' => 'Qty', 'width' => 26, 'align' => 'R'],
                    ['label' => 'Kembali', 'width' => 58],
                    ['label' => 'Kondisi', 'width' => 60],
                    ['label' => 'Telat', 'width' => 38, 'align' => 'R'],
                    ['label' => 'Denda', 'width' => 66, 'align' => 'R'],
                    ['label' => 'Petugas', 'width' => 76],
                ],
                'export_rows' => $tableRows,
                'excel_rows' => $excelRows,
                'kpis' => [
                    ['label' => 'Jumlah Transaksi', 'value' => format_angka(count($rows))],
                    ['label' => 'Total Hari Terlambat', 'value' => format_angka($totalHari) . ' hari'],
                    ['label' => 'Total Denda', 'value' => format_rupiah($totalDenda)],
                ],
                'summary_line' => count($rows) . ' transaksi, ' . $totalHari . ' hari terlambat, denda ' . format_rupiah($totalDenda),
            ];
        }

        if ($type === 'keterlambatan') {
            $lateReturned = ($filters['status'] === 'disetujui') ? [] : PengembalianModel::forReport($filters, true, false);
            $overdueActive = ($filters['status'] === 'dikembalikan') ? [] : PengembalianModel::overdueActiveLoans($filters);

            $tableRows = [];
            $excelRows = [];
            $totalDenda = 0.0;
            $totalHari = 0;

            foreach ($overdueActive as $ov) {
                $totalDenda += (float) $ov['estimasi_denda'];
                $totalHari += (int) $ov['hari_terlambat'];
                $tableRows[] = [
                    '#' . $ov['id_peminjaman'],
                    $ov['nama_peminjam'],
                    $ov['nama_alat'],
                    (string) $ov['jumlah'],
                    format_tanggal((string) $ov['tgl_kembali_rencana']),
                    'Belum Dikembalikan',
                    'Aktif Terlambat',
                    (string) $ov['hari_terlambat'] . ' hr',
                    format_rupiah($ov['estimasi_denda']) . ' (est.)',
                ];
                $excelRows[] = [
                    (int) $ov['id_peminjaman'],
                    $ov['nama_peminjam'],
                    $ov['nama_alat'],
                    (int) $ov['jumlah'],
                    $ov['tgl_kembali_rencana'],
                    '-',
                    'Aktif Terlambat',
                    (int) $ov['hari_terlambat'],
                    (float) $ov['estimasi_denda'],
                ];
            }

            foreach ($lateReturned as $lr) {
                $totalDenda += (float) $lr['denda'];
                $totalHari += (int) $lr['hari_terlambat'];
                $tableRows[] = [
                    '#' . $lr['id_peminjaman'],
                    $lr['nama_peminjam'],
                    $lr['nama_alat'],
                    (string) $lr['jumlah'],
                    format_tanggal((string) $lr['tgl_kembali_rencana']),
                    format_tanggal((string) $lr['tgl_kembali']),
                    'Sudah Dikembalikan',
                    (string) $lr['hari_terlambat'] . ' hr',
                    format_rupiah($lr['denda']),
                ];
                $excelRows[] = [
                    (int) $lr['id_peminjaman'],
                    $lr['nama_peminjam'],
                    $lr['nama_alat'],
                    (int) $lr['jumlah'],
                    $lr['tgl_kembali_rencana'],
                    $lr['tgl_kembali'],
                    'Sudah Dikembalikan',
                    (int) $lr['hari_terlambat'],
                    (float) $lr['denda'],
                ];
            }

            return [
                'title' => self::TYPES['keterlambatan'],
                'headers' => ['ID Pinjam', 'Peminjam', 'Nama Alat', 'Qty', 'Rencana Kembali', 'Tgl Kembali', 'Status', 'Terlambat', 'Denda'],
                'pdf_columns' => [
                    ['label' => 'ID', 'width' => 40],
                    ['label' => 'Peminjam', 'width' => 100],
                    ['label' => 'Nama Alat', 'width' => 115],
                    ['label' => 'Qty', 'width' => 32, 'align' => 'R'],
                    ['label' => 'Rencana', 'width' => 72],
                    ['label' => 'Kembali', 'width' => 82],
                    ['label' => 'Status', 'width' => 92],
                    ['label' => 'Telat', 'width' => 48, 'align' => 'R'],
                    ['label' => 'Denda', 'width' => 92, 'align' => 'R'],
                ],
                'export_rows' => $tableRows,
                'excel_rows' => $excelRows,
                'kpis' => [
                    ['label' => 'Total Kasus Terlambat', 'value' => format_angka(count($tableRows))],
                    ['label' => 'Aktif Belum Kembali', 'value' => format_angka(count($overdueActive))],
                    ['label' => 'Akumulasi Hari Terlambat', 'value' => format_angka($totalHari) . ' hari'],
                    ['label' => 'Total / Estimasi Denda', 'value' => format_rupiah($totalDenda)],
                ],
                'summary_line' => count($tableRows) . ' keterlambatan, akumulasi denda ' . format_rupiah($totalDenda),
            ];
        }

        // Laporan Aktivitas
        $logs = LogAktivitasModel::forReport($filters);
        $tableRows = [];
        $excelRows = [];
        foreach ($logs as $l) {
            $tableRows[] = [
                '#' . $l['id_log'],
                format_tanggal((string) $l['waktu'], true),
                $l['nama_user'],
                ucfirst((string) $l['role']),
                $l['aktivitas'],
                $l['keterangan'] ?: '-',
            ];
            $excelRows[] = [
                (int) $l['id_log'],
                $l['waktu'],
                $l['nama_user'],
                $l['role'],
                $l['aktivitas'],
                $l['keterangan'] ?: '-',
            ];
        }

        return [
            'title' => self::TYPES['aktivitas'],
            'headers' => ['ID Log', 'Waktu', 'Pengguna', 'Role', 'Aktivitas', 'Keterangan'],
            'pdf_columns' => [
                ['label' => 'ID', 'width' => 40],
                ['label' => 'Waktu', 'width' => 105],
                ['label' => 'Pengguna', 'width' => 110],
                ['label' => 'Role', 'width' => 65],
                ['label' => 'Aktivitas', 'width' => 135],
                ['label' => 'Keterangan', 'width' => 235],
            ],
            'export_rows' => $tableRows,
            'excel_rows' => $excelRows,
            'kpis' => [
                ['label' => 'Total Catatan Log', 'value' => format_angka(count($logs))],
            ],
            'summary_line' => count($logs) . ' catatan aktivitas',
        ];
    }
}
