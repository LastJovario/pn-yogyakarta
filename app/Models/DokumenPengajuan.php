<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenPengajuan extends Model
{
    use HasFactory;

    protected $table = 'dokumen_pengajuan';

    public const STATUS_BELUM_UNGGAH = 'BELUM_UNGGAH';
    public const STATUS_MENUNGGU_VERIFIKASI = 'MENUNGGU_VERIFIKASI';
    public const STATUS_VALID = 'VALID';
    public const STATUS_REVISI = 'REVISI';

    protected $fillable = [
        'pengajuan_id',
        'kode_dokumen',
        'nama_dokumen',
        'keterangan_dokumen',
        'is_wajib',
        'file_path',
        'original_filename',
        'mime_type',
        'file_size',
        'status_verifikasi',
        'catatan_verifikator',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'is_wajib' => 'boolean',
            'file_size' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanKppi::class, 'pengajuan_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status_verifikasi) {
            self::STATUS_VALID => 'bg-success',
            self::STATUS_REVISI => 'bg-danger',
            self::STATUS_MENUNGGU_VERIFIKASI => 'bg-info text-dark',
            default => 'bg-secondary',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status_verifikasi) {
            self::STATUS_BELUM_UNGGAH => 'Belum Unggah',
            self::STATUS_MENUNGGU_VERIFIKASI => 'Menunggu Verifikasi',
            self::STATUS_VALID => 'Valid',
            self::STATUS_REVISI => 'Perlu Revisi',
            default => (string) ($this->status_verifikasi ?? '-'),
        };
    }

    public function getFileSizeFormattedAttribute(): string
    {
        if (!$this->file_size) {
            return '-';
        }

        if ($this->file_size >= 1048576) {
            return number_format($this->file_size / 1048576, 2) . ' MB';
        }

        return number_format($this->file_size / 1024, 1) . ' KB';
    }
}
