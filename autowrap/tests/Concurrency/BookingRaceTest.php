<?php

use App\Models\Booking;
use App\Models\Service;
use App\Models\WorkArea;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Symfony\Component\Process\Process;
use Tests\TestCase;

uses(TestCase::class, DatabaseMigrations::class);

it('menerima hanya satu POST paralel untuk area terakhir', function (int $workers) {
    WorkArea::factory()->create();
    $service = Service::factory()->durationMinutes(90)->create();
    $service->prices()->create(['car_size' => 'kecil', 'price' => 250000]);
    $barrier = sys_get_temp_dir().'/booking-'.bin2hex(random_bytes(10));
    $processes = [];
    $env = collect($_ENV)->only(['APP_ENV', 'APP_KEY', 'DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD', 'SESSION_DRIVER', 'CACHE_STORE'])->all();
    try {
        for ($i = 0; $i < $workers; $i++) {
            $process = new Process([PHP_BINARY, __DIR__.'/worker.php', $service->id, $barrier, $i], base_path(), $env);
            $process->setTimeout(180);
            $process->start();
            $processes[] = $process;
        }
        foreach ($processes as $process) {
            expect($process->waitUntil(fn ($type, $output) => str_contains($output, 'READY')))->toBeTrue();
        }
        touch($barrier);
        $statuses = [];
        foreach ($processes as $process) {
            $process->wait();
            expect($process->getExitCode())->toBe(0, $process->getErrorOutput());
            $statuses[] = (int) trim(str_replace('READY', '', $process->getOutput()));
        }
        expect(array_count_values($statuses))->toMatchArray([201 => 1, 409 => $workers - 1]);
        expect(Booking::sole()->slots()->count())->toBe(3);
        $this->assertDatabaseCount('booking_stage_logs', 1);
        $this->assertDatabaseCount('customers', 1);
    } finally {
        foreach ($processes as $process) {
            $process->stop();
        }
        if (is_file($barrier)) {
            unlink($barrier);
        }
    }
})->with([2, 10]);
