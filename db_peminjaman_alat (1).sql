-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 30, 2026 at 05:30 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_peminjaman_alat`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ajukan_peminjaman` (IN `p_id_user` INT, IN `p_id_alat` INT, IN `p_jumlah` INT, IN `p_tgl_pinjam` DATE, IN `p_tgl_kembali` DATE)   BEGIN
    IF fn_pinjam_aktif(p_id_user) >= 3 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Maksimal 3 peminjaman aktif';
    END IF;

    INSERT INTO peminjaman
    (id_user,id_alat,jumlah,tgl_pinjam,tgl_kembali_rencana)
    VALUES
    (p_id_user,p_id_alat,p_jumlah,p_tgl_pinjam,p_tgl_kembali);

    SELECT LAST_INSERT_ID() AS id_peminjaman;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_proses_pengembalian` (IN `p_id_peminjaman` INT, IN `p_id_petugas` INT, IN `p_tgl_kembali` DATE, IN `p_kondisi` VARCHAR(20))   BEGIN
    DECLARE v_rencana DATE;
    DECLARE v_jumlah INT;
    DECLARE v_status VARCHAR(20);
    DECLARE v_hari INT;
    DECLARE v_denda DECIMAL(10,2);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT tgl_kembali_rencana,jumlah,status
    INTO v_rencana,v_jumlah,v_status
    FROM peminjaman
    WHERE id_peminjaman=p_id_peminjaman
    FOR UPDATE;

    IF v_status IS NULL OR v_status <> 'disetujui' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Peminjaman belum disetujui';
    END IF;

    SET v_hari = GREATEST(
        DATEDIFF(p_tgl_kembali,v_rencana),0
    );

    SET v_denda = fn_hitung_denda(
        v_rencana,p_tgl_kembali,v_jumlah
    );

    INSERT INTO pengembalian
    (id_peminjaman,id_petugas,tgl_kembali,
     kondisi_kembali,hari_terlambat,denda)
    VALUES
    (p_id_peminjaman,p_id_petugas,p_tgl_kembali,
     p_kondisi,v_hari,v_denda);

    COMMIT;

    SELECT v_hari AS hari_terlambat,
           v_denda AS denda;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_setujui_peminjaman` (IN `p_id_peminjaman` INT, IN `p_id_petugas` INT)   BEGIN
    DECLARE v_alat INT;
    DECLARE v_jumlah INT;
    DECLARE v_status VARCHAR(20);
    DECLARE v_stok INT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT id_alat,jumlah,status
    INTO v_alat,v_jumlah,v_status
    FROM peminjaman
    WHERE id_peminjaman=p_id_peminjaman
    FOR UPDATE;

    IF v_status IS NULL OR v_status <> 'menunggu' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'GAGAL: Status bukan menunggu';
    END IF;

    SELECT stok INTO v_stok
    FROM alat
    WHERE id_alat=v_alat
    FOR UPDATE;

    IF v_stok < v_jumlah THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'GAGAL: Stok tidak mencukupi';
    END IF;

    UPDATE alat
    SET stok=stok-v_jumlah
    WHERE id_alat=v_alat;

    UPDATE peminjaman
    SET status='disetujui',
        id_petugas=p_id_petugas
    WHERE id_peminjaman=p_id_peminjaman;

    COMMIT;

    SELECT 'BERHASIL' AS pesan;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_tolak_peminjaman` (IN `p_id_peminjaman` INT, IN `p_id_petugas` INT, IN `p_catatan` VARCHAR(255))   BEGIN
    UPDATE peminjaman
    SET status='ditolak',
        id_petugas=p_id_petugas,
        catatan=p_catatan
    WHERE id_peminjaman=p_id_peminjaman
    AND status='menunggu';

    IF ROW_COUNT()=0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'GAGAL: Peminjaman tidak ditemukan atau bukan menunggu';
    END IF;
END$$

--
-- Functions
--
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_hitung_denda` (`p_rencana` DATE, `p_kembali` DATE, `p_jumlah` INT) RETURNS DECIMAL(10,2) DETERMINISTIC BEGIN
    DECLARE v_hari INT;

    SET v_hari = DATEDIFF(p_kembali, p_rencana);

    IF v_hari > 0 THEN
        RETURN v_hari * p_jumlah * 2000;
    ELSE
        RETURN 0;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_pinjam_aktif` (`p_id_user` INT) RETURNS INT(11) READS SQL DATA BEGIN
    DECLARE total INT;

    SELECT COUNT(*) INTO total
    FROM peminjaman
    WHERE id_user = p_id_user
    AND status IN ('menunggu','disetujui');

    RETURN total;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `alat`
--

CREATE TABLE `alat` (
  `id_alat` int(11) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `kode_alat` varchar(20) NOT NULL,
  `barcode` varchar(30) DEFAULT NULL,
  `nama_alat` varchar(100) NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `kondisi` enum('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `keterangan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `alat`
