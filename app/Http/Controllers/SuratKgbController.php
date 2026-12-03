<?php

namespace App\Http\Controllers;

use App\Models\ArsipSurat;
use App\Models\Pegawai;
use App\Models\RefGajiPns;
use App\Services\SuratDocxGeneratorService;
use App\Services\SuratLetterheadService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;
use PhpOffice\PhpWord\IOFactory;

class SuratKgbController extends Controller
{
    /**
     * Form pembuatan surat KGB
     */
    public function create(Request $request)
    {
        $pegawaiList = Pegawai::aktif()->orderBy('nama_lengkap', 'asc')->get();

        $selectedPegawai = null;
        if ($request->filled('pegawai_id')) {
            $selectedPegawai = Pegawai::find($request->pegawai_id);
        }

        // Generate nomor surat default format PN Yogyakarta: W12-U1/   /KP.04.2/MM/YYYY
        $romawiBulan = $this->getRomawi(date('n'));
        $tahun = date('Y');
        $defaultNomorSurat = "W12-U1/     /KP.04.2/{$romawiBulan}/{$tahun}";

        // Pejabat penandatangan default (Ketua PN atau Sekretaris)
        $ketua = Pegawai::where('jabatan', 'like', '%Ketua Pengadilan%')->first();
        $sekretaris = Pegawai::where('jabatan', 'like', '%Sekretaris%')->first();

        return view('surat.kgb.create', compact(
            'pegawaiList',
            'selectedPegawai',
            'defaultNomorSurat',
            'ketua',
            'sekretaris'
        ));
    }

