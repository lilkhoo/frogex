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
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($this->input('type') === ManualRequestType::Sick->value && ! $this->hasFile('files')) {
                $v->errors()->add('files', 'Pengajuan sakit wajib menyertakan dokumen pendukung (surat dokter).');
            }
        });
    }
}
