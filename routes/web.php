<?php

use App\Http\Controllers\ArsipSuratController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GajiController;
use App\Http\Controllers\KppiController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\PensiunController;
use App\Http\Controllers\SuratKgbController;
use App\Http\Controllers\SuratTugasController;
use Illuminate\Support\Facades\Route;

// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('home');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Administrasi Pegawai
    Route::get('/pegawai-api/search', [PegawaiController::class, 'apiSearch'])->name('pegawai.api.search');
    Route::get('/pegawai-api/{id}', [PegawaiController::class, 'apiDetail'])->name('pegawai.api.detail');
    Route::resource('pegawai', PegawaiController::class);

    // Master Referensi Gaji PNS (PP No. 5 Tahun 2024)
    Route::get('/gaji', [GajiController::class, 'index'])->name('gaji.index');
    Route::get('/gaji/simulasi', [GajiController::class, 'simulasi'])->name('gaji.simulasi');

    // Modul Monitoring System (KGB & Pensiun)
    Route::get('/monitoring/kgb', [MonitoringController::class, 'kgb'])->name('monitoring.kgb');
    Route::get('/monitoring/kgb/pdf', [MonitoringController::class, 'exportKgbPdf'])->name('monitoring.kgb.pdf');
    Route::get('/monitoring/kgb/docx', [MonitoringController::class, 'exportKgbDocx'])->name('monitoring.kgb.docx');
    Route::get('/monitoring/pensiun', [MonitoringController::class, 'pensiun'])->name('monitoring.pensiun');
    Route::get('/monitoring/pensiun/pdf', [MonitoringController::class, 'exportPensiunPdf'])->name('monitoring.pensiun.pdf');
    Route::get('/monitoring/pensiun/docx', [MonitoringController::class, 'exportPensiunDocx'])->name('monitoring.pensiun.docx');

    // Otomatisasi Surat KGB
    Route::get('/surat/kgb', [SuratKgbController::class, 'create'])->name('surat.kgb.create');
    Route::post('/surat/kgb/pdf', [SuratKgbController::class, 'generatePdf'])->name('surat.kgb.pdf');
    Route::post('/surat/kgb/docx', [SuratKgbController::class, 'generateDocx'])->name('surat.kgb.docx');

    // Otomatisasi Surat Tugas
    Route::get('/surat/tugas', [SuratTugasController::class, 'create'])->name('surat.tugas.create');
    Route::post('/surat/tugas/pdf', [SuratTugasController::class, 'generatePdf'])->name('surat.tugas.pdf');
    Route::post('/surat/tugas/docx', [SuratTugasController::class, 'generateDocx'])->name('surat.tugas.docx');

    // Modul Arsip Surat
    Route::get('/arsip', [ArsipSuratController::class, 'index'])->name('arsip.index');
    Route::get('/arsip/{id}/pdf', [ArsipSuratController::class, 'downloadPdf'])->name('arsip.download.pdf');
    Route::get('/arsip/{id}/docx', [ArsipSuratController::class, 'downloadDocx'])->name('arsip.download.docx');
    Route::delete('/arsip/{id}', [ArsipSuratController::class, 'destroy'])->name('arsip.destroy');

    // Modul Kenaikan Pangkat Penyesuaian Ijazah (KPPI)
    Route::prefix('kppi')->name('kppi.')->group(function () {
        Route::get('/', [KppiController::class, 'index'])->name('index');
        Route::get('/create', [KppiController::class, 'create'])->name('create');
        Route::post('/check-eligibility', [KppiController::class, 'checkEligibility'])->name('check-eligibility');
        Route::post('/', [KppiController::class, 'store'])->name('store');
        Route::get('/approval', [KppiController::class, 'approvalQueue'])->name('approval.index');
        Route::get('/monitoring/pdf', [KppiController::class, 'exportMonitoringPdf'])->name('monitoring.pdf');
        Route::get('/monitoring/docx', [KppiController::class, 'exportMonitoringDocx'])->name('monitoring.docx');
        Route::get('/monitoring/csv', [KppiController::class, 'exportMonitoringCsv'])->name('monitoring.csv');

        Route::get('/{pengajuan}', [KppiController::class, 'show'])->name('show');
        Route::post('/{pengajuan}/submit', [KppiController::class, 'submit'])->name('submit');
        Route::post('/{pengajuan}/dokumen/{dokumen}/upload', [KppiController::class, 'uploadDocument'])->name('dokumen.upload');
        Route::get('/{pengajuan}/dokumen/{dokumen}/preview', [KppiController::class, 'previewDocument'])->name('dokumen.preview');
        Route::get('/{pengajuan}/dokumen/{dokumen}/download', [KppiController::class, 'downloadDocument'])->name('dokumen.download');

        Route::get('/{pengajuan}/review', [KppiController::class, 'review'])->name('review');
        Route::post('/{pengajuan}/dokumen/{dokumen}/verify', [KppiController::class, 'verifyDocument'])->name('dokumen.verify');
        Route::post('/{pengajuan}/transition', [KppiController::class, 'transition'])->name('transition');

        Route::get('/{pengajuan}/pdf/surat-pengantar', [KppiController::class, 'generateSuratPengantarPdf'])->name('pdf.pengantar');
        Route::get('/{pengajuan}/docx/surat-pengantar', [KppiController::class, 'generateSuratPengantarDocx'])->name('docx.pengantar');
        Route::get('/{pengajuan}/pdf/uraian-tugas', [KppiController::class, 'generateUraianTugasPdf'])->name('pdf.uraian-tugas');
        Route::get('/{pengajuan}/docx/uraian-tugas', [KppiController::class, 'generateUraianTugasDocx'])->name('docx.uraian-tugas');
    });

    // Modul Pensiun PNS (BUP, APS, Uzur, Janda/Duda, DPCP & Tracking)
    Route::prefix('pensiun')->name('pensiun.')->group(function () {
        Route::get('/', [PensiunController::class, 'index'])->name('index');
        Route::get('/create', [PensiunController::class, 'create'])->name('create');
        Route::post('/check-eligibility', [PensiunController::class, 'checkEligibility'])->name('check-eligibility');
        Route::post('/', [PensiunController::class, 'store'])->name('store');
        Route::get('/approval', [PensiunController::class, 'approvalQueue'])->name('approval.index');

        Route::get('/{pengajuan}', [PensiunController::class, 'show'])->name('show');
        Route::post('/{pengajuan}/submit', [PensiunController::class, 'submit'])->name('submit');
        Route::post('/{pengajuan}/dokumen/{dokumen}/upload', [PensiunController::class, 'uploadDocument'])->name('dokumen.upload');
        Route::get('/{pengajuan}/dokumen/{dokumen}/preview', [PensiunController::class, 'previewDocument'])->name('dokumen.preview');
        Route::get('/{pengajuan}/dokumen/{dokumen}/download', [PensiunController::class, 'downloadDocument'])->name('dokumen.download');

        Route::get('/{pengajuan}/review', [PensiunController::class, 'review'])->name('review');
        Route::post('/{pengajuan}/dokumen/{dokumen}/verify', [PensiunController::class, 'verifyDocument'])->name('dokumen.verify');
        Route::post('/{pengajuan}/transition', [PensiunController::class, 'transition'])->name('transition');

        Route::get('/{pengajuan}/pdf/dpcp', [PensiunController::class, 'generateDpcpPdf'])->name('pdf.dpcp');
        Route::get('/{pengajuan}/docx/dpcp', [PensiunController::class, 'generateDpcpDocx'])->name('docx.dpcp');
        Route::get('/{pengajuan}/pdf/surat-pengantar', [PensiunController::class, 'generateSuratPengantarPdf'])->name('pdf.pengantar');
        Route::get('/{pengajuan}/docx/surat-pengantar', [PensiunController::class, 'generateSuratPengantarDocx'])->name('docx.pengantar');
        Route::get('/{pengajuan}/pdf/surat-pernyataan', [PensiunController::class, 'generateSuratPernyataanPdf'])->name('pdf.pernyataan');
        Route::get('/{pengajuan}/docx/surat-pernyataan', [PensiunController::class, 'generateSuratPernyataanDocx'])->name('docx.pernyataan');
    });
});
