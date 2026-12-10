<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pegawai extends Model
{
    use HasFactory;

    public const GOLONGAN_ORDER = [
        'I/a' => 1, 'I/b' => 2, 'I/c' => 3, 'I/d' => 4,
        'II/a' => 5, 'II/b' => 6, 'II/c' => 7, 'II/d' => 8,
        'III/a' => 9, 'III/b' => 10, 'III/c' => 11, 'III/d' => 12,
        'IV/a' => 13, 'IV/b' => 14, 'IV/c' => 15, 'IV/d' => 16, 'IV/e' => 17,
    ];

    protected $table = 'pegawai';

    protected $fillable = [
        'user_id',
        'nip',
        'nama_lengkap',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'status_perkawinan',
        'jumlah_anak_tertanggung',
        'pangkat',
        'golongan',
        'urutan_golongan',
        'jabatan',
        'kategori_jabatan',
        'jenjang_jft',
        'unit_kerja',
        'pendidikan_terakhir',
        'status_pegawai',
        'gaji_pokok_terakhir',
        'mkg_tahun_terakhir',
        'mkg_bulan_terakhir',
        'tmt_kgb_terakhir',
        'tmt_pangkat_terakhir',
        'tmt_jabatan_terakhir',
        'tmt_cpns',
        'nomor_sk_terakhir',
        'tanggal_sk_terakhir',
        'pejabat_sk_terakhir',
        'nomor_rekening_taspen',
        'alamat_pensiun',
        'bup_usia_tahun',
        'dasar_hukum_bup',
        'status_aktif',
        'status_hukdis',
        'nilai_skp_tahun_1',
        'nilai_skp_tahun_2',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tmt_kgb_terakhir' => 'date',
            'tmt_pangkat_terakhir' => 'date',
            'tmt_jabatan_terakhir' => 'date',
            'tmt_cpns' => 'date',
            'tanggal_sk_terakhir' => 'date',
            'gaji_pokok_terakhir' => 'decimal:2',
            'urutan_golongan' => 'integer',
            'jumlah_anak_tertanggung' => 'integer',
            'bup_usia_tahun' => 'integer',
            'mkg_tahun_terakhir' => 'integer',
            'mkg_bulan_terakhir' => 'integer',
            'status_aktif' => 'boolean',
            'status_hukdis' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Pegawai $pegawai): void {
            if (!empty($pegawai->golongan) && isset(self::GOLONGAN_ORDER[$pegawai->golongan])) {
                $pegawai->urutan_golongan = self::GOLONGAN_ORDER[$pegawai->golongan];
            }

            if (empty($pegawai->kategori_jabatan)) {
                $pegawai->kategori_jabatan = self::inferKategoriJabatan($pegawai->jabatan);
            }
        });
    }

    public static function inferKategoriJabatan(?string $jabatan): string
    {
        $lower = strtolower((string) $jabatan);

        if (str_contains($lower, 'hakim') || str_contains($lower, 'ketua pengadilan') || str_contains($lower, 'wakil ketua pengadilan')) {
            return 'HAKIM';
        }

        if (
            str_contains($lower, 'pranata') ||
            str_contains($lower, 'arsiparis') ||
            str_contains($lower, 'analis') ||
            str_contains($lower, 'ahli pertama') ||
            str_contains($lower, 'ahli muda') ||
            str_contains($lower, 'ahli madya') ||
            str_contains($lower, 'fungsional')
        ) {
            return 'JFT';
        }

        if (
            str_contains($lower, 'sekretaris') ||
            str_contains($lower, 'kasubbag') ||
            str_contains($lower, 'kasubag') ||
            str_contains($lower, 'kepala sub') ||
            ($lower === 'panitera' || str_starts_with($lower, 'panitera muda'))
        ) {
            return 'STRUKTURAL';
        }

        return 'PELAKSANA';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function arsipSurat(): HasMany
    {
        return $this->hasMany(ArsipSurat::class, 'pegawai_id');
    }

    public function pengajuanKppi(): HasMany
    {
        return $this->hasMany(PengajuanKppi::class, 'pegawai_id');
    }

    public function pengajuanPensiun(): HasMany
    {
        return $this->hasMany(PengajuanPensiun::class, 'pegawai_id');
    }

    public function getUrutanGolonganEfektifAttribute(): int
    {
        if (!empty($this->urutan_golongan)) {
            return (int) $this->urutan_golongan;
        }

        return self::GOLONGAN_ORDER[$this->golongan] ?? 0;
    }

    public function getKategoriJabatanEfektifAttribute(): string
    {
        return $this->kategori_jabatan ?: self::inferKategoriJabatan($this->jabatan);
    }

    public function scopeAktif($query)
    {
        return $query->where('status_aktif', true);
    }

    public function scopeCari($query, $keyword)
    {
        return $query->where(function ($q) use ($keyword) {
            $q->where('nip', 'like', "%{$keyword}%")
              ->orWhere('nama_lengkap', 'like', "%{$keyword}%")
              ->orWhere('jabatan', 'like', "%{$keyword}%")
              ->orWhere('golongan', 'like', "%{$keyword}%");
        });
    }

    /**
     * Hitung tanggal estimasi KGB berikutnya (2 tahun setelah TMT KGB terakhir)
     */
    public function getNextKgbDateAttribute(): ?Carbon
    {
        if (!$this->tmt_kgb_terakhir) {
            return null;
        }

        return Carbon::parse($this->tmt_kgb_terakhir)->addYears(2);
    }

    /**
     * Format NIP terpisah spasi standar BKN: XXXXXXXX XXXXXX X XXX
     */
    public function getNipFormattedAttribute(): string
    {
        $nip = preg_replace('/[^0-9]/', '', (string) $this->nip) ?? '';
        if (strlen($nip) === 18) {
            return substr($nip, 0, 8) . ' ' . substr($nip, 8, 6) . ' ' . substr($nip, 14, 1) . ' ' . substr($nip, 15, 3);
        }
        return (string) $this->nip;
    }

    /**
     * Format Rupiah Gaji Pokok
     */
    public function getGajiPokokFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) ($this->gaji_pokok_terakhir ?? 0), 0, ',', '.');
    }

    /**
     * Batas Usia Pensiun (BUP) berdasarkan Jabatan PNS di Pengadilan Negeri
     */
    public function getBupUsiaAttribute(): int
    {
        $jabatan = strtolower($this->jabatan ?? '');

        if (str_contains($jabatan, 'hakim')) {
            return 67; // Pasal 19 UU No. 49 Tahun 2009 tentang Peradilan Umum
        }

        if (str_contains($jabatan, 'panitera') || str_contains($jabatan, 'jurusita')) {
            return 62; // Pasal 44 UU No. 49 Tahun 2009 tentang Peradilan Umum
        }

        if (str_contains($jabatan, 'sekretaris') || str_contains($jabatan, 'ketua') || str_contains($jabatan, 'pimpinan') || str_contains($jabatan, 'ahli madya')) {
            return 60; // Pasal 239 PP No. 11 Tahun 2017 tentang Manajemen PNS
        }

        return 58; // Pejabat Pelaksana / Administrasi / Fungsional Ahli Pertama & Muda
    }

    /**
     * Dasar Hukum Batas Usia Pensiun
     */
    public function getBupDasarHukumAttribute(): string
    {
        return match ($this->bup_usia) {
            67 => 'Pasal 19 UU No. 49 Tahun 2009',
            62 => 'Pasal 44 UU No. 49 Tahun 2009',
            60 => 'Pasal 239 PP No. 11 Tahun 2017',
            default => 'Pasal 239 PP 11/2017 jo. UU 20/2023',
        };
    }

    /**
     * Tanggal Lahir Efektif (dari kolom DB atau parsed dari NIP)
     */
    public function getTanggalLahirEfektifAttribute(): ?Carbon
    {
        if ($this->tanggal_lahir) {
            return Carbon::parse($this->tanggal_lahir);
        }

        $nip = preg_replace('/[^0-9]/', '', (string) $this->nip) ?? '';
        if (strlen($nip) >= 8) {
            $tglStr = substr($nip, 0, 8);
            try {
                return Carbon::createFromFormat('Ymd', $tglStr) ?: null;
            } catch (\Throwable $e) {
                return null;
            }
        }

        return null;
    }

    /**
     * Usia Pegawai Saat Ini
     */
    public function getUsiaAttribute(): int
    {
        $tglLahir = $this->tanggal_lahir_efektif;
        if (!$tglLahir) return 0;
        return $tglLahir->age;
    }

    /**
     * Tanggal TMT Pensiun (Awal Bulan Setelah Ulang Tahun BUP)
     */
    public function getTmtPensiunAttribute(): ?Carbon
    {
        $tglLahir = $this->tanggal_lahir_efektif;
        if (!$tglLahir) {
            return null;
        }

        $bupUsia = $this->bup_usia;
        $tglBup = $tglLahir->copy()->addYears($bupUsia);
        return $tglBup->copy()->addMonth()->startOfMonth();
    }
}

