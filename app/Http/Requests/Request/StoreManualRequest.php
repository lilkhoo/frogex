<?php

namespace App\Http\Requests\Request;

use App\Enums\ManualRequestType;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreManualRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'type'                 => ['required', Rule::in(ManualRequestType::values())],
            'target_date'          => [
                'required', 'date',
                'after_or_equal:' . today()->subDays(7)->toDateString(),
                'before_or_equal:' . today()->addDays(30)->toDateString(),
            ],
            'reason'               => ['required', 'string', 'max:1000'],
            'correction_check_in'  => ['nullable', 'date_format:H:i', 'required_if:type,correction'],
            'correction_check_out' => ['nullable', 'date_format:H:i', 'after:correction_check_in'],
            'files'                => ['array', 'max:5'],
            'files.*'              => ['file', 'max:10240', 'mimes:jpg,jpeg,png,pdf'],

            // BRD FR-004: support multiple link attachments dicampur dengan file.
            'links'                => ['array', 'max:5'],
            'links.*.url'          => ['required_with:links.*', 'string', 'max:2048'],
            'links.*.label'        => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'target_date.after_or_equal'  => 'Pengajuan retroaktif maksimal 7 hari ke belakang.',
            'target_date.before_or_equal' => 'Pengajuan tidak boleh lebih dari 30 hari ke depan.',
            'reason.required'             => 'Alasan wajib diisi.',
            'correction_check_in.required_if' => 'Jam check-in koreksi wajib diisi untuk tipe Koreksi.',
            'files.*.mimes'               => 'Format dokumen yang diterima: JPG, PNG, PDF.',
            'files.*.max'                 => 'Ukuran file maksimal 10MB.',
            'links.*.url.required_with'   => 'URL link wajib diisi jika baris link ditambahkan.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $hasFiles = $this->hasFile('files');
            $hasLinks = is_array($this->input('links')) && count(array_filter(
                $this->input('links'),
                fn ($r) => is_array($r) && ! empty($r['url'])
            )) > 0;

            if ($this->input('type') === ManualRequestType::Sick->value && ! $hasFiles && ! $hasLinks) {
                $v->errors()->add('files', 'Pengajuan sakit wajib menyertakan dokumen pendukung (surat dokter / link cloud).');
            }
        });
    }
}
