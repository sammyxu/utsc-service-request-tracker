<?php

declare(strict_types=1);

use App\Models\ServiceRequest;

// T-063 | Should | M1 | R3.5
test('T-063 request numbers format as SR-0001 and SR-12345', function (int $id, string $number) {
    $serviceRequest = new ServiceRequest;
    $serviceRequest->id = $id;

    expect($serviceRequest->number)->toBe($number);
})->with([
    'one digit' => [1, 'SR-0001'],
    'two digits' => [42, 'SR-0042'],
    'four digits' => [9999, 'SR-9999'],
    'past 9,999' => [12345, 'SR-12345'],
])->group('f3');
