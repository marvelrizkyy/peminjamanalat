<?php
declare(strict_types=1);

/**
 * Controller halaman khusus Cetak Label Barcode Unik Per Unit Barang.
 * Terpisah dari Data Alat agar admin fokus memilih alat, mengatur jumlah label & rangkap,
 * sinkronisasi otomatis unit baru ke DB, serta meninjau stiker Code 128 sebelum cetak.
 */
final class CetakLabelController
{
    /**
     * Konfigurasi ukuran stiker label cetak standar inventaris & thermal.
     *
     * @var array<string, array{label: string, width_mm: int, height_mm: int, cols: int}>
     */
    public const LABEL_SIZES = [
        '40x25' => [
            'label' => '40 x 25 mm (Stiker Mini / Kabel)',
            'width_mm' => 40,
            'height_mm' => 25,
            'cols' => 4,
        ],
        '50x30' => [
            'label' => '50 x 30 mm (Standar Stiker Aset)',
            'width_mm' => 50,
            'height_mm' => 30,
            'cols' => 3,
        ],
        '70x40' => [
            'label' => '70 x 40 mm (Label Besar Inventaris)',
            'width_mm' => 70,
            'height_mm' => 40,
            'cols' => 2,
        ],
        '58mm' => [
            'label' => '58 mm (Roll Thermal Continuous)',
            'width_mm' => 54,
            'height_mm' => 28,
            'cols' => 2,
        ],
    ];

    public static function handleRequest(): void
    {
        $rawUnitIds = $_GET['unit_ids'] ?? '';
        $explicitUnitIds = [];
        if (is_array($rawUnitIds)) {
            $explicitUnitIds = $rawUnitIds;
        } elseif (is_string($rawUnitIds) && trim($rawUnitIds) !== '') {
            $explicitUnitIds = explode(',', $rawUnitIds);
        }
        $explicitUnitIds = array_values(array_unique(array_filter(
            array_map('intval', $explicitUnitIds),
            static fn(int $id): bool => $id > 0
        )));

        $preselectedAlatId = max(0, (int) ($_GET['id_alat'] ?? 0));
        $sizeKey = (string) ($_GET['size'] ?? '50x30');
        if (!array_key_exists($sizeKey, self::LABEL_SIZES)) {
            $sizeKey = '50x30';
        }

        $groupedTools = AlatUnitModel::getGroupedActiveUnitsByTool();
        $categories = KategoriModel::all();

        $explicitUnits = [];
        if ($explicitUnitIds !== []) {
            $rows = AlatUnitModel::listForLabels(['unit_ids' => $explicitUnitIds]);
            foreach ($rows as $row) {
                $explicitUnits[] = [
                    'id_unit' => (int) $row['id_unit'],
                    'id_alat' => (int) $row['id_alat'],
                    'barcode' => (string) $row['barcode'],
                    'kondisi_unit' => (string) $row['kondisi_unit'],
                    'status_unit' => (string) $row['status_unit'],
                    'kode_alat' => (string) $row['kode_alat'],
                    'nama_alat' => (string) $row['nama_alat'],
                    'nama_kategori' => (string) $row['nama_kategori'],
                ];
            }
        }

        render_admin_layout('admin/cetak_label', [
            'pageTitle' => 'Cetak Label Unit Barang',
            'activeMenu' => 'cetak_label',
            'breadcrumbs' => [
                ['label' => 'Master Data', 'url' => 'admin/alat.php'],
                ['label' => 'Cetak Label'],
            ],
            'pageScripts' => ['assets/js/barcode.js', 'assets/js/labels.js'],
            'labelSizes' => self::LABEL_SIZES,
            'defaultSize' => $sizeKey,
            'groupedTools' => $groupedTools,
            'categories' => $categories,
            'preselectedAlatId' => $preselectedAlatId,
            'explicitUnits' => $explicitUnits,
        ]);
    }
}
