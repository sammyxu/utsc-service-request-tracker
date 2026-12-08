<?php

declare(strict_types=1);

use App\Enums\Category;
use App\Enums\Priority;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Migrations\FreshCommand;
use Illuminate\Database\Console\Migrations\RefreshCommand;
use Illuminate\Database\Console\Migrations\ResetCommand;
use Illuminate\Database\Console\Migrations\RollbackCommand;
use Illuminate\Database\Console\WipeCommand;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Eloquent\MissingAttributeException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\LazyLoadingViolationException;

// T-178 | Could | M1 | R2.7, SD-11, SD-27
test('T-178 models are strict outside production: lazy loading, missing attributes and dropped attributes throw', function () {
    $riley = User::factory()->requester()->create();
    $robin = User::factory()->requester()->create();
    submitRequest($riley);
    submitRequest($robin);

    expect(app()->isProduction())->toBeFalse()
        ->and(Model::preventsLazyLoading())->toBeTrue()
        ->and(Model::preventsAccessingMissingAttributes())->toBeTrue()
        ->and(Model::preventsSilentlyDiscardingAttributes())->toBeTrue();

    // Lazy loading a relation across a list of models throws; eager loading works.
    $requests = ServiceRequest::query()->orderBy('id')->get();

    expect(caught(fn () => $requests->firstOrFail()->requester))->toBeInstanceOf(LazyLoadingViolationException::class)
        ->and(ServiceRequest::query()->with('requester')->orderBy('id')->get()->firstOrFail()->requester?->id)->toBe($riley->id);

    // Reading a column the query did not select throws; a selected one reads normally.
    $partial = ServiceRequest::query()->select('id')->orderBy('id')->firstOrFail();

    expect(caught(fn () => $partial->title))->toBeInstanceOf(MissingAttributeException::class)
        ->and($partial->id)->toBe($requests->firstOrFail()->id);

    // A server-owned field passed to fill() throws instead of being dropped (SD-11).
    expect(caught(fn () => new ServiceRequest(['title' => 'Printer on the third floor keeps jamming', 'state' => 'closed'])))
        ->toBeInstanceOf(MassAssignmentException::class)
        ->and((new ServiceRequest(['title' => 'Printer on the third floor keeps jamming', 'category' => Category::Hardware, 'priority' => Priority::Low]))->title)
        ->toBe('Printer on the third floor keeps jamming');
})->group('f2');

// T-178 | Could | M1 | R2.7, SD-11, SD-27
// The other two SD-27 guards in AppServiceProvider: in production db:wipe and the
// migrate commands that drop or roll back tables refuse to run (read from the
// switch DB::prohibitDestructiveCommands() sets, so no test ever runs one), and
// now() is immutable everywhere. Positive control: outside production they run.
test('T-178 in production the models are not strict and destructive commands are refused', function () {
    $boot = function (string $environment): void {
        app()->detectEnvironment(fn (): string => $environment);
        (new AppServiceProvider(app()))->boot();
    };
    $prohibited = fn (): array => array_map(
        fn (string $command): mixed => (new ReflectionProperty($command, 'prohibitedFromRunning'))->getValue(),
        [
            'db:wipe' => WipeCommand::class,
            'migrate:fresh' => FreshCommand::class,
            'migrate:refresh' => RefreshCommand::class,
            'migrate:reset' => ResetCommand::class,
            'migrate:rollback' => RollbackCommand::class,
        ],
    );

    try {
        $boot('production');

        expect(Model::preventsLazyLoading())->toBeFalse()
            ->and(Model::preventsAccessingMissingAttributes())->toBeFalse()
            ->and(Model::preventsSilentlyDiscardingAttributes())->toBeFalse()
            ->and($prohibited())->toBe(['db:wipe' => true, 'migrate:fresh' => true, 'migrate:refresh' => true, 'migrate:reset' => true, 'migrate:rollback' => true])
            ->and(now())->toBeInstanceOf(CarbonImmutable::class);
    } finally {
        // These switches are static, so put them back for every later test.
        $boot('testing');
    }

    expect(Model::preventsLazyLoading())->toBeTrue()
        ->and($prohibited())->toBe(['db:wipe' => false, 'migrate:fresh' => false, 'migrate:refresh' => false, 'migrate:reset' => false, 'migrate:rollback' => false])
        ->and(now())->toBeInstanceOf(CarbonImmutable::class);
})->group('f2');
