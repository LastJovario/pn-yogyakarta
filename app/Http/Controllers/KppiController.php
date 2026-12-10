<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePengajuanKppiRequest;
use App\Http\Requests\UploadDokumenKppiRequest;
use App\Http\Requests\VerifyDokumenKppiRequest;
use App\Models\ArsipSurat;
use App\Models\DokumenPengajuan;
use App\Models\LogApprovalKppi;
use App\Models\Pegawai;
use App\Models\PengajuanKppi;
use App\Models\RefAturanKppi;
use App\Services\KppiRuleEngineService;
use App\Services\KppiWorkflowService;
use App\Services\SuratDocxGeneratorService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use DomainException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use PhpOffice\PhpWord\PhpWord;

class KppiController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly KppiRuleEngineService $ruleEngine,
        private readonly KppiWorkflowService $workflow,
        private readonly SuratDocxGeneratorService $docxGenerator
    ) {
    }

    /**
     * Dashboard & Daftar Pengajuan KPPI dengan filter periode TMT (12 bulan) dan kategori jabatan.
     */
    public function index(Request $request)
    {
        $user = $this->authUser();
        $query = PengajuanKppi::with(['pegawai', 'dokumen', 'submitter']);

        if (!$user->isKppiStaff()) {
            $query->where(function ($q) use ($user) {
                $q->where('submitted_by', $user->id)
                    ->orWhereHas('pegawai', fn ($pq) => $pq->where('user_id', $user->id));
            });
        }

        if ($request->filled('periode_tmt')) {
            $query->whereDate('periode_tmt_usulan', $request->string('periode_tmt')->toString());
        }

        if ($request->filled('bulan_tmt')) {
            $query->whereMonth('periode_tmt_usulan', (int) $request->input('bulan_tmt'));
        }

        if ($request->filled('tahun_tmt')) {
            $query->whereYear('periode_tmt_usulan', (int) $request->input('tahun_tmt'));
        }

        if ($request->filled('kategori_jabatan')) {
            $query->where('kategori_jabatan_snapshot', $request->string('kategori_jabatan')->toString());
        }

        if ($request->filled('status_pengajuan')) {
            $query->where('status_pengajuan', $request->string('status_pengajuan')->toString());
        }

        $pengajuanList = $query->orderByDesc('created_at')->get();

        // Ringkasan statistik
        $baseStatsQuery = PengajuanKppi::query();
        if (!$user->isKppiStaff()) {
            $baseStatsQuery->where(function ($q) use ($user) {
                $q->where('submitted_by', $user->id)
                    ->orWhereHas('pegawai', fn ($pq) => $pq->where('user_id', $user->id));
            });
        }

        $stats = [
            'total' => (clone $baseStatsQuery)->count(),
            'draft_revisi' => (clone $baseStatsQuery)->whereIn('status_pengajuan', [
                PengajuanKppi::STATUS_DRAFT,
                PengajuanKppi::STATUS_PERBAIKAN,
            ])->count(),
            'proses_internal' => (clone $baseStatsQuery)->whereIn('status_pengajuan', [
                PengajuanKppi::STATUS_DIAJUKAN,
                PengajuanKppi::STATUS_VERIFIKASI_OPERATOR,
                PengajuanKppi::STATUS_PERSETUJUAN_KASUBAG,
                PengajuanKppi::STATUS_PERSETUJUAN_PIMPINAN,
            ])->count(),
            'eksternal_selesai' => (clone $baseStatsQuery)->whereIn('status_pengajuan', [
                PengajuanKppi::STATUS_DIKIRIM_PT_YOGYAKARTA,
                PengajuanKppi::STATUS_PROSES_MA_BKN,
                PengajuanKppi::STATUS_DISETUJUI,
            ])->count(),
        ];

        $kategoriOptions = RefAturanKppi::kategoriJabatanOptions();
        $statusOptions = PengajuanKppi::statusLabels();
        $bulanOptions = $this->bulanIndoMap();

        // Evaluasi instan untuk user pegawai bila terhubung ke data pegawai
        $myPegawai = $user->pegawai;
        $myTmtPreview = $myPegawai ? $this->ruleEngine->calculateEligibleTmtPeriods($myPegawai) : null;

        return view('kppi.index', compact(
            'pengajuanList',
            'stats',
            'kategoriOptions',
            'statusOptions',
            'bulanOptions',
            'myPegawai',
            'myTmtPreview'
        ));
    }

    /**
     * Form Pengajuan KPPI Baru + Interactive Eligibility Checker.
     */
    public function create(Request $request)
    {
        $user = $this->authUser();

        if ($user->isKppiStaff()) {
            $pegawaiList = Pegawai::aktif()->orderBy('nama_lengkap')->get();
        } else {
            $pegawaiList = Pegawai::where('user_id', $user->id)->get();
        }

        $selectedPegawai = null;
        if ($request->filled('pegawai_id')) {
            $selectedPegawai = $pegawaiList->firstWhere('id', (int) $request->input('pegawai_id'));
        } elseif (!$user->isKppiStaff()) {
            $selectedPegawai = $pegawaiList->first();
        }

        $jenjangOptions = RefAturanKppi::jenjangOptions();
        $pembiayaanOptions = RefAturanKppi::pembiayaanOptions();
        $skpOptions = KppiRuleEngineService::SKP_OPTIONS;
        $aturanAktif = RefAturanKppi::aktif()->orderBy('urutan_jenjang')->orderBy('kategori_jabatan')->get();

        return view('kppi.create', compact(
            'pegawaiList',
            'selectedPegawai',
            'jenjangOptions',
            'pembiayaanOptions',
            'skpOptions',
            'aturanAktif'
        ));
    }

    /**
     * Endpoint AJAX Eligibility Checker (memakai KppiRuleEngineService).
     */
    public function checkEligibility(Request $request)
    {
        $validated = $request->validate([
            'pegawai_id' => ['required', 'integer', 'exists:pegawai,id'],
            'jenjang_ijazah_baru' => ['required', Rule::in(array_keys(RefAturanKppi::jenjangOptions()))],
            'jenis_pembiayaan' => ['required', Rule::in(array_keys(RefAturanKppi::pembiayaanOptions()))],
            'nilai_skp_tahun_1' => ['nullable', Rule::in(KppiRuleEngineService::SKP_OPTIONS)],
            'nilai_skp_tahun_2' => ['nullable', Rule::in(KppiRuleEngineService::SKP_OPTIONS)],
            'pak_memenuhi' => ['nullable', 'boolean'],
            'periode_tmt_usulan' => ['nullable', 'date'],
        ]);

        $pegawai = Pegawai::findOrFail($validated['pegawai_id']);
        $user = $this->authUser();

        if (!$user->isKppiStaff() && (int) $pegawai->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak berhak memeriksa kelayakan pegawai lain.');
        }

        $result = $this->ruleEngine->evaluate($pegawai, [
            'jenjang_ijazah_baru' => $validated['jenjang_ijazah_baru'],
            'jenis_pembiayaan' => $validated['jenis_pembiayaan'],
            'nilai_skp_tahun_1' => $validated['nilai_skp_tahun_1'] ?? $pegawai->nilai_skp_tahun_1,
            'nilai_skp_tahun_2' => $validated['nilai_skp_tahun_2'] ?? $pegawai->nilai_skp_tahun_2,
            'pak_memenuhi' => $request->boolean('pak_memenuhi'),
            'periode_tmt_usulan' => $validated['periode_tmt_usulan'] ?? null,
        ]);

        return response()->json([
            'status' => 'success',
            'data' => $result,
        ]);
    }

    /**
     * Simpan pengajuan KPPI baru beserta checklist dokumen dinamis.
     */
    public function store(StorePengajuanKppiRequest $request)
    {
        $validated = $request->validated();
        $pegawai = Pegawai::findOrFail($validated['pegawai_id']);
        $evaluation = $request->evaluationResult ?? $this->ruleEngine->evaluate($pegawai, $validated);

        $user = $this->authUser();

        $pengajuan = DB::transaction(function () use ($validated, $pegawai, $evaluation, $user) {
            $pengajuan = PengajuanKppi::create([
                'nomor_registrasi' => $this->workflow->generateNomorRegistrasi(),
                'pegawai_id' => $pegawai->id,
                'submitted_by' => $user->id,
                'kategori_jabatan_snapshot' => $pegawai->kategori_jabatan_efektif,
                'golongan_asal' => $pegawai->golongan,
                'golongan_tujuan' => $evaluation['target_golongan'],
                'jenjang_ijazah_baru' => $validated['jenjang_ijazah_baru'],
                'nama_perguruan_tinggi' => $validated['nama_perguruan_tinggi'],
                'program_studi' => $validated['program_studi'],
                'akreditasi_prodi' => $validated['akreditasi_prodi'],
                'nomor_ijazah' => $validated['nomor_ijazah'],
                'tanggal_ijazah' => $validated['tanggal_ijazah'],
                'jenis_pembiayaan' => $validated['jenis_pembiayaan'],
                'nilai_skp_tahun_1' => $validated['nilai_skp_tahun_1'],
                'nilai_skp_tahun_2' => $validated['nilai_skp_tahun_2'],
                'pak_memenuhi' => (bool) ($validated['pak_memenuhi'] ?? false),
                'uraian_tugas_ringkas' => $validated['uraian_tugas_ringkas'] ?? null,
                'periode_tmt_usulan' => $validated['periode_tmt_usulan'],
                'wajib_upkp' => (bool) $evaluation['wajib_upkp'],
                'status_pengajuan' => PengajuanKppi::STATUS_DRAFT,
                'dasar_hukum_evaluasi' => $evaluation['dasar_hukum'],
                'ringkasan_evaluasi' => [
                    'warnings' => $evaluation['warnings'],
                    'tmt_reason' => $evaluation['tmt_reason'],
                    'wajib_pak' => $evaluation['wajib_pak'],
                    'wajib_uraian_tugas' => $evaluation['wajib_uraian_tugas'],
                ],
            ]);

            foreach ($evaluation['checklist_dokumen'] as $item) {
                DokumenPengajuan::create([
                    'pengajuan_id' => $pengajuan->id,
                    'kode_dokumen' => $item['kode_dokumen'],
                    'nama_dokumen' => $item['nama_dokumen'],
                    'keterangan_dokumen' => $item['keterangan_dokumen'] ?? null,
                    'is_wajib' => (bool) $item['is_wajib'],
                    'status_verifikasi' => DokumenPengajuan::STATUS_BELUM_UNGGAH,
                ]);
            }

            LogApprovalKppi::create([
                'pengajuan_id' => $pengajuan->id,
                'actor_id' => $user->id,
                'role_aktor' => $user->role ?? 'user',
                'status_sebelumnya' => null,
                'status_sesudah' => PengajuanKppi::STATUS_DRAFT,
                'catatan' => 'Pengajuan KPPI dibuat dan lulus pemeriksaan kelayakan awal.',
            ]);

            return $pengajuan;
        });

        return redirect()->route('kppi.show', $pengajuan)
            ->with('success', "Pengajuan KPPI {$pengajuan->nomor_registrasi} berhasil dibuat. Silakan unggah seluruh berkas PDF wajib.");
    }

    /**
     * Detail pengajuan KPPI, checklist dokumen dinamis, timeline approval, dan aksi.
     */
    public function show(PengajuanKppi $pengajuan)
    {
        $this->authorize('view', $pengajuan);

        $pengajuan->load(['pegawai', 'submitter', 'dokumen.verifikator', 'logApproval.actor']);

        $allowedNext = $this->workflow->allowedNextStatuses($pengajuan->status_pengajuan);
        $statusLabels = PengajuanKppi::statusLabels();
        $targetPangkat = $this->ruleEngine->getPangkatByGolongan($pengajuan->golongan_tujuan);

        return view('kppi.show', compact('pengajuan', 'allowedNext', 'statusLabels', 'targetPangkat'));
    }

    /**
     * Unggah / unggah ulang dokumen PDF ke storage/app/private/kppi.
     */
    public function uploadDocument(
        UploadDokumenKppiRequest $request,
        PengajuanKppi $pengajuan,
        DokumenPengajuan $dokumen
    ) {
        $this->authorize('uploadDocument', $pengajuan);

        if ((int) $dokumen->pengajuan_id !== (int) $pengajuan->id) {
            abort(404);
        }

        $file = $request->file('file');
        if (!$file instanceof UploadedFile) {
            return back()->with('error', 'Berkas PDF tidak valid.');
        }

        // Verifikasi signature magic bytes PDF (%PDF-) untuk keamanan ekstra
        $handle = fopen($file->getRealPath(), 'rb');
        $header = $handle ? fread($handle, 5) : '';
        if ($handle) {
            fclose($handle);
        }

        if ($header !== '%PDF-') {
            return back()->with('error', 'Berkas yang diunggah bukan dokumen PDF yang valid.');
        }

        // Simpan di disk 'local' (root = storage/app/private) dengan nama acak UUID
        $safeFileName = Str::uuid()->toString() . '.pdf';
        $relativeDir = 'kppi/' . $pengajuan->id;
        $storedPath = Storage::disk('local')->putFileAs($relativeDir, $file, $safeFileName);

        if (!$storedPath) {
            return back()->with('error', 'Gagal menyimpan berkas PDF ke penyimpanan privat server.');
        }

        // Hapus berkas lama bila sebelumnya sudah ada
        if ($dokumen->file_path && Storage::disk('local')->exists($dokumen->file_path)) {
            Storage::disk('local')->delete($dokumen->file_path);
        }

        $dokumen->update([
            'file_path' => $storedPath,
            'original_filename' => Str::limit(basename($file->getClientOriginalName()), 240, ''),
            'mime_type' => $file->getMimeType() ?: 'application/pdf',
            'file_size' => $file->getSize(),
            'status_verifikasi' => DokumenPengajuan::STATUS_MENUNGGU_VERIFIKASI,
            'catatan_verifikator' => null,
            'verified_by' => null,
            'verified_at' => null,
        ]);

        return redirect()->route('kppi.show', $pengajuan)
            ->with('success', "Dokumen '{$dokumen->nama_dokumen}' berhasil diunggah.");
    }

    /**
     * Preview PDF inline dengan otorisasi ketat (dari storage/app/private/kppi).
     */
    public function previewDocument(PengajuanKppi $pengajuan, DokumenPengajuan $dokumen)
    {
        $this->authorize('previewDocument', $pengajuan);

        if ((int) $dokumen->pengajuan_id !== (int) $pengajuan->id) {
            abort(404);
        }

        if (!$dokumen->file_path || !Storage::disk('local')->exists($dokumen->file_path)) {
            abort(404, 'Berkas PDF tidak ditemukan di penyimpanan privat.');
        }

        $fullPath = Storage::disk('local')->path($dokumen->file_path);

        return response()->file($fullPath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $dokumen->kode_dokumen . '.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Download PDF dengan otorisasi ketat.
     */
    public function downloadDocument(PengajuanKppi $pengajuan, DokumenPengajuan $dokumen)
    {
        $this->authorize('previewDocument', $pengajuan);

        if ((int) $dokumen->pengajuan_id !== (int) $pengajuan->id) {
            abort(404);
        }

        if (!$dokumen->file_path || !Storage::disk('local')->exists($dokumen->file_path)) {
            return back()->with('error', 'Berkas PDF tidak ditemukan.');
        }

        $downloadName = $pengajuan->nomor_registrasi . '_' . $dokumen->kode_dokumen . '.pdf';

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk->download($dokumen->file_path, $downloadName, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Ajukan berkas KPPI (DRAFT / PERBAIKAN -> DIAJUKAN).
     */
    public function submit(Request $request, PengajuanKppi $pengajuan)
    {
        $this->authorize('submit', $pengajuan);

        try {
            $this->workflow->transition(
                $pengajuan,
                PengajuanKppi::STATUS_DIAJUKAN,
                $this->authUser(),
                $request->input('catatan') ?: 'Berkas diajukan untuk verifikasi Operator Kepegawaian.'
            );

            return redirect()->route('kppi.show', $pengajuan)
                ->with('success', "Pengajuan {$pengajuan->nomor_registrasi} berhasil diajukan ke Operator Kepegawaian.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Halaman Split-Screen Review Operator Kepegawaian (panel kiri: checklist + aksi, panel kanan: preview PDF).
     */
    public function review(PengajuanKppi $pengajuan)
    {
        $this->authorize('verify', $pengajuan);

        $pengajuan->load(['pegawai', 'dokumen.verifikator', 'logApproval.actor']);

        $firstUploadedDoc = $pengajuan->dokumen->first(fn (DokumenPengajuan $d) => !empty($d->file_path));

        return view('kppi.review', compact('pengajuan', 'firstUploadedDoc'));
    }

    /**
     * Verifikasi satu dokumen (VALID / REVISI + catatan).
     */
    public function verifyDocument(
        VerifyDokumenKppiRequest $request,
        PengajuanKppi $pengajuan,
        DokumenPengajuan $dokumen
    ) {
        $this->authorize('verify', $pengajuan);

        if ((int) $dokumen->pengajuan_id !== (int) $pengajuan->id) {
            abort(404);
        }

        try {
            $this->workflow->verifyDocument(
                $dokumen,
                $request->input('status_verifikasi'),
                $this->authUser(),
                $request->input('catatan_verifikator')
            );

            return redirect()->route('kppi.review', $pengajuan)
                ->with('success', "Status dokumen '{$dokumen->nama_dokumen}' diperbarui menjadi {$request->input('status_verifikasi')}.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Antrean Persetujuan Berjenjang (Kasubag, Pimpinan PN) & Pelacakan Eksternal (PT Yogyakarta, MA, SIASN BKN).
     */
    public function approvalQueue(Request $request)
    {
        if (!$this->authUser()->isKppiStaff()) {
            abort(403, 'Halaman antrean persetujuan hanya dapat diakses oleh staf/pejabat kepegawaian.');
        }

        $tab = $request->get('tab', 'verifikasi');

        $all = PengajuanKppi::with(['pegawai', 'dokumen', 'logApproval.actor'])
            ->orderByDesc('updated_at')
            ->get();

        $groups = [
            'verifikasi' => $all->whereIn('status_pengajuan', [
                PengajuanKppi::STATUS_DIAJUKAN,
                PengajuanKppi::STATUS_VERIFIKASI_OPERATOR,
            ]),
            'kasubag' => $all->where('status_pengajuan', PengajuanKppi::STATUS_PERSETUJUAN_KASUBAG),
            'pimpinan' => $all->where('status_pengajuan', PengajuanKppi::STATUS_PERSETUJUAN_PIMPINAN),
            'eksternal' => $all->whereIn('status_pengajuan', [
                PengajuanKppi::STATUS_DIKIRIM_PT_YOGYAKARTA,
                PengajuanKppi::STATUS_PROSES_MA_BKN,
                PengajuanKppi::STATUS_DISETUJUI,
            ]),
        ];

        return view('kppi.approval', compact('groups', 'tab'));
    }

    /**
     * Transisi status berjenjang dan pembaruan tracking eksternal.
     */
    public function transition(Request $request, PengajuanKppi $pengajuan)
    {
        $validated = $request->validate([
            'target_status' => ['required', Rule::in(array_keys(PengajuanKppi::statusLabels()))],
            'catatan' => [
                Rule::requiredIf(fn () => in_array($request->input('target_status'), [
                    PengajuanKppi::STATUS_PERBAIKAN,
                    PengajuanKppi::STATUS_DITOLAK,
                ], true)),
                'nullable',
                'string',
                'max:1500',
            ],
            'nomor_surat_pengantar' => ['nullable', 'string', 'max:100'],
            'tanggal_kirim_pt' => ['nullable', 'date'],
            'nomor_tracking_siasn' => ['nullable', 'string', 'max:100'],
        ], [
            'catatan.required' => 'Catatan wajib diisi apabila mengembalikan untuk perbaikan atau menolak pengajuan.',
        ]);

        $target = $validated['target_status'];
        $this->authorizeTransition($pengajuan, $target);

        $extra = [];
        if (!empty($validated['nomor_surat_pengantar'])) {
            $extra['nomor_surat_pengantar'] = $validated['nomor_surat_pengantar'];
        }
        if (!empty($validated['tanggal_kirim_pt'])) {
            $extra['tanggal_kirim_pt'] = $validated['tanggal_kirim_pt'];
        } elseif ($target === PengajuanKppi::STATUS_DIKIRIM_PT_YOGYAKARTA && !$pengajuan->tanggal_kirim_pt) {
            $extra['tanggal_kirim_pt'] = now()->format('Y-m-d');
        }
        if (!empty($validated['nomor_tracking_siasn'])) {
            $extra['nomor_tracking_siasn'] = $validated['nomor_tracking_siasn'];
        }

        try {
            $this->workflow->transition(
                $pengajuan,
                $target,
                $this->authUser(),
                $validated['catatan'] ?? null,
                $extra
            );

            $label = PengajuanKppi::statusLabels()[$target] ?? $target;

            return back()->with('success', "Status pengajuan {$pengajuan->nomor_registrasi} berhasil diperbarui ke '{$label}'.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Generator PDF 1: Surat Pengantar Usul KPPI ke Ketua Pengadilan Tinggi Yogyakarta.
     */
    public function generateSuratPengantarPdf(Request $request, PengajuanKppi $pengajuan)
    {
        $this->authorize('generatePdf', $pengajuan);

        [$data, $nomorSurat, $tanggalSurat] = $this->prepareSuratPengantarData($request, $pengajuan);

        $pdf = Pdf::loadView('kppi.pdf.surat_pengantar', $data)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'times',
            ]);

        $fileName = 'Surat_Pengantar_KPPI_' . (preg_replace('/[^A-Za-z0-9]/', '_', (string) $pengajuan->pegawai->nip) ?? 'tanpa_nip') . '_' . date('Ymd_His') . '.pdf';

        // Simpan ke arsip sesuai pola proyek existing bila user meminta simpan arsip (default: ya saat download)
        if ($request->boolean('archive', true)) {
            $relativeFolder = 'surat_kppi';
            $fullFolderPath = storage_path('app/public/' . $relativeFolder);
            if (!file_exists($fullFolderPath)) {
                mkdir($fullFolderPath, 0755, true);
            }
            $pdfFilePath = $relativeFolder . '/' . $fileName;
            $pdf->save(storage_path('app/public/' . $pdfFilePath));

            ArsipSurat::create([
                'nomor_surat' => $nomorSurat,
                'jenis_surat' => 'KENAIKAN_PANGKAT',
                'perihal' => 'Surat Pengantar Usul KPPI a.n. ' . $pengajuan->pegawai->nama_lengkap . ' (' . $pengajuan->nomor_registrasi . ')',
                'pegawai_id' => $pengajuan->pegawai_id,
                'nama_pegawai_terkait' => $pengajuan->pegawai->nama_lengkap,
                'tanggal_surat' => $tanggalSurat->format('Y-m-d'),
                'file_path_pdf' => $pdfFilePath,
                'metadata' => [
                    'pengajuan_kppi_id' => $pengajuan->id,
                    'nomor_registrasi' => $pengajuan->nomor_registrasi,
                    'dokumen_jenis' => 'SURAT_PENGANTAR_KPPI',
                    'golongan_asal' => $pengajuan->golongan_asal,
                    'golongan_tujuan' => $pengajuan->golongan_tujuan,
                    'periode_tmt_usulan' => $pengajuan->periode_tmt_usulan?->format('Y-m-d'),
                ],
                'user_id' => Auth::id(),
            ]);
        }

        if ($request->input('action') === 'download') {
            return $pdf->download($fileName);
        }

        return $pdf->stream($fileName);
    }

    /**
     * Generator DOCX 1: Surat Pengantar Usul KPPI ke Ketua Pengadilan Tinggi Yogyakarta.
     */
    public function generateSuratPengantarDocx(Request $request, PengajuanKppi $pengajuan)
    {
        $this->authorize('generatePdf', $pengajuan);

        [$data, $nomorSurat, $tanggalSurat] = $this->prepareSuratPengantarData($request, $pengajuan);

        $phpWord = $this->docxGenerator->buildKppiSuratPengantar($data);
        $nipSlug = preg_replace('/[^A-Za-z0-9]/', '_', (string) ($pengajuan->pegawai?->nip ?: 'tanpa_nip')) ?? 'tanpa_nip';
        $fileName = 'Surat_Pengantar_KPPI_' . $nipSlug . '_' . date('Ymd_His') . '.docx';

        if ($request->boolean('archive', true)) {
            $docxPath = $this->archiveKppiDocx(
                $phpWord,
                $fileName,
                $pengajuan,
                $nomorSurat,
                'SURAT_PENGANTAR_KPPI',
                'Surat Pengantar Usul KPPI a.n. ' . $pengajuan->pegawai->nama_lengkap . ' (' . $pengajuan->nomor_registrasi . ')',
                $tanggalSurat,
                [
                    'golongan_asal' => $pengajuan->golongan_asal,
                    'golongan_tujuan' => $pengajuan->golongan_tujuan,
                    'periode_tmt_usulan' => $pengajuan->periode_tmt_usulan?->format('Y-m-d'),
                ]
            );

            return response()->download(storage_path('app/public/' . $docxPath), $fileName, [
                'Content-Type' => SuratDocxGeneratorService::DOCX_MIME_TYPE,
            ]);
        }

        return $this->docxGenerator->downloadTemporary($phpWord, $fileName);
    }

    /**
     * Generator PDF 2: Surat Keterangan Uraian Tugas.
     */
    public function generateUraianTugasPdf(Request $request, PengajuanKppi $pengajuan)
    {
        $this->authorize('generatePdf', $pengajuan);

        [$data, $nomorSurat, $tanggalSurat] = $this->prepareUraianTugasData($request, $pengajuan);

        $pdf = Pdf::loadView('kppi.pdf.uraian_tugas', $data)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'times',
            ]);

        $fileName = 'Surat_Uraian_Tugas_KPPI_' . (preg_replace('/[^A-Za-z0-9]/', '_', (string) $pengajuan->pegawai->nip) ?? 'tanpa_nip') . '_' . date('Ymd_His') . '.pdf';

        if ($request->boolean('archive', true)) {
            $relativeFolder = 'surat_kppi';
            $fullFolderPath = storage_path('app/public/' . $relativeFolder);
            if (!file_exists($fullFolderPath)) {
                mkdir($fullFolderPath, 0755, true);
            }
            $pdfFilePath = $relativeFolder . '/' . $fileName;
            $pdf->save(storage_path('app/public/' . $pdfFilePath));

            ArsipSurat::create([
                'nomor_surat' => $nomorSurat,
                'jenis_surat' => 'KENAIKAN_PANGKAT',
                'perihal' => 'Surat Keterangan Uraian Tugas KPPI a.n. ' . $pengajuan->pegawai->nama_lengkap . ' (' . $pengajuan->nomor_registrasi . ')',
                'pegawai_id' => $pengajuan->pegawai_id,
                'nama_pegawai_terkait' => $pengajuan->pegawai->nama_lengkap,
                'tanggal_surat' => $tanggalSurat->format('Y-m-d'),
                'file_path_pdf' => $pdfFilePath,
                'metadata' => [
                    'pengajuan_kppi_id' => $pengajuan->id,
                    'nomor_registrasi' => $pengajuan->nomor_registrasi,
                    'dokumen_jenis' => 'SURAT_URAIAN_TUGAS_KPPI',
                ],
                'user_id' => Auth::id(),
            ]);
        }

        if ($request->input('action') === 'download') {
            return $pdf->download($fileName);
        }

        return $pdf->stream($fileName);
    }

    /**
     * Generator DOCX 2: Surat Keterangan Uraian Tugas.
     */
    public function generateUraianTugasDocx(Request $request, PengajuanKppi $pengajuan)
    {
        $this->authorize('generatePdf', $pengajuan);

        [$data, $nomorSurat, $tanggalSurat] = $this->prepareUraianTugasData($request, $pengajuan);

        $phpWord = $this->docxGenerator->buildKppiUraianTugas($data);
        $nipSlug = preg_replace('/[^A-Za-z0-9]/', '_', (string) ($pengajuan->pegawai?->nip ?: 'tanpa_nip')) ?? 'tanpa_nip';
        $fileName = 'Surat_Uraian_Tugas_KPPI_' . $nipSlug . '_' . date('Ymd_His') . '.docx';

        if ($request->boolean('archive', true)) {
            $docxPath = $this->archiveKppiDocx(
                $phpWord,
                $fileName,
                $pengajuan,
                $nomorSurat,
                'SURAT_URAIAN_TUGAS_KPPI',
                'Surat Keterangan Uraian Tugas KPPI a.n. ' . $pengajuan->pegawai->nama_lengkap . ' (' . $pengajuan->nomor_registrasi . ')',
                $tanggalSurat
            );

            return response()->download(storage_path('app/public/' . $docxPath), $fileName, [
                'Content-Type' => SuratDocxGeneratorService::DOCX_MIME_TYPE,
            ]);
        }

        return $this->docxGenerator->downloadTemporary($phpWord, $fileName);
    }

    /**
     * Ekspor Laporan Monitoring KPPI ke PDF.
     */
    public function exportMonitoringPdf(Request $request)
    {
        if (!$this->authUser()->isKppiStaff()) {
            abort(403, 'Ekspor laporan monitoring KPPI hanya untuk staf/admin kepegawaian.');
        }

        $dataList = $this->queryMonitoringData($request);

        $pdf = Pdf::loadView('kppi.pdf.monitoring_laporan', [
            'dataList' => $dataList,
            'tglCetak' => $this->formatTanggalIndo(Carbon::today()),
            'filters' => $request->only(['bulan_tmt', 'tahun_tmt', 'kategori_jabatan', 'status_pengajuan']),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('Laporan_Monitoring_KPPI_' . date('Ymd') . '.pdf');
    }

    /**
     * Ekspor Laporan Monitoring KPPI ke DOCX (Word).
     */
    public function exportMonitoringDocx(Request $request)
    {
        if (!$this->authUser()->isKppiStaff()) {
            abort(403, 'Ekspor laporan monitoring KPPI hanya untuk staf/admin kepegawaian.');
        }

        $dataList = $this->queryMonitoringData($request);
        $phpWord = $this->docxGenerator->buildKppiMonitoringLaporan([
            'dataList' => $dataList,
            'tglCetak' => $this->formatTanggalIndo(Carbon::today()),
            'filters' => $request->only(['bulan_tmt', 'tahun_tmt', 'kategori_jabatan', 'status_pengajuan']),
        ]);

        return $this->docxGenerator->downloadTemporary($phpWord, 'Laporan_Monitoring_KPPI_' . date('Ymd') . '.docx');
    }

    private function prepareSuratPengantarData(Request $request, PengajuanKppi $pengajuan): array
    {
        $pengajuan->load(['pegawai', 'dokumen']);

        $ketua = Pegawai::where('jabatan', 'like', '%Ketua Pengadilan%')->first();
        $romawiBulan = $this->getRomawi((int) date('n'));
        $tahun = date('Y');
        $nomorSurat = $request->input('nomor_surat')
            ?: ($pengajuan->nomor_surat_pengantar ?: "W13-U1/     /KP.04.1/{$romawiBulan}/{$tahun}");

        $tanggalSurat = Carbon::today();
        $targetPangkat = $this->ruleEngine->getPangkatByGolongan($pengajuan->golongan_tujuan);

        $data = [
            'pengajuan' => $pengajuan,
            'pegawai' => $pengajuan->pegawai,
            'nomor_surat' => $nomorSurat,
            'tanggal_surat_formatted' => $this->formatTanggalIndo($tanggalSurat),
            'periode_tmt_formatted' => $pengajuan->periode_tmt_usulan ? $this->formatTanggalIndo(Carbon::parse($pengajuan->periode_tmt_usulan)) : '-',
            'target_pangkat' => $targetPangkat,
            'nama_pejabat' => $ketua->nama_lengkap ?? 'Ketua Pengadilan Negeri Yogyakarta',
            'nip_pejabat' => $ketua ? $ketua->nip_formatted : '-',
            'jabatan_pejabat' => $ketua->jabatan ?? 'Ketua Pengadilan Negeri Yogyakarta',
        ];

        return [$data, $nomorSurat, $tanggalSurat];
    }

    private function prepareUraianTugasData(Request $request, PengajuanKppi $pengajuan): array
    {
        $pengajuan->load(['pegawai']);

        $ketua = Pegawai::where('jabatan', 'like', '%Ketua Pengadilan%')->first();
        $romawiBulan = $this->getRomawi((int) date('n'));
        $tahun = date('Y');
        $nomorSurat = $request->input('nomor_surat') ?: "W13-U1/     /KP.04.1/{$romawiBulan}/{$tahun}";
        $tanggalSurat = Carbon::today();

        $uraianList = collect(preg_split('/\r\n|\r|\n/', (string) $pengajuan->uraian_tugas_ringkas))
            ->map(fn ($line) => trim((string) preg_replace('/^[0-9]+[\.\)]\s*/', '', (string) $line)))
            ->filter()
            ->values();

        if ($uraianList->isEmpty()) {
            $uraianList = collect([
                'Melaksanakan tugas pokok dan fungsi sesuai jabatan ' . $pengajuan->pegawai->jabatan . ' pada ' . $pengajuan->pegawai->unit_kerja . ' Pengadilan Negeri Yogyakarta.',
                'Menerapkan kompetensi keilmuan bidang ' . $pengajuan->program_studi . ' (' . $pengajuan->jenjang_label . ') untuk mendukung peningkatan kinerja pelayanan peradilan.',
                'Melaksanakan tugas kedinasan lain yang diberikan oleh pimpinan Pengadilan Negeri Yogyakarta sesuai peraturan perundang-undangan.',
            ]);
        }

        $data = [
            'pengajuan' => $pengajuan,
            'pegawai' => $pengajuan->pegawai,
            'nomor_surat' => $nomorSurat,
            'tanggal_surat_formatted' => $this->formatTanggalIndo($tanggalSurat),
            'tanggal_ijazah_formatted' => $pengajuan->tanggal_ijazah ? $this->formatTanggalIndo(Carbon::parse($pengajuan->tanggal_ijazah)) : '-',
            'uraian_list' => $uraianList,
            'nama_pejabat' => $ketua->nama_lengkap ?? 'Ketua Pengadilan Negeri Yogyakarta',
            'nip_pejabat' => $ketua ? $ketua->nip_formatted : '-',
            'pangkat_pejabat' => $ketua ? "{$ketua->pangkat} ({$ketua->golongan})" : '-',
            'jabatan_pejabat' => $ketua->jabatan ?? 'Ketua Pengadilan Negeri Yogyakarta',
        ];

        return [$data, $nomorSurat, $tanggalSurat];
    }

    private function queryMonitoringData(Request $request)
    {
        $query = PengajuanKppi::with(['pegawai']);

        if ($request->filled('bulan_tmt')) {
            $query->whereMonth('periode_tmt_usulan', (int) $request->input('bulan_tmt'));
        }
        if ($request->filled('tahun_tmt')) {
            $query->whereYear('periode_tmt_usulan', (int) $request->input('tahun_tmt'));
        }
        if ($request->filled('kategori_jabatan')) {
            $query->where('kategori_jabatan_snapshot', $request->string('kategori_jabatan')->toString());
        }
        if ($request->filled('status_pengajuan')) {
            $query->where('status_pengajuan', $request->string('status_pengajuan')->toString());
        }

        return $query->orderBy('periode_tmt_usulan')->orderBy('nomor_registrasi')->get();
    }

    private function archiveKppiDocx(
        PhpWord $phpWord,
        string $fileName,
        PengajuanKppi $pengajuan,
        string $nomorSurat,
        string $docType,
        string $perihal,
        Carbon $tanggalSurat,
        array $extraMetadata = []
    ): string {
        $relativeFolder = 'surat_kppi';
        $docxFilePath = $relativeFolder . '/' . $fileName;
        $this->docxGenerator->saveToPath($phpWord, storage_path('app/public/' . $docxFilePath));

        $existingArsip = ArsipSurat::where('jenis_surat', 'KENAIKAN_PANGKAT')
            ->where('pegawai_id', $pengajuan->pegawai_id)
            ->orderByDesc('id')
            ->get()
            ->first(function (ArsipSurat $arsip) use ($pengajuan, $docType): bool {
                $meta = is_array($arsip->metadata) ? $arsip->metadata : [];

                return (int) ($meta['pengajuan_kppi_id'] ?? 0) === (int) $pengajuan->id
                    && ($meta['dokumen_jenis'] ?? '') === $docType;
            });

        if ($existingArsip) {
            $existingArsip->update([
                'file_path_docx' => $docxFilePath,
            ]);
        } else {
            ArsipSurat::create([
                'nomor_surat' => $nomorSurat,
                'jenis_surat' => 'KENAIKAN_PANGKAT',
                'perihal' => $perihal,
                'pegawai_id' => $pengajuan->pegawai_id,
                'nama_pegawai_terkait' => $pengajuan->pegawai->nama_lengkap,
                'tanggal_surat' => $tanggalSurat->format('Y-m-d'),
                'file_path_docx' => $docxFilePath,
                'metadata' => array_merge([
                    'pengajuan_kppi_id' => $pengajuan->id,
                    'nomor_registrasi' => $pengajuan->nomor_registrasi,
                    'dokumen_jenis' => $docType,
                ], $extraMetadata),
                'user_id' => Auth::id(),
            ]);
        }

        return $docxFilePath;
    }

    /**
     * Ekspor Laporan Monitoring KPPI ke CSV (kompatibel Excel tanpa package tambahan).
     */
    public function exportMonitoringCsv(Request $request)
    {
        if (!$this->authUser()->isKppiStaff()) {
            abort(403, 'Ekspor laporan monitoring KPPI hanya untuk staf/admin kepegawaian.');
        }

        $query = PengajuanKppi::with(['pegawai']);

        if ($request->filled('bulan_tmt')) {
            $query->whereMonth('periode_tmt_usulan', (int) $request->input('bulan_tmt'));
        }
        if ($request->filled('tahun_tmt')) {
            $query->whereYear('periode_tmt_usulan', (int) $request->input('tahun_tmt'));
        }
        if ($request->filled('kategori_jabatan')) {
            $query->where('kategori_jabatan_snapshot', $request->string('kategori_jabatan')->toString());
        }
        if ($request->filled('status_pengajuan')) {
            $query->where('status_pengajuan', $request->string('status_pengajuan')->toString());
        }

        $rows = $query->orderBy('periode_tmt_usulan')->orderBy('nomor_registrasi')->get();
        $fileName = 'Laporan_Monitoring_KPPI_' . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            // UTF-8 BOM agar Excel Windows membaca karakter dengan benar
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Nomor Registrasi',
                'NIP',
                'Nama Pegawai',
                'Kategori Jabatan',
                'Jabatan',
                'Unit Kerja',
                'Golongan Asal',
                'Golongan Tujuan',
                'Jenjang Ijazah Baru',
                'Perguruan Tinggi',
                'Program Studi',
                'Pembiayaan',
                'Wajib UPKP',
                'Periode TMT Usulan',
                'Status Pengajuan',
                'No. Surat Pengantar',
                'No. Tracking SIASN',
            ]);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->nomor_registrasi,
                    "'" . ($row->pegawai->nip ?? '-'),
                    $row->pegawai->nama_lengkap ?? '-',
                    $row->kategori_jabatan_snapshot,
                    $row->pegawai->jabatan ?? '-',
                    $row->pegawai->unit_kerja ?? '-',
                    $row->golongan_asal,
                    $row->golongan_tujuan,
                    $row->jenjang_label,
                    $row->nama_perguruan_tinggi,
                    $row->program_studi,
                    $row->pembiayaan_label,
                    $row->wajib_upkp ? 'Ya' : 'Tidak',
                    $row->periode_tmt_usulan?->format('Y-m-d'),
                    $row->status_label,
                    $row->nomor_surat_pengantar ?? '-',
                    $row->nomor_tracking_siasn ?? '-',
                ]);
            }

            fclose($out);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function authorizeTransition(PengajuanKppi $pengajuan, string $targetStatus): void
    {
        match ($targetStatus) {
            PengajuanKppi::STATUS_DIAJUKAN => $this->authorize('submit', $pengajuan),
            PengajuanKppi::STATUS_VERIFIKASI_OPERATOR,
            PengajuanKppi::STATUS_PERSETUJUAN_KASUBAG => $this->authorize('verify', $pengajuan),
            PengajuanKppi::STATUS_PERSETUJUAN_PIMPINAN => $this->authorize('approveKasubag', $pengajuan),
            PengajuanKppi::STATUS_DIKIRIM_PT_YOGYAKARTA => $this->authorize('approvePimpinan', $pengajuan),
            PengajuanKppi::STATUS_PROSES_MA_BKN,
            PengajuanKppi::STATUS_DISETUJUI => $this->authorize('trackExternal', $pengajuan),
            PengajuanKppi::STATUS_PERBAIKAN,
            PengajuanKppi::STATUS_DITOLAK => $this->authorizeAnyStaff(),
            default => abort(403, 'Aksi transisi tidak diizinkan.'),
        };
    }

    private function authorizeAnyStaff(): void
    {
        if (!$this->authUser()->isKppiStaff()) {
            abort(403, 'Hanya operator/pejabat kepegawaian yang dapat mengembalikan atau menolak pengajuan.');
        }
    }

    private function getRomawi(int $bulan): string
    {
        $map = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];

        return $map[$bulan] ?? 'I';
    }

    private function bulanIndoMap(): array
    {
        return [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
    }

    private function formatTanggalIndo(Carbon $date): string
    {
        $bulanIndo = $this->bulanIndoMap();

        return $date->day . ' ' . $bulanIndo[$date->month] . ' ' . $date->year;
    }
}
