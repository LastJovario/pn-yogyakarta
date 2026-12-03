<?php

namespace App\Services;

use App\Models\Pegawai;
use App\Models\PengajuanPensiun;
use App\Models\RefBupPensiun;
use Carbon\Carbon;

class PensiunRuleEngineService
{
    public const APS_MIN_USIA_TAHUN = 50;
    public const APS_MIN_MASA_KERJA_TAHUN = 20;

    /**
     * Tentukan BUP, dasar hukum, status aturan, dan TMT pensiun (tanggal 1 bulan berikutnya).
     */
    public function calculateBupAndTmt(Pegawai $pegawai, ?Carbon $referenceDate = null): array
    {
        $ref = ($referenceDate ? $referenceDate->copy() : Carbon::today())->startOfDay();
        $tglLahir = $pegawai->tanggal_lahir_efektif;
        $resolved = $this->resolveBupRule($pegawai);

        $bupUsia = $resolved['usia_bup'];
        $tmtPensiun = null;
        $tglMencapaiBup = null;
        $usiaSaatIni = null;

        if ($tglLahir) {
            $tglLahirCopy = $tglLahir->copy()->startOfDay();
            $usiaSaatIni = $tglLahirCopy->diffInYears($ref);
            if ($bupUsia) {
                $tglMencapaiBup = $tglLahirCopy->copy()->addYears($bupUsia);
                // Peraturan BKN Nomor 3 Tahun 2020: TMT pensiun = tanggal 1 pada bulan berikutnya
                $tmtPensiun = $tglMencapaiBup->copy()->addMonthNoOverflow()->startOfMonth();
            }
        }

        return [
            'tanggal_lahir_efektif' => $tglLahir?->format('Y-m-d'),
            'tanggal_lahir_formatted' => $tglLahir?->format('d-m-Y') ?? '-',
            'usia_saat_ini' => $usiaSaatIni,
            'bup_usia' => $bupUsia,
            'dasar_hukum' => $resolved['dasar_hukum'],
            'kode_aturan' => $resolved['kode_aturan'],
            'status_aturan' => $resolved['status_aturan'],
            'catatan_aturan' => $resolved['catatan_aturan'],
            'tanggal_mencapai_bup' => $tglMencapaiBup?->format('Y-m-d'),
            'tmt_pensiun' => $tmtPensiun?->format('Y-m-d'),
            'tmt_pensiun_formatted' => $tmtPensiun?->format('d-m-Y') ?? '-',
        ];
    }

    /**
     * Hitung masa kerja pensiun murni dari TMT CPNS (bukan MKG KGB).
     */
    public function calculateMasaKerjaPensiun(Pegawai $pegawai, Carbon $tmtPensiun, ?Carbon $referenceDate = null): array
    {
        $ref = ($referenceDate ? $referenceDate->copy() : Carbon::today())->startOfDay();

        if (!$pegawai->tmt_cpns) {
            return [
                'lengkap' => false,
                'tmt_cpns' => null,
                'tahun' => 0,
                'bulan' => 0,
                'tahun_saat_ini' => 0,
                'bulan_saat_ini' => 0,
                'formatted' => 'Data TMT CPNS belum lengkap',
                'warning' => 'Kolom TMT CPNS belum diisi pada data pegawai. Masa kerja pensiun tidak boleh digantikan dengan MKG KGB; mohon lengkapi TMT CPNS sesuai SK CPNS.',
            ];
        }

        $tmtCpns = Carbon::parse($pegawai->tmt_cpns)->startOfDay();
        $target = $tmtPensiun->copy()->startOfDay();

        if ($tmtCpns->gt($target)) {
            return [
                'lengkap' => false,
                'tmt_cpns' => $tmtCpns->format('Y-m-d'),
                'tahun' => 0,
                'bulan' => 0,
                'tahun_saat_ini' => 0,
                'bulan_saat_ini' => 0,
                'formatted' => '0 Tahun 0 Bulan',
                'warning' => 'TMT CPNS lebih besar daripada TMT Pensiun target. Periksa kembali data SK CPNS pegawai.',
            ];
        }

        $diffToTmt = $tmtCpns->diff($target);
        $diffToNow = $tmtCpns->lte($ref) ? $tmtCpns->diff($ref) : null;

        return [
            'lengkap' => true,
            'tmt_cpns' => $tmtCpns->format('Y-m-d'),
            'tahun' => $diffToTmt->y,
            'bulan' => $diffToTmt->m,
            'tahun_saat_ini' => $diffToNow ? $diffToNow->y : 0,
            'bulan_saat_ini' => $diffToNow ? $diffToNow->m : 0,
            'formatted' => "{$diffToTmt->y} Tahun {$diffToTmt->m} Bulan",
            'warning' => null,
        ];
    }

