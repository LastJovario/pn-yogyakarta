<?php

namespace App\Http\Controllers;

use App\Models\ArsipSurat;
use App\Services\SuratDocxGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ArsipSuratController extends Controller
{
    /**
     * Tampilkan riwayat arsip surat
     */
    public function index(Request $request)
    {
        $query = ArsipSurat::with(['pegawai', 'user']);

        if ($request->filled('jenis_surat')) {
            $query->where('jenis_surat', $request->jenis_surat);
        }

        if ($request->filled('tahun')) {
            $query->whereYear('tanggal_surat', $request->tahun);
        }

        $arsipList = $query->orderBy('created_at', 'desc')->get();

        $daftarTahun = ArsipSurat::selectRaw('YEAR(tanggal_surat) as tahun')
            ->distinct()
            ->orderBy('tahun', 'desc')
            ->pluck('tahun');

        return view('arsip.index', compact('arsipList', 'daftarTahun'));
    }

    /**
     * Unduh ulang berkas PDF yang pernah di-generate
     */
    public function downloadPdf($id)
    {
        $arsip = ArsipSurat::findOrFail($id);

        if (!$arsip->file_path_pdf || !file_exists(storage_path('app/public/' . $arsip->file_path_pdf))) {
            return back()->with('error', 'Berkas PDF fisik tidak ditemukan di penyimpanan server.');
        }

        return response()->download(storage_path('app/public/' . $arsip->file_path_pdf));
    }

    /**
     * Unduh ulang berkas DOCX yang pernah di-generate
     */
    public function downloadDocx($id)
    {
        $arsip = ArsipSurat::findOrFail($id);

        if (!$arsip->file_path_docx) {
            return back()->with('error', 'Berkas DOCX fisik tidak ditemukan di penyimpanan server.');
        }

        $publicRoot = realpath(storage_path('app/public'));
        $fullPath = realpath(storage_path('app/public/' . ltrim($arsip->file_path_docx, '/\\')));

        if (
            $publicRoot === false
            || $fullPath === false
            || !str_starts_with($fullPath, $publicRoot . DIRECTORY_SEPARATOR)
            || !is_file($fullPath)
            || filesize($fullPath) === 0
        ) {
            return back()->with('error', 'Berkas DOCX fisik tidak ditemukan atau rusak di penyimpanan server.');
        }

        $safeFileName = app(SuratDocxGeneratorService::class)->sanitizeFileName(basename($fullPath));

        return response()->download($fullPath, $safeFileName, [
            'Content-Type' => SuratDocxGeneratorService::DOCX_MIME_TYPE,
        ]);
    }

    /**
     * Hapus arsip surat
     */
    public function destroy($id)
    {
        $arsip = ArsipSurat::findOrFail($id);

        // Hapus file fisik jika ada
        if ($arsip->file_path_pdf && file_exists(storage_path('app/public/' . $arsip->file_path_pdf))) {
            @unlink(storage_path('app/public/' . $arsip->file_path_pdf));
        }
        if ($arsip->file_path_docx && file_exists(storage_path('app/public/' . $arsip->file_path_docx))) {
            @unlink(storage_path('app/public/' . $arsip->file_path_docx));
        }

        $no = $arsip->nomor_surat;
        $arsip->delete();

        return redirect()->route('arsip.index')
            ->with('success', "Arsip surat dengan nomor '{$no}' berhasil dihapus.");
    }
}

