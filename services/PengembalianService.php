<?php
declare(strict_types=1);

/**
 * Service transaksi pengembalian: memanggil sp_proses_pengembalian, fn_hitung_denda,
 * serta pencatatan kondisi pengembalian per unit di pengembalian_detail & alat_unit.
 * Pemulihan stok master tetap dikendalikan oleh trigger alat_unit (tanpa manipulasi stok ganda).
 */
final class PengembalianService
{
    private const CONDITION_SEVERITY = [
        'baik' => 1,
        'rusak ringan' => 2,
        'rusak berat' => 3,
    ];

    /**
     * Menghitung estimasi hari terlambat dan denda menggunakan function MySQL fn_hitung_denda.
     *
     * @return array{hari_terlambat: int, denda: float}
     */
    public static function calculatePreview(string $tglRencana, string $tglKembali, int $jumlah): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT GREATEST(DATEDIFF(:kembali, :rencana), 0) AS hari_terlambat,
                    fn_hitung_denda(:rencana2, :kembali2, :jumlah) AS denda'
        );
        $stmt->execute([
            'kembali' => $tglKembali,
            'rencana' => $tglRencana,
            'rencana2' => $tglRencana,
            'kembali2' => $tglKembali,
            'jumlah' => $jumlah,
        ]);
        $row = $stmt->fetch();

        return [
            'hari_terlambat' => (int) ($row['hari_terlambat'] ?? 0),
            'denda' => (float) ($row['denda'] ?? 0),
        ];
    }

    /**
     * Memproses pengembalian baik secara seragam (sp_proses_pengembalian) maupun per unit fisik.
     *
     * @param array<int, array{kondisi: string, catatan?: ?string}> $unitConditions
     * @return array{ok: bool, message: string, hari_terlambat?: int, denda?: float, id_pengembalian?: int}
     */
    public static function processReturn(
        int $idPeminjaman,
        int $idPetugas,
        string $tglKembali,
        string $kondisi,
        ?string $catatan = null,
        array $unitConditions = []
    ): array {
        if (!in_array($kondisi, ['baik', 'rusak ringan', 'rusak berat'], true)) {
            return ['ok' => false, 'message' => 'Kondisi pengembalian alat tidak valid.'];
        }

        if ($unitConditions !== []) {
            return self::processPerUnitReturn($idPeminjaman, $idPetugas, $tglKembali, $catatan, $unitConditions);
        }

        $pdo = Database::getConnection();
        try {
            $stmt = $pdo->prepare('CALL sp_proses_pengembalian(:id_peminjaman, :id_petugas, :tgl_kembali, :kondisi)');
            $stmt->execute([
                'id_peminjaman' => $idPeminjaman,
                'id_petugas' => $idPetugas,
                'tgl_kembali' => $tglKembali,
                'kondisi' => $kondisi,
            ]);
            $result = $stmt->fetch();
            while ($stmt->nextRowset()) {
            }
            $stmt->closeCursor();

            $cleanNote = $catatan !== null ? trim($catatan) : '';
            if ($cleanNote !== '') {
                $upd = $pdo->prepare('UPDATE pengembalian SET catatan = :catatan WHERE id_peminjaman = :id');
                $upd->execute([
                    'catatan' => mb_substr($cleanNote, 0, 255, 'UTF-8'),
                    'id' => $idPeminjaman,
                ]);
            }

            $hari = (int) ($result['hari_terlambat'] ?? 0);
            $denda = (float) ($result['denda'] ?? 0);
            $dendaStr = format_rupiah($denda);

            return [
                'ok' => true,
                'hari_terlambat' => $hari,
                'denda' => $denda,
                'id_pengembalian' => (int) ($result['id_pengembalian'] ?? 0),
                'message' => "Pengembalian peminjaman #{$idPeminjaman} berhasil diproses (Terlambat: {$hari} hari, Denda: {$dendaStr}). Status unit diperbarui otomatis.",
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => Database::friendlyError($e, 'Gagal memproses pengembalian alat.')];
        }
    }

    /**
     * @param array<int, array{kondisi: string, catatan?: ?string}> $unitConditions
     * @return array{ok: bool, message: string, hari_terlambat?: int, denda?: float, id_pengembalian?: int}
     */
    private static function processPerUnitReturn(
        int $idPeminjaman,
        int $idPetugas,
        string $tglKembali,
        ?string $catatan,
        array $unitConditions
    ): array {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $loanStmt = $pdo->prepare(
                'SELECT id_peminjaman, id_alat, tgl_kembali_rencana, jumlah, status
                 FROM peminjaman
                 WHERE id_peminjaman = ?
                 FOR UPDATE'
            );
            $loanStmt->execute([$idPeminjaman]);
            $loan = $loanStmt->fetch();

            if (!$loan || $loan['status'] !== 'disetujui') {
                throw new RuntimeException('Peminjaman tidak ditemukan atau belum berstatus disetujui.');
            }

            $pdStmt = $pdo->prepare(
                'SELECT id_unit, barcode_unit
                 FROM peminjaman_detail
                 WHERE id_peminjaman = ?
                 FOR UPDATE'
            );
            $pdStmt->execute([$idPeminjaman]);
            $loanUnits = $pdStmt->fetchAll();

            if ($loanUnits === []) {
                throw new RuntimeException('Transaksi peminjaman ini tidak memiliki rincian unit pada peminjaman_detail.');
            }

            $expectedMap = [];
            foreach ($loanUnits as $lu) {
                $expectedMap[(int) $lu['id_unit']] = (string) $lu['barcode_unit'];
            }

            $submittedIds = array_map('intval', array_keys($unitConditions));
            foreach ($submittedIds as $uid) {
                if (!isset($expectedMap[$uid])) {
                    throw new RuntimeException("Unit ID {$uid} tidak termasuk dalam daftar unit yang dipinjam pada transaksi #{$idPeminjaman}.");
                }
            }
            if (count($submittedIds) !== count($expectedMap)) {
                throw new RuntimeException('Semua unit yang dipinjam (' . count($expectedMap) . ' unit) harus diverifikasi kondisinya saat pengembalian.');
            }

            $worstKondisi = 'baik';
            $worstSeverity = 1;
            $normalizedUnits = [];

            foreach ($expectedMap as $uid => $barcode) {
                $entry = $unitConditions[$uid] ?? [];
                $uKondisi = (string) ($entry['kondisi'] ?? 'baik');
                if (!isset(self::CONDITION_SEVERITY[$uKondisi])) {
                    throw new RuntimeException("Kondisi pengembalian untuk unit {$barcode} tidak valid.");
                }
                if (self::CONDITION_SEVERITY[$uKondisi] > $worstSeverity) {
                    $worstSeverity = self::CONDITION_SEVERITY[$uKondisi];
                    $worstKondisi = $uKondisi;
                }
                $uNote = isset($entry['catatan']) ? trim((string) $entry['catatan']) : '';
                $normalizedUnits[$uid] = [
                    'barcode' => $barcode,
                    'kondisi' => $uKondisi,
                    'catatan' => $uNote !== '' ? mb_substr($uNote, 0, 255, 'UTF-8') : null,
                ];
            }

            $calcStmt = $pdo->prepare(
                'SELECT GREATEST(DATEDIFF(?, ?), 0) AS hari_terlambat,
                        fn_hitung_denda(?, ?, ?) AS denda'
            );
            $calcStmt->execute([
                $tglKembali,
                $loan['tgl_kembali_rencana'],
                $loan['tgl_kembali_rencana'],
                $tglKembali,
                (int) $loan['jumlah'],
            ]);
            $calc = $calcStmt->fetch() ?: ['hari_terlambat' => 0, 'denda' => 0];
            $hari = (int) $calc['hari_terlambat'];
            $denda = (float) $calc['denda'];

            $cleanNote = $catatan !== null ? trim($catatan) : '';
            $insHeader = $pdo->prepare(
                'INSERT INTO pengembalian (id_peminjaman, id_petugas, tgl_kembali, kondisi_kembali, hari_terlambat, denda, catatan)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $insHeader->execute([
                $idPeminjaman,
                $idPetugas,
                $tglKembali,
                $worstKondisi,
                $hari,
                $denda,
                $cleanNote !== '' ? mb_substr($cleanNote, 0, 255, 'UTF-8') : null,
            ]);
            $idPengembalian = (int) $pdo->lastInsertId();

            $insDetail = $pdo->prepare(
                'INSERT INTO pengembalian_detail (id_pengembalian, id_unit, kondisi_kembali, catatan)
                 VALUES (?, ?, ?, ?)'
            );
            $updUnit = $pdo->prepare(
                'UPDATE alat_unit SET kondisi_unit = ?, status_unit = ? WHERE id_unit = ?'
            );

            $goodCount = 0;
            $damagedCount = 0;
            foreach ($normalizedUnits as $uid => $info) {
                $insDetail->execute([$idPengembalian, $uid, $info['kondisi'], $info['catatan']]);
                $nextStatus = $info['kondisi'] === 'baik' ? 'tersedia' : 'rusak';
                if ($nextStatus === 'tersedia') {
                    $goodCount++;
                } else {
                    $damagedCount++;
                }
                $updUnit->execute([$info['kondisi'], $nextStatus, $uid]);
            }

            $pdo->commit();

            $dendaStr = format_rupiah($denda);
            return [
                'ok' => true,
                'hari_terlambat' => $hari,
                'denda' => $denda,
                'id_pengembalian' => $idPengembalian,
                'message' => "Pengembalian #{$idPeminjaman} selesai ({$goodCount} unit kembali tersedia, {$damagedCount} unit rusak; Terlambat: {$hari} hari, Denda: {$dendaStr}).",
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['ok' => false, 'message' => Database::friendlyError($e, 'Gagal memproses pengembalian per unit.')];
        }
    }
}
