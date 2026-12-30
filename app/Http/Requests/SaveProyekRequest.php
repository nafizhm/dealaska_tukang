<?php

namespace App\Http\Requests;

use App\Models\JenisPekerjaan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProyekRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (JenisPekerjaan::find($this->integer('jenis_pekerjaan_id'))?->jenis === 'non_unit') {
            $this->merge(['lokasi_id' => null, 'kavling_id' => null]);
        }
    }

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
        $isUnit = JenisPekerjaan::find($this->integer('jenis_pekerjaan_id'))?->jenis === 'unit';

        return [
            'tgl_mulai' => ['required', 'date_format:Y-m-d'],
            'jenis_pekerjaan_id' => ['required', 'integer', 'exists:jenis_pekerjaans,id'],
            'lokasi_id' => [Rule::requiredIf($isUnit), 'nullable', 'integer', 'exists:lokasi_kavling,id'],
            'kavling_id' => [Rule::requiredIf($isUnit), 'nullable', 'integer', Rule::exists('kavling_peta', 'id')->where('id_lokasi', $this->integer('lokasi_id'))],
            'tukang_id' => ['required', 'integer', 'exists:tukangs,id'],
            'tukang_lain' => ['nullable', 'string', 'max:255'],
            'nilai_proyek' => ['required', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'pembayaran_persen' => [$this->isMethod('POST') ? 'exclude' : 'sometimes', 'required', 'numeric', 'between:0,100', 'decimal:0,2'],
            'pengerjaan_persen' => [$this->isMethod('POST') ? 'exclude' : 'prohibited'],
        ];
    }

    public function attributes(): array
    {
        return ['tgl_mulai' => 'Tanggal mulai', 'jenis_pekerjaan_id' => 'Jenis pekerjaan', 'lokasi_id' => 'Lokasi', 'kavling_id' => 'Kavling', 'tukang_id' => 'Tukang utama', 'tukang_lain' => 'Tukang lain', 'nilai_proyek' => 'Nilai proyek', 'pembayaran_persen' => 'Pembayaran', 'pengerjaan_persen' => 'Pengerjaan'];
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'exists' => ':attribute tidak ditemukan.', 'numeric' => ':attribute harus berupa angka.', 'min' => ':attribute minimal :min.', 'max' => ':attribute maksimal :max.', 'between' => ':attribute harus antara :min dan :max persen.', 'date_format' => 'Tanggal mulai tidak valid.', 'decimal' => ':attribute maksimal 2 angka desimal.', 'pengerjaan_persen.prohibited' => 'Catat progres melalui halaman Progres & riwayat agar masuk riwayat.'];
    }
}
