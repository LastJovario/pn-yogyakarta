# Arsitektur Sistem — Sistem Otomatisasi Surat PN Yogyakarta

Dokumen ini menjelaskan bagaimana aplikasi **Sistem Otomatisasi Surat PN Yogyakarta** (juga tampil pada antarmuka sebagai **SIP-SURAT PN YOGYAKARTA** / **SOP PN YOGYAKARTA**) bekerja berdasarkan implementasi aktual di source code.

---

## 1. Tujuan Aplikasi dan Stack Terverifikasi

Aplikasi web internal Pengadilan Negeri Yogyakarta Kelas I A Khusus untuk mengelola master data pegawai, referensi gaji PNS (PP No. 5 Tahun 2024), monitoring KGB dan pensiun, otomatisasi pembuatan surat dinas (PDF/DOCX), pengajuan dan persetujuan berjenjang KPPI serta Pensiun PNS, dan pengarsipan surat.

### Backend (`composer.json`)
- **PHP**: `^8.2`
- **Framework**: `laravel/framework: ^12.0`
- **Generator PDF**: `barryvdh/laravel-dompdf: ^3.1`
- **Generator DOCX**: `phpoffice/phpword: ^1.1`
- **Utilitas**: `laravel/tinker: ^2.10.1`
- **Pengembangan & Pengujian (`require-dev`)**: `phpunit/phpunit: ^11.5.50`, `fakerphp/faker: ^1.23`, `mockery/mockery: ^1.6`, `laravel/pail: ^1.2.2`, `laravel/pint: ^1.24`, `laravel/sail: ^1.41`, `nunomaduro/collision: ^8.6`

### Frontend (`package.json`, `vite.config.js`, dan Blade Layout)
- **Manifest Node (`package.json`)**: `vite: ^7.0.7`, `laravel-vite-plugin: ^2.0.0`, `tailwindcss: ^4.0.0`, `@tailwindcss/vite: ^4.0.0`, `axios: ^1.11.0`, `concurrently: ^9.0.1`.
- **Implementasi aktual di Blade (`resources/views/layouts/app.blade.php` & `resources/views/auth/login.blade.php`)**:
  - Tidak menggunakan direktif `@vite(...)` maupun utility Tailwind CSS pada tampilan aktif.
  - Memuat pustaka UI melalui **CDN**: Bootstrap `5.3.3`, Bootstrap Icons `1.11.3`, jQuery `3.7.1`, DataTables `1.13.7` (+ Responsive `2.5.0`), Select2 `4.1.0-rc.0` (+ `select2-bootstrap-5-theme` `1.3.0`), dan SweetAlert2 `v11`.
  - Memuat stylesheet lokal statis langsung dari `public/css/` (`global.css`, `layout.css`, `auth.css`, `dashboard.css`, `surat.css`, `print.css`) melalui helper `asset()`.

### Database & Konfigurasi
- `config/database.php` mendukung driver bawaan Laravel (`sqlite`, `mysql`, `mariadb`, `pgsql`, `sqlsrv`).
- `.env.example` memakai default `DB_CONNECTION=sqlite`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, dan `FILESYSTEM_DISK=local`.
- `phpunit.xml` menjalankan test pada `sqlite` (`:memory:`).
- **Catatan kompatibilitas database**: `ArsipSuratController::index()` memakai ekspresi raw SQL `YEAR(tanggal_surat)` yang spesifik untuk MySQL/MariaDB (tidak didukung SQLite). Operasional produksi/lokal penuh saat ini bergantung pada MySQL/MariaDB.

---

## 2. Struktur Direktori dan Peran Tiap Lapisan