--

INSERT INTO `alat` (`id_alat`, `id_kategori`, `kode_alat`, `barcode`, `nama_alat`, `stok`, `kondisi`, `keterangan`) VALUES
(1, 1, 'ALT-001', 'ALT-001', 'Laptop Praktik', 10, 'baik', NULL),
(2, 1, 'ALT-002', 'ALT-002', 'Mouse USB', 15, 'baik', NULL),
(3, 2, 'ALT-003', 'ALT-003', 'Router MikroTik', 5, 'baik', NULL),
(4, 2, 'ALT-004', 'ALT-004', 'Switch 8 Port', 6, 'baik', NULL),
(5, 2, 'ALT-005', 'ALT-005', 'Crimping Tool', 8, 'baik', NULL),
(6, 3, 'ALT-006', 'ALT-006', 'Multimeter Digital', 6, 'baik', NULL),
(7, 3, 'ALT-007', 'ALT-007', 'Solder Set', 5, 'rusak ringan', NULL),
(8, 4, 'ALT-008', 'ALT-008', 'Proyektor', 3, 'baik', NULL),
(9, 1, 'ALT-009', 'ALT-009', 'Keyboard USB', 12, 'baik', NULL);

--
-- Triggers `alat`
--
DELIMITER $$
CREATE TRIGGER `trg_alat_bi_barcode` BEFORE INSERT ON `alat` FOR EACH ROW BEGIN
    IF NEW.barcode IS NULL OR NEW.barcode='' THEN
        SET NEW.barcode=NEW.kode_alat;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_alat_bu_cek_stok` BEFORE UPDATE ON `alat` FOR EACH ROW BEGIN
    IF NEW.stok < 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Stok alat tidak boleh negatif';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int(11) NOT NULL,
  `nama_kategori` varchar(50) NOT NULL,
  `deskripsi` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`) VALUES
(1, 'Komputer', 'Peralatan komputer'),
(2, 'Jaringan', 'Peralatan jaringan'),
(3, 'Elektronika', 'Peralatan elektronika'),
(4, 'Presentasi', 'Peralatan presentasi');

-- --------------------------------------------------------

--
-- Table structure for table `log_aktivitas`
--

CREATE TABLE `log_aktivitas` (
  `id_log` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `aktivitas` varchar(100) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `waktu` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `log_aktivitas`
--

INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES
(1, 4, 'PENGAJUAN PEMINJAMAN', 'Peminjaman ID 1 jumlah 2', '2026-11-30 02:51:41'),
(2, 2, 'STATUS DISETUJUI', 'Status berubah dari menunggu menjadi disetujui', '2026-11-30 02:51:48'),
(3, 2, 'STATUS DIKEMBALIKAN', 'Status berubah dari disetujui menjadi dikembalikan', '2026-11-30 02:52:02'),
(4, 3, 'PENGAJUAN PEMINJAMAN', 'Peminjaman ID 2 jumlah 5', '2026-11-30 02:52:34'),
(5, 2, 'STATUS DITOLAK', 'Status berubah dari menunggu menjadi ditolak', '2026-11-30 02:52:56'),
(6, 3, 'PENGAJUAN PEMINJAMAN', 'Peminjaman ID 3 jumlah 1', '2026-11-30 02:53:07'),
(7, 3, 'PENGAJUAN PEMINJAMAN', 'Peminjaman ID 4 jumlah 1', '2026-11-30 02:53:07'),
(8, 3, 'PENGAJUAN PEMINJAMAN', 'Peminjaman ID 5 jumlah 1', '2026-11-30 02:53:08'),
(9, 4, 'PENGAJUAN PEMINJAMAN', 'Peminjaman ID 6 jumlah 1', '2026-11-30 02:54:54');

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id_peminjaman` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_alat` int(11) NOT NULL,
  `id_petugas` int(11) DEFAULT NULL,
  `jumlah` int(11) NOT NULL DEFAULT 1,
  `tgl_pengajuan` datetime NOT NULL DEFAULT current_timestamp(),
  `tgl_pinjam` date NOT NULL,
  `tgl_kembali_rencana` date NOT NULL,
  `status` enum('menunggu','disetujui','ditolak','dikembalikan') NOT NULL DEFAULT 'menunggu',
  `catatan` varchar(255) DEFAULT NULL
) ;

--
-- Dumping data for table `peminjaman`
--

