<?php

namespace App\Http\Requests\DailyTask;

use Illuminate\Foundation\Http\FormRequest;

class AttachDailyTaskLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'url'   => ['required', 'string', 'max:2048'],
            'label' => ['nullable', 'string', 'max:255'],
            'note'  => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'url.required' => 'URL link wajib diisi.',
            'url.max'      => 'URL maksimal 2048 karakter.',
        ];
    }
}
