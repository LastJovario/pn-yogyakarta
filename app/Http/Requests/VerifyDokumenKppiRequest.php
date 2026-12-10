<?php

namespace App\Http\Requests;

use App\Models\DokumenPengajuan;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyDokumenKppiRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasRole(['admin', 'operator']);
    }

    public function rules(): array
    {
        return [
            'status_verifikasi' => ['required', Rule::in([DokumenPengajuan::STATUS_VALID, DokumenPengajuan::STATUS_REVISI])],
            'catatan_verifikator' => [
                Rule::requiredIf(fn () => $this->input('status_verifikasi') === DokumenPengajuan::STATUS_REVISI),
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'status_verifikasi.required' => 'Status verifikasi dokumen wajib dipilih.',
            'catatan_verifikator.required' => 'Catatan revisi wajib diisi apabila dokumen berstatus REVISI.',
        ];
    }
}
