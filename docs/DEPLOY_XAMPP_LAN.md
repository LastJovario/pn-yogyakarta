# Panduan Deployment ke Jaringan Lokal Kantor (LAN) Menggunakan XAMPP di Windows

Dokumen ini adalah panduan operasional langkah demi langkah untuk menjalankan aplikasi **Sistem Otomatisasi Surat PN Yogyakarta** (**SIP-SURAT PN Yogyakarta**) pada **PC Server** berbasis **Windows + XAMPP (Apache & MySQL/MariaDB)** agar dapat diakses oleh **PC Klien** di jaringan Wi-Fi/LAN kantor **tanpa bantuan admin jaringan**, **tanpa mendaftarkan DNS**, dan **tanpa mengubah pengaturan router**.

> **Catatan Ruang Lingkup & Keamanan:**
> - Dokumen ini tidak menyalin nilai rahasia dari `.env` aktif.
> - Gunakan placeholder seperti `<IP-server>` dan `<nama-database>` sesuai kondisi di kantor Anda.
> - Beberapa detail konfigurasi lokal (seperti isi aktual `httpd.conf` pada instalasi XAMPP setempat, ketersediaan port `80`, dan akses internet menuju CDN) **perlu diverifikasi langsung** di PC Server dan PC Klien sebagaimana ditandai pada langkah terkait.
> - Aplikasi di panduan ini menggunakan HTTP, bukan HTTPS. Jangan gunakan pada Wi-Fi yang tidak tepercaya: tanpa TLS, lalu lintas termasuk kredensial login tidak dienkripsi. Batasi penggunaan ke jaringan internal yang memang dipercaya.

---

## Ringkasan Konsep: PC Server vs PC Klien & Arti `localhost`

Sebelum memulai, pahami perbedaan peran dua jenis perangkat dalam panduan ini:

| Peran Perangkat | Penjelasan | URL Akses Aplikasi |
| --- | --- | --- |
| **PC Server** | Komputer Windows yang menyimpan folder proyek `C:\xampp\htdocs\pn-yogyakarta` serta menjalankan layanan **Apache** dan **MySQL/MariaDB** di XAMPP. | `http://localhost/sip-surat` |
| **PC Klien** | Komputer/laptop lain milik pegawai yang tersambung ke **jaringan Wi-Fi/LAN kantor yang sama** dengan PC Server dan hanya membuka aplikasi lewat browser. | `http://<IP-server>/sip-surat` (contoh: `http://192.168.1.20/sip-surat`) |

> [!IMPORTANT]
> **Mengapa `localhost` tidak bisa dipakai di PC Klien?**
> Alamat `localhost` (atau `127.0.0.1`) selalu menunjuk ke **komputer itu sendiri**.
> - Jika Anda mengetik `http://localhost/sip-surat` di **PC Server**, browser membuka aplikasi dari PC Server.
> - Jika Anda mengetik `http://localhost/sip-surat` di **PC Klien**, browser mencari XAMPP di PC Klien tersebut (bukan di PC Server), sehingga halaman akan gagal dibuka (`Not Found` atau `This site can't be reached`).
> Oleh karena itu, seluruh **PC Klien** wajib memakai alamat IP lokal PC Server: `http://<IP-server>/sip-surat`.

### Catatan Prasyarat Teknis dari Kode Aplikasi
Berdasarkan pemeriksaan kode proyek (`composer.json`, `docs/PENGGUNAAN.md`, `resources/views/layouts/app.blade.php`, dan `resources/views/surat/kgb/create.blade.php`):
1. **Akses CDN di Browser Klien:** Layout aktif (`layouts/app.blade.php` dan `auth/login.blade.php`) memuat Bootstrap 5.3.3, Bootstrap Icons 1.11.3, jQuery 3.7.1, DataTables 1.13.7, Select2 4.1.0-rc.0, dan SweetAlert2 v11 melalui **CDN** (`cdn.jsdelivr.net` dan `cdn.datatables.net`), serta CSS lokal di `public/css/`. Pastikan PC Server dan PC Klien memiliki koneksi internet yang tidak memblokir kedua domain CDN tersebut agar tampilan dan komponen interaktif bekerja normal.
2. **Database MySQL/MariaDB Wajib untuk Fitur Penuh:** Halaman Arsip Surat (`/arsip`) menggunakan fungsi SQL `YEAR(tanggal_surat)` pada `ArsipSuratController::index()`. SQLite tidak mendukung fungsi ini, sehingga operasional LAN wajib menggunakan **MySQL/MariaDB**.
3. **Kompatibilitas Subdirektori `/sip-surat`:** Seluruh form, link, aset, dan pemanggilan AJAX (termasuk `resources/views/surat/kgb/create.blade.php` yang menggunakan `route('pegawai.api.detail', ...)`) sudah memakai helper URL/route Laravel sehingga aman dijalankan melalui subdirektori `/sip-surat`.

---

## 1. Prasyarat dan Pemeriksaan Lingkungan (PC Server)

### Langkah 1.1 — Memeriksa Versi PHP, Ekstensi PHP, dan Composer
- **Perangkat:** PC Server (`Pengguna Biasa` / tidak wajib Administrator).
- **Tujuan:** Memastikan PHP CLI memenuhi syarat Laravel 12 (`PHP >= 8.2`), ekstensi yang dibutuhkan proyek aktif, dan Composer tersedia.
- **Lokasi File / Menu:** PowerShell di folder `C:\xampp\htdocs\pn-yogyakarta` dan file konfigurasi `C:\xampp\php\php.ini`.
- **Tindakan:**
  Buka **PowerShell**, masuk ke folder proyek, lalu jalankan pemeriksaan versi PHP, modul PHP aktif, dan Composer:
  ```powershell
  cd C:\xampp\htdocs\pn-yogyakarta
  php -v
  php -m
  composer --version
  ```
  Pastikan pada hasil `php -m` terdapat seluruh ekstensi berikut (sesuai `composer.json`, `README.md`, dan `docs/PENGGUNAAN.md`):
  - **Database:** `pdo_mysql`, `mysqli`
  - **Pemrosesan Dokumen (PHPWord & Dompdf) & Validasi Kop Surat:** `xml`, `dom`, `zip`, `gd`, `mbstring`, `fileinfo`
  - **Keamanan & Inti Laravel:** `openssl`, `ctype`, `json`, `tokenizer`, `pcre`, `curl`

  Jika ada ekstensi (misalnya `zip` atau `gd`) yang belum muncul pada `php -m`:
  1. Buka `C:\xampp\php\php.ini` (gunakan Notepad / teks editor; jika tersimpan di folder terproteksi sistem, jalankan editor dengan *Run as administrator* atau minta bantuan pemilik PC Server).
  2. Cari baris ekstensi terkait, misalnya `;extension=zip` atau `;extension=gd`, lalu hapus tanda titik koma (`;`) di depannya menjadi `extension=zip` / `extension=gd`.
  3. Simpan `php.ini`, lalu restart Apache di XAMPP Control Panel.

  > **Hal yang Perlu Diverifikasi (PHP CLI vs PHP Apache):**
  > Terkadang Windows memiliki lebih dari satu instalasi PHP di `PATH`. Pastikan versi PHP yang dimuat oleh **Apache XAMPP** juga `>= 8.2` (bukan hanya `php -v` di terminal). Anda dapat memverifikasinya lewat menu **Admin** Apache di XAMPP Control Panel → buka `http://localhost/dashboard/phpinfo.php` (jika halaman bawaan XAMPP tersedia) dan periksa bagian **PHP Version** serta ekstensi `pdo_mysql`, `zip`, `gd`, `xml`, `mbstring`, `fileinfo`, `openssl`.

- **Verifikasi Keberhasilan:**
  - `php -v` menampilkan `PHP 8.2.x` atau lebih baru (contoh pada lingkungan proyek ini: `PHP 8.2.12`).
  - `php -m` mencantumkan `pdo_mysql`, `xml`, `dom`, `zip`, `gd`, `mbstring`, `fileinfo`, dan `openssl`.
  - `composer --version` menampilkan nomor versi Composer tanpa error, dan folder `C:\xampp\htdocs\pn-yogyakarta\vendor` sudah terisi (jika belum ada, jalankan `composer install` di dalam folder proyek).

### Langkah 1.2 — Memeriksa Layanan Apache dan MySQL di XAMPP
- **Perangkat:** PC Server (`Pengguna Biasa` jika XAMPP dijalankan sebagai aplikasi biasa; `Administrator Windows` jika Apache/MySQL dijalankan sebagai Windows Service).
- **Tujuan:** Memastikan web server Apache dan database MySQL/MariaDB di XAMPP dapat menyala dan stabil.
- **Lokasi File / Menu:** **XAMPP Control Panel** (`C:\xampp\xampp-control.exe`).
- **Tindakan:**
  1. Buka **XAMPP Control Panel**.
  2. Klik tombol **Start** pada baris **Apache**.
  3. Klik tombol **Start** pada baris **MySQL**.
- **Verifikasi Keberhasilan:**
  - Label **Apache** dan **MySQL** berubah latar belakang menjadi **hijau**.
  - Kolom **PID(s)** dan **Port(s)** terisi (Apache umumnya `80, 443`; MySQL umumnya `3306`).
  - Membuka `http://localhost/phpmyadmin` di browser PC Server menampilkan halaman **phpMyAdmin**.

