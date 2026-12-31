<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveJenisPekerjaanRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150'],
            'jenis' => ['required', 'in:unit,non_unit'],
            'satuan' => ['sometimes', 'required', 'in:Unit,M2,M'],
            'nilai_borongan' => ['required', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'Nama pekerjaan', 'jenis' => 'Jenis pekerjaan', 'satuan' => 'Satuan pekerjaan', 'nilai_borongan' => 'Nilai borongan', 'keterangan' => 'Keterangan'];
    }

    public function messages(): array
    {
        return ['satuan.in' => 'Pilih Unit, M2, atau M.', 'required' => ':attribute wajib diisi.', 'numeric' => ':attribute harus berupa angka.', 'min' => ':attribute minimal :min.', 'max' => ':attribute melebihi batas :max.', 'decimal' => ':attribute maksimal 2 angka desimal.'];
    }
}