    /**
     * Radar peringatan resmi: SUDAH_BUP, H_6 (<= 6 bulan), H_12 (6-12 bulan), LEBIH_12_BULAN, DATA_TIDAK_LENGKAP.
     */
    public function getRadarStatus(Pegawai $pegawai, ?Carbon $referenceDate = null): array
    {
        $ref = ($referenceDate ? $referenceDate->copy() : Carbon::today())->startOfDay();
        $bupInfo = $this->calculateBupAndTmt($pegawai, $ref);

        if (empty($bupInfo['tmt_pensiun']) || empty($bupInfo['bup_usia'])) {
            return [
                'kode' => 'DATA_TIDAK_LENGKAP',
                'label' => 'Data Lahir / BUP Belum Lengkap',
                'badge_class' => 'bg-secondary',
                'sisa_bulan' => null,
                'sisa_formatted' => '-',
                'tmt_pensiun' => null,
            ];
        }

        $tmt = Carbon::parse($bupInfo['tmt_pensiun'])->startOfDay();

        if ($tmt->lte($ref)) {
            return [
                'kode' => 'SUDAH_BUP',
                'label' => 'Sudah Mencapai / Melewati BUP',
                'badge_class' => 'bg-dark text-white',
                'sisa_bulan' => 0,
                'sisa_formatted' => 'Sudah BUP',
                'tmt_pensiun' => $tmt->format('Y-m-d'),
            ];
        }

        $diff = $ref->diff($tmt);
        $sisaBulanTotal = ($diff->y * 12) + $diff->m + ($diff->d > 0 ? 1 : 0);
        $sisaFormatted = "{$diff->y} Th {$diff->m} Bln";

        $batasH6 = $ref->copy()->addMonthsNoOverflow(6);
        $batasH12 = $ref->copy()->addMonthsNoOverflow(12);

        if ($tmt->lte($batasH6)) {
            return [
                'kode' => 'H_6',
                'label' => 'Radar H-6 Bulan (Prioritas Tinggi)',
                'badge_class' => 'bg-danger',
                'sisa_bulan' => $sisaBulanTotal,
                'sisa_formatted' => $sisaFormatted,
                'tmt_pensiun' => $tmt->format('Y-m-d'),
            ];
        }

        if ($tmt->lte($batasH12)) {
            return [
                'kode' => 'H_12',
                'label' => 'Radar H-12 Bulan (Persiapan Berkas)',
                'badge_class' => 'bg-warning text-dark',
                'sisa_bulan' => $sisaBulanTotal,
                'sisa_formatted' => $sisaFormatted,
                'tmt_pensiun' => $tmt->format('Y-m-d'),
            ];
        }

        return [
            'kode' => 'LEBIH_12_BULAN',
            'label' => 'Lebih dari 12 Bulan',
            'badge_class' => 'bg-info text-dark',
            'sisa_bulan' => $sisaBulanTotal,
            'sisa_formatted' => $sisaFormatted,
            'tmt_pensiun' => $tmt->format('Y-m-d'),
        ];
    }

