# SIMPATI — Sistem Informasi Peminjaman dan Pengembalian Alat

Aplikasi web berbasis **PHP Native (PDO)** dan **MySQL/MariaDB** untuk mengelola inventaris peralatan, pengajuan & persetujuan peminjaman, pengembalian beserta perhitungan denda keterlambatan, pelaporan (Cetak, PDF, Excel `.xlsx`), serta audit log aktivitas.

Tahap pertama memfokuskan seluruh modul **Administrator**, sedangkan arsitektur untuk peran **Petugas** (`petugas/`) dan **Peminjam** (`peminjam/`) telah disiapkan melalui middleware RBAC dan lapisan service (`PeminjamanService::submit()`).

---

## Teknologi yang Digunakan

- **Backend:** PHP 8.2+ Native (tanpa framework) dengan ekstensi **PDO (`pdo_mysql`)** dan **prepared statements**.
- **Database:** MySQL / MariaDB (`db_peminjaman_alat`) memanfaatkan tabel relasional, *stored procedures*, *functions*, *triggers*, dan *views*.
- **Frontend:** HTML5 semantik (`<dialog>`, `<search>`, `popover`), CSS3 modular berlapis (`@layer`, CSS Custom Properties, desain *Modern Minimalist SaaS Dashboard* dengan *Soft Neumorphism* dan palet warna pastel `#F4F6F2`, `#087F78` Teal, `#FFD34E` Accent Yellow, `@container` responsive table), serta JavaScript ES6 modular (grafik SVG interaktif, barcode SVG **Code 128** per unit fisik, manajemen cetak label multi-ukuran, AJAX detail modal, kalkulasi denda langsung).
- **Ekspor:** Generator **PDF 1.4** & **Excel (`.xlsx`)** murni PHP di `helpers/export.php` (tanpa dependensi Composer maupun `ext-zip`).

---

## Struktur Folder

```text
peminjaman_alat/
├── admin/                  # Entry point route halaman Admin (dilindungi RBAC)
├── api/                    # Endpoint JSON terautentikasi (grafik, detail modal, hitung denda)
├── assets/
│   ├── css/app.css         # Desain sistem modern responsif & dark mode
│   └── js/                 # app.js, charts.js, barcode.js, pages.js
├── config/
│   ├── app.php             # Konstanta aplikasi, timezone, auto-detect BASE_URL
│   └── database.php        # Kredensial koneksi database
├── controllers/            # Logika handler request & form POST/GET
├── core/                   # Bootstrap, Database PDO, Auth, Middleware, Csrf, Flash, Validator
├── helpers/                # Format Rupiah/tanggal, ikon SVG, ekspor PDF & Excel
├── models/                 # Query PDO untuk tabel, view v_inventaris_alat & v_laporan_peminjaman
├── peminjam/               # Kerangka arsitektur role Peminjam (pengembangan berikutnya)
├── petugas/                # Kerangka arsitektur role Petugas (pengembangan berikutnya)
├── scripts/
│   ├── migrate_units.php   # Migrasi aman database & data ke sistem barcode per unit
│   └── setup_admin.php     # Utilitas CLI setup & reset password akun Admin
├── services/               # Layanan stored procedure (peminjaman, pengembalian) & log aktivitas
├── storage/                # Penyimpanan internal (token & backup otomatis, dilindungi .htaccess)
├── views/                  # Template layout, komponen UI, dan halaman Admin
├── db_peminjaman_alat (1).sql
├── index.php
├── login.php
├── logout.php
├── setup_admin.php
└── README.md
```

---

## Persyaratan Sistem

- **XAMPP** dengan **Apache** dan **MySQL/MariaDB** (disarankan PHP 8.1+ dan MariaDB 10.4+).
- Ekstensi PHP aktif: `pdo_mysql`, `mbstring`, `openssl`, `json`, `zlib`.
- Browser modern (Chrome, Edge, Firefox, atau Safari).

---

## Cara Membuat Database & Import File SQL (phpMyAdmin)

> **Penting:** File `db_peminjaman_alat (1).sql` tidak menyertakan perintah `CREATE DATABASE`, sehingga database harus dibuat terlebih dahulu sebelum proses import.

