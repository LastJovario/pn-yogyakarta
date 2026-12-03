<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArsipSurat extends Model
{
    use HasFactory;

    protected $table = 'arsip_surat';

    protected $fillable = [
        'nomor_surat',
        'jenis_surat',
        'perihal',
        'pegawai_id',
        'nama_pegawai_terkait',
        'tanggal_surat',
        'file_path_pdf',
        'file_path_docx',
        'moda_pelaksanaan_tugas',
        'metadata',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_surat' => 'date',
            'metadata' => 'array',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getBadgeClassAttribute(): string
    {
        return match ($this->jenis_surat) {
            'KGB' => 'bg-success',
            'SURAT_TUGAS' => 'bg-primary',
            'KENAIKAN_PANGKAT' => 'bg-info text-dark',
            'PENSIUN' => 'bg-warning text-dark',
            default => 'bg-secondary',
        };
    }

    public function getJenisSuratLabelAttribute(): string
    {
        return match ($this->jenis_surat) {
            'KGB' => 'Kenaikan Gaji Berkala (KGB)',
            'SURAT_TUGAS' => 'Surat Tugas',
            'KENAIKAN_PANGKAT' => 'Kenaikan Pangkat',
            'PENSIUN' => 'Pensiun PNS',
            default => $this->jenis_surat,
        };
    }
}