    /**
     * Validasi kelayakan pengajuan pensiun (BUP, APS, UZUR, JANDA_DUDA).
     */
    public function validateEligibility(
        Pegawai $pegawai,
        string $jenisPensiun,
        array $input = [],
        ?Carbon $referenceDate = null
    ): array {
        $ref = ($referenceDate ? $referenceDate->copy() : Carbon::today())->startOfDay();
        $bupInfo = $this->calculateBupAndTmt($pegawai, $ref);
        $radar = $this->getRadarStatus($pegawai, $ref);

        $errors = [];
        $warnings = [];
        $requiresManualReview = false;

        // Tentukan TMT target sesuai jenis pensiun
        $tmtTarget = null;
        if ($jenisPensiun === PengajuanPensiun::JENIS_BUP) {
            $tmtTarget = $bupInfo['tmt_pensiun'] ? Carbon::parse($bupInfo['tmt_pensiun']) : null;
        } elseif (!empty($input['tmt_pensiun'])) {
            try {
                $tmtTarget = Carbon::parse($input['tmt_pensiun'])->startOfDay();
            } catch (\Throwable $e) {
                $errors[] = 'Format tanggal TMT pensiun usulan tidak valid.';
            }
        } else {
            // Default TMT bulan berikutnya untuk APS/UZUR/JANDA_DUDA (tanggal 1 bulan berikutnya)
            $tmtTarget = $ref->copy()->addMonthNoOverflow()->startOfMonth();
        }

        if ($tmtTarget && $tmtTarget->day !== 1) {
            $errors[] = 'TMT Pensiun wajib jatuh pada tanggal 1 bulan berikutnya sesuai Peraturan BKN Nomor 3 Tahun 2020.';
        }

        if (!$bupInfo['tanggal_lahir_efektif']) {
            $errors[] = 'Tanggal lahir pegawai belum tersedia (baik di kolom tanggal lahir maupun format NIP 18 digit).';
        }

        $masaKerja = $tmtTarget
            ? $this->calculateMasaKerjaPensiun($pegawai, $tmtTarget, $ref)
            : [
                'lengkap' => false,
                'tmt_cpns' => null,
                'tahun' => 0,
                'bulan' => 0,
                'tahun_saat_ini' => 0,
                'bulan_saat_ini' => 0,
                'formatted' => '-',
                'warning' => 'TMT Pensiun belum dapat ditentukan.',
            ];

        if (!empty($masaKerja['warning'])) {
            $warnings[] = $masaKerja['warning'];
        }

        // Validasi status PNS
        if ($pegawai->status_pegawai !== 'PNS') {
            $errors[] = "Layanan pensiun PNS hanya berlaku untuk pegawai berstatus PNS (saat ini: {$pegawai->status_pegawai}).";
        }

        if ($jenisPensiun !== PengajuanPensiun::JENIS_JANDA_DUDA && !$pegawai->status_aktif) {
            $errors[] = 'Pegawai berstatus non-aktif; pengajuan jenis ini hanya diperuntukkan bagi PNS aktif.';
        }

        // Cek status aturan BUP (REVIEW_MANUAL bila terdapat ambiguitas regulasi)
        if ($jenisPensiun === PengajuanPensiun::JENIS_BUP && $bupInfo['status_aturan'] === RefBupPensiun::STATUS_REVIEW_MANUAL) {
            $requiresManualReview = true;
            $warnings[] = $bupInfo['catatan_aturan'] ?: 'Aturan BUP untuk jabatan ini berstatus REVIEW_MANUAL dan memerlukan validasi administrator kepegawaian.';
        } elseif (!empty($bupInfo['catatan_aturan'])) {
            $warnings[] = $bupInfo['catatan_aturan'];
        }

        // Aturan khusus per jenis pensiun
        if ($jenisPensiun === PengajuanPensiun::JENIS_APS) {
            // UU Nomor 11 Tahun 1969 Pasal 9 dan Pasal 10: usia >= 50 tahun DAN masa kerja >= 20 tahun
            $usiaSekarang = (int) ($bupInfo['usia_saat_ini'] ?? 0);
            if ($usiaSekarang < self::APS_MIN_USIA_TAHUN) {
                $errors[] = "Pensiun Atas Permintaan Sendiri (APS) ditolak: usia pegawai saat ini {$usiaSekarang} tahun, belum mencapai batas minimal 50 tahun sesuai UU Nomor 11 Tahun 1969 Pasal 9 dan Pasal 10.";
            }

            if (!$masaKerja['lengkap']) {
                $errors[] = 'Pensiun APS ditolak: data TMT CPNS belum tersedia untuk membuktikan masa kerja pensiun minimal 20 tahun sesuai UU Nomor 11 Tahun 1969 Pasal 9 dan Pasal 10.';
            } elseif ($masaKerja['tahun_saat_ini'] < self::APS_MIN_MASA_KERJA_TAHUN) {
                $errors[] = "Pensiun APS ditolak: masa kerja pensiun sejak TMT CPNS baru {$masaKerja['tahun_saat_ini']} tahun {$masaKerja['bulan_saat_ini']} bulan (minimal 20 tahun) sesuai UU Nomor 11 Tahun 1969 Pasal 9 dan Pasal 10.";
            }

            if ($pegawai->status_hukdis) {
                $errors[] = 'Pensiun APS ditolak: pegawai sedang menjalani hukuman disiplin (status hukdis aktif).';
            }

            if (array_key_exists('alasan_pengajuan', $input) && trim((string) $input['alasan_pengajuan']) === '') {
                $errors[] = 'Alasan pengajuan berhenti atas permintaan sendiri wajib diisi.';
            }
        } elseif ($jenisPensiun === PengajuanPensiun::JENIS_UZUR) {
            $warnings[] = 'Pensiun Uzur/Sakit wajib melampirkan Surat Keterangan Tim Penguji Kesehatan Pemerintah yang menyatakan pegawai tidak dapat bekerja lagi dalam semua jabatan negeri (UU No. 11 Tahun 1969 & PP No. 11 Tahun 2017).';
        } elseif ($jenisPensiun === PengajuanPensiun::JENIS_JANDA_DUDA) {
            $warnings[] = 'Pensiun Janda/Duda wajib melampirkan Akta Kematian resmi serta Surat Keterangan Janda/Duda dari instansi berwenang.';
        }

        if ($pegawai->status_hukdis && $jenisPensiun !== PengajuanPensiun::JENIS_APS) {
            $warnings[] = 'Perhatian: Pegawai memiliki catatan hukuman disiplin aktif; verifikasi Surat Keterangan Bebas Hukdis / status proses pidana secara cermat.';
        }

        $keluargaInput = is_array($input['keluarga'] ?? null) ? $input['keluarga'] : [];
        $checklist = $this->generateDocumentChecklist($pegawai, $jenisPensiun, $keluargaInput, $ref);

        $statusEvaluasi = 'ELIGIBLE';
        if (!empty($errors)) {
            $statusEvaluasi = 'AUTO_REJECT';
        } elseif ($requiresManualReview) {
            $statusEvaluasi = 'REVIEW_MANUAL';
        }

        return [
            'eligible' => $statusEvaluasi === 'ELIGIBLE',
            'status_evaluasi' => $statusEvaluasi,
            'bup_usia' => $bupInfo['bup_usia'],
            'dasar_hukum' => $bupInfo['dasar_hukum'],
            'tmt_pensiun' => $tmtTarget?->format('Y-m-d'),
            'tmt_pensiun_formatted' => $tmtTarget?->format('d-m-Y') ?? '-',
            'tanggal_lahir_efektif' => $bupInfo['tanggal_lahir_efektif'],
            'tanggal_lahir_formatted' => $bupInfo['tanggal_lahir_formatted'],
            'usia_saat_ini' => $bupInfo['usia_saat_ini'],
            'masa_kerja' => $masaKerja,
            'radar' => $radar,
            'errors' => array_values(array_unique($errors)),
            'warnings' => array_values(array_unique($warnings)),
            'checklist_dokumen' => $checklist,
            'rujukan_hukum' => [
                'UU Nomor 11 Tahun 1969 tentang Pensiun Pegawai dan Pensiun Janda/Duda Pegawai',
                'UU Nomor 20 Tahun 2023 tentang Aparatur Sipil Negara',
                'PP Nomor 11 Tahun 2017 tentang Manajemen Pegawai Negeri Sipil',
                'UU Nomor 49 Tahun 2009 tentang Peradilan Umum',
                'Peraturan BKN Nomor 3 Tahun 2020 tentang Petunjuk Teknis Pemberhentian PNS',
                'SOP Kepegawaian PN Yogyakarta → PT Yogyakarta → Ditjen Badilum / Biro Kepegawaian MA RI → SIASN BKN',
            ],
        ];
    }

