<?php

namespace App\Http\Controllers;

use App\Models\ArsipSurat;
use App\Models\Pegawai;
use App\Services\SuratDocxGeneratorService;
use App\Services\SuratLetterheadService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;
use PhpOffice\PhpWord\IOFactory;

class SuratTugasController extends Controller
{
    public function create()
    {
        $pegawaiList = Pegawai::aktif()->orderBy('nama_lengkap', 'asc')->get();

        $romawiBulan = $this->getRomawi(date('n'));
        $tahun = date('Y');
        $defaultNomorSurat = "    /KPN.W13.U1/ST.KP7.1/{$romawiBulan}/{$tahun}";

        $ketua = Pegawai::where('jabatan', 'like', '%Ketua Pengadilan%')->first();
        $wakil = Pegawai::where('jabatan', 'like', '%Wakil Ketua%')->first();
        $panitera = Pegawai::where('jabatan', 'like', '%Panitera%')->first();
        $sekretaris = Pegawai::where('jabatan', 'like', '%Sekretaris%')->first();

        // Default sample values based on official PN Yogyakarta format
        $sampleData = [
            'menimbang_a' => 'bahwa dalam rangka menindaklanjuti Surat dari Kepala Dinas Pemberdayaan Perempuan Perlindungan Anak Dan Pengendalian Penduduk Dan Keluarga Berencana Pemerintah Kota Yogyakarta Nomor 400.2/3816 Tanggal 8 September 2026 Perihal Undangan Rakor;',
            'menimbang_b' => 'bahwa yang namanya tercantum dalam Surat Tugas ini dipandang cakap dan mampu untuk melaksanakan tugas;',
            'dasar_hukum' => 'Surat dari Kepala Dinas Pemberdayaan Perempuan Perlindungan Anak Dan Pengendalian Penduduk Dan Keluarga Berencana Pemerintah Kota Yogyakarta Nomor 400.2/3816 Tanggal 8 September 2026 Perihal Undangan Rakor;',
            'maksud_tugas' => 'Mewakili Ketua Pengadilan Negeri Yogyakarta untuk hadir pada acara Rapat Koordinasi pengisian SIMEP PA (Sistem Informasi Monitoring Evaluasi Pelaporan Perlindungan Anak) 2026 Kota Yogyakarta',
            'moda_pelaksanaan_tugas' => 'hybrid',
            'hari_tanggal' => 'Rabu, 30 September 2026 s.d Kamis, 1 Oktober 2026',
            'waktu' => '13.00 s.d 15.00 WIB',
            'tempat' => "Ruang Dewi Shinta\nKantor Dinas Pemberdayaan Perempuan Perlindungan Anak dan Pengendalian Penduduk dan Keluarga Berencana Kota Yogyakarta",
            'hari_tanggal_2' => 'Rabu, 2 Oktober 2026 s.d Kamis, 3 Oktober 2026',
            'waktu_2' => '13.00 s.d 15.00 WIB',
            'tempat_2' => "Zoom Meeting\nID: 234 423 1234\nPasscode: DESK281",
        ];

        return view('surat.tugas.create', compact(
            'pegawaiList',
            'defaultNomorSurat',
            'ketua',
            'wakil',
            'panitera',
            'sekretaris',
            'sampleData'
        ));
    }