    /**
     * Generate & Download PDF Surat KGB
     */
    public function generatePdf(Request $request)
    {
        $data = $this->validateAndPrepareData($request);

        // Buat PDF via Dompdf
        $pdf = Pdf::loadView('surat.kgb.pdf', $data)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'sans-serif',
            ]);

        $fileName = 'KGB_' . preg_replace('/[^A-Za-z0-9]/', '_', $data['pegawai']->nip) . '_' . date('Ymd_His') . '.pdf';
        $relativeFolder = 'surat_kgb';
        $fullFolderPath = storage_path('app/public/' . $relativeFolder);

        if (!file_exists($fullFolderPath)) {
            mkdir($fullFolderPath, 0755, true);
        }

        $pdfFilePath = $relativeFolder . '/' . $fileName;
        $pdf->save(storage_path('app/public/' . $pdfFilePath));

        // Simpan / catat ke arsip_surat
        $arsip = ArsipSurat::create([
            'nomor_surat' => $data['nomor_surat'],
            'jenis_surat' => 'KGB',
            'perihal' => 'Pemberitahuan Kenaikan Gaji Berkala a.n. ' . $data['pegawai']->nama_lengkap,
            'pegawai_id' => $data['pegawai']->id,
            'nama_pegawai_terkait' => $data['pegawai']->nama_lengkap,
            'tanggal_surat' => $data['tanggal_surat_raw'],
            'file_path_pdf' => $pdfFilePath,
            'metadata' => [
                'golongan' => $data['pegawai']->golongan,
                'gaji_pokok_lama' => $data['gaji_pokok_lama'],
                'gaji_pokok_baru' => $data['gaji_pokok_baru'],
                'mkg_baru_tahun' => $data['mkg_baru_tahun'],
                'mkg_baru_bulan' => $data['mkg_baru_bulan'],
                'tmt_baru' => $data['tmt_baru_raw'],
                'penandatangan' => $data['nama_pejabat'],
            ],
            'user_id' => Auth::id(),
        ]);

        if ($request->input('action') === 'stream') {
            return $pdf->stream($fileName);
        }

        return response()->download(storage_path('app/public/' . $pdfFilePath), $fileName);
    }

    /**
     * Generate & Download DOCX (Word) Surat KGB via PHPWord
     */
    public function generateDocx(Request $request)
    {
        $data = $this->validateAndPrepareData($request);

        SuratDocxGeneratorService::configurePhpWord();

        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Times New Roman');
        $phpWord->setDefaultFontSize(11);

        // Match the PDF's A4 page margins: 1.5 cm vertically and 2 cm horizontally.
        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'marginTop' => 850,
            'marginBottom' => 850,
            'marginLeft' => 1134,
            'marginRight' => 1134,
        ]);

        $pCenterTight = ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.25];
        $pLeftTight = ['alignment' => Jc::START, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.25];
        $pJustifyTight = ['alignment' => Jc::BOTH, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.25];

        // 1. KOP SURAT TERPUSAT (KOPSURAT.jpg)
        app(SuratLetterheadService::class)->addTo($section, null, 200);

        // 2. HEADER SURAT (Nomor, Lampiran, Perihal vs Yogyakarta, Tujuan KPPN)
        $headerTable = $section->addTable(['alignment' => JcTable::CENTER, 'cellMarginTop' => 0, 'cellMarginBottom' => 0, 'cellMarginLeft' => 0, 'cellMarginRight' => 0]);
        $headerTable->addRow();

        $cLeft = $headerTable->addCell(5301, ['valign' => 'top']);
        $subLeft = $cLeft->addTable(['alignment' => JcTable::START, 'cellMarginTop' => 0, 'cellMarginBottom' => 0, 'cellMarginLeft' => 0, 'cellMarginRight' => 0]);
        
        $subLeft->addRow();
        $subLeft->addCell(1200)->addText('Nomor', ['size' => 10.5], $pLeftTight);
        $subLeft->addCell(225)->addText(':', ['size' => 10.5], $pLeftTight);
        $subLeft->addCell(3876)->addText($data['nomor_surat'], ['bold' => true, 'size' => 10.5], $pLeftTight);

        $subLeft->addRow();
        $subLeft->addCell(1200)->addText('Lampiran', ['size' => 10.5], $pLeftTight);
        $subLeft->addCell(225)->addText(':', ['size' => 10.5], $pLeftTight);
        $subLeft->addCell(3876)->addText($data['lampiran'], ['size' => 10.5], $pLeftTight);

        $subLeft->addRow();
        $subLeft->addCell(1200)->addText('Perihal', ['size' => 10.5], $pLeftTight);
        $subLeft->addCell(225)->addText(':', ['size' => 10.5], $pLeftTight);
        $cPerihal = $subLeft->addCell(3876);
        $cPerihal->addText('Kenaikan Gaji Berkala', ['bold' => true, 'underline' => 'single', 'size' => 10.5], $pLeftTight);
        $cPerihal->addText('a.n. ' . $data['pegawai']->nama_lengkap, ['size' => 10.5], $pLeftTight);

        $cRight = $headerTable->addCell(4337, ['valign' => 'top', 'marginLeft' => 300]);
        $cRight->addText('Yogyakarta, ' . $data['tanggal_surat_formatted'], ['size' => 10.5], $pLeftTight);
        $cRight->addTextBreak(1, [], $pLeftTight);
        $cRight->addText('Kepada Yth.', ['size' => 10.5], $pLeftTight);
        $cRight->addText('Kepala Kantor Pelayanan Perbendaharaan', ['bold' => true, 'size' => 10.5], $pLeftTight);
        $cRight->addText('Negara (KPPN) Yogyakarta', ['bold' => true, 'size' => 10.5], $pLeftTight);
        $cRight->addText('di -', ['size' => 10.5], $pLeftTight);
        $cRight->addText('    Y O G Y A K A R T A', ['bold' => true, 'underline' => 'single', 'size' => 10.5], $pLeftTight);

        // 3. KALIMAT PEMBUKA
        $section->addText(
            'Dengan ini diberitahukan bahwa berhubung telah dipenuhinya masa kerja dan syarat-syarat lainnya kepada:',
            ['size' => 10.5],
            ['spaceBefore' => 190, 'spaceAfter' => 0, 'alignment' => Jc::BOTH, 'lineHeight' => 1.25]
        );

        $section->addText('', [], ['spaceAfter' => 113, 'lineHeight' => 1.25]);

        // 4. TABEL 11 POIN RESMI
        $poinTable = $section->addTable([
            'alignment' => JcTable::CENTER,
            'cellMarginTop' => 30,
            'cellMarginBottom' => 30,
            'cellMarginLeft' => 0,
            'cellMarginRight' => 0
        ]);

        $rowsPoin = [
            ['1. Nama', ':', $data['pegawai']->nama_lengkap, true, false],
            ['2. Nomor Induk Pegawai (NIP)', ':', $data['pegawai']->nip_formatted, false, false],
            ['3. Pangkat / Golongan Ruang', ':', $data['pegawai']->pangkat . ' (' . $data['pegawai']->golongan . ')', false, false],
            ['4. Jabatan', ':', $data['pegawai']->jabatan, false, false],
            ['5. Unit Kerja', ':', $data['pegawai']->unit_kerja . ', PN Yogyakarta Kelas I A Khusus', false, false],
            ['6. Gaji Pokok Lama', ':', $data['gaji_pokok_lama_formatted'], true, false],
            ['    (Atas dasar SK Terakhir)', '', '', false, true],
            ['    a. Oleh Pejabat', ':', $data['pejabat_sk_lama'], false, false],
            ['    b. Tanggal / Nomor SK', ':', $data['tgl_sk_lama_formatted'] . ' / ' . $data['nomor_sk_lama'], false, false],
            ['    c. Tanggal Mulai Berlaku', ':', $data['tmt_lama_formatted'], false, false],
            ['    d. Masa Kerja Golongan', ':', $data['mkg_lama_tahun'] . ' Tahun ' . $data['mkg_lama_bulan'] . ' Bulan', false, false],
            ['__HEADER_BARU__', '', '', false, false],
            ['7. Gaji Pokok Baru', ':', $data['gaji_pokok_baru_formatted'], true, false],
            ['8. Berdasarkan Masa Kerja', ':', $data['mkg_baru_tahun'] . ' Tahun ' . $data['mkg_baru_bulan'] . ' Bulan', true, false],
            ['9. Dalam Golongan Ruang', ':', $data['pegawai']->golongan, false, false],
            ['10. Mulai Tanggal (TMT Baru)', ':', $data['tmt_baru_formatted'], true, false],
            ['11. Hubungan Keluarga', ':', '-', false, false],
        ];

        foreach ($rowsPoin as $item) {
            $poinTable->addRow();
            if ($item[0] === '__HEADER_BARU__') {
                $cSpan = $poinTable->addCell(9638, ['gridSpan' => 3]);
                $cSpan->addText(
                    'Diberitahukan bahwa telah berhak memperoleh kenaikan gaji berkala hingga memperoleh:',
                    ['italic' => true, 'size' => 10.5],
                    ['spaceBefore' => 60, 'spaceAfter' => 30, 'lineHeight' => 1.25]
                );
                continue;
            }

            $isBold = $item[3];
            $isItalic = $item[4];

            $cLabel = $poinTable->addCell(3662);
            $cLabel->addText($item[0], ['size' => 10.5, 'bold' => $isBold, 'italic' => $isItalic], $pLeftTight);

            $cSep = $poinTable->addCell(289);
            $cSep->addText($item[1], ['size' => 10.5], $pCenterTight);

            $valSize = ($item[0] === '7. Gaji Pokok Baru' || $item[0] === '10. Mulai Tanggal (TMT Baru)') ? 11 : 10.5;
            $cVal = $poinTable->addCell(5687);
            $cVal->addText($item[2], ['size' => $valSize, 'bold' => $isBold], $pLeftTight);
        }

        $section->addText('', [], ['spaceAfter' => 227, 'lineHeight' => 1.25]);

        // 5. KALIMAT PENUTUP
        $section->addText(
            "Diharapkan agar sesuai dengan {$data['dasar_hukum']} kepada pegawai tersebut di atas dapat dibayarkan penghasilannya berdasarkan gaji pokok yang baru.",
            ['size' => 10.5],
            ['spaceBefore' => 190, 'spaceAfter' => 302, 'alignment' => Jc::BOTH, 'lineHeight' => 1.25]
        );

        // 6. BLOK TANDA TANGAN (Format Resmi Rata Kanan)
        $ttdTable = $section->addTable(['alignment' => JcTable::CENTER, 'cellMarginTop' => 190, 'cellMarginBottom' => 0, 'cellMarginLeft' => 0, 'cellMarginRight' => 0]);
        $ttdTable->addRow();
        $ttdTable->addCell(4337); // cell kosong sisi kiri

        $ttdCell = $ttdTable->addCell(5301);
        if ($data['pejabat_an']) {
            $ttdCell->addText('a.n. KETUA PENGADILAN NEGERI YOGYAKARTA', ['bold' => true, 'size' => 10.5], $pCenterTight);
            $ttdCell->addText(strtoupper($data['jabatan_pejabat']) . ',', ['bold' => true, 'size' => 10.5], $pCenterTight);
        } else {
            $ttdCell->addText('KETUA PENGADILAN NEGERI YOGYAKARTA,', ['bold' => true, 'size' => 10.5], $pCenterTight);
        }
        $ttdCell->addTextBreak(4, [], $pCenterTight);
        $ttdCell->addText($data['nama_pejabat'], ['bold' => true, 'underline' => 'single', 'size' => 10.5], $pCenterTight);
        $ttdCell->addText('NIP. ' . $data['nip_pejabat'], ['size' => 10.5], $pCenterTight);

        // 7. TEMBUSAN
        $section->addText('Tembusan Yth:', ['bold' => true, 'underline' => 'single', 'size' => 8.5], ['spaceBefore' => 378, 'spaceAfter' => 57, 'lineHeight' => 1.3]);
        $tembusanTable = $section->addTable(['alignment' => JcTable::START, 'cellMarginTop' => 0, 'cellMarginBottom' => 0, 'cellMarginLeft' => 0, 'cellMarginRight' => 0]);
        $tembusanArr = explode("\n", (string) ($data['tembusan'] ?? ''));
        $noTembusan = 1;
        $pTembusan = ['alignment' => Jc::START, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.3];
        foreach ($tembusanArr as $t) {
            $trimmed = trim(preg_replace('/^[0-9]+[\.\)]\s*/', '', $t));
            if (!empty($trimmed)) {
                $tembusanTable->addRow();
                $tembusanTable->addCell(265)->addText($noTembusan++ . '.', ['size' => 8.5], $pTembusan);
                $tembusanTable->addCell(9373)->addText($trimmed, ['size' => 8.5], $pTembusan);
            }
        }

        $nipSlug = preg_replace('/[^A-Za-z0-9]/', '_', (string) ($data['pegawai']->nip ?: 'tanpa_nip'));
        $fileNameDocx = 'KGB_' . $nipSlug . '_' . date('Ymd_His') . '.docx';
        $relativeFolder = 'surat_kgb';
        $docxFilePath = $relativeFolder . '/' . $fileNameDocx;
        $absoluteDocxPath = storage_path('app/public/' . $docxFilePath);

        app(SuratDocxGeneratorService::class)->saveToPath($phpWord, $absoluteDocxPath);

        // Catat file DOCX ke arsip
        ArsipSurat::create([
            'nomor_surat' => $data['nomor_surat'],
            'jenis_surat' => 'KGB',
            'perihal' => 'Pemberitahuan Kenaikan Gaji Berkala a.n. ' . $data['pegawai']->nama_lengkap,
            'pegawai_id' => $data['pegawai']->id,
            'nama_pegawai_terkait' => $data['pegawai']->nama_lengkap,
            'tanggal_surat' => $data['tanggal_surat_raw'],
            'file_path_docx' => $docxFilePath,
            'metadata' => [
                'format' => 'DOCX',
                'golongan' => $data['pegawai']->golongan,
                'gaji_pokok_baru' => $data['gaji_pokok_baru'],
                'penandatangan' => $data['nama_pejabat'],
            ],
            'user_id' => Auth::id(),
        ]);

        return response()->download($absoluteDocxPath, $fileNameDocx, [
            'Content-Type' => SuratDocxGeneratorService::DOCX_MIME_TYPE,
        ]);
    }

    /**
     * Validasi input request & siapkan paket data surat
     */
    private function validateAndPrepareData(Request $request): array
    {
        $validated = $request->validate([
            'pegawai_id' => ['required', 'exists:pegawai,id'],
            'nomor_surat' => ['required', 'string', 'max:100'],
            'lampiran' => ['nullable', 'string', 'max:50'],
            'tanggal_surat' => ['required', 'date'],
            'gaji_pokok_lama' => ['required', 'numeric', 'min:0'],
            'mkg_lama_tahun' => ['required', 'integer', 'min:0'],
            'mkg_lama_bulan' => ['required', 'integer', 'min:0'],
            'tmt_kgb_lama' => ['nullable', 'date'],
            'nomor_sk_lama' => ['nullable', 'string', 'max:255'],
            'tanggal_sk_lama' => ['nullable', 'date'],
            'pejabat_sk_lama' => ['nullable', 'string', 'max:255'],
            'mkg_baru_tahun' => ['required', 'integer', 'min:0'],
            'mkg_baru_bulan' => ['required', 'integer', 'min:0'],
            'gaji_pokok_baru' => ['required', 'numeric', 'min:0'],
            'tmt_kgb_baru' => ['required', 'date'],
            'pejabat_tipe' => ['required', 'in:ketua,sekretaris,custom'],
            'nama_pejabat' => ['required', 'string', 'max:255'],
            'nip_pejabat' => ['required', 'string', 'max:30'],
            'jabatan_pejabat' => ['required', 'string', 'max:255'],
            'tembusan' => ['nullable', 'string'],
        ]);

        $pegawai = Pegawai::findOrFail($validated['pegawai_id']);

        $tglSurat = Carbon::parse($validated['tanggal_surat']);
        $tmtBaru = Carbon::parse($validated['tmt_kgb_baru']);
        $tmtLama = $validated['tmt_kgb_lama'] ? Carbon::parse($validated['tmt_kgb_lama']) : null;
        $tglSkLama = $validated['tanggal_sk_lama'] ? Carbon::parse($validated['tanggal_sk_lama']) : null;

        $tembusanDefault = "1. Sekretaris Mahkamah Agung RI di Jakarta\n" .
            "2. Direktur Jenderal Badan Peradilan Umum MA-RI di Jakarta\n" .
            "3. Kepala Kantor Regional I BKN di Yogyakarta\n" .
            "4. Kepala Kantor Pelayanan Perbendaharaan Negara (KPPN) Yogyakarta\n" .
            "5. Bendahara Pengeluaran PN Yogyakarta\n" .
            "6. Pegawai yang bersangkutan\n" .
            "7. Pertinggal/Arsip";

        return [
            'pegawai' => $pegawai,
            'nomor_surat' => $validated['nomor_surat'],
            'lampiran' => $validated['lampiran'] ?: '-',
            'tanggal_surat_raw' => $validated['tanggal_surat'],
            'tanggal_surat_formatted' => $this->formatTanggalIndo($tglSurat),
            'gaji_pokok_lama' => (float) $validated['gaji_pokok_lama'],
            'gaji_pokok_lama_formatted' => 'Rp ' . number_format($validated['gaji_pokok_lama'], 0, ',', '.'),
            'mkg_lama_tahun' => (int) $validated['mkg_lama_tahun'],
            'mkg_lama_bulan' => (int) $validated['mkg_lama_bulan'],
            'tmt_lama_formatted' => $tmtLama ? $this->formatTanggalIndo($tmtLama) : '-',
            'nomor_sk_lama' => $validated['nomor_sk_lama'] ?: '-',
            'tgl_sk_lama_formatted' => $tglSkLama ? $this->formatTanggalIndo($tglSkLama) : '-',
            'pejabat_sk_lama' => $validated['pejabat_sk_lama'] ?: 'Ketua Pengadilan Negeri Yogyakarta',
            'mkg_baru_tahun' => (int) $validated['mkg_baru_tahun'],
            'mkg_baru_bulan' => (int) $validated['mkg_baru_bulan'],
            'gaji_pokok_baru' => (float) $validated['gaji_pokok_baru'],
            'gaji_pokok_baru_formatted' => 'Rp ' . number_format($validated['gaji_pokok_baru'], 0, ',', '.'),
            'tmt_baru_raw' => $validated['tmt_kgb_baru'],
            'tmt_baru_formatted' => $this->formatTanggalIndo($tmtBaru),
            'pejabat_an' => ($validated['pejabat_tipe'] === 'sekretaris'),
            'nama_pejabat' => $validated['nama_pejabat'],
            'nip_pejabat' => $validated['nip_pejabat'],
            'jabatan_pejabat' => $validated['jabatan_pejabat'],
            'dasar_hukum' => 'Peraturan Pemerintah Republik Indonesia Nomor 5 Tahun 2024',
            'tembusan' => $validated['tembusan'] ?: $tembusanDefault,
        ];
    }

    private function getRomawi(int $bulan): string
    {
        $map = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
        ];
        return $map[$bulan] ?? 'I';
    }

    private function formatTanggalIndo(Carbon $date): string
    {
        $bulanIndo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        return $date->day . ' ' . $bulanIndo[$date->month] . ' ' . $date->year;
    }
}
