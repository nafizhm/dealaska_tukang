<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveProyekPaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'proyek_id' => ['required', 'integer', 'exists:proyeks,id'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jenis' => ['required', 'in:pembayaran,kasbon,retensi'],
            'jumlah' => ['required', 'numeric', 'min:0.01', 'max:9999999999999.99', 'decimal:0,2'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'bukti' => ['exclude_unless:jenis,kasbon', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }

    public function attributes(): array
    {
        return ['proyek_id' => 'Proyek', 'tanggal' => 'Tanggal', 'jenis' => 'Jenis transaksi', 'jumlah' => 'Jumlah', 'keterangan' => 'Keterangan', 'bukti' => 'Bukti kasbon'];
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'exists' => ':attribute tidak ditemukan.', 'in' => ':attribute tidak valid.', 'numeric' => ':attribute harus berupa angka.', 'min' => ':attribute minimal :min.', 'max' => ':attribute melebihi batas :max.', 'decimal' => ':attribute maksimal 2 angka desimal.', 'date_format' => ':attribute tidak valid.', 'bukti.mimes' => 'Bukti harus berupa JPG, PNG, WebP, atau PDF.', 'bukti.max' => 'Ukuran bukti maksimal 5 MB.'];
    }
}