    /**
     * Generator checklist dokumen dinamis berdasarkan kategori jabatan, jenis pensiun, dan susunan keluarga.
     */
    public function generateDocumentChecklist(
        Pegawai $pegawai,
        string $jenisPensiun,
        array $keluarga = [],
        ?Carbon $referenceDate = null
    ): array {
        $ref = ($referenceDate ? $referenceDate->copy() : Carbon::today())->startOfDay();

        $items = [
            ['kode_dokumen' => 'SURAT_PERMOHONAN_PENSIUN', 'nama_dokumen' => 'Surat Permohonan Pensiun', 'keterangan_dokumen' => 'Permohonan resmi yang ditandatangani pemohon/ahli waris.', 'is_wajib' => true],
            ['kode_dokumen' => 'SK_CPNS', 'nama_dokumen' => 'Fotokopi SK CPNS Legalisir', 'keterangan_dokumen' => 'Digunakan sebagai dasar verifikasi TMT CPNS & masa kerja pensiun.', 'is_wajib' => true],
            ['kode_dokumen' => 'SK_PNS', 'nama_dokumen' => 'Fotokopi SK PNS Legalisir', 'keterangan_dokumen' => 'Salinan SK pengangkatan PNS 100%.', 'is_wajib' => true],
            ['kode_dokumen' => 'SK_PANGKAT_TERAKHIR', 'nama_dokumen' => 'SK Kenaikan Pangkat Terakhir', 'keterangan_dokumen' => 'Salinan SK pangkat/golongan terakhir.', 'is_wajib' => true],
            ['kode_dokumen' => 'SK_JABATAN_TERAKHIR', 'nama_dokumen' => 'SK Jabatan Terakhir', 'keterangan_dokumen' => 'Dasar penentuan BUP berdasarkan jabatan terakhir.', 'is_wajib' => true],
            ['kode_dokumen' => 'SK_KGB_TERAKHIR', 'nama_dokumen' => 'SK Kenaikan Gaji Berkala (KGB) Terakhir', 'keterangan_dokumen' => 'Dasar perhitungan gaji pokok terakhir untuk penetapan pensiun.', 'is_wajib' => true],
            ['kode_dokumen' => 'SKP_TERAKHIR', 'nama_dokumen' => 'Dokumen SKP / e-Kinerja 1–2 Tahun Terakhir', 'keterangan_dokumen' => 'Penilaian prestasi kerja PNS terakhir.', 'is_wajib' => true],
            ['kode_dokumen' => 'KARPEG', 'nama_dokumen' => 'Kartu Pegawai (KARPEG)', 'keterangan_dokumen' => 'Salinan KARPEG / KPE.', 'is_wajib' => true],
            ['kode_dokumen' => 'KARTU_TASPEN', 'nama_dokumen' => 'Kartu Peserta Taspen', 'keterangan_dokumen' => 'Salinan Kartu Taspen.', 'is_wajib' => true],
            ['kode_dokumen' => 'KARTU_KELUARGA', 'nama_dokumen' => 'Kartu Keluarga (KK) Terbaru', 'keterangan_dokumen' => 'Untuk verifikasi DPCP dan daftar susunan keluarga.', 'is_wajib' => true],
            ['kode_dokumen' => 'AKTA_NIKAH_STATUS', 'nama_dokumen' => 'Akta Nikah / Surat Keterangan Status Perkawinan', 'keterangan_dokumen' => 'Buku nikah / akta perkawinan atau surat keterangan status perkawinan sah.', 'is_wajib' => true],
            ['kode_dokumen' => 'AKTA_LAHIR_ANAK', 'nama_dokumen' => 'Akta Kelahiran Anak Tertanggung', 'keterangan_dokumen' => 'Wajib jika memiliki anak yang masih menjadi tanggungan.', 'is_wajib' => $this->hasDependentChild($pegawai, $keluarga)],
            ['kode_dokumen' => 'KTP', 'nama_dokumen' => 'Kartu Tanda Penduduk (KTP)', 'keterangan_dokumen' => 'KTP pemohon / penerima pensiun.', 'is_wajib' => true],
            ['kode_dokumen' => 'NPWP', 'nama_dokumen' => 'Nomor Pokok Wajib Pajak (NPWP)', 'keterangan_dokumen' => 'Kartu NPWP aktif.', 'is_wajib' => true],
            ['kode_dokumen' => 'BUKU_REKENING_BANK', 'nama_dokumen' => 'Buku Rekening Bank Pembayaran Taspen', 'keterangan_dokumen' => 'Halaman depan buku tabungan aktif atas nama penerima pensiun.', 'is_wajib' => true],
            ['kode_dokumen' => 'PAS_FOTO', 'nama_dokumen' => 'Pas Foto Resmi Terbaru (PDF)', 'keterangan_dokumen' => 'Pas foto latar belakang resmi dalam format PDF.', 'is_wajib' => true],
            ['kode_dokumen' => 'SURAT_BEBAS_HUKDIS', 'nama_dokumen' => 'Surat Keterangan Tidak Pernah Dijatuhi Hukuman Disiplin', 'keterangan_dokumen' => 'Diterbitkan pejabat berwenang PN Yogyakarta.', 'is_wajib' => true],
            ['kode_dokumen' => 'SURAT_BEBAS_PIDANA', 'nama_dokumen' => 'Surat Pernyataan Tidak Sedang Menjalani Proses Pidana', 'keterangan_dokumen' => 'Dapat digenerate dari modul PDF sistem ini.', 'is_wajib' => true],
        ];

        // Tambahan kondisional kategori Hakim
        if ($pegawai->kategori_jabatan_efektif === 'HAKIM') {
            $items[] = [
                'kode_dokumen' => 'SK_PENGANGKATAN_HAKIM_PERTAMA',
                'nama_dokumen' => 'SK Pengangkatan Pertama Sebagai Hakim',
                'keterangan_dokumen' => 'Wajib khusus Hakim definitif (PP/UU Peradilan Umum & Ditjen Badilum).',
                'is_wajib' => true,
            ];
        }

        // Tambahan kondisional jenis pensiun
        if ($jenisPensiun === PengajuanPensiun::JENIS_APS) {
            $items[] = [
                'kode_dokumen' => 'SURAT_PERNYATAAN_ALASAN_APS',
                'nama_dokumen' => 'Surat Pernyataan Alasan Mengajukan Permintaan Berhenti Sendiri (APS)',
                'keterangan_dokumen' => 'Wajib untuk Pensiun APS sesuai UU No. 11 Tahun 1969 Pasal 9 & 10.',
                'is_wajib' => true,
            ];
        }

        if ($jenisPensiun === PengajuanPensiun::JENIS_UZUR) {
            $items[] = [
                'kode_dokumen' => 'SURAT_TIM_PENGUJI_KESEHATAN',
                'nama_dokumen' => 'Surat Keterangan Tim Penguji Kesehatan Pemerintah',
                'keterangan_dokumen' => 'Wajib bagi Pensiun Uzur/Sakit yang menerangkan ketidakcakapan jasmani/rohani.',
                'is_wajib' => true,
            ];
        }

        if ($jenisPensiun === PengajuanPensiun::JENIS_JANDA_DUDA) {
            $items[] = [
                'kode_dokumen' => 'AKTA_KEMATIAN',
                'nama_dokumen' => 'Akta Kematian Resmi (Dukcapil)',
                'keterangan_dokumen' => 'Wajib untuk pengajuan Pensiun Janda/Duda.',
                'is_wajib' => true,
            ];
            $items[] = [
                'kode_dokumen' => 'SURAT_KETERANGAN_JANDA_DUDA',
                'nama_dokumen' => 'Surat Keterangan Janda / Duda dari Instansi Berwenang',
                'keterangan_dokumen' => 'Diterbitkan lurah/kepala desa atau instansi berwenang.',
                'is_wajib' => true,
            ];
        }

        // Tambahan kondisional anak berusia 21-25 tahun
        if ($this->hasChildAged21To25($keluarga, $ref)) {
            $items[] = [
                'kode_dokumen' => 'SURAT_KETERANGAN_KULIAH_ANAK',
                'nama_dokumen' => 'Surat Keterangan Masih Sekolah / Kuliah & Belum Menikah (Anak Usia 21–25 Tahun)',
                'keterangan_dokumen' => 'Wajib dilampirkan untuk anak tertanggung berusia 21 s.d. 25 tahun agar tetap masuk DPCP.',
                'is_wajib' => true,
            ];
        }

        return $items;
    }

