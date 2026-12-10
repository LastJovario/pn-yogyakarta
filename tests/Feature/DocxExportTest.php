<?php

namespace Tests\Feature;

use App\Models\ArsipSurat;
use App\Models\KeluargaPensiun;
use App\Models\Pegawai;
use App\Models\PengajuanKppi;
use App\Models\PengajuanPensiun;
use App\Models\User;
use Carbon\Carbon;
use DOMDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;
use ZipArchive;

class DocxExportTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private string $expectedKopsuratSha;

    /** @var list<string> */
    private array $filesToCleanup = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->expectedKopsuratSha = (string) hash_file('sha256', public_path('assets/images/KOPSURAT.jpg'));
    }

    protected function tearDown(): void
    {
        foreach ($this->filesToCleanup as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        parent::tearDown();
    }

    public function test_kppi_docx_exports_authorization_content_and_archive_integration(): void
    {
        $operator = User::where('username', 'operator')->firstOrFail();
        $pegawaiUser = User::create([
            'name' => 'Pegawai Biasa',
            'username' => 'pegawai_docx_test',
            'email' => 'pegawai.docx@pn-yogyakarta.go.id',
            'password' => Hash::make('secret123'),
            'role' => 'pegawai',
        ]);

        $pegawai = Pegawai::where('nip', '199406222019031004')->firstOrFail();
        $pegawai->update(['unit_kerja' => 'Sub Bagian Perencanaan, TI & Pelaporan']);

        $pengajuan = PengajuanKppi::create([
            'nomor_registrasi' => 'KPPI-PNYK-2026-0801',
            'pegawai_id' => $pegawai->id,
            'submitted_by' => $operator->id,
            'kategori_jabatan_snapshot' => 'JFT',
            'golongan_asal' => 'III/a',
            'golongan_tujuan' => 'III/b',
            'jenjang_ijazah_baru' => 'S2_PROFESI',
            'nama_perguruan_tinggi' => 'Universitas Gadjah Mada & Fakultas MIPA',
            'program_studi' => 'Magister Ilmu Komputer <S2>',
            'akreditasi_prodi' => 'Unggul',
            'nomor_ijazah' => 'IJZ-UGM-801',
            'tanggal_ijazah' => '2026-08-10',
            'jenis_pembiayaan' => 'IZIN_BELAJAR',
            'nilai_skp_tahun_1' => 'Baik',
            'nilai_skp_tahun_2' => 'Sangat Baik',
            'uraian_tugas_ringkas' => "Mengelola sistem informasi & jaringan <internal>.\nMelakukan pemeliharaan server \"PN Yogyakarta\".",
            'periode_tmt_usulan' => '2027-01-01',
            'wajib_upkp' => true,
            'status_pengajuan' => PengajuanKppi::STATUS_DRAFT,
        ]);

        // 1. Pengguna tidak berwenang ditolak (403) & guest redirect ke login (302)
        $this->get(route('kppi.docx.pengantar', $pengajuan))->assertRedirect(route('login'));
        $this->actingAs($pegawaiUser)->get(route('kppi.docx.pengantar', $pengajuan))->assertStatus(403);
        $this->actingAs($pegawaiUser)->get(route('kppi.docx.uraian-tugas', $pengajuan))->assertStatus(403);
        $this->actingAs($pegawaiUser)->get(route('kppi.monitoring.docx'))->assertStatus(403);

        // 2. Generate PDF dulu lalu DOCX dengan archive=1 -> melengkapi arsip yang sama tanpa menimpa PDF
        $this->actingAs($operator)->get(route('kppi.pdf.pengantar', $pengajuan))->assertStatus(200);
        $arsipAfterPdf = ArsipSurat::where('jenis_surat', 'KENAIKAN_PANGKAT')->latest('id')->firstOrFail();
        $pdfPath = $arsipAfterPdf->file_path_pdf;
        $this->assertNotEmpty($pdfPath);
        $this->filesToCleanup[] = storage_path('app/public/' . $pdfPath);

        $resPengantar = $this->actingAs($operator)->get(route('kppi.docx.pengantar', $pengajuan));
        $resPengantar->assertStatus(200);
        $this->assertDocxResponseValid($resPengantar, 'Surat_Pengantar_KPPI_', [
            'KPPI-PNYK-2026-0801',
            $pegawai->nama_lengkap,
            'Universitas Gadjah Mada & Fakultas MIPA',
            'Magister Ilmu Komputer <S2>',
        ]);

        // Pastikan tidak ada duplikasi arsip dan PDF tetap utuh
        $this->assertSame(1, ArsipSurat::where('jenis_surat', 'KENAIKAN_PANGKAT')->count());
        $arsipMerged = $arsipAfterPdf->fresh() ?? $arsipAfterPdf;
        $this->assertSame($pdfPath, $arsipMerged->file_path_pdf);
        $this->assertNotEmpty($arsipMerged->file_path_docx);
        $this->filesToCleanup[] = storage_path('app/public/' . $arsipMerged->file_path_docx);

        // Unduh ulang dari arsip tetap berjalan untuk PDF & DOCX dan valid XML
        $this->actingAs($operator)->get(route('arsip.download.pdf', $arsipMerged->id))->assertStatus(200);
        $resArsipDocx = $this->actingAs($operator)->get(route('arsip.download.docx', $arsipMerged->id));
        $resArsipDocx->assertStatus(200);
        $this->assertDocxResponseValid($resArsipDocx, 'Surat_Pengantar_KPPI_', [
            'KPPI-PNYK-2026-0801',
            'Universitas Gadjah Mada & Fakultas MIPA',
        ]);

        // 3. Surat Keterangan Uraian Tugas DOCX (karakter khusus + fallback uraian kosong)
        $resUraian = $this->actingAs($operator)->get(route('kppi.docx.uraian-tugas', [$pengajuan, 'archive' => 0]));
        $resUraian->assertStatus(200);
        $this->assertDocxResponseValid($resUraian, 'Surat_Uraian_Tugas_KPPI_', [
            'SURAT KETERANGAN URAIAN TUGAS',
            'Mengelola sistem informasi & jaringan <internal>.',
            $pegawai->nama_lengkap,
        ]);

        $pengajuan->update(['uraian_tugas_ringkas' => null]);
        $resUraianFallback = $this->actingAs($operator)->get(route('kppi.docx.uraian-tugas', [$pengajuan->fresh() ?? $pengajuan, 'archive' => 0]));
        $resUraianFallback->assertStatus(200);
        $this->assertDocxResponseValid($resUraianFallback, 'Surat_Uraian_Tugas_KPPI_', [
            'Melaksanakan tugas pokok dan fungsi sesuai jabatan',
        ]);

        // 4. Laporan Monitoring KPPI DOCX mengikuti filter request yang sama dengan PDF
        $pegawaiLain = Pegawai::where('nip', '199105142017121001')->firstOrFail();
        PengajuanKppi::create([
            'nomor_registrasi' => 'KPPI-PNYK-2026-0802',
            'pegawai_id' => $pegawaiLain->id,
            'submitted_by' => $operator->id,
            'kategori_jabatan_snapshot' => 'HAKIM',
            'golongan_asal' => 'III/a',
            'golongan_tujuan' => 'III/b',
            'jenjang_ijazah_baru' => 'S2_PROFESI',
            'nama_perguruan_tinggi' => 'Universitas Indonesia',
            'program_studi' => 'Magister Hukum',
            'akreditasi_prodi' => 'Unggul',
            'nomor_ijazah' => 'IJZ-UI-802',
            'tanggal_ijazah' => '2026-08-11',
            'jenis_pembiayaan' => 'IZIN_BELAJAR',
            'nilai_skp_tahun_1' => 'Baik',
            'nilai_skp_tahun_2' => 'Baik',
            'periode_tmt_usulan' => '2027-02-01',
            'wajib_upkp' => true,
            'status_pengajuan' => PengajuanKppi::STATUS_DRAFT,
        ]);

        $resMon = $this->actingAs($operator)->get(route('kppi.monitoring.docx', ['kategori_jabatan' => 'JFT']));
        $resMon->assertStatus(200);
        $xmlMon = $this->assertDocxResponseValid($resMon, 'Laporan_Monitoring_KPPI_', [
            'KPPI-PNYK-2026-0801',
            $pegawai->nama_lengkap,
        ]);
        $this->assertStringNotContainsString('KPPI-PNYK-2026-0802', $xmlMon);

        // Laporan Monitoring KPPI DOCX saat hasil filter kosong
        $resMonEmpty = $this->actingAs($operator)->get(route('kppi.monitoring.docx', ['tahun_tmt' => 2099]));
        $resMonEmpty->assertStatus(200);
        $this->assertDocxResponseValid($resMonEmpty, 'Laporan_Monitoring_KPPI_', [
            'Belum ada data pengajuan KPPI sesuai filter.',
        ]);
    }

    public function test_pensiun_docx_exports_authorization_content_and_archive_integration(): void
    {
        $operator = User::where('username', 'operator')->firstOrFail();
        $pegawaiUser = User::create([
            'name' => 'Pegawai Biasa Pensiun',
            'username' => 'pegawai_pensiun_docx',
            'email' => 'pegawai.pensiun.docx@pn-yogyakarta.go.id',
            'password' => Hash::make('secret123'),
            'role' => 'pegawai',
        ]);

        $pegawai = Pegawai::where('nip', '197403201999031003')->firstOrFail();
        $pengajuan = PengajuanPensiun::create([
            'nomor_registrasi' => 'PENS-PNYK-2026-0901',
            'pegawai_id' => $pegawai->id,
            'submitted_by' => $operator->id,
            'jenis_pensiun' => PengajuanPensiun::JENIS_BUP,
            'kategori_jabatan_snapshot' => 'STRUKTURAL',
            'bup_usia' => 60,
            'dasar_hukum_bup' => 'Pasal 44 UU No. 49 Tahun 2009 & PP 11/2017',
            'tanggal_lahir_efektif' => '1974-03-20',
            'tmt_pensiun' => '2034-04-01',
            'masa_kerja_tahun' => 35,
            'masa_kerja_bulan' => 1,
            'alamat_setelah_pensiun' => 'Jl. Parangtritis KM 5 & Semaki <Bantul>',
            'nomor_rekening_taspen' => '1370008899001',
            'nama_bank_taspen' => 'Bank Mandiri & Taspen',
            'status_pengajuan' => PengajuanPensiun::STATUS_DRAFT,
        ]);

        KeluargaPensiun::create([
            'pengajuan_id' => $pengajuan->id,
            'hubungan' => 'ISTRI',
            'nama' => 'Sri Hartini',
            'tanggal_lahir' => '1977-05-10',
            'tanggal_nikah' => '2001-06-15',
            'pekerjaan_sekolah' => 'Ibu Rumah Tangga',
            'status_tunjangan' => true,
        ]);

        // Pengguna tidak berwenang ditolak (403)
        $this->actingAs($pegawaiUser)->get(route('pensiun.docx.dpcp', $pengajuan))->assertStatus(403);
        $this->actingAs($pegawaiUser)->get(route('pensiun.docx.pengantar', $pengajuan))->assertStatus(403);
        $this->actingAs($pegawaiUser)->get(route('pensiun.docx.pernyataan', $pengajuan))->assertStatus(403);

        // 1. DPCP PDF lalu DPCP DOCX (archive=1 -> melengkapi arsip yang sama tanpa menimpa PDF)
        $this->actingAs($operator)->get(route('pensiun.pdf.dpcp', $pengajuan))->assertStatus(200);
        $arsipDpcp = ArsipSurat::where('jenis_surat', 'PENSIUN')->latest('id')->firstOrFail();
        $pdfDpcpPath = $arsipDpcp->file_path_pdf;
        $this->filesToCleanup[] = storage_path('app/public/' . $pdfDpcpPath);

        $resDpcp = $this->actingAs($operator)->get(route('pensiun.docx.dpcp', $pengajuan));
        $resDpcp->assertStatus(200);
        $this->assertDocxResponseValid($resDpcp, 'DPCP_Pensiun_', [
            'DATA PERORANGAN CALON PENERIMA PENSIUN (DPCP)',
            'PENS-PNYK-2026-0901',
            'Sri Hartini',
            '1370008899001',
        ]);

        $this->assertSame(1, ArsipSurat::where('jenis_surat', 'PENSIUN')->count());
        $arsipDpcpFresh = $arsipDpcp->fresh() ?? $arsipDpcp;
        $this->assertSame($pdfDpcpPath, $arsipDpcpFresh->file_path_pdf);
        $this->assertNotEmpty($arsipDpcpFresh->file_path_docx);
        $this->filesToCleanup[] = storage_path('app/public/' . $arsipDpcpFresh->file_path_docx);

        // Unduh ulang dari arsip untuk DPCP DOCX
        $resArsipDpcp = $this->actingAs($operator)->get(route('arsip.download.docx', $arsipDpcpFresh->id));
        $resArsipDpcp->assertStatus(200);
        $this->assertDocxResponseValid($resArsipDpcp, 'DPCP_Pensiun_', [
            'PENS-PNYK-2026-0901',
            'Jl. Parangtritis KM 5 & Semaki <Bantul>',
        ]);

        // Uji DPCP tanpa data keluarga & kolom opsional kosong
        KeluargaPensiun::where('pengajuan_id', $pengajuan->id)->delete();
        $pengajuan->update([
            'nomor_rekening_taspen' => '',
            'nama_bank_taspen' => null,
            'alamat_setelah_pensiun' => '',
        ]);
        $resDpcpEmpty = $this->actingAs($operator)->get(route('pensiun.docx.dpcp', [$pengajuan->fresh() ?? $pengajuan, 'archive' => 0]));
        $resDpcpEmpty->assertStatus(200);
        $this->assertDocxResponseValid($resDpcpEmpty, 'DPCP_Pensiun_', [
            'Tidak ada data tanggungan keluarga yang dicantumkan.',
        ]);

        // 2. Surat Pengantar Pensiun DOCX
        $resPengantar = $this->actingAs($operator)->get(route('pensiun.docx.pengantar', [$pengajuan, 'archive' => 0]));
        $resPengantar->assertStatus(200);
        $this->assertDocxResponseValid($resPengantar, 'Surat_Pengantar_Pensiun_', [
            'PENS-PNYK-2026-0901',
            $pegawai->nama_lengkap,
            'Ketua Pengadilan Tinggi Yogyakarta',
        ]);

        // 3. Surat Pernyataan Hukdis & Pidana DOCX
        $resPernyataan = $this->actingAs($operator)->get(route('pensiun.docx.pernyataan', [$pengajuan, 'archive' => 0]));
        $resPernyataan->assertStatus(200);
        $this->assertDocxResponseValid($resPernyataan, 'Surat_Pernyataan_Hukdis_Pidana_', [
            'SURAT PERNYATAAN TIDAK PERNAH DIJATUHI HUKUMAN DISIPLIN',
            'PENS-PNYK-2026-0901',
            $pegawai->nama_lengkap,
        ]);
    }

    public function test_monitoring_kgb_and_pensiun_docx_exports_respect_filters_and_auth(): void
    {
        Carbon::setTestNow('2026-11-25');

        try {
            $admin = User::where('username', 'admin')->firstOrFail();

            // Guest harus diarahkan ke login
            $this->get(route('monitoring.kgb.docx'))->assertRedirect(route('login'));
            $this->get(route('monitoring.pensiun.docx'))->assertRedirect(route('login'));

            // Siapkan 1 pegawai jatuh tempo KGB dan 1 pegawai belum jatuh tempo
            $jatuhTempo = Pegawai::where('nip', '199406222019031004')->firstOrFail();
            $jatuhTempo->update(['tmt_kgb_terakhir' => '2024-11-01']); // next KGB 2026-11-01 <= 2026-12-25 -> jatuh_tempo

            $belum = Pegawai::where('nip', '199612052020122005')->firstOrFail();
            $belum->update(['tmt_kgb_terakhir' => '2026-06-01']); // next KGB 2028-06-01 -> belum

            $resKgbDocx = $this->actingAs($admin)->get(route('monitoring.kgb.docx', ['filter' => 'jatuh_tempo']));
            $resKgbDocx->assertStatus(200);
            $xmlKgb = $this->assertDocxResponseValid($resKgbDocx, 'Laporan_Monitoring_KGB_', [
                'LAPORAN MONITORING KENAIKAN GAJI BERKALA (KGB) PEGAWAI',
                $jatuhTempo->nama_lengkap,
            ]);
            $this->assertStringNotContainsString($belum->nama_lengkap, $xmlKgb);

            // Monitoring Pensiun filter h6
            $pensiunDekat = Pegawai::create([
                'nip' => '196903151994031099',
                'nama_lengkap' => 'Pegawai Pensiun H6 Uji',
                'tanggal_lahir' => '1969-03-15', // Pelaksana BUP 58 -> TMT 2027-04-01 (~4 bulan dari 2026-11-25 => H_6)
                'jenis_kelamin' => 'L',
                'pangkat' => 'Penata',
                'golongan' => 'III/c',
                'jabatan' => 'Staf Pelaksana',
                'kategori_jabatan' => 'PELAKSANA',
                'unit_kerja' => 'Subbag Umum',
                'status_pegawai' => 'PNS',
                'status_aktif' => true,
            ]);

            $resPensiunDocx = $this->actingAs($admin)->get(route('monitoring.pensiun.docx', ['filter' => 'h6']));
            $resPensiunDocx->assertStatus(200);
            $xmlPensiun = $this->assertDocxResponseValid($resPensiunDocx, 'Laporan_Monitoring_Pensiun_', [
                'LAPORAN MONITORING BATAS USIA PENSIUN (BUP) PEGAWAI',
                $pensiunDekat->nama_lengkap,
            ]);
            $this->assertStringNotContainsString($belum->nama_lengkap, $xmlPensiun);

            // Pegawai dengan tanggal lahir & TMT KGB kosong serta karakter '&' tetap aman diekspor
            Pegawai::create([
                'nip' => 'NONPNS001',
                'nama_lengkap' => 'Staf Uji & Khusus <A>',
                'tanggal_lahir' => null,
                'tmt_kgb_terakhir' => null,
                'jenis_kelamin' => 'L',
                'pangkat' => 'Pengatur',
                'golongan' => 'II/c',
                'jabatan' => 'Staf Umum & Tata Usaha',
                'kategori_jabatan' => 'PELAKSANA',
                'unit_kerja' => 'Subbag Umum & Keuangan',
                'status_pegawai' => 'PNS',
                'status_aktif' => true,
            ]);

            $resKgbAll = $this->actingAs($admin)->get(route('monitoring.kgb.docx', ['filter' => 'semua']));
            $resKgbAll->assertStatus(200);
            $this->assertDocxResponseValid($resKgbAll, 'Laporan_Monitoring_KGB_', ['Staf Uji & Khusus <A>']);

            $resPensiunAll = $this->actingAs($admin)->get(route('monitoring.pensiun.docx', ['filter' => 'semua']));
            $resPensiunAll->assertStatus(200);
            $this->assertDocxResponseValid($resPensiunAll, 'Laporan_Monitoring_Pensiun_', ['Staf Uji & Khusus <A>']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_surat_kgb_and_surat_tugas_docx_exports_special_chars_forms_and_archive_download(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $pegawai = Pegawai::where('nip', '199406222019031004')->firstOrFail();
        $pegawai->update(['unit_kerja' => 'Sub Bagian Kepegawaian, Ortala & Tata Usaha']);

        // Pastikan halaman form KGB & Surat Tugas menggunakan formaction langsung ke route DOCX (bukan race condition JS)
        $this->actingAs($admin)->get(route('surat.kgb.create'))
            ->assertStatus(200)
            ->assertSee('formaction="' . route('surat.kgb.docx') . '"', false);

        $this->actingAs($admin)->get(route('surat.tugas.create'))
            ->assertStatus(200)
            ->assertSee('formaction="' . route('surat.tugas.docx') . '"', false);

        // 1. Generate Surat KGB DOCX dengan karakter khusus XML (&, <, >, kutip)
        $resKgb = $this->actingAs($admin)->post(route('surat.kgb.docx'), [
            'pegawai_id' => $pegawai->id,
            'nomor_surat' => 'W13-U1/999/KP.04.1/XII/2026',
            'lampiran' => '1 & 2 berkas',
            'tanggal_surat' => '2026-12-01',
            'gaji_pokok_lama' => 2963900,
            'mkg_lama_tahun' => 6,
            'mkg_lama_bulan' => 0,
            'tmt_kgb_lama' => '2024-12-01',
            'nomor_sk_lama' => 'SK-KGB/01 & <02>',
            'tanggal_sk_lama' => '2024-11-15',
            'pejabat_sk_lama' => 'Ketua PN & Sekretaris',
            'mkg_baru_tahun' => 8,
            'mkg_baru_bulan' => 0,
            'gaji_pokok_baru' => 3057300,
            'tmt_kgb_baru' => '2026-12-01',
            'pejabat_tipe' => 'ketua',
            'nama_pejabat' => 'Dr. H. Bambang Pramono, S.H., M.Hum.',
            'nip_pejabat' => '19680512 199303 1 002',
            'jabatan_pejabat' => 'Ketua Pengadilan Negeri Yogyakarta',
            'tembusan' => "1. Biro Kepegawaian & Ortala MA-RI\n2. KPPN <Yogyakarta>",
        ]);
        $resKgb->assertStatus(200);
        $this->assertDocxResponseValid($resKgb, 'KGB_', [
            'W13-U1/999/KP.04.1/XII/2026',
            'Sub Bagian Kepegawaian, Ortala & Tata Usaha',
            'SK-KGB/01 & <02>',
            'Biro Kepegawaian & Ortala MA-RI',
        ]);

        $arsipKgb = ArsipSurat::where('jenis_surat', 'KGB')->latest('id')->firstOrFail();
        $this->assertNotEmpty($arsipKgb->file_path_docx);
        $this->filesToCleanup[] = storage_path('app/public/' . $arsipKgb->file_path_docx);

        $resKgbArsip = $this->actingAs($admin)->get(route('arsip.download.docx', $arsipKgb->id));
        $resKgbArsip->assertStatus(200);
        $this->assertDocxResponseValid($resKgbArsip, 'KGB_', ['W13-U1/999/KP.04.1/XII/2026']);

        // 2. Generate Surat Tugas DOCX (Hybrid dengan sesi 2 kosong & karakter khusus)
        $resTugas = $this->actingAs($admin)->post(route('surat.tugas.docx'), [
            'nomor_surat' => '99/KPN.W13.U1/ST.KP7.1/XII/2026',
            'pegawai_ids' => [$pegawai->id],
            'maksud_tugas' => 'Mengikuti Rapat Koordinasi & Evaluasi <TI> Tahun 2026',
            'moda_pelaksanaan_tugas' => 'hybrid',
            'hari_tanggal' => 'Selasa, 1 Desember 2026',
            'waktu' => '09.00 s.d 12.00 WIB',
            'tempat' => "Ruang Sidang Utama & Aula\nPengadilan Tinggi <DIY>",
            'hari_tanggal_2' => '',
            'waktu_2' => '',
            'tempat_2' => "   \n  ",
            'tanggal_surat' => '2026-12-01',
            'nama_pejabat' => 'Dr. H. Bambang Pramono, S.H., M.Hum.',
            'nip_pejabat' => '19680512 199303 1 002',
            'jabatan_pejabat' => 'Ketua',
            'menimbang_a' => 'bahwa diperlukan koordinasi & sinkronisasi data <SIASN>;',
            'dasar_hukum' => 'Surat Undangan PT Yogyakarta No. 12 & 13/2026;',
        ]);
        $resTugas->assertStatus(200);
        $this->assertDocxResponseValid($resTugas, 'ST_', [
            '99/KPN.W13.U1/ST.KP7.1/XII/2026',
            'Mengikuti Rapat Koordinasi & Evaluasi <TI> Tahun 2026',
            'Ruang Sidang Utama & Aula',
        ]);

        $arsipTugas = ArsipSurat::where('jenis_surat', 'SURAT_TUGAS')->latest('id')->firstOrFail();
        $this->assertNotEmpty($arsipTugas->file_path_docx);
        $this->filesToCleanup[] = storage_path('app/public/' . $arsipTugas->file_path_docx);

        $resTugasArsip = $this->actingAs($admin)->get(route('arsip.download.docx', $arsipTugas->id));
        $resTugasArsip->assertStatus(200);
        $this->assertDocxResponseValid($resTugasArsip, 'ST_', ['99/KPN.W13.U1/ST.KP7.1/XII/2026']);

        // 3. Arsip DOCX yang file fisiknya hilang mengembalikan pesan error yang jelas (tidak crash 500)
        $arsipHilang = ArsipSurat::create([
            'nomor_surat' => 'W13-U1/MISSING/2026',
            'jenis_surat' => 'KGB',
            'perihal' => 'Uji File Hilang',
            'pegawai_id' => $pegawai->id,
            'nama_pegawai_terkait' => $pegawai->nama_lengkap,
            'tanggal_surat' => '2026-12-01',
            'file_path_docx' => 'surat_kgb/tidak_ada_file.docx',
            'user_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->from(route('arsip.index'))
            ->get(route('arsip.download.docx', $arsipHilang->id))
            ->assertRedirect(route('arsip.index'))
            ->assertSessionHas('error');
    }

    /**
     * Validasi bahwa response adalah file DOCX valid, dapat dibuka sebagai ZIP,
     * seluruh berkas XML/RELS internal well-formed (lolos DOMDocument::loadXML),
     * berisi kop surat KOPSURAT.jpg identik, dan teks yang diharapkan editable di word/document.xml.
     *
     * @param  list<string>  $expectedTexts
     */
    private function assertDocxResponseValid($response, string $expectedFilenamePrefix, array $expectedTexts): string
    {
        $contentType = (string) $response->headers->get('content-type');
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            $contentType,
            'Header Content-Type harus berupa MIME DOCX resmi.'
        );

        $disposition = (string) $response->headers->get('content-disposition');
        $this->assertStringContainsString($expectedFilenamePrefix, $disposition);
        $this->assertMatchesRegularExpression('/\.docx"?$/i', trim($disposition));

        $baseResponse = $response->baseResponse;
        $this->assertInstanceOf(BinaryFileResponse::class, $baseResponse);
        if (!$baseResponse instanceof BinaryFileResponse) {
            $this->fail('Respons harus berupa BinaryFileResponse.');
        }
        $filePath = $baseResponse->getFile()->getPathname();
        $this->assertFileExists($filePath);
        $this->assertGreaterThan(10000, filesize($filePath));

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($filePath) === true, 'Respons harus berupa arsip ZIP DOCX yang valid.');

        $this->assertNotFalse($zip->locateName('[Content_Types].xml'), 'DOCX harus memiliki [Content_Types].xml.');
        $this->assertNotFalse($zip->locateName('_rels/.rels'), 'DOCX harus memiliki _rels/.rels.');
        $this->assertNotFalse($zip->locateName('word/document.xml'), 'DOCX harus memiliki word/document.xml.');

        $foundKopsurat = false;
        $xmlParseErrors = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            $bytes = (string) $zip->getFromIndex($i);

            if (str_starts_with($name, 'word/media/')) {
                if (hash('sha256', $bytes) === $this->expectedKopsuratSha) {
                    $foundKopsurat = true;
                }
            }

            if (str_ends_with(strtolower($name), '.xml') || str_ends_with(strtolower($name), '.rels')) {
                libxml_use_internal_errors(true);
                libxml_clear_errors();
                $dom = new DOMDocument();
                if (!$dom->loadXML($bytes)) {
                    $msgs = array_map(static fn ($err) => trim($err->message) . " (line {$err->line})", libxml_get_errors());
                    $xmlParseErrors[] = "{$name}: " . implode('; ', $msgs);
                }
                libxml_clear_errors();
            }
        }

        $documentXml = (string) $zip->getFromName('word/document.xml');
        $zip->close();

        // Hapus file temporary setelah diinspeksi bila berasal dari tmp_docx
        if (str_contains($filePath, 'tmp_docx')) {
            @unlink($filePath);
        }

        $this->assertEmpty(
            $xmlParseErrors,
            'Seluruh XML/RELS internal DOCX harus valid (well-formed): ' . implode(' | ', $xmlParseErrors)
        );
        $this->assertTrue($foundKopsurat, 'DOCX harus menyisipkan gambar kop surat KOPSURAT.jpg yang identik.');
        $this->assertNotEmpty($documentXml);

        foreach ($expectedTexts as $text) {
            $this->assertStringContainsString(htmlspecialchars($text, ENT_XML1 | ENT_NOQUOTES, 'UTF-8'), $documentXml);
        }

        return $documentXml;
    }
}
