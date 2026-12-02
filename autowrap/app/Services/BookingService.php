<?php

namespace App\Services;

use App\Exceptions\SlotTakenException;
use App\Models\Booking;
use App\Models\WorkArea;
use App\Support\BookingCodeGenerator;
use App\Support\BusinessSettings;
use App\Support\TimeHelper;
use App\Support\TokenGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(private AvailabilityService $availability, private CustomerService $customers, private BusinessSettings $settings) {}

    public function createBooking(array $data, ?string $formToken = null): Booking
    {
        $start = CarbonImmutable::parse($data['date'].' '.$data['time'], TimeHelper::TIMEZONE);
        if (! filter_var($data['consent_data'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            throw ValidationException::withMessages(['consent_data' => 'Persetujuan penggunaan data wajib diisi.']);
        }
        try {
            return DB::transaction(function () use ($start, $data, $formToken) {
                // Acquire locks before the first consistent read (MySQL REPEATABLE READ).
                WorkArea::where('is_active', true)->orderBy('id')->lockForUpdate()->get();
                if ($formToken !== null && ($previous = Booking::where('tracking_token', $formToken)->first())) {
                    return $previous;
                }
                $service = $this->availability->offer($data['service_id'], $data['car_size']);
                $end = $start->addMinutes($service->duration_minutes);
                if (! $this->availability->validDay($start) || $start <= now() || $start < $this->settings->openAt($start)
                    || $end > $this->settings->closeAt($start) || ! $start->equalTo(TimeHelper::floorToSlot($start))) {
                    throw ValidationException::withMessages(['time' => 'Pilih jam kosong dalam jam operasional dan periode pemesanan.']);
                }
                $area = $this->availability->findFreeArea($start, $end);
                if (! $area) {
                    throw new SlotTakenException;
                }
                $customer = $this->customers->findOrCreate($data['name'], $data['whatsapp'], $data['plate_number']);
                $vehicle = $customer->vehicles()->where('plate_number', CustomerService::plate($data['plate_number']))->sole();
                $customer->update(['consent_data' => true, 'consent_reminder' => (bool) ($data['consent_reminder'] ?? false)]);
                $booking = Booking::create([
                    'booking_code' => BookingCodeGenerator::next(), 'tracking_token' => $formToken ?? TokenGenerator::make32(),
                    'service_id' => $service->id, 'work_area_id' => $area->id, 'customer_id' => $vehicle->customer_id,
                    'vehicle_id' => $vehicle->id, 'price' => $service->prices->first()->price, 'car_size' => $data['car_size'],
                    'source' => 'online', 'start_at' => $start, 'end_at' => $end,
                ]);
                foreach (TimeHelper::slotsBetween($start, $end) as $slot) {
                    $booking->slots()->create(['work_area_id' => $area->id, 'slot_start' => $slot]);
                }
                $booking->stageLogs()->create(['to_stage' => 'menunggu', 'changed_at' => now()]);

                return $booking;
            }, 3);
        } catch (SlotTakenException) {
            throw new SlotTakenException($this->availability->nearestSlots($data['service_id'], $data['car_size'], $start));
        }
    }
}
