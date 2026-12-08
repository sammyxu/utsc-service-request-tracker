<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

// T-169 | Could | M1 | R8.3
test('T-169 foreign keys are enforced: a request with history, and the people it names, cannot be deleted', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $serviceRequest = submitRequest($riley);
    assignToMe($serviceRequest, $avery);

    $deleteRequest = caught(fn () => DB::table('service_requests')->where('id', $serviceRequest->id)->delete());
    $deleteRequester = caught(fn () => DB::table('users')->where('id', $riley->id)->delete());
    $deleteAgent = caught(fn () => DB::table('users')->where('id', $avery->id)->delete());

    foreach ([$deleteRequest, $deleteRequester, $deleteAgent] as $exception) {
        expect($exception)->toBeInstanceOf(QueryException::class)
            ->and($exception->getMessage())->toContain('FOREIGN KEY constraint failed');
    }

    expect(DB::table('service_requests')->count())->toBe(1)
        ->and(DB::table('users')->count())->toBe(2);

    // Positive control: a user nothing refers to can be deleted.
    $robin = User::factory()->requester()->create();

    expect(DB::table('users')->where('id', $robin->id)->delete())->toBe(1);
})->group('f6', 'f8');
