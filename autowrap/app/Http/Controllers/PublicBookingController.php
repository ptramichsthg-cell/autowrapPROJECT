<?php

namespace App\Http\Controllers;

use App\Exceptions\SlotTakenException;
use App\Http\Requests\BookingRequest;
use App\Http\Requests\SlotRequest;
use App\Models\Booking;
use App\Models\Holiday;
use App\Models\Service;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Support\BusinessSettings;
use Carbon\CarbonImmutable;

class PublicBookingController extends Controller
{
    private function catalog()
    {
        return Service::where('is_active', true)->has('prices')->with('prices')->orderBy('name')->get();
    }

    public function home()
    {
        return view('public.home', ['services' => $this->catalog()]);
    }

    public function form(BusinessSettings $settings)
    {
        $today = CarbonImmutable::today();
        $last = $today->addDays($settings->maxAdvanceDays());
        $holidays = Holiday::whereBetween('date', [$today, $last])->get()->map(fn ($h) => $h->date->toDateString())->all();
        $days = [];
        for ($date = $today; $date <= $last; $date = $date->addDay()) {
            $days[] = ['value' => $date->toDateString(), 'label' => $date->translatedFormat('D j M'),
                'closed' => in_array($date->dayOfWeek, $settings->closedWeekdays()) || in_array($date->toDateString(), $holidays)];
        }

        return view('public.booking', ['services' => $this->catalog(), 'days' => $days, 'last' => $last]);
    }

    public function slots(SlotRequest $request, AvailabilityService $availability)
    {
        $data = $request->validated();
        $date = CarbonImmutable::parse($data['date']);
        $slots = $availability->getAvailableSlots($data['service_id'], $data['car_size'], $date);
        $suggestions = collect($slots)->contains('available', true) ? [] :
            $availability->nearestSlots($data['service_id'], $data['car_size'], $date);

        return response()->json(compact('slots', 'suggestions'))->header('Cache-Control', 'no-store');
    }

    public function store(BookingRequest $request, BookingService $service)
    {
        try {
            $data = $request->validated();
            // A retried form receives its original confirmation even if the first response was lost.
            $token = isset($data['form_id']) ? substr(hash_hmac('sha256',
                $request->session()->getId().'|'.$data['form_id'], config('app.key')), 0, 32) : null;
            $booking = $service->createBooking($data, $token);
        } catch (SlotTakenException $e) {
            return response()->json(['message' => $e->getMessage(), 'suggestions' => $e->suggestions], 409);
        }
        $request->session()->put('confirmation.'.$booking->booking_code, $booking->tracking_token);
        $url = route('booking.confirm', $booking->booking_code);

        return $request->expectsJson() ? response()->json(['url' => $url], 201) : redirect($url);
    }

    public function confirm(string $code)
    {
        $booking = Booking::where('booking_code', $code)->where('tracking_token', session('confirmation.'.$code))->firstOrFail();

        return response()->view('public.confirm', compact('booking'))->header('Cache-Control', 'private, no-store');
    }

    public function status(string $token)
    {
        $booking = Booking::where('tracking_token', $token)->firstOrFail();
        abort_unless(hash_equals($booking->tracking_token, $token), 404);

        return response()->view('public.status', compact('booking'))->header('Cache-Control', 'private, no-store');
    }
}
