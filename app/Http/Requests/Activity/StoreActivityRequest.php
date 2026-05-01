<?php

namespace App\Http\Requests\Activity;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $project = $this->route('project');

        return [
            'title'       => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'target_date' => [
                'required', 'date',
                'after_or_equal:' . today()->subDays(7)->toDateString(),
            ],
            'assigned_to' => [
                'nullable', 'integer',
                Rule::exists('project_users', 'user_id')->where('project_id', $project->id),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'                 => 'Judul aktivitas wajib diisi.',
            'target_date.after_or_equal'     => 'Aktivitas untuk tanggal lampau hanya dibatasi 7 hari ke belakang.',
            'assigned_to.exists'             => 'Penanggung jawab tidak tergabung di proyek ini.',
        ];
    }
}
