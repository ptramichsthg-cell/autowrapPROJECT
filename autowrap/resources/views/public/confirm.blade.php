<x-layouts.public title="Konfirmasi pesanan">
    <div class="space-y-5">
        <h1 class="text-3xl font-bold">Pesanan tersimpan</h1>
        <x-booking-code :code="$booking->booking_code" />
        <x-card>
            <h2 class="font-bold">{{ $booking->service->name }} · {{ $booking->car_size->label() }}</h2>
            <p>{{ $booking->start_at->translatedFormat('l, j F') }} · {{ $booking->start_at->format('H:i') }}–{{ $booking->end_at->format('H:i') }} WIB</p>
            <div class="my-3 flex gap-1" aria-hidden="true">
                @foreach (App\Support\TimeHelper::slotsBetween($booking->start_at, $booking->end_at) as $slot)
                    <span class="h-3 min-w-0 flex-1 rounded bg-accent"></span>
                @endforeach
            </div>
            <p>{{ $booking->vehicle->plate_number }} · <x-money :amount="$booking->price" /> · Bayar di tempat</p>
        </x-card>
        @php($url = route('booking.status', $booking->tracking_token))
        <x-button :href="$url">Lihat status pesanan</x-button>
        <x-button variant="secondary" :href="'https://wa.me/'.$booking->customer->whatsapp.'?text='.rawurlencode($booking->booking_code.' '.$url)">Simpan tautan ke WhatsApp saya</x-button>
        <p>Ingin ubah jadwal atau batal? Hubungi kasir di WhatsApp {{ app(App\Support\BusinessSettings::class)->whatsapp() }}.</p>
    </div>
</x-layouts.public>