1. Buka **XAMPP Control Panel**, lalu klik **Start** pada layanan **Apache** dan **MySQL**.
2. Buka browser dan akses `http://localhost/phpmyadmin`.
3. Klik **New / Baru** di panel kiri.
4. Isi nama database tepat: `db_peminjaman_alat` dengan collation `utf8mb4_general_ci`, lalu klik **Create / Buat**.
5. Pilih database `db_peminjaman_alat`, buka tab **Import**.
6. Klik **Choose File** dan pilih `db_peminjaman_alat (1).sql` dari folder project.
7. Klik **Import / Go** dan pastikan seluruh tabel, views (`v_inventaris_alat`, `v_laporan_peminjaman`), functions (`fn_hitung_denda`, `fn_pinjam_aktif`), stored procedures (`sp_ajukan_peminjaman`, `sp_setujui_peminjaman`, `sp_tolak_peminjaman`, `sp_proses_pengembalian`), dan triggers berhasil dibuat.
8. **Jalankan Migrasi Barcode Per Unit (`alat_unit`, `peminjaman_detail`, `pengembalian_detail`):**

```bash
php scripts/migrate_units.php
```

Script ini menjalankan `migrations/001_unit_barcode_system.sql` secara aman tanpa menghapus kolom/data lama, menghasilkan barcode unik Code 128 untuk setiap unit fisik (contoh `ALT-002-001`, `ALT-002-002`, `ALT-002-003`), serta menyinkronkan `alat.stok` otomatis melalui trigger.

---

## Cara Mengatur Koneksi Database

Buka file `config/database.php` dan sesuaikan kredensial MySQL XAMPP Anda (default XAMPP menggunakan user `root` tanpa password):

```php
return [
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => getenv('DB_PORT') ?: '3306',
    'dbname' => getenv('DB_NAME') ?: 'db_peminjaman_alat',
    'username' => getenv('DB_USER') ?: 'root',
    'password' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    'charset' => 'utf8mb4',
];
```

---

## Cara Menjalankan Project Melalui XAMPP

1. Pastikan folder project berada di direktori `htdocs` XAMPP (contoh: `C:\xampp_baru\htdocs\peminjaman_alat`).
2. Jalankan layanan **Apache** dan **MySQL** di XAMPP.
3. Akses aplikasi di browser:
   `http://localhost/peminjaman_alat/`

---

## Cara Membuat atau Mengatur Akun Admin

Data contoh di file SQL menggunakan format hash lama (64 karakter heksadesimal), sedangkan sistem ini mewajibkan `password_hash()` dan `password_verify()` PHP demi keamanan. Oleh karena itu, **lakukan setup password Admin terlebih dahulu** dengan salah satu cara berikut:

### Opsi 1 — Melalui Web Setup Lokal (`setup_admin.php`)
1. Buka `http://localhost/peminjaman_alat/setup_admin.php` dari perangkat yang sama (`localhost` / `127.0.0.1`).
2. Cukup masukkan **Username** (misal `admin` atau username admin baru) dan **Password** (min. 6 karakter), lalu klik **Simpan Akun Admin**.
3. Setelah berhasil, halaman `setup_admin.php` terkunci otomatis dan Anda dapat langsung login di `login.php`.

### Opsi 2 — Melalui Terminal / XAMPP Shell (CLI)
Jalankan perintah berikut di folder project:

```bash
php scripts/setup_admin.php
```

Atau langsung menggunakan argumen:

```bash
php scripts/setup_admin.php --username=admin --password=PasswordKuatAnda123
```

Jika suatu saat Anda perlu membuka kembali halaman web `setup_admin.php` untuk reset darurat:

```bash
php scripts/setup_admin.php --unlock
```

---

## Cara Login

1. Buka `http://localhost/peminjaman_alat/login.php`.
2. Masukkan **username** dan **password** Admin yang baru saja dikonfigurasi.
3. Pastikan status akun adalah `aktif`. Akun dengan status `nonaktif` ditolak saat login.
4. Setelah login berhasil, Anda diarahkan ke **Dashboard Admin**.

---

## Penjelasan Fitur Admin

