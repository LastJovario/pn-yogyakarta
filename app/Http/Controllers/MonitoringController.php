<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\RefGajiPns;
use App\Services\PensiunRuleEngineService;
use App\Services\SuratDocxGeneratorService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MonitoringController extends Controller
{
    /**
     * Halaman Monitoring Kenaikan Gaji Berkala (KGB)
     */
    public function kgb(Request $request)
    {
        $filter = $request->get('filter', 'semua');
        $today = Carbon::today();

        $allPegawai = Pegawai::aktif()->orderBy('nama_lengkap', 'asc')->get();

        $monitoredData = $allPegawai->map(function ($p) use ($today) {
            $tmtLama = $p->tmt_kgb_terakhir ? Carbon::parse($p->tmt_kgb_terakhir) : null;
            $nextKgb = $p->next_kgb_date;
            $mkgBaruThn = ($p->mkg_tahun_terakhir ?? 0) + 2;
            $refGajiBaru = RefGajiPns::cariGaji($p->golongan, $mkgBaruThn);

            $gajiLama = (float) ($p->gaji_pokok_terakhir ?? 0);
            $gajiBaru = $refGajiBaru ? (float) $refGajiBaru->gaji_pokok : $gajiLama;
            $kenaikanGaji = max(0, $gajiBaru - $gajiLama);

            // Tentukan status jatuh tempo KGB
            $statusKgb = 'belum';
            $statusBadge = 'bg-secondary';
            $statusText = 'Belum Waktunya';

            if ($nextKgb) {
                if ($nextKgb->lte($today->copy()->addDays(30))) {
                    $statusKgb = 'jatuh_tempo';
                    $statusBadge = 'bg-danger';
                    $statusText = 'Jatuh Tempo (KGB Siap Terbit)';
                } elseif ($nextKgb->lte($today->copy()->addMonths(3))) {
                    $statusKgb = '3_bulan';
                    $statusBadge = 'bg-warning text-dark';
                    $statusText = 'Mendatang (1-3 Bulan)';
                } elseif ($nextKgb->lte($today->copy()->addMonths(6))) {
                    $statusKgb = '6_bulan';
                    $statusBadge = 'bg-info text-dark';
                    $statusText = 'Mendatang (3-6 Bulan)';
                } elseif ($nextKgb->lte($today->copy()->addYear())) {
                    $statusKgb = '1_tahun';
                    $statusBadge = 'bg-primary';
                    $statusText = 'Mendatang (6-12 Bulan)';
                }
            }

            return [
                'pegawai' => $p,
                'tmt_lama' => $tmtLama,
                'tmt_lama_formatted' => $tmtLama ? $tmtLama->format('d-m-Y') : '-',
                'next_kgb' => $nextKgb,
                'next_kgb_formatted' => $nextKgb ? $nextKgb->format('d-m-Y') : '-',
                'mkg_lama' => ($p->mkg_tahun_terakhir ?? 0) . ' Th ' . ($p->mkg_bulan_terakhir ?? 0) . ' Bln',
                'mkg_baru' => $mkgBaruThn . ' Th 0 Bln',
                'gaji_lama' => $gajiLama,
                'gaji_lama_formatted' => 'Rp ' . number_format($gajiLama, 0, ',', '.'),
                'gaji_baru' => $gajiBaru,
                'gaji_baru_formatted' => 'Rp ' . number_format($gajiBaru, 0, ',', '.'),
                'kenaikan_gaji_formatted' => 'Rp ' . number_format($kenaikanGaji, 0, ',', '.'),
                'status_kgb' => $statusKgb,
                'status_badge' => $statusBadge,
                'status_text' => $statusText,
            ];
        });

        // Summary metrics
        $countTotal = $monitoredData->count();
        $countJatuhTempo = $monitoredData->where('status_kgb', 'jatuh_tempo')->count();
        $count3Bulan = $monitoredData->whereIn('status_kgb', ['jatuh_tempo', '3_bulan'])->count();
        $count6Bulan = $monitoredData->whereIn('status_kgb', ['jatuh_tempo', '3_bulan', '6_bulan'])->count();

        // Apply filter
        $filteredData = match ($filter) {
            'jatuh_tempo' => $monitoredData->where('status_kgb', 'jatuh_tempo'),
            '3_bulan' => $monitoredData->whereIn('status_kgb', ['jatuh_tempo', '3_bulan']),
            '6_bulan' => $monitoredData->whereIn('status_kgb', ['jatuh_tempo', '3_bulan', '6_bulan']),
            default => $monitoredData,
        };

        return view('monitoring.kgb', compact(
            'filteredData',
            'filter',
            'countTotal',
            'countJatuhTempo',
            'count3Bulan',
            'count6Bulan'
        ));
    }

    /**
     * Cetak Export PDF Monitoring KGB
     */
    public function exportKgbPdf(Request $request)
    {
        $exportData = $this->prepareKgbExportData($request);

        $pdf = Pdf::loadView('monitoring.kgb_pdf', $exportData)->setPaper('a4', 'landscape');

        return $pdf->stream('Laporan_Monitoring_KGB_' . date('Ymd') . '.pdf');
    }

    /**
     * Unduh Export DOCX (Word) Monitoring KGB
     */
    public function exportKgbDocx(Request $request)
    {
        $exportData = $this->prepareKgbExportData($request);
        $docxGenerator = app(SuratDocxGeneratorService::class);
        $phpWord = $docxGenerator->buildMonitoringKgb($exportData);

        return $docxGenerator->downloadTemporary($phpWord, 'Laporan_Monitoring_KGB_' . date('Ymd') . '.docx');
    }

    private function prepareKgbExportData(Request $request): array
    {
        $filter = $request->get('filter', 'semua');
        $today = Carbon::today();

        $allPegawai = Pegawai::aktif()->orderBy('nama_lengkap', 'asc')->get();

        $monitoredData = $allPegawai->map(function ($p) use ($today) {
            $tmtLama = $p->tmt_kgb_terakhir ? Carbon::parse($p->tmt_kgb_terakhir) : null;
            $nextKgb = $p->next_kgb_date;
            $mkgBaruThn = ($p->mkg_tahun_terakhir ?? 0) + 2;
            $refGajiBaru = RefGajiPns::cariGaji($p->golongan, $mkgBaruThn);

            $gajiLama = (float) ($p->gaji_pokok_terakhir ?? 0);
            $gajiBaru = $refGajiBaru ? (float) $refGajiBaru->gaji_pokok : $gajiLama;

            $statusKgb = 'belum';
            $statusText = 'Belum Waktunya';

            if ($nextKgb) {
                if ($nextKgb->lte($today->copy()->addDays(30))) {
                    $statusKgb = 'jatuh_tempo';
                    $statusText = 'Jatuh Tempo (KGB Siap Terbit)';
                } elseif ($nextKgb->lte($today->copy()->addMonths(3))) {
                    $statusKgb = '3_bulan';
                    $statusText = 'Mendatang (1-3 Bulan)';
                } elseif ($nextKgb->lte($today->copy()->addMonths(6))) {
                    $statusKgb = '6_bulan';
                    $statusText = 'Mendatang (3-6 Bulan)';
                } elseif ($nextKgb->lte($today->copy()->addYear())) {
                    $statusKgb = '1_tahun';
                    $statusText = 'Mendatang (6-12 Bulan)';
                }
            }

            return [
                'pegawai' => $p,
                'tmt_lama_formatted' => $tmtLama ? $tmtLama->format('d-m-Y') : '-',
                'next_kgb_formatted' => $nextKgb ? $nextKgb->format('d-m-Y') : '-',
                'gaji_lama_formatted' => 'Rp ' . number_format($gajiLama, 0, ',', '.'),
                'gaji_baru_formatted' => 'Rp ' . number_format($gajiBaru, 0, ',', '.'),
                'mkg_baru' => $mkgBaruThn . ' Th 0 Bln',
                'status_kgb' => $statusKgb,
                'status_text' => $statusText,
            ];
        });

        $filteredData = match ($filter) {
            'jatuh_tempo' => $monitoredData->where('status_kgb', 'jatuh_tempo'),
            '3_bulan' => $monitoredData->whereIn('status_kgb', ['jatuh_tempo', '3_bulan']),
            '6_bulan' => $monitoredData->whereIn('status_kgb', ['jatuh_tempo', '3_bulan', '6_bulan']),
            default => $monitoredData,
        };

        return [
            'dataList' => $filteredData,
            'filter' => $filter,
            'tglCetak' => Carbon::now()->isoFormat('D MMMM Y'),
        ];
    }

    /**
     * Halaman Monitoring Pensiun Pegawai
     */
    public function pensiun(Request $request)
    {
        $filter = $request->get('filter', 'semua');
        $today = Carbon::today();

        $allPegawai = Pegawai::aktif()->orderBy('nama_lengkap', 'asc')->get();
        $pensiunEngine = app(PensiunRuleEngineService::class);

        $monitoredData = $allPegawai->map(function ($p) use ($today, $pensiunEngine) {
            $tglLahir = $p->tanggal_lahir_efektif;
            $bup = $p->bup_usia;
            $dasarHukum = $p->bup_dasar_hukum;
            $tmtPensiun = $p->tmt_pensiun;
            $tanggalPersiapan = $tmtPensiun ? $tmtPensiun->copy()->subMonths(3) : null;

            $bupRef = $pensiunEngine->calculateBupAndTmt($p, $today);
            $radar = $pensiunEngine->getRadarStatus($p, $today);

            $sisaTahun = 0;
            $sisaBulan = 0;
            $statusPensiun = 'panjang';
            $statusBadge = 'bg-secondary';
            $statusText = 'Masih Panjang (> 5 Tahun)';

            if ($tmtPensiun && $tanggalPersiapan) {
                if ($tmtPensiun->lte($today)) {
                    $statusPensiun = 'sudah_bup';
                    $statusBadge = 'bg-dark text-white';
                    $statusText = 'Sudah Mencapai BUP';
                } else {
                    if ($tanggalPersiapan->lte($today)) {
                        $statusPensiun = '1_tahun';
                        $statusBadge = 'bg-danger';
                        $statusText = 'Persiapan Berkas Pensiun (maksimal 3 Bulan)';
                    } else {
                        $diff = $today->diff($tanggalPersiapan);
                        $sisaTahun = $diff->y;
                        $sisaBulan = $diff->m;

                        if ($sisaTahun < 1) {
                            $statusPensiun = '1_tahun';
                            $statusBadge = 'bg-danger';
                            $statusText = 'Mendekati Persiapan Pensiun (< 1 Tahun)';
                        } elseif ($sisaTahun <= 3) {
                            $statusPensiun = '3_tahun';
                            $statusBadge = 'bg-warning text-dark';
                            $statusText = 'Persiapan Pensiun (1 - 3 Tahun)';
                        } elseif ($sisaTahun <= 5) {
                            $statusPensiun = '5_tahun';
                            $statusBadge = 'bg-info text-dark';
                            $statusText = 'Persiapan Pensiun (3 - 5 Tahun)';
                        }
                    }
                }
            }

            return [
                'pegawai' => $p,
                'tgl_lahir_formatted' => $tglLahir ? $tglLahir->format('d-m-Y') : '-',
                'usia' => $p->usia,
                'bup' => $bup,
                'dasar_hukum' => $dasarHukum,
                'tmt_pensiun' => $tmtPensiun,
                'tmt_pensiun_formatted' => $tmtPensiun ? $tmtPensiun->format('d-m-Y') : '-',
                'tanggal_persiapan_formatted' => $tanggalPersiapan ? $tanggalPersiapan->format('d-m-Y') : '-',
                'sisa_tahun' => $sisaTahun,
                'sisa_bulan' => $sisaBulan,
                'sisa_masa_kerja' => ($statusPensiun === 'sudah_bup') ? 'Sudah BUP' : "{$sisaTahun} Th {$sisaBulan} Bln",
                'status_pensiun' => $statusPensiun,
                'status_badge' => $statusBadge,
                'status_text' => $statusText,
                // Radar resmi H-12 / H-6 / Sudah BUP (berbasis ref_bup_pensiun)
                'bup_ref' => $bupRef['bup_usia'],
                'dasar_hukum_ref' => $bupRef['dasar_hukum'],
                'status_aturan_bup' => $bupRef['status_aturan'],
                'tmt_ref_formatted' => $bupRef['tmt_pensiun_formatted'],
                'radar_kode' => $radar['kode'],
                'radar_label' => $radar['label'],
                'radar_badge' => $radar['badge_class'],
            ];
        });

        // Summary metrics
        $countTotal = $monitoredData->count();
        $count1Tahun = $monitoredData->where('status_pensiun', '1_tahun')->count();
        $count3Tahun = $monitoredData->whereIn('status_pensiun', ['1_tahun', '3_tahun'])->count();
        $count5Tahun = $monitoredData->whereIn('status_pensiun', ['1_tahun', '3_tahun', '5_tahun'])->count();
        $countH6 = $monitoredData->where('radar_kode', 'H_6')->count();
        $countH12 = $monitoredData->whereIn('radar_kode', ['H_6', 'H_12'])->count();
        $countSudahBup = $monitoredData->where('radar_kode', 'SUDAH_BUP')->count();

        // Apply filter
        $filteredData = match ($filter) {
            'h6' => $monitoredData->where('radar_kode', 'H_6'),
            'h12' => $monitoredData->whereIn('radar_kode', ['H_6', 'H_12']),
            '1_tahun' => $monitoredData->where('status_pensiun', '1_tahun'),
            '3_tahun' => $monitoredData->whereIn('status_pensiun', ['1_tahun', '3_tahun']),
            '5_tahun' => $monitoredData->whereIn('status_pensiun', ['1_tahun', '3_tahun', '5_tahun']),
            'sudah_bup' => $monitoredData->filter(fn ($item) => $item['status_pensiun'] === 'sudah_bup' || $item['radar_kode'] === 'SUDAH_BUP'),
            default => $monitoredData,
        };

        return view('monitoring.pensiun', compact(
            'filteredData',
            'filter',
            'countTotal',
            'count1Tahun',
            'count3Tahun',
            'count5Tahun',
            'countH6',
            'countH12',
            'countSudahBup'
        ));
    }

    /**
     * Cetak Export PDF Monitoring Pensiun
     */
    public function exportPensiunPdf(Request $request)
    {
        $exportData = $this->preparePensiunExportData($request);

        $pdf = Pdf::loadView('monitoring.pensiun_pdf', $exportData)->setPaper('a4', 'landscape');

        return $pdf->stream('Laporan_Monitoring_Pensiun_' . date('Ymd') . '.pdf');
    }

    /**
     * Unduh Export DOCX (Word) Monitoring Pensiun
     */
    public function exportPensiunDocx(Request $request)
    {
        $exportData = $this->preparePensiunExportData($request);
        $docxGenerator = app(SuratDocxGeneratorService::class);
        $phpWord = $docxGenerator->buildMonitoringPensiun($exportData);

        return $docxGenerator->downloadTemporary($phpWord, 'Laporan_Monitoring_Pensiun_' . date('Ymd') . '.docx');
    }

    private function preparePensiunExportData(Request $request): array
    {
        $filter = $request->get('filter', 'semua');
        $today = Carbon::today();

        $allPegawai = Pegawai::aktif()->orderBy('nama_lengkap', 'asc')->get();
        $pensiunEngine = app(PensiunRuleEngineService::class);

        $monitoredData = $allPegawai->map(function ($p) use ($today, $pensiunEngine) {
            $tglLahir = $p->tanggal_lahir_efektif;
            $bup = $p->bup_usia;
            $dasarHukum = $p->bup_dasar_hukum;
            $tmtPensiun = $p->tmt_pensiun;
            $tanggalPersiapan = $tmtPensiun ? $tmtPensiun->copy()->subMonths(3) : null;
            $radar = $pensiunEngine->getRadarStatus($p, $today);

            $sisaTahun = 0;
            $sisaBulan = 0;
            $statusPensiun = 'panjang';
            $statusText = 'Masih Panjang (> 5 Tahun)';

            if ($tmtPensiun && $tanggalPersiapan) {
                if ($tmtPensiun->lte($today)) {
                    $statusPensiun = 'sudah_bup';
                    $statusText = 'Sudah Mencapai BUP';
                } else {
                    if ($tanggalPersiapan->lte($today)) {
                        $statusPensiun = '1_tahun';
                        $statusText = 'Persiapan Berkas Pensiun (maksimal 3 Bulan)';
                    } else {
                        $diff = $today->diff($tanggalPersiapan);
                        $sisaTahun = $diff->y;
                        $sisaBulan = $diff->m;

                        if ($sisaTahun < 1) {
                            $statusPensiun = '1_tahun';
                            $statusText = 'Mendekati Persiapan Pensiun (< 1 Tahun)';
                        } elseif ($sisaTahun <= 3) {
                            $statusPensiun = '3_tahun';
                            $statusText = 'Persiapan Pensiun (1 - 3 Tahun)';
                        } elseif ($sisaTahun <= 5) {
                            $statusPensiun = '5_tahun';
                            $statusText = 'Persiapan Pensiun (3 - 5 Tahun)';
                        }
                    }
                }
            }

            return [
                'pegawai' => $p,
                'tgl_lahir_formatted' => $tglLahir ? $tglLahir->format('d-m-Y') : '-',
                'usia' => $p->usia,
                'bup' => $bup,
                'dasar_hukum' => $dasarHukum,
                'tmt_pensiun_formatted' => $tmtPensiun ? $tmtPensiun->format('d-m-Y') : '-',
                'tanggal_persiapan_formatted' => $tanggalPersiapan ? $tanggalPersiapan->format('d-m-Y') : '-',
                'sisa_masa_kerja' => ($statusPensiun === 'sudah_bup') ? 'Sudah BUP' : "{$sisaTahun} Th {$sisaBulan} Bln",
                'status_pensiun' => $statusPensiun,
                'status_text' => $statusText,
                'radar_kode' => $radar['kode'],
            ];
        });

        $filteredData = match ($filter) {
            'h6' => $monitoredData->where('radar_kode', 'H_6'),
            'h12' => $monitoredData->whereIn('radar_kode', ['H_6', 'H_12']),
            '1_tahun' => $monitoredData->where('status_pensiun', '1_tahun'),
            '3_tahun' => $monitoredData->whereIn('status_pensiun', ['1_tahun', '3_tahun']),
            '5_tahun' => $monitoredData->whereIn('status_pensiun', ['1_tahun', '3_tahun', '5_tahun']),
            'sudah_bup' => $monitoredData->filter(fn ($item) => $item['status_pensiun'] === 'sudah_bup' || $item['radar_kode'] === 'SUDAH_BUP'),
            default => $monitoredData,
        };

        return [
            'dataList' => $filteredData,
            'filter' => $filter,
            'tglCetak' => Carbon::now()->isoFormat('D MMMM Y'),
        ];
    }
}