---

## 2. Penyiapan Database MySQL dan Konfigurasi `.env` (PC Server)

### Langkah 2.1 — Membuat atau Memeriksa Database MySQL
- **Perangkat:** PC Server (`Pengguna Biasa`).
- **Tujuan:** Menyiapkan database MySQL/MariaDB untuk aplikasi dengan pengkodean `utf8mb4_unicode_ci`.
- **Lokasi File / Menu:** Browser PC Server → `http://localhost/phpmyadmin` (atau terminal MySQL `C:\xampp\mysql\bin\mysql.exe`).
- **Tindakan:**
  - **Jika membuat database baru (kosong):**
    1. Buka `http://localhost/phpmyadmin` di PC Server.
    2. Klik tab **Databases** (atau **New** di panel kiri).
    3. Isi nama database pada kolom *Database name*, misalnya `<nama-database>` (disarankan `db_pn_yogyakarta`), lalu pilih collation **`utf8mb4_unicode_ci`**.
    4. Klik **Create**.
  - **Alternatif via PowerShell (PC Server):**
    ```powershell
    C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS <nama-database> CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    ```
    *(Jika user `root` MySQL Anda memiliki password, tambahkan parameter `-p` setelah `-u root`.)*
- **Verifikasi Keberhasilan:**
  Nama database `<nama-database>` muncul di daftar database phpMyAdmin atau lewat perintah:
  ```powershell
  C:\xampp\mysql\bin\mysql.exe -u root -e "SHOW DATABASES;"
  ```

### Langkah 2.2 — Menyiapkan dan Menyesuaikan File `.env`
- **Perangkat:** PC Server (`Pengguna Biasa`).
- **Tujuan:** Menghubungkan aplikasi Laravel ke database MySQL yang telah disiapkan (perlu diperhatikan bahwa `.env.example` secara bawaan memakai `DB_CONNECTION=sqlite`).
- **Lokasi File / Menu:** `C:\xampp\htdocs\pn-yogyakarta\.env` (disalin dari `.env.example` jika `.env` belum ada).
- **Tindakan:**
  1. Periksa apakah file `.env` sudah ada di root proyek:
     ```powershell
     cd C:\xampp\htdocs\pn-yogyakarta
     Test-Path .env
     ```
     - Jika hasilnya `False`, salin dari template:
       ```powershell
       copy .env.example .env
       ```
     - Jika hasilnya `True`, **buat cadangan terlebih dahulu** sebelum mengubahnya, misalnya `copy .env .env.backup` (jangan pernah mengirim `.env` atau `.env.backup` ke Git atau orang yang tidak berwenang).
  2. Buka `.env` menggunakan Notepad / editor teks, lalu pastikan blok koneksi database diatur ke MySQL:
     ```env
     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=<nama-database>
     DB_USERNAME=root
     DB_PASSWORD=
     ```
     *(Ganti `<nama-database>` misalnya menjadi `db_pn_yogyakarta`, dan isi `DB_USERNAME` / `DB_PASSWORD` sesuai kredensial MySQL lokal Anda. Jika password mengandung spasi atau karakter khusus seperti `#`, apit nilainya dengan tanda kutip ganda `"..."`.)*
- **Verifikasi Keberhasilan:**
  Setelah menjalankan `php artisan config:clear`, uji koneksi database dengan:
  ```powershell
  cd C:\xampp\htdocs\pn-yogyakarta
  php artisan config:clear
  php artisan migrate:status
  ```
  Jika koneksi ke MySQL berhasil, `migrate:status` tidak menampilkan error `SQLSTATE[HY000] [2002]` atau `Access denied`.

### Langkah 2.3 — Menjalankan Migrasi & Seeder (Bedakan Database Kosong vs Database Berisi Data!)

> [!CAUTION]
> **PERINGATAN KERAS — PERLINDUNGAN DATA AKTIF:**
> - **JANGAN PERNAH** menjalankan `php artisan migrate:fresh`, `php artisan migrate:fresh --seed`, `php artisan migrate:refresh`, atau `php artisan db:wipe` pada database yang sudah berisi data pegawai, pengajuan, atau arsip surat aktif tanpa **backup penuh** dan **persetujuan eksplisit** pengelola data! Perintah tersebut **menghapus seluruh tabel dan seluruh data**.
> - **JANGAN** menjalankan `php artisan db:seed` secara membabi-buta pada database yang sudah berjalan, karena:
>   1. `RefGajiPnsSeeder` menjalankan `truncate()` pada tabel `ref_gaji_pns`.
>   2. `UserSeeder` memakai `updateOrCreate` dan akan **mereset password akun `admin` dan `operator`** kembali ke nilai bawaan di kode sumber (`database/seeders/UserSeeder.php`).

Pilih **hanya satu** skenario di bawah ini sesuai kondisi database Anda:

#### Skenario A — Database Baru / Kosong (Instalasi Pertama)
- **Perangkat:** PC Server.
- **Tujuan:** Membuat 18 file migrasi tabel Laravel + domain kepegawaian (`users`, `sessions`, `cache`, `pegawai`, `ref_gaji_pns`, `arsip_surat`, modul KPPI, dan modul Pensiun) serta mengisi data referensi awal (`UserSeeder`, `RefGajiPnsSeeder`, `PegawaiSeeder`, `KppiAturanSeeder`, `PensiunBupSeeder`).
- **Tindakan:**
  ```powershell
  cd C:\xampp\htdocs\pn-yogyakarta
  php artisan migrate
  php artisan db:seed
  ```
- **Perhatian data contoh:** Seeder project juga mengisi akun pengembangan serta data pegawai contoh. Pastikan data contoh tidak dipakai sebagai data operasional nyata. Sebelum dipakai kantor, pemilik data harus meninjau dan mengganti/menangani data contoh dengan prosedur yang disetujui; jangan mengisi data pribadi sebenarnya saat uji coba.
- **Verifikasi Keberhasilan:**
  Jalankan `php artisan migrate:status`. Seluruh 18 migrasi berstatus **`Ran`**. Di phpMyAdmin, tabel `users`, `pegawai`, `ref_gaji_pns` (272 baris), `ref_aturan_kppi` (17 baris), dan `ref_bup_pensiun` (9 baris) sudah terisi.

#### Skenario B — Database Sudah Berisi Data Aktif (Server Berjalan / Restore Dump Lengkap)
- **Perangkat:** PC Server.
- **Tujuan:** Memastikan skema tabel sinkron tanpa merusak data pegawai, arsip, maupun kata sandi pengguna yang sudah diubah.
- **Tindakan:**
  1. **Lakukan backup database lebih dulu** (lihat Langkah 10.1) sebelum menjalankan perintah apa pun.
  2. Periksa status migrasi:
     ```powershell
     cd C:\xampp\htdocs\pn-yogyakarta
     php artisan migrate:status
     ```
  3. Jika seluruh migrasi sudah berstatus `Ran`, **jangan jalankan perintah migrasi atau seeder apa pun**.
  4. Jika ada migrasi baru yang masih berstatus `Pending` (dan bukan database kosong), jalankan **hanya**:
     ```powershell
     php artisan migrate
     ```
     *(Jangan jalankan `php artisan db:seed`.)*
- **Verifikasi Keberhasilan:**
  Seluruh migrasi berstatus `Ran`, dan data pegawai/arsip/akun yang sudah ada tetap utuh.

#### Skenario C — Menggunakan File `database.sql` Lama di Root Proyek
- **Perangkat:** PC Server.
- **Catatan Penting:** Berdasarkan `docs/PENGGUNAAN.md`, file `database.sql` di root proyek adalah dump lama (berhenti pada migrasi `2026_09_25_000001`) dan **belum memiliki tabel/kolom modul KPPI maupun Pensiun**.
- **Tindakan:** Jika Anda terlanjur mengimpor `database.sql`, lanjutkan dengan migrasi tambahan dan seeder aturan saja (tanpa `UserSeeder`):
  ```powershell
  cd C:\xampp\htdocs\pn-yogyakarta
  php artisan migrate
  php artisan db:seed --class=KppiAturanSeeder
  php artisan db:seed --class=PensiunBupSeeder
  ```
- **Verifikasi Keberhasilan:**
  `php artisan migrate:status` menunjukkan semua 18 migrasi berstatus `Ran`, serta halaman `/kppi` dan `/pensiun` dapat dibuka tanpa error tabel tidak ditemukan.

---

## 3. Konfigurasi Apache untuk URL `http://localhost/sip-surat` (PC Server)

### Langkah 3.1 — Memeriksa `mod_rewrite` dan `mod_alias` di `httpd.conf`
- **Perangkat:** PC Server (`Administrator Windows` mungkin diperlukan jika folder `C:\xampp\apache\conf` terproteksi oleh sistem atau UAC; jika bukan Administrator, minta pemilik PC Server membuka/menyimpan file tersebut).
- **Tujuan:** Memastikan Apache dapat memetakan `/sip-surat` ke folder `public` dan memproses aturan routing Laravel di `public/.htaccess`.
- **Lokasi File / Menu:** `C:\xampp\apache\conf\httpd.conf`.
- **Tindakan:**
  1. Cadangkan `httpd.conf` terlebih dahulu, misalnya salin menjadi `httpd.conf.bak`.
  2. Buka `C:\xampp\apache\conf\httpd.conf` dengan Notepad.
  3. Cari baris berikut dan pastikan **tidak** diawali tanda pagar (`#`):
     ```apache
     LoadModule alias_module modules/mod_alias.so
     LoadModule rewrite_module modules/mod_rewrite.so
     ```
     *(Jika masih diawali `#`, hapus tanda `#` tersebut lalu simpan file.)*
