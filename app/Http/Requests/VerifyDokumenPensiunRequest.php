<?php

namespace App\Http\Requests;

use App\Models\DokumenPensiun;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyDokumenPensiunRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasRole(['admin', 'operator']);
    }

    public function rules(): array
    {
        return [
            'status_verifikasi' => ['required', Rule::in([DokumenPensiun::STATUS_VALID, DokumenPensiun::STATUS_REVISI])],
            'catatan_verifikator' => [
                Rule::requiredIf(fn () => $this->input('status_verifikasi') === DokumenPensiun::STATUS_REVISI),
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'status_verifikasi.required' => 'Status verifikasi wajib dipilih.',
            'catatan_verifikator.required' => 'Catatan wajib diisi bila dokumen berstatus REVISI.',
        ];
    }
}