```text
app/
├── Http/
│   ├── Controllers/     10 controller fitur + Controller dasar
│   └── Requests/        6 FormRequest validasi KPPI dan Pensiun
├── Models/              13 model Eloquent
├── Policies/            PengajuanKppiPolicy, PengajuanPensiunPolicy
├── Providers/           AppServiceProvider (registrasi Policy, Gate, dan PHPWord)
└── Services/            Rule engine & workflow KPPI/Pensiun, letterhead, generator DOCX
bootstrap/
├── app.php              Registrasi routes/web.php, routes/console.php, dan /up
└── providers.php        Registrasi AppServiceProvider
config/                  Konfigurasi standar Laravel (app, auth, cache, database, filesystems, dll.)
database/
├── factories/           UserFactory
├── migrations/          18 file migrasi (tabel inti Laravel + domain kepegawaian)
└── seeders/             DatabaseSeeder, UserSeeder, RefGajiPnsSeeder, PegawaiSeeder,
                         KppiAturanSeeder, PensiunBupSeeder
public/
├── assets/images/       pn.png, KOPSURAT.jpg, logo-ma.svg
└── css/                 Stylesheet statis yang dimuat langsung oleh Blade
resources/
├── css/ & js/           Sumber aset yang didaftarkan di vite.config.js
└── views/               Template Blade UI dan 10 template PDF surat/laporan
routes/
├── web.php              Seluruh route web & endpoint JSON internal (tidak ada routes/api.php)
└── console.php          Hanya command bawaan inspire
storage/
├── app/private/         Disk 'local': unggahan PDF privat KPPI/Pensiun & temp PHPWord/DOCX
├── app/public/          Disk 'public': hasil surat PDF/DOCX yang diarsipkan
└── logs/                laravel.log
tests/
├── Feature/             DocxExportTest, KgbTest, KppiTest, LetterheadTest, PensiunTest, ExampleTest
└── Unit/                ExampleTest
```

### Peran Lapisan Arsitektur

| Lapisan | Lokasi & Komponen Aktual | Tanggung Jawab |
| --- | --- | --- |
| **Routing** | `routes/web.php`, `bootstrap/app.php` | Mengelompokkan route `guest` (`/login`) dan `auth` (seluruh modul) serta health check `/up`. Tidak ada `routes/api.php`; endpoint JSON berada di `routes/web.php` di bawah middleware `auth`. |
| **Middleware** | Bawaan Laravel (`web`, `guest`, `auth`) | Autentikasi sesi dan proteksi CSRF. Tidak ada middleware kustom di `bootstrap/app.php`. |
| **Controllers** | `AuthController`, `DashboardController`, `PegawaiController`, `GajiController`, `MonitoringController`, `SuratKgbController`, `SuratTugasController`, `ArsipSuratController`, `KppiController`, `PensiunController` | Menerima request, memanggil validasi/otorisasi/service, mengembalikan view Blade, JSON, atau unduhan PDF/DOCX/CSV. |
| **Form Requests** | `StorePengajuanKppiRequest`, `UploadDokumenKppiRequest`, `VerifyDokumenKppiRequest`, `StorePengajuanPensiunRequest`, `UploadDokumenPensiunRequest`, `VerifyDokumenPensiunRequest` | Validasi input, kepemilikan pegawai, evaluasi kelayakan (`after()`), dan validasi berkas PDF (maks. 2 MB) untuk KPPI dan Pensiun. |
| **Policies & Gates** | `PengajuanKppiPolicy`, `PengajuanPensiunPolicy`, `AppServiceProvider::boot()` | Otorisasi berbasis peran dan kepemilikan untuk modul KPPI dan Pensiun. |
| **Services** | `KppiRuleEngineService`, `KppiWorkflowService`, `PensiunRuleEngineService`, `PensiunWorkflowService`, `SuratLetterheadService`, `SuratDocxGeneratorService` | Evaluasi regulasi, state machine persetujuan, audit log, penyisipan kop surat terpusat (`KOPSURAT.jpg`), dan pembuatan DOCX via PHPWord. |
| **Models** | 13 model di `app/Models/` | Pemetaan tabel, relasi Eloquent, casting tipe data, accessor pemformatan, dan hook `Pegawai::booted()`. |
| **Views** | `resources/views/` | Antarmuka Blade berbasis `layouts/app.blade.php` + 10 template PDF yang seluruhnya menyertakan `components/surat/kop.blade.php`. |
| **Storage** | `storage/app/private` (`local`) dan `storage/app/public` (`public`) | Pemisahan berkas unggahan sensitif (privat) dari dokumen surat keluaran (arsip publik). |

---

## 3. Alur End-to-End Fitur Utama

