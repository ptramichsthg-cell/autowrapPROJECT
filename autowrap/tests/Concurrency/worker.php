<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

require __DIR__.'/../bootstrap.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
[$script, $service, $barrier, $worker] = $argv;
$request = Request::create('/booking', 'POST', [
    'service_id' => $service, 'car_size' => 'kecil', 'date' => now()->addDay()->toDateString(),
    'time' => '10:00', 'name' => 'Uji '.$worker, 'whatsapp' => '62812000000'.$worker,
    'plate_number' => 'D 123'.$worker, 'consent_data' => 1,
], [], [], ['HTTP_ACCEPT' => 'application/json']);
echo "READY\n";
flush();
$deadline = microtime(true) + 150;
while (! is_file($barrier)) {
    if (microtime(true) > $deadline) {
        exit(2);
    }
    usleep(10000);
}
$response = $kernel->handle($request);
echo $response->getStatusCode();
$kernel->terminate($request, $response);
