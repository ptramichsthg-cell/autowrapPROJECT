<?php

namespace App\Http\Requests;

use App\Enums\CarSize;
use App\Support\BusinessSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SlotRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'service_id' => ['required', 'integer', 'min:1'],
            'car_size' => ['required', Rule::in(CarSize::values())],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.now()->addDays(app(BusinessSettings::class)->maxAdvanceDays())->toDateString()],
        ];
    }

    public function messages(): array
    {
        return [
            'service_id.*' => 'Pilih layanan yang tersedia.', 'car_size.*' => 'Pilih ukuran mobil.',
            'date.*' => 'Pilih tanggal dalam periode pemesanan.',
        ];
    }
}