    public function generatePdf(Request $request)
    {
        $data = $this->validateAndPrepareData($request);

        $pdf = Pdf::loadView('surat.tugas.pdf', $data)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'times'
            ]);

        $fileName = 'ST_' . date('Ymd_His') . '.pdf';
        $relativeFolder = 'surat_tugas';
        $fullFolderPath = storage_path('app/public/' . $relativeFolder);
        if (!file_exists($fullFolderPath)) {
            mkdir($fullFolderPath, 0755, true);
        }

        $pdfFilePath = $relativeFolder . '/' . $fileName;
        $pdf->save(storage_path('app/public/' . $pdfFilePath));

        $namaPegawaiStr = implode(', ', $data['pegawai_tugas']->pluck('nama_lengkap')->toArray());

        ArsipSurat::create([
            'nomor_surat' => $data['nomor_surat'],
            'jenis_surat' => 'SURAT_TUGAS',
            'perihal' => 'Surat Tugas: ' . $data['maksud_tugas'],
            'pegawai_id' => $data['pegawai_tugas']->first()?->id,
            'nama_pegawai_terkait' => $namaPegawaiStr,
            'tanggal_surat' => $data['tanggal_surat_raw'],
            'file_path_pdf' => $pdfFilePath,
            'moda_pelaksanaan_tugas' => $data['moda_pelaksanaan_tugas'],
            'metadata' => [
                'lokasi' => $data['lokasi'],
                'tempat' => $data['tempat'],
                'hari_tanggal' => $data['hari_tanggal'],
                'waktu' => $data['waktu'],
                'is_hybrid' => $data['is_hybrid'],
                'hari_tanggal_2' => $data['hari_tanggal_2'],
                'waktu_2' => $data['waktu_2'],
                'tempat_2' => $data['tempat_2'],
                'moda_pelaksanaan_tugas' => $data['moda_pelaksanaan_tugas'],
                'moda_pelaksanaan_tugas_label' => $data['moda_pelaksanaan_tugas_label'],
                'tanggal_mulai' => $data['tanggal_mulai_raw'],
                'tanggal_selesai' => $data['tanggal_selesai_raw'],
                'menimbang_a' => $data['menimbang_a'],
                'dasar_hukum' => $data['dasar_hukum'],
            ],
            'user_id' => Auth::id(),
        ]);

        if ($request->input('action') === 'stream') {
            return $pdf->stream($fileName);
        }

        return response()->download(storage_path('app/public/' . $pdfFilePath), $fileName);
    }

    public function generateDocx(Request $request)
    {
        $data = $this->validateAndPrepareData($request);

        SuratDocxGeneratorService::configurePhpWord();

        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Times New Roman');
        $phpWord->setDefaultFontSize(12);

        // Match the PDF's A4 page margins: 1 cm vertically and 1.8 cm horizontally.
        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'marginTop' => 567,
            'marginBottom' => 567,
            'marginLeft' => 1020,
            'marginRight' => 1020,
        ]);

        $pCenterTight = ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.25];
        $pLeftTight = ['alignment' => Jc::START, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.25];
        $pJustifyTight = ['alignment' => Jc::BOTH, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.25];

        // 1. Kop Surat Resmi PN Yogyakarta Terpusat (KOPSURAT.jpg)
        app(SuratLetterheadService::class)->addTo($section, null, 180);

        // 2. Judul & Nomor Surat
        $section->addText(
            'SURAT TUGAS',
            ['bold' => true, 'size' => 12, 'underline' => 'single'],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 90, 'spaceAfter' => 30, 'lineHeight' => 1.25]
        );
        $section->addText(
            'Nomor: ' . $data['nomor_surat'],
            ['bold' => true, 'size' => 11],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 210, 'lineHeight' => 1.25]
        );

        // 3. Menimbang & Dasar Hukum Table
        $konsideransTable = $section->addTable([
            'alignment' => JcTable::CENTER,
            'cellMarginTop' => 15,
            'cellMarginBottom' => 15,
            'cellMarginLeft' => 0,
            'cellMarginRight' => 0
        ]);

        // Row 1: Menimbang
        $konsideransTable->addRow();
        $konsideransTable->addCell(1400, ['valign' => 'top'])->addText('Menimbang', ['size' => 12], $pLeftTight);
        $konsideransTable->addCell(200, ['valign' => 'top'])->addText(':', ['size' => 12], $pCenterTight);

        $cMenimbang = $konsideransTable->addCell(8266, ['valign' => 'top']);
        $subMenimbang = $cMenimbang->addTable(['alignment' => JcTable::START, 'cellMarginTop' => 15, 'cellMarginBottom' => 15, 'cellMarginLeft' => 0, 'cellMarginRight' => 0]);

        // a.
        $subMenimbang->addRow();
        $subMenimbang->addCell(270, ['valign' => 'top'])->addText('a.', ['size' => 12], $pLeftTight);
        $subMenimbang->addCell(7996, ['valign' => 'top'])->addText($data['menimbang_a'], ['size' => 12], $pJustifyTight);

        // b. (if exists)
        if (!empty($data['menimbang_b'])) {
            $subMenimbang->addRow();
            $subMenimbang->addCell(270, ['valign' => 'top'])->addText('b.', ['size' => 12], $pLeftTight);
            $subMenimbang->addCell(7996, ['valign' => 'top'])->addText($data['menimbang_b'], ['size' => 12], $pJustifyTight);
        }

        // Row 2: Dasar Hukum
        $konsideransTable->addRow();
        $konsideransTable->addCell(1400, ['valign' => 'top'])->addText('Dasar Hukum', ['size' => 12], $pLeftTight);
        $konsideransTable->addCell(200, ['valign' => 'top'])->addText(':', ['size' => 12], $pCenterTight);
        $konsideransTable->addCell(8266, ['valign' => 'top'])->addText($data['dasar_hukum'], ['size' => 12], $pJustifyTight);

        // 4. MENUGASKAN & Kepada :
        $section->addText(
            'MENUGASKAN',
            ['bold' => true, 'size' => 11],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 150, 'spaceAfter' => 90, 'lineHeight' => 1.25]
        );

        $kepadaTable = $section->addTable(['alignment' => JcTable::CENTER, 'cellMarginTop' => 0, 'cellMarginBottom' => 0, 'cellMarginLeft' => 0, 'cellMarginRight' => 0]);
        $kepadaTable->addRow();
        $kepadaTable->addCell(1400)->addText('Kepada', ['size' => 12], $pLeftTight);
        $kepadaTable->addCell(200)->addText(':', ['size' => 12], $pCenterTight);
        $kepadaTable->addCell(8266);

        $section->addText('', [], ['spaceBefore' => 0, 'spaceAfter' => 75, 'lineHeight' => 1.25]);

        // 5. Tabel Pegawai Ditugaskan
        $borderGrid = ['borderSize' => 6, 'borderColor' => '000000'];
        $pTable = $section->addTable([
            'alignment' => JcTable::CENTER,
            'cellMarginTop' => 60,
            'cellMarginBottom' => 60,
            'cellMarginLeft' => 90,
            'cellMarginRight' => 90
        ]);

        // Header
        $pTable->addRow();
        $pTable->addCell(592, array_merge($borderGrid, ['valign' => 'center']))->addText('No', ['size' => 10], $pCenterTight);
        $pTable->addCell(4341, array_merge($borderGrid, ['valign' => 'center']))->addText('Nama dan NIP', ['size' => 10], $pCenterTight);
        $pTable->addCell(4144, array_merge($borderGrid, ['valign' => 'center']))->addText('Jabatan dan Satuan Kerja', ['size' => 10], $pCenterTight);
        $pTable->addCell(789, array_merge($borderGrid, ['valign' => 'center']))->addText('Gol', ['size' => 10], $pCenterTight);

        $no = 1;
        foreach ($data['pegawai_tugas'] as $p) {
            $pTable->addRow();
            $pTable->addCell(592, array_merge($borderGrid, ['valign' => 'top']))->addText($no++ . '.', ['size' => 10], $pCenterTight);

            $cellNama = $pTable->addCell(4341, array_merge($borderGrid, ['valign' => 'top']));
            $cellNama->addText($p->nama_lengkap, ['bold' => true, 'size' => 10], $pLeftTight);
            $nipText = !empty($p->nip) ? 'NIP. ' . $p->nip_formatted : (!empty($p->nik) ? 'NIK. ' . $p->nik : '-');
            $cellNama->addText($nipText, ['size' => 10], $pLeftTight);

            $cellJabatan = $pTable->addCell(4144, array_merge($borderGrid, ['valign' => 'top']));
            $cellJabatan->addText($p->jabatan, ['size' => 10], $pLeftTight);
            $cellJabatan->addText($p->unit_kerja ?? 'Pengadilan Negeri Yogyakarta', ['size' => 10], $pLeftTight);

            $pTable->addCell(789, array_merge($borderGrid, ['valign' => 'top']))->addText($p->golongan ?? '-', ['size' => 10], $pCenterTight);
        }

        $section->addText('', [], ['spaceBefore' => 0, 'spaceAfter' => 150, 'lineHeight' => 1.25]);

        // 6. Untuk, Moda, Pada Detail Table
        $detailTable = $section->addTable([
            'alignment' => JcTable::CENTER,
            'cellMarginTop' => 15,
            'cellMarginBottom' => 15,
            'cellMarginLeft' => 0,
            'cellMarginRight' => 0
        ]);

        // Row 1: Untuk
        $detailTable->addRow();
        $detailTable->addCell(1400, ['valign' => 'top'])->addText('Untuk', ['size' => 12], $pLeftTight);
        $detailTable->addCell(200, ['valign' => 'top'])->addText(':', ['size' => 12], $pCenterTight);
        $detailTable->addCell(8266, ['valign' => 'top'])->addText($data['maksud_tugas'], ['size' => 12], $pJustifyTight);

        // Row 2: Moda
        $detailTable->addRow();
        $detailTable->addCell(1400, ['valign' => 'top'])->addText('Moda', ['size' => 12], $pLeftTight);
        $detailTable->addCell(200, ['valign' => 'top'])->addText(':', ['size' => 12], $pCenterTight);
        $detailTable->addCell(8266, ['valign' => 'top'])->addText($data['moda_pelaksanaan_tugas_label'] ?? 'Offline Saja', ['size' => 12], $pLeftTight);

        // Row 3: Pada
        $detailTable->addRow();
        $detailTable->addCell(1400, ['valign' => 'top'])->addText('Pada', ['size' => 12], $pLeftTight);
        $detailTable->addCell(200, ['valign' => 'top'])->addText(':', ['size' => 12], $pCenterTight);
        $cellPada =         $detailTable->addCell(8266, ['valign' => 'top']);

        $subTablePada = $cellPada->addTable([
            'alignment' => JcTable::START,
            'cellMarginTop' => 15,
            'cellMarginBottom' => 15,
            'cellMarginLeft' => 0,
            'cellMarginRight' => 0
        ]);

        // Sesi 1
        $subTablePada->addRow();
        $subTablePada->addCell(1200, ['valign' => 'top'])->addText('Hari/Tanggal', ['size' => 12], $pLeftTight);
        $subTablePada->addCell(200, ['valign' => 'top'])->addText(':', ['size' => 12], $pCenterTight);
        $subTablePada->addCell(6866, ['valign' => 'top'])->addText($data['hari_tanggal'], ['size' => 12], $pLeftTight);

        $subTablePada->addRow();
        $subTablePada->addCell(1200, ['valign' => 'top'])->addText('Waktu', ['size' => 12], $pLeftTight);
        $subTablePada->addCell(200, ['valign' => 'top'])->addText(':', ['size' => 12], $pCenterTight);
        $subTablePada->addCell(6866, ['valign' => 'top'])->addText($data['waktu'], ['size' => 12], $pLeftTight);

        $subTablePada->addRow();
        $subTablePada->addCell(1200, ['valign' => 'top'])->addText('Tempat', ['size' => 12], $pLeftTight);
        $subTablePada->addCell(200, ['valign' => 'top'])->addText(':', ['size' => 12], $pCenterTight);
        $cTempat1 = $subTablePada->addCell(6866, ['valign' => 'top']);
        $tempatLines1 = array_values(array_filter(
            array_map('trim', explode("\n", str_replace("\r", '', (string) ($data['tempat'] ?? '')))),
            static fn (string $line): bool => $line !== ''
        ));
        if (empty($tempatLines1)) {
            $cTempat1->addText('-', ['size' => 12], $pLeftTight);
        } else {
            foreach ($tempatLines1 as $lineTrimmed) {
                $cTempat1->addText($lineTrimmed, ['size' => 12], $pLeftTight);
            }
        }

        // Sesi 2 (Hybrid)
        if (!empty($data['is_hybrid'])) {
            $subTablePada->addRow();
            $subTablePada->addCell(1200)->addText('', [], ['spaceBefore' => 0, 'spaceAfter' => 90, 'lineHeight' => 1.25]);
            $subTablePada->addCell(200);
            $subTablePada->addCell(6866);

            $subTablePada->addRow();
            $subTablePada->addCell(1200, ['valign' => 'top'])->addText('Hari/Tanggal', ['size' => 12], $pLeftTight);
            $subTablePada->addCell(200, ['valign' => 'top'])->addText(':', ['size' => 12], $pCenterTight);
            $subTablePada->addCell(6866, ['valign' => 'top'])->addText((string) ($data['hari_tanggal_2'] ?: '-'), ['size' => 12], $pLeftTight);

            $subTablePada->addRow();
            $subTablePada->addCell(1200, ['valign' => 'top'])->addText('Waktu', ['size' => 12], $pLeftTight);
            $subTablePada->addCell(200, ['valign' => 'top'])->addText(':', ['size' => 12], $pCenterTight);
            $subTablePada->addCell(6866, ['valign' => 'top'])->addText((string) ($data['waktu_2'] ?: '-'), ['size' => 12], $pLeftTight);

            $subTablePada->addRow();
            $subTablePada->addCell(1200, ['valign' => 'top'])->addText('Tempat', ['size' => 12], $pLeftTight);
            $subTablePada->addCell(200, ['valign' => 'top'])->addText(':', ['size' => 12], $pCenterTight);
            $cTempat2 = $subTablePada->addCell(6866, ['valign' => 'top']);
            $tempatLines2 = array_values(array_filter(
                array_map('trim', explode("\n", str_replace("\r", '', (string) ($data['tempat_2'] ?? '')))),
                static fn (string $line): bool => $line !== ''
            ));
            if (empty($tempatLines2)) {
                $cTempat2->addText('-', ['size' => 12], $pLeftTight);
            } else {
                foreach ($tempatLines2 as $lineTrimmed) {
                    $cTempat2->addText($lineTrimmed, ['size' => 12], $pLeftTight);
                }
            }
        }

        // 7. Penutup
        $section->addText(
            'Demikian Surat Tugas ini dibuat agar dilaksanakan sebagaimana mestinya.',
            ['size' => 12],
            ['spaceBefore' => 150, 'spaceAfter' => 210, 'alignment' => Jc::BOTH, 'lineHeight' => 1.25]
        );

        // 8. Tanda Tangan
        $ttdTable = $section->addTable(['alignment' => JcTable::CENTER, 'cellMarginTop' => 0, 'cellMarginBottom' => 0, 'cellMarginLeft' => 300, 'cellMarginRight' => 0]);
        $ttdTable->addRow();
        $ttdTable->addCell(5120); // cell kosong sisi kiri

        $ttdCell = $ttdTable->addCell(4746);
        $ttdCell->addText('Yogyakarta, ' . $data['tanggal_surat_formatted'], ['size' => 12], $pLeftTight);
        $ttdCell->addText($data['jabatan_pejabat'] . ',', ['size' => 12], $pLeftTight);
        $ttdCell->addTextBreak(4, [], $pLeftTight);
        $ttdCell->addText($data['nama_pejabat'], ['size' => 12], $pLeftTight);
        if (!empty($data['nip_pejabat']) && $data['nip_pejabat'] !== '-') {
            $ttdCell->addText('NIP. ' . $data['nip_pejabat'], ['size' => 12], $pLeftTight);
        }

        $fileNameDocx = 'ST_' . date('Ymd_His') . '.docx';
        $relativeFolder = 'surat_tugas';
        $docxFilePath = $relativeFolder . '/' . $fileNameDocx;
        $absoluteDocxPath = storage_path('app/public/' . $docxFilePath);

        app(SuratDocxGeneratorService::class)->saveToPath($phpWord, $absoluteDocxPath);

        $namaPegawaiStr = implode(', ', $data['pegawai_tugas']->pluck('nama_lengkap')->toArray());

        ArsipSurat::create([
            'nomor_surat' => $data['nomor_surat'],
            'jenis_surat' => 'SURAT_TUGAS',
            'perihal' => 'Surat Tugas: ' . $data['maksud_tugas'],
            'pegawai_id' => $data['pegawai_tugas']->first()?->id,
            'nama_pegawai_terkait' => $namaPegawaiStr,
            'tanggal_surat' => $data['tanggal_surat_raw'],
            'file_path_docx' => $docxFilePath,
            'moda_pelaksanaan_tugas' => $data['moda_pelaksanaan_tugas'],
            'metadata' => [
                'format' => 'DOCX',
                'lokasi' => $data['lokasi'],
                'tempat' => $data['tempat'],
                'hari_tanggal' => $data['hari_tanggal'],
                'waktu' => $data['waktu'],
                'is_hybrid' => $data['is_hybrid'],
                'hari_tanggal_2' => $data['hari_tanggal_2'],
                'waktu_2' => $data['waktu_2'],
                'tempat_2' => $data['tempat_2'],
                'moda_pelaksanaan_tugas' => $data['moda_pelaksanaan_tugas'],
                'moda_pelaksanaan_tugas_label' => $data['moda_pelaksanaan_tugas_label'],
                'tanggal_mulai' => $data['tanggal_mulai_raw'],
                'tanggal_selesai' => $data['tanggal_selesai_raw'],
                'menimbang_a' => $data['menimbang_a'],
                'dasar_hukum' => $data['dasar_hukum'],
            ],
            'user_id' => Auth::id(),
        ]);

        return response()->download($absoluteDocxPath, $fileNameDocx, [
            'Content-Type' => SuratDocxGeneratorService::DOCX_MIME_TYPE,
        ]);
    }

    private function validateAndPrepareData(Request $request): array
    {
        $validated = $request->validate([
            'nomor_surat' => ['required', 'string', 'max:100'],
            'pegawai_ids' => ['required', 'array', 'min:1'],
            'pegawai_ids.*' => ['exists:pegawai,id'],
            'maksud_tugas' => ['required', 'string'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'tempat' => ['nullable', 'string'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date'],
            'hari_tanggal' => ['nullable', 'string', 'max:255'],
            'waktu' => ['nullable', 'string', 'max:100'],
            'moda_pelaksanaan_tugas' => ['nullable', 'string', 'in:offline,online,hybrid'],
            'tanggal_mulai_2' => ['nullable', 'date'],
            'tanggal_selesai_2' => ['nullable', 'date'],
            'hari_tanggal_2' => ['nullable', 'string', 'max:255'],
            'waktu_2' => ['nullable', 'string', 'max:100'],
            'tempat_2' => ['nullable', 'string'],
            'tanggal_surat' => ['required', 'date'],
            'nama_pejabat' => ['required', 'string', 'max:255'],
            'nip_pejabat' => ['nullable', 'string', 'max:50'],
            'jabatan_pejabat' => ['nullable', 'string', 'max:255'],
            'pejabat_tipe' => ['nullable', 'string', 'max:50'],
            'menimbang_a' => ['nullable', 'string'],
            'menimbang_b' => ['nullable', 'string'],
            'dasar_hukum' => ['nullable', 'string'],
        ]);

        $pegawaiList = Pegawai::whereIn('id', $validated['pegawai_ids'])->get();

        $tglMulai = !empty($validated['tanggal_mulai']) ? Carbon::parse($validated['tanggal_mulai']) : Carbon::today();
        $tglSelesai = !empty($validated['tanggal_selesai']) ? Carbon::parse($validated['tanggal_selesai']) : $tglMulai->copy();
        $tglSurat = Carbon::parse($validated['tanggal_surat']);

        // Set 1 (Offline / Utama)
        if (!empty($validated['hari_tanggal'])) {
            $hariTanggalStr = $validated['hari_tanggal'];
        } else {
            $hariTanggalStr = $this->formatHariTanggalIndo($tglMulai);
            if ($tglMulai->ne($tglSelesai)) {
                $hariTanggalStr .= ' s.d ' . $this->formatHariTanggalIndo($tglSelesai);
            }
        }

        $waktuStr = !empty($validated['waktu']) ? $validated['waktu'] : '13.00 s.d 15.00 WIB';
        $tempatStr = !empty($validated['tempat']) ? $validated['tempat'] : (!empty($validated['lokasi']) ? $validated['lokasi'] : 'Pengadilan Negeri Yogyakarta');
        $lokasiStr = !empty($validated['lokasi']) ? $validated['lokasi'] : $tempatStr;

        $modaPelaksanaanTugas = $validated['moda_pelaksanaan_tugas'] ?? 'offline';
        $isHybrid = ($modaPelaksanaanTugas === 'hybrid');

        $modaPelaksanaanTugasLabel = match ($modaPelaksanaanTugas) {
            'online' => 'Online Saja',
            'hybrid' => 'Offline + Online (Hybrid)',
            default => 'Offline Saja',
        };

        // Set 2 (Online / Hybrid)
        $tglMulai2 = !empty($validated['tanggal_mulai_2']) ? Carbon::parse($validated['tanggal_mulai_2']) : null;
        $tglSelesai2 = !empty($validated['tanggal_selesai_2']) ? Carbon::parse($validated['tanggal_selesai_2']) : ($tglMulai2 ? $tglMulai2->copy() : null);

        if (!empty($validated['hari_tanggal_2'])) {
            $hariTanggalStr2 = $validated['hari_tanggal_2'];
        } elseif ($tglMulai2) {
            $hariTanggalStr2 = $this->formatHariTanggalIndo($tglMulai2);
            if ($tglSelesai2 && $tglMulai2->ne($tglSelesai2)) {
                $hariTanggalStr2 .= ' s.d ' . $this->formatHariTanggalIndo($tglSelesai2);
            }
        } else {
            $hariTanggalStr2 = '';
        }

        $waktuStr2 = !empty($validated['waktu_2']) ? $validated['waktu_2'] : '';
        $tempatStr2 = !empty($validated['tempat_2']) ? $validated['tempat_2'] : '';

        $menimbangA = !empty($validated['menimbang_a']) 
            ? $validated['menimbang_a'] 
            : 'bahwa dalam rangka menindaklanjuti pelaksanaan tugas kedinasan pada Pengadilan Negeri Yogyakarta;';

        $menimbangB = !empty($validated['menimbang_b']) 
            ? $validated['menimbang_b'] 
            : 'bahwa yang namanya tercantum dalam Surat Tugas ini dipandang cakap dan mampu untuk melaksanakan tugas;';

        $dasarHukum = !empty($validated['dasar_hukum']) 
            ? $validated['dasar_hukum'] 
            : 'Surat Keputusan Ketua Pengadilan Negeri Yogyakarta tentang Penugasan Pegawai;';

        $jabatanPejabat = !empty($validated['jabatan_pejabat']) ? $validated['jabatan_pejabat'] : 'Ketua';
        $nipPejabat = !empty($validated['nip_pejabat']) ? $validated['nip_pejabat'] : '-';

        return [
            'nomor_surat' => $validated['nomor_surat'],
            'pegawai_tugas' => $pegawaiList,
            'menimbang_a' => $menimbangA,
            'menimbang_b' => $menimbangB,
            'dasar_hukum' => $dasarHukum,
            'maksud_tugas' => $validated['maksud_tugas'],
            'moda_pelaksanaan_tugas' => $modaPelaksanaanTugas,
            'moda_pelaksanaan_tugas_label' => $modaPelaksanaanTugasLabel,
            'is_hybrid' => $isHybrid,
            'hari_tanggal' => $hariTanggalStr,
            'waktu' => $waktuStr,
            'tempat' => $tempatStr,
            'lokasi' => $lokasiStr,
            'hari_tanggal_2' => $hariTanggalStr2,
            'waktu_2' => $waktuStr2,
            'tempat_2' => $tempatStr2,
            'tanggal_mulai_raw' => $tglMulai->format('Y-m-d'),
            'tanggal_selesai_raw' => $tglSelesai->format('Y-m-d'),
            'waktu_pelaksanaan' => $hariTanggalStr,
            'tanggal_surat_raw' => $validated['tanggal_surat'],
            'tanggal_surat_formatted' => $this->formatTanggalIndo($tglSurat),
            'jabatan_pejabat' => $jabatanPejabat,
            'nama_pejabat' => $validated['nama_pejabat'],
            'nip_pejabat' => $nipPejabat,
        ];
    }

    private function getRomawi(int $bulan): string
    {
        $map = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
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

    private function formatHariTanggalIndo(Carbon $date): string
    {
        $hariMap = [
            0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu',
            4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'
        ];
        $namaHari = $hariMap[$date->dayOfWeek] ?? '';
        return $namaHari . ', ' . $this->formatTanggalIndo($date);
    }
}