### 3.1 Autentikasi dan Otorisasi
1. Pengguna yang belum login diarahkan oleh middleware `auth` ke `GET /login` (`AuthController::showLoginForm`).
2. `POST /login` (`AuthController::login`) mendeteksi input `login` sebagai `email` (via `FILTER_VALIDATE_EMAIL`) atau `username`, lalu memanggil `Auth::attempt()` dengan guard `web` (sesi tersimpan sesuai `SESSION_DRIVER`).
3. Setelah berhasil, sesi diregenerasi (`$request->session()->regenerate()`) dan pengguna diarahkan ke `/dashboard`.
4. Logout dilakukan lewat `POST /logout` dengan invalidasi sesi dan regenerasi token CSRF.
5. **Model Otorisasi**:
   - Helper peran berada pada `User::hasRole()`, `User::isKppiStaff()`, dan `User::isPensiunStaff()`.
   - Peran staf yang dikenali kode: `admin`, `operator`, `kasubag`, `kasubag_kepegawaian`, `pimpinan`, `pimpinan_pn`.
   - Gate di `AppServiceProvider`:
     - KPPI: `kppi.verify` (`admin`, `operator`), `kppi.approve.kasubag` (`admin`, `kasubag`, `kasubag_kepegawaian`), `kppi.approve.pimpinan` (`admin`, `pimpinan`, `pimpinan_pn`), `kppi.track.external` (`admin`, `operator`, `pimpinan`, `pimpinan_pn`), `kppi.manage.rules` (`admin`).
     - Pensiun: `pensiun.verify`, `pensiun.approve.kasubag`, `pensiun.approve.pimpinan`, `pensiun.track.external`, `pensiun.manage.rules` (pemetaan peran identik dengan KPPI).
   - Policy (`PengajuanKppiPolicy` & `PengajuanPensiunPolicy`) membatasi akses lihat, unggah, submit, preview/unduh dokumen, verifikasi, approval, tracking eksternal, dan pembuatan surat. Untuk pengguna non-staf, kepemilikan dicek lewat `pengajuan.submitted_by === user.id` atau `pengajuan.pegawai.user_id === user.id`.

### 3.2 Administrasi Pegawai & Referensi Gaji
- `PegawaiController` mengelola CRUD `/pegawai` beserta filter (`golongan`, `unit_kerja`, `status_aktif`) serta dua endpoint JSON internal:
  - `GET /pegawai-api/search?q=...` — mencari hingga 15 pegawai aktif.
  - `GET /pegawai-api/{id}` — mengembalikan detail pegawai plus proyeksi KGB (`mkg_baru_tahun = mkg_tahun_terakhir + 2`, lookup `RefGajiPns::cariGaji()`, dan `tmt_kgb_baru = tmt_kgb_terakhir + 2 tahun`).
- Saat `Pegawai` disimpan (`Pegawai::booted()`), sistem otomatis mengisi `urutan_golongan` dari `Pegawai::GOLONGAN_ORDER` (`I/a`=1 hingga `IV/e`=17) dan menurunkan `kategori_jabatan` lewat `Pegawai::inferKategoriJabatan()` bila kosong.
- Saat membuat pegawai baru dengan `gaji_pokok_terakhir` kosong atau `0`, `PegawaiController::store()` otomatis mencari gaji pokok dari `ref_gaji_pns` (PP No. 5 Tahun 2024).
- `GajiController` menampilkan tabel referensi `ref_gaji_pns` (`GET /gaji`) dan menyediakan lookup AJAX (`GET /gaji/simulasi`) menggunakan `RefGajiPns::cariGaji()` (pencarian exact match; fallback ke tangga MKG terdekat di bawahnya).

### 3.3 Monitoring KGB dan Pensiun
- **Dashboard (`DashboardController::index`)**: menampilkan ringkasan pegawai, arsip surat bulan ini, KGB bulan ini, daftar maksimal 8 pegawai aktif yang KGB berikutnya jatuh tempo atau ≤ 90 hari lagi, dan 5 arsip surat terbaru.
- **Monitoring KGB (`MonitoringController::kgb`)**: mengambil seluruh pegawai aktif, menghitung `next_kgb_date` (+2 tahun dari `tmt_kgb_terakhir`), MKG +2 tahun, dan proyeksi gaji baru PP 5/2024. Klasifikasi status: `jatuh_tempo` (≤ 30 hari), `3_bulan`, `6_bulan`, `1_tahun`, dan `belum`. Mendukung ekspor PDF (`monitoring.kgb.pdf`, A4 landscape, stream) dan DOCX (`monitoring.kgb.docx`, unduhan temporer). Tidak dicatat ke `arsip_surat`.
- **Monitoring Pensiun (`MonitoringController::pensiun`)**: menghitung dua informasi secara bersamaan:
  1. Kalkulasi legacy pada model `Pegawai` (`bup_usia`, `tmt_pensiun`, tanggal persiapan H-3 bulan sebelum TMT, serta status `sudah_bup`, `1_tahun`, `3_tahun`, `5_tahun`, `panjang`).
  2. Radar berbasis `PensiunRuleEngineService` (`ref_bup_pensiun`): `SUDAH_BUP`, `H_6` (≤ 6 bulan), `H_12` (6–12 bulan), `LEBIH_12_BULAN`, dan `DATA_TIDAK_LENGKAP`.
  Mendukung ekspor PDF (`monitoring.pensiun.pdf`) dan DOCX (`monitoring.pensiun.docx`), tidak dicatat ke `arsip_surat`.

