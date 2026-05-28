<?php

namespace App\Http\Requests\Sales;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Bulk request untuk set target per karyawan di SATU bulan.
 *
 * Body:
 * {
 *   period_year, period_month,
 *   kpis: [...],
 *   targets: [
 *     { user_id, monthly_target_amount },
 *     ...
 *   ]
 * }
 *
 * Member-ids divalidasi ke proyek aktif (route binding {project}).
 */
class StoreUserTargetsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        /** @var Project|null $project */
        $project = $this->route('project');
        $memberIds = $project ? $project->users()->pluck('users.id')->all() : [];

        return [
            'period_year'           => ['required', 'integer', 'min:2020', 'max:2100'],
            'period_month'          => ['required', 'integer', 'min:1', 'max:12'],

            'targets'                       => ['required', 'array', 'min:1'],
            'targets.*.user_id'             => ['required', 'integer', Rule::in($memberIds)],
            'targets.*.monthly_target_amount' => ['required', 'numeric', 'min:0', 'max:99999999999999.99'],

            'kpis'                  => ['array', 'max:20'],
            'kpis.*.key'            => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/i'],
            'kpis.*.name'           => ['required_with:kpis.*', 'string', 'max:120'],
            'kpis.*.target_value'   => ['required_with:kpis.*', 'numeric', 'min:0'],
            'kpis.*.unit'           => ['nullable', 'string', 'max:30'],
            'kpis.*.weight'         => ['nullable', 'numeric', 'min:0.1', 'max:100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $targets = (array) $this->input('targets', []);
            $seen = [];
            foreach ($targets as $i => $row) {
                $uid = $row['user_id'] ?? null;
                if (! $uid) continue;
                if (isset($seen[$uid])) {
                    $v->errors()->add("targets.$i.user_id", 'Tiap karyawan hanya boleh satu target di bulan ini.');
                }
                $seen[$uid] = true;
            }
        });
    }

    public function messages(): array
    {
        return [
            'period_year.required'                        => 'Tahun periode wajib diisi.',
            'period_month.required'                       => 'Bulan periode wajib diisi.',
            'targets.required'                            => 'Minimal satu karyawan harus diberi target.',
            'targets.*.user_id.in'                        => 'Karyawan yang dipilih bukan anggota proyek ini.',
            'targets.*.monthly_target_amount.required'    => 'Target bulanan tiap karyawan wajib diisi.',
            'targets.*.monthly_target_amount.min'         => 'Target bulanan minimal 0.',
            'kpis.*.key.regex'                            => 'Key KPI hanya boleh huruf, angka, dan underscore.',
        ];
    }
}
