<?php

namespace App\Http\Requests;

use App\Models\InquiryItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * FR-07 — validasi formulir Tanya Ketersediaan: kolom wajib, format nomor WhatsApp / email,
 * dan jumlah berupa angka lebih dari nol.
 */
class StoreInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => preg_replace('/[\s\-().]/', '', (string) $this->input('phone')),
            'email' => trim((string) $this->input('email')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'company' => ['nullable', 'string', 'max:150'],
            'phone' => ['required', 'string', 'regex:/^(\+?62|0)8[0-9]{7,13}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('is_active', true)],
            'product_name' => ['required_without:product_id', 'nullable', 'string', 'max:200'],
            'size' => ['nullable', 'string', 'max:150'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'unit' => ['required', 'string', Rule::in(InquiryItem::UNITS)],
            'variant' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1500'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('Nama lengkap / PIC wajib diisi.'),
            'phone.required' => __('Nomor WhatsApp wajib diisi agar Tim Marketing dapat menindaklanjuti.'),
            'phone.regex' => __('Format nomor WhatsApp belum benar. Contoh: 081234567890.'),
            'email.email' => __('Format email belum benar.'),
            'product_id.exists' => __('Produk sudah tidak tersedia di katalog. Pilih produk lain atau tulis sebagai produk custom.'),
            'product_name.required_without' => __('Pilih produk dari katalog atau tuliskan nama produk custom.'),
            'quantity.required' => __('Jumlah wajib diisi (minimal 1).'),
            'quantity.integer' => __('Jumlah harus berupa angka bulat.'),
            'quantity.min' => __('Jumlah minimal 1.'),
            'unit.in' => __('Satuan tidak dikenal.'),
        ];
    }
}
