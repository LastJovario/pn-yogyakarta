# Pemeliharaan dan Troubleshooting

Panduan operasional untuk backup, pemeliharaan rutin, perubahan kode/konfigurasi secara aman, dan penanganan kendala umum pada **Sistem Otomatisasi Surat PN Yogyakarta**.

---

## 1. Backup Data dan Berkas Aplikasi

### 1.1 Komponen yang Wajib Dicadangkan

| Komponen | Lokasi / Sumber | Catatan |
| --- | --- | --- |
| **Database** | MySQL (`db_pn_yogyakarta` atau sesuai `DB_DATABASE`) | Memuat seluruh master pegawai, referensi gaji/aturan, pengajuan KPPI/Pensiun, log approval, arsip, dan akun user. |
| **Dokumen Unggahan Privat** | `storage/app/private/kppi/` dan `storage/app/private/pensiun/` | Berisi berkas PDF persyaratan KPPI & Pensiun dengan nama UUID; tidak dapat diregenerasi dari database. |
| **Arsip Surat Keluaran** | `storage/app/public/surat_kgb/`, `surat_tugas/`, `surat_kppi/`, `surat_pensiun/` (dan `surat_kp/` bila masih diperlukan untuk arsip lama) | Berkas fisik yang direferensikan oleh tabel `arsip_surat`. |
| **Aset Kop Surat & Logo** | `public/assets/images/KOPSURAT.jpg`, `public/assets/images/pn.png` | `KOPSURAT.jpg` wajib tersedia; jika hilang/rusak, seluruh cetak PDF dan DOCX akan melempar `RuntimeException`. |
| **Konfigurasi Lingkungan** | `.env` | Simpan di media backup terenkripsi/terpisah di luar Git. **Jangan pernah** commit `.env` atau menyalin `APP_KEY` maupun kredensial database ke repository atau dokumentasi. |

### 1.2 Contoh Backup Database MySQL (XAMPP / Windows)

```powershell
# Sesuaikan path mysqldump dan nama database Anda
C:\xampp\mysql\bin\mysqldump.exe -u root db_pn_yogyakarta > backup_pn_yogyakarta_YYYYMMDD.sql
```

Untuk berkas storage, cadangkan seluruh direktori `storage\app\private\kppi`, `storage\app\private\pensiun`, dan `storage\app\public` (tidak perlu mencadangkan `storage\app\private\tmp_docx` dan `storage\app\private\tmp_phpword`).

---

## 2. Perintah Maintenance, Cache, dan Log

### 2.1 Mode Maintenance
Driver default di `.env.example` dan `config/app.php` adalah `APP_MAINTENANCE_DRIVER=file`:

```powershell
php artisan down
# ... lakukan pemeliharaan / migrasi ...
php artisan up
```

### 2.2 Pembersihan & Optimasi Cache (Laravel 12)
```powershell
php artisan optimize:clear     # Membersihkan cache config, route, view, dan events
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear        # Perhatikan CACHE_STORE=database memakai tabel 'cache'
```

Untuk menginspeksi route dan status migrasi tanpa mengubah data:

```powershell
php artisan route:list
php artisan migrate:status
```

### 2.3 Pemeriksaan Log
Konfigurasi `config/logging.php` dan `.env.example` memakai `LOG_CHANNEL=stack` dengan `LOG_STACK=single`, menulis ke `storage/logs/laravel.log`.
- Untuk memantau log secara real-time saat pengembangan: `php artisan pail` (atau membaca bagian akhir `storage/logs/laravel.log`).
- Jika `storage/logs/laravel.log` membesar di server produksi, pertimbangkan mengganti `LOG_STACK=daily` di `.env` (retensi default `LOG_DAILY_DAYS=14` hari sesuai `config/logging.php`).

### 2.4 Pembersihan Direktori Temporer PHPWord/DOCX
- `SuratDocxGeneratorService` menyimpan file sementara di `storage/app/private/tmp_phpword/` dan `storage/app/private/tmp_docx/`.
- File pada `tmp_docx/` dihapus otomatis oleh `deleteFileAfterSend(true)`, tetapi bila proses terhenti mendadak (mis. error/timeout), sisa file sementara di kedua folder tersebut aman dibersihkan secara berkala saat tidak ada request ekspor aktif.

---

## 3. Panduan Aman Mengubah Komponen Aplikasi

### 3.1 Perubahan Migrasi Database
- Selalu buat migrasi baru (`php artisan make:migration ...`) untuk mengubah skema produksi; **jangan** mengedit migrasi lama yang sudah berjalan atau menjalankan `migrate:fresh` pada database yang berisi data.
- Uji migrasi pada salinan database terlebih dahulu.
- Jika menambah query agregasi tanggal, hindari fungsi raw SQL khusus satu mesin (seperti `YEAR()` pada `ArsipSuratController::index()`) agar tetap kompatibel dengan MySQL dan SQLite (PHPUnit).

