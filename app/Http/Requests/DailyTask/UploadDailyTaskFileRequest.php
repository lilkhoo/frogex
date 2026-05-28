<?php

namespace App\Http\Requests\DailyTask;

use Illuminate\Foundation\Http\FormRequest;

class UploadDailyTaskFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'File attachment wajib dipilih.',
            'file.max'      => 'Ukuran file maksimal 10MB.',
            'file.mimes'    => 'Format yang diterima: JPG, PNG, PDF, DOC, DOCX, XLS, XLSX.',
        ];
    }
}
