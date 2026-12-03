<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadDokumenKppiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'mimes:pdf',
                'mimetypes:application/pdf',
                'max:2048', // Maksimal 2 MB
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Berkas PDF wajib dipilih sebelum diunggah.',
            'file.mimes' => 'Format dokumen wajib berupa berkas PDF (.pdf).',
            'file.mimetypes' => 'Tipe MIME berkas harus application/pdf.',
            'file.max' => 'Ukuran berkas PDF tidak boleh melebihi 2 MB.',
        ];
    }
}
