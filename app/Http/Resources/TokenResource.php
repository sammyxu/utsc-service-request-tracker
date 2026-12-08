<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Laravel\Sanctum\NewAccessToken;

/**
 * A newly issued API token (04 API Design, Issuing a Token). This response is
 * the only place the plaintext token ever appears: Sanctum stores its SHA-256
 * digest (A-20), and the response is sent with Cache-Control: no-store.
 *
 * @property NewAccessToken $resource
 */
final class TokenResource extends JsonResource
{
    public function __construct(NewAccessToken $token, private readonly User $user)
    {
        parent::__construct($token);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'token' => $this->resource->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $this->resource->accessToken->expires_at?->toIso8601ZuluString(),
            'user' => new CurrentUserResource($this->user),
        ];
    }
}
