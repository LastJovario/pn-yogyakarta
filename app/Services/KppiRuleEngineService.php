<?php

namespace App\Services;

use App\Models\Pegawai;
use App\Models\RefAturanKppi;
use Carbon\Carbon;

class KppiRuleEngineService
{
    public const INTERNAL_BUFFER_DAYS = 14;

    public const VALID_SKP_PREDIKAT = [
        'Baik',
        'Sangat Baik',
    ];

    public const SKP_OPTIONS = [
        'Sangat Baik',
        'Baik',
        'Butuh Perbaikan',
        'Kurang',
        'Sangat Kurang',
    ];

    public const PANGKAT_BY_GOLONGAN = [
        'I/a' => 'Juru Muda',
        'I/b' => 'Juru Muda Tingkat I',
        'I/c' => 'Juru',
        'I/d' => 'Juru Tingkat I',
        'II/a' => 'Pengatur Muda',
        'II/b' => 'Pengatur Muda Tingkat I',
        'II/c' => 'Pengatur',
        'II/d' => 'Pengatur Tingkat I',
        'III/a' => 'Penata Muda',
        'III/b' => 'Penata Muda Tingkat I',
        'III/c' => 'Penata',
        'III/d' => 'Penata Tingkat I',
        'IV/a' => 'Pembina',
        'IV/b' => 'Pembina Tingkat I',
        'IV/c' => 'Pembina Utama Muda',
        'IV/d' => 'Pembina Utama Madya',
        'IV/e' => 'Pembina Utama',
    ];

    public function getUrutanGolongan(?string $golongan): int
    {
        return Pegawai::GOLONGAN_ORDER[(string) $golongan] ?? 0;
    }

    public function getPangkatByGolongan(?string $golongan): string
    {
        return self::PANGKAT_BY_GOLONGAN[(string) $golongan] ?? '-';
    }

    /**
     * Cari aturan aktif paling spesifik berdasarkan kategori, jenjang, pembiayaan, dan golongan asal.
     */
    public function findActiveRule(
        ?string $kategoriJabatan,
        string $jenjangPendidikan,
        ?string $jenisPembiayaan,
        ?string $golonganAsal = null
    ): ?RefAturanKppi {
        $candidates = RefAturanKppi::aktif()
            ->where('jenjang_pendidikan', $jenjangPendidikan)
            ->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        $urutanAsal = $this->getUrutanGolongan($golonganAsal);

        $scored = $candidates->filter(function (RefAturanKppi $rule) use ($kategoriJabatan, $jenisPembiayaan) {
            $kategoriOk = is_null($rule->kategori_jabatan) || $rule->kategori_jabatan === $kategoriJabatan;
            $pembiayaanOk = is_null($rule->jenis_pembiayaan) || $rule->jenis_pembiayaan === $jenisPembiayaan;

            return $kategoriOk && $pembiayaanOk;
        })->sortByDesc(function (RefAturanKppi $rule) use ($kategoriJabatan, $jenisPembiayaan, $urutanAsal) {
            $score = 0;

            if ($rule->kategori_jabatan === $kategoriJabatan && !is_null($rule->kategori_jabatan)) {
                $score += 40;
            }
            if ($rule->jenis_pembiayaan === $jenisPembiayaan && !is_null($rule->jenis_pembiayaan)) {
                $score += 20;
            }
            if ($urutanAsal > 0 && $urutanAsal >= $rule->urutan_golongan_asal) {
                $maxOk = is_null($rule->urutan_max_golongan_asal) || $urutanAsal <= $rule->urutan_max_golongan_asal;
                if ($maxOk) {
                    $score += 10;
                }
            }

            return $score;
        });

        return $scored->first();
    }

