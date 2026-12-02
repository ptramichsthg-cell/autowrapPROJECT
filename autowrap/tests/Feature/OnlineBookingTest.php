<?php

use App\Models\Booking;
use App\Models\Holiday;
use App\Models\Service;
use App\Models\WorkArea;
use App\Services\AvailabilityService;
use App\Support\BusinessSettings;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo(jakarta('2026-12-01 09:00'));
    $this->area = WorkArea::factory()->create();
    $this->service = Service::factory()->durationMinutes(91)->create();
    $this->service->prices()->create(['car_size' => 'kecil', 'price' => 250000]);
    $this->data = [
        'service_id' => $this->service->id, 'car_size' => 'kecil', 'date' => '2026-12-02', 'time' => '10:00',
        'name' => 'Dina', 'whatsapp' => '+62 812-34567890', 'plate_number' => 'd  1234 abc', 'consent_data' => '1',
    ];
});

it('menyimpan pesanan, harga, persetujuan, kendaraan dan riwayat secara utuh', function () {
    $this->get('/')->assertOk()->assertSee($this->service->name);
    $this->get('/booking')->assertOk()->assertSee('Ukuran mobil');
    $response = $this->postJson('/booking', $this->data)->assertCreated();
    $booking = Booking::sole();
    expect($booking->slots()->count())->toBe(4)
        ->and($booking->stageLogs()->sole()->to_stage->value)->toBe('menunggu')
        ->and($booking->end_at->format('H:i'))->toBe('11:31')
        ->and($booking->customer->consent_data)->toBeTrue()
        ->and($booking->customer->consent_reminder)->toBeFalse()
        ->and($booking->vehicle->plate_number)->toBe('D 1234 ABC')
        ->and($booking->work_area_id)->toBe($this->area->id);
    $this->service->prices()->update(['price' => 300000]);
    $this->get($response->json('url'))->assertOk()->assertSee('Rp250.000')->assertSee($booking->booking_code);
    $this->get('/status/'.$booking->tracking_token)->assertOk()->assertSee('Menunggu');
    $this->app['session']->flush();
    $this->get($response->json('url'))->assertNotFound();
    $this->postJson('/booking', array_replace($this->data, ['time' => '12:00', 'whatsapp' => '081234567890']))->assertCreated();
    $this->assertDatabaseCount('customers', 1);
    $this->assertDatabaseCount('vehicles', 1);
});

it('mengembalikan konfirmasi yang sama saat formulir dikirim ulang', function () {
    $data = $this->data + ['form_id' => (string) Str::uuid()];
    $url = $this->postJson('/booking', $data)->assertCreated()->json('url');
    $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());
    $this->postJson('/booking', $data)->assertCreated()->assertJsonPath('url', $url);
    $this->assertDatabaseCount('bookings', 1);
});

it('memberikan tiga saran terdekat saat bentrok dan memilih area aktif pertama yang cukup', function () {
    $this->postJson('/booking', $this->data)->assertCreated();
    $response = $this->postJson('/booking', $this->data)->assertConflict()->assertJsonCount(3, 'suggestions');
    expect($response->json('suggestions.0.time'))->toBe('08:00');
    $this->assertDatabaseCount('bookings', 1);
    $this->assertDatabaseCount('booking_slots', 4);
    WorkArea::factory()->inactive()->create();
    $second = WorkArea::factory()->create();
    $this->postJson('/booking', $this->data)->assertCreated();
    expect(Booking::latest('id')->first()->work_area_id)->toBe($second->id);
});

it('menolak data kosong, tanggal di luar periode, jam lewat, libur dan selesai setelah tutup', function () {
    $this->postJson('/booking', [])->assertUnprocessable()->assertJsonValidationErrors(array_keys($this->data));
    foreach ([['date' => '2027-01-01'], ['time' => '19:30'], ['time' => '09:15'], ['car_size' => 'besar'], ['date' => '2026-12-01', 'time' => '09:00']] as $invalid) {
        $this->postJson('/booking', array_replace($this->data, $invalid))->assertUnprocessable();
    }
    $slots = app(AvailabilityService::class)->getAvailableSlots($this->service->id, 'kecil', jakarta('2026-12-01'));
    expect($slots[0]['time'])->toBe('09:30')->and(end($slots)['time'])->toBe('19:00');
    Holiday::create(['date' => $this->data['date'], 'note' => 'Libur']);
    $this->postJson('/booking', $this->data)->assertUnprocessable();
    app(BusinessSettings::class)->set('closed_weekdays', '4');
    $this->getJson('/booking/slots?'.http_build_query($this->data))->assertOk()->assertJsonCount(0, 'slots')->assertJsonPath('suggestions.0.date', '2026-12-04');
    $this->assertDatabaseCount('bookings', 0);
});