INSERT INTO `peminjaman` (`id_peminjaman`, `id_user`, `id_alat`, `id_petugas`, `jumlah`, `tgl_pengajuan`, `tgl_pinjam`, `tgl_kembali_rencana`, `status`, `catatan`) VALUES
(1, 4, 3, 2, 2, '2026-11-30 09:51:41', '2026-11-30', '2026-12-02', 'dikembalikan', NULL),
(2, 3, 8, 2, 5, '2026-11-30 09:52:34', '2026-11-30', '2026-12-02', 'ditolak', 'Stok tidak mencukupi'),
(3, 3, 1, NULL, 1, '2026-11-30 09:53:07', '2026-11-30', '2026-12-03', 'menunggu', NULL),
(4, 3, 2, NULL, 1, '2026-11-30 09:53:07', '2026-11-30', '2026-12-03', 'menunggu', NULL),
(5, 3, 4, NULL, 1, '2026-11-30 09:53:08', '2026-11-30', '2026-12-03', 'menunggu', NULL),
(6, 4, 6, 2, 1, '2026-11-30 09:54:54', '2026-11-20', '2026-11-25', 'disetujui', NULL);

--
-- Triggers `peminjaman`
--
DELIMITER $$
CREATE TRIGGER `trg_peminjaman_ai_log` AFTER INSERT ON `peminjaman` FOR EACH ROW BEGIN
    INSERT INTO log_aktivitas
    (id_user,aktivitas,keterangan)
    VALUES
    (NEW.id_user,
     'PENGAJUAN PEMINJAMAN',
     CONCAT('Peminjaman ID ',NEW.id_peminjaman,
            ' jumlah ',NEW.jumlah));
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_peminjaman_au_log` AFTER UPDATE ON `peminjaman` FOR EACH ROW BEGIN
    IF OLD.status <> NEW.status THEN
        INSERT INTO log_aktivitas
        (id_user,aktivitas,keterangan)
        VALUES
        (COALESCE(NEW.id_petugas,NEW.id_user),
         CONCAT('STATUS ',UPPER(NEW.status)),
         CONCAT('Status berubah dari ',
                OLD.status,' menjadi ',NEW.status));
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `pengembalian`
--

CREATE TABLE `pengembalian` (
  `id_pengembalian` int(11) NOT NULL,
  `id_peminjaman` int(11) NOT NULL,
  `id_petugas` int(11) NOT NULL,
  `tgl_kembali` date NOT NULL,
  `kondisi_kembali` enum('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `hari_terlambat` int(11) NOT NULL DEFAULT 0,
  `denda` decimal(10,2) NOT NULL DEFAULT 0.00,
  `catatan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pengembalian`
--

INSERT INTO `pengembalian` (`id_pengembalian`, `id_peminjaman`, `id_petugas`, `tgl_kembali`, `kondisi_kembali`, `hari_terlambat`, `denda`, `catatan`) VALUES
(1, 1, 2, '2026-12-06', 'baik', 4, 16000.00, NULL);

--
-- Triggers `pengembalian`
--
DELIMITER $$
CREATE TRIGGER `trg_pengembalian_ai` AFTER INSERT ON `pengembalian` FOR EACH ROW BEGIN
    DECLARE v_alat INT;
    DECLARE v_jumlah INT;

    SELECT id_alat,jumlah
    INTO v_alat,v_jumlah
    FROM peminjaman
    WHERE id_peminjaman=NEW.id_peminjaman;

    UPDATE alat
    SET stok=stok+v_jumlah
    WHERE id_alat=v_alat;

    UPDATE peminjaman
    SET status='dikembalikan'
    WHERE id_peminjaman=NEW.id_peminjaman;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','petugas','peminjam') NOT NULL DEFAULT 'peminjam',
  `no_telp` varchar(15) DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `no_telp`, `status`, `created_at`) VALUES
(1, 'Administrator', 'admin', '240be518fabd2724ddb6f04eeb1da5967448d7e831c08c8fa822809f74c720a9', 'admin', '081200000001', 'aktif', '2026-11-30 02:49:21'),
(2, 'Budi Petugas', 'petugas1', '2dad904f71aa0dcf6ea1addaa084a5865ffe448e4d3f900668e1cc7e7b6153d7', 'petugas', '081200000002', 'aktif', '2026-11-30 02:49:21'),
(3, 'Siti Aminah', 'siswa1', 'ca82d8a67832679fdc39c9156f087e31236b833ee7371eb3d6e081aeb90016c9', 'peminjam', '081200000003', 'aktif', '2026-11-30 02:49:21'),
(4, 'Andi Pratama', 'siswa2', 'ca82d8a67832679fdc39c9156f087e31236b833ee7371eb3d6e081aeb90016c9', 'peminjam', '081200000004', 'aktif', '2026-11-30 02:49:21');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_inventaris_alat`
-- (See below for the actual view)
--
CREATE TABLE `v_inventaris_alat` (
`id_alat` int(11)
,`kode_alat` varchar(20)
,`barcode` varchar(30)
,`nama_alat` varchar(100)
,`nama_kategori` varchar(50)
,`kondisi` enum('baik','rusak ringan','rusak berat')
,`stok_tersedia` int(11)
,`sedang_dipinjam` decimal(32,0)
,`total_aset` decimal(33,0)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_laporan_peminjaman`
-- (See below for the actual view)
--
CREATE TABLE `v_laporan_peminjaman` (
`id_peminjaman` int(11)
,`peminjam` varchar(100)
,`nama_alat` varchar(100)
,`nama_kategori` varchar(50)
,`jumlah` int(11)
,`tgl_pinjam` date
,`tgl_kembali_rencana` date
,`tgl_kembali` date
,`denda` decimal(10,2)
,`status` enum('menunggu','disetujui','ditolak','dikembalikan')
);

-- --------------------------------------------------------

--
-- Structure for view `v_inventaris_alat`
--
DROP TABLE IF EXISTS `v_inventaris_alat`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_inventaris_alat`  AS SELECT `a`.`id_alat` AS `id_alat`, `a`.`kode_alat` AS `kode_alat`, `a`.`barcode` AS `barcode`, `a`.`nama_alat` AS `nama_alat`, `k`.`nama_kategori` AS `nama_kategori`, `a`.`kondisi` AS `kondisi`, `a`.`stok` AS `stok_tersedia`, coalesce(`dp`.`sedang_dipinjam`,0) AS `sedang_dipinjam`, `a`.`stok`+ coalesce(`dp`.`sedang_dipinjam`,0) AS `total_aset` FROM ((`alat` `a` join `kategori` `k` on(`a`.`id_kategori` = `k`.`id_kategori`)) left join (select `peminjaman`.`id_alat` AS `id_alat`,sum(`peminjaman`.`jumlah`) AS `sedang_dipinjam` from `peminjaman` where `peminjaman`.`status` = 'disetujui' group by `peminjaman`.`id_alat`) `dp` on(`a`.`id_alat` = `dp`.`id_alat`)) ;

-- --------------------------------------------------------

--
-- Structure for view `v_laporan_peminjaman`
--
DROP TABLE IF EXISTS `v_laporan_peminjaman`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_laporan_peminjaman`  AS SELECT `p`.`id_peminjaman` AS `id_peminjaman`, `u`.`nama_lengkap` AS `peminjam`, `a`.`nama_alat` AS `nama_alat`, `k`.`nama_kategori` AS `nama_kategori`, `p`.`jumlah` AS `jumlah`, `p`.`tgl_pinjam` AS `tgl_pinjam`, `p`.`tgl_kembali_rencana` AS `tgl_kembali_rencana`, `pg`.`tgl_kembali` AS `tgl_kembali`, coalesce(`pg`.`denda`,0) AS `denda`, `p`.`status` AS `status` FROM ((((`peminjaman` `p` join `users` `u` on(`p`.`id_user` = `u`.`id_user`)) join `alat` `a` on(`p`.`id_alat` = `a`.`id_alat`)) join `kategori` `k` on(`a`.`id_kategori` = `k`.`id_kategori`)) left join `pengembalian` `pg` on(`p`.`id_peminjaman` = `pg`.`id_peminjaman`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `alat`
--
ALTER TABLE `alat`
  ADD PRIMARY KEY (`id_alat`),
  ADD UNIQUE KEY `kode_alat` (`kode_alat`),
  ADD UNIQUE KEY `uq_alat_barcode` (`barcode`),
  ADD KEY `fk_alat_kategori` (`id_kategori`),
  ADD KEY `idx_alat_nama` (`nama_alat`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`);

