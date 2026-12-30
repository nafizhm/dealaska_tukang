<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreProyekProgressRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update-progress') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'pengerjaan_persen' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
            'from_project_detail' => ['sometimes', 'boolean'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'photo_paths' => ['nullable', 'array', 'max:10'],
            'photo_paths.*' => ['required', 'string', 'max:1024'],
        ];
    }

    public function messages(): array
    {
        return [
            'pengerjaan_persen.required' => 'Isi persentase progres pengerjaan saat ini.',
            'pengerjaan_persen.numeric' => 'Persentase progres harus berupa angka.',
            'pengerjaan_persen.between' => 'Persentase progres harus antara 0 dan 100.',
            'pengerjaan_persen.decimal' => 'Persentase progres maksimal 2 angka desimal.',
            'photos.array' => 'Foto progres harus berupa daftar foto.',
            'photos.max' => 'Maksimal 10 foto dalam satu laporan.',
            'photos.*.image' => 'File harus berupa foto.',
            'photos.*.mimes' => 'Gunakan foto JPG, PNG, atau WebP.',
            'photos.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
        ];
    }
}