- **Verifikasi Keberhasilan:**
  Akan diverifikasi bersama sintaks konfigurasi Apache pada Langkah 3.3 (`httpd.exe -t`).

### Langkah 3.2 — Menambahkan `Alias /sip-surat` ke Folder `public` Proyek
- **Perangkat:** PC Server (mungkin memerlukan hak `Administrator Windows` saat menyimpan file di `C:\xampp\apache\conf\...`).
- **Tujuan:** Mengarahkan URL `/sip-surat` langsung ke `C:/xampp/htdocs/pn-yogyakarta/public` — **BUKAN** ke root proyek `C:/xampp/htdocs/pn-yogyakarta` — agar file `.env`, `storage/app/private/`, dan kode sumber PHP tidak dapat diakses langsung dari browser.
- **Lokasi File / Menu:** `C:\xampp\apache\conf\extra\httpd-xampp.conf` (atau buat file baru `C:\xampp\apache\conf\extra\sip-surat.conf` lalu sertakan dengan baris `Include conf/extra/sip-surat.conf` di akhir `C:\xampp\apache\conf\httpd.conf`).
- **Tindakan:**
  1. Cadangkan file konfigurasi yang akan diedit (`httpd-xampp.conf` atau `httpd.conf`).
  2. Tambahkan blok konfigurasi berikut di bagian paling bawah `C:\xampp\apache\conf\extra\httpd-xampp.conf` (perhatikan penggunaan garis miring `/` pada path Apache di Windows):
     ```apache
     # Alias Aplikasi SIP-SURAT PN Yogyakarta (wajib mengarah ke folder public)
     Alias /sip-surat "C:/xampp/htdocs/pn-yogyakarta/public"

     <Directory "C:/xampp/htdocs/pn-yogyakarta/public">
         Options FollowSymLinks
         AllowOverride All
         Require all granted
     </Directory>

     <Location "/sip-surat/storage">
         Require all denied
     </Location>
     ```
  3. **Penjelasan parameter:**
     - `Alias /sip-surat ".../public"`: Membuat aplikasi diakses di `/sip-surat` (baik lewat `http://localhost/sip-surat` maupun `http://<IP-server>/sip-surat`).
     - `AllowOverride All`: Mengizinkan Apache membaca `public/.htaccess` yang menangani routing Laravel (`RewriteRule ^ index.php [L]`) serta `Options -MultiViews -Indexes`.
     - `Require all granted`: Mengizinkan akses HTTP baik dari PC Server maupun dari PC Klien di jaringan lokal (Apache 2.4 di XAMPP).
     - `<Location "/sip-surat/storage"> ... </Location>`: Menolak akses langsung ke URL berkas pada `public/storage`. Project ini menyimpan arsip di `storage/app/public` dan menyediakan unduhan melalui route/controller aplikasi; jangan membuka berkas arsip secara langsung tanpa autentikasi.
  4. Simpan file konfigurasi.

  > **Hal yang Perlu Diverifikasi terkait `public/.htaccess`:**
  > File `public/.htaccess` bawaan proyek ini sudah benar untuk Laravel (`RewriteEngine On`, `RewriteRule ^ index.php [L]`), dan tidak mencantumkan `RewriteBase`. Pada mayoritas instalasi XAMPP Apache 2.4 di Windows, `Alias /sip-surat` bekerja langsung dengan relative rule `index.php`. Namun jika setelah restart Apache URL utama `/sip-surat` terbuka tetapi sub-halaman seperti `/sip-surat/login` mengembalikan `404 Not Found` dari Apache (bukan halaman 404 Laravel), periksa `C:\xampp\apache\logs\error.log` untuk memastikan aturan `.htaccess` berjalan.

- **Verifikasi Keberhasilan:**
  Lanjutkan ke Langkah 3.3 untuk menguji sintaks dan merestart Apache.

### Langkah 3.3 — Menguji Sintaks Apache, Merestart Layanan, dan Mengecek Hasil
- **Perangkat:** PC Server (`Pengguna Biasa` untuk uji sintaks; `Administrator Windows` bila XAMPP berjalan sebagai Windows Service saat restart).
- **Tujuan:** Memastikan tidak ada kesalahan ketik pada konfigurasi Apache sebelum dan sesudah restart, lalu memastikan URL `http://localhost/sip-surat` melayani aplikasi dari folder `public`.
- **Lokasi File / Menu:** PowerShell dan **XAMPP Control Panel**.
- **Tindakan:**
  1. Uji sintaks konfigurasi Apache dari PowerShell:
     ```powershell
     C:\xampp\apache\bin\httpd.exe -t
     ```
     Pastikan keluar tulisan **`Syntax OK`**. Jika muncul error, perbaiki baris dan file yang ditunjukkan sebelum merestart Apache.
  2. Buka **XAMPP Control Panel**, klik **Stop** pada baris **Apache**, tunggu hingga label hijau hilang, lalu klik **Start** kembali.
  3. Buka browser di **PC Server**, lalu uji:
     - `http://localhost/sip-surat/up` (endpoint health check Laravel di `bootstrap/app.php`)
     - `http://localhost/sip-surat`
- **Verifikasi Keberhasilan:**
  - `httpd.exe -t` menampilkan `Syntax OK`.
  - Apache di XAMPP Control Panel berstatus hijau (`Running`).
  - `http://localhost/sip-surat/up` menampilkan halaman health check Laravel dengan status **200**.
  - `http://localhost/sip-surat` mengarahkan ke halaman login (`http://localhost/sip-surat/login`) dengan logo PN Yogyakarta tampil normal.
  - Uji keamanan cepat: membuka `http://localhost/sip-surat/.env` di browser harus menghasilkan **403/404** (tidak boleh menampilkan isi `.env`).

---

## 4. Pengaturan Laravel untuk Penggunaan Operasional Internal (PC Server)

### Langkah 4.1 — Menyesuaikan Parameter Operasional pada `.env`
- **Perangkat:** PC Server (`Pengguna Biasa`).
- **Tujuan:** Mengatur mode aplikasi, debugging, URL dasar, sesi, dan log agar aman dan stabil saat dipakai bersama di jaringan lokal kantor.
- **Lokasi File / Menu:** `C:\xampp\htdocs\pn-yogyakarta\.env`.
- **Tindakan:**
  Periksa dan sesuaikan baris-baris berikut di `.env`:

  ```env
  APP_NAME="SIP-SURAT PN Yogyakarta"
  APP_ENV=production
  APP_DEBUG=false
  APP_URL=http://<IP-server>/sip-surat

  APP_LOCALE=id
  APP_FALLBACK_LOCALE=id

  LOG_CHANNEL=stack
  LOG_STACK=daily
  LOG_DAILY_DAYS=14
  LOG_LEVEL=warning

  SESSION_DRIVER=database
  SESSION_LIFETIME=120
  SESSION_ENCRYPT=false
  SESSION_PATH=/
  SESSION_DOMAIN=null
  ```

  Penjelasan tiap pengaturan (mengacu pada `config/app.php`, `config/session.php`, `config/logging.php`, dan `docs/MAINTENANCE.md`):
  - **`APP_ENV=production` & `APP_DEBUG=false`**: Wajib untuk operasional kantor. Saat `APP_DEBUG=true`, error aplikasi menampilkan stack trace lengkap termasuk informasi konfigurasi server kepada siapa saja di jaringan. Dengan `false`, pengguna hanya melihat pesan error umum, sedangkan rincian dicatat di `storage/logs/`.
  - **`APP_URL=http://<IP-server>/sip-surat`**: Mengatur URL dasar yang dipakai antara lain oleh perintah Artisan dan konfigurasi disk `public` di `config/filesystems.php`. Ganti `<IP-server>` dengan IPv4 yang ditemukan pada Langkah 5 (contoh `APP_URL=http://192.168.1.20/sip-surat`). PC Server tetap dapat membuka `http://localhost/sip-surat`; `APP_URL` tidak mengubah URL tersebut. Jika alamat DHCP server berubah, perbarui `APP_URL` dan bersihkan cache konfigurasi seperti pada Langkah 4.3. URL yang dibuat saat ada permintaan browser biasanya menggunakan host permintaan yang sedang diakses, tetapi URL yang dibuat dari CLI/background dapat menggunakan `APP_URL`.
  - **`SESSION_DRIVER=database`**: Sesuai default `.env.example` dan `config/session.php`. Memastikan tabel `sessions` di MySQL menyimpan sesi login seluruh PC Klien.
  - **`SESSION_DOMAIN=null` dan jangan aktifkan `SESSION_SECURE_COOKIE=true`**: Karena akses LAN XAMPP menggunakan `http://` (bukan `https://`) dan diakses melalui alamat IP yang berbeda dengan `localhost`, jangan mengisi `SESSION_DOMAIN=localhost` dan jangan menyetel `SESSION_SECURE_COOKIE=true`. Jika salah satu disetel demikian, cookie sesi/CSRF akan ditolak browser klien sehingga login gagal atau muncul error `419 Page Expired`.
  - **`LOG_STACK=daily`**: Disarankan sesuai `docs/MAINTENANCE.md` agar log harian diputar otomatis (retensi `14` hari) dan file `laravel.log` tidak membengkak tanpa batas.
