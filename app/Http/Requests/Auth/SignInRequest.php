<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * POST /sign-in. The rules and messages are the ones 04 API Design gives for
 * Sign In and token issuance. TrimStrings has already trimmed the email; the
 * password is never trimmed (TrimStrings skips it) and never logged.
 */
final class SignInRequest extends FormRequest
{
    /**
     * Validation failures go back to Sign In, whichever form on it was posted.
     *
     * @var string
     */
    protected $redirectRoute = 'login';

    /**
     * Guests sign in, so no policy applies.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * bail stops at a field's first failure, so an email sent as an array gets one
     * message, not two.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['bail', 'required', 'string', 'email', 'max:254'],
            'password' => ['bail', 'required', 'string', 'max:1024'],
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
        ];
    }

    /**
     * The validated email and password, for Auth::attempt().
     *
     * @return array{email: string, password: string}
     */
    public function credentials(): array
    {
        return [
            'email' => (string) $this->validated('email'),
            'password' => (string) $this->validated('password'),
        ];
    }

    /**
     * Emails are stored lowercased, so "Riley.Requester@Example.com" signs in too.
     */
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {
            $this->merge(['email' => Str::lower($email)]);
        }
    }
}
