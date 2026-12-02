<?php
declare(strict_types=1);

/**
 * Service transaksi peminjaman: menggunakan stored procedure DB
 * sp_setujui_peminjaman, sp_tolak_peminjaman, dan sp_ajukan_peminjaman.
 */
final class PeminjamanService
{
    /**
     * Menyetujui pengajuan peminjaman melalui sp_setujui_peminjaman_unit (bila unit dipilih/scan)
     * atau sp_setujui_peminjaman (otomatis pilih unit tersedia).
     *
     * @param array<int, int|string> $unitIds
     * @return array{ok: bool, message: string}
     */
    public static function approve(int $idPeminjaman, int $idPetugas, ?string $catatan = null, array $unitIds = []): array
    {
        $pdo = Database::getConnection();
        $cleanUnitIds = array_values(array_unique(array_filter(array_map('intval', $unitIds), static fn(int $id): bool => $id > 0)));

        try {
            // Cek awal batas aktif & keberadaan data sebelum memanggil SP
            $check = $pdo->prepare(
                'SELECT p.id_peminjaman, p.id_user, p.id_alat, p.status, p.jumlah, a.nama_alat, fn_pinjam_aktif(p.id_user) AS aktif_count
                 FROM peminjaman p
                 JOIN alat a ON a.id_alat = p.id_alat
                 WHERE p.id_peminjaman = :id
                 LIMIT 1'
            );
            $check->execute(['id' => $idPeminjaman]);
            $row = $check->fetch();

            if (!$row) {
                return ['ok' => false, 'message' => 'Data peminjaman tidak ditemukan.'];
            }
            if ($row['status'] !== 'menunggu') {
                return ['ok' => false, 'message' => 'Pengajuan hanya dapat disetujui jika berstatus menunggu.'];
            }
            if ((int) $row['aktif_count'] > MAX_PINJAM_AKTIF) {
                return [
                    'ok' => false,
                    'message' => 'Peminjam melebihi batas maksimal ' . MAX_PINJAM_AKTIF . ' peminjaman aktif.',
                ];
            }

            if ($cleanUnitIds !== []) {
                if (count($cleanUnitIds) !== (int) $row['jumlah']) {
                    return [
                        'ok' => false,
                        'message' => 'Jumlah unit yang dipilih/dipindai (' . count($cleanUnitIds) . ') harus sama dengan jumlah pengajuan (' . (int) $row['jumlah'] . ').',
                    ];
                }
                $stmt = $pdo->prepare('CALL sp_setujui_peminjaman_unit(:id_peminjaman, :id_petugas, :unit_ids)');
                $stmt->execute([
                    'id_peminjaman' => $idPeminjaman,
                    'id_petugas' => $idPetugas,
                    'unit_ids' => implode(',', $cleanUnitIds),
                ]);
            } else {
                $stmt = $pdo->prepare('CALL sp_setujui_peminjaman(:id_peminjaman, :id_petugas)');
                $stmt->execute([
                    'id_peminjaman' => $idPeminjaman,
                    'id_petugas' => $idPetugas,
                ]);
            }
            $result = $stmt->fetch();
            while ($stmt->nextRowset()) {
                // Bersihkan sisa rowset agar koneksi PDO siap untuk query berikutnya
            }
            $stmt->closeCursor();

            $cleanNote = $catatan !== null ? trim($catatan) : '';
            if ($cleanNote !== '') {
                $upd = $pdo->prepare('UPDATE peminjaman SET catatan = :catatan WHERE id_peminjaman = :id');
                $upd->execute([
                    'catatan' => mb_substr($cleanNote, 0, 255, 'UTF-8'),
                    'id' => $idPeminjaman,
                ]);
            }

            $bcStmt = $pdo->prepare('SELECT GROUP_CONCAT(barcode_unit ORDER BY barcode_unit SEPARATOR ", ") FROM peminjaman_detail WHERE id_peminjaman = ?');
            $bcStmt->execute([$idPeminjaman]);
            $assignedCodes = (string) ($bcStmt->fetchColumn() ?: '');

            $pesan = $result['pesan'] ?? 'BERHASIL';
            $unitSuffix = $assignedCodes !== '' ? " Unit: {$assignedCodes}." : '';
            return [
                'ok' => true,
                'message' => "Peminjaman #{$idPeminjaman} ({$row['nama_alat']}) berhasil disetujui ({$pesan}).{$unitSuffix}",
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => Database::friendlyError($e, 'Gagal menyetujui pengajuan peminjaman.')];
        }
    }

