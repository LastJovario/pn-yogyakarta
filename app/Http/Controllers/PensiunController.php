<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePengajuanPensiunRequest;
use App\Http\Requests\UploadDokumenPensiunRequest;
use App\Http\Requests\VerifyDokumenPensiunRequest;
use App\Models\ArsipSurat;
use App\Models\DokumenPensiun;
use App\Models\KeluargaPensiun;
use App\Models\LogApprovalPensiun;
use App\Models\Pegawai;
use App\Models\PengajuanPensiun;
use App\Models\RefAturanKppi;
use App\Models\RefBupPensiun;
use App\Services\PensiunRuleEngineService;
use App\Services\PensiunWorkflowService;
use App\Services\SuratDocxGeneratorService;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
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

class PensiunController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly PensiunRuleEngineService $ruleEngine,
        private readonly PensiunWorkflowService $workflow,
        private readonly SuratDocxGeneratorService $docxGenerator
    ) {
    }

    public function index(Request $request)
    {
        $user = $this->authUser();
        $query = PengajuanPensiun::with(['pegawai', 'dokumen', 'keluarga']);

        if (!$user->isPensiunStaff()) {
            $query->where(function ($q) use ($user) {
                $q->where('submitted_by', $user->id)
                    ->orWhereHas('pegawai', fn ($pq) => $pq->where('user_id', $user->id));
            });
        }

        if ($request->filled('jenis_pensiun')) {
            $query->where('jenis_pensiun', $request->string('jenis_pensiun')->toString());
        }

        if ($request->filled('kategori_jabatan')) {
            $query->where('kategori_jabatan_snapshot', $request->string('kategori_jabatan')->toString());
        }

        if ($request->filled('status_pengajuan')) {
            $query->where('status_pengajuan', $request->string('status_pengajuan')->toString());
        }

        $pengajuanList = $query->orderByDesc('created_at')->get();

        $baseQuery = PengajuanPensiun::query();
        if (!$user->isPensiunStaff()) {
            $baseQuery->where(function ($q) use ($user) {
                $q->where('submitted_by', $user->id)
                    ->orWhereHas('pegawai', fn ($pq) => $pq->where('user_id', $user->id));
            });
        }

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'draft_revisi' => (clone $baseQuery)->whereIn('status_pengajuan', [
                PengajuanPensiun::STATUS_DRAFT,
                PengajuanPensiun::STATUS_PERBAIKAN,
            ])->count(),
            'proses_internal' => (clone $baseQuery)->whereIn('status_pengajuan', [
                PengajuanPensiun::STATUS_DIAJUKAN,
                PengajuanPensiun::STATUS_VERIFIKASI_OPERATOR,
                PengajuanPensiun::STATUS_PERSETUJUAN_KASUBAG,
                PengajuanPensiun::STATUS_PERSETUJUAN_PIMPINAN,
            ])->count(),
            'eksternal_selesai' => (clone $baseQuery)->whereIn('status_pengajuan', [
                PengajuanPensiun::STATUS_DIKIRIM_PT_YOGYAKARTA,
                PengajuanPensiun::STATUS_PROSES_MA_BKN,
                PengajuanPensiun::STATUS_DISETUJUI,
            ])->count(),
        ];

        $jenisOptions = PengajuanPensiun::jenisOptions();
        $kategoriOptions = RefAturanKppi::kategoriJabatanOptions();
        $statusOptions = PengajuanPensiun::statusLabels();

        return view('pensiun.index', compact(
            'pengajuanList',
            'stats',
            'jenisOptions',
            'kategoriOptions',
            'statusOptions'
        ));
    }

    public function create(Request $request)
    {
        $user = $this->authUser();

        if ($user->isPensiunStaff()) {
            $pegawaiList = Pegawai::orderBy('nama_lengkap')->get();
        } else {
            $pegawaiList = Pegawai::where('user_id', $user->id)->get();
        }

        $selectedPegawai = null;
        if ($request->filled('pegawai_id')) {
            $selectedPegawai = $pegawaiList->firstWhere('id', (int) $request->input('pegawai_id'));
        } elseif (!$user->isPensiunStaff()) {
            $selectedPegawai = $pegawaiList->first();
        }

        $jenisOptions = PengajuanPensiun::jenisOptions();
        $aturanBup = RefBupPensiun::aktif()->orderBy('prioritas')->get();

        return view('pensiun.create', compact(
            'pegawaiList',
            'selectedPegawai',
            'jenisOptions',
            'aturanBup'
        ));
    }

    public function checkEligibility(Request $request)
    {
        $validated = $request->validate([
            'pegawai_id' => ['required', 'integer', 'exists:pegawai,id'],
            'jenis_pensiun' => ['required', Rule::in(array_keys(PengajuanPensiun::jenisOptions()))],
            'tmt_pensiun' => ['nullable', 'date'],
            'alasan_pengajuan' => ['nullable', 'string', 'max:2000'],
            'keluarga' => ['nullable', 'array'],
        ]);

        $pegawai = Pegawai::findOrFail($validated['pegawai_id']);
        $user = $this->authUser();

        if (!$user->isPensiunStaff() && (int) $pegawai->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak berhak memeriksa kelayakan pensiun pegawai lain.');
        }

        $result = $this->ruleEngine->validateEligibility($pegawai, $validated['jenis_pensiun'], [
            'tmt_pensiun' => $validated['tmt_pensiun'] ?? null,
            'keluarga' => $validated['keluarga'] ?? [],
        ]);

        return response()->json([
            'status' => 'success',
            'data' => $result,
            'pegawai_defaults' => [
                'alamat_pensiun' => $pegawai->alamat_pensiun,
                'nomor_rekening_taspen' => $pegawai->nomor_rekening_taspen,
                'kategori_jabatan' => $pegawai->kategori_jabatan_efektif,
                'jabatan' => $pegawai->jabatan,
                'golongan' => $pegawai->golongan,
                'tmt_cpns' => $pegawai->tmt_cpns?->format('Y-m-d'),
            ],
        ]);
    }

    public function store(StorePengajuanPensiunRequest $request)
    {
        $validated = $request->validated();
        $pegawai = Pegawai::findOrFail($validated['pegawai_id']);
        $evaluation = $request->evaluationResult ?? $this->ruleEngine->validateEligibility(
            $pegawai,
            $validated['jenis_pensiun'],
            [
                'tmt_pensiun' => $validated['tmt_pensiun'] ?? null,
                'alasan_pengajuan' => $validated['alasan_pengajuan'] ?? null,
                'keluarga' => $validated['keluarga'] ?? [],
            ]
        );

        $user = $this->authUser();

        $pengajuan = DB::transaction(function () use ($validated, $pegawai, $evaluation, $user) {
            $pengajuan = PengajuanPensiun::create([
                'nomor_registrasi' => $this->workflow->generateNomorRegistrasi(),
                'pegawai_id' => $pegawai->id,
                'submitted_by' => $user->id,
                'jenis_pensiun' => $validated['jenis_pensiun'],
                'kategori_jabatan_snapshot' => $pegawai->kategori_jabatan_efektif,
                'bup_usia' => (int) $evaluation['bup_usia'],
                'dasar_hukum_bup' => (string) $evaluation['dasar_hukum'],
                'tanggal_lahir_efektif' => $evaluation['tanggal_lahir_efektif'],
                'tmt_pensiun' => $evaluation['tmt_pensiun'],
                'masa_kerja_tahun' => (int) ($evaluation['masa_kerja']['tahun'] ?? 0),
                'masa_kerja_bulan' => (int) ($evaluation['masa_kerja']['bulan'] ?? 0),
                'alamat_setelah_pensiun' => $validated['alamat_setelah_pensiun'],
                'nomor_rekening_taspen' => $validated['nomor_rekening_taspen'],
                'nama_bank_taspen' => $validated['nama_bank_taspen'] ?? null,
                'alasan_pengajuan' => $validated['alasan_pengajuan'] ?? null,
                'status_pengajuan' => PengajuanPensiun::STATUS_DRAFT,
                'ringkasan_evaluasi' => [
                    'radar' => $evaluation['radar'],
                    'warnings' => $evaluation['warnings'],
                    'rujukan_hukum' => $evaluation['rujukan_hukum'],
                ],
            ]);

            foreach ($validated['keluarga'] ?? [] as $anggota) {
                KeluargaPensiun::create([
                    'pengajuan_id' => $pengajuan->id,
                    'hubungan' => $anggota['hubungan'],
                    'nama' => $anggota['nama'],
                    'tanggal_lahir' => $anggota['tanggal_lahir'],
                    'tanggal_nikah' => $anggota['tanggal_nikah'] ?? null,
                    'pekerjaan_sekolah' => $anggota['pekerjaan_sekolah'] ?? null,
                    'masih_sekolah' => !empty($anggota['masih_sekolah']),
                    'belum_menikah' => array_key_exists('belum_menikah', $anggota) ? (bool) $anggota['belum_menikah'] : true,
                    'status_tunjangan' => array_key_exists('status_tunjangan', $anggota) ? (bool) $anggota['status_tunjangan'] : true,
                ]);
            }

            foreach ($evaluation['checklist_dokumen'] as $doc) {
                DokumenPensiun::create([
                    'pengajuan_id' => $pengajuan->id,
                    'kode_dokumen' => $doc['kode_dokumen'],
                    'nama_dokumen' => $doc['nama_dokumen'],
                    'keterangan_dokumen' => $doc['keterangan_dokumen'] ?? null,
                    'is_wajib' => (bool) $doc['is_wajib'],
                    'status_verifikasi' => DokumenPensiun::STATUS_BELUM_UNGGAH,
                ]);
            }

            LogApprovalPensiun::create([
                'pengajuan_id' => $pengajuan->id,
                'actor_id' => $user->id,
                'role_aktor' => $user->role ?? 'user',
                'status_sebelumnya' => null,
                'status_sesudah' => PengajuanPensiun::STATUS_DRAFT,
                'catatan' => 'Berkas pengajuan pensiun diinisiasi dan lulus evaluasi awal.',
            ]);

            return $pengajuan;
        });

        return redirect()->route('pensiun.show', $pengajuan)
            ->with('success', "Pengajuan Pensiun {$pengajuan->nomor_registrasi} berhasil diinisiasi. Silakan unggah seluruh berkas PDF wajib.");
    }

    public function show(PengajuanPensiun $pengajuan)
    {
        $this->authorize('view', $pengajuan);

        $pengajuan->load(['pegawai', 'submitter', 'keluarga', 'dokumen.verifikator', 'logApproval.actor']);
        $statusLabels = PengajuanPensiun::statusLabels();

        return view('pensiun.show', compact('pengajuan', 'statusLabels'));
    }

    public function uploadDocument(
        UploadDokumenPensiunRequest $request,
        PengajuanPensiun $pengajuan,
        DokumenPensiun $dokumen
    ) {
        $this->authorize('uploadDocument', $pengajuan);

        if ((int) $dokumen->pengajuan_id !== (int) $pengajuan->id) {
            abort(404);
        }

        $file = $request->file('file');
        if (!$file instanceof UploadedFile) {
            return back()->with('error', 'Berkas PDF tidak valid.');
        }
        $handle = fopen($file->getRealPath(), 'rb');
        $header = $handle ? fread($handle, 5) : '';
        if ($handle) {
            fclose($handle);
        }

        if ($header !== '%PDF-') {
            return back()->with('error', 'Berkas yang diunggah bukan file PDF yang valid.');
        }

        $safeFileName = Str::uuid()->toString() . '.pdf';
        $relativeDir = 'pensiun/' . $pengajuan->id;
        $storedPath = Storage::disk('local')->putFileAs($relativeDir, $file, $safeFileName);

        if (!$storedPath) {
            return back()->with('error', 'Gagal menyimpan berkas PDF ke penyimpanan privat server.');
        }

        if ($dokumen->file_path && Storage::disk('local')->exists($dokumen->file_path)) {
            Storage::disk('local')->delete($dokumen->file_path);
        }

        $dokumen->update([
            'file_path' => $storedPath,
            'original_filename' => Str::limit(basename($file->getClientOriginalName()), 240, ''),
            'mime_type' => $file->getMimeType() ?: 'application/pdf',
            'file_size' => $file->getSize(),
            'status_verifikasi' => DokumenPensiun::STATUS_MENUNGGU_VERIFIKASI,
            'catatan_verifikator' => null,
            'verified_by' => null,
            'verified_at' => null,
        ]);

        return redirect()->route('pensiun.show', $pengajuan)
            ->with('success', "Dokumen '{$dokumen->nama_dokumen}' berhasil diunggah.");
    }

    public function previewDocument(PengajuanPensiun $pengajuan, DokumenPensiun $dokumen)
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

    public function downloadDocument(PengajuanPensiun $pengajuan, DokumenPensiun $dokumen)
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

    public function submit(Request $request, PengajuanPensiun $pengajuan)
    {
        $this->authorize('submit', $pengajuan);

        try {
            $this->workflow->transition(
                $pengajuan,
                PengajuanPensiun::STATUS_DIAJUKAN,
                $this->authUser(),
                $request->input('catatan') ?: 'Berkas pensiun diajukan untuk verifikasi Operator Kepegawaian.'
            );

            return redirect()->route('pensiun.show', $pengajuan)
                ->with('success', "Pengajuan Pensiun {$pengajuan->nomor_registrasi} berhasil diajukan.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function review(PengajuanPensiun $pengajuan)
    {
        $this->authorize('verify', $pengajuan);

        $pengajuan->load(['pegawai', 'keluarga', 'dokumen.verifikator', 'logApproval.actor']);
        $firstUploadedDoc = $pengajuan->dokumen->first(fn (DokumenPensiun $d) => !empty($d->file_path));

        return view('pensiun.review', compact('pengajuan', 'firstUploadedDoc'));
    }

    public function verifyDocument(
        VerifyDokumenPensiunRequest $request,
        PengajuanPensiun $pengajuan,
        DokumenPensiun $dokumen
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

            return redirect()->route('pensiun.review', $pengajuan)
                ->with('success', "Dokumen '{$dokumen->nama_dokumen}' diperbarui menjadi {$request->input('status_verifikasi')}.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function approvalQueue(Request $request)
    {
        if (!$this->authUser()->isPensiunStaff()) {
            abort(403, 'Halaman antrean persetujuan pensiun hanya untuk staf/pejabat kepegawaian.');
        }

        $tab = $request->get('tab', 'verifikasi');

        $all = PengajuanPensiun::with(['pegawai', 'dokumen', 'logApproval.actor'])
            ->orderByDesc('updated_at')
            ->get();

        $groups = [
            'verifikasi' => $all->whereIn('status_pengajuan', [
                PengajuanPensiun::STATUS_DIAJUKAN,
                PengajuanPensiun::STATUS_VERIFIKASI_OPERATOR,
            ]),
            'kasubag' => $all->where('status_pengajuan', PengajuanPensiun::STATUS_PERSETUJUAN_KASUBAG),
            'pimpinan' => $all->where('status_pengajuan', PengajuanPensiun::STATUS_PERSETUJUAN_PIMPINAN),
            'eksternal' => $all->whereIn('status_pengajuan', [
                PengajuanPensiun::STATUS_DIKIRIM_PT_YOGYAKARTA,
                PengajuanPensiun::STATUS_PROSES_MA_BKN,
                PengajuanPensiun::STATUS_DISETUJUI,
            ]),
        ];

        return view('pensiun.approval', compact('groups', 'tab'));
    }

    public function transition(Request $request, PengajuanPensiun $pengajuan)
    {
        $validated = $request->validate([
            'target_status' => ['required', Rule::in(array_keys(PengajuanPensiun::statusLabels()))],
            'catatan' => [
                Rule::requiredIf(fn () => in_array($request->input('target_status'), [
                    PengajuanPensiun::STATUS_PERBAIKAN,
                    PengajuanPensiun::STATUS_DITOLAK,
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
        } elseif ($target === PengajuanPensiun::STATUS_DIKIRIM_PT_YOGYAKARTA && !$pengajuan->tanggal_kirim_pt) {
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

            $label = PengajuanPensiun::statusLabels()[$target] ?? $target;

            return back()->with('success', "Status pengajuan pensiun {$pengajuan->nomor_registrasi} diperbarui ke '{$label}'.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Generator PDF 1: Formulir DPCP / Biodata Calon Penerima Pensiun.
     */
    public function generateDpcpPdf(Request $request, PengajuanPensiun $pengajuan)
    {
        $this->authorize('generatePdf', $pengajuan);

        [$data, $nomorSurat, $tanggalSurat] = $this->prepareDpcpData($request, $pengajuan);

        $pdf = Pdf::loadView('pensiun.pdf.dpcp', $data)
            ->setPaper('a4', 'portrait')
            ->setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'defaultFont' => 'times']);

        $fileName = 'DPCP_Pensiun_' . (preg_replace('/[^A-Za-z0-9]/', '_', (string) $pengajuan->pegawai->nip) ?? 'tanpa_nip') . '_' . date('Ymd_His') . '.pdf';

        if ($request->boolean('archive', true)) {
            $this->archiveGeneratedPdf($pdf, $fileName, $pengajuan, $nomorSurat, 'DPCP_PENSIUN', 'Formulir DPCP Pensiun a.n. ' . $pengajuan->pegawai->nama_lengkap, $tanggalSurat);
        }

        return $request->input('action') === 'download' ? $pdf->download($fileName) : $pdf->stream($fileName);
    }

    /**
     * Generator DOCX 1: Formulir DPCP / Biodata Calon Penerima Pensiun.
     */
    public function generateDpcpDocx(Request $request, PengajuanPensiun $pengajuan)
    {
        $this->authorize('generatePdf', $pengajuan);

        [$data, $nomorSurat, $tanggalSurat] = $this->prepareDpcpData($request, $pengajuan);

        $phpWord = $this->docxGenerator->buildPensiunDpcp($data);
        $nipSlug = preg_replace('/[^A-Za-z0-9]/', '_', (string) ($pengajuan->pegawai?->nip ?: 'tanpa_nip')) ?? 'tanpa_nip';
        $fileName = 'DPCP_Pensiun_' . $nipSlug . '_' . date('Ymd_His') . '.docx';

        if ($request->boolean('archive', true)) {
            $docxPath = $this->archiveGeneratedDocx($phpWord, $fileName, $pengajuan, $nomorSurat, 'DPCP_PENSIUN', 'Formulir DPCP Pensiun a.n. ' . $pengajuan->pegawai->nama_lengkap, $tanggalSurat);

            return response()->download(storage_path('app/public/' . $docxPath), $fileName, [
                'Content-Type' => SuratDocxGeneratorService::DOCX_MIME_TYPE,
            ]);
        }

        return $this->docxGenerator->downloadTemporary($phpWord, $fileName);
    }

    /**
     * Generator PDF 2: Surat Pengantar Usul Pensiun ke Ketua Pengadilan Tinggi Yogyakarta.
     */
    public function generateSuratPengantarPdf(Request $request, PengajuanPensiun $pengajuan)
    {
        $this->authorize('generatePdf', $pengajuan);

        [$data, $nomorSurat, $tanggalSurat] = $this->prepareSuratPengantarData($request, $pengajuan);

        $pdf = Pdf::loadView('pensiun.pdf.surat_pengantar', $data)
            ->setPaper('a4', 'portrait')
            ->setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'defaultFont' => 'times']);

        $fileName = 'Surat_Pengantar_Pensiun_' . (preg_replace('/[^A-Za-z0-9]/', '_', (string) $pengajuan->pegawai->nip) ?? 'tanpa_nip') . '_' . date('Ymd_His') . '.pdf';

        if ($request->boolean('archive', true)) {
            $this->archiveGeneratedPdf($pdf, $fileName, $pengajuan, $nomorSurat, 'SURAT_PENGANTAR_PENSIUN', 'Surat Pengantar Usul Pensiun a.n. ' . $pengajuan->pegawai->nama_lengkap, $tanggalSurat);
        }

        return $request->input('action') === 'download' ? $pdf->download($fileName) : $pdf->stream($fileName);
    }

    /**
     * Generator DOCX 2: Surat Pengantar Usul Pensiun ke Ketua Pengadilan Tinggi Yogyakarta.
     */
    public function generateSuratPengantarDocx(Request $request, PengajuanPensiun $pengajuan)
    {
        $this->authorize('generatePdf', $pengajuan);

        [$data, $nomorSurat, $tanggalSurat] = $this->prepareSuratPengantarData($request, $pengajuan);

        $phpWord = $this->docxGenerator->buildPensiunSuratPengantar($data);
        $nipSlug = preg_replace('/[^A-Za-z0-9]/', '_', (string) ($pengajuan->pegawai?->nip ?: 'tanpa_nip')) ?? 'tanpa_nip';
        $fileName = 'Surat_Pengantar_Pensiun_' . $nipSlug . '_' . date('Ymd_His') . '.docx';

        if ($request->boolean('archive', true)) {
            $docxPath = $this->archiveGeneratedDocx($phpWord, $fileName, $pengajuan, $nomorSurat, 'SURAT_PENGANTAR_PENSIUN', 'Surat Pengantar Usul Pensiun a.n. ' . $pengajuan->pegawai->nama_lengkap, $tanggalSurat);

            return response()->download(storage_path('app/public/' . $docxPath), $fileName, [
                'Content-Type' => SuratDocxGeneratorService::DOCX_MIME_TYPE,
            ]);
        }

        return $this->docxGenerator->downloadTemporary($phpWord, $fileName);
    }

    /**
     * Generator PDF 3: Surat Pernyataan Tidak Pernah Dijatuhi Hukuman Disiplin & Tidak Sedang Proses Pidana.
     */
    public function generateSuratPernyataanPdf(Request $request, PengajuanPensiun $pengajuan)
    {
        $this->authorize('generatePdf', $pengajuan);

        [$data, $nomorSurat, $tanggalSurat] = $this->prepareSuratPernyataanData($request, $pengajuan);

        $pdf = Pdf::loadView('pensiun.pdf.surat_pernyataan_hukdis_pidana', $data)
            ->setPaper('a4', 'portrait')
            ->setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'defaultFont' => 'times']);

        $fileName = 'Surat_Pernyataan_Hukdis_Pidana_' . (preg_replace('/[^A-Za-z0-9]/', '_', (string) $pengajuan->pegawai->nip) ?? 'tanpa_nip') . '_' . date('Ymd_His') . '.pdf';

        if ($request->boolean('archive', true)) {
            $this->archiveGeneratedPdf($pdf, $fileName, $pengajuan, $nomorSurat, 'SURAT_PERNYATAAN_HUKDIS_PIDANA', 'Surat Pernyataan Bebas Hukdis & Pidana a.n. ' . $pengajuan->pegawai->nama_lengkap, $tanggalSurat);
        }

        return $request->input('action') === 'download' ? $pdf->download($fileName) : $pdf->stream($fileName);
    }

    /**
     * Generator DOCX 3: Surat Pernyataan Tidak Pernah Dijatuhi Hukuman Disiplin & Tidak Sedang Proses Pidana.
     */
    public function generateSuratPernyataanDocx(Request $request, PengajuanPensiun $pengajuan)
    {
        $this->authorize('generatePdf', $pengajuan);

        [$data, $nomorSurat, $tanggalSurat] = $this->prepareSuratPernyataanData($request, $pengajuan);

        $phpWord = $this->docxGenerator->buildPensiunSuratPernyataan($data);
        $nipSlug = preg_replace('/[^A-Za-z0-9]/', '_', (string) ($pengajuan->pegawai?->nip ?: 'tanpa_nip')) ?? 'tanpa_nip';
        $fileName = 'Surat_Pernyataan_Hukdis_Pidana_' . $nipSlug . '_' . date('Ymd_His') . '.docx';

        if ($request->boolean('archive', true)) {
            $docxPath = $this->archiveGeneratedDocx($phpWord, $fileName, $pengajuan, $nomorSurat, 'SURAT_PERNYATAAN_HUKDIS_PIDANA', 'Surat Pernyataan Bebas Hukdis & Pidana a.n. ' . $pengajuan->pegawai->nama_lengkap, $tanggalSurat);

            return response()->download(storage_path('app/public/' . $docxPath), $fileName, [
                'Content-Type' => SuratDocxGeneratorService::DOCX_MIME_TYPE,
            ]);
        }

        return $this->docxGenerator->downloadTemporary($phpWord, $fileName);
    }

    private function prepareDpcpData(Request $request, PengajuanPensiun $pengajuan): array
    {
        $pengajuan->load(['pegawai', 'keluarga']);
        $ketua = Pegawai::where('jabatan', 'like', '%Ketua Pengadilan%')->first();
        $tanggalSurat = Carbon::today();
        $nomorSurat = $request->input('nomor_surat') ?: $pengajuan->nomor_registrasi;

        $data = [
            'pengajuan' => $pengajuan,
            'pegawai' => $pengajuan->pegawai,
            'keluarga' => $pengajuan->keluarga,
            'nomor_surat' => $nomorSurat,
            'tanggal_surat_formatted' => $this->formatTanggalIndo($tanggalSurat),
            'tanggal_lahir_formatted' => $pengajuan->tanggal_lahir_efektif ? $this->formatTanggalIndo(Carbon::parse($pengajuan->tanggal_lahir_efektif)) : '-',
            'tmt_pensiun_formatted' => $pengajuan->tmt_pensiun ? $this->formatTanggalIndo(Carbon::parse($pengajuan->tmt_pensiun)) : '-',
            'tmt_cpns_formatted' => $pengajuan->pegawai->tmt_cpns ? $this->formatTanggalIndo(Carbon::parse($pengajuan->pegawai->tmt_cpns)) : '-',
            'nama_pejabat' => $ketua->nama_lengkap ?? 'Ketua Pengadilan Negeri Yogyakarta',
            'nip_pejabat' => $ketua ? $ketua->nip_formatted : '-',
        ];

        return [$data, $nomorSurat, $tanggalSurat];
    }

    private function prepareSuratPengantarData(Request $request, PengajuanPensiun $pengajuan): array
    {
        $pengajuan->load(['pegawai', 'dokumen']);
        $ketua = Pegawai::where('jabatan', 'like', '%Ketua Pengadilan%')->first();
        $romawi = $this->getRomawi((int) date('n'));
        $tahun = date('Y');
        $nomorSurat = $request->input('nomor_surat')
            ?: ($pengajuan->nomor_surat_pengantar ?: "W13-U1/     /KP.06/{$romawi}/{$tahun}");
        $tanggalSurat = Carbon::today();

        $data = [
            'pengajuan' => $pengajuan,
            'pegawai' => $pengajuan->pegawai,
            'nomor_surat' => $nomorSurat,
            'tanggal_surat_formatted' => $this->formatTanggalIndo($tanggalSurat),
            'tmt_pensiun_formatted' => $pengajuan->tmt_pensiun ? $this->formatTanggalIndo(Carbon::parse($pengajuan->tmt_pensiun)) : '-',
            'nama_pejabat' => $ketua->nama_lengkap ?? 'Ketua Pengadilan Negeri Yogyakarta',
            'nip_pejabat' => $ketua ? $ketua->nip_formatted : '-',
        ];

        return [$data, $nomorSurat, $tanggalSurat];
    }

    private function prepareSuratPernyataanData(Request $request, PengajuanPensiun $pengajuan): array
    {
        $pengajuan->load(['pegawai']);
        $ketua = Pegawai::where('jabatan', 'like', '%Ketua Pengadilan%')->first();
        $romawi = $this->getRomawi((int) date('n'));
        $tahun = date('Y');
        $nomorSurat = $request->input('nomor_surat') ?: "W13-U1/     /KP.06/{$romawi}/{$tahun}";
        $tanggalSurat = Carbon::today();

        $data = [
            'pengajuan' => $pengajuan,
            'pegawai' => $pengajuan->pegawai,
            'nomor_surat' => $nomorSurat,
            'tanggal_surat_formatted' => $this->formatTanggalIndo($tanggalSurat),
            'nama_pejabat' => $ketua->nama_lengkap ?? 'Ketua Pengadilan Negeri Yogyakarta',
            'nip_pejabat' => $ketua ? $ketua->nip_formatted : '-',
            'pangkat_pejabat' => $ketua ? "{$ketua->pangkat} ({$ketua->golongan})" : '-',
            'jabatan_pejabat' => $ketua->jabatan ?? 'Ketua Pengadilan Negeri Yogyakarta',
        ];

        return [$data, $nomorSurat, $tanggalSurat];
    }

    private function archiveGeneratedDocx(PhpWord $phpWord, string $fileName, PengajuanPensiun $pengajuan, string $nomorSurat, string $docType, string $perihal, Carbon $tanggalSurat): string
    {
        $relativeFolder = 'surat_pensiun';
        $docxFilePath = $relativeFolder . '/' . $fileName;
        $this->docxGenerator->saveToPath($phpWord, storage_path('app/public/' . $docxFilePath));

        $existingArsip = ArsipSurat::where('jenis_surat', 'PENSIUN')
            ->where('pegawai_id', $pengajuan->pegawai_id)
            ->orderByDesc('id')
            ->get()
            ->first(function (ArsipSurat $arsip) use ($pengajuan, $docType): bool {
                $meta = is_array($arsip->metadata) ? $arsip->metadata : [];

                return (int) ($meta['pengajuan_pensiun_id'] ?? 0) === (int) $pengajuan->id
                    && ($meta['dokumen_jenis'] ?? '') === $docType;
            });

        if ($existingArsip) {
            $existingArsip->update([
                'file_path_docx' => $docxFilePath,
            ]);
        } else {
            ArsipSurat::create([
                'nomor_surat' => $nomorSurat,
                'jenis_surat' => 'PENSIUN',
                'perihal' => $perihal . ' (' . $pengajuan->nomor_registrasi . ')',
                'pegawai_id' => $pengajuan->pegawai_id,
                'nama_pegawai_terkait' => $pengajuan->pegawai->nama_lengkap,
                'tanggal_surat' => $tanggalSurat->format('Y-m-d'),
                'file_path_docx' => $docxFilePath,
                'metadata' => [
                    'pengajuan_pensiun_id' => $pengajuan->id,
                    'nomor_registrasi' => $pengajuan->nomor_registrasi,
                    'jenis_pensiun' => $pengajuan->jenis_pensiun,
                    'dokumen_jenis' => $docType,
                    'tmt_pensiun' => $pengajuan->tmt_pensiun?->format('Y-m-d'),
                ],
                'user_id' => Auth::id(),
            ]);
        }

        return $docxFilePath;
    }

    private function archiveGeneratedPdf(DomPdf $pdf, string $fileName, PengajuanPensiun $pengajuan, string $nomorSurat, string $docType, string $perihal, Carbon $tanggalSurat): void
    {
        $relativeFolder = 'surat_pensiun';
        $fullFolderPath = storage_path('app/public/' . $relativeFolder);
        if (!file_exists($fullFolderPath)) {
            mkdir($fullFolderPath, 0755, true);
        }
        $pdfFilePath = $relativeFolder . '/' . $fileName;
        $pdf->save(storage_path('app/public/' . $pdfFilePath));

        ArsipSurat::create([
            'nomor_surat' => $nomorSurat,
            'jenis_surat' => 'PENSIUN',
            'perihal' => $perihal . ' (' . $pengajuan->nomor_registrasi . ')',
            'pegawai_id' => $pengajuan->pegawai_id,
            'nama_pegawai_terkait' => $pengajuan->pegawai->nama_lengkap,
            'tanggal_surat' => $tanggalSurat->format('Y-m-d'),
            'file_path_pdf' => $pdfFilePath,
            'metadata' => [
                'pengajuan_pensiun_id' => $pengajuan->id,
                'nomor_registrasi' => $pengajuan->nomor_registrasi,
                'jenis_pensiun' => $pengajuan->jenis_pensiun,
                'dokumen_jenis' => $docType,
                'tmt_pensiun' => $pengajuan->tmt_pensiun?->format('Y-m-d'),
            ],
            'user_id' => Auth::id(),
        ]);
    }

    private function authorizeTransition(PengajuanPensiun $pengajuan, string $targetStatus): void
    {
        match ($targetStatus) {
            PengajuanPensiun::STATUS_DIAJUKAN => $this->authorize('submit', $pengajuan),
            PengajuanPensiun::STATUS_VERIFIKASI_OPERATOR,
            PengajuanPensiun::STATUS_PERSETUJUAN_KASUBAG => $this->authorize('verify', $pengajuan),
            PengajuanPensiun::STATUS_PERSETUJUAN_PIMPINAN => $this->authorize('approveKasubag', $pengajuan),
            PengajuanPensiun::STATUS_DIKIRIM_PT_YOGYAKARTA => $this->authorize('approvePimpinan', $pengajuan),
            PengajuanPensiun::STATUS_PROSES_MA_BKN,
            PengajuanPensiun::STATUS_DISETUJUI => $this->authorize('trackExternal', $pengajuan),
            PengajuanPensiun::STATUS_PERBAIKAN,
            PengajuanPensiun::STATUS_DITOLAK => $this->authorizeAnyStaff(),
            default => abort(403, 'Aksi transisi tidak diizinkan.'),
        };
    }

    private function authorizeAnyStaff(): void
    {
        if (!$this->authUser()->isPensiunStaff()) {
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

    private function formatTanggalIndo(Carbon $date): string
    {
        $bulanIndo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return $date->day . ' ' . $bulanIndo[$date->month] . ' ' . $date->year;
    }
}
