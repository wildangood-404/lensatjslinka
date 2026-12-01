# LENSA TJSL INKA

LENSA TJSL INKA adalah aplikasi Laravel untuk mengelola program dan bantuan TJSL, pengajuan proposal eksternal, publikasi, serta data PUMK internal dan PUMK BRI. PUMK internal dan PUMK BRI merupakan sumber data dan alur kerja yang berbeda; laporan keduanya tidak boleh digabungkan.

## Arsitektur dan penyimpanan

- Aplikasi web dibangun dengan Laravel 13, PHP, Blade, dan asset frontend yang dibangun melalui npm.
- Database aplikasi adalah MariaDB, dengan charset `utf8mb4` dan collation `utf8mb4_unicode_ci`. Nama database lokal yang digunakan adalah `lensa_tjsl_inka`.
- Dokumen proposal, dokumen program, bukti angsuran, dan berkas unggahan lainnya berada di Laravel storage, bukan di repository. Pulihkan berkas tersebut secara terpisah dari database dengan struktur direktori aslinya.
- Repository tidak menyimpan file database SQLite atau dump SQL. PHPUnit menggunakan SQLite `:memory:` hanya untuk mengisolasi tes otomatis; itu bukan database aplikasi.

## Peran dan alur kerja

Operasi aplikasi menggunakan dua peran administratif utama. Prefix route seperti `/admin-pumk` adalah area/modul operasional, bukan role ketiga.

### Admin TJSL (`admin`)

Admin menjalankan operasi harian, termasuk:

- mengelola pengajuan program TJSL, pilar, bantuan CSR, dokumen, pelaksanaan, BAST, dan laporan akhir;
- meninjau proposal eksternal yang masuk, melihat pratinjau/unduhan berkas, lalu meneruskan atau menolak usulan;
- mengelola mitra dan pinjaman PUMK internal, kartu piutang, angsuran, status pelunasan, serta laporan outstanding;
- mengimpor dan mengelola snapshot PUMK BRI serta data perencanaan/realisasi terkait;
- mengelola berita/kegiatan dan direktori produk serta paket Teras TJSL.

Role operasional lama `pumk_admin` telah digabungkan ke role `admin`. Karena itu, Admin TJSL mengakses fitur operasional PUMK melalui area `/admin-pumk`.

### Super Admin (`super_admin`)

Super Admin melakukan pengawasan dan keputusan, termasuk:

- meninjau, menyetujui, meminta perbaikan, atau menolak pengajuan Program TJSL dan bantuan CSR pada tahap yang tersedia;
- meninjau proposal, hasil survei/verifikasi, dan laporan akhir sesuai status program;
- memantau data PUMK dan mengelola akun pengguna serta notifikasi.

Perubahan status dan catatan review dicatat pada alur program. Akses perubahan operasional PUMK tetap berada pada Admin.

## Modul utama

### Portal proposal eksternal dan verifikasi

- Formulir pengajuan publik saat ini tersedia di **`/proposal-eksternal/ajukan`** dan menerima berkas proposal PDF atau DOCX. Route `/program/ajukan` belum tersedia pada aplikasi saat ini.
- Setelah pengajuan, pemohon mendapat konfirmasi bahwa usulan menunggu review. Status dapat dipantau Admin dari daftar usulan masuk di `/admin/proposal-eksternal`, termasuk dengan filter status. **Belum tersedia halaman publik untuk mengecek status pengajuan setelah formulir dikirim.**
- Admin dapat membuka detail usulan, membaca pratinjau PDF/DOCX di browser, mengunduh berkas, meneruskan proposal, atau menolaknya dengan alasan.
- Proposal yang diteruskan menjadi pengajuan Program TJSL dan masuk ke alur review Super Admin. Tahap review yang tersedia mencakup proposal, verifikasi/survei, dan laporan akhir.

### Program TJSL, bantuan, dan monitoring

- Pengelolaan program tahunan berdasarkan pilar/SDGs, jenis kerja sama, mitra, anggaran, status, dan dokumen pendukung.
- Alur proposal, verifikasi, pelaksanaan, dokumentasi/BAST, serta laporan akhir dengan persetujuan atau permintaan perbaikan sesuai tahap.
- Pengelolaan bantuan CSR dengan dokumen, target, rincian, dokumentasi, dan alur persetujuan.
- Dashboard dan halaman monitoring menyajikan ringkasan program serta bantuan yang dapat ditelusuri sesuai hak akses.

### UMKM Binaan — PUMK internal

- Pengelolaan mitra binaan, data pinjaman, dokumen, dan riwayat angsuran.
- Kartu piutang menyajikan perhitungan saldo serta riwayat transaksi; Admin dapat mengelola angsuran dan status pinjaman, termasuk pelunasan administratif atau pembukaan kembali sesuai kewenangan.
- *Report Outstanding* PUMK internal tersedia terpisah dari laporan PUMK BRI. Laporan ini menyajikan rekap berdasarkan periode dan dimensi data internal seperti wilayah, sektor, dan kualitas piutang.

### UMKM Binaan via BRI — snapshot bulanan

- Impor snapshot bulanan dari file Excel, dengan histori data per periode.
- Pencocokan identitas mitra/fasilitas membantu menghubungkan snapshot tanpa menyatukan sumber data BRI dengan PUMK internal.
- Ringkasan laporan memetakan **Unit BRI** dan **KC BRI (Kantor Cabang)** dari informasi sumber yang tersedia; label tidak dapat dipastikan akan ditandai sebagai tidak diketahui.
- *Report Outstanding* PUMK BRI memiliki halaman dan perhitungan tersendiri, terpisah dari *Report Outstanding* PUMK internal.

### Publikasi dan informasi

