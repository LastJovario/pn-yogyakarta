<?php

namespace Database\Seeders;

use App\Models\RefBupPensiun;
use Illuminate\Database\Seeder;

class PensiunBupSeeder extends Seeder
{
    public function run(): void
    {
        $aturanList = [
            [
                'kode_aturan' => 'HAKIM_PN',
                'kategori_jabatan' => 'HAKIM',
                'kata_kunci_jabatan' => 'hakim,ketua pengadilan,wakil ketua pengadilan',
                'jenjang_jft' => null,
                'usia_bup' => 65,
                'dasar_hukum' => 'Pasal 19 ayat (1) huruf c UU No. 49 Tahun 2009 tentang Peradilan Umum',
                'catatan_aturan' => 'BUP Hakim Pengadilan Negeri (Tingkat Pertama) adalah 65 tahun; Hakim Tinggi 67 tahun. Baseline lama sistem mencatat 67 tahun sehingga admin kepegawaian wajib memverifikasi SK jabatan bila pegawai menjabat Hakim Tinggi/khusus.',
                'prioritas' => 10,
                'status_aturan' => RefBupPensiun::STATUS_AKTIF,
                'is_aktif' => true,
            ],
            [
                'kode_aturan' => 'PANITERA_PN',
                'kategori_jabatan' => null,
                'kata_kunci_jabatan' => 'panitera,panitera muda,panitera pengganti',
                'jenjang_jft' => null,
                'usia_bup' => 60,
                'dasar_hukum' => 'Pasal 44 UU No. 49 Tahun 2009 tentang Peradilan Umum',
                'catatan_aturan' => 'BUP Panitera/Panitera Muda/Panitera Pengganti pada Pengadilan Negeri adalah 60 tahun (Panitera Pengadilan Tinggi 62 tahun). Verifikasi SK jabatan apabila terdapat ketentuan khusus Ditjen Badilum.',
                'prioritas' => 20,
                'status_aturan' => RefBupPensiun::STATUS_AKTIF,
                'is_aktif' => true,
            ],
            [
                'kode_aturan' => 'JURUSITA_PN',
                'kategori_jabatan' => null,
                'kata_kunci_jabatan' => 'jurusita,jurusita pengganti',
                'jenjang_jft' => null,
                'usia_bup' => 58,
                'dasar_hukum' => 'Pasal 239 PP No. 11 Tahun 2017 jo. UU No. 49 Tahun 2009 (Perlu Validasi SE Badilum)',
                'catatan_aturan' => 'REVIEW_MANUAL: Terdapat perbedaan antara baseline lama (62 tahun) dan ketentuan PP No. 11 Tahun 2017 (58 tahun) bagi Jurusita/Jurusita Pengganti. Administrator kepegawaian wajib memverifikasi SE Ditjen Badilum / BKN terbaru.',
                'prioritas' => 25,
                'status_aturan' => RefBupPensiun::STATUS_REVIEW_MANUAL,
                'is_aktif' => true,
            ],
            [
                'kode_aturan' => 'JFT_AHLI_UTAMA',
                'kategori_jabatan' => 'JFT',
                'kata_kunci_jabatan' => 'ahli utama',
                'jenjang_jft' => 'AHLI_UTAMA',
                'usia_bup' => 65,
                'dasar_hukum' => 'Pasal 239 huruf c PP No. 11 Tahun 2017 jo. UU No. 20 Tahun 2023 tentang ASN',
                'catatan_aturan' => 'BUP Pejabat Fungsional Ahli Utama adalah 65 tahun.',
                'prioritas' => 30,
                'status_aturan' => RefBupPensiun::STATUS_AKTIF,
                'is_aktif' => true,
            ],
            [
                'kode_aturan' => 'JFT_AHLI_MADYA',
                'kategori_jabatan' => 'JFT',
                'kata_kunci_jabatan' => 'ahli madya',
                'jenjang_jft' => 'AHLI_MADYA',
                'usia_bup' => 60,
                'dasar_hukum' => 'Pasal 239 huruf b PP No. 11 Tahun 2017 jo. UU No. 20 Tahun 2023 tentang ASN',
                'catatan_aturan' => 'BUP Pejabat Fungsional Ahli Madya adalah 60 tahun.',
                'prioritas' => 35,
                'status_aturan' => RefBupPensiun::STATUS_AKTIF,
                'is_aktif' => true,
            ],
            [
                'kode_aturan' => 'JFT_PERTAMA_MUDA_KETERAMPILAN',
                'kategori_jabatan' => 'JFT',
                'kata_kunci_jabatan' => 'ahli pertama,ahli muda,terampil,mahir,penyelia,pranata,arsiparis,analis',
                'jenjang_jft' => null,
                'usia_bup' => 58,
                'dasar_hukum' => 'Pasal 239 huruf a PP No. 11 Tahun 2017 jo. UU No. 20 Tahun 2023 tentang ASN',
                'catatan_aturan' => 'BUP Pejabat Fungsional Ahli Pertama, Ahli Muda, dan JFT Keterampilan adalah 58 tahun.',
                'prioritas' => 40,
                'status_aturan' => RefBupPensiun::STATUS_AKTIF,
                'is_aktif' => true,
            ],
            [
                'kode_aturan' => 'STRUKTURAL_JPT_SEKRETARIS',
                'kategori_jabatan' => 'STRUKTURAL',
                'kata_kunci_jabatan' => 'sekretaris,pimpinan tinggi,kepala biro',
                'jenjang_jft' => null,
                'usia_bup' => 60,
                'dasar_hukum' => 'Pasal 239 huruf b PP No. 11 Tahun 2017 jo. UU No. 20 Tahun 2023 tentang ASN',
                'catatan_aturan' => 'BUP Jabatan Pimpinan Tinggi (JPT) / Sekretaris Eselon II adalah 60 tahun. Jika Sekretaris PN berstatus Pejabat Administrator (Eselon III), pastikan penyesuaian dengan SK jabatan yang sah.',
                'prioritas' => 50,
                'status_aturan' => RefBupPensiun::STATUS_AKTIF,
                'is_aktif' => true,
            ],
            [
                'kode_aturan' => 'STRUKTURAL_ADMIN_PENGAWAS',
                'kategori_jabatan' => 'STRUKTURAL',
                'kata_kunci_jabatan' => 'kasubbag,kasubag,kepala sub,kepala bagian',
                'jenjang_jft' => null,
                'usia_bup' => 58,
                'dasar_hukum' => 'Pasal 239 huruf a PP No. 11 Tahun 2017 jo. UU No. 20 Tahun 2023 tentang ASN',
                'catatan_aturan' => 'BUP Pejabat Administrator dan Pejabat Pengawas adalah 58 tahun.',
                'prioritas' => 55,
                'status_aturan' => RefBupPensiun::STATUS_AKTIF,
                'is_aktif' => true,
            ],
            [
                'kode_aturan' => 'PELAKSANA_UMUM',
                'kategori_jabatan' => 'PELAKSANA',
                'kata_kunci_jabatan' => null,
                'jenjang_jft' => null,
                'usia_bup' => 58,
                'dasar_hukum' => 'Pasal 239 huruf a PP No. 11 Tahun 2017 jo. UU No. 20 Tahun 2023 tentang ASN',
                'catatan_aturan' => 'BUP Pejabat Pelaksana / Staf Administrasi Umum adalah 58 tahun.',
                'prioritas' => 999,
                'status_aturan' => RefBupPensiun::STATUS_AKTIF,
                'is_aktif' => true,
            ],
        ];

        foreach ($aturanList as $aturan) {
            RefBupPensiun::updateOrCreate(
                ['kode_aturan' => $aturan['kode_aturan']],
                $aturan
            );
        }
    }
}
