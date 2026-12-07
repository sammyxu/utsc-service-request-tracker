<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Lifecycle\Lifecycle;
use Tests\Support\LifecycleFixture;

// T-010 | Must | M1 | R5.5
test('T-010 state codes equal the fixture states, in order', function () {
    $codes = array_map(fn (ServiceRequestState $state): string => $state->value, ServiceRequestState::cases());

    expect($codes)->toBe(LifecycleFixture::states())
        ->and(Lifecycle::initialState()->value)->toBe(LifecycleFixture::initial());
})->group('f5');

// T-011 | Should | M1 | R3.5, RC.12
test('T-011 state labels are the exact Title Case copy', function (ServiceRequestState $state, string $label) {
    expect($state->label())->toBe($label);
})->with([
    'new' => [ServiceRequestState::New, 'New'],
    'in_progress' => [ServiceRequestState::InProgress, 'In Progress'],
    'on_hold' => [ServiceRequestState::OnHold, 'On Hold'],
    'resolved' => [ServiceRequestState::Resolved, 'Resolved'],
    'closed' => [ServiceRequestState::Closed, 'Closed'],
])->group('f3', 'f5', 'f10');

// T-012 | Should | M1 | R5.2, RG.7
test('T-012 final states equal the fixture final states', function () {
    $final = [];

    foreach (ServiceRequestState::cases() as $state) {
        expect($state->isFinal())->toBe(Lifecycle::isFinal($state));

        if ($state->isFinal()) {
            $final[] = $state->value;
        }
    }

    expect($final)->toBe(LifecycleFixture::final());
})->group('f5');
