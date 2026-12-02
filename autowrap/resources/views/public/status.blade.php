<x-layouts.public title="Status pesanan">
    <h1 class="text-3xl font-bold">Status pesanan</h1>
    <x-card class="mt-4">
        <h2 class="font-semibold">{{ $booking->service->name }} · {{ $booking->vehicle->plate_number }}</h2>
        <p>{{ $booking->stage->label() }}</p>
        <p>Perkiraan selesai {{ $booking->end_at->translatedFormat('j F, H:i') }} WIB</p>
    </x-card>
</x-layouts.public>