    /**
     * Kalkulator periode TMT tanggal 1 setiap bulan (Peraturan BKN Nomor 4 Tahun 2025)
     * dengan mempertimbangkan buffer internal PN Yogyakarta minimal 14 hari kalender
     * serta masa kerja 12 bulan pada tanggal TMT usulan.
     */
    public function calculateEligibleTmtPeriods(
        Pegawai $pegawai,
        ?Carbon $referenceDate = null,
        int $count = 12,
        int $bufferDays = self::INTERNAL_BUFFER_DAYS
    ): array {
        $ref = ($referenceDate ? $referenceDate->copy() : Carbon::today())->startOfDay();
        $minReadyDate = $ref->copy()->addDays($bufferDays);

        // TMT pertama harus tanggal 1 yang >= minReadyDate (tidak boleh bulan berjalan bila buffer belum tercapai)
        $firstByBuffer = $minReadyDate->day === 1
            ? $minReadyDate->copy()
            : $minReadyDate->copy()->addMonthNoOverflow()->startOfMonth();

        // Pastikan juga masa kerja 12 bulan pada TMT pangkat terakhir (dan jabatan terakhir untuk Hakim)
        $minByTenure = $firstByBuffer->copy();
        $reasons = [
            "Periode TMT berlaku setiap tanggal 1 setiap bulan (Peraturan BKN Nomor 4 Tahun 2025) dengan buffer verifikasi internal PN Yogyakarta minimal {$bufferDays} hari kalender (siap berkas paling cepat {$minReadyDate->format('d-m-Y')}).",
        ];

        if ($pegawai->tmt_pangkat_terakhir) {
            $eligiblePangkatDate = Carbon::parse($pegawai->tmt_pangkat_terakhir)->addMonths(12)->startOfDay();
            $eligiblePangkatTmt = $eligiblePangkatDate->day === 1
                ? $eligiblePangkatDate->copy()
                : $eligiblePangkatDate->copy()->addMonthNoOverflow()->startOfMonth();

            if ($eligiblePangkatTmt->gt($minByTenure)) {
                $minByTenure = $eligiblePangkatTmt;
                $reasons[] = "Disesuaikan ke {$eligiblePangkatTmt->format('d-m-Y')} agar masa kerja dalam pangkat terakhir mencapai minimal 12 bulan.";
            }
        }

        if ($pegawai->kategori_jabatan_efektif === 'HAKIM' && $pegawai->tmt_jabatan_terakhir) {
            $eligibleJabatanDate = Carbon::parse($pegawai->tmt_jabatan_terakhir)->addMonths(12)->startOfDay();
            $eligibleJabatanTmt = $eligibleJabatanDate->day === 1
                ? $eligibleJabatanDate->copy()
                : $eligibleJabatanDate->copy()->addMonthNoOverflow()->startOfMonth();

            if ($eligibleJabatanTmt->gt($minByTenure)) {
                $minByTenure = $eligibleJabatanTmt;
                $reasons[] = "Disesuaikan ke {$eligibleJabatanTmt->format('d-m-Y')} agar masa jabatan Hakim definitif mencapai minimal 12 bulan.";
            }
        }

        $options = [];
        $bulanIndo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        for ($i = 0; $i < $count; $i++) {
            $tmt = $minByTenure->copy()->addMonthsNoOverflow($i)->startOfMonth();
            $options[] = [
                'value' => $tmt->format('Y-m-d'),
                'label' => '1 ' . $bulanIndo[$tmt->month] . ' ' . $tmt->year,
            ];
        }

        return [
            'earliest_tmt' => $options[0]['value'] ?? null,
            'earliest_tmt_label' => $options[0]['label'] ?? null,
            'min_ready_date' => $minReadyDate->format('Y-m-d'),
            'options' => $options,
            'reason' => implode(' ', $reasons),
        ];
    }