    /**
     * Resolusi aturan BUP secara terstruktur dari tabel ref_bup_pensiun.
     */
    private function resolveBupRule(Pegawai $pegawai): array
    {
        // Jika administrator telah menetapkan override BUP resmi pada data pegawai
        if (!empty($pegawai->bup_usia_tahun)) {
            return [
                'kode_aturan' => 'OVERRIDE_PEGAWAI',
                'usia_bup' => (int) $pegawai->bup_usia_tahun,
                'dasar_hukum' => $pegawai->dasar_hukum_bup ?: 'Penetapan BUP Resmi Administrator Kepegawaian',
                'status_aturan' => RefBupPensiun::STATUS_AKTIF,
                'catatan_aturan' => 'Menggunakan penetapan BUP khusus pada profil pegawai.',
            ];
        }

        $rules = RefBupPensiun::aktif()->orderBy('prioritas')->get();
        $kategori = $pegawai->kategori_jabatan_efektif;
        $jabatanLower = strtolower((string) $pegawai->jabatan);
        $jenjangJft = $this->resolveJenjangJft($pegawai);

        foreach ($rules as $rule) {
            if (!empty($rule->kategori_jabatan) && $rule->kategori_jabatan !== $kategori) {
                continue;
            }

            if (!empty($rule->jenjang_jft) && $rule->jenjang_jft !== $jenjangJft) {
                continue;
            }

            if (!empty($rule->kata_kunci_jabatan)) {
                $keywords = array_filter(array_map('trim', explode(',', strtolower($rule->kata_kunci_jabatan))));
                $matched = false;
                foreach ($keywords as $kw) {
                    if ($kw !== '' && str_contains($jabatanLower, $kw)) {
                        $matched = true;
                        break;
                    }
                }
                if (!$matched) {
                    continue;
                }
            }

            return [
                'kode_aturan' => $rule->kode_aturan,
                'usia_bup' => (int) $rule->usia_bup,
                'dasar_hukum' => $rule->dasar_hukum,
                'status_aturan' => $rule->status_aturan,
                'catatan_aturan' => $rule->catatan_aturan,
            ];
        }

        return [
            'kode_aturan' => 'FALLBACK_REVIEW',
            'usia_bup' => 58,
            'dasar_hukum' => 'Pasal 239 PP No. 11 Tahun 2017 jo. UU No. 20 Tahun 2023 (Fallback)',
            'status_aturan' => RefBupPensiun::STATUS_REVIEW_MANUAL,
            'catatan_aturan' => 'Tidak ada aturan spesifik pada tabel ref_bup_pensiun yang cocok; harap validasi manual.',
        ];
    }

