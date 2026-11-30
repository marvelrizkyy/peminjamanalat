-- Migrasi Sistem Barcode Per Unit (Individual Asset Barcode)
-- Aman dijalankan berulang (idempoten) tanpa menghapus kolom atau riwayat transaksi lama.

ALTER TABLE `alat`
  ADD COLUMN IF NOT EXISTS `last_unit_seq` int(11) NOT NULL DEFAULT 0 AFTER `kondisi`;

CREATE TABLE IF NOT EXISTS `alat_unit` (
  `id_unit` int(11) NOT NULL AUTO_INCREMENT,
  `id_alat` int(11) NOT NULL,
  `barcode` varchar(40) NOT NULL,
  `kondisi_unit` enum('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `status_unit` enum('tersedia','dipinjam','rusak','tidak aktif') NOT NULL DEFAULT 'tersedia',
  `catatan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_unit`),
  UNIQUE KEY `uq_alat_unit_barcode` (`barcode`),
  KEY `fk_unit_alat` (`id_alat`),
  KEY `idx_unit_status` (`status_unit`),
  KEY `idx_unit_kondisi` (`kondisi_unit`),
  CONSTRAINT `fk_unit_alat` FOREIGN KEY (`id_alat`) REFERENCES `alat` (`id_alat`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `peminjaman_detail` (
  `id_detail` int(11) NOT NULL AUTO_INCREMENT,
  `id_peminjaman` int(11) NOT NULL,
  `id_unit` int(11) NOT NULL,
  `barcode_unit` varchar(40) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_detail`),
  UNIQUE KEY `uq_peminjaman_detail_pair` (`id_peminjaman`, `id_unit`),
  KEY `fk_pd_peminjaman` (`id_peminjaman`),
  KEY `fk_pd_unit` (`id_unit`),
  CONSTRAINT `fk_pd_peminjaman` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pd_unit` FOREIGN KEY (`id_unit`) REFERENCES `alat_unit` (`id_unit`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `pengembalian_detail` (
  `id_pengembalian_detail` int(11) NOT NULL AUTO_INCREMENT,
  `id_pengembalian` int(11) NOT NULL,
  `id_unit` int(11) NOT NULL,
  `kondisi_kembali` enum('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `catatan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_pengembalian_detail`),
  UNIQUE KEY `uq_pengembalian_detail_pair` (`id_pengembalian`, `id_unit`),
  KEY `fk_pgd_pengembalian` (`id_pengembalian`),
  KEY `fk_pgd_unit` (`id_unit`),
  CONSTRAINT `fk_pgd_pengembalian` FOREIGN KEY (`id_pengembalian`) REFERENCES `pengembalian` (`id_pengembalian`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pgd_unit` FOREIGN KEY (`id_unit`) REFERENCES `alat_unit` (`id_unit`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DELIMITER $$

DROP TRIGGER IF EXISTS `trg_alat_unit_ai_sync_stok`$$
CREATE DEFINER=`root`@`localhost` TRIGGER `trg_alat_unit_ai_sync_stok` AFTER INSERT ON `alat_unit` FOR EACH ROW
BEGIN
    UPDATE alat
    SET stok = (SELECT COUNT(*) FROM alat_unit WHERE id_alat = NEW.id_alat AND status_unit = 'tersedia')
    WHERE id_alat = NEW.id_alat;
END$$

DROP TRIGGER IF EXISTS `trg_alat_unit_au_sync_stok`$$
CREATE DEFINER=`root`@`localhost` TRIGGER `trg_alat_unit_au_sync_stok` AFTER UPDATE ON `alat_unit` FOR EACH ROW
BEGIN
    IF OLD.status_unit <> NEW.status_unit OR OLD.id_alat <> NEW.id_alat THEN
        UPDATE alat
        SET stok = (SELECT COUNT(*) FROM alat_unit WHERE id_alat = NEW.id_alat AND status_unit = 'tersedia')
        WHERE id_alat = NEW.id_alat;
        IF OLD.id_alat <> NEW.id_alat THEN
            UPDATE alat
            SET stok = (SELECT COUNT(*) FROM alat_unit WHERE id_alat = OLD.id_alat AND status_unit = 'tersedia')
            WHERE id_alat = OLD.id_alat;
        END IF;
    END IF;
END$$

DROP TRIGGER IF EXISTS `trg_alat_unit_ad_sync_stok`$$
CREATE DEFINER=`root`@`localhost` TRIGGER `trg_alat_unit_ad_sync_stok` AFTER DELETE ON `alat_unit` FOR EACH ROW
BEGIN
    UPDATE alat
    SET stok = (SELECT COUNT(*) FROM alat_unit WHERE id_alat = OLD.id_alat AND status_unit = 'tersedia')
    WHERE id_alat = OLD.id_alat;
END$$

DROP TRIGGER IF EXISTS `trg_pengembalian_ai`$$
CREATE DEFINER=`root`@`localhost` TRIGGER `trg_pengembalian_ai` AFTER INSERT ON `pengembalian` FOR EACH ROW
BEGIN
    -- Pemulihan stok master ditangani otomatis oleh trigger sinkronisasi alat_unit
    UPDATE peminjaman
    SET status = 'dikembalikan'
    WHERE id_peminjaman = NEW.id_peminjaman;
END$$

DROP PROCEDURE IF EXISTS `sp_setujui_peminjaman`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_setujui_peminjaman` (IN `p_id_peminjaman` INT, IN `p_id_petugas` INT)
BEGIN
    DECLARE v_alat INT;
    DECLARE v_jumlah INT;
    DECLARE v_status VARCHAR(20);
    DECLARE v_stok INT;
    DECLARE v_done INT DEFAULT 0;
    DECLARE v_unit_id INT;
    DECLARE v_unit_bc VARCHAR(40);
    DECLARE v_assigned INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT id_alat, jumlah, status
    INTO v_alat, v_jumlah, v_status
    FROM peminjaman
    WHERE id_peminjaman = p_id_peminjaman
    FOR UPDATE;

    IF v_status IS NULL OR v_status <> 'menunggu' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'GAGAL: Status bukan menunggu';
    END IF;

    SELECT COUNT(*) INTO v_stok
    FROM alat_unit u
    WHERE u.id_alat = v_alat
      AND u.status_unit = 'tersedia'
      AND u.kondisi_unit = 'baik'
      AND NOT EXISTS (
          SELECT 1
          FROM peminjaman_detail pd
          JOIN peminjaman pm ON pm.id_peminjaman = pd.id_peminjaman
          WHERE pd.id_unit = u.id_unit
            AND pm.status IN ('menunggu', 'disetujui')
      )
    FOR UPDATE;

    IF v_stok < v_jumlah THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'GAGAL: Stok tidak mencukupi';
    END IF;

    WHILE v_assigned < v_jumlah DO
        SET v_unit_id = NULL;
        SELECT u.id_unit, u.barcode
        INTO v_unit_id, v_unit_bc
        FROM alat_unit u
        WHERE u.id_alat = v_alat
          AND u.status_unit = 'tersedia'
          AND u.kondisi_unit = 'baik'
          AND NOT EXISTS (
              SELECT 1
              FROM peminjaman_detail pd
              JOIN peminjaman pm ON pm.id_peminjaman = pd.id_peminjaman
              WHERE pd.id_unit = u.id_unit
                AND pm.status IN ('menunggu', 'disetujui')
          )
        ORDER BY u.id_unit ASC
        LIMIT 1
        FOR UPDATE;

        IF v_unit_id IS NULL THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'GAGAL: Unit tersedia tidak mencukupi';
        END IF;

        INSERT INTO peminjaman_detail (id_peminjaman, id_unit, barcode_unit)
        VALUES (p_id_peminjaman, v_unit_id, v_unit_bc);

        UPDATE alat_unit
        SET status_unit = 'dipinjam'
        WHERE id_unit = v_unit_id;

        SET v_assigned = v_assigned + 1;
    END WHILE;

    UPDATE peminjaman
    SET status = 'disetujui',
        id_petugas = p_id_petugas
    WHERE id_peminjaman = p_id_peminjaman;

    COMMIT;

    SELECT 'BERHASIL' AS pesan;
END$$

DROP PROCEDURE IF EXISTS `sp_setujui_peminjaman_unit`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_setujui_peminjaman_unit` (IN `p_id_peminjaman` INT, IN `p_id_petugas` INT, IN `p_unit_ids` TEXT)
BEGIN
    DECLARE v_alat INT;
    DECLARE v_jumlah INT;
    DECLARE v_status VARCHAR(20);
    DECLARE v_list TEXT;
    DECLARE v_pos INT;
    DECLARE v_token VARCHAR(32);
    DECLARE v_unit_id INT;
    DECLARE v_unit_alat INT;
    DECLARE v_unit_status VARCHAR(20);
    DECLARE v_unit_kondisi VARCHAR(20);
    DECLARE v_unit_bc VARCHAR(40);
    DECLARE v_active_cnt INT;
    DECLARE v_assigned INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT id_alat, jumlah, status
    INTO v_alat, v_jumlah, v_status
    FROM peminjaman
    WHERE id_peminjaman = p_id_peminjaman
    FOR UPDATE;

    IF v_status IS NULL OR v_status <> 'menunggu' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'GAGAL: Status bukan menunggu';
    END IF;

    SET v_list = TRIM(COALESCE(p_unit_ids, ''));
    IF v_list = '' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'GAGAL: Pilih unit fisik yang akan dipinjam';
    END IF;

    WHILE LENGTH(v_list) > 0 DO
        SET v_pos = LOCATE(',', v_list);
        IF v_pos > 0 THEN
            SET v_token = TRIM(SUBSTRING(v_list, 1, v_pos - 1));
            SET v_list = TRIM(SUBSTRING(v_list, v_pos + 1));
        ELSE
            SET v_token = TRIM(v_list);
            SET v_list = '';
        END IF;

        IF v_token <> '' THEN
            SET v_unit_id = CAST(v_token AS UNSIGNED);
            SET v_unit_alat = NULL;
            SET v_unit_status = NULL;
            SET v_unit_kondisi = NULL;
            SET v_unit_bc = NULL;

            SELECT id_alat, status_unit, kondisi_unit, barcode
            INTO v_unit_alat, v_unit_status, v_unit_kondisi, v_unit_bc
            FROM alat_unit
            WHERE id_unit = v_unit_id
            FOR UPDATE;

            IF v_unit_alat IS NULL OR v_unit_alat <> v_alat THEN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'GAGAL: Unit tidak sesuai dengan alat yang diajukan';
            END IF;

            IF v_unit_status <> 'tersedia' THEN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'GAGAL: Salah satu unit sudah dipinjam, rusak, atau tidak aktif';
            END IF;

            IF v_unit_kondisi <> 'baik' THEN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'GAGAL: Unit dengan kondisi rusak tidak dapat dipinjam';
            END IF;

            SELECT COUNT(*) INTO v_active_cnt
            FROM peminjaman_detail pd
            JOIN peminjaman pm ON pm.id_peminjaman = pd.id_peminjaman
            WHERE pd.id_unit = v_unit_id
              AND pm.status IN ('menunggu', 'disetujui');

            IF v_active_cnt > 0 THEN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'GAGAL: Unit masih terhubung dengan peminjaman aktif lain';
            END IF;

            INSERT INTO peminjaman_detail (id_peminjaman, id_unit, barcode_unit)
            VALUES (p_id_peminjaman, v_unit_id, v_unit_bc);

            UPDATE alat_unit
            SET status_unit = 'dipinjam'
            WHERE id_unit = v_unit_id;

            SET v_assigned = v_assigned + 1;
        END IF;
    END WHILE;

    IF v_assigned <> v_jumlah THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'GAGAL: Jumlah unit yang dipilih harus sama dengan jumlah pengajuan';
    END IF;

    UPDATE peminjaman
    SET status = 'disetujui',
        id_petugas = p_id_petugas
    WHERE id_peminjaman = p_id_peminjaman;

    COMMIT;

    SELECT 'BERHASIL' AS pesan;
END$$

DROP PROCEDURE IF EXISTS `sp_proses_pengembalian`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_proses_pengembalian` (IN `p_id_peminjaman` INT, IN `p_id_petugas` INT, IN `p_tgl_kembali` DATE, IN `p_kondisi` VARCHAR(20))
BEGIN
    DECLARE v_rencana DATE;
    DECLARE v_jumlah INT;
    DECLARE v_status VARCHAR(20);
    DECLARE v_hari INT;
    DECLARE v_denda DECIMAL(10,2);
    DECLARE v_id_pengembalian INT;
    DECLARE v_next_status VARCHAR(20);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT tgl_kembali_rencana, jumlah, status
    INTO v_rencana, v_jumlah, v_status
    FROM peminjaman
    WHERE id_peminjaman = p_id_peminjaman
    FOR UPDATE;

    IF v_status IS NULL OR v_status <> 'disetujui' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Peminjaman belum disetujui';
    END IF;

    SET v_hari = GREATEST(DATEDIFF(p_tgl_kembali, v_rencana), 0);
    SET v_denda = fn_hitung_denda(v_rencana, p_tgl_kembali, v_jumlah);

    INSERT INTO pengembalian
    (id_peminjaman, id_petugas, tgl_kembali, kondisi_kembali, hari_terlambat, denda)
    VALUES
    (p_id_peminjaman, p_id_petugas, p_tgl_kembali, p_kondisi, v_hari, v_denda);

    SET v_id_pengembalian = LAST_INSERT_ID();
    SET v_next_status = IF(p_kondisi = 'baik', 'tersedia', 'rusak');

    INSERT IGNORE INTO pengembalian_detail (id_pengembalian, id_unit, kondisi_kembali)
    SELECT v_id_pengembalian, pd.id_unit, p_kondisi
    FROM peminjaman_detail pd
    WHERE pd.id_peminjaman = p_id_peminjaman;

    UPDATE alat_unit u
    JOIN peminjaman_detail pd ON pd.id_unit = u.id_unit
    SET u.kondisi_unit = p_kondisi,
        u.status_unit = v_next_status
    WHERE pd.id_peminjaman = p_id_peminjaman;

    COMMIT;

    SELECT v_hari AS hari_terlambat,
           v_denda AS denda,
           v_id_pengembalian AS id_pengembalian;
END$$

DELIMITER ;

CREATE OR REPLACE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_inventaris_alat` AS
SELECT
  a.id_alat AS id_alat,
  a.kode_alat AS kode_alat,
  a.barcode AS barcode,
  a.nama_alat AS nama_alat,
  k.nama_kategori AS nama_kategori,
  a.kondisi AS kondisi,
  COALESCE(u.unit_tersedia, 0) AS stok_tersedia,
  COALESCE(u.unit_dipinjam, 0) AS sedang_dipinjam,
  COALESCE(u.unit_rusak, 0) AS unit_rusak,
  COALESCE(u.unit_nonaktif, 0) AS unit_nonaktif,
  COALESCE(u.total_unit, 0) AS total_aset
FROM alat a
JOIN kategori k ON a.id_kategori = k.id_kategori
LEFT JOIN (
  SELECT
    id_alat,
    SUM(CASE WHEN status_unit = 'tersedia' THEN 1 ELSE 0 END) AS unit_tersedia,
    SUM(CASE WHEN status_unit = 'dipinjam' THEN 1 ELSE 0 END) AS unit_dipinjam,
    SUM(CASE WHEN status_unit = 'rusak' THEN 1 ELSE 0 END) AS unit_rusak,
    SUM(CASE WHEN status_unit = 'tidak aktif' THEN 1 ELSE 0 END) AS unit_nonaktif,
    COUNT(*) AS total_unit
  FROM alat_unit
  GROUP BY id_alat
) u ON a.id_alat = u.id_alat;

CREATE OR REPLACE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_laporan_peminjaman` AS
SELECT
  p.id_peminjaman AS id_peminjaman,
  u.nama_lengkap AS peminjam,
  a.nama_alat AS nama_alat,
  k.nama_kategori AS nama_kategori,
  p.jumlah AS jumlah,
  COALESCE(pd.barcode_unit_list, '-') AS barcode_unit,
  p.tgl_pinjam AS tgl_pinjam,
  p.tgl_kembali_rencana AS tgl_kembali_rencana,
  pg.tgl_kembali AS tgl_kembali,
  COALESCE(pg.denda, 0) AS denda,
  p.status AS status
FROM peminjaman p
JOIN users u ON p.id_user = u.id_user
JOIN alat a ON p.id_alat = a.id_alat
JOIN kategori k ON a.id_kategori = k.id_kategori
LEFT JOIN pengembalian pg ON p.id_peminjaman = pg.id_peminjaman
LEFT JOIN (
  SELECT id_peminjaman, GROUP_CONCAT(barcode_unit ORDER BY barcode_unit SEPARATOR ', ') AS barcode_unit_list
  FROM peminjaman_detail
  GROUP BY id_peminjaman
) pd ON p.id_peminjaman = pd.id_peminjaman;
