<?php
declare(strict_types=1);

/**
 * Skrip migrasi aman dari model stok agregat ke sistem Barcode Per Unit (alat_unit, peminjaman_detail, pengembalian_detail).
 * Idempoten: aman dijalankan berulang kali tanpa menduplikasi unit atau merusak transaksi lama.
 *
 * Penggunaan CLI:
 *   php scripts/migrate_units.php
 */

require_once __DIR__ . '/../core/bootstrap.php';

$pdo = Database::getConnection();

echo "=== MIGRASI DATABASE SISTEM LABEL & BARCODE PER UNIT ===\n";

// 1. Jalankan DDL skema + trigger + SP + view dari migrations/001_unit_barcode_system.sql
$sqlFile = APP_ROOT . '/migrations/001_unit_barcode_system.sql';
$rawSql = file_get_contents($sqlFile);
if ($rawSql === false) {
    fwrite(STDERR, "Gagal membaca file migrasi: {$sqlFile}\n");
    exit(1);
}

// Parse pernyataan SQL dengan dukungan DELIMITER $$ / ;
$statements = [];
$delimiter = ';';
$buffer = '';
$lines = preg_split("/\r\n|\n|\r/", $rawSql) ?: [];

foreach ($lines as $line) {
    $trimmed = trim($line);
    if ($trimmed === '' || str_starts_with($trimmed, '--')) {
        continue;
    }
    if (preg_match('/^DELIMITER\s+(\S+)$/i', $trimmed, $m)) {
        $delimiter = $m[1];
        continue;
    }
    $buffer .= $line . "\n";
    if (str_ends_with(rtrim($buffer), $delimiter)) {
        $stmtSql = substr(rtrim($buffer), 0, -strlen($delimiter));
        if (trim($stmtSql) !== '') {
            $statements[] = trim($stmtSql);
        }
        $buffer = '';
    }
}
if (trim($buffer) !== '') {
    $statements[] = trim($buffer);
}

foreach ($statements as $idx => $stmtSql) {
    try {
        $pdo->exec($stmtSql);
    } catch (Throwable $e) {
        fwrite(STDERR, "Error pada pernyataan migrasi #" . ($idx + 1) . ": " . $e->getMessage() . "\n");
        exit(1);
    }
}
echo "[OK] Struktur tabel alat_unit, peminjaman_detail, pengembalian_detail, trigger, SP, dan view diterapkan.\n";