### 3.4 Otomatisasi Surat KGB dan Surat Tugas
- **Surat KGB (`SuratKgbController`)**:
  - Form (`GET /surat/kgb`) memuat daftar pegawai aktif, nomor surat default `W12-U1/     /KP.04.2/{ROMAWI}/{TAHUN}`, serta pejabat default (Ketua/Sekretaris).
  - `POST /surat/kgb/pdf` merender `resources/views/surat/kgb/pdf.blade.php` via Dompdf (A4 portrait), menyimpan ke `storage/app/public/surat_kgb/KGB_{NIP}_{Ymd_His}.pdf`, mencatat baris baru di `arsip_surat` (`jenis_surat = 'KGB'`), lalu mengunduh (atau stream jika `action=stream`).
  - `POST /surat/kgb/docx` membangun dokumen Word langsung via PHPWord dengan kop surat dari `SuratLetterheadService::addTo()`, menyimpan ke `storage/app/public/surat_kgb/KGB_{NIP}_{Ymd_His}.docx`, dan mencatat baris baru di `arsip_surat`.
  - Pembuatan surat KGB **tidak** mengubah data `pegawai` (`gaji_pokok_terakhir` / `tmt_kgb_terakhir`).
- **Surat Tugas (`SuratTugasController`)**:
  - Form (`GET /surat/tugas`) mendukung pemilihan multi-pegawai (`pegawai_ids[]`), nomor surat default `    /KPN.W13.U1/ST.KP7.1/{ROMAWI}/{TAHUN}`, serta tiga moda pelaksanaan (`offline`, `online`, `hybrid` dengan jadwal sesi ke-2).
  - `POST /surat/tugas/pdf` dan `POST /surat/tugas/docx` menyimpan hasil ke `storage/app/public/surat_tugas/ST_{Ymd_His}.{pdf|docx}` dan mencatatnya ke `arsip_surat` (`jenis_surat = 'SURAT_TUGAS'`, kolom `moda_pelaksanaan_tugas`).

### 3.5 Pengajuan KPPI (Kenaikan Pangkat Penyesuaian Ijazah)
1. **Cek Kelayakan (`POST /kppi/check-eligibility`)**: `KppiRuleEngineService::evaluate()` mengevaluasi pegawai aktif PNS, aturan aktif paling spesifik pada `ref_aturan_kppi`, golongan asal vs tujuan, masa kerja pangkat ≥ 12 bulan, SKP 2 tahun minimal `Baik`, bebas hukuman disiplin, aturan khusus kategori (`HAKIM`, `JFT`, `STRUKTURAL`, `PELAKSANA`), periode TMT tanggal 1 setiap bulan (Peraturan BKN No. 4 Tahun 2025) dengan buffer internal minimal 14 hari kalender, serta menghasilkan checklist dokumen dinamis.
2. **Pembuatan Draft (`POST /kppi`)**: divalidasi `StorePengajuanKppiRequest` (termasuk evaluasi ulang rule engine). Dalam `DB::transaction`, sistem membuat `pengajuan_kppi` (`KPPI-PNYK-YYYY-0001`, status `DRAFT`), baris checklist di `dokumen_pengajuan`, dan log awal di `log_approval_kppi`.
3. **Unggah Berkas Privat (`POST /kppi/{pengajuan}/dokumen/{dokumen}/upload`)**: hanya saat status `DRAFT`/`PERBAIKAN`. Validasi MIME PDF, maksimal 2 MB, dan pengecekan 5 byte awal `%PDF-`. File disimpan dengan nama UUID acak ke disk `local` (`storage/app/private/kppi/{pengajuan_id}/{uuid}.pdf`).
4. **Preview & Unduh Privat**: melalui `kppi.dokumen.preview` (inline) dan `kppi.dokumen.download` dengan pengecekan `PengajuanKppiPolicy::previewDocument` dan header `X-Content-Type-Options: nosniff`.
5. **Submit, Review Split-Screen, Approval Berjenjang, & Tracking**:
   - `POST /kppi/{pengajuan}/submit`: memindahkan `DRAFT`/`PERBAIKAN` → `DIAJUKAN` (wajib semua dokumen `is_wajib=true` sudah diunggah).
   - `GET /kppi/{pengajuan}/review` & `POST .../verify`: operator/admin menandai tiap dokumen `VALID` atau `REVISI` (wajib catatan jika `REVISI`). Verifikasi dokumen pertama saat status `DIAJUKAN` otomatis menggeser status ke `VERIFIKASI_OPERATOR`.
   - `GET /kppi/approval` & `POST /kppi/{pengajuan}/transition`: antrean 4 tab (`verifikasi`, `kasubag`, `pimpinan`, `eksternal`) untuk transisi berjenjang hingga `DISETUJUI` atau `DITOLAK`.