### 3.2 Perubahan Role dan Otorisasi
- Peran staf dikelola terpusat di:
  - `App\Models\User::isKppiStaff()` dan `isPensiunStaff()`
  - `App\Providers\AppServiceProvider::boot()` (definisi `Gate`)
  - `App\Policies\PengajuanKppiPolicy` dan `App\Policies\PengajuanPensiunPolicy`
  - `VerifyDokumenKppiRequest::authorize()` dan `VerifyDokumenPensiunRequest::authorize()`
- Pastikan perubahan nama role disinkronkan di semua lokasi di atas serta pada kondisi tampilan Blade (`resources/views/layouts/app.blade.php`, `kppi/*.blade.php`, `pensiun/*.blade.php`).
- Bila ingin membatasi modul selain KPPI/Pensiun (seperti Pegawai, Surat KGB/Tugas, Arsip), tambahkan policy/middleware khusus dan verifikasi tidak memutus alur pengguna yang berhak.

### 3.3 Perubahan Aturan Workflow & Kelayakan
- **KPPI**:
  - Matriks aturan data berada di tabel `ref_aturan_kppi` (diisi oleh `KppiAturanSeeder`).
  - Logika evaluasi, buffer 14 hari (`INTERNAL_BUFFER_DAYS`), daftar predikat SKP (`VALID_SKP_PREDIKAT`), dan checklist dinamis berada di `App\Services\KppiRuleEngineService`.
  - Peta transisi status berada di `App\Services\KppiWorkflowService::ALLOWED_TRANSITIONS`.
- **Pensiun**:
  - Matriks aturan BUP berada di tabel `ref_bup_pensiun` (diisi oleh `PensiunBupSeeder`), dengan dukungan override per pegawai pada `pegawai.bup_usia_tahun` dan `pegawai.dasar_hukum_bup`.
  - Logika BUP, TMT, masa kerja CPNS, syarat APS (`APS_MIN_USIA_TAHUN = 50`, `APS_MIN_MASA_KERJA_TAHUN = 20`), radar H-6/H-12, dan checklist berada di `App\Services\PensiunRuleEngineService`.
  - Peta transisi status berada di `App\Services\PensiunWorkflowService::ALLOWED_TRANSITIONS`.
  - **Perhatian**: Monitoring Pensiun masih memakai accessor `Pegawai::getBupUsiaAttribute()` untuk sebagian kolom/ekspor; periksa kedua tempat bila memperbarui aturan BUP agar tidak terjadi ketidaksinkronan.

### 3.4 Perubahan Template Surat (PDF & DOCX) dan Kop Surat
- **Kop Surat**: ganti file `public/assets/images/KOPSURAT.jpg` (format JPEG valid). `SuratLetterheadService` membaca dimensi asli dan menyisipkannya ke seluruh PDF (`components/surat/kop.blade.php`) dan DOCX (`addTo()`).
- **Template PDF (Dompdf)**:
  - Surat KGB: `resources/views/surat/kgb/pdf.blade.php`
  - Surat Tugas: `resources/views/surat/tugas/pdf.blade.php`
  - KPPI: `resources/views/kppi/pdf/{surat_pengantar,uraian_tugas,monitoring_laporan}.blade.php`
  - Pensiun: `resources/views/pensiun/pdf/{dpcp,surat_pengantar,surat_pernyataan_hukdis_pidana}.blade.php`
  - Monitoring: `resources/views/monitoring/{kgb_pdf,pensiun_pdf}.blade.php`
- **Generator DOCX (PHPWord)**:
  - KPPI, Pensiun, dan Monitoring: `App\Services\SuratDocxGeneratorService`
  - Surat KGB & Surat Tugas: langsung pada `SuratKgbController::generateDocx()` dan `SuratTugasController::generateDocx()`
- **Tanda Tangan Monitoring**: apabila pejabat Kasubbag Kepegawaian berganti, perbarui nama & NIP pada `monitoring/kgb_pdf.blade.php`, `monitoring/pensiun_pdf.blade.php`, dan `SuratDocxGeneratorService::addMonitoringKasubbagSignature()`.
- Setelah mengubah kop atau template surat, jalankan pengujian regresi:
  ```powershell
  php artisan test tests/Feature/LetterheadTest.php tests/Feature/DocxExportTest.php
  ```

### 3.5 Perubahan Seeder
- `UserSeeder`, `PegawaiSeeder`, `KppiAturanSeeder`, dan `PensiunBupSeeder` menggunakan `updateOrCreate` (aman dijalankan ulang untuk sinkronisasi referensi, namun `UserSeeder` akan mereset password `admin`/`operator` ke nilai di kode bila dijalankan ulang!).
- `RefGajiPnsSeeder` menjalankan `DB::table('ref_gaji_pns')->truncate()` sebelum menyisipkan ulang 272 baris. Pastikan tidak ada proses baca bersamaan saat memperbarui tabel tarif gaji.

---

## 4. Troubleshooting

