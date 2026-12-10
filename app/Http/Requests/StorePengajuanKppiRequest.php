<?php

namespace App\Http\Requests;

use App\Models\Pegawai;
use App\Models\RefAturanKppi;
use App\Models\User;
use App\Services\KppiRuleEngineService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePengajuanKppiRequest extends FormRequest
{
    public ?array $evaluationResult = null;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'pegawai_id' => ['required', 'integer', 'exists:pegawai,id'],
            'jenjang_ijazah_baru' => ['required', Rule::in(array_keys(RefAturanKppi::jenjangOptions()))],
            'nama_perguruan_tinggi' => ['required', 'string', 'max:255'],
            'program_studi' => ['required', 'string', 'max:255'],
            'akreditasi_prodi' => ['required', 'string', 'max:50'],
            'nomor_ijazah' => ['required', 'string', 'max:100'],
            'tanggal_ijazah' => ['required', 'date', 'before_or_equal:today'],
            'jenis_pembiayaan' => ['required', Rule::in(array_keys(RefAturanKppi::pembiayaanOptions()))],
            'nilai_skp_tahun_1' => ['required', Rule::in(KppiRuleEngineService::SKP_OPTIONS)],
            'nilai_skp_tahun_2' => ['required', Rule::in(KppiRuleEngineService::SKP_OPTIONS)],
            'pak_memenuhi' => ['nullable', 'boolean'],
            'uraian_tugas_ringkas' => ['nullable', 'string', 'max:3000'],
            'periode_tmt_usulan' => ['required', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'pegawai_id.required' => 'Pegawai wajib dipilih.',
            'jenjang_ijazah_baru.required' => 'Jenjang ijazah baru wajib dipilih.',
            'nama_perguruan_tinggi.required' => 'Nama perguruan tinggi / sekolah wajib diisi.',
            'program_studi.required' => 'Program studi / jurusan wajib diisi.',
            'akreditasi_prodi.required' => 'Akreditasi program studi wajib diisi.',
            'nomor_ijazah.required' => 'Nomor ijazah wajib diisi.',
            'tanggal_ijazah.required' => 'Tanggal ijazah wajib diisi.',
            'tanggal_ijazah.before_or_equal' => 'Tanggal ijazah tidak boleh melebihi tanggal hari ini.',
            'jenis_pembiayaan.required' => 'Jenis pembiayaan pendidikan wajib dipilih.',
            'nilai_skp_tahun_1.required' => 'Predikat SKP Tahun Ke-1 wajib dipilih.',
            'nilai_skp_tahun_2.required' => 'Predikat SKP Tahun Ke-2 wajib dipilih.',
            'periode_tmt_usulan.required' => 'Periode TMT usulan wajib dipilih.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $pegawai = Pegawai::find($this->input('pegawai_id'));
                if (!$pegawai) {
                    return;
                }

                $user = $this->user();
                if ($user instanceof User && !$user->isKppiStaff()) {
                    if (!$pegawai->user_id || (int) $pegawai->user_id !== (int) $user->id) {
                        $validator->errors()->add('pegawai_id', 'Anda hanya diperbolehkan membuat pengajuan KPPI untuk data pegawai milik Anda sendiri.');

                        return;
                    }
                }

                /** @var KppiRuleEngineService $engine */
                $engine = app(KppiRuleEngineService::class);
                $result = $engine->evaluate($pegawai, [
                    'jenjang_ijazah_baru' => $this->input('jenjang_ijazah_baru'),
                    'jenis_pembiayaan' => $this->input('jenis_pembiayaan'),
                    'nilai_skp_tahun_1' => $this->input('nilai_skp_tahun_1'),
                    'nilai_skp_tahun_2' => $this->input('nilai_skp_tahun_2'),
                    'pak_memenuhi' => $this->boolean('pak_memenuhi'),
                    'periode_tmt_usulan' => $this->input('periode_tmt_usulan'),
                ]);

                $this->evaluationResult = $result;

                if (!$result['eligible']) {
                    foreach ($result['errors'] as $err) {
                        $validator->errors()->add('eligibility', $err);
                    }
                }
            },
        ];
    }
}
