<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\ExpectationFailedException;
use Tests\Support\Invariants;

// T-036 | Should | M1 | R6.9, R5.1
// Two scripted paths that between them use all seven rules, Assign to Me, Take
// Over, a Start Work that assigns, and an Assign to Me that changes nothing. The
// invariants are checked after every command.
test('T-036 the invariants hold after every rule and assignment command', function () {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $alex = User::factory()->agent()->create();

    $step = function (Closure $command): ServiceRequest {
        $this->travel(5)->minutes();
        $serviceRequest = $command();
        Invariants::assertHold($serviceRequest->id);

        return $serviceRequest;
    };

    // Path 1: Assign to Me, rules 1 to 4, rule 7 (reopen), rule 4 again, rule 6 (Confirm Resolution).
    $first = $step(fn () => submitRequest($riley));
    $step(fn () => assignToMe($first, $avery));
    $step(fn () => assignToMe($first, $avery)); // already Avery's: no change, no entry
    $step(fn () => transition($first, $avery, ServiceRequestState::InProgress));
    $step(fn () => transition($first, $avery, ServiceRequestState::OnHold, 'Waiting for a replacement part.'));
    $step(fn () => transition($first, $avery, ServiceRequestState::InProgress));
    $step(fn () => transition($first, $avery, ServiceRequestState::Resolved, 'Replaced the network card.'));
    $step(fn () => transition($first, $riley, ServiceRequestState::InProgress, 'It still drops every hour.'));
    $step(fn () => transition($first, $avery, ServiceRequestState::Resolved, 'Replaced the access point as well.'));
    $step(fn () => transition($first, $riley, ServiceRequestState::Closed, 'Works now, thank you.'));

    // Path 2: Start Work that assigns (two entries), Take Over, rule 4, rule 5 (Close Request).
    $second = $step(fn () => submitRequest($riley, 'Printer on the third floor keeps jamming'));
    $step(fn () => transition($second, $alex, ServiceRequestState::InProgress, 'Checking the printer.'));
    $step(fn () => assignToMe($second, $avery, takeOverFrom: $alex->id, note: 'Taking over while Alex is away.'));
    $step(fn () => transition($second, $avery, ServiceRequestState::Resolved, 'Cleared the paper path.'));
    $step(fn () => transition($second, $avery, ServiceRequestState::Closed));

    // The scripts reached the final state, with every entry they should have written.
    expect($first->refresh()->state)->toBe(ServiceRequestState::Closed)
        ->and($first->history()->count())->toBe(9)
        ->and($second->refresh()->state)->toBe(ServiceRequestState::Closed)
        ->and($second->history()->pluck('event')->map->value->all())
        ->toBe(['created', 'assignee_changed', 'state_changed', 'assignee_changed', 'state_changed', 'state_changed']);

    // The check must be able to fail, or a pass would prove nothing: a Closed request
    // without closed_at breaks an invariant.
    DB::table('service_requests')->where('id', $first->id)->update(['closed_at' => null]);

    expect(caught(fn () => Invariants::assertHold($first->id)))->toBeInstanceOf(ExpectationFailedException::class);
})->group('f5', 'f6');