    /**
     * Menolak pengajuan peminjaman melalui sp_tolak_peminjaman.
     *
     * @return array{ok: bool, message: string}
     */
    public static function reject(int $idPeminjaman, int $idPetugas, string $catatan): array
    {
        $cleanNote = trim($catatan);
        if ($cleanNote === '') {
            return ['ok' => false, 'message' => 'Catatan alasan penolakan wajib diisi.'];
        }

        $pdo = Database::getConnection();
        try {
            $stmt = $pdo->prepare('CALL sp_tolak_peminjaman(:id_peminjaman, :id_petugas, :catatan)');
            $stmt->execute([
                'id_peminjaman' => $idPeminjaman,
                'id_petugas' => $idPetugas,
                'catatan' => mb_substr($cleanNote, 0, 255, 'UTF-8'),
            ]);
            while ($stmt->nextRowset()) {
            }
            $stmt->closeCursor();

            return ['ok' => true, 'message' => "Pengajuan peminjaman #{$idPeminjaman} telah ditolak."];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => Database::friendlyError($e, 'Gagal menolak pengajuan peminjaman.')];
        }
    }

    /**
     * Pengajuan peminjaman melalui sp_ajukan_peminjaman (role Peminjam).
     *
     * @return array{ok: bool, message: string, id_peminjaman?: int}
     */
    public static function submit(
        int $idUser,
        int $idAlat,
        int $jumlah,
        string $tglPinjam,
        string $tglKembaliRencana,
        ?string $catatan = null
    ): array {
        if ($idUser <= 0 || $idAlat <= 0 || $jumlah < 1) {
            return ['ok' => false, 'message' => 'Data alat dan jumlah pinjaman minimal 1 unit wajib diisi.'];
        }

        $dtPinjam = DateTimeImmutable::createFromFormat('Y-m-d', $tglPinjam);
        $dtKembali = DateTimeImmutable::createFromFormat('Y-m-d', $tglKembaliRencana);
        if (!$dtPinjam || $dtPinjam->format('Y-m-d') !== $tglPinjam || !$dtKembali || $dtKembali->format('Y-m-d') !== $tglKembaliRencana) {
            return ['ok' => false, 'message' => 'Format tanggal pinjam dan rencana kembali tidak valid.'];
        }
        if ($dtKembali < $dtPinjam) {
            return ['ok' => false, 'message' => 'Tanggal rencana kembali tidak boleh lebih awal dari tanggal pinjam.'];
        }

        $pdo = Database::getConnection();
        try {
            $toolStmt = $pdo->prepare('SELECT id_alat, nama_alat, stok FROM alat WHERE id_alat = ? LIMIT 1');
            $toolStmt->execute([$idAlat]);
            $tool = $toolStmt->fetch();
            if (!$tool) {
                return ['ok' => false, 'message' => 'Jenis alat tidak ditemukan.'];
            }
            $stok = (int) $tool['stok'];
            if ($stok < $jumlah) {
                return ['ok' => false, 'message' => "Stok tersedia untuk {$tool['nama_alat']} saat ini hanya {$stok} unit."];
            }

            $stmt = $pdo->prepare('CALL sp_ajukan_peminjaman(:id_user, :id_alat, :jumlah, :tgl_pinjam, :tgl_kembali)');
            $stmt->execute([
                'id_user' => $idUser,
                'id_alat' => $idAlat,
                'jumlah' => $jumlah,
                'tgl_pinjam' => $tglPinjam,
                'tgl_kembali' => $tglKembaliRencana,
            ]);
            $row = $stmt->fetch();
            while ($stmt->nextRowset()) {
            }
            $stmt->closeCursor();

            $newId = (int) ($row['id_peminjaman'] ?? 0);
            $cleanNote = $catatan !== null ? trim($catatan) : '';
            if ($newId > 0 && $cleanNote !== '') {
                $upd = $pdo->prepare('UPDATE peminjaman SET catatan = :catatan WHERE id_peminjaman = :id');
                $upd->execute([
                    'catatan' => mb_substr($cleanNote, 0, 255, 'UTF-8'),
                    'id' => $newId,
                ]);
            }

            return [
                'ok' => true,
                'message' => "Pengajuan peminjaman #{$newId} ({$tool['nama_alat']}, {$jumlah} unit) berhasil dikirim.",
                'id_peminjaman' => $newId,
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => Database::friendlyError($e, 'Gagal mengajukan peminjaman.')];
        }
    }

    /**
     * Pembatalan pengajuan oleh peminjam selama status masih menunggu verifikasi.
     *
     * @return array{ok: bool, message: string}
     */
    public static function cancelByUser(int $idPeminjaman, int $idUser): array
    {
        if ($idPeminjaman <= 0 || $idUser <= 0) {
            return ['ok' => false, 'message' => 'Parameter pembatalan tidak valid.'];
        }

        $pdo = Database::getConnection();
        try {
            $stmt = $pdo->prepare('SELECT id_peminjaman, id_user, status FROM peminjaman WHERE id_peminjaman = ? LIMIT 1');
            $stmt->execute([$idPeminjaman]);
            $row = $stmt->fetch();

            if (!$row || (int) $row['id_user'] !== $idUser) {
                return ['ok' => false, 'message' => 'Pengajuan peminjaman tidak ditemukan pada akun Anda.'];
            }
            if ((string) $row['status'] !== 'menunggu') {
                return ['ok' => false, 'message' => 'Hanya pengajuan berstatus menunggu yang dapat dibatalkan.'];
            }

            $del = $pdo->prepare("DELETE FROM peminjaman WHERE id_peminjaman = ? AND id_user = ? AND status = 'menunggu'");
            $del->execute([$idPeminjaman, $idUser]);

            if ($del->rowCount() < 1) {
                return ['ok' => false, 'message' => 'Pengajuan gagal dibatalkan atau sudah diproses petugas.'];
            }

            return ['ok' => true, 'message' => "Pengajuan peminjaman #{$idPeminjaman} berhasil dibatalkan."];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => Database::friendlyError($e, 'Gagal membatalkan pengajuan peminjaman.')];
        }
    }
}