### 4.1 Masalah Composer / npm / PHP
- **Error versi PHP saat `composer install`**: proyek mensyaratkan `php: ^8.2`. Pastikan CLI PHP (`php -v`) menunjuk ke PHP 8.2+ milik XAMPP yang benar.
- **Tampilan CSS/JS berantakan atau DataTables/Select2/SweetAlert2 tidak muncul**:
  - Layout aktif memuat pustaka UI dari CDN (`cdn.jsdelivr.net` dan `cdn.datatables.net`). Periksa koneksi internet pada perangkat klien atau kebijakan firewall/proxy jaringan kantor.
  - Perubahan CSS pada `resources/css/` tidak akan tampak di aplikasi karena Blade memuat `public/css/*.css` secara langsung.

### 4.2 Masalah Koneksi & Skema Database
- **Error `SQLSTATE[HY000] [2002]` / tidak bisa terhubung ke MySQL**: pastikan layanan MySQL di XAMPP Control Panel aktif dan nilai `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` di `.env` sesuai. Jalankan `php artisan config:clear` setelah mengubah `.env`.
- **Error `Table ... doesn't exist` saat membuka KPPI/Pensiun setelah impor `database.sql`**: `database.sql` belum memuat tabel KPPI dan Pensiun. Jalankan `php artisan migrate` lalu `php artisan db:seed --class=KppiAturanSeeder` dan `php artisan db:seed --class=PensiunBupSeeder`.
- **Error `no such function: YEAR` saat membuka `/arsip`**: terjadi jika aplikasi dijalankan dengan `DB_CONNECTION=sqlite` karena `ArsipSuratController::index()` memakai `YEAR(tanggal_surat)`. Gunakan MySQL/MariaDB untuk menjalankan aplikasi secara penuh.
- **Error sesi / cache setelah setup baru**: `.env.example` memakai `SESSION_DRIVER=database` dan `CACHE_STORE=database`. Pastikan tabel `sessions` dan `cache` sudah terbentuk oleh `php artisan migrate`.

### 4.3 Masalah Storage dan Hak Akses Direktori
- **Gagal menyimpan PDF/DOCX atau unggahan KPPI/Pensiun**: pastikan web server / PHP memiliki izin tulis (`write`) ke:
  - `storage/app/private/` (`kppi/`, `pensiun/`, `tmp_phpword/`, `tmp_docx/`)
  - `storage/app/public/` (`surat_kgb/`, `surat_tugas/`, `surat_kppi/`, `surat_pensiun/`)
  - `storage/framework/` dan `storage/logs/`
  - `bootstrap/cache/`
- **Pesan *"Berkas PDF/DOCX fisik tidak ditemukan di penyimpanan server"* di Arsip Surat**: baris masih ada di `arsip_surat`, tetapi berkas fisik di `storage/app/public/...` telah dipindahkan, terhapus, atau berukuran 0 byte. Pulihkan file dari backup atau buat ulang dokumen terkait.
- **Unggahan berkas ditolak (*"bukan dokumen PDF yang valid"*)**: controller KPPI dan Pensiun memverifikasi ekstensi `.pdf`, MIME `application/pdf`, ukuran maksimal 2 MB (`2048` KB), dan header magic bytes `%PDF-`. File bukan PDF yang sekadar diganti ekstensinya akan ditolak.

### 4.4 Masalah PDF (Dompdf) dan DOCX (PHPWord)
- **`RuntimeException: Aset kop surat tidak ditemukan / Gagal membaca dimensi gambar kop surat`**: pastikan `public/assets/images/KOPSURAT.jpg` ada dan merupakan berkas JPEG yang tidak rusak.
- **DOCX rusak saat dibuka di Microsoft Word**:
  - Pastikan `AppServiceProvider::boot()` aktif (memanggil `SuratDocxGeneratorService::configurePhpWord()` yang mengaktifkan XML escaping untuk karakter `&`, `<`, `>`, dan tanda kutip).
  - Pastikan ekstensi PHP `zip` dan `xml` aktif di `php.ini`.
  - Pastikan `storage/app/private/tmp_phpword` dan `storage/app/private/tmp_docx` dapat ditulis.
- **PDF lambat atau kehabisan memori**: periksa `memory_limit` dan `max_execution_time` di `php.ini` jika data laporan monitoring sangat besar.

### 4.5 Pengujian (`php artisan test`)
- `phpunit.xml` sudah mengonfigurasi `DB_CONNECTION=sqlite` dan `DB_DATABASE=:memory:`. Tetap pastikan variabel lingkungan shell tidak menimpa `DB_CONNECTION` ke database produksi sebelum menjalankan test.
- Catatan: menjalankan `tests/Feature/KgbTest.php` akan menulis berkas uji baru ke `storage/app/public/surat_kgb/` dan `storage/app/public/surat_tugas/` karena test tersebut tidak menghapus file fisiknya pada `tearDown()`. Bersihkan berkas uji bila menjalankan test di direktori kerja lokal.
