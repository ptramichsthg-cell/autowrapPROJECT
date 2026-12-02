<?php

namespace App\Services;

use App\Models\BookingSlot;
use App\Models\Service;
use App\Models\WorkArea;
use App\Support\BusinessSettings;
use App\Support\TimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class AvailabilityService
{
    public function __construct(private BusinessSettings $settings) {}

    public function offer(int $serviceId, string $size): Service
    {
        $service = Service::where('is_active', true)->with(['prices' => fn ($q) => $q->where('car_size', $size)])->find($serviceId);
        if (! $service || $service->prices->isEmpty()) {
            throw ValidationException::withMessages(['service_id' => 'Layanan dan ukuran ini belum tersedia.']);
        }

        return $service;
    }

    public function getAvailableSlots(int $serviceId, string $size, CarbonImmutable $date): array
    {
        return $this->day($this->offer($serviceId, $size), $date);
    }

    public function validDay(CarbonImmutable $date): bool
    {
        $today = now(TimeHelper::TIMEZONE)->startOfDay();

        return $date->startOfDay()->betweenIncluded($today, $today->copy()->addDays($this->settings->maxAdvanceDays()))
            && ! $this->settings->isClosedDay($date);
    }

    private function day(Service $service, CarbonImmutable $date): array
    {
        if (! $this->validDay($date)) {
            return [];
        }

        $areas = WorkArea::where('is_active', true)->orderBy('id')->pluck('id');
        $taken = [];
        $opening = TimeHelper::roundUpToSlot($this->settings->openAt($date));
        $closing = $this->settings->closeAt($date);
        foreach (BookingSlot::whereBetween('slot_start', [$opening, $closing])->get() as $slot) {
            $taken[$slot->work_area_id][$slot->slot_start->format('H:i')] = true;
        }
        $result = [];
        for ($time = $opening; $time->addMinutes($service->duration_minutes) <= $closing; $time = $time->addMinutes(TimeHelper::SLOT_MINUTES)) {
            if ($time <= now()) {
                continue;
            }
            $keys = array_map(fn ($t) => $t->format('H:i'), TimeHelper::slotsBetween($time, $time->addMinutes($service->duration_minutes)));
            $free = $areas->contains(fn ($id) => ! array_intersect($keys, array_keys($taken[$id] ?? [])));
            $result[] = ['date' => $date->toDateString(), 'time' => $time->format('H:i'), 'available' => $free];
        }

        return $result;
    }

    public function findFreeArea(CarbonImmutable $start, CarbonImmutable $end, ?int $excludeBookingId = null): ?WorkArea
    {
        return WorkArea::where('is_active', true)->whereDoesntHave('slots', fn ($q) => $q
            ->where('slot_start', '>=', TimeHelper::floorToSlot($start))->where('slot_start', '<', $end)
            ->when($excludeBookingId, fn ($q) => $q->where('booking_id', '!=', $excludeBookingId)))
            ->orderBy('id')->first();
    }

    public function nearestSlots(int $serviceId, string $size, CarbonImmutable $start, int $n = 3): array
    {
        $offer = $this->offer($serviceId, $size);
        $found = [];
        $limit = now()->startOfDay()->addDays($this->settings->maxAdvanceDays());
        for ($date = $start->startOfDay(); $date <= $limit && count($found) < $n; $date = $date->addDay()) {
            $available = array_filter($this->day($offer, $date), fn ($slot) => $slot['available']);
            $distance = fn ($slot) => abs($start->diffInMinutes($date->setTimeFromTimeString($slot['time'])));
            usort($available, fn ($a, $b) => $distance($a) <=> $distance($b));
            array_push($found, ...$available);
        }

        return array_slice($found, 0, $n);
    }
}
