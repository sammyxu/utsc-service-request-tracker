<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\ServiceRequestState;
use App\Http\Requests\Concerns\NormalizesLineBreaks;
use App\Support\EnumCodes;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Change a request's state, from the detail page and POST
 * /api/v1/requests/{id}/transitions. Rules and messages are 04 API Design,
 * Change State. This checks the shape of the change only: whether the lifecycle
 * allows it, for this person and with or without a note, is decided by
 * TransitionServiceRequest.
 *
 * An empty note becomes null (ConvertEmptyStringsToNull), and Windows line
 * breaks become LF before the length check (DP-02).
 *
 * The one source of these rules: the web's Web\StoreTransitionRequest extends
 * this class and adds only where a rejected form goes back to.
 */
class StoreTransitionRequest extends FormRequest
{
    use NormalizesLineBreaks;

    /**
     * Agents, and the owning requester while the lifecycle has requester rules.
     * Gate::inspect() keeps the policy's message.
     */
    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('transition', $this->route('serviceRequest'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'to_state' => ['required', Rule::enum(ServiceRequestState::class)],
            'note' => ['bail', 'nullable', 'string', 'max:2000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u'],
            'expected_state' => ['nullable', Rule::enum(ServiceRequestState::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $states = EnumCodes::of(ServiceRequestState::class);

        return [
            'to_state.required' => 'Choose the state to move this request to.',
            'to_state.enum' => "Choose a valid state: {$states}.",

            'note.string' => 'Note must be text.',
            'note.max' => 'Note must be 2,000 characters or fewer.',
            'note.not_regex' => 'Remove unsupported characters from the note.',

            'expected_state.enum' => "Choose a valid expected state: {$states}.",
        ];
    }

    public function toState(): ServiceRequestState
    {
        return ServiceRequestState::from((string) $this->validated('to_state'));
    }

    public function note(): ?string
    {
        $note = $this->validated('note');

        return is_string($note) ? $note : null;
    }

    public function expectedState(): ?ServiceRequestState
    {
        $expected = $this->validated('expected_state');

        return is_string($expected) ? ServiceRequestState::from($expected) : null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeLineBreaks('note');
    }
}