// 2. Migrasi data alat lama -> alat_unit (tanpa menghapus data lama!)
$pdo->beginTransaction();
try {
    $tools = $pdo->query('SELECT id_alat, kode_alat, nama_alat, stok, kondisi, last_unit_seq FROM alat ORDER BY id_alat ASC FOR UPDATE')->fetchAll();
    $createdUnitsTotal = 0;

    foreach ($tools as $tool) {
        $idAlat = (int) $tool['id_alat'];
        $existingCountStmt = $pdo->prepare('SELECT COUNT(*) FROM alat_unit WHERE id_alat = ?');
        $existingCountStmt->execute([$idAlat]);
        $existingUnits = (int) $existingCountStmt->fetchColumn();

        if ($existingUnits > 0) {
            continue; // Sudah pernah dimigrasi
        }

        $borrowedStmt = $pdo->prepare("SELECT COALESCE(SUM(jumlah), 0) FROM peminjaman WHERE id_alat = ? AND status = 'disetujui'");
        $borrowedStmt->execute([$idAlat]);
        $borrowedQty = (int) $borrowedStmt->fetchColumn();

        $availQty = max(0, (int) $tool['stok']);
        $totalUnits = $availQty + $borrowedQty;
        $seq = (int) $tool['last_unit_seq'];

        $kondisi = (string) $tool['kondisi'];
        $availStatus = ($kondisi === 'baik') ? 'tersedia' : 'rusak';

        $insUnit = $pdo->prepare(
            'INSERT INTO alat_unit (id_alat, barcode, kondisi_unit, status_unit, catatan)
             VALUES (?, ?, ?, ?, ?)'
        );
        $chkBc = $pdo->prepare('SELECT 1 FROM alat_unit WHERE barcode = ? LIMIT 1');

        // Buat unit tersedia (atau rusak jika master kondisi tidak baik)
        for ($i = 0; $i < $availQty; $i++) {
            do {
                $seq++;
                $barcode = sprintf('%s-%03d', $tool['kode_alat'], $seq);
                $chkBc->execute([$barcode]);
            } while ($chkBc->fetchColumn());

            $insUnit->execute([$idAlat, $barcode, $kondisi, $availStatus, 'Unit hasil migrasi data awal']);
            $createdUnitsTotal++;
        }

        // Buat unit untuk peminjaman yang saat ini sedang disetujui
        for ($i = 0; $i < $borrowedQty; $i++) {
            do {
                $seq++;
                $barcode = sprintf('%s-%03d', $tool['kode_alat'], $seq);
                $chkBc->execute([$barcode]);
            } while ($chkBc->fetchColumn());

            $insUnit->execute([$idAlat, $barcode, 'baik', 'dipinjam', 'Unit sedang dipinjam saat migrasi']);
            $createdUnitsTotal++;
        }

        $updSeq = $pdo->prepare('UPDATE alat SET last_unit_seq = ? WHERE id_alat = ?');
        $updSeq->execute([$seq, $idAlat]);
    }

    // 3. Hubungkan transaksi lama ('disetujui' dan 'dikembalikan') yang belum memiliki peminjaman_detail
    $loans = $pdo->query("SELECT id_peminjaman, id_alat, jumlah, status FROM peminjaman WHERE status IN ('disetujui', 'dikembalikan') ORDER BY id_peminjaman ASC")->fetchAll();
    $linkedDetails = 0;

    foreach ($loans as $loan) {
        $idPinjam = (int) $loan['id_peminjaman'];
        $idAlat = (int) $loan['id_alat'];
        $qty = (int) $loan['jumlah'];

        $hasDetStmt = $pdo->prepare('SELECT COUNT(*) FROM peminjaman_detail WHERE id_peminjaman = ?');
        $hasDetStmt->execute([$idPinjam]);
        if ((int) $hasDetStmt->fetchColumn() > 0) {
            continue;
        }

        if ($loan['status'] === 'disetujui') {
            // Pilih unit berstatus 'dipinjam' yang belum terhubung ke peminjaman aktif lain
            $uStmt = $pdo->prepare(
                "SELECT u.id_unit, u.barcode
                 FROM alat_unit u
                 WHERE u.id_alat = ?
                   AND u.status_unit = 'dipinjam'
                   AND NOT EXISTS (
                       SELECT 1 FROM peminjaman_detail pd
                       JOIN peminjaman p ON p.id_peminjaman = pd.id_peminjaman
                       WHERE pd.id_unit = u.id_unit AND p.status IN ('menunggu', 'disetujui')
                   )
                 ORDER BY u.id_unit ASC
                 LIMIT ?"
            );
            $uStmt->bindValue(1, $idAlat, PDO::PARAM_INT);
            $uStmt->bindValue(2, $qty, PDO::PARAM_INT);
            $uStmt->execute();
            $units = $uStmt->fetchAll();
        } else {
            // Untuk histori 'dikembalikan', kaitkan ke unit historis tanpa mengubah status 'tersedia' saat ini
            $uStmt = $pdo->prepare('SELECT id_unit, barcode FROM alat_unit WHERE id_alat = ? ORDER BY id_unit ASC LIMIT ?');
            $uStmt->bindValue(1, $idAlat, PDO::PARAM_INT);
            $uStmt->bindValue(2, $qty, PDO::PARAM_INT);
            $uStmt->execute();
            $units = $uStmt->fetchAll();
        }

        $insPd = $pdo->prepare('INSERT IGNORE INTO peminjaman_detail (id_peminjaman, id_unit, barcode_unit) VALUES (?, ?, ?)');
        foreach ($units as $u) {
            $insPd->execute([$idPinjam, (int) $u['id_unit'], $u['barcode']]);
            $linkedDetails++;
        }

        if ($loan['status'] === 'dikembalikan') {
            $pgStmt = $pdo->prepare('SELECT id_pengembalian, kondisi_kembali FROM pengembalian WHERE id_peminjaman = ? LIMIT 1');
            $pgStmt->execute([$idPinjam]);
            $pg = $pgStmt->fetch();
            if ($pg) {
                $insPgd = $pdo->prepare('INSERT IGNORE INTO pengembalian_detail (id_pengembalian, id_unit, kondisi_kembali) VALUES (?, ?, ?)');
                foreach ($units as $u) {
                    $insPgd->execute([(int) $pg['id_pengembalian'], (int) $u['id_unit'], $pg['kondisi_kembali']]);
                }
            }
        }
    }

    // Sinkronisasi akhir alat.stok dengan jumlah unit berstatus 'tersedia'
    $pdo->exec("UPDATE alat a SET a.stok = (SELECT COUNT(*) FROM alat_unit u WHERE u.id_alat = a.id_alat AND u.status_unit = 'tersedia')");

    $pdo->commit();
    echo "[OK] Migrasi selesai: {$createdUnitsTotal} unit dibuat, {$linkedDetails} baris detail peminjaman ditautkan.\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, "Migrasi data gagal (di-rollback): " . $e->getMessage() . "\n");
    exit(1);
}
