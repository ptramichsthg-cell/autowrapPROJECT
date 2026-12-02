<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Vehicle;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerService
{
    public static function whatsapp(string $input): string
    {
        $number = preg_replace('/[\s()+-]/', '', $input);

        return preg_replace('/^(?:0|(?=8))/', '62', $number);
    }

    public static function plate(string $input): string
    {
        return Str::upper(Str::squish($input));
    }

    /** Called within the booking transaction. */
    public function findOrCreate(string $name, string $whatsapp, string $plate): Customer
    {
        $customer = Customer::firstOrCreate(['whatsapp' => self::whatsapp($whatsapp)], ['name' => $name]);
        $vehicle = Vehicle::firstOrCreate(['plate_number' => self::plate($plate)], ['customer_id' => $customer->id]);
        if ($vehicle->customer_id != $customer->id) {
            throw ValidationException::withMessages(['plate_number' => 'Periksa plat dan nomor WhatsApp atau hubungi kasir.']);
        }

        return $customer;
    }
}
