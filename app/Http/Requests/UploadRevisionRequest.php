<?php

namespace App\Http\Requests;

use App\Models\Document;
use Illuminate\Foundation\Http\FormRequest;

class UploadRevisionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Hanya applicant yang bisa upload revisi
        if ($this->user()?->role !== 'applicant') {
            return false;
        }

        // Dokumen harus milik user yang login
        $document = $this->route('document');
        if (! ($document instanceof Document)) {
            $document = Document::find($document);
        }

        return $document && $document->uploaded_by === $this->user()?->id;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'file' => [
                'required',
                'file',
                'mimes:pdf',
                'max:51200', // 50 MB
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'File revisi wajib diunggah.',
            'file.file' => 'Upload harus berupa file yang valid.',
            'file.mimes' => 'File harus berformat PDF.',
            'file.max' => 'Ukuran file maksimal 50 MB.',
            'keterangan.max' => 'Keterangan maksimal 1000 karakter.',
        ];
    }
}
