<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RefAturanKppi extends Model
{
    use HasFactory;

    protected $table = 'ref_aturan_kppi';

    protected $fillable = [
        'jenjang_pendidikan',
        'urutan_jenjang',
        'min_golongan_asal',
        'urutan_golongan_asal',
        'max_golongan_asal',
        'urutan_max_golongan_asal',
        'golongan_tujuan',
        'urutan_golongan_tujuan',
        'min_masa_kerja_bulan',
        'min_masa_jabatan_bulan',
        'kategori_jabatan',
        'jenis_pembiayaan',
        'wajib_upkp',
        'wajib_pak',
        'wajib_uraian_tugas',
        'status_aturan',
        'dasar_hukum',
        'catatan_aturan',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'urutan_jenjang' => 'integer',
            'urutan_golongan_asal' => 'integer',
            'urutan_max_golongan_asal' => 'integer',
            'urutan_golongan_tujuan' => 'integer',
            'min_masa_kerja_bulan' => 'integer',
            'min_masa_jabatan_bulan' => 'integer',
            'wajib_upkp' => 'boolean',
            'wajib_pak' => 'boolean',
            'wajib_uraian_tugas' => 'boolean',
            'is_aktif' => 'boolean',
        ];
    }

    public function scopeAktif($query)
    {
        return $query->where('is_aktif', true);
    }

    public static function jenjangOptions(): array
    {
        return [
            'SMP' => 'SMP / Sederajat',
            'SMA_D1' => 'SMA / Diploma I (D-I)',
            'D2' => 'Diploma II (D-II)',
            'D3' => 'Diploma III (D-III)',
            'S1_D4' => 'Sarjana (S-1) / Diploma IV (D-IV)',
            'S2_PROFESI' => 'Magister (S-2) / Profesi',
            'S3' => 'Doktor (S-3)',
        ];
    }

    public static function pembiayaanOptions(): array
    {
        return [
            'IZIN_BELAJAR' => 'Izin Belajar / Tugas Belajar Mandiri',
            'TUGAS_BELAJAR_APBN' => 'Tugas Belajar (APBN / DIPA / Beasiswa Negara)',
            'SEBELUM_CPNS' => 'Ijazah Diperoleh Sebelum Pengangkatan CPNS',
        ];
    }

    public static function kategoriJabatanOptions(): array
    {
        return [
            'HAKIM' => 'Hakim',
            'JFT' => 'Pejabat Fungsional Tertentu (JFT)',
            'STRUKTURAL' => 'Pejabat Struktural',
            'PELAKSANA' => 'Pelaksana / Staf Umum (termasuk PP/Jurusita)',
        ];
    }
}
