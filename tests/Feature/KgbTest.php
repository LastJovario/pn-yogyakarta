<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\RefGajiPns;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KgbTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_ref_gaji_pp5_2024_lookup()
    {
        // Golongan III/a MKG 4 tahun: 2.963.900
        $gaji = RefGajiPns::cariGaji('III/a', 4);
        $this->assertNotNull($gaji);
        $this->assertEquals(2963900, (int) $gaji->gaji_pokok);

        // KGB (+2 tahun): Golongan III/a MKG 6 tahun: 3.057.300
        $gajiKgb = RefGajiPns::cariGaji('III/a', 6);
        $this->assertNotNull($gajiKgb);
        $this->assertEquals(3057300, (int) $gajiKgb->gaji_pokok);

        // Golongan IV/d MKG 28: 5.746.900
        $gajiIvd = RefGajiPns::cariGaji('IV/d', 28);
        $this->assertNotNull($gajiIvd);
        $this->assertEquals(5746900, (int) $gajiIvd->gaji_pokok);
    }

    public function test_login_and_access_dashboard()
    {
        $user = User::where('username', 'admin')->firstOrFail();

        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Selamat Datang di Sistem Otomatisasi Surat');
        $response->assertSee('Pengadilan Negeri Yogyakarta');
    }

    public function test_pegawai_api_detail_and_kgb_calculation()
    {
        $user = User::where('username', 'admin')->firstOrFail();
        $pegawai = Pegawai::where('nip', '199406222019031004')->firstOrFail(); // Dimas Suryo (III/a, MKG 4 th)

        $response = $this->actingAs($user)->getJson('/pegawai-api/' . $pegawai->id);
        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'kalkulasi_kgb' => [
                'mkg_baru_tahun' => 6, // 4 + 2
                'gaji_pokok_baru' => 3057300, // PP 5/2024 III/a MKG 6
            ]
        ]);
    }

    public function test_generate_pdf_kgb()
    {
        $user = User::where('username', 'admin')->firstOrFail();
        $pegawai = Pegawai::where('nip', '199406222019031004')->firstOrFail();

        $response = $this->actingAs($user)->post('/surat/kgb/pdf', [
            'pegawai_id' => $pegawai->id,
            'nomor_surat' => 'W12-U1/001/KP.04.2/IX/2026',
            'lampiran' => '-',
            'tanggal_surat' => '2026-09-11',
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
            'tembusan' => "1. Sekretaris MA-RI\n2. KPPN Yogyakarta",
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('arsip_surat', [
            'nomor_surat' => 'W12-U1/001/KP.04.2/IX/2026',
            'jenis_surat' => 'KGB',
        ]);
    }

    public function test_generate_docx_kgb()
    {
        $user = User::where('username', 'admin')->firstOrFail();
        $pegawai = Pegawai::where('nip', '199406222019031004')->firstOrFail();

        $response = $this->actingAs($user)->post('/surat/kgb/docx', [
            'pegawai_id' => $pegawai->id,
            'nomor_surat' => 'W12-U1/002/KP.04.2/IX/2026',
            'lampiran' => '-',
            'tanggal_surat' => '2026-09-11',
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
            'tembusan' => "1. Sekretaris MA-RI\n2. KPPN Yogyakarta",
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('arsip_surat', [
            'nomor_surat' => 'W12-U1/002/KP.04.2/IX/2026',
            'jenis_surat' => 'KGB',
        ]);
    }

    public function test_pegawai_crud()
    {
        $user = User::where('username', 'admin')->firstOrFail();

        // 1. Tambah Pegawai (Create)
        $storeRes = $this->actingAs($user)->post('/pegawai', [
            'nip' => '199501012020121001',
            'nama_lengkap' => 'Budi Santoso, S.Kom.',
            'jenis_kelamin' => 'L',
            'pangkat' => 'Penata Muda',
            'golongan' => 'III/a',
            'jabatan' => 'Pranata Komputer Pertama',
            'unit_kerja' => 'Sub Bagian PTIP',
            'status_pegawai' => 'PNS',
            'mkg_tahun_terakhir' => 2,
            'mkg_bulan_terakhir' => 0,
            'gaji_pokok_terakhir' => 0, // auto lookup
        ]);

        $storeRes->assertRedirect('/pegawai');
        $this->assertDatabaseHas('pegawai', [
            'nip' => '199501012020121001',
            'nama_lengkap' => 'Budi Santoso, S.Kom.',
            'gaji_pokok_terakhir' => 2873500, // III/a MKG 2
        ]);

        $created = Pegawai::where('nip', '199501012020121001')->firstOrFail();

        // 2. Edit Pegawai (Update)
        $updateRes = $this->actingAs($user)->put('/pegawai/' . $created->id, [
            'nip' => '199501012020121001',
            'nama_lengkap' => 'Budi Santoso, S.Kom., M.Cs.',
            'jenis_kelamin' => 'L',
            'pangkat' => 'Penata Muda',
            'golongan' => 'III/a',
            'jabatan' => 'Pranata Komputer Pertama',
            'unit_kerja' => 'Sub Bagian PTIP',
            'status_pegawai' => 'PNS',
            'mkg_tahun_terakhir' => 2,
            'mkg_bulan_terakhir' => 0,
            'gaji_pokok_terakhir' => 2873500,
        ]);

        $updateRes->assertRedirect('/pegawai');
        $this->assertDatabaseHas('pegawai', [
            'id' => $created->id,
            'nama_lengkap' => 'Budi Santoso, S.Kom., M.Cs.',
        ]);

        // 3. Hapus Pegawai (Delete)
        $deleteRes = $this->actingAs($user)->delete('/pegawai/' . $created->id);
        $deleteRes->assertRedirect('/pegawai');
        $this->assertDatabaseMissing('pegawai', [
            'id' => $created->id,
        ]);
    }

    public function test_surat_tugas_generation()
    {
        $user = User::where('username', 'admin')->firstOrFail();
        $pegawai = Pegawai::firstOrFail();

        $res = $this->actingAs($user)->post('/surat/tugas/pdf', [
            'nomor_surat' => 'W12-U1/050/ST/KP.01.1/IX/2026',
            'pegawai_ids' => [$pegawai->id],
            'maksud_tugas' => 'Melaksanakan studi banding operasional sistem peradilan di PN Surakarta',
            'lokasi' => 'Pengadilan Negeri Surakarta',
            'tanggal_mulai' => '2026-09-15',
            'tanggal_selesai' => '2026-09-17',
            'tanggal_surat' => '2026-09-11',
            'nama_pejabat' => 'Dr. H. Bambang Pramono, S.H., M.Hum.',
            'nip_pejabat' => '19680512 199303 1 002',
        ]);

        $res->assertStatus(200);
        $this->assertDatabaseHas('arsip_surat', [
            'nomor_surat' => 'W12-U1/050/ST/KP.01.1/IX/2026',
            'jenis_surat' => 'SURAT_TUGAS',
        ]);
    }

    public function test_surat_tugas_pdf_embeds_logo_image()
    {
        $pegawai = Pegawai::firstOrFail();

        $html = view('surat.tugas.pdf', [
            'nomor_surat' => 'W12-U1/051/ST/KP.01.1/IX/2026',
            'maksud_tugas' => 'Melaksanakan studi banding operasional sistem peradilan di PN Surakarta',
            'menimbang_a' => 'bahwa dalam rangka menindaklanjuti surat undangan kerja sama antar instansi;',
            'menimbang_b' => 'bahwa yang namanya tercantum dalam Surat Tugas ini dipandang cakap dan mampu untuk melaksanakan tugas;',
            'dasar_hukum' => 'Surat dari Kepala Dinas Pemerintahan Kota Yogyakarta Nomor 400.2/3816 Tanggal 8 September 2026;',
            'pegawai_tugas' => collect([$pegawai]),
            'tanggal_surat_raw' => '2026-09-11',
            'tanggal_surat_formatted' => '11 September 2026',
            'hari_tanggal' => 'Kamis, 10 September 2026',
            'waktu' => '13.00 s.d 15.00 WIB',
            'tempat' => "Ruang Dewi Shinta\nKantor Dinas Pemberdayaan Perempuan",
            'lokasi' => 'Yogyakarta',
            'jabatan_pejabat' => 'Ketua Pengadilan Negeri Yogyakarta',
            'nama_pejabat' => 'Dr. H. Bambang Pramono, S.H., M.Hum.',
            'nip_pejabat' => '19680512 199303 1 002',
            'tanggal_mulai_raw' => '2026-09-15',
            'tanggal_selesai_raw' => '2026-09-17',
        ])->render();

        $this->assertStringContainsString('data:image/jpeg;base64,', $html);
        $this->assertStringNotContainsString('data:image/png;base64,', $html);
    }

    public function test_surat_tugas_official_format_hybrid()
    {
        $user = User::where('username', 'admin')->firstOrFail();
        $pegawais = Pegawai::take(2)->get();

        $payload = [
            'nomor_surat' => '301/KPN.W13.U1/ST.KP7.1/IX/2026',
            'pegawai_ids' => $pegawais->pluck('id')->toArray(),
            'menimbang_a' => 'bahwa dalam rangka menindaklanjuti Surat dari Kepala Dinas Pemberdayaan Perempuan...',
            'menimbang_b' => 'bahwa yang namanya tercantum dalam Surat Tugas ini dipandang cakap...',
            'dasar_hukum' => 'Surat dari Kepala Dinas Pemberdayaan Perempuan...',
            'maksud_tugas' => 'Mewakili Ketua Pengadilan Negeri Yogyakarta untuk hadir pada acara Rapat Koordinasi...',
            'moda_pelaksanaan_tugas' => 'hybrid',
            'hari_tanggal' => 'Rabu, 30 September 2026 s.d Kamis, 1 Oktober 2026',
            'waktu' => '13.00 s.d 15.00 WIB',
            'tempat' => "Ruang Dewi Shinta\nKantor Dinas Pemberdayaan Perempuan",
            'hari_tanggal_2' => 'Rabu, 2 Oktober 2026 s.d Kamis, 3 Oktober 2026',
            'waktu_2' => '13.00 s.d 15.00 WIB',
            'tempat_2' => "Zoom Meeting\nID: 234 423 1234",
            'tanggal_surat' => '2026-09-09',
            'jabatan_pejabat' => 'Ketua',
            'nama_pejabat' => 'Syafrizal',
            'nip_pejabat' => '-',
        ];

        // Test PDF
        $pdfRes = $this->actingAs($user)->post('/surat/tugas/pdf', $payload);
        $pdfRes->assertStatus(200);

        // Test DOCX
        $docxRes = $this->actingAs($user)->post('/surat/tugas/docx', $payload);
        $docxRes->assertStatus(200);
        $this->assertDatabaseHas('arsip_surat', [
            'nomor_surat' => '301/KPN.W13.U1/ST.KP7.1/IX/2026',
            'jenis_surat' => 'SURAT_TUGAS',
        ]);
    }

    public function test_monitoring_kgb_and_pensiun_pages_and_pdf_exports()
    {
        $user = User::where('username', 'admin')->firstOrFail();

        // Test Monitoring KGB page
        $resKgb = $this->actingAs($user)->get('/monitoring/kgb');
        $resKgb->assertStatus(200);
        $resKgb->assertSee('Monitoring Kenaikan Gaji Berkala (KGB)');

        // Test Monitoring KGB PDF export
        $resKgbPdf = $this->actingAs($user)->get('/monitoring/kgb/pdf');
        $resKgbPdf->assertStatus(200);

        // Test Monitoring Pensiun page
        $resPensiun = $this->actingAs($user)->get('/monitoring/pensiun');
        $resPensiun->assertStatus(200);
        $resPensiun->assertSee('Monitoring Batas Usia Pensiun (BUP) Pegawai');
        $resPensiun->assertSee('Pasal 19 UU No. 49 Tahun 2009');

        // Test Monitoring Pensiun PDF export
        $resPensiunPdf = $this->actingAs($user)->get('/monitoring/pensiun/pdf');
        $resPensiunPdf->assertStatus(200);
    }

    public function test_pensiun_countdown_starts_three_months_before_tmt()
    {
        Carbon::setTestNow('2026-11-10');

        try {
            $user = User::where('username', 'admin')->firstOrFail();
            $pegawai = Pegawai::aktif()->firstOrFail();
            $pegawai->update([
                'tanggal_lahir' => '1972-01-15',
                'jabatan' => 'Pelaksana',
            ]);

            $response = $this->actingAs($user)->get('/monitoring/pensiun');
            $response->assertStatus(200);
            $response->assertViewHas('filteredData', function ($data) use ($pegawai) {
                $item = $data->firstWhere('pegawai.id', $pegawai->id);

                return $item
                    && $item['tmt_pensiun_formatted'] === '01-02-2030'
                    && $item['tanggal_persiapan_formatted'] === '01-11-2029'
                    && $item['sisa_masa_kerja'] === '2 Th 11 Bln'
                    && $item['status_pensiun'] === '3_tahun';
            });

            $pegawai->update(['tanggal_lahir' => '1968-11-15']);
            $response = $this->actingAs($user)->get('/monitoring/pensiun');
            $response->assertViewHas('filteredData', function ($data) use ($pegawai) {
                $item = $data->firstWhere('pegawai.id', $pegawai->id);

                return $item
                    && $item['tmt_pensiun_formatted'] === '01-12-2026'
                    && $item['sisa_masa_kerja'] === '0 Th 0 Bln'
                    && $item['status_pensiun'] === '1_tahun';
            });
        } finally {
            Carbon::setTestNow();
        }
    }
}
