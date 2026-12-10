# Sistem Otomatisasi Surat PN Yogyakarta

Aplikasi web internal **Pengadilan Negeri Yogyakarta Kelas I A Khusus** berbasis **Laravel 12** dan **PHP 8.2+** untuk pengelolaan data pegawai, acuan gaji PNS, monitoring kepegawaian, otomatisasi surat dinas (PDF & DOCX), pengajuan berjenjang KPPI serta Pensiun PNS, dan pengarsipan surat.

## Dokumentasi Lengkap

- **[Arsitektur Sistem](docs/ARSITEKTUR_SISTEM.md)** — Stack terverifikasi, struktur direktori, alur end-to-end, skema/relasi database, state machine workflow, dan catatan teknis.
- **[Panduan Penggunaan dan Setup](docs/PENGGUNAAN.md)** — Prasyarat, setup lokal, konfigurasi database, manajemen peran/akun, panduan fitur aktual, dan pengelolaan penyimpanan dokumen.
- **[Pemeliharaan dan Troubleshooting](docs/MAINTENANCE.md)** — Prosedur backup, perintah cache/maintenance/log, panduan perubahan aman (migrasi, role, aturan, template surat, seeder), dan penyelesaian kendala umum.

## Fitur Aktual

- **Autentikasi Internal** (`/login`, `/logout`): login sesi menggunakan `username` atau `email`.
- **Dashboard** (`/`, `/dashboard`): ringkasan statistik pegawai, arsip surat, pengingat jatuh tempo KGB (≤ 90 hari), dan riwayat surat terbaru.
- **Administrasi Pegawai** (`/pegawai`): tambah, ubah, lihat detail, filter, cari, dan hapus data pegawai (NIP 18 digit), termasuk auto-lookup gaji pokok PP No. 5 Tahun 2024 serta proyeksi KGB.
- **Referensi & Simulasi Gaji PNS** (`/gaji`, `/gaji/simulasi`): tabel acuan 272 tangga gaji pokok berdasarkan PP No. 5 Tahun 2024 dan kalkulator lookup cepat.
- **Monitoring KGB & Pensiun** (`/monitoring/kgb`, `/monitoring/pensiun`): pemantauan jatuh tempo KGB, BUP/radar pensiun (H-6, H-12, sudah BUP), dan ekspor laporan PDF & DOCX.
- **Otomatisasi Surat KGB** (`/surat/kgb`): kalkulasi otomatis MKG +2 tahun & gaji baru PP 5/2024, cetak PDF (Dompdf) dan DOCX (PHPWord), otomatis masuk arsip.
- **Otomatisasi Surat Tugas** (`/surat/tugas`): penugasan satu atau banyak pegawai dengan moda `offline`, `online`, atau `hybrid` (2 sesi), cetak PDF & DOCX, otomatis masuk arsip.
- **Pengajuan KPPI — Kenaikan Pangkat Penyesuaian Ijazah** (`/kppi`): pemeriksa kelayakan otomatis (Perka BKN 33/2011, Perban BKN 4/2025, PermenPANRB 1/2023, ketentuan Hakim), kalkulator TMT tanggal 1 setiap bulan (buffer 14 hari), unggah & preview PDF privat, review split-screen, workflow persetujuan 10 tahap + tracking PT/SIASN, cetak Surat Pengantar & Uraian Tugas (PDF/DOCX), serta ekspor monitoring (PDF/DOCX/CSV).
- **Pengajuan Pensiun PNS** (`/pensiun`): layanan pensiun `BUP`, `APS`, `UZUR`, dan `JANDA_DUDA`, evaluasi BUP berbasis `ref_bup_pensiun` (dengan status `REVIEW_MANUAL` bila perlu validasi), input keluarga/DPCP, unggah & preview PDF privat, review split-screen, workflow 10 tahap + tracking PT/SIASN, serta cetak DPCP, Surat Pengantar, dan Surat Pernyataan Bebas Hukdis & Pidana (PDF/DOCX).
- **Arsip Surat** (`/arsip`): filter berdasarkan jenis surat (`KGB`, `SURAT_TUGAS`, `KENAIKAN_PANGKAT`, `PENSIUN`) dan tahun, unduh ulang PDF/DOCX, serta hapus arsip beserta file fisiknya.

