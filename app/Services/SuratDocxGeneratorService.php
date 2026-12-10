<?php

namespace App\Services;

use Illuminate\Support\Collection;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SuratDocxGeneratorService
{
    public const DOCX_MIME_TYPE = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    public function __construct(
        private readonly SuratLetterheadService $letterhead
    ) {
    }

    /**
     * Pastikan konfigurasi global PhpWord aman:
     * 1. Aktifkan output XML escaping agar karakter &, <, >, kutip tidak merusak word/document.xml.
     * 2. Arahkan direktori temporer PhpWord ke storage lokal (fallback ke sys_get_temp_dir bila perlu).
     */
    public static function configurePhpWord(): void
    {
        Settings::setOutputEscapingEnabled(true);

        $tempDir = storage_path('app/private/tmp_phpword');
        if (!is_dir($tempDir)) {
            @mkdir($tempDir, 0755, true);
        }

        if (is_dir($tempDir)) {
            Settings::setTempDir($tempDir);
        }
    }

    /**
     * 1. KPPI — Surat Pengantar Usul KPPI ke Ketua Pengadilan Tinggi Yogyakarta (A4 Portrait).
     */
    public function buildKppiSuratPengantar(array $data): PhpWord
    {
        $phpWord = $this->createDocument(11);
        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'marginTop' => 850,
            'marginBottom' => 850,
            'marginLeft' => 1134,
            'marginRight' => 1134,
        ]);

        $this->letterhead->addTo($section, null, 200);

        $pLeft = ['alignment' => Jc::START, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.25];
        $pCenter = ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.25];
        $pJustifyIndent = ['alignment' => Jc::BOTH, 'indentation' => ['firstLine' => 480], 'spaceBefore' => 120, 'spaceAfter' => 120, 'lineHeight' => 1.3];

        $pegawai = $data['pegawai'];
        $pengajuan = $data['pengajuan'];

        // Header Nomor/Lampiran/Perihal & Tujuan PT Yogyakarta
        $headerTable = $section->addTable(['alignment' => JcTable::CENTER, 'cellMarginTop' => 0, 'cellMarginBottom' => 0, 'cellMarginLeft' => 0, 'cellMarginRight' => 0]);
        $headerTable->addRow();

        $cLeft = $headerTable->addCell(5301, ['valign' => 'top']);
        $subLeft = $cLeft->addTable(['alignment' => JcTable::START, 'cellMarginTop' => 0, 'cellMarginBottom' => 0, 'cellMarginLeft' => 0, 'cellMarginRight' => 0]);

        $subLeft->addRow();
        $subLeft->addCell(1125)->addText('Nomor', ['size' => 10.5], $pLeft);
        $subLeft->addCell(200)->addText(':', ['size' => 10.5], $pLeft);
        $subLeft->addCell(3976)->addText((string) $data['nomor_surat'], ['bold' => true, 'size' => 10.5], $pLeft);

        $subLeft->addRow();
        $subLeft->addCell(1125)->addText('Lampiran', ['size' => 10.5], $pLeft);
        $subLeft->addCell(200)->addText(':', ['size' => 10.5], $pLeft);
        $subLeft->addCell(3976)->addText('1 (satu) berkas', ['size' => 10.5], $pLeft);

        $subLeft->addRow();
        $subLeft->addCell(1125)->addText('Perihal', ['size' => 10.5], $pLeft);
        $subLeft->addCell(200)->addText(':', ['size' => 10.5], $pLeft);
        $cPerihal = $subLeft->addCell(3976);
        $cPerihal->addText('Usul Kenaikan Pangkat Penyesuaian Ijazah (KPPI)', ['bold' => true, 'underline' => 'single', 'size' => 10.5], $pLeft);
        $cPerihal->addText('Periode TMT ' . $data['periode_tmt_formatted'], ['size' => 10.5], $pLeft);
        $cPerihal->addText('a.n. ' . $pegawai->nama_lengkap, ['size' => 10.5], $pLeft);

        $cRight = $headerTable->addCell(4337, ['valign' => 'top', 'marginLeft' => 260]);
        $cRight->addText('Yogyakarta, ' . $data['tanggal_surat_formatted'], ['size' => 10.5], $pLeft);
        $cRight->addTextBreak(1, [], $pLeft);
        $cRight->addText('Kepada Yth.', ['size' => 10.5], $pLeft);
        $cRight->addText('Ketua Pengadilan Tinggi Yogyakarta', ['bold' => true, 'size' => 10.5], $pLeft);
        $cRight->addText('u.p. Kepala Bagian Perencanaan dan Kepegawaian', ['size' => 10.5], $pLeft);
        $cRight->addText('di -', ['size' => 10.5], $pLeft);
        $cRight->addText('    Y O G Y A K A R T A', ['bold' => true, 'underline' => 'single', 'size' => 10.5], $pLeft);

        // Paragraf Pembuka
        $openRun = $section->addTextRun($pJustifyIndent);
        $openRun->addText(
            'Dengan hormat, bersama ini kami sampaikan usulan Kenaikan Pangkat Pilihan Penyesuaian Ijazah (KPPI) berdasarkan PP Nomor 99 Tahun 2000 jo. PP Nomor 12 Tahun 2002 Pasal 18, Peraturan Kepala BKN Nomor 33 Tahun 2011, dan Peraturan BKN Nomor 4 Tahun 2025 untuk periode TMT ',
            ['size' => 10.5]
        );
        $openRun->addText((string) $data['periode_tmt_formatted'], ['bold' => true, 'size' => 10.5]);
        $openRun->addText(' (Nomor Registrasi: ', ['size' => 10.5]);
        $openRun->addText((string) $pengajuan->nomor_registrasi, ['bold' => true, 'size' => 10.5]);
        $openRun->addText('), atas nama pegawai Pengadilan Negeri Yogyakarta sebagai berikut:', ['size' => 10.5]);

        // Tabel Pegawai
        $gridCell = ['borderSize' => 6, 'borderColor' => '000000', 'valign' => 'top'];
        $headerCell = ['borderSize' => 6, 'borderColor' => '000000', 'bgColor' => 'F0F0F0', 'valign' => 'center'];
        $table = $section->addTable([
            'alignment' => JcTable::CENTER,
            'cellMarginTop' => 60,
            'cellMarginBottom' => 60,
            'cellMarginLeft' => 80,
            'cellMarginRight' => 80,
        ]);

        $table->addRow();
        $table->addCell(500, $headerCell)->addText('No', ['bold' => true, 'size' => 10], $pCenter);
        $table->addCell(2600, $headerCell)->addText('Nama / NIP', ['bold' => true, 'size' => 10], $pCenter);
        $table->addCell(2100, $headerCell)->addText('Jabatan / Kategori', ['bold' => true, 'size' => 10], $pCenter);
        $table->addCell(1738, $headerCell)->addText('Pangkat/Golongan (Lama -> Usulan)', ['bold' => true, 'size' => 10], $pCenter);
        $table->addCell(2700, $headerCell)->addText('Ijazah Baru / Perguruan Tinggi', ['bold' => true, 'size' => 10], $pCenter);

        $table->addRow();
        $table->addCell(500, $gridCell)->addText('1.', ['size' => 10], $pCenter);

        $cNama = $table->addCell(2600, $gridCell);
        $cNama->addText((string) $pegawai->nama_lengkap, ['bold' => true, 'size' => 10], $pLeft);
        $cNama->addText('NIP. ' . $pegawai->nip_formatted, ['size' => 10], $pLeft);

        $cJab = $table->addCell(2100, $gridCell);
        $cJab->addText((string) $pegawai->jabatan, ['size' => 10], $pLeft);
        $cJab->addText('(' . $pengajuan->kategori_jabatan_snapshot . ')', ['italic' => true, 'size' => 10], $pLeft);
        $cJab->addText((string) $pegawai->unit_kerja, ['size' => 10], $pLeft);

        $cGol = $table->addCell(1738, $gridCell);
        $cGol->addText("{$pegawai->pangkat} ({$pengajuan->golongan_asal})", ['size' => 10], $pCenter);
        $cGol->addText('ke', ['size' => 9.5], $pCenter);
        $cGol->addText("{$data['target_pangkat']} ({$pengajuan->golongan_tujuan})", ['bold' => true, 'size' => 10], $pCenter);

        $cIjazah = $table->addCell(2700, $gridCell);
        $cIjazah->addText("{$pengajuan->jenjang_label} - {$pengajuan->program_studi}", ['bold' => true, 'size' => 10], $pLeft);
        $cIjazah->addText("{$pengajuan->nama_perguruan_tinggi} (Akreditasi: {$pengajuan->akreditasi_prodi})", ['size' => 10], $pLeft);
        $cIjazah->addText("No. Ijazah: {$pengajuan->nomor_ijazah}", ['size' => 10], $pLeft);

        // Checklist Berkas Wajib
        $section->addText(
            'Kelengkapan berkas pendukung yang telah diverifikasi oleh Sub Bagian Kepegawaian PN Yogyakarta:',
            ['size' => 10.5],
            ['spaceBefore' => 140, 'spaceAfter' => 60, 'lineHeight' => 1.25]
        );

        $wajibDocs = ($pengajuan->dokumen ?? collect())->where('is_wajib', true)->values();
        if ($wajibDocs->isEmpty()) {
            $section->addText(
                '- Daftar kelengkapan berkas terlampir pada sistem SI-KPPI.',
                ['size' => 10, 'italic' => true],
                ['indentation' => ['left' => 320], 'spaceBefore' => 0, 'spaceAfter' => 30, 'lineHeight' => 1.2]
            );
        } else {
            foreach ($wajibDocs as $idx => $doc) {
                $section->addText(
                    ($idx + 1) . ". {$doc->nama_dokumen} ({$doc->status_label})",
                    ['size' => 10],
                    ['indentation' => ['left' => 320], 'spaceBefore' => 0, 'spaceAfter' => 30, 'lineHeight' => 1.2]
                );
            }
        }

        // Penutup
        $section->addText(
            'Demikian usulan ini kami sampaikan untuk dapat diproses dan diteruskan kepada Direktorat Jenderal Badan Peradilan Umum / Biro Kepegawaian Mahkamah Agung RI serta SIASN BKN sesuai ketentuan yang berlaku. Atas perhatian dan perkenan Bapak/Ibu, kami ucapkan terima kasih.',
            ['size' => 10.5],
            $pJustifyIndent
        );

        // Tanda Tangan
        $this->addRightSignatureBlock($section, 'KETUA PENGADILAN NEGERI YOGYAKARTA,', (string) $data['nama_pejabat'], (string) $data['nip_pejabat']);

        return $phpWord;
    }

    /**
     * 2. KPPI — Surat Keterangan Uraian Tugas (A4 Portrait).
     */
    public function buildKppiUraianTugas(array $data): PhpWord
    {
        $phpWord = $this->createDocument(11);
        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'marginTop' => 850,
            'marginBottom' => 850,
            'marginLeft' => 1134,
            'marginRight' => 1134,
        ]);

        $this->letterhead->addTo($section, null, 200);

        $pJustify = ['alignment' => Jc::BOTH, 'spaceBefore' => 80, 'spaceAfter' => 80, 'lineHeight' => 1.3];

        $section->addText(
            'SURAT KETERANGAN URAIAN TUGAS',
            ['bold' => true, 'underline' => 'single', 'size' => 12],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 40, 'spaceAfter' => 30]
        );
        $section->addText(
            'Nomor: ' . $data['nomor_surat'],
            ['bold' => true, 'size' => 10.5],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 180]
        );

        $section->addText('Yang bertanda tangan di bawah ini:', ['size' => 10.5], $pJustify);
        $this->addKeyValueTable($section, [
            ['Nama', (string) $data['nama_pejabat'], true],
            ['NIP', (string) $data['nip_pejabat'], false],
            ['Pangkat / Gol. Ruang', (string) $data['pangkat_pejabat'], false],
            ['Jabatan', (string) $data['jabatan_pejabat'], false],
            ['Unit Kerja', 'Pengadilan Negeri Yogyakarta Kelas I A Khusus', false],
        ]);

        $pegawai = $data['pegawai'];
        $pengajuan = $data['pengajuan'];

        $section->addText('Dengan ini menerangkan bahwa Pegawai Negeri Sipil di bawah ini:', ['size' => 10.5], $pJustify);
        $this->addKeyValueTable($section, [
            ['Nama', (string) $pegawai->nama_lengkap, true],
            ['NIP', (string) $pegawai->nip_formatted, false],
            ['Pangkat / Gol. Ruang', "{$pegawai->pangkat} ({$pegawai->golongan})", false],
            ['Jabatan / Kategori', "{$pegawai->jabatan} ({$pengajuan->kategori_jabatan_snapshot})", false],
            ['Unit Kerja', "{$pegawai->unit_kerja}, Pengadilan Negeri Yogyakarta", false],
            ['Ijazah Baru Diperoleh', "{$pengajuan->jenjang_label} - {$pengajuan->program_studi}, {$pengajuan->nama_perguruan_tinggi} (No. {$pengajuan->nomor_ijazah}, Tgl. {$data['tanggal_ijazah_formatted']})", false],
        ]);

        $section->addText(
            'Benar yang bersangkutan melaksanakan tugas pada Pengadilan Negeri Yogyakarta yang memiliki keterkaitan langsung dengan bidang pendidikan pada ijazah yang diperoleh, dengan uraian tugas sebagai berikut:',
            ['size' => 10.5],
            $pJustify
        );

        $uraianList = $data['uraian_list'] instanceof Collection ? $data['uraian_list']->values() : collect($data['uraian_list'])->values();
        foreach ($uraianList as $idx => $poin) {
            $section->addText(
                ($idx + 1) . '. ' . $poin,
                ['size' => 10.5],
                ['alignment' => Jc::BOTH, 'indentation' => ['left' => 360, 'hanging' => 240], 'spaceBefore' => 20, 'spaceAfter' => 40, 'lineHeight' => 1.3]
            );
        }

        $section->addText(
            'Demikian Surat Keterangan Uraian Tugas ini dibuat dengan sebenarnya sebagai kelengkapan persyaratan usul Kenaikan Pangkat Penyesuaian Ijazah (KPPI) sesuai Peraturan Kepala BKN Nomor 33 Tahun 2011 dan PP Nomor 99 Tahun 2000 jo. PP Nomor 12 Tahun 2002.',
            ['size' => 10.5],
            $pJustify
        );

        $this->addRightSignatureBlock(
            $section,
            'KETUA PENGADILAN NEGERI YOGYAKARTA,',
            (string) $data['nama_pejabat'],
            (string) $data['nip_pejabat'],
            'Yogyakarta, ' . $data['tanggal_surat_formatted']
        );

        return $phpWord;
    }

    /**
     * 3. KPPI — Laporan Monitoring Pengajuan KPPI (A4 Landscape).
     */
    public function buildKppiMonitoringLaporan(array $data): PhpWord
    {
        $phpWord = $this->createDocument(9.5);
        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'orientation' => 'landscape',
            'marginTop' => 680,
            'marginBottom' => 680,
            'marginLeft' => 850,
            'marginRight' => 850,
        ]);

        $this->letterhead->addTo($section, 538.0, 140);

        $pCenter = ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.2];
        $pLeft = ['alignment' => Jc::START, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.2];

        $section->addText(
            'LAPORAN MONITORING KENAIKAN PANGKAT PENYESUAIAN IJAZAH (KPPI)',
            ['bold' => true, 'underline' => 'single', 'size' => 11.5],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 20, 'spaceAfter' => 30]
        );
        $section->addText(
            'Pengadilan Negeri Yogyakarta Kelas I A Khusus • Dicetak: ' . $data['tglCetak'],
            ['size' => 9],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 120]
        );

        $headerCell = ['borderSize' => 6, 'borderColor' => '333333', 'bgColor' => 'EAF2ED', 'valign' => 'center'];
        $gridCell = ['borderSize' => 6, 'borderColor' => '333333', 'valign' => 'top'];

        $table = $section->addTable([
            'alignment' => JcTable::CENTER,
            'cellMarginTop' => 50,
            'cellMarginBottom' => 50,
            'cellMarginLeft' => 65,
            'cellMarginRight' => 65,
        ]);

        // Total lebar konten landscape ~15138 twips
        $widths = [550, 1950, 2700, 1700, 1350, 2600, 1200, 1000, 2088];
        $headers = ['No', 'No. Registrasi', 'Nama / NIP', 'Kategori / Jabatan', 'Golongan', 'Ijazah Baru & PT', 'TMT Usulan', 'UPKP', 'Status & Tracking'];

        $table->addRow();
        foreach ($headers as $i => $h) {
            $table->addCell($widths[$i], $headerCell)->addText($h, ['bold' => true, 'size' => 8.5], $pCenter);
        }

        $dataList = $data['dataList'] instanceof Collection ? $data['dataList']->values() : collect($data['dataList'])->values();

        if ($dataList->isEmpty()) {
            $table->addRow();
            $table->addCell(array_sum($widths), array_merge($gridCell, ['gridSpan' => 9]))
                ->addText('Belum ada data pengajuan KPPI sesuai filter.', ['size' => 9], $pCenter);
        } else {
            foreach ($dataList as $idx => $item) {
                $table->addRow();
                $table->addCell($widths[0], $gridCell)->addText((string) ($idx + 1), ['size' => 8.5], $pCenter);
                $table->addCell($widths[1], $gridCell)->addText((string) $item->nomor_registrasi, ['size' => 8.5], $pLeft);

                $cNama = $table->addCell($widths[2], $gridCell);
                $cNama->addText((string) ($item->pegawai->nama_lengkap ?? '-'), ['bold' => true, 'size' => 8.5], $pLeft);
                $cNama->addText('NIP. ' . ($item->pegawai->nip_formatted ?? '-'), ['size' => 8], $pLeft);

                $cKat = $table->addCell($widths[3], $gridCell);
                $cKat->addText((string) $item->kategori_jabatan_snapshot, ['size' => 8.5], $pLeft);
                $cKat->addText((string) ($item->pegawai->jabatan ?? '-'), ['size' => 8], $pLeft);

                $table->addCell($widths[4], $gridCell)->addText("{$item->golongan_asal} -> {$item->golongan_tujuan}", ['bold' => true, 'size' => 8.5], $pCenter);

                $cIjz = $table->addCell($widths[5], $gridCell);
                $cIjz->addText("{$item->jenjang_label} ({$item->program_studi})", ['size' => 8.5], $pLeft);
                $cIjz->addText((string) $item->nama_perguruan_tinggi, ['size' => 8], $pLeft);

                $table->addCell($widths[6], $gridCell)->addText($item->periode_tmt_usulan ? $item->periode_tmt_usulan->format('d-m-Y') : '-', ['size' => 8.5], $pCenter);
                $table->addCell($widths[7], $gridCell)->addText($item->wajib_upkp ? 'Wajib' : 'Bebas', ['size' => 8.5], $pCenter);

                $cStat = $table->addCell($widths[8], $gridCell);
                $cStat->addText((string) $item->status_label, ['bold' => true, 'size' => 8.5], $pLeft);
                if (!empty($item->nomor_tracking_siasn)) {
                    $cStat->addText('SIASN: ' . $item->nomor_tracking_siasn, ['size' => 8], $pLeft);
                }
            }
        }

        $section->addText(
            "Total Data: {$dataList->count()} pengajuan • Alur: PN Yogyakarta -> PT Yogyakarta -> Ditjen Badilum / MA -> SIASN BKN",
            ['size' => 8.5],
            ['alignment' => Jc::END, 'spaceBefore' => 140, 'spaceAfter' => 0]
        );

        return $phpWord;
    }

    /**
     * 4. Pensiun — Formulir DPCP / Biodata Calon Penerima Pensiun (A4 Portrait).
     */
    public function buildPensiunDpcp(array $data): PhpWord
    {
        $phpWord = $this->createDocument(10.5);
        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'marginTop' => 794,
            'marginBottom' => 794,
            'marginLeft' => 1020,
            'marginRight' => 1020,
        ]);

        $this->letterhead->addTo($section, null, 160);

        $pCenter = ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.2];
        $pLeft = ['alignment' => Jc::START, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.2];

        $pengajuan = $data['pengajuan'];
        $pegawai = $data['pegawai'];
        $keluarga = $data['keluarga'] instanceof Collection ? $data['keluarga']->values() : collect($data['keluarga'])->values();

        $section->addText(
            'DATA PERORANGAN CALON PENERIMA PENSIUN (DPCP)',
            ['bold' => true, 'underline' => 'single', 'size' => 11.5],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 20, 'spaceAfter' => 20]
        );
        $section->addText(
            "Nomor Registrasi: {$pengajuan->nomor_registrasi} • Jenis: {$pengajuan->jenis_label}",
            ['size' => 9.5],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 140]
        );

        $sectionBarStyle = ['borderSize' => 6, 'borderColor' => '000000', 'bgColor' => 'F0F4F1', 'valign' => 'center'];
        $cellStyle = ['borderSize' => 6, 'borderColor' => '000000', 'valign' => 'top'];
        $headerCell = ['borderSize' => 6, 'borderColor' => '000000', 'bgColor' => 'F2F2F2', 'valign' => 'center'];

        // Bagian I: Keterangan Pribadi & Kepegawaian
        $infoTable = $section->addTable([
            'alignment' => JcTable::CENTER,
            'cellMarginTop' => 45,
            'cellMarginBottom' => 45,
            'cellMarginLeft' => 80,
            'cellMarginRight' => 80,
        ]);
        $infoTable->addRow();
        $infoTable->addCell(9866, array_merge($sectionBarStyle, ['gridSpan' => 2]))
            ->addText('I. KETERANGAN PRIBADI & KEPEGAWAIAN', ['bold' => true, 'size' => 10], $pLeft);

        $rekening = trim(((string) ($pengajuan->nomor_rekening_taspen ?? '')) . ($pengajuan->nama_bank_taspen ? ' - ' . $pengajuan->nama_bank_taspen : ''));
        $rekening = $rekening !== '' ? $rekening : '-';
        $rows = [
            ['1. Nama Lengkap', (string) $pegawai->nama_lengkap, true],
            ['2. NIP', (string) $pegawai->nip_formatted, false],
            ['3. Tempat / Tanggal Lahir', ($pegawai->tempat_lahir ?: '-') . ', ' . $data['tanggal_lahir_formatted'], false],
            ['4. Pangkat / Golongan Ruang', "{$pegawai->pangkat} ({$pegawai->golongan})", false],
            ['5. Jabatan / Kategori', "{$pegawai->jabatan} ({$pengajuan->kategori_jabatan_snapshot})", false],
            ['6. Unit Kerja', "{$pegawai->unit_kerja}, Pengadilan Negeri Yogyakarta Kelas I A Khusus", false],
            ['7. TMT CPNS', (string) $data['tmt_cpns_formatted'], false],
            ['8. Batas Usia Pensiun (BUP)', "{$pengajuan->bup_usia} Tahun ({$pengajuan->dasar_hukum_bup})", false],
            ['9. TMT Pensiun', (string) $data['tmt_pensiun_formatted'], true],
            ['10. Masa Kerja Pensiun (s.d. TMT)', "{$pengajuan->masa_kerja_tahun} Tahun {$pengajuan->masa_kerja_bulan} Bulan", true],
            ['11. Gaji Pokok Terakhir', (string) $pegawai->gaji_pokok_formatted, false],
            ['12. Rekening Pembayaran Taspen', $rekening, false],
            ['13. Alamat Setelah Pensiun', (string) ($pengajuan->alamat_setelah_pensiun ?: '-'), false],
        ];

        foreach ($rows as [$label, $value, $bold]) {
            $infoTable->addRow();
            $infoTable->addCell(3450, $cellStyle)->addText($label, ['size' => 10], $pLeft);
            $infoTable->addCell(6416, $cellStyle)->addText($value, ['bold' => $bold, 'size' => 10], $pLeft);
        }

        $section->addText('', [], ['spaceBefore' => 0, 'spaceAfter' => 120]);

        // Bagian II: Susunan Keluarga
        $famTable = $section->addTable([
            'alignment' => JcTable::CENTER,
            'cellMarginTop' => 45,
            'cellMarginBottom' => 45,
            'cellMarginLeft' => 70,
            'cellMarginRight' => 70,
        ]);
        $famTable->addRow();
        $famTable->addCell(9866, array_merge($sectionBarStyle, ['gridSpan' => 6]))
            ->addText('II. SUSUNAN KELUARGA (ISTRI / SUAMI & ANAK TERTANGGUNG)', ['bold' => true, 'size' => 10], $pLeft);

        $famWidths = [600, 1380, 2766, 1580, 1380, 2160];
        $famHeaders = ['No', 'Hubungan', 'Nama Lengkap', 'Tanggal Lahir', 'Tanggal Nikah', 'Pekerjaan / Sekolah'];
        $famTable->addRow();
        foreach ($famHeaders as $i => $h) {
            $famTable->addCell($famWidths[$i], $headerCell)->addText($h, ['bold' => true, 'size' => 9.5], $pCenter);
        }

        if ($keluarga->isEmpty()) {
            $famTable->addRow();
            $famTable->addCell(9866, array_merge($cellStyle, ['gridSpan' => 6]))
                ->addText('Tidak ada data tanggungan keluarga yang dicantumkan.', ['size' => 9.5], $pCenter);
        } else {
            foreach ($keluarga as $idx => $k) {
                $famTable->addRow();
                $famTable->addCell($famWidths[0], $cellStyle)->addText(($idx + 1) . '.', ['size' => 9.5], $pCenter);
                $famTable->addCell($famWidths[1], $cellStyle)->addText((string) $k->hubungan, ['size' => 9.5], $pCenter);
                $famTable->addCell($famWidths[2], $cellStyle)->addText((string) $k->nama, ['size' => 9.5], $pLeft);
                $famTable->addCell($famWidths[3], $cellStyle)->addText($k->tanggal_lahir ? $k->tanggal_lahir->format('d-m-Y') : '-', ['size' => 9.5], $pCenter);
                $famTable->addCell($famWidths[4], $cellStyle)->addText($k->tanggal_nikah ? $k->tanggal_nikah->format('d-m-Y') : '-', ['size' => 9.5], $pCenter);
                $famTable->addCell($famWidths[5], $cellStyle)->addText((string) ($k->pekerjaan_sekolah ?? '-'), ['size' => 9.5], $pLeft);
            }
        }

        // Tanda Tangan Dua Kolom (Ketua PN & Pegawai)
        $section->addText('', [], ['spaceBefore' => 120, 'spaceAfter' => 60]);
        $ttdTable = $section->addTable(['alignment' => JcTable::CENTER, 'cellMarginTop' => 0, 'cellMarginBottom' => 0]);
        $ttdTable->addRow();

        $leftTtd = $ttdTable->addCell(4736, ['valign' => 'top']);
        $leftTtd->addText('Mengetahui,', ['size' => 10], $pCenter);
        $leftTtd->addText('KETUA PENGADILAN NEGERI YOGYAKARTA,', ['bold' => true, 'size' => 10], $pCenter);
        $leftTtd->addTextBreak(4, [], $pCenter);
        $leftTtd->addText((string) $data['nama_pejabat'], ['bold' => true, 'underline' => 'single', 'size' => 10], $pCenter);
        $leftTtd->addText('NIP. ' . $data['nip_pejabat'], ['size' => 10], $pCenter);

        $ttdTable->addCell(394);

        $rightTtd = $ttdTable->addCell(4736, ['valign' => 'top']);
        $rightTtd->addText('Yogyakarta, ' . $data['tanggal_surat_formatted'], ['size' => 10], $pCenter);
        $rightTtd->addText('PEGAWAI YANG BERSANGKUTAN,', ['bold' => true, 'size' => 10], $pCenter);
        $rightTtd->addTextBreak(4, [], $pCenter);
        $rightTtd->addText((string) $pegawai->nama_lengkap, ['bold' => true, 'underline' => 'single', 'size' => 10], $pCenter);
        $rightTtd->addText('NIP. ' . $pegawai->nip_formatted, ['size' => 10], $pCenter);

        return $phpWord;
    }

    /**
     * 5. Pensiun — Surat Pengantar Usul Pensiun ke Ketua Pengadilan Tinggi Yogyakarta (A4 Portrait).
     */
    public function buildPensiunSuratPengantar(array $data): PhpWord
    {
        $phpWord = $this->createDocument(11);
        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'marginTop' => 850,
            'marginBottom' => 850,
            'marginLeft' => 1134,
            'marginRight' => 1134,
        ]);

        $this->letterhead->addTo($section, null, 200);

        $pLeft = ['alignment' => Jc::START, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.25];
        $pCenter = ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.25];
        $pJustifyIndent = ['alignment' => Jc::BOTH, 'indentation' => ['firstLine' => 480], 'spaceBefore' => 120, 'spaceAfter' => 120, 'lineHeight' => 1.3];

        $pegawai = $data['pegawai'];
        $pengajuan = $data['pengajuan'];

        // Header Surat
        $headerTable = $section->addTable(['alignment' => JcTable::CENTER, 'cellMarginTop' => 0, 'cellMarginBottom' => 0, 'cellMarginLeft' => 0, 'cellMarginRight' => 0]);
        $headerTable->addRow();

        $cLeft = $headerTable->addCell(5301, ['valign' => 'top']);
        $subLeft = $cLeft->addTable(['alignment' => JcTable::START, 'cellMarginTop' => 0, 'cellMarginBottom' => 0, 'cellMarginLeft' => 0, 'cellMarginRight' => 0]);

        $subLeft->addRow();
        $subLeft->addCell(1125)->addText('Nomor', ['size' => 10.5], $pLeft);
        $subLeft->addCell(200)->addText(':', ['size' => 10.5], $pLeft);
        $subLeft->addCell(3976)->addText((string) $data['nomor_surat'], ['bold' => true, 'size' => 10.5], $pLeft);

        $subLeft->addRow();
        $subLeft->addCell(1125)->addText('Lampiran', ['size' => 10.5], $pLeft);
        $subLeft->addCell(200)->addText(':', ['size' => 10.5], $pLeft);
        $subLeft->addCell(3976)->addText('1 (satu) berkas', ['size' => 10.5], $pLeft);

        $subLeft->addRow();
        $subLeft->addCell(1125)->addText('Perihal', ['size' => 10.5], $pLeft);
        $subLeft->addCell(200)->addText(':', ['size' => 10.5], $pLeft);
        $cPerihal = $subLeft->addCell(3976);
        $cPerihal->addText('Usul Pemberhentian & Pemberian Pensiun PNS', ['bold' => true, 'underline' => 'single', 'size' => 10.5], $pLeft);
        $cPerihal->addText('(' . $pengajuan->jenis_label . ')', ['size' => 10.5], $pLeft);
        $cPerihal->addText('a.n. ' . $pegawai->nama_lengkap, ['size' => 10.5], $pLeft);

        $cRight = $headerTable->addCell(4337, ['valign' => 'top', 'marginLeft' => 260]);
        $cRight->addText('Yogyakarta, ' . $data['tanggal_surat_formatted'], ['size' => 10.5], $pLeft);
        $cRight->addTextBreak(1, [], $pLeft);
        $cRight->addText('Kepada Yth.', ['size' => 10.5], $pLeft);
        $cRight->addText('Ketua Pengadilan Tinggi Yogyakarta', ['bold' => true, 'size' => 10.5], $pLeft);
        $cRight->addText('u.p. Kepala Bagian Perencanaan dan Kepegawaian', ['size' => 10.5], $pLeft);
        $cRight->addText('di -', ['size' => 10.5], $pLeft);
        $cRight->addText('    Y O G Y A K A R T A', ['bold' => true, 'underline' => 'single', 'size' => 10.5], $pLeft);

        // Pembuka
        $openRun = $section->addTextRun($pJustifyIndent);
        $openRun->addText(
            "Dengan hormat, bersama ini kami sampaikan usulan Pemberhentian dengan Hormat dan Pemberian Pensiun PNS ({$pengajuan->jenis_label}) berdasarkan UU Nomor 11 Tahun 1969, UU Nomor 20 Tahun 2023, PP Nomor 11 Tahun 2017, UU Nomor 49 Tahun 2009, dan Peraturan BKN Nomor 3 Tahun 2020 (Nomor Registrasi: ",
            ['size' => 10.5]
        );
        $openRun->addText((string) $pengajuan->nomor_registrasi, ['bold' => true, 'size' => 10.5]);
        $openRun->addText('), atas nama pegawai Pengadilan Negeri Yogyakarta sebagai berikut:', ['size' => 10.5]);

        // Tabel Pegawai
        $gridCell = ['borderSize' => 6, 'borderColor' => '000000', 'valign' => 'top'];
        $headerCell = ['borderSize' => 6, 'borderColor' => '000000', 'bgColor' => 'F0F0F0', 'valign' => 'center'];

        $table = $section->addTable([
            'alignment' => JcTable::CENTER,
            'cellMarginTop' => 60,
            'cellMarginBottom' => 60,
            'cellMarginLeft' => 80,
            'cellMarginRight' => 80,
        ]);

        $table->addRow();
        $table->addCell(500, $headerCell)->addText('No', ['bold' => true, 'size' => 10], $pCenter);
        $table->addCell(2700, $headerCell)->addText('Nama / NIP', ['bold' => true, 'size' => 10], $pCenter);
        $table->addCell(2400, $headerCell)->addText('Pangkat / Golongan & Jabatan', ['bold' => true, 'size' => 10], $pCenter);
        $table->addCell(1638, $headerCell)->addText('BUP / TMT Pensiun', ['bold' => true, 'size' => 10], $pCenter);
        $table->addCell(2400, $headerCell)->addText('Masa Kerja & Keterangan', ['bold' => true, 'size' => 10], $pCenter);

        $table->addRow();
        $table->addCell(500, $gridCell)->addText('1.', ['size' => 10], $pCenter);

        $cNama = $table->addCell(2700, $gridCell);
        $cNama->addText((string) $pegawai->nama_lengkap, ['bold' => true, 'size' => 10], $pLeft);
        $cNama->addText('NIP. ' . $pegawai->nip_formatted, ['size' => 10], $pLeft);

        $cJab = $table->addCell(2400, $gridCell);
        $cJab->addText("{$pegawai->pangkat} ({$pegawai->golongan})", ['size' => 10], $pLeft);
        $cJab->addText((string) $pegawai->jabatan, ['size' => 10], $pLeft);
        $cJab->addText((string) $pegawai->unit_kerja, ['size' => 10], $pLeft);

        $cTmt = $table->addCell(1638, $gridCell);
        $cTmt->addText("BUP {$pengajuan->bup_usia} Th", ['size' => 10], $pCenter);
        $cTmt->addText((string) $data['tmt_pensiun_formatted'], ['bold' => true, 'size' => 10], $pCenter);

        $cKet = $table->addCell(2400, $gridCell);
        $cKet->addText("MK: {$pengajuan->masa_kerja_tahun} Th {$pengajuan->masa_kerja_bulan} Bln", ['size' => 10], $pLeft);
        $cKet->addText((string) $pengajuan->dasar_hukum_bup, ['size' => 9.5], $pLeft);

        // Penutup
        $section->addText(
            'Demikian usulan pensiun ini kami sampaikan agar dapat diteruskan kepada Direktorat Jenderal Badan Peradilan Umum / Biro Kepegawaian Mahkamah Agung RI dan Badan Kepegawaian Negara (SIASN BKN) untuk penetapan Keputusan Pensiun. Atas perhatian dan perkenan Bapak/Ibu, kami ucapkan terima kasih.',
            ['size' => 10.5],
            $pJustifyIndent
        );

        $this->addRightSignatureBlock($section, 'KETUA PENGADILAN NEGERI YOGYAKARTA,', (string) $data['nama_pejabat'], (string) $data['nip_pejabat']);

        return $phpWord;
    }

    /**
     * 6. Pensiun — Surat Pernyataan Tidak Pernah Dijatuhi Hukdis & Tidak Sedang Proses Pidana (A4 Portrait).
     */
    public function buildPensiunSuratPernyataan(array $data): PhpWord
    {
        $phpWord = $this->createDocument(11);
        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'marginTop' => 850,
            'marginBottom' => 850,
            'marginLeft' => 1134,
            'marginRight' => 1134,
        ]);

        $this->letterhead->addTo($section, null, 200);

        $pJustify = ['alignment' => Jc::BOTH, 'spaceBefore' => 90, 'spaceAfter' => 90, 'lineHeight' => 1.35];

        $section->addText(
            'SURAT PERNYATAAN TIDAK PERNAH DIJATUHI HUKUMAN DISIPLIN',
            ['bold' => true, 'underline' => 'single', 'size' => 11.5],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 40, 'spaceAfter' => 20]
        );
        $section->addText(
            'DAN TIDAK SEDANG DALAM PROSES PIDANA',
            ['bold' => true, 'underline' => 'single', 'size' => 11.5],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 30]
        );
        $section->addText(
            'Nomor: ' . $data['nomor_surat'],
            ['bold' => true, 'size' => 10.5],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 180]
        );

        $section->addText('Yang bertanda tangan di bawah ini:', ['size' => 10.5], $pJustify);
        $this->addKeyValueTable($section, [
            ['Nama', (string) $data['nama_pejabat'], true],
            ['NIP', (string) $data['nip_pejabat'], false],
            ['Pangkat / Gol. Ruang', (string) $data['pangkat_pejabat'], false],
            ['Jabatan', (string) $data['jabatan_pejabat'], false],
        ]);

        $pegawai = $data['pegawai'];
        $pengajuan = $data['pengajuan'];

        $section->addText('dengan ini menyatakan dengan sesungguhnya bahwa Pegawai Negeri Sipil tersebut di bawah ini:', ['size' => 10.5], $pJustify);
        $this->addKeyValueTable($section, [
            ['Nama', (string) $pegawai->nama_lengkap, true],
            ['NIP', (string) $pegawai->nip_formatted, false],
            ['Pangkat / Gol. Ruang', "{$pegawai->pangkat} ({$pegawai->golongan})", false],
            ['Jabatan', (string) $pegawai->jabatan, false],
            ['Unit Kerja', "{$pegawai->unit_kerja}, Pengadilan Negeri Yogyakarta Kelas I A Khusus", false],
        ]);

        $bodyRun = $section->addTextRun($pJustify);
        $bodyRun->addText('dalam 1 (satu) tahun terakhir ', ['size' => 10.5]);
        $bodyRun->addText('tidak pernah dijatuhi hukuman disiplin tingkat sedang maupun tingkat berat', ['bold' => true, 'size' => 10.5]);
        $bodyRun->addText(' serta ', ['size' => 10.5]);
        $bodyRun->addText('tidak sedang menjalani proses pidana atau pernah dipidana penjara', ['bold' => true, 'size' => 10.5]);
        $bodyRun->addText(' berdasarkan putusan pengadilan yang telah berkekuatan hukum tetap karena melakukan tindak pidana kejahatan jabatan atau tindak pidana kejahatan yang ada hubungannya dengan jabatan.', ['size' => 10.5]);

        $section->addText(
            "Demikian Surat Pernyataan ini dibuat dengan sesungguhnya sebagai kelengkapan usul {$pengajuan->jenis_label} (No. Registrasi: {$pengajuan->nomor_registrasi}) untuk dipergunakan sebagaimana mestinya.",
            ['size' => 10.5],
            $pJustify
        );

        $this->addRightSignatureBlock(
            $section,
            'KETUA PENGADILAN NEGERI YOGYAKARTA,',
            (string) $data['nama_pejabat'],
            (string) $data['nip_pejabat'],
            'Yogyakarta, ' . $data['tanggal_surat_formatted']
        );

        return $phpWord;
    }

    /**
     * 7. Monitoring — Laporan Monitoring Kenaikan Gaji Berkala (KGB) (A4 Landscape).
     */
    public function buildMonitoringKgb(array $data): PhpWord
    {
        $phpWord = $this->createDocument(9.5);
        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'orientation' => 'landscape',
            'marginTop' => 680,
            'marginBottom' => 680,
            'marginLeft' => 850,
            'marginRight' => 850,
        ]);

        $this->letterhead->addTo($section, 538.0, 140);

        $pCenter = ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.2];
        $pLeft = ['alignment' => Jc::START, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.2];
        $pRight = ['alignment' => Jc::END, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.2];

        $section->addText(
            'LAPORAN MONITORING KENAIKAN GAJI BERKALA (KGB) PEGAWAI',
            ['bold' => true, 'underline' => 'single', 'size' => 11],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 20, 'spaceAfter' => 30]
        );
        $section->addText(
            'Pengadilan Negeri Yogyakarta Kelas I A Khusus • Per Tanggal: ' . $data['tglCetak'],
            ['size' => 9],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 120]
        );

        $headerCell = ['borderSize' => 6, 'borderColor' => '000000', 'bgColor' => 'F2F2F2', 'valign' => 'center'];
        $gridCell = ['borderSize' => 6, 'borderColor' => '000000', 'valign' => 'center'];

        $table = $section->addTable([
            'alignment' => JcTable::CENTER,
            'cellMarginTop' => 50,
            'cellMarginBottom' => 50,
            'cellMarginLeft' => 65,
            'cellMarginRight' => 65,
        ]);

        $widths = [550, 3350, 2100, 2700, 1520, 1520, 1699, 1699];
        $headers = ['No', 'Nama Pegawai & NIP', 'Pangkat / Gol.', 'Jabatan', 'TMT Terakhir', 'Estimasi TMT Baru', 'Gaji Lama', 'Gaji Baru (PP 5/2024)'];

        $table->addRow();
        foreach ($headers as $i => $h) {
            $table->addCell($widths[$i], $headerCell)->addText($h, ['bold' => true, 'size' => 8.5], $pCenter);
        }

        $dataList = $data['dataList'] instanceof Collection ? $data['dataList']->values() : collect($data['dataList'])->values();

        if ($dataList->isEmpty()) {
            $table->addRow();
            $table->addCell(array_sum($widths), array_merge($gridCell, ['gridSpan' => 8]))
                ->addText('Tidak ada data pegawai sesuai filter.', ['size' => 8.5], $pCenter);
        } else {
            foreach ($dataList as $idx => $item) {
                $table->addRow();
                $table->addCell($widths[0], $gridCell)->addText((string) ($idx + 1), ['size' => 8.5], $pCenter);

                $cNama = $table->addCell($widths[1], $gridCell);
                $cNama->addText((string) $item['pegawai']->nama_lengkap, ['bold' => true, 'size' => 8.5], $pLeft);
                $cNama->addText('NIP. ' . $item['pegawai']->nip_formatted, ['size' => 8], $pLeft);

                $table->addCell($widths[2], $gridCell)->addText("{$item['pegawai']->pangkat} ({$item['pegawai']->golongan})", ['size' => 8.5], $pLeft);
                $table->addCell($widths[3], $gridCell)->addText((string) $item['pegawai']->jabatan, ['size' => 8.5], $pLeft);
                $table->addCell($widths[4], $gridCell)->addText((string) $item['tmt_lama_formatted'], ['size' => 8.5], $pCenter);
                $table->addCell($widths[5], $gridCell)->addText((string) $item['next_kgb_formatted'], ['bold' => true, 'size' => 8.5], $pCenter);
                $table->addCell($widths[6], $gridCell)->addText((string) $item['gaji_lama_formatted'], ['size' => 8.5], $pRight);
                $table->addCell($widths[7], $gridCell)->addText((string) $item['gaji_baru_formatted'], ['bold' => true, 'size' => 8.5], $pRight);
            }
        }

        $this->addMonitoringKasubbagSignature($section, (string) $data['tglCetak']);

        return $phpWord;
    }

    /**
     * 8. Monitoring — Laporan Monitoring Batas Usia Pensiun (BUP) Pegawai (A4 Landscape).
     */
    public function buildMonitoringPensiun(array $data): PhpWord
    {
        $phpWord = $this->createDocument(9.5);
        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'orientation' => 'landscape',
            'marginTop' => 680,
            'marginBottom' => 680,
            'marginLeft' => 850,
            'marginRight' => 850,
        ]);

        $this->letterhead->addTo($section, 538.0, 140);

        $pCenter = ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.2];
        $pLeft = ['alignment' => Jc::START, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.2];

        $section->addText(
            'LAPORAN MONITORING BATAS USIA PENSIUN (BUP) PEGAWAI',
            ['bold' => true, 'underline' => 'single', 'size' => 11],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 20, 'spaceAfter' => 30]
        );
        $section->addText(
            'Pengadilan Negeri Yogyakarta Kelas I A Khusus • Per Tanggal: ' . $data['tglCetak'],
            ['size' => 9],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 20]
        );
        $section->addText(
            'Hitung mundur persiapan berkas dimulai 3 bulan sebelum TMT pensiun.',
            ['size' => 8.5],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 100]
        );

        // Kotak Landasan Hukum BUP (sama dengan PDF monitoring pensiun)
        $boxTable = $section->addTable([
            'alignment' => JcTable::CENTER,
            'cellMarginTop' => 50,
            'cellMarginBottom' => 50,
            'cellMarginLeft' => 90,
            'cellMarginRight' => 90,
        ]);
        $boxTable->addRow();
        $boxCell = $boxTable->addCell(15138, ['borderSize' => 6, 'borderColor' => '000000', 'bgColor' => 'F9F9F9']);
        $boxRun = $boxCell->addTextRun($pLeft);
        $boxRun->addText('Landasan Hukum BUP PN Yogyakarta: ', ['bold' => true, 'size' => 8]);
        $boxRun->addText(
            '(1) Hakim PN: 67 Th (Pasal 19 UU 49/2009); (2) Panitera & Jurusita: 62 Th (Pasal 44 UU 49/2009); (3) Sekretaris / Pimpinan / Ahli Madya: 60 Th (Pasal 239 PP 11/2017); (4) Pelaksana / Administrasi: 58 Th (Pasal 239 PP 11/2017 jo. UU 20/2023).',
            ['size' => 8]
        );

        $section->addText('', [], ['spaceBefore' => 0, 'spaceAfter' => 60]);

        $headerCell = ['borderSize' => 6, 'borderColor' => '000000', 'bgColor' => 'F2F2F2', 'valign' => 'center'];
        $gridCell = ['borderSize' => 6, 'borderColor' => '000000', 'valign' => 'center'];

        $table = $section->addTable([
            'alignment' => JcTable::CENTER,
            'cellMarginTop' => 45,
            'cellMarginBottom' => 45,
            'cellMarginLeft' => 60,
            'cellMarginRight' => 60,
        ]);

        $widths = [550, 3450, 2700, 1350, 950, 950, 1750, 1850, 1588];
        $headers = ['No', 'Nama Pegawai & NIP', 'Jabatan & Unit Kerja', 'Tgl Lahir', 'Usia', 'BUP', 'Dasar Hukum', 'Estimasi TMT Pensiun', 'Waktu Menuju Persiapan Berkas'];

        $table->addRow();
        foreach ($headers as $i => $h) {
            $table->addCell($widths[$i], $headerCell)->addText($h, ['bold' => true, 'size' => 8.5], $pCenter);
        }

        $dataList = $data['dataList'] instanceof Collection ? $data['dataList']->values() : collect($data['dataList'])->values();

        if ($dataList->isEmpty()) {
            $table->addRow();
            $table->addCell(array_sum($widths), array_merge($gridCell, ['gridSpan' => 9]))
                ->addText('Tidak ada data pegawai sesuai filter.', ['size' => 8.5], $pCenter);
        } else {
            foreach ($dataList as $idx => $item) {
                $table->addRow();
                $table->addCell($widths[0], $gridCell)->addText((string) ($idx + 1), ['size' => 8.5], $pCenter);

                $cNama = $table->addCell($widths[1], $gridCell);
                $cNama->addText((string) $item['pegawai']->nama_lengkap, ['bold' => true, 'size' => 8.5], $pLeft);
                $cNama->addText('NIP. ' . $item['pegawai']->nip_formatted, ['size' => 8], $pLeft);

                $cJab = $table->addCell($widths[2], $gridCell);
                $cJab->addText((string) $item['pegawai']->jabatan, ['size' => 8.5], $pLeft);
                $cJab->addText("{$item['pegawai']->unit_kerja} (Gol. {$item['pegawai']->golongan})", ['size' => 7.5], $pLeft);

                $table->addCell($widths[3], $gridCell)->addText((string) $item['tgl_lahir_formatted'], ['size' => 8.5], $pCenter);
                $table->addCell($widths[4], $gridCell)->addText($item['usia'] . ' Th', ['size' => 8.5], $pCenter);
                $table->addCell($widths[5], $gridCell)->addText($item['bup'] . ' Th', ['bold' => true, 'size' => 8.5], $pCenter);
                $table->addCell($widths[6], $gridCell)->addText((string) $item['dasar_hukum'], ['size' => 7.5], $pLeft);

                $cTmt = $table->addCell($widths[7], $gridCell);
                $cTmt->addText((string) $item['tmt_pensiun_formatted'], ['bold' => true, 'size' => 8.5], $pCenter);
                $cTmt->addText('Persiapan: ' . $item['tanggal_persiapan_formatted'], ['size' => 7.5], $pCenter);

                $table->addCell($widths[8], $gridCell)->addText((string) $item['sisa_masa_kerja'], ['size' => 8.5], $pCenter);
            }
        }

        $this->addMonitoringKasubbagSignature($section, (string) $data['tglCetak']);

        return $phpWord;
    }

    /**
     * Simpan PhpWord ke path absolut di disk dan pastikan berkas benar-benar terbentuk.
     */
    public function saveToPath(PhpWord $phpWord, string $absolutePath): void
    {
        self::configurePhpWord();

        $dir = dirname($absolutePath);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Gagal membuat direktori penyimpanan DOCX pada: ' . $dir);
        }

        $writer = IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($absolutePath);

        if (!is_file($absolutePath) || filesize($absolutePath) === 0) {
            throw new RuntimeException('Gagal menyimpan berkas DOCX (berkas kosong atau tidak terbentuk): ' . $absolutePath);
        }
    }

    /**
     * Unduh PhpWord dari file sementara di storage (otomatis terhapus setelah dikirim).
     */
    public function downloadTemporary(PhpWord $phpWord, string $fileName): BinaryFileResponse
    {
        $tempDir = storage_path('app/private/tmp_docx');
        if (!is_dir($tempDir) && !@mkdir($tempDir, 0755, true) && !is_dir($tempDir)) {
            throw new RuntimeException('Gagal membuat direktori sementara ekspor DOCX pada: ' . $tempDir);
        }

        $safeFileName = $this->sanitizeFileName($fileName);
        $tempPath = $tempDir . DIRECTORY_SEPARATOR . uniqid('docx_', true) . '.docx';
        $this->saveToPath($phpWord, $tempPath);

        return response()->download($tempPath, $safeFileName, [
            'Content-Type' => self::DOCX_MIME_TYPE,
        ])->deleteFileAfterSend(true);
    }

    /**
     * Pastikan nama file aman untuk header Content-Disposition dan selalu berakhiran .docx.
     */
    public function sanitizeFileName(string $fileName): string
    {
        $base = basename($fileName);
        $clean = preg_replace('/[^A-Za-z0-9._-]/', '_', $base) ?: 'dokumen';
        $clean = preg_replace('/_+/', '_', $clean) ?? $clean;

        if (!str_ends_with(strtolower($clean), '.docx')) {
            $clean .= '.docx';
        }

        return $clean;
    }

    private function createDocument(float $fontSize): PhpWord
    {
        self::configurePhpWord();

        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Times New Roman');
        $phpWord->setDefaultFontSize($fontSize);

        return $phpWord;
    }

    private function addKeyValueTable(Section $section, array $rows): void
    {
        $pLeft = ['alignment' => Jc::START, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.25];
        $table = $section->addTable([
            'alignment' => JcTable::CENTER,
            'cellMarginTop' => 25,
            'cellMarginBottom' => 25,
            'cellMarginLeft' => 0,
            'cellMarginRight' => 0,
        ]);

        foreach ($rows as [$label, $value, $bold]) {
            $table->addRow();
            $table->addCell(300)->addText('', [], $pLeft);
            $table->addCell(2700, ['valign' => 'top'])->addText($label, ['size' => 10.5], $pLeft);
            $table->addCell(250, ['valign' => 'top'])->addText(':', ['size' => 10.5], $pLeft);
            $table->addCell(6388, ['valign' => 'top'])->addText($value, ['bold' => $bold, 'size' => 10.5], $pLeft);
        }
    }

    private function addRightSignatureBlock(Section $section, string $jabatanTitle, string $namaPejabat, string $nipPejabat, ?string $tanggalLine = null): void
    {
        $pCenter = ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.25];
        $section->addText('', [], ['spaceBefore' => 120, 'spaceAfter' => 40]);

        $ttdTable = $section->addTable(['alignment' => JcTable::CENTER, 'cellMarginTop' => 0, 'cellMarginBottom' => 0]);
        $ttdTable->addRow();
        $ttdTable->addCell(4433);

        $ttdCell = $ttdTable->addCell(5205);
        if ($tanggalLine !== null) {
            $ttdCell->addText($tanggalLine, ['size' => 10.5], $pCenter);
        }
        $ttdCell->addText($jabatanTitle, ['bold' => true, 'size' => 10.5], $pCenter);
        $ttdCell->addTextBreak(4, [], $pCenter);
        $ttdCell->addText($namaPejabat, ['bold' => true, 'underline' => 'single', 'size' => 10.5], $pCenter);
        $ttdCell->addText('NIP. ' . $nipPejabat, ['size' => 10.5], $pCenter);
    }

    private function addMonitoringKasubbagSignature(Section $section, string $tglCetak): void
    {
        $pCenter = ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.2];
        $section->addText('', [], ['spaceBefore' => 140, 'spaceAfter' => 40]);

        $ttdTable = $section->addTable(['alignment' => JcTable::CENTER, 'cellMarginTop' => 0, 'cellMarginBottom' => 0]);
        $ttdTable->addRow();
        $ttdTable->addCell(9083);

        $cell = $ttdTable->addCell(6055);
        $cell->addText('Yogyakarta, ' . $tglCetak, ['size' => 9.5], $pCenter);
        $cell->addText('Kasubbag Kepegawaian, Ortala dan Tata Usaha', ['size' => 9.5], $pCenter);
        $cell->addText('Pengadilan Negeri Yogyakarta,', ['size' => 9.5], $pCenter);
        $cell->addTextBreak(4, [], $pCenter);
        $cell->addText('Rendra Wibowo, S.Kom., M.Eng.', ['bold' => true, 'size' => 9.5], $pCenter);
        $cell->addText('NIP. 19820925 200812 1 001', ['size' => 9.5], $pCenter);
    }
}