- **Verifikasi Keberhasilan:**
  Setelah menjalankan `php artisan config:clear` (Langkah 4.3), periksa konfigurasi non-rahasia melalui:
  ```powershell
  cd C:\xampp\htdocs\pn-yogyakarta
  php artisan config:show app.env
  php artisan config:show app.debug
  php artisan config:show app.url
  php artisan config:show session.driver
  php artisan config:show session.domain
  ```
  Pastikan `app.env` bernilai `production`, `app.debug` bernilai `false`, `app.url` bernilai `http://<IP-server>/sip-surat` (sesuai IPv4 pada `.env`), `session.driver` bernilai `database`, dan `session.domain` bernilai `null`.

### Langkah 4.2 — Memahami `APP_KEY` (Instalasi Baru vs Instalasi Berjalan)
- **Perangkat:** PC Server (`Pengguna Biasa`).
- **Tujuan:** Memastikan kunci enkripsi Laravel terisi tanpa merusak sesi atau data terenkripsi pada instalasi yang sudah berjalan.
- **Lokasi File / Menu:** Baris `APP_KEY=` di `C:\xampp\htdocs\pn-yogyakarta\.env`.
- **Tindakan:**
  - **Jika `APP_KEY=` masih kosong** (instalasi baru):
    ```powershell
    cd C:\xampp\htdocs\pn-yogyakarta
    php artisan key:generate
    ```
  - **Jika `APP_KEY=` sudah terisi (`base64:...`)** pada instalasi yang sudah dipakai: **JANGAN jalankan `php artisan key:generate`**.

  > [!WARNING]
  > **Dampak Mengganti `APP_KEY` pada Instalasi yang Sudah Berjalan:**
  > 1. Seluruh sesi login pengguna yang sedang aktif menjadi tidak valid (semua pengguna terpaksa login ulang).
  > 2. Cookie *Ingat Saya* (*remember me*) yang tersimpan di browser klien berhenti berlaku.
  > 3. Seluruh data yang sebelumnya dienkripsi menggunakan `Crypt` / kunci Laravel tidak lagi dapat didekripsi dengan kunci baru (kecuali kunci lama dicatat sementara di `APP_PREVIOUS_KEYS` sesuai `config/app.php`).
- **Verifikasi Keberhasilan:**
  Periksa apakah `APP_KEY` sudah terisi tanpa mencetak nilainya ke layar:
  ```powershell
  cd C:\xampp\htdocs\pn-yogyakarta
  (Get-Content .env | Select-String '^APP_KEY=base64:').Count -eq 1
  ```
  Hasil `True` menandakan kunci enkripsi sudah terpasang valid.

### Langkah 4.3 — Memeriksa Kebersihan Cache Konfigurasi
- **Perangkat:** PC Server (`Pengguna Biasa`).
- **Tujuan:** Memastikan Laravel membaca nilai terbaru dari `.env`.
- **Lokasi File / Menu:** PowerShell di `C:\xampp\htdocs\pn-yogyakarta`.
- **Tindakan:**
  Setiap selesai mengubah `.env`, bersihkan seluruh cache Laravel:
  ```powershell
  cd C:\xampp\htdocs\pn-yogyakarta
  php artisan optimize:clear
  ```
  *(Opsional untuk performa setelah semua pengaturan final dan teruji: Anda dapat menjalankan `php artisan config:cache`, `php artisan route:cache`, dan `php artisan view:cache`. **Ingat:** apabila Anda pernah menjalankan `config:cache`, setiap perubahan `.env` di kemudian hari **tidak akan terbaca** sebelum Anda menjalankan `php artisan config:clear`.)*
- **Verifikasi Keberhasilan:**
  `php artisan optimize:clear` selesai dengan status `DONE` pada seluruh kategori (`config`, `cache`, `compiled`, `events`, `routes`, `views`).

### Langkah 4.4 — Memeriksa Direktori Storage & Apakah `php artisan storage:link` Diperlukan
- **Perangkat:** PC Server (`Pengguna Biasa`).
- **Tujuan:** Memastikan seluruh folder penyimpanan dapat ditulis oleh PHP/Apache dan memahami status `public/storage`.
- **Lokasi File / Menu:** Folder `C:\xampp\htdocs\pn-yogyakarta\storage\` dan `C:\xampp\htdocs\pn-yogyakarta\public\`.
- **Tindakan:**
  1. Periksa keberadaan direktori storage dan `public\storage` lewat PowerShell:
     ```powershell
     cd C:\xampp\htdocs\pn-yogyakarta
     Test-Path storage\app\private
     Test-Path storage\app\public
     Test-Path storage\logs
     Test-Path bootstrap\cache
     Test-Path public\storage
     ```
  2. **Apakah `php artisan storage:link` diperlukan?**
     **Tidak diperlukan untuk alur aplikasi yang diperiksa.** Berdasarkan implementasi `ArsipSuratController`, `KppiController`, dan `PensiunController`:
     - Dokumen surat keluar (`storage/app/public/surat_kgb/`, `surat_tugas/`, `surat_kppi/`, `surat_pensiun/`) diunduh melalui controller Laravel memakai `storage_path('app/public/...')` setelah verifikasi login (`middleware('auth')`).
     - Dokumen unggahan KPPI & Pensiun (`storage/app/private/kppi/` dan `pensiun/`) dibaca melalui `Storage::disk('local')` dengan proteksi Policy.
     - Tidak ada template Blade yang perlu mengakses URL `/storage/...`.
     - Pada workspace yang diperiksa, `public\storage` adalah junction ke `storage\app\public`. Keadaan instalasi Anda mungkin berbeda; periksa dengan:
       ```powershell
       Get-Item public\storage | Format-List Name, LinkType, Target
       ```
     - Karena konfigurasi Apache mengizinkan `FollowSymLinks`, junction tersebut dapat membuat arsip bisa diakses langsung melalui URL `/sip-surat/storage/...` jika tidak diblokir. Pertahankan aturan `<Location "/sip-surat/storage"> Require all denied </Location>` pada Langkah 3.2. Jangan menghapus `storage\app\public` atau berkas di dalamnya; unduhan melalui route aplikasi tetap berjalan.
- **Verifikasi Keberhasilan:**
  Folder `storage\app\private`, `storage\app\public`, `storage\logs`, dan `bootstrap\cache` seluruhnya ada dan dapat ditulis oleh aplikasi.

---

## 5. Mengetahui IP Lokal PC Server dengan `ipconfig` (PC Server)

### Langkah 5.1 — Menemukan Alamat IPv4 Wi-Fi/LAN Kantor
- **Perangkat:** PC Server (`Pengguna Biasa`).
- **Tujuan:** Mendapatkan alamat IPv4 lokal PC Server pada jaringan Wi-Fi/LAN kantor yang akan digunakan oleh PC Klien.
- **Lokasi File / Menu:** PowerShell atau Command Prompt di PC Server.
- **Tindakan:**
  Jalankan perintah:
  ```powershell
  ipconfig
  ```
  Pada hasil yang tampil, perhatikan bagian adapter jaringan yang aktif tersambung ke jaringan kantor:
  - Jika PC Server tersambung memakai Wi-Fi, cari bagian **`Wireless LAN adapter Wi-Fi:`**.
  - Jika PC Server tersambung memakai kabel LAN ke router/switch yang sama dengan Wi-Fi kantor, cari bagian **`Ethernet adapter Ethernet:`**.

  Contoh cuplikan keluaran yang benar:
  ```text
  Wireless LAN adapter Wi-Fi:

     Connection-specific DNS Suffix  . :
     Link-local IPv6 Address . . . . . : fe80::...
     IPv4 Address. . . . . . . . . . . : 192.168.1.20
     Subnet Mask . . . . . . . . . . . : 255.255.255.0
     Default Gateway . . . . . . . . . : 192.168.1.1
  ```

  **Cara Memilih IPv4 yang Benar (dan Menghindari Kesalahan Umum):**
  - Gunakan angka pada **`IPv4 Address`** (contoh di atas: `192.168.1.20`).
  - **Abaikan** adapter yang bertuliskan `Media disconnected`.
  - **Abaikan** adapter virtual seperti `vEthernet (WSL)`, `vEthernet (Default Switch)`, `VMware Network Adapter`, `VirtualBox Host-Only Network`, atau adapter VPN.
  - **Abaikan** alamat `169.254.x.x` (APIPA) — itu menandakan PC Server gagal mendapatkan IP dari router/Wi-Fi kantor.
  - Pastikan ada nilai pada **`Default Gateway`** (misalnya `192.168.1.1` atau `192.168.0.1` atau `10.x.x.x`).

- **Verifikasi Keberhasilan:**
  Anda memperoleh satu alamat IPv4 yang valid (misalnya `192.168.1.20`) dan di PC Server sendiri halaman `http://192.168.1.20/sip-surat` dapat dibuka.

