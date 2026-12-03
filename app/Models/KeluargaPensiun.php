<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KeluargaPensiun extends Model
{
    use HasFactory;

    protected $table = 'keluarga_pensiun';

    public const HUBUNGAN_ISTRI = 'ISTRI';
    public const HUBUNGAN_SUAMI = 'SUAMI';
    public const HUBUNGAN_ANAK = 'ANAK';

    protected $fillable = [
        'pengajuan_id',
        'hubungan',
        'nama',
        'tanggal_lahir',
        'tanggal_nikah',
        'pekerjaan_sekolah',
        'masih_sekolah',
        'belum_menikah',
        'status_tunjangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_nikah' => 'date',
            'masih_sekolah' => 'boolean',
            'belum_menikah' => 'boolean',
            'status_tunjangan' => 'boolean',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanPensiun::class, 'pengajuan_id');
    }

    public function getUsiaAttribute(): int
    {
        if (!$this->tanggal_lahir) {
            return 0;
        }

        return Carbon::parse($this->tanggal_lahir)->age;
    }
}