6. **Ekspor Surat & Monitoring**:
   - Surat Pengantar KPPI (PDF & DOCX) dan Surat Keterangan Uraian Tugas (PDF & DOCX), diarsipkan ke `storage/app/public/surat_kppi/` (`jenis_surat = 'KENAIKAN_PANGKAT'`, default `archive=true`). Saat DOCX dibuat setelah PDF untuk pengajuan & jenis dokumen yang sama, kolom `file_path_docx` melengkapi baris `arsip_surat` yang sudah ada.
   - Laporan Monitoring KPPI: PDF (`kppi.monitoring.pdf`), DOCX (`kppi.monitoring.docx`), dan CSV UTF-8 BOM (`kppi.monitoring.csv`) khusus staf KPPI.

### 3.6 Pengajuan Pensiun PNS
1. **Cek Kelayakan (`POST /pensiun/check-eligibility`)**: `PensiunRuleEngineService::validateEligibility()` mendukung 4 jenis pensiun: `BUP`, `APS`, `UZUR`, dan `JANDA_DUDA`.
   - Menentukan BUP dari override profil pegawai (`pegawai.bup_usia_tahun`) atau pencocokan prioritas pada `ref_bup_pensiun` berdasarkan `kategori_jabatan`, `jenjang_jft`, dan `kata_kunci_jabatan`.
   - Menghitung TMT pensiun tanggal 1 bulan berikutnya (Peraturan BKN No. 3 Tahun 2020) dan masa kerja pensiun murni dari `pegawai.tmt_cpns` (bukan MKG KGB).
   - Memblokir otomatis (`AUTO_REJECT`) bila status bukan PNS, non-aktif (kecuali `JANDA_DUDA`), TMT bukan tanggal 1, atau syarat `APS` tidak terpenuhi (usia ≥ 50 tahun, masa kerja dari TMT CPNS ≥ 20 tahun, tidak sedang hukdis, dan alasan diisi).
   - Memblokir dengan status `REVIEW_MANUAL` pada pensiun `BUP` apabila aturan BUP berstatus `REVIEW_MANUAL` (misalnya `JURUSITA_PN`).
2. **Inisiasi Draft (`POST /pensiun`)**: menyimpan `pengajuan_pensiun` (`PENS-PNYK-YYYY-0001`), data tanggungan di `keluarga_pensiun`, checklist dinamis di `dokumen_pensiun`, dan log awal di `log_approval_pensiun`. **Tidak** memutasi tabel `pegawai`.
3. **Unggah, Verifikasi, Approval Berjenjang, & Tracking**: mekanisme unggah privat (`storage/app/private/pensiun/{pengajuan_id}/{uuid}.pdf`), split-screen review, dan state machine 10 status identik dengan KPPI.
4. **Ekspor Dokumen Resmi (PDF & DOCX)**:
   - Formulir DPCP (`pensiun.pdf.dpcp` / `pensiun.docx.dpcp`)
   - Surat Pengantar Usul Pensiun (`pensiun.pdf.pengantar` / `pensiun.docx.pengantar`)
   - Surat Pernyataan Bebas Hukdis & Pidana (`pensiun.pdf.pernyataan` / `pensiun.docx.pernyataan`)
   Semuanya diarsipkan ke `storage/app/public/surat_pensiun/` (`jenis_surat = 'PENSIUN'`, default `archive=true`), dengan penggabungan `file_path_docx` ke arsip PDF yang sudah ada bila cocok.

