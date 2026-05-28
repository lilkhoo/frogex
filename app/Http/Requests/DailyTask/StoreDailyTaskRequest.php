<?php

namespace App\Http\Requests\DailyTask;

use Illuminate\Foundation\Http\FormRequest;

class StoreDailyTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:2', 'max:200'],
            /* Tanggal optional — kosong = hari ini. Tidak boleh masa lalu. */
            'date'  => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'          => 'Judul task wajib diisi.',
            'title.min'                => 'Judul minimal 2 karakter.',
            'title.max'                => 'Judul maksimal 200 karakter.',
            'date.date_format'         => 'Tanggal harus YYYY-MM-DD.',
            'date.after_or_equal'      => 'Tidak bisa menambah task untuk tanggal lampau.',
        ];
    }
}
