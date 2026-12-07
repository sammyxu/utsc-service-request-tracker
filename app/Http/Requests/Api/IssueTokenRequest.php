<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * POST /api/v1/tokens: the shape of a token request. Rules and messages are 04
 * API Design, Sign In and Token Issuance, shared with the web Sign In form. The
 * email is trimmed (TrimStrings) and lowercased; the password is never trimmed
 * and never logged. Checking the credentials is TokenController's job, through
 * the framework's guard.
 */
final class IssueTokenRequest extends FormRequest
{
    /**
     * Anyone may ask for a token; the sign-in limiter has already run.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // bail, as on Sign In, so a field that breaks two rules shows one message (DP-03).
            'email' => ['bail', 'required', 'string', 'email', 'max:254'],
            'password' => ['bail', 'required', 'string', 'max:1024'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Enter your email address.',
            'email.string' => 'Enter an email address in the correct format, like name@example.com.',
            'email.email' => 'Enter an email address in the correct format, like name@example.com.',
            'email.max' => 'Email address must be 254 characters or fewer.',

            'password.required' => 'Enter your password.',
            'password.string' => 'Enter your password.',
            'password.max' => 'Password must be 1,024 characters or fewer.',

            'device_name.string' => 'Device name must be text.',
            'device_name.max' => 'Device name must be 100 characters or fewer.',
        ];
    }

    /**
     * @return array{email: string, password: string}
     */
    public function credentials(): array
    {
        return [
            'email' => (string) $this->validated('email'),
            'password' => (string) $this->validated('password'),
        ];
    }

    public function deviceName(): string
    {
        $deviceName = $this->validated('device_name');

        return is_string($deviceName) ? $deviceName : 'api-client';
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {
            $this->merge(['email' => Str::lower($email)]);
        }
    }
}