## Prasyarat

- **PHP** `^8.2` (misalnya melalui XAMPP) dengan ekstensi `pdo_mysql`, `xml`, `dom`, `zip`, `gd`, `mbstring`, `fileinfo`, `openssl`.
- **MySQL / MariaDB** (disarankan untuk operasional penuh; lihat catatan SQLite di [Panduan Penggunaan](docs/PENGGUNAAN.md)).
- **Composer**.
- **Node.js & npm** (opsional untuk `npm run build` / `composer dev`; tampilan aktif memuat CSS statis di `public/css/` dan pustaka UI melalui CDN).

## Mulai Cepat (Lokal)

1. Jalankan **Apache** dan **MySQL** (mis. dari XAMPP Control Panel), lalu buat database MySQL `db_pn_yogyakarta`.
2. Siapkan dependensi dan file `.env`:

   ```powershell
   composer install
   copy .env.example .env
   php artisan key:generate
   ```

3. Sesuaikan koneksi database MySQL pada `.env` (`.env.example` secara default memakai `DB_CONNECTION=sqlite`):

   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_pn_yogyakarta
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. Jalankan migrasi dan seeder pada database kosong:

   ```powershell
   php artisan migrate
   php artisan db:seed
   ```

   > **Peringatan:** Jangan menjalankan `php artisan migrate:fresh --seed` pada database yang sudah berisi data aktif karena akan menghapus seluruh tabel dan data. `RefGajiPnsSeeder` juga melakukan `truncate()` pada tabel `ref_gaji_pns`, dan `database.sql` adalah dump lama yang belum mencakup tabel/kolom KPPI & Pensiun.

5. Jalankan server lokal Laravel:

   ```powershell
   php artisan serve
   ```

   Buka aplikasi di `http://127.0.0.1:8000`. (Jika perlu menjalankan server, queue, pail, dan Vite bersamaan saat pengembangan, tersedia `composer dev` setelah `npm install`.)

## Akun Awal Pengembangan & Penambahan Pengguna

`UserSeeder` menyediakan akun awal pengembangan (`admin` dan `operator`; lihat `database/seeders/UserSeeder.php`). **Ganti kata sandi awal sebelum digunakan di luar lingkungan pengembangan lokal.**

Aplikasi tidak memiliki halaman registrasi user. Untuk menambahkan pengguna baru (termasuk peran `kasubag`, `pimpinan`, atau `pegawai`) atau menautkan akun ke data pegawai, gunakan `php artisan tinker` seperti dijelaskan di [docs/PENGGUNAAN.md](docs/PENGGUNAAN.md#43-menambahkan-akun-pengguna-baru-via-tinker).

## Struktur Ringkas

```text
app/Http/Controllers/  Controller modul (Auth, Dashboard, Pegawai, Gaji, Monitoring, Surat, KPPI, Pensiun, Arsip)
app/Http/Requests/     FormRequest validasi KPPI & Pensiun
app/Policies/          Otorisasi PengajuanKppi & PengajuanPensiun
app/Services/          Rule engine & workflow KPPI/Pensiun, SuratLetterheadService, SuratDocxGeneratorService
app/Models/            13 model Eloquent domain aplikasi
database/              18 migrasi, 6 seeder, dan dump lama database.sql
docs/                  Dokumentasi arsitektur, penggunaan, dan pemeliharaan
public/                Aset publik (public/css/, public/assets/images/KOPSURAT.jpg & pn.png)
resources/views/       Tampilan Blade & 10 template PDF
routes/web.php         Seluruh route web dan endpoint JSON internal
storage/app/private/   Unggahan PDF privat KPPI & Pensiun serta direktori temporer PHPWord/DOCX
storage/app/public/    Berkas surat PDF & DOCX yang diarsipkan
tests/                 Pengujian otomatis PHPUnit (SQLite in-memory via phpunit.xml)
```

## Catatan Pengujian

Jalankan `php artisan test` (memakai SQLite `:memory:` sesuai `phpunit.xml`, namun pastikan tidak ada override environment ke database produksi). Detail cakupan dan catatan pengujian tersedia di [docs/MAINTENANCE.md](docs/MAINTENANCE.md).
