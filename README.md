# Sistem Otomatisasi Surat PN Yogyakarta

Aplikasi internal Pengadilan Negeri Yogyakarta untuk mengelola data pegawai, referensi gaji PNS, pembuatan surat dinas, dan arsip surat.

## Fitur utama

- Login pengguna internal.
- Administrasi data pegawai: tambah, ubah, lihat, cari, dan hapus.
- Referensi serta simulasi gaji PNS berdasarkan PP No. 5 Tahun 2024.
- Pembuatan surat Kenaikan Gaji Berkala (KGB) dalam PDF dan DOCX.
- Pembuatan Surat Tugas untuk satu atau beberapa pegawai.
- Pembuatan surat usulan Kenaikan Pangkat.
- Arsip surat yang dapat diunduh ulang dan dihapus.
- Dashboard statistik serta pengingat pegawai yang mendekati KGB.

## Kebutuhan sistem

- XAMPP (Apache, MySQL, dan PHP 8.2 atau lebih baru).
- Composer.
- Node.js dan npm.

## Menjalankan proyek

1. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
2. Buat database MySQL bernama `db_pn_yogyakarta`.
3. Impor file [`database.sql`](database.sql) melalui phpMyAdmin, atau jalankan migrasi dan seeder berikut:

   ```powershell
   php artisan migrate:fresh --seed
   ```

   > Perintah ini menghapus seluruh tabel pada database yang dipakai. Jangan gunakan pada database produksi.

4. Pastikan konfigurasi `.env` memakai database yang benar:

   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_pn_yogyakarta
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. Jika dependensi belum tersedia, jalankan:

   ```powershell
   composer install
   npm install
   php artisan key:generate
   ```

6. Jalankan server Laravel pada terminal pertama:

   ```powershell
   php artisan serve
   ```

7. Jalankan Vite pada terminal kedua:

   ```powershell
   npm run dev
   ```

8. Buka aplikasi di `http://127.0.0.1:8000`.

## Akun awal pengembangan

| Username | Kata sandi | Peran |
| --- | --- | --- |
| `admin` | `password123` | Administrator Kepegawaian |
| `operator` | `password123` | Operator Subbag Kepegawaian |

Ganti kata sandi awal sebelum aplikasi digunakan di luar lingkungan pengembangan.

## Struktur penting

```text
app/Http/Controllers/  Logika fitur aplikasi
app/Models/            Model Pegawai, Referensi Gaji, Arsip Surat, dan User
database/              Migrasi, seeder, serta database.sql
resources/views/       Tampilan Blade
routes/web.php         Daftar URL aplikasi
storage/app/public/    Berkas PDF dan DOCX surat yang dihasilkan
```

## Catatan pengembangan

- Jalankan `php artisan route:list` untuk melihat seluruh URL aplikasi.
- Jalankan `php artisan test` hanya dengan database testing terpisah; beberapa pengujian membangun ulang database.
- Berkas PDF/DOCX yang dibuat aplikasi dicatat melalui menu **Arsip Surat**.

## Menambahkan Pengguna Login

Pastikan konfigurasi database sudah benar dan migrasi sudah dijalankan. Dari terminal di folder proyek, buka Laravel Tinker:

```bash
php artisan tinker
```

Buat pengguna baru:

```php
App\Models\User::create([
    'name' => 'Pengguna Baru',
    'username' => 'pengguna1',
    'email' => 'pengguna1@example.com',
    'password' => 'PasswordAman123',
    'role' => 'user',
]);
```

Ketik `exit` untuk keluar dari Tinker. Pengguna dapat masuk menggunakan `username` atau `email` beserta password yang dibuat. Pastikan username dan email belum digunakan, dan sesuaikan nilai `role` dengan peran yang berlaku di aplikasi.