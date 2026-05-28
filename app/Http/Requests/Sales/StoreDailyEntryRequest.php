<?php

namespace App\Http\Requests\Sales;

use Illuminate\Foundation\Http\FormRequest;

class StoreDailyEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'date'   => [
                'required', 'date',
                'after_or_equal:' . today()->subDays(7)->toDateString(),
                'before_or_equal:' . today()->toDateString(),
            ],
            'amount' => ['required', 'numeric', 'min:0', 'max:99999999999999.99'],
            'notes'  => ['nullable', 'string', 'max:500'],

            'kpis'                 => ['array', 'max:20'],
            'kpis.*.key'           => ['required_with:kpis.*', 'string', 'max:60'],
            'kpis.*.actual_value'  => ['required_with:kpis.*', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.after_or_equal'  => 'Input retroaktif maksimal 7 hari ke belakang.',
            'date.before_or_equal' => 'Tidak bisa input untuk tanggal di masa depan.',
            'amount.required'      => 'Jumlah sales wajib diisi (bisa 0).',
        ];
    }
}
