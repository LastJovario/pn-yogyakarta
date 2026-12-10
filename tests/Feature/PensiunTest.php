<?php

namespace Tests\Feature;

use App\Models\DokumenPensiun;
use App\Models\Pegawai;
use App\Models\PengajuanPensiun;
use App\Models\RefBupPensiun;
use App\Models\User;
use App\Services\PensiunRuleEngineService;
use App\Services\PensiunWorkflowService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PensiunTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private PensiunRuleEngineService $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = app(PensiunRuleEngineService::class);
    }

    public function test_bup_calculation_differs_across_categories_and_flags_review_manual(): void
    {
        $hakim = Pegawai::create([
            'nip' => '196505151992031001', 'nama_lengkap' => 'Hakim Uji, S.H.',
            'tanggal_lahir' => '1965-05-15', 'jenis_kelamin' => 'L', 'pangkat' => 'Pembina Utama Muda',
            'golongan' => 'IV/c', 'jabatan' => 'Hakim Madya Pratama', 'kategori_jabatan' => 'HAKIM',
            'unit_kerja' => 'Hakim', 'status_pegawai' => 'PNS', 'status_aktif' => true, 'tmt_cpns' => '1992-03-01',
        ]);

        $jftMadya = Pegawai::create([
            'nip' => '197005151995031002', 'nama_lengkap' => 'Pranata Madya, S.Kom.',
            'tanggal_lahir' => '1970-05-15', 'jenis_kelamin' => 'L', 'pangkat' => 'Pembina',
            'golongan' => 'IV/a', 'jabatan' => 'Pranata Komputer Ahli Madya', 'kategori_jabatan' => 'JFT',
            'jenjang_jft' => 'AHLI_MADYA', 'unit_kerja' => 'Subbag PTIP', 'status_pegawai' => 'PNS',
            'status_aktif' => true, 'tmt_cpns' => '1995-03-01',
        ]);

        $jftPertama = Pegawai::where('nip', '199406222019031004')->firstOrFail(); // Pranata Komputer Ahli Pertama
        $strukturalSekretaris = Pegawai::where('nip', '197607142001121002')->firstOrFail(); // Sekretaris
        $strukturalKasubbag = Pegawai::where('nip', '198209252008121001')->firstOrFail(); // Kasubbag
        $panitera = Pegawai::where('nip', '197403201999031003')->firstOrFail(); // Panitera
        $jurusita = Pegawai::where('nip', '198511082009121003')->firstOrFail(); // Jurusita -> REVIEW_MANUAL
        $pelaksana = Pegawai::where('nip', '199612052020122005')->firstOrFail(); // Pengelola Perkara

        $this->assertSame(65, $this->engine->calculateBupAndTmt($hakim)['bup_usia']);
        $this->assertSame(60, $this->engine->calculateBupAndTmt($jftMadya)['bup_usia']);
        $this->assertSame(58, $this->engine->calculateBupAndTmt($jftPertama)['bup_usia']);
        $this->assertSame(60, $this->engine->calculateBupAndTmt($strukturalSekretaris)['bup_usia']);
        $this->assertSame(58, $this->engine->calculateBupAndTmt($strukturalKasubbag)['bup_usia']);
        $this->assertSame(60, $this->engine->calculateBupAndTmt($panitera)['bup_usia']);
        $this->assertSame(58, $this->engine->calculateBupAndTmt($pelaksana)['bup_usia']);

        $resJurusita = $this->engine->calculateBupAndTmt($jurusita);
        $this->assertSame(RefBupPensiun::STATUS_REVIEW_MANUAL, $resJurusita['status_aturan']);

        $evalJurusita = $this->engine->validateEligibility($jurusita, PengajuanPensiun::JENIS_BUP);
        $this->assertSame('REVIEW_MANUAL', $evalJurusita['status_evaluasi']);
        $this->assertFalse($evalJurusita['eligible']);
    }

    public function test_tmt_pensiun_born_15_may_1968_bup_58_returns_1_june_2026(): void
    {
        $pegawai = Pegawai::create([
            'nip' => '196805151994031001',
            'nama_lengkap' => 'Slamet Raharjo',
            'tanggal_lahir' => '1968-05-15',
            'jenis_kelamin' => 'L',
            'pangkat' => 'Penata',
            'golongan' => 'III/c',
            'jabatan' => 'Pengelola Administrasi',
            'kategori_jabatan' => 'PELAKSANA',
            'unit_kerja' => 'Subbag Umum',
            'status_pegawai' => 'PNS',
            'status_aktif' => true,
            'tmt_cpns' => '1994-03-01',
        ]);

        $res = $this->engine->calculateBupAndTmt($pegawai, Carbon::parse('2026-01-01'));
        $this->assertSame(58, $res['bup_usia']);
        $this->assertSame('2026-06-01', $res['tmt_pensiun']);
        $this->assertSame('01-06-2026', $res['tmt_pensiun_formatted']);
    }

    public function test_aps_validation_rejects_underage_or_short_tenure_and_accepts_qualified(): void
    {
        Carbon::setTestNow('2026-11-23');

        try {
            // 1. Usia < 50 -> AUTO_REJECT (UU 11/1969 Pasal 9 & 10)
            $muda = Pegawai::create([
                'nip' => '198501012005031001', 'nama_lengkap' => 'PNS Muda',
                'tanggal_lahir' => '1985-01-01', 'jenis_kelamin' => 'L', 'pangkat' => 'Penata',
                'golongan' => 'III/c', 'jabatan' => 'Staf Pelaksana', 'kategori_jabatan' => 'PELAKSANA',
                'unit_kerja' => 'Subbag Umum', 'status_pegawai' => 'PNS', 'status_aktif' => true,
                'tmt_cpns' => '2005-03-01', 'status_hukdis' => false,
            ]);
            $resMuda = $this->engine->validateEligibility($muda, PengajuanPensiun::JENIS_APS, [
                'alasan_pengajuan' => 'Keperluan keluarga',
            ]);
            $this->assertFalse($resMuda['eligible']);
            $this->assertSame('AUTO_REJECT', $resMuda['status_evaluasi']);
            $this->assertStringContainsString('UU Nomor 11 Tahun 1969', implode(' ', $resMuda['errors']));

            // 2. Usia >= 50 tapi masa kerja CPNS < 20 tahun -> AUTO_REJECT
            $mkKurang = Pegawai::create([
                'nip' => '197301012010031001', 'nama_lengkap' => 'PNS MK Kurang',
                'tanggal_lahir' => '1973-01-01', 'jenis_kelamin' => 'L', 'pangkat' => 'Penata',
                'golongan' => 'III/c', 'jabatan' => 'Staf Pelaksana', 'kategori_jabatan' => 'PELAKSANA',
                'unit_kerja' => 'Subbag Umum', 'status_pegawai' => 'PNS', 'status_aktif' => true,
                'tmt_cpns' => '2010-03-01', 'status_hukdis' => false,
            ]);
            $resMk = $this->engine->validateEligibility($mkKurang, PengajuanPensiun::JENIS_APS, [
                'alasan_pengajuan' => 'Kesehatan keluarga',
            ]);
            $this->assertFalse($resMk['eligible']);
            $this->assertSame('AUTO_REJECT', $resMk['status_evaluasi']);
            $this->assertStringContainsString('minimal 20 tahun', implode(' ', $resMk['errors']));

            // 3. Memenuhi usia >= 50 dan masa kerja >= 20 -> ELIGIBLE + dokumen alasan APS
            $memenuhi = Pegawai::create([
                'nip' => '197201012000031001', 'nama_lengkap' => 'PNS Memenuhi APS',
                'tanggal_lahir' => '1972-01-01', 'jenis_kelamin' => 'L', 'pangkat' => 'Penata Tingkat I',
                'golongan' => 'III/d', 'jabatan' => 'Staf Pelaksana', 'kategori_jabatan' => 'PELAKSANA',
                'unit_kerja' => 'Subbag Umum', 'status_pegawai' => 'PNS', 'status_aktif' => true,
                'tmt_cpns' => '2000-03-01', 'status_hukdis' => false,
            ]);
            $resOk = $this->engine->validateEligibility($memenuhi, PengajuanPensiun::JENIS_APS, [
                'tmt_pensiun' => '2027-01-01',
                'alasan_pengajuan' => 'Mengurus orang tua di luar kota',
            ]);
            $this->assertTrue($resOk['eligible']);
            $this->assertSame('ELIGIBLE', $resOk['status_evaluasi']);
            $this->assertContains('SURAT_PERNYATAAN_ALASAN_APS', array_column($resOk['checklist_dokumen'], 'kode_dokumen'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_radar_h12_h6_and_sudah_bup_classification(): void
    {
        $ref = Carbon::parse('2026-01-01');

        // Pelaksana BUP 58:
        // Lahir 1968-05-15 -> TMT 2026-06-01 (5 bulan dari 2026-01-01) -> H_6
        $pH6 = Pegawai::create([
            'nip' => '196805151993031002', 'nama_lengkap' => 'Radar H6', 'tanggal_lahir' => '1968-05-15',
            'jenis_kelamin' => 'L', 'pangkat' => 'Penata', 'golongan' => 'III/c', 'jabatan' => 'Staf Umum',
            'kategori_jabatan' => 'PELAKSANA', 'unit_kerja' => 'Umum', 'status_pegawai' => 'PNS', 'status_aktif' => true,
        ]);

        // Lahir 1968-09-15 -> TMT 2026-10-01 (9 bulan dari 2026-01-01) -> H_12
        $pH12 = Pegawai::create([
            'nip' => '196809151993031003', 'nama_lengkap' => 'Radar H12', 'tanggal_lahir' => '1968-09-15',
            'jenis_kelamin' => 'L', 'pangkat' => 'Penata', 'golongan' => 'III/c', 'jabatan' => 'Staf Umum',
            'kategori_jabatan' => 'PELAKSANA', 'unit_kerja' => 'Umum', 'status_pegawai' => 'PNS', 'status_aktif' => true,
        ]);

        // Lahir 1967-05-15 -> TMT 2025-06-01 (sudah lewat 2026-01-01) -> SUDAH_BUP
        $pLewat = Pegawai::create([
            'nip' => '196705151993031004', 'nama_lengkap' => 'Radar Lewat', 'tanggal_lahir' => '1967-05-15',
            'jenis_kelamin' => 'L', 'pangkat' => 'Penata', 'golongan' => 'III/c', 'jabatan' => 'Staf Umum',
            'kategori_jabatan' => 'PELAKSANA', 'unit_kerja' => 'Umum', 'status_pegawai' => 'PNS', 'status_aktif' => true,
        ]);

        $this->assertSame('H_6', $this->engine->getRadarStatus($pH6, $ref)['kode']);
        $this->assertSame('H_12', $this->engine->getRadarStatus($pH12, $ref)['kode']);
        $this->assertSame('SUDAH_BUP', $this->engine->getRadarStatus($pLewat, $ref)['kode']);
    }

    public function test_dynamic_checklists_for_uzur_janda_duda_hakim_and_child_21_to_25(): void
    {
        $ref = Carbon::parse('2026-11-23');
        $hakim = Pegawai::where('nip', '196805121993031002')->firstOrFail();

        // Uzur + Hakim -> wajib SK Pengangkatan Hakim Pertama + Surat Tim Penguji Kesehatan
        $uzurChecklist = $this->engine->generateDocumentChecklist($hakim, PengajuanPensiun::JENIS_UZUR, [], $ref);
        $uzurCodes = array_column($uzurChecklist, 'kode_dokumen');
        $this->assertContains('SK_PENGANGKATAN_HAKIM_PERTAMA', $uzurCodes);
        $this->assertContains('SURAT_TIM_PENGUJI_KESEHATAN', $uzurCodes);

        // Janda/Duda + Anak usia 22 tahun -> wajib Akta Kematian, SK Janda/Duda, & Surat Kuliah Anak
        $jdChecklist = $this->engine->generateDocumentChecklist($hakim, PengajuanPensiun::JENIS_JANDA_DUDA, [
            [
                'hubungan' => 'ANAK',
                'nama' => 'Anak Mahasiswa',
                'tanggal_lahir' => '2004-06-15', // Usia 22 tahun pada Nov 2026
            ],
        ], $ref);
        $jdCodes = array_column($jdChecklist, 'kode_dokumen');
        $this->assertContains('AKTA_KEMATIAN', $jdCodes);
        $this->assertContains('SURAT_KETERANGAN_JANDA_DUDA', $jdCodes);
        $this->assertContains('SURAT_KETERANGAN_KULIAH_ANAK', $jdCodes);
    }

    public function test_initiation_does_not_mutate_pegawai_and_enforces_security_workflow_and_pdfs(): void
    {
        Storage::fake('local');
        Carbon::setTestNow('2026-11-23');

        try {
            $admin = User::where('username', 'admin')->firstOrFail();
            $operator = User::where('username', 'operator')->firstOrFail();

            $ownerUser = User::create([
                'name' => 'Pemohon Pensiun',
                'username' => 'pemohon_pensiun',
                'email' => 'pemohon@pn-yogyakarta.go.id',
                'password' => Hash::make('secret123'),
                'role' => 'pegawai',
            ]);
            $otherUser = User::create([
                'name' => 'Pegawai Lain',
                'username' => 'pegawai_lain_pensiun',
                'email' => 'lain.pensiun@pn-yogyakarta.go.id',
                'password' => Hash::make('secret123'),
                'role' => 'pegawai',
            ]);

            $pegawai = Pegawai::where('nip', '197403201999031003')->firstOrFail(); // Panitera IV/b
            $pegawai->update(['user_id' => $ownerUser->id]);
            $originalGolongan = $pegawai->golongan;
            $originalPangkat = $pegawai->pangkat;
            $originalJabatan = $pegawai->jabatan;

            // 1. Inisiasi berkas pensiun BUP beserta keluarga (anak usia 22 th)
            $storeRes = $this->actingAs($ownerUser)->post(route('pensiun.store'), [
                'pegawai_id' => $pegawai->id,
                'jenis_pensiun' => PengajuanPensiun::JENIS_BUP,
                'alamat_setelah_pensiun' => 'Jl. Kaliurang KM 7, Sleman, DI Yogyakarta',
                'nomor_rekening_taspen' => '1370009988776',
                'nama_bank_taspen' => 'Bank Mandiri Taspen',
                'keluarga' => [
                    [
                        'hubungan' => 'ISTRI',
                        'nama' => 'Siti Aminah',
                        'tanggal_lahir' => '1976-04-12',
                        'tanggal_nikah' => '2001-08-10',
                        'pekerjaan_sekolah' => 'Ibu Rumah Tangga',
                        'status_tunjangan' => 1,
                    ],
                    [
                        'hubungan' => 'ANAK',
                        'nama' => 'Bagas Prakoso',
                        'tanggal_lahir' => '2004-05-10', // usia 22 tahun
                        'pekerjaan_sekolah' => 'Mahasiswa UGM',
                        'masih_sekolah' => 1,
                        'belum_menikah' => 1,
                        'status_tunjangan' => 1,
                    ],
                ],
            ]);

            $pengajuan = PengajuanPensiun::firstOrFail();
            $storeRes->assertRedirect(route('pensiun.show', $pengajuan));

            // Verifikasi kolom pegawai tidak berubah saat inisiasi
            $pegawaiFresh = $pegawai->fresh() ?? $pegawai;
            $this->assertSame($originalGolongan, $pegawaiFresh->golongan);
            $this->assertSame($originalPangkat, $pegawaiFresh->pangkat);
            $this->assertSame($originalJabatan, $pegawaiFresh->jabatan);
            $this->assertTrue($pegawaiFresh->status_aktif);

            // Checklist harus memuat SURAT_KETERANGAN_KULIAH_ANAK
            $this->assertTrue($pengajuan->dokumen()->where('kode_dokumen', 'SURAT_KETERANGAN_KULIAH_ANAK')->exists());

            // 2. Unggah PDF valid ke seluruh dokumen wajib
            $pdfBytes = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF";
            foreach ($pengajuan->dokumen()->where('is_wajib', true)->get() as $doc) {
                $fakePdf = UploadedFile::fake()->createWithContent('scan_dokumen.pdf', $pdfBytes);
                $this->actingAs($ownerUser)->post(
                    route('pensiun.dokumen.upload', [$pengajuan, $doc]),
                    ['file' => $fakePdf]
                )->assertRedirect(route('pensiun.show', $pengajuan));
            }

            $sampleDoc = $pengajuan->dokumen()->where('is_wajib', true)->firstOrFail();
            $this->assertNotSame('scan_dokumen.pdf', basename((string) $sampleDoc->file_path));
            $this->assertTrue(Storage::disk('local')->exists($sampleDoc->file_path));

            // 3. Otorisasi preview dokumen privat
            $this->actingAs($ownerUser)->get(route('pensiun.dokumen.preview', [$pengajuan, $sampleDoc]))->assertStatus(200);
            $this->actingAs($operator)->get(route('pensiun.dokumen.preview', [$pengajuan, $sampleDoc]))->assertStatus(200);
            $this->actingAs($otherUser)->get(route('pensiun.dokumen.preview', [$pengajuan, $sampleDoc]))->assertStatus(403);

            // 4. Submit & Verifikasi Operator
            $this->actingAs($ownerUser)->post(route('pensiun.submit', $pengajuan))
                ->assertRedirect(route('pensiun.show', $pengajuan));
            $this->assertSame(PengajuanPensiun::STATUS_DIAJUKAN, $pengajuan->fresh()?->status_pengajuan);

            foreach ($pengajuan->dokumen()->where('is_wajib', true)->get() as $doc) {
                $this->actingAs($operator)->post(route('pensiun.dokumen.verify', [$pengajuan, $doc]), [
                    'status_verifikasi' => DokumenPensiun::STATUS_VALID,
                    'catatan_verifikator' => 'Dokumen valid',
                ])->assertRedirect(route('pensiun.review', $pengajuan));
            }
            $this->assertSame(PengajuanPensiun::STATUS_VERIFIKASI_OPERATOR, $pengajuan->fresh()?->status_pengajuan);

            // 5. Transisi lompat harus ditolak
            $workflow = app(PensiunWorkflowService::class);
            $rejectedJump = false;
            try {
                $workflow->transition($pengajuan->fresh() ?? $pengajuan, PengajuanPensiun::STATUS_DISETUJUI, $admin, 'Lompat');
            } catch (DomainException $e) {
                $rejectedJump = true;
            }
            $this->assertTrue($rejectedJump, 'Transisi status lompat harus ditolak.');

            // 6. Alur persetujuan sah sampai DISETUJUI & log audit tercatat
            $this->actingAs($operator)->post(route('pensiun.transition', $pengajuan), [
                'target_status' => PengajuanPensiun::STATUS_PERSETUJUAN_KASUBAG,
            ])->assertRedirect();

            $this->actingAs($admin)->post(route('pensiun.transition', $pengajuan), [
                'target_status' => PengajuanPensiun::STATUS_PERSETUJUAN_PIMPINAN,
            ])->assertRedirect();

            $this->actingAs($admin)->post(route('pensiun.transition', $pengajuan), [
                'target_status' => PengajuanPensiun::STATUS_DIKIRIM_PT_YOGYAKARTA,
                'nomor_surat_pengantar' => 'W13-U1/202/KP.06/XI/2026',
            ])->assertRedirect();

            $this->actingAs($admin)->post(route('pensiun.transition', $pengajuan), [
                'target_status' => PengajuanPensiun::STATUS_PROSES_MA_BKN,
                'nomor_tracking_siasn' => 'SIASN-PENS-2026-001',
            ])->assertRedirect();

            $this->actingAs($admin)->post(route('pensiun.transition', $pengajuan), [
                'target_status' => PengajuanPensiun::STATUS_DISETUJUI,
                'catatan' => 'SK Pensiun Terbit',
            ])->assertRedirect();

            $this->assertSame(PengajuanPensiun::STATUS_DISETUJUI, $pengajuan->fresh()?->status_pengajuan);
            $this->assertGreaterThanOrEqual(7, $pengajuan->logApproval()->count());

            // 7. Generator 3 PDF resmi (DPCP, Surat Pengantar, Surat Pernyataan)
            $this->actingAs($operator)->get(route('pensiun.pdf.dpcp', [$pengajuan, 'archive' => 0]))->assertStatus(200);
            $this->actingAs($operator)->get(route('pensiun.pdf.pengantar', [$pengajuan, 'archive' => 0]))->assertStatus(200);
            $this->actingAs($operator)->get(route('pensiun.pdf.pernyataan', [$pengajuan, 'archive' => 0]))->assertStatus(200);
        } finally {
            Carbon::setTestNow();
        }
    }
}
