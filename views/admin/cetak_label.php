<?php
declare(strict_types=1);

/**
 * Halaman Studio Cetak Label Barcode Unik Per Unit Barang.
 * Terpisah dari halaman Data Alat agar admin mudah memilih alat, jumlah unit unik,
 * salinan rangkap identik, ukuran stiker, serta langsung menyinkronkan unit baru ke DB.
 */

$hasExplicitUnits = $explicitUnits !== [];
$stripePalette = ['#2563EB', '#087F78', '#0EA5E9', '#E9A23B', '#8B5CF6', '#2EAD79'];

// Tentukan pilihan awal baris saat halaman dimuat
$initialSelectedIds = [];
if (!$hasExplicitUnits) {
    if ($preselectedAlatId > 0) {
        $initialSelectedIds[] = $preselectedAlatId;
    } else {
        foreach ($groupedTools as $toolRow) {
            if ((int) $toolRow['unit_count'] > 0) {
                $initialSelectedIds[] = (int) $toolRow['id_alat'];
                break;
            }
        }
    }
}

$studioPayload = [
    'tools' => $hasExplicitUnits ? [] : $groupedTools,
    'explicitUnits' => $explicitUnits,
    'initialSelectedIds' => $initialSelectedIds,
    'sizes' => $labelSizes,
    'defaultSize' => $defaultSize,
    'syncEndpoint' => base_url('api/cetak_label_sync.php'),
];
?>
<div class="page-header label-print-hide">
    <div>
        <h1 class="page-title">Cetak Label Unit Barang</h1>
        <p class="page-subtitle">Setiap fisik barang memiliki kode barcode unik. Mengubah jumlah unit di bawah otomatis membuat kode seri baru dan menyimpannya ke database.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-outline" href="<?= e(base_url('admin/alat.php')) ?>">
            <?= icon('tool', 'icon-sm') ?>
            <span>Data Alat</span>
        </a>
        <a class="btn btn-teal" href="<?= e(base_url('admin/alat_units.php')) ?>">
            <?= icon('layers', 'icon-sm') ?>
            <span>Kelola Unit</span>
        </a>
    </div>
</div>

