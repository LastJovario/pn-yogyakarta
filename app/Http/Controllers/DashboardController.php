<?php

namespace App\Http\Controllers;

use App\Models\ArsipSurat;
use App\Models\Pegawai;
use App\Models\RefGajiPns;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Tampilkan halaman dashboard utama
     */
    public function index()
    {
        $now = Carbon::now();

        // 1. Ringkasan Pegawai
        $totalPegawai = Pegawai::count();
        $totalPegawaiAktif = Pegawai::aktif()->count();

        // 2. Ringkasan Surat
        $totalSurat = ArsipSurat::count();
        $suratBulanIni = ArsipSurat::whereMonth('tanggal_surat', $now->month)
            ->whereYear('tanggal_surat', $now->year)
            ->count();
        $kgbBulanIni = ArsipSurat::where('jenis_surat', 'KGB')
            ->whereMonth('tanggal_surat', $now->month)
            ->whereYear('tanggal_surat', $now->year)
            ->count();

        // 3. Pegawai yang mendekati atau melewati masa Kenaikan Gaji Berkala (KGB)
        // PNS berhak KGB setiap 2 tahun sekali dari TMT KGB Terakhir
        $semuaPegawai = Pegawai::aktif()
            ->whereNotNull('tmt_kgb_terakhir')
            ->orderBy('tmt_kgb_terakhir', 'asc')
            ->get();

        $pegawaiKgbDue = $semuaPegawai->filter(function ($pegawai) use ($now) {
            $nextDate = $pegawai->next_kgb_date;
            // Ambil yang sudah jatuh tempo atau akan jatuh tempo dalam 90 hari ke depan
            return $nextDate && $nextDate->lte($now->copy()->addDays(90));
        })->take(8);

        // 4. Riwayat Arsip Surat Terbaru
        $suratTerbaru = ArsipSurat::with('pegawai')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        // 5. Total Acuan Gaji PP No. 5 Tahun 2024
        $totalRefGaji = RefGajiPns::count();

        return view('dashboard.index', compact(
            'totalPegawai',
            'totalPegawaiAktif',
            'totalSurat',
            'suratBulanIni',
            'kgbBulanIni',
            'pegawaiKgbDue',
            'suratTerbaru',
            'totalRefGaji'
        ));
    }
}