    /**
     * Evaluasi menyeluruh kelayakan KPPI berdasarkan regulasi aktif.
     */
    public function evaluate(Pegawai $pegawai, array $input, ?Carbon $referenceDate = null): array
    {
        $now = ($referenceDate ? $referenceDate->copy() : Carbon::today())->startOfDay();
        $kategori = $pegawai->kategori_jabatan_efektif;
        $jenjang = (string) ($input['jenjang_ijazah_baru'] ?? '');
        $pembiayaan = (string) ($input['jenis_pembiayaan'] ?? 'IZIN_BELAJAR');
        $skp1 = (string) ($input['nilai_skp_tahun_1'] ?? $pegawai->nilai_skp_tahun_1 ?? '');
        $skp2 = (string) ($input['nilai_skp_tahun_2'] ?? $pegawai->nilai_skp_tahun_2 ?? '');
        $pakMemenuhi = (bool) ($input['pak_memenuhi'] ?? false);
        $periodeTmtInput = $input['periode_tmt_usulan'] ?? null;

        $errors = [];
        $warnings = [];
        $dasarHukum = [
            'PP Nomor 99 Tahun 2000 jo. PP Nomor 12 Tahun 2002 Pasal 18 (Kenaikan Pangkat Pilihan Penyesuaian Ijazah)',
            'Peraturan Kepala BKN Nomor 33 Tahun 2011 (Kenaikan Pangkat bagi PNS yang Memperoleh STTB/Ijazah)',
            'Peraturan BKN Nomor 4 Tahun 2025 (Periodisasi Kenaikan Pangkat 12 Kali Setahun setiap Tanggal 1)',
            'Surat Edaran Kepala BKN Nomor 10 Tahun 2024 (Pedoman Ujian Penyesuaian Kenaikan Pangkat / UPKP)',
        ];

        $urutanSaatIni = $pegawai->urutan_golongan_efektif;
        $redirectPencantumanGelar = false;

        // 1. Cek status pegawai (harus PNS aktif)
        if ($pegawai->status_pegawai !== 'PNS' || !$pegawai->status_aktif) {
            $errors[] = 'Pengajuan KPPI hanya diperuntukkan bagi PNS yang berstatus aktif. Pegawai saat ini berstatus ' . $pegawai->status_pegawai . ($pegawai->status_aktif ? '' : ' (Non-Aktif)') . '.';
        }

        // 2. Cari aturan aktif
        $rule = $this->findActiveRule($kategori, $jenjang, $pembiayaan, $pegawai->golongan);

        if (!$rule) {
            $errors[] = 'Jenjang ijazah baru tidak teridentifikasi pada matriks aturan KPPI aktif. Silakan hubungi operator kepegawaian untuk review manual.';
        } elseif ($rule->status_aturan !== 'AKTIF') {
            $errors[] = 'Aturan KPPI untuk kombinasi ini berstatus REVIEW_MANUAL dan tidak dapat langsung disetujui secara otomatis.';
        }

        $targetGolongan = $rule?->golongan_tujuan;
        $targetUrutan = $rule?->urutan_golongan_tujuan ?? 0;

        // 3. Cek golongan saat ini vs target golongan
        if ($rule && $urutanSaatIni > 0) {
            if ($urutanSaatIni >= $targetUrutan) {
                $redirectPencantumanGelar = true;
                $errors[] = "Golongan ruang saat ini ({$pegawai->golongan}) sudah sama atau lebih tinggi dari target golongan KPPI ({$targetGolongan}). Silakan mengajukan proses Pencantuman Gelar, bukan KPPI.";
            } elseif ($urutanSaatIni < $rule->urutan_golongan_asal) {
                $errors[] = "Golongan ruang saat ini ({$pegawai->golongan}) belum memenuhi golongan minimal asal ({$rule->min_golongan_asal}) untuk penyesuaian ijazah jenjang tersebut sesuai Perka BKN No. 33 Tahun 2011.";
            } elseif (!is_null($rule->urutan_max_golongan_asal) && $urutanSaatIni > $rule->urutan_max_golongan_asal) {
                $errors[] = "Golongan ruang saat ini ({$pegawai->golongan}) melampaui rentang golongan asal aturan aktif ({$rule->min_golongan_asal} s.d. {$rule->max_golongan_asal}).";
            }
        } elseif ($urutanSaatIni === 0) {
            $errors[] = 'Golongan ruang pegawai belum valid atau belum terdaftar dalam rentang I/a s.d. IV/e.';
        }

        // 4. Cek masa kerja dalam pangkat terakhir minimal 12 bulan (Perka BKN 33/2011)
        $minMasaKerjaBulan = $rule?->min_masa_kerja_bulan ?? 12;
        $masaKerjaPangkatBulan = null;
        if (!$pegawai->tmt_pangkat_terakhir) {
            $errors[] = 'Data TMT Pangkat Terakhir pegawai belum diisi sehingga masa kerja pangkat minimal 12 bulan tidak dapat diverifikasi.';
        } else {
            $tmtPangkat = Carbon::parse($pegawai->tmt_pangkat_terakhir)->startOfDay();
            $masaKerjaPangkatBulan = $tmtPangkat->gt($now) ? 0 : (int) floor($tmtPangkat->diffInMonths($now));
            if ($masaKerjaPangkatBulan < $minMasaKerjaBulan) {
                $errors[] = "Masa kerja dalam pangkat terakhir baru {$masaKerjaPangkatBulan} bulan (minimal {$minMasaKerjaBulan} bulan terhitung sejak TMT pangkat terakhir {$tmtPangkat->format('d-m-Y')}).";
            }
        }

        // 5. Cek SKP / e-Kinerja 2 tahun terakhir minimal "Baik"
        if (!in_array($skp1, self::VALID_SKP_PREDIKAT, true)) {
            $errors[] = 'Nilai SKP/e-Kinerja Tahun Ke-1 (' . ($skp1 ?: 'Kosong') . ') belum memenuhi predikat minimal "Baik".';
        }
        if (!in_array($skp2, self::VALID_SKP_PREDIKAT, true)) {
            $errors[] = 'Nilai SKP/e-Kinerja Tahun Ke-2 (' . ($skp2 ?: 'Kosong') . ') belum memenuhi predikat minimal "Baik".';
        }

        // 6. Cek status hukuman disiplin
        if ($pegawai->status_hukdis) {
            $errors[] = 'Pegawai sedang tercatat menjalani hukuman disiplin (status hukdis aktif), sehingga tidak memenuhi syarat pengajuan KPPI.';
        }

        // 7. Aturan khusus per kategori jabatan
        $wajibUpkp = $rule ? (bool) $rule->wajib_upkp : true;
        $wajibPak = $rule ? (bool) $rule->wajib_pak : false;
        $wajibUraianTugas = $rule ? (bool) $rule->wajib_uraian_tugas : true;

        if ($kategori === 'HAKIM') {
            $dasarHukum[] = 'PP Nomor 41 Tahun 2002 dan Surat Ditjen Badilum Nomor 1550/DJU/Kp4.1.3/IX/2025 (Ketentuan Kenaikan Pangkat Hakim)';

            $jabatanLower = strtolower((string) $pegawai->jabatan);
            if (str_contains($jabatanLower, 'calon') || str_contains($jabatanLower, 'cakim')) {
                $errors[] = 'Pengajuan KPPI kategori Hakim hanya berlaku bagi Hakim definitif (bukan Calon Hakim / Cakim). Silakan menunggu Kenaikan Pangkat Reguler (4 tahun sejak CPNS) dan mengajukan Pencantuman Gelar.';
            }

            $minJabatanBulan = $rule?->min_masa_jabatan_bulan ?? 12;
            if (!$pegawai->tmt_jabatan_terakhir) {
                $errors[] = 'Data TMT Jabatan Hakim Terakhir belum diisi untuk memverifikasi masa jabatan definitif minimal 12 bulan.';
            } else {
                $tmtJabatan = Carbon::parse($pegawai->tmt_jabatan_terakhir)->startOfDay();
                $masaJabatanBulan = $tmtJabatan->gt($now) ? 0 : (int) floor($tmtJabatan->diffInMonths($now));
                if ($masaJabatanBulan < $minJabatanBulan) {
                    $errors[] = "Masa jabatan Hakim definitif baru {$masaJabatanBulan} bulan (minimal {$minJabatanBulan} bulan). Silakan menunggu Kenaikan Pangkat Reguler (4 tahun sejak CPNS) disertai Pencantuman Gelar.";
                }
            }

            if ($jenjang === 'S3' && $rule && !$rule->wajib_upkp) {
                $warnings[] = 'Catatan Hakim S-3: Pengecualian STL UPKP mengikuti aturan aktif instansi (Surat Ditjen Badilum Nomor 1550/DJU/Kp4.1.3/IX/2025). Operator kepegawaian tetap wajib memverifikasi kelengkapan berkas ijazah dan SK jabatan definitif.';
            }
        } elseif ($kategori === 'JFT') {
            $dasarHukum[] = 'PermenPANRB Nomor 1 Tahun 2023 (Jabatan Fungsional & Integrasi Penilaian Angka Kredit / PAK)';
            $wajibPak = true;
            $warnings[] = 'Catatan JFT: Kenaikan pangkat penyesuaian ijazah menaikkan golongan ruang, namun tidak otomatis menaikkan jenjang jabatan fungsional tanpa uji kompetensi dan formasi.';

            if ($pembiayaan === 'TUGAS_BELAJAR_APBN') {
                $wajibUpkp = false;
            } elseif ($pakMemenuhi) {
                $wajibUpkp = false;
                $warnings[] = 'Pegawai JFT menyatakan Angka Kredit (PAK) kumulatif telah memenuhi syarat golongan tujuan; operator kepegawaian wajib memverifikasi dokumen PAK asli.';
            } else {
                $wajibUpkp = true;
            }
        } else {
            // PELAKSANA & STRUKTURAL
            $wajibUraianTugas = true;
            if ($pembiayaan === 'TUGAS_BELAJAR_APBN') {
                $wajibUpkp = false;
            } elseif ($pembiayaan === 'IZIN_BELAJAR') {
                $wajibUpkp = $rule ? (bool) $rule->wajib_upkp : true;
            }
        }

        // 8. Kalkulasi periode TMT tanggal 1 (Perban BKN No. 4 Tahun 2025)
        $tmtCalc = $this->calculateEligibleTmtPeriods($pegawai, $now);

        if (!empty($periodeTmtInput)) {
            try {
                $selectedTmt = Carbon::parse($periodeTmtInput)->startOfDay();
                if ($selectedTmt->day !== 1) {
                    $errors[] = 'Periode TMT usulan wajib jatuh pada tanggal 1 sesuai Peraturan BKN Nomor 4 Tahun 2025.';
                } elseif (!empty($tmtCalc['earliest_tmt']) && $selectedTmt->lt(Carbon::parse($tmtCalc['earliest_tmt']))) {
                    $errors[] = "Periode TMT usulan ({$selectedTmt->format('d-m-Y')}) lebih awal dari periode TMT valid terdekat ({$tmtCalc['earliest_tmt_label']}) berdasarkan buffer verifikasi internal minimal " . self::INTERNAL_BUFFER_DAYS . ' hari dan syarat masa kerja.';
                }
            } catch (\Throwable $e) {
                $errors[] = 'Format tanggal periode TMT usulan tidak valid.';
            }
        }

        if ($rule && !empty($rule->catatan_aturan)) {
            $warnings[] = 'Catatan Aturan Aktif: ' . $rule->catatan_aturan;
        }

        $dasarHukum[] = 'Alur Kepegawaian: Pengadilan Negeri Yogyakarta → Pengadilan Tinggi Yogyakarta → Ditjen Badilum / Biro Kepegawaian MA RI → SIASN BKN';

        // 9. Generate checklist dokumen dinamis
        $checklist = $this->generateDocumentChecklist(
            kategoriJabatan: $kategori,
            jenjangPendidikan: $jenjang,
            jenisPembiayaan: $pembiayaan,
            wajibUpkp: $wajibUpkp,
            wajibPak: $wajibPak,
            wajibUraianTugas: $wajibUraianTugas
        );

        $eligible = empty($errors);
        $statusEvaluasi = $eligible
            ? 'ELIGIBLE'
            : (($rule && $rule->status_aturan === 'REVIEW_MANUAL') ? 'REVIEW_MANUAL' : 'AUTO_REJECT');

        return [
            'eligible' => $eligible,
            'status_evaluasi' => $statusEvaluasi,
            'redirect_pencantuman_gelar' => $redirectPencantumanGelar,
            'errors' => array_values(array_unique($errors)),
            'warnings' => array_values(array_unique($warnings)),
            'pegawai' => [
                'id' => $pegawai->id,
                'nip' => $pegawai->nip,
                'nip_formatted' => $pegawai->nip_formatted,
                'nama_lengkap' => $pegawai->nama_lengkap,
                'kategori_jabatan' => $kategori,
                'jabatan' => $pegawai->jabatan,
                'unit_kerja' => $pegawai->unit_kerja,
                'pangkat' => $pegawai->pangkat,
                'golongan' => $pegawai->golongan,
                'urutan_golongan' => $urutanSaatIni,
                'tmt_pangkat_terakhir' => $pegawai->tmt_pangkat_terakhir?->format('Y-m-d'),
                'tmt_jabatan_terakhir' => $pegawai->tmt_jabatan_terakhir?->format('Y-m-d'),
                'masa_kerja_pangkat_bulan' => $masaKerjaPangkatBulan,
                'status_hukdis' => (bool) $pegawai->status_hukdis,
            ],
            'aturan' => $rule ? [
                'id' => $rule->id,
                'jenjang_pendidikan' => $rule->jenjang_pendidikan,
                'min_golongan_asal' => $rule->min_golongan_asal,
                'golongan_tujuan' => $rule->golongan_tujuan,
                'dasar_hukum' => $rule->dasar_hukum,
                'status_aturan' => $rule->status_aturan,
            ] : null,
            'target_golongan' => $targetGolongan,
            'target_pangkat' => $targetGolongan ? $this->getPangkatByGolongan($targetGolongan) : null,
            'wajib_upkp' => $wajibUpkp,
            'wajib_pak' => $wajibPak,
            'wajib_uraian_tugas' => $wajibUraianTugas,
            'tmt_options' => $tmtCalc['options'],
            'earliest_tmt' => $tmtCalc['earliest_tmt'],
            'earliest_tmt_label' => $tmtCalc['earliest_tmt_label'],
            'tmt_reason' => $tmtCalc['reason'],
            'checklist_dokumen' => $checklist,
            'dasar_hukum' => array_values(array_unique($dasarHukum)),
        ];
    }

