<x-layouts.public title="Pemesanan" wide>
    <h1 class="mb-5 text-3xl font-bold">Pesan layanan</h1>
    @if ($services->isEmpty())
        <p>Belum ada layanan aktif. Hubungi kami di WhatsApp.</p>
    @else
    <form x-data="booking(@js($services), @js($days), @js(route('booking.slots')))"
          class="lg:grid lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] lg:items-start lg:gap-6"
          method="POST" action="{{ route('booking.store') }}" @submit.prevent="submit($el)" novalidate>
        @csrf
        <input type="hidden" name="form_id" value="{{ Illuminate\Support\Str::uuid() }}">
        <fieldset :disabled="saving" class="min-w-0 space-y-5">
            <fieldset class="space-y-2">
                <legend class="text-xl font-semibold">Layanan</legend>
                @foreach ($services as $service)
                    <label class="flex touch items-center gap-3 rounded-control border border-line bg-surface-raised p-3">
                        <input type="radio" name="service_id" value="{{ $service->id }}" x-model="serviceId" @change="refresh()">
                        <span><strong>{{ $service->name }}</strong><br>{{ $service->duration_minutes }} menit · mulai <x-money :amount="$service->prices->min('price')" /></span>
                    </label>
                @endforeach
            </fieldset>
            <fieldset x-show="serviceId" x-cloak>
                <legend class="font-semibold">Ukuran mobil</legend>
                <div class="flex flex-wrap gap-2">
                @foreach (App\Enums\CarSize::cases() as $size)
                    <label class="touch flex items-center gap-1 rounded-control border p-2">
                        <input type="radio" name="car_size" value="{{ $size->value }}" x-model="size" @change="refresh()"
                            :disabled="!service?.prices.some(p => p.car_size === '{{ $size->value }}')">{{ $size->label() }}
                    </label>
                @endforeach
                </div>
            </fieldset>
            <fieldset x-show="price" x-cloak class="min-w-0">
                <legend class="font-semibold">Tanggal pengerjaan</legend>
                <div class="my-2 flex gap-2 overflow-x-auto">
                    @foreach (array_slice($days, 0, 7) as $day)
                        <button type="button" class="touch shrink-0 rounded-control border px-3" @disabled($day['closed'])
                            :aria-pressed="date === '{{ $day['value'] }}'" @click="selectDay('{{ $day['value'] }}')">{{ $day['label'] }} {{ $day['closed'] ? '· Tutup' : '' }}</button>
                    @endforeach
                </div>
                <label>Pilih tanggal lain
                    <select name="date" x-model="date" @change="refresh()" class="touch rounded-control border p-2">
                        <option value="">Pilih tanggal</option>
                        @foreach ($days as $day)
                            <option value="{{ $day['value'] }}" @disabled($day['closed'])>{{ $day['label'] }} {{ $day['closed'] ? '· Tutup' : '' }}</option>
                        @endforeach
                    </select>
                </label>
            </fieldset>
            <fieldset x-show="date && price" x-cloak>
                <legend class="font-semibold">Jam mulai (WIB)</legend>
                <p x-show="loading" role="status" class="animate-pulse rounded bg-surface-sunken p-3">Memuat jam kosong…</p>
                <div class="grid grid-cols-3 gap-2 sm:grid-cols-6">
                    <template x-for="slot in slots" :key="slot.time">
                        <label class="touch flex items-center justify-center gap-1 rounded-control border px-1 text-sm"
                            :class="!slot.available ? 'slot-full' : (time === slot.time ? 'bg-accent' : '')">
                            <input type="radio" name="time" class="sr-only" :value="slot.time" x-model="time" :disabled="!slot.available">
                            <span x-text="slot.time + (slot.available ? '' : ' Penuh')"></span>
                        </label>
                    </template>
                </div>
            </fieldset>
            <div x-show="message" x-cloak class="rounded-control border border-control p-3">
                <p role="alert" x-text="message"></p>
                <button x-show="!suggestions.length && !time" type="button" class="touch underline" @click="refresh()">Muat ulang jam</button>
                <template x-for="slot in suggestions" :key="slot.date + slot.time">
                    <button type="button" class="touch m-1 rounded-control border p-2" @click="selectSuggestion(slot)" x-text="slot.date + ' · ' + slot.time"></button>
                </template>
            </div>
            <fieldset x-show="time" x-cloak class="space-y-3">
                <legend class="font-semibold">Data pemesan</legend>
                @foreach (['name' => ['Nama', 'Nama lengkap'], 'whatsapp' => ['Nomor WhatsApp (+62)', '81234567890'], 'plate_number' => ['Plat nomor', 'D 1234 ABC']] as $key => [$label, $placeholder])
                    <div>
                        <x-input :name="$key" :label="$label" :placeholder="$placeholder" :inputmode="$key === 'whatsapp' ? 'tel' : 'text'" :autocapitalize="$key === 'plate_number' ? 'characters' : 'words'" x-bind:aria-invalid="!!errors.{{ $key }}" aria-describedby="{{ $key }}-error" />
                        <p class="text-danger" id="{{ $key }}-error" x-text="errors.{{ $key }}?.[0]"></p>
                    </div>
                @endforeach
                <label class="flex touch items-center gap-2"><input name="consent_data" type="checkbox" value="1" x-model="consent">Saya setuju 317 Autowrap memakai nama, nomor WhatsApp, dan plat nomor saya untuk melayani pesanan ini.</label>
                <label class="flex touch items-center gap-2"><input name="consent_reminder" type="checkbox" value="1">Kirimi saya pengingat perawatan lewat WhatsApp (opsional).</label>
            </fieldset>
        </fieldset>
        <aside x-show="price" x-cloak class="sticky bottom-0 mt-5 space-y-1 rounded-control border bg-surface-raised p-3 lg:top-4 lg:mt-0">
            <p class="font-semibold" x-text="[service?.name, price, time].filter(Boolean).join(' · ')"></p>
            <p x-show="!time || !consent" class="text-sm">Pilih jam dan centang persetujuan untuk memesan.</p>
            <x-button type="submit" x-bind:disabled="saving || !time || !consent"><span x-text="saving ? 'Menyimpan…' : 'Pesan'"></span></x-button>
        </aside>
    </form>
    @endif
</x-layouts.public>
