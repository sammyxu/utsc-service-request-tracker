<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * Test users only. Names and emails come from a numbered sequence, such as
 * "Test Agent 1" at test.agent1@example.com, never from Faker: its name and
 * email providers can produce real-looking people and other domains (RC.10).
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Hashed once per run.
     */
    protected static ?string $password;

    /**
     * The last number used for each role.
     *
     * @var array<string, int>
     */
    private static array $sequence = [];

    /**
     * Define the model's default state: a requester, the least-privileged role.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            ...self::person(Role::Requester),
            'password' => static::$password ??= Hash::make('password'),
            // Null, as on a user read from the database: Sign Out reads it, and strict
            // models throw on an attribute a factory-made model never had.
            'remember_token' => null,
        ];
    }

    public function requester(): static
    {
        return $this->state(fn (): array => self::person(Role::Requester));
    }

    public function agent(): static
    {
        return $this->state(fn (): array => self::person(Role::Agent));
    }

    /**
     * @return array{name: string, email: string, role: Role}
     */
    private static function person(Role $role): array
    {
        $number = self::$sequence[$role->value] = (self::$sequence[$role->value] ?? 0) + 1;

        return [
            'name' => "Test {$role->label()} {$number}",
            'email' => "test.{$role->value}{$number}@example.com",
            'role' => $role,
        ];
    }
}
