<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanKppi extends Model
{
    use HasFactory;

    protected $table = 'pengajuan_kppi';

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
        'kategori_jabatan_snapshot',
        'golongan_asal',
        'golongan_tujuan',
        'jenjang_ijazah_baru',
        'nama_perguruan_tinggi',
        'program_studi',
        'akreditasi_prodi',
        'nomor_ijazah',
        'tanggal_ijazah',
        'jenis_pembiayaan',
        'nilai_skp_tahun_1',
        'nilai_skp_tahun_2',
        'pak_memenuhi',
        'uraian_tugas_ringkas',
        'periode_tmt_usulan',
        'wajib_upkp',
        'status_pengajuan',
        'catatan_revisi',
        'nomor_surat_pengantar',
        'tanggal_kirim_pt',
        'nomor_tracking_siasn',
        'dasar_hukum_evaluasi',
        'ringkasan_evaluasi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_ijazah' => 'date',
            'periode_tmt_usulan' => 'date',
            'tanggal_kirim_pt' => 'date',
            'pak_memenuhi' => 'boolean',
            'wajib_upkp' => 'boolean',
            'dasar_hukum_evaluasi' => 'array',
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

    public function dokumen(): HasMany
    {
        return $this->hasMany(DokumenPengajuan::class, 'pengajuan_id')->orderBy('id');
    }

    public function logApproval(): HasMany
    {
        return $this->hasMany(LogApprovalKppi::class, 'pengajuan_id')->orderBy('created_at', 'desc')->orderBy('id', 'desc');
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
            self::STATUS_DISETUJUI => 'Disetujui / SK Terbit',
            self::STATUS_DITOLAK => 'Ditolak',
        ];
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

    public function getJenjangLabelAttribute(): string
    {
        return (string) (RefAturanKppi::jenjangOptions()[$this->jenjang_ijazah_baru] ?? $this->jenjang_ijazah_baru ?? '-');
    }

    public function getPembiayaanLabelAttribute(): string
    {
        return (string) (RefAturanKppi::pembiayaanOptions()[$this->jenis_pembiayaan] ?? $this->jenis_pembiayaan ?? '-');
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

        return $wajib->every(fn (DokumenPengajuan $doc) => !empty($doc->file_path) && $doc->status_verifikasi !== DokumenPengajuan::STATUS_BELUM_UNGGAH);
    }

    public function isAllRequiredDocumentsValid(): bool
    {
        $wajib = $this->dokumen()->where('is_wajib', true)->get();
        if ($wajib->isEmpty()) {
            return false;
        }

        return $wajib->every(fn (DokumenPengajuan $doc) => $doc->status_verifikasi === DokumenPengajuan::STATUS_VALID);
    }
}
