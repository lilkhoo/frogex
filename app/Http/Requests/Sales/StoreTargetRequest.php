<?php

namespace App\Http\Requests\Sales;

use Illuminate\Foundation\Http\FormRequest;

class StoreTargetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'period_year'           => ['required', 'integer', 'min:2020', 'max:2100'],
            'period_month'          => ['required', 'integer', 'min:1', 'max:12'],
            'monthly_target_amount' => ['required', 'numeric', 'min:0', 'max:99999999999999.99'],

            'kpis'                  => ['array', 'max:20'],
            'kpis.*.key'            => ['required_with:kpis.*', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/i'],
            'kpis.*.name'           => ['required_with:kpis.*', 'string', 'max:120'],
            'kpis.*.target_value'   => ['required_with:kpis.*', 'numeric', 'min:0'],
            'kpis.*.unit'           => ['nullable', 'string', 'max:30'],
            'kpis.*.weight'         => ['nullable', 'numeric', 'min:0.1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'period_year.required'           => 'Tahun periode wajib diisi.',
            'period_month.required'          => 'Bulan periode wajib diisi.',
            'monthly_target_amount.required' => 'Target bulanan wajib diisi.',
            'monthly_target_amount.min'      => 'Target bulanan harus ≥ 0.',
            'kpis.*.key.regex'               => 'Key KPI hanya boleh huruf, angka, dan underscore.',
        ];
    }
}