### 3.7 Arsip Surat & Kop Surat Terpusat
- `ArsipSuratController` menampilkan daftar arsip (`GET /arsip`) dengan filter `jenis_surat` dan `tahun`, unduh ulang PDF (`arsip.download.pdf`), unduh ulang DOCX (`arsip.download.docx` dengan validasi `realpath` anti path-traversal dan ukuran > 0 byte), serta hapus arsip beserta file fisiknya (`DELETE /arsip/{id}`).
- Seluruh 10 template PDF menyertakan `resources/views/components/surat/kop.blade.php` yang mengubah `public/assets/images/KOPSURAT.jpg` menjadi data URI Base64 via `SuratLetterheadService::toBase64DataUri()`.
- Seluruh keluaran DOCX menyisipkan `KOPSURAT.jpg` secara proporsional via `SuratLetterheadService::addTo()`, dengan escaping XML global aktif (`Settings::setOutputEscapingEnabled(true)`) yang dikonfigurasi di `AppServiceProvider::boot()`.

---

## 4. Entitas Database dan Relasi Utama

Selain tabel sistem Laravel (`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`), berikut entitas domain berdasarkan migrasi dan model:

```mermaid
erDiagram
    users ||--o| pegawai : "user_id (nullable)"
    users ||--o{ arsip_surat : "user_id"
    users ||--o{ pengajuan_kppi : "submitted_by"
    users ||--o{ pengajuan_pensiun : "submitted_by"
    users ||--o{ dokumen_pengajuan : "verified_by"
    users ||--o{ dokumen_pensiun : "verified_by"
    users ||--o{ log_approval_kppi : "actor_id"
    users ||--o{ log_approval_pensiun : "actor_id"

    pegawai ||--o{ arsip_surat : "pegawai_id"
    pegawai ||--o{ pengajuan_kppi : "pegawai_id"
    pegawai ||--o{ pengajuan_pensiun : "pegawai_id"

    pengajuan_kppi ||--o{ dokumen_pengajuan : "pengajuan_id"
    pengajuan_kppi ||--o{ log_approval_kppi : "pengajuan_id"

    pengajuan_pensiun ||--o{ keluarga_pensiun : "pengajuan_id"
    pengajuan_pensiun ||--o{ dokumen_pensiun : "pengajuan_id"
    pengajuan_pensiun ||--o{ log_approval_pensiun : "pengajuan_id"
```

| Tabel | Model | Peran & Kunci Utama |
| --- | --- | --- |
| `users` | `User` | Akun login (`username` unik nullable, `email` unik, `role` default `'admin'`). |
| `pegawai` | `Pegawai` | Master pegawai (`nip` 18 karakter unik), data KGB, kolom KPPI (`user_id`, `kategori_jabatan`, `urutan_golongan`, `tmt_pangkat_terakhir`, `tmt_jabatan_terakhir`, `status_hukdis`, `nilai_skp_tahun_1`, `nilai_skp_tahun_2`), dan kolom Pensiun (`tmt_cpns`, `jenjang_jft`, `status_perkawinan`, `jumlah_anak_tertanggung`, `nomor_rekening_taspen`, `alamat_pensiun`, `bup_usia_tahun`, `dasar_hukum_bup`). |
| `ref_gaji_pns` | `RefGajiPns` | Tabel master gaji pokok PP No. 5 Tahun 2024 (`unique(golongan, mkg)`, 272 baris pada seeder). |
| `arsip_surat` | `ArsipSurat` | Riwayat dokumen keluaran (`nomor_surat`, `jenis_surat`, `file_path_pdf`, `file_path_docx`, `moda_pelaksanaan_tugas`, `metadata` JSON). |
| `ref_aturan_kppi` | `RefAturanKppi` | Matriks aturan kelayakan KPPI (jenjang, golongan asal/tujuan, kategori jabatan, pembiayaan, flag UPKP/PAK/uraian tugas, `status_aturan`). |
| `pengajuan_kppi` | `PengajuanKppi` | Transaksi pengajuan KPPI (`nomor_registrasi` unik, snapshot jabatan/golongan, data ijazah, `periode_tmt_usulan`, `status_pengajuan`, tracking PT/SIASN, evaluasi JSON). |
| `dokumen_pengajuan` | `DokumenPengajuan` | Checklist berkas PDF KPPI (`unique(pengajuan_id, kode_dokumen)`, path di disk `local`, status verifikasi). |
| `log_approval_kppi` | `LogApprovalKppi` | Jejak audit setiap transisi status pengajuan KPPI. |
| `ref_bup_pensiun` | `RefBupPensiun` | Aturan BUP terprioritas (`kode_aturan` unik, `prioritas`, `usia_bup`, `status_aturan`: `AKTIF` atau `REVIEW_MANUAL`). |
| `pengajuan_pensiun` | `PengajuanPensiun` | Transaksi pengajuan pensiun (`nomor_registrasi` unik, `jenis_pensiun`, BUP, TMT, masa kerja, data Taspen, `status_pengajuan`, tracking PT/SIASN). |
| `keluarga_pensiun` | `KeluargaPensiun` | Daftar pasangan (`ISTRI`/`SUAMI`) dan `ANAK` untuk DPCP dan aturan surat kuliah anak usia 21–25 tahun. |
| `dokumen_pensiun` | `DokumenPensiun` | Checklist berkas PDF Pensiun (`unique(pengajuan_id, kode_dokumen)`, path di disk `local`, status verifikasi). |
| `log_approval_pensiun` | `LogApprovalPensiun` | Jejak audit setiap transisi status pengajuan pensiun. |