1. **Dashboard:** Statistik nyata dari database (pengguna, alat, kategori, peminjaman per status, pengembalian, total denda, stok menipis), grafik tren peminjaman/pengembalian per periode (`7 Hari`, `30 Hari`, `6 Bulan`, `12 Bulan`), grafik donat status peminjaman, ringkasan kondisi inventaris, stok rendah, dan aktivitas terbaru.
2. **Data Pengguna:** Pencarian, filter role & status, tambah/edit pengguna (`password_hash`), detail modal + kuota pinjam aktif (`fn_pinjam_aktif`), toggle status aktif/nonaktif, dan hapus aman terhadap relasi transaksi.
3. **Kategori Alat:** Pencarian kategori, jumlah jenis & stok alat per kategori, tambah, edit, serta hapus dengan validasi relasi.
4. **Data Alat, Kelola Unit & Scan Barcode (`admin/alat.php`, `admin/alat_units.php`):** Master jenis alat terhubung ke unit fisik individual (`alat_unit`). Setiap unit memiliki barcode permanen berurutan `<KODE>-001..N` yang dibuat transaksional (`SELECT ... FOR UPDATE`), dapat ditambah 1 atau banyak unit sekaligus, diubah kondisinya, dinonaktifkan secara aman (terblokir bila sedang dipinjam), serta dicari lewat pemindai barcode Code 128.
5. **Halaman Cetak Label (`admin/cetak_label.php`):** Pencetakan label unit satuan, pilihan checkbox massal, atau seluruh unit satu jenis barang. Mendukung ukuran stiker `40x25mm`, `50x30mm`, `70x40mm`, maupun `Thermal 58mm`, dilengkapi pratinjau langsung barcode **Code 128** serta aturan `@media print` bersih.
6. **Data Peminjaman & Nota Peminjaman:** Admin dapat meninjau dan memfilter data serta mencetak **Nota Peminjaman** (`admin/nota.php?type=peminjaman&id=...`). Petugas dapat memproses pengajuan biasa atau membuka halaman **Peminjaman Offline** untuk memilih peminjam, scan barcode unit yang diserahkan, dan langsung menyetujui transaksi.
7. **Data Pengembalian & Nota Pengembalian:** Admin dapat meninjau riwayat pengembalian, kondisi unit, serta denda. Pemrosesan pengembalian (termasuk verifikasi kondisi unit dan kalkulasi via `fn_hitung_denda`) hanya dapat dilakukan oleh Petugas; nota **Pengembalian & Denda** tetap dapat dicetak.
8. **Laporan:** 6 jenis laporan (Data Alat dengan rincian unit rusak/nonaktif, Peminjaman & Pengembalian beserta kolom barcode unit, Keterlambatan, Denda, Aktivitas) dengan filter lengkap, Cetak Dokumen, **Export PDF**, dan **Export Excel (.xlsx)**.
9. **Log Aktivitas:** Pencarian, filter pengguna, jenis aktivitas, rentang tanggal, serta pagination.
10. **Profil Admin:** Ubah nama lengkap, username unik, nomor telepon, serta ubah password dengan verifikasi password lama (`password_verify()`).
11. **Backup & Restore:** Unduh snapshot JSON seluruh data tabel aplikasi. Restore memakai mode merge: hanya baris baru yang ditambahkan, duplikat dilewati, dan snapshot otomatis dibuat sebelum restore. Pastikan struktur database/migrasi aplikasi sudah sesuai.

---

## Troubleshooting Error Umum

| Masalah | Penyebab Umum | Solusi |
| :--- | :--- | :--- |
| `Koneksi ke database gagal` | MySQL belum aktif atau nama database belum dibuat | Pastikan MySQL aktif di XAMPP dan database `db_peminjaman_alat` sudah di-import. |
| Tidak bisa login dengan akun contoh SQL | Hash pada data contoh SQL bukan `password_hash()` PHP | Jalankan `setup_admin.php` atau `php scripts/setup_admin.php` untuk mengatur password admin yang valid. |
| Error `DEFINER='root'@'localhost'` | Stored procedure / view di-import dengan user non-root | Pastikan kredensial di `config/database.php` menggunakan `root` atau user dengan hak eksekusi routine. |
| `Stok tidak mencukupi` saat menyetujui | Jumlah yang diminta melebihi `alat.stok` saat ini | Periksa stok tersedia di menu **Data Alat** atau tolak pengajuan dengan alasan stok. |
| Data tidak bisa dihapus | Foreign key masih merujuk pada transaksi terkait | Nonaktifkan pengguna atau selesaikan/tinjau keterkaitan data pada tabel transaksi terlebih dahulu. |