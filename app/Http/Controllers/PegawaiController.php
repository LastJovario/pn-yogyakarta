<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\RefGajiPns;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PegawaiController extends Controller
{
    /**
     * Tampilkan daftar pegawai
     */
    public function index(Request $request)
    {
        $query = Pegawai::query();

        if ($request->filled('golongan')) {
            $query->where('golongan', $request->golongan);
        }

        if ($request->filled('unit_kerja')) {
            $query->where('unit_kerja', 'like', "%{$request->unit_kerja}%");
        }

        if ($request->filled('status_aktif')) {
            $query->where('status_aktif', $request->status_aktif == '1');
        }

        $pegawaiList = $query->orderBy('golongan', 'desc')
            ->orderBy('nama_lengkap', 'asc')
            ->get();

        $daftarGolongan = Pegawai::select('golongan')->distinct()->orderBy('golongan')->pluck('golongan');
        $daftarUnitKerja = Pegawai::select('unit_kerja')->distinct()->orderBy('unit_kerja')->pluck('unit_kerja');

        return view('pegawai.index', compact('pegawaiList', 'daftarGolongan', 'daftarUnitKerja'));
    }

    /**
     * Form tambah pegawai baru
     */
    public function create()
    {
        $golonganOptions = [
            'I/a', 'I/b', 'I/c', 'I/d',
            'II/a', 'II/b', 'II/c', 'II/d',
            'III/a', 'III/b', 'III/c', 'III/d',
            'IV/a', 'IV/b', 'IV/c', 'IV/d', 'IV/e'
        ];

        return view('pegawai.create', compact('golonganOptions'));
    }

    /**
     * Simpan data pegawai baru
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nip' => ['required', 'digits:18', 'unique:pegawai,nip'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'pangkat' => ['required', 'string', 'max:100'],
            'golongan' => ['required', 'string', 'max:10'],
            'jabatan' => ['required', 'string', 'max:255'],
            'kategori_jabatan' => ['nullable', Rule::in(['HAKIM', 'JFT', 'STRUKTURAL', 'PELAKSANA'])],
            'unit_kerja' => ['required', 'string', 'max:255'],
            'pendidikan_terakhir' => ['nullable', 'string', 'max:100'],
            'status_pegawai' => ['required', Rule::in(['PNS', 'CPNS', 'PPPK'])],
            'gaji_pokok_terakhir' => ['nullable', 'numeric', 'min:0'],
            'mkg_tahun_terakhir' => ['required', 'integer', 'min:0', 'max:50'],
            'mkg_bulan_terakhir' => ['required', 'integer', 'min:0', 'max:11'],
            'tmt_kgb_terakhir' => ['nullable', 'date'],
            'tmt_pangkat_terakhir' => ['nullable', 'date'],
            'tmt_jabatan_terakhir' => ['nullable', 'date'],
            'tmt_cpns' => ['nullable', 'date'],
            'jenjang_jft' => ['nullable', 'string', 'max:40'],
            'status_perkawinan' => ['nullable', 'string', 'max:30'],
            'jumlah_anak_tertanggung' => ['nullable', 'integer', 'min:0', 'max:20'],
            'nomor_rekening_taspen' => ['nullable', 'string', 'max:60'],
            'alamat_pensiun' => ['nullable', 'string', 'max:1000'],
            'nomor_sk_terakhir' => ['nullable', 'string', 'max:255'],
            'tanggal_sk_terakhir' => ['nullable', 'date'],
            'pejabat_sk_terakhir' => ['nullable', 'string', 'max:255'],
            'status_aktif' => ['nullable', 'boolean'],
            'status_hukdis' => ['nullable', 'boolean'],
            'nilai_skp_tahun_1' => ['nullable', 'string', 'max:30'],
            'nilai_skp_tahun_2' => ['nullable', 'string', 'max:30'],
        ], [
            'nip.required' => 'NIP wajib diisi.',
            'nip.digits' => 'NIP harus tepat berjumlah 18 digit numerik.',
            'nip.unique' => 'NIP sudah terdaftar di sistem.',
            'nama_lengkap.required' => 'Nama lengkap beserta gelar wajib diisi.',
            'pangkat.required' => 'Pangkat wajib diisi.',
            'golongan.required' => 'Golongan wajib dipilih.',
            'jabatan.required' => 'Jabatan wajib diisi.',
            'unit_kerja.required' => 'Unit kerja wajib diisi.',
        ]);

        $validated['status_aktif'] = $request->has('status_aktif');
        $validated['status_hukdis'] = $request->has('status_hukdis');

        // Jika gaji pokok belum diisi secara manual, otomatis carikan dari tabel acuan PP 5/2024
        if (empty($validated['gaji_pokok_terakhir']) || $validated['gaji_pokok_terakhir'] == 0) {
            $ref = RefGajiPns::cariGaji($validated['golongan'], (int) $validated['mkg_tahun_terakhir']);
            if ($ref) {
                $validated['gaji_pokok_terakhir'] = $ref->gaji_pokok;
            }
        }

        $pegawai = Pegawai::create($validated);

        return redirect()->route('pegawai.index')
            ->with('success', "Pegawai baru '{$pegawai->nama_lengkap}' berhasil ditambahkan ke pangkalan data.");
    }

    /**
     * Tampilkan detail pegawai
     */
    public function show(Pegawai $pegawai)
    {
        $pegawai->load(['arsipSurat' => function ($q) {
            $q->orderBy('tanggal_surat', 'desc');
        }]);

        // Hitung kalkulasi KGB berikutnya
        $mkgBaruTahun = $pegawai->mkg_tahun_terakhir + 2;
        $gajiBaru = RefGajiPns::cariGaji($pegawai->golongan, $mkgBaruTahun);

        return view('pegawai.show', compact('pegawai', 'gajiBaru', 'mkgBaruTahun'));
    }

    /**
     * Form edit data pegawai
     */
    public function edit(Pegawai $pegawai)
    {
        $golonganOptions = [
            'I/a', 'I/b', 'I/c', 'I/d',
            'II/a', 'II/b', 'II/c', 'II/d',
            'III/a', 'III/b', 'III/c', 'III/d',
            'IV/a', 'IV/b', 'IV/c', 'IV/d', 'IV/e'
        ];

        return view('pegawai.edit', compact('pegawai', 'golonganOptions'));
    }

    /**
     * Update data pegawai
     */
    public function update(Request $request, Pegawai $pegawai)
    {
        $validated = $request->validate([
            'nip' => ['required', 'digits:18', Rule::unique('pegawai', 'nip')->ignore($pegawai->id)],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'pangkat' => ['required', 'string', 'max:100'],
            'golongan' => ['required', 'string', 'max:10'],
            'jabatan' => ['required', 'string', 'max:255'],
            'kategori_jabatan' => ['nullable', Rule::in(['HAKIM', 'JFT', 'STRUKTURAL', 'PELAKSANA'])],
            'unit_kerja' => ['required', 'string', 'max:255'],
            'pendidikan_terakhir' => ['nullable', 'string', 'max:100'],
            'status_pegawai' => ['required', Rule::in(['PNS', 'CPNS', 'PPPK'])],
            'gaji_pokok_terakhir' => ['nullable', 'numeric', 'min:0'],
            'mkg_tahun_terakhir' => ['required', 'integer', 'min:0', 'max:50'],
            'mkg_bulan_terakhir' => ['required', 'integer', 'min:0', 'max:11'],
            'tmt_kgb_terakhir' => ['nullable', 'date'],
            'tmt_pangkat_terakhir' => ['nullable', 'date'],
            'tmt_jabatan_terakhir' => ['nullable', 'date'],
            'tmt_cpns' => ['nullable', 'date'],
            'jenjang_jft' => ['nullable', 'string', 'max:40'],
            'status_perkawinan' => ['nullable', 'string', 'max:30'],
            'jumlah_anak_tertanggung' => ['nullable', 'integer', 'min:0', 'max:20'],
            'nomor_rekening_taspen' => ['nullable', 'string', 'max:60'],
            'alamat_pensiun' => ['nullable', 'string', 'max:1000'],
            'nomor_sk_terakhir' => ['nullable', 'string', 'max:255'],
            'tanggal_sk_terakhir' => ['nullable', 'date'],
            'pejabat_sk_terakhir' => ['nullable', 'string', 'max:255'],
            'status_aktif' => ['nullable', 'boolean'],
            'status_hukdis' => ['nullable', 'boolean'],
            'nilai_skp_tahun_1' => ['nullable', 'string', 'max:30'],
            'nilai_skp_tahun_2' => ['nullable', 'string', 'max:30'],
        ], [
            'nip.required' => 'NIP wajib diisi.',
            'nip.digits' => 'NIP harus tepat berjumlah 18 digit numerik.',
            'nip.unique' => 'NIP sudah dipakai oleh pegawai lain.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
        ]);

        $validated['status_aktif'] = $request->has('status_aktif');
        $validated['status_hukdis'] = $request->has('status_hukdis');

        $pegawai->update($validated);

        return redirect()->route('pegawai.index')
            ->with('success', "Data pegawai '{$pegawai->nama_lengkap}' berhasil diperbarui.");
    }

    /**
     * Hapus data pegawai
     */
    public function destroy(Pegawai $pegawai)
    {
        $nama = $pegawai->nama_lengkap;
        $pegawai->delete();

        return redirect()->route('pegawai.index')
            ->with('success', "Data pegawai '{$nama}' berhasil dihapus dari sistem.");
    }

    /**
     * API AJAX untuk autocomplete pencarian pegawai saat pembuatan surat
     */
    public function apiSearch(Request $request)
    {
        $keyword = $request->get('q', '');

        $pegawai = Pegawai::aktif()
            ->when($keyword, function ($query, $keyword) {
                $query->cari($keyword);
            })
            ->take(15)
            ->get([
                'id',
                'nip',
                'nama_lengkap',
                'pangkat',
                'golongan',
                'jabatan',
                'unit_kerja',
                'gaji_pokok_terakhir',
                'mkg_tahun_terakhir',
                'mkg_bulan_terakhir',
                'tmt_kgb_terakhir',
                'nomor_sk_terakhir',
                'tanggal_sk_terakhir',
                'pejabat_sk_terakhir'
            ]);

        return response()->json([
            'status' => 'success',
            'data' => $pegawai,
        ]);
    }

    /**
     * API AJAX detail pegawai lengkap dengan kalkulasi otomatis KGB
     */
    public function apiDetail($id)
    {
        $pegawai = Pegawai::findOrFail($id);

        // Kalkulasi Otomatis KGB:
        // 1. Masa Kerja Golongan Baru = MKG Lama + 2 Tahun
        $mkgBaruTahun = $pegawai->mkg_tahun_terakhir + 2;
        $mkgBaruBulan = $pegawai->mkg_bulan_terakhir;

        // 2. Gaji Pokok Baru sesuai PP No. 5 Tahun 2024
        $refGajiBaru = RefGajiPns::cariGaji($pegawai->golongan, $mkgBaruTahun);
        $gajiPokokBaru = $refGajiBaru ? $refGajiBaru->gaji_pokok : 0;

        // 3. TMT KGB Baru = TMT KGB Lama + 2 Tahun
        $tmtBaru = null;
        if ($pegawai->tmt_kgb_terakhir) {
            $tmtBaru = Carbon::parse($pegawai->tmt_kgb_terakhir)->addYears(2)->format('Y-m-d');
        }

        return response()->json([
            'status' => 'success',
            'pegawai' => $pegawai,
            'kalkulasi_kgb' => [
                'mkg_baru_tahun' => $mkgBaruTahun,
                'mkg_baru_bulan' => $mkgBaruBulan,
                'gaji_pokok_baru' => (float) $gajiPokokBaru,
                'gaji_pokok_baru_formatted' => 'Rp ' . number_format((float) $gajiPokokBaru, 0, ',', '.'),
                'tmt_kgb_baru' => $tmtBaru,
                'dasar_hukum' => $refGajiBaru ? $refGajiBaru->dasar_hukum : 'PP No. 5 Tahun 2024',
            ]
        ]);
    }
}