### Langkah 5.2 — Mengecek Ulang IP Jika Suatu Hari Berubah
- **Perangkat:** PC Server (`Pengguna Biasa`).
- **Tujuan:** Memperbarui referensi `<IP-server>` bagi PC Klien apabila alamat IPv4 PC Server berubah akibat mekanisme DHCP Wi-Fi kantor.
- **Lokasi File / Menu:** PowerShell atau Command Prompt di PC Server, serta bookmark browser di PC Klien.
- **Tindakan:**
  Karena kita **tidak** mengubah konfigurasi router dan **tidak** mendaftarkan DNS, alamat IPv4 PC Server diberikan otomatis oleh DHCP router Wi-Fi kantor dan dapat berubah sewaktu-waktu (misalnya setelah PC Server restart, mati listrik, atau putus-sambung Wi-Fi terlalu lama). Saat PC Klien tiba-tiba tidak bisa membuka aplikasi:
  1. Di **PC Server**, buka PowerShell dan jalankan kembali `ipconfig`.
  2. Bandingkan `IPv4 Address` saat ini dengan URL yang dipakai PC Klien.
  3. Jika berubah (misalnya dari `192.168.1.20` menjadi `192.168.1.35`), sampaikan URL baru `http://192.168.1.35/sip-surat` kepada pengguna **PC Klien** untuk diperbarui di bookmark browser.
- **Verifikasi Keberhasilan:**
  `Test-NetConnection -ComputerName <IP-server-baru> -Port 80` dari PC Klien menampilkan `TcpTestSucceeded : True`, dan halaman login terbuka di `http://<IP-server-baru>/sip-surat`.

> [!NOTE]
> **Tentang Pengaturan IP Statis Manual di Windows:**
> Panduan ini **tidak mensyaratkan** IP statis. Anda tetap dapat berjalan penuh dengan IP DHCP dari Wi-Fi kantor. Mengatur IP statis manual langsung di Windows **tanpa** koordinasi dengan router/admin jaringan memiliki risiko:
> - **Bentrok IP (*IP Conflict*):** Router dapat memberikan IP yang sama kepada laptop/HP lain di kantor, sehingga koneksi kedua perangkat terputus-putus.
> - **Salah Subnet/Gateway/DNS:** Dapat memutus akses internet PC Server (yang juga dibutuhkan untuk memuat CDN UI).
> - **Tidak Portabel:** Jika PC Server pindah ke jaringan Wi-Fi lain, koneksi jaringan akan gagal sampai pengaturan dikembalikan ke otomatis (DHCP).
> Karena itu, dalam panduan tanpa admin jaringan ini, tetap gunakan DHCP otomatis dan cukup cek ulang lewat `ipconfig` bila IP berubah.

---

## 6. Mengizinkan Apache di Windows Firewall & Uji Koneksi Klien

> [!IMPORTANT]
> **Pemisahan Hak Akses Windows:**
> - **Membutuhkan Hak Administrator Windows:** Mengubah profil jaringan Wi-Fi ke **Private** dan menambahkan/mengubah aturan *Inbound Rule* di Windows Defender Firewall. Jika Anda bukan Administrator di PC Server, **jangan mematikan firewall**; mintalah pemilik/akun Administrator PC Server menyetujui prompt UAC (*User Account Control*) saat langkah ini dilakukan. **Admin jaringan kantor tidak diperlukan.**
> - **Dapat Dilakukan Pengguna Biasa:** Melihat status profil jaringan saat ini, mengecek apakah koneksi terblokir, dan menguji koneksi dari PC Klien.

### Langkah 6.1 — Memeriksa dan Mengatur Profil Jaringan Wi-Fi ke `Private` (PC Server)
- **Perangkat:** PC Server (`Pengguna Biasa` untuk mengecek; `Administrator Windows` untuk mengubah).
- **Tujuan:** Memastikan Windows menganggap jaringan Wi-Fi kantor sebagai jaringan **Private** (terpercaya internal), sehingga aturan firewall Apache hanya dibuka untuk jaringan kantor—**bukan** untuk jaringan *Public* (hotspot kafe/bandara).
- **Lokasi File / Menu:** PowerShell atau **Settings → Network & internet → Wi-Fi → (Nama Wi-Fi Kantor)**.
- **Tindakan:**
  1. Cek profil jaringan saat ini (bisa oleh pengguna biasa):
     ```powershell
     Get-NetConnectionProfile
     ```
     Periksa baris `NetworkCategory` pada adapter Wi-Fi/Ethernet yang aktif.
     Jika nilainya `DomainAuthenticated`, jangan mencoba mengubahnya ke `Private`; itu adalah profil jaringan domain yang dikelola kebijakan Windows. Minta pemilik PC Server memeriksa apakah aturan firewall Apache yang sesuai sudah diizinkan. Jangan mencoba melewati kebijakan kantor.
  2. Jika masih tertulis **`Public`**, ubah ke **`Private`**:
     - **Via GUI Windows:** Buka **Settings** → **Network & internet** → **Wi-Fi** → klik nama Wi-Fi kantor yang tersambung → pada bagian **Network profile type**, pilih **Private network**.
     - **Atau via PowerShell (Run as administrator):**
       ```powershell
       Set-NetConnectionProfile -InterfaceAlias "Wi-Fi" -NetworkCategory Private
       ```
       *(Ganti `"Wi-Fi"` sesuai nilai `InterfaceAlias` dari hasil `Get-NetConnectionProfile`, misalnya `"Ethernet"` bila pakai kabel LAN.)*
- **Verifikasi Keberhasilan:**
  Jalankan `Get-NetConnectionProfile` dan pastikan profil Wi-Fi kantor adalah **`Private`** (atau `DomainAuthenticated` jika memang dikelola domain dan aturan yang sesuai telah disetujui).

### Langkah 6.2 — Mengizinkan Apache (`httpd.exe`) di Windows Defender Firewall (PC Server)
- **Perangkat:** PC Server (`Administrator Windows` untuk membuat/mengubah aturan firewall).
- **Tujuan:** Membuka akses masuk ke web server Apache XAMPP dari PC Klien di Wi-Fi kantor **tanpa mematikan Windows Firewall** dan tanpa membuka port MySQL (`3306`).
- **Lokasi File / Menu:** **Windows Defender Firewall with Advanced Security** (`wf.msc`) atau PowerShell (*Run as administrator*).
- **Tindakan (Pilih GUI atau PowerShell):**
  - **Cara 1 — Via GUI (`wf.msc`):**
    1. Tekan `Win + R`, ketik `wf.msc`, tekan `Enter` (setujui prompt UAC Administrator jika diminta).
    2. Klik **Inbound Rules** di panel kiri.
    3. Periksa terlebih dahulu apakah sudah ada aturan bernama `Apache HTTP Server` yang berikon merah (*Block*). Jika ada aturan *Block* untuk `C:\xampp\apache\bin\httpd.exe`, klik kanan → **Disable Rule** atau hapus aturan block tersebut (hal ini sering terjadi bila dialog awal Windows Firewall saat menjalankan XAMPP terlanjur diklik *Cancel*).
    4. Di panel kanan, klik **New Rule...**:
       - **Rule Type:** pilih **Program** → *Next*.
       - **Program:** pilih **This program path**, isi `C:\xampp\apache\bin\httpd.exe` → *Next*.
       - **Action:** pilih **Allow the connection** → *Next*.
       - **Profile:** centang **hanya profil jaringan yang sedang dipakai**. Untuk `Private`, pilih `Private`. Jika hasil pemeriksaan menunjukkan `DomainAuthenticated`, jangan mengubah profil; pilih `Domain` hanya jika pemilik PC Server dan kebijakan kantor mengizinkan. **Jangan centang `Public`.** Bila tidak yakin, jangan lanjutkan dan minta pemilik PC memeriksa aturan.
       - **Name:** isi `XAMPP Apache HTTP (LAN Kantor Private)` → *Finish*.
  - **Cara 2 — Via PowerShell (Run as administrator):**
    ```powershell
    # 1. Periksa apakah sudah ada rule untuk httpd.exe
    Get-NetFirewallApplicationFilter -Program "C:\xampp\apache\bin\httpd.exe" -ErrorAction SilentlyContinue | Get-NetFirewallRule

    # 2. Buat rule baru untuk profil jaringan yang disetujui (contoh: Private)
    New-NetFirewallRule `
      -DisplayName "XAMPP Apache HTTP (LAN Kantor Private)" `
      -Direction Inbound `
      -Program "C:\xampp\apache\bin\httpd.exe" `
      -Protocol TCP `
      -LocalPort 80 `
      -Profile Private `
      -Action Allow
    ```
    *(Jika Apache tidak berada di `C:\xampp`, sesuaikan path `httpd.exe` dengan lokasi instalasi XAMPP Anda. Jika profilnya `DomainAuthenticated`, jangan jalankan contoh ini apa adanya: ganti `-Profile Private` menjadi `-Profile Domain` hanya bila aturan tersebut disetujui pemilik PC dan kebijakan kantor.)*

- **Verifikasi Keberhasilan (dapat dicek oleh pengguna biasa):**
  ```powershell
  Get-NetFirewallRule -DisplayName "XAMPP Apache HTTP (LAN Kantor Private)" | Format-Table DisplayName, Enabled, Action, Profile
  ```
  Pastikan `Enabled = True`, `Action = Allow`, dan `Profile` cocok dengan profil yang dipakai (`Private`, atau `Domain` jika disetujui). Jangan membuat aturan untuk `Public`.

### Langkah 6.3 — Menguji Koneksi dari PC Klien
- **Perangkat:** **PC Klien** (`Pengguna Biasa` / tidak butuh hak Administrator).
- **Tujuan:** Memastikan PC Klien dapat menjangkau port `80` pada `<IP-server>` melalui jaringan Wi-Fi kantor.
- **Lokasi File / Menu:** PowerShell dan Browser di **PC Klien**.
- **Tindakan:**
  1. Pastikan PC Klien tersambung ke **SSID Wi-Fi kantor yang sama** dengan PC Server (bukan jaringan *Guest Wi-Fi* yang biasanya mengisolasi antarklien). Bila jaringan menerapkan isolasi antarperangkat atau kebijakan firewall kantor melarang koneksi, pengguna tidak dapat memperbaikinya hanya dari project/XAMPP; hentikan di sini dan minta pemilik jaringan menjelaskan kebijakan yang berlaku.
  2. Buka PowerShell di PC Klien dan jalankan:
     ```powershell
     Test-NetConnection -ComputerName <IP-server> -Port 80
     ```
     Contoh: `Test-NetConnection -ComputerName 192.168.1.20 -Port 80`.
  3. Uji HTTP langsung dari PowerShell PC Klien:
     ```powershell
     Invoke-WebRequest -Uri http://<IP-server>/sip-surat/up -UseBasicParsing
     ```
  4. Buka browser di PC Klien dan akses `http://<IP-server>/sip-surat`.
