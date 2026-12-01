<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSystemSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('system-setting.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'midtrans_enabled' => ['nullable', 'boolean'],
            'midtrans_environment' => ['required', Rule::in(['sandbox', 'production'])],
            'midtrans_client_key' => ['nullable', 'string', 'max:255'],
            'midtrans_server_key' => ['nullable', 'string', 'max:255'],
            'midtrans_merchant_id' => ['nullable', 'string', 'max:255'],

            'qris_enabled' => ['nullable', 'boolean'],
            'qris_merchant_name' => ['nullable', 'string', 'max:255'],
            'qris_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
            'remove_qris_image' => ['nullable', 'boolean'],
            'qris_instructions' => ['nullable', 'string', 'max:1000'],

            'transfer_enabled' => ['nullable', 'boolean'],
            'transfer_bank_name' => ['nullable', 'string', 'max:100'],
            'transfer_account_number' => ['nullable', 'string', 'max:50'],
            'transfer_account_holder' => ['nullable', 'string', 'max:255'],
            'transfer_admin_whatsapp' => ['nullable', 'string', 'max:30'],
            'transfer_instructions' => ['nullable', 'string', 'max:1000'],

            'proof_max_kb' => ['required', 'integer', 'min:512', 'max:10240'],
            'payment_expiry_minutes' => ['required', 'integer', 'min:5', 'max:10080'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'image' => ':attribute harus berupa gambar.',
            'mimes' => 'Format :attribute tidak didukung.',
            'integer' => ':attribute harus berupa angka.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute maksimal :max.',
            'in' => 'Pilihan :attribute tidak valid.',
            'boolean' => ':attribute tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return [
            'midtrans_enabled' => 'Status Midtrans',
            'midtrans_environment' => 'Lingkungan Midtrans',
            'midtrans_client_key' => 'Client Key Midtrans',
            'midtrans_server_key' => 'Server Key Midtrans',
            'midtrans_merchant_id' => 'Merchant ID Midtrans',
            'qris_enabled' => 'Status QRIS Manual',
            'qris_merchant_name' => 'Nama Merchant QRIS',
            'qris_image' => 'Gambar QRIS',
            'qris_instructions' => 'Instruksi QRIS',
            'transfer_enabled' => 'Status Transfer Manual',
            'transfer_bank_name' => 'Nama Bank',
            'transfer_account_number' => 'Nomor Rekening',
            'transfer_account_holder' => 'Atas Nama Rekening',
            'transfer_admin_whatsapp' => 'WhatsApp Admin',
            'transfer_instructions' => 'Instruksi Transfer',
            'proof_max_kb' => 'Ukuran Maksimal Bukti',
            'payment_expiry_minutes' => 'Batas Waktu Pembayaran',
        ];
    }
}
