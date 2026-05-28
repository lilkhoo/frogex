<?php

namespace App\Http\Requests\DailyTask;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDailyTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'min:2', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul tidak boleh kosong.',
            'title.min'      => 'Judul minimal 2 karakter.',
            'title.max'      => 'Judul maksimal 200 karakter.',
        ];
    }
}