- **Verifikasi Keberhasilan:**
  - `Test-NetConnection` menampilkan **`TcpTestSucceeded : True`**.
  - `Invoke-WebRequest` mengembalikan **`StatusCode : 200`**.
  - Browser di PC Klien menampilkan halaman Login SIP-SURAT PN Yogyakarta.

---

## 7. Ringkasan URL Akses & Alternatif Nama Komputer

### Langkah 7.1 — Menentukan dan Membagikan URL Akses Resmi ke Pengguna
- **Perangkat:** PC Server (`Pengguna Biasa`) untuk mencatat URL dan nama komputer; PC Klien (`Pengguna Biasa`) untuk mengakses aplikasi.
- **Tujuan:** Memastikan setiap pengguna memakai URL yang benar sesuai perangkatnya dan memahami alternatif opsional tanpa bergantung pada DNS.
- **Lokasi File / Menu:** Address bar / Bookmark browser di PC Server dan PC Klien, serta PowerShell di PC Server (`hostname`).
- **Tindakan:**
  Bagikan URL akses berikut kepada tim kantor sesuai perangkat yang dipakai:

  | Lokasi Pengguna | URL Utama (Wajib Dipakai) | Keterangan |
  | --- | --- | --- |
  | **Di PC Server** | `http://localhost/sip-surat` | Hanya berlaku di PC Server. |
  | **Di PC Klien (Wi-Fi Kantor)** | `http://<IP-server>/sip-surat` | Contoh: `http://192.168.1.20/sip-surat`. Jangan gunakan `localhost` di PC Klien karena `localhost` menunjuk ke PC Klien itu sendiri. |

  - **Perubahan IP Server:** Karena IP diberikan oleh DHCP Wi-Fi kantor, jika PC Server restart atau tersambung ulang dan IP berubah, periksa ulang via `ipconfig` di PC Server lalu perbarui `<IP-server>` pada URL di browser PC Klien.
  - **Alternatif Opsional — Nama Komputer Windows:**
    Anda *dapat mencoba* mengakses lewat nama komputer Windows PC Server tanpa DNS (menggunakan NetBIOS/mDNS lokal Windows). Cek nama komputer di PC Server dengan perintah PowerShell:
    ```powershell
    hostname
    ```
    Misalnya hasilnya `PC-KEPEGAWAIAN`, maka di PC Klien coba buka `http://PC-KEPEGAWAIAN/sip-surat` atau `http://PC-KEPEGAWAIAN.local/sip-surat`.
    > **Tegaskan kepada operator:** Cara ini **opsional dan tidak dijamin berhasil** karena bergantung pada pengaturan *Network Discovery* Windows, dukungan mDNS/NetBIOS, serta kebijakan isolasi jaringan kantor. **Alamat IPv4 (`http://<IP-server>/sip-surat`) tetap merupakan cara utama** yang tidak memerlukan DNS.
- **Verifikasi Keberhasilan:**
  Halaman login SIP-SURAT tampil saat diakses dari PC Server melalui `http://localhost/sip-surat` dan dari PC Klien melalui `http://<IP-server>/sip-surat`.

---

## 8. Pengujian Operasional Lengkap & Pemeriksaan Log

Lakukan pengujian berurutan berikut **dari PC Klien** (`http://<IP-server>/sip-surat`) maupun dari PC Server (`http://localhost/sip-surat`).

### Langkah 8.1 — Uji Login & Halaman Utama
- **Perangkat:** PC Klien (`Pengguna Biasa`).
- **Tujuan:** Memastikan autentikasi sesi, proteksi CSRF, tampilan CSS lokal, pustaka CDN, dan Dashboard berfungsi normal dari PC Klien.
- **Lokasi File / Menu:** Browser PC Klien → `http://<IP-server>/sip-surat/login` dan `http://<IP-server>/sip-surat/dashboard`.
- **Tindakan:**
  1. Buka `http://<IP-server>/sip-surat` → pastikan diarahkan ke `/sip-surat/login`.
  2. Login menggunakan akun yang tersedia (catatan: kolom login pada `resources/views/auth/login.blade.php` terisi default `admin`; pastikan Anda sudah mengganti password bawaan sesuai Bagian 10).
  3. Periksa halaman **Dashboard** (`/sip-surat/dashboard`).
- **Verifikasi Keberhasilan:**
  - Login berhasil masuk ke Dashboard tanpa error `419 Page Expired` atau kembali ke halaman login.
  - Logo PN Yogyakarta (`pn.png`), warna/tata letak CSS, tabel, dan notifikasi SweetAlert2 tampil rapi (menandakan CSS lokal dan CDN termuat).
  - Statistik pegawai, arsip surat, dan daftar KGB tampil tanpa error.

### Langkah 8.2 — Uji Pembuatan Dokumen, Pengajuan, & Pencatatan Arsip
- **Perangkat:** PC Klien (`Pengguna Biasa`).
- **Tujuan:** Memastikan fitur pembuatan surat PDF/DOCX, pengarsipan otomatis ke database serta `storage/app/public/`, dan unggahan dokumen privat ke `storage/app/private/` berjalan baik dari jaringan LAN.
- **Lokasi File / Menu:** Browser PC Klien → menu **Surat Tugas** (`/sip-surat/surat/tugas`), **Arsip Surat** (`/sip-surat/arsip`), **Surat KGB** (`/sip-surat/surat/kgb`), serta opsional **KPPI** (`/sip-surat/kppi/create`) atau **Pensiun** (`/sip-surat/pensiun/create`).
- **Tindakan:**
  > Jalankan pengujian perubahan data hanya pada database uji atau dengan persetujuan pemilik data. Gunakan data pegawai uji, bukan data pribadi nyata, dan buat backup sebelum menghapus arsip atau pengajuan.
  1. Uji buat **Surat Tugas** (`/sip-surat/surat/tugas`): pilih minimal 1 pegawai, isi nomor surat uji (mis. `UJI-001`), maksud tugas, lalu klik **Terbitkan & Unduh PDF** dan **Unduh DOCX (Word)**.
  2. Buka menu **Arsip Surat** (`/sip-surat/arsip`) dan pastikan dokumen uji baru muncul di daftar. *(Jika data uji tidak ingin disimpan, Anda dapat menghapusnya lewat tombol hapus di `/arsip` setelah selesai uji unduh.)*
  3. *(Opsional jika menggunakan modul KPPI/Pensiun)* Buka `/sip-surat/kppi/create` atau `/sip-surat/pensiun/create`, simpan draft uji, lalu unggah 1 berkas PDF valid (`<= 2 MB`), kemudian coba tombol **Preview** dan **Download**.
  4. **Verifikasi Form Surat KGB (`/sip-surat/surat/kgb`):**
     Saat Anda memilih pegawai di dropdown Select2 pada `/sip-surat/surat/kgb`, pastikan data pangkat/golongan dan proyeksi gaji otomatis terisi tanpa error (endpoint detail pegawai sudah memakai named route `pegawai.api.detail`).
- **Verifikasi Keberhasilan:**
  - PDF dan DOCX Surat Tugas berhasil terunduh.
  - Catatan surat muncul di `/arsip`.
  - Unggahan PDF KPPI/Pensiun (jika diuji) tersimpan dan dapat dipratinjau.

