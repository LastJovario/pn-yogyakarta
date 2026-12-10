<?php

namespace App\Http\Requests;

use App\Models\KeluargaPensiun;
use App\Models\Pegawai;
use App\Models\PengajuanPensiun;
use App\Models\User;
use App\Services\PensiunRuleEngineService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePengajuanPensiunRequest extends FormRequest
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
            'jenis_pensiun' => ['required', Rule::in(array_keys(PengajuanPensiun::jenisOptions()))],
            'tmt_pensiun' => ['nullable', 'date'],
            'alamat_setelah_pensiun' => ['required', 'string', 'max:1000'],
            'nomor_rekening_taspen' => ['required', 'string', 'max:60'],
            'nama_bank_taspen' => ['nullable', 'string', 'max:100'],
            'alasan_pengajuan' => [
                Rule::requiredIf(fn () => $this->input('jenis_pensiun') === PengajuanPensiun::JENIS_APS),
                'nullable',
                'string',
                'max:2000',
            ],
            'keluarga' => ['nullable', 'array'],
            'keluarga.*.hubungan' => ['required_with:keluarga', Rule::in([
                KeluargaPensiun::HUBUNGAN_ISTRI,
                KeluargaPensiun::HUBUNGAN_SUAMI,
                KeluargaPensiun::HUBUNGAN_ANAK,
            ])],
            'keluarga.*.nama' => ['required_with:keluarga', 'string', 'max:255'],
            'keluarga.*.tanggal_lahir' => ['required_with:keluarga', 'date'],
            'keluarga.*.tanggal_nikah' => ['nullable', 'date'],
            'keluarga.*.pekerjaan_sekolah' => ['nullable', 'string', 'max:150'],
            'keluarga.*.masih_sekolah' => ['nullable', 'boolean'],
            'keluarga.*.belum_menikah' => ['nullable', 'boolean'],
            'keluarga.*.status_tunjangan' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'pegawai_id.required' => 'Pegawai wajib dipilih.',
            'jenis_pensiun.required' => 'Jenis pensiun wajib dipilih.',
            'alamat_setelah_pensiun.required' => 'Alamat tempat tinggal setelah pensiun wajib diisi.',
            'nomor_rekening_taspen.required' => 'Nomor rekening pembayaran Taspen wajib diisi.',
            'alasan_pengajuan.required' => 'Alasan pengajuan wajib diisi untuk Pensiun Atas Permintaan Sendiri (APS).',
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
                if ($user instanceof User && !$user->isPensiunStaff()) {
                    if (!$pegawai->user_id || (int) $pegawai->user_id !== (int) $user->id) {
                        $validator->errors()->add('pegawai_id', 'Anda hanya dapat mengajukan pensiun untuk data pegawai milik Anda sendiri.');

                        return;
                    }
                }

                /** @var PensiunRuleEngineService $engine */
                $engine = app(PensiunRuleEngineService::class);
                $result = $engine->validateEligibility($pegawai, (string) $this->input('jenis_pensiun'), [
                    'tmt_pensiun' => $this->input('tmt_pensiun'),
                    'alasan_pengajuan' => $this->input('alasan_pengajuan'),
                    'keluarga' => $this->input('keluarga', []),
                ]);

                $this->evaluationResult = $result;

                if (!$result['eligible']) {
                    if ($result['status_evaluasi'] === 'REVIEW_MANUAL') {
                        $validator->errors()->add(
                            'eligibility',
                            'Aturan BUP untuk jabatan pegawai ini berstatus REVIEW_MANUAL. Administrator kepegawaian harus memvalidasi dasar hukum BUP sebelum pengajuan dapat disimpan.'
                        );
                    }

                    foreach ($result['errors'] as $err) {
                        $validator->errors()->add('eligibility', $err);
                    }
                }
            },
        ];
    }
}
