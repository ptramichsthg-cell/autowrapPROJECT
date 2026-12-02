<?php

namespace App\Exceptions;

use RuntimeException;

class SlotTakenException extends RuntimeException
{
    public function __construct(public array $suggestions = [])
    {
        parent::__construct('Jam ini baru saja diambil pelanggan lain. Pilih jam kosong lainnya.');
    }
}