    private function resolveJenjangJft(Pegawai $pegawai): ?string
    {
        if (!empty($pegawai->jenjang_jft)) {
            return strtoupper($pegawai->jenjang_jft);
        }

        if ($pegawai->kategori_jabatan_efektif !== 'JFT') {
            return null;
        }

        $jab = strtolower((string) $pegawai->jabatan);

        return match (true) {
            str_contains($jab, 'ahli utama') => 'AHLI_UTAMA',
            str_contains($jab, 'ahli madya') => 'AHLI_MADYA',
            str_contains($jab, 'ahli muda') => 'AHLI_MUDA',
            str_contains($jab, 'ahli pertama') || str_contains($jab, 'pertama') => 'AHLI_PERTAMA',
            default => 'KETERAMPILAN',
        };
    }

    private function hasDependentChild(Pegawai $pegawai, array $keluarga): bool
    {
        if (($pegawai->jumlah_anak_tertanggung ?? 0) > 0) {
            return true;
        }

        foreach ($keluarga as $anggota) {
            if (strtoupper((string) ($anggota['hubungan'] ?? '')) === 'ANAK') {
                return true;
            }
        }

        return false;
    }

    private function hasChildAged21To25(array $keluarga, Carbon $referenceDate): bool
    {
        foreach ($keluarga as $anggota) {
            if (strtoupper((string) ($anggota['hubungan'] ?? '')) !== 'ANAK') {
                continue;
            }

            if (empty($anggota['tanggal_lahir'])) {
                continue;
            }

            try {
                $usia = Carbon::parse($anggota['tanggal_lahir'])->startOfDay()->diffInYears($referenceDate);
                if ($usia >= 21 && $usia <= 25) {
                    return true;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return false;
    }
}
