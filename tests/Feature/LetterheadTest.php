<?php

namespace Tests\Feature;

use App\Models\ArsipSurat;
use App\Models\Pegawai;
use App\Models\PengajuanKppi;
use App\Models\PengajuanPensiun;
use App\Models\User;
use App\Services\SuratLetterheadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class LetterheadTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private string $expectedBase64;
    private string $expectedSha256;

    protected function setUp(): void
    {
        parent::setUp();

        $kopPath = public_path('assets/images/KOPSURAT.jpg');
        $this->assertFileExists($kopPath, 'Aset utama public/assets/images/KOPSURAT.jpg harus tersedia.');
        $this->expectedBase64 = app(SuratLetterheadService::class)->toBase64DataUri();
        $this->expectedSha256 = (string) hash_file('sha256', $kopPath);
    }

    public function test_pdf_surat_kgb_and_surat_tugas_embed_kopsurat_jpg_without_legacy_kop(): void
    {
        $pegawai = Pegawai::firstOrFail();

        $kgbHtml = view('surat.kgb.pdf', [
            'pegawai' => $pegawai,
            'nomor_surat' => 'W12-U1/001/KP.04.2/XI/2026',
            'lampiran' => '-',
            'tanggal_surat_formatted' => '25 November 2026',
            'gaji_pokok_lama_formatted' => 'Rp 2.963.900',
            'pejabat_sk_lama' => 'Ketua PN Yogyakarta',
            'tgl_sk_lama_formatted' => '18 Februari 2023',
            'nomor_sk_lama' => 'W12-U1/095/KP.04.2/III/2023',
            'tmt_lama_formatted' => '1 Maret 2023',
            'mkg_lama_tahun' => 4,
            'mkg_lama_bulan' => 0,
            'gaji_pokok_baru_formatted' => 'Rp 3.057.300',
            'mkg_baru_tahun' => 6,
            'mkg_baru_bulan' => 0,
            'tmt_baru_formatted' => '1 Maret 2025',
            'dasar_hukum' => 'Peraturan Pemerintah Republik Indonesia Nomor 5 Tahun 2024',
            'pejabat_an' => false,
            'jabatan_pejabat' => 'Ketua Pengadilan Negeri Yogyakarta',
            'nama_pejabat' => 'Dr. H. Bambang Pramono, S.H., M.Hum.',
            'nip_pejabat' => '19680512 199303 1 002',
            'tembusan' => "1. KPPN Yogyakarta\n2. Arsip",
        ])->render();

        $this->assertHtmlUsesSingleKopsurat($kgbHtml);

        $stHtml = view('surat.tugas.pdf', [
            'nomor_surat' => '301/KPN.W13.U1/ST.KP7.1/XI/2026',
            'maksud_tugas' => 'Rapat Koordinasi',
            'menimbang_a' => 'bahwa dalam rangka rapat koordinasi;',
            'menimbang_b' => 'bahwa yang bersangkutan dipandang cakap;',
            'dasar_hukum' => 'Surat Undangan Rakor;',
            'pegawai_tugas' => collect([$pegawai]),
            'tanggal_surat_formatted' => '25 November 2026',
            'hari_tanggal' => 'Rabu, 25 November 2026',
            'waktu' => '09.00 WIB',
            'tempat' => 'Ruang Rapat PN Yogyakarta',
            'moda_pelaksanaan_tugas_label' => 'Offline Saja',
            'is_hybrid' => false,
            'jabatan_pejabat' => 'Ketua',
            'nama_pejabat' => 'Dr. H. Bambang Pramono, S.H., M.Hum.',
            'nip_pejabat' => '19680512 199303 1 002',
        ])->render();

        $this->assertHtmlUsesSingleKopsurat($stHtml);
    }

    public function test_pdf_kppi_pensiun_and_monitoring_embed_kopsurat_jpg_without_legacy_kop(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $pegawai = Pegawai::firstOrFail();

        // KPPI
        $pengajuanKppi = PengajuanKppi::create([
            'nomor_registrasi' => 'KPPI-PNYK-2026-9901',
            'pegawai_id' => $pegawai->id,
            'submitted_by' => $admin->id,
            'kategori_jabatan_snapshot' => $pegawai->kategori_jabatan_efektif,
            'golongan_asal' => 'III/a',
            'golongan_tujuan' => 'III/b',
            'jenjang_ijazah_baru' => 'S2_PROFESI',
            'nama_perguruan_tinggi' => 'Universitas Gadjah Mada',
            'program_studi' => 'Magister Hukum',
            'akreditasi_prodi' => 'Unggul',
            'nomor_ijazah' => 'IJZ-001',
            'tanggal_ijazah' => '2026-08-01',
            'jenis_pembiayaan' => 'IZIN_BELAJAR',
            'nilai_skp_tahun_1' => 'Baik',
            'nilai_skp_tahun_2' => 'Sangat Baik',
            'periode_tmt_usulan' => '2027-01-01',
            'wajib_upkp' => true,
            'status_pengajuan' => PengajuanKppi::STATUS_DRAFT,
        ]);

        $kppiPengantarHtml = view('kppi.pdf.surat_pengantar', [
            'pengajuan' => $pengajuanKppi,
            'pegawai' => $pegawai,
            'nomor_surat' => 'W13-U1/001/KP.04.1/XI/2026',
            'tanggal_surat_formatted' => '25 November 2026',
            'periode_tmt_formatted' => '1 Januari 2027',
            'target_pangkat' => 'Penata Muda Tingkat I',
            'nama_pejabat' => 'Ketua PN',
            'nip_pejabat' => '19680512 199303 1 002',
        ])->render();
        $this->assertHtmlUsesSingleKopsurat($kppiPengantarHtml);

        $kppiUraianHtml = view('kppi.pdf.uraian_tugas', [
            'pengajuan' => $pengajuanKppi,
            'pegawai' => $pegawai,
            'nomor_surat' => 'W13-U1/002/KP.04.1/XI/2026',
            'tanggal_surat_formatted' => '25 November 2026',
            'tanggal_ijazah_formatted' => '1 Agustus 2026',
            'uraian_list' => collect(['Melaksanakan tugas pokok peradilan.']),
            'nama_pejabat' => 'Ketua PN',
            'nip_pejabat' => '19680512 199303 1 002',
            'pangkat_pejabat' => 'Pembina Utama Madya (IV/d)',
            'jabatan_pejabat' => 'Ketua Pengadilan Negeri Yogyakarta',
        ])->render();
        $this->assertHtmlUsesSingleKopsurat($kppiUraianHtml);

        $kppiMonHtml = view('kppi.pdf.monitoring_laporan', [
            'dataList' => collect([$pengajuanKppi]),
            'tglCetak' => '25 November 2026',
            'filters' => [],
        ])->render();
        $this->assertHtmlUsesSingleKopsurat($kppiMonHtml);

        // Pensiun
        $pengajuanPensiun = PengajuanPensiun::create([
            'nomor_registrasi' => 'PENS-PNYK-2026-9901',
            'pegawai_id' => $pegawai->id,
            'submitted_by' => $admin->id,
            'jenis_pensiun' => PengajuanPensiun::JENIS_BUP,
            'kategori_jabatan_snapshot' => $pegawai->kategori_jabatan_efektif,
            'bup_usia' => 65,
            'dasar_hukum_bup' => 'Pasal 19 UU No. 49 Tahun 2009',
            'tanggal_lahir_efektif' => '1968-05-12',
            'tmt_pensiun' => '2033-06-01',
            'masa_kerja_tahun' => 30,
            'masa_kerja_bulan' => 2,
            'alamat_setelah_pensiun' => 'Yogyakarta',
            'nomor_rekening_taspen' => '137000123456',
            'status_pengajuan' => PengajuanPensiun::STATUS_DRAFT,
        ]);

        $dpcpHtml = view('pensiun.pdf.dpcp', [
            'pengajuan' => $pengajuanPensiun,
            'pegawai' => $pegawai,
            'keluarga' => collect(),
            'nomor_surat' => $pengajuanPensiun->nomor_registrasi,
            'tanggal_surat_formatted' => '25 November 2026',
            'tanggal_lahir_formatted' => '12 Mei 1968',
            'tmt_pensiun_formatted' => '1 Juni 2033',
            'tmt_cpns_formatted' => '1 Maret 1993',
            'nama_pejabat' => 'Ketua PN',
            'nip_pejabat' => '19680512 199303 1 002',
        ])->render();
        $this->assertHtmlUsesSingleKopsurat($dpcpHtml);

        $pensiunPengantarHtml = view('pensiun.pdf.surat_pengantar', [
            'pengajuan' => $pengajuanPensiun,
            'pegawai' => $pegawai,
            'nomor_surat' => 'W13-U1/010/KP.06/XI/2026',
            'tanggal_surat_formatted' => '25 November 2026',
            'tmt_pensiun_formatted' => '1 Juni 2033',
            'nama_pejabat' => 'Ketua PN',
            'nip_pejabat' => '19680512 199303 1 002',
        ])->render();
        $this->assertHtmlUsesSingleKopsurat($pensiunPengantarHtml);

        $pensiunPernyataanHtml = view('pensiun.pdf.surat_pernyataan_hukdis_pidana', [
            'pengajuan' => $pengajuanPensiun,
            'pegawai' => $pegawai,
            'nomor_surat' => 'W13-U1/011/KP.06/XI/2026',
            'tanggal_surat_formatted' => '25 November 2026',
            'nama_pejabat' => 'Ketua PN',
            'nip_pejabat' => '19680512 199303 1 002',
            'pangkat_pejabat' => 'Pembina Utama Madya (IV/d)',
            'jabatan_pejabat' => 'Ketua Pengadilan Negeri Yogyakarta',
        ])->render();
        $this->assertHtmlUsesSingleKopsurat($pensiunPernyataanHtml);

        // Monitoring KGB & Pensiun PDF
        $monKgbHtml = view('monitoring.kgb_pdf', [
            'dataList' => collect(),
            'filter' => 'semua',
            'tglCetak' => '25 November 2026',
        ])->render();
        $this->assertHtmlUsesSingleKopsurat($monKgbHtml);

        $monPensiunHtml = view('monitoring.pensiun_pdf', [
            'dataList' => collect(),
            'filter' => 'semua',
            'tglCetak' => '25 November 2026',
        ])->render();
        $this->assertHtmlUsesSingleKopsurat($monPensiunHtml);
    }

    public function test_generated_docx_kgb_and_surat_tugas_contain_exact_kopsurat_jpg_and_no_legacy_kop(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $pegawai = Pegawai::where('nip', '199406222019031004')->firstOrFail();

        // 1. Generate DOCX Surat KGB nyata
        $kgbRes = $this->actingAs($admin)->post('/surat/kgb/docx', [
            'pegawai_id' => $pegawai->id,
            'nomor_surat' => 'W12-U1/777/KP.04.2/XI/2026',
            'lampiran' => '-',
            'tanggal_surat' => '2026-11-25',
            'gaji_pokok_lama' => 2963900,
            'mkg_lama_tahun' => 4,
            'mkg_lama_bulan' => 0,
            'tmt_kgb_lama' => '2023-03-01',
            'nomor_sk_lama' => 'W12-U1/095/KP.04.2/III/2023',
            'tanggal_sk_lama' => '2023-02-18',
            'pejabat_sk_lama' => 'Ketua Pengadilan Negeri Yogyakarta',
            'mkg_baru_tahun' => 6,
            'mkg_baru_bulan' => 0,
            'gaji_pokok_baru' => 3057300,
            'tmt_kgb_baru' => '2025-03-01',
            'pejabat_tipe' => 'ketua',
            'nama_pejabat' => 'Dr. H. Bambang Pramono, S.H., M.Hum.',
            'nip_pejabat' => '19680512 199303 1 002',
            'jabatan_pejabat' => 'Ketua Pengadilan Negeri Yogyakarta',
            'tembusan' => "1. KPPN Yogyakarta\n2. Arsip",
        ]);
        $kgbRes->assertStatus(200);

        $arsipKgb = ArsipSurat::where('nomor_surat', 'W12-U1/777/KP.04.2/XI/2026')->firstOrFail();
        $kgbDocxFullPath = storage_path('app/public/' . $arsipKgb->file_path_docx);
        $this->assertDocxUsesExactKopsurat($kgbDocxFullPath);

        // 2. Generate DOCX Surat Tugas nyata
        $stRes = $this->actingAs($admin)->post('/surat/tugas/docx', [
            'nomor_surat' => '778/KPN.W13.U1/ST.KP7.1/XI/2026',
            'pegawai_ids' => [$pegawai->id],
            'maksud_tugas' => 'Rapat Koordinasi Terpadu',
            'moda_pelaksanaan_tugas' => 'offline',
            'hari_tanggal' => 'Rabu, 25 November 2026',
            'waktu' => '09.00 s.d 12.00 WIB',
            'tempat' => 'Pengadilan Negeri Yogyakarta',
            'tanggal_surat' => '2026-11-25',
            'jabatan_pejabat' => 'Ketua',
            'nama_pejabat' => 'Dr. H. Bambang Pramono, S.H., M.Hum.',
            'nip_pejabat' => '19680512 199303 1 002',
        ]);
        $stRes->assertStatus(200);

        $arsipSt = ArsipSurat::where('nomor_surat', '778/KPN.W13.U1/ST.KP7.1/XI/2026')->firstOrFail();
        $stDocxFullPath = storage_path('app/public/' . $arsipSt->file_path_docx);
        $this->assertDocxUsesExactKopsurat($stDocxFullPath);

        // Bersihkan file uji yang dibuat di storage public
        @unlink($kgbDocxFullPath);
        @unlink($stDocxFullPath);
    }

    public function test_audit_all_pdf_templates_and_docx_controllers_have_no_legacy_kop_references(): void
    {
        $pdfTemplates = [
            resource_path('views/surat/kgb/pdf.blade.php'),
            resource_path('views/surat/tugas/pdf.blade.php'),
            resource_path('views/kppi/pdf/surat_pengantar.blade.php'),
            resource_path('views/kppi/pdf/uraian_tugas.blade.php'),
            resource_path('views/kppi/pdf/monitoring_laporan.blade.php'),
            resource_path('views/pensiun/pdf/dpcp.blade.php'),
            resource_path('views/pensiun/pdf/surat_pengantar.blade.php'),
            resource_path('views/pensiun/pdf/surat_pernyataan_hukdis_pidana.blade.php'),
            resource_path('views/monitoring/kgb_pdf.blade.php'),
            resource_path('views/monitoring/pensiun_pdf.blade.php'),
        ];

        foreach ($pdfTemplates as $path) {
            $content = file_get_contents($path);
            $this->assertNotFalse($content);
            $this->assertStringContainsString("components.surat.kop", $content, "Template {$path} wajib memakai partial kop terpusat.");
            $this->assertStringNotContainsString('assets/images/pn.png', $content, "Template {$path} masih mereferensikan pn.png.");
            $this->assertStringNotContainsString('MAHKAMAH AGUNG REPUBLIK INDONESIA', $content, "Template {$path} masih berisi teks kop lama.");
            $this->assertStringNotContainsString('kop-table', $content, "Template {$path} masih berisi tabel kop lama.");
        }

        $docxControllers = [
            app_path('Http/Controllers/SuratKgbController.php'),
            app_path('Http/Controllers/SuratTugasController.php'),
        ];

        foreach ($docxControllers as $path) {
            $content = file_get_contents($path);
            $this->assertNotFalse($content);
            $this->assertStringContainsString('SuratLetterheadService', $content, "Controller {$path} wajib memakai SuratLetterheadService.");
            $this->assertStringNotContainsString('assets/images/pn.png', $content, "Controller {$path} masih mereferensikan pn.png.");
            $this->assertStringNotContainsString('MAHKAMAH AGUNG REPUBLIK INDONESIA', $content, "Controller {$path} masih menulis teks kop lama.");
            $this->assertStringNotContainsString('$kopTable', $content, "Controller {$path} masih memakai \$kopTable lama.");
        }
    }

    private function assertHtmlUsesSingleKopsurat(string $html): void
    {
        $this->assertStringContainsString($this->expectedBase64, $html);
        $this->assertSame(1, substr_count($html, $this->expectedBase64), 'Gambar base64 KOPSURAT.jpg hanya boleh muncul satu kali.');
        $this->assertSame(1, preg_match_all('/<img\b[^>]*class="kop-surat(?:\s|")/', $html), 'Tag img kop-surat hanya boleh muncul satu kali.');
        $this->assertStringNotContainsString('data:image/png;base64,', $html);
        $this->assertStringNotContainsString('assets/images/pn.png', $html);
        $this->assertStringNotContainsString('MAHKAMAH AGUNG REPUBLIK INDONESIA', $html);
        $this->assertStringNotContainsString('Jl. Kapas No. 10', $html);
    }

    private function assertDocxUsesExactKopsurat(string $docxPath): void
    {
        $this->assertFileExists($docxPath);
        $this->assertGreaterThan(10000, filesize($docxPath), 'Ukuran file DOCX harus wajar.');

        $zip = new ZipArchive();
        $opened = $zip->open($docxPath);
        $this->assertTrue($opened === true, 'DOCX harus dapat dibuka sebagai ZIP yang valid.');

        $foundExactJpeg = false;
        $foundPng = false;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (str_starts_with($name, 'word/media/')) {
                $bytes = $zip->getFromIndex($i);
                if (str_ends_with(strtolower($name), '.png')) {
                    $foundPng = true;
                }
                if (hash('sha256', (string) $bytes) === $this->expectedSha256) {
                    $foundExactJpeg = true;
                }
            }
        }

        $documentXml = (string) $zip->getFromName('word/document.xml');
        $zip->close();

        $this->assertTrue($foundExactJpeg, 'DOCX harus menyisipkan file JPEG identik dengan public/assets/images/KOPSURAT.jpg.');
        $this->assertFalse($foundPng, 'DOCX tidak boleh lagi menyisipkan gambar PNG (pn.png) sebagai kop.');
        $this->assertNotEmpty($documentXml);
        $this->assertStringNotContainsString('MAHKAMAH AGUNG REPUBLIK INDONESIA', $documentXml);
        $this->assertStringNotContainsString('DIREKTORAT JENDERAL BADAN PERADILAN UMUM', $documentXml);
        $this->assertStringNotContainsString('Jl. Kapas No. 10', $documentXml);
    }
}