### Langkah 8.3 — Uji Unduh File dari Arsip Surat
- **Perangkat:** PC Klien (`Pengguna Biasa`).
- **Tujuan:** Memastikan berkas PDF dan DOCX arsip di server dapat dibaca dan diunduh utuh oleh PC Klien melalui controller `ArsipSuratController`.
- **Lokasi File / Menu:** Browser PC Klien → `http://<IP-server>/sip-surat/arsip`.
- **Tindakan:**
  1. Buka `/sip-surat/arsip`.
  2. Klik tombol unduh **PDF** dan tombol unduh **DOCX** pada salah satu arsip.
- **Verifikasi Keberhasilan:**
  - Browser mengunduh file PDF dan DOCX dengan ukuran `> 0 KB`.
  - File PDF dapat dibuka di browser/PDF reader dan menampilkan kop surat (`KOPSURAT.jpg`) dengan benar.
  - File DOCX dapat dibuka di Microsoft Word tanpa pesan file rusak (*corrupt*).

### Langkah 8.4 — Cara Memeriksa Log Laravel dan Log Apache
- **Perangkat:** PC Server (`Pengguna Biasa`).
- **Tujuan:** Memastikan tidak ada error tersembunyi dan mengetahui tempat memeriksa saat terjadi gangguan.
- **Lokasi File / Menu:**
  - Log Laravel: `C:\xampp\htdocs\pn-yogyakarta\storage\logs\laravel.log` (atau `laravel-YYYY-MM-DD.log` jika memakai `LOG_STACK=daily`).
  - Log Error Apache: `C:\xampp\apache\logs\error.log` (atau tombol **Logs → Apache (error.log)** di XAMPP Control Panel).
  - Log Akses Apache: `C:\xampp\apache\logs\access.log`.
- **Tindakan (PowerShell di PC Server):**
  ```powershell
  # Melihat 50 baris terakhir log Laravel
  Get-ChildItem C:\xampp\htdocs\pn-yogyakarta\storage\logs\*.log | Sort-Object LastWriteTime -Descending | Select-Object -First 1 | Get-Content -Tail 50

  # Melihat 50 baris terakhir error log Apache
  Get-Content C:\xampp\apache\logs\error.log -Tail 50
  ```
- **Verifikasi Keberhasilan:**
  Tidak ada pesan `[error]` / `Exception` baru saat halaman-halaman uji diakses.

---

## 9. Panduan Troubleshooting

| Gejala / Error | Kemungkinan Penyebab | Langkah Pemeriksaan & Perbaikan (Lokasi) |
| --- | --- | --- |
| **403 Forbidden** | 1. Blok `<Directory "C:/xampp/htdocs/pn-yogyakarta/public">` tidak memiliki `Require all granted` atau salah path.<br>2. `Alias` salah mengarah atau ada pembatasan folder.<br>3. *Di dalam aplikasi:* akun ber-role `pegawai` membuka antrean approval / pengajuan milik orang lain (`PengajuanKppiPolicy` / `PengajuanPensiunPolicy`). | Periksa konfigurasi di `C:\xampp\apache\conf\extra\httpd-xampp.conf` (Langkah 3.2), uji `httpd.exe -t`, restart Apache. Untuk akses modul KPPI/Pensiun, periksa role user di tabel `users`. |
| **404 Not Found** | 1. URL salah (mis. lupa `/sip-surat` di akhir alamat).<br>2. `AllowOverride All` belum dipasang sehingga `public/.htaccess` diabaikan.<br>3. `mod_rewrite` belum aktif di `httpd.conf`. | Pastikan URL berformat `http://<IP-server>/sip-surat`. Aktifkan `mod_rewrite` dan `AllowOverride All`, lalu restart Apache. Periksa `C:\xampp\apache\logs\error.log`. |
| **500 Internal Server Error** | 1. `APP_KEY` di `.env` kosong.<br>2. Nilai di `.env` mengandung spasi/simbol tanpa tanda kutip `"..."`.<br>3. Ekstensi PHP (`pdo_mysql`, `xml`, `dom`, `zip`, `gd`, `mbstring`, `fileinfo`) belum aktif.<br>4. Tabel database belum dimigrasi.<br>5. `public/assets/images/KOPSURAT.jpg` hilang/rusak.<br>6. Kesalahan sintaks pada `.htaccess` atau folder `storage/` tidak bisa ditulis. | Cek `storage\logs\*.log` dan `C:\xampp\apache\logs\error.log`. Jalankan `php artisan config:clear`. Pastikan `KOPSURAT.jpg` ada dan `php -m` lengkap. |
| **CSS / JS / Gambar Tidak Muncul (Tampilan Berantakan)** | 1. PC Klien tidak memiliki akses internet ke `cdn.jsdelivr.net` atau `cdn.datatables.net` (dipakai oleh `layouts/app.blade.php`).<br>2. `Alias` mengarah ke root project, bukan ke folder `public`.<br>3. File di `public/css/` atau `public/assets/images/pn.png` tidak terbaca. | Tekan `F12` di browser PC Klien → buka tab **Network** & **Console**, lalu refresh. Jika request ke `cdn.jsdelivr.net` gagal, periksa internet/proxy di PC Klien. Pastikan `Alias /sip-surat` mengarah ke `.../public`. |
| **Koneksi Timeout / *This site can't be reached* (di PC Klien)** | 1. PC Klien memakai `localhost` bukan `<IP-server>`.<br>2. Apache di PC Server mati.<br>3. Windows Firewall PC Server memblokir port 80 atau Wi-Fi PC Server masih berprofil `Public`.<br>4. PC Klien beda Wi-Fi atau tersambung ke *Guest Wi-Fi* (*Client/AP Isolation* aktif).<br>5. IP PC Server berubah karena DHCP. | Di PC Server jalankan `ipconfig` dan `Get-NetConnectionProfile`. Pastikan Apache hijau & aturan Firewall untuk profil yang sedang dipakai aktif (Langkah 6). Di PC Klien jalankan `Test-NetConnection -ComputerName <IP-server> -Port 80`. |
| **Database Gagal Tersambung (`SQLSTATE[HY000] [2002]` / `Access denied`)** | 1. MySQL di XAMPP belum di-Start.<br>2. `.env` masih memakai `DB_CONNECTION=sqlite` bawaan `.env.example`.<br>3. Nama database, username, atau password di `.env` salah.<br>4. Cache config masih menyimpan setting lama (`config:cache`). | Pastikan MySQL hijau di XAMPP Control Panel. Periksa `DB_*` di `.env`, lalu jalankan `php artisan config:clear`. |
| **Session / CSRF Bermasalah (`419 Page Expired` / Mental ke Login)** | 1. `SESSION_DRIVER=database` tetapi tabel `sessions` belum ada.<br>2. `SESSION_SECURE_COOKIE=true` padahal akses memakai `http://`.<br>3. `SESSION_DOMAIN` diisi `localhost` sehingga ditolak saat diakses lewat `<IP-server>`.<br>4. Jam/tanggal di PC Server atau Klien meleset jauh. | Pastikan `SESSION_DOMAIN=null` dan tidak ada `SESSION_SECURE_COOKIE=true` di `.env`. Jalankan `php artisan migrate:status` dan `php artisan config:clear`. Sinkronkan jam Windows. |
| **File Storage Tidak Dapat Diakses / Gagal Simpan / Tidak Ditemukan** | 1. Folder `storage\app\private\kppi`, `pensiun`, `tmp_phpword`, `tmp_docx`, atau `storage\app\public\...` tidak memiliki izin tulis.<br>2. File PDF unggahan KPPI/Pensiun berukuran `> 2 MB` atau bukan PDF asli (header `%PDF-` diperiksa controller).<br>3. Berkas fisik di `storage\app\public\...` terhapus sedangkan barisnya masih ada di tabel `arsip_surat`. | Cek izin folder (Properties → Security pada folder `storage` dan `bootstrap\cache`, pastikan user Windows yang menjalankan XAMPP memiliki izin *Modify/Write*). Pulihkan berkas fisik dari backup bila hilang. |

---

## 10. Langkah Backup dan Keamanan Minimum

