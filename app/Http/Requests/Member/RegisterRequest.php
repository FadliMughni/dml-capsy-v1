<?php

namespace App\Http\Requests\Member;

use App\Support\WhatsAppNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** UC-07 — validasi registrasi member. */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'company' => ['nullable', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30', WhatsAppNumber::RULE],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'agree' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('Nama lengkap wajib diisi.'),
            'phone.required' => __('Nomor WhatsApp wajib diisi.'),
            'phone.regex' => __(WhatsAppNumber::MESSAGE),
            'email.required' => __('Email wajib diisi.'),
            'email.email' => __('Format email tidak valid.'),
            'email.unique' => __('Email ini sudah terdaftar. Silakan masuk, atau gunakan email lain.'),
            'password.required' => __('Password wajib diisi.'),
            'password.confirmed' => __('Konfirmasi password tidak sama.'),
            'password.min' => __('Password minimal 8 karakter.'),
            'password.letters' => __('Password harus mengandung huruf.'),
            'password.numbers' => __('Password harus mengandung angka.'),
            'agree.accepted' => __('Centang persetujuan terlebih dahulu.'),
        ];
    }

    public function attributes(): array
    {
        return ['name' => __('nama'), 'phone' => __('nomor WhatsApp'), 'company' => __('perusahaan')];
    }
}