<div class="label-studio-grid">
    <!-- Panel Kiri: Pengaturan & Pemilih Alat -->
    <div class="label-studio-controls label-print-hide">
        <?php if ($hasExplicitUnits): ?>
            <div class="label-unit-mode-banner" id="explicitUnitBanner">
                <div>
                    <strong>Mode Unit Spesifik Aktif:</strong>
                    Menampilkan <strong><?= count($explicitUnits) ?> unit terpilih</strong> dari Kelola Unit / Scanner.
                </div>
                <a class="btn btn-sm btn-outline" id="btnSwitchToolMode" href="<?= e(base_url('admin/cetak_label.php')) ?>">Pilih per Jenis Alat</a>
            </div>
        <?php endif; ?>

        <!-- Card 1: Ukuran Label & Salinan Identik -->
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Pengaturan Stiker &amp; Salinan</h2>
                    <p class="page-subtitle">Atur ukuran kertas stiker, jumlah rangkap identik per kode unik, dan elemen teks pada label.</p>
                </div>
            </div>
            <div class="card-body">
                <div class="label-settings-grid">
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label" for="labelSizeSelect">Ukuran Stiker Label</label>
                        <select id="labelSizeSelect" class="form-control">
                            <?php foreach ($labelSizes as $key => $meta): ?>
                                <option value="<?= e($key) ?>" <?= $defaultSize === $key ? 'selected' : '' ?>>
                                    <?= e($meta['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label" for="labelCopiesInput">Salinan Identik per Kode Unik</label>
                        <div class="label-rangkap-row">
                            <input type="number" id="labelCopiesInput" class="form-control label-rangkap-input" min="1" max="20" value="1">
                            <span class="label-rangkap-suffix">rangkap</span>
                        </div>
                    </div>
                </div>
                <p class="form-hint" style="margin-top:0.5rem;">Opsional: isi &gt; 1 jika ingin mencetak rangkap kode yang sama pada setiap stiker unit.</p>

                <div class="label-toggles-grid">
                    <label class="label-toggle-pill">
                        <input type="checkbox" id="toggleShowName" checked>
                        <span>Nama Alat</span>
                    </label>
                    <label class="label-toggle-pill">
                        <input type="checkbox" id="toggleShowKode" checked>
                        <span>Kode Alat</span>
                    </label>
                    <label class="label-toggle-pill">
                        <input type="checkbox" id="toggleShowText" checked>
                        <span>Teks Barcode</span>
                    </label>
                </div>
            </div>
        </section>

        <!-- Card 2: Pilih Alat & Jumlah Unit Unik -->
        <?php if (!$hasExplicitUnits): ?>
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Pilih Alat &amp; Jumlah Unit Unik</h2>
                    <p class="page-subtitle">Mengubah angka di baris menghasilkan kode unik berbeda &amp; otomatis simpan ke DB</p>
                </div>
            </div>
            <div class="card-body">
                <div class="label-picker-actions">
                    <div class="label-picker-btn-group">
                        <button type="button" id="btnSelectAllTools" class="btn btn-sm btn-outline">Pilih Semua</button>
                        <button type="button" id="btnResetTools" class="btn btn-sm btn-outline">Reset</button>
                    </div>
                    <span id="labelSyncBanner" class="text-muted" style="font-size:0.8rem;font-weight:600;" aria-live="polite"></span>
                </div>

                <div class="label-picker-filter-row">
                    <div class="label-search-wrap">
                        <span class="label-search-icon"><?= icon('search', 'icon-sm') ?></span>
                        <input type="search" id="toolSearchInput" class="form-control" placeholder="Cari alat, prefix, kode..." autocomplete="off">
                    </div>
                    <select id="toolCategoryFilter" class="form-control" aria-label="Filter kategori alat">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id_kategori'] ?>"><?= e($cat['nama_kategori']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="labelToolList" class="label-tool-list">
                    <?php if ($groupedTools === []): ?>
                        <div class="empty-state">Belum ada data alat. Tambahkan alat terlebih dahulu di menu Data Alat.</div>
                    <?php else: ?>
                        <?php foreach ($groupedTools as $idx => $tool): ?>
                            <?php
                            $idAlat = (int) $tool['id_alat'];
                            $unitCount = (int) $tool['unit_count'];
                            $isChecked = in_array($idAlat, $initialSelectedIds, true);
                            $stripe = $stripePalette[$idx % count($stripePalette)];
                            $defaultQty = max(1, $unitCount);
                            ?>
                            <div class="label-tool-row<?= $isChecked ? ' is-checked' : '' ?>"
                                 data-id-alat="<?= $idAlat ?>"
                                 data-category-id="<?= (int) $tool['id_kategori'] ?>"
                                 data-search="<?= e(strtolower($tool['nama_alat'] . ' ' . $tool['kode_alat'] . ' ' . $tool['nama_kategori'])) ?>"
                                 style="--stripe-color: <?= e($stripe) ?>;">
                                <input type="checkbox"
                                       class="label-tool-check"
                                       id="check-tool-<?= $idAlat ?>"
                                       value="<?= $idAlat ?>"
                                       <?= $isChecked ? 'checked' : '' ?>
                                       aria-label="Pilih <?= e($tool['nama_alat']) ?>">
                                <span class="label-accent-bar" aria-hidden="true"></span>
                                <label class="label-tool-info" for="check-tool-<?= $idAlat ?>">
                                    <div class="label-tool-name"><?= e($tool['nama_alat']) ?></div>
                                    <div class="label-tool-meta">
                                        <span class="label-tool-code"><?= e($tool['kode_alat']) ?></span>
                                        <span aria-hidden="true">&bull;</span>
                                        <span><?= e($tool['nama_kategori']) ?></span>
                                        <span aria-hidden="true">&bull;</span>
                                        <span class="label-db-count<?= $unitCount === 0 ? ' is-empty' : '' ?>" data-db-count><?= $unitCount ?> unit di DB</span>
                                    </div>
                                </label>
                                <div class="label-qty-wrap">
                                    <label class="label-qty-label" for="qty-tool-<?= $idAlat ?>">Jml:</label>
                                    <input type="number"
                                           id="qty-tool-<?= $idAlat ?>"
                                           class="form-control label-qty-input"
                                           min="1"
                                           max="200"
                                           value="<?= $defaultQty ?>"
                                           data-qty-input="<?= $idAlat ?>"
                                           aria-label="Jumlah unit unik untuk <?= e($tool['nama_alat']) ?>">
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <div id="labelFilterEmpty" class="empty-state" style="display:none;">
                            Tidak ada alat yang cocok dengan kata kunci atau kategori tersebut.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>
    </div>

    <!-- Panel Kanan: Pratinjau Langsung & Tombol Cetak -->
    <div class="label-preview-sticky">
        <section class="card label-preview-card">
            <div class="card-header label-print-hide">
                <div>
                    <h2 class="card-title">Pratinjau Label Siap Cetak</h2>
                    <p class="page-subtitle" id="labelPreviewSummary">Menyiapkan pratinjau label...</p>
                </div>
                <button type="button" id="btnPrintLabels" class="btn btn-primary">
                    <?= icon('print', 'icon-sm') ?>
                    <span>Cetak Label</span>
                </button>
            </div>
            <div class="label-preview-stage">
                <div id="labelSheet" class="label-sheet" data-size="<?= e($defaultSize) ?>"></div>
            </div>
        </section>
    </div>
</div>

<script type="application/json" id="labelStudioData"><?= json_encode($studioPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
