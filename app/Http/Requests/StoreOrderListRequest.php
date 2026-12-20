<?php

namespace App\Http\Requests;

use App\Models\InquiryItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi kiriman Daftar Permintaan (Letter of Interest). Semua data kontak opsional. */
class StoreOrderListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:150'],
            'company' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],

            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('is_active', true)],
            'items.*.name' => ['nullable', 'string', 'max:200', 'required_without:items.*.product_id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'items.*.unit' => ['nullable', 'string', Rule::in(InquiryItem::UNITS)],
            'items.*.size' => ['nullable', 'string', 'max:150'],
            'items.*.variant' => ['nullable', 'string', 'max:150'],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.email' => __('Format email belum benar. Kosongkan saja bila tidak ingin mengisi.'),
            'items.required' => __('Daftar Permintaan masih kosong. Tambahkan minimal satu produk.'),
            'items.min' => __('Daftar Permintaan masih kosong. Tambahkan minimal satu produk.'),
            'items.max' => __('Maksimal 50 produk dalam satu permintaan.'),
            'items.*.product_id.exists' => __('Salah satu produk sudah tidak tersedia di katalog. Hapus produk tersebut lalu kirim ulang.'),
            'items.*.name.required_without' => __('Nama produk custom wajib diisi.'),
            'items.*.quantity.required' => __('Jumlah wajib diisi (minimal 1).'),
            'items.*.quantity.min' => __('Jumlah minimal 1.'),
            'items.*.quantity.integer' => __('Jumlah harus berupa angka bulat.'),
            'items.*.unit.in' => __('Satuan tidak dikenal.'),
        ];
    }
}
