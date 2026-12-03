<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RefBupPensiun extends Model
{
    use HasFactory;

    protected $table = 'ref_bup_pensiun';

    public const STATUS_AKTIF = 'AKTIF';
    public const STATUS_REVIEW_MANUAL = 'REVIEW_MANUAL';

    protected $fillable = [
        'kode_aturan',
        'kategori_jabatan',
        'kata_kunci_jabatan',
        'jenjang_jft',
        'usia_bup',
        'dasar_hukum',
        'catatan_aturan',
        'prioritas',
        'status_aturan',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'usia_bup' => 'integer',
            'prioritas' => 'integer',
            'is_aktif' => 'boolean',
        ];
    }

    public function scopeAktif($query)
    {
        return $query->where('is_aktif', true);
    }

    public static function jenjangJftOptions(): array
    {
        return [
            'AHLI_UTAMA' => 'JFT Ahli Utama',
            'AHLI_MADYA' => 'JFT Ahli Madya',
            'AHLI_MUDA' => 'JFT Ahli Muda',
            'AHLI_PERTAMA' => 'JFT Ahli Pertama',
            'KETERAMPILAN' => 'JFT Keterampilan (Terampil/Mahir/Penyelia)',
        ];
    }
}
