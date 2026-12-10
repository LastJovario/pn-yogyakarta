# Panduan Penggunaan dan Setup

Dokumen ini memandu instalasi lokal, konfigurasi database, manajemen akun, dan penggunaan seluruh fitur aktual pada **Sistem Otomatisasi Surat PN Yogyakarta**.

---

## 1. Prasyarat Sistem

Berdasarkan `composer.json`, `package.json`, dan implementasi aktual:
- **PHP** `>= 8.2` dengan ekstensi umum Laravel & pemrosesan dokumen (`pdo_mysql` atau `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `xml`, `dom`, `zip`, `gd` — `zip`, `xml`, dan `gd` diperlukan oleh PHPWord/Dompdf dan validasi gambar `KOPSURAT.jpg`).
- **Database**: **MySQL / MariaDB** (sangat disarankan untuk operasional penuh, misalnya melalui XAMPP). SQLite didukung oleh migrasi Laravel dan dipakai oleh PHPUnit, tetapi halaman **Arsip Surat** (`/arsip`) akan gagal pada SQLite karena `ArsipSuratController::index()` memakai fungsi MySQL `YEAR(tanggal_surat)`.
- **Composer** untuk dependensi PHP.
- **Node.js & npm** (opsional untuk menjalankan build aset di `vite.config.js` atau script `composer dev`; perhatikan catatan aset frontend di Bagian 3).
- **Koneksi internet di browser** untuk memuat Bootstrap 5.3.3, Bootstrap Icons 1.11.3, jQuery 3.7.1, DataTables 1.13.7, Select2 4.1.0-rc.0, dan SweetAlert2 v11 yang direferensikan via CDN di `resources/views/layouts/app.blade.php`.

---

## 2. Setup Lokal

### 2.1 Instalasi Dependensi & File Lingkungan

```powershell
composer install
copy .env.example .env
php artisan key:generate
```

Jika juga ingin memasang dependensi Node (dibutuhkan untuk `npm run build`, `npm run dev`, atau `composer dev`):

```powershell
npm install
```

### 2.2 Konfigurasi Database

Perhatikan perbedaan antara `.env.example` dan konfigurasi proyek:
- **Default di `.env.example`**: menggunakan `DB_CONNECTION=sqlite` (dengan baris `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` dikomentari), `SESSION_DRIVER=database`, `CACHE_STORE=database`, dan `QUEUE_CONNECTION=database`.
- **Konfigurasi MySQL (disarankan untuk XAMPP / penggunaan penuh)**: buat database MySQL (misalnya `db_pn_yogyakarta`), lalu ubah bagian database di `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_pn_yogyakarta
DB_USERNAME=root
DB_PASSWORD=
```

Sesuaikan nilai `DB_USERNAME` dan `DB_PASSWORD` dengan lingkungan lokal Anda. Jangan pernah menyimpan kredensial asli atau `APP_KEY` ke dalam repository atau dokumentasi.

### 2.3 Migrasi dan Seeder

Untuk database kosong (instalasi baru), jalankan migrasi dan seeder:

```powershell
php artisan migrate
php artisan db:seed
```

> **Peringatan:** Hindari `php artisan migrate:fresh --seed` pada database yang sudah berisi data operasional karena perintah tersebut menghapus seluruh tabel dan data. Perhatikan juga bahwa `RefGajiPnsSeeder` menjalankan `DB::table('ref_gaji_pns')->truncate()`.

#### Tentang `database.sql`
File `database.sql` di root proyek adalah dump MySQL lama (berhenti pada migrasi `2026_09_25_000001`) yang **belum memiliki tabel dan kolom modul KPPI maupun Pensiun**. Jika Anda mengimpor `database.sql`, Anda **tetap wajib** menjalankan migrasi lanjutan dan seeder aturan:

```powershell
php artisan migrate
php artisan db:seed --class=KppiAturanSeeder
php artisan db:seed --class=PensiunBupSeeder
```

Untuk lingkungan baru, menjalankan `php artisan migrate` lalu `php artisan db:seed` jauh lebih konsisten dan lengkap.

### 2.4 Data Awal Hasil `DatabaseSeeder`
Menjalankan `php artisan db:seed` memanggil 5 seeder:
1. `UserSeeder`: membuat/memperbarui 2 akun pengembangan (`admin` dan `operator`).
2. `RefGajiPnsSeeder`: mengisi 272 baris tarif gaji pokok PNS (PP No. 5 Tahun 2024).
3. `PegawaiSeeder`: mengisi 12 data pegawai contoh beserta atribut KPPI & Pensiun.
4. `KppiAturanSeeder`: mengisi 17 aturan kelayakan KPPI (Perka BKN 33/2011, pengecualian Tugas Belajar APBN, JFT, dan Hakim).
5. `PensiunBupSeeder`: mengisi 9 aturan BUP pensiun (termasuk `JURUSITA_PN` dengan status `REVIEW_MANUAL`).

---

## 3. Menjalankan Aplikasi dan Aset Frontend

### Cara Standar (Server Laravel)
```powershell
php artisan serve
```
Buka aplikasi pada `http://127.0.0.1:8000` (atau melalui Apache XAMPP sesuai virtual host/document root `public/`).

### Aset Frontend & Script Tersedia
- **`npm run dev`** (`vite`) / **`npm run build`** (`vite build`): mengompilasi aset di `resources/css/*.css` dan `resources/js/app.js` ke `public/build/`.
- **`composer dev`**: menjalankan `php artisan serve`, `php artisan queue:listen --tries=1 --timeout=0`, `php artisan pail --timeout=0`, dan `npm run dev` secara bersamaan via `npx concurrently`.
- **Catatan penting**: Pada implementasi saat ini, layout Blade aktif (`resources/views/layouts/app.blade.php` dan `resources/views/auth/login.blade.php`) **tidak memanggil `@vite(...)`**, melainkan memuat stylesheet statis langsung dari `public/css/` dan pustaka UI dari CDN. Aplikasi tetap dapat berjalan normal cukup dengan `php artisan serve` tanpa harus menjalankan `npm run dev`, selama browser dapat mengakses CDN.

---

## 4. Peran, Hak Akses, dan Pembuatan Akun

### 4.1 Akun Pengembangan dari `UserSeeder`
`UserSeeder` menyediakan dua akun awal untuk pengembangan lokal:

| Username | Email | Role | Keterangan |
| --- | --- | --- | --- |
| `admin` | `admin@pn-yogyakarta.go.id` | `admin` | Akses penuh seluruh tahap KPPI & Pensiun |
| `operator` | `operator@pn-yogyakarta.go.id` | `operator` | Verifikasi dokumen, review, tracking eksternal, cetak surat |

> **Peringatan Keamanan:** Kata sandi bawaan dari `UserSeeder` (lihat `database/seeders/UserSeeder.php`) hanya untuk pengembangan lokal, **bukan** kredensial produksi. Segera ganti kata sandi kedua akun tersebut sebelum aplikasi dipakai di jaringan instansi atau lingkungan produksi. Perhatikan pula bahwa `resources/views/auth/login.blade.php` secara default mengisi nilai awal kolom login dengan `admin`.

### 4.2 Peran yang Dikenali Sistem
Sistem tidak memiliki halaman registrasi, manajemen pengguna, atau reset password di antarmuka web. Peran yang dikenali pada `User`, `AppServiceProvider`, `PengajuanKppiPolicy`, dan `PengajuanPensiunPolicy`:

| Role (`users.role`) | Hak Akses pada Modul KPPI & Pensiun |
| --- | --- |
| `admin` | Semua aksi: lihat semua, buat, unggah, submit, verifikasi dokumen, approval Kasubag, approval Pimpinan, tracking eksternal, cetak surat & laporan. |
| `operator` | Lihat semua, buat, unggah, submit, verifikasi dokumen (`review`), teruskan ke Kasubag, tracking eksternal (`PROSES_MA_BKN`/`DISETUJUI`), kembalikan/tolak, cetak surat & laporan. |
| `kasubag` / `kasubag_kepegawaian` | Lihat semua, buka antrean persetujuan, setujui tahap Kasubag (`PERSETUJUAN_PIMPINAN`), kembalikan/tolak, cetak surat & laporan. |
| `pimpinan` / `pimpinan_pn` | Lihat semua, buka antrean persetujuan, setujui tahap Pimpinan (`DIKIRIM_PT_YOGYAKARTA`), tracking eksternal, kembalikan/tolak, cetak surat & laporan. |
| Peran lain (mis. `pegawai`) | Hanya dapat melihat, membuat, mengunggah dokumen, mengajukan (`submit`), dan preview/unduh berkas untuk pengajuan miliknya sendiri (`submitted_by` = user atau `pegawai.user_id` = user). Tidak dapat mengakses antrean approval, review, atau cetak surat dinas KPPI/Pensiun. |

> **Catatan Keterbatasan Otorisasi:** Modul di luar KPPI dan Pensiun (`Dashboard`, `Pegawai`, `Gaji`, `Monitoring`, `Surat KGB`, `Surat Tugas`, dan `Arsip Surat`) saat ini hanya memeriksa login (`auth`) tanpa pembatasan role. Jangan berikan akun kepada pihak yang tidak berwenang mengakses data kepegawaian sebelum pembatasan role ditambahkan.

### 4.3 Menambahkan Akun Pengguna Baru (via Tinker)
Karena tidak ada menu manajemen user, pembuatan akun baru atau penggantian password dilakukan melalui `php artisan tinker`:

```powershell
php artisan tinker
```

Contoh membuat akun (model `User` sudah memiliki cast `'password' => 'hashed'` sehingga password otomatis di-hash):

```php
App\Models\User::create([
    'name' => 'Nama Pejabat / Pegawai',
    'username' => 'kasubag1',
    'email' => 'kasubag1@pn-yogyakarta.go.id',
    'password' => 'GantiDenganPasswordKuat!',
    'role' => 'kasubag', // pilihan: admin, operator, kasubag, kasubag_kepegawaian, pimpinan, pimpinan_pn, pegawai
]);
```

Untuk menautkan akun `pegawai` dengan data di tabel `pegawai` (diperlukan agar pegawai dapat mengajukan KPPI/Pensiun untuk dirinya sendiri):

```php
$user = App\Models\User::where('username', 'nama_username')->first();
App\Models\Pegawai::where('nip', '199612052020122005')->update(['user_id' => $user->id]);
```

Ketik `exit` untuk keluar dari Tinker. Pengguna dapat login di `/login` menggunakan `username` atau `email`.

---

## 5. Panduan Penggunaan Fitur Aktual

### 5.1 Dashboard (`/` atau `/dashboard`)
- Menampilkan statistik pegawai, jumlah arsip surat, surat KGB bulan berjalan, dan jumlah tangga gaji PP 5/2024.
- Menampilkan maksimal 8 pegawai aktif yang jatuh tempo KGB atau akan jatuh tempo dalam 90 hari beserta tombol pintas **Buat KGB**.
- Menampilkan 5 riwayat arsip surat terbaru dengan tombol unduh cepat PDF/DOCX.

### 5.2 Administrasi Pegawai (`/pegawai`)
- **Daftar & Filter**: saring berdasarkan `golongan`, `unit_kerja`, dan `status_aktif`, serta pencarian interaktif DataTables.
- **Tambah (`/pegawai/create`) & Ubah (`/pegawai/{id}/edit`)**:
  - NIP wajib tepat 18 digit numerik dan unik.
  - Tombol **Auto PP 5/2024** memanggil `/gaji/simulasi` untuk mengisi gaji pokok otomatis; pada tambah baru, jika `gaji_pokok_terakhir` dibiarkan `0`/kosong, sistem otomatis mencari acuan PP 5/2024.
  - Form edit juga menyediakan input pendukung KPPI (`kategori_jabatan`, `tmt_pangkat_terakhir`, `tmt_jabatan_terakhir`, `nilai_skp_tahun_1`, `nilai_skp_tahun_2`, `status_hukdis`).
  - *Catatan*: Kolom pensiun pada tabel `pegawai` (`tmt_cpns`, `jenjang_jft`, `status_perkawinan`, `jumlah_anak_tertanggung`, `nomor_rekening_taspen`, `alamat_pensiun`, `bup_usia_tahun`, `dasar_hukum_bup`) belum memiliki field input di form Pegawai saat ini; untuk data hasil seeder, `tmt_cpns` diturunkan otomatis dari NIP.
- **Detail (`/pegawai/{id}`)**: menampilkan profil, proyeksi KGB berikutnya, dan riwayat arsip surat milik pegawai.

### 5.3 Referensi & Simulasi Gaji PNS (`/gaji`)
- Menampilkan tabel acuan gaji pokok PP No. 5 Tahun 2024 dengan filter golongan dan MKG serta pencarian DataTables.
- Kartu **Kalkulator Cepat Gaji PNS** memanggil `GET /gaji/simulasi?golongan=...&mkg=...` dan menampilkan gaji pokok beserta dasar hukumnya.

### 5.4 Monitoring KGB (`/monitoring/kgb`) & Monitoring Pensiun (`/monitoring/pensiun`)
- **Monitoring KGB**: filter `semua`, `jatuh_tempo` (≤ 30 hari), `3_bulan`, `6_bulan`. Tersedia tombol **Export PDF** (`/monitoring/kgb/pdf`) dan **Export DOCX** (`/monitoring/kgb/docx`) sesuai filter aktif.
- **Monitoring Pensiun**: filter `semua`, `h6` (Radar H-6 bulan), `h12` (Radar H-12 bulan), `1_tahun`, `3_tahun`, `5_tahun`, `sudah_bup`. Tersedia ekspor PDF (`/monitoring/pensiun/pdf`) dan DOCX (`/monitoring/pensiun/docx`).

### 5.5 Pembuatan Surat KGB (`/surat/kgb`) & Surat Tugas (`/surat/tugas`)
- **Surat KGB**:
  1. Pilih pegawai (Select2) → sistem memuat data SK terakhir dan proyeksi KGB otomatis dari `/pegawai-api/{id}`.
  2. Verifikasi/sesuaikan nomor surat, tanggal surat, gaji lama/baru, MKG lama/baru, TMT baru, pejabat penandatangan (`ketua`, `sekretaris`, atau `custom`), dan tembusan.
  3. Klik tombol cetak **PDF** (`POST /surat/kgb/pdf`) atau **DOCX** (`POST /surat/kgb/docx`). Dokumen otomatis tersimpan di arsip.
- **Surat Tugas**:
  1. Pilih satu atau lebih pegawai (`pegawai_ids[]`).
  2. Isi nomor surat, konsiderans (`menimbang_a`, `menimbang_b`, `dasar_hukum`), maksud tugas, dan pilih moda pelaksanaan (`offline`, `online`, atau `hybrid` untuk menampilkan jadwal sesi ke-2).
  3. Pilih tanggal surat dan pejabat penandatangan, lalu cetak **PDF** (`POST /surat/tugas/pdf`) atau **DOCX** (`POST /surat/tugas/docx`).

### 5.6 Pengajuan KPPI (`/kppi`)
1. Buka **Ajukan / Cek KPPI** (`/kppi/create`), pilih pegawai, jenjang ijazah baru, jenis pembiayaan (`IZIN_BELAJAR`, `TUGAS_BELAJAR_APBN`, `SEBELUM_CPNS`), predikat SKP 2 tahun, status PAK (untuk JFT), dan periode TMT usulan (harus tanggal 1 dan memenuhi buffer 14 hari + masa kerja 12 bulan).
2. Jalankan pemeriksaan kelayakan (`/kppi/check-eligibility`). Jika `ELIGIBLE`, lengkapi data ijazah/perguruan tinggi dan simpan sebagai `DRAFT`.
3. Pada halaman detail (`/kppi/{pengajuan}`), unggah berkas PDF (maks. 2 MB, format PDF valid) untuk setiap item checklist wajib.
4. Klik **Ajukan** (`POST /kppi/{pengajuan}/submit`) untuk mengubah status menjadi `DIAJUKAN`.
5. **Staf Kepegawaian**:
   - Operator/Admin membuka **Review Berkas** (`/kppi/{pengajuan}/review`) dengan tampilan split-screen (checklist di kiri, preview PDF di kanan), menandai setiap dokumen `VALID` atau `REVISI`.
   - Jika ada dokumen `REVISI`, kembalikan pengajuan ke status `PERBAIKAN` dengan catatan agar pemohon dapat mengunggah ulang.
   - Setelah seluruh dokumen wajib `VALID`, teruskan ke `PERSETUJUAN_KASUBAG`, lalu diproses di menu **Antrean & Tracking KPPI** (`/kppi/approval`) oleh Kasubag → Pimpinan PN → `DIKIRIM_PT_YOGYAKARTA` (isi nomor surat pengantar & tanggal kirim) → `PROSES_MA_BKN` (isi nomor tracking SIASN) → `DISETUJUI`.
   - Staf dapat mencetak **Surat Pengantar KPPI** dan **Surat Keterangan Uraian Tugas** dalam format PDF/DOCX, serta mengekspor **Laporan Monitoring KPPI** dalam format PDF, DOCX, dan CSV dari `/kppi`.

### 5.7 Pengajuan Pensiun PNS (`/pensiun`)
1. Buka **Ajukan / Inisiasi Pensiun** (`/pensiun/create`), pilih pegawai dan jenis pensiun (`BUP`, `APS`, `UZUR`, atau `JANDA_DUDA`), serta lengkapi alamat setelah pensiun, nomor rekening & bank Taspen, alasan (wajib untuk `APS`), dan daftar keluarga (pasangan/anak untuk DPCP).
2. Evaluasi kelayakan (`/pensiun/check-eligibility`) menampilkan BUP, TMT pensiun, masa kerja dari TMT CPNS, radar, peringatan, serta checklist dokumen dinamis. Jika status `REVIEW_MANUAL` (mis. jabatan Jurusita pada pensiun BUP), pengajuan diblokir sampai administrator menetapkan override BUP pada data pegawai (`pegawai.bup_usia_tahun` & `dasar_hukum_bup`).
3. Simpan sebagai `DRAFT`, unggah seluruh PDF wajib (maks. 2 MB), lalu ajukan (`submit`).
4. Proses verifikasi split-screen (`/pensiun/{pengajuan}/review`) dan antrean berjenjang (`/pensiun/approval`) mengikuti alur 10 status yang sama dengan KPPI.
5. Staf dapat mencetak **Formulir DPCP**, **Surat Pengantar Usul Pensiun**, dan **Surat Pernyataan Bebas Hukdis & Pidana** dalam format PDF maupun DOCX.

### 5.8 Arsip Surat (`/arsip`)
- Saring riwayat berdasarkan `jenis_surat` (`KGB`, `SURAT_TUGAS`, `KENAIKAN_PANGKAT`, `PENSIUN`) dan `tahun`.
- Unduh ulang berkas PDF atau DOCX melalui tombol pada kolom aksi, atau hapus catatan arsip beserta file fisiknya.

---

## 6. Lokasi Penyimpanan dan Akses Dokumen

| Kategori Dokumen | Disk / Lokasi Fisik | Cara Akses | Diarsipkan di `arsip_surat`? |
| --- | --- | --- | --- |
| Surat KGB (PDF/DOCX) | `storage/app/public/surat_kgb/` | Unduh langsung saat generate atau via `/arsip/{id}/pdf` & `/arsip/{id}/docx` | Ya (`jenis_surat = 'KGB'`) |
| Surat Tugas (PDF/DOCX) | `storage/app/public/surat_tugas/` | Unduh langsung saat generate atau via `/arsip/{id}/pdf` & `/arsip/{id}/docx` | Ya (`jenis_surat = 'SURAT_TUGAS'`) |
| Surat KPPI (Pengantar & Uraian Tugas) | `storage/app/public/surat_kppi/` | Via route `kppi.pdf.*` / `kppi.docx.*` atau `/arsip` | Ya secara default (`archive=1`, `KENAIKAN_PANGKAT`) |
| Surat Pensiun (DPCP, Pengantar, Pernyataan) | `storage/app/public/surat_pensiun/` | Via route `pensiun.pdf.*` / `pensiun.docx.*` atau `/arsip` | Ya secara default (`archive=1`, `PENSIUN`) |
| Laporan Monitoring (KGB, Pensiun, KPPI) | Tidak disimpan permanen (`storage/app/private/tmp_docx/` dihapus otomatis setelah unduh) | Stream PDF / unduh DOCX / stream CSV langsung | Tidak |
| Berkas PDF Unggahan KPPI | Disk `local` → `storage/app/private/kppi/{pengajuan_id}/{uuid}.pdf` | Hanya via `kppi.dokumen.preview` & `kppi.dokumen.download` (dilindungi Policy) | Tidak (tercatat di `dokumen_pengajuan`) |
| Berkas PDF Unggahan Pensiun | Disk `local` → `storage/app/private/pensiun/{pengajuan_id}/{uuid}.pdf` | Hanya via `pensiun.dokumen.preview` & `pensiun.dokumen.download` (dilindungi Policy) | Tidak (tercatat di `dokumen_pensiun`) |
| Aset Kop Surat & Logo | `public/assets/images/KOPSURAT.jpg`, `pn.png` | Dibaca oleh `SuratLetterheadService` & `asset()` | — |

### Tentang `php artisan storage:link`
- Pada workspace ini, `public/storage` terhubung sebagai junction ke `storage/app/public`.
- Namun seluruh mekanisme unduh di controller membaca file langsung lewat `storage_path('app/public/...')` (untuk surat keluaran) atau `Storage::disk('local')` (untuk berkas privat), dan tidak ada view Blade yang mengakses URL `/storage/...`.
- Artinya `php artisan storage:link` **tidak dibutuhkan** oleh fitur aktif saat ini; bahkan pada lingkungan produksi sebaiknya `public/storage` tidak dipublikasikan ke web server agar dokumen surat di `storage/app/public/` tidak dapat diunduh langsung tanpa login.
