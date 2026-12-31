<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveTukangRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9][0-9() .-]{5,29}$/'],
            'no_rek_dana' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', Rule::in(['aktif', 'non_aktif'])],
            'jenis' => ['sometimes', 'required', Rule::in(['harian', 'borongan'])],
            'gaji_per_hari' => ['nullable', 'required_if:jenis,harian', 'integer', 'between:0,1000000000'],
        ];
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'max' => ':attribute maksimal :max karakter.', 'phone.regex' => 'Nomor telepon tidak valid.', 'status.in' => 'Pilih status aktif atau non aktif.', 'jenis.in' => 'Pilih jenis Harian atau Borongan.'];
    }

    public function attributes(): array
    {
        return ['name' => 'Nama', 'phone' => 'No telp', 'no_rek_dana' => 'No rek / Dana', 'address' => 'Alamat', 'status' => 'Status', 'gaji_per_hari' => 'Gaji per hari', 'jenis' => 'Jenis tukang'];
    }
}