### Langkah 10.1 — Backup Rutin Database, Storage, dan `.env`
- **Perangkat:** PC Server (`Pengguna Biasa` jika memiliki akses baca ke folder proyek & eksekusi `mysqldump.exe`).
- **Tujuan:** Melindungi data pegawai, pengajuan, unggahan PDF privat, arsip surat, dan konfigurasi dari kerusakan perangkat atau kesalahan operasi.
- **Lokasi File / Menu:**
  1. Database MySQL (`<nama-database>`) melalui `C:\xampp\mysql\bin\mysqldump.exe`.
  2. `C:\xampp\htdocs\pn-yogyakarta\storage\app\private\kppi\`
  3. `C:\xampp\htdocs\pn-yogyakarta\storage\app\private\pensiun\`
  4. `C:\xampp\htdocs\pn-yogyakarta\storage\app\public\` (`surat_kgb/`, `surat_tugas/`, `surat_kppi/`, `surat_pensiun/`)
  5. `C:\xampp\htdocs\pn-yogyakarta\public\assets\images\KOPSURAT.jpg`
  6. Salinan aman `C:\xampp\htdocs\pn-yogyakarta\.env` (simpan terpisah di media terenkripsi/aman, **jangan** diunggah ke Git atau folder publik web).
  *(Direktori `storage\app\private\tmp_docx` dan `tmp_phpword` berisi file sementara dan tidak perlu dicadangkan sesuai `docs/MAINTENANCE.md`.)*
- **Tindakan (PowerShell di PC Server):**
  ```powershell
  $tgl = Get-Date -Format "yyyyMMdd_HHmm"
  $backupDir = "D:\Backup_SIP_SURAT\$tgl"
  New-Item -ItemType Directory -Force -Path $backupDir | Out-Null

  # 1. Backup Database MySQL (memakai --result-file agar encoding UTF-8 bersih di PowerShell)
  C:\xampp\mysql\bin\mysqldump.exe -u root -p --result-file="$backupDir\<nama-database>_$tgl.sql" <nama-database>

  # 2. Backup Storage Dokumen & Kop Surat
  Copy-Item -Recurse "C:\xampp\htdocs\pn-yogyakarta\storage\app\private\kppi" "$backupDir\private_kppi" -ErrorAction SilentlyContinue
  Copy-Item -Recurse "C:\xampp\htdocs\pn-yogyakarta\storage\app\private\pensiun" "$backupDir\private_pensiun" -ErrorAction SilentlyContinue
  Copy-Item -Recurse "C:\xampp\htdocs\pn-yogyakarta\storage\app\public" "$backupDir\public_arsip" -ErrorAction SilentlyContinue
  Copy-Item "C:\xampp\htdocs\pn-yogyakarta\public\assets\images\KOPSURAT.jpg" "$backupDir\KOPSURAT.jpg"
  ```
  *(Perintah akan meminta password MySQL; jika user memang tidak memiliki password, tekan Enter saat diminta. Sesuaikan drive tujuan `D:\Backup_SIP_SURAT` dengan drive/flashdisk cadangan yang tersedia di kantor.)*
- **Verifikasi Keberhasilan:**
  Periksa isi folder backup (`Get-ChildItem $backupDir`) dan pastikan file `<nama-database>_$tgl.sql` memiliki ukuran `> 0 KB` serta folder `private_kppi`, `private_pensiun`, `public_arsip`, dan `KOPSURAT.jpg` ikut tersalin.

### Langkah 10.2 — Mengganti Kata Sandi Akun Awal (`admin` & `operator`)
- **Perangkat:** PC Server (`Pengguna Biasa` dengan akses terminal ke folder proyek).
- **Tujuan:** Menghapus kredensial bawaan pengembangan dari `UserSeeder` sebelum aplikasi dipakai di jaringan kantor.
- **Lokasi File / Menu:** PowerShell di `C:\xampp\htdocs\pn-yogyakarta` via `php artisan tinker` (aplikasi tidak menyediakan menu ubah password di web).
- **Tindakan:**
  ```powershell
  cd C:\xampp\htdocs\pn-yogyakarta
  php artisan tinker
  ```
  Di dalam prompt Tinker, jalankan:
  ```php
  $admin = App\Models\User::where('username', 'admin')->first();
  $admin->password = '<PasswordAdminBaruYangKuat>';
  $admin->save();

  $op = App\Models\User::where('username', 'operator')->first();
  $op->password = '<PasswordOperatorBaruYangKuat>';
  $op->save();

  exit
  ```
  *(Model `User` sudah memiliki cast `'password' => 'hashed'`, sehingga password otomatis ter-hash saat disimpan.)*
- **Verifikasi Keberhasilan:**
  Coba login di `http://localhost/sip-surat/login` menggunakan password lama (harus gagal) dan menggunakan password baru (harus berhasil).

### Langkah 10.3 — Hardening Minimum untuk Jaringan Kantor
- **Perangkat:** PC Server (`Pengguna Biasa` untuk konfigurasi `.env` & phpMyAdmin; `Administrator Windows` bila meninjau aturan Windows Firewall).
- **Tujuan:** Meminimalkan risiko kebocoran informasi debug, akses database langsung dari jaringan, serta penyalahgunaan akses di LAN kantor.
- **Lokasi File / Menu:** `C:\xampp\htdocs\pn-yogyakarta\.env`, `http://localhost/phpmyadmin` (tab *User accounts*), dan Windows Defender Firewall (`wf.msc`).
- **Tindakan:**
  1. **Pastikan `APP_DEBUG=false` dan `APP_ENV=production`** di `.env` (diikuti `php artisan optimize:clear`).
  2. **Jangan membuka MySQL (port `3306`) ke jaringan:**
     - Jangan membuat aturan Windows Firewall untuk port `3306`.
     - Jangan membuat user MySQL dengan host `'%'` tanpa password; biarkan aplikasi pada PC Server mengakses MySQL lewat `DB_HOST=127.0.0.1`.
     - Bila akun `root` MySQL di XAMPP masih tanpa password, pertimbangkan memberi password pada `root@localhost` / `root@127.0.0.1` atau membuat user MySQL khusus untuk database `<nama-database>` lalu memperbarui `DB_USERNAME` dan `DB_PASSWORD` di `.env`.
  3. **Batasi Jaringan yang Boleh Mengakses:**
     - Aturan firewall Apache hanya aktif pada profil jaringan tepercaya yang sedang dipakai (**`Private`**, atau `Domain` bila disetujui untuk profil `DomainAuthenticated`).
     - Jangan pernah menggunakan profil **`Public`** atau mematikan Windows Defender Firewall.
     - Jangan memberikan akun login kepada pihak yang tidak berwenang, karena berdasarkan `docs/PENGGUNAAN.md` modul di luar KPPI & Pensiun (`Dashboard`, `Pegawai`, `Gaji`, `Monitoring`, `Surat KGB`, `Surat Tugas`, `Arsip Surat`) saat ini hanya memeriksa status login (`auth`) tanpa pembatasan role.
  4. **XAMPP Bukan untuk Server Publik / Internet:**
     - XAMPP dirancang sebagai paket pengembangan/penggunaan lokal yang praktis, **bukan konfigurasi ideal untuk server publik yang terbuka ke internet** (tidak memiliki hardening produksi penuh, manajemen HTTPS/TLS otomatis, isolasi layanan ketat, maupun kebijakan keamanan web server tingkat enterprise). Jangan melakukan *port forwarding* di router atau mengekspos PC Server XAMPP ini ke internet publik.
- **Verifikasi Keberhasilan:**
  - `php artisan config:show app.debug` mengembalikan `false`.
  - Dari **PC Klien**, jalankan `Test-NetConnection -ComputerName <IP-server> -Port 3306` dan pastikan hasilnya **`TcpTestSucceeded : False`** (MySQL tertutup bagi jaringan luar).

---

## 11. Checklist Akhir bagi Operator (Non-Programmer)

Gunakan daftar periksa berikut sebelum dan sesudah menjalankan aplikasi untuk tim kantor:

### A. Persiapan & Layanan di PC Server
- [ ] XAMPP terbuka, **Apache** dan **MySQL** menyala hijau.
- [ ] `php -v` menunjukkan PHP `8.2` atau lebih baru, dan ekstensi wajib aktif.
- [ ] File `.env` sudah disetel ke `DB_CONNECTION=mysql`, `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_KEY` terisi.
- [ ] Database `<nama-database>` sudah dibuat di MySQL, seluruh migrasi berstatus `Ran` (tanpa menjalankan `migrate:fresh` pada data aktif).
- [ ] `Alias /sip-surat` di Apache mengarah ke `C:/xampp/htdocs/pn-yogyakarta/public` (bukan folder root), `httpd.exe -t` berstatus `Syntax OK`, dan Apache sudah di-restart.
- [ ] Kata sandi akun awal (`admin` dan `operator`) sudah diganti dari nilai bawaan pengembangan.

### B. Jaringan & Firewall di PC Server
- [ ] PC Server tersambung ke Wi-Fi/LAN internal kantor dan profil jaringan Windows bernilai **Private**.
- [ ] Windows Defender Firewall mengizinkan `C:\xampp\apache\bin\httpd.exe` hanya pada profil jaringan kantor yang disetujui (firewall **tetap aktif**, profil `Public` dan port MySQL `3306` **tidak** dibuka).
- [ ] Alamat IPv4 Wi-Fi/LAN PC Server sudah dicatat lewat `ipconfig` (contoh: `192.168.1.20`).

### C. Uji Coba Aplikasi
- [ ] Di **PC Server**, `http://localhost/sip-surat` terbuka normal dan bisa login.
- [ ] Di **PC Klien** (tersambung ke Wi-Fi kantor yang sama), `http://<IP-server>/sip-surat` terbuka normal (bukan memakai `localhost`).
- [ ] Tampilan halaman utama (CSS, logo, tabel) tampil rapi di PC Klien.
- [ ] Uji pembuatan dokumen (mis. Surat Tugas) dan unduh ulang file PDF/DOCX dari menu **Arsip Surat** berhasil.
- [ ] Jika mengalami gagal akses dari PC Klien setelah PC Server restart, cek ulang IP di PC Server dengan `ipconfig`.

### D. Operasional Harian & Backup
- [ ] Backup database MySQL (`.sql`), folder `storage\app\private\kppi`, `storage\app\private\pensiun`, `storage\app\public`, dan salinan aman `.env` dilakukan secara berkala ke media cadangan terpisah.
- [ ] PC Server tidak dimatikan atau masuk mode *Sleep* selama jam kerja pegawai mengakses aplikasi.
