<?php

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Service;
use App\Models\WorkArea;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\CustomerService;
use Illuminate\Validation\ValidationException;

it('menyediakan slot yang tepat berakhir saat tutup pada batas 30 hari', function () {
    $this->travelTo(jakarta('2026-12-01 08:00'));
    WorkArea::factory()->create();
    $service = Service::factory()->durationMinutes(120)->create();
    $service->prices()->create(['car_size' => 'kecil', 'price' => 175000]);
    $availability = app(AvailabilityService::class);
    $slots = $availability->getAvailableSlots($service->id, 'kecil', jakarta('2026-12-31'));
    expect(end($slots))->toMatchArray(['time' => '19:00', 'available' => true])
        ->and($availability->getAvailableSlots($service->id, 'kecil', jakarta('2027-01-01')))->toBe([]);
});

it('memeriksa seluruh interval pada area yang sama dan mendukung pengecualian pesanan', function () {
    $area = WorkArea::factory()->create();
    $booking = Booking::factory()->create(['work_area_id' => $area->id]);
    $booking->slots()->create(['work_area_id' => $area->id, 'slot_start' => '2026-12-02 10:30']);
    $availability = app(AvailabilityService::class);
    $start = jakarta('2026-12-02 10:00');
    $end = $start->addMinutes(31);
    expect($availability->findFreeArea($start, $end))->toBeNull()
        ->and($availability->findFreeArea($start, $end, $booking->id)->id)->toBe($area->id)
        ->and($availability->findFreeArea($start, $start->addMinutes(30))->id)->toBe($area->id);
});

it('mengenali penulisan alternatif nomor dan plat pelanggan', function () {
    $customers = app(CustomerService::class);
    $first = $customers->findOrCreate('Ayu', '0812 3456 7890', ' d  4321 aa ');
    $again = $customers->findOrCreate('Ayu', '+62-81234567890', 'D 4321 AA');
    expect($again->id)->toBe($first->id)
        ->and(Customer::sole()->whatsapp)->toBe('6281234567890');
});

it('membatalkan transaksi jika plat terdaftar pada pelanggan lain', function () {
    $this->travelTo(jakarta('2026-12-01 08:00'));
    WorkArea::factory()->create();
    $service = Service::factory()->create();
    $service->prices()->create(['car_size' => 'kecil', 'price' => 125000]);
    app(CustomerService::class)->findOrCreate('Ayu', '081234567890', 'D 4321 AA');
    $data = ['service_id' => $service->id, 'car_size' => 'kecil', 'date' => '2026-12-02', 'time' => '10:30',
        'name' => 'Lia', 'whatsapp' => '081211112222', 'plate_number' => 'D 4321 AA', 'consent_data' => true];
    expect(fn () => app(BookingService::class)->createBooking($data))->toThrow(ValidationException::class);
    $this->assertDatabaseCount('customers', 1);
    $this->assertDatabaseCount('bookings', 0);
    $this->assertDatabaseCount('booking_slots', 0);
});
