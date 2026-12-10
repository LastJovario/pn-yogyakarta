<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RefGajiPns extends Model
{
    use HasFactory;

    protected $table = 'ref_gaji_pns';

    protected $fillable = [
        'golongan',
        'mkg',
        'gaji_pokok',
        'dasar_hukum',
    ];

    protected function casts(): array
    {
        return [
            'mkg' => 'integer',
            'gaji_pokok' => 'decimal:2',
        ];
    }

    /**
     * Cari besaran gaji pokok PNS berdasarkan Golongan dan MKG
     */
    public static function cariGaji(string $golongan, int $mkg): ?self
    {
        // Cari exact match terlebih dahulu
        $exact = self::where('golongan', $golongan)
            ->where('mkg', $mkg)
            ->first();

        if ($exact) {
            return $exact;
        }

        // Fallback: cari tangga masa kerja terdekat di bawah atau sama dengan MKG
        return self::where('golongan', $golongan)
            ->where('mkg', '<=', $mkg)
            ->orderByDesc('mkg')
            ->first();
    }

    public function getGajiFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) ($this->gaji_pokok ?? 0), 0, ',', '.');
    }
}

