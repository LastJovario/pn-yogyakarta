<?php

namespace Tests\Feature;

use App\Models\DokumenPengajuan;
use App\Models\Pegawai;
use App\Models\PengajuanKppi;
use App\Models\User;
use App\Services\KppiRuleEngineService;
use App\Services\KppiWorkflowService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KppiTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private KppiRuleEngineService $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = app(KppiRuleEngineService::class);
    }

    public function test_happy_path_hakim_s2_and_s3_and_reject_cakim(): void
    {
        Carbon::setTestNow('2026-11-10');

        try {
            // Hakim S2 (III/a -> III/b, Izin Belajar -> wajib UPKP)
            $hakimS2 = Pegawai::where('nip', '199105142017121001')->firstOrFail();
            $resS2 = $this->engine->evaluate($hakimS2, [
                'jenjang_ijazah_baru' => 'S2_PROFESI',
                'jenis_pembiayaan' => 'IZIN_BELAJAR',
                'nilai_skp_tahun_1' => 'Sangat Baik',
                'nilai_skp_tahun_2' => 'Baik',
            ]);

            $this->assertTrue($resS2['eligible']);
            $this->assertSame('III/b', $resS2['target_golongan']);
            $this->assertTrue($resS2['wajib_upkp']);
            $this->assertContains('STL_UPKP', array_column($resS2['checklist_dokumen'], 'kode_dokumen'));

            // Hakim S3 (III/b -> III/c -> bebas UPKP sesuai aturan aktif Badilum 1550/2025)
            $hakimS3 = Pegawai::where('nip', '198809212014032002')->firstOrFail();
            $resS3 = $this->engine->evaluate($hakimS3, [
                'jenjang_ijazah_baru' => 'S3',
                'jenis_pembiayaan' => 'IZIN_BELAJAR',
                'nilai_skp_tahun_1' => 'Baik',
                'nilai_skp_tahun_2' => 'Sangat Baik',
            ]);

            $this->assertTrue($resS3['eligible']);
            $this->assertSame('III/c', $resS3['target_golongan']);
            $this->assertFalse($resS3['wajib_upkp']);
            $this->assertNotContains('STL_UPKP', array_column($resS3['checklist_dokumen'], 'kode_dokumen'));

            // Hakim masa jabatan < 12 bulan (belum definitif 1 tahun) -> Auto-Reject
            $hakimBaru = Pegawai::create([
                'nip' => '199701012025031001',
                'nama_lengkap' => 'Calon Hakim Uji, S.H.',
                'jenis_kelamin' => 'L',
                'pangkat' => 'Penata Muda',
                'golongan' => 'III/a',
                'jabatan' => 'Calon Hakim',
                'kategori_jabatan' => 'HAKIM',
                'unit_kerja' => 'Hakim',
                'status_pegawai' => 'PNS',
                'status_aktif' => true,
                'tmt_pangkat_terakhir' => '2024-04-01',
                'tmt_jabatan_terakhir' => '2026-06-01',
                'status_hukdis' => false,
            ]);

            $resCakim = $this->engine->evaluate($hakimBaru, [
                'jenjang_ijazah_baru' => 'S2_PROFESI',
                'jenis_pembiayaan' => 'IZIN_BELAJAR',
                'nilai_skp_tahun_1' => 'Baik',
                'nilai_skp_tahun_2' => 'Baik',
            ]);

            $this->assertFalse($resCakim['eligible']);
            $this->assertStringContainsString('Calon Hakim', implode(' ', $resCakim['errors']));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_happy_path_jft_requires_pak_and_shows_permenpanrb_warning(): void
    {
        Carbon::setTestNow('2026-11-10');

        try {
            $jft = Pegawai::where('nip', '199406222019031004')->firstOrFail(); // Pranata Komputer III/a
            $res = $this->engine->evaluate($jft, [
                'jenjang_ijazah_baru' => 'S2_PROFESI',
                'jenis_pembiayaan' => 'IZIN_BELAJAR',
                'nilai_skp_tahun_1' => 'Baik',
                'nilai_skp_tahun_2' => 'Sangat Baik',
                'pak_memenuhi' => false,
            ]);

            $this->assertTrue($res['eligible']);
            $this->assertSame('III/b', $res['target_golongan']);
            $this->assertTrue($res['wajib_pak']);
            $this->assertTrue($res['wajib_upkp']);
            $this->assertContains('PAK_TERBARU', array_column($res['checklist_dokumen'], 'kode_dokumen'));
            $this->assertContains('STL_UPKP', array_column($res['checklist_dokumen'], 'kode_dokumen'));
            $this->assertStringContainsString('tidak otomatis menaikkan jenjang jabatan fungsional', implode(' ', $res['warnings']));

            // Bila PAK kumulatif memenuhi -> bebas UPKP tetapi tetap wajib unggah PAK
            $resPakOk = $this->engine->evaluate($jft, [
                'jenjang_ijazah_baru' => 'S2_PROFESI',
                'jenis_pembiayaan' => 'IZIN_BELAJAR',
                'nilai_skp_tahun_1' => 'Baik',
                'nilai_skp_tahun_2' => 'Sangat Baik',
                'pak_memenuhi' => true,
            ]);

            $this->assertTrue($resPakOk['eligible']);
            $this->assertFalse($resPakOk['wajib_upkp']);
            $this->assertTrue($resPakOk['wajib_pak']);
            $this->assertContains('PAK_TERBARU', array_column($resPakOk['checklist_dokumen'], 'kode_dokumen'));
            $this->assertNotContains('STL_UPKP', array_column($resPakOk['checklist_dokumen'], 'kode_dokumen'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_happy_path_struktural_izin_belajar_vs_tugas_belajar(): void
    {
        Carbon::setTestNow('2026-11-10');

        try {
            $struktural = Pegawai::create([
                'nip' => '198704152012121001',
                'nama_lengkap' => 'Andi Wijaya, S.E.',
                'jenis_kelamin' => 'L',
                'pangkat' => 'Penata Muda',
                'golongan' => 'III/a',
                'jabatan' => 'Kasubbag Umum dan Keuangan',
                'kategori_jabatan' => 'STRUKTURAL',
                'unit_kerja' => 'Sub Bagian Umum dan Keuangan',
                'status_pegawai' => 'PNS',
                'status_aktif' => true,
                'tmt_pangkat_terakhir' => '2024-04-01',
                'tmt_jabatan_terakhir' => '2024-04-01',
                'status_hukdis' => false,
            ]);

            $resIzin = $this->engine->evaluate($struktural, [
                'jenjang_ijazah_baru' => 'S2_PROFESI',
                'jenis_pembiayaan' => 'IZIN_BELAJAR',
                'nilai_skp_tahun_1' => 'Baik',
                'nilai_skp_tahun_2' => 'Baik',
            ]);

            $this->assertTrue($resIzin['eligible']);
            $this->assertTrue($resIzin['wajib_upkp']);
            $this->assertTrue($resIzin['wajib_uraian_tugas']);
            $this->assertContains('STL_UPKP', array_column($resIzin['checklist_dokumen'], 'kode_dokumen'));
            $this->assertContains('SURAT_URAIAN_TUGAS', array_column($resIzin['checklist_dokumen'], 'kode_dokumen'));

            $resTubel = $this->engine->evaluate($struktural, [
                'jenjang_ijazah_baru' => 'S2_PROFESI',
                'jenis_pembiayaan' => 'TUGAS_BELAJAR_APBN',
                'nilai_skp_tahun_1' => 'Baik',
                'nilai_skp_tahun_2' => 'Baik',
            ]);

            $this->assertTrue($resTubel['eligible']);
            $this->assertFalse($resTubel['wajib_upkp']);
            $this->assertNotContains('STL_UPKP', array_column($resTubel['checklist_dokumen'], 'kode_dokumen'));
            $this->assertContains('SK_TUGAS_BELAJAR', array_column($resTubel['checklist_dokumen'], 'kode_dokumen'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_happy_path_pelaksana_s1_from_iic_to_iiia(): void
    {
        Carbon::setTestNow('2026-11-10');

        try {
            $pelaksana = Pegawai::where('nip', '199612052020122005')->firstOrFail(); // Anisa II/c
            $res = $this->engine->evaluate($pelaksana, [
                'jenjang_ijazah_baru' => 'S1_D4',
                'jenis_pembiayaan' => 'IZIN_BELAJAR',
                'nilai_skp_tahun_1' => 'Baik',
                'nilai_skp_tahun_2' => 'Sangat Baik',
            ]);

            $this->assertTrue($res['eligible']);
            $this->assertSame('III/a', $res['target_golongan']);
            $this->assertTrue($res['wajib_upkp']);
            $this->assertContains('SURAT_URAIAN_TUGAS', array_column($res['checklist_dokumen'], 'kode_dokumen'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_auto_reject_when_current_rank_meets_or_exceeds_target(): void
    {
        Carbon::setTestNow('2026-11-10');

        try {
            // Pegawai III/d mengajukan S2 (target III/b) -> harus ditolak & arahkan ke Pencantuman Gelar
            $pegawai = Pegawai::where('nip', '198209252008121001')->firstOrFail();
            $res = $this->engine->evaluate($pegawai, [
                'jenjang_ijazah_baru' => 'S2_PROFESI',
                'jenis_pembiayaan' => 'IZIN_BELAJAR',
                'nilai_skp_tahun_1' => 'Baik',
                'nilai_skp_tahun_2' => 'Baik',
            ]);

            $this->assertFalse($res['eligible']);
            $this->assertTrue($res['redirect_pencantuman_gelar']);
            $this->assertStringContainsString('Pencantuman Gelar', implode(' ', $res['errors']));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_auto_reject_when_tenure_under_12_months_skp_low_or_hukdis(): void
    {
        Carbon::setTestNow('2026-11-10');

        try {
            $pelaksana = Pegawai::where('nip', '199612052020122005')->firstOrFail();

            // 1. Masa kerja < 12 bulan
            $pelaksana->update(['tmt_pangkat_terakhir' => '2026-04-01', 'status_hukdis' => false]);
            $resTenure = $this->engine->evaluate($pelaksana->fresh() ?? $pelaksana, [
                'jenjang_ijazah_baru' => 'S1_D4',
                'jenis_pembiayaan' => 'IZIN_BELAJAR',
                'nilai_skp_tahun_1' => 'Baik',
                'nilai_skp_tahun_2' => 'Baik',
            ]);
            $this->assertFalse($resTenure['eligible']);
            $this->assertStringContainsString('minimal 12 bulan', implode(' ', $resTenure['errors']));

            // 2. SKP tidak Baik
            $pelaksana->update(['tmt_pangkat_terakhir' => '2022-04-01', 'status_hukdis' => false]);
            $resSkp = $this->engine->evaluate($pelaksana->fresh() ?? $pelaksana, [
                'jenjang_ijazah_baru' => 'S1_D4',
                'jenis_pembiayaan' => 'IZIN_BELAJAR',
                'nilai_skp_tahun_1' => 'Butuh Perbaikan',
                'nilai_skp_tahun_2' => 'Baik',
            ]);
            $this->assertFalse($resSkp['eligible']);
            $this->assertStringContainsString('SKP/e-Kinerja', implode(' ', $resSkp['errors']));

            // 3. Status Hukdis aktif
            $pelaksana->update(['status_hukdis' => true]);
            $resHukdis = $this->engine->evaluate($pelaksana->fresh() ?? $pelaksana, [
                'jenjang_ijazah_baru' => 'S1_D4',
                'jenis_pembiayaan' => 'IZIN_BELAJAR',
                'nilai_skp_tahun_1' => 'Baik',
                'nilai_skp_tahun_2' => 'Baik',
            ]);
            $this->assertFalse($resHukdis['eligible']);
            $this->assertStringContainsString('hukuman disiplin', implode(' ', $resHukdis['errors']));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_tmt_calculator_only_returns_first_day_of_month_with_14_day_buffer(): void
    {
        $pelaksana = Pegawai::where('nip', '199612052020122005')->firstOrFail();

        // Kasus A: 10 November 2026 + 14 hari = 24 November 2026 -> TMT terdekat 1 Desember 2026
        $calcA = $this->engine->calculateEligibleTmtPeriods($pelaksana, Carbon::parse('2026-11-10'));
        $this->assertSame('2026-12-01', $calcA['earliest_tmt']);
        $this->assertCount(12, $calcA['options']);
        foreach ($calcA['options'] as $opt) {
            $this->assertSame(1, Carbon::parse($opt['value'])->day);
        }

        // Kasus B: 22 November 2026 + 14 hari = 6 Desember 2026 -> 1 Desember sudah tidak memenuhi buffer -> TMT terdekat 1 Januari 2027
        $calcB = $this->engine->calculateEligibleTmtPeriods($pelaksana, Carbon::parse('2026-11-22'));
        $this->assertSame('2027-01-01', $calcB['earliest_tmt']);

        // Reject jika user memaksa TMT bukan tanggal 1
        $resNonFirst = $this->engine->evaluate($pelaksana, [
            'jenjang_ijazah_baru' => 'S1_D4',
            'jenis_pembiayaan' => 'IZIN_BELAJAR',
            'nilai_skp_tahun_1' => 'Baik',
            'nilai_skp_tahun_2' => 'Baik',
            'periode_tmt_usulan' => '2027-01-15',
        ], Carbon::parse('2026-11-22'));

        $this->assertFalse($resNonFirst['eligible']);
        $this->assertStringContainsString('tanggal 1', implode(' ', $resNonFirst['errors']));
    }

    public function test_private_document_preview_authorization_and_end_to_end_workflow_with_audit_logs(): void
    {
        Storage::fake('local');
        Carbon::setTestNow('2026-11-10');

        try {
            $admin = User::where('username', 'admin')->firstOrFail();
            $operator = User::where('username', 'operator')->firstOrFail();

            $ownerUser = User::create([
                'name' => 'Anisa Fitriani',
                'username' => 'anisa_pegawai',
                'email' => 'anisa@pn-yogyakarta.go.id',
                'password' => Hash::make('secret123'),
                'role' => 'pegawai',
            ]);

            $otherUser = User::create([
                'name' => 'Pegawai Lain',
                'username' => 'pegawai_lain',
                'email' => 'lain@pn-yogyakarta.go.id',
                'password' => Hash::make('secret123'),
                'role' => 'pegawai',
            ]);

            $pelaksana = Pegawai::where('nip', '199612052020122005')->firstOrFail();
            $pelaksana->update(['user_id' => $ownerUser->id]);

            // 1. Pemilik membuat pengajuan KPPI
            $storeRes = $this->actingAs($ownerUser)->post(route('kppi.store'), [
                'pegawai_id' => $pelaksana->id,
                'jenjang_ijazah_baru' => 'S1_D4',
                'nama_perguruan_tinggi' => 'Universitas Gadjah Mada',
                'program_studi' => 'Ilmu Hukum',
                'akreditasi_prodi' => 'Unggul',
                'nomor_ijazah' => 'IJZ-UGM-2026-001',
                'tanggal_ijazah' => '2026-08-20',
                'jenis_pembiayaan' => 'IZIN_BELAJAR',
                'nilai_skp_tahun_1' => 'Baik',
                'nilai_skp_tahun_2' => 'Sangat Baik',
                'periode_tmt_usulan' => '2026-12-01',
                'uraian_tugas_ringkas' => "Mengelola administrasi perkara hukum.\nMenyusun laporan registrasi berkas.",
            ]);

            $pengajuan = PengajuanKppi::firstOrFail();
            $storeRes->assertRedirect(route('kppi.show', $pengajuan));
            $this->assertSame(PengajuanKppi::STATUS_DRAFT, $pengajuan->status_pengajuan);
            $this->assertGreaterThanOrEqual(8, $pengajuan->dokumen()->count());

            // 2. Unggah PDF valid ke seluruh dokumen wajib
            $pdfContent = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF";
            foreach ($pengajuan->dokumen()->where('is_wajib', true)->get() as $doc) {
                $fakePdf = UploadedFile::fake()->createWithContent('berkas_asli.pdf', $pdfContent);
                $uploadRes = $this->actingAs($ownerUser)->post(
                    route('kppi.dokumen.upload', [$pengajuan, $doc]),
                    ['file' => $fakePdf]
                );
                $uploadRes->assertRedirect(route('kppi.show', $pengajuan));
            }

            $firstDoc = $pengajuan->dokumen()->where('is_wajib', true)->firstOrFail();
            $this->assertNotSame('berkas_asli.pdf', basename((string) $firstDoc->file_path));
            $this->assertTrue(Storage::disk('local')->exists($firstDoc->file_path));

            // 3. Otorisasi preview dokumen privat
            $this->actingAs($ownerUser)->get(route('kppi.dokumen.preview', [$pengajuan, $firstDoc]))->assertStatus(200);
            $this->actingAs($operator)->get(route('kppi.dokumen.preview', [$pengajuan, $firstDoc]))->assertStatus(200);
            $this->actingAs($otherUser)->get(route('kppi.dokumen.preview', [$pengajuan, $firstDoc]))->assertStatus(403);

            // 4. Submit berkas (DRAFT -> DIAJUKAN)
            $this->actingAs($ownerUser)->post(route('kppi.submit', $pengajuan))
                ->assertRedirect(route('kppi.show', $pengajuan));
            $this->assertSame(PengajuanKppi::STATUS_DIAJUKAN, $pengajuan->fresh()?->status_pengajuan);

            // 5. Operator memverifikasi seluruh dokumen wajib -> otomatis masuk VERIFIKASI_OPERATOR
            foreach ($pengajuan->dokumen()->where('is_wajib', true)->get() as $doc) {
                $this->actingAs($operator)->post(route('kppi.dokumen.verify', [$pengajuan, $doc]), [
                    'status_verifikasi' => DokumenPengajuan::STATUS_VALID,
                    'catatan_verifikator' => 'Sesuai asli',
                ])->assertRedirect(route('kppi.review', $pengajuan));
            }
            $this->assertSame(PengajuanKppi::STATUS_VERIFIKASI_OPERATOR, $pengajuan->fresh()?->status_pengajuan);

            // 6. Transisi tidak sah langsung ke DISETUJUI harus ditolak workflow service
            $workflow = app(KppiWorkflowService::class);
            $rejectedInvalidTransition = false;
            try {
                $workflow->transition($pengajuan->fresh() ?? $pengajuan, PengajuanKppi::STATUS_DISETUJUI, $admin, 'Lompat status');
            } catch (DomainException $e) {
                $rejectedInvalidTransition = true;
                $this->assertStringContainsString('tidak diizinkan', $e->getMessage());
            }
            $this->assertTrue($rejectedInvalidTransition, 'Transisi status tidak sah harus ditolak.');

            // 7. Lanjutkan alur sah sampai DISETUJUI & verifikasi log audit
            $this->actingAs($operator)->post(route('kppi.transition', $pengajuan), [
                'target_status' => PengajuanKppi::STATUS_PERSETUJUAN_KASUBAG,
                'catatan' => 'Berkas lengkap',
            ])->assertRedirect();

            $this->actingAs($admin)->post(route('kppi.transition', $pengajuan), [
                'target_status' => PengajuanKppi::STATUS_PERSETUJUAN_PIMPINAN,
                'catatan' => 'Disetujui Kasubag',
            ])->assertRedirect();

            $this->actingAs($admin)->post(route('kppi.transition', $pengajuan), [
                'target_status' => PengajuanKppi::STATUS_DIKIRIM_PT_YOGYAKARTA,
                'nomor_surat_pengantar' => 'W13-U1/101/KP.04.1/XI/2026',
                'catatan' => 'Dikirim ke PT Yogyakarta',
            ])->assertRedirect();

            $this->actingAs($admin)->post(route('kppi.transition', $pengajuan), [
                'target_status' => PengajuanKppi::STATUS_PROSES_MA_BKN,
                'nomor_tracking_siasn' => 'SIASN-2026-9988',
                'catatan' => 'Proses Badilum & BKN',
            ])->assertRedirect();

            $this->actingAs($admin)->post(route('kppi.transition', $pengajuan), [
                'target_status' => PengajuanKppi::STATUS_DISETUJUI,
                'catatan' => 'SK KPPI Terbit',
            ])->assertRedirect();

            $this->assertSame(PengajuanKppi::STATUS_DISETUJUI, $pengajuan->fresh()?->status_pengajuan);
            $this->assertGreaterThanOrEqual(7, $pengajuan->logApproval()->count());

            // 8. Verifikasi generator PDF resmi (Surat Pengantar & Uraian Tugas)
            $this->actingAs($operator)
                ->get(route('kppi.pdf.pengantar', [$pengajuan, 'archive' => 0]))
                ->assertStatus(200);

            $this->actingAs($operator)
                ->get(route('kppi.pdf.uraian-tugas', [$pengajuan, 'archive' => 0]))
                ->assertStatus(200);
        } finally {
            Carbon::setTestNow();
        }
    }
}