    /**
     * Generator checklist dokumen dinamis berdasarkan kategori jabatan, jenjang, pembiayaan, dan hasil evaluasi.
     */
    public function generateDocumentChecklist(
        string $kategoriJabatan,
        string $jenjangPendidikan,
        string $jenisPembiayaan,
        bool $wajibUpkp,
        bool $wajibPak,
        bool $wajibUraianTugas
    ): array {
        $items = [
            [
                'kode_dokumen' => 'IJAZAH_LEGALISIR',
                'nama_dokumen' => 'Fotokopi Ijazah / STTB Legalisir Basah',
                'keterangan_dokumen' => 'Legalisir resmi oleh pejabat berwenang perguruan tinggi / sekolah sesuai jenjang ' . (RefAturanKppi::jenjangOptions()[$jenjangPendidikan] ?? $jenjangPendidikan) . '.',
                'is_wajib' => true,
            ],
            [
                'kode_dokumen' => 'TRANSKRIP_NILAI',
                'nama_dokumen' => 'Transkrip Nilai Legalisir',
                'keterangan_dokumen' => 'Salinan transkrip nilai akademik yang telah dilegalisir resmi.',
                'is_wajib' => true,
            ],
            [
                'kode_dokumen' => 'AKREDITASI_PRODI',
                'nama_dokumen' => 'Sertifikat Akreditasi Program Studi & PDDikti',
                'keterangan_dokumen' => 'Bukti akreditasi prodi saat kelulusan serta tangkapan layar verifikasi PDDikti.',
                'is_wajib' => true,
            ],
            [
                'kode_dokumen' => 'SK_PANGKAT_TERAKHIR',
                'nama_dokumen' => 'SK Kenaikan Pangkat Terakhir',
                'keterangan_dokumen' => 'Salinan SK pangkat/golongan terakhir yang sah.',
                'is_wajib' => true,
            ],
            [
                'kode_dokumen' => 'SK_JABATAN_TERAKHIR',
                'nama_dokumen' => $kategoriJabatan === 'HAKIM'
                    ? 'SK Pengangkatan / Penempatan Jabatan Hakim Definitif'
                    : 'SK Jabatan Terakhir / SK Penempatan',
                'keterangan_dokumen' => $kategoriJabatan === 'HAKIM'
                    ? 'Membuktikan status Hakim definitif (bukan Cakim) dengan masa jabatan minimal 12 bulan.'
                    : 'SK jabatan terakhir yang masih berlaku.',
                'is_wajib' => true,
            ],
            [
                'kode_dokumen' => 'SKP_2_TAHUN',
                'nama_dokumen' => 'Dokumen SKP / e-Kinerja 2 Tahun Terakhir',
                'keterangan_dokumen' => 'Gabungan penilaian kinerja 2 tahun terakhir dengan predikat minimal Baik.',
                'is_wajib' => true,
            ],
            [
                'kode_dokumen' => 'SURAT_BEBAS_HUKDIS',
                'nama_dokumen' => 'Surat Keterangan Tidak Sedang Menjalani Hukuman Disiplin',
                'keterangan_dokumen' => 'Diterbitkan pejabat kepegawaian / pimpinan satker PN Yogyakarta.',
                'is_wajib' => true,
            ],
        ];

        // Dokumen pembiayaan (Izin Belajar vs Tugas Belajar)
        if ($jenisPembiayaan === 'TUGAS_BELAJAR_APBN') {
            $items[] = [
                'kode_dokumen' => 'SK_TUGAS_BELAJAR',
                'nama_dokumen' => 'SK Tugas Belajar (APBN / Beasiswa Negara)',
                'keterangan_dokumen' => 'Dasar pengecualian kewajiban STL UPKP sesuai Perka BKN No. 33/2011.',
                'is_wajib' => true,
            ];
        } elseif ($jenisPembiayaan === 'IZIN_BELAJAR') {
            $items[] = [
                'kode_dokumen' => 'SURAT_IZIN_BELAJAR',
                'nama_dokumen' => 'Surat Izin Belajar / Tugas Belajar Mandiri',
                'keterangan_dokumen' => 'Surat izin belajar yang diterbitkan pejabat berwenang sebelum/selama pendidikan.',
                'is_wajib' => true,
            ];
        } else {
            $items[] = [
                'kode_dokumen' => 'BUKTI_IJAZAH_PRA_CPNS',
                'nama_dokumen' => 'SK CPNS & Keterangan Ijazah Sebelum Pengangkatan CPNS',
                'keterangan_dokumen' => 'Menunjukkan ijazah telah diperoleh sebelum pengangkatan CPNS.',
                'is_wajib' => true,
            ];
        }

        // Dokumen khusus: STL UPKP (hanya bila wajib berdasarkan evaluasi)
        if ($wajibUpkp) {
            $items[] = [
                'kode_dokumen' => 'STL_UPKP',
                'nama_dokumen' => 'Surat Tanda Lulus Ujian Penyesuaian Kenaikan Pangkat (STL UPKP)',
                'keterangan_dokumen' => 'Wajib dilampirkan berdasarkan SE Kepala BKN Nomor 10 Tahun 2024 & aturan aktif.',
                'is_wajib' => true,
            ];
        }

        // Dokumen khusus: PAK (hanya untuk JFT)
        if ($wajibPak) {
            $items[] = [
                'kode_dokumen' => 'PAK_TERBARU',
                'nama_dokumen' => 'Penilaian Angka Kredit (PAK) Integrasi / Konversi Terbaru',
                'keterangan_dokumen' => 'Wajib bagi Pejabat Fungsional Tertentu sesuai PermenPANRB Nomor 1 Tahun 2023.',
                'is_wajib' => true,
            ];
        }

        // Dokumen khusus: Surat Keterangan Uraian Tugas (wajib untuk Pelaksana & Struktural / sesuai aturan)
        if ($wajibUraianTugas) {
            $items[] = [
                'kode_dokumen' => 'SURAT_URAIAN_TUGAS',
                'nama_dokumen' => 'Surat Keterangan Uraian Tugas yang Ditandatangani Pimpinan',
                'keterangan_dokumen' => 'Membuktikan relevansi bidang pendidikan/ijazah baru dengan uraian tugas jabatan di PN Yogyakarta.',
                'is_wajib' => true,
            ];
        }

        // Dokumen pengantar satker (opsional saat draft, disiapkan operator/pimpinan saat pengiriman ke PT Yogyakarta)
        $items[] = [
            'kode_dokumen' => 'SURAT_PENGANTAR_SATKER',
            'nama_dokumen' => 'Surat Pengantar Usul KPPI ke Ketua Pengadilan Tinggi Yogyakarta',
            'keterangan_dokumen' => 'Dapat digenerate otomatis oleh Operator Kepegawaian PN Yogyakarta dan diunggah setelah ditandatangani.',
            'is_wajib' => false,
        ];

        return $items;
    }
}