---

## 5. State Machine Workflow KPPI dan Pensiun

Kedua layanan (`KppiWorkflowService` dan `PensiunWorkflowService`) menerapkan peta transisi status (`ALLOWED_TRANSITIONS`) berikut:

```mermaid
flowchart LR
    DRAFT --> DIAJUKAN
    DRAFT --> DITOLAK
    DIAJUKAN --> VERIFIKASI_OPERATOR
    DIAJUKAN --> PERBAIKAN
    DIAJUKAN --> DITOLAK
    PERBAIKAN --> DIAJUKAN
    PERBAIKAN --> VERIFIKASI_OPERATOR
    PERBAIKAN --> DITOLAK
    VERIFIKASI_OPERATOR --> PERSETUJUAN_KASUBAG
    VERIFIKASI_OPERATOR --> PERBAIKAN
    VERIFIKASI_OPERATOR --> DITOLAK
    PERSETUJUAN_KASUBAG --> PERSETUJUAN_PIMPINAN
    PERSETUJUAN_KASUBAG --> PERBAIKAN
    PERSETUJUAN_KASUBAG --> DITOLAK
    PERSETUJUAN_PIMPINAN --> DIKIRIM_PT_YOGYAKARTA
    PERSETUJUAN_PIMPINAN --> PERBAIKAN
    PERSETUJUAN_PIMPINAN --> DITOLAK
    DIKIRIM_PT_YOGYAKARTA --> PROSES_MA_BKN
    DIKIRIM_PT_YOGYAKARTA --> PERBAIKAN
    DIKIRIM_PT_YOGYAKARTA --> DITOLAK
    PROSES_MA_BKN --> DISETUJUI
    PROSES_MA_BKN --> PERBAIKAN
    PROSES_MA_BKN --> DITOLAK
```

Aturan transisi utama di kode:
- `DRAFT`/`PERBAIKAN` → `DIAJUKAN`: seluruh dokumen dengan `is_wajib = true` harus sudah diunggah (`isAllRequiredDocumentsUploaded()`).
- Verifikasi dokumen pertama ketika status `DIAJUKAN` otomatis memicu transisi ke `VERIFIKASI_OPERATOR`.
- `VERIFIKASI_OPERATOR` → `PERSETUJUAN_KASUBAG`: seluruh dokumen wajib harus berstatus `VALID` (`isAllRequiredDocumentsValid()`).
- `PERBAIKAN` dan `DITOLAK`: wajib menyertakan `catatan`.
- `DISETUJUI` dan `DITOLAK` bersifat terminal (tidak dapat ditransisikan lagi).

---

## 6. Catatan Teknis, Inkonsistensi, dan Risiko Teridentifikasi

Bagian ini mencatat kondisi aktual yang ditemukan pada kode saat analisis dilakukan (tanpa mengubah kode):

