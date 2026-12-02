<?php

namespace App\Http\Requests;

use App\Services\CustomerService;

class BookingRequest extends SlotRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->whatsapp)) {
            $this->merge(['whatsapp' => CustomerService::whatsapp($this->whatsapp)]);
        }
        if (is_string($this->plate_number)) {
            $this->merge(['plate_number' => CustomerService::plate($this->plate_number)]);
        }
    }

    public function rules(): array
    {
        return parent::rules() + [
            'form_id' => ['sometimes', 'uuid'],
            'time' => ['required', 'date_format:H:i'],
            'name' => ['required', 'string', 'max:100'],
            'whatsapp' => ['required', 'regex:/^628[0-9]{7,11}$/D'],
            'plate_number' => ['required', 'string', 'max:12', 'regex:/^[A-Z0-9]+(?: [A-Z0-9]+)*$/D'],
            'consent_data' => ['accepted'], 'consent_reminder' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'form_id.*' => 'Buka kembali formulir pemesanan.',
            'time.*' => 'Pilih jam yang tersedia.', 'name.*' => 'Isi nama Anda (maksimal 100 karakter).',
            'whatsapp.*' => 'Isi nomor WhatsApp Indonesia yang valid.',
            'plate_number.*' => 'Isi plat kendaraan, misalnya D 1234 ABC (maksimal 12 karakter).',
            'consent_data.*' => 'Persetujuan penggunaan data wajib diisi.', 'consent_reminder.*' => 'Periksa pilihan pengingat.',
        ];
    }
}