- Admin mengelola berita/kegiatan TJSL INKA yang ditampilkan pada halaman informasi aplikasi.
- Produk dan paket pada direktori Teras TJSL dikelola terpisah; area pengguna untuk melihat direktori tersedia di `/teras-tjsl`.

## Kebutuhan pengembangan

- PHP 8.3 atau lebih baru dan ekstensi `pdo_mysql`.
- Composer.
- Node.js dan npm untuk instalasi serta build asset frontend.
- MariaDB. Lingkungan pengembangan aplikasi telah divalidasi dengan MariaDB 10.4.28; versi server untuk lingkungan lain perlu disepakati dengan tim IT.
- Database dibuat dengan charset `utf8mb4` dan collation `utf8mb4_unicode_ci`.

## Instalasi baru

Clone repository terbaru:

```powershell
git clone https://github.com/wildangood-404/lensatjslinka.git
cd lensatjslinka
composer install
npm ci
npm run build
php scripts/init-env.php
```

`scripts/init-env.php` membuat `.env` lokal berkonfigurasi MariaDB jika file tersebut belum ada. Alternatifnya, salin `.env.example` menjadi `.env`, lalu lengkapi nilainya melalui editor lokal. Contoh koneksi:

```dotenv
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lensa_tjsl_inka
DB_USERNAME=root
DB_PASSWORD=
```

Sesuaikan kredensial database dengan lingkungan masing-masing; jangan menyimpan kredensial nyata di repository. Buat database kosong melalui phpMyAdmin atau SQL:

```sql
CREATE DATABASE lensa_tjsl_inka
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

Untuk instalasi database **baru dan kosong**:

1. Pastikan `APP_KEY` belum digunakan untuk data terenkripsi lain. Atur variabel password awal Admin dan Super Admin (`TJSL_ADMIN_INITIAL_PASSWORD` dan `TJSL_SUPERADMIN_INITIAL_PASSWORD`) di `.env` dengan secret unik minimal 12 karakter.
2. Buat key aplikasi baru satu kali:

   ```powershell
   php artisan key:generate
   ```

3. Bersihkan cache konfigurasi, buat tabel, dan isi data awal:

   ```powershell
   php artisan config:clear
   php artisan migrate --seed
   php artisan storage:link
   php artisan serve
   ```

Seeder membuat akun awal hanya jika akun tersebut belum ada dan mewajibkan pergantian password pada login pertama. Jangan menggunakan perintah instalasi database baru pada database produksi yang sudah berisi data.

## Memulihkan database dari dump untuk tim IT

Dump `lensa_tjsl_inka.sql` harus diterima dan disimpan melalui kanal IT yang disetujui; **jangan menaruh dump di repository**. Buat/pilih database `lensa_tjsl_inka` dengan collation yang sesuai, lalu impor dump melalui menu **Import** di phpMyAdmin. Alternatif CLI berikut dijalankan dari Command Prompt Windows:

```cmd
mariadb --host=127.0.0.1 --user=root --password --default-character-set=utf8mb4 lensa_tjsl_inka < lensa_tjsl_inka.sql
```

Untuk pemulihan database berisi data:

- Gunakan `APP_KEY` yang sama dengan aplikasi sumber, terutama bila data atau berkas terenkripsi. **Jangan menjalankan `php artisan key:generate` untuk mengganti key tersebut.**
- Pulihkan berkas unggahan dari backup ke lokasi storage yang sesuai, termasuk `storage/app/private` dan `storage/app/public`.
- Jangan menjalankan `migrate:fresh`, `db:wipe`, atau `php artisan migrate --seed` pada database hasil pemulihan. Seeder dapat membuat akun/data awal, sedangkan perintah fresh/wipe menghapus tabel.
- Setelah konfigurasi dan impor selesai, jalankan `php artisan config:clear`. Jalankan `php artisan migrate --force` hanya jika rencana rilis dan tim IT menyetujui penerapan migration yang tertunda, setelah backup terverifikasi.

## Pengujian

Tes otomatis menggunakan SQLite `:memory:` yang ditentukan oleh `phpunit.xml` dan terpisah dari database MariaDB aplikasi:

```powershell
php artisan test
```

Tes tersebut tidak menggantikan UAT, verifikasi hasil pemulihan database, atau pemeriksaan konkurensi pada MariaDB.

## Peta dokumentasi

- [ERD TJSLINKA](ERD-TJSLINKA.md) — struktur tabel dan relasi utama. Cocokkan dengan migration terbaru sebelum mengandalkan snapshot diagram.
- [Panduan UAT](docs/uat-tjslinka.md) — skenario uji per peran dan modul.
- [Lembar kasus uji UAT](docs/lembar-kasus-uji-uat-tjslinka.pdf).
- [Pemetaan dan rekonsiliasi piutang PUMK](docs/pumk-piutang-reconciliation.md).
- [Catatan pelunasan dan arsip PUMK](docs/pumk-settlement-archive-fix.md).
- [Audit performa](docs/reports/audit-performa-tjslinka.md).

## Catatan keamanan dan serah-terima IT

- Jangan menaruh `.env`, password, `APP_KEY`, dump database, dokumen mitra, atau berkas unggahan di GitHub, issue, maupun pull request.
- Jangan mengganti `APP_KEY` saat memulihkan data yang dibuat dengan key lama. Pergantian key dapat membuat data terenkripsi tidak dapat dibaca.
- Berikan akses database, dump, key, dan berkas unggahan hanya melalui kanal resmi dan kepada personel yang berwenang.
- Gunakan data sintetis untuk pengujian otomatis. Sebelum migration atau perubahan data pada staging/produksi, siapkan backup yang dapat dipulihkan dan verifikasi hasilnya bersama tim IT.
- Hindari `migrate:fresh` dan `db:wipe` pada salinan data berisi informasi nyata.