1. **Cakupan Otorisasi Berbasis Peran**: Pemeriksaan peran (`Policy`/`Gate`/`isKppiStaff`/`isPensiunStaff`) hanya diterapkan pada modul KPPI dan Pensiun. Modul lain (`Dashboard`, `Pegawai`, `Gaji`, `Monitoring`, `Surat KGB`, `Surat Tugas`, dan `Arsip Surat`) hanya dilindungi middleware `auth`, sehingga akun ber-role non-staf (seperti `pegawai`) secara teknis masih dapat mengakses CRUD pegawai, membuat surat, atau menghapus arsip.
2. **Perbedaan Perhitungan BUP antara Monitoring Pensiun dan Modul Pengajuan Pensiun**:
   - Accessor `Pegawai::getBupUsiaAttribute()` (dipakai untuk kolom BUP, TMT utama, dan ekspor PDF/DOCX pada `MonitoringController::pensiun`) memakai baseline lama: Hakim `67`, Panitera/Jurusita `62`, Sekretaris/Ketua/Pimpinan/Ahli Madya `60`, lainnya `58`.
   - `PensiunRuleEngineService` / `ref_bup_pensiun` (dipakai untuk Radar H-6/H-12 di Monitoring Pensiun dan seluruh modul Pengajuan Pensiun) memakai: Hakim PN `65`, Panitera PN `60`, Jurusita PN `58` (`REVIEW_MANUAL`), JFT Ahli Utama `65`, JFT Ahli Madya `60`, Struktural JPT/Sekretaris `60`, lainnya `58`.
3. **Kesenjangan Skema `database.sql`**: File `database.sql` berhenti pada migrasi batch 2 (`2026_09_25_000001`) dan hanya berisi 10 pegawai contoh; belum memuat tabel dan kolom KPPI/Pensiun.
4. **Ketergantungan MySQL di Arsip**: `ArsipSuratController::index()` memakai `selectRaw('YEAR(tanggal_surat) as tahun')` yang tidak kompatibel dengan SQLite.
5. **Aset Frontend Ganda & Ketergantungan CDN**: Layout Blade memuat CSS dari `public/css/` dan pustaka JS/CSS (Bootstrap, jQuery, DataTables, Select2, SweetAlert2) dari CDN eksternal, sementara `resources/css/` + `vite.config.js` tidak direferensikan oleh Blade mana pun.
6. **Eksposur File di `storage/app/public/`**: Symlink/junction `public/storage` mengarah ke `storage/app/public`, padahal controller mengunduh arsip lewat `storage_path('app/public/...')` tanpa memakai URL `/storage/...`. Akibatnya berkas surat di `storage/app/public/` berpotensi diakses langsung melalui web server tanpa autentikasi jika path berkas diketahui. Selain itu, direktori `storage/app/public/surat_kp/` masih menyimpan berkas lama (19 file) meski tidak ada lagi route generator surat kenaikan pangkat terpisah.
7. **Tanda Tangan Hardcoded pada Ekspor Monitoring**: `resources/views/monitoring/kgb_pdf.blade.php`, `resources/views/monitoring/pensiun_pdf.blade.php`, dan `SuratDocxGeneratorService::addMonitoringKasubbagSignature()` menuliskan nama dan NIP pejabat Kasubbag secara hardcoded (`Rendra Wibowo, S.Kom., M.Eng.` / `NIP. 19820925 200812 1 001`).
8. **Kolom Pegawai & Gate Aturan yang Belum Memiliki UI**:
   - Gate `kppi.manage.rules` dan `pensiun.manage.rules` terdaftar di `AppServiceProvider`, tetapi belum ada route/controller/view CRUD untuk `ref_aturan_kppi` maupun `ref_bup_pensiun`.
   - Kolom `user_id`, `bup_usia_tahun`, `dasar_hukum_bup` tidak divalidasi atau ditampilkan di form Pegawai, sedangkan kolom pensiun (`tmt_cpns`, `jenjang_jft`, `status_perkawinan`, `jumlah_anak_tertanggung`, `nomor_rekening_taspen`, `alamat_pensiun`) divalidasi di `PegawaiController` namun belum dirender pada `resources/views/pegawai/create.blade.php` dan `edit.blade.php`.
9. **Cakupan Pengujian Otomatis (`tests/`)**: Belum ada feature test untuk alur `POST /login` & `POST /logout`, `GET /arsip` & `DELETE /arsip/{id}`, `GET /gaji` & `/gaji/simulasi`, maupun `GET /kppi/monitoring/csv`. Selain itu, `KgbTest` menghasilkan file di `storage/app/public/surat_kgb/` dan `surat_tugas/` tanpa penghapusan otomatis di akhir test.
