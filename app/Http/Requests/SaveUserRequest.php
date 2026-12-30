<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class SaveUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-users') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:100', 'alpha_dash:ascii', Rule::unique('users')->ignore($this->route('user'))],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($this->route('user'))],
            'role' => ['required', Rule::in(['admin', 'user', 'mandor'])],
            'password' => [$this->isMethod('POST') ? 'required' : 'nullable', 'string', 'max:255', Password::min(8)->mixedCase()->numbers(), 'confirmed'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->route('user')?->is($this->user()) && $this->input('role') !== 'admin') {
                $validator->errors()->add('role', 'Peran admin akun yang sedang digunakan tidak dapat diubah.');
            }
        }];
    }

    public function attributes(): array
    {
        return ['name' => 'nama lengkap', 'email' => 'email', 'role' => 'peran', 'password' => 'kata sandi'];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh pengguna lain.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sesuai.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.mixed' => 'Kata sandi harus mengandung huruf besar dan kecil.',
            'password.numbers' => 'Kata sandi harus mengandung angka.',
            'role.in' => 'Pilih peran yang tersedia.',
            'max' => ':attribute melebihi batas :max karakter.',
        ];
    }
}
