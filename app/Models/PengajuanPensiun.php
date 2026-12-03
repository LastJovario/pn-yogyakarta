<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanPensiun extends Model
{
    use HasFactory;

    protected $table = 'pengajuan_pensiun';

    public const JENIS_BUP = 'BUP';
    public const JENIS_APS = 'APS';
    public const JENIS_UZUR = 'UZUR';
    public const JENIS_JANDA_DUDA = 'JANDA_DUDA';

    public const STATUS_DRAFT = 'DRAFT';
    public const STATUS_DIAJUKAN = 'DIAJUKAN';
    public const STATUS_PERBAIKAN = 'PERBAIKAN';
    public const STATUS_VERIFIKASI_OPERATOR = 'VERIFIKASI_OPERATOR';
    public const STATUS_PERSETUJUAN_KASUBAG = 'PERSETUJUAN_KASUBAG';
    public const STATUS_PERSETUJUAN_PIMPINAN = 'PERSETUJUAN_PIMPINAN';
    public const STATUS_DIKIRIM_PT_YOGYAKARTA = 'DIKIRIM_PT_YOGYAKARTA';
    public const STATUS_PROSES_MA_BKN = 'PROSES_MA_BKN';
    public const STATUS_DISETUJUI = 'DISETUJUI';
    public const STATUS_DITOLAK = 'DITOLAK';

    protected $fillable = [
        'nomor_registrasi',
        'pegawai_id',
        'submitted_by',
        'jenis_pensiun',
        'kategori_jabatan_snapshot',
        'bup_usia',
        'dasar_hukum_bup',
        'tanggal_lahir_efektif',
        'tmt_pensiun',
        'masa_kerja_tahun',
        'masa_kerja_bulan',
        'alamat_setelah_pensiun',
        'nomor_rekening_taspen',
        'nama_bank_taspen',
        'alasan_pengajuan',
        'status_pengajuan',
        'catatan_revisi',
        'nomor_surat_pengantar',
        'tanggal_kirim_pt',
        'nomor_tracking_siasn',
        'ringkasan_evaluasi',
    ];

    protected function casts(): array
    {
        return [
            'bup_usia' => 'integer',
            'tanggal_lahir_efektif' => 'date',
            'tmt_pensiun' => 'date',
            'tanggal_kirim_pt' => 'date',
            'masa_kerja_tahun' => 'integer',
            'masa_kerja_bulan' => 'integer',
            'ringkasan_evaluasi' => 'array',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function keluarga(): HasMany
    {
        return $this->hasMany(KeluargaPensiun::class, 'pengajuan_id')->orderBy('id');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(DokumenPensiun::class, 'pengajuan_id')->orderBy('id');
    }

    public function logApproval(): HasMany
    {
        return $this->hasMany(LogApprovalPensiun::class, 'pengajuan_id')->orderByDesc('created_at')->orderByDesc('id');
    }

    public static function jenisOptions(): array
    {
        return [
            self::JENIS_BUP => 'Pensiun Batas Usia Pensiun (BUP)',
            self::JENIS_APS => 'Pensiun Atas Permintaan Sendiri (APS)',
            self::JENIS_UZUR => 'Pensiun Uzur / Sakit (Tidak Cakap Jasmani/Rohani)',
            self::JENIS_JANDA_DUDA => 'Pensiun Janda / Duda (PNS Meninggal Dunia)',
        ];
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_DIAJUKAN => 'Diajukan ke Kepegawaian',
            self::STATUS_PERBAIKAN => 'Perlu Perbaikan Berkas',
            self::STATUS_VERIFIKASI_OPERATOR => 'Verifikasi Operator Kepegawaian',
            self::STATUS_PERSETUJUAN_KASUBAG => 'Menunggu Persetujuan Kasubag',
            self::STATUS_PERSETUJUAN_PIMPINAN => 'Menunggu Persetujuan Pimpinan PN',
            self::STATUS_DIKIRIM_PT_YOGYAKARTA => 'Dikirim ke PT Yogyakarta',
            self::STATUS_PROSES_MA_BKN => 'Proses Badilum / MA / SIASN BKN',
            self::STATUS_DISETUJUI => 'Disetujui / SK Pensiun Terbit',
            self::STATUS_DITOLAK => 'Ditolak',
        ];
    }

    public function getJenisLabelAttribute(): string
    {
        return (string) (self::jenisOptions()[$this->jenis_pensiun] ?? $this->jenis_pensiun ?? '-');
    }

    public function getStatusLabelAttribute(): string
    {
        return (string) (self::statusLabels()[$this->status_pengajuan] ?? $this->status_pengajuan ?? '-');
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status_pengajuan) {
            self::STATUS_DRAFT => 'bg-secondary',
            self::STATUS_DIAJUKAN => 'bg-primary',
            self::STATUS_PERBAIKAN => 'bg-warning text-dark',
            self::STATUS_VERIFIKASI_OPERATOR => 'bg-info text-dark',
            self::STATUS_PERSETUJUAN_KASUBAG => 'bg-warning text-dark',
            self::STATUS_PERSETUJUAN_PIMPINAN => 'bg-primary',
            self::STATUS_DIKIRIM_PT_YOGYAKARTA => 'bg-info text-dark',
            self::STATUS_PROSES_MA_BKN => 'bg-primary',
            self::STATUS_DISETUJUI => 'bg-success',
            self::STATUS_DITOLAK => 'bg-danger',
            default => 'bg-secondary',
        };
    }

    public function canEditDocuments(): bool
    {
        return in_array($this->status_pengajuan, [self::STATUS_DRAFT, self::STATUS_PERBAIKAN], true);
    }

    public function isAllRequiredDocumentsUploaded(): bool
    {
        $wajib = $this->dokumen()->where('is_wajib', true)->get();
        if ($wajib->isEmpty()) {
            return false;
        }

        return $wajib->every(fn (DokumenPensiun $doc) => !empty($doc->file_path) && $doc->status_verifikasi !== DokumenPensiun::STATUS_BELUM_UNGGAH);
    }

    public function isAllRequiredDocumentsValid(): bool
    {
        $wajib = $this->dokumen()->where('is_wajib', true)->get();
        if ($wajib->isEmpty()) {
            return false;
        }

        return $wajib->every(fn (DokumenPensiun $doc) => $doc->status_verifikasi === DokumenPensiun::STATUS_VALID);
    }
}