--
-- Indexes for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `fk_log_user` (`id_user`),
  ADD KEY `idx_log_waktu` (`waktu`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id_peminjaman`),
  ADD KEY `fk_peminjaman_user` (`id_user`),
  ADD KEY `fk_peminjaman_alat` (`id_alat`),
  ADD KEY `fk_peminjaman_petugas` (`id_petugas`),
  ADD KEY `idx_peminjaman_status` (`status`);

--
-- Indexes for table `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD PRIMARY KEY (`id_pengembalian`),
  ADD UNIQUE KEY `id_peminjaman` (`id_peminjaman`),
  ADD KEY `fk_pengembalian_petugas` (`id_petugas`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `alat`
--
ALTER TABLE `alat`
  MODIFY `id_alat` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id_peminjaman` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengembalian`
--
ALTER TABLE `pengembalian`
  MODIFY `id_pengembalian` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `alat`
--
ALTER TABLE `alat`
  ADD CONSTRAINT `fk_alat_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE;

--
-- Constraints for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD CONSTRAINT `fk_log_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `fk_peminjaman_alat` FOREIGN KEY (`id_alat`) REFERENCES `alat` (`id_alat`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_peminjaman_petugas` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_peminjaman_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE;

--
-- Constraints for table `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD CONSTRAINT `fk_pengembalian_peminjaman` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pengembalian_petugas` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
