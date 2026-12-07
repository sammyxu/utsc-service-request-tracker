<?php

declare(strict_types=1);

namespace App\Http\Requests\Web;

use App\Enums\ServiceRequestState;
use App\Models\ServiceRequest;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * POST /requests/{serviceRequest}/transitions, from the S6 shared form
 * (form_id change), the S4 reopen form (reopen) and the S7 confirm steps
 * (confirm-closed). The rules and messages are the ones 04 API Design gives for
 * Change State, shared with the API. Whether this change is allowed now, and
 * whether it needs a note, is the lifecycle's decision, checked in
 * TransitionServiceRequest; a rejection there returns to the detail page.
 */
final class StoreTransitionRequest extends FormRequest
{
    /**
     * Agents, and the owning requester while the lifecycle has requester rules.
     * Gate::inspect() keeps the policy's message for the 403 page.
     */
    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('transition', $this->serviceRequest());
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'to_state' => ['required', Rule::enum(ServiceRequestState::class)],
            'note' => ['nullable', 'string', 'max:2000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u'],
            'expected_state' => ['nullable', Rule::enum(ServiceRequestState::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $states = implode(' | ', array_column(ServiceRequestState::cases(), 'value'));

        return [
            'to_state.required' => 'Choose the state to move this request to.',
            'to_state.enum' => 'Choose a valid state: '.$states.'.',
            'note.string' => 'Note must be text.',
            'note.max' => 'Note must be 2,000 characters or fewer.',
            'note.not_regex' => 'Remove unsupported characters from the note.',
            'expected_state.enum' => 'Choose a valid expected state: '.$states.'.',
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

    /**
     * Validation errors from a confirm step (form_id "confirm-closed") go back to that
     * confirm step; every other form's go back to the detail page (04 API Design,
     * Where Messages Appear). The input, form_id included, travels with them.
     */
    protected function getRedirectUrl(): string
    {
        $serviceRequest = $this->serviceRequest();
        $formId = $this->input('form_id');
        $state = is_string($formId) && str_starts_with($formId, 'confirm-')
            ? ServiceRequestState::tryFrom(substr($formId, strlen('confirm-')))
            : null;

        if ($state !== null && $state->isFinal()) {
            return route('requests.transitions.confirm', [$serviceRequest, $state]);
        }

        return route('requests.show', $serviceRequest);
    }

    /**
     * Line breaks in a note are stored as LF.
     */
    protected function prepareForValidation(): void
    {
        $note = $this->input('note');

        if (is_string($note)) {
            $this->merge(['note' => str_replace("\r\n", "\n", $note)]);
        }
    }

    private function serviceRequest(): ServiceRequest
    {
        $serviceRequest = $this->route('serviceRequest');

        // The route binding has already resolved it through visibleTo.
        if (! $serviceRequest instanceof ServiceRequest) {
            abort(404);
        }

        return $serviceRequest;
    }
}
