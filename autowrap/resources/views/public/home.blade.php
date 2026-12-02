<x-layouts.public title="Beranda">
    <h1 class="text-3xl font-bold">Layanan 317 Autowrap</h1>
    <div class="my-6 space-y-3">
        @forelse ($services as $service)
            <x-card>
                <h2 class="font-semibold">{{ $service->name }}</h2>
                <p>{{ $service->duration_minutes }} menit · Mulai <x-money :amount="$service->prices->min('price')" /></p>
            </x-card>
        @empty
            <p>Belum ada layanan aktif. Hubungi kami di WhatsApp.</p>
        @endforelse
    </div>
    @if ($services->isNotEmpty())
        <x-button :href="route('booking.form')">Booking sekarang</x-button>
    @endif
    <x-slot:footer><a class="touch inline-flex items-center text-action underline" href="{{ route('login', [], false) }}">Masuk staf</a></x-slot:footer>
</x-layouts.public>
