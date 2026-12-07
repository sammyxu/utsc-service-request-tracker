<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A person on a request: {id, name, role}, plus email when the caller is an agent
 * (A-16: requesters see agents' names, never their email addresses). History
 * actors and agents never carry email (withoutEmail()). Passwords, remember
 * tokens and hashes never appear (SD-12).
 *
 * @property User $resource
 */
final class UserSummaryResource extends JsonResource
{
    private bool $includeEmail = true;

    /**
     * Leave the email out whoever asks, as history entries do.
     */
    public function withoutEmail(): self
    {
        $this->includeEmail = false;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $caller = $request->user();

        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'role' => $this->resource->role->value,
            'email' => $this->when(
                $this->includeEmail && $caller instanceof User && $caller->role === Role::Agent,
                fn (): string => $this->resource->email,
            ),
        ];
    }
}
