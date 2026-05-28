<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;

class BreakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'latitude'  => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy'  => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'latitude.required'  => 'Lokasi GPS belum terdeteksi. Pastikan izin lokasi aktif.',
            'longitude.required' => 'Lokasi GPS belum terdeteksi. Pastikan izin lokasi aktif.',
        ];
    }
}
