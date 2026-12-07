<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Tests\Support\ReadmeTable;

// T-165 | Must | M2 | R1.7, R10.2
// The README Demo Accounts table must be exactly DemoSeeder::ACCOUNTS, in seed order,
// and every row must sign in with its documented password and role.
test('T-165 each README demo account signs in with its documented role', function () {
    $rows = ReadmeTable::rows('demo-accounts');

    expect($rows)->not->toBe([])
        ->and(array_keys($rows[0]))->toBe(['Name', 'Role', 'Email', 'Password'])
        ->and($rows)->toBe(array_values(array_map(fn (array $account): array => [
            'Name' => $account['name'],
            'Role' => $account['role']->label(),
            'Email' => $account['email'],
            'Password' => DemoSeeder::PASSWORD,
        ], DemoSeeder::ACCOUNTS)));

    $this->seed(DatabaseSeeder::class);

    foreach ($rows as $row) {
        $this->post('/sign-in', ['email' => $row['Email'], 'password' => $row['Password']])
            ->assertRedirect('/requests');

        $user = auth()->user();

        expect($user)->toBeInstanceOf(User::class)
            ->and($user?->name)->toBe($row['Name'])
            ->and($user?->email)->toBe($row['Email'])
            ->and($user?->role->label())->toBe($row['Role']);

        $this->post('/sign-out')->assertRedirect('/sign-in');
        $this->assertGuest();
    }
})->group('f1', 'f10');
