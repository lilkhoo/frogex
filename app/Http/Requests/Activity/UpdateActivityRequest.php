<?php

namespace App\Http\Requests\Activity;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateActivityRequest extends FormRequest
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
            'target_date' => ['required', 'date'],
            'assigned_to' => [
                'nullable', 'integer',
                Rule::exists('project_users', 'user_id')->where('project_id', $project->id),
            ],
        ];
    }
}
